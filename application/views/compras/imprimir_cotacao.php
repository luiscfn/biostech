<?php
$melhor_total = 0.0;
$totais = array(1 => 0.0, 2 => 0.0, 3 => 0.0);
$menores_por_fornecedor = array();

foreach ($itens as $i)
{
    $preco = 0.0;

    if ($i['fornecedor_escolhido'] !== NULL)
    {
        foreach (array(1, 2, 3) as $k)
        {
            if ((int) $i['fornecedor_' . $k] === (int) $i['fornecedor_escolhido'])
            {
                $preco = (float) $i['preco_' . $k];
                break;
            }
        }
    }

    $melhor_total += (float) $i['quantidade'] * $preco;

    // Soma, por fornecedor, o menor valor ofertado em cada item.
    $menor_preco_item = NULL;
    $menor_nome_item = NULL;

    foreach (array(1, 2, 3) as $k)
    {
        if ($i['preco_' . $k] !== NULL && $i['preco_' . $k] !== '' && (float) $i['preco_' . $k] > 0)
        {
            $preco_k = (float) $i['preco_' . $k];

            if ($menor_preco_item === NULL || $preco_k < $menor_preco_item)
            {
                $menor_preco_item = $preco_k;
                $menor_nome_item = trim((string) $i['fornecedor_' . $k . '_nome']);
            }
        }
    }

    if ($menor_preco_item !== NULL)
    {
        $nome_fornecedor = $menor_nome_item !== '' ? $menor_nome_item : 'Fornecedor não informado';

        if ( ! isset($menores_por_fornecedor[$nome_fornecedor]))
        {
            $menores_por_fornecedor[$nome_fornecedor] = array('valor' => 0.0, 'itens' => 0);
        }

        $menores_por_fornecedor[$nome_fornecedor]['valor'] += (float) $i['quantidade'] * $menor_preco_item;
        $menores_por_fornecedor[$nome_fornecedor]['itens']++;
    }
}

uasort($menores_por_fornecedor, function ($a, $b) {
    if ($a['valor'] == $b['valor']) { return 0; }
    return ($a['valor'] > $b['valor']) ? -1 : 1;
});

$total_menores_valor = 0.0;
$total_menores_itens = 0;

