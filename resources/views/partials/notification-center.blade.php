@auth
@php
    $notifUnread = auth()->user()->unreadNotifications()->count();
    $notifLatest = auth()->user()->notifications()->orderByDesc('created_at')->orderByDesc('id')->value('id');
@endphp
{{-- Central de notificações global. Uma única instância (resources/js/notifications.js).
     Sem JavaScript, o botão continua sendo um link para a página completa. --}}
<div class="notif" data-notifications
     data-unread="{{ $notifUnread }}" data-latest="{{ $notifLatest }}"
     data-url-list="{{ route('notifications.list') }}" data-url-summary="{{ route('notifications.summary') }}"
     data-url-read-all="{{ route('notifications.read') }}" data-url-read-one="{{ url('/notificacoes') }}/:id/lida" data-url-delete="{{ url('/notificacoes') }}/:id"
     data-url-page="{{ route('notifications.index') }}">
    <a class="icon-btn" href="{{ route('notifications.index') }}" data-notif-btn aria-label="Notificações{{ $notifUnread ? ' ('.$notifUnread.' não lidas)' : '' }}" aria-haspopup="dialog" aria-expanded="false" aria-controls="notif-panel">
        <x-icon name="bell" />
        <span class="notif-badge" data-notif-badge @if(! $notifUnread) hidden @endif>{{ $notifUnread > 99 ? '99+' : $notifUnread }}</span>
    </a>
    <div class="notif-panel" id="notif-panel" role="dialog" aria-label="Central de notificações" hidden data-notif-panel>
        <div class="notif-head">
            <h2>Notificações</h2>
            <div class="notif-tools">
                <button type="button" class="icon-btn sm" data-notif-readall title="Marcar todas como lidas" aria-label="Marcar todas como lidas"><x-icon name="check" /></button>
                <button type="button" class="icon-btn sm" data-notif-expand title="Expandir" aria-label="Expandir painel" aria-pressed="false"><x-icon name="arrow-up" /></button>
                <button type="button" class="icon-btn sm" data-notif-close title="Fechar" aria-label="Fechar notificações"><x-icon name="x" /></button>
            </div>
        </div>
        <div class="notif-tabs" role="tablist" aria-label="Filtrar notificações">
            <button type="button" role="tab" aria-selected="true" data-notif-tab="todas">Todas</button>
            <button type="button" role="tab" aria-selected="false" data-notif-tab="nao-lidas">Não lidas</button>
            <select class="notif-cat" data-notif-cat aria-label="Categoria">
                <option value="">Categorias</option>
                <option value="seguidores">Seguidores</option>
                <option value="avaliacoes">Avaliações</option>
                <option value="listas">Listas</option>
                <option value="mencoes">Menções</option>
                <option value="plataforma">Plataforma</option>
            </select>
        </div>
        <div class="notif-body" data-notif-body tabindex="-1" aria-live="polite"></div>
        <div class="notif-foot"><a href="{{ route('notifications.index') }}">Ver página completa</a></div>
    </div>
</div>
@endauth
