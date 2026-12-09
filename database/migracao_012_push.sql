-- Migração 012 (PWA + notificações push) — rode UMA vez no banco pylon (phpMyAdmin > SQL).
--  push_inscricoes     : um aparelho/navegador inscrito para receber push (1 usuário pode ter vários).
--                        endpoint = endereço do serviço de push (Google/Apple/Mozilla); p256dh/auth = chaves do aparelho.
--                        falhas   = envios seguidos que deram erro; a inscrição é apagada ao receber 404/410 do serviço.
--  notificacoes.push_em: quando o push dessa notificação saiu (NULL = ainda não enviado). Evita enviar duas vezes.
-- Pode rodar de novo sem erro.
CREATE TABLE IF NOT EXISTS push_inscricoes (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id    INT UNSIGNED  NOT NULL,
  endpoint      VARCHAR(500)  NOT NULL,
  endpoint_hash CHAR(64)      NOT NULL,          -- sha256(endpoint): chave única (endpoint é longo demais para UNIQUE)
  p256dh        VARCHAR(255)  NOT NULL,
  auth          VARCHAR(255)  NOT NULL,
  user_agent    VARCHAR(255)  NULL,
  falhas        TINYINT UNSIGNED NOT NULL DEFAULT 0,
  criado_em     DATETIME      NOT NULL,
  ultimo_envio  DATETIME      NULL,
  UNIQUE KEY uq_push_endpoint (endpoint_hash),
  INDEX idx_push_usuario (usuario_id),
  CONSTRAINT fk_push_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notificacoes' AND COLUMN_NAME = 'push_em');
SET @sql := IF(@existe = 0,
               'ALTER TABLE notificacoes ADD COLUMN push_em DATETIME NULL AFTER lida, ADD INDEX idx_notif_push (push_em, created_at)',
               'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Notificações que já existem não devem disparar push de uma vez: marca como "já enviadas".
UPDATE notificacoes SET push_em = created_at WHERE push_em IS NULL;
