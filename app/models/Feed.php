<?php
declare(strict_types=1);

/**
 * Mural / feed (Sprint 9).
 * Quem vê o quê (filtrado AQUI, nunca na view):
 *  - admin       : tudo;
 *  - professor   : "toda a creche" + as suas turmas;
 *  - responsável : "toda a creche" + as turmas dos filhos que AccessControl libera.
 * Quem publica: admin (recado, aviso, evento — creche toda ou uma turma) e professor (recado/foto, só nas suas turmas).
 */
class Feed
{
    public const CATEGORIAS = [
        'reuniao' => 'Reunião', 'atividade' => 'Atividade', 'festa' => 'Festa',
        'feriado' => 'Feriado', 'institucional' => 'Institucional', 'aniversario' => 'Aniversário',
    ];
    public const MAX_FOTOS = 4;
    private const MESES = ['', 'JAN', 'FEV', 'MAR', 'ABR', 'MAI', 'JUN', 'JUL', 'AGO', 'SET', 'OUT', 'NOV', 'DEZ'];
    private const DIAS = ['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'];

    /** @var array<int, int[]> */
    private static array $cacheTurmas = [];

    // ---------- permissões ----------

    public static function podePublicar(array $user): bool
    {
        return in_array($user['tipo'], ['admin', 'professor'], true);
    }

    public static function podeApagar(array $user, array $post): bool
    {
        return $user['tipo'] === 'admin' || ($user['tipo'] === 'professor' && (int) $post['autor_id'] === (int) $user['id']);
    }

    /** @return int[] turmas cujas publicações o usuário enxerga (além de "toda a creche") */
    public static function turmasVisiveis(array $user): array
    {
        $uid = (int) $user['id'];
        if (isset(self::$cacheTurmas[$uid])) {
            return self::$cacheTurmas[$uid];
        }
        $pdo = Database::pdo();
        if ($user['tipo'] === 'professor') {
            $st = $pdo->prepare('SELECT turma_id FROM professor_turma WHERE usuario_id = ?');
            $st->execute([$uid]);
            $ids = $st->fetchAll(PDO::FETCH_COLUMN);
        } elseif ($user['tipo'] === 'responsavel') {
            $alunos = AccessControl::alunosPermitidos($user);
            if (!$alunos) {
                return self::$cacheTurmas[$uid] = [];
            }
            $st = $pdo->prepare('SELECT DISTINCT turma_id FROM alunos WHERE id IN (' . Database::placeholders($alunos) . ')');
            $st->execute($alunos);
            $ids = $st->fetchAll(PDO::FETCH_COLUMN);
        } else {
            $ids = [];
        }
        return self::$cacheTurmas[$uid] = array_map('intval', $ids);
    }

