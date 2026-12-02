@props(['title', 'sub' => null, 'href' => null, 'more' => 'Ver tudo'])
<section {{ $attributes->class(['section']) }}>
    <div class="section-head">
        <div><h2>{{ $title }}</h2>@if($sub)<p class="sub">{{ $sub }}</p>@endif</div>
        @if($href)<a class="link" href="{{ $href }}">{{ $more }}</a>@endif
    </div>
    {{ $slot }}
</section>
