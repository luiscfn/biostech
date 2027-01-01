<?php
$edicao = ! empty($registro['numero']);
$data   = $edicao ? $registro['data'] : date('Y-m-d');

$v = function ($campo, $padrao = '') use ($edicao, $registro) {
    return $edicao && isset($registro[$campo]) && $registro[$campo] !== NULL ? $registro[$campo] : $padrao;
};

$num = function ($campo, $dec = 2) use ($v) {
    $valor = $v($campo, NULL);
    return $valor === NULL ? '' : number_format((float) $valor, $dec, ',', '.');
};

$dias = array(
    'segunda' => 'Segunda',
    'terca'   => 'Terca',
    'quarta'  => 'Quarta',
    'quinta'  => 'Quinta',
    'sexta'   => 'Sexta',
    'sabado'  => 'Sabado',
    'domingo' => 'Domingo',
);
?>
<div class="painel dimensionamento-form">
    <div class="painel-cabecalho">
        <h3>
            <?= $edicao ? 'Editar dimensionamento ' . (int) $registro['numero'] : 'Novo dimensionamento' ?>
        </h3>

        <div class="acoes-ficha">
            <button type="submit" form="form-dimensionamento" class="botao sucesso pequeno"><?= $edicao ? 'Salvar Alterações' : 'Criar Dimensionamento' ?></button>
            <?php if (!empty($modal)): ?>
                <button type="button" class="botao secundario pequeno" id="btn-cancelar-modal">Fechar Tela</button>
            <?php else: ?>
                <a class="botao secundario pequeno" href="<?= site_url($edicao ? 'orcamentos/dimensionamento/' . $registro['numero'] : 'orcamentos/dimensionamentos') ?>">Fechar Tela</a>
            <?php endif; ?>
            <?php if (empty($modal)): ?>
                <?php if ($edicao): ?>
                    <a class="botao secundario pequeno" href="<?= site_url('orcamentos/dimensionamento/' . $registro['numero']) ?>">Ver Ficha</a>
                <?php endif; ?>
                <a class="botao secundario pequeno" href="<?= site_url('orcamentos/dimensionamentos') ?>">Voltar</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="painel-corpo">
        <?= form_open($edicao ? 'orcamentos/dimensionamento_editar/' . $registro['numero'] : 'orcamentos/dimensionamento_novo', array('id' => 'form-dimensionamento')) ?>

            <h4 class="secao-titulo">Identificação</h4>

            <div class="form-grid form-grid-dimensionamento">
                <div class="campo compacto" style="grid-column: span 2;">
                    <label for="data">Data *</label>
                    <input type="date" name="data" id="data" value="<?= html_escape($data) ?>" required>
                </div>

                <div class="campo compacto" style="grid-column: span 3;">
                    <label for="tecnico_id">Técnico responsável</label>
                    <select name="tecnico_id" id="tecnico_id">
                        <option value=""></option>
                        <?php foreach ($funcionarios as $f): ?>
                            <option value="<?= (int) $f['funcionario_id'] ?>"
                                <?= (int) $v('tecnico_id', 0) === (int) $f['funcionario_id'] ? 'selected' : '' ?>>
                                <?= html_escape($f['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo compacto" style="grid-column: span 2;">
                    <label for="chamado_numero">Chamado / OS</label>
                    <input type="text" name="chamado_numero" id="chamado_numero" maxlength="10"
                           value="<?= html_escape($v('chamado_numero')) ?>">
                </div>

                <div class="campo compacto" style="grid-column: span 2;">
                    <label for="qtd_tecnicos">Qtd. técnicos</label>
                    <input type="number" name="qtd_tecnicos" id="qtd_tecnicos" min="0" step="1"
                           value="<?= $v('qtd_tecnicos') !== '' ? (int) $v('qtd_tecnicos') : '' ?>">
                </div>

                <div class="campo compacto" style="grid-column: span 1;">
                    <label for="qtd_dias">Dias previstos</label>
                    <input type="number" name="qtd_dias" id="qtd_dias" min="0" step="1"
                           value="<?= $v('qtd_dias') !== '' ? (int) $v('qtd_dias') : '' ?>">
                </div>

                <div class="campo compacto" style="grid-column: span 1;">
                    <label for="qtd_comerciais">Qtd. comerciais</label>
                    <input type="number" name="qtd_comerciais" id="qtd_comerciais" min="0" step="1"
                           value="<?= $v('qtd_comerciais') !== '' ? (int) $v('qtd_comerciais') : '' ?>">
                </div>

                <div class="campo compacto" style="grid-column: span 1;">
                    <label for="qtd_nao_comerciais">Qtd. não comerciais</label>
                    <input type="number" name="qtd_nao_comerciais" id="qtd_nao_comerciais" min="0" step="1"
                           value="<?= $v('qtd_nao_comerciais') !== '' ? (int) $v('qtd_nao_comerciais') : '' ?>">
                </div>

                <div class="campo" style="grid-column: span 6;">
                    <label for="cliente_busca">Cliente</label>
                    <div class="autocomplete" data-url="<?= site_url('orcamentos/buscar_clientes') ?>">
                        <input type="text" id="cliente_busca" class="autocomplete-busca"
                               placeholder="Digite o nome, fantasia ou CPF/CNPJ..."
                               value="<?= $edicao ? html_escape($registro['cliente_nome']) : '' ?>" autocomplete="off">
                        <input type="hidden" name="cliente_id" id="cliente_id"
                               value="<?= $edicao ? (int) $registro['cliente_id'] : '' ?>">
                        <div class="autocomplete-lista"></div>
                    </div>
                </div>

                <div class="campo compacto" style="grid-column: span 3;">
                    <label for="contato">Contato</label>
                    <input type="text" name="contato" id="contato" maxlength="30" value="<?= html_escape($v('contato')) ?>">
                </div>

                <div class="campo compacto" style="grid-column: span 3;">
                    <label for="tipo_contato">Tipo de contato</label>
                    <?php $tipo_contato = $v('tipo_contato'); ?>
                    <select name="tipo_contato" id="tipo_contato">
                        <option value=""></option>
                        <?php foreach (array('E-mail', 'Telefone', 'WhatsApp', 'Na Empresa') as $opcao): ?>
                            <option value="<?= html_escape($opcao) ?>" <?= $tipo_contato === $opcao ? 'selected' : '' ?>>
                                <?= html_escape($opcao) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo compacto" style="grid-column: span 3;">
                    <label for="setor">Setor</label>
                    <input type="text" name="setor" id="setor" maxlength="30" value="<?= html_escape($v('setor')) ?>">
                </div>

                <div class="campo compacto" style="grid-column: span 9;">
                    <label for="local_instalacao">Local de instalação</label>
                    <textarea name="local_instalacao" id="local_instalacao" rows="1" style="min-height:38px;height:38px;"><?= html_escape($v('local_instalacao')) ?></textarea>
                </div>
            </div>

            <hr class="divisor">
            <h4 class="secao-titulo">Levantamento técnico</h4>

            <div class="form-grid">
                <div class="campo terco">
                    <label for="que_funciona">O que funciona</label>
                    <textarea name="que_funciona" id="que_funciona" rows="3"><?= html_escape($v('que_funciona')) ?></textarea>
                </div>
                <div class="campo terco">
                    <label for="quer_fazer">O que quer fazer</label>
                    <textarea name="quer_fazer" id="quer_fazer" rows="3"><?= html_escape($v('quer_fazer')) ?></textarea>
                </div>
                <div class="campo terco">
                    <label for="dificuldades">Dificuldades</label>
                    <textarea name="dificuldades" id="dificuldades" rows="3"><?= html_escape($v('dificuldades')) ?></textarea>
                </div>
                <div class="campo terco">
                    <label for="material_precisa">Material necessário</label>
                    <textarea name="material_precisa" id="material_precisa" rows="3"><?= html_escape($v('material_precisa')) ?></textarea>
                </div>
                <div class="campo terco">
                    <label for="providenciar">Providenciar</label>
                    <textarea name="providenciar" id="providenciar" rows="3"><?= html_escape($v('providenciar')) ?></textarea>
                </div>
                <div class="campo terco">
                    <label for="observacao">Observações</label>
                    <textarea name="observacao" id="observacao" rows="3"><?= html_escape($v('observacao')) ?></textarea>
                </div>
            </div>

            <h4 class="secao-titulo">Medidas e características do local</h4>

            <div class="form-grid">
                <div class="campo curto" style="grid-column: span 2;">
                    <label for="altura">Altura (m)</label>
                    <input type="text" name="altura" id="altura" inputmode="decimal" value="<?= $num('altura') ?>">
                </div>
                <div class="campo curto" style="grid-column: span 2;">
                    <label for="comprimento_muro">Comprimento (m)</label>
                    <input type="text" name="comprimento_muro" id="comprimento_muro" inputmode="decimal" value="<?= $num('comprimento_muro') ?>">
                </div>
                <div class="campo curto" style="grid-column: span 2;">
                    <label for="frente">Frente (m)</label>
                    <input type="text" name="frente" id="frente" inputmode="decimal" value="<?= $num('frente') ?>">
                </div>
                <div class="campo curto" style="grid-column: span 2;">
                    <label for="fundo">Fundo (m)</label>
                    <input type="text" name="fundo" id="fundo" inputmode="decimal" value="<?= $num('fundo') ?>">
                </div>
                <div class="campo curto" style="grid-column: span 2;">
                    <label for="lado_direito">Lado direito (m)</label>
                    <input type="text" name="lado_direito" id="lado_direito" inputmode="decimal" value="<?= $num('lado_direito') ?>">
                </div>
                <div class="campo curto" style="grid-column: span 2;">
                    <label for="lado_esquerdo">Lado esquerdo (m)</label>
                    <input type="text" name="lado_esquerdo" id="lado_esquerdo" inputmode="decimal" value="<?= $num('lado_esquerdo') ?>">
                </div>

                <div class="campo curto">
                    <label class="check"><input type="checkbox" name="cerca_arame" value="S" <?= bd_bool($v('cerca_arame', FALSE)) ? 'checked' : '' ?>> Cerca de arame</label>
                </div>
                <div class="campo curto">
                    <label class="check"><input type="checkbox" name="cinta_cimento" value="S" <?= bd_bool($v('cinta_cimento', FALSE)) ? 'checked' : '' ?>> Cinta de cimento</label>
                </div>
                <div class="campo curto">
                    <label class="check"><input type="checkbox" name="pega_ladrao" value="S" <?= bd_bool($v('pega_ladrao', FALSE)) ? 'checked' : '' ?>> Pega ladrao</label>
                </div>
                <div class="campo curto">
                    <label class="check"><input type="checkbox" name="rebocado" value="S" <?= bd_bool($v('rebocado', FALSE)) ? 'checked' : '' ?>> Rebocado</label>
                </div>
                <div class="campo curto">
                    <label class="check"><input type="checkbox" name="telhado" value="S" <?= bd_bool($v('telhado', FALSE)) ? 'checked' : '' ?>> Telhado</label>
                </div>
                <div class="campo curto">
                    <label class="check"><input type="checkbox" name="arvore" value="S" <?= bd_bool($v('arvore', FALSE)) ? 'checked' : '' ?>> Arvore</label>
                </div>
            </div>



        <?= form_close() ?>
    </div>
</div>

<script src="<?= base_url('assets/js/autocomplete.js') ?>"></script>
<script>
(function () {
    var form = document.getElementById('form-dimensionamento');
    if (!form) { return; }

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        // Validar campos obrigatórios para novo dimensionamento
        if (!<?= $edicao ? 'true' : 'validar_campos_obrigatorios()' ?>) { return; }

        if (!form.reportValidity()) { return; }

        var msg = <?= $edicao ? "'Confirma Alteração do Registro?'" : "'Confirma Inclusão do Registro?'" ?>;

        if (typeof window.confirmarSistema === 'function') {
            window.confirmarSistema(msg, function () { form.submit(); });
        } else if (window.confirm(msg)) {
            form.submit();
        }
    });
})();

