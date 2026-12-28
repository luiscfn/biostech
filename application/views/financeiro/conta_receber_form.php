<?php
$edicao = ! empty($registro['codigo']);
$hoje   = date('Y-m-d');
$parcelas = ! empty($parcelas) ? $parcelas : array();

$situacao  = $edicao ? (int) $registro['situacao'] : 1;
$baixada   = $situacao === 2;
$cancelada = $situacao === 3;
$bloqueada = $baixada || $cancelada;

$valor = function ($campo, $default = NULL) use ($registro, $edicao) {
    if ( ! $edicao) { return $default; }

    return isset($registro[$campo]) ? $registro[$campo] : $default;
};

// Campos sem valor (zero/vazio) ficam em branco na tela, sem exibir 0,00.
$valorOpcional = function ($campo, $casas = 2) use ($registro, $edicao) {
    if ( ! $edicao) { return ''; }

    $v = isset($registro[$campo]) ? (float) $registro[$campo] : 0.0;

    return $v > 0 ? number_format($v, $casas, ',', '.') : '';
};

$moedaOpcional = function ($v) {
    return (float) $v > 0 ? moeda_br($v) : '';
};

$formaNomes = array();

foreach ($dominios['forma_recebimento'] as $d) { $formaNomes[(int) $d['codigo']] = $d['nome']; }

$documentoNomes = array();

foreach ($dominios['documento'] as $d) { $documentoNomes[(int) $d['codigo']] = $d['nome']; }

if ( ! function_exists('cr_situacao_texto'))
{
    function cr_situacao_texto($situacao)
    {
        if ((int) $situacao === 2) { return 'Baixada'; }
        if ((int) $situacao === 3) { return 'Cancelado'; }

        return 'Aberto';
    }
}

$totalParcelas = 0.0;

foreach ($parcelas as $p) { $totalParcelas += (float) $p['valor']; }

$totalTitulo = $edicao ? max(1, (int) $registro['num_parcelas']) : 1;
$cidadeCliente = $edicao
    ? trim((string) $registro['cliente_cidade'] . ( ! empty($registro['cliente_uf']) ? '/' . $registro['cliente_uf'] : ''))
    : '';
?>
<style>
.cabecalho-titulo h3 { margin:0; }
#form-cr input[type=date],
#form-cr input[type=text],
#form-cr input[type=number] { height:34px; box-sizing:border-box; font-size:12px; }
#form-cr select { height:34px; box-sizing:border-box; font-size:11px; padding:0 6px; line-height:32px; }
#form-cr input[readonly] { background:#f3f6fa; color:#41546a; }
#form-cr .conta-parcelas-scroll { max-height: 136px; overflow-y: auto; }
#form-cr .conta-parcelas-scroll table.tabela-parcelas { line-height: 16px; }
#form-cr .conta-parcelas-scroll table.tabela-parcelas thead th { padding: 6px; height: 30px; box-sizing: border-box; }
#form-cr .conta-parcelas-scroll table.tabela-parcelas tbody td { padding: 4px 6px; height: 26px; box-sizing: border-box; }
#form-cr .conta-parcelas-scroll table.tabela-parcelas tfoot td { padding: 5px 6px; height: 28px; box-sizing: border-box; border-top: 1px solid #9aa9b8; }
#form-cr .conta-parcelas-scroll table.tabela-parcelas tfoot td.total-parcelas-rotulo { text-align:left; font-size:13px; }
#form-cr .conta-parcelas-scroll table.tabela-parcelas tfoot td.total-parcelas { font-size:13px; }
.check-caixa { padding-top:0; }
.check-caixa .check {
    display: flex;
    align-items: center;
    gap: 8px;
    height: 34px;
    white-space: nowrap;
}
.check-caixa input[type=checkbox] { width:16px; height:16px; margin:0; }

