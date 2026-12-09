# Pylon

Gestão de creche — PHP 8.1+ (MVC simples), MySQL, PWA mobile-first.

## Rodando local

1. Crie o banco e as tabelas: importe `database/schema.sql` (phpMyAdmin ou `mysql < database/schema.sql`).
2. `cp .env.example .env` e ajuste usuário/senha do MySQL.
3. Crie o admin: `php database/seed.php "Seu Nome" voce@email.com SuaSenha`
4. Suba o servidor: `php -S localhost:8000 -t public`
5. Abra http://localhost:8000

## Estrutura

```
app/core/         Router, Database (PDO), Auth, Controller base, AccessControl
app/controllers/  Uma classe por módulo (nome do arquivo = nome da classe)
app/models/       Acesso a dados
app/views/        Telas (layouts/ = molduras)
app/helpers/      Funções globais (e(), url(), csrf_*)
config/           env.php (lê .env) e routes.php (todas as rotas num lugar só)
public/           Único diretório exposto (index.php, css, js, img)
database/         schema.sql e seed.php
storage/logs/     Logs (fora do Git)
```

## Regras do projeto

- Pastas em **minúsculo**, arquivos de classe com o **nome exato da classe** (Linux/HostGator é case-sensitive).
- Toda query que toca dado de aluno usa `AccessControl::alunosPermitidos()` / `podeVerAluno()`.
- Todo POST valida `csrf_check()`.
- Rotas só em `config/routes.php` (rastreável: da URL ao controller em um arquivo).

## Deploy HostGator

Suba o conteúdo para `public_html` (o `.htaccess` da raiz já redireciona para `public/`),
crie banco + usuário no cPanel **e vincule o usuário ao banco com todos os privilégios**,
importe o schema, ajuste `.env` com `APP_ENV=production`, e rode o seed (ou crie o admin via PHP uma vez).

## Sprint 4 — portaria, chamada do dia e avisos

**Migração (uma vez, no banco existente):** rode `database/migracao_002_portaria.sql`
(bancos novos já nascem certos pelo `schema.sql`).

Regras da portaria (`/portaria`, só admin):
- Toda **entrada e saída exigem a leitura de um QR válido** (câmera, leitor USB ou código colado). Uma leitura vale por 2 min e para um único registro.
- O sistema decide entrada ou saída pelo estado do aluno no dia: ausente/saiu → entrada; na creche → saída.
- **Saída sem entrada no dia é bloqueada.** O admin pode **forçar**; o registro fica marcado (`forcado`, `motivo`, operador).
- A pessoa do QR só movimenta as crianças dela (`aluno_pessoa.pode_buscar = 1`).
- **Presença automática:** nada é marcado à mão; `/chamada` e o painel saem das movimentações.
- Cada registro avisa os responsáveis com login (`/notificacoes`; o selo do sino atualiza a cada ~45 s).
- Data/hora dos registros vem do PHP (America/Sao_Paulo), não do `NOW()` do MySQL.
- A câmera só abre em **https** (ou localhost). No HostGator, ative o SSL gratuito no cPanel.

## Sprint 5 — presença/chamada com ajuste manual

**Migração (uma vez, no banco existente):** rode `database/migracao_003_chamada_ajustes.sql`
(bancos novos já nascem certos pelo `schema.sql`).

- A chamada (`/chamada`, admin e professor) continua **automática** pelas entradas/saídas do QR.
- Professor/admin podem **corrigir** na própria lista: *Marcar presente* (criança veio sem passar pelo QR) ou *Marcar ausente* (registro errado). *Voltar ao automático* desfaz.
- Regras: "presente" manual só vale se o aluno **não tem nenhum registro** no dia; "ausente" manual perde para um QR lido **depois** do ajuste.
- Fica registrado quem ajustou, quando e o motivo (`chamada_ajustes`, 1 por aluno/dia). Professor só ajusta alunos das turmas dele (`AccessControl`).
- O ajuste vale no painel, no perfil do aluno e na visão do responsável. A portaria segue usando o estado físico (QR) para decidir entrada/saída.

## Sprint 7 — ocorrências e medicamentos

**Migração (uma vez, no banco existente):** rode `database/migracao_005_saude.sql`
(bancos novos já nascem certos pelo `schema.sql`). Ela adiciona `'medicamento'` ao tipo das notificações,
a coluna `medicamento_administracoes.observacao` e dois índices.

