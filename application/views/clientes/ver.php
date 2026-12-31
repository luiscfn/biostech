<?php
$tipo  = (string) $registro['tipo'];
$ativo = bd_bool($registro['ativo']);
$voltar = isset($voltar) ? voltar_validar($voltar) : '';
$voltar_url = voltar_destino($voltar, 'clientes');
$retorno_pagina = retorno_atual();
?>
<div class="painel">
    <div class="painel-cabecalho">
        <h3>Cliente: <?= html_escape($registro['nome']) ?></h3>
        <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
            <?php if ($ativo): ?>
                <span class="badge ok" style="font-size:13px; padding:6px 10px;">Ativo</span>
            <?php else: ?>
                <span class="badge off" style="font-size:13px; padding:6px 10px;">Inativo</span>
            <?php endif; ?>
            <span class="badge info" style="font-size:13px; padding:6px 10px;">código <?= (int) $registro['id'] ?></span>

            <?php if ( ! empty($especial_qtd)): ?>
                <span class="badge info" style="font-size:13px; padding:6px 10px;">Cliente especial</span>
            <?php endif; ?>

            <?php if ( ! empty($registro['fornecedor_codigo'])): ?>
                <a class="badge info" style="text-decoration:none"
                   href="<?= site_url('fornecedores/editar/' . (int) $registro['fornecedor_codigo']) ?>">Também fornecedor</a>
            <?php endif; ?>
        </div>
    </div>

    <?php $this->load->view('clientes/_abas', array('registro' => $registro, 'aba' => 'dados', 'voltar' => $voltar)); ?>

    <div class="painel-corpo">
        <?= form_open('clientes/editar/' . (int) $registro['id'], array('id' => 'form-cliente')) ?>
            <?php if ($voltar !== ''): ?>
                <input type="hidden" name="voltar" value="<?= html_escape($voltar) ?>">
            <?php endif; ?>

            <div class="form-grid">
                <div class="campo">
                    <label for="nome">Nome / Razão social *</label>
                    <input type="text" name="nome" id="nome" value="<?= html_escape($registro['nome']) ?>" maxlength="120">
                </div>

                <div class="campo">
                    <label for="fantasia">Nome fantasia</label>
                    <input type="text" name="fantasia" id="fantasia" value="<?= html_escape($registro['fantasia'] ? $registro['fantasia'] : '') ?>" maxlength="120">
                </div>

                <div class="campo quarto">
                    <label for="tipo">Tipo</label>
                    <select name="tipo" id="tipo">
                        <option value="">(não informado)</option>
                        <option value="1" <?= $tipo === '1' ? 'selected' : '' ?>>Jurídica</option>
                        <option value="2" <?= $tipo === '2' ? 'selected' : '' ?>>Física</option>
                    </select>
                </div>

                <div class="campo quarto">
                    <label for="ie">Inscrição estadual</label>
                    <input type="text" name="ie" id="ie" value="<?= html_escape($registro['ie'] ? $registro['ie'] : '') ?>" maxlength="20">
                </div>

                <div class="campo quarto">
                    <label for="cpf_cnpj">CPF / CNPJ</label>
                    <input type="text" name="cpf_cnpj" id="cpf_cnpj" value="<?= html_escape($registro['cpf_cnpj'] ? $registro['cpf_cnpj'] : '') ?>" maxlength="20">
                </div>

                <div class="campo quarto">
                    <label for="rg">RG</label>
                    <input type="text" name="rg" id="rg" value="<?= html_escape($registro['rg'] ? $registro['rg'] : '') ?>" maxlength="20">
                </div>

                <div class="campo">
                    <label for="endereco">Endereço</label>
                    <input type="text" name="endereco" id="endereco" value="<?= html_escape($registro['endereco'] ? $registro['endereco'] : '') ?>" maxlength="80">
                </div>

                <div class="campo curto">
                    <label for="numero">Número</label>
                    <input type="text" name="numero" id="numero" value="<?= html_escape($registro['numero'] ? $registro['numero'] : '') ?>" maxlength="10">
                </div>

                <div class="campo terco">
                    <label for="complemento">Complemento</label>
                    <input type="text" name="complemento" id="complemento" value="<?= html_escape($registro['complemento'] ? $registro['complemento'] : '') ?>" maxlength="50">
                </div>

                <div class="campo quarto">
                    <label for="bairro">Bairro</label>
                    <input type="text" name="bairro" id="bairro" value="<?= html_escape($registro['bairro'] ? $registro['bairro'] : '') ?>" maxlength="50">
                </div>

                <div class="campo longo">
                    <label for="cidade">Cidade</label>
                    <input type="text" name="cidade" id="cidade" value="<?= html_escape($registro['cidade'] ? $registro['cidade'] : '') ?>" maxlength="60">
                </div>

                <div class="campo curto">
                    <label for="uf">UF</label>
                    <input type="text" name="uf" id="uf" value="<?= html_escape($registro['uf'] ? $registro['uf'] : '') ?>" maxlength="2">
                </div>

                <div class="campo curto">
                    <label for="cep">CEP</label>
                    <input type="text" name="cep" id="cep" value="<?= html_escape($registro['cep'] ? $registro['cep'] : '') ?>" maxlength="10">
                </div>

                <div class="campo quarto">
                    <label for="telefone">Telefone</label>
                    <input type="text" name="telefone" id="telefone" value="<?= html_escape($registro['telefone'] ? $registro['telefone'] : '') ?>" maxlength="20">
                </div>

                <div class="campo quarto">
                    <label for="celular">Celular</label>
                    <input type="text" name="celular" id="celular" value="<?= html_escape($registro['celular'] ? $registro['celular'] : '') ?>" maxlength="20">
                </div>

                <div class="campo terco">
                    <label for="email">E-mail</label>
                    <input type="text" name="email" id="email" value="<?= html_escape($registro['email'] ? $registro['email'] : '') ?>" maxlength="120">
                </div>

                <div class="campo curto">
                    <label for="contato">Contato</label>
                    <input type="text" name="contato" id="contato" value="<?= html_escape($registro['contato'] ? $registro['contato'] : '') ?>" maxlength="40">
                </div>

                <?php // Campo Fax saiu do formulario; o valor legado segue preservado. ?>
                <input type="hidden" name="fax" value="<?= html_escape($registro['fax'] ? $registro['fax'] : '') ?>">

                <div class="campo full">
                    <label for="observacao">Observações</label>
                    <textarea name="observacao" id="observacao"><?= html_escape($registro['observacao'] ? $registro['observacao'] : '') ?></textarea>
                </div>

                <div class="campo">
                    <div class="check">
                        <input type="checkbox" name="ativo" id="ativo" value="1" <?= $ativo ? 'checked' : '' ?>>
                        <label for="ativo" style="margin:0;text-transform:none;letter-spacing:0;font-size:13px">Cliente ativo</label>
                    </div>
                </div>
            </div>

        <?= form_close() ?>

        <div class="form-acoes" style="flex-wrap:wrap;align-items:center">
            <button type="submit" form="form-cliente" class="botao sucesso" id="btn-salvar-cliente">Salvar Alterações</button>

            <?php if ( ! empty($especial_qtd)): ?>
                <a class="botao secundario" href="<?= html_escape(url_retorno(site_url('clientes/especiais/' . $registro['id']), $voltar)) ?>">
                    Preços Especiais (<?= (int) $especial_qtd ?>)
                </a>

                <?= form_open('clientes/especial_alternar/' . $registro['id'], array('style' => 'display:inline')) ?>
                    <?php if ($retorno_pagina !== ''): ?>
                        <input type="hidden" name="retorno" value="<?= html_escape($retorno_pagina) ?>">
                    <?php endif; ?>
                    <input type="hidden" name="acao" value="excluir">
                    <button type="submit" class="botao perigo" data-confirmar-exclusao="Confirma Exclusão do Registro Cliente Especial <?= (int) $registro['id'] ?>? Os <?= (int) $especial_qtd ?> preço(s) cadastrado(s) serão removidos.">Excluir Como Cliente Especial</button>
                <?= form_close() ?>
            <?php else: ?>
                <?= form_open('clientes/especial_alternar/' . $registro['id'], array(
                    'style'    => 'display:inline',
                    'data-confirmar-exclusao' => 'Inserir este cliente como cliente especial? Serão criados preços para todos os produtos ativos, com 15% sobre o custo.',
                )) ?>
                    <?php if ($retorno_pagina !== ''): ?>
                        <input type="hidden" name="retorno" value="<?= html_escape($retorno_pagina) ?>">
                    <?php endif; ?>
                    <input type="hidden" name="acao" value="incluir">
                    <button type="submit" class="botao">Inserir Como Cliente Especial</button>
                <?= form_close() ?>
            <?php endif; ?>

            <a class="botao secundario" href="<?= site_url('clientes/relatorio_alfabetico') ?>" target="_blank">Imprimir Clientes - Alfabético</a>
            <a class="botao secundario" href="<?= html_escape($voltar_url) ?>">Voltar</a>
        </div>
    </div>
