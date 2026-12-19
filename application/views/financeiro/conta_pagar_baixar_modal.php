<?php
$valor = (float) $registro['valor'];
$fechada = (int) $registro['situacao'] === 2;
$saldo_caixa = isset($saldo_caixa) ? (float) $saldo_caixa : 0.0;
$saldo_conta = isset($saldo_conta) ? (float) $saldo_conta : 0.0;
$baixa = isset($baixa) && is_array($baixa) ? $baixa : NULL;

$banco_texto = trim((string) $registro['banco']
    . ( ! empty($registro['banco_nome']) ? ' - ' . $registro['banco_nome'] : ''));
$agencia_texto = trim((string) $registro['agencia']
    . ( ! empty($registro['agencia_nome']) ? ' - ' . $registro['agencia_nome'] : ''));
$conta_texto = trim((string) $registro['conta']
    . ( ! empty($registro['conta_titular']) ? ' - ' . $registro['conta_titular'] : ''));

$data_pagamento = $baixa && ! empty($baixa['data_pagamento']) ? $baixa['data_pagamento'] : ($registro['data_baixa'] ?? NULL);
$saldo_caixa_dia = $baixa && isset($baixa['saldo_caixa']) ? (float) $baixa['saldo_caixa'] : NULL;
$saldo_conta_dia = $baixa && isset($baixa['saldo_conta']) ? (float) $baixa['saldo_conta'] : NULL;
$saiu_caixa = ! empty($registro['ret_caixa']) && bd_bool($registro['ret_caixa']);

