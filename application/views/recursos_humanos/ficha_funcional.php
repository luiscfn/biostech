<?php
$v = function ($k, $default = '') use ($registro) {
    return isset($registro[$k]) && $registro[$k] !== null ? $registro[$k] : $default;
};

$ativo = (!empty($registro['ativo']) && $registro['ativo'] !== 'f' && $registro['ativo'] !== '0' && $registro['ativo'] !== 0);

$estado_civil_map = array(
    '1' => 'Solteiro(a)',
    '2' => 'Casado(a)',
    '3' => 'Divorciado(a)',
    '4' => 'Viúvo(a)',
    '5' => 'Separado(a)',
    '6' => 'União Estável',
);
$ec_raw = trim((string) $v('estado_civil'));
$estado_civil = isset($estado_civil_map[$ec_raw]) ? $estado_civil_map[$ec_raw] : $ec_raw;

$planos_funcionario = (isset($planos_funcionario) && is_array($planos_funcionario)) ? $planos_funcionario : array();

$campo = function ($rotulo, $valor, $classe = '') {
    $valor = (string) $valor;
    echo '<div class="campo ' . $classe . '">'
        . '<span class="rotulo">' . html_escape($rotulo) . '</span>'
        . '<span class="valor">' . ($valor === '' ? '&nbsp;' : html_escape($valor)) . '</span>'
        . '</div>';
};

$moeda_campo = function ($rotulo, $valor, $classe = '') use ($campo) {
    $campo($rotulo, ($valor === null || $valor === '') ? '' : moeda_br($valor), $classe);
};

$data_campo = function ($rotulo, $valor, $classe = '') use ($campo) {
    $campo($rotulo, empty($valor) ? '' : data_br($valor, ''), $classe);
};

