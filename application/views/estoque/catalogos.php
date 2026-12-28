<?php
$rotulos = array(
    'grupos'      => 'Grupos',
    'subgrupos'   => 'Subgrupos',
    'posicoes'    => 'Posições',
    'estantes'    => 'Estantes',
    'prateleiras' => 'Prateleiras',
    'finalidades' => 'Finalidades',
);

$tipo_singular = array(
    'grupos'      => 'grupo',
    'subgrupos'   => 'subgrupo',
    'posicoes'    => 'posicao',
    'estantes'    => 'estante',
    'prateleiras' => 'prateleira',
    'finalidades' => 'finalidade',
);

$singular = $tipo_singular[$tipo];
?>

<div class="painel">
    <div class="painel-cabecalho">
        <h3>Catálogos do estoque</h3>
    </div>

    <div class="abas abas-catalogo">
        <?php foreach ($tipos as $t): ?>
            <a class="aba <?= $t === $tipo ? 'ativa' : '' ?>" href="<?= site_url('estoque/catalogos?tipo=' . $t) ?>">
                <?= html_escape($rotulos[$t]) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="painel-corpo">
        <h4 class="secao-titulo" id="titulo-form">Novo <?= html_escape($singular) ?></h4>

        <?= form_open('estoque/catalogo_salvar', array('id' => 'form-catalogo')) ?>
            <input type="hidden" name="tipo" value="<?= html_escape($singular) ?>">

            <?php if ($tipo === 'grupos'): ?>
                <div class="form-grid" style="grid-template-columns: 80px minmax(320px, 520px) 100px; align-items:end; column-gap:14px;">
                    <div class="campo" style="grid-column:auto;">
                        <label for="cat_codigo">C&oacute;digo</label>
                        <input type="text" name="codigo" id="cat_codigo" maxlength="3" value="<?= isset($proximo_codigo_grupo) ? (int) $proximo_codigo_grupo : '' ?>" data-proximo="<?= isset($proximo_codigo_grupo) ? (int) $proximo_codigo_grupo : '' ?>">
                    </div>

                    <div class="campo" style="grid-column:auto;">
                        <label for="cat_nome">Descri&ccedil;&atilde;o do Grupo *</label>
                        <input type="text" name="nome" id="cat_nome" maxlength="70">
                    </div>

                    <div class="campo" style="grid-column:auto;">
                        <label for="cat_percentual">% Lucro venda</label>
                        <input type="text" name="percentual_venda" id="cat_percentual" placeholder="0,00">
                    </div>
                </div>
            <?php elseif ($tipo === 'subgrupos'): ?>
                <div class="form-grid" style="grid-template-columns: minmax(180px, 0.9fr) 90px minmax(220px, 1.1fr); align-items:end; column-gap:14px;">
                    <div class="campo" style="grid-column:auto;">
                        <label for="cat_grupo">Grupo *</label>
                        <select name="grupo_codigo" id="cat_grupo">
                            <option value="">Selecione</option>
                            <?php foreach ($grupos as $g): ?>
                                <option value="<?= html_escape($g['codigo']) ?>"><?= html_escape($g['nome']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="campo" style="grid-column:auto;">
                        <label for="cat_codigo">C&oacute;digo *</label>
                        <input type="text" name="codigo" id="cat_codigo" maxlength="3" data-proximos-subgrupos='<?= html_escape(json_encode(isset($proximos_codigos_subgrupos) ? $proximos_codigos_subgrupos : array())) ?>'>
                    </div>

                    <div class="campo" style="grid-column:auto;">
                        <label for="cat_nome">Descri&ccedil;&atilde;o do SubGrupo *</label>
                        <input type="text" name="nome" id="cat_nome" maxlength="70">
                    </div>
                </div>
            <?php elseif ($tipo === 'estantes'): ?>
                <div class="form-grid" style="grid-template-columns: 90px minmax(260px, 420px); align-items:end; column-gap:14px;">
                    <div class="campo" style="grid-column:auto;">
                        <label for="cat_codigo">C&oacute;digo</label>
                        <input type="text" name="codigo" id="cat_codigo" maxlength="3">
                    </div>

                    <div class="campo" style="grid-column:auto;">
                        <label for="cat_nome">Descri&ccedil;&atilde;o da Estante *</label>
                        <input type="text" name="nome" id="cat_nome" maxlength="70">
                    </div>
                </div>
            <?php elseif ($tipo === 'prateleiras'): ?>
                <div class="form-grid" style="grid-template-columns: minmax(180px, 320px) 90px minmax(260px, 420px); align-items:end; column-gap:14px;">
                    <div class="campo" style="grid-column:auto;">
                        <label for="cat_estante">Estante *</label>
                        <select name="estante_codigo" id="cat_estante">
                            <option value="">Selecione</option>
                            <?php foreach ($estantes as $e): ?>
                                <option value="<?= (int) $e['codigo'] ?>"><?= html_escape($e['nome']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="campo" style="grid-column:auto;">
                        <label for="cat_codigo">C&oacute;digo</label>
                        <input type="text" name="codigo" id="cat_codigo" maxlength="3">
                    </div>

                    <div class="campo" style="grid-column:auto;">
                        <label for="cat_nome">Descri&ccedil;&atilde;o da Prateleira *</label>
                        <input type="text" name="nome" id="cat_nome" maxlength="70">
                    </div>
                </div>
            <?php else: ?>
                <div class="form-grid">
                    <div class="campo">
                        <label for="cat_codigo">Código <?= in_array($tipo, array('posicoes', 'estantes', 'prateleiras', 'finalidades'), TRUE) ? '(vazio = próximo)' : '*' ?></label>
                        <input type="text" name="codigo" id="cat_codigo" maxlength="3">
                    </div>

                    <div class="campo">
                        <label for="cat_nome">Nome *</label>
                        <input type="text" name="nome" id="cat_nome" maxlength="70">
                    </div>
                </div>
            <?php endif; ?>

            <div class="form-acoes">
                <button type="submit" class="botao sucesso" id="botao-salvar">Salvar <?= html_escape($singular) ?></button>
                <button type="button" class="botao secundario" id="botao-limpar">Limpar</button>
            </div>
        <?= form_close() ?>
    </div>
</div>

<div class="painel">
    <div class="painel-cabecalho">
        <h3><?= html_escape($rotulos[$tipo]) ?> cadastrados</h3>

        <?php if ($tipo === 'subgrupos'): ?>
            <form method="get" action="<?= site_url('estoque/catalogos') ?>" class="filtros">
                <input type="hidden" name="tipo" value="subgrupos">
                <select name="grupo">
                    <option value="">Todos os grupos</option>
                    <?php foreach ($grupos as $g): ?>
                        <option value="<?= html_escape($g['codigo']) ?>" <?= $g['codigo'] === $grupo ? 'selected' : '' ?>>
                            <?= html_escape($g['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="botao secundario">Filtrar</button>
                <?php if ($grupo !== ''): ?>
                    <a class="botao secundario" href="<?= site_url('estoque/catalogos?tipo=subgrupos') ?>">Limpar</a>
                <?php endif; ?>
            </form>
        <?php elseif ($tipo === 'prateleiras'): ?>
            <form method="get" action="<?= site_url('estoque/catalogos') ?>" class="filtros">
                <input type="hidden" name="tipo" value="prateleiras">
                <select name="estante">
                    <option value="">Todas as estantes</option>
                    <?php foreach ($estantes as $e): ?>
                        <option value="<?= (int) $e['codigo'] ?>" <?= (string) $e['codigo'] === (string) $estante ? 'selected' : '' ?>>
                            <?= html_escape($e['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="botao secundario">Filtrar</button>
                <?php if ((string) $estante !== ''): ?>
                    <a class="botao secundario" href="<?= site_url('estoque/catalogos?tipo=prateleiras') ?>">Limpar</a>
                <?php endif; ?>
            </form>
        <?php endif; ?>

        <span class="badge info"><?= numero_br(count($registros)) ?> registro(s)</span>
    </div>

    <div class="tabela-wrap"<?= in_array($tipo, array('grupos', 'subgrupos', 'estantes', 'prateleiras'), TRUE) ? ' style="max-height:346px; overflow-y:auto;"' : '' ?>>
        <table class="tabela">
            <thead>
                <tr>
                    <?php if ($tipo === 'subgrupos'): ?>
                        <th style="width:260px">Grupo</th>
                    <?php endif; ?>
                    <?php if ($tipo === 'prateleiras'): ?>
                        <th style="width:260px">Estante</th>
                    <?php endif; ?>
                    <th class="<?= in_array($tipo, array('grupos', 'subgrupos', 'estantes', 'prateleiras'), TRUE) ? 'centro' : '' ?>" style="width:110px">C&oacute;digo</th>
                    <th<?php
                        if ($tipo === 'subgrupos') { echo ' style="width:320px;"'; }
                        elseif ($tipo === 'estantes') { echo ' style="width:420px;"'; }
                        elseif ($tipo === 'prateleiras') { echo ' style="width:320px;"'; }
                    ?>><?php
                        if ($tipo === 'subgrupos') { echo 'Descri&ccedil;&atilde;o do SubGrupo'; }
                        elseif ($tipo === 'estantes') { echo 'Descri&ccedil;&atilde;o da Estante'; }
                        elseif ($tipo === 'prateleiras') { echo 'Descri&ccedil;&atilde;o da Prateleira'; }
                        else { echo 'Nome'; }
                    ?></th>
                    <?php if ($tipo === 'grupos'): ?>
                        <th class="centro" style="width:120px">% Lucro venda</th>
                        <th class="centro" style="width:110px">QTD PROD</th>
                        <th class="centro" style="width:130px">QTD SUBGRUPOS</th>
                    <?php elseif ($tipo === 'subgrupos'): ?>
                        <th class="centro" style="width:110px">QTD PROD</th>
                    <?php elseif ($tipo === 'estantes'): ?>
                        <th class="centro" style="width:110px">QTD PROD</th>
                    <?php elseif ($tipo === 'prateleiras'): ?>
                        <th class="centro" style="width:110px">QTD PROD</th>
                    <?php endif; ?>
                    <th class="centro" style="width:180px">A&ccedil;&otilde;es</th>
                </tr>
            </thead>
            <tbody>
                <?php
                    $colspan = 4;
                    if ($tipo === 'subgrupos') { $colspan = 5; }
                    elseif ($tipo === 'grupos') { $colspan = 6; }
                    elseif ($tipo === 'prateleiras') { $colspan = 5; }
                    elseif ($tipo === 'estantes') { $colspan = 4; }
                ?>
                <?php if (empty($registros)): ?>
                    <tr><td colspan="<?= $colspan ?>" class="vazio">Nenhum registro cadastrado.</td></tr>
                <?php else: ?>
                    <?php foreach ($registros as $r): ?>
                        <?php
                        if ($tipo === 'subgrupos')
                        {
                            $codigo = $r['codigo'];
                            $chave_grupo = $r['grupo_codigo'];
                            $chave_estante = '';
                        }
                        elseif ($tipo === 'prateleiras')
                        {
                            $codigo = $r['codigo'];
                            $chave_grupo = '';
                            $chave_estante = $r['estante_codigo'];
                        }
                        else
                        {
                            $codigo = $r['codigo'];
                            $chave_grupo = '';
                            $chave_estante = '';
                        }

                        $qtd_produtos = isset($r['produtos']) ? (int) $r['produtos'] : 0;
                        $qtd_subgrupos = isset($r['subgrupos']) ? (int) $r['subgrupos'] : 0;
                        $qtd_prateleiras = isset($r['prateleiras']) ? (int) $r['prateleiras'] : 0;
                        $bloquear_exclusao = FALSE;
                        $motivo_bloqueio = '';

                        if ($tipo === 'grupos' && ($qtd_produtos > 0 || $qtd_subgrupos > 0))
                        {
                            $bloquear_exclusao = TRUE;
                            $partes = array();
                            if ($qtd_subgrupos > 0) { $partes[] = $qtd_subgrupos . ' subgrupo(s)'; }
                            if ($qtd_produtos > 0) { $partes[] = $qtd_produtos . ' produto(s)'; }
                            $motivo_bloqueio = 'Não é possível excluir: existem ' . implode(' e ', $partes) . ' vinculados.';
                        }
                                                elseif ($tipo === 'subgrupos' && $qtd_produtos > 0)
                        {
                            $bloquear_exclusao = TRUE;
                            $motivo_bloqueio = 'Não é possível excluir: existem ' . $qtd_produtos . ' produto(s) vinculados.';
                        }
                                                elseif ($tipo === 'estantes' && ($qtd_produtos > 0 || $qtd_prateleiras > 0))
                        {
                            $bloquear_exclusao = TRUE;
                            $partes = array();
                            if ($qtd_prateleiras > 0) { $partes[] = $qtd_prateleiras . ' prateleira(s)'; }
                            if ($qtd_produtos > 0) { $partes[] = $qtd_produtos . ' produto(s)'; }
                            $motivo_bloqueio = 'Não é possível excluir: existem ' . implode(' e ', $partes) . ' vinculados.';
                        }
                        elseif ($tipo === 'prateleiras' && $qtd_produtos > 0)
                        {
                            $bloquear_exclusao = TRUE;
                            $motivo_bloqueio = 'Não é possível excluir: existem ' . $qtd_produtos . ' produto(s) vinculados.';
                        }
                        ?>
                        <tr>
                            <?php if ($tipo === 'subgrupos'): ?>
                                <td><?= html_escape($r['grupo_nome']) ?></td>
                            <?php endif; ?>
                            <?php if ($tipo === 'prateleiras'): ?>
                                <td><?= html_escape($r['estante_nome']) ?></td>
                            <?php endif; ?>
                            <td class="<?= in_array($tipo, array('grupos', 'subgrupos', 'estantes', 'prateleiras'), TRUE) ? 'centro' : '' ?>"><?= html_escape($codigo) ?></td>
                            <td><?= html_escape($r['nome']) ?></td>
                            <?php if ($tipo === 'grupos'): ?>
                                <td class="centro"><?= $r['percentual_venda'] !== NULL ? numero_br($r['percentual_venda'], 2) : '' ?></td>
                                <td class="centro"><?= numero_br($qtd_produtos) ?></td>
                                <td class="centro"><?= numero_br($qtd_subgrupos) ?></td>
                            <?php elseif ($tipo === 'subgrupos'): ?>
                                <td class="centro"><?= numero_br($qtd_produtos) ?></td>
                            <?php elseif ($tipo === 'estantes'): ?>
                                <td class="centro"><?= numero_br($qtd_produtos) ?></td>
                            <?php elseif ($tipo === 'prateleiras'): ?>
                                <td class="centro"><?= numero_br($qtd_produtos) ?></td>
                            <?php endif; ?>
                            <td class="centro">
                                <button type="button" class="botao secundario pequeno botao-editar"
                                        data-codigo="<?= html_escape($codigo) ?>"
                                        data-nome="<?= html_escape($r['nome']) ?>"
                                        data-percentual="<?= $r['percentual_venda'] !== NULL ? html_escape($r['percentual_venda']) : '' ?>"
                                        data-grupo="<?= html_escape($chave_grupo) ?>"
                                        data-estante="<?= html_escape($chave_estante) ?>">Editar</button>

                                <?= form_open('estoque/catalogo_excluir', array('class' => 'inline')) ?>
                                    <input type="hidden" name="tipo" value="<?= html_escape($singular) ?>">
                                    <input type="hidden" name="codigo" value="<?= html_escape($codigo) ?>">
                                    <?php if ($tipo === 'subgrupos'): ?>
                                        <input type="hidden" name="grupo_codigo" value="<?= html_escape($chave_grupo) ?>">
                                    <?php endif; ?>
                                                                        <?php if ($tipo === 'prateleiras'): ?>
                                        <input type="hidden" name="estante_codigo" value="<?= html_escape($chave_estante) ?>">
                                    <?php endif; ?>
                                    <button type="submit" class="botao perigo pequeno"
                                        <?= $bloquear_exclusao ? 'disabled="disabled" title="' . html_escape($motivo_bloqueio) . '"' : 'data-confirmar-exclusao="Confirma Exclusão do Registro ' . html_escape(ucfirst((string) $singular)) . ' ' . html_escape((string) $codigo) . '?"' ?>>
                                        Excluir
                                    </button>
                                <?= form_close() ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    'use strict';

    var form = document.getElementById('form-catalogo');
    var titulo = document.getElementById('titulo-form');
    var botaoSalvar = document.getElementById('botao-salvar');
    var campoCodigo = document.getElementById('cat_codigo');
    var campoNome = document.getElementById('cat_nome');
    var campoPercentual = document.getElementById('cat_percentual');
    var campoGrupo = document.getElementById('cat_grupo');
    var campoEstante = document.getElementById('cat_estante');
    var singular = <?= json_encode($singular) ?>;
    var modoEdicao = false;

    function proximoCodigoGrupo() {
        if (!campoCodigo) { return ''; }
        return campoCodigo.getAttribute('data-proximo') || '';
    }

    function mapaProximosSubgrupos() {
        if (!campoCodigo) { return {}; }
        var raw = campoCodigo.getAttribute('data-proximos-subgrupos') || '{}';
        try { return JSON.parse(raw); } catch (e) { return {}; }
    }

    function aplicarProximoSubgrupo() {
        if (!campoGrupo || !campoCodigo) { return; }
        var mapa = mapaProximosSubgrupos();
        var grupo = campoGrupo.value || '';
        if (!grupo) {
            campoCodigo.value = '';
            return;
        }
        var prox = mapa[grupo];
        if (prox === undefined || prox === null || prox === '') {
            prox = 1;
        }
        campoCodigo.value = String(prox);
    }

    function iniciarNovo() {
        modoEdicao = false;
        if (form) { form.reset(); }
        if (titulo) { titulo.textContent = 'Novo ' + singular; }
        if (botaoSalvar) { botaoSalvar.textContent = 'Salvar ' + singular; }

        if (singular === 'grupo') {
            if (campoCodigo) { campoCodigo.value = proximoCodigoGrupo(); }
        } else if (singular === 'subgrupo') {
            if (campoCodigo) { campoCodigo.value = ''; }
            // se já houver grupo selecionado (raro após reset), recalcula
            if (campoGrupo && campoGrupo.value) { aplicarProximoSubgrupo(); }
        }
    }

    // Enter move para o próximo campo (não salva)
    if (form) {
        form.addEventListener('keydown', function (ev) {
            if (ev.key !== 'Enter') { return; }
            var alvo = ev.target;
            if (!alvo) { return; }
            var tag = (alvo.tagName || '').toLowerCase();
            if (tag === 'textarea' || tag === 'button') { return; }
            if (alvo.type === 'submit') { return; }

            ev.preventDefault();

            var focaveis = Array.prototype.slice.call(
                form.querySelectorAll('input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled]), button[type="submit"]')
            ).filter(function (el) {
                return el.offsetParent !== null; // visível
            });

            var idx = focaveis.indexOf(alvo);
            if (idx >= 0 && idx < focaveis.length - 1) {
                var proximo = focaveis[idx + 1];
                // se o próximo for o botão salvar, não "pula" automaticamente para salvar; foca nele
                proximo.focus();
                if (proximo.select) { try { proximo.select(); } catch (e) {} }
            }
        });
    }

    // Subgrupo: ao trocar grupo, gera próximo código (somente em novo cadastro)
    if (singular === 'subgrupo' && campoGrupo) {
        campoGrupo.addEventListener('change', function () {
            if (modoEdicao) { return; }
            aplicarProximoSubgrupo();
        });
    }

    document.querySelectorAll('.botao-editar').forEach(function (botao) {
        botao.addEventListener('click', function () {
            modoEdicao = true;
            if (campoCodigo) { campoCodigo.value = this.getAttribute('data-codigo') || ''; }
            if (campoNome) { campoNome.value = this.getAttribute('data-nome') || ''; }
            if (campoPercentual) { campoPercentual.value = this.getAttribute('data-percentual') || ''; }
            if (campoGrupo) { campoGrupo.value = this.getAttribute('data-grupo') || ''; }
            if (campoEstante) { campoEstante.value = this.getAttribute('data-estante') || ''; }

            if (titulo) { titulo.textContent = 'Editar ' + singular; }
            if (botaoSalvar) { botaoSalvar.textContent = 'Salvar alterações'; }
            if (campoNome) { campoNome.focus(); }

            if (form) { form.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
        });
    });

    var botaoLimpar = document.getElementById('botao-limpar');
    if (botaoLimpar) {
        botaoLimpar.addEventListener('click', function () {
            iniciarNovo();
        });
    }

    // Estado inicial
    if (singular === 'grupo') {
        if (campoCodigo && !campoCodigo.value) { campoCodigo.value = proximoCodigoGrupo(); }
    }
})();
</script>
