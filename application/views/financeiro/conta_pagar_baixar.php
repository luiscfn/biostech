<?php
$valor = (float) $registro['valor'];
$saldo_caixa = isset($saldo_caixa) ? (float) $saldo_caixa : 0.0;
$saldo_conta = isset($saldo_conta) ? (float) $saldo_conta : 0.0;

$banco_texto = trim((string) $registro['banco']
    . ( ! empty($registro['banco_nome']) ? ' - ' . $registro['banco_nome'] : ''));
$agencia_texto = trim((string) $registro['agencia']
    . ( ! empty($registro['agencia_nome']) ? ' - ' . $registro['agencia_nome'] : ''));
$conta_texto = trim((string) $registro['conta']
    . ( ! empty($registro['conta_titular']) ? ' - ' . $registro['conta_titular'] : ''));
?>
<div class="painel">
    <div class="painel-cabecalho">
        <h3>Baixar conta a pagar <?= (int) $registro['numero'] ?>/<?= (int) $registro['parcela'] ?></h3>

        <div class="acoes-ficha">
            <a class="botao secundario pequeno" href="<?= site_url('financeiro/conta_pagar_editar/' . $registro['id']) ?>">Voltar</a>
        </div>
    </div>

    <div class="painel-corpo">
        <div class="detalhes" style="margin-bottom:18px">
            <div class="detalhe">
                <div class="rotulo">Fornecedor</div>
                <div class="valor"><?= html_escape($registro['fornecedor_nome'] ? $registro['fornecedor_nome'] : '-') ?></div>
            </div>
            <div class="detalhe">
                <div class="rotulo">Vencimento</div>
                <div class="valor"><?= data_br($registro['vencimento']) ?></div>
            </div>
            <div class="detalhe">
                <div class="rotulo">Valor do titulo</div>
                <div class="valor"><strong><?= moeda_br($valor) ?></strong></div>
            </div>
            <div class="detalhe">
                <div class="rotulo">Documento</div>
                <div class="valor"><?= html_escape($registro['documento'] ? $registro['documento'] : '-') ?></div>
            </div>
        </div>

        <?= form_open('financeiro/conta_pagar_baixar/' . $registro['id'], array('id' => 'form-baixa-cp')) ?>

            <div class="form-grid">
                <div class="campo terco">
                    <label for="data_pagamento">Data do pagamento *</label>
                    <input type="date" name="data_pagamento" id="data_pagamento" value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="campo terco">
                    <label for="multa">Multa</label>
                    <input type="text" name="multa" id="multa" inputmode="decimal" value="0,00" data-calculo="baixa">
                </div>

                <div class="campo terco">
                    <label for="juros">Juros</label>
                    <input type="text" name="juros" id="juros" inputmode="decimal" value="0,00" data-calculo="baixa">
                </div>

                <div class="campo terco">
                    <label for="desconto">Desconto</label>
                    <input type="text" name="desconto" id="desconto" inputmode="decimal" value="0,00" data-calculo="baixa">
                </div>

                <div class="campo terco">
                    <label for="valor_pago">Valor pago *</label>
                    <input type="text" name="valor_pago" id="valor_pago" inputmode="decimal"
                           value="<?= number_format($valor, 2, ',', '.') ?>" required readonly
                           data-valor-base="<?= number_format($valor, 2, '.', '') ?>">
                </div>

                <div class="campo terco">
                    <label for="banco">Banco</label>
                    <input type="text" id="banco" readonly
                           value="<?= html_escape($banco_texto !== '' ? $banco_texto : '-') ?>"
                           style="font-size:12px;">
                </div>

                <div class="campo terco">
                    <label for="agencia">Agência</label>
                    <input type="text" id="agencia" readonly
                           value="<?= html_escape($agencia_texto !== '' ? $agencia_texto : '-') ?>">
                </div>

                <div class="campo terco">
                    <label for="conta_codigo">Conta bancária</label>
                    <input type="text" id="conta_codigo" readonly
                           value="<?= html_escape($conta_texto !== '' ? $conta_texto : '-') ?>">
                    <input type="hidden" name="conta_codigo" value="<?= (int) $registro['conta_bancaria_id'] ?>">
                </div>

                <div class="campo terco">
                    <label for="saldo_caixa">Saldo em caixa</label>
                    <input type="text" name="saldo_caixa" id="saldo_caixa" inputmode="decimal" readonly
                           value="<?= number_format($saldo_caixa, 2, ',', '.') ?>">
                </div>

                <div class="campo terco">
                    <label for="saldo_conta">Saldo na conta</label>
                    <input type="text" name="saldo_conta" id="saldo_conta" inputmode="decimal" readonly
                           value="<?= number_format($saldo_conta, 2, ',', '.') ?>">
                </div>

                <div class="campo terco">
                    <label class="check">
                        <input type="checkbox" name="gerar_movimento" value="1"
                            <?= ! empty($registro['banco']) && ! empty($registro['conta']) ? 'checked' : '' ?>>
                        Gerar movimento bancario (debito)
                    </label>
                </div>

                <div class="campo terco">
                    <label class="check">
                        <input type="checkbox" name="gerar_caixa" value="1" <?= bd_bool($registro['ret_caixa']) ? 'checked' : '' ?>>
                        Lancar saida no caixa
                    </label>
                </div>
            </div>

            <div class="form-acoes">
                <button type="submit" class="botao">Confirmar Baixa</button>
                <a class="botao secundario" href="<?= site_url('financeiro/conta_pagar_editar/' . $registro['id']) ?>">Cancelar</a>
            </div>

        <?= form_close() ?>
    </div>
</div>

<script src="<?= base_url('assets/js/financeiro.js') ?>"></script>
