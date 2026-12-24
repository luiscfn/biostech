<?php
$tipos = array(
    'cp'      => 'Contas a pagar',
    'cr'      => 'Contas a receber',
    'fluxo'   => 'Fluxo de caixa',
    'posicao' => 'Posição bancária',
    'balanco' => 'Balanço',
);
$emissao = date('d/m/Y H:i');
$pode_editar = in_array($usuario['perfil'], array(PERFIL_ADMIN, PERFIL_GESTOR), TRUE);
$link_cr = $pode_editar ? 'financeiro/conta_receber_editar/' : 'financeiro/conta_receber_ver/';
?>
<style>
    .relatorio-print-header, .relatorio-print-footer { display: none; }
    /* Relatorio de contas a pagar: 10 registros visiveis, o restante por rolagem (altura ajustada no script) */
    .relatorio-cp-resultados { overflow: auto; }
    .relatorio-cp-resultados thead th { position: sticky; top: 0; z-index: 2; }
    /* Moldura de impressao: o cabecalho no thead se repete em cada pagina do PDF */
    table.moldura-print { width: 100%; border-collapse: collapse; }
    table.moldura-print > thead > tr > td,
    table.moldura-print > tbody > tr > td { padding: 0; border: 0; vertical-align: top; }
    @page {
        margin: 18mm 12mm 18mm 12mm;
        @bottom-left { content: "Emissão: <?= $emissao ?>"; font-size: 10px; color: #444; }
        @bottom-right { content: "Página " counter(page) " de " counter(pages); font-size: 10px; color: #444; }
    }
    @media print {
        .relatorio-print-header { display: block; text-align: center; margin-bottom: 12px; border-bottom: 1px solid #999; padding-bottom: 8px; }
        .relatorio-print-header .empresa { font-size: 16px; font-weight: bold; margin-bottom: 2px; }
        .relatorio-print-header .titulo-relatorio { font-size: 14px; font-weight: bold; }
        .relatorio-cp-resultados { max-height: none !important; overflow: visible !important; }
        table.moldura-print > thead { display: table-header-group; }
    }
</style>
<table class="moldura-print">
    <thead>
        <tr><td>
            <div class="relatorio-print-header">
                <div class="empresa">BIOSTECH - Inform&aacute;tica e Seguran&ccedil;a Eletr&ocirc;nica</div>
                <div class="titulo-relatorio"><?= html_escape($tipos[$tipo]) ?></div>
            </div>
        </td></tr>
    </thead>
    <tbody>
        <tr><td>
<div class="painel">
    <div class="painel-cabecalho">
        <h3>Relatórios do financeiro</h3>

        <div class="acoes-ficha">
            <a class="botao secundario pequeno" href="<?= site_url('financeiro') ?>">Painel</a>
            <button type="button" class="botao secundario pequeno" onclick="window.print()">Imprimir</button>
        </div>
    </div>

    <div class="painel-corpo">
        <form method="get" action="<?= site_url('financeiro/relatorios') ?>" class="filtros">
            <select name="tipo">
                <?php foreach ($tipos as $valor => $rotulo): ?>
                    <option value="<?= $valor ?>" <?= $tipo === $valor ? 'selected' : '' ?>><?= html_escape($rotulo) ?></option>
                <?php endforeach; ?>
            </select>

            <input type="date" name="de" value="<?= html_escape($de) ?>" title="De">
            <input type="date" name="ate" value="<?= html_escape($ate) ?>" title="Até">

            <?php if ($tipo === 'cp' || $tipo === 'cr'): ?>
                <select name="situacao">
                    <option value="">Situação</option>
                    <option value="aberta"    <?= $situacao === 'aberta' ? 'selected' : '' ?>>Aberta</option>
                    <option value="vencido"   <?= $situacao === 'vencido' ? 'selected' : '' ?>>Aberta e vencida</option>
                    <option value="baixada"   <?= $situacao === 'baixada' ? 'selected' : '' ?>>Baixada</option>
                    <option value="cancelada" <?= $situacao === 'cancelada' ? 'selected' : '' ?>>Cancelada</option>
                </select>
            <?php endif; ?>

            <button type="submit" class="botao secundario">Gerar</button>
        </form>
    </div>

    <div class="painel-cabecalho">
        <h3>
            <?= html_escape($tipos[$tipo]) ?>
            <span class="tag"><?= data_br($de) ?> a <?= data_br($ate) ?></span>
        </h3>

        <div class="acoes-ficha">
            <?php if ($tipo === 'cp' || $tipo === 'cr' || $tipo === 'fluxo'): ?>
                <span class="badge <?= $total < 0 ? 'erro' : 'ok' ?>">
                    Total: <?= moeda_br($total) ?>
                </span>
            <?php endif; ?>
        </div>
    </div>

    <div class="tabela-wrap<?= $tipo === 'cp' ? ' relatorio-cp-resultados' : '' ?>">
        <?php if ($tipo === 'posicao'): ?>
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Banco</th>
                        <th>Agência</th>
                        <th>Conta</th>
                        <th>Titular</th>
                        <th class="num">Saldo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($posicao)): ?>
                        <tr><td colspan="5" class="vazio">Nenhuma conta bancaria cadastrada.</td></tr>
                    <?php else: ?>
                        <?php $soma_posicao = 0.0; ?>
                        <?php foreach ($posicao as $p): ?>
                            <?php $soma_posicao += (float) $p['saldo']; ?>
                            <tr>
                                <td><?= html_escape($p['banco_nome'] ? $p['banco_nome'] : $p['banco_codigo']) ?></td>
                                <td><?= html_escape($p['agencia'] ? $p['agencia'] : '-') ?></td>
                                <td><?= html_escape($p['conta'] ? $p['conta'] : '-') ?></td>
                                <td><?= html_escape($p['titular'] ? $p['titular'] : '-') ?></td>
                                <td class="num"><strong><?= moeda_br($p['saldo']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4" class="num">Total</th>
                        <th class="num"><?= moeda_br(isset($soma_posicao) ? $soma_posicao : 0) ?></th>
                    </tr>
                </tfoot>
            </table>

        <?php elseif ($tipo === 'fluxo'): ?>
            <table class="tabela">
                <thead>
                    <tr>
                        <th style="width:110px">Data</th>
                        <th>Descrição</th>
                        <th class="centro" style="width:90px">Tipo</th>
                        <th class="num" style="width:120px">Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($registros)): ?>
                        <tr><td colspan="4" class="vazio">Nenhum movimento no período.</td></tr>
                    <?php else: ?>
                        <?php $saldo_fluxo = 0.0; ?>
                        <?php foreach ($registros as $r): ?>
                            <?php
                            $entrada = $r['tipo'] === 'C';
                            $saldo_fluxo += $entrada ? (float) $r['valor'] : -(float) $r['valor'];
                            ?>
                            <tr>
                                <td><?= data_br($r['data']) ?></td>
                                <td><?= html_escape($r['descricao']) ?></td>
                                <td class="centro">
                                    <?php if ($entrada): ?>
                                        <span class="badge ok">Entrada</span>
                                    <?php else: ?>
                                        <span class="badge erro">Saída</span>
                                    <?php endif; ?>
                                </td>
                                <td class="num">
                                    <?= $entrada ? '' : '-' ?><?= moeda_br($r['valor']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3" class="num">Saldo do período</th>
                        <th class="num"><?= moeda_br($total) ?></th>
                    </tr>
                </tfoot>
            </table>

        <?php elseif ($tipo === 'balanco'): ?>
            <table class="tabela">
                <thead>
                    <tr>
                        <th style="width:130px">Período</th>
                        <th style="width:80px">Mês/Ano</th>
                        <th class="num">Bruto faturado</th>
                        <th class="num">ISS</th>
                        <th class="num">Líquido faturado</th>
                        <th class="num">Pago</th>
                        <th class="num">A pagar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($registros)): ?>
                        <tr><td colspan="7" class="vazio">Nenhum balanço no período.</td></tr>
                    <?php else: ?>
                        <?php foreach ($registros as $r): ?>
                            <tr>
                                <td><?= data_br($r['data_inicio']) ?> a <?= data_br($r['data_fim']) ?></td>
                                <td><?= html_escape($r['mes_ano'] ? $r['mes_ano'] : '-') ?></td>
                                <td class="num"><?= moeda_br($r['bruto_faturado']) ?></td>
                                <td class="num"><?= moeda_br($r['iss_faturado']) ?></td>
                                <td class="num"><strong><?= moeda_br($r['liquido_faturado']) ?></strong></td>
                                <td class="num"><?= moeda_br($r['bruto_pago']) ?></td>
                                <td class="num"><?= moeda_br($r['bruto_pagar']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

        <?php elseif ($tipo === 'cr'): ?>
            <table class="tabela">
                <thead>
                    <tr>
                        <th style="width:95px">Título</th>
                        <th style="width:90px">Emissão</th>
                        <th>Cliente</th>
                        <th style="width:110px">Documento</th>
                        <th style="width:100px">Vencimento</th>
                        <th class="num" style="width:110px">Valor</th>
                        <th class="num" style="width:110px">Líquido</th>
                        <th class="centro" style="width:100px">Situação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($registros)): ?>
                        <tr><td colspan="8" class="vazio">Nenhum título no período.</td></tr>
                    <?php else: ?>
                        <?php foreach ($registros as $r): ?>
                            <tr>
                                <td>
                                    <a href="<?= site_url($link_cr . $r['codigo']) ?>">
                                        <?= (int) $r['codigo'] ?>/<?= (int) $r['parcela'] ?>
                                    </a>
                                </td>
                                <td><?= data_br($r['data_emissao']) ?></td>
                                <td><?= html_escape($r['cliente_nome'] ? $r['cliente_nome'] : 'Sem cliente') ?></td>
                                <td><?= html_escape($r['numero_documento'] ? $r['numero_documento'] : '-') ?></td>
                                <td><?= data_br($r['data_vencimento']) ?></td>
                                <td class="num"><?= moeda_br($r['valor']) ?></td>
                                <td class="num"><strong><?= moeda_br($r['vliq']) ?></strong></td>
                                <td class="centro">
                                    <?php if (bd_bool($r['cancelado'])): ?>
                                        <span class="badge off">Cancelada</span>
                                    <?php elseif (bd_bool($r['arquivada'])): ?>
                                        <span class="badge info">Arquivada</span>
                                    <?php else: ?>
                                        <span class="badge alerta">Aberta</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="5" class="num">Total</th>
                        <th class="num"><?= moeda_br($total) ?></th>
                        <th colspan="2"></th>
                    </tr>
                </tfoot>
            </table>

        <?php else: ?>
            <table class="tabela">
                <thead>
                    <tr>
                        <th style="width:95px">Título</th>
                        <th style="width:90px">Emissão</th>
                        <th>Fornecedor</th>
                        <th style="width:110px">Documento</th>
                        <th style="width:100px">Vencimento</th>
                        <th>Centro de custo</th>
                        <th class="num" style="width:110px">Valor</th>
                        <th class="centro" style="width:100px">Situação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($registros)): ?>
                        <tr><td colspan="8" class="vazio">Nenhum título no período.</td></tr>
                    <?php else: ?>
                        <?php foreach ($registros as $r): ?>
                            <tr>
                                <td>
                                    <a href="<?= site_url('financeiro/conta_pagar_editar/' . $r['id']) ?>">
                                        <?= (int) $r['numero'] ?>/<?= (int) $r['parcela'] ?>
                                    </a>
                                </td>
                                <td><?= data_br($r['emissao']) ?></td>
                                <td><?= html_escape($r['fornecedor_nome'] ? $r['fornecedor_nome'] : 'Sem fornecedor') ?></td>
                                <td><?= html_escape($r['documento'] ? $r['documento'] : '-') ?></td>
                                <td><?= data_br($r['vencimento']) ?></td>
                                <td><?= html_escape($r['centro_custo_nome'] ? $r['centro_custo_nome'] : '-') ?></td>
                                <td class="num"><?= moeda_br($r['valor']) ?></td>
                                <td class="centro">
                                    <?php if ((int) $r['situacao'] === 2): ?>
                                        <span class="badge ok">Baixada</span>
                                    <?php elseif ((int) $r['situacao'] === 3 || bd_bool($r['cancelado'])): ?>
                                        <span class="badge off">Cancelada</span>
                                    <?php else: ?>
                                        <span class="badge alerta">Aberta</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="6" class="num">Total</th>
                        <th class="num"><?= moeda_br($total) ?></th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        <?php endif; ?>
    </div>
</div>

        </td></tr>
    </tbody>
</table>

<?php if ($tipo === 'cp'): ?>
<script>
(function () {
    // Limita o relatorio de contas a pagar a 10 registros visiveis; o restante rola.
    var wrap = document.querySelector('.relatorio-cp-resultados');
    if (!wrap) { return; }

    var tabela = wrap.querySelector('table');
    if (!tabela) { return; }

    var linhas = tabela.querySelectorAll('tbody tr');
    var limite = 10;

    function ajustar() {
        wrap.style.maxHeight = '';

        if (linhas.length <= limite) { return; }

        var cabecalho = tabela.querySelector('thead');
        var altura = cabecalho ? cabecalho.offsetHeight : 0;
        for (var i = 0; i < limite; i++) { altura += linhas[i].offsetHeight; }

        wrap.style.maxHeight = (altura + 1) + 'px';
    }

    ajustar();
    window.addEventListener('resize', ajustar);
})();
</script>
<?php endif; ?>
