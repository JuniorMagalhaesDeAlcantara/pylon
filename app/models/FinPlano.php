<?php
declare(strict_types=1);

class FinPlano
{
    public static function listar(): array
    {
        return Database::pdo()->query('SELECT * FROM fin_planos ORDER BY ativo DESC, nome')->fetchAll();
    }

    public static function buscar(int $id): ?array
    {
        $st = Database::pdo()->prepare('SELECT * FROM fin_planos WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function salvar(?int $id, string $nome, string $valor): void
    {
        $sql = $id ? 'UPDATE fin_planos SET nome = ?, valor = ? WHERE id = ?'
                   : 'INSERT INTO fin_planos (nome, valor) VALUES (?, ?)';
        Database::pdo()->prepare($sql)->execute($id ? [$nome, $valor, $id] : [$nome, $valor]);
    }

    public static function alternar(int $id): void
    {
        Database::pdo()->prepare('UPDATE fin_planos SET ativo = 1 - ativo WHERE id = ?')->execute([$id]);
    }
}
