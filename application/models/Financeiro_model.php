<?php
/**
 * Financeiro_model - contas a pagar/receber, baixas, movimentos bancarios,
 * caixa, cheques, balanco, cadastros de apoio e relatorios.
 *
 * Regras principais (ver docs/10-regras-financeiro.md):
 *  - titulos de contas a pagar usam a numeracao CP; contas a receber usam CR;
 *  - baixa de titulo grava a baixa, atualiza a situacao e pode gerar movimento
 *    bancario;
 *  - estorno de baixa remove a baixa e reabre o titulo;
 *  - titulo cancelado nao pode ser baixado;
 *  - caixa: saldo de abertura + entradas - saidas = fechamento; quando o dia
 *    tem a linha "saldo anterior" dentro das entradas, o fechamento e
 *    entradas - saidas (o legado ja inclui a abertura nas entradas);
 *  - movimento bancario recalcula o saldo da conta (C soma, D subtrai).
 */
class Financeiro_model extends MY_Model
{
    /** cadastros simples: tipo => tabela, chave e colunas editaveis */
    private $cadastros = array(
        'bancos' => array(
            'tabela' => T_FIN_BANCOS, 'pk' => 'codigo',
            'colunas' => array('codigo', 'nome'),
        ),
        'agencias' => array(
            'tabela' => T_FIN_AGENCIAS, 'pk' => 'id',
            'colunas' => array('banco_codigo', 'agencia', 'nome', 'endereco', 'bairro',
                               'cep', 'cidade', 'uf', 'telefone1', 'telefone2', 'fax', 'contato'),
        ),
        'contas' => array(
            'tabela' => T_FIN_CONTAS, 'pk' => 'id',
            'colunas' => array('banco_codigo', 'agencia', 'conta', 'titular',
                               'valor_limite', 'valor_real'),
        ),
        'cartoes' => array(
            'tabela' => T_FIN_CARTOES, 'pk' => 'codigo',
            'colunas' => array('codigo', 'nome'),
        ),
        'centros' => array(
            'tabela' => T_FIN_CENTROS_CUSTO, 'pk' => 'codigo',
            'colunas' => array('codigo', 'nome'),
        ),
        'naturezas' => array(
            'tabela' => T_FIN_NATUREZAS, 'pk' => 'codigo',
            'colunas' => array('codigo', 'nome'),
        ),
        'status' => array(
            'tabela' => T_FIN_STATUS_PAGAMENTO, 'pk' => 'codigo',
            'colunas' => array('codigo', 'nome'),
        ),
        'periodicidades' => array(
            'tabela' => T_FIN_PERIODICIDADES, 'pk' => 'codigo',
            'colunas' => array('codigo', 'nome'),
        ),
        'despesas' => array(
            'tabela' => T_FIN_DESPESAS_FIXAS, 'pk' => 'codigo',
            'colunas' => array('codigo', 'nome', 'natureza_codigo', 'periodicidade',
                               'centro_custo', 'fornecedor_codigo', 'valor',
                               'dia_vencimento', 'observacao', 'ativo'),
        ),
    );

    public function __construct()
    {
        parent::__construct();
        $this->load->library('numeracao');
    }

    // ==================================================================
    // Dominios e cadastros
    // ==================================================================

    public function dominios($tipo)
    {
        return $this->db->query(
            "SELECT codigo, nome FROM " . T_DOMINIOS . "
              WHERE tipo = ? AND ativo
              ORDER BY ordem, codigo",
            array($tipo)
        )->result_array();
    }

    public function bancos()
    {
        return $this->db->query(
            "SELECT * FROM " . T_FIN_BANCOS . " WHERE ativo ORDER BY nome"
        )->result_array();
    }

    public function agencias($banco = NULL)
    {
        $sql = "SELECT a.*, b.nome AS banco_nome
                  FROM " . T_FIN_AGENCIAS . " a
                  LEFT JOIN " . T_FIN_BANCOS . " b ON b.codigo = a.banco_codigo
                 WHERE a.ativo";
        $params = array();

        if ($banco !== NULL && $banco !== '')
        {
            $sql .= " AND a.banco_codigo = ?";
            $params[] = $banco;
        }

        return $this->db->query($sql . " ORDER BY a.banco_codigo, a.agencia", $params)->result_array();
    }

    public function contas_bancarias($banco = NULL)
    {
        $sql = "SELECT c.*, b.nome AS banco_nome
                  FROM " . T_FIN_CONTAS . " c
                  LEFT JOIN " . T_FIN_BANCOS . " b ON b.codigo = c.banco_codigo
               LEFT JOIN " . T_FIN_AGENCIAS . " ag ON ag.banco_codigo = c.banco_codigo AND ag.agencia = c.agencia
              WHERE c.ativo";
        $params = array();

        if ($banco !== NULL && $banco !== '')
        {
            $sql .= " AND c.banco_codigo = ?";
            $params[] = $banco;
        }

        return $this->db->query($sql . " ORDER BY c.banco_codigo, c.conta", $params)->result_array();
    }

    public function cartoes()
    {
        return $this->db->query("SELECT * FROM " . T_FIN_CARTOES . " WHERE ativo ORDER BY nome")->result_array();
    }

    public function centros_custo()
    {
        return $this->db->query("SELECT * FROM " . T_FIN_CENTROS_CUSTO . " WHERE ativo ORDER BY nome")->result_array();
    }

    public function setores()
    {
        return $this->db->query(
            "SELECT id, nome FROM " . T_SETORES . " WHERE ativo ORDER BY nome"
        )->result_array();
    }

    public function naturezas()
    {
        return $this->db->query("SELECT * FROM " . T_FIN_NATUREZAS . " WHERE ativo ORDER BY nome")->result_array();
    }

    public function status_pagamento()
    {
        return $this->db->query("SELECT * FROM " . T_FIN_STATUS_PAGAMENTO . " WHERE ativo ORDER BY nome")->result_array();
    }

    public function periodicidades()
    {
        return $this->db->query("SELECT * FROM " . T_FIN_PERIODICIDADES . " WHERE ativo ORDER BY nome")->result_array();
    }

    public function despesas_fixas()
    {
        return $this->db->query(
            "SELECT d.*, c.nome AS centro_nome, f.razao_social AS fornecedor_nome
               FROM " . T_FIN_DESPESAS_FIXAS . " d
               LEFT JOIN " . T_FIN_CENTROS_CUSTO . " c ON c.codigo = d.centro_custo
               LEFT JOIN " . T_FORNECEDORES . " f ON f.codigo = d.fornecedor_codigo
              WHERE d.ativo
              ORDER BY d.nome"
        )->result_array();
    }

    public function buscar_fornecedores($termo, $limite = 20)
    {
        $termo = '%' . str_replace(array('%', '_'), array('\%', '\_'), trim((string) $termo)) . '%';

        return $this->db->query(
            "SELECT codigo AS id, razao_social AS nome, cnpj, cidade, uf, contato, fone
               FROM " . T_FORNECEDORES . "
              WHERE ativo AND (razao_social ILIKE ? OR nome_fantasia ILIKE ? OR cnpj ILIKE ? OR codigo::text ILIKE ?)
              ORDER BY razao_social
              LIMIT " . (int) $limite,
            array($termo, $termo, $termo, $termo)
        )->result_array();
    }

    public function buscar_clientes($termo, $limite = 20)
    {
        $termo = '%' . str_replace(array('%', '_'), array('\%', '\_'), trim((string) $termo)) . '%';

        return $this->db->query(
            "SELECT id, id AS codigo, nome, cpf_cnpj AS cnpj, cidade, uf, contato,
                    COALESCE(NULLIF(telefone, ''), celular) AS fone
               FROM " . T_CLIENTES . "
              WHERE nome ILIKE ? OR fantasia ILIKE ? OR cpf_cnpj ILIKE ?
              ORDER BY nome
              LIMIT " . (int) $limite,
            array($termo, $termo, $termo)
        )->result_array();
    }

    // ------------------------------------------------------------------

    public function cadastro_todos($tipo)
    {
        $cfg = $this->_cadastro($tipo);

        if ($cfg === NULL)
        {
            return array();
        }

        $ordem = $cfg['pk'] === 'codigo' ? 'codigo' : $cfg['pk'];

        if ($tipo === 'agencias')
        {
            return $this->agencias();
        }

        if ($tipo === 'contas')
        {
            return $this->contas_bancarias();
        }

        return $this->db->query(
            "SELECT * FROM " . $cfg['tabela'] . " ORDER BY " . $ordem
        )->result_array();
    }

    public function cadastro_contar($tipo)
    {
        $cfg = $this->_cadastro($tipo);

        if ($cfg === NULL)
        {
            return 0;
        }

        $row = $this->db->query(
            "SELECT count(*) AS n FROM " . $cfg['tabela']
        )->row_array();

        return (int) $row['n'];
    }

    public function cadastro_por_id($tipo, $id)
    {
        $cfg = $this->_cadastro($tipo);

        if ($cfg === NULL)
        {
            return NULL;
        }

        return $this->db->query(
            "SELECT * FROM " . $cfg['tabela'] . " WHERE " . $cfg['pk'] . " = ?",
            array($id)
        )->row_array();
    }

    public function salvar_cadastro($tipo, $dados, $id = NULL)
    {
        $cfg = $this->_cadastro($tipo);

        if ($cfg === NULL)
        {
            return $this->_erro('Cadastro inválido.');
        }

        $registro = array();

        foreach ($cfg['colunas'] as $coluna)
        {
            if (array_key_exists($coluna, $dados))
            {
                $registro[$coluna] = $this->_vazio($dados[$coluna]) ? NULL : $dados[$coluna];
            }
        }

        // Conversao de valores monetarios e booleanos dos cadastros.
        if ($tipo === 'contas')
        {
            foreach (array('valor_limite', 'valor_real') as $campo)
            {
                if (array_key_exists($campo, $registro))
                {
                    $registro[$campo] = $this->_dec($registro[$campo]);
                }
            }
        }

        if ($tipo === 'despesas')
        {
            foreach (array('natureza_codigo', 'periodicidade', 'centro_custo',
                           'fornecedor_codigo', 'dia_vencimento') as $campo)
            {
                if (array_key_exists($campo, $registro))
                {
                    $registro[$campo] = $this->_int($registro[$campo]);
                }
            }

            $valor = $this->_dec($this->_v($registro, 'valor'));
            $registro['valor'] = $valor === NULL ? 0 : $valor;
            $registro['ativo'] = ! $this->_vazio($this->_v($dados, 'ativo'));
        }

        if ($cfg['pk'] === 'codigo')
        {
            if ($id === NULL)
            {
                // O codigo e textual (ex.: bancos "237", "dm", "DMINS").
                $chave = trim((string) $this->_v($registro, 'codigo'));

                if ($chave === '')
                {
                    return $this->_erro('Informe o código.');
                }
            }
            else
            {
                $chave = (string) $id;
                unset($registro['codigo']);
            }

            if ($this->_vazio($this->_v($registro, 'nome')))
            {
                return $this->_erro('Informe o nome.');
            }

            $existe = $this->db->query(
                "SELECT 1 FROM " . $cfg['tabela'] . " WHERE " . $cfg['pk'] . "::text = ?",
                array($chave)
            )->row_array();

            if (empty($existe))
            {
                $registro['codigo'] = $chave;
                $this->_inserir($cfg['tabela'], $registro);
            }
            else
            {
                $this->_atualizar($cfg['tabela'], $chave, $registro, $cfg['pk']);
            }

            return $this->_ok();
        }

        // Chaves seriais (agencias/contas/despesas).
        if ($cfg['pk'] === 'id' && $tipo !== 'despesas')
        {
            if ($id === NULL)
            {
                $this->_inserir($cfg['tabela'], $registro);
            }
            else
            {
                $this->_atualizar($cfg['tabela'], $id, $registro, 'id');
            }

            return $this->_ok();
        }

        // despesas fixas usam codigo informado pelo usuario.
        $chave = $this->_int($this->_v($registro, 'codigo'));

        if ($chave === NULL)
        {
            return $this->_erro('Informe o código.');
        }

        unset($registro['codigo']);

        $existe = $this->db->query(
            "SELECT 1 FROM " . $cfg['tabela'] . " WHERE codigo = ?",
            array($chave)
        )->row_array();

        if (empty($existe))
        {
            $registro['codigo'] = $chave;
            $this->_inserir($cfg['tabela'], $registro);
        }
        else
        {
            $this->_atualizar($cfg['tabela'], $chave, $registro, 'codigo');
        }

        return $this->_ok();
    }

    public function excluir_cadastro($tipo, $id)
    {
        $cfg = $this->_cadastro($tipo);

        if ($cfg === NULL)
        {
            return $this->_erro('Cadastro inválido.');
        }

        $uso = $this->_cadastro_em_uso($tipo, $id);

        if ($uso !== NULL)
        {
            return $this->_erro('Não é possível excluir: ' . $uso . '.');
        }

        $this->db->query(
            "DELETE FROM " . $cfg['tabela'] . " WHERE " . $cfg['pk'] . " = ?",
            array($id)
        );

        return $this->_ok();
    }

    private function _cadastro($tipo)
    {
        return isset($this->cadastros[$tipo]) ? $this->cadastros[$tipo] : NULL;
    }

    private function _cadastro_em_uso($tipo, $id)
    {
        $checagens = array(
            'bancos' => array(
                array(T_FIN_AGENCIAS, 'banco_codigo', 'agência cadastrada'),
                array(T_FIN_CONTAS, 'banco_codigo', 'conta bancaria cadastrada'),
                array(T_FIN_MOVIMENTOS, 'banco_codigo', 'movimento bancario'),
                array(T_FIN_CHEQUES, 'banco_codigo', 'cheque'),
            ),
            'contas' => array(
                array(T_FIN_MOVIMENTOS, 'conta', 'movimento bancario'),
                array(T_FIN_CHEQUES, 'conta', 'cheque'),
            ),
            'centros' => array(
                array(T_CONTAS_PAGAR, 'centro_custo', 'conta a pagar'),
                array(T_CONTAS_RECEBER, 'codigo_centro_custo', 'conta a receber'),
                array(T_FIN_DESPESAS_FIXAS, 'centro_custo', 'despesa fixa'),
            ),
            'cartoes' => array(),
            'naturezas' => array(
                array(T_FIN_DESPESAS_FIXAS, 'natureza_codigo', 'despesa fixa'),
            ),
            'periodicidades' => array(
                array(T_FIN_DESPESAS_FIXAS, 'periodicidade', 'despesa fixa'),
            ),
        );

        if ( ! isset($checagens[$tipo]))
        {
            return NULL;
        }

        foreach ($checagens[$tipo] as $c)
        {
            list($tabela, $coluna, $rotulo) = $c;
            $row = $this->db->query(
                "SELECT 1 FROM " . $tabela . " WHERE " . $coluna . " = ? LIMIT 1",
                array($id)
            )->row_array();

            if ( ! empty($row))
            {
                return $rotulo;
            }
        }

        return NULL;
    }

    // ==================================================================
    // Contas a pagar
    // ==================================================================

    public function contas_pagar($filtros = array(), $pagina = 1, $por_pagina = 30)
    {
        $params = array();
        $where = $this->_where_cp($filtros, $params);
        $offset = (max(1, (int) $pagina) - 1) * (int) $por_pagina;

        return $this->db->query(
            "SELECT p.*, f.razao_social AS fornecedor_nome, c.nome AS centro_custo_nome,
                    (SELECT count(*) FROM " . T_CONTAS_PAGAR_BAIXAS . " b
                      WHERE b.conta_pagar_id = p.id) AS qtd_baixas,
                    (SELECT p1.id FROM " . T_CONTAS_PAGAR . " p1
                      WHERE p1.numero = p.numero AND p1.parcela = 1 LIMIT 1) AS id_primeira,
                    COALESCE((SELECT sum(b.valor_pago) FROM " . T_CONTAS_PAGAR_BAIXAS . " b
                      WHERE b.conta_pagar_id = p.id), p.valor_baixado) AS valor_pago,
                    (SELECT max(b.data_pagamento) FROM " . T_CONTAS_PAGAR_BAIXAS . " b
                      WHERE b.conta_pagar_id = p.id) AS data_pagamento
               FROM " . T_CONTAS_PAGAR . " p
               LEFT JOIN " . T_FORNECEDORES . " f ON f.codigo = p.fornecedor_codigo
               LEFT JOIN " . T_FIN_CENTROS_CUSTO . " c ON c.codigo = p.centro_custo
              WHERE " . $where . "
              ORDER BY p.numero DESC, p.parcela ASC
              LIMIT " . (int) $por_pagina . " OFFSET " . (int) $offset,
            $params
        )->result_array();
    }

    public function contar_contas_pagar($filtros = array())
    {
        $params = array();
        $where = $this->_where_cp($filtros, $params);

        $row = $this->db->query(
            "SELECT count(*) AS total, COALESCE(sum(p.valor), 0) AS valor
               FROM " . T_CONTAS_PAGAR . " p
               LEFT JOIN " . T_FORNECEDORES . " f ON f.codigo = p.fornecedor_codigo
               LEFT JOIN " . T_FIN_CENTROS_CUSTO . " c ON c.codigo = p.centro_custo
              WHERE " . $where,
            $params
        )->row_array();

        return array('total' => (int) $row['total'], 'valor' => (float) $row['valor']);
    }

    public function conta_pagar($id)
    {
        return $this->db->query(
            "SELECT p.*, f.razao_social AS fornecedor_nome, f.cnpj AS fornecedor_cnpj,
                    f.cidade AS fornecedor_cidade, f.contato AS fornecedor_contato,
                    f.fone AS fornecedor_fone, c.nome AS centro_custo_nome,
                    bk.nome AS banco_nome, ag.nome AS agencia_nome,
                    cb.titular AS conta_titular, cb.id AS conta_bancaria_id
               FROM " . T_CONTAS_PAGAR . " p
               LEFT JOIN " . T_FORNECEDORES . " f ON f.codigo = p.fornecedor_codigo
               LEFT JOIN " . T_FIN_CENTROS_CUSTO . " c ON c.codigo = p.centro_custo
               LEFT JOIN " . T_FIN_BANCOS . " bk ON bk.codigo = p.banco
               LEFT JOIN " . T_FIN_AGENCIAS . " ag ON ag.banco_codigo = p.banco AND ag.agencia = p.agencia
               LEFT JOIN " . T_FIN_CONTAS . " cb ON cb.banco_codigo = p.banco
                                              AND cb.agencia = p.agencia
                                              AND cb.conta = p.conta
              WHERE p.id = ?",
            array($id)
        )->row_array();
    }

    public function id_primeira_parcela($numero)
    {
        $row = $this->db->query(
            "SELECT id FROM " . T_CONTAS_PAGAR . " WHERE numero = ? AND parcela = 1 LIMIT 1",
            array((int) $numero)
        )->row_array();

        return ! empty($row['id']) ? (int) $row['id'] : NULL;
    }

    // ------------------------------------------------------------------

    public function parcela_vizinha_id($numero, $parcela, $direcao)
    {
        if ($direcao === 'proxima')
        {
            $sql = "WHERE numero = ? AND parcela > ? ORDER BY parcela ASC LIMIT 1";
            $params = array((int) $numero, (int) $parcela);
        }
        else
        {
            $sql = "WHERE numero = ? AND parcela < ? ORDER BY parcela DESC LIMIT 1";
            $params = array((int) $numero, (int) $parcela);
        }

        $row = $this->db->query(
            "SELECT id FROM " . T_CONTAS_PAGAR . " " . $sql,
            $params
        )->row_array();

        return ! empty($row['id']) ? (int) $row['id'] : NULL;
    }

    // ------------------------------------------------------------------

    public function parcelas_conta_pagar($numero)
    {
        return $this->db->query(
            "SELECT * FROM " . T_CONTAS_PAGAR . "
              WHERE numero = ?
              ORDER BY parcela",
            array((int) $numero)
        )->result_array();
    }

    // ------------------------------------------------------------------

    public function conta_pagar_tem_baixas($numero)
    {
        $row = $this->db->query(
            "SELECT count(*) AS n FROM " . T_CONTAS_PAGAR_BAIXAS . " WHERE numero = ?",
            array((int) $numero)
        )->row_array();

        return ! empty($row['n']);
    }

    // ------------------------------------------------------------------

