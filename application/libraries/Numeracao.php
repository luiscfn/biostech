<?php
/**
 * Numeracao - sequenciais das OS, orcamentos, titulos e recibos.
 *
 * Substitui Contador()/TB_DATA, ULTORC e ULTCR do Access.
 * O incremento e atomico (INSERT ... ON CONFLICT ... RETURNING), eliminando
 * a duplicidade de numeros que o DLookup + UPDATE do Access permitia.
 */
class Numeracao
{
    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
    }

    // ------------------------------------------------------------------

    /**
     * Proximo sequencial de um tipo/competencia.
     * $competencia: 'yyyy-mm' para OS, '' para sequenciais globais.
     */
    public function proximo($tipo, $competencia = '')
    {
        // CI 2.1.2 devolve TRUE (e nao um result) para comandos de escrita,
        // mesmo com RETURNING. Usamos pg_query_params para ler o retorno.
        $sql = "INSERT INTO " . T_NUMERACAO . " (tipo, competencia, ultimo)
                VALUES ($1, $2, 1)
                ON CONFLICT (tipo, competencia)
                DO UPDATE SET ultimo = biostech_numeracao.ultimo + 1,
                              updated_at = now()
                RETURNING ultimo";

        $res = pg_query_params($this->CI->db->conn_id, $sql, array($tipo, $competencia));

        if ($res === FALSE)
        {
            log_message('error', 'Numeracao: ' . pg_last_error($this->CI->db->conn_id));
            return FALSE;
        }

        $row = pg_fetch_assoc($res);

        return $row ? (int) $row['ultimo'] : FALSE;
    }

    // ------------------------------------------------------------------

    /**
     * Numero da OS/Chamado: yyyy + mm + 4 digitos, na competencia da data.
     */
    public function numero_os($data = NULL)
    {
        $data = $data ? $data : date('Y-m-d');
        $ts   = strtotime($data);

        if ($ts === FALSE)
        {
            $ts = time();
        }

        $competencia = date('Y-m', $ts);

        // Os numeros antigos vieram do Access (ETL) e podem ja existir sem
        // contador: sincroniza antes de gerar para nao repetir o numero.
        $this->_sincronizar_os($competencia);

        $seq = $this->proximo('OS', $competencia);

        return date('Y', $ts) . date('m', $ts) . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    // ------------------------------------------------------------------

    /**
     * Garante que o contador da competencia nao fique atras do maior numero
     * ja gravado em biostech_chamados (dados importados do Access).
     */
    private function _sincronizar_os($competencia)
    {
        $prefixo = str_replace('-', '', $competencia);

        $sql = "INSERT INTO " . T_NUMERACAO . " (tipo, competencia, ultimo)
                SELECT 'OS', $1, COALESCE(MAX(SUBSTRING(numero FROM 7)::integer), 0)
                  FROM " . T_CHAMADOS . "
                 WHERE numero ~ '^[0-9]{10}$'
                   AND SUBSTRING(numero FROM 1 FOR 6) = $2
                ON CONFLICT (tipo, competencia)
                DO UPDATE SET ultimo = GREATEST(biostech_numeracao.ultimo, EXCLUDED.ultimo),
                              updated_at = now()";

        $res = pg_query_params($this->CI->db->conn_id, $sql, array($competencia, $prefixo));

        if ($res === FALSE)
        {
            log_message('error', 'Numeracao OS: ' . pg_last_error($this->CI->db->conn_id));
        }
    }

    // ------------------------------------------------------------------

    /**
     * Sequenciais globais: ORC, CR, RECIBO.
     */
    public function numero($tipo)
    {
        return $this->proximo(strtoupper($tipo), '');
    }
}
