<?php
$total = 0.0;
foreach ($servicos_valores as $servico) { $total += (float) $servico['valor_total']; }
?>
<div class="painel-corpo">
    <?php if ($pode_editar): ?>
        <div class="bloco-inclusao">
            <h4 class="secao-titulo destaque" id="titulo-servico-valor">Incluir serviço com valor</h4>

            <?= form_open('orcamentos/adicionar_servico_valor/' . $registro['numero'], array('id' => 'form-servico-valor')) ?>
                <input type="hidden" id="sv_id_edicao" value="">
                <div class="form-grid">
                    <div class="campo" style="grid-column:span 12">
                        <label for="sv_descricao">Descrição</label>
                        <input type="text" name="descricao" id="sv_descricao" maxlength="200" required>
                    </div>

                    <div class="campo" style="grid-column:span 1">
                        <label for="sv_quantidade">Quantidade</label>
                        <input type="number" name="quantidade" id="sv_quantidade" min="1" step="1" value="1">
                    </div>

                    <div class="campo" style="grid-column:span 2">
                        <label for="sv_unitario" style="white-space: nowrap;">Valor unitário</label>
                        <input type="text" name="valor_unitario" id="sv_unitario" inputmode="decimal" placeholder="0,00">
                    </div>

                    <div class="campo" style="grid-column:span 2">
                        <label for="sv_total">Total</label>
                        <input type="text" name="valor_total" id="sv_total" inputmode="decimal" placeholder="calculado">
                    </div>

                    <div class="campo" style="grid-column:span 1">
                        <label>&nbsp;</label>
                        <button type="submit" class="botao sucesso" id="btn-servico-valor-submit"
                                style="width:100%; padding-left:8px; padding-right:8px; font-size:12px;">Incluir Serviço</button>
                    </div>

                    <div class="ajuda" style="grid-column:span 12;">
                        Estes serviços entram em VALSERV e são somados ao total do orçamento.
                    </div>
                </div>
            <?= form_close() ?>
        </div>
    <?php endif; ?>

    <div class="tabela-wrap tabela-rolagem" id="tabela-servicos-valores">
        <table class="tabela">
            <thead>
                <tr>
                    <th class="num" style="width:55px">Item</th>
                    <th>Serviço</th>
                    <th class="num" style="width:80px">Qtd</th>
                    <th class="num" style="width:110px">Valor unit.</th>
                    <th class="num" style="width:110px">Total</th>
                    <?php if ($pode_editar): ?>
                        <th class="centro" style="width:160px">Ações</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($servicos_valores)): ?>
                    <tr><td colspan="<?= $pode_editar ? 6 : 5 ?>" class="vazio">Nenhum serviço com valor cadastrado.</td></tr>
                <?php else: ?>
                    <?php foreach ($servicos_valores as $servico): ?>
                        <?php
                        $servico_id = (int) $servico['id'];
                        $impedimentos = isset($impedimentos_exclusao_servicos_valores[$servico_id])
                            ? $impedimentos_exclusao_servicos_valores[$servico_id]
                            : array();
                        ?>
                        <tr class="linha-item">
                            <td class="num"><?= (int) $servico['numero_item'] ?></td>
                            <td><?= html_escape($servico['descricao']) ?></td>
                            <td class="num"><?= numero_br($servico['quantidade']) ?></td>
                            <td class="num"><?= moeda_br($servico['valor_unitario']) ?></td>
                            <td class="num"><strong><?= moeda_br($servico['valor_total']) ?></strong></td>
                            <?php if ($pode_editar): ?>
                                <td class="centro">
                                    <div class="acoes-tabela">
                                        <button type="button" class="botao secundario pequeno js-editar-servico-valor"
                                            data-id="<?= $servico_id ?>"
                                            data-action="<?= html_escape(site_url('orcamentos/atualizar_servico_valor/' . $registro['numero'] . '/' . $servico_id)) ?>"
                                            data-descricao="<?= html_escape($servico['descricao']) ?>"
                                            data-quantidade="<?= (int) $servico['quantidade'] ?>"
                                            data-valor-unitario="<?= number_format((float) $servico['valor_unitario'], 2, ',', '.') ?>"
                                            data-valor-total="<?= number_format((float) $servico['valor_total'], 2, ',', '.') ?>">Editar</button>

                                        <?= form_open('orcamentos/excluir_servico_valor/' . $registro['numero'] . '/' . $servico_id, array('class' => 'inline')) ?>
                                            <button type="submit" class="botao perigo pequeno"
                                                <?= empty($impedimentos) ? '' : 'disabled' ?>
                                                <?= empty($impedimentos) ? '' : 'title="' . html_escape(implode(' ', $impedimentos)) . '"' ?>
                                                data-confirmar-exclusao="Confirma Exclusão do Serviço?">Excluir</button>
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
                    <td colspan="4" class="num"><strong>Total dos serviços</strong></td>
                    <td class="num"><strong><?= moeda_br($total) ?></strong></td>
                    <?php if ($pode_editar): ?><td></td><?php endif; ?>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<script>
(function () {
    // Mostra 6 serviços por vez, com o rodapé "Total dos serviços" sempre visível.
    var VISIVEIS = 6;
    var wrap = document.getElementById('tabela-servicos-valores');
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

<script>
(function () {
    'use strict';

    var form = document.getElementById('form-servico-valor');
    if ( ! form) { return; }

    var titulo = document.getElementById('titulo-servico-valor');
    var inputId = document.getElementById('sv_id_edicao');
    var inputDescricao = document.getElementById('sv_descricao');
    var inputQuantidade = document.getElementById('sv_quantidade');
    var inputUnitario = document.getElementById('sv_unitario');
    var inputTotal = document.getElementById('sv_total');
    var btnSubmit = document.getElementById('btn-servico-valor-submit');
    var acaoInclusao = form.action;

    function confirmar(msg, callback) {
        if (typeof window.confirmarSistema === 'function') {
            window.confirmarSistema(msg, callback);
            return;
        }

        if (window.confirm(msg)) {
            callback();
        }
    }

    var btnsEditar = document.querySelectorAll('.js-editar-servico-valor');
    for (var i = 0; i < btnsEditar.length; i++) {
        (function (btn) {
            btn.addEventListener('click', function () {
                if (inputId) inputId.value = btn.getAttribute('data-id') || '';
                if (inputDescricao) inputDescricao.value = btn.getAttribute('data-descricao') || '';
                if (inputQuantidade) inputQuantidade.value = btn.getAttribute('data-quantidade') || '1';
                if (inputUnitario) inputUnitario.value = btn.getAttribute('data-valor-unitario') || '';
                if (inputTotal) inputTotal.value = btn.getAttribute('data-valor-total') || '';
                form.action = btn.getAttribute('data-action') || acaoInclusao;
                if (titulo) titulo.textContent = 'Alterar serviço com valor';
                if (btnSubmit) btnSubmit.textContent = 'Alterar Serviço';
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
                if (inputDescricao) inputDescricao.focus();
            });
        })(btnsEditar[i]);
    }

    form.addEventListener('submit', function (ev) {
        ev.preventDefault();

        var isEdit = inputId && inputId.value && inputId.value !== '';
        var msg = isEdit ? 'Confirma alteração do Serviço?' : 'Confirma inclusão do Serviço?';

        confirmar(msg, function () { form.submit(); });
    });
})();
</script>
