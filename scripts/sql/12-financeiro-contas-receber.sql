-- =============================================================================
-- BIOSTECH - Financeiro: Contas a receber
--
-- - segmento_codigo: segmento do titulo (dominio segmento). No legado o campo
--   PORTADOR guardava o segmento (Informatica/Seguranca - RN-224); a coluna
--   portador_codigo e mantida apenas por compatibilidade.
-- - desconto_especial_perc: percentual do desconto especial, reciproco ao
--   valor monetario desconto_especial.
--
-- Uso:
--   php scripts/sql/aplicar.php scripts/sql/12-financeiro-contas-receber.sql
--
-- Nao execute durante um pg_dump/backup longo: o ALTER TABLE precisa de lock
-- exclusivo e pode ficar esperando. O lock_timeout abaixo evita fila longa.
-- =============================================================================

SET lock_timeout = '5s';

ALTER TABLE {schema}.biostech_contas_receber
    ADD COLUMN IF NOT EXISTS segmento_codigo smallint;

ALTER TABLE {schema}.biostech_contas_receber
    ADD COLUMN IF NOT EXISTS desconto_especial_perc numeric(7,2) NOT NULL DEFAULT 0;

-- Backfill: no legado PORTADOR era o segmento (1 = INFORMATICA, 2 = SEGURANCA).
UPDATE {schema}.biostech_contas_receber
   SET segmento_codigo = portador_codigo
 WHERE segmento_codigo IS NULL
   AND portador_codigo IS NOT NULL;
