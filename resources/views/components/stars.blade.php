@props(['value' => 0, 'size' => 16])
<span class="stars" style="--v: {{ (float) $value }}; --size: {{ $size }}px" role="img" aria-label="Nota {{ number_format((float) $value, 1, ',', '') }} de 5"></span>
