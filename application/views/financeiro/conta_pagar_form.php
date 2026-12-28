<?php
$edicao = ! empty($registro['id']);
$hoje   = date('Y-m-d');
$parcelas = ! empty($parcelas) ? $parcelas : array();

$modal         = ! empty($modal);
$pedido_numero = isset($pedido_numero) ? (int) $pedido_numero : 0;
$query_modal   = $modal ? '?modal=1&pedido=' . $pedido_numero : '';
$query_nav     = $modal ? $query_modal : '?navegar=1';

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

$baixada = $edicao && (int) $registro['situacao'] === 2;
?>
<style>
.cabecalho-titulo h3 { margin:0; }
.cabecalho-titulo .dados-pedido { display:flex; gap:20px; flex-wrap:wrap; margin-top:4px; font-size:12px; color:#5a6b85; }
#form-cp input[type=date],
#form-cp input[type=text],
#form-cp input[type=number] { height:34px; box-sizing:border-box; font-size:12px; }
#form-cp select { height:34px; box-sizing:border-box; font-size:11px; padding:0 6px; line-height:32px; }
#form-cp input[readonly] { background:#f3f6fa; color:#41546a; }
.fornecedor-filtro { margin-bottom:0; }
.fornecedor-lista-campo { grid-column: span 9; }
#form-cp .conta-parcelas-scroll { max-height: 136px; overflow-y: auto; }
/* Parcelas da conta: 3 registros visiveis; linha de total fixa no rodape */
#form-cp .conta-parcelas-scroll table.tabela-parcelas { line-height: 16px; }
#form-cp .conta-parcelas-scroll table.tabela-parcelas thead th { padding: 6px; height: 30px; box-sizing: border-box; }
#form-cp .conta-parcelas-scroll table.tabela-parcelas tbody td { padding: 4px 6px; height: 26px; box-sizing: border-box; }
#form-cp .conta-parcelas-scroll table.tabela-parcelas tfoot td { padding: 5px 6px; height: 28px; box-sizing: border-box; border-top: 1px solid #9aa9b8; }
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

.rotulo { font-weight:700; color:#2c3e50; text-transform:uppercase; font-size:10px; letter-spacing:.2px; }
label { font-weight:700; color:#2c3e50; text-transform:uppercase; font-size:11px; letter-spacing:.2px; }
h3 { font-weight:800; color:#123; }

a[disabled], button[disabled] { opacity:.55; pointer-events:none; }

.form-grid { display:grid; grid-template-columns: repeat(6, 1fr); gap:10px 12px; align-items:start; }
.form-grid .campo.full { grid-column: 1 / -1; }
.form-grid .campo.metade { grid-column: span 3; min-width:0; }
.form-grid .campo.longo { grid-column: 1 / -1; }
.form-grid .campo.meio { grid-column: span 2; min-width:0; }
.form-grid .campo.um { grid-column: span 1; min-width:0; }
.form-grid .campo.quatro { grid-column: span 4; min-width:0; }
</style>
<div class="painel">
    <div class="painel-cabecalho">
        <div class="cabecalho-titulo">
            <h3>
                <?= $edicao
                    ? 'Conta a Pagar ' . (int) $registro['numero'] . '/' . (int) $registro['parcela']
                    : 'Nova Conta a Pagar' ?>
            </h3>

        </div>

        <div class="acoes-ficha"></div>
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

        <?= form_open(($edicao ? 'financeiro/conta_pagar_editar/' . $registro['id'] : 'financeiro/conta_pagar_novo') . $query_modal, array('id' => 'form-cp')) ?>

            <?php if ( ! $edicao): ?>
                <input type="hidden" name="parcelas" value="1">
                <input type="hidden" name="intervalo_dias" value="30">
            <?php endif; ?>

            <div class="form-grid">
                <div class="campo quatro">
                    <label for="fornecedor_busca">Fornecedor</label>
                    <div class="autocomplete" data-url="<?= site_url('financeiro/buscar_fornecedores') ?>"
                         data-cidade="#fornecedor_cidade" data-contato="#fornecedor_contato">
                        <input type="text" id="fornecedor_busca" class="autocomplete-busca"
                               value="<?= $edicao ? html_escape($registro['fornecedor_nome']) : '' ?>"
                               placeholder="Digite o nome, código ou CNPJ..." autocomplete="off">
                        <input type="hidden" name="fornecedor_codigo" id="fornecedor_codigo"
                               value="<?= $edicao ? (int) $registro['fornecedor_codigo'] : '' ?>">
                        <div class="autocomplete-lista"></div>
                    </div>
                </div>

                <div class="campo um">
                    <label for="fornecedor_cidade">Cidade</label>
                    <input type="text" id="fornecedor_cidade" readonly tabindex="-1"
                           value="<?= $edicao && isset($registro['fornecedor_cidade']) ? html_escape($registro['fornecedor_cidade']) : '' ?>">
                </div>

                <div class="campo um">
                    <label for="fornecedor_contato">Contato</label>
                    <input type="text" id="fornecedor_contato" readonly tabindex="-1"
                           value="<?= $edicao && isset($registro['fornecedor_contato']) ? html_escape($registro['fornecedor_contato']) : '' ?>">
                </div>

                <!-- Linha 1: Emissão, Lançamento, Vencimento Base, Data do caixa, Valor total *, Efetua pagamento -->
                <div class="campo um">
                    <label for="emissao">Emissão</label>
                    <input type="date" name="emissao" id="emissao" value="<?= html_escape($valor('emissao', '')) ?>">
                </div>
                <div class="campo um">
                    <label for="lancamento">Lançamento</label>
                    <input type="date" name="lancamento" id="lancamento" value="<?= html_escape($valor('lancamento', '')) ?>">
                </div>
                <div class="campo um">
                    <label for="vencimento">Vencimento Base</label>
                    <input type="date" name="vencimento" id="vencimento"
                           value="<?= html_escape($valor('vencimento', '')) ?>" required>
                </div>
                <div class="campo um">
                    <label for="data_caixa">Data do caixa</label>
                    <input type="date" name="data_caixa" id="data_caixa" value="<?= html_escape($valor('data_caixa', '')) ?>">
                </div>
                <div class="campo um">
                    <label for="valor">Valor total *</label>
                    <input type="text" name="valor" id="valor" inputmode="decimal"
                           value="<?= $edicao ? number_format((float) $registro['valor'], 2, ',', '.') : '' ?>" required>
                </div>
                <!-- Linha 2: Nº do documento, Forma de pagamento, Tipo de documento, Centro de custos -->
                <div class="campo um">
                    <label for="documento">Nº do documento</label>
                    <input type="text" name="documento" id="documento" maxlength="30"
                           value="<?= html_escape($valor('documento', '')) ?>" style="max-width:240px;">
                </div>
                <div class="campo meio">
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
                <div class="campo meio">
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
                <div class="campo meio">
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

                <!-- Linha 3: Banco, Agência, Conta (largura aumentada) -->
                <div class="campo meio">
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
                <div class="campo meio">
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
                <div class="campo meio">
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

                <!-- Linha 4: Setor da despesa e Efetua pagamento (alinhado com Agência) -->
                <div class="campo meio">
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
                <div class="campo meio" style="grid-column: 3 / 5;">
                    <label class="check">
                        <input type="checkbox" name="ret_caixa" value="1"
                            <?= $edicao && bd_bool($registro['ret_caixa']) ? 'checked' : '' ?>>
                        Efetua pagamento retirando do caixa diário (S/N)
                    </label>
                </div>

                <!-- Linha 5: Discriminação da despesa (esquerda, menor) + Tabela de parcelas (direita, maior) -->
                <div class="campo full">
                    <div class="discriminacao-parcelas-wrap" style="display:flex; gap:20px; align-items:flex-start; margin-top:12px; border-top:1px solid #c9d5e4; padding-top:12px;">
                    <div class="campo metade discriminacao-campo" style="flex:0.85; min-width:0;">
                        <label for="historico">Discriminação da despesa</label>
                        <textarea name="historico" id="historico" rows="6" style="width:100%; box-sizing:border-box; font-size:12px; border:1px solid #7f90a8; border-radius:3px; padding:6px 8px; resize:vertical; min-height:140px;"><?= html_escape($valor('historico', '')) ?></textarea>
                    </div>

                    <?php if ($edicao): ?>
                    <div class="parcelas-campo" style="flex:1.15; min-width:0; display:flex; flex-direction:column;">
                        <div style="font-weight:700; color:#2c3e50; text-transform:uppercase; font-size:11px; margin-bottom:6px;">Parcelas da conta</div>
                        <div class="tabela-wrap tabela-wrap-parcelas conta-parcelas-scroll" style="flex:1; overflow-y:auto; border:1px solid #c9d5e4; border-radius:6px;">
                            <table class="tabela tabela-itens tabela-parcelas" style="font-size:11px; width:100%; border-collapse:collapse;">
                                    <thead>
                                        <tr>
                                            <th class="num" style="width:60px">Parcela</th>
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
                                            <td colspan="3" class="num"><strong>Total das Parcelas</strong></td>
                                            <td class="num total-parcelas"><strong><?= moeda_br($totalParcelas) ?></strong></td>
                                            <td colspan="2"></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-acoes">
                <button type="submit" class="botao sucesso"<?= $baixada ? ' disabled' : '' ?>>Salvar</button>

                <?php if ($edicao): ?>
                    <a class="botao secundario" href="<?= site_url('financeiro/conta_pagar_comprovante/' . $registro['id']) ?>" target="_blank">Comprovante</a>

                <?php endif; ?>

                <?php if ($edicao): ?>
                    <a class="botao secundario" href="<?= !empty($anterior_id) ? site_url('financeiro/conta_pagar_editar/' . $anterior_id . $query_nav) : '#' ?>" id="btn-anterior-cp" <?= empty($anterior_id) ? 'disabled style="opacity:.5;pointer-events:none"' : '' ?>>Anterior</a>
                    <a class="botao secundario" href="<?= !empty($proxima_id) ? site_url('financeiro/conta_pagar_editar/' . $proxima_id . $query_nav) : '#' ?>" id="btn-proxima-cp" <?= empty($proxima_id) ? 'disabled style="opacity:.5;pointer-events:none"' : '' ?>>Próxima</a>
                <?php endif; ?>

                <?php if ($edicao && (int) $registro['situacao'] === 1): ?>
                    <button type="button" class="botao secundario" id="btn-gerar-parcelas">Gerar Parcelas</button>
                <?php endif; ?>
                <?php if ( ! $modal): ?>
                    <a class="botao secundario" href="<?= site_url('financeiro/contas_pagar') ?>">Cancelar</a>
                <?php endif; ?>
                <?php if ($edicao && (int) $registro['situacao'] === 1): ?>
                    <button type="button" class="botao" id="btn-baixar-cp">Baixar</button>
                    <button type="button" class="botao perigo" id="btn-cancelar-titulo-cp">Cancelar Título</button>
                <?php elseif ($edicao && (int) $registro['situacao'] === 2): ?>
                    <button type="button" class="botao perigo" id="btn-cancelar-baixa-cp">Cancelar Baixa</button>
                    <button type="button" class="botao perigo" id="btn-excluir-cp" disabled>Excluir</button>
                <?php endif; ?>
                <?php if ($edicao): ?>
                    <button type="button" class="botao secundario pequeno" id="btn-ver-alteracoes">Ver Alterações</button>
                    <?php if ($modal): ?>
                        <button type="button" class="botao secundario pequeno" id="btn-fechar-modal-cp">Fechar</button>
                    <?php else: ?>
                        <a class="botao secundario pequeno" href="<?= site_url('financeiro/contas_pagar') ?>">Voltar</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

        <?= form_close() ?>

        <?php if ($baixada): ?>
            <script>
            (function () {
                var form = document.getElementById('form-cp');
                if (!form) { return; }

                form.querySelectorAll('input, select, textarea').forEach(function (el) {
                    el.disabled = true;
                });
            })();
            </script>
        <?php endif; ?>

        <?php if ($edicao): ?>
            <hr class="divisor">
        <?php endif; ?>
    </div>
</div>

<div class="modal-confirmacao modal-fechamento" id="modal-confirmar-salvar-cp" role="dialog" aria-modal="true" aria-label="Confirmar salvar conta a pagar">
    <div class="modal-confirmacao-caixa modal-fechamento-caixa" style="max-width:420px;">
        <h4 style="margin:0 0 10px;"><?= $edicao ? 'Confirma Alteração da Conta a Pagar?' : 'Confirma Inclusão da Conta a Pagar?' ?></h4>
        <div class="modal-confirmacao-acoes" style="justify-content:flex-end; gap:10px;">
            <button type="button" class="botao" id="btn-salvar-cp-sim">Sim</button>
            <button type="button" class="botao secundario" id="btn-salvar-cp-nao">Não</button>
        </div>
    </div>
</div>

<script>
(function () {
    var form = document.getElementById('form-cp');
    var modal = document.getElementById('modal-confirmar-salvar-cp');
    var btnSim = document.getElementById('btn-salvar-cp-sim');
    var btnNao = document.getElementById('btn-salvar-cp-nao');

    if (!form || !modal || !btnSim || !btnNao) { return; }

    form.addEventListener('submit', function (ev) {
        if (form.getAttribute('data-confirmado') === '1') { return; }

        ev.preventDefault();

        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        modal.classList.add('visivel');
    });

    btnSim.addEventListener('click', function (ev) {
        ev.preventDefault();
        modal.classList.remove('visivel');
        form.setAttribute('data-confirmado', '1');
        form.submit();
    });

    btnNao.addEventListener('click', function (ev) {
        ev.preventDefault();
        modal.classList.remove('visivel');
    });
document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape' && modal.classList.contains('visivel')) { modal.classList.remove('visivel'); }
    });
})();
</script>

<?php if ($edicao && in_array((int) $registro['situacao'], array(1, 2), TRUE)): ?>
    <div class="modal-confirmacao modal-fechamento" id="modal-baixar-cp" role="dialog" aria-modal="true" aria-label="Baixar conta a pagar">
        <div class="modal-confirmacao-caixa modal-fechamento-caixa" style="overflow:hidden">
            <div id="modal-baixar-cp-conteudo"></div>
        </div>
    </div>

    <script>
    (function () {
        var abrir = document.getElementById('btn-baixar-cp') || document.getElementById('btn-cancelar-baixa-cp');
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

        abrir.addEventListener('click', function () {
            corpo.innerHTML = '<p style="padding:20px">Carregando...</p>';
            modal.classList.add('visivel');

            fetch('<?= site_url('financeiro/conta_pagar_baixar_modal/' . $registro['id']) . $query_modal ?>', {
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
                corpo.innerHTML = '<p style="padding:20px">Nao foi possivel carregar a baixa da conta a pagar.</p>';
                ligarBotoes();
            });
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

        abrir.addEventListener('click', function () {
            corpo.innerHTML = '<p style="padding:20px">Carregando...</p>';
            modal.classList.add('visivel');

            fetch('<?= site_url('financeiro/conta_pagar_gerar_parcelas_modal/' . $registro['id']) . $query_modal ?>', {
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
            })
            .catch(function () {
                corpo.innerHTML = '<p style="padding:20px">Não foi possível carregar a geração de parcelas.</p>';
                ligarBotoes();
            });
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

<script src="<?= base_url('assets/js/financeiro.js') ?>"></script>
<script src="<?= base_url('assets/js/autocomplete.js') ?>"></script>

<?php if ($edicao && (int) $registro['situacao'] === 1): ?>
<div class="modal-confirmacao modal-fechamento" id="modal-cancelar-titulo-cp" role="dialog" aria-modal="true" aria-label="Cancelar título">
    <div class="modal-confirmacao-caixa modal-fechamento-caixa" style="max-width:520px;">
        <h4 style="margin:0 0 10px;">Confirma Cancelamento da Conta a Pagar</h4>
        <div style="margin-bottom:18px;">
            <label style="display:block; font-weight:700; font-size:11px; margin-bottom:6px;">Motivo do cancelamento</label>
            <input type="text" name="motivo_cancelar_cp" id="motivo_cancelar_cp" maxlength="200"
                   placeholder="Informe o motivo do cancelamento"
                   style="width:100%; box-sizing:border-box; height:32px; font-size:12px; border:1px solid #7f90a8; border-radius:3px; padding:4px 6px;">
        </div>
        <div class="modal-confirmacao-acoes" style="justify-content:flex-end; gap:10px;">
            <button type="button" class="botao secundario" id="btn-cancelar-titulo-nao">Não</button>
            <button type="button" class="botao perigo" id="btn-cancelar-titulo-sim">Sim</button>
        </div>
    </div>
</div>

<?php endif; ?>

<?php if ($edicao && (int) $registro['situacao'] !== 2): ?>
<div class="modal-confirmacao modal-fechamento" id="modal-excluir-cp" role="dialog" aria-modal="true" aria-label="Excluir título">
    <div class="modal-confirmacao-caixa modal-fechamento-caixa" style="max-width:520px;">
        <h4 style="margin:0 0 10px;">Confirma Exclusão</h4>
        <p style="margin-bottom:18px;">Confirma a exclusão do título <strong><?= (int) $registro['numero'] ?>/<?= (int) $registro['parcela'] ?></strong>?</p>
        <div class="modal-confirmacao-acoes" style="justify-content:flex-end; gap:10px;">
            <button type="button" class="botao secundario" id="btn-excluir-cp-nao">Não</button>
            <button type="button" class="botao perigo" id="btn-excluir-cp-sim">Sim</button>
        </div>
    </div>
</div>

<?php endif; ?>

<script>
(function () {
    // Modal Cancelar Título
    var btnCancelarTitulo = document.getElementById('btn-cancelar-titulo-cp');
    var modalCancelarTitulo = document.getElementById('modal-cancelar-titulo-cp');
    var btnSimCancelar = document.getElementById('btn-cancelar-titulo-sim');
    var btnNaoCancelar = document.getElementById('btn-cancelar-titulo-nao');

    if (btnCancelarTitulo && modalCancelarTitulo && btnSimCancelar && btnNaoCancelar) {
        function fecharCancelar() { modalCancelarTitulo.classList.remove('visivel'); }

        btnCancelarTitulo.addEventListener('click', function () {
            modalCancelarTitulo.classList.add('visivel');
            document.getElementById('motivo_cancelar_cp').focus();
        });

        btnNaoCancelar.addEventListener('click', fecharCancelar);

        btnSimCancelar.addEventListener('click', function () {
            var motivo = document.getElementById('motivo_cancelar_cp').value.trim();
            if (motivo === '') {
                document.getElementById('motivo_cancelar_cp').focus();
                return;
            }

            var fd = new FormData();
            fd.append('motivo', motivo);

            var csrf = document.querySelector('input[name="biostech_csrf"]');
            if (csrf) { fd.append(csrf.name, csrf.value); }

            fetch('<?= site_url('financeiro/conta_pagar_cancelar/' . $registro['id']) ?>', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            })
            .then(function (resposta) {
                if (!resposta.ok) { throw new Error('erro'); }
                return resposta.text();
            })
            .then(function () {
                modalCancelarTitulo.classList.remove('visivel');
                window.location.reload();
            })
            .catch(function () {
                window.avisoSistema('Não foi possível cancelar o título.');
            });
        });
document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && modalCancelarTitulo.classList.contains('visivel')) { fecharCancelar(); }
        });
    }

    // Modal Excluir
    var btnExcluir = document.getElementById('btn-excluir-cp');
    var modalExcluir = document.getElementById('modal-excluir-cp');
    var btnSimExcluir = document.getElementById('btn-excluir-cp-sim');
    var btnNaoExcluir = document.getElementById('btn-excluir-cp-nao');

    if (btnExcluir && modalExcluir && btnSimExcluir && btnNaoExcluir) {
        function fecharExcluir() { modalExcluir.classList.remove('visivel'); }

        btnExcluir.addEventListener('click', function () {
            modalExcluir.classList.add('visivel');
        });

        btnNaoExcluir.addEventListener('click', fecharExcluir);

        btnSimExcluir.addEventListener('click', function () {
            var form = document.createElement('form');
            form.method = 'POST';
            form.action = '<?= site_url('financeiro/conta_pagar_excluir/' . $registro['id']) ?>';
            form.style.display = 'none';

            var csrf = document.querySelector('input[name="biostech_csrf"]');
            if (csrf) {
                var campoCsrf = document.createElement('input');
                campoCsrf.type = 'hidden';
                campoCsrf.name = csrf.name;
                campoCsrf.value = csrf.value;
                form.appendChild(campoCsrf);
            }

            <?php if ($modal): ?>
                var campoModal = document.createElement('input');
                campoModal.type = 'hidden';
                campoModal.name = 'modal';
                campoModal.value = '1';
                form.appendChild(campoModal);

                var campoPedido = document.createElement('input');
                campoPedido.type = 'hidden';
                campoPedido.name = 'pedido';
                campoPedido.value = '<?= (int) $pedido_numero ?>';
                form.appendChild(campoPedido);
            <?php endif; ?>

            document.body.appendChild(form);
            form.submit();
        });
document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && modalExcluir.classList.contains('visivel')) { fecharExcluir(); }
        });
    }
})();
</script>

<?php if ($modal): ?>
<script>
(function () {
    var botao = document.getElementById('btn-fechar-modal-cp');

    if (!botao) { return; }

    botao.addEventListener('click', function () {
        if (window.parent && window.parent !== window
            && typeof window.parent.fecharModalContasPagar === 'function')
        {
            window.parent.fecharModalContasPagar();
        }
    });
})();
</script>
<?php endif; ?>
