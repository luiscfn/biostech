<?php
$com_valor = isset($com_valor) ? (bool) $com_valor : TRUE;
$imprimir_auto = ! empty($imprimir_auto);

$total_compra = 0.0;
$total_venda  = 0.0;

foreach ($itens as $item)
{
    $total_compra += (float) $item['total_compra'];
    $total_venda  += (float) $item['total_venda'];
}

$mao_obra         = (float) (isset($registro['mao_obra']) ? $registro['mao_obra'] : 0);
$material_fixacao = (float) (isset($registro['material_fixacao']) ? $registro['material_fixacao'] : 0);
$acrescimo_custo  = (float) (isset($registro['acrescimo_custo']) ? $registro['acrescimo_custo'] : 0);
$nota_fiscal      = (float) (isset($registro['nota_fiscal']) ? $registro['nota_fiscal'] : 0);

$lucro_venda    = $total_venda - $total_compra;
$total_mo_mf_nf = $mao_obra + $material_fixacao + $acrescimo_custo + $nota_fiscal;
$total_geral    = $total_venda + $mao_obra + $material_fixacao + $acrescimo_custo + $nota_fiscal;
$lucro_liquido  = $mao_obra + $lucro_venda;

$esc = function ($valor) {
    return html_escape(trim((string) $valor));
};

$qtd = function ($valor) {
    if ($valor === NULL || $valor === '')
    {
        return '';
    }

    $numero = (float) $valor;

    if (abs($numero) < 0.00001)
    {
        return '';
    }

    if (abs($numero - round($numero)) < 0.00001)
    {
        return number_format($numero, 0, ',', '.');
    }

    return rtrim(rtrim(number_format($numero, 2, ',', '.'), '0'), ',');
};

$campo = function ($chave) use ($registro, $esc) {
    return $esc(isset($registro[$chave]) ? $registro[$chave] : '');
};

$email = isset($registro['email']) ? trim((string) $registro['email']) : '';
if ($email === '' && isset($registro['cliente_email']))
{
    $email = trim((string) $registro['cliente_email']);
}

$contato = isset($registro['contato']) ? trim((string) $registro['contato']) : '';
if ($contato === '' && isset($registro['cliente_contato']))
{
    $contato = trim((string) $registro['cliente_contato']);
}

$servicos_texto = array();

foreach ($servicos as $servico)
{
    $descricao = trim((string) $servico['descricao']);

    if ($descricao !== '')
    {
        $servicos_texto[] = $descricao;
    }
}

$servico_conteudo = implode("\n", $servicos_texto);

if ($servico_conteudo === '' && trim((string) $registro['quer_fazer']) !== '')
{
    $servico_conteudo = trim((string) $registro['quer_fazer']);
}

$material_precisa_texto = trim((string) $registro['material_precisa']);

$blocos = array(
    array(
        'titulo' => 'O que funciona atualmente no Cliente',
        'texto'  => trim((string) $registro['que_funciona']),
    ),
    array(
        'titulo' => 'Qual serviço a ser executado',
        'texto'  => $servico_conteudo,
    ),
    array(
        'titulo' => 'O que o cliente deve providenciar',
        'texto'  => trim((string) $registro['providenciar']),
    ),
    array(
        'titulo' => 'Dificuldades para argumentação do orçamento',
        'texto'  => trim((string) $registro['dificuldades']),
    ),
);

