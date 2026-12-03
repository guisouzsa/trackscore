{{-- Modal global de alterações não salvas (veja resources/js/guard.js). Só abre quando há edição pendente e o usuário tenta sair. --}}
<dialog class="modal modal-unsaved" id="unsaved-dialog" aria-labelledby="unsaved-title" aria-describedby="unsaved-text">
    <div class="modal-icon" aria-hidden="true"><x-icon name="edit" /></div>
    <h3 id="unsaved-title">Você tem alterações não salvas.</h3>
    <p class="text-2" id="unsaved-text">Suas alterações ainda não foram salvas. O que deseja fazer?</p>
    <p class="modal-what" data-unsaved-what></p>
    <p class="error-text" data-unsaved-error hidden role="alert"></p>
    <div class="actions">
        <button type="button" class="btn btn-primary" data-unsaved="save">Salvar e sair</button>
        <button type="button" class="btn btn-ghost btn-discard" data-unsaved="discard">Descartar alterações</button>
        <button type="button" class="btn btn-ghost" data-unsaved="stay">Continuar editando</button>
    </div>
</dialog>
