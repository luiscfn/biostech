<?php
/**
 * Estoque_model - saldos, movimentos, entradas, saidas, ajustes e catalogos.
 *
 * Regras:
 *  - saldo nunca negativo (D-04);
 *  - movimentos imutaveis: correcao por estorno, nao por UPDATE;
 *  - entrada atualiza o custo de compra do produto;
 *  - saida soma em quantidade_consumida;
 *  - ajuste de inventario grava cabecalho + item + movimento.
 */
class Estoque_model extends MY_Model
{
    /** tipos de movimento */
    private static $tipos = array('entrada', 'saida', 'ajuste');

    public function __construct()
    {
        parent::__construct();
        $this->tabela = T_ESTOQUE_MOVIMENTOS;
        $this->pk     = 'id';
    }

    // ==================================================================
    // Saldos
    // ==================================================================

    private function _from_saldos()
    {
        return "FROM " . T_PRODUTOS . " p
                 LEFT JOIN " . T_ESTOQUE_SALDOS . " s ON s.produto_id = p.id
                 LEFT JOIN " . T_ESTOQUE_GRUPOS . " g ON g.codigo = p.grupo
                 LEFT JOIN " . T_ESTOQUE_SUBGRUPOS . " sg
                        ON sg.grupo_codigo = p.grupo AND sg.codigo = p.subgrupo
                 LEFT JOIN " . T_ESTOQUE_ESTANTES . " e ON e.codigo = p.estante
                 LEFT JOIN " . T_ESTOQUE_PRATELEIRAS . " pr
                        ON pr.estante_codigo = p.estante AND pr.codigo = p.prateleira";
    }

    private function _filtro_saldos($filtros)
    {
        $onde   = array();
        $params = array();

        $busca = isset($filtros['busca']) ? trim((string) $filtros['busca']) : '';

        if ($busca !== '')
        {
            $sem_acento = "translate(lower(%s), 'Ã¡Ã Ã£Ã¢Ã¤Ã©Ã¨ÃªÃ«Ã­Ã¬Ã®Ã¯Ã³Ã²ÃµÃ´Ã¶ÃºÃ¹Ã»Ã¼Ã§', 'aaaaaeeeeiiiiooooouuuuc')";
            $termo      = '%' . mb_strtolower($busca, 'UTF-8') . '%';

            $onde[] = '(' . sprintf($sem_acento, 'p.descricao') . ' LIKE ?'
                    . ' OR ' . sprintf($sem_acento, 'p.marca') . ' LIKE ?'
                    . ' OR lower(p.codigo) LIKE ?)';

            $params[] = $termo;
            $params[] = $termo;
            $params[] = $termo;
        }

        if ( ! empty($filtros['grupo']))
        {
            $onde[]   = 'p.grupo = ?';
            $params[] = $filtros['grupo'];
        }

        if ( ! empty($filtros['subgrupo']))
        {
            $onde[]   = 'p.subgrupo = ?';
            $params[] = $filtros['subgrupo'];
        }

        if ( ! empty($filtros['estante']))
        {
            $onde[]   = 'p.estante = ?';
            $params[] = (int) $filtros['estante'];
        }

        if ( ! empty($filtros['prateleira']))
        {
            $onde[]   = 'p.prateleira = ?';
            $params[] = (int) $filtros['prateleira'];
        }

        $situacao = isset($filtros['situacao']) ? $filtros['situacao'] : '';

        if ($situacao === 'ativos')
        {
            $onde[] = 'p.ativo';
        }
        elseif ($situacao === 'inativos')
        {
            $onde[] = 'NOT p.ativo';
        }
        elseif ($situacao === 'abaixo')
        {
            $onde[] = 'p.ativo AND COALESCE(s.quantidade, 0) <= p.estoque_minimo';
        }
        elseif ($situacao === 'zerado')
        {
            $onde[] = 'COALESCE(s.quantidade, 0) = 0';
        }
        elseif ($situacao === 'saldo')
        {
            $onde[] = 'COALESCE(s.quantidade, 0) > 0';
        }

        return array(
            $onde ? 'WHERE ' . implode(' AND ', $onde) : '',
            $params,
        );
    }

    public function listar_saldos($filtros = array(), $limit = NULL, $offset = NULL, $ordem = 'produto')
    {
        list($where, $params) = $this->_filtro_saldos($filtros);

        $ordens = array(
            'produto'  => 'p.descricao',
            'saldo'    => 'COALESCE(s.quantidade, 0), p.descricao',
            'menor'    => 'COALESCE(s.quantidade, 0) ASC, p.descricao',
            'maior'    => 'COALESCE(s.quantidade, 0) DESC, p.descricao',
            'valor'    => '(COALESCE(s.quantidade, 0) * p.valor_compra) DESC, p.descricao',
            'codigo'   => 'p.codigo NULLS LAST, p.descricao',
        );

        $order = isset($ordens[$ordem]) ? $ordens[$ordem] : $ordens['produto'];

        $sql = "SELECT p.id, p.codigo, p.descricao, p.unidade, p.grupo, g.nome AS grupo_nome,
                       p.subgrupo, sg.nome AS subgrupo_nome,
                       p.estante, e.nome AS estante_nome,
                       p.prateleira, pr.nome AS prateleira_nome,
                       p.estoque_minimo, p.valor_compra, p.valor_venda,
                       CASE WHEN p.valor_compra > 0
                            THEN round(((p.valor_venda - p.valor_compra) / p.valor_compra) * 100, 2)
                       END AS perc_lucro,
                       p.marca, p.ativo,
                       COALESCE(s.quantidade, 0) AS saldo,
                       COALESCE(s.quantidade_consumida, 0) AS consumida,
                       EXISTS (
                           SELECT 1 FROM " . T_ESTOQUE_MOVIMENTOS . " m
                            WHERE m.produto_id = p.id
                       ) AS tem_movimentos
                  " . $this->_from_saldos() . "
                  {$where}
                 ORDER BY {$order}";

        if ($limit !== NULL)
        {
            $sql .= ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
        }

        return $this->db->query($sql, $params)->result_array();
    }

    public function total_saldos($filtros = array())
    {
        list($where, $params) = $this->_filtro_saldos($filtros);

        $sql = "SELECT count(*) AS total " . $this->_from_saldos() . " {$where}";
        $row = $this->db->query($sql, $params)->row_array();

        return (int) $row['total'];
    }

    public function stats()
    {
        $sql = "SELECT count(*) AS produtos,
                       count(*) FILTER (WHERE p.ativo) AS ativos,
                       count(*) FILTER (WHERE p.ativo AND COALESCE(s.quantidade, 0) <= p.estoque_minimo) AS abaixo_minimo,
                       count(*) FILTER (WHERE COALESCE(s.quantidade, 0) = 0) AS zerados,
                       COALESCE(sum(COALESCE(s.quantidade, 0) * p.valor_compra), 0) AS valor_estoque
                  FROM " . T_PRODUTOS . " p
                  LEFT JOIN " . T_ESTOQUE_SALDOS . " s ON s.produto_id = p.id";

        $row = $this->db->query($sql)->row_array();

        $mov = $this->db->query(
            "SELECT count(*) AS movimentos
               FROM " . T_ESTOQUE_MOVIMENTOS . "
              WHERE created_at >= date_trunc('month', now())"
        )->row_array();

        $row['movimentos_mes'] = (int) $mov['movimentos'];

        return $row;
    }

    // ==================================================================
    // Produto / ficha de estoque
    // ==================================================================

    public function por_produto($id)
    {
        $sql = "SELECT p.*, COALESCE(s.quantidade, 0) AS saldo,
                       COALESCE(s.quantidade_consumida, 0) AS consumida,
                       g.nome AS grupo_nome, sg.nome AS subgrupo_nome,
                       e.nome AS estante_nome, pr.nome AS prateleira_nome
                  FROM " . T_PRODUTOS . " p
                  LEFT JOIN " . T_ESTOQUE_SALDOS . " s ON s.produto_id = p.id
                  LEFT JOIN " . T_ESTOQUE_GRUPOS . " g ON g.codigo = p.grupo
                  LEFT JOIN " . T_ESTOQUE_SUBGRUPOS . " sg
                         ON sg.grupo_codigo = p.grupo AND sg.codigo = p.subgrupo
                  LEFT JOIN " . T_ESTOQUE_ESTANTES . " e ON e.codigo = p.estante
                  LEFT JOIN " . T_ESTOQUE_PRATELEIRAS . " pr
                         ON pr.estante_codigo = p.estante AND pr.codigo = p.prateleira
                 WHERE p.id = ?";

        return $this->db->query($sql, array((int) $id))->row_array();
    }

    public function movimentos_produto($id, $limit = 50)
    {
        return $this->db->query(
            "SELECT m.*, f.razao_social AS fornecedor_nome
               FROM " . T_ESTOQUE_MOVIMENTOS . " m
               LEFT JOIN " . T_FORNECEDORES . " f ON f.codigo = m.fornecedor_id
              WHERE m.produto_id = ?
              ORDER BY m.created_at DESC, m.id DESC
              LIMIT " . (int) $limit,
            array((int) $id)
        )->result_array();
    }

    // ==================================================================
    // Movimentos
    // ==================================================================

    private function _filtro_movimentos($filtros)
    {
        $onde   = array();
        $params = array();

        $busca = isset($filtros['busca']) ? trim((string) $filtros['busca']) : '';

        if ($busca !== '')
        {
            $sem_acento = "translate(lower(%s), 'Ã¡Ã Ã£Ã¢Ã¤Ã©Ã¨ÃªÃ«Ã­Ã¬Ã®Ã¯Ã³Ã²ÃµÃ´Ã¶ÃºÃ¹Ã»Ã¼Ã§', 'aaaaaeeeeiiiiooooouuuuc')";
            $termo      = '%' . mb_strtolower($busca, 'UTF-8') . '%';

            $onde[] = '(' . sprintf($sem_acento, 'p.descricao') . ' LIKE ? OR lower(p.codigo) LIKE ?)';
            $params[] = $termo;
            $params[] = $termo;
        }

        if ( ! empty($filtros['tipo']) && in_array($filtros['tipo'], self::$tipos, TRUE))
        {
            $onde[]   = 'm.tipo = ?';
            $params[] = $filtros['tipo'];
        }

        if ( ! empty($filtros['origem']))
        {
            $onde[]   = 'm.origem = ?';
            $params[] = $filtros['origem'];
        }

        if ( ! empty($filtros['produto_id']))
        {
            $onde[]   = 'm.produto_id = ?';
            $params[] = (int) $filtros['produto_id'];
        }

        if ( ! empty($filtros['chamado']))
        {
            $onde[]   = 'm.chamado_numero = ?';
            $params[] = $filtros['chamado'];
        }

        if ( ! empty($filtros['data_ini']))
        {
            $onde[]   = 'm.created_at::date >= ?';
            $params[] = $filtros['data_ini'];
        }

        if ( ! empty($filtros['data_fim']))
        {
            $onde[]   = 'm.created_at::date <= ?';
            $params[] = $filtros['data_fim'];
        }

        return array(
            $onde ? 'WHERE ' . implode(' AND ', $onde) : '',
            $params,
        );
    }

    // ==================================================================
    // InventÃ¡rio (contagem multi-itens)
    // ==================================================================

