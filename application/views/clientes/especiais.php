<?php
/**
 * Precos especiais do cliente.
 *
 * Variaveis esperadas:
 *   $registro   - cliente
 *   $registros  - linhas cliente x produto
 *   $busca      - filtro por produto
 *   $pag        - paginacao
 *   $quantidade - total de produtos com preco especial
 */
$id      = (int) $registro['id'];
$base    = site_url('clientes/especiais/' . $id);
$especial = $quantidade > 0;
$voltar = isset($voltar) ? voltar_validar($voltar) : '';
$voltar_pagina = retorno_atual();
?>

<div class="painel">
    <div class="painel-cabecalho" style="display:none;"></div>

<?php $this->load->view('clientes/_abas', array('registro' => $registro, 'aba' => 'especiais', 'voltar' => $voltar)); ?>

    <div class="painel-corpo">
<h4 class="secao-titulo">Incluir / atualizar produto <span style="text-transform:none; font-weight:400; letter-spacing:0; color:#51657e;">(Se o produto já tiver preço especial, o cadastro será atualizado.)</span></h4>

        <?= form_open('clientes/especial_salvar/' . $id, array('id' => 'form-especial')) ?>
            <?php if ($voltar_pagina !== ''): ?>
                <input type="hidden" name="retorno" value="<?= html_escape($voltar_pagina) ?>">
            <?php endif; ?>

            <div class="form-grid">
                <div class="campo" style="grid-column: span 8;">
                    <label for="esp_busca">Produto</label>
                    <div class="autocomplete"
                         data-url="<?= site_url('orcamentos/buscar_produtos') ?>"
                         data-custo="#esp_custo" data-preco="#esp_venda">
                        <input type="text" id="esp_busca" class="autocomplete-busca"
                               placeholder="Digite o código ou a descrição..." autocomplete="off">
                        <input type="hidden" name="produto_id" id="esp_produto_id">
                        <div class="autocomplete-lista"></div>
                    </div>
                </div>

                <div class="campo" style="grid-column: span 2;">
                    <label for="esp_codigo">Código</label>
                    <input type="text" id="esp_codigo" readonly tabindex="-1" value="">
                </div>

                <div class="campo" style="grid-column: span 8;">
                    <div style="border:1px solid #dbe3ee; border-radius:4px; padding:10px 12px; background:#f8fafc;">
                        <div style="font-size:12px; font-weight:700; color:#51657e; margin-bottom:8px; text-transform:uppercase;">VALORES ORIGINAIS DO PRODUTO</div>
                        <div style="display:grid; grid-template-columns: 1fr 1fr 1fr; gap:10px;">
                            <div>
                                <label for="esp_custo" style="display:block; margin-bottom:4px;">Custo</label>
                                <input type="text" id="esp_custo" readonly tabindex="-1" value="">
                            </div>
                            <div>
                                <label for="esp_perc_original" style="display:block; margin-bottom:4px;">% lucro</label>
                                <input type="text" id="esp_perc_original" readonly tabindex="-1" value="">
                            </div>
                            <div>
                                <label for="esp_venda" style="display:block; margin-bottom:4px;">Valor Venda</label>
                                <input type="text" id="esp_venda" readonly tabindex="-1" value="">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="campo" style="grid-column: span 4;">
                    <div style="border:1px solid #dbe3ee; border-radius:4px; padding:10px 12px; background:#fff;">
                        <div style="font-size:12px; font-weight:700; color:#51657e; margin-bottom:8px; text-transform:uppercase;">VALOR PREÇO ESPECIAL</div>
                        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px;">
                            <div>
                                <label for="esp_perc" style="display:block; margin-bottom:4px;">% lucro</label>
                                <input type="text" name="perc_lucro" id="esp_perc" class="esp-perc" value="" inputmode="decimal" placeholder="0,00">
                            </div>
                            <div>
                                <label for="esp_valor" style="display:block; margin-bottom:4px;">Valor Especial</label>
                                <input type="text" name="valor_venda" id="esp_valor" class="esp-valor" inputmode="decimal" placeholder="0,00">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <?= form_close() ?>

        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin:8px 0 14px 0;">
            <button type="submit" form="form-especial" class="botao sucesso">Incluir Produto Preço Especial ao Cliente</button>
            <button type="button" class="botao secundario" id="btn-limpar-especial">Limpar</button>

            <?= form_open('clientes/especial_alternar/' . $id, array('style' => 'display:inline', 'class' => 'form-confirmar-acao', 'data-msg' => 'Confirma Inclusão de Todos Os Produtos ativos com  Valor do Preço Especial para este Cliente?', 'data-alerta' => 'Atenção !!! Este cliente passará a ter preços especiais sobre todos os produtos ativos.')) ?>
                <?php if ($voltar_pagina !== ''): ?>
                    <input type="hidden" name="retorno" value="<?= html_escape($voltar_pagina) ?>">
                <?php endif; ?>
                <input type="hidden" name="acao" value="incluir">
                <input type="hidden" name="perc_lucro" value="15">
                <button type="submit" class="botao sucesso">Incluir Produtos Ativos Faltantes</button>
            <?= form_close() ?>

            <?php if ($especial): ?>
                <?= form_open('clientes/especial_alternar/' . $id, array('style' => 'display:inline', 'class' => 'form-confirmar-acao', 'data-msg' => 'Confirma Exclusão de Todos Os Produtos Ativos com  Valor do Preço Especial deste Cliente?', 'data-alerta' => 'Atenção !!! Este cliente deixará de ter preços especiais sobre todos os produtos ativos.')) ?>
                    <?php if ($voltar_pagina !== ''): ?>
                        <input type="hidden" name="retorno" value="<?= html_escape($voltar_pagina) ?>">
                    <?php endif; ?>
                    <input type="hidden" name="acao" value="excluir">
                    <button type="submit" class="botao perigo">Excluir Como Cliente Especial</button>
                <?= form_close() ?>
            <?php endif; ?>

            <a class="botao secundario" href="<?= html_escape(url_retorno(site_url('clientes/ver/' . $id), $voltar)) ?>">Voltar Ao Cliente</a>
        </div>

        <hr class="divisor">

        <div style="display:flex;justify-content:space-between;align-items:center;gap:40px;flex-wrap:wrap;margin-bottom:10px;">
            <h4 class="secao-titulo" style="margin:0">Produtos com preço especial</h4>

            <form method="get" action="<?= $base ?>" class="filtros" style="margin:0; margin-left:auto; gap:8px; align-items:center;" id="form-busca-especial">
                <label for="busca-especial" style="margin:0; white-space:nowrap; font-weight:600;">Produto a pesquisar</label>
                <div class="autocomplete" id="ac-busca-especial" data-url="<?= site_url('clientes/especial_buscar/' . $id) ?>" style="width:520px; max-width:100%;">
                    <input type="text" id="busca-especial" name="busca" class="autocomplete-busca" value="<?= html_escape($busca) ?>" placeholder="Código ou descrição..." autocomplete="off" style="width:100%;">
                    <input type="hidden" id="busca-especial-id" value="">
                    <div class="autocomplete-lista"></div>
                </div>
                <button type="submit" class="botao">Pesquisar</button>
                <?php if ($busca !== ''): ?>
                    <a class="botao secundario" href="<?= $base ?>">Limpar</a>
                <?php endif; ?>
            </form>
        </div>

