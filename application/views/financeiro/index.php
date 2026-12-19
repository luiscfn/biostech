<?php
$pode_editar = in_array($usuario['perfil'], array(PERFIL_ADMIN, PERFIL_GESTOR), TRUE);
$link_cr = $pode_editar ? 'financeiro/conta_receber_editar/' : 'financeiro/conta_receber_ver/';
$saldo_bancos = 0.0;

foreach ($posicao as $p)
{
    $saldo_bancos += (float) $p['saldo'];
}
?>
<div class="cartoes cartoes-financeiro">
    <div class="cartao amarelo">
        <div class="rotulo">Contas a pagar em aberto</div>
        <div class="valor"><?= moeda_br($resumo['cp_valor']) ?></div>
        <div class="detalhe">
            <?= numero_br($resumo['cp_abertas']) ?> título(s)
            | vencido <?= moeda_br($resumo['cp_vencido']) ?>
        </div>
    </div>

    <div class="cartao verde">
        <div class="rotulo">Contas a receber em aberto</div>
        <div class="valor"><?= moeda_br($resumo['cr_valor']) ?></div>
        <div class="detalhe">
            <?= numero_br($resumo['cr_abertas']) ?> título(s)
            | vencido <?= moeda_br($resumo['cr_vencido']) ?>
        </div>
    </div>

    <div class="cartao">
        <div class="rotulo">Saldo em caixa</div>
        <div class="valor"><?= moeda_br($resumo['caixa']) ?></div>
        <div class="detalhe">Último fechamento de caixa</div>
    </div>

    <div class="cartao">
        <div class="rotulo">Saldo bancario</div>
        <div class="valor"><?= moeda_br($saldo_bancos) ?></div>
        <div class="detalhe"><?= numero_br(count($posicao)) ?> conta(s) ativa(s)</div>
    </div>
</div>

<div class="painel">
    <div class="painel-cabecalho">
        <h3>Atalhos</h3>

        <div class="acoes-ficha">
            <a class="botao secundario pequeno" href="<?= site_url('financeiro/contas_pagar') ?>">Contas A Pagar</a>
            <a class="botao secundario pequeno" href="<?= site_url('financeiro/contas_receber') ?>">Contas A Receber</a>
            <a class="botao secundario pequeno" href="<?= site_url('financeiro/movimentos') ?>">Movimentos</a>
            <a class="botao secundario pequeno" href="<?= site_url('financeiro/caixa') ?>">Caixa</a>
            <a class="botao secundario pequeno" href="<?= site_url('financeiro/cheques') ?>">Cheques</a>
            <a class="botao secundario pequeno" href="<?= site_url('financeiro/balanco') ?>">Balan&ccedil;o</a>
            <a class="botao secundario pequeno" href="<?= site_url('financeiro/cadastros') ?>">Cadastros</a>
            <a class="botao secundario pequeno" href="<?= site_url('financeiro/relatorios') ?>">Relat&oacute;rios</a>

            <?php if ($pode_editar): ?>
                <a class="botao pequeno" href="<?= site_url('financeiro/conta_pagar_novo') ?>">+ Conta A Pagar</a>
                <a class="botao pequeno" href="<?= site_url('financeiro/conta_receber_novo') ?>">+ Conta A Receber</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="fin-par">
