<?php
$tem_orcamento = ! empty($registro['orcamento_numero']);
$bloqueado = $tem_orcamento;
$pode_editar = in_array($usuario['perfil'], array(PERFIL_ADMIN, PERFIL_GESTOR), TRUE) && ! $bloqueado;

$total_venda = 0.0;
foreach ($itens as $item) { $total_venda += (float) $item['total_venda']; }

$itens_sem_valor = array();

foreach ($itens as $item)
{
    if ((float) $item['valor_venda'] <= 0)
    {
        $itens_sem_valor[] = (int) $item['numero_item'];
    }
}

$checklist_orcamento = array(
    array(
        'ok'      => ! empty($registro['cliente_id']),
        'titulo'  => 'Cliente informado',
        'detalhe' => ! empty($registro['cliente_id'])
            ? $registro['cliente_nome']
            : 'Informe o cliente na aba Dados (botão Editar).',
    ),
    array(
        'ok'      => ! empty($itens),
        'titulo'  => 'Pelo menos um item no dimensionamento',
        'detalhe' => empty($itens)
            ? 'Inclua produtos nas abas de classificação.'
            : count($itens) . ' item(ns) incluído(s).',
    ),
    array(
        'ok'      => $itens_sem_valor === array(),
        'titulo'  => 'Todos os itens com valor de venda',
        'detalhe' => $itens_sem_valor
            ? 'Itens sem valor de venda: ' . implode(', ', array_slice($itens_sem_valor, 0, 10)) . '.'
            : 'Valores de venda preenchidos.',
    ),
);

$pode_gerar_orcamento = TRUE;

foreach ($checklist_orcamento as $check)
{
    if ( ! $check['ok'])
    {
        $pode_gerar_orcamento = FALSE;
        break;
    }
}

$abas_rotulos = array(
    'dados'        => 'Dados',
    'servicos'     => 'Serviços',
    'materiais'    => 'Materiais',
);

foreach ($classificacoes as $chave => $info)
{
    $abas_rotulos[$chave] = $info['rotulo'];
}

$abas_rotulos['itens']        = 'Itens';
$abas_rotulos['levantamento'] = 'Financeiro';

$partial = isset($classificacoes[$aba])
    ? 'orcamentos/_dim_produtos_classificacao'
    : 'orcamentos/_dim_' . $aba;
