-- =============================================================================
-- BIOSTECH - Chamados/OS: intervalo entre parcelas no plano de pagamento
--
-- Persiste o intervalo (em dias) informado na aba Financeiro ao salvar custos,
-- para que o campo seja recarregado corretamente.
--
-- Uso:
--   php scripts/sql/aplicar.php scripts/sql/13-chamados-plano-intervalo.sql
--
-- Nao execute durante um pg_dump/backup longo: o ALTER TABLE precisa de lock
-- exclusivo e pode ficar esperando. O lock_timeout abaixo evita fila longa.
-- =============================================================================

SET lock_timeout = '5s';

ALTER TABLE {schema}.biostech_chamado_planos_pagamento
    ADD COLUMN IF NOT EXISTS intervalo_dias smallint;

RESET lock_timeout;
