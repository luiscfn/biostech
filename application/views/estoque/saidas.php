<div class="painel">
    <div class="painel-cabecalho">
        <h3>Saídas de estoque</h3>
    </div>

    <div class="painel-corpo">
        <form method="get" action="<?= site_url('estoque/saidas') ?>" class="filtros" style="flex-wrap:wrap; gap:10px 16px; align-items:flex-end;">
            <div class="campo" style="min-width:240px; flex:1 1 260px;">
                <label style="display:block; margin-bottom:4px;">Setor requisitante</label>
                <select name="setor_id">
                    <option value="">Todos</option>
                    <?php foreach ($setores as $s): ?>
                        <option value="<?= (int) $s['id'] ?>" <?= (int) $filtros['setor_id'] === (int) $s['id'] ? 'selected' : '' ?>>
                            <?= html_escape($s['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo" style="min-width:240px; flex:1 1 260px;">
                <label style="display:block; margin-bottom:4px;">Responsável / funcionário</label>
                <select name="funcionario_id">
                    <option value="">Todos</option>
                    <?php foreach ($funcionarios as $f): ?>
                        <option value="<?= (int) $f['id'] ?>" <?= (int) $filtros['funcionario_id'] === (int) $f['id'] ? 'selected' : '' ?>>
                            <?= html_escape($f['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo" style="min-width:150px; flex:0 0 160px;">
                <label style="display:block; margin-bottom:4px;">Data inicial</label>
                <input type="date" name="data_inicio" value="<?= html_escape($filtros['data_inicio']) ?>">
            </div>

            <div class="campo" style="min-width:150px; flex:0 0 160px;">
                <label style="display:block; margin-bottom:4px;">Data final</label>
                <input type="date" name="data_fim" value="<?= html_escape($filtros['data_fim']) ?>">
            </div>

            <div style="display:flex; gap:8px; align-items:flex-end; flex-wrap:wrap;">
                <button type="submit" class="botao">Pesquisar</button>
                <a class="botao secundario" href="<?= site_url('estoque/saidas') ?>">Limpar</a>
                <a class="botao sucesso" href="<?= site_url('estoque/saida') ?>">Nova Saída</a>
            </div>
        </form>
    </div>

    <div class="tabela-wrap">
        <table class="tabela" style="font-size:12px;">
            <thead>
                <tr>
                    <th style="width:110px">Data</th>
                    <th style="width:70px">Lote</th>
                    <th>Setor requisitante</th>
                    <th>Responsável / funcionário</th>
                    <th>Motivo</th>
                    <th class="centro" style="width:70px">Itens</th>
                    <th class="centro" style="width:90px">Qtd. total</th>
                    <th class="num" style="width:110px">Custo total</th>
                    <th style="width:120px">Usuário</th>
                    <th class="centro" style="width:90px">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($registros)): ?>
                    <tr><td colspan="10" class="vazio">Nenhuma saída encontrada.</td></tr>
                <?php else: ?>
                    <?php foreach ($registros as $r): ?>
                        <tr>
                            <td><?= data_br(substr((string) $r['data_movimento'], 0, 10)) ?></td>
                            <td><?= (int) $r['lote'] ?></td>
                            <td><?= html_escape($r['setor_nome'] ? $r['setor_nome'] : '-') ?></td>
                            <td><?= html_escape($r['funcionario_nome'] ? $r['funcionario_nome'] : '-') ?></td>
                            <td><?= html_escape($r['motivo'] ? $r['motivo'] : '-') ?></td>
                            <td class="centro"><?= (int) $r['itens'] ?></td>
                            <td class="centro"><?= numero_br($r['quantidade_total'], 0) ?></td>
                            <td class="num"><?= moeda_br($r['valor_total']) ?></td>
                            <td><?= html_escape($r['usuario'] ? $r['usuario'] : '-') ?></td>
                            <td class="centro">
                                <a class="botao sucesso pequeno" href="<?= site_url('estoque/saida?lote=' . (int) $r['lote']) ?>">Editar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php $this->load->view('layouts/paginacao', array(
        'pag'   => $pag,
        'base'  => site_url('estoque/saidas'),
        'extra' => array_filter(array(
            'setor_id'       => $filtros['setor_id'] ? (int) $filtros['setor_id'] : '',
            'funcionario_id' => $filtros['funcionario_id'] ? (int) $filtros['funcionario_id'] : '',
            'data_inicio'    => $filtros['data_inicio'],
            'data_fim'       => $filtros['data_fim'],
        )),
    )); ?>
</div>
