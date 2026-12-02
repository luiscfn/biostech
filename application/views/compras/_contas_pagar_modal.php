<?php
// Fragmento HTML para o modal de contas a pagar do pedido de compra.
?>
<div style="display:flex; flex-direction:column; min-height:0; max-height:calc(90vh - 38px);">
    <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:12px; flex:0 0 auto;">
        <h4 style="margin:0;">Contas a pagar - Pedido <?= (int) $registro['numero'] ?></h4>
        <button type="button" class="botao secundario pequeno" data-fechar-modal>Fechar</button>
    </div>

    <div style="flex:1 1 auto; min-height:0; overflow-y:auto;">
        <?php $this->load->view('compras/_contas', array('contas' => $contas)); ?>
    </div>

    <div class="modal-confirmacao-acoes" style="flex:0 0 auto; margin-top:14px; padding-top:12px; border-top:1px solid #eef1f5; background:var(--branco);">
        <button type="button" class="botao secundario" data-fechar-modal>Fechar</button>
    </div>
</div>
