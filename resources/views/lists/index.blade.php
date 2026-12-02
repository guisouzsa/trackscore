@extends('layouts.app')
@section('title', 'Listas')
@section('content')
<div class="container page">
    <div class="page-head">
        <div><p class="eyebrow">Listas</p><h1>Listas e coleções</h1><p class="lead">Organize álbuns e músicas em coleções com a sua cara — e descubra as de outras pessoas.</p></div>
        @auth<a class="btn btn-primary" href="{{ route('lists.create') }}"><x-icon name="plus" /> Nova lista</a>@else<a class="btn btn-primary" href="{{ route('login') }}">Entrar para criar</a>@endauth
    </div>
    @auth
        <x-section title="Minhas listas" style="margin-top:0">
            @if($mine->isEmpty())
                <x-empty icon="list" title="Você ainda não criou listas" text="Exemplos: “Melhores álbuns de 2026”, “Para ouvir à noite”, “Música brasileira”."><a class="btn btn-primary" href="{{ route('lists.create') }}">Criar minha primeira lista</a></x-empty>
            @else
                <div class="grid-covers" style="grid-template-columns:repeat(auto-fill,minmax(220px,1fr))">@foreach($mine as $l)<x-list-card :list="$l" />@endforeach</div>
            @endif
        </x-section>
    @endauth
    <x-section title="Listas da comunidade" :style="auth()->check() ? '' : 'margin-top:0'">
        @if($popular->isEmpty())<x-empty icon="list" title="Nenhuma lista pública ainda" />
        @else<div class="grid-covers" style="grid-template-columns:repeat(auto-fill,minmax(220px,1fr))">@foreach($popular as $l)<x-list-card :list="$l" />@endforeach</div>{{ $popular->links() }}@endif
    </x-section>
</div>
@endsection
