<?php
defined('BASEPATH') OR exit('No direct script access allowed');
?>
<div class="content-page">



    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body filtro-bloco">
                    <form method="get" action="<?= site_url('financeiro/relatorio_bf_cr_01r') ?>" class="filtros">
                        <input type="hidden" name="filtrar" value="1">
                        <div class="filtros-linha">
                            <label class="campo">Cliente<select name="cli">
                                    <option value="">Cliente</option>
                                    <?php foreach ($clientes as $c): ?>
                                        <option value="<?= $c['codigo'] ?>" <?= $cli === $c['codigo'] ? 'selected' : '' ?>>
                                            <?= html_escape($c['nome']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select></label>
                            <label class="campo">Nome do Cliente<input type="text" name="nom" value="<?= html_escape($nom ?? '') ?>"></label>
                            <label class="campo">Data Início<input type="date" name="de" value="<?= html_escape($de) ?>"></label>
                            <label class="campo">Data Fim<input type="date" name="ate" value="<?= html_escape($ate) ?>"></label>
                        </div>
                        <div class="barra-botoes">
                            <button type="submit" class="botao secundario">Filtrar</button>
                            <a class="botao secundario" href="<?= site_url('financeiro/relatorio_bf_cr_01r') ?>">Limpar</a>
                            <span class="espaco-botoes" aria-hidden="true"></span>
                            <button type="button" class="botao" onclick="window.print()">Imprimir Relatório</button>
                        </div>
                    </form>
                </div>
                <div class="panel-body resultado-bloco">
                    <?= $this->load->view('financeiro/_relatorio_cabecalho', array('de' => $de, 'ate' => $ate, 'rel_subtitulo' => $titulo, 'rel_direita' => 'Notas Fiscais Emitidas A RECEBER'), TRUE) ?>
                    <?php
                    // O Access não tem rodapé de grupo neste relatório (só o total geral).
                    $campos_moeda = array('VALOR1', 'VDESP', 'VISS', 'VLIQ1');
                    $soma_geral   = array_fill_keys($campos_moeda, 0);
                    foreach ((array) $registros as $r) {
                        foreach ($campos_moeda as $campo) {
                            $soma_geral[$campo] += isset($r[$campo]) ? (float) $r[$campo] : 0;
                        }
                    }

                    $txt = function ($valor, $vazio = '-') {
                        return html_escape($valor !== NULL && $valor !== '' ? $valor : $vazio);
                    };
                    $linha_total = function ($rotulo, $valores) use ($campos_moeda) {
                        echo '<tr class="grupo-total">';
                        echo '<td colspan="4"><strong>' . html_escape($rotulo) . '</strong></td>';
                        foreach ($campos_moeda as $campo) {
                            echo '<td class="num"><strong>' . moeda_br($valores[$campo]) . '</strong></td>';
                        }
                        echo '</tr>';
                    };
                    ?>
                    <div class="tabela-wrap resultado-scroll">
                        <table class="tabela moldura-print">
                            <thead>
                                <tr>
                                    <th>Nº da N.F</th>
                                    <th>Cliente</th>
                                    <th>Emissão</th>
                                    <th>Vencimento</th>
                                    <th class="num">Valor Bruto</th>
                                    <th class="num">Desconto</th>
                                    <th class="num">Valor ISS</th>
                                    <th class="num">Valor Liquido</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($registros)): ?>
                                    <tr><td colspan="8" class="vazio"><?= ! empty($filtrado) ? 'Nenhum registro encontrado para os filtros informados.' : 'Utilize os filtros acima e clique em Filtrar para exibir os resultados.' ?></td></tr>
                                <?php else: ?>
                                    <?php foreach ($registros as $r): ?>
                                        <tr>
                                            <td class="centro"><?= $txt($r['NUM_NOTA_FISCAL']) ?></td>
                                            <td><?= $txt($r['NOMCLI'], 'Sem cliente') ?></td>
                                            <td><?= data_br($r['DATAEMI']) ?></td>
                                            <td><?= data_br($r['DATAVENC']) ?></td>
                                            <td class="num"><?= moeda_br($r['VALOR1']) ?></td>
                                            <td class="num"><?= moeda_br($r['VDESP']) ?></td>
                                            <td class="num"><?= moeda_br($r['VISS']) ?></td>
                                            <td class="num"><strong><?= moeda_br($r['VLIQ1']) ?></strong></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                            <?php if ( ! empty($registros)): ?>
                                <tfoot>
                                    <?php $linha_total('Total Geral.....:', $soma_geral); ?>
                                </tfoot>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
