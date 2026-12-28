<?php
$moeda = function ($valor) {
    return number_format((float) $valor, 2, ',', '.');
};
$dt = function ($data) {
    return $data ? date('d/m/Y', strtotime($data)) : '';
};
$mes_sel = (int) $mes;
$ano_sel = (int) $ano;
$meses = array(1=>'Janeiro',2=>'Fevereiro',3=>'Março',4=>'Abril',5=>'Maio',6=>'Junho',7=>'Julho',8=>'Agosto',9=>'Setembro',10=>'Outubro',11=>'Novembro',12=>'Dezembro');

function situacao_cp($row) {
    if (bd_bool(isset($row['cancelado']) ? $row['cancelado'] : false)) return 'Cancelado';
    $s = (int) (isset($row['situacao']) ? $row['situacao'] : 0);
    if ($s === 2) return 'Pago';
    if ($s === 1) return 'Aberto';
    return (string)(isset($row['situacao']) ? $row['situacao'] : '');
}
function situacao_cr($row) {
    if (bd_bool(isset($row['cancelado']) ? $row['cancelado'] : false)) return 'Cancelado';
    $s = isset($row['situacao']) ? $row['situacao'] : '';
    if ($s === 'Baixada' || $s === 'Recebido' || (int) $s === 2) return 'Baixada';
    if ($s === 'Aberto' || (int) $s === 1) return 'Aberto';
    return (string)$s;
}
?>

<div class="painel" style="margin-bottom:16px;">
    <div class="painel-cabecalho">
        <h3>Dashboard <span style="font-weight:normal; font-size:0.9em; color:#5a6a7a;">(<?= ((int)$mes_sel > 0 && isset($meses[(int)$mes_sel])) ? html_escape($meses[(int)$mes_sel]) : 'Todos' ?>/<?= ((int)$ano_sel > 0 ? (int)$ano_sel : 'Todos') ?>)</span></h3>
        <form method="get" action="<?= site_url('dashboard') ?>" class="filtros" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <label for="filtro_mes" class="dash-filtro-label">M&ecirc;s</label>
            <select name="mes" id="filtro_mes">
                <option value="0" <?= (int)$mes_sel === 0 ? 'selected' : '' ?>>Todos</option>
                <?php foreach ($meses as $num => $nome): ?>
                    <option value="<?= $num ?>" <?= $num === (int)$mes_sel ? 'selected' : '' ?>><?= html_escape($nome) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="filtro_ano" class="dash-filtro-label">Ano</label>
            <input type="number" name="ano" id="filtro_ano" value="<?= ((int)$ano_sel > 0 ? (int)$ano_sel : '') ?>" min="2000" max="2100" style="width:90px;" placeholder="Todos">
            <label for="filtro_situacao" class="dash-filtro-label">Situa&ccedil;&atilde;o (CP/CR)</label>
            <select name="situacao" id="filtro_situacao">
                <option value="" <?= empty($situacao_filtro) ? 'selected' : '' ?>>Todos</option>
                <option value="aberta" <?= (isset($situacao_filtro) && $situacao_filtro === 'aberta') ? 'selected' : '' ?>>Aberta</option>
                <option value="quitada" <?= (isset($situacao_filtro) && $situacao_filtro === 'quitada') ? 'selected' : '' ?>>Quitada</option>
                <option value="emitida" <?= (isset($situacao_filtro) && $situacao_filtro === 'emitida') ? 'selected' : '' ?>>Emitida</option>
                <option value="cancelada" <?= (isset($situacao_filtro) && $situacao_filtro === 'cancelada') ? 'selected' : '' ?>>Cancelada</option>
            </select>
            <button type="submit" class="botao secundario pequeno">Filtrar</button>
            <a href="<?= site_url('dashboard') ?>" class="botao secundario pequeno">Limpar</a>
        </form>
    </div>
    <?php if (!empty($situacao_filtro)): ?>
    <div class="painel-corpo" style="padding:10px 16px; color:#5a6a7a; font-size:12px;">
        Situa&ccedil;&atilde;o: <strong><?= html_escape(ucfirst($situacao_filtro)) ?></strong>
    </div>
    <?php endif; ?>
</div>

