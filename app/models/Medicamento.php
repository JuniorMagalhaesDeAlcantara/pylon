<?php
declare(strict_types=1);

/**
 * Medicamentos (Sprint 7): cadastro por aluno + registro de cada administração (com histórico).
 *
 * - "ativo = 0" encerra o tratamento sem apagar o histórico.
 * - Cada administração é uma linha: administrado = 1 (foi dado) ou 0 (NÃO foi dado, com motivo).
 * - Horas vêm do PHP (America/Sao_Paulo). Um toque duplicado (mesmo remédio e mesmo resultado
 *   em menos de 5 min) é recusado, para o responsável não receber dois avisos iguais.
 */
class Medicamento
{
    private const JANELA_DUPLICADO_SEG = 300;

    public static function doAluno(int $alunoId, bool $soAtivos = true): array
    {
        $st = Database::pdo()->prepare(
            'SELECT id, aluno_id, nome, dosagem, horario_previsto, observacoes, receita_arquivo, ativo FROM medicamentos
              WHERE aluno_id = ?' . ($soAtivos ? ' AND ativo = 1' : '') . '
              ORDER BY ativo DESC, horario_previsto IS NULL, horario_previsto, nome'
        );
        $st->execute([$alunoId]);
        return array_map([self::class, 'normalizar'], $st->fetchAll());
    }

    public static function buscar(int $id): ?array
    {
        $st = Database::pdo()->prepare(
            'SELECT m.*, a.nome AS aluno, a.ativo AS aluno_ativo, a.turma_id, ur.nome AS receita_por_nome
               FROM medicamentos m JOIN alunos a ON a.id = m.aluno_id
               LEFT JOIN usuarios ur ON ur.id = m.receita_por
              WHERE m.id = ?'
        );
        $st->execute([$id]);
        $m = $st->fetch();
        return $m ? self::normalizar($m) : null;
    }

    public static function salvar(?int $id, int $alunoId, string $nome, ?string $dosagem, ?string $horario, ?string $obs): int
    {
        $pdo = Database::pdo();
        $horario = $horario !== null && $horario !== '' ? $horario . ':00' : null;
        if ($id === null) {
            $pdo->prepare('INSERT INTO medicamentos (aluno_id, nome, dosagem, horario_previsto, observacoes) VALUES (?, ?, ?, ?, ?)')
                ->execute([$alunoId, $nome, $dosagem, $horario, $obs]);
            return (int) $pdo->lastInsertId();
        }
        $pdo->prepare('UPDATE medicamentos SET nome = ?, dosagem = ?, horario_previsto = ?, observacoes = ? WHERE id = ?')
            ->execute([$nome, $dosagem, $horario, $obs, $id]);
        return $id;
    }

