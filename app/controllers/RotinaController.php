<?php
declare(strict_types=1);

/**
 * Rotina diária (admin e professor; professor só nos alunos das turmas dele, via AccessControl).
 *
 *  GET  /rotina       lista de hoje, por turma, com o que já foi registrado
 *  GET  /rotina/{id}  tela de registro do aluno (botões grandes)
 *  POST /rotina/{id}  grava UM campo por vez (JSON) — chamado pelo rotina.js a cada toque
 *
 * Só se registra a rotina de HOJE e de quem está presente (chamada efetiva, já com o ajuste manual).
 * Dias anteriores ficam só para consulta, no perfil do aluno.
 */
class RotinaController extends Controller
{
    public function index(): void
    {
        $user = Auth::requireRole('admin', 'professor');
        $hoje = date('Y-m-d');
        $alunos = Chamada::doDia(AccessControl::alunosPermitidos($user), $hoje)['alunos'];

        $turmas = [];
        foreach ($alunos as $a) {
            $turmas[(int) $a['turma_id']] = $a['turma'];
        }
        $turma = (int) ($_GET['turma'] ?? 0);
        if ($turma > 0 && isset($turmas[$turma])) {
            $alunos = array_values(array_filter($alunos, fn ($a) => (int) $a['turma_id'] === $turma));
        } else {
            $turma = 0;
        }

        $porTurma = [];
        foreach ($alunos as $a) {
            $porTurma[$a['turma']][] = $a;
        }
        $this->view('rotina/index', [
            'hoje'     => $hoje,
            'turma'    => $turma,
            'turmas'   => $turmas,
            'porTurma' => $porTurma,
            'resumos'  => Rotina::resumoDosAlunos(array_map(fn ($a) => (int) $a['id'], $alunos), $hoje),
            'alertas'  => FichaSaude::alertas(array_map(fn ($a) => (int) $a['id'], $alunos)),
            'faltas'   => AvisoFalta::doDia(array_map(fn ($a) => (int) $a['id'], $alunos), $hoje),
        ]);
    }

    public function aluno(int $id): void
    {
        $user = Auth::requireRole('admin', 'professor');
        if (!AccessControl::podeVerAluno($user, $id)) {
            Controller::renderError(403);
        }
        $aluno = Aluno::buscar($id);
        if (!$aluno) {
            Controller::renderError(404);
        }
        $hoje = date('Y-m-d');

        // "Anterior / Próximo" dentro da turma, pulando quem está ausente (menos cliques na hora da rotina).
        $turmaAlunos = array_values(array_filter(
            Chamada::doDia(AccessControl::alunosPermitidos($user), $hoje)['alunos'],
            fn ($a) => (int) $a['turma_id'] === (int) $aluno['turma_id']
        ));
        $pos = array_search($id, array_map(fn ($a) => (int) $a['id'], $turmaAlunos), true);
        $anterior = $proximo = null;
        if ($pos !== false) {
            for ($i = $pos - 1; $i >= 0 && $anterior === null; $i--) {
                $anterior = $turmaAlunos[$i]['estado'] !== 'ausente' ? (int) $turmaAlunos[$i]['id'] : null;
            }
            for ($i = $pos + 1; $i < count($turmaAlunos) && $proximo === null; $i++) {
                $proximo = $turmaAlunos[$i]['estado'] !== 'ausente' ? (int) $turmaAlunos[$i]['id'] : null;
            }
        }

        $this->view('rotina/aluno', [
            'aluno'      => $aluno,
            'estado'     => Chamada::estadoEfetivo([$id], $hoje)[$id],
            'rotina'     => Rotina::doDia($id, $hoje),
            'atividades' => Rotina::atividades(),
            'anterior'   => $anterior,
            'proximo'    => $proximo,
            'alertaSaude' => FichaSaude::alertaDe($id),
            'falta'      => AvisoFalta::doDia([$id], $hoje)[$id] ?? null,
        ]);
    }

    /** Grava um campo e devolve a rotina inteira: a tela sempre se redesenha com o que o servidor guardou. */
    public function salvar(int $id): void
    {
        $user = Auth::requireRole('admin', 'professor');
        csrf_check();
        if (!AccessControl::podeVerAluno($user, $id)) {
            $this->json(['ok' => false, 'erro' => 'Sem acesso a este aluno.'], 403);
        }
        $hoje = date('Y-m-d');
        if (Chamada::estadoEfetivo([$id], $hoje)[$id]['estado'] === 'ausente') {
            $this->json(['ok' => false, 'erro' => 'Aluno ausente hoje. Marque a presença na Chamada antes.'], 409);
        }
        $aluno = Aluno::buscar($id);
        $campo = (string) ($_POST['campo'] ?? '');
        $valor = mb_substr((string) ($_POST['valor'] ?? ''), 0, 2000);

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            if ($campo === 'atividade') {
                Rotina::alternarAtividade($id, $hoje, (int) $user['id'], (int) $valor, input_bool('ativa') === 1);
            } else {
                Rotina::salvar($id, $hoje, (int) $user['id'], $campo, $valor);
            }
            $rotina = Rotina::doDia($id, $hoje);
            $this->avisar($id, (string) $aluno['nome'], $campo, $rotina);
            $pdo->commit();
        } catch (InvalidArgumentException $e) {
            $pdo->rollBack();
            $this->json(['ok' => false, 'erro' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        $this->json(['ok' => true, 'rotina' => Rotina::paraCliente($rotina)]);
    }

    /**
     * Só alimentação e sono avisam o responsável (humor, hidratação etc. ficam só na tela).
     * Corrigir o registro atualiza o aviso do dia; limpar retira o aviso ainda não lido.
     */
    private function avisar(int $alunoId, string $nomeAluno, string $campo, array $r): void
    {
        $nome = primeiro_nome($nomeAluno);

        if ($campo === 'alimentacao') {
            if ($r['alimentacao'] === null) {
                Notificacao::retirarDoDia($alunoId, 'rotina', 'Alimentação');
                return;
            }
            Notificacao::publicarDoDia($alunoId, 'rotina', 'Alimentação', match ($r['alimentacao']) {
                'comeu_bem'   => "$nome comeu bem hoje.",
                'comeu_pouco' => "$nome comeu pouco hoje.",
                default       => "$nome não comeu hoje.",
            });
            return;
        }

        if (in_array($campo, ['sono_status', 'sono_inicio', 'sono_fim'], true)) {
            if ($r['sono_status'] === 'nao_dormiu') {
                Notificacao::publicarDoDia($alunoId, 'sono', 'Sono', "$nome não dormiu hoje.");
            } elseif ($r['sono_status'] === 'dormiu' && $r['sono_inicio'] && $r['sono_fim']) {
                // só avisa com o sono completo: não manda "dormiu às 13:10" com a criança ainda dormindo
                Notificacao::publicarDoDia($alunoId, 'sono', 'Sono', "$nome dormiu das {$r['sono_inicio']} às {$r['sono_fim']}.");
            } else {
                Notificacao::retirarDoDia($alunoId, 'sono', 'Sono');
            }
        }
    }
}
