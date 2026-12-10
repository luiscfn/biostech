<?php
class Recursos_humanos_model extends MY_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->tabela = T_RH_FUNCIONARIOS;
        $this->pk = 'codigo';
    }

    private function _norm($v) { return trim((string)$v); }

    public function resumo()
    {
        $q = function($sql){ $r=$this->db->query($sql)->row_array(); return (int)$r['total']; };
        return array(
            'funcionarios' => $q("SELECT count(*) AS total FROM ".T_RH_FUNCIONARIOS),
            'ativos'       => $q("SELECT count(*) AS total FROM ".T_RH_FUNCIONARIOS." WHERE ativo = true"),
            'dependentes'  => $q("SELECT count(*) AS total FROM ".T_RH_DEPENDENTES),
            'ferias'       => $q("SELECT count(*) AS total FROM ".T_RH_FERIAS),
            'atestados'    => $q("SELECT count(*) AS total FROM ".T_RH_ATESTADOS),
            'beneficios'   => $q("SELECT count(*) AS total FROM ".T_RH_BENEFICIOS),
            'planos'       => $q("SELECT count(*) AS total FROM ".T_RH_PLANO_SAUDE),
        );
    }

    public function listar_funcionarios($filtros = array(), $limit = null, $offset = null)
    {
        $where = array(); $p = array();
        $nome = $this->_norm(isset($filtros['nome']) ? $filtros['nome'] : '');
        $situacao = $this->_norm(isset($filtros['situacao']) ? $filtros['situacao'] : '');
        $setor = $this->_norm(isset($filtros['setor']) ? $filtros['setor'] : '');
        $sa = "translate(lower(f.nome), 'áàãâäéèêëíìîïóòõôöúùûüç', 'aaaaaeeeeiiiiooooouuuuc')";
        if ($nome !== '') { $where[] = $sa." LIKE ?"; $p[] = '%'.mb_strtolower($nome,'UTF-8').'%'; }
        if ($situacao === 'ativo') $where[] = 'f.ativo = true';
        if ($situacao === 'inativo') $where[] = 'f.ativo = false';
        if ($setor !== '' && (int)$setor > 0) { $where[] = 'f.setor_codigo = ?'; $p[] = (int)$setor; }
        $w = $where ? 'WHERE '.implode(' AND ',$where) : '';
        $sql = "SELECT f.codigo, f.nome, f.nome_abreviado, f.ativo, f.funcao_nome, f.setor_codigo, s.nome AS setor_nome,
                       f.admissao, f.demissao, f.celular, f.fone
                  FROM ".T_RH_FUNCIONARIOS." f
             LEFT JOIN ".T_SETORES." s ON s.id = f.setor_codigo
                  $w
              ORDER BY f.nome, f.codigo";
        if ($limit !== null) $sql .= " LIMIT ".(int)$limit." OFFSET ".(int)$offset;
        return $this->db->query($sql,$p)->result_array();
    }

    public function total_funcionarios($filtros = array())
    {
        $where = array(); $p = array();
        $nome = $this->_norm(isset($filtros['nome']) ? $filtros['nome'] : '');
        $situacao = $this->_norm(isset($filtros['situacao']) ? $filtros['situacao'] : '');
        $setor = $this->_norm(isset($filtros['setor']) ? $filtros['setor'] : '');
        $sa = "translate(lower(nome), 'áàãâäéèêëíìîïóòõôöúùûüç', 'aaaaaeeeeiiiiooooouuuuc')";
        if ($nome !== '') { $where[] = $sa." LIKE ?"; $p[] = '%'.mb_strtolower($nome,'UTF-8').'%'; }
        if ($situacao === 'ativo') $where[] = 'ativo = true';
        if ($situacao === 'inativo') $where[] = 'ativo = false';
        if ($setor !== '' && (int)$setor > 0) { $where[] = 'setor_codigo = ?'; $p[] = (int)$setor; }
        $w = $where ? 'WHERE '.implode(' AND ',$where) : '';
        $r = $this->db->query("SELECT count(*) AS total FROM ".T_RH_FUNCIONARIOS." $w",$p)->row_array();
        return (int)$r['total'];
    }

    public function obter_funcionario($codigo)
    {
        return $this->db->query(
            "SELECT f.*, s.nome AS setor_nome
               FROM ".T_RH_FUNCIONARIOS." f
          LEFT JOIN ".T_SETORES." s ON s.id = f.setor_codigo
              WHERE f.codigo = ? LIMIT 1", array((int)$codigo))->row_array();
    }

    public function salvar_funcionario($codigo, $dados)
    {
        $campos = array('nome','nome_abreviado','ativo','endereco','numero','bairro','cep','fone','celular','rg','cpf','pis','carteira_profissional','serie_carteira','reservista','titulo_eleitor','banco','agencia','conta','observacao','funcao_codigo','funcao_nome','setor_codigo','categoria','admissao','demissao','data_assinatura_carteira','salario_carteira','gratificacao','salario_total','qtde_passagem','passcard','plano_saude','plano_saude_codigo','valor_plano','cota_funcionario','cota_empresa','data_adesao_plano','cancelamento_plano','data_nascimento','estado_civil','conjuge','pai','mae','qtde_filhos','motivo_demissao');
        $sets=array(); $p=array();
        foreach($campos as $c){ if(array_key_exists($c,$dados)){ $sets[]=$c.' = ?'; $p[]=$dados[$c]; } }
        if(empty($sets)) return false;
        $sets[]='updated_at = now()'; $p[]=(int)$codigo;
        $this->db->query("UPDATE ".T_RH_FUNCIONARIOS." SET ".implode(', ',$sets)." WHERE codigo = ?", $p);
        return $this->db->affected_rows() >= 0;
    }

    public function listar_dependentes($filtros = array(), $limit=null,$offset=null)
    {
        $where=array(); $p=array();
        $nome=$this->_norm(isset($filtros['nome'])?$filtros['nome']:'');
        $func=(int)(isset($filtros['funcionario_codigo'])?$filtros['funcionario_codigo']:0);
        if($nome!==''){ $where[]="translate(lower(d.nome), 'áàãâäéèêëíìîïóòõôöúùûüç', 'aaaaaeeeeiiiiooooouuuuc') LIKE ?"; $p[]='%'.mb_strtolower($nome,'UTF-8').'%'; }
        if($func>0){ $where[]='d.funcionario_codigo = ?'; $p[]=$func; }
        $w=$where?'WHERE '.implode(' AND ',$where):'';
        $sql="SELECT d.*, f.nome AS funcionario_nome, COALESCE(p.descricao, NULLIF(trim(d.grau_parentesco),''), '-') AS grau_parentesco_descricao FROM ".T_RH_DEPENDENTES." d JOIN ".T_RH_FUNCIONARIOS." f ON f.codigo=d.funcionario_codigo LEFT JOIN ".T_RH_PARENTESCOS." p ON p.codigo = CASE WHEN trim(d.grau_parentesco) ~ '^[0-9]+$' THEN trim(d.grau_parentesco)::int ELSE NULL END $w ORDER BY f.nome, d.nome";
        if($limit!==null) $sql .= " LIMIT ".(int)$limit." OFFSET ".(int)$offset;
        return $this->db->query($sql,$p)->result_array();
    }
    public function total_dependentes($filtros=array()){ $where=array();$p=array(); $nome=$this->_norm(isset($filtros['nome'])?$filtros['nome']:''); $func=(int)(isset($filtros['funcionario_codigo'])?$filtros['funcionario_codigo']:0); if($nome!==''){ $where[]="translate(lower(nome), 'áàãâäéèêëíìîïóòõôöúùûüç', 'aaaaaeeeeiiiiooooouuuuc') LIKE ?"; $p[]='%'.mb_strtolower($nome,'UTF-8').'%'; } if($func>0){ $where[]='funcionario_codigo = ?'; $p[]=$func; } $w=$where?'WHERE '.implode(' AND ',$where):''; $r=$this->db->query("SELECT count(*) total FROM ".T_RH_DEPENDENTES." $w",$p)->row_array(); return (int)$r['total']; }

    public function listar_parentescos()
    {
        return $this->db->query("SELECT codigo, descricao FROM ".T_RH_PARENTESCOS." WHERE ativo ORDER BY codigo")->result_array();
    }

    public function obter_dependente($id)
    {
        return $this->db->query("SELECT * FROM ".T_RH_DEPENDENTES." WHERE id = ? LIMIT 1", array((int)$id))->row_array();
    }

    public function criar_dependente($dados)
    {
        $sql="INSERT INTO ".T_RH_DEPENDENTES." (funcionario_codigo, codigo_dependente, nome, data_nascimento, grau_parentesco)
              VALUES (?, NULL, ?, ?, ?)";
        $this->db->query($sql, array((int)$dados['funcionario_codigo'], $dados['nome'], $dados['data_nascimento'], $dados['grau_parentesco']));
    }

    public function atualizar_dependente($id, $dados)
    {
        $sql="UPDATE ".T_RH_DEPENDENTES." SET nome = ?, data_nascimento = ?, grau_parentesco = ? WHERE id = ?";
        $this->db->query($sql, array($dados['nome'], $dados['data_nascimento'], $dados['grau_parentesco'], (int)$id));
    }

    public function excluir_dependente($id)
    {
        $this->db->query("DELETE FROM ".T_RH_DEPENDENTES." WHERE id = ?", array((int)$id));
    }

    public function obter_ferias($id)
    {
        return $this->db->query("SELECT * FROM ".T_RH_FERIAS." WHERE id = ? LIMIT 1", array((int)$id))->row_array();
    }

    public function criar_ferias($dados)
    {
        $sql="INSERT INTO ".T_RH_FERIAS."
                (funcionario_codigo, aquisitivo_inicio, aquisitivo_fim, concessivo_inicio, concessivo_fim, inicio, fim, dias)
              VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $this->db->query($sql, array(
            (int)$dados['funcionario_codigo'], $dados['aquisitivo_inicio'], $dados['aquisitivo_fim'],
            $dados['concessivo_inicio'], $dados['concessivo_fim'], $dados['inicio'], $dados['fim'], $dados['dias'],
        ));
    }

    public function atualizar_ferias($id, $dados)
    {
        $sql="UPDATE ".T_RH_FERIAS." SET
                aquisitivo_inicio = ?, aquisitivo_fim = ?, concessivo_inicio = ?, concessivo_fim = ?,
                inicio = ?, fim = ?, dias = ?
              WHERE id = ?";
        $this->db->query($sql, array(
            $dados['aquisitivo_inicio'], $dados['aquisitivo_fim'], $dados['concessivo_inicio'], $dados['concessivo_fim'],
            $dados['inicio'], $dados['fim'], $dados['dias'], (int)$id,
        ));
    }

    public function excluir_ferias($id)
    {
        $this->db->query("DELETE FROM ".T_RH_FERIAS." WHERE id = ?", array((int)$id));
    }

    public function listar_ferias($filtros=array(),$limit=null,$offset=null){ $func=(int)(isset($filtros['funcionario_codigo'])?$filtros['funcionario_codigo']:0); $where=array();$p=array(); if($func>0){$where[]='fe.funcionario_codigo=?';$p[]=$func;} $w=$where?'WHERE '.implode(' AND ',$where):''; $sql="SELECT fe.*, f.nome AS funcionario_nome FROM ".T_RH_FERIAS." fe JOIN ".T_RH_FUNCIONARIOS." f ON f.codigo=fe.funcionario_codigo $w ORDER BY fe.inicio DESC NULLS LAST, f.nome"; if($limit!==null)$sql.=" LIMIT ".(int)$limit." OFFSET ".(int)$offset; return $this->db->query($sql,$p)->result_array(); }
    public function total_ferias($filtros=array()){ $func=(int)(isset($filtros['funcionario_codigo'])?$filtros['funcionario_codigo']:0); $where=array();$p=array(); if($func>0){$where[]='funcionario_codigo=?';$p[]=$func;} $w=$where?'WHERE '.implode(' AND ',$where):''; $r=$this->db->query("SELECT count(*) total FROM ".T_RH_FERIAS." $w",$p)->row_array(); return (int)$r['total']; }

    public function obter_atestado($id)
    {
        return $this->db->query("SELECT * FROM ".T_RH_ATESTADOS." WHERE id = ? LIMIT 1", array((int)$id))->row_array();
    }

    public function criar_atestado($dados)
    {
        $sql="INSERT INTO ".T_RH_ATESTADOS." (funcionario_codigo, data_atestado, inicio, fim, dias) VALUES (?, ?, ?, ?, ?)";
        $this->db->query($sql, array((int)$dados['funcionario_codigo'], $dados['data_atestado'], $dados['inicio'], $dados['fim'], $dados['dias']));
    }

    public function atualizar_atestado($id, $dados)
    {
        $sql="UPDATE ".T_RH_ATESTADOS." SET data_atestado = ?, inicio = ?, fim = ?, dias = ? WHERE id = ?";
        $this->db->query($sql, array($dados['data_atestado'], $dados['inicio'], $dados['fim'], $dados['dias'], (int)$id));
    }

    public function excluir_atestado($id)
    {
        $this->db->query("DELETE FROM ".T_RH_ATESTADOS." WHERE id = ?", array((int)$id));
    }

    public function listar_atestados($filtros=array(),$limit=null,$offset=null){ $func=(int)(isset($filtros['funcionario_codigo'])?$filtros['funcionario_codigo']:0); $where=array();$p=array(); if($func>0){$where[]='a.funcionario_codigo=?';$p[]=$func;} $w=$where?'WHERE '.implode(' AND ',$where):''; $sql="SELECT a.*, f.nome AS funcionario_nome FROM ".T_RH_ATESTADOS." a JOIN ".T_RH_FUNCIONARIOS." f ON f.codigo=a.funcionario_codigo $w ORDER BY a.data_atestado DESC NULLS LAST, f.nome"; if($limit!==null)$sql.=" LIMIT ".(int)$limit." OFFSET ".(int)$offset; return $this->db->query($sql,$p)->result_array(); }
    public function total_atestados($filtros=array()){ $func=(int)(isset($filtros['funcionario_codigo'])?$filtros['funcionario_codigo']:0); $where=array();$p=array(); if($func>0){$where[]='funcionario_codigo=?';$p[]=$func;} $w=$where?'WHERE '.implode(' AND ',$where):''; $r=$this->db->query("SELECT count(*) total FROM ".T_RH_ATESTADOS." $w",$p)->row_array(); return (int)$r['total']; }

    public function listar_beneficios(){ return $this->db->query("SELECT * FROM ".T_RH_BENEFICIOS." ORDER BY nome")->result_array(); }
    public function listar_planos_saude(){ return $this->db->query("SELECT * FROM ".T_RH_PLANO_SAUDE." ORDER BY nome")->result_array(); }

    public function listar_funcionario_beneficios($filtros=array(),$limit=null,$offset=null){
        $func=(int)(isset($filtros['funcionario_codigo'])?$filtros['funcionario_codigo']:0); $where=array();$p=array(); if($func>0){$where[]='fb.funcionario_codigo=?';$p[]=$func;} $w=$where?'WHERE '.implode(' AND ',$where):'';
        $sql="SELECT fb.*, f.nome AS funcionario_nome, b.nome AS beneficio_nome, b.tipo AS beneficio_tipo
                FROM ".T_RH_FUNCIONARIO_BENEF." fb
                JOIN ".T_RH_FUNCIONARIOS." f ON f.codigo=fb.funcionario_codigo
           LEFT JOIN ".T_RH_BENEFICIOS." b ON b.codigo=fb.beneficio_codigo
                $w ORDER BY f.nome, b.nome";
        if($limit!==null)$sql.=" LIMIT ".(int)$limit." OFFSET ".(int)$offset; return $this->db->query($sql,$p)->result_array();
    }
    public function total_funcionario_beneficios($filtros=array()){ $func=(int)(isset($filtros['funcionario_codigo'])?$filtros['funcionario_codigo']:0); $where=array();$p=array(); if($func>0){$where[]='funcionario_codigo=?';$p[]=$func;} $w=$where?'WHERE '.implode(' AND ',$where):''; $r=$this->db->query("SELECT count(*) total FROM ".T_RH_FUNCIONARIO_BENEF." $w",$p)->row_array(); return (int)$r['total']; }

    public function opcoes_funcionarios($apenas_ativos=false){
        $w = $apenas_ativos ? 'WHERE ativo=true' : '';
        return $this->db->query("SELECT codigo, nome, ativo FROM ".T_RH_FUNCIONARIOS." $w ORDER BY nome")->result_array();
    }
}