.posicao-select { height:28px; padding:2px 6px; font-size:11px; border:1px solid #b8c2d1; border-radius:3px; background:#eef1f6; }

.rotulo { font-weight:800; color:#12233c; text-transform:uppercase; font-size:10px; letter-spacing:.2px; }
label { font-weight:800; color:#12233c; text-transform:uppercase; font-size:11px; letter-spacing:.2px; }
#form-cr .campo label,
#form-cr .detalhe .rotulo,
#form-cr .check-caixa label { color:#12233c; font-weight:800; }
h3 { font-weight:800; color:#123; }

a[disabled], button[disabled] { opacity:.55; pointer-events:none; }

.form-grid { display:grid; grid-template-columns: repeat(6, 1fr); gap:10px 12px; align-items:start; }
.form-grid .campo.full { grid-column: 1 / -1; }
.form-grid .campo.metade { grid-column: span 3; min-width:0; }
.form-grid .campo.longo { grid-column: 1 / -1; }
.form-grid .campo.meio { grid-column: span 2; min-width:0; }
.form-grid .campo.um { grid-column: span 1; min-width:0; }
.form-grid .campo.quatro { grid-column: span 4; min-width:0; }
</style>
<div class="painel">
    <div class="painel-cabecalho">
        <div class="cabecalho-titulo">
            <h3>
                <?= $edicao
                    ? 'Conta a Receber ' . (int) $registro['codigo'] . '/' . (int) $registro['parcela']
                    : 'Nova Conta a Receber' ?>
            </h3>
        </div>

        <div class="acoes-ficha"></div>
    </div>

    <div class="painel-corpo">
        <?= form_open($edicao ? 'financeiro/conta_receber_editar/' . $registro['codigo'] : 'financeiro/conta_receber_novo', array('id' => 'form-cr')) ?>

        <style>
        .detalhes-cr-topo { display:flex; flex-wrap:nowrap; gap:14px 40px; align-items:flex-end; margin-bottom:22px; }
        .detalhes-cr-topo .detalhe { min-width:0; flex:0 0 auto; margin-top:0; }
        .detalhes-cr-topo .detalhe .valor {
            display:flex; align-items:center;
            height:38px; box-sizing:border-box;
            border:1px solid var(--borda); border-radius:8px; background:#fff;
            padding:2px 10px; font-size:13px; color:var(--texto);
        }
        .detalhes-cr-topo .detalhe .valor input[type=date],
        .detalhes-cr-topo .detalhe .valor input[type=number],
        .detalhes-cr-topo .detalhe .valor input[type=text] {
            border:0; outline:none; background:transparent; font-size:12px; padding:0; width:130px;
        }
        .detalhes-cr-topo .detalhe .valor input[type=number] { width:100%; }
        .detalhes-cr-topo .detalhe .valor select.posicao-select {
            border:0; outline:none; background:transparent; height:30px; font-size:12px; padding:0;
        }
        .detalhes-cr-topo .detalhe-numero { width:90px; }
        .detalhes-cr-topo .detalhe-parcela { width:100px; }
        .detalhes-cr-topo .detalhe-dias { width:70px; }
        .detalhes-cr-topo .detalhe-doc { width:120px; }
        .detalhes-cr-topo .detalhe-posicao { width:150px; }
        .linha-valores-cr { display:flex; gap:10px; align-items:flex-start; }
        .linha-valores-cr .campo { flex:1 1 0; min-width:0; grid-column:auto; }
        .linha-valores-cr .campo-destaque input {
            font-weight:700; border:2px solid #2c6fbb; background:#f4f9ff; color:#123;
        }
        .form-grid .campo-data-caixa input[type=date] { max-width:150px; }
        .form-grid .check-caixa { align-self:end; }
        .form-grid .espaco-cr { grid-column: 1 / -1; height: 2px; margin: 0; padding: 0; }
        </style>
        <div class="detalhes detalhes-cr-topo">
            <div class="detalhe detalhe-numero">
                <div class="rotulo">Número</div>
                <div class="valor"><?= $edicao ? (int) $registro['codigo'] : '' ?></div>
            </div>
            <div class="detalhe detalhe-parcela">
                <div class="rotulo">Parcela</div>
                <div class="valor"><?= $edicao ? (int) $registro['parcela'] . ' de ' . $totalTitulo : '1 de 1' ?></div>
            </div>
            <div class="detalhe">
                <div class="rotulo">Emissão</div>
                <div class="valor">
                    <input type="date" name="data_emissao" id="data_emissao" value="<?= html_escape($valor('data_emissao', $hoje)) ?>">
                </div>
            </div>
            <div class="detalhe detalhe-dias">
                <div class="rotulo">Dias</div>
                <div class="valor">
                    <input type="number" name="dias" id="dias" min="0" step="1"
                           value="<?= $edicao && $registro['dias'] !== NULL ? (int) $registro['dias'] : '' ?>">
                </div>
            </div>
            <div class="detalhe">
                <div class="rotulo">Vencimento *</div>
                <div class="valor">
                    <input type="date" name="data_vencimento" id="data_vencimento"
                           value="<?= html_escape($valor('data_vencimento', $hoje)) ?>" required>
                </div>
            </div>
            <div class="detalhe detalhe-doc">
                <div class="rotulo">OS / Chamado</div>
                <div class="valor">
                    <input type="text" name="chamado_numero" id="chamado_numero" maxlength="16"
                           value="<?= html_escape($valor('chamado_numero', '')) ?>">
                </div>
            </div>
            <div class="detalhe detalhe-doc">
                <div class="rotulo">Nº do documento</div>
                <div class="valor">
                    <input type="text" name="numero_documento" id="numero_documento" maxlength="20"
                           value="<?= html_escape($valor('numero_documento', '')) ?>">
                </div>
            </div>
            <div class="detalhe detalhe-posicao">
                <div class="rotulo">Posição</div>
                <div class="valor">
                    <select class="posicao-select" disabled>
                        <option value="1"<?= ! $edicao || $situacao === 1 ? ' selected' : '' ?>>ABERTO</option>
                        <option value="2"<?= $edicao && $situacao === 2 ? ' selected' : '' ?>>BAIXADA</option>
                        <option value="3"<?= $edicao && $situacao === 3 ? ' selected' : '' ?>>CANCELADO</option>
                    </select>
                </div>
            </div>
        </div>

            <div class="form-grid">
                <div class="campo meio">
                    <label for="cliente_busca">Cliente</label>
                    <div class="autocomplete" data-url="<?= site_url('financeiro/buscar_clientes') ?>"
                         data-cidade="#cliente_cidade" data-contato="#cliente_contato">
                        <input type="text" id="cliente_busca" class="autocomplete-busca"
                               value="<?= $edicao && ! empty($registro['cliente_nome']) ? html_escape($registro['cliente_nome']) : '' ?>"
                               placeholder="Digite o nome, fantasia ou CPF/CNPJ..." autocomplete="off">
                        <input type="hidden" name="cliente_id" id="cliente_id"
                               value="<?= $edicao && ! empty($registro['cliente_id']) ? (int) $registro['cliente_id'] : '' ?>">
                        <div class="autocomplete-lista"></div>
                    </div>
                </div>

                <div class="campo um">
                    <label for="cliente_cidade">Cidade</label>
                    <input type="text" id="cliente_cidade" readonly tabindex="-1" value="<?= html_escape($cidadeCliente) ?>">
                </div>

                <div class="campo um">
                    <label for="cliente_contato">Contato</label>
                    <input type="text" id="cliente_contato" readonly tabindex="-1"
                           value="<?= $edicao && isset($registro['cliente_contato']) ? html_escape($registro['cliente_contato']) : '' ?>">
                </div>

                <div class="campo meio">
                    <label for="cliente_nota_busca">Cliente da Nota Fiscal</label>
                    <div class="autocomplete" data-url="<?= site_url('financeiro/buscar_clientes') ?>">
                        <input type="text" id="cliente_nota_busca" class="autocomplete-busca"
                               value="<?= $edicao && ! empty($registro['cliente_nota_nome']) ? html_escape($registro['cliente_nota_nome']) : '' ?>"
                               placeholder="Digite o nome, fantasia ou CPF/CNPJ..." autocomplete="off">
                        <input type="hidden" name="cliente_nota_id" id="cliente_nota_id"
                               value="<?= $edicao && ! empty($registro['cliente_nota_id']) ? (int) $registro['cliente_nota_id'] : '' ?>">
                        <div class="autocomplete-lista"></div>
                    </div>
                </div>

                <!-- Espaço extra entre a linha de cima e a linha da Nota fiscal -->
                <div class="espaco-cr" aria-hidden="true"></div>

                <!-- Linha 1: Nota fiscal -->
                <div class="campo um">
                    <label for="numero_nota_fiscal">Nota fiscal</label>
                    <input type="text" name="numero_nota_fiscal" id="numero_nota_fiscal" maxlength="30"
                           value="<?= html_escape($valor('numero_nota_fiscal', '')) ?>">
                </div>

                <!-- Linha 2: Forma de recebimento, Tipo de documento -->
                <div class="campo um">
                    <label for="forma_recebimento_codigo">Forma de recebimento</label>
                    <select name="forma_recebimento_codigo" id="forma_recebimento_codigo">
                        <option value="">-</option>
                        <?php foreach ($dominios['forma_recebimento'] as $d): ?>
                            <option value="<?= (int) $d['codigo'] ?>"
                                <?= $edicao && (int) $registro['forma_recebimento_codigo'] === (int) $d['codigo'] ? 'selected' : '' ?>>
                                <?= html_escape($d['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="campo um">
                    <label for="documento_codigo">Tipo de documento</label>
                    <select name="documento_codigo" id="documento_codigo">
                        <option value="">-</option>
                        <?php foreach ($dominios['documento'] as $d): ?>
                            <option value="<?= (int) $d['codigo'] ?>"
                                <?= $edicao && (int) $registro['documento_codigo'] === (int) $d['codigo'] ? 'selected' : '' ?>>
                                <?= html_escape($d['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="campo um">
                    <label for="segmento_codigo">Segmento</label>
                    <select name="segmento_codigo" id="segmento_codigo">
                        <option value="">-</option>
                        <?php foreach ($dominios['segmento'] as $d): ?>
                            <option value="<?= (int) $d['codigo'] ?>"
                                <?= $edicao && isset($registro['segmento_codigo']) && (int) $registro['segmento_codigo'] === (int) $d['codigo'] ? 'selected' : '' ?>>
                                <?= html_escape($d['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="campo um campo-data-caixa">
                    <label for="data_caixa">Data do caixa</label>
                    <input type="date" name="data_caixa" id="data_caixa" value="<?= html_escape($valor('data_caixa', '')) ?>">
                </div>
                <div class="campo um check-caixa">
                    <label class="check">
                        <input type="checkbox" name="ret_caixa" value="1"
                            <?= $edicao && bd_bool($registro['ret_caixa']) ? 'checked' : '' ?>>
                        Entrar no caixa?
                    </label>
                </div>

                <!-- Linha 3: Banco, Agência, Conta -->
                <div class="campo meio">
                    <label for="banco">Banco</label>
                    <select name="banco" id="banco">
                        <option value=""></option>
                        <?php foreach ($bancos as $b): ?>
                            <option value="<?= html_escape($b['codigo']) ?>"
                                <?= $edicao && (string) $registro['banco'] === (string) $b['codigo'] ? 'selected' : '' ?>>
                                <?= html_escape($b['codigo'] . ' - ' . $b['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="campo meio">
                    <label for="agencia">Agência</label>
                    <select name="agencia" id="agencia">
                        <option value=""></option>
                        <?php foreach ($agencias as $a): ?>
                            <option value="<?= html_escape($a['agencia']) ?>"
                                    data-banco="<?= html_escape($a['banco_codigo']) ?>"
                                    <?= $edicao && (string) $registro['agencia'] === (string) $a['agencia'] ? 'selected' : '' ?>>
                                <?= html_escape($a['agencia'] . ($a['nome'] ? ' - ' . $a['nome'] : '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="campo meio">
                    <label for="conta">Conta</label>
                    <select name="conta" id="conta">
                        <option value=""></option>
                        <?php foreach ($contas as $c): ?>
                            <option value="<?= html_escape($c['conta']) ?>"
                                    data-banco="<?= html_escape($c['banco_codigo']) ?>"
                                    data-agencia="<?= html_escape($c['agencia']) ?>"
                                    <?= $edicao && (string) $registro['conta'] === (string) $c['conta'] ? 'selected' : '' ?>>
                                <?= html_escape($c['conta'] . ($c['titular'] ? ' - ' . $c['titular'] : '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Espaço extra entre a linha de cima e a linha do Valor total -->
                <div class="espaco-cr" aria-hidden="true"></div>

                <!-- Linha 4: Valor total, Desconto Especial (% e R$), Despesas, ISS (% e R$), Valor líquido -->
                <div class="campo full linha-valores-cr">
                    <div class="campo campo-destaque">
                        <label for="valor">Valor total *</label>
                        <input type="text" name="valor" id="valor" inputmode="decimal"
                               value="<?= $edicao ? number_format((float) $registro['valor'], 2, ',', '.') : '' ?>" required
                               data-calculo="cr">
                    </div>
                    <div class="campo">
                        <label for="desconto_especial_perc">Desconto Especial (%)</label>
                        <input type="text" name="desconto_especial_perc" id="desconto_especial_perc" inputmode="decimal"
                               data-percentual="1"
                               value="<?= $valorOpcional('desconto_especial_perc') ?>"
                               data-calculo="cr">
                    </div>
                    <div class="campo">
                        <label for="desconto_especial">Desconto Especial (R$)</label>
                        <input type="text" name="desconto_especial" id="desconto_especial" inputmode="decimal"
                               value="<?= $valorOpcional('desconto_especial') ?>"
                               data-calculo="cr">
                    </div>
                    <div class="campo">
                        <label for="vdesp">Despesas</label>
                        <input type="text" name="vdesp" id="vdesp" inputmode="decimal"
                               value="<?= $valorOpcional('vdesp') ?>">
                    </div>
                    <div class="campo">
                        <label for="aliq_issqn">ISS (%)</label>
                        <input type="text" name="aliq_issqn" id="aliq_issqn" inputmode="decimal" data-casas="2"
                               value="<?= $valorOpcional('aliq_issqn') ?>"
                               data-calculo="cr">
                    </div>
                    <div class="campo">
                        <label for="viss">ISS (R$)</label>
                        <input type="text" name="viss" id="viss" inputmode="decimal"
                               value="<?= $valorOpcional('viss') ?>"
                               data-calculo="cr">
                    </div>
                    <div class="campo">
                        <label for="vliq">Valor líquido</label>
                        <input type="text" name="vliq" id="vliq" inputmode="decimal" readonly
                               value="<?= $valorOpcional('vliq') ?>">
                    </div>
                </div>

                <?php if ( ! $edicao): ?>
                    <div class="campo um">
                        <label for="parcelas">Parcelas</label>
                        <input type="number" name="parcelas" id="parcelas" min="1" max="12" step="1" value="1">
                    </div>
                    <div class="campo um">
                        <label for="intervalo_dias">Intervalo (dias)</label>
                        <input type="number" name="intervalo_dias" id="intervalo_dias" min="1" step="1" value="30">
                    </div>
                <?php endif; ?>

                <!-- Linha 6: Discriminação sobre a tabela de parcelas do título -->
                <div class="campo full">
                    <div style="margin-top:12px; border-top:1px solid #c9d5e4; padding-top:12px;">
                        <div class="campo" style="width:100%; min-width:0;">
                            <label for="historico">Discriminação da receita</label>
                            <textarea name="historico" id="historico" rows="1" style="width:100%; box-sizing:border-box; font-size:12px; border:1px solid #7f90a8; border-radius:3px; padding:6px 8px; resize:vertical; height:36px; min-height:36px;"><?= html_escape($valor('historico', '')) ?></textarea>
                        </div>

                        <?php if ($edicao): ?>
                            <div style="margin-top:12px; width:100%; min-width:0; display:flex; flex-direction:column;">
                                <div style="font-weight:700; color:#2c3e50; text-transform:uppercase; font-size:11px; margin-bottom:6px;">Parcelas da conta</div>
                                <div class="tabela-wrap tabela-wrap-parcelas conta-parcelas-scroll" style="width:100%; overflow:auto; border:1px solid #c9d5e4; border-radius:6px;">
                                    <table class="tabela tabela-itens tabela-parcelas" style="font-size:11px; width:100%; border-collapse:collapse;">
                                        <thead>
                                            <tr>
                                                <th class="num" style="width:52px">Parcela</th>
                                                <th>Forma Receb.</th>
                                                <th>Tipo Doc.</th>
                                                <th style="width:92px">Chamado/OS</th>
                                                <th class="num" style="width:90px">Valor</th>
                                                <th class="num" style="width:82px">Desconto</th>
                                                <th class="num" style="width:82px">Despesas</th>
                                                <th class="num" style="width:76px">ISS</th>
                                                <th class="num" style="width:88px">Líquido</th>
                                                <th style="width:92px">Vencimento</th>
                                                <th class="centro" style="width:72px">Posição</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($parcelas as $p): ?>
                                                <tr class="linha-item">
                                                    <td class="num"><?= (int) $p['parcela'] ?></td>
                                                    <td><?= html_escape(isset($formaNomes[(int) $p['forma_recebimento_codigo']]) ? $formaNomes[(int) $p['forma_recebimento_codigo']] : '-') ?></td>
                                                    <td><?= html_escape(isset($documentoNomes[(int) $p['documento_codigo']]) ? $documentoNomes[(int) $p['documento_codigo']] : '-') ?></td>
                                                    <td><?= html_escape(isset($p['chamado_numero']) && $p['chamado_numero'] !== '' ? $p['chamado_numero'] : '-') ?></td>
                                                    <td class="num valor-parcela"><?= moeda_br($p['valor']) ?></td>
                                                    <td class="num"><?= $moedaOpcional($p['desconto_especial']) ?></td>
                                                    <td class="num"><?= $moedaOpcional($p['vdesp']) ?></td>
                                                    <td class="num"><?= $moedaOpcional($p['viss']) ?></td>
                                                    <td class="num"><?= moeda_br($p['vliq']) ?></td>
                                                    <td><?= data_br($p['data_vencimento']) ?></td>
                                                    <td class="centro"><?= cr_situacao_texto($p['situacao']) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr>
                                                <td colspan="4" class="total-parcelas-rotulo"><strong>Total das Parcelas</strong></td>
                                                <td class="num total-parcelas"><strong><?= moeda_br($totalParcelas) ?></strong></td>
                                                <td colspan="4"></td>
                                                <td colspan="2"></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="form-acoes">
                <button type="submit" class="botao sucesso"<?= $bloqueada ? ' disabled' : '' ?>>Salvar</button>

                <?php if ($edicao): ?>
                    <a class="botao secundario" href="<?= site_url('financeiro/conta_receber_comprovante/' . $registro['codigo']) ?>" target="_blank">Comprovante</a>
                    <a class="botao secundario" href="<?= ! empty($anterior_id) ? site_url('financeiro/conta_receber_editar/' . $anterior_id) : '#' ?>" id="btn-anterior-cr" <?= empty($anterior_id) ? 'disabled style="opacity:.5;pointer-events:none"' : '' ?>>Anterior</a>
                    <a class="botao secundario" href="<?= ! empty($proxima_id) ? site_url('financeiro/conta_receber_editar/' . $proxima_id) : '#' ?>" id="btn-proxima-cr" <?= empty($proxima_id) ? 'disabled style="opacity:.5;pointer-events:none"' : '' ?>>Próxima</a>
                <?php endif; ?>

                <a class="botao secundario" href="<?= site_url('financeiro/contas_receber') ?>">Retornar a Pesquisa</a>

                <?php if ($edicao && $situacao === 1): ?>
                    <button type="button" class="botao" id="btn-baixar-cr">Baixar Conta</button>
                    <button type="button" class="botao perigo" id="btn-cancelar-titulo-cr">Cancelar Título</button>
                <?php elseif ($edicao && $situacao === 2): ?>
                    <button type="button" class="botao perigo" id="btn-cancelar-baixa-cr">Cancelar Baixa</button>
                <?php endif; ?>

                <?php if ($edicao): ?>
                    <button type="button" class="botao perigo" id="btn-excluir-cr"<?= $baixada ? ' disabled' : '' ?>>Excluir</button>
                    <button type="button" class="botao secundario pequeno" id="btn-ver-alteracoes">Ver Alterações</button>
                <?php endif; ?>
            </div>

        <?= form_close() ?>

        <?php if ($bloqueada): ?>
            <script>
            (function () {
                var form = document.getElementById('form-cr');
                if (!form) { return; }

                form.querySelectorAll('input, select, textarea').forEach(function (el) {
                    el.disabled = true;
                });
            })();
            </script>
        <?php endif; ?>

        <?php if ($edicao): ?>
            <hr class="divisor">
        <?php endif; ?>
    </div>
</div>

<div class="modal-confirmacao modal-fechamento" id="modal-confirmar-salvar-cr" role="dialog" aria-modal="true" aria-label="Confirmar salvar conta a receber">
    <div class="modal-confirmacao-caixa modal-fechamento-caixa" style="max-width:420px;">
        <h4 style="margin:0 0 10px;"><?= $edicao ? 'Confirma Alteração da Conta a Receber?' : 'Confirma Inclusão da Conta a Receber?' ?></h4>
        <div class="modal-confirmacao-acoes" style="justify-content:flex-end; gap:10px;">
            <button type="button" class="botao" id="btn-salvar-cr-sim">Sim</button>
            <button type="button" class="botao secundario" id="btn-salvar-cr-nao">Não</button>
        </div>
    </div>
</div>

<script>
(function () {
    var form = document.getElementById('form-cr');
    var modal = document.getElementById('modal-confirmar-salvar-cr');
    var btnSim = document.getElementById('btn-salvar-cr-sim');
    var btnNao = document.getElementById('btn-salvar-cr-nao');

    if (!form || !modal || !btnSim || !btnNao) { return; }

    form.addEventListener('submit', function (ev) {
        if (form.getAttribute('data-confirmado') === '1') { return; }

        ev.preventDefault();

        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        modal.classList.add('visivel');
    });

    btnSim.addEventListener('click', function (ev) {
        ev.preventDefault();
        modal.classList.remove('visivel');
        form.setAttribute('data-confirmado', '1');
        form.submit();
    });

    btnNao.addEventListener('click', function (ev) {
        ev.preventDefault();
        modal.classList.remove('visivel');
    });

    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape' && modal.classList.contains('visivel')) { modal.classList.remove('visivel'); }
    });
})();
</script>

<?php if ($edicao && in_array($situacao, array(1, 2), TRUE)): ?>
    <div class="modal-confirmacao modal-fechamento" id="modal-baixar-cr" role="dialog" aria-modal="true" aria-label="Baixar conta a receber">
        <div class="modal-confirmacao-caixa modal-fechamento-caixa" style="overflow:hidden">
            <div id="modal-baixar-cr-conteudo"></div>
        </div>
    </div>

    <script>
    (function () {
        var abrir = document.getElementById('btn-baixar-cr') || document.getElementById('btn-cancelar-baixa-cr');
        var modal = document.getElementById('modal-baixar-cr');
        var corpo = document.getElementById('modal-baixar-cr-conteudo');

        if (!abrir || !modal || !corpo) { return; }

        function fechar() { modal.classList.remove('visivel'); }

        function ligarBotoes() {
            var botoes = corpo.querySelectorAll('[data-fechar-modal]');

            for (var i = 0; i < botoes.length; i++) {
                botoes[i].addEventListener('click', fechar);
            }
        }

        function executarScripts(container) {
            var scripts = container.querySelectorAll('script');

            for (var i = 0; i < scripts.length; i++) {
                var antigo = scripts[i];
                var novo = document.createElement('script');

                if (antigo.src) {
                    novo.src = antigo.src;
                } else {
                    novo.textContent = antigo.textContent;
                }

                antigo.parentNode.replaceChild(novo, antigo);
            }
        }

        abrir.addEventListener('click', function () {
            corpo.innerHTML = '<p style="padding:20px">Carregando...</p>';
            modal.classList.add('visivel');

            fetch('<?= site_url('financeiro/conta_receber_baixar_modal/' . $registro['codigo']) ?>', {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function (resposta) {
                if (!resposta.ok) { throw new Error('erro'); }
                return resposta.text();
            })
            .then(function (html) {
                corpo.innerHTML = html;
                ligarBotoes();
                executarScripts(corpo);

                if (typeof window.moedaLigar === 'function') {
                    window.moedaLigar(corpo);
                }

                if (typeof window.financeiroLigar === 'function') {
                    window.financeiroLigar();
                }
            })
            .catch(function () {
                corpo.innerHTML = '<p style="padding:20px">Não foi possível carregar o recebimento da conta a receber.</p>';
                ligarBotoes();
            });
        });

        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && modal.classList.contains('visivel')) { fechar(); }
        });
    })();
    </script>
<?php endif; ?>

<?php if ($edicao): ?>
    <div class="modal-confirmacao modal-fechamento" id="modal-historico-cr" role="dialog" aria-modal="true"
         aria-label="Histórico de alterações">
        <div class="modal-confirmacao-caixa modal-fechamento-caixa">
            <div class="painel">
                <div class="painel-cabecalho">
                    <h3>Histórico de alterações (<?= count($log) ?>)</h3>

                    <div class="acoes-ficha">
                        <button type="button" class="botao secundario pequeno" data-fechar-modal>Fechar</button>
                    </div>
                </div>

                <div class="painel-corpo">
                    <?php if (empty($log)): ?>
                        <p>Nenhuma alteração registrada.</p>
                    <?php else: ?>
                        <div class="tabela-wrap">
                            <table class="tabela">
                                <thead>
                                    <tr>
                                        <th style="width:140px">Data</th>
                                        <th style="width:110px">Usuário</th>
                                        <th style="width:60px">Tipo</th>
                                        <th>Alterações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($log as $l): ?>
                                        <tr>
                                            <td><?= data_hora_br($l['data']) ?></td>
                                            <td><?= html_escape($l['usuario'] ? $l['usuario'] : '') ?></td>
                                            <td><?= html_escape($l['tipo_mov'] ? $l['tipo_mov'] : '') ?></td>
                                            <td>
                                                <?php
                                                $dados = $l['dados'];

                                                if (is_string($dados)) { $dados = json_decode($dados, TRUE); }

                                                if (empty($dados) || ! is_array($dados))
                                                {
                                                    echo '';
                                                }
                                                else
                                                {
                                                    echo '<ul class="lista-eventos">';

                                                    foreach ($dados as $campo => $par)
                                                    {
                                                        if (is_array($par) && array_key_exists(0, $par))
                                                        {
                                                            $antes  = $par[0];
                                                            $depois = array_key_exists(1, $par) ? $par[1] : '';
                                                        }
                                                        else
                                                        {
                                                            $antes  = '';
                                                            $depois = $par;
                                                        }

                                                        if (is_bool($antes))  { $antes = $antes ? 'Sim' : 'Não'; }
                                                        if (is_bool($depois)) { $depois = $depois ? 'Sim' : 'Não'; }

                                                        if (is_array($antes) || is_array($depois))
                                                        {
                                                            $antes  = json_encode($antes, JSON_UNESCAPED_UNICODE);
                                                            $depois = json_encode($depois, JSON_UNESCAPED_UNICODE);
                                                        }

                                                        echo '<li><span class="quem">' . html_escape($campo) . ':</span> '
                                                            . html_escape((string) $antes) . ' -> '
                                                            . html_escape((string) $depois) . '</li>';
                                                    }

                                                    echo '</ul>';
                                                }
                                                ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function () {
        var abrir = document.getElementById('btn-ver-alteracoes');
        var modal = document.getElementById('modal-historico-cr');

        if (!abrir || !modal) { return; }

        function fechar() { modal.classList.remove('visivel'); }

        abrir.addEventListener('click', function () { modal.classList.add('visivel'); });

        modal.querySelectorAll('[data-fechar-modal]').forEach(function (botao) {
            botao.addEventListener('click', fechar);
        });

        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && modal.classList.contains('visivel')) { fechar(); }
        });
    })();
    </script>
<?php endif; ?>

<script>
(function () {
    var banco = document.getElementById('banco');
    var agencia = document.getElementById('agencia');
    var conta = document.getElementById('conta');
    var caixa = document.querySelector('input[name="ret_caixa"]');

    if (!banco || !agencia || !conta) { return; }

    function selecionarAtual(sel, valor) {
        for (var i = 0; i < sel.options.length; i++) {
            sel.options[i].hidden = false;
        }

        if (valor) { sel.value = valor; }
    }

    function filtrarAgencias() {
        var codigo = banco.value;
        var atual = agencia.value;
        var disponiveis = [];

        agencia.value = '';

        for (var i = 0; i < agencia.options.length; i++) {
            var op = agencia.options[i];

            op.hidden = codigo !== '' && op.getAttribute('data-banco') !== codigo;

            if (!op.hidden) {
                disponiveis.push(op.value);

                if (op.value === atual) { agencia.value = atual; }
            }
        }

        if (!agencia.value && disponiveis.length === 1) {
            agencia.value = disponiveis[0];
        }

        filtrarContas();
    }

    function filtrarContas() {
        var codigo = banco.value;
        var ag = agencia.value;
        var atual = conta.value;
        var disponiveis = [];

        conta.value = '';

        for (var i = 0; i < conta.options.length; i++) {
            var op = conta.options[i];

            op.hidden = (codigo !== '' && op.getAttribute('data-banco') !== codigo)
                     || (ag !== '' && op.getAttribute('data-agencia') !== ag);

            if (!op.hidden) {
                disponiveis.push(op.value);

                if (op.value === atual) { conta.value = atual; }
            }
        }

        if (!conta.value && disponiveis.length === 1) {
            conta.value = disponiveis[0];
        }
    }

    // Dados bancarios e "Entrar no caixa" sao mutuamente exclusivos: um
    // informado desabilita (e limpa) o outro.
    function limparDadosBancarios() {
        banco.value = '';
        agencia.value = '';
        conta.value = '';
        selecionarAtual(agencia, '');
        selecionarAtual(conta, '');
    }

    function atualizarModoRecebimento(origem) {
        if (!caixa) { return; }

        if (origem === 'caixa' && caixa.checked) {
            limparDadosBancarios();
        }

        var bancoInformado = banco.value !== '' || agencia.value !== '' || conta.value !== '';

        if (bancoInformado) { caixa.checked = false; }

        caixa.disabled = bancoInformado;

        var caixaMarcado = caixa.checked;

        banco.disabled = caixaMarcado;
        agencia.disabled = caixaMarcado;
        conta.disabled = caixaMarcado;
    }

    banco.addEventListener('change', function () {
        if (banco.value === '') {
            limparDadosBancarios();
        } else {
            filtrarAgencias();
        }

        atualizarModoRecebimento('banco');
    });
    agencia.addEventListener('change', function () { filtrarContas(); atualizarModoRecebimento('banco'); });
    conta.addEventListener('change', function () { atualizarModoRecebimento('banco'); });

    if (caixa) {
        caixa.addEventListener('change', function () { atualizarModoRecebimento('caixa'); });
    }

    selecionarAtual(agencia, '<?= htmlspecialchars((string) $valor('agencia', ''), ENT_QUOTES, 'UTF-8') ?>');
    selecionarAtual(conta, '<?= htmlspecialchars((string) $valor('conta', ''), ENT_QUOTES, 'UTF-8') ?>');
    filtrarAgencias();
    atualizarModoRecebimento();
})();
</script>

<script src="<?= base_url('assets/js/financeiro.js') ?>"></script>
<script src="<?= base_url('assets/js/autocomplete.js') ?>"></script>

<?php if ($edicao && $situacao === 1): ?>
<div class="modal-confirmacao modal-fechamento" id="modal-cancelar-titulo-cr" role="dialog" aria-modal="true" aria-label="Cancelar título">
    <div class="modal-confirmacao-caixa modal-fechamento-caixa" style="max-width:520px;">
        <h4 style="margin:0 0 10px;">Confirma Cancelamento da Conta a Receber</h4>
        <div style="margin-bottom:18px;">
            <label style="display:block; font-weight:700; font-size:11px; margin-bottom:6px;">Motivo do cancelamento</label>
            <input type="text" name="motivo_cancelar_cr" id="motivo_cancelar_cr" maxlength="200"
                   placeholder="Informe o motivo do cancelamento"
                   style="width:100%; box-sizing:border-box; height:32px; font-size:12px; border:1px solid #7f90a8; border-radius:3px; padding:4px 6px;">
        </div>
        <div class="modal-confirmacao-acoes" style="justify-content:flex-end; gap:10px;">
            <button type="button" class="botao secundario" id="btn-cancelar-titulo-nao">Não</button>
            <button type="button" class="botao perigo" id="btn-cancelar-titulo-sim">Sim</button>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($edicao): ?>
<div class="modal-confirmacao modal-fechamento" id="modal-excluir-cr" role="dialog" aria-modal="true" aria-label="Excluir título">
    <div class="modal-confirmacao-caixa modal-fechamento-caixa" style="max-width:520px;">
        <h4 style="margin:0 0 10px;">Confirma Exclusão</h4>
        <p style="margin-bottom:18px;">Confirma a exclusão do título <strong><?= (int) $registro['codigo'] ?>/<?= (int) $registro['parcela'] ?></strong>?</p>
        <div class="modal-confirmacao-acoes" style="justify-content:flex-end; gap:10px;">
            <button type="button" class="botao secundario" id="btn-excluir-cr-nao">Não</button>
            <button type="button" class="botao perigo" id="btn-excluir-cr-sim">Sim</button>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($edicao): ?>
<script>
(function () {
    // Modal Cancelar Título
    var btnCancelarTitulo = document.getElementById('btn-cancelar-titulo-cr');
    var modalCancelarTitulo = document.getElementById('modal-cancelar-titulo-cr');
    var btnSimCancelar = document.getElementById('btn-cancelar-titulo-sim');
    var btnNaoCancelar = document.getElementById('btn-cancelar-titulo-nao');

    if (btnCancelarTitulo && modalCancelarTitulo && btnSimCancelar && btnNaoCancelar) {
        function fecharCancelar() { modalCancelarTitulo.classList.remove('visivel'); }

        btnCancelarTitulo.addEventListener('click', function () {
            modalCancelarTitulo.classList.add('visivel');
            document.getElementById('motivo_cancelar_cr').focus();
        });

        btnNaoCancelar.addEventListener('click', fecharCancelar);

        btnSimCancelar.addEventListener('click', function () {
            var motivo = document.getElementById('motivo_cancelar_cr').value.trim();
            if (motivo === '') {
                document.getElementById('motivo_cancelar_cr').focus();
                return;
            }

            var fd = new FormData();
            fd.append('motivo', motivo);

            var csrf = document.querySelector('input[name="biostech_csrf"]');
            if (csrf) { fd.append(csrf.name, csrf.value); }

            fetch('<?= site_url('financeiro/conta_receber_cancelar/' . $registro['codigo']) ?>', {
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
                modalCancelarTitulo.classList.remove('visivel');
                window.location.reload();
            })
            .catch(function () {
                window.avisoSistema('Não foi possível cancelar o título.');
            });
        });

        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && modalCancelarTitulo.classList.contains('visivel')) { fecharCancelar(); }
        });
    }

    // Modal Excluir
    var btnExcluir = document.getElementById('btn-excluir-cr');
    var modalExcluir = document.getElementById('modal-excluir-cr');
    var btnSimExcluir = document.getElementById('btn-excluir-cr-sim');
    var btnNaoExcluir = document.getElementById('btn-excluir-cr-nao');

    if (btnExcluir && modalExcluir && btnSimExcluir && btnNaoExcluir) {
        function fecharExcluir() { modalExcluir.classList.remove('visivel'); }

        btnExcluir.addEventListener('click', function () {
            modalExcluir.classList.add('visivel');
        });

        btnNaoExcluir.addEventListener('click', fecharExcluir);

        btnSimExcluir.addEventListener('click', function () {
            var form = document.createElement('form');
            form.method = 'POST';
            form.action = '<?= site_url('financeiro/conta_receber_excluir/' . $registro['codigo']) ?>';
            form.style.display = 'none';

            var csrf = document.querySelector('input[name="biostech_csrf"]');
            if (csrf) {
                var campoCsrf = document.createElement('input');
                campoCsrf.type = 'hidden';
                campoCsrf.name = csrf.name;
                campoCsrf.value = csrf.value;
                form.appendChild(campoCsrf);
            }

            document.body.appendChild(form);
            form.submit();
        });

        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && modalExcluir.classList.contains('visivel')) { fecharExcluir(); }
        });
    }
})();
</script>
<?php endif; ?>
