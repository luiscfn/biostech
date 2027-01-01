<div class="modal-confirmacao" id="modal-confirmar-exclusao" role="dialog" aria-modal="true" aria-labelledby="modal-confirmar-exclusao-titulo">
    <div class="modal-confirmacao-caixa">
        <h4 id="modal-confirmar-exclusao-titulo">Confirma&ccedil;&atilde;o</h4>
        <p id="modal-confirmar-exclusao-msg" style="margin:10px 0 24px; font-size:14px; color:#2a3a55;"></p>
        <div id="modal-confirmar-exclusao-detalhe" class="alert alert-warning" style="display:none; margin:-10px 0 20px; text-align:left; font-size:13px; line-height:1.45;"></div>
        <div class="modal-confirmacao-acoes" style="justify-content:center;">
            <button type="button" class="botao perigo pequeno" id="modal-confirmar-exclusao-sim">Sim</button>
            <button type="button" class="botao secundario pequeno" id="modal-confirmar-exclusao-nao">N&atilde;o</button>
        </div>
    </div>
</div>

<script>
(function () {
    var modal = document.getElementById('modal-confirmar-exclusao');
    var msgEl = document.getElementById('modal-confirmar-exclusao-msg');
    var detalheEl = document.getElementById('modal-confirmar-exclusao-detalhe');
    var btnSim = document.getElementById('modal-confirmar-exclusao-sim');
    var btnNao = document.getElementById('modal-confirmar-exclusao-nao');
    if (!modal || !msgEl || !btnSim || !btnNao) { return; }

    var pendente = null;
    var aoConfirmar = null;

    function fechar() {
        modal.classList.remove('visivel');
        pendente = null;
        aoConfirmar = null;
    }

    function abrir(mensagem, acao, callback, detalhe) {
        msgEl.textContent = mensagem || 'Confirma a operação?';
        if (detalheEl) {
            detalheEl.textContent = detalhe || '';
            detalheEl.style.display = detalhe ? 'block' : 'none';
        }
        pendente = acao || null;
        aoConfirmar = typeof callback === 'function' ? callback : null;
        modal.classList.add('visivel');
        btnNao.focus();
    }

    window.confirmarSistema = function (mensagem, callback, detalhe) {
        abrir(mensagem, null, callback, detalhe);
    };

    window.avisoSistema = function (mensagem) {
        var antigo = document.getElementById('modal-aviso-sistema');
        if (antigo && antigo.parentNode) { antigo.parentNode.removeChild(antigo); }

        var aviso = document.createElement('div');
        aviso.className = 'modal-confirmacao visivel';
        aviso.id = 'modal-aviso-sistema';
        aviso.setAttribute('role', 'dialog');
        aviso.setAttribute('aria-modal', 'true');
        aviso.innerHTML = '<div class="modal-confirmacao-caixa">'
            + '<h4>Atenção</h4>'
            + '<div class="alert alert-warning"></div>'
            + '<div class="modal-confirmacao-acoes"><button type="button" class="botao pequeno">Ok</button></div>'
            + '</div>';
        var alertaAviso = aviso.querySelector('.alert');
        alertaAviso.textContent = mensagem || '';
        alertaAviso.style.whiteSpace = 'pre-line';
        document.body.appendChild(aviso);

        var ok = aviso.querySelector('button');

        function fecharAviso() {
            document.removeEventListener('keydown', esc);
            if (aviso.parentNode) { aviso.parentNode.removeChild(aviso); }
        }

        function esc(ev) {
            if (ev.key === 'Escape') { fecharAviso(); }
        }

        ok.addEventListener('click', fecharAviso);
document.addEventListener('keydown', esc);
        ok.focus();
    };

    btnNao.addEventListener('click', fechar);
document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape' && modal.classList.contains('visivel')) { fechar(); }
    });

    btnSim.addEventListener('click', function () {
        var callback = aoConfirmar;
        var acao = pendente;

        if (callback) {
            fechar();
            callback();
            return;
        }

        if (!acao) { fechar(); return; }
        fechar();
        if (acao.tipo === 'form') {
            var form = acao.el;
            var submitter = acao.submitter;
            if (submitter && typeof form.requestSubmit === 'function') {
                form.__confirmadoExclusao = true;
                try {
                    form.requestSubmit(submitter);
                    return;
                } catch (e) {
                    form.__confirmadoExclusao = false;
                }
            }
            form.submit();
        } else if (acao.tipo === 'link') {
            window.location.href = acao.href;
        } else if (acao.tipo === 'button-form') {
            var btn = acao.btn;
            var form = acao.form;
            if (btn.getAttribute('formaction')) {
                form.setAttribute('action', btn.getAttribute('formaction'));
            }
            if (typeof form.requestSubmit === 'function') {
                try {
                    form.requestSubmit(btn);
                    return;
                } catch (e) {
                    // fallback abaixo
                }
            }
            form.submit();
        }
    });

    document.addEventListener('click', function (ev) {
        var el = ev.target.closest('[data-confirmar-exclusao]');
        if (!el) { return; }

        var mensagem = el.getAttribute('data-confirmar-exclusao');
        if (!mensagem) { return; }
        var detalhe = el.getAttribute('data-confirmar-detalhe') || '';

        if (el.tagName === 'A' && el.href) {
            ev.preventDefault();
            abrir(mensagem, { tipo: 'link', href: el.href }, null, detalhe);
            return;
        }

        if ((el.tagName === 'BUTTON' || el.tagName === 'INPUT') && el.form) {
            // Valida antes de confirmar (não confirma formulário inválido)
            if (el.type !== 'button' && typeof el.form.checkValidity === 'function' && !el.form.checkValidity()) {
                if (typeof el.form.reportValidity === 'function') { el.form.reportValidity(); }
                return;
            }
            ev.preventDefault();
            abrir(mensagem, { tipo: 'button-form', btn: el, form: el.form }, null, detalhe);
            return;
        }
    });

    document.addEventListener('submit', function (ev) {
        var form = ev.target;
        if (!form || !form.getAttribute) { return; }
        var mensagem = form.getAttribute('data-confirmar-exclusao');
        if (!mensagem) { return; }
        if (ev.submitter && ev.submitter.hasAttribute && ev.submitter.hasAttribute('data-sem-confirmar')) { return; }
        var detalhe = form.getAttribute('data-confirmar-detalhe') || '';
        if (form.__confirmadoExclusao) { form.__confirmadoExclusao = false; return; }
        if (typeof form.validarObrigatorios === 'function' && form.validarObrigatorios(ev) === false) {
            ev.preventDefault();
            return;
        }
        ev.preventDefault();
        abrir(mensagem, { tipo: 'form', el: form, submitter: ev.submitter || null }, null, detalhe);
    });
})();
</script>
