<?php
$plano = ! empty($plano) ? $plano : array();
$encerrado = bd_bool($registro['encerrado']);

$total_material = (float) $registro['total_pecas'];
$total_servico  = (float) $registro['total_servicos'];

$campos_custo = array(
    array('rotulo' => 'VLR DO MATERIAL',       'campo' => 'valor_material',   'soma' => 1,  'fixo' => TRUE,  'valor' => $total_material),
    array('rotulo' => 'VLR DO SERVIÇO',        'campo' => 'valor_servico',    'soma' => 1,  'fixo' => TRUE,  'valor' => $total_servico),
    array('rotulo' => 'VLR MÃO OBRA',          'campo' => 'valor_mao_obra',   'soma' => 1,  'fixo' => FALSE, 'valor' => $registro['valor_mao_obra']),
    array('rotulo' => 'VLR M.F/ADM/SERVIÇO',   'campo' => 'material_fixacao', 'soma' => 1,  'fixo' => FALSE, 'valor' => $registro['material_fixacao']),
    array('rotulo' => 'VLR ACRÉSCIMO CUSTO',   'campo' => 'acrescimo_custo',  'soma' => 1,  'fixo' => FALSE, 'valor' => $registro['acrescimo_custo']),
    array('rotulo' => 'VLR DO IMPOSTO',        'campo' => 'valor_imposto',    'soma' => 1,  'fixo' => FALSE, 'valor' => $registro['valor_imposto']),
    array('rotulo' => 'VLR DO DESCONTO',       'campo' => 'valor_desconto',   'soma' => -1, 'fixo' => FALSE, 'valor' => $registro['valor_desconto']),
);

$total_encerramento = isset($total_previsto) ? (float) $total_previsto : 0;

$data_emissao = ! empty($plano['data_emissao']) ? $plano['data_emissao'] : '';
$data_vencimento = ! empty($plano['data_vencimento_base']) ? $plano['data_vencimento_base'] : '';

$forma_atual = isset($plano['forma_recebimento_codigo']) ? (string) $plano['forma_recebimento_codigo'] : '';
$documento_atual = isset($plano['documento_codigo']) ? (string) $plano['documento_codigo'] : '';
$condicao_atual = isset($plano['condicao_pagamento_codigo']) ? (string) $plano['condicao_pagamento_codigo'] : '';

$tem_material = ! empty($plano['tem_material_trabalho']) && bd_bool($plano['tem_material_trabalho']) ? 'S' : 'N';
$material_devolvido = ! empty($plano['material_devolvido']) && bd_bool($plano['material_devolvido']) ? 'S' : 'N';
$numero_recibo = ! empty($plano['numero_recibo']) ? (int) $plano['numero_recibo'] : '';

$parcelas_lista = isset($parcelas) && is_array($parcelas) ? $parcelas : array();
$parcelas_qtd = count($parcelas_lista);
$parcelas_valor_unitario = '';

