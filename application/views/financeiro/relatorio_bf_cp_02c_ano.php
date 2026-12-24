<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$totais = array('PRINCIPAL' => 0, 'TAXAS' => 0, 'LIQUIDO' => 0);
foreach ($registros as $r) {
    foreach ($totais as $campo => $valor) {
        $totais[$campo] += (float) $r[$campo];
    }
}
?>
<div class="content-page">


    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body filtro-bloco">
                    <div class="barra-botoes">
                        <button type="button" class="botao" onclick="window.print()">Imprimir Relatório</button>
                    </div>
                </div>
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
                                    <?php foreach ($registros as $r): ?>
                                        <tr>
                                            <td><?= html_escape(! empty($r['CC']) ? $r['CC'] : 'Não Informado') ?></td>
                                            <td class="num"><?= moeda_br($r['PRINCIPAL']) ?></td>
                                            <td class="num"><?= moeda_br($r['TAXAS']) ?></td>
                                            <td class="num"><strong><?= moeda_br($r['LIQUIDO']) ?></strong></td>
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
