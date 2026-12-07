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
