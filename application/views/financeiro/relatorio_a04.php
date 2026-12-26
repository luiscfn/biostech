<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$formato_moeda = array('V_BRUTO', 'DESC', 'VLIQ');
$geral = array_fill_keys($formato_moeda, 0);
?>
<div class="content-page">


    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body filtro-bloco">
                    <form method="get" action="<?= site_url('financeiro/relatorio_a04') ?>" class="filtros">
                        <input type="hidden" name="filtrar" value="1">
                        <div class="filtros-linha">
                            <label class="campo">Data Início<input type="date" name="de" value="<?= html_escape(isset($de) ? $de : '') ?>"></label>
                            <label class="campo">Data Fim<input type="date" name="ate" value="<?= html_escape(isset($ate) ? $ate : '') ?>"></label>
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
                            <label class="campo-radio"><input type="radio" name="analitico" value="1" <?= ($analitico == 1) ? 'checked' : '' ?>> Analítico</label>
                            <label class="campo-radio"><input type="radio" name="analitico" value="0" <?= ($analitico == 0) ? 'checked' : '' ?>> Sintético</label>
                        </div>
                        <div class="barra-botoes">
                            <button type="submit" class="botao secundario">Filtrar</button>
                            <a class="botao secundario" href="<?= site_url('financeiro/relatorio_a04') ?>">Limpar</a>
                            <span class="espaco-botoes" aria-hidden="true"></span>
                            <button type="button" class="botao" onclick="window.print()">Imprimir Relatório</button>
                        </div>
                    </form>
                </div>
                <div class="panel-body resultado-bloco">
                    <?= $this->load->view('financeiro/_relatorio_cabecalho', array(
                        'de' => isset($de) ? $de : '',
                        'ate' => isset($ate) ? $ate : '',
                        'rel_subtitulo' => $titulo,
                    ), TRUE) ?>
                    <div class="tabela-wrap resultado-scroll">
                        <?php if (empty($registros)): ?>
                            <p class="vazio" style="padding:18px 12px;"><?= ! empty($filtrado) ? 'Nenhum registro encontrado para os filtros informados.' : 'Utilize os filtros acima e clique em Filtrar para exibir os resultados.' ?></p>
                        <?php elseif ($analitico == 1): ?>
                            <table class="tabela moldura-print">
                                <thead>
                                    <tr>
                                        <th>Equipamento</th>
                                        <th style="width:95px">Data</th>
                                        <th style="width:90px">Nº C.R</th>
                                        <th style="width:110px">O.S / C.T</th>
                                        <th class="num" style="width:110px">Bruto</th>
                                        <th class="num" style="width:110px">Desconto</th>
                                        <th class="num" style="width:110px">Líquido</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $tipo_atual = null;
                                    $grupo = array_fill_keys($formato_moeda, 0);
                                    $ultimo = count($registros) - 1;
                                    foreach ($registros as $i => $r):
                                        if ($r['TIPOG2'] !== $tipo_atual):
                                            if ($tipo_atual !== null): ?>
                                                <tr class="grupo-total">
                                                    <td colspan="4" class="num"><strong>Total Tipo de Equipamento: <?= html_escape($tipo_atual) ?></strong></td>
                                                    <td class="num"><strong><?= moeda_br($grupo['V_BRUTO']) ?></strong></td>
                                                    <td class="num"><strong><?= moeda_br($grupo['DESC']) ?></strong></td>
                                                    <td class="num"><strong><?= moeda_br($grupo['VLIQ']) ?></strong></td>
                                                </tr>
                                            <?php endif;
                                            $grupo = array_fill_keys($formato_moeda, 0);
                                            $tipo_atual = $r['TIPOG2'];
                                            ?>
                                            <tr class="grupo-cabecalho">
                                                <td colspan="7"><strong>Tipo de Equipamento : <?= html_escape($tipo_atual ? $tipo_atual : '—') ?></strong></td>
                                            </tr>
                                        <?php endif; ?>
                                        <tr>
                                            <td><?= html_escape($r['DES_EQUIP'] ? $r['DES_EQUIP'] : '—') ?></td>
                                            <td><?= data_br($r['DATA']) ?></td>
                                            <td class="centro"><?= (int) $r['CODIGO'] ?></td>
                                            <td><?= html_escape($r['NUM_OS'] ? $r['NUM_OS'] : '—') ?></td>
                                            <td class="num"><?= moeda_br($r['V_BRUTO'] ?? 0) ?></td>
                                            <td class="num"><?= moeda_br($r['DESC'] ?? 0) ?></td>
                                            <td class="num"><strong><?= moeda_br($r['VLIQ'] ?? 0) ?></strong></td>
                                        </tr>
                                        <?php
                                        foreach ($formato_moeda as $m) {
                                            $grupo[$m] += (float) ($r[$m] ?? 0);
                                            $geral[$m] += (float) ($r[$m] ?? 0);
                                        }
                                        if ($i === $ultimo): ?>
                                            <tr class="grupo-total">
                                                <td colspan="4" class="num"><strong>Total Tipo de Equipamento: <?= html_escape($tipo_atual) ?></strong></td>
                                                <td class="num"><strong><?= moeda_br($grupo['V_BRUTO']) ?></strong></td>
                                                <td class="num"><strong><?= moeda_br($grupo['DESC']) ?></strong></td>
                                                <td class="num"><strong><?= moeda_br($grupo['VLIQ']) ?></strong></td>
                                            </tr>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="grupo-total">
                                        <th colspan="4" class="num">Total Geral :</th>
                                        <th class="num"><?= moeda_br($geral['V_BRUTO']) ?></th>
                                        <th class="num"><?= moeda_br($geral['DESC']) ?></th>
                                        <th class="num"><?= moeda_br($geral['VLIQ']) ?></th>
                                    </tr>
                                </tfoot>
                            </table>
                        <?php else: ?>
                            <table class="tabela moldura-print">
                                <thead>
                                    <tr>
                                        <th>Tipo</th>
                                        <th class="num" style="width:140px">Valor Bruto</th>
                                        <th class="num" style="width:140px">Desconto</th>
                                        <th class="num" style="width:140px">Valor Líquido</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $tipo_atual = null;
                                    $grupo = array_fill_keys($formato_moeda, 0);
                                    $ultimo = count($registros) - 1;
                                    foreach ($registros as $i => $r):
                                        $novo = ($r['TIPOG2'] !== $tipo_atual);
                                        if ($novo && $tipo_atual !== null): ?>
                                            <tr class="grupo-total">
                                                <td class="num"><strong>Total Tipo de Equipamento: <?= html_escape($tipo_atual) ?></strong></td>
                                                <td class="num"><strong><?= moeda_br($grupo['V_BRUTO']) ?></strong></td>
                                                <td class="num"><strong><?= moeda_br($grupo['DESC']) ?></strong></td>
                                                <td class="num"><strong><?= moeda_br($grupo['VLIQ']) ?></strong></td>
                                            </tr>
                                        <?php endif;
                                        if ($novo) {
                                            $tipo_atual = $r['TIPOG2'];
                                            $grupo = array_fill_keys($formato_moeda, 0);
                                        }
                                        foreach ($formato_moeda as $m) {
                                            $grupo[$m] += (float) ($r[$m] ?? 0);
                                            $geral[$m] += (float) ($r[$m] ?? 0);
                                        }
                                        if ($i === $ultimo): ?>
                                            <tr class="grupo-total">
                                                <td class="num"><strong>Total Tipo de Equipamento: <?= html_escape($tipo_atual) ?></strong></td>
                                                <td class="num"><strong><?= moeda_br($grupo['V_BRUTO']) ?></strong></td>
                                                <td class="num"><strong><?= moeda_br($grupo['DESC']) ?></strong></td>
                                                <td class="num"><strong><?= moeda_br($grupo['VLIQ']) ?></strong></td>
                                            </tr>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="grupo-total">
                                        <th class="num">Total Geral :</th>
                                        <th class="num"><?= moeda_br($geral['V_BRUTO']) ?></th>
                                        <th class="num"><?= moeda_br($geral['DESC']) ?></th>
                                        <th class="num"><?= moeda_br($geral['VLIQ']) ?></th>
                                    </tr>
                                </tfoot>
                            </table>
                        <?php endif; ?>
                    </div>
                    <div class="rel-rodape">Emitido em <?= date('d/m/Y') ?></div>
                </div>
            </div>
        </div>
    </div>
</div>
