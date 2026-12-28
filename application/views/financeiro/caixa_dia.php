<?php
$fechado = bd_bool($registro['fechado']);
$edicao  = ! empty($mov_edicao);
$pode_editar = in_array($usuario['perfil'], array(PERFIL_ADMIN, PERFIL_GESTOR), TRUE);
$bloqueado = ! empty($posterior_aberto);
$bloqueio  = $bloqueado ? 'disabled' : '';

$setores_nome = array();

foreach ($setores as $s)
{
    $setores_nome[(int) $s['id']] = $s['nome'];
}

$formas_nome = array();

foreach ($dominios['forma_recebimento'] as $d)
{
    $formas_nome[(int) $d['codigo']] = $d['nome'];
}

$valor = function ($campo, $default = '') use ($mov_edicao, $edicao) {
    if ( ! $edicao)
    {
        return $default;
    }

    return isset($mov_edicao[$campo]) ? $mov_edicao[$campo] : $default;
};

$data = $registro['data'];
?>
<style>
.cartoes { gap:8px; }
.cartoes .cartao { padding:8px 10px; }
.cartoes .cartao .rotulo { font-size:9.5px; }
.cartoes .cartao .valor { font-size:16px; }
.cartoes .cartao .detalhe { font-size:9.5px; margin-top:2px; }
#form-caixa .campo input,
#form-caixa .campo select { height:30px; padding:4px 8px; font-size:11.5px; }
#form-caixa .campo label { font-size:10px; letter-spacing:.2px; }
#form-caixa textarea#historico { height:46px; min-height:46px; max-height:46px; resize:none; overflow-y:auto; }
#form-caixa .historico-caixa { grid-column: span 6; }
#form-caixa .acoes-historico-caixa { grid-column: span 6; align-self:end; display:flex; flex-wrap:wrap; gap:10px; align-items:center; }
.tabela.caixa-dia-tabela { table-layout:fixed; }
.tabela.caixa-dia-tabela th:nth-child(1) { width:5%; }
.tabela.caixa-dia-tabela th:nth-child(2) { width:12%; }
.tabela.caixa-dia-tabela th:nth-child(3) { width:13%; }
.tabela.caixa-dia-tabela th:nth-child(4) { width:9%; }
.tabela.caixa-dia-tabela th:nth-child(5) { width:27%; }
.tabela.caixa-dia-tabela th:nth-child(6),
.tabela.caixa-dia-tabela th:nth-child(7) { width:11%; }
.tabela.caixa-dia-tabela th:nth-child(8) { width:12%; }
.tabela.caixa-dia-tabela td { overflow-wrap:anywhere; }
.tabela.caixa-dia-tabela td.col-historico { font-size:12px; }
.tabela.caixa-dia-tabela tfoot th {
    position:sticky; bottom:0; z-index:2; text-align:left;
    padding:11px 14px;
    background:#f4f7fb; border-top:1px solid var(--borda);
}
.tabela.caixa-dia-tabela tfoot th.num { text-align:right; }
.tabela.caixa-dia-tabela tfoot th.centro { text-align:center; }
</style>
<div class="cartoes">
    <div class="cartao">
        <div class="rotulo">Abertura</div>
        <div class="valor"><?= moeda_br($registro['saldo_anterior']) ?></div>
        <div class="detalhe">Saldo anterior ao dia</div>
    </div>

    <div class="cartao verde">
        <div class="rotulo">Entradas</div>
        <div class="valor"><?= moeda_br($total_entradas) ?></div>
        <div class="detalhe"><?= numero_br(count($movimentos)) ?> movimento(s)</div>
    </div>

    <div class="cartao vermelho">
        <div class="rotulo">Saídas</div>
        <div class="valor"><?= moeda_br($total_saidas) ?></div>
        <div class="detalhe">Pagamentos e retiradas</div>
    </div>

    <div class="cartao amarelo">
        <div class="rotulo"><?= $fechado ? 'Fechamento' : 'Saldo projetado' ?></div>
        <div class="valor"><?= moeda_br($registro['saldo_atual']) ?></div>
        <div class="detalhe"><?= $fechado ? 'Caixa fechado' : 'Caixa aberto' ?></div>
    </div>
</div>

