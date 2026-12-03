@php
    $__title = trim($__env->yieldContent('title'));
    $__full = $__title ? $__title.' · Track Score' : 'Track Score — Your music, your history, your perspective';
    $__desc = trim($__env->yieldContent('description')) ?: 'Track Score é o lugar para descobrir, avaliar e organizar a sua vida musical: notas de 0 a 5, biblioteca, favoritos, listas e estatísticas.';
@endphp
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="ts-user" content="{{ auth()->id() }}">
<title>{{ $__full }}</title>
<meta name="description" content="{{ $__desc }}">
<meta name="theme-color" content="#0A1F44">
<link rel="icon" href="{{ asset('brand/favicon.svg') }}" type="image/svg+xml">
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
<link rel="apple-touch-icon" href="{{ asset('brand/icon-180.png') }}">
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<meta property="og:site_name" content="Track Score">
<meta property="og:type" content="website">
<meta property="og:title" content="{{ $__full }}">
<meta property="og:description" content="{{ $__desc }}">
<meta property="og:image" content="{{ asset('brand/og-image.png') }}">
<meta property="og:url" content="{{ url()->current() }}">
<meta name="twitter:card" content="summary_large_image">
@stack('head')
@vite(['resources/css/app.css', 'resources/css/liquid.css', 'resources/js/app.js'])
