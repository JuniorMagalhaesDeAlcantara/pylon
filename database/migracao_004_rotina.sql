-- Migração 004 (Sprint 6) — rode UMA vez no banco pylon (phpMyAdmin > SQL).
-- As tabelas rotina_diaria, atividades e rotina_atividade já existem desde o schema inicial;
-- falta só o cadastro das atividades. Só insere se a tabela estiver vazia (pode rodar de novo sem duplicar).
-- Importe o arquivo como UTF-8 (os ícones são emojis).
INSERT INTO atividades (nome, icone)
SELECT x.nome, x.icone FROM (
  SELECT 'Pintura'   AS nome, '🎨' AS icone UNION ALL
  SELECT 'História',  '📚' UNION ALL
  SELECT 'Música',    '🎵' UNION ALL
  SELECT 'Recreação', '🏃'
) AS x
WHERE NOT EXISTS (SELECT 1 FROM atividades);
