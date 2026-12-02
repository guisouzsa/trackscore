@props(['icon' => 'music', 'title', 'text' => null])
<div {{ $attributes->class(['empty']) }}>
    <x-icon :name="$icon" />
    <h3>{{ $title }}</h3>
    @if($text)<p>{{ $text }}</p>@endif
    {{ $slot }}
</div>
