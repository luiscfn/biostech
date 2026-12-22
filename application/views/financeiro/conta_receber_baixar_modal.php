<?php
$valor_titulo = (float) $registro['valor'];
$valor_liquido = isset($registro['vliq']) && $registro['vliq'] !== NULL ? (float) $registro['vliq'] : 0.0;
$valor = $valor_liquido > 0 ? $valor_liquido : $valor_titulo;
$fechada = (int) $registro['situacao'] === 2;
$saldo_caixa = isset($saldo_caixa) ? (float) $saldo_caixa : 0.0;
$saldo_conta = isset($saldo_conta) ? (float) $saldo_conta : 0.0;
$saldo_caixa_dia = isset($saldo_caixa_dia) ? $saldo_caixa_dia : NULL;
$saldo_conta_dia = isset($saldo_conta_dia) ? $saldo_conta_dia : NULL;
$baixa = isset($baixa) && is_array($baixa) ? $baixa : NULL;

$banco_texto = trim((string) $registro['banco']
    . ( ! empty($registro['banco_nome']) ? ' - ' . $registro['banco_nome'] : ''));
$agencia_texto = trim((string) $registro['agencia']
    . ( ! empty($registro['agencia_nome']) ? ' - ' . $registro['agencia_nome'] : ''));
$conta_texto = trim((string) $registro['conta']
    . ( ! empty($registro['conta_titular']) ? ' - ' . $registro['conta_titular'] : ''));

$data_pagamento = $baixa && ! empty($baixa['data_pagamento']) ? $baixa['data_pagamento'] : (isset($registro['data_baixa']) ? $registro['data_baixa'] : NULL);
$entrou_caixa = ! empty($registro['ret_caixa']) && bd_bool($registro['ret_caixa']);
$historico = trim((string) (isset($registro['historico']) ? $registro['historico'] : ''));

$banco_informado = trim((string) $registro['banco']) !== ''
    || trim((string) $registro['agencia']) !== ''
    || trim((string) $registro['conta']) !== '';
$banco_completo = trim((string) $registro['banco']) !== ''
    && trim((string) $registro['agencia']) !== ''
    && trim((string) $registro['conta']) !== '';

