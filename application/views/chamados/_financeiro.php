<?php
$encerrado = bd_bool($registro['encerrado']);
$total_previsto = (float) $total_previsto;
$valor_plano = ! empty($plano['valor_total']) ? (float) $plano['valor_total'] : $total_previsto;
$qtd_plano = ! empty($plano['quantidade_parcelas']) ? (int) $plano['quantidade_parcelas'] : 1;
$intervalo_plano = 30;

if (isset($plano['intervalo_dias']) && $plano['intervalo_dias'] !== NULL && $plano['intervalo_dias'] !== '')
{
    $intervalo_plano = (int) $plano['intervalo_dias'];
}
elseif ( ! empty($parcelas) && count($parcelas) > 1)
{
    $dias = (int) $parcelas[1]['dias'];
    if ($dias >= 0)
    {
        $intervalo_plano = $dias;
    }
}
elseif ( ! empty($parcelas) && count($parcelas) === 1)
{
    $intervalo_plano = 0;
}

$campos_custo = array(
    array('rotulo' => 'Vlr do Material',     'campo' => 'valor_material',   'soma' => 1,  'fixo' => TRUE,  'valor' => $registro['total_pecas']),
    array('rotulo' => 'Vlr do Serviço',      'campo' => 'valor_servico',    'soma' => 1,  'fixo' => TRUE,  'valor' => $registro['total_servicos']),
    array('rotulo' => 'Vlr Mão Obra',        'campo' => 'valor_mao_obra',   'soma' => 1,  'fixo' => FALSE, 'valor' => $registro['valor_mao_obra']),
    array('rotulo' => 'Vlr M.F/ADM/SERVIÇO', 'campo' => 'material_fixacao', 'soma' => 1,  'fixo' => FALSE, 'valor' => $registro['material_fixacao']),
    array('rotulo' => 'Vlr Acréscimo Custo', 'campo' => 'acrescimo_custo',  'soma' => 1,  'fixo' => FALSE, 'valor' => $registro['acrescimo_custo']),
    array('rotulo' => 'Vlr do Imposto',      'campo' => 'valor_imposto',    'soma' => 1,  'fixo' => FALSE, 'valor' => $registro['valor_imposto']),
    array('rotulo' => 'Vlr do Desconto',     'campo' => 'valor_desconto',   'soma' => -1, 'fixo' => FALSE, 'valor' => $registro['valor_desconto']),
);
?>
<div class="painel-corpo">
    <?php if ( ! $encerrado): ?>
        <?= form_open('chamados/custos/' . $registro['numero'], array(
            'id'               => 'form-custo-final',
            'class'            => 'form-custo-final',
            'data-confirmacao' => 'Confirma Alteração do Registro?',
        )) ?>
    <?php endif; ?>

        <table class="tabela tabela-custo-final" id="tabela-custo-final">
            <thead>
                <tr>
                    <th colspan="8">Custo Final do Serviço</th>
                </tr>
                <tr>
                    <?php foreach ($campos_custo as $cc): ?>
                        <th><?= html_escape($cc['rotulo']) ?></th>
                    <?php endforeach; ?>
                    <th class="coluna-total">Valor Total</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <?php foreach ($campos_custo as $cc): ?>
                        <?php $somente_leitura = $encerrado || $cc['fixo']; ?>
                        <td>
                            <input type="text"
                                   <?= $somente_leitura ? '' : 'name="' . $cc['campo'] . '"' ?>
                                   id="custo_<?= $cc['campo'] ?>"
                                   data-soma="<?= (int) $cc['soma'] ?>"
                                   value="<?= moeda_br($cc['valor']) ?>"
                                   <?= $somente_leitura ? 'readonly' : 'inputmode="decimal"' ?>>
                        </td>
                    <?php endforeach; ?>
                    <td class="coluna-total">
                        <input type="text" id="custo_total" value="<?= moeda_br($total_previsto) ?>" readonly>
                    </td>
                </tr>
            </tbody>
        </table>

        <?php if ( ! $encerrado): ?>
            <input type="hidden" name="condicao_pagamento_codigo" id="custo_condicao_pagamento_codigo"
                   value="<?= ! empty($plano['condicao_pagamento_codigo']) ? (int) $plano['condicao_pagamento_codigo'] : '' ?>">
            <input type="hidden" name="forma_recebimento_codigo" id="custo_forma_recebimento_codigo"
                   value="<?= ! empty($plano['forma_recebimento_codigo']) ? (int) $plano['forma_recebimento_codigo'] : '' ?>">
            <input type="hidden" name="documento_codigo" id="custo_documento_codigo"
                   value="<?= ! empty($plano['documento_codigo']) ? (int) $plano['documento_codigo'] : '' ?>">
            <input type="hidden" name="valor_total" id="custo_valor_total"
                   value="<?= moeda_br($valor_plano) ?>">
            <input type="hidden" name="quantidade_parcelas" id="custo_quantidade_parcelas"
                   value="<?= (int) $qtd_plano ?>">
            <input type="hidden" name="data_emissao" id="custo_data_emissao"
                   value="<?= html_escape( ! empty($plano['data_emissao']) ? $plano['data_emissao'] : date('Y-m-d')) ?>">
            <input type="hidden" name="primeiro_vencimento" id="custo_primeiro_vencimento"
                   value="<?= html_escape( ! empty($plano['data_vencimento_base']) ? $plano['data_vencimento_base'] : date('Y-m-d')) ?>">
            <input type="hidden" name="intervalo_dias" id="custo_intervalo_dias"
                   value="<?= isset($intervalo_plano) ? (int) $intervalo_plano : 30 ?>">
        <?php endif; ?>

    <?php if ( ! $encerrado): ?>
        <?= form_close() ?>
    <?php endif; ?>

    <?php if ( ! $encerrado): ?>
        <?= form_open('chamados/financeiro/' . $registro['numero'], array(
            'id'               => 'form-financeiro-chamado',
            'data-confirmacao' => 'Confirma Geração de Parcelas?',
            'novalidate'       => 'novalidate',
        )) ?>
            <div class="form-grid">
                <div class="campo curto">
                    <label for="valor_total">Valor total do custo</label>
                    <input type="text" inputmode="decimal" name="valor_total" id="valor_total"
                           value="<?= moeda_br($total_previsto) ?>" readonly>
                </div>
                <div class="campo curto">
                    <label for="quantidade_parcelas">Qtde Parcelas</label>
                    <input type="number" min="1" max="12" name="quantidade_parcelas" id="quantidade_parcelas" value="<?= $qtd_plano ?>">
                </div>
                <div class="campo curto">
                    <label for="data_emissao">Data de emissão</label>
                    <input type="date" name="data_emissao" id="data_emissao"
                           value="<?= html_escape( ! empty($plano['data_emissao']) ? $plano['data_emissao'] : date('Y-m-d')) ?>">
                </div>
                <div class="campo curto">
                    <label for="primeiro_vencimento">1º Vencimento</label>
                    <input type="date" name="primeiro_vencimento" id="primeiro_vencimento"
                           value="<?= html_escape( ! empty($plano['data_vencimento_base']) ? $plano['data_vencimento_base'] : date('Y-m-d')) ?>">
                </div>
                <div class="campo quarto">
                    <label for="intervalo_dias">Intervalo entre parcelas (dias)</label>
                    <input type="number" min="0" name="intervalo_dias" id="intervalo_dias" value="<?= (int) $intervalo_plano ?>">
                </div>
                <div class="campo terco">
                    <label for="condicao_pagamento_codigo">Condição de pagamento</label>
                    <select name="condicao_pagamento_codigo" id="condicao_pagamento_codigo">
                        <option value="">(não informada)</option>
                        <?php foreach ($dominios['condicao_pagamento'] as $cod => $nome): ?>
                            <option value="<?= (int) $cod ?>" <?= (string) $cod === (string) ( ! empty($plano['condicao_pagamento_codigo']) ? $plano['condicao_pagamento_codigo'] : '') ? 'selected' : '' ?>><?= html_escape($nome) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="campo terco">
                    <label for="forma_recebimento_codigo">Forma de recebimento</label>
                    <select name="forma_recebimento_codigo" id="forma_recebimento_codigo">
                        <option value="">(não informada)</option>
                        <?php foreach ($dominios['forma_recebimento'] as $cod => $nome): ?>
                            <option value="<?= (int) $cod ?>" <?= (string) $cod === (string) ( ! empty($plano['forma_recebimento_codigo']) ? $plano['forma_recebimento_codigo'] : '') ? 'selected' : '' ?>><?= html_escape($nome) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="campo terco">
                    <label for="documento_codigo">Documento</label>
                    <select name="documento_codigo" id="documento_codigo">
                        <option value="">(não informado)</option>
                        <?php foreach ($dominios['documento'] as $cod => $nome): ?>
                            <option value="<?= (int) $cod ?>" <?= (string) $cod === (string) ( ! empty($plano['documento_codigo']) ? $plano['documento_codigo'] : '') ? 'selected' : '' ?>><?= html_escape($nome) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-acoes">
                <button type="submit" class="botao sucesso" form="form-custo-final">Salvar Custos</button>
                <button type="submit" class="botao">Gerar Parcelas</button>
                <button type="button" class="botao secundario" data-cancelar-form>Cancelar</button>
            </div>
        <?= form_close() ?>
    <?php endif; ?>

    <div class="grade-tabelas-financeiro">
        <div class="coluna-tabela-fin">
            <h4 class="secao-titulo">Parcelas (Quantidade de Parcelas Geradas: <?= count($parcelas) ?>)</h4>

            <div class="tabela-wrap tabela-wrap-parcelas-chamado">
                <table class="tabela tabela-compacta-fin">
                    <colgroup>
                        <col style="width:18%">
                        <col style="width:38%">
                        <col style="width:16%">
                        <col style="width:28%">
                    </colgroup>
                    <thead>
                        <tr>
                            <th class="centro">Parcela</th>
                            <th class="num">Valor</th>
                            <th class="num">Dias</th>
                            <th>Vencimento</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($parcelas)): ?>
                            <tr><td colspan="4" class="vazio">Nenhuma parcela gerada.</td></tr>
                        <?php else: ?>
                            <?php foreach ($parcelas as $p): ?>
                                <tr>
                                    <td class="centro"><?= (int) $p['numero'] ?></td>
                                    <td class="num"><?= moeda_br($p['valor']) ?></td>
                                    <td class="num"><?= (int) $p['dias'] ?></td>
                                    <td><?= data_br($p['vencimento']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="coluna-tabela-fin">
            <h4 class="secao-titulo">Contas a receber geradas no encerramento</h4>

            <div class="tabela-wrap">
                <table class="tabela tabela-compacta-fin">
                    <thead>
                        <tr>
                            <th style="width:82px" class="num">Código</th>
                            <th class="centro" style="width:56px">PARC</th>
                            <th style="width:92px">Emissão</th>
                            <th style="width:90px">Vencimento</th>
                            <th class="num" style="width:96px">Valor</th>
                            <th class="num" style="width:96px">Líquido</th>
                            <th class="centro" style="width:84px">Situação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($contas)): ?>
                            <tr><td colspan="7" class="vazio">Nenhuma conta a receber gerada.</td></tr>
                        <?php else: ?>
                            <?php foreach ($contas as $c): ?>
                                <tr>
                                    <td class="num"><?= (int) $c['codigo'] ?></td>
                                    <td class="centro"><?= (int) $c['parcela'] ?></td>
                                    <td><?= data_br($c['data_emissao']) ?></td>
                                    <td><?= data_br($c['data_vencimento']) ?></td>
                                    <td class="num"><?= moeda_br($c['valor']) ?></td>
                                    <td class="num"><?= moeda_br($c['vliq']) ?></td>
                                    <td class="centro">
                                        <?php if (bd_bool($c['cancelado'])): ?>
                                            <span class="badge off">cancelada</span>
                                        <?php elseif ((int) $c['qtd_baixas'] > 0): ?>
                                            <span class="badge ok">baixada</span>
                                        <?php else: ?>
                                            <span class="badge alerta">aberta</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var tabela = document.getElementById('tabela-custo-final');
    if (!tabela) { return; }

    var total = document.getElementById('custo_total');
    var totalPlano = document.getElementById('valor_total');
    var totalPlanoHidden = document.getElementById('custo_valor_total');

    function numero(valor) {
        if (typeof window.moedaNumero === 'function') {
            return window.moedaNumero(valor);
        }
        var n = parseFloat(String(valor || '').replace(/\./g, '').replace(',', '.'));
        return isNaN(n) ? 0 : n;
    }

    function formatar(valor) {
        return typeof window.moedaBR === 'function'
            ? window.moedaBR(valor)
            : valor.toFixed(2).replace('.', ',');
    }

    function calcular() {
        var soma = 0;
        var campos = tabela.querySelectorAll('input[data-soma]');

        Array.prototype.forEach.call(campos, function (campo) {
            soma += numero(campo.value) * Number(campo.getAttribute('data-soma') || 1);
        });

        var valor = formatar(soma);
        total.value = valor;
        if (totalPlano) { totalPlano.value = valor; }
        if (totalPlanoHidden) { totalPlanoHidden.value = valor; }
    }

    tabela.addEventListener('input', function (e) {
        if (e.target && e.target.hasAttribute && e.target.hasAttribute('data-soma')) {
            calcular();
        }
    });

    calcular();
})();
</script>

