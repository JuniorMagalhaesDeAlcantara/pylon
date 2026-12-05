<?php
declare(strict_types=1);

/** Chamada do dia: tudo derivado das movimentações (nada é marcado à mão). */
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

        $estados = Movimentacao::estadoDoDia(array_map(fn ($a) => (int) $a['id'], $alunos), $dia);
        foreach ($alunos as &$a) {
            $a += $estados[(int) $a['id']];
        }
        unset($a);

        return ['alunos' => $alunos, 'resumo' => self::resumo($alunos)];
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
