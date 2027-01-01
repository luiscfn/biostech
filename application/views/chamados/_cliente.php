<?php
$cliente_id = ! empty($registro['cliente_id']) ? (int) $registro['cliente_id'] : 0;

$impedimento = isset($cliente_impedimento) && is_array($cliente_impedimento)
    ? $cliente_impedimento
    : array('ok' => TRUE, 'motivo' => NULL);

function _cli_campo($rotulo, $valor, $classe = '', $id = '')
{
    if ($id === '')
    {
        $id = 'cli_' . preg_replace('/[^a-z0-9]+/i', '_', strtolower($rotulo));
    }
    ?>
    <div class="campo <?= html_escape($classe) ?>">
        <label for="<?= html_escape($id) ?>"><?= html_escape($rotulo) ?></label>
        <input type="text" id="<?= html_escape($id) ?>" value="<?= html_escape(trim((string) $valor)) ?>" readonly>
    </div>
    <?php
}
?>
<div class="painel-corpo">
    <div class="bloco-inclusao">
        <h4 class="secao-titulo">Alterar cliente</h4>

        <?php if ( ! $impedimento['ok'] && strpos((string) $impedimento['motivo'], 'já possui o orçamento') === FALSE): ?>
            <div class="flash erro" style="margin-bottom:12px"><?= html_escape($impedimento['motivo']) ?></div>
        <?php endif; ?>

        <?= form_open('chamados/alterar_cliente/' . $registro['numero'], array('data-confirmacao' => 'Confirma Alteração do cliente?')) ?>
            <div class="form-grid">
                <div class="campo oitavo">
                    <label for="cliente_novo_busca">Novo cliente</label>
                    <div class="autocomplete" data-url="<?= site_url('chamados/buscar_clientes') ?>" data-codigo="cliente_novo_codigo">
                        <input type="text" id="cliente_novo_busca" class="autocomplete-busca"
                               placeholder="Digite o nome ou CPF/CNPJ do cliente..." autocomplete="off">
                        <input type="hidden" name="cliente_id" id="cliente_novo_id">
                        <div class="autocomplete-lista"></div>
                    </div>
                </div>
                <div class="campo curto">
                    <label for="cliente_novo_codigo">Código do cliente</label>
                    <input type="text" id="cliente_novo_codigo" readonly>
                </div>
                <div class="campo curto" style="align-self:end">
                    <div style="display:flex; gap:8px; align-items:center;">
                        <button type="submit" class="botao sucesso" <?= $impedimento['ok'] ? '' : 'disabled' ?>>Alterar</button>
                        <button type="button" class="botao secundario" data-cancelar-form>Cancelar</button>
                    </div>
                </div>
            </div>
        <?= form_close() ?>
    </div>

    <hr class="divisor">

    <h4 class="secao-titulo">Dados do cliente</h4>

    <div class="form-grid">
        <?php _cli_campo('Cliente', $registro['cliente_nome'], '', 'cli_nome') ?>
        <?php _cli_campo('Telefone', $registro['telefone'], 'curto') ?>
        <?php _cli_campo('Celular', $registro['celular'], 'curto') ?>
        <?php _cli_campo('Contato', $registro['cliente_contato'], 'curto') ?>
        <?php _cli_campo('Endereço', $registro['cliente_endereco'], 'oitavo') ?>
        <?php _cli_campo('Nº', $registro['cliente_numero'], 'curto') ?>
        <?php _cli_campo('Compl.', $registro['cliente_complemento'], 'curto') ?>
        <?php _cli_campo('Bairro', $registro['cliente_bairro'], 'terco') ?>
        <?php _cli_campo('Cidade', $registro['cliente_cidade'], 'longo') ?>
        <?php _cli_campo('UF', $registro['cliente_uf'], 'micro') ?>
        <?php _cli_campo('CEP', $registro['cliente_cep'], 'curto') ?>
        <?php _cli_campo('Ponto Ref.', $registro['cliente_observacao'], 'full') ?>
    </div>

    <script src="<?= base_url('assets/js/autocomplete.js') ?>"></script>
</div>