$emissao = date('d/m/Y H:i');
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <title>Ficha Funcional</title>
    <style>
        * { box-sizing: border-box; }
        @page { size: A4 portrait; margin: 0; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #222; margin: 0; background: #e9edf2; }

        .acoes { max-width: 210mm; margin: 16px auto 10px; display: flex; align-items: center; gap: 8px; }
        .acoes button { padding: 8px 16px; cursor: pointer; background: #0b3d6b; color: #fff; border: 1px solid #0b3d6b; border-radius: 8px; font-weight: 600; }
        .acoes button:hover { background: #14558f; }
        .dica-impressao { margin-left: auto; font-size: 11px; color: #44546a; }

        table.doc { width: 100%; max-width: 210mm; margin: 0 auto 24px; border-collapse: collapse; background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,.12); }
        table.doc > thead > tr > td { padding: 10mm 12mm 4mm; }
        table.doc > tbody > tr > td { padding: 0 12mm 12mm; vertical-align: top; }

        .cabecalho-print { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; padding-bottom: 6px; border-bottom: 1px solid #333; }
        .cabecalho-print h1 { font-size: 17px; margin: 0; color: #1f2a37; }
        .cabecalho-print .empresa { font-size: 10px; color: #555; margin-top: 1px; }
        .cabecalho-print .titulo-doc { font-size: 14px; font-weight: 700; letter-spacing: .6px; color: #0b3d6b; text-align: right; }

        h2 { font-size: 11.5px; margin: 14px 0 6px; text-transform: uppercase; letter-spacing: .5px; color: #0b3d6b; border-bottom: 1px solid #9aa7b5; padding-bottom: 3px; break-after: avoid; page-break-after: avoid; }

        .funcionario { display: flex; justify-content: space-between; align-items: center; gap: 16px; background: #f2f6fa; border: 1px solid #cfd8e3; border-radius: 6px; padding: 10px 14px; margin-top: 12px; }
        .funcionario .nome { font-size: 16px; font-weight: bold; }
        .funcionario .codigo { font-size: 11px; color: #555; }
        .situacao { padding: 3px 10px; border-radius: 12px; font-weight: bold; font-size: 10.5px; white-space: nowrap; }
        .situacao.ativo { background: #e2f2e7; color: #157347; border: 1px solid #9fd2b1; }
        .situacao.inativo { background: #f7e3e3; color: #b02a37; border: 1px solid #e3a9af; }

        .secao { break-inside: avoid; page-break-inside: avoid; }

        .grade { display: grid; grid-template-columns: repeat(12, 1fr); gap: 7px 12px; margin-top: 6px; }
        .campo { grid-column: span 3; min-width: 0; border-bottom: 1px dotted #b9c3ce; padding-bottom: 2px; }
        .campo.c2 { grid-column: span 6; }
        .campo.c3 { grid-column: span 9; }
        .campo.c4 { grid-column: span 12; }
        .campo .rotulo { display: block; color: #667; font-size: 8.5px; text-transform: uppercase; letter-spacing: .4px; }
        .campo .valor { display: block; font-size: 11px; font-weight: 600; color: #1f2a37; overflow-wrap: anywhere; }

        .texto { white-space: pre-line; border: 1px solid #cfd8e3; border-radius: 4px; padding: 6px 8px; min-height: 30px; margin-top: 4px; font-size: 11px; }

        table.lista { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.lista th, table.lista td { border: 1px solid #b9c3ce; padding: 4px 6px; vertical-align: top; }
        table.lista th { background: #e8eef4; text-align: left; font-size: 10px; color: #1f2a37; }
        table.lista td { font-size: 10.5px; }
        table.lista tr { break-inside: avoid; page-break-inside: avoid; }
        .centro { text-align: center; }
        .vazio { color: #667; font-style: italic; padding: 6px; }

        .assinaturas { margin-top: 34px; display: flex; gap: 40px; }
        .assinaturas div { flex: 1; border-top: 1px solid #333; text-align: center; padding-top: 4px; font-size: 10px; color: #333; }
        .rodape { margin-top: 18px; border-top: 1px solid #cfd8e3; padding-top: 5px; font-size: 9.5px; color: #667; display: flex; justify-content: space-between; }

        @media print {
            body { background: #fff; margin: 0; }
            .acoes { display: none; }
            table.doc { max-width: none; margin: 0; box-shadow: none; }
            table.doc > thead { display: table-header-group; }
            .secao { break-inside: avoid; page-break-inside: avoid; }
            thead, tbody, tr, td, th, .funcionario, .campo, .grade, table.lista { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>

<div class="acoes">
    <button type="button" onclick="window.print()">Imprimir</button>
    <button type="button" onclick="window.close()">Fechar</button>
    <span class="dica-impressao">Na janela de impressão, desmarque "Cabeçalhos e rodapés" para gerar o PDF sem data e URL.</span>
</div>

<table class="doc">
    <thead>
        <tr>
            <td>
                <div class="cabecalho-print">
                    <div>
                        <h1><?= APP_NOME ?> - Inform&aacute;tica e Seguran&ccedil;a Eletr&ocirc;nica</h1>
                        <div class="empresa">Recursos Humanos</div>
                    </div>
                    <div class="titulo-doc">FICHA FUNCIONAL</div>
                </div>

                <div class="funcionario">
                    <div>
                        <div class="nome"><?= html_escape($registro['nome']) ?></div>
                        <div class="codigo"><?= html_escape($v('funcao_nome', 'Função não informada')) ?><?= $v('setor_nome') !== '' ? ' | Setor: ' . html_escape($v('setor_nome')) : '' ?></div>
                    </div>
                    <div class="situacao <?= $ativo ? 'ativo' : 'inativo' ?>"><?= $ativo ? 'ATIVO' : 'INATIVO' ?></div>
                </div>
            </td>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>
                <div class="secao">
                    <h2>Identificação</h2>
                    <div class="grade">
                        <?php
                        $campo('Código', (string) $registro['codigo']);
                        $campo('Nome Abreviado', $v('nome_abreviado'));
                        $data_campo('Data Nascimento', $v('data_nascimento'));
                        $campo('Estado Civil', $estado_civil);
                        $campo('Cônjuge', $v('conjuge'));
                        $campo('Pai', $v('pai'));
                        $campo('Mãe', $v('mae'));
                        $campo('Qtde. Filhos', $v('qtde_filhos'));
                        ?>
                    </div>
                </div>

                <div class="secao">
                    <h2>Documentos</h2>
                    <div class="grade">
                        <?php
                        $campo('CPF', $v('cpf'));
                        $campo('RG', $v('rg'));
                        $campo('PIS', $v('pis'));
                        $campo('Título Eleitor', $v('titulo_eleitor'));
                        $campo('Carteira Profissional', $v('carteira_profissional'));
                        $campo('Série Carteira', $v('serie_carteira'));
                        $campo('Reservista', $v('reservista'));
                        ?>
                    </div>
                </div>

                <div class="secao">
                    <h2>Endereço e Contato</h2>
                    <div class="grade">
                        <?php
                        $campo('Endereço', $v('endereco'), 'c2');
                        $campo('Número', $v('numero'));
                        $campo('Bairro', $v('bairro'));
                        $campo('CEP', $v('cep'));
                        $campo('Fone', $v('fone'));
                        $campo('Celular', $v('celular'));
                        ?>
                    </div>
                </div>

                <div class="secao">
                    <h2>Dados Funcionais</h2>
                    <div class="grade">
                        <?php
                        $campo('Função / Cargo', $v('funcao_nome'), 'c2');
                        $campo('Setor', $v('setor_nome'), 'c2');
                        $campo('Categoria', $v('categoria'));
                        $data_campo('Admissão', $v('admissao'));
                        $data_campo('Assinatura Carteira', $v('data_assinatura_carteira'));
                        $data_campo('Demissão', $v('demissao'));
                        $moeda_campo('Salário Carteira', $v('salario_carteira'));
                        $moeda_campo('Gratificação', $v('gratificacao'));
                        $moeda_campo('Salário Total', $v('salario_total'));
                        $campo('Qtde. Passagens', $v('qtde_passagem'));
                        $moeda_campo('Valor Passcard', $v('passcard'));
                        $campo('Emprego Anterior', $v('emprego_anterior'), 'c2');
                        $campo('Motivo da Demissão', $v('motivo_demissao'), 'c4');
                        ?>
                    </div>
                </div>

                <div class="secao">
                    <h2>Dados Bancários</h2>
                    <div class="grade">
                        <?php
                        $campo('Banco', $v('banco'), 'c2');
                        $campo('Agência', $v('agencia'));
                        $campo('Conta', $v('conta'));
                        ?>
                    </div>
                </div>

                <div class="secao">
                    <h2>Observação</h2>
                    <div class="texto"><?= $v('observacao') !== '' ? nl2br(html_escape($v('observacao'))) : '&nbsp;' ?></div>
                </div>

                <div class="secao">
                    <h2>Dependentes</h2>
                    <table class="lista">
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th class="centro" style="width:110px;">Nascimento</th>
                                <th style="width:150px;">Parentesco</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($dependentes)): ?>
                            <tr><td colspan="3" class="vazio">Nenhum dependente cadastrado.</td></tr>
                            <?php else: foreach ($dependentes as $d): ?>
                            <tr>
                                <td><?= html_escape($d['nome']) ?></td>
                                <td class="centro"><?= data_br($d['data_nascimento'], '') ?></td>
                                <td><?= html_escape(isset($d['grau_parentesco_descricao']) ? $d['grau_parentesco_descricao'] : $d['grau_parentesco']) ?></td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="secao">
                    <h2>Plano de Saúde</h2>
                    <table class="lista">
                        <thead>
                            <tr>
                                <th>Plano</th>
                                <th>Empresa</th>
                                <th class="centro" style="width:66px;">Valor</th>
                                <th class="centro" style="width:54px;">Cota Func.</th>
                                <th class="centro" style="width:54px;">Cota Emp.</th>
                                <th class="centro" style="width:64px;">Adesão</th>
                                <th class="centro" style="width:78px;">Cancelamento</th>
                                <th class="centro" style="width:62px;">Situação</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($planos_funcionario)): ?>
                            <tr><td colspan="8" class="vazio">Nenhum plano de saúde cadastrado.</td></tr>
                            <?php else: foreach ($planos_funcionario as $pf): $pf_ativo = empty($pf['data_cancelamento']); ?>
                            <tr>
                                <td><?= html_escape($pf['plano_nome']) ?></td>
                                <td><?= html_escape($pf['plano_empresa']) ?></td>
                                <td class="centro"><?= ($pf['valor_plano'] !== null && $pf['valor_plano'] !== '') ? moeda_br($pf['valor_plano']) : '' ?></td>
                                <td class="centro"><?= ($pf['cota_funcionario'] !== null && $pf['cota_funcionario'] !== '') ? number_format((float) $pf['cota_funcionario'], 2, ',', '.') . ' %' : '' ?></td>
                                <td class="centro"><?= ($pf['cota_empresa'] !== null && $pf['cota_empresa'] !== '') ? number_format((float) $pf['cota_empresa'], 2, ',', '.') . ' %' : '' ?></td>
                                <td class="centro"><?= data_br($pf['data_adesao'], '') ?></td>
                                <td class="centro"><?= data_br($pf['data_cancelamento'], '') ?></td>
                                <td class="centro"><?= $pf_ativo ? 'ATIVO' : 'CANCELADO' ?></td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="secao">
                    <h2>Férias</h2>
                    <table class="lista">
                        <thead>
                            <tr>
                                <th colspan="2" class="centro">Período Aquisitivo</th>
                                <th colspan="2" class="centro">Período Concessivo</th>
                                <th colspan="2" class="centro">Gozo</th>
                                <th class="centro" style="width:55px;">Dias</th>
                            </tr>
                            <tr>
                                <th class="centro">Início</th>
                                <th class="centro">Fim</th>
                                <th class="centro">Início</th>
                                <th class="centro">Fim</th>
                                <th class="centro">Início</th>
                                <th class="centro">Fim</th>
                                <th class="centro">Qtde.</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ferias)): ?>
                            <tr><td colspan="7" class="vazio">Nenhum período de férias cadastrado.</td></tr>
                            <?php else: foreach ($ferias as $f): ?>
                            <tr>
                                <td class="centro"><?= data_br($f['aquisitivo_inicio'], '') ?></td>
                                <td class="centro"><?= data_br($f['aquisitivo_fim'], '') ?></td>
                                <td class="centro"><?= data_br($f['concessivo_inicio'], '') ?></td>
                                <td class="centro"><?= data_br($f['concessivo_fim'], '') ?></td>
                                <td class="centro"><?= data_br($f['inicio'], '') ?></td>
                                <td class="centro"><?= data_br($f['fim'], '') ?></td>
                                <td class="centro"><?= html_escape($f['dias']) ?></td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="secao">
                    <h2>Atestados</h2>
                    <table class="lista">
                        <thead>
                            <tr>
                                <th class="centro" style="width:110px;">Data</th>
                                <th class="centro">Início</th>
                                <th class="centro">Fim</th>
                                <th class="centro" style="width:70px;">Dias</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($atestados)): ?>
                            <tr><td colspan="4" class="vazio">Nenhum atestado cadastrado.</td></tr>
                            <?php else: foreach ($atestados as $a): ?>
                            <tr>
                                <td class="centro"><?= data_br($a['data_atestado'], '') ?></td>
                                <td class="centro"><?= data_br($a['inicio'], '') ?></td>
                                <td class="centro"><?= data_br($a['fim'], '') ?></td>
                                <td class="centro"><?= html_escape($a['dias']) ?></td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="assinaturas secao">
                    <div>Assinatura do Funcionário</div>
                    <div>Assinatura do Responsável</div>
                </div>

                <div class="rodape">
                    <span><?= APP_NOME ?> - Ficha Funcional</span>
                    <span>Emitido em <?= $emissao ?></span>
                </div>
            </td>
        </tr>
    </tbody>
</table>

</body>
</html>
