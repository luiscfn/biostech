<div class="painel-corpo">
    <?php if ($pode_editar): ?>
        <h4 class="secao-titulo" id="titulo-form-servico">Incluir serviço a executar</h4>

        <?= form_open('orcamentos/adicionar_servico/' . $registro['numero'], array('id' => 'form-servico-exec')) ?>
            <input type="hidden" name="servico_id" id="servico_id" value="">
            <div class="form-grid">
                <div class="campo" style="grid-column:span 8">
                    <label for="servico_descricao">Descrição do serviço</label>
                    <input type="text" name="descricao" id="servico_descricao" maxlength="200" required>
                </div>
                <div class="campo terco">
                    <label class="check">
                        <input type="checkbox" name="concluido" value="S" id="servico_concluido"> Concluído
                    </label>
                </div>
                <div class="campo terco" style="align-self:end; display:flex; gap:8px; flex-wrap:wrap;">
                    <button type="submit" class="botao sucesso" id="btn-submit-servico">Incluir Serviço</button>
                    <button type="button" class="botao secundario" id="btn-cancelar-edicao-servico" style="display:none;">Cancelar</button>
                </div>
            </div>
        <?= form_close() ?>

        <hr class="divisor">
    <?php endif; ?>

    <div class="tabela-wrap tabela-rolagem">
        <table class="tabela">
            <thead>
                <tr>
                    <th class="num" style="width:55px">Item</th>
                    <th>Serviço a executar</th>
                    <th class="centro" style="width:100px">Concluído</th>
                    <?php if ($pode_editar): ?>
                        <th class="centro" style="width:175px">Ações</th>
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
                                    <div class="acoes-tabela">
                                        <button type="button" class="botao secundario pequeno btn-editar-servico"
                                            data-id="<?= (int) $servico['id'] ?>"
                                            data-descricao="<?= html_escape($servico['descricao'], ENT_QUOTES) ?>"
                                            data-concluido="<?= bd_bool($servico['concluido']) ? '1' : '0' ?>">Editar</button>

                                        <?= form_open('orcamentos/excluir_servico/' . $registro['numero'] . '/' . $servico['id'], array('class' => 'inline form-excluir-servico')) ?>
                                            <?php if ( ! bd_bool($servico['em_uso'])): ?>
                                                <button type="submit" class="botao perigo pequeno btn-excluir-servico">Excluir</button>
                                            <?php else: ?>
                                                <button type="button" class="botao perigo pequeno" disabled
                                                    title="Não é possível excluir: o serviço já existe no chamado/OS vinculado.">Excluir</button>
                                            <?php endif; ?>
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

<script>
(function () {
    // Mostra 7 servicos por vez; o restante fica na rolagem vertical.
    var VISIVEIS = 7;
    var wrap = document.querySelector('.tabela-rolagem');
    if ( ! wrap) { return; }

    var linhas = wrap.querySelectorAll('tbody tr');
    if (linhas.length <= VISIVEIS) { return; }

    function ajustar() {
        wrap.style.maxHeight = '';

        var topo   = wrap.getBoundingClientRect().top;
        var fim    = linhas[VISIVEIS - 1].getBoundingClientRect().bottom;
        var rodape = wrap.querySelector('tfoot');
        var alturaRodape = rodape ? rodape.getBoundingClientRect().height : 0;

        wrap.style.maxHeight = Math.ceil(fim - topo + alturaRodape + 1) + 'px';
    }

    ajustar();
    window.addEventListener('load', ajustar);
})();
</script>