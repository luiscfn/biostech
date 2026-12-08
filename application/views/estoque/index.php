<?php
$tem_filtro = $filtros['busca'] !== '' || $filtros['grupo'] !== '' || $filtros['subgrupo'] !== ''
           || $filtros['estante'] !== '' || $filtros['prateleira'] !== '' || $filtros['situacao'] !== '';
?>

<div class="cartoes-estoque">
    <div class="cartao">
        <div class="rotulo">Produtos</div>
        <div class="valor"><?= numero_br($stats['produtos']) ?></div>
        <div class="detalhe"><?= numero_br($stats['ativos']) ?> ativos</div>
    </div>

    <div class="cartao amarelo">
        <div class="rotulo">Abaixo do minimo</div>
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
        <div class="rotulo">Movimentos no mes</div>
        <div class="valor"><?= numero_br($stats['movimentos_mes']) ?></div>
        <div class="detalhe">entradas, saidas e ajustes</div>
    </div>
</div>

<div class="painel">
    <div class="painel-cabecalho">
        <h3>Saldos em estoque</h3>

        <div class="acoes-ficha">
            <a class="botao secundario pequeno" href="<?= site_url('estoque/movimentos') ?>">Movimentos</a>
            <a class="botao secundario pequeno" href="<?= site_url('estoque/fornecedores') ?>">Fornecedores</a>
            <a class="botao secundario pequeno" href="<?= site_url('estoque/catalogos') ?>">Catalogos</a>
            <a class="botao secundario pequeno" href="<?= site_url('estoque/ajuste') ?>">Ajuste</a>
            <a class="botao secundario pequeno" href="<?= site_url('estoque/saida') ?>">- Sa&iacute;da</a>
            <a class="botao pequeno" href="<?= site_url('estoque/entrada') ?>">+ Entrada</a>
        </div>
    </div>

    <div class="painel-corpo">
        <form method="get" action="<?= site_url('estoque') ?>" class="filtros" id="form-filtros-estoque">
            <input type="text" name="busca" value="<?= html_escape($filtros['busca']) ?>" placeholder="C&oacute;digo ou descri&ccedil;&atilde;o do produto..." style="min-width:380px;flex:2;">

            <select name="grupo" id="filtro-grupo" style="min-width:220px;">
                <option value="">Grupo</option>
                <?php foreach ($grupos as $g): ?>
                    <option value="<?= html_escape($g['codigo']) ?>" <?= (string) $g['codigo'] === $filtros['grupo'] ? 'selected' : '' ?>>
                        <?= html_escape($g['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="subgrupo" id="filtro-subgrupo" style="min-width:220px;">
                <option value="">Subgrupo</option>
                <?php foreach ($subgrupos as $sg): ?>
                    <option value="<?= html_escape($sg['codigo']) ?>" <?= (string) $sg['codigo'] === $filtros['subgrupo'] ? 'selected' : '' ?>>
                        <?= html_escape($sg['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="situacao" style="min-width:170px;">
                <option value="">Situa&ccedil;&atilde;o</option>
                <option value="ativos"   <?= $filtros['situacao'] === 'ativos' ? 'selected' : '' ?>>Somente ativos</option>
                <option value="inativos" <?= $filtros['situacao'] === 'inativos' ? 'selected' : '' ?>>Inativos</option>
                <option value="abaixo"   <?= $filtros['situacao'] === 'abaixo' ? 'selected' : '' ?>>Abaixo do minimo</option>
                <option value="zerado"   <?= $filtros['situacao'] === 'zerado' ? 'selected' : '' ?>>Saldo zero</option>
                <option value="saldo"    <?= $filtros['situacao'] === 'saldo' ? 'selected' : '' ?>>Com saldo</option>
            </select>

            <div style="display:flex; gap:8px; align-items:center; flex-wrap:nowrap;">
                <select name="estante" id="filtro-estante" style="min-width:200px;">
                    <option value="">Estante</option>
                    <?php foreach ($estantes as $e): ?>
                        <option value="<?= (int) $e['codigo'] ?>" <?= (string) $e['codigo'] === $filtros['estante'] ? 'selected' : '' ?>>
                            <?= html_escape($e['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="prateleira" id="filtro-prateleira" style="min-width:200px;">
                    <option value="">Prateleira</option>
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
        <table class="tabela">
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
                    <th class="centro" style="width:90px">A&ccedil;&otilde;es</th>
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
                                <a class="botao secundario pequeno" href="<?= site_url('estoque/ver/' . $r['id']) ?>">Abrir</a>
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
</div>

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
