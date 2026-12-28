<?php
$editando = ! empty($registro);
$modal = ! empty($modal);

function _chamado_valor($registro, $campo, $padrao = '')
{
    if ( ! empty($registro) && array_key_exists($campo, $registro))
    {
        return (string) $registro[$campo];
    }

    $v = set_value($campo);
    return $v === '' ? (string) $padrao : $v;
}

$categoria = _chamado_valor($registro, 'categoria', 'Chamado');
$cliente_id = _chamado_valor($registro, 'cliente_id');
$cliente_nome = $editando ? (string) $registro['cliente_nome'] : '';
$data_abertura = _chamado_valor($registro, 'data_abertura', date('Y-m-d'));
$hora_abertura = _chamado_valor($registro, 'hora_abertura', date('H:i'));
$status_codigo = _chamado_valor($registro, 'status_codigo', '1');
$situacao_codigo = _chamado_valor($registro, 'situacao_codigo', '11');
$cancelar = $editando ? site_url('chamados/ver/' . $registro['numero']) : site_url('chamados');
$form_action = $editando ? 'chamados/editar/' . $registro['numero'] : 'chamados/novo';
if ($modal)
{
    $form_action .= '?modal=1';
}
?>
<?php if ($modal): ?>
<style>
    .modal-topo,
    .painel-cabecalho { display: none; }