function validar_campos_obrigatorios() {
    var tecnico = document.getElementById('tecnico_id').value;
    var qtd_tecnicos = document.getElementById('qtd_tecnicos').value;
    var qtd_dias = document.getElementById('qtd_dias').value;
    var cliente_id = document.getElementById('cliente_id').value;
    var cliente_busca = document.getElementById('cliente_busca').value;

    var faltando = [];

    if (!tecnico) {
        faltando.push('Técnico responsável');
    }
    if (!qtd_tecnicos) {
        faltando.push('Qtd. técnicos');
    }
    if (!qtd_dias) {
        faltando.push('Dias previstos');
    }
    if (!cliente_id && !cliente_busca) {
        faltando.push('Cliente');
    }

    if (faltando.length > 0) {
        mostrar_dialogo_campos_obrigatorios(faltando);
        return false;
    }
    return true;
}

function mostrar_dialogo_campos_obrigatorios(campos) {
    var modal = document.getElementById('modal-campos-obrigatorios');
    var lista = document.getElementById('modal-campos-obrigatorios-lista');
    var ok = document.getElementById('modal-campos-obrigatorios-ok');
    if (!modal || !lista || !ok) {
        alert('Campos obrigatórios para Criar um novo dimensionamento:\n- ' + campos.join('\n- '));
        return;
    }

    lista.innerHTML = '';
    for (var i = 0; i < campos.length; i++) {
        var li = document.createElement('li');
        li.textContent = campos[i];
        lista.appendChild(li);
    }

    modal.classList.add('visivel');
    ok.focus();

    function fechar() {
        modal.classList.remove('visivel');
        ok.removeEventListener('click', fechar);
        modal.removeEventListener('click', aoClicarFora);
        document.removeEventListener('keydown', aoEsc);
    }
    function aoClicarFora(e) {
        if (e.target === modal) { fechar(); }
    }
    function aoEsc(e) {
        if (e.key === 'Escape') { fechar(); }
    }

    ok.addEventListener('click', fechar);
    modal.addEventListener('click', aoClicarFora);
    document.addEventListener('keydown', aoEsc);
}
</script>

<div class="modal-confirmacao" id="modal-campos-obrigatorios" role="dialog" aria-modal="true" aria-labelledby="modal-campos-obrigatorios-titulo">
    <div class="modal-confirmacao-caixa">
        <h4 id="modal-campos-obrigatorios-titulo">Campos obrigatórios para Criar um novo dimensionamento:</h4>
        <ul id="modal-campos-obrigatorios-lista" style="margin: 0 0 10px 18px; padding: 0; color: var(--texto); font-size: 14px; line-height: 1.6;"></ul>
        <div class="modal-confirmacao-acoes">
            <button type="button" class="botao pequeno" id="modal-campos-obrigatorios-ok">Ok</button>
        </div>
    </div>
</div>

<?php if (!empty($modal)): ?>
<script>
(function () {
    var btn = document.getElementById('btn-cancelar-modal');
    if (btn) {
        btn.addEventListener('click', function () {
            try { window.parent.postMessage({ type: 'dimensionamento-fechar' }, '*'); } catch (e) {}
        });
    }
})();
</script>
<?php endif; ?>