    public function listar_inventarios($filtros = array(), $limit = NULL, $offset = NULL)
    {
        $onde = array('1=1');
        $params = array();

        if ( ! empty($filtros['data_inicio'])) { $onde[] = 'i.data >= ?'; $params[] = $filtros['data_inicio']; }
        if ( ! empty($filtros['data_fim']))    { $onde[] = 'i.data <= ?'; $params[] = $filtros['data_fim']; }
        if ( ! empty($filtros['status']))      { $onde[] = 'i.status = ?'; $params[] = $filtros['status']; }
        if ( ! empty($filtros['funcionario_contagem_id'])) { $onde[] = 'i.funcionario_contagem_id = ?'; $params[] = (int) $filtros['funcionario_contagem_id']; }
        if ( ! empty($filtros['funcionario_lancamento_id'])) { $onde[] = 'i.funcionario_lancamento_id = ?'; $params[] = (int) $filtros['funcionario_lancamento_id']; }

        $sql = "SELECT i.*,
                       (SELECT u.nome FROM " . T_USUARIOS . " u WHERE u.funcionario_id = i.funcionario_contagem_id ORDER BY u.id LIMIT 1) AS funcionario_contagem_nome,
                       (SELECT u.nome FROM " . T_USUARIOS . " u WHERE u.funcionario_id = i.funcionario_lancamento_id ORDER BY u.id LIMIT 1) AS funcionario_lancamento_nome,
                       (SELECT COUNT(*) FROM material_grafico.biostech_estoque_inventario_itens ii WHERE ii.inventario_id = i.id) AS itens
                  FROM material_grafico.biostech_estoque_inventarios i
                 WHERE " . implode(' AND ', $onde) . "
                 ORDER BY i.id DESC";

        if ($limit !== NULL) { $sql .= ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset; }

        return $this->db->query($sql, $params)->result_array();
    }

    public function total_inventarios($filtros = array())
    {
        $onde = array('1=1');
        $params = array();
        if ( ! empty($filtros['data_inicio'])) { $onde[] = 'i.data >= ?'; $params[] = $filtros['data_inicio']; }
        if ( ! empty($filtros['data_fim']))    { $onde[] = 'i.data <= ?'; $params[] = $filtros['data_fim']; }
        if ( ! empty($filtros['status']))      { $onde[] = 'i.status = ?'; $params[] = $filtros['status']; }
        if ( ! empty($filtros['funcionario_contagem_id'])) { $onde[] = 'i.funcionario_contagem_id = ?'; $params[] = (int) $filtros['funcionario_contagem_id']; }
        if ( ! empty($filtros['funcionario_lancamento_id'])) { $onde[] = 'i.funcionario_lancamento_id = ?'; $params[] = (int) $filtros['funcionario_lancamento_id']; }
        $row = $this->db->query(
            "SELECT COUNT(*) AS total FROM material_grafico.biostech_estoque_inventarios i WHERE " . implode(' AND ', $onde),
            $params
        )->row_array();
        return isset($row['total']) ? (int) $row['total'] : 0;
    }

    public function obter_inventario($id)
    {
        return $this->db->query(
            "SELECT i.*,
                    (SELECT u.nome FROM " . T_USUARIOS . " u WHERE u.funcionario_id = i.funcionario_contagem_id ORDER BY u.id LIMIT 1) AS funcionario_contagem_nome,
                    (SELECT u.nome FROM " . T_USUARIOS . " u WHERE u.funcionario_id = i.funcionario_lancamento_id ORDER BY u.id LIMIT 1) AS funcionario_lancamento_nome
               FROM material_grafico.biostech_estoque_inventarios i
              WHERE i.id = ?",
            array((int) $id)
        )->row_array();
    }

    public function itens_inventario($inventario_id)
    {
        return $this->db->query(
            "SELECT ii.*, p.descricao AS produto, p.codigo AS produto_codigo, p.unidade,
                    COALESCE(es.quantidade, 0) AS saldo_atual
               FROM material_grafico.biostech_estoque_inventario_itens ii
               JOIN " . T_PRODUTOS . " p ON p.id = ii.produto_id
               LEFT JOIN " . T_ESTOQUE_SALDOS . " es ON es.produto_id = ii.produto_id
              WHERE ii.inventario_id = ?
              ORDER BY p.descricao",
            array((int) $inventario_id)
        )->result_array();
    }

    public function salvar_inventario($id, $dados, $usuario)
    {
        $cab = array(
            'data'       => ! empty($dados['data']) ? $dados['data'] : date('Y-m-d'),
            'observacao' => isset($dados['observacao']) ? trim((string) $dados['observacao']) : NULL,
            'funcionario_contagem_id'  => ! empty($dados['funcionario_contagem_id']) ? (int) $dados['funcionario_contagem_id'] : NULL,
            'funcionario_lancamento_id'=> ! empty($dados['funcionario_lancamento_id']) ? (int) $dados['funcionario_lancamento_id'] : NULL,
        );

        $id = (int) $id;
        if ($id > 0)
        {
            $this->db->query(
                "UPDATE material_grafico.biostech_estoque_inventarios
                    SET data = ?, observacao = ?, funcionario_contagem_id = ?, funcionario_lancamento_id = ?
                  WHERE id = ? AND status = 'aberto'",
                array($cab['data'], $cab['observacao'], $cab['funcionario_contagem_id'], $cab['funcionario_lancamento_id'], $id)
            );
            return $id;
        }

        $row = $this->db->query("SELECT COALESCE(MAX(id),0)+1 AS id FROM material_grafico.biostech_estoque_inventarios")->row_array();
        $novo = (int) $row['id'];
        $this->db->query(
            "INSERT INTO material_grafico.biostech_estoque_inventarios
                (id, data, usuario, status, observacao, created_at, funcionario_contagem_id, funcionario_lancamento_id)
             VALUES (?, ?, ?, 'aberto', ?, now(), ?, ?)",
            array($novo, $cab['data'], $usuario['login'], $cab['observacao'], $cab['funcionario_contagem_id'], $cab['funcionario_lancamento_id'])
        );
        return $novo;
    }

