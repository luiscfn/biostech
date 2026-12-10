<?php
$r = $registro;
$val = function($k, $default='') use ($r) { return isset($r[$k]) && $r[$k] !== null ? $r[$k] : $default; };
$ativo_marcado = (!empty($r['ativo']) && $r['ativo']!=='f' && $r['ativo']!=='0' && $r['ativo']!==0);
$estado_civil_atual = trim((string)$val('estado_civil'));
$estado_civil_map = array(
    '1' => 'Solteiro(a)',
    '2' => 'Casado(a)',
    '3' => 'Divorciado(a)',
    '4' => 'Viúvo(a)',
    '5' => 'Separado(a)',
    '6' => 'União Estável',
);
$estado_civil_opcoes = $estado_civil_map;
if ($estado_civil_atual !== '' && !isset($estado_civil_opcoes[$estado_civil_atual]) && !in_array($estado_civil_atual, $estado_civil_opcoes, true)) {
    $estado_civil_opcoes[$estado_civil_atual] = $estado_civil_atual;
}
?>
<style>
    .abas-rh .aba { border:1px solid #cfd8e3; background:#f5f7fa; color:#334; padding:8px 14px; border-radius:6px 6px 0 0; cursor:pointer; font-weight:600; }
    .abas-rh .aba.ativa { background:#fff; border-bottom-color:#fff; color:#1f5fbf; }
    .abas-rh { display:flex; gap:6px; border-bottom:1px solid #cfd8e3; margin-bottom:0; flex-wrap:wrap; }
    .aba-painel-rh { display:none; border:1px solid #cfd8e3; border-top:0; padding:16px; background:#fff; border-radius:0 0 6px 6px; }
    .aba-painel-rh.ativa { display:block; }
    .rh-linha { display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap; margin-bottom:12px; }
    .rh-linha .campo { margin-bottom:0; }
    .rh-linha .campo label { display:block; margin-bottom:4px; }
    .rh-linha .campo { display:flex; flex-direction:column; justify-content:flex-end; }
.rh-linha .campo label { line-height:14px; min-height:14px; }
.rh-linha .campo input, .rh-linha .campo select, .rh-linha .campo textarea { width:100%; min-width:0; }
    #aba-rh-dependentes .rh-linha .campo #dep_data_nascimento, #aba-rh-dependentes .rh-linha .campo #dep_grau_parentesco { height:34px; min-height:34px; }
.rh-linha .campo #data_nascimento, .rh-linha .campo #cpf { height:34px; min-height:34px; }
#aba-rh-dados-funcionais .rh-linha .campo #admissao, #aba-rh-dados-funcionais .rh-linha .campo #data_assinatura_carteira, #aba-rh-dados-funcionais .rh-linha .campo #demissao, #aba-rh-dados-funcionais .rh-linha .campo #salario_carteira { height:34px; min-height:34px; }

    /* Larguras dos campos pessoais */
    .rh-linha .campo-rh-pai-width { flex:1 1 320px !important; min-width:220px !important; }
    .rh-linha .campo-rh-conjuge { flex:0 1 560px !important; min-width:340px !important; }
    .rh-linha .campo-rh-bairro { flex:0 1 300px !important; min-width:200px !important; }
</style>

<div class="painel">
  <div class="painel-cabecalho">
    <h3>Editar Funcionário - <?= html_escape($val('nome')) ?> (Código: <?= (int)$r['codigo'] ?>)</h3>
    <span class="badge <?= $ativo_marcado ? 'ok':'erro' ?>"><?= $ativo_marcado ? 'Ativo':'Inativo' ?></span>
  </div>
  <div class="painel-corpo">
    <?= form_open('recursos_humanos/funcionario/'.$r['codigo'], array('id'=>'form-funcionario-rh')) ?>

      <div class="abas-rh" id="abas-rh-func">
        <button type="button" class="aba ativa" data-aba="aba-rh-dados-pessoais">Dados Pessoais</button>
        <button type="button" class="aba" data-aba="aba-rh-dados-funcionais">Dados Funcionais</button>
        <button type="button" class="aba" data-aba="aba-rh-dependentes">Dependentes</button>
        <button type="button" class="aba" data-aba="aba-rh-ferias">Férias</button>
        <button type="button" class="aba" data-aba="aba-rh-atestados">Atestados</button>
        <button type="button" class="aba" data-aba="aba-rh-plano-saude">Plano de Saúde</button>
      </div>

      <div class="aba-painel-rh ativa" id="aba-rh-dados-pessoais">
        <div class="rh-linha">
          <div class="campo" style="flex:0 0 90px; max-width:90px;"><label>Código</label><input type="text" value="<?= (int)$r['codigo'] ?>" disabled></div>
          <div class="campo" style="flex:0 1 560px; min-width:340px;"><label for="nome">Nome *</label><input type="text" name="nome" id="nome" value="<?= html_escape($val('nome')) ?>" maxlength="100"></div>
          <div class="campo" style="flex:0 1 200px; min-width:150px;"><label for="nome_abreviado">Nome abreviado</label><input type="text" name="nome_abreviado" id="nome_abreviado" value="<?= html_escape($val('nome_abreviado')) ?>" maxlength="60"></div>
          <div class="campo" style="flex:0 0 auto; min-width:140px; padding-bottom:8px;">
            <div class="check" style="margin-top:0; white-space:nowrap;">
              <input type="checkbox" name="ativo" id="ativo" value="1" <?= $ativo_marcado ? 'checked':'' ?>>
              <label for="ativo" style="margin:0;text-transform:none;letter-spacing:0;font-size:13px;white-space:nowrap;">Funcionário ativo</label>
            </div>
          </div>
        </div>

        <div class="rh-linha">
          <div class="campo" style="flex:0 0 145px; max-width:145px;"><label for="data_nascimento">Data Nascimento</label><input type="date" name="data_nascimento" id="data_nascimento" value="<?= html_escape($val('data_nascimento')) ?>"></div>
          <div class="campo" style="flex:0 0 150px; max-width:150px;"><label for="cpf">CPF</label><input type="text" name="cpf" id="cpf" value="<?= html_escape($val('cpf')) ?>" maxlength="20"></div>
          <div class="campo" style="flex:0 0 160px; max-width:160px;"><label for="rg">RG</label><input type="text" name="rg" id="rg" value="<?= html_escape($val('rg')) ?>" maxlength="30"></div>
          <div class="campo" style="flex:0 0 130px; max-width:130px;"><label for="pis">PIS</label><input type="text" name="pis" id="pis" value="<?= html_escape($val('pis')) ?>" maxlength="30"></div>
          <div class="campo" style="flex:0 0 150px; max-width:150px;"><label for="carteira_profissional">Carteira Profissional</label><input type="text" name="carteira_profissional" id="carteira_profissional" value="<?= html_escape($val('carteira_profissional')) ?>" maxlength="30"></div>
          <div class="campo" style="flex:0 0 110px; max-width:110px;"><label for="serie_carteira">Série Carteira</label><input type="text" name="serie_carteira" id="serie_carteira" value="<?= html_escape($val('serie_carteira')) ?>" maxlength="20"></div>
          <div class="campo" style="flex:0 0 140px; max-width:140px;"><label for="titulo_eleitor">Título Eleitor</label><input type="text" name="titulo_eleitor" id="titulo_eleitor" value="<?= html_escape($val('titulo_eleitor')) ?>" maxlength="30"></div>
          <div class="campo" style="flex:0 0 130px; max-width:130px;"><label for="reservista">Reservista</label><input type="text" name="reservista" id="reservista" value="<?= html_escape($val('reservista')) ?>" maxlength="30"></div>
        </div>

        <div class="rh-linha">
          <div class="campo" style="flex:0 0 150px; max-width:150px;"><label for="fone">Fone</label><input type="text" name="fone" id="fone" value="<?= html_escape($val('fone')) ?>" maxlength="30"></div>
          <div class="campo" style="flex:0 0 160px; max-width:160px;"><label for="celular">Celular</label><input type="text" name="celular" id="celular" value="<?= html_escape($val('celular')) ?>" maxlength="30"></div>
          <div class="campo" style="flex:0 1 220px; min-width:160px;"><label for="banco">Banco</label><input type="text" name="banco" id="banco" value="<?= html_escape($val('banco')) ?>" maxlength="60"></div>
          <div class="campo" style="flex:0 1 220px; min-width:160px;"><label for="agencia">Agência</label><input type="text" name="agencia" id="agencia" value="<?= html_escape($val('agencia')) ?>" maxlength="20"></div>
          <div class="campo" style="flex:0 0 150px; max-width:150px;"><label for="conta">Conta</label><input type="text" name="conta" id="conta" value="<?= html_escape($val('conta')) ?>" maxlength="30"></div>
        </div>


        <div class="rh-linha">
          <div class="campo" style="flex:0 0 190px; max-width:190px;">
            <label for="estado_civil">Estado Civil</label>
            <select name="estado_civil" id="estado_civil">
              <option value=""></option>
              <?php foreach ($estado_civil_opcoes as $ec_cod => $ec_desc): ?>
                <option value="<?= html_escape((string)$ec_cod) ?>" <?= ((string)$estado_civil_atual === (string)$ec_cod) ? 'selected' : '' ?>><?= html_escape($ec_desc) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="campo campo-rh-conjuge" style="flex:0 1 560px; min-width:340px;"><label for="conjuge">Cônjuge</label><input type="text" name="conjuge" id="conjuge" value="<?= html_escape($val('conjuge')) ?>" maxlength="100"></div>
          <div class="campo" style="flex:0 0 150px; max-width:150px;"><label for="qtde_filhos">Qtde. Filhos</label><input type="number" name="qtde_filhos" id="qtde_filhos" value="<?= html_escape($val('qtde_filhos')) ?>" style="text-align:left;"></div>
        </div>

        <div class="rh-linha">
          <div class="campo campo-rh-pai-width" style="flex:1 1 320px; min-width:220px;"><label for="pai">Pai</label><input type="text" name="pai" id="pai" value="<?= html_escape($val('pai')) ?>" maxlength="100"></div>
          <div class="campo campo-rh-pai-width" style="flex:1 1 320px; min-width:220px;"><label for="mae">Mãe</label><input type="text" name="mae" id="mae" value="<?= html_escape($val('mae')) ?>" maxlength="100"></div>
        </div>

        <div class="rh-linha">
          <div class="campo campo-rh-pai-width" style="flex:1 1 320px; min-width:220px;"><label for="endereco">Endereço</label><input type="text" name="endereco" id="endereco" value="<?= html_escape($val('endereco')) ?>" maxlength="120"></div>
          <div class="campo" style="flex:0 0 90px; max-width:90px;"><label for="numero">Número</label><input type="text" name="numero" id="numero" value="<?= html_escape($val('numero')) ?>" maxlength="20"></div>
          <div class="campo campo-rh-bairro" style="flex:0 1 300px; min-width:200px;"><label for="bairro">Bairro</label><input type="text" name="bairro" id="bairro" value="<?= html_escape($val('bairro')) ?>" maxlength="80"></div>
          <div class="campo" style="flex:0 0 120px; max-width:120px;"><label for="cep">CEP</label><input type="text" name="cep" id="cep" value="<?= html_escape($val('cep')) ?>" maxlength="9" placeholder="99999-999"></div>
        </div>

        <div class="rh-linha">
          <div class="campo" style="flex:1 1 100%; min-width:260px;"><label for="observacao">Observação</label><textarea name="observacao" id="observacao" rows="3"><?= html_escape($val('observacao')) ?></textarea></div>
        </div>
      </div>

                  <div class="aba-painel-rh" id="aba-rh-dados-funcionais">
        <div class="rh-linha">
          <div class="campo" style="flex:0 1 420px; min-width:300px;"><label for="funcao_codigo">Função / Cargo</label>
            <select name="funcao_codigo" id="funcao_codigo">
              <option value="">(sem função/cargo)</option>
              <?php foreach($funcoes as $f): ?>
                <option value="<?= (int)$f['codigo'] ?>" <?= ((string)$val('funcao_codigo')===(string)$f['codigo'])?'selected':'' ?>><?= html_escape($f['nome']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="campo" style="flex:0 1 360px; min-width:260px;"><label for="setor_codigo">Setor</label>
            <select name="setor_codigo" id="setor_codigo">
              <option value="">(sem setor)</option>
              <?php foreach($setores as $s): ?>
                <option value="<?= (int)$s['id'] ?>" <?= ((string)$val('setor_codigo')===(string)$s['id'])?'selected':'' ?>><?= html_escape($s['nome']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="campo" style="flex:0 1 180px; min-width:140px;"><label for="categoria">Categoria</label><input type="text" name="categoria" id="categoria" value="<?= html_escape($val('categoria')) ?>" maxlength="60"></div>
        </div>

        <div class="rh-linha">
          <div class="campo" style="flex:0 0 170px; max-width:170px;"><label for="admissao">Admissão</label><input type="date" name="admissao" id="admissao" value="<?= html_escape($val('admissao')) ?>"></div>
          <div class="campo" style="flex:0 0 170px; max-width:170px;"><label for="data_assinatura_carteira">Assinatura Carteira</label><input type="date" name="data_assinatura_carteira" id="data_assinatura_carteira" value="<?= html_escape($val('data_assinatura_carteira')) ?>"></div>
          <div class="campo" style="flex:0 0 170px; max-width:170px;"><label for="demissao">Demissão</label><input type="date" name="demissao" id="demissao" value="<?= html_escape($val('demissao')) ?>"></div>
        </div>

        <div class="rh-linha">
          <div class="campo" style="flex:0 0 150px; max-width:150px;"><label for="salario_carteira">Salário Carteira</label><input type="number" step="0.01" name="salario_carteira" id="salario_carteira" value="<?= html_escape($val('salario_carteira')) ?>"></div>
          <div class="campo" style="flex:0 0 140px; max-width:140px;"><label for="gratificacao">Gratificação</label><input type="number" step="0.01" name="gratificacao" id="gratificacao" value="<?= html_escape($val('gratificacao')) ?>"></div>
          <div class="campo" style="flex:0 0 140px; max-width:140px;"><label for="salario_total">Salário Total</label><input type="number" step="0.01" name="salario_total" id="salario_total" value="<?= html_escape($val('salario_total')) ?>"></div>
          <div class="campo" style="flex:0 0 130px; max-width:130px;"><label for="qtde_passagem">Qtde. Passagens</label><input type="number" step="0.01" name="qtde_passagem" id="qtde_passagem" value="<?= html_escape($val('qtde_passagem')) ?>"></div>
          <div class="campo" style="flex:0 0 140px; max-width:140px;"><label for="passcard">Valor Passcard</label><input type="number" step="0.01" name="passcard" id="passcard" value="<?= html_escape($val('passcard')) ?>"></div>
        </div>

        <div class="rh-linha">
          <div class="campo" style="flex:0 1 60%; min-width:260px;"><label for="motivo_demissao">Motivo da Demissão</label><textarea name="motivo_demissao" id="motivo_demissao" rows="2"><?= html_escape($val('motivo_demissao')) ?></textarea></div>
        </div>
      </div>
<div class="aba-painel-rh" id="aba-rh-plano-saude">
        <div class="form-grid">
          <div class="campo"><label for="plano_saude_codigo">Plano de Saúde</label>
            <select name="plano_saude_codigo" id="plano_saude_codigo">
              <option value="">(sem plano)</option>
              <?php foreach($planos_saude as $ps): ?>
                <option value="<?= (int)$ps['codigo'] ?>" <?= ((string)$val('plano_saude_codigo')===(string)$ps['codigo'])?'selected':'' ?>><?= html_escape($ps['nome']) ?><?= !empty($ps['empresa']) ? ' - ' . html_escape($ps['empresa']) : '' ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="campo"><label for="valor_plano">Valor do Plano</label><input type="number" step="0.01" name="valor_plano" id="valor_plano" value="<?= html_escape($val('valor_plano')) ?>"></div>
          <div class="campo"><label for="cota_funcionario">Cota do Funcionário</label><input type="number" step="0.01" name="cota_funcionario" id="cota_funcionario" value="<?= html_escape($val('cota_funcionario')) ?>"></div>
          <div class="campo"><label for="cota_empresa">Cota da Empresa</label><input type="number" step="0.01" name="cota_empresa" id="cota_empresa" value="<?= html_escape($val('cota_empresa')) ?>"></div>
          <div class="campo"><label for="data_adesao_plano">Data de Adesão</label><input type="date" name="data_adesao_plano" id="data_adesao_plano" value="<?= html_escape($val('data_adesao_plano')) ?>"></div>
          <div class="campo"><label for="cancelamento_plano">Data de Cancelamento</label><input type="date" name="cancelamento_plano" id="cancelamento_plano" value="<?= html_escape($val('cancelamento_plano')) ?>"></div>
        </div>
      </div>
      <div class="aba-painel-rh" id="aba-rh-dependentes">
        <div class="rh-dependente-cadastro" style="border:1px solid #cfd8e3; border-radius:6px; padding:14px; margin-bottom:14px; background:#f8fafc;">
          <h4 style="margin:0 0 12px 0;">Incluir / Editar Dependente</h4>
          <input type="hidden" id="dep_editar_id" value="">
          <div class="rh-linha">
            <div class="campo" style="flex:1 1 300px; min-width:220px;"><label for="dep_nome">Nome *</label><input type="text" id="dep_nome" value="" maxlength="120"></div>
            <div class="campo" style="flex:0 0 170px; max-width:170px;"><label for="dep_data_nascimento">Data Nascimento</label><input type="date" id="dep_data_nascimento" value=""></div>
            <div class="campo" style="flex:0 0 190px; max-width:190px;">
              <label for="dep_grau_parentesco">Parentesco</label>
              <select id="dep_grau_parentesco">
                <option value=""></option>
                <?php foreach($parentescos as $parent): ?>
                  <option value="<?= (int)$parent['codigo'] ?>"><?= html_escape($parent['descricao']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-acoes" style="margin-top:10px;">
            <button type="button" class="botao pequeno" id="btn-salvar-dependente-rh">Salvar Dependente</button>
            <button type="button" class="botao secundario pequeno" id="btn-limpar-dependente-rh">Limpar</button>
          </div>
        </div>

        <div class="tabela-wrap"><table class="tabela"><thead><tr><th>Nome</th><th>Nascimento</th><th>Parentesco</th><th class="centro" style="width:150px">Ações</th></tr></thead><tbody>
          <?php if(empty($dependentes)): ?><tr><td colspan="4" class="vazio">Nenhum dependente.</td></tr>
          <?php else: foreach($dependentes as $d): ?><tr>
            <td><?= html_escape($d['nome']) ?></td>
            <td><?= data_br($d['data_nascimento']) ?></td>
            <td><?= html_escape(isset($d['grau_parentesco_descricao']) ? $d['grau_parentesco_descricao'] : $d['grau_parentesco']) ?></td>
            <td class="centro">
              <button type="button" class="botao secundario pequeno rh-dep-editar"
                      data-id="<?= (int)$d['id'] ?>"
                      data-nome="<?= html_escape($d['nome']) ?>"
                      data-nascimento="<?= html_escape($d['data_nascimento'] ? substr($d['data_nascimento'],0,10) : '') ?>"
                      data-parentesco="<?= html_escape($d['grau_parentesco']) ?>">Editar</button>
              <button type="button" class="botao perigo pequeno rh-dep-excluir" data-id="<?= (int)$d['id'] ?>">Excluir</button>
            </td>
          </tr><?php endforeach; endif; ?>
        </tbody></table></div>
      </div>
      <div class="aba-painel-rh" id="aba-rh-ferias">
        <div class="rh-ferias-cadastro" style="border:1px solid #cfd8e3; border-radius:6px; padding:14px; margin-bottom:14px; background:#f8fafc;">
          <h4 style="margin:0 0 12px 0;">Incluir / Editar Férias</h4>
          <input type="hidden" id="ferias_editar_id" value="">
          <div class="rh-linha">
            <div class="campo" style="flex:0 0 170px; max-width:170px;"><label for="ferias_aquisitivo_inicio">Aquisitivo Início</label><input type="date" id="ferias_aquisitivo_inicio" value=""></div>
            <div class="campo" style="flex:0 0 170px; max-width:170px;"><label for="ferias_aquisitivo_fim">Aquisitivo Fim</label><input type="date" id="ferias_aquisitivo_fim" value=""></div>
            <div class="campo" style="flex:0 0 170px; max-width:170px;"><label for="ferias_concessivo_inicio">Concessivo Início</label><input type="date" id="ferias_concessivo_inicio" value=""></div>
            <div class="campo" style="flex:0 0 170px; max-width:170px;"><label for="ferias_concessivo_fim">Concessivo Fim</label><input type="date" id="ferias_concessivo_fim" value=""></div>
          </div>
          <div class="rh-linha">
            <div class="campo" style="flex:0 0 170px; max-width:170px;"><label for="ferias_inicio">Início</label><input type="date" id="ferias_inicio" value=""></div>
            <div class="campo" style="flex:0 0 170px; max-width:170px;"><label for="ferias_fim">Fim</label><input type="date" id="ferias_fim" value=""></div>
            <div class="campo" style="flex:0 0 110px; max-width:110px;"><label for="ferias_dias">Dias</label><input type="number" id="ferias_dias" value=""></div>
          </div>
          <div class="form-acoes" style="margin-top:10px;">
            <button type="button" class="botao pequeno" id="btn-salvar-ferias">Salvar Férias</button>
            <button type="button" class="botao secundario pequeno" id="btn-limpar-ferias">Limpar</button>
          </div>
        </div>

        <div class="tabela-wrap"><table class="tabela"><thead><tr><th>Início</th><th>Fim</th><th>Dias</th><th>Aquisitivo</th><th>Concessivo</th><th class="centro" style="width:150px">Ações</th></tr></thead><tbody>
          <?php if(empty($ferias)): ?><tr><td colspan="6" class="vazio">Nenhum registro de férias.</td></tr>
          <?php else: foreach($ferias as $f): ?><tr>
            <td><?= data_br($f['inicio']) ?></td>
            <td><?= data_br($f['fim']) ?></td>
            <td><?= html_escape($f['dias']) ?></td>
            <td><?= data_br($f['aquisitivo_inicio']) ?> a <?= data_br($f['aquisitivo_fim']) ?></td>
            <td><?= data_br($f['concessivo_inicio']) ?> a <?= data_br($f['concessivo_fim']) ?></td>
            <td class="centro">
              <button type="button" class="botao secundario pequeno rh-ferias-editar"
                      data-id="<?= (int)$f['id'] ?>"
                      data-aquisitivo-inicio="<?= html_escape($f['aquisitivo_inicio'] ? substr($f['aquisitivo_inicio'],0,10) : '') ?>"
                      data-aquisitivo-fim="<?= html_escape($f['aquisitivo_fim'] ? substr($f['aquisitivo_fim'],0,10) : '') ?>"
                      data-concessivo-inicio="<?= html_escape($f['concessivo_inicio'] ? substr($f['concessivo_inicio'],0,10) : '') ?>"
                      data-concessivo-fim="<?= html_escape($f['concessivo_fim'] ? substr($f['concessivo_fim'],0,10) : '') ?>"
                      data-inicio="<?= html_escape($f['inicio'] ? substr($f['inicio'],0,10) : '') ?>"
                      data-fim="<?= html_escape($f['fim'] ? substr($f['fim'],0,10) : '') ?>"
                      data-dias="<?= html_escape($f['dias']) ?>">Editar</button>
              <button type="button" class="botao perigo pequeno rh-ferias-excluir" data-id="<?= (int)$f['id'] ?>">Excluir</button>
            </td>
          </tr><?php endforeach; endif; ?>
        </tbody></table></div>
      </div>
      <div class="aba-painel-rh" id="aba-rh-atestados">
        <div class="rh-atestados-cadastro" style="border:1px solid #cfd8e3; border-radius:6px; padding:14px; margin-bottom:14px; background:#f8fafc;">
          <h4 style="margin:0 0 12px 0;">Incluir / Editar Atestados</h4>
          <input type="hidden" id="atestado_editar_id" value="">
          <div class="rh-linha">
            <div class="campo" style="flex:0 0 170px; max-width:170px;"><label for="atestado_data_atestado">Data</label><input type="date" id="atestado_data_atestado" value=""></div>
            <div class="campo" style="flex:0 0 170px; max-width:170px;"><label for="atestado_inicio">Início</label><input type="date" id="atestado_inicio" value=""></div>
            <div class="campo" style="flex:0 0 170px; max-width:170px;"><label for="atestado_fim">Fim</label><input type="date" id="atestado_fim" value=""></div>
            <div class="campo" style="flex:0 0 110px; max-width:110px;"><label for="atestado_dias">Dias</label><input type="number" id="atestado_dias" value=""></div>
          </div>
          <div class="form-acoes" style="margin-top:10px;">
            <button type="button" class="botao pequeno" id="btn-salvar-atestado">Salvar Atestados</button>
            <button type="button" class="botao secundario pequeno" id="btn-limpar-atestado">Limpar</button>
          </div>
        </div>

        <div class="tabela-wrap"><table class="tabela"><thead><tr><th>Data</th><th>Início</th><th>Fim</th><th>Dias</th><th class="centro" style="width:150px">Ações</th></tr></thead><tbody>
          <?php if(empty($atestados)): ?><tr><td colspan="5" class="vazio">Nenhum atestado.</td></tr>
          <?php else: foreach($atestados as $a): ?><tr>
            <td><?= data_br($a['data_atestado']) ?></td>
            <td><?= data_br($a['inicio']) ?></td>
            <td><?= data_br($a['fim']) ?></td>
            <td><?= html_escape($a['dias']) ?></td>
            <td class="centro">
              <button type="button" class="botao secundario pequeno rh-atestado-editar"
                      data-id="<?= (int)$a['id'] ?>"
                      data-data-atestado="<?= html_escape($a['data_atestado'] ? substr($a['data_atestado'],0,10) : '') ?>"
                      data-inicio="<?= html_escape($a['inicio'] ? substr($a['inicio'],0,10) : '') ?>"
                      data-fim="<?= html_escape($a['fim'] ? substr($a['fim'],0,10) : '') ?>"
                      data-dias="<?= html_escape($a['dias']) ?>">Editar</button>
              <button type="button" class="botao perigo pequeno rh-atestado-excluir" data-id="<?= (int)$a['id'] ?>">Excluir</button>
            </td>
          </tr><?php endforeach; endif; ?>
        </tbody></table></div>
      </div>
<div class="form-acoes" style="margin-top:16px;">
        <button type="submit" class="botao">Salvar Alterações</button>
        <a class="botao secundario" href="<?= site_url('recursos_humanos/funcionarios') ?>">Retornar à Pesquisa de Funcionários</a>
      </div>

    <?= form_close() ?>
  </div>
</div>

<?= form_open('recursos_humanos/dependente_salvar', array('id'=>'form-dependente-rh')) ?>
    <input type="hidden" name="id" id="dep_ext_id" value="">
    <input type="hidden" name="funcionario_codigo" value="<?= (int)$r['codigo'] ?>">
    <input type="hidden" name="nome" id="dep_ext_nome" value="">
    <input type="hidden" name="data_nascimento" id="dep_ext_data_nascimento" value="">
    <input type="hidden" name="grau_parentesco" id="dep_ext_grau_parentesco" value="">
<?= form_close() ?>

<?= form_open('recursos_humanos/dependente_excluir', array('id'=>'form-dependente-excluir')) ?>
    <input type="hidden" name="id" id="dep_excluir_id" value="">
    <input type="hidden" name="funcionario_codigo" value="<?= (int)$r['codigo'] ?>">
<?= form_close() ?>

<div class="modal-confirmacao" id="modal-confirmar-dependente" role="dialog" aria-modal="true" aria-labelledby="modal-confirmar-dependente-titulo">
    <div class="modal-confirmacao-caixa">
        <h4 id="modal-confirmar-dependente-titulo">Confirmação</h4>
        <p id="modal-confirmar-dependente-msg" style="margin:10px 0 24px; font-size:14px; color:#2a3a55;">Confirma Gravação do dependente</p>
        <div class="modal-confirmacao-acoes" style="justify-content:center;">
            <button type="button" class="botao pequeno" id="modal-confirmar-dependente-sim">Sim</button>
            <button type="button" class="botao secundario pequeno" id="modal-confirmar-dependente-nao">Não</button>
        </div>
    </div>
</div>

<div class="modal-confirmacao" id="modal-excluir-dependente" role="dialog" aria-modal="true" aria-labelledby="modal-excluir-dependente-titulo">
    <div class="modal-confirmacao-caixa">
        <h4 id="modal-excluir-dependente-titulo">Confirmação</h4>
        <p style="margin:10px 0 24px; font-size:14px; color:#2a3a55;">Confirma Exclusão do dependente?</p>
        <div class="modal-confirmacao-acoes" style="justify-content:center;">
            <button type="button" class="botao perigo pequeno" id="modal-excluir-dependente-sim">Sim</button>
            <button type="button" class="botao secundario pequeno" id="modal-excluir-dependente-nao">Não</button>
        </div>
    </div>
</div>

<?= form_open('recursos_humanos/ferias_salvar', array('id'=>'form-ferias-rh')) ?>
    <input type="hidden" name="id" id="ferias_ext_id" value="">
    <input type="hidden" name="funcionario_codigo" value="<?= (int)$r['codigo'] ?>">
    <input type="hidden" name="aquisitivo_inicio" id="ferias_ext_aquisitivo_inicio" value="">
    <input type="hidden" name="aquisitivo_fim" id="ferias_ext_aquisitivo_fim" value="">
    <input type="hidden" name="concessivo_inicio" id="ferias_ext_concessivo_inicio" value="">
    <input type="hidden" name="concessivo_fim" id="ferias_ext_concessivo_fim" value="">
    <input type="hidden" name="inicio" id="ferias_ext_inicio" value="">
    <input type="hidden" name="fim" id="ferias_ext_fim" value="">
    <input type="hidden" name="dias" id="ferias_ext_dias" value="">
<?= form_close() ?>

<?= form_open('recursos_humanos/ferias_excluir', array('id'=>'form-ferias-excluir')) ?>
    <input type="hidden" name="id" id="ferias_excluir_id" value="">
    <input type="hidden" name="funcionario_codigo" value="<?= (int)$r['codigo'] ?>">
<?= form_close() ?>

<div class="modal-confirmacao" id="modal-confirmar-ferias" role="dialog" aria-modal="true" aria-labelledby="modal-confirmar-ferias-titulo">
    <div class="modal-confirmacao-caixa">
        <h4 id="modal-confirmar-ferias-titulo">Confirmação</h4>
        <p id="modal-confirmar-ferias-msg" style="margin:10px 0 24px; font-size:14px; color:#2a3a55;">Confirma Gravação das Férias</p>
        <div class="modal-confirmacao-acoes" style="justify-content:center;">
            <button type="button" class="botao pequeno" id="modal-confirmar-ferias-sim">Sim</button>
            <button type="button" class="botao secundario pequeno" id="modal-confirmar-ferias-nao">Não</button>
        </div>
    </div>
</div>

<div class="modal-confirmacao" id="modal-excluir-ferias" role="dialog" aria-modal="true" aria-labelledby="modal-excluir-ferias-titulo">
    <div class="modal-confirmacao-caixa">
        <h4 id="modal-excluir-ferias-titulo">Confirmação</h4>
        <p style="margin:10px 0 24px; font-size:14px; color:#2a3a55;">Confirma Exclusão das Férias?</p>
        <div class="modal-confirmacao-acoes" style="justify-content:center;">
            <button type="button" class="botao perigo pequeno" id="modal-excluir-ferias-sim">Sim</button>
            <button type="button" class="botao secundario pequeno" id="modal-excluir-ferias-nao">Não</button>
        </div>
    </div>
</div>

<?= form_open('recursos_humanos/atestados_salvar', array('id'=>'form-atestados-rh')) ?>
    <input type="hidden" name="id" id="atestado_ext_id" value="">
    <input type="hidden" name="funcionario_codigo" value="<?= (int)$r['codigo'] ?>">
    <input type="hidden" name="data_atestado" id="atestado_ext_data_atestado" value="">
    <input type="hidden" name="inicio" id="atestado_ext_inicio" value="">
    <input type="hidden" name="fim" id="atestado_ext_fim" value="">
    <input type="hidden" name="dias" id="atestado_ext_dias" value="">
<?= form_close() ?>

<?= form_open('recursos_humanos/atestados_excluir', array('id'=>'form-atestados-excluir')) ?>
    <input type="hidden" name="id" id="atestado_excluir_id" value="">
    <input type="hidden" name="funcionario_codigo" value="<?= (int)$r['codigo'] ?>">
<?= form_close() ?>

<div class="modal-confirmacao" id="modal-confirmar-atestado" role="dialog" aria-modal="true" aria-labelledby="modal-confirmar-atestado-titulo">
    <div class="modal-confirmacao-caixa">
        <h4 id="modal-confirmar-atestado-titulo">Confirmação</h4>
        <p id="modal-confirmar-atestado-msg" style="margin:10px 0 24px; font-size:14px; color:#2a3a55;">Confirma Gravação do Atestado</p>
        <div class="modal-confirmacao-acoes" style="justify-content:center;">
            <button type="button" class="botao pequeno" id="modal-confirmar-atestado-sim">Sim</button>
            <button type="button" class="botao secundario pequeno" id="modal-confirmar-atestado-nao">Não</button>
        </div>
    </div>
</div>

<div class="modal-confirmacao" id="modal-excluir-atestado" role="dialog" aria-modal="true" aria-labelledby="modal-excluir-atestado-titulo">
    <div class="modal-confirmacao-caixa">
        <h4 id="modal-excluir-atestado-titulo">Confirmação</h4>
        <p style="margin:10px 0 24px; font-size:14px; color:#2a3a55;">Confirma Exclusão do Atestado?</p>
        <div class="modal-confirmacao-acoes" style="justify-content:center;">
            <button type="button" class="botao perigo pequeno" id="modal-excluir-atestado-sim">Sim</button>
            <button type="button" class="botao secundario pequeno" id="modal-excluir-atestado-nao">Não</button>
        </div>
    </div>
</div>

<div class="modal-confirmacao" id="modal-confirmar-funcionario" role="dialog" aria-modal="true" aria-labelledby="modal-confirmar-funcionario-titulo">
    <div class="modal-confirmacao-caixa">
        <h4 id="modal-confirmar-funcionario-titulo">Confirmação</h4>
        <p style="margin:10px 0 24px; font-size:14px; color:#2a3a55;">Confirma gravação das alterações?</p>
        <div class="modal-confirmacao-acoes" style="justify-content:center;">
            <button type="button" class="botao pequeno" id="modal-confirmar-funcionario-sim">Sim</button>
            <button type="button" class="botao secundario pequeno" id="modal-confirmar-funcionario-nao">Não</button>
        </div>
    </div>
</div>

<script>
(function(){
  // Confirmação de gravação
  var formSalvar = document.getElementById('form-funcionario-rh');
  var modalSalvar = document.getElementById('modal-confirmar-funcionario');
  var simSalvar = document.getElementById('modal-confirmar-funcionario-sim');
  var naoSalvar = document.getElementById('modal-confirmar-funcionario-nao');
  if (formSalvar && modalSalvar && simSalvar && naoSalvar) {
    function fecharSalvar(){ modalSalvar.classList.remove('visivel'); }
    formSalvar.addEventListener('submit', function(ev){
      ev.preventDefault();
      modalSalvar.classList.add('visivel');
      naoSalvar.focus();
    });
    simSalvar.addEventListener('click', function(){ fecharSalvar(); formSalvar.submit(); });
    naoSalvar.addEventListener('click', fecharSalvar);
    modalSalvar.addEventListener('click', function(ev){ if (ev.target === modalSalvar) { fecharSalvar(); } });
    document.addEventListener('keydown', function(ev){ if (ev.key === 'Escape' && modalSalvar.classList.contains('visivel')) { fecharSalvar(); } });
  }
})();

(function(){
  var barra = document.getElementById('abas-rh-func');
  if (!barra) return;
  var abas = barra.querySelectorAll('.aba');
  var paineis = document.querySelectorAll('.aba-painel-rh');
  function ativar(id){
    Array.prototype.forEach.call(abas, function(b){ b.classList.toggle('ativa', b.getAttribute('data-aba')===id); });
    Array.prototype.forEach.call(paineis, function(p){ p.classList.toggle('ativa', p.id===id); });
  }
  Array.prototype.forEach.call(abas, function(b){
    b.addEventListener('click', function(){ ativar(b.getAttribute('data-aba')); });
  });

  if (window.location.hash === '#aba-rh-dependentes') { ativar('aba-rh-dependentes'); }

  var cep = document.getElementById('cep');
  if (cep) {
    var maskCep = function(){
      var v = (cep.value || '').replace(/\D/g,'').slice(0,8);
      cep.value = v.length > 5 ? v.slice(0,5) + '-' + v.slice(5) : v;
    };
    cep.addEventListener('input', maskCep);
    maskCep();
  }
})();
</script>


<script>
(function(){
  var depId = document.getElementById('dep_editar_id');
  var depNome = document.getElementById('dep_nome');
  var depNascimento = document.getElementById('dep_data_nascimento');
  var depParentesco = document.getElementById('dep_grau_parentesco');
  var btnSalvarDep = document.getElementById('btn-salvar-dependente-rh');
  var btnLimparDep = document.getElementById('btn-limpar-dependente-rh');
  var formDep = document.getElementById('form-dependente-rh');
  var formDepExcluir = document.getElementById('form-dependente-excluir');
  var modalDep = document.getElementById('modal-confirmar-dependente');
  var modalDepSim = document.getElementById('modal-confirmar-dependente-sim');
  var modalDepNao = document.getElementById('modal-confirmar-dependente-nao');
  var modalDepMsg = document.getElementById('modal-confirmar-dependente-msg');
  var modalExcluirDep = document.getElementById('modal-excluir-dependente');
  var modalExcluirDepSim = document.getElementById('modal-excluir-dependente-sim');
  var modalExcluirDepNao = document.getElementById('modal-excluir-dependente-nao');

  function abaDependentes(){
    var b = document.querySelector('[data-aba="aba-rh-dependentes"]');
    if (b) { b.click(); }
  }
  function limparDependente(){
    if (depId) { depId.value = ''; }
    if (depNome) { depNome.value = ''; }
    if (depNascimento) { depNascimento.value = ''; }
    if (depParentesco) { depParentesco.value = ''; }
    if (btnSalvarDep) { btnSalvarDep.textContent = 'Salvar Dependente'; }
  }
  function fecharModalDep(){ if (modalDep) { modalDep.classList.remove('visivel'); } }
  function fecharModalExcluirDep(){ if (modalExcluirDep) { modalExcluirDep.classList.remove('visivel'); } }

  if (btnLimparDep) { btnLimparDep.addEventListener('click', limparDependente); }

  if (btnSalvarDep) {
    btnSalvarDep.addEventListener('click', function(){
      var nome = depNome ? depNome.value.trim() : '';
      if (nome === '') { alert('Informe o nome do dependente.'); return; }
      var editando = depId && depId.value !== '';
      document.getElementById('dep_ext_id').value = editando ? depId.value : '';
      document.getElementById('dep_ext_nome').value = nome;
      document.getElementById('dep_ext_data_nascimento').value = depNascimento ? depNascimento.value : '';
      document.getElementById('dep_ext_grau_parentesco').value = depParentesco ? depParentesco.value : '';
      if (modalDepMsg) { modalDepMsg.textContent = editando ? 'Confirma Alteração do dependente' : 'Confirma Gravação do dependente'; }
      if (modalDep) { modalDep.classList.add('visivel'); }
      if (modalDepNao) { modalDepNao.focus(); }
    });
  }

  if (modalDepSim) {
    modalDepSim.addEventListener('click', function(){ fecharModalDep(); if (formDep) { formDep.submit(); } });
  }
  if (modalDepNao) { modalDepNao.addEventListener('click', fecharModalDep); }
  if (modalDep) { modalDep.addEventListener('click', function(ev){ if (ev.target === modalDep) { fecharModalDep(); } }); }

  Array.prototype.forEach.call(document.querySelectorAll('.rh-dep-editar'), function(btn){
    btn.addEventListener('click', function(){
      if (depId) { depId.value = btn.getAttribute('data-id') || ''; }
      if (depNome) { depNome.value = btn.getAttribute('data-nome') || ''; }
      if (depNascimento) { depNascimento.value = btn.getAttribute('data-nascimento') || ''; }
      if (depParentesco) { depParentesco.value = btn.getAttribute('data-parentesco') || ''; }
      if (btnSalvarDep) { btnSalvarDep.textContent = 'Alterar Dependente'; }
      abaDependentes();
      if (depNome) { depNome.focus(); }
    });
  });

  Array.prototype.forEach.call(document.querySelectorAll('.rh-dep-excluir'), function(btn){
    btn.addEventListener('click', function(){
      var id = btn.getAttribute('data-id') || '';
      document.getElementById('dep_excluir_id').value = id;
      if (modalExcluirDep) { modalExcluirDep.classList.add('visivel'); }
      if (modalExcluirDepNao) { modalExcluirDepNao.focus(); }
    });
  });

  if (modalExcluirDepSim) {
    modalExcluirDepSim.addEventListener('click', function(){ fecharModalExcluirDep(); if (formDepExcluir) { formDepExcluir.submit(); } });
  }
  if (modalExcluirDepNao) { modalExcluirDepNao.addEventListener('click', fecharModalExcluirDep); }
  if (modalExcluirDep) { modalExcluirDep.addEventListener('click', function(ev){ if (ev.target === modalExcluirDep) { fecharModalExcluirDep(); } }); }

  document.addEventListener('keydown', function(ev){
    if (ev.key === 'Escape') { fecharModalDep(); fecharModalExcluirDep(); }
  });
})();
</script>

<script>
(function(){
  var feriasId = document.getElementById('ferias_editar_id');
  var btnSalvarFerias = document.getElementById('btn-salvar-ferias');
  var btnLimparFerias = document.getElementById('btn-limpar-ferias');
  var formFerias = document.getElementById('form-ferias-rh');
  var formFeriasExcluir = document.getElementById('form-ferias-excluir');
  var modalFerias = document.getElementById('modal-confirmar-ferias');
  var modalFeriasSim = document.getElementById('modal-confirmar-ferias-sim');
  var modalFeriasNao = document.getElementById('modal-confirmar-ferias-nao');
  var modalFeriasMsg = document.getElementById('modal-confirmar-ferias-msg');
  var modalExcluirFerias = document.getElementById('modal-excluir-ferias');
  var modalExcluirFeriasSim = document.getElementById('modal-excluir-ferias-sim');
  var modalExcluirFeriasNao = document.getElementById('modal-excluir-ferias-nao');

  function val(id){ var el=document.getElementById(id); return el ? el.value : ''; }
  function set(id,v){ var el=document.getElementById(id); if(el){ el.value = v || ''; } }
  function fecharModalFerias(){ if(modalFerias){ modalFerias.classList.remove('visivel'); } }
  function fecharModalExcluirFerias(){ if(modalExcluirFerias){ modalExcluirFerias.classList.remove('visivel'); } }
  function limparFerias(){
    set('ferias_editar_id','');
    set('ferias_aquisitivo_inicio',''); set('ferias_aquisitivo_fim','');
    set('ferias_concessivo_inicio',''); set('ferias_concessivo_fim','');
    set('ferias_inicio',''); set('ferias_fim',''); set('ferias_dias','');
    if(btnSalvarFerias){ btnSalvarFerias.textContent='Salvar Férias'; }
  }

  if(btnLimparFerias){ btnLimparFerias.addEventListener('click', limparFerias); }

  if(btnSalvarFerias){
    btnSalvarFerias.addEventListener('click', function(){
      var editando = feriasId && feriasId.value !== '';
      set('ferias_ext_id', editando ? feriasId.value : '');
      set('ferias_ext_aquisitivo_inicio', val('ferias_aquisitivo_inicio'));
      set('ferias_ext_aquisitivo_fim', val('ferias_aquisitivo_fim'));
      set('ferias_ext_concessivo_inicio', val('ferias_concessivo_inicio'));
      set('ferias_ext_concessivo_fim', val('ferias_concessivo_fim'));
      set('ferias_ext_inicio', val('ferias_inicio'));
      set('ferias_ext_fim', val('ferias_fim'));
      set('ferias_ext_dias', val('ferias_dias'));
      if(modalFeriasMsg){ modalFeriasMsg.textContent = editando ? 'Confirma Alteração das Férias' : 'Confirma Gravação das Férias'; }
      if(modalFerias){ modalFerias.classList.add('visivel'); }
      if(modalFeriasNao){ modalFeriasNao.focus(); }
    });
  }

  if(modalFeriasSim){ modalFeriasSim.addEventListener('click', function(){ fecharModalFerias(); if(formFerias){ formFerias.submit(); } }); }
  if(modalFeriasNao){ modalFeriasNao.addEventListener('click', fecharModalFerias); }
  if(modalFerias){ modalFerias.addEventListener('click', function(ev){ if(ev.target===modalFerias){ fecharModalFerias(); } }); }

  Array.prototype.forEach.call(document.querySelectorAll('.rh-ferias-editar'), function(btn){
    btn.addEventListener('click', function(){
      set('ferias_editar_id', btn.getAttribute('data-id') || '');
      set('ferias_aquisitivo_inicio', btn.getAttribute('data-aquisitivo-inicio') || '');
      set('ferias_aquisitivo_fim', btn.getAttribute('data-aquisitivo-fim') || '');
      set('ferias_concessivo_inicio', btn.getAttribute('data-concessivo-inicio') || '');
      set('ferias_concessivo_fim', btn.getAttribute('data-concessivo-fim') || '');
      set('ferias_inicio', btn.getAttribute('data-inicio') || '');
      set('ferias_fim', btn.getAttribute('data-fim') || '');
      set('ferias_dias', btn.getAttribute('data-dias') || '');
      if(btnSalvarFerias){ btnSalvarFerias.textContent='Alterar Férias'; }
      document.querySelector('[data-aba="aba-rh-ferias"]')?.click();
    });
  });

  Array.prototype.forEach.call(document.querySelectorAll('.rh-ferias-excluir'), function(btn){
    btn.addEventListener('click', function(){
      set('ferias_excluir_id', btn.getAttribute('data-id') || '');
      if(modalExcluirFerias){ modalExcluirFerias.classList.add('visivel'); }
      if(modalExcluirFeriasNao){ modalExcluirFeriasNao.focus(); }
    });
  });

  if(modalExcluirFeriasSim){ modalExcluirFeriasSim.addEventListener('click', function(){ fecharModalExcluirFerias(); if(formFeriasExcluir){ formFeriasExcluir.submit(); } }); }
  if(modalExcluirFeriasNao){ modalExcluirFeriasNao.addEventListener('click', fecharModalExcluirFerias); }
  if(modalExcluirFerias){ modalExcluirFerias.addEventListener('click', function(ev){ if(ev.target===modalExcluirFerias){ fecharModalExcluirFerias(); } }); }

  document.addEventListener('keydown', function(ev){ if(ev.key==='Escape'){ fecharModalFerias(); fecharModalExcluirFerias(); } });
  if(window.location.hash === '#aba-rh-ferias'){ document.querySelector('[data-aba="aba-rh-ferias"]')?.click(); }
})();
</script>

<script>
(function(){
  var atestadoId = document.getElementById('atestado_editar_id');
  var btnSalvarAtestado = document.getElementById('btn-salvar-atestado');
  var btnLimparAtestado = document.getElementById('btn-limpar-atestado');
  var formAtestado = document.getElementById('form-atestados-rh');
  var formAtestadoExcluir = document.getElementById('form-atestados-excluir');
  var modalAtestado = document.getElementById('modal-confirmar-atestado');
  var modalAtestadoSim = document.getElementById('modal-confirmar-atestado-sim');
  var modalAtestadoNao = document.getElementById('modal-confirmar-atestado-nao');
  var modalAtestadoMsg = document.getElementById('modal-confirmar-atestado-msg');
  var modalExcluirAtestado = document.getElementById('modal-excluir-atestado');
  var modalExcluirAtestadoSim = document.getElementById('modal-excluir-atestado-sim');
  var modalExcluirAtestadoNao = document.getElementById('modal-excluir-atestado-nao');

  function val(id){ var el=document.getElementById(id); return el ? el.value : ''; }
  function set(id,v){ var el=document.getElementById(id); if(el){ el.value = v || ''; } }
  function fecharModalAtestado(){ if(modalAtestado){ modalAtestado.classList.remove('visivel'); } }
  function fecharModalExcluirAtestado(){ if(modalExcluirAtestado){ modalExcluirAtestado.classList.remove('visivel'); } }
  function limparAtestado(){
    set('atestado_editar_id','');
    set('atestado_data_atestado',''); set('atestado_inicio',''); set('atestado_fim',''); set('atestado_dias','');
    if(btnSalvarAtestado){ btnSalvarAtestado.textContent='Salvar Atestados'; }
  }

  if(btnLimparAtestado){ btnLimparAtestado.addEventListener('click', limparAtestado); }

  if(btnSalvarAtestado){
    btnSalvarAtestado.addEventListener('click', function(){
      var editando = atestadoId && atestadoId.value !== '';
      set('atestado_ext_id', editando ? atestadoId.value : '');
      set('atestado_ext_data_atestado', val('atestado_data_atestado'));
      set('atestado_ext_inicio', val('atestado_inicio'));
      set('atestado_ext_fim', val('atestado_fim'));
      set('atestado_ext_dias', val('atestado_dias'));
      if(modalAtestadoMsg){ modalAtestadoMsg.textContent = editando ? 'Confirma Alteração do Atestado' : 'Confirma Gravação do Atestado'; }
      if(modalAtestado){ modalAtestado.classList.add('visivel'); }
      if(modalAtestadoNao){ modalAtestadoNao.focus(); }
    });
  }

  if(modalAtestadoSim){ modalAtestadoSim.addEventListener('click', function(){ fecharModalAtestado(); if(formAtestado){ formAtestado.submit(); } }); }
  if(modalAtestadoNao){ modalAtestadoNao.addEventListener('click', fecharModalAtestado); }
  if(modalAtestado){ modalAtestado.addEventListener('click', function(ev){ if(ev.target===modalAtestado){ fecharModalAtestado(); } }); }

  Array.prototype.forEach.call(document.querySelectorAll('.rh-atestado-editar'), function(btn){
    btn.addEventListener('click', function(){
      set('atestado_editar_id', btn.getAttribute('data-id') || '');
      set('atestado_data_atestado', btn.getAttribute('data-data-atestado') || '');
      set('atestado_inicio', btn.getAttribute('data-inicio') || '');
      set('atestado_fim', btn.getAttribute('data-fim') || '');
      set('atestado_dias', btn.getAttribute('data-dias') || '');
      if(btnSalvarAtestado){ btnSalvarAtestado.textContent='Alterar Atestados'; }
      document.querySelector('[data-aba="aba-rh-atestados"]')?.click();
    });
  });

  Array.prototype.forEach.call(document.querySelectorAll('.rh-atestado-excluir'), function(btn){
    btn.addEventListener('click', function(){
      set('atestado_excluir_id', btn.getAttribute('data-id') || '');
      if(modalExcluirAtestado){ modalExcluirAtestado.classList.add('visivel'); }
      if(modalExcluirAtestadoNao){ modalExcluirAtestadoNao.focus(); }
    });
  });

  if(modalExcluirAtestadoSim){ modalExcluirAtestadoSim.addEventListener('click', function(){ fecharModalExcluirAtestado(); if(formAtestadoExcluir){ formAtestadoExcluir.submit(); } }); }
  if(modalExcluirAtestadoNao){ modalExcluirAtestadoNao.addEventListener('click', fecharModalExcluirAtestado); }
  if(modalExcluirAtestado){ modalExcluirAtestado.addEventListener('click', function(ev){ if(ev.target===modalExcluirAtestado){ fecharModalExcluirAtestado(); } }); }

  document.addEventListener('keydown', function(ev){ if(ev.key==='Escape'){ fecharModalAtestado(); fecharModalExcluirAtestado(); } });
  if(window.location.hash === '#aba-rh-atestados'){ document.querySelector('[data-aba="aba-rh-atestados"]')?.click(); }
})();
</script>