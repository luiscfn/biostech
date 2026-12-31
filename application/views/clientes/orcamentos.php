<?php
$consulta = ! empty($consulta);
$na_ficha = ( ! $consulta && ! empty($registro));

$base  = $na_ficha
    ? site_url('clientes/orcamentos/' . (int) $registro['id'])
    : site_url('clientes/orcamentos');

$extra = ( ! $na_ficha && ! empty($registro))
    ? array('cliente' => (int) $registro['id'])
    : array();

$limpar = $na_ficha
    ? site_url('clientes/orcamentos/' . (int) $registro['id'])
    : site_url('clientes/orcamentos');

$voltar_lista = retorno_atual();

$rotulo_situacao = array();
foreach ($situacoes as $s) { $rotulo_situacao[(int) $s['codigo']] = $s['nome']; }

$rotulo_resultado = array();
foreach ($resultados as $r) { $rotulo_resultado[(int) $r['codigo']] = $r['nome']; }
?>
<div class="painel">
    <div class="painel-cabecalho">
        <h3><?= $na_ficha ? 'Orçamentos' : 'Orçamentos do cliente' ?></h3>

        <div class="acoes-ficha">
            <?php if ( ! empty($registro)): ?>
                <span class="badge info"><?= html_escape($registro['nome']) ?></span>
                <a class="botao secundario pequeno" href="<?= html_escape(url_retorno(site_url('clientes/ver/' . (int) $registro['id']), isset($voltar) ? $voltar : '')) ?>">Voltar Ao Cliente</a>
            <?php endif; ?>
        </div>
    </div>

    <?php $this->load->view('clientes/_abas', array('registro' => $registro, 'aba' => 'orcamentos', 'voltar' => isset($voltar) ? $voltar : '')); ?>

    <div class="painel-corpo">
        <form method="get" action="<?= $base ?>" class="filtros filtros-largos">
            <?php if (empty($registro)): ?>
                <div class="autocomplete" data-url="<?= site_url('clientes/buscar_clientes') ?>" style="flex:4 1 320px; min-width:300px">
                    <input type="text" class="autocomplete-busca" placeholder="Cliente: nome, fantasia ou CNPJ..." autocomplete="off" style="max-width:none">
                    <input type="hidden" name="cliente" value="">
                    <div class="autocomplete-lista"></div>
                </div>
            <?php elseif ($consulta): ?>
                <input type="hidden" name="cliente" value="<?= (int) $registro['id'] ?>">
            <?php endif; ?>

            <input type="text" name="busca" value="<?= html_escape($busca) ?>"
                   placeholder="Número, atenção ou OS..."
                   <?php if (empty($registro)): ?>style="flex:1 1 180px; max-width:260px; min-width:140px"<?php endif; ?>>

            <button type="submit" class="botao">Pesquisar</button>

            <?php if ($busca !== '' || $extra !== array()): ?>
                <a class="botao secundario" href="<?= $limpar ?>">Limpar</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (empty($registro)): ?>
        <div class="tabela-wrap">
            <table class="tabela">
                <tbody>
                    <tr><td class="vazio">Selecione o cliente acima para consultar os orçamentos.</td></tr>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="tabela-wrap">
            <table class="tabela">
                <thead>
                    <tr>
                        <th style="width:75px">Número</th>
                        <th style="width:95px">Data</th>
                        <th>Atenção</th>
                        <th class="centro" style="width:95px">OS</th>
                        <th class="num" style="width:55px">Itens</th>
                        <th class="num" style="width:110px">Total</th>
                        <th class="centro" style="width:105px">Situação</th>
                        <th class="centro" style="width:150px">Resultado</th>
                        <th class="centro" style="width:90px">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($registros)): ?>
                        <tr><td colspan="9" class="vazio">Nenhum orçamento encontrado para este cliente.</td></tr>
                    <?php else: ?>
                        <?php foreach ($registros as $r): ?>
                            <tr>
                                <td>
                                    <a href="<?= html_escape(url_retorno(site_url('orcamentos/ver/' . $r['numero']), $voltar_lista)) ?>"><strong><?= (int) $r['numero'] ?></strong></a>
                                </td>
                                <td><?= data_br($r['data']) ?></td>
                                <td><?= html_escape($r['atencao'] ? $r['atencao'] : '-') ?></td>
                                <td class="centro">
                                    <?php if ( ! empty($r['chamado_numero'])): ?>
                                        <a href="<?= html_escape(url_retorno(site_url('chamados/ver/' . $r['chamado_numero']), $voltar_lista)) ?>"><?= html_escape($r['chamado_numero']) ?></a>
                                    <?php elseif ( ! empty($r['chamado_numero_legado'])): ?>
                                        <span title="OS não existente na base de chamados"><?= html_escape($r['chamado_numero_legado']) ?></span>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td class="num"><?= numero_br($r['qtd_itens']) ?></td>
                                <td class="num"><strong><?= moeda_br($r['valor_total']) ?></strong></td>
                                <td class="centro">
                                    <?php if ($r['situacao'] === NULL): ?>
                                        <span class="badge off">-</span>
                                    <?php else: ?>
                                        <?php
                                        $rotulo = isset($rotulo_situacao[(int) $r['situacao']])
                                            ? $rotulo_situacao[(int) $r['situacao']]
                                            : $r['situacao_nome'];
                                        $classe = ((int) $r['situacao'] === 5) ? 'off' : (((int) $r['situacao'] === 4) ? 'ok' : 'alerta');
                                        ?>
                                        <span class="badge <?= $classe ?>"><?= html_escape($rotulo) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="centro">
                                    <?php if ($r['resultado'] === NULL): ?>
                                        <span class="badge off">-</span>
                                    <?php else: ?>
                                        <?php
                                        $rotulo = isset($rotulo_resultado[(int) $r['resultado']])
                                            ? $rotulo_resultado[(int) $r['resultado']]
                                            : $r['resultado_nome'];
                                        $classe = ((int) $r['resultado'] === 1)
                                            ? 'ok'
                                            : (in_array((int) $r['resultado'], array(2, 6, 7), TRUE) ? 'off' : 'info');
                                        ?>
                                        <span class="badge <?= $classe ?>"><?= html_escape($rotulo) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="centro">
                                    <a class="botao sucesso pequeno js-abrir-orcamento-modal" href="<?= html_escape(url_retorno(site_url('orcamentos/ver/' . $r['numero']), $voltar_lista)) ?>" data-url="<?= html_escape(url_retorno(site_url('orcamentos/ver/' . $r['numero']), $voltar_lista)) ?>?modal=1">Abrir</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php $this->load->view('layouts/paginacao', array(
            'pag'   => $pag,
            'base'  => $base,
            'busca' => $busca,
            'extra' => $extra,
        )); ?>
    <?php endif; ?>
