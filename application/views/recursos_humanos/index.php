<?php
$totalFunc = (int)$resumo['funcionarios'];
$ativos = (int)$resumo['ativos'];
$inativos = (int)$resumo['inativos'];
$pctAtivos = $totalFunc > 0 ? round($ativos * 100 / $totalFunc, 1) : 0;
$pctInativos = $totalFunc > 0 ? round($inativos * 100 / $totalFunc, 1) : 0;

$totalDep = (int)$resumo['dependentes'];
?>
<style>
    .rh-visao-geral {
        grid-template-columns:repeat(5, minmax(0, 1fr));
        gap:12px;
        margin-top:8px;
        margin-bottom:0;
    }
    .rh-visao-geral .cartao {
        padding:14px 10px;
        text-align:center;
        text-decoration:none;
        color:inherit;
        min-width:0;
    }
    .rh-visao-geral .rotulo {
        display:block;
        text-align:center;
        font-size:10.5px;
        letter-spacing:.4px;
        white-space:nowrap;
    }
    .rh-visao-geral .valor {
        display:block;
        text-align:center;
        margin-top:8px;
        font-size:24px;
    }
    .rh-visao-geral .ajuda {
        display:block;
        text-align:center;
        font-size:11px;
    }

    .rh-graficos {
        display:grid;
        grid-template-columns:0.9fr 1.3fr;
        gap:16px;
        margin-top:16px;
    }
    .rh-grafico {
        background:#fff;
        border:1px solid var(--borda);
        border-radius:var(--raio);
        padding:16px 18px;
        box-shadow:var(--sombra);
    }
    .rh-grafico h4 {
        margin:0 0 14px;
        font-size:14px;
        color:#1f2a37;
    }
    .rh-barras {
        display:flex;
        flex-direction:column;
        gap:10px;
    }
    .rh-barra-linha {
        display:grid;
        grid-template-columns:110px minmax(0,1fr) 64px;
        align-items:center;
        gap:10px;
    }
    .rh-barra-rotulo {
        font-size:11.5px;
        font-weight:600;
        color:#44546a;
        white-space:nowrap;
        overflow:hidden;
        text-overflow:ellipsis;
    }
    .rh-barra-trilho {
        height:22px;
        background:#eef2f6;
        border-radius:6px;
        overflow:hidden;
    }
    .rh-barra-preenchida {
        height:100%;
        min-width:2px;
        border-radius:6px;
        background:linear-gradient(90deg,#14558f,#3d8ac9);
        transition:width .35s ease;
    }
    .rh-barra-preenchida.ativa { background:linear-gradient(90deg,#157347,#35a06b); }
    .rh-barra-preenchida.inativa { background:linear-gradient(90deg,#8b98a8,#b9c3ce); }
    .rh-barra-preenchida.sem-info { background:linear-gradient(90deg,#8b98a8,#b9c3ce); }
    .rh-barra-valor {
        font-size:12.5px;
        font-weight:700;
        color:#1f2a37;
        text-align:right;
        line-height:1.15;
    }
    .rh-barra-valor small {
        display:block;
        font-size:10px;
        font-weight:600;
        color:#6b7a90;
    }

    @media (max-width: 900px) {
        .rh-visao-geral { grid-template-columns:repeat(3, minmax(0, 1fr)); }
        .rh-graficos { grid-template-columns:1fr; }
    }
    @media (max-width: 600px) {
        .rh-visao-geral { grid-template-columns:repeat(2, minmax(0, 1fr)); }
    }
</style>

<div class="painel">
    <div class="painel-cabecalho">
        <h3>Recursos Humanos - Visão Geral</h3>
    </div>
    <div class="painel-corpo">
        <div class="cartoes rh-visao-geral">
            <a class="cartao" href="<?= site_url('recursos_humanos/funcionarios') ?>">
                <span class="rotulo">FUNCIONÁRIOS</span>
                <strong class="valor"><?= $totalFunc ?></strong>
                <small class="ajuda"><?= $ativos ?> ativo(s)</small>
            </a>
            <a class="cartao" href="<?= site_url('recursos_humanos/dependentes') ?>">
                <span class="rotulo">DEPENDENTES</span>
                <strong class="valor"><?= (int)$resumo['dependentes'] ?></strong>
            </a>
            <a class="cartao" href="<?= site_url('recursos_humanos/ferias') ?>">
                <span class="rotulo">FÉRIAS</span>
                <strong class="valor"><?= (int)$resumo['ferias'] ?></strong>
            </a>
            <a class="cartao" href="<?= site_url('recursos_humanos/atestados') ?>">
                <span class="rotulo">ATESTADOS</span>
                <strong class="valor"><?= (int)$resumo['atestados'] ?></strong>
            </a>
            <a class="cartao" href="<?= site_url('recursos_humanos/plano_saude') ?>">
                <span class="rotulo">PLANO DE SAÚDE</span>
                <strong class="valor"><?= (int)$resumo['planos'] ?></strong>
            </a>
        </div>

        <div class="rh-graficos">
            <div class="rh-grafico">
                <h4>Funcionários ativos x inativos</h4>
                <?php if ($totalFunc > 0): ?>
                <div class="rh-barras">
                    <div class="rh-barra-linha">
                        <span class="rh-barra-rotulo">Ativos</span>
                        <div class="rh-barra-trilho"><div class="rh-barra-preenchida ativa" style="width:<?= $pctAtivos ?>%"></div></div>
                        <span class="rh-barra-valor"><?= $ativos ?><small><?= number_format($pctAtivos, 1, ',', '.') ?>%</small></span>
                    </div>
                    <div class="rh-barra-linha">
                        <span class="rh-barra-rotulo">Inativos</span>
                        <div class="rh-barra-trilho"><div class="rh-barra-preenchida inativa" style="width:<?= $pctInativos ?>%"></div></div>
                        <span class="rh-barra-valor"><?= $inativos ?><small><?= number_format($pctInativos, 1, ',', '.') ?>%</small></span>
                    </div>
                </div>
                <?php else: ?>
                <p class="ajuda">Nenhum funcionário cadastrado.</p>
                <?php endif; ?>
            </div>

            <div class="rh-grafico">
                <h4>Dependentes por grau de parentesco</h4>
                <?php if (empty($dependentes_por_parentesco)): ?>
                <p class="ajuda">Nenhum dependente cadastrado.</p>
                <?php else: ?>
                <div class="rh-barras">
                    <?php foreach ($dependentes_por_parentesco as $dp): ?>
                    <?php
                        $qtde = (int)$dp['total'];
                        $pct = $totalDep > 0 ? round($qtde * 100 / $totalDep, 1) : 0;
                        $semInfo = ($dp['parentesco'] === 'Não informado');
                    ?>
                    <div class="rh-barra-linha">
                        <span class="rh-barra-rotulo" title="<?= html_escape($dp['parentesco']) ?>"><?= html_escape($dp['parentesco']) ?></span>
                        <div class="rh-barra-trilho"><div class="rh-barra-preenchida<?= $semInfo ? ' sem-info' : '' ?>" style="width:<?= $pct ?>%"></div></div>
                        <span class="rh-barra-valor"><?= $qtde ?><small><?= number_format($pct, 1, ',', '.') ?>%</small></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
