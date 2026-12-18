CREATE TABLE IF NOT EXISTS fin_config (
  id         TINYINT UNSIGNED PRIMARY KEY,
  multa      DECIMAL(4,2) NOT NULL DEFAULT 0,   -- % única
  juros_mes  DECIMAL(4,2) NOT NULL DEFAULT 0    -- % ao mês, proporcional aos dias
) ENGINE=InnoDB;
INSERT IGNORE INTO fin_config (id) VALUES (1);

ALTER TABLE fin_cobrancas
  ADD descricao    VARCHAR(120) NULL,
  ADD alterado_por INT UNSIGNED NULL,
  ADD alterado_em  DATETIME NULL;
