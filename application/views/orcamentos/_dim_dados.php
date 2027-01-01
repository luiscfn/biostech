<?php
$flags = array(
    'rebocado'      => 'Rebocado',
    'cerca_arame'   => 'Cerca de arame',
    'telhado'       => 'Telhado',
    'arvore'        => 'Árvore',
    'cinta_cimento' => 'Cinta de cimento',
    'pega_ladrao'   => 'Pega ladrao',
);
?>
<style>
.dim-aba-dados .ficha-grade .dado {
    display: flex;
    flex-direction: column;
    font-size: 13.5px;
    word-break: break-word;
}
.dim-aba-dados .ficha-grade .rotulo {
    color: #1f3654;
    font-weight: 700;
    margin-bottom: 4px;
}
.dim-aba-dados .ficha-grade .valor-campo {
    flex: 1 1 auto;
    border: 1px solid #b9c6d8;
    border-radius: 4px;
    padding: 9px 10px;
    background: #fff;
    min-height: 38px;
    box-sizing: border-box;
}
.dim-aba-dados .ficha-grade .dado-dias-necessarios > .rotulo {
    text-align: left;
}
.dim-aba-dados .ficha-grade .dado .ajuda {
    color: #5a6a7d;
    margin-top: 4px;
}
.dim-aba-dados .ficha-grade .dado-cadastro .valor-campo,
.dim-aba-dados .ficha-grade .dado-alteracao .valor-campo {
    flex: 0 0 auto;
    min-height: 60px;
}
.dim-aba-dados .ficha-grade .dado-dias-necessarios .sub-rotulo {
    color: #334a63;
    font-weight: 700;
}
.dim-aba-dados .ficha-grade .dado-dias-necessarios .valor-campo {
    padding: 8px 10px;
}
.dim-aba-dados .secao-titulo.destaque {
    background: #eaf1f8;
    border-left: 4px solid #0b3d6b;
    border-radius: 4px;
    padding: 10px 14px;
    font-size: 14px;
    font-weight: 700;
    letter-spacing: .6px;
    text-transform: uppercase;
    color: #16324f;
}
.dim-aba-dados .dim-levantamento-medidas {
    display: grid;
    grid-template-columns: minmax(0, 54fr) minmax(0, 46fr);
    gap: 0 22px;
    align-items: start;
}
.dim-aba-dados .dim-levantamento-medidas > div > .secao-titulo.destaque {
    margin-bottom: 10px;
}
.dim-aba-dados .dim-bloco-campos {
    border: 1px solid #cfdeee;
    border-radius: 8px;
    background: #fff;
    padding: 16px 18px;
}
.dim-aba-dados .dim-bloco-medidas {
    padding: 8px 10px 10px;
    border-radius: 7px;
}
.dim-aba-dados .ficha-levantamento {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px 18px;
    align-items: stretch;
}
.dim-aba-dados .ficha-levantamento .dado {
    grid-column: span 1 !important;
    min-width: 0;
}
.dim-aba-dados .ficha-levantamento .rotulo {
    margin-bottom: 5px;
    font-size: 10.5px;
    line-height: 1.25;
}
.dim-aba-dados .ficha-levantamento .valor-campo {
    min-height: 84px;
    padding: 10px 12px;
    border: 1px solid #b9c6d8;
    border-radius: 5px;
    background: #fff;
    line-height: 1.45;
    font-size: 13.5px;
}
.dim-aba-dados .ficha-levantamento .separador-grade {
    margin: 0;
    border-top: 1px dashed #c3d3e5;
}

