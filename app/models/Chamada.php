<?php
declare(strict_types=1);

/**
 * Chamada do dia: derivada das movimentações (entrada/saída por QR), com ajuste manual opcional.
 *
 * Ajuste manual (tabela chamada_ajustes, 1 por aluno/dia) corrige a chamada quando o QR não foi usado:
 *   'presente' -> vale só se o aluno NÃO tem nenhum registro no dia (com registro, o QR já diz que veio);
 *   'ausente'  -> vale só se NÃO houve registro depois do ajuste (se o QR for lido depois, o QR vence).
 * O estado físico (Movimentacao::estadoDoDia) não muda: a portaria continua decidindo entrada/saída por ele.
 */
class Chamada
{
    /**
     * @param  int[] $alunoIds já filtrados por AccessControl
     * @return array{alunos: array, resumo: array{total: int, presentes: int, saiu: int, ausentes: int}}
     */
    public static function doDia(array $alunoIds, string $dia): array
    {
        if (!$alunoIds) {
            return ['alunos' => [], 'resumo' => self::resumo([])];
        }
        [, $fim] = Movimentacao::limitesDoDia($dia);

        // created_at < fim: ao olhar um dia passado, não lista quem ainda nem era aluno.
        $st = Database::pdo()->prepare(
            'SELECT a.id, a.nome, a.foto, a.turma_id, t.nome AS turma
               FROM alunos a JOIN turmas t ON t.id = a.turma_id
              WHERE a.id IN (' . Database::placeholders($alunoIds) . ') AND a.ativo = 1 AND a.created_at < ?
              ORDER BY t.nome, a.nome'
        );
        $st->execute([...$alunoIds, $fim]);
        $alunos = $st->fetchAll();

        $estados = self::estadoEfetivo(array_map(fn ($a) => (int) $a['id'], $alunos), $dia);
        foreach ($alunos as &$a) {
            $a += $estados[(int) $a['id']];
        }
        unset($a);

        return ['alunos' => $alunos, 'resumo' => self::resumo($alunos)];
    }

    /**
     * Estado do dia já com o ajuste manual aplicado. Acrescenta às chaves de estadoDoDia:
     * manual (bool), ajuste ('presente'|'ausente'|null, só se estiver valendo), ajuste_motivo, ajuste_por, ajuste_em.
     *
     * @param  int[] $alunoIds
     * @return array<int, array>
     */
    public static function estadoEfetivo(array $alunoIds, string $dia): array
    {
        $estados = Movimentacao::estadoDoDia($alunoIds, $dia);
        if (!$estados) {
            return [];
        }
        foreach ($estados as &$e) {
            $e += ['manual' => false, 'ajuste' => null, 'ajuste_motivo' => null, 'ajuste_por' => null, 'ajuste_em' => null];
        }
        unset($e);

        $ids = array_keys($estados);
        $st = Database::pdo()->prepare(
            'SELECT c.aluno_id, c.status, c.motivo, c.registrado_em, c.saida_em, u.nome AS por
               FROM chamada_ajustes c LEFT JOIN usuarios u ON u.id = c.usuario_id
              WHERE c.dia = ? AND c.aluno_id IN (' . Database::placeholders($ids) . ')'
        );
        $st->execute([$dia, ...$ids]);
        foreach ($st->fetchAll() as $aj) {
            $e = &$estados[(int) $aj['aluno_id']];
            $vale = $aj['status'] === 'presente'
                // sem registro de QR, só a saída lida depois da entrada manual, ou saída manual posterior ao último QR
                ? ($e['ultima_em'] === null
                    || ($e['entrada'] === null && $e['ultima_em'] >= $aj['registrado_em'])
                    || ($aj['saida_em'] !== null && $e['ultima_em'] <= $aj['saida_em']))
                : ($e['ultima_em'] !== null && $e['ultima_em'] <= $aj['registrado_em']);
            if (!$vale) {
                unset($e);
                continue;
            }
            $e['manual'] = true;
            $e['ajuste'] = $aj['status'];
            $e['ajuste_motivo'] = $aj['motivo'];
            $e['ajuste_por'] = $aj['por'];
            $e['ajuste_em'] = $aj['registrado_em'];
            if ($aj['status'] === 'presente') {
                if (substr($aj['registrado_em'], 0, 10) === $dia) {
                    $e['entrada'] ??= date('H:i', strtotime($aj['registrado_em']));
                }
                $e['sem_entrada'] = false;
                if ($aj['saida_em'] !== null) {
                    $e['saida'] = date('H:i', strtotime($aj['saida_em']));
                }
                $e['estado'] = $e['saida'] !== null ? 'saiu' : 'presente';
            } else {
                $e['estado'] = 'ausente';
                $e['entrada'] = $e['saida'] = null;
                $e['sem_entrada'] = false;
            }
            unset($e);
        }
        return $estados;
    }

    /** Grava (ou troca) o ajuste do aluno no dia. */
    public static function ajustar(int $alunoId, string $dia, string $status, ?string $motivo, int $usuarioId): void
    {
        Database::pdo()->prepare(
            'INSERT INTO chamada_ajustes (aluno_id, dia, status, motivo, usuario_id, registrado_em)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE status = VALUES(status), motivo = VALUES(motivo),
                                     usuario_id = VALUES(usuario_id), registrado_em = VALUES(registrado_em), saida_em = NULL'
        )->execute([$alunoId, $dia, $status, $motivo, $usuarioId, date('Y-m-d H:i:s')]);
    }

    /** Saída manual de hoje (quem entrou por QR ou manualmente). Preserva a hora da entrada manual. */
    public static function registrarSaida(int $alunoId, string $dia, ?string $motivo, int $usuarioId): void
    {
        $agora = date('Y-m-d H:i:s');
        Database::pdo()->prepare(
            'INSERT INTO chamada_ajustes (aluno_id, dia, status, motivo, usuario_id, registrado_em, saida_em)
             VALUES (?, ?, \'presente\', ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE registrado_em = IF(status = \'presente\', registrado_em, VALUES(registrado_em)),
                                     status = \'presente\', motivo = COALESCE(VALUES(motivo), motivo),
                                     usuario_id = VALUES(usuario_id), saida_em = VALUES(saida_em)'
        )->execute([$alunoId, $dia, $motivo, $usuarioId, $agora, $agora]);
    }

    /** Volta ao automático (apaga o ajuste). */
    public static function removerAjuste(int $alunoId, string $dia): void
    {
        Database::pdo()->prepare('DELETE FROM chamada_ajustes WHERE aluno_id = ? AND dia = ?')->execute([$alunoId, $dia]);
    }

    /** "presentes" = quem está na creche agora; quem já saiu conta em "saiu" (também esteve presente). */
    public static function resumo(array $alunos): array
    {
        $r = ['total' => count($alunos), 'presentes' => 0, 'saiu' => 0, 'ausentes' => 0];
        foreach ($alunos as $a) {
            match ($a['estado']) {
                'presente' => $r['presentes']++,
                'saiu'     => $r['saiu']++,
                default    => $r['ausentes']++,
            };
        }
        return $r;
    }
}