if ( ! empty($parcelas_lista))
{
    $primeira = reset($parcelas_lista);
    $parcelas_valor_unitario = moeda_br($primeira['valor']);
}
?>
<div class="painel-corpo chamado-aba-encerramento">
    <?php if ((int) $registro['qtd_intervencoes'] === 0): ?>
        <div class="alert alert-warning">
            Este registro não possui intervenções. Registre pelo menos uma antes de encerrar.
        </div>
    <?php endif; ?>

    <div class="encerramento-destaque">
        Forma 8 (SEM VALOR A RECEBER) não gera título no Contas a Receber.
    </div>

    <?php if ((int) $registro['status_codigo'] === 5): ?>
        <div class="alert alert-warning">Este registro já está com status ENCERRADA.</div>
    <?php endif; ?>

    <?= form_open('chamados/encerrar/' . $registro['numero'], array(
        'id'                        => 'form-encerramento',
        'data-confirmar-exclusao'   => 'Confirmar o encerramento deste registro?',
        'novalidate'                => 'novalidate',
    )) ?>
        <div class="encerramento-grade">
            <div class="encerramento-custos">
                <table class="tabela tabela-custo-final" id="tabela-custo-encerramento">
                    <thead>
                        <tr>
                            <th colspan="8">CUSTO FINAL DO SERVIÇO</th>
                        </tr>
                        <tr>
                            <?php foreach ($campos_custo as $cc): ?>
                                <th><?= html_escape($cc['rotulo']) ?></th>
                            <?php endforeach; ?>
                            <th class="coluna-total">VALOR TOTAL</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <?php foreach ($campos_custo as $cc): ?>
                                <?php $somente_leitura = $encerrado || $cc['fixo']; ?>
                                <td>
                                    <input type="text"
                                           <?= $encerrado ? '' : 'name="' . $cc['campo'] . '"' ?>
                                           id="custo_<?= $cc['campo'] ?>"
                                           data-soma="<?= (int) $cc['soma'] ?>"
                                           value="<?= moeda_br($cc['valor']) ?>"
                                           readonly>
                                </td>
                            <?php endforeach; ?>
                            <td class="coluna-total">
                                <input type="text" id="encerramento_total" value="<?= moeda_br($total_encerramento) ?>" readonly>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="encerramento-pagamento">
                <div class="encerramento-pagamento-cabecalho">
                    <h4>Dados do Pagamento</h4>
                    <div class="encerramento-recibo-num">
                        <label for="numero_recibo">Nº do Recibo</label>
                        <input type="text" id="numero_recibo" value="<?= $numero_recibo !== '' ? (int) $numero_recibo : '' ?>" readonly>
                    </div>
                </div>

                <div class="encerramento-pagamento-corpo">
                    <div class="encerramento-pagamento-linha">
                        <div class="campo">
                            <label for="data_emissao">Data de Emissão</label>
                            <input type="text" id="data_emissao" value="<?= html_escape(data_br($data_emissao)) ?>" readonly>
                        </div>

                        <div class="campo">
                            <label for="data_vencimento">Data de Vencimento</label>
                            <input type="text" id="data_vencimento" value="<?= html_escape(data_br($data_vencimento)) ?>" readonly>
                        </div>

                        <div class="campo">
                            <label for="forma_recebimento_codigo">Forma de Recebimento</label>
                            <select id="forma_recebimento_codigo" disabled>
                                <option value="">(não informada)</option>
                                <?php foreach ($dominios['forma_recebimento'] as $cod => $nome): ?>
                                    <option value="<?= (int) $cod ?>" <?= $forma_atual !== '' && (int) $forma_atual === (int) $cod ? 'selected' : '' ?>>
                                        <?= html_escape($nome) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="campo">
                            <label for="documento_codigo">Tipo de Documento</label>
                            <select id="documento_codigo" disabled>
                                <option value="">(não informado)</option>
                                <?php foreach ($dominios['documento'] as $cod => $nome): ?>
                                    <option value="<?= (int) $cod ?>" <?= $documento_atual !== '' && (int) $documento_atual === (int) $cod ? 'selected' : '' ?>>
                                        <?= html_escape($nome) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="campo">
                            <label for="condicao_pagamento_codigo">Prazo de Pagamento</label>
                            <select id="condicao_pagamento_codigo" disabled>
                                <option value="">(não informada)</option>
                                <?php foreach ($dominios['condicao_pagamento'] as $cod => $nome): ?>
                                    <option value="<?= (int) $cod ?>" <?= $condicao_atual !== '' && (int) $condicao_atual === (int) $cod ? 'selected' : '' ?>>
                                        <?= html_escape($nome) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="encerramento-pagamento-linha encerramento-pagamento-linha-material">
                        <div class="campo">
                            <label for="tem_material_trabalho">Material Coletivo de Trabalho?</label>
                            <select name="tem_material_trabalho" id="tem_material_trabalho" <?= $encerrado ? 'disabled' : '' ?>>
                                <option value="S" <?= $tem_material === 'S' ? 'selected' : '' ?>>S</option>
                                <option value="N" <?= $tem_material === 'N' ? 'selected' : '' ?>>N</option>
                            </select>
                        </div>

                        <div class="campo" id="campo_material_devolvido">
                            <label for="material_devolvido">Material devolvido pelo Técnico?</label>
                            <select name="material_devolvido" id="material_devolvido" <?= $encerrado ? 'disabled' : '' ?>>
                                <option value="S" <?= $material_devolvido === 'S' ? 'selected' : '' ?>>S</option>
                                <option value="N" <?= $material_devolvido === 'N' ? 'selected' : '' ?>>N</option>
                            </select>
                        </div>

                        <div class="campo">
                            <label for="qtd_parcelas_enc">Qtde de Parcelas</label>
                            <input type="text" id="qtd_parcelas_enc" value="<?= $parcelas_qtd > 0 ? (int) $parcelas_qtd : '' ?>" readonly>
                        </div>

                        <div class="campo campo-parcelas-valores">
                            <label for="valor_parcelas_enc">Valor de cada parcela</label>
                            <input type="text" id="valor_parcelas_enc" value="<?= html_escape($parcelas_valor_unitario) ?>" readonly>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-acoes">
            <?php if ( ! $encerrado): ?>
                <button type="submit" class="botao sucesso">Confirmar Encerramento</button>
            <?php endif; ?>
            <a class="botao secundario" href="<?= site_url('chamados/ver/' . $registro['numero']) ?>">Cancelar</a>
            <button type="submit"
                    class="botao"
                    formaction="<?= site_url('chamados/gerar_recibo/' . $registro['numero']) ?>"
                    formnovalidate
                    data-sem-confirmar
                    <?= $numero_recibo !== '' ? 'disabled' : '' ?>>Gerar Recibo</button>
            <button type="button"
                    class="botao secundario"
                    id="btn-abrir-recibo"
                    data-url="<?= $numero_recibo !== '' ? site_url('chamados/recibo/' . $registro['numero']) : '' ?>">Abrir Recibo</button>
        </div>
    <?= form_close() ?>
