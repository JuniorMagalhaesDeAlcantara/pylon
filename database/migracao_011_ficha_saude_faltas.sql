-- Migração 011 (ficha de saúde e emergência + aviso de falta) — rode UMA vez no banco pylon (phpMyAdmin > SQL).
--
--  aluno_saude                 : ficha de saúde (1 por aluno). Sem linha = ficha ainda não preenchida.
--                                Professor só lê; admin e responsável preenchem.
--  aluno_contatos_emergencia   : até 3 contatos para ligar numa emergência (ordem = quem ligar primeiro).
--                                Não precisa ser pessoa cadastrada (vizinha, tia que não busca...).
--  avisos_falta                : o responsável avisa que a criança não vem (1 dia ou um período).
--                                Não muda a chamada: só aparece nela. Cancelar não apaga (cancelado_em).
--
--  O campo antigo alunos.observacoes continua existindo (agora "Observações gerais"). Ao abrir a ficha
--  de uma criança que tinha algo escrito lá, o sistema mostra o texto antigo para a creche passar para os campos certos.

CREATE TABLE aluno_saude (
  aluno_id           INT UNSIGNED NOT NULL PRIMARY KEY,
  alergias           TEXT         NULL,
  alergia_grave      TINYINT(1)   NOT NULL DEFAULT 0,   -- já teve reação grave / anafilaxia: alerta vermelho
  restricoes         TEXT         NULL,                 -- restrições alimentares
  cuidados           TEXT         NULL,                 -- condições e cuidados especiais (asma, convulsão...)
  plano_saude        VARCHAR(80)  NULL,
  plano_carteirinha  VARCHAR(40)  NULL,
  pediatra           VARCHAR(80)  NULL,
  pediatra_telefone  VARCHAR(20)  NULL,
  hospital           VARCHAR(120) NULL,                 -- hospital de preferência da família
  atualizado_por     INT UNSIGNED NULL,
  atualizado_em      DATETIME     NOT NULL,
  CONSTRAINT fk_as_aluno   FOREIGN KEY (aluno_id)       REFERENCES alunos(id) ON DELETE CASCADE,
  CONSTRAINT fk_as_usuario FOREIGN KEY (atualizado_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE aluno_contatos_emergencia (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  aluno_id    INT UNSIGNED NOT NULL,
  ordem       TINYINT UNSIGNED NOT NULL DEFAULT 1,
  nome        VARCHAR(120) NOT NULL,
  parentesco  VARCHAR(40)  NULL,
  telefone    VARCHAR(20)  NOT NULL,
  INDEX idx_ace_aluno (aluno_id, ordem),
  CONSTRAINT fk_ace_aluno FOREIGN KEY (aluno_id) REFERENCES alunos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE avisos_falta (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  aluno_id       INT UNSIGNED NOT NULL,
  dia_inicio     DATE         NOT NULL,
  dia_fim        DATE         NOT NULL,                  -- igual ao início = só um dia
  motivo         ENUM('doente','consulta','viagem','familia','outro') NOT NULL,
  mensagem       VARCHAR(255) NULL,                      -- ex.: "está com febre desde ontem"
  usuario_id     INT UNSIGNED NOT NULL,                  -- responsável que avisou
  criado_em      DATETIME     NOT NULL,
  cancelado_em   DATETIME     NULL,                      -- a criança acabou vindo / aviso por engano
  cancelado_por  INT UNSIGNED NULL,
  INDEX idx_af_aluno_dias (aluno_id, dia_inicio, dia_fim),
  INDEX idx_af_dias (dia_inicio, dia_fim),
  CONSTRAINT fk_af_aluno    FOREIGN KEY (aluno_id)      REFERENCES alunos(id),
  CONSTRAINT fk_af_usuario  FOREIGN KEY (usuario_id)    REFERENCES usuarios(id),
  CONSTRAINT fk_af_cancelou FOREIGN KEY (cancelado_por) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
