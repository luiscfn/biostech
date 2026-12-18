<div class="painel">
    <div class="painel-cabecalho" style="display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap;">
        <h3 style="margin:0;">Chamados e Ordens de Serviço</h3>
        <a class="botao" href="<?= site_url('chamados/novo') ?>">+ Novo Chamado / OS</a>
    </div>

    <div class="painel-corpo" style="padding-top:16px;">
        <form method="get" action="<?= site_url('chamados') ?>" class="filtros" style="align-items:flex-end;">
            <div class="campo" style="min-width:280px; flex:1 1 320px;">
                <label>Cliente</label>
                <input type="text" name="cliente" value="<?= html_escape($filtros['cliente']) ?>" placeholder="Nome do cliente">
            </div>

            <div class="campo" style="min-width:200px; flex:1 1 220px;">
                <label>Equipamento</label>
                <input type="text" name="equipamento" value="<?= html_escape($filtros['equipamento']) ?>" placeholder="Descrição ou série">
            </div>

            <div class="campo" style="min-width:140px; flex:0 1 150px;">
                <label>Nº Chamado/OS</label>
                <input type="text" name="numero" value="<?= html_escape($filtros['numero']) ?>" placeholder="Número">
            </div>

            <div class="campo" style="min-width:130px; flex:0 1 140px;">
                <label>Nº Help Desk</label>
                <input type="text" name="help_desk" value="<?= html_escape($filtros['help_desk']) ?>" placeholder="Help Desk">
            </div>

            <div class="campo" style="min-width:130px; flex:0 1 140px;">
                <label>Nº Orçamento</label>
                <input type="text" name="orcamento" value="<?= html_escape($filtros['orcamento']) ?>" placeholder="Orçamento">
            </div>

            <div class="campo" style="min-width:150px; flex:0 1 160px;">
                <label>Nota Fiscal</label>
                <input type="text" name="nota_fiscal" value="<?= html_escape($filtros['nota_fiscal']) ?>" placeholder="Nota fiscal">
            </div>

            <div class="quebra-filtros"></div>

            <div class="campo" style="min-width:170px; flex:0 1 180px;">
                <label>Categoria</label>
                <select name="categoria">
                    <option value="">Todas</option>
                    <option value="Chamado" <?= $filtros['categoria'] === 'Chamado' ? 'selected' : '' ?>>Chamado</option>
                    <option value="Ordem Serviço" <?= $filtros['categoria'] === 'Ordem Serviço' ? 'selected' : '' ?>>Ordem de Serviço</option>
                </select>
            </div>

            <div class="campo" style="min-width:180px; flex:0 1 200px;">
                <label>Status</label>
                <select name="status">
                    <option value="">Todos</option>
                    <?php foreach ($status as $s): ?>
                        <option value="<?= (int) $s['codigo'] ?>" <?= (string) $s['codigo'] === $filtros['status'] ? 'selected' : '' ?>>
                            <?= html_escape($s['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo" style="min-width:180px; flex:0 1 200px;">
                <label>Situação</label>
                <select name="situacao">
                    <option value="">Todas</option>
                    <?php foreach ($situacoes as $s): ?>
                        <option value="<?= (int) $s['codigo'] ?>" <?= (string) $s['codigo'] === $filtros['situacao'] ? 'selected' : '' ?>>
                            <?= html_escape($s['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo" style="min-width:160px; flex:0 1 170px;">
                <label>Data inicial</label>
                <input type="date" name="de" value="<?= html_escape($filtros['de']) ?>">
            </div>

            <div class="campo" style="min-width:160px; flex:0 1 170px;">
                <label>Data final</label>
                <input type="date" name="ate" value="<?= html_escape($filtros['ate']) ?>">
            </div>

            <div class="campo" style="min-width:auto; flex:0 0 auto;">
                <label>&nbsp;</label>
                <div style="display:flex; gap:8px; align-items:center;">
                    <button type="submit" class="botao secundario">Pesquisar</button>
                    <a class="botao secundario" href="<?= site_url('chamados') ?>">Limpar</a>
                </div>
            </div>
        </form>
    </div>

    <div class="tabela-wrap">
        <table class="tabela">
            <thead>
                <tr>
                    <th style="width:110px">Número</th>
                    <th style="width:90px">Abertura</th>
                    <th>Cliente</th>
                    <th style="width:110px">Categoria</th>
                    <th>Equipamento</th>
                    <th>Status</th>
                    <th>Situação atual</th>
                    <th class="num" style="width:110px">Total</th>
                    <th class="centro" style="width:90px">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($registros)): ?>
                    <tr><td colspan="9" class="vazio">Nenhum chamado encontrado.</td></tr>
                <?php else: ?>
                    <?php foreach ($registros as $r): ?>
                        <?php
                        $total = (float) $r['valor_material'] + (float) $r['valor_servico']
                               + (float) $r['valor_mao_obra'] - (float) $r['valor_desconto'];
                        $equipamento = isset($r['equipamento_exibicao']) && $r['equipamento_exibicao'] !== '' && $r['equipamento_exibicao'] !== NULL
                            ? $r['equipamento_exibicao']
                            : '-';
                        ?>
                        <tr>
                            <td>
                                <a href="<?= site_url('chamados/ver/' . $r['numero']) ?>"><strong><?= html_escape($r['numero']) ?></strong></a>
                                <?php if (bd_bool($r['encerrado'])): ?>
                                    <span class="badge off">encerrado</span>
                                <?php endif; ?>
                            </td>
                            <td><?= data_br($r['data_abertura']) ?></td>
                            <td><?= html_escape($r['cliente_nome'] ? $r['cliente_nome'] : '-') ?></td>
                            <td>
                                <span class="badge <?= $r['categoria'] === 'Chamado' ? 'info' : 'alerta' ?>">
                                    <?= html_escape($r['categoria']) ?>
                                </span>
                            </td>
                            <td><?= html_escape($equipamento) ?></td>
                            <td><?= html_escape($r['status_nome'] ? $r['status_nome'] : '-') ?></td>
                            <td><?= html_escape($r['situacao_nome'] ? $r['situacao_nome'] : '-') ?></td>
                            <td class="num"><?= moeda_br($total) ?></td>
                            <td class="centro" style="white-space:nowrap;">
                                <a class="botao sucesso pequeno" href="<?= site_url('chamados/ver/' . $r['numero']) ?>">Abrir</a>
                                <button type="button" class="botao secundario pequeno js-dados-chamado"
                                        data-numero="<?= html_escape($r['numero']) ?>"
                                        data-url="<?= site_url('chamados/dados_modal/' . $r['numero']) ?>">Dados</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php $this->load->view('layouts/paginacao', array(
        'pag'   => $pag,
        'base'  => site_url('chamados'),
        'extra' => $filtros,
    )); ?>
</div>

<div class="modal-overlay" id="modal-dados-chamado" aria-hidden="true">
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="modal-dados-titulo">
        <div class="modal-topo">
            <h4 id="modal-dados-titulo">Dados do Chamado</h4>
            <button type="button" class="modal-fechar" id="modal-dados-fechar" aria-label="Fechar">&times;</button>
        </div>
        <div class="modal-conteudo" id="modal-dados-conteudo">
            <div class="painel-corpo">Carregando...</div>
        </div>
    </div>
</div>

<script>
(function () {
    var modal = document.getElementById('modal-dados-chamado');
    var conteudo = document.getElementById('modal-dados-conteudo');
    var titulo = document.getElementById('modal-dados-titulo');
    var btnFechar = document.getElementById('modal-dados-fechar');

    function abrirModal() {
        modal.classList.add('aberto');
        modal.setAttribute('aria-hidden', 'false');
    }

    function fecharModal() {
        modal.classList.remove('aberto');
        modal.setAttribute('aria-hidden', 'true');
        conteudo.innerHTML = '<div class="painel-corpo">Carregando...</div>';
    }

    btnFechar.addEventListener('click', fecharModal);
    modal.addEventListener('click', function (e) {
        if (e.target === modal) fecharModal();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.classList.contains('aberto')) fecharModal();
    });

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.js-dados-chamado');
        if (!btn) return;

        var numero = btn.getAttribute('data-numero') || '';
        var url = btn.getAttribute('data-url') || '';
        titulo.textContent = 'Dados do Chamado/OS ' + numero;
        conteudo.innerHTML = '<div class="painel-corpo">Carregando...</div>';
        abrirModal();

        fetch(url, { credentials: 'same-origin' })
            .then(function (r) {
                if (!r.ok) throw new Error('Erro ao carregar dados');
                return r.text();
            })
            .then(function (html) {
                conteudo.innerHTML = html;
            })
            .catch(function () {
                conteudo.innerHTML = '<div class="painel-corpo">Nao foi possivel carregar os dados.</div>';
            });
    });
})();
</script>
