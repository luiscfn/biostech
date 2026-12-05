<?php
$total   = 0.0;

foreach ($parcelas as $p)
{
    $total += (float) $p['valor'];
}

$total = round($total, 2);
$emissao = ! empty($registro['emissao']) ? $registro['emissao'] : date('Y-m-d');
$qtdAtual = max(1, count($parcelas));
$intervalo = 30;

if (count($parcelas) > 1)
{
    $primeira = $parcelas[0]['vencimento'];
    $segunda  = $parcelas[1]['vencimento'];
    $diff = (strtotime($segunda) - strtotime($primeira)) / 86400;

    if ($diff > 0) { $intervalo = (int) $diff; }
}
?>
<div class="painel">
    <div class="painel-cabecalho">
        <h3>Contas a Pagar - Gerar Parcelas</h3>

        <div class="acoes-ficha">
            <button type="button" class="botao secundario pequeno" data-fechar-modal>Fechar</button>
        </div>
    </div>

    <div class="painel-corpo">
        <?= form_open('financeiro/conta_pagar_gerar_parcelas/' . (int) $registro['id'], array('id' => 'form-gerar-parcelas')) ?>

            <?php if ( ! empty($modal)): ?>
                <input type="hidden" name="modal" value="1">
                <input type="hidden" name="pedido" value="<?= (int) $pedido_numero ?>">
            <?php endif; ?>

            <input type="hidden" id="cp-valor-total" data-valor="<?= number_format($total, 2, '.', '') ?>" value="">
            <input type="hidden" id="cp-data-emissao" data-emissao="<?= html_escape($emissao) ?>" value="">

            <div class="form-grid">
                <div class="campo quarto">
                    <label for="cp-quantidade">Quantidade de parcelas</label>
                    <input type="number" name="parcelas" id="cp-quantidade" min="1" step="1"
                           value="<?= $qtdAtual ?>" data-quantidade-parcelas>
                </div>

                <div class="campo quarto">
                    <label for="cp-prazo">Prazo entre parcelas (dias)</label>
                    <input type="number" name="intervalo_dias" id="cp-prazo" min="1" step="1"
                           value="<?= $intervalo ?>" data-prazo-parcelas>
                </div>

                <div class="campo quarto">
                    <label>Total da conta a pagar</label>
                    <div class="saldo-grande" id="cp-total"><?= moeda_br($total) ?></div>
                </div>

                <div class="campo quarto">
                    <label for="cp-emissao">Data de emiss�o</label>
                    <input type="date" id="cp-emissao" value="<?= html_escape($emissao) ?>" readonly>
                </div>
            </div>

            <hr class="divisor">

            <h4 class="secao-titulo">Dados das parcelas a serem geradas</h4>

            <div class="parcelas-bloco">
                <div class="tabela-wrap tabela-wrap-parcelas">
                    <table class="tabela tabela-itens tabela-parcelas" id="tabela-gerar-parcelas">
                        <thead>
                            <tr>
                                <th class="num" style="width:40px">#</th>
                                <th class="num" style="width:130px">Valor da Parcela</th>
                                <th class="num" style="width:100px">Prazo (dias)</th>
                                <th style="width:150px">Data Vencimento</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                        <tfoot>
                            <tr>
                                <td colspan="1" class="num"></td>
                                <td class="num total-parcelas"><strong><?= moeda_br($total) ?></strong></td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="form-acoes parcelas-acoes">
                    <button type="submit" class="botao">Gerar Parcelas</button>
                    <button type="button" class="botao secundario" data-fechar-modal>Fechar</button>
                </div>
            </div>

            <div class="ajuda" style="margin-top:12px">
                As datas de vencimento ser�o calculadas com base na data de emiss�o e no prazo informado.
                A sobra do arredondamento fica na �ltima parcela.
            </div>

        <?= form_close() ?>
    </div>
</div>

<script>
(function () {
    function numero(valor) {
        var texto = String(valor === undefined || valor === null ? '' : valor).trim();

        if (texto.indexOf(',') !== -1) { texto = texto.replace(/\./g, '').replace(',', '.'); }

        var n = parseFloat(texto);
        return isNaN(n) ? 0 : n;
    }

    function formatar(valor) {
        return Number(valor).toLocaleString('pt-BR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function somarDias(data, dias) {
        var partes = String(data).split('-');

        if (partes.length !== 3) { return ''; }

        var d = new Date(Number(partes[0]), Number(partes[1]) - 1, Number(partes[2]));
        d.setDate(d.getDate() + dias);

        var mes = String(d.getMonth() + 1);
        var dia = String(d.getDate());

        return d.getFullYear() + '-' + (mes.length < 2 ? '0' + mes : mes)
             + '-' + (dia.length < 2 ? '0' + dia : dia);
    }

    var form = document.getElementById('form-gerar-parcelas');

    if (!form) { return; }

    var tabela = document.getElementById('tabela-gerar-parcelas');
    var corpo = tabela.querySelector('tbody');
    var campoQtd = document.getElementById('cp-quantidade');
    var campoPrazo = document.getElementById('cp-prazo');
    var fonteTotal = document.getElementById('cp-valor-total');
    var fonteEmissao = document.getElementById('cp-data-emissao');
    var total = numero(fonteTotal ? fonteTotal.getAttribute('data-valor') : 0);
    var emissao = fonteEmissao ? fonteEmissao.getAttribute('data-emissao') : '';

    function gerar() {
        var n = parseInt(campoQtd.value, 10);
        var prazo = parseInt(campoPrazo.value, 10);

        if (!n || n < 1) { n = 1; }
        if (!prazo || prazo < 1) { prazo = 1; }

        var centavos = Math.round(total * 100);
        var base = Math.floor(centavos / n);
        var ultimo = centavos - base * (n - 1);
        var html = '';

        for (var i = 1; i <= n; i++) {
            var valor = (i === n ? ultimo : base) / 100;
            var dias = i * prazo;
            var venc = somarDias(emissao, dias);

            html += '<tr class="linha-item">'
                  + '<td class="num numero-item">' + i + '</td>'
                  + '<td class="num valor-parcela">' + formatar(valor) + '</td>'
                  + '<td class="num">' + dias + '</td>'
                  + '<td>' + venc + '</td>'
                  + '</tr>';
        }

        corpo.innerHTML = html;
    }

    campoQtd.addEventListener('input', gerar);
    campoPrazo.addEventListener('input', gerar);
    gerar();
})();
</script>
