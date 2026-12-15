-- =============================================================================
-- BIOSTECH - Chamados/OS: edicao de intervencoes
--
-- Migracao incremental para bancos que ja tinham a tabela
-- biostech_chamado_intervencoes antes da tela permitir editar/excluir.
--
-- O CREATE TABLE IF NOT EXISTS do script 02 nao altera tabelas existentes;
-- por isso a coluna e a remocao do trigger sao feitas aqui de forma idempotente.
--
-- Uso:
--   php scripts/sql/aplicar.php scripts/sql/11-chamados-intervencoes-edicao.sql
--
-- Nao execute durante um pg_dump/backup longo: o ALTER TABLE precisa de lock
-- exclusivo e pode ficar esperando. O lock_timeout abaixo evita fila longa.
-- =============================================================================

SET lock_timeout = '5s';

ALTER TABLE {schema}.biostech_chamado_intervencoes
    ADD COLUMN IF NOT EXISTS usuario_cadastro varchar(50);

DROP TRIGGER IF EXISTS biostech_chamado_intervencoes_no_update
    ON {schema}.biostech_chamado_intervencoes;

DROP FUNCTION IF EXISTS {schema}.biostech_intervencao_imutavel();

RESET lock_timeout;
