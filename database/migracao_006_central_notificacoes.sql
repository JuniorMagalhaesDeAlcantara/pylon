-- Migração 006 (Sprint 8: central de notificações) — rode UMA vez no banco pylon (phpMyAdmin > SQL).
--  1) notificacoes.link: destino ao tocar no aviso (ex.: "ocorrencias/12"). Vazio = perfil do aluno.
--  2) notificacao_silenciadas: tipos que o usuário NÃO quer receber (só entrada, saída, alimentação e sono).
--     Ocorrência e medicamento nunca são silenciáveis. Sem linha = recebe (padrão).
--  3) índice para o filtro por filho.
ALTER TABLE notificacoes
  ADD COLUMN link VARCHAR(120) NULL AFTER mensagem,
  ADD INDEX idx_notif_usuario_aluno (usuario_id, aluno_id, created_at);

CREATE TABLE notificacao_silenciadas (
  usuario_id INT UNSIGNED NOT NULL,
  tipo       ENUM('entrada','saida','rotina','sono') NOT NULL,
  PRIMARY KEY (usuario_id, tipo),
  CONSTRAINT fk_ns_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;
