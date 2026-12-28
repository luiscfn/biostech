<?php
$edicao = ! empty($registro['numero']);
$data   = $edicao ? $registro['data'] : date('Y-m-d');

$v = function ($campo, $padrao = '') use ($edicao, $registro) {
    return $edicao && isset($registro[$campo]) && $registro[$campo] !== NULL ? $registro[$campo] : $padrao;
};

$dinheiro = function ($campo) use ($v) {
    $valor = $v($campo, NULL);
    return $valor === NULL ? '' : number_format((float) $valor, 2, ',', '.');
};
?>
<div class="painel orcamento">
    <div class="painel-cabecalho">
        <h3>
            <?= $edicao ? 'Editar orçamento ' . (int) $registro['numero'] : 'Novo orçamento' ?>
        </h3>

        <?php if (empty($no_modal)): ?>
        <div class="acoes-ficha">
            <?php if ($edicao): ?>
                <a class="botao secundario pequeno" href="<?= site_url('orcamentos/ver/' . $registro['numero']) ?>">Ver Ficha</a>
            <?php endif; ?>
            <a class="botao secundario pequeno" href="<?= site_url('orcamentos') ?>">Voltar</a>
        </div>
        <?php endif; ?>
    </div>

    <div class="painel-corpo">
        <?= form_open($edicao ? 'orcamentos/editar/' . $registro['numero'] : 'orcamentos/novo', array('id' => $edicao ? 'form-editar-dados-orcamento' : 'form-novo-orcamento')) ?>

            <h4 class="secao-titulo">Dados do orçamento</h4>

            <div class="form-grid">
                <div class="campo oitavo">
                    <label for="cliente_busca">Cliente</label>
                    <div class="autocomplete" data-url="<?= site_url('orcamentos/buscar_clientes') ?>">
                        <input type="text" id="cliente_busca" class="autocomplete-busca"
                               placeholder="Digite o nome, fantasia ou CPF/CNPJ..."
                               value="<?= $edicao ? html_escape($registro['cliente_nome']) : '' ?>" autocomplete="off">
                        <input type="hidden" name="cliente_id" id="cliente_id"
                               value="<?= $edicao ? (int) $registro['cliente_id'] : '' ?>">
                        <div class="autocomplete-lista"></div>
                    </div>
                    <?php /* cidade/uf removido conforme solicitado */ ?>
                </div>

                <div class="campo terco campo-atencao" style="align-self:start;">
                    <label for="atencao">Atenção</label>
                    <input type="text" name="atencao" id="atencao" maxlength="70"
                           value="<?= html_escape($v('atencao')) ?>"
                           placeholder="Pessoa de contato / setor">
                </div>

                <div class="campo longo">
                    <label for="finalidade">Finalidade</label>
                    <select name="finalidade" id="finalidade">
                        <option value="">-</option>
                        <?php foreach ($finalidades as $f): ?>
                            <option value="<?= (int) $f['codigo'] ?>"
                                <?= (int) $v('finalidade', 0) === (int) $f['codigo'] ? 'selected' : '' ?>>
                                <?= html_escape($f['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if ($edicao): ?>
                    <!-- Campo removido da tela, mas preservado para nao apagar o valor salvo -->
                    <input type="hidden" name="equipamento_serie" value="<?= html_escape($v('equipamento_serie')) ?>">
                <?php endif; ?>

                <div class="campo quarto">
                    <label for="condicao_pagamento">Condição de pagamento</label>
                    <select name="condicao_pagamento" id="condicao_pagamento">
                        <option value="">-</option>
                        <?php foreach ($condicoes_pagamento as $cp): ?>
                            <option value="<?= (int) $cp['codigo'] ?>"
                                <?= (int) $v('condicao_pagamento', 0) === (int) $cp['codigo'] ? 'selected' : '' ?>>
                                <?= html_escape($cp['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo terco campo-assinatura" style="align-self:start;">
                    <label for="assinatura">Assinatura</label>
                    <input type="text" name="assinatura" id="assinatura" maxlength="50"
                           value="<?= html_escape($v('assinatura')) ?>">
                </div>

                <div class="campo curto">
                    <label for="data">Data *</label>
                    <input type="date" name="data" id="data" class="data-orcamento"
                           value="<?= html_escape($data) ?>" required>
                </div>

                <div class="campo micro chamado-os" style="max-width: 170px;">
                    <label for="chamado_numero">Chamado / OS</label>
                    <input type="text" name="chamado_numero" id="chamado_numero" maxlength="16"
                           value="<?= html_escape($v('chamado_numero')) ?>"
                           placeholder="Nº OS">
                </div>

                <?php if ($edicao): ?>
                    <!-- Campo removido da tela, mas preservado para nao apagar o valor salvo -->
                    <input type="hidden" name="nota_fiscal_chegada" value="<?= html_escape($v('nota_fiscal_chegada')) ?>">
                <?php endif; ?>

                <div class="campo micro entrega-alinhada" style="max-width: 110px;">
                    <label for="entrega">Entrega (dias)</label>
                    <input type="number" name="entrega" id="entrega" step="1" min="0"
                           value="<?= $v('entrega') !== '' ? (int) $v('entrega') : '' ?>">
                </div>

                <div class="campo micro" style="grid-column: span 2; max-width: 110px;">
                    <label for="garantia">Garantia (dias)</label>
                    <input type="number" name="garantia" id="garantia" step="1" min="0"
                           value="<?= $v('garantia') !== '' ? (int) $v('garantia') : '' ?>">
                </div>

                <div class="quebra-grade"></div>

                <div class="campo curto validade-dias" style="max-width: 120px;">
                    <label for="validade">Validade da proposta (dias)</label>
                    <input type="number" name="validade" id="validade" step="1" min="0"
                           value="<?= $v('validade') !== '' ? (int) $v('validade') : '' ?>">
                </div>

                <div class="campo curto validade-dias validade-dias-pecas" style="max-width: 120px;">
                    <label for="validade_pecas">Validade das peças (dias)</label>
                    <input type="number" name="validade_pecas" id="validade_pecas" step="1" min="0"
                           value="<?= $v('validade_pecas') !== '' ? (int) $v('validade_pecas') : '' ?>">
                </div>

                <div class="campo observacoes-alinhada">
                    <label for="observacao">Observações</label>
                    <textarea name="observacao" id="observacao" rows="4"><?= html_escape($v('observacao')) ?></textarea>
                </div>
            </div>

            <div class="form-acoes">
                <button type="submit" class="botao<?= $edicao ? ' sucesso' : '' ?>"><?= $edicao ? 'Salvar Alterações' : 'Criar Orçamento' ?></button>
                <?php if (!empty($no_modal)): ?>
                    <button type="button" class="botao secundario" id="btn-cancelar-editar-dados-modal">Fechar Tela</button>
                <?php else: ?>
                    <a class="botao secundario" href="<?= site_url($edicao ? 'orcamentos/ver/' . $registro['numero'] : 'orcamentos') ?>">Cancelar</a>
                <?php endif; ?>
            </div>

        <?= form_close() ?>
    </div>
</div>

<script src="<?= base_url('assets/js/autocomplete.js') ?>"></script>
