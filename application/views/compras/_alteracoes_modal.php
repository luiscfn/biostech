<?php
// Fragmento HTML para o modal de alteracoes do pedido de compra.
?>
<div class="alteracoes-modal-interno" style="display:flex; flex-direction:column; min-height:0; max-height:calc(90vh - 38px);">
    <h4 style="margin:0 0 12px;">Altera&ccedil;&otilde;es - Pedido <?= (int) $registro['numero'] ?></h4>

    <div class="alteracoes-scroll" style="flex:1 1 auto; min-height:0; overflow-y:auto; max-height:260px;">
        <?php $this->load->view('compras/_log', array('log' => $log)); ?>
    </div>

    <div class="modal-confirmacao-acoes" style="flex:0 0 auto; margin-top:14px; padding-top:12px; border-top:1px solid #eef1f5; background:var(--branco);">
        <button type="button" class="botao secundario" data-fechar-modal>Fechar</button>
    </div>
</div>