?>
<div class="painel">
    <div class="painel-cabecalho">
        <h3>
            Dimensionamento <?= (int) $registro['numero'] ?>
            <?php if ($tem_orcamento): ?>
                <span class="badge ok">Orçamento <?= (int) $registro['orcamento_numero'] ?></span>
            <?php else: ?>
                <span class="badge alerta">Sem orçamento</span>
            <?php endif; ?>
        </h3>

        <div class="acoes-ficha">
            <?php if ($pode_editar): ?>
                <button type="button" class="botao sucesso pequeno" id="btn-editar-dimensionamento"
                        data-url="<?= site_url('orcamentos/dimensionamento_editar/' . $registro['numero']) ?>?modal=1">Editar</button>

                <?php if ( ! $tem_orcamento): ?>
                    <button type="button" class="botao pequeno" id="btn-gerar-orcamento-dim"
                            title="Gera um orçamento comercial com os itens e serviços deste dimensionamento">Gerar Orçamento</button>
                <?php endif; ?>
            <?php endif; ?>

            <button type="button" class="botao secundario pequeno" id="btn-imprimir-dimensionamento">Imprimir</button>
            <a class="botao secundario pequeno" href="<?= site_url('orcamentos/dimensionamentos') ?>">Voltar</a>
        </div>
    </div>

    <div class="painel-corpo">
        <div class="detalhes detalhes-dimensionamento">
            <div class="detalhe detalhe-data">
                <div class="rotulo">Data</div>
                <div class="valor"><?= data_br($registro['data']) ?></div>
            </div>
            <div class="detalhe detalhe-cliente">
                <div class="rotulo">Cliente</div>
                <div class="valor">
                    <?php if ( ! empty($registro['cliente_id'])): ?>
                        <a href="<?= site_url('clientes/ver/' . $registro['cliente_id']) ?>"><?= html_escape($registro['cliente_nome']) ?></a>
                    <?php else: ?>

                    <?php endif; ?>
                </div>
            </div>
            <div class="detalhe detalhe-contato">
                <div class="rotulo">Contato</div>
                <div class="valor"><?= html_escape($registro['contato'] ? $registro['contato'] : '') ?></div>
            </div>
            <div class="detalhe detalhe-chamado">
                <div class="rotulo">Chamado / OS</div>
                <div class="valor">
                    <?php if ( ! empty($registro['chamado_numero'])): ?>
                        <a href="<?= site_url('chamados/ver/' . $registro['chamado_numero']) ?>"><?= html_escape($registro['chamado_numero']) ?></a>
                    <?php else: ?>

                    <?php endif; ?>
                </div>
            </div>
            <div class="detalhe detalhe-orcamento">
                <div class="rotulo">Nº Orçamento/Data</div>
                <div class="valor">
                    <?php if ($tem_orcamento): ?>
                        <a href="<?= site_url('orcamentos/ver/' . $registro['orcamento_numero']) ?>"><?= (int) $registro['orcamento_numero'] ?></a>
                        <?php if ( ! empty($registro['orcamento_data'])): ?>
                            <span class="orcamento-data"><?= data_br($registro['orcamento_data']) ?></span>
                        <?php endif; ?>
                    <?php else: ?>

                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if ($bloqueado && $aba !== 'dados'): ?>
        <div class="alert alert-warning" style="margin:12px 16px 10px;">
            O dimensionamento já gerou o orçamento <?= (int) $registro['orcamento_numero'] ?> e não permite inclusão, alteração ou exclusão.
        </div>
    <?php endif; ?>

    <div class="abas abas-orcamento">
        <?php foreach ($abas_rotulos as $chave => $rotulo): ?>
            <a class="aba <?= $aba === $chave ? 'ativa' : '' ?>" href="<?= site_url('orcamentos/dimensionamento/' . $registro['numero']) ?>?aba=<?= $chave ?>">
                <?= html_escape($rotulo) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="aba-conteudo">
        <?php $this->load->view($partial, array(
            'registro'           => $registro,
            'itens'              => $itens,
            'servicos'           => $servicos,
            'materiais'          => $materiais,
            'pode_editar'        => $pode_editar,
            'bloqueado'          => $bloqueado,
            'total_venda'        => $total_venda,
            'aba'                => $aba,
            'classificacao'      => $classificacao,
            'grupos_disponiveis' => $grupos_disponiveis,
            'subgrupos'          => $subgrupos,
            'produtos'           => $produtos,
            'itens_classificacao'=> $itens_classificacao,
            'filtros'            => $filtros,
            'pag'                => $pag,
        )); ?>
    </div>
</div>

<?php if ($pode_editar && ! $tem_orcamento): ?>
<div class="modal-confirmacao" id="modal-checklist-orcamento" role="dialog" aria-modal="true" aria-labelledby="modal-checklist-orcamento-titulo">
    <div class="modal-confirmacao-caixa" style="width:min(560px, calc(100vw - 32px));">
        <h4 id="modal-checklist-orcamento-titulo">Gerar Orçamento</h4>
        <p style="margin-bottom:10px;">Check list para a geração do orçamento:</p>
        <ul class="checklist-geracao">
            <?php foreach ($checklist_orcamento as $check): ?>
                <li>
                    <span class="badge <?= $check['ok'] ? 'ok' : 'off' ?>"><?= $check['ok'] ? 'OK' : 'Pendente' ?></span>
                    <strong><?= html_escape($check['titulo']) ?></strong>
                    <div class="ajuda"><?= html_escape($check['detalhe']) ?></div>
                </li>
            <?php endforeach; ?>
        </ul>
        <div class="modal-confirmacao-acoes">
            <button type="button" class="botao pequeno" id="checklist-gerar-sim" <?= $pode_gerar_orcamento ? '' : 'disabled' ?>>Gerar Orçamento</button>
            <button type="button" class="botao secundario pequeno" id="checklist-gerar-nao">Cancelar</button>
        </div>
    </div>
</div>

<?= form_open('orcamentos/dimensionamento_gerar_orcamento/' . $registro['numero'], array('id' => 'form-gerar-orcamento-dim', 'style' => 'display:none')) ?>
<?= form_close() ?>

<script>
(function () {
    var abrir = document.getElementById('btn-gerar-orcamento-dim');
    var modal = document.getElementById('modal-checklist-orcamento');
    var sim = document.getElementById('checklist-gerar-sim');
    var nao = document.getElementById('checklist-gerar-nao');
    var form = document.getElementById('form-gerar-orcamento-dim');
    if (!abrir || !modal || !sim || !nao || !form) return;

    function fechar() {
        modal.classList.remove('visivel');
    }

    abrir.addEventListener('click', function () {
        modal.classList.add('visivel');
        nao.focus();
    });

    nao.addEventListener('click', fechar);
document.addEventListener('keydown', function (e) { if (e.key === 'Escape') fechar(); });

    sim.addEventListener('click', function () {
        fechar();
        form.submit();
    });
})();
</script>
<?php endif; ?>