</div>

<script>
(function () {
    var tabela = document.getElementById('tabela-custo-encerramento');
    if (tabela) {
        var total = document.getElementById('encerramento_total');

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

            total.value = formatar(soma);
        }

        tabela.addEventListener('input', function (e) {
            if (e.target && e.target.hasAttribute && e.target.hasAttribute('data-soma')) {
                calcular();
            }
        });
    }

    var temMaterial = document.getElementById('tem_material_trabalho');
    var materialDevolvido = document.getElementById('material_devolvido');

    function atualizarDevolucao() {
        if (!temMaterial || !materialDevolvido) { return; }
        if (temMaterial.value !== 'S') {
            materialDevolvido.value = 'N';
        }
    }

    if (temMaterial) {
        temMaterial.addEventListener('change', atualizarDevolucao);
        atualizarDevolucao();
    }

    var formEncerramento = document.getElementById('form-encerramento');
    var parcelasGeradas = <?= ! empty($parcelas) ? 'true' : 'false' ?>;
    var qtdIntervencoes = <?= isset($registro['qtd_intervencoes']) ? (int) $registro['qtd_intervencoes'] : 0 ?>;

    if (formEncerramento) {
        formEncerramento.validarObrigatorios = function (ev) {
            if (ev && ev.submitter && ev.submitter.hasAttribute && ev.submitter.hasAttribute('data-sem-confirmar')) {
                return true;
            }

            if (qtdIntervencoes <= 0) {
                if (typeof window.avisoSistema === 'function') {
                    window.avisoSistema('Deve haver pelo menos uma intervenção.');
                } else {
                    window.alert('Deve haver pelo menos uma intervenção.');
                }
                return false;
            }

            var dataVencimento = document.getElementById('data_vencimento');
            var tipoDocumento = document.getElementById('documento_codigo');
            var formaRecebimento = document.getElementById('forma_recebimento_codigo');
            var prazoPagamento = document.getElementById('condicao_pagamento_codigo');
            var faltando = [];

            if (!dataVencimento || String(dataVencimento.value || '').trim() === '') {
                faltando.push('Data de Vencimento');
            }
            if (!tipoDocumento || String(tipoDocumento.value || '').trim() === '') {
                faltando.push('Tipo de Documento');
            }
            if (!formaRecebimento || String(formaRecebimento.value || '').trim() === '') {
                faltando.push('Forma de Recebimento');
            }
            if (!prazoPagamento || String(prazoPagamento.value || '').trim() === '') {
                faltando.push('Prazo de Pagamento');
            }

            var semValor = formaRecebimento && String(formaRecebimento.value || '').trim() === '8';

            if (!semValor && !parcelasGeradas) {
                faltando.push('Parcelas geradas');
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
    }

    var btnAbrir = document.getElementById('btn-abrir-recibo');
    if (btnAbrir) {
        btnAbrir.addEventListener('click', function () {
            var url = btnAbrir.getAttribute('data-url');
            if (!url) {
                if (typeof window.avisoSistema === 'function') {
                    window.avisoSistema('Gere o recibo antes de abri-lo.');
                }
                return;
            }
            window.open(url, '_blank');
        });
    }
})();
</script>
