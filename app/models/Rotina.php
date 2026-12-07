<?php
declare(strict_types=1);

/**
 * Rotina diária (Sprint 6): um registro por aluno por dia em rotina_diaria (UNIQUE aluno+data)
 * e as atividades do dia em rotina_atividade.
 *
 * Cada toque do professor grava UM campo (upsert). Tocar de novo na opção marcada limpa o campo.
 * Horas e datas são geradas pelo PHP (America/Sao_Paulo), nunca pelo MySQL.
 */
class Rotina
{
    /** campo => título, ícone e opções (valor do ENUM => [rótulo, tom]). Tons: sage, amber, red, blue. */
    public const CAMPOS = [
        'alimentacao' => ['titulo' => 'Alimentação', 'icone' => '🍽️', 'opcoes' => [
            'comeu_bem'   => ['Comeu bem', 'sage'],
            'comeu_pouco' => ['Comeu pouco', 'amber'],
            'nao_comeu'   => ['Não comeu', 'red'],
        ]],
        'sono_status' => ['titulo' => 'Sono', 'icone' => '😴', 'opcoes' => [
            'dormiu'     => ['Dormiu', 'sage'],
            'nao_dormiu' => ['Não dormiu', 'red'],
        ]],
        'humor' => ['titulo' => 'Humor', 'icone' => '😊', 'opcoes' => [
            'tranquila' => ['😊 Tranquilo(a)', 'sage'],
            'chorosa'   => ['😢 Choroso(a)', 'amber'],
            'sonolenta' => ['😴 Sonolento(a)', 'blue'],
            'irritada'  => ['😠 Irritado(a)', 'red'],
        ]],
        'hidratacao' => ['titulo' => 'Hidratação', 'icone' => '💧', 'opcoes' => [
            'normal' => ['Normal', 'sage'],
            'pouca'  => ['Pouca', 'amber'],
        ]],
        'higiene' => ['titulo' => 'Higiene', 'icone' => '🚽', 'opcoes' => [
            'normal'          => ['Normal', 'sage'],
            'troca_realizada' => ['🔄 Troca realizada', 'blue'],
        ]],
    ];

    private const MAX_OBS = 1000;

    public static function atividades(): array
    {
        return Database::pdo()->query('SELECT id, nome, icone FROM atividades ORDER BY id')->fetchAll();
    }

    /** Rotina "em branco": o que a tela mostra quando ainda não há registro no dia. */
    public static function vazia(): array
    {
        return [
            'existe' => false, 'alimentacao' => null, 'sono_status' => null, 'sono_inicio' => null, 'sono_fim' => null,
            'humor' => null, 'hidratacao' => null, 'higiene' => null, 'observacoes' => null,
            'professor' => null, 'atividades' => [],
        ];
    }

    /** Rotina do aluno no dia. Sempre devolve um array completo (use ['existe'] para saber se há registro). */
    public static function doDia(int $alunoId, string $dia): array
    {
        $st = Database::pdo()->prepare(
            'SELECT r.id, r.alimentacao, r.sono_status, r.sono_inicio, r.sono_fim, r.humor, r.hidratacao, r.higiene,
                    r.observacoes, u.nome AS professor
               FROM rotina_diaria r JOIN usuarios u ON u.id = r.professor_id
              WHERE r.aluno_id = ? AND r.`data` = ?'
        );
        $st->execute([$alunoId, $dia]);
        $r = $st->fetch();
        if (!$r) {
            return self::vazia();
        }
        $r['sono_inicio'] = $r['sono_inicio'] ? substr((string) $r['sono_inicio'], 0, 5) : null;
        $r['sono_fim'] = $r['sono_fim'] ? substr((string) $r['sono_fim'], 0, 5) : null;

        $at = Database::pdo()->prepare('SELECT atividade_id FROM rotina_atividade WHERE rotina_id = ?');
        $at->execute([$r['id']]);
        $r['atividades'] = array_map('intval', $at->fetchAll(PDO::FETCH_COLUMN));
        $r['existe'] = true;
        unset($r['id']);
        return $r;
    }

    /** Só o que o JavaScript da tela precisa para se redesenhar. */
    public static function paraCliente(array $r): array
    {
        return array_intersect_key($r, array_flip([
            'alimentacao', 'sono_status', 'sono_inicio', 'sono_fim', 'humor', 'hidratacao', 'higiene', 'observacoes', 'atividades',
        ]));
    }

