<?php
$edicao = ! empty($registro['codigo']);
$data   = $edicao ? $registro['data_cotacao'] : date('Y-m-d');
?>
<style>
.cotacao-itens-rolagem { overflow-y: auto; }
.cotacao-itens-rolagem thead th { position: sticky; top: 0; z-index: 2; background: #f3f5f8; }
.cotacao-itens-rolagem .tabela-itens td,
.cotacao-itens-rolagem .tabela-itens th { font-size: 12px; padding: 6px 7px; vertical-align: middle; }
.cotacao-itens-rolagem .tabela-itens input,
.cotacao-itens-rolagem .tabela-itens select { font-size: 12px; padding: 4px 7px; min-height: 30px; box-sizing: border-box; }
.cotacao-itens-rolagem .tabela-itens .qtd { text-align: center; }
.cotacao-cabecalho-titulo { display: flex; align-items: center; gap: 32px; flex-wrap: wrap; }
.cotacao-origem { display: inline-block; padding: 5px 12px; border-radius: 6px; background: var(--verde-claro, #e6f5ee); color: #11603e; border: 1px solid #bfe6d4; font-size: 12.5px; font-weight: 600; }
.cotacao-origem a { color: inherit; text-decoration: underline; font-weight: 700; }
.cotacao-fornecedores { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px 10px; padding: 6px 0 4px; }
.cotacao-forn-bloco { border: 1px solid #d9e1ea; border-radius: 6px; padding: 7px 6px; background: #fafbfd; min-width: 0; }
.cotacao-forn-titulo { font-weight: 700; font-size: 12px; color: #0b3d6b; margin-bottom: 5px; text-transform: uppercase; letter-spacing: .02em; }
.cotacao-forn-campos { display: grid; grid-template-columns: minmax(0, 130px) minmax(0, 130px) minmax(0, 1fr); gap: 8px; align-items: end; }
.cotacao-forn-campos .campo { margin: 0; min-width: 0; grid-column: auto; }
.cotacao-forn-campos .campo-fornecedor { grid-column: 1 / -1; }
.cotacao-forn-campos .campo label { display: block; font-size: 11px; margin-bottom: 2px; color: #4a5a6a; font-weight: 600; }
.cotacao-forn-campos .campo input,
.cotacao-forn-campos .campo .autocomplete-busca { width: 100%; max-width: 100%; min-width: 0; font-size: 12px; padding: 4px 7px; min-height: 30px; box-sizing: border-box; }
.cotacao-forn-campos .campo-fornecedor .autocomplete { width: 100%; max-width: 100%; }
.linha-detalhe > td { background: #f7f9fb; border-bottom: 2px solid #d7e0ea; padding-top: 5px; padding-bottom: 7px; }
.linha-item > td { border-bottom: 0; padding-top: 8px; padding-bottom: 8px; }
#observacao { min-height: 56px; height: 56px; }
@media (max-width: 1400px) {
    .cotacao-fornecedores { grid-template-columns: 1fr; }
}
</style>
<div class="painel">
    <div class="painel-cabecalho">
        <div class="cotacao-cabecalho-titulo">
            <h3>
                <?= $edicao ? 'Cotação ' . (int) $registro['codigo'] : 'Nova cotação de preços' ?>
            </h3>
            <?php if ($edicao && ! empty($registro['solicitacao_numero'])): ?>
                <span class="cotacao-origem">
                    Importada da solicitação interna
                    <a href="<?= site_url('compras/solicitacao/' . $registro['solicitacao_numero']) ?>"><?= (int) $registro['solicitacao_numero'] ?></a>.
                </span>
            <?php endif; ?>
        </div>

        <div class="acoes-ficha">
            <?php if ($edicao): ?>
                <a class="botao secundario pequeno" href="<?= site_url('compras/imprimir_cotacao/' . $registro['codigo']) ?>" target="_blank">Imprimir</a>
            <?php endif; ?>
            <a class="botao secundario pequeno" href="<?= site_url('compras/cotacoes') ?>">Voltar</a>
        </div>
    </div>

    <div class="painel-corpo">
        <?= form_open($edicao ? 'compras/cotacao/' . $registro['codigo'] : 'compras/cotacao') ?>

            <?php if ($edicao && ! empty($registro['solicitacao_numero'])): ?>
                <input type="hidden" name="solicitacao_numero" value="<?= (int) $registro['solicitacao_numero'] ?>">
            <?php endif; ?>

            <div class="form-grid">
                <div class="campo" style="grid-column: span 2;">
                    <label for="data_cotacao">Data da cotação *</label>
                    <input type="date" name="data_cotacao" id="data_cotacao" value="<?= html_escape($data) ?>" required>
                </div>

                <div class="campo" style="grid-column: span 2;">
                    <label for="num_os">Nº Chamado/OS</label>
                    <input type="text" name="num_os" id="num_os" maxlength="16"
                           value="<?= $edicao ? html_escape($registro['num_os']) : '' ?>">
                </div>

                <div class="campo terco">
                    <label for="funcionario_id">Responsável pela cotação *</label>
                    <select name="funcionario_id" id="funcionario_id" required>
                        <option value="">-</option>
                        <?php foreach ($funcionarios as $f): ?>
                            <option value="<?= (int) $f['id'] ?>"
                                <?= $edicao && (int) $registro['funcionario_id'] === (int) $f['id'] ? 'selected' : '' ?>>
                                <?= html_escape($f['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo terco">
                    <label for="solicitante_id">Solicitante</label>
                    <select name="solicitante_id" id="solicitante_id">
                        <option value="">-</option>
                        <?php foreach ($funcionarios as $f): ?>
                            <option value="<?= (int) $f['id'] ?>"
                                <?= $edicao && (int) $registro['solicitante_id'] === (int) $f['id'] ? 'selected' : '' ?>>
                                <?= html_escape($f['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo full">
                    <label for="observacao">Observações</label>
                    <textarea name="observacao" id="observacao"><?= $edicao ? html_escape($registro['observacao']) : '' ?></textarea>
                </div>
            </div>

            <hr class="divisor">

            <h4 class="secao-titulo">Itens e propostas (até 3 fornecedores por item)</h4>

            <div class="tabela-wrap cotacao-itens-rolagem" id="cotacao-itens-wrap">
                <table class="tabela tabela-itens" data-cotacao data-template="linha-cotacao" data-grupo="cotacao">
                    <thead>
                        <tr>
                            <th class="num" style="width:40px">#</th>
                            <th style="width:290px">Produto</th>
                            <th class="num" style="width:110px">Vl. Compra</th>
                            <th class="centro" style="width:120px">Qtd</th>
                            <th style="width:260px">Escolhido</th>
                            <th class="centro" style="width:60px"></th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>

            <div class="form-acoes">
                <button type="button" class="botao secundario" data-adicionar-item="cotacao">+ Adicionar Item</button>
                <button type="submit" class="botao sucesso">Salvar Cotação</button>
                <a class="botao secundario" href="<?= site_url('compras/cotacoes') ?>">Cancelar</a>
            </div>

        <?= form_close() ?>
    </div>
</div>

<template id="linha-cotacao">
    <table><tbody>
        <tr class="linha-item">
            <td class="num numero-item" rowspan="2">1</td>
            <td>
                <div class="autocomplete" data-url="<?= site_url('compras/buscar_produtos') ?>" data-custo=".produto-valor-compra">
                    <input type="text" class="autocomplete-busca" placeholder="Código ou descrição..." autocomplete="off" style="width:100%;min-width:200px;max-width:270px;font-size:12px;padding:4px 7px;">
                    <input type="hidden" name="produto_id[]">
                    <div class="autocomplete-lista"></div>
                </div>
            </td>
            <td><input type="text" class="produto-valor-compra" readonly tabindex="-1" placeholder="-" style="text-align:right;"></td>
            <td><input type="text" inputmode="decimal" name="quantidade[]" class="qtd" value="1" style="text-align:center;width:100%;min-width:80px;font-size:12px;padding:4px 7px;"></td>
            <td><select name="fornecedor_escolhido[]" class="fornecedor-escolhido" style="width:100%;min-width:200px;font-size:12px;padding:4px 7px;"><option value="">-</option></select></td>
            <td class="centro" rowspan="2"><button type="button" class="botao perigo pequeno remover-item" title="Remover item">×</button></td>
        </tr>
        <tr class="linha-detalhe">
            <td colspan="4">
                <div class="cotacao-fornecedores">
                    <div class="cotacao-forn-bloco">
                        <div class="cotacao-forn-titulo">Fornecedor 1</div>
                        <div class="cotacao-forn-campos">
                            <div class="campo campo-fornecedor">
                                <div class="autocomplete fornecedor-1" data-url="<?= site_url('compras/buscar_fornecedores') ?>">
                                    <input type="text" class="autocomplete-busca" placeholder="Nome do fornecedor..." autocomplete="off">
                                    <input type="hidden" name="fornecedor_1[]">
                                    <div class="autocomplete-lista"></div>
                                </div>
                            </div>
                            <div class="campo campo-preco"><label>Preço</label><input type="text" name="preco_1[]" class="preco-cotacao" data-fornecedor="1" inputmode="decimal" style="text-align:right;"></div>
                            <div class="campo campo-total"><label>Total</label><input type="text" name="total_1[]" class="total-cotacao" data-fornecedor="1" readonly tabindex="-1" style="text-align:right;background:#f3f5f8;"></div>
                        </div>
                    </div>
                    <div class="cotacao-forn-bloco">
                        <div class="cotacao-forn-titulo">Fornecedor 2</div>
                        <div class="cotacao-forn-campos">
                            <div class="campo campo-fornecedor">
                                <div class="autocomplete fornecedor-2" data-url="<?= site_url('compras/buscar_fornecedores') ?>">
                                    <input type="text" class="autocomplete-busca" placeholder="Nome do fornecedor..." autocomplete="off">
                                    <input type="hidden" name="fornecedor_2[]">
                                    <div class="autocomplete-lista"></div>
                                </div>
                            </div>
                            <div class="campo campo-preco"><label>Preço</label><input type="text" name="preco_2[]" class="preco-cotacao" data-fornecedor="2" inputmode="decimal" style="text-align:right;"></div>
                            <div class="campo campo-total"><label>Total</label><input type="text" name="total_2[]" class="total-cotacao" data-fornecedor="2" readonly tabindex="-1" style="text-align:right;background:#f3f5f8;"></div>
                        </div>
                    </div>
                    <div class="cotacao-forn-bloco">
                        <div class="cotacao-forn-titulo">Fornecedor 3</div>
                        <div class="cotacao-forn-campos">
                            <div class="campo campo-fornecedor">
                                <div class="autocomplete fornecedor-3" data-url="<?= site_url('compras/buscar_fornecedores') ?>">
                                    <input type="text" class="autocomplete-busca" placeholder="Nome do fornecedor..." autocomplete="off">
                                    <input type="hidden" name="fornecedor_3[]">
                                    <div class="autocomplete-lista"></div>
                                </div>
                            </div>
                            <div class="campo campo-preco"><label>Preço</label><input type="text" name="preco_3[]" class="preco-cotacao" data-fornecedor="3" inputmode="decimal" style="text-align:right;"></div>
                            <div class="campo campo-total"><label>Total</label><input type="text" name="total_3[]" class="total-cotacao" data-fornecedor="3" readonly tabindex="-1" style="text-align:right;background:#f3f5f8;"></div>
                        </div>
                    </div>
                </div>
            </td>
        </tr>
    </tbody></table>
</template>

<script>
window.BIOSTECH_COTACAO_ITENS = <?= json_encode(array_map(function ($i) {
    return array(
        'produto_id'           => (int) $i['produto_id'],
        'descricao'            => $i['descricao'],
        'quantidade'           => (float) $i['quantidade'],
        'valor_compra'         => $i['valor_compra'] !== NULL ? (float) $i['valor_compra'] : NULL,
        'fornecedor_1'         => $i['fornecedor_1'] !== NULL ? (int) $i['fornecedor_1'] : NULL,
        'fornecedor_1_nome'    => $i['fornecedor_1_nome'],
        'preco_1'              => $i['preco_1'] !== NULL ? (float) $i['preco_1'] : NULL,
        'fornecedor_2'         => $i['fornecedor_2'] !== NULL ? (int) $i['fornecedor_2'] : NULL,
        'fornecedor_2_nome'    => $i['fornecedor_2_nome'],
        'preco_2'              => $i['preco_2'] !== NULL ? (float) $i['preco_2'] : NULL,
        'fornecedor_3'         => $i['fornecedor_3'] !== NULL ? (int) $i['fornecedor_3'] : NULL,
        'fornecedor_3_nome'    => $i['fornecedor_3_nome'],
        'preco_3'              => $i['preco_3'] !== NULL ? (float) $i['preco_3'] : NULL,
        'fornecedor_escolhido' => $i['fornecedor_escolhido'] !== NULL ? (int) $i['fornecedor_escolhido'] : NULL,
    );
}, $itens), JSON_UNESCAPED_UNICODE) ?>;
</script>

<script src="<?= base_url('assets/js/autocomplete.js') ?>"></script>
<script src="<?= base_url('assets/js/compras.js?v=7') ?>"></script>
<script>
(function () {
    var VISIVEIS = 5;
    var wrap = document.getElementById('cotacao-itens-wrap');
    if (!wrap) return;
    var tbody = wrap.querySelector('tbody');
    if (!tbody) return;

    function ajustar() {
        var linhas = tbody.querySelectorAll('tr.linha-item');
        if (linhas.length <= VISIVEIS) {
            wrap.style.maxHeight = '';
            return;
        }
        var pos = wrap.scrollTop;
        wrap.scrollTop = 0;
        var topo = wrap.getBoundingClientRect().top;
        var ancora = linhas[VISIVEIS - 1];
        var detalhe = ancora.nextElementSibling;
        if (detalhe && detalhe.classList.contains('linha-detalhe')) {
            ancora = detalhe;
        }
        var fim = ancora.getBoundingClientRect().bottom;
        var barra = wrap.offsetHeight - wrap.clientHeight;
        wrap.style.maxHeight = (Math.ceil(fim - topo) + barra + 1) + 'px';
        wrap.scrollTop = pos;
    }

    function agendar() { setTimeout(ajustar, 30); }

    agendar();
    window.addEventListener('load', agendar);
    window.addEventListener('resize', agendar);
    if (window.MutationObserver) {
        new MutationObserver(agendar).observe(tbody, { childList: true });
    }
})();
</script>
