<?php
$encerrado = bd_bool($registro['encerrado']);
$concluido = $encerrado || in_array((int) $registro['status_codigo'], array(4, 5), TRUE);
?>
<div class="painel-corpo">
    <?php if ( ! $encerrado): ?>
        <div class="bloco-inclusao">
            <h4 class="secao-titulo" id="titulo-form-servico-chamado">Incluir serviço</h4>

            <?= form_open('chamados/servicos/' . $registro['numero'], array(
                'id'              => 'form-servico-chamado',
                'data-confirmacao' => 'Confirma Inclusão do Registro?',
            )) ?>
                <div class="form-grid">
                    <div class="campo oitavo">
                        <label for="servico_descricao">Descrição do serviço</label>
                        <textarea name="descricao" id="servico_descricao" class="textarea-compacta" required></textarea>
                    </div>
                    <div class="campo quarto">
                        <label class="check">
                            <input type="checkbox" name="concluido" id="servico_concluido" value="1"> Concluído
                        </label>
                    </div>
                </div>

                <div class="form-acoes">
                    <button type="submit" class="botao sucesso" id="servico-chamado-submit">Incluir Serviço</button>
                    <button type="button" class="botao secundario" id="servico-chamado-cancelar">Cancelar</button>
                </div>
            <?= form_close() ?>
        </div>

        <hr class="divisor">
    <?php endif; ?>

    <h4 class="secao-titulo">Serviços</h4>

    <div class="tabela-wrap">
        <table class="tabela">
            <thead>
                <tr>
                    <th style="width:55px" class="num">Item</th>
                    <th>Descrição</th>
                    <th style="width:95px">Tipo</th>
                    <th class="centro" style="width:100px">Situação</th>
                    <th class="centro" style="width:170px">Ação</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($servicos)): ?>
                    <tr><td colspan="5" class="vazio">Nenhum serviço cadastrado.</td></tr>
                <?php else: ?>
                    <?php foreach ($servicos as $s): ?>
                        <?php
                        $rotulo = array('previsto' => 'Previsto', 'executado' => 'Executado', 'avulso' => 'Avulso');
                        $classe = array('previsto' => 'alerta', 'executado' => 'ok', 'avulso' => 'info');
                        ?>
                        <tr>
                            <td class="num"><?= (int) $s['numero_item'] ?></td>
                            <td class="texto-longo"><?= nl2br(html_escape($s['descricao'])) ?></td>
                            <td>
                                <span class="badge <?= $classe[$s['tipo']] ?>"><?= $rotulo[$s['tipo']] ?></span>
                            </td>
                            <td class="centro">
                                <?= bd_bool($s['concluido']) ? '<span class="badge ok">concluido</span>' : '<span class="badge off">pendente</span>' ?>
                            </td>
                            <td class="centro">
                                <?php if ( ! $encerrado): ?>
                                    <div class="acoes-linha">
                                        <button type="button"
                                                class="botao sucesso pequeno js-editar-servico-chamado"
                                                data-id="<?= (int) $s['id'] ?>"
                                                data-descricao="<?= html_escape($s['descricao']) ?>"
                                                data-concluido="<?= bd_bool($s['concluido']) ? '1' : '0' ?>"
                                                data-action="<?= site_url('chamados/alterar_servico/' . $registro['numero'] . '/' . $s['id']) ?>">
                                            Editar
                                        </button>

                                        <?php if ($s['tipo'] === 'previsto'): ?>
                                            <?= form_open('chamados/concluir_servico/' . $registro['numero'] . '/' . $s['id'], array('class' => 'inline', 'data-confirmar-exclusao' => 'Marcar este serviço como executado?')) ?>
                                                <button type="submit" class="botao secundario pequeno">Concluir</button>
                                            <?= form_close() ?>
                                        <?php endif; ?>

                                        <?php if ( ! $concluido): ?>
                                            <?= form_open('chamados/excluir_servico/' . $registro['numero'] . '/' . $s['id'], array('class' => 'inline')) ?>
                                                <button type="submit" class="botao perigo pequeno"
                                                        data-confirmar-exclusao="Confirma exclusão do serviço?">Excluir</button>
                                            <?= form_close() ?>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ( ! $encerrado): ?>
<script>
(function () {
    var form = document.getElementById('form-servico-chamado');
    if (!form) return;

    var acaoIncluir = form.getAttribute('action');
    var titulo = document.getElementById('titulo-form-servico-chamado');
    var descricao = document.getElementById('servico_descricao');
    var concluido = document.getElementById('servico_concluido');
    var submit = document.getElementById('servico-chamado-submit');
    var cancelar = document.getElementById('servico-chamado-cancelar');

    function modoIncluir() {
        form.setAttribute('action', acaoIncluir);
        form.setAttribute('data-confirmacao', 'Confirma Inclusão do Registro?');
        titulo.textContent = 'Incluir serviço';
        descricao.value = '';
        concluido.checked = false;
        submit.textContent = 'Incluir Serviço';
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.js-editar-servico-chamado');
        if (!btn) return;

        form.setAttribute('action', btn.getAttribute('data-action'));
        form.setAttribute('data-confirmacao', 'Confirma Alteração do Registro?');
        titulo.textContent = 'Editar serviço';
        descricao.value = btn.getAttribute('data-descricao') || '';
        concluido.checked = btn.getAttribute('data-concluido') === '1';
        submit.textContent = 'Salvar Alterações';
        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        descricao.focus();
    });

    cancelar.addEventListener('click', modoIncluir);
})();
</script>
<?php endif; ?>
