<?php
$total_recebido = 0.0;

foreach ($baixas as $b)
{
    $total_recebido += (float) $b['valor_recebido'];
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <title>Comprovante de recebimento <?= (int) $registro['codigo'] ?>/<?= (int) $registro['parcela'] ?></title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #222; margin: 24px; }
        h1 { font-size: 18px; margin: 0; }
        h2 { font-size: 13px; margin: 16px 0 6px; border-bottom: 1px solid #999; padding-bottom: 3px; }
        .cabecalho { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #333; padding-bottom: 10px; }
        .cabecalho .empresa { font-size: 11px; color: #555; }
        .numero { font-size: 16px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #bbb; padding: 4px 6px; vertical-align: top; }
        th { background: #eee; text-align: left; }
        .rotulo { color: #555; font-size: 10px; text-transform: uppercase; }
        .grade { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px 16px; margin-top: 8px; }
        .grade .campo { border-bottom: 1px dotted #bbb; padding-bottom: 4px; }
        .texto { white-space: pre-line; }
        .direita { text-align: right; }
        .total { font-size: 14px; font-weight: bold; }
        .assinaturas { margin-top: 50px; display: flex; gap: 40px; }
        .assinaturas div { flex: 1; border-top: 1px solid #333; text-align: center; padding-top: 4px; font-size: 11px; }
        .acoes { margin-bottom: 16px; }
        .acoes button { padding: 8px 16px; cursor: pointer; background: #0b3d6b; color: #fff; border: 1px solid #0b3d6b; border-radius: 8px; font-weight: 600; }
        .acoes button:hover { background: #14558f; }
        /* Moldura de impressao: o cabecalho no thead se repete em cada pagina do PDF */
        table.moldura-print { width: 100%; border-collapse: collapse; }
        table.moldura-print > thead > tr > td,
        table.moldura-print > tbody > tr > td { padding: 0; border: 0; vertical-align: top; }
        @media print {
            .acoes { display: none; }
            body { margin: 8mm; }
            table.moldura-print > thead { display: table-header-group; }
        }
    </style>
</head>
<body>

<div class="acoes">
    <button onclick="window.print()">Imprimir</button>
    <button onclick="window.close()">Fechar</button>
</div>

<table class="moldura-print">
    <thead>
        <tr><td>
            <div class="cabecalho">
                <div>
                    <h1><?= APP_NOME ?> - Inform&aacute;tica e Seguran&ccedil;a Eletr&ocirc;nica</h1>
                </div>
                <div class="direita">
                    <div class="numero">Conta a receber <?= (int) $registro['codigo'] ?>/<?= (int) $registro['parcela'] ?></div>
                    <div>Emissão: <?= data_br($registro['data_emissao']) ?></div>
                    <div>Vencimento: <?= data_br($registro['data_vencimento']) ?></div>
                    <div>
                        <?php if (bd_bool($registro['cancelado'])): ?>
                            Cancelada
                        <?php elseif ( ! empty($baixas)): ?>
                            Baixada
                        <?php else: ?>
                            Aberta
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </td></tr>
    </thead>
    <tbody>
        <tr><td>

<h2>Cliente</h2>
<div class="grade">
    <div class="campo" style="grid-column: span 2;">
        <div class="rotulo">Nome</div>
        <?= html_escape($registro['cliente_nome'] ? $registro['cliente_nome'] : '-') ?>
    </div>
    <div class="campo">
        <div class="rotulo">CPF / CNPJ</div>
        <?= html_escape($registro['cliente_cnpj'] ? $registro['cliente_cnpj'] : '-') ?>
    </div>
    <div class="campo">
        <div class="rotulo">OS / Chamado</div>
        <?= html_escape($registro['chamado_numero'] ? $registro['chamado_numero'] : '-') ?>
    </div>
    <div class="campo">
        <div class="rotulo">Documento</div>
        <?= html_escape($registro['numero_documento'] ? $registro['numero_documento'] : '-') ?>
    </div>
    <div class="campo">
        <div class="rotulo">Nota fiscal</div>
        <?= html_escape($registro['numero_nota_fiscal'] ? $registro['numero_nota_fiscal'] : '-') ?>
    </div>
    <div class="campo" style="grid-column: span 2;">
        <div class="rotulo">Centro de custo</div>
        <?= html_escape($registro['centro_custo_nome'] ? $registro['centro_custo_nome'] : '-') ?>
    </div>
</div>

<h2>Histórico</h2>
<div class="texto"><?= html_escape($registro['historico'] ? $registro['historico'] : '-') ?></div>

<h2>Recebimentos</h2>
<table>
    <thead>
        <tr>
            <th>Data</th>
            <th class="direita">Multa</th>
            <th class="direita">Juros</th>
            <th class="direita">Desconto</th>
            <th class="direita">Valor atualizado</th>
            <th class="direita">Valor recebido</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($baixas)): ?>
            <tr><td colspan="6">Nenhum recebimento registrado.</td></tr>
        <?php else: ?>
            <?php foreach ($baixas as $b): ?>
                <tr>
                    <td><?= data_br($b['data_pagamento']) ?></td>
                    <td class="direita"><?= moeda_br($b['multa']) ?></td>
                    <td class="direita"><?= moeda_br($b['juros']) ?></td>
                    <td class="direita"><?= moeda_br($b['desconto']) ?></td>
                    <td class="direita"><?= moeda_br($b['valor_atualizado']) ?></td>
                    <td class="direita"><?= moeda_br($b['valor_recebido']) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<table style="margin-top:12px;width:auto;margin-left:auto">
    <tr>
        <th>Valor do título</th>
        <td class="direita"><?= moeda_br($registro['valor']) ?></td>
    </tr>
    <tr>
        <th>Valor líquido</th>
        <td class="direita"><?= moeda_br($registro['vliq']) ?></td>
    </tr>
    <tr>
        <th>Total recebido</th>
        <td class="direita total"><?= moeda_br($total_recebido) ?></td>
    </tr>
</table>

<div class="assinaturas">
    <div>Responsável pelo recebimento</div>
    <div>Cliente / Pagador</div>
</div>

        </td></tr>
    </tbody>
</table>

</body>
</html>
