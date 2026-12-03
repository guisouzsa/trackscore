@props(['user', 'size' => null])
{{-- Sem foto, o avatar padrão é a estrela da marca sobre azul-marinho. --}}
<span {{ $attributes->class(['avatar', $size]) }}>@if($user->avatar_url)<img src="{{ $user->avatar_url }}" alt="" loading="lazy">@else<svg class="avatar-star" viewBox="0 0 64 64" aria-hidden="true"><path fill="#dce8ff" d="M32,32 24.59,21.81 32,3 39.41,21.81 59.58,23.04 43.98,35.89 49.05,55.46 32,44.6 14.95,55.46 20.02,35.89 4.42,23.04 24.59,21.81Z"/><path fill="#fff" d="M32,32 32,3 39.41,21.81 59.58,23.04 43.98,35.89 49.05,55.46 32,44.6Z"/></svg>@endif</span>
