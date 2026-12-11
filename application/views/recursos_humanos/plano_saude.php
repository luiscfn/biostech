<style>
    #form-plano-saude .campo input[type=date] {
        height: 38px;
        padding: 10px 12px;
        border: 1px solid var(--borda);
        border-radius: 8px;
        font-size: 13.5px;
        font-family: inherit;
        background: #fff;
        color: var(--texto);
    }
</style>

<div class="painel">
  <div class="painel-cabecalho"><h3>Plano de Saúde</h3></div>
  <div class="painel-corpo">
    <h4 style="margin:0 0 14px 0;">Incluir / Editar Plano de Saúde</h4>

    <?= form_open('recursos_humanos/plano_saude_salvar', array('id'=>'form-plano-saude')) ?>
      <input type="hidden" name="codigo" id="plano_codigo" value="">
      <div class="form-grid">
        <div class="campo"><label for="plano_empresa">Empresa</label><input type="text" name="empresa" id="plano_empresa" maxlength="120"></div>
        <div class="campo"><label for="plano_nome">Plano *</label><input type="text" name="nome" id="plano_nome" maxlength="120" required></div>
        <div class="campo quarto"><label for="plano_valor">Valor</label><input type="text" inputmode="decimal" data-moeda="1" name="valor" id="plano_valor" placeholder="0,00"></div>
        <div class="campo quarto"><label for="plano_vencimento">Vencimento</label><input type="date" name="vencimento" id="plano_vencimento"></div>
        <div class="campo quarto"><label for="plano_cota_funcionario">Cota Funcionário (%)</label><input type="text" inputmode="decimal" data-percentual="1" name="cota_funcionario" id="plano_cota_funcionario" placeholder="0,00"></div>
        <div class="campo quarto"><label for="plano_cota_empresa">Cota Empresa (%)</label><input type="text" inputmode="decimal" data-percentual="1" name="cota_empresa" id="plano_cota_empresa" placeholder="0,00"></div>
      </div>
      <div class="form-acoes" style="margin-top:14px;">
        <button type="submit" class="botao" id="btn-salvar-plano-saude">Gravar Plano de Saúde</button>
        <button type="button" class="botao secundario" id="btn-limpar-plano-saude">Limpar</button>
      </div>
    <?= form_close() ?>
  </div>

  <div class="tabela-wrap"><table class="tabela"><thead><tr><th>Cód.</th><th>Empresa</th><th>Plano</th><th>Valor</th><th>Vencimento</th><th>Cota Funcionário (%)</th><th>Cota Empresa (%)</th><th class="centro" style="width:170px">Ações</th></tr></thead><tbody>
    <?php if(empty($planos)): ?><tr><td colspan="8" class="vazio">Nenhum plano cadastrado.</td></tr>
    <?php else: foreach($planos as $p): $vinculados=(int)$p['funcionarios_vinculados']; $restrito=$vinculados>0; ?><tr>
      <td><?= (int)$p['codigo'] ?></td>
      <td><?= html_escape($p['empresa']) ?></td>
      <td><?= html_escape($p['nome']) ?></td>
      <td><?= number_format((float)$p['valor'],2,',','.') ?></td>
      <td><?= data_br($p['vencimento']) ?></td>
      <td><?= number_format((float)$p['cota_funcionario'],2,',','.') ?></td>
      <td><?= number_format((float)$p['cota_empresa'],2,',','.') ?></td>
      <td class="centro">
        <div class="acoes-tabela">
          <button type="button" class="botao secundario pequeno rh-plano-editar"
                  data-codigo="<?= (int)$p['codigo'] ?>"
                  data-empresa="<?= html_escape($p['empresa']) ?>"
                  data-nome="<?= html_escape($p['nome']) ?>"
                  data-valor="<?= html_escape($p['valor'] !== null ? $p['valor'] : '') ?>"
                  data-vencimento="<?= html_escape($p['vencimento'] ? substr($p['vencimento'],0,10) : '') ?>"
                  data-cota-funcionario="<?= html_escape($p['cota_funcionario'] !== null ? $p['cota_funcionario'] : '') ?>"
                  data-cota-empresa="<?= html_escape($p['cota_empresa'] !== null ? $p['cota_empresa'] : '') ?>">Editar</button>
          <button type="button" class="botao perigo pequeno rh-plano-excluir"
                  data-codigo="<?= (int)$p['codigo'] ?>"
                  <?= $restrito ? 'disabled title="Não é possível excluir: ' . $vinculados . ' funcionário(s) vinculado(s) a este plano."' : '' ?>>Excluir</button>
        </div>
      </td>
    </tr><?php endforeach; endif; ?>
  </tbody></table></div>