<div class="painel">
    <div class="painel-cabecalho">
        <h3>Posição bancaria</h3>
        <a class="botao secundario pequeno" href="<?= site_url('financeiro/relatorios?tipo=posicao') ?>">Detalhar</a>
    </div>

    <div class="tabela-wrap fin-scroll">
        <table class="tabela tabela-compacta tabela-posicao">
            <thead>
                <tr>
                    <th>Banco</th>
                    <th>Ag&ecirc;ncia</th>
                    <th>Conta</th>
                    <th class="num">Saldo</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($posicao)): ?>
                    <tr><td colspan="4" class="vazio">Nenhuma conta bancaria cadastrada.</td></tr>
                <?php else: ?>
                    <?php foreach ($posicao as $p): ?>
                        <tr>
                            <td><?= html_escape($p['banco_nome'] ? $p['banco_nome'] : $p['banco_codigo']) ?></td>
                            <td><?= html_escape(!empty($p['agencia_nome']) ? $p['agencia_nome'] : ($p['agencia'] ? $p['agencia'] : '-')) ?></td>
                            <td><?= html_escape($p['conta'] ? $p['conta'] : '-') ?></td>
                            <td class="num"><strong><?= moeda_br($p['saldo']) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3"><strong>Total</strong></td>
                    <td class="num"><strong><?= moeda_br($saldo_bancos) ?></strong></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<div class="painel">
    <div class="painel-cabecalho">
        <h3>Últimos dias de caixa</h3>
        <a class="botao secundario pequeno" href="<?= site_url('financeiro/caixa') ?>">Ver Todos</a>
    </div>

    <div class="tabela-wrap fin-scroll fin-scroll-4">
        <table class="tabela tabela-compacta tabela-caixa">
            <thead>
                <tr>
                    <th>Data</th>
                    <th class="num">Abertura</th>
                    <th class="num">Entradas</th>
                    <th class="num">Saídas</th>
                    <th class="num">Fechamento</th>
                    <th class="centro">Situação</th>
                </tr>
            </thead>
            <tbody>
                <?php $tot_abertura = 0.0; $tot_entradas = 0.0; $tot_saidas = 0.0; $tot_fechamento = 0.0; ?>
                <?php if (empty($caixa)): ?>
                    <tr><td colspan="6" class="vazio">Nenhum dia de caixa registrado.</td></tr>
                <?php else: ?>
                    <?php foreach ($caixa as $c): ?>
                        <?php
                            $tot_abertura += (float) $c['saldo_anterior'];
                            $tot_entradas += (float) $c['total_entradas'];
                            $tot_saidas += (float) $c['total_saidas'];
                            $tot_fechamento += (float) $c['saldo_atual'];
                        ?>
                        <tr>
                            <td><a href="<?= site_url('financeiro/caixa_dia/' . $c['data']) ?>"><?= data_br($c['data']) ?></a></td>
                            <td class="num"><?= moeda_br($c['saldo_anterior']) ?></td>
                            <td class="num"><?= moeda_br($c['total_entradas']) ?></td>
                            <td class="num"><?= moeda_br($c['total_saidas']) ?></td>
                            <td class="num"><strong><?= moeda_br($c['saldo_atual']) ?></strong></td>
                            <td class="centro">
                                <?php if (bd_bool($c['fechado'])): ?>
                                    <span class="badge ok">Fechado</span>
                                <?php else: ?>
                                    <span class="badge alerta">Aberto</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td><strong>Total</strong></td>
                    <td class="num"><strong><?= moeda_br($tot_abertura) ?></strong></td>
                    <td class="num"><strong><?= moeda_br($tot_entradas) ?></strong></td>
                    <td class="num"><strong><?= moeda_br($tot_saidas) ?></strong></td>
                    <td class="num"><strong><?= moeda_br($tot_fechamento) ?></strong></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(380px,1fr));gap:18px">
    <div class="painel">
        <div class="painel-cabecalho">
            <h3>Contas a pagar a vencer</h3>
            <a class="botao secundario pequeno" href="<?= site_url('financeiro/contas_pagar') ?>">Ver Todas</a>
        </div>

        <div class="tabela-wrap fin-scroll fin-scroll-3">
            <table class="tabela">
                <thead>
                    <tr><th>Título</th><th>Fornecedor</th><th>Vencimento</th><th class="num">Valor</th></tr>
                </thead>
                <tbody>
                    <?php $total_vencendo = 0.0; ?>
                    <?php if (empty($vencendo)): ?>
                        <tr><td colspan="4" class="vazio">Nenhum título em aberto.</td></tr>
                    <?php else: ?>
                        <?php foreach ($vencendo as $r): $total_vencendo += (float) $r['valor']; ?>
                            <tr>
                                <td><a href="<?= site_url('financeiro/conta_pagar_editar/' . $r['id']) ?>"><?= (int) $r['numero'] ?>/<?= (int) $r['parcela'] ?></a></td>
                                <td><?= html_escape($r['fornecedor_nome'] ? $r['fornecedor_nome'] : '-') ?></td>
                                <td><?= data_br($r['vencimento']) ?></td>
                                <td class="num"><?= moeda_br($r['valor']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3"><strong>Total</strong></td>
                        <td class="num"><strong><?= moeda_br($total_vencendo) ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="painel">
        <div class="painel-cabecalho">
            <h3>Contas a receber em aberto</h3>
            <a class="botao secundario pequeno" href="<?= site_url('financeiro/contas_receber') ?>">Ver Todas</a>
        </div>

        <div class="tabela-wrap fin-scroll fin-scroll-3">
            <table class="tabela">
                <thead>
                    <tr><th>Título</th><th>Cliente</th><th>Vencimento</th><th class="num">Valor</th></tr>
                </thead>
                <tbody>
                    <?php $total_recebendo = 0.0; ?>
                    <?php if (empty($recebendo)): ?>
                        <tr><td colspan="4" class="vazio">Nenhum título em aberto.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recebendo as $r): $total_recebendo += (float) $r['valor']; ?>
                            <tr>
                                <td><a href="<?= site_url($link_cr . $r['codigo']) ?>"><?= (int) $r['codigo'] ?>/<?= (int) $r['parcela'] ?></a></td>
                                <td><?= html_escape($r['cliente_nome'] ? $r['cliente_nome'] : '-') ?></td>
                                <td><?= data_br($r['data_vencimento']) ?></td>
                                <td class="num"><?= moeda_br($r['valor']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3"><strong>Total</strong></td>
                        <td class="num"><strong><?= moeda_br($total_recebendo) ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<style>
.fin-scroll { max-height: 260px; overflow: auto; }
.fin-scroll-6 { max-height: 270px; overflow: auto; } /* ~6 registros + cabeçalho */
.fin-scroll-4 { max-height: 172px; overflow: auto; } /* 4 registros + cabeçalho + rodapé */
.fin-scroll-3 { max-height: 196px; overflow: auto; } /* 3 registros + cabeçalho + rodapé */
.fin-scroll .tabela { border-collapse: separate; border-spacing: 0; }
.fin-scroll .tabela thead th {
    position: sticky;
    top: 0;
    background: #f3f6fa;
    color: #2a3a55;
    z-index: 3;
    box-shadow: 0 1px 0 #d9e2ef;
}
.fin-scroll .tabela tfoot td {
    position: sticky;
    bottom: 0;
    background: #f3f6fa;
    color: #2a3a55;
    z-index: 3;
    box-shadow: 0 -1px 0 #d9e2ef;
    padding-top: 10px;
    padding-bottom: 10px;
}
.fin-scroll .tabela tfoot td:first-child { padding-left: 16px; }
.fin-scroll .tabela tfoot td:last-child,
.fin-scroll .tabela thead th:last-child { padding-right: 16px; }
.fin-scroll .tabela tbody tr:last-child td {
    padding-bottom: 14px;
}

/* Posicao bancaria e ultimos dias de caixa lado a lado */
.fin-par {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
    align-items: start;
    margin-bottom: 18px;
}
@media (max-width: 1100px) {
    .fin-par { grid-template-columns: 1fr; }
}

/* Painel financeiro: tabelas com colunas enxutas */
.fin-scroll .tabela.tabela-compacta { font-size: 11px; }
.fin-scroll .tabela.tabela-compacta thead th { padding: 6px 6px; font-size: 11px; letter-spacing: .3px; }
.fin-scroll .tabela.tabela-compacta tbody td { padding: 6px 6px; }
.fin-scroll .tabela.tabela-compacta tfoot td { padding: 6px 6px; }
.fin-scroll .tabela.tabela-compacta tfoot td:first-child { padding-left: 8px; }
.fin-scroll .tabela.tabela-compacta tfoot td:last-child,
.fin-scroll .tabela.tabela-compacta thead th:last-child { padding-right: 8px; }
.fin-scroll .tabela.tabela-compacta .badge { padding: 2px 6px; font-size: 9.5px; }

/* Posicao bancaria: banco, agencia, conta e saldo */
.fin-scroll .tabela.tabela-posicao { table-layout: fixed; width: auto; max-width: 100%; }
.fin-scroll .tabela.tabela-posicao thead th:nth-child(1) { width: 280px; }
.fin-scroll .tabela.tabela-posicao thead th:nth-child(2) { width: 170px; }
.fin-scroll .tabela.tabela-posicao thead th:nth-child(3) { width: 100px; }
.fin-scroll .tabela.tabela-posicao thead th:nth-child(4) { width: 120px; }

/* Ultimos dias de caixa: abertura, entradas, saidas, fechamento e situacao menores */
.fin-scroll .tabela.tabela-caixa { table-layout: fixed; width: auto; max-width: 100%; }
.fin-scroll .tabela.tabela-caixa thead th:nth-child(1) { width: 80px; }
.fin-scroll .tabela.tabela-caixa thead th:nth-child(2),
.fin-scroll .tabela.tabela-caixa thead th:nth-child(3),
.fin-scroll .tabela.tabela-caixa thead th:nth-child(4),
.fin-scroll .tabela.tabela-caixa thead th:nth-child(5) { width: 90px; }
.fin-scroll .tabela.tabela-caixa thead th:nth-child(6) { width: 74px; }

/* Cartoes do topo do painel financeiro: fonte menor */
.cartoes.cartoes-financeiro .rotulo { font-size: 10.5px; letter-spacing: .5px; }
.cartoes.cartoes-financeiro .valor { font-size: 22px; }
.cartoes.cartoes-financeiro .detalhe { font-size: 11px; }
</style>
