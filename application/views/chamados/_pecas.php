<?php
$encerrado = bd_bool($registro['encerrado']);
$concluido = $encerrado || in_array((int) $registro['status_codigo'], array(4, 5), TRUE);
$total_pecas = 0;
foreach ($pecas as $p)
{
    $total_pecas += (float) $p['valor_total'];
}
?>
<div class="painel-corpo">
    <?php if ( ! $encerrado): ?>
        <div class="bloco-inclusao">
            <h4 class="secao-titulo" id="titulo-form-peca">Incluir peça</h4>

            <?= form_open('chamados/pecas/' . $registro['numero'], array(
                'id'               => 'form-peca-chamado',
                'data-confirmacao' => 'Confirma Inclusão do Registro?',
                'novalidate'       => 'novalidate',
            )) ?>
                <div class="form-grid">
                    <div class="campo oitavo">
                        <label for="produto_busca">Produto *</label>
                        <div class="autocomplete" data-url="<?= site_url('chamados/buscar_produtos' . ( ! empty($registro['cliente_id']) ? '?cliente=' . (int) $registro['cliente_id'] : '')) ?>" data-preco="valor_unitario">
                            <input type="text" id="produto_busca" class="autocomplete-busca" placeholder="Digite o código ou a descrição do produto..." autocomplete="off">
                            <input type="hidden" name="produto_id" id="produto_id">
                            <div class="autocomplete-lista"></div>
                        </div>
                    </div>

                    <div class="campo curto">
                        <label for="quantidade">Quantidade *</label>
                        <input type="number" name="quantidade" id="quantidade" class="sem-setas" min="1" required>
                    </div>

                    <div class="campo curto">
                        <label for="valor_unitario">Valor unitário</label>
                        <input type="text" name="valor_unitario" id="valor_unitario" placeholder="0,00">
                    </div>
                </div>

                <div class="form-acoes">
                    <button type="submit" class="botao sucesso" id="peca-submit">Incluir Peça</button>

                    <button type="submit" class="botao secundario" formaction="<?= site_url('chamados/baixar_estoque/' . $registro['numero']) ?>" formmethod="post"
                            data-confirmar-exclusao="Baixar do estoque todas as peças pendentes?">
                        Baixar Estoque Pendente
                    </button>

                    <button type="button" class="botao secundario" id="peca-cancelar" data-cancelar-form>Cancelar</button>
                </div>
            <?= form_close() ?>
        </div>

        <hr class="divisor">
    <?php endif; ?>

    <h4 class="secao-titulo">Peças aplicadas</h4>

    <div class="tabela-wrap tabela-wrap-pecas-chamado" id="pecas-tabela-wrap">
        <table class="tabela">
            <thead>
                <tr>
                    <th style="width:55px" class="num">Item</th>
                    <th>Produto</th>
                    <th class="centro" style="width:70px">Qtd</th>
                    <th class="num" style="width:100px">Unitário</th>
                    <th class="num" style="width:100px">Total</th>
                    <th class="centro" style="width:100px">Estoque</th>
                    <th class="centro" style="width:170px">Ação</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pecas)): ?>
                    <tr><td colspan="7" class="vazio">Nenhuma peça cadastrada.</td></tr>
                <?php else: ?>
                    <?php foreach ($pecas as $p): ?>
                        <?php $baixada = bd_bool($p['saiu_estoque']); ?>
                        <tr>
                            <td class="num"><?= (int) $p['numero_item'] ?></td>
                            <td><?= html_escape($p['descricao_produto'] ? $p['descricao_produto'] : '') ?></td>
                            <td class="centro"><?= (int) $p['quantidade'] ?></td>
                            <td class="num"><?= moeda_br($p['valor_unitario']) ?></td>
                            <td class="num"><?= moeda_br($p['valor_total']) ?></td>
                            <td class="centro">
                                <?php if ($baixada): ?>
                                    <span class="badge ok">baixada</span>
                                <?php else: ?>
                                    <span class="badge alerta">pendente</span>
                                <?php endif; ?>
                            </td>
                            <td class="centro">
                                <?php if ( ! $concluido && ! $baixada): ?>
                                    <div class="acoes-linha">
                                        <button type="button"
                                                class="botao sucesso pequeno js-editar-peca-chamado"
                                                data-produto-id="<?= (int) $p['produto_id'] ?>"
                                                data-produto="<?= html_escape($p['descricao_produto']) ?>"
                                                data-quantidade="<?= (int) $p['quantidade'] ?>"
                                                data-valor="<?= html_escape(moeda_br($p['valor_unitario'])) ?>"
                                                data-action="<?= site_url('chamados/alterar_peca/' . $registro['numero'] . '/' . $p['id']) ?>">
                                            Editar
                                        </button>

                                        <?= form_open('chamados/excluir_peca/' . $registro['numero'] . '/' . $p['id'], array('class' => 'inline')) ?>
                                            <button type="submit" class="botao perigo pequeno" data-confirmar-exclusao="Confirma Exclusão do Registro Peça <?= (int) $p['id'] ?> do Chamado <?= (int) $registro['numero'] ?>?">Excluir</button>
                                        <?= form_close() ?>
                                    </div>
                                <?php else: ?>

                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4" class="num"><strong>Total de peças</strong></td>
                    <td class="num"><strong><?= moeda_br($total_pecas) ?></strong></td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<?php if ( ! $encerrado): ?>
