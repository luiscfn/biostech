<?php
$filtros = isset($filtros) ? $filtros : array();
$situacao = isset($filtros['situacao']) ? $filtros['situacao'] : '';
$especial = isset($filtros['especial']) ? $filtros['especial'] : '';
$cidade = isset($filtros['cidade']) ? $filtros['cidade'] : '';
$classificacao = isset($filtros['classificacao']) ? $filtros['classificacao'] : '';
$voltar_lista = retorno_atual();
$tem_filtro = ($busca !== '' || $situacao !== '' || $especial !== '' || $cidade !== '' || $classificacao !== '');
$qs = http_build_query(array_filter(array(
    'busca' => $busca,
    'situacao' => $situacao,
    'especial' => $especial,
    'cidade' => $cidade,
    'classificacao' => $classificacao,
)));
?>
<style>
#form-filtro-clientes .btn-filtro-cliente {
    width: 134px;
    min-width: 134px;
    padding-left: 0;
    padding-right: 0;
    justify-content: center;
    font-family: inherit;
}
</style>
<div class="painel">
    <div class="painel-cabecalho">
        <h3>Clientes</h3>
    </div>

    <div class="painel-corpo">
        <form method="get" action="<?= site_url('clientes') ?>" id="form-filtro-clientes">
            <div class="filtros" style="flex-wrap:wrap; gap:10px 22px; align-items:flex-end; margin-bottom:10px;">
                <div class="campo" style="min-width:300px; flex:1 1 300px; max-width:500px;">
                    <label style="display:block; margin-bottom:4px;">Cliente</label>
                    <input type="text" name="busca" id="filtro_busca" value="<?= html_escape($busca) ?>" placeholder="Nome do cliente...">
                </div>

                <div class="campo" style="min-width:210px; width:230px;">
                    <label style="display:block; margin-bottom:4px;">Tipo</label>
                    <select name="especial" id="filtro_especial" style="min-width:0; width:100%;">
                        <option value="">Todos</option>
                        <option value="sim" <?= $especial === 'sim' ? 'selected' : '' ?>>Somente Clientes especiais</option>
                    </select>
                </div>

                <div class="campo" style="min-width:130px; width:130px;">
                    <label style="display:block; margin-bottom:4px;">Situação</label>
                    <select name="situacao" id="filtro_situacao" style="min-width:0; width:100%;">
                        <option value="">Todos</option>
                        <option value="ativos" <?= $situacao === 'ativos' ? 'selected' : '' ?>>Ativos</option>
                        <option value="inativos" <?= $situacao === 'inativos' ? 'selected' : '' ?>>Inativos</option>
                    </select>
                </div>

                <div style="display:flex; gap:8px; align-items:flex-end; flex-wrap:wrap; margin-left:auto;">
                    <a class="botao btn-filtro-cliente sucesso" href="<?= html_escape(url_retorno(site_url('clientes/novo'), $voltar_lista)) ?>">+ Novo Cliente</a>
                    <a class="botao secundario btn-filtro-cliente" href="<?= site_url('clientes/relatorio_alfabetico' . ($qs ? '?' . $qs : '')) ?>" target="_blank" id="btn-relatorio-clientes">Imprimir Clientes</a>
                </div>
            </div>

            <div class="filtros" style="flex-wrap:wrap; gap:10px 22px; align-items:flex-end;">
                <div class="campo" style="min-width:300px; flex:1 1 300px; max-width:500px;">
                    <label style="display:block; margin-bottom:4px;">Cidade</label>
                    <input type="text" name="cidade" id="filtro_cidade" value="<?= html_escape($cidade) ?>" placeholder="Cidade">
                </div>

                <div class="campo" style="min-width:210px; width:230px;">
                    <label style="display:block; margin-bottom:4px;">Classificação</label>
                    <select name="classificacao" id="filtro_classificacao" style="min-width:0; width:100%;">
                        <option value="">Todos</option>
                        <option value="fisica" <?= $classificacao === 'fisica' ? 'selected' : '' ?>>Pessoa Física</option>
                        <option value="juridica" <?= $classificacao === 'juridica' ? 'selected' : '' ?>>Pessoa Jurídica</option>
                    </select>
                </div>

                <div class="campo" style="min-width:130px; width:130px;">
                    <label style="display:block; margin-bottom:4px;">Ordenar</label>
                    <select name="ordem" id="filtro_ordem" style="min-width:0; width:100%;">
                        <option value="nome"    <?= $ordem === 'nome' ? 'selected' : '' ?>>Nome</option>
                        <option value="cidade"  <?= $ordem === 'cidade' ? 'selected' : '' ?>>Cidade</option>
                        <option value="uf"      <?= $ordem === 'uf' ? 'selected' : '' ?>>UF</option>
                        <option value="recente" <?= $ordem === 'recente' ? 'selected' : '' ?>>Mais recentes</option>
                    </select>
                </div>

                <div style="display:flex; gap:8px; align-items:flex-end; flex-wrap:wrap; margin-left:auto;">
                    <button type="submit" class="botao btn-filtro-cliente">Pesquisar</button>
                    <button type="button" class="botao secundario btn-filtro-cliente" id="btn-limpar-filtros-clientes">Limpar</button>
                </div>
            </div>
        </form>
        <script>
        (function(){
            var btn = document.getElementById('btn-limpar-filtros-clientes');
            if (btn) {
                btn.addEventListener('click', function(){
                    var form = document.getElementById('form-filtro-clientes');
                    if (!form) return;
                    ['filtro_busca','filtro_cidade'].forEach(function(id){ var el=document.getElementById(id); if(el) el.value=''; });
                    ['filtro_situacao','filtro_especial','filtro_classificacao','filtro_ordem'].forEach(function(id){ var el=document.getElementById(id); if(el) el.value = (id==='filtro_ordem'?'nome':''); });
                    form.submit();
                });
            }

            var rel = document.getElementById('btn-relatorio-clientes');
            if (rel) {
                rel.addEventListener('click', function(e){
                    e.preventDefault();
                    var params = new URLSearchParams();
                    var map = {busca:'filtro_busca', situacao:'filtro_situacao', especial:'filtro_especial', cidade:'filtro_cidade', classificacao:'filtro_classificacao'};
                    Object.keys(map).forEach(function(k){
                        var el = document.getElementById(map[k]);
                        if (el && el.value) params.set(k, el.value);
                    });
                    var url = '<?= site_url('clientes/relatorio_alfabetico') ?>';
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
                    <th>Nome</th>
                    <th style="width:190px">Cidade</th>
                    <th class="centro" style="width:55px">UF</th>
                    <th style="width:150px">Telefone</th>
                    <th style="width:120px">Situação</th>
                    <th class="centro" style="width:90px">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($registros)): ?>
                    <tr><td colspan="7" class="vazio">Nenhum cliente encontrado.</td></tr>
                <?php else: ?>
                    <?php foreach ($registros as $r): ?>
                        <tr>
                            <td class="num"><?= (int) $r['id'] ?></td>
                            <td>
                                <a href="<?= html_escape(url_retorno(site_url('clientes/ver/' . $r['id']), $voltar_lista)) ?>"><strong><?= html_escape($r['nome']) ?></strong></a>
                                <?php if ( ! empty($r['fornecedor_codigo'])): ?>
                                    <a class="badge info" style="text-decoration:none"
                                       href="<?= site_url('fornecedores/editar/' . (int) $r['fornecedor_codigo']) ?>"
                                       title="Abrir o cadastro deste fornecedor">Também fornecedor</a>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= html_escape($r['cidade'] ? $r['cidade'] : '-') ?>
                            </td>
                            <td class="centro">
                                <?= html_escape($r['uf'] ? $r['uf'] : '-') ?>
                            </td>
                            <td>
                                <?= html_escape($r['celular'] ? $r['celular'] : ($r['telefone'] ? $r['telefone'] : '-')) ?>
                            </td>
                            <td>
                                <?php if (bd_bool($r['ativo'])): ?>
                                    <span class="badge ok">Ativo</span>
                                <?php else: ?>
                                    <span class="badge off">Inativo</span>
                                <?php endif; ?>
                            </td>
                            <td class="centro">
                                <a class="botao sucesso pequeno" href="<?= html_escape(url_retorno(site_url('clientes/ver/' . $r['id']), $voltar_lista)) ?>">Editar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php $this->load->view('layouts/paginacao', array(
        'pag'   => $pag,
        'base'  => site_url('clientes'),
        'busca' => $busca,
        'ordem' => $ordem,
        'extra' => array_filter(array(
            'situacao' => $situacao,
            'especial' => $especial,
            'cidade' => $cidade,
            'classificacao' => $classificacao,
        )),
    )); ?>
</div>
