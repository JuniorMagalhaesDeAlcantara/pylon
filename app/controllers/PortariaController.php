<?php
declare(strict_types=1);

/**
 * Portaria: SÓ o admin opera. Toda entrada e toda saída exigem a leitura de um QR válido.
 *
 *  1) POST /portaria/ler       valida o QR e guarda "esta pessoa foi lida agora" na sessão (vale 2 min)
 *  2) GET  /portaria/confirmar mostra as crianças que ESTA pessoa pode trazer/retirar
 *  3) POST /portaria/registrar grava (o servidor decide entrada/saída pelo estado do aluno)
 *     POST /portaria/forcar    saída de quem não tem entrada hoje (só admin, fica marcada como forçada)
 *
 * Sem leitura recente não existe registro: o POST sozinho não basta.
 */
class PortariaController extends Controller
{
    private const VALIDADE_SEG = 120;

    public function index(): void
    {
        Auth::requireRole('admin');
        $hoje = date('Y-m-d');
        $cham = Chamada::doDia(AccessControl::alunosPermitidos(Auth::user()), $hoje);
        $this->view('portaria/index', ['resumo' => $cham['resumo'], 'recentes' => Movimentacao::recentes($hoje)]);
    }

    public function ler(): void
    {
        Auth::requireRole('admin');
        csrf_check();
        unset($_SESSION['scan']);

        $pessoa = Pessoa::buscarPorQr(trim(mb_substr((string) ($_POST['qr'] ?? ''), 0, 120)));
        if (!$pessoa) {
            flash('QR Code inválido, desconhecido ou de cadastro inativo.', 'erro');
            $this->redirect('portaria');
        }
        // Sem nenhuma criança autorizada (desvinculada, sem "pode buscar" ou aluno inativo), o QR não vale.
        if (!Movimentacao::criancasAutorizadas((int) $pessoa['id'])) {
            flash('QR recusado: ' . $pessoa['nome'] . ' não está autorizada a trazer ou buscar nenhuma criança.', 'erro');
            $this->redirect('portaria');
        }
        $_SESSION['scan'] = ['pessoa_id' => (int) $pessoa['id'], 'at' => time()];
        $this->redirect('portaria/confirmar');
    }

    public function confirmar(): void
    {
        Auth::requireRole('admin');
        $pessoa = $this->pessoaLida();

        $criancas = Movimentacao::criancasAutorizadas((int) $pessoa['id']);
        $estados = Movimentacao::estadoDoDia(array_map(fn ($c) => (int) $c['id'], $criancas), date('Y-m-d'));
        foreach ($criancas as &$c) {
            $c += $estados[(int) $c['id']];
            $c['acao'] = Movimentacao::acaoSugerida($c);
        }
        unset($c);

        $restante = max(0, self::VALIDADE_SEG - (time() - (int) $_SESSION['scan']['at']));
        $this->view('portaria/confirmar', ['pessoa' => $pessoa, 'criancas' => $criancas, 'restante' => $restante]);
    }

