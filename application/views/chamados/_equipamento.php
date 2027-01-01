<?php
function _eq_valor($equipamento, $campo)
{
    return isset($equipamento[$campo]) ? (string) $equipamento[$campo] : '';
}

$cadastro = isset($equipamento_cadastro) && is_array($equipamento_cadastro) ? $equipamento_cadastro : array();
$serie    = _eq_valor($equipamento, 'equipamento_serie');
$concluido = bd_bool($registro['encerrado'])
    || in_array((int) $registro['status_codigo'], array(4, 5), TRUE);
?>
<div class="painel-corpo">
    <?= form_open('chamados/equipamento/' . $registro['numero'], array('data-confirmacao' => 'Confirma Alteração do Registro?')) ?>

        <h4 class="secao-titulo destaque">Identificação</h4>

        <div class="form-grid">
            <div class="campo quarto">
                <label for="equipamento_busca">Número de série</label>
                <div class="autocomplete" id="autocomplete-equipamento" data-url="<?= site_url('chamados/buscar_equipamentos') ?>">
                    <input type="text" id="equipamento_busca" class="autocomplete-busca"
                           value="<?= html_escape($serie) ?>" autocomplete="off">
                    <input type="hidden" name="equipamento_serie" id="equipamento_serie" value="<?= html_escape($serie) ?>">
                    <div class="autocomplete-lista"></div>
                </div>
            </div>

            <div class="campo quarto">
                <label for="equipamento_tipo">Tipo</label>
                <input type="text" id="equipamento_tipo" value="<?= html_escape(isset($cadastro['tipo_nome']) ? $cadastro['tipo_nome'] : '') ?>" readonly>
            </div>

            <div class="campo quarto">
                <label for="tipo_garantia_codigo">Tipo de garantia</label>
                <select name="tipo_garantia_codigo" id="tipo_garantia_codigo">
                    <option value="">(não informado)</option>
                    <?php foreach ($dominios['tipo_garantia'] as $cod => $nome): ?>
                        <option value="<?= (int) $cod ?>" <?= (string) $cod === _eq_valor($equipamento, 'tipo_garantia_codigo') ? 'selected' : '' ?>><?= html_escape($nome) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo quarto">
                <label for="nota_fiscal_chegada">Nota fiscal de chegada</label>
                <input type="text" name="nota_fiscal_chegada" id="nota_fiscal_chegada" value="<?= html_escape(_eq_valor($equipamento, 'nota_fiscal_chegada')) ?>" maxlength="20">
            </div>

            <div class="campo terco">
                <label for="equipamento_configuracao">Configuração</label>
                <textarea id="equipamento_configuracao" readonly><?= html_escape(isset($cadastro['configuracao']) ? $cadastro['configuracao'] : '') ?></textarea>
            </div>

            <div class="campo terco">
                <label for="lista_equipamento">Lista de equipamentos</label>
                <textarea name="lista_equipamento" id="lista_equipamento"><?= html_escape(_eq_valor($equipamento, 'lista_equipamento')) ?></textarea>
            </div>

            <div class="campo terco">
                <label for="acessorios">Acessórios</label>
                <textarea name="acessorios" id="acessorios"><?= html_escape(_eq_valor($equipamento, 'acessorios')) ?></textarea>
            </div>
        </div>

        <div class="form-acoes">
            <button type="submit" class="botao sucesso">Salvar Equipamento</button>
            <button type="button" class="botao secundario" data-cancelar-form>Cancelar</button>
            <?php if ( ! $concluido && ! empty($equipamento)): ?>
                <button type="submit" class="botao perigo" form="form-excluir-equipamento"
                        data-confirmar-exclusao="Confirma Exclusão do Equipamento?">Excluir Equipamento</button>
            <?php endif; ?>
        </div>

    <?= form_close() ?>

    <?php if ( ! $concluido): ?>
        <?= form_open('chamados/excluir_equipamento/' . $registro['numero'], array('id' => 'form-excluir-equipamento', 'class' => 'inline')) ?>
        <?= form_close() ?>
    <?php endif; ?>
</div>

<script src="<?= base_url('assets/js/autocomplete.js') ?>"></script>
<script>
(function () {
    var box = document.getElementById('autocomplete-equipamento');
    if (!box) { return; }

    var tipo = document.getElementById('equipamento_tipo');
    var configuracao = document.getElementById('equipamento_configuracao');

    box.biostechAoSelecionar = function (item) {
        if (tipo) { tipo.value = item.tipo_nome || ''; }
        if (configuracao) { configuracao.value = item.configuracao || ''; }
    };
})();
</script>