// Fragmento HTML para baixa de conta a pagar em modal.
?>
<style>
#form-baixa-cp input[type=date] {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid var(--borda);
    border-radius: 8px;
    font-size: 13.5px;
    font-family: inherit;
    background: #fff;
    color: var(--texto);
    box-sizing: border-box;
}
#modal-baixar-cp .detalhes .detalhe .rotulo {
    font-size: 12px;
    font-weight: 600;
    color: #2a3a55;
    text-transform: uppercase;
    letter-spacing: .4px;
    margin-bottom: 6px;
}
#modal-baixar-cp .detalhes .detalhe .valor {
    padding: 10px 12px;
    border: 1px solid var(--borda);
    border-radius: 8px;
    background: #fff;
    color: var(--texto);
    font-size: 13.5px;
    line-height: 1.2;
    min-height: 38px;
    box-sizing: border-box;
    word-break: break-word;
}
#modal-baixar-cp .detalhes.detalhes-cinza .valor {
    background: #eef1f6;
    font-size: 12px;
}
@media (max-width: 760px) {
    .detalhes.cp-detalhes-fornecedor { grid-template-columns: 1fr !important; }
}
</style>
<div style="max-height:calc(90vh - 38px); overflow-y:auto; padding-right:4px;">
    <div class="painel-cabecalho" style="padding-top:0;">
        <h3>Baixar conta a pagar <?= (int) $registro['numero'] ?>/<?= (int) $registro['parcela'] ?></h3>
    </div>

    <div class="painel-corpo">
        <div class="detalhes detalhes-cinza cp-detalhes-fornecedor" style="grid-template-columns:minmax(0, 1fr) 220px 170px; margin-bottom:18px;">
            <div class="detalhe">
                <div class="rotulo">Fornecedor</div>
                <div class="valor"><?= html_escape($registro['fornecedor_nome'] ? $registro['fornecedor_nome'] : '-') ?></div>
            </div>
            <div class="detalhe">
                <div class="rotulo">Cidade</div>
                <div class="valor"><?= html_escape( ! empty($registro['fornecedor_cidade']) ? $registro['fornecedor_cidade'] : '-') ?></div>
            </div>
            <div class="detalhe">
                <div class="rotulo">CNPJ</div>
                <div class="valor"><?= html_escape( ! empty($registro['fornecedor_cnpj']) ? $registro['fornecedor_cnpj'] : '-') ?></div>
            </div>
        </div>

        <div class="detalhes detalhes-cinza" style="margin-bottom:18px">
            <div class="detalhe">
                <div class="rotulo">Vencimento</div>
                <div class="valor"><?= data_br($registro['vencimento']) ?></div>
            </div>
            <div class="detalhe">
                <div class="rotulo">Valor do título</div>
                <div class="valor"><strong><?= moeda_br($valor) ?></strong></div>
            </div>
            <div class="detalhe">
                <div class="rotulo">Documento</div>
                <div class="valor"><?= html_escape($registro['documento'] ? $registro['documento'] : '-') ?></div>
            </div>
        </div>

        <?php if ($fechada): ?>
            <div class="detalhes" style="margin-bottom:18px">
                <div class="detalhe">
                    <div class="rotulo">Data da baixa</div>
                    <div class="valor"><?= data_br($data_pagamento) ?></div>
                </div>
                <div class="detalhe" style="flex:2; min-width:220px;">
                    <div class="rotulo">Banco</div>
                    <div class="valor"><?= html_escape($banco_texto !== '' ? $banco_texto : '-') ?></div>
                </div>
                <div class="detalhe">
                    <div class="rotulo">Agência</div>
                    <div class="valor"><?= html_escape($agencia_texto !== '' ? $agencia_texto : '-') ?></div>
                </div>
                <div class="detalhe" style="flex:2; min-width:220px;">
                    <div class="rotulo">Conta</div>
                    <div class="valor"><?= html_escape($conta_texto !== '' ? $conta_texto : '-') ?></div>
                </div>
            </div>
            <div class="detalhes" style="margin-bottom:18px">
                <div class="detalhe">
                    <div class="rotulo">Saldo no dia (conta)</div>
                    <div class="valor"><?= $saldo_conta_dia !== NULL ? moeda_br($saldo_conta_dia) : '-' ?></div>
                </div>
                <div class="detalhe">
                    <div class="rotulo">Saldo atual (conta)</div>
                    <div class="valor"><?= moeda_br($saldo_conta) ?></div>
                </div>
                <div class="detalhe">
                    <div class="rotulo">Saiu do caixa</div>
                    <div class="valor"><?= $saiu_caixa ? 'Sim' : 'Não' ?></div>
                </div>
                <div class="detalhe">
                    <div class="rotulo">Saldo no dia (caixa)</div>
                    <div class="valor"><?= $saldo_caixa_dia !== NULL ? moeda_br($saldo_caixa_dia) : '-' ?></div>
                </div>
                <div class="detalhe">
                    <div class="rotulo">Saldo atual (caixa)</div>
                    <div class="valor"><?= moeda_br($saldo_caixa) ?></div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ( ! $fechada): ?>
        <?= form_open('financeiro/conta_pagar_baixar/' . $registro['id'], array('id' => 'form-baixa-cp')) ?>

            <?php if ( ! empty($modal)): ?>
                <input type="hidden" name="modal" value="1">
                <input type="hidden" name="pedido" value="<?= (int) $pedido_numero ?>">
            <?php endif; ?>

            <div class="form-grid">
                <!-- Linha 1: Banco, Agência, Conta (espelho da conta, somente leitura) -->
                <div class="campo meio">
                    <label for="banco">Banco</label>
                    <input type="text" name="banco" id="banco" disabled
                           value="<?= html_escape($banco_texto !== '' ? $banco_texto : '-') ?>"
                           style="background:#eef1f6; font-size:12px;">
                </div>
                <div class="campo meio">
                    <label for="agencia">Agência</label>
                    <input type="text" name="agencia" id="agencia" disabled
                           value="<?= html_escape($agencia_texto !== '' ? $agencia_texto : '-') ?>"
                           style="background:#eef1f6;">
                </div>
                <div class="campo meio">
                    <label for="conta_codigo">Conta bancária</label>
                    <input type="text" id="conta_codigo" disabled
                           value="<?= html_escape($conta_texto !== '' ? $conta_texto : '-') ?>"
                           style="background:#eef1f6;">
                    <input type="hidden" name="conta_codigo" value="<?= (int) $registro['conta_bancaria_id'] ?>">
                </div>

                <!-- Linha 2: Saldo em caixa, Saldo na conta e opções de movimento -->
                <div class="campo meio">
                    <label for="saldo_caixa">Saldo em caixa</label>
                    <input type="text" name="saldo_caixa" id="saldo_caixa" inputmode="decimal" disabled
                           value="<?= number_format($saldo_caixa, 2, ',', '.') ?>"
                           style="background:#eef1f6; text-align:left;">
                </div>
                <div class="campo meio">
                    <label for="saldo_conta">Saldo na conta</label>
                    <input type="text" name="saldo_conta" id="saldo_conta" inputmode="decimal" disabled
                           value="<?= number_format($saldo_conta, 2, ',', '.') ?>"
                           style="background:#eef1f6; text-align:left;">
                </div>
                <div class="campo meio" style="display:flex; flex-direction:column; gap:8px; padding-top:20px;">
                    <label class="check" style="margin-top:0; white-space:nowrap;">
                        <input type="checkbox" name="gerar_movimento" value="1"
                            <?= ! empty($registro['banco']) && ! empty($registro['conta']) ? 'checked' : '' ?>>
                        Gerar movimento bancário (débito)
                    </label>
                    <label class="check" style="margin-top:0; white-space:nowrap;">
                        <input type="checkbox" name="gerar_caixa" value="1" <?= bd_bool($registro['ret_caixa']) ? 'checked' : '' ?>>
                        Lançar saída no caixa
                    </label>
                </div>

                <!-- Linha 3: Data do pagamento, Multa, Juros, Desconto, Valor pago -->
                <div class="campo meio">
                    <label for="data_pagamento">Data do pagamento *</label>
                    <input type="date" name="data_pagamento" id="data_pagamento" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="campo um">
                    <label for="multa">Multa</label>
                    <input type="text" name="multa" id="multa" inputmode="decimal" value="" data-calculo="baixa">
                </div>
                <div class="campo um">
                    <label for="juros">Juros</label>
                    <input type="text" name="juros" id="juros" inputmode="decimal" value="" data-calculo="baixa">
                </div>
                <div class="campo um">
                    <label for="desconto">Desconto</label>
                    <input type="text" name="desconto" id="desconto" inputmode="decimal" value="" data-calculo="baixa">
                </div>
                <div class="campo um">
                    <label for="valor_pago">Valor pago *</label>
                    <input type="text" name="valor_pago" id="valor_pago" inputmode="decimal"
                           value="<?= number_format($valor, 2, ',', '.') ?>" required
                           data-valor-base="<?= number_format($valor, 2, '.', '') ?>" disabled>
                </div>
            </div>

            <div class="form-acoes" style="gap:10px">
                <button type="submit" class="botao" id="btn-confirmar-baixa">Confirmar Baixa</button>
                <button type="button" class="botao perigo" id="btn-cancelar-baixa-modal" disabled>Cancelar Baixa</button>
                <button type="button" class="botao secundario" data-fechar-modal>Fechar</button>
            </div>

        <?= form_close() ?>
        <?php else: ?>

            <div class="form-grid">
                <div class="campo full">
                    <label for="motivo_cancelamento_baixa">Motivo do cancelamento da baixa</label>
                    <input type="text" name="motivo_cancelamento_baixa" id="motivo_cancelamento_baixa"
                           placeholder="Informe o motivo do cancelamento da baixa" required>
                </div>
            </div>

            <div class="form-acoes" style="gap:10px">
                <button type="button" class="botao" id="btn-confirmar-baixa" disabled>Confirmar Baixa</button>
                <button type="button" class="botao perigo" id="btn-cancelar-baixa-modal">Cancelar Baixa</button>
                <button type="button" class="botao secundario" data-fechar-modal>Fechar</button>
            </div>

        <?php endif; ?>
    </div>
