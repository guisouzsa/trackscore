@props(['list'])
@php $covers = $list->coverUrls(4); @endphp
<a href="{{ $list->url() }}" class="list-card card">
    <div class="mosaic {{ count($covers) < 2 ? 'single' : '' }}">
        @forelse($covers as $c)<x-cover :src="$c" :size="250" />@empty<x-cover :alt="$list->title" />@endforelse
    </div>
    <div class="card-title">{{ $list->title }}</div>
    <div class="card-sub">por {{ '@'.$list->user->username }} · {{ ($list->albums_count ?? $list->albums->count()) + ($list->tracks_count ?? 0) }} itens{{ $list->is_public ? '' : ' · privada' }}</div>
    @if(($list->likes_count ?? 0) > 0)<div class="card-meta"><x-icon name="heart" width="13" height="13" /> {{ $list->likes_count }}</div>@endif
</a>
