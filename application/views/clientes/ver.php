<div class="painel">
    <div class="painel-cabecalho">
        <h3>Cliente: <?= html_escape($registro['nome']) ?></h3>
        <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
            <?php if (bd_bool($registro['ativo'])): ?>
                <span class="badge ok" style="font-size:13px; padding:6px 10px;">Ativo</span>
            <?php else: ?>
                <span class="badge off" style="font-size:13px; padding:6px 10px;">Inativo</span>
            <?php endif; ?>
            <span class="badge info" style="font-size:13px; padding:6px 10px;">codigo <?= (int) $registro['id'] ?></span>

            <?php if ( ! empty($especial_qtd)): ?>
                <span class="badge info" style="font-size:13px; padding:6px 10px;">Cliente especial</span>
            <?php endif; ?>

            <?php if ( ! empty($registro['fornecedor_codigo'])): ?>
                <a class="badge info" style="text-decoration:none"
                   href="<?= site_url('fornecedores/editar/' . (int) $registro['fornecedor_codigo']) ?>">Tambem fornecedor</a>
            <?php endif; ?>
        </div>
    </div>

    <?php $this->load->view('clientes/_abas', array('registro' => $registro, 'aba' => 'dados')); ?>

    <div class="painel-corpo">
        <div class="form-grid">
            <div class="campo">
                <label>Nome / Razao social</label>
                <input type="text" value="<?= html_escape($registro['nome']) ?>" readonly tabindex="-1">
            </div>

            <div class="campo">
                <label>Nome fantasia</label>
                <input type="text" value="<?= html_escape($registro['fantasia'] ? $registro['fantasia'] : '') ?>" readonly tabindex="-1">
            </div>

            <div class="campo quarto">
                <label>Tipo</label>
                <input type="text" value="<?= ((string)$registro['tipo'] === '1') ? 'Juridica' : (((string)$registro['tipo'] === '2') ? 'Fisica' : '') ?>" readonly tabindex="-1">
            </div>

            <div class="campo quarto">
                <label>Inscricao estadual</label>
                <input type="text" value="<?= html_escape($registro['ie'] ? $registro['ie'] : '') ?>" readonly tabindex="-1">
            </div>

            <div class="campo quarto">
                <label>CPF / CNPJ</label>
                <input type="text" value="<?= html_escape($registro['cpf_cnpj'] ? $registro['cpf_cnpj'] : '') ?>" readonly tabindex="-1">
            </div>

            <div class="campo quarto">
                <label>RG</label>
                <input type="text" value="<?= html_escape($registro['rg'] ? $registro['rg'] : '') ?>" readonly tabindex="-1">
            </div>

            <div class="campo">
                <label>Endereco</label>
                <input type="text" value="<?= html_escape($registro['endereco'] ? $registro['endereco'] : '') ?>" readonly tabindex="-1">
            </div>

            <div class="campo curto">
                <label>Numero</label>
                <input type="text" value="<?= html_escape($registro['numero'] ? $registro['numero'] : '') ?>" readonly tabindex="-1">
            </div>

            <div class="campo terco">
                <label>Complemento</label>
                <input type="text" value="<?= html_escape($registro['complemento'] ? $registro['complemento'] : '') ?>" readonly tabindex="-1">
            </div>

            <div class="campo quarto">
                <label>Bairro</label>
                <input type="text" value="<?= html_escape($registro['bairro'] ? $registro['bairro'] : '') ?>" readonly tabindex="-1">
            </div>

            <div class="campo longo">
                <label>Cidade</label>
                <input type="text" value="<?= html_escape($registro['cidade'] ? $registro['cidade'] : '') ?>" readonly tabindex="-1">
            </div>

            <div class="campo curto">
                <label>UF</label>
                <input type="text" value="<?= html_escape($registro['uf'] ? $registro['uf'] : '') ?>" readonly tabindex="-1">
            </div>

            <div class="campo curto">
                <label>CEP</label>
                <input type="text" value="<?= html_escape($registro['cep'] ? $registro['cep'] : '') ?>" readonly tabindex="-1">
            </div>

            <div class="campo quarto">
                <label>Telefone</label>
                <input type="text" value="<?= html_escape($registro['telefone'] ? $registro['telefone'] : '') ?>" readonly tabindex="-1">
            </div>

            <div class="campo quarto">
                <label>Celular</label>
                <input type="text" value="<?= html_escape($registro['celular'] ? $registro['celular'] : '') ?>" readonly tabindex="-1">
            </div>

            <div class="campo terco">
                <label>E-mail</label>
                <input type="text" value="<?= html_escape($registro['email'] ? $registro['email'] : '') ?>" readonly tabindex="-1">
            </div>

            <div class="campo curto">
                <label>Contato</label>
                <input type="text" value="<?= html_escape($registro['contato'] ? $registro['contato'] : '') ?>" readonly tabindex="-1">
            </div>

            <div class="campo full">
                <label>Observacoes</label>
                <textarea readonly tabindex="-1"><?= html_escape($registro['observacao'] ? $registro['observacao'] : '') ?></textarea>
            </div>

            <div class="campo">
                <div class="check">
                    <input type="checkbox" disabled <?= bd_bool($registro['ativo']) ? 'checked' : '' ?>>
                    <label style="margin:0;text-transform:none;letter-spacing:0;font-size:13px">Cliente ativo</label>
                </div>
            </div>
        </div>

        <div class="form-acoes" style="flex-wrap:wrap;align-items:center">
            <a class="botao" href="<?= site_url('clientes/editar/' . $registro['id']) ?>">Editar Cliente</a>

            <?php if ( ! empty($especial_qtd)): ?>
                <a class="botao secundario" href="<?= site_url('clientes/especiais/' . $registro['id']) ?>">
                    Preços Especiais (<?= (int) $especial_qtd ?>)
                </a>

                <?= form_open('clientes/especial_alternar/' . $registro['id'], array('style' => 'display:inline')) ?>
                    <input type="hidden" name="acao" value="excluir">
                    <button type="submit" class="botao perigo" data-confirmar-exclusao="Confirma Exclusão do Registro Cliente Especial <?= (int) $registro['id'] ?>? Os <?= (int) $especial_qtd ?> preço(s) cadastrado(s) serão removidos.">Excluir Como Cliente Especial</button>
                <?= form_close() ?>
            <?php else: ?>
                <?= form_open('clientes/especial_alternar/' . $registro['id'], array(
                    'style'    => 'display:inline',
                    'onsubmit' => "return confirm('Inserir este cliente como cliente especial? Serao criados precos para todos os produtos ativos, com 15% sobre o custo.');",
                )) ?>
                    <input type="hidden" name="acao" value="incluir">
                    <button type="submit" class="botao">Inserir Como Cliente Especial</button>
                <?= form_close() ?>
            <?php endif; ?>

            <a class="botao secundario" href="<?= site_url('clientes/relatorio_alfabetico') ?>" target="_blank">Imprimir Clientes - Alfabético</a>
            <a class="botao secundario" href="<?= site_url('clientes') ?>">Voltar</a>
        </div>
    </div>
</div>
