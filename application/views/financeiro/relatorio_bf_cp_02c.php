<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
 * Agrupamento do Access: Mês/Ano (GroupHeader + GroupFooter). O total do mês
 * é exibido após as linhas do grupo, seguido do total geral no rodapé.
 */
$grupos = array();
$totais = array('PRINCIPAL' => 0, 'TAXAS' => 0, 'LIQUIDO' => 0);
foreach ($registros as $r) {
    $mes = (string) $r['MES_ANO'];
    if (! isset($grupos[$mes])) {
        $grupos[$mes] = array('mes' => $mes, 'linhas' => array(), 'PRINCIPAL' => 0, 'TAXAS' => 0, 'LIQUIDO' => 0);
    }
    $grupos[$mes]['linhas'][] = $r;
    foreach ($totais as $campo => $valor) {
        $grupos[$mes][$campo] += (float) $r[$campo];
        $totais[$campo] += (float) $r[$campo];
    }
}
?>
<div class="content-page">



    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body filtro-bloco">
                    <form method="get" action="<?= site_url('financeiro/relatorio_bf_cp_02c') ?>" class="filtros">
                        <input type="hidden" name="filtrar" value="1">
                        <div class="filtros-linha">
                            <label class="campo">Mês/Ano<select name="mesano">
                                    <option value="">Mês/Ano</option>
                                    <?php
                                    $now = new DateTime();
                                    for ($i = 0; $i < 12; $i++) {
                                        $data = clone $now;
                                        $data->modify('-' . $i . ' months');
                                        $mes_ano = $data->format('m/Y');
                                        $selected = ($mesano === $mes_ano) ? 'selected' : '';
                                        echo '<option value="' . $mes_ano . '" ' . $selected . '>' . $data->format('m/Y') . '</option>';
                                    }
                                    ?>
                                </select></label>
                        </div>
                        <div class="barra-botoes">
                            <button type="submit" class="botao secundario">Filtrar</button>
                            <a class="botao secundario" href="<?= site_url('financeiro/relatorio_bf_cp_02c') ?>">Limpar</a>
                            <span class="espaco-botoes" aria-hidden="true"></span>
                            <button type="button" class="botao" onclick="window.print()">Imprimir Relatório</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body resultado-bloco">
                    <?= $this->load->view('financeiro/_relatorio_cabecalho', array('de' => isset($de) ? $de : '', 'ate' => isset($ate) ? $ate : '', 'rel_subtitulo' => $titulo, 'rel_direita' => 'Contas PAGAS por Centro de Custos'), TRUE) ?>
                    <div class="tabela-wrap resultado-scroll">
                        <table class="tabela moldura-print">
                            <thead>
                                <tr>
                                    <th>Centro de Custo</th>
                                    <th class="num">Valor Bruto</th>
                                    <th class="num">Taxas e Descontos</th>
                                    <th class="num">Valor Pago</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($registros)): ?>
                                    <tr><td colspan="4" class="vazio"><?= ! empty($filtrado) ? 'Nenhum registro encontrado para os filtros informados.' : 'Utilize os filtros acima e clique em Filtrar para exibir os resultados.' ?></td></tr>
                                <?php else: ?>
                                    <?php foreach ($grupos as $g): ?>
                                        <tr class="grupo-total">
                                            <td colspan="4"><strong>Mês/Ano : <?= html_escape($g['mes']) ?></strong></td>
                                        </tr>
                                        <?php foreach ($g['linhas'] as $r): ?>
                                            <tr>
                                                <td><?= html_escape(! empty($r['CC']) ? $r['CC'] : 'Não Informado') ?></td>
                                                <td class="num"><?= moeda_br($r['PRINCIPAL']) ?></td>
                                                <td class="num"><?= moeda_br($r['TAXAS']) ?></td>
                                                <td class="num"><strong><?= moeda_br($r['LIQUIDO']) ?></strong></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <tr class="grupo-total">
                                            <td><strong>Total do Mês: <?= html_escape($g['mes']) ?> ........:</strong></td>
                                            <td class="num"><strong><?= moeda_br($g['PRINCIPAL']) ?></strong></td>
                                            <td class="num"><strong><?= moeda_br($g['TAXAS']) ?></strong></td>
                                            <td class="num"><strong><?= moeda_br($g['LIQUIDO']) ?></strong></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                            <?php if (! empty($registros)): ?>
                                <tfoot>
                                    <tr class="grupo-total">
                                        <td><strong>Total Geral</strong></td>
                                        <td class="num"><strong><?= moeda_br($totais['PRINCIPAL']) ?></strong></td>
                                        <td class="num"><strong><?= moeda_br($totais['TAXAS']) ?></strong></td>
                                        <td class="num"><strong><?= moeda_br($totais['LIQUIDO']) ?></strong></td>
                                    </tr>
                                </tfoot>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