$pendencias = array();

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
<style>
#form-baixa-cr input[type=date] {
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
#modal-baixar-cr .detalhes .detalhe .rotulo {
    font-size: 12px;
    font-weight: 600;
    color: #2a3a55;
    text-transform: uppercase;
    letter-spacing: .4px;
    margin-bottom: 6px;
}
#modal-baixar-cr .detalhes .detalhe .valor {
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
#modal-baixar-cr .detalhes.detalhes-cinza .valor {
    background: #eef1f6;
    font-size: 12px;
}
/* Saldos da baixa/cancelamento: 5 campos compactos na mesma linha */
#modal-baixar-cr .detalhes.cr-saldos-linha {
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 8px;
}
#modal-baixar-cr .detalhes.cr-saldos-linha .detalhe .rotulo {
    font-size: 10px;
    letter-spacing: .2px;
    margin-bottom: 4px;
}
#modal-baixar-cr .detalhes.cr-saldos-linha .detalhe .valor {
    padding: 7px 8px;
    min-height: 32px;
    font-size: 12px;
    white-space: nowrap;
}
@media (max-width: 760px) {
    .detalhes.cr-detalhes-cliente { grid-template-columns: 1fr !important; }
}
</style>
<div style="max-height:calc(90vh - 38px); overflow-y:auto; padding-right:4px;">
    <div class="painel-cabecalho" style="padding-top:0;">
        <h3>Baixar conta a receber <?= (int) $registro['codigo'] ?>/<?= (int) $registro['parcela'] ?></h3>
    </div>

    <?php if ( ! $fechada): ?>
        <div class="alert alert-info" style="margin:18px 0 22px; font-weight:700; font-size:13px;">
            Ao confirmar, será gerado um crédito na conta bancária ou no Caixa Diário no valor recebido.
        </div>
    <?php endif; ?>

    <div class="painel-corpo">
        <div class="detalhes detalhes-cinza cr-detalhes-cliente" style="grid-template-columns:minmax(0, 1fr) 220px 170px; margin-bottom:18px;">
            <div class="detalhe">
                <div class="rotulo">Cliente</div>
                <div class="valor"><?= html_escape($registro['cliente_nome'] ? $registro['cliente_nome'] : '-') ?></div>
            </div>
            <div class="detalhe">
                <div class="rotulo">Cidade</div>
                <div class="valor"><?= html_escape( ! empty($registro['cliente_cidade']) ? $registro['cliente_cidade'] : '-') ?></div>
            </div>
            <div class="detalhe">
                <div class="rotulo">CNPJ</div>
                <div class="valor"><?= html_escape( ! empty($registro['cliente_cnpj']) ? $registro['cliente_cnpj'] : '-') ?></div>
            </div>
        </div>

        <div class="detalhes detalhes-cinza" style="margin-bottom:18px">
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

        <div class="detalhes" style="grid-template-columns:1fr; margin-bottom:18px;">
            <div class="detalhe">
                <div class="rotulo">Discriminação da receita</div>
                <div class="valor"><?= $historico !== '' ? nl2br(html_escape($historico)) : '-' ?></div>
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
            <div class="detalhes cr-saldos-linha" style="margin-bottom:18px">
                <div class="detalhe">
                    <div class="rotulo">Saldo no dia (conta)</div>
                    <div class="valor"><?= $saldo_conta_dia !== NULL ? moeda_br($saldo_conta_dia) : '-' ?></div>
                </div>
                <div class="detalhe">
                    <div class="rotulo">Saldo atual (conta)</div>
                    <div class="valor"><?= moeda_br($saldo_conta) ?></div>
                </div>
                <div class="detalhe">
                    <div class="rotulo">Entrou no caixa</div>
                    <div class="valor"><?= $entrou_caixa ? 'Sim' : 'Não' ?></div>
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
        <?php if ( ! $pode_baixar): ?>
            <div class="alert alert-warning" style="margin-bottom:14px">
                Não é possível baixar o título. Verifique: <strong><?= html_escape(implode(', ', $pendencias)) ?></strong>.
                <a href="<?= site_url('financeiro/conta_receber_editar/' . $registro['codigo']) ?>">Editar título</a>
            </div>
        <?php endif; ?>
        <?= form_open('financeiro/conta_receber_baixar/' . $registro['codigo'], array('id' => 'form-baixa-cr')) ?>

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
                </div>
                <div class="campo meio">
                    <label style="display:flex; align-items:center; gap:8px; height:38px; font-weight:700; color:#2c3e50; text-transform:uppercase; font-size:12px; white-space:nowrap;">
                        <input type="checkbox" disabled <?= $entrou_caixa ? 'checked' : '' ?>
                               style="width:16px; height:16px; margin:0;">
                        Entra no Caixa?
                    </label>
                </div>

                <!-- Linha 2: Saldo em caixa e Saldo na conta -->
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

                <!-- Linha 3: Data do recebimento, Multa, Juros, Desconto, Valor recebido -->
                <div class="campo meio">
                    <label for="data_pagamento">Data do recebimento *</label>
                    <input type="date" name="data_pagamento" id="data_pagamento" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="campo um">
                    <label for="multa">Multa</label>
                    <input type="text" name="multa" id="multa" inputmode="decimal" value="" data-calculo="baixa-cr">
                </div>
                <div class="campo um">
                    <label for="juros">Juros</label>
                    <input type="text" name="juros" id="juros" inputmode="decimal" value="" data-calculo="baixa-cr">
                </div>
                <div class="campo um">
                    <label for="desconto">Desconto</label>
                    <input type="text" name="desconto" id="desconto" inputmode="decimal" value="" data-calculo="baixa-cr">
                </div>
                <div class="campo um">
                    <label for="valor_recebido">Valor recebido *</label>
                    <input type="text" name="valor_recebido" id="valor_recebido" inputmode="decimal"
                           value="<?= number_format($valor, 2, ',', '.') ?>" required readonly
                           data-valor-base="<?= number_format($valor, 2, '.', '') ?>">
                </div>
            </div>

            <div class="form-acoes" style="gap:10px">
                <button type="submit" class="botao" id="btn-confirmar-baixa"<?= $pode_baixar ? '' : ' disabled' ?>>Confirmar Recebimento</button>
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
                <button type="button" class="botao" id="btn-confirmar-baixa" disabled>Confirmar Recebimento</button>
                <button type="button" class="botao perigo" id="btn-cancelar-baixa-modal">Cancelar Baixa</button>
                <button type="button" class="botao secundario" data-fechar-modal>Fechar</button>
            </div>

        <?php endif; ?>
    </div>
</div>

<script>
(function () {
    var modal = document.getElementById('modal-baixar-cr');
    var corpo = document.getElementById('modal-baixar-cr-conteudo');
    var btnConfirmar = document.getElementById('btn-confirmar-baixa');
    var btnCancelarBaixa = document.getElementById('btn-cancelar-baixa-modal');
    var fechada = <?= $fechada ? 'true' : 'false' ?>;

    if (!btnConfirmar || !btnCancelarBaixa || !corpo) { return; }

    var formBaixa = document.getElementById('form-baixa-cr');

    if (formBaixa) {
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
    }

    btnCancelarBaixa.addEventListener('click', function () {
        if (fechada) {
            var motivo = document.getElementById('motivo_cancelamento_baixa');
            if (motivo && motivo.value.trim() === '') {
                motivo.focus();
                return;
            }

            window.confirmarSistema('Confirma o cancelamento da baixa desta conta a receber?', function () {
                var fd = new FormData();
                fd.append('motivo', motivo ? motivo.value : '');

                var csrf = document.querySelector('input[name="biostech_csrf"]');
                if (csrf) { fd.append(csrf.name, csrf.value); }

                fetch('<?= site_url('financeiro/conta_receber_estornar/' . $registro['codigo']) ?>', {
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
