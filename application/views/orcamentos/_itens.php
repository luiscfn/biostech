<?php
$material = 0.0;
foreach ($itens as $item) { $material += (float) $item['valor_total']; }
?>
<div class="painel-corpo">
    <?php if ($pode_editar): ?>
        <div class="bloco-inclusao">
            <h4 class="secao-titulo destaque" id="titulo-form-item">Incluir item</h4>

            <?= form_open('orcamentos/adicionar_item/' . $registro['numero'], array('id' => 'form-item-novo')) ?>
                <input type="hidden" name="item_id_edicao" id="item_id_edicao" value="">

                <div class="form-grid">
                    <div class="campo" style="grid-column:span 8" id="bloco-item-produto">
                        <label for="item_produto_busca">Produto</label>
                        <div class="autocomplete" data-url="<?= site_url('orcamentos/buscar_produtos' . ( ! empty($registro['cliente_id']) ? '?cliente=' . (int) $registro['cliente_id'] : '')) ?>"
                             data-preco="#item_valor_unitario" data-descricao="descricao_produto"
                             data-unidade="#item_unidade" data-codigo="#item_produto_codigo">
                            <input type="text" id="item_produto_busca" class="autocomplete-busca"
                                   placeholder="Digite o código ou a descrição..." autocomplete="off">
                            <input type="hidden" name="produto_id" id="item_produto_id">
                            <div class="autocomplete-lista"></div>
                        </div>
                        <div class="ajuda" id="ajuda-produto-item">Selecione o produto pelo código ou pela descrição.</div>
                    </div>

                    <div class="campo" style="grid-column:span 1">
                        <label for="item_produto_codigo">Código</label>
                        <input type="text" id="item_produto_codigo" readonly tabindex="-1" value="">
                    </div>

                    <div class="campo" style="grid-column:span 3">
                        <label for="item_unidade">Unidade</label>
                        <input type="text" id="item_unidade" readonly tabindex="-1" value="">
                    </div>

                    <div class="campo" style="grid-column:span 2">
                        <label for="item_quantidade">Quantidade</label>
                        <input type="number" name="quantidade" id="item_quantidade" min="1" step="1" value="1">
                    </div>

                    <div class="campo" style="grid-column:span 2">
                        <label for="item_valor_unitario">Valor unitário</label>
                        <input type="text" name="valor_unitario" id="item_valor_unitario" inputmode="decimal" placeholder="0,00">
                    </div>

                    <div class="campo" style="grid-column:span 8; align-self:end; display:flex; align-items:flex-end; gap:10px; flex-wrap:wrap;">
                        <div style="flex:0 1 150px; min-width:110px;">
                            <label for="item_valor_total">Total</label>
                            <input type="text" name="valor_total" id="item_valor_total" inputmode="decimal" placeholder="calculado">
                        </div>
                        <button type="submit" class="botao sucesso" id="btn-submit-item">Incluir Item</button>
                        <button type="button" class="botao secundario" id="btn-cancelar-edicao-item" style="display:none;">Cancelar</button>
                    </div>

                    <input type="hidden" name="descricao_produto" id="descricao_produto" value="">
                </div>

            <?= form_close() ?>
        </div>
    <?php endif; ?>

    <div class="tabela-wrap tabela-rolagem">
        <table class="tabela">
            <thead>
                <tr>
                    <th class="num" style="width:55px">Item</th>
                    <th style="width:90px">Código</th>
                    <th>Descrição do produto</th>
                    <th class="centro" style="width:70px">Unidade</th>
                    <th class="num" style="width:90px">Qtde</th>
                    <th class="num" style="width:110px">Valor unit.</th>
                    <th class="num" style="width:115px">Valor total</th>
                    <?php if ($pode_editar): ?>
                        <th class="centro" style="width:175px">Ações</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($itens)): ?>
                    <tr><td colspan="<?= $pode_editar ? 8 : 7 ?>" class="vazio">Nenhum item no orçamento.</td></tr>
                <?php else: ?>
                    <?php foreach ($itens as $item): ?>
                        <tr class="linha-item">
                            <td class="num"><?= (int) $item['numero_item'] ?></td>
                            <td>
                                <?php if ( ! empty($item['produto_id'])): ?>
                                    <a href="<?= site_url('produtos/ver/' . $item['produto_id']) ?>"><?= html_escape($item['produto_codigo'] ? $item['produto_codigo'] : (string) $item['produto_id']) ?></a>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td><?= html_escape($item['descricao_produto'] ? $item['descricao_produto'] : ($item['descricao'] ? $item['descricao'] : '-')) ?></td>
                            <td class="centro"><?= html_escape($item['produto_unidade'] ? $item['produto_unidade'] : '-') ?></td>
                            <td class="num"><?= numero_br($item['quantidade']) ?></td>
                            <td class="num"><?= moeda_br($item['valor_unitario']) ?></td>
                            <td class="num"><strong><?= moeda_br($item['valor_total']) ?></strong></td>
                            <?php if ($pode_editar): ?>
                                <td class="centro">
                                    <div class="acoes-tabela">
                                        <button type="button" class="botao secundario pequeno btn-editar-item"
                                            data-id="<?= (int) $item['id'] ?>"
                                            data-produto-id="<?= (int) $item['produto_id'] ?>"
                                            data-descricao="<?= html_escape($item['produto_id'] && $item['produto_descricao'] ? $item['produto_descricao'] : ($item['descricao'] ? $item['descricao'] : ($item['descricao_produto'] ? $item['descricao_produto'] : '')), ENT_QUOTES) ?>"
                                            data-codigo="<?= html_escape($item['produto_codigo'] ? $item['produto_codigo'] : '', ENT_QUOTES) ?>"
                                            data-quantidade="<?= (int) $item['quantidade'] ?>"
                                            data-valor-unit="<?= html_escape(number_format((float) $item['valor_unitario'], 2, ',', '.'), ENT_QUOTES) ?>"
                                            data-valor-total="<?= html_escape(number_format((float) $item['valor_total'], 2, ',', '.'), ENT_QUOTES) ?>"
                                            data-unidade="<?= html_escape($item['produto_unidade'] ? $item['produto_unidade'] : '', ENT_QUOTES) ?>">Editar</button>

                                        <?= form_open('orcamentos/excluir_item/' . $registro['numero'] . '/' . $item['id'], array('class' => 'inline form-excluir-item')) ?>
                                            <?php if (empty($registro['chamado_numero'])): ?>
                                                <button type="submit" class="botao perigo pequeno btn-excluir-item">Excluir</button>
                                            <?php else: ?>
                                                <button type="button" class="botao perigo pequeno" disabled
                                                    title="Não é possível excluir: o orçamento possui chamado/OS vinculado.">Excluir</button>
                                            <?php endif; ?>
                                        <?= form_close() ?>
                                    </div>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="6" class="num"><strong>Total do material</strong></td>
                    <td class="num"><strong><?= moeda_br($material) ?></strong></td>
                    <?php if ($pode_editar): ?><td></td><?php endif; ?>
                </tr>
            </tfoot>
        </table>
    </div>

    <?php if ($pode_editar): ?>
        <hr class="divisor">

        <div class="percentual-massa">
            <div class="campo">
                <?= form_open('orcamentos/aplicar_percentual/' . $registro['numero']) ?>
                    <input type="hidden" name="tipo" value="desconto">
                    <label for="desc_itens">Desconto nos itens (%)</label>
                    <div class="campo-linha">
                        <input type="text" name="percentual" id="desc_itens" inputmode="decimal" placeholder="0,00">
                        <button type="submit" class="botao secundario pequeno">Aplicar Desconto</button>
                        <button type="submit" class="botao secundario pequeno"
                                formaction="<?= site_url('orcamentos/restaurar_percentual/' . $registro['numero'] . '/desconto') ?>"
                                title="Restaura o valor original antes do desconto">Restaurar</button>
                    </div>
                    <div class="ajuda">Aplicado sobre o valor original de cada item.</div>
                <?= form_close() ?>
            </div>

            <div class="campo">
                <?= form_open('orcamentos/aplicar_percentual/' . $registro['numero']) ?>
                    <input type="hidden" name="tipo" value="acrescimo">
                    <label for="acr_itens">Acréscimo nos itens (%)</label>
                    <div class="campo-linha">
                        <input type="text" name="percentual" id="acr_itens" inputmode="decimal" placeholder="0,00">
                        <button type="submit" class="botao secundario pequeno">Aplicar Acréscimo</button>
                        <button type="submit" class="botao secundario pequeno"
                                formaction="<?= site_url('orcamentos/restaurar_percentual/' . $registro['numero'] . '/acrescimo') ?>"
                                title="Restaura o valor original antes do acréscimo">Restaurar</button>
                    </div>
                    <div class="ajuda">Aplicado sobre o valor original de cada item.</div>
                <?= form_close() ?>
            </div>

            <div class="campo originais">
                <?= form_open('orcamentos/restaurar_valores/' . $registro['numero']) ?>
                    <div class="campo-linha" style="flex-wrap:nowrap">
                        <label>Restaurar valores originais</label>
                        <button type="submit" class="botao secundario pequeno">Restaurar</button>
                    </div>
                    <div class="ajuda">
                        Volta cada item ao valor unitário/total original e zera os percentuais em massa.
                    </div>
                <?= form_close() ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
