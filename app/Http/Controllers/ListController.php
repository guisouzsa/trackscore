<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\MusicList;
use App\Models\Track;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ListController extends Controller
{
    public function index(Request $request)
    {
        $base = fn () => MusicList::with(['user', 'albums' => fn ($a) => $a->limit(4)])->withCount(['likes', 'albums', 'tracks']);
        return view('lists.index', [
            'mine' => $request->user() ? $base()->where('user_id', $request->user()->id)->latest('updated_at')->get() : collect(),
            'popular' => $base()->where('is_public', true)->orderByDesc('likes_count')->latest()->paginate(12)->withQueryString(),
        ]);
    }

    public function create()
    {
        return view('lists.form', ['list' => new MusicList(['is_public' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $user = $request->user();
        $list = $user->lists()->create($data + ['slug' => $this->uniqueSlug($user, $data['title'])]);
        if ($list->is_public) ActivityLogger::record($user, 'list', 'list', $list->id);
        return redirect()->to($list->load('user')->url())->with('status', 'Lista criada. Agora adicione álbuns e músicas.');
    }

    public function show(Request $request, string $username, string $slug)
    {
        $owner = User::where('username', $username)->firstOrFail();
        $list = MusicList::where(['user_id' => $owner->id, 'slug' => $slug])->firstOrFail();
        $this->authorize('view', $list);
        $list->load(['user', 'albums.artists', 'tracks.artists', 'tracks.album']);
        $me = $request->user();
        $comments = $list->comments()->whereNull('parent_id')->with(['user', 'likes', 'replies.user'])->oldest()->get();

        return view('lists.show', [
            'list' => $list, 'likes' => $list->likes()->count(), 'liked' => $me ? $list->likes()->whereKey($me->id)->exists() : false,
            'comments' => $comments, 'canEdit' => $me && $me->can('manage', $list),
            'likers' => $list->likes()->limit(8)->get(),
        ]);
    }

    public function edit(MusicList $list)
    {
        $this->authorize('manage', $list);
        return view('lists.form', ['list' => $list]);
    }

    public function update(Request $request, MusicList $list)
    {
        $this->authorize('manage', $list);
        $data = $this->validated($request);
        $slug = $data['title'] !== $list->title ? $this->uniqueSlug($request->user(), $data['title'], $list->id) : $list->slug;
        $list->update($data + ['slug' => $slug]);
        return redirect()->to($list->load('user')->url())->with('status', 'Lista atualizada.');
    }

    public function destroy(MusicList $list)
    {
        $this->authorize('manage', $list);
        ActivityLogger::forget('list', $list->id);
        $list->delete();
        return redirect()->route('lists.index')->with('status', 'Lista excluída.');
    }

    public function addItem(Request $request, MusicList $list)
    {
        $this->authorize('manage', $list);
        $data = $request->validate(['type' => ['required', Rule::in(['album', 'track'])], 'slug' => ['required', 'string', 'max:200'], 'note' => ['nullable', 'string', 'max:500']]);

        if ($data['type'] === 'album') {
            $item = Album::where('slug', $data['slug'])->firstOrFail();
            if ($list->albums()->whereKey($item->id)->exists()) return back()->with('error', 'Este álbum já está na lista.');
            $list->albums()->attach($item->id, ['position' => (int) DB::table('album_music_list')->where('music_list_id', $list->id)->max('position') + 1, 'note' => $data['note'] ?? null]);
        } else {
            $item = Track::where('slug', $data['slug'])->firstOrFail();
            if ($list->tracks()->whereKey($item->id)->exists()) return back()->with('error', 'Esta música já está na lista.');
            $list->tracks()->attach($item->id, ['position' => (int) DB::table('track_music_list')->where('music_list_id', $list->id)->max('position') + 1, 'note' => $data['note'] ?? null]);
        }
        $list->touch();
        return back()->with('status', 'Adicionado à lista “'.$list->title.'”.');
    }

    public function removeItem(MusicList $list, string $type, int $id)
    {
        $this->authorize('manage', $list);
        abort_unless(in_array($type, ['album', 'track'], true), 404);
        $type === 'album' ? $list->albums()->detach($id) : $list->tracks()->detach($id);
        return back()->with('status', 'Item removido da lista.');
    }

    public function moveItem(Request $request, MusicList $list, string $type, int $id)
    {
        $this->authorize('manage', $list);
        abort_unless(in_array($type, ['album', 'track'], true), 404);
        $direction = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]])['direction'];

        [$table, $col] = $type === 'album' ? ['album_music_list', 'album_id'] : ['track_music_list', 'track_id'];
        DB::transaction(function () use ($table, $col, $list, $id, $direction) {
            $rows = DB::table($table)->where('music_list_id', $list->id)->orderBy('position')->orderBy($col)->pluck($col)->all();
            $i = array_search($id, $rows, true);
            if ($i === false) return;
            $j = $direction === 'up' ? $i - 1 : $i + 1;
            if (! isset($rows[$j])) return;
            [$rows[$i], $rows[$j]] = [$rows[$j], $rows[$i]];
            foreach ($rows as $pos => $itemId) DB::table($table)->where('music_list_id', $list->id)->where($col, $itemId)->update(['position' => $pos + 1]);
        });
        return back();
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:100'], 'description' => ['nullable', 'string', 'max:1000'], 'is_public' => ['nullable', 'boolean'],
        ], ['title.required' => 'Dê um nome à lista.']);
        return ['title' => $data['title'], 'description' => $data['description'] ?? null, 'is_public' => $request->boolean('is_public')];
    }

    private function uniqueSlug(User $user, string $title, ?int $ignore = null): string
    {
        $base = Str::slug($title) ?: 'lista';
        $slug = $base;
        $i = 2;
        while (MusicList::where(['user_id' => $user->id, 'slug' => $slug])->when($ignore, fn ($q) => $q->where('id', '!=', $ignore))->exists()) $slug = $base.'-'.$i++;
        return $slug;
    }
}