    /** @return array<int, array{id:int,nome:string}> turmas onde o usuário pode publicar */
    public static function turmasParaPublicar(array $user): array
    {
        $pdo = Database::pdo();
        if ($user['tipo'] === 'admin') {
            return $pdo->query('SELECT id, nome FROM turmas WHERE ativo = 1 ORDER BY nome')->fetchAll();
        }
        $st = $pdo->prepare('SELECT t.id, t.nome FROM turmas t JOIN professor_turma pt ON pt.turma_id = t.id
                              WHERE pt.usuario_id = ? AND t.ativo = 1 ORDER BY t.nome');
        $st->execute([$user['id']]);
        return $st->fetchAll();
    }

    /** @return array{0:string,1:array} fragmento WHERE de visibilidade */
    private static function visivel(array $user): array
    {
        if ($user['tipo'] === 'admin') {
            return ['1 = 1', []];
        }
        $t = self::turmasVisiveis($user);
        if (!$t) {
            return ['p.turma_id IS NULL', []];
        }
        return ['(p.turma_id IS NULL OR p.turma_id IN (' . Database::placeholders($t) . '))', $t];
    }

    // ---------- leitura ----------

    private const SELECT = 'SELECT p.*, u.nome AS autor, u.tipo AS autor_tipo, t.nome AS turma,
            (SELECT COUNT(*) FROM feed_curtidas c WHERE c.post_id = p.id) AS curtidas,
            EXISTS(SELECT 1 FROM feed_curtidas c WHERE c.post_id = p.id AND c.usuario_id = ?) AS curtiu
        FROM feed_posts p JOIN usuarios u ON u.id = p.autor_id LEFT JOIN turmas t ON t.id = p.turma_id';

    /**
     * Página do feed. $filtro: tudo | aviso | foto | evento. $antes: cursor (id) do "ver mais".
     * Fixados aparecem só na 1ª página, no topo.
     *
     * @return array{itens: array, tem_mais: bool, cursor: int}
     */
    public static function listar(array $user, string $filtro = 'tudo', int $antes = 0, int $limite = 8): array
    {
        [$vis, $args] = self::visivel($user);
        $where = $vis;
        $params = [(int) $user['id'], ...$args];
        if ($filtro === 'aviso' || $filtro === 'evento') {
            $where .= ' AND p.tipo = ?';
            $params[] = $filtro;
        } elseif ($filtro === 'foto') {
            $where .= ' AND EXISTS (SELECT 1 FROM feed_fotos f WHERE f.post_id = p.id)';
        }
        if ($antes > 0) {
            $where .= ' AND p.fixado = 0 AND p.id < ?';
            $params[] = $antes;
        }
        $st = Database::pdo()->prepare(self::SELECT . " WHERE $where ORDER BY p.fixado DESC, p.id DESC LIMIT " . ($limite + 1));
        $st->execute($params);
        $rows = $st->fetchAll();

        $temMais = count($rows) > $limite;
        $rows = array_slice($rows, 0, $limite);
        $cursor = $antes;
        foreach ($rows as $r) {
            if (!$r['fixado']) {
                $cursor = (int) $r['id'];
            }
        }
        return ['itens' => self::fotos($rows), 'tem_mais' => $temMais, 'cursor' => $cursor];
    }

    /** Uma publicação (null se não existe OU o usuário não pode ver). */
    public static function buscar(array $user, int $id): ?array
    {
        [$vis, $args] = self::visivel($user);
        $st = Database::pdo()->prepare(self::SELECT . " WHERE p.id = ? AND $vis");
        $st->execute([(int) $user['id'], $id, ...$args]);
        $r = $st->fetch();
        return $r ? self::fotos([$r])[0] : null;
    }

    /** Publicações mais novas que $apos (para o "ao vivo"), da mais antiga para a mais nova. */
    public static function novas(array $user, int $apos): array
    {
        [$vis, $args] = self::visivel($user);
        $st = Database::pdo()->prepare(self::SELECT . " WHERE p.id > ? AND $vis ORDER BY p.id ASC LIMIT 20");
        $st->execute([(int) $user['id'], $apos, ...$args]);
        return self::fotos($st->fetchAll());
    }

    public static function maiorId(array $user): int
    {
        [$vis, $args] = self::visivel($user);
        $st = Database::pdo()->prepare("SELECT COALESCE(MAX(p.id), 0) FROM feed_posts p WHERE $vis");
        $st->execute($args);
        return (int) $st->fetchColumn();
    }

    /** Eventos de hoje em diante (agenda). */
    public static function agenda(array $user, int $limite = 60): array
    {
        [$vis, $args] = self::visivel($user);
        $st = Database::pdo()->prepare(
            self::SELECT . " WHERE p.tipo = 'evento' AND p.evento_em >= ? AND $vis ORDER BY p.evento_em ASC LIMIT $limite"
        );
        $st->execute([(int) $user['id'], date('Y-m-d 00:00:00'), ...$args]);
        return self::fotos($st->fetchAll());
    }

    private static function fotos(array $rows): array
    {
        if (!$rows) {
            return [];
        }
        $ids = array_map('intval', array_column($rows, 'id'));
        $st = Database::pdo()->prepare('SELECT post_id, arquivo FROM feed_fotos WHERE post_id IN (' . Database::placeholders($ids) . ') ORDER BY ordem, id');
        $st->execute($ids);
        $por = [];
        foreach ($st->fetchAll() as $f) {
            $por[(int) $f['post_id']][] = $f['arquivo'];
        }
        foreach ($rows as &$r) {
            $r['fotos'] = $por[(int) $r['id']] ?? [];
        }
        return $rows;
    }

    // ---------- selo "novas" ----------

    public static function naoVistas(array $user): int
    {
        [$vis, $args] = self::visivel($user);
        $st = Database::pdo()->prepare(
            "SELECT COUNT(*) FROM feed_posts p
              WHERE p.autor_id <> ? AND p.id > (SELECT feed_visto_id FROM usuarios WHERE id = ?) AND $vis"
        );
        $st->execute([(int) $user['id'], (int) $user['id'], ...$args]);
        return (int) $st->fetchColumn();
    }

    public static function marcarVisto(array $user, int $ateId): void
    {
        Database::pdo()->prepare('UPDATE usuarios SET feed_visto_id = GREATEST(feed_visto_id, ?) WHERE id = ?')
            ->execute([$ateId, (int) $user['id']]);
    }

    // ---------- escrita ----------

    /** @param string[] $fotos nomes de arquivo já gravados por Upload */
    public static function criar(array $d, array $fotos): int
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $pdo->prepare(
                'INSERT INTO feed_posts (tipo, titulo, texto, turma_id, autor_id, fixado, evento_em, evento_cat, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$d['tipo'], $d['titulo'] ?: null, $d['texto'] ?: null, $d['turma_id'], $d['autor_id'], $d['fixado'],
                        $d['evento_em'], $d['evento_cat'], date('Y-m-d H:i:s')]);
            $id = (int) $pdo->lastInsertId();
            $ins = $pdo->prepare('INSERT INTO feed_fotos (post_id, arquivo, ordem) VALUES (?, ?, ?)');
            foreach (array_values($fotos) as $i => $arq) {
                $ins->execute([$id, $arq, $i]);
            }
            $pdo->commit();
            return $id;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function apagar(int $id): void
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare('SELECT arquivo FROM feed_fotos WHERE post_id = ?');
        $st->execute([$id]);
        $arquivos = $st->fetchAll(PDO::FETCH_COLUMN);
        $pdo->prepare('DELETE FROM feed_posts WHERE id = ?')->execute([$id]);
        foreach ($arquivos as $a) {
            Upload::apagar($a, 'feed');
        }
    }

    public static function alternarFixado(int $id): void
    {
        Database::pdo()->prepare('UPDATE feed_posts SET fixado = 1 - fixado WHERE id = ?')->execute([$id]);
    }

    /** @return array{0: bool, 1: int} [curtiu agora, total] */
    public static function alternarCurtida(int $id, int $uid): array
    {
        $pdo = Database::pdo();
        $del = $pdo->prepare('DELETE FROM feed_curtidas WHERE post_id = ? AND usuario_id = ?');
        $del->execute([$id, $uid]);
        $curtiu = $del->rowCount() === 0;
        if ($curtiu) {
            $pdo->prepare('INSERT IGNORE INTO feed_curtidas (post_id, usuario_id) VALUES (?, ?)')->execute([$id, $uid]);
        }
        $st = $pdo->prepare('SELECT COUNT(*) FROM feed_curtidas WHERE post_id = ?');
        $st->execute([$id]);
        return [$curtiu, (int) $st->fetchColumn()];
    }

    /**
     * Avisa na central os responsáveis com login (creche toda ou só uma turma).
     * Usa o tipo 'aviso' (nunca silenciável) e abre a publicação ao tocar.
     */
    public static function notificar(int $postId, ?int $turmaId, string $titulo, string $mensagem): void
    {
        $sql = "INSERT INTO notificacoes (usuario_id, aluno_id, tipo, titulo, mensagem, link, created_at)
                SELECT DISTINCT u.id, NULL, 'aviso', ?, ?, ?, ?
                  FROM usuarios u
                  JOIN pessoas p       ON p.usuario_id = u.id
                  JOIN aluno_pessoa ap ON ap.pessoa_id = p.id
                  JOIN alunos a        ON a.id = ap.aluno_id
                 WHERE u.tipo = 'responsavel' AND u.ativo = 1 AND p.ativo = 1
                   AND ap.is_responsavel = 1 AND a.ativo = 1";
        $args = [mb_substr($titulo, 0, 150), mb_substr($mensagem, 0, 255), 'mural/' . $postId, date('Y-m-d H:i:s')];
        if ($turmaId) {
            $sql .= ' AND a.turma_id = ?';
            $args[] = $turmaId;
        }
        Database::pdo()->prepare($sql)->execute($args);
        Push::agendar();
    }

    // ---------- apresentação ----------

    /** "agora", "há 5 min", "há 3 h", "ontem 17:35", "03/12 17:35" */
    public static function tempo(string $dt): string
    {
        $ts = strtotime($dt);
        $s = max(0, time() - $ts);
        return match (true) {
            $s < 60                                                   => 'agora',
            $s < 3600                                                 => 'há ' . intdiv($s, 60) . ' min',
            date('Y-m-d', $ts) === date('Y-m-d')                      => 'há ' . intdiv($s, 3600) . ' h',
            date('Y-m-d', $ts) === date('Y-m-d', strtotime('-1 day')) => 'ontem ' . date('H:i', $ts),
            default                                                   => date('d/m H:i', $ts),
        };
    }

    public static function mes(string $dt): string
    {
        return self::MESES[(int) date('n', strtotime($dt))];
    }

    /** "sáb, 22/08 às 19h" (sem hora quando for 00:00) */
    public static function quando(string $dt): string
    {
        $ts = strtotime($dt);
        $h = date('H:i', $ts);
        $hora = $h === '00:00' ? '' : ' às ' . (date('i', $ts) === '00' ? date('G', $ts) . 'h' : $h);
        return self::DIAS[(int) date('w', $ts)] . ', ' . date('d/m', $ts) . $hora;
    }
}
