@extends('layouts.app')
@section('title', ($which === 'seguidores' ? 'Seguidores' : 'Seguindo').' de '.$user->shownName())
@section('content')
<div class="container page" style="max-width:760px">
    <p class="eyebrow"><a href="{{ route('profile.show', $user->username) }}">← {{ $user->shownName() }}</a></p>
    <h1 style="margin-bottom:var(--s-5)">{{ $which === 'seguidores' ? 'Seguidores' : 'Seguindo' }}</h1>
    @forelse($people as $p)
        <div class="media-row panel-flat" style="margin-bottom:8px">
            <a href="{{ route('profile.show', $p->username) }}"><x-avatar :user="$p" /></a>
            <div class="grow"><a class="t" style="display:block" href="{{ route('profile.show', $p->username) }}">{{ $p->shownName() }}</a><div class="s">{{ '@'.$p->username }}</div></div>
            @auth @if(auth()->id() !== $p->id)
                @if($myFollowing->contains($p->id))<form method="POST" action="{{ route('unfollow', $p->username) }}" data-confirm="Você deixará de ver as avaliações de {{ $p->shownName() }} no seu feed." data-confirm-title="Deixar de seguir?" data-confirm-action="Deixar de seguir">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm" type="submit">Seguindo</button></form>
                @else<form method="POST" action="{{ route('follow', $p->username) }}">@csrf<button class="btn btn-primary btn-sm" type="submit">Seguir</button></form>@endif
            @endif @endauth
        </div>
    @empty
        <x-empty icon="users" :title="$which === 'seguidores' ? 'Nenhum seguidor ainda' : 'Não segue ninguém ainda'" />
    @endforelse
    {{ $people->links() }}
</div>
@endsection