**Ocorrências** (`/ocorrencias`)
- Admin e professor registram (professor só de alunos das turmas dele; o aluno precisa estar na creche hoje, já com o ajuste manual da chamada).
- Tipos: febre (temperatura obrigatória, 34–42 °C), queda, machucado, mal-estar, choro excessivo, comportamento, outro.
- Hora e professor são automáticos. O registro **não é editado nem apagado** (histórico de saúde).
- Cada ocorrência avisa os responsáveis uma vez ("... Verifique as informações no Pylon.").
- O responsável só **lê** as dos filhos (`/ocorrencias`, perfil do aluno). Acesso a registro de outro aluno responde 404.

**Medicamentos** (`/medicamentos`, `/medicamentos/aluno/{id}`)
- Admin e professor cadastram, editam e encerram (encerrar não apaga o histórico de doses).
- `/medicamentos` = o que dar hoje: pendentes primeiro, atrasados em destaque, só de quem está na creche.
- Cada dose: **Administrado** (1 toque) ou **Não administrado** (motivo obrigatório). Fica quem registrou e a hora.
- Toque duplicado (mesmo remédio e resultado em menos de 5 min) é recusado, para não duplicar o aviso.
- Cada dose avisa o responsável. O responsável vê remédios em uso e doses do dia no perfil do filho.

**Saúde** (`/saude`, item na barra do professor e atalho no painel): resumo de hoje com os dois módulos.

Atenção ao criar rotas: o nome do parâmetro do método precisa ser o do `{placeholder}` (ex.: `{id}` → `int $id`),
porque o Router passa os parâmetros por nome.

## Sprint 8 — central de notificações

**Migração (uma vez, no banco existente):** rode `database/migracao_006_central_notificacoes.sql`
(bancos novos já nascem certos pelo `schema.sql`). Ela adiciona `notificacoes.link`, um índice por filho
e a tabela `notificacao_silenciadas`.

Central do responsável (`/notificacoes`, item **Avisos** da barra):
- **Filtros:** Todas / Não lidas, por filho e por tipo (entrada, saída, alimentação, sono, ocorrência, medicamento, aviso). Agrupada por dia, 30 por página, com "Ver avisos mais antigos".
- **Leitura individual:** tocar num aviso o marca como lido e abre o item (`POST /notificacoes/{id}/abrir`). Ocorrência abre a própria ocorrência (`notificacoes.link`); os demais abrem o perfil do filho.
- **Abrir a tela não marca tudo como lido** (mudança da Sprint 4): o selo do sino só zera quando o responsável lê ou usa "Marcar todas como lidas".
- **Preferências** (`/notificacoes/preferencias`): o responsável pode desligar entrada, saída, alimentação e sono. **Ocorrência e medicamento nunca podem ser desligados** (o servidor ignora qualquer tentativa). Desligar só impede de criar o aviso; a informação continua no perfil do filho.
- **Limpeza:** avisos **já lidos** com mais de 90 dias são apagados ao abrir a central. Os não lidos nunca são apagados.
- Segurança: o filho da URL é validado contra `AccessControl`; abrir aviso de outra família não faz nada; todo POST usa `csrf_check()`.

Para criar um aviso que abre uma tela específica: `Notificacao::criarParaResponsaveis($alunoId, $tipo, $titulo, $mensagem, 'caminho/interno')`.

Fora desta sprint: mural de avisos (Sprint 9, usa o tipo `aviso`) e Web Push (Sprint 11).

## Senhas — 1º acesso obrigatório e "Esqueci minha senha"

**Migração (uma vez, no banco existente):** rode `database/migracao_008_senhas.sql`
(bancos novos já nascem certos pelo `schema.sql`). Contas que já existem **não** são forçadas a trocar.

**Troca obrigatória no 1º acesso**
- O admin continua criando os acessos em `/usuarios` com uma senha inicial. Ela é provisória (`usuarios.trocar_senha = 1`).
- No login, a pessoa cai em `/senha/trocar` e **nenhuma outra tela abre** até criar a própria senha (a barreira fica em `Auth::requireLogin()`, que todas as telas já usam).
- A nova senha precisa ter 8+ caracteres, ser confirmada e ser diferente da provisória.
- Se o admin definir uma senha nova na edição do acesso, a troca volta a ser obrigatória. A lista de acessos mostra "Aguardando 1º acesso".

