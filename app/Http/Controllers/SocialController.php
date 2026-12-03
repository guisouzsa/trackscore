<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\MusicList;
use App\Models\Review;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

/** Seguir, curtir e comentar. (As notificações ficam em NotificationController.) */
class SocialController extends Controller
{
    public function follow(Request $request, User $user)
    {
        $me = $request->user();
        abort_if($me->is($user), 422, 'Você não pode seguir a si mesmo.');
        if (! $me->following()->whereKey($user->id)->exists()) {
            $me->following()->attach($user->id);
            ActivityLogger::notify($user, $me, 'follow', $me->shownName().' começou a seguir você.', route('profile.show', $me->username), 'seguidores');
        }
        return back()->with('status', 'Você agora segue '.$user->shownName().'.');
    }

    public function unfollow(Request $request, User $user)
    {
        $request->user()->following()->detach($user->id);
        return back()->with('status', 'Você deixou de seguir '.$user->shownName().'.');
    }

    public function likeReview(Request $request, Review $review)
    {
        $me = $request->user();
        $result = $review->likes()->toggle($me->id);
        if ($result['attached']) {
            ActivityLogger::notify($review->user, $me, 'like', $me->shownName().' curtiu sua avaliação de “'.$review->album->title.'”.', route('albums.show', $review->album->slug).'#avaliacao-'.$review->id, 'avaliacoes');
        }
        return back();
    }

    public function likeList(Request $request, MusicList $list)
    {
        $this->authorize('view', $list);
        $me = $request->user();
        $result = $list->likes()->toggle($me->id);
        if ($result['attached']) ActivityLogger::notify($list->user, $me, 'like', $me->shownName().' curtiu sua lista “'.$list->title.'”.', $list->url(), 'listas');
        return back();
    }

    public function likeComment(Request $request, Comment $comment)
    {
        $me = $request->user();
        $item = $comment->commentable;
        abort_unless($item, 404);
        if ($item instanceof MusicList) $this->authorize('view', $item);
        $result = $comment->likes()->toggle($me->id);
        if ($result['attached']) {
            $url = ($item instanceof Review ? route('albums.show', $item->album->slug) : $item->url()).'#comentario-'.$comment->id;
            ActivityLogger::notify($comment->user, $me, 'comment_like', $me->shownName().' curtiu seu comentário.', $url, $item instanceof Review ? 'avaliacoes' : 'listas');
        }
        return back();
    }

    public function commentReview(Request $request, Review $review)
    {
        $comment = $this->storeComment($request, $review, 'comment');
        $me = $request->user();
        $url = route('albums.show', $review->album->slug).'#comentario-'.$comment->id;
        $target = $comment->parent ? $comment->parent->user : $review->user;
        if ($comment->parent) {
            ActivityLogger::notify($target, $me, 'reply', $me->shownName().' respondeu seu comentário.', $url, 'avaliacoes');
        } else {
            ActivityLogger::notify($target, $me, 'comment', $me->shownName().' comentou sua avaliação de “'.$review->album->title.'”.', $url, 'avaliacoes');
        }
        ActivityLogger::notifyMentions($me, $comment->body, $url, 'em um comentário', [$target->id]);
        return redirect()->to($url)->with('status', 'Comentário publicado.');
    }

    public function commentList(Request $request, MusicList $list)
    {
        $this->authorize('view', $list);
        $comment = $this->storeComment($request, $list, 'comment');
        $me = $request->user();
        $url = $list->url().'#comentario-'.$comment->id;
        $target = $comment->parent?->user ?? $list->user;
        ActivityLogger::notify($target, $me, $comment->parent_id ? 'reply' : 'comment',
            $me->shownName().($comment->parent_id ? ' respondeu seu comentário.' : ' comentou sua lista “'.$list->title.'”.'), $url, 'listas');
        ActivityLogger::notifyMentions($me, $comment->body, $url, 'em um comentário', [$target->id]);
        return redirect()->to($url)->with('status', 'Comentário publicado.');
    }

    public function destroyComment(Request $request, Comment $comment)
    {
        $this->authorize('delete', $comment);
        $comment->delete();
        return back()->with('status', 'Comentário excluído.');
    }

    private function storeComment(Request $request, $commentable, string $_): Comment
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
            'parent_id' => ['nullable', 'integer', 'exists:comments,id'],
        ], ['body.required' => 'Escreva algo antes de comentar.', 'body.max' => 'O comentário pode ter até 1000 caracteres.']);

        $parent = null;
        if (! empty($data['parent_id'])) {
            $parent = Comment::findOrFail($data['parent_id']);
            // A resposta deve pertencer ao mesmo item e a um comentário de primeiro nível.
            abort_unless($parent->commentable_type === $commentable->getMorphClass() && $parent->commentable_id === $commentable->id && ! $parent->parent_id, 422);
        }
        return $commentable->comments()->create(['user_id' => $request->user()->id, 'body' => $data['body'], 'parent_id' => $parent?->id])->load('parent.user');
    }
}
