<?php
declare(strict_types=1);

/** Responsáveis e demais autorizados a buscar. A identidade do QR é pessoas.qr_code_hash. */
class Pessoa
{
    public const QR_PREFIXO = 'PYLON:';

    public static function listar(string $q = '', string $status = 'ativos'): array
    {
        $sql = 'SELECT p.id, p.nome, p.parentesco, p.telefone, p.ativo, p.usuario_id, u.email,
                       (SELECT COUNT(*) FROM aluno_pessoa ap WHERE ap.pessoa_id = p.id) AS total_alunos
                  FROM pessoas p LEFT JOIN usuarios u ON u.id = p.usuario_id
                 WHERE 1 = 1';
        $args = [];
        if ($status === 'ativos') {
            $sql .= ' AND p.ativo = 1';
        } elseif ($status === 'inativos') {
            $sql .= ' AND p.ativo = 0';
        }
        if ($q !== '') {
            $sql .= ' AND (p.nome LIKE ? OR p.telefone LIKE ? OR p.documento LIKE ?)';
            $like = '%' . addcslashes($q, '%_\\') . '%';
            array_push($args, $like, $like, $like);
        }
        $st = Database::pdo()->prepare($sql . ' ORDER BY p.nome');
        $st->execute($args);
        return $st->fetchAll();
    }

    /** Pessoas ativas que ainda não estão ligadas a este aluno (para o select de vínculo). */
    public static function disponiveisParaAluno(int $alunoId): array
    {
        $st = Database::pdo()->prepare(
            'SELECT p.id, p.nome, p.parentesco FROM pessoas p
              WHERE p.ativo = 1
                AND NOT EXISTS (SELECT 1 FROM aluno_pessoa ap WHERE ap.pessoa_id = p.id AND ap.aluno_id = ?)
              ORDER BY p.nome'
        );
        $st->execute([$alunoId]);
        return $st->fetchAll();
    }