**Esqueci minha senha** (`/senha/esqueci`, link na tela de login)
- A pessoa informa o e-mail e recebe um link (`/senha/redefinir?t=...`) que vale **1 hora e 1 uso**. No banco fica só o hash do token (`senha_resets`).
- A resposta é sempre a mesma, exista ou não o e-mail (não revela quem está cadastrado). Máximo de 3 pedidos por conta por hora.
- Ao trocar a senha (por aqui ou na troca obrigatória), todos os links pendentes da conta deixam de valer.
- Configure no `.env`: `APP_URL` (obrigatório em produção, o link do e-mail usa só ele) e `MAIL_FROM` (conta de e-mail do domínio criada no cPanel).
- **Local** (`APP_ENV=local`): nada é enviado; o e-mail com o link é gravado em `storage/logs/mail.log`.

## E-mail de boas-vindas

Ao criar um acesso em `/usuarios`, a opção **Enviar e-mail de boas-vindas** (marcada por padrão) manda para a pessoa:
o que é o Pylon (texto diferente para responsável e professor), o endereço, o e-mail e a senha provisória,
como entrar (troca obrigatória da senha) e o passo a passo para ter o ícone no celular:
**Android** pela página de download do APK (`APP_DOWNLOAD_URL`) e **iPhone** pelo Safari → Compartilhar → Adicionar à Tela de Início.

- Configure no `.env`: `APP_URL`, `MAIL_FROM`, `APP_INSTITUICAO` e `APP_DOWNLOAD_URL`. Sem `APP_DOWNLOAD_URL`, o trecho do Android ensina a instalar pelo Chrome (⋮ → Instalar app).
- Textos: `app/views/emails/_conteudo.php` (o HTML e o texto puro usam a mesma lista, então é só editar ali).
- **Local:** nada é enviado; o texto vai para `storage/logs/mail.log` e o HTML para `storage/logs/mail-*.html` (abra no navegador para ver como ficou).
<<<<<<< HEAD
=======
<<<<<<< HEAD
>>>>>>> d028e9cda7d8aad2384726761bc37767e3920793

## Receita médica nos medicamentos

**Migração (uma vez, no banco existente):** rode `database/migracao_009_receitas.sql`
(bancos novos já nascem certos pelo `schema.sql`).

<<<<<<< HEAD
- A **receita é opcional**: foto (JPG, PNG, WebP) ou PDF, até 8 MB. Pelo celular dá para fotografar na hora.
- O arquivo é validado pelo **conteúdo** (não pela extensão) e gravado com nome aleatório em `storage/receitas/`, **fora da pasta `public/`**: não existe link direto para ele.
- Abre só por `GET /medicamentos/{id}/receita`, para quem pode ver o aluno (`AccessControl`): admin, professor da turma e o responsável da criança. Qualquer outro recebe 404.
- Na edição, enviar um arquivo novo substitui o anterior (o antigo é apagado). Fica registrado quem enviou e quando.
- Medicamentos sem arquivo aparecem com o selo **"Sem receita"** (só informativo); dá para anexar depois, editando.
- `public/.user.ini` sobe o limite de upload do PHP para 10 MB (a HostGator lê esse arquivo). Em XAMPP/WAMP local, ajuste `upload_max_filesize` e `post_max_size` no `php.ini` se precisar.
- **Backup:** as receitas ficam só em `storage/receitas/`. Inclua essa pasta no backup junto com o banco.

## Ocorrências: fotos, ciente do responsável e impressão

**Migração (uma vez, no banco existente):** rode `database/migracao_010_ocorrencia_ciente.sql`
**antes** de usar os arquivos novos (bancos novos já nascem certos pelo `schema.sql`).

