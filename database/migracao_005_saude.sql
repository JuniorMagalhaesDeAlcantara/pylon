-- Migração 005 (Sprint 7: ocorrências e medicamentos) — rode UMA vez no banco pylon (phpMyAdmin > SQL).
-- As tabelas ocorrencias, medicamentos e medicamento_administracoes já existem desde o schema inicial.
--  1) notificacoes.tipo ganha 'medicamento' (aviso ao responsável quando o remédio é dado, ou não).
--  2) medicamento_administracoes.observacao: motivo quando o remédio NÃO foi administrado (ou nota da dose).
--  3) índices para o histórico e para a lista "medicamentos de hoje".
ALTER TABLE notificacoes
  MODIFY tipo ENUM('entrada','saida','rotina','sono','ocorrencia','medicamento','aviso') NOT NULL;

ALTER TABLE medicamento_administracoes
  ADD COLUMN observacao VARCHAR(255) NULL AFTER administrado,
  ADD INDEX idx_ma_med_data (medicamento_id, data_hora);

ALTER TABLE medicamentos
  ADD INDEX idx_med_aluno_ativo (aluno_id, ativo);
