<?php
$grupos = array();
foreach ($registros as $r) {
    $gcod = (string) ($r['grupo'] !== null ? $r['grupo'] : '');
    $gnome = !empty($r['grupo_nome']) ? $r['grupo_nome'] : ($gcod !== '' ? $gcod : 'Sem grupo');
    $scod = (string) ($r['subgrupo'] !== null ? $r['subgrupo'] : '');
    $snome = !empty($r['subgrupo_nome']) ? $r['subgrupo_nome'] : ($scod !== '' ? $scod : 'Sem subgrupo');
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
if ($estante !== '') $filtro_txt[] = 'Estante: ' . ($estante_nome !== '' ? $estante_nome : $estante);
if ($prateleira !== '') $filtro_txt[] = 'Prateleira: ' . ($prateleira_nome !== '' ? $prateleira_nome : $prateleira);
if ($situacao !== '') $filtro_txt[] = 'Situação: ' . ($situacao_nome !== '' ? $situacao_nome : $situacao);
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
        th, td { border: 1px solid #ccc; padding: 4px 5px; vertical-align: middle; font-size: 9.5px; }
        th { background: #e8e8e8; text-align: left; font-weight: bold; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        .num { text-align: right; white-space: nowrap; }
        .centro { text-align: center; }
        .grupo-subgrupo { background: #f4f4f4; font-weight: bold; text-align: left; }
        .total { margin-top: 10px; font-weight: bold; font-size: 11px; }
        .th-valores { text-align: center; background: #dcdcdc; }
        .th-sub { background: #ededed; }
        .destaque-estoque-atual { background: #f2f2f2 !important; color: #222; font-weight: 700; }
        th.destaque-estoque-atual { background: #e3e3e3 !important; color: #222; }
        /* Moldura de impressao: o cabecalho no thead se repete em cada pagina do PDF */
        table.moldura-print { width: 100%; border-collapse: collapse; }
        table.moldura-print > thead > tr > td,
        table.moldura-print > tbody > tr > td { padding: 0; border: 0; vertical-align: top; }
        @page {
            size: A4 landscape;
            margin: 16mm 8mm 14mm 8mm;
            @bottom-left { content: "Emissão: <?= $emissao ?>"; font-size: 9px; color: #444; }
            @bottom-right { content: "Página " counter(page) " de " counter(pages); font-size: 9px; color: #444; }
        }
        @media print {
            .acoes { display: none; }
            .meta { font-size: 9px; }
            body { margin: 0; }
            table.moldura-print > thead { display: table-header-group; }
            th, td { font-size: 8.5px; padding: 2px 3px; }
            .destaque-estoque-atual {
                background: #f2f2f2 !important;
                color: #222 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            th.destaque-estoque-atual {
                background: #e3e3e3 !important;
                color: #222 !important;
            }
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
                        <col style="width:42%;">
                        <col style="width:5%;">
                        <col style="width:5%;">
                        <col style="width:7%;">
                        <col style="width:6%;">
                        <col style="width:7%;">
                        <col style="width:6%;">
                        <col style="width:8.5%;">
                        <col style="width:8.5%;">
                    </colgroup>
                    <thead>
                        <tr>
                            <th colspan="10" class="grupo-subgrupo">
                                Grupo: <?= html_escape($g['nome']) ?> &nbsp;|&nbsp; Subgrupo: <?= html_escape($sg['nome']) ?>
                            </th>
                        </tr>
                        <tr>
                            <th class="centro" rowspan="2">C&oacute;digo</th>
                            <th rowspan="2">Descri&ccedil;&atilde;o do Produto</th>
                            <th class="centro" rowspan="2">Unidade</th>
                            <th class="centro" rowspan="2">Ativo</th>
                            <th class="th-valores" colspan="3">Valores</th>
                            <th class="centro destaque-estoque-atual" rowspan="2">Estoque<br>Atual</th>
                            <th class="th-valores" colspan="2">Valores</th>
                        </tr>
                        <tr>
                            <th class="num th-sub">Compra</th>
                            <th class="centro th-sub">% lucro</th>
                            <th class="num th-sub">Venda</th>
                            <th class="num th-sub">Estoque Compra</th>
                            <th class="num th-sub">Estoque Venda</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sg['itens'] as $r): ?>
                            <?php
                            $total_geral++;
                            $saldo = (int) $r['saldo'];
                            $estoque_compra = $saldo * (float) $r['valor_compra'];
                            $estoque_venda  = $saldo * (float) $r['valor_venda'];
                            ?>
                            <tr>
                                <td class="centro"><?= (int) $r['id'] ?></td>
                                <td><?= html_escape($r['descricao']) ?></td>
                                <td class="centro"><?= html_escape($r['unidade'] ? $r['unidade'] : '-') ?></td>
                                <td class="centro"><?= bd_bool($r['ativo']) ? 'Ativo' : 'Inativo' ?></td>
                                <td class="num"><?= moeda_br($r['valor_compra']) ?></td>
                                <td class="centro"><?= $r['perc_lucro'] !== null && $r['perc_lucro'] !== '' ? numero_br($r['perc_lucro'], 2) . '%' : '-' ?></td>
                                <td class="num"><?= moeda_br($r['valor_venda']) ?></td>
                                <td class="centro destaque-estoque-atual"><?= numero_br($saldo) ?></td>
                                <td class="num"><?= moeda_br($estoque_compra) ?></td>
                                <td class="num"><?= moeda_br($estoque_venda) ?></td>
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
