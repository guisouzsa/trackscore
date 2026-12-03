@if($isMe)<div style="margin-bottom:var(--s-4)"><a class="btn btn-primary btn-sm" href="{{ route('lists.create') }}"><x-icon name="plus" /> Nova lista</a></div>@endif
@if($lists->isEmpty())
    <x-empty icon="list" title="Nenhuma lista {{ $isMe ? 'ainda' : 'pública' }}" text="{{ $isMe ? 'Monte coleções de álbuns e músicas e compartilhe com a comunidade.' : '' }}" />
@else
    <div class="grid-covers" style="grid-template-columns:repeat(auto-fill,minmax(220px,1fr))">@foreach($lists as $l)<x-list-card :list="$l" />@endforeach</div>
@endif
