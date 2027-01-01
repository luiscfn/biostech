<?php
$encerrado = bd_bool($registro['encerrado']);
$status_nome = $registro['status_nome'] ? $registro['status_nome'] : '';
$situacao_nome = $registro['situacao_nome'] ? $registro['situacao_nome'] : '';
$total = (float) $registro['valor_material'] + (float) $registro['valor_servico']
       + (float) $registro['valor_mao_obra'] + (float) $registro['material_fixacao']
       + (float) $registro['valor_imposto'] + (float) $registro['acrescimo_custo']
       - (float) $registro['valor_desconto'];

$abas = array(
    'dados'        => 'Dados',
    'cliente'      => 'Cliente',
    'atendimento'  => 'Atendimento',
    'equipamento'  => 'Equipamento',
    'defeitos'     => 'Defeitos',
    'servicos'     => 'Serviços',
    'intervencoes' => 'Intervenções',
    'pecas'        => 'Peças',
    'contatos'     => 'Contatos',
    'financeiro'   => 'Financeiro',
    'encerramento' => 'Encerramento',
    'historico'    => 'Histórico',
);
?>
<div class="painel">
    <div class="painel-cabecalho">
        <h3>
            <?= html_escape($registro['categoria']) ?> <?= html_escape($registro['numero']) ?>
            <span class="badge <?= $registro['categoria'] === 'Chamado' ? 'info' : 'alerta' ?>"><?= html_escape($registro['categoria']) ?></span>
            <span class="badge <?= $encerrado ? 'off' : 'ok' ?>"><?= $encerrado ? 'Encerrado' : $status_nome ?></span>
            <?php if ( ! $encerrado): ?>
                <span class="badge alerta"><?= html_escape($situacao_nome) ?></span>
            <?php endif; ?>
        </h3>

        <div class="acoes-ficha">
            <?php if ( ! $encerrado): ?>
                <button type="button" class="botao sucesso pequeno" id="btn-editar-chamado"
                        data-url="<?= site_url('chamados/editar/' . $registro['numero']) ?>?modal=1">Editar</button>
                <a class="botao secundario pequeno" href="<?= site_url('chamados/status/' . $registro['numero']) ?>">Mudar Status</a>
                <?php if (empty($registro['numero_gerado'])): ?>
                    <?= form_open('chamados/gerar/' . $registro['numero'], array('class' => 'inline', 'data-confirmar-exclusao' => 'Gerar o par Chamado/OS para este registro?')) ?>
                        <button type="submit" class="botao secundario pequeno">Gerar <?= $registro['categoria'] === 'Chamado' ? 'Ordem de Serviço' : 'Chamado' ?></button>
                    <?= form_close() ?>
                <?php endif; ?>
                <a class="botao pequeno" href="<?= site_url('chamados/ver/' . $registro['numero']) ?>?aba=encerramento">Encerrar</a>
            <?php endif; ?>

            <a class="botao secundario pequeno" href="<?= site_url('chamados/imprimir/' . $registro['numero']) ?>" target="_blank">Imprimir</a>
            <a class="botao secundario pequeno" href="<?= site_url('chamados') ?>">Voltar</a>
        </div>
    </div>

    <div class="painel-corpo">
        <div class="detalhes detalhes-cabecalho" style="grid-template-columns: minmax(320px, 2fr) minmax(180px, 1fr) minmax(180px, 1fr);">
            <div class="detalhe">
                <div class="rotulo">Cliente</div>
                <div class="valor">
                    <?php if ( ! empty($registro['cliente_id'])): ?>
                        <a href="<?= site_url('clientes/ver/' . $registro['cliente_id']) ?>"><?= html_escape($registro['cliente_nome']) ?></a>
                    <?php else: ?>
                        &nbsp;
                    <?php endif; ?>
                </div>
            </div>
            <div class="detalhe">
                <div class="rotulo">Abertura</div>
                <div class="valor">
                    <?= data_br($registro['data_abertura']) ?>
                    <?= $registro['hora_abertura'] ? ' as ' . html_escape(substr($registro['hora_abertura'], 0, 5)) : '' ?>
                </div>
            </div>
            <div class="detalhe">
                <div class="rotulo">Orçamento</div>
                <div class="valor">
                    <?php if ( ! empty($registro['orcamento_numero'])): ?>
                        <a href="<?= site_url('orcamentos/ver/' . (int) $registro['orcamento_numero']) ?>"><?= (int) $registro['orcamento_numero'] ?></a>
                    <?php else: ?>
                        &nbsp;
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="abas">
        <?php foreach ($abas as $chave => $rotulo): ?>
            <a class="aba <?= $aba === $chave ? 'ativa' : '' ?>" href="<?= site_url('chamados/ver/' . $registro['numero']) ?>?aba=<?= $chave ?>">
                <?= html_escape($rotulo) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="aba-conteudo">
        <?php $this->load->view('chamados/_' . $aba, array(
            'registro'      => $registro,
            'equipamento'   => $equipamento,
            'equipamento_cadastro' => $equipamento_cadastro,
            'atendimento'   => $atendimento,
            'intervencoes'  => $intervencoes,
            'pecas'         => $pecas,
            'servicos'      => $servicos,
            'contatos'      => $contatos,
            'plano'         => $plano,
            'parcelas'      => $parcelas,
            'contas'        => $contas,
            'eventos'       => $eventos,
            'log'           => $log,
            'tecnicos'      => $tecnicos,
            'dominios'      => $dominios,
            'status_opcoes' => $status_opcoes,
            'situacoes'     => $situacoes,
            'total_previsto'=> $total_previsto,
            'cliente_impedimento' => $cliente_impedimento,
            'usuario_logado' => $usuario,
        )); ?>
    </div>
