-- Rode UMA vez no banco pylon (phpMyAdmin > SQL), ANTES de subir os arquivos.
ALTER TABLE chamada_ajustes ADD COLUMN saida_em DATETIME NULL AFTER status;