    /**
     * Regera todas as parcelas de um titulo a partir da quantidade e do prazo
     * informados. Replica a logica do F_CONTAS_PAGAR_03 do Access: rateio com
     * a sobra na ultima parcela e vencimento calculado sobre a data de emissao.
     */
    public function gerar_parcelas_conta_pagar($id, $dados, $usuario)
    {
        $conta = $this->conta_pagar($id);

        if (empty($conta))
        {
            return $this->_erro('Título não encontrado.');
        }

        if ((int) $conta['situacao'] !== 1)
        {
            return $this->_erro('Somente titulos em aberto podem ter as parcelas regeradas.');
        }

        if ($this->conta_pagar_tem_baixas($conta['numero']))
        {
            return $this->_erro('Este título já possui parcelas baixadas e não pode ser regerado.');
        }

        $parcelas = (int) $this->_dec($this->_v($dados, 'parcelas'));
        $parcelas = $parcelas > 0 ? $parcelas : 1;

        $intervalo = (int) $this->_dec($this->_v($dados, 'intervalo_dias'));
        $intervalo = $intervalo > 0 ? $intervalo : 30;

        $soma = $this->db->query(
            "SELECT COALESCE(sum(valor), 0) AS total FROM " . T_CONTAS_PAGAR . " WHERE numero = ?",
            array($conta['numero'])
        )->row_array();

        $total = round((float) $soma['total'], 2);

        if ($total <= 0)
        {
            return $this->_erro('O título não possui valor para gerar parcelas.');
        }

        $emissao = $this->_data($conta['emissao']) ?: date('Y-m-d');
        $centavos = (int) round($total * 100);
        $baseCent = (int) floor($centavos / $parcelas);
        $ultimoCent = $centavos - $baseCent * ($parcelas - 1);

        $this->db->trans_begin();

        try
        {
            $this->db->query(
                "DELETE FROM " . T_CONTAS_PAGAR_LOG . " WHERE conta_pagar_numero = ?",
                array($conta['numero'])
            );
            $this->db->query(
                "DELETE FROM " . T_CONTAS_PAGAR . " WHERE numero = ?",
                array($conta['numero'])
            );

            $primeiroId = NULL;

            $copiar = array(
                'fornecedor_codigo', 'portador_setor', 'emissao', 'lancamento',
                'forma_recebimento', 'documento_recebimento', 'centro_custo',
                'documento', 'historico', 'banco', 'agencia', 'conta', 'portador',
                'ret_caixa', 'data_caixa', 'origem', 'origem_id', 'tipo', 'posicao',
                'usuario_cadastro', 'data_cadastro',
            );

            for ($i = 1; $i <= $parcelas; $i++)
            {
                $reg = array();

                foreach ($copiar as $campo)
                {
                    if (array_key_exists($campo, $conta))
                    {
                        $reg[$campo] = $conta[$campo];
                    }
                }

                $reg['numero']         = (int) $conta['numero'];
                $reg['parcela']        = $i;
                $reg['total_parcelas'] = $parcelas;
                $reg['valor']          = round(($i === $parcelas ? $ultimoCent : $baseCent) / 100, 2);
                $reg['vencimento']     = date('Y-m-d', strtotime($emissao . ' +' . ($i * $intervalo) . ' days'));
                $reg['situacao']       = 1;
                $reg['usuario_alteracao'] = isset($usuario['login']) ? $usuario['login'] : NULL;
                $reg['data_alteracao'] = date('Y-m-d H:i:s');

                $this->_inserir(T_CONTAS_PAGAR, $reg);

                if ($i === 1) { $primeiroId = $this->db->insert_id(); }
            }

            $this->_log_cp($conta['numero'], 1, 'A', array(
                'geracao' => array(
                    'parcelas'  => $parcelas,
                    'intervalo' => $intervalo,
                    'valor'     => $total,
                    'usuario'   => isset($usuario['login']) ? $usuario['login'] : NULL,
                ),
            ), $usuario);

            $this->db->trans_commit();

            return $this->_ok('Parcelas geradas: ' . $parcelas . '.', array(
                'id'     => $primeiroId ? $primeiroId : $id,
                'numero' => $conta['numero'],
            ));
        }
        catch (Exception $e)
        {
            $this->db->trans_rollback();
            return $this->_erro('Erro ao gerar parcelas: ' . $e->getMessage(), FALSE);
        }
    }

    public function salvar_conta_pagar($dados, $usuario, $id = NULL, $transacao = TRUE)
    {
        if ($transacao)
        {
            $this->db->trans_begin();
        }

        try
        {
            if ($id !== NULL)
            {
                $antes = $this->conta_pagar($id);

                if (empty($antes))
                {
                    return $this->_erro('Título não encontrado.', $transacao);
                }

                $registro = $this->_campos_cp($dados);
                $this->_atualizar(T_CONTAS_PAGAR, $id, $registro, 'id');

                $this->_log_alteracoes($antes, $registro, $usuario);

                if ($transacao) { $this->db->trans_commit(); }
                return $this->_ok('Título atualizado.', array('id' => $id, 'numero' => $antes['numero']));
            }

            $valor = $this->_dec($this->_v($dados, 'valor'));

            if ($valor === NULL || $valor < 0)
            {
                return $this->_erro('Informe o valor do título.', $transacao);
            }

            $parcelas = (int) $this->_v($dados, 'parcelas');
            $parcelas = max(1, min(12, $parcelas ? $parcelas : 1));
            $intervalo = (int) $this->_v($dados, 'intervalo_dias');
            $intervalo = $intervalo > 0 ? $intervalo : 30;

            $vencimento = $this->_data($this->_v($dados, 'vencimento'));
            $vencimento = $vencimento !== NULL ? $vencimento : date('Y-m-d');

            $numero = (int) $this->numeracao->proximo('CP');
            $base = floor(($valor * 100) / $parcelas) / 100;

            for ($i = 1; $i <= $parcelas; $i++)
            {
                $reg = $this->_campos_cp($dados);
                $reg['numero'] = $numero;
                $reg['parcela'] = $i;
                $reg['total_parcelas'] = $parcelas;
                $reg['valor'] = ($i === $parcelas)
                    ? round($valor - ($base * ($parcelas - 1)), 2)
                    : $base;
                $reg['vencimento'] = date('Y-m-d', strtotime($vencimento . ' +' . (($i - 1) * $intervalo) . ' days'));
                $reg['lancamento'] = $reg['lancamento'] !== NULL ? $reg['lancamento'] : date('Y-m-d');
                $reg['origem'] = 'manual';
                $reg['origem_id'] = (string) $numero;
                $reg['usuario_cadastro'] = $usuario['login'];
                $reg['data_cadastro'] = date('Y-m-d H:i:s');
                $reg['situacao'] = 1;

                $this->_inserir(T_CONTAS_PAGAR, $reg);
            }

            $this->_log_cp($numero, 1, 'I', array(
                'criacao' => array(
                    'valor' => $valor,
                    'parcelas' => $parcelas,
                    'vencimento' => $vencimento,
                    'usuario' => $usuario['login'],
                ),
            ), $usuario);

            if ($transacao) { $this->db->trans_commit(); }

            return $this->_ok('Título ' . $numero . ' criado.', array('numero' => $numero));
        }
        catch (Exception $e)
        {
            if ($transacao) { $this->db->trans_rollback(); }
            return $this->_erro('Erro ao salvar título: ' . $e->getMessage(), FALSE);
        }
    }

