<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$rel_subtitulo = isset($rel_subtitulo) ? $rel_subtitulo : 'Relatório Financeiro';
$rel_direita   = isset($rel_direita) ? $rel_direita : '';
$rel_de        = isset($de) ? $de : '';
$rel_ate       = isset($ate) ? $ate : '';
$rel_sem_periodo = isset($rel_sem_periodo) ? $rel_sem_periodo : false;
?>
<div class="rel-cabecalho">
    <div class="rel-identidade">
        <strong>BIOSTECH - Informática e Segurança Eletrônica</strong>
        <span><?= html_escape($rel_subtitulo) ?></span>
    </div>
    <?php if ( ! $rel_sem_periodo): ?>
        <div class="rel-periodo">
            <span class="rel-rotulo">Período</span>
            <span class="rel-data"><?= $rel_de ? data_br($rel_de) : '__/__/____' ?></span>
            <span>a</span>
            <span class="rel-data"><?= $rel_ate ? data_br($rel_ate) : '__/__/____' ?></span>
        </div>
    <?php endif; ?>
    <?php if ($rel_direita !== ''): ?>
        <div class="rel-direita"><?= html_escape($rel_direita) ?></div>
    <?php endif; ?>
</div>
