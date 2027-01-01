<?php
// Resolve nomes de dominios para exibir em vez de apenas o codigo.
$nome_finalidade = '';
if ($registro['finalidade'] !== NULL && $registro['finalidade'] !== '')
{
    $nome_finalidade = (string) $registro['finalidade'];
    if ( ! empty($finalidades) && is_array($finalidades))
    {
        foreach ($finalidades as $opcao)
        {
            if ((int) $opcao['codigo'] === (int) $registro['finalidade'])
            {
                $nome_finalidade = $opcao['nome'];
                break;
            }
        }
    }
}

$nome_condicao_pagamento = '';
if ($registro['condicao_pagamento'] !== NULL && $registro['condicao_pagamento'] !== '')
{
    $nome_condicao_pagamento = (string) $registro['condicao_pagamento'];
    if ( ! empty($condicoes_pagamento) && is_array($condicoes_pagamento))
    {
        foreach ($condicoes_pagamento as $opcao)
        {
            if ((int) $opcao['codigo'] === (int) $registro['condicao_pagamento'])
            {
                $nome_condicao_pagamento = $opcao['nome'];
                break;
            }
        }
    }
}
?>
<style>
/* Aba Dados do orcamento: blocos com borda e campos com rotulo fora da caixa */
.orc-aba-dados .orc-bloco {
    border: 1px solid #cfdeee;
    border-radius: 8px;
    background: #fff;
    padding: 14px 16px 16px;
    margin-bottom: 16px;
}
.orc-aba-dados .orc-bloco > .secao-titulo {
    margin: 0 0 13px;
}
.orc-aba-dados .ficha-grade {
    gap: 13px 18px;
}
/* Bloco Composicao: campos um pouco mais estreitos */
.orc-aba-dados .grade-composicao {
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 11px 14px;
}
.orc-aba-dados .grade-composicao .valor-campo {
    padding: 7px 9px;
    max-width: 172px;
    width: 100%;
}
@media (max-width: 1280px) {
    .orc-aba-dados .grade-composicao { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .orc-aba-dados .grade-composicao .valor-campo { max-width: none; }
}
@media (max-width: 720px) {
    .orc-aba-dados .grade-composicao { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 480px) {
    .orc-aba-dados .grade-composicao { grid-template-columns: 1fr; }
}
.orc-aba-dados .ficha-grade .dado {
    display: flex;
    flex-direction: column;
    min-width: 0;
    font-size: 13px;
}
.orc-aba-dados .ficha-grade .dado > .rotulo {
    margin-bottom: 4px;
    line-height: 1.3;
}
.orc-aba-dados .valor-campo {
    flex: 1 1 auto;
    border: 1px solid #b9c6d8;
    border-radius: 5px;
    background: #fff;
    padding: 8px 10px;
    min-height: 35px;
    font-size: 13.5px;
    line-height: 1.45;
    color: #1c2b3e;
    word-break: break-word;
    box-sizing: border-box;
}
.orc-aba-dados .valor-campo .ajuda {
    margin-top: 4px;
    color: #5a6a7d;
    font-size: 12px;
}
/* Observacoes ao lado dos requisitos para gerar chamado */
.orc-aba-dados .orc-obs-linha {
    display: grid;
    grid-template-columns: minmax(0, 46%) minmax(0, 1fr);
    gap: 16px;
    align-items: start;
}
.orc-aba-dados .orc-obs-linha-unica { grid-template-columns: 1fr; }
.orc-aba-dados .orc-obs-linha .secao-titulo { margin: 0 0 10px; }
.orc-aba-dados .valor-campo-observacao { min-height: 46px; }
.orc-aba-dados .valor-campo-requisitos {
    min-height: 46px;
    padding: 7px 10px;
    font-size: 12.5px;
    color: #4a5a6e;
    background: #f8fafc;
}
@media (max-width: 900px) {
    .orc-aba-dados .orc-obs-linha { grid-template-columns: 1fr; }
}
</style>
<div class="painel-corpo orc-aba-dados">

    <section class="orc-bloco">
        <h4 class="secao-titulo destaque">Dados do orçamento</h4>

        <div class="ficha-grade">
            <div class="dado">
                <div class="rotulo">Equipamento / série</div>
                <div class="valor-campo"><?= html_escape($registro['equipamento_serie'] ? $registro['equipamento_serie'] : '') ?></div>
            </div>
            <div class="dado">
                <div class="rotulo">Nota fiscal de chegada</div>
                <div class="valor-campo"><?= html_escape($registro['nota_fiscal_chegada'] ? $registro['nota_fiscal_chegada'] : '') ?></div>
            </div>
            <div class="dado">
                <div class="rotulo">Finalidade</div>
                <div class="valor-campo"><?= html_escape($nome_finalidade) ?></div>
            </div>
            <div class="dado">
                <div class="rotulo">Condição de pagamento</div>
                <div class="valor-campo"><?= html_escape($nome_condicao_pagamento) ?></div>
            </div>
            <div class="dado">
                <div class="rotulo">Entrega</div>
                <div class="valor-campo"><?= $registro['entrega'] !== NULL && $registro['entrega'] !== '' ? (int) $registro['entrega'] . ' dia(s)' : '' ?></div>
            </div>
            <div class="dado">
                <div class="rotulo">Garantia</div>
                <div class="valor-campo"><?= $registro['garantia'] !== NULL && $registro['garantia'] !== '' ? (int) $registro['garantia'] . ' dia(s)' : '' ?></div>
            </div>
            <div class="dado">
                <div class="rotulo">Validade da proposta</div>
                <div class="valor-campo"><?= $registro['validade'] !== NULL && $registro['validade'] !== '' ? (int) $registro['validade'] . ' dia(s)' : '' ?></div>
            </div>
            <div class="dado">
                <div class="rotulo">Validade das peças</div>
                <div class="valor-campo"><?= $registro['validade_pecas'] !== NULL && $registro['validade_pecas'] !== '' ? (int) $registro['validade_pecas'] . ' dia(s)' : '' ?></div>
            </div>
            <div class="dado">
                <div class="rotulo">Assinatura</div>
                <div class="valor-campo"><?= html_escape($registro['assinatura'] ? $registro['assinatura'] : '') ?></div>
            </div>
            <div class="dado">
                <div class="rotulo">Data de envio</div>
                <div class="valor-campo"><?= data_br($registro['data_envio']) ?></div>
            </div>
            <div class="dado">
                <div class="rotulo">Data de aprovação</div>
                <div class="valor-campo">
                    <?= data_br($registro['data_aprovacao']) ?>
                    <?php if ( ! empty($registro['data_resultado'])): ?>
                        <div class="ajuda">resultado em <?= data_br($registro['data_resultado']) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="orc-bloco">
        <div class="orc-obs-linha<?= $pode_editar ? '' : ' orc-obs-linha-unica' ?>">
            <div class="orc-obs-col">
                <h4 class="secao-titulo destaque">Observações</h4>
                <div class="valor-campo valor-campo-observacao"><?= nl2br(html_escape($registro['observacao'] ? $registro['observacao'] : '')) ?></div>
            </div>
            <?php if ($pode_editar): ?>
                <div class="orc-obs-col">
                    <h4 class="secao-titulo destaque">Requisitos para Gerar chamado</h4>
                    <div class="valor-campo valor-campo-requisitos">
                        Sem OS vinculada, Concluído ou Encerrado e Aprovado,
                        datas de envio, aprovação e cliente preenchidos.
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="orc-bloco">
        <h4 class="secao-titulo destaque">Composição de valores</h4>

        <div class="ficha-grade grade-composicao">
            <div class="dado">
                <div class="rotulo">Material</div>
                <div class="valor-campo"><?= moeda_br($registro['valor_material']) ?></div>
            </div>
            <div class="dado">
                <div class="rotulo">Mão de obra</div>
                <div class="valor-campo"><?= moeda_br($registro['valor_mao_obra']) ?></div>
            </div>
            <div class="dado">
                <div class="rotulo">Material de fixação</div>
                <div class="valor-campo"><?= moeda_br($registro['material_fixacao']) ?></div>
            </div>
            <div class="dado">
                <div class="rotulo">Acréscimo de custos</div>
                <div class="valor-campo"><?= moeda_br($registro['acrescimo_custo']) ?></div>
            </div>
            <div class="dado">
                <div class="rotulo">Imposto / nota fiscal</div>
                <div class="valor-campo"><?= moeda_br($registro['valor_imposto']) ?></div>
            </div>

            <div class="quebra-grade"></div>

            <div class="dado">
                <div class="rotulo">Serviços com valor</div>
                <div class="valor-campo"><?= moeda_br($registro['valor_servico']) ?></div>
            </div>
            <div class="dado">
                <div class="rotulo">Custos indiretos</div>
                <div class="valor-campo"><?= moeda_br($registro['valor_custos_indiretos']) ?></div>
            </div>
            <div class="dado">
                <div class="rotulo">Desconto</div>
                <div class="valor-campo"><?= moeda_br($registro['valor_desconto']) ?></div>
            </div>
            <div class="dado">
                <div class="rotulo">Valor máximo cliente</div>
                <div class="valor-campo"><?= moeda_br($registro['valor_maximo_cliente']) ?></div>
            </div>
            <div class="dado">
                <div class="rotulo">Valor total</div>
                <div class="valor-campo"><strong><?= moeda_br($registro['valor_total']) ?></strong></div>
            </div>
        </div>
    </section>

    <?php if ( ! empty($registro['motivo_cancelamento'])): ?>
        <div class="alert alert-warning" style="margin:0 0 16px;">
            Motivo do cancelamento: <?= html_escape($registro['motivo_cancelamento']) ?>
        </div>
    <?php endif; ?>
</div>
