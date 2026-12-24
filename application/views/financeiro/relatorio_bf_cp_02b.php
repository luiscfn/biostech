<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
 * Agrupamentos do Access: Centro de Custo (externo) > Data de Vencimento
 * (interno). Ambos possuem GroupFooter, então os subtotais são impressos do
 * mais interno para o mais externo.
 */
$niveis = array(
    array('campo' => 'CC', 'rotulo' => 'Total do Centro de Custo .:', 'vazio' => 'Não Informado'),
    array('campo' => 'DATAVENC', 'rotulo' => 'Total da Data ......................:', 'vazio' => '-', 'data' => TRUE),
);
$abertos = array();
$somas = array();
foreach ($niveis as $n => $nv) {
    $somas[$n] = 0;
}
$total_geral = 0;

$linha_total = function ($rotulo, $valor) {
    echo '<tr class="grupo-total">'
        . '<td colspan="6" class="num"><strong>' . html_escape($rotulo) . '</strong></td>'
        . '<td class="num"><strong>' . moeda_br($valor) . '</strong></td>'
        . '</tr>';
};
?>
<div class="content-page">



    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body filtro-bloco">
                    <form method="get" action="<?= site_url('financeiro/relatorio_bf_cp_02b') ?>" class="filtros">
                        <input type="hidden" name="filtrar" value="1">
                        <div class="filtros-linha">
                            <label class="campo">Data Início<input type="date" name="de" value="<?= html_escape($de) ?>"></label>
                            <label class="campo">Data Fim<input type="date" name="ate" value="<?= html_escape($ate) ?>"></label>
                        </div>
                        <div class="barra-botoes">
                            <button type="submit" class="botao secundario">Filtrar</button>
                            <a class="botao secundario" href="<?= site_url('financeiro/relatorio_bf_cp_02b') ?>">Limpar</a>
                            <span class="espaco-botoes" aria-hidden="true"></span>
                            <button type="button" class="botao" onclick="window.print()">Imprimir Relatório</button>
                        </div>
                    </form>
                </div>
                <div class="panel-body resultado-bloco">
                    <?= $this->load->view('financeiro/_relatorio_cabecalho', array('de' => isset($de) ? $de : '', 'ate' => isset($ate) ? $ate : '', 'rel_subtitulo' => $titulo, 'rel_direita' => 'Contas a PAGAR com vencimento no período'), TRUE) ?>
                    <div class="tabela-wrap resultado-scroll">
                        <table class="tabela moldura-print">
                            <thead>
                                <tr>
                                    <th>Centro de Custo</th>
                                    <th>Data de Venc.</th>
                                    <th>Forma de Recebimento</th>
                                    <th>Tipo de Documento</th>
                                    <th>Fornecedor</th>
                                    <th>Cod/Parcela</th>
                                    <th class="num">Valor a Pagar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($registros)): ?>
                                    <tr><td colspan="7" class="vazio"><?= ! empty($filtrado) ? 'Nenhum registro encontrado para os filtros informados.' : 'Utilize os filtros acima e clique em Filtrar para exibir os resultados.' ?></td></tr>
                                <?php else: ?>
                                    <?php foreach ($registros as $r): ?>
                                        <?php
                                        // níveis que fecham nesta linha (do mais externo ao mais interno)
                                        $fechar = array();
                                        $mudou = FALSE;
                                        foreach ($niveis as $n => $nv) {
                                            $chave = (string) $r[$nv['campo']];
                                            if ($mudou || ! isset($abertos[$n]) || $abertos[$n] !== $chave) {
                                                $mudou = TRUE;
                                                if (isset($abertos[$n])) {
                                                    $fechar[] = $n;
                                                }
                                            }
                                        }
                                        // imprime do mais interno para o mais externo
                                        foreach (array_reverse($fechar) as $n) {
                                            $chave = ! empty($niveis[$n]['data']) ? data_br($abertos[$n]) : ($abertos[$n] !== '' ? $abertos[$n] : $niveis[$n]['vazio']);
                                            $linha_total($niveis[$n]['rotulo'] . ' ' . $chave, $somas[$n]);
                                            unset($abertos[$n]);
                                            $somas[$n] = 0;
                                        }
                                        // abre os grupos da linha
                                        foreach ($niveis as $n => $nv) {
                                            if (! isset($abertos[$n])) {
                                                $abertos[$n] = (string) $r[$nv['campo']];
                                            }
                                            $somas[$n] += (float) $r['V_LIQ'];
                                        }
                                        $total_geral += (float) $r['V_LIQ'];
                                        ?>
                                        <tr>
                                            <td><?= html_escape(! empty($r['CC']) ? $r['CC'] : 'Não Informado') ?></td>
                                            <td><?= data_br($r['DATAVENC']) ?></td>
                                            <td class="centro"><?= html_escape(! empty($r['NOM_RECEB']) ? $r['NOM_RECEB'] : '-') ?></td>
                                            <td class="centro"><?= html_escape(! empty($r['NOM_DOC_REC']) ? $r['NOM_DOC_REC'] : '-') ?></td>
                                            <td><?= html_escape(! empty($r['NOMFOR']) ? $r['NOMFOR'] : '—') ?></td>
                                            <td class="centro"><?= (int) ($r['CODIGO'] ?? 0) ?>/<?= (int) ($r['PARCELA'] ?? 0) ?></td>
                                            <td class="num"><strong><?= moeda_br($r['V_LIQ']) ?></strong></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php foreach (array_reverse(array_keys($niveis)) as $n): ?>
                                        <?php if (isset($abertos[$n])): ?>
                                            <?php $chave = ! empty($niveis[$n]['data']) ? data_br($abertos[$n]) : ($abertos[$n] !== '' ? $abertos[$n] : $niveis[$n]['vazio']); ?>
                                            <?php $linha_total($niveis[$n]['rotulo'] . ' ' . $chave, $somas[$n]); ?>
                                            <?php unset($abertos[$n]); $somas[$n] = 0; ?>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                            <?php if (! empty($registros)): ?>
                                <tfoot>
                                    <?php $linha_total('Total Geral', $total_geral); ?>
                                </tfoot>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
