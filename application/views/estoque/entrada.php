<?php
$editando = ! empty($registro) && ! empty($lote);
$data_mov = $editando && ! empty($registro['data_movimento']) ? substr((string) $registro['data_movimento'], 0, 10) : date('Y-m-d');
?>
<div class="painel">
    <div class="painel-cabecalho">
        <h3><?= $editando ? 'Editar entrada de estoque (Lote ' . (int) $lote . ')' : 'Entrada de estoque' ?></h3>
    </div>

    <div class="painel-corpo">
        <?= form_open('estoque/entrada' . ($editando ? '?lote=' . (int) $lote : ''), array('id' => 'form-entrada')) ?>
            <?php if ($editando): ?>
                <input type="hidden" name="lote" value="<?= (int) $lote ?>">
            <?php endif; ?>

            <div class="form-grid">
                <div class="campo" style="grid-column: span 6;">
                    <label for="fornecedor_busca">Fornecedor</label>
                    <div class="autocomplete" data-url="<?= site_url('estoque/buscar_fornecedores') ?>">
                        <input type="text" id="fornecedor_busca" class="autocomplete-busca" placeholder="Digite a razão social, nome fantasia ou CNPJ..." autocomplete="off"
                               value="<?= $editando ? html_escape($registro['fornecedor_nome']) : '' ?>">
                        <input type="hidden" name="fornecedor_id" id="fornecedor_id" value="<?= $editando ? (int) $registro['fornecedor_id'] : '' ?>">
                        <div class="autocomplete-lista"></div>
                    </div>
                    <div class="ajuda">Opcional para devolução ou ajuste de entrada.</div>
                </div>

                <div class="campo" style="grid-column: span 3;">
                    <label for="documento">Documento / nota fiscal</label>
                    <input type="text" name="documento" id="documento" maxlength="30" placeholder="NF, recibo, devolução..." value="<?= $editando ? html_escape($registro['documento']) : '' ?>">
                </div>

                <div class="campo" style="grid-column: span 3;">
                    <label for="data_movimento">Data da entrada</label>
                    <input type="date" name="data_movimento" id="data_movimento" value="<?= html_escape($data_mov) ?>">
                </div>

                <div class="campo" style="grid-column: span 5;">
                    <label for="motivo">Motivo</label>
                    <textarea name="motivo" id="motivo" rows="2" maxlength="80" placeholder="Compra, devolução, bonificação..." style="min-height:38px;"><?= $editando ? html_escape($registro['motivo']) : '' ?></textarea>
                </div>

                <div class="campo" style="grid-column: span 7;">
                    <label for="observacao">Observações</label>
                    <textarea name="observacao" id="observacao" rows="2" style="min-height:38px;"><?= $editando ? html_escape($registro['observacao']) : '' ?></textarea>
                </div>
            </div>

            <hr class="divisor">

            <h4 class="secao-titulo">Itens da entrada</h4>
            <?php if ($editando): ?>
                <div class="alert alert-warning" style="margin-bottom:10px;">
                    <strong>Edição do lote:</strong> os dados do cabeçalho podem ser alterados. Os itens/quantidades permanecem somente para consulta.
                </div>
            <?php endif; ?>

            <div class="tabela-wrap">
                <?php if ($editando): ?>
                <table class="tabela tabela-itens" data-grupo="entrada">
                    <thead>
                        <tr>
                            <th class="num" style="width:42px">#</th>
                            <th>Produto</th>
                            <th class="centro" style="width:70px">Unid.</th>
                            <th class="num" style="width:100px">Saldo anterior</th>
                            <th class="centro" style="width:85px">Qtd</th>
                            <th class="num" style="width:100px">Saldo atual</th>
                            <th class="num" style="width:110px">Custo unit.</th>
                            <th class="num" style="width:105px">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( ! empty($itens_lote)): ?>
                            <?php $n = 0; $totalEntrada = 0.0; foreach ($itens_lote as $it): $n++; $subtotal = (float) $it['quantidade'] * (float) $it['custo_unitario']; $totalEntrada += $subtotal; ?>
                                <tr>
                                    <td class="num"><?= $n ?></td>
                                    <td><?= html_escape($it['produto_codigo'] ? $it['produto_codigo'] . ' - ' : '') ?><?= html_escape($it['produto']) ?></td>
                                    <td class="centro"><?= html_escape($it['unidade']) ?></td>
                                    <td class="num"><?= numero_br($it['saldo_anterior'], 0) ?></td>
                                    <td class="centro"><?= numero_br($it['quantidade'], 0) ?></td>
                                    <td class="num" style="font-weight:700; color:#1a7a3a;"><?= numero_br($it['saldo_atual'], 0) ?></td>
                                    <td class="num"><?= moeda_br($it['custo_unitario']) ?></td>
                                    <td class="num"><?= moeda_br($subtotal) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="8" class="vazio">Nenhum item.</td></tr>
                        <?php endif; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="7" class="num"><strong>Total da entrada</strong></td>
                            <td class="num"><strong><?= isset($totalEntrada) ? moeda_br($totalEntrada) : '0,00' ?></strong></td>
                        </tr>
                    </tfoot>
                </table>
                <?php else: ?>
                <table class="tabela tabela-itens" data-itens data-grupo="entrada" data-template="linha-entrada" data-total="total-entrada">
                    <thead>
                        <tr>
                            <th class="num" style="width:42px">#</th>
                            <th>Produto</th>
                            <th class="centro" style="width:70px">Unid.</th>
                            <th class="num" style="width:85px">Saldo atual</th>
                            <th class="centro" style="width:85px">Qtd</th>
                            <th class="num" style="width:110px">Custo unit.</th>
                            <th class="num" style="width:105px">Subtotal</th>
                            <th class="centro" style="width:55px"></th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                    <tfoot>
                        <tr>
                            <td colspan="6" class="num"><strong>Total da entrada</strong></td>
                            <td class="num"><strong><span id="total-entrada">0,00</span></strong></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
                <?php endif; ?>
            </div>

            <div class="form-acoes">
                <?php if ( ! $editando): ?>
                    <button type="button" class="botao secundario" data-adicionar-item="entrada">+ Adicionar Item</button>
                <?php endif; ?>
                <button type="submit" class="botao<?= $editando ? ' sucesso' : '' ?>" id="btn-registrar-entrada"><?= $editando ? 'Gravar alterações' : 'Registrar Entrada' ?></button>
                <?php if ( ! $editando): ?>
                    <button type="button" class="botao secundario" id="btn-cancelar-entrada">Cancelar Entrada</button>
                <?php endif; ?>
                <a class="botao secundario" href="<?= site_url(! empty($modal) ? 'estoque' : 'estoque/entradas') ?>">Fechar Tela</a>
            </div>

        <?= form_close() ?>
    </div>
