/**
 * BIOSTECH - financeiro.js
 *
 * - Formata campos decimais (inputmode="decimal") no padrao brasileiro.
 * - Calcula o valor da baixa (multa + juros - desconto) nas telas de
 *   contas a pagar e a receber.
 * - Calcula ISS e valor liquido no formulario de conta a receber.
 *
 * Marcacao esperada:
 *   <input ... inputmode="decimal">
 *   <input ... data-calculo="baixa"|"baixa-cr"|"cr">
 *   <input ... data-valor-base="123.45">   (valor original do titulo)
 */
(function () {
    'use strict';

    function paraNumero(valor) {
        if (typeof valor === 'number') {
            return isFinite(valor) ? valor : 0;
        }

        if (typeof valor !== 'string') {
            return 0;
        }

        var limpo = valor.replace(/[^\d,.-]/g, '').trim();

        if (limpo === '' || limpo === '-' || limpo === ',') {
            return 0;
        }

        // Com virgula: ponto e separador de milhar.
        if (limpo.indexOf(',') >= 0) {
            limpo = limpo.replace(/\./g, '').replace(',', '.');
        }

        var n = parseFloat(limpo);
        return isNaN(n) ? 0 : n;
    }

    function formatar(valor, casas) {
        casas = typeof casas === 'number' ? casas : 2;

        if ( ! isFinite(valor)) {
            valor = 0;
        }

        var negativo = valor < 0;
        var partes = Math.abs(valor).toFixed(casas).split('.');

        // Separador de milhar, como nos valores exibidos pelo PHP.
        partes[0] = partes[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');

        var texto = partes.join(',');

        return (negativo ? '-' : '') + texto;
    }

    function arredondar(valor, casas) {
        var fator = Math.pow(10, casas || 2);
        return Math.round((valor + Number.EPSILON) * fator) / fator;
    }

    function formatarCampo(campo) {
        var casas = campo.getAttribute('data-casas') === '4' ? 4 : 2;

        if (campo.value.trim() === '') {
            return;
        }

        campo.value = formatar(paraNumero(campo.value), casas);
    }

    function avancarCampo(form, atual) {
        var seletor = 'input:not([disabled]):not([readonly]):not([type=hidden]), ' +
            'select:not([disabled]), textarea:not([disabled]), button:not([disabled])';
        var campos = Array.prototype.slice.call(form.querySelectorAll(seletor)).filter(function (campo) {
            return campo.getClientRects().length > 0;
        });
        var indice = campos.indexOf(atual);

        if (indice === -1) { return; }

        var proximo = campos[indice + 1];

        if (proximo) { proximo.focus(); }
    }

    // ------------------------------------------------------------------
    // Baixa de contas a pagar e a receber
    // ------------------------------------------------------------------

    function recalcularBaixa(form) {
        var campoBase = form.querySelector('[data-valor-base]');
        var base = campoBase
            ? paraNumero(campoBase.getAttribute('data-valor-base'))
            : 0;

        var multa = paraNumero((form.querySelector('#multa') || {}).value || 0);
        var juros = paraNumero((form.querySelector('#juros') || {}).value || 0);
        var desconto = paraNumero((form.querySelector('#desconto') || {}).value || 0);

        var alvo = form.querySelector('#valor_pago') || form.querySelector('#valor_recebido');

        if ( ! alvo) {
            return;
        }

        var total = arredondar(base + multa + juros - desconto, 2);

        if (total < 0) {
            total = 0;
        }

        alvo.value = formatar(total, 2);
    }

    // ------------------------------------------------------------------
    // Conta a receber (desconto especial, ISS e valor liquido)
    //
    // - Desconto Especial (%) e (R$) sao reciprocos e incidem sobre o valor
    //   bruto.
    // - Aliquota ISSQN (%) e ISS (R$) sao reciprocos; o ISS incide sobre
    //   (valor bruto - desconto especial).
    // - Valor liquido = valor bruto - desconto especial - ISS.
    // ------------------------------------------------------------------

    function recalcularContaReceber(form, origem) {
        var campoValor = form.querySelector('#valor');
        var campoPerc = form.querySelector('#desconto_especial_perc');
        var campoDesconto = form.querySelector('#desconto_especial');
        var campoAliq = form.querySelector('#aliq_issqn');
        var campoIss = form.querySelector('#viss');
        var campoLiquido = form.querySelector('#vliq');

        if (!campoValor || !campoLiquido) {
            return;
        }

        var id = origem && origem.id ? origem.id : '';

        var valor = paraNumero(campoValor.value);
        var perc = campoPerc ? paraNumero(campoPerc.value) : 0;
        var desconto = campoDesconto ? paraNumero(campoDesconto.value) : 0;
        var aliq = campoAliq ? paraNumero(campoAliq.value) : 0;
        var iss = campoIss ? paraNumero(campoIss.value) : 0;
        var recalcularIss = true;

        if (id === 'desconto_especial_perc') {
            desconto = arredondar(valor * perc / 100, 2);

            if (campoDesconto) {
                campoDesconto.value = desconto > 0 ? formatar(desconto, 2) : '';
            }

            form.setAttribute('data-cr-desconto-modo', 'perc');
        } else if (id === 'desconto_especial') {
            perc = valor > 0 ? arredondar(desconto / valor * 100, 2) : 0;

            if (campoPerc) {
                campoPerc.value = perc > 0 ? formatar(perc, 2) : '';
            }

            form.setAttribute('data-cr-desconto-modo', 'valor');
        } else if (id === 'valor') {
            var modo = form.getAttribute('data-cr-desconto-modo') || (perc > 0 ? 'perc' : 'valor');

            if (modo === 'perc') {
                desconto = arredondar(valor * perc / 100, 2);

                if (campoDesconto) {
                    campoDesconto.value = desconto > 0 ? formatar(desconto, 2) : '';
                }
            } else {
                perc = valor > 0 ? arredondar(desconto / valor * 100, 2) : 0;

                if (campoPerc) {
                    campoPerc.value = perc > 0 ? formatar(perc, 2) : '';
                }
            }
        } else if (id === 'viss') {
            var baseIss = Math.max(0, valor - desconto);
            aliq = baseIss > 0 ? arredondar(iss / baseIss * 100, 2) : 0;

            if (campoAliq) {
                campoAliq.value = aliq > 0 ? formatar(aliq, 2) : '';
            }

            recalcularIss = false;
        } else if (id !== 'aliq_issqn') {
            // Carga inicial: mantem os pares coerentes sem trocar o modo de
            // edicao do desconto.
            var baseAtual = Math.max(0, valor - desconto);

            if (aliq <= 0 && iss > 0 && baseAtual > 0) {
                aliq = arredondar(iss / baseAtual * 100, 2);

                if (campoAliq) {
                    campoAliq.value = aliq > 0 ? formatar(aliq, 2) : '';
                }

                recalcularIss = false;
            } else if (aliq > 0 && iss > 0) {
                // Aliquota e ISS ja gravados: preserva o ISS e apenas exibe a
                // aliquota com 2 casas.
                if (campoAliq) {
                    campoAliq.value = formatar(aliq, 2);
                }

                recalcularIss = false;
            }

            if (perc > 0 && desconto <= 0) {
                desconto = arredondar(valor * perc / 100, 2);

                if (campoDesconto) {
                    campoDesconto.value = desconto > 0 ? formatar(desconto, 2) : '';
                }
            } else if (perc <= 0 && desconto > 0 && valor > 0) {
                perc = arredondar(desconto / valor * 100, 2);

                if (campoPerc) {
                    campoPerc.value = perc > 0 ? formatar(perc, 2) : '';
                }
            }
        }

        if (recalcularIss) {
            var base = Math.max(0, valor - desconto);
            iss = arredondar(base * aliq / 100, 2);

            if (campoIss) {
                campoIss.value = iss > 0 ? formatar(iss, 2) : '';
            }
        }

        campoLiquido.value = valor > 0
            ? formatar(Math.max(0, arredondar(valor - desconto - iss, 2)), 2)
            : '';
    }

    // ------------------------------------------------------------------

    function ligar() {
        var decimais = document.querySelectorAll('input[inputmode="decimal"]');

        Array.prototype.forEach.call(decimais, function (campo) {
            if (campo.getAttribute('data-fin-ligado') === '1') { return; }

            campo.setAttribute('data-fin-ligado', '1');

            campo.addEventListener('blur', function () {
                formatarCampo(campo);
            });

            campo.addEventListener('focus', function () {
                // Campos com a mascara de moeda mantem os separadores.
                if (typeof window.moedaEhCampo === 'function' && window.moedaEhCampo(campo)) {
                    return;
                }

                // Remove separador de milhar ao editar.
                campo.value = campo.value.replace(/\./g, '');
            });
        });

        Array.prototype.forEach.call(document.querySelectorAll('form'), function (form) {
            if (form.getAttribute('data-fin-ligado') === '1') { return; }

            form.setAttribute('data-fin-ligado', '1');

            var temBase = form.querySelector('[data-valor-base]');

            if (temBase) {
                // Enter em campos liberados avanca para o proximo campo;
                // nao envia a baixa. A confirmacao fica nos botoes proprios.
                form.addEventListener('keydown', function (evento) {
                    var tecla = evento.key || '';

                    if (tecla !== 'Enter' && evento.keyCode !== 13) {
                        return;
                    }

                    var alvo = evento.target || {};
                    var tag = (alvo.tagName || '').toUpperCase();

                    if (tag === 'BUTTON') { return; }

                    evento.preventDefault();
                    avancarCampo(form, alvo);
                });

                Array.prototype.forEach.call(
                    form.querySelectorAll('[data-calculo="baixa"], [data-calculo="baixa-cr"]'),
                    function (campo) {
                        campo.addEventListener('input', function () {
                            recalcularBaixa(form);
                        });

                        campo.addEventListener('blur', function () {
                            formatarCampo(campo);
                            recalcularBaixa(form);
                        });
                    }
                );

                recalcularBaixa(form);
            }

            if (form.querySelector('#vliq') && form.querySelector('#valor')) {
                Array.prototype.forEach.call(
                    form.querySelectorAll('[data-calculo="cr"]'),
                    function (campo) {
                        campo.addEventListener('input', function () {
                            recalcularContaReceber(form, campo);
                        });

                        campo.addEventListener('blur', function () {
                            formatarCampo(campo);
                            recalcularContaReceber(form, campo);
                        });
                    }
                );

                recalcularContaReceber(form);
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', ligar);
    } else {
        ligar();
    }

    // Permite religar campos inseridos depois (ex.: modais carregados via AJAX).
    window.financeiroLigar = ligar;
})();
