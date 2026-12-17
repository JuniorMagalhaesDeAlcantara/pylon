-- Módulo financeiro (opcional por instituição: FINANCEIRO_ATIVO=1 no .env)
CREATE TABLE IF NOT EXISTS fin_planos (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome        VARCHAR(80)   NOT NULL,
  valor       DECIMAL(10,2) NOT NULL,
  ativo       TINYINT(1)    NOT NULL DEFAULT 1,
  created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS fin_contratos (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  aluno_id       INT UNSIGNED  NOT NULL,
  pessoa_id      INT UNSIGNED  NOT NULL,           -- responsável financeiro
  plano_id       INT UNSIGNED  NOT NULL,
  desconto       DECIMAL(10,2) NOT NULL DEFAULT 0,
  dia_vencimento TINYINT UNSIGNED NOT NULL,
  inicio         DATE          NOT NULL,
  fim            DATE          NULL,
  FOREIGN KEY (aluno_id)  REFERENCES alunos(id),
  FOREIGN KEY (pessoa_id) REFERENCES pessoas(id),
  FOREIGN KEY (plano_id)  REFERENCES fin_planos(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS fin_cobrancas (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  contrato_id  INT UNSIGNED  NOT NULL,
  competencia  CHAR(7)       NOT NULL,             -- AAAA-MM
  tipo         VARCHAR(20)   NOT NULL DEFAULT 'mensalidade',
  valor        DECIMAL(10,2) NOT NULL,
  vencimento   DATE          NOT NULL,
  status       ENUM('aberta','paga','cancelada') NOT NULL DEFAULT 'aberta',
  gateway_id   VARCHAR(80)   NULL,
  UNIQUE KEY uq_cobranca (contrato_id, competencia, tipo),
  FOREIGN KEY (contrato_id) REFERENCES fin_contratos(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS fin_pagamentos (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cobranca_id  INT UNSIGNED  NOT NULL,
  valor        DECIMAL(10,2) NOT NULL,
  pago_em      DATE          NOT NULL,
  forma        VARCHAR(20)   NOT NULL,
  usuario_id   INT UNSIGNED  NULL,                 -- NULL = baixa automática
  created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (cobranca_id) REFERENCES fin_cobrancas(id),
  FOREIGN KEY (usuario_id)  REFERENCES usuarios(id)
) ENGINE=InnoDB;