<div class="tabela-wrap">
            <table class="tabela">
                <thead>
                    <tr>
                        <th style="width:80px">Código</th>
                        <th>Produto</th>
                        <th style="width:60px">Un.</th>
                        <th class="num" style="width:110px" title="Valores originais do produto">Custo</th>
                        <th class="num" style="width:100px" title="Valores originais do produto">% lucro</th>
                        <th class="num" style="width:110px" title="Valores originais do produto">Venda</th>
                        <th class="num" style="width:100px" title="Valores preço especial">% lucro</th>
                        <th class="num" style="width:120px" title="Valores preço especial">Valor Especial</th>
                        <th class="centro" style="width:190px">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($registros)): ?>
                        <tr>
                            <td colspan="9" class="vazio">
                                <?= $busca !== ''
                                    ? 'Nenhum produto encontrado para a busca.'
                                    : 'Nenhum preço especial cadastrado. Use "Incluir todos os produtos ativos" ou inclua um produto acima.' ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($registros as $r): ?>
                            <?php
                                $pid = (int) $r['produto_id'];
                                $form_id = 'esp-linha-' . $pid;
                                $custo = (float) $r['valor_compra'];
                                $venda_orig = (float) $r['valor_tabela'];
                                $perc_orig = $custo > 0 ? (($venda_orig - $custo) / $custo) * 100 : NULL;
                            ?>
                            <tr class="linha-especial"
                                data-produto-id="<?= $pid ?>"
                                data-codigo="<?= html_escape((string)$pid) ?>"
                                data-descricao="<?= html_escape($r['descricao']) ?>"
                                data-custo="<?= html_escape(number_format($custo, 2, ',', '.')) ?>"
                                data-perc-original="<?= $perc_orig !== NULL ? html_escape(number_format($perc_orig, 2, ',', '.')) : '' ?>"
                                data-venda="<?= html_escape(number_format($venda_orig, 2, ',', '.')) ?>"
                                data-perc-especial="<?= $r['perc_lucro'] !== NULL ? html_escape(number_format((float)$r['perc_lucro'], 2, ',', '.')) : '' ?>"
                                data-valor-especial="<?= $r['valor_venda'] !== NULL ? html_escape(number_format((float)$r['valor_venda'], 2, ',', '.')) : '' ?>">
                                <td class="num">
                                    <a href="<?= site_url('produtos/ver/' . $pid) ?>"><?= $pid ?></a>
                                </td>
                                <td>
                                    <?= html_escape($r['descricao']) ?>
                                    <?php if ( ! bd_bool($r['ativo'])): ?>
                                        <span class="badge off">Inativo</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= html_escape($r['unidade'] ? $r['unidade'] : '-') ?></td>
                                <td class="num"><?= moeda_br($r['valor_compra']) ?></td>
                                <td class="num"><?= $perc_orig !== NULL ? number_format($perc_orig, 2, ',', '.') : '-' ?></td>
                                <td class="num"><?= moeda_br($r['valor_tabela']) ?></td>
                                <td class="num">
                                    <input type="text" name="perc_lucro" form="<?= $form_id ?>"
                                           class="esp-perc" value="<?= $r['perc_lucro'] !== NULL ? moeda_br($r['perc_lucro']) : '' ?>"
                                           data-custo="<?= (float) $r['valor_compra'] ?>"
                                           inputmode="decimal" style="width:90px;text-align:right;border:1px solid #d7dce3;border-radius:4px;padding:4px 6px;background:#fff;">
                                </td>
                                <td class="num">
                                    <input type="text" name="valor_venda" form="<?= $form_id ?>"
                                           class="esp-valor"
                                           value="<?= $r['valor_venda'] !== NULL ? moeda_br($r['valor_venda']) : '' ?>"
                                           inputmode="decimal" style="width:110px;text-align:right;border:1px solid #d7dce3;border-radius:4px;padding:4px 6px;background:#fff;">
                                </td>
                                <td class="centro" style="white-space:nowrap">
                                    <?= form_open('clientes/especial_salvar/' . $id, array('id' => $form_id)) ?>
                                        <?php if ($voltar_pagina !== ''): ?>
                                            <input type="hidden" name="retorno" value="<?= html_escape($voltar_pagina) ?>">
                                        <?php endif; ?>
                                        <input type="hidden" name="produto_id" value="<?= $pid ?>">
                                    <?= form_close() ?>

                                    <button type="button" class="botao pequeno secundario btn-editar-especial">Editar</button>
                                    <button type="submit" form="<?= $form_id ?>" class="botao sucesso pequeno btn-salvar-especial">Salvar</button>

                                    <?= form_open('clientes/especial_excluir/' . $id . '/' . $pid, array('style' => 'display:inline', 'class' => 'form-confirmar-acao', 'data-msg' => 'Confirma Exclusão do Produto com  Valor do Preço Especial do Cliente?')) ?>
                                        <?php if ($voltar_pagina !== ''): ?>
                                            <input type="hidden" name="retorno" value="<?= html_escape($voltar_pagina) ?>">
                                        <?php endif; ?>
                                        <button type="submit" class="botao pequeno perigo">Excluir</button>
                                    <?= form_close() ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php $this->load->view('layouts/paginacao', array(
            'pag'   => $pag,
            'base'  => $base,
            'busca' => $busca,
        )); ?>
    </div>
