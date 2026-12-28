<?php
function _at_valor($atendimento, $campo)
{
    $v = isset($atendimento[$campo]) ? (string) $atendimento[$campo] : '';

    if (in_array($campo, array('atendimento_hora', 'atendimento_hora_fim',
                               'solucao_hora', 'devolucao_hora'), TRUE))
    {
        return substr($v, 0, 5);
    }

    return $v;
}

function _at_check($atendimento, $campo)
{
    return isset($atendimento[$campo]) && bd_bool($atendimento[$campo]);
}

function _at_tecnico($atendimento, $campo, $tecnicos)
{
    $atual = isset($atendimento[$campo]) ? (int) $atendimento[$campo] : 0;
    $html  = '<option value="">(nao informado)</option>';

    foreach ($tecnicos as $t)
    {
        $html .= '<option value="' . (int) $t['id'] . '"' . ($atual === (int) $t['id'] ? ' selected' : '') . '>'
               . html_escape($t['nome']) . '</option>';
    }

    return $html;
}

$concluido = bd_bool($registro['encerrado'])
    || in_array((int) $registro['status_codigo'], array(4, 5), TRUE);
?>
<div class="painel-corpo">
    <?= form_open('chamados/atendimento/' . $registro['numero'], array('class' => 'form-atendimento', 'data-confirmacao' => 'Confirma Alteração do Registro?')) ?>

        <div class="tabela-wrap">
            <table class="tabela tabela-datas-atendimento">
                <thead>
                    <tr>
                        <th colspan="2">Abertura</th>
                        <th colspan="2">Atendimento</th>
                        <th colspan="2">Conclusão</th>
                        <th colspan="2">Devolução</th>
                    </tr>
                    <tr>
                        <th>DATA</th>
                        <th>HORA</th>
                        <th>DATA</th>
                        <th>HORA</th>
                        <th>DATA</th>
                        <th>HORA</th>
                        <th>DATA</th>
                        <th>HORA</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><input type="date" name="data_abertura" id="data_abertura" value="<?= html_escape(isset($registro['data_abertura']) ? $registro['data_abertura'] : '') ?>"></td>
                        <td><input type="time" name="hora_abertura" id="hora_abertura" value="<?= html_escape(substr((string) (isset($registro['hora_abertura']) ? $registro['hora_abertura'] : ''), 0, 5)) ?>"></td>
                        <td><input type="date" name="atendimento_data" id="atendimento_data" value="<?= html_escape(_at_valor($atendimento, 'atendimento_data')) ?>"></td>
                        <td><input type="time" name="atendimento_hora" id="atendimento_hora" value="<?= html_escape(_at_valor($atendimento, 'atendimento_hora')) ?>"></td>
                        <td><input type="date" name="solucao_data" id="solucao_data" value="<?= html_escape(_at_valor($atendimento, 'solucao_data')) ?>"></td>
                        <td><input type="time" name="solucao_hora" id="solucao_hora" value="<?= html_escape(_at_valor($atendimento, 'solucao_hora')) ?>"></td>
                        <td><input type="date" name="devolucao_data" id="devolucao_data" value="<?= html_escape(_at_valor($atendimento, 'devolucao_data')) ?>"></td>
                        <td><input type="time" name="devolucao_hora" id="devolucao_hora" value="<?= html_escape(_at_valor($atendimento, 'devolucao_hora')) ?>"></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="form-grid">
            <div class="campo oitavo">
                <label for="local_atendimento">Local de atendimento</label>
                <input type="text" name="local_atendimento" id="local_atendimento" value="<?= html_escape(_at_valor($atendimento, 'local_atendimento')) ?>" maxlength="50">
            </div>
        </div>

        <div class="form-grid">
            <div class="campo quarto">
                <label for="prioridade_codigo">Prioridade</label>
                <select name="prioridade_codigo" id="prioridade_codigo">
                    <option value="">(não informada)</option>
                    <?php foreach ($dominios['prioridade'] as $cod => $nome): ?>
                        <option value="<?= (int) $cod ?>" <?= (string) $cod === _at_valor($atendimento, 'prioridade_codigo') ? 'selected' : '' ?>><?= html_escape($nome) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="campo quarto">
                <label for="tecnico_abertura_id">Técnico que abriu</label>
                <select name="tecnico_abertura_id" id="tecnico_abertura_id"><?= _at_tecnico($atendimento, 'tecnico_abertura_id', $tecnicos) ?></select>
            </div>
            <div class="campo quarto">
                <label for="tecnico_atendimento_id">Técnico do atendimento</label>
                <select name="tecnico_atendimento_id" id="tecnico_atendimento_id"><?= _at_tecnico($atendimento, 'tecnico_atendimento_id', $tecnicos) ?></select>
            </div>
            <div class="campo quarto">
                <label for="tecnico_conclusao_id">Técnico que concluiu</label>
                <select name="tecnico_conclusao_id" id="tecnico_conclusao_id"><?= _at_tecnico($atendimento, 'tecnico_conclusao_id', $tecnicos) ?></select>
            </div>
        </div>

        <div class="form-grid">
            <div class="campo quarto">
                <label for="solicitante">Solicitante</label>
                <input type="text" name="solicitante" id="solicitante" value="<?= html_escape(_at_valor($atendimento, 'solicitante')) ?>" maxlength="50">
            </div>
            <div class="campo quarto">
                <label for="fone_solicitante">Fone do solicitante</label>
                <input type="text" name="fone_solicitante" id="fone_solicitante" value="<?= html_escape(_at_valor($atendimento, 'fone_solicitante')) ?>" maxlength="30">
            </div>
            <div class="campo quarto">
                <label for="contato">Contato</label>
                <input type="text" name="contato" id="contato" value="<?= html_escape(_at_valor($atendimento, 'contato')) ?>" maxlength="50">
            </div>
            <div class="campo quarto">
                <label for="fone_contato">Fone do contato</label>
                <input type="text" name="fone_contato" id="fone_contato" value="<?= html_escape(_at_valor($atendimento, 'fone_contato')) ?>" maxlength="30">
            </div>
            <div class="campo quarto">
                <label for="responsavel_entrega">Responsável pela entrega</label>
                <input type="text" name="responsavel_entrega" id="responsavel_entrega" value="<?= html_escape(_at_valor($atendimento, 'responsavel_entrega')) ?>" maxlength="50">
            </div>
            <div class="campo quarto">
                <label for="responsavel_recebimento">Responsável pelo recebimento</label>
                <select name="responsavel_recebimento" id="responsavel_recebimento"><?= _at_tecnico($atendimento, 'responsavel_recebimento', $tecnicos) ?></select>
            </div>
            <div class="campo quarto">
                <label for="quem_devolveu">Quem devolveu</label>
                <select name="quem_devolveu" id="quem_devolveu"><?= _at_tecnico($atendimento, 'quem_devolveu', $tecnicos) ?></select>
            </div>
            <div class="campo quarto">
                <label for="quem_recebeu">Quem recebeu</label>
                <input type="text" name="quem_recebeu" id="quem_recebeu" value="<?= html_escape(_at_valor($atendimento, 'quem_recebeu')) ?>" maxlength="50">
            </div>
        </div>

        <div class="form-acoes">
            <button type="submit" class="botao sucesso">Salvar Atendimento</button>
            <button type="button" class="botao secundario" data-cancelar-form>Cancelar</button>
            <?php if ( ! $concluido && ! empty($atendimento)): ?>
                <button type="submit" class="botao perigo" form="form-excluir-atendimento"
                        data-confirmar-exclusao="Confirma Exclusão do Atendimento?">Excluir Atendimento</button>
            <?php endif; ?>
        </div>

    <?= form_close() ?>

    <?php if ( ! $concluido): ?>
        <?= form_open('chamados/excluir_atendimento/' . $registro['numero'], array('id' => 'form-excluir-atendimento', 'class' => 'inline')) ?>
        <?= form_close() ?>
    <?php endif; ?>
</div>
