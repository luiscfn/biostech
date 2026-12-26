<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$geral = array('V_BRUTO' => 0, 'DESC' => 0, 'VLIQ' => 0);
?>
<div class="content-page">


    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body filtro-bloco">
                    <form method="get" action="<?= site_url('financeiro/relatorio_a04_02') ?>" class="filtros">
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
                        </div>
                        <div class="barra-botoes">
                            <button type="submit" class="botao secundario">Filtrar</button>
                            <a class="botao secundario" href="<?= site_url('financeiro/relatorio_a04_02') ?>">Limpar</a>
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
                                <?php if (empty($registros)): ?>
                                    <tr><td colspan="4" class="vazio"><?= ! empty($filtrado) ? 'Nenhum registro encontrado para os filtros informados.' : 'Utilize os filtros acima e clique em Filtrar para exibir os resultados.' ?></td></tr>
                                <?php else: ?>
                                    <?php foreach ($registros as $r): ?>
                                        <?php
                                        $geral['V_BRUTO'] += (float) ($r['V_BRUTO'] ?? 0);
                                        $geral['DESC'] += (float) ($r['DESC'] ?? 0);
                                        $geral['VLIQ'] += (float) ($r['VLIQ'] ?? 0);
                                        ?>
                                        <tr>
                                            <td><?= html_escape($r['TIPOG2'] ? $r['TIPOG2'] : '—') ?></td>
                                            <td class="num"><?= moeda_br($r['V_BRUTO'] ?? 0) ?></td>
                                            <td class="num"><?= moeda_br($r['DESC'] ?? 0) ?></td>
                                            <td class="num"><strong><?= moeda_br($r['VLIQ'] ?? 0) ?></strong></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                            <tfoot>
                                <tr class="grupo-total">
                                    <th class="num">Total..... :</th>
                                    <th class="num"><?= moeda_br($geral['V_BRUTO']) ?></th>
                                    <th class="num"><?= moeda_br($geral['DESC']) ?></th>
                                    <th class="num"><?= moeda_br($geral['VLIQ']) ?></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div class="rel-rodape">Emitido em <?= date('d/m/Y') ?></div>
                </div>
            </div>
        </div>
    </div>
</div>
