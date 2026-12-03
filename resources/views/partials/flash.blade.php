{{-- Mensagens de sessão e erros de validação entram no serviço global de toasts (resources/js/toasts.js). --}}
<div class="toasts" data-toasts aria-live="polite" aria-atomic="false" role="region" aria-label="Avisos"></div>
@php
    $__flash = [];
    if (session('status')) $__flash[] = ['type' => 'success', 'message' => session('status')];
    if (session('error')) $__flash[] = ['type' => 'error', 'message' => session('error'), 'sticky' => true];
    if (session('warning')) $__flash[] = ['type' => 'warning', 'message' => session('warning')];
    if (session('info')) $__flash[] = ['type' => 'info', 'message' => session('info')];
    if ($errors->any() && ! request()->routeIs('login', 'register', 'password.*', 'settings.*'))
        $__flash[] = ['type' => 'error', 'message' => $errors->first(), 'sticky' => true];
@endphp
@if($__flash)<script type="application/json" id="flash-data">@json($__flash)</script>@endif
