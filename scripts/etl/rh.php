<?php
/**
 * BIOSTECH - ETL Recursos Humanos (Access -> PostgreSQL).
 * Lê scripts/etl/dados/rh_*.json (exportados do Access) e carrega tabelas RH.
 * Uso: php scripts/etl/rh.php
 */
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
date_default_timezone_set('America/Fortaleza');

$host   = getenv('DB_HOST') ?: 'sedsrvpostdesv.seduc.ce.gov.br';
$port   = getenv('DB_PORT') ?: '5432';
$name   = getenv('DB_NAME') ?: 'desenvolvimento';
$user   = getenv('DB_USER') ?: 'matgrafico';
$pass   = getenv('DB_PASS') ?: 'matgrafico';
$schema = getenv('DB_SCHEMA') ?: 'material_grafico';
$dados  = __DIR__ . '/dados';

function ok($m){ echo "[ok]  $m\n"; }
function err($m){ echo "[erro] $m\n"; }
function ler_json($a){ if(!is_file($a)) return array(); $raw=file_get_contents($a); if(strncmp($raw,"\xEF\xBB\xBF",3)===0)$raw=substr($raw,3); $d=json_decode($raw,true); return is_array($d)?$d:array(); }
function txt($v,$max=null){ if($v===null) return null; $s=trim((string)$v); if($s==='') return null; return ($max!==null && mb_strlen($s,'UTF-8')>$max)?mb_substr($s,0,$max,'UTF-8'):$s; }
function inteiro($v){ if($v===null||$v==='') return null; return (int)$v; }
function dec($v){ if($v===null||$v==='') return null; return (float)$v; }
function dt($v){ $v=txt($v); if($v===null) return null; if(preg_match('/^(\d{4})-(\d{2})-(\d{2})/',$v,$m)) return $m[1].'-'.$m[2].'-'.$m[3]; return null; }
function boolv($v){ if($v===null||$v==='') return null; $s=strtoupper(trim((string)$v)); if(in_array($s,array('1','S','SIM','TRUE','T','-1'),true)) return true; if(in_array($s,array('0','N','NAO','NÃO','FALSE','F'),true)) return false; return null; }