</div>

<div id="modal-confirmar-cliente" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:9999; padding:20px;">
    <div style="background:#fff; max-width:460px; width:100%; margin:80px auto; border-radius:6px; overflow:hidden; box-shadow:0 10px 30px rgba(0,0,0,.25);">
        <div style="padding:14px 16px; border-bottom:1px solid #e5e7eb; background:#f8f9fb;">
            <strong>Confirmação</strong>
        </div>
        <div style="padding:18px 16px; font-size:14px; color:#333;">
            <div id="modal-confirmar-cliente-texto">Confirma alteração do cliente?</div>
        </div>
        <div style="display:flex; gap:8px; justify-content:flex-end; padding:12px 16px; border-top:1px solid #e5e7eb; background:#fafafa;">
            <button type="button" class="botao" id="modal-confirmar-cliente-sim">Sim</button>
            <button type="button" class="botao secundario" id="modal-confirmar-cliente-nao">Não</button>
        </div>
    </div>
</div>

<div id="modal-aviso-cliente" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:9999; padding:20px;">
    <div style="background:#fff; max-width:420px; width:100%; margin:80px auto; border-radius:6px; overflow:hidden; box-shadow:0 10px 30px rgba(0,0,0,.25);">
        <div style="padding:14px 16px; border-bottom:1px solid #e5e7eb; background:#f8f9fb;">
            <strong>Aviso</strong>
        </div>
        <div style="padding:18px 16px; font-size:14px; color:#333;">
            <div id="modal-aviso-cliente-texto"></div>
        </div>
        <div style="display:flex; gap:8px; justify-content:flex-end; padding:12px 16px; border-top:1px solid #e5e7eb; background:#fafafa;">
            <button type="button" class="botao" id="modal-aviso-cliente-ok">OK</button>
        </div>
    </div>
