-- Migração 009 (receita médica dos medicamentos) — rode UMA vez no banco pylon (phpMyAdmin > SQL).
--  A receita (foto ou PDF) é obrigatória no cadastro de um medicamento novo, para a creche conferir a prescrição.
--  O arquivo fica em storage/receitas/ (FORA da pasta public): só abre pelo sistema, para quem pode ver o aluno.
--  Medicamentos cadastrados antes desta migração ficam sem receita e aparecem marcados como "Sem receita".
ALTER TABLE medicamentos
  ADD COLUMN receita_arquivo VARCHAR(80)  NULL AFTER observacoes,
  ADD COLUMN receita_nome    VARCHAR(150) NULL AFTER receita_arquivo,
  ADD COLUMN receita_em      DATETIME     NULL AFTER receita_nome,
  ADD COLUMN receita_por     INT UNSIGNED NULL AFTER receita_em,
  ADD CONSTRAINT fk_med_receita_por FOREIGN KEY (receita_por) REFERENCES usuarios(id);
