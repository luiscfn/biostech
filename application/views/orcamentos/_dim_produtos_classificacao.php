<?php
$url_base  = site_url('orcamentos/dimensionamento/' . $registro['numero']);
$subgrupo  = $filtros['subgrupo'];
$grupo     = $filtros['grupo'];

$nomes_subgrupos = array();

foreach ($subgrupos as $sg)
{
    $nomes_subgrupos[ltrim($sg['grupo_codigo'], '0') . '|' . ltrim($sg['codigo'], '0')] = $sg['nome'];
}

$produtos_map = array();

foreach ($produtos as $p)
{
    $produtos_map[(string) $p['id']] = array(
        'unidade'    => $p['unidade'] ? $p['unidade'] : '',
        'marca'      => $p['marca'] ? $p['marca'] : '',
        'cor'        => isset($p['cor']) && $p['cor'] ? $p['cor'] : '',
        'referencia' => isset($p['descricao']) && $p['descricao'] ? $p['descricao'] : '',
        'codigo'     => $p['codigo'] ? $p['codigo'] : (string) $p['id'],
        'saldo'      => numero_br($p['saldo'], 2),
    );
}

$total_classificacao = 0.0;

foreach ($itens_classificacao as $item)
{
    $total_classificacao += (float) $item['total_venda'];
}
?>
<div class="painel-corpo">
    <h4 class="secao-titulo destaque titulo-grande"><?= html_escape($classificacao['rotulo']) ?></h4>

    <?php if ($pode_editar): ?>
        <div class="bloco-inclusao">
            <h4 class="secao-titulo" id="dim-class-titulo">Incluir produto</h4>

            <?= form_open('orcamentos/dim_adicionar_item_classificacao/' . $registro['numero'], array('id' => 'form-class-produto')) ?>
                <input type="hidden" name="aba" value="<?= html_escape($aba) ?>">
                <input type="hidden" name="grupo" value="<?= html_escape($grupo) ?>">
                <input type="hidden" name="subgrupo" value="<?= html_escape($subgrupo) ?>">
                <input type="hidden" name="valor_compra" id="class-valor-compra" value="">
                <input type="hidden" name="valor_venda" id="class-valor-venda" value="">

                <div class="form-grid">
                    <div class="campo quarto" id="wrap-class-subgrupo">
                        <label for="class-subgrupo">Subgrupo</label>
                        <select name="subgrupo_select" id="class-subgrupo">
                            <option value="">Selecione o subgrupo</option>
                            <?php foreach ($subgrupos as $sg): ?>
                                <?php $codigo_sg = ltrim($sg['codigo'], '0') ?>
                                <option value="<?= html_escape($codigo_sg) ?>" <?= $codigo_sg === $subgrupo ? 'selected' : '' ?>>
                                    <?= html_escape($sg['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="campo oitavo" id="wrap-class-produto">
                        <label for="class-produto">Produto</label>
                        <select name="produto_id" id="class-produto" <?= $subgrupo === '' ? 'disabled' : '' ?>>
                            <option value=""><?= $subgrupo === '' ? 'Selecione o subgrupo' : 'Selecione o produto' ?></option>
                            <?php foreach ($produtos as $p): ?>
                                <option value="<?= (int) $p['id'] ?>"><?= html_escape($p['descricao']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="campo curto">
                        <label>Unidade</label>
                        <input type="text" id="class-unidade" value="" readonly>
                    </div>
                    <div class="campo curto">
                        <label for="class-cor">Cor</label>
                        <input type="text" name="cor" id="class-cor" maxlength="30" placeholder="Informe a cor">
                    </div>
                    <div class="campo quarto">
                        <label>Marca</label>
                        <input type="text" id="class-marca" value="" readonly>
                    </div>
                    <div class="campo curto">
                        <label>Referencia</label>
                        <input type="text" id="class-referencia" value="" readonly>
                    </div>
                    <div class="campo micro">
                        <label>ESTOQUE</label>
                        <input type="text" id="class-estoque" value="0,00" readonly>
                    </div>
                    <div class="campo micro">
                        <label for="class-quantidade">Quantidade</label>
                        <input type="number" name="quantidade" id="class-quantidade" min="1" step="1" value="1" required>
                    </div>
                    <div class="campo quarto" style="align-self:end">
                        <div style="display:flex; gap:8px; align-items:center;">
                            <button type="submit" class="botao sucesso" id="class-submit" <?= $subgrupo === '' ? 'disabled' : '' ?>>Incluir Produto</button>
                            <button type="button" class="botao secundario" id="class-cancelar">Cancelar</button>
                        </div>
                    </div>
                </div>
            <?= form_close() ?>
        </div>
    <?php endif; ?>

    <div class="tabela-wrap tabela-rolagem classificacao-rolagem rolagem-quatro">
        <table class="tabela tabela-classificacao">
            <thead>
                <tr>
                    <th style="width:140px">Subgrupo</th>
                    <th>Produto</th>
                    <th style="width:110px">Marca</th>
                    <th class="centro" style="width:75px">UND</th>
                    <th class="num" style="width:85px">VALOR</th>
                    <th class="num" style="width:70px">QTDE</th>
                    <th class="num" style="width:90px">TOTAL</th>
                    <?php if ($pode_editar): ?>
                        <th class="centro" style="width:140px">Ações</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($itens_classificacao)): ?>
                    <tr><td colspan="<?= $pode_editar ? 8 : 7 ?>" class="vazio">Nenhum produto incluído nesta classificação.</td></tr>
                <?php else: ?>
                    <?php foreach ($itens_classificacao as $item): ?>
                        <?php
                        $form_id   = 'dim-class-item-' . (int) $item['id'];
                        $chave_sg  = ltrim((string) $item['grupo_efetivo'], '0') . '|' . ltrim((string) $item['subgrupo_efetivo'], '0');
                        $nome_sg   = isset($nomes_subgrupos[$chave_sg]) ? $nomes_subgrupos[$chave_sg] : '';
                        ?>
                        <tr>
                            <td><?= $nome_sg !== '' ? html_escape($nome_sg) : '' ?></td>
                            <td><strong><?= html_escape($item['descricao_produto'] ? $item['descricao_produto'] : $item['descricao']) ?></strong></td>
                            <td><?= html_escape($item['produto_marca'] ? $item['produto_marca'] : '') ?></td>
                            <td class="centro"><?= html_escape($item['produto_unidade'] ? $item['produto_unidade'] : '') ?></td>
                            <td class="num"><?= moeda_br($item['valor_venda']) ?></td>
                            <td class="num"><?= numero_br($item['quantidade']) ?></td>
                            <td class="num"><strong><?= moeda_br($item['total_venda']) ?></strong></td>
                            <?php if ($pode_editar): ?>
                                <td class="centro acoes-cell">
                                    <div class="acoes-linha">
                                        <button type="button"
                                                class="botao sucesso pequeno js-editar-dim-item"
                                                data-id="<?= (int) $item['id'] ?>"
                                                data-produto-id="<?= (int) $item['produto_id'] ?>"
                                                data-produto="<?= html_escape($item['descricao_produto'] ? $item['descricao_produto'] : $item['descricao']) ?>"
                                                data-subgrupo="<?= html_escape($item['subgrupo_efetivo']) ?>"
                                                data-subgrupo-nome="<?= html_escape($nome_sg) ?>"
                                                data-referencia="<?= html_escape($item['descricao_produto'] ? $item['descricao_produto'] : $item['descricao']) ?>"
                                                data-unidade="<?= html_escape($item['produto_unidade'] ? $item['produto_unidade'] : '') ?>"
                                                data-marca="<?= html_escape($item['produto_marca'] ? $item['produto_marca'] : '') ?>"
                                                data-quantidade="<?= (int) $item['quantidade'] ?>"
                                                data-valor-compra="<?= number_format((float) $item['valor_compra'], 2, ',', '.') ?>"
                                                data-valor-venda="<?= number_format((float) $item['valor_venda'], 2, ',', '.') ?>"
                                                data-action="<?= site_url('orcamentos/dim_atualizar_item/' . $registro['numero'] . '/' . $item['id']) ?>">
                                            Editar
                                        </button>

                                        <?= form_open('orcamentos/dim_excluir_item/' . $registro['numero'] . '/' . $item['id'], array('class' => 'inline')) ?>
                                            <input type="hidden" name="aba" value="<?= html_escape($aba) ?>">
                                            <input type="hidden" name="grupo" value="<?= html_escape($grupo) ?>">
                                            <input type="hidden" name="subgrupo" value="<?= html_escape($subgrupo) ?>">
                                            <button type="submit" class="botao perigo pequeno" data-confirmar-exclusao="Confirma exclusao do item <?= (int) $item['id'] ?> do Dimensionamento <?= (int) $registro['numero'] ?>?">Excluir</button>
                                        <?= form_close() ?>
                                    </div>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="6" class="num"><strong>Total</strong></td>
                    <td class="num"><strong><?= moeda_br($total_classificacao) ?></strong></td>
                    <?php if ($pode_editar): ?><td></td><?php endif; ?>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<script>
(function () {
    var form = document.getElementById('form-class-produto');
    var selSubgrupo = document.getElementById('class-subgrupo');
    var selProduto  = document.getElementById('class-produto');
    var produtos    = <?= json_encode($produtos_map, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    var titulo = document.getElementById('dim-class-titulo');
    var submit = document.getElementById('class-submit');
    var cancelar = document.getElementById('class-cancelar');
    var wrapSubgrupo = document.getElementById('wrap-class-subgrupo');
    var wrapProduto = document.getElementById('wrap-class-produto');
    var quantidade = document.getElementById('class-quantidade');
    var valorCompra = document.getElementById('class-valor-compra');
    var valorVenda = document.getElementById('class-valor-venda');
    var unidade = document.getElementById('class-unidade');
    var marca = document.getElementById('class-marca');
    var referencia = document.getElementById('class-referencia');
    var estoque = document.getElementById('class-estoque');
    var cor = document.getElementById('class-cor');
    var acaoIncluir = form ? form.getAttribute('action') : '';

    function preencherDetalhes() {
        var produto = produtos[selProduto.value];
        unidade.value = produto ? produto.unidade : '';
        marca.value = produto ? produto.marca : '';
        referencia.value = produto ? (produto.referencia || '') : '';
        estoque.value = produto ? produto.saldo : '0,00';
        if (cor) cor.value = produto ? (produto.cor || '') : '';
    }

    function modoIncluir() {
        if (!form) return;
        form.setAttribute('action', acaoIncluir);
        titulo.textContent = 'Incluir produto';
        submit.textContent = 'Incluir Produto';
        wrapSubgrupo.style.display = '';
        wrapProduto.style.display = '';
        if (selSubgrupo) {
            selSubgrupo.disabled = false;
            selSubgrupo.value = '';
        }
        if (selProduto) {
            selProduto.value = '';
            if (selProduto.options.length) {
                selProduto.options[0].textContent = 'Selecione o subgrupo';
            }
            selProduto.disabled = true;
        }
        quantidade.value = '';
        valorCompra.value = '';
        valorVenda.value = '';
        cor.value = '';
        unidade.value = '';
        marca.value = '';
        referencia.value = '';
        estoque.value = '';
        submit.disabled = true;
    }

    if (selSubgrupo) {
        selSubgrupo.addEventListener('change', function () {
            if (form.getAttribute('action') !== acaoIncluir) return;
            var url = '<?= $url_base ?>?aba=<?= rawurlencode($aba) ?>';
            <?php if ($aba === 'outros'): ?>
                url += '&grupo=<?= rawurlencode($grupo) ?>';
            <?php endif; ?>
            if (this.value) {
                url += '&subgrupo=' + encodeURIComponent(this.value);
            }
            window.location.href = url;
        });
    }

    if (selProduto) {
        selProduto.addEventListener('change', preencherDetalhes);
        preencherDetalhes();
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.js-editar-dim-item');
        if (!btn || !form) return;

        form.setAttribute('action', btn.getAttribute('data-action'));
        titulo.textContent = 'Editar produto';
        submit.textContent = 'Salvar Alterações';
        submit.disabled = false;
        wrapSubgrupo.style.display = '';
        wrapProduto.style.display = '';

        var produtoId = btn.getAttribute('data-produto-id') || '';
        var produto = produtos[produtoId];
        var subgrupoId = btn.getAttribute('data-subgrupo') || '';

        if (selSubgrupo) {
            if (subgrupoId && !selSubgrupo.querySelector('option[value="' + subgrupoId + '"]')) {
                var optSg = document.createElement('option');
                optSg.value = subgrupoId;
                optSg.textContent = btn.getAttribute('data-subgrupo-nome') || subgrupoId;
                selSubgrupo.appendChild(optSg);
            }
            if (subgrupoId) { selSubgrupo.value = subgrupoId; }
            selSubgrupo.disabled = true;
        }

        if (selProduto) {
            if (produtoId && !selProduto.querySelector('option[value="' + produtoId + '"]')) {
                var optProduto = document.createElement('option');
                optProduto.value = produtoId;
                optProduto.textContent = btn.getAttribute('data-produto') || produtoId;
                selProduto.appendChild(optProduto);
            }
            if (produtoId) { selProduto.value = produtoId; }
            selProduto.disabled = true;
        }

        unidade.value = btn.getAttribute('data-unidade') || (produto ? produto.unidade : '');
        marca.value = btn.getAttribute('data-marca') || (produto ? produto.marca : '');
        referencia.value = btn.getAttribute('data-referencia') || (produto ? produto.referencia : '');
        estoque.value = produto ? produto.saldo : '0,00';
        quantidade.value = btn.getAttribute('data-quantidade') || '1';
        valorCompra.value = btn.getAttribute('data-valor-compra') || '';
        valorVenda.value = btn.getAttribute('data-valor-venda') || '';
        if (cor) cor.value = produto ? (produto.cor || '') : '';

        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        quantidade.focus();
    });

    if (cancelar) cancelar.addEventListener('click', modoIncluir);

    function confirmar(mensagem, callback) {
        if (typeof window.confirmarSistema === 'function') {
            window.confirmarSistema(mensagem, callback);
            return;
        }
        if (window.confirm(mensagem)) {
            callback();
        }
    }

    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!form.reportValidity()) return;
            var editando = form.getAttribute('action') !== acaoIncluir;
            var msg = editando ? 'Confirma Alteração do Registro?' : 'Confirma Inclusão do Registro?';
            confirmar(msg, function () { form.submit(); });
        });
    }

    // Tabela de resultados: mostra exatamente 4 linhas e deixa o restante na rolagem.
    var wrapResultados = document.querySelector('.tabela-wrap.classificacao-rolagem');
    if (wrapResultados) {
        var linhasResultados = wrapResultados.querySelectorAll('tbody tr');
        if (linhasResultados.length <= 4) {
            wrapResultados.style.maxHeight = 'none';
        } else {
            var theadResultados = wrapResultados.querySelector('thead');
            var tfootResultados = wrapResultados.querySelector('tfoot');
            var alturaResultados = (theadResultados ? theadResultados.offsetHeight : 0)
                + (tfootResultados ? tfootResultados.offsetHeight : 0);
            for (var r = 0; r < 4; r++) {
                alturaResultados += linhasResultados[r].offsetHeight;
            }
            // Compensa a barra horizontal, quando existir, para nao cortar a 4a linha.
            alturaResultados += Math.max(0, wrapResultados.offsetHeight - wrapResultados.clientHeight);
            wrapResultados.style.maxHeight = alturaResultados + 'px';
        }
    }
})();
</script>

