<?php
$aberto = empty($registro) || $registro['status'] === 'aberto';
$id_inv = ! empty($registro) ? (int) $registro['id'] : 0;
?>
<div class="painel">
    <div class="painel-cabecalho">
        <h3><?= $id_inv > 0 ? 'Inventário de estoque #' . $id_inv : 'Novo inventário de estoque' ?></h3>
        <div class="acoes-ficha">
            <a class="botao secundario pequeno" href="<?= site_url('estoque/inventarios') ?>">Voltar</a>
        </div>
    </div>

    <div class="painel-corpo">
        <?= form_open('estoque/inventario' . ($id_inv > 0 ? '/' . $id_inv : ''), array('id' => 'form-inventario')) ?>
            <input type="hidden" name="id" value="<?= $id_inv ?>">

            <div class="form-grid">
                <div class="campo" style="grid-column: span 2;">
                    <label>Número do inventário</label>
                    <input type="text" value="<?= $id_inv > 0 ? $id_inv : 'Automático' ?>" readonly tabindex="-1">
                </div>

                <div class="campo" style="grid-column: span 2;">
                    <label for="data">Data da contagem *</label>
                    <input type="date" name="data" id="data" value="<?= html_escape(! empty($registro['data']) ? $registro['data'] : date('Y-m-d')) ?>" <?= ! $aberto ? 'readonly' : '' ?>>
                </div>

                <div class="campo" style="grid-column: span 4;">
                    <label for="funcionario_contagem_id">Funcionário que realizou a contagem</label>
                    <select name="funcionario_contagem_id" id="funcionario_contagem_id" <?= ! $aberto ? 'disabled' : '' ?>>
                        <option value="">(não informado)</option>
                        <?php foreach ($funcionarios as $f): ?>
                            <option value="<?= (int) $f['id'] ?>" <?= (! empty($registro['funcionario_contagem_id']) && (int)$registro['funcionario_contagem_id'] === (int)$f['id']) ? 'selected' : '' ?>><?= html_escape($f['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo" style="grid-column: span 4;">
                    <label for="funcionario_lancamento_id">Funcionário que lançou o inventário</label>
                    <select name="funcionario_lancamento_id" id="funcionario_lancamento_id" <?= ! $aberto ? 'disabled' : '' ?>>
                        <option value="">(não informado)</option>
                        <?php foreach ($funcionarios as $f): ?>
                            <option value="<?= (int) $f['id'] ?>" <?= (! empty($registro['funcionario_lancamento_id']) && (int)$registro['funcionario_lancamento_id'] === (int)$f['id']) ? 'selected' : '' ?>><?= html_escape($f['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo" style="grid-column: span 12;">
                    <label for="observacao">Motivo / observação</label>
                    <textarea name="observacao" id="observacao" rows="2" style="min-height:40px;" <?= ! $aberto ? 'readonly' : '' ?>><?= html_escape(! empty($registro['observacao']) ? $registro['observacao'] : '') ?></textarea>
                </div>
            </div>

            <div class="form-acoes" style="flex-wrap:wrap; align-items:center;">
                <?php if ($aberto): ?>
                    <button type="submit" class="botao" id="btn-gravar-inventario"><?= $id_inv > 0 ? 'Gravar Dados' : 'Criar inventário' ?></button>
                    <?php if ($id_inv > 0): ?>
                        <button type="submit" class="botao sucesso" form="form-confirmar-inv" id="btn-confirmar-inventario">Confirmar Inventário</button>
                    <?php endif; ?>
                <?php endif; ?>
                <a class="botao secundario" href="<?= site_url('estoque/inventarios') ?>">Fechar Tela</a>
                <?php if ($aberto && $id_inv > 0): ?>
                    <span class="ajuda" style="margin-left:4px; color:#b45309; font-weight:600;">Ao confirmar, o estoque de todos os produtos da lista será ajustado pela diferença contada.</span>
                <?php endif; ?>
                <?php if (! $aberto): ?>
                    <span class="badge ok" style="margin-left:8px;">Inventário fechado</span>
                <?php endif; ?>
            </div>
        <?= form_close() ?>
    </div>
</div>

<?php if ($id_inv > 0): ?>
<div class="painel" style="margin-top:16px;">
    <div class="painel-cabecalho">
        <h3>Produtos inventariados</h3>
    </div>
    <div class="painel-corpo">
        <?php if ($aberto): ?>
        <?= form_open('estoque/inventario_item_add', array('id' => 'form-add-item-inv')) ?>
            <input type="hidden" name="inventario_id" value="<?= $id_inv ?>">
            <div class="form-grid" style="align-items:end;">
                <div class="campo" style="grid-column: span 6;">
                    <label for="produto_busca_inv">Produto</label>
                    <div class="autocomplete"
                         data-url="<?= site_url('estoque/buscar_produtos') ?>"
                         data-estoque="#saldo_atual_inv"
                         data-unidade="#unidade_inv">
                        <input type="text" id="produto_busca_inv" class="autocomplete-busca" placeholder="Código ou descrição do produto..." autocomplete="off">
                        <input type="hidden" name="produto_id" id="produto_id_inv">
                        <div class="autocomplete-lista"></div>
                    </div>
                </div>
                <div class="campo" style="grid-column: span 1;">
                    <label>Unid.</label>
                    <input type="text" id="unidade_inv" readonly tabindex="-1">
                </div>
                <div class="campo" style="grid-column: span 2;">
                    <label>Saldo atual</label>
                    <input type="text" id="saldo_atual_inv" readonly tabindex="-1" data-sem-moeda>
                </div>
                <div class="campo" style="grid-column: span 2;">
                    <label for="quantidade_contada">Qtd. contada</label>
                    <input type="number" name="quantidade_contada" id="quantidade_contada" min="0" step="1" value="0">
                </div>
                <div class="campo" style="grid-column: span 1;">
                    <label>&nbsp;</label>
                    <button type="submit" class="botao" style="width:100%;">Adicionar</button>
                </div>
            </div>
        <?= form_close() ?>
        <hr class="divisor">
        <?php endif; ?>

        <div class="tabela-wrap">
            <table class="tabela">
                <thead>
                    <tr>
                        <th style="width:50px">#</th>
                        <th>Produto</th>
                        <th class="centro" style="width:70px">Unid.</th>
                        <th class="num" style="width:110px">Saldo sistema</th>
                        <th class="num" style="width:110px">Qtd. contada</th>
                        <th class="num" style="width:100px">Diferença</th>
                        <th class="num" style="width:110px">Saldo atual</th>
                        <?php if ($aberto): ?><th class="centro" style="width:140px">Ações</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($itens)): ?>
                        <tr><td colspan="<?= $aberto ? 8 : 7 ?>" class="vazio">Nenhum produto adicionado ao inventário.</td></tr>
                    <?php else: $n=0; foreach ($itens as $it): $n++; $dif=(int)$it['diferenca']; ?>
                        <tr>
                            <td class="num"><?= $n ?></td>
                            <td><?= html_escape(($it['produto_codigo'] ? $it['produto_codigo'].' - ' : '') . $it['produto']) ?></td>
                            <td class="centro"><?= html_escape($it['unidade']) ?></td>
                            <td class="num"><?= numero_br($it['saldo_sistema'], 0) ?></td>
                            <td class="num" style="font-weight:700;"><?= numero_br($it['quantidade_contada'], 0) ?></td>
                            <td class="num">
                                <?php if ($dif === 0): ?>
                                    <span class="badge ok">0</span>
                                <?php else: ?>
                                    <span class="badge <?= $dif > 0 ? 'info' : 'alerta' ?>"><?= $dif > 0 ? '+' : '' ?><?= numero_br($dif) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="num"><?= numero_br($it['saldo_atual'], 0) ?></td>
                            <?php if ($aberto): ?>
                            <td class="centro" style="white-space:nowrap;">
                                <button type="button" class="botao secundario pequeno btn-editar-item-inv"
                                    data-produto-id="<?= (int) $it['produto_id'] ?>"
                                    data-produto-nome="<?= html_escape(($it['produto_codigo'] ? $it['produto_codigo'].' - ' : '') . $it['produto']) ?>"
                                    data-unidade="<?= html_escape($it['unidade']) ?>"
                                    data-saldo="<?= (int) $it['saldo_atual'] ?>"
                                    data-contada="<?= (int) $it['quantidade_contada'] ?>">Editar</button>
                                <?= form_open('estoque/inventario_item_remover', array('style' => 'display:inline')) ?>
                                    <input type="hidden" name="inventario_id" value="<?= $id_inv ?>">
                                    <input type="hidden" name="produto_id" value="<?= (int) $it['produto_id'] ?>">
                                    <button type="submit" class="botao perigo pequeno" data-confirmar-exclusao="Remover este produto do inventário?">Remover</button>
                                <?= form_close() ?>
                            </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($aberto): ?>
        <div style="display:none;">
            <?= form_open('estoque/inventario_confirmar', array('id' => 'form-confirmar-inv')) ?>
                <input type="hidden" name="inventario_id" value="<?= $id_inv ?>">
            <?= form_close() ?>
        </div>

        <div id="modal-confirmar-inventario" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:9999; padding:20px;">
            <div style="background:#fff; max-width:560px; width:100%; margin:60px auto; border-radius:6px; overflow:hidden; box-shadow:0 10px 30px rgba(0,0,0,.25);">
                <div style="padding:14px 16px; border-bottom:1px solid #e5e7eb; background:#f8f9fb;">
                    <strong>Confirmação</strong>
                </div>
                <div style="padding:18px 16px; font-size:14px; color:#333; line-height:1.5;">
                    <div style="font-weight:600; margin-bottom:10px;">Confirma fechamento do inventário?</div>
                    <div style="padding:12px 14px; border-radius:4px; background:#fff3cd; color:#856404; border:1px solid #ffeeba; font-weight:600;">
                        ATENÇÃO: ao confirmar, os produtos e quantidades do inventário não poderão ser alterados. O estoque será ajustado pela diferença contada.
                    </div>
                </div>
                <div style="display:flex; gap:8px; justify-content:flex-end; padding:12px 16px; border-top:1px solid #e5e7eb; background:#fafafa;">
                    <button type="button" class="botao secundario" id="modal-confirmar-inventario-nao">Não</button>
                    <button type="button" class="botao sucesso" id="modal-confirmar-inventario-sim">Sim</button>
                </div>
            </div>
        </div>

        <div id="modal-aviso-inventario" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:9999; padding:20px;">
            <div style="background:#fff; max-width:520px; width:100%; margin:60px auto; border-radius:6px; overflow:hidden; box-shadow:0 10px 30px rgba(0,0,0,.25);">
                <div style="padding:14px 16px; border-bottom:1px solid #e5e7eb; background:#f8f9fb;">
                    <strong>Aten\u00e7\u00e3o</strong>
                </div>
                <div style="padding:18px 16px; font-size:14px; color:#333; line-height:1.5;">
                    <div id="modal-aviso-inventario-texto"></div>
                </div>
                <div style="display:flex; gap:8px; justify-content:flex-end; padding:12px 16px; border-top:1px solid #e5e7eb; background:#fafafa;">
                    <button type="button" class="botao secundario" id="modal-aviso-inventario-ok">OK</button>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="<?= base_url('assets/js/autocomplete.js') ?>"></script>
<script>
(function () {
    // Confirmar inventário
    var formConf = document.getElementById('form-confirmar-inv');
    var modalConf = document.getElementById('modal-confirmar-inventario');
    var btnConfSim = document.getElementById('modal-confirmar-inventario-sim');
    var btnConfNao = document.getElementById('modal-confirmar-inventario-nao');
    if (formConf) {
        var confirmado = false;
        function abrirConfirmacaoInventario() {
            var erros = [];
            var data = document.getElementById('data');
            var cont = document.getElementById('funcionario_contagem_id');
            var lanc = document.getElementById('funcionario_lancamento_id');
            if (!data || !data.value) { erros.push('Data da contagem'); }
            if (!cont || !cont.value) { erros.push('Funcionário que realizou a contagem'); }
            if (!lanc || !lanc.value) { erros.push('Funcionário que lançou o inventário'); }
            var itens = document.querySelectorAll('.btn-editar-item-inv');
            if (!itens || itens.length === 0) { erros.push('Pelo menos um produto lançado no inventário'); }
            if (erros.length > 0) {
                var modalAviso = document.getElementById('modal-aviso-inventario');
                var textoAviso = document.getElementById('modal-aviso-inventario-texto');
                if (modalAviso && textoAviso) {
                    var html = '<div style="font-weight:600; margin-bottom:10px;">Para fechar o inventário é obrigatório informar:</div>';
                    html += '<ul style="margin:0 0 12px 18px; padding:0;">';
                    for (var i = 0; i < erros.length; i++) { html += '<li>' + erros[i] + '</li>'; }
                    html += '</ul>';
                    html += '<div>Preencha os campos e clique em <strong>Gravar Dados</strong> antes de confirmar.</div>';
                    textoAviso.innerHTML = html;
                    modalAviso.style.display = 'block';
                } else {
                    window.alert('Para fechar o inventário é obrigatório informar:\n- ' + erros.join('\n- ') + '\n\nPreencha os campos e clique em "Gravar Dados" antes de confirmar.');
                }
                return;
            }
            if (modalConf) { modalConf.style.display = 'block'; }
            else if (window.confirm('Confirma fechamento do invent?rio?\n\nATEN??O: ao confirmar, os produtos e quantidades do invent?rio n?o poder?o ser alterados. O estoque ser? ajustado pela diferen?a contada.')) {
                confirmado = true; formConf.submit();
            }
        }
        function fecharConfirmacaoInventario() {
            if (modalConf) { modalConf.style.display = 'none'; }
        }
        formConf.addEventListener('submit', function (ev) {
            if (confirmado) return;
            ev.preventDefault();
            abrirConfirmacaoInventario();
        });
        if (btnConfNao) btnConfNao.addEventListener('click', fecharConfirmacaoInventario);
        if (btnConfSim) btnConfSim.addEventListener('click', function () {
            confirmado = true;
            fecharConfirmacaoInventario();
            formConf.submit();
        });
        if (modalConf) {
            modalConf.addEventListener('click', function (ev) {
                if (ev.target === modalConf) fecharConfirmacaoInventario();
            });
        }

        var modalAviso = document.getElementById('modal-aviso-inventario');
        var btnAvisoOk = document.getElementById('modal-aviso-inventario-ok');
        function fecharAvisoInventario() {
            if (modalAviso) { modalAviso.style.display = 'none'; }
        }
        if (btnAvisoOk) btnAvisoOk.addEventListener('click', fecharAvisoInventario);
        if (modalAviso) {
            modalAviso.addEventListener('click', function (ev) {
                if (ev.target === modalAviso) fecharAvisoInventario();
            });
        }
    }

    // Gravar dados do inventário (cabeçalho)
    var formInv = document.getElementById('form-inventario');
    if (formInv) {
        var gravado = false;
        var isNovo = <?= $id_inv > 0 ? 'false' : 'true' ?>;
        formInv.addEventListener('submit', function (ev) {
            // não intercepta o submit disparado pelo botão confirmar (que tem form="form-confirmar-inv")
            var submitter = ev.submitter;
            if (submitter && submitter.id === 'btn-confirmar-inventario') return;
            if (gravado) return;
            ev.preventDefault();
            var msg = isNovo
                ? 'Confirma Gravação dos dados do inventário?'
                : 'Confirma Gravação/Alteração dos dados do inventário?';
            if (window.confirm(msg)) { gravado = true; formInv.submit(); }
        });
    }

    // Editar item já adicionado (preenche o formulário de adição)
    var btns = document.querySelectorAll('.btn-editar-item-inv');
    for (var i = 0; i < btns.length; i++) {
        btns[i].addEventListener('click', function () {
            var pid = this.getAttribute('data-produto-id');
            var nome = this.getAttribute('data-produto-nome') || '';
            var un = this.getAttribute('data-unidade') || '';
            var saldo = this.getAttribute('data-saldo') || '0';
            var contada = this.getAttribute('data-contada') || '0';
            var hid = document.getElementById('produto_id_inv');
            var busca = document.getElementById('produto_busca_inv');
            var unEl = document.getElementById('unidade_inv');
            var saldoEl = document.getElementById('saldo_atual_inv');
            var qtdEl = document.getElementById('quantidade_contada');
            if (hid) hid.value = pid;
            if (busca) busca.value = nome;
            if (unEl) unEl.value = un;
            if (saldoEl) saldoEl.value = saldo;
            if (qtdEl) { qtdEl.value = contada; qtdEl.focus(); qtdEl.select(); }
            var formAdd = document.getElementById('form-add-item-inv');
            if (formAdd) formAdd.scrollIntoView({behavior:'smooth', block:'center'});
        });
    }
})();
</script>
<?php endif; ?>
