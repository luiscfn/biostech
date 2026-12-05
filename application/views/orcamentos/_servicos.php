<div class="painel-corpo">
    <div class="tabela-wrap">
        <table class="tabela">
            <thead>
                <tr>
                    <th class="num" style="width:55px">Item</th>
                    <th>Servico a executar</th>
                    <th class="centro" style="width:100px">Concluido</th>
                    <?php if ($pode_editar): ?>
                        <th class="centro" style="width:175px">Acoes</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($servicos)): ?>
                    <tr><td colspan="<?= $pode_editar ? 4 : 3 ?>" class="vazio">Nenhum servico cadastrado.</td></tr>
                <?php else: ?>
                    <?php foreach ($servicos as $servico): ?>
                        <?php $form_id = 'servico-' . (int) $servico['id']; ?>
                        <tr>
                            <td class="num"><?= (int) $servico['numero_item'] ?></td>
                            <td>
                                <?php if ($pode_editar): ?>
                                    <input type="text" name="descricao" form="<?= $form_id ?>"
                                           value="<?= html_escape($servico['descricao']) ?>" maxlength="200"
                                           style="width:100%">
                                <?php else: ?>
                                    <?= html_escape($servico['descricao']) ?>
                                <?php endif; ?>
                            </td>
                            <td class="centro">
                                <?php if ($pode_editar): ?>
                                    <input type="checkbox" name="concluido" value="S" form="<?= $form_id ?>"
                                        <?= bd_bool($servico['concluido']) ? 'checked' : '' ?>>
                                <?php else: ?>
                                    <?= bd_bool($servico['concluido']) ? '<span class="badge ok">Sim</span>' : '<span class="badge off">Nao</span>' ?>
                                <?php endif; ?>
                            </td>
                            <?php if ($pode_editar): ?>
                                <td class="centro">
                                    <div class="acoes-tabela">
                                        <?= form_open('orcamentos/atualizar_servico/' . $registro['numero'] . '/' . $servico['id'],
                                            array('id' => $form_id)) ?>
                                            <button type="submit" class="botao secundario pequeno">Salvar</button>
                                        <?= form_close() ?>

                                        <?= form_open('orcamentos/excluir_servico/' . $registro['numero'] . '/' . $servico['id'], array('class' => 'inline')) ?>
                                            <button type="submit" class="botao perigo pequeno" data-confirmar-exclusao="Confirma Exclusão do Registro Serviço <?= (int) $servico['id'] ?> do Orçamento <?= (int) $registro['numero'] ?>?">Excluir</button>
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

    <?php if ($pode_editar): ?>
        <hr class="divisor">
        <h4 class="secao-titulo">Incluir servico a executar</h4>

        <?= form_open('orcamentos/adicionar_servico/' . $registro['numero']) ?>
            <div class="form-grid">
                <div class="campo" style="grid-column:span 8">
                    <label for="servico_descricao">Descricao do servico</label>
                    <input type="text" name="descricao" id="servico_descricao" maxlength="200" required>
                </div>
                <div class="campo terco">
                    <label class="check">
                        <input type="checkbox" name="concluido" value="S"> Concluido
                    </label>
                </div>
                <div class="campo terco" style="align-self:end">
                    <button type="submit" class="botao">Incluir Serviço</button>
                </div>
            </div>
        <?= form_close() ?>
    <?php endif; ?>
</div>
