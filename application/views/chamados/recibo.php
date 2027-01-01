<?php
$forma_nome = '';
if ( ! empty($plano['forma_recebimento_codigo']) && isset($dominios['forma_recebimento'][(int) $plano['forma_recebimento_codigo']]))
{
    $forma_nome = $dominios['forma_recebimento'][(int) $plano['forma_recebimento_codigo']];
}

$documento_nome = '';
if ( ! empty($plano['documento_codigo']) && isset($dominios['documento'][(int) $plano['documento_codigo']]))
{
    $documento_nome = $dominios['documento'][(int) $plano['documento_codigo']];
}

$condicao_nome = '';
if ( ! empty($plano['condicao_pagamento_codigo']) && isset($dominios['condicao_pagamento'][(int) $plano['condicao_pagamento_codigo']]))
{
    $condicao_nome = $dominios['condicao_pagamento'][(int) $plano['condicao_pagamento_codigo']];
}

$tem_material = ! empty($plano['tem_material_trabalho']) && bd_bool($plano['tem_material_trabalho']);
$material_devolvido = ! empty($plano['material_devolvido']) && bd_bool($plano['material_devolvido']);
$numero_recibo = ! empty($plano['numero_recibo']) ? (int) $plano['numero_recibo'] : '';

$total_material = (float) $registro['total_pecas'];
$total_servico  = (float) $registro['total_servicos'];
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <title>Recibo <?= $numero_recibo !== '' ? (int) $numero_recibo : '' ?></title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #222; margin: 24px; }
        h1 { font-size: 18px; margin: 0; }
        h2 { font-size: 13px; margin: 16px 0 6px; border-bottom: 1px solid #999; padding-bottom: 3px; text-transform: uppercase; }
        .cabecalho { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #333; padding-bottom: 10px; gap: 20px; }
        .cabecalho .direita { text-align: right; }
        .recibo-numero { font-size: 18px; font-weight: bold; }
        .numero { font-size: 15px; font-weight: bold; }
        .grade { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px 16px; margin-top: 8px; }
        .grade .campo { border-bottom: 1px dotted #bbb; padding-bottom: 4px; }
        .rotulo { color: #555; font-size: 10px; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #bbb; padding: 5px 6px; vertical-align: top; }
        th { background: #eee; text-align: left; }
        .direita { text-align: right; }
        .total { font-size: 14px; font-weight: bold; background: #eef7fa; }
        .texto-recibo { margin-top: 14px; line-height: 1.6; }
        .assinaturas { margin-top: 50px; display: flex; gap: 40px; }
        .assinaturas div { flex: 1; border-top: 1px solid #333; text-align: center; padding-top: 4px; font-size: 11px; }
        .acoes { margin-bottom: 16px; }
        .acoes button { padding: 8px 16px; cursor: pointer; background: #0b3d6b; color: #fff; border: 1px solid #0b3d6b; border-radius: 8px; font-weight: 600; }
        .acoes button:hover { background: #14558f; }
        @media print {
            .acoes { display: none; }
            body { margin: 8mm; }
        }
    </style>
</head>
<body>

<div class="acoes">
    <button type="button" onclick="window.print()">Imprimir</button>
    <button type="button" onclick="window.close()">Fechar</button>
</div>

<div class="cabecalho">
    <div>
        <h1><?= APP_NOME ?> - Inform&aacute;tica e Seguran&ccedil;a Eletr&ocirc;nica</h1>
        <div>Recibo de presta&ccedil;&atilde;o de servi&ccedil;os</div>
    </div>
    <div class="direita">
        <div class="recibo-numero">RECIBO Nº <?= $numero_recibo !== '' ? (int) $numero_recibo : '' ?></div>
        <div class="numero"><?= html_escape($registro['categoria']) ?> <?= html_escape($registro['numero']) ?></div>
        <div>Emissão: <?= data_br(isset($plano['data_emissao']) ? $plano['data_emissao'] : '') ?></div>
    </div>
</div>

<h2>Cliente</h2>
<div class="grade">
    <div class="campo" style="grid-column: span 2;">
        <div class="rotulo">Nome</div>
        <?= html_escape($registro['cliente_nome']) ?>
    </div>
    <div class="campo">
        <div class="rotulo">CPF / CNPJ</div>
        <?= html_escape($registro['cpf_cnpj'] ? $registro['cpf_cnpj'] : '') ?>
    </div>
</div>

<h2>Dados do Pagamento</h2>
<div class="grade">
    <div class="campo">
        <div class="rotulo">Data de Emissão</div>
        <?= data_br(isset($plano['data_emissao']) ? $plano['data_emissao'] : '') ?>
    </div>
    <div class="campo">
        <div class="rotulo">Data de Vencimento</div>
        <?= data_br(isset($plano['data_vencimento_base']) ? $plano['data_vencimento_base'] : '') ?>
    </div>
    <div class="campo">
        <div class="rotulo">Forma de Recebimento</div>
        <?= html_escape($forma_nome) ?>
    </div>
    <div class="campo">
        <div class="rotulo">Tipo de Documento</div>
        <?= html_escape($documento_nome) ?>
    </div>
    <div class="campo">
        <div class="rotulo">Prazo de Pagamento</div>
        <?= html_escape($condicao_nome) ?>
    </div>
    <div class="campo">
        <div class="rotulo">Material Coletivo de Trabalho?</div>
        <?= $tem_material ? 'S' : 'N' ?>
    </div>
    <div class="campo">
        <div class="rotulo">Material devolvido pelo Técnico?</div>
        <?= $material_devolvido ? 'S' : 'N' ?>
    </div>
</div>

<h2>Custo Final do Serviço</h2>
<table>
    <thead>
        <tr>
            <th class="direita">Vlr do Material</th>
            <th class="direita">Vlr do Serviço</th>
            <th class="direita">Vlr Mão Obra</th>
            <th class="direita">Vlr M.F/Adm/Serviço</th>
            <th class="direita">Vlr Acréscimo Custo</th>
            <th class="direita">Vlr do Imposto</th>
            <th class="direita">Vlr do Desconto</th>
            <th class="direita">Valor Total</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td class="direita"><?= moeda_br($total_material) ?></td>
            <td class="direita"><?= moeda_br($total_servico) ?></td>
            <td class="direita"><?= moeda_br($registro['valor_mao_obra']) ?></td>
            <td class="direita"><?= moeda_br($registro['material_fixacao']) ?></td>
            <td class="direita"><?= moeda_br($registro['acrescimo_custo']) ?></td>
            <td class="direita"><?= moeda_br($registro['valor_imposto']) ?></td>
            <td class="direita"><?= moeda_br($registro['valor_desconto']) ?></td>
            <td class="direita total"><?= moeda_br($total) ?></td>
        </tr>
    </tbody>
</table>

<div class="texto-recibo">
    Recebi(emos) de <strong><?= html_escape($registro['cliente_nome']) ?></strong>
    a importância total de <strong>R$ <?= moeda_br($total) ?></strong>,
    referente à prestação de serviços objeto do(a) <?= html_escape($registro['categoria']) ?> <?= html_escape($registro['numero']) ?>.
</div>

<?php if ( ! empty($parcelas)): ?>
    <h2>Parcelas</h2>
    <table>
        <thead>
            <tr>
                <th style="width:80px">Parcela</th>
                <th style="width:130px" class="direita">Valor</th>
                <th style="width:130px">Vencimento</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($parcelas as $p): ?>
                <tr>
                    <td><?= (int) $p['numero'] ?></td>
                    <td class="direita"><?= moeda_br($p['valor']) ?></td>
                    <td><?= data_br($p['vencimento']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<div class="assinaturas">
    <div><?= html_escape($registro['cliente_nome']) ?></div>
    <div><?= APP_NOME ?></div>
</div>

</body>
</html>
