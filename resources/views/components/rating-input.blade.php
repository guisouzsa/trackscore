@props(['value' => null, 'name' => 'rating'])
<div class="rating-input" data-rating>
    <div class="rt-stars">
        <span class="rt-visual">
            <span class="stars"></span>
            <input type="range" name="{{ $name }}" min="0.5" max="5" step="0.5" value="{{ $value ?? 0.5 }}" data-unset="{{ $value ? 0 : 1 }}" aria-label="Nota de 0,5 a 5">
        </span>
        <span class="rt-value" aria-live="polite">—</span>
        @if($value === null)<span class="hint">Arraste ou use as setas ← →</span>@endif
    </div>
    <p class="error-text" data-rating-error hidden>Escolha uma nota antes de salvar.</p>
</div>
