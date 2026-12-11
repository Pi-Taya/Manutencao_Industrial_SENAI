<dialog class="confirm-dialog" id="app-confirm-dialog" aria-labelledby="confirm-dialog-title" aria-describedby="confirm-dialog-message">
    <section class="confirm-dialog-card">
        <span class="confirm-dialog-mark" aria-hidden="true">!</span>
        <h2 id="confirm-dialog-title">Confirmar ação</h2>
        <p id="confirm-dialog-message">Confirme se deseja continuar.</p>
        <div class="confirm-dialog-actions">
            <button type="button" class="btn-secondary" data-confirm-cancel autofocus>Cancelar</button>
            <button type="button" class="button" data-confirm-accept>Confirmar</button>
        </div>
    </section>
</dialog>

<script>
    (() => {
        const caixaDialogo = document.getElementById('app-confirm-dialog');
        if (!caixaDialogo) return;

        const titulo = caixaDialogo.querySelector('#confirm-dialog-title');
        const mensagem = caixaDialogo.querySelector('#confirm-dialog-message');
        const destaque = caixaDialogo.querySelector('.confirm-dialog-mark');
        const botaoConfirmar = caixaDialogo.querySelector('[data-confirm-accept]');
        const botaoCancelar = caixaDialogo.querySelector('[data-confirm-cancel]');
        let formularioPendente = null;
        let botaoAcionadorPendente = null;

        document.addEventListener('submit', (evento) => {
            const formulario = evento.target;
            if (!(formulario instanceof HTMLFormElement) || !formulario.dataset.confirmMessage) return;
            if (formulario.dataset.confirmed === 'true') {
                delete formulario.dataset.confirmed;
                return;
            }

            const nomeCampoStatus = formulario.dataset.confirmWhenStatus;
            const campoStatus = nomeCampoStatus ? formulario.elements.namedItem(nomeCampoStatus) : null;
            const valorEsperado = formulario.dataset.confirmWhenValue || 'Concluída';
            if (nomeCampoStatus && (!campoStatus || campoStatus.value !== valorEsperado)) return;

            evento.preventDefault();
            formularioPendente = formulario;
            botaoAcionadorPendente = evento.submitter || null;
            titulo.textContent = formulario.dataset.confirmTitle || 'Confirmar ação';
            mensagem.textContent = formulario.dataset.confirmMessage;
            botaoConfirmar.textContent = formulario.dataset.confirmAccept || 'Confirmar';
            destaque.classList.toggle('is-danger', formulario.dataset.confirmTone === 'danger');
            caixaDialogo.showModal();
        });

        botaoCancelar.addEventListener('click', () => caixaDialogo.close());
        caixaDialogo.addEventListener('close', () => {
            formularioPendente = null;
            botaoAcionadorPendente = null;
        });

        botaoConfirmar.addEventListener('click', () => {
            if (!formularioPendente || !formularioPendente.reportValidity()) return;

            const formulario = formularioPendente;
            const botaoAcionador = botaoAcionadorPendente;
            formularioPendente = null;
            botaoAcionadorPendente = null;
            formulario.dataset.confirmed = 'true';
            caixaDialogo.close();

            if (botaoAcionador) {
                formulario.requestSubmit(botaoAcionador);
            } else {
                formulario.requestSubmit();
            }
        });
    })();
</script>
