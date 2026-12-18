-- ============================================================
-- PYLON — Schema MySQL
-- Sistema de gestão para creche (Estrela Cadente)
-- Compatível com HostGator (MySQL 5.7+/8.0, InnoDB, utf8mb4)
--
-- SCHEMA COMPLETO = base + migrações 001 a 012.
-- Banco NOVO: importe só este arquivo (não rode nenhuma migração).
-- Banco EXISTENTE: rode só as migrações que faltam, em ordem
--   (database/migracao_NNN_*.sql). Não rode este arquivo por cima.
-- ============================================================

CREATE DATABASE IF NOT EXISTS pylon
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pylon;

SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- 1. USUÁRIOS (login no sistema — admin, professor, responsável)
-- ------------------------------------------------------------
CREATE TABLE usuarios (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome          VARCHAR(120)  NOT NULL,
  email         VARCHAR(150)  NOT NULL UNIQUE,
  senha_hash    VARCHAR(255)  NOT NULL,
  trocar_senha  TINYINT(1)    NOT NULL DEFAULT 0,   -- 1 = obrigado a trocar no próximo login
  tipo          ENUM('admin','professor','responsavel') NOT NULL,
  telefone      VARCHAR(20)   NULL,
  foto          VARCHAR(255)  NULL,
  ativo         TINYINT(1)    NOT NULL DEFAULT 1,
  ultimo_login  DATETIME      NULL,
  feed_visto_id INT UNSIGNED  NOT NULL DEFAULT 0,   -- última publicação do mural que a pessoa já viu (selo "novas")  [mig. 007]
  created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_usuarios_tipo (tipo)
) ENGINE=InnoDB;

-- Links de "Esqueci minha senha" (só o hash do token; 1 hora, 1 uso)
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