<div class="painel" id="form-caixa">
    <div class="painel-cabecalho">
        <div style="display:flex; align-items:center; gap:28px; flex-wrap:wrap;">
            <h3 style="margin:0;"><?= $edicao ? 'Editar movimento ' . (int) $mov_edicao['numero'] : 'Novo movimento de caixa' ?></h3>
            <?php if ($bloqueado): ?>
                <span style="color:#a15c00; font-size:12px; font-weight:600;">
                    Existe caixa aberto em data posterior: este dia não pode ser alterado nem reaberto.
                </span>
            <?php endif; ?>
        </div>

        <?php if ($edicao): ?>
            <a class="botao secundario pequeno" href="<?= site_url('financeiro/caixa_dia/' . $data) ?>">Cancelar Edição</a>
        <?php endif; ?>
    </div>

    <div class="painel-corpo">
        <?= form_open('financeiro/caixa_movimento_salvar', array('id' => 'form-caixa-movimento')) ?>
            <input type="hidden" name="id" value="<?= $edicao ? (int) $mov_edicao['id'] : '' ?>">
            <input type="hidden" name="data" value="<?= html_escape($data) ?>">

            <div class="form-grid">
                <div class="campo terco">
                    <label for="setor">Setor</label>
                    <select name="setor" id="setor" <?= $bloqueio ?>>
                        <option value="">-</option>
                        <?php foreach ($setores as $s): ?>
                            <option value="<?= (int) $s['id'] ?>" <?= $edicao && (int) $valor('setor', 0) === (int) $s['id'] ? 'selected' : '' ?>>
                                <?= html_escape($s['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo terco">
                    <label for="forma_recebimento">Forma de recebimento</label>
                    <select name="forma_recebimento" id="forma_recebimento" <?= $bloqueio ?>>
                        <option value="">-</option>
                        <?php foreach ($dominios['forma_recebimento'] as $d): ?>
                            <option value="<?= (int) $d['codigo'] ?>" <?= $edicao && (int) $valor('forma_recebimento', 0) === (int) $d['codigo'] ? 'selected' : '' ?>>
                                <?= html_escape($d['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo terco">
                    <label for="documento_recebimento">Tipo de Documento</label>
                    <select name="documento_recebimento" id="documento_recebimento" <?= $bloqueio ?>>
                        <option value="">-</option>
                        <?php foreach ($dominios['documento'] as $d): ?>
                            <option value="<?= (int) $d['codigo'] ?>" <?= $edicao && (int) $valor('documento_recebimento', 0) === (int) $d['codigo'] ? 'selected' : '' ?>>
                                <?= html_escape($d['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo quarto">
                    <label for="documento">Documento</label>
                    <input type="text" name="documento" id="documento" maxlength="30"
                           value="<?= html_escape($valor('documento')) ?>" <?= $bloqueio ?>>
                </div>

                <div class="campo quarto">
                    <label for="chamado_numero">Chamado / OS</label>
                    <input type="text" name="chamado_numero" id="chamado_numero" maxlength="16"
                           value="<?= html_escape($valor('chamado_numero')) ?>" <?= $bloqueio ?>>
                </div>

                <div class="campo quarto">
                    <label for="valor_entrada">Valor da Entrada</label>
                    <input type="text" name="valor_entrada" id="valor_entrada" inputmode="decimal"
                           value="<?= $edicao && (float) $valor('valor_entrada', 0) > 0 ? number_format((float) $valor('valor_entrada', 0), 2, ',', '') : '' ?>" <?= $bloqueio ?>>
                </div>

                <div class="campo quarto">
                    <label for="valor_saida">Valor da Saída</label>
                    <input type="text" name="valor_saida" id="valor_saida" inputmode="decimal"
                           value="<?= $edicao && (float) $valor('valor_saida', 0) > 0 ? number_format((float) $valor('valor_saida', 0), 2, ',', '') : '' ?>" <?= $bloqueio ?>>
                </div>

                <div class="campo historico-caixa">
                    <label for="historico">Histórico</label>
                    <textarea name="historico" id="historico" rows="2" <?= $bloqueio ?>><?= html_escape($valor('historico')) ?></textarea>
                </div>

                <div class="acoes-historico-caixa">
                    <button type="submit" class="botao<?= $edicao ? ' sucesso' : '' ?>" <?= $bloqueio ?>><?= $edicao ? 'Salvar Movimento' : 'Lancar Movimento' ?></button>
                    <a class="botao secundario" href="<?= site_url('financeiro/caixa_dia/' . $data) ?>">Cancelar</a>

                    <?php if ($fechado && $pode_editar): ?>
                        <button type="submit" class="botao secundario" id="btn-reabrir-caixa" <?= $bloqueio ?>
                                formaction="<?= site_url('financeiro/caixa_reabrir/' . $data) ?>">Reabrir Caixa</button>
                    <?php elseif ( ! $fechado): ?>
                        <button type="submit" class="botao" id="btn-fechar-caixa"
                                formaction="<?= site_url('financeiro/caixa_fechar/' . $data) ?>">Fechar Caixa</button>
                    <?php endif; ?>

                    <a class="botao secundario" href="<?= site_url('financeiro/caixa') ?>">Voltar</a>
                </div>
            </div>
        <?= form_close() ?>
    </div>
</div>

<div class="painel">
    <div class="painel-cabecalho">
        <h3>
            Caixa de <?= data_br($data) ?>
            <?php if ($fechado): ?>
                <span class="badge ok">Fechado</span>
            <?php else: ?>
                <span class="badge alerta">Aberto</span>
            <?php endif; ?>
        </h3>
    </div>

    <div class="tabela-wrap" id="caixa-resultados">
        <table class="tabela caixa-dia-tabela">
            <thead>
                <tr>
                    <th class="num">No</th>
                    <th>Setor</th>
                    <th>Forma</th>
                    <th>Documento</th>
                    <th>Histórico</th>
                    <th class="num">Entrada</th>
                    <th class="num">Saída</th>
                    <th class="centro">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($movimentos)): ?>
                    <tr><td colspan="8" class="vazio">Nenhum movimento neste dia.</td></tr>
                <?php else: ?>
                    <?php foreach ($movimentos as $m): ?>
                        <?php
                        $forma_cod  = $m['forma_recebimento'] !== NULL ? (int) $m['forma_recebimento'] : 0;
                        $forma_nome = $forma_cod > 0
                            ? (isset($formas_nome[$forma_cod]) ? $formas_nome[$forma_cod] : (string) $forma_cod)
                            : '-';
                        ?>
                        <tr>
                            <td class="num"><?= (int) $m['numero'] ?></td>
                            <td><?= html_escape(isset($setores_nome[(int) $m['setor']]) ? $setores_nome[(int) $m['setor']] : '-') ?></td>
                            <td><?= html_escape($forma_nome) ?></td>
                            <td><?= html_escape($m['documento'] ? $m['documento'] : '-') ?></td>
                            <td class="col-historico"><?= html_escape($m['historico'] ? $m['historico'] : '-') ?></td>
                            <td class="num"><?= (float) $m['valor_entrada'] > 0 ? moeda_br($m['valor_entrada']) : '-' ?></td>
                            <td class="num"><?= (float) $m['valor_saida'] > 0 ? moeda_br($m['valor_saida']) : '-' ?></td>
                            <td class="centro">
                                <div class="acoes-tabela">
                                    <a class="botao sucesso pequeno" href="<?= site_url('financeiro/caixa_dia/' . $data . '?editar=' . $m['id']) ?>#form-caixa">Editar</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="4"></th>
                    <th>Totais</th>
                    <th class="num"><?= moeda_br($total_entradas) ?></th>
                    <th class="num"><?= moeda_br($total_saidas) ?></th>
                    <th class="centro"><?= moeda_br($registro['saldo_atual']) ?></th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
<script>
(function () {
    var dataCaixa = <?= json_encode(data_br($data)) ?>;

    function confirmar(id, mensagem) {
        var botao = document.getElementById(id);
        if (!botao) { return; }

        botao.addEventListener('click', function (ev) {
            if (typeof window.confirmarSistema !== 'function') { return; }

            ev.preventDefault();

            var form = botao.form;

            window.confirmarSistema(mensagem, function () {
                if (form) { form.requestSubmit(botao); }
            });
        });
    }

    confirmar('btn-fechar-caixa', 'Confirma Fechamento do Caixa do dia : ' + dataCaixa + '?');
    confirmar('btn-reabrir-caixa', 'Confirma Reabertura do Caixa do dia : ' + dataCaixa + '?');
})();

// Resultados: mostra 3 registros e rola para os demais.
(function () {
    var wrap = document.getElementById('caixa-resultados');
    if (!wrap) { return; }

    var tabela = wrap.querySelector('table');
    var thead  = tabela ? tabela.querySelector('thead') : null;
    var linhas = tabela ? tabela.querySelectorAll('tbody tr') : [];

    if (!thead || linhas.length <= 3) { return; }

    var altura = thead.offsetHeight;

    for (var i = 0; i < 3; i++) { altura += linhas[i].offsetHeight; }

    wrap.style.maxHeight = altura + 'px';
    wrap.style.overflowY = 'auto';
})();
</script>
