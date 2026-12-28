<?php
$editando = ! empty($registro);

$valor = function ($campo, $padrao = '') use ($registro, $editando) {
    $atual = $editando && array_key_exists($campo, $registro) ? $registro[$campo] : $padrao;

    // No CI 2.1.2 o set_value() devolve o padrao para campos sem regra de
    // validacao, perdendo o que foi digitado quando outro campo falha.
    if (isset($_POST[$campo]))
    {
        $atual = $_POST[$campo];
    }

    return html_escape((string) $atual);
};

$ativo = $editando ? bd_bool($registro['ativo']) : TRUE;

$prazo_form = array(
    'codigo'          => isset($prazo_edicao['codigo']) ? (int) $prazo_edicao['codigo'] : 0,
    'forma_pagamento' => isset($prazo_edicao['forma_pagamento']) ? $prazo_edicao['forma_pagamento'] : '',
    'prazo'           => isset($prazo_edicao['prazo']) ? $prazo_edicao['prazo'] : '',
);

$aba_atual = ($editando && isset($aba) && in_array($aba, array('dados', 'prazos', 'produtos'), TRUE))
    ? $aba
    : 'dados';

$pode_excluir_fornecedor = ! isset($pode_excluir) || $pode_excluir;
$motivo_nao_excluir = isset($motivo_nao_excluir) && $motivo_nao_excluir !== ''
    ? $motivo_nao_excluir
    : 'Não é possível excluir este fornecedor pois há registros vinculados.';
?>

