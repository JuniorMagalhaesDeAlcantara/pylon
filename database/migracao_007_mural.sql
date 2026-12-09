-- Migração 007 (Sprint 9: mural/feed + agenda) — rode UMA vez no banco pylon (phpMyAdmin > SQL).
--  feed_posts    : publicações (recado/foto, aviso da coordenação, evento). turma_id NULL = toda a creche.
--  feed_fotos    : até 4 fotos por publicação.
--  feed_curtidas : 1 curtida por usuário por publicação.
--  usuarios.feed_visto_id : última publicação que o usuário já viu (selo "novas" no menu).
<<<<<<< HEAD
CREATE TABLE feed_posts (
=======
<<<<<<< HEAD
CREATE TABLE feed_posts (
=======
<<<<<<< HEAD
CREATE TABLE feed_posts (
=======
CREATE TABLE IF NOT EXISTS feed_posts (
>>>>>>> 85515c8c373eae913fa2d9c2c1a4c4331336f14c
>>>>>>> 97805b77414bebb6bccd0c3bd7a219ecf39f8093
>>>>>>> d028e9cda7d8aad2384726761bc37767e3920793
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tipo       ENUM('post','aviso','evento') NOT NULL DEFAULT 'post',
  titulo     VARCHAR(150) NULL,
  texto      TEXT         NULL,
  turma_id   INT UNSIGNED NULL,
  autor_id   INT UNSIGNED NOT NULL,
  fixado     TINYINT(1)   NOT NULL DEFAULT 0,
  evento_em  DATETIME     NULL,
  evento_cat ENUM('reuniao','atividade','festa','feriado','institucional','aniversario') NULL,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_feed_turma (turma_id, id),
  INDEX idx_feed_evento (tipo, evento_em),
  CONSTRAINT fk_feed_turma FOREIGN KEY (turma_id) REFERENCES turmas(id),
  CONSTRAINT fk_feed_autor FOREIGN KEY (autor_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

<<<<<<< HEAD
CREATE TABLE feed_fotos (
=======
<<<<<<< HEAD
CREATE TABLE feed_fotos (
=======
<<<<<<< HEAD
CREATE TABLE feed_fotos (
=======
CREATE TABLE IF NOT EXISTS feed_fotos (
>>>>>>> 85515c8c373eae913fa2d9c2c1a4c4331336f14c
>>>>>>> 97805b77414bebb6bccd0c3bd7a219ecf39f8093
>>>>>>> d028e9cda7d8aad2384726761bc37767e3920793
  id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  post_id INT UNSIGNED NOT NULL,
  arquivo VARCHAR(80)  NOT NULL,
  ordem   TINYINT UNSIGNED NOT NULL DEFAULT 0,
  INDEX idx_ff_post (post_id),
  CONSTRAINT fk_ff_post FOREIGN KEY (post_id) REFERENCES feed_posts(id) ON DELETE CASCADE
) ENGINE=InnoDB;

<<<<<<< HEAD
CREATE TABLE feed_curtidas (
=======
<<<<<<< HEAD
CREATE TABLE feed_curtidas (
=======
<<<<<<< HEAD
CREATE TABLE feed_curtidas (
=======
CREATE TABLE IF NOT EXISTS feed_curtidas (
>>>>>>> 85515c8c373eae913fa2d9c2c1a4c4331336f14c
>>>>>>> 97805b77414bebb6bccd0c3bd7a219ecf39f8093
>>>>>>> d028e9cda7d8aad2384726761bc37767e3920793
  post_id    INT UNSIGNED NOT NULL,
  usuario_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (post_id, usuario_id),
  CONSTRAINT fk_fc_post    FOREIGN KEY (post_id)    REFERENCES feed_posts(id) ON DELETE CASCADE,
  CONSTRAINT fk_fc_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)   ON DELETE CASCADE
) ENGINE=InnoDB;

<<<<<<< HEAD
ALTER TABLE usuarios ADD COLUMN feed_visto_id INT UNSIGNED NOT NULL DEFAULT 0;
=======
<<<<<<< HEAD
ALTER TABLE usuarios ADD COLUMN feed_visto_id INT UNSIGNED NOT NULL DEFAULT 0;
=======
<<<<<<< HEAD
ALTER TABLE usuarios ADD COLUMN feed_visto_id INT UNSIGNED NOT NULL DEFAULT 0;
=======
-- (MariaDB/XAMPP aceita IF NOT EXISTS aqui)
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS feed_visto_id INT UNSIGNED NOT NULL DEFAULT 0;
>>>>>>> 85515c8c373eae913fa2d9c2c1a4c4331336f14c
>>>>>>> 97805b77414bebb6bccd0c3bd7a219ecf39f8093
>>>>>>> d028e9cda7d8aad2384726761bc37767e3920793