    public function adicionar_item_inventario($inventario_id, $produto_id, $qtd_contada)
    {
        $inventario_id = (int) $inventario_id;
        $produto_id = (int) $produto_id;
        $qtd_contada = (int) $qtd_contada;
        if ($inventario_id <= 0 || $produto_id <= 0) return array('ok' => FALSE, 'erro' => 'Dados invÃ¡lidos.');

        $inv = $this->obter_inventario($inventario_id);
        if (empty($inv) || $inv['status'] !== 'aberto') return array('ok' => FALSE, 'erro' => 'InventÃ¡rio nÃ£o estÃ¡ aberto.');

        $saldo = $this->db->query(
            "SELECT COALESCE(es.quantidade,0) AS saldo FROM " . T_PRODUTOS . " p
               LEFT JOIN " . T_ESTOQUE_SALDOS . " es ON es.produto_id = p.id
              WHERE p.id = ?", array($produto_id))->row_array();
        if (empty($saldo) && $saldo !== array('saldo' => 0))
        {
            // ensure product exists
        }
        $existe = $this->db->query("SELECT id FROM " . T_PRODUTOS . " WHERE id = ?", array($produto_id))->row_array();
        if (empty($existe)) return array('ok' => FALSE, 'erro' => 'Produto nÃ£o encontrado.');

        $saldo_sistema = (int) (isset($saldo['saldo']) ? $saldo['saldo'] : 0);
        $dif = $qtd_contada - $saldo_sistema;

        $ja = $this->db->query(
            "SELECT inventario_id FROM material_grafico.biostech_estoque_inventario_itens WHERE inventario_id = ? AND produto_id = ?",
            array($inventario_id, $produto_id))->row_array();

        if ($ja)
        {
            $this->db->query(
                "UPDATE material_grafico.biostech_estoque_inventario_itens
                    SET saldo_sistema = ?, quantidade_contada = ?, diferenca = ?
                  WHERE inventario_id = ? AND produto_id = ?",
                array($saldo_sistema, $qtd_contada, $dif, $inventario_id, $produto_id));
        }
        else
        {
            $this->db->query(
                "INSERT INTO material_grafico.biostech_estoque_inventario_itens
                    (inventario_id, produto_id, saldo_sistema, quantidade_contada, diferenca)
                 VALUES (?, ?, ?, ?, ?)",
                array($inventario_id, $produto_id, $saldo_sistema, $qtd_contada, $dif));
        }

        return array('ok' => TRUE);
    }

    public function remover_item_inventario($inventario_id, $produto_id)
    {
        $this->db->query(
            "DELETE FROM material_grafico.biostech_estoque_inventario_itens WHERE inventario_id = ? AND produto_id = ?",
            array((int) $inventario_id, (int) $produto_id));
        return TRUE;
    }

    public function confirmar_inventario($inventario_id, $usuario)
    {
        $inventario_id = (int) $inventario_id;
        $inv = $this->obter_inventario($inventario_id);
        if (empty($inv)) return array('ok' => FALSE, 'erro' => 'InventÃ¡rio nÃ£o encontrado.');
        if ($inv['status'] !== 'aberto') return array('ok' => FALSE, 'erro' => 'InventÃ¡rio jÃ¡ estÃ¡ fechado.');

        $itens = $this->itens_inventario($inventario_id);
        if (empty($itens)) return array('ok' => FALSE, 'erro' => 'Adicione pelo menos um produto ao inventÃ¡rio.');

        $this->db->trans_start();

        foreach ($itens as $it)
        {
            // recalcula saldo atual no momento da confirmaÃ§Ã£o
            $saldo = $this->db->query(
                "SELECT COALESCE(quantidade,0) AS quantidade FROM " . T_ESTOQUE_SALDOS . " WHERE produto_id = ? FOR UPDATE",
                array((int) $it['produto_id']))->row_array();
            $saldo_atual = $saldo ? (int) $saldo['quantidade'] : 0;
            $contada = (int) $it['quantidade_contada'];
            $dif = $contada - $saldo_atual;
            if ($dif === 0) continue;

            $tipo = $dif > 0 ? 'entrada' : 'saida';
            $qtd  = abs($dif);

            $mov = $this->_movimentar($tipo, array(array(
                'produto_id' => (int) $it['produto_id'],
                'quantidade' => $qtd,
                'custo_unitario' => NULL,
            )), array(
                'motivo'         => 'InventÃ¡rio #' . $inventario_id . ($inv['observacao'] ? ' - ' . $inv['observacao'] : ''),
                'observacao'     => 'Ajuste por inventÃ¡rio',
                'origem'         => 'inventario',
                'origem_id'      => (string) $inventario_id,
                'data_movimento' => $inv['data'],
            ), $usuario, FALSE);

            if ( ! $mov['ok'])
            {
                $this->db->trans_rollback();
                return $mov;
            }

            // atualiza item com saldo usado
            $this->db->query(
                "UPDATE material_grafico.biostech_estoque_inventario_itens
                    SET saldo_sistema = ?, diferenca = ?
                  WHERE inventario_id = ? AND produto_id = ?",
                array($saldo_atual, $dif, $inventario_id, (int) $it['produto_id']));
        }

        $this->db->query(
            "UPDATE material_grafico.biostech_estoque_inventarios SET status = 'fechado', fechado_at = now() WHERE id = ?",
            array($inventario_id));

        $this->db->trans_complete();
        if ($this->db->trans_status() === FALSE)
        {
            return array('ok' => FALSE, 'erro' => 'Falha ao confirmar inventÃ¡rio.');
        }

        return array('ok' => TRUE);
    }

    public function listar_lotes_movimento($tipo, $filtros = array(), $limit = NULL, $offset = NULL)
    {
        list($where, $params) = $this->_filtro_lotes_movimento($tipo, $filtros);

        $sql = "SELECT m.lote,
                       MIN(m.created_at) AS data_movimento,
                       MIN(m.documento) AS documento,
                       MIN(m.motivo) AS motivo,
                       MIN(m.observacao) AS observacao,
                       MIN(m.usuario) AS usuario,
                       MIN(f.razao_social) AS fornecedor_nome,
                       MIN(s.nome) AS setor_nome,
                       MIN(u.nome) AS funcionario_nome,
                       COUNT(*) AS itens,
                       SUM(m.quantidade) AS quantidade_total,
                       SUM(m.quantidade * COALESCE(m.custo_unitario, 0)) AS valor_total
                  FROM " . T_ESTOQUE_MOVIMENTOS . " m
                  LEFT JOIN " . T_FORNECEDORES . " f ON f.codigo = m.fornecedor_id
                  LEFT JOIN " . T_SETORES . " s ON s.id = m.setor_id
                  LEFT JOIN " . T_USUARIOS . " u ON u.funcionario_id = m.funcionario_id
                 {$where}
                 GROUP BY m.lote
                 ORDER BY data_movimento DESC, m.lote DESC";

        if ($limit !== NULL)
        {
            $sql .= " LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        }

        return $this->db->query($sql, $params)->result_array();
    }

    public function total_lotes_movimento($tipo, $filtros = array())
    {
        list($where, $params) = $this->_filtro_lotes_movimento($tipo, $filtros);

        $sql = "SELECT COUNT(DISTINCT m.lote) AS total
                  FROM " . T_ESTOQUE_MOVIMENTOS . " m
                 {$where}";

        $row = $this->db->query($sql, $params)->row_array();
        return isset($row['total']) ? (int) $row['total'] : 0;
    }

    private function _filtro_lotes_movimento($tipo, $filtros = array())
    {
        $onde = array('m.tipo = ?', 'm.lote IS NOT NULL');
        $params = array($tipo);

        if ( ! empty($filtros['fornecedor_id']))
        {
            $onde[] = 'm.fornecedor_id = ?';
            $params[] = (int) $filtros['fornecedor_id'];
        }

        if ( ! empty($filtros['documento']))
        {
            $onde[] = 'm.documento ILIKE ?';
            $params[] = '%' . trim((string) $filtros['documento']) . '%';
        }

        if ( ! empty($filtros['setor_id']))
        {
            $onde[] = 'm.setor_id = ?';
            $params[] = (int) $filtros['setor_id'];
        }

        if ( ! empty($filtros['funcionario_id']))
        {
            $onde[] = 'm.funcionario_id = ?';
            $params[] = (int) $filtros['funcionario_id'];
        }

        if ( ! empty($filtros['data_inicio']))
        {
            $onde[] = 'm.created_at::date >= ?';
            $params[] = $filtros['data_inicio'];
        }

        if ( ! empty($filtros['data_fim']))
        {
            $onde[] = 'm.created_at::date <= ?';
            $params[] = $filtros['data_fim'];
        }

        return array('WHERE ' . implode(' AND ', $onde), $params);
    }

    public function obter_lote_movimento($lote)
    {
        $lote = (int) $lote;
        if ($lote <= 0) { return NULL; }

        return $this->db->query(
            "SELECT m.lote,
                    MIN(m.created_at) AS data_movimento,
                    MIN(m.documento) AS documento,
                    MIN(m.motivo) AS motivo,
                    MIN(m.observacao) AS observacao,
                    MIN(m.fornecedor_id) AS fornecedor_id,
                    MIN(f.razao_social) AS fornecedor_nome,
                    MIN(m.setor_id) AS setor_id,
                    MIN(m.funcionario_id) AS funcionario_id,
                    MIN(s.nome) AS setor_nome,
                    MIN(u.nome) AS funcionario_nome,
                    MIN(m.tipo) AS tipo
               FROM " . T_ESTOQUE_MOVIMENTOS . " m
               LEFT JOIN " . T_FORNECEDORES . " f ON f.codigo = m.fornecedor_id
               LEFT JOIN " . T_SETORES . " s ON s.id = m.setor_id
               LEFT JOIN " . T_USUARIOS . " u ON u.funcionario_id = m.funcionario_id
              WHERE m.lote = ?
              GROUP BY m.lote",
            array($lote)
        )->row_array();
    }

    public function itens_lote_movimento($lote)
    {
        $lote = (int) $lote;
        if ($lote <= 0) { return array(); }

        return $this->db->query(
            "SELECT m.produto_id, m.quantidade, m.custo_unitario,
                    m.saldo_anterior, m.saldo_posterior,
                    COALESCE(es.quantidade, 0) AS saldo_atual,
                    p.descricao AS produto, p.codigo AS produto_codigo, p.unidade
               FROM " . T_ESTOQUE_MOVIMENTOS . " m
               JOIN " . T_PRODUTOS . " p ON p.id = m.produto_id
               LEFT JOIN " . T_ESTOQUE_SALDOS . " es ON es.produto_id = m.produto_id
              WHERE m.lote = ?
              ORDER BY p.descricao, m.id",
            array($lote)
        )->result_array();
    }

    public function atualizar_cabecalho_lote($lote, $cabecalho)
    {
        $lote = (int) $lote;
        if ($lote <= 0) { return FALSE; }

        $campos = array(
            'documento'     => isset($cabecalho['documento']) ? trim((string) $cabecalho['documento']) : NULL,
            'observacao'    => isset($cabecalho['observacao']) ? trim((string) $cabecalho['observacao']) : NULL,
            'motivo'        => isset($cabecalho['motivo']) ? trim((string) $cabecalho['motivo']) : NULL,
            'fornecedor_id' => ! empty($cabecalho['fornecedor_id']) ? (int) $cabecalho['fornecedor_id'] : NULL,
            'setor_id'      => ! empty($cabecalho['setor_id']) ? (int) $cabecalho['setor_id'] : NULL,
            'funcionario_id'=> ! empty($cabecalho['funcionario_id']) ? (int) $cabecalho['funcionario_id'] : NULL,
        );

        $data_mov = isset($cabecalho['data_movimento']) ? trim((string) $cabecalho['data_movimento']) : '';
        if ($data_mov !== '')
        {
            $campos['created_at'] = $data_mov . ' 00:00:00';
        }

        $sets = array();
        $params = array();
        foreach ($campos as $k => $v)
        {
            $sets[] = $k . ' = ?';
            $params[] = $v;
        }
        $params[] = $lote;

        $this->db->query(
            "UPDATE " . T_ESTOQUE_MOVIMENTOS . " SET " . implode(', ', $sets) . " WHERE lote = ?",
            $params
        );
        return TRUE;
    }

    public function listar_movimentos($filtros = array(), $limit = NULL, $offset = NULL)
    {
        list($where, $params) = $this->_filtro_movimentos($filtros);

        $sql = "SELECT m.*, p.descricao AS produto, p.codigo AS produto_codigo,
                       p.unidade, f.razao_social AS fornecedor_nome,
                       s.nome AS setor_nome
                  FROM " . T_ESTOQUE_MOVIMENTOS . " m
                  JOIN " . T_PRODUTOS . " p ON p.id = m.produto_id
                  LEFT JOIN " . T_FORNECEDORES . " f ON f.codigo = m.fornecedor_id
                  LEFT JOIN " . T_SETORES . " s ON s.id = m.setor_id
                  {$where}
                 ORDER BY m.created_at DESC, m.id DESC";

        if ($limit !== NULL)
        {
            $sql .= ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
        }

        return $this->db->query($sql, $params)->result_array();
    }

    public function total_movimentos($filtros = array())
    {
        list($where, $params) = $this->_filtro_movimentos($filtros);

        $sql = "SELECT count(*) AS total
                  FROM " . T_ESTOQUE_MOVIMENTOS . " m
                  JOIN " . T_PRODUTOS . " p ON p.id = m.produto_id
                  {$where}";

        $row = $this->db->query($sql, $params)->row_array();

        return (int) $row['total'];
    }

    public function movimento($id)
    {
        return $this->db->query(
            "SELECT m.*, p.descricao AS produto
               FROM " . T_ESTOQUE_MOVIMENTOS . " m
               JOIN " . T_PRODUTOS . " p ON p.id = m.produto_id
              WHERE m.id = ?",
            array((int) $id)
        )->row_array();
    }

    // ==================================================================
    // Entradas / saidas
    // ==================================================================

    public function entrada($itens, $cabecalho, $usuario, $transacao = TRUE)
    {
        return $this->_movimentar('entrada', $itens, $cabecalho, $usuario, $transacao);
    }

    public function saida($itens, $cabecalho, $usuario, $transacao = TRUE)
    {
        return $this->_movimentar('saida', $itens, $cabecalho, $usuario, $transacao);
    }

    private function _movimentar($tipo, $itens, $cabecalho, $usuario, $transacao = TRUE)
    {
        if ( ! in_array($tipo, array('entrada', 'saida'), TRUE))
        {
            return array('ok' => FALSE, 'erro' => 'Tipo de movimento invÃ¡lido.');
        }

        $itens = $this->_normalizar_itens($itens);

        if (empty($itens))
        {
            return array('ok' => FALSE, 'erro' => 'Informe pelo menos um produto.');
        }

        $lote     = $this->_proximo_lote();
        $documento = isset($cabecalho['documento']) ? trim((string) $cabecalho['documento']) : NULL;
        $fornecedor = ! empty($cabecalho['fornecedor_id']) ? (int) $cabecalho['fornecedor_id'] : NULL;
        $setor      = ! empty($cabecalho['setor_id']) ? (int) $cabecalho['setor_id'] : NULL;
        $funcionario = ! empty($cabecalho['funcionario_id']) ? (int) $cabecalho['funcionario_id'] : NULL;
        $motivo     = isset($cabecalho['motivo']) ? trim((string) $cabecalho['motivo']) : NULL;
        $data_mov   = isset($cabecalho['data_movimento']) ? trim((string) $cabecalho['data_movimento']) : '';
        $data_mov   = ($data_mov !== '') ? $data_mov : date('Y-m-d');

        $origem = isset($cabecalho['origem']) ? strtolower(trim((string) $cabecalho['origem'])) : 'manual';

        if ( ! in_array($origem, array('manual', 'chamado', 'compra', 'inventario'), TRUE))
        {
            $origem = 'manual';
        }

        $origem_id = isset($cabecalho['origem_id']) && trim((string) $cabecalho['origem_id']) !== ''
            ? trim((string) $cabecalho['origem_id'])
            : NULL;

        if ($transacao)
        {
            $this->db->trans_start();
        }

        foreach ($itens as $item)
        {
            $produto = $this->db->query(
                "SELECT id, descricao, valor_compra FROM " . T_PRODUTOS . " WHERE id = ?",
                array($item['produto_id'])
            )->row_array();

            if (empty($produto))
            {
                if ($transacao)
                {
                    $this->db->trans_rollback();
                }

                return array('ok' => FALSE, 'erro' => 'Produto ' . $item['produto_id'] . ' nÃ£o encontrado.');
            }

            $this->db->query(
                "INSERT INTO " . T_ESTOQUE_SALDOS . " (produto_id, quantidade, quantidade_consumida)
                 VALUES (?, 0, 0)
                 ON CONFLICT (produto_id) DO NOTHING",
                array($item['produto_id'])
            );

            $saldo = $this->db->query(
                "SELECT quantidade, quantidade_consumida
                   FROM " . T_ESTOQUE_SALDOS . "
                  WHERE produto_id = ?
                  FOR UPDATE",
                array($item['produto_id'])
            )->row_array();

            $anterior  = (int) $saldo['quantidade'];
            $consumida = (int) $saldo['quantidade_consumida'];
            $qtd       = $item['quantidade'];

            if ($tipo === 'entrada')
            {
                $posterior  = $anterior + $qtd;
                $consumida  = $consumida;
            }
            else
            {
                $posterior = $anterior - $qtd;

                if ($posterior < 0)
                {
                    if ($transacao)
                    {
                        $this->db->trans_rollback();
                    }

                    return array(
                        'ok'   => FALSE,
                        'erro' => $produto['descricao'] . ': saldo insuficiente (disponÃ­vel ' . $anterior . ', solicitado ' . $qtd . ').',
                    );
                }

                $consumida += $qtd;
            }

            $this->_inserir_movimento(array(
                'produto_id'      => $item['produto_id'],
                'chamado_numero'  => NULL,
                'tipo'            => $tipo,
                'quantidade'      => $qtd,
                'saldo_anterior'  => $anterior,
                'saldo_posterior' => $posterior,
                'usuario'         => $usuario['login'],
                'observacao'      => isset($cabecalho['observacao']) ? $cabecalho['observacao'] : NULL,
                'lote'            => $lote,
                'documento'       => $documento,
                'fornecedor_id'   => $tipo === 'entrada' ? $fornecedor : NULL,
                'setor_id'        => $setor,
                'funcionario_id'  => $funcionario,
                'custo_unitario'  => $item['custo_unitario'],
                'motivo'          => $motivo,
                'origem'          => $origem,
                'origem_id'       => $origem_id,
                'created_at'      => $data_mov . ' ' . date('H:i:s'),
            ));

            $this->db->query(
                "UPDATE " . T_ESTOQUE_SALDOS . "
                    SET quantidade = ?, quantidade_consumida = ?, updated_at = now()
                  WHERE produto_id = ?",
                array($posterior, $consumida, $item['produto_id'])
            );

            if ($tipo === 'entrada' && $item['custo_unitario'] !== NULL && $item['custo_unitario'] > 0)
            {
                $this->db->query(
                    "UPDATE " . T_PRODUTOS . " SET valor_compra = ?, updated_at = now() WHERE id = ?",
                    array($item['custo_unitario'], $item['produto_id'])
                );
            }
        }

        if ($transacao)
        {
            $this->db->trans_complete();

            if ($this->db->trans_status() === FALSE)
            {
                return array('ok' => FALSE, 'erro' => 'Falha ao gravar o movimento.');
            }
        }

        return array('ok' => TRUE, 'erro' => NULL, 'lote' => $lote, 'itens' => count($itens));
    }

    // ==================================================================
    // Ajuste / inventario
    // ==================================================================

    public function ajustar($produto_id, $quantidade_contada, $motivo, $usuario, $data = NULL)
    {
        $produto_id = (int) $produto_id;
        $contada    = (int) $quantidade_contada;

        if ($contada < 0)
        {
            return array('ok' => FALSE, 'erro' => 'A quantidade contada nÃ£o pode ser negativa.');
        }

        $produto = $this->db->query(
            "SELECT id, descricao FROM " . T_PRODUTOS . " WHERE id = ?",
            array($produto_id)
        )->row_array();

        if (empty($produto))
        {
            return array('ok' => FALSE, 'erro' => 'Produto nÃ£o encontrado.');
        }

        $this->db->trans_start();

        $this->db->query(
            "INSERT INTO " . T_ESTOQUE_SALDOS . " (produto_id, quantidade, quantidade_consumida)
             VALUES (?, 0, 0)
             ON CONFLICT (produto_id) DO NOTHING",
            array($produto_id)
        );

        $saldo = $this->db->query(
            "SELECT quantidade, quantidade_consumida
               FROM " . T_ESTOQUE_SALDOS . "
              WHERE produto_id = ?
              FOR UPDATE",
            array($produto_id)
        )->row_array();

        $anterior  = (int) $saldo['quantidade'];
        $consumida = (int) $saldo['quantidade_consumida'];
        $diferenca = $contada - $anterior;

        $data = $data ? $data : date('Y-m-d');

        $this->db->query(
            "INSERT INTO " . T_ESTOQUE_INVENTARIOS . " (data, usuario, status, observacao, fechado_at)
             VALUES (?, ?, 'fechado', ?, now())",
            array($data, $usuario['login'], $motivo)
        );

        $inventario_id = (int) $this->db->query(
            "SELECT currval(pg_get_serial_sequence('" . T_ESTOQUE_INVENTARIOS . "', 'id')) AS id"
        )->row_array()['id'];

        $this->db->query(
            "INSERT INTO " . T_ESTOQUE_INVENTARIO_ITENS . "
                (inventario_id, produto_id, saldo_sistema, quantidade_contada, diferenca)
             VALUES (?, ?, ?, ?, ?)",
            array($inventario_id, $produto_id, $anterior, $contada, $diferenca)
        );

        if ($diferenca !== 0)
        {
            if ($diferenca < 0)
            {
                $consumida += abs($diferenca);
            }
            else
            {
                $consumida = max(0, $consumida - $diferenca);
            }

            $this->_inserir_movimento(array(
                'produto_id'      => $produto_id,
                'chamado_numero'  => NULL,
                'tipo'            => 'ajuste',
                'quantidade'      => abs($diferenca),
                'saldo_anterior'  => $anterior,
                'saldo_posterior' => $contada,
                'usuario'         => $usuario['login'],
                'observacao'      => $motivo,
                'lote'            => $this->_proximo_lote(),
                'documento'       => NULL,
                'fornecedor_id'   => NULL,
                'setor_id'        => NULL,
                'funcionario_id'  => NULL,
                'custo_unitario'  => NULL,
                'motivo'          => $motivo ? $motivo : 'Ajuste de inventÃ¡rio',
                'origem'          => 'inventario',
                'inventario_id'   => $inventario_id,
            ));
        }

        $this->db->query(
            "UPDATE " . T_ESTOQUE_SALDOS . "
                SET quantidade = ?, quantidade_consumida = ?, updated_at = now()
              WHERE produto_id = ?",
            array($contada, $consumida, $produto_id)
        );

        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE)
        {
            return array('ok' => FALSE, 'erro' => 'Falha ao gravar o ajuste.');
        }

        return array(
            'ok'            => TRUE,
            'erro'          => NULL,
            'inventario_id' => $inventario_id,
            'diferenca'     => $diferenca,
            'saldo'         => $contada,
        );
    }

    public function inventarios_produto($produto_id, $limit = 20)
    {
        return $this->db->query(
            "SELECT it.*, i.data, i.usuario, i.observacao
               FROM " . T_ESTOQUE_INVENTARIO_ITENS . " it
               JOIN " . T_ESTOQUE_INVENTARIOS . " i ON i.id = it.inventario_id
              WHERE it.produto_id = ?
              ORDER BY i.data DESC, i.id DESC
              LIMIT " . (int) $limit,
            array((int) $produto_id)
        )->result_array();
    }

    // ==================================================================
    // Apoio (setores, funcionarios)
    // ==================================================================

    public function setores()
    {
        return $this->db->query(
            "SELECT id, nome FROM " . T_SETORES . " WHERE ativo ORDER BY nome"
        )->result_array();
    }

    public function funcionarios()
    {
        return $this->db->query(
            "SELECT DISTINCT funcionario_id AS id, nome
               FROM " . T_USUARIOS . "
              WHERE ativo AND funcionario_id IS NOT NULL
              ORDER BY nome"
        )->result_array();
    }

    public function estornar($movimento_id, $motivo, $usuario, $transacao = TRUE)
    {
        $movimento_id = (int) $movimento_id;

        if ($transacao)
        {
            $this->db->trans_start();
        }

        $m = $this->db->query(
            "SELECT * FROM " . T_ESTOQUE_MOVIMENTOS . " WHERE id = ? FOR UPDATE",
            array($movimento_id)
        )->row_array();

        if (empty($m))
        {
            if ($transacao)
            {
                $this->db->trans_rollback();
            }

            return array('ok' => FALSE, 'erro' => 'Movimento nÃ£o encontrado.');
        }

        if (bd_bool($m['estornado']))
        {
            if ($transacao)
            {
                $this->db->trans_rollback();
            }

            return array('ok' => FALSE, 'erro' => 'Este movimento jÃ¡ foi estornado.');
        }

        if ($m['origem'] === 'chamado')
        {
            if ($transacao)
            {
                $this->db->trans_rollback();
            }

            return array('ok' => FALSE, 'erro' => 'Movimento de Chamado/OS deve ser estornado pelo cancelamento do encerramento.');
        }

        $saldo = $this->db->query(
            "SELECT quantidade, quantidade_consumida
               FROM " . T_ESTOQUE_SALDOS . "
              WHERE produto_id = ?
              FOR UPDATE",
            array((int) $m['produto_id'])
        )->row_array();

        if (empty($saldo))
        {
            if ($transacao)
            {
                $this->db->trans_rollback();
            }

            return array('ok' => FALSE, 'erro' => 'Saldo do produto nÃ£o encontrado.');
        }

        $anterior  = (int) $saldo['quantidade'];
        $consumida = (int) $saldo['quantidade_consumida'];
        $qtd       = (int) $m['quantidade'];

        if ($m['tipo'] === 'entrada')
        {
            $tipo      = 'saida';
            $posterior = $anterior - $qtd;

            if ($posterior < 0)
            {
                if ($transacao)
                {
                    $this->db->trans_rollback();
                }

                return array('ok' => FALSE, 'erro' => 'Estorno deixaria o saldo negativo (disponÃ­vel ' . $anterior . ').');
            }

            $consumida += $qtd;
        }
        elseif ($m['tipo'] === 'saida')
        {
            $tipo      = 'entrada';
            $posterior = $anterior + $qtd;
            $consumida = max(0, $consumida - $qtd);
        }
        else
        {
            $tipo = 'ajuste';

            if ((int) $m['saldo_posterior'] >= (int) $m['saldo_anterior'])
            {
                $posterior = $anterior - $qtd;

                if ($posterior < 0)
                {
                    if ($transacao)
                    {
                        $this->db->trans_rollback();
                    }

                    return array('ok' => FALSE, 'erro' => 'Estorno deixaria o saldo negativo.');
                }
            }
            else
            {
                $posterior = $anterior + $qtd;
            }
        }

        $lote = $this->_proximo_lote();

        $this->_inserir_movimento(array(
            'produto_id'      => (int) $m['produto_id'],
            'chamado_numero'  => NULL,
            'tipo'            => $tipo,
            'quantidade'      => $qtd,
            'saldo_anterior'  => $anterior,
            'saldo_posterior' => $posterior,
            'usuario'         => $usuario['login'],
            'observacao'      => $motivo,
            'lote'            => $lote,
            'documento'       => $m['documento'],
            'fornecedor_id'   => $m['fornecedor_id'],
            'setor_id'        => $m['setor_id'],
            'funcionario_id'  => $m['funcionario_id'],
            'custo_unitario'  => $m['custo_unitario'],
            'motivo'          => mb_substr(
                'Estorno do movimento #' . $movimento_id . ($motivo ? ' - ' . $motivo : ''),
                0, 80, 'UTF-8'
            ),
            'origem'          => 'estorno',
        ));

        $novo_id = (int) $this->db->query(
            "SELECT currval(pg_get_serial_sequence('" . T_ESTOQUE_MOVIMENTOS . "', 'id')) AS id"
        )->row_array()['id'];

        $this->db->query(
            "UPDATE " . T_ESTOQUE_SALDOS . "
                SET quantidade = ?, quantidade_consumida = ?, updated_at = now()
              WHERE produto_id = ?",
            array($posterior, $consumida, (int) $m['produto_id'])
        );

        $this->db->query(
            "UPDATE " . T_ESTOQUE_MOVIMENTOS . "
                SET estornado = true, estornado_por = ?
              WHERE id = ?",
            array($novo_id, $movimento_id)
        );

        if ($transacao)
        {
            $this->db->trans_complete();

            if ($this->db->trans_status() === FALSE)
            {
                return array('ok' => FALSE, 'erro' => 'Falha ao estornar o movimento.');
            }
        }

        return array('ok' => TRUE, 'erro' => NULL, 'movimento' => $novo_id);
    }

    // ==================================================================
    // Catalogos
    // ==================================================================

    public function grupos()
    {
        return $this->db->query(
            "SELECT g.*,
                    count(DISTINCT p.id) AS produtos,
                    count(DISTINCT sg.codigo) AS subgrupos
               FROM " . T_ESTOQUE_GRUPOS . " g
               LEFT JOIN " . T_PRODUTOS . " p ON p.grupo = g.codigo
               LEFT JOIN " . T_ESTOQUE_SUBGRUPOS . " sg ON sg.grupo_codigo = g.codigo
              GROUP BY g.codigo
              ORDER BY g.nome, g.codigo"
        )->result_array();
    }

    public function subgrupos($grupo = NULL)
    {
        $sql = "SELECT sg.*, g.nome AS grupo_nome, count(p.id) AS produtos
                  FROM " . T_ESTOQUE_SUBGRUPOS . " sg
                  LEFT JOIN " . T_ESTOQUE_GRUPOS . " g ON g.codigo = sg.grupo_codigo
                  LEFT JOIN " . T_PRODUTOS . " p
                         ON p.grupo = sg.grupo_codigo AND p.subgrupo = sg.codigo";

        if ($grupo !== NULL && $grupo !== '')
        {
            $sql .= " WHERE sg.grupo_codigo = " . $this->db->escape($grupo);
        }

        $sql .= " GROUP BY sg.grupo_codigo, sg.codigo, g.nome
                  ORDER BY g.nome, sg.nome, sg.codigo";

        return $this->db->query($sql)->result_array();
    }

    public function subgrupos_por_grupos(array $grupos)
    {
        $codigos = array();

        foreach ($grupos as $grupo)
        {
            $codigo = ltrim(trim((string) $grupo), '0');

            if ($codigo === '')
            {
                continue;
            }

            $codigos[] = $this->db->escape($codigo);
        }

        if ( ! $codigos)
        {
            return array();
        }

        $sql = "SELECT sg.*, g.nome AS grupo_nome, count(p.id) AS produtos
                  FROM " . T_ESTOQUE_SUBGRUPOS . " sg
                  LEFT JOIN " . T_ESTOQUE_GRUPOS . " g ON g.codigo = sg.grupo_codigo
                  LEFT JOIN " . T_PRODUTOS . " p
                         ON ltrim(p.grupo, '0') = ltrim(sg.grupo_codigo, '0')
                        AND ltrim(p.subgrupo, '0') = ltrim(sg.codigo, '0')
                 WHERE ltrim(sg.grupo_codigo, '0') IN (" . implode(', ', $codigos) . ")
                 GROUP BY sg.grupo_codigo, sg.codigo, g.nome
                 ORDER BY sg.grupo_codigo, sg.codigo";

        return $this->db->query($sql)->result_array();
    }

    public function posicoes()
    {
        return $this->db->query("SELECT * FROM " . T_ESTOQUE_POSICOES . " ORDER BY codigo")->result_array();
    }

    public function estantes()
    {
        return $this->db->query(
            "SELECT e.*,
                    count(DISTINCT p.id) AS produtos,
                    count(DISTINCT pr.codigo) AS prateleiras
               FROM " . T_ESTOQUE_ESTANTES . " e
               LEFT JOIN " . T_PRODUTOS . " p ON p.estante = e.codigo
               LEFT JOIN " . T_ESTOQUE_PRATELEIRAS . " pr ON pr.estante_codigo = e.codigo
              GROUP BY e.codigo
              ORDER BY e.codigo"
        )->result_array();
    }

    public function proximo_codigo_grupo()
    {
        $row = $this->db->query(
            "SELECT COALESCE(MAX(CAST(NULLIF(regexp_replace(codigo, '[^0-9]', '', 'g'), '') AS INTEGER)), 0) + 1 AS proximo
               FROM " . T_ESTOQUE_GRUPOS
        )->row_array();

        return isset($row['proximo']) ? (int) $row['proximo'] : 1;
    }

    public function proximos_codigos_subgrupos()
    {
        $rows = $this->db->query(
            "SELECT grupo_codigo,
                    COALESCE(MAX(CAST(NULLIF(regexp_replace(codigo, '[^0-9]', '', 'g'), '') AS INTEGER)), 0) + 1 AS proximo
               FROM " . T_ESTOQUE_SUBGRUPOS . "
              GROUP BY grupo_codigo"
        )->result_array();

        $mapa = array();
        foreach ($rows as $r)
        {
            $mapa[(string) $r['grupo_codigo']] = (int) $r['proximo'];
        }

        return $mapa;
    }

    public function prateleiras_por_estante($estante)
    {
        if ($estante === '' || $estante === NULL)
        {
            return array();
        }

        return $this->db->query(
            "SELECT pr.*, e.nome AS estante_nome
               FROM " . T_ESTOQUE_PRATELEIRAS . " pr
               LEFT JOIN " . T_ESTOQUE_ESTANTES . " e ON e.codigo = pr.estante_codigo
              WHERE pr.estante_codigo = ?
              ORDER BY pr.codigo",
            array((int) $estante)
        )->result_array();
    }

    public function prateleiras($estante = NULL)
    {
        $sql = "SELECT pr.*, e.nome AS estante_nome, count(p.id) AS produtos
                  FROM " . T_ESTOQUE_PRATELEIRAS . " pr
                  LEFT JOIN " . T_ESTOQUE_ESTANTES . " e ON e.codigo = pr.estante_codigo
                  LEFT JOIN " . T_PRODUTOS . " p
                         ON p.estante = pr.estante_codigo AND p.prateleira = pr.codigo";

        $params = array();
        if ($estante !== NULL && $estante !== '')
        {
            $sql .= " WHERE pr.estante_codigo = ?";
            $params[] = (int) $estante;
        }

        $sql .= " GROUP BY pr.estante_codigo, pr.codigo, e.nome
                  ORDER BY e.nome, pr.nome, pr.codigo";

        return $this->db->query($sql, $params)->result_array();
    }

    public function finalidades()
    {
        return $this->db->query("SELECT * FROM " . T_ESTOQUE_FINALIDADES . " ORDER BY codigo")->result_array();
    }

    public function salvar_catalogo($tipo, $dados)
    {
        $tipo = (string) $tipo;

        if ($tipo === 'grupo')
        {
            $codigo = mb_strtoupper(trim((string) $this->_v($dados, 'codigo')), 'UTF-8');
            $nome   = trim((string) $this->_v($dados, 'nome'));

            if ($codigo === '')
            {
                $codigo = (string) $this->proximo_codigo_grupo();
            }

            if ($nome === '')
            {
                return array('ok' => FALSE, 'erro' => 'Informe a descriÃ§Ã£o do grupo.');
            }

            $this->db->query(
                "INSERT INTO " . T_ESTOQUE_GRUPOS . " (codigo, nome, percentual_venda)
                 VALUES (?, ?, ?)
                 ON CONFLICT (codigo) DO UPDATE SET
                    nome = EXCLUDED.nome,
                    percentual_venda = EXCLUDED.percentual_venda",
                array(mb_substr($codigo, 0, 3, 'UTF-8'), mb_strtoupper($nome, 'UTF-8'), $this->_decimal($dados, 'percentual_venda'))
            );

            return array('ok' => TRUE, 'erro' => NULL);
        }

        if ($tipo === 'subgrupo')
        {
            $grupo  = mb_strtoupper(trim((string) $this->_v($dados, 'grupo_codigo')), 'UTF-8');
            $codigo = mb_strtoupper(trim((string) $this->_v($dados, 'codigo')), 'UTF-8');
            $nome   = trim((string) $this->_v($dados, 'nome'));

            if ($codigo === '' && $grupo !== '')
            {
                $row = $this->db->query(
                    "SELECT COALESCE(MAX(CAST(NULLIF(regexp_replace(codigo, '[^0-9]', '', 'g'), '') AS INTEGER)), 0) + 1 AS proximo
                       FROM " . T_ESTOQUE_SUBGRUPOS . "
                      WHERE grupo_codigo = ?",
                    array($grupo)
                )->row_array();
                $codigo = isset($row['proximo']) ? (string) ((int) $row['proximo']) : '1';
            }

            if ($grupo === '' || $codigo === '' || $nome === '')
            {
                return array('ok' => FALSE, 'erro' => 'Informe o grupo, o cÃ³digo e a descriÃ§Ã£o do subgrupo.');
            }

            $this->db->query(
                "INSERT INTO " . T_ESTOQUE_SUBGRUPOS . " (grupo_codigo, codigo, nome)
                 VALUES (?, ?, ?)
                 ON CONFLICT (grupo_codigo, codigo) DO UPDATE SET nome = EXCLUDED.nome",
                array(mb_substr($grupo, 0, 3, 'UTF-8'), mb_substr($codigo, 0, 3, 'UTF-8'), mb_strtoupper($nome, 'UTF-8'))
            );

            return array('ok' => TRUE, 'erro' => NULL);
        }

        if ($tipo === 'posicao' || $tipo === 'estante' || $tipo === 'finalidade')
        {
            $tabela = $tipo === 'posicao' ? T_ESTOQUE_POSICOES : ($tipo === 'estante' ? T_ESTOQUE_ESTANTES : T_ESTOQUE_FINALIDADES);
            $codigo = $this->_v($dados, 'codigo');
            $nome   = trim((string) $this->_v($dados, 'nome'));

            if ($nome === '')
            {
                return array('ok' => FALSE, 'erro' => 'Informe o nome.');
            }

            if ($this->_vazio($codigo))
            {
                $codigo = $this->proximo_codigo($tabela, 'codigo');
            }

            $this->db->query(
                "INSERT INTO {$tabela} (codigo, nome) VALUES (?, ?)
                 ON CONFLICT (codigo) DO UPDATE SET nome = EXCLUDED.nome",
                array((int) $codigo, mb_strtoupper($nome, 'UTF-8'))
            );

            return array('ok' => TRUE, 'erro' => NULL);
        }

        if ($tipo === 'prateleira')
        {
            $estante = $this->_v($dados, 'estante_codigo');
            $codigo  = $this->_v($dados, 'codigo');
            $nome    = trim((string) $this->_v($dados, 'nome'));

            if ($this->_vazio($estante) || $nome === '')
            {
                return array('ok' => FALSE, 'erro' => 'Informe a estante e o nome da prateleira.');
            }

            if ($this->_vazio($codigo))
            {
                $row = $this->db->query(
                    "SELECT COALESCE(max(codigo), 0) + 1 AS proximo
                       FROM " . T_ESTOQUE_PRATELEIRAS . " WHERE estante_codigo = ?",
                    array((int) $estante)
                )->row_array();

                $codigo = (int) $row['proximo'];
            }

            $this->db->query(
                "INSERT INTO " . T_ESTOQUE_PRATELEIRAS . " (estante_codigo, codigo, nome)
                 VALUES (?, ?, ?)
                 ON CONFLICT (estante_codigo, codigo) DO UPDATE SET nome = EXCLUDED.nome",
                array((int) $estante, (int) $codigo, mb_strtoupper($nome, 'UTF-8'))
            );

            return array('ok' => TRUE, 'erro' => NULL);
        }

        return array('ok' => FALSE, 'erro' => 'Tipo de catÃ¡logo invÃ¡lido.');
    }

    public function excluir_catalogo($tipo, $chaves, $usuario)
    {
        $tipo = (string) $tipo;

        $uso = $this->_uso_catalogo($tipo, $chaves);

        if ($uso > 0)
        {
            return array('ok' => FALSE, 'erro' => 'NÃ£o Ã© possÃ­vel excluir: existem registros vinculados a este cadastro (' . $uso . ').');
        }

        if ($tipo === 'grupo')
        {
            $this->db->query("DELETE FROM " . T_ESTOQUE_GRUPOS . " WHERE codigo = ?", array($this->_v($chaves, 'codigo')));
        }
        elseif ($tipo === 'subgrupo')
        {
            $this->db->query(
                "DELETE FROM " . T_ESTOQUE_SUBGRUPOS . " WHERE grupo_codigo = ? AND codigo = ?",
                array($this->_v($chaves, 'grupo_codigo'), $this->_v($chaves, 'codigo'))
            );
        }
        elseif ($tipo === 'prateleira')
        {
            $this->db->query(
                "DELETE FROM " . T_ESTOQUE_PRATELEIRAS . " WHERE estante_codigo = ? AND codigo = ?",
                array((int) $this->_v($chaves, 'estante_codigo'), (int) $this->_v($chaves, 'codigo'))
            );
        }
        else
        {
            $tabelas = array(
                'posicao'    => T_ESTOQUE_POSICOES,
                'estante'    => T_ESTOQUE_ESTANTES,
                'finalidade' => T_ESTOQUE_FINALIDADES,
            );

            if ( ! isset($tabelas[$tipo]))
            {
                return array('ok' => FALSE, 'erro' => 'Tipo de catÃ¡logo invÃ¡lido.');
            }

            $this->db->query(
                "DELETE FROM " . $tabelas[$tipo] . " WHERE codigo = ?",
                array((int) $this->_v($chaves, 'codigo'))
            );
        }

        return array('ok' => TRUE, 'erro' => NULL);
    }

    private function _uso_catalogo($tipo, $chaves)
    {
        if ($tipo === 'grupo')
        {
            $row = $this->db->query(
                "SELECT (SELECT count(*) FROM " . T_PRODUTOS . " WHERE grupo = ?)
                      + (SELECT count(*) FROM " . T_ESTOQUE_SUBGRUPOS . " WHERE grupo_codigo = ?) AS total",
                array($this->_v($chaves, 'codigo'), $this->_v($chaves, 'codigo'))
            )->row_array();
        }
        elseif ($tipo === 'subgrupo')
        {
            $row = $this->db->query(
                "SELECT count(*) AS total FROM " . T_PRODUTOS . " WHERE grupo = ? AND subgrupo = ?",
                array($this->_v($chaves, 'grupo_codigo'), $this->_v($chaves, 'codigo'))
            )->row_array();
        }
        elseif ($tipo === 'estante')
        {
            $row = $this->db->query(
                "SELECT (SELECT count(*) FROM " . T_PRODUTOS . " WHERE estante = ?)
                      + (SELECT count(*) FROM " . T_ESTOQUE_PRATELEIRAS . " WHERE estante_codigo = ?) AS total",
                array((int) $this->_v($chaves, 'codigo'), (int) $this->_v($chaves, 'codigo'))
            )->row_array();
        }
        elseif ($tipo === 'prateleira')
        {
            $row = $this->db->query(
                "SELECT count(*) AS total FROM " . T_PRODUTOS . " WHERE estante = ? AND prateleira = ?",
                array((int) $this->_v($chaves, 'estante_codigo'), (int) $this->_v($chaves, 'codigo'))
            )->row_array();
        }
        else
        {
            return 0;
        }

        return (int) $row['total'];
    }

    // ==================================================================
    // Autocomplete
    // ==================================================================

    public function buscar_produtos($termo, $limite = 20, $excluir_id = 0)
    {
        $termo = trim((string) $termo);

        if (mb_strlen($termo, 'UTF-8') < 1)
        {
            return array();
        }

        $sem_acento = "translate(lower(%s), 'Ã¡Ã Ã£Ã¢Ã¤Ã©Ã¨ÃªÃ«Ã­Ã¬Ã®Ã¯Ã³Ã²ÃµÃ´Ã¶ÃºÃ¹Ã»Ã¼Ã§', 'aaaaaeeeeiiiiooooouuuuc')";
        $like       = '%' . mb_strtolower($termo, 'UTF-8') . '%';
        $excluir_id = (int) $excluir_id;

        $sql = "SELECT p.id, p.codigo, p.descricao, p.unidade, p.valor_compra, p.valor_venda,
                       COALESCE(s.quantidade, 0) AS saldo, p.ativo,
                       p.referencia, p.marca, p.cor,
                       CASE WHEN p.valor_compra > 0
                            THEN round(((p.valor_venda - p.valor_compra) / p.valor_compra) * 100, 2)
                            ELSE 0 END AS perc_lucro
                  FROM " . T_PRODUTOS . " p
                  LEFT JOIN " . T_ESTOQUE_SALDOS . " s ON s.produto_id = p.id
                 WHERE (" . sprintf($sem_acento, 'p.descricao') . " LIKE ?
                        OR lower(p.codigo) LIKE ?
                        OR p.descricao LIKE ?)";
        $params = array($like, $like, '%' . $termo . '%');

        if ($excluir_id > 0)
        {
            $sql .= " AND p.id <> ?";
            $params[] = $excluir_id;
        }

        $sql .= " ORDER BY p.ativo DESC, p.descricao LIMIT " . (int) $limite;

        return $this->db->query($sql, $params)->result_array();
    }

    public function buscar_fornecedores($termo, $limite = 20)
    {
        $termo = trim((string) $termo);

        if ($termo === '')
        {
            return array();
        }

        $like = '%' . mb_strtolower($termo, 'UTF-8') . '%';

        $sql = "SELECT codigo AS id, razao_social AS nome, nome_fantasia, cnpj,
                        cidade, uf, endereco, numero AS endereco_numero, bairro, cep, fone
                  FROM " . T_FORNECEDORES . "
                 WHERE ativo
                   AND (lower(razao_social) LIKE ? OR lower(nome_fantasia) LIKE ? OR cnpj LIKE ?)
                 ORDER BY razao_social
                 LIMIT " . (int) $limite;

        return $this->db->query($sql, array($like, $like, '%' . $termo . '%'))->result_array();
    }

    // ==================================================================
    // Fornecedores
    // ==================================================================

    private function _filtro_fornecedor($busca)
    {
        $busca = trim((string) $busca);

        if ($busca === '')
        {
            return array('', array());
        }

        $sem_acento = "translate(lower(%s), 'Ã¡Ã Ã£Ã¢Ã¤Ã©Ã¨ÃªÃ«Ã­Ã¬Ã®Ã¯Ã³Ã²ÃµÃ´Ã¶ÃºÃ¹Ã»Ã¼Ã§', 'aaaaaeeeeiiiiooooouuuuc')";
        $termo      = '%' . mb_strtolower($busca, 'UTF-8') . '%';

        $onde = '(' . sprintf($sem_acento, 'razao_social') . ' LIKE ?'
              . ' OR ' . sprintf($sem_acento, 'nome_fantasia') . ' LIKE ?'
              . ' OR cnpj LIKE ?'
              . ' OR cidade LIKE ?)';

        return array('WHERE ' . $onde, array($termo, $termo, '%' . $busca . '%', $termo));
    }

    public function listar_fornecedores($busca = '', $limit = NULL, $offset = NULL)
    {
        list($where, $params) = $this->_filtro_fornecedor($busca);

        $sql = "SELECT f.*,
                       (SELECT count(*) FROM " . T_PRODUTO_FORNECEDOR . " pf
                         WHERE pf.fornecedor_codigo = f.codigo) AS produtos
                  FROM " . T_FORNECEDORES . " f
                  {$where}
                 ORDER BY f.razao_social";

        if ($limit !== NULL)
        {
            $sql .= ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
        }

        return $this->db->query($sql, $params)->result_array();
    }

    public function total_fornecedores($busca = '')
    {
        list($where, $params) = $this->_filtro_fornecedor($busca);

        $row = $this->db->query(
            "SELECT count(*) AS total FROM " . T_FORNECEDORES . " {$where}",
            $params
        )->row_array();

        return (int) $row['total'];
    }

    public function fornecedor($codigo)
    {
        return $this->db->query(
            "SELECT * FROM " . T_FORNECEDORES . " WHERE codigo = ?",
            array((int) $codigo)
        )->row_array();
    }

    public function salvar_fornecedor($dados)
    {
        $codigo = $this->_v($dados, 'codigo');
        $razao  = trim((string) $this->_v($dados, 'razao_social'));

        if ($razao === '')
        {
            return array('ok' => FALSE, 'erro' => 'Informe a razÃ£o social do fornecedor.', 'codigo' => NULL);
        }

        if ($this->_vazio($codigo))
        {
            $codigo = $this->proximo_codigo(T_FORNECEDORES, 'codigo');
        }

        $this->db->query(
            "INSERT INTO " . T_FORNECEDORES . "
                (codigo, razao_social, nome_fantasia, inscricao_estadual, cnpj,
                 endereco, numero, complemento, bairro, cidade, cep, uf,
                 fone, fax, email, contato, ponto_referencia, ativo)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?::boolean)
             ON CONFLICT (codigo) DO UPDATE SET
                razao_social = EXCLUDED.razao_social,
                nome_fantasia = EXCLUDED.nome_fantasia,
                inscricao_estadual = EXCLUDED.inscricao_estadual,
                cnpj = EXCLUDED.cnpj,
                endereco = EXCLUDED.endereco,
                numero = EXCLUDED.numero,
                complemento = EXCLUDED.complemento,
                bairro = EXCLUDED.bairro,
                cidade = EXCLUDED.cidade,
                cep = EXCLUDED.cep,
                uf = EXCLUDED.uf,
                fone = EXCLUDED.fone,
                fax = EXCLUDED.fax,
                email = EXCLUDED.email,
                contato = EXCLUDED.contato,
                ponto_referencia = EXCLUDED.ponto_referencia,
                ativo = EXCLUDED.ativo,
                updated_at = now()",
            array(
                (int) $codigo,
                mb_strtoupper($razao, 'UTF-8'),
                $this->_texto($dados, 'nome_fantasia', 100),
                $this->_texto($dados, 'inscricao_estadual', 20),
                $this->_texto($dados, 'cnpj', 20),
                $this->_texto($dados, 'endereco', 60),
                $this->_texto($dados, 'numero', 10),
                $this->_texto($dados, 'complemento', 50),
                $this->_texto($dados, 'bairro', 50),
                $this->_texto($dados, 'cidade', 20),
                $this->_texto($dados, 'cep', 10),
                $this->_texto($dados, 'uf', 2),
                $this->_texto($dados, 'fone', 15),
                $this->_texto($dados, 'fax', 15),
                $this->_texto($dados, 'email', 50),
                $this->_texto($dados, 'contato', 25),
                $this->_texto($dados, 'ponto_referencia'),
                isset($dados['ativo']) && $dados['ativo'] ? TRUE : FALSE,
            )
        );

        return array('ok' => TRUE, 'erro' => NULL, 'codigo' => (int) $codigo);
    }