<div class="painel">
    <div class="painel-cabecalho">
        <h3>
            <?php if ($editando): ?>
                Editar Fornecedor
                <span style="font-size:inherit; font-weight:600;">
                    - <?= html_escape($registro['razao_social']) ?> (Código: <?= (int) $registro['codigo'] ?>)
                </span>
            <?php else: ?>
                Novo fornecedor
            <?php endif; ?>
        </h3>

        <div>
            <?php if ($editando && ! empty($cliente)): ?>
                <a class="badge info" style="text-decoration:none"
                   href="<?= site_url('clientes/ver/' . (int) $cliente['id']) ?>"
                   title="Abrir o cliente gerado a partir deste fornecedor">Também cliente</a>
            <?php endif; ?>
        </div>
    </div>

    <style>
        .abas-fornecedor .aba {
            background: transparent;
            border: 0;
            border-bottom: 2px solid transparent;
            font-family: inherit;
            cursor: pointer;
        }
        .abas-fornecedor .aba.ativa {
            background: transparent;
            border-bottom-color: var(--azul);
        }
    </style>

    <div class="abas abas-fornecedor" id="abas-fornecedor">
        <button type="button" class="aba <?= $aba_atual === 'dados' ? 'ativa' : '' ?>" data-aba="aba-dados">Dados</button>
        <?php if ($editando): ?>
            <button type="button" class="aba <?= $aba_atual === 'prazos' ? 'ativa' : '' ?>" data-aba="aba-formas-pagamento">Formas de Pagamento</button>
            <button type="button" class="aba <?= $aba_atual === 'produtos' ? 'ativa' : '' ?>" data-aba="aba-produtos-fornecidos">Produtos Fornecidos</button>
        <?php endif; ?>
    </div>

    <div class="aba-conteudo">
        <div id="aba-dados" class="aba-painel"<?= $aba_atual !== 'dados' ? ' hidden' : '' ?>>
            <div class="painel-corpo">
                <?php if ( ! empty($erro_codigo)): ?>
            <div class="alert alert-danger"><?= html_escape($erro_codigo) ?></div>
        <?php endif; ?>

        <?= form_open($editando ? 'fornecedores/editar/' . (int) $registro['codigo'] : 'fornecedores/novo', array('id' => 'form-fornecedor')) ?>

            <div class="form-grid">
                <div class="campo" style="grid-column: span 1;">
                    <label for="codigo">Código</label>
                    <input type="number" name="codigo" id="codigo" min="1" step="1"
                           value="<?= html_escape($editando ? (int) $registro['codigo'] : set_value('codigo', $proximo_codigo)) ?>"
                           <?= $editando ? 'readonly' : '' ?>>
                </div>

                <div class="campo" style="grid-column: span 9;">
                    <label for="razao_social">Nome / Razão social *</label>
                    <input type="text" name="razao_social" id="razao_social" maxlength="100" autofocus
                           value="<?= $valor('razao_social') ?>">
                    <?= form_error('razao_social') ?>
                </div>

                <div class="campo ativo">
                    <div class="check">
                        <input type="checkbox" name="ativo" id="ativo" value="1" <?= $ativo ? 'checked' : '' ?>>
                        <label for="ativo" style="margin:0;text-transform:none;letter-spacing:0;font-size:13px">Ativo</label>
                    </div>
                </div>

                <div class="campo" style="grid-column: span 5;">
                    <label for="nome_fantasia">Nome fantasia</label>
                    <input type="text" name="nome_fantasia" id="nome_fantasia" maxlength="100"
                           value="<?= $valor('nome_fantasia') ?>">
                </div>

                <div class="campo" style="grid-column: span 5;">
                    <label for="email">E-mail</label>
                    <input type="text" name="email" id="email" maxlength="50"
                           value="<?= $valor('email') ?>">
                    <?= form_error('email') ?>
                </div>

                <div class="campo" style="grid-column: 1 / span 2;">
                    <label for="inscricao_estadual">Inscrição estadual</label>
                    <input type="text" name="inscricao_estadual" id="inscricao_estadual" maxlength="20"
                           value="<?= $valor('inscricao_estadual') ?>">
                </div>

                <div class="campo" style="grid-column: span 2;">
                    <label for="cnpj">CNPJ</label>
                    <input type="text" name="cnpj" id="cnpj" maxlength="20" placeholder="00.000.000/0000-00"
                           value="<?= $valor('cnpj') ?>">
                    <?= form_error('cnpj') ?>
                </div>

                <div class="campo" style="grid-column: span 2;">
                    <label for="fone">Fone</label>
                    <input type="text" name="fone" id="fone" maxlength="15"
                           value="<?= $valor('fone') ?>">
                </div>

                <div class="campo" style="grid-column: span 2;">
                    <label for="fax">Fax</label>
                    <input type="text" name="fax" id="fax" maxlength="15"
                           value="<?= $valor('fax') ?>">
                </div>

                <div class="campo" style="grid-column: span 4;">
                    <label for="contato">Contato</label>
                    <input type="text" name="contato" id="contato" maxlength="25"
                           value="<?= $valor('contato') ?>">
                </div>

                <div class="campo nome">
                    <label for="endereco">Endereço</label>
                    <input type="text" name="endereco" id="endereco" maxlength="60"
                           value="<?= $valor('endereco') ?>">
                </div>

                <div class="campo codigo">
                    <label for="numero">Número</label>
                    <input type="text" name="numero" id="numero" maxlength="10"
                           value="<?= $valor('numero') ?>">
                </div>

                <div class="campo codigo">
                    <label for="complemento">Complemento</label>
                    <input type="text" name="complemento" id="complemento" maxlength="50"
                           value="<?= $valor('complemento') ?>">
                </div>

                <div class="campo terco">
                    <label for="bairro">Bairro</label>
                    <input type="text" name="bairro" id="bairro" maxlength="50"
                           value="<?= $valor('bairro') ?>">
                </div>

                <div class="campo terco">
                    <label for="cidade">Cidade</label>
                    <input type="text" name="cidade" id="cidade" maxlength="20"
                           value="<?= $valor('cidade') ?>">
                </div>

                <div class="campo codigo">
                    <label for="uf">UF</label>
                    <input type="text" name="uf" id="uf" maxlength="2"
                           value="<?= $valor('uf') ?>">
                    <?= form_error('uf') ?>
                </div>

                <div class="campo codigo">
                    <label for="cep">CEP</label>
                    <input type="text" name="cep" id="cep" maxlength="10" placeholder="99999-999"
                           value="<?= $valor('cep') ?>">
                </div>

                <div class="campo full">
                    <label for="ponto_referencia">Ponto de referência / observações</label>
                    <textarea name="ponto_referencia" id="ponto_referencia"><?= $valor('ponto_referencia') ?></textarea>
                </div>
            </div>

            <div class="form-acoes">
                <button type="submit" class="botao sucesso" id="botao-gravar-fornecedor"><?= $editando ? 'Gravar alterações' : 'Incluir' ?></button>
                <a class="botao" href="<?= site_url('fornecedores') ?>">Cancelar</a>

                <?php if ($editando): ?>
                                        <button type="submit" form="form-copiar-cliente" class="botao"
                            title="Replicar este fornecedor para a base de clientes"
                            data-confirmar-exclusao="Confirma Replicação do Fornecedor para se tornar também Cliente?">Replicar o Fornecedor para o Cliente</button>

                    <button type="submit" form="form-excluir-fornecedor" class="botao perigo"
                            data-confirmar-exclusao="Confirma Exclusão do Registro Fornecedor <?= (int) $registro['codigo'] ?>?"
                            <?= $pode_excluir_fornecedor ? '' : 'disabled="disabled" title="' . html_escape($motivo_nao_excluir) . '"' ?>>Excluir</button>
                <?php endif; ?>

                <a class="botao" href="<?= site_url('fornecedores') ?>">Sair da Tela</a>

                <?php if ($editando && ! $pode_excluir_fornecedor): ?>
                    <span class="ajuda" style="color:#b02a37; font-weight:600;"
                          title="<?= html_escape($motivo_nao_excluir) ?>">Fornecedor não pode ser Excluído, existem registros no sistema relacionados a ele.</span>
                <?php endif; ?>
            </div>

        <?= form_close() ?>

        <?php if ($editando): ?>
            <?php
            // Formularios auxiliares ficam fora do form principal; os botoes os
            // acionam pelo atributo HTML5 "form", mantendo as acoes na mesma linha.
            ?>
            <div style="display:none">
                <?= form_open('fornecedores/copiar_cliente/' . (int) $registro['codigo'], array('id' => 'form-copiar-cliente')) ?>
                <?= form_close() ?>

                <?= form_open('fornecedores/excluir/' . (int) $registro['codigo'], array('id' => 'form-excluir-fornecedor')) ?>
                <?= form_close() ?>
            </div>
        <?php endif; ?>
            </div>
        </div>