try {
    $pdo = new PDO("pgsql:host=$host;port=$port;dbname=$name", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    ok("conectado $host:$port/$name schema $schema");
} catch (Exception $e) { err($e->getMessage()); exit(1); }

$T=''.$schema.'.';

$funcoes = ler_json($dados.'/rh_funcoes.json'); // também existe FUNCOES.json
if(empty($funcoes)) $funcoes = ler_json($dados.'/FUNCOES.json');
$mapFuncao = array();
foreach($funcoes as $r){ $id=inteiro(isset($r['CODFUNCAO'])?$r['CODFUNCAO']:null); if($id) $mapFuncao[$id]=txt(isset($r['NOMEFUNCAO'])?$r['NOMEFUNCAO']:null,80); }

$f1 = ler_json($dados.'/rh_funcionarios_01.json');
$f2 = ler_json($dados.'/rh_funcionarios_02.json');
$f3 = ler_json($dados.'/rh_funcionarios_03.json');
$f4 = ler_json($dados.'/rh_funcionarios_04.json');

$by = array();
foreach($f1 as $r){ $id=inteiro($r['CODIFUNC']); if(!$id) continue; $by[$id]=array('codigo'=>$id,'nome'=>txt($r['NOMEFUNC'],100),'nome_abreviado'=>txt($r['NOMABREV'],60),'ativo'=>strtoupper(trim((string)$r['ATIVO']))==='S'); }
foreach($f2 as $r){ $id=inteiro($r['CODIFUNC']); if(!$id) continue; if(!isset($by[$id])) $by[$id]=array('codigo'=>$id,'nome'=>'FUNCIONARIO '.$id,'nome_abreviado'=>null,'ativo'=>true);
  $by[$id]=array_merge($by[$id], array(
    'endereco'=>txt($r['ENDE'],120),'numero'=>txt($r['NUMERO'],20),'bairro'=>txt($r['BAIRRO'],80),'cep'=>txt($r['CEP'],15),
    'fone'=>txt($r['FONE'],30),'celular'=>txt($r['CELULAR'],30),'rg'=>txt($r['RG'],30),'cpf'=>txt($r['CPF'],20),'pis'=>txt($r['PIS'],30),
    'carteira_profissional'=>txt($r['NUM_C_PROF'],30),'serie_carteira'=>txt($r['SERIE_C_PROF'],20),'reservista'=>txt($r['RESERVISTA'],30),
    'titulo_eleitor'=>txt($r['TITULO'],30),'banco'=>txt($r['BANCO'],60),'agencia'=>txt($r['AGENCIA'],20),'conta'=>txt($r['CONTA'],30),
    'observacao'=>txt($r['OBSERVACAO'],null),'caminho_imagem'=>txt($r['Caminho_Imagem'],255),
  ));
}
foreach($f3 as $r){ $id=inteiro($r['CODIFUNC']); if(!$id) continue; if(!isset($by[$id])) $by[$id]=array('codigo'=>$id,'nome'=>'FUNCIONARIO '.$id,'nome_abreviado'=>null,'ativo'=>true);
  $fc=inteiro($r['FUNCAO']);
  $by[$id]=array_merge($by[$id], array(
    'funcao_codigo'=>$fc,'funcao_nome'=>($fc && isset($mapFuncao[$fc]))?$mapFuncao[$fc]:null,'setor_codigo'=>inteiro($r['SETOR']),
    'categoria'=>txt($r['CATEGORIA'],60),'admissao'=>dt($r['ADMISSAO']),'assina_carteira'=>boolv($r['ASSICART']),
    'salario_carteira'=>dec($r['SALARIO_CARTEIRA']),'gratificacao'=>dec($r['GRATIFICACAO']),'qtde_passagem'=>dec($r['QTDE_PASSAGEM']),
    'passcard'=>dec($r['PASSCARD']),'plano_saude'=>boolv($r['PLANO_SAUDE']),'data_adesao_plano'=>dt($r['DATA_ADESAO']),
    'cancelamento_plano'=>dt($r['CANCELAMENTO_PLANO']),'emprego_anterior'=>txt($r['EMPREGO_ANT'],120),'demissao'=>dt($r['DEMISSAO']),'motivo_demissao'=>txt($r['MOTIVO'],null),
  ));
}
foreach($f4 as $r){ $id=inteiro($r['CODIFUNC']); if(!$id) continue; if(!isset($by[$id])) $by[$id]=array('codigo'=>$id,'nome'=>'FUNCIONARIO '.$id,'nome_abreviado'=>null,'ativo'=>true);
  $by[$id]=array_merge($by[$id], array(
    'data_nascimento'=>dt($r['DATA_NASC']),'estado_civil'=>txt($r['ESTADO_CIVEL'],30),'conjuge'=>txt($r['CONJUGE'],100),
    'pai'=>txt($r['PAI'],100),'mae'=>txt($r['MAE'],100),'qtde_filhos'=>inteiro($r['QTDE_FILHOS']),
  ));
}

$pdo->beginTransaction();
try {
    $pdo->exec("TRUNCATE TABLE {$T}biostech_funcionario_dependentes, {$T}biostech_funcionario_ferias, {$T}biostech_funcionario_atestados, {$T}biostech_funcionario_beneficios, {$T}biostech_funcionarios RESTART IDENTITY CASCADE");

    $cols = array('codigo','nome','nome_abreviado','ativo','endereco','numero','bairro','cep','fone','celular','rg','cpf','pis','carteira_profissional','serie_carteira','reservista','titulo_eleitor','banco','agencia','conta','observacao','caminho_imagem','funcao_codigo','funcao_nome','setor_codigo','categoria','admissao','assina_carteira','salario_carteira','gratificacao','qtde_passagem','passcard','plano_saude','data_adesao_plano','cancelamento_plano','emprego_anterior','demissao','motivo_demissao','data_nascimento','estado_civil','conjuge','pai','mae','qtde_filhos');
    $ph = implode(',', array_map(function($c){ return ':'.$c; }, $cols));
    $upd = array(); foreach($cols as $c){ if($c!=='codigo') $upd[]="$c=EXCLUDED.$c"; }
    $sql = "INSERT INTO {$T}biostech_funcionarios (".implode(',',$cols).") VALUES ($ph) ON CONFLICT (codigo) DO UPDATE SET ".implode(',',$upd).", updated_at=now()";
    $st=$pdo->prepare($sql);
    $n=0;
    foreach($by as $r){
        $row=array();
        foreach($cols as $c){ $row[':'.$c]=array_key_exists($c,$r)?$r[$c]:null; }
        if($row[':nome']===null) $row[':nome']='FUNCIONARIO '.$row[':codigo'];
        if($row[':ativo']===null) $row[':ativo']=true;
        $av = $row[':ativo'];
        $isFalse = ($av===false || $av===0 || $av==='0' || $av==='f' || $av==='F' || $av==='N' || $av==='false');
        $row[':ativo'] = $isFalse ? 'false' : 'true';
        foreach(array(':assina_carteira',':plano_saude') as $bk){
            $bv=$row[$bk];
            if($bv===null || $bv===''){ $row[$bk]=null; continue; }
            if(is_bool($bv)){ $row[$bk]=$bv ? 'true':'false'; continue; }
            $s=strtoupper(trim((string)$bv));
            if($s==='' ) { $row[$bk]=null; }
            elseif(in_array($s,array('0','N','NAO','NÃO','FALSE','F'),true)) { $row[$bk]='false'; }
            elseif(in_array($s,array('1','S','SIM','TRUE','T','-1'),true)) { $row[$bk]='true'; }
            else { $row[$bk]=null; }
        }
        $st->execute($row); $n++;
    }
    ok("funcionarios: $n");

    // dependentes
    $deps = ler_json($dados.'/rh_dependentes.json');
    $st=$pdo->prepare("INSERT INTO {$T}biostech_funcionario_dependentes (funcionario_codigo,codigo_dependente,nome,data_nascimento,grau_parentesco) VALUES (?,?,?,?,?)");
    $nd=0; foreach($deps as $r){ $fc=inteiro($r['CODIFUNC']); $nomeDep=txt($r['NOME'],120); if(!$fc||!$nomeDep||!isset($by[$fc])) continue; $st->execute(array($fc, inteiro($r['CODIDEPE']), $nomeDep, dt($r['DTNAS']), txt($r['GRAU'],60))); $nd++; }
    ok("dependentes: $nd");

    // ferias
    $ferias = ler_json($dados.'/rh_ferias.json');
    $st=$pdo->prepare("INSERT INTO {$T}biostech_funcionario_ferias (funcionario_codigo,aquisitivo_inicio,aquisitivo_fim,concessivo_inicio,concessivo_fim,inicio,fim,dias) VALUES (?,?,?,?,?,?,?,?)");
    $nf=0; foreach($ferias as $r){ $fc=inteiro($r['CODIFUNC']); if(!$fc||!isset($by[$fc])) continue; $st->execute(array($fc,dt($r['PAQUINI']),dt($r['PAQUFIM']),dt($r['PCONINI']),dt($r['PCONFIM']),dt($r['INICIO']),dt($r['FIM']),inteiro($r['DIAS']))); $nf++; }
    ok("ferias: $nf");

    // atestados
    $ats = ler_json($dados.'/rh_atestados.json');
    $st=$pdo->prepare("INSERT INTO {$T}biostech_funcionario_atestados (funcionario_codigo,data_atestado,inicio,fim,dias) VALUES (?,?,?,?,?)");
    $na=0; foreach($ats as $r){ $fc=inteiro($r['CODIFUNC']); if(!$fc||!isset($by[$fc])) continue; $st->execute(array($fc,dt($r['DATA']),dt($r['INICIO']),dt($r['FIM']),inteiro($r['DIAS']))); $na++; }
    ok("atestados: $na");

    // beneficios catalogo
    $bens = ler_json($dados.'/rh_beneficios.json');
    $st=$pdo->prepare("INSERT INTO {$T}biostech_rh_beneficios (codigo,tipo,nome,valor,percentual_desc,data_beneficio,ativo) VALUES (?,?,?,?,?,?,true)
        ON CONFLICT (codigo) DO UPDATE SET tipo=EXCLUDED.tipo,nome=EXCLUDED.nome,valor=EXCLUDED.valor,percentual_desc=EXCLUDED.percentual_desc,data_beneficio=EXCLUDED.data_beneficio");
    $nb=0; foreach($bens as $r){ $id=inteiro($r['CODBENEF']); $nomeB=txt($r['NOMBENEF'],120); if(!$id||!$nomeB) continue; $st->execute(array($id,txt($r['TIPO'],60),$nomeB,dec($r['VALBENEF']),dec($r['PERDESC']),dt($r['DATBENEF']))); $nb++; }
    ok("beneficios (catalogo): $nb");

    // vinculo beneficios funcionario (FUNCIONARIOS_05)
    $f5 = ler_json($dados.'/rh_funcionarios_05.json');
    $st=$pdo->prepare("INSERT INTO {$T}biostech_funcionario_beneficios (funcionario_codigo,beneficio_codigo,qtde,data_adesao) VALUES (?,?,?,?)");
    $nfb=0; foreach($f5 as $r){ $fc=inteiro($r['CODIFUNC']); if(!$fc||!isset($by[$fc])) continue; $st->execute(array($fc,inteiro($r['CODBENEF']),dec($r['QTDE']),dt($r['DATA_ADESSAO']))); $nfb++; }
    ok("funcionario_beneficios: $nfb");

    // plano saude
    $planos = ler_json($dados.'/rh_plano_saude.json');
    $st=$pdo->prepare("INSERT INTO {$T}biostech_rh_plano_saude (codigo,empresa,nome,valor,vencimento,cota_funcionario,cota_empresa,ativo) VALUES (?,?,?,?,?,?,?,true)
        ON CONFLICT (codigo) DO UPDATE SET empresa=EXCLUDED.empresa,nome=EXCLUDED.nome,valor=EXCLUDED.valor,vencimento=EXCLUDED.vencimento,cota_funcionario=EXCLUDED.cota_funcionario,cota_empresa=EXCLUDED.cota_empresa");
    $np=0; foreach($planos as $r){ $id=inteiro($r['CODPLAN']); if(!$id) continue; $st->execute(array($id,txt($r['EMPRESA'],120),txt($r['NOMPLAN'],120),dec($r['VALOR']),dt($r['VENCIMENTO']),dec($r['COTAFUNC']),dec($r['COTAEMP']))); $np++; }
    ok("planos de saude: $np");

    // parentescos (GRAUPAR)
    $parentescos = ler_json($dados.'/rh_graupar.json');
    $st=$pdo->prepare("INSERT INTO {$T}biostech_rh_parentescos (codigo,descricao,ativo) VALUES (?,?,true)
        ON CONFLICT (codigo) DO UPDATE SET descricao=EXCLUDED.descricao");
    $npar=0; foreach($parentescos as $r){ $id=inteiro(isset($r['CODATEN'])?$r['CODATEN']:null); $n=txt(isset($r['DESATEN'])?$r['DESATEN']:null,80); if(!$id||!$n) continue; $st->execute(array($id,$n)); $npar++; }
    ok("parentescos: $npar");

    // departamentos adm
    $depsAdm = ler_json($dados.'/rh_depadm_01.json');
    $st=$pdo->prepare("INSERT INTO {$T}biostech_rh_departamentos_adm (codigo,nome,ativo) VALUES (?,?,true) ON CONFLICT (codigo) DO UPDATE SET nome=EXCLUDED.nome");
    $nda=0; foreach($depsAdm as $r){ $id=inteiro($r['COD_DEPADM']); $n=txt($r['NOM_DEPADM'],120); if(!$id||!$n) continue; $st->execute(array($id,$n)); $nda++; }
    ok("departamentos adm: $nda");

    $pdo->commit();
    ok("concluido");
} catch (Exception $e) {
    $pdo->rollBack();
    err($e->getMessage());
    exit(1);
}
