/**
 * BIOSTECH - Orcamentos (comercial + dimensionamento)
 *
 * Responsabilidades:
 *   - calcular o total da linha (quantidade x valor unitario) nas tabelas de
 *     itens do orcamento e de servicos com valor;
 *   - calcular o total do formulario de inclusao de item;
 *   - preencher a descricao do item a partir do produto escolhido no
 *     autocomplete (atributo data-descricao);
 *   - expressar a precedencia do percentual sobre o valor no cabecalho:
 *     quando o usuario informa o percentual, o valor em reais e limpo (o
 *     servidor recalcula) e vice-versa.
 *
 * O calculo definitivo e sempre feito no servidor (Orcamentos_model). Este
 * arquivo apenas antecipa o resultado na tela.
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

    function avisar(mensagem) {
        if (typeof window.avisoSistema === 'function') {
            window.avisoSistema(mensagem);
            return;
        }

        window.alert(mensagem);
    }

    function numero(valor) {
        if (typeof valor === 'number') {
            return valor;
        }

        var texto = String(valor === undefined || valor === null ? '' : valor).trim();

        if (!texto) {
            return 0;
        }

        texto = texto.replace(/\s/g, '').replace(/[R$]/g, '');

        if (texto.indexOf(',') !== -1) {
            texto = texto.replace(/\./g, '').replace(',', '.');
        }

        var n = parseFloat(texto);
        return isNaN(n) ? 0 : n;
    }

    function formatar(valor) {
        return window.moedaBR
            ? window.moedaBR(valor)
            : Number(valor).toFixed(2).replace('.', ',');
    }

    // ------------------------------------------------------------------
    // Totais das linhas ja existentes (orcamento e servicos com valor)
    // ------------------------------------------------------------------

    function calcularLinha(linha) {
        var qtd   = linha.querySelector('input[name="quantidade"]');
        var unit  = linha.querySelector('input.valor-unit');
        var total = linha.querySelector('input.valor-total');

        if (!qtd || !unit || !total) {
            return;
        }

        var q = numero(qtd.value);
        var u = numero(unit.value);

        if (q > 0) {
            total.value = formatar(q * u);
        }
    }

    function ligarLinhas() {
        var linhas = document.querySelectorAll('tr.linha-item');

        for (var i = 0; i < linhas.length; i++) {
            (function (linha) {
                var campos = linha.querySelectorAll('input[name="quantidade"], input.valor-unit');

                for (var j = 0; j < campos.length; j++) {
                    campos[j].addEventListener('change', function () {
                        calcularLinha(linha);
                    });
                }
            })(linhas[i]);
        }
    }

    // ------------------------------------------------------------------
    // Formulario de inclusao de item
    // ------------------------------------------------------------------

    function ligarNovo(qtd, unit, total) {
        var q = document.getElementById(qtd);
        var u = document.getElementById(unit);
        var t = document.getElementById(total);

        if (!q || !u || !t) {
            return;
        }

        function recalcular() {
            var quantidade = numero(q.value);
            var unitario   = numero(u.value);

            if (quantidade > 0) {
                t.value = formatar(quantidade * unitario);
            }
        }

        q.addEventListener('change', recalcular);
        u.addEventListener('change', recalcular);
    }

    function ligarNovosItens() {
        ligarNovo('item_quantidade', 'item_valor_unitario', 'item_valor_total');
        ligarNovo('sv_quantidade', 'sv_unitario', 'sv_total');
    }

    // ------------------------------------------------------------------
    // Autocomplete: preenche a descricao do item escolhido
    // ------------------------------------------------------------------

    function ligarDescricao() {
        var caixas = document.querySelectorAll('.autocomplete[data-descricao]');

        for (var i = 0; i < caixas.length; i++) {
            (function (box) {
                var nome = box.getAttribute('data-descricao');

                if (!nome) {
                    return;
                }

                var anterior = box.biostechAoSelecionar;

                box.biostechAoSelecionar = function (item) {
                    var alvo = document.getElementById(nome)
                        || document.querySelector('[name="' + nome + '"]');

                    if (alvo) {
                        var descricao = item.descricao || item.nome || '';

                        if (descricao) {
                            alvo.value = descricao;
                        }
                    }

                    if (typeof anterior === 'function') {
                        anterior(item);
                    }
                };
            })(caixas[i]);
        }
    }

    // ------------------------------------------------------------------
    // Cabecalho: percentual x valor (o percentual prevalece)
    // ------------------------------------------------------------------

    function ligarPercentuais() {
        var pares = [
            ['percentual_desconto', 'valor_desconto'],
            ['percentual_mao_obra', 'valor_mao_obra'],
            ['percentual_mat_fixacao', 'material_fixacao'],
            ['percentual_acrescimo_custo', 'acrescimo_custo'],
            ['percentual_nota_fiscal', 'valor_imposto']
        ];

        for (var i = 0; i < pares.length; i++) {
            (function (percentual, valor) {
                var p = document.getElementById(percentual);
                var v = document.getElementById(valor);

                if (!p || !v) {
                    return;
                }

                p.addEventListener('change', function () {
                    if (numero(p.value) > 0) {
                        v.value = '';
                    }
                });

                v.addEventListener('change', function () {
                    if (numero(v.value) > 0) {
                        p.value = '';
                    }
                });
            })(pares[i][0], pares[i][1]);
        }
    }

    // ------------------------------------------------------------------
    // Servicos a executar (aba): editar/incluir com confirmacoes
    // ------------------------------------------------------------------

    function ligarServicosExecucao() {
        var form = document.getElementById('form-servico-exec');
        if (!form) {
            return;
        }

        var titulo = document.getElementById('titulo-form-servico');
        var inputId = document.getElementById('servico_id');
        var inputDesc = document.getElementById('servico_descricao');
        var inputConc = document.getElementById('servico_concluido');
        var btnSubmit = document.getElementById('btn-submit-servico');
        var btnCancelar = document.getElementById('btn-cancelar-edicao-servico');

        var numMatch = window.location.pathname.match(/\/orcamentos\/ver\/(\d+)/);
        var numeroOrc = numMatch ? numMatch[1] : null;

        function resetModoInclusao() {
            if (!inputId) return;
            inputId.value = '';
            if (numeroOrc) {
                form.action = '/orcamentos/adicionar_servico/' + numeroOrc;
            }
            if (titulo) titulo.textContent = 'Incluir servico a executar';
            if (btnSubmit) btnSubmit.textContent = 'Incluir Serviço';
            if (btnCancelar) btnCancelar.style.display = 'none';
            if (inputDesc) inputDesc.value = '';
            if (inputConc) inputConc.checked = false;
        }

        var btnsEditar = document.querySelectorAll('.btn-editar-servico');
        for (var i = 0; i < btnsEditar.length; i++) {
            btnsEditar[i].addEventListener('click', function () {
                var id = this.getAttribute('data-id');
                var desc = this.getAttribute('data-descricao') || '';
                var conc = this.getAttribute('data-concluido') === '1';
                if (inputId) inputId.value = id;
                if (inputDesc) inputDesc.value = desc;
                if (inputConc) inputConc.checked = conc;
                if (numeroOrc) {
                    form.action = '/orcamentos/atualizar_servico/' + numeroOrc + '/' + id;
                }
                if (titulo) titulo.textContent = 'Alterar servico a executar';
                if (btnSubmit) btnSubmit.textContent = 'Alterar Serviço';
                if (btnCancelar) btnCancelar.style.display = 'inline-block';
                if (titulo) titulo.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        }

        if (btnCancelar) {
            btnCancelar.addEventListener('click', function () {
                resetModoInclusao();
            });
        }

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var isEdit = inputId && inputId.value && inputId.value !== '';
            var msg = isEdit ? 'Confirma Alteração do serviço?' : 'Confirma Inclusão do serviço?';
            confirmar(msg, function () { form.submit(); });
        });

        var formsExcl = document.querySelectorAll('.form-excluir-servico');
        for (var k = 0; k < formsExcl.length; k++) {
            (function (formExcl) {
                formExcl.addEventListener('submit', function (e) {
                    e.preventDefault();
                    confirmar('Confirma exclusão do serviço?', function () { formExcl.submit(); });
                });
            })(formsExcl[k]);
        }
    }

    // ------------------------------------------------------------------
    // Itens (pecas/material): editar/incluir com confirmacoes
    // ------------------------------------------------------------------

    function ligarItensOrcamento() {
        var form = document.getElementById('form-item-novo');
        if (!form) {
            return;
        }

        var titulo = document.getElementById('titulo-form-item');
        var inputIdEdicao = document.getElementById('item_id_edicao');
        var blocoProduto = document.getElementById('bloco-item-produto');
        var inputProdutoBusca = document.getElementById('item_produto_busca');
        var inputProdutoId = document.getElementById('item_produto_id');
        var inputCodigo = document.getElementById('item_produto_codigo');
        var inputDesc = document.getElementById('descricao_produto');
        var inputUnidade = document.getElementById('item_unidade');
        var inputQtd = document.getElementById('item_quantidade');
        var inputUnit = document.getElementById('item_valor_unitario');
        var inputTotal = document.getElementById('item_valor_total');
        var btnSubmit = document.getElementById('btn-submit-item');
        var btnCancelar = document.getElementById('btn-cancelar-edicao-item');

        var numMatch = window.location.pathname.match(/\/orcamentos\/ver\/(\d+)/);
        var numeroOrc = numMatch ? numMatch[1] : null;

        function resetModoInclusao() {
            if (inputIdEdicao) inputIdEdicao.value = '';
            if (numeroOrc) form.action = '/orcamentos/adicionar_item/' + numeroOrc;
            if (titulo) titulo.textContent = 'Incluir item';
            if (btnSubmit) btnSubmit.textContent = 'Incluir Item';
            if (btnCancelar) btnCancelar.style.display = 'none';
            if (blocoProduto) blocoProduto.style.display = '';
            if (inputProdutoBusca) inputProdutoBusca.value = '';
            if (inputProdutoId) inputProdutoId.value = '';
            if (inputCodigo) inputCodigo.value = '';
            if (inputDesc) inputDesc.value = '';
            if (inputProdutoBusca) inputProdutoBusca.readOnly = false;
            if (inputUnidade) inputUnidade.value = '';
            if (inputQtd) inputQtd.value = '1';
            if (inputUnit) inputUnit.value = '';
            if (inputTotal) inputTotal.value = '';
        }

        var btnsEditar = document.querySelectorAll('.btn-editar-item');
        for (var i = 0; i < btnsEditar.length; i++) {
            (function(btn){
                btn.addEventListener('click', function () {
                    var id = btn.getAttribute('data-id');
                    var produtoId = btn.getAttribute('data-produto-id') || '';
                    var desc = btn.getAttribute('data-descricao') || '';
                    var codigo = btn.getAttribute('data-codigo') || '';
                    var qtd = btn.getAttribute('data-quantidade') || '1';
                    var unit = btn.getAttribute('data-valor-unit') || '';
                    var total = btn.getAttribute('data-valor-total') || '';
                    var unid = btn.getAttribute('data-unidade') || '';
                    if (inputIdEdicao) inputIdEdicao.value = id;
                    if (inputProdutoId) inputProdutoId.value = (produtoId && produtoId !== '0') ? produtoId : '';
                    if (inputDesc) inputDesc.value = desc;
                    if (inputCodigo) inputCodigo.value = codigo;
                    if (inputProdutoBusca) {
                        inputProdutoBusca.value = desc;
                        inputProdutoBusca.readOnly = false;
                    }
                    if (inputQtd) inputQtd.value = qtd;
                    if (inputUnit) inputUnit.value = unit;
                    if (inputTotal) inputTotal.value = total;
                    if (inputUnidade) inputUnidade.value = unid;
                    if (numeroOrc) form.action = '/orcamentos/atualizar_item/' + numeroOrc + '/' + id;
                    if (titulo) titulo.textContent = 'Alterar item';
                    if (btnSubmit) btnSubmit.textContent = 'Alterar Item';
                    if (btnCancelar) btnCancelar.style.display = 'inline-block';
                    if (titulo) titulo.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
            })(btnsEditar[i]);
        }

        if (btnCancelar) {
            btnCancelar.addEventListener('click', function () { resetModoInclusao(); });
        }

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var isEdit = inputIdEdicao && inputIdEdicao.value && inputIdEdicao.value !== '';

            if ( ! isEdit) {
                var produtoId = inputProdutoId ? inputProdutoId.value : '';
                var descricao = inputDesc ? inputDesc.value.trim() : '';

                if ( ! produtoId && ! descricao) {
                    avisar('Selecione o produto.');
                    if (inputProdutoBusca) inputProdutoBusca.focus();
                    return;
                }
            }

            var msg = isEdit ? 'Confirma Alteração do item?' : 'Confirma Inclusão do Item?';
            confirmar(msg, function () { form.submit(); });
        });

        var formsExcl = document.querySelectorAll('.form-excluir-item');
        for (var k = 0; k < formsExcl.length; k++) {
            (function (formExcl) {
                formExcl.addEventListener('submit', function (e) {
                    e.preventDefault();
                    confirmar('Confirma exclusão do item?', function () { formExcl.submit(); });
                });
            })(formsExcl[k]);
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        ligarLinhas();
        ligarNovosItens();
        ligarDescricao();
        ligarPercentuais();
        ligarServicosExecucao();
        ligarItensOrcamento();
    });
})();
