@php $me = auth()->user(); @endphp
<div class="comment" id="comentario-{{ $comment->id }}">
    <div class="who"><a href="{{ route('profile.show', $comment->user->username) }}">{{ $comment->user->shownName() }}</a><span class="when">{{ $comment->created_at->diffForHumans() }}</span></div>
    <p class="txt">{{ $comment->body }}</p>
    @auth
        <div class="review-actions" style="margin-top:2px">
            @php $liked = $comment->likes->contains('id', $me->id); @endphp
            <form method="POST" action="{{ route('comments.like', $comment) }}" class="inline-form">@csrf
                <button type="submit" aria-pressed="{{ $liked ? 'true' : 'false' }}" @class(['is-on' => $liked])><x-icon name="heart" width="15" height="15" /> {{ $comment->likes->count() ?: '' }} {{ $liked ? 'Curtido' : 'Curtir' }}</button>
            </form>
            <details>
                <summary style="cursor:pointer;list-style:none;display:inline-flex;gap:6px;align-items:center"><x-icon name="message" width="15" height="15" /> Responder</summary>
                <form method="POST" action="{{ $action }}" style="margin-top:8px">@csrf
                    <input type="hidden" name="parent_id" value="{{ $comment->id }}">
                    <label class="sr-only" for="r-{{ $comment->id }}">Resposta</label>
                    <textarea class="textarea" style="min-height:56px" id="r-{{ $comment->id }}" name="body" maxlength="1000" required placeholder="Responder a {{ $comment->user->shownName() }}…"></textarea>
                    <button class="btn btn-ghost btn-sm" type="submit" style="margin-top:6px">Responder</button>
                </form>
            </details>
            @can('delete', $comment)
                <form method="POST" action="{{ route('comments.destroy', $comment) }}" class="inline-form" data-confirm="Este comentário será removido." data-confirm-title="Excluir comentário?">@csrf @method('DELETE')
                    <button type="submit"><x-icon name="trash" width="15" height="15" /> Excluir</button>
                </form>
            @endcan
        </div>
    @endauth
    @if($comment->replies->isNotEmpty())
        <div class="replies">
            @foreach($comment->replies as $reply)
                <div class="comment" id="comentario-{{ $reply->id }}">
                    <div class="who"><a href="{{ route('profile.show', $reply->user->username) }}">{{ $reply->user->shownName() }}</a><span class="when">{{ $reply->created_at->diffForHumans() }}</span></div>
                    <p class="txt">{{ $reply->body }}</p>
                    @auth @can('delete', $reply)
                        <form method="POST" action="{{ route('comments.destroy', $reply) }}" class="inline-form review-actions" data-confirm="Esta resposta será removida." data-confirm-title="Excluir resposta?">@csrf @method('DELETE')
                            <button type="submit"><x-icon name="trash" width="15" height="15" /> Excluir</button>
                        </form>
                    @endcan @endauth
                </div>
            @endforeach
        </div>
    @endif
</div>
