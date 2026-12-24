<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$total_geral = 0;
foreach ($registros as $r) {
    $total_geral += (float) $r['V_PRINC'];
}
?>
<div class="content-page">



    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body filtro-bloco">
                    <form method="get" action="<?= site_url('financeiro/relatorio_bf_cp_02d') ?>" class="filtros">
                        <input type="hidden" name="filtrar" value="1">
                        <div class="filtros-linha">
                            <label class="campo">Data Início<input type="date" name="de" value="<?= html_escape($de) ?>"></label>
                            <label class="campo">Data Fim<input type="date" name="ate" value="<?= html_escape($ate) ?>"></label>
                        </div>
                        <div class="barra-botoes">
                            <button type="submit" class="botao secundario">Filtrar</button>
                            <a class="botao secundario" href="<?= site_url('financeiro/relatorio_bf_cp_02d') ?>">Limpar</a>
                            <span class="espaco-botoes" aria-hidden="true"></span>
                            <button type="button" class="botao" onclick="window.print()">Imprimir Relatório</button>
                        </div>
                    </form>
                </div>
                <div class="panel-body resultado-bloco">
                    <?= $this->load->view('financeiro/_relatorio_cabecalho', array('de' => isset($de) ? $de : '', 'ate' => isset($ate) ? $ate : '', 'rel_subtitulo' => $titulo, 'rel_direita' => 'Contas A PAGAR por Centro de Custos'), TRUE) ?>
                    <div class="tabela-wrap resultado-scroll">
                        <table class="tabela moldura-print">
                            <thead>
                                <tr>
                                    <th>Centro de Custo</th>
                                    <th class="num">Valor Bruto</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($registros)): ?>
                                    <tr><td colspan="2" class="vazio"><?= ! empty($filtrado) ? 'Nenhum registro encontrado para os filtros informados.' : 'Utilize os filtros acima e clique em Filtrar para exibir os resultados.' ?></td></tr>
                                <?php else: ?>
                                    <?php foreach ($registros as $r): ?>
                                        <tr>
                                            <td><?= html_escape(! empty($r['NOME_CUSTO']) ? $r['NOME_CUSTO'] : 'Não Informado') ?></td>
                                            <td class="num"><?= moeda_br($r['V_PRINC']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                            <?php if (! empty($registros)): ?>
                                <tfoot>
                                    <tr class="grupo-total">
                                        <td><strong>Total Geral</strong></td>
                                        <td class="num"><strong><?= moeda_br($total_geral) ?></strong></td>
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
