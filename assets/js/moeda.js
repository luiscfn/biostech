/**
 * BIOSTECH - moeda.js
 *
 * Mascara de valores financeiros no padrao brasileiro (999.999,99).
 *
 * Um campo e tratado como moeda quando:
 *   - possui o atributo data-moeda; ou
 *   - o name/id indica um valor financeiro (valor, preco, custo, desconto,
 *     multa, juros, saldo, limite, taxa, acrescimo, fixacao, total, ...).
 *
 * Campos que nao devem ser mascarados podem usar data-sem-moeda.
 * Percentuais, quantidades, medidas, datas e numeros de documento ficam
 * de fora automaticamente.
 */
(function () {
    'use strict';

    var RE_MOEDA = /(valor|preco|custo|desconto|multa|juros|saldo|limite|taxa|acrescimo|fixacao|viss|vliq|vdesp|total)/i;
    var RE_NAO_MOEDA = /(percent|perc\b|perc_|aliq|qtd|quantidade|dias|altura|largura|comprimento|frente|fundo|lado|profundidade|metros|prazo|parcela|numero|data|hora)/i;

    function paraNumero(valor) {
        if (typeof valor === 'number') {
            return isFinite(valor) ? valor : 0;
        }

        var texto = String(valor === undefined || valor === null ? '' : valor).trim();

        if (texto === '') {
            return 0;
        }

        texto = texto.replace(/[^\d,.-]/g, '');

        if (texto === '' || texto === '-' || texto === ',' || texto === '.') {
            return 0;
        }

        var negativo = texto.charAt(0) === '-';
        texto = texto.replace(/-/g, '');

        if (texto.indexOf(',') !== -1) {
            // Virgula decimal: pontos sao separadores de milhar.
            texto = texto.replace(/\./g, '').replace(',', '.');
        } else {
            var pontos = (texto.match(/\./g) || []).length;

            if (pontos > 1) {
                // Varios pontos sem virgula: separadores de milhar.
                texto = texto.replace(/\./g, '');
            } else if (pontos === 1 && /^\d{1,3}\.\d{3}$/.test(texto)) {
                // Um ponto entre grupos de milhar (1.234).
                texto = texto.replace('.', '');
            }
        }

        var n = parseFloat(texto);

        if ( ! isFinite(n)) {
            return 0;
        }

        return negativo ? -n : n;
    }

    function formatarNumero(valor) {
        var n = typeof valor === 'number' ? valor : paraNumero(valor);

        if ( ! isFinite(n)) {
            n = 0;
        }

        var negativo = n < 0;
        var partes = Math.abs(n).toFixed(2).split('.');

        partes[0] = partes[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');

        return (negativo ? '-' : '') + partes.join(',');
    }

    /**
     * Formata a digitacao como moeda: os ultimos dois digitos sao os centavos,
     * exatamente como na mascara 999.999,99.
     */
    function formatarDigitacao(valor) {
        var digitos = String(valor === undefined || valor === null ? '' : valor).replace(/\D/g, '');

        if (digitos === '') {
            return '';
        }

        digitos = digitos.replace(/^0+(?=\d)/, '');

        while (digitos.length < 3) {
            digitos = '0' + digitos;
        }

        var inteiro = digitos.slice(0, -2).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        var decimal = digitos.slice(-2);

        return inteiro + ',' + decimal;
    }

    function ehMoeda(campo) {
        if ( ! campo || campo.tagName !== 'INPUT') {
            return false;
        }

        if (campo.hasAttribute('data-sem-moeda') || campo.getAttribute('data-moeda') === '0') {
            return false;
        }

        var tipo = (campo.getAttribute('type') || 'text').toLowerCase();

        // type=number nao aceita separador de milhar; apenas se marcado
        // explicitamente (e nesse caso o campo deve ser trocado para text).
        if (tipo === 'number' && ! campo.hasAttribute('data-moeda')) {
            return false;
        }

        if (['text', 'number', 'tel'].indexOf(tipo) === -1) {
            return false;
        }

        if (campo.hasAttribute('data-moeda')) {
            return true;
        }

        var identificador = (campo.getAttribute('name') || '') + ' ' + (campo.getAttribute('id') || '');

        if (RE_NAO_MOEDA.test(identificador)) {
            return false;
        }

        return RE_MOEDA.test(identificador);
    }

    function normalizar(campo) {
        if ( ! ehMoeda(campo)) {
            return;
        }

        var valor = campo.value;

        if (String(valor).trim() === '') {
            return;
        }

        campo.value = formatarNumero(valor);
    }

    function preparar(campo) {
        if ( ! ehMoeda(campo)) {
            return;
        }

        if ((campo.getAttribute('type') || 'text').toLowerCase() === 'text'
            && ! campo.hasAttribute('inputmode')) {
            campo.setAttribute('inputmode', 'decimal');
        }

        normalizar(campo);
    }

    function ligar(escopo) {
        var raiz = escopo && escopo.querySelectorAll ? escopo : document;
        var campos = raiz.querySelectorAll('input');

        Array.prototype.forEach.call(campos, preparar);
    }

    // ------------------------------------------------------------------
    // Eventos delegados: atingem tambem linhas e modais inseridos depois.
    // ------------------------------------------------------------------

    document.addEventListener('input', function (evento) {
        var campo = evento.target;

        if ( ! ehMoeda(campo)) {
            return;
        }

        var formatado = formatarDigitacao(campo.value);

        if (campo.value !== formatado) {
            campo.value = formatado;
        }
    }, true);

    document.addEventListener('focusout', function (evento) {
        normalizar(evento.target);
    }, true);

    // ------------------------------------------------------------------

    window.moedaBR = function (valor) {
        return formatarNumero(valor);
    };

    window.moedaNumero = paraNumero;
    window.moedaEhCampo = ehMoeda;
    window.moedaLigar = ligar;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { ligar(document); });
    } else {
        ligar(document);
    }
})();