foreach ($menores_por_fornecedor as $dados_fornecedor)
{
    $total_menores_valor += $dados_fornecedor['valor'];
    $total_menores_itens += $dados_fornecedor['itens'];
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <title>Cotação de preços <?= (int) $registro['codigo'] ?></title>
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
        .centro { text-align: center; }
        .escolhido { background: #e8f6ed; font-weight: bold; }
        .menor-preco { background: #c9f0d9; font-weight: bold; color: #0b5e34; }
        .valor { white-space: nowrap; }
        .vazio { text-align: center; }
        .comparativo thead tr:first-child th.grupo-cotacao { background: #dde5ee; text-align: center; font-weight: bold; border-bottom: 2px solid #999; }
        .comparativo thead tr + tr th { text-align: center; }
        .comparativo thead tr + tr th:first-child { text-align: left; }
        tfoot td { background: #f1f4f8; font-weight: bold; }
        tfoot .menor-total { background: #c9f0d9; color: #0b5e34; }
        .total { font-size: 14px; font-weight: bold; }
        .menores-lista { margin-top: 4px; }
        .menores-lista .linha-cabecalho-menor,
        .menores-lista .linha-menor,
        .menores-lista .linha-total-menor {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 90px 130px;
            gap: 16px;
            align-items: baseline;
            padding: 3px 0;
        }
        .menores-lista .linha-cabecalho-menor {
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            color: #555;
            border-bottom: 1px solid #bbb;
            padding-bottom: 3px;
            margin-bottom: 2px;
        }
        .menores-lista .qtde-menor,
        .menores-lista .valor-menor {
            white-space: nowrap;
            text-align: right;
            font-variant-numeric: tabular-nums;
        }
        .menores-lista .linha-total-menor {
            margin-top: 4px;
            padding-top: 5px;
            border-top: 1px solid #333;
            font-weight: bold;
        }
        .assinaturas { margin-top: 90px; margin-bottom: 20px; display: flex; gap: 60px; page-break-inside: avoid; }
        .assinaturas div { flex: 1; border-top: 1px solid #333; text-align: center; padding-top: 4px; font-size: 11px; }
        .acoes { margin-bottom: 16px; }
        .acoes button { padding: 8px 16px; cursor: pointer; background: #0b3d6b; color: #fff; border: 1px solid #0b3d6b; border-radius: 8px; font-weight: 600; }
        .acoes button:hover { background: #14558f; }
        /* Moldura de impressao: o cabecalho no thead se repete em cada pagina do PDF */
        table.moldura-print { width: 100%; border-collapse: collapse; }
        table.moldura-print > thead > tr > td,
        table.moldura-print > tbody > tr > td { padding: 0; border: 0; vertical-align: top; }
        @media print {
            @page { size: A4 landscape; margin: 6mm; }
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            .acoes { display: none; }
            body { margin: 6mm; font-size: 10px; }
            h1 { font-size: 15px; }
            h2 { font-size: 11px; margin: 10px 0 4px; }
            table { margin-top: 4px; }
            table.moldura-print > thead { display: table-header-group; }
            table.comparativo thead { display: table-header-group; }
            table.comparativo th, table.comparativo td { font-size: 8.5px; padding: 2px 3px; }
            .grade { gap: 4px 12px; margin-top: 4px; font-size: 9px; }
            /* Destaques visiveis tambem no PDF: menor preco por item e menor total no rodape */
            table.comparativo td.menor-preco,
            table.comparativo td.menor-preco.escolhido {
                background: #c9f0d9 !important;
                color: #0b5e34 !important;
                font-weight: bold !important;
                border-color: #0b5e34 !important;
            }
            table.comparativo tfoot td.menor-total {
                background: #c9f0d9 !important;
                color: #0b5e34 !important;
                font-weight: bold !important;
                border-color: #0b5e34 !important;
            }
            .rodape-assinaturas, .menores-lista, .assinaturas { page-break-inside: avoid; }
            .assinaturas { margin-top: 80px; }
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
                    <div class="numero">Cotação de preços <?= (int) $registro['codigo'] ?></div>
                    <div>Data: <?= data_br($registro['data_cotacao']) ?></div>
                    <?php if ( ! empty($registro['num_os'])): ?>
                        <div>OS: <?= html_escape($registro['num_os']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="grade">
                <div class="campo" style="grid-column: span 2;">
                    <div class="rotulo">Solicitante</div>
                    <?= html_escape($registro['solicitante_nome'] ? $registro['solicitante_nome'] : '-') ?>
                </div>
                <div class="campo" style="grid-column: span 2;">
                    <div class="rotulo">Responsável pela cotação</div>
                    <?= html_escape($registro['funcionario_nome'] ? $registro['funcionario_nome'] : '-') ?>
                </div>
                <div class="campo">
                    <div class="rotulo">Solicitação interna</div>
                    <?= $registro['solicitacao_numero'] !== NULL ? (int) $registro['solicitacao_numero'] : '-' ?>
                </div>
                <div class="campo" style="grid-column: span 3;">
                    <div class="rotulo">Observações</div>
                    <?= html_escape($registro['observacao'] ? $registro['observacao'] : '-') ?>
                </div>
            </div>
        </td></tr>
    </thead>
    <tbody>
        <tr><td>

<h2>Comparativo de propostas</h2>
<table class="comparativo">
    <thead>
        <tr>
            <th rowspan="2" style="width:30px">#</th>
            <th rowspan="2" style="width:55px">Código</th>
            <th rowspan="2">Produto</th>
            <th rowspan="2" style="width:38px">Unid.</th>
            <th rowspan="2" style="width:70px;text-align:right">Valor Compra</th>
            <th rowspan="2" style="width:45px;text-align:center">Qtd</th>
            <th colspan="3" class="grupo-cotacao">COTAÇÃO - 01</th>
            <th colspan="3" class="grupo-cotacao">COTAÇÃO - 02</th>
            <th colspan="3" class="grupo-cotacao">COTAÇÃO - 03</th>
        </tr>
        <tr>
            <th>Fornecedor</th>
            <th style="width:65px;text-align:right">Preço</th>
            <th style="width:78px;text-align:right">Total</th>
            <th>Fornecedor</th>
            <th style="width:65px;text-align:right">Preço</th>
            <th style="width:78px;text-align:right">Total</th>
            <th>Fornecedor</th>
            <th style="width:65px;text-align:right">Preço</th>
            <th style="width:78px;text-align:right">Total</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($itens)): ?>
            <tr><td colspan="15">Nenhum item cotado.</td></tr>
        <?php else: ?>
            <?php $n = 0; foreach ($itens as $i): $n++; ?>
                <?php
                $qtd_item = (float) $i['quantidade'];
                $precos_item = array();

                foreach (array(1, 2, 3) as $k) {
                    if ($i['preco_' . $k] !== NULL && $i['preco_' . $k] !== '') {
                        $precos_item[$k] = (float) $i['preco_' . $k];
                    }
                }

                $ofertados = array();
                foreach ($precos_item as $k => $p) {
                    if ($p > 0) {
                        $ofertados[$k] = $p;
                    }
                }

                $menor_preco_item = ! empty($ofertados) ? min($ofertados) : NULL;
                ?>
                <tr>
                    <td><?= $n ?></td>
                    <td><?= html_escape($i['produto_codigo'] ? $i['produto_codigo'] : (string) $i['produto_id']) ?></td>
                    <td>
                        <?= html_escape($i['descricao']) ?>
                        <?php if ( ! empty($i['fornecedor_escolhido_nome'])): ?>
                            <div class="rotulo">escolhido: <?= html_escape($i['fornecedor_escolhido_nome']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?= html_escape($i['unidade']) ?></td>
                    <?php $tem_valor_compra = $i['valor_compra'] !== NULL && $i['valor_compra'] !== ''; ?>
                    <td class="valor <?= $tem_valor_compra ? 'direita' : 'vazio' ?>"><?= $tem_valor_compra ? moeda_br($i['valor_compra']) : '-' ?></td>
                    <td class="centro"><?= numero_br($i['quantidade'], 0) ?></td>

                    <?php foreach (array(1, 2, 3) as $k): ?>
                        <?php
                        $este = (int) $i['fornecedor_escolhido'] === (int) $i['fornecedor_' . $k] && ! empty($i['fornecedor_' . $k]);
                        $preco_item = isset($precos_item[$k]) ? $precos_item[$k] : NULL;
                        $total_item = ($preco_item !== NULL) ? $qtd_item * $preco_item : NULL;
                        $eh_menor = ($menor_preco_item !== NULL && $preco_item !== NULL && $preco_item > 0 && abs($preco_item - $menor_preco_item) < 0.005);
                        $nome_forn = trim((string) $i['fornecedor_' . $k . '_nome']);

                        if ($total_item !== NULL) {
                            $totais[$k] += $total_item;
                        }
                        ?>
                        <td class="<?= $este ? 'escolhido' : '' ?> <?= $nome_forn === '' ? 'vazio' : '' ?>">
                            <?= $nome_forn !== '' ? html_escape($i['fornecedor_' . $k . '_nome']) : '-' ?>
                        </td>
                        <td class="valor <?= $preco_item !== NULL ? 'direita' : 'vazio' ?> <?= $este ? 'escolhido' : '' ?> <?= $eh_menor ? 'menor-preco' : '' ?>">
                            <?= $preco_item !== NULL ? moeda_br($i['preco_' . $k]) : '-' ?>
                        </td>
                        <td class="valor <?= $total_item !== NULL ? 'direita' : 'vazio' ?> <?= $eh_menor ? 'menor-preco' : '' ?>">
                            <?= $total_item !== NULL ? moeda_br($total_item) : '-' ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
    <?php
    $menor_total = NULL;
    foreach ($totais as $k => $v) {
        if ($v > 0 && ($menor_total === NULL || $v < $menor_total)) {
            $menor_total = $v;
        }
    }
    ?>
    <?php if ( ! empty($itens)): ?>
        <tfoot>
            <tr>
                <td colspan="8" class="direita">Total</td>
                <td class="valor <?= $totais[1] > 0 ? 'direita' : 'vazio' ?> <?= ($menor_total !== NULL && $totais[1] > 0 && abs($totais[1] - $menor_total) < 0.005) ? 'menor-total' : '' ?>"><?= $totais[1] > 0 ? moeda_br($totais[1]) : '-' ?></td>
                <td colspan="2"></td>
                <td class="valor <?= $totais[2] > 0 ? 'direita' : 'vazio' ?> <?= ($menor_total !== NULL && $totais[2] > 0 && abs($totais[2] - $menor_total) < 0.005) ? 'menor-total' : '' ?>"><?= $totais[2] > 0 ? moeda_br($totais[2]) : '-' ?></td>
                <td colspan="2"></td>
                <td class="valor <?= $totais[3] > 0 ? 'direita' : 'vazio' ?> <?= ($menor_total !== NULL && $totais[3] > 0 && abs($totais[3] - $menor_total) < 0.005) ? 'menor-total' : '' ?>"><?= $totais[3] > 0 ? moeda_br($totais[3]) : '-' ?></td>
            </tr>
        </tfoot>
    <?php endif; ?>
</table>

<?php if ($melhor_total > 0): ?>
    <h2>Total das propostas escolhidas</h2>
    <table>
        <tbody>
            <tr>
                <td style="width:80%">Soma dos itens com fornecedor escolhido</td>
                <td class="direita total"><?= moeda_br($melhor_total) ?></td>
            </tr>
        </tbody>
    </table>
<?php endif; ?>

<?php if ( ! empty($menores_por_fornecedor)): ?>
    <div class="rodape-assinaturas">
        <h2>Somatório dos menores valores por fornecedor</h2>
        <div class="menores-lista">
            <div class="linha-cabecalho-menor">
                <span>Fornecedor</span>
                <span class="qtde-menor">Qtde. Itens</span>
                <span class="valor-menor">Valor</span>
            </div>
            <?php foreach ($menores_por_fornecedor as $nome_fornecedor => $dados_fornecedor): ?>
                <div class="linha-menor">
                    <span class="fornecedor-menor"><?= html_escape($nome_fornecedor) ?></span>
                    <span class="qtde-menor"><?= (int) $dados_fornecedor['itens'] ?></span>
                    <span class="valor-menor"><?= moeda_br($dados_fornecedor['valor']) ?></span>
                </div>
            <?php endforeach; ?>
            <div class="linha-total-menor">
                <span>VALOR TOTAL</span>
                <span class="qtde-menor"><?= (int) $total_menores_itens ?></span>
                <span class="valor-menor"><?= moeda_br($total_menores_valor) ?></span>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="assinaturas">
    <div>Responsável pela cotação</div>
    <div>Aprovação</div>
</div>

        </td></tr>
    </tbody>
</table>

</body>
</html>