</div>

<div class="modal-overlay" id="modal-editar-chamado" aria-hidden="true">
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="modal-editar-chamado-titulo" style="max-width:1200px;width:96vw;">
        <div class="modal-topo">
            <h4 id="modal-editar-chamado-titulo" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                Editar <?= html_escape($registro['categoria']) ?> <?= html_escape($registro['numero']) ?>
                <span class="badge ok"><?= html_escape($status_nome) ?></span>
            </h4>
            <button type="button" class="botao secundario pequeno" id="modal-editar-chamado-fechar">Fechar</button>
        </div>
        <div class="modal-conteudo">
            <iframe id="modal-editar-chamado-frame" src="about:blank" title="Editar chamado / OS" style="width:100%;height:80vh;border:0;display:block;background:#fff;"></iframe>
        </div>
    </div>
</div>

<script>
(function () {
    var btn = document.getElementById('btn-editar-chamado');
    var modal = document.getElementById('modal-editar-chamado');
    var fecharBtn = document.getElementById('modal-editar-chamado-fechar');
    var frame = document.getElementById('modal-editar-chamado-frame');
    if (!btn || !modal || !fecharBtn || !frame) return;

    function abrir() {
        var url = btn.getAttribute('data-url');
        if (url) frame.src = url;
        modal.classList.add('aberto');
        modal.setAttribute('aria-hidden', 'false');
    }

    function fechar(recarregar) {
        modal.classList.remove('aberto');
        modal.setAttribute('aria-hidden', 'true');
        frame.src = 'about:blank';
        if (recarregar) window.location.reload();
    }

    btn.addEventListener('click', function (e) {
        e.preventDefault();
        abrir();
    });
    fecharBtn.addEventListener('click', function () { fechar(false); });
    // Fecha somente pelo botao Fechar ou pelo botao Cancelar do formulario.
    window.addEventListener('message', function (e) {
        var data = e.data || {};
        if (data.type === 'fechar-modal-estoque') {
            fechar(!!data.saved);
        }
    });
})();
</script>

<script src="<?= base_url('assets/js/chamados.js') ?>"></script>
