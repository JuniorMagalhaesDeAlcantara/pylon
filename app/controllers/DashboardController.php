<?php
declare(strict_types=1);

class DashboardController extends Controller
{
    public function index(): void
    {
        $user = Auth::requireLogin();
        $cham = Chamada::doDia(AccessControl::alunosPermitidos($user), date('Y-m-d'));
        $ids = array_map(fn ($a) => (int) $a['id'], $cham['alunos']);
        $this->view('dashboard/index', [
            'resumo'  => $cham['resumo'],
            'alunos'  => $cham['alunos'],
            'faltas'  => AvisoFalta::doDia($ids, date('Y-m-d')),
            // painel do professor lista os alertas de saúde da turma (admin vê nas listas)
            'alertas' => $user['tipo'] === 'professor' ? FichaSaude::alertas($ids) : [],
        ]);
    }

    /** Atalho dos cadastros (a barra de baixo do admin ficou com 5 itens). */
    public function cadastros(): void
    {
        Auth::requireRole('admin');
        $n = fn (string $sql): int => (int) Database::pdo()->query($sql)->fetchColumn();
        $this->view('dashboard/cadastros', [
            'total' => [
                'turmas'   => $n('SELECT COUNT(*) FROM turmas WHERE ativo = 1'),
                'alunos'   => $n('SELECT COUNT(*) FROM alunos WHERE ativo = 1'),
                'pessoas'  => $n('SELECT COUNT(*) FROM pessoas WHERE ativo = 1'),
                'usuarios' => $n('SELECT COUNT(*) FROM usuarios WHERE ativo = 1'),
            ],
            'semResponsavel' => Database::pdo()->query(
                'SELECT a.id, a.nome FROM alunos a WHERE a.ativo = 1 AND NOT EXISTS
                   (SELECT 1 FROM aluno_pessoa ap JOIN pessoas p ON p.id = ap.pessoa_id
                     WHERE ap.aluno_id = a.id AND ap.is_responsavel = 1 AND p.ativo = 1)
                  ORDER BY a.nome LIMIT 5'
            )->fetchAll(),
            'semProfessor' => Database::pdo()->query(
                "SELECT t.id, t.nome FROM turmas t WHERE t.ativo = 1 AND NOT EXISTS
                   (SELECT 1 FROM professor_turma pt JOIN usuarios u ON u.id = pt.usuario_id
                     WHERE pt.turma_id = t.id AND u.ativo = 1)
                  ORDER BY t.nome LIMIT 5"
            )->fetchAll(),
        ]);
    }
}
