<?php
?>
<div class="cartoes cartoes-estoque">
    <div class="cartao">
        <div class="rotulo">Dimensionamentos</div>
        <div class="valor"><?= numero_br($stats['total']) ?></div>
        <div class="detalhe"><?= numero_br($stats['sem_orcamento']) ?> ainda sem orçamento</div>
    </div>

    <div class="cartao verde">
        <div class="rotulo">Com orçamento</div>
        <div class="valor"><?= numero_br($stats['com_orcamento']) ?></div>
        <div class="detalhe">já geraram proposta comercial</div>
    </div>

    <div class="cartao amarelo">
        <div class="rotulo">Com OS</div>
        <div class="valor"><?= numero_br($stats['com_os']) ?></div>
        <div class="detalhe">vinculados a chamados</div>
    </div>
</div>

<div class="painel">
    <div class="painel-cabecalho">
        <h3>Dimensionamentos</h3>

        <div class="acoes-ficha">
            <a class="botao secundario pequeno" href="<?= site_url('orcamentos') ?>">Orçamentos</a>
            <?php if (in_array($usuario['perfil'], array(PERFIL_ADMIN, PERFIL_GESTOR), TRUE)): ?>
                <a class="botao pequeno sucesso" href="<?= site_url('orcamentos/dimensionamento_novo') ?>">+ Novo Dimensionamento</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="painel-corpo" style="padding-top:16px;">
        <form method="get" action="<?= site_url('orcamentos/dimensionamentos') ?>" class="filtros" style="align-items:flex-end;">
            <div class="campo" style="min-width:150px; flex:0 1 160px;">
                <label>Nº do Orc. Dim.</label>
                <input type="text" name="numero" value="<?= html_escape($filtros['numero']) ?>" placeholder="Número">
            </div>

            <div class="campo" style="min-width:240px; flex:1 1 280px;">
                <label>Cliente</label>
                <input type="text" name="cliente" value="<?= html_escape($filtros['cliente']) ?>" placeholder="Nome do cliente">
            </div>

            <div class="campo" style="min-width:200px; flex:1 1 220px;">
                <label>Contato</label>
                <input type="text" name="contato" value="<?= html_escape($filtros['contato']) ?>" placeholder="Contato">
            </div>

            <div class="campo" style="min-width:140px; flex:0 1 160px;">
                <label>Nº Orçamento</label>
                <input type="text" name="orcamento" value="<?= html_escape($filtros['orcamento']) ?>" placeholder="Nº orçamento">
            </div>

            <div class="campo" style="min-width:160px; flex:0 1 180px;">
                <label>Nº do Chamado/O.S</label>
                <input type="text" name="chamado" value="<?= html_escape($filtros['chamado']) ?>" placeholder="Nº chamado/OS">
            </div>

            <div class="campo" style="min-width:auto; flex:0 0 auto;">
                <label>&nbsp;</label>
                <div style="display:flex; gap:8px; align-items:center;">
                    <button type="submit" class="botao secundario">Pesquisar</button>
                    <a class="botao secundario" href="<?= site_url('orcamentos/dimensionamentos') ?>">Limpar</a>
                </div>
            </div>
        </form>
    </div>

    <div class="tabela-wrap">
        <table class="tabela">
            <thead>
                <tr>
                    <th style="width:75px">Número</th>
                    <th style="width:95px">Data</th>
                    <th style="width:170px">Cliente</th>
                    <th style="width:190px">Local</th>
                    <th style="width:150px">Contato</th>
                    <th style="width:150px">Técnico</th>
                    <th class="num" style="width:120px">VALOR TOTAL</th>
                    <th class="centro" style="width:100px">Orçamento</th>
                    <th class="centro" style="width:100px">OS</th>
                    <th class="centro" style="width:80px">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($registros)): ?>
                    <tr><td colspan="10" class="vazio">Nenhum dimensionamento encontrado.</td></tr>
                <?php else: ?>
                    <?php foreach ($registros as $r): ?>
                        <tr>
                            <td><a href="<?= site_url('orcamentos/dimensionamento/' . $r['numero']) ?>"><strong><?= (int) $r['numero'] ?></strong></a></td>
                            <td><?= data_br($r['data']) ?></td>
                            <td><?= html_escape($r['cliente_nome'] ? $r['cliente_nome'] : 'Sem cliente') ?></td>
                            <td><?= html_escape($r['local_instalacao'] ? $r['local_instalacao'] : '-') ?></td>
                            <td><?= html_escape($r['contato'] ? $r['contato'] : '-') ?></td>
                            <td><?= html_escape($r['tecnico_nome'] ? $r['tecnico_nome'] : '-') ?></td>
                            <td class="num"><strong><?= moeda_br($r['valor_total_dimensionado']) ?></strong></td>
                            <td class="centro">
                                <?php if ( ! empty($r['orcamento_numero'])): ?>
                                    <a href="<?= site_url('orcamentos/ver/' . $r['orcamento_numero']) ?>"><?= (int) $r['orcamento_numero'] ?></a>
                                <?php else: ?>
                                    <span class="badge alerta">pendente</span>
                                <?php endif; ?>
                            </td>
                            <td class="centro">
                                <?php if ( ! empty($r['chamado_numero'])): ?>
                                    <a href="<?= site_url('chamados/ver/' . $r['chamado_numero']) ?>"><?= html_escape($r['chamado_numero']) ?></a>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td class="centro">
                                <a class="botao sucesso pequeno" href="<?= site_url('orcamentos/dimensionamento/' . $r['numero']) ?>">Abrir</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php $this->load->view('layouts/paginacao', array(
        'pag'   => $pag,
        'base'  => site_url('orcamentos/dimensionamentos'),
        'extra' => $filtros,
    )); ?>
</div>
