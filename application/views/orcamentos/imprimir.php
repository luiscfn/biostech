<?php
/**
 * Relatorio de Orcamento - tres modelos:
 *  - classico: layout do anexo 1 (tabela de produtos na ordem de cadastro,
 *    saudacao, observacoes, totais com "Administrativo")
 *  - servicos: layout do anexo 2 (sem tabela de produtos; servicos no corpo;
 *    totais com "Custo Indireto"; valor/extenso em linha unica)
 *  - precos:   layout do anexo 3 ("relacao de precos"; servicos antes da tabela;
 *    totais com "Custo Indireto" e "Servicos/Adm."; itens em ordem alfabetica
 *    ou de cadastro conforme $ordem)
 */
$modelo = isset($modelo) && in_array($modelo, array('classico', 'servicos', 'precos'), TRUE)
    ? $modelo : 'classico';
$ordem  = isset($ordem) && $ordem === 'alfabetica' ? 'alfabetica' : 'cadastro';

$descricao_item = function ($item) {
    if ( ! empty($item['descricao_produto']))
    {
        return trim((string) $item['descricao_produto']);
    }
    if ( ! empty($item['produto_descricao']))
    {
        return trim((string) $item['produto_descricao']);
    }
    return trim((string) $item['descricao']);
};

// Quantidade com mascara de milhar (ex.: 1.006); preserva decimais quando existirem.
$qtd_br = function ($valor) {
    if ($valor === NULL || $valor === '')
    {
        return '';
    }
    $numero = (float) $valor;
    if (abs($numero - round($numero)) < 0.00001)
    {
        return number_format($numero, 0, ',', '.');
    }
    return rtrim(rtrim(number_format($numero, 2, ',', '.'), '0'), ',');
};

$subtotal = 0.0;
foreach ($itens as $item)
{
    $subtotal += (float) $item['valor_total'];
}

$mao_obra         = (float) $registro['valor_mao_obra'];
$administrativo   = (float) ($registro['material_fixacao'] !== NULL && $registro['material_fixacao'] !== ''
                        ? $registro['material_fixacao'] : $registro['valor_servico']);
$custo_indireto   = (float) $registro['valor_custos_indiretos'];
$acrescimo_custo  = (float) $registro['acrescimo_custo'];
$imposto          = (float) $registro['valor_imposto'];
$valor_total      = (float) $registro['valor_total'];
$extenso          = valor_por_extenso($valor_total);

$atencao = trim((string) $registro['atencao']);

$linhas_servico = array();
foreach ($servicos as $servico)
{
    $desc = trim((string) $servico['descricao']);
    if ($desc !== '')
    {
        $linhas_servico[] = $desc;
    }
}

if (empty($linhas_servico) && trim((string) $registro['observacao']) !== '')
{
    foreach (preg_split('/\r\n|\r|\n/', trim((string) $registro['observacao'])) as $linha)
    {
        if (trim($linha) !== '')
        {
            $linhas_servico[] = trim($linha);
        }
    }
}

$texto_servicos = implode("\n", $linhas_servico);

$numero_os = ! empty($registro['chamado_numero'])
    ? $registro['chamado_numero']
    : (! empty($registro['chamado_numero_legado']) ? $registro['chamado_numero_legado'] : '');

$condicao_nome = isset($condicao_pagamento_nome) ? trim((string) $condicao_pagamento_nome) : '';

$cliente_nome  = trim((string) $registro['cliente_nome']);
$cliente_end   = trim((string) $registro['cliente_endereco']);
$cliente_num   = trim((string) $registro['cliente_numero']);
$cliente_compl = trim((string) $registro['cliente_complemento']);
$cliente_bairro= trim((string) $registro['cliente_bairro']);
$cliente_cidade= trim((string) $registro['cliente_cidade']);
$cliente_cep   = trim((string) $registro['cliente_cep']);
$cliente_tel   = trim((string) $registro['cliente_telefone']);
$cliente_cel   = trim((string) $registro['cliente_celular']);
$cliente_fax   = trim((string) $registro['cliente_fax']);

