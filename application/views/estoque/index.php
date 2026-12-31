<?php
$tem_filtro = $filtros['busca'] !== '' || $filtros['grupo'] !== '' || $filtros['subgrupo'] !== ''
           || $filtros['estante'] !== '' || $filtros['prateleira'] !== '' || $filtros['situacao'] !== '';
?>
<style>
.cartoes-estoque .cartao { padding:10px 12px; }
.cartoes-estoque .rotulo { font-size:10px; }
.cartoes-estoque .valor { font-size:20px; margin-top:4px; }
.cartoes-estoque .detalhe { font-size:10px; margin-top:4px; }
</style>

<div class="cartoes-estoque">
    <div class="cartao">
        <div class="rotulo">Produtos</div>
        <div class="valor"><?= numero_br($stats['produtos']) ?></div>
        <div class="detalhe"><?= numero_br($stats['ativos']) ?> ativos</div>
    </div>

    <div class="cartao amarelo">
        <div class="rotulo">Abaixo do mínimo</div>
        <div class="valor"><?= numero_br($stats['abaixo_minimo']) ?></div>
        <div class="detalhe">repor no almoxarifado</div>
    </div>

    <div class="cartao vermelho">
        <div class="rotulo">Sem saldo</div>
        <div class="valor"><?= numero_br($stats['zerados']) ?></div>
        <div class="detalhe">saldo zero</div>
    </div>

    <div class="cartao verde">
        <div class="rotulo">Valor em estoque</div>
        <div class="valor"><?= moeda_br($stats['valor_estoque']) ?></div>
        <div class="detalhe">custo x saldo</div>
    </div>

    <div class="cartao">
        <div class="rotulo">Movimentos no mês</div>
        <div class="valor"><?= numero_br($stats['movimentos_mes']) ?></div>
        <div class="detalhe">entradas, saídas e ajustes</div>
    </div>
</div>

