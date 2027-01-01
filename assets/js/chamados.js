/**
 * BIOSTECH - Chamados / OS (ficha)
 *
 * Responsabilidades:
 *   - confirmar (Sim/Nao) antes de salvar formularios marcados com
 *     data-confirmacao="Confirma Inclusão/Alteração do Registro?";
 *   - botao Cancelar ([data-cancelar-form]) que descarta a inclusao ou a
 *     alteracao em andamento e limpa os campos do formulario.
 */
(function () {
    'use strict';

    function confirmar(mensagem, callback) {
        if (typeof window.confirmarSistema === 'function') {
            window.confirmarSistema(mensagem, callback);
            return;
        }

        if (window.confirm(mensagem)) {
            callback();
        }
    }

    document.addEventListener('submit', function (e) {
        var form = e.target;

        if (!form || !form.getAttribute) {
            return;
        }

        var mensagem = form.getAttribute('data-confirmacao');

        if (!mensagem) {
            return;
        }

        e.preventDefault();

        if (typeof form.validarObrigatorios === 'function' && !form.validarObrigatorios(e)) {
            return;
        }

        if (typeof form.reportValidity === 'function' && !form.reportValidity()) {
            return;
        }

        confirmar(mensagem, function () { form.submit(); });
    });

    // Exibe, em dialogo com botao Ok, a lista de campos obrigatorios faltando.
    window.chamadoAvisarCamposObrigatorios = function (campos) {
        var mensagem = 'Preencha os campos obrigatórios:\n- ' + campos.join('\n- ');

        if (typeof window.avisoSistema === 'function') {
            window.avisoSistema(mensagem);
        } else {
            window.alert(mensagem);
        }
    };

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-cancelar-form]');

        if (!btn) {
            return;
        }

        e.preventDefault();

        var form = btn.getAttribute('form')
            ? document.getElementById(btn.getAttribute('form'))
            : btn.closest('form');

        if (!form) {
            return;
        }

        form.reset();

        var primeiro = form.querySelector('input:not([type=hidden]):not([readonly]), select, textarea');

        if (primeiro) {
            primeiro.focus();
        }
    });
})();
