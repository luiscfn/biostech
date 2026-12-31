<?php
$editando = ! empty($registro);
$id       = $editando ? (int) $registro['id'] : 0;

$valor = function ($campo, $padrao = '') use ($registro, $editando) {
    if (isset($_POST[$campo]))
    {
        return (string) $_POST[$campo];
    }

    return $editando && array_key_exists($campo, $registro) && $registro[$campo] !== NULL
        ? (string) $registro[$campo] : $padrao;
};

$num = function ($campo, $dec = 2) use ($valor) {
    $v = $valor($campo, '');

    if ($v === '')
    {
        return '';
    }

    return number_format((float) str_replace(',', '.', $v), $dec, ',', '.');
};

$ativo     = $editando ? (bd_bool($registro['ativo']) ? 'S' : 'N') : set_value('ativo', 'S');
$situacao  = $editando && $registro['situacao'] !== NULL ? (string) $registro['situacao'] : set_value('situacao', '');
$grupo     = $editando ? (string) $registro['grupo'] : set_value('grupo', '');
$subgrupo  = $editando ? (string) $registro['subgrupo'] : set_value('subgrupo', '');
$item      = $editando ? (string) $registro['item'] : set_value('item', '');
$estante   = $editando && $registro['estante'] !== NULL ? (string) $registro['estante'] : set_value('estante', '');
$prateleira = $editando && $registro['prateleira'] !== NULL ? (string) $registro['prateleira'] : set_value('prateleira', '');
$voltar     = isset($voltar) ? voltar_validar($voltar) : '';
$voltar_url = voltar_destino($voltar, 'produtos');
$retorno_pagina = retorno_atual();
?>
<style>
.produto-form .painel-cabecalho .pf-cabecalho-info { display:flex; align-items:center; gap:10px 12px; flex-wrap:wrap; }
.produto-form .painel-cabecalho .badge { font-size:15px; padding:6px 12px; font-weight:700; }
.produto-form .painel-cabecalho .badge.info { background:#0b3d6b; color:#fff; }
.produto-form .painel-cabecalho .badge.ok { background:#16a34a; color:#fff; }
.produto-form .painel-cabecalho .badge.off { background:#b42318; color:#fff; }
.bloco-pf { border:1px solid #9aa8bd; background:#e9edf6; padding:10px 12px; margin-bottom:10px; }
.titulo-pf { background:#17cfd0; color:#123; font-weight:700; text-align:center; padding:5px; margin:-10px -12px 10px; text-transform:uppercase; font-size:13px; }
.linha-pf { display:flex; gap:12px; align-items:center; flex-wrap:wrap; margin-bottom:7px; }
.campo-pf { display:flex; align-items:center; gap:6px; flex:0 0 auto; }
.campo-pf > label { width:110px; text-align:right; font-size:12px; color:#2a3a55; font-weight:600; white-space:nowrap; }
.campo-pf > label.pf-lbl-long { width:165px; }
.campo-pf > label.pf-lbl-left { text-align:left; }
.pf-cadastro { margin-bottom:7px; }
.pf-grupo-principal { display:flex; flex-direction:column; align-items:stretch; gap:7px; width:100%; min-width:0; }
.pf-linha-principal { display:flex; align-items:center; gap:6px; min-width:0; }
.pf-linha-principal > label { flex:0 0 70px; width:70px; font-size:12px; color:#2a3a55; font-weight:600; white-space:nowrap; text-align:left; }
.pf-linha-campos { display:grid; grid-template-columns:minmax(0, 1fr) minmax(0, 1fr); column-gap:6px; align-items:center; min-width:0; }
.pf-campo-inline { display:flex; align-items:center; gap:5px; min-width:0; flex:0 1 auto; }
.pf-campo-inline > label { flex:0 0 auto; font-size:12px; color:#2a3a55; font-weight:600; white-space:nowrap; }
.pf-grupo-principal input, .pf-grupo-principal select { border:1px solid #7f90a8; background:#fff; padding:4px 6px; font-size:12px; border-radius:2px; width:120px; height:24px; box-sizing:border-box; }
.pf-linha-principal > input { width:auto; min-width:0; }
.pf-linha-principal > input.pf-campo-largo { flex:1 1 auto; }
.pf-linha-principal > input.pf-campo-medio { flex:1 1 0; }
.pf-linha-principal > input.pf-campo-descricao { flex:1 1 0; width:0; min-width:0; }
.pf-linha-principal > label.pf-lbl-codigo { flex:0 0 auto; width:auto; }
.pf-linha-principal > input.pf-campo-codigo { flex:0 0 95px; width:95px; }
.pf-campo-inline > input, .pf-campo-inline > select { flex:1 1 0; width:0; min-width:0; }
.pf-linha-campos .pf-metade { display:flex; align-items:center; min-width:0; }
.pf-linha-campos .pf-metade-esq { justify-content:space-between; gap:14px; }
.pf-linha-campos .pf-metade-dir { position:relative; gap:14px; }
.pf-linha-campos .pf-estoques { flex:1 1 0; display:flex; align-items:center; justify-content:flex-start; gap:14px; min-width:0; }
.pf-linha-campos .pf-campo-situacao { flex:0 0 auto; }
.pf-linha-campos .pf-campo-ativo { position:absolute; right:calc(100% + 6px); top:50%; transform:translateY(-50%); }
.pf-linha-campos .pf-campo-unidade { gap:6px; }
.pf-linha-campos .pf-campo-unidade > label { flex:0 0 70px; width:70px; }
.pf-linha-campos .pf-campo-unidade > input { flex:0 1 250px; width:250px; min-width:60px; }
.pf-linha-campos .pf-campo-ativo > select { flex:0 0 52px; width:52px; }
.pf-linha-campos .pf-campo-situacao > select { flex:0 0 95px; width:95px; }
.pf-linha-campos .pf-campo-estoque-atual > input { flex:0 1 70px; width:70px; }
.pf-linha-campos .pf-campo-estoque-minimo > input { flex:0 1 62px; width:62px; }
.pf-grupo-principal input[readonly] { background:#d9dde5; }
.pf-w120 { width:120px !important; }
.pf-centro { text-align:center; }
@media (max-width: 1320px) {
    .pf-linha-campos { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:7px 12px; }
    .pf-linha-campos .pf-metade,
    .pf-linha-campos .pf-estoques { display:contents; }
    .pf-linha-campos .pf-campo-ativo { position:static; transform:none; }
    .pf-linha-campos .pf-campo-inline > input,
    .pf-linha-campos .pf-campo-inline > select { flex:1 1 0; width:0; min-width:0; }
}
@media (min-width: 1500px) {
    .pf-linha-campos .pf-metade-dir { justify-content:space-between; }
    .pf-linha-campos .pf-campo-ativo { position:static; transform:none; flex:0 0 auto; gap:6px; }
    .pf-linha-campos .pf-campo-ativo > label { flex:0 0 70px; width:70px; }
    .pf-linha-campos .pf-campo-unidade { flex:1 1 0; }
    .pf-linha-campos .pf-campo-unidade > input { flex:1 1 0; width:0; min-width:0; }
    .pf-linha-campos .pf-estoques { flex:0 1 auto; }
}
.pf-dados { display:flex; flex-wrap:wrap; align-items:flex-start; justify-content:space-between; gap:10px 16px; margin-bottom:7px; }
.pf-dados-esq { display:grid; grid-template-columns:70px 410px; align-items:center; gap:7px 6px; }
.pf-dados-dir { display:grid; grid-template-columns:max-content 120px; align-items:center; gap:7px 6px; }
.pf-dados label { font-size:12px; color:#2a3a55; font-weight:600; white-space:nowrap; }
.pf-dados-esq label { text-align:left; }
.pf-dados-dir label { text-align:right; }
.pf-dados select, .pf-dados input { border:1px solid #7f90a8; background:#fff; padding:4px 6px; font-size:12px; border-radius:2px; height:24px; box-sizing:border-box; }
.pf-dados-esq select { width:100%; }
.pf-dados-dir input { width:120px; text-align:right; font-weight:700; }
.pf-dados-aplicacao { display:grid; grid-template-columns:70px minmax(240px,1fr); align-items:center; gap:6px; margin-bottom:7px; }
.pf-dados-aplicacao label { font-size:12px; color:#2a3a55; font-weight:600; white-space:nowrap; }
.pf-dados-aplicacao input { width:100%; border:1px solid #7f90a8; background:#fff; padding:4px 6px; font-size:12px; border-radius:2px; height:24px; box-sizing:border-box; }
.pf-dados-acoes { display:flex; flex-direction:column; flex:0 0 auto; gap:8px; align-items:stretch; padding-top:1px; }
.pf-dados-acoes .botao { white-space:normal; text-align:center; }
.linha-auditoria { flex-wrap:nowrap; gap:12px; overflow-x:auto; }
.linha-auditoria .campo-pf > label { width:auto; text-align:left; }
.linha-auditoria input.pf-usuario { width:180px; }
.linha-auditoria input.pf-data { width:130px; }
.linha-auditoria .botao { white-space:nowrap; }
.esp-cadastro { display:flex; flex-wrap:wrap; align-items:flex-end; gap:10px 16px; margin-bottom:16px; }
.esp-campo { display:flex; flex-direction:column; gap:4px; flex:0 0 auto; }
.esp-campo > label { font-size:12px; color:#2a3a55; font-weight:600; white-space:nowrap; text-align:left; }
.esp-campo input { border:1px solid #7f90a8; background:#fff; padding:6px 8px; font-size:12px; border-radius:4px; height:30px; box-sizing:border-box; }
.esp-campo-cliente { flex:1 1 420px; min-width:320px; }
.esp-campo-cliente .autocomplete { width:100%; }
.esp-campo-cliente .autocomplete-busca { width:100%; }
.esp-campo-pequeno input { width:120px; }
.esp-campo-botao .botao { height:30px; }
.bloco-especiais { border:1px solid #c9d5e4; border-radius:6px; background:#fff; padding:12px 14px; margin:0 0 12px; }
.bloco-especiais > h3 { margin:0 0 10px; padding-bottom:6px; border-bottom:2px solid var(--azul); color:var(--azul); font-size:13px; font-weight:700; }
.esp-tabela-rolagem { overflow-y:scroll; }
.esp-tabela-rolagem thead th { position:sticky; top:0; z-index:2; }
table.tabela.esp-tabela { font-size:11px; }
table.tabela.esp-tabela thead th { padding:6px 8px; font-size:10px; letter-spacing:.3px; }
table.tabela.esp-tabela tbody td { padding:5px 8px; font-size:11px; line-height:1.3; }
table.tabela.esp-tabela tbody td .botao.pequeno { padding:3px 7px; font-size:10px; }
table.tabela.esp-tabela tbody td.vazio { padding:14px 8px; font-size:11px; }
.campo-pf input[type=text], .campo-pf input[type=number], .campo-pf select, .campo-pf textarea { border:1px solid #7f90a8; background:#fff; padding:4px 6px; font-size:12px; border-radius:2px; }
.campo-pf input[readonly] { background:#d9dde5; }
.pf-largo { flex:1 1 360px; min-width:260px; }
.pf-largo input, .pf-largo textarea { flex:1; width:100%; min-width:200px; }
.pf-medio { width:180px; }
.pf-igual { width:220px; }
.pf-curto { width:80px; }
.pf-pequeno { width:120px; }
.pf-verde { background:#39d353 !important; color:#000; font-weight:700; text-align:center; }
.pf-colunas { display:flex; gap:14px; flex-wrap:wrap; }
.pf-colunas > div:first-child { flex:1 1 520px; }
.pf-side { display:flex; flex-direction:column; gap:8px; min-width:160px; }
.pf-side .botao { white-space:normal; text-align:center; }
.pf-acoes { display:flex; gap:6px; flex-wrap:wrap; align-items:center; }
</style>

<div class="painel produto-form">
    <div class="painel-cabecalho">
        <h3><?= $editando ? 'Produto ' . $id : 'Novo produto' ?></h3>
        <div class="pf-cabecalho-info">
            <span class="badge info">Último cadastrado: <?= (int) $ultimo ?></span>
            <?php if ($editando): ?>
                <?php if (bd_bool($registro['ativo'])): ?>
                    <span class="badge ok">Ativo</span>
                <?php else: ?>
                    <span class="badge off">Inativo</span>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="painel-corpo">
        <?= form_open($editando ? 'produtos/ver/' . $id : 'produtos/novo', array('id' => 'form-produto')) ?>
            <?php if ($voltar !== ''): ?>
                <input type="hidden" name="voltar" value="<?= html_escape($voltar) ?>">
            <?php endif; ?>
            <button type="submit" style="display:none" tabindex="-1" aria-hidden="true"></button>

            <div class="bloco-pf">
                <div class="titulo-pf">Produtos</div>

                <div class="pf-cadastro">
                    <div class="pf-grupo-principal">
                        <div class="pf-linha-principal">
                            <label for="pf_descricao">Descrição:</label>
                            <input type="text" name="descricao" id="pf_descricao" class="pf-campo-descricao" maxlength="120" autofocus
                                   value="<?= html_escape($valor('descricao')) ?>">
                            <label for="pf_codigo" class="pf-lbl-codigo">Código:</label>
                            <input type="text" name="id" id="pf_codigo" class="pf-campo-codigo" maxlength="15"
                                   value="<?= html_escape($editando ? (string) $id : (string) $proximo_codigo) ?>"
                                   <?= $editando ? 'readonly' : '' ?>>
                        </div>

                        <div class="pf-linha-campos">
                            <div class="pf-metade pf-metade-esq">
                                <div class="pf-campo-inline pf-campo-unidade">
                                    <label for="pf_unidade">Unidade:</label>
                                    <input type="text" name="unidade" id="pf_unidade" maxlength="10" value="<?= html_escape($valor('unidade')) ?>">
                                </div>
                            </div>
                            <div class="pf-metade pf-metade-dir">
                                <div class="pf-campo-inline pf-campo-ativo">
                                    <label for="pf_ativo">Ativo:</label>
                                    <select name="ativo" id="pf_ativo">
                                        <option value="S" <?= $ativo === 'S' ? 'selected' : '' ?>>S</option>
                                        <option value="N" <?= $ativo === 'N' ? 'selected' : '' ?>>N</option>
                                    </select>
                                </div>
                                <div class="pf-estoques">
                                    <div class="pf-campo-inline pf-campo-estoque-atual">
                                        <label for="pf_estoque_atual">Estoque Atual</label>
                                        <input type="text" id="pf_estoque_atual" class="pf-verde" value="<?= (int) $saldo ?>" readonly tabindex="-1">
                                    </div>
                                    <div class="pf-campo-inline pf-campo-estoque-minimo">
                                        <label for="pf_estoque_minimo">Estoque Mínimo</label>
                                        <input type="text" name="estoque_minimo" id="pf_estoque_minimo" class="pf-centro"
                                               value="<?= html_escape($num('estoque_minimo', 0)) ?>">
                                    </div>
                                </div>
                                <div class="pf-campo-inline pf-campo-situacao">
                                    <label for="pf_situacao">Situação:</label>
                                    <select name="situacao" id="pf_situacao">
                                        <option value="" <?= $situacao === '' ? 'selected' : '' ?>>NÃO INFORMADO</option>
                                        <option value="1" <?= $situacao === '1' ? 'selected' : '' ?>>NOVO</option>
                                        <option value="2" <?= $situacao === '2' ? 'selected' : '' ?>>USADO</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="pf-linha-principal">
                            <label for="pf_cor">Cor:</label>
                            <input type="text" name="cor" id="pf_cor" class="pf-campo-medio" maxlength="100" value="<?= html_escape($valor('cor')) ?>">
                            <label for="pf_tamanho">Tamanho:</label>
                            <input type="text" name="tamanho" id="pf_tamanho" class="pf-campo-medio" maxlength="100" value="<?= html_escape($valor('tamanho')) ?>">
                        </div>

                        <div class="pf-linha-principal">
                            <label for="pf_capacidade">Capacidade:</label>
                            <input type="text" name="capacidade" id="pf_capacidade" class="pf-campo-medio" maxlength="100" value="<?= html_escape($valor('capacidade')) ?>">
                            <label for="pf_marca">Marca:</label>
                            <input type="text" name="marca" id="pf_marca" class="pf-campo-medio" maxlength="100" value="<?= html_escape($valor('marca')) ?>">
                        </div>

                        <div class="pf-linha-principal">
                            <label for="pf_referencia">Referência:</label>
                            <input type="text" name="referencia" id="pf_referencia" class="pf-campo-largo" maxlength="100" value="<?= html_escape($valor('referencia')) ?>">
                        </div>
                    </div>
                </div>
                <?= form_error('descricao') ?>
                <input type="hidden" name="codigo" value="<?= html_escape($valor('codigo')) ?>">
            </div>

            <div class="bloco-pf" id="bloco-dados-gerais">
                <div class="titulo-pf">Dados gerais do produto</div>

                <div class="pf-dados">
                    <div class="pf-dados-esq">
                        <label for="pf_grupo">Grupo :</label>
                        <select name="grupo" id="pf_grupo">
                            <option value="">-</option>
                            <?php foreach ($grupos as $g): ?>
                                <option value="<?= html_escape($g['codigo']) ?>" <?= (string) $g['codigo'] === $grupo ? 'selected' : '' ?>>
                                    <?= html_escape($g['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <label for="pf_subgrupo">Sub-Grupo :</label>
                        <select name="subgrupo" id="pf_subgrupo">
                            <option value="">-</option>
                            <?php foreach ($subgrupos as $sg): ?>
                                <option value="<?= html_escape($sg['codigo']) ?>" data-grupo="<?= html_escape($sg['grupo_codigo']) ?>"
                                        <?= (string) $sg['codigo'] === $subgrupo ? 'selected' : '' ?>>
                                    <?= html_escape($sg['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <label for="pf_estante">Estante :</label>
                        <select name="estante" id="pf_estante">
                            <option value="">-</option>
                            <?php foreach ($estantes as $e): ?>
                                <option value="<?= (int) $e['codigo'] ?>" <?= (string) $e['codigo'] === $estante ? 'selected' : '' ?>>
                                    <?= html_escape($e['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <label for="pf_prateleira">Prateleira :</label>
                        <select name="prateleira" id="pf_prateleira">
                            <option value="">-</option>
                            <?php foreach ($prateleiras as $pr): ?>
                                <option value="<?= (int) $pr['codigo'] ?>" data-estante="<?= (int) $pr['estante_codigo'] ?>"
                                        <?= (string) $pr['codigo'] === $prateleira ? 'selected' : '' ?>>
                                    <?= html_escape($pr['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="pf-dados-dir">
                        <label for="pf_valor_compra">Valor Atual de Compra :</label>
                        <input type="text" name="valor_compra" id="pf_valor_compra" value="<?= html_escape($num('valor_compra')) ?>">

                        <label for="pf_ultima_compra">Valor da Última Compra :</label>
                        <input type="text" name="valor_ultima_compra" id="pf_ultima_compra"
                               value="<?= html_escape($num('valor_ultima_compra')) ?>">

                        <label for="pf_perc">Perc.(%) de Lucro :</label>
                        <input type="text" name="percentual_lucro" id="pf_perc" value="<?= html_escape($num('percentual_lucro')) ?>">

                        <label for="pf_valor_venda">Valor Atual de Venda :</label>
                        <input type="text" name="valor_venda" id="pf_valor_venda" value="<?= html_escape($num('valor_venda')) ?>">
                    </div>

                    <div class="pf-dados-acoes">
                        <button type="submit" class="botao secundario pequeno"
                                formaction="<?= site_url('produtos/atualizar_precos') ?>"
                                data-confirmar-exclusao="Atualiza todo Percentual de Lucro e Preço de venda pelo do produto acima. Confirma?">Atualizar Preço De Venda - Geral</button>

                        <?php if ($editando): ?>
                            <button type="submit" class="botao secundario pequeno"
                                    formaction="<?= site_url('produtos/migrar_especiais/' . $id) ?>"
                                    data-confirmar-exclusao="Este procedimento irá acoplar o cliente a preços especiais de venda. Confirma?">Migrar Os Clientes Especiais</button>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="pf-dados-aplicacao">
                    <label for="pf_aplicacao">Aplicação :</label>
                    <input type="text" name="aplicacao" id="pf_aplicacao" value="<?= html_escape($valor('aplicacao')) ?>">
                </div>

                <input type="hidden" name="item" value="<?= html_escape($item) ?>">
            </div>

        <?= form_close() ?>

        <?php if ($editando): ?>
            <div class="bloco-especiais">
                <h3>Preços especiais para clientes selecionados</h3>
                <?= form_open('produtos/especial_salvar/' . $id, array('id' => 'form-especial')) ?>
                    <?php if ($retorno_pagina !== ''): ?>
                        <input type="hidden" name="retorno" value="<?= html_escape($retorno_pagina) ?>">
                    <?php endif; ?>
                    <div class="esp-cadastro">
                        <div class="esp-campo esp-campo-cliente">
                            <label for="pf_cliente">Cliente:</label>
                            <div class="autocomplete" data-url="<?= site_url('clientes/buscar_clientes') ?>">
                                <input type="text" class="autocomplete-busca" id="pf_cliente" placeholder="Código ou nome do cliente..."
                                       autocomplete="off" <?= $editar_esp ? 'readonly' : '' ?>
                                       value="<?= $editar_esp ? html_escape($esp_editar['cliente_nome']) : '' ?>">
                                <input type="hidden" name="cliente_id" id="pf_cliente_id" value="<?= $editar_esp ? (int) $editar_esp : '' ?>">
                                <div class="autocomplete-lista"></div>
                            </div>
                        </div>
                        <div class="esp-campo esp-campo-pequeno">
                            <label for="pf_esp_perc">(%) Lucro:</label>
                            <input type="text" name="perc_lucro" id="pf_esp_perc" placeholder="0,00"
                                   value="<?= $editar_esp && $esp_editar['perc_lucro'] !== NULL ? html_escape(numero_br($esp_editar['perc_lucro'], 2)) : '' ?>">
                        </div>
                        <div class="esp-campo esp-campo-pequeno">
                            <label for="pf_esp_valor">Valor de Venda:</label>
                            <input type="text" name="valor_venda" id="pf_esp_valor" placeholder="0,00"
                                   value="<?= $editar_esp && $esp_editar['valor_venda'] !== NULL ? html_escape(numero_br($esp_editar['valor_venda'], 2)) : '' ?>">
                        </div>
                        <div class="esp-campo esp-campo-botao">
                            <button type="submit" class="botao<?= $editar_esp ? '' : ' sucesso' ?> pequeno" data-confirmar-exclusao="Confirma inclusão do cliente Especial para este Produto?"><?= $editar_esp ? 'Atualizar Preço Especial' : 'Salvar Preço Especial' ?></button>
                        </div>
                        <?php if ($editar_esp): ?>
                            <a class="botao secundario pequeno" href="<?= html_escape(url_retorno(site_url('produtos/ver/' . $id), $voltar)) ?>">Cancelar Edição</a>
                        <?php endif; ?>
                    </div>
                <?= form_close() ?>

                <div class="tabela-wrap" id="esp-tabela-wrap">
                    <table class="tabela compacta esp-tabela">
                        <thead>
                            <tr>
                                <th>Cliente</th>
                                <th class="num" style="width:100px">(%) Lucro</th>
                                <th class="num" style="width:130px">Valor de Venda</th>
                                <th style="width:170px">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($especiais)): ?>
                                <tr><td colspan="4" class="vazio">Nenhum preço especial cadastrado para este produto.</td></tr>
                            <?php else: ?>
                                <?php foreach ($especiais as $e): ?>
                                    <tr>
                                        <td><a href="<?= html_escape(url_retorno(site_url('clientes/ver/' . (int) $e['cliente_id']), $retorno_pagina)) ?>"><?= html_escape($e['cliente_nome']) ?></a></td>
                                        <td class="num"><?= $e['perc_lucro'] !== NULL ? numero_br($e['perc_lucro'], 2) . '%' : '-' ?></td>
                                        <td class="num"><?= moeda_br($e['valor_venda']) ?></td>
                                        <td class="acoes-tabela">
                                            <a class="botao secundario pequeno" href="<?= html_escape(url_retorno(site_url('produtos/ver/' . $id . '?editar_esp=' . (int) $e['cliente_id']), $voltar)) ?>">Editar</a>
                                            <?php if (in_array($usuario['perfil'], array(PERFIL_ADMIN, PERFIL_GESTOR), TRUE)): ?>
                                                <?= form_open('produtos/especial_excluir/' . $id . '/' . (int) $e['cliente_id'], array('data-confirmar-exclusao' => 'Excluir o preço especial deste cliente?')) ?>
                                                    <?php if ($retorno_pagina !== ''): ?>
                                                        <input type="hidden" name="retorno" value="<?= html_escape($retorno_pagina) ?>">
                                                    <?php endif; ?>
                                                    <button type="submit" class="botao pequeno perigo">Excluir</button>
                                                <?= form_close() ?>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($usuario['perfil'] === PERFIL_ADMIN): ?>
                    <?= form_open('produtos/excluir/' . $id, array('data-confirmar-exclusao' => 'Excluir definitivamente o produto ' . $id . '?')) ?>
                        <?php if ($voltar !== ''): ?>
                            <input type="hidden" name="voltar" value="<?= html_escape($voltar) ?>">
                        <?php endif; ?>
                        <button type="submit" class="botao pequeno perigo">Apaga</button>
                    <?= form_close() ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="pf-acoes">
            <button type="submit" form="form-produto" class="botao sucesso pequeno"<?= $editando ? ' data-confirmar-exclusao="Confirma Atualização do Produto?"' : '' ?>><?= $editando ? 'Atualizar' : 'Salvar' ?></button>
            <a class="botao secundario pequeno" href="<?= html_escape($voltar_url) ?>">Cancela</a>
            <?php if ($editando): ?>
                <a class="botao secundario pequeno" id="btn-dados-gerais" href="<?= site_url('produtos/dados_gerais/' . $id) ?>" data-url="<?= site_url('produtos/dados_gerais/' . $id) ?>?modal=1">Dados Gerais Do Produto</a>
            <?php endif; ?>

            <?php if ($editando): ?>
                <?php foreach (array('primeiro' => 'Primeiro', 'anterior' => 'Anterior', 'proximo' => 'Próximo', 'ultimo' => 'Último') as $chave => $rotulo): ?>
                    <?php if ( ! empty($vizinhos[$chave])): ?>
                        <a class="botao secundario pequeno" href="<?= html_escape(url_retorno(site_url('produtos/ver/' . (int) $vizinhos[$chave]), $voltar)) ?>"><?= $rotulo ?></a>
                    <?php else: ?>
                        <button type="button" class="botao secundario pequeno" disabled><?= $rotulo ?></button>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endif; ?>

            <a class="botao secundario pequeno" href="<?= html_escape($voltar_url) ?>">Fechar Tela</a>
            <?php if ($editando): ?>
                <button type="button" class="botao secundario pequeno" id="btn-mostrar-alteracoes">Mostrar Alterações</button>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($editando): ?>
<div class="modal-overlay" id="modal-dados-gerais" aria-hidden="true">
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="modal-dados-gerais-titulo" style="max-width:920px;width:92vw;">
        <div class="modal-topo" style="display:none;">
            <h4 id="modal-dados-gerais-titulo">Dados gerais do produto</h4>
            <button type="button" class="modal-fechar" id="modal-dados-gerais-fechar-topo" aria-label="Fechar">&times;</button>
        </div>
        <div class="modal-conteudo" style="padding:0;">
            <iframe id="modal-dados-gerais-frame" src="about:blank" title="Dados gerais do produto" style="width:100%;height:72vh;min-height:430px;max-height:600px;border:0;display:block;background:#fff;"></iframe>
        </div>
    </div>
</div>

<div class="modal-overlay" id="modal-alteracoes-produto" aria-hidden="true">
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="modal-alteracoes-produto-titulo" style="max-width:1000px;width:96vw;">
        <div class="modal-topo">
            <h4 id="modal-alteracoes-produto-titulo">Cadastro e alterações do produto <?= $id ?></h4>
            <button type="button" class="botao secundario pequeno" id="modal-alteracoes-produto-fechar">Fechar</button>
        </div>
        <div class="modal-conteudo" style="padding:16px 18px;">
            <div class="bloco-pf" style="margin-bottom:14px;">
                <div class="linha-pf linha-auditoria">
                    <div class="campo-pf">
                        <label>Cadastro:</label>
                        <input type="text" class="pf-usuario" value="<?= html_escape($usuario_cadastro) ?>" readonly tabindex="-1">
                    </div>
                    <div class="campo-pf">
                        <label>Data:</label>
                        <input type="text" class="pf-data" value="<?= data_hora_br($registro['created_at']) ?>" readonly tabindex="-1">
                    </div>
                    <div class="campo-pf">
                        <label>Alteração:</label>
                        <input type="text" class="pf-usuario" value="<?= html_escape($usuario_alteracao) ?>" readonly tabindex="-1">
                    </div>
                    <div class="campo-pf">
                        <label>Data:</label>
                        <input type="text" class="pf-data" value="<?= $registro['updated_at'] ? data_hora_br($registro['updated_at']) : '-' ?>" readonly tabindex="-1">
                    </div>
                </div>
            </div>

            <h4 class="secao-titulo">Histórico de alterações</h4>

            <?php if (empty($eventos_auditoria)): ?>
                <p class="vazio">Não existe alteração para mostrar.</p>
            <?php else: ?>
                <div class="tabela-wrap" style="max-height:48vh;overflow:auto;">
                    <table class="tabela compacta">
                        <thead>
                            <tr>
                                <th style="width:150px">Data</th>
                                <th style="width:90px">Ação</th>
                                <th style="width:120px">Usuário</th>
                                <th>Detalhes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($eventos_auditoria as $e): ?>
                                <tr>
                                    <td><?= data_hora_br($e['created_at']) ?></td>
                                    <td><?= html_escape($e['acao']) ?></td>
                                    <td><?= html_escape($e['usuario_login'] ? $e['usuario_login'] : '-') ?></td>
                                    <td style="font-size:11.5px;white-space:pre-wrap;word-break:break-word;"><?= html_escape($e['detalhe'] ? json_encode(json_decode($e['detalhe'], TRUE), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($editando): ?>
    <script src="<?= base_url('assets/js/autocomplete.js') ?>"></script>
<?php endif; ?>

<script>
(function () {
    function filtrarSelect(select, atributo, valor) {
        if (!select) { return; }

        var atual = select.value;
        var achou = false;

        Array.prototype.forEach.call(select.options, function (opcao) {
            if (!opcao.value) { return; }

            opcao.hidden = opcao.getAttribute(atributo) !== String(valor);

            if (!opcao.hidden && opcao.value === atual) { achou = true; }
        });

        if (!achou) { select.value = ''; }
    }

    var grupo = document.getElementById('pf_grupo');
    var subgrupo = document.getElementById('pf_subgrupo');
    var estante = document.getElementById('pf_estante');
    var prateleira = document.getElementById('pf_prateleira');

    filtrarSelect(subgrupo, 'data-grupo', grupo ? grupo.value : '');
    filtrarSelect(prateleira, 'data-estante', estante ? estante.value : '');

    if (grupo) {
        grupo.addEventListener('change', function () { filtrarSelect(subgrupo, 'data-grupo', this.value); });
    }
    if (estante) {
        estante.addEventListener('change', function () { filtrarSelect(prateleira, 'data-estante', this.value); });
    }
})();
</script>

<?php if ($editando): ?>
<script>
(function () {
    var btn = document.getElementById('btn-dados-gerais');
    var modal = document.getElementById('modal-dados-gerais');
    var frame = document.getElementById('modal-dados-gerais-frame');
    if (!btn || !modal || !frame) return;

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

    // Fecha somente pela acao da tela interna (botao Fechar Tela) ou pelo Fechar do layout modal.
    window.addEventListener('message', function (e) {
        var data = e.data || {};
        if (data.type === 'dados-gerais-fechar' || (data.type === 'fechar-modal-estoque' && !data.saved)) {
            fechar();
        }
    });
})();
</script>
<script>
(function () {
    var btn = document.getElementById('btn-mostrar-alteracoes');
    var modal = document.getElementById('modal-alteracoes-produto');
    var fecharBtn = document.getElementById('modal-alteracoes-produto-fechar');
    if (!btn || !modal || !fecharBtn) return;

    function fechar() {
        modal.classList.remove('aberto');
        modal.setAttribute('aria-hidden', 'true');
    }

    btn.addEventListener('click', function () {
        modal.classList.add('aberto');
        modal.setAttribute('aria-hidden', 'false');
    });

    fecharBtn.addEventListener('click', fechar);
})();
</script>
<script>
(function () {
    var perc = document.getElementById('pf_esp_perc');
    var valor = document.getElementById('pf_esp_valor');
    var custoCampo = document.getElementById('pf_valor_compra');
    if (!perc || !valor) return;

    function numero(texto) {
        if (texto === null || texto === undefined) return NaN;
        var t = String(texto).replace(/R\$\s?/g, '').trim();
        if (t === '') return NaN;
        if (t.indexOf(',') !== -1) t = t.replace(/\./g, '').replace(',', '.');
        return parseFloat(t);
    }

    function formatarMoeda(v) {
        return window.moedaBR ? window.moedaBR(v) : Number(v).toFixed(2).replace('.', ',');
    }

    function formatarPercentual(v) {
        return Number(v).toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }

    function custoAtual() {
        return custoCampo ? numero(custoCampo.value) : NaN;
    }

    perc.addEventListener('input', function () {
        if (String(perc.value).trim() === '') {
            valor.value = '';
            return;
        }

        var p = numero(perc.value);
        var custo = custoAtual();

        if (isNaN(p) || isNaN(custo) || custo <= 0) return;

        valor.value = formatarMoeda(custo * (1 + p / 100));
    });

    valor.addEventListener('input', function () {
        if (String(valor.value).trim() === '') {
            perc.value = '';
            return;
        }

        var v = numero(valor.value);
        var custo = custoAtual();

        if (isNaN(v) || isNaN(custo) || custo <= 0) return;

        perc.value = formatarPercentual(((v / custo) - 1) * 100);
    });
})();
</script>
<script>
(function () {
    // Mostra 2 precos especiais por vez; o restante fica na rolagem vertical.
    var VISIVEIS = 2;
    var wrap = document.getElementById('esp-tabela-wrap');
    if (!wrap) return;

    var linhas = wrap.querySelectorAll('tbody tr');
    if (linhas.length <= VISIVEIS) return;

    wrap.classList.add('esp-tabela-rolagem');

    var ajustarAltura = function () {
        var pos = wrap.scrollTop;
        wrap.scrollTop = 0;
        wrap.style.maxHeight = '';

        var topo = wrap.getBoundingClientRect().top;
        var fim = linhas[VISIVEIS - 1].getBoundingClientRect().bottom;
        var barraHorizontal = wrap.offsetHeight - wrap.clientHeight;

        wrap.style.maxHeight = (Math.ceil(fim - topo) + barraHorizontal + 1) + 'px';
        wrap.scrollTop = pos;
    };

    ajustarAltura();
    window.addEventListener('load', ajustarAltura);
    window.addEventListener('resize', ajustarAltura);
})();
</script>
<?php endif; ?>
