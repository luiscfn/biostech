<?php
$saldo  = (int) $produto['saldo'];
$minimo = (int) $produto['estoque_minimo'];
$abaixo = bd_bool($produto['ativo']) && $saldo <= $minimo;
$valor  = $saldo * (float) $produto['valor_compra'];

if ( ! function_exists('_estoque_tipo_badge'))
{
    function _estoque_tipo_badge($tipo)
    {
        if ($tipo === 'entrada') { return 'ok'; }
        if ($tipo === 'saida')   { return 'alerta'; }
        return 'info';
    }
}
?>

<div class="painel">
    <div class="painel-cabecalho">
        <div style="display:flex; align-items:center; gap:24px; flex-wrap:wrap;">
            <h3 style="margin:0;"><?= (int) $produto['id'] ?> - <?= html_escape($produto['descricao']) ?></h3>
            <div style="font-size:1.17em; color:#333;">
                <strong>Unidade:</strong> <?= html_escape($produto['unidade'] ? $produto['unidade'] : '-') ?>
            </div>
        </div>
    </div>

    <div class="painel-corpo">
        <div class="ficha-grade" style="grid-template-columns:repeat(4, minmax(180px, 1fr));">
            <div>
                <div class="rotulo">Grupo</div>
                <div class="dado" style="font-size:16px;"><?= html_escape($produto['grupo_nome'] ? $produto['grupo_nome'] : '-') ?></div>
            </div>

            <div>
                <div class="rotulo">Subgrupo</div>
                <div class="dado" style="font-size:16px;"><?= html_escape($produto['subgrupo_nome'] ? $produto['subgrupo_nome'] : '-') ?></div>
            </div>

            <div>
                <div class="rotulo">Estante</div>
                <div class="dado" style="font-size:16px;"><?= html_escape($produto['estante_nome'] ? $produto['estante_nome'] : ($produto['estante'] ? $produto['estante'] : '-')) ?></div>
            </div>

            <div>
                <div class="rotulo">Prateleira</div>
                <div class="dado" style="font-size:16px;"><?= html_escape($produto['prateleira_nome'] ? $produto['prateleira_nome'] : '-') ?></div>
            </div>

            <div>
                <div class="rotulo">Saldo atual</div>
                <div class="saldo-grande"><?= numero_br($saldo) ?></div>
                <div class="ajuda">
                    <?php if ($saldo <= 0): ?>
                        <span class="badge erro">sem saldo</span>
                    <?php elseif ($abaixo): ?>
                        <span class="badge alerta">abaixo do minimo (<?= numero_br($minimo) ?>)</span>
                    <?php else: ?>
                        <span class="badge ok">normal</span>
                    <?php endif; ?>
                    <?php if ( ! bd_bool($produto['ativo'])): ?>
                        <span class="badge off">produto inativo</span>
                    <?php endif; ?>
                </div>
            </div>

            <div>
                <div class="rotulo">Valor em estoque</div>
                <div class="dado" style="font-size:20px;font-weight:600"><?= moeda_br($valor) ?></div>
                <div class="ajuda">custo x saldo</div>
            </div>

            <div>
                <div class="rotulo">Valor de custo</div>
                <div class="dado" style="font-size:20px;font-weight:600"><?= moeda_br($produto['valor_compra']) ?></div>
            </div>

            <div>
                <div class="rotulo">Valor de venda</div>
                <div class="dado" style="font-size:20px;font-weight:600"><?= moeda_br($produto['valor_venda']) ?></div>
            </div>
        </div>
    </div>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:16px;align-items:start;" class="grid-estoque">

    <div class="painel">
        <div class="painel-cabecalho">
            <h3>Movimentos do produto</h3>
            <span class="badge info">ultimos 100</span>
        </div>

        <div class="tabela-wrap" style="max-height:260px; overflow-y:auto;">
            <table class="tabela">
                <thead>
                    <tr>
                        <th style="width:150px; white-space:nowrap;">Data</th>
                        <th style="width:80px">Tipo</th>
                        <th class="num" style="width:65px">Qtd</th>
                        <th class="num" style="width:130px">Saldo</th>
                        <th style="width:90px">Origem</th>
                        <th>Detalhe</th>
                        <th class="centro" style="width:100px">A&ccedil;&atilde;o</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($movimentos)): ?>
                        <tr><td colspan="7" class="vazio">Nenhum movimento registrado.</td></tr>
                    <?php else: ?>
                        <?php foreach ($movimentos as $m): ?>
                            <?php $data_mov = data_hora_br($m['created_at']); ?>
                            <tr>
                                <td style="white-space:nowrap;"><?= $data_mov ?></td>
                                <td>
                                    <span class="badge <?= _estoque_tipo_badge($m['tipo']) ?>"><?= html_escape($m['tipo']) ?></span>
                                    <?php if (bd_bool($m['estornado'])): ?>
                                        <span class="badge off">estornado</span>
                                    <?php endif; ?>
                                </td>
                                <td class="num"><?= numero_br($m['quantidade']) ?></td>
                                <td class="num"><?= numero_br($m['saldo_anterior']) ?> &rarr; <strong><?= numero_br($m['saldo_posterior']) ?></strong></td>
                                <td><?= html_escape($m['origem'] ? $m['origem'] : '-') ?></td>
                                <td>
                                    <?php if ($m['fornecedor_nome']): ?>
                                        <div>Fornecedor: <?= html_escape($m['fornecedor_nome']) ?></div>
                                    <?php endif; ?>
                                    <?php if ($m['documento']): ?>
                                        <div class="ajuda">Documento <?= html_escape($m['documento']) ?></div>
                                    <?php endif; ?>
                                    <?php if ($m['chamado_numero']): ?>
                                        <div class="ajuda">Chamado <?= html_escape($m['chamado_numero']) ?></div>
                                    <?php endif; ?>
                                    <?php if ($m['motivo']): ?>
                                        <div class="ajuda"><?= html_escape($m['motivo']) ?></div>
                                    <?php endif; ?>
                                    <div class="ajuda">por <?= html_escape($m['usuario']) ?><?= $m['lote'] ? ' - lote ' . (int) $m['lote'] : '' ?></div>
                                </td>
                                <td class="centro">
                                    <?php if ( ! bd_bool($m['estornado'])): ?>
                                        <?= form_open('estoque/estornar/' . $m['id'], array('class' => 'inline form-estorno-movimento')) ?>
                                            <input type="hidden" name="voltar" value="estoque/ver/<?= (int) $produto['id'] ?>">
                                            <button type="button" class="botao perigo pequeno btn-estornar-movimento" data-mensagem="Confirma Estorno do Movimento da <?= html_escape($data_mov) ?>?">Estornar</button>
                                        <?= form_close() ?>
                                    <?php else: ?>
                                        <span class="ajuda">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="painel">
        <div class="painel-cabecalho">
            <h3>Ultimas contagens</h3>
        </div>

        <div class="tabela-wrap" style="max-height:260px; overflow-y:auto;">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Data</th>
                        <th class="num">Sistema</th>
                        <th class="num">Contado</th>
                        <th class="num">Dif.</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($inventarios)): ?>
                        <tr><td colspan="4" class="vazio">Nenhuma contagem registrada.</td></tr>
                    <?php else: ?>
                        <?php foreach ($inventarios as $i): ?>
                            <tr>
                                <td><?= data_br($i['data']) ?></td>
                                <td class="num"><?= numero_br($i['saldo_sistema']) ?></td>
                                <td class="num"><?= numero_br($i['quantidade_contada']) ?></td>
                                <td class="num">
                                    <?php $dif = (int) $i['diferenca']; ?>
                                    <?php if ($dif === 0): ?>
                                        <span class="badge ok">0</span>
                                    <?php else: ?>
                                        <span class="badge <?= $dif > 0 ? 'info' : 'alerta' ?>"><?= $dif > 0 ? '+' : '' ?><?= numero_br($dif) ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="painel" style="margin-top:16px;">
    <div class="painel-corpo" style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
        <button type="button" class="botao secundario" id="btn-ajuste-modal" data-url="<?= site_url('estoque/ajuste?produto_id=' . $produto['id'] . '&modal=1') ?>">Ajuste de Saldo</button>
        <a class="botao secundario" href="<?= site_url('estoque') ?>">Fechar Tela</a>
    </div>
