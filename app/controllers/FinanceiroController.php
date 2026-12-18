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

    public function inicio(): void
    {
        $this->exigir();
        $comp = $this->mes($_GET['mes'] ?? '');
        $this->view('financeiro/index', ['comp' => $comp, 'resumo' => FinCobranca::resumo($comp), 'planos' => FinPlano::listar()]);
    }

    /** CSV simples (abre no Excel). mes vazio = todos os meses. */
    public function exportar(): void
    {
        $this->exigir();
        $mes = $this->filtroMes($_GET['mes'] ?? '');
        $linhas = FinCobranca::listar($mes, $this->filtros());
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="financeiro-' . ($mes ?? 'geral') . '.csv"');
        $o = fopen('php://output', 'w');
        fwrite($o, "\xEF\xBB\xBF");
        $seguro = static fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : $v;   // evita fórmula no Excel
        fputcsv($o, ['Mês', 'Aluno', 'Responsável', 'Plano', 'Descrição', 'Valor', 'Vencimento', 'Situação', 'Pago em', 'Valor pago', 'Forma'], ';');
        foreach ($linhas as $l) {
            $sit = $l['status'] === 'aberta' ? ($l['vencimento'] < date('Y-m-d') ? 'Atrasada' : 'A vencer') : ucfirst($l['status']);
            fputcsv($o, [
                $l['competencia'], $seguro($l['aluno']), $seguro($l['responsavel']), $seguro($l['plano']), $seguro((string) $l['descricao']),
                number_format((float) $l['valor'], 2, ',', ''), date('d/m/Y', strtotime($l['vencimento'])), $sit,
                $l['pago_em'] ? date('d/m/Y', strtotime($l['pago_em'])) : '',
                $l['valor_pago'] !== null ? number_format((float) $l['valor_pago'], 2, ',', '') : '', $l['forma'] ?? '',
            ], ';');
        }
        fclose($o);
        exit;
    }

    private function filtros(): array
    {
        return [
            'status' => isset(FinCobranca::STATUS[(string) ($_GET['status'] ?? '')]) ? (string) ($_GET['status'] ?? '') : '',
            'plano' => (int) ($_GET['plano'] ?? 0),
            'q' => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 60),
        ];
    }

    private function filtroMes(mixed $v): ?string
    {
        return is_string($v) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $v) ? $v : null;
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

    public function cobrancas(): void
    {
        $this->exigir();
        $comp = $this->mes($_GET['mes'] ?? '');
        $f = $this->filtros();
        $this->view('financeiro/cobrancas', ['comp' => $comp, 'f' => $f, 'planos' => FinPlano::listar(), 'cobrancas' => FinCobranca::listar($comp, $f),
            'contratos' => array_filter(FinContrato::listar(), fn ($c) => !$c['fim'])]);
    }

    public function gerarCobrancas(): void
    {
        $this->exigir();
        csrf_check();
        $comp = $this->mes($_POST['mes'] ?? '');
        $n = FinCobranca::gerar($comp);
        flash($n ? "$n cobrança(s) gerada(s)." : 'Nada novo para gerar neste mês.');
        $this->voltar($comp);
    }

    public function baixar(int $id): void
    {
        $this->exigir();
        csrf_check();
        $valor = str_replace(' ', '', input_str('valor', 15));
        if (str_contains($valor, ',')) {
            $valor = str_replace(['.', ','], ['', '.'], $valor);
        }
        $data = input_str('data', 10);
        $d = DateTime::createFromFormat('Y-m-d', $data);
        $forma = input_str('forma', 20);
        if (!preg_match('/^\d{1,7}(\.\d{1,2})?$/', $valor) || (float) $valor <= 0
            || !$d || $d->format('Y-m-d') !== $data || $data > date('Y-m-d') || !isset(FinCobranca::FORMAS[$forma])) {
            flash('Confira valor, data e forma de pagamento.', 'erro');
        } elseif (!$this->tirarDoGateway($id)) {
            // o aviso de erro já foi definido
        } elseif (FinCobranca::baixar($id, $valor, $data, $forma, (int) Auth::user()['id'])) {
            flash('Pagamento registrado.');
        } else {
            flash('Essa cobrança não está mais em aberto.', 'erro');
        }
        $this->voltar($this->mes($_POST['mes'] ?? ''));
    }

    public function estornar(int $id): void
    {
        $this->exigir();
        csrf_check();
        $ok = FinCobranca::estornar($id, (int) Auth::user()['id']);
        flash($ok ? 'Baixa estornada.' : 'Não há baixa para estornar.', $ok ? 'ok' : 'erro');
        $this->voltar($this->mes($_POST['mes'] ?? ''));
    }

    public function cancelarCobranca(int $id): void
    {
        $this->exigir();
        csrf_check();
        if (!$this->tirarDoGateway($id)) {
            $this->voltar($this->mes($_POST['mes'] ?? ''));
        }
        $ok = FinCobranca::cancelar($id, (int) Auth::user()['id']);
        flash($ok ? 'Cobrança cancelada.' : 'Só dá para cancelar cobrança em aberto.', $ok ? 'ok' : 'erro');
        $this->voltar($this->mes($_POST['mes'] ?? ''));
    }

    public function minhas(int $id = 0): void
    {
        $user = Auth::requireRole('responsavel');
        if ((string) env('FINANCEIRO_ATIVO', '0') !== '1') {
            Controller::renderError(404);
        }
        $this->view('financeiro/minhas', ['cobrancas' => FinCobranca::doResponsavel((int) $user['id'])]);
    }

    public function relatorio(): void
    {
        $this->exigir();
        $comp = $this->mes($_GET['mes'] ?? '');
        $this->view('financeiro/relatorio', [
            'comp' => $comp, 'resumo' => FinCobranca::resumo($comp), 'devedores' => FinCobranca::inadimplentes(),
        ]);
    }

    public function lembrar(): void
    {
        $this->exigir();
        csrf_check();
        $n = FinCobranca::lembrar();
        flash($n ? "$n lembrete(s) enviado(s)." : 'Nenhum lembrete novo para hoje.');
        $this->redirect('financeiro/relatorio');
    }

    public function emitir(int $id): void
    {
        $this->exigir();
        csrf_check();
        $cob = FinCobranca::buscar($id) ?? Controller::renderError(404);
        $gw = $this->gateway();
        if (!$gw || $cob['status'] !== 'aberta') {
            flash('Gateway não configurado ou cobrança fora de aberto.', 'erro');
        } else {
            try {
                $r = $gw->emitir($cob);
                FinCobranca::setGateway($id, $r['id'], $r['url']);
                flash('Link de pagamento gerado.');
            } catch (RuntimeException $e) {
                flash($e->getMessage(), 'erro');
            }
        }
        $this->voltar($cob['competencia']);
    }

    private function gateway(): ?GatewayPagamento
    {
        return env('FIN_GATEWAY', '') === 'asaas' ? new AsaasGateway() : null;
    }

    /** Antes de baixa manual ou cancelamento: remove do provedor para ninguém pagar duas vezes. */
    private function tirarDoGateway(int $id): bool
    {
        $cob = FinCobranca::buscar($id);
        if (!$cob || $cob['status'] !== 'aberta' || !$cob['gateway_id']) {
            return true;
        }
        try {
            $gw = $this->gateway() ?? throw new RuntimeException('Gateway desligado.');
            $gw->cancelar($cob['gateway_id']);
            FinCobranca::setGateway($id, null, null);
            return true;
        } catch (RuntimeException $e) {
            flash('Não foi possível remover o link no gateway: ' . $e->getMessage(), 'erro');
            return false;
        }
    }

    public function editarCobranca(int $id): void
    {
        $this->exigir();
        csrf_check();
        $cob = FinCobranca::buscar($id) ?? Controller::renderError(404);
        $valor = $this->decimal('valor');
        $venc = $this->data('vencimento');
        if ($valor === null || (float) $valor <= 0 || $venc === null) {
            flash('Confira o valor e o vencimento.', 'erro');
        } elseif ($this->tirarDoGateway($id)) {
            $ok = FinCobranca::editar($id, $valor, $venc, (int) Auth::user()['id']);
            flash($ok ? 'Cobrança atualizada. Gere o Pix/boleto de novo, se usar.' : 'Só dá para alterar cobrança em aberto.', $ok ? 'ok' : 'erro');
        }
        $this->voltar($cob['competencia']);   // o mês de referência não muda
    }

    public function avulsa(): void
    {
        $this->exigir();
        csrf_check();
        $contrato = (int) ($_POST['contrato'] ?? 0);
        $abertos = array_column(array_filter(FinContrato::listar(), fn ($c) => !$c['fim']), 'id');
        $desc = input_str('descricao', 120);
        $valor = $this->decimal('valor');
        $venc = $this->data('vencimento');
        if (!in_array($contrato, array_map('intval', $abertos), true) || $desc === '' || $valor === null
            || (float) $valor <= 0 || $venc === null || $venc < date('Y-m-d')) {
            flash('Confira contrato, descrição, valor e vencimento (de hoje em diante).', 'erro');
            $this->voltar($this->mes($_POST['mes'] ?? ''));
        }
        FinCobranca::avulsa($contrato, $desc, $valor, $venc);
        flash('Cobrança avulsa criada.');
        $this->voltar(substr($venc, 0, 7));
    }

    public function encargos(): void
    {
        $this->exigir();
        $this->view('financeiro/encargos', ['config' => FinConfig::ler()]);
    }

    public function salvarEncargos(): void
    {
        $this->exigir();
        csrf_check();
        $multa = $this->decimal('multa');
        $juros = $this->decimal('juros');
        if ($multa === null || $juros === null || (float) $multa > 2 || (float) $juros > 1) {
            flash('Use multa de até 2% e juros de até 1% ao mês.', 'erro');
        } else {
            FinConfig::salvar($multa, $juros);
            flash('Encargos salvos.');
        }
        $this->redirect('financeiro/encargos');
    }

    private function decimal(string $campo): ?string
    {
        $v = str_replace(' ', '', input_str($campo, 15));
        if (str_contains($v, ',')) {
            $v = str_replace(['.', ','], ['', '.'], $v);
        }
        return preg_match('/^\d{1,7}(\.\d{1,2})?$/', $v) ? $v : null;
    }

    private function data(string $campo): ?string
    {
        $v = input_str($campo, 10);
        $d = DateTime::createFromFormat('Y-m-d', $v);
        return $d && $d->format('Y-m-d') === $v ? $v : null;
    }

    public function lembrarCobranca(int $id): void
    {
        $this->exigir();
        csrf_check();
        $n = FinCobranca::lembrar([$id]);
        flash($n ? 'Lembrete enviado ao responsável.' : 'Não enviado: já avisado hoje, cobrança fora de aberto ou responsável sem acesso ao app.', $n ? 'ok' : 'erro');
        $this->voltarFiltros();
    }

    public function lembrarLista(): void
    {
        $this->exigir();
        csrf_check();
        $ids = array_filter(array_map('intval', (array) ($_POST['ids'] ?? [])));
        $n = FinCobranca::lembrar($ids);
        $sem = count($ids) - $n;
        flash($n ? "$n lembrete(s) enviado(s)." . ($sem > 0 ? " $sem sem envio (já avisados hoje ou sem acesso ao app)." : '') : 'Nenhum lembrete enviado: todos já foram avisados hoje ou não têm acesso ao app.', $n ? 'ok' : 'erro');
        $this->voltarFiltros();
    }

    private function voltarFiltros(): void
    {
        $qs = ['mes' => $this->mes($_POST['mes'] ?? '')];
        foreach (['status', 'plano', 'q'] as $k) {
            if (($v = trim((string) ($_POST[$k] ?? ''))) !== '') {
                $qs[$k] = mb_substr($v, 0, 60);
            }
        }
        $this->redirect('financeiro/cobrancas?' . http_build_query($qs));
    }

    private function mes(mixed $v): string
    {
        return is_string($v) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $v) ? $v : date('Y-m');
    }

    private function voltar(string $comp): void
    {
        $this->redirect('financeiro/cobrancas?mes=' . $comp);
    }

    private function tela(?array $plano, ?string $erro = null): void
    {
        $this->view('financeiro/planos', ['planos' => FinPlano::listar(), 'plano' => $plano, 'erro' => $erro]);
    }
}
