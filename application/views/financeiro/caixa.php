<?php
$tem_filtro = $filtros['data_de'] !== '' || $filtros['data_ate'] !== '' || $filtros['fechado'] !== '';
?>
<style>
.filtros.caixa-filtros input[type=date] { font-size:14px; }
.tabela.caixa-tabela td.col-data { width:90px; font-size:11px; padding:8px 10px; white-space:nowrap; }
</style>
<div class="cartoes">
    <div class="cartao">
        <div class="rotulo">Saldo atual do caixa</div>
        <div class="valor"><?= moeda_br($saldo) ?></div>
        <div class="detalhe">Último fechamento registrado</div>
    </div>

    <div class="cartao">
        <div class="rotulo">Dias listados</div>
        <div class="valor"><?= numero_br($pag['total']) ?></div>
        <div class="detalhe">Histórico de caixa (Access)</div>
    </div>
</div>

<div class="painel">
    <div class="painel-cabecalho">
        <h3>Caixa diário</h3>

        <div class="acoes-ficha">
            <a class="botao secundario pequeno" href="<?= site_url('financeiro') ?>">Painel</a>
            <a class="botao pequeno" href="<?= site_url('financeiro/caixa_dia/' . date('Y-m-d')) ?>">Caixa De Hoje</a>
        </div>
    </div>

    <div class="painel-corpo">
        <form method="get" action="<?= site_url('financeiro/caixa') ?>" class="filtros caixa-filtros">
            <input type="date" name="data_de" value="<?= html_escape($filtros['data_de']) ?>" title="De">
            <input type="date" name="data_ate" value="<?= html_escape($filtros['data_ate']) ?>" title="Até">

            <select name="fechado">
                <option value="">Situação</option>
                <option value="S" <?= $filtros['fechado'] === 'S' ? 'selected' : '' ?>>Fechado</option>
                <option value="N" <?= $filtros['fechado'] === 'N' ? 'selected' : '' ?>>Aberto</option>
            </select>

            <button type="submit" class="botao secundario">Pesquisar</button>

            <?php if ($tem_filtro): ?>
                <a class="botao secundario" href="<?= site_url('financeiro/caixa') ?>">Limpar</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="tabela-wrap">
        <table class="tabela caixa-tabela">
            <thead>
                <tr>
                    <th style="width:90px">Data</th>
                    <th class="num">Abertura</th>
                    <th class="num">Entradas</th>
                    <th class="num">Saídas</th>
                    <th class="num">Fechamento</th>
                    <th class="centro">Situação</th>
                    <th class="centro" style="width:100px">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($registros)): ?>
                    <tr><td colspan="7" class="vazio">Nenhum dia de caixa encontrado.</td></tr>
                <?php else: ?>
                    <?php foreach ($registros as $r): ?>
                        <tr>
                            <td class="col-data"><strong><?= data_br($r['data']) ?></strong></td>
                            <td class="num"><?= moeda_br($r['saldo_anterior']) ?></td>
                            <td class="num"><?= moeda_br($r['total_entradas']) ?></td>
                            <td class="num"><?= moeda_br($r['total_saidas']) ?></td>
                            <td class="num"><strong><?= moeda_br($r['saldo_atual']) ?></strong></td>
                            <td class="centro">
                                <?php if (bd_bool($r['fechado'])): ?>
                                    <span class="badge ok">Fechado</span>
                                <?php else: ?>
                                    <span class="badge alerta">Aberto</span>
                                <?php endif; ?>
                            </td>
                            <td class="centro">
                                <a class="botao sucesso pequeno" href="<?= site_url('financeiro/caixa_dia/' . $r['data']) ?>">Editar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php $this->load->view('layouts/paginacao', array(
        'pag'   => $pag,
        'base'  => site_url('financeiro/caixa'),
        'busca' => '',
        'extra' => array(
            'data_de'  => $filtros['data_de'],
            'data_ate' => $filtros['data_ate'],
            'fechado'  => $filtros['fechado'],
        ),
    )); ?>
</div>
