<section class="panel" style="max-width:640px">
    <dl class="about-list">
        <div><dt>Nome</dt><dd>{{ $user->shownName() }}</dd></div>
        <div><dt>Usuário</dt><dd>{{ '@'.$user->username }}</dd></div>
        @if($user->bio)<div><dt>Bio</dt><dd style="white-space:pre-line">{{ $user->bio }}</dd></div>@endif
        @if($user->location)<div><dt>Localização</dt><dd>{{ $user->location }}</dd></div>@endif
        <div><dt>No Track Score desde</dt><dd>{{ $user->created_at->translatedFormat('d \d\e F \d\e Y') }}</dd></div>
        @if(! empty($user->links))<div><dt>Links</dt><dd class="links-list">@foreach($user->links as $l)<a class="chip" href="{{ $l['url'] }}" target="_blank" rel="me nofollow noopener ugc">{{ $l['label'] }}</a>@endforeach</dd></div>@endif
        @if($isMe)<div><dt>ID da conta (permanente)</dt><dd><code style="font-size:.84rem">{{ $user->uuid }}</code><p class="hint">Só você vê este identificador. Ele não muda mesmo que você troque o nome de usuário.</p></dd></div>@endif
    </dl>
    @if($isMe)<a class="btn btn-ghost" style="margin-top:var(--s-4)" href="{{ route('settings.edit') }}"><x-icon name="edit" /> Editar perfil</a>@endif
</section>