    /**
     * Quais itens já foram registrados (lista da turma). Uma consulta só.
     *
     * @param  int[] $alunoIds
     * @return array<int, array>
     */
    public static function resumoDosAlunos(array $alunoIds, string $dia): array
    {
        if (!$alunoIds) {
            return [];
        }
        $st = Database::pdo()->prepare(
            'SELECT r.aluno_id, r.alimentacao, r.sono_status, r.humor, r.hidratacao, r.higiene,
                    (SELECT COUNT(*) FROM rotina_atividade ra WHERE ra.rotina_id = r.id) AS atividades
               FROM rotina_diaria r
              WHERE r.`data` = ? AND r.aluno_id IN (' . Database::placeholders($alunoIds) . ')'
        );
        $st->execute([$dia, ...$alunoIds]);
        $res = [];
        foreach ($st->fetchAll() as $r) {
            $res[(int) $r['aluno_id']] = $r;
        }
        return $res;
    }

    /**
     * Grava um campo. Valor vazio limpa o campo.
     *
     * @throws InvalidArgumentException com mensagem pronta para mostrar ao professor
     */
    public static function salvar(int $alunoId, string $dia, int $professorId, string $campo, string $valor): void
    {
        $valor = trim($valor);
        $set = [];

        if (isset(self::CAMPOS[$campo])) {
            if ($valor !== '' && !isset(self::CAMPOS[$campo]['opcoes'][$valor])) {
                throw new InvalidArgumentException('Opção inválida.');
            }
            $set[$campo] = $valor === '' ? null : $valor;
            if ($campo === 'sono_status' && $valor !== 'dormiu') {
                $set['sono_inicio'] = null;   // sem "dormiu" não há horário de sono
                $set['sono_fim'] = null;
            }
        } elseif ($campo === 'sono_inicio' || $campo === 'sono_fim') {
            if ($valor === 'agora') {
                $valor = date('H:i');         // hora do servidor, não a do celular
            }
            if ($valor !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $valor)) {
                throw new InvalidArgumentException('Horário inválido.');
            }
            $atual = self::doDia($alunoId, $dia);
            $inicio = $campo === 'sono_inicio' ? ($valor !== '' ? $valor : null) : $atual['sono_inicio'];
            $fim = $campo === 'sono_fim' ? ($valor !== '' ? $valor : null) : $atual['sono_fim'];
            if ($inicio !== null && $fim !== null && $fim <= $inicio) {
                throw new InvalidArgumentException('O fim do sono precisa ser depois do início.');
            }
            $set[$campo] = $valor === '' ? null : $valor . ':00';
            if ($valor !== '') {
                $set['sono_status'] = 'dormiu'; // marcar horário implica que dormiu
            }
        } elseif ($campo === 'observacoes') {
            $set['observacoes'] = $valor === '' ? null : mb_substr($valor, 0, self::MAX_OBS);
        } else {
            throw new InvalidArgumentException('Campo inválido.');
        }

        $cols = array_keys($set);
        $vals = array_values($set);
        $sql = 'INSERT INTO rotina_diaria (aluno_id, `data`, professor_id, ' . implode(', ', $cols) . ')
                VALUES (?, ?, ?, ' . Database::placeholders($cols) . ')
                ON DUPLICATE KEY UPDATE professor_id = ?, '
             . implode(', ', array_map(fn ($c) => "$c = ?", $cols));
        Database::pdo()->prepare($sql)->execute([$alunoId, $dia, $professorId, ...$vals, $professorId, ...$vals]);
    }

    /** Liga/desliga uma atividade do dia. */
    public static function alternarAtividade(int $alunoId, string $dia, int $professorId, int $atividadeId, bool $ativa): void
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare('SELECT COUNT(*) FROM atividades WHERE id = ?');
        $st->execute([$atividadeId]);
        if (!(int) $st->fetchColumn()) {
            throw new InvalidArgumentException('Atividade inválida.');
        }

        // garante a linha do dia (a rotina pode começar por uma atividade)
        $pdo->prepare(
            'INSERT INTO rotina_diaria (aluno_id, `data`, professor_id) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE professor_id = ?'
        )->execute([$alunoId, $dia, $professorId, $professorId]);
        $st = $pdo->prepare('SELECT id FROM rotina_diaria WHERE aluno_id = ? AND `data` = ?');
        $st->execute([$alunoId, $dia]);
        $rotinaId = (int) $st->fetchColumn();

        if ($ativa) {
            $pdo->prepare('INSERT IGNORE INTO rotina_atividade (rotina_id, atividade_id) VALUES (?, ?)')->execute([$rotinaId, $atividadeId]);
        } else {
            $pdo->prepare('DELETE FROM rotina_atividade WHERE rotina_id = ? AND atividade_id = ?')->execute([$rotinaId, $atividadeId]);
        }
    }
}
