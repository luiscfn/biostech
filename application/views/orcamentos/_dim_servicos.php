<div class="painel-corpo">
    <?php if ($pode_editar): ?>
        <div class="bloco-inclusao">
            <h4 class="secao-titulo" id="dim-servico-titulo">Incluir serviço</h4>

            <?= form_open('orcamentos/dim_adicionar_servico/' . $registro['numero'], array('id' => 'form-dim-servico')) ?>
                <div class="form-grid">
                    <div class="campo" style="grid-column:span 8">
                        <label for="dim_servico_descricao">Descrição do serviço</label>
                        <input type="text" name="descricao" id="dim_servico_descricao" maxlength="200" required>
                    </div>
                    <div class="campo terco">
                        <label class="check">
                            <input type="checkbox" name="concluido" id="dim_servico_concluido" value="S"> Concluído
                        </label>
                    </div>
                    <div class="campo terco" style="align-self:end">
                        <div style="display:flex; gap:8px; align-items:center;">
                            <button type="submit" class="botao sucesso" id="dim-servico-submit">Incluir Serviço</button>
                            <button type="button" class="botao secundario" id="dim-servico-cancelar">Cancelar</button>
                        </div>
                    </div>
                </div>
            <?= form_close() ?>
        </div>
    <?php endif; ?>

    <div class="tabela-wrap tabela-rolagem servicos-rolagem">
        <table class="tabela tabela-servicos">
            <thead>
                <tr>
                    <th class="num" style="width:60px">Item</th>
                    <th>Serviço a Executar</th>
                    <th class="centro" style="width:100px">Concluído</th>
                    <?php if ($pode_editar): ?>
                        <th class="centro" style="width:160px">Ações</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($servicos)): ?>
                    <tr><td colspan="<?= $pode_editar ? 4 : 3 ?>" class="vazio">Nenhum serviço cadastrado.</td></tr>
                <?php else: ?>
                    <?php foreach ($servicos as $servico): ?>
                        <tr>
                            <td class="num"><?= (int) $servico['numero_item'] ?></td>
                            <td><?= html_escape($servico['descricao']) ?></td>
                            <td class="centro">
                                <?= bd_bool($servico['concluido']) ? '<span class="badge ok">Sim</span>' : '<span class="badge off">Nao</span>' ?>
                            </td>
                            <?php if ($pode_editar): ?>
                                <td class="centro">
                                    <div class="acoes-linha">
                                        <button type="button"
                                                class="botao sucesso pequeno js-editar-dim-servico"
                                                data-id="<?= (int) $servico['id'] ?>"
                                                data-descricao="<?= html_escape($servico['descricao']) ?>"
                                                data-concluido="<?= bd_bool($servico['concluido']) ? 'S' : 'N' ?>"
                                                data-action="<?= site_url('orcamentos/dim_atualizar_servico/' . $registro['numero'] . '/' . $servico['id']) ?>">
                                            Editar
                                        </button>

                                        <?= form_open('orcamentos/dim_excluir_servico/' . $registro['numero'] . '/' . $servico['id'], array('class' => 'inline')) ?>
                                            <button type="submit" class="botao perigo pequeno" data-confirmar-exclusao="Confirma Exclusão do Registro Serviço <?= (int) $servico['id'] ?> do Dimensionamento <?= (int) $registro['numero'] ?>?">Excluir</button>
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
    var form = document.getElementById('form-dim-servico');
    if (!form) return;
    var acaoIncluir = form.getAttribute('action');
    var titulo = document.getElementById('dim-servico-titulo');
    var descricao = document.getElementById('dim_servico_descricao');
    var concluido = document.getElementById('dim_servico_concluido');
    var submit = document.getElementById('dim-servico-submit');
    var cancelar = document.getElementById('dim-servico-cancelar');

    function modoIncluir() {
        form.reset();
        form.setAttribute('action', acaoIncluir);
        titulo.textContent = 'Incluir serviço';
        descricao.value = '';
        concluido.checked = false;
        submit.textContent = 'Incluir Serviço';
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.js-editar-dim-servico');
        if (!btn) return;
        form.setAttribute('action', btn.getAttribute('data-action'));
        titulo.textContent = 'Editar serviço';
        descricao.value = btn.getAttribute('data-descricao') || '';
        concluido.checked = btn.getAttribute('data-concluido') === 'S';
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

