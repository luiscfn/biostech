<?php
$pode_editar = in_array($usuario['perfil'], array(PERFIL_ADMIN, PERFIL_GESTOR), TRUE);

$tem_filtro = $filtros['fornecedor_nome'] !== '' || $filtros['situacao'] !== ''
           || $filtros['centro_custo'] > 0
           || $filtros['forma_recebimento'] > 0 || $filtros['documento_recebimento'] > 0
           || $filtros['portador_setor'] > 0
           || $filtros['banco'] !== '' || $filtros['agencia'] !== '' || $filtros['conta'] !== ''
           || $filtros['ret_caixa'] !== ''
           || $filtros['pagamento_de'] !== '' || $filtros['pagamento_ate'] !== ''
           || $filtros['venc_de'] !== '' || $filtros['venc_ate'] !== '';

function cp_situacao_badge($situacao)
{
    $situacao = (int) $situacao;

    if ($situacao === 2) { return '<span class="badge ok">Baixada</span>'; }
    if ($situacao === 3) { return '<span class="badge off">Cancelada</span>'; }

    return '<span class="badge alerta">Aberta</span>';
}

$pagamento_extra = array(
    'fornecedor_nome'       => $filtros['fornecedor_nome'],
    'situacao'              => $filtros['situacao'],
    'centro_custo'          => $filtros['centro_custo'] > 0 ? $filtros['centro_custo'] : '',
    'forma_recebimento'     => $filtros['forma_recebimento'] > 0 ? $filtros['forma_recebimento'] : '',
    'documento_recebimento' => $filtros['documento_recebimento'] > 0 ? $filtros['documento_recebimento'] : '',
    'portador_setor'        => $filtros['portador_setor'] > 0 ? $filtros['portador_setor'] : '',
    'banco'                 => $filtros['banco'],
    'agencia'               => $filtros['agencia'],
    'conta'                 => $filtros['conta'],
    'ret_caixa'             => $filtros['ret_caixa'],
    'pagamento_de'          => $filtros['pagamento_de'],
    'pagamento_ate'         => $filtros['pagamento_ate'],
    'venc_de'               => $filtros['venc_de'],
    'venc_ate'              => $filtros['venc_ate'],
);
?>
<style>
.cartoes { gap:10px; }
.cartoes .cartao { padding:10px 12px; }
.cartoes .cartao .rotulo { font-size:10px; }
.cartoes .cartao .valor { font-size:18px; }
.cartoes .cartao .detalhe { font-size:10px; margin-top:4px; }
.filtros.cp-filtros { font-size:11px; gap:8px; }
.filtros.cp-filtros input, .filtros.cp-filtros select { height:32px; font-size:11px; }
.cp-filtros .filtro-item { display:flex; flex-direction:column; gap:3px; }
.cp-filtros .filtro-titulo { font-size:10px; color:#5a6b85; }
.cp-filtros input[name=fornecedor_nome] { width:260px; }
.cp-filtros select[name=situacao], .cp-filtros select[name=ret_caixa] { width:120px; }
.cp-filtros .filtro-acoes { display:flex; gap:8px; align-items:flex-end; }
.tabela.cp-tabela { font-size:11px; }
.tabela.cp-tabela thead th { padding:6px 8px; font-size:10px; }
.tabela.cp-tabela tbody td { padding:5px 8px; }
.tabela.cp-tabela td + td { padding-left:10px; }
.tabela.cp-tabela td.descricao { min-width:220px; white-space:normal; }
</style>

<div class="cartoes">
    <div class="cartao amarelo">
        <div class="rotulo">Em aberto</div>
        <div class="valor"><?= moeda_br($resumo['cp_valor']) ?></div>
        <div class="detalhe"><?= numero_br($resumo['cp_abertas']) ?> titulo(s)</div>
    </div>

    <div class="cartao vermelho">
        <div class="rotulo">Vencido</div>
        <div class="valor"><?= moeda_br($resumo['cp_vencido']) ?></div>
        <div class="detalhe">Titulos em aberto com vencimento passado</div>
    </div>

    <div class="cartao verde">
        <div class="rotulo">Pago no mes</div>
        <div class="valor"><?= moeda_br($resumo['cp_pago_mes']) ?></div>
        <div class="detalhe">Baixas do mes corrente</div>
    </div>

    <div class="cartao">
        <div class="rotulo">Resultado do filtro</div>
        <div class="valor"><?= numero_br($total['total']) ?></div>
        <div class="detalhe"><?= moeda_br($total['valor']) ?> em titulos</div>
    </div>
</div>

<div class="painel">
    <div class="painel-cabecalho">
        <h3>Contas a pagar</h3>

        <div class="acoes-ficha">
            <a class="botao secundario pequeno" href="<?= site_url('financeiro') ?>">Painel</a>
            <a class="botao secundario pequeno" href="<?= site_url('financeiro/relatorios?tipo=cp') ?>">Relatório</a>
            <?php if ($pode_editar): ?>
                <a class="botao pequeno" href="<?= site_url('financeiro/conta_pagar_novo') ?>">+ Novo Título</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="painel-corpo">
        <form method="get" action="<?= site_url('financeiro/contas_pagar') ?>" class="filtros cp-filtros">
            <label class="filtro-item">
                <span class="filtro-titulo">Fornecedor</span>
                <input type="text" name="fornecedor_nome" value="<?= html_escape($filtros['fornecedor_nome']) ?>" placeholder="Fornecedor...">
            </label>

            <label class="filtro-item">
                <span class="filtro-titulo">Situação</span>
                <select name="situacao">
                    <option value="">Todas</option>
                    <option value="aberta"    <?= $filtros['situacao'] === 'aberta' ? 'selected' : '' ?>>Aberta</option>
                    <option value="vencido"   <?= $filtros['situacao'] === 'vencido' ? 'selected' : '' ?>>Aberta e vencida</option>
                    <option value="baixada"   <?= $filtros['situacao'] === 'baixada' ? 'selected' : '' ?>>Baixada</option>
                    <option value="cancelada" <?= $filtros['situacao'] === 'cancelada' ? 'selected' : '' ?>>Cancelada</option>
                </select>
            </label>

            <label class="filtro-item">
                <span class="filtro-titulo">Centro de custo</span>
                <select name="centro_custo">
                    <option value="">Todos</option>
                    <?php foreach ($centros as $c): ?>
                        <option value="<?= (int) $c['codigo'] ?>" <?= (int) $c['codigo'] === (int) $filtros['centro_custo'] ? 'selected' : '' ?>>
                            <?= html_escape($c['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="filtro-item">
                <span class="filtro-titulo">Forma de recebimento</span>
                <select name="forma_recebimento">
                    <option value="">Todas</option>
                    <?php foreach ($dominios['forma_recebimento'] as $d): ?>
                        <option value="<?= (int) $d['codigo'] ?>" <?= (int) $d['codigo'] === (int) $filtros['forma_recebimento'] ? 'selected' : '' ?>>
                            <?= html_escape($d['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="filtro-item">
                <span class="filtro-titulo">Tipo de documento</span>
                <select name="documento_recebimento">
                    <option value="">Todos</option>
                    <?php foreach ($dominios['documento'] as $d): ?>
                        <option value="<?= (int) $d['codigo'] ?>" <?= (int) $d['codigo'] === (int) $filtros['documento_recebimento'] ? 'selected' : '' ?>>
                            <?= html_escape($d['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="filtro-item">
                <span class="filtro-titulo">Setor da despesa</span>
                <select name="portador_setor">
                    <option value="">Todos</option>
                    <?php foreach ($setores as $s): ?>
                        <option value="<?= (int) $s['id'] ?>" <?= (int) $s['id'] === (int) $filtros['portador_setor'] ? 'selected' : '' ?>>
                            <?= html_escape($s['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="filtro-item">
                <span class="filtro-titulo">Banco</span>
                <select name="banco">
                    <option value="">Todos</option>
                    <?php foreach ($bancos as $b): ?>
                        <option value="<?= html_escape($b['codigo']) ?>" <?= (string) $b['codigo'] === $filtros['banco'] ? 'selected' : '' ?>>
                            <?= html_escape($b['codigo'] . ' - ' . $b['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="filtro-item">
                <span class="filtro-titulo">Agência</span>
                <select name="agencia">
                    <option value="">Todas</option>
                    <?php foreach ($agencias as $a): ?>
                        <option value="<?= html_escape($a['agencia']) ?>" <?= (string) $a['agencia'] === $filtros['agencia'] ? 'selected' : '' ?>>
                            <?= html_escape($a['agencia'] . ($a['nome'] ? ' - ' . $a['nome'] : '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="filtro-item">
                <span class="filtro-titulo">Conta</span>
                <select name="conta">
                    <option value="">Todas</option>
                    <?php foreach ($contas as $c): ?>
                        <option value="<?= html_escape($c['conta']) ?>" <?= (string) $c['conta'] === $filtros['conta'] ? 'selected' : '' ?>>
                            <?= html_escape($c['conta'] . ($c['titular'] ? ' - ' . $c['titular'] : '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="filtro-item">
                <span class="filtro-titulo">Retirou do caixa</span>
                <select name="ret_caixa">
                    <option value="">Todas</option>
                    <option value="1" <?= $filtros['ret_caixa'] === '1' ? 'selected' : '' ?>>Sim</option>
                    <option value="0" <?= $filtros['ret_caixa'] === '0' ? 'selected' : '' ?>>Não</option>
                </select>
            </label>

            <label class="filtro-item">
                <span class="filtro-titulo">Pagamento de</span>
                <input type="date" name="pagamento_de" value="<?= html_escape($filtros['pagamento_de']) ?>">
            </label>

            <label class="filtro-item">
                <span class="filtro-titulo">Pagamento até</span>
                <input type="date" name="pagamento_ate" value="<?= html_escape($filtros['pagamento_ate']) ?>">
            </label>

            <label class="filtro-item">
                <span class="filtro-titulo">Vencimento de</span>
                <input type="date" name="venc_de" value="<?= html_escape($filtros['venc_de']) ?>">
            </label>

            <label class="filtro-item">
                <span class="filtro-titulo">Vencimento até</span>
                <input type="date" name="venc_ate" value="<?= html_escape($filtros['venc_ate']) ?>">
            </label>

            <div class="filtro-acoes">
                <button type="submit" class="botao secundario">Pesquisar</button>

                <?php if ($tem_filtro): ?>
                    <a class="botao secundario" href="<?= site_url('financeiro/contas_pagar') ?>">Limpar</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="tabela-wrap">
        <table class="tabela cp-tabela">
            <thead>
                <tr>
                    <th style="width:90px">Titulo</th>
                    <th style="min-width:240px">Fornecedor</th>
                    <th style="width:100px">Vencimento</th>
                    <th style="width:100px">PAGAMENTO</th>
                    <th style="width:100px">Data da baixa</th>
                    <th>Centro de custo</th>
                    <th class="num" style="width:95px">Valor</th>
                    <th class="num" style="width:100px">Valor pago</th>
                    <th class="centro" style="width:90px">Situação</th>
                    <th class="num" style="width:80px">Parcelas</th>
                    <th class="centro" style="width:130px">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($registros)): ?>
                    <tr><td colspan="11" class="vazio">Nenhum titulo encontrado.</td></tr>
                <?php else: ?>
                    <?php foreach ($registros as $r): ?>
                        <tr>
                            <td>
                                <a href="<?= site_url('financeiro/conta_pagar_editar/' . (! empty($r['id_primeira']) ? $r['id_primeira'] : $r['id'])) ?>">
                                    <strong><?= (int) $r['numero'] ?>/<?= (int) $r['parcela'] ?></strong>
                                </a>
                            </td>
                            <td>
                                <?= html_escape($r['fornecedor_nome'] ? $r['fornecedor_nome'] : 'Sem fornecedor') ?>
                                <div class="ajuda"><strong>Descrição:</strong> <?= html_escape(mb_substr($r['historico'] ? $r['historico'] : '', 0, 80)) ?></div>
                            </td>
                            <td>
                                <?= data_br($r['vencimento']) ?>
                                <?php if ((int) $r['situacao'] === 1 && ! empty($r['vencimento']) && $r['vencimento'] < date('Y-m-d')): ?>
                                    <div class="ajuda" style="color:var(--vermelho)">vencido</div>
                                <?php endif; ?>
                            </td>
                            <td><?= ! empty($r['data_pagamento']) ? data_br($r['data_pagamento']) : '' ?></td>
                            <td><?= ! empty($r['data_baixa']) ? data_br($r['data_baixa']) : ( ! empty($r['data_pagamento']) ? data_br($r['data_pagamento']) : '') ?></td>
                            <td><?= html_escape($r['centro_custo_nome'] ? $r['centro_custo_nome'] : '') ?></td>
                            <td class="num"><strong><?= moeda_br($r['valor']) ?></strong></td>
                            <td class="num"><?= ! empty($r['valor_pago']) ? moeda_br($r['valor_pago']) : '' ?></td>
                            <td class="centro"><?= cp_situacao_badge($r['situacao']) ?></td>
                            <td class="num"><?= (int) $r['total_parcelas'] ?></td>
                            <td class="centro">
                                <a class="botao secundario pequeno" href="<?= site_url('financeiro/conta_pagar_editar/' . (! empty($r['id_primeira']) ? $r['id_primeira'] : $r['id'])) ?>">Abrir</a>
                                <?php if ((int) $r['situacao'] === 1): ?>
                                    <a class="botao pequeno" href="<?= site_url('financeiro/conta_pagar_baixar/' . $r['id']) ?>">Baixar</a>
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
        'base'  => site_url('financeiro/contas_pagar'),
        'extra' => $pagamento_extra,
    )); ?>
</div>
