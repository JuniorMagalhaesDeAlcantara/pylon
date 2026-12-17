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

    private function tela(?array $plano, ?string $erro = null): void
    {
        $this->view('financeiro/planos', ['planos' => FinPlano::listar(), 'plano' => $plano, 'erro' => $erro]);
    }
}