</div>

<script>
(function () {
    var modal = document.getElementById('modal-baixar-cp');
    var corpo = document.getElementById('modal-baixar-cp-conteudo');
    var btnConfirmar = document.getElementById('btn-confirmar-baixa');
    var btnCancelarBaixa = document.getElementById('btn-cancelar-baixa-modal');
    var fechada = <?= $fechada ? 'true' : 'false' ?>;

    if (!btnConfirmar || !btnCancelarBaixa || !corpo) { return; }

    btnCancelarBaixa.addEventListener('click', function () {
        if (fechada) {
            var motivo = document.getElementById('motivo_cancelamento_baixa');
            if (motivo && motivo.value.trim() === '') {
                motivo.focus();
                return;
            }

            window.confirmarSistema('Confirma o cancelamento da baixa desta conta a pagar?', function () {
                var fd = new FormData();
                fd.append('motivo', motivo ? motivo.value : '');

                var csrf = document.querySelector('input[name="biostech_csrf"]');
                if (csrf) { fd.append(csrf.name, csrf.value); }

                fetch('<?= site_url('financeiro/conta_pagar_estornar/' . $registro['id']) ?>', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: fd
                })
                .then(function (resposta) {
                    if (!resposta.ok) { throw new Error('erro'); }
                    return resposta.text();
                })
                .then(function () {
                    modal.classList.remove('visivel');
                    window.location.reload();
                })
                .catch(function () {
                    window.avisoSistema('Não foi possível cancelar a baixa.');
                });
            });
        }
    });
})();
</script>
