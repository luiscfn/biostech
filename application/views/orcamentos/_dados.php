<div class="painel-corpo">
    <div class="ficha-grade">
        <div class="dado">
            <div class="rotulo">Equipamento / serie</div>
            <?= html_escape($registro['equipamento_serie'] ? $registro['equipamento_serie'] : '-') ?>
        </div>
        <div class="dado">
            <div class="rotulo">Nota fiscal de chegada</div>
            <?= html_escape($registro['nota_fiscal_chegada'] ? $registro['nota_fiscal_chegada'] : '-') ?>
        </div>
        <div class="dado">
            <div class="rotulo">Finalidade</div>
            <?= $registro['finalidade'] !== NULL ? (int) $registro['finalidade'] : '-' ?>
        </div>
        <div class="dado">
            <div class="rotulo">Condicao de pagamento</div>
            <?= $registro['condicao_pagamento'] !== NULL ? (int) $registro['condicao_pagamento'] : '-' ?>
        </div>
        <div class="dado">
            <div class="rotulo">Entrega</div>
            <?= $registro['entrega'] !== NULL ? (int) $registro['entrega'] . ' dia(s)' : '-' ?>
        </div>
        <div class="dado">
            <div class="rotulo">Garantia</div>
            <?= $registro['garantia'] !== NULL ? (int) $registro['garantia'] . ' dia(s)' : '-' ?>
        </div>
        <div class="dado">
            <div class="rotulo">Validade da proposta</div>
            <?= $registro['validade'] !== NULL ? (int) $registro['validade'] . ' dia(s)' : '-' ?>
        </div>
        <div class="dado">
            <div class="rotulo">Validade das pecas</div>
            <?= $registro['validade_pecas'] !== NULL ? (int) $registro['validade_pecas'] . ' dia(s)' : '-' ?>
        </div>
        <div class="dado">
            <div class="rotulo">Assinatura</div>
            <?= html_escape($registro['assinatura'] ? $registro['assinatura'] : '-') ?>
        </div>
        <div class="dado">
            <div class="rotulo">Data de envio</div>
            <?= data_br($registro['data_envio']) ?>
        </div>
        <div class="dado">
            <div class="rotulo">Data de aprovacao</div>
            <?= data_br($registro['data_aprovacao']) ?>
            <?php if ( ! empty($registro['data_resultado'])): ?>
                <div class="ajuda">resultado em <?= data_br($registro['data_resultado']) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <hr class="divisor">

    <h4 class="secao-titulo destaque">Observacoes</h4>
    <div class="dado">
        <div class="texto-longo"><?= nl2br(html_escape($registro['observacao'] ? $registro['observacao'] : '-')) ?></div>
    </div>

    <hr class="divisor">

    <h4 class="secao-titulo destaque">Composicao de valores</h4>

    <div class="ficha-grade">
        <div class="dado">
            <div class="rotulo">Material</div>
            <?= moeda_br($registro['valor_material']) ?>
        </div>
        <div class="dado">
            <div class="rotulo">Mao de obra</div>
            <?= moeda_br($registro['valor_mao_obra']) ?><?php if ($registro['percentual_mao_obra'] !== NULL): ?> (<?= numero_br($registro['percentual_mao_obra'], 2) ?> %)<?php endif; ?>
        </div>
        <div class="dado">
            <div class="rotulo">Material de fixacao</div>
            <?= moeda_br($registro['material_fixacao']) ?><?php if ($registro['percentual_mat_fixacao'] !== NULL): ?> (<?= numero_br($registro['percentual_mat_fixacao'], 2) ?> %)<?php endif; ?>
        </div>
        <div class="dado">
            <div class="rotulo">Acrescimo de custos</div>
            <?= moeda_br($registro['acrescimo_custo']) ?><?php if ($registro['percentual_acrescimo_custo'] !== NULL): ?> (<?= numero_br($registro['percentual_acrescimo_custo'], 2) ?> %)<?php endif; ?>
        </div>
        <div class="dado">
            <div class="rotulo">Imposto / nota fiscal</div>
            <?= moeda_br($registro['valor_imposto']) ?><?php if ($registro['percentual_nota_fiscal'] !== NULL): ?> (<?= numero_br($registro['percentual_nota_fiscal'], 2) ?> %)<?php endif; ?>
        </div>

        <div class="quebra-grade"></div>

        <div class="dado">
            <div class="rotulo">Servicos com valor</div>
            <?= moeda_br($registro['valor_servico']) ?><?php if ($registro['percentual_servico'] !== NULL): ?> (<?= numero_br($registro['percentual_servico'], 2) ?> %)<?php endif; ?>
        </div>
        <div class="dado">
            <div class="rotulo">Custos indiretos</div>
            <?= moeda_br($registro['valor_custos_indiretos']) ?>
        </div>
        <div class="dado">
            <div class="rotulo">Desconto</div>
            <?= moeda_br($registro['valor_desconto']) ?><?php if ($registro['percentual_desconto'] !== NULL): ?> (<?= numero_br($registro['percentual_desconto'], 2) ?> %)<?php endif; ?>
        </div>
        <div class="dado">
            <div class="rotulo">Valor maximo do cliente</div>
            <?= moeda_br($registro['valor_maximo_cliente']) ?>
        </div>
        <div class="dado">
            <div class="rotulo">Valor total</div>
            <strong><?= moeda_br($registro['valor_total']) ?></strong>
        </div>
    </div>

    <?php if ( ! empty($registro['motivo_cancelamento'])): ?>
        <hr class="divisor">
        <div class="alert alert-warning" style="margin-top:16px">
            Motivo do cancelamento: <?= html_escape($registro['motivo_cancelamento']) ?>
        </div>
    <?php endif; ?>

    <?php if ($pode_editar): ?>
        <hr class="divisor">
        <h4 class="secao-titulo destaque">Acoes</h4>

        <div class="form-grid">
            <div class="campo" style="grid-column:span 6">
                <label>Excluir o orcamento</label>
                <div class="ajuda">
                    <?php if ( ! empty($impedimentos_exclusao)): ?>
                        <div>A exclusao nao pode ser realizada enquanto houver impedimentos:</div>
                        <ul>
                            <?php foreach ($impedimentos_exclusao as $impedimento): ?>
                                <li><?= html_escape($impedimento) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        A exclusao remove itens, servicos, contatos e o log do orcamento. A operacao nao pode ser desfeita.
                    <?php endif; ?>
                </div>

                <div class="form-acoes" style="justify-content:flex-start;margin-top:8px">
                    <?= form_open('orcamentos/excluir/' . $registro['numero']) ?>
                        <button type="submit" class="botao perigo pequeno"
                                <?= empty($impedimentos_exclusao) ? '' : 'disabled' ?>
                                data-confirmar-exclusao="Confirma Exclusão do Registro Orçamento <?= (int) $registro['numero'] ?>?">
                            Excluir Orçamento
                        </button>
                    <?= form_close() ?>
                </div>
            </div>

            <div class="campo" style="grid-column:span 6">
                <label style="font-weight:700">Gerar chamado</label>
                <div class="ajuda">
                    Requisitos: sem OS vinculada, Concluído ou Encerrado e Aprovado,
                    datas de envio, aprovação e cliente preenchidos.
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
