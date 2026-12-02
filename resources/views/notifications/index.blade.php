@extends('layouts.app')
@section('title', 'Notificações')
@section('content')
<div class="container page" style="max-width:760px">
    <div class="page-head"><div><p class="eyebrow">Atividade</p><h1>Notificações</h1></div>
        @if($unread)<form method="POST" action="{{ route('notifications.read') }}">@csrf<button class="btn btn-ghost" type="submit"><x-icon name="check" /> Marcar todas como lidas</button></form>@endif</div>
    @forelse($notifications as $n)
        @php $d = $n->data; @endphp
        <a class="media-row panel-flat" style="margin-bottom:8px;{{ $n->read_at ? 'opacity:.7' : 'border-color:rgb(90 160 220 / .45)' }}" href="{{ $d['url'] ?? '#' }}">
            <span class="avatar">@if(! empty($d['actor_avatar']))<img src="{{ $d['actor_avatar'] }}" alt="">@else{{ mb_strtoupper(mb_substr($d['actor_name'] ?? '?', 0, 1)) }}@endif</span>
            <div class="grow"><div class="t" style="white-space:normal">{{ $d['text'] ?? 'Nova notificação' }}</div><div class="s">{{ $n->created_at->diffForHumans() }}</div></div>
            @unless($n->read_at)<span class="tag tag-brand">nova</span>@endunless
        </a>
    @empty
        <x-empty icon="bell" title="Nenhuma notificação" text="Você será avisado quando alguém seguir você, curtir ou comentar suas avaliações e listas." />
    @endforelse
    {{ $notifications->links() }}
</div>
@endsection
