<?php
// "MÉTODO /caminho" => "Controller@acao"
// {id} captura números. Tudo que não estiver aqui responde 404.
return [
    'GET /'            => 'DashboardController@index',
    'GET /login'       => 'AuthController@loginForm',
    'POST /login'      => 'AuthController@login',
    'POST /logout'     => 'AuthController@logout',
    // Senhas: troca obrigatória do 1º acesso + "esqueci minha senha" (link por e-mail)
    'GET /senha/trocar'      => 'SenhaController@trocarForm',
    'POST /senha/trocar'     => 'SenhaController@trocar',
    'GET /senha/esqueci'     => 'SenhaController@esqueciForm',
    'POST /senha/esqueci'    => 'SenhaController@esqueci',
    'GET /senha/redefinir'   => 'SenhaController@redefinirForm',   // ?t=token
    'POST /senha/redefinir'  => 'SenhaController@redefinir',
    'GET /alunos'      => 'AlunoController@index',
    'GET /alunos/{id}' => 'AlunoController@show',

    // ---- Cadastros (somente admin) ----
    // Alunos
    'GET /alunos/novo'                                   => 'AlunoController@create',
    'POST /alunos'                                       => 'AlunoController@store',
    'GET /alunos/{id}/editar'                            => 'AlunoController@edit',
    'POST /alunos/{id}'                                  => 'AlunoController@update',
    'POST /alunos/{id}/ativo'                            => 'AlunoController@ativo',
    'POST /alunos/{id}/vinculos'                         => 'AlunoController@vincular',
    'POST /alunos/{id}/vinculos/{vinculo}'               => 'AlunoController@atualizarVinculo',
    'POST /alunos/{id}/vinculos/{vinculo}/remover'       => 'AlunoController@removerVinculo',
    // Ficha de saúde e emergência (ver: quem vê o aluno; editar: admin e responsável)
    'GET /alunos/{id}/saude'                             => 'FichaController@show',
    'GET /alunos/{id}/saude/editar'                      => 'FichaController@edit',
    'POST /alunos/{id}/saude'                            => 'FichaController@update',
    // Turmas
    'GET /turmas'               => 'TurmaController@index',
    'GET /turmas/novo'          => 'TurmaController@create',
    'POST /turmas'              => 'TurmaController@store',
    'GET /turmas/{id}/editar'   => 'TurmaController@edit',
    'POST /turmas/{id}'         => 'TurmaController@update',
    'POST /turmas/{id}/ativo'   => 'TurmaController@ativo',
    // Pessoas (responsáveis e autorizados) + QR Code
    'GET /pessoas'              => 'PessoaController@index',
    'GET /pessoas/novo'         => 'PessoaController@create',
    'POST /pessoas'             => 'PessoaController@store',
    'GET /pessoas/{id}'         => 'PessoaController@show',
    'GET /pessoas/{id}/editar'  => 'PessoaController@edit',
    'POST /pessoas/{id}'        => 'PessoaController@update',
    'POST /pessoas/{id}/ativo'  => 'PessoaController@ativo',
    'POST /pessoas/{id}/excluir' => 'PessoaController@excluir',
    'POST /pessoas/{id}/qr'     => 'PessoaController@regenerarQr',
    'GET /pessoas/{id}/cartao'  => 'PessoaController@cartao',
    // Responsável logado: o próprio QR
    'GET /meu-qr'               => 'PessoaController@meuQr',
    // ---- Sprint 4 ----
    // Portaria (somente admin): ler QR -> confirmar -> registrar
    'GET /portaria'             => 'PortariaController@index',
    'POST /portaria/ler'        => 'PortariaController@ler',
    'GET /portaria/confirmar'   => 'PortariaController@confirmar',
    'POST /portaria/registrar'  => 'PortariaController@registrar',
    'POST /portaria/forcar'     => 'PortariaController@forcar',
    // Chamada do dia (admin e professor)
    'GET /chamada'              => 'ChamadaController@index',
    // Sprint 5: ajuste manual da chamada (admin e professor)
    'POST /chamada/ajuste'      => 'ChamadaController@ajustar',
    // Aviso de falta pelo responsável (aparece na chamada)
    'GET /faltas'               => 'FaltaController@index',
    'POST /faltas'              => 'FaltaController@store',
    'POST /faltas/{id}/cancelar' => 'FaltaController@cancelar',
    // Sprint 6: rotina diária (admin e professor)
    'GET /rotina'               => 'RotinaController@index',
    'GET /rotina/{id}'          => 'RotinaController@aluno',
    'POST /rotina/{id}'         => 'RotinaController@salvar',
    // Sprint 7: saúde — ocorrências e medicamentos
    'GET /saude'                           => 'SaudeController@index',
    'GET /ocorrencias'                     => 'OcorrenciaController@index',   // todos (responsável só lê)
    'GET /ocorrencias/novo'                => 'OcorrenciaController@create',  // admin e professor
    'POST /ocorrencias'                    => 'OcorrenciaController@store',
    'GET /ocorrencias/{id}'                => 'OcorrenciaController@show',
    'GET /ocorrencias/{id}/imprimir'       => 'OcorrenciaController@imprimir',     // folha A4 para assinar/arquivar
    'POST /ocorrencias/{id}/ciente'        => 'OcorrenciaController@ciente',       // responsável, pelo sistema
    'POST /ocorrencias/{id}/ciente-papel'  => 'OcorrenciaController@cientePapel',  // equipe: assinou no papel
    'GET /ocorrencias/{id}/foto/{foto}'    => 'OcorrenciaController@foto',
    'GET /ocorrencias/{id}/assinatura/{ciente}' => 'OcorrenciaController@assinatura',
    'GET /medicamentos'                    => 'MedicamentoController@index',
    'GET /medicamentos/aluno/{id}'         => 'MedicamentoController@aluno',
    'GET /medicamentos/aluno/{id}/novo'    => 'MedicamentoController@create',
    'POST /medicamentos/aluno/{id}'        => 'MedicamentoController@store',
    'GET /medicamentos/{id}/editar'        => 'MedicamentoController@edit',
    'POST /medicamentos/{id}'              => 'MedicamentoController@update',
    'POST /medicamentos/{id}/ativo'        => 'MedicamentoController@ativo',
    'GET /medicamentos/{id}/administrar'   => 'MedicamentoController@administrarForm',
    'POST /medicamentos/{id}/administrar'  => 'MedicamentoController@administrar',
    'GET /medicamentos/{id}/receita'       => 'MedicamentoController@receita',   // abre a receita (quem pode ver o aluno)
    // Notificações no app (responsável) — Sprint 8: central completa
    'GET /notificacoes'               => 'NotificacaoController@index',
    'GET /notificacoes/contagem'      => 'NotificacaoController@contagem',
    'POST /notificacoes/lidas'        => 'NotificacaoController@marcarTodas',
    'GET /notificacoes/preferencias'  => 'NotificacaoController@preferencias',
    'POST /notificacoes/preferencias' => 'NotificacaoController@salvarPreferencias',
    'POST /notificacoes/{id}/abrir'   => 'NotificacaoController@abrir',
    // PWA: avisos no celular (Web Push) — o aparelho se inscreve / cancela / pede um teste
    'POST /push/inscrever'            => 'PushController@inscrever',
    'POST /push/cancelar'             => 'PushController@cancelar',
    'POST /push/teste'                => 'PushController@teste',
    'POST /push/erro'                 => 'PushController@erro',
    'GET /push/diagnostico'           => 'PushController@diagnostico',      // admin
    'POST /push/diagnostico/teste'    => 'PushController@diagnosticoTeste', // admin
    // ---- Sprint 9: mural (feed) + agenda ----
    'GET /mural'                => 'FeedController@index',
    'GET /mural/mais'           => 'FeedController@mais',
    'GET /mural/novas'          => 'FeedController@novas',
    'GET /mural/contagem'       => 'FeedController@contagem',
    'GET /mural/agenda'         => 'FeedController@agenda',
    'GET /mural/novo'           => 'FeedController@create',   // admin e professor
    'POST /mural'               => 'FeedController@store',
    'GET /mural/{id}'           => 'FeedController@show',
    'POST /mural/{id}/curtir'   => 'FeedController@curtir',
    'POST /mural/{id}/fixar'    => 'FeedController@fixar',    // admin
    'POST /mural/{id}/apagar'   => 'FeedController@apagar',   // admin ou professor autor
    // Relatórios (admin e professor; professor vê só as turmas dele)
    'GET /relatorios'           => 'RelatorioController@index',   // ?aba=frequencia|saude|portaria&de=&ate=&turma=
    'GET /relatorios/imprimir'  => 'RelatorioController@imprimir', // relatório completo para imprimir/PDF
    'GET /relatorios/xlsx'      => 'RelatorioController@xlsx',     // planilha Excel com todos os dados
    'GET /relatorios/csv'       => 'RelatorioController@csv',      // o mesmo em CSV
    // Financeiro (admin; só com FINANCEIRO_ATIVO=1)
    'GET /financeiro'                    => 'FinanceiroController@inicio',
    'GET /financeiro/exportar'           => 'FinanceiroController@exportar',
    'GET /financeiro/planos'             => 'FinanceiroController@planos',
    'POST /financeiro/planos'            => 'FinanceiroController@salvarPlano',
    'POST /financeiro/planos/{id}/ativo' => 'FinanceiroController@alternarPlano',

    'GET /financeiro/contratos'                => 'FinanceiroController@contratos',
    'POST /financeiro/contratos'               => 'FinanceiroController@salvarContrato',
    'POST /financeiro/contratos/{id}/encerrar' => 'FinanceiroController@encerrarContrato',

    'GET /financeiro/cobrancas'                => 'FinanceiroController@cobrancas',
    'POST /financeiro/cobrancas/gerar'         => 'FinanceiroController@gerarCobrancas',
    'POST /financeiro/cobrancas/{id}/baixa'    => 'FinanceiroController@baixar',
    'POST /financeiro/cobrancas/{id}/estornar' => 'FinanceiroController@estornar',
    'POST /financeiro/cobrancas/{id}/cancelar' => 'FinanceiroController@cancelarCobranca',

    'GET /mensalidades'              => 'FinanceiroController@minhas',
    'GET /mensalidades/{id}'         => 'FinanceiroController@minhas',   // destino do push
    'GET /financeiro/relatorio'      => 'FinanceiroController@relatorio',
    'POST /financeiro/lembretes'     => 'FinanceiroController@lembrar',

    'POST /financeiro/cobrancas/{id}/emitir' => 'FinanceiroController@emitir',
    'POST /webhook/asaas'                    => 'WebhookController@asaas',

    'POST /financeiro/cobrancas/lembrar'       => 'FinanceiroController@lembrarLista',
    'POST /financeiro/cobrancas/{id}/lembrar'  => 'FinanceiroController@lembrarCobranca',
    'POST /financeiro/cobrancas/avulsa'      => 'FinanceiroController@avulsa',
    'POST /financeiro/cobrancas/{id}/editar' => 'FinanceiroController@editarCobranca',
    'GET /financeiro/encargos'               => 'FinanceiroController@encargos',
    'POST /financeiro/encargos'              => 'FinanceiroController@salvarEncargos',

    // Atalho dos cadastros (admin)
    'GET /cadastros'            => 'DashboardController@cadastros',

    // Acessos (professor / responsável)
    'GET /usuarios'              => 'UsuarioController@index',
    'GET /usuarios/novo'         => 'UsuarioController@create',
    'POST /usuarios'             => 'UsuarioController@store',
    'GET /usuarios/{id}/editar'  => 'UsuarioController@edit',
    'POST /usuarios/{id}'        => 'UsuarioController@update',
    'POST /usuarios/{id}/ativo'  => 'UsuarioController@ativo',
];