<script>
(function () {
    function digitos(v, max) {
        return String(v || '').replace(/\D/g, '').slice(0, max);
    }

    function mascaraCnpj(v) {
        var d = digitos(v, 14);
        var out = d;

        if (d.length > 2) { out = d.slice(0, 2) + '.' + d.slice(2); }
        if (d.length > 5) { out = d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5); }
        if (d.length > 8) { out = d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5, 8) + '/' + d.slice(8); }
        if (d.length > 12) { out = d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5, 8) + '/' + d.slice(8, 12) + '-' + d.slice(12); }

        return out;
    }

    function mascaraCep(v) {
        var d = digitos(v, 8);
        return d.length > 5 ? d.slice(0, 5) + '-' + d.slice(5) : d;
    }

    function mascaraIe(v) {
        v = String(v || '').toUpperCase();

        // Permite "ISENTO" e outros textos alfanumericos
        if (/[A-Z]/.test(v)) {
            return v.replace(/[^A-Z0-9]/g, '').slice(0, 20);
        }

        var d = digitos(v, 12);

        if (d.length > 9) { // 000.000.000.000
            var out = d.slice(0, 3);
            if (d.length > 3) { out += '.' + d.slice(3, 6); }
            if (d.length > 6) { out += '.' + d.slice(6, 9); }
            if (d.length > 9) { out += '.' + d.slice(9, 12); }
            return out;
        }

        // 00.000.000-0
        var r = d.slice(0, 2);
        if (d.length > 2) { r += '.' + d.slice(2, 5); }
        if (d.length > 5) { r += '.' + d.slice(5, 8); }
        if (d.length > 8) { r += '-' + d.slice(8, 9); }

        return r;
    }

    function aplicar(id, fn) {
        var el = document.getElementById(id);
        if (el) {
            el.value = fn(el.value);
        }
    }

    ['cnpj', 'cep', 'inscricao_estadual'].forEach(function (id) {
        var el = document.getElementById(id);
        if (!el) { return; }

        var fn = id === 'cnpj' ? mascaraCnpj : (id === 'cep' ? mascaraCep : mascaraIe);
        aplicar(id, fn);
        el.addEventListener('input', function () { this.value = fn(this.value); });
    });
})();
</script>

