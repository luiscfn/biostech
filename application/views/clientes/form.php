<?php
$editando = ! empty($registro);

function _cli_valor($registro, $campo)
{
    if ( ! empty($registro))
    {
        return (string) $registro[$campo];
    }

    return (string) set_value($campo);
}

$ativo = $editando ? bd_bool($registro['ativo']) : TRUE;
$tipo  = $editando ? (string) $registro['tipo'] : set_value('tipo');
$cancelar = $editando ? site_url('clientes/ver/' . $registro['id']) : site_url('clientes');
?>

<div class="painel">
    <div class="painel-cabecalho">
        <h3><?= $editando ? 'Editar cliente' : 'Novo cliente' ?></h3>
        <?php if ($editando): ?>
            <span class="badge info">codigo <?= (int) $registro['id'] ?></span>
        <?php endif; ?>
    </div>

    <div class="painel-corpo">
        <?= form_open($editando ? 'clientes/editar/' . $registro['id'] : 'clientes/novo', array('id' => 'form-cliente')) ?>

            <div class="form-grid">
                <div class="campo">
                    <label for="nome">Nome / Razao social *</label>
                    <input type="text" name="nome" id="nome" value="<?= html_escape(_cli_valor($registro, 'nome')) ?>" maxlength="120" autofocus>
                </div>

                <div class="campo">
                    <label for="fantasia">Nome fantasia</label>
                    <input type="text" name="fantasia" id="fantasia" value="<?= html_escape(_cli_valor($registro, 'fantasia')) ?>" maxlength="120">
                </div>

                <div class="campo quarto">
                    <label for="tipo">Tipo</label>
                    <select name="tipo" id="tipo">
                        <option value="">(nao informado)</option>
                        <option value="1" <?= $tipo === '1' ? 'selected' : '' ?>>Juridica</option>
                        <option value="2" <?= $tipo === '2' ? 'selected' : '' ?>>Fisica</option>
                    </select>
                </div>

                <div class="campo quarto">
                    <label for="ie">Inscricao estadual</label>
                    <input type="text" name="ie" id="ie" value="<?= html_escape(_cli_valor($registro, 'ie')) ?>" maxlength="20">
                </div>

                <div class="campo quarto">
                    <label for="cpf_cnpj">CPF / CNPJ</label>
                    <input type="text" name="cpf_cnpj" id="cpf_cnpj" value="<?= html_escape(_cli_valor($registro, 'cpf_cnpj')) ?>" maxlength="20">
                </div>

                <div class="campo quarto">
                    <label for="rg">RG</label>
                    <input type="text" name="rg" id="rg" value="<?= html_escape(_cli_valor($registro, 'rg')) ?>" maxlength="20">
                </div>

                <div class="campo">
                    <label for="endereco">Endereco</label>
                    <input type="text" name="endereco" id="endereco" value="<?= html_escape(_cli_valor($registro, 'endereco')) ?>" maxlength="80">
                </div>

                <div class="campo curto">
                    <label for="numero">Numero</label>
                    <input type="text" name="numero" id="numero" value="<?= html_escape(_cli_valor($registro, 'numero')) ?>" maxlength="10">
                </div>

                <div class="campo terco">
                    <label for="complemento">Complemento</label>
                    <input type="text" name="complemento" id="complemento" value="<?= html_escape(_cli_valor($registro, 'complemento')) ?>" maxlength="50">
                </div>

                <div class="campo quarto">
                    <label for="bairro">Bairro</label>
                    <input type="text" name="bairro" id="bairro" value="<?= html_escape(_cli_valor($registro, 'bairro')) ?>" maxlength="50">
                </div>

                <div class="campo longo">
                    <label for="cidade">Cidade</label>
                    <input type="text" name="cidade" id="cidade" value="<?= html_escape(_cli_valor($registro, 'cidade')) ?>" maxlength="60">
                </div>

                <div class="campo curto">
                    <label for="uf">UF</label>
                    <input type="text" name="uf" id="uf" value="<?= html_escape(_cli_valor($registro, 'uf')) ?>" maxlength="2">
                </div>

                <div class="campo curto">
                    <label for="cep">CEP</label>
                    <input type="text" name="cep" id="cep" value="<?= html_escape(_cli_valor($registro, 'cep')) ?>" maxlength="10">
                </div>

                <div class="campo quarto">
                    <label for="telefone">Telefone</label>
                    <input type="text" name="telefone" id="telefone" value="<?= html_escape(_cli_valor($registro, 'telefone')) ?>" maxlength="20">
                </div>

                <div class="campo quarto">
                    <label for="celular">Celular</label>
                    <input type="text" name="celular" id="celular" value="<?= html_escape(_cli_valor($registro, 'celular')) ?>" maxlength="20">
                </div>

                <div class="campo terco">
                    <label for="email">E-mail</label>
                    <input type="text" name="email" id="email" value="<?= html_escape(_cli_valor($registro, 'email')) ?>" maxlength="120">
                    <?= form_error('email') ?>
                </div>

                <div class="campo curto">
                    <label for="contato">Contato</label>
                    <input type="text" name="contato" id="contato" value="<?= html_escape(_cli_valor($registro, 'contato')) ?>" maxlength="40">
                </div>

                <?php // Campo Fax saiu do formulario; o valor legado segue preservado. ?>
                <input type="hidden" name="fax" value="<?= html_escape(_cli_valor($registro, 'fax')) ?>">

                <div class="campo full">
                    <label for="observacao">Observacoes</label>
                    <textarea name="observacao" id="observacao"><?= html_escape(_cli_valor($registro, 'observacao')) ?></textarea>
                </div>

                <div class="campo">
                    <div class="check">
                        <input type="checkbox" name="ativo" id="ativo" value="1" <?= $ativo ? 'checked' : '' ?>>
                        <label for="ativo" style="margin:0;text-transform:none;letter-spacing:0;font-size:13px">Cliente ativo</label>
                    </div>
                </div>
            </div>

                        <div class="form-acoes">
                <button type="submit" class="botao" id="btn-salvar-cliente"><?= $editando ? 'Salvar Alterações' : 'Salvar Cliente' ?></button>
                <a class="botao secundario" href="<?= site_url('clientes/relatorio_alfabetico') ?>" target="_blank">Imprimir Clientes - Alfabético</a>
                <a class="botao secundario" href="<?= $cancelar ?>">Fechar Tela</a>
            </div>

        <?= form_close() ?>
    </div>
