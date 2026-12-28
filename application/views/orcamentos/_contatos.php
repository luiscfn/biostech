<div class="painel-corpo">
    <?php if ($pode_editar): ?>
        <div class="bloco-inclusao">
            <h4 class="secao-titulo destaque" id="titulo-contato">Registrar contato</h4>

            <?= form_open('orcamentos/adicionar_contato/' . $registro['numero'], array('id' => 'form-contato')) ?>
                <input type="hidden" id="contato_id_edicao" value="">
                <div class="form-grid">
                    <div class="campo quarto">
                        <label for="contato_funcionario">Funcionário</label>
                        <select name="funcionario_id" id="contato_funcionario">
                            <option value="">-</option>
                            <?php foreach ($funcionarios as $f): ?>
                                <option value="<?= (int) $f['funcionario_id'] ?>"><?= html_escape($f['nome']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo micro">
                        <label for="contato_data">Data</label>
                        <input type="date" name="data_mov" id="contato_data" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="campo micro">
                        <label for="contato_hora">Hora</label>
                        <input type="time" name="hora_mov" id="contato_hora" value="<?= date('H:i') ?>">
                    </div>
                    <div class="campo terco">
                        <label for="contato_assunto">Assunto</label>
                        <input type="text" name="assunto" id="contato_assunto" maxlength="80">
                    </div>
                    <div class="campo quarto">
                        <label for="contato_proximo">Próximo contato (Data e Hora)</label>
                        <div class="campos-data">
                            <input type="date" name="data_proximo_contato" id="contato_proximo">
                            <input type="time" name="hora_proximo_contato" id="contato_proximo_hora">
                        </div>
                    </div>

                    <div class="campo quarto">
                        <label for="contato_nome">Pessoa de contato</label>
                        <input type="text" name="contato" id="contato_nome" maxlength="50">
                    </div>
                    <div class="campo" style="grid-column: span 9">
                        <label for="contato_descricao">Descrição</label>
                        <textarea name="descricao" id="contato_descricao" class="contato-descricao" rows="1"></textarea>
                    </div>
                </div>

                <div class="form-acoes">
                    <button type="submit" class="botao" id="btn-contato-submit">Registrar Contato</button>
                </div>
            <?= form_close() ?>
        </div>
    <?php endif; ?>

    <div class="tabela-wrap tabela-rolagem" id="tabela-contatos">
        <table class="tabela">
            <thead>
                <tr>
                    <th class="destaque" style="width:95px">Data</th>
                    <th class="destaque" style="width:70px">Hora</th>
                    <th class="destaque" style="width:170px">Assunto</th>
                    <th class="destaque" style="width:160px">Funcionário</th>
                    <th class="destaque" style="width:140px">Contato</th>
                    <th class="destaque">Descrição</th>
                    <th class="destaque" style="width:150px">Próximo contato (Data e Hora)</th>
                    <?php if ($pode_editar): ?>
                        <th class="centro" style="width:130px"></th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($contatos)): ?>
                    <tr><td colspan="<?= $pode_editar ? 8 : 7 ?>" class="vazio">Nenhum contato registrado.</td></tr>
                <?php else: ?>
                    <?php foreach ($contatos as $contato): ?>
                        <?php
                        $contato_id = (int) $contato['id'];
                        $hora_mov   = $contato['hora_mov'] ? substr((string) $contato['hora_mov'], 0, 5) : '';
                        $hora_prox  = $contato['hora_proximo_contato'] ? substr((string) $contato['hora_proximo_contato'], 0, 5) : '';
                        ?>
                        <tr>
                            <td><?= data_br($contato['data_mov']) ?></td>
                            <td><?= $hora_mov ? html_escape($hora_mov) : '-' ?></td>
                            <td><?= html_escape($contato['assunto'] ? $contato['assunto'] : '-') ?></td>
                            <td><?= html_escape($contato['funcionario_nome'] ? $contato['funcionario_nome'] : '-') ?></td>
                            <td><?= html_escape($contato['contato'] ? $contato['contato'] : '-') ?></td>
                            <td><?= nl2br(html_escape($contato['descricao'] ? $contato['descricao'] : '-')) ?></td>
                            <td>
                                <?php if ( ! empty($contato['data_proximo_contato'])): ?>
                                    <?= data_br($contato['data_proximo_contato']) ?>
                                    <?= $hora_prox ? ' as ' . html_escape($hora_prox) : '' ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <?php if ($pode_editar): ?>
                                <td class="centro">
                                    <div class="acoes-tabela">
                                        <button type="button" class="botao secundario pequeno js-editar-contato"
                                            data-id="<?= $contato_id ?>"
                                            data-action="<?= html_escape(site_url('orcamentos/atualizar_contato/' . $registro['numero'] . '/' . $contato_id)) ?>"
                                            data-funcionario="<?= $contato['funcionario_id'] !== null ? (int) $contato['funcionario_id'] : '' ?>"
                                            data-data="<?= html_escape($contato['data_mov']) ?>"
                                            data-hora="<?= html_escape($hora_mov) ?>"
                                            data-assunto="<?= html_escape($contato['assunto']) ?>"
                                            data-proximo="<?= html_escape($contato['data_proximo_contato']) ?>"
                                            data-proximo-hora="<?= html_escape($hora_prox) ?>"
                                            data-contato="<?= html_escape($contato['contato']) ?>"
                                            data-descricao="<?= html_escape($contato['descricao']) ?>">Editar</button>

                                        <?= form_open('orcamentos/excluir_contato/' . $registro['numero'] . '/' . $contato_id, array('class' => 'inline')) ?>
                                            <button type="submit" class="botao perigo pequeno" data-confirmar-exclusao="Confirma Exclusão do Registro Contato <?= $contato_id ?> do Orçamento <?= (int) $registro['numero'] ?>?">Excluir</button>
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
    var form = document.getElementById('form-contato');
    if ( ! form) { return; }

    var titulo = document.getElementById('titulo-contato');
    var inputId = document.getElementById('contato_id_edicao');
    var btnSubmit = document.getElementById('btn-contato-submit');
    var acaoInclusao = form.action;

    var campos = {
        funcionario: document.getElementById('contato_funcionario'),
        data: document.getElementById('contato_data'),
        hora: document.getElementById('contato_hora'),
        assunto: document.getElementById('contato_assunto'),
        proximo: document.getElementById('contato_proximo'),
        proximoHora: document.getElementById('contato_proximo_hora'),
        nome: document.getElementById('contato_nome'),
        descricao: document.getElementById('contato_descricao')
    };

    function confirmar(mensagem, callback) {
        if (typeof window.confirmarSistema === 'function') {
            window.confirmarSistema(mensagem, callback);
            return;
        }

        if (window.confirm(mensagem)) {
            callback();
        }
    }

    var botoesEditar = document.querySelectorAll('.js-editar-contato');

    for (var i = 0; i < botoesEditar.length; i++) {
        (function (botao) {
            botao.addEventListener('click', function () {
                if (inputId) { inputId.value = botao.getAttribute('data-id') || ''; }
                if (campos.funcionario) { campos.funcionario.value = botao.getAttribute('data-funcionario') || ''; }
                if (campos.data) { campos.data.value = botao.getAttribute('data-data') || ''; }
                if (campos.hora) { campos.hora.value = botao.getAttribute('data-hora') || ''; }
                if (campos.assunto) { campos.assunto.value = botao.getAttribute('data-assunto') || ''; }
                if (campos.proximo) { campos.proximo.value = botao.getAttribute('data-proximo') || ''; }
                if (campos.proximoHora) { campos.proximoHora.value = botao.getAttribute('data-proximo-hora') || ''; }
                if (campos.nome) { campos.nome.value = botao.getAttribute('data-contato') || ''; }
                if (campos.descricao) { campos.descricao.value = botao.getAttribute('data-descricao') || ''; }

                form.action = botao.getAttribute('data-action') || acaoInclusao;
                if (titulo) { titulo.textContent = 'Alterar contato'; }
                if (btnSubmit) { btnSubmit.textContent = 'Alterar Contato'; btnSubmit.classList.add('sucesso'); }

                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
                if (campos.assunto) { campos.assunto.focus(); }
            });
        })(botoesEditar[i]);
    }

    form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        confirmar('Confirma Registro do Contato?', function () { form.submit(); });
    });

    // Mantem a tabela com 6 contatos visiveis e o restante na rolagem vertical.
    var wrap = document.getElementById('tabela-contatos');
    if ( ! wrap) { return; }

    var linhas = wrap.querySelectorAll('tbody tr');
    var visiveis = 6;
    if ( ! linhas.length || linhas.length <= visiveis) { return; }

    function ajustar() {
        wrap.style.maxHeight = '';

        var topo = wrap.getBoundingClientRect().top;
        var fim  = linhas[visiveis - 1].getBoundingClientRect().bottom;

        var alvo = Math.ceil(fim - topo + 1);
        wrap.style.maxHeight = alvo + 'px';

        var sobra = linhas[visiveis - 1].getBoundingClientRect().bottom
                  - (wrap.getBoundingClientRect().top + wrap.clientHeight);

        if (sobra > 0) {
            wrap.style.maxHeight = (alvo + Math.ceil(sobra) + 1) + 'px';
        }
    }

    ajustar();
    window.addEventListener('load', ajustar);
    window.addEventListener('resize', ajustar);
})();
</script>