    /** Grava a receita (nova ou substituta) e devolve o arquivo anterior, para o controller apagar. */
    public static function definirReceita(int $id, string $arquivo, string $nome, int $usuarioId): ?string
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare('SELECT receita_arquivo FROM medicamentos WHERE id = ?');
        $st->execute([$id]);
        $anterior = $st->fetchColumn() ?: null;
        $pdo->prepare('UPDATE medicamentos SET receita_arquivo = ?, receita_nome = ?, receita_em = ?, receita_por = ? WHERE id = ?')
            ->execute([$arquivo, $nome, date('Y-m-d H:i:s'), $usuarioId, $id]);
        return $anterior;
    }

    public static function setAtivo(int $id, bool $ativo): void
    {
        Database::pdo()->prepare('UPDATE medicamentos SET ativo = ? WHERE id = ?')->execute([(int) $ativo, $id]);
    }

    /**
     * Medicamentos ativos dos alunos, com a situação do dia:
     * status = pendente | administrado | nao_administrado ; atrasado (só hoje, com horário já passado).
     *
     * @param  int[] $alunoIds já filtrados por AccessControl
     */
    public static function hoje(array $alunoIds, string $dia): array
    {
        if (!$alunoIds) {
            return [];
        }
        $st = Database::pdo()->prepare(
            'SELECT m.id, m.aluno_id, m.nome, m.dosagem, m.horario_previsto, m.observacoes, m.receita_arquivo, m.ativo
               FROM medicamentos m
              WHERE m.ativo = 1 AND m.aluno_id IN (' . Database::placeholders($alunoIds) . ')
              ORDER BY m.horario_previsto IS NULL, m.horario_previsto, m.nome'
        );
        $st->execute(array_values($alunoIds));
        $meds = array_map([self::class, 'normalizar'], $st->fetchAll());

        $adm = self::administracoesDoDia(array_map(fn ($m) => (int) $m['id'], $meds), $dia);
        $agora = date('H:i');
        $ehHoje = $dia === date('Y-m-d');
        foreach ($meds as &$m) {
            $m['administracoes'] = $adm[(int) $m['id']] ?? [];
            $deu = array_filter($m['administracoes'], fn ($a) => (int) $a['administrado'] === 1);
            $m['status'] = $deu ? 'administrado' : ($m['administracoes'] ? 'nao_administrado' : 'pendente');
            $m['atrasado'] = $ehHoje && $m['status'] === 'pendente' && $m['horario'] !== null && $m['horario'] < $agora;
        }
        unset($m);
        return $meds;
    }

    /** @return array<int, array> administrações do dia agrupadas por medicamento */
    public static function administracoesDoDia(array $medIds, string $dia): array
    {
        if (!$medIds) {
            return [];
        }
        [$ini, $fim] = Movimentacao::limitesDoDia($dia);
        $st = Database::pdo()->prepare(
            'SELECT x.medicamento_id, x.data_hora, x.administrado, x.observacao, u.nome AS por
               FROM medicamento_administracoes x JOIN usuarios u ON u.id = x.administrado_por
              WHERE x.data_hora >= ? AND x.data_hora < ? AND x.medicamento_id IN (' . Database::placeholders($medIds) . ')
              ORDER BY x.data_hora, x.id'
        );
        $st->execute([$ini, $fim, ...array_values($medIds)]);
        $res = [];
        foreach ($st->fetchAll() as $r) {
            $res[(int) $r['medicamento_id']][] = $r;
        }
        return $res;
    }

    /** Administrações de um aluno num dia, com o nome do remédio (perfil do aluno). */
    public static function doDia(int $alunoId, string $dia): array
    {
        [$ini, $fim] = Movimentacao::limitesDoDia($dia);
        $st = Database::pdo()->prepare(
            'SELECT m.nome, m.dosagem, x.data_hora, x.administrado, x.observacao, u.nome AS por
               FROM medicamento_administracoes x
               JOIN medicamentos m ON m.id = x.medicamento_id
               JOIN usuarios u ON u.id = x.administrado_por
              WHERE m.aluno_id = ? AND x.data_hora >= ? AND x.data_hora < ?
              ORDER BY x.data_hora, x.id'
        );
        $st->execute([$alunoId, $ini, $fim]);
        return $st->fetchAll();
    }

    /** Histórico completo do aluno (todos os remédios, ativos ou não). */
    public static function historico(int $alunoId, int $limite = 40): array
    {
        $st = Database::pdo()->prepare(
            'SELECT m.nome, m.dosagem, x.data_hora, x.administrado, x.observacao, u.nome AS por
               FROM medicamento_administracoes x
               JOIN medicamentos m ON m.id = x.medicamento_id
               JOIN usuarios u ON u.id = x.administrado_por
              WHERE m.aluno_id = ?
              ORDER BY x.data_hora DESC, x.id DESC
              LIMIT ' . max(1, $limite)
        );
        $st->execute([$alunoId]);
        return $st->fetchAll();
    }

    /** @return bool false se for um toque duplicado (mesmo resultado há menos de 5 min) */
    public static function administrar(int $medicamentoId, int $usuarioId, bool $administrado, ?string $observacao): bool
    {
        $pdo = Database::pdo();
        $limite = date('Y-m-d H:i:s', time() - self::JANELA_DUPLICADO_SEG);
        $st = $pdo->prepare(
            'SELECT COUNT(*) FROM medicamento_administracoes WHERE medicamento_id = ? AND administrado = ? AND data_hora >= ?'
        );
        $st->execute([$medicamentoId, (int) $administrado, $limite]);
        if ((int) $st->fetchColumn() > 0) {
            return false;
        }
        $pdo->prepare(
            'INSERT INTO medicamento_administracoes (medicamento_id, administrado_por, data_hora, administrado, observacao)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([$medicamentoId, $usuarioId, date('Y-m-d H:i:s'), (int) $administrado, $observacao]);
        return true;
    }

    /** Texto do aviso ao responsável. */
    public static function mensagemAviso(string $nomeAluno, array $med, bool $administrado, ?string $motivo): string
    {
        $nome = primeiro_nome($nomeAluno);
        $remedio = $med['nome'] . ($med['dosagem'] ? ' (' . $med['dosagem'] . ')' : '');
        return $administrado
            ? "$nome tomou $remedio às " . date('H:i') . '.'
            : "$remedio de $nome não foi administrado" . ($motivo ? ": $motivo" : '.');
    }

    /** horario ('HH:MM' ou null) e ativo (bool) prontos para a tela. */
    private static function normalizar(array $m): array
    {
        $m['horario'] = !empty($m['horario_previsto']) ? substr((string) $m['horario_previsto'], 0, 5) : null;
        $m['ativo'] = (int) $m['ativo'] === 1;
        return $m;
    }
}
