<?php
$encerrado = bd_bool($registro['encerrado']);
$concluido = $encerrado || in_array((int) $registro['status_codigo'], array(4, 5), TRUE);
$usuario_nome = isset($usuario_logado['nome'])
    ? $usuario_logado['nome']
    : (isset($usuario_logado['login']) ? $usuario_logado['login'] : '');
?>
<div class="painel-corpo">
    <?php if ( ! $encerrado): ?>
        <div class="bloco-inclusao">
            <h4 class="secao-titulo" id="titulo-form-intervencao">Nova intervenção</h4>

            <?= form_open('chamados/intervencoes/' . $registro['numero'], array(
                'id'               => 'form-intervencao',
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
                        <label for="usuario_cadastrou">Usuário que cadastrou</label>
                        <input type="text" id="usuario_cadastrou" value="<?= html_escape($usuario_nome) ?>" readonly>
                    </div>
                    <div class="campo terco">
                        <label for="tecnico_executou_id">Técnico que executou o serviço</label>
                        <select name="tecnico_executou_id" id="tecnico_executou_id">
                            <option value="">(não informado)</option>
                            <?php foreach ($tecnicos as $t): ?>
                                <option value="<?= (int) $t['id'] ?>"><?= html_escape($t['nome']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo curto">
                        <label for="hora_inicio">Hora inicial</label>
                        <input type="time" name="hora_inicio" id="hora_inicio">
                    </div>
                    <div class="campo curto">
                        <label for="hora_fim">Hora final</label>
                        <input type="time" name="hora_fim" id="hora_fim">
                    </div>

                    <div class="campo longo">
                        <label for="descricao">Descrição *</label>
                        <textarea name="descricao" id="descricao" class="textarea-linha" rows="1" required></textarea>
                    </div>
                    <div class="campo quarto">
                        <label class="check"><input type="checkbox" name="resolveu" id="resolveu" value="1"> Resolveu o problema?</label>
                    </div>
                </div>

                <div class="form-acoes">
                    <button type="submit" class="botao sucesso" id="intervencao-submit">Salvar Intervenção</button>
                    <button type="button" class="botao secundario" id="intervencao-cancelar">Cancelar</button>
                </div>
            <?= form_close() ?>
        </div>

        <hr class="divisor">
    <?php endif; ?>

    <h4 class="secao-titulo">Intervenções registradas</h4>

    <div class="tabela-wrap">
        <table class="tabela">
            <thead>
                <tr>
                    <th style="width:95px">Data</th>
                    <th style="width:70px">Hora</th>
                    <th>Descrição</th>
                    <th style="width:110px">Início / Fim</th>
                    <th>Técnico</th>
                    <th style="width:150px">Cadastro Intervenção</th>
                    <th class="centro" style="width:90px">Resolveu</th>
                    <th class="centro" style="width:170px">Ação</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($intervencoes)): ?>
                    <tr><td colspan="8" class="vazio">Nenhuma intervenção registrada.</td></tr>
                <?php else: ?>
                    <?php foreach ($intervencoes as $i): ?>
                        <tr>
                            <td><?= data_br($i['data_movimento']) ?></td>
                            <td><?= html_escape(substr((string) $i['hora_movimento'], 0, 5)) ?></td>
                            <td class="texto-longo"><?= nl2br(html_escape($i['descricao'])) ?></td>
                            <td>
                                <?= $i['hora_inicio'] ? html_escape(substr((string) $i['hora_inicio'], 0, 5)) : '' ?>
                                /
                                <?= $i['hora_fim'] ? html_escape(substr((string) $i['hora_fim'], 0, 5)) : '' ?>
                            </td>
                            <td><?= html_escape($i['tecnico_nome'] ? $i['tecnico_nome'] : '') ?></td>
                            <td><?= data_hora_br($i['created_at']) ?></td>
                            <td class="centro">
                                <?php if (bd_bool($i['resolveu'])): ?>
                                    <span class="badge ok">Sim</span>
                                <?php else: ?>
                                    <span class="badge off">Não</span>
                                <?php endif; ?>
                            </td>
                            <td class="centro">
                                <?php if ( ! $concluido): ?>
                                    <div class="acoes-linha">
                                        <button type="button"
                                                class="botao sucesso pequeno js-editar-intervencao"
                                                data-data="<?= html_escape($i['data_movimento']) ?>"
                                                data-hora="<?= html_escape(substr((string) $i['hora_movimento'], 0, 5)) ?>"
                                                data-hora-inicio="<?= html_escape(substr((string) $i['hora_inicio'], 0, 5)) ?>"
                                                data-hora-fim="<?= html_escape(substr((string) $i['hora_fim'], 0, 5)) ?>"
                                                data-cadastrador="<?= html_escape($i['cadastrado_por_nome'] ? $i['cadastrado_por_nome'] : '') ?>"
                                                data-tecnico-executou="<?= (int) $i['tecnico_id'] ?>"
                                                data-descricao="<?= html_escape($i['descricao']) ?>"
                                                data-resolveu="<?= bd_bool($i['resolveu']) ? '1' : '0' ?>"
                                                data-action="<?= site_url('chamados/alterar_intervencao/' . $registro['numero'] . '/' . $i['id']) ?>">
                                            Editar
                                        </button>

                                        <?= form_open('chamados/excluir_intervencao/' . $registro['numero'] . '/' . $i['id'], array('class' => 'inline')) ?>
                                            <button type="submit" class="botao perigo pequeno"
                                                    data-confirmar-exclusao="Confirma exclusão da intervenção?">Excluir</button>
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
    var form = document.getElementById('form-intervencao');
    if (!form) return;

    var acaoIncluir = form.getAttribute('action');
    var titulo = document.getElementById('titulo-form-intervencao');
    var data = document.getElementById('data_movimento');
    var hora = document.getElementById('hora_movimento');
    var usuario = document.getElementById('usuario_cadastrou');
    var executou = document.getElementById('tecnico_executou_id');
    var inicio = document.getElementById('hora_inicio');
    var fim = document.getElementById('hora_fim');
    var descricao = document.getElementById('descricao');
    var resolveu = document.getElementById('resolveu');
    var submit = document.getElementById('intervencao-submit');
    var cancelar = document.getElementById('intervencao-cancelar');
    var usuarioAtual = usuario.value;

    form.validarObrigatorios = function () {
        var faltando = [];
        if (data.value.trim() === '') { faltando.push('Data *'); }
        if (hora.value.trim() === '') { faltando.push('Hora *'); }
        if (usuario.value.trim() === '') { faltando.push('Usuário que cadastrou'); }
        if (executou.value === '') { faltando.push('Técnico que executou o serviço'); }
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
        titulo.textContent = 'Nova intervenção';
        data.value = '<?= date('Y-m-d') ?>';
        hora.value = '<?= date('H:i') ?>';
        usuario.value = usuarioAtual;
        executou.value = '';
        inicio.value = '';
        fim.value = '';
        descricao.value = '';
        resolveu.checked = false;
        submit.textContent = 'Salvar Intervenção';
        submit.classList.add('sucesso');
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.js-editar-intervencao');
        if (!btn) return;

        form.setAttribute('action', btn.getAttribute('data-action'));
        form.setAttribute('data-confirmacao', 'Confirma Alteração do Registro?');
        titulo.textContent = 'Editar intervenção';
        data.value = btn.getAttribute('data-data') || '';
        hora.value = btn.getAttribute('data-hora') || '';
        usuario.value = btn.getAttribute('data-cadastrador') || '';
        executou.value = btn.getAttribute('data-tecnico-executou') || '';
        inicio.value = btn.getAttribute('data-hora-inicio') || '';
        fim.value = btn.getAttribute('data-hora-fim') || '';
        descricao.value = btn.getAttribute('data-descricao') || '';
        resolveu.checked = btn.getAttribute('data-resolveu') === '1';
        submit.textContent = 'Salvar Alterações';
        submit.classList.add('sucesso');

        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        descricao.focus();
    });

    cancelar.addEventListener('click', modoIncluir);
})();
</script>
<?php endif; ?>
