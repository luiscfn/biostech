<?php
$tem_filtro = $filtros['busca'] !== '' || $filtros['fornecedor'] > 0
           || $filtros['situacao'] !== '' || $filtros['setor'] > 0
           || $filtros['data_de'] !== '' || $filtros['data_ate'] !== '';

// Contexto da pesquisa (pagina + filtros) para voltar a mesma listagem apos editar.
$params_voltar = array('pagina' => (int) $pag['pagina']);
if ($filtros['busca'] !== '')    { $params_voltar['busca'] = $filtros['busca']; }
if ($filtros['fornecedor'] > 0) { $params_voltar['fornecedor'] = (int) $filtros['fornecedor']; }
if ($filtros['situacao'] !== ''){ $params_voltar['situacao'] = $filtros['situacao']; }
if ($filtros['setor'] > 0)      { $params_voltar['setor'] = (int) $filtros['setor']; }
if ($filtros['data_de'] !== '') { $params_voltar['data_de'] = $filtros['data_de']; }
if ($filtros['data_ate'] !== ''){ $params_voltar['data_ate'] = $filtros['data_ate']; }
$voltar_edicao = '?voltar=' . rawurlencode('compras?' . http_build_query($params_voltar));
?>

<div class="painel">
    <div class="painel-cabecalho">
        <h3>Pedidos de compra</h3>

        <div class="acoes-ficha">
            <?php if (in_array($usuario['perfil'], array(PERFIL_ADMIN, PERFIL_GESTOR), TRUE)): ?>
                <a class="botao pequeno sucesso" href="<?= site_url('compras/novo') ?>">+ Novo Pedido</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="painel-corpo">
        <form method="get" action="<?= site_url('compras') ?>" class="filtros">
            <input type="text" name="busca" value="<?= html_escape($filtros['busca']) ?>" placeholder="Número, fornecedor, NF ou observação..." style="width:330px;min-width:330px">

            <select name="situacao">
                <option value="">Situação</option>
                <option value="aberto"    <?= $filtros['situacao'] === 'aberto' ? 'selected' : '' ?>>Aberto</option>
                <option value="fechado"   <?= $filtros['situacao'] === 'fechado' ? 'selected' : '' ?>>Fechado</option>
                <option value="cancelado" <?= $filtros['situacao'] === 'cancelado' ? 'selected' : '' ?>>Cancelado</option>
            </select>

            <select name="setor">
                <option value="">Setor</option>
                <?php foreach ($setores as $s): ?>
                    <option value="<?= (int) $s['id'] ?>" <?= (int) $s['id'] === (int) $filtros['setor'] ? 'selected' : '' ?>>
                        <?= html_escape($s['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <input type="date" name="data_de" value="<?= html_escape($filtros['data_de']) ?>" title="Data inicial" style="height:37px">
            <input type="date" name="data_ate" value="<?= html_escape($filtros['data_ate']) ?>" title="Data final" style="height:37px">

            <button type="submit" class="botao secundario">Pesquisar</button>

            <?php if ($tem_filtro): ?>
                <a class="botao secundario" href="<?= site_url('compras') ?>">Limpar</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="tabela-wrap">
        <table class="tabela">
            <thead>
                <tr>
                    <th style="width:80px">Número</th>
                    <th style="width:95px">Data</th>
                    <th>Fornecedor</th>
                    <th style="width:140px">Cidade</th>
                    <th class="num" style="width:115px">Total</th>
                    <th class="centro" style="width:110px">Nota Fiscal</th>
                    <th class="centro" style="width:120px">Contas a pagar</th>
                    <th class="centro" style="width:100px">Situação</th>
                    <th class="centro" style="width:250px">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($registros)): ?>
                    <tr><td colspan="9" class="vazio">Nenhum pedido encontrado.</td></tr>
                <?php else: ?>
                    <?php foreach ($registros as $r): ?>
                        <tr>
                            <td><a href="<?= site_url('compras/editar/' . $r['numero'] . $voltar_edicao) ?>"><strong><?= (int) $r['numero'] ?></strong></a></td>
                            <td><?= data_br($r['data']) ?></td>
                            <td>
                                <?= html_escape($r['fornecedor_nome'] ? $r['fornecedor_nome'] : 'Sem fornecedor') ?>
                                <?php if ($r['fornecedor_fantasia']): ?>
                                    <div class="ajuda"><?= html_escape($r['fornecedor_fantasia']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?= html_escape($r['fornecedor_cidade'] ? $r['fornecedor_cidade'] : '-') ?></td>
                            <td class="num"><strong><?= moeda_br($r['total']) ?></strong></td>
                            <td class="centro"><?= html_escape($r['num_nf'] ? $r['num_nf'] : '-') ?></td>
                            <td class="centro"><?= ! empty($r['conta_pagar_numero']) ? (int) $r['conta_pagar_numero'] : '-' ?></td>
                            <td class="centro">
                                <?php if ($r['situacao'] === 'aberto'): ?>
                                    <span class="badge alerta">Aberto</span>
                                <?php elseif ($r['situacao'] === 'fechado'): ?>
                                    <span class="badge ok">Fechado</span>
                                <?php else: ?>
                                    <span class="badge off">Cancelado</span>
                                <?php endif; ?>
                            </td>
                            <td class="centro acoes-tabela">
                                <a class="botao sucesso pequeno" href="<?= site_url('compras/editar/' . $r['numero'] . $voltar_edicao) ?>">Editar</a>
                                <?php if ($r['situacao'] === 'fechado'): ?>
                                    <button type="button" class="botao pequeno" disabled>Fechar</button>
                                <?php else: ?>
                                    <a class="botao pequeno" href="<?= site_url('compras/fechar/' . $r['numero']) ?>">Fechar</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php $this->load->view('layouts/paginacao', array(
        'pag'   => $pag,
        'base'  => site_url('compras'),
        'busca' => $filtros['busca'],
        'extra' => array(
            'situacao' => $filtros['situacao'],
            'setor'    => $filtros['setor'] > 0 ? $filtros['setor'] : '',
            'data_de'  => $filtros['data_de'],
            'data_ate' => $filtros['data_ate'],
        ),
    )); ?>
</div>