    public function registrar(): void
    {
        $user = Auth::requireRole('admin');
        csrf_check();
        $pessoa = $this->pessoaLida();

        // Só crianças desta pessoa: o ID que vem do formulário nunca é confiado sozinho.
        $autorizadas = [];
        foreach (Movimentacao::criancasAutorizadas((int) $pessoa['id']) as $c) {
            $autorizadas[(int) $c['id']] = $c;
        }
        $estados = Movimentacao::estadoDoDia(array_keys($autorizadas), date('Y-m-d'));

        $feitos = [];
        $pulados = [];
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            foreach ((array) ($_POST['itens'] ?? []) as $item) {
                if (!is_string($item) || !preg_match('/^(\d+):(entrada|saida)$/', $item, $m)) {
                    continue;
                }
                $alunoId = (int) $m[1];
                $crianca = $autorizadas[$alunoId] ?? null;
                if (!$crianca) {
                    continue; // não é criança desta pessoa (ou já tratada neste envio)
                }
                unset($autorizadas[$alunoId]);

                // Guarda contra toque duplo / tela velha: só grava se a ação enviada
                // ainda é a que o estado atual pede (senão uma entrada viraria entrada+saída).
                if ($m[2] !== Movimentacao::acaoSugerida($estados[$alunoId])) {
                    $pulados[] = primeiro_nome($crianca['nome']);
                    continue;
                }
                $this->gravar($user, $pessoa, $crianca, $m[2], false, null);
                $feitos[] = primeiro_nome($crianca['nome']) . ($m[2] === 'entrada' ? ' (entrada)' : ' (saída)');
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        if (!$feitos) {
            flash($pulados
                ? 'Nada foi registrado: a situação de ' . implode(', ', $pulados) . ' mudou. Confira abaixo.'
                : 'Selecione ao menos uma criança.', 'erro');
            $this->redirect('portaria/confirmar');
        }
        unset($_SESSION['scan']); // uma leitura vale para um registro
        flash('Registrado às ' . date('H:i') . ': ' . implode(', ', $feitos) . '.'
            . ($pulados ? ' Não alterado: ' . implode(', ', $pulados) . '.' : ''));
        $this->redirect('portaria');
    }

    /** Saída de quem não tem entrada hoje. Bloqueada para todos, menos para o admin que força. */
    public function forcar(): void
    {
        $user = Auth::requireRole('admin');
        csrf_check();
        $pessoa = $this->pessoaLida();

        $alunoId = (int) ($_POST['aluno_id'] ?? 0);
        $crianca = null;
        foreach (Movimentacao::criancasAutorizadas((int) $pessoa['id']) as $c) {
            if ((int) $c['id'] === $alunoId) {
                $crianca = $c;
            }
        }
        if (!$crianca) {
            flash('Essa criança não está autorizada para este QR.', 'erro');
            $this->redirect('portaria/confirmar');
        }

        $estado = Movimentacao::estadoDoDia([$alunoId], date('Y-m-d'))[$alunoId];
        if ($estado['estado'] !== 'ausente') {
            flash($estado['estado'] === 'presente'
                ? 'Essa criança está na creche: use o registro normal de saída.'
                : 'Essa criança já saiu hoje.', 'erro');
            $this->redirect('portaria/confirmar');
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $this->gravar($user, $pessoa, $crianca, 'saida', true, input_str('motivo', 255) ?: null);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        unset($_SESSION['scan']);
        flash('Saída de ' . primeiro_nome($crianca['nome']) . ' registrada sem entrada (forçada).');
        $this->redirect('portaria');
    }

    // ---------- internos ----------

    /** Grava o movimento e avisa os responsáveis (tudo dentro da transação do chamador). */
    private function gravar(array $user, array $pessoa, array $crianca, string $tipo, bool $forcado, ?string $motivo): void
    {
        $alunoId = (int) $crianca['id'];
        Movimentacao::registrar($alunoId, (int) $pessoa['id'], $tipo, (int) $user['id'], $forcado, $motivo);

        $nome = primeiro_nome($crianca['nome']);
        $hora = date('H:i');
        Notificacao::criarParaResponsaveis(
            $alunoId,
            $tipo,
            $tipo === 'entrada' ? 'Entrada registrada' : 'Saída registrada',
            $tipo === 'entrada'
                ? "$nome chegou à creche às $hora com {$pessoa['nome']}."
                : "$nome saiu da creche às $hora com {$pessoa['nome']}."
        );
    }

    /** Pessoa lida há menos de 2 min (e ainda ativa). Senão, volta para a leitura. */
    private function pessoaLida(): array
    {
        $scan = $_SESSION['scan'] ?? null;
        $pessoa = null;
        if (is_array($scan) && time() - (int) $scan['at'] <= self::VALIDADE_SEG) {
            $pessoa = Pessoa::buscar((int) $scan['pessoa_id']);
        }
        if (!$pessoa || !$pessoa['ativo']) {
            unset($_SESSION['scan']);
            flash('Leitura expirada. Leia o QR Code novamente.', 'erro');
            $this->redirect('portaria');
        }
        return $pessoa;
    }
}
