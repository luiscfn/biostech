/**
 * BIOSTECH - navegacao por Enter.
 *
 * A tecla Enter nos campos de formulario nao envia mais o formulario e nao
 * aciona botoes de gravar/alterar/apagar/cancelar. Em vez disso, o foco vai
 * para o proximo campo visivel da tela.
 *
 * Excecoes:
 *  - textarea: Enter continua criando uma nova linha;
 *  - botoes e links: Enter aciona apenas o elemento que esta com o foco.
 */
(function () {
    'use strict';

    var TIPOS_IGNORADOS = {
        hidden: true,
        submit: true,
        button: true,
        reset: true,
        image: true,
        file: true
    };

    function tagDe(el) {
        return (el && el.tagName ? el.tagName : '').toLowerCase();
    }

    function tipoDe(el) {
        return (el && el.getAttribute ? (el.getAttribute('type') || 'text') : 'text').toLowerCase();
    }

    function ehCampoNavegavel(el) {
        var tag = tagDe(el);

        if (tag === 'select') {
            return true;
        }

        if (tag !== 'input') {
            return false;
        }

        return !TIPOS_IGNORADOS[tipoDe(el)];
    }

    function estaVisivel(el) {
        if (!el.getClientRects || el.getClientRects().length === 0) {
            return false;
        }

        var estilo = window.getComputedStyle(el);

        return estilo.display !== 'none' && estilo.visibility !== 'hidden';
    }

    function estaHabilitado(el) {
        if (el.disabled) {
            return false;
        }

        if (el.matches) {
            try {
                return !el.matches(':disabled');
            } catch (e) {
                return true;
            }
        }

        return true;
    }

    function camposDaTela() {
        var todos = document.querySelectorAll('input, select, textarea');
        var lista = [];

        for (var i = 0; i < todos.length; i++) {
            var el = todos[i];

            if (!ehCampoNavegavel(el) || !estaHabilitado(el) || !estaVisivel(el)) {
                continue;
            }

            if (el.tabIndex < 0) {
                continue;
            }

            lista.push(el);
        }

        return lista;
    }

    function irParaProximoCampo(atual) {
        var campos = camposDaTela();
        var indice = campos.indexOf(atual);

        if (indice === -1) {
            // Fallback para campos fora da lista (ex.: tabindex="-1"):
            // procura o primeiro campo que aparece depois dele na tela.
            for (var i = 0; i < campos.length; i++) {
                if (atual.compareDocumentPosition(campos[i]) & 4) { // DOCUMENT_POSITION_FOLLOWING
                    campos[i].focus();
                    return;
                }
            }

            return;
        }

        var proximo = campos[indice + 1];

        if (proximo) {
            proximo.focus();
        }
    }

    // Marca que o Enter atual esta sendo usado para navegar. Serve para
    // impedir que o keypress seguinte (em alguns navegadores) dispare o
    // submit do formulario ou insira texto no campo que acabou de receber foco.
    var navegandoComEnter = false;

    document.addEventListener('keydown', function (ev) {
        if (ev.key !== 'Enter' && ev.keyCode !== 13) {
            return;
        }

        // Nao interfere em Enter usado por composicao de texto (IME/accentos).
        if (ev.isComposing || ev.keyCode === 229) {
            return;
        }

        // Atalhos com modificadores continuam com o comportamento original.
        if (ev.ctrlKey || ev.altKey || ev.metaKey) {
            return;
        }

        var alvo = ev.target;
        var tag = tagDe(alvo);

        if (!alvo || !tag) {
            return;
        }

        // Textarea continua aceitando quebra de linha.
        if (tag === 'textarea') {
            return;
        }

        // Botoes e links so sao acionados quando o proprio elemento tem foco.
        if (tag === 'button' || tag === 'a') {
            return;
        }

        if (!ehCampoNavegavel(alvo)) {
            return;
        }

        // Impede o submit implicito do formulario (e o clique automatico no
        // primeiro botao de salvar) antes de mover o foco.
        ev.preventDefault();
        ev.stopPropagation();

        navegandoComEnter = true;
        window.setTimeout(function () { navegandoComEnter = false; }, 0);

        irParaProximoCampo(alvo);
    }, true);

    document.addEventListener('keypress', function (ev) {
        if (!navegandoComEnter) {
            return;
        }

        if (ev.key === 'Enter' || ev.keyCode === 13) {
            ev.preventDefault();
            ev.stopPropagation();
        }
    }, true);
})();
