-- Consulta de Milhas (Seats.aero) — esquema do banco
-- Compatível com MySQL 5.7+ / MariaDB 10.2+ (sem CTE, sem funções de janela).
-- Uso:  mysql -u root < sql/schema.sql   (depois rode sql/seed.sql)

CREATE DATABASE IF NOT EXISTS milhas
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE milhas;

-- Aeroportos (autocompletar e validação de IATA)
CREATE TABLE IF NOT EXISTS aeroportos (
  iata      CHAR(3)      NOT NULL PRIMARY KEY,
  nome      VARCHAR(150) NOT NULL,
  cidade    VARCHAR(100) NOT NULL,
  pais      CHAR(2)      NOT NULL,
  KEY idx_cidade (cidade)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Companhias aéreas (código IATA -> nome exibido nos agrupamentos)
CREATE TABLE IF NOT EXISTS companhias (
  iata      CHAR(2)      NOT NULL PRIMARY KEY,
  nome      VARCHAR(100) NOT NULL,
  alianca   VARCHAR(20)  NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Programas de milhagem (sources da Seats.aero) e valor estimado do milheiro em R$
CREATE TABLE IF NOT EXISTS programas (
  source          VARCHAR(30)   NOT NULL PRIMARY KEY,
  nome            VARCHAR(100)  NOT NULL,
  valor_milheiro  DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'R$ por 1.000 milhas/pontos',
  tem_taxas       TINYINT(1)    NOT NULL DEFAULT 1,
  ativo           TINYINT(1)    NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cotações para converter taxas em R$
CREATE TABLE IF NOT EXISTS cotacoes (
  moeda          CHAR(3)       NOT NULL PRIMARY KEY,
  valor_brl      DECIMAL(12,6) NOT NULL,
  atualizado_em  DATETIME      NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cache das respostas da API (economiza a cota diária)
CREATE TABLE IF NOT EXISTS cache_api (
  chave       CHAR(64)    NOT NULL PRIMARY KEY,
  endpoint    VARCHAR(30) NOT NULL,
  resposta    LONGTEXT    NOT NULL,
  criado_em   DATETIME    NOT NULL,
  expira_em   DATETIME    NOT NULL,
  KEY idx_expira (expira_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Uso da API por dia (controle da cota de 1.000 chamadas/dia)
CREATE TABLE IF NOT EXISTS uso_api (
  dia        DATE        NOT NULL,
  endpoint   VARCHAR(30) NOT NULL,
  chamadas   INT         NOT NULL DEFAULT 0,
  erros      INT         NOT NULL DEFAULT 0,
  PRIMARY KEY (dia, endpoint)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Histórico de pesquisas
CREATE TABLE IF NOT EXISTS historico (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  origem        VARCHAR(60)  NOT NULL,
  destino       VARCHAR(60)  NOT NULL,
  data_inicio   DATE         NOT NULL,
  data_fim      DATE         NOT NULL,
  data_volta_inicio DATE     NULL,
  data_volta_fim    DATE     NULL,
  cabine        VARCHAR(20)  NULL,
  passageiros   TINYINT      NOT NULL DEFAULT 1,
  resultados    INT          NOT NULL DEFAULT 0,
  menor_milhas  INT          NULL,
  do_cache      TINYINT(1)   NOT NULL DEFAULT 0,
  criado_em     DATETIME     NOT NULL,
  KEY idx_criado (criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rotas favoritas (atalho para pesquisas recorrentes)
CREATE TABLE IF NOT EXISTS favoritos (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  origem      VARCHAR(60)  NOT NULL,
  destino     VARCHAR(60)  NOT NULL,
  cabine      VARCHAR(20)  NULL,
  criado_em   DATETIME     NOT NULL,
  UNIQUE KEY uq_rota (origem, destino, cabine)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
