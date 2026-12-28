<?php
class Cliente_model extends MY_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->tabela = T_CLIENTES;
        $this->pk     = 'id';
    }

    // ------------------------------------------------------------------

    private function _normalizar_filtros($filtros)
    {
        if (is_array($filtros)) {
            return array(
                'busca' => isset($filtros['busca']) ? trim((string) $filtros['busca']) : '',
                'situacao' => isset($filtros['situacao']) ? trim((string) $filtros['situacao']) : '',
                'especial' => isset($filtros['especial']) ? trim((string) $filtros['especial']) : '',
                'cidade' => isset($filtros['cidade']) ? trim((string) $filtros['cidade']) : '',
                'classificacao' => isset($filtros['classificacao']) ? trim((string) $filtros['classificacao']) : '',
            );
        }
        return array('busca' => trim((string) $filtros), 'situacao' => '', 'especial' => '', 'cidade' => '', 'classificacao' => '');
    }

    private function _filtro($filtros, $alias = '')
    {
        $f = $this->_normalizar_filtros($filtros);
        $where = array();
        $params = array();
        $pfx = $alias !== '' ? $alias . '.' : '';
        $sem_acento = "translate(lower(%s), 'áàãâäéèêëíìîïóòõôöúùûüç', 'aaaaaeeeeiiiiooooouuuuc')";

        if ($f['busca'] !== '') {
            $where[] = sprintf($sem_acento, $pfx . 'nome') . " LIKE ?";
            $params[] = '%' . mb_strtolower($f['busca'], 'UTF-8') . '%';
        }

        if ($f['situacao'] === 'ativos') {
            $where[] = $pfx . 'ativo IS TRUE';
        } elseif ($f['situacao'] === 'inativos') {
            $where[] = $pfx . 'ativo IS NOT TRUE';
        }

        if ($f['especial'] === 'sim') {
            $where[] = "EXISTS (SELECT 1 FROM " . T_CLIENTES_ESPECIAIS . " e WHERE e.cliente_id = " . $pfx . "id)";
        }

        if ($f['cidade'] !== '') {
            $where[] = sprintf($sem_acento, $pfx . 'cidade') . " LIKE ?";
            $params[] = '%' . mb_strtolower($f['cidade'], 'UTF-8') . '%';
        }

        if ($f['classificacao'] === 'fisica') {
            $where[] = "CAST(" . $pfx . "tipo AS text) = '2'";
        } elseif ($f['classificacao'] === 'juridica') {
            $where[] = "CAST(" . $pfx . "tipo AS text) = '1'";
        }

        return array($where ? 'WHERE ' . implode(' AND ', $where) : '', $params);
    }

    // ------------------------------------------------------------------

    public function listar($filtros = '', $limit = NULL, $offset = NULL, $ordem = 'nome')
    {
        list($where, $params) = $this->_filtro($filtros, '');
        $ordem = trim((string) $ordem);
        if ($ordem === '') $ordem = 'nome';

        $sql = "SELECT id, nome, fantasia, tipo, cpf_cnpj, cidade, uf, telefone, celular, email, ativo,
                       fornecedor_codigo
                  FROM {$this->tabela}
                  {$where}
                 ORDER BY {$ordem}";

        if ($limit !== NULL) {
            $sql .= " LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        }

        return $this->db->query($sql, $params)->result_array();
    }

    public function total($filtros = '')
    {
        list($where, $params) = $this->_filtro($filtros, '');
        $row = $this->db->query("SELECT count(*) AS total FROM {$this->tabela} {$where}", $params)->row_array();
        return (int) $row['total'];
    }

    public function listar_relatorio_alfabetico($filtros = '')
    {
        list($where, $params) = $this->_filtro($filtros, 'c');

        $sql = "SELECT c.id, c.nome, c.endereco, c.numero, c.complemento, c.bairro, c.cidade, c.uf,
                       c.telefone, c.celular, c.email, c.contato, c.ativo, c.tipo,
                       EXISTS(SELECT 1 FROM " . T_CLIENTES_ESPECIAIS . " e WHERE e.cliente_id = c.id) AS especial
                  FROM {$this->tabela} c
                  {$where}
                 ORDER BY lower(c.nome), c.id";
        return $this->db->query($sql, $params)->result_array();
    }

    // ------------------------------------------------------------------

    public function buscar($termo, $limite = 25)
    {
        $termo = trim((string) $termo);

        if ($termo === '')
        {
            return array();
        }

        $sem_acento = "translate(lower(%s), 'áàãâäéèêëíìîïóòõôöúùûüç', 'aaaaaeeeeiiiiooooouuuuc')";
        $like       = '%' . strtolower($termo) . '%';

        return $this->db->query(
            "SELECT id, nome, fantasia, cpf_cnpj, cidade, uf
               FROM {$this->tabela}
              WHERE ativo IS NOT FALSE
                AND (" . sprintf($sem_acento, 'nome') . " LIKE ?
                     OR " . sprintf($sem_acento, 'fantasia') . " LIKE ?
                     OR cpf_cnpj LIKE ?)
              ORDER BY nome
              LIMIT " . (int) $limite,
            array($like, $like, $like)
        )->result_array();
    }

    // ------------------------------------------------------------------

    public function criar($dados)
    {
        $id = $this->proximo_id();

        $sql = "INSERT INTO {$this->tabela}
                    (id, nome, fantasia, tipo, cpf_cnpj, ie, rg, endereco, numero, complemento,
                     bairro, cidade, uf, cep, telefone, celular, fax, contato, email, observacao,
                     fornecedor_codigo, ativo)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $this->db->query($sql, array(
            $id,
            $dados['nome'],
            $dados['fantasia'],
            $dados['tipo'],
            $dados['cpf_cnpj'],
            $dados['ie'],
            $dados['rg'],
            $dados['endereco'],
            $dados['numero'],
            $dados['complemento'],
            $dados['bairro'],
            $dados['cidade'],
            $dados['uf'],
            $dados['cep'],
            $dados['telefone'],
            $dados['celular'],
            $dados['fax'],
            $dados['contato'],
            $dados['email'],
            $dados['observacao'],
            isset($dados['fornecedor_codigo']) ? (int) $dados['fornecedor_codigo'] : NULL,
            $dados['ativo'] ? 'true' : 'false',
        ));

        return $id;
    }

    public function alterar($id, $dados)
    {
        $sql = "UPDATE {$this->tabela}
                   SET nome = ?, fantasia = ?, tipo = ?, cpf_cnpj = ?, ie = ?, rg = ?,
                       endereco = ?, numero = ?, complemento = ?, bairro = ?, cidade = ?,
                       uf = ?, cep = ?, telefone = ?, celular = ?, fax = ?, contato = ?,
                       email = ?, observacao = ?, ativo = ?, updated_at = now()
                 WHERE id = ?";

        $this->db->query($sql, array(
            $dados['nome'],
            $dados['fantasia'],
            $dados['tipo'],
            $dados['cpf_cnpj'],
            $dados['ie'],
            $dados['rg'],
            $dados['endereco'],
            $dados['numero'],
            $dados['complemento'],
            $dados['bairro'],
            $dados['cidade'],
            $dados['uf'],
            $dados['cep'],
            $dados['telefone'],
            $dados['celular'],
            $dados['fax'],
            $dados['contato'],
            $dados['email'],
            $dados['observacao'],
            $dados['ativo'] ? 'true' : 'false',
            (int) $id,
        ));
    }

    /**
     * Localiza um cliente pelo CPF/CNPJ, ignorando pontuacao.
     */
    public function por_documento($documento)
    {
        $digitos = preg_replace('/\D+/', '', (string) $documento);

        if ($digitos === '')
        {
            return array();
        }

        return $this->db->query(
            "SELECT * FROM {$this->tabela}
              WHERE regexp_replace(coalesce(cpf_cnpj, ''), '[^0-9]', '', 'g') = ?
              ORDER BY id LIMIT 1",
            array($digitos)
        )->row_array();
    }

    // ------------------------------------------------------------------

    public function por_fornecedor($fornecedor_codigo)
    {
        return $this->db->query(
            "SELECT * FROM {$this->tabela} WHERE fornecedor_codigo = ? ORDER BY id LIMIT 1",
            array((int) $fornecedor_codigo)
        )->row_array();
    }

    // ------------------------------------------------------------------

    public function definir_fornecedor($id, $fornecedor_codigo)
    {
        $this->db->query(
            "UPDATE {$this->tabela}
                SET fornecedor_codigo = ?, updated_at = now()
              WHERE id = ?",
            array((int) $fornecedor_codigo, (int) $id)
        );

        return TRUE;
    }

    // ------------------------------------------------------------------

    public function stats()
    {
        $row = $this->db->query(
            "SELECT count(*) AS total,
                    count(*) FILTER (WHERE c.ativo) AS ativos,
                    count(*) FILTER (WHERE NOT c.ativo) AS inativos,
                    count(DISTINCT COALESCE(NULLIF(trim(c.cidade), ''), 'Não informado')) AS cidades,
                    count(*) FILTER (WHERE EXISTS (
                        SELECT 1 FROM " . T_CLIENTES_ESPECIAIS . " e WHERE e.cliente_id = c.id
                    )) AS especiais
               FROM {$this->tabela} c"
        )->row_array();

        return $row;
    }

    /**
     * Clientes por cidade, agrupando variacoes de grafia
     * (ex.: SAO PAULO / SÃO PAULO) pela chave sem acento.
     */
    public function por_cidade()
    {
        return $this->db->query(
            "WITH base AS (
                SELECT COALESCE(NULLIF(trim(cidade), ''), 'Não informado') AS rotulo,
                       translate(upper(trim(COALESCE(cidade, ''))),
                                 'ÁÀÃÂÄÉÈÊËÍÌÎÏÓÒÕÔÖÚÙÛÜÇ',
                                 'AAAAAEEEEIIIIOOOOOUUUUC') AS chave
                  FROM {$this->tabela}
             ), agrupado AS (
                SELECT chave, rotulo, count(*) AS total
                  FROM base
                 GROUP BY chave, rotulo
             ), principal AS (
                SELECT DISTINCT ON (chave) chave, rotulo
                  FROM agrupado
                 ORDER BY chave, total DESC, rotulo
             )
             SELECT p.rotulo, sum(a.total) AS total
               FROM agrupado a
               JOIN principal p USING (chave)
              GROUP BY p.rotulo
              ORDER BY total DESC, p.rotulo"
        )->result_array();
    }

    /**
     * Clientes por tipo de pessoa (1 = Juridica, 2 = Fisica).
     */
    public function por_tipo()
    {
        return $this->db->query(
            "SELECT count(*) AS total,
                    count(*) FILTER (WHERE CAST(tipo AS text) = '2') AS fisica,
                    count(*) FILTER (WHERE CAST(tipo AS text) = '1') AS juridica,
                    count(*) FILTER (WHERE tipo IS NULL OR CAST(tipo AS text) NOT IN ('1', '2')) AS nao_informado
               FROM {$this->tabela}"
        )->row_array();
    }

    /**
     * Clientes por UF, agrupando variacoes de grafia (maiusculas/espacos).
     */
    public function por_uf()
    {
        return $this->db->query(
            "SELECT COALESCE(NULLIF(upper(trim(uf)), ''), 'Não informado') AS rotulo,
                    count(*) AS total
               FROM {$this->tabela}
              GROUP BY COALESCE(NULLIF(upper(trim(uf)), ''), 'Não informado')
              ORDER BY total DESC, rotulo"
        )->result_array();
    }
}
