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
$bloqueado = isset($bloqueado) ? (bool) $bloqueado : FALSE;

if (count($parcelas) > 1)
{
    $primeira = $parcelas[0]['vencimento'];
    $segunda  = $parcelas[1]['vencimento'];
    $diff = (strtotime($segunda) - strtotime($primeira)) / 86400;

    if ($diff > 0) { $intervalo = (int) $diff; }
}

$parcelas_existentes = array();

foreach ($parcelas as $p)
{
    $parcelas_existentes[] = array(
        'parcela'    => (int) $p['parcela'],
        'valor'      => (float) $p['valor'],
        'vencimento' => $p['vencimento'],
    );
}
?>
<style>
.aviso-geracao {
    background:#eef4fa;
    border-left:4px solid #24507e;
    border-radius:6px;
    padding:10px 14px;
    margin-bottom:16px;
    font-size:12.5px;
    color:#2c3e50;
}
.aviso-geracao-alerta {
    background:#fdf1f1;
    border-left-color:#b03a3a;
    color:#7a2626;
}
#form-gerar-parcelas .saldo-grande { font-size: 20px; }
#form-gerar-parcelas .tabela-wrap-parcelas { max-height: 250px; overflow-y: auto; }
#form-gerar-parcelas .tabela-wrap-parcelas thead th { position: sticky; top: 0; z-index: 1; }
#form-gerar-parcelas .tabela-wrap-parcelas tfoot td { position: sticky; bottom: 0; background: #fff; z-index: 1; }
</style>
<div class="painel">
    <div class="painel-cabecalho">
        <h3>Contas a Pagar - Gerar Parcelas</h3>

        <div class="acoes-ficha">
            <button type="button" class="botao secundario pequeno" data-fechar-modal>Fechar</button>
        </div>
    </div>

    <div class="painel-corpo">
        <?= form_open('financeiro/conta_pagar_gerar_parcelas/' . (int) $registro['id'], array('id' => 'form-gerar-parcelas')) ?>

            <?php if ($bloqueado): ?>
                <div class="aviso-geracao aviso-geracao-alerta">
                    Não é permitido Gerar Parcelas de Contas com Parcela Já Baixada.
                </div>
            <?php endif; ?>

            <?php if ( ! empty($modal)): ?>
                <input type="hidden" name="modal" value="1">
                <input type="hidden" name="pedido" value="<?= (int) $pedido_numero ?>">
            <?php endif; ?>

            <input type="hidden" id="cp-valor-total" data-valor="<?= number_format($total, 2, '.', '') ?>" value="">
            <input type="hidden" id="cp-data-emissao" data-emissao="<?= html_escape($emissao) ?>" value="">

            <div class="aviso-geracao">
                As datas de vencimento serão calculadas com base na data de emissão e no prazo informado.
                A sobra do arredondamento fica na última parcela.
            </div>

            <div class="form-grid">
                <div class="campo um">
                    <label for="cp-quantidade">Quantidade de parcelas</label>
                    <input type="number" name="parcelas" id="cp-quantidade" min="1" step="1"
                           value="<?= $qtdAtual ?>" data-quantidade-parcelas>
                </div>

                <div class="campo meio">
                    <label for="cp-prazo">Prazo entre parcelas (dias)</label>
                    <input type="number" name="intervalo_dias" id="cp-prazo" min="1" step="1"
                           value="<?= $intervalo ?>" data-prazo-parcelas>
                </div>

                <div class="campo um">
                    <label for="cp-emissao">Data de emissão</label>
                    <input type="date" id="cp-emissao" value="<?= html_escape($emissao) ?>" readonly>
                </div>

                <div class="campo meio">
                    <label>Total da conta a pagar</label>
                    <div class="saldo-grande" id="cp-total"><?= moeda_br($total) ?></div>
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
                    <button type="submit" class="botao"<?= $bloqueado ? ' disabled title="Título com parcelas baixadas"' : '' ?>>Gerar Parcelas</button>
                    <button type="button" class="botao secundario" data-fechar-modal>Cancelar</button>
                </div>
            </div>

        <?= form_close() ?>

        <div class="modal-confirmacao modal-fechamento" id="modal-confirmar-geracao" role="dialog" aria-modal="true"
             aria-label="Confirmar geração das parcelas">
            <div class="modal-confirmacao-caixa modal-fechamento-caixa" style="max-width:420px;">
                <h4 style="margin:0 0 10px;">Confirma Geração das Parcelas?</h4>
                <div class="modal-confirmacao-acoes" style="justify-content:flex-end; gap:10px;">
                    <button type="button" class="botao" id="btn-gerar-sim">Sim</button>
                    <button type="button" class="botao secundario" id="btn-gerar-nao">Não</button>
                </div>
            </div>
        </div>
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

    function formatarData(valor) {
        var texto = String(valor || '').trim();
        var partes = texto.split('-');

        if (partes.length !== 3) { return texto; }

        return partes[2] + '/' + partes[1] + '/' + partes[0];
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
    var existentes = <?= json_encode($parcelas_existentes) ?>;

    function diasEntre(inicio, fim) {
        var a = String(inicio).split('-');
        var b = String(fim).split('-');

        if (a.length !== 3 || b.length !== 3) { return ''; }

        var d1 = new Date(Number(a[0]), Number(a[1]) - 1, Number(a[2]));
        var d2 = new Date(Number(b[0]), Number(b[1]) - 1, Number(b[2]));

        return Math.round((d2 - d1) / 86400000);
    }

    function mostrarExistentes() {
        if (!existentes.length) { return false; }

        var html = '';

        existentes.forEach(function (p) {
            var dias = p.vencimento ? diasEntre(emissao, p.vencimento) : '';

            html += '<tr class="linha-item">'
                  + '<td class="num numero-item">' + p.parcela + '</td>'
                  + '<td class="num valor-parcela">' + formatar(p.valor) + '</td>'
                  + '<td class="num">' + (dias === '' ? '-' : dias) + '</td>'
                  + '<td>' + formatarData(p.vencimento) + '</td>'
                  + '</tr>';
        });

        corpo.innerHTML = html;

        return true;
    }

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
                  + '<td>' + formatarData(venc) + '</td>'
                  + '</tr>';
        }

        corpo.innerHTML = html;
    }

    campoQtd.addEventListener('input', gerar);
    campoPrazo.addEventListener('input', gerar);

    if (!mostrarExistentes()) { gerar(); }

    // Confirmacao antes de gravar
    var modal = document.getElementById('modal-confirmar-geracao');
    var btnSim = document.getElementById('btn-gerar-sim');
    var btnNao = document.getElementById('btn-gerar-nao');

    form.addEventListener('submit', function (ev) {
        if (form.getAttribute('data-confirmado') === '1') { return; }

        ev.preventDefault();

        if (modal) { modal.classList.add('visivel'); }
    });

    if (btnSim && modal) {
        btnSim.addEventListener('click', function (ev) {
            ev.preventDefault();
            modal.classList.remove('visivel');
            form.setAttribute('data-confirmado', '1');
            form.submit();
        });
    }

    if (btnNao && modal) {
        btnNao.addEventListener('click', function (ev) {
            ev.preventDefault();
            modal.classList.remove('visivel');
        });
    }
})();
</script>