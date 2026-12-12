<?php
$pode_editar = in_array($usuario['perfil'], array(PERFIL_ADMIN, PERFIL_GESTOR), TRUE);
$tem_os      = ! empty($registro['chamado_numero']);
$impedimentos_exclusao = $pode_editar
    ? $this->orcamentos_model->impedimentos_exclusao((int) $registro['numero'])
    : array();
$impedimentos_exclusao_servicos_valores = array();

if ($pode_editar && ! empty($servicos_valores))
{
    foreach ($servicos_valores as $servico_valor)
    {
        $servico_id = (int) $servico_valor['id'];
        $impedimentos_exclusao_servicos_valores[$servico_id] =
            $this->orcamentos_model->impedimentos_exclusao_servico_valor($servico_id);
    }
}

$abas_rotulos = array(
    'dados'            => 'Dados',
    'servicos'         => 'Servicos a executar',
    'itens'            => 'Pecas e Materiais',
    'servicos_valores' => 'Servicos com valor',
    'financeiro'       => 'Financeiro',
    'contatos'         => 'Contatos',
    'log'              => 'Historico',
);
?>
<div class="painel orcamento">
    <div class="painel-cabecalho">
        <h3>
            Orcamento <?= (int) $registro['numero'] ?>
            <?php if ((int) $registro['situacao'] === 5): ?>
                <span class="badge off">Encerrado</span>
            <?php elseif ((int) $registro['situacao'] === 4): ?>
                <span class="badge ok">Concluido</span>
            <?php elseif ($registro['situacao'] !== NULL): ?>
                <span class="badge alerta"><?= html_escape($registro['situacao_nome']) ?></span>
            <?php endif; ?>

            <?php if ((int) $registro['resultado'] === 1): ?>
                <span class="badge ok">Aprovado</span>
            <?php elseif (in_array((int) $registro['resultado'], array(2, 6, 7), TRUE)): ?>
                <span class="badge off"><?= html_escape($registro['resultado_nome']) ?></span>
            <?php elseif ($registro['resultado'] !== NULL): ?>
                <span class="badge info"><?= html_escape($registro['resultado_nome']) ?></span>
            <?php endif; ?>
        </h3>

        <div class="acoes-ficha">
            <?php if ($pode_editar): ?>
                <button type="button" class="botao secundario pequeno" id="btn-status-dados">Alterar Status / Datas</button>
                <button type="button" class="botao secundario pequeno" id="btn-editar-dados">Editar Dados</button>

                <?php if ( ! $tem_os): ?>
                    <?php
                        $pode_gerar_chamado = in_array((int) $registro['situacao'], array(4, 5), true)
                            && (int) $registro['resultado'] === 1
                            && ! empty($registro['data_envio'])
                            && ! empty($registro['data_aprovacao'])
                            && ! empty($registro['cliente_id']);
                    ?>
                    <?= form_open('orcamentos/gerar_chamado/' . $registro['numero'], array('id' => 'form-gerar-chamado', 'style' => 'display:inline')) ?>
                        <button type="submit" class="botao pequeno"<?= $pode_gerar_chamado ? '' : ' disabled' ?>
                                title="Requisitos: sem OS vinculada, Concluído ou Encerrado e Aprovado, datas de envio, aprovação e cliente preenchidos.">Gerar Chamado</button>
                    <?= form_close() ?>
                <?php else: ?>
                    <button type="button" class="botao pequeno" disabled title="Já existe chamado/OS vinculado a este orçamento.">Gerar Chamado</button>
                <?php endif; ?>
            <?php endif; ?>

            <a class="botao secundario pequeno" href="<?= site_url('orcamentos/imprimir/' . $registro['numero']) ?>" target="_blank">Imprimir</a>
            <a class="botao secundario pequeno" href="<?= site_url('orcamentos') ?>">Voltar</a>
        </div>
    </div>

    <div class="painel-corpo">
        <div class="detalhes">
            <div class="detalhe">
                <div class="rotulo">Cliente</div>
                <div class="valor">
                    <?php if ( ! empty($registro['cliente_id'])): ?>
                        <a href="<?= site_url('clientes/ver/' . $registro['cliente_id']) ?>"><?= html_escape($registro['cliente_nome']) ?></a>
                        <?php if ($registro['cliente_fantasia']): ?>
                            <div class="ajuda"><?= html_escape($registro['cliente_fantasia']) ?></div>
                        <?php endif; ?>
                    <?php else: ?>
                        <?= html_escape($registro['atencao'] ? $registro['atencao'] : '-') ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="detalhe">
                <div class="rotulo">Atencao</div>
                <div class="valor"><?= html_escape($registro['atencao'] ? $registro['atencao'] : '-') ?></div>
            </div>

            <div class="detalhe">
                <div class="rotulo">Data</div>
                <div class="valor"><?= data_br($registro['data']) ?></div>
            </div>

            <div class="detalhe">
                <div class="rotulo">Chamado / OS</div>
                <div class="valor">
                    <?php if ($tem_os): ?>
                        <a href="<?= site_url('chamados/ver/' . $registro['chamado_numero']) ?>"><?= html_escape($registro['chamado_numero']) ?></a>
                    <?php elseif ( ! empty($registro['chamado_numero_legado'])): ?>
                        <span title="OS nao existente na base de chamados"><?= html_escape($registro['chamado_numero_legado']) ?></span>
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </div>
            </div>

            <div class="detalhe">
                <div class="rotulo">Orc. Dim</div>
                <div class="valor">
                    <?php if ( ! empty($registro['dimensionamento_numero'])): ?>
                        <a href="<?= site_url('orcamentos/dimensionamento/' . $registro['dimensionamento_numero']) ?>"><?= (int) $registro['dimensionamento_numero'] ?></a>
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>

    <div class="abas abas-orcamento">
        <?php foreach ($abas_rotulos as $chave => $rotulo): ?>
            <a class="aba <?= $aba === $chave ? 'ativa' : '' ?>" href="<?= site_url('orcamentos/ver/' . $registro['numero']) ?>?aba=<?= $chave ?>">
                <?= html_escape($rotulo) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="aba-conteudo aba-conteudo-orcamento">
        <?php $this->load->view('orcamentos/_' . $aba, array(
            'registro'         => $registro,
            'itens'            => $itens,
            'servicos'         => $servicos,
            'servicos_valores' => $servicos_valores,
            'contatos'         => $contatos,
            'log'              => $log,
            'funcionarios'     => $funcionarios,
            'pode_editar'      => $pode_editar,
            'impedimentos_exclusao' => $impedimentos_exclusao,
            'impedimentos_exclusao_servicos_valores' => $impedimentos_exclusao_servicos_valores,
        )); ?>
    </div>