    public function produtos_do_fornecedor($codigo)
    {
        return $this->db->query(
            "SELECT pf.*, p.descricao, p.unidade, p.valor_compra, p.valor_venda,
                    COALESCE(s.quantidade, 0) AS saldo
               FROM " . T_PRODUTO_FORNECEDOR . " pf
               JOIN " . T_PRODUTOS . " p ON p.id = pf.produto_id
               LEFT JOIN " . T_ESTOQUE_SALDOS . " s ON s.produto_id = p.id
              WHERE pf.fornecedor_codigo = ?
              ORDER BY p.descricao",
            array((int) $codigo)
        )->result_array();
    }

    public function fornecedores_do_produto($produto_id)
    {
        return $this->db->query(
            "SELECT pf.*, f.razao_social, f.fone, f.contato, f.email
               FROM " . T_PRODUTO_FORNECEDOR . " pf
               JOIN " . T_FORNECEDORES . " f ON f.codigo = pf.fornecedor_codigo
              WHERE pf.produto_id = ?
              ORDER BY f.razao_social",
            array((int) $produto_id)
        )->result_array();
    }

    public function vincular_produto_fornecedor($fornecedor, $produto_id, $codigo_forn, $nome_forn, $preco)
    {
        $fornecedor = (int) $fornecedor;
        $produto_id = (int) $produto_id;

        if ($fornecedor <= 0 || $produto_id <= 0)
        {
            return array('ok' => FALSE, 'erro' => 'Selecione o produto.');
        }

        $existe = $this->db->query(
            "SELECT 1 FROM " . T_PRODUTOS . " WHERE id = ?",
            array($produto_id)
        )->row_array();

        if (empty($existe))
        {
            return array('ok' => FALSE, 'erro' => 'Produto nÃ£o encontrado.');
        }

        $codigo_forn = trim((string) $codigo_forn);

        if ($codigo_forn === '')
        {
            $codigo_forn = (string) $produto_id;
        }

        $preco = ($preco === NULL || trim((string) $preco) === '')
            ? NULL
            : moeda_para_float($preco);

        $this->db->query(
            "INSERT INTO " . T_PRODUTO_FORNECEDOR . "
                (fornecedor_codigo, produto_id, codigo_fornecedor, nome_fornecedor, preco_venda)
             VALUES (?, ?, ?, ?, ?)
             ON CONFLICT (fornecedor_codigo, produto_id) DO UPDATE SET
                codigo_fornecedor = EXCLUDED.codigo_fornecedor,
                nome_fornecedor = EXCLUDED.nome_fornecedor,
                preco_venda = EXCLUDED.preco_venda",
            array(
                $fornecedor,
                $produto_id,
                mb_substr($codigo_forn, 0, 25, 'UTF-8'),
                $nome_forn ? mb_substr(trim((string) $nome_forn), 0, 80, 'UTF-8') : NULL,
                $preco,
            )
        );

        return array('ok' => TRUE, 'erro' => NULL);
    }

