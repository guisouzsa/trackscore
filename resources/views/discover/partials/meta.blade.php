@php
    $when = $v['updated'] ? \Illuminate\Support\Carbon::createFromTimestamp($v['updated'])->locale('pt_BR')->diffForHumans() : null;
    $parts = [];
    if ($v['state'] === 'stale') $parts[] = 'Dados em cache';
    if ($when) $parts[] = ($v['state'] === 'fresh' ? 'Atualizado ' : 'atualizados ').$when;
    $parts[] = $v['def']['source'];
@endphp
{{ $v['state'] === 'missing' ? 'Buscando em '.$v['def']['source'].'…' : implode(' · ', $parts) }}
