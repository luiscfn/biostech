<?php
/**
 * Chamado_model - Chamados / Ordens de Servico.
 *
 * Concentra as regras levantadas em docs/06-regras-chamados-os.md.
 * Toda operacao que muda estado grava evento em biostech_chamado_eventos
 * e diff de campos em biostech_chamado_log.
 */
class Chamado_model extends MY_Model
{
    /** situacoes que permitem encerrar (RN-201) */
    private static $situacoes_encerramento = array(6, 7, 8, 9, 10, 15);

    /** status que a tela de mudanca oferece (RN-010) */
    private static $status_mudanca = array(2, 3, 4, 6);

    /**
     * Cache da checagem da coluna biostech_chamado_intervencoes.usuario_cadastro.
     * Enquanto a migracao nao e aplicada em algum ambiente, a ficha continua
     * funcionando (sem gravar/exibir o autor da intervencao).
     */
    private $intervencoes_tem_usuario_cadastro = NULL;

    /** campos do registro principal que podem ser alterados */
    private static $campos_chamado = array(
        'categoria', 'cliente_id', 'escritorio_id', 'numero_par',
        'data_abertura', 'hora_abertura', 'status_codigo', 'situacao_codigo',
        'valor_material', 'valor_servico', 'valor_mao_obra', 'valor_imposto',
        'acrescimo_custo', 'material_fixacao', 'valor_desconto', 'valor_faturado',
        'qtd_parcelas', 'defeito_relatado', 'defeito_constatado',
        'servico_executado', 'observacao',
    );

    private static $campos_equipamento = array(
        'equipamento_serie', 'voltagem', 'tipo_garantia_codigo', 'autorizada',
        'acessorios', 'lista_equipamento', 'patrimonio', 'solicitante',
        'local_atendimento', 'voltagem_saida', 'nota_fiscal_chegada',
        'recolhido', 'contato',
        'rede_fn', 'rede_ft', 'rede_nt', 'estabilizador', 'estab_marca',
        'estab_potencia', 'estab_kva', 'def_virus', 'def_software',
        'def_disquete', 'def_cd_dvd', 'def_tensao_imp', 'def_cabos_desc',
        'def_nao_canc_chamado', 'def_abert_equip', 'def_outros',
    );

    private static $campos_atendimento = array(
        'previsao_data', 'previsao_hora', 'atendimento_data', 'atendimento_hora',
        'atendimento_hora_fim', 'solucao_data', 'solucao_hora',
        'devolucao_data', 'devolucao_hora', 'tecnico_atendimento_id',
        'tecnico_abertura_id', 'tecnico_conclusao_id', 'responsavel_encerramento_id',
        'responsavel_entrega', 'responsavel_recebimento', 'quem_devolveu',
        'quem_recebeu', 'prioridade_codigo', 'segmento_codigo',
        'valor_recolhimento', 'valor_entrega', 'pago_recolhimento',
        'pago_entrega', 'autorizada', 'garantia', 'recolhido',
        'contato', 'fone_contato', 'solicitante', 'fone_solicitante',
        'local_atendimento',
    );

    public function __construct()
    {
        parent::__construct();
        $this->tabela = T_CHAMADOS;
        $this->pk     = 'numero';
        $this->load->library('numeracao');
        $this->load->model('dominio_model');
    }

    // ==================================================================
    // Consultas
    // ==================================================================

    private function _filtro($f)
    {
        $onde   = array('c.excluido_em IS NULL');
        $params = array();

        if ( ! empty($f['busca']))
        {
            $termo    = '%' . $f['busca'] . '%';
            $onde[]   = "(c.numero ILIKE ? OR cl.nome ILIKE ? OR eq.equipamento_serie ILIKE ?
                          OR c.defeito_relatado ILIKE ? OR c.defeito_constatado ILIKE ?)";
            $params[] = $termo;
            $params[] = $termo;
            $params[] = $termo;
            $params[] = $termo;
            $params[] = $termo;
        }

        if ( ! empty($f['cliente']))
        {
            $onde[]   = 'cl.nome ILIKE ?';
            $params[] = '%' . $f['cliente'] . '%';
        }

        if ( ! empty($f['equipamento']))
        {
            $termo    = '%' . $f['equipamento'] . '%';
            $onde[]   = '(e.descricao ILIKE ? OR eq.equipamento_serie ILIKE ? OR eq.lista_equipamento ILIKE ?)';
            $params[] = $termo;
            $params[] = $termo;
            $params[] = $termo;
        }

        if ( ! empty($f['numero']))
        {
            $onde[]   = 'c.numero ILIKE ?';
            $params[] = '%' . $f['numero'] . '%';
        }

        if ( ! empty($f['help_desk']))
        {
            $onde[]   = 'CAST(c.help_desk AS TEXT) ILIKE ?';
            $params[] = '%' . $f['help_desk'] . '%';
        }

        if ( ! empty($f['categoria']))
        {
            $onde[]   = 'c.categoria = ?';
            $params[] = $f['categoria'];
        }

        if ( ! empty($f['orcamento']))
        {
            $onde[]   = 'CAST(c.orcamento_numero AS TEXT) ILIKE ?';
            $params[] = '%' . $f['orcamento'] . '%';
        }

        if ( ! empty($f['status']))
        {
            $onde[]   = 'c.status_codigo = ?';
            $params[] = (int) $f['status'];
        }

        if ( ! empty($f['situacao']))
        {
            $onde[]   = 'c.situacao_codigo = ?';
            $params[] = (int) $f['situacao'];
        }

        if ( ! empty($f['nota_fiscal']))
        {
            $onde[]   = 'eq.nota_fiscal_chegada ILIKE ?';
            $params[] = '%' . $f['nota_fiscal'] . '%';
        }

        if ( ! empty($f['cliente_id']))
        {
            $onde[]   = 'c.cliente_id = ?';
            $params[] = (int) $f['cliente_id'];
        }

        if ( ! empty($f['de']))
        {
            $onde[]   = 'c.data_abertura >= ?';
            $params[] = $f['de'];
        }

        if ( ! empty($f['ate']))
        {
            $onde[]   = 'c.data_abertura <= ?';
            $params[] = $f['ate'];
        }

        if (isset($f['encerrado']) && $f['encerrado'] !== '')
        {
            $onde[]   = 'c.encerrado = ' . ($f['encerrado'] ? 'true' : 'false');
        }