</div>

<div class="painel" style="margin-top:16px;">
  <div class="painel-cabecalho"><h3>Funcionários (Plano de Saúde)</h3></div>
  <div class="tabela-wrap"><table class="tabela"><thead><tr><th>Cód.</th><th>Funcionário</th><th>Plano</th><th>Adesão</th><th>Cancelamento</th><th class="centro">Situação</th></tr></thead><tbody>
    <?php if(empty($funcionarios_com_plano)): ?><tr><td colspan="6" class="vazio">Nenhum funcionário vinculado a plano de saúde.</td></tr>
    <?php else: foreach($funcionarios_com_plano as $f): $f_ativo = empty($f['cancelamento_plano']); ?>
      <tr>
        <td><?= (int)$f['codigo'] ?></td>
        <td><?= html_escape($f['nome']) ?></td>
        <td><?= html_escape($f['plano_nome']) ?><?= !empty($f['plano_empresa']) ? ' - ' . html_escape($f['plano_empresa']) : '' ?></td>
        <td><?= data_br($f['data_adesao_plano']) ?></td>
        <td><?= data_br($f['cancelamento_plano']) ?></td>
        <td class="centro"><span class="badge <?= $f_ativo ? 'ok' : 'info' ?>"><?= $f_ativo ? 'ATIVO' : 'CANCELADO' ?></span></td>
      </tr>
    <?php endforeach; endif; ?>
  </tbody></table></div>
</div>

<?= form_open('recursos_humanos/plano_saude_excluir', array('id'=>'form-plano-saude-excluir')) ?>
  <input type="hidden" name="codigo" id="plano_excluir_codigo" value="">
<?= form_close() ?>

<div class="modal-confirmacao" id="modal-confirmar-plano-saude" role="dialog" aria-modal="true" aria-labelledby="modal-confirmar-plano-saude-titulo">
  <div class="modal-confirmacao-caixa">
    <h4 id="modal-confirmar-plano-saude-titulo">Confirmação</h4>
    <p style="margin:10px 0 24px; font-size:14px; color:#2a3a55;">Confirma Gravação do Plano de Saúde?</p>
    <div class="modal-confirmacao-acoes" style="justify-content:center;">
      <button type="button" class="botao pequeno" id="modal-confirmar-plano-saude-sim">Sim</button>
      <button type="button" class="botao secundario pequeno" id="modal-confirmar-plano-saude-nao">Não</button>
    </div>
  </div>
</div>

<div class="modal-confirmacao" id="modal-excluir-plano-saude" role="dialog" aria-modal="true" aria-labelledby="modal-excluir-plano-saude-titulo">
  <div class="modal-confirmacao-caixa">
    <h4 id="modal-excluir-plano-saude-titulo">Confirmação</h4>
    <p style="margin:10px 0 24px; font-size:14px; color:#2a3a55;">Confirma Exclusão do Plano de Saúde?</p>
    <div class="modal-confirmacao-acoes" style="justify-content:center;">
      <button type="button" class="botao perigo pequeno" id="modal-excluir-plano-saude-sim">Sim</button>
      <button type="button" class="botao secundario pequeno" id="modal-excluir-plano-saude-nao">Não</button>
    </div>
  </div>
</div>

