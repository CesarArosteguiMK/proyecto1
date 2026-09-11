<div class="modal fade" id="vacancyAuthorizationModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="vacancyAuthorizationForm">
                <input id="vacancyAuthorizationId" type="hidden">
                <input id="vacancyAuthorizationDecision" type="hidden">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="vacancyAuthorizationTitle">Aprobar vacante</h5>
                        <small class="text-muted" id="vacancyAuthorizationSubtitle">Registra el dictamen de autorización.</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label for="vacancyAuthorizationComment" class="form-label" id="vacancyAuthorizationCommentLabel">Comentario de autorización</label>
                    <textarea id="vacancyAuthorizationComment" class="form-control" rows="4" placeholder="Comentario opcional"></textarea>
                    <small class="text-muted d-block mt-2">El dictamen bloqueará la edición de la vacante.</small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success" id="vacancyAuthorizationSubmit">Confirmar aprobación</button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal fade" id="vacancyCancellationModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="vacancyCancellationForm">
                <input id="vacancyCancellationId" type="hidden">
                <input id="vacancyCancellationAction" type="hidden" value="cancelar">
                <div class="modal-header"><div><h5 class="modal-title" id="vacancyCancellationTitle">Cancelar vacante</h5><small class="text-muted" id="vacancyCancellationSubtitle">Esta acción detiene la vacante; no existe cierre parcial.</small></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body"><label for="vacancyCancellationReason" class="form-label" id="vacancyCancellationReasonLabel">Motivo de cancelación <span class="text-danger">*</span></label><textarea id="vacancyCancellationReason" class="form-control" rows="4" maxlength="250" required placeholder="Explica por qué se cancela la vacante"></textarea></div>
                <div class="modal-footer"><button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Volver</button><button type="submit" class="btn btn-danger" id="vacancyCancellationSubmit">Confirmar cancelación</button></div>
            </form>
        </div>
    </div>
</div>
