<div class="painel">
    <div class="painel-cabecalho">
        <h3>Troca de Produtos nos Arquivos</h3>
    </div>

    <div class="painel-corpo">
        <div style="margin-bottom:14px; padding:12px 14px; border:1px solid #f1c7c7; background:#fff5f5; border-radius:4px; color:#8a1f1f;">
            <div style="text-align:left; font-size:18px; font-weight:800; margin-bottom:8px;">Atenção !!!</div>
            <div style="font-weight:600; line-height:1.5;">
                Este procedimento substitui o produto a ser trocado pelo produto destino em todos os arquivos/movimentos.<br>
                O saldo do produto base será somado ao saldo do produto de destino. Confirme os produtos antes de executar.
            </div>
        </div>

        <?= form_open('estoque/troca_produtos', array('id' => 'form-troca-produtos')) ?>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:18px; align-items:start;">
            <div class="painel" style="margin:0;">
                <div class="painel-cabecalho"><h3>Produto a Ser Trocado (sai)</h3></div>
                <div class="painel-corpo">
                    <div class="form-grid">
                        <div class="campo full">
                            <label for="busca_sai">Localizar produto a trocar *</label>
                            <div class="autocomplete" id="ac_sai" data-url="<?= site_url('estoque/buscar_produtos') ?>">
                                <input type="text" id="busca_sai" class="autocomplete-busca" autocomplete="off"
                                       placeholder="Digite código ou descrição..."
                                       value="<?= ! empty($produto_sai) ? html_escape($produto_sai['descricao']) : '' ?>">
                                <input type="hidden" name="cod_prod_sai" id="cod_prod_sai"
                                       value="<?= ! empty($produto_sai) ? (int) $produto_sai['id'] : '' ?>">
                                <div class="autocomplete-lista"></div>
                            </div>
                        </div>

                        <div class="campo" style="grid-column:span 2;"><label>Código</label><input type="text" id="sai_codigo" readonly tabindex="-1" value="<?= ! empty($produto_sai) ? html_escape($produto_sai['codigo']) : '' ?>"></div>
                        <div class="campo" style="grid-column:span 10;"><label>Descrição</label><input type="text" id="sai_descricao" readonly tabindex="-1" value="<?= ! empty($produto_sai) ? html_escape($produto_sai['descricao']) : '' ?>"></div>
                        <div class="campo quarto"><label>Unidade</label><input type="text" id="sai_unidade" readonly tabindex="-1" value="<?= ! empty($produto_sai) ? html_escape($produto_sai['unidade']) : '' ?>"></div>
                        <div class="campo quarto"><label>Cor</label><input type="text" id="sai_cor" readonly tabindex="-1" value="<?= ! empty($produto_sai) ? html_escape($produto_sai['cor']) : '' ?>"></div>
                        <div class="campo quarto"><label>Referência</label><input type="text" id="sai_referencia" readonly tabindex="-1" value="<?= ! empty($produto_sai) ? html_escape($produto_sai['referencia']) : '' ?>"></div>
                        <div class="campo quarto"><label>Marca</label><input type="text" id="sai_marca" readonly tabindex="-1" value="<?= ! empty($produto_sai) ? html_escape($produto_sai['marca']) : '' ?>"></div>
                        <div class="campo quarto"><label>Saldo</label><input type="text" id="sai_saldo" readonly tabindex="-1" data-sem-moeda value="<?= ! empty($produto_sai) ? numero_br($produto_sai['saldo']) : '' ?>"></div>
                        <div class="campo quarto"><label>Valor Compra</label><input type="text" id="sai_compra" readonly tabindex="-1" value="<?= ! empty($produto_sai) ? moeda_br($produto_sai['valor_compra']) : '' ?>"></div>
                        <div class="campo quarto"><label>% Lucro</label><input type="text" id="sai_lucro" readonly tabindex="-1" value="<?php
                            if (! empty($produto_sai)) {
                                $pc = (float)$produto_sai['valor_compra'];
                                $pv = (float)$produto_sai['valor_venda'];
                                echo $pc > 0 ? html_escape(number_format((($pv - $pc) / $pc) * 100, 2, ',', '.')) : '0,00';
                            }
                        ?>"></div>
                        <div class="campo quarto"><label>Valor Venda</label><input type="text" id="sai_venda" readonly tabindex="-1" value="<?= ! empty($produto_sai) ? moeda_br($produto_sai['valor_venda']) : '' ?>"></div>
                    </div>
                </div>
            </div>

            <div class="painel" style="margin:0;">
                <div class="painel-cabecalho"><h3>Produto Destino (permanece)</h3></div>
                <div class="painel-corpo">
                    <div class="form-grid">
                        <div class="campo full">
                            <label for="busca_fica">Localizar produto destino *</label>
                            <div class="autocomplete" id="ac_fica" data-url="<?= site_url('estoque/buscar_produtos') ?>">
                                <input type="text" id="busca_fica" class="autocomplete-busca" autocomplete="off"
                                       placeholder="Digite código ou descrição..."
                                       value="<?= ! empty($produto_fica) ? html_escape($produto_fica['descricao']) : '' ?>">
                                <input type="hidden" name="cod_prod_fica" id="cod_prod_fica"
                                       value="<?= ! empty($produto_fica) ? (int) $produto_fica['id'] : '' ?>">
                                <div class="autocomplete-lista"></div>
                            </div>
                        </div>

                        <div class="campo" style="grid-column:span 2;"><label>Código</label><input type="text" id="fica_codigo" readonly tabindex="-1" value="<?= ! empty($produto_fica) ? html_escape($produto_fica['codigo']) : '' ?>"></div>
                        <div class="campo" style="grid-column:span 10;"><label>Descrição</label><input type="text" id="fica_descricao" readonly tabindex="-1" value="<?= ! empty($produto_fica) ? html_escape($produto_fica['descricao']) : '' ?>"></div>
                        <div class="campo quarto"><label>Unidade</label><input type="text" id="fica_unidade" readonly tabindex="-1" value="<?= ! empty($produto_fica) ? html_escape($produto_fica['unidade']) : '' ?>"></div>
                        <div class="campo quarto"><label>Cor</label><input type="text" id="fica_cor" readonly tabindex="-1" value="<?= ! empty($produto_fica) ? html_escape($produto_fica['cor']) : '' ?>"></div>
                        <div class="campo quarto"><label>Referência</label><input type="text" id="fica_referencia" readonly tabindex="-1" value="<?= ! empty($produto_fica) ? html_escape($produto_fica['referencia']) : '' ?>"></div>
                        <div class="campo quarto"><label>Marca</label><input type="text" id="fica_marca" readonly tabindex="-1" value="<?= ! empty($produto_fica) ? html_escape($produto_fica['marca']) : '' ?>"></div>
                        <div class="campo quarto"><label>Saldo</label><input type="text" id="fica_saldo" readonly tabindex="-1" data-sem-moeda value="<?= ! empty($produto_fica) ? numero_br($produto_fica['saldo']) : '' ?>"></div>
                        <div class="campo quarto"><label>Valor Compra</label><input type="text" id="fica_compra" readonly tabindex="-1" value="<?= ! empty($produto_fica) ? moeda_br($produto_fica['valor_compra']) : '' ?>"></div>
                        <div class="campo quarto"><label>% Lucro</label><input type="text" id="fica_lucro" readonly tabindex="-1" value="<?php
                            if (! empty($produto_fica)) {
                                $pc = (float)$produto_fica['valor_compra'];
                                $pv = (float)$produto_fica['valor_venda'];
                                echo $pc > 0 ? html_escape(number_format((($pv - $pc) / $pc) * 100, 2, ',', '.')) : '0,00';
                            }
                        ?>"></div>
                        <div class="campo quarto"><label>Valor Venda</label><input type="text" id="fica_venda" readonly tabindex="-1" value="<?= ! empty($produto_fica) ? moeda_br($produto_fica['valor_venda']) : '' ?>"></div>
                    </div>
                </div>
            </div>
        </div>

        <div style="margin-top:16px; padding:12px 14px; border:1px solid #f0d9a8; background:#fffaf0; border-radius:4px;">
            <label style="display:flex; gap:10px; align-items:flex-start; cursor:pointer;">
                <input type="checkbox" name="apagar_destino" id="apagar_destino" value="1" style="margin-top:3px;">
                <span>
                    <strong>Apagar o produto de destino do cadastro após a troca.</strong>
                    <div class="ajuda">Se marcado, o produto trocado será excluído após a transferência das referências e do saldo. Se houver referências pendentes, a operação será cancelada.</div>
                </span>
            </label>
        </div>

        <div class="form-acoes">
            <button type="submit" class="botao" id="btn-executar-troca">Efetuar a Troca</button>
            <button type="button" class="botao secundario" id="btn-limpar-troca">Limpar</button>
            <a class="botao secundario" href="<?= site_url('estoque') ?>">Fechar</a>
        </div>

        <?= form_close() ?>
    </div>
