<div class="painel">
  <div class="painel-cabecalho"><h3>Plano de Saúde</h3></div>
  <div class="painel-corpo"><p class="ajuda" style="margin-top:0">Planos importados do Access e funcionários com indicação de plano de saúde.</p></div>
  <div class="tabela-wrap"><table class="tabela"><thead><tr><th>Cód.</th><th>Empresa</th><th>Plano</th><th>Valor</th><th>Vencimento</th><th>Cota Func.</th><th>Cota Emp.</th></tr></thead><tbody>
    <?php if(empty($planos)): ?><tr><td colspan="7" class="vazio">Nenhum plano cadastrado (dados do Access vazios).</td></tr>
    <?php else: foreach($planos as $p): ?><tr><td><?= (int)$p['codigo'] ?></td><td><?= html_escape($p['empresa']) ?></td><td><?= html_escape($p['nome']) ?></td><td><?= number_format((float)$p['valor'],2,',','.') ?></td><td><?= data_br($p['vencimento']) ?></td><td><?= number_format((float)$p['cota_funcionario'],2,',','.') ?></td><td><?= number_format((float)$p['cota_empresa'],2,',','.') ?></td></tr><?php endforeach; endif; ?>
  </tbody></table></div>
</div>

<div class="painel" style="margin-top:16px;">
  <div class="painel-cabecalho"><h3>Funcionários (Plano de Saúde)</h3></div>
  <div class="tabela-wrap"><table class="tabela"><thead><tr><th>Cód.</th><th>Funcionário</th><th>Plano</th><th>Adesão</th><th>Cancelamento</th></tr></thead><tbody>
    <?php $tem=false; foreach($funcionarios as $f): if(empty($f['plano_saude']) || $f['plano_saude']==='f') continue; $tem=true; ?>
      <tr><td><?= (int)$f['codigo'] ?></td><td><?= html_escape($f['nome']) ?></td><td><span class="badge ok">Sim</span></td><td>-</td><td>-</td></tr>
    <?php endforeach; if(!$tem): ?><tr><td colspan="5" class="vazio">Nenhum funcionário com plano de saúde marcado (ou dados não informados).</td></tr><?php endif; ?>
  </tbody></table></div>
</div>
