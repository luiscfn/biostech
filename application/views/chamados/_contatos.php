<?php
$encerrado = bd_bool($registro['encerrado']);
$concluido = $encerrado || in_array((int) $registro['status_codigo'], array(4, 5), TRUE);
?>

<div class="painel-corpo">
    <?php if ( ! $encerrado): ?>
        <div class="bloco-inclusao">
            <h4 class="secao-titulo" id="titulo-form-contato">Registrar contato</h4>

            <?= form_open('chamados/contatos/' . $registro['numero'], array(
                'id'               => 'form-contato-chamado',
                'data-confirmacao' => 'Confirma Inclusão do Registro?',
                'novalidate'       => 'novalidate',
            )) ?>
                <div class="form-grid">
                    <div class="campo curto">
                        <label for="data_movimento">Data *</label>
                        <input type="date" name="data_movimento" id="data_movimento" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="campo curto">
                        <label for="hora_movimento">Hora *</label>
                        <input type="time" name="hora_movimento" id="hora_movimento" value="<?= date('H:i') ?>">
                    </div>
                    <div class="campo terco">
                        <label for="contato">Pessoa contatada</label>
                        <input type="text" name="contato" id="contato" maxlength="50">
                    </div>
                    <div class="campo curto">
                        <label for="proximo_contato_data">Próximo contato - data</label>
                        <input type="date" name="proximo_contato_data" id="proximo_contato_data">
                    </div>
                    <div class="campo curto">
                        <label for="proximo_contato_hora">Próximo contato - hora</label>
                        <input type="time" name="proximo_contato_hora" id="proximo_contato_hora">
                    </div>
                    <div class="campo oitavo">
                        <label for="descricao">Descrição *</label>
                        <textarea name="descricao" id="descricao" class="contato-descricao" rows="1" required></textarea>
                    </div>
                    <div class="campo terco">
                        <label class="check"><input type="checkbox" name="concluido" id="contato_concluido" value="1"> Contato concluído</label>
                    </div>
                </div>

                <div class="form-acoes">
                    <button type="submit" class="botao sucesso" id="contato-submit">Salvar Contato</button>
                    <button type="button" class="botao secundario" id="contato-cancelar" data-cancelar-form>Cancelar</button>
                </div>
            <?= form_close() ?>
        </div>

        <hr class="divisor">
    <?php endif; ?>

    <h4 class="secao-titulo">Contatos e follow-up</h4>

    <div class="tabela-wrap">
        <table class="tabela">
            <thead>
                <tr>
                    <th style="width:95px">Data</th>
                    <th style="width:70px">Hora</th>
                    <th>Descrição</th>
                    <th style="width:140px">Contato</th>
                    <th style="width:130px">Responsável</th>
                    <th style="width:150px">Próximo contato</th>
                    <th class="centro" style="width:90px">Concluído</th>
                    <th class="centro" style="width:170px">Ação</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($contatos)): ?>
                    <tr><td colspan="8" class="vazio">Nenhum contato registrado.</td></tr>
                <?php else: ?>
                    <?php foreach ($contatos as $c): ?>
                        <tr>
                            <td><?= data_br($c['data_movimento']) ?></td>
                            <td><?= html_escape(substr((string) $c['hora_movimento'], 0, 5)) ?></td>
                            <td class="texto-longo"><?= nl2br(html_escape($c['descricao'])) ?></td>
                            <td><?= html_escape($c['contato'] ? $c['contato'] : '') ?></td>
                            <td><?= html_escape($c['responsavel_nome'] ? $c['responsavel_nome'] : '') ?></td>
                            <td>
                                <?php if ( ! empty($c['proximo_contato_data'])): ?>
                                    <?= data_br($c['proximo_contato_data']) ?>
                                    <?= $c['proximo_contato_hora'] ? ' ' . html_escape(substr((string) $c['proximo_contato_hora'], 0, 5)) : '' ?>
                                <?php else: ?>

                                <?php endif; ?>
                            </td>
                            <td class="centro">
                                <?= bd_bool($c['concluido']) ? '<span class="badge ok">Sim</span>' : '<span class="badge alerta">Nao</span>' ?>
                            </td>
                            <td class="centro">
                                <?php if ( ! $concluido): ?>
                                    <div class="acoes-linha">
                                        <button type="button"
                                                class="botao sucesso pequeno js-editar-contato-chamado"
                                                data-data="<?= html_escape($c['data_movimento']) ?>"
                                                data-hora="<?= html_escape(substr((string) $c['hora_movimento'], 0, 5)) ?>"
                                                data-contato="<?= html_escape((string) $c['contato']) ?>"
                                                data-proximo-data="<?= html_escape((string) $c['proximo_contato_data']) ?>"
                                                data-proximo-hora="<?= html_escape(substr((string) $c['proximo_contato_hora'], 0, 5)) ?>"
                                                data-descricao="<?= html_escape($c['descricao']) ?>"
                                                data-concluido="<?= bd_bool($c['concluido']) ? '1' : '0' ?>"
                                                data-action="<?= site_url('chamados/alterar_contato/' . $registro['numero'] . '/' . $c['id']) ?>">
                                            Editar
                                        </button>

                                        <?= form_open('chamados/excluir_contato/' . $registro['numero'] . '/' . $c['id'], array('class' => 'inline')) ?>
                                            <button type="submit" class="botao perigo pequeno"
                                                    data-confirmar-exclusao="Confirma Exclusão do Contato?">Excluir</button>
                                        <?= form_close() ?>
                                    </div>
                                <?php else: ?>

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
    var form = document.getElementById('form-contato-chamado');
    if (!form) { return; }

    var acaoIncluir = form.getAttribute('action');
    var titulo = document.getElementById('titulo-form-contato');
    var data = document.getElementById('data_movimento');
    var hora = document.getElementById('hora_movimento');
    var contato = document.getElementById('contato');
    var proximoData = document.getElementById('proximo_contato_data');
    var proximoHora = document.getElementById('proximo_contato_hora');
    var descricao = document.getElementById('descricao');
    var concluido = document.getElementById('contato_concluido');
    var submit = document.getElementById('contato-submit');
    var cancelar = document.getElementById('contato-cancelar');

    form.validarObrigatorios = function () {
        var faltando = [];
        if (data.value.trim() === '') { faltando.push('Data *'); }
        if (hora.value.trim() === '') { faltando.push('Hora *'); }
        if (contato.value.trim() === '') { faltando.push('Pessoa contatada'); }
        if (descricao.value.trim() === '') { faltando.push('Descrição *'); }

        if (faltando.length > 0) {
            if (typeof window.chamadoAvisarCamposObrigatorios === 'function') {
                window.chamadoAvisarCamposObrigatorios(faltando);
            } else {
                window.alert('Preencha os campos obrigatórios:\n- ' + faltando.join('\n- '));
            }
            return false;
        }
        return true;
    };

    function modoIncluir() {
        form.setAttribute('action', acaoIncluir);
        form.setAttribute('data-confirmacao', 'Confirma Inclusão do Registro?');
        titulo.textContent = 'Registrar contato';
        data.value = '<?= date('Y-m-d') ?>';
        hora.value = '<?= date('H:i') ?>';
        contato.value = '';
        proximoData.value = '';
        proximoHora.value = '';
        descricao.value = '';
        concluido.checked = false;
        submit.textContent = 'Salvar Contato';
        submit.classList.add('sucesso');
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.js-editar-contato-chamado');
        if (!btn) { return; }

        form.setAttribute('action', btn.getAttribute('data-action'));
        form.setAttribute('data-confirmacao', 'Confirma Alteração do Registro?');
        titulo.textContent = 'Editar contato';
        data.value = btn.getAttribute('data-data') || '';
        hora.value = btn.getAttribute('data-hora') || '';
        contato.value = btn.getAttribute('data-contato') || '';
        proximoData.value = btn.getAttribute('data-proximo-data') || '';
        proximoHora.value = btn.getAttribute('data-proximo-hora') || '';
        descricao.value = btn.getAttribute('data-descricao') || '';
        concluido.checked = btn.getAttribute('data-concluido') === '1';
        submit.textContent = 'Salvar Alterações';
        submit.classList.add('sucesso');

        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        descricao.focus();
    });

    if (cancelar) {
        cancelar.addEventListener('click', modoIncluir);
    }
})();
</script>
<?php endif; ?>
