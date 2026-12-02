<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\LibraryEntry;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function me(Request $request)
    {
        return redirect()->route('profile.show', $request->user()->username);
    }

    public function show(Request $request, User $user)
    {
        $viewer = $request->user();
        $isMe = $viewer && $viewer->is($user);
        $locked = $user->is_private && ! $isMe && ! ($viewer && $viewer->isFollowing($user));
        $can = fn ($section) => $user->showsSection($section, $viewer);

        $user->loadCount(['followers', 'following']);
        $data = ['user' => $user, 'isMe' => $isMe, 'locked' => $locked, 'can' => $can,
            'isFollowing' => $viewer && ! $isMe ? $viewer->isFollowing($user) : false,
            'albumCount' => $user->reviews()->count(), 'trackCount' => $user->trackReviews()->count(),
            'avg' => round((float) $user->reviews()->avg('rating'), 2) ?: null];

        $data['highlights'] = $data['recent'] = $data['trackRecent'] = $data['lists'] = $data['favoriteArtists'] = $data['favoriteTracks'] = $data['favoriteAlbums'] = $data['activity'] = collect();
        $data['nowListening'] = collect();

        if (! $locked) {
            if ($can('favorites')) {
                $data['highlights'] = $user->favoriteAlbums()->with('artists')->wherePivotNotNull('highlight_position')->orderByPivot('highlight_position')->get();
                $data['favoriteAlbums'] = $user->favoriteAlbums()->with('artists')->orderByPivot('created_at', 'desc')->limit(12)->get();
                $data['favoriteArtists'] = $user->favoriteArtists()->orderByPivot('created_at', 'desc')->limit(10)->get();
                $data['favoriteTracks'] = $user->favoriteTracks()->with(['artists', 'album'])->orderByPivot('created_at', 'desc')->limit(8)->get();
            }
            if ($can('reviews')) {
                $data['recent'] = $user->reviews()->with('album.artists')->latest()->limit(8)->get();
                $data['trackRecent'] = $user->trackReviews()->with('track.artists', 'track.album')->latest()->limit(6)->get();
                $data['nowListening'] = LibraryEntry::with('album.artists')->where(['user_id' => $user->id, 'status' => 'listening'])->latest('updated_at')->limit(4)->get();
            }
            if ($can('lists')) {
                $data['lists'] = $user->lists()->when(! $isMe, fn ($q) => $q->where('is_public', true))
                    ->with(['user', 'albums' => fn ($a) => $a->limit(4)])->withCount(['albums', 'tracks', 'likes'])->latest()->limit(6)->get();
            }
            if ($can('activity')) {
                $data['activity'] = Activity::with('user')->where('user_id', $user->id)->latest('created_at')->limit(10)->get();
                $data['activity']->loadMorph('subject', [
                    \App\Models\Review::class => ['album'], \App\Models\TrackReview::class => ['track'], \App\Models\MusicList::class => ['user'],
                ]);
            }
        }
        return view('profile.show', $data);
    }

    public function connections(Request $request, User $user, string $which)
    {
        abort_unless(in_array($which, ['seguidores', 'seguindo'], true), 404);
        abort_unless($user->showsSection('follows', $request->user()), 403, 'Este perfil mantém essas informações privadas.');
        $people = ($which === 'seguidores' ? $user->followers() : $user->following())->orderBy('follows.created_at', 'desc')->paginate(30);
        $myFollowing = $request->user() ? $request->user()->following()->pluck('users.id') : collect();
        return view('profile.connections', compact('user', 'which', 'people', 'myFollowing'));
    }

    public function edit(Request $request)
    {
        return view('profile.settings', ['user' => $request->user(), 'spotifyConfigured' => (bool) config('music.providers.spotify.enabled') && config('music.providers.spotify.redirect_uri')]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:60'],
            'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9_]+$/', Rule::unique('users', 'username')->ignore($user->id)],
            'bio' => ['nullable', 'string', 'max:300'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
        ], [
            'username.regex' => 'Use apenas letras minúsculas, números e _.', 'username.unique' => 'Este nome de usuário já está em uso.',
            'avatar.max' => 'A imagem pode ter até 2 MB.', 'avatar.image' => 'Envie uma imagem JPG, PNG ou WebP.',
        ]);

        $privacy = [];
        foreach (array_keys(User::PRIVACY_DEFAULTS) as $key) $privacy[$key] = $request->boolean('privacy_'.$key);

        $attrs = ['display_name' => $data['display_name'], 'username' => $data['username'], 'bio' => $data['bio'] ?? null,
            'is_private' => $request->boolean('is_private'), 'privacy' => $privacy];

        if ($file = $request->file('avatar')) {
            $dir = public_path('uploads/avatars');
            File::ensureDirectoryExists($dir);
            $name = $user->id.'-'.bin2hex(random_bytes(6)).'.'.$file->guessExtension();
            $file->move($dir, $name);
            if ($user->avatar_url && str_starts_with($user->avatar_url, '/uploads/avatars/')) File::delete(public_path(ltrim($user->avatar_url, '/')));
            $attrs['avatar_url'] = '/uploads/avatars/'.$name;
        }
        if ($request->boolean('remove_avatar') && ! $file) $attrs['avatar_url'] = null;

        $user->update($attrs);
        return redirect()->route('settings.edit')->with('status', 'Perfil atualizado.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], ['current_password.current_password' => 'A senha atual está incorreta.', 'password.confirmed' => 'A confirmação não confere.', 'password.min' => 'A nova senha precisa ter ao menos 8 caracteres.']);
        $request->user()->update(['password' => $data['password']]);
        return back()->with('status', 'Senha alterada.');
    }
}
