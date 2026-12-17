<?php
declare(strict_types=1);

/** Módulo financeiro (somente admin; some por completo se FINANCEIRO_ATIVO != 1). */
class FinanceiroController extends Controller
{
    private function exigir(): void
    {
        Auth::requireRole('admin');
        if ((string) env('FINANCEIRO_ATIVO', '0') !== '1') {
            Controller::renderError(404);
        }
    }

    public function planos(): void
    {
        $this->exigir();
        $this->tela(isset($_GET['editar']) ? FinPlano::buscar((int) $_GET['editar']) : null);
    }

    public function salvarPlano(): void
    {
        $this->exigir();
        csrf_check();
        $id = (int) ($_POST['id'] ?? 0) ?: null;
        $nome = input_str('nome', 80);
        $valor = str_replace(' ', '', input_str('valor', 15));
        if (str_contains($valor, ',')) {   // 1.250,50 -> 1250.50
            $valor = str_replace(['.', ','], ['', '.'], $valor);
        }
        if ($nome === '' || !preg_match('/^\d{1,7}(\.\d{1,2})?$/', $valor) || (float) $valor <= 0) {
            $this->tela(['id' => $id, 'nome' => $nome, 'valor' => null], 'Informe o nome e um valor válido (ex.: 850,00).');
            return;
        }
        FinPlano::salvar($id, $nome, $valor);
        flash('Plano salvo.');
        $this->redirect('financeiro/planos');
    }

    public function alternarPlano(int $id): void
    {
        $this->exigir();
        csrf_check();
        FinPlano::alternar($id);
        flash('Situação do plano atualizada.');
        $this->redirect('financeiro/planos');
    }

    public function contratos(): void
    {
        $this->exigir();
        $this->telaContratos();
    }

    public function salvarContrato(): void
    {
        $this->exigir();
        csrf_check();
        $vinculo = array_column(FinContrato::vinculos(), null, 'id')[(int) ($_POST['vinculo'] ?? 0)] ?? null;
        $plano = FinPlano::buscar((int) ($_POST['plano'] ?? 0));
        $desconto = str_replace(' ', '', input_str('desconto', 15)) ?: '0';
        if (str_contains($desconto, ',')) {
            $desconto = str_replace(['.', ','], ['', '.'], $desconto);
        }
        $dia = (int) ($_POST['dia'] ?? 0);
        $inicio = input_str('inicio', 10);
        $data = DateTime::createFromFormat('Y-m-d', $inicio);

        $erro = match (true) {
            !$vinculo => 'Escolha a criança e o responsável.',
            !$plano || !$plano['ativo'] => 'Escolha um plano ativo.',
            !preg_match('/^\d{1,7}(\.\d{1,2})?$/', $desconto) || (float) $desconto >= (float) $plano['valor'] => 'O desconto precisa ser menor que o valor do plano.',
            $dia < 1 || $dia > 28 => 'O vencimento deve ser entre os dias 1 e 28.',
            !$data || $data->format('Y-m-d') !== $inicio => 'Informe uma data de início válida.',
            FinContrato::temAberto((int) $vinculo['aluno_id'], (int) $vinculo['pessoa_id']) => 'Já existe um contrato aberto para essa criança e esse responsável.',
            default => null,
        };
        if ($erro) {
            $this->telaContratos($erro);
            return;
        }
        FinContrato::criar([
            'aluno_id' => $vinculo['aluno_id'], 'pessoa_id' => $vinculo['pessoa_id'], 'plano_id' => $plano['id'],
            'desconto' => $desconto, 'dia' => $dia, 'inicio' => $inicio,
        ]);
        flash('Contrato criado.');
        $this->redirect('financeiro/contratos');
    }

    public function encerrarContrato(int $id): void
    {
        $this->exigir();
        csrf_check();
        FinContrato::encerrar($id);
        flash('Contrato encerrado.');
        $this->redirect('financeiro/contratos');
    }

    private function telaContratos(?string $erro = null): void
    {
        $this->view('financeiro/contratos', [
            'contratos' => FinContrato::listar(), 'vinculos' => FinContrato::vinculos(),
            'planos' => FinPlano::listar(), 'erro' => $erro,
        ]);
    }

    private function tela(?array $plano, ?string $erro = null): void
    {
        $this->view('financeiro/planos', ['planos' => FinPlano::listar(), 'plano' => $plano, 'erro' => $erro]);
    }
}
