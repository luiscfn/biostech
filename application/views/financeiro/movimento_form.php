<?php
$edicao    = ! empty($registro['id']);
$vinculado = $edicao && ( ! empty($registro['conta_pagar_numero']) || ! empty($registro['conta_receber_codigo']));
$bloqueio  = $vinculado ? 'disabled' : '';

$banco_atual   = $edicao ? (string) $registro['banco_codigo'] : '';
$agencia_atual = $edicao ? (string) $registro['agencia'] : '';
$conta_atual   = $edicao ? (string) $registro['conta'] : '';

// Saldos atuais por conta para o campo "Saldo da conta".
$saldos = array();

foreach ($posicao as $p)
{
    $saldos[$p['banco_codigo'] . '|' . $p['conta']] = (float) $p['saldo'];
}

if ($edicao && ! isset($saldos[$banco_atual . '|' . $conta_atual]))
{
    $saldos[$banco_atual . '|' . $conta_atual] = (float) $registro['saldo_atual'];
}

// Valores gravados que nao estao nos cadastros continuam visiveis.
$agencia_listada = FALSE;
foreach ($agencias as $a)
{
    if ((string) $a['banco_codigo'] === $banco_atual && (string) $a['agencia'] === $agencia_atual) { $agencia_listada = TRUE; break; }
}