</div>

<div id="modal-confirmar-cliente" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:9999; padding:20px;">
    <div style="background:#fff; max-width:460px; width:100%; margin:80px auto; border-radius:6px; overflow:hidden; box-shadow:0 10px 30px rgba(0,0,0,.25);">
        <div style="padding:14px 16px; border-bottom:1px solid #e5e7eb; background:#f8f9fb;">
            <strong>Confirmação</strong>
        </div>
        <div style="padding:18px 16px; font-size:14px; color:#333;">
            <div id="modal-confirmar-cliente-texto">Confirma Cadastro do Cliente?</div>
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
    var ie = document.getElementById('ie');
    var cpfCnpj = document.getElementById('cpf_cnpj');
    var nome = document.getElementById('nome');
    var confirmado = false;
    var editando = <?= $editando ? 'true' : 'false' ?>;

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

    function aplicarMascaraDocumento() {
        if (!cpfCnpj || !tipo) return;
        var t = tipo.value;
        if (t === '1') {
            cpfCnpj.value = maskCnpj(cpfCnpj.value);
            cpfCnpj.maxLength = 18;
            cpfCnpj.placeholder = '00.000.000/0000-00';
        } else if (t === '2') {
            cpfCnpj.value = maskCpf(cpfCnpj.value);
            cpfCnpj.maxLength = 14;
            cpfCnpj.placeholder = '000.000.000-00';
        } else {
            cpfCnpj.maxLength = 20;
            cpfCnpj.placeholder = '';
        }
    }

    function atualizarTipo(limparIe) {
        var juridica = tipo && tipo.value === '1';
        if (ie) {
            ie.disabled = !juridica;
            if (!juridica && limparIe) ie.value = '';
        }
        aplicarMascaraDocumento();
    }

    if (tipo) {
        tipo.addEventListener('change', function () { atualizarTipo(true); });
    }
    if (cpfCnpj) {
        cpfCnpj.addEventListener('input', aplicarMascaraDocumento);
    }
    atualizarTipo(false);

    function abrirModal(id) { var el = document.getElementById(id); if (el) el.style.display = 'block'; }
    function fecharModal(id) { var el = document.getElementById(id); if (el) el.style.display = 'none'; }

    var modalConfirmar = document.getElementById('modal-confirmar-cliente');
    var modalAviso = document.getElementById('modal-aviso-cliente');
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
    if (modalAviso) modalAviso.addEventListener('click', function (e) { if (e.target === modalAviso) { fecharModal('modal-aviso-cliente'); if (nome) nome.focus(); } });

    document.getElementById('modal-confirmar-cliente-nao').addEventListener('click', function () {
        fecharModal('modal-confirmar-cliente');
    });
    document.getElementById('modal-confirmar-cliente-sim').addEventListener('click', function () {
        confirmado = true;
        fecharModal('modal-confirmar-cliente');
        if (form) form.submit();
    });
    if (modalConfirmar) modalConfirmar.addEventListener('click', function (e) { if (e.target === modalConfirmar) fecharModal('modal-confirmar-cliente'); });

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
            if (textoConfirmar) textoConfirmar.textContent = editando ? 'Confirma alteração do cliente?' : 'Confirma Cadastro do Cliente?';
            abrirModal('modal-confirmar-cliente');
            return false;
        });
    }
})();
</script>
