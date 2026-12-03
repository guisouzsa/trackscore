@extends('layouts.app')
@section('title', 'Notificações')
@section('content')
<div class="container page" style="max-width:760px">
    <div class="page-head"><div><p class="eyebrow">Atividade</p><h1>Notificações</h1></div>
        @if($unread)<form method="POST" action="{{ route('notifications.read') }}">@csrf<button class="btn btn-ghost" type="submit"><x-icon name="check" /> Marcar todas como lidas</button></form>@endif</div>
    @forelse($notifications as $n)
        @php $d = $n->data; @endphp
        <div class="notif-item panel-flat {{ $n->read_at ? '' : 'is-unread' }}" style="margin-bottom:8px;border:1px solid var(--line);border-radius:var(--r-md)">
            <a class="notif-link" href="{{ $d['url'] ?? '#' }}">
                <span class="avatar sm">@if(! empty($d['actor_avatar']))<img src="{{ $d['actor_avatar'] }}" alt="">@else{{ mb_strtoupper(mb_substr($d['actor_name'] ?? 'T', 0, 1)) }}@endif</span>
                <span class="notif-txt"><span>{{ $d['text'] ?? 'Nova notificação' }}</span><time datetime="{{ $n->created_at->toIso8601String() }}">{{ $n->created_at->diffForHumans() }}</time></span>
                @unless($n->read_at)<span class="notif-dot" aria-label="não lida"></span>@endunless
            </a>
            <div class="notif-item-tools" style="opacity:1">
                @unless($n->read_at)
                    <form method="POST" action="{{ route('notifications.read-one', $n->id) }}">@csrf<button class="icon-btn sm" type="submit" title="Marcar como lida" aria-label="Marcar como lida"><x-icon name="check" /></button></form>
                @endunless
                <form method="POST" action="{{ route('notifications.destroy', $n->id) }}" data-confirm="Esta notificação será removida da sua lista." data-confirm-title="Excluir notificação?" data-confirm-action="Excluir">@csrf @method('DELETE')<button class="icon-btn sm" type="submit" title="Excluir" aria-label="Excluir notificação"><x-icon name="trash" /></button></form>
            </div>
        </div>
    @empty
        <x-empty icon="bell" title="Nenhuma notificação" text="Você será avisado quando alguém seguir você, curtir ou comentar suas avaliações e listas." />
    @endforelse
    {{ $notifications->links() }}
</div>
@endsection