    public function desvincular_produto_fornecedor($fornecedor, $produto_id)
    {
        $this->db->query(
            "DELETE FROM " . T_PRODUTO_FORNECEDOR . "
              WHERE fornecedor_codigo = ? AND produto_id = ?",
            array((int) $fornecedor, (int) $produto_id)
        );

        return array('ok' => TRUE, 'erro' => NULL);
    }

    // ==================================================================
    // Helpers
    // ==================================================================

    public function proximo_codigo($tabela, $campo = 'codigo')
    {
        $row = $this->db->query(
            "SELECT COALESCE(max({$campo}), 0) + 1 AS proximo FROM {$tabela}"
        )->row_array();

        return (int) $row['proximo'];
    }

    private function _normalizar_itens($itens)
    {
        $saida = array();

        if ( ! is_array($itens))
        {
            return $saida;
        }

        foreach ($itens as $item)
        {
            $produto = isset($item['produto_id']) ? (int) $item['produto_id'] : 0;
            $qtd     = isset($item['quantidade']) ? (int) $item['quantidade'] : 0;

            if ($produto <= 0 || $qtd <= 0)
            {
                continue;
            }

            $custo = isset($item['custo_unitario']) && $item['custo_unitario'] !== ''
                ? moeda_para_float($item['custo_unitario'])
                : NULL;

            $saida[] = array(
                'produto_id'     => $produto,
                'quantidade'     => $qtd,
                'custo_unitario' => $custo,
            );
        }

        return $saida;
    }