<script>
(function(){
  var form = document.getElementById('form-plano-saude');
  var formExcluir = document.getElementById('form-plano-saude-excluir');
  var codigo = document.getElementById('plano_codigo');
  var btnSalvar = document.getElementById('btn-salvar-plano-saude');
  var btnLimpar = document.getElementById('btn-limpar-plano-saude');
  var modalSalvar = document.getElementById('modal-confirmar-plano-saude');
  var modalSalvarSim = document.getElementById('modal-confirmar-plano-saude-sim');
  var modalSalvarNao = document.getElementById('modal-confirmar-plano-saude-nao');
  var modalExcluir = document.getElementById('modal-excluir-plano-saude');
  var modalExcluirSim = document.getElementById('modal-excluir-plano-saude-sim');
  var modalExcluirNao = document.getElementById('modal-excluir-plano-saude-nao');
  var codigoExcluir = document.getElementById('plano_excluir_codigo');

  function val(id){ var el=document.getElementById(id); return el ? el.value : ''; }
  function set(id,v){ var el=document.getElementById(id); if(el){ el.value = v || ''; } }
  function fecharModalSalvar(){ if(modalSalvar){ modalSalvar.classList.remove('visivel'); } }
  function fecharModalExcluir(){ if(modalExcluir){ modalExcluir.classList.remove('visivel'); } }

  function limparPlano(){
    set('plano_codigo','');
    set('plano_empresa',''); set('plano_nome',''); set('plano_valor','');
    set('plano_vencimento',''); set('plano_cota_funcionario',''); set('plano_cota_empresa','');
    if(btnSalvar){ btnSalvar.textContent='Gravar Plano de Saúde'; }
  }

  if(btnLimpar){ btnLimpar.addEventListener('click', limparPlano); }

  if(form){
    form.addEventListener('submit', function(ev){
      ev.preventDefault();
      if(modalSalvar){ modalSalvar.classList.add('visivel'); }
      if(modalSalvarNao){ modalSalvarNao.focus(); }
    });
  }

  if(modalSalvarSim){ modalSalvarSim.addEventListener('click', function(){ fecharModalSalvar(); if(form){ form.submit(); } }); }
  if(modalSalvarNao){ modalSalvarNao.addEventListener('click', fecharModalSalvar); }
  if(modalSalvar){ modalSalvar.addEventListener('click', function(ev){ if(ev.target===modalSalvar){ fecharModalSalvar(); } }); }

  Array.prototype.forEach.call(document.querySelectorAll('.rh-plano-editar'), function(btn){
    btn.addEventListener('click', function(){
      set('plano_codigo', btn.getAttribute('data-codigo') || '');
      set('plano_empresa', btn.getAttribute('data-empresa') || '');
      set('plano_nome', btn.getAttribute('data-nome') || '');
      set('plano_valor', btn.getAttribute('data-valor') || '');
      set('plano_vencimento', btn.getAttribute('data-vencimento') || '');
      set('plano_cota_funcionario', btn.getAttribute('data-cota-funcionario') || '');
      set('plano_cota_empresa', btn.getAttribute('data-cota-empresa') || '');
      if(window.moedaLigar){ window.moedaLigar(form); }
      if(btnSalvar){ btnSalvar.textContent='Alterar Plano de Saúde'; }
      if(form){ form.scrollIntoView({behavior:'smooth', block:'center'}); }
      var campoNome = document.getElementById('plano_nome');
      if(campoNome){ campoNome.focus({preventScroll:true}); }
    });
  });

  Array.prototype.forEach.call(document.querySelectorAll('.rh-plano-excluir'), function(btn){
    btn.addEventListener('click', function(){
      if(btn.disabled){ return; }
      set('plano_excluir_codigo', btn.getAttribute('data-codigo') || '');
      if(modalExcluir){ modalExcluir.classList.add('visivel'); }
      if(modalExcluirNao){ modalExcluirNao.focus(); }
    });
  });

  if(modalExcluirSim){ modalExcluirSim.addEventListener('click', function(){ fecharModalExcluir(); if(formExcluir){ formExcluir.submit(); } }); }
  if(modalExcluirNao){ modalExcluirNao.addEventListener('click', fecharModalExcluir); }
  if(modalExcluir){ modalExcluir.addEventListener('click', function(ev){ if(ev.target===modalExcluir){ fecharModalExcluir(); } }); }

  document.addEventListener('keydown', function(ev){
    if(ev.key==='Escape'){ fecharModalSalvar(); fecharModalExcluir(); }
  });
})();
</script>
