<?php
// Fragmento HTML para o modal de contas a pagar do pedido de compra.
// A tela de edicao da conta a pagar e carregada em um iframe para manter
// os scripts e os ids do formulario isolados dos campos do pedido.
?>
<div style="display:flex; flex-direction:column; height:calc(90vh - 70px); min-height:0;">
    <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:12px; flex:0 0 auto;">
        <h4 style="margin:0;">Contas a pagar - Pedido <?= (int) $registro['numero'] ?></h4>
    </div>

    <div style="flex:1 1 auto; min-height:0;">
        <?php if ( ! empty($url_conta)): ?>
            <iframe src="<?= html_escape($url_conta) ?>"
                    title="Conta a pagar do pedido <?= (int) $registro['numero'] ?>"
                    style="display:block; width:100%; height:100%; min-height:420px; border:1px solid #dbe3ee; border-radius:8px; background:#fff;"></iframe>
        <?php else: ?>
            <p style="padding:20px">Nenhuma conta a pagar gerada para este pedido.</p>
        <?php endif; ?>
    </div>

    <?php if (empty($url_conta)): ?>
        <div class="modal-confirmacao-acoes" style="flex:0 0 auto; margin-top:14px; padding-top:12px; border-top:1px solid #eef1f5; background:var(--branco);">
            <button type="button" class="botao secundario" data-fechar-modal>Fechar</button>
        </div>
    <?php endif; ?>
</div>