    private function _proximo_lote()
    {
        $row = $this->db->query(
            "SELECT nextval('" . DB_SCHEMA . ".biostech_estoque_lote_seq') AS lote"
        )->row_array();

        return (int) $row['lote'];
    }

    private function _inserir_movimento($dados)
    {
        $colunas = array_keys($dados);
        $marcas  = rtrim(str_repeat('?, ', count($colunas)), ', ');

        $sql = "INSERT INTO " . T_ESTOQUE_MOVIMENTOS . "
                    (" . implode(', ', $colunas) . ")
                VALUES ({$marcas})";

        $this->db->query($sql, array_values($dados));
    }

    private function _v($dados, $chave)
    {
        return isset($dados[$chave]) ? $dados[$chave] : NULL;
    }

    /**
     * O input do CodeIgniter devolve FALSE quando o campo nao veio no POST.
     */
    private function _vazio($valor)
    {
        return $valor === NULL || $valor === FALSE || trim((string) $valor) === '';
    }

    private function _texto($dados, $chave, $limite = NULL)
    {
        $v = isset($dados[$chave]) ? trim((string) $dados[$chave]) : '';

        if ($v === '')
        {
            return NULL;
        }

        // Remove controles C1 e bytes invalidos herdados do Access.
        $v = preg_replace('/[\x{0000}-\x{0008}\x{000B}\x{000C}\x{000E}-\x{001F}\x{007F}-\x{009F}]/u', ' ', $v);
        $v = trim(preg_replace('/[ ]{2,}/', ' ', $v));

        if ($v === '')
        {
            return NULL;
        }

        return $limite === NULL ? $v : mb_substr($v, 0, $limite, 'UTF-8');
    }

