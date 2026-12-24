<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$total_geral = 0;
$total_dia   = 0;
$total_for   = 0;
?>
<div class="content-page">


    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body filtro-bloco">
                    <form method="get" action="<?= site_url('financeiro/relatorio_pedido_compra_f_02') ?>" class="filtros">
                        <input type="hidden" name="filtrar" value="1">
                        <div class="filtros-linha">
                            <label class="campo">Data Início<input type="date" name="de" value="<?= html_escape($de) ?>"></label>
                            <label class="campo">Data Fim<input type="date" name="ate" value="<?= html_escape($ate) ?>"></label>
                        </div>
                        <div class="barra-botoes">
                            <button type="submit" class="botao secundario">Filtrar</button>
                            <a class="botao secundario" href="<?= site_url('financeiro/relatorio_pedido_compra_f_02') ?>">Limpar</a>
                            <span class="espaco-botoes" aria-hidden="true"></span>
                            <button type="button" class="botao" onclick="window.print()">Imprimir Relatório</button>
                        </div>
                    </form>
                </div>
                <div class="panel-body resultado-bloco">
                    <?= $this->load->view('financeiro/_relatorio_cabecalho', array(
                        'de' => $de,
                        'ate' => $ate,
                        'rel_sem_periodo' => true,
                        'rel_subtitulo' => $titulo,
                    ), TRUE) ?>
                    <div class="tabela-wrap resultado-scroll">
                        <table class="tabela moldura-print">
                            <thead>
                                <tr>
                                    <th>Fornecedor</th>
                                    <th style="width:95px">Data</th>
                                    <th>Discriminação do Produto</th>
                                    <th style="width:70px">Unidade</th>
                                    <th style="width:70px">Qtde</th>
                                    <th class="num" style="width:105px">Vlr Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($registros)): ?>
                                    <tr><td colspan="6" class="vazio"><?= ! empty($filtrado) ? 'Nenhum registro encontrado para os filtros informados.' : 'Utilize os filtros acima e clique em Filtrar para exibir os resultados.' ?></td></tr>
                                <?php else: ?>
                                    <?php $indice = 0; $total = count($registros); ?>
                                    <?php foreach ($registros as $r): ?>
                                        <?php
                                        $proximo = ($indice + 1 < $total) ? $registros[$indice + 1] : null;
                                        $valor   = (float) ($r['TOTGER2'] ?? 0);
                                        $total_for   += $valor;
                                        $total_dia   += $valor;
                                        $total_geral += $valor;
                                        ?>
                                        <tr>
                                            <td><?= html_escape($r['NOMFOR'] ? $r['NOMFOR'] : '—') ?></td>
                                            <td><?= data_br($r['DATA']) ?></td>
                                            <td><?= html_escape($r['DES_PROD'] ? $r['DES_PROD'] : '—') ?></td>
                                            <td class="centro"><?= html_escape($r['UNI_PROD'] ? $r['UNI_PROD'] : '—') ?></td>
                                            <td class="centro"><?= (int) ($r['QTDE2'] ?? 0) ?></td>
                                            <td class="num"><strong><?= moeda_br($valor) ?></strong></td>
                                        </tr>
                                        <?php if ($proximo === null || $proximo['DATA'] !== $r['DATA']): ?>
                                            <tr class="grupo-total">
                                                <td colspan="2"></td>
                                                <td colspan="3" class="num"><strong>Total do dia .... : <?= data_br($r['DATA']) ?></strong></td>
                                                <td class="num"><strong><?= moeda_br($total_dia) ?></strong></td>
                                            </tr>
                                            <?php $total_dia = 0; ?>
                                        <?php endif; ?>
                                        <?php if ($proximo === null || $proximo['NOMFOR'] !== $r['NOMFOR']): ?>
                                            <tr class="grupo-total">
                                                <td colspan="4"></td>
                                                <td class="num"><strong>Total do Fornecedor: <?= html_escape($r['NOMFOR'] ? $r['NOMFOR'] : '—') ?></strong></td>
                                                <td class="num"><strong><?= moeda_br($total_for) ?></strong></td>
                                            </tr>
                                            <?php $total_for = 0; ?>
                                        <?php endif; ?>
                                        <?php $indice++; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                            <?php if ( ! empty($registros)): ?>
                                <tfoot>
                                    <tr class="grupo-total">
                                        <th colspan="5" class="num">Total Geral de Todos os Pedidos ......</th>
                                        <th class="num"><?= moeda_br($total_geral) ?></th>
                                    </tr>
                                </tfoot>
                            <?php endif; ?>
                        </table>
                    </div>
                    <div class="rel-rodape">Emitido em <?= date('d/m/Y') ?></div>
                </div>
            </div>
        </div>
    </div>
</div>