</div>

<script>
(function () {
    var form = document.getElementById('form-cliente');
    var tipo = document.getElementById('tipo');
    var cpfCnpj = document.getElementById('cpf_cnpj');
    var nome = document.getElementById('nome');
    var confirmado = false;

    function somenteDigitos(v) { return (v || '').replace(/\D+/g, ''); }

    function maskCpf(v) {
        v = somenteDigitos(v).slice(0, 11);
        if (v.length > 9) return v.replace(/(\d{3})(\d{3})(\d{3})(\d{0,2})/, function(_,a,b,c,d){ return a+'.'+b+'.'+c+'-'+d; }).replace(/[-.]$/, '');
        if (v.length > 6) return v.replace(/(\d{3})(\d{3})(\d{0,3})/, function(_,a,b,c){ return a+'.'+b+'.'+c; }).replace(/\.$/, '');
        if (v.length > 3) return v.replace(/(\d{3})(\d{0,3})/, function(_,a,b){ return a+'.'+b; }).replace(/\.$/, '');
        return v;
    }

    function maskCnpj(v) {
        v = somenteDigitos(v).slice(0, 14);
        if (v.length > 12) return v.replace(/(\d{2})(\d{3})(\d{3})(\d{4})(\d{0,2})/, function(_,a,b,c,d,e){ return a+'.'+b+'.'+c+'/'+d+'-'+e; }).replace(/[-./]$/, '');
        if (v.length > 8) return v.replace(/(\d{2})(\d{3})(\d{3})(\d{0,4})/, function(_,a,b,c,d){ return a+'.'+b+'.'+c+'/'+d; }).replace(/[\/.]$/, '');
        if (v.length > 5) return v.replace(/(\d{2})(\d{3})(\d{0,3})/, function(_,a,b,c){ return a+'.'+b+'.'+c; }).replace(/\.$/, '');
        if (v.length > 2) return v.replace(/(\d{2})(\d{0,3})/, function(_,a,b){ return a+'.'+b; }).replace(/\.$/, '');
        return v;
    }

    // Atualiza apenas as regras do campo documento (sem alterar o valor carregado)
    function ajustarCampoDocumento() {
        if (!cpfCnpj || !tipo) return;
        var t = tipo.value;
        if (t === '1') {
            cpfCnpj.maxLength = 18;
            cpfCnpj.placeholder = '00.000.000/0000-00';
        } else if (t === '2') {
            cpfCnpj.maxLength = 14;
            cpfCnpj.placeholder = '000.000.000-00';
        } else {
            cpfCnpj.maxLength = 20;
            cpfCnpj.placeholder = '';
        }
    }

    function aplicarMascaraDocumento() {
        if (!cpfCnpj || !tipo) return;
        ajustarCampoDocumento();
        var t = tipo.value;
        if (t === '1') {
            cpfCnpj.value = maskCnpj(cpfCnpj.value);
        } else if (t === '2') {
            cpfCnpj.value = maskCpf(cpfCnpj.value);
        }
    }

    if (tipo) {
        tipo.addEventListener('change', ajustarCampoDocumento);
    }
    if (cpfCnpj) {
        cpfCnpj.addEventListener('input', aplicarMascaraDocumento);
    }

    function abrirModal(id) { var el = document.getElementById(id); if (el) el.style.display = 'block'; }
    function fecharModal(id) { var el = document.getElementById(id); if (el) el.style.display = 'none'; }

    var textoConfirmar = document.getElementById('modal-confirmar-cliente-texto');
    var textoAviso = document.getElementById('modal-aviso-cliente-texto');

    function mostrarAviso(msg) {
        if (textoAviso) textoAviso.textContent = msg;
        abrirModal('modal-aviso-cliente');
    }

    document.getElementById('modal-aviso-cliente-ok').addEventListener('click', function () {
        fecharModal('modal-aviso-cliente');
        if (nome) nome.focus();
    });
    document.getElementById('modal-confirmar-cliente-nao').addEventListener('click', function () {
        fecharModal('modal-confirmar-cliente');
    });
    document.getElementById('modal-confirmar-cliente-sim').addEventListener('click', function () {
        confirmado = true;
        fecharModal('modal-confirmar-cliente');
        if (form) form.submit();
    });

    if (form) {
        form.addEventListener('submit', function (e) {
            if (confirmado) return true;
            var nomeVal = nome ? nome.value.trim() : '';
            if (!nomeVal) {
                e.preventDefault();
                mostrarAviso('O nome do cliente é obrigatório');
                return false;
            }
            e.preventDefault();
            if (textoConfirmar) textoConfirmar.textContent = 'Confirma alteração do cliente?';
            abrirModal('modal-confirmar-cliente');
            return false;
        });
    }
})();
</script>