<div class="dash-grid">
    <div class="painel">
        <div class="painel-cabecalho">
            <h3>1. Contas a Pagar (m&ecirc;s)</h3>
            <span class="badge info"><?= count($contas_pagar) ?> registro(s)</span>
        </div>
        <div class="tabela-wrap dash-scroll">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Vencimento</th>
                        <th>N&ordm;</th>
                        <th class="centro">Parcela</th>
                        <th>Fornecedor</th>
                        <th>Situa&ccedil;&atilde;o</th>
                        <th class="num">Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($contas_pagar)): ?>
                        <tr><td colspan="6" class="vazio">Nenhuma conta a pagar no per&iacute;odo.</td></tr>
                    <?php else: ?>
                        <?php $tot = 0; foreach ($contas_pagar as $r): $tot += (float)$r['valor']; ?>
                            <tr>
                                <td><?= $dt($r['data_vencimento']) ?></td>
                                <td><?= (int)$r['numero'] ?></td>
                                <td class="centro"><?= html_escape($r['parcela']) ?></td>
                                <td><?= html_escape($r['fornecedor_nome']) ?></td>
                                <td><?= html_escape(situacao_cp($r)) ?></td>
                                <td class="num"><?= $moeda($r['valor']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5"><strong>Total</strong></td>
                        <td class="num"><strong><?= $moeda(!empty($contas_pagar) ? $tot : 0) ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="painel">
        <div class="painel-cabecalho">
            <h3>1. Contas a Receber (m&ecirc;s)</h3>
            <span class="badge info"><?= count($contas_receber) ?> registro(s)</span>
        </div>
        <div class="tabela-wrap dash-scroll">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Vencimento</th>
                        <th>C&oacute;digo</th>
                        <th>Documento</th>
                        <th>Cliente</th>
                        <th>Situa&ccedil;&atilde;o</th>
                        <th class="num">Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($contas_receber)): ?>
                        <tr><td colspan="6" class="vazio">Nenhuma conta a receber no per&iacute;odo.</td></tr>
                    <?php else: ?>
                        <?php $tot = 0; foreach ($contas_receber as $r): $tot += (float)$r['valor']; ?>
                            <tr>
                                <td><?= $dt($r['data_vencimento']) ?></td>
                                <td><?= (int)$r['codigo'] ?></td>
                                <td><?= html_escape($r['numero_documento']) ?></td>
                                <td><?= html_escape($r['cliente_nome']) ?></td>
                                <td><?= html_escape(situacao_cr($r)) ?></td>
                                <td class="num"><?= $moeda($r['valor']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5"><strong>Total</strong></td>
                        <td class="num"><strong><?= $moeda(!empty($contas_receber) ? $tot : 0) ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<div class="dash-grid" style="margin-top:16px;">
    <div class="painel">
        <div class="painel-cabecalho">
            <h3>2. Contas a Pagar por Fornecedor/Data</h3>
            <span class="badge info"><?= count($pagar_por_fornecedor) ?> linha(s)</span>
        </div>
        <div class="tabela-wrap dash-scroll">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Fornecedor</th>
                        <th>Data</th>
                        <th class="centro">Qtd</th>
                        <th class="num">Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($pagar_por_fornecedor)): ?>
                        <tr><td colspan="4" class="vazio">Sem dados no per&iacute;odo.</td></tr>
                    <?php else: ?>
                        <?php $tot = 0; $tq = 0; foreach ($pagar_por_fornecedor as $r): $tot += (float)$r['valor']; $tq += (int)$r['qtd']; ?>
                            <tr>
                                <td><?= html_escape($r['nome']) ?></td>
                                <td><?= $dt($r['data_vencimento']) ?></td>
                                <td class="centro"><?= (int)$r['qtd'] ?></td>
                                <td class="num"><?= $moeda($r['valor']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2"><strong>Total</strong></td>
                        <td class="centro"><strong><?= !empty($pagar_por_fornecedor) ? $tq : 0 ?></strong></td>
                        <td class="num"><strong><?= $moeda(!empty($pagar_por_fornecedor) ? $tot : 0) ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="painel">
        <div class="painel-cabecalho">
            <h3>2. Contas a Receber por Cliente/Data</h3>
            <span class="badge info"><?= count($receber_por_cliente) ?> linha(s)</span>
        </div>
        <div class="tabela-wrap dash-scroll">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Cliente</th>
                        <th>Data</th>
                        <th class="centro">Qtd</th>
                        <th class="num">Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($receber_por_cliente)): ?>
                        <tr><td colspan="4" class="vazio">Sem dados no per&iacute;odo.</td></tr>
                    <?php else: ?>
                        <?php $tot = 0; $tq = 0; foreach ($receber_por_cliente as $r): $tot += (float)$r['valor']; $tq += (int)$r['qtd']; ?>
                            <tr>
                                <td><?= html_escape($r['nome']) ?></td>
                                <td><?= $dt($r['data_vencimento']) ?></td>
                                <td class="centro"><?= (int)$r['qtd'] ?></td>
                                <td class="num"><?= $moeda($r['valor']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2"><strong>Total</strong></td>
                        <td class="centro"><strong><?= !empty($receber_por_cliente) ? $tq : 0 ?></strong></td>
                        <td class="num"><strong><?= $moeda(!empty($receber_por_cliente) ? $tot : 0) ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<div class="dash-grid" style="margin-top:16px;">
    <div class="painel">
        <div class="painel-cabecalho">
            <h3>3. Or&ccedil;amentos (m&ecirc;s) - Posi&ccedil;&atilde;o/Valor</h3>
            <span class="badge info"><?= count($orcamentos_resumo) ?> situa&ccedil;&atilde;o(&otilde;es)</span>
        </div>
        <div class="tabela-wrap dash-scroll">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Posi&ccedil;&atilde;o (Situa&ccedil;&atilde;o)</th>
                        <th class="centro">Qtd</th>
                        <th class="num">Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orcamentos_resumo)): ?>
                        <tr><td colspan="3" class="vazio">Sem or&ccedil;amentos no per&iacute;odo.</td></tr>
                    <?php else: ?>
                        <?php $tq=0; $tv=0; foreach ($orcamentos_resumo as $r): $tq += (int)$r['qtd']; $tv += (float)$r['valor']; ?>
                            <tr>
                                <td><?= html_escape($r['situacao_nome']) ?></td>
                                <td class="centro"><?= (int)$r['qtd'] ?></td>
                                <td class="num"><?= $moeda($r['valor']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td><strong>Total</strong></td>
                        <td class="centro"><strong><?= !empty($orcamentos_resumo) ? $tq : 0 ?></strong></td>
                        <td class="num"><strong><?= $moeda(!empty($orcamentos_resumo) ? $tv : 0) ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="painel">
        <div class="painel-cabecalho">
            <h3>4. Compras (m&ecirc;s) - Posi&ccedil;&atilde;o/Valor</h3>
            <span class="badge info"><?= count($compras_resumo) ?> situa&ccedil;&atilde;o(&otilde;es)</span>
        </div>
        <div class="tabela-wrap dash-scroll">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Posi&ccedil;&atilde;o (Situa&ccedil;&atilde;o)</th>
                        <th class="centro">Qtd</th>
                        <th class="num">Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($compras_resumo)): ?>
                        <tr><td colspan="3" class="vazio">Sem compras no per&iacute;odo.</td></tr>
                    <?php else: ?>
                        <?php $tq=0; $tv=0; foreach ($compras_resumo as $r): $tq += (int)$r['qtd']; $tv += (float)$r['valor']; ?>
                            <tr>
                                <td><?= html_escape(ucfirst((string)$r['situacao'])) ?></td>
                                <td class="centro"><?= (int)$r['qtd'] ?></td>
                                <td class="num"><?= $moeda($r['valor']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td><strong>Total</strong></td>
                        <td class="centro"><strong><?= !empty($compras_resumo) ? $tq : 0 ?></strong></td>
                        <td class="num"><strong><?= $moeda(!empty($compras_resumo) ? $tv : 0) ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<style>
.dash-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
.dash-filtro-label {
    font-size: 12px;
    font-weight: 700;
    color: #0b3d6b;
    text-transform: uppercase;
    letter-spacing: .5px;
}
.dash-scroll { max-height: 173px; overflow:auto; scrollbar-gutter: stable; }
.dash-scroll .tabela { font-size: 12px; }
.dash-scroll .tabela th,
.dash-scroll .tabela td { padding: 6px 8px; font-size: 12px; }
.dash-scroll .tabela tfoot td {
    position: sticky;
    bottom: 0;
    background: #f3f6fa;
    z-index: 2;
    box-shadow: 0 -1px 0 #d9e2ef;
}
.cartoes .cartao .rotulo { font-size: 12px; }
.cartoes .cartao .valor { font-size: 24px; }
.cartoes .cartao .detalhe { font-size: 12px; }
@media (max-width: 1100px) { .dash-grid { grid-template-columns:1fr; } }
</style>

<script>
(function () {
    function ajustarTabelasDashboard() {
        var areas = document.querySelectorAll('.dash-scroll');

        for (var i = 0; i < areas.length; i++) {
            var area = areas[i];
            var tabela = area.querySelector('table');

            if ( ! tabela) { continue; }

            var corpo = tabela.tBodies[0];
            var linhas = corpo ? corpo.rows : [];
            var visiveis = Math.min(4, linhas.length);
            var altura = (tabela.tHead ? tabela.tHead.offsetHeight : 0)
                + (tabela.tFoot ? tabela.tFoot.offsetHeight : 0);

            for (var j = 0; j < visiveis; j++) {
                altura += linhas[j].offsetHeight;
            }

            if (altura > 0) {
                area.style.maxHeight = altura + 'px';

                // Compensa a barra de rolagem horizontal, quando existir,
                // para nao reduzir a area util das 4 linhas visiveis.
                var barraHorizontal = area.offsetHeight - area.clientHeight;
                if (barraHorizontal > 0) {
                    area.style.maxHeight = (altura + barraHorizontal) + 'px';
                }
            }
        }
    }

    var agendado = false;

    function agendarAjuste() {
        if (agendado) { return; }
        agendado = true;

        var executar = function () {
            agendado = false;
            ajustarTabelasDashboard();
        };

        if (window.requestAnimationFrame) {
            window.requestAnimationFrame(executar);
        } else {
            window.setTimeout(executar, 16);
        }
    }

    ajustarTabelasDashboard();
    window.addEventListener('resize', agendarAjuste);
    window.addEventListener('load', ajustarTabelasDashboard);

    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(ajustarTabelasDashboard);
    }
})();
</script>