$conta_listada = FALSE;
foreach ($contas as $c)
{
    if ((string) $c['banco_codigo'] === $banco_atual && (string) $c['conta'] === $conta_atual) { $conta_listada = TRUE; break; }
}
?>
<style>
.mov-form .mov-linha { display:grid; gap:10px 12px; align-items:end; margin-bottom:12px; }
.mov-form .mov-linha-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
.mov-form .mov-linha-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
.mov-form .campo { grid-column: auto; min-width:0; }
.mov-form label { font-size:10px; letter-spacing:.2px; margin-bottom:3px; color:#12233c; font-weight:800; }
.mov-form input[type=text],
.mov-form input[type=date],
.mov-form input[type=number],
.mov-form select,
.mov-form textarea { height:32px; padding:5px 8px; font-size:12px; }
.mov-form textarea { height:auto; min-height:70px; }
.mov-form .mov-linha-compacta input,
.mov-form .mov-linha-compacta select { height:29px; font-size:11.5px; }
.mov-form .campo-leitura .valor-campo {
    display:flex; align-items:center; height:32px; padding:5px 8px; box-sizing:border-box;
    border:1px solid var(--borda); border-radius:8px; background:#eef1f6;
    font-size:12px; font-weight:600; color:var(--texto);
}
.mov-form .mov-linha-compacta .campo-leitura .valor-campo { height:29px; font-size:11.5px; }
.mov-form .mov-aviso {
    margin:0 0 12px; padding:10px 12px; border-radius:8px; font-size:14px;
    background:#fff4e5; border:1px solid #f0c27a; color:#7a4b00;
}
.mov-form input:disabled, .mov-form select:disabled, .mov-form textarea:disabled { background:#eef1f6; color:#5b6b80; cursor:not-allowed; }
@media (max-width: 980px) {
    .mov-form .mov-linha-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 760px) {
    .mov-form .mov-linha-3,
    .mov-form .mov-linha-4 { grid-template-columns: 1fr; }
}
</style>
<div class="painel mov-form">
    <div class="painel-cabecalho">
        <h3>
            <?= $edicao ? 'Editar movimento bancario ' . (int) $registro['numero'] : 'Novo movimento bancario' ?>
        </h3>

        <div class="acoes-ficha">
            <a class="botao secundario pequeno" href="<?= site_url('financeiro/movimentos') ?>">Voltar</a>
        </div>
    </div>

    <div class="painel-corpo">
        <?php if ($vinculado): ?>
            <p class="mov-aviso">
                Este movimento foi gerado por uma baixa de
                <?= ! empty($registro['conta_pagar_numero']) ? 'conta a pagar' : 'conta a receber' ?>
                e não pode ser alterado nem excluído.
            </p>
        <?php endif; ?>

        <?= form_open($edicao ? 'financeiro/movimento_editar/' . $registro['id'] : 'financeiro/movimento_novo') ?>

            <div class="mov-linha <?= $edicao ? 'mov-linha-4' : 'mov-linha-3' ?>">
                <?php if ($edicao): ?>
                    <div class="campo">
                        <label>Número</label>
                        <input type="text" value="<?= (int) $registro['numero'] ?>" disabled>
                    </div>
                <?php endif; ?>

                <div class="campo">
                    <label for="banco_codigo">Banco</label>
                    <select name="banco_codigo" id="banco_codigo" <?= $bloqueio ?>>
                        <option value="">-</option>
                        <?php foreach ($bancos as $b): ?>
                            <option value="<?= html_escape($b['codigo']) ?>"
                                <?= $banco_atual === (string) $b['codigo'] ? 'selected' : '' ?>>
                                <?= html_escape($b['codigo'] . ' - ' . $b['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo">
                    <label for="agencia">Agência</label>
                    <select name="agencia" id="agencia" <?= $bloqueio ?>>
                        <option value="">-</option>
                        <?php if ($agencia_atual !== '' && ! $agencia_listada): ?>
                            <option value="<?= html_escape($agencia_atual) ?>" data-banco="<?= html_escape($banco_atual) ?>" selected>
                                <?= html_escape($agencia_atual) ?>
                            </option>
                        <?php endif; ?>
                        <?php foreach ($agencias as $a): ?>
                            <option value="<?= html_escape($a['agencia']) ?>" data-banco="<?= html_escape($a['banco_codigo']) ?>"
                                <?= $banco_atual === (string) $a['banco_codigo'] && $agencia_atual === (string) $a['agencia'] ? 'selected' : '' ?>>
                                <?= html_escape($a['agencia'] . ( ! empty($a['nome']) ? ' - ' . $a['nome'] : '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo">
                    <label for="conta">Conta</label>
                    <select name="conta" id="conta" <?= $bloqueio ?>>
                        <option value="">-</option>
                        <?php if ($conta_atual !== '' && ! $conta_listada): ?>
                            <option value="<?= html_escape($conta_atual) ?>" data-banco="<?= html_escape($banco_atual) ?>" data-agencia="<?= html_escape($agencia_atual) ?>" selected>
                                <?= html_escape($conta_atual) ?>
                            </option>
                        <?php endif; ?>
                        <?php foreach ($contas as $c): ?>
                            <option value="<?= html_escape($c['conta']) ?>"
                                    data-banco="<?= html_escape($c['banco_codigo']) ?>"
                                    data-agencia="<?= html_escape($c['agencia']) ?>"
                                <?= $banco_atual === (string) $c['banco_codigo'] && $conta_atual === (string) $c['conta'] ? 'selected' : '' ?>>
                                <?= html_escape($c['conta'] . ( ! empty($c['titular']) ? ' - ' . $c['titular'] : '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mov-linha mov-linha-4 mov-linha-compacta">
                <div class="campo">
                    <label for="data">Data *</label>
                    <input type="date" name="data" id="data" value="<?= $edicao ? html_escape($registro['data']) : date('Y-m-d') ?>" required <?= $bloqueio ?>>
                </div>

                <div class="campo">
                    <label for="tipo">Tipo *</label>
                    <select name="tipo" id="tipo" required <?= $bloqueio ?>>
                        <option value="C" <?= $edicao && $registro['tipo'] === 'C' ? 'selected' : '' ?>>Crédito (entrada)</option>
                        <option value="D" <?= $edicao && $registro['tipo'] === 'D' ? 'selected' : '' ?>>Débito (saída)</option>
                    </select>
                </div>

                <div class="campo">
                    <label for="valor">Valor *</label>
                    <input type="text" name="valor" id="valor" inputmode="decimal" required
                           value="<?= $edicao ? number_format((float) $registro['valor'], 2, ',', '') : '' ?>" <?= $bloqueio ?>>
                </div>

                <div class="campo campo-leitura">
                    <label>Saldo da conta</label>
                    <div class="valor-campo" id="saldo_conta" title="<?= $edicao ? 'Movimento: saldo anterior ' . moeda_br($registro['saldo_anterior']) . ' | saldo atual ' . moeda_br($registro['saldo_atual']) : '' ?>">-</div>
                </div>
            </div>

            <div class="campo full">
                <label for="historico">Histórico</label>
                <textarea name="historico" id="historico" rows="3" <?= $bloqueio ?>><?= $edicao ? html_escape($registro['historico']) : '' ?></textarea>
            </div>

            <div class="form-acoes">
                <?php if ( ! $vinculado): ?>
                    <button type="submit" class="botao<?= $edicao ? ' sucesso' : '' ?>" id="btn-gravar-movimento"><?= $edicao ? 'Salvar Alterações' : 'Gravar Movimento' ?></button>
                <?php endif; ?>
                <a class="botao secundario" href="<?= site_url('financeiro/movimentos') ?>">Cancelar</a>
            </div>

        <?= form_close() ?>

        <?php if ($edicao && ! $vinculado): ?>
            <hr class="divisor">
            <h4 class="secao-titulo">Excluir movimento</h4>

            <?= form_open('financeiro/movimento_excluir/' . $registro['id']) ?>
                <div class="ajuda">A exclusão e definitiva e não recalcula os saldos seguintes.</div>
                <div class="form-acoes" style="justify-content:flex-start;margin-top:8px">
                    <button type="submit" class="botao perigo pequeno" data-confirmar-exclusao="Confirma Exclusão do Registro Movimento <?= (int) $registro['id'] ?>?">Excluir Movimento</button>
                </div>
            <?= form_close() ?>
        <?php endif; ?>
    </div>
</div>
<script>
(function () {
    var banco   = document.getElementById('banco_codigo');
    var agencia = document.getElementById('agencia');
    var conta   = document.getElementById('conta');
    var saldo   = document.getElementById('saldo_conta');
    var saldos  = <?= json_encode($saldos, JSON_UNESCAPED_UNICODE) ?>;

    if (!banco || !agencia || !conta) { return; }

    function formatar(v) {
        return Number(v).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function opcoes(el) {
        return Array.prototype.slice.call(el.options, 1);
    }

    function filtrar(el, casar, auto) {
        var visiveis = [];

        opcoes(el).forEach(function (op) {
            var ok = casar(op);
            op.hidden = !ok;
            op.disabled = !ok;
            if (ok) { visiveis.push(op); }
        });

        var atual = el.options[el.selectedIndex];

        if (atual && atual.disabled) { el.value = ''; }

        if (auto && visiveis.length === 1 && el.value === '') {
            el.value = visiveis[0].value;
        }
    }

    function atualizarAgencias(auto) {
        var b = banco.value;
        filtrar(agencia, function (op) { return !b || op.getAttribute('data-banco') === b; }, auto);
    }

    function atualizarContas(auto) {
        var b = banco.value;
        var a = agencia.value;
        filtrar(conta, function (op) {
            return (!b || op.getAttribute('data-banco') === b)
                && (!a || op.getAttribute('data-agencia') === a);
        }, auto);
    }

    function atualizarSaldo() {
        if (!saldo) { return; }
        var chave = banco.value + '|' + conta.value;
        saldo.textContent = (banco.value && conta.value && saldos.hasOwnProperty(chave))
            ? formatar(saldos[chave])
            : '-';
    }

    banco.addEventListener('change', function () {
        atualizarAgencias(true);
        atualizarContas(true);
        atualizarSaldo();
    });

    agencia.addEventListener('change', function () {
        atualizarContas(true);
        atualizarSaldo();
    });

    conta.addEventListener('change', atualizarSaldo);

    atualizarAgencias(false);
    atualizarContas(false);
    atualizarSaldo();
})();

(function () {
    var botao = document.getElementById('btn-gravar-movimento');
    if (!botao) { return; }

    botao.addEventListener('click', function (ev) {
        if (typeof window.confirmarSistema !== 'function') { return; }

        ev.preventDefault();

        var form = botao.form;
        if (form && !form.reportValidity()) { return; }

        window.confirmarSistema('Confirma Inclusão do movimento bancário?', function () {
            if (form) { form.requestSubmit(); }
        });
    });
})();
</script>
