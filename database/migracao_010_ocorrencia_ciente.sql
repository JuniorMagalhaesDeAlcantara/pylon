-- Migração 010 (fotos, ciente/assinatura e parecer nas ocorrências) — rode UMA vez no banco pylon (phpMyAdmin > SQL).
--  ocorrencia_fotos   : fotos opcionais (até 3), anexadas no registro da ocorrência.
--  ocorrencia_cientes : um ciente por ocorrência, pelo sistema ou em papel. Não é editado nem apagado.
--  Os arquivos ficam em storage/ocorrencias/ (FORA da pasta public). Guardar por no mínimo 5 anos.
--  Sem ON DELETE CASCADE de propósito: o banco recusa apagar uma ocorrência que tenha foto ou ciente.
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
