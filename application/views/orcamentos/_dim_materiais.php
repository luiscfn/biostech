<div class="painel-corpo">
    <?php if ($pode_editar): ?>
        <div class="bloco-inclusao">
            <h4 class="secao-titulo" id="dim-material-titulo">Incluir material</h4>

            <?= form_open('orcamentos/dim_adicionar_material/' . $registro['numero'], array('id' => 'form-dim-material')) ?>
                <div class="form-grid">
                    <div class="campo" style="grid-column:span 8">
                        <label for="dim_material_descricao">Descrição do material</label>
                        <input type="text" name="descricao" id="dim_material_descricao" maxlength="200" required>
                    </div>
                    <div class="campo" style="grid-column:span 2">
                        <label for="dim_material_quantidade">Quantidade</label>
                        <input type="number" name="quantidade" id="dim_material_quantidade" step="0.01" min="0" value="1" required>
                    </div>
                    <div class="campo" style="grid-column:span 2;align-self:end">
                        <div style="display:flex; gap:8px; align-items:center;">
                            <button type="submit" class="botao sucesso" id="dim-material-submit">Incluir Material</button>
                            <button type="button" class="botao secundario" id="dim-material-cancelar">Cancelar</button>
                        </div>
                    </div>
                </div>
            <?= form_close() ?>
        </div>
    <?php endif; ?>

    <div class="tabela-wrap tabela-rolagem materiais-rolagem">
        <table class="tabela tabela-materiais">
            <thead>
                <tr>
                    <th class="num" style="width:60px">Item</th>
                    <th>Material Necessário</th>
                    <th class="num" style="width:140px">Quantidade</th>
                    <?php if ($pode_editar): ?>
                        <th class="centro" style="width:160px">Ações</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($materiais)): ?>
                    <tr><td colspan="<?= $pode_editar ? 4 : 3 ?>" class="vazio">Nenhum material cadastrado.</td></tr>
                <?php else: ?>
                    <?php foreach ($materiais as $material): ?>
                        <tr>
                            <td class="num"><?= (int) $material['numero_item'] ?></td>
                            <td><?= html_escape($material['descricao']) ?></td>
                            <td class="num"><?= numero_br($material['quantidade'], 2) ?></td>
                            <?php if ($pode_editar): ?>
                                <td class="centro">
                                    <div class="acoes-linha">
                                        <button type="button"
                                                class="botao sucesso pequeno js-editar-dim-material"
                                                data-id="<?= (int) $material['id'] ?>"
                                                data-descricao="<?= html_escape($material['descricao']) ?>"
                                                data-quantidade="<?= html_escape($material['quantidade']) ?>"
                                                data-action="<?= site_url('orcamentos/dim_atualizar_material/' . $registro['numero'] . '/' . $material['id']) ?>">
                                            Editar
                                        </button>

                                        <?= form_open('orcamentos/dim_excluir_material/' . $registro['numero'] . '/' . $material['id'], array('class' => 'inline')) ?>
                                            <button type="submit" class="botao perigo pequeno" data-confirmar-exclusao="Confirma Exclusão do Registro Material <?= (int) $material['id'] ?> do Dimensionamento <?= (int) $registro['numero'] ?>?">Excluir</button>
                                        <?= form_close() ?>
                                    </div>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($pode_editar): ?>
<script>
(function () {
    var form = document.getElementById('form-dim-material');
    if (!form) return;
    var acaoIncluir = form.getAttribute('action');
    var titulo = document.getElementById('dim-material-titulo');
    var descricao = document.getElementById('dim_material_descricao');
    var quantidade = document.getElementById('dim_material_quantidade');
    var submit = document.getElementById('dim-material-submit');
    var cancelar = document.getElementById('dim-material-cancelar');

    function modoIncluir() {
        form.setAttribute('action', acaoIncluir);
        titulo.textContent = 'Incluir material';
        descricao.value = '';
        quantidade.value = '1';
        submit.textContent = 'Incluir Material';
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.js-editar-dim-material');
        if (!btn) return;
        form.setAttribute('action', btn.getAttribute('data-action'));
        titulo.textContent = 'Editar material';
        descricao.value = btn.getAttribute('data-descricao') || '';
        quantidade.value = btn.getAttribute('data-quantidade') || '1';
        submit.textContent = 'Salvar Alterações';
        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        descricao.focus();
    });

    cancelar.addEventListener('click', modoIncluir);

    function confirmar(mensagem, callback) {
        if (typeof window.confirmarSistema === 'function') {
            window.confirmarSistema(mensagem, callback);
            return;
        }
        if (window.confirm(mensagem)) {
            callback();
        }
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!form.reportValidity()) return;
        var editando = form.getAttribute('action') !== acaoIncluir;
        var msg = editando ? 'Confirma Alteração do Registro?' : 'Confirma Inclusão do Registro?';
        confirmar(msg, function () { form.submit(); });
    });
})();
</script>
<?php endif; ?>

