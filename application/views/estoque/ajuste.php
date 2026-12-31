<?php
$edita_produto = ! empty($produto);
$data_padrao   = date('Y-m-d');
$modal         = ! empty($modal);
?>

<div class="painel">
    <div class="painel-cabecalho">
        <h3>Ajuste de inventário</h3>
    </div>

    <div class="painel-corpo">
        <?= form_open('estoque/ajuste' . ($modal ? '?modal=1' : ''), array('id' => 'form-ajuste-estoque')) ?>

            <div class="form-grid" style="row-gap:10px;">
                <div class="campo full" style="margin-bottom:0;">
                    <label for="produto_busca">Produto *</label>
                    <div class="autocomplete"
                         data-url="<?= site_url('estoque/buscar_produtos') ?>"
                         data-estoque="#saldo_atual"
                         data-unidade="#unidade_atual">
                        <input type="text" id="produto_busca" class="autocomplete-busca"
                               value="<?= $edita_produto ? html_escape($produto['descricao']) : '' ?>"
                               placeholder="Digite o código ou a descrição do produto..." autocomplete="off"
                               <?= $modal ? 'readonly tabindex="-1" style="background:#f3f4f6; cursor:not-allowed;"' : '' ?>>
                        <input type="hidden" name="produto_id" id="produto_id"
                               value="<?= $edita_produto ? (int) $produto['id'] : '' ?>">
                        <div class="autocomplete-lista"></div>
                    </div>
                    <?= form_error('produto_id') ?>
                </div>

                <div class="campo full" style="padding:0; margin:0;">
                    <div style="display:flex; gap:16px; flex-wrap:wrap; align-items:flex-end; justify-content:flex-start;">
                        <div class="campo" style="max-width:420px; min-width:260px; margin:0; flex:1 1 320px;">
                            <label>Unidade</label>
                            <input type="text" id="unidade_atual" readonly tabindex="-1"
                                   value="<?= $edita_produto ? html_escape($produto['unidade']) : '' ?>">
                        </div>

                        <div class="campo" style="max-width:150px; margin:0; flex:0 0 150px; text-align:center;">
                            <label style="display:block; text-align:center; color:#0b3d6b; font-weight:700;">Saldo Atual</label>
                            <input type="text" id="saldo_atual" readonly tabindex="-1" data-sem-moeda
                                   value="<?= $edita_produto ? (int) $produto['saldo'] : '' ?>"
                                   style="text-align:center; font-size:18px; font-weight:700; color:#0b3d6b; background:#eaf2fb; border:2px solid #0b3d6b;">
                        </div>

                        <div class="campo" style="max-width:180px; margin:0; flex:0 0 180px; text-align:center;">
                            <label for="quantidade_contada" style="display:block; text-align:center;">Quantidade contada *</label>
                            <input type="number" name="quantidade_contada" id="quantidade_contada" min="0" step="1" value="0" style="height:38px; text-align:center;" oninput="if(this.value!=='' && Number(this.value)<0){this.value=0;}">
                        </div>

                        <div class="campo" style="max-width:180px; margin:0; flex:0 0 180px; text-align:center;">
                            <label for="data" style="display:block; text-align:center;">Data da contagem *</label>
                            <input type="date" name="data" id="data" value="<?= html_escape($data_padrao) ?>" style="height:38px; text-align:center;">
                        </div>
                    </div>
                </div>

                <div class="campo full" style="margin-bottom:0;">
                    <label for="motivo">Motivo / observação</label>
                    <input type="text" name="motivo" id="motivo" maxlength="200" placeholder="Contagem mensal, perda, avaria, correção...">
                    <div class="ajuda">Informe o saldo físico encontrado. A diferença será lançada como ajuste.</div>
                </div>
            </div>

            <div class="form-acoes" style="margin-top:10px;">
                <button type="submit" class="botao sucesso" id="btn-confirmar-ajuste">Confirmar Ajuste</button>
                <button type="reset" class="botao secundario">Cancelar</button>
                <button type="button" class="botao secundario" id="btn-fechar-ajuste">Fechar</button>
            </div>

        <?= form_close() ?>
    </div>
</div>

<div id="modal-confirma-ajuste" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:9999; padding:20px;">
    <div style="background:#fff; max-width:520px; width:100%; margin:60px auto; border-radius:6px; overflow:hidden; box-shadow:0 10px 30px rgba(0,0,0,.25);">
        <div style="padding:14px 16px; border-bottom:1px solid #e5e7eb; background:#f8f9fb;">
            <strong>Confirmação</strong>
        </div>
        <div style="padding:18px 16px; font-size:14px; color:#333;">
            <div id="modal-confirma-ajuste-texto">Confirma Ajuste de Estoque deste Produto?</div>
            <div id="modal-confirma-ajuste-aviso" style="display:none; margin-top:12px; padding:10px 12px; border-radius:4px; background:#fff3cd; color:#856404; border:1px solid #ffeeba; font-weight:600;">
                Atenção: a quantidade informada é zero. Isso vai zerar a quantidade em estoque deste produto.
            </div>
        </div>
        <div style="display:flex; gap:8px; justify-content:flex-end; padding:12px 16px; border-top:1px solid #e5e7eb; background:#fafafa;">
            <button type="button" class="botao secundario" id="modal-confirma-ajuste-nao">Não</button>
            <button type="button" class="botao" id="modal-confirma-ajuste-sim">Sim</button>
        </div>
    </div>
</div>

<script src="<?= base_url('assets/js/autocomplete.js') ?>"></script>
<script>
(function () {
    var topo = document.getElementById('modal-fechar-topo');
    if (topo) topo.style.display = 'none';

    var btnFechar = document.getElementById('btn-fechar-ajuste');
    if (btnFechar) {
        btnFechar.addEventListener('click', function () {
            if (window.parent && window.parent !== window) {
                window.parent.postMessage({type:'fechar-modal-estoque'}, '*');
            } else {
                window.location.href = '<?= site_url('estoque') ?>';
            }
        });
    }

    var form = document.getElementById('form-ajuste-estoque');
    var qtd = document.getElementById('quantidade_contada');
    var modal = document.getElementById('modal-confirma-ajuste');
    var aviso = document.getElementById('modal-confirma-ajuste-aviso');
    var btnSim = document.getElementById('modal-confirma-ajuste-sim');
    var btnNao = document.getElementById('modal-confirma-ajuste-nao');
    var confirmado = false;

    function abrirConfirmacao() {
        if (!modal) return;
        var valor = qtd ? Number(qtd.value) : 0;
        if (aviso) aviso.style.display = (valor === 0) ? 'block' : 'none';
        modal.style.display = 'block';
    }
    function fecharConfirmacao() {
        if (modal) modal.style.display = 'none';
    }

    if (form) {
        form.addEventListener('submit', function (e) {
            if (confirmado) return true;
            e.preventDefault();
            if (qtd && qtd.value !== '' && Number(qtd.value) < 0) {
                qtd.value = 0;
            }
            abrirConfirmacao();
            return false;
        });
    }
    if (btnNao) btnNao.addEventListener('click', fecharConfirmacao);
    if (btnSim) btnSim.addEventListener('click', function () {
        confirmado = true;
        fecharConfirmacao();
        if (form) form.submit();
    });
})();
</script>