</div>

<div id="modal-confirmar-especial" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:9999; padding:20px;">
    <div style="background:#fff; max-width:560px; width:100%; margin:80px auto; border-radius:6px; overflow:hidden; box-shadow:0 10px 30px rgba(0,0,0,.25);">
        <div style="padding:14px 16px; border-bottom:1px solid #e5e7eb; background:#f8f9fb;">
            <strong>Confirmação</strong>
        </div>
        <div style="padding:18px 16px; font-size:14px; color:#333;">
            <div id="modal-confirmar-especial-texto" style="font-weight:600;"></div>
            <div id="modal-confirmar-especial-alerta" style="display:none; margin-top:12px; padding:10px 12px; border-radius:4px; background:#fff3cd; color:#856404; border:1px solid #ffeeba; font-weight:700;"></div>
        </div>
        <div style="display:flex; gap:8px; justify-content:flex-end; padding:12px 16px; border-top:1px solid #e5e7eb; background:#fafafa;">
            <button type="button" class="botao" id="modal-confirmar-especial-sim">Sim</button>
            <button type="button" class="botao secundario" id="modal-confirmar-especial-nao">Não</button>
        </div>
    </div>
</div>

<script src="<?= base_url('assets/js/autocomplete.js') ?>"></script>
<script>
(function () {
    'use strict';

    var box = document.querySelector('#form-especial .autocomplete[data-url]');
    var espCodigo = document.getElementById('esp_codigo');
    var espBusca = document.getElementById('esp_busca');
    var espProdutoId = document.getElementById('esp_produto_id');
    var espCusto = document.getElementById('esp_custo');
    var espValor = document.getElementById('esp_valor');
    var espVenda = document.getElementById('esp_venda');
    function formatarMoeda(valor) {
        return window.moedaBR ? window.moedaBR(valor) : Number(valor).toFixed(2).replace('.', ',');
    }
    function n(v) {
        if (v === null || v === undefined) return NaN;
        var t = String(v).replace(/R\$\s?/g, '').trim();
        if (t.indexOf(',') !== -1) t = t.replace(/\./g, '').replace(',', '.');
        return parseFloat(t);
    }

    function setMoedaInput(el, val) {
        if (!el) return;
        if (val === null || val === undefined || val === '') { el.value = ''; return; }
        el.value = formatarMoeda(Number(val));
    }
    function setPercInput(el, val) {
        if (!el) return;
        if (val === null || val === undefined || val === '') { el.value = ''; return; }
        el.value = Number(val).toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }

    if (box) {
        box.addEventListener('autocomplete:selecionar', function (e) {
            var item = e.detail || {};
            if (espCodigo) espCodigo.value = item.codigo || item.id || '';

            var percOriginal = document.getElementById('esp_perc_original');
            var percEspecial = document.getElementById('esp_perc');
            var custo = n(item.valor_compra);
            var venda = n(item.valor_venda);

            // Originais do produto
            if (percOriginal) {
                if (!isNaN(custo) && custo > 0 && !isNaN(venda)) {
                    percOriginal.value = (((venda - custo) / custo) * 100).toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                } else {
                    percOriginal.value = '';
                }
            }
            // Valor venda original já preenchido pelo autocomplete (data-preco)

            // Preço especial: busca cadastro existente do cliente/produto
            if (percEspecial) percEspecial.value = '';
            if (espValor) espValor.value = '';

            var produtoId = item.id || (espProdutoId ? espProdutoId.value : '');
            if (!produtoId) return;

            // Fallback local: se o produto está na tabela da página, usa os valores da linha
            var linha = document.querySelector('tr.linha-especial[data-produto-id="' + String(produtoId) + '"]');
            if (linha) {
                var pEsp = linha.getAttribute('data-perc-especial') || '';
                var vEsp = linha.getAttribute('data-valor-especial') || '';
                if (percEspecial) percEspecial.value = pEsp;
                if (espValor) espValor.value = vEsp;
                return;
            }

            fetch('<?= site_url('clientes/especial_produto/' . $id) ?>?produto_id=' + encodeURIComponent(produtoId), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data || !data.existe) return;
                setPercInput(percEspecial, data.perc_lucro);
                setMoedaInput(espValor, data.valor_venda);
            })
            .catch(function () {});
        });
    }
    if (espBusca) {
        espBusca.addEventListener('input', function () {
            if (!this.value.trim()) {
                if (espProdutoId) espProdutoId.value = '';
                if (espCodigo) espCodigo.value = '';
                if (espCusto) espCusto.value = '';
                if (espVenda) espVenda.value = '';
                if (espValor) espValor.value = '';
                var perc = document.getElementById('esp_perc');
                if (perc) perc.value = '';
                var percOriginal = document.getElementById('esp_perc_original');
                if (percOriginal) percOriginal.value = '';
            }
        });
    }

    function numero(texto) {
        if (texto === null || texto === undefined) {
            return NaN;
        }

        texto = String(texto).replace(/R\$\s?/g, '').trim();

        if (texto.indexOf(',') !== -1) {
            texto = texto.replace(/\./g, '').replace(',', '.');
        }

        return parseFloat(texto);
    }

    function formatar(valor) {
        return window.moedaBR
            ? window.moedaBR(valor)
            : valor.toFixed(2).replace('.', ',');
    }

    // Ao informar o % de lucro, calcula o valor monetario.
    function calcular(perc, valor, custo) {
        if (String(perc.value).trim() === '') {
            valor.value = '';
            return;
        }

        var p = numero(perc.value);

        if (isNaN(p) || isNaN(custo)) {
            return;
        }

        valor.value = formatar(custo * (1 + p / 100));
    }

    // Ao informar o valor monetario, calcula o % de lucro.
    function calcularPerc(perc, valor, custo) {
        if (String(valor.value).trim() === '') {
            perc.value = '';
            return;
        }

        var v = numero(valor.value);

        if (isNaN(v) || isNaN(custo) || custo <= 0) {
            return;
        }

        var p = ((v / custo) - 1) * 100;
        perc.value = p.toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }

    // Formulario de inclusao.
    var percNovo  = document.getElementById('esp_perc');
    var valorNovo = document.getElementById('esp_valor');
    var custoNovo = document.getElementById('esp_custo');
    var formNovo  = document.getElementById('form-especial');

    if (percNovo && valorNovo && custoNovo) {
        percNovo.addEventListener('input', function () {
            calcular(percNovo, valorNovo, numero(custoNovo.value));
        });
        valorNovo.addEventListener('input', function () {
            calcularPerc(percNovo, valorNovo, numero(custoNovo.value));
        });
    }

    // Linhas da tabela: recalcula o valor ao mudar o percentual e
    // recalcula o percentual ao mudar o valor.
    var linhas = document.querySelectorAll('.tabela tbody tr');

    for (var i = 0; i < linhas.length; i++) {
        (function (linha) {
            var perc  = linha.querySelector('.esp-perc');
            var valor = linha.querySelector('.esp-valor');

            if ( ! perc || ! valor) {
                return;
            }

            var custo = parseFloat(linha.querySelector('.esp-perc').getAttribute('data-custo'));

            perc.addEventListener('input', function () {
                calcular(perc, valor, custo);
            });
            valor.addEventListener('input', function () {
                calcularPerc(perc, valor, custo);
            });
        })(linhas[i]);
    }
    function limparFormEspecial() {
        var ids = ['esp_busca','esp_produto_id','esp_codigo','esp_custo','esp_venda','esp_perc_original','esp_perc','esp_valor'];
        for (var i = 0; i < ids.length; i++) {
            var el = document.getElementById(ids[i]);
            if (el) el.value = '';
        }
        if (espBusca) espBusca.focus();
    }

    var btnLimpar = document.getElementById('btn-limpar-especial');
    if (btnLimpar) btnLimpar.addEventListener('click', limparFormEspecial);

    var btnsEditar = document.querySelectorAll('.btn-editar-especial');
    for (var be = 0; be < btnsEditar.length; be++) {
        (function (btn) {
            btn.addEventListener('click', function () {
                var tr = btn.closest('tr');
                if (!tr) return;
                var set = function (id, attr) {
                    var el = document.getElementById(id);
                    if (el) el.value = tr.getAttribute(attr) || '';
                };
                set('esp_produto_id', 'data-produto-id');
                set('esp_busca', 'data-descricao');
                set('esp_codigo', 'data-codigo');
                set('esp_custo', 'data-custo');
                set('esp_perc_original', 'data-perc-original');
                set('esp_venda', 'data-venda');
                set('esp_perc', 'data-perc-especial');
                set('esp_valor', 'data-valor-especial');
                if (espBusca) espBusca.focus();
                window.scrollTo({top: 0, behavior: 'smooth'});
            });
        })(btnsEditar[be]);
    }

    // Busca autocomplete (produtos especiais do cliente)
    var acBusca = document.getElementById('ac-busca-especial');
    var formBusca = document.getElementById('form-busca-especial');
    if (acBusca && formBusca) {
        acBusca.addEventListener('autocomplete:selecionar', function () {
            formBusca.submit();
        });
    }

    // Confirmações
    var modal = document.getElementById('modal-confirmar-especial');
    var modalTexto = document.getElementById('modal-confirmar-especial-texto');
    var modalAlerta = document.getElementById('modal-confirmar-especial-alerta');
    var btnSim = document.getElementById('modal-confirmar-especial-sim');
    var btnNao = document.getElementById('modal-confirmar-especial-nao');
    var acaoPendente = null;

    function abrirConfirmacao(msg, alerta, acao) {
        if (modalTexto) modalTexto.textContent = msg || '';
        if (modalAlerta) {
            if (alerta) { modalAlerta.textContent = alerta; modalAlerta.style.display = 'block'; }
            else { modalAlerta.textContent = ''; modalAlerta.style.display = 'none'; }
        }
        acaoPendente = acao || null;
        if (modal) modal.style.display = 'block';
    }
    function fecharConfirmacao() {
        if (modal) modal.style.display = 'none';
        acaoPendente = null;
    }
    if (btnNao) btnNao.addEventListener('click', fecharConfirmacao);
    if (btnSim) btnSim.addEventListener('click', function () {
        var fn = acaoPendente;
        fecharConfirmacao();
        if (typeof fn === 'function') fn();
    });
