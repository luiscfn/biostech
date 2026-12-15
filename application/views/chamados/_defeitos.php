<?php $encerrado = bd_bool($registro['encerrado']); ?>
<div class="painel-corpo">
    <?= form_open('chamados/defeitos/' . $registro['numero'], array('data-confirmacao' => 'Confirma Inclusão/Alteração do Registro?')) ?>

        <div class="form-grid">
            <div class="campo">
                <label for="defeito_relatado">Defeito relatado</label>
                <textarea name="defeito_relatado" id="defeito_relatado" <?= $encerrado ? 'disabled' : '' ?>><?= html_escape((string) $registro['defeito_relatado']) ?></textarea>
            </div>

            <div class="campo">
                <label for="defeito_constatado">Defeito constatado</label>
                <textarea name="defeito_constatado" id="defeito_constatado" <?= $encerrado ? 'disabled' : '' ?>><?= html_escape((string) $registro['defeito_constatado']) ?></textarea>
            </div>

            <div class="campo">
                <label for="servico_executado">Serviço executado</label>
                <textarea name="servico_executado" id="servico_executado" <?= $encerrado ? 'disabled' : '' ?>><?= html_escape((string) $registro['servico_executado']) ?></textarea>
            </div>

            <div class="campo">
                <label for="observacao">Observações</label>
                <textarea name="observacao" id="observacao" <?= $encerrado ? 'disabled' : '' ?>><?= html_escape((string) $registro['observacao']) ?></textarea>
            </div>
        </div>

        <?php if ( ! $encerrado): ?>
            <div class="form-acoes">
                <button type="submit" class="botao">Salvar Defeitos</button>
                <button type="button" class="botao secundario" data-cancelar-form>Cancelar</button>
            </div>
        <?php endif; ?>

    <?= form_close() ?>
</div>
