<?php
$encerrado = bd_bool($registro['encerrado']);
$total_atual = (float) $registro['valor_material'] + (float) $registro['valor_servico']
    + (float) $registro['valor_mao_obra'] + (float) $registro['material_fixacao']
    + (float) $registro['valor_imposto'] + (float) $registro['acrescimo_custo']
    - (float) $registro['valor_desconto'];

$defeito_relatado   = trim((string) $registro['defeito_relatado']) !== '' ? $registro['defeito_relatado'] : '';
$defeito_constatado = trim((string) $registro['defeito_constatado']) !== '' ? $registro['defeito_constatado'] : '';
$servico_executado  = trim((string) $registro['servico_executado']) !== '' ? $registro['servico_executado'] : '';
$observacao         = trim((string) $registro['observacao']) !== '' ? $registro['observacao'] : '';
?>
<style>
/* Aba Dados do chamado: rotulos fora da caixa, acima de cada campo */
.chamado-aba-dados .detalhes-borda .detalhe {
    border: 0;
    border-radius: 0;
    padding: 0;
    background: transparent;
    min-height: 0;
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.chamado-aba-dados .detalhe .rotulo {
    margin-bottom: 0;
    line-height: 1.3;
}
.chamado-aba-dados .detalhe .valor {
    flex: 1 1 auto;
    border: 1px solid #b9c6d8;
    border-radius: 5px;
    background: #fff;
    padding: 8px 10px;
    min-height: 35px;
    font-size: 13.5px;
    line-height: 1.45;
    color: #1c2b3e;
    box-sizing: border-box;
}
</style>

<div class="painel-corpo chamado-aba-dados">
    <div class="detalhes detalhes-borda">
        <div class="detalhe" style="grid-column: span 2;">
            <div class="rotulo">Defeito relatado</div>
            <div class="valor texto-longo"><?= $defeito_relatado !== '' ? nl2br(html_escape($defeito_relatado)) : '&nbsp;' ?></div>
        </div>
        <div class="detalhe" style="grid-column: span 2;">
            <div class="rotulo">Defeito constatado</div>
            <div class="valor texto-longo"><?= $defeito_constatado !== '' ? nl2br(html_escape($defeito_constatado)) : '&nbsp;' ?></div>
        </div>
        <div class="detalhe" style="grid-column: span 2;">
            <div class="rotulo">Serviço executado</div>
            <div class="valor texto-longo"><?= $servico_executado !== '' ? nl2br(html_escape($servico_executado)) : '&nbsp;' ?></div>
        </div>
        <div class="detalhe" style="grid-column: span 2;">
            <div class="rotulo">Observações</div>
            <div class="valor texto-longo"><?= $observacao !== '' ? nl2br(html_escape($observacao)) : '&nbsp;' ?></div>
        </div>
    </div>

    <hr class="divisor">

    <div class="detalhes detalhes-borda">
        <div class="detalhe"><div class="rotulo">Material (peças)</div><div class="valor"><?= moeda_br($registro['valor_material']) ?></div></div>
        <div class="detalhe"><div class="rotulo">Serviços</div><div class="valor"><?= moeda_br($registro['valor_servico']) ?></div></div>
        <div class="detalhe"><div class="rotulo">Mão de obra</div><div class="valor"><?= moeda_br($registro['valor_mao_obra']) ?></div></div>
        <div class="detalhe"><div class="rotulo">Material de fixação</div><div class="valor"><?= moeda_br($registro['material_fixacao']) ?></div></div>
        <div class="detalhe"><div class="rotulo">Imposto</div><div class="valor"><?= moeda_br($registro['valor_imposto']) ?></div></div>
        <div class="detalhe"><div class="rotulo">Acréscimo de custo</div><div class="valor"><?= moeda_br($registro['acrescimo_custo']) ?></div></div>
        <div class="detalhe"><div class="rotulo">Desconto</div><div class="valor"><?= moeda_br($registro['valor_desconto']) ?></div></div>
        <div class="detalhe"><div class="rotulo">Valor faturado</div><div class="valor"><?= moeda_br($registro['valor_faturado']) ?></div></div>
        <div class="detalhe"><div class="rotulo">Total atual</div><div class="valor"><strong><?= moeda_br($total_atual) ?></strong></div></div>
        <div class="detalhe"><div class="rotulo">Parcelas</div><div class="valor"><?= (int) $registro['qtd_parcelas'] ?></div></div>
    </div>

    <hr class="divisor">

    <div class="detalhes detalhes-borda" style="grid-template-columns: repeat(3, minmax(220px, 1fr));">
        <div class="detalhe"><div class="rotulo">Cadastrado por</div><div class="valor"><?= html_escape($registro['usuario_cadastro'] ? $registro['usuario_cadastro'] : '') ?>&nbsp;</div></div>
        <div class="detalhe"><div class="rotulo">Alterado por</div><div class="valor"><?= html_escape($registro['usuario_alteracao'] ? $registro['usuario_alteracao'] : '') ?>&nbsp;</div></div>
        <div class="detalhe"><div class="rotulo">Encerrado por</div><div class="valor"><?= html_escape($registro['usuario_encerramento'] ? $registro['usuario_encerramento'] : '') ?>&nbsp;</div></div>
        <div class="detalhe"><div class="rotulo">Data do cadastro</div><div class="valor"><?= $registro['data_cadastro'] ? data_hora_br($registro['data_cadastro']) : '' ?>&nbsp;</div></div>
        <div class="detalhe"><div class="rotulo">Data da alteração</div><div class="valor"><?= $registro['data_alteracao'] ? data_hora_br($registro['data_alteracao']) : '' ?>&nbsp;</div></div>
        <div class="detalhe"><div class="rotulo">Data do encerramento</div><div class="valor"><?= $registro['data_encerramento'] ? data_hora_br($registro['data_encerramento']) : '' ?>&nbsp;</div></div>
    </div>

    <?php if ($encerrado): ?>
        <hr class="divisor">
        <div class="acoes-ficha">
            <?= form_open('chamados/reabrir/' . $registro['numero'], array('class' => 'inline', 'data-confirmar-exclusao' => 'Reabrir este registro?')) ?>
                <input type="text" name="motivo" placeholder="Motivo da reabertura" maxlength="200" style="min-width:240px">
                <button type="submit" class="botao secundario pequeno">Reabrir</button>
            <?= form_close() ?>

            <?= form_open('chamados/cancelar_encerramento/' . $registro['numero'], array('class' => 'inline', 'data-confirmar-exclusao' => 'Cancelar o encerramento e as contas a receber geradas?')) ?>
                <button type="submit" class="botao perigo pequeno">Cancelar Encerramento</button>
            <?= form_close() ?>
        </div>
    <?php endif; ?>
</div>