</div>

<div id="modal-confirma-troca" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:9999; padding:20px;">
    <div style="background:#fff; max-width:520px; width:100%; margin:80px auto; border-radius:6px; overflow:hidden; box-shadow:0 10px 30px rgba(0,0,0,.25);">
        <div style="padding:14px 16px; border-bottom:1px solid #e5e7eb; background:#f8f9fb;">
            <strong>Confirmação</strong>
        </div>
        <div style="padding:18px 16px; font-size:14px; color:#333;">
            <div id="modal-confirma-troca-texto" style="font-weight:600;">Confirma a Troca do Produto?</div>
            <div id="modal-confirma-troca-aviso" style="display:none; margin-top:12px; padding:10px 12px; border-radius:4px; background:#fde8e8; color:#b42318; border:1px solid #f5c2c2; font-weight:700;">
                O produto a ser substituído será apagado do sistema
            </div>
        </div>
        <div style="display:flex; gap:8px; justify-content:flex-end; padding:12px 16px; border-top:1px solid #e5e7eb; background:#fafafa;">
            <button type="button" class="botao" id="modal-confirma-troca-sim">Sim</button>
            <button type="button" class="botao secundario" id="modal-confirma-troca-nao">Não</button>
        </div>
    </div>
</div>

<script src="<?= base_url('assets/js/autocomplete.js') ?>"></script>
<script>
(function () {
    function moeda(v) {
        var n = Number(v || 0);
        return n.toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }
    function numero(v) {
        var n = Number(v || 0);
        return n.toLocaleString('pt-BR');
    }
    function perc(compra, venda) {
        compra = Number(compra || 0);
        venda = Number(venda || 0);
        if (compra <= 0) return '0,00';
        return (((venda - compra) / compra) * 100).toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }
    function setVal(id, v) { var el = document.getElementById(id); if (el) el.value = v || ''; }
    function preencher(prefixo, item) {
        setVal(prefixo + '_codigo', item.codigo || item.id || '');
        setVal(prefixo + '_descricao', item.descricao || '');
        setVal(prefixo + '_unidade', item.unidade || '');
        setVal(prefixo + '_saldo', item.saldo !== undefined ? numero(item.saldo) : '');
        setVal(prefixo + '_referencia', item.referencia || '');
        setVal(prefixo + '_marca', item.marca || '');
        setVal(prefixo + '_cor', item.cor || '');
        setVal(prefixo + '_compra', moeda(item.valor_compra));
        setVal(prefixo + '_venda', moeda(item.valor_venda));
        setVal(prefixo + '_lucro', perc(item.valor_compra, item.valor_venda));
    }
    function limpar(prefixo) {
        ['codigo','descricao','unidade','saldo','referencia','marca','cor','compra','venda','lucro'].forEach(function (c) { setVal(prefixo + '_' + c, ''); });
    }

    var acFica = document.getElementById('ac_fica');
    var acSai = document.getElementById('ac_sai');
    if (acFica) {
        acFica.biostechParametrosAutocomplete = function () {
            var sai = document.getElementById('cod_prod_sai');
            return { excluir_id: sai ? sai.value : '' };
        };
        acFica.addEventListener('autocomplete:selecionar', function (e) { preencher('fica', e.detail || {}); });
        var buscaFica = document.getElementById('busca_fica');
        if (buscaFica) buscaFica.addEventListener('input', function () { if (!this.value.trim()) { document.getElementById('cod_prod_fica').value = ''; limpar('fica'); } });
    }
    if (acSai) {
        acSai.addEventListener('autocomplete:selecionar', function (e) {
            preencher('sai', e.detail || {});
            var fica = document.getElementById('cod_prod_fica');
            if (fica && fica.value && String(fica.value) === String((e.detail || {}).id || '')) {
                fica.value = '';
                var buscaFica = document.getElementById('busca_fica');
                if (buscaFica) buscaFica.value = '';
                limpar('fica');
            }
        });
        var buscaSai = document.getElementById('busca_sai');
        if (buscaSai) buscaSai.addEventListener('input', function () {
            if (!this.value.trim()) { document.getElementById('cod_prod_sai').value = ''; limpar('sai'); }
        });
    }

    var btnLimpar = document.getElementById('btn-limpar-troca');
    if (btnLimpar) {
        btnLimpar.addEventListener('click', function () {
            ['cod_prod_fica','cod_prod_sai','busca_fica','busca_sai'].forEach(function (id) { var el = document.getElementById(id); if (el) el.value = ''; });
            limpar('fica');
            limpar('sai');
            var ck = document.getElementById('apagar_destino'); if (ck) ck.checked = false;
        });
    }

    var form = document.getElementById('form-troca-produtos');
    var modal = document.getElementById('modal-confirma-troca');
    var aviso = document.getElementById('modal-confirma-troca-aviso');
    var btnSim = document.getElementById('modal-confirma-troca-sim');
    var btnNao = document.getElementById('modal-confirma-troca-nao');
    var confirmado = false;

    function abrirConfirmacao() {
        if (!modal) return;
        var apagar = document.getElementById('apagar_destino').checked;
        if (aviso) aviso.style.display = apagar ? 'block' : 'none';
        modal.style.display = 'block';
    }
    function fecharConfirmacao() {
        if (modal) modal.style.display = 'none';
    }

    if (form) {
        form.addEventListener('submit', function (e) {
            if (confirmado) return true;
            var fica = document.getElementById('cod_prod_fica').value;
            var sai = document.getElementById('cod_prod_sai').value;
            if (!fica || !sai) {
                e.preventDefault();
                window.avisoSistema('Selecione o produto a ser trocado e o produto destino.');
                return;
            }
            if (fica === sai) {
                e.preventDefault();
                window.avisoSistema('O produto a ser trocado e o produto destino devem ser diferentes.');
                return;
            }
            e.preventDefault();
            abrirConfirmacao();
            return false;
        });
    }

    if (btnNao) btnNao.addEventListener('click', fecharConfirmacao);
    if (btnSim) btnSim.addEventListener('click', function () {
        confirmado = true;
        fecharConfirmacao();
        if (form) form.submit();
    });
    if (modal) modal.addEventListener('click', function (e) {
        if (e.target === modal) fecharConfirmacao();
    });
})();
</script>
