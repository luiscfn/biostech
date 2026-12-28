<?php
$filtros = isset($filtros) ? $filtros : array();
$nome = isset($filtros['nome']) ? $filtros['nome'] : '';
$login = isset($filtros['login']) ? $filtros['login'] : '';
$setor_id = isset($filtros['setor_id']) ? $filtros['setor_id'] : '';
$tem_filtro = ($nome !== '' || $login !== '' || $setor_id !== '');

$rotulo_perfil = array(
    PERFIL_ADMIN    => 'Administrador',
    PERFIL_GESTOR   => 'Gestor',
    PERFIL_OPERADOR => 'Operador',
);
$classe_perfil = array(
    PERFIL_ADMIN    => 'info',
    PERFIL_GESTOR   => 'alerta',
    PERFIL_OPERADOR => 'off',
);
?>

<div class="painel">
    <div class="painel-cabecalho">
        <h3>Usuários do sistema</h3>
    </div>

    <div class="painel-corpo">
        <form method="get" action="<?= site_url('usuarios') ?>" id="form-filtro-usuarios">
            <div class="filtros" style="flex-wrap:wrap; gap:10px 22px; align-items:flex-end;">
                <div class="campo" style="min-width:260px; flex:0 1 360px;">
                    <label style="display:block; margin-bottom:4px;">Nome</label>
                    <input type="text" name="nome" id="filtro_nome_usuario" value="<?= html_escape($nome) ?>" placeholder="Nome do usuário...">
                </div>

                <div class="campo" style="min-width:200px; flex:0 1 260px;">
                    <label style="display:block; margin-bottom:4px;">Login</label>
                    <input type="text" name="login" id="filtro_login_usuario" value="<?= html_escape($login) ?>" placeholder="Login...">
                </div>

                <div class="campo" style="min-width:220px; flex:0 1 320px;">
                    <label style="display:block; margin-bottom:4px;">Setor</label>
                    <select name="setor_id" id="filtro_setor_usuario" style="min-width:0; width:100%;">
                        <option value="">Todos</option>
                        <?php foreach ($setores as $s): ?>
                            <option value="<?= (int) $s['id'] ?>" <?= ((string) $setor_id === (string) $s['id']) ? 'selected' : '' ?>>
                                <?= html_escape($s['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="display:flex; gap:8px; align-items:flex-end; flex-wrap:wrap;">
                    <button type="submit" class="botao">Pesquisar</button>
                    <button type="button" class="botao secundario" id="btn-limpar-filtros-usuarios">Limpar</button>
                    <a class="botao sucesso" href="<?= site_url('usuarios/novo') ?>">+ Novo Usuário</a>
                </div>
            </div>
        </form>
        <script>
        (function(){
            var btn = document.getElementById('btn-limpar-filtros-usuarios');
            if (!btn) { return; }
            btn.addEventListener('click', function(){
                var form = document.getElementById('form-filtro-usuarios');
                if (!form) { return; }
                var nome = document.getElementById('filtro_nome_usuario');
                var login = document.getElementById('filtro_login_usuario');
                var setor = document.getElementById('filtro_setor_usuario');
                if (nome) { nome.value = ''; }
                if (login) { login.value = ''; }
                if (setor) { setor.value = ''; }
                form.submit();
            });
        })();
        </script>
    </div>

    <div class="tabela-wrap">
        <table class="tabela">
            <thead>
                <tr>
                    <th>Login</th>
                    <th>Nome</th>
                    <th>Setor</th>
                    <th>Perfil</th>
                    <th class="centro">Almox.</th>
                    <th>Situação</th>
                    <th>Último acesso</th>
                    <th class="centro" style="width:230px">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($registros)): ?>
                    <tr><td colspan="8" class="vazio">Nenhum usuário encontrado.</td></tr>
                <?php else: ?>
                    <?php foreach ($registros as $r): ?>
                        <tr>
                            <td><strong><?= html_escape($r['login']) ?></strong></td>
                            <td><?= html_escape($r['nome']) ?></td>
                            <td><?= html_escape($r['setor_nome'] ? $r['setor_nome'] : '-') ?></td>
                            <td>
                                <span class="badge <?= isset($classe_perfil[$r['perfil']]) ? $classe_perfil[$r['perfil']] : 'off' ?>">
                                    <?= isset($rotulo_perfil[$r['perfil']]) ? $rotulo_perfil[$r['perfil']] : html_escape($r['perfil']) ?>
                                </span>
                            </td>
                            <td class="centro">
                                <?= bd_bool($r['acesso_almoxarifado']) ? '<span class="badge ok">Sim</span>' : '<span class="badge off">Não</span>' ?>
                            </td>
                            <td>
                                <?php if (bd_bool($r['ativo'])): ?>
                                    <span class="badge ok">Ativo</span>
                                <?php else: ?>
                                    <span class="badge erro">Inativo</span>
                                <?php endif; ?>
                            </td>
                            <td><?= data_hora_br($r['ultimo_acesso']) ?></td>
                            <td class="centro">
                                    <a class="botao secundario pequeno" href="<?= site_url('usuarios/editar/' . $r['id']) ?>">Editar</a>
                                    <a class="botao secundario pequeno" href="<?= site_url('usuarios/senha/' . $r['id']) ?>">Senha</a>

                                    <?= form_open('usuarios/alternar/' . $r['id'], array('style' => 'display:inline')) ?>
                                        <button type="submit" class="botao <?= bd_bool($r['ativo']) ? 'perigo' : '' ?> pequeno">
                                            <?= bd_bool($r['ativo']) ? 'Desativar' : 'Ativar' ?>
                                        </button>
                                    <?= form_close() ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php $this->load->view('layouts/paginacao', array(
        'pag'   => $pag,
        'base'  => site_url('usuarios'),
        'extra' => array_filter(array(
            'nome'     => $nome,
            'login'    => $login,
            'setor_id' => $setor_id,
        )),
    )); ?>
</div>