(function () {
    // Mostra 4 itens por vez, com o rodape "Total do material" sempre visivel.
    var VISIVEIS = 4;
    var wrap = document.querySelector('.tabela-rolagem');
    if ( ! wrap) { return; }

    var linhas = wrap.querySelectorAll('tbody tr');
    if (linhas.length <= VISIVEIS) { return; }

    function ajustar() {
        wrap.style.maxHeight = '';

        var topo   = wrap.getBoundingClientRect().top;
        var fim    = linhas[VISIVEIS - 1].getBoundingClientRect().bottom;
        var rodape = wrap.querySelector('tfoot').getBoundingClientRect().height;

        var alvo = Math.ceil(fim - topo + rodape + 1);
        wrap.style.maxHeight = alvo + 'px';

        // A barra de rolagem horizontal reduz a altura util: compensa para a
        // ultima linha nao ficar sob o rodape.
        var celula = wrap.querySelector('tfoot td');
        var sobra  = linhas[VISIVEIS - 1].getBoundingClientRect().bottom - celula.getBoundingClientRect().top;

        if (sobra > 0) {
            wrap.style.maxHeight = (alvo + Math.ceil(sobra) + 1) + 'px';
        }
    }

    ajustar();
    window.addEventListener('load', ajustar);
})();
</script>