<script>
(function () {
    var form = document.getElementById('form-peca-chamado');
    if (!form) { return; }

    var acaoIncluir = form.getAttribute('action');
    var titulo = document.getElementById('titulo-form-peca');
    var busca = document.getElementById('produto_busca');
    var produtoId = document.getElementById('produto_id');
    var quantidade = document.getElementById('quantidade');
    var valor = document.getElementById('valor_unitario');
    var submit = document.getElementById('peca-submit');
    var cancelar = document.getElementById('peca-cancelar');

    form.validarObrigatorios = function (ev) {
        var submitter = ev && ev.submitter ? ev.submitter : null;
        if (submitter && submitter !== submit) {
            return true;
        }

        var faltando = [];
        if (String(produtoId.value || '').trim() === '') {
            faltando.push('Produto *');
        }
        var qtd = parseInt(quantidade.value, 10);
        if (quantidade.value.trim() === '' || isNaN(qtd) || qtd <= 0) {
            faltando.push('Quantidade *');
        }

        if (faltando.length > 0) {
            if (typeof window.chamadoAvisarCamposObrigatorios === 'function') {
                window.chamadoAvisarCamposObrigatorios(faltando);
            } else {
                window.alert('Preencha os campos obrigatórios:\n- ' + faltando.join('\n- '));
            }
            return false;
        }
        return true;
    };

    function modoIncluir() {
        form.setAttribute('action', acaoIncluir);
        form.setAttribute('data-confirmacao', 'Confirma Inclusão do Registro?');
        titulo.textContent = 'Incluir peça';
        busca.value = '';
        produtoId.value = '';
        quantidade.value = '';
        valor.value = '';
        submit.textContent = 'Incluir Peça';
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.js-editar-peca-chamado');
        if (!btn) { return; }

        form.setAttribute('action', btn.getAttribute('data-action'));
        form.setAttribute('data-confirmacao', 'Confirma Alteração do Registro?');
        titulo.textContent = 'Editar peça';
        busca.value = btn.getAttribute('data-produto') || '';
        produtoId.value = btn.getAttribute('data-produto-id') || '';
        quantidade.value = btn.getAttribute('data-quantidade') || '';
        valor.value = btn.getAttribute('data-valor') || '';
        submit.textContent = 'Salvar Alterações';

        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        busca.focus();
    });

    if (cancelar) {
        cancelar.addEventListener('click', modoIncluir);
    }
})();
</script>
<?php endif; ?>

<script>
(function () {
    // Mostra 4 pecas aplicadas por vez; o restante fica na rolagem vertical.
    var VISIVEIS = 4;
    var wrap = document.getElementById('pecas-tabela-wrap');
    if (!wrap) { return; }

    var linhas = wrap.querySelectorAll('tbody tr');
    if (linhas.length <= VISIVEIS) { return; }

    function ajustar() {
        var pos = wrap.scrollTop;
        wrap.scrollTop = 0;
        wrap.style.maxHeight = '';

        var topo   = wrap.getBoundingClientRect().top;
        var fim    = linhas[VISIVEIS - 1].getBoundingClientRect().bottom;
        var rodape = wrap.querySelector('tfoot').getBoundingClientRect().height;

        var alvo = Math.ceil(fim - topo + rodape + 1);
        wrap.style.maxHeight = alvo + 'px';

        // A barra de rolagem horizontal reduz a altura util: compensa para a
        // ultima linha nao ficar sob o rodape.
        var celula = wrap.querySelector('tfoot td');
        var sobra  = linhas[VISIVEIS - 1].getBoundingClientRect().bottom - celula.getBoundingClientRect().top;

        if (sobra > 0) {
            wrap.style.maxHeight = (alvo + Math.ceil(sobra) + 1) + 'px';
        }

        wrap.scrollTop = pos;
    }

    ajustar();
    window.addEventListener('load', ajustar);
    window.addEventListener('resize', ajustar);
})();
</script>

<script src="<?= base_url('assets/js/autocomplete.js') ?>"></script>