- **Fotos:** opcionais, até 3, só no momento do registro.
- **Ciente pelo sistema:** o responsável marca "Li e estou ciente"; parecer e assinatura com o dedo são opcionais.
- **Folha:** o botão **Imprimir** está sempre disponível. Sem ciente, a folha sai com espaço para parecer e assinatura; depois, a equipe marca *O responsável assinou na folha*.
- **Um ciente por ocorrência**, pelo sistema ou pela folha: os dois valem. Não há edição nem exclusão.
- A lista tem o filtro **Aguardando ciente** e períodos de até 5 anos. O admin continua vendo e imprimindo ocorrências de alunos inativos.
- **Guarda de 5 anos:** o sistema não apaga ocorrências, fotos nem cientes. Faça backup do banco **e** de `storage/ocorrencias/` e `storage/receitas/`, e guarde as folhas assinadas. Nunca apague essas pastas num deploy.
- `public/.user.ini` passou `post_max_size` para 30 MB.
=======
- No cadastro de um medicamento novo, a **receita é obrigatória**: foto (JPG, PNG, WebP) ou PDF, até 8 MB. Pelo celular dá para fotografar na hora.
- O arquivo é validado pelo **conteúdo** (não pela extensão) e gravado com nome aleatório em `storage/receitas/`, **fora da pasta `public/`**: não existe link direto para ele.
- Abre só por `GET /medicamentos/{id}/receita`, para quem pode ver o aluno (`AccessControl`): admin, professor da turma e o responsável da criança. Qualquer outro recebe 404.
- Na edição, a receita é opcional: enviar um arquivo novo substitui o anterior (o antigo é apagado). Fica registrado quem enviou e quando.
- Medicamentos cadastrados antes da migração aparecem com o selo **"Sem receita"** para a equipe; é só editar e anexar.
- `public/.user.ini` sobe o limite de upload do PHP para 10 MB (a HostGator lê esse arquivo). Em XAMPP/WAMP local, ajuste `upload_max_filesize` e `post_max_size` no `php.ini` se precisar.
- **Backup:** as receitas ficam só em `storage/receitas/`. Inclua essa pasta no backup junto com o banco.
=======
>>>>>>> 97805b77414bebb6bccd0c3bd7a219ecf39f8093
>>>>>>> d028e9cda7d8aad2384726761bc37767e3920793

## Relatórios

`/relatorios` (atalho **Relatórios** no Início) — admin e professor. Sem migração: só lê o que já existe.

- **Período:** atalhos (Este mês, Mês passado, 7 e 30 dias, Este ano) ou datas livres, até 1 ano. Filtro por turma.
- **Frequência:** presenças, faltas e % por aluno, agrupado por turma. Usa a mesma regra da Chamada (QR + ajuste manual).
  *Dia de aula* = dia em que pelo menos uma criança veio, então feriados e fins de semana não viram falta. Abaixo de 75% fica em vermelho.
  **Baixar planilha** gera um CSV (`/relatorios/csv`) que abre direto no Excel.
- **Saúde:** ocorrências por tipo, crianças com mais ocorrências, quantas aguardam ciente e remédios não dados (com o motivo).
- **Portaria** (só admin): entradas, saídas, saídas forçadas (quem retirou, quem liberou e o motivo) e nº de ajustes manuais da chamada.
- **Imprimir** usa o próprio navegador (esconde filtros e menus).
- Professor vê só as turmas dele (`AccessControl`). O admin também vê alunos já inativos que tiveram presença no período.

## Ficha de saúde e aviso de falta

**Migração (uma vez, no banco existente):** rode `database/migracao_011_ficha_saude_faltas.sql`
(bancos novos já nascem certos pelo `schema.sql`).

**Ficha de saúde e emergência** (`/alunos/{id}/saude`)
- Alergias (com marcação de **reação grave**), restrições alimentares, condições/cuidados, plano de saúde, pediatra, hospital e até 3 contatos de emergência (ordem de ligação).
- Admin e responsável preenchem; professor só lê. Fica registrado quem atualizou e quando.
- Os responsáveis/autorizados com telefone aparecem na ficha automaticamente (botão Ligar).
- Alerta visível para a equipe: selos na chamada e na rotina, faixa no topo do perfil, da tela de rotina e da tela de dar remédio, e lista "Atenção à saúde" no painel do professor. Alergia grave fica em vermelho.
- O antigo campo "Alergias e cuidados" do cadastro virou "Observações gerais". Ao preencher uma ficha nova, o admin vê o texto antigo para passar para os campos certos.

**Aviso de falta** (`/faltas`, responsável)
- Motivo (doente, consulta, viagem, família, outro) + recado opcional; um dia ou período (até 31 dias, com até 60 dias de antecedência). Quem tem mais de um filho marca vários de uma vez.
- Não muda a chamada: aparece ao lado do aluno ("📩 Falta avisada") na chamada, na rotina, no perfil e no painel da equipe ("Faltas avisadas hoje").
- Bloqueia aviso para hoje se a criança já passou pela portaria, e aviso que cruza outro já ativo.
- O responsável pode cancelar enquanto o período não acabou (o registro fica, marcado como cancelado).
