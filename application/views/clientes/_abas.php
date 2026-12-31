<?php
/**
 * Abas do cliente.
 *
 * Variaveis esperadas:
 *   $registro - cliente (NULL nas telas de consulta sem cliente escolhido)
 *   $aba      - 'dados' | 'ordens' | 'orcamentos' | 'notas'
 */

$aba = isset($aba) ? $aba : 'dados';
$voltar = isset($voltar) ? voltar_validar($voltar) : '';

if (empty($registro))
{
    $itens = array(
        'ordens'     => array('rotulo' => 'Ordens de serviço', 'url' => site_url('clientes/ordens')),
        'orcamentos' => array('rotulo' => 'Orçamentos',         'url' => site_url('clientes/orcamentos')),
        'notas'      => array('rotulo' => 'Notas fiscais',      'url' => site_url('clientes/notas')),
    );
}
else
{
    $id = (int) $registro['id'];

    $itens = array(
        'dados'      => array('rotulo' => 'Dados',              'url' => site_url('clientes/ver/' . $id)),
        'ordens'     => array('rotulo' => 'Ordens de serviço',  'url' => site_url('clientes/ordens/' . $id)),
        'orcamentos' => array('rotulo' => 'Orçamentos',         'url' => site_url('clientes/orcamentos/' . $id)),
        'notas'      => array('rotulo' => 'Notas fiscais',      'url' => site_url('clientes/notas/' . $id)),
        'especiais'  => array('rotulo' => 'Preços especiais',   'url' => site_url('clientes/especiais/' . $id)),
    );
}
?>
<div class="abas">
    <?php foreach ($itens as $chave => $item): ?>
        <a class="aba <?= $aba === $chave ? 'ativa' : '' ?>" href="<?= html_escape(url_retorno($item['url'], $voltar)) ?>"><?= html_escape($item['rotulo']) ?></a>
    <?php endforeach; ?>
</div>
