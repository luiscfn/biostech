<?php
defined('BASEPATH') OR exit('No direct script access allowed');
?>
<div class="content-page">



    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body filtro-bloco">
                    <form method="get" action="<?= site_url('financeiro/relatorio_bf_cr_01c') ?>" class="filtros">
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
                            <a class="botao secundario" href="<?= site_url('financeiro/relatorio_bf_cr_01c') ?>">Limpar</a>
                            <span class="espaco-botoes" aria-hidden="true"></span>
                            <button type="button" class="botao" onclick="window.print()">Imprimir Relatório</button>
                        </div>
                    </form>
                </div>
                <div class="panel-body resultado-bloco">
                    <?= $this->load->view('financeiro/_relatorio_cabecalho', array('de' => $de, 'ate' => $ate, 'rel_subtitulo' => $titulo, 'rel_direita' => 'Notas Fiscais Emitidas RECEBIDAS'), TRUE) ?>
                    <?php
                    // Quebras do Access: DATAEMI, NUM_NOTA_FISCAL (com rodapé de grupo) e NOMCLI.
                    $quebras      = array('DATAEMI', 'NUM_NOTA_FISCAL', 'NOMCLI');
                    $nivel_total  = 1;
                    $rotulo_total = 'Total da N.F';
                    $campos_moeda = array('VALOR', 'VDESP', 'VISS', 'VLIQ1');
                    $soma_grupo   = array_fill_keys($campos_moeda, 0);
                    $soma_geral   = array_fill_keys($campos_moeda, 0);
                    $chave_grupo  = NULL;
                    $rotulo_anterior = '';

                    $txt = function ($valor, $vazio = '-') {
                        return html_escape($valor !== NULL && $valor !== '' ? $valor : $vazio);
                    };
                    $linha_total = function ($rotulo, $valores) use ($campos_moeda) {
                        echo '<tr class="grupo-total">';
                        echo '<td colspan="5"><strong>' . html_escape($rotulo) . '</strong></td>';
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
                                    <th>Pagamento</th>
                                    <th class="num">Valor Bruto</th>
                                    <th class="num">Desconto</th>
                                    <th class="num">Valor ISS</th>
                                    <th class="num">Valor Liquido</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($registros)): ?>
                                    <tr><td colspan="9" class="vazio"><?= ! empty($filtrado) ? 'Nenhum registro encontrado para os filtros informados.' : 'Utilize os filtros acima e clique em Filtrar para exibir os resultados.' ?></td></tr>
                                <?php else: ?>
                                    <?php foreach ($registros as $r): ?>
                                        <?php
                                        $chave = '';
                                        for ($i = 0; $i <= $nivel_total; $i++) {
                                            $chave .= "\x1F" . (isset($r[$quebras[$i]]) ? (string) $r[$quebras[$i]] : '');
                                        }
                                        $total_anterior = NULL;
                                        if ($chave_grupo !== NULL && $chave !== $chave_grupo) {
                                            $total_anterior = $soma_grupo;
                                            $partes_grupo = explode("\x1F", $chave_grupo);
                                            $rotulo_anterior = $rotulo_total . ': ' . end($partes_grupo);
                                            $soma_grupo = array_fill_keys($campos_moeda, 0);
                                        }
                                        $chave_grupo = $chave;
                                        foreach ($campos_moeda as $campo) {
                                            $valor = isset($r[$campo]) ? (float) $r[$campo] : 0;
                                            $soma_grupo[$campo] += $valor;
                                            $soma_geral[$campo] += $valor;
                                        }
                                        ?>
                                        <?php if ($total_anterior !== NULL): ?>
                                            <?php $linha_total($rotulo_anterior, $total_anterior); ?>
                                        <?php endif; ?>
                                        <tr>
                                            <td class="centro"><?= $txt($r['NUM_NOTA_FISCAL']) ?></td>
                                            <td><?= $txt($r['NOMCLI'], 'Sem cliente') ?></td>
                                            <td><?= data_br($r['DATAEMI']) ?></td>
                                            <td><?= data_br($r['DATAVENC']) ?></td>
                                            <td><?= data_br($r['DATA_PAGTO']) ?></td>
                                            <td class="num"><?= moeda_br($r['VALOR']) ?></td>
                                            <td class="num"><?= moeda_br($r['VDESP']) ?></td>
                                            <td class="num"><?= moeda_br($r['VISS']) ?></td>
                                            <td class="num"><strong><?= moeda_br($r['VLIQ1']) ?></strong></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if ($chave_grupo !== NULL): ?>
                                        <?php $partes_grupo = explode("\x1F", $chave_grupo); $linha_total($rotulo_total . ': ' . end($partes_grupo), $soma_grupo); ?>
                                    <?php endif; ?>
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