<div class="painel">
    <div class="painel-cabecalho">
        <h3>Saldos em estoque</h3>
    </div>

    <div class="painel-corpo">
        <form method="get" action="<?= site_url('estoque') ?>" class="filtros" id="form-filtros-estoque" style="align-items:flex-end;">
            <div class="campo" style="min-width:380px; flex:2 1 320px;">
                <label for="filtro-busca" style="display:block; margin-bottom:4px;">C&oacute;digo ou descri&ccedil;&atilde;o</label>
                <input type="text" name="busca" id="filtro-busca" value="<?= html_escape($filtros['busca']) ?>" placeholder="C&oacute;digo ou descri&ccedil;&atilde;o do produto..." style="width:100%; min-width:0;">
            </div>

            <div class="campo" style="min-width:220px;">
                <label for="filtro-grupo" style="display:block; margin-bottom:4px;">Grupo</label>
                <select name="grupo" id="filtro-grupo" style="width:100%; min-width:220px;">
                    <option value="">Todos</option>
                    <?php foreach ($grupos as $g): ?>
                        <option value="<?= html_escape($g['codigo']) ?>" <?= (string) $g['codigo'] === $filtros['grupo'] ? 'selected' : '' ?>>
                            <?= html_escape($g['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo" style="min-width:220px;">
                <label for="filtro-subgrupo" style="display:block; margin-bottom:4px;">Subgrupo</label>
                <select name="subgrupo" id="filtro-subgrupo" style="width:100%; min-width:220px;">
                    <option value="">Todos</option>
                    <?php foreach ($subgrupos as $sg): ?>
                        <option value="<?= html_escape($sg['codigo']) ?>" <?= (string) $sg['codigo'] === $filtros['subgrupo'] ? 'selected' : '' ?>>
                            <?= html_escape($sg['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo" style="min-width:170px;">
                <label for="filtro-situacao" style="display:block; margin-bottom:4px;">Situa&ccedil;&atilde;o</label>
                <select name="situacao" id="filtro-situacao" style="width:100%; min-width:170px;">
                    <option value="">Todas</option>
                    <option value="ativos"   <?= $filtros['situacao'] === 'ativos' ? 'selected' : '' ?>>Somente ativos</option>
                    <option value="inativos" <?= $filtros['situacao'] === 'inativos' ? 'selected' : '' ?>>Inativos</option>
                    <option value="abaixo"   <?= $filtros['situacao'] === 'abaixo' ? 'selected' : '' ?>>Abaixo do mínimo</option>
                    <option value="zerado"   <?= $filtros['situacao'] === 'zerado' ? 'selected' : '' ?>>Saldo zero</option>
                    <option value="saldo"    <?= $filtros['situacao'] === 'saldo' ? 'selected' : '' ?>>Com saldo</option>
                </select>
            </div>

            <div class="campo" style="min-width:200px;">
                <label for="filtro-estante" style="display:block; margin-bottom:4px;">Estante</label>
                <select name="estante" id="filtro-estante" style="width:100%; min-width:200px;">
                    <option value="">Todas</option>
                    <?php foreach ($estantes as $e): ?>
                        <option value="<?= (int) $e['codigo'] ?>" <?= (string) $e['codigo'] === $filtros['estante'] ? 'selected' : '' ?>>
                            <?= html_escape($e['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo" style="min-width:200px;">
                <label for="filtro-prateleira" style="display:block; margin-bottom:4px;">Prateleira</label>
                <select name="prateleira" id="filtro-prateleira" style="width:100%; min-width:200px;">
                    <option value="">Todas</option>
                    <?php foreach ($prateleiras as $pr): ?>
                        <option value="<?= (int) $pr['codigo'] ?>" <?= (string) $pr['codigo'] === $filtros['prateleira'] ? 'selected' : '' ?>>
                            <?= html_escape($pr['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="botao secundario">Pesquisar</button>
            <a class="botao secundario" href="<?= site_url('estoque') ?>">Limpar</a>
        </form>
    </div>

    <div class="tabela-wrap">
        <table class="tabela" style="font-size:12px;">
            <thead>
                <tr>
                    <th style="width:90px">C&oacute;digo</th>
                    <th>Produto</th>
                    <th style="width:170px">Grupo</th>
                    <th style="width:170px">Subgrupo</th>
                    <th style="width:150px">Estante</th>
                    <th style="width:150px">Prateleira</th>
                    <th class="centro" style="width:90px">Saldo</th>
                    <th class="centro" style="width:90px">Situa&ccedil;&atilde;o</th>
                    <th class="centro" style="width:190px">A&ccedil;&otilde;es</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($registros)): ?>
                    <tr><td colspan="9" class="vazio">Nenhum produto encontrado.</td></tr>
                <?php else: ?>
                    <?php foreach ($registros as $r): ?>
                        <?php
                        $saldo  = (int) $r['saldo'];
                        $minimo = (int) $r['estoque_minimo'];
                        $abaixo = bd_bool($r['ativo']) && $saldo <= $minimo;
                        $ativo  = bd_bool($r['ativo']);
                        $tem_mov = bd_bool($r['tem_movimentos']);
                        ?>
                        <tr>
                            <td style="color:#1a1a1a;"><?= (int) $r['id'] ?></td>
                            <td>
                                <a href="<?= site_url('estoque/ver/' . $r['id']) ?>"><strong><?= html_escape($r['descricao']) ?></strong></a>
                            </td>
                            <td><?= html_escape($r['grupo_nome'] ? $r['grupo_nome'] : '') ?></td>
                            <td><?= html_escape($r['subgrupo_nome'] ? $r['subgrupo_nome'] : '') ?></td>
                            <td><?= html_escape($r['estante_nome'] ? $r['estante_nome'] : '') ?></td>
                            <td><?= html_escape($r['prateleira_nome'] ? $r['prateleira_nome'] : '') ?></td>
                            <td class="centro">
                                <?php if ($saldo <= 0): ?>
                                    <span class="badge erro"><?= numero_br($saldo) ?></span>
                                <?php elseif ($abaixo): ?>
                                    <span class="badge alerta"><?= numero_br($saldo) ?></span>
                                <?php else: ?>
                                    <strong><?= numero_br($saldo) ?></strong>
                                <?php endif; ?>
                            </td>
                            <td class="centro">
                                <?php if ($ativo): ?>
                                    <span class="badge ok">Ativo</span>
                                <?php else: ?>
                                    <span class="badge off">Inativo</span>
                                <?php endif; ?>
                            </td>
                            <td class="centro">
                                <div style="display:flex; gap:6px; justify-content:center;">
                                    <a class="botao sucesso pequeno" href="<?= site_url('estoque/ver/' . $r['id']) ?>">Abrir</a>
                                    <?php if ($tem_mov): ?>
                                        <button type="button" class="botao secundario pequeno btn-mov-produto" data-url="<?= site_url('estoque/movimentos_produto/' . $r['id'] . '?modal=1') ?>">Movimentos</button>
                                    <?php else: ?>
                                        <button type="button" class="botao secundario pequeno" disabled title="Produto sem movimenta&ccedil;&atilde;o">Movimentos</button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php $this->load->view('layouts/paginacao', array(
        'pag'   => $pag,
        'base'  => site_url('estoque'),
        'busca' => $filtros['busca'],
        'ordem' => '',
        'extra' => array(
            'grupo'     => $filtros['grupo'],
            'subgrupo'  => $filtros['subgrupo'],
            'estante'   => $filtros['estante'],
            'prateleira'=> $filtros['prateleira'],
            'situacao'  => $filtros['situacao'],
        ),
    )); ?>

    <div class="painel-corpo" style="border-top:1px solid #e5e7eb; margin-top:8px; padding-top:14px;">
        <h3 style="margin:0 0 10px 0; font-size:16px;">Relat&oacute;rios de Estoque</h3>
        <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
            <a class="botao secundario" target="_blank"
               href="<?= site_url('estoque/relatorio_grupo_subgrupo?' . http_build_query(array(
                   'busca'      => $filtros['busca'],
                   'grupo'      => $filtros['grupo'],
                   'subgrupo'   => $filtros['subgrupo'],
                   'estante'    => $filtros['estante'],
                   'prateleira' => $filtros['prateleira'],
                   'situacao'   => $filtros['situacao'],
               ))) ?>">
                Estoque Grupo/Subgrupo
            </a>
            <a class="botao secundario" target="_blank"
               href="<?= site_url('estoque/relatorio_alfabetico?' . http_build_query(array(
                   'busca'      => $filtros['busca'],
                   'grupo'      => $filtros['grupo'],
                   'subgrupo'   => $filtros['subgrupo'],
                   'estante'    => $filtros['estante'],
                   'prateleira' => $filtros['prateleira'],
                   'situacao'   => $filtros['situacao'],
               ))) ?>">
                Estoque Alfab&eacute;tico
            </a>
        </div>
    </div>
</div>

<div id="modal-mov-estoque" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:9999; padding:20px;">
    <div style="background:#fff; max-width:1100px; width:100%; margin:20px auto; border-radius:6px; overflow:hidden; box-shadow:0 10px 30px rgba(0,0,0,.25);">
        <div style="display:flex; justify-content:space-between; align-items:center; padding:10px 14px; border-bottom:1px solid #e5e7eb; background:#f8f9fb;">
            <strong>Movimentos do Produto</strong>
            <button type="button" class="botao secundario pequeno" id="modal-mov-fechar">Fechar</button>
        </div>
        <iframe id="modal-mov-frame" src="about:blank" style="width:100%; height:75vh; border:0; background:#fff;"></iframe>
    </div>
</div>

<script>
(function () {
    var modal = document.getElementById('modal-mov-estoque');
    var frame = document.getElementById('modal-mov-frame');
    var btnFechar = document.getElementById('modal-mov-fechar');
    var botoes = document.querySelectorAll('.btn-mov-produto');

    function abrir(url) {
        if (!modal || !frame) return;
        frame.src = url;
        modal.style.display = 'block';
    }
    function fechar(recarregar) {
        if (!modal || !frame) return;
        frame.src = 'about:blank';
        modal.style.display = 'none';
        if (recarregar) window.location.reload();
    }

    for (var i = 0; i < botoes.length; i++) {
        botoes[i].addEventListener('click', function () {
            abrir(this.getAttribute('data-url'));
        });
    }
    if (btnFechar) btnFechar.addEventListener('click', function () { fechar(true); });
window.addEventListener('message', function (e) {
        if (e.data && e.data.type === 'fechar-modal-estoque') {
            fechar(true);
        }
    });
})();
</script>

<script>
(function () {
    var form = document.getElementById('form-filtros-estoque');
    var grupo = document.getElementById('filtro-grupo');
    var estante = document.getElementById('filtro-estante');
    if (!form) return;
    if (grupo) {
        grupo.addEventListener('change', function () {
            var sub = document.getElementById('filtro-subgrupo');
            if (sub) sub.value = '';
            form.submit();
        });
    }
    if (estante) {
        estante.addEventListener('change', function () {
            var pr = document.getElementById('filtro-prateleira');
            if (pr) pr.value = '';
            form.submit();
        });
    }
})();
</script>
