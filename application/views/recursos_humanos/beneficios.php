<?php $func=isset($filtros['funcionario_codigo'])?$filtros['funcionario_codigo']:''; ?>
<div class="painel">
  <div class="painel-cabecalho"><h3>Benefícios</h3></div>
  <div class="painel-corpo">
    <p class="ajuda" style="margin-top:0">Catálogo de benefícios importado do Access e vínculos por funcionário.</p>
    <form method="get" action="<?= site_url('recursos_humanos/beneficios') ?>" id="form-rh-ben">
      <div class="filtros" style="flex-wrap:wrap; gap:10px 22px; align-items:flex-end;">
        <div class="campo" style="min-width:260px;flex:0 1 360px;"><label style="display:block;margin-bottom:4px;">Funcionário</label>
          <select name="funcionario_codigo" id="ben_func" style="min-width:0;width:100%;"><option value="">Todos</option><?php foreach($funcionarios as $f): ?><option value="<?= (int)$f['codigo'] ?>" <?= ((string)$func===(string)$f['codigo'])?'selected':'' ?>><?= html_escape($f['nome']) ?></option><?php endforeach; ?></select>
        </div>
        <div style="display:flex;gap:8px;align-items:flex-end;"><button type="submit" class="botao">Pesquisar</button><button type="button" class="botao secundario" id="btn-limpar-ben">Limpar</button></div>
      </div>
    </form>
    <script>(function(){var b=document.getElementById('btn-limpar-ben'); if(!b)return; b.onclick=function(){document.getElementById('ben_func').value=''; document.getElementById('form-rh-ben').submit();};})();</script>
  </div>
  <div class="tabela-wrap"><table class="tabela"><thead><tr><th>Cód.</th><th>Tipo</th><th>Benefício</th><th>Valor</th><th>% Desc.</th></tr></thead><tbody>
    <?php if(empty($catalogo)): ?><tr><td colspan="5" class="vazio">Nenhum benefício cadastrado no catálogo (dados do Access vazios).</td></tr>
    <?php else: foreach($catalogo as $b): ?><tr><td><?= (int)$b['codigo'] ?></td><td><?= html_escape($b['tipo']) ?></td><td><?= html_escape($b['nome']) ?></td><td><?= number_format((float)$b['valor'],2,',','.') ?></td><td><?= number_format((float)$b['percentual_desc'],2,',','.') ?></td></tr><?php endforeach; endif; ?>
  </tbody></table></div>
</div>

<div class="painel" style="margin-top:16px;">
  <div class="painel-cabecalho"><h3>Benefícios por Funcionário</h3></div>
  <div class="tabela-wrap"><table class="tabela"><thead><tr><th>Funcionário</th><th>Benefício</th><th>Tipo</th><th>Qtde</th><th>Adesão</th></tr></thead><tbody>
    <?php if(empty($registros)): ?><tr><td colspan="5" class="vazio">Nenhum vínculo de benefício encontrado.</td></tr>
    <?php else: foreach($registros as $r): ?><tr><td><?= html_escape($r['funcionario_nome']) ?></td><td><?= html_escape($r['beneficio_nome']?$r['beneficio_nome']:$r['beneficio_codigo']) ?></td><td><?= html_escape($r['beneficio_tipo']) ?></td><td><?= html_escape($r['qtde']) ?></td><td><?= data_br($r['data_adesao']) ?></td></tr><?php endforeach; endif; ?>
  </tbody></table></div>
  <?php $this->load->view('layouts/paginacao', array('pag'=>$pag,'base'=>site_url('recursos_humanos/beneficios'),'extra'=>array_filter(array('funcionario_codigo'=>$func)))); ?>
</div>
