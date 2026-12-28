<?php
$nomes_perfil = array(
    'admin'    => 'Administrador',
    'gestor'   => 'Gestor',
    'operador' => 'Operador',
);
$acoes = array(
    'pesquisar' => 'Pesquisa',
    'cadastrar' => 'Cadastro',
    'alterar'   => 'Alteração',
    'excluir'   => 'Exclusão',
    'imprimir'  => 'Impressão',
);
?>
<div class="painel">
    <div class="painel-cabecalho">
        <h3>
            Permissões de Acesso
            <span class="badge info"><?= html_escape($modulo['nome']) ?></span>
            <span class="badge"><?= html_escape($programa['nome']) ?></span>
        </h3>

        <div class="acoes-ficha">
            <a class="botao pequeno" href="<?= site_url('tabelas_basicas/programas/' . (int) $modulo['codigo']) ?>">Retornar aos Submódulos</a>
            <a class="botao pequeno" href="<?= site_url('tabelas_basicas/permissoes') ?>">Módulos</a>
        </div>
    </div>

    <div class="painel-corpo">
        <p class="ajuda" style="margin-top:0">
            Defina as permissões por <strong>perfil de usuário</strong> para este submódulo.
            Por enquanto, o controle efetivo de acesso do sistema web continua sendo feito pelos perfis de usuário (admin, gestor e operador).
            <?php if ( ! empty($programa['formulario'])): ?>
                <br>Rota do submódulo: <code style="word-break:break-all"><?= html_escape($programa['formulario']) ?></code>
            <?php endif; ?>
        </p>

        <?= form_open('tabelas_basicas/programa_permissoes_salvar/' . (int) $modulo['codigo'] . '/' . (int) $programa['codigo']) ?>
            <div class="tabela-wrap">
                <table class="tabela">
                    <thead>
                        <tr>
                            <th style="width:220px">Perfil</th>
                            <?php foreach ($acoes as $rotulo): ?>
                                <th class="centro" style="width:120px"><?= html_escape($rotulo) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($perfis as $perfil): ?>
                            <?php $p = isset($permissoes[$perfil]) ? $permissoes[$perfil] : array(); ?>
                            <tr>
                                <td><strong><?= html_escape(isset($nomes_perfil[$perfil]) ? $nomes_perfil[$perfil] : ucfirst($perfil)) ?></strong> <span class="muted">(<?= html_escape($perfil) ?>)</span></td>
                                <td class="centro">
                                    <input type="checkbox" name="permissoes[<?= html_escape($perfil) ?>][pesquisar]" value="1" <?= bd_bool(isset($p['pode_pesquisar']) ? $p['pode_pesquisar'] : false) ? 'checked' : '' ?> <?= $pode_editar ? '' : 'disabled' ?>>
                                </td>
                                <td class="centro">
                                    <input type="checkbox" name="permissoes[<?= html_escape($perfil) ?>][cadastrar]" value="1" <?= bd_bool(isset($p['pode_cadastrar']) ? $p['pode_cadastrar'] : false) ? 'checked' : '' ?> <?= $pode_editar ? '' : 'disabled' ?>>
                                </td>
                                <td class="centro">
                                    <input type="checkbox" name="permissoes[<?= html_escape($perfil) ?>][alterar]" value="1" <?= bd_bool(isset($p['pode_alterar']) ? $p['pode_alterar'] : false) ? 'checked' : '' ?> <?= $pode_editar ? '' : 'disabled' ?>>
                                </td>
                                <td class="centro">
                                    <input type="checkbox" name="permissoes[<?= html_escape($perfil) ?>][excluir]" value="1" <?= bd_bool(isset($p['pode_excluir']) ? $p['pode_excluir'] : false) ? 'checked' : '' ?> <?= $pode_editar ? '' : 'disabled' ?>>
                                </td>
                                <td class="centro">
                                    <input type="checkbox" name="permissoes[<?= html_escape($perfil) ?>][imprimir]" value="1" <?= bd_bool(isset($p['pode_imprimir']) ? $p['pode_imprimir'] : false) ? 'checked' : '' ?> <?= $pode_editar ? '' : 'disabled' ?>>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="form-acoes">
                <?php if ($pode_editar): ?>
                    <button type="submit" class="botao" data-confirmar-exclusao="Confirma gravação das permissões?">Gravar Permissões</button>
                    <button type="button" class="botao secundario" id="perm-marcar-tudo">Marcar tudo</button>
                    <button type="button" class="botao secundario" id="perm-desmarcar-tudo">Desmarcar tudo</button>
                <?php endif; ?>
                <a class="botao secundario" href="<?= site_url('tabelas_basicas/programas/' . (int) $modulo['codigo']) ?>">Voltar</a>
            </div>
        <?= form_close() ?>
    </div>
</div>
<?php if ($pode_editar): ?>
<script>
(function () {
    function marcar(valor) {
        var caixas = document.querySelectorAll('input[type="checkbox"][name^="permissoes["]');
        for (var i = 0; i < caixas.length; i++) {
            caixas[i].checked = valor;
        }
    }

    var marcarTudo = document.getElementById('perm-marcar-tudo');
    var desmarcarTudo = document.getElementById('perm-desmarcar-tudo');

    if (marcarTudo) { marcarTudo.addEventListener('click', function () { marcar(true); }); }
    if (desmarcarTudo) { desmarcarTudo.addEventListener('click', function () { marcar(false); }); }
})();
</script>
<?php endif; ?>