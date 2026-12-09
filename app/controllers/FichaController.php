<?php
declare(strict_types=1);

/**
 * Ficha de saúde e emergência do aluno.
 *  GET  /alunos/{id}/saude         ver (admin, professor da turma, responsável)
 *  GET  /alunos/{id}/saude/editar  formulário (admin e responsável)
 *  POST /alunos/{id}/saude         grava
 * Professor só lê: quem conhece a criança e responde por ela é a família (e a secretaria).
 */
class FichaController extends Controller
{
    public function show(int $id): void
    {
        $user = Auth::requireLogin();
        $aluno = $this->alunoPermitido($user, $id);
        $this->view('ficha/show', [
            'aluno'        => $aluno,
            'ficha'        => FichaSaude::buscar($id),
            'contatos'     => FichaSaude::contatos($id),
            'responsaveis' => $this->responsaveisComTelefone($id),
            'podeEditar'   => $this->podeEditar($user),
        ]);
    }

    public function edit(int $id): void
    {
        $user = Auth::requireRole('admin', 'responsavel');
        $aluno = $this->alunoPermitido($user, $id);
        $this->form($aluno, FichaSaude::buscar($id), FichaSaude::contatos($id), []);
    }

    public function update(int $id): void
    {
        $user = Auth::requireRole('admin', 'responsavel');
        csrf_check();
        $aluno = $this->alunoPermitido($user, $id);

        $d = [];
        foreach (FichaSaude::CAMPOS as $campo => $max) {
            $d[$campo] = input_str($campo, $max) ?: null;
        }
        $d['alergia_grave'] = input_bool('alergia_grave');
        $erros = [];

        if ($d['alergia_grave'] && !$d['alergias']) {
            $erros['alergias'] = 'Diga a que a criança tem alergia grave.';
        }
        if ($d['pediatra_telefone'] && !tel_valido($d['pediatra_telefone'])) {
            $erros['pediatra_telefone'] = 'Telefone inválido. Use DDD + número.';
        }

        // Contatos: linhas totalmente vazias são ignoradas; meia linha é erro.
        $contatos = [];
        $nomes = (array) ($_POST['contato_nome'] ?? []);
        for ($i = 0; $i < FichaSaude::MAX_CONTATOS; $i++) {
            $c = [
                'nome'       => mb_substr(trim((string) ($nomes[$i] ?? '')), 0, 120),
                'parentesco' => mb_substr(trim((string) ($_POST['contato_parentesco'][$i] ?? '')), 0, 40),
                'telefone'   => mb_substr(trim((string) ($_POST['contato_telefone'][$i] ?? '')), 0, 20),
            ];
            if ($c['nome'] === '' && $c['telefone'] === '' && $c['parentesco'] === '') {
                continue;
            }
            if ($c['nome'] === '' || !tel_valido($c['telefone'])) {
                $erros['contatos'] = 'Cada contato precisa de nome e telefone com DDD.';
            }
            $contatos[] = $c;
        }

        if ($erros) {
            $this->form($aluno, $d + FichaSaude::vazia(), $contatos, $erros);
            return;
        }
        FichaSaude::salvar($id, $d, $contatos, (int) $user['id']);
        flash('Ficha de saúde atualizada.');
        $this->redirect("alunos/$id/saude");
    }

    // ---------- internos ----------

    private function form(array $aluno, array $ficha, array $contatos, array $erros): void
    {
        $this->view('ficha/form', [
            'aluno'    => $aluno,
            'ficha'    => $ficha,
            'contatos' => array_pad($contatos, FichaSaude::MAX_CONTATOS, ['nome' => '', 'parentesco' => '', 'telefone' => '']),
            'erros'    => $erros,
        ]);
    }

    private function alunoPermitido(array $user, int $id): array
    {
        if (!AccessControl::podeVerAluno($user, $id)) {
            Controller::renderError(403);
        }
        return Aluno::buscar($id) ?? Controller::renderError(404);
    }

    private function podeEditar(array $user): bool
    {
        return in_array($user['tipo'], ['admin', 'responsavel'], true);
    }

    /** Responsáveis e autorizados ativos que têm telefone (para ligar direto da ficha). */
    private function responsaveisComTelefone(int $alunoId): array
    {
        return array_values(array_filter(
            Aluno::vinculos($alunoId),
            fn ($v) => $v['ativo'] && trim((string) $v['telefone']) !== ''
        ));
    }
}