</div>

<div id="modal-confirma-estorno" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:10000; padding:20px;">
    <div style="background:#fff; max-width:520px; width:100%; margin:60px auto; border-radius:6px; overflow:hidden; box-shadow:0 10px 30px rgba(0,0,0,.25);">
        <div style="padding:14px 16px; border-bottom:1px solid #e5e7eb; background:#f8f9fb;">
            <strong>Confirma&ccedil;&atilde;o</strong>
        </div>
        <div style="padding:18px 16px; font-size:14px; color:#333;">
            <div id="modal-confirma-estorno-texto">Confirma estorno do movimento?</div>
        </div>
        <div style="display:flex; gap:8px; justify-content:flex-end; padding:12px 16px; border-top:1px solid #e5e7eb; background:#fafafa;">
            <button type="button" class="botao secundario" id="modal-confirma-estorno-nao">N&atilde;o</button>
            <button type="button" class="botao perigo" id="modal-confirma-estorno-sim">Sim</button>
        </div>
    </div>
</div>

<div id="modal-mov-estoque" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:9999; padding:20px;">
    <div style="background:#fff; max-width:1100px; width:100%; margin:20px auto; border-radius:6px; overflow:hidden; box-shadow:0 10px 30px rgba(0,0,0,.25);">
        <div style="display:flex; justify-content:space-between; align-items:center; padding:10px 14px; border-bottom:1px solid #e5e7eb; background:#f8f9fb;">
            <strong id="modal-mov-titulo">Movimento de Estoque</strong>
            <button type="button" class="botao secundario pequeno" id="modal-mov-fechar">Fechar</button>
        </div>
        <iframe id="modal-mov-frame" src="about:blank" style="width:100%; height:75vh; border:0; background:#fff;"></iframe>
    </div>
