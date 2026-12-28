<?php
$total     = (int) $resumo['total'];
$ativos    = (int) $resumo['ativos'];
$inativos  = (int) $resumo['inativos'];
$especiais = (int) $resumo['especiais'];
$cidades   = (int) $resumo['cidades'];

$pctAtivos   = $total > 0 ? round($ativos * 100 / $total, 1) : 0;
$pctInativos = $total > 0 ? round($inativos * 100 / $total, 1) : 0;

$maxCidade = 0;
foreach ($por_cidade as $cidade)
{
    $maxCidade = max($maxCidade, (int) $cidade['total']);
}

$por_uf = isset($por_uf) ? $por_uf : array();
$maxUf = 0;
foreach ($por_uf as $uf)
{
    $maxUf = max($maxUf, (int) $uf['total']);
}
?>
<style>
    .forn-visao-geral {
        grid-template-columns:repeat(4, minmax(0, 1fr));
        gap:12px;
        margin-top:8px;
        margin-bottom:0;
    }
    .forn-visao-geral .cartao {
        padding:14px 10px;
        text-align:center;
        text-decoration:none;
        color:inherit;
        min-width:0;
    }
    .forn-visao-geral .rotulo {
        display:block;
        text-align:center;
        font-size:10.5px;
        letter-spacing:.4px;
        white-space:nowrap;
    }
    .forn-visao-geral .valor {
        display:block;
        text-align:center;
        margin-top:8px;
        font-size:24px;
    }
    .forn-visao-geral .ajuda {
        display:block;
        text-align:center;
        font-size:11px;
    }

    .forn-graficos {
        display:grid;
        grid-template-columns:0.9fr 1.3fr;
        gap:16px;
        margin-top:16px;
    }
    .forn-grafico {
        background:#fff;
        border:1px solid var(--borda);
        border-radius:var(--raio);
        padding:14px 16px;
        box-shadow:var(--sombra);
    }
    .forn-grafico.larga {
        grid-column:1 / -1;
    }
    .forn-grafico h4 {
        margin:0 0 10px;
        font-size:14px;
        color:#1f2a37;
    }
    .forn-barras {
        display:flex;
        flex-direction:column;
        gap:8px;
    }
    .forn-barras.rolavel {
        max-height:240px;
        overflow-y:auto;
        padding-right:6px;
    }
    .forn-barra-linha {
        display:grid;
        grid-template-columns:110px minmax(0,1fr) 64px;
        align-items:center;
        gap:10px;
    }
    .forn-barras.rolavel .forn-barra-linha {
        grid-template-columns:150px minmax(0,1fr) 64px;
    }
    .forn-barra-rotulo {
        font-size:11.5px;
        font-weight:600;
        color:#44546a;
        white-space:nowrap;
        overflow:hidden;
        text-overflow:ellipsis;
    }
    .forn-barra-trilho {
        height:22px;
        background:#eef2f6;
        border-radius:6px;
        overflow:hidden;
    }
    .forn-barra-preenchida {
        height:100%;
        min-width:2px;
        border-radius:6px;
        background:linear-gradient(90deg,#14558f,#3d8ac9);
        transition:width .35s ease;
    }
    .forn-barra-preenchida.ativa { background:linear-gradient(90deg,#157347,#35a06b); }
    .forn-barra-preenchida.inativa { background:linear-gradient(90deg,#8b98a8,#b9c3ce); }
    .forn-barra-valor {
        font-size:12.5px;
        font-weight:700;
        color:#1f2a37;
        text-align:right;
        line-height:1.15;
    }
    .forn-barra-valor small {
        display:block;
        font-size:10px;
        font-weight:600;
        color:#6b7a90;
    }

    @media (max-width: 900px) {
        .forn-visao-geral { grid-template-columns:repeat(2, minmax(0, 1fr)); }
        .forn-graficos { grid-template-columns:1fr; }
    }
</style>

<div class="painel">
    <div class="painel-cabecalho">
        <h3>Fornecedores - Painel</h3>
    </div>
    <div class="painel-corpo">
        <div class="cartoes forn-visao-geral">
            <a class="cartao" href="<?= site_url('fornecedores') ?>">
                <span class="rotulo">FORNECEDORES</span>
                <strong class="valor"><?= numero_br($total) ?></strong>
                <small class="ajuda"><?= numero_br($cidades) ?> cidade(s)</small>
            </a>
            <a class="cartao verde" href="<?= site_url('fornecedores?situacao=ativos') ?>">
                <span class="rotulo">ATIVOS</span>
                <strong class="valor"><?= numero_br($ativos) ?></strong>
                <small class="ajuda"><?= number_format($pctAtivos, 1, ',', '.') ?>%</small>
            </a>
            <a class="cartao vermelho" href="<?= site_url('fornecedores?situacao=inativos') ?>">
                <span class="rotulo">INATIVOS</span>
                <strong class="valor"><?= numero_br($inativos) ?></strong>
                <small class="ajuda"><?= number_format($pctInativos, 1, ',', '.') ?>%</small>
            </a>
            <div class="cartao amarelo">
                <span class="rotulo">CLIENTES ESPECIAIS</span>
                <strong class="valor"><?= numero_br($especiais) ?></strong>
                <small class="ajuda">fornecedor(es) com cliente especial</small>
            </div>
        </div>

        <div class="forn-graficos">
            <div class="forn-grafico larga">
                <h4>Fornecedores ativos x inativos</h4>
                <?php if ($total > 0): ?>
                <div class="forn-barras">
                    <div class="forn-barra-linha">
                        <span class="forn-barra-rotulo">Ativos</span>
                        <div class="forn-barra-trilho"><div class="forn-barra-preenchida ativa" style="width:<?= $pctAtivos ?>%"></div></div>
                        <span class="forn-barra-valor"><?= numero_br($ativos) ?><small><?= number_format($pctAtivos, 1, ',', '.') ?>%</small></span>
                    </div>
                    <div class="forn-barra-linha">
                        <span class="forn-barra-rotulo">Inativos</span>
                        <div class="forn-barra-trilho"><div class="forn-barra-preenchida inativa" style="width:<?= $pctInativos ?>%"></div></div>
                        <span class="forn-barra-valor"><?= numero_br($inativos) ?><small><?= number_format($pctInativos, 1, ',', '.') ?>%</small></span>
                    </div>
                </div>
                <?php else: ?>
                <p class="ajuda">Nenhum fornecedor cadastrado.</p>
                <?php endif; ?>
            </div>

            <div class="forn-grafico">
                <h4>Fornecedores por cidade</h4>
                <?php if (empty($por_cidade)): ?>
                <p class="ajuda">Nenhum fornecedor cadastrado.</p>
                <?php else: ?>
                <div class="forn-barras rolavel">
                    <?php foreach ($por_cidade as $cidade): ?>
                    <?php
                        $qtde = (int) $cidade['total'];
                        $pct  = $total > 0 ? round($qtde * 100 / $total, 1) : 0;
                        $larg = $maxCidade > 0 ? round($qtde * 100 / $maxCidade, 1) : 0;
                    ?>
                    <div class="forn-barra-linha">
                        <span class="forn-barra-rotulo" title="<?= html_escape($cidade['rotulo']) ?>"><?= html_escape($cidade['rotulo']) ?></span>
                        <div class="forn-barra-trilho"><div class="forn-barra-preenchida" style="width:<?= $larg ?>%"></div></div>
                        <span class="forn-barra-valor"><?= numero_br($qtde) ?><small><?= number_format($pct, 1, ',', '.') ?>%</small></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="forn-grafico">
                <h4>Fornecedores por UF</h4>
                <?php if (empty($por_uf)): ?>
                <p class="ajuda">Nenhum fornecedor cadastrado.</p>
                <?php else: ?>
                <div class="forn-barras rolavel">
                    <?php foreach ($por_uf as $uf): ?>
                    <?php
                        $qtde = (int) $uf['total'];
                        $pct  = $total > 0 ? round($qtde * 100 / $total, 1) : 0;
                        $larg = $maxUf > 0 ? round($qtde * 100 / $maxUf, 1) : 0;
                    ?>
                    <div class="forn-barra-linha">
                        <span class="forn-barra-rotulo" title="<?= html_escape($uf['rotulo']) ?>"><?= html_escape($uf['rotulo']) ?></span>
                        <div class="forn-barra-trilho"><div class="forn-barra-preenchida" style="width:<?= $larg ?>%"></div></div>
                        <span class="forn-barra-valor"><?= numero_br($qtde) ?><small><?= number_format($pct, 1, ',', '.') ?>%</small></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