    public static function buscar(int $id): ?array
    {
        $st = Database::pdo()->prepare(
            'SELECT p.*, u.email AS usuario_email FROM pessoas p LEFT JOIN usuarios u ON u.id = p.usuario_id WHERE p.id = ?'
        );
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    /** Usado pelo leitor (Sprint 4): só QR de pessoa ATIVA vale. $token = conteúdo lido, com prefixo. */
    public static function buscarPorQr(string $conteudo): ?array
    {
        if (!str_starts_with($conteudo, self::QR_PREFIXO)) {
            return null;
        }
        $token = substr($conteudo, strlen(self::QR_PREFIXO));
        if (!preg_match('/^[0-9a-f]{32}$/', $token)) {
            return null;
        }
        $st = Database::pdo()->prepare('SELECT * FROM pessoas WHERE qr_code_hash = ? AND ativo = 1');
        $st->execute([$token]);
        return $st->fetch() ?: null;
    }

    /** A pessoa ligada a um login (o responsável logado vê só o QR dele). */
    public static function doUsuario(int $usuarioId): ?array
    {
        $st = Database::pdo()->prepare('SELECT * FROM pessoas WHERE usuario_id = ? LIMIT 1');
        $st->execute([$usuarioId]);
        return $st->fetch() ?: null;
    }

    public static function alunos(int $pessoaId): array
    {
        $st = Database::pdo()->prepare(
            'SELECT a.id, a.nome, a.ativo, t.nome AS turma, ap.is_responsavel, ap.pode_buscar
               FROM aluno_pessoa ap
               JOIN alunos a ON a.id = ap.aluno_id
               JOIN turmas t ON t.id = a.turma_id
              WHERE ap.pessoa_id = ? ORDER BY a.nome'
        );
        $st->execute([$pessoaId]);
        return $st->fetchAll();
    }

    public static function usuarioJaLigado(int $usuarioId, ?int $ignorarPessoaId): bool
    {
        $st = Database::pdo()->prepare('SELECT COUNT(*) FROM pessoas WHERE usuario_id = ? AND id <> ?');
        $st->execute([$usuarioId, (int) $ignorarPessoaId]);
        return (int) $st->fetchColumn() > 0;
    }

    /** Token aleatório de 128 bits. Sem ID, sem CPF: o QR não revela nada sozinho. */
    public static function gerarToken(): string
    {
        return bin2hex(random_bytes(16));
    }

    public static function criar(array $d): int
    {
        $pdo = Database::pdo();
        $pdo->prepare(
            'INSERT INTO pessoas (usuario_id, nome, parentesco, telefone, documento, qr_code_hash) VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$d['usuario_id'], $d['nome'], $d['parentesco'], $d['telefone'], $d['documento'], self::gerarToken()]);
        return (int) $pdo->lastInsertId();
    }

    public static function atualizar(int $id, array $d): void
    {
        Database::pdo()->prepare(
            'UPDATE pessoas SET usuario_id = ?, nome = ?, parentesco = ?, telefone = ?, documento = ? WHERE id = ?'
        )->execute([$d['usuario_id'], $d['nome'], $d['parentesco'], $d['telefone'], $d['documento'], $id]);
    }

    /** Gera um token novo; o QR impresso antigo deixa de existir no banco e morre. */
    public static function regenerarQr(int $id): void
    {
        Database::pdo()->prepare('UPDATE pessoas SET qr_code_hash = ? WHERE id = ?')->execute([self::gerarToken(), $id]);
    }

    /**
     * Ativa/desativa a pessoa E o login ligado a ela (se houver).
     * Desativar: o QR deixa de valer, o login para de entrar (a sessão aberta cai no próximo clique)
     * e o celular para de receber push.
     */
    public static function setAtivo(int $id, bool $ativo): void
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE pessoas SET ativo = ? WHERE id = ?')->execute([(int) $ativo, $id]);
            $st = $pdo->prepare('SELECT usuario_id FROM pessoas WHERE id = ?');
            $st->execute([$id]);
            $usuarioId = (int) $st->fetchColumn();
            if ($usuarioId > 0) {
                $pdo->prepare("UPDATE usuarios SET ativo = ? WHERE id = ? AND tipo = 'responsavel'")->execute([(int) $ativo, $usuarioId]);
                if (!$ativo) {
                    $pdo->prepare('DELETE FROM push_inscricoes WHERE usuario_id = ?')->execute([$usuarioId]);
                }
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Já trouxe ou buscou alguma criança? Então tem histórico e não pode ser excluída (só desativada). */
    public static function temHistorico(int $id): bool
    {
        $st = Database::pdo()->prepare('SELECT 1 FROM movimentacoes WHERE pessoa_id = ? LIMIT 1');
        $st->execute([$id]);
        return (bool) $st->fetchColumn();
    }

    /**
     * Exclui de vez (só sem histórico). Os vínculos com alunos somem junto (ON DELETE CASCADE).
     * O login do responsável também é apagado; se ele já tiver registros que o banco precisa
     * manter (ciência de ocorrência, aviso de falta etc.), o login fica só desativado.
     * @return bool true = login apagado (ou não havia login); false = login ficou desativado
     */
    public static function excluir(int $id): bool
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare('SELECT usuario_id FROM pessoas WHERE id = ?');
        $st->execute([$id]);
        $usuarioId = (int) $st->fetchColumn();

        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM pessoas WHERE id = ?')->execute([$id]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        if ($usuarioId <= 0) {
            return true;
        }

        $pdo->prepare('DELETE FROM push_inscricoes WHERE usuario_id = ?')->execute([$usuarioId]);
        try {
            $pdo->prepare("DELETE FROM usuarios WHERE id = ? AND tipo = 'responsavel'")->execute([$usuarioId]);
            return true;
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            $pdo->prepare("UPDATE usuarios SET ativo = 0 WHERE id = ? AND tipo = 'responsavel'")->execute([$usuarioId]);
            return false;
        }
    }
}
