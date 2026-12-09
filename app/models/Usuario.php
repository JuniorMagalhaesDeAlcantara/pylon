<?php
declare(strict_types=1);

/** Contas de login: administradores, professores e responsáveis. */
class Usuario
{
    public const TIPOS = ['admin' => 'Administrador(a)', 'professor' => 'Professor(a)', 'responsavel' => 'Responsável'];

    /** Perfis criados na tela "Equipe e logins". Responsável nasce junto do cadastro em "Famílias". */
    public const TIPOS_EQUIPE = ['admin', 'professor'];

    public static function listar(string $tipo = '', bool $inativos = false): array
    {
        $sql = "SELECT u.id, u.nome, u.email, u.tipo, u.telefone, u.ativo, u.ultimo_login, u.trocar_senha,
                       (SELECT COUNT(*) FROM professor_turma pt WHERE pt.usuario_id = u.id) AS turmas,
                       (SELECT p.nome FROM pessoas p WHERE p.usuario_id = u.id LIMIT 1) AS pessoa
                  FROM usuarios u
                 WHERE u.ativo = ?";
        $args = [$inativos ? 0 : 1];
        if (isset(self::TIPOS[$tipo])) {
            $sql .= ' AND u.tipo = ?';
            $args[] = $tipo;
        }
        $st = Database::pdo()->prepare($sql . ' ORDER BY u.tipo, u.nome');
        $st->execute($args);
        return $st->fetchAll();
    }

    public static function buscar(int $id): ?array
    {
        $st = Database::pdo()->prepare("SELECT * FROM usuarios WHERE id = ?");
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    /** Professores ativos (+ os já vinculados à turma, mesmo que desativados depois). */
    public static function professores(array $incluirIds = []): array
    {
        $sql = "SELECT id, nome, ativo FROM usuarios WHERE tipo = 'professor' AND (ativo = 1";
        if ($incluirIds) {
            $sql .= ' OR id IN (' . Database::placeholders($incluirIds) . ')';
        }
        $st = Database::pdo()->prepare($sql . ') ORDER BY nome');
        $st->execute($incluirIds);
        return $st->fetchAll();
    }

    /** @return int[] */
    public static function professoresAtivosIds(): array
    {
        $ids = Database::pdo()->query("SELECT id FROM usuarios WHERE tipo = 'professor' AND ativo = 1")->fetchAll(PDO::FETCH_COLUMN);
        return array_map('intval', $ids);
    }

    /** Logins de responsável que ainda não estão ligados a nenhuma pessoa (+ o da pessoa atual). */
    public static function responsaveisLivres(?int $pessoaId): array
    {
        $st = Database::pdo()->prepare(
            "SELECT u.id, u.nome, u.email FROM usuarios u
              WHERE u.tipo = 'responsavel' AND u.ativo = 1
                AND NOT EXISTS (SELECT 1 FROM pessoas p WHERE p.usuario_id = u.id AND p.id <> ?)
              ORDER BY u.nome"
        );
        $st->execute([(int) $pessoaId]);
        return $st->fetchAll();
    }

    public static function emailEmUso(string $email, ?int $ignorarId = null): bool
    {
        $st = Database::pdo()->prepare('SELECT COUNT(*) FROM usuarios WHERE email = ? AND id <> ?');
        $st->execute([$email, (int) $ignorarId]);
        return (int) $st->fetchColumn() > 0;
    }

    /** A senha inicial vem do admin: trocar_senha = 1 obriga a pessoa a criar a dela no 1º login. */
    public static function criar(string $nome, string $email, string $senha, string $tipo, ?string $telefone): int
    {
        $pdo = Database::pdo();
        $pdo->prepare('INSERT INTO usuarios (nome, email, senha_hash, trocar_senha, tipo, telefone) VALUES (?, ?, ?, 1, ?, ?)')
            ->execute([$nome, $email, password_hash($senha, PASSWORD_DEFAULT), $tipo, $telefone]);
        return (int) $pdo->lastInsertId();
    }

    public static function atualizar(int $id, string $nome, string $email, ?string $telefone, ?string $novaSenha): void
    {
        $pdo = Database::pdo();
        $pdo->prepare('UPDATE usuarios SET nome = ?, email = ?, telefone = ? WHERE id = ?')
            ->execute([$nome, $email, $telefone, $id]);
        if ($novaSenha !== null && $novaSenha !== '') {
            // Senha posta pelo admin volta a ser "provisória": troca obrigatória no próximo login.
            $pdo->prepare('UPDATE usuarios SET senha_hash = ?, trocar_senha = 1 WHERE id = ?')
                ->execute([password_hash($novaSenha, PASSWORD_DEFAULT), $id]);
        }
    }

    /** Senha escolhida pela própria pessoa (troca do 1º acesso ou "esqueci a senha"). Vale para qualquer tipo. */
    public static function definirSenhaPropria(int $id, string $senha): void
    {
        Database::pdo()->prepare('UPDATE usuarios SET senha_hash = ?, trocar_senha = 0 WHERE id = ?')
            ->execute([password_hash($senha, PASSWORD_DEFAULT), $id]);
    }

    /** true se $senha é igual à atual (para não aceitar "trocar" pela mesma). */
    public static function senhaConfere(int $id, string $senha): bool
    {
        $st = Database::pdo()->prepare('SELECT senha_hash FROM usuarios WHERE id = ?');
        $st->execute([$id]);
        $hash = $st->fetchColumn();
        return is_string($hash) && password_verify($senha, $hash);
    }

    /** Conta ativa pelo e-mail (qualquer tipo, inclusive admin) — usada no "esqueci a senha". */
    public static function ativoPorEmail(string $email): ?array
    {
        $st = Database::pdo()->prepare('SELECT id, nome, email FROM usuarios WHERE email = ? AND ativo = 1');
        $st->execute([$email]);
        return $st->fetch() ?: null;
    }

    public static function setAtivo(int $id, bool $ativo): void
    {
        Database::pdo()->prepare("UPDATE usuarios SET ativo = ? WHERE id = ?")->execute([(int) $ativo, $id]);
    }
}
