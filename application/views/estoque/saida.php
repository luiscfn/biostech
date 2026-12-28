<?php
$editando = ! empty($registro) && ! empty($lote);
$data_mov = $editando && ! empty($registro['data_movimento']) ? substr((string) $registro['data_movimento'], 0, 10) : date('Y-m-d');
?>
<div class="painel">
    <div class="painel-cabecalho">
        <h3><?= $editando ? 'Editar saída de estoque (Lote ' . (int) $lote . ')' : 'Saída de estoque' ?></h3>
    </div>

    <div class="painel-corpo">
        <?= form_open('estoque/saida' . ($editando ? '?lote=' . (int) $lote : ''), array('id' => 'form-saida')) ?>
            <?php if ($editando): ?>
                <input type="hidden" name="lote" value="<?= (int) $lote ?>">
            <?php endif; ?>

            <div class="form-grid">
                <div class="campo" style="grid-column: span 4;">
                    <label for="setor_id">Setor requisitante</label>
                    <select name="setor_id" id="setor_id">
                        <option value="">(não informado)</option>
                        <?php foreach ($setores as $s): ?>
                            <option value="<?= (int) $s['id'] ?>" <?= ($editando && (int) $registro['setor_id'] === (int) $s['id']) ? 'selected' : '' ?>><?= html_escape($s['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo" style="grid-column: span 5;">
                    <label for="funcionario_id">Responsável / funcionário</label>
                    <select name="funcionario_id" id="funcionario_id">
                        <option value="">(não informado)</option>
                        <?php foreach ($funcionarios as $f): ?>
                            <option value="<?= (int) $f['id'] ?>" <?= ($editando && (int) $registro['funcionario_id'] === (int) $f['id']) ? 'selected' : '' ?>><?= html_escape($f['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo" style="grid-column: span 3;">
                    <label for="data_movimento">Data da saída</label>
                    <input type="date" name="data_movimento" id="data_movimento" value="<?= html_escape($data_mov) ?>">
                </div>

                <div class="campo" style="grid-column: span 5;">
                    <label for="motivo">Motivo</label>
                    <textarea name="motivo" id="motivo" rows="2" maxlength="80" placeholder="Consumo, manutenção, perda..." style="min-height:38px;"><?= $editando ? html_escape($registro['motivo']) : '' ?></textarea>
                </div>

                <div class="campo" style="grid-column: span 7;">
                    <label for="observacao">Observações</label>
                    <textarea name="observacao" id="observacao" rows="2" style="min-height:38px;"><?= $editando ? html_escape($registro['observacao']) : '' ?></textarea>
                </div>
            </div>

            <hr class="divisor">

            <h4 class="secao-titulo">Itens da saída</h4>
            <?php if ($editando): ?>
                <div class="alert alert-warning" style="margin-bottom:10px;">
                    <strong>Edição do lote:</strong> os dados do cabeçalho podem ser alterados. Os itens/quantidades permanecem somente para consulta.
                </div>
            <?php endif; ?>

            <div class="tabela-wrap">
                <?php if ($editando): ?>
                <table class="tabela tabela-itens" data-grupo="saida">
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
                            <?php $n = 0; $totalSaida = 0.0; foreach ($itens_lote as $it): $n++; $subtotal = (float) $it['quantidade'] * (float) $it['custo_unitario']; $totalSaida += $subtotal; ?>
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
                            <td colspan="7" class="num"><strong>Custo total da saída</strong></td>
                            <td class="num"><strong><?= isset($totalSaida) ? moeda_br($totalSaida) : '0,00' ?></strong></td>
                        </tr>
                    </tfoot>
                </table>
                <?php else: ?>
                <table class="tabela tabela-itens" data-itens data-grupo="saida" data-template="linha-saida" data-total="total-saida">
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
                            <td colspan="6" class="num"><strong>Custo total da saída</strong></td>
                            <td class="num"><strong><span id="total-saida">0,00</span></strong></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
                <?php endif; ?>
            </div>

            <div class="ajuda">O saldo nunca pode ficar negativo. A saída consome o saldo e soma no total consumido do produto.</div>

            <div class="form-acoes">
                <?php if ( ! $editando): ?>
                    <button type="button" class="botao secundario" data-adicionar-item="saida">+ Adicionar Item</button>
                <?php endif; ?>
                <button type="submit" class="botao<?= $editando ? ' sucesso' : '' ?>" id="btn-registrar-saida"><?= $editando ? 'Gravar alterações' : 'Registrar Saída' ?></button>
                <?php if ( ! $editando): ?>
                    <button type="button" class="botao secundario" id="btn-cancelar-saida">Cancelar Saída</button>
                <?php endif; ?>
                <a class="botao secundario" href="<?= site_url(! empty($modal) ? 'estoque' : 'estoque/saidas') ?>">Fechar Tela</a>
            </div>

        <?= form_close() ?>
    </div>
</div>

<template id="linha-saida">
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
            <td><input type="text" name="custo[]" class="custo" value="" readonly tabindex="-1" style="text-align:right"></td>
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
    var tbody = document.querySelector('table[data-itens][data-grupo="saida"] tbody');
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
    .tabela-itens[data-grupo="saida"] input.qtd {
        text-align: center;
        -moz-appearance: textfield;
        appearance: textfield;
    }
    .tabela-itens[data-grupo="saida"] input.qtd::-webkit-inner-spin-button,
    .tabela-itens[data-grupo="saida"] input.qtd::-webkit-outer-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .tabela-itens[data-grupo="saida"] tfoot td { padding: 11px 14px; }
</style>
<script>
(function () {
    var btn = document.getElementById('btn-cancelar-saida');
    var form = document.getElementById('form-saida');
    var tabela = document.querySelector('table[data-itens][data-grupo="saida"]');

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

        var setor = document.getElementById('setor_id');
        if (setor) setor.focus();
    });
})();
</script>
<script>
(function () {
    var form = document.getElementById('form-saida');
    if (!form) return;
    var confirmado = false;
    var editando = <?= $editando ? 'true' : 'false' ?>;
    form.addEventListener('submit', function (ev) {
        if (confirmado) return;
        ev.preventDefault();
        var msg = editando ? 'Confirme a alteração da saída de estoque?' : 'Confirme saída dos produtos no Estoque?';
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