</div>

<div class="modal-overlay" id="modal-orcamento-cliente" aria-hidden="true">
    <div class="modal-box" style="width:min(1200px, 96vw); max-width:1200px;">
        <div class="modal-topo">
            <h4 style="margin:0;">Orçamento do cliente</h4>
            <button type="button" class="botao secundario pequeno" id="modal-orcamento-cliente-fechar">Fechar</button>
        </div>
        <div class="modal-conteudo" style="padding:0;">
            <iframe id="modal-orcamento-cliente-frame" src="about:blank" style="width:100%; height:78vh; border:0; display:block; background:#fff;"></iframe>
        </div>
    </div>
</div>

<script src="<?= base_url('assets/js/autocomplete.js') ?>"></script>
<script>
(function () {
    var modal = document.getElementById('modal-orcamento-cliente');
    var frame = document.getElementById('modal-orcamento-cliente-frame');
    var btnFechar = document.getElementById('modal-orcamento-cliente-fechar');
    if (!modal || !frame || !btnFechar) return;

    function abrir(url) {
        frame.src = url;
        modal.classList.add('aberto');
        modal.setAttribute('aria-hidden', 'false');
    }

    function fechar() {
        modal.classList.remove('aberto');
        modal.setAttribute('aria-hidden', 'true');
        frame.src = 'about:blank';
    }

    document.addEventListener('click', function (ev) {
        var link = ev.target.closest ? ev.target.closest('.js-abrir-orcamento-modal') : null;
        if (!link) return;
        ev.preventDefault();
        var url = link.getAttribute('data-url') || link.getAttribute('href');
        if (url) abrir(url);
    });

    // Fecha somente pelo botão Fechar (não fecha clicando fora)
    btnFechar.addEventListener('click', function (ev) {
        ev.preventDefault();
        fechar();
    });

    // Fecha quando o iframe (layout modal) solicitar fechamento pelo botão Fechar
    // (ignora o auto-fechamento por salvamento para respeitar "somente no botão fechar")
    window.addEventListener('message', function (ev) {
        var data = ev.data || {};
        if (data && data.type === 'fechar-modal-estoque' && !data.saved) {
            fechar();
        }
    });
})();
</script>