</div>

<template id="linha-entrada">
    <table><tbody>
        <tr class="linha-item">
            <td class="num numero-item">1</td>
            <td>
                <div class="autocomplete"
                     data-url="<?= site_url('estoque/buscar_produtos') ?>"
                     data-custo=".custo"
                     data-estoque=".saldo"
                     data-unidade=".unidade">
                    <input type="text" class="autocomplete-busca" placeholder="Código ou descrição do produto..." autocomplete="off">
                    <input type="hidden" name="produto_id[]">
                    <div class="autocomplete-lista"></div>
                </div>
            </td>
            <td><input type="text" class="unidade" value="" readonly tabindex="-1"></td>
            <td><input type="text" class="saldo" value="" readonly tabindex="-1" style="text-align:right"></td>
            <td><input type="number" name="quantidade[]" class="qtd" value="1" min="1" step="1"></td>
            <td><input type="text" name="custo[]" class="custo" value="" placeholder="0,00" inputmode="decimal" style="text-align:right"></td>
            <td class="num total-linha">0,00</td>
            <td class="centro"><button type="button" class="botao perigo pequeno remover-item" title="Remover item">×</button></td>
        </tr>
    </tbody></table>
</template>

<script src="<?= base_url('assets/js/autocomplete.js') ?>"></script>
<script src="<?= base_url('assets/js/estoque.js') ?>"></script>
<?php if ($editando): ?>
<script>
(function () {
    var tbody = document.querySelector('table[data-itens][data-grupo="entrada"] tbody');
    if (!tbody) return;
    var rows = tbody.querySelectorAll('tr.linha-item');
    for (var i = 0; i < rows.length; i++) {
        var hid = rows[i].querySelector('input[type="hidden"][name="produto_id[]"]');
        if (hid && !hid.value) { tbody.removeChild(rows[i]); }
    }
})();
</script>
<?php endif; ?>
<style>
    .tabela-itens[data-grupo="entrada"] input.qtd {
        text-align: center;
        -moz-appearance: textfield;
        appearance: textfield;
    }
    .tabela-itens[data-grupo="entrada"] input.qtd::-webkit-inner-spin-button,
    .tabela-itens[data-grupo="entrada"] input.qtd::-webkit-outer-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .tabela-itens[data-grupo="entrada"] tfoot td { padding: 11px 14px; }
</style>
<script>
(function () {
    var btn = document.getElementById('btn-cancelar-entrada');
    var form = document.getElementById('form-entrada');
    var tabela = document.querySelector('table[data-itens]');

    if (!btn || !form) return;

    function fecharListas(escopo) {
        var listas = escopo.querySelectorAll('.autocomplete-lista');

        for (var i = 0; i < listas.length; i++) {
            listas[i].innerHTML = '';
            listas[i].style.display = 'none';
        }
    }

    btn.addEventListener('click', function () {
        // Descarta tudo o que foi digitado e volta o formulario ao estado inicial.
        form.reset();

        if (tabela) {
            var corpo = tabela.querySelector('tbody');

            if (corpo) {
                var itens = corpo.querySelectorAll('tr.linha-item');

                for (var i = itens.length - 1; i >= 1; i--) {
                    corpo.removeChild(itens[i]);
                }
            }

            fecharListas(tabela);
            tabela.dispatchEvent(new Event('input'));
        }

        fecharListas(form);

        var fornecedor = document.getElementById('fornecedor_busca');
        if (fornecedor) fornecedor.focus();
    });
})();
</script>
<script>
(function () {
    var form = document.getElementById('form-entrada');
    if (!form) return;
    var confirmado = false;
    var editando = <?= $editando ? 'true' : 'false' ?>;
    form.addEventListener('submit', function (ev) {
        if (confirmado) return;
        ev.preventDefault();
        var msg = editando ? 'Confirme a alteração da entrada de estoque?' : 'Confirme entrada dos produtos no Estoque?';
        if (typeof window.confirmarSistema === 'function') {
            window.confirmarSistema(msg, function () {
                confirmado = true;
                form.submit();
            });
        } else if (window.confirm(msg)) {
            confirmado = true;
            form.submit();
        }
    });
})();
</script>
