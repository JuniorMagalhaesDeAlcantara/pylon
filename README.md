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