$mostra_tabela = ($modelo !== 'servicos');
$mostra_saudacao = ($modelo !== 'precos');
$saudacao_nome = ($modelo === 'servicos' && $atencao !== '') ? $atencao : '';
$mostra_at = ($modelo === 'precos' && $atencao !== '');
$mostra_observacao = ($modelo === 'classico');
$totais_com_indireto = ($modelo !== 'classico');
$rotulo_adm = ($modelo === 'precos') ? 'Serviços/Adm.' : 'Administrativo';
$valor_linha_unica = ($modelo === 'servicos');
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <title>Orçamento <?= (int) $registro['numero'] ?></title>
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body {
            background: #e5e7eb;
            color: #000;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9.5pt;
            line-height: 1.35;
        }

        .acoes {
            position: sticky;
            top: 0;
            z-index: 20;
            display: flex;
            justify-content: center;
            gap: 10px;
            padding: 10px 16px;
            background: #fff;
            border-bottom: 1px solid #cbd5e1;
            box-shadow: 0 2px 5px rgba(15, 23, 42, .08);
        }
        .acoes button {
            padding: 8px 18px;
            cursor: pointer;
            background: #0b3d6b;
            color: #fff;
            border: 1px solid #0b3d6b;
            border-radius: 8px;
            font-weight: 600;
            font-size: 13px;
        }
        .acoes button:hover { background: #14558f; }
        .acoes button.secundario { background: #fff; color: #0b3d6b; }
        .acoes button.secundario:hover { background: #eef4fa; }

        .folha {
            width: 210mm;
            min-height: 297mm;
            margin: 14px auto 30px;
            padding: 8mm 9mm 10mm;
            background: #fff;
            box-shadow: 0 4px 18px rgba(15, 23, 42, .18);
        }

        .tracejada {
            border: 0;
            border-top: 1.4px dashed #1a1a1a;
            margin: 5px 0;
        }

        /* ============ Cabeçalho ============ */
        .cab { margin-bottom: 2px; }
        .cab-l1 {
            display: grid;
            grid-template-columns: 36mm 1fr 36mm;
            align-items: center;
            column-gap: 4mm;
        }
        .cab-b .cab-l1 { grid-template-columns: 34mm minmax(0, 1fr) auto; column-gap: 3mm; }
        .cab-b .logo { width: 34mm; }
        .cab-b .logo svg { width: 34mm; }
        .cab-b .empresa {
            font-size: 11.6pt;
            letter-spacing: 0;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .cab-b .doc-titulo { font-size: 17.5pt; letter-spacing: 1px; }
        .logo { width: 36mm; line-height: 0; }
        .logo svg { width: 36mm; height: auto; display: block; }
        .empresa {
            text-align: center;
            font-size: 15.5pt;
            font-weight: 700;
            white-space: nowrap;
            letter-spacing: .2px;
            min-width: 0;
        }
        .doc-titulo {
            font-size: 19.5pt;
            font-weight: 700;
            letter-spacing: 1.5px;
            white-space: nowrap;
        }
        .cab-a .cab-l2 {
            display: flex;
            align-items: baseline;
            margin-top: 1mm;
        }
        .cab-a .doc-titulo { margin-left: 13mm; }
        .meta {
            margin-left: auto;
            display: flex;
            align-items: baseline;
            gap: 11mm;
            font-size: 10.5pt;
            white-space: nowrap;
        }
        .meta b { font-weight: 700; }
        .cab-b .cab-l2 {
            display: flex;
            justify-content: center;
            gap: 13mm;
            margin-top: 1.5mm;
            font-size: 10.5pt;
            white-space: nowrap;
        }
        .cab-b .doc-titulo { text-align: right; }

        /* ============ Bloco do cliente ============ */
        /* Grade unica do cliente: as tres colunas mantem Cidade/Telefone
           alinhados com Numero e Compl./Celular/At. na coluna da direita. */
        .cliente {
            display: grid;
            grid-template-columns: minmax(0, 2.5fr) minmax(0, 1.15fr) minmax(0, 1.35fr);
            column-gap: 6mm;
            align-items: baseline;
            margin-top: 2px;
            font-size: 9.6pt;
            line-height: 1.65;
        }
        .campo-cli,
        .at {
            min-width: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .cli-cliente { grid-column: 1 / 3; grid-row: 1; }
        .cli-at      { grid-column: 3; grid-row: 1; }
        .cli-end     { grid-column: 1; grid-row: 2; }
        .cli-numero  { grid-column: 2; grid-row: 2; }
        .cli-compl   { grid-column: 3; grid-row: 2; }
        .cli-bairro  { grid-column: 1; grid-row: 3; }
        .cli-cidade  { grid-column: 2; grid-row: 3; }
        .cli-cep     { grid-column: 1; grid-row: 4; }
        .cli-tel     { grid-column: 2; grid-row: 4; }
        .cli-cel     { grid-column: 3; grid-row: 4; }
        .campo-cli .rot,
        .at .rot { font-weight: 700; margin-right: 5px; }
        .at { font-size: 10pt; }

        /* ============ Saudação / texto ============ */
        .saudacao {
            font-size: 11pt;
            font-weight: 700;
            margin: 5px 0 3px;
        }
        .apresentacao {
            font-size: 9pt;
            line-height: 1.4;
            text-align: justify;
            margin: 0 0 3px;
        }
        .servicos-corpo {
            margin: 5px 0 7px;
            font-size: 9.8pt;
            font-weight: 700;
            line-height: 1.5;
            text-transform: uppercase;
            white-space: pre-line;
        }

        /* ============ Tabela de produtos ============ */
        table.produtos {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-top: 3px;
        }
        table.produtos col.c-desc { width: auto; }
        table.produtos col.c-un   { width: 18mm; }
        table.produtos col.c-qt   { width: 17mm; }
        table.produtos col.c-vu   { width: 25mm; }
        table.produtos col.c-vt   { width: 27mm; }
        table.produtos th {
            font-size: 10pt;
            font-weight: 700;
            text-align: left;
            padding: 2px 5px 3px;
            border-bottom: 1.4px dashed #1a1a1a;
        }
        table.produtos th.un { text-align: left; }
        table.produtos th.qt { text-align: right; }
        table.produtos th.vu,
        table.produtos th.vt { text-align: right; }
        table.produtos td {
            padding: 2.5px 5px;
            font-size: 9.2pt;
            line-height: 1.25;
            vertical-align: top;
            overflow-wrap: break-word;
        }
        table.produtos td.desc { padding-left: 4px; }
        table.produtos td.un { text-align: left; white-space: nowrap; }
        table.produtos td.qt { text-align: right; white-space: nowrap; }
        table.produtos td.vu,
        table.produtos td.vt { text-align: right; white-space: nowrap; }
        table.produtos tbody tr { page-break-inside: avoid; break-inside: avoid; }
        table.produtos thead { display: table-header-group; }

        .linha-tabela-fim {
            border: 0;
            border-top: 1.4px dashed #1a1a1a;
            margin: 2px 0 0;
        }

        /* ============ Fechamento: valor + totais ============ */
        .fechamento {
            display: grid;
            grid-template-columns: 1.3fr 1fr;
            column-gap: 8mm;
            margin-top: 4px;
        }
        .valor-bloco { padding-top: 3px; }
        .valor-linha {
            font-size: 11pt;
            margin-bottom: 5px;
            white-space: nowrap;
        }
        .valor-linha .vb-val { font-weight: 700; margin-left: 14px; }
        .extenso {
            font-size: 8.2pt;
            line-height: 1.5;
        }
        .extenso .xxxx { letter-spacing: 3px; margin-left: 6px; }

        .valor-linha-unica {
            display: flex;
            align-items: baseline;
            flex-wrap: wrap;
            gap: 6px 14px;
            margin: 8px 0 4px;
            font-size: 11pt;
        }
        .valor-linha-unica .vb-val { font-weight: 700; }
        .valor-linha-unica .extenso { font-size: 8pt; }

        .totais { font-size: 9.6pt; }
        .linha-total {
            display: flex;
            align-items: baseline;
            margin-bottom: 4px;
        }
        .lt-nome { white-space: nowrap; }
        .lt-pontos {
            flex: 1 1 auto;
            border-bottom: 2px dotted #6f6f6f;
            margin: 0 5px;
            transform: translateY(-2px);
            min-width: 8mm;
        }
        .lt-unid { white-space: nowrap; margin-right: 8px; }
        .lt-val {
            width: 27mm;
            text-align: right;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }
        .linha-total.destaque { font-weight: 700; font-size: 11pt; margin-top: 2px; }
        .linha-total.destaque .lt-val { font-size: 11.5pt; }
        /* A linha de Custo Indireto mantem os mesmos pontos e unidade
           "( R$)" alinhados das demais linhas, mesmo com valor em branco. */

        /* ============ Condições comerciais ============ */
        .condicoes {
            display: grid;
            grid-template-columns: 42mm 1fr;
            border: 1.6px solid #000;
            margin-top: 7px;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .cond-titulo {
            display: flex;
            align-items: center;
            padding: 8px 10px;
            font-size: 12.5pt;
            font-weight: 700;
            line-height: 1.25;
            border-right: 1.6px solid #000;
        }
        .cond-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1.18fr);
        }
        .cond-cel {
            display: flex;
            align-items: baseline;
            flex-wrap: nowrap;
            white-space: nowrap;
            gap: 6px;
            padding: 5px 8px;
            font-size: 9.3pt;
            border-bottom: 1.2px solid #000;
        }
        .cond-cel > span { white-space: nowrap; }
        .cond-cel:nth-child(odd) { border-right: 1.2px solid #000; }
        .cond-cel b { font-weight: 700; min-width: 9mm; text-align: center; }
        .cond-cel.cond-pag {
            grid-column: 1 / -1;
            border-bottom: 0;
        }
        .cond-cel.cond-pag b { min-width: 0; text-align: left; }

        /* ============ Observações (layout classico) ============ */
        .observacao {
            display: grid;
            grid-template-columns: 28mm 1fr;
            column-gap: 4mm;
            margin-top: 5px;
            font-size: 9.6pt;
            line-height: 1.4;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .obs-rot { font-weight: 700; }
        .obs-texto {
            white-space: pre-line;
            text-transform: uppercase;
            font-weight: 700;
            font-size: 9.6pt;
        }

        /* ============ Assinaturas ============ */
        .assinaturas {
            display: grid;
            grid-template-columns: .95fr 1.55fr;
            column-gap: 14mm;
            margin-top: 6mm;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .ass-rot {
            font-size: 10pt;
            margin-bottom: 10mm;
            white-space: nowrap;
        }
        .ass-linha { border-top: 1.4px solid #000; }
        .ass-nome {
            margin-top: 3px;
            text-align: center;
            font-size: 10.5pt;
            font-weight: 700;
        }

        /* ============ Rodapé ============ */
        .rodape {
            margin-top: 3mm;
            padding-top: 3px;
            border-top: 1.4px dashed #1a1a1a;
            font-size: 8.2pt;
            white-space: nowrap;
        }

        @page { size: A4 portrait; margin: 6mm 8mm; }

        @media print {
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            html, body { background: #fff !important; }
            .acoes { display: none !important; }
            .folha {
                width: auto;
                min-height: 0;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
            .condicoes, .observacao, .assinaturas, .fechamento {
                page-break-inside: avoid;
                break-inside: avoid;
            }
        }
    </style>
</head>
<body>

<div class="acoes">
    <button type="button" id="btn-imprimir-orc">Imprimir</button>
    <button type="button" class="secundario" onclick="window.close()">Fechar</button>
</div>

<div class="folha">

    <?php
    $logo_svg = '<div class="logo"><svg viewBox="0 0 240 82" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="BIOSTECH">'
        . '<defs><radialGradient id="logoLaranja" cx="38%" cy="30%" r="78%">'
        . '<stop offset="0%" stop-color="#ffc266"/><stop offset="55%" stop-color="#f58220"/><stop offset="100%" stop-color="#cf5f08"/>'
        . '</radialGradient></defs>'
        . '<circle cx="40" cy="41" r="35" fill="url(#logoLaranja)"/>'
        . '<ellipse cx="30" cy="26" rx="15" ry="9" fill="#ffffff" opacity=".35"/>'
        . '<text x="40" y="58" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-size="46" font-weight="700" font-style="italic" fill="#ffffff">b</text>'
        . '<text x="84" y="45" font-family="Arial, Helvetica, sans-serif" font-size="31" font-weight="700">'
        . '<tspan fill="#2c2c2c">bio</tspan><tspan fill="#f58220">tech</tspan></text>'
        . '<text x="86" y="61" font-family="Arial, Helvetica, sans-serif" font-size="7.6" font-weight="700" letter-spacing=".8" fill="#777">INFORM&Aacute;TICA E SEGURAN&Ccedil;A ELETR&Ocirc;NICA</text>'
        . '</svg></div>';
    ?>

    <?php if ($modelo === 'classico'): ?>
        <!-- ============ CABEÇALHO MODELO CLÁSSICO (ANEXO 1) ============ -->
        <header class="cab cab-a">
            <div class="cab-l1">
                <?= $logo_svg ?>
                <div class="empresa">BIOSTECH - Informática e Segurança Eletrônica</div>
                <div></div>
            </div>
            <div class="cab-l2">
                <div class="doc-titulo">ORÇAMENTO</div>
                <div class="meta">
                    <span><b>Número :</b> <?= (int) $registro['numero'] ?></span>
                    <span><b>Data :</b> <?= data_br($registro['data']) ?></span>
                </div>
            </div>
        </header>
    <?php else: ?>
        <!-- ============ CABEÇALHO MODELOS SERVIÇOS/PREÇOS (ANEXOS 2 E 3) ============ -->
        <header class="cab cab-b">
            <div class="cab-l1">
                <?= $logo_svg ?>
                <div class="empresa">BIOSTECH - Informática e Segurança Eletrônica</div>
                <div class="doc-titulo">ORÇAMENTO</div>
            </div>
            <div class="cab-l2">
                <span><b>Número :</b> <?= (int) $registro['numero'] ?></span>
                <span><b>Data :</b> <?= data_br($registro['data']) ?></span>
                <span><b>Nº da OS :</b> <?= html_escape($numero_os) ?></span>
            </div>
        </header>
    <?php endif; ?>

    <hr class="tracejada">

    <!-- ============ CLIENTE ============ -->
    <section class="cliente">
        <div class="campo-cli cli-cliente"><span class="rot">Cliente :</span> <?= html_escape($cliente_nome) ?></div>
        <?php if ($mostra_at): ?>
            <div class="at cli-at"><span class="rot">At.:</span> <?= html_escape($atencao) ?></div>
        <?php endif; ?>

        <div class="campo-cli cli-end"><span class="rot">End. :</span> <?= html_escape($cliente_end) ?></div>
        <div class="campo-cli cli-numero"><span class="rot">Número :</span> <?= html_escape($cliente_num) ?></div>
        <div class="campo-cli cli-compl"><span class="rot">Compl. :</span> <?= html_escape($cliente_compl) ?></div>

        <div class="campo-cli cli-bairro"><span class="rot">Bairro :</span> <?= html_escape($cliente_bairro) ?></div>
        <div class="campo-cli cli-cidade"><span class="rot">Cidade :</span> <?= html_escape($cliente_cidade) ?></div>

        <div class="campo-cli cli-cep"><span class="rot">CEP :</span> <?= html_escape($cliente_cep) ?></div>
        <div class="campo-cli cli-tel"><span class="rot">Telefone :</span> <?= html_escape($cliente_tel) ?></div>
        <div class="campo-cli cli-cel"><span class="rot">Celular :</span> <?= html_escape($cliente_cel) ?></div>
    </section>

    <hr class="tracejada">

    <?php if ($mostra_saudacao): ?>
        <div class="saudacao">
            Prezado(a) Senhor(a),<?= $saudacao_nome !== '' ? ' ' . html_escape($saudacao_nome) . ',' : '' ?>
        </div>
        <p class="apresentacao">
            Conforme solicitado encaminhamos orçamento para análise e posterior aprovação.
            Estamos a seu dispor para quaisquer esclarecimentos ou entendimentos acerca deste
            orçamento , e agradecemos a preferência pela escolha de nossa Empresa para servi-los.
        </p>
    <?php endif; ?>

    <?php if ($modelo === 'servicos'): ?>
        <!-- Layout anexo 2: serviços no corpo, sem tabela de produtos -->
        <div class="servicos-corpo"><?= html_escape($texto_servicos) ?></div>
        <hr class="tracejada" style="border-top-style:solid; border-top-width:1.6px; margin-top:14px;">
    <?php elseif ($modelo === 'precos'): ?>
        <!-- Layout anexo 3: serviços antes da relação de preços -->
        <div class="servicos-corpo"><?= html_escape($texto_servicos) ?></div>
    <?php endif; ?>

    <?php if ($mostra_tabela): ?>
        <!-- ============ RELAÇÃO DE PRODUTOS ============ -->
        <table class="produtos">
            <colgroup>
                <col class="c-desc">
                <col class="c-un">
                <col class="c-qt">
                <col class="c-vu">
                <col class="c-vt">
            </colgroup>
            <thead>
                <tr>
                    <th>Descrição</th>
                    <th class="un">Unidade</th>
                    <th class="qt">Qtde</th>
                    <th class="vu">Vr. Unitário</th>
                    <th class="vt">Vr. Total</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($itens)): ?>
                    <tr>
                        <td class="desc" colspan="5"></td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($itens as $item): ?>
                        <tr>
                            <td class="desc"><?= html_escape($descricao_item($item)) ?></td>
                            <td class="un"><?= html_escape(trim((string) $item['produto_unidade'])) ?></td>
                            <td class="qt"><?= html_escape($qtd_br($item['quantidade'])) ?></td>
                            <td class="vu"><?= moeda_br($item['valor_unitario']) ?></td>
                            <td class="vt"><?= moeda_br($item['valor_total']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <hr class="linha-tabela-fim">
    <?php endif; ?>

    <?php
    // Linhas de totais conforme o modelo.
    $linhas_totais = array();
    $linhas_totais[] = array('rotulo' => 'Sub-Total', 'valor' => moeda_br($subtotal), 'unidade' => true, 'destaque' => false, 'vazio' => false);

    if ($totais_com_indireto)
    {
        // Nulo/vazio exibe zero, mantendo o alinhamento da linha.
        $linhas_totais[] = array(
            'rotulo' => 'Custo Indireto',
            'valor' => moeda_br($custo_indireto),
            'unidade' => true,
            'destaque' => false,
            'vazio' => false,
        );
    }

    $linhas_totais[] = array('rotulo' => 'Mão de Obra', 'valor' => moeda_br($mao_obra), 'unidade' => true, 'destaque' => false, 'vazio' => false);
    $linhas_totais[] = array('rotulo' => $rotulo_adm, 'valor' => moeda_br($administrativo), 'unidade' => true, 'destaque' => false, 'vazio' => false);
    $linhas_totais[] = array('rotulo' => 'Acrésc. Custo', 'valor' => moeda_br($acrescimo_custo), 'unidade' => true, 'destaque' => false, 'vazio' => false);
    $linhas_totais[] = array('rotulo' => 'Imposto', 'valor' => moeda_br($imposto), 'unidade' => true, 'destaque' => false, 'vazio' => false);
    $linhas_totais[] = array('rotulo' => 'Valor Total', 'valor' => moeda_br($valor_total), 'unidade' => true, 'destaque' => true, 'vazio' => false);
    ?>

    <?php if ($valor_linha_unica): ?>
        <!-- Layout anexo 2: totais à direita e linha de valor/extenso abaixo -->
        <div class="fechamento" style="grid-template-columns: 1fr;">
            <div class="totais" style="max-width: 92mm; margin-left: auto;">
                <?php foreach ($linhas_totais as $linha): ?>
                    <div class="linha-total<?= $linha['destaque'] ? ' destaque' : '' ?><?= $linha['vazio'] ? ' sem-valor' : '' ?>">
                        <span class="lt-nome"><?= html_escape($linha['rotulo']) ?></span>
                        <span class="lt-pontos"></span>
                        <span class="lt-unid"><?= $linha['unidade'] ? '( R$)' : '' ?></span>
                        <span class="lt-val"><?= $linha['valor'] ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="valor-linha-unica">
            <span>Orçamento no valor de R$</span>
            <span class="vb-val"><?= moeda_br($valor_total) ?></span>
            <span class="extenso">(<?= html_escape($extenso) ?>)<span class="xxxx">xxxxx</span></span>
        </div>
    <?php else: ?>
        <!-- Layouts anexos 1 e 3: valor/extenso à esquerda, totais à direita -->
        <div class="fechamento">
            <div class="valor-bloco">
                <div class="valor-linha">
                    Orçamento no valor de R$
                    <span class="vb-val"><?= moeda_br($valor_total) ?></span>
                </div>
                <div class="extenso">(<?= html_escape($extenso) ?>)<span class="xxxx">xxxxx</span></div>
            </div>
            <div class="totais">
                <?php foreach ($linhas_totais as $linha): ?>
                    <div class="linha-total<?= $linha['destaque'] ? ' destaque' : '' ?><?= $linha['vazio'] ? ' sem-valor' : '' ?>">
                        <span class="lt-nome"><?= html_escape($linha['rotulo']) ?></span>
                        <span class="lt-pontos"></span>
                        <span class="lt-unid"><?= $linha['unidade'] ? '( R$)' : '' ?></span>
                        <span class="lt-val"><?= $linha['valor'] ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($modelo !== 'servicos'): ?>
        <hr class="tracejada" style="margin-top: 7px;">
    <?php endif; ?>

    <!-- ============ CONDIÇÕES COMERCIAIS ============ -->
    <section class="condicoes">
        <div class="cond-titulo">Condições Comerciais :</div>
        <div class="cond-grid">
            <div class="cond-cel">
                <span>Garantia dos serviços :</span>
                <b><?= ! empty($registro['garantia']) ? (int) $registro['garantia'] : '' ?></b>
                <span>dias</span>
            </div>
            <div class="cond-cel">
                <span>Garantia das peças :</span>
                <b></b>
                <span>dias</span>
            </div>
            <div class="cond-cel">
                <span>Validade do Orçamento :</span>
                <b><?= ! empty($registro['validade']) ? (int) $registro['validade'] : '' ?></b>
                <span>dias</span>
            </div>
            <div class="cond-cel">
                <span>Prazo de Entrega :</span>
                <b><?= ! empty($registro['entrega']) ? (int) $registro['entrega'] : '' ?></b>
                <span>dia(s) útil(eis)</span>
            </div>
            <div class="cond-cel cond-pag">
                <span>Forma de Pagamento :</span>
                <b><?= html_escape($condicao_nome) ?></b>
            </div>
        </div>
    </section>

    <?php if ($mostra_observacao): ?>
        <!-- ============ OBSERVAÇÃO (ANEXO 1) ============ -->
        <section class="observacao">
            <div class="obs-rot">Observação :</div>
            <div class="obs-texto"><?= html_escape($texto_servicos) ?></div>
        </section>
    <?php endif; ?>

    <!-- ============ ASSINATURAS ============ -->
    <section class="assinaturas">
        <div class="ass">
            <div class="ass-rot">BIOSTECH Informática e Segurança Eletrônica</div>
            <div class="ass-linha"></div>
        </div>
        <div class="ass">
            <div class="ass-rot">De acordo, autorizo os serviços deste orçamento,</div>
            <div class="ass-linha"></div>
            <div class="ass-nome"><?= html_escape($cliente_nome) ?></div>
        </div>
    </section>

    <!-- ============ RODAPÉ ============ -->
    <footer class="rodape">
        Av. Visconde do Rio Branco, 3659 - Joaquim Távora - Fortaleza - Ceará - CEP 60055-172 - Fone (0xx85) 3257-4585
    </footer>

</div>

<script>
(function () {
    var btn = document.getElementById('btn-imprimir-orc');
    if (btn) {
        btn.addEventListener('click', function () { window.print(); });
    }
})();
</script>

</body>
</html>
