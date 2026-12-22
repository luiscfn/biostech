<?php
$ultimo_data  = ! empty($ultimo_movimento['data']) ? data_br($ultimo_movimento['data']) : '-';
$ultimo_valor = moeda_br($ultimo_movimento['valor']);
?>
<style>
.filtros.caixa-filtros input[type=date] { font-size:14px; }
.tabela.caixa-tabela td.col-data { width:90px; font-size:11px; padding:8px 10px; white-space:nowrap; }
.cartoes { gap:8px; }
.cartoes .cartao { padding:8px 10px; }
.cartoes .cartao .rotulo { font-size:9.5px; }
.cartoes .cartao .valor { font-size:15px; }
.cartoes .cartao .detalhe { font-size:9.5px; margin-top:2px; }
#modal-abrir-caixa .painel { width:min(520px, calc(100vw - 32px)); margin:0; }
.abertura-campos { display:grid; gap:10px; }
.abertura-campos label {
    display:flex; flex-direction:column; gap:4px;
    font-size:11px; color:#12233c; font-weight:800;
    text-transform:uppercase; letter-spacing:.2px;
}
.abertura-campos input {
    height:34px; padding:6px 9px; font-size:13px; font-weight:400;
    text-transform:none; letter-spacing:0; color:var(--texto);
}
.abertura-campos input[readonly] { background:#eef1f6; color:#5b6b80; }
.abertura-acoes { display:flex; gap:10px; margin-top:16px; }
</style>
<div class="cartoes">
    <div class="cartao">
        <div class="rotulo">Saldo atual do caixa</div>
        <div class="valor"><?= moeda_br($saldo) ?></div>
        <div class="detalhe">Último fechamento registrado</div>
    </div>

    <div class="cartao">
        <div class="rotulo">Dias listados</div>
        <div class="valor"><?= numero_br($pag['total']) ?></div>
        <div class="detalhe">Histórico de caixa (Access)</div>
    </div>
</div>

<div class="painel">
    <div class="painel-cabecalho">
        <h3>Caixa diário</h3>

        <div class="acoes-ficha">
            <a class="botao secundario pequeno" href="<?= site_url('financeiro') ?>">Painel</a>
            <button type="button" class="botao pequeno" id="btn-abrir-caixa">Abrir Caixa</button>
            <a class="botao pequeno" href="<?= site_url('financeiro/caixa_dia/' . date('Y-m-d')) ?>">Caixa De Hoje</a>
        </div>
    </div>

    <div class="painel-corpo">
        <form method="get" action="<?= site_url('financeiro/caixa') ?>" class="filtros caixa-filtros">
            <input type="date" name="data_de" value="<?= html_escape($filtros['data_de']) ?>" title="De">
            <input type="date" name="data_ate" value="<?= html_escape($filtros['data_ate']) ?>" title="Até">

            <select name="fechado">
                <option value="">Situação</option>
                <option value="S" <?= $filtros['fechado'] === 'S' ? 'selected' : '' ?>>Fechado</option>
                <option value="N" <?= $filtros['fechado'] === 'N' ? 'selected' : '' ?>>Aberto</option>
            </select>

            <button type="submit" class="botao secundario">Pesquisar</button>
            <a class="botao secundario" href="<?= site_url('financeiro/caixa') ?>">Limpar</a>
        </form>
    </div>

    <div class="tabela-wrap">
        <table class="tabela caixa-tabela">
            <thead>
                <tr>
                    <th style="width:90px">Data</th>
                    <th class="num">Abertura</th>
                    <th class="num">Entradas</th>
                    <th class="num">Saídas</th>
                    <th class="num">Fechamento</th>
                    <th class="centro">Situação</th>
                    <th class="centro" style="width:100px">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($registros)): ?>
                    <tr><td colspan="7" class="vazio">Nenhum dia de caixa encontrado.</td></tr>
                <?php else: ?>
                    <?php foreach ($registros as $r): ?>
                        <tr>
                            <td class="col-data"><strong><?= data_br($r['data']) ?></strong></td>
                            <td class="num"><?= moeda_br($r['saldo_anterior']) ?></td>
                            <td class="num"><?= moeda_br($r['total_entradas']) ?></td>
                            <td class="num"><?= moeda_br($r['total_saidas']) ?></td>
                            <td class="num"><strong><?= moeda_br($r['saldo_atual']) ?></strong></td>
                            <td class="centro">
                                <?php if (bd_bool($r['fechado'])): ?>
                                    <span class="badge ok">Fechado</span>
                                <?php else: ?>
                                    <span class="badge alerta">Aberto</span>
                                <?php endif; ?>
                            </td>
                            <td class="centro">
                                <a class="botao sucesso pequeno" href="<?= site_url('financeiro/caixa_dia/' . $r['data']) ?>">Editar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php $this->load->view('layouts/paginacao', array(
        'pag'   => $pag,
        'base'  => site_url('financeiro/caixa'),
        'busca' => '',
        'extra' => array(
            'data_de'  => $filtros['data_de'],
            'data_ate' => $filtros['data_ate'],
            'fechado'  => $filtros['fechado'],
        ),
    )); ?>
