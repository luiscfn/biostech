<?php
$pode_editar = in_array($usuario['perfil'], array(PERFIL_ADMIN, PERFIL_GESTOR), TRUE);

$tem_filtro = $filtros['busca'] !== '' || $filtros['banco'] !== '' || $filtros['agencia'] !== ''
           || $filtros['conta'] !== ''
           || $filtros['tipo'] !== '' || $filtros['data_de'] !== ''
           || $filtros['data_ate'] !== '' || $filtros['vinculo'] !== '';

$saldo_total = 0.0;

foreach ($posicao as $p)
{
    $saldo_total += (float) $p['saldo'];
}
?>
<style>
.cartoes { gap:8px; }
.cartoes .cartao { padding:8px 10px; }
.cartoes .cartao .rotulo { font-size:9.5px; }
.cartoes .cartao .valor { font-size:16px; }
.cartoes .cartao .detalhe { font-size:9.5px; margin-top:2px; }
.filtros.mov-filtros { display:block; }
.mov-filtros .mov-filtros-linha { display:flex; flex-wrap:wrap; gap:10px 12px; align-items:flex-end; }
.mov-filtros .mov-filtros-linha + .mov-filtros-linha { margin-top:12px; }
.mov-filtros .filtro-item { display:flex; flex-direction:column; gap:4px; min-width:0; }
.mov-filtros .filtro-titulo { font-size:10px; color:#12233c; font-weight:800; text-transform:uppercase; letter-spacing:.2px; }
.filtros.mov-filtros input[type=text],
.filtros.mov-filtros input[type=date],
.filtros.mov-filtros select { height:36px; padding:7px 10px; font-size:12.5px; min-width:0; width:100%; box-sizing:border-box; }
.mov-filtros .filtro-busca { flex:2 1 170px; }
.mov-filtros .filtro-banco { flex:1.4 1 200px; }
.mov-filtros .filtro-agencia { flex:1.2 1 180px; }
.mov-filtros .filtro-conta { flex:1.6 1 220px; }
.mov-filtros .filtro-tipo { flex:0 0 150px; }
.mov-filtros .filtro-vinculo { flex:0 0 200px; }
.mov-filtros .filtro-data { flex:0 0 160px; }
.filtros.mov-filtros input[type=date] { font-size:14px; }
.mov-filtros .filtro-acoes { display:flex; gap:10px; align-items:center; }
.mov-filtros .botao.limpar { background:#c6d2de; color:#2c3e50; border-color:#c6d2de; }
.mov-filtros .botao.limpar:hover { background:#b6c2cf; }
@media (max-width: 700px) {
    .mov-filtros .filtro-tipo,
    .mov-filtros .filtro-vinculo,
    .mov-filtros .filtro-data { flex:1 1 130px; }
}
</style>
<div class="cartoes">
    <div class="cartao">
        <div class="rotulo">Saldo bancario total</div>
        <div class="valor"><?= moeda_br($saldo_total) ?></div>
        <div class="detalhe"><?= numero_br(count($posicao)) ?> conta(s) ativa(s)</div>
    </div>

    <div class="cartao verde">
        <div class="rotulo">Resultado líquido do filtro</div>
        <div class="valor"><?= moeda_br($total['liquido']) ?></div>
        <div class="detalhe">Creditos menos debitos</div>
    </div>

    <div class="cartao">
        <div class="rotulo">Movimentos no filtro</div>
        <div class="valor"><?= numero_br($total['total']) ?></div>
        <div class="detalhe">Histórico completo do legado</div>
    </div>
</div>

<div class="painel">
    <div class="painel-cabecalho">
        <h3>Movimentos bancarios</h3>

        <div class="acoes-ficha">
            <a class="botao secundario pequeno" href="<?= site_url('financeiro') ?>">Painel</a>
            <a class="botao secundario pequeno" href="<?= site_url('financeiro/relatorios?tipo=posicao') ?>">Posição Bancária</a>
            <?php if ($pode_editar): ?>
                <a class="botao pequeno sucesso" href="<?= site_url('financeiro/movimento_novo') ?>">+ Novo Movimento</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="painel-corpo">
        <form method="get" action="<?= site_url('financeiro/movimentos') ?>" class="filtros mov-filtros">
            <div class="mov-filtros-linha">
                <label class="filtro-item filtro-busca">
                    <span class="filtro-titulo">Número ou histórico</span>
                    <input type="text" name="busca" value="<?= html_escape($filtros['busca']) ?>" placeholder="Número ou histórico...">
                </label>

                <label class="filtro-item filtro-banco">
                    <span class="filtro-titulo">Banco</span>
                    <select name="banco">
                        <option value="">Todos</option>
                        <?php foreach ($bancos as $b): ?>
                            <option value="<?= html_escape($b['codigo']) ?>" <?= $filtros['banco'] === (string) $b['codigo'] ? 'selected' : '' ?>>
                                <?= html_escape($b['codigo'] . ' - ' . $b['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label class="filtro-item filtro-agencia">
                    <span class="filtro-titulo">Agência</span>
                    <select name="agencia">
                        <option value="">Todas</option>
                        <?php foreach ($agencias as $a): ?>
                            <option value="<?= html_escape($a['agencia']) ?>" <?= $filtros['agencia'] === (string) $a['agencia'] ? 'selected' : '' ?>>
                                <?= html_escape($a['banco_codigo'] . ' | ' . $a['agencia'] . (! empty($a['nome']) ? ' - ' . $a['nome'] : '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label class="filtro-item filtro-conta">
                    <span class="filtro-titulo">Conta</span>
                    <select name="conta">
                        <option value="">Todas</option>
                        <?php foreach ($contas as $c): ?>
                            <option value="<?= html_escape($c['conta']) ?>" <?= $filtros['conta'] === (string) $c['conta'] ? 'selected' : '' ?>>
                                <?= html_escape($c['banco_codigo'] . ' | ' . $c['agencia'] . ' | ' . $c['conta']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>

            <div class="mov-filtros-linha">
                <label class="filtro-item filtro-tipo">
                    <span class="filtro-titulo">Tipo</span>
                    <select name="tipo">
                        <option value="">Todos</option>
                        <option value="C" <?= $filtros['tipo'] === 'C' ? 'selected' : '' ?>>Crédito</option>
                        <option value="D" <?= $filtros['tipo'] === 'D' ? 'selected' : '' ?>>Débito</option>
                    </select>
                </label>

                <label class="filtro-item filtro-vinculo">
                    <span class="filtro-titulo">Vínculo</span>
                    <select name="vinculo">
                        <option value="">Todos</option>
                        <option value="cp"  <?= $filtros['vinculo'] === 'cp' ? 'selected' : '' ?>>Conta a pagar</option>
                        <option value="cr"  <?= $filtros['vinculo'] === 'cr' ? 'selected' : '' ?>>Conta a receber</option>
                        <option value="sem" <?= $filtros['vinculo'] === 'sem' ? 'selected' : '' ?>>Sem vínculo</option>
                    </select>
                </label>

                <label class="filtro-item filtro-data">
                    <span class="filtro-titulo">Data de</span>
                    <input type="date" name="data_de" value="<?= html_escape($filtros['data_de']) ?>">
                </label>

                <label class="filtro-item filtro-data">
                    <span class="filtro-titulo">Data até</span>
                    <input type="date" name="data_ate" value="<?= html_escape($filtros['data_ate']) ?>">
                </label>

                <div class="filtro-acoes">
                    <button type="submit" class="botao secundario">Pesquisar</button>

                    <?php if ($tem_filtro): ?>
                        <a class="botao secundario limpar" href="<?= site_url('financeiro/movimentos') ?>">Limpar</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <div class="tabela-wrap">
        <table class="tabela">
            <thead>
                <tr>
                    <th style="width:80px">Número</th>
                    <th style="width:95px">Data</th>
                    <th style="width:70px">Banco</th>
                    <th style="width:90px">Agência</th>
                    <th style="width:100px">Conta</th>
                    <th>Histórico</th>
                    <th style="width:80px">Vinculo</th>
                    <th class="num" style="width:110px">Valor</th>
                    <th class="num" style="width:110px">Saldo</th>
                    <th class="centro" style="width:90px">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($registros)): ?>
                    <tr><td colspan="10" class="vazio">Nenhum movimento encontrado.</td></tr>
                <?php else: ?>
                    <?php foreach ($registros as $r): ?>
                        <tr>
                            <td><?= (int) $r['numero'] ?></td>
                            <td><?= data_br($r['data']) ?></td>
                            <td><?= html_escape($r['banco_codigo'] ? $r['banco_codigo'] : '-') ?></td>
                            <td><?= html_escape($r['agencia'] ? $r['agencia'] : '-') ?></td>
                            <td><?= html_escape($r['conta'] ? $r['conta'] : '-') ?></td>
                            <td>
                                <?= html_escape($r['historico'] ? mb_substr($r['historico'], 0, 120) : '-') ?>
                                <div class="ajuda">
                                    <?php if ((string) $r['tipo'] === 'C'): ?>
                                        <span class="badge ok">Crédito</span>
                                    <?php else: ?>
                                        <span class="badge erro">Débito</span>
                                    <?php endif; ?>
                                    <?php if ( ! empty($r['conta_pagar_numero'])): ?>
                                        | CP <?= (int) $r['conta_pagar_numero'] ?>/<?= (int) $r['conta_pagar_parcela'] ?>
                                    <?php endif; ?>
                                    <?php if ( ! empty($r['conta_receber_codigo'])): ?>
                                        | CR <?= (int) $r['conta_receber_codigo'] ?>/<?= (int) $r['conta_receber_parcela'] ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <?php if ( ! empty($r['conta_pagar_numero'])): ?>
                                    CP
                                <?php elseif ( ! empty($r['conta_receber_codigo'])): ?>
                                    CR
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td class="num"><strong><?= moeda_br($r['valor']) ?></strong></td>
                            <td class="num"><?= moeda_br($r['saldo_atual']) ?></td>
                            <td class="centro">
                                <?php if ($pode_editar): ?>
                                    <a class="botao secundario pequeno" href="<?= site_url('financeiro/movimento_editar/' . $r['id']) ?>">Editar</a>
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

    <?php $this->load->view('layouts/paginacao', array(
        'pag'   => $pag,
        'base'  => site_url('financeiro/movimentos'),
        'busca' => $filtros['busca'],
        'extra' => array(
            'banco'    => $filtros['banco'],
            'agencia'  => $filtros['agencia'],
            'conta'    => $filtros['conta'],
            'tipo'     => $filtros['tipo'],
            'vinculo'  => $filtros['vinculo'],
            'data_de'  => $filtros['data_de'],
            'data_ate' => $filtros['data_ate'],
        ),
    )); ?>
</div>
