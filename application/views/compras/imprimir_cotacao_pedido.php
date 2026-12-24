<?php
// Cotacao do pedido de compra sem precos, totais, descontos ou observacoes.
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <title>Imprime Cota&ccedil;&atilde;o - Pedido <?= (int) $registro['numero'] ?></title>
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
        .direita { text-align: right; }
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
                    <div class="numero">Cota&ccedil;&atilde;o - Pedido de compra <?= (int) $registro['numero'] ?></div>
                    <div>Data: <?= data_br($registro['data']) ?><?= $registro['hora'] ? ' as ' . html_escape(substr((string) $registro['hora'], 0, 5)) : '' ?></div>
                </div>
            </div>
        </td></tr>
    </thead>
    <tbody>
        <tr><td>

<h2>Fornecedor</h2>
<div class="grade">
    <div class="campo" style="grid-column: span 2;">
        <div class="rotulo">Razão social</div>
        <?= html_escape($registro['fornecedor_nome'] ? $registro['fornecedor_nome'] : '-') ?>
    </div>
    <div class="campo" style="grid-column: span 2;">
        <div class="rotulo">Nome fantasia</div>
        <?= html_escape($registro['fornecedor_fantasia'] ? $registro['fornecedor_fantasia'] : '-') ?>
    </div>
    <div class="campo">
        <div class="rotulo">CNPJ / CPF</div>
        <?= html_escape($registro['fornecedor_cnpj'] ? $registro['fornecedor_cnpj'] : '-') ?>
    </div>
    <div class="campo">
        <div class="rotulo">Inscrição estadual</div>
        <?= html_escape($registro['fornecedor_inscricao_estadual'] ? $registro['fornecedor_inscricao_estadual'] : '-') ?>
    </div>
    <div class="campo">
        <div class="rotulo">Telefone</div>
        <?= html_escape($registro['fornecedor_fone'] ? $registro['fornecedor_fone'] : '-') ?>
    </div>
    <div class="campo">
        <div class="rotulo">Email</div>
        <?= html_escape($registro['fornecedor_email'] ? $registro['fornecedor_email'] : '-') ?>
    </div>
    <div class="campo" style="grid-column: span 2;">
        <div class="rotulo">Contato</div>
        <?= html_escape($registro['fornecedor_contato'] ? $registro['fornecedor_contato'] : '-') ?>
    </div>
    <div class="campo" style="grid-column: span 2;">
        <div class="rotulo">Endereço</div>
        <?php
        $endereco = trim(
            (string) ($registro['fornecedor_endereco'] ? $registro['fornecedor_endereco'] : '') . ' ' .
            (string) ($registro['fornecedor_numero'] ? $registro['fornecedor_numero'] : '')
        );
        $endereco = trim($endereco . ($registro['fornecedor_bairro'] ? ', ' . $registro['fornecedor_bairro'] : ''));
        $endereco = trim($endereco . ($registro['fornecedor_cidade'] ? ', ' . $registro['fornecedor_cidade'] : ''));
        $endereco = trim($endereco . ($registro['fornecedor_uf'] ? ' - ' . $registro['fornecedor_uf'] : ''));
        ?>
        <?= html_escape($endereco !== '' ? $endereco : '-') ?>
    </div>
</div>

<h2>Entrega</h2>
<div class="grade">
    <div class="campo">
        <div class="rotulo">Setor solicitante</div>
        <?= html_escape($registro['setor_nome'] ? $registro['setor_nome'] : '-') ?>
    </div>
    <div class="campo">
        <div class="rotulo">Funcionário</div>
        <?= html_escape($registro['funcionario_nome'] ? $registro['funcionario_nome'] : '-') ?>
    </div>
    <div class="campo" style="grid-column: span 2;">
        <div class="rotulo">Local de entrega</div>
        <?= html_escape($registro['local_entrega'] ? $registro['local_entrega'] : '-') ?>
    </div>
    <div class="campo" style="grid-column: span 2;">
        <div class="rotulo">Responsável pelo recebimento</div>
        <?= html_escape($registro['responsavel_recebimento'] ? $registro['responsavel_recebimento'] : '-') ?>
        <?= $registro['fone_responsavel'] ? ' - ' . html_escape($registro['fone_responsavel']) : '' ?>
    </div>
    <div class="campo">
        <div class="rotulo">Prazo de entrega</div>
        <?= $registro['prazo_entrega'] !== NULL ? (int) $registro['prazo_entrega'] . ' dia(s)' : '-' ?>
    </div>
    <div class="campo">
        <div class="rotulo">Solicitação interna</div>
        <?= $registro['solicitacao_numero'] !== NULL ? (int) $registro['solicitacao_numero'] : '-' ?>
    </div>
</div>

<h2>Itens da cotação</h2>
<table>
    <thead>
        <tr>
            <th>Produto</th>
            <th style="width:60px">Unid.</th>
            <th style="width:80px;text-align:right">Qtd</th>
            <th class="direita" style="width:90px">Unitário</th>
            <th class="direita" style="width:90px">Desconto</th>
            <th class="direita" style="width:90px">Total</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($itens)): ?>
            <tr><td colspan="6">Nenhum item no pedido.</td></tr>
        <?php else: ?>
            <?php foreach ($itens as $i): ?>
                <tr>
                    <td><?= html_escape($i['descricao']) ?></td>
                    <td><?= html_escape($i['unidade']) ?></td>
                    <td class="direita"><?= numero_br($i['quantidade'], 0) ?></td>
                    <td class="direita">&nbsp;</td>
                    <td class="direita">&nbsp;</td>
                    <td class="direita">&nbsp;</td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<div class="assinaturas">
    <div>Responsável pela cotação</div>
    <div>Fornecedor</div>
    <div>Aprovação</div>
</div>

        </td></tr>
    </tbody>
</table>

</body>
</html>
