<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
 * Tabela compartilhada dos relatórios de faturamento (A02, A03, B02, B03).
 *
 * Variáveis esperadas:
 *  - $registros   linhas do relatório
 *  - $colunas     array de colunas: campo, label, tipo (data|texto|moeda), nivel (opcional)
 *  - $niveis_total mapa nivel => rótulo do total de grupo (opcional)
 *  - $filtrado    se a tela já foi filtrada
 *  - $de, $ate    período
 *  - $rel_subtitulo, $rel_direita  cabeçalho
 */

$filtrado     = isset($filtrado) ? $filtrado : FALSE;
$niveis_total = isset($niveis_total) ? $niveis_total : array();
$colunas      = isset($colunas) ? $colunas : array();

$niveis = array();      // nivel => índice da coluna
$moeda  = array();      // índices das colunas de moeda
$primeiro_moeda = count($colunas);

foreach ($colunas as $ci => $c) {
    if (isset($c['nivel'])) {
        $niveis[(int) $c['nivel']] = $ci;
    }
    if (isset($c['tipo']) && $c['tipo'] === 'moeda') {
        $moeda[] = $ci;
        if ($ci < $primeiro_moeda) {
            $primeiro_moeda = $ci;
        }
    }
}

$somas = array();
foreach ($niveis_total as $nivel => $rotulo) {
    $somas[$nivel] = array_fill_keys($moeda, 0);
}
$geral = array_fill_keys($moeda, 0);

$celula = function ($c, $valor) {
    if ($valor === NULL || $valor === '') {
        return '';
    }
    if ($c['tipo'] === 'data')  return data_br($valor);
    if ($c['tipo'] === 'moeda') return moeda_br($valor);
    return (string) $valor;
};

$linha_total = function ($rotulo, $valores) use ($colunas, $primeiro_moeda) {
    echo '<tr class="grupo-total">';
    // alinha o rótulo do total com a última coluna não-monetária (ex.: Nº da O.S)
    $col_label = $primeiro_moeda > 0 ? ($primeiro_moeda - 1) : 0;
    for ($i = 0; $i < $primeiro_moeda; $i++) {
        if ($i === $col_label) {
            echo '<td class="total-rotulo"><strong>' . html_escape($rotulo) . '</strong></td>';
        } else {
            echo '<td></td>';
        }
    }
    foreach ($colunas as $ci => $c) {
        if ($ci < $primeiro_moeda) continue;
        if ($c['tipo'] === 'moeda') {
            echo '<td class="num"><strong>' . moeda_br(isset($valores[$ci]) ? $valores[$ci] : 0) . '</strong></td>';
        } else {
            echo '<td></td>';
        }
    }
    echo '</tr>';
};
?>
<?= $this->load->view('financeiro/_relatorio_cabecalho', array(
        'de' => isset($de) ? $de : '',
        'ate' => isset($ate) ? $ate : '',
        'rel_subtitulo' => isset($rel_subtitulo) ? $rel_subtitulo : 'Relatório Financeiro',
        'rel_direita' => isset($rel_direita) ? $rel_direita : '',
    ), TRUE) ?>
<div class="tabela-wrap resultado-scroll">
    <table class="tabela moldura-print">
        <thead>
            <tr>
                <?php foreach ($colunas as $c): ?>
                    <th class="<?= $c['tipo'] === 'moeda' ? 'num' : '' ?>"<?= ! empty($c['largura']) ? ' style="width:' . $c['largura'] . '"' : '' ?>><?= html_escape($c['label']) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($registros)): ?>
                <tr>
                    <td colspan="<?= count($colunas) ?>" class="vazio">
                        <?= $filtrado ? 'Nenhum registro encontrado para os filtros informados.' : 'Utilize os filtros acima e clique em Filtrar para exibir os resultados.' ?>
                    </td>
                </tr>
            <?php else: ?>
                <?php $anterior = NULL; $indice = 0; $total = count($registros); ?>
                <?php foreach ($registros as $r): ?>
                    <?php $proximo = ($indice + 1 < $total) ? $registros[$indice + 1] : NULL; ?>
                    <tr>
                        <?php foreach ($colunas as $c): ?>
                            <?php
                            $campo  = $c['campo'];
                            $valor  = isset($r[$campo]) ? $r[$campo] : '';
                            $ocultar = FALSE;
                            if (isset($c['nivel']) && $anterior !== NULL) {
                                $ocultar = ((string) $anterior[$campo] === (string) $valor);
                            }
                            ?>
                            <td class="<?= $c['tipo'] === 'moeda' ? 'num' : (isset($c['classe']) ? $c['classe'] : '') ?>">
                                <?php if ($ocultar): ?>
                                <?php elseif ($c['tipo'] === 'pecas'): ?>
                                    <?php $pecas = isset($pecas_os[$r['NUM_OS']]) ? $pecas_os[$r['NUM_OS']] : array(); ?>
                                    <?php foreach ($pecas as $p): ?>
                                        <div class="peca-linha"><span><?= html_escape($p['DES_PROD']) ?></span><span class="num"><?= moeda_br($p['VALMAT']) ?></span></div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <?= html_escape($celula($c, $valor)) ?>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php
                    foreach ($niveis_total as $nivel => $rotulo) {
                        foreach ($moeda as $mc) {
                            $somas[$nivel][$mc] += (float) (isset($r[$colunas[$mc]['campo']]) ? $r[$colunas[$mc]['campo']] : 0);
                        }
                    }
                    foreach ($moeda as $mc) {
                        $geral[$mc] += (float) (isset($r[$colunas[$mc]['campo']]) ? $r[$colunas[$mc]['campo']] : 0);
                    }

                    // fecha os grupos: um grupo externo fechado fecha todos os internos
                    $fechar = array();
                    $fechou_externo = FALSE;
                    foreach ($niveis as $nivel => $ci) {
                        $campo_nivel = $colunas[$ci]['campo'];
                        if ($fechou_externo
                            || $proximo === NULL
                            || ((string) $proximo[$campo_nivel] !== (string) $r[$campo_nivel])) {
                            $fechou_externo = TRUE;
                            $fechar[] = $nivel;
                        }
                    }
                    // imprime os totais do mais interno para o mais externo
                    foreach (array_reverse($fechar) as $nivel) {
                        if (isset($niveis_total[$nivel])) {
                            $ci    = $niveis[$nivel];
                            $col   = $colunas[$ci];
                            $valor = isset($r[$col['campo']]) ? $r[$col['campo']] : '';
                            if ($col['tipo'] === 'data') {
                                $valor = data_br($valor);
                            }
                            $nome_nivel = trim((string) $niveis_total[$nivel]);
                            if ($nome_nivel === '') {
                                $rotulo = 'Total' . ($valor !== '' ? ' ' . $valor : '');
                            } else {
                                $rotulo = 'Total ' . $nome_nivel . ($valor !== '' ? ': ' . $valor : '');
                            }
                            $linha_total($rotulo, $somas[$nivel]);
                            $somas[$nivel] = array_fill_keys($moeda, 0);
                        }
                    }
                    ?>
                    <?php $anterior = $r; $indice++; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <?php if ( ! empty($registros)): ?>
            <tfoot>
                <?php $linha_total('Total Geral :', $geral); ?>
            </tfoot>
        <?php endif; ?>
    </table>
</div>
<div class="rel-rodape">Emitido em <?= date('d/m/Y') ?></div>
