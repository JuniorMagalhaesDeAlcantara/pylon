<?php
declare(strict_types=1);

/**
 * Ocorrências (Sprint 7): algo fora da rotina (febre, queda...). Só se registra no dia, de quem está
 * na creche. O registro não é editado nem apagado: é histórico de saúde/segurança da criança.
 * A hora vem do PHP (America/Sao_Paulo), nunca do MySQL.
 */
class Ocorrencia
{
    /** valor do ENUM => [rótulo, ícone] */
    public const TIPOS = [
        'febre'           => ['Febre', '🌡️'],
        'queda'           => ['Queda', '🤕'],
        'machucado'       => ['Machucado', '🩹'],
        'mal_estar'       => ['Mal-estar', '🤢'],
        'choro_excessivo' => ['Choro excessivo', '😢'],
        'comportamento'   => ['Comportamento', '⚠️'],
        'outro'           => ['Outro', '📝'],
    ];

    public const MAX_OBS = 1000;
    public const TEMP_MIN = 34.0;
    public const TEMP_MAX = 42.0;

    /** "38,1" ou "38.1" -> 38.1; vazio -> null; inválido -> InvalidArgumentException. */
    public static function lerTemperatura(string $txt): ?float
    {
        $txt = str_replace(',', '.', trim($txt));
        if ($txt === '') {
            return null;
        }
        if (!preg_match('/^\d{2}(\.\d)?$/', $txt)) {
            throw new InvalidArgumentException('Informe a temperatura assim: 38,1');
        }
        $t = (float) $txt;
        if ($t < self::TEMP_MIN || $t > self::TEMP_MAX) {
            throw new InvalidArgumentException('A temperatura deve ficar entre 34 e 42 °C.');
        }
        return $t;
    }

    public static function fmtTemperatura(?string $t): string
    {
        return $t === null || $t === '' ? '' : number_format((float) $t, 1, ',', '') . ' °C';
    }

    public static function criar(int $alunoId, string $tipo, ?float $temperatura, string $observacao, int $professorId): int
    {
        $pdo = Database::pdo();
        $pdo->prepare(
            'INSERT INTO ocorrencias (aluno_id, tipo, temperatura, observacao, professor_id, data_hora)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$alunoId, $tipo, $temperatura, $observacao, $professorId, date('Y-m-d H:i:s')]);
        return (int) $pdo->lastInsertId();
    }

    public static function buscar(int $id): ?array
    {
        $st = Database::pdo()->prepare(
            'SELECT o.*, a.nome AS aluno, a.foto, a.turma_id, t.nome AS turma, u.nome AS professor
               FROM ocorrencias o
               JOIN alunos a ON a.id = o.aluno_id
               JOIN turmas t ON t.id = a.turma_id
               JOIN usuarios u ON u.id = o.professor_id
              WHERE o.id = ?'
        );
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    /**
     * Ocorrências dos últimos $dias dias, mais recentes primeiro.
     * @param int[] $alunoIds já filtrados por AccessControl
     */
    public static function listar(array $alunoIds, int $dias = 30, int $turmaId = 0, int $limite = 100): array
    {
        if (!$alunoIds) {
            return [];
        }
        $desde = date('Y-m-d 00:00:00', strtotime('-' . max(0, $dias - 1) . ' days'));
        $sql = 'SELECT o.id, o.aluno_id, o.tipo, o.temperatura, o.observacao, o.data_hora,
                       a.nome AS aluno, a.foto, t.nome AS turma, u.nome AS professor
                  FROM ocorrencias o
                  JOIN alunos a ON a.id = o.aluno_id
                  JOIN turmas t ON t.id = a.turma_id
                  JOIN usuarios u ON u.id = o.professor_id
                 WHERE o.aluno_id IN (' . Database::placeholders($alunoIds) . ') AND o.data_hora >= ?';
        $args = [...array_values($alunoIds), $desde];
        if ($turmaId > 0) {
            $sql .= ' AND a.turma_id = ?';
            $args[] = $turmaId;
        }
        $sql .= ' ORDER BY o.data_hora DESC, o.id DESC LIMIT ' . max(1, $limite);
        $st = Database::pdo()->prepare($sql);
        $st->execute($args);
        return $st->fetchAll();
    }

    /** Ocorrências de um aluno num dia (perfil do aluno). */
    public static function doDia(int $alunoId, string $dia): array
    {
        [$ini, $fim] = Movimentacao::limitesDoDia($dia);
        $st = Database::pdo()->prepare(
            'SELECT o.id, o.tipo, o.temperatura, o.observacao, o.data_hora, u.nome AS professor
               FROM ocorrencias o JOIN usuarios u ON u.id = o.professor_id
              WHERE o.aluno_id = ? AND o.data_hora >= ? AND o.data_hora < ?
              ORDER BY o.data_hora, o.id'
        );
        $st->execute([$alunoId, $ini, $fim]);
        return $st->fetchAll();
    }

    /** @param int[] $alunoIds */
    public static function contarDoDia(array $alunoIds, string $dia): int
    {
        if (!$alunoIds) {
            return 0;
        }
        [$ini, $fim] = Movimentacao::limitesDoDia($dia);
        $st = Database::pdo()->prepare(
            'SELECT COUNT(*) FROM ocorrencias WHERE data_hora >= ? AND data_hora < ? AND aluno_id IN (' . Database::placeholders($alunoIds) . ')'
        );
        $st->execute([$ini, $fim, ...array_values($alunoIds)]);
        return (int) $st->fetchColumn();
    }

    /** Texto do aviso ao responsável (sem a observação: o detalhe fica dentro do Pylon). */
    public static function mensagemAviso(string $tipo, string $nomeAluno, ?float $temperatura): string
    {
        $nome = primeiro_nome($nomeAluno);
        $frase = match ($tipo) {
            'febre'           => "$nome apresentou febre" . ($temperatura !== null ? ' (' . number_format($temperatura, 1, ',', '') . ' °C)' : ''),
            'queda'           => "$nome sofreu uma queda",
            'machucado'       => "$nome se machucou",
            'mal_estar'       => "$nome está com mal-estar",
            'choro_excessivo' => "$nome está com choro excessivo",
            'comportamento'   => "Houve uma ocorrência de comportamento com $nome",
            default           => "Houve uma ocorrência com $nome",
        };
        return $frase . '. Verifique as informações no Pylon.';
    }
}
