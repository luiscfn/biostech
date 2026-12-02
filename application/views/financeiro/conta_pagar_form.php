<?php
$edicao = ! empty($registro['id']);
$hoje   = date('Y-m-d');
$parcelas = ! empty($parcelas) ? $parcelas : array();

$valor = function ($campo, $default = NULL) use ($registro, $edicao) {
    if ( ! $edicao) { return $default; }

    return isset($registro[$campo]) ? $registro[$campo] : $default;
};

$formaNomes = array();

foreach ($dominios['forma_recebimento'] as $d) { $formaNomes[(int) $d['codigo']] = $d['nome']; }

$documentoNomes = array();

foreach ($dominios['documento'] as $d) { $documentoNomes[(int) $d['codigo']] = $d['nome']; }

function cp_situacao_texto($situacao)
{
    if ((int) $situacao === 2) { return 'Baixado'; }
    if ((int) $situacao === 3) { return 'Cancelado'; }

    return 'Aberto';
}

$totalParcelas = 0.0;

foreach ($parcelas as $p) { $totalParcelas += (float) $p['valor']; }
?>
<style>
.cabecalho-titulo h3 { margin:0; }
.cabecalho-titulo .dados-pedido { display:flex; gap:20px; flex-wrap:wrap; margin-top:4px; font-size:12px; color:#5a6b85; }
#form-cp input[type=date],
#form-cp input[type=text],
#form-cp input[type=number] { height:34px; box-sizing:border-box; font-size:12px; }
#form-cp select { height:34px; box-sizing:border-box; font-size:11px; padding:0 6px; line-height:32px; }
.fornecedor-filtro { margin-bottom:0; }
.fornecedor-lista-campo { grid-column: span 9; }
#form-cp .conta-parcelas-scroll { max-height: 165px; overflow-y: auto; }
.check-caixa { grid-column: span 9; padding-top:0; }
.check-caixa .check {
    display: flex;
    align-items: center;
    gap: 8px;
    height: 34px;
    white-space: nowrap;
}
.check-caixa input[type=checkbox] { width:16px; height:16px; margin:0; }

.posicao-select { height:28px; padding:2px 6px; font-size:11px; border:1px solid #b8c2d1; border-radius:3px; background:#eef1f6; }
</style>
<div class="painel">
    <div class="painel-cabecalho">
        <div class="cabecalho-titulo">
            <h3>
                <?= $edicao
                    ? 'Conta a Pagar ' . (int) $registro['numero'] . '/' . (int) $registro['parcela']
                    : 'Nova Conta a Pagar' ?>
            </h3>

            <div class="dados-pedido">
                <span>Cadastro: <strong><?= html_escape($valor('usuario_cadastro', '')) ?></strong></span>
                <span>Alteração: <strong><?= html_escape($valor('usuario_alteracao', '')) ?></strong></span>
            </div>
        </div>

        <div class="acoes-ficha">
            <?php if ($edicao): ?>
                <button type="button" class="botao secundario pequeno" id="btn-ver-alteracoes">Ver Alterações</button>
            <?php endif; ?>
            <a class="botao secundario pequeno" href="<?= site_url('financeiro/contas_pagar') ?>">Voltar</a>
        </div>
    </div>

    <div class="painel-corpo">
        <div class="detalhes">
            <div class="detalhe">
                <div class="rotulo">Número</div>
                <div class="valor"><?= $edicao ? (int) $registro['numero'] : '' ?></div>
            </div>
            <div class="detalhe">
                <div class="rotulo">Parcela</div>
                <div class="valor"><?= $edicao ? (int) $registro['parcela'] . ' de ' . (int) $registro['total_parcelas'] : '1 de 1' ?></div>
            </div>
            <div class="detalhe">
                <div class="rotulo">Valor</div>
                <div class="valor"><strong><?= moeda_br($edicao ? $registro['valor'] : 0) ?></strong></div>
            </div>
            <div class="detalhe">
                <div class="rotulo">Posição</div>
                <div class="valor">
                    <select class="posicao-select" disabled>
                        <option value="1"<?= ! $edicao || (int) $registro['situacao'] === 1 ? ' selected' : '' ?>>ABERTO</option>
                        <option value="2"<?= $edicao && (int) $registro['situacao'] === 2 ? ' selected' : '' ?>>QUITADO</option>
                        <option value="3"<?= $edicao && (int) $registro['situacao'] === 3 ? ' selected' : '' ?>>EMITIDO</option>
                    </select>
                </div>
            </div>
        </div>

        <?= form_open($edicao ? 'financeiro/conta_pagar_editar/' . $registro['id'] : 'financeiro/conta_pagar_novo', array('id' => 'form-cp')) ?>

            <?php if ( ! $edicao): ?>
                <input type="hidden" name="parcelas" value="1">
                <input type="hidden" name="intervalo_dias" value="30">
            <?php endif; ?>

            <div class="form-grid">
                <div class="campo full">
                    <label for="fornecedor_busca">Fornecedor</label>
                    <div class="autocomplete" data-url="<?= site_url('financeiro/buscar_fornecedores') ?>">
                        <input type="text" id="fornecedor_busca" class="autocomplete-busca"
                               value="<?= $edicao ? html_escape($registro['fornecedor_nome']) : '' ?>"
                               placeholder="Digite o nome, código ou CNPJ..." autocomplete="off">
                        <input type="hidden" name="fornecedor_codigo" id="fornecedor_codigo"
                               value="<?= $edicao ? (int) $registro['fornecedor_codigo'] : '' ?>">
                        <div class="autocomplete-lista"></div>
                    </div>
                </div>

                <div class="campo quarto">
                    <label for="emissao">Emissão</label>
                    <input type="date" name="emissao" id="emissao" value="<?= html_escape($valor('emissao', '')) ?>">
                </div>

                <div class="campo quarto">
                    <label for="lancamento">Lançamento</label>
                    <input type="date" name="lancamento" id="lancamento" value="<?= html_escape($valor('lancamento', '')) ?>">
                </div>

                <div class="campo quarto">
                    <label for="vencimento">Vencimento Base</label>
                    <input type="date" name="vencimento" id="vencimento"
                           value="<?= html_escape($valor('vencimento', '')) ?>" required>
                </div>

                <div class="campo quarto">
                    <label for="valor">Valor total *</label>
                    <input type="text" name="valor" id="valor" inputmode="decimal"
                           value="<?= $edicao ? number_format((float) $registro['valor'], 2, ',', '') : '' ?>" required>
                </div>

                <div class="campo quarto">
                    <label for="documento">Número do documento</label>
                    <input type="text" name="documento" id="documento" maxlength="30"
                           value="<?= html_escape($valor('documento', '')) ?>">
                </div>

                <div class="campo quarto">
                    <label for="forma_recebimento">Forma de pagamento</label>
                    <select name="forma_recebimento" id="forma_recebimento">
                        <option value="">-</option>
                        <?php foreach ($dominios['forma_recebimento'] as $d): ?>
                            <option value="<?= (int) $d['codigo'] ?>"
                                <?= $edicao && (int) $registro['forma_recebimento'] === (int) $d['codigo'] ? 'selected' : '' ?>>
                                <?= html_escape($d['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo quarto">
                    <label for="documento_recebimento">Tipo de documento</label>
                    <select name="documento_recebimento" id="documento_recebimento">
                        <option value="">-</option>
                        <?php foreach ($dominios['documento'] as $d): ?>
                            <option value="<?= (int) $d['codigo'] ?>"
                                <?= $edicao && (int) $registro['documento_recebimento'] === (int) $d['codigo'] ? 'selected' : '' ?>>
                                <?= html_escape($d['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo quarto">
                    <label for="centro_custo">Centro de custos</label>
                    <select name="centro_custo" id="centro_custo">
                        <option value="">-</option>
                        <?php foreach ($centros as $c): ?>
                            <option value="<?= (int) $c['codigo'] ?>"
                                <?= $edicao && (int) $registro['centro_custo'] === (int) $c['codigo'] ? 'selected' : '' ?>>
                                <?= html_escape($c['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo quarto">
                    <label for="banco">Banco</label>
                    <select name="banco" id="banco">
                        <option value="">-</option>
                        <?php foreach ($bancos as $b): ?>
                            <option value="<?= html_escape($b['codigo']) ?>"
                                <?= $edicao && (string) $registro['banco'] === (string) $b['codigo'] ? 'selected' : '' ?>>
                                <?= html_escape($b['codigo'] . ' - ' . $b['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo quarto">
                    <label for="agencia">Agência</label>
                    <select name="agencia" id="agencia">
                        <option value="">-</option>
                        <?php foreach ($agencias as $a): ?>
                            <option value="<?= html_escape($a['agencia']) ?>"
                                    data-banco="<?= html_escape($a['banco_codigo']) ?>"
                                    <?= $edicao && (string) $registro['agencia'] === (string) $a['agencia'] ? 'selected' : '' ?>>
                                <?= html_escape($a['agencia'] . ($a['nome'] ? ' - ' . $a['nome'] : '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo quarto">
                    <label for="conta">Conta</label>
                    <select name="conta" id="conta">
                        <option value="">-</option>
                        <?php foreach ($contas as $c): ?>
                            <option value="<?= html_escape($c['conta']) ?>"
                                    data-banco="<?= html_escape($c['banco_codigo']) ?>"
                                    data-agencia="<?= html_escape($c['agencia']) ?>"
                                    <?= $edicao && (string) $registro['conta'] === (string) $c['conta'] ? 'selected' : '' ?>>
                                <?= html_escape($c['conta'] . ($c['titular'] ? ' - ' . $c['titular'] : '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo quarto">
                    <label for="portador_setor">Setor da despesa</label>
                    <select name="portador_setor" id="portador_setor">
                        <option value="">-</option>
                        <?php foreach ($setores as $s): ?>
                            <option value="<?= (int) $s['id'] ?>"
                                <?= $edicao && (int) $registro['portador_setor'] === (int) $s['id'] ? 'selected' : '' ?>>
                                <?= html_escape($s['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo quarto">
                    <label for="data_caixa">Data do caixa</label>
                    <input type="date" name="data_caixa" id="data_caixa" value="<?= html_escape($valor('data_caixa', '')) ?>">
                </div>

                <div class="campo longo check-caixa">
                    <label class="check">
                        <input type="checkbox" name="ret_caixa" value="1"
                            <?= $edicao && bd_bool($registro['ret_caixa']) ? 'checked' : '' ?>>
                        Efetua pagamento retirando do caixa diário (S/N)
                    </label>
                </div>

                <div class="campo full">
                    <label for="historico">Discriminação da despesa</label>
                    <input type="text" name="historico" id="historico" value="<?= html_escape($valor('historico', '')) ?>">
                </div>
            </div>

            <?php if ($edicao): ?>
                <hr class="divisor">

                <div class="parcelas-bloco">
                    <div class="tabela-wrap tabela-wrap-parcelas conta-parcelas-scroll">
                        <table class="tabela tabela-itens tabela-parcelas">
                            <thead>
                                <tr>
                                    <th class="num" style="width:55px">Parcela</th>
                                    <th style="width:140px">Nº Documento</th>
                                    <th>Forma de recebimento</th>
                                    <th>Tipo de documento</th>
                                    <th class="num" style="width:110px">Valor</th>
                                    <th style="width:130px">Vencimento</th>
                                    <th class="centro" style="width:90px">Posição</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($parcelas as $p): ?>
                                    <tr class="linha-item">
                                        <td class="num"><?= (int) $p['parcela'] ?></td>
                                        <td><?= html_escape($p['documento'] ? $p['documento'] : '-') ?></td>
                                        <td><?= html_escape(isset($formaNomes[(int) $p['forma_recebimento']]) ? $formaNomes[(int) $p['forma_recebimento']] : '-') ?></td>
                                        <td><?= html_escape(isset($documentoNomes[(int) $p['documento_recebimento']]) ? $documentoNomes[(int) $p['documento_recebimento']] : '-') ?></td>
                                        <td class="num valor-parcela"><?= moeda_br($p['valor']) ?></td>
                                        <td><?= data_br($p['vencimento']) ?></td>
                                        <td class="centro"><?= cp_situacao_texto($p['situacao']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="4" class="num"><strong>Total das Parcelas</strong></td>
                                    <td class="num total-parcelas"><strong><?= moeda_br($totalParcelas) ?></strong></td>
                                    <td colspan="2"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

            <div class="form-acoes">
                <button type="submit" class="botao">Salvar</button>

                <?php if ($edicao): ?>
                    <a class="botao secundario" href="<?= site_url('financeiro/conta_pagar_comprovante/' . $registro['id']) ?>" target="_blank">Comprovante</a>

                    <?php if ((int) $registro['situacao'] === 2): ?>
                        <button type="submit" form="form-estornar-cp" class="botao secundario">Estornar Baixa</button>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($edicao && ! empty($anterior_id)): ?>
                    <a class="botao secundario" href="<?= site_url('financeiro/conta_pagar_editar/' . $anterior_id) ?>">Anterior</a>
                <?php endif; ?>

                <?php if ($edicao && ! empty($proxima_id)): ?>
                    <a class="botao secundario" href="<?= site_url('financeiro/conta_pagar_editar/' . $proxima_id) ?>">Próxima</a>
                <?php endif; ?>

                <?php if ($edicao && (int) $registro['situacao'] === 1): ?>
                    <button type="button" class="botao secundario" id="btn-gerar-parcelas">Gerar Parcelas</button>
                <?php endif; ?>
                <a class="botao secundario" href="<?= site_url('financeiro/contas_pagar') ?>">Cancelar</a>
                <?php if ($edicao && (int) $registro['situacao'] === 1): ?>
                    <button type="button" class="botao" id="btn-baixar-cp">Baixar</button>
                <?php endif; ?>
            </div>

        <?= form_close() ?>

        <?php if ($edicao): ?>
            <?= form_open('financeiro/conta_pagar_estornar/' . $registro['id'], array('id' => 'form-estornar-cp', 'style' => 'display:none')) ?><?= form_close() ?>

            <hr class="divisor">

            <div class="form-acoes" style="justify-content:flex-start">
                <?php if ((int) $registro['situacao'] === 1): ?>
                    <?= form_open('financeiro/conta_pagar_cancelar/' . $registro['id'], array('style' => 'display:inline')) ?>
                        <input type="text" name="motivo" maxlength="200" placeholder="Motivo do cancelamento"
                               style="width:260px; height:32px; font-size:11px">
                        <button type="submit" class="botao perigo">Cancelar Título</button>
                    <?= form_close() ?>
                <?php endif; ?>

                <?php if ((int) $registro['situacao'] !== 2): ?>
                    <?= form_open('financeiro/conta_pagar_excluir/' . $registro['id'], array(
                        'style' => 'display:inline',
                        'onsubmit' => "return confirm('Excluir definitivamente o título " . (int) $registro['numero'] . "/" . (int) $registro['parcela'] . "?');",
                    )) ?>
                        <button type="submit" class="botao perigo">Excluir Definitivamente</button>
                    <?= form_close() ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($edicao && (int) $registro['situacao'] === 1): ?>
    <div class="modal-confirmacao modal-fechamento" id="modal-baixar-cp" role="dialog" aria-modal="true" aria-label="Baixar conta a pagar">
        <div class="modal-confirmacao-caixa modal-fechamento-caixa" style="overflow:hidden">
            <div id="modal-baixar-cp-conteudo"></div>
        </div>
    </div>

    <script>
    (function () {
        var abrir = document.getElementById('btn-baixar-cp');
        var modal = document.getElementById('modal-baixar-cp');
        var corpo = document.getElementById('modal-baixar-cp-conteudo');

        if (!abrir || !modal || !corpo) { return; }

        function fechar() { modal.classList.remove('visivel'); }

        function ligarBotoes() {
            var botoes = corpo.querySelectorAll('[data-fechar-modal]');

            for (var i = 0; i < botoes.length; i++) {
                botoes[i].addEventListener('click', fechar);
            }
        }

        abrir.addEventListener('click', function () {
            corpo.innerHTML = '<p style="padding:20px">Carregando...</p>';
            modal.classList.add('visivel');

            fetch('<?= site_url('financeiro/conta_pagar_baixar_modal/' . $registro['id']) ?>', {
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
            })
            .catch(function () {
                corpo.innerHTML = '<p style="padding:20px">Nao foi possivel carregar a baixa da conta a pagar.</p>';
                ligarBotoes();
            });
        });

        modal.addEventListener('click', function (ev) {
            if (ev.target === modal) { fechar(); }
        });

        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && modal.classList.contains('visivel')) { fechar(); }
        });
    })();
    </script>
<?php endif; ?>

<?php if ($edicao): ?>
    <div class="modal-confirmacao modal-fechamento" id="modal-historico-cp" role="dialog" aria-modal="true"
         aria-label="Histórico de alterações">
        <div class="modal-confirmacao-caixa modal-fechamento-caixa">
            <div class="painel">
                <div class="painel-cabecalho">
                    <h3>Histórico de alterações (<?= count($log) ?>)</h3>

                    <div class="acoes-ficha">
                        <button type="button" class="botao secundario pequeno" data-fechar-modal>Fechar</button>
                    </div>
                </div>

                <div class="painel-corpo">
                    <?php if (empty($log)): ?>
                        <p>Nenhuma alteração registrada.</p>
                    <?php else: ?>
                        <div class="tabela-wrap">
                            <table class="tabela">
                                <thead>
                                    <tr>
                                        <th style="width:140px">Data</th>
                                        <th style="width:110px">Usuário</th>
                                        <th style="width:60px">Tipo</th>
                                        <th>Alterações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($log as $l): ?>
                                        <tr>
                                            <td><?= data_hora_br($l['data']) ?></td>
                                            <td><?= html_escape($l['usuario'] ? $l['usuario'] : '') ?></td>
                                            <td><?= html_escape($l['tipo_mov'] ? $l['tipo_mov'] : '') ?></td>
                                            <td>
                                                <?php
                                                $dados = $l['dados'];

                                                if (is_string($dados)) { $dados = json_decode($dados, TRUE); }

                                                if (empty($dados) || ! is_array($dados))
                                                {
                                                    echo '';
                                                }
                                                else
                                                {
                                                    echo '<ul class="lista-eventos">';

                                                    foreach ($dados as $campo => $par)
                                                    {
                                                        $antes  = is_array($par) && array_key_exists(0, $par) ? $par[0] : '';
                                                        $depois = is_array($par) && array_key_exists(1, $par) ? $par[1] : '';

                                                        if (is_array($antes) || is_array($depois))
                                                        {
                                                            $antes  = json_encode($antes, JSON_UNESCAPED_UNICODE);
                                                            $depois = json_encode($depois, JSON_UNESCAPED_UNICODE);
                                                        }

                                                        echo '<li><span class="quem">' . html_escape($campo) . ':</span> '
                                                            . html_escape((string) $antes) . ' -> '
                                                            . html_escape((string) $depois) . '</li>';
                                                    }

                                                    echo '</ul>';
                                                }
                                                ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function () {
        var abrir = document.getElementById('btn-ver-alteracoes');
        var modal = document.getElementById('modal-historico-cp');

        if (!abrir || !modal) { return; }

        function fechar() { modal.classList.remove('visivel'); }

        abrir.addEventListener('click', function () { modal.classList.add('visivel'); });

        modal.querySelectorAll('[data-fechar-modal]').forEach(function (botao) {
            botao.addEventListener('click', fechar);
        });

        modal.addEventListener('click', function (ev) {
            if (ev.target === modal) { fechar(); }
        });

        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && modal.classList.contains('visivel')) { fechar(); }
        });
    })();
    </script>
<?php endif; ?>

<?php if ($edicao && (int) $registro['situacao'] === 1): ?>
    <div class="modal-confirmacao modal-fechamento" id="modal-gerar-parcelas" role="dialog" aria-modal="true"
         aria-label="Gerar parcelas">
        <div class="modal-confirmacao-caixa modal-fechamento-caixa">
            <div id="modal-gerar-parcelas-conteudo"></div>
        </div>
    </div>

    <script>
    (function () {
        var abrir = document.getElementById('btn-gerar-parcelas');
        var modal = document.getElementById('modal-gerar-parcelas');
        var corpo = document.getElementById('modal-gerar-parcelas-conteudo');

        if (!abrir || !modal || !corpo) { return; }

        function fechar() { modal.classList.remove('visivel'); }

        function ligarBotoes() {
            var botoes = corpo.querySelectorAll('[data-fechar-modal]');

            for (var i = 0; i < botoes.length; i++) {
                botoes[i].addEventListener('click', fechar);
            }
        }

        abrir.addEventListener('click', function () {
            corpo.innerHTML = '<p style="padding:20px">Carregando...</p>';
            modal.classList.add('visivel');

            fetch('<?= site_url('financeiro/conta_pagar_gerar_parcelas_modal/' . $registro['id']) ?>', {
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
            })
            .catch(function () {
                corpo.innerHTML = '<p style="padding:20px">Não foi possível carregar a geração de parcelas.</p>';
                ligarBotoes();
            });
        });

        modal.addEventListener('click', function (ev) {
            if (ev.target === modal) { fechar(); }
        });

        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && modal.classList.contains('visivel')) { fechar(); }
        });
    })();
    </script>
<?php endif; ?>

<script>
(function () {
    var banco = document.getElementById('banco');
    var agencia = document.getElementById('agencia');
    var conta = document.getElementById('conta');

    if (!banco || !agencia || !conta) { return; }

    function selecionarAtual(sel, valor) {
        for (var i = 0; i < sel.options.length; i++) {
            sel.options[i].hidden = false;
        }

        if (valor) { sel.value = valor; }
    }

    function filtrarAgencias() {
        var codigo = banco.value;
        var atual = agencia.value;
        var disponiveis = [];

        agencia.value = '';

        for (var i = 0; i < agencia.options.length; i++) {
            var op = agencia.options[i];

            op.hidden = codigo !== '' && op.getAttribute('data-banco') !== codigo;

            if (!op.hidden) {
                disponiveis.push(op.value);

                if (op.value === atual) { agencia.value = atual; }
            }
        }

        if (!agencia.value && disponiveis.length === 1) {
            agencia.value = disponiveis[0];
        }

        filtrarContas();
    }

    function filtrarContas() {
        var codigo = banco.value;
        var ag = agencia.value;
        var atual = conta.value;
        var disponiveis = [];

        conta.value = '';

        for (var i = 0; i < conta.options.length; i++) {
            var op = conta.options[i];

            op.hidden = (codigo !== '' && op.getAttribute('data-banco') !== codigo)
                     || (ag !== '' && op.getAttribute('data-agencia') !== ag);

            if (!op.hidden) {
                disponiveis.push(op.value);

                if (op.value === atual) { conta.value = atual; }
            }
        }

        if (!conta.value && disponiveis.length === 1) {
            conta.value = disponiveis[0];
        }
    }

    banco.addEventListener('change', filtrarAgencias);
    agencia.addEventListener('change', filtrarContas);

    selecionarAtual(agencia, '<?= htmlspecialchars((string) $valor('agencia', ''), ENT_QUOTES, 'UTF-8') ?>');
    selecionarAtual(conta, '<?= htmlspecialchars((string) $valor('conta', ''), ENT_QUOTES, 'UTF-8') ?>');
    filtrarAgencias();
})();
</script>

<script src="<?= base_url('assets/js/autocomplete.js') ?>"></script>