<?php if ($editando): ?>
            <div id="aba-formas-pagamento" class="aba-painel"<?= $aba_atual !== 'prazos' ? ' hidden' : '' ?>>
                <div class="painel-corpo">
            <h4 class="secao-titulo"><?= $prazo_form['codigo'] > 0 ? 'Editar prazo' : 'Novo prazo' ?></h4>

            <?= form_open('fornecedores/prazo_salvar') ?>
                <input type="hidden" name="fornecedor_codigo" value="<?= (int) $registro['codigo'] ?>">
                <input type="hidden" name="prazo_codigo" value="<?= (int) $prazo_form['codigo'] ?>">

                <div class="form-grid">
                    <div class="campo terco">
                        <label for="forma_pagamento">Forma de pagamento</label>
                        <input type="text" name="forma_pagamento" id="forma_pagamento" maxlength="40"
                               value="<?= html_escape($prazo_form['forma_pagamento']) ?>">
                    </div>

                    <div class="campo terco">
                        <label for="prazo">Prazo</label>
                        <input type="text" name="prazo" id="prazo" maxlength="60"
                               value="<?= html_escape($prazo_form['prazo']) ?>">
                    </div>

                    <div class="campo terco">
                        <label>&nbsp;</label>
                        <button type="submit" class="botao<?= $prazo_form['codigo'] > 0 ? '' : ' sucesso' ?>" data-confirmar-exclusao="Confirma Gravação do Prazo?"><?= $prazo_form['codigo'] > 0 ? 'Gravar prazo' : 'Incluir prazo' ?></button>

                        <?php if ($prazo_form['codigo'] > 0): ?>
                            <a class="botao secundario" href="<?= site_url('fornecedores/editar/' . (int) $registro['codigo'] . '?aba=prazos') ?>">Cancelar</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?= form_close() ?>
        </div>

        <div class="tabela-wrap">
            <table class="tabela">
                <thead>
                    <tr>
                        <th style="width:80px">Código</th>
                        <th>Forma de pagamento</th>
                        <th>Prazo</th>
                        <th class="centro" style="width:170px">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($prazos)): ?>
                        <tr><td colspan="4" class="vazio">Nenhum prazo cadastrado.</td></tr>
                    <?php else: ?>
                        <?php foreach ($prazos as $p): ?>
                            <tr>
                                <td class="num"><?= (int) $p['codigo'] ?></td>
                                <td><?= html_escape($p['forma_pagamento'] ? $p['forma_pagamento'] : '-') ?></td>
                                <td><?= html_escape($p['prazo'] ? $p['prazo'] : '-') ?></td>
                                <td class="centro">
                                    <a class="botao secundario pequeno"
                                       href="<?= site_url('fornecedores/editar/' . (int) $registro['codigo'] . '?aba=prazos&prazo=' . (int) $p['codigo']) ?>">Editar</a>

                                    <?= form_open('fornecedores/prazo_excluir', array('style' => 'display:inline')) ?>
                                        <input type="hidden" name="fornecedor_codigo" value="<?= (int) $registro['codigo'] ?>">
                                        <input type="hidden" name="prazo_codigo" value="<?= (int) $p['codigo'] ?>">
                                        <button type="submit" class="botao perigo pequeno"
                                                data-confirmar-exclusao="Confirma Exclusão do Prazo?">Excluir</button>
                                    <?= form_close() ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
            </div>

            <div id="aba-produtos-fornecidos" class="aba-painel"<?= $aba_atual === 'produtos' ? '' : ' hidden' ?>>
                <div class="painel-corpo">
            <h4 class="secao-titulo">Vincular produto</h4>

            <?= form_open('fornecedores/produto_vincular', array('id' => 'form-vincular-produto')) ?>
                <input type="hidden" name="fornecedor_codigo" value="<?= (int) $registro['codigo'] ?>">

                <div class="form-grid">
                    <div class="campo decimo">
                        <label for="produto_busca">Produto *</label>
                        <div class="autocomplete" data-url="<?= site_url('estoque/buscar_produtos') ?>" data-custo="valor_compra_cadastrado">
                            <input type="text" id="produto_busca" class="autocomplete-busca" placeholder="Código ou descrição do produto..." autocomplete="off">
                            <input type="hidden" name="produto_id" id="produto_id">
                            <div class="autocomplete-lista"></div>
                        </div>
                    </div>

                    <div class="campo curto">
                        <label for="valor_compra_cadastrado">Valor Compra Cadastrado</label>
                        <input type="text" id="valor_compra_cadastrado" placeholder="0,00" readonly tabindex="-1">
                    </div>

                    <div class="campo curto">
                        <label for="codigo_fornecedor">Código</label>
                        <input type="text" name="codigo_fornecedor" id="codigo_fornecedor" maxlength="25">
                    </div>

                    <div class="campo oitavo">
                        <label for="nome_fornecedor">Nome do produto</label>
                        <input type="text" name="nome_fornecedor" id="nome_fornecedor" maxlength="80">
                    </div>

                    <div class="campo curto">
                        <label for="preco_venda">Valor Venda Fornecedor</label>
                        <input type="text" name="preco_venda" id="preco_venda" placeholder="0,00" inputmode="decimal">
                    </div>
                </div>
            <?= form_close() ?>

            <div class="form-acoes" style="align-items:center; flex-wrap:wrap; gap:8px;">
                <button type="submit" form="form-vincular-produto" class="botao" id="btn-vincular-produto">Vincular Produto</button>
                <button type="button" class="botao secundario" id="btn-limpar-vinculo-produto">Limpar</button>

                <?= form_open('fornecedores/produto_importar_compras', array('id' => 'form-importar-produtos-compra', 'style' => 'display:inline; margin:0;')) ?>
                    <input type="hidden" name="fornecedor_codigo" value="<?= (int) $registro['codigo'] ?>">
                    <button type="submit" class="botao"
                            title="Importar os produtos das compras fechadas deste fornecedor"
                            data-confirmar-exclusao="Confirma Importação dos produtos das compras deste Fornecedor?">Importar Produtos Fornecidos - Compra</button>
                <?= form_close() ?>

                <?= form_open('fornecedores/produto_atualizar_compra', array('id' => 'form-atualizar-valor-compra', 'style' => 'display:inline; margin:0;')) ?>
                    <input type="hidden" name="fornecedor_codigo" value="<?= (int) $registro['codigo'] ?>">
                    <button type="submit" class="botao secundario"
                            title="Atualizar o valor de compra dos produtos vinculados pela última compra feita"
                            data-confirmar-exclusao="Confirma Atualização do valor de compra dos produtos fornecidos por este Fornecedor?">Atualiza Valor de Compra</button>
                <?= form_close() ?>

                <?= form_open('fornecedores/produto_desvincular_todos', array('id' => 'form-excluir-todos-produtos', 'style' => 'display:inline; margin:0 0 0 28px;')) ?>
                    <input type="hidden" name="fornecedor_codigo" value="<?= (int) $registro['codigo'] ?>">
                    <button type="submit" class="botao perigo"
                            title="Excluir todos os produtos vinculados a este fornecedor"
                            data-confirmar-exclusao="Confirma Exclusão dos Produtos Fornecidos?">Excluir Todos os Produtos Vinculados Fornecedor</button>
                <?= form_close() ?>
            </div>
        </div>

        <div class="tabela-wrap tabela-wrap-fornecedor-produtos">
            <table class="tabela">
                <thead>
                    <tr>
                        <th rowspan="2" style="width:80px">Código</th>
                        <th rowspan="2">Nome do produto</th>
                        <th rowspan="2" class="centro" style="width:80px">Unidade</th>
                        <th colspan="3" class="centro">Informações do produto no fornecedor</th>
                        <th rowspan="2" class="centro" style="width:150px">Ações</th>
                    </tr>
                    <tr>
                        <th style="width:150px">Código</th>
                        <th>Nome do produto</th>
                        <th class="num" style="width:120px">Valor Venda</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($produtos)): ?>
                        <tr><td colspan="7" class="vazio">Nenhum produto vinculado.</td></tr>
                    <?php else: ?>
                        <?php foreach ($produtos as $p): ?>
                            <tr>
                                <td class="num"><?= (int) $p['produto_id'] ?></td>
                                <td><a href="<?= site_url('estoque/ver/' . (int) $p['produto_id']) ?>"><?= html_escape($p['descricao']) ?></a></td>
                                <td class="centro"><?= html_escape($p['unidade'] ? $p['unidade'] : '-') ?></td>
                                <td><?= html_escape($p['codigo_fornecedor'] ? $p['codigo_fornecedor'] : '-') ?></td>
                                <td><?= html_escape($p['nome_fornecedor'] ? $p['nome_fornecedor'] : '-') ?></td>
                                <td class="num"><?= $p['preco_venda'] !== NULL ? moeda_br($p['preco_venda']) : '-' ?></td>
                                <td class="centro">
                                    <button type="button" class="botao secundario pequeno btn-editar-produto-fornecedor"
                                            data-produto-id="<?= (int) $p['produto_id'] ?>"
                                            data-produto-descricao="<?= html_escape($p['descricao']) ?>"
                                            data-codigo-fornecedor="<?= html_escape((string) $p['codigo_fornecedor']) ?>"
                                            data-nome-fornecedor="<?= html_escape((string) $p['nome_fornecedor']) ?>"
                                            data-valor-compra="<?= $p['valor_compra'] !== NULL ? html_escape(moeda_br($p['valor_compra'])) : '' ?>"
                                            data-preco-venda="<?= $p['preco_venda'] !== NULL ? html_escape(moeda_br($p['preco_venda'])) : '' ?>">Editar</button>

                                    <?= form_open('fornecedores/produto_desvincular', array('style' => 'display:inline')) ?>
                                        <input type="hidden" name="fornecedor_codigo" value="<?= (int) $registro['codigo'] ?>">
                                        <input type="hidden" name="produto_id" value="<?= (int) $p['produto_id'] ?>">
                                        <button type="submit" class="botao perigo pequeno"
                                                data-confirmar-exclusao="Confirma Exclusão do Prazo?">Excluir</button>
                                    <?= form_close() ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
            </div>
