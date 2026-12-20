<?php
$pode_editar = in_array($usuario['perfil'], array(PERFIL_ADMIN, PERFIL_GESTOR), TRUE);
$link_cr = $pode_editar ? 'financeiro/conta_receber_editar/' : 'financeiro/conta_receber_ver/';

$tem_filtro = $filtros['numero'] > 0
           || $filtros['cliente_nome'] !== '' || $filtros['situacao'] !== ''
           || $filtros['forma_recebimento_codigo'] > 0
           || $filtros['nota_fiscal'] !== '' || $filtros['chamado'] !== ''
           || $filtros['banco'] !== '' || $filtros['agencia'] !== '' || $filtros['conta'] !== ''
           || $filtros['ret_caixa'] !== ''
           || $filtros['lancamento_de'] !== '' || $filtros['lancamento_ate'] !== ''
           || $filtros['venc_de'] !== '' || $filtros['venc_ate'] !== ''
           || $filtros['pagamento_de'] !== '' || $filtros['pagamento_ate'] !== ''
           || $filtros['arquivada'] !== '';

function cr_situacao_badge($situacao)
{
    if ($situacao === 'baixada') { return '<span class="badge ok">Baixada</span>'; }
    if ($situacao === 'cancelada') { return '<span class="badge off">Cancelada</span>'; }

    return '<span class="badge alerta">Aberta</span>';
}