var formsAcao = document.querySelectorAll('.form-confirmar-acao');
    for (var j = 0; j < formsAcao.length; j++) {
        (function (f) {
            f.addEventListener('submit', function (e) {
                if (f.getAttribute('data-confirmado') === '1') return true;
                e.preventDefault();
                abrirConfirmacao(f.getAttribute('data-msg') || 'Confirma a operação?', f.getAttribute('data-alerta') || '', function () {
                    f.setAttribute('data-confirmado', '1');
                    f.submit();
                });
                return false;
            });
        })(formsAcao[j]);
    }

    var btnsSalvar = document.querySelectorAll('.btn-salvar-especial');
    for (var k = 0; k < btnsSalvar.length; k++) {
        (function (btn) {
            btn.addEventListener('click', function (e) {
                if (btn.getAttribute('data-confirmado') === '1') return true;
                e.preventDefault();
                var formId = btn.getAttribute('form');
                var f = formId ? document.getElementById(formId) : btn.closest('form');
                if (!f) return;
                abrirConfirmacao('Confirma Alteração do Valor do Preço Especial?', '', function () {
                    btn.setAttribute('data-confirmado', '1');
                    if (f.requestSubmit) f.requestSubmit(btn);
                    else f.submit();
                });
                return false;
            });
        })(btnsSalvar[k]);
    }
})();
</script>