</div>

<div class="modal-confirmacao" id="modal-abrir-caixa" role="dialog" aria-modal="true" aria-labelledby="modal-abrir-caixa-titulo">
    <div class="painel">
        <div class="painel-cabecalho">
            <h3 id="modal-abrir-caixa-titulo">Abertura do Caixa</h3>
        </div>

        <div class="painel-corpo">
            <?= form_open('financeiro/caixa_abrir', array('id' => 'form-abrir-caixa')) ?>
                <div class="abertura-campos">
                    <label for="abertura_data">
                        Data da abertura
                        <input type="date" name="data_abertura" id="abertura_data" value="<?= date('Y-m-d') ?>" required>
                    </label>

                    <label for="abertura_ultima_data">
                        Data do último movimento
                        <input type="text" id="abertura_ultima_data" value="<?= html_escape($ultimo_data) ?>" readonly>
                    </label>

                    <label for="abertura_ultimo_valor">
                        Valor do último movimento
                        <input type="text" id="abertura_ultimo_valor" value="<?= html_escape($ultimo_valor) ?>" readonly>
                    </label>
                </div>

                <div class="abertura-acoes">
                    <button type="submit" class="botao" id="btn-realizar-abertura">Realizar Abertura</button>
                    <button type="button" class="botao secundario" id="btn-fechar-abertura">Fechar</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>
</div>
<script>
(function () {
    var modal    = document.getElementById('modal-abrir-caixa');
    var abrir    = document.getElementById('btn-abrir-caixa');
    var fechar   = document.getElementById('btn-fechar-abertura');
    var data     = document.getElementById('abertura_data');
    var ultData  = document.getElementById('abertura_ultima_data');
    var ultValor = document.getElementById('abertura_ultimo_valor');
    var form     = document.getElementById('form-abrir-caixa');
    var botao    = document.getElementById('btn-realizar-abertura');

    if (!modal || !abrir || !fechar || !data || !form || !botao) { return; }

    function dataBr(iso) {
        var p = String(iso).split('-');
        return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : iso;
    }

    function consultar() {
        if (!data.value) { return; }

        fetch('<?= rtrim(site_url('financeiro/caixa_ultimo_movimento'), '/') ?>/' + data.value, { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                ultData.value = d.data;
                ultValor.value = d.valor_br;
            })
            .catch(function () {});
    }

    abrir.addEventListener('click', function () {
        modal.classList.add('visivel');
        consultar();
    });

    // Fecha somente pelo botao (clique fora nao fecha).
    fechar.addEventListener('click', function () {
        modal.classList.remove('visivel');
    });

    data.addEventListener('change', consultar);

    botao.addEventListener('click', function (ev) {
        if (typeof window.confirmarSistema !== 'function') { return; }

        ev.preventDefault();

        if (!form.reportValidity()) { return; }

        window.confirmarSistema('Confirma Abertura do Caixa do dia ' + dataBr(data.value) + '?', function () {
            form.requestSubmit();
        });
    });
})();
</script>