    public function baixar_conta_pagar($id, $dados, $usuario, $transacao = TRUE)
    {
        if ($transacao)
        {
            $this->db->trans_begin();
        }

        try
        {
            $conta = $this->conta_pagar($id);

            if (empty($conta))
            {
                return $this->_erro('Título não encontrado.', $transacao);
            }

            if ((int) $conta['situacao'] === 2)
            {
                return $this->_erro('Título já está baixado.', $transacao);
            }

            if ((int) $conta['situacao'] === 3 || $this->_bool($this->_v($conta, 'cancelado')))
            {
                return $this->_erro('Título cancelado não pode ser baixado.', $transacao);
            }

            $multa = max(0, (float) $this->_dec($this->_v($dados, 'multa')));
            $juros = max(0, (float) $this->_dec($this->_v($dados, 'juros')));
            $desconto = max(0, (float) $this->_dec($this->_v($dados, 'desconto')));
            $data_pagamento = $this->_data($this->_v($dados, 'data_pagamento'));
            $data_pagamento = $data_pagamento !== NULL ? $data_pagamento : date('Y-m-d');

            // Valor pago e sempre calculado no servidor; campo nao pode ser alterado.
            $valor_pago = max(0, (float) $conta['valor'] + $multa + $juros - $desconto);

            $this->db->query(
                "INSERT INTO " . T_CONTAS_PAGAR_BAIXAS . "
                    (conta_pagar_id, numero, parcela, data_pagamento, multa, juros,
                     desconto, valor_atualizado, valor_pago, saldo_caixa, saldo_conta,
                     conta_codigo, arquivada)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, false)
                 ON CONFLICT (numero, parcela) DO UPDATE SET
                    conta_pagar_id = EXCLUDED.conta_pagar_id,
                    data_pagamento = EXCLUDED.data_pagamento,
                    multa = EXCLUDED.multa,
                    juros = EXCLUDED.juros,
                    desconto = EXCLUDED.desconto,
                    valor_atualizado = EXCLUDED.valor_atualizado,
                    valor_pago = EXCLUDED.valor_pago,
                    saldo_caixa = EXCLUDED.saldo_caixa,
                    saldo_conta = EXCLUDED.saldo_conta,
                    conta_codigo = EXCLUDED.conta_codigo",
                array(
                    (int) $conta['id'],
                    (int) $conta['numero'],
                    (int) $conta['parcela'],
                    $data_pagamento,
                    $multa,
                    $juros,
                    $desconto,
                    (float) $conta['valor'] + $multa + $juros,
                    $valor_pago,
                    $this->_dec($this->_v($dados, 'saldo_caixa')),
                    $this->_dec($this->_v($dados, 'saldo_conta')),
                    $this->_int($this->_v($dados, 'conta_codigo')),
                )
            );

            $this->db->query(
                "UPDATE " . T_CONTAS_PAGAR . "
                    SET situacao = 2, valor_baixado = ?, data_baixa = ?, usuario_baixa = ?,
                        updated_at = now()
                  WHERE id = ?",
                array($valor_pago, $data_pagamento, $usuario['login'], (int) $conta['id'])
            );

            $this->_log_cp((int) $conta['numero'], (int) $conta['parcela'], 'A', array(
                'baixa' => array(
                    'data_pagamento' => $data_pagamento,
                    'valor_pago' => $valor_pago,
                    'multa' => $multa,
                    'juros' => $juros,
                    'desconto' => $desconto,
                    'usuario' => $usuario['login'],
                ),
            ), $usuario);

            if ( ! empty($dados['gerar_movimento']) && ! $this->_vazio($this->_v($conta, 'banco'))
                && ! $this->_vazio($this->_v($conta, 'conta')))
            {
                $r = $this->salvar_movimento_bancario(array(
                    'data' => $data_pagamento,
                    'banco_codigo' => $conta['banco'],
                    'agencia' => $conta['agencia'],
                    'conta' => $conta['conta'],
                    'tipo' => 'D',
                    'valor' => $valor_pago,
                    'historico' => 'Baixa da conta a pagar ' . $conta['numero'] . '/' . $conta['parcela'],
                    'conta_pagar_numero' => (int) $conta['numero'],
                    'conta_pagar_parcela' => (int) $conta['parcela'],
                ), $usuario, NULL, FALSE);

                if ( ! $r['ok'])
                {
                    if ($transacao) { $this->db->trans_rollback(); }
                    return $r;
                }
            }

            if ( ! empty($dados['gerar_caixa']) && $valor_pago > 0)
            {
                $r = $this->salvar_caixa_movimento(array(
                    'data' => $data_pagamento,
                    'historico' => 'BAIXA DE CONTA A PAGAR RELATIVA A ' . $conta['numero'] . '/' . $conta['parcela'],
                    'valor_saida' => $valor_pago,
                    'documento' => $this->_v($conta, 'documento'),
                    'forma_recebimento' => $this->_v($conta, 'forma_recebimento'),
                ), $usuario, NULL, FALSE);

                if ( ! $r['ok'])
                {
                    if ($transacao) { $this->db->trans_rollback(); }
                    return $r;
                }
            }

            if ($transacao) { $this->db->trans_commit(); }

            return $this->_ok('Título baixado.');
        }
        catch (Exception $e)
        {
            if ($transacao) { $this->db->trans_rollback(); }
            return $this->_erro('Erro na baixa: ' . $e->getMessage(), FALSE);
        }
    }

    public function estornar_baixa_pagar($id, $usuario, $transacao = TRUE)
    {
        if ($transacao)
        {
            $this->db->trans_begin();
        }

        $conta = $this->conta_pagar($id);

        if (empty($conta))
        {
            return $this->_erro('Título não encontrado.', $transacao);
        }

        $baixas = $this->db->query(
            "SELECT * FROM " . T_CONTAS_PAGAR_BAIXAS . " WHERE conta_pagar_id = ?",
            array($id)
        )->result_array();

        if (empty($baixas))
        {
            return $this->_erro('Título não possui baixa para estornar.', $transacao);
        }

        // Reverte movimento bancario gerado pela baixa, se existir, e desloca
        // os saldos dos movimentos posteriores da mesma conta.
        $numero = (int) $conta['numero'];
        $parcela = (int) $conta['parcela'];

        $movimentos = $this->db->query(
            "SELECT id, numero, data, banco_codigo, conta, tipo, valor
               FROM " . T_FIN_MOVIMENTOS . "
              WHERE conta_pagar_numero = ? AND conta_pagar_parcela = ?",
            array($numero, $parcela)
        )->result_array();

        foreach ($movimentos as $mov)
        {
            $this->db->query(
                "DELETE FROM " . T_FIN_MOVIMENTOS . " WHERE id = ?",
                array((int) $mov['id'])
            );

            $delta = ((string) $mov['tipo'] === 'C' ? 1 : -1) * (float) $mov['valor'];

            $this->_deslocar_saldos_movimentos(
                $mov['banco_codigo'],
                $mov['conta'],
                $this->_data($mov['data']),
                (int) $mov['numero'],
                (int) $mov['id'],
                -$delta
            );
        }

        // Reverte saida no caixa gerada pela baixa, se existir.
        $historico_caixa = 'BAIXA DE CONTA A PAGAR RELATIVA A ' . $numero . '/' . $parcela;

        foreach ($baixas as $baixa)
        {
            if (empty($baixa['data_pagamento']) || (float) $baixa['valor_pago'] <= 0)
            {
                continue;
            }

            $data_pagamento = $baixa['data_pagamento'];

            $this->db->query(
                "DELETE FROM " . T_FIN_CAIXA_MOVIMENTOS . "
                  WHERE data = ? AND historico = ? AND valor_saida = ?",
                array($data_pagamento, $historico_caixa, (float) $baixa['valor_pago'])
            );

            $this->recalcular_caixa($data_pagamento);
        }

        $this->db->query(
            "DELETE FROM " . T_CONTAS_PAGAR_BAIXAS . " WHERE conta_pagar_id = ?",
            array($id)
        );

        $this->db->query(
            "UPDATE " . T_CONTAS_PAGAR . "
                SET situacao = CASE WHEN cancelado THEN 3 ELSE 1 END,
                    valor_baixado = NULL, data_baixa = NULL, usuario_baixa = NULL,
                    updated_at = now()
              WHERE id = ?",
            array($id)
        );

        $this->_log_cp($numero, $parcela, 'A', array(
            'estorno_baixa' => array('usuario' => $usuario['login']),
        ), $usuario);

        if ($transacao) { $this->db->trans_commit(); }

        return $this->_ok('Baixa estornada.');
    }

    public function cancelar_conta_pagar($id, $motivo, $usuario, $transacao = TRUE)
    {
        if ($transacao)
        {
            $this->db->trans_begin();
        }

        $conta = $this->conta_pagar($id);

        if (empty($conta))
        {
            return $this->_erro('Título não encontrado.', $transacao);
        }

        if ($this->_bool($this->_v($conta, 'cancelado')))
        {
            if ($transacao) { $this->db->trans_commit(); }
            return $this->_ok('Título já estava cancelado.');
        }

        $this->db->query(
            "UPDATE " . T_CONTAS_PAGAR . "
                SET situacao = 3, cancelado = true, usuario_cancelamento = ?,
                    data_cancelamento = now(), updated_at = now()
              WHERE id = ?",
            array($usuario['login'], $id)
        );

        $this->_log_cp((int) $conta['numero'], (int) $conta['parcela'], 'C', array(
            'cancelamento' => array('motivo' => $motivo, 'usuario' => $usuario['login']),
        ), $usuario);

        if ($transacao) { $this->db->trans_commit(); }

        return $this->_ok('Título cancelado.');
    }

    public function excluir_conta_pagar($id, $transacao = TRUE)
    {
        if ($transacao)
        {
            $this->db->trans_begin();
        }

        $conta = $this->conta_pagar($id);

        if (empty($conta))
        {
            return $this->_erro('Título não encontrado.', $transacao);
        }

        $baixas = (int) $this->db->query(
            "SELECT count(*) AS n FROM " . T_CONTAS_PAGAR_BAIXAS . " WHERE conta_pagar_id = ?",
            array($id)
        )->row()->n;

        if ($baixas > 0)
        {
            return $this->_erro('Estorne a baixa antes de excluir o título.', $transacao);
        }

        $this->db->query(
            "DELETE FROM " . T_CONTAS_PAGAR_LOG . " WHERE conta_pagar_numero = ? AND parcela = ?",
            array((int) $conta['numero'], (int) $conta['parcela'])
        );

        $this->db->query("DELETE FROM " . T_CONTAS_PAGAR . " WHERE id = ?", array($id));

        if ($transacao) { $this->db->trans_commit(); }

        return $this->_ok('Título excluído.');
    }

    public function baixas_conta_pagar($id)
    {
        return $this->db->query(
            "SELECT b.*,
                    COALESCE(
                        NULLIF(c.titular, ''),
                        TRIM(COALESCE(c.banco_codigo, '') || ' ' ||
                             COALESCE(c.agencia, '') || ' ' ||
                             COALESCE(c.conta, ''))
                    ) AS conta_nome
               FROM " . T_CONTAS_PAGAR_BAIXAS . " b
               LEFT JOIN " . T_FIN_CONTAS . " c ON c.id = b.conta_codigo
              WHERE b.conta_pagar_id = ?
              ORDER BY b.data_pagamento, b.id",
            array($id)
        )->result_array();
    }

    public function log_conta_pagar($numero, $parcela = NULL)
    {
        $sql = "SELECT * FROM " . T_CONTAS_PAGAR_LOG . " WHERE conta_pagar_numero = ?";
        $params = array($numero);

        if ($parcela !== NULL)
        {
            $sql .= " AND parcela = ?";
            $params[] = $parcela;
        }

        return $this->db->query($sql . " ORDER BY data DESC NULLS LAST, id DESC LIMIT 200", $params)->result_array();
    }

    private function _where_cp($f, &$params)
    {
        $where = array('1=1');

        if ( ! empty($f['busca']))
        {
            $t = '%' . trim($f['busca']) . '%';
            $where[] = "(p.historico ILIKE ? OR f.razao_social ILIKE ?)";
            $params[] = $t;
            $params[] = $t;
        }

        if ( ! empty($f['fornecedor']))
        {
            $where[] = "p.fornecedor_codigo = ?";
            $params[] = (int) $f['fornecedor'];
        }

        if ( ! empty($f['fornecedor_nome']))
        {
            $where[] = "f.razao_social ILIKE ?";
            $params[] = '%' . trim($f['fornecedor_nome']) . '%';
        }

        if ( ! empty($f['numero']))
        {
            $where[] = "p.numero = ?";
            $params[] = (int) $f['numero'];
        }

        if (isset($f['situacao']) && $f['situacao'] !== '' && $f['situacao'] !== NULL)
        {
            if (is_numeric($f['situacao']))
            {
                $where[] = "p.situacao = ?";
                $params[] = (int) $f['situacao'];
            }
            elseif ($f['situacao'] === 'vencido')
            {
                $where[] = "p.situacao = 1 AND p.vencimento < CURRENT_DATE";
            }
            elseif ($f['situacao'] === 'aberta')
            {
                $where[] = "p.situacao = 1";
            }
            elseif ($f['situacao'] === 'baixada')
            {
                $where[] = "p.situacao = 2";
            }
            elseif ($f['situacao'] === 'cancelada')
            {
                $where[] = "p.situacao = 3";
            }
        }

        if ( ! empty($f['centro_custo']))
        {
            $where[] = "p.centro_custo = ?";
            $params[] = (int) $f['centro_custo'];
        }

        if ( ! empty($f['venc_de']))
        {
            $where[] = "p.vencimento >= ?";
            $params[] = $f['venc_de'];
        }

        if ( ! empty($f['venc_ate']))
        {
            $where[] = "p.vencimento <= ?";
            $params[] = $f['venc_ate'];
        }

        if ( ! empty($f['origem']))
        {
            $where[] = "p.origem = ?";
            $params[] = $f['origem'];
        }

        if ( ! empty($f['forma_recebimento']))
        {
            $where[] = "p.forma_recebimento = ?";
            $params[] = (int) $f['forma_recebimento'];
        }

        if ( ! empty($f['documento_recebimento']))
        {
            $where[] = "p.documento_recebimento = ?";
            $params[] = (int) $f['documento_recebimento'];
        }

        if ( ! empty($f['portador_setor']))
        {
            $where[] = "p.portador_setor = ?";
            $params[] = (int) $f['portador_setor'];
        }

        if ( ! empty($f['banco']))
        {
            $where[] = "p.banco = ?";
            $params[] = trim($f['banco']);
        }

        if ( ! empty($f['agencia']))
        {
            $where[] = "p.agencia = ?";
            $params[] = trim($f['agencia']);
        }

        if ( ! empty($f['conta']))
        {
            $where[] = "p.conta = ?";
            $params[] = trim($f['conta']);
        }

        if (isset($f['ret_caixa']) && $f['ret_caixa'] !== '' && $f['ret_caixa'] !== NULL)
        {
            $where[] = "p.ret_caixa = ?";
            $params[] = in_array($f['ret_caixa'], array('1', 'S', 'true', TRUE, 1), TRUE) ? 'true' : 'false';
        }

        if ( ! empty($f['pagamento_de']))
        {
            $where[] = "CAST(p.data_baixa AS date) >= ?";
            $params[] = $f['pagamento_de'];
        }

        if ( ! empty($f['pagamento_ate']))
        {
            $where[] = "CAST(p.data_baixa AS date) <= ?";
            $params[] = $f['pagamento_ate'];
        }

        return implode(' AND ', $where);
    }

    private function _campos_cp($dados)
    {
        return array(
            'fornecedor_codigo' => $this->_int($this->_v($dados, 'fornecedor_codigo')),
            'portador_setor' => $this->_int($this->_v($dados, 'portador_setor')),
            'emissao' => $this->_data($this->_v($dados, 'emissao')),
            'lancamento' => $this->_data($this->_v($dados, 'lancamento')),
            'vencimento' => $this->_data($this->_v($dados, 'vencimento')),
            'valor' => $this->_dec($this->_v($dados, 'valor')),
            'forma_recebimento' => $this->_int($this->_v($dados, 'forma_recebimento')),
            'documento_recebimento' => $this->_int($this->_v($dados, 'documento_recebimento')),
            'centro_custo' => $this->_int($this->_v($dados, 'centro_custo')),
            'documento' => $this->_texto($this->_v($dados, 'documento'), 30),
            'historico' => $this->_texto($this->_v($dados, 'historico')),
            'banco' => $this->_texto($this->_v($dados, 'banco'), 20),
            'agencia' => $this->_texto($this->_v($dados, 'agencia'), 25),
            'conta' => $this->_texto($this->_v($dados, 'conta'), 25),
            'portador' => $this->_int($this->_v($dados, 'portador')),
            'ret_caixa' => empty($dados['ret_caixa']) ? 'false' : 'true',
            'data_caixa' => $this->_data($this->_v($dados, 'data_caixa')),
        );
    }

    private function _log_alteracoes($antes, $depois, $usuario)
    {
        $mudancas = array();
        $rotulos = array(
            'fornecedor_codigo' => 'fornecedor', 'emissao' => 'emissao',
            'lancamento' => 'lancamento', 'vencimento' => 'vencimento',
            'valor' => 'valor', 'documento' => 'documento', 'historico' => 'historico',
            'centro_custo' => 'centro_custo', 'forma_recebimento' => 'forma_recebimento',
            'documento_recebimento' => 'documento_recebimento', 'banco' => 'banco',
            'agencia' => 'agencia', 'conta' => 'conta',
        );

        foreach ($depois as $campo => $novo)
        {
            $velho = $this->_v($antes, $campo);

            if ((string) $velho !== (string) $novo)
            {
                $mudancas[$rotulos[$campo] ? $rotulos[$campo] : $campo] = array($velho, $novo);
            }
        }

        if ($mudancas)
        {
            $this->_log_cp((int) $antes['numero'], (int) $antes['parcela'], 'A', $mudancas, $usuario);
        }
    }

    private function _log_cp($numero, $parcela, $tipo, $dados, $usuario)
    {
        $json = json_encode($dados, JSON_UNESCAPED_UNICODE);

        $this->db->query(
            "INSERT INTO " . T_CONTAS_PAGAR_LOG . "
                (conta_pagar_numero, parcela, data, usuario, tipo_mov, dados)
             VALUES (?, ?, now(), ?, ?, ?::jsonb)",
            array($numero, $parcela, $usuario['login'], $tipo, $json === FALSE ? NULL : $json)
        );
    }

    // ==================================================================
    // Contas a receber
    // ==================================================================

    public function contas_receber($filtros = array(), $pagina = 1, $por_pagina = 30)
    {
        $params = array();
        $where = $this->_where_cr($filtros, $params);
        $offset = (max(1, (int) $pagina) - 1) * (int) $por_pagina;

        return $this->db->query(
            "SELECT c.*, cl.nome AS cliente_nome, cc.nome AS centro_custo_nome,
                    (SELECT count(*) FROM " . T_CONTAS_RECEBER_BAIXAS . " b
                      WHERE b.conta_codigo = c.codigo) AS qtd_baixas,
                    CASE WHEN c.cancelado THEN 'cancelada'
                         WHEN EXISTS (SELECT 1 FROM " . T_CONTAS_RECEBER_BAIXAS . " b
                                       WHERE b.conta_codigo = c.codigo) THEN 'baixada'
                         ELSE 'aberta' END AS situacao
               FROM " . T_CONTAS_RECEBER . " c
               LEFT JOIN " . T_CLIENTES . " cl ON cl.id = c.cliente_id
               LEFT JOIN " . T_FIN_CENTROS_CUSTO . " cc ON cc.codigo = c.codigo_centro_custo
              WHERE " . $where . "
              ORDER BY c.data_vencimento NULLS LAST, c.codigo, c.parcela
              LIMIT " . (int) $por_pagina . " OFFSET " . (int) $offset,
            $params
        )->result_array();
    }

    public function contar_contas_receber($filtros = array())
    {
        $params = array();
        $where = $this->_where_cr($filtros, $params);

        $row = $this->db->query(
            "SELECT count(*) AS total, COALESCE(sum(c.valor), 0) AS valor
               FROM " . T_CONTAS_RECEBER . " c
               LEFT JOIN " . T_CLIENTES . " cl ON cl.id = c.cliente_id
              WHERE " . $where,
            $params
        )->row_array();

        return array('total' => (int) $row['total'], 'valor' => (float) $row['valor']);
    }

    /**
     * Notas fiscais do cliente, agrupadas por numero_nota_fiscal.
     *
     * O BIOSTECH nao possui tabela propria de notas fiscais: o numero da nota
     * vem dos titulos a receber (biostech_contas_receber.numero_nota_fiscal).
     */
    public function notas_fiscais_cliente($cliente_id, $busca = '', $limit = NULL, $offset = NULL)
    {
        $params = array();
        $where  = $this->_where_nf_cliente($cliente_id, $busca, $params);
        $baixas = "(SELECT 1 FROM " . T_CONTAS_RECEBER_BAIXAS . " b WHERE b.conta_codigo = c.codigo)";

        $sql = "SELECT c.numero_nota_fiscal AS numero,
                       min(c.data_emissao) AS data_emissao,
                       min(c.data_vencimento) AS primeiro_vencimento,
                       max(c.data_vencimento) AS ultimo_vencimento,
                       count(*) AS parcelas,
                       COALESCE(sum(c.valor), 0) AS valor_total,
                       COALESCE(sum(c.valor) FILTER (WHERE EXISTS {$baixas}), 0) AS valor_baixado,
                       count(*) FILTER (WHERE c.cancelado) AS parcelas_canceladas,
                       count(*) FILTER (WHERE EXISTS {$baixas}) AS parcelas_baixadas
                  FROM " . T_CONTAS_RECEBER . " c
                 WHERE {$where}
                 GROUP BY c.numero_nota_fiscal
                 ORDER BY min(c.data_emissao) DESC NULLS LAST, c.numero_nota_fiscal DESC";

        if ($limit !== NULL)
        {
            $sql .= ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
        }

        return $this->db->query($sql, $params)->result_array();
    }

    public function total_notas_fiscais_cliente($cliente_id, $busca = '')
    {
        $params = array();
        $where  = $this->_where_nf_cliente($cliente_id, $busca, $params);

        $row = $this->db->query(
            "SELECT count(DISTINCT c.numero_nota_fiscal) AS total
               FROM " . T_CONTAS_RECEBER . " c
              WHERE {$where}",
            $params
        )->row_array();

        return (int) $row['total'];
    }

    private function _where_nf_cliente($cliente_id, $busca, &$params)
    {
        $where = array(
            'c.cliente_id = ?',
            'c.numero_nota_fiscal IS NOT NULL',
            "btrim(c.numero_nota_fiscal) <> ''",
        );

        $params[] = (int) $cliente_id;

        $busca = trim((string) $busca);

        if ($busca !== '')
        {
            $where[]  = 'c.numero_nota_fiscal ILIKE ?';
            $params[] = '%' . $busca . '%';
        }

        return implode(' AND ', $where);
    }

    public function parcelas_nota_cliente($cliente_id, $numero)
    {
        $baixas = "(SELECT 1 FROM " . T_CONTAS_RECEBER_BAIXAS . " b WHERE b.conta_codigo = c.codigo)";

        return $this->db->query(
            "SELECT c.codigo, c.parcela, c.data_emissao, c.data_vencimento,
                    c.valor, c.vliq, c.cancelado, c.arquivada,
                    c.chamado_numero, c.numero_documento,
                    CASE WHEN c.cancelado THEN 'cancelada'
                         WHEN EXISTS {$baixas} THEN 'baixada'
                         ELSE 'aberta' END AS situacao
               FROM " . T_CONTAS_RECEBER . " c
              WHERE c.cliente_id = ?
                AND c.numero_nota_fiscal = ?
              ORDER BY c.data_vencimento NULLS LAST, c.parcela, c.codigo",
            array((int) $cliente_id, $numero)
        )->result_array();
    }

    public function conta_receber($codigo)
    {
        return $this->db->query(
            "SELECT c.*, cl.nome AS cliente_nome, cl.cpf_cnpj AS cliente_cnpj,
                    cl.telefone AS cliente_fone, cl.cidade AS cliente_cidade,
                    cl.uf AS cliente_uf, cl.contato AS cliente_contato,
                    cn.nome AS cliente_nota_nome, cn.cpf_cnpj AS cliente_nota_cnpj,
                    cc.nome AS centro_custo_nome,
                    bk.nome AS banco_nome, ag.nome AS agencia_nome,
                    cb.titular AS conta_titular, cb.id AS conta_bancaria_id,
                    CASE WHEN c.cancelado THEN 3
                         WHEN EXISTS (SELECT 1 FROM " . T_CONTAS_RECEBER_BAIXAS . " b
                                       WHERE b.conta_codigo = c.codigo) THEN 2
                         ELSE 1 END AS situacao
               FROM " . T_CONTAS_RECEBER . " c
               LEFT JOIN " . T_CLIENTES . " cl ON cl.id = c.cliente_id
               LEFT JOIN " . T_CLIENTES . " cn ON cn.id = c.cliente_nota_id
               LEFT JOIN " . T_FIN_CENTROS_CUSTO . " cc ON cc.codigo = c.codigo_centro_custo
               LEFT JOIN " . T_FIN_BANCOS . " bk ON bk.codigo = c.banco
               LEFT JOIN " . T_FIN_AGENCIAS . " ag ON ag.banco_codigo = c.banco AND ag.agencia = c.agencia
               LEFT JOIN " . T_FIN_CONTAS . " cb ON cb.banco_codigo = c.banco
                                              AND cb.agencia = c.agencia
                                              AND cb.conta = c.conta
              WHERE c.codigo = ?",
            array($codigo)
        )->row_array();
    }

    public function salvar_conta_receber($dados, $usuario, $codigo = NULL, $transacao = TRUE)
    {
        if ($transacao)
        {
            $this->db->trans_begin();
        }

        try
        {
            if ($codigo !== NULL)
            {
                $antes = $this->conta_receber($codigo);

                if (empty($antes))
                {
                    return $this->_erro('Título não encontrado.', $transacao);
                }

                if ((int) $antes['situacao'] === 2)
                {
                    return $this->_erro('Título baixado não pode ser alterado.', $transacao);
                }

                if ((int) $antes['situacao'] === 3)
                {
                    return $this->_erro('Título cancelado não pode ser alterado.', $transacao);
                }

                $registro = $this->_campos_cr($dados);
                unset($registro['num_parcelas'], $registro['posicao']);

                $alteracoes = $this->_alteracoes_cr($antes, $registro);
                $this->_atualizar_cr($codigo, $registro, $usuario);

                if ($transacao) { $this->db->trans_commit(); }
                return $this->_ok('Título atualizado.', array('codigo' => $codigo, 'alteracoes' => $alteracoes));
            }

            $valor = $this->_dec($this->_v($dados, 'valor'));

            if ($valor === NULL || $valor < 0)
            {
                return $this->_erro('Informe o valor do título.', $transacao);
            }

            $parcelas = (int) $this->_v($dados, 'parcelas');
            $parcelas = max(1, min(12, $parcelas ? $parcelas : 1));
            $intervalo = (int) $this->_v($dados, 'intervalo_dias');
            $intervalo = $intervalo > 0 ? $intervalo : 30;

            $vencimento = $this->_data($this->_v($dados, 'data_vencimento'));
            $vencimento = $vencimento !== NULL ? $vencimento : date('Y-m-d');

            $base = floor(($valor * 100) / $parcelas) / 100;
            $codigos = array();

            // Percentuais do titulo: cada parcela recalcula os valores
            // monetarios de desconto/ISS/liquido sobre o proprio valor.
            $campos_base = $this->_campos_cr($dados);
            $perc_desconto = (float) $campos_base['desconto_especial_perc'];
            $aliquota_iss = (float) $campos_base['aliq_issqn'];

            for ($i = 1; $i <= $parcelas; $i++)
            {
                // No legado cada parcela de conta a receber e um titulo com
                // codigo proprio (a PK e o codigo), e nao um codigo repetido.
                $codigo = (int) $this->numeracao->proximo('CR');
                $codigos[] = $codigo;

                $valor_parcela = ($i === $parcelas)
                    ? round($valor - ($base * ($parcelas - 1)), 2)
                    : $base;

                // Em titulo de parcela unica aproveita os valores exatos
                // calculados por _campos_cr (evita diferenca de centavos ao
                // reconstruir o desconto a partir do percentual arredondado).
                $reg = $campos_base;
                $reg['codigo'] = $codigo;
                $reg['parcela'] = $i;
                $reg['num_parcelas'] = $parcelas;
                $reg['posicao'] = $i;
                $reg['valor'] = $valor_parcela;

                if ($parcelas > 1)
                {
                    $desconto_parcela = round($valor_parcela * $perc_desconto / 100, 2);
                    $base_iss = max(0, $valor_parcela - $desconto_parcela);
                    $viss_parcela = round($base_iss * $aliquota_iss / 100, 2);

                    $reg['desconto_especial'] = $desconto_parcela;
                    $reg['viss'] = $viss_parcela;
                    $reg['vliq'] = max(0, round($valor_parcela - $desconto_parcela - $viss_parcela, 2));
                }

                $reg['data_vencimento'] = date('Y-m-d', strtotime($vencimento . ' +' . (($i - 1) * $intervalo) . ' days'));
                $reg['data_emissao'] = $reg['data_emissao'] !== NULL ? $reg['data_emissao'] : date('Y-m-d');
                $reg['usuario_cadastro'] = $usuario['login'];
                $reg['data_cadastro'] = date('Y-m-d H:i:s');

                $this->_inserir(T_CONTAS_RECEBER, $reg);
            }

            if ($transacao) { $this->db->trans_commit(); }

            return $this->_ok(
                count($codigos) > 1
                    ? count($codigos) . ' títulos criados.'
                    : 'Título ' . $codigos[0] . ' criado.',
                array('codigo' => $codigos[0], 'codigos' => $codigos)
            );
        }
        catch (Exception $e)
        {
            if ($transacao) { $this->db->trans_rollback(); }
            return $this->_erro('Erro ao salvar título: ' . $e->getMessage(), FALSE);
        }
    }

    private function _atualizar_cr($codigo, array $dados, $usuario)
    {
        $sets = array();

        foreach (array_keys($dados) as $coluna)
        {
            $sets[] = $coluna . ' = ?';
        }

        $params = $this->_normalizar($dados);
        $sets[] = 'usuario_alteracao = ?';
        $params[] = isset($usuario['login']) ? $usuario['login'] : NULL;
        $sets[] = 'data_alteracao = now()';
        $params[] = $codigo;

        $this->db->query(
            "UPDATE " . T_CONTAS_RECEBER . " SET " . implode(', ', $sets) . " WHERE codigo = ?",
            $params
        );
    }

    private function _alteracoes_cr($antes, $depois)
    {
        $rotulos = array(
            'cliente_id' => 'cliente', 'cliente_nota_id' => 'cliente_nota',
            'data_emissao' => 'emissao',
            'data_vencimento' => 'vencimento', 'valor' => 'valor',
            'chamado_numero' => 'chamado', 'numero_documento' => 'documento',
            'tipo' => 'tipo', 'forma_recebimento_codigo' => 'forma_recebimento',
            'documento_codigo' => 'documento_recebimento', 'dias' => 'dias',
            'desconto_especial' => 'desconto_especial',
            'desconto_especial_perc' => 'desconto_especial_perc',
            'vdesp' => 'despesas',
            'aliq_issqn' => 'aliq_issqn', 'viss' => 'iss', 'vliq' => 'valor_liquido',
            'banco' => 'banco', 'agencia' => 'agencia', 'conta' => 'conta',
            'segmento_codigo' => 'segmento', 'historico' => 'historico',
            'codigo_centro_custo' => 'centro_custo', 'ret_caixa' => 'ret_caixa',
            'numero_nota_fiscal' => 'nota_fiscal',
        );

        $mudancas = array();

        foreach ($depois as $campo => $novo)
        {
            // portador_codigo e apenas espelho legado de segmento_codigo.
            if ($campo === 'portador_codigo')
            {
                continue;
            }

            $velho = $this->_v($antes, $campo);

            if ($campo === 'ret_caixa')
            {
                $mudou = $this->_bool($velho) !== $this->_bool($novo);
            }
            elseif (is_numeric($velho) && is_numeric($novo))
            {
                $mudou = (float) $velho !== (float) $novo;
            }
            else
            {
                $mudou = (string) $velho !== (string) $novo;
            }

            if ($mudou)
            {
                $chave = isset($rotulos[$campo]) ? $rotulos[$campo] : $campo;
                $mudancas[$chave] = array($velho, $novo);
            }
        }

        return $mudancas;
    }

    public function baixar_conta_receber($codigo, $dados, $usuario, $transacao = TRUE)
    {
        if ($transacao)
        {
            $this->db->trans_begin();
        }

        try
        {
            $conta = $this->conta_receber($codigo);

            if (empty($conta))
            {
                return $this->_erro('Título não encontrado.', $transacao);
            }

            if ((int) $conta['situacao'] === 2)
            {
                return $this->_erro('Título já está baixado.', $transacao);
            }

            if ((int) $conta['situacao'] === 3 || $this->_bool($this->_v($conta, 'cancelado')))
            {
                return $this->_erro('Título cancelado não pode ser baixado.', $transacao);
            }

            $existe = $this->db->query(
                "SELECT 1 FROM " . T_CONTAS_RECEBER_BAIXAS . "
                  WHERE conta_codigo = ? AND parcela = ?",
                array($codigo, (int) $conta['parcela'])
            )->row_array();

            if ( ! empty($existe))
            {
                return $this->_erro('Título já está baixado.', $transacao);
            }

            // Regra: ou a baixa e bancaria (banco/agencia/conta preenchidos) ou
            // entra no caixa diario (ret_caixa), nunca os dois.
            $banco_informado = ! $this->_vazio($this->_v($conta, 'banco'))
                || ! $this->_vazio($this->_v($conta, 'agencia'))
                || ! $this->_vazio($this->_v($conta, 'conta'));
            $banco_completo = ! $this->_vazio($this->_v($conta, 'banco'))
                && ! $this->_vazio($this->_v($conta, 'agencia'))
                && ! $this->_vazio($this->_v($conta, 'conta'));
            $entra_caixa = $this->_bool($this->_v($conta, 'ret_caixa'));

            $faltando = array();

            if ($banco_informado && ! $banco_completo)
            {
                if ($this->_vazio($this->_v($conta, 'banco')))   { $faltando[] = 'Banco'; }
                if ($this->_vazio($this->_v($conta, 'agencia'))) { $faltando[] = 'Agência'; }
                if ($this->_vazio($this->_v($conta, 'conta')))   { $faltando[] = 'Conta'; }
            }

            if ( ! $banco_informado && ! $entra_caixa)
            {
                $faltando[] = 'Banco/Agência/Conta ou Entrar no caixa';
            }

            if ($banco_completo && $entra_caixa)
            {
                $faltando[] = 'Informe os dados bancários OU marque Entrar no caixa (não ambos)';
            }

            if ( ! empty($faltando))
            {
                return $this->_erro(
                    'Não é possível baixar o título. Verifique: ' . implode(', ', $faltando) . '.',
                    $transacao
                );
            }

            $multa = max(0, (float) $this->_dec($this->_v($dados, 'multa')));
            $juros = max(0, (float) $this->_dec($this->_v($dados, 'juros')));
            $desconto = max(0, (float) $this->_dec($this->_v($dados, 'desconto')));
            $data_pagamento = $this->_data($this->_v($dados, 'data_pagamento'));
            $data_pagamento = $data_pagamento !== NULL ? $data_pagamento : date('Y-m-d');

            $valor_base = (float) $conta['valor'];

            if (isset($conta['vliq']) && $conta['vliq'] !== NULL && (float) $conta['vliq'] > 0)
            {
                $valor_base = (float) $conta['vliq'];
            }

            $valor_recebido = $this->_dec($this->_v($dados, 'valor_recebido'));

            if ($valor_recebido === NULL)
            {
                $valor_recebido = $valor_base + $multa + $juros - $desconto;
            }

            $valor_recebido = max(0, $valor_recebido);

            $this->db->query(
                "INSERT INTO " . T_CONTAS_RECEBER_BAIXAS . "
                    (conta_codigo, parcela, data_pagamento, multa, juros, desconto,
                     valor_atualizado, valor_recebido, arquivada)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, false)",
                array(
                    (int) $codigo,
                    (int) $conta['parcela'],
                    $data_pagamento,
                    $multa,
                    $juros,
                    $desconto,
                    (float) $conta['valor'] + $multa + $juros,
                    $valor_recebido,
                )
            );

            $this->db->query(
                "UPDATE " . T_CONTAS_RECEBER . "
                    SET usuario_baixa = ?, data_baixa = ?, usuario_alteracao = ?,
                        data_alteracao = now()
                  WHERE codigo = ?",
                array($usuario['login'], $data_pagamento, $usuario['login'], $codigo)
            );

            // Baixa bancaria: credito na conta do titulo. Baixa no caixa:
            // entrada no caixa diario. Os dados do titulo definem o modo
            // (validado acima: nunca os dois).
            if ($banco_completo && ! $entra_caixa)
            {
                $r = $this->salvar_movimento_bancario(array(
                    'data' => $data_pagamento,
                    'banco_codigo' => $conta['banco'],
                    'agencia' => $conta['agencia'],
                    'conta' => $conta['conta'],
                    'tipo' => 'C',
                    'valor' => $valor_recebido,
                    'historico' => 'Baixa da conta a receber ' . $codigo . '/' . $conta['parcela'],
                    'conta_receber_codigo' => (int) $codigo,
                    'conta_receber_parcela' => (int) $conta['parcela'],
                ), $usuario, NULL, FALSE);

                if ( ! $r['ok'])
                {
                    if ($transacao) { $this->db->trans_rollback(); }
                    return $r;
                }
            }

            if ($entra_caixa && $valor_recebido > 0)
            {
                $r = $this->salvar_caixa_movimento(array(
                    'data' => $data_pagamento,
                    'historico' => 'RECEBIMENTO DA CONTA A RECEBER ' . $codigo . '/' . $conta['parcela'],
                    'valor_entrada' => $valor_recebido,
                    'documento' => $this->_v($conta, 'numero_documento'),
                    'chamado_numero' => $this->_v($conta, 'chamado_numero'),
                    'forma_recebimento' => $this->_v($conta, 'forma_recebimento_codigo'),
                    'documento_recebimento' => $this->_v($conta, 'documento_codigo'),
                ), $usuario, NULL, FALSE);

                if ( ! $r['ok'])
                {
                    if ($transacao) { $this->db->trans_rollback(); }
                    return $r;
                }
            }

            if ($transacao) { $this->db->trans_commit(); }

            return $this->_ok('Título baixado.', array(
                'valor_recebido' => $valor_recebido,
                'data_pagamento' => $data_pagamento,
            ));
        }
        catch (Exception $e)
        {
            if ($transacao) { $this->db->trans_rollback(); }
            return $this->_erro('Erro na baixa: ' . $e->getMessage(), FALSE);
        }
    }

    public function estornar_baixa_receber($codigo, $usuario, $transacao = TRUE)
    {
        if ($transacao)
        {
            $this->db->trans_begin();
        }

        $conta = $this->conta_receber($codigo);

        if (empty($conta))
        {
            return $this->_erro('Título não encontrado.', $transacao);
        }

        $baixas = $this->db->query(
            "SELECT * FROM " . T_CONTAS_RECEBER_BAIXAS . " WHERE conta_codigo = ?",
            array($codigo)
        )->result_array();

        if (empty($baixas))
        {
            return $this->_erro('Título não possui baixa para estornar.', $transacao);
        }

        // Reverte movimento bancario gerado pela baixa, se existir, e desloca
        // os saldos dos movimentos posteriores da mesma conta.
        $parcela = (int) $conta['parcela'];

        $movimentos = $this->db->query(
            "SELECT id, numero, data, banco_codigo, conta, tipo, valor
               FROM " . T_FIN_MOVIMENTOS . "
              WHERE conta_receber_codigo = ? AND conta_receber_parcela = ?",
            array((int) $codigo, $parcela)
        )->result_array();

        foreach ($movimentos as $mov)
        {
            $this->db->query(
                "DELETE FROM " . T_FIN_MOVIMENTOS . " WHERE id = ?",
                array((int) $mov['id'])
            );

            $delta = ((string) $mov['tipo'] === 'C' ? 1 : -1) * (float) $mov['valor'];

            $this->_deslocar_saldos_movimentos(
                $mov['banco_codigo'],
                $mov['conta'],
                $this->_data($mov['data']),
                (int) $mov['numero'],
                (int) $mov['id'],
                -$delta
            );
        }

        // Reverte entrada no caixa gerada pela baixa, se existir.
        $historico_caixa = 'RECEBIMENTO DA CONTA A RECEBER ' . $codigo . '/' . $parcela;

        foreach ($baixas as $baixa)
        {
            if (empty($baixa['data_pagamento']) || (float) $baixa['valor_recebido'] <= 0)
            {
                continue;
            }

            $data_pagamento = $this->_data($baixa['data_pagamento']);

            $caixa_movs = $this->db->query(
                "SELECT id FROM " . T_FIN_CAIXA_MOVIMENTOS . "
                  WHERE data = ? AND historico = ? AND valor_entrada = ?",
                array($data_pagamento, $historico_caixa, (float) $baixa['valor_recebido'])
            )->result_array();

            if (empty($caixa_movs))
            {
                continue;
            }

            foreach ($caixa_movs as $cm)
            {
                $this->db->query(
                    "DELETE FROM " . T_FIN_CAIXA_MOVIMENTOS . " WHERE id = ?",
                    array((int) $cm['id'])
                );
            }

            $this->recalcular_caixa($data_pagamento);
        }

        $this->db->query(
            "DELETE FROM " . T_CONTAS_RECEBER_BAIXAS . " WHERE conta_codigo = ?",
            array($codigo)
        );

        $this->db->query(
            "UPDATE " . T_CONTAS_RECEBER . "
                SET usuario_baixa = NULL, data_baixa = NULL, usuario_alteracao = ?,
                    data_alteracao = now()
              WHERE codigo = ?",
            array($usuario['login'], $codigo)
        );

        if ($transacao) { $this->db->trans_commit(); }

        return $this->_ok('Baixa estornada.');
    }

    public function cancelar_conta_receber($codigo, $motivo, $usuario, $transacao = TRUE)
    {
        if ($transacao)
        {
            $this->db->trans_begin();
        }

        $conta = $this->conta_receber($codigo);

        if (empty($conta))
        {
            return $this->_erro('Título não encontrado.', $transacao);
        }

        if ($this->_bool($this->_v($conta, 'cancelado')))
        {
            if ($transacao) { $this->db->trans_commit(); }
            return $this->_ok('Título já estava cancelado.');
        }

        if ((int) $conta['situacao'] === 2)
        {
            return $this->_erro('Estorne a baixa antes de cancelar o título.', $transacao);
        }

        $this->db->query(
            "UPDATE " . T_CONTAS_RECEBER . "
                SET cancelado = true, usuario_cancelamento = ?, data_cancelamento = now(),
                    usuario_alteracao = ?, data_alteracao = now()
              WHERE codigo = ?",
            array($usuario['login'], $usuario['login'], $codigo)
        );

        if ($transacao) { $this->db->trans_commit(); }

        return $this->_ok('Título cancelado.');
    }

    public function excluir_conta_receber($codigo, $transacao = TRUE)
    {
        if ($transacao)
        {
            $this->db->trans_begin();
        }

        $conta = $this->conta_receber($codigo);

        if (empty($conta))
        {
            return $this->_erro('Título não encontrado.', $transacao);
        }

        $n = (int) $this->db->query(
            "SELECT count(*) AS n FROM " . T_CONTAS_RECEBER_BAIXAS . " WHERE conta_codigo = ?",
            array($codigo)
        )->row()->n;

        if ($n > 0)
        {
            return $this->_erro('Estorne a baixa antes de excluir o título.', $transacao);
        }

        $this->db->query("DELETE FROM " . T_CONTAS_RECEBER . " WHERE codigo = ?", array($codigo));

        if ($transacao) { $this->db->trans_commit(); }

        return $this->_ok('Título excluído.');
    }

    public function baixas_conta_receber($codigo)
    {
        return $this->db->query(
            "SELECT * FROM " . T_CONTAS_RECEBER_BAIXAS . "
              WHERE conta_codigo = ?
              ORDER BY data_pagamento, id",
            array($codigo)
        )->result_array();
    }

    /**
     * Parcelas do mesmo titulo. Como cada parcela de conta a receber tem
     * codigo proprio, o agrupamento usa a nota fiscal (mesmo criterio da
     * tela de notas do cliente) e, sem nota, o chamado + emissao.
     */
    public function parcelas_conta_receber($conta)
    {
        list($where, $params) = $this->_grupo_cr($conta);

        return $this->db->query(
            "SELECT c.codigo, c.parcela, c.num_parcelas, c.posicao, c.valor, c.vliq,
                    c.data_vencimento, c.forma_recebimento_codigo,
                    c.documento_codigo, c.chamado_numero, c.cancelado,
                    c.desconto_especial, c.vdesp, c.viss,
                    CASE WHEN c.cancelado THEN 3
                         WHEN EXISTS (SELECT 1 FROM " . T_CONTAS_RECEBER_BAIXAS . " b
                                       WHERE b.conta_codigo = c.codigo) THEN 2
                         ELSE 1 END AS situacao
               FROM " . T_CONTAS_RECEBER . " c
              WHERE " . $where . "
              ORDER BY c.data_vencimento NULLS LAST, c.parcela, c.codigo",
            $params
        )->result_array();
    }

    public function vizinhas_conta_receber($conta)
    {
        $parcelas = $this->parcelas_conta_receber($conta);
        $anterior = NULL;
        $proxima  = NULL;

        foreach ($parcelas as $i => $p)
        {
            if ((int) $p['codigo'] !== (int) $conta['codigo'])
            {
                continue;
            }

            if ($i > 0)
            {
                $anterior = (int) $parcelas[$i - 1]['codigo'];
            }

            if ($i < count($parcelas) - 1)
            {
                $proxima = (int) $parcelas[$i + 1]['codigo'];
            }

            break;
        }

        return array('anterior' => $anterior, 'proxima' => $proxima);
    }

    private function _grupo_cr($conta)
    {
        if (empty($conta['cliente_id']))
        {
            return array('c.codigo = ?', array((int) $conta['codigo']));
        }

        $nota = trim((string) $this->_v($conta, 'numero_nota_fiscal'));

        if ($nota !== '')
        {
            return array(
                'c.cliente_id = ? AND btrim(c.numero_nota_fiscal) = ?',
                array((int) $conta['cliente_id'], $nota),
            );
        }

        $chamado = trim((string) $this->_v($conta, 'chamado_numero'));

        if ($chamado !== '' && ! empty($conta['data_emissao']))
        {
            return array(
                'c.cliente_id = ? AND c.chamado_numero = ? AND c.data_emissao = ?',
                array((int) $conta['cliente_id'], $chamado, $conta['data_emissao']),
            );
        }

        return array('c.codigo = ?', array((int) $conta['codigo']));
    }

    private function _where_cr($f, &$params)
    {
        $where = array('1=1');

        if ( ! empty($f['busca']))
        {
            $t = '%' . trim($f['busca']) . '%';
            $where[] = "(c.codigo::text ILIKE ? OR c.numero_documento ILIKE ? OR c.historico ILIKE ? OR cl.nome ILIKE ?)";
            $params[] = $t;
            $params[] = $t;
            $params[] = $t;
            $params[] = $t;
        }

        if ( ! empty($f['cliente_nome']))
        {
            $t = '%' . trim($f['cliente_nome']) . '%';
            $where[] = "cl.nome ILIKE ?";
            $params[] = $t;
        }

        if ( ! empty($f['numero']))
        {
            $where[] = "c.codigo = ?";
            $params[] = (int) $f['numero'];
        }

        if ( ! empty($f['cliente']))
        {
            $where[] = "c.cliente_id = ?";
            $params[] = (int) $f['cliente'];
        }

        if ( ! empty($f['situacao']))
        {
            if ($f['situacao'] === 'aberta')
            {
                $where[] = "NOT c.cancelado AND NOT EXISTS (SELECT 1 FROM " . T_CONTAS_RECEBER_BAIXAS . " b WHERE b.conta_codigo = c.codigo)";
            }
            elseif ($f['situacao'] === 'baixada')
            {
                $where[] = "EXISTS (SELECT 1 FROM " . T_CONTAS_RECEBER_BAIXAS . " b WHERE b.conta_codigo = c.codigo)";
            }
            elseif ($f['situacao'] === 'cancelada')
            {
                $where[] = "c.cancelado";
            }
            elseif ($f['situacao'] === 'vencido')
            {
                $where[] = "NOT c.cancelado AND NOT EXISTS (SELECT 1 FROM " . T_CONTAS_RECEBER_BAIXAS . " b WHERE b.conta_codigo = c.codigo) AND c.data_vencimento < CURRENT_DATE";
            }
        }

        if ( ! empty($f['centro_custo']))
        {
            $where[] = "c.codigo_centro_custo = ?";
            $params[] = (int) $f['centro_custo'];
        }

        if ( ! empty($f['forma_recebimento_codigo']))
        {
            $where[] = "c.forma_recebimento_codigo = ?";
            $params[] = (int) $f['forma_recebimento_codigo'];
        }

        if ( ! empty($f['tipo']))
        {
            $where[] = "c.tipo = ?";
            $params[] = (int) $f['tipo'];
        }

        if ( ! empty($f['nota_fiscal']))
        {
            $where[] = "c.numero_nota_fiscal ILIKE ?";
            $params[] = '%' . trim($f['nota_fiscal']) . '%';
        }

        if ( ! empty($f['chamado']))
        {
            $where[] = "c.chamado_numero ILIKE ?";
            $params[] = '%' . trim($f['chamado']) . '%';
        }

        if ( ! empty($f['banco']))
        {
            $where[] = "c.banco = ?";
            $params[] = $f['banco'];
        }

        if ( ! empty($f['agencia']))
        {
            $where[] = "c.agencia = ?";
            $params[] = $f['agencia'];
        }

        if ( ! empty($f['conta']))
        {
            $where[] = "c.conta = ?";
            $params[] = $f['conta'];
        }

        if (isset($f['ret_caixa']) && $f['ret_caixa'] !== '')
        {
            $where[] = "c.ret_caixa = ?";
            $params[] = $f['ret_caixa'] === '1';
        }

        if ( ! empty($f['lancamento_de']))
        {
            $where[] = "c.data_emissao >= ?";
            $params[] = $f['lancamento_de'];
        }

        if ( ! empty($f['lancamento_ate']))
        {
            $where[] = "c.data_emissao <= ?";
            $params[] = $f['lancamento_ate'];
        }

        if ( ! empty($f['venc_de']))
        {
            $where[] = "c.data_vencimento >= ?";
            $params[] = $f['venc_de'];
        }

        if ( ! empty($f['venc_ate']))
        {
            $where[] = "c.data_vencimento <= ?";
            $params[] = $f['venc_ate'];
        }

        if ( ! empty($f['pagamento_de']))
        {
            $where[] = "EXISTS (SELECT 1 FROM " . T_CONTAS_RECEBER_BAIXAS . " b WHERE b.conta_codigo = c.codigo AND b.data_pagamento >= ?)";
            $params[] = $f['pagamento_de'];
        }

        if ( ! empty($f['pagamento_ate']))
        {
            $where[] = "EXISTS (SELECT 1 FROM " . T_CONTAS_RECEBER_BAIXAS . " b WHERE b.conta_codigo = c.codigo AND b.data_pagamento <= ?)";
            $params[] = $f['pagamento_ate'];
        }

        if ( ! empty($f['arquivada']))
        {
            $where[] = $f['arquivada'] === 'S' ? "c.arquivada" : "NOT c.arquivada";
        }

        return implode(' AND ', $where);
    }

    private function _campos_cr($dados)
    {
        $valor = $this->_dec($this->_v($dados, 'valor'));
        $valor_num = (float) $valor;
        $desconto = $this->_dec($this->_v($dados, 'desconto_especial'));
        $desconto_perc = $this->_dec($this->_v($dados, 'desconto_especial_perc'));
        $vdesp = (float) $this->_dec($this->_v($dados, 'vdesp'));
        $aliquota_raw = $this->_dec($this->_v($dados, 'aliq_issqn'));
        $aliquota = (float) $aliquota_raw;
        $viss_informado = $this->_dec($this->_v($dados, 'viss'));
        $segmento = $this->_int($this->_v($dados, 'segmento_codigo'));

        // Desconto Especial: percentual e valor monetario sao reciprocos e
        // incidem sobre o valor bruto do titulo.
        if ($desconto_perc !== NULL && $desconto_perc > 0 && ($desconto === NULL || $desconto <= 0))
        {
            $desconto = round($valor_num * $desconto_perc / 100, 2);
        }
        elseif (($desconto_perc === NULL || $desconto_perc <= 0) && $desconto !== NULL && $desconto > 0 && $valor_num > 0)
        {
            $desconto_perc = round($desconto / $valor_num * 100, 2);
        }

        $desconto = max(0, (float) $desconto);
        $desconto_perc = max(0, (float) $desconto_perc);

        // O ISS incide sobre o valor bruto menos o desconto especial e o
        // valor liquido e o bruto menos o desconto especial e o ISS.
        // Aliquota e ISS sao reciprocos: sem aliquota, deriva-a do ISS
        // informado; com aliquota, recalcula o ISS.
        $base_iss = max(0, $valor_num - $desconto);
        $viss_informado = max(0, (float) $viss_informado);

        if ($aliquota <= 0 && $viss_informado > 0 && $base_iss > 0)
        {
            $aliquota = round($viss_informado / $base_iss * 100, 2);
            $aliquota_raw = $aliquota;
            $viss = $viss_informado;
        }
        else
        {
            $viss = round($base_iss * $aliquota / 100, 2);
        }

        $vliq = max(0, round($valor_num - $desconto - $viss, 2));

        $banco = $this->_texto($this->_v($dados, 'banco'), 50);
        $agencia = $this->_texto($this->_v($dados, 'agencia'), 25);
        $conta_bancaria = $this->_texto($this->_v($dados, 'conta'), 20);
        $ret_caixa = $this->_bool($this->_v($dados, 'ret_caixa'));

        // Regra: dados bancarios e entrada no caixa diario sao mutuamente
        // exclusivos; "Entrar no caixa" tem prioridade e zera os dados
        // bancarios quando ambos chegarem informados.
        if ($ret_caixa)
        {
            $banco = NULL;
            $agencia = NULL;
            $conta_bancaria = NULL;
        }

        return array(
            'data_emissao' => $this->_data($this->_v($dados, 'data_emissao')),
            'chamado_numero' => $this->_texto($this->_v($dados, 'chamado_numero'), 16),
            'numero_documento' => $this->_texto($this->_v($dados, 'numero_documento'), 20),
            'tipo' => $this->_int($this->_v($dados, 'tipo')),
            'forma_recebimento_codigo' => $this->_int($this->_v($dados, 'forma_recebimento_codigo')),
            'documento_codigo' => $this->_int($this->_v($dados, 'documento_codigo')),
            'dias' => $this->_int($this->_v($dados, 'dias')),
            'data_vencimento' => $this->_data($this->_v($dados, 'data_vencimento')),
            'valor' => $valor,
            'desconto_especial' => $desconto,
            'desconto_especial_perc' => $desconto_perc,
            'vdesp' => $vdesp,
            'aliq_issqn' => $aliquota_raw,
            'viss' => $viss,
            'vliq' => $vliq,
            'banco' => $banco,
            'agencia' => $agencia,
            'conta' => $conta_bancaria,
            'cliente_id' => $this->_int($this->_v($dados, 'cliente_id')),
            'cliente_nota_id' => $this->_int($this->_v($dados, 'cliente_nota_id')),
            'segmento_codigo' => $segmento,
            'portador_codigo' => $segmento,
            'num_parcelas' => $this->_int($this->_v($dados, 'num_parcelas')) ?: 1,
            'posicao' => $this->_int($this->_v($dados, 'posicao')) ?: 1,
            'historico' => $this->_texto($this->_v($dados, 'historico')),
            'codigo_centro_custo' => $this->_int($this->_v($dados, 'codigo_centro_custo')),
            'ret_caixa' => $ret_caixa ? 'true' : 'false',
            'numero_nota_fiscal' => $this->_texto($this->_v($dados, 'numero_nota_fiscal'), 30),
            'data_caixa' => $this->_data($this->_v($dados, 'data_caixa')),
        );
    }

    // ==================================================================
    // Movimentos bancarios
    // ==================================================================

    public function movimentos_bancarios($filtros = array(), $pagina = 1, $por_pagina = 30)
    {
        $params = array();
        $where = $this->_where_mov($filtros, $params);
        $offset = (max(1, (int) $pagina) - 1) * (int) $por_pagina;

        return $this->db->query(
            "SELECT * FROM " . T_FIN_MOVIMENTOS . "
              WHERE " . $where . "
              ORDER BY data DESC, numero DESC
              LIMIT " . (int) $por_pagina . " OFFSET " . (int) $offset,
            $params
        )->result_array();
    }

    public function contar_movimentos_bancarios($filtros = array())
    {
        $params = array();
        $where = $this->_where_mov($filtros, $params);

        $row = $this->db->query(
            "SELECT count(*) AS total,
                    COALESCE(sum(CASE WHEN tipo = 'C' THEN valor ELSE -valor END), 0) AS liquido
               FROM " . T_FIN_MOVIMENTOS . " WHERE " . $where,
            $params
        )->row_array();

        return array('total' => (int) $row['total'], 'liquido' => (float) $row['liquido']);
    }

    public function movimento_bancario($id)
    {
        return $this->db->query(
            "SELECT * FROM " . T_FIN_MOVIMENTOS . " WHERE id = ?",
            array($id)
        )->row_array();
    }

    public function salvar_movimento_bancario($dados, $usuario, $id = NULL, $transacao = TRUE)
    {
        if ($transacao)
        {
            $this->db->trans_begin();
        }

        try
        {
            $data = $this->_data($this->_v($dados, 'data'));
            $data = $data !== NULL ? $data : date('Y-m-d');
            $tipo = mb_strtoupper((string) $this->_texto($this->_v($dados, 'tipo')));
            $tipo = $tipo === 'C' ? 'C' : 'D';
            $valor = (float) $this->_dec($this->_v($dados, 'valor'));

            if ($valor <= 0)
            {
                return $this->_erro('Informe um valor maior que zero.', $transacao);
            }

            $banco = $this->_texto($this->_v($dados, 'banco_codigo'), 20);
            $conta = $this->_texto($this->_v($dados, 'conta'), 25);

            if ($id === NULL)
            {
                $numero = $this->_int($this->_v($dados, 'numero'));

                if ($numero === NULL)
                {
                    $numero = (int) $this->numeracao->proximo('MB');
                }

                $saldo_anterior = $this->saldo_conta($banco, $conta, $data);

                $registro = array(
                    'numero' => $numero,
                    'data' => $data,
                    'banco_codigo' => $banco,
                    'agencia' => $this->_texto($this->_v($dados, 'agencia'), 25),
                    'conta' => $conta,
                    'tipo' => $tipo,
                    'valor' => $valor,
                    'historico' => $this->_texto($this->_v($dados, 'historico')),
                    'conta_pagar_numero' => $this->_int($this->_v($dados, 'conta_pagar_numero')),
                    'conta_pagar_parcela' => $this->_int($this->_v($dados, 'conta_pagar_parcela')),
                    'conta_receber_codigo' => $this->_int($this->_v($dados, 'conta_receber_codigo')),
                    'conta_receber_parcela' => $this->_int($this->_v($dados, 'conta_receber_parcela')),
                    'saldo_anterior' => $saldo_anterior,
                    'saldo_atual' => $saldo_anterior + ($tipo === 'C' ? $valor : -$valor),
                    'usuario_cadastro' => $usuario['login'],
                    'data_cadastro' => date('Y-m-d H:i:s'),
                );

                $this->_inserir(T_FIN_MOVIMENTOS, $registro);

                $novo_id = (int) $this->db->insert_id();
                $delta = ($tipo === 'C' ? 1 : -1) * $valor;

                $this->_deslocar_saldos_movimentos(
                    $banco, $conta, $data, $numero, $novo_id, $delta
                );
            }
            else
            {
                $antes = $this->movimento_bancario($id);

                if (empty($antes))
                {
                    return $this->_erro('Movimento não encontrado.', $transacao);
                }

                if ( ! empty($antes['conta_pagar_numero']) || ! empty($antes['conta_receber_codigo']))
                {
                    return $this->_erro('Movimento vindo de conta a pagar/receber não pode ser alterado.', $transacao);
                }

                $saldo_anterior = $antes['saldo_anterior'] !== NULL
                    ? (float) $antes['saldo_anterior']
                    : $this->saldo_conta($banco, $conta, $data);

                $registro = array(
                    'data' => $data,
                    'banco_codigo' => $banco,
                    'agencia' => $this->_texto($this->_v($dados, 'agencia'), 25),
                    'conta' => $conta,
                    'tipo' => $tipo,
                    'valor' => $valor,
                    'historico' => $this->_texto($this->_v($dados, 'historico')),
                    'conta_pagar_numero' => $this->_int($this->_v($dados, 'conta_pagar_numero')),
                    'conta_pagar_parcela' => $this->_int($this->_v($dados, 'conta_pagar_parcela')),
                    'conta_receber_codigo' => $this->_int($this->_v($dados, 'conta_receber_codigo')),
                    'conta_receber_parcela' => $this->_int($this->_v($dados, 'conta_receber_parcela')),
                    'saldo_anterior' => $saldo_anterior,
                    'saldo_atual' => $saldo_anterior + ($tipo === 'C' ? $valor : -$valor),
                    'usuario_alteracao' => $usuario['login'],
                    'data_alteracao' => date('Y-m-d H:i:s'),
                );

                $this->_atualizar(T_FIN_MOVIMENTOS, $id, $registro, 'id');
            }

            if ($transacao) { $this->db->trans_commit(); }

            return $this->_ok('Movimento gravado.');
        }
        catch (Exception $e)
        {
            if ($transacao) { $this->db->trans_rollback(); }
            return $this->_erro('Erro no movimento: ' . $e->getMessage(), FALSE);
        }
    }

    public function excluir_movimento_bancario($id)
    {
        $mov = $this->movimento_bancario($id);

        if (empty($mov))
        {
            return $this->_erro('Movimento não encontrado.');
        }

        if ( ! empty($mov['conta_pagar_numero']) || ! empty($mov['conta_receber_codigo']))
        {
            return $this->_erro('Movimento vindo de conta a pagar/receber não pode ser excluído.');
        }

        $this->db->query("DELETE FROM " . T_FIN_MOVIMENTOS . " WHERE id = ?", array((int) $id));

        $delta = ((string) $mov['tipo'] === 'C' ? 1 : -1) * (float) $mov['valor'];

        $this->_deslocar_saldos_movimentos(
            $mov['banco_codigo'],
            $mov['conta'],
            $this->_data($mov['data']),
            (int) $mov['numero'],
            (int) $mov['id'],
            -$delta
        );

        return $this->_ok('Movimento excluído.');
    }

    /**
     * Desloca os saldos dos movimentos posteriores da mesma conta bancaria.
     *
     * Ao incluir/excluir um movimento, os movimentos seguintes (ordenados por
     * data/numero/id) recebem o delta. Isso mantem a cadeia coerente a partir
     * do ponto afetado sem recalcular todo o historico legado, preservando
     * eventuais quebras antigas de saldo.
     */
    private function _deslocar_saldos_movimentos($banco, $conta, $data, $numero, $id, $delta)
    {
        if (abs((float) $delta) < 0.005)
        {
            return;
        }

        $this->db->query(
            "UPDATE " . T_FIN_MOVIMENTOS . "
                SET saldo_anterior = saldo_anterior + ?,
                    saldo_atual = saldo_atual + ?
              WHERE banco_codigo IS NOT DISTINCT FROM ?
                AND conta IS NOT DISTINCT FROM ?
                AND (data > ? OR (data = ? AND (COALESCE(numero, 0) > ?
                     OR (COALESCE(numero, 0) = ? AND id > ?))))
                AND saldo_atual IS NOT NULL",
            array(
                (float) $delta, (float) $delta,
                $banco, $conta,
                $data, $data, (int) $numero, (int) $numero, (int) $id,
            )
        );
    }

    public function saldo_conta($banco, $conta, $ate = NULL)
    {
        $sql = "SELECT saldo_atual FROM " . T_FIN_MOVIMENTOS . "
                 WHERE banco_codigo IS NOT DISTINCT FROM ? AND conta IS NOT DISTINCT FROM ?";
        $params = array($banco, $conta);

        if ( ! $this->_vazio($ate))
        {
            $sql .= " AND data <= ?";
            $params[] = $ate;
        }

        $row = $this->db->query($sql . " ORDER BY data DESC, numero DESC, id DESC LIMIT 1", $params)->row_array();

        if ( ! empty($row) && $row['saldo_atual'] !== NULL)
        {
            return (float) $row['saldo_atual'];
        }

        $sql = "SELECT COALESCE(sum(CASE WHEN tipo = 'C' THEN valor ELSE -valor END), 0) AS saldo
                  FROM " . T_FIN_MOVIMENTOS . "
                 WHERE banco_codigo IS NOT DISTINCT FROM ? AND conta IS NOT DISTINCT FROM ?";
        $params = array($banco, $conta);

        if ( ! $this->_vazio($ate))
        {
            $sql .= " AND data <= ?";
            $params[] = $ate;
        }

        $row = $this->db->query($sql, $params)->row_array();

        return (float) $row['saldo'];
    }

    private function _where_mov($f, &$params)
    {
        $where = array('1=1');

        if ( ! empty($f['busca']))
        {
            $t = '%' . trim($f['busca']) . '%';
            $where[] = "(numero::text ILIKE ? OR historico ILIKE ?)";
            $params[] = $t;
            $params[] = $t;
        }

        if ( ! empty($f['banco']))
        {
            $where[] = "banco_codigo = ?";
            $params[] = $f['banco'];
        }

        if ( ! empty($f['agencia']))
        {
            $where[] = "agencia = ?";
            $params[] = $f['agencia'];
        }

        if ( ! empty($f['conta']))
        {
            $where[] = "conta = ?";
            $params[] = $f['conta'];
        }

        if ( ! empty($f['tipo']))
        {
            $where[] = "tipo = ?";
            $params[] = strtoupper($f['tipo']);
        }

        if ( ! empty($f['data_de']))
        {
            $where[] = "data >= ?";
            $params[] = $f['data_de'];
        }

        if ( ! empty($f['data_ate']))
        {
            $where[] = "data <= ?";
            $params[] = $f['data_ate'];
        }

        if ( ! empty($f['vinculo']))
        {
            if ($f['vinculo'] === 'cp')
            {
                $where[] = "conta_pagar_numero IS NOT NULL";
            }
            elseif ($f['vinculo'] === 'cr')
            {
                $where[] = "conta_receber_codigo IS NOT NULL";
            }
            elseif ($f['vinculo'] === 'sem')
            {
                $where[] = "conta_pagar_numero IS NULL AND conta_receber_codigo IS NULL";
            }
        }

        return implode(' AND ', $where);
    }

    // ==================================================================
    // Caixa
    // ==================================================================

    public function caixa_dias($filtros = array(), $pagina = 1, $por_pagina = 30)
    {
        $params = array();
        $where = $this->_where_caixa($filtros, $params);
        $offset = (max(1, (int) $pagina) - 1) * (int) $por_pagina;

        return $this->db->query(
            "SELECT * FROM " . T_FIN_CAIXA_DIARIO . "
              WHERE " . $where . "
              ORDER BY data DESC
              LIMIT " . (int) $por_pagina . " OFFSET " . (int) $offset,
            $params
        )->result_array();
    }

    public function contar_caixa_dias($filtros = array())
    {
        $params = array();
        $where = $this->_where_caixa($filtros, $params);

        $row = $this->db->query(
            "SELECT count(*) AS total FROM " . T_FIN_CAIXA_DIARIO . " WHERE " . $where,
            $params
        )->row_array();

        return (int) $row['total'];
    }

    public function caixa_dia($data)
    {
        return $this->db->query(
            "SELECT * FROM " . T_FIN_CAIXA_DIARIO . " WHERE data = ?",
            array($data)
        )->row_array();
    }

    public function caixa_movimentos($data)
    {
        return $this->db->query(
            "SELECT * FROM " . T_FIN_CAIXA_MOVIMENTOS . "
              WHERE data = ? ORDER BY numero",
            array($data)
        )->result_array();
    }

    public function caixa_movimento($id)
    {
        return $this->db->query(
            "SELECT * FROM " . T_FIN_CAIXA_MOVIMENTOS . " WHERE id = ?",
            array($id)
        )->row_array();
    }

    public function salvar_caixa_movimento($dados, $usuario, $id = NULL, $transacao = TRUE)
    {
        if ($transacao)
        {
            $this->db->trans_begin();
        }

        try
        {
            $data = $this->_data($this->_v($dados, 'data'));
            $data = $data !== NULL ? $data : date('Y-m-d');

            $entrada = (float) $this->_dec($this->_v($dados, 'valor_entrada'));
            $saida = (float) $this->_dec($this->_v($dados, 'valor_saida'));
            $entrada = max(0, $entrada);
            $saida = max(0, $saida);

            if ($entrada <= 0 && $saida <= 0)
            {
                return $this->_erro('Informe o valor de entrada ou de saída.', $transacao);
            }

            $registro = array(
                'data' => $data,
                'setor' => $this->_int($this->_v($dados, 'setor')),
                'documento' => $this->_texto($this->_v($dados, 'documento'), 30),
                'historico' => $this->_texto($this->_v($dados, 'historico')),
                'valor_entrada' => $entrada,
                'valor_saida' => $saida,
                'chamado_numero' => $this->_texto($this->_v($dados, 'chamado_numero'), 16),
                'forma_recebimento' => $this->_int($this->_v($dados, 'forma_recebimento')),
                'documento_recebimento' => $this->_int($this->_v($dados, 'documento_recebimento')),
            );

            if ($id === NULL)
            {
                $row = $this->db->query(
                    "SELECT COALESCE(MAX(numero), 0) + 1 AS proximo
                       FROM " . T_FIN_CAIXA_MOVIMENTOS . " WHERE data = ?",
                    array($data)
                )->row_array();

                $registro['numero'] = (int) $row['proximo'];
                $registro['usuario_cadastro'] = $usuario['login'];
                $registro['data_cadastro'] = date('Y-m-d H:i:s');

                $this->_inserir(T_FIN_CAIXA_MOVIMENTOS, $registro);
            }
            else
            {
                $registro['usuario_alteracao'] = $usuario['login'];
                $registro['data_alteracao'] = date('Y-m-d H:i:s');

                $this->_atualizar(T_FIN_CAIXA_MOVIMENTOS, $id, $registro, 'id');
            }

            $this->recalcular_caixa($data);

            if ($transacao) { $this->db->trans_commit(); }

            return $this->_ok('Movimento de caixa gravado.');
        }
        catch (Exception $e)
        {
            if ($transacao) { $this->db->trans_rollback(); }
            return $this->_erro('Erro no caixa: ' . $e->getMessage(), FALSE);
        }
    }

    public function excluir_caixa_movimento($id)
    {
        $mov = $this->db->query(
            "SELECT * FROM " . T_FIN_CAIXA_MOVIMENTOS . " WHERE id = ?",
            array($id)
        )->row_array();

        if (empty($mov))
        {
            return $this->_erro('Movimento não encontrado.');
        }

        $this->db->query("DELETE FROM " . T_FIN_CAIXA_MOVIMENTOS . " WHERE id = ?", array($id));
        $this->recalcular_caixa($mov['data']);

        return $this->_ok('Movimento excluído.');
    }

    public function fechar_caixa($data, $usuario)
    {
        $proximo_data = date('Y-m-d', strtotime($data . ' +1 day'));
        $proximo      = $this->caixa_dia($proximo_data);

        // Com caixa já cadastrado no dia seguinte, não propaga o fechamento.
        $this->recalcular_caixa($data, empty($proximo));

        $this->db->query(
            "UPDATE " . T_FIN_CAIXA_DIARIO . "
                SET fechado = true, updated_at = now()
              WHERE data = ?",
            array($data)
        );

        $mensagem = 'Caixa fechado.';

        if (empty($proximo))
        {
            $r = $this->abrir_caixa($proximo_data, $usuario);

            $mensagem .= $r['ok']
                ? ' Caixa do dia seguinte aberto.'
                : ' Não foi possível abrir o caixa do dia seguinte: ' . $r['erro'];
        }

        return $this->_ok($mensagem);
    }

    public function reabrir_caixa($data)
    {
        $this->db->query(
            "UPDATE " . T_FIN_CAIXA_DIARIO . "
                SET fechado = false, updated_at = now()
              WHERE data = ?",
            array($data)
        );

        return $this->_ok('Caixa reaberto.');
    }

    public function recalcular_caixa($data, $propagar = TRUE)
    {
        $dia = $this->caixa_dia($data);

        if ( ! empty($dia))
        {
            $abertura = (float) $dia['saldo_anterior'];
        }
        else
        {
            $anterior = $this->db->query(
                "SELECT saldo_atual FROM " . T_FIN_CAIXA_DIARIO . "
                  WHERE data < ? ORDER BY data DESC LIMIT 1",
                array($data)
            )->row_array();

            $abertura = empty($anterior) ? 0.0 : (float) $anterior['saldo_atual'];
        }

        $tot = $this->db->query(
            "SELECT COALESCE(sum(valor_entrada), 0) AS entradas,
                    COALESCE(sum(valor_saida), 0) AS saidas,
                    COALESCE(bool_or(historico ILIKE '%SALDO ANTERIOR%'), false) AS tem_abertura
               FROM " . T_FIN_CAIXA_MOVIMENTOS . " WHERE data = ?",
            array($data)
        )->row_array();

        $entradas = (float) $tot['entradas'];
        $saidas = (float) $tot['saidas'];
        $tem_abertura = ($tot['tem_abertura'] === TRUE || $tot['tem_abertura'] === 't');

        $fechamento = $tem_abertura
            ? $entradas - $saidas
            : $abertura + $entradas - $saidas;

        if (empty($dia))
        {
            $this->db->query(
                "INSERT INTO " . T_FIN_CAIXA_DIARIO . "
                    (data, saldo_anterior, saldo_atual, total_entradas, total_saidas, fechado)
                 VALUES (?, ?, ?, ?, ?, false)",
                array($data, $abertura, $fechamento, $entradas, $saidas)
            );
        }
        else
        {
            $this->db->query(
                "UPDATE " . T_FIN_CAIXA_DIARIO . "
                    SET saldo_anterior = ?, saldo_atual = ?, total_entradas = ?,
                        total_saidas = ?, updated_at = now()
                  WHERE data = ?",
                array($abertura, $fechamento, $entradas, $saidas, $data)
            );
        }

        // Propaga a diferenca de fechamento para os dias seguintes. O ajuste
        // preserva eventuais quebras manuais de abertura entre um dia e outro.
        $fechamento_anterior = empty($dia) ? $abertura : (float) $dia['saldo_atual'];
        $delta = round((float) $fechamento - $fechamento_anterior, 2);

        if ($propagar && abs($delta) >= 0.005)
        {
            $this->db->query(
                "UPDATE " . T_FIN_CAIXA_DIARIO . "
                    SET saldo_anterior = saldo_anterior + ?,
                        saldo_atual = saldo_atual + ?,
                        updated_at = now()
                  WHERE data > ?",
                array($delta, $delta, $data)
            );
        }
    }

    public function caixa_saldo_atual()
    {
        $row = $this->db->query(
            "SELECT saldo_atual FROM " . T_FIN_CAIXA_DIARIO . " ORDER BY data DESC LIMIT 1"
        )->row_array();

        return empty($row) ? 0.0 : (float) $row['saldo_atual'];
    }

    /**
     * Indica se existe dia de caixa aberto em data posterior.
     */
    public function caixa_posterior_aberto($data)
    {
        $row = $this->db->query(
            "SELECT 1 AS existe FROM " . T_FIN_CAIXA_DIARIO . "
              WHERE data > ? AND fechado = false LIMIT 1",
            array($data)
        )->row_array();

        return ! empty($row);
    }

    /**
     * Ultimo dia de caixa anterior a data: data e saldo (valor) do ultimo movimento.
     */
    public function caixa_ultimo_movimento($data)
    {
        $row = $this->db->query(
            "SELECT data, saldo_atual, fechado FROM " . T_FIN_CAIXA_DIARIO . "
              WHERE data < ? ORDER BY data DESC LIMIT 1",
            array($data)
        )->row_array();

        if ( ! empty($row))
        {
            return array(
                'data'    => $row['data'],
                'valor'   => (float) $row['saldo_atual'],
                'fechado' => bd_bool($row['fechado']),
            );
        }

        return array('data' => NULL, 'valor' => 0.0, 'fechado' => FALSE);
    }

    /**
     * Abertura do caixa: lanca entrada com o saldo do dia anterior.
     */
    public function abrir_caixa($data, $usuario)
    {
        $dia = $this->caixa_dia($data);

        if ( ! empty($dia) && bd_bool($dia['fechado']))
        {
            return $this->_erro('O caixa deste dia está fechado. Reabra antes de lançar a abertura.');
        }

        $ja = $this->db->query(
            "SELECT count(*) AS total FROM " . T_FIN_CAIXA_MOVIMENTOS . "
              WHERE data = ? AND historico ILIKE 'ENTRADA REFERENTE A SALDO ANTERIOR%'",
            array($data)
        )->row_array();

        if ((int) $ja['total'] > 0)
        {
            return $this->_erro('O caixa deste dia já foi aberto.');
        }

        $ultimo = $this->caixa_ultimo_movimento($data);

        if ($ultimo['data'] === NULL || $ultimo['valor'] <= 0)
        {
            return $this->_erro('Não há saldo anterior em caixa para realizar a abertura.');
        }

        // A data anterior mais próxima com cadastro fica fechada pela abertura.
        if ( ! $ultimo['fechado'])
        {
            $this->db->query(
                "UPDATE " . T_FIN_CAIXA_DIARIO . "
                    SET fechado = true, updated_at = now()
                  WHERE data = ?",
                array($ultimo['data'])
            );
        }

        $setor = $this->db->query(
            "SELECT id FROM " . T_SETORES . " WHERE nome = ? AND ativo ORDER BY id LIMIT 1",
            array('DESPESAS BIOSTECH')
        )->row_array();

        return $this->salvar_caixa_movimento(array(
            'data'          => $data,
            'setor'         => empty($setor) ? NULL : $setor['id'],
            'historico'     => 'ENTRADA REFERENTE A SALDO ANTERIOR DO DIA ' . data_br($ultimo['data']),
            'valor_entrada' => $ultimo['valor'],
        ), $usuario);
    }

    private function _where_caixa($f, &$params)
    {
        $where = array('1=1');

        if ( ! empty($f['data_de']))
        {
            $where[] = "data >= ?";
            $params[] = $f['data_de'];
        }

        if ( ! empty($f['data_ate']))
        {
            $where[] = "data <= ?";
            $params[] = $f['data_ate'];
        }

        if (isset($f['fechado']) && $f['fechado'] !== '' && $f['fechado'] !== NULL)
        {
            $where[] = $f['fechado'] === 'S' ? "fechado" : "NOT COALESCE(fechado, false)";
        }

        return implode(' AND ', $where);
    }

    // ==================================================================
    // Cheques
    // ==================================================================

    public function cheques($filtros = array(), $pagina = 1, $por_pagina = 30)
    {
        $params = array();
        $where = $this->_where_cheque($filtros, $params);
        $offset = (max(1, (int) $pagina) - 1) * (int) $por_pagina;

        return $this->db->query(
            "SELECT * FROM " . T_FIN_CHEQUES . " WHERE " . $where . "
              ORDER BY data_emissao DESC NULLS LAST, id DESC
              LIMIT " . (int) $por_pagina . " OFFSET " . (int) $offset,
            $params
        )->result_array();
    }

    public function contar_cheques($filtros = array())
    {
        $params = array();
        $where = $this->_where_cheque($filtros, $params);

        $row = $this->db->query(
            "SELECT count(*) AS total, COALESCE(sum(valor), 0) AS valor
               FROM " . T_FIN_CHEQUES . " WHERE " . $where,
            $params
        )->row_array();

        return array('total' => (int) $row['total'], 'valor' => (float) $row['valor']);
    }

    public function cheque($id)
    {
        return $this->db->query("SELECT * FROM " . T_FIN_CHEQUES . " WHERE id = ?", array($id))->row_array();
    }

    public function salvar_cheque($dados, $id = NULL)
    {
        $registro = array(
            'numero' => $this->_texto($this->_v($dados, 'numero'), 20),
            'banco_codigo' => $this->_texto($this->_v($dados, 'banco_codigo'), 20),
            'agencia' => $this->_texto($this->_v($dados, 'agencia'), 25),
            'conta' => $this->_texto($this->_v($dados, 'conta'), 25),
            'valor' => (float) $this->_dec($this->_v($dados, 'valor')),
            'favorecido' => $this->_texto($this->_v($dados, 'favorecido'), 120),
            'data_emissao' => $this->_data($this->_v($dados, 'data_emissao')),
            'data_vencimento' => $this->_data($this->_v($dados, 'data_vencimento')),
            'data_compensacao' => $this->_data($this->_v($dados, 'data_compensacao')),
            'observacao' => $this->_texto($this->_v($dados, 'observacao')),
            'situacao' => $this->_int($this->_v($dados, 'situacao')) ?: 1,
        );

        if ($id === NULL)
        {
            $this->_inserir(T_FIN_CHEQUES, $registro);
        }
        else
        {
            $this->_atualizar(T_FIN_CHEQUES, $id, $registro, 'id');
        }

        return $this->_ok('Cheque gravado.');
    }

    public function excluir_cheque($id)
    {
        $this->db->query("DELETE FROM " . T_FIN_CHEQUES . " WHERE id = ?", array($id));
        return $this->_ok('Cheque excluído.');
    }

    public function compensar_cheque($id, $data)
    {
        $this->db->query(
            "UPDATE " . T_FIN_CHEQUES . "
                SET situacao = 2, data_compensacao = ?, updated_at = now()
              WHERE id = ?",
            array($data, $id)
        );

        return $this->_ok('Cheque compensado.');
    }

    private function _where_cheque($f, &$params)
    {
        $where = array('1=1');

        if ( ! empty($f['busca']))
        {
            $t = '%' . trim($f['busca']) . '%';
            $where[] = "(numero ILIKE ? OR favorecido ILIKE ?)";
            $params[] = $t;
            $params[] = $t;
        }

        if ( ! empty($f['situacao']))
        {
            $where[] = "situacao = ?";
            $params[] = (int) $f['situacao'];
        }

        if ( ! empty($f['banco']))
        {
            $where[] = "banco_codigo = ?";
            $params[] = $f['banco'];
        }

        return implode(' AND ', $where);
    }

    // ==================================================================
    // Balanco
    // ==================================================================

    public function balanco($filtros = array(), $pagina = 1, $por_pagina = 30)
    {
        $params = array();
        $where = array('1=1');

        if ( ! empty($filtros['de']))
        {
            $where[] = "data_inicio >= ?";
            $params[] = $filtros['de'];
        }

        if ( ! empty($filtros['ate']))
        {
            $where[] = "data_fim <= ?";
            $params[] = $filtros['ate'];
        }

        $offset = (max(1, (int) $pagina) - 1) * (int) $por_pagina;

        return $this->db->query(
            "SELECT * FROM " . T_FIN_BALANCO . " WHERE " . implode(' AND ', $where) . "
              ORDER BY data_inicio DESC, id DESC
              LIMIT " . (int) $por_pagina . " OFFSET " . (int) $offset,
            $params
        )->result_array();
    }

    public function contar_balanco($filtros = array())
    {
        $params = array();
        $where = array('1=1');

        if ( ! empty($filtros['de']))
        {
            $where[] = "data_inicio >= ?";
            $params[] = $filtros['de'];
        }

        if ( ! empty($filtros['ate']))
        {
            $where[] = "data_fim <= ?";
            $params[] = $filtros['ate'];
        }

        $row = $this->db->query(
            "SELECT count(*) AS total FROM " . T_FIN_BALANCO . " WHERE " . implode(' AND ', $where),
            $params
        )->row_array();

        return (int) $row['total'];
    }

    public function gerar_balanco($inicio, $fim)
    {
        if ($this->_vazio($inicio) || $this->_vazio($fim))
        {
            return $this->_erro('Informe o período.');
        }

        // Contas a receber faturadas no periodo.
        $cr = $this->db->query(
            "SELECT COALESCE(sum(valor), 0) AS bruto,
                    COALESCE(sum(viss), 0) AS iss,
                    COALESCE(sum(desconto_especial), 0) AS desconto
               FROM " . T_CONTAS_RECEBER . "
              WHERE NOT cancelado AND data_emissao BETWEEN ? AND ?",
            array($inicio, $fim)
        )->row_array();

        // Contas a receber ainda nao faturadas.
        $crf = $this->db->query(
            "SELECT COALESCE(sum(valor), 0) AS bruto,
                    COALESCE(sum(viss), 0) AS iss
               FROM " . T_CONTAS_RECEBER . "
              WHERE NOT cancelado AND NOT faturado
                AND data_vencimento BETWEEN ? AND ?",
            array($inicio, $fim)
        )->row_array();

        // Contas a pagar baixadas no periodo.
        $cp = $this->db->query(
            "SELECT COALESCE(sum(b.valor_pago), 0) AS bruto,
                    COALESCE(sum(b.juros), 0) AS juros,
                    COALESCE(sum(b.multa), 0) AS multa,
                    COALESCE(sum(b.desconto), 0) AS desconto
               FROM " . T_CONTAS_PAGAR_BAIXAS . " b
               JOIN " . T_CONTAS_PAGAR . " p ON p.id = b.conta_pagar_id
              WHERE b.data_pagamento BETWEEN ? AND ? AND NOT p.cancelado",
            array($inicio, $fim)
        )->row_array();

        // Contas a pagar em aberto no periodo.
        $cpf = $this->db->query(
            "SELECT COALESCE(sum(valor), 0) AS bruto
               FROM " . T_CONTAS_PAGAR . "
              WHERE situacao = 1 AND vencimento BETWEEN ? AND ?",
            array($inicio, $fim)
        )->row_array();

        $bruto_faturado = (float) $cr['bruto'];
        $iss_faturado = (float) $cr['iss'];
        $liquido_faturado = $bruto_faturado - $iss_faturado;

        $bruto_pago = (float) $cp['bruto'];
        $juros_pago = (float) $cp['juros'];
        $multa_pago = (float) $cp['multa'];
        $desconto_pago = (float) $cp['desconto'];
        $principal_pago = $bruto_pago - $juros_pago - $multa_pago + $desconto_pago;

        $this->db->query(
            "INSERT INTO " . T_FIN_BALANCO . "
                (data_inicio, data_fim, mes_ano, bruto_faturado, iss_faturado,
                 multa_faturado, juros_faturado, desconto_faturado, liquido_faturado,
                 bruto_faturar, iss_faturar, liquido_faturar, valor_princ_pago,
                 juros_pago, multa_pago, desconto_pago, bruto_pago, valor_princ_pagar,
                 juros_pagar, multa_pagar, bruto_pagar)
             VALUES (?, ?, ?, ?, ?, 0, 0, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, ?)",
            array(
                $inicio, $fim, date('m/Y', strtotime($inicio)),
                $bruto_faturado, $iss_faturado,
                (float) $cr['desconto'], $liquido_faturado,
                (float) $crf['bruto'], (float) $crf['iss'],
                (float) $crf['bruto'] - (float) $crf['iss'],
                $principal_pago, $juros_pago, $multa_pago, $desconto_pago, $bruto_pago,
                (float) $cpf['bruto'], (float) $cpf['bruto'],
            )
        );

        return $this->_ok('Balanço gerado.');
    }

    public function excluir_balanco($id)
    {
        $this->db->query("DELETE FROM " . T_FIN_BALANCO . " WHERE id = ?", array($id));
        return $this->_ok('Balanço excluído.');
    }

    // ==================================================================
    // Indicadores e relatorios
    // ==================================================================

    public function resumo_filtrado($filtros = array())
    {
        $params = array();
        $where = $this->_where_cp($filtros, $params);
        $base = $params; // reuso para as duas consultas abaixo.

        $cp = $this->db->query(
            "SELECT count(*) FILTER (WHERE situacao = 1) AS abertas,
                    COALESCE(sum(valor) FILTER (WHERE situacao = 1), 0) AS valor_aberto,
                    COALESCE(sum(valor) FILTER (WHERE situacao = 1 AND vencimento < CURRENT_DATE), 0) AS valor_vencido,
                    COALESCE(sum(valor_baixado) FILTER (WHERE situacao = 2 AND data_baixa >= date_trunc('month', CURRENT_DATE)), 0) AS pago_mes
               FROM " . T_CONTAS_PAGAR . " p
               LEFT JOIN " . T_FORNECEDORES . " f ON f.codigo = p.fornecedor_codigo
               LEFT JOIN " . T_FIN_CENTROS_CUSTO . " c ON c.codigo = p.centro_custo
              WHERE " . $where,
            $params
        )->row_array();

        return array(
            'cp_abertas' => (int) $cp['abertas'],
            'cp_valor' => (float) $cp['valor_aberto'],
            'cp_vencido' => (float) $cp['valor_vencido'],
            'cp_pago_mes' => (float) $cp['pago_mes'],
        );
    }

    public function resumo()
    {
        $cp = $this->db->query(
            "SELECT count(*) FILTER (WHERE situacao = 1) AS abertas,
                    COALESCE(sum(valor) FILTER (WHERE situacao = 1), 0) AS valor_aberto,
                    COALESCE(sum(valor) FILTER (WHERE situacao = 1 AND vencimento < CURRENT_DATE), 0) AS valor_vencido,
                    COALESCE(sum(valor_baixado) FILTER (WHERE situacao = 2 AND data_baixa >= date_trunc('month', CURRENT_DATE)), 0) AS pago_mes
               FROM " . T_CONTAS_PAGAR
        )->row_array();

        $cr = $this->db->query(
            "SELECT count(*) FILTER (WHERE NOT cancelado
                        AND NOT EXISTS (SELECT 1 FROM " . T_CONTAS_RECEBER_BAIXAS . " b
                                         WHERE b.conta_codigo = c.codigo)) AS abertas,
                    COALESCE(sum(valor) FILTER (WHERE NOT cancelado
                        AND NOT EXISTS (SELECT 1 FROM " . T_CONTAS_RECEBER_BAIXAS . " b
                                         WHERE b.conta_codigo = c.codigo)), 0) AS valor_aberto,
                    COALESCE(sum(valor) FILTER (WHERE NOT cancelado AND data_vencimento < CURRENT_DATE
                        AND NOT EXISTS (SELECT 1 FROM " . T_CONTAS_RECEBER_BAIXAS . " b
                                         WHERE b.conta_codigo = c.codigo)), 0) AS valor_vencido
               FROM " . T_CONTAS_RECEBER . " c"
        )->row_array();

        return array(
            'cp_abertas' => (int) $cp['abertas'],
            'cp_valor' => (float) $cp['valor_aberto'],
            'cp_vencido' => (float) $cp['valor_vencido'],
            'cp_pago_mes' => (float) $cp['pago_mes'],
            'cr_abertas' => (int) $cr['abertas'],
            'cr_valor' => (float) $cr['valor_aberto'],
            'cr_vencido' => (float) $cr['valor_vencido'],
            'caixa' => $this->caixa_saldo_atual(),
        );
    }

    public function posicao_bancaria()
    {
        return $this->db->query(
            "SELECT b.nome AS banco_nome, c.banco_codigo, c.agencia, ag.nome AS agencia_nome, c.conta, c.titular,
                    COALESCE((
                        SELECT m.saldo_atual FROM " . T_FIN_MOVIMENTOS . " m
                         WHERE m.banco_codigo = c.banco_codigo AND m.conta = c.conta
                         ORDER BY m.data DESC, m.numero DESC LIMIT 1
                    ), (
                        SELECT COALESCE(sum(CASE WHEN m.tipo = 'C' THEN m.valor ELSE -m.valor END), 0)
                          FROM " . T_FIN_MOVIMENTOS . " m
                         WHERE m.banco_codigo = c.banco_codigo AND m.conta = c.conta
                    )) AS saldo
               FROM " . T_FIN_CONTAS . " c
               LEFT JOIN " . T_FIN_BANCOS . " b ON b.codigo = c.banco_codigo
               LEFT JOIN " . T_FIN_AGENCIAS . " ag ON ag.banco_codigo = c.banco_codigo AND ag.agencia = c.agencia
              WHERE c.ativo
              ORDER BY b.nome, c.conta"
        )->result_array();
    }

    public function fluxo_caixa($inicio, $fim)
    {
        return $this->db->query(
            "SELECT data, descricao, tipo, valor FROM (
                SELECT b.data_pagamento AS data,
                       'Conta a pagar ' || p.numero || '/' || p.parcela AS descricao,
                       'D' AS tipo, b.valor_pago AS valor
                  FROM " . T_CONTAS_PAGAR_BAIXAS . " b
                  JOIN " . T_CONTAS_PAGAR . " p ON p.id = b.conta_pagar_id
                 WHERE b.data_pagamento BETWEEN ? AND ? AND NOT p.cancelado
                UNION ALL
                SELECT b.data_pagamento,
                       'Conta a receber ' || c.codigo || '/' || c.parcela,
                       'C', b.valor_recebido
                  FROM " . T_CONTAS_RECEBER_BAIXAS . " b
                  JOIN " . T_CONTAS_RECEBER . " c ON c.codigo = b.conta_codigo
                 WHERE b.data_pagamento BETWEEN ? AND ? AND NOT c.cancelado
             ) t
             ORDER BY data, descricao",
            array($inicio, $fim, $inicio, $fim)
        )->result_array();
    }

    public function relatorio_contas_pagar($filtros = array(), $limite = 5000)
    {
        $params = array();
        $where = $this->_where_cp($filtros, $params);

        return $this->db->query(
            "SELECT p.*, f.razao_social AS fornecedor_nome, c.nome AS centro_custo_nome
               FROM " . T_CONTAS_PAGAR . " p
               LEFT JOIN " . T_FORNECEDORES . " f ON f.codigo = p.fornecedor_codigo
               LEFT JOIN " . T_FIN_CENTROS_CUSTO . " c ON c.codigo = p.centro_custo
              WHERE " . $where . "
              ORDER BY p.vencimento NULLS LAST, p.numero, p.parcela
              LIMIT " . (int) $limite,
            $params
        )->result_array();
    }

    public function relatorio_contas_receber($filtros = array(), $limite = 5000)
    {
        $params = array();
        $where = $this->_where_cr($filtros, $params);

        return $this->db->query(
            "SELECT c.*, cl.nome AS cliente_nome, cc.nome AS centro_custo_nome
               FROM " . T_CONTAS_RECEBER . " c
               LEFT JOIN " . T_CLIENTES . " cl ON cl.id = c.cliente_id
               LEFT JOIN " . T_FIN_CENTROS_CUSTO . " cc ON cc.codigo = c.codigo_centro_custo
              WHERE " . $where . "
              ORDER BY c.data_vencimento NULLS LAST, c.codigo, c.parcela
              LIMIT " . (int) $limite,
            $params
        )->result_array();
    }

    // ==================================================================
    // Relatórios gerenciais (aba "Anexo" do Access - F_REL_ANALISE_FINANCEIRA_01)
    // SQL adaptado ao schema PostgreSQL (tabelas biostech_*)
    // ==================================================================

    public function clientes_relatorio()
    {
        return $this->db->query(
            "SELECT DISTINCT cl.id AS \"codigo\", cl.nome
               FROM " . T_CLIENTES . " cl
             INNER JOIN " . T_CONTAS_RECEBER . " cr ON cr.cliente_id = cl.id
             ORDER BY cl.nome"
        )->result_array();
    }

    // ------------------------------------------------------------------
    // Helpers internos dos relatórios
    // ------------------------------------------------------------------

    private function _periodo($filtros, $campo, &$params)
    {
        $where = '';
        if ( ! empty($filtros['de']))
        {
            $where .= " AND $campo >= ?";
            $params[] = $filtros['de'];
        }
        if ( ! empty($filtros['ate']))
        {
            $where .= " AND $campo <= ?";
            $params[] = $filtros['ate'];
        }
        return $where;
    }

    private function _sql_limit($limite)
    {
        return $limite > 0 ? ' LIMIT ' . (int) $limite : '';
    }

    // ------------------------------------------------------------------
    // Faturamento por O.S (A02, A03, B02, B03)
    // ------------------------------------------------------------------

    private function _faturamento_filtros($filtros, &$params)
    {
        $where = "pp.data_vencimento_base IS NOT NULL AND pp.data_vencimento_base > DATE '1900-01-01'";
        // Não lista títulos marcados como "SEM VALOR A RECEBER" (forma/documento)
        $where .= " AND COALESCE(UPPER(dfr.nome),'') <> 'SEM VALOR A RECEBER'";
        $where .= " AND COALESCE(UPPER(ddoc.nome),'') <> 'SEM VALOR A RECEBER'";
        $where .= $this->_periodo($filtros, 'pp.data_vencimento_base', $params);
        if ( ! empty($filtros['cli']))
        {
            $where .= " AND ch.cliente_id = ?";
            $params[] = (int) $filtros['cli'];
        }
        if ( ! empty($filtros['nom']))
        {
            $where .= " AND cl.nome ILIKE ?";
            $params[] = '%' . $filtros['nom'] . '%';
        }
        return $where;
    }

    private function _faturamento_sql($where, $ordem, $limite)
    {
        $s = DB_SCHEMA;
        return <<<SQL
SELECT ca.atendimento_data AS "DT_REAL_ATEND",
       pp.data_emissao AS "DATAPAG",
       pp.data_vencimento_base AS "DATAVENC",
       ch.numero AS "NUM_OS",
       pp.forma_recebimento_codigo AS "FORMA_REC",
       COALESCE(dfr.nome,'') AS "NOM_RECEB",
       pp.documento_codigo AS "DOC_REC",
       COALESCE(ddoc.nome,'') AS "NOM_DOC_REC",
       COALESCE(ch.valor_mao_obra,0) AS "VALMOBRA1",
       COALESCE(SUM(pc.valor_total),0) AS "VALMAT",
       COALESCE(ch.valor_desconto,0) AS "VALDESC1",
       COALESCE(ch.valor_faturado,0) AS "VALGAR",
       (COALESCE(ch.valor_mao_obra,0) + COALESCE(SUM(pc.valor_total),0)
        + COALESCE(ch.valor_faturado,0) - COALESCE(ch.valor_desconto,0)) AS "V_TOTAL"
  FROM $s.biostech_chamados ch
  LEFT JOIN $s.biostech_chamado_atendimento ca ON ca.chamado_numero = ch.numero
  LEFT JOIN $s.biostech_chamado_pecas pc ON pc.chamado_numero = ch.numero AND pc.excluido_em IS NULL
  LEFT JOIN $s.biostech_chamado_planos_pagamento pp ON pp.chamado_numero = ch.numero
  LEFT JOIN $s.biostech_clientes cl ON cl.id = ch.cliente_id
  LEFT JOIN $s.biostech_dominios dfr ON dfr.tipo = 'forma_recebimento' AND dfr.codigo = pp.forma_recebimento_codigo
  LEFT JOIN $s.biostech_dominios ddoc ON ddoc.tipo = 'documento' AND ddoc.codigo = pp.documento_codigo
 WHERE $where
 GROUP BY ca.atendimento_data, pp.data_emissao, pp.data_vencimento_base, ch.numero,
          pp.forma_recebimento_codigo, dfr.nome, pp.documento_codigo, ddoc.nome,
          ch.valor_mao_obra, ch.valor_desconto, ch.valor_faturado
 ORDER BY $ordem
SQL
        . $this->_sql_limit($limite);
    }

    public function relatorio_a02($filtros = array(), $limite = 5000)
    {
        $params = array();
        $where  = $this->_faturamento_filtros($filtros, $params);
        return $this->db->query(
            $this->_faturamento_sql($where,
                'pp.data_vencimento_base, pp.forma_recebimento_codigo, pp.documento_codigo, ch.numero',
                $limite),
            $params
        )->result_array();
    }

    public function relatorio_a03($filtros = array(), $limite = 5000)
    {
        $params = array();
        $where  = $this->_faturamento_filtros($filtros, $params);
        return $this->db->query(
            $this->_faturamento_sql($where,
                'pp.forma_recebimento_codigo, pp.documento_codigo, pp.data_vencimento_base, ch.numero',
                $limite),
            $params
        )->result_array();
    }

    public function relatorio_b02($filtros = array(), $limite = 5000)
    {
        $params = array();
        $where  = $this->_faturamento_filtros($filtros, $params);
        return $this->db->query(
            $this->_faturamento_sql($where,
                'pp.data_vencimento_base, pp.forma_recebimento_codigo, pp.documento_codigo, ch.numero',
                $limite),
            $params
        )->result_array();
    }

    public function relatorio_b03($filtros = array(), $limite = 5000)
    {
        $params = array();
        $where  = $this->_faturamento_filtros($filtros, $params);
        return $this->db->query(
            $this->_faturamento_sql($where,
                'pp.forma_recebimento_codigo, pp.documento_codigo, pp.data_vencimento_base, ch.numero',
                $limite),
            $params
        )->result_array();
    }

    public function pecas_por_chamado($numeros)
    {
        if (empty($numeros))
        {
            return array();
        }

        $ph = implode(',', array_fill(0, count($numeros), '?'));

        $rows = $this->db->query(
            "SELECT pc.chamado_numero,
                    COALESCE(pc.descricao_produto, '') AS \"DES_PROD\",
                    COALESCE(SUM(pc.valor_total), 0) AS \"VALMAT\"
               FROM " . T_CHAMADO_PECAS . " pc
              WHERE pc.chamado_numero IN ($ph)
                AND pc.excluido_em IS NULL
              GROUP BY pc.chamado_numero, pc.descricao_produto
              ORDER BY pc.chamado_numero, pc.descricao_produto",
            array_values($numeros)
        )->result_array();

        $mapa = array();
        foreach ($rows as $r)
        {
            $mapa[$r['chamado_numero']][] = $r;
        }

        return $mapa;
    }

    // ------------------------------------------------------------------
    // Faturamento por Tipo de Equipamento (A04 analítico / A04_02 sintético)
    // ------------------------------------------------------------------

    private function _a04_inner_where($filtros, &$params)
    {
        $where = "COALESCE(cr.valor,0) <> 0";
        $where .= $this->_periodo($filtros, 'COALESCE(b.data_pagamento, cr.data_vencimento)', $params);
        return $where;
    }

    private function _a04_base_sql($where)
    {
        $s = DB_SCHEMA;
        return <<<SQL
SELECT x."TIPOG2", x."DES_EQUIP", x."DATA", x."CODIGO", x."NUM_OS", x."MES_ANO",
       x."V_BRUTO", x."DESC", x."VLIQ"
  FROM (
    SELECT CASE WHEN y."TIPOG" = 'NÃO INFORMADO' AND y."NUMDOC" ILIKE '%CONTRATO%' THEN 'CONTRATO'
                WHEN y."TIPOG" = 'NÃO INFORMADO' AND y."NUMDOC" ILIKE '%VENDA%' THEN 'VENDA'
                ELSE y."TIPOG" END AS "TIPOG2",
           y."DES_EQUIP", y."DATA", y."CODIGO", y."NUM_OS", y."MES_ANO",
           y."V_BRUTO", y."DESC", y."VLIQ"
      FROM (
        SELECT CASE WHEN ce.equipamento_serie IS NOT NULL AND e.tipo_codigo IS NOT NULL THEN d.nome
                    WHEN ce.equipamento_serie IS NULL AND e.tipo_codigo IS NULL THEN 'CONTAS ARQUIVADAS'
                    WHEN ce.lista_equipamento ILIKE '%VENDA%' THEN 'VENDA'
                    ELSE 'SEGURANÇA' END AS "TIPOG",
               COALESCE(e.descricao,'') AS "DES_EQUIP",
               COALESCE(b.data_pagamento, cr.data_vencimento) AS "DATA",
               cr.codigo AS "CODIGO",
               cr.chamado_numero AS "NUM_OS",
               cr.numero_documento AS "NUMDOC",
               to_char(COALESCE(b.data_pagamento, cr.data_vencimento), 'FMMM/YYYY') AS "MES_ANO",
               (COALESCE(cr.valor,0) + COALESCE(b.multa,0) + COALESCE(b.juros,0)) AS "V_BRUTO",
               (COALESCE(b.desconto,0) + COALESCE(cr.viss,0)) AS "DESC",
               (COALESCE(cr.valor,0) + COALESCE(b.multa,0) + COALESCE(b.juros,0)
                - COALESCE(b.desconto,0) - COALESCE(cr.viss,0)) AS "VLIQ"
          FROM $s.biostech_contas_receber cr
          LEFT JOIN $s.biostech_contas_receber_baixas b ON b.conta_codigo = cr.codigo AND b.parcela = cr.parcela
          LEFT JOIN $s.biostech_chamado_equipamento ce ON ce.chamado_numero = cr.chamado_numero
          LEFT JOIN $s.biostech_equipamentos e ON e.numero_serie = ce.equipamento_serie
          LEFT JOIN $s.biostech_dominios d ON d.tipo = 'tipo_equipamento' AND d.codigo = e.tipo_codigo
         WHERE $where
      ) y
  ) x
SQL;
    }

    public function relatorio_a04($filtros = array(), $limite = 5000)
    {
        $params = array();
        $where  = $this->_a04_inner_where($filtros, $params);
        $base   = $this->_a04_base_sql($where);
        $s = DB_SCHEMA;

        $sql = <<<SQL
SELECT q."TIPOG2", q."DES_EQUIP", q."DATA", q."CODIGO", q."NUM_OS",
       SUM(q."V_BRUTO") AS "V_BRUTO",
       SUM(q."DESC") AS "DESC",
       SUM(q."VLIQ") AS "VLIQ"
  FROM ($base) q
 GROUP BY q."TIPOG2", q."DES_EQUIP", q."DATA", q."CODIGO", q."NUM_OS"
 ORDER BY q."TIPOG2", q."DATA"
SQL
        . $this->_sql_limit($limite);

        return $this->db->query($sql, $params)->result_array();
    }

    public function relatorio_a04_02($filtros = array(), $limite = 5000)
    {
        $params = array();
        $where  = $this->_a04_inner_where($filtros, $params);
        $base   = $this->_a04_base_sql($where);

        $mes = '';
        if ( ! empty($filtros['mesano']))
        {
            $mes = ' AND q."MES_ANO" = ?';
            $params[] = $filtros['mesano'];
        }

        $sql = <<<SQL
SELECT q."TIPOG2", q."MES_ANO",
       SUM(q."V_BRUTO") AS "V_BRUTO",
       SUM(q."DESC") AS "DESC",
       SUM(q."VLIQ") AS "VLIQ"
  FROM ($base) q
 WHERE 1 = 1$mes
 GROUP BY q."TIPOG2", q."MES_ANO"
 ORDER BY q."MES_ANO" DESC, q."TIPOG2"
SQL
        . $this->_sql_limit($limite);

        return $this->db->query($sql, $params)->result_array();
    }

    // ------------------------------------------------------------------
    // Transferidos para o Caixa Diário (REL_MOV_CAIXA_02A / 02B)
    // ------------------------------------------------------------------

    private function _mov_caixa($filtros, $ordem, $limite)
    {
        $params = array();
        // Access filtrava por HISTÓRICO LIKE '*O.S Número*'; o ETL não preservou esse texto.
        // Equivalente útil no novo schema: movimentos com entrada de caixa.
        $where  = "COALESCE(cm.valor_entrada,0) <> 0";
        $where .= $this->_periodo($filtros, 'cd.data', $params);
        $s = DB_SCHEMA;

        $sql = <<<SQL
SELECT cd.data AS "DATA",
       cd.data_num AS "DATANUM",
       COALESCE(cd.saldo_atual,0) AS "SALDOANTERIOR1",
       cm.numero AS "NUMOV",
       cm.setor AS "SETOR",
       st.nome AS "NOMSETOR",
       ce.equipamento_serie AS "COD_EQUIP",
       e.tipo_codigo AS "TIPO_EQUIP",
       d.nome AS "NOMTIPO",
       e.descricao AS "DES_EQUIP",
       cm.documento AS "DOCUMENTO",
       cm.historico AS "HISTÓRICO",
       substring(cm.historico from 51 for 23) AS "NUMOS",
       COALESCE(cm.valor_entrada,0) AS "VALOR_ENTRADA1",
       COALESCE(cm.valor_saida,0) AS "VALOR_SAIDA1",
       COALESCE(cm.valor_entrada,0) AS "TOTENT",
       COALESCE(cm.valor_entrada,0) AS "valor"
  FROM $s.biostech_fin_caixa_diario cd
 INNER JOIN $s.biostech_fin_caixa_movimentos cm ON cm.data = cd.data
  LEFT JOIN $s.biostech_setores st ON st.id = cm.setor
  LEFT JOIN $s.biostech_chamado_equipamento ce ON ce.chamado_numero = cm.chamado_numero
  LEFT JOIN $s.biostech_equipamentos e ON e.numero_serie = ce.equipamento_serie
  LEFT JOIN $s.biostech_dominios d ON d.tipo = 'tipo_equipamento' AND d.codigo = e.tipo_codigo
 WHERE $where
 ORDER BY $ordem
SQL
        . $this->_sql_limit($limite);

        return $this->db->query($sql, $params)->result_array();
    }

    public function relatorio_mov_caixa_02a($filtros = array(), $limite = 5000)
    {
        return $this->_mov_caixa($filtros, 'cd.data DESC, cm.numero', $limite);
    }

    public function relatorio_mov_caixa_02b($filtros = array(), $limite = 5000)
    {
        return $this->_mov_caixa($filtros, 'cm.setor, cd.data DESC, cm.numero', $limite);
    }

    // ------------------------------------------------------------------
    // Balanço Mensal (R_BALANCO_MENSAL_01)
    // ------------------------------------------------------------------

    public function relatorio_balanco_mensal($filtros = array(), $limite = 5000)
    {
        $de  = ! empty($filtros['de'])  ? $filtros['de']  : null;
        $ate = ! empty($filtros['ate']) ? $filtros['ate'] : null;
        $params = array();
        if ($de)  { $params[] = $de; }
        if ($ate) { $params[] = $ate; }
        $s = DB_SCHEMA;

        $ini = $de ? "date_trunc('month', ?::date)" : "date_trunc('month', (SELECT min(data_inicio) FROM $s.biostech_fin_balanco))";
        $fim = $ate ? "date_trunc('month', ?::date)" : "date_trunc('month', (SELECT max(data_fim) FROM $s.biostech_fin_balanco))";

        $sql = <<<SQL
WITH meses AS (
    SELECT to_char(m, 'YYYY-MM') AS mes, m
      FROM generate_series($ini, $fim, interval '1 month') m
),
caixa AS (
    SELECT to_char(data, 'YYYY-MM') AS mes,
           SUM(total_entradas) AS entradas,
           SUM(total_saidas) AS saidas,
           (array_agg(saldo_atual ORDER BY data DESC))[1] AS saldo
      FROM $s.biostech_fin_caixa_diario
     GROUP BY 1
),
mb AS (
    SELECT to_char(data, 'YYYY-MM') AS mes,
           SUM(CASE WHEN tipo = 'C' AND conta_receber_codigo IS NOT NULL THEN valor ELSE 0 END) AS credito_cr,
           SUM(CASE WHEN tipo = 'C' AND conta_receber_codigo IS NULL AND conta_pagar_numero IS NULL THEN valor ELSE 0 END) AS credito_outros,
           SUM(CASE WHEN tipo = 'C' THEN valor ELSE 0 END) AS tot_credito,
           SUM(CASE WHEN tipo = 'D' AND conta_pagar_numero IS NOT NULL THEN valor ELSE 0 END) AS debito_cp,
           SUM(CASE WHEN tipo = 'D' AND conta_pagar_numero IS NULL AND conta_receber_codigo IS NULL THEN valor ELSE 0 END) AS debito_outros,
           SUM(CASE WHEN tipo = 'D' THEN valor ELSE 0 END) AS tot_debito
      FROM $s.biostech_fin_movimentos_bancarios
     GROUP BY 1
)
SELECT to_char(me.m, 'MM/YYYY') AS "MANO",
       COALESCE(cx.entradas,0) AS "ENTRADAS",
       COALESCE(cx.saidas,0) AS "SAIDAS",
       COALESCE(cx.saldo,0) AS "SALDO",
       COALESCE(bf.bruto_pago,0) AS "PAGO",
       COALESCE(bf.bruto_pagar,0) AS "PAGAR",
       (COALESCE(bf.bruto_pago,0) + COALESCE(bf.bruto_pagar,0)) AS "TOTAL_CP",
       COALESCE(bf.bruto_faturar,0) AS "RECEBER_BRUTO_01",
       COALESCE(bf.bruto_faturado,0) AS "RECEBIDO_BRUTO_01",
       (COALESCE(bf.bruto_faturar,0) + COALESCE(bf.bruto_faturado,0)) AS "TOT_BRUTO_CR_01",
       COALESCE(bf.liquido_faturar,0) AS "RECEBER_LIQ_01",
       COALESCE(bf.liquido_faturado,0) AS "RECEBIDO_LIQ_01",
       (COALESCE(bf.liquido_faturar,0) + COALESCE(bf.liquido_faturado,0)) AS "TOT_LIQ_CR_01",
       COALESCE(mb.credito_cr,0) AS "CREDITO_CR",
       COALESCE(mb.credito_outros,0) AS "CREDITO_OUTROS",
       COALESCE(mb.tot_credito,0) AS "TOT_CREDITO",
       COALESCE(mb.debito_cp,0) AS "DEBITO_CP",
       COALESCE(mb.debito_outros,0) AS "DEBITO_OUTROS",
       COALESCE(mb.tot_debito,0) AS "TOT_DEBITO",
       (COALESCE(mb.tot_credito,0) - COALESCE(mb.tot_debito,0)) AS "SALDO_MES"
  FROM meses me
  LEFT JOIN caixa cx ON cx.mes = to_char(me.m, 'YYYY-MM')
  LEFT JOIN mb ON mb.mes = to_char(me.m, 'YYYY-MM')
  LEFT JOIN $s.biostech_fin_balanco bf ON bf.mes_ano = to_char(me.m, 'YYYY-MM')
 ORDER BY date_part('year', me.m) DESC, date_part('month', me.m)
SQL
        . $this->_sql_limit($limite);

        return $this->db->query($sql, $params)->result_array();
    }

    // ------------------------------------------------------------------
    // Pedidos de Compra (R_PEDIDO_COMPRA_F_01 / F_02)
    // ------------------------------------------------------------------

    public function relatorio_pedido_compra_f_01($filtros = array(), $limite = 5000)
    {
        $params = array();
        $where  = "1 = 1";
        $where .= $this->_periodo($filtros, 'p.data', $params);
        $where .= " AND p.situacao = 'fechado'";
        $s = DB_SCHEMA;

        $sql = <<<SQL
SELECT p.data AS "DATA",
       p.numero AS "NUMREQ",
       st.nome AS "NOMSETOR",
       f.razao_social AS "NOMFOR",
       i.produto_id AS "COD_PROD",
       pr.descricao AS "DES_PROD",
       pr.unidade AS "UNI_PROD",
       i.quantidade AS "QTDE",
       i.valor_unitario AS "VALUNIT",
       COALESCE(i.desconto_item,0) AS "DESCONTO",
       COALESCE(i.valor_total, i.quantidade * i.valor_unitario) AS "TOTGER"
  FROM $s.biostech_compras_pedidos p
 INNER JOIN $s.biostech_compras_itens i ON i.pedido_numero = p.numero
  LEFT JOIN $s.biostech_produtos pr ON pr.id = i.produto_id
  LEFT JOIN $s.biostech_fornecedores f ON f.codigo = p.fornecedor_codigo
  LEFT JOIN $s.biostech_setores st ON st.id = p.setor_id
 WHERE $where
 ORDER BY p.data, p.numero, pr.descricao
SQL
        . $this->_sql_limit($limite);

        return $this->db->query($sql, $params)->result_array();
    }

    public function relatorio_pedido_compra_f_02($filtros = array(), $limite = 5000)
    {
        $params = array();
        $where  = "1 = 1";
        $where .= $this->_periodo($filtros, 'p.data', $params);
        $where .= " AND p.situacao = 'fechado'";
        $s = DB_SCHEMA;

        $sql = <<<SQL
SELECT f.razao_social AS "NOMFOR",
       p.data AS "DATA",
       pr.descricao AS "DES_PROD",
       pr.unidade AS "UNI_PROD",
       SUM(i.quantidade) AS "QTDE2",
       SUM(COALESCE(i.valor_total, i.quantidade * i.valor_unitario)) AS "TOTGER2"
  FROM $s.biostech_compras_pedidos p
 INNER JOIN $s.biostech_compras_itens i ON i.pedido_numero = p.numero
  LEFT JOIN $s.biostech_produtos pr ON pr.id = i.produto_id
  LEFT JOIN $s.biostech_fornecedores f ON f.codigo = p.fornecedor_codigo
 WHERE $where
 GROUP BY f.razao_social, p.data, pr.descricao, pr.unidade
 ORDER BY f.razao_social, p.data, pr.descricao
SQL
        . $this->_sql_limit($limite);

        return $this->db->query($sql, $params)->result_array();
    }

    // ------------------------------------------------------------------
    // Contas a Receber / Recebidas (CR_01A, 01AA, 01B, 01C, 01R)
    // ------------------------------------------------------------------

    private function _cr_cliente_filtro($filtros, &$params)
    {
        $where = '';
        if ( ! empty($filtros['cli']))
        {
            $where .= " AND cr.cliente_id = ?";
            $params[] = (int) $filtros['cli'];
        }
        if ( ! empty($filtros['nom']))
        {
            $where .= " AND cl.nome ILIKE ?";
            $params[] = '%' . $filtros['nom'] . '%';
        }
        return $where;
    }

    private function _cr_recebidas_sql($where, $ordem, $limite)
    {
        $s = DB_SCHEMA;
        $sql = <<<SQL
SELECT to_char(b.data_pagamento, 'MM/YYYY') AS "MES_ANO",
       cr.data_emissao AS "DATAEMI",
       cr.data_vencimento AS "DATAVENC",
       b.data_pagamento AS "DATA_PAGTO",
       cl.nome AS "NOMCLI",
       cr.codigo AS "CODIGO",
       cr.parcela AS "PARCELA",
       COALESCE(fr.nome,'') AS "NOM_RECEB",
       COALESCE(dr.nome,'') AS "NOM_DOC_REC",
       cr.chamado_numero AS "NUM_OS",
       cr.numero_documento AS "NUMDOC",
       cr.numero_nota_fiscal AS "NUM_NOTA_FISCAL",
       COALESCE(cr.valor,0) AS "VALOR",
       COALESCE(cr.valor,0) AS "VALOR1",
       COALESCE(cr.desconto_especial_perc,0) AS "DESC_ESP",
       COALESCE(cr.vdesp, ROUND(COALESCE(cr.valor,0) * COALESCE(cr.desconto_especial_perc,0) / 100, 2)) AS "VDESP",
       COALESCE(cr.aliq_issqn,0) AS "ALIQ_ISSQN",
       COALESCE(cr.viss,0) AS "VISS",
       COALESCE(cr.vliq,0) AS "VLIQ",
       COALESCE(cr.vliq,0) AS "VLIQ1",
       (COALESCE(cr.valor,0) - COALESCE(cr.vdesp,0)) AS "SUB_TOT"
  FROM $s.biostech_contas_receber cr
 INNER JOIN $s.biostech_contas_receber_baixas b ON b.conta_codigo = cr.codigo AND b.parcela = cr.parcela
  LEFT JOIN $s.biostech_clientes cl ON cl.id = cr.cliente_id
  LEFT JOIN $s.biostech_dominios fr ON fr.tipo = 'forma_recebimento' AND fr.codigo = cr.forma_recebimento_codigo
  LEFT JOIN $s.biostech_dominios dr ON dr.tipo = 'documento' AND dr.codigo = cr.documento_codigo
 WHERE $where
 ORDER BY $ordem
SQL;
        return $sql . $this->_sql_limit($limite);
    }

    private function _cr_abertas_sql($where, $ordem, $limite)
    {
        $s = DB_SCHEMA;
        $sql = <<<SQL
SELECT cr.data_emissao AS "DATAEMI",
       cr.data_vencimento AS "DATAVENC",
       cl.nome AS "NOMCLI",
       cr.codigo AS "CODIGO",
       cr.parcela AS "PARCELA",
       COALESCE(fr.nome,'') AS "NOM_RECEB",
       COALESCE(dr.nome,'') AS "NOM_DOC_REC",
       cr.chamado_numero AS "NUM_OS",
       cr.numero_documento AS "NUMDOC",
       cr.numero_nota_fiscal AS "NUM_NOTA_FISCAL",
       COALESCE(cr.valor,0) AS "VALOR",
       COALESCE(cr.valor,0) AS "VALOR1",
       COALESCE(cr.desconto_especial_perc,0) AS "DESC_ESP",
       COALESCE(cr.vdesp, ROUND(COALESCE(cr.valor,0) * COALESCE(cr.desconto_especial_perc,0) / 100, 2)) AS "VDESP",
       COALESCE(cr.aliq_issqn,0) AS "ALIQ_ISSQN",
       COALESCE(cr.viss,0) AS "VISS",
       COALESCE(cr.vliq,0) AS "VLIQ",
       COALESCE(cr.vliq,0) AS "VLIQ1",
       (COALESCE(cr.valor,0) - COALESCE(cr.vdesp,0)) AS "SUB_TOT"
  FROM $s.biostech_contas_receber cr
  LEFT JOIN $s.biostech_clientes cl ON cl.id = cr.cliente_id
  LEFT JOIN $s.biostech_dominios fr ON fr.tipo = 'forma_recebimento' AND fr.codigo = cr.forma_recebimento_codigo
  LEFT JOIN $s.biostech_dominios dr ON dr.tipo = 'documento' AND dr.codigo = cr.documento_codigo
 WHERE $where
 ORDER BY $ordem
SQL;
        return $sql . $this->_sql_limit($limite);
    }

    public function relatorio_bf_cr_01a($filtros = array(), $limite = 5000)
    {
        $params = array();
        $where  = "1 = 1";
        $where .= $this->_periodo($filtros, 'b.data_pagamento', $params);
        $where .= $this->_cr_cliente_filtro($filtros, $params);

        return $this->db->query(
            $this->_cr_recebidas_sql($where, 'cl.nome, cr.data_vencimento', $limite),
            $params
        )->result_array();
    }

    public function relatorio_bf_cr_01aa($filtros = array(), $limite = 5000)
    {
        $params = array();
        $where  = "1 = 1";
        $where .= $this->_periodo($filtros, 'b.data_pagamento', $params);
        $where .= $this->_cr_cliente_filtro($filtros, $params);

        return $this->db->query(
            $this->_cr_recebidas_sql($where, 'cl.nome, cr.numero_nota_fiscal', $limite),
            $params
        )->result_array();
    }

    public function relatorio_bf_cr_01b($filtros = array(), $limite = 5000)
    {
        $params = array();
        $where  = "cr.numero_nota_fiscal IS NOT NULL
                   AND NOT EXISTS (SELECT 1 FROM " . T_CONTAS_RECEBER_BAIXAS . " bx
                                    WHERE bx.conta_codigo = cr.codigo AND bx.parcela = cr.parcela)";
        $where .= $this->_periodo($filtros, 'cr.data_vencimento', $params);
        $where .= $this->_cr_cliente_filtro($filtros, $params);

        return $this->db->query(
            $this->_cr_abertas_sql($where, 'cr.data_vencimento', $limite),
            $params
        )->result_array();
    }

    public function relatorio_bf_cr_01c($filtros = array(), $limite = 5000)
    {
        $params = array();
        $where  = "cr.numero_nota_fiscal IS NOT NULL";
        $where .= $this->_periodo($filtros, 'cr.data_emissao', $params);
        $where .= $this->_cr_cliente_filtro($filtros, $params);

        return $this->db->query(
            $this->_cr_recebidas_sql($where, 'cl.nome, cr.numero_nota_fiscal', $limite),
            $params
        )->result_array();
    }

    public function relatorio_bf_cr_01r($filtros = array(), $limite = 5000)
    {
        $params = array();
        $where  = "cr.numero_nota_fiscal IS NOT NULL
                   AND NOT EXISTS (SELECT 1 FROM " . T_CONTAS_RECEBER_BAIXAS . " bx
                                    WHERE bx.conta_codigo = cr.codigo AND bx.parcela = cr.parcela)";
        $where .= $this->_periodo($filtros, 'cr.data_vencimento', $params);
        $where .= $this->_cr_cliente_filtro($filtros, $params);

        return $this->db->query(
            $this->_cr_abertas_sql($where, 'cr.data_emissao, cr.numero_nota_fiscal, cl.nome', $limite),
            $params
        )->result_array();
    }

    // ------------------------------------------------------------------
    // Contas a Pagar / Pagas (CP_01A, 01B, 02A, 02B, 02C, 02C_ANO, 02D)
    // ------------------------------------------------------------------

    private function _cp_pagas_sql($where, $ordem, $limite)
    {
        $s = DB_SCHEMA;
        $sql = <<<SQL
SELECT to_char(b.data_pagamento, 'MM/YYYY') AS "MES_ANO",
       COALESCE(f.razao_social,'') AS "NOMFOR",
       COALESCE(cc.nome,'Não Informado') AS "CC",
       b.data_pagamento AS "DATA_PAGTO",
       COALESCE(fr.nome,'') AS "NOM_RECEB",
       COALESCE(dr.nome,'') AS "NOM_DOC_REC",
       p.numero AS "CODIGO",
       p.parcela AS "PARCELA",
       COALESCE(p.valor,0) AS "V_PRINC",
       COALESCE(b.juros,0) AS "V_JUROS",
       COALESCE(b.multa,0) AS "V_MULTA",
       COALESCE(b.desconto,0) AS "V_DESC",
       (COALESCE(p.valor,0) + COALESCE(b.multa,0) + COALESCE(b.juros,0) - COALESCE(b.desconto,0)) AS "V_BRUTO",
       (COALESCE(p.valor,0) + COALESCE(b.multa,0) + COALESCE(b.juros,0) - COALESCE(b.desconto,0)) AS "V_LIQ",
       p.vencimento AS "DATAVENC"
  FROM $s.biostech_contas_pagar p
 INNER JOIN $s.biostech_contas_pagar_baixas b ON b.conta_pagar_id = p.id
  LEFT JOIN $s.biostech_fornecedores f ON f.codigo = p.fornecedor_codigo
  LEFT JOIN $s.biostech_fin_centros_custo cc ON cc.codigo = p.centro_custo
  LEFT JOIN $s.biostech_dominios fr ON fr.tipo = 'forma_recebimento' AND fr.codigo = p.forma_recebimento
  LEFT JOIN $s.biostech_dominios dr ON dr.tipo = 'documento' AND dr.codigo = p.documento_recebimento
 WHERE $where
 ORDER BY $ordem
SQL;
        return $sql . $this->_sql_limit($limite);
    }

    private function _cp_abertas_sql($where, $ordem, $limite)
    {
        $s = DB_SCHEMA;
        $sql = <<<SQL
SELECT to_char(p.vencimento, 'MM/YYYY') AS "MES_ANO",
       COALESCE(f.razao_social,'') AS "NOMFOR",
       COALESCE(cc.nome,'Não Informado') AS "CC",
       NULL::date AS "DATA_PAGTO",
       COALESCE(fr.nome,'') AS "NOM_RECEB",
       COALESCE(dr.nome,'') AS "NOM_DOC_REC",
       p.numero AS "CODIGO",
       p.parcela AS "PARCELA",
       COALESCE(p.valor,0) AS "V_PRINC",
       0::numeric AS "V_JUROS",
       0::numeric AS "V_MULTA",
       0::numeric AS "V_DESC",
       COALESCE(p.valor,0) AS "V_BRUTO",
       COALESCE(p.valor,0) AS "V_LIQ",
       p.vencimento AS "DATAVENC"
  FROM $s.biostech_contas_pagar p
  LEFT JOIN $s.biostech_fornecedores f ON f.codigo = p.fornecedor_codigo
  LEFT JOIN $s.biostech_fin_centros_custo cc ON cc.codigo = p.centro_custo
  LEFT JOIN $s.biostech_dominios fr ON fr.tipo = 'forma_recebimento' AND fr.codigo = p.forma_recebimento
  LEFT JOIN $s.biostech_dominios dr ON dr.tipo = 'documento' AND dr.codigo = p.documento_recebimento
 WHERE $where
 ORDER BY $ordem
SQL;
        return $sql . $this->_sql_limit($limite);
    }

    public function relatorio_bf_cp_02a($filtros = array(), $limite = 5000)
    {
        $params = array();
        $where  = "1 = 1";
        $where .= $this->_periodo($filtros, 'b.data_pagamento', $params);

        return $this->db->query(
            $this->_cp_pagas_sql($where, 'cc.nome, f.razao_social, b.data_pagamento', $limite),
            $params
        )->result_array();
    }

    public function relatorio_bf_cp_01a($filtros = array(), $limite = 5000)
    {
        $params = array();
        $where  = "1 = 1";
        $where .= $this->_periodo($filtros, 'b.data_pagamento', $params);

        return $this->db->query(
            $this->_cp_pagas_sql($where, 'f.razao_social, p.vencimento', $limite),
            $params
        )->result_array();
    }

    public function relatorio_bf_cp_02b($filtros = array(), $limite = 5000)
    {
        $params = array();
        $where  = "p.situacao = 1";
        $where .= $this->_periodo($filtros, 'p.vencimento', $params);

        return $this->db->query(
            $this->_cp_abertas_sql($where, 'cc.nome, p.vencimento', $limite),
            $params
        )->result_array();
    }

    public function relatorio_bf_cp_01b($filtros = array(), $limite = 5000)
    {
        $params = array();
        $where  = "p.situacao = 1";
        $where .= $this->_periodo($filtros, 'p.vencimento', $params);

        return $this->db->query(
            $this->_cp_abertas_sql($where, 'f.razao_social, p.vencimento', $limite),
            $params
        )->result_array();
    }

    public function relatorio_bf_cp_02c($filtros = array(), $limite = 5000)
    {
        $params = array();
        $where  = "1 = 1";
        $where .= $this->_periodo($filtros, 'b.data_pagamento', $params);
        if ( ! empty($filtros['mesano']))
        {
            $where .= " AND to_char(b.data_pagamento, 'FMMM/YYYY') = ?";
            $params[] = $filtros['mesano'];
        }

        $base = $this->_cp_pagas_sql($where, '1', 0);

        $sql = <<<SQL
SELECT q."MES_ANO", q."CC",
       SUM(q."V_PRINC") AS "PRINCIPAL",
       SUM(q."V_JUROS" + q."V_MULTA" + q."V_DESC") AS "TAXAS",
       SUM(q."V_LIQ") AS "LIQUIDO"
  FROM ($base) q
 GROUP BY q."MES_ANO", q."CC"
 ORDER BY q."MES_ANO" DESC, q."CC"
SQL
        . $this->_sql_limit($limite);

        return $this->db->query($sql, $params)->result_array();
    }

    public function relatorio_bf_cp_02c_ano($filtros = array(), $limite = 5000)
    {
        $params = array();
        $where  = "1 = 1";

        $base = $this->_cp_pagas_sql($where, '1', 0);

        $sql = <<<SQL
SELECT q."CC",
       SUM(q."V_PRINC") AS "PRINCIPAL",
       SUM(q."V_JUROS" + q."V_MULTA" + q."V_DESC") AS "TAXAS",
       SUM(q."V_LIQ") AS "LIQUIDO"
  FROM ($base) q
 GROUP BY q."CC"
 ORDER BY q."CC"
SQL
        . $this->_sql_limit($limite);

        return $this->db->query($sql, $params)->result_array();
    }

    public function relatorio_bf_cp_02d($filtros = array(), $limite = 5000)
    {
        $params = array();
        $where  = "p.situacao = 1";
        $where .= $this->_periodo($filtros, 'p.vencimento', $params);
        $s = DB_SCHEMA;

        $sql = <<<SQL
SELECT COALESCE(cc.nome,'Não Informado') AS "NOME_CUSTO",
       SUM(COALESCE(p.valor,0)) AS "V_PRINC"
  FROM $s.biostech_contas_pagar p
  LEFT JOIN $s.biostech_fin_centros_custo cc ON cc.codigo = p.centro_custo
 WHERE $where
 GROUP BY cc.nome
 ORDER BY cc.nome
SQL
        . $this->_sql_limit($limite);

        return $this->db->query($sql, $params)->result_array();
    }

    public function relatorio_b02a()
    {
        // Sub-relatório do B02 (peças aplicadas) - tratado na view
        return array();
    }

    private function _ok($mensagem = '', $extra = array())
    {
        return array_merge(array('ok' => TRUE, 'erro' => NULL, 'mensagem' => $mensagem), $extra);
    }

    private function _erro($mensagem, $transacao = FALSE)
    {
        if ($transacao)
        {
            $this->db->trans_rollback();
        }

        return array('ok' => FALSE, 'erro' => $mensagem, 'mensagem' => $mensagem);
    }

    private function _inserir($tabela, array $dados)
    {
        $colunas = array_keys($dados);
        $marcas = rtrim(str_repeat('?, ', count($colunas)), ', ');

        $this->db->query(
            "INSERT INTO " . $tabela . " (" . implode(', ', $colunas) . ")
             VALUES (" . $marcas . ")",
            $this->_normalizar($dados)
        );
    }

    private function _atualizar($tabela, $id, array $dados, $pk = 'id')
    {
        $sets = array();

        foreach (array_keys($dados) as $coluna)
        {
            $sets[] = $coluna . ' = ?';
        }

        $params = $this->_normalizar($dados);
        $params[] = $id;

        $this->db->query(
            "UPDATE " . $tabela . " SET " . implode(', ', $sets) . ", updated_at = now()
              WHERE " . $pk . " = ?",
            $params
        );
    }

    private function _normalizar(array $dados)
    {
        $params = array();

        foreach ($dados as $valor)
        {
            $params[] = is_bool($valor) ? ($valor ? 'true' : 'false') : $valor;
        }

        return $params;
    }

    private function _v($a, $k)
    {
        return isset($a[$k]) ? $a[$k] : NULL;
    }

    private function _bool($v)
    {
        return is_bool($v)
            ? $v
            : in_array(strtolower((string) $v), array('t', 'true', '1', 's', 'sim'), TRUE);
    }

    private function _vazio($v)
    {
        return $v === NULL || $v === '' || $v === FALSE
            || (is_string($v) && trim($v) === '');
    }

    private function _int($v)
    {
        return $this->_vazio($v) ? NULL : (int) $v;
    }

    private function _dec($v)
    {
        if ($this->_vazio($v))
        {
            return NULL;
        }

        if (is_string($v))
        {
            $v = trim($v);
            $v = str_replace(array('R$', ' ', "\xc2\xa0"), '', $v);

            if (strpos($v, ',') !== FALSE && strpos($v, '.') !== FALSE)
            {
                $v = str_replace('.', '', $v);
            }

            $v = str_replace(',', '.', $v);
        }

        return is_numeric($v) ? (float) $v : NULL;
    }

    private function _texto($v, $limite = NULL)
    {
        if ($this->_vazio($v))
        {
            return NULL;
        }

        $v = trim((string) $v);

        if ( ! mb_check_encoding($v, 'UTF-8'))
        {
            $v = @iconv('UTF-8', 'UTF-8//IGNORE', $v);
        }

        $v = preg_replace('/[\x{0000}-\x{0008}\x{000B}\x{000C}\x{000E}-\x{001F}\x{007F}-\x{009F}]/u', ' ', $v);
        $v = trim(preg_replace('/[ ]{2,}/', ' ', $v));

        if ($v === '')
        {
            return NULL;
        }

        return $limite === NULL ? $v : mb_substr($v, 0, $limite, 'UTF-8');
    }

    private function _data($v)
    {
        if ($this->_vazio($v))
        {
            return NULL;
        }

        $v = trim((string) $v);

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $v, $m))
        {
            return checkdate((int) $m[2], (int) $m[3], (int) $m[1])
                ? $m[1] . '-' . $m[2] . '-' . $m[3] : NULL;
        }

        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})/', $v, $m))
        {
            return checkdate((int) $m[2], (int) $m[1], (int) $m[3])
                ? $m[3] . '-' . $m[2] . '-' . $m[1] : NULL;
        }

        return NULL;
    }
}
