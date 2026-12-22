<?php
$valor_titulo = (float) $registro['valor'];
$valor_liquido = isset($registro['vliq']) && $registro['vliq'] !== NULL ? (float) $registro['vliq'] : 0.0;
$valor = $valor_liquido > 0 ? $valor_liquido : $valor_titulo;

$pendencias = array();

$banco_informado = trim((string) $registro['banco']) !== ''
    || trim((string) $registro['agencia']) !== ''
    || trim((string) $registro['conta']) !== '';
$banco_completo = trim((string) $registro['banco']) !== ''
    && trim((string) $registro['agencia']) !== ''
    && trim((string) $registro['conta']) !== '';
$entrou_caixa = ! empty($registro['ret_caixa']) && bd_bool($registro['ret_caixa']);

if ($banco_informado && ! $banco_completo)
{
    if (trim((string) $registro['banco']) === '')   { $pendencias[] = 'Banco'; }
    if (trim((string) $registro['agencia']) === '') { $pendencias[] = 'Agência'; }
    if (trim((string) $registro['conta']) === '')   { $pendencias[] = 'Conta'; }
}

if ( ! $banco_informado && ! $entrou_caixa)
{
    $pendencias[] = 'Banco/Agência/Conta ou Entrar no caixa';
}

if ($banco_completo && $entrou_caixa)
{
    $pendencias[] = 'Informe os dados bancários OU marque Entrar no caixa (não ambos)';
}

$pode_baixar = empty($pendencias);
?>
<div class="painel">
    <div class="painel-cabecalho">
        <h3>Baixar conta a receber <?= (int) $registro['codigo'] ?>/<?= (int) $registro['parcela'] ?></h3>

        <div class="acoes-ficha">
            <a class="botao secundario pequeno" href="<?= site_url('financeiro/conta_receber_editar/' . $registro['codigo']) ?>">Voltar</a>
        </div>
    </div>

    <div class="painel-corpo">
        <div class="alert alert-info" style="margin:0 0 22px; font-weight:700; font-size:13px;">
            Ao confirmar, será gerado um crédito na conta bancária ou no Caixa Diário no valor recebido.
        </div>

        <div class="detalhes" style="margin-bottom:18px">
            <div class="detalhe">
                <div class="rotulo">Cliente</div>
                <div class="valor"><?= html_escape($registro['cliente_nome'] ? $registro['cliente_nome'] : '-') ?></div>
            </div>
            <div class="detalhe">
                <div class="rotulo">Vencimento</div>
                <div class="valor"><?= data_br($registro['data_vencimento']) ?></div>
            </div>
            <div class="detalhe">
                <div class="rotulo">Valor do título</div>
                <div class="valor">
                    <strong><?= moeda_br($valor_titulo) ?></strong>
                    <?php if (abs($valor - $valor_titulo) >= 0.005): ?>
                        <div class="ajuda">líquido <?= moeda_br($valor) ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="detalhe">
                <div class="rotulo">Documento</div>
                <div class="valor"><?= html_escape($registro['numero_documento'] ? $registro['numero_documento'] : '-') ?></div>
            </div>
        </div>

        <?php if ( ! $pode_baixar): ?>
            <div class="alert alert-warning" style="margin-bottom:14px">
                Não é possível baixar o título. Verifique: <strong><?= html_escape(implode(', ', $pendencias)) ?></strong>.
                <a href="<?= site_url('financeiro/conta_receber_editar/' . $registro['codigo']) ?>">Editar título</a>
            </div>
        <?php endif; ?>

        <?= form_open('financeiro/conta_receber_baixar/' . $registro['codigo'], array('id' => 'form-baixa-cr')) ?>

            <div class="form-grid">
                <div class="campo terco">
                    <label for="data_pagamento">Data do recebimento *</label>
                    <input type="date" name="data_pagamento" id="data_pagamento" value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="campo terco">
                    <label for="multa">Multa</label>
                    <input type="text" name="multa" id="multa" inputmode="decimal" value="0,00" data-calculo="baixa-cr">
                </div>

                <div class="campo terco">
                    <label for="juros">Juros</label>
                    <input type="text" name="juros" id="juros" inputmode="decimal" value="0,00" data-calculo="baixa-cr">
                </div>

                <div class="campo terco">
                    <label for="desconto">Desconto</label>
                    <input type="text" name="desconto" id="desconto" inputmode="decimal" value="0,00" data-calculo="baixa-cr">
                </div>

                <div class="campo terco">
                    <label for="valor_recebido">Valor recebido *</label>
                    <input type="text" name="valor_recebido" id="valor_recebido" inputmode="decimal"
                           value="<?= number_format($valor, 2, ',', '.') ?>" required readonly
                           data-valor-base="<?= number_format($valor, 2, '.', '') ?>">
                </div>

                <div class="campo terco">
                    <label style="display:flex; align-items:center; gap:8px; height:38px; font-weight:700; color:#2c3e50; text-transform:uppercase; font-size:12px; white-space:nowrap;">
                        <input type="checkbox" disabled <?= $entrou_caixa ? 'checked' : '' ?>
                               style="width:16px; height:16px; margin:0;">
                        Entra no Caixa?
                    </label>
                </div>
            </div>

            <div class="form-acoes">
                <button type="submit" class="botao" id="btn-confirmar-baixa"<?= $pode_baixar ? '' : ' disabled' ?>>Confirmar Recebimento</button>
                <a class="botao secundario" href="<?= site_url('financeiro/conta_receber_editar/' . $registro['codigo']) ?>">Cancelar</a>
            </div>

        <?= form_close() ?>
    </div>
</div>

<script src="<?= base_url('assets/js/financeiro.js') ?>"></script>
<script>
(function () {
    var formBaixa = document.getElementById('form-baixa-cr');

    if (!formBaixa) { return; }

    formBaixa.addEventListener('submit', function (ev) {
        ev.preventDefault();

        if (!formBaixa.checkValidity()) {
            formBaixa.reportValidity();
            return;
        }

        window.confirmarSistema('Confirma Baixa e Recebimento da da Conta?', function () {
            formBaixa.submit();
        });
    });
})();
</script>