<div class="modal-confirmacao" id="modal-imprimir-dimensionamento" role="dialog" aria-modal="true" aria-labelledby="modal-imprimir-dim-titulo">
    <div class="modal-confirmacao-caixa">
        <h4 id="modal-imprimir-dim-titulo">Imprime com Valor?</h4>
        <div class="modal-confirmacao-acoes">
            <button type="button" class="botao sucesso pequeno" id="imprimir-dim-sim">Sim</button>
            <button type="button" class="botao secundario pequeno" id="imprimir-dim-nao">Não</button>
        </div>
    </div>
</div>
<script>
(function () {
    var abrir = document.getElementById('btn-imprimir-dimensionamento');
    var modal = document.getElementById('modal-imprimir-dimensionamento');
    var sim = document.getElementById('imprimir-dim-sim');
    var nao = document.getElementById('imprimir-dim-nao');
    if (!abrir || !modal || !sim || !nao) return;

    var baseUrl = <?= json_encode(site_url('orcamentos/dimensionamento_imprimir/' . (int) $registro['numero'])) ?>;

    function fechar() {
        modal.classList.remove('visivel');
    }

    function abrirRelatorio(comValor) {
        fechar();
        // A escolha (com/sem valor) e feita aqui; o relatorio abre em tela
        // e o botao Imprimir do relatorio gera o PDF sem perguntar novamente.
        window.open(baseUrl + '?com_valor=' + (comValor ? '1' : '0'), '_blank');
    }

    abrir.addEventListener('click', function () {
        modal.classList.add('visivel');
        sim.focus();
    });

    sim.addEventListener('click', function () { abrirRelatorio(true); });
    nao.addEventListener('click', function () { abrirRelatorio(false); });
    modal.addEventListener('click', function (e) { if (e.target === modal) fechar(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') fechar(); });
})();
</script>

<?php if (!empty($pode_editar)): ?>
<div class="modal-overlay" id="modal-editar-dimensionamento" aria-hidden="true">
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="modal-editar-dim-titulo" style="max-width:1200px;width:96vw;">
        <div class="modal-topo" style="display:none;">
            <h4 id="modal-editar-dim-titulo">Editar dimensionamento</h4>
            <button type="button" class="modal-fechar" id="modal-editar-dim-fechar" aria-label="Fechar">&times;</button>
        </div>
        <div class="modal-conteudo" style="padding:0;">
            <iframe id="modal-editar-dim-frame" src="about:blank" style="width:100%;height:84vh;border:0;display:block;background:#fff;"></iframe>
        </div>
    </div>
</div>
<script>
(function () {
    var btn = document.getElementById('btn-editar-dimensionamento');
    var modal = document.getElementById('modal-editar-dimensionamento');
    var fecharBtn = document.getElementById('modal-editar-dim-fechar');
    var frame = document.getElementById('modal-editar-dim-frame');
    if (!btn || !modal || !fecharBtn || !frame) return;

    function abrir() {
        var url = btn.getAttribute('data-url');
        if (url) frame.src = url;
        modal.classList.add('aberto');
        modal.setAttribute('aria-hidden', 'false');
    }

    function fechar() {
        modal.classList.remove('aberto');
        modal.setAttribute('aria-hidden', 'true');
        frame.src = 'about:blank';
    }

    btn.addEventListener('click', function (e) {
        e.preventDefault();
        abrir();
    });

    // Fecha SOMENTE no botão (não fecha ao clicar fora)
    fecharBtn.addEventListener('click', function () {
        fechar();
    });

    // Bloqueia fechamento por clique fora (não faz nada)
window.addEventListener('message', function (e) {
        var data = e.data || {};
        if (data.type === 'dimensionamento-salvo') {
            fechar();
            window.location.reload();
        } else if (data.type === 'dimensionamento-fechar') {
            fechar();
        }
    });
})();
</script>
<?php endif; ?>

<script src="<?= base_url('assets/js/autocomplete.js') ?>"></script>
<script src="<?= base_url('assets/js/orcamentos.js') ?>"></script>
<script src="<?= base_url('assets/js/orcamentos_dim_levantamento.js') ?>"></script>
