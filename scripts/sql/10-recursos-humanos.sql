-- BIOSTECH - Recursos Humanos (importado do Access SISBIOSD_01.mdb)
-- Tabelas: funcionarios, dependentes, ferias, atestados, beneficios, plano_saude, depadm
-- Executar: php scripts/sql/aplicar.php scripts/sql/10-recursos-humanos.sql

CREATE TABLE IF NOT EXISTS {schema}.biostech_funcionarios (
    codigo            integer PRIMARY KEY,
    nome              varchar(100) NOT NULL,
    nome_abreviado    varchar(60),
    ativo             boolean NOT NULL DEFAULT true,
    -- cadastro / documentos (FUNCIONARIOS_02)
    endereco          varchar(120),
    numero            varchar(20),
    bairro            varchar(80),
    cep               varchar(15),
    fone              varchar(30),
    celular           varchar(30),
    rg                varchar(30),
    cpf               varchar(20),
    pis               varchar(30),
    carteira_profissional varchar(30),
    serie_carteira    varchar(20),
    reservista        varchar(30),
    titulo_eleitor    varchar(30),
    banco             varchar(60),
    agencia           varchar(20),
    conta             varchar(30),
    observacao        text,
    caminho_imagem    varchar(255),
    -- admissional / funcao (FUNCIONARIOS_03)
    funcao_codigo     integer,
    funcao_nome       varchar(80),
    setor_codigo      integer,
    categoria         varchar(60),
    admissao          date,
    assina_carteira   boolean,
    salario_carteira  numeric(12,2),
    gratificacao      numeric(12,2),
    qtde_passagem     numeric(10,2),
    passcard          numeric(10,2),
    plano_saude       boolean,
    data_adesao_plano date,
    cancelamento_plano date,
    emprego_anterior  varchar(120),
    demissao          date,
    motivo_demissao   text,
    -- pessoal (FUNCIONARIOS_04)
    data_nascimento   date,
    estado_civil      varchar(30),
    conjuge           varchar(100),
    pai               varchar(100),
    mae               varchar(100),
    qtde_filhos       integer,
    created_at        timestamp without time zone DEFAULT now(),
    updated_at        timestamp without time zone DEFAULT now()
);

CREATE TABLE IF NOT EXISTS {schema}.biostech_funcionario_dependentes (
    id                bigserial PRIMARY KEY,
    funcionario_codigo integer NOT NULL REFERENCES {schema}.biostech_funcionarios(codigo) ON DELETE CASCADE,
    codigo_dependente integer,
    nome              varchar(120) NOT NULL,
    data_nascimento   date,
    grau_parentesco   varchar(60),
    created_at        timestamp without time zone DEFAULT now()
);
CREATE INDEX IF NOT EXISTS idx_rh_dep_func ON {schema}.biostech_funcionario_dependentes(funcionario_codigo);

CREATE TABLE IF NOT EXISTS {schema}.biostech_funcionario_ferias (
    id                bigserial PRIMARY KEY,
    funcionario_codigo integer NOT NULL REFERENCES {schema}.biostech_funcionarios(codigo) ON DELETE CASCADE,
    aquisitivo_inicio date,
    aquisitivo_fim    date,
    concessivo_inicio date,
    concessivo_fim    date,
    inicio            date,
    fim               date,
    dias              integer,
    created_at        timestamp without time zone DEFAULT now()
);
CREATE INDEX IF NOT EXISTS idx_rh_ferias_func ON {schema}.biostech_funcionario_ferias(funcionario_codigo);

CREATE TABLE IF NOT EXISTS {schema}.biostech_funcionario_atestados (
    id                bigserial PRIMARY KEY,
    funcionario_codigo integer NOT NULL REFERENCES {schema}.biostech_funcionarios(codigo) ON DELETE CASCADE,
    data_atestado     date,
    inicio            date,
    fim               date,
    dias              integer,
    created_at        timestamp without time zone DEFAULT now()
);
CREATE INDEX IF NOT EXISTS idx_rh_atest_func ON {schema}.biostech_funcionario_atestados(funcionario_codigo);

CREATE TABLE IF NOT EXISTS {schema}.biostech_rh_beneficios (
    codigo            integer PRIMARY KEY,
    tipo              varchar(60),
    nome              varchar(120) NOT NULL,
    valor             numeric(12,2),
    percentual_desc   numeric(8,4),
    data_beneficio    date,
    ativo             boolean NOT NULL DEFAULT true,
    created_at        timestamp without time zone DEFAULT now()
);

