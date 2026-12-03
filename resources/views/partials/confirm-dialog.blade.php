{{-- Modal global de confirmação (usado por qualquer <form data-confirm="..."> ou botão data-confirm). --}}
<dialog class="modal" id="confirm-dialog" aria-labelledby="confirm-title" aria-describedby="confirm-text">
    <div class="modal-icon" data-confirm-icon aria-hidden="true"><x-icon name="alert" /></div>
    <h3 id="confirm-title" data-confirm-title>Tem certeza?</h3>
    <p class="text-2" id="confirm-text" data-confirm-text></p>
    <p class="error-text" data-confirm-error hidden role="alert"></p>
    <div class="actions">
        <button type="button" class="btn btn-ghost" data-confirm-no>Cancelar</button>
        <button type="button" class="btn btn-danger" data-confirm-yes>Confirmar</button>
    </div>
</dialog>