<?php endif; ?>
        </div>
    </div>

    <div class="modal-confirmacao" id="modal-confirmar-fornecedor" role="dialog" aria-modal="true" aria-labelledby="modal-confirmar-fornecedor-titulo">
        <div class="modal-confirmacao-caixa">
            <h4 id="modal-confirmar-fornecedor-titulo">Confirmação</h4>
            <p style="margin:10px 0 24px; font-size:14px; color:#2a3a55;">
                <?= $editando ? 'Confirma Alterações do Fornecedor?' : 'Confirma Inclusão do Fornecedor?' ?>
            </p>
            <div class="modal-confirmacao-acoes" style="justify-content:center;">
                <button type="button" class="botao pequeno" id="modal-confirmar-fornecedor-sim">Sim</button>
                <button type="button" class="botao secundario pequeno" id="modal-confirmar-fornecedor-nao">Não</button>
            </div>
        </div>
    </div>

    <div class="modal-confirmacao" id="modal-confirmar-vinculo-produto" role="dialog" aria-modal="true" aria-labelledby="modal-confirmar-vinculo-produto-titulo">
        <div class="modal-confirmacao-caixa">
            <h4 id="modal-confirmar-vinculo-produto-titulo">Confirmação</h4>
            <p id="modal-confirmar-vinculo-produto-msg" style="margin:10px 0 24px; font-size:14px; color:#2a3a55;"></p>
            <div class="modal-confirmacao-acoes" style="justify-content:center;">
                <button type="button" class="botao pequeno" id="modal-confirmar-vinculo-produto-sim">Sim</button>
                <button type="button" class="botao secundario pequeno" id="modal-confirmar-vinculo-produto-nao">Não</button>
            </div>
        </div>
    </div>

    <div class="modal-confirmacao" id="modal-aviso-vinculo-produto" role="dialog" aria-modal="true" aria-labelledby="modal-aviso-vinculo-produto-titulo">
        <div class="modal-confirmacao-caixa">
            <h4 id="modal-aviso-vinculo-produto-titulo">Mensagem</h4>
            <p id="modal-aviso-vinculo-produto-msg" style="margin:10px 0 24px; font-size:14px; color:#2a3a55;"></p>
            <div class="modal-confirmacao-acoes" style="justify-content:center;">
                <button type="button" class="botao pequeno" id="modal-aviso-vinculo-produto-ok">OK</button>
            </div>
        </div>
    </div>

    <style>
        .tabela-wrap-fornecedor-produtos {
            max-height: 430px; /* cabeçalho (2 linhas) + ~8 registros visíveis */
            overflow-y: auto;
            overflow-x: auto;
        }
        .tabela-wrap-fornecedor-produtos thead th {
            position: sticky;
            top: 0;
            z-index: 2;
        }
        /* segunda linha do cabeçalho fica logo abaixo da primeira */
        .tabela-wrap-fornecedor-produtos thead tr:nth-child(2) th {
            top: 41px;
            z-index: 3;
        }
    </style>

    <script>
        (function () {
            var botoes = document.querySelectorAll('.btn-editar-produto-fornecedor');
            var btnVincular = document.getElementById('btn-vincular-produto');
            var btnLimpar = document.getElementById('btn-limpar-vinculo-produto');
            var busca = document.getElementById('produto_busca');
            var id = document.getElementById('produto_id');
            var codF = document.getElementById('codigo_fornecedor');
            var nomeF = document.getElementById('nome_fornecedor');
            var preco = document.getElementById('preco_venda');
            var valorCompra = document.getElementById('valor_compra_cadastrado');
            var form = document.getElementById('form-vincular-produto');

            var modal = document.getElementById('modal-confirmar-vinculo-produto');
            var modalMsg = document.getElementById('modal-confirmar-vinculo-produto-msg');
            var modalSim = document.getElementById('modal-confirmar-vinculo-produto-sim');
            var modalNao = document.getElementById('modal-confirmar-vinculo-produto-nao');

            var aviso = document.getElementById('modal-aviso-vinculo-produto');
            var avisoMsg = document.getElementById('modal-aviso-vinculo-produto-msg');
            var avisoOk = document.getElementById('modal-aviso-vinculo-produto-ok');

            function modoEdicao(ativo) {
                if (!btnVincular) {
                    return;
                }

                btnVincular.textContent = ativo ? 'Alterar Vínculo do Produto' : 'Vincular Produto';
                btnVincular.classList.toggle('sucesso', ativo);
                btnVincular.setAttribute('data-modo', ativo ? 'editar' : 'novo');
            }

            function limparFormulario() {
                if (busca) { busca.value = ''; }
                if (id) { id.value = ''; }
                if (codF) { codF.value = ''; }
                if (nomeF) { nomeF.value = ''; }
                if (preco) { preco.value = ''; }
                if (valorCompra) { valorCompra.value = ''; }
                modoEdicao(false);
                if (busca) { busca.focus(); }
            }

            function fecharModal() {
                if (modal) { modal.classList.remove('visivel'); }
            }

            function abrirAviso(mensagem) {
                if (!aviso || !avisoMsg || !avisoOk) {
                    window.avisoSistema(mensagem);
                    return;
                }

                avisoMsg.textContent = mensagem;
                aviso.classList.add('visivel');
                avisoOk.focus();
            }

            function fecharAviso() {
                if (aviso) { aviso.classList.remove('visivel'); }
            }

            if (busca) {
                busca.addEventListener('input', function () {
                    if (valorCompra) { valorCompra.value = ''; }
                    if (id && id.value === '') {
                        modoEdicao(false);
                    }
                });
            }

            if (btnLimpar) {
                btnLimpar.addEventListener('click', limparFormulario);
            }

            if (form && btnVincular && modal && modalSim && modalNao && modalMsg) {
                btnVincular.addEventListener('click', function (ev) {
                    ev.preventDefault();

                    var produtoId = id ? id.value.trim() : '';

                    if (!produtoId) {
                        abrirAviso('Informe o produto a ser vinculado.');
                        return;
                    }

                    var editando = btnVincular.getAttribute('data-modo') === 'editar';
                    modalMsg.textContent = editando
                        ? 'Confirma Alteração do vínculo do Produto ao fornecimento do Fornecedor?'
                        : 'Confirma Vinculação do Produto ao fornecimento do Fornecedor?';
                    modal.classList.add('visivel');
                    modalNao.focus();
                });

                modalSim.addEventListener('click', function () {
                    fecharModal();
                    form.submit();
                });

                modalNao.addEventListener('click', fecharModal);
}

            if (aviso && avisoOk) {
                avisoOk.addEventListener('click', fecharAviso);
document.addEventListener('keydown', function (ev) {
                    if (ev.key === 'Escape' && aviso.classList.contains('visivel')) {
                        fecharAviso();
                    }
                    if (ev.key === 'Escape' && modal && modal.classList.contains('visivel')) {
                        fecharModal();
                    }
                });
            }

            botoes.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var produtoId = btn.getAttribute('data-produto-id') || '';
                    var descricao = btn.getAttribute('data-produto-descricao') || '';

                    if (id) {
                        id.value = produtoId;
                    }

                    if (busca) {
                        busca.value = produtoId !== '' ? (produtoId + ' - ' + descricao) : descricao;
                    }

                    if (codF) {
                        codF.value = btn.getAttribute('data-codigo-fornecedor') || '';
                    }

                    if (nomeF) {
                        nomeF.value = btn.getAttribute('data-nome-fornecedor') || '';
                    }

                    if (preco) {
                        preco.value = btn.getAttribute('data-preco-venda') || '';
                    }

                    if (valorCompra) {
                        valorCompra.value = btn.getAttribute('data-valor-compra') || '';
                    }

                    modoEdicao(true);

                    if (form) {
                        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }

                    if (codF) {
                        codF.focus();
                    }
                });
            });
        })();
    </script>

    <script>
        (function () {
            var form = document.getElementById('form-fornecedor');
            var modal = document.getElementById('modal-confirmar-fornecedor');
            var sim = document.getElementById('modal-confirmar-fornecedor-sim');
            var nao = document.getElementById('modal-confirmar-fornecedor-nao');

            if (!form || !modal || !sim || !nao) { return; }

            function fechar() {
                modal.classList.remove('visivel');
            }

            // Enter dentro dos campos nao envia o formulario; textarea continua
            // aceitando quebra de linha e botoes continuam acessiveis pelo teclado.
            form.addEventListener('keydown', function (ev) {
                if (ev.key !== 'Enter' && ev.keyCode !== 13) { return; }

                var alvo = ev.target;

                if (!alvo || !alvo.tagName) { return; }

                var tag = alvo.tagName.toUpperCase();

                if (tag === 'TEXTAREA' || tag === 'BUTTON' || tag === 'A') { return; }

                ev.preventDefault();
            });

            form.addEventListener('submit', function (ev) {
                ev.preventDefault();
                modal.classList.add('visivel');
                nao.focus();
            });

            sim.addEventListener('click', function () {
                fechar();
                form.submit();
            });

            nao.addEventListener('click', fechar);
document.addEventListener('keydown', function (ev) {
                if (ev.key === 'Escape' && modal.classList.contains('visivel')) { fechar(); }
            });
        })();
    </script>

    <script>
        (function () {
            var barra = document.getElementById('abas-fornecedor');
            if (!barra) { return; }

            var abas = barra.querySelectorAll('.aba');
            var paineis = document.querySelectorAll('.aba-painel');

            function ativar(chave) {
                Array.prototype.forEach.call(abas, function (b) {
                    b.classList.toggle('ativa', b.getAttribute('data-aba') === chave);
                });
                Array.prototype.forEach.call(paineis, function (p) {
                    p.hidden = (p.id !== chave);
                });
            }

            Array.prototype.forEach.call(abas, function (b) {
                b.addEventListener('click', function () {
                    ativar(b.getAttribute('data-aba'));
                });
            });

            var inicial = (window.location.hash || '').replace('#', '');
            if (inicial && document.getElementById(inicial)) {
                ativar(inicial);
            }
        })();
    </script>

<?php if ($editando): ?>
    <script src="<?= base_url('assets/js/autocomplete.js') ?>"></script>
<?php endif; ?>
