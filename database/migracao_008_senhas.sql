-- Migração 008 (senhas) — rode UMA vez no banco pylon (phpMyAdmin > SQL).
--  1) usuarios.trocar_senha: 1 = no próximo login a pessoa é obrigada a criar uma senha nova.
--     Liga sozinho quando o admin cria o acesso ou define uma senha nova pela tela de Acessos.
--     Contas que já existem ficam com 0 (não são forçadas).
--  2) senha_resets: links de "Esqueci minha senha". Guarda só o HASH do token (o link em si
--     só existe no e-mail). Vale 1 hora e 1 uso.
ALTER TABLE usuarios ADD COLUMN trocar_senha TINYINT(1) NOT NULL DEFAULT 0 AFTER senha_hash;

CREATE TABLE senha_resets (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id  INT UNSIGNED NOT NULL,
  token_hash  CHAR(64)     NOT NULL,
  expira_em   DATETIME     NOT NULL,
  usado_em    DATETIME     NULL,
  ip          VARCHAR(45)  NULL,
  created_at  DATETIME     NOT NULL,
  UNIQUE KEY uq_sr_token (token_hash),
  INDEX idx_sr_usuario (usuario_id, created_at),
  CONSTRAINT fk_sr_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;
