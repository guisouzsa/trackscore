@extends('layouts.app')
@section('title', $list->exists ? 'Editar lista' : 'Nova lista')
@section('content')
<div class="container page" style="max-width:720px">
    <div class="page-head"><div><p class="eyebrow">Listas</p><h1>{{ $list->exists ? 'Editar lista' : 'Nova lista' }}</h1></div></div>
    <form method="POST" action="{{ $list->exists ? route('lists.update', $list) : route('lists.store') }}" class="panel" data-guard="{{ $list->exists ? 'Edição da lista' : 'Nova lista' }}" data-draft>
        @csrf @if($list->exists) @method('PUT') @endif
        <div class="field"><label for="title">Nome da lista</label>
            <input class="input @error('title') is-invalid @enderror" id="title" name="title" value="{{ old('title', $list->title) }}" maxlength="100" required autofocus placeholder="Ex.: Melhores álbuns de 2026">
            @error('title')<span class="error-text" role="alert">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="description">Descrição <span class="muted">(opcional)</span></label>
            <textarea class="textarea" id="description" name="description" maxlength="1000">{{ old('description', $list->description) }}</textarea>@error('description')<span class="error-text" role="alert">{{ $message }}</span>@enderror</div>
        <label class="check" style="margin-bottom:var(--s-5)"><input type="checkbox" name="is_public" value="1" @checked(old('is_public', $list->is_public))> Lista pública (qualquer pessoa pode ver)</label>
        <div class="row"><button class="btn btn-primary" type="submit">{{ $list->exists ? 'Salvar' : 'Criar lista' }}</button><a class="btn btn-ghost" href="{{ $list->exists ? $list->load('user')->url() : route('lists.index') }}">Cancelar</a></div>
    </form>
    @if($list->exists)
        <form method="POST" action="{{ route('lists.destroy', $list) }}" style="margin-top:var(--s-5)" data-confirm="A lista “{{ $list->title }}” e seus comentários serão excluídos. Os álbuns e músicas continuam no catálogo." data-confirm-title="Excluir lista?">@csrf @method('DELETE')
            <button class="btn btn-danger" type="submit"><x-icon name="trash" /> Excluir lista</button></form>
    @endif
</div>
@endsection