$colunas_itens = $com_valor ? 7 : 3;
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <title>Planilha de Orçamento Dimensionado <?= (int) $registro['numero'] ?></title>
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body {
            background: #e5e7eb;
            color: #000;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10.5px;
            line-height: 1.45;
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
        .acoes button.secundario {
            background: #fff;
            color: #0b3d6b;
        }
        .acoes button.secundario:hover { background: #eef4fa; }

        .folha {
            width: 210mm;
            min-height: 297mm;
            margin: 16px auto 32px;
            padding: 9mm 5mm 10mm;
            background: #fff;
            box-shadow: 0 4px 18px rgba(15, 23, 42, .18);
        }

        .maiusculas { text-transform: uppercase; }

        /* Cabecalho */
        .cabecalho-planilha {
            border: 1.2px solid #000;
        }
        .cab-titulo {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 3px 6px;
            border-bottom: 1px solid #000;
            font-size: 11.5px;
            font-weight: 700;
            line-height: 18px;
        }
        .cab-dados {
            padding: 3px 6px 4px;
            border-bottom: 1px solid #000;
        }
        .cab-linha {
            display: grid;
            grid-template-columns: 14% 17% 17% 21% 31%;
            align-items: baseline;
            line-height: 20px;
            font-size: 10.5px;
        }
        .cab-linha span { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .cab-linha strong { font-weight: 700; }

        .cliente-box {
            min-height: 164px;
            padding: 4px 6px 6px;
        }
        .cli-linha {
            display: grid;
            gap: 0 10px;
            align-items: baseline;
            min-height: 21px;
            line-height: 21px;
            font-size: 10.5px;
        }
        .cli-linha > div { min-width: 0; overflow-wrap: break-word; }
        .cli-1 { grid-template-columns: 62% 38%; }
        .cli-2 { grid-template-columns: 50% 21% 29%; }
        .cli-3 { grid-template-columns: 50% 50%; }
        .cli-4 { grid-template-columns: 24% 23% 25% 28%; }
        .cli-5 { grid-template-columns: 100%; }
        .cli-6 { grid-template-columns: 100%; }

        /* Secoes */
        .secoes {
            margin-top: 12px;
        }
        .secao {
            margin-bottom: 16px;
        }
        .secao-titulo {
            border: 1.2px solid #000;
            padding: 1px 5px;
            font-size: 10.5px;
            font-weight: 700;
            line-height: 15px;
        }
        .secao-titulo-duplo {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
        .secao-conteudo {
            min-height: 10px;
            padding: 3px 6px 0;
            font-size: 10.5px;
            line-height: 16px;
            white-space: pre-line;
        }
        .secao-materiais {
            margin-bottom: 8px;
        }
        .secao-materiais .secao-conteudo {
            min-height: 0;
        }
        .secao-conteudo-materiais {
            padding-top: 3px;
        }
        .material-linha {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            line-height: 16px;
        }
        .material-qtd {
            min-width: 90px;
            text-align: right;
            white-space: nowrap;
        }
        .texto-linhas {
            white-space: pre-line;
        }

        /* Itens */
        .itens-secao {
            margin-top: 14px;
            padding-top: 7px;
            border-top: 1.2px solid #000;
        }
        .itens-info {
            display: grid;
            grid-template-columns: 13% 18% 19% 22% 28%;
            align-items: baseline;
            gap: 3px;
            margin-bottom: 6px;
            font-size: 10px;
            line-height: 14px;
        }
        .itens-info span { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .itens-info strong { font-weight: 700; }

        table.itens {
            width: calc(100% + 8px);
            margin-left: -4px;
            border-collapse: separate;
            border-spacing: 4px 0;
            table-layout: fixed;
        }
        table.itens th {
            border: 1.2px solid #000;
            padding: 1px 3px;
            background: #fff;
            font-size: 10px;
            font-weight: 600;
            line-height: 15px;
            text-align: center;
            vertical-align: middle;
        }
        table.itens tr.espaco td {
            height: 4px;
            padding: 0;
            border: 0;
            font-size: 0;
            line-height: 0;
        }
        table.itens tr.faixa td {
            height: 14px;
            padding: 0;
            border: 1.2px solid #000;
            background: #b7b7b7;
            font-size: 0;
            line-height: 0;
        }
        table.itens tr.faixa-espaco td { height: 7px; }
        table.itens tbody td {
            padding: 5px 4px;
            border: 0;
            vertical-align: top;
            font-size: 10px;
            line-height: 15px;
        }
        table.itens tbody td.desc {
            padding-left: 12px;
            padding-right: 8px;
            overflow-wrap: break-word;
        }
        table.itens tbody td.qtde {
            text-align: center;
            white-space: nowrap;
        }
        table.itens tbody td.unid {
            padding-left: 8px;
            white-space: nowrap;
        }
        table.itens tbody td.num {
            text-align: right;
            white-space: nowrap;
        }
        table.itens tbody td.bold { font-weight: 700; }
        table.itens tr.linha-total td {
            padding: 9px 4px 0;
            border: 0;
            font-size: 10px;
            line-height: 15px;
            font-weight: 700;
        }
        table.itens tr.linha-total td.total-label { text-align: center; }
        table.itens tr.linha-total td.num { text-align: right; white-space: nowrap; }

        /* Analise financeira */
        table.financeiro {
            width: 100%;
            margin-top: 12px;
            border-collapse: collapse;
            table-layout: fixed;
            page-break-inside: avoid;
        }
        table.financeiro td {
            border: 1.2px solid #000;
            padding: 6px 8px;
            vertical-align: top;
            font-size: 10px;
            line-height: 15px;
        }
        .fin-titulo {
            text-align: center;
            vertical-align: middle !important;
            font-weight: 700;
            line-height: 16px !important;
        }
        .fin-lista,
        .fin-geral {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 108px;
        }
        .fin-linha {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 6px;
            line-height: 19px;
        }
        .fin-linha span:first-child { white-space: nowrap; }
        .fin-valor {
            font-weight: 700;
            text-align: right;
            white-space: nowrap;
        }
        .fin-destaque-rotulo {
            font-size: 9.5px;
            line-height: 13px;
            white-space: nowrap;
        }
        .fin-destaque-valor {
            margin-top: 5px;
            text-align: center;
            font-size: 11px;
            font-weight: 700;
            line-height: 15px;
        }

        /* Tabela-mestra: o cabecalho completo (thead) se repete em todas as paginas impressas */
        table.mestra {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        table.mestra > thead > tr > th,
        table.mestra > tbody > tr > td {
            padding: 0;
            border: 0;
            background: transparent;
            text-align: left;
            font-weight: 400;
            vertical-align: top;
        }
        table.mestra > thead { display: table-header-group; }
        table.mestra > tbody { display: table-row-group; }

        @page {
            size: A4 portrait;
            margin: 9mm 5mm 10mm;
        }

        @media print {
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            html, body {
                background: #fff !important;
                margin: 0;
                padding: 0;
            }
            .acoes {
                display: none !important;
            }
            .folha {
                width: auto;
                min-height: 0;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
            /* Repete o cabecalho completo em cada pagina do PDF */
            table.mestra > thead { display: table-header-group; }
            table.mestra > thead > tr > th { padding: 0 0 6px; }
            table.mestra > tbody > tr > td { page-break-inside: auto; }
            table.itens thead { display: table-header-group; }
            table.itens tr { page-break-inside: avoid; break-inside: avoid; }
            .secao,
            table.financeiro { page-break-inside: avoid; break-inside: avoid; }
        }
    </style>
</head>
<body>

<div class="acoes">
    <button type="button" id="btn-imprimir-report">Imprimir</button>
    <button type="button" class="secundario" onclick="window.close()">Fechar</button>
</div>

<div class="folha">
  <table class="mestra">
    <thead>
      <tr>
        <th>
    <div class="cabecalho-planilha">
        <div class="cab-titulo">
            <span><?= APP_NOME ?> - Informática e Segurança Eletrônica</span>
            <span>Planilha de Orçamento Dimensionado</span>
        </div>

        <div class="cab-dados">
            <div class="cab-linha">
                <span><strong>Nº:</strong> <?= (int) $registro['numero'] ?></span>
                <span><strong>Data :</strong> <?= data_br($registro['data']) ?></span>
                <span><strong>Nº C.T. :</strong> <?= $campo('chamado_numero') ?></span>
                <span><strong>Nº Orçam.:</strong> <?= ! empty($registro['orcamento_numero']) ? (int) $registro['orcamento_numero'] : '' ?></span>
                <span><strong>Técnico :</strong> <span class="maiusculas"><?= $campo('tecnico_nome') ?></span></span>
            </div>
            <div class="cab-linha">
                <span></span>
                <span></span>
                <span><strong>Qtde Técnicos :</strong> <?= $qtd(isset($registro['qtd_tecnicos']) ? $registro['qtd_tecnicos'] : NULL) ?></span>
                <span><strong>Qtde Dias Comerciais :</strong> <?= $qtd(isset($registro['qtd_comerciais']) ? $registro['qtd_comerciais'] : NULL) ?></span>
                <span><strong>Não Comerciais :</strong> <?= $qtd(isset($registro['qtd_nao_comerciais']) ? $registro['qtd_nao_comerciais'] : NULL) ?></span>
            </div>
        </div>

        <div class="cliente-box">
            <div class="cli-linha cli-1">
                <div><span>Cliente:</span> <?= $campo('cliente_nome') ?></div>
                <div><span>Contato :</span> <?= $esc($contato) ?></div>
            </div>
            <div class="cli-linha cli-2">
                <div><span>End. :</span> <?= $campo('cliente_endereco') ?></div>
                <div><span>Número :</span> <?= $campo('cliente_numero') ?></div>
                <div><span>Compl. :</span> <?= $campo('cliente_complemento') ?></div>
            </div>
            <div class="cli-linha cli-3">
                <div><span>Bairro :</span> <?= $campo('cliente_bairro') ?></div>
                <div><span>Cidade :</span> <?= $campo('cliente_cidade') ?></div>
            </div>
            <div class="cli-linha cli-4">
                <div><span>CEP :</span> <?= $campo('cliente_cep') ?></div>
                <div><span>Telefone :</span> <?= $campo('cliente_telefone') ?></div>
                <div><span>Celular :</span> <?= $campo('cliente_celular') ?></div>
                <div><span>Fax :</span> <?= $campo('cliente_fax') ?></div>
            </div>
            <div class="cli-linha cli-5">
                <div><span>Email :</span> <?= $esc($email) ?></div>
            </div>
            <div class="cli-linha cli-6">
                <div><span>Local da Instalação :</span> <?= $campo('local_instalacao') ?></div>
            </div>
        </div>
    </div>
        </th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td>

    <div class="secoes">
        <?php foreach ($blocos as $bloco): ?>
            <div class="secao">
                <div class="secao-titulo"><?= html_escape($bloco['titulo']) ?></div>
                <div class="secao-conteudo"><?= $bloco['texto'] !== '' ? nl2br(html_escape($bloco['texto'])) : '' ?></div>
            </div>
        <?php endforeach; ?>

        <div class="secao secao-materiais">
            <div class="secao-titulo secao-titulo-duplo">
                <span>Materiais necessários para realizar o serviço</span>
                <span>Quant.</span>
            </div>
            <?php if ($material_precisa_texto !== '' || ! empty($materiais)): ?>
                <div class="secao-conteudo secao-conteudo-materiais">
                    <?php if ($material_precisa_texto !== ''): ?>
                        <div class="texto-linhas"><?= nl2br(html_escape($material_precisa_texto)) ?></div>
                    <?php endif; ?>
                    <?php foreach ($materiais as $material): ?>
                        <div class="material-linha">
                            <span><?= html_escape($material['descricao']) ?></span>
                            <span class="material-qtd"><?= numero_br($material['quantidade'], 2) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="secao">
            <div class="secao-titulo">Observações Gerais</div>
            <div class="secao-conteudo"><?= trim((string) $registro['observacao']) !== '' ? nl2br(html_escape(trim((string) $registro['observacao']))) : '' ?></div>
        </div>
    </div>

    <div class="itens-secao">
        <div class="itens-info">
            <span><strong>Nº :</strong> <?= (int) $registro['numero'] ?></span>
            <span><strong>Data :</strong> <?= data_br($registro['data']) ?></span>
            <span><strong>Nº C.T. :</strong> <?= $campo('chamado_numero') ?></span>
            <span><strong>Nº Orçam.:</strong> <?= ! empty($registro['orcamento_numero']) ? (int) $registro['orcamento_numero'] : '' ?></span>
            <span><strong>Técnico :</strong> <span class="maiusculas"><?= $campo('tecnico_nome') ?></span></span>
        </div>

        <table class="itens <?= $com_valor ? 'com-valor' : 'sem-valor' ?>">
            <colgroup>
                <?php if ($com_valor): ?>
                    <col style="width:42%;">
                    <col style="width:5.4%;">
                    <col style="width:14.3%;">
                    <col style="width:7.3%;">
                    <col style="width:10%;">
                    <col style="width:7.3%;">
                    <col style="width:11%;">
                <?php else: ?>
                    <col style="width:78%;">
                    <col style="width:6.5%;">
                    <col style="width:15.5%;">
                <?php endif; ?>
            </colgroup>
            <thead>
                <tr class="cab-itens">
                    <th>Descrição do Material</th>
                    <th>Qtde</th>
                    <th>Unidade</th>
                    <?php if ($com_valor): ?>
                        <th>Compra</th>
                        <th>Total Compra</th>
                        <th>Venda</th>
                        <th>Total Venda</th>
                    <?php endif; ?>
                </tr>
                <tr class="espaco"><td colspan="<?= $colunas_itens ?>"></td></tr>
                <tr class="faixa"><td colspan="<?= $colunas_itens ?>"></td></tr>
                <tr class="espaco faixa-espaco"><td colspan="<?= $colunas_itens ?>"></td></tr>
            </thead>
            <tbody>
                <?php if (empty($itens)): ?>
                    <tr>
                        <td class="desc">Nenhum item no dimensionamento.</td>
                        <td class="qtde"></td>
                        <td class="unid"></td>
                        <?php if ($com_valor): ?>
                            <td class="num"></td>
                            <td class="num"></td>
                            <td class="num"></td>
                            <td class="num"></td>
                        <?php endif; ?>
                    </tr>
                <?php else: ?>
                    <?php foreach ($itens as $item): ?>
                        <?php
                        $descricao_item = trim((string) $item['descricao_produto']);
                        if ($descricao_item === '')
                        {
                            $descricao_item = trim((string) $item['descricao']);
                        }
                        ?>
                        <tr>
                            <td class="desc"><?= html_escape($descricao_item) ?></td>
                            <td class="qtde"><?= numero_br($item['quantidade']) ?></td>
                            <td class="unid"><?= html_escape(trim((string) $item['produto_unidade'])) ?></td>
                            <?php if ($com_valor): ?>
                                <td class="num"><?= moeda_br($item['valor_compra']) ?></td>
                                <td class="num bold"><?= moeda_br($item['total_compra']) ?></td>
                                <td class="num"><?= moeda_br($item['valor_venda']) ?></td>
                                <td class="num bold"><?= moeda_br($item['total_venda']) ?></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                <?php /* Total dentro do tbody para nao repetir como tfoot a cada pagina */ ?>
                <?php if ($com_valor && ! empty($itens)): ?>
                    <tr class="linha-total">
                        <td class="total-label" colspan="3">Total</td>
                        <td class="num"></td>
                        <td class="num"><?= moeda_br($total_compra) ?></td>
                        <td class="num"></td>
                        <td class="num"><?= moeda_br($total_venda) ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($com_valor): ?>
        <table class="financeiro">
            <colgroup>
                <col style="width:10%;">
                <col style="width:28.6%;">
                <col style="width:28.6%;">
                <col style="width:32.8%;">
            </colgroup>
            <tbody>
                <tr>
                    <td class="fin-titulo">
                        Análise<br>Financeira
                    </td>
                    <td>
                        <div class="fin-lista">
                            <div class="fin-linha">
                                <span>Compra de Material :</span>
                                <span class="fin-valor"><?= moeda_br($total_compra) ?></span>
                            </div>
                            <div class="fin-linha">
                                <span>Venda de Material :</span>
                                <span class="fin-valor"><?= moeda_br($total_venda) ?></span>
                            </div>
                            <div class="fin-linha">
                                <span>Lucro da Venda :</span>
                                <span class="fin-valor"><?= moeda_br($lucro_venda) ?></span>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="fin-lista">
                            <div class="fin-linha">
                                <span>Mão de Obra :</span>
                                <span class="fin-valor"><?= moeda_br($mao_obra) ?></span>
                            </div>
                            <div class="fin-linha">
                                <span>Material de Fixação :</span>
                                <span class="fin-valor"><?= moeda_br($material_fixacao) ?></span>
                            </div>
                            <div class="fin-linha">
                                <span>Acréscimo Custo :</span>
                                <span class="fin-valor"><?= moeda_br($acrescimo_custo) ?></span>
                            </div>
                            <div class="fin-linha">
                                <span>Imposto da Nota :</span>
                                <span class="fin-valor"><?= moeda_br($nota_fiscal) ?></span>
                            </div>
                            <div class="fin-linha">
                                <span>Total MO+MF+NF :</span>
                                <span class="fin-valor"><?= moeda_br($total_mo_mf_nf) ?></span>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="fin-geral">
                            <div class="fin-destaque">
                                <div class="fin-destaque-rotulo">Total Geral (Mat + M.O + M.F + A.C + N.)</div>
                                <div class="fin-destaque-valor"><?= moeda_br($total_geral) ?></div>
                            </div>
                            <div class="fin-destaque">
                                <div class="fin-destaque-rotulo">Lucro (Mão Obra + Lucro do Material)</div>
                                <div class="fin-destaque-valor"><?= moeda_br($lucro_liquido) ?></div>
                            </div>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    <?php endif; ?>
        </td>
      </tr>
    </tbody>
  </table>
</div>

<script>
(function () {
    // Na tela do relatorio o botao Imprimir gera o PDF diretamente:
    // a pergunta "Imprime com Valor?" existe apenas no botao da tela de dimensionamento.
    var imprimirAuto = <?= $imprimir_auto ? 'true' : 'false' ?>;
    var btn = document.getElementById('btn-imprimir-report');

    if (btn) {
        btn.addEventListener('click', function () {
            window.print();
        });
    }

    // Fluxo automatico apenas para links diretos com ?imprimir=1.
    if (imprimirAuto) {
        window.addEventListener('load', function () {
            setTimeout(function () { window.print(); }, 250);
        });
    }
})();
</script>

</body>
</html>
