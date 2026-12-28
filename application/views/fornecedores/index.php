<?php
$filtros = isset($filtros) ? $filtros : array();
$situacao = isset($filtros['situacao']) ? $filtros['situacao'] : '';
$cidade = isset($filtros['cidade']) ? $filtros['cidade'] : '';
$tem_filtro = ($busca !== '' || $situacao !== '' || $cidade !== '');
$qs = http_build_query(array_filter(array(
    'busca' => $busca,
    'situacao' => $situacao,
    'cidade' => $cidade,
)));
?>
<div class="painel">
    <div class="painel-cabecalho">
        <h3>Fornecedores</h3>
    </div>

    <div class="painel-corpo">
        <form method="get" action="<?= site_url('fornecedores') ?>" id="form-filtro-fornecedores">
            <div class="filtros" style="flex-wrap:wrap; gap:10px 22px; align-items:flex-end; margin-bottom:10px;">
                <div class="campo" style="min-width:300px; flex:0 1 500px;">
                    <label style="display:block; margin-bottom:4px;">Fornecedor</label>
                    <input type="text" name="busca" id="filtro_busca" value="<?= html_escape($busca) ?>" placeholder="Nome, fantasia, CNPJ ou cidade...">
                </div>

                <div class="campo" style="min-width:130px; width:150px;">
                    <label style="display:block; margin-bottom:4px;">Situação</label>
                    <select name="situacao" id="filtro_situacao" style="min-width:0; width:100%;">
                        <option value="">Todos</option>
                        <option value="ativos" <?= $situacao === 'ativos' ? 'selected' : '' ?>>Ativos</option>
                        <option value="inativos" <?= $situacao === 'inativos' ? 'selected' : '' ?>>Inativos</option>
                    </select>
                </div>

                <div class="campo" style="min-width:200px; flex:0 1 240px;">
                    <label style="display:block; margin-bottom:4px;">Cidade</label>
                    <input type="text" name="cidade" id="filtro_cidade" value="<?= html_escape($cidade) ?>" placeholder="Cidade">
                </div>

                <div class="campo" style="min-width:130px; width:150px;">
                    <label style="display:block; margin-bottom:4px;">Ordenar</label>
                    <select name="ordem" id="filtro_ordem" style="min-width:0; width:100%;">
                        <option value="nome"    <?= $ordem === 'nome' ? 'selected' : '' ?>>Nome</option>
                        <option value="cidade"  <?= $ordem === 'cidade' ? 'selected' : '' ?>>Cidade</option>
                        <option value="recente" <?= $ordem === 'recente' ? 'selected' : '' ?>>Mais recentes</option>
                    </select>
                </div>
            </div>

            <div class="filtros" style="flex-wrap:wrap; gap:10px 22px; align-items:flex-end;">
                <div style="display:flex; gap:8px; align-items:flex-end; flex-wrap:wrap;">
                    <button type="submit" class="botao">Pesquisar</button>
                    <button type="button" class="botao secundario" id="btn-limpar-filtros-fornecedores">Limpar</button>
                    <a class="botao sucesso" href="<?= site_url('fornecedores/novo') ?>">+ Novo Fornecedor</a>
                    <a class="botao secundario" href="<?= site_url('fornecedores/relatorio_alfabetico' . ($qs ? '?' . $qs : '')) ?>" target="_blank" id="btn-relatorio-fornecedores">Imprimir Fornecedores</a>
                </div>
            </div>
        </form>
        <script>
        (function(){
            var btn = document.getElementById('btn-limpar-filtros-fornecedores');
            if (btn) {
                btn.addEventListener('click', function(){
                    var form = document.getElementById('form-filtro-fornecedores');
                    if (!form) return;
                    ['filtro_busca','filtro_cidade'].forEach(function(id){ var el=document.getElementById(id); if(el) el.value=''; });
                    ['filtro_situacao','filtro_ordem'].forEach(function(id){ var el=document.getElementById(id); if(el) el.value = (id==='filtro_ordem'?'nome':''); });
                    form.submit();
                });
            }

            var rel = document.getElementById('btn-relatorio-fornecedores');
            if (rel) {
                rel.addEventListener('click', function(e){
                    e.preventDefault();
                    var params = new URLSearchParams();
                    var map = {busca:'filtro_busca', situacao:'filtro_situacao', cidade:'filtro_cidade'};
                    Object.keys(map).forEach(function(k){
                        var el = document.getElementById(map[k]);
                        if (el && el.value) params.set(k, el.value);
                    });
                    var url = '<?= site_url('fornecedores/relatorio_alfabetico') ?>';
                    var qs = params.toString();
                    window.open(qs ? (url + '?' + qs) : url, '_blank');
                });
            }
        })();
        </script>
    </div>

    <div class="tabela-wrap">
        <table class="tabela">
            <thead>
                <tr>
                    <th style="width:80px">Código</th>
                    <th>Razão social</th>
                    <th style="width:190px">Cidade</th>
                    <th class="centro" style="width:55px">UF</th>
                    <th style="width:130px">Fone</th>
                    <th style="width:150px">Contato</th>
                    <th style="width:140px">Situação</th>
                    <th class="centro" style="width:90px">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($registros)): ?>
                    <tr><td colspan="8" class="vazio">Nenhum fornecedor encontrado.</td></tr>
                <?php else: ?>
                    <?php foreach ($registros as $r): ?>
                        <tr>
                            <td class="num"><?= (int) $r['codigo'] ?></td>
                            <td>
                                <a href="<?= site_url('fornecedores/editar/' . (int) $r['codigo']) ?>"><strong><?= html_escape($r['razao_social']) ?></strong></a>
                                <?php if ($r['nome_fantasia']): ?>
                                    <div class="ajuda"><?= html_escape($r['nome_fantasia']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?= html_escape($r['cidade'] ? $r['cidade'] : '-') ?></td>
                            <td class="centro"><?= html_escape($r['uf'] ? $r['uf'] : '-') ?></td>
                            <td><?= html_escape($r['fone'] ? $r['fone'] : '-') ?></td>
                            <td><?= html_escape($r['contato'] ? $r['contato'] : '-') ?></td>
                            <td>
                                <?php if (bd_bool($r['ativo'])): ?>
                                    <span class="badge ok">Ativo</span>
                                <?php else: ?>
                                    <span class="badge off">Inativo</span>
                                <?php endif; ?>

                                <?php if ( ! empty($r['cliente_id'])): ?>
                                    <a class="badge info" style="text-decoration:none"
                                       href="<?= site_url('clientes/ver/' . (int) $r['cliente_id']) ?>"
                                       title="Abrir o cliente vinculado">Também cliente</a>
                                <?php endif; ?>
                            </td>
                            <td class="centro">
                                <a class="botao sucesso pequeno" href="<?= site_url('fornecedores/editar/' . (int) $r['codigo']) ?>">Editar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php $this->load->view('layouts/paginacao', array(
        'pag'   => $pag,
        'base'  => site_url('fornecedores'),
        'busca' => $busca,
        'situacao' => $situacao,
        'cidade' => $cidade,
        'ordem' => $ordem,
    )); ?>
</div>
