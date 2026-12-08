<?php
$modal = ! empty($modal);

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

<?php if (empty($movimentos)): ?>
    <div class="modal-confirmacao visivel" id="modal-sem-movimentos" role="dialog" aria-modal="true" aria-labelledby="modal-sem-movimentos-titulo">
        <div class="modal-confirmacao-caixa">
            <h4 id="modal-sem-movimentos-titulo">Mensagem</h4>
            <p>N&atilde;o existe movimenta&ccedil;&atilde;o do Produto selecionado</p>
            <div class="modal-confirmacao-acoes">
                <button type="button" class="botao pequeno" id="btn-sem-movimentos-ok">Ok</button>
            </div>
        </div>
    </div>
<?php else: ?>
<div class="painel">
    <div class="painel-cabecalho">
        <h3>Movimentos do produto: <?= (int) $produto['id'] ?> - <?= html_escape($produto['descricao']) ?></h3>
    </div>

    <div class="tabela-wrap" style="max-height:60vh; overflow-y:auto;">
        <table class="tabela">
            <thead>
                <tr>
                    <th style="width:150px; white-space:nowrap;">Data</th>
                    <th style="width:80px">Tipo</th>
                    <th class="num" style="width:70px">Qtd</th>
                    <th class="num" style="width:140px">Saldo</th>
                    <th style="width:100px">Origem</th>
                    <th>Detalhe</th>
                    <th class="centro" style="width:110px">A&ccedil;&atilde;o</th>
                </tr>
            </thead>
            <tbody>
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
                                    <input type="hidden" name="voltar" value="estoque/movimentos_produto/<?= (int) $produto['id'] ?><?= $modal ? '?modal=1' : '' ?>">
                                    <?php if ($modal): ?><input type="hidden" name="modal" value="1"><?php endif; ?>
                                    <button type="button" class="botao perigo pequeno btn-estornar-movimento" data-mensagem="Confirma Estorno do Movimento da <?= html_escape($data_mov) ?>?">Estornar</button>
                                <?= form_close() ?>
                            <?php else: ?>
                                <span class="ajuda">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="painel-corpo" style="display:flex; justify-content:flex-end; gap:8px;">
        <button type="button" class="botao secundario" id="btn-fechar-mov-produto">Fechar</button>
    </div>
</div>
<?php endif; ?>

<div id="modal-confirma-estorno" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:9999; padding:20px;">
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

<script>
(function () {
    // Oculta o Fechar do topo do modal para manter apenas um botao Fechar.
    var topo = document.getElementById('modal-fechar-topo');
    if (topo) topo.style.display = 'none';

    var btn = document.getElementById('btn-fechar-mov-produto');
    if (btn) {
        btn.addEventListener('click', function () {
            if (window.parent && window.parent !== window) {
                window.parent.postMessage({type:'fechar-modal-estoque'}, '*');
            } else {
                window.history.back();
            }
        });
    }

    var btnSemMov = document.getElementById('btn-sem-movimentos-ok');
    if (btnSemMov) {
        function fecharSemMov() {
            if (window.parent && window.parent !== window) {
                window.parent.postMessage({type:'fechar-modal-estoque'}, '*');
            } else {
                window.history.back();
            }
        }
        btnSemMov.addEventListener('click', fecharSemMov);
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') fecharSemMov();
        });
        btnSemMov.focus();
    }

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
