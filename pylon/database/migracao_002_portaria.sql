-- Migração 002 (Sprint 4) — rode UMA vez no banco pylon (phpMyAdmin > SQL).
-- forcado/motivo: rastreiam a "saída sem entrada" liberada pelo admin.
-- idx_mov_data: acelera a chamada do dia (busca por intervalo de datas).
-- idx_notif_usuario_data: acelera a lista de notificações do responsável.
ALTER TABLE movimentacoes
  ADD COLUMN forcado TINYINT(1)   NOT NULL DEFAULT 0 AFTER tipo,
  ADD COLUMN motivo  VARCHAR(255) NULL AFTER forcado,
  ADD INDEX idx_mov_data (data_hora);

ALTER TABLE notificacoes
  ADD INDEX idx_notif_usuario_data (usuario_id, created_at);
