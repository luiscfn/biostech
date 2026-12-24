<?php
$filtros = isset($filtros) ? $filtros : array();
$busca = isset($filtros['busca']) ? $filtros['busca'] : (isset($busca) ? $busca : '');
$situacao = isset($filtros['situacao']) ? $filtros['situacao'] : '';
$especial = isset($filtros['especial']) ? $filtros['especial'] : '';
$cidade_f = isset($filtros['cidade']) ? $filtros['cidade'] : '';
$classificacao = isset($filtros['classificacao']) ? $filtros['classificacao'] : '';

$filtro_txt = array();
if ($busca !== '') $filtro_txt[] = 'Busca: ' . $busca;
if ($situacao === 'ativos') $filtro_txt[] = 'Situação: Ativos';
elseif ($situacao === 'inativos') $filtro_txt[] = 'Situação: Inativos';
if ($especial === 'sim') $filtro_txt[] = 'Tipo: Somente clientes especiais';
if ($cidade_f !== '') $filtro_txt[] = 'Cidade: ' . $cidade_f;
if ($classificacao === 'fisica') $filtro_txt[] = 'Classificação: Pessoa Física';
elseif ($classificacao === 'juridica') $filtro_txt[] = 'Classificação: Pessoa Jurídica';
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
        th, td { border: 1px solid #ccc; padding: 4px 5px; vertical-align: middle; font-size: 9px; }
        th { background: #e8e8e8; text-align: left; font-weight: bold; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        .num { text-align: right; white-space: nowrap; }
        .centro { text-align: center; }
        .esq { text-align: left; }
        .total { margin-top: 10px; font-weight: bold; font-size: 11px; }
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
            th, td { font-size: 8px; padding: 2px 3px; }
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
        &nbsp;|&nbsp; Emissão: <?= html_escape($emissao) ?>
    </div>

    <div class="acoes">
        <button type="button" onclick="window.print()">Imprimir</button>
        <button type="button" onclick="window.close()">Fechar</button>
    </div>

    <?php if (empty($registros)): ?>
        <p>Nenhum cliente encontrado.</p>
    <?php else: ?>
        <table>
            <colgroup>
                <col style="width:18%;">
                <col style="width:4%;">
                <col style="width:5%;">
                <col style="width:5%;">
                <col style="width:14%;">
                <col style="width:16%;">
                <col style="width:10%;">
                <col style="width:10%;">
                <col style="width:6%;">
                <col style="width:6%;">
                <col style="width:6%;">
            </colgroup>
            <thead>
                <tr>
                    <th>Cliente</th>
                    <th class="centro">Código</th>
                    <th class="centro">Status</th>
                    <th class="centro">Especial</th>
                    <th>E-mail</th>
                    <th>Endereço</th>
                    <th>Bairro</th>
                    <th>Cidade</th>
                    <th class="esq">Fone</th>
                    <th class="esq">Celular</th>
                    <th>Contato</th>
                </tr>
            </thead>
            <tbody>
                <?php $total_geral = 0; ?>
                <?php foreach ($registros as $r): ?>
                    <?php
                        $total_geral++;
                        $end = trim((string)$r['endereco']);
                        if (!empty($r['numero'])) $end .= ($end !== '' ? ', ' : '') . $r['numero'];
                        if (!empty($r['complemento'])) $end .= ($end !== '' ? ' - ' : '') . $r['complemento'];
                        $cidade = trim((string)$r['cidade']);
                        if (!empty($r['uf'])) $cidade .= ($cidade !== '' ? '/' : '') . $r['uf'];
                    ?>
                    <tr>
                        <td><?= html_escape($r['nome']) ?></td>
                        <td class="centro"><?= (int) $r['id'] ?></td>
                        <td class="centro"><?= bd_bool($r['ativo']) ? 'Ativo' : 'Inativo' ?></td>
                        <td class="centro"><?= bd_bool($r['especial']) ? 'Sim' : 'Não' ?></td>
                        <td><?= html_escape($r['email'] ? $r['email'] : '') ?></td>
                        <td><?= html_escape($end !== '' ? $end : '') ?></td>
                        <td><?= html_escape($r['bairro'] ? $r['bairro'] : '') ?></td>
                        <td><?= html_escape($cidade !== '' ? $cidade : '') ?></td>
                        <td class="esq"><?= html_escape($r['telefone'] ? $r['telefone'] : '') ?></td>
                        <td class="esq"><?= html_escape($r['celular'] ? $r['celular'] : '') ?></td>
                        <td><?= html_escape($r['contato'] ? $r['contato'] : '') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="total">Total de clientes: <?= (int) $total_geral ?></div>
    <?php endif; ?>

            </td></tr>
        </tbody>
    </table>
</body>
</html>