        return array('WHERE ' . implode(' AND ', $onde), $params);
    }

    // ------------------------------------------------------------------

    private function _from()
    {
        return "FROM " . T_CHAMADOS . " c
                LEFT JOIN " . T_CLIENTES . " cl ON cl.id = c.cliente_id
                LEFT JOIN " . T_CHAMADO_EQUIPAMENTO . " eq ON eq.chamado_numero = c.numero
                LEFT JOIN " . T_EQUIPAMENTOS . " e ON e.numero_serie = eq.equipamento_serie
                LEFT JOIN " . T_CHAMADO_ATENDIMENTO . " at ON at.chamado_numero = c.numero";
    }

    // ------------------------------------------------------------------

    public function listar($filtros, $limit = NULL, $offset = NULL)
    {
        list($where, $params) = $this->_filtro($filtros);

        $sql = "SELECT c.numero, c.categoria, c.data_abertura, c.status_codigo,
                       c.situacao_codigo, c.encerrado, c.valor_material,
                       c.valor_servico, c.valor_mao_obra, c.valor_desconto,
                       COALESCE(c.data_encerramento, c.data_fechamento, at.devolucao_data) AS data_fechamento,
                       cl.nome AS cliente_nome,
                       eq.equipamento_serie,
                       eq.lista_equipamento,
                       e.descricao AS equipamento_descricao,
                       CASE
                           WHEN eq.equipamento_serie IS NOT NULL AND eq.equipamento_serie <> '' THEN COALESCE(NULLIF(e.descricao, ''), eq.equipamento_serie)
                           ELSE eq.lista_equipamento
                       END AS equipamento_exibicao,
                       at.atendimento_data,
                       ds.nome AS status_nome,
                       di.nome AS situacao_nome
                " . $this->_from() . "
                LEFT JOIN " . T_DOMINIOS . " ds
                       ON ds.tipo = 'status_os' AND ds.codigo = c.status_codigo
                LEFT JOIN " . T_DOMINIOS . " di
                       ON di.tipo = 'situacao_os' AND di.codigo = c.situacao_codigo
                {$where}
                ORDER BY c.data_abertura DESC, c.numero DESC";

        if ($limit !== NULL)
        {
            $sql .= ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
        }

        return $this->db->query($sql, $params)->result_array();
    }

    // ------------------------------------------------------------------

    public function total($filtros)
    {
        list($where, $params) = $this->_filtro($filtros);

        $sql = "SELECT count(*) AS total " . $this->_from() . " {$where}";
        $row = $this->db->query($sql, $params)->row_array();

        return (int) $row['total'];
    }

    // ------------------------------------------------------------------

    public function por_numero($numero)
    {
        $sql = "SELECT c.*,
                       cl.nome AS cliente_nome, cl.fantasia, cl.cpf_cnpj,
                       cl.telefone, cl.celular, cl.email,
                       cl.endereco AS cliente_endereco, cl.numero AS cliente_numero,
                       cl.complemento AS cliente_complemento, cl.bairro AS cliente_bairro,
                       cl.cidade AS cliente_cidade, cl.uf AS cliente_uf, cl.cep AS cliente_cep,
                       cl.contato AS cliente_contato, cl.observacao AS cliente_observacao,
                       ds.nome AS status_nome,
                       di.nome AS situacao_nome,
                       (SELECT count(*) FROM " . T_CHAMADO_INTERVENCOES . " i
                         WHERE i.chamado_numero = c.numero) AS qtd_intervencoes,
                       (SELECT COALESCE(sum(p.valor_total), 0) FROM " . T_CHAMADO_PECAS . " p
                         WHERE p.chamado_numero = c.numero AND p.excluido_em IS NULL) AS total_pecas,
                       (SELECT COALESCE(sum(s.valor_total), 0) FROM " . T_CHAMADO_SERVICOS . " s
                         WHERE s.chamado_numero = c.numero AND s.tipo = 'avulso') AS total_servicos,
                       (SELECT count(*) FROM " . T_CHAMADO_VINCULOS . " v
                          JOIN " . T_CHAMADOS . " f ON f.numero = v.filho_numero
                         WHERE v.pai_numero = c.numero
                           AND NOT f.encerrado AND f.excluido_em IS NULL) AS filhos_abertos
                FROM " . T_CHAMADOS . " c
                LEFT JOIN " . T_CLIENTES . " cl ON cl.id = c.cliente_id
                LEFT JOIN " . T_DOMINIOS . " ds
                       ON ds.tipo = 'status_os' AND ds.codigo = c.status_codigo
                LEFT JOIN " . T_DOMINIOS . " di
                       ON di.tipo = 'situacao_os' AND di.codigo = c.situacao_codigo
                WHERE c.numero = ? AND c.excluido_em IS NULL
                LIMIT 1";

        return $this->db->query($sql, array($numero))->row_array();
    }

    // ------------------------------------------------------------------

    public function equipamento($numero)
    {
        $row = $this->db->query(
            "SELECT * FROM " . T_CHAMADO_EQUIPAMENTO . " WHERE chamado_numero = ?",
            array($numero)
        )->row_array();

        return $row ? $row : array();
    }

    public function atendimento($numero)
    {
        $row = $this->db->query(
            "SELECT * FROM " . T_CHAMADO_ATENDIMENTO . " WHERE chamado_numero = ?",
            array($numero)
        )->row_array();

        return $row ? $row : array();
    }

    // ==================================================================
    // Gravacao do registro principal
    // ==================================================================

    public function criar($dados, $usuario)
    {
        $this->db->trans_start();

        $numero = $this->numeracao->numero_os($dados['data_abertura']);

        $reg = array(
            'numero'           => $numero,
            'categoria'        => $dados['categoria'],
            'cliente_id'       => (int) $dados['cliente_id'],
            'numero_par'       => $this->nullify(isset($dados['numero_par']) ? $dados['numero_par'] : NULL),
            'data_abertura'    => $dados['data_abertura'],
            'hora_abertura'    => $this->nullify($dados['hora_abertura']),
            'status_codigo'    => ! empty($dados['status_codigo']) ? (int) $dados['status_codigo'] : 1,
            'situacao_codigo'  => ! empty($dados['situacao_codigo']) ? (int) $dados['situacao_codigo'] : 11,
            'usuario_cadastro' => $usuario['login'],
            'defeito_relatado' => $this->nullify($dados['defeito_relatado']),
            'observacao'       => $this->nullify($dados['observacao']),
        );

        $this->_insert(T_CHAMADOS, $reg);

        $this->_garantir_equipamento($dados['equipamento_serie'], (int) $dados['cliente_id']);

        $eq = array(
            'chamado_numero'      => $numero,
            'equipamento_serie'   => $this->nullify(isset($dados['equipamento_serie']) ? $dados['equipamento_serie'] : NULL),
            'tipo_garantia_codigo'=> $this->inteiro_ou_nulo(isset($dados['tipo_garantia_codigo']) ? $dados['tipo_garantia_codigo'] : NULL),
            'patrimonio'          => $this->nullify(isset($dados['patrimonio']) ? $dados['patrimonio'] : NULL),
            'solicitante'         => $this->nullify(isset($dados['solicitante']) ? $dados['solicitante'] : NULL),
            'local_atendimento'   => $this->nullify(isset($dados['local_atendimento']) ? $dados['local_atendimento'] : NULL),
            'contato'             => $this->nullify(isset($dados['contato']) ? $dados['contato'] : NULL),
            'nota_fiscal_chegada' => $this->nullify(isset($dados['nota_fiscal_chegada']) ? $dados['nota_fiscal_chegada'] : NULL),
            'recolhido'           => FALSE,
        );
        $this->_insert(T_CHAMADO_EQUIPAMENTO, $eq);

        $at = array(
            'chamado_numero'       => $numero,
            'tecnico_abertura_id'  => $this->funcionario_id($usuario),
            'prioridade_codigo'    => $this->inteiro_ou_nulo(isset($dados['prioridade_codigo']) ? $dados['prioridade_codigo'] : NULL),
            'segmento_codigo'      => $this->inteiro_ou_nulo(isset($dados['segmento_codigo']) ? $dados['segmento_codigo'] : NULL),
            'solicitante'          => $this->nullify(isset($dados['solicitante']) ? $dados['solicitante'] : NULL),
            'contato'              => $this->nullify(isset($dados['contato']) ? $dados['contato'] : NULL),
            'local_atendimento'    => $this->nullify(isset($dados['local_atendimento']) ? $dados['local_atendimento'] : NULL),
        );
        $this->_insert(T_CHAMADO_ATENDIMENTO, $at);

        $this->_evento($numero, 'abertura', 'Registro criado', $usuario['login']);

        $this->db->trans_complete();

        return $this->db->trans_status() ? $numero : FALSE;
    }

    // ------------------------------------------------------------------

    public function alterar($numero, $dados, $usuario)
    {
        $antes = $this->por_numero($numero);

        if (empty($antes) || bd_bool($antes['encerrado']))
        {
            return FALSE;
        }

        $novo = array();
        foreach (self::$campos_chamado as $campo)
        {
            if (array_key_exists($campo, $dados))
            {
                $novo[$campo] = $dados[$campo];
            }
        }

        if (empty($novo))
        {
            return TRUE;
        }

        $novo['usuario_alteracao'] = $usuario['login'];
        $novo['data_alteracao']    = date('Y-m-d H:i:s');

        $this->db->trans_start();

        $this->_update(T_CHAMADOS, 'numero', $numero, $novo);

        $evento_id = $this->_evento($numero, 'alteracao', 'Dados alterados', $usuario['login']);
        $this->_diff($numero, $antes, $novo, $evento_id, $usuario['login']);

        $this->db->trans_complete();

        return $this->db->trans_status();
    }

    // ------------------------------------------------------------------

    /**
     * O cliente do chamado so pode ser alterado quando nada foi gerado a
     * partir do registro (orcamento, contas a receber, par chamado/OS) e o
     * status nao esta concluido/encerrado.
     */
    public function pode_alterar_cliente($numero)
    {
        $c = $this->por_numero($numero);

        if (empty($c))
        {
            return array('ok' => FALSE, 'motivo' => 'Registro não encontrado.');
        }

        if (bd_bool($c['encerrado']) || in_array((int) $c['status_codigo'], array(4, 5), TRUE))
        {
            return array('ok' => FALSE, 'motivo' => 'O registro está com status concluído/encerrado.');
        }

        if ( ! empty($c['orcamento_numero']))
        {
            return array('ok' => FALSE, 'motivo' => 'O registro já possui o orçamento ' . (int) $c['orcamento_numero'] . '.');
        }

        $contas = $this->db->query(
            "SELECT count(*) AS total FROM " . T_CONTAS_RECEBER . "
              WHERE chamado_numero = ? AND NOT cancelado",
            array($numero)
        )->row_array();

        if ( ! empty($contas['total']))
        {
            return array('ok' => FALSE, 'motivo' => 'Existem contas a receber geradas para este registro.');
        }

        if ( ! empty($c['numero_gerado']) || ! empty($c['numero_par']))
        {
            return array('ok' => FALSE, 'motivo' => 'Existe outro chamado/OS gerado a partir deste registro.');
        }

        $vinculos = $this->db->query(
            "SELECT count(*) AS total FROM " . T_CHAMADO_VINCULOS . "
              WHERE pai_numero = ? OR filho_numero = ?",
            array($numero, $numero)
        )->row_array();

        if ( ! empty($vinculos['total']))
        {
            return array('ok' => FALSE, 'motivo' => 'Existe outro chamado/OS vinculado a este registro.');
        }

        return array('ok' => TRUE, 'motivo' => NULL);
    }

    // ------------------------------------------------------------------

    public function salvar_equipamento($numero, $dados, $usuario)
    {
        $antes = $this->equipamento($numero);

        $novo = array();
        foreach (self::$campos_equipamento as $campo)
        {
            if (array_key_exists($campo, $dados))
            {
                $novo[$campo] = $dados[$campo];
            }
        }

        // Serie vazia vira NULL: a FK de chamado_equipamento aceita NULL ou
        // uma serie existente, mas nao a string vazia.
        if (array_key_exists('equipamento_serie', $novo))
        {
            $novo['equipamento_serie'] = $this->nullify($novo['equipamento_serie']);
        }

        $this->_garantir_equipamento(
            isset($novo['equipamento_serie']) ? $novo['equipamento_serie'] : NULL,
            (int) $this->por_numero($numero)['cliente_id']
        );

        $this->db->trans_start();

        if (empty($antes))
        {
            $novo['chamado_numero'] = $numero;
            $this->_insert(T_CHAMADO_EQUIPAMENTO, $novo);
        }
        else
        {
            $this->_update(T_CHAMADO_EQUIPAMENTO, 'chamado_numero', $numero, $novo);
        }

        $evento_id = $this->_evento($numero, 'equipamento', 'Equipamento atualizado', $usuario['login']);
        $this->_diff($numero, $antes, $novo, $evento_id, $usuario['login']);

        $this->db->trans_complete();

        return $this->db->trans_status();
    }

    // ------------------------------------------------------------------

    public function salvar_atendimento($numero, $dados, $usuario)
    {
        $antes = $this->atendimento($numero);

        $novo = array();
        foreach (self::$campos_atendimento as $campo)
        {
            if (array_key_exists($campo, $dados))
            {
                $novo[$campo] = $dados[$campo];
            }
        }

        if (empty($antes))
        {
            $novo['chamado_numero'] = $numero;
        }

        $this->db->trans_start();

        if (empty($antes))
        {
            $this->_insert(T_CHAMADO_ATENDIMENTO, $novo);
        }
        else
        {
            $this->_update(T_CHAMADO_ATENDIMENTO, 'chamado_numero', $numero, $novo);
        }

        $evento_id = $this->_evento($numero, 'atendimento', 'Atendimento atualizado', $usuario['login']);
        $this->_diff($numero, $antes, $novo, $evento_id, $usuario['login']);

        $this->db->trans_complete();

        return $this->db->trans_status();
    }

    // ------------------------------------------------------------------

    public function excluir_atendimento($numero, $usuario)
    {
        $bloqueio = $this->_bloqueio_concluido($numero);

        if ($bloqueio !== NULL)
        {
            return array('ok' => FALSE, 'erro' => $bloqueio);
        }

        if (empty($this->atendimento($numero)))
        {
            return array('ok' => FALSE, 'erro' => 'Atendimento não encontrado.');
        }

        $this->db->trans_start();

        $this->db->query(
            "DELETE FROM " . T_CHAMADO_ATENDIMENTO . " WHERE chamado_numero = ?",
            array($numero)
        );

        $this->_evento($numero, 'atendimento', 'Atendimento excluído', $usuario['login']);

        $this->db->trans_complete();

        return array('ok' => $this->db->trans_status(), 'erro' => NULL);
    }

    // ------------------------------------------------------------------

    public function excluir_equipamento($numero, $usuario)
    {
        $bloqueio = $this->_bloqueio_concluido($numero);

        if ($bloqueio !== NULL)
        {
            return array('ok' => FALSE, 'erro' => $bloqueio);
        }

        if (empty($this->equipamento($numero)))
        {
            return array('ok' => FALSE, 'erro' => 'Equipamento não encontrado.');
        }

        $this->db->trans_start();

        $this->db->query(
            "DELETE FROM " . T_CHAMADO_EQUIPAMENTO . " WHERE chamado_numero = ?",
            array($numero)
        );

        $this->_evento($numero, 'equipamento', 'Equipamento excluído', $usuario['login']);

        $this->db->trans_complete();

        return array('ok' => $this->db->trans_status(), 'erro' => NULL);
    }

    // ------------------------------------------------------------------

    public function excluir_defeitos($numero, $usuario)
    {
        $bloqueio = $this->_bloqueio_concluido($numero);

        if ($bloqueio !== NULL)
        {
            return array('ok' => FALSE, 'erro' => $bloqueio);
        }

        $this->db->trans_start();

        $this->_update(T_CHAMADOS, 'numero', $numero, array(
            'defeito_relatado'   => NULL,
            'defeito_constatado' => NULL,
            'servico_executado'  => NULL,
            'observacao'         => NULL,
        ));

        $this->_evento($numero, 'defeitos', 'Defeitos excluídos', $usuario['login']);

        $this->db->trans_complete();

        return array('ok' => $this->db->trans_status(), 'erro' => NULL);
    }

    // ==================================================================
    // Status
    // ==================================================================

    public function status_mudanca()
    {
        $opcoes = array();
        foreach ($this->dominio_model->opcoes('status_os') as $o)
        {
            if (in_array((int) $o['codigo'], self::$status_mudanca, TRUE))
            {
                $opcoes[] = $o;
            }
        }
        return $opcoes;
    }

    public function situacoes_encerramento()
    {
        return self::$situacoes_encerramento;
    }

    // ------------------------------------------------------------------

    public function mudar_status($numero, $status, $situacao, $dados, $usuario)
    {
        $status = (int) $status;

        if ( ! in_array($status, self::$status_mudanca, TRUE))
        {
            return array('ok' => FALSE, 'erro' => 'Status inválido para alteração manual.');
        }

        if ($situacao === NULL || $situacao === '')
        {
            return array('ok' => FALSE, 'erro' => 'Informe a Situação Atual.');
        }

        $c = $this->por_numero($numero);

        if (empty($c) || bd_bool($c['encerrado']))
        {
            return array('ok' => FALSE, 'erro' => 'Registro encerrado não pode ter o status alterado.');
        }

        $this->db->trans_start();

        $novo = array(
            'status_codigo'   => $status,
            'situacao_codigo' => (int) $situacao,
            'usuario_alteracao' => $usuario['login'],
            'data_alteracao'    => date('Y-m-d H:i:s'),
        );

        if ($status === 5)
        {
            $novo['status_anterior'] = (int) $c['status_codigo'];
        }

        $this->_update(T_CHAMADOS, 'numero', $numero, $novo);

        $at = array();
        if ( ! empty($dados['tecnico_atendimento_id']))
        {
            $at['tecnico_atendimento_id'] = (int) $dados['tecnico_atendimento_id'];
        }
        if ($status === 2 && empty($c['atendimento_data']))
        {
            $at['atendimento_data'] = date('Y-m-d');
            $at['atendimento_hora'] = date('H:i');
        }
        if ( ! empty($dados['atendimento_hora_fim']))
        {
            $at['atendimento_hora_fim'] = $dados['atendimento_hora_fim'];
        }

        if ( ! empty($at))
        {
            $this->_update(T_CHAMADO_ATENDIMENTO, 'chamado_numero', $numero, $at);
        }

        $evento_id = $this->_evento(
            $numero,
            'status',
            'Status ' . (int) $c['status_codigo'] . ' -> ' . $status . ' / situação ' . (int) $situacao,
            $usuario['login']
        );
        $this->_diff($numero, $c, $novo, $evento_id, $usuario['login']);

        $this->db->trans_complete();

        return array('ok' => $this->db->trans_status(), 'erro' => NULL);
    }

    // ==================================================================
    // Intervencoes (append-only)
    // ==================================================================

    public function intervencoes($numero)
    {
        $tem_usuario = $this->usa_usuario_cadastro_intervencao();

        $sql = "SELECT i.*, u.nome AS tecnico_nome, "
             . ($tem_usuario ? "uc.nome" : "NULL::text") . " AS cadastrado_por_nome
                  FROM " . T_CHAMADO_INTERVENCOES . " i
                  LEFT JOIN " . T_USUARIOS . " u ON u.funcionario_id = i.tecnico_id
                  " . ($tem_usuario ? "LEFT JOIN " . T_USUARIOS . " uc ON uc.login = i.usuario_cadastro" : "") . "
                 WHERE i.chamado_numero = ?
                 ORDER BY i.data_movimento, i.hora_movimento";
        return $this->db->query($sql, array($numero))->result_array();
    }

    // ------------------------------------------------------------------

    /**
     * Indica se a coluna usuario_cadastro existe em biostech_chamado_intervencoes.
     * A checagem e feita uma vez por requisicao.
     */
    private function usa_usuario_cadastro_intervencao()
    {
        if ($this->intervencoes_tem_usuario_cadastro !== NULL)
        {
            return $this->intervencoes_tem_usuario_cadastro;
        }

        $row = $this->db->query(
            "SELECT 1 FROM information_schema.columns
              WHERE table_schema = ? AND table_name = 'biostech_chamado_intervencoes'
                AND column_name = 'usuario_cadastro'",
            array(DB_SCHEMA)
        )->row_array();

        $this->intervencoes_tem_usuario_cadastro = ! empty($row);

        return $this->intervencoes_tem_usuario_cadastro;
    }

    public function adicionar_intervencao($numero, $dados, $usuario)
    {
        $tecnico = $this->inteiro_ou_nulo(
            isset($dados['tecnico_executou_id']) ? $dados['tecnico_executou_id'] : NULL
        );

        if ($tecnico === NULL)
        {
            $tecnico = $this->funcionario_id($usuario);
        }

        if ($tecnico === NULL)
        {
            return array('ok' => FALSE, 'erro' => 'Informe o Técnico que executou o serviço.');
        }

        if (empty($dados['data_movimento']))
        {
            return array('ok' => FALSE, 'erro' => 'Informe a Data da Intervenção.');
        }
        if (empty($dados['hora_movimento']))
        {
            return array('ok' => FALSE, 'erro' => 'Informe a Hora Inicial da Intervenção.');
        }
        if (trim((string) $dados['descricao']) === '')
        {
            return array('ok' => FALSE, 'erro' => 'Informe a descrição da Intervenção.');
        }

        $existe = $this->db->query(
            "SELECT 1 FROM " . T_CHAMADO_INTERVENCOES . "
              WHERE chamado_numero = ? AND data_movimento = ? AND hora_movimento = ?",
            array($numero, $dados['data_movimento'], $dados['hora_movimento'])
        )->row_array();

        if ($existe)
        {
            return array('ok' => FALSE, 'erro' => 'Intervenção já cadastrada nesta Data e Hora.');
        }

        $this->db->trans_start();

        $registro = array(
            'chamado_numero' => $numero,
            'data_movimento' => $dados['data_movimento'],
            'hora_movimento' => $dados['hora_movimento'],
            'hora_inicio'    => $this->nullify($dados['hora_inicio']),
            'hora_fim'       => $this->nullify($dados['hora_fim']),
            'tecnico_id'     => $tecnico,
            'descricao'      => trim($dados['descricao']),
            'resolveu'       => ! empty($dados['resolveu']),
        );

        if ($this->usa_usuario_cadastro_intervencao())
        {
            $registro['usuario_cadastro'] = $usuario['login'];
        }

        $this->_insert(T_CHAMADO_INTERVENCOES, $registro);

        $this->_evento($numero, 'intervencao', 'Intervenção registrada', $usuario['login']);

        $this->db->trans_complete();

        return array('ok' => $this->db->trans_status(), 'erro' => NULL);
    }

    // ------------------------------------------------------------------

    public function atualizar_intervencao($numero, $id, $dados, $usuario)
    {
        $i = $this->db->query(
            "SELECT * FROM " . T_CHAMADO_INTERVENCOES . " WHERE id = ? AND chamado_numero = ?",
            array((int) $id, $numero)
        )->row_array();

        if (empty($i))
        {
            return array('ok' => FALSE, 'erro' => 'Intervenção não encontrada.');
        }

        if (empty($dados['data_movimento']) || empty($dados['hora_movimento']))
        {
            return array('ok' => FALSE, 'erro' => 'Informe a Data e a Hora da Intervenção.');
        }

        if (trim((string) $dados['descricao']) === '')
        {
            return array('ok' => FALSE, 'erro' => 'Informe a descrição da Intervenção.');
        }

        $existe = $this->db->query(
            "SELECT 1 FROM " . T_CHAMADO_INTERVENCOES . "
              WHERE chamado_numero = ? AND data_movimento = ? AND hora_movimento = ? AND id <> ?",
            array($numero, $dados['data_movimento'], $dados['hora_movimento'], (int) $id)
        )->row_array();

        if ($existe)
        {
            return array('ok' => FALSE, 'erro' => 'Intervenção já cadastrada nesta Data e Hora.');
        }

        $this->db->trans_start();

        $tecnico = $this->inteiro_ou_nulo(
            isset($dados['tecnico_executou_id']) ? $dados['tecnico_executou_id'] : NULL
        );

        $this->_update(T_CHAMADO_INTERVENCOES, 'id', (int) $id, array(
            'data_movimento' => $dados['data_movimento'],
            'hora_movimento' => $dados['hora_movimento'],
            'hora_inicio'    => $this->nullify($dados['hora_inicio']),
            'hora_fim'       => $this->nullify($dados['hora_fim']),
            'tecnico_id'     => $tecnico !== NULL ? $tecnico : $i['tecnico_id'],
            'descricao'      => trim($dados['descricao']),
            'resolveu'       => ! empty($dados['resolveu']),
        ));

        $this->_evento($numero, 'intervencao', 'Intervenção alterada', $usuario['login']);

        $this->db->trans_complete();

        return array('ok' => $this->db->trans_status(), 'erro' => NULL);
    }

    // ------------------------------------------------------------------

    public function excluir_intervencao($numero, $id, $usuario)
    {
        $i = $this->db->query(
            "SELECT * FROM " . T_CHAMADO_INTERVENCOES . " WHERE id = ? AND chamado_numero = ?",
            array((int) $id, $numero)
        )->row_array();

        if (empty($i))
        {
            return array('ok' => FALSE, 'erro' => 'Intervenção não encontrada.');
        }

        $this->db->trans_start();

        $this->db->query(
            "DELETE FROM " . T_CHAMADO_INTERVENCOES . " WHERE id = ?",
            array((int) $id)
        );

        $this->_evento($numero, 'intervencao', 'Intervenção excluída', $usuario['login']);

        $this->db->trans_complete();

        return array('ok' => $this->db->trans_status(), 'erro' => NULL);
    }

    // ==================================================================
    // Pecas
    // ==================================================================

    public function pecas($numero)
    {
        $sql = "SELECT p.id, p.chamado_numero, p.numero_item, p.produto_id,
                       COALESCE(NULLIF(TRIM(p.descricao_produto), ''), pr.descricao) AS descricao_produto,
                       pr.descricao AS produto_descricao,
                       p.quantidade, p.valor_unitario, p.valor_total,
                       p.valor_mao_obra, p.valor_desconto,
                       p.quantidade_atendida, p.quantidade_excessiva,
                       p.quantidade_excessiva_atendida,
                       p.saiu_estoque, p.data_baixa, p.movimento_id,
                       p.excluido_em, p.excluido_por, p.created_at
                  FROM " . T_CHAMADO_PECAS . " p
                  LEFT JOIN " . T_PRODUTOS . " pr ON pr.id = p.produto_id
                 WHERE p.chamado_numero = ? AND p.excluido_em IS NULL
                 ORDER BY p.numero_item";
        return $this->db->query($sql, array($numero))->result_array();
    }

    public function adicionar_peca($numero, $dados, $usuario)
    {
        $produto_id = (int) $dados['produto_id'];
        $qtd        = (int) $dados['quantidade'];

        if ($produto_id <= 0)
        {
            return array('ok' => FALSE, 'erro' => 'Informe o produto.');
        }
        if ($qtd <= 0)
        {
            return array('ok' => FALSE, 'erro' => 'Quantidade inválida.');
        }

        $produto = $this->db->query(
            "SELECT id, descricao, valor_venda FROM " . T_PRODUTOS . " WHERE id = ?",
            array($produto_id)
        )->row_array();

        if (empty($produto))
        {
            return array('ok' => FALSE, 'erro' => 'Produto inválido.');
        }

        $repetido = $this->db->query(
            "SELECT 1 FROM " . T_CHAMADO_PECAS . "
              WHERE chamado_numero = ? AND produto_id = ? AND excluido_em IS NULL",
            array($numero, $produto_id)
        )->row_array();

        if ($repetido)
        {
            return array('ok' => FALSE, 'erro' => 'Produto já cadastrado nesta Ordem de Serviço.');
        }

        $saldo = $this->saldo_produto($produto_id);

        if ($saldo < $qtd)
        {
            return array('ok' => FALSE, 'erro' => 'Quantidade maior que a disponível no estoque. Estoque atual: ' . $saldo . '.');
        }

        $valor_unit = isset($dados['valor_unitario']) && $dados['valor_unitario'] !== ''
            ? moeda_para_float($dados['valor_unitario'])
            : (float) $produto['valor_venda'];

        $proximo = $this->db->query(
            "SELECT COALESCE(max(numero_item), 0) + 1 AS proximo
               FROM " . T_CHAMADO_PECAS . " WHERE chamado_numero = ?",
            array($numero)
        )->row_array();

        $this->db->trans_start();

        $this->_insert(T_CHAMADO_PECAS, array(
            'chamado_numero' => $numero,
            'numero_item'    => (int) $proximo['proximo'],
            'produto_id'     => $produto_id,
            'descricao_produto' => $produto['descricao'],
            'quantidade'     => $qtd,
            'valor_unitario' => $this->dinheiro($valor_unit),
            'valor_total'    => $this->dinheiro($valor_unit * $qtd),
        ));

        $this->_evento($numero, 'peca', 'Peça incluída: ' . $produto['descricao'] . ' x' . $qtd, $usuario['login']);

        $this->db->trans_complete();

        return array('ok' => $this->db->trans_status(), 'erro' => NULL);
    }

    public function excluir_peca($numero, $id, $usuario)
    {
        $peca = $this->db->query(
            "SELECT * FROM " . T_CHAMADO_PECAS . " WHERE id = ? AND chamado_numero = ?",
            array((int) $id, $numero)
        )->row_array();

        if (empty($peca))
        {
            return array('ok' => FALSE, 'erro' => 'Registro não encontrado.');
        }

        if (bd_bool($peca['saiu_estoque']))
        {
            return array('ok' => FALSE, 'erro' => 'Peça já baixada do estoque. Estorne a baixa antes de excluir.');
        }

        $this->db->trans_start();

        $this->_update(T_CHAMADO_PECAS, 'id', (int) $id, array(
            'excluido_em' => date('Y-m-d H:i:s'),
            'excluido_por' => $usuario['login'],
        ));

        $this->_evento($numero, 'peca', 'Peça excluída: ' . $peca['descricao_produto'], $usuario['login']);

        $this->db->trans_complete();

        return array('ok' => $this->db->trans_status(), 'erro' => NULL);
    }

    public function atualizar_peca($numero, $id, $dados, $usuario)
    {
        $bloqueio = $this->_bloqueio_concluido($numero);

        if ($bloqueio !== NULL)
        {
            return array('ok' => FALSE, 'erro' => $bloqueio);
        }

        $peca = $this->db->query(
            "SELECT * FROM " . T_CHAMADO_PECAS . "
              WHERE id = ? AND chamado_numero = ? AND excluido_em IS NULL",
            array((int) $id, $numero)
        )->row_array();

        if (empty($peca))
        {
            return array('ok' => FALSE, 'erro' => 'Registro não encontrado.');
        }

        if (bd_bool($peca['saiu_estoque']))
        {
            return array('ok' => FALSE, 'erro' => 'Peça já baixada do estoque. Estorne a baixa antes de alterar.');
        }

        $produto_id = (int) $dados['produto_id'];
        $qtd        = (int) $dados['quantidade'];

        if ($produto_id <= 0)
        {
            return array('ok' => FALSE, 'erro' => 'Informe o produto.');
        }
        if ($qtd <= 0)
        {
            return array('ok' => FALSE, 'erro' => 'Quantidade inválida.');
        }

        $produto = $this->db->query(
            "SELECT id, descricao, valor_venda FROM " . T_PRODUTOS . " WHERE id = ?",
            array($produto_id)
        )->row_array();

        if (empty($produto))
        {
            return array('ok' => FALSE, 'erro' => 'Produto inválido.');
        }

        $repetido = $this->db->query(
            "SELECT 1 FROM " . T_CHAMADO_PECAS . "
              WHERE chamado_numero = ? AND produto_id = ? AND excluido_em IS NULL AND id <> ?",
            array($numero, $produto_id, (int) $id)
        )->row_array();

        if ($repetido)
        {
            return array('ok' => FALSE, 'erro' => 'Produto já cadastrado nesta Ordem de Serviço.');
        }

        $saldo = $this->saldo_produto($produto_id);

        if ($saldo < $qtd)
        {
            return array('ok' => FALSE, 'erro' => 'Quantidade maior que a disponível no estoque. Estoque atual: ' . $saldo . '.');
        }

        $valor_unit = isset($dados['valor_unitario']) && $dados['valor_unitario'] !== ''
            ? moeda_para_float($dados['valor_unitario'])
            : (float) $peca['valor_unitario'];

        $this->db->trans_start();

        $this->_update(T_CHAMADO_PECAS, 'id', (int) $id, array(
            'produto_id'        => $produto_id,
            'descricao_produto' => $produto['descricao'],
            'quantidade'        => $qtd,
            'valor_unitario'    => $this->dinheiro($valor_unit),
            'valor_total'       => $this->dinheiro($valor_unit * $qtd),
        ));

        $this->_evento($numero, 'peca', 'Peça alterada: ' . $produto['descricao'] . ' x' . $qtd, $usuario['login']);

        $this->db->trans_complete();

        return array('ok' => $this->db->trans_status(), 'erro' => NULL);
    }

    public function saldo_produto($produto_id)
    {
        $row = $this->db->query(
            "SELECT quantidade FROM " . T_ESTOQUE_SALDOS . " WHERE produto_id = ?",
            array((int) $produto_id)
        )->row_array();

        return $row ? (int) $row['quantidade'] : 0;
    }

    // ==================================================================
    // Servicos
    // ==================================================================

    public function servicos($numero)
    {
        $sql = "SELECT s.*, u.nome AS tecnico_nome
                  FROM " . T_CHAMADO_SERVICOS . " s
                  LEFT JOIN " . T_USUARIOS . " u ON u.funcionario_id = s.tecnico_id
                 WHERE s.chamado_numero = ?
                 ORDER BY s.tipo, s.numero_item";
        return $this->db->query($sql, array($numero))->result_array();
    }

    public function adicionar_servico($numero, $dados, $usuario)
    {
        $tipo = isset($dados['tipo']) && $dados['tipo'] !== '' ? $dados['tipo'] : 'previsto';

        if ( ! in_array($tipo, array('previsto', 'avulso'), TRUE))
        {
            return array('ok' => FALSE, 'erro' => 'Tipo de serviço inválido.');
        }

        if (trim((string) $dados['descricao']) === '')
        {
            return array('ok' => FALSE, 'erro' => 'Informe a descrição do serviço.');
        }

        $qtd = isset($dados['quantidade']) ? (int) $dados['quantidade'] : 1;

        if ($qtd <= 0)
        {
            return array('ok' => FALSE, 'erro' => 'Quantidade inválida.');
        }

        $valor = 0;
        if ($tipo === 'avulso')
        {
            $valor = (float) moeda_para_float($dados['valor_unitario']);
            if ($valor < 0)
            {
                return array('ok' => FALSE, 'erro' => 'Valor inválido.');
            }
        }

        $proximo = $this->db->query(
            "SELECT COALESCE(max(numero_item), 0) + 1 AS proximo
               FROM " . T_CHAMADO_SERVICOS . " WHERE chamado_numero = ? AND tipo = ?",
            array($numero, $tipo)
        )->row_array();

        $this->db->trans_start();

        $this->_insert(T_CHAMADO_SERVICOS, array(
            'chamado_numero' => $numero,
            'numero_item'    => (int) $proximo['proximo'],
            'tipo'           => $tipo,
            'descricao'      => trim($dados['descricao']),
            'quantidade'     => $qtd,
            'valor_unitario' => $this->dinheiro($valor),
            'valor_total'    => $this->dinheiro($valor * $qtd),
            'concluido'      => ! empty($dados['concluido']),
        ));

        $this->_evento($numero, 'servico', 'Serviço incluído (' . $tipo . ')', $usuario['login']);

        $this->db->trans_complete();

        return array('ok' => $this->db->trans_status(), 'erro' => NULL);
    }

    // ------------------------------------------------------------------

    public function atualizar_servico($numero, $id, $dados, $usuario)
    {
        $s = $this->db->query(
            "SELECT * FROM " . T_CHAMADO_SERVICOS . " WHERE id = ? AND chamado_numero = ?",
            array((int) $id, $numero)
        )->row_array();

        if (empty($s))
        {
            return array('ok' => FALSE, 'erro' => 'Serviço não encontrado.');
        }

        if (trim((string) $dados['descricao']) === '')
        {
            return array('ok' => FALSE, 'erro' => 'Informe a descrição do serviço.');
        }

        $this->db->trans_start();

        $this->_update(T_CHAMADO_SERVICOS, 'id', (int) $id, array(
            'descricao' => trim($dados['descricao']),
            'concluido' => ! empty($dados['concluido']),
        ));

        $this->_evento($numero, 'servico', 'Serviço alterado: ' . trim($dados['descricao']), $usuario['login']);

        $this->db->trans_complete();

        return array('ok' => $this->db->trans_status(), 'erro' => NULL);
    }

    // ------------------------------------------------------------------

    public function excluir_servico($numero, $id, $usuario)
    {
        $s = $this->db->query(
            "SELECT * FROM " . T_CHAMADO_SERVICOS . " WHERE id = ? AND chamado_numero = ?",
            array((int) $id, $numero)
        )->row_array();

        if (empty($s))
        {
            return array('ok' => FALSE, 'erro' => 'Serviço não encontrado.');
        }

        $this->db->trans_start();

        $this->db->query(
            "DELETE FROM " . T_CHAMADO_SERVICOS . " WHERE id = ?",
            array((int) $id)
        );

        $this->_evento($numero, 'servico', 'Serviço excluído: ' . $s['descricao'], $usuario['login']);

        $this->db->trans_complete();

        return array('ok' => $this->db->trans_status(), 'erro' => NULL);
    }

    /**
     * Conclui um servico previsto: vira executado (nao apaga o previsto).
     */
    public function concluir_servico($numero, $id, $usuario)
    {
        $s = $this->db->query(
            "SELECT * FROM " . T_CHAMADO_SERVICOS . " WHERE id = ? AND chamado_numero = ?",
            array((int) $id, $numero)
        )->row_array();

        if (empty($s))
        {
            return array('ok' => FALSE, 'erro' => 'Serviço não encontrado.');
        }

        if ($s['tipo'] !== 'previsto')
        {
            return array('ok' => FALSE, 'erro' => 'Somente serviços previstos podem ser concluídos.');
        }

        $this->db->trans_start();

        $this->_update(T_CHAMADO_SERVICOS, 'id', (int) $id, array(
            'tipo'          => 'executado',
            'concluido'     => TRUE,
            'data_execucao' => date('Y-m-d'),
            'tecnico_id'    => $this->funcionario_id($usuario),
        ));

        $this->_evento($numero, 'servico', 'Serviço concluído: ' . $s['descricao'], $usuario['login']);

        $this->db->trans_complete();

        return array('ok' => $this->db->trans_status(), 'erro' => NULL);
    }

    // ==================================================================
    // Contatos
    // ==================================================================

    public function contatos($numero)
    {
        $sql = "SELECT c.*, u.nome AS responsavel_nome
                  FROM " . T_CHAMADO_CONTATOS . " c
                  LEFT JOIN " . T_USUARIOS . " u ON u.id = c.responsavel_id
                 WHERE c.chamado_numero = ?
                 ORDER BY c.data_movimento DESC, c.hora_movimento DESC";
        return $this->db->query($sql, array($numero))->result_array();
    }

    public function adicionar_contato($numero, $dados, $usuario)
    {
        if (empty($dados['data_movimento']))
        {
            return array('ok' => FALSE, 'erro' => 'Informe a Data do contato.');
        }
        if (empty($dados['hora_movimento']))
        {
            return array('ok' => FALSE, 'erro' => 'Informe a Hora do contato.');
        }
        if (trim((string) $dados['descricao']) === '')
        {
            return array('ok' => FALSE, 'erro' => 'Informe a descrição do contato.');
        }

        $existe = $this->db->query(
            "SELECT 1 FROM " . T_CHAMADO_CONTATOS . "
              WHERE chamado_numero = ? AND data_movimento = ? AND hora_movimento = ?",
            array($numero, $dados['data_movimento'], $dados['hora_movimento'])
        )->row_array();

        if ($existe)
        {
            return array('ok' => FALSE, 'erro' => 'Contato já cadastrado nesta Data e Hora.');
        }

        $this->db->trans_start();

        $this->_insert(T_CHAMADO_CONTATOS, array(
            'chamado_numero'      => $numero,
            'data_movimento'      => $dados['data_movimento'],
            'hora_movimento'      => $dados['hora_movimento'],
            'descricao'           => trim($dados['descricao']),
            'responsavel_id'      => (int) $usuario['id'],
            'contato'             => $this->nullify($dados['contato']),
            'proximo_contato_data'=> $this->nullify($dados['proximo_contato_data']),
            'proximo_contato_hora'=> $this->nullify($dados['proximo_contato_hora']),
            'concluido'           => ! empty($dados['concluido']),
        ));

        $this->_evento($numero, 'contato', 'Contato registrado', $usuario['login']);

        $this->db->trans_complete();

        return array('ok' => $this->db->trans_status(), 'erro' => NULL);
    }

    public function atualizar_contato($numero, $id, $dados, $usuario)
    {
        $bloqueio = $this->_bloqueio_concluido($numero);

        if ($bloqueio !== NULL)
        {
            return array('ok' => FALSE, 'erro' => $bloqueio);
        }

        $contato = $this->db->query(
            "SELECT * FROM " . T_CHAMADO_CONTATOS . " WHERE id = ? AND chamado_numero = ?",
            array((int) $id, $numero)
        )->row_array();

        if (empty($contato))
        {
            return array('ok' => FALSE, 'erro' => 'Contato não encontrado.');
        }

        if (empty($dados['data_movimento']) || empty($dados['hora_movimento']))
        {
            return array('ok' => FALSE, 'erro' => 'Informe a Data e a Hora do contato.');
        }

        if (trim((string) $dados['descricao']) === '')
        {
            return array('ok' => FALSE, 'erro' => 'Informe a descrição do contato.');
        }

        $existe = $this->db->query(
            "SELECT 1 FROM " . T_CHAMADO_CONTATOS . "
              WHERE chamado_numero = ? AND data_movimento = ? AND hora_movimento = ? AND id <> ?",
            array($numero, $dados['data_movimento'], $dados['hora_movimento'], (int) $id)
        )->row_array();

        if ($existe)
        {
            return array('ok' => FALSE, 'erro' => 'Contato já cadastrado nesta Data e Hora.');
        }

        $this->db->trans_start();

        $this->_update(T_CHAMADO_CONTATOS, 'id', (int) $id, array(
            'data_movimento'       => $dados['data_movimento'],
            'hora_movimento'       => $dados['hora_movimento'],
            'descricao'            => trim($dados['descricao']),
            'contato'              => $this->nullify($dados['contato']),
            'proximo_contato_data' => $this->nullify($dados['proximo_contato_data']),
            'proximo_contato_hora' => $this->nullify($dados['proximo_contato_hora']),
            'concluido'            => ! empty($dados['concluido']),
        ));

        $this->_evento($numero, 'contato', 'Contato alterado', $usuario['login']);

        $this->db->trans_complete();

        return array('ok' => $this->db->trans_status(), 'erro' => NULL);
    }

    public function excluir_contato($numero, $id, $usuario)
    {
        $bloqueio = $this->_bloqueio_concluido($numero);

        if ($bloqueio !== NULL)
        {
            return array('ok' => FALSE, 'erro' => $bloqueio);
        }

        $contato = $this->db->query(
            "SELECT * FROM " . T_CHAMADO_CONTATOS . " WHERE id = ? AND chamado_numero = ?",
            array((int) $id, $numero)
        )->row_array();

        if (empty($contato))
        {
            return array('ok' => FALSE, 'erro' => 'Contato não encontrado.');
        }

        $this->db->trans_start();

        $this->db->query(
            "DELETE FROM " . T_CHAMADO_CONTATOS . " WHERE id = ?",
            array((int) $id)
        );

        $this->_evento($numero, 'contato', 'Contato excluído', $usuario['login']);

        $this->db->trans_complete();

        return array('ok' => $this->db->trans_status(), 'erro' => NULL);
    }

    // ==================================================================
    // Financeiro: plano de parcelas e contas a receber
    // ==================================================================

    public function plano($numero)
    {
        $row = $this->db->query(
            "SELECT * FROM " . T_CHAMADO_PLANOS . " WHERE chamado_numero = ?",
            array($numero)
        )->row_array();

        return $row ? $row : array();
    }

    public function parcelas($numero)
    {
        return $this->db->query(
            "SELECT * FROM " . T_CHAMADO_PARCELAS . "
              WHERE chamado_numero = ? ORDER BY numero",
            array($numero)
        )->result_array();
    }

    public function emite_parcelas($numero, $dados, $usuario)
    {
        $total = isset($dados['valor_total']) ? (float) moeda_para_float($dados['valor_total']) : 0;

        if ($total <= 0)
        {
            return array('ok' => FALSE, 'erro' => 'Informe o Valor Total maior que zero.');
        }

        $qtd_txt = isset($dados['quantidade_parcelas']) ? trim((string) $dados['quantidade_parcelas']) : '';

        if ($qtd_txt === '' || ! ctype_digit($qtd_txt) || (int) $qtd_txt <= 0)
        {
            return array('ok' => FALSE, 'erro' => 'Informe a Quantidade de Parcelas maior que zero.');
        }

        $qtd = (int) $qtd_txt;

        if ($qtd > 12)
        {
            return array('ok' => FALSE, 'erro' => 'Quantidade de Parcelas deve ser entre 1 e 12.');
        }
        if (empty($dados['data_emissao']) || trim((string) $dados['data_emissao']) === '')
        {
            return array('ok' => FALSE, 'erro' => 'Informe a Data de Emissão.');
        }
        if (empty($dados['primeiro_vencimento']) || trim((string) $dados['primeiro_vencimento']) === '')
        {
            return array('ok' => FALSE, 'erro' => 'Informe a Data de vencimento.');
        }

        $intervalo_txt = isset($dados['intervalo_dias']) ? trim((string) $dados['intervalo_dias']) : '';

        if ($intervalo_txt === '' || ! preg_match('/^-?\d+$/', $intervalo_txt) || (int) $intervalo_txt < 0)
        {
            return array('ok' => FALSE, 'erro' => 'Informe o Intervalo de Dias das Parcelas (não pode ser negativo).');
        }

        $intervalo = (int) $intervalo_txt;

        $forma = isset($dados['forma_recebimento_codigo']) ? trim((string) $dados['forma_recebimento_codigo']) : '';

        if ($forma === '' || (int) $forma <= 0)
        {
            return array('ok' => FALSE, 'erro' => 'Informe a Forma de Recebimento.');
        }

        $documento = isset($dados['documento_codigo']) ? trim((string) $dados['documento_codigo']) : '';

        if ($documento === '' || (int) $documento <= 0)
        {
            return array('ok' => FALSE, 'erro' => 'Informe o Documento.');
        }

        $valores = $this->distribuir($total, $qtd);

        $this->db->trans_start();

        $plano = array(
            'chamado_numero'   => $numero,
            'data_emissao'     => $dados['data_emissao'],
            'data_vencimento_base' => $dados['primeiro_vencimento'],
            'condicao_pagamento_codigo' => $this->inteiro_ou_nulo($dados['condicao_pagamento_codigo']),
            'forma_recebimento_codigo'  => $this->inteiro_ou_nulo($dados['forma_recebimento_codigo']),
            'documento_codigo' => $this->inteiro_ou_nulo($dados['documento_codigo']),
            'cliente_nota_id'  => $this->inteiro_ou_nulo($dados['cliente_nota_id']),
            'valor_total'      => $this->dinheiro($total),
            'quantidade_parcelas' => $qtd,
        );

        $existe = $this->plano($numero);

        if (empty($existe))
        {
            $this->_insert(T_CHAMADO_PLANOS, $plano);
        }
        else
        {
            unset($plano['chamado_numero']);
            $plano['updated_at'] = date('Y-m-d H:i:s');
            $this->_update(T_CHAMADO_PLANOS, 'chamado_numero', $numero, $plano);
        }

        $this->db->query("DELETE FROM " . T_CHAMADO_PARCELAS . " WHERE chamado_numero = ?", array($numero));

        for ($i = 1; $i <= $qtd; $i++)
        {
            $venc = date('Y-m-d', strtotime($dados['primeiro_vencimento'] . ' +' . (($i - 1) * $intervalo) . ' days'));

            $this->_insert(T_CHAMADO_PARCELAS, array(
                'chamado_numero' => $numero,
                'numero'         => $i,
                'valor'          => $this->dinheiro($valores[$i - 1]),
                'dias'           => ($i === 1) ? 0 : $intervalo,
                'vencimento'     => $venc,
            ));
        }

        $this->_update(T_CHAMADOS, 'numero', $numero, array('qtd_parcelas' => $qtd));

        $evento_id = $this->_evento($numero, 'parcelas', 'Plano de parcelas atualizado', $usuario['login']);

        $this->db->trans_complete();

        return array('ok' => $this->db->trans_status(), 'erro' => NULL);
    }

    public function contas_receber($numero)
    {
        return $this->db->query(
            "SELECT cr.*,
                    (SELECT count(*) FROM " . T_CONTAS_RECEBER_BAIXAS . " b
                      WHERE b.conta_codigo = cr.codigo) AS qtd_baixas
               FROM " . T_CONTAS_RECEBER . " cr
              WHERE cr.chamado_numero = ?
              ORDER BY cr.parcela",
            array($numero)
        )->result_array();
    }

    // ==================================================================
    // Encerramento
    // ==================================================================

    /**
     * Calcula o total do encerramento (RN-213).
     */
    public function total_encerramento($numero, $valores = array())
    {
        $c = $this->por_numero($numero);

        if (empty($c))
        {
            return 0;
        }

        $mao_obra  = isset($valores['valor_mao_obra']) ? (float) moeda_para_float($valores['valor_mao_obra']) : (float) $c['valor_mao_obra'];
        $imposto   = isset($valores['valor_imposto']) ? (float) moeda_para_float($valores['valor_imposto']) : (float) $c['valor_imposto'];
        $acrescimo = isset($valores['acrescimo_custo']) ? (float) moeda_para_float($valores['acrescimo_custo']) : (float) $c['acrescimo_custo'];
        $fixacao   = isset($valores['material_fixacao']) ? (float) moeda_para_float($valores['material_fixacao']) : (float) $c['material_fixacao'];
        $desconto  = isset($valores['valor_desconto']) ? (float) moeda_para_float($valores['valor_desconto']) : (float) $c['valor_desconto'];

        return round(
            (float) $c['total_pecas']
            + (float) $c['total_servicos']
            + $mao_obra
            + $fixacao
            + $imposto
            + $acrescimo
            - $desconto,
            2
        );
    }

    // ------------------------------------------------------------------

    public function encerrar($numero, $dados, $usuario)
    {
        $c = $this->por_numero($numero);

        if (empty($c))
        {
            return array('ok' => FALSE, 'erro' => 'Registro não encontrado.');
        }

        if (bd_bool($c['encerrado']))
        {
            return array('ok' => FALSE, 'erro' => 'Registro já está encerrado.');
        }

        $data_vencimento = isset($dados['data_vencimento']) ? trim((string) $dados['data_vencimento']) : '';
        $forma_codigo = isset($dados['forma_recebimento_codigo']) ? trim((string) $dados['forma_recebimento_codigo']) : '';
        $documento_codigo = isset($dados['documento_codigo']) ? trim((string) $dados['documento_codigo']) : '';
        $condicao_codigo = isset($dados['condicao_pagamento_codigo']) ? trim((string) $dados['condicao_pagamento_codigo']) : '';
        $parcelas = $this->parcelas($numero);
        $sem_valor = ((int) $forma_codigo === 8);

        $faltando = array();

        if ($data_vencimento === '')
        {
            $faltando[] = 'Data de Vencimento';
        }
        if ($documento_codigo === '' || (int) $documento_codigo <= 0)
        {
            $faltando[] = 'Tipo de Documento';
        }
        if ($forma_codigo === '' || (int) $forma_codigo <= 0)
        {
            $faltando[] = 'Forma de Recebimento';
        }
        if ($condicao_codigo === '' || (int) $condicao_codigo <= 0)
        {
            $faltando[] = 'Prazo de Pagamento';
        }
        if ( ! $sem_valor && empty($parcelas))
        {
            $faltando[] = 'Parcelas geradas';
        }

        if ( ! empty($faltando))
        {
            return array(
                'ok'   => FALSE,
                'erro' => "Preencha os campos obrigatórios:\n- " . implode("\n- ", $faltando),
            );
        }

        if ((int) $c['qtd_intervencoes'] === 0)
        {
            return array('ok' => FALSE, 'erro' => 'Deve haver pelo menos uma intervenção.');
        }

        if ( ! in_array((int) $c['situacao_codigo'], self::$situacoes_encerramento, TRUE))
        {
            return array('ok' => FALSE, 'erro' => 'Situação Atual do(a) ' . $c['categoria'] . ' incoerente com o Encerramento.');
        }

        $at = $this->atendimento($numero);

        $solucao_data = ! empty($dados['solucao_data']) ? $dados['solucao_data'] : (isset($at['solucao_data']) ? $at['solucao_data'] : NULL);
        $solucao_hora = ! empty($dados['solucao_hora']) ? $dados['solucao_hora'] : (isset($at['solucao_hora']) ? $at['solucao_hora'] : NULL);

        if (empty($solucao_data) || empty($solucao_hora))
        {
            return array('ok' => FALSE, 'erro' => 'Informe a Data e Hora da Conclusão.');
        }

        $forma = (int) $forma_codigo;

        $total = $this->total_encerramento($numero, $dados);

        if ( ! $sem_valor && $total <= 0)
        {
            return array('ok' => FALSE, 'erro' => 'Informe o Valor do Pagamento na aba do Financeiro.');
        }

        $this->db->trans_start();

        // 1) atualiza valores e situacao
        $this->_update(T_CHAMADOS, 'numero', $numero, array(
            'valor_material'   => $this->dinheiro((float) $c['total_pecas']),
            'valor_servico'    => $this->dinheiro((float) $c['total_servicos']),
            'valor_mao_obra'   => $this->dinheiro(moeda_para_float(isset($dados['valor_mao_obra']) ? $dados['valor_mao_obra'] : $c['valor_mao_obra'])),
            'valor_imposto'    => $this->dinheiro(moeda_para_float(isset($dados['valor_imposto']) ? $dados['valor_imposto'] : $c['valor_imposto'])),
            'acrescimo_custo'  => $this->dinheiro(moeda_para_float(isset($dados['acrescimo_custo']) ? $dados['acrescimo_custo'] : $c['acrescimo_custo'])),
            'material_fixacao' => $this->dinheiro(moeda_para_float(isset($dados['material_fixacao']) ? $dados['material_fixacao'] : $c['material_fixacao'])),
            'valor_desconto'   => $this->dinheiro(moeda_para_float(isset($dados['valor_desconto']) ? $dados['valor_desconto'] : $c['valor_desconto'])),
            'qtd_parcelas'     => $sem_valor ? 0 : count($parcelas),
        ));

        // 1.1) dados do pagamento / recibo (plano do encerramento)
        $this->_salvar_plano_pagamento($numero, $dados, $total);

        // 2) contas a receber (somente se ainda nao existir titulo para a OS)
        $foi_cr = FALSE;
        if ( ! $sem_valor)
        {
            $existe = $this->db->query(
                "SELECT 1 FROM " . T_CONTAS_RECEBER . "
                  WHERE chamado_numero = ? AND NOT cancelado",
                array($numero)
            )->row_array();

            if ( ! $existe)
            {
                $qtd = count($parcelas);
                $portador = isset($at['segmento_codigo']) ? $this->inteiro_ou_nulo($at['segmento_codigo']) : NULL;

                foreach ($parcelas as $p)
                {
                    $codigo = $this->numeracao->numero('CR');

                    $historico = 'Parcela ' . (int) $p['numero'] . '/' . $qtd
                        . ' - Valor ' . number_format((float) $p['valor'], 2, ',', '.')
                        . ' - OS/CT ' . $numero
                        . ($c['orcamento_numero'] ? ' - Orc ' . $c['orcamento_numero'] : '')
                        . ' - Cliente ' . $c['cliente_nome'];

                    $this->_insert(T_CONTAS_RECEBER, array(
                        'codigo'          => $codigo,
                        'parcela'         => (int) $p['numero'],
                        'data_emissao'    => isset($dados['data_emissao']) && $dados['data_emissao'] ? $dados['data_emissao'] : date('Y-m-d'),
                        'chamado_numero'  => $numero,
                        'tipo'            => 1,
                        'forma_recebimento_codigo' => $forma,
                        'documento_codigo' => isset($dados['documento_codigo']) ? $this->inteiro_ou_nulo($dados['documento_codigo']) : NULL,
                        'dias'            => (int) $p['dias'],
                        'data_vencimento' => $p['vencimento'],
                        'valor'           => $this->dinheiro($p['valor']),
                        'vliq'            => $this->dinheiro($p['valor']),
                        'cliente_id'      => (int) $c['cliente_id'],
                        'portador_codigo' => $portador,
                        'segmento_codigo' => $portador,
                        'num_parcelas'    => $qtd,
                        'posicao'         => 1,
                        'historico'       => $historico,
                        'cliente_nota_id' => (int) $c['cliente_id'],
                        'usuario_cadastro'=> $usuario['login'],
                    ));
                }

                $foi_cr = TRUE;
            }
        }

        // 3) baixa de estoque
        $baixa = $this->baixar_estoque($numero, $usuario, TRUE);

        // 4) encerra
        $this->_update(T_CHAMADOS, 'numero', $numero, array(
            'encerrado'            => TRUE,
            'status_codigo'        => 5,
            'status_anterior'      => (int) $c['status_codigo'],
            'usuario_encerramento' => $usuario['login'],
            'data_encerramento'    => date('Y-m-d H:i:s'),
            'baixa_estoque_feita'  => TRUE,
        ));

        // 5) atendimento: conclusao
        $this->_update(T_CHAMADO_ATENDIMENTO, 'chamado_numero', $numero, array(
            'solucao_data' => $solucao_data,
            'solucao_hora' => $solucao_hora,
        ));

        // 6) equipamento: ultima OS
        $eq = $this->equipamento($numero);
        if ( ! empty($eq['equipamento_serie']))
        {
            $this->db->query(
                "UPDATE " . T_EQUIPAMENTOS . "
                    SET ultimo_chamado = ?, data_ultimo_chamado = ?, updated_at = now()
                  WHERE numero_serie = ?",
                array($numero, $c['data_abertura'], $eq['equipamento_serie'])
            );
        }

        $this->_evento($numero, 'encerramento', $foi_cr
            ? 'Encerramento efetuado. Enviado para o Contas a Receber.'
            : 'Encerramento efetuado. Não enviado para o Contas a Receber.',
            $usuario['login']);

        $this->db->trans_complete();

        return array(
            'ok'      => $this->db->trans_status(),
            'erro'    => NULL,
            'foi_cr'  => $foi_cr,
            'baixa'   => $baixa,
            'total'   => $total,
        );
    }

    // ------------------------------------------------------------------

    /**
     * Gera o numero sequencial do recibo e grava os dados do pagamento.
     */
    public function gerar_recibo($numero, $dados, $usuario)
    {
        $c = $this->por_numero($numero);

        if (empty($c))
        {
            return array('ok' => FALSE, 'erro' => 'Registro não encontrado.');
        }

        $plano = $this->plano($numero);

        if ( ! empty($plano['numero_recibo']))
        {
            return array(
                'ok'   => FALSE,
                'erro' => 'Recibo nº ' . (int) $plano['numero_recibo'] . ' já foi gerado para este registro.',
            );
        }

        $numero_recibo = $this->numeracao->numero('RECIBO');

        if ($numero_recibo === FALSE)
        {
            return array('ok' => FALSE, 'erro' => 'Não foi possível gerar o número do recibo.');
        }

        $dados['numero_recibo'] = $numero_recibo;

        $this->db->trans_start();

        if ( ! bd_bool($c['encerrado']))
        {
            $this->_update(T_CHAMADOS, 'numero', $numero, array(
                'valor_material'   => $this->dinheiro((float) $c['total_pecas']),
                'valor_servico'    => $this->dinheiro((float) $c['total_servicos']),
                'valor_mao_obra'   => $this->dinheiro(moeda_para_float(isset($dados['valor_mao_obra']) ? $dados['valor_mao_obra'] : $c['valor_mao_obra'])),
                'valor_imposto'    => $this->dinheiro(moeda_para_float(isset($dados['valor_imposto']) ? $dados['valor_imposto'] : $c['valor_imposto'])),
                'acrescimo_custo'  => $this->dinheiro(moeda_para_float(isset($dados['acrescimo_custo']) ? $dados['acrescimo_custo'] : $c['acrescimo_custo'])),
                'material_fixacao' => $this->dinheiro(moeda_para_float(isset($dados['material_fixacao']) ? $dados['material_fixacao'] : $c['material_fixacao'])),
                'valor_desconto'   => $this->dinheiro(moeda_para_float(isset($dados['valor_desconto']) ? $dados['valor_desconto'] : $c['valor_desconto'])),
            ));
        }

        $this->_salvar_plano_pagamento($numero, $dados, $this->total_encerramento($numero, $dados));
        $this->_evento($numero, 'recibo', 'Recibo ' . $numero_recibo . ' gerado', $usuario['login']);

        $this->db->trans_complete();

        if ( ! $this->db->trans_status())
        {
            return array('ok' => FALSE, 'erro' => 'Não foi possível gerar o recibo.');
        }

        return array('ok' => TRUE, 'erro' => NULL, 'numero_recibo' => $numero_recibo);
    }

    // ------------------------------------------------------------------

    /**
     * Grava as condicoes de pagamento (plano) sem gerar/alterar parcelas.
     */
    public function salvar_condicoes_pagamento($numero, $dados)
    {
        $c = $this->por_numero($numero);

        if (empty($c) || bd_bool($c['encerrado']))
        {
            return FALSE;
        }

        $campos = array();

        foreach (array('condicao_pagamento_codigo', 'forma_recebimento_codigo', 'documento_codigo') as $campo)
        {
            if (array_key_exists($campo, $dados))
            {
                $campos[$campo] = $this->inteiro_ou_nulo($dados[$campo]);
            }
        }

        if (array_key_exists('data_emissao', $dados))
        {
            $campos['data_emissao'] = $this->nullify($dados['data_emissao']);
        }

        $primeiro_vencimento = NULL;
        if (array_key_exists('primeiro_vencimento', $dados))
        {
            $primeiro_vencimento = $this->nullify($dados['primeiro_vencimento']);
            $campos['data_vencimento'] = $primeiro_vencimento;
        }
        elseif (array_key_exists('data_vencimento', $dados))
        {
            $primeiro_vencimento = $this->nullify($dados['data_vencimento']);
            $campos['data_vencimento'] = $primeiro_vencimento;
        }

        if (array_key_exists('valor_total', $dados))
        {
            $total = moeda_para_float($dados['valor_total']);
            if ($total !== NULL && (float) $total > 0)
            {
                $campos['valor_total'] = $this->dinheiro($total);
            }
        }

        $qtd = NULL;
        if (array_key_exists('quantidade_parcelas', $dados))
        {
            $qtd_txt = trim((string) $dados['quantidade_parcelas']);
            if ($qtd_txt !== '' && ctype_digit($qtd_txt) && (int) $qtd_txt > 0)
            {
                $qtd = (int) $qtd_txt;
                if ($qtd > 12)
                {
                    $qtd = 12;
                }
                $campos['quantidade_parcelas'] = $qtd;
            }
        }

        $intervalo = NULL;
        if (array_key_exists('intervalo_dias', $dados))
        {
            $intervalo_txt = trim((string) $dados['intervalo_dias']);
            if ($intervalo_txt !== '' && preg_match('/^-?\d+$/', $intervalo_txt) && (int) $intervalo_txt >= 0)
            {
                $intervalo = (int) $intervalo_txt;
                $campos['intervalo_dias'] = $intervalo;
            }
        }

        if (empty($campos))
        {
            return TRUE;
        }

        $plano = $this->plano($numero);

        $this->db->trans_start();
        $this->_salvar_plano_pagamento($numero, $campos, $this->total_encerramento($numero));

        // Se ja existem parcelas e os dados de vencimento/intervalo foram informados,
        // atualiza as parcelas existentes sem regerar valores/quantidade.
        if ($primeiro_vencimento !== NULL || $intervalo !== NULL)
        {
            $parcelas = $this->parcelas($numero);

            if ( ! empty($parcelas))
            {
                if ($primeiro_vencimento === NULL && ! empty($plano['data_vencimento_base']))
                {
                    $primeiro_vencimento = $plano['data_vencimento_base'];
                }

                if ($intervalo === NULL)
                {
                    $intervalo = (count($parcelas) > 1) ? (int) $parcelas[1]['dias'] : 0;
                }

                if ($primeiro_vencimento !== NULL)
                {
                    foreach ($parcelas as $p)
                    {
                        $numero_parcela = (int) $p['numero'];
                        $dias = ($numero_parcela === 1) ? 0 : $intervalo;
                        $venc = date('Y-m-d', strtotime($primeiro_vencimento . ' +' . (($numero_parcela - 1) * $intervalo) . ' days'));

                        $this->db->query(
                            "UPDATE " . T_CHAMADO_PARCELAS . "
                                SET dias = ?, vencimento = ?
                              WHERE chamado_numero = ? AND numero = ?",
                            array($dias, $venc, $numero, $numero_parcela)
                        );
                    }
                }
            }
        }

        $this->db->trans_complete();

        return $this->db->trans_status();
    }

    // ------------------------------------------------------------------

    /**
     * Grava os campos do plano de pagamento usados no encerramento/recibo.
     */
    private function _salvar_plano_pagamento($numero, $dados, $total = NULL)
    {
        $campos = array();

        if (array_key_exists('data_emissao', $dados))
        {
            $campos['data_emissao'] = $this->nullify($dados['data_emissao']);
        }
        if (array_key_exists('data_vencimento', $dados))
        {
            $campos['data_vencimento_base'] = $this->nullify($dados['data_vencimento']);
        }
        if (array_key_exists('forma_recebimento_codigo', $dados))
        {
            $campos['forma_recebimento_codigo'] = $this->inteiro_ou_nulo($dados['forma_recebimento_codigo']);
        }
        if (array_key_exists('documento_codigo', $dados))
        {
            $campos['documento_codigo'] = $this->inteiro_ou_nulo($dados['documento_codigo']);
        }
        if (array_key_exists('condicao_pagamento_codigo', $dados))
        {
            $campos['condicao_pagamento_codigo'] = $this->inteiro_ou_nulo($dados['condicao_pagamento_codigo']);
        }
        if (array_key_exists('tem_material_trabalho', $dados))
        {
            $campos['tem_material_trabalho'] = ! empty($dados['tem_material_trabalho']);
        }
        if (array_key_exists('material_devolvido', $dados))
        {
            $campos['material_devolvido'] = ! empty($dados['material_devolvido']);
        }
        if (array_key_exists('numero_recibo', $dados))
        {
            $campos['numero_recibo'] = $this->inteiro_ou_nulo($dados['numero_recibo']);
        }
        if (array_key_exists('valor_total', $dados))
        {
            $campos['valor_total'] = $this->dinheiro(moeda_para_float($dados['valor_total']));
        }
        if (array_key_exists('quantidade_parcelas', $dados))
        {
            $qtd = (int) $dados['quantidade_parcelas'];
            if ($qtd > 0)
            {
                $campos['quantidade_parcelas'] = $qtd;
            }
        }
        if (array_key_exists('intervalo_dias', $dados))
        {
            $intervalo_txt = trim((string) $dados['intervalo_dias']);
            if ($intervalo_txt !== '' && preg_match('/^-?\d+$/', $intervalo_txt) && (int) $intervalo_txt >= 0)
            {
                $campos['intervalo_dias'] = (int) $intervalo_txt;
            }
        }

        $plano = $this->plano($numero);

        if (empty($plano))
        {
            $novo = array_merge(array(
                'chamado_numero'        => $numero,
                'valor_total'           => $this->dinheiro($total !== NULL ? $total : 0),
                'quantidade_parcelas'   => 1,
                'tem_material_trabalho' => FALSE,
                'material_devolvido'    => FALSE,
            ), $campos);

            $this->_insert(T_CHAMADO_PLANOS, $novo);
            return;
        }

        if ( ! empty($campos))
        {
            $campos['updated_at'] = date('Y-m-d H:i:s');
            $this->_update(T_CHAMADO_PLANOS, 'chamado_numero', $numero, $campos);
        }
    }

    // ------------------------------------------------------------------

    /**
     * Baixa de estoque das pecas da OS.
     * $exigir_saldo = TRUE bloqueia item sem saldo (decisao D-04).
     */
    public function baixar_estoque($numero, $usuario, $exigir_saldo = TRUE)
    {
        $pecas = $this->db->query(
            "SELECT * FROM " . T_CHAMADO_PECAS . "
              WHERE chamado_numero = ? AND excluido_em IS NULL AND NOT saiu_estoque
              ORDER BY numero_item",
            array($numero)
        )->result_array();

        $baixadas  = 0;
        $ignoradas = 0;
        $avisos    = array();

        foreach ($pecas as $p)
        {
            $saldo = $this->saldo_produto($p['produto_id']);
            $qtd   = (int) $p['quantidade'];

            if ($exigir_saldo && $saldo < $qtd)
            {
                $ignoradas++;
                $avisos[] = $p['descricao_produto'] . ': estoque ' . $saldo . ', solicitado ' . $qtd . '.';
                continue;
            }

            $anterior = $saldo;
            $posterior = $saldo - $qtd;

            $this->db->query(
                "INSERT INTO " . T_ESTOQUE_SALDOS . " (produto_id, quantidade, quantidade_consumida)
                 VALUES (?, ?, ?)
                 ON CONFLICT (produto_id)
                 DO UPDATE SET quantidade = biostech_estoque_saldos.quantidade - ?,
                               quantidade_consumida = biostech_estoque_saldos.quantidade_consumida + ?,
                               updated_at = now()",
                array((int) $p['produto_id'], $posterior, $qtd, $qtd, $qtd)
            );

            $this->_insert(T_ESTOQUE_MOVIMENTOS, array(
                'produto_id'      => (int) $p['produto_id'],
                'chamado_numero'  => $numero,
                'tipo'            => 'saida',
                'quantidade'      => $qtd,
                'saldo_anterior'  => $anterior,
                'saldo_posterior' => $posterior,
                'usuario'         => $usuario['login'],
            ));

            $mov = $this->db->query(
                "SELECT currval(pg_get_serial_sequence(?, 'id')) AS id",
                array(T_ESTOQUE_MOVIMENTOS)
            )->row_array();

            $this->_update(T_CHAMADO_PECAS, 'id', (int) $p['id'], array(
                'quantidade_atendida' => $qtd,
                'saiu_estoque'        => TRUE,
                'data_baixa'          => date('Y-m-d'),
                'movimento_id'        => (int) $mov['id'],
            ));

            $baixadas++;
        }

        if ($baixadas > 0)
        {
            $this->_update(T_CHAMADOS, 'numero', $numero, array('baixa_estoque_feita' => TRUE));
            $this->_evento($numero, 'estoque', $baixadas . ' peça(s) baixada(s) do estoque', $usuario['login']);
        }

        return array(
            'baixadas'  => $baixadas,
            'ignoradas' => $ignoradas,
            'avisos'    => $avisos,
        );
    }

    // ==================================================================
    // Reabertura e cancelamento de encerramento
    // ==================================================================

    public function reabrir($numero, $motivo, $usuario)
    {
        $c = $this->por_numero($numero);

        if (empty($c) || ! bd_bool($c['encerrado']))
        {
            return array('ok' => FALSE, 'erro' => 'Somente registros encerrados podem ser reabertos.');
        }

        $this->db->trans_start();

        $this->_update(T_CHAMADOS, 'numero', $numero, array(
            'encerrado' => FALSE,
            'reaberto'  => TRUE,
        ));

        $this->_evento($numero, 'reabertura', 'Reaberto. Motivo: ' . trim((string) $motivo), $usuario['login']);

        $this->db->trans_complete();

        return array('ok' => $this->db->trans_status(), 'erro' => NULL);
    }

    // ------------------------------------------------------------------

    public function cancelar_encerramento($numero, $usuario)
    {
        $c = $this->por_numero($numero);

        if (empty($c) || ! bd_bool($c['encerrado']))
        {
            return array('ok' => FALSE, 'erro' => $c['categoria'] . ' não está Encerrado(a).');
        }

        $quitada = $this->db->query(
            "SELECT count(*) AS total
               FROM " . T_CONTAS_RECEBER . " cr
               JOIN " . T_CONTAS_RECEBER_BAIXAS . " b ON b.conta_codigo = cr.codigo
              WHERE cr.chamado_numero = ? AND NOT cr.cancelado",
            array($numero)
        )->row_array();

        if ((int) $quitada['total'] > 0)
        {
            return array('ok' => FALSE, 'erro' => 'Conta a Receber relativa a este(a) ' . $c['categoria'] . ' já possui baixa. Cancele a baixa antes.');
        }

        $this->db->trans_start();

        $volta = ! empty($c['status_anterior']) ? (int) $c['status_anterior'] : 4;

        $this->_update(T_CHAMADOS, 'numero', $numero, array(
            'encerrado'    => FALSE,
            'reaberto'     => FALSE,
            'status_codigo'=> $volta,
            'usuario_encerramento' => NULL,
            'data_encerramento'    => NULL,
        ));

        $this->db->query(
            "UPDATE " . T_CONTAS_RECEBER . "
                SET cancelado = true, usuario_cancelamento = ?, data_cancelamento = now()
              WHERE chamado_numero = ? AND NOT cancelado",
            array($usuario['login'], $numero)
        );

        $this->_evento($numero, 'cancelamento_encerramento', 'Encerramento cancelado', $usuario['login']);

        $this->db->trans_complete();

        return array('ok' => $this->db->trans_status(), 'erro' => NULL);
    }

    // ==================================================================
    // Geracao cruzada Chamado <-> OS
    // ==================================================================

    public function gerar_par($numero, $usuario)
    {
        $c = $this->por_numero($numero);

        if (empty($c))
        {
            return array('ok' => FALSE, 'erro' => 'Registro não encontrado.');
        }

        if ( ! empty($c['numero_gerado']))
        {
            return array('ok' => FALSE, 'erro' => 'Este registro já gerou o número ' . $c['numero_gerado'] . '.');
        }

        $nova_categoria = ($c['categoria'] === 'Chamado') ? 'Ordem Serviço' : 'Chamado';
        $novo = $this->numeracao->numero_os(date('Y-m-d'));

        $this->db->trans_start();

        $this->_insert(T_CHAMADOS, array(
            'numero'         => $novo,
            'numero_par'     => $c['numero_par'],
            'categoria'      => $nova_categoria,
            'cliente_id'     => (int) $c['cliente_id'],
            'escritorio_id'  => $c['escritorio_id'],
            'data_abertura'  => date('Y-m-d'),
            'hora_abertura'  => date('H:i'),
            'status_codigo'  => 1,
            'situacao_codigo'=> 11,
            'numero_gerado'  => $numero,
            'data_geracao'   => $c['data_abertura'],
            'defeito_relatado' => $c['defeito_relatado'],
            'defeito_constatado' => $c['defeito_constatado'],
            'observacao'     => $c['observacao'],
            'usuario_cadastro' => $usuario['login'],
        ));

        $eq = $this->equipamento($numero);
        if ( ! empty($eq))
        {
            $copia = array('chamado_numero' => $novo, 'recolhido' => ($nova_categoria === 'Ordem Serviço'));
            foreach (self::$campos_equipamento as $campo)
            {
                if (array_key_exists($campo, $eq) && $campo !== 'recolhido')
                {
                    $copia[$campo] = $eq[$campo];
                }
            }
            $this->_insert(T_CHAMADO_EQUIPAMENTO, $copia);
        }

        $at = $this->atendimento($numero);
        if ( ! empty($at))
        {
            $copia = array('chamado_numero' => $novo);
            foreach (self::$campos_atendimento as $campo)
            {
                if (array_key_exists($campo, $at) && ! in_array($campo, array('atendimento_data', 'atendimento_hora', 'atendimento_hora_fim', 'solucao_data', 'solucao_hora', 'devolucao_data', 'devolucao_hora'), TRUE))
                {
                    $copia[$campo] = $at[$campo];
                }
            }
            $this->_insert(T_CHAMADO_ATENDIMENTO, $copia);
        }

        $this->_update(T_CHAMADOS, 'numero', $numero, array(
            'numero_gerado' => $novo,
            'data_geracao'  => date('Y-m-d'),
            'usuario_alteracao' => $usuario['login'],
            'data_alteracao'    => date('Y-m-d H:i:s'),
        ));

        $this->_insert(T_CHAMADO_VINCULOS, array(
            'pai_numero'   => $numero,
            'filho_numero' => $novo,
        ));

        $this->_evento($numero, 'geracao', 'Gerado ' . $nova_categoria . ' número ' . $novo, $usuario['login']);
        $this->_evento($novo, 'abertura', 'Gerado a partir de ' . $numero, $usuario['login']);

        $this->db->trans_complete();

        if ( ! $this->db->trans_status())
        {
            return array('ok' => FALSE, 'erro' => 'Não foi possível gerar o registro.');
        }

        return array('ok' => TRUE, 'numero' => $novo, 'categoria' => $nova_categoria);
    }

    // ==================================================================
    // Historico
    // ==================================================================

    public function eventos($numero)
    {
        return $this->db->query(
            "SELECT * FROM " . T_CHAMADO_EVENTOS . "
              WHERE chamado_numero = ? ORDER BY created_at DESC, id DESC",
            array($numero)
        )->result_array();
    }

    public function log($numero)
    {
        return $this->db->query(
            "SELECT * FROM " . T_CHAMADO_LOG . "
              WHERE chamado_numero = ? ORDER BY created_at DESC, id DESC LIMIT 300",
            array($numero)
        )->result_array();
    }

    // ==================================================================
    // Autocomplete
    // ==================================================================

    public function buscar_clientes($termo, $limite = 20)
    {
        $sql = "SELECT id, nome, cpf_cnpj, cidade, uf,
                       id AS codigo,
                       COALESCE(NULLIF(contato, ''), NULLIF(celular, ''), NULLIF(telefone, '')) AS fone
                  FROM " . T_CLIENTES . "
                 WHERE nome ILIKE ? OR cpf_cnpj ILIKE ?
                 ORDER BY nome
                 LIMIT " . (int) $limite;

        $t = '%' . $termo . '%';
        return $this->db->query($sql, array($t, $t))->result_array();
    }

    public function buscar_equipamentos($termo, $limite = 20)
    {
        $sql = "SELECT e.numero_serie AS id,
                       e.numero_serie AS nome,
                       e.numero_serie,
                       e.descricao AS detalhe,
                       e.descricao,
                       e.configuracao,
                       e.tipo_codigo,
                       d.nome AS tipo_nome
                  FROM " . T_EQUIPAMENTOS . " e
                  LEFT JOIN " . T_DOMINIOS . " d
                         ON d.tipo = 'tipo_equipamento' AND d.codigo = e.tipo_codigo
                 WHERE e.numero_serie ILIKE ? OR e.descricao ILIKE ?
                 ORDER BY e.numero_serie
                 LIMIT " . (int) $limite;

        $t = '%' . $termo . '%';
        return $this->db->query($sql, array($t, $t))->result_array();
    }

    // ------------------------------------------------------------------

    public function equipamento_cadastro($serie)
    {
        $serie = $this->nullify($serie);

        if ($serie === NULL)
        {
            return array();
        }

        $sql = "SELECT e.*, d.nome AS tipo_nome
                  FROM " . T_EQUIPAMENTOS . " e
                  LEFT JOIN " . T_DOMINIOS . " d
                         ON d.tipo = 'tipo_equipamento' AND d.codigo = e.tipo_codigo
                 WHERE e.numero_serie = ?
                 LIMIT 1";

        $row = $this->db->query($sql, array($serie))->row_array();

        return $row ? $row : array();
    }

    public function buscar_produtos($termo, $limite = 20, $cliente_id = NULL)
    {
        $sql = "SELECT p.id, p.descricao, p.codigo, p.unidade,
                       COALESCE(e.valor_venda, p.valor_venda) AS valor_venda,
                       p.valor_venda AS valor_tabela,
                       p.valor_compra,
                       CASE WHEN e.produto_id IS NULL THEN 0 ELSE 1 END AS especial,
                       COALESCE(es.quantidade, 0) AS saldo
                  FROM " . T_PRODUTOS . " p
                  LEFT JOIN " . T_CLIENTES_ESPECIAIS . " e
                         ON e.produto_id = p.id AND e.cliente_id = ?
                  LEFT JOIN " . T_ESTOQUE_SALDOS . " es ON es.produto_id = p.id
                 WHERE p.descricao ILIKE ? OR p.codigo ILIKE ?
                 ORDER BY p.descricao
                 LIMIT " . (int) $limite;

        $t = '%' . $termo . '%';
        return $this->db->query($sql, array((int) $cliente_id, $t, $t))->result_array();
    }

    // ==================================================================
    // Helpers internos
    // ==================================================================

    /** Distribui o total em N parcelas (RN-194). */
    public function distribuir($total, $qtd)
    {
        $total = round((float) $total, 2);
        $qtd   = (int) $qtd;

        if ($qtd <= 0)
        {
            return array();
        }

        $base = round($total / $qtd, 2);
        $soma = round($base * $qtd, 2);
        $dif  = round($total - $soma, 2);

        $valores = array_fill(0, $qtd, $base);

        if ($dif > 0)
        {
            $valores[0] = round($base + $dif, 2);
        }
        elseif ($dif < 0)
        {
            $valores[$qtd - 1] = round($base + $dif, 2);
        }

        return $valores;
    }

    // ------------------------------------------------------------------

    /**
     * Retorna a mensagem de bloqueio quando o registro esta concluido ou
     * encerrado; NULL quando ainda pode ser alterado.
     */
    private function _bloqueio_concluido($numero)
    {
        $c = $this->por_numero($numero);

        if (empty($c))
        {
            return 'Registro não encontrado.';
        }

        if (bd_bool($c['encerrado']) || in_array((int) $c['status_codigo'], array(4, 5), TRUE))
        {
            return 'Registro concluído/encerrado não pode ser alterado.';
        }

        return NULL;
    }

    // ------------------------------------------------------------------

    private function _garantir_equipamento($serie, $cliente_id)
    {
        $serie = $this->nullify($serie);

        if ($serie === NULL)
        {
            return;
        }

        $existe = $this->db->query(
            "SELECT numero_serie FROM " . T_EQUIPAMENTOS . " WHERE numero_serie = ?",
            array($serie)
        )->row_array();

        if (empty($existe))
        {
            $this->_insert(T_EQUIPAMENTOS, array(
                'numero_serie' => $serie,
                'cliente_id'   => $cliente_id ? (int) $cliente_id : NULL,
            ));
        }
    }

    // ------------------------------------------------------------------

    private function _insert($tabela, $dados)
    {
        $colunas = array();
        $marcas  = array();
        $params  = array();

        foreach ($dados as $coluna => $valor)
        {
            $colunas[] = $coluna;
            $marcas[]  = '?';
            $params[]  = $this->_valor($valor);
        }

        $sql = "INSERT INTO {$tabela} (" . implode(', ', $colunas) . ")
                VALUES (" . implode(', ', $marcas) . ")";

        $this->db->query($sql, $params);
    }

    // ------------------------------------------------------------------

    private function _update($tabela, $chave, $valor_chave, $dados)
    {
        if (empty($dados))
        {
            return;
        }

        $sets   = array();
        $params = array();

        foreach ($dados as $coluna => $valor)
        {
            $sets[]   = "$coluna = ?";
            $params[] = $this->_valor($valor);
        }

        $params[] = $valor_chave;

        $sql = "UPDATE {$tabela} SET " . implode(', ', $sets) . " WHERE {$chave} = ?";
        $this->db->query($sql, $params);
    }

    // ------------------------------------------------------------------

    private function _valor($valor)
    {
        if (is_bool($valor))
        {
            return $valor ? 'true' : 'false';
        }

        return $valor;
    }

    // ------------------------------------------------------------------

    private function _evento($numero, $tipo, $descricao, $usuario, $dados = NULL)
    {
        $this->db->query(
            "INSERT INTO " . T_CHAMADO_EVENTOS . " (chamado_numero, tipo, descricao, usuario, dados)
             VALUES (?, ?, ?, ?, ?::jsonb)",
            array(
                $numero,
                $tipo,
                $descricao,
                $usuario,
                $dados === NULL ? NULL : json_encode($dados),
            )
        );

        $row = $this->db->query("SELECT currval(pg_get_serial_sequence(?, 'id')) AS id",
            array(T_CHAMADO_EVENTOS))->row_array();

        return $row ? (int) $row['id'] : NULL;
    }

    // ------------------------------------------------------------------

    private function _diff($numero, $antes, $depois, $evento_id, $usuario)
    {
        foreach ($depois as $campo => $novo)
        {
            if ( ! array_key_exists($campo, $antes))
            {
                continue;
            }

            $velho = $antes[$campo];

            if ($this->_igual($velho, $novo))
            {
                continue;
            }

            $this->db->query(
                "INSERT INTO " . T_CHAMADO_LOG . "
                    (chamado_numero, evento_id, campo, valor_anterior, valor_novo, usuario)
                 VALUES (?, ?, ?, ?, ?, ?)",
                array(
                    $numero,
                    $evento_id,
                    $campo,
                    $velho === NULL ? NULL : (string) $velho,
                    $novo === NULL ? NULL : (string) $novo,
                    $usuario,
                )
            );
        }
    }

    // ------------------------------------------------------------------

    private function _igual($a, $b)
    {
        if (($a === NULL || $a === '') && ($b === NULL || $b === ''))
        {
            return TRUE;
        }

        if (is_bool($b))
        {
            return bd_bool($a) === $b;
        }

        return (string) $a === (string) $b;
    }

    // ------------------------------------------------------------------

    public function nullify($valor)
    {
        if ($valor === NULL)
        {
            return NULL;
        }

        $valor = trim((string) $valor);

        return $valor === '' ? NULL : $valor;
    }

    public function inteiro_ou_nulo($valor)
    {
        if ($valor === NULL || $valor === '' || $valor === FALSE)
        {
            return NULL;
        }

        return (int) $valor;
    }

    public function dinheiro($valor)
    {
        return number_format((float) $valor, 2, '.', '');
    }

    public function funcionario_id($usuario)
    {
        if ( ! empty($usuario['funcionario_id']))
        {
            return (int) $usuario['funcionario_id'];
        }

        // sessoes antigas nao tem a chave: busca no banco
        $row = $this->db->query(
            "SELECT funcionario_id FROM " . T_USUARIOS . " WHERE id = ?",
            array((int) $usuario['id'])
        )->row_array();

        return ($row && $row['funcionario_id'] !== NULL) ? (int) $row['funcionario_id'] : NULL;
    }
}