</style>
<?php endif; ?>
<div class="painel">
    <div class="painel-cabecalho">
        <h3><?= $editando ? 'Editar ' . html_escape($registro['categoria']) . ' ' . html_escape($registro['numero']) : 'Novo chamado / OS' ?></h3>
        <?php if ($editando): ?>
            <span class="badge info"><?= html_escape($registro['status_nome']) ?></span>
        <?php endif; ?>
    </div>

    <div class="painel-corpo">
        <?= form_open($form_action, array('id' => 'form-chamado')) ?>

            <div class="form-grid">
                <div class="campo quarto">
                    <label for="categoria">Categoria *</label>
                    <select name="categoria" id="categoria">
                        <?php foreach ($categorias as $c): ?>
                            <option value="<?= html_escape($c) ?>" <?= $c === $categoria ? 'selected' : '' ?>><?= html_escape($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= form_error('categoria') ?>
                </div>

                <div class="campo curto">
                    <label for="data_abertura">Data de abertura *</label>
                    <input type="date" name="data_abertura" id="data_abertura" value="<?= html_escape($data_abertura) ?>">
                    <?= form_error('data_abertura') ?>
                </div>

                <div class="campo curto">
                    <label for="hora_abertura">Hora de abertura</label>
                    <input type="time" name="hora_abertura" id="hora_abertura" value="<?= html_escape(substr($hora_abertura, 0, 5)) ?>">
                </div>

                <div class="campo curto">
                    <label for="status_codigo">Status *</label>
                    <select name="status_codigo" id="status_codigo">
                        <?php foreach ($dominios['status_os'] as $cod => $nome): ?>
                            <option value="<?= (int) $cod ?>" <?= (string) $cod === (string) $status_codigo ? 'selected' : '' ?>><?= html_escape($nome) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= form_error('status_codigo') ?>
                </div>

                <div class="campo quarto">
                    <label for="situacao_codigo">Situação atual *</label>
                    <select name="situacao_codigo" id="situacao_codigo">
                        <?php foreach ($dominios['situacao_os'] as $cod => $nome): ?>
                            <option value="<?= (int) $cod ?>" <?= (string) $cod === (string) $situacao_codigo ? 'selected' : '' ?>><?= html_escape($nome) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= form_error('situacao_codigo') ?>
                </div>

                <div class="campo">
                    <label for="cliente_busca">Cliente *</label>
                    <div class="autocomplete" data-url="<?= site_url('chamados/buscar_clientes') ?>"
                         data-codigo="cliente_codigo" data-fone="contato">
                        <input type="text" id="cliente_busca" class="autocomplete-busca"
                               value="<?= html_escape($cliente_nome) ?>"
                               placeholder="Digite o nome ou CPF/CNPJ do cliente..."
                               autocomplete="off">
                        <input type="hidden" name="cliente_id" id="cliente_id" value="<?= html_escape($cliente_id) ?>">
                        <div class="autocomplete-lista"></div>
                    </div>
                    <?= form_error('cliente_id') ?>
                </div>

                <div class="campo curto">
                    <label for="cliente_codigo">Código do cliente</label>
                    <input type="text" id="cliente_codigo" value="<?= html_escape($cliente_id) ?>" readonly>
                </div>

                <div class="campo terco">
                    <label for="contato">Contato</label>
                    <input type="text" name="contato" id="contato" value="<?= html_escape(_chamado_valor($registro, 'contato')) ?>" maxlength="50">
                </div>

                <div class="campo terco">
                    <label for="solicitante">Solicitante</label>
                    <input type="text" name="solicitante" id="solicitante" value="<?= html_escape(_chamado_valor($registro, 'solicitante')) ?>" maxlength="50">
                </div>

                <div class="campo terco">
                    <label for="prioridade_codigo">Prioridade</label>
                    <select name="prioridade_codigo" id="prioridade_codigo">
                        <option value="">(não informada)</option>
                        <?php foreach ($dominios['prioridade'] as $cod => $nome): ?>
                            <option value="<?= (int) $cod ?>" <?= (string) $cod === _chamado_valor($registro, 'prioridade_codigo') ? 'selected' : '' ?>>
                                <?= html_escape($nome) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo terco">
                    <label for="equipamento_serie">Número de série do equipamento</label>
                    <input type="text" name="equipamento_serie" id="equipamento_serie" value="<?= html_escape(_chamado_valor($registro, 'equipamento_serie')) ?>" maxlength="30">
                </div>

                <div class="campo full">
                    <label for="local_atendimento">Local de atendimento</label>
                    <input type="text" name="local_atendimento" id="local_atendimento" value="<?= html_escape(_chamado_valor($registro, 'local_atendimento')) ?>" maxlength="50">
                </div>

                <div class="campo">
                    <label for="defeito_relatado">Defeito relatado</label>
                    <textarea name="defeito_relatado" id="defeito_relatado"><?= html_escape(_chamado_valor($registro, 'defeito_relatado')) ?></textarea>
                </div>

                <div class="campo">
                    <label for="observacao">Observações</label>
                    <textarea name="observacao" id="observacao"><?= html_escape(_chamado_valor($registro, 'observacao')) ?></textarea>
                </div>
            </div>

            <div class="form-acoes">
                <button type="submit" class="botao<?= $editando ? ' sucesso' : '' ?>"><?= $editando ? 'Salvar Alterações' : 'Abrir Chamado / OS' ?></button>
                <?php if ($modal): ?>
                    <button type="button" class="botao secundario" id="btn-cancelar-chamado"
                            onclick="if (window.parent && window.parent !== window) { window.parent.postMessage({type:'fechar-modal-estoque'}, '*'); } else { window.location.href = '<?= $cancelar ?>'; }">Cancelar</button>
                <?php else: ?>
                    <a class="botao secundario" href="<?= $cancelar ?>">Cancelar</a>
                <?php endif; ?>
            </div>

        <?= form_close() ?>
    </div>
</div>

<script src="<?= base_url('assets/js/autocomplete.js') ?>"></script>
<script>
(function () {
    var form = document.getElementById('form-chamado');
    if (!form) { return; }

    var mensagem = <?= json_encode($editando ? 'Confirma Alteração deste dados do Chamado/OS?' : 'Confirma Inclusão do Chamado/OS?') ?>;
    var confirmado = false;

    form.addEventListener('submit', function (ev) {
        if (confirmado) { return; }
        ev.preventDefault();

        function enviar() {
            confirmado = true;
            form.submit();
        }

        if (typeof window.confirmarSistema === 'function') {
            window.confirmarSistema(mensagem, enviar);
        } else if (window.confirm(mensagem)) {
            enviar();
        }
    });
})();
</script>
