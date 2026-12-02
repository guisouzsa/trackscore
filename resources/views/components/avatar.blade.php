@props(['user', 'size' => null])
<span {{ $attributes->class(['avatar', $size]) }}>@if($user->avatar_url)<img src="{{ $user->avatar_url }}" alt="" loading="lazy">@else{{ $user->initials() }}@endif</span>
