@extends('layouts.app')
@section('title', 'Página não encontrada')
@section('content')
<div class="container page" style="max-width:640px">
    <x-empty icon="compass" title="Não encontramos essa página" text="O link pode estar errado ou o conteúdo foi removido. Tente buscar pelo que procura."><a class="btn btn-primary" href="{{ route('search') }}">Buscar</a> <a class="btn btn-ghost" href="{{ route('home') }}">Início</a></x-empty>
</div>
@endsection