</div>

<script>
(function () {
    var modal = document.getElementById('modal-mov-estoque');
    var frame = document.getElementById('modal-mov-frame');
    var titulo = document.getElementById('modal-mov-titulo');
    var btnFechar = document.getElementById('modal-mov-fechar');
    var btnEntrada = document.getElementById('btn-entrada-modal');
    var btnSaida = document.getElementById('btn-saida-modal');
    var btnAjuste = document.getElementById('btn-ajuste-modal');
    var btnMovimentos = document.getElementById('btn-movimentos-modal');

    function abrirModal(url, texto, altura) {
        if (!modal || !frame) return;
        titulo.textContent = texto || 'Movimento de Estoque';
        frame.style.height = altura || '75vh';
        frame.src = url;
        modal.style.display = 'block';
    }
    function fecharModal(recarregar) {
        if (!modal || !frame) return;
        frame.src = 'about:blank';
        modal.style.display = 'none';
        if (recarregar) {
            window.location.reload();
        }
    }

    if (btnEntrada) btnEntrada.addEventListener('click', function () { abrirModal(btnEntrada.getAttribute('data-url'), 'Entrada de Estoque'); });
    if (btnSaida) btnSaida.addEventListener('click', function () { abrirModal(btnSaida.getAttribute('data-url'), 'Saida de Estoque'); });
    if (btnAjuste) btnAjuste.addEventListener('click', function () { abrirModal(btnAjuste.getAttribute('data-url'), 'Ajuste de Saldo', '58vh'); });
    if (btnMovimentos) btnMovimentos.addEventListener('click', function () { abrirModal(btnMovimentos.getAttribute('data-url'), 'Movimentos do Produto', '75vh'); });
    if (btnFechar) btnFechar.addEventListener('click', function () { fecharModal(true); });
    if (modal) modal.addEventListener('click', function (e) { if (e.target === modal) fecharModal(true); });

    window.addEventListener('message', function (e) {
        if (e.data && e.data.type === 'fechar-modal-estoque') {
            fecharModal(true);
        }
    });
})();
</script>
<script>
(function () {
    var formPendente = null;
    var modal = document.getElementById('modal-confirma-estorno');
    var texto = document.getElementById('modal-confirma-estorno-texto');
    var btnSim = document.getElementById('modal-confirma-estorno-sim');
    var btnNao = document.getElementById('modal-confirma-estorno-nao');

    function abrir(msg, form) {
        formPendente = form;
        if (texto) texto.textContent = msg || 'Confirma estorno do movimento?';
        if (modal) modal.style.display = 'block';
    }
    function fechar() {
        formPendente = null;
        if (modal) modal.style.display = 'none';
    }

    var botoes = document.querySelectorAll('.btn-estornar-movimento');
    for (var i = 0; i < botoes.length; i++) {
        botoes[i].addEventListener('click', function () {
            var form = this.closest('form');
            abrir(this.getAttribute('data-mensagem'), form);
        });
    }

    if (btnNao) btnNao.addEventListener('click', fechar);
    if (btnSim) btnSim.addEventListener('click', function () {
        if (formPendente) formPendente.submit();
        fechar();
    });
    if (modal) modal.addEventListener('click', function (e) {
        if (e.target === modal) fechar();
    });
})();
</script>