$pag_extra = array(
    'numero'                   => $filtros['numero'] > 0 ? $filtros['numero'] : '',
    'cliente_nome'             => $filtros['cliente_nome'],
    'situacao'                 => $filtros['situacao'],
    'forma_recebimento_codigo' => $filtros['forma_recebimento_codigo'] > 0 ? $filtros['forma_recebimento_codigo'] : '',
    'nota_fiscal'              => $filtros['nota_fiscal'],
    'chamado'                  => $filtros['chamado'],
    'banco'                    => $filtros['banco'],
    'agencia'                  => $filtros['agencia'],
    'conta'                    => $filtros['conta'],
    'ret_caixa'                => $filtros['ret_caixa'],
    'lancamento_de'            => $filtros['lancamento_de'],
    'lancamento_ate'           => $filtros['lancamento_ate'],
    'venc_de'                  => $filtros['venc_de'],
    'venc_ate'                 => $filtros['venc_ate'],
    'pagamento_de'             => $filtros['pagamento_de'],
    'pagamento_ate'            => $filtros['pagamento_ate'],
    'arquivada'                => $filtros['arquivada'],
);
?>
<style>
.cartoes { gap:10px; }
.cartoes .cartao { padding:10px 12px; }
.cartoes .cartao .rotulo { font-size:10px; }
.cartoes .cartao .valor { font-size:18px; }
.cartoes .cartao .detalhe { font-size:10px; margin-top:4px; }
.filtros.cr-filtros { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); align-items:end; font-size:11px; gap:12px 16px; }
.filtros.cr-filtros input, .filtros.cr-filtros select { height:32px; font-size:11px; width:100%; min-width:0; box-sizing:border-box; }
.cr-filtros .filtro-item { display:flex; flex-direction:column; gap:3px; min-width:0; }
.cr-filtros .filtro-titulo { font-size:10px; color:#2c3e50; font-weight:700; text-transform:uppercase; letter-spacing:.2px; }
.cr-filtros .filtro-acoes { display:flex; gap:10px; align-items:flex-end; }
.cr-filtros .filtros-cliente { grid-column: 1 / -1; display:grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 12px 16px; align-items:end; font-size:10.5px; }
.cr-filtros .filtros-cliente .filtro-cliente { grid-column: span 3; min-width: 0; }
.cr-filtros .filtros-bancos { grid-column: 1 / -1; display:grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 12px 16px; align-items:end; font-size:10.5px; }
.cr-filtros .filtros-bancos .filtro-banco,
.cr-filtros .filtros-bancos .filtro-agencia { grid-column: span 3; min-width: 0; }
.cr-filtros .filtros-bancos .filtro-conta { grid-column: span 4; min-width: 0; }
.cr-filtros .filtros-bancos .filtro-entrou { grid-column: span 2; min-width: 0; }
.cr-filtros .filtros-bancos input, .cr-filtros .filtros-bancos select { height:32px; font-size:inherit; font-family:inherit; }
.cr-filtros .filtros-bancos .filtro-titulo { font-size:9.5px; }
.cr-filtros .filtros-acoes-linha { grid-column: 1 / -1; display:grid; grid-template-columns: 1fr 1.3fr 1fr auto; gap: 8px 10px; align-items:end; }
.cr-filtros .filtros-cliente input, .cr-filtros .filtros-cliente select { height:32px; font-size:inherit; font-family:inherit; }
.cr-filtros .filtros-cliente .filtro-titulo { font-size:9.5px; }
@media (max-width: 1100px) { .cr-filtros .filtros-cliente { grid-template-columns: repeat(3, minmax(0, 1fr)); } .cr-filtros .filtros-bancos { grid-template-columns: repeat(3, minmax(0, 1fr)); } .cr-filtros .filtros-bancos .filtro-banco, .cr-filtros .filtros-bancos .filtro-agencia, .cr-filtros .filtros-bancos .filtro-entrou { grid-column: span 1; } .cr-filtros .filtros-bancos .filtro-conta { grid-column: span 2; } }
@media (max-width: 600px)  { .cr-filtros .filtros-cliente { grid-template-columns: repeat(2, minmax(0, 1fr)); } .cr-filtros .filtros-cliente .filtro-cliente { grid-column: span 2; } .cr-filtros .filtros-bancos { grid-template-columns: repeat(2, minmax(0, 1fr)); } .cr-filtros .filtros-bancos .filtro-conta { grid-column: span 2; } }
.cr-filtros .filtros-datas { grid-column: 1 / -1; display:grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 12px 16px; align-items:end; }
.cr-filtros .filtros-datas input[type=date] { height:32px; font-size:10.5px; padding:0 3px; }
.cr-filtros .filtros-datas .filtro-titulo { font-size:9.5px; }
@media (max-width: 1100px) { .cr-filtros .filtros-datas { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 600px)  { .cr-filtros .filtros-datas { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 1100px) { .filtros.cr-filtros { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
@media (max-width: 600px)  { .filtros.cr-filtros { grid-template-columns:1fr; } }
.cr-filtros .botao.limpar { background:#c6d2de; color:#2c3e50; border-color:#c6d2de; }
.cr-filtros .botao.limpar:hover { background:#b6c2cf; }
.tabela.cr-tabela { font-size:11px; }
.tabela.cr-tabela thead th { padding:6px 8px; font-size:10px; }
.tabela.cr-tabela tbody td { padding:5px 8px; }
.cr-resultados { overflow:auto; }
.cr-resultados thead th { position:sticky; top:0; z-index:2; }
.tabela.cr-tabela td.descricao { min-width:280px; white-space:normal; }
#modal-baixar-cr .form-grid { display:grid; grid-template-columns: repeat(6, 1fr); gap:10px 12px; align-items:start; }
#modal-baixar-cr .form-grid .campo.full { grid-column: 1 / -1; }
#modal-baixar-cr .form-grid .campo.metade { grid-column: span 3; min-width:0; }
#modal-baixar-cr .form-grid .campo.meio { grid-column: span 2; min-width:0; }
#modal-baixar-cr .form-grid .campo.um { grid-column: span 1; min-width:0; }
</style>

<div class="cartoes">
    <div class="cartao verde">
        <div class="rotulo">Em aberto</div>
        <div class="valor"><?= moeda_br($resumo['cr_valor']) ?></div>
        <div class="detalhe"><?= numero_br($resumo['cr_abertas']) ?> título(s)</div>
    </div>

    <div class="cartao vermelho">
        <div class="rotulo">Vencido</div>
        <div class="valor"><?= moeda_br($resumo['cr_vencido']) ?></div>
        <div class="detalhe">Títulos em aberto com vencimento passado</div>
    </div>

    <div class="cartao">
        <div class="rotulo">Resultado do filtro</div>
        <div class="valor"><?= numero_br($total['total']) ?></div>
        <div class="detalhe"><?= moeda_br($total['valor']) ?> em títulos</div>
    </div>

    <div class="cartao amarelo">
        <div class="rotulo">Saldo em caixa</div>
        <div class="valor"><?= moeda_br($resumo['caixa']) ?></div>
        <div class="detalhe">Último fechamento</div>
    </div>
</div>

<div class="painel">
    <div class="painel-cabecalho">
        <h3>Contas a receber</h3>

        <div class="acoes-ficha">
            <a class="botao secundario pequeno" href="<?= site_url('financeiro') ?>">Painel</a>
            <a class="botao secundario pequeno" href="<?= site_url('financeiro/relatorios?tipo=cr') ?>">Relatório</a>
            <?php if ($pode_editar): ?>
                <a class="botao pequeno" href="<?= site_url('financeiro/conta_receber_novo') ?>">+ Novo Título</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="painel-corpo">
        <form method="get" action="<?= site_url('financeiro/contas_receber') ?>" class="filtros cr-filtros">
            <div class="filtros-cliente">
                <label class="filtro-item filtro-cliente">
                    <span class="filtro-titulo">Cliente</span>
                    <input type="text" name="cliente_nome" value="<?= html_escape($filtros['cliente_nome']) ?>" placeholder="Nome do cliente...">
                </label>

                <label class="filtro-item">
                    <span class="filtro-titulo">Nº da Conta a Receber</span>
                    <input type="text" name="numero" inputmode="numeric" value="<?= $filtros['numero'] > 0 ? (int) $filtros['numero'] : '' ?>" placeholder="Nº da conta...">
                </label>

                <label class="filtro-item">
                    <span class="filtro-titulo">Nota Fiscal</span>
                    <input type="text" name="nota_fiscal" value="<?= html_escape($filtros['nota_fiscal']) ?>" placeholder="Nota fiscal...">
                </label>

                <label class="filtro-item">
                    <span class="filtro-titulo">Nº do Chamado</span>
                    <input type="text" name="chamado" value="<?= html_escape($filtros['chamado']) ?>" placeholder="Chamado / OS...">
                </label>
            </div>

            <div class="filtros-bancos">
                <label class="filtro-item filtro-banco">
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

                <label class="filtro-item filtro-agencia">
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

                <label class="filtro-item filtro-conta">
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

                <label class="filtro-item filtro-entrou">
                    <span class="filtro-titulo">Entrou no caixa</span>
                    <select name="ret_caixa">
                        <option value="">Todos</option>
                        <option value="1" <?= $filtros['ret_caixa'] === '1' ? 'selected' : '' ?>>Sim</option>
                        <option value="0" <?= $filtros['ret_caixa'] === '0' ? 'selected' : '' ?>>Não</option>
                    </select>
                </label>
            </div>

            <div class="filtros-datas">
                <label class="filtro-item">
                    <span class="filtro-titulo">Lançamento de</span>
                    <input type="date" name="lancamento_de" value="<?= html_escape($filtros['lancamento_de']) ?>">
                </label>

                <label class="filtro-item">
                    <span class="filtro-titulo">Lançamento até</span>
                    <input type="date" name="lancamento_ate" value="<?= html_escape($filtros['lancamento_ate']) ?>">
                </label>

                <label class="filtro-item">
                    <span class="filtro-titulo">Vencimento de</span>
                    <input type="date" name="venc_de" value="<?= html_escape($filtros['venc_de']) ?>">
                </label>

                <label class="filtro-item">
                    <span class="filtro-titulo">Vencimento até</span>
                    <input type="date" name="venc_ate" value="<?= html_escape($filtros['venc_ate']) ?>">
                </label>

                <label class="filtro-item">
                    <span class="filtro-titulo">Pagamento de</span>
                    <input type="date" name="pagamento_de" value="<?= html_escape($filtros['pagamento_de']) ?>">
                </label>

                <label class="filtro-item">
                    <span class="filtro-titulo">Pagamento até</span>
                    <input type="date" name="pagamento_ate" value="<?= html_escape($filtros['pagamento_ate']) ?>">
                </label>
            </div>

            <div class="filtros-acoes-linha">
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
                    <span class="filtro-titulo">Forma de recebimento</span>
                    <select name="forma_recebimento_codigo">
                        <option value="">Todas</option>
                        <?php foreach ($dominios['forma_recebimento'] as $d): ?>
                            <option value="<?= (int) $d['codigo'] ?>" <?= (int) $d['codigo'] === (int) $filtros['forma_recebimento_codigo'] ? 'selected' : '' ?>>
                                <?= html_escape($d['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label class="filtro-item">
                    <span class="filtro-titulo">Arquivada</span>
                    <select name="arquivada">
                        <option value="">Todas</option>
                        <option value="N" <?= $filtros['arquivada'] === 'N' ? 'selected' : '' ?>>Somente ativos</option>
                        <option value="S" <?= $filtros['arquivada'] === 'S' ? 'selected' : '' ?>>Somente arquivados</option>
                    </select>
                </label>

                <div class="filtro-acoes">
                    <button type="submit" class="botao secundario">Pesquisar</button>
                    <?php if ($tem_filtro): ?>
                        <a class="botao secundario limpar" href="<?= site_url('financeiro/contas_receber') ?>">Limpar</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <div class="tabela-wrap cr-resultados" id="cr-resultados">
        <table class="tabela cr-tabela">
            <thead>
                <tr>
                    <th style="width:95px">Título</th>
                    <th style="width:90px">Emissão</th>
                    <th>Cliente</th>
                    <th style="width:110px">Documento</th>
                    <th style="width:75px">OS</th>
                    <th style="width:100px">Vencimento</th>
                    <th class="num" style="width:105px">Valor</th>
                    <th class="num" style="width:105px">Líquido</th>
                    <th class="centro" style="width:95px">Situação</th>
                    <th class="centro" style="width:140px">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($registros)): ?>
                    <tr><td colspan="10" class="vazio">Nenhum título encontrado.</td></tr>
                <?php else: ?>
                    <?php foreach ($registros as $r): ?>
                        <tr>
                            <td>
                                <a href="<?= site_url($link_cr . $r['codigo']) ?>">
                                    <strong><?= (int) $r['codigo'] ?>/<?= (int) $r['parcela'] ?></strong>
                                </a>
                                <?php if (bd_bool($r['arquivada'])): ?>
                                    <div class="ajuda">arquivado</div>
                                <?php endif; ?>
                            </td>
                            <td><?= data_br($r['data_emissao']) ?></td>
                            <td class="descricao">
                                <?= html_escape($r['cliente_nome'] ? $r['cliente_nome'] : 'Sem cliente') ?>
                                <?php if ( ! empty($r['historico'])): ?>
                                    <div class="ajuda"><?= html_escape(mb_substr($r['historico'], 0, 60)) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?= html_escape($r['numero_documento'] ? $r['numero_documento'] : '-') ?></td>
                            <td><?= html_escape($r['chamado_numero'] ? $r['chamado_numero'] : '-') ?></td>
                            <td>
                                <?= data_br($r['data_vencimento']) ?>
                                <?php if ($r['situacao'] === 'aberta' && ! empty($r['data_vencimento']) && $r['data_vencimento'] < date('Y-m-d')): ?>
                                    <div class="ajuda" style="color:var(--vermelho)">vencido</div>
                                <?php endif; ?>
                            </td>
                            <td class="num"><?= moeda_br($r['valor']) ?></td>
                            <td class="num"><strong><?= moeda_br($r['vliq']) ?></strong></td>
                            <td class="centro"><?= cr_situacao_badge($r['situacao']) ?></td>
                            <td class="centro">
                                <a class="botao sucesso pequeno" href="<?= site_url($link_cr . $r['codigo']) ?>">Abrir</a>
                                <?php if ($r['situacao'] === 'aberta' && $pode_editar): ?>
                                    <button type="button" class="botao pequeno btn-baixar-cr-lista" data-id="<?= (int) $r['codigo'] ?>">Baixar Conta</button>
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
        'base'  => site_url('financeiro/contas_receber'),
        'extra' => $pag_extra,
    )); ?>
</div>

<script>
(function () {
    // Limita o resultado da pesquisa a 4 registros visiveis; o restante rola.
    var wrap = document.getElementById('cr-resultados');
    if (!wrap) { return; }

    var tabela = wrap.querySelector('table');
    var linhas = tabela ? tabela.querySelectorAll('tbody tr') : [];
    var limite = 4;

    function ajustar() {
        if (!tabela || !linhas.length) { return; }

        var thead = tabela.querySelector('thead');
        var alturaHead = thead ? thead.getBoundingClientRect().height : 0;
        var altura = alturaHead;
        var count = 0;

        for (var i = 0; i < linhas.length && count < limite; i++) {
            altura += linhas[i].getBoundingClientRect().height;
            count++;
        }

        if (count > 0) {
            wrap.style.maxHeight = Math.ceil(altura + 2) + 'px';
        }
    }

    ajustar();
    window.addEventListener('resize', ajustar);
})();
</script>

<!-- Modal de baixa (mesmo modal da conta a receber) -->
<div class="modal-confirmacao modal-fechamento" id="modal-baixar-cr" role="dialog" aria-modal="true" aria-label="Baixar conta a receber">
    <div class="modal-confirmacao-caixa modal-fechamento-caixa" style="overflow:hidden">
        <div id="modal-baixar-cr-conteudo"></div>
    </div>
</div>

<script src="<?= base_url('assets/js/financeiro.js') ?>"></script>
<script>
(function () {
    var modal = document.getElementById('modal-baixar-cr');
    var corpo = document.getElementById('modal-baixar-cr-conteudo');
    var botoes = document.querySelectorAll('.btn-baixar-cr-lista');

    if (!modal || !corpo) { return; }

    function fechar() { modal.classList.remove('visivel'); }

    function ligarBotoes() {
        var fecharBotoes = corpo.querySelectorAll('[data-fechar-modal]');

        for (var i = 0; i < fecharBotoes.length; i++) {
            fecharBotoes[i].addEventListener('click', fechar);
        }
    }

    function executarScripts(container) {
        var scripts = container.querySelectorAll('script');

        for (var i = 0; i < scripts.length; i++) {
            var antigo = scripts[i];
            var novo = document.createElement('script');

            if (antigo.src) {
                novo.src = antigo.src;
            } else {
                novo.textContent = antigo.textContent;
            }

            antigo.parentNode.replaceChild(novo, antigo);
        }
    }

    function abrirBaixa(id) {
        corpo.innerHTML = '<p style="padding:20px">Carregando...</p>';
        modal.classList.add('visivel');

        fetch('<?= rtrim(site_url('financeiro/conta_receber_baixar_modal'), '/') ?>/' + id, {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (resposta) {
            if (!resposta.ok) { throw new Error('erro'); }
            return resposta.text();
        })
        .then(function (html) {
            corpo.innerHTML = html;
            ligarBotoes();
            executarScripts(corpo);

            if (typeof window.moedaLigar === 'function') {
                window.moedaLigar(corpo);
            }

            if (typeof window.financeiroLigar === 'function') {
                window.financeiroLigar();
            }
        })
        .catch(function () {
            corpo.innerHTML = '<p style="padding:20px">Não foi possível carregar o recebimento da conta a receber.</p>';
            ligarBotoes();
        });
    }

    for (var i = 0; i < botoes.length; i++) {
        botoes[i].addEventListener('click', function () {
            abrirBaixa(this.getAttribute('data-id'));
        });
    }
})();
</script>