    private function _decimal($dados, $chave)
    {
        $v = $this->_v($dados, $chave);

        if ($v === NULL || trim((string) $v) === '')
        {
            return NULL;
        }

        return moeda_para_float($v);
    }

    // ==================================================================
    // Troca de produtos (legado F_TROCA_PRODUTO_01)
    // ==================================================================

    public function trocar_produtos($id_fica, $id_sai, $apagar_destino, $usuario)
    {
        $id_fica = (int) $id_fica;
        $id_sai  = (int) $id_sai;
        $apagar_destino = ! empty($apagar_destino);

        if ($id_fica <= 0 || $id_sai <= 0)
        {
            return array('ok' => FALSE, 'erro' => 'Selecione o produto base e o produto a ser trocado.');
        }

        if ($id_fica === $id_sai)
        {
            return array('ok' => FALSE, 'erro' => 'O produto base e o produto a ser trocado devem ser diferentes.');
        }

        $this->db->trans_start();

        $base = $this->db->query(
            "SELECT id, codigo, descricao, valor_compra, valor_venda
               FROM " . T_PRODUTOS . " WHERE id = ? FOR UPDATE",
            array($id_fica)
        )->row_array();

        $destino = $this->db->query(
            "SELECT id, codigo, descricao, valor_compra, valor_venda
               FROM " . T_PRODUTOS . " WHERE id = ? FOR UPDATE",
            array($id_sai)
        )->row_array();

        if (empty($base))
        {
            $this->db->trans_rollback();
            return array('ok' => FALSE, 'erro' => 'Produto base nÃ£o encontrado.');
        }

        if (empty($destino))
        {
            $this->db->trans_rollback();
            return array('ok' => FALSE, 'erro' => 'Produto a ser trocado nÃ£o encontrado.');
        }

        if ((float) $base['valor_compra'] <= 0)
        {
            $this->db->trans_rollback();
            return array('ok' => FALSE, 'erro' => 'Produto base estÃ¡ com valor de compra nulo ou menor/igual a zero. Altere o valor no cadastro de produtos.');
        }

        if ((float) $base['valor_venda'] <= 0)
        {
            $this->db->trans_rollback();
            return array('ok' => FALSE, 'erro' => 'Produto base estÃ¡ com valor de venda nulo ou menor/igual a zero. Altere o valor no cadastro de produtos.');
        }

        $this->db->query(
            "INSERT INTO " . T_ESTOQUE_SALDOS . " (produto_id, quantidade, quantidade_consumida)
             VALUES (?, 0, 0)
             ON CONFLICT (produto_id) DO NOTHING",
            array($id_fica)
        );
        $this->db->query(
            "INSERT INTO " . T_ESTOQUE_SALDOS . " (produto_id, quantidade, quantidade_consumida)
             VALUES (?, 0, 0)
             ON CONFLICT (produto_id) DO NOTHING",
            array($id_sai)
        );

        $saldo_base = $this->db->query(
            "SELECT quantidade, quantidade_consumida FROM " . T_ESTOQUE_SALDOS . " WHERE produto_id = ? FOR UPDATE",
            array($id_fica)
        )->row_array();
        $saldo_dest = $this->db->query(
            "SELECT quantidade, quantidade_consumida FROM " . T_ESTOQUE_SALDOS . " WHERE produto_id = ? FOR UPDATE",
            array($id_sai)
        )->row_array();

        $qtd_base = (int) $saldo_base['quantidade'] + (int) $saldo_dest['quantidade'];
        $cons_base = (int) $saldo_base['quantidade_consumida'] + (int) $saldo_dest['quantidade_consumida'];

        // Reatribui referÃªncias do produto destino para o produto base.
        $this->_troca_reatribuir($id_fica, $id_sai, $base);

        // Consolida saldo no produto base e remove saldo do destino.
        $this->db->query(
            "UPDATE " . T_ESTOQUE_SALDOS . "
                SET quantidade = ?, quantidade_consumida = ?, updated_at = now()
              WHERE produto_id = ?",
            array($qtd_base, $cons_base, $id_fica)
        );
        $this->db->query(
            "DELETE FROM " . T_ESTOQUE_SALDOS . " WHERE produto_id = ?",
            array($id_sai)
        );

        $apagado = FALSE;
        if ($apagar_destino)
        {
            // Remove vÃ­nculos residuais que possam impedir exclusÃ£o.
            $materiais = DB_SCHEMA . '.biostech_chamado_materiais_cliente';
            $this->db->query("DELETE FROM " . T_CLIENTES_ESPECIAIS . " WHERE produto_id = ?", array($id_sai));
            $this->db->query("DELETE FROM " . T_PRODUTO_FORNECEDOR . " WHERE produto_id = ?", array($id_sai));
            $this->db->query("DELETE FROM " . T_ESTOQUE_INVENTARIO_ITENS . " WHERE produto_id = ?", array($id_sai));
            $this->db->query("DELETE FROM {$materiais} WHERE produto_id = ?", array($id_sai));

            $pend = $this->db->query(
                "SELECT ref FROM (
                    SELECT 'orcamento_item' AS ref FROM " . T_ORCAMENTO_ITENS . " WHERE produto_id = ?
                    UNION ALL SELECT 'orc_dim_item' FROM " . T_ORCAMENTO_DIMENSIONAMENTO_ITENS . " WHERE produto_id = ?
                    UNION ALL SELECT 'orc_dim_cot' FROM " . T_ORCAMENTO_DIMENSIONAMENTO_COTACOES . " WHERE produto_id = ?
                    UNION ALL SELECT 'chamado_peca' FROM " . T_CHAMADO_PECAS . " WHERE produto_id = ?
                    UNION ALL SELECT 'chamado_material' FROM {$materiais} WHERE produto_id = ?
                    UNION ALL SELECT 'movimento' FROM " . T_ESTOQUE_MOVIMENTOS . " WHERE produto_id = ?
                    UNION ALL SELECT 'compra_item' FROM " . T_COMPRAS_ITENS . " WHERE produto_id = ?
                    UNION ALL SELECT 'cotacao_item' FROM " . T_COMPRAS_COTACAO_ITENS . " WHERE produto_id = ?
                    UNION ALL SELECT 'solicitacao_item' FROM " . T_COMPRAS_SOLICITACAO_ITENS . " WHERE produto_id = ?
                 ) refs LIMIT 1",
                array($id_sai, $id_sai, $id_sai, $id_sai, $id_sai, $id_sai, $id_sai, $id_sai, $id_sai)
            )->row_array();

            if (empty($pend))
            {
                $this->db->query("DELETE FROM " . T_PRODUTOS . " WHERE id = ?", array($id_sai));
                $apagado = ($this->db->affected_rows() > 0);
            }
            else
            {
                $this->db->trans_rollback();
                return array('ok' => FALSE, 'erro' => 'A troca foi calculada, mas o produto de destino ainda possui referÃªncias (' . $pend['ref'] . ') e nÃ£o pode ser apagado. Desmarque a opÃ§Ã£o de apagar ou revise os vÃ­nculos.');
            }
        }

