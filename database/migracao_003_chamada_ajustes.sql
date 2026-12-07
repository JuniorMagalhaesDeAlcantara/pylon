-- Migração 003 (Sprint 5) — rode UMA vez no banco pylon (phpMyAdmin > SQL).
-- Ajuste manual da chamada pelo professor/admin (1 por aluno/dia).
CREATE TABLE chamada_ajustes (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  aluno_id       INT UNSIGNED NOT NULL,
  dia            DATE         NOT NULL,
  status         ENUM('presente','ausente') NOT NULL,   -- correção manual da chamada automática
  motivo         VARCHAR(255) NULL,
  usuario_id     INT UNSIGNED NULL,                      -- quem ajustou (professor/admin)
  registrado_em  DATETIME     NOT NULL,                  -- hora do ajuste (gerada pelo PHP)
  CONSTRAINT fk_caj_aluno   FOREIGN KEY (aluno_id)   REFERENCES alunos(id),
  CONSTRAINT fk_caj_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
  UNIQUE KEY uk_caj_aluno_dia (aluno_id, dia),
  INDEX idx_caj_dia (dia)
) ENGINE=InnoDB;