<script>
(function () {
    var mapa = [
        ['condicao_pagamento_codigo', 'custo_condicao_pagamento_codigo'],
        ['forma_recebimento_codigo', 'custo_forma_recebimento_codigo'],
        ['documento_codigo', 'custo_documento_codigo'],
        ['valor_total', 'custo_valor_total'],
        ['quantidade_parcelas', 'custo_quantidade_parcelas'],
        ['data_emissao', 'custo_data_emissao'],
        ['primeiro_vencimento', 'custo_primeiro_vencimento'],
        ['intervalo_dias', 'custo_intervalo_dias']
    ];

    function sincronizar() {
        mapa.forEach(function (par) {
            var origem = document.getElementById(par[0]);
            var destino = document.getElementById(par[1]);
            if (origem && destino) {
                destino.value = origem.value;
            }
        });
    }

    mapa.forEach(function (par) {
        var origem = document.getElementById(par[0]);
        if (origem) {
            origem.addEventListener('change', sincronizar);
            origem.addEventListener('input', sincronizar);
        }
    });

    var formCustos = document.getElementById('form-custo-final');
    if (formCustos) {
        formCustos.addEventListener('submit', sincronizar);
    }

    sincronizar();
})();
</script>

<script>
(function () {
    var form = document.getElementById('form-financeiro-chamado');
    if (!form) { return; }

    var valorTotal = document.getElementById('valor_total');
    var quantidade = document.getElementById('quantidade_parcelas');
    var dataEmissao = document.getElementById('data_emissao');
    var primeiroVencimento = document.getElementById('primeiro_vencimento');
    var intervalo = document.getElementById('intervalo_dias');
    var forma = document.getElementById('forma_recebimento_codigo');
    var documento = document.getElementById('documento_codigo');

    function numero(valor) {
        if (typeof window.moedaNumero === 'function') {
            return window.moedaNumero(valor);
        }
        var n = parseFloat(String(valor || '').replace(/\./g, '').replace(',', '.'));
        return isNaN(n) ? 0 : n;
    }

    function inteiro(valor) {
        var texto = String(valor === undefined || valor === null ? '' : valor).trim();
        if (texto === '' || !/^-?\d+$/.test(texto)) { return NaN; }
        return parseInt(texto, 10);
    }

    form.validarObrigatorios = function () {
        var faltando = [];

        if (String(valorTotal.value || '').trim() === '' || numero(valorTotal.value) <= 0) {
            faltando.push('Valor Total (maior que zero)');
        }

        var qtd = inteiro(quantidade.value);
        if (String(quantidade.value || '').trim() === '' || isNaN(qtd) || qtd <= 0) {
            faltando.push('Qtde Parcelas (maior que zero)');
        } else if (qtd > 12) {
            faltando.push('Qtde Parcelas (máximo 12)');
        }

        if (String(dataEmissao.value || '').trim() === '') {
            faltando.push('Data de emissão');
        }

        if (String(primeiroVencimento.value || '').trim() === '') {
            faltando.push('1º Vencimento');
        }

        var dias = inteiro(intervalo.value);
        if (String(intervalo.value || '').trim() === '' || isNaN(dias) || dias < 0) {
            faltando.push('Intervalo entre parcelas (dias) (não pode ser negativo)');
        }

        if (String(forma.value || '').trim() === '') {
            faltando.push('Forma de recebimento');
        }

        if (String(documento.value || '').trim() === '') {
            faltando.push('Documento');
        }

        if (faltando.length > 0) {
            if (typeof window.chamadoAvisarCamposObrigatorios === 'function') {
                window.chamadoAvisarCamposObrigatorios(faltando);
            } else if (typeof window.avisoSistema === 'function') {
                window.avisoSistema('Preencha os campos obrigatórios:\n- ' + faltando.join('\n- '));
            } else {
                window.alert('Preencha os campos obrigatórios:\n- ' + faltando.join('\n- '));
            }
            return false;
        }

        return true;
    };
})();
</script>