</div>

<?php if ( ! $tem_os && $pode_editar): ?>
    <div class="modal-confirmacao" id="modal-gerar-chamado" aria-hidden="true">
        <div class="modal-confirmacao-caixa">
            <h4>Gerar chamado</h4>
            <p>Deseja gerar o chamado a partir deste orcamento?</p>
            <div class="modal-confirmacao-acoes">
                <button type="button" class="botao" id="confirmar-gerar-chamado">Sim</button>
                <button type="button" class="botao secundario" id="cancelar-gerar-chamado">Não</button>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if ($pode_editar): ?>
<?php endif; ?>

<?php if ($pode_editar): ?>
    <div class="modal-confirmacao" id="modal-status-dados" aria-hidden="true" style="padding:16px;">
        <div class="modal-confirmacao-caixa" style="max-width:1200px; width:min(98vw,1200px); max-height:92vh; overflow-y:auto; text-align:left;">
            <?php $this->load->view('orcamentos/status', array(
                'registro'  => $registro,
                'situacoes' => $situacoes,
                'resultados'=> $resultados,
                'no_modal'  => true,
            )); ?>
        </div>
    </div>
    <div class="modal-confirmacao" id="modal-editar-dados" aria-hidden="true" style="padding:16px;">
        <div class="modal-confirmacao-caixa" style="max-width:1200px; width:min(98vw,1200px); max-height:92vh; overflow-y:auto; text-align:left;">
            <?php $this->load->view('orcamentos/form', array('registro'=>$registro,'finalidades'=>$finalidades,'condicoes_pagamento'=>$condicoes_pagamento,'no_modal'=>true)); ?>
        </div>
    </div>
    <div class="modal-confirmacao" id="modal-confirmar-dados" aria-hidden="true">
        <div class="modal-confirmacao-caixa">
            <h4>Confirmação</h4>
            <p>Confirma alteração do orçamento?</p>
            <div class="modal-confirmacao-acoes">
                <button type="button" class="botao" id="confirmar-dados-sim">Sim</button>
                <button type="button" class="botao secundario" id="confirmar-dados-nao">Não</button>
            </div>
        </div>
    </div>
