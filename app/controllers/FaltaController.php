<?php
declare(strict_types=1);

/**
 * Aviso de falta pelo responsável.
 *  GET  /faltas                 formulário + avisos já enviados (?aluno= pré-marca a criança)
 *  POST /faltas                 envia (uma ou mais crianças, mesmo período)
 *  POST /faltas/{id}/cancelar   desfaz (a criança acabou vindo, aviso por engano)
 * O aviso aparece na chamada, na rotina e no painel da equipe. A chamada em si não muda.
 */
class FaltaController extends Controller
{
    public function index(): void
    {
        $user = Auth::requireRole('responsavel');
        $permitidos = AccessControl::alunosPermitidos($user);
        $pre = (int) ($_GET['aluno'] ?? 0);
        $this->form($user, $permitidos, [
            'alunos'   => in_array($pre, $permitidos, true) ? [$pre] : (count($permitidos) === 1 ? $permitidos : []),
            'inicio'   => date('Y-m-d'),
            'fim'      => date('Y-m-d'),
            'motivo'   => '',
            'mensagem' => '',
            'varios'   => false,
        ], []);
    }

    public function store(): void
    {
        $user = Auth::requireRole('responsavel');
        csrf_check();
        $permitidos = AccessControl::alunosPermitidos($user);
        $hoje = date('Y-m-d');

        $old = [
            'alunos'   => array_values(array_unique(array_map('intval', (array) ($_POST['alunos'] ?? [])))),
            'inicio'   => input_str('inicio', 10),
            'fim'      => input_str('fim', 10),
            'motivo'   => input_str('motivo', 20),
            'mensagem' => input_str('mensagem', 255),
            'varios'   => input_bool('varios') === 1,
        ];
        if (!$old['varios']) {
            $old['fim'] = $old['inicio'];
        }
        $erros = [];

        // Criança vem do formulário: nunca confiar sem checar contra a lista permitida.
        $old['alunos'] = array_values(array_intersect($old['alunos'], $permitidos));
        if (!$old['alunos']) {
            $erros['alunos'] = 'Escolha a criança.';
        }
        if (!isset(AvisoFalta::MOTIVOS[$old['motivo']])) {
            $erros['motivo'] = 'Escolha o motivo.';
        } elseif ($old['motivo'] === 'outro' && $old['mensagem'] === '') {
            $erros['mensagem'] = 'Conte rapidamente o motivo.';
        }

        $ini = $this->data($old['inicio']);
        $fim = $this->data($old['fim']);
        $limite = date('Y-m-d', strtotime('+' . AvisoFalta::DIAS_A_FRENTE . ' days'));
        if (!$ini || $ini < $hoje) {
            $erros['inicio'] = 'Escolha hoje ou um dia que ainda vai chegar.';
        } elseif ($ini > $limite) {
            $erros['inicio'] = 'Dá para avisar com até ' . AvisoFalta::DIAS_A_FRENTE . ' dias de antecedência.';
        } elseif (!$fim || $fim < $ini) {
            $erros['fim'] = 'O último dia não pode ser antes do primeiro.';
        } elseif ((strtotime($fim) - strtotime($ini)) / 86400 >= AvisoFalta::MAX_DIAS) {
            $erros['fim'] = 'Um aviso cobre no máximo ' . AvisoFalta::MAX_DIAS . ' dias.';
        }

        if (!$erros) {
            $estados = $ini === $hoje ? Chamada::estadoEfetivo($old['alunos'], $hoje) : [];
            foreach ($old['alunos'] as $aid) {
                $nome = primeiro_nome((string) Aluno::buscar($aid)['nome']);
                if (isset($estados[$aid]) && $estados[$aid]['estado'] !== 'ausente') {
                    $erros['alunos'] = "$nome já passou pela portaria hoje. Para avisar de outro dia, mude a data.";
                    break;
                }
                if ($s = AvisoFalta::sobreposto($aid, $ini, $fim)) {
                    $erros['alunos'] = "$nome já tem falta avisada para " . AvisoFalta::periodo($s) . '. Cancele aquele aviso para mandar outro.';
                    break;
                }
            }
        }

        if ($erros) {
            $this->form($user, $permitidos, $old, $erros);
            return;
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            foreach ($old['alunos'] as $aid) {
                AvisoFalta::criar($aid, $ini, $fim, $old['motivo'], $old['mensagem'] ?: null, (int) $user['id']);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        flash('Aviso enviado. A professora vai ver na chamada' . ($old['motivo'] === 'doente' ? '. Melhoras! 💙' : '.'));
        $this->redirect('faltas');
    }

    public function cancelar(int $id): void
    {
        $user = Auth::requireRole('responsavel');
        csrf_check();
        $f = AvisoFalta::buscar($id, AccessControl::alunosPermitidos($user)) ?? Controller::renderError(404);
        if ($f['cancelado_em'] || $f['dia_fim'] < date('Y-m-d')) {
            flash('Este aviso não pode mais ser cancelado.', 'erro');
            $this->redirect('faltas');
        }
        AvisoFalta::cancelar($id, (int) $user['id']);
        flash('Aviso de falta cancelado.');
        $this->redirect('faltas');
    }

    // ---------- internos ----------

    private function form(array $user, array $permitidos, array $old, array $erros): void
    {
        $this->view('faltas/index', [
            'filhos'  => Aluno::listar($permitidos),
            'avisos'  => AvisoFalta::recentes($permitidos),
            'old'     => $old,
            'erros'   => $erros,
        ]);
    }

    private function data(string $d): ?string
    {
        $dt = DateTime::createFromFormat('!Y-m-d', $d);
        return $dt && $dt->format('Y-m-d') === $d ? $d : null;
    }
}
