<?php
$grupos = array();
foreach ($registros as $r) {
    $gcod = (string) ($r['grupo'] !== null ? $r['grupo'] : '');
    $gnome = $r['grupo_nome'] ? $r['grupo_nome'] : ($gcod !== '' ? $gcod : 'Sem grupo');
    $scod = (string) ($r['subgrupo'] !== null ? $r['subgrupo'] : '');
    $snome = $r['subgrupo_nome'] ? $r['subgrupo_nome'] : ($scod !== '' ? $scod : 'Sem subgrupo');
    $gkey = $gcod . '|' . $gnome;
    $skey = $scod . '|' . $snome;
    if (!isset($grupos[$gkey])) $grupos[$gkey] = array('nome' => $gnome, 'subgrupos' => array());
    if (!isset($grupos[$gkey]['subgrupos'][$skey])) $grupos[$gkey]['subgrupos'][$skey] = array('nome' => $snome, 'itens' => array());
    $grupos[$gkey]['subgrupos'][$skey]['itens'][] = $r;
}

$filtro_txt = array();
if ($busca !== '') $filtro_txt[] = 'Busca: ' . $busca;
if ($grupo !== '') $filtro_txt[] = 'Grupo: ' . ($grupo_nome !== '' ? $grupo_nome : $grupo);
if ($subgrupo !== '') $filtro_txt[] = 'Subgrupo: ' . ($subgrupo_nome !== '' ? $subgrupo_nome : $subgrupo);
if ($situacao !== '') $filtro_txt[] = 'Situação: ' . $situacao;
$emissao = date('d/m/Y H:i');
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <title><?= html_escape($titulo) ?></title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; color: #111; margin: 20px; }
        .cabecalho-relatorio { text-align: center; margin-bottom: 10px; border-bottom: 1px solid #999; padding-bottom: 8px; }
        .cabecalho-relatorio .empresa { font-size: 16px; font-weight: bold; margin-bottom: 2px; }
        .cabecalho-relatorio .titulo-relatorio { font-size: 14px; font-weight: bold; }
        .meta { color: #555; margin-bottom: 10px; font-size: 10px; }
        .acoes { margin-bottom: 14px; }
        .acoes button { padding: 6px 12px; border: 1px solid #999; background: #f5f5f5; cursor: pointer; border-radius: 4px; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; table-layout: fixed; }
        th, td { border: 1px solid #ccc; padding: 4px 5px; vertical-align: top; font-size: 10px; }
        th { background: #e8e8e8; text-align: left; font-weight: bold; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        .num { text-align: right; white-space: nowrap; }
        .centro { text-align: center; }
        .grupo-subgrupo { background: #f4f4f4; font-weight: bold; text-align: left; }
        .total { margin-top: 10px; font-weight: bold; font-size: 11px; }
        .col-codigo { width: 40px; }
        .col-produto { width: auto; }
        .col-unidade { width: 40px; }
        .col-situacao { width: 30px; font-size: 8.5px; }
        .col-custo { width: 10px; font-size: 7.5px; white-space: nowrap; }
        .col-venda { width: 10px; font-size: 7.5px; white-space: nowrap; }
        .col-lucro { width: 10px; font-size: 7.5px; white-space: nowrap; }
        td.col-custo, td.col-venda, td.col-lucro { font-size: 7px; padding: 2px 1px; white-space: normal; }
        .th-valores { text-align: center; background: #dcdcdc; width: 3cap; }
        .th-sub { background: #ededed; }
        /* Moldura de impressao: o cabecalho no thead se repete em cada pagina do PDF */
        table.moldura-print { width: 100%; border-collapse: collapse; }
        table.moldura-print > thead > tr > td,
        table.moldura-print > tbody > tr > td { padding: 0; border: 0; vertical-align: top; }
        @page {
            margin: 20mm 8mm 16mm 8mm;
            @bottom-left { content: "Emissão: <?= $emissao ?>"; font-size: 9px; color: #444; }
            @bottom-right { content: "Página " counter(page) " de " counter(pages); font-size: 9px; color: #444; }
        }
        @media print {
            .acoes { display: none; }
            .meta { font-size: 9px; }
            body { margin: 0; }
            table.moldura-print > thead { display: table-header-group; }
            th, td { font-size: 8.5px; padding: 2px 3px; }
        }
    </style>
</head>
<body>
    <table class="moldura-print">
        <thead>
            <tr><td>
                <div class="cabecalho-relatorio">
                    <div class="empresa">BIOSTECH - Inform&aacute;tica e Seguran&ccedil;a Eletr&ocirc;nica</div>
                    <div class="titulo-relatorio"><?= html_escape($titulo) ?></div>
                </div>
            </td></tr>
        </thead>
        <tbody>
            <tr><td>

    <div class="meta">
        <?php if (!empty($filtro_txt)): ?>
            Filtros: <?= html_escape(implode(' | ', $filtro_txt)) ?>
        <?php else: ?>
            Filtros: Todos
        <?php endif; ?>
    </div>

    <div class="acoes">
        <button type="button" onclick="window.print()">Imprimir</button>
        <button type="button" onclick="window.close()">Fechar</button>
    </div>

    <?php if (empty($registros)): ?>
        <p>Nenhum produto encontrado.</p>
    <?php else: ?>
        <?php $total_geral = 0; ?>
        <?php foreach ($grupos as $g): ?>
            <?php foreach ($g['subgrupos'] as $sg): ?>
                <table>
                    <colgroup>
                        <col style="width:5%;">
                        <col style="width:68%;">
                        <col style="width:5.5%;">
                        <col style="width:5.5%;">
                        <col style="width:5.5%;">
                        <col style="width:5.5%;">
                        <col style="width:5%;">
                    </colgroup>
                    <thead>
                        <tr>
                            <th colspan="7" class="grupo-subgrupo">
                                Grupo: <?= html_escape($g['nome']) ?> &nbsp;|&nbsp; Subgrupo: <?= html_escape($sg['nome']) ?>
                            </th>
                        </tr>
                        <tr>
                            <th class="col-codigo" rowspan="2">C&oacute;digo</th>
                            <th class="col-produto" rowspan="2">Produto</th>
                            <th class="col-unidade" rowspan="2">Unidade</th>
                            <th class="col-situacao centro" rowspan="2">Situa&ccedil;&atilde;o</th>
                            <th class="th-valores" colspan="3">Valores</th>
                        </tr>
                        <tr>
                            <th class="num col-custo th-sub">Custo</th>
                            <th class="num col-venda th-sub">Venda</th>
                            <th class="centro col-lucro th-sub">% Lucro</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sg['itens'] as $r): ?>
                            <?php $total_geral++; ?>
                            <tr>
                                <td><?= (int) $r['id'] ?></td>
                                <td><?= html_escape($r['descricao']) ?></td>
                                <td><?= html_escape($r['unidade'] ? $r['unidade'] : '-') ?></td>
                                <td class="centro"><?= bd_bool($r['ativo']) ? 'Ativo' : 'Inativo' ?></td>
                                <td class="num col-custo"><?= moeda_br($r['valor_compra']) ?></td>
                                <td class="num col-venda"><?= moeda_br($r['valor_venda']) ?></td>
                                <td class="centro col-lucro"><?= $r['perc_lucro'] !== null && $r['perc_lucro'] !== '' ? numero_br($r['perc_lucro'], 2) : '-' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endforeach; ?>
        <?php endforeach; ?>

        <div class="total">
            Total de produtos: <?= (int) $total_geral ?>
        </div>
    <?php endif; ?>

            </td></tr>
        </tbody>
    </table>
</body>
</html>