/* Altura consistente entre Composição do total e Resumo Geral */
.dim-aba-dados .composicao-bloco .fin-campo,
.dim-aba-dados .resumo-bloco .fin-campo {
    min-height: 38px;
    padding: 6px 10px;
    box-sizing: border-box;
}
.dim-aba-dados .composicao-bloco h4,
.dim-aba-dados .resumo-bloco h4 {
    margin-bottom: 6px;
    line-height: 1.3;
}
.dim-aba-dados .composicao-bloco .fin-perc,
.dim-aba-dados .resumo-bloco .fin-perc {
    min-height: 38px;
}
.dim-aba-dados .composicao-bloco .fin-tabela,
.dim-aba-dados .resumo-geral-tabela {
    margin-top: 8px;
}
.dim-aba-dados .composicao-bloco,
.dim-aba-dados .resumo-bloco {
    margin-top: 12px;
}
.dim-aba-dados .ficha-medidas {
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 6px 8px;
    align-items: stretch;
}
.dim-aba-dados .ficha-medidas .dado {
    min-width: 0;
}
.dim-aba-dados .ficha-medidas .rotulo {
    margin-bottom: 3px;
    font-size: 9.5px;
    line-height: 1.2;
}
.dim-aba-dados .ficha-medidas .valor-campo {
    min-height: 20px;
    padding: 2px 6px;
    border: 1px solid #b9c6d8;
    border-radius: 4px;
    background: #fff;
    font-size: 12px;
    font-weight: 600;
    color: #16324f;
    box-sizing: border-box;
}
.dim-aba-dados .caracteristicas-locais {
    display: grid;
    grid-template-columns: repeat(3, max-content);
    gap: 6px 10px;
    justify-content: start;
    margin-top: 8px;
    padding-top: 0;
    border-top: none;
}
.dim-aba-dados .caracteristicas-locais .badge-caracteristica {
    display: inline-block;
    padding: 5px 12px;
    border-radius: 999px;
    background: #eef1f5;
    color: #4b5867;
    font-size: 11.5px;
    font-weight: 600;
    letter-spacing: 0;
}
.dim-aba-dados .caracteristicas-locais .badge-caracteristica.info {
    background: #e8f0f8;
    color: #0b3d6b;
}
.dim-aba-dados .dim-bloco-acoes {
    margin-top: 16px;
    border: 1px solid #cfdeee;
    border-radius: 8px;
    background: #fff;
    padding: 12px 16px 14px;
}
.dim-aba-dados .dim-bloco-acoes > .secao-titulo.destaque {
    margin: 0;
}
.dim-aba-dados .dim-acoes-mensagem {
    margin-top: 8px;
    color: #b42318;
    font-size: 13px;
    font-weight: 700;
    line-height: 1.4;
}
.dim-aba-dados .dim-bloco-acoes > .campo {
    margin-bottom: 0;
}
@media (max-width: 1080px) {
    .dim-aba-dados .dim-levantamento-medidas {
        grid-template-columns: minmax(0, 50fr) minmax(0, 50fr);
        gap: 0 16px;
    }
    .dim-aba-dados .ficha-medidas { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .dim-aba-dados .caracteristicas-locais { grid-template-columns: repeat(2, max-content); }
}
@media (max-width: 760px) {
    .dim-aba-dados .dim-levantamento-medidas { grid-template-columns: 1fr; gap: 0; }
    .dim-aba-dados .dim-col-medidas > .secao-titulo.destaque { margin-top: 22px; }
}
@media (max-width: 520px) {
    .dim-aba-dados .ficha-levantamento { grid-template-columns: 1fr; }
    .dim-aba-dados .ficha-medidas { grid-template-columns: 1fr; }
    .dim-aba-dados .caracteristicas-locais { grid-template-columns: 1fr; }
}
.dim-aba-dados .ficha-grade .dado.dado-destaque .valor-campo {
    min-height: 44px;
    font-size: 15px;
    font-weight: 600;
}
</style>
<div class="painel-corpo dim-aba-dados">
    <div class="ficha-grade">
        <div class="dado dado-local">
            <div class="rotulo">Local de instalação</div>
            <div class="valor-campo"><?= html_escape($registro['local_instalacao'] ? $registro['local_instalacao'] : '') ?></div>
        </div>
        <div class="dado">
            <div class="rotulo">Setor</div>
            <div class="valor-campo"><?= html_escape($registro['setor'] ? $registro['setor'] : '') ?></div>
        </div>
        <div class="dado">
            <div class="rotulo">Tipo de contato</div>
            <div class="valor-campo"><?= html_escape($registro['tipo_contato'] ? $registro['tipo_contato'] : '') ?></div>
        </div>
        <div class="dado">
            <div class="rotulo">Solicitante</div>
            <div class="valor-campo"><?= html_escape($registro['solicitante'] ? $registro['solicitante'] : '') ?></div>
        </div>
        <div class="dado">
            <div class="rotulo">Técnico</div>
            <div class="valor-campo"><?= html_escape($registro['tecnico_nome'] ? $registro['tecnico_nome'] : '') ?></div>
        </div>
                <div class="dado dado-dias-necessarios dado-destaque" style="grid-column: span 3; min-width: 420px;">
            <div class="rotulo">QTDE DE TÉCNICOS E DIAS NECESSÁRIOS PARA O SERVIÇO</div>
            <div class="valor-campo">
                <div class="sub-rotulos-dias" style="grid-template-columns: repeat(3, minmax(0, 1fr));">
                    <div class="sub-rotulo">TÉCNICOS</div>
                    <div class="sub-rotulo">COMERCIAIS</div>
                    <div class="sub-rotulo">NÃO COMERCIAIS</div>
                </div>
                <div class="valores-dias" style="grid-template-columns: repeat(3, minmax(0, 1fr));">
                    <div><?= $registro['qtd_tecnicos'] !== NULL ? (int) $registro['qtd_tecnicos'] : '' ?></div>
                    <div><?= $registro['qtd_comerciais'] !== NULL ? (int) $registro['qtd_comerciais'] : '' ?></div>
                    <div><?= $registro['qtd_nao_comerciais'] !== NULL ? (int) $registro['qtd_nao_comerciais'] : '' ?></div>
                </div>
            </div>
        </div>
        <div class="dado dado-cadastro">
            <?php
                $importado = ! empty($registro['importado'])
                    || (isset($registro['origem']) && stripos((string) $registro['origem'], 'import') !== false)
                    || ( ! empty($registro['usuario_cadastro']) && stripos((string) $registro['usuario_cadastro'], 'importa') !== false);
            ?>
            <div class="rotulo">Cadastro<?= $importado ? ' (Importação)' : '' ?></div>
            <div class="valor-campo">
                <?php if ( ! $importado && ! empty($registro['usuario_cadastro'])): ?>
                    <?= html_escape($registro['usuario_cadastro']) ?>
                    <div class="ajuda"><?= data_hora_br($registro['data_cadastro']) ?></div>
                <?php else: ?>
                    <?= data_hora_br($registro['data_cadastro']) ?: '' ?>
                <?php endif; ?>
            </div>
        </div>
        <div class="dado dado-alteracao">
            <div class="rotulo">Última alteração</div>
            <div class="valor-campo">
                <?= html_escape($registro['usuario_alteracao'] ? $registro['usuario_alteracao'] : '') ?>
                <?php if ( ! empty($registro['data_alteracao'])): ?>
                    <div class="ajuda"><?= data_hora_br($registro['data_alteracao']) ?></div>
                <?php endif; ?>
            </div>
        </div>
        <div class="dado">
            <div class="rotulo">Fechamento</div>
            <div class="valor-campo">
                <?= html_escape($registro['usuario_fechamento'] ? $registro['usuario_fechamento'] : '') ?>
                <?php if ( ! empty($registro['data_fechamento'])): ?>
                    <div class="ajuda"><?= data_hora_br($registro['data_fechamento']) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="dim-levantamento-medidas">
        <div class="dim-col-levantamento">
            <h4 class="secao-titulo destaque titulo-grande" style="margin-top:22px;">Levantamento</h4>

            <div class="dim-bloco-campos dim-bloco-levantamento">
                <div class="ficha-grade ficha-levantamento">
                    <div class="dado">
                        <div class="rotulo">O que funciona atualmente no cliente</div>
                        <div class="valor-campo texto-longo"><?= nl2br(html_escape($registro['que_funciona'] ? $registro['que_funciona'] : '')) ?></div>
                    </div>
                    <div class="dado">
                        <div class="rotulo">Dificuldades à argumentar no orçamento</div>
                        <div class="valor-campo texto-longo"><?= nl2br(html_escape($registro['dificuldades'] ? $registro['dificuldades'] : '')) ?></div>
                    </div>
                    <div class="separador-grade"></div>
                    <div class="dado">
                        <div class="rotulo">O que o Cliente deve Providenciar</div>
                        <div class="valor-campo texto-longo"><?= nl2br(html_escape($registro['providenciar'] ? $registro['providenciar'] : '')) ?></div>
                    </div>
                    <div class="dado">
                        <div class="rotulo">Observações</div>
                        <div class="valor-campo texto-longo"><?= nl2br(html_escape($registro['observacao'] ? $registro['observacao'] : '')) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="dim-col-medidas">
            <h4 class="secao-titulo destaque titulo-grande" style="margin-top:22px;">Medidas e características</h4>

            <div class="dim-bloco-campos dim-bloco-medidas">
                <div class="ficha-grade ficha-medidas">
                    <div class="dado">
                        <div class="rotulo">Altura</div>
                        <div class="valor-campo"><?= $registro['altura'] !== NULL ? numero_br($registro['altura'], 2) . ' m' : '' ?></div>
                    </div>
                    <div class="dado">
                        <div class="rotulo">Comprimento</div>
                        <div class="valor-campo"><?= $registro['comprimento_muro'] !== NULL ? numero_br($registro['comprimento_muro'], 2) . ' m' : '' ?></div>
                    </div>
                    <div class="dado">
                        <div class="rotulo">Frente / fundo</div>
                        <div class="valor-campo"><?php
                            $frente = $registro['frente'] !== NULL ? numero_br($registro['frente'], 2) : '';
                            $fundo = $registro['fundo'] !== NULL ? numero_br($registro['fundo'], 2) : '';
                            echo ($frente !== '' && $fundo !== '') ? $frente . ' / ' . $fundo : ($frente !== '' ? $frente : $fundo);
                        ?></div>
                    </div>
                    <div class="dado">
                        <div class="rotulo">Direito / esquerdo</div>
                        <div class="valor-campo"><?php
                            $lado_direito = $registro['lado_direito'] !== NULL ? numero_br($registro['lado_direito'], 2) : '';
                            $lado_esquerdo = $registro['lado_esquerdo'] !== NULL ? numero_br($registro['lado_esquerdo'], 2) : '';
                            echo ($lado_direito !== '' && $lado_esquerdo !== '') ? $lado_direito . ' / ' . $lado_esquerdo : ($lado_direito !== '' ? $lado_direito : $lado_esquerdo);
                        ?></div>
                    </div>
                </div>

                <div class="caracteristicas-locais">
                    <?php foreach ($flags as $campo => $rotulo): ?>
                        <span class="badge badge-caracteristica <?= bd_bool($registro[$campo]) ? 'info' : 'off' ?>"><?= html_escape($rotulo) ?>: <?= bd_bool($registro[$campo]) ? 'sim' : 'nao' ?></span>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if ($pode_editar || ! empty($bloqueado)): ?>
                <div class="dim-bloco-acoes">
                    <?php if ( ! empty($registro['orcamento_numero'])): ?>
                        <h4 class="secao-titulo destaque titulo-grande">AÇÕES</h4>
                        <div class="dim-acoes-mensagem">(O dimensionamento já gerou o orçamento <?= (int) $registro['orcamento_numero'] ?> e não permite inclusão, alteração ou exclusão.)</div>
                    <?php else: ?>
                        <h4 class="secao-titulo destaque titulo-grande">Ações</h4>
                        <div class="dim-acoes-mensagem">(Excluir o dimensionamento: Remove itens, serviços, materiais, cotações e o histórico. A operação não pode ser desfeita.)</div>

                        <div class="campo">
                            <div class="form-acoes" style="justify-content:flex-start;margin-top:8px">
                                <?= form_open('orcamentos/dimensionamento_excluir/' . $registro['numero'], array('class' => 'inline')) ?>
                                    <button type="submit" class="botao perigo pequeno" data-confirmar-exclusao="Confirma Exclusão do Registro Dimensionamento <?= (int) $registro['numero'] ?>?">Excluir Definitivamente</button>
                                <?= form_close() ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
