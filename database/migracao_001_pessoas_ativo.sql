-- Migração 001 — rode UMA vez no banco pylon (phpMyAdmin > SQL).
-- Permite desativar uma pessoa (ex.: avó que perdeu a autorização) sem apagar
-- o histórico de movimentações, que aponta para esta linha.
ALTER TABLE pessoas
  ADD COLUMN ativo TINYINT(1) NOT NULL DEFAULT 1 AFTER qr_code_hash;
