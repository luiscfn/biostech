<?php
$edicao = ! empty($registro);

$campo = function ($nome, $default = '') use ($registro, $edicao) {
    if ( ! $edicao)
    {
        return $default;
    }

    return isset($registro[$nome]) ? $registro[$nome] : $default;
};
?>
<div class="painel">
    <div class="painel-cabecalho">
        <h3>Permissões de Acesso</h3>

        <div class="acoes-ficha">
            <a class="botao pequeno" href="<?= site_url('usuarios') ?>">Cadastrar / Editar Usuários</a>
            <a class="botao pequeno" href="<?= site_url('tabelas_basicas') ?>">Retornar às Tabelas Básicas</a>
        </div>
    </div>
    <div class="painel-corpo">
        <p class="ajuda" style="margin-top:0">
            Cada módulo possui seus submódulos. Clique em <strong>Submódulos / Permissões</strong> no
            módulo desejado, escolha o submódulo e defina, por <strong>perfil de usuário</strong>, o que
            pode ser feito: Pesquisa, Cadastro, Alteração, Exclusão e Impressão.
            Por enquanto, o controle efetivo de acesso do sistema web continua sendo feito pelos
            perfis de usuário (admin, gestor e operador).
        </p>

        <?php if ($pode_editar): ?>
            <?= form_open('tabelas_basicas/modulo_salvar') ?>
                <input type="hidden" name="editar" value="<?= $edicao ? (int) $registro['codigo'] : 0 ?>">

                <div class="form-grid">
                    <div class="campo terco">
                        <label for="codigo">Código *</label>
                        <input type="number" name="codigo" id="codigo" min="1" step="1" required
                               value="<?= html_escape($edicao ? $registro['codigo'] : $proximo_codigo) ?>"
                               <?= $edicao ? 'readonly' : '' ?>>
                    </div>

                    <div class="campo terco">
                        <label for="nome">Módulo *</label>
                        <input type="text" name="nome" id="nome" maxlength="80" required
                               value="<?= html_escape($campo('nome')) ?>">
                    </div>

                    <div class="campo terco">
                        <label for="ordem">Ordem</label>
                        <input type="number" name="ordem" id="ordem" min="0" step="1"
                               value="<?= html_escape($campo('ordem')) ?>">
                    </div>

                    <div class="campo terco">
                        <label class="check" style="margin-top:26px">
                            <input type="checkbox" name="ativo" value="1"
                                <?= ( ! $edicao || bd_bool($registro['ativo'])) ? 'checked' : '' ?>>
                            Ativo
                        </label>
                    </div>
                </div>

                <div class="form-acoes">
                    <button type="submit" class="botao sucesso" <?= $edicao ? '' : 'data-confirmar-exclusao="Confirma Inclusão do Registro?"' ?>><?= $edicao ? 'Gravar Alterações' : 'Incluir Módulo' ?></button>
                    <?php if ($edicao): ?>
                        <a class="botao" href="<?= site_url('tabelas_basicas/permissoes') ?>">Cancelar</a>
                        <a class="botao sucesso" href="<?= site_url('tabelas_basicas/permissoes') ?>">Novo</a>
                    <?php endif; ?>
                </div>
            <?= form_close() ?>
        <?php else: ?>
            <div class="alert alert-warning">Consulta somente leitura. Inclusão e alteração exigem perfil admin ou gestor.</div>
        <?php endif; ?>
    </div>
</div>

<div class="painel">
    <div class="painel-cabecalho">
        <h3>Módulos cadastrados (<?= numero_br($pag['total']) ?>)</h3>

        <form method="get" action="<?= site_url('tabelas_basicas/permissoes') ?>" class="acoes-ficha">
            <input type="text" name="busca" placeholder="Informe o Nome ou Código a Pesquisar"
                   value="<?= html_escape($busca) ?>" style="width:360px;max-width:100%;padding:6px 10px;border:1px solid var(--borda);border-radius:8px">
            <button type="submit" class="botao pequeno">Pesquisar</button>
            <?php if ($busca !== ''): ?>
                <a class="botao secundario pequeno" href="<?= site_url('tabelas_basicas/permissoes') ?>">Limpar</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="tabela-wrap">
        <table class="tabela">
            <thead>
                <tr>
                    <th style="width:90px">Código</th>
                    <th>Módulo</th>
                    <th class="num" style="width:120px">Submódulos</th>
                    <th style="width:100px">Situação</th>
                    <th class="centro" style="width:340px">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($modulos)): ?>
                    <tr><td colspan="5" class="vazio">Nenhum módulo encontrado.</td></tr>
                <?php else: ?>
                    <?php foreach ($modulos as $m): ?>
                        <?php $qtd_programas = (int) $m['qtd_programas']; ?>
                        <tr>
                            <td><strong><?= html_escape($m['codigo']) ?></strong></td>
                            <td><?= html_escape($m['nome']) ?></td>
                            <td class="num"><?= numero_br($m['qtd_programas']) ?></td>
                            <td>
                                <?php if (bd_bool($m['ativo'])): ?>
                                    <span class="badge ok">Ativo</span>
                                <?php else: ?>
                                    <span class="badge off">Inativo</span>
                                <?php endif; ?>
                            </td>
                            <td class="centro">
                                <a class="botao secundario pequeno"
                                   href="<?= site_url('tabelas_basicas/programas/' . (int) $m['codigo']) ?>">Submódulos / Permissões</a>

                                <?php if ($pode_editar): ?>
                                    <a class="botao pequeno"
                                       href="<?= site_url('tabelas_basicas/permissoes?editar=' . (int) $m['codigo']) ?>">Editar</a>

                                    <?= form_open('tabelas_basicas/modulo_excluir/' . (int) $m['codigo'], array('style' => 'display:inline')) ?>
                                        <?php if ($qtd_programas > 0): ?>
                                            <button type="submit" class="botao perigo pequeno" disabled
                                                title="Não é possível excluir: existem <?= numero_br($qtd_programas) ?> submódulo(s) vinculados.">Excluir</button>
                                        <?php else: ?>
                                            <button type="submit" class="botao perigo pequeno"
                                                data-confirmar-exclusao="Excluir este módulo?">Excluir</button>
                                        <?php endif; ?>
                                    <?= form_close() ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php $this->load->view('layouts/paginacao', array(
        'pag'   => $pag,
        'base'  => site_url('tabelas_basicas/permissoes'),
        'busca' => $busca,
    )); ?>
</div>