        if ($this->db->trans_status() === FALSE)
        {
            $this->db->trans_rollback();
            return array('ok' => FALSE, 'erro' => 'NÃ£o foi possÃ­vel concluir a troca de produtos.');
        }

        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE)
        {
            return array('ok' => FALSE, 'erro' => 'NÃ£o foi possÃ­vel concluir a troca de produtos.');
        }

        return array(
            'ok' => TRUE,
            'erro' => NULL,
            'base_id' => $id_fica,
            'destino_id' => $id_sai,
            'apagado' => $apagado,
            'saldo_final' => $qtd_base,
        );
    }

    private function _troca_reatribuir($id_fica, $id_sai, $base)
    {
        $nome = $base['descricao'];
        $venda = (float) $base['valor_venda'];
        $compra = (float) $base['valor_compra'];

        // OrÃ§amento itens (ORCAMENTO_02)
        $this->db->query(
            "UPDATE " . T_ORCAMENTO_ITENS . "
                SET produto_id = ?, descricao = ?, descricao_produto = ?,
                    valor_unitario = ?, valor_total = ROUND(quantidade * ?, 2),
                    valor_unitario_original = ?, valor_total_original = ROUND(quantidade * ?, 2)
              WHERE produto_id = ?",
            array($id_fica, $nome, $nome, $venda, $venda, $venda, $venda, $id_sai)
        );

        // Dimensionamento itens (ORCAM_DIMEN_02)
        $this->db->query(
            "UPDATE " . T_ORCAMENTO_DIMENSIONAMENTO_ITENS . "
                SET produto_id = ?, descricao = ?, descricao_produto = ?,
                    valor_compra = ?, total_compra = ROUND(quantidade * ?, 2),
                    valor_venda = ?, total_venda = ROUND(quantidade * ?, 2)
              WHERE produto_id = ?",
            array($id_fica, $nome, $nome, $compra, $compra, $venda, $venda, $id_sai)
        );

        // CotaÃ§Ãµes de dimensÃ£o - conflito por (dimensionamento_numero, produto, fornecedor)
        $this->db->query(
            "DELETE FROM " . T_ORCAMENTO_DIMENSIONAMENTO_COTACOES . " d
              WHERE d.produto_id = ?
                AND EXISTS (
                    SELECT 1 FROM " . T_ORCAMENTO_DIMENSIONAMENTO_COTACOES . " b
                     WHERE b.dimensionamento_numero = d.dimensionamento_numero
                       AND b.produto_id = ?
                       AND COALESCE(b.fornecedor_codigo, 0) = COALESCE(d.fornecedor_codigo, 0)
                )",
            array($id_sai, $id_fica)
        );
        $this->db->query(
            "UPDATE " . T_ORCAMENTO_DIMENSIONAMENTO_COTACOES . "
                SET produto_id = ?, descricao_produto = ?
              WHERE produto_id = ?",
            array($id_fica, $nome, $id_sai)
        );

        // Chamado peÃ§as (CHAMADO_06) - conflito por chamado/produto ativo
        $conflitos = $this->db->query(
            "SELECT d.id AS dest_id, b.id AS base_id
               FROM " . T_CHAMADO_PECAS . " d
               JOIN " . T_CHAMADO_PECAS . " b
                 ON b.chamado_numero = d.chamado_numero AND b.produto_id = ? AND b.excluido_em IS NULL
              WHERE d.produto_id = ? AND d.excluido_em IS NULL",
            array($id_fica, $id_sai)
        )->result_array();
        foreach ($conflitos as $c)
        {
            $this->db->query(
                "UPDATE " . T_CHAMADO_PECAS . "
                    SET quantidade = quantidade + (SELECT quantidade FROM " . T_CHAMADO_PECAS . " WHERE id = ?),
                        quantidade_atendida = quantidade_atendida + (SELECT quantidade_atendida FROM " . T_CHAMADO_PECAS . " WHERE id = ?),
                        valor_total = ROUND((quantidade + (SELECT quantidade FROM " . T_CHAMADO_PECAS . " WHERE id = ?)) * valor_unitario, 2)
                  WHERE id = ?",
                array($c['dest_id'], $c['dest_id'], $c['dest_id'], $c['base_id'])
            );
            $this->db->query("DELETE FROM " . T_CHAMADO_PECAS . " WHERE id = ?", array($c['dest_id']));
        }
        $this->db->query(
            "UPDATE " . T_CHAMADO_PECAS . "
                SET produto_id = ?, descricao_produto = ?,
                    valor_unitario = ?, valor_total = ROUND(quantidade * ?, 2)
              WHERE produto_id = ?",
            array($id_fica, $nome, $venda, $venda, $id_sai)
        );

        // Materiais de cliente (mesma semÃ¢ntica de produto)
        $materiais = DB_SCHEMA . '.biostech_chamado_materiais_cliente';
        $this->db->query(
            "DELETE FROM {$materiais} d
              WHERE d.produto_id = ?
                AND EXISTS (SELECT 1 FROM {$materiais} b WHERE b.chamado_numero = d.chamado_numero AND b.produto_id = ?)",
            array($id_sai, $id_fica)
        );
        $this->db->query(
            "UPDATE {$materiais} SET produto_id = ? WHERE produto_id = ?",
            array($id_fica, $id_sai)
        );

        // CotaÃ§Ã£o de preÃ§os itens (COTACAO_PRECOS_02)
        $this->_troca_merge_itens_simples(T_COMPRAS_COTACAO_ITENS, 'cotacao_codigo', $id_fica, $id_sai, array('quantidade'));

        // Itens de pedido de compra (SOLICITACAO_COMPRA_02 / compras_itens)
        $this->_troca_merge_itens_simples(T_COMPRAS_ITENS, 'pedido_numero', $id_fica, $id_sai, array('quantidade', 'valor_total'));

        // SolicitaÃ§Ã£o de compra interna (SOLICITACAO_COMPRA_02A)
        $this->_troca_merge_itens_simples(T_COMPRAS_SOLICITACAO_ITENS, 'solicitacao_numero', $id_fica, $id_sai, array('quantidade'));

        // Movimentos de estoque (SAIDAPROD_02)
        $this->db->query(
            "UPDATE " . T_ESTOQUE_MOVIMENTOS . " SET produto_id = ? WHERE produto_id = ?",
            array($id_fica, $id_sai)
        );

        // Produto x fornecedor (PROD_FORNEC_01 / PRODUTO_FORNECEDOR)
        $this->db->query(
            "DELETE FROM " . T_PRODUTO_FORNECEDOR . " d
              WHERE d.produto_id = ?
                AND EXISTS (SELECT 1 FROM " . T_PRODUTO_FORNECEDOR . " b WHERE b.fornecedor_codigo = d.fornecedor_codigo AND b.produto_id = ?)",
            array($id_sai, $id_fica)
        );
        $this->db->query(
            "UPDATE " . T_PRODUTO_FORNECEDOR . " SET produto_id = ? WHERE produto_id = ?",
            array($id_fica, $id_sai)
        );

        // Clientes especiais
        $this->db->query(
            "DELETE FROM " . T_CLIENTES_ESPECIAIS . " d
              WHERE d.produto_id = ?
                AND EXISTS (SELECT 1 FROM " . T_CLIENTES_ESPECIAIS . " b WHERE b.cliente_id = d.cliente_id AND b.produto_id = ?)",
            array($id_sai, $id_fica)
        );
        $this->db->query(
            "UPDATE " . T_CLIENTES_ESPECIAIS . " SET produto_id = ? WHERE produto_id = ?",
            array($id_fica, $id_sai)
        );

        // InventÃ¡rio itens
        $this->db->query(
            "DELETE FROM " . T_ESTOQUE_INVENTARIO_ITENS . " d
              WHERE d.produto_id = ?
                AND EXISTS (SELECT 1 FROM " . T_ESTOQUE_INVENTARIO_ITENS . " b WHERE b.inventario_id = d.inventario_id AND b.produto_id = ?)",
            array($id_sai, $id_fica)
        );
        $this->db->query(
            "UPDATE " . T_ESTOQUE_INVENTARIO_ITENS . " SET produto_id = ? WHERE produto_id = ?",
            array($id_fica, $id_sai)
        );
    }

    private function _troca_merge_itens_simples($tabela, $chave_pai, $id_fica, $id_sai, $campos_soma)
    {
        $conflitos = $this->db->query(
            "SELECT d.id AS dest_id, b.id AS base_id
               FROM {$tabela} d
               JOIN {$tabela} b ON b.{$chave_pai} = d.{$chave_pai} AND b.produto_id = ?
              WHERE d.produto_id = ?",
            array($id_fica, $id_sai)
        )->result_array();

        foreach ($conflitos as $c)
        {
            $sets = array();
            foreach ($campos_soma as $campo)
            {
                $sets[] = $campo . " = COALESCE(" . $campo . ", 0) + COALESCE((SELECT " . $campo . " FROM {$tabela} WHERE id = ?), 0)";
            }
            $params = array();
            foreach ($campos_soma as $campo)
            {
                $params[] = $c['dest_id'];
            }
            $params[] = $c['base_id'];
            $this->db->query("UPDATE {$tabela} SET " . implode(', ', $sets) . " WHERE id = ?", $params);
            $this->db->query("DELETE FROM {$tabela} WHERE id = ?", array($c['dest_id']));
        }

        $this->db->query("UPDATE {$tabela} SET produto_id = ? WHERE produto_id = ?", array($id_fica, $id_sai));
    }
}
