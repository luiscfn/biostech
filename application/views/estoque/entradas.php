<div class="painel">
    <div class="painel-cabecalho">
        <h3>Entradas de estoque</h3>
    </div>

    <div class="painel-corpo">
        <form method="get" action="<?= site_url('estoque/entradas') ?>" class="filtros" id="form-filtro-entradas" style="flex-wrap:wrap; gap:10px 16px; align-items:flex-end;">
            <div class="campo" style="min-width:320px; flex:1 1 320px;">
                <label style="display:block; margin-bottom:4px;">Fornecedor</label>
                <div class="autocomplete" data-url="<?= site_url('estoque/buscar_fornecedores') ?>">
                    <input type="text" id="filtro_fornecedor_nome" name="fornecedor_nome" class="autocomplete-busca"
                           value="<?= html_escape($filtros['fornecedor_nome']) ?>" placeholder="Razão social, nome fantasia ou CNPJ..." autocomplete="off">
                    <input type="hidden" name="fornecedor_id" id="filtro_fornecedor_id" value="<?= (int) $filtros['fornecedor_id'] ?>">
                    <div class="autocomplete-lista"></div>
                </div>
            </div>

            <div class="campo" style="min-width:200px; flex:0 1 220px;">
                <label style="display:block; margin-bottom:4px;">Documento / nota fiscal</label>
                <input type="text" name="documento" value="<?= html_escape($filtros['documento']) ?>" placeholder="NF, recibo...">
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
                <a class="botao secundario" href="<?= site_url('estoque/entradas') ?>">Limpar</a>
                <a class="botao sucesso" href="<?= site_url('estoque/entrada') ?>">Nova Entrada</a>
            </div>
        </form>
    </div>

    <div class="tabela-wrap">
        <table class="tabela" style="font-size:12px;">
            <thead>
                <tr>
                    <th style="width:110px">Data</th>
                    <th style="width:70px">Lote</th>
                    <th>Fornecedor</th>
                    <th style="width:150px">Documento / NF</th>
                    <th>Motivo</th>
                    <th class="centro" style="width:70px">Itens</th>
                    <th class="centro" style="width:90px">Qtd. total</th>
                    <th class="num" style="width:110px">Valor total</th>
                    <th style="width:120px">Usuário</th>
                    <th class="centro" style="width:90px">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($registros)): ?>
                    <tr><td colspan="10" class="vazio">Nenhuma entrada encontrada.</td></tr>
                <?php else: ?>
                    <?php foreach ($registros as $r): ?>
                        <tr>
                            <td><?= data_br(substr((string) $r['data_movimento'], 0, 10)) ?></td>
                            <td><?= (int) $r['lote'] ?></td>
                            <td><?= html_escape($r['fornecedor_nome'] ? $r['fornecedor_nome'] : '-') ?></td>
                            <td><?= html_escape($r['documento'] ? $r['documento'] : '-') ?></td>
                            <td><?= html_escape($r['motivo'] ? $r['motivo'] : '-') ?></td>
                            <td class="centro"><?= (int) $r['itens'] ?></td>
                            <td class="centro"><?= numero_br($r['quantidade_total'], 0) ?></td>
                            <td class="num"><?= moeda_br($r['valor_total']) ?></td>
                            <td><?= html_escape($r['usuario'] ? $r['usuario'] : '-') ?></td>
                            <td class="centro">
                                <a class="botao sucesso pequeno" href="<?= site_url('estoque/entrada?lote=' . (int) $r['lote']) ?>">Editar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php $this->load->view('layouts/paginacao', array(
        'pag'   => $pag,
        'base'  => site_url('estoque/entradas'),
        'extra' => array_filter(array(
            'fornecedor_id'   => $filtros['fornecedor_id'] ? (int) $filtros['fornecedor_id'] : '',
            'fornecedor_nome' => $filtros['fornecedor_nome'],
            'documento'       => $filtros['documento'],
            'data_inicio'     => $filtros['data_inicio'],
            'data_fim'        => $filtros['data_fim'],
        )),
    )); ?>
</div>
<script src="<?= base_url('assets/js/autocomplete.js') ?>"></script>
<script>
(function () {
    var nome = document.getElementById('filtro_fornecedor_nome');
    var id = document.getElementById('filtro_fornecedor_id');
    if (!nome || !id) return;
    nome.addEventListener('input', function () {
        if (nome.value.trim() === '') { id.value = ''; }
    });
})();
</script>
