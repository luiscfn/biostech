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
    font-size: 13.5px;
    word-break: break-word;
}
.dim-aba-dados .ficha-grade .rotulo {
    color: #1f3654;
    font-weight: 700;
    margin-bottom: 4px;
}
.dim-aba-dados .ficha-grade .valor-campo {
    border: 1px solid #b9c6d8;
    border-radius: 4px;
    padding: 9px 10px;
    background: #fff;
    min-height: 38px;
    box-sizing: border-box;
}
.dim-aba-dados .ficha-grade .dado .ajuda {
    color: #5a6a7d;
    margin-top: 4px;
}
.dim-aba-dados .ficha-grade .dado-dias-necessarios .sub-rotulo {
    color: #334a63;
    font-weight: 700;
}
.dim-aba-dados .ficha-grade .dado-dias-necessarios .valor-campo {
    padding: 8px 10px;
}
.dim-aba-dados .ficha-levantamento .valor-campo {
    min-height: 64px;
    padding: 8px 12px;
    line-height: 1.45;
}
.dim-aba-dados .ficha-levantamento {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px 20px;
}
.dim-aba-dados .ficha-levantamento .dado {
    grid-column: span 1 !important;
    min-width: 0;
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
            <div class="valor-campo"><?= html_escape($registro['local_instalacao'] ? $registro['local_instalacao'] : '-') ?></div>
        </div>
        <div class="dado">
            <div class="rotulo">Setor</div>
            <div class="valor-campo"><?= html_escape($registro['setor'] ? $registro['setor'] : '-') ?></div>
        </div>
        <div class="dado">
            <div class="rotulo">Tipo de contato</div>
            <div class="valor-campo"><?= html_escape($registro['tipo_contato'] ? $registro['tipo_contato'] : '-') ?></div>
        </div>
        <div class="dado">
            <div class="rotulo">Solicitante</div>
            <div class="valor-campo"><?= html_escape($registro['solicitante'] ? $registro['solicitante'] : '-') ?></div>
        </div>
        <div class="dado">
            <div class="rotulo">Técnico</div>
            <div class="valor-campo"><?= html_escape($registro['tecnico_nome'] ? $registro['tecnico_nome'] : '-') ?></div>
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
                    <div><?= $registro['qtd_tecnicos'] !== NULL ? (int) $registro['qtd_tecnicos'] : '-' ?></div>
                    <div><?= $registro['qtd_comerciais'] !== NULL ? (int) $registro['qtd_comerciais'] : '-' ?></div>
                    <div><?= $registro['qtd_nao_comerciais'] !== NULL ? (int) $registro['qtd_nao_comerciais'] : '-' ?></div>
                </div>
            </div>
        </div>
        <div class="dado">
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
                    <?= data_hora_br($registro['data_cadastro']) ?: '-' ?>
                <?php endif; ?>
            </div>
        </div>
        <div class="dado">
            <div class="rotulo">Última alteração</div>
            <div class="valor-campo">
                <?= html_escape($registro['usuario_alteracao'] ? $registro['usuario_alteracao'] : '-') ?>
                <?php if ( ! empty($registro['data_alteracao'])): ?>
                    <div class="ajuda"><?= data_hora_br($registro['data_alteracao']) ?></div>
                <?php endif; ?>
            </div>
        </div>
        <div class="dado">
            <div class="rotulo">Fechamento</div>
            <div class="valor-campo">
                <?= html_escape($registro['usuario_fechamento'] ? $registro['usuario_fechamento'] : '-') ?>
                <?php if ( ! empty($registro['data_fechamento'])): ?>
                    <div class="ajuda"><?= data_hora_br($registro['data_fechamento']) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <h4 class="secao-titulo destaque titulo-grande" style="margin-top:22px;">Levantamento</h4>

    <div class="ficha-grade ficha-levantamento">
        <div class="dado">
            <div class="rotulo">O que funciona atualmente no cliente</div>
            <div class="valor-campo texto-longo"><?= nl2br(html_escape($registro['que_funciona'] ? $registro['que_funciona'] : '-')) ?></div>
        </div>
        <div class="dado">
            <div class="rotulo">Dificuldades para argumentação do orçamento</div>
            <div class="valor-campo texto-longo"><?= nl2br(html_escape($registro['dificuldades'] ? $registro['dificuldades'] : '-')) ?></div>
        </div>
        <div class="separador-grade"></div>
        <div class="dado">
            <div class="rotulo">O que o Cliente deve Providenciar</div>
            <div class="valor-campo texto-longo"><?= nl2br(html_escape($registro['providenciar'] ? $registro['providenciar'] : '-')) ?></div>
        </div>
        <div class="dado">
            <div class="rotulo">Observações</div>
            <div class="valor-campo texto-longo"><?= nl2br(html_escape($registro['observacao'] ? $registro['observacao'] : '-')) ?></div>
        </div>
    </div>

    <h4 class="secao-titulo destaque titulo-grande" style="margin-top:22px;">Medidas e características</h4>

    <div class="ficha-grade ficha-medidas">
        <div class="dado">
            <div class="rotulo">Altura</div>
            <div class="valor-campo"><?= $registro['altura'] !== NULL ? numero_br($registro['altura'], 2) . ' m' : '-' ?></div>
        </div>
        <div class="dado">
            <div class="rotulo">Comprimento do muro</div>
            <div class="valor-campo"><?= $registro['comprimento_muro'] !== NULL ? numero_br($registro['comprimento_muro'], 2) . ' m' : '-' ?></div>
        </div>
        <div class="dado">
            <div class="rotulo">Frente / fundo</div>
            <div class="valor-campo"><?= $registro['frente'] !== NULL ? numero_br($registro['frente'], 2) : '-' ?> / <?= $registro['fundo'] !== NULL ? numero_br($registro['fundo'], 2) : '-' ?></div>
        </div>
        <div class="dado">
            <div class="rotulo">Lado direito / esquerdo</div>
            <div class="valor-campo"><?= $registro['lado_direito'] !== NULL ? numero_br($registro['lado_direito'], 2) : '-' ?> / <?= $registro['lado_esquerdo'] !== NULL ? numero_br($registro['lado_esquerdo'], 2) : '-' ?></div>
        </div>
    </div>

    <div class="caracteristicas-locais">
        <?php foreach ($flags as $campo => $rotulo): ?>
            <span class="badge badge-caracteristica <?= bd_bool($registro[$campo]) ? 'info' : 'off' ?>"><?= html_escape($rotulo) ?>: <?= bd_bool($registro[$campo]) ? 'sim' : 'nao' ?></span>
        <?php endforeach; ?>
    </div>

    <?php if ($pode_editar): ?>
        <hr class="divisor">
        <?php if ( ! empty($registro['orcamento_numero'])): ?>
            <h4 class="secao-titulo destaque titulo-grande">AÇÕES <span style="color:#b42318; font-size:13px; font-weight:700; text-transform:none; letter-spacing:0;">(O dimensionamento j? gerou o orçamento <?= (int) $registro['orcamento_numero'] ?> e não pode ser excluído.)</span></h4>
        <?php else: ?>
            <h4 class="secao-titulo destaque titulo-grande">Ações<?php if (empty($registro['orcamento_numero'])): ?> <span class="titulo-mensagem">(Excluir o dimensionamento: Remove itens, serviços, materiais, cotações e o histórico. A operação não pode ser desfeita.)</span><?php endif; ?></h4>

            <div class="campo">
                <div class="form-acoes" style="justify-content:flex-start;margin-top:8px">
                    <?= form_open('orcamentos/dimensionamento_excluir/' . $registro['numero'], array('class' => 'inline')) ?>
                        <button type="submit" class="botao perigo pequeno" data-confirmar-exclusao="Confirma Exclusão do Registro Dimensionamento <?= (int) $registro['numero'] ?>?">Excluir Definitivamente</button>
                    <?= form_close() ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
