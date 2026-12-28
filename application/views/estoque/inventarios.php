<div class="painel">
    <div class="painel-cabecalho">
        <h3>Pesquisa de inventário de estoque</h3>
    </div>
    <div class="painel-corpo">
        <form method="get" action="<?= site_url('estoque/inventarios') ?>" class="filtros" style="flex-wrap:wrap; gap:10px 16px; align-items:flex-end;">
            <div class="campo" style="min-width:150px; flex:0 0 160px;">
                <label style="display:block;margin-bottom:4px;">Data início</label>
                <input type="date" name="data_inicio" value="<?= html_escape($filtros['data_inicio']) ?>">
            </div>
            <div class="campo" style="min-width:150px; flex:0 0 160px;">
                <label style="display:block;margin-bottom:4px;">Data fim</label>
                <input type="date" name="data_fim" value="<?= html_escape($filtros['data_fim']) ?>">
            </div>
            <div class="campo" style="min-width:220px; flex:1 1 240px;">
                <label style="display:block;margin-bottom:4px;">Funcionário que realizou a contagem</label>
                <select name="funcionario_contagem_id">
                    <option value="">Todos</option>
                    <?php foreach ($funcionarios as $f): ?>
                        <option value="<?= (int) $f['id'] ?>" <?= (int)$filtros['funcionario_contagem_id'] === (int)$f['id'] ? 'selected' : '' ?>><?= html_escape($f['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="campo" style="min-width:220px; flex:1 1 240px;">
                <label style="display:block;margin-bottom:4px;">Funcionário que lançou o inventário</label>
                <select name="funcionario_lancamento_id">
                    <option value="">Todos</option>
                    <?php foreach ($funcionarios as $f): ?>
                        <option value="<?= (int) $f['id'] ?>" <?= (int)$filtros['funcionario_lancamento_id'] === (int)$f['id'] ? 'selected' : '' ?>><?= html_escape($f['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="display:flex; gap:8px; align-items:flex-end; flex-wrap:wrap;">
                <button type="submit" class="botao">Filtrar</button>
                <a class="botao secundario" href="<?= site_url('estoque/inventarios') ?>">Limpar</a>
                <a class="botao sucesso" href="<?= site_url('estoque/inventario') ?>">Novo</a>
            </div>
        </form>
    </div>
    <div class="tabela-wrap">
        <table class="tabela" style="font-size:12px;">
            <thead>
                <tr>
                    <th style="width:90px">Nº</th>
                    <th style="width:110px">Data contagem</th>
                    <th>Motivo / observação</th>
                    <th>Contagem por</th>
                    <th>Lançado por</th>
                    <th class="centro" style="width:80px">Itens</th>
                    <th class="centro" style="width:100px">Status</th>
                    <th class="centro" style="width:90px">Ação</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($registros)): ?>
                    <tr><td colspan="8" class="vazio">Nenhum inventário encontrado.</td></tr>
                <?php else: foreach ($registros as $r): ?>
                    <tr>
                        <td><?= (int) $r['id'] ?></td>
                        <td><?= data_br($r['data']) ?></td>
                        <td><?= html_escape($r['observacao'] ? $r['observacao'] : '-') ?></td>
                        <td><?= html_escape($r['funcionario_contagem_nome'] ? $r['funcionario_contagem_nome'] : '-') ?></td>
                        <td><?= html_escape($r['funcionario_lancamento_nome'] ? $r['funcionario_lancamento_nome'] : '-') ?></td>
                        <td class="centro"><?= (int) $r['itens'] ?></td>
                        <td class="centro">
                            <span class="badge <?= $r['status'] === 'fechado' ? 'ok' : 'alerta' ?>"><?= html_escape(ucfirst($r['status'])) ?></span>
                        </td>
                        <td class="centro">
                            <a class="botao sucesso pequeno" href="<?= site_url('estoque/inventario/' . (int) $r['id']) ?>">Edição</a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php $this->load->view('layouts/paginacao', array(
        'pag' => $pag, 'base' => site_url('estoque/inventarios'),
        'extra' => array_filter(array(
            'data_inicio'=>$filtros['data_inicio'],
            'data_fim'=>$filtros['data_fim'],
            'funcionario_contagem_id'=>$filtros['funcionario_contagem_id'] ? (int)$filtros['funcionario_contagem_id'] : '',
            'funcionario_lancamento_id'=>$filtros['funcionario_lancamento_id'] ? (int)$filtros['funcionario_lancamento_id'] : '',
        )),
    )); ?>
</div>
