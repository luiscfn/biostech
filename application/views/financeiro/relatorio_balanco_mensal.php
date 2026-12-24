<?php
defined('BASEPATH') OR exit('No direct script access allowed');
?>
<div class="content-page">


    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body filtro-bloco">
                    <form method="get" action="<?= site_url('financeiro/relatorio_balanco_mensal') ?>" class="filtros">
                        <input type="hidden" name="filtrar" value="1">
                        <div class="filtros-linha">
                            <label class="campo">Data Início<input type="date" name="de" value="<?= html_escape($de) ?>"></label>
                            <label class="campo">Data Fim<input type="date" name="ate" value="<?= html_escape($ate) ?>"></label>
                        </div>
                        <div class="barra-botoes">
                            <button type="submit" class="botao secundario">Filtrar</button>
                            <a class="botao secundario" href="<?= site_url('financeiro/relatorio_balanco_mensal') ?>">Limpar</a>
                            <span class="espaco-botoes" aria-hidden="true"></span>
                            <button type="button" class="botao" onclick="window.print()">Imprimir Relatório</button>
                        </div>
                    </form>
                </div>
                <div class="panel-body resultado-bloco">
                    <div class="tabela-wrap resultado-scroll">
                        <?php if (empty($registros)): ?>
                            <p class="vazio" style="padding:18px 12px;"><?= ! empty($filtrado) ? 'Nenhum balanço encontrado para os filtros informados.' : 'Utilize os filtros acima e clique em Filtrar para exibir os resultados.' ?></p>
                        <?php else: ?>
                            <?php foreach ($registros as $r): ?>
                                <?php $r = array_change_key_case((array) $r, CASE_UPPER); ?>
                                <div class="balanco-bloco">
                                    <div class="balanco-cabecalho">
                                        <div class="balanco-identidade">
                                            <strong>BIOSTECH - Informática e Segurança Eletrônica</strong>
                                            <span><?= html_escape($titulo) ?></span>
                                        </div>
                                        <div class="balanco-mes">
                                            <span class="balanco-rotulo">Mês e Ano</span>
                                            <strong><?= html_escape($r['MANO'] ?? '—') ?></strong>
                                        </div>
                                    </div>

                                    <div class="balanco-grade">
                                        <div class="balanco-secao">
                                            <h4>CAIXA DIÁRIO</h4>
                                            <table class="tabela tabela-balanco">
                                                <thead>
                                                    <tr><th>ENTRADAS</th><th>SAÍDAS</th><th>SALDO</th></tr>
                                                </thead>
                                                <tbody>
                                                    <tr>
                                                        <td class="num"><?= moeda_br($r['ENTRADAS'] ?? 0) ?></td>
                                                        <td class="num"><?= moeda_br($r['SAIDAS'] ?? 0) ?></td>
                                                        <td class="num"><strong><?= moeda_br($r['SALDO'] ?? 0) ?></strong></td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>

                                        <div class="balanco-secao">
                                            <h4>CONTAS A PAGAR</h4>
                                            <table class="tabela tabela-balanco">
                                                <thead>
                                                    <tr><th>QUITADAS</th><th>ABERTAS</th><th>TOTAL</th></tr>
                                                </thead>
                                                <tbody>
                                                    <tr>
                                                        <td class="num"><?= moeda_br($r['PAGO'] ?? 0) ?></td>
                                                        <td class="num"><?= moeda_br($r['PAGAR'] ?? 0) ?></td>
                                                        <td class="num"><strong><?= moeda_br($r['TOTAL_CP'] ?? 0) ?></strong></td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>

                                        <div class="balanco-secao balanco-larga">
                                            <h4>CONTAS A RECEBER</h4>
                                            <table class="tabela tabela-balanco">
                                                <thead>
                                                    <tr>
                                                        <th rowspan="2" class="rotulo-grupo">Valor Bruto</th>
                                                        <th>QUITADAS</th><th>ABERTAS</th><th>TOTAL</th>
                                                        <th rowspan="2" class="rotulo-grupo">Valor Líquido</th>
                                                        <th>QUITADAS</th><th>ABERTAS</th><th>TOTAL</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr>
                                                        <td class="num"><?= moeda_br($r['RECEBIDO_BRUTO_01'] ?? 0) ?></td>
                                                        <td class="num"><?= moeda_br($r['RECEBER_BRUTO_01'] ?? 0) ?></td>
                                                        <td class="num"><strong><?= moeda_br($r['TOT_BRUTO_CR_01'] ?? 0) ?></strong></td>
                                                        <td class="num"><?= moeda_br($r['RECEBIDO_LIQ_01'] ?? 0) ?></td>
                                                        <td class="num"><?= moeda_br($r['RECEBER_LIQ_01'] ?? 0) ?></td>
                                                        <td class="num"><strong><?= moeda_br($r['TOT_LIQ_CR_01'] ?? 0) ?></strong></td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>

                                        <div class="balanco-secao balanco-larga">
                                            <h4>MOVIMENTAÇÃO BANCÁRIA</h4>
                                            <table class="tabela tabela-balanco">
                                                <thead>
                                                    <tr>
                                                        <th colspan="3">CRÉDITOS</th>
                                                        <th colspan="3">DÉBITOS</th>
                                                        <th rowspan="2">SALDO DO MÊS</th>
                                                    </tr>
                                                    <tr>
                                                        <th>CONTAS RECEBER</th><th>OUTROS</th><th>TOTAL</th>
                                                        <th>CONTAS PAGAR</th><th>OUTROS</th><th>TOTAL</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr>
                                                        <td class="num"><?= moeda_br($r['CREDITO_CR'] ?? 0) ?></td>
                                                        <td class="num"><?= moeda_br($r['CREDITO_OUTROS'] ?? 0) ?></td>
                                                        <td class="num"><strong><?= moeda_br($r['TOT_CREDITO'] ?? 0) ?></strong></td>
                                                        <td class="num"><?= moeda_br($r['DEBITO_CP'] ?? 0) ?></td>
                                                        <td class="num"><?= moeda_br($r['DEBITO_OUTROS'] ?? 0) ?></td>
                                                        <td class="num"><strong><?= moeda_br($r['TOT_DEBITO'] ?? 0) ?></strong></td>
                                                        <td class="num"><strong><?= moeda_br($r['SALDO_MES'] ?? 0) ?></strong></td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <div class="rel-rodape">Emitido em <?= date('d/m/Y') ?></div>
                </div>
            </div>
        </div>
    </div>
</div>