CREATE TABLE IF NOT EXISTS {schema}.biostech_funcionario_beneficios (
    id                bigserial PRIMARY KEY,
    funcionario_codigo integer NOT NULL REFERENCES {schema}.biostech_funcionarios(codigo) ON DELETE CASCADE,
    beneficio_codigo  integer,
    qtde              numeric(10,2),
    data_adesao       date,
    created_at        timestamp without time zone DEFAULT now()
);
CREATE INDEX IF NOT EXISTS idx_rh_func_benef_func ON {schema}.biostech_funcionario_beneficios(funcionario_codigo);

CREATE TABLE IF NOT EXISTS {schema}.biostech_rh_plano_saude (
    codigo            integer PRIMARY KEY,
    empresa           varchar(120),
    nome              varchar(120),
    valor             numeric(12,2),
    vencimento        date,
    cota_funcionario  numeric(12,2),
    cota_empresa      numeric(12,2),
    ativo             boolean NOT NULL DEFAULT true,
    created_at        timestamp without time zone DEFAULT now()
);

CREATE TABLE IF NOT EXISTS {schema}.biostech_rh_departamentos_adm (
    codigo            integer PRIMARY KEY,
    nome              varchar(120) NOT NULL,
    ativo             boolean NOT NULL DEFAULT true
);

-- Ajustes: Dados Funcionais / Plano de Saúde (campos RH)
ALTER TABLE {schema}.biostech_funcionarios ADD COLUMN IF NOT EXISTS data_assinatura_carteira date;
ALTER TABLE {schema}.biostech_funcionarios ADD COLUMN IF NOT EXISTS salario_total numeric(12,2);
ALTER TABLE {schema}.biostech_funcionarios ADD COLUMN IF NOT EXISTS plano_saude_codigo integer;
ALTER TABLE {schema}.biostech_funcionarios ADD COLUMN IF NOT EXISTS valor_plano numeric(12,2);
ALTER TABLE {schema}.biostech_funcionarios ADD COLUMN IF NOT EXISTS cota_funcionario numeric(12,2);
ALTER TABLE {schema}.biostech_funcionarios ADD COLUMN IF NOT EXISTS cota_empresa numeric(12,2);

UPDATE {schema}.biostech_funcionarios
   SET salario_total = COALESCE(salario_total, COALESCE(salario_carteira,0) + COALESCE(gratificacao,0))
 WHERE salario_total IS NULL;
CREATE TABLE IF NOT EXISTS {schema}.biostech_rh_parentescos (
    codigo   integer PRIMARY KEY,
    descricao varchar(80) NOT NULL,
    ativo    boolean NOT NULL DEFAULT true
);

-- Historico de planos de saude dos funcionarios (varias adesoes por funcionario)
CREATE TABLE IF NOT EXISTS {schema}.biostech_funcionario_planos_saude (
    id                 bigserial PRIMARY KEY,
    funcionario_codigo integer NOT NULL REFERENCES {schema}.biostech_funcionarios(codigo) ON DELETE CASCADE,
    plano_saude_codigo integer NOT NULL,
    valor_plano        numeric(12,2),
    cota_funcionario   numeric(12,2),
    cota_empresa       numeric(12,2),
    data_adesao        date,
    data_cancelamento  date,
    created_at         timestamp without time zone DEFAULT now()
);
CREATE INDEX IF NOT EXISTS idx_rh_func_planos_func ON {schema}.biostech_funcionario_planos_saude(funcionario_codigo);
CREATE INDEX IF NOT EXISTS idx_rh_func_planos_plano ON {schema}.biostech_funcionario_planos_saude(plano_saude_codigo);

-- Migra o plano unico que estava gravado no cadastro do funcionario para o historico.
INSERT INTO {schema}.biostech_funcionario_planos_saude
    (funcionario_codigo, plano_saude_codigo, valor_plano, cota_funcionario, cota_empresa, data_adesao, data_cancelamento)
SELECT f.codigo, f.plano_saude_codigo, f.valor_plano, f.cota_funcionario, f.cota_empresa,
       f.data_adesao_plano, f.cancelamento_plano
  FROM {schema}.biostech_funcionarios f
 WHERE COALESCE(f.plano_saude_codigo, 0) > 0
   AND NOT EXISTS (
       SELECT 1
         FROM {schema}.biostech_funcionario_planos_saude pf
        WHERE pf.funcionario_codigo = f.codigo
   );