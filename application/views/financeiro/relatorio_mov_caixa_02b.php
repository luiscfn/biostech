<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$total_geral = 0;
$total_setor = 0;
$datas       = array();
?>
<div class="content-page">


    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body filtro-bloco">
                    <form method="get" action="<?= site_url('financeiro/relatorio_mov_caixa_02b') ?>" class="filtros">
                        <input type="hidden" name="filtrar" value="1">
                        <div class="filtros-linha">
                            <label class="campo">Data Início<input type="date" name="de" value="<?= html_escape($de) ?>"></label>
                            <label class="campo">Data Fim<input type="date" name="ate" value="<?= html_escape($ate) ?>"></label>
                        </div>
                        <div class="barra-botoes">
                            <button type="submit" class="botao secundario">Filtrar</button>
                            <a class="botao secundario" href="<?= site_url('financeiro/relatorio_mov_caixa_02b') ?>">Limpar</a>
                            <span class="espaco-botoes" aria-hidden="true"></span>
                            <button type="button" class="botao" onclick="window.print()">Imprimir Relatório</button>
                        </div>
                    </form>
                </div>
                <div class="panel-body resultado-bloco">
                    <?= $this->load->view('financeiro/_relatorio_cabecalho', array(
                        'de' => $de,
                        'ate' => $ate,
                        'rel_subtitulo' => $titulo,
                        'rel_direita' => 'O.S fechadas com Valores Transferidos para o Caixa Diário',
                    ), TRUE) ?>
                    <div class="tabela-wrap resultado-scroll">
                        <table class="tabela moldura-print">
                            <thead>
                                <tr>
                                    <th>Setor da Receita</th>
                                    <th style="width:95px">Data</th>
                                    <th>Histórico</th>
                                    <th class="num" style="width:120px">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($registros)): ?>
                                    <tr><td colspan="4" class="vazio"><?= ! empty($filtrado) ? 'Nenhum registro encontrado para os filtros informados.' : 'Utilize os filtros acima e clique em Filtrar para exibir os resultados.' ?></td></tr>
                                <?php else: ?>
                                    <?php $anterior = null; $indice = 0; $total = count($registros); ?>
                                    <?php foreach ($registros as $r): ?>
                                        <?php
                                        $proximo = ($indice + 1 < $total) ? $registros[$indice + 1] : null;
                                        $valor   = (float) ($r['TOTENT'] ?? $r['VALOR_ENTRADA1'] ?? $r['valor'] ?? 0);
                                        $total_setor += $valor;
                                        $total_geral += $valor;
                                        $datas[] = $r['DATA'];
                                        ?>
                                        <tr>
                                            <td><?= ($anterior !== null && $anterior['SETOR'] === $r['SETOR']) ? '' : html_escape($r['NOMSETOR'] ? $r['NOMSETOR'] : '—') ?></td>
                                            <td><?= data_br($r['DATA']) ?></td>
                                            <td><?= html_escape($r['HISTÓRICO'] ? substr($r['HISTÓRICO'], 0, 80) : '—') ?></td>
                                            <td class="num"><?= moeda_br($valor) ?></td>
                                        </tr>
                                        <?php if ($proximo === null || $proximo['SETOR'] !== $r['SETOR']): ?>
                                            <tr class="grupo-total">
                                                <td colspan="2"></td>
                                                <td class="num"><strong>Total do Setor: <?= html_escape($r['NOMSETOR'] ? $r['NOMSETOR'] : '—') ?></strong></td>
                                                <td class="num"><strong><?= moeda_br($total_setor) ?></strong></td>
                                            </tr>
                                            <?php $total_setor = 0; ?>
                                        <?php endif; ?>
                                        <?php $anterior = $r; $indice++; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                            <?php if ( ! empty($registros)): ?>
                                <tfoot>
                                    <tr class="grupo-total">
                                        <td colspan="2"></td>
                                        <td class="num">
                                            <strong>Total Geral de <?= data_br(min($datas)) ?> até <?= data_br(max($datas)) ?></strong>
                                        </td>
                                        <td class="num"><strong><?= moeda_br($total_geral) ?></strong></td>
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