<?php endif; ?>

<script src="<?= base_url('assets/js/autocomplete.js') ?>"></script>
<script src="<?= base_url('assets/js/orcamentos.js') ?>"></script>
<script src="<?= base_url('assets/js/orcamentos_financeiro.js') ?>"></script>
<script>
(function () {
    // Gerar chamado
    var formGerar = document.getElementById('form-gerar-chamado');
    var modalGerar = document.getElementById('modal-gerar-chamado');
    if (formGerar && modalGerar) {
        var btnSimG = document.getElementById('confirmar-gerar-chamado');
        var btnNaoG = document.getElementById('cancelar-gerar-chamado');
        function fecharG() { modalGerar.classList.remove('visivel'); }
        formGerar.addEventListener('submit', function (e) { e.preventDefault(); modalGerar.classList.add('visivel'); });
        if (btnNaoG) btnNaoG.addEventListener('click', fecharG);
        modalGerar.addEventListener('click', function (e) { if (e.target === modalGerar) fecharG(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') fecharG(); });
        if (btnSimG) btnSimG.addEventListener('click', function () { fecharG(); formGerar.submit(); });
    }


    // Alterar status / datas modal
    var btnStatusDados = document.getElementById('btn-status-dados');
    var modalStatusDados = document.getElementById('modal-status-dados');
    function fecharStatusDados() { if (modalStatusDados) modalStatusDados.classList.remove('visivel'); }
    if (btnStatusDados && modalStatusDados) {
        btnStatusDados.addEventListener('click', function () { modalStatusDados.classList.add('visivel'); });
    }
    var btnCancelarStatusModal = document.getElementById('btn-cancelar-status-modal');
    if (btnCancelarStatusModal && modalStatusDados) btnCancelarStatusModal.addEventListener('click', fecharStatusDados);
    var btnCancelarStatusModalForm = document.getElementById('btn-cancelar-status-modal-form');
    if (btnCancelarStatusModalForm && modalStatusDados) btnCancelarStatusModalForm.addEventListener('click', fecharStatusDados);
    if (modalStatusDados) {
        modalStatusDados.addEventListener('click', function (e) { if (e.target === modalStatusDados) fecharStatusDados(); });
    }

    // Editar dados modal
    var btnEditarDados = document.getElementById('btn-editar-dados');
    var modalEditarDados = document.getElementById('modal-editar-dados');
    var modalConfirmarDados = document.getElementById('modal-confirmar-dados');
    var btnConfirmarDadosSim = document.getElementById('confirmar-dados-sim');
    var btnConfirmarDadosNao = document.getElementById('confirmar-dados-nao');
    var formEditarDados = document.getElementById('form-editar-dados-orcamento');
    if (btnEditarDados && modalEditarDados) {
        btnEditarDados.addEventListener('click', function () { modalEditarDados.classList.add('visivel'); });
    }
    var btnCancelarEditarDadosModal = document.getElementById('btn-cancelar-editar-dados-modal');
    if (btnCancelarEditarDadosModal && modalEditarDados) {
        btnCancelarEditarDadosModal.addEventListener('click', function () { modalEditarDados.classList.remove('visivel'); });
    }
    if (modalEditarDados) {
        modalEditarDados.addEventListener('click', function (e) { if (e.target === modalEditarDados) modalEditarDados.classList.remove('visivel'); });
    }
    if (formEditarDados) {
        formEditarDados.addEventListener('submit', function (e) {
            e.preventDefault();
            if (modalConfirmarDados) modalConfirmarDados.classList.add('visivel');
        });
    }
    if (btnConfirmarDadosNao && modalConfirmarDados) {
        btnConfirmarDadosNao.addEventListener('click', function () { modalConfirmarDados.classList.remove('visivel'); });
    }
    if (modalConfirmarDados) {
        modalConfirmarDados.addEventListener('click', function (e) { if (e.target === modalConfirmarDados) modalConfirmarDados.classList.remove('visivel'); });
    }
    if (btnConfirmarDadosSim && formEditarDados) {
        btnConfirmarDadosSim.addEventListener('click', function () {
            if (modalConfirmarDados) modalConfirmarDados.classList.remove('visivel');
            formEditarDados.submit();
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            if (modalStatusDados) modalStatusDados.classList.remove('visivel');
            if (modalEditarDados) modalEditarDados.classList.remove('visivel');
            if (modalConfirmarDados) modalConfirmarDados.classList.remove('visivel');
        }
    });
})();
</script>