-- ------------------------------------------------------------
-- 2. TURMAS
-- ------------------------------------------------------------
CREATE TABLE turmas (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome        VARCHAR(60)  NOT NULL,      -- ex: "Maternal II"
  turno       ENUM('manha','tarde','integral') NOT NULL DEFAULT 'integral',
  ativo       TINYINT(1)   NOT NULL DEFAULT 1,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Vínculo professor <-> turma (N:N — um professor pode ter mais de uma turma)
CREATE TABLE professor_turma (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id    INT UNSIGNED NOT NULL,
  turma_id      INT UNSIGNED NOT NULL,
  UNIQUE KEY uq_professor_turma (usuario_id, turma_id),
  CONSTRAINT fk_pt_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  CONSTRAINT fk_pt_turma   FOREIGN KEY (turma_id)   REFERENCES turmas(id)   ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 3. ALUNOS
-- ------------------------------------------------------------
CREATE TABLE alunos (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome            VARCHAR(120) NOT NULL,
  data_nascimento DATE         NOT NULL,
  turma_id        INT UNSIGNED NOT NULL,
  foto            VARCHAR(255) NULL,
  observacoes     TEXT         NULL,
  ativo           TINYINT(1)   NOT NULL DEFAULT 1,
  created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_aluno_turma FOREIGN KEY (turma_id) REFERENCES turmas(id),
  INDEX idx_alunos_turma (turma_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 3b. FICHA DE SAÚDE E EMERGÊNCIA + AVISO DE FALTA (migração 011)
-- ------------------------------------------------------------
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
) ENGINE=InnoDB;

CREATE TABLE aluno_contatos_emergencia (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  aluno_id    INT UNSIGNED NOT NULL,
  ordem       TINYINT UNSIGNED NOT NULL DEFAULT 1,
  nome        VARCHAR(120) NOT NULL,
  parentesco  VARCHAR(40)  NULL,
  telefone    VARCHAR(20)  NOT NULL,
  INDEX idx_ace_aluno (aluno_id, ordem),
  CONSTRAINT fk_ace_aluno FOREIGN KEY (aluno_id) REFERENCES alunos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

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
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 4. PESSOAS (responsáveis e demais autorizados a buscar)
--    Nem toda pessoa tem login: pai/mãe geralmente tem
--    (usuario_id preenchido), avó "sem acesso" fica com usuario_id NULL.
-- ------------------------------------------------------------
CREATE TABLE pessoas (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id    INT UNSIGNED NULL,        -- NULL = não acessa o sistema, só é autorizado a buscar
  nome          VARCHAR(120) NOT NULL,
  parentesco    VARCHAR(40)  NULL,        -- Pai, Mãe, Avó, etc.
  telefone      VARCHAR(20)  NULL,
  documento     VARCHAR(30)  NULL,
  qr_code_hash  VARCHAR(64)  NULL UNIQUE, -- token do QR Code de identificação
  ativo         TINYINT(1)   NOT NULL DEFAULT 1, -- 0 = autorização revogada (QR deixa de valer)
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pessoa_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Vínculo aluno <-> pessoa (N:N).
-- is_responsavel = responsável legal (aparece no perfil do aluno como responsável)
-- pode_buscar     = autorizado a retirar a criança (todo responsável pode_buscar,
--                    mas nem todo autorizado a buscar é responsável — ex: avó)
CREATE TABLE aluno_pessoa (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  aluno_id       INT UNSIGNED NOT NULL,
  pessoa_id      INT UNSIGNED NOT NULL,
  is_responsavel TINYINT(1)   NOT NULL DEFAULT 0,
  pode_buscar    TINYINT(1)   NOT NULL DEFAULT 1,
  UNIQUE KEY uq_aluno_pessoa (aluno_id, pessoa_id),
  CONSTRAINT fk_ap_aluno  FOREIGN KEY (aluno_id)  REFERENCES alunos(id)  ON DELETE CASCADE,
  CONSTRAINT fk_ap_pessoa FOREIGN KEY (pessoa_id) REFERENCES pessoas(id) ON DELETE CASCADE,
  INDEX idx_ap_pessoa (pessoa_id),
  INDEX idx_ap_aluno (aluno_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 5. MOVIMENTAÇÕES (entrada / saída via QR Code)
-- ------------------------------------------------------------
CREATE TABLE movimentacoes (
  id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  aluno_id             INT UNSIGNED NOT NULL,
  pessoa_id            INT UNSIGNED NOT NULL,   -- quem buscou/trouxe
  tipo                 ENUM('entrada','saida') NOT NULL,
  forcado              TINYINT(1)   NOT NULL DEFAULT 0,  -- 1 = saída sem entrada liberada pelo admin
  motivo               VARCHAR(255) NULL,
  data_hora            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  usuario_registro_id  INT UNSIGNED NULL,       -- quem operou o registro (recepção/admin)
  dispositivo          VARCHAR(80)  NULL,
  CONSTRAINT fk_mov_aluno   FOREIGN KEY (aluno_id)  REFERENCES alunos(id),
  CONSTRAINT fk_mov_pessoa  FOREIGN KEY (pessoa_id) REFERENCES pessoas(id),
  CONSTRAINT fk_mov_usuario FOREIGN KEY (usuario_registro_id) REFERENCES usuarios(id),
  INDEX idx_mov_aluno_data (aluno_id, data_hora),
  INDEX idx_mov_data (data_hora)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 5b. AJUSTES DA CHAMADA (Sprint 5)
-- ------------------------------------------------------------
CREATE TABLE chamada_ajustes (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  aluno_id       INT UNSIGNED NOT NULL,
  dia            DATE         NOT NULL,
  status         ENUM('presente','ausente') NOT NULL,   -- correção manual da chamada automática
  motivo         VARCHAR(255) NULL,
  usuario_id     INT UNSIGNED NULL,                      -- quem ajustou (professor/admin)
  saida_em       DATETIME     NULL,
  registrado_em  DATETIME     NOT NULL,                  -- hora do ajuste (gerada pelo PHP)
  CONSTRAINT fk_caj_aluno   FOREIGN KEY (aluno_id)   REFERENCES alunos(id),
  CONSTRAINT fk_caj_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
  UNIQUE KEY uk_caj_aluno_dia (aluno_id, dia),
  INDEX idx_caj_dia (dia)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 6. ROTINA DIÁRIA
-- ------------------------------------------------------------
CREATE TABLE rotina_diaria (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  aluno_id      INT UNSIGNED NOT NULL,
  data          DATE         NOT NULL,
  alimentacao   ENUM('comeu_bem','comeu_pouco','nao_comeu') NULL,
  sono_status   ENUM('dormiu','nao_dormiu') NULL,
  sono_inicio   TIME         NULL,
  sono_fim      TIME         NULL,
  humor         ENUM('tranquila','chorosa','sonolenta','irritada') NULL,
  hidratacao    ENUM('normal','pouca') NULL,
  higiene       ENUM('normal','troca_realizada') NULL,
  professor_id  INT UNSIGNED NOT NULL,
  observacoes   TEXT         NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_rotina_aluno_dia (aluno_id, data),
  CONSTRAINT fk_rot_aluno     FOREIGN KEY (aluno_id)     REFERENCES alunos(id),
  CONSTRAINT fk_rot_professor FOREIGN KEY (professor_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE atividades (
  id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome   VARCHAR(60) NOT NULL,   -- Pintura, História, Música, Recreação...
  icone  VARCHAR(10) NULL
) ENGINE=InnoDB;

INSERT INTO atividades (nome, icone) VALUES
  ('Pintura', '🎨'), ('História', '📚'), ('Música', '🎵'), ('Recreação', '🏃');

CREATE TABLE rotina_atividade (
  rotina_id    INT UNSIGNED NOT NULL,
  atividade_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (rotina_id, atividade_id),
  CONSTRAINT fk_ra_rotina    FOREIGN KEY (rotina_id)    REFERENCES rotina_diaria(id) ON DELETE CASCADE,
  CONSTRAINT fk_ra_atividade FOREIGN KEY (atividade_id) REFERENCES atividades(id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 7. OCORRÊNCIAS
-- ------------------------------------------------------------
CREATE TABLE ocorrencias (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  aluno_id      INT UNSIGNED NOT NULL,
  tipo          ENUM('febre','queda','machucado','mal_estar','choro_excessivo','comportamento','outro') NOT NULL,
  temperatura   DECIMAL(3,1) NULL,       -- ex: 38.1
  observacao    TEXT         NOT NULL,
  professor_id  INT UNSIGNED NOT NULL,
  data_hora     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_oc_aluno     FOREIGN KEY (aluno_id)     REFERENCES alunos(id),
  CONSTRAINT fk_oc_professor FOREIGN KEY (professor_id) REFERENCES usuarios(id),
  INDEX idx_oc_aluno_data (aluno_id, data_hora)
) ENGINE=InnoDB;

-- Fotos (opcionais) e ciente do responsável. Arquivos em storage/ocorrencias/.
CREATE TABLE ocorrencia_fotos (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ocorrencia_id  INT UNSIGNED NOT NULL,
  arquivo        VARCHAR(80)  NOT NULL,
  INDEX idx_of_oc (ocorrencia_id),
  CONSTRAINT fk_of_oc FOREIGN KEY (ocorrencia_id) REFERENCES ocorrencias(id)
) ENGINE=InnoDB;

CREATE TABLE ocorrencia_cientes (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ocorrencia_id      INT UNSIGNED NOT NULL,
  origem             ENUM('sistema','papel') NOT NULL,
  usuario_id         INT UNSIGNED NULL,       -- responsável que deu o ciente pelo sistema (NULL no papel)
  nome               VARCHAR(120) NOT NULL,   -- nome de quem assinou, como era no dia
  parecer            TEXT         NULL,
  assinatura_arquivo VARCHAR(80)  NULL,       -- desenho da assinatura na tela (PNG)
  anexo_arquivo      VARCHAR(80)  NULL,       -- foto/PDF do papel assinado
  assinado_em        DATETIME     NOT NULL,   -- sistema: data e hora; papel: data escrita no papel (00:00)
  registrado_por     INT UNSIGNED NOT NULL,
  registrado_em      DATETIME     NOT NULL,
  ip                 VARCHAR(45)  NULL,
  UNIQUE KEY uq_ocic_usuario (ocorrencia_id, usuario_id),
  CONSTRAINT fk_ocic_oc      FOREIGN KEY (ocorrencia_id)  REFERENCES ocorrencias(id),
  CONSTRAINT fk_ocic_usuario FOREIGN KEY (usuario_id)     REFERENCES usuarios(id),
  CONSTRAINT fk_ocic_por     FOREIGN KEY (registrado_por) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 8. MEDICAMENTOS
-- ------------------------------------------------------------
CREATE TABLE medicamentos (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  aluno_id          INT UNSIGNED NOT NULL,
  nome              VARCHAR(120) NOT NULL,
  dosagem           VARCHAR(60)  NULL,
  horario_previsto  TIME         NULL,
  observacoes       TEXT         NULL,
  receita_arquivo   VARCHAR(80)  NULL,     -- receita médica (foto/PDF) em storage/receitas/
  receita_nome      VARCHAR(150) NULL,     -- nome original do arquivo
  receita_em        DATETIME     NULL,
  receita_por       INT UNSIGNED NULL,
  ativo             TINYINT(1)   NOT NULL DEFAULT 1,
  created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_med_aluno FOREIGN KEY (aluno_id) REFERENCES alunos(id),
  CONSTRAINT fk_med_receita_por FOREIGN KEY (receita_por) REFERENCES usuarios(id),
  INDEX idx_med_aluno_ativo (aluno_id, ativo)
) ENGINE=InnoDB;

CREATE TABLE medicamento_administracoes (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  medicamento_id    INT UNSIGNED NOT NULL,
  administrado_por  INT UNSIGNED NOT NULL,
  data_hora         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  administrado      TINYINT(1)   NOT NULL DEFAULT 1,
  observacao        VARCHAR(255) NULL,     -- Sprint 7: motivo quando NÃO foi administrado
  INDEX idx_ma_med_data (medicamento_id, data_hora),
  CONSTRAINT fk_ma_medicamento FOREIGN KEY (medicamento_id)   REFERENCES medicamentos(id) ON DELETE CASCADE,
  CONSTRAINT fk_ma_usuario     FOREIGN KEY (administrado_por) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 9. MURAL / FEED + AGENDA  [mig. 007]
--    feed_posts: recado/foto, aviso da coordenação ou evento. turma_id NULL = toda a creche.
-- ------------------------------------------------------------
CREATE TABLE feed_posts (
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

CREATE TABLE feed_fotos (
  id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  post_id INT UNSIGNED NOT NULL,
  arquivo VARCHAR(80)  NOT NULL,
  ordem   TINYINT UNSIGNED NOT NULL DEFAULT 0,
  INDEX idx_ff_post (post_id),
  CONSTRAINT fk_ff_post FOREIGN KEY (post_id) REFERENCES feed_posts(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE feed_curtidas (
  post_id    INT UNSIGNED NOT NULL,
  usuario_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (post_id, usuario_id),
  CONSTRAINT fk_fc_post    FOREIGN KEY (post_id)    REFERENCES feed_posts(id) ON DELETE CASCADE,
  CONSTRAINT fk_fc_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)   ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 9b. LEGADO — `avisos` foi substituída por feed_posts (mig. 007) e nenhum código a usa mais.
--     Mantida só para bancos antigos continuarem iguais ao schema.
-- ------------------------------------------------------------
CREATE TABLE avisos (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titulo           VARCHAR(150) NOT NULL,
  mensagem         TEXT         NOT NULL,
  turma_id         INT UNSIGNED NULL,     -- NULL = toda a creche
  autor_id         INT UNSIGNED NOT NULL,
  data_publicacao  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_aviso_turma FOREIGN KEY (turma_id) REFERENCES turmas(id),
  CONSTRAINT fk_aviso_autor FOREIGN KEY (autor_id) REFERENCES usuarios(id),
  INDEX idx_avisos_turma (turma_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 10. NOTIFICAÇÕES (feed pessoal, ex: para o responsável)
-- ------------------------------------------------------------
CREATE TABLE notificacoes (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id   INT UNSIGNED NOT NULL,     -- destinatário
  aluno_id     INT UNSIGNED NULL,         -- contexto, quando aplicável
  tipo         ENUM('entrada','saida','rotina','sono','ocorrencia','medicamento','aviso') NOT NULL,
  titulo       VARCHAR(150) NOT NULL,
  mensagem     VARCHAR(255) NOT NULL,
  link         VARCHAR(120) NULL,         -- destino ao tocar (ex.: 'ocorrencias/12'); NULL = perfil do aluno
  lida         TINYINT(1)   NOT NULL DEFAULT 0,
  push_em      DATETIME     NULL,         -- quando o push desta notificação saiu (NULL = ainda não enviado)  [mig. 012]
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notif_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  CONSTRAINT fk_notif_aluno   FOREIGN KEY (aluno_id)   REFERENCES alunos(id),
  INDEX idx_notif_usuario_lida (usuario_id, lida),
  INDEX idx_notif_usuario_data (usuario_id, created_at),
  INDEX idx_notif_usuario_aluno (usuario_id, aluno_id, created_at),
  INDEX idx_notif_push (push_em, created_at)
) ENGINE=InnoDB;

-- Tipos que o usuário escolheu NÃO receber (sem linha = recebe). Ocorrência/medicamento não entram aqui.
CREATE TABLE notificacao_silenciadas (
  usuario_id INT UNSIGNED NOT NULL,
  tipo       ENUM('entrada','saida','rotina','sono') NOT NULL,
  PRIMARY KEY (usuario_id, tipo),
  CONSTRAINT fk_ns_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Aparelhos inscritos para receber push (PWA). 1 usuário pode ter vários aparelhos.  [mig. 012]
CREATE TABLE push_inscricoes (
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
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 11. CALENDÁRIO — LEGADO: a agenda hoje sai de feed_posts (tipo 'evento'). Nenhum código usa esta tabela.
-- ------------------------------------------------------------
CREATE TABLE eventos_calendario (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titulo      VARCHAR(150) NOT NULL,
  tipo        ENUM('reuniao','atividade','festa','feriado','institucional','aniversario') NOT NULL,
  data_inicio DATETIME     NOT NULL,
  data_fim    DATETIME     NULL,
  turma_id    INT UNSIGNED NULL,          -- NULL = toda a creche
  descricao   TEXT         NULL,
  CONSTRAINT fk_evento_turma FOREIGN KEY (turma_id) REFERENCES turmas(id)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- CONTROLE DE ACESSO (aplicado na camada PHP, não no banco)
-- MySQL não tem row-level security — todo filtro abaixo precisa
-- estar SEMPRE presente nas queries dos controllers/models.
-- ============================================================
--
-- PROFESSOR (usuarios.tipo = 'professor'):
--   turmas do professor:
--     SELECT turma_id FROM professor_turma WHERE usuario_id = :uid
--   alunos visíveis:
--     SELECT * FROM alunos WHERE turma_id IN (
--       SELECT turma_id FROM professor_turma WHERE usuario_id = :uid
--     )
--   -> aplicar esse mesmo filtro (via turma_id do aluno) em
--      rotina_diaria, ocorrencias e movimentacoes.
--
-- RESPONSÁVEL (usuarios.tipo = 'responsavel'):
--   pessoa vinculada ao usuário logado:
--     SELECT id FROM pessoas WHERE usuario_id = :uid
--   alunos visíveis (só os filhos):
--     SELECT a.* FROM alunos a
--     JOIN aluno_pessoa ap ON ap.aluno_id = a.id
--     JOIN pessoas p ON p.id = ap.pessoa_id
--     WHERE p.usuario_id = :uid AND ap.is_responsavel = 1
--   -> mesmo filtro (aluno_id IN (...)) em rotina_diaria,
--      ocorrencias, movimentacoes e notificacoes.
--
-- Recomendação: criar um helper único no PHP, ex.
--   AccessControl::alunosPermitidos($usuario)
-- que devolve o array de aluno_id permitido para o usuário
-- logado, e usar SEMPRE esse array como filtro (WHERE aluno_id
-- IN (...)) em qualquer query que toque dado de aluno — nunca
-- confiar em aluno_id vindo direto do request sem checar contra
-- essa lista.
-- ============================================================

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

ALTER TABLE fin_cobrancas
  ADD cancelado_por INT UNSIGNED NULL,
  ADD cancelado_em  DATETIME NULL;
ALTER TABLE fin_pagamentos
  ADD estornado_por INT UNSIGNED NULL,
  ADD estornado_em  DATETIME NULL;

ALTER TABLE fin_cobrancas ADD gateway_url VARCHAR(255) NULL;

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
