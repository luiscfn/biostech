<?php $modal = ! empty($modal); ?>
<style>
.dg-cabecalho { align-items: center; }
.dg-destaque { display: flex; align-items: center; justify-content: flex-end; gap: 10px 12px; flex-wrap: wrap; min-width: 0; }
.dg-descricao { display: inline-block; padding: 7px 14px; border-radius: 8px; background: #0b3d6b; color: #fff; font-size: 16px; font-weight: 700; line-height: 1.3; letter-spacing: .2px; }
.dg-codigo { display: inline-flex; align-items: baseline; gap: 5px; padding: 6px 12px; border: 1px solid #b3bfcb; border-radius: 8px; background: #eef4fa; color: #2a3a55; font-size: 13px; font-weight: 600; white-space: nowrap; }
.dg-codigo strong { font-size: 16px; font-weight: 700; color: #0b3d6b; }
.dg-detalhes { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 10px; }
.dg-detalhes .detalhe { display: flex; flex-direction: column; justify-content: center; border: 1px solid #b3bfcb; border-radius: 8px; padding: 9px 11px; background: #fff; min-height: 58px; text-align: center; }
.dg-detalhes .detalhe .rotulo,
.dg-detalhes .detalhe .valor { text-align: center; }
@media (max-width: 700px) {
    .dg-detalhes { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
.dg-notas-rolagem { overflow-y: scroll; }
.dg-notas-rolagem thead th { position: sticky; top: 0; z-index: 2; }
<?php if ($modal): ?>
.modal-topo { display: none !important; }
.modal-conteudo { padding: 0; }
body { background: #fff; }
.dados-gerais-produto.painel { border: 0; border-radius: 0; box-shadow: none; margin: 0; }
.dados-gerais-produto .painel-cabecalho { padding: 10px 16px; }
.dados-gerais-produto .painel-corpo { padding: 12px 16px 14px; }
.dados-gerais-produto .divisor { margin: 12px 0; }
.dados-gerais-produto .secao-titulo { margin: 2px 0 8px; }
.dados-gerais-produto .form-acoes { margin-top: 10px; padding-top: 10px; }
.dg-notas-tabela thead th { padding: 8px 10px; font-size: 11px; }
.dg-notas-tabela tbody td { padding: 7px 10px; font-size: 12px; }
<?php endif; ?>
</style>

<div class="painel dados-gerais-produto">
    <div class="painel-cabecalho dg-cabecalho">
        <h3>Dados gerais do produto</h3>
        <div class="dg-destaque">
            <span class="dg-descricao"><?= html_escape($registro['descricao']) ?></span>
            <span class="dg-codigo">Código: <strong><?= (int) $registro['id'] ?></strong></span>
        </div>
    </div>

    <div class="painel-corpo">
        <div class="detalhes dg-detalhes">
            <div class="detalhe">
                <div class="rotulo">Última NF de entrada</div>
                <div class="valor"><?= html_escape($registro['ultima_nf_entrada'] ? $registro['ultima_nf_entrada'] : '-') ?></div>
            </div>
            <div class="detalhe">
                <div class="rotulo">Data última entrada</div>
                <div class="valor"><?= data_br($registro['data_ultima_entrada']) ?></div>
            </div>
            <div class="detalhe">
                <div class="rotulo">Último pedido de compra</div>
                <div class="valor"><?= $registro['ultimo_pedido_compra'] ? (int) $registro['ultimo_pedido_compra'] : '-' ?></div>
            </div>
            <div class="detalhe">
                <div class="rotulo">Valor de compra</div>
                <div class="valor"><?= moeda_br($registro['valor_compra']) ?></div>
            </div>
            <div class="detalhe">
                <div class="rotulo">Valor de venda</div>
                <div class="valor"><?= moeda_br($registro['valor_venda']) ?></div>
            </div>
        </div>

        <hr class="divisor">

        <h4 class="secao-titulo">Notas fiscais de compra</h4>

        <?php if (empty($notas)): ?>
            <p class="vazio">Nenhuma nota fiscal de compra encontrada para este produto.</p>
        <?php else: ?>
            <div class="tabela-wrap" id="dg-notas-wrap">
                <table class="tabela compacta dg-notas-tabela">
                    <thead>
                        <tr>
                            <th>Pedido</th>
                            <th>Nota fiscal</th>
                            <th style="width:110px">Data NF</th>
                            <th>Fornecedor</th>
                            <th class="num" style="width:90px">Qtde.</th>
                            <th class="num" style="width:100px">Valor unit.</th>
                            <th class="num" style="width:110px">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($notas as $n): ?>
                            <tr>
                                <td><a href="<?= site_url('compras/ver/' . (int) $n['numero']) ?>"><?= (int) $n['numero'] ?></a></td>
                                <td><?= html_escape($n['num_nf'] ? $n['num_nf'] : '-') ?></td>
                                <td><?= data_br($n['data_nf']) ?></td>
                                <td><?= html_escape($n['fornecedor'] ? $n['fornecedor'] : '-') ?></td>
                                <td class="num"><?= numero_br($n['quantidade'], 3) ?></td>
                                <td class="num"><?= moeda_br($n['valor_unitario']) ?></td>
                                <td class="num"><?= moeda_br($n['valor_total']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <div class="form-acoes">
            <?php if ($modal): ?>
                <button type="button" class="botao secundario" id="btn-fechar-dados-gerais">Fechar Tela</button>
            <?php else: ?>
                <a class="botao secundario" href="<?= site_url('produtos/ver/' . (int) $registro['id']) ?>">Fechar Tela</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($modal): ?>
<script>
(function () {
    // Mostra 4 notas fiscais por vez no modal; o restante fica na rolagem vertical.
    var VISIVEIS = 4;
    var wrap = document.getElementById('dg-notas-wrap');
    if (!wrap) return;

    var linhas = wrap.querySelectorAll('tbody tr');
    if (linhas.length > VISIVEIS) {
        wrap.classList.add('dg-notas-rolagem');

        var ajustarAltura = function () {
            var pos = wrap.scrollTop;
            wrap.scrollTop = 0;
            wrap.style.maxHeight = '';

            var topo = wrap.getBoundingClientRect().top;
            var fim = linhas[VISIVEIS - 1].getBoundingClientRect().bottom;
            var barraHorizontal = wrap.offsetHeight - wrap.clientHeight;

            wrap.style.maxHeight = (Math.ceil(fim - topo) + barraHorizontal + 1) + 'px';
            wrap.scrollTop = pos;
        };

        ajustarAltura();
        window.addEventListener('load', ajustarAltura);
        window.addEventListener('resize', ajustarAltura);
    }
})();
</script>
<script>
(function () {
    var btn = document.getElementById('btn-fechar-dados-gerais');
    if (!btn) return;

    btn.addEventListener('click', function () {
        try {
            window.parent.postMessage({ type: 'dados-gerais-fechar' }, '*');
        } catch (e) {}
    });
})();
</script>
<?php endif; ?>
