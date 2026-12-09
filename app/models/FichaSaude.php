<?php
declare(strict_types=1);

/**
 * Ficha de saúde e emergência (1 por aluno) + contatos de emergência.
 * Quem preenche: admin e responsável. Professor só lê (e vê o alerta nas listas).
 * Sem linha em aluno_saude = ficha ainda não preenchida (diferente de "não tem alergia").
 */
class FichaSaude
{
    public const MAX_CONTATOS = 3;

    /** Campos de texto da ficha => tamanho máximo. */
    public const CAMPOS = [
        'alergias'          => 500,
        'restricoes'        => 500,
        'cuidados'          => 1000,
        'plano_saude'       => 80,
        'plano_carteirinha' => 40,
        'pediatra'          => 80,
        'pediatra_telefone' => 20,
        'hospital'          => 120,
    ];

    /** Ficha vazia (para o formulário de quem ainda não tem). */
    public static function vazia(): array
    {
        return array_fill_keys(array_keys(self::CAMPOS), null)
            + ['alergia_grave' => 0, 'existe' => false, 'atualizado_em' => null, 'atualizado_por_nome' => null, 'atualizado_por_tipo' => null];
    }

    public static function buscar(int $alunoId): array
    {
        $st = Database::pdo()->prepare(
            'SELECT s.*, u.nome AS atualizado_por_nome, u.tipo AS atualizado_por_tipo
               FROM aluno_saude s LEFT JOIN usuarios u ON u.id = s.atualizado_por
              WHERE s.aluno_id = ?'
        );
        $st->execute([$alunoId]);
        $f = $st->fetch();
        return $f ? ['existe' => true] + $f : self::vazia();
    }

    public static function contatos(int $alunoId): array
    {
        $st = Database::pdo()->prepare('SELECT nome, parentesco, telefone FROM aluno_contatos_emergencia WHERE aluno_id = ? ORDER BY ordem, id');
        $st->execute([$alunoId]);
        return $st->fetchAll();
    }

    /** Grava a ficha inteira e troca a lista de contatos (tudo ou nada). */
    public static function salvar(int $alunoId, array $d, array $contatos, int $usuarioId): void
    {
        $pdo = Database::pdo();
        $cols = array_keys(self::CAMPOS);
        $vals = array_map(fn ($c) => $d[$c] ?? null, $cols);

        $pdo->beginTransaction();
        try {
            $pdo->prepare(
                'INSERT INTO aluno_saude (aluno_id, ' . implode(', ', $cols) . ', alergia_grave, atualizado_por, atualizado_em)
                 VALUES (?, ' . Database::placeholders($cols) . ', ?, ?, ?)
                 ON DUPLICATE KEY UPDATE ' . implode(', ', array_map(fn ($c) => "$c = VALUES($c)", $cols)) . ',
                   alergia_grave = VALUES(alergia_grave), atualizado_por = VALUES(atualizado_por), atualizado_em = VALUES(atualizado_em)'
            )->execute([$alunoId, ...$vals, (int) !empty($d['alergia_grave']), $usuarioId, date('Y-m-d H:i:s')]);

            $pdo->prepare('DELETE FROM aluno_contatos_emergencia WHERE aluno_id = ?')->execute([$alunoId]);
            $ins = $pdo->prepare('INSERT INTO aluno_contatos_emergencia (aluno_id, ordem, nome, parentesco, telefone) VALUES (?, ?, ?, ?, ?)');
            foreach (array_values($contatos) as $i => $c) {
                $ins->execute([$alunoId, $i + 1, $c['nome'], $c['parentesco'] ?: null, $c['telefone']]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Alertas para as listas (chamada, rotina, painel): só alunos que têm algo a destacar.
     * @param  int[] $alunoIds já filtrados por AccessControl
     * @return array<int, array{alergias: ?string, alergia_grave: bool, restricoes: ?string, cuidados: ?string}>
     */
    public static function alertas(array $alunoIds): array
    {
        if (!$alunoIds) {
            return [];
        }
        $st = Database::pdo()->prepare(
            "SELECT aluno_id, alergias, alergia_grave, restricoes, cuidados FROM aluno_saude
              WHERE aluno_id IN (" . Database::placeholders($alunoIds) . ")
                AND (alergia_grave = 1 OR COALESCE(alergias, '') <> '' OR COALESCE(restricoes, '') <> '' OR COALESCE(cuidados, '') <> '')"
        );
        $st->execute(array_values($alunoIds));
        $res = [];
        foreach ($st->fetchAll() as $r) {
            $res[(int) $r['aluno_id']] = [
                'alergias'      => $r['alergias'] ?: null,
                'alergia_grave' => (bool) $r['alergia_grave'],
                'restricoes'    => $r['restricoes'] ?: null,
                'cuidados'      => $r['cuidados'] ?: null,
            ];
        }
        return $res;
    }

    /** O alerta de UM aluno (ou null se não há nada a destacar). */
    public static function alertaDe(int $alunoId): ?array
    {
        return self::alertas([$alunoId])[$alunoId] ?? null;
    }
}
