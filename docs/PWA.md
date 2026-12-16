# Pylon como app (PWA) + avisos no celular

Passo a passo de tudo que foi preparado, do que preencher e de como colocar no ar.

## 1. O que existe agora

| Arquivo | Para quê |
|---|---|
| `public/manifest.webmanifest` | "Carteira de identidade" do app: nome, cores, ícones, como abrir |
| `public/sw.js` | Service worker: página offline, cache só de arquivos estáticos, **recebe o push** |
| `public/offline.html` | Tela "Você está sem internet" |
| `public/js/pwa.js` | Registra o SW, faixa "Instalar" / "Ativar avisos", botão em *Preferências de avisos* |
| `public/img/icons/*` + `public/favicon.ico` | Todos os ícones (seção 2) |
| `app/core/Push.php` | Envio do Web Push (VAPID + criptografia), sem Composer |
| `app/controllers/PushController.php` | `POST /push/inscrever`, `/push/cancelar`, `/push/teste` |
| `database/gerar_vapid.php` | Gera as chaves do push |
| `database/migracao_012_push.sql` | Tabela `push_inscricoes` + coluna `notificacoes.push_em` |

**Segurança:** nenhuma tela do sistema vai para o cache do celular (só css, js, imagens e fontes). Sem internet a pessoa vê a tela offline; dado de criança nunca fica guardado no aparelho pelo service worker.

## 2. Ícones e cores (o que preencher em cada lugar)

Cores tiradas do próprio logo:

| Uso | Cor |
|---|---|
| `theme_color` (barra do navegador/status bar) | `#2B6FDE` |
| `background_color` (tela de abertura do app) | `#F3F8FF` |
| Gradiente do ícone | `#5AA2FF` → `#2B6FDE` (diagonal) |
| Estrela | `#FFC83D` |
| Rosto da estrela | `#7A4A00` |
| Rastro | `#FFFFFF` a 85% |

| Arquivo | Tamanho | `purpose` / uso | Observação |
|---|---|---|---|
| `icon-72` … `icon-512.png` | 72–512 | `any` | Cantos arredondados transparentes. 192 e 512 são **obrigatórios** |
| `maskable-192/512.png` | 192, 512 | `maskable` | Fundo azul até a borda; logo dentro dos 68% centrais. O Android recorta em círculo/gota sem cortar a estrela |
| `apple-touch-icon.png` | 180 | iPhone | Quadrado cheio, **sem transparência** (o iOS arredonda sozinho; transparência vira fundo preto) |
| `badge-96.png` | 96 | ícone pequeno da notificação | Estrela **branca** em fundo transparente (o Android pinta de uma cor só) |
| `favicon-16/32.png`, `favicon.ico` | 16/32 | aba do navegador | |
| `icones-pylon-previa.png` | — | só para você conferir | Pode apagar |

Se trocar o logo: edite `public/img/logo.svg` e gere de novo com `rsvg-convert -w 512 -h 512 logo.svg -o icon-512.png` (e os demais tamanhos). Para o maskable, reduza o desenho a ~68% e preencha o fundo até a borda.

## 3. Manifest, campo a campo

| Campo | Valor | Por quê |
|---|---|---|
| `name` | `Pylon - Estrela Cadente` | Nome completo (tela de abertura, loja) |
| `short_name` | `Pylon` | Embaixo do ícone (máx. ~12 letras) |
| `id` | `pylon` | Identidade estável do app; não mude depois de publicado |
| `start_url` | `./?origem=pwa` | Abre na raiz do sistema; o `?origem=pwa` só serve para medir acessos pelo app |
| `scope` | `./` | O app cobre o sistema todo; links para fora abrem no navegador |
| `display` | `standalone` | Sem barra do navegador |
| `orientation` | `portrait` | Uso é no celular em pé |
| `theme_color` / `background_color` | `#2B6FDE` / `#F3F8FF` | Ver seção 2 |
| `lang` | `pt-BR` | |
| `icons` | 8 `any` + 2 `maskable` | Seção 2 |

Os endereços do manifest são **relativos**: funcionam igual em `https://pylon.seudominio.com.br/` e em `http://localhost/pylon/public/` sem mexer em nada.

## 4. Colocar no ar (HostGator)

1. **SSL ligado** (cPanel → SSL/TLS Status → AutoSSL). Sem https não há PWA nem push.
2. **Banco:** rode `database/migracao_012_push.sql` no phpMyAdmin. Se o banco ainda não tem o mural, rode antes a `migracao_007_mural.sql` (agora corrigida: o arquivo antigo estava com marcadores de conflito do Git e não rodava).
   *Banco novo:* importe só o `database/schema.sql` — ele já contém tudo (001–012).
3. **Chaves do push** (uma vez por ambiente). No terminal do cPanel (ou local):
   ```
   php database/gerar_vapid.php --gravar
   ```
   Isso acrescenta `VAPID_PUBLIC`, `VAPID_PRIVATE` e `VAPID_SUBJECT` ao `.env`. Sem terminal: rode local, copie as 3 linhas para o `.env` do servidor. Ajuste `VAPID_SUBJECT` para um e-mail real (`mailto:contato@seudominio.com.br`).
   **Não troque depois**: todo mundo teria de ativar os avisos de novo.
4. **Envie os arquivos** novos/alterados (lista na seção 8). Crie a pasta `storage/sessions/` (o sistema tenta criar sozinho; precisa de permissão de escrita).
5. `APP_URL` no `.env` com `https://...` (já usado nos e-mails).
6. Abra o sistema no celular e teste (seção 5).

## 5. Testar

**Android (Chrome)**
1. Entre como responsável. Aparece a faixa **"Instale o Pylon no celular"** → *Instalar* (ou ⋮ → Instalar app).
2. Abra pelo ícone. Aparece **"Receba os avisos no celular"** → *Ativar* → *Permitir*.
3. *Avisos → ⚙ Preferências de avisos → Enviar um teste*. A notificação deve chegar em poucos segundos.
4. Com outro acesso (admin) registre uma entrada na portaria ou publique no mural: o responsável recebe com o app fechado.

**iPhone (iOS 16.4 ou mais novo, Safari)**
1. Compartilhar (⬆︎) → **Adicionar à Tela de Início**. *Só depois disso* o iPhone permite push.
2. Abra pelo ícone, entre, toque em **Ativar** na faixa (ou em *Preferências de avisos*).
3. Teste como no Android.

**No computador (DevTools do Chrome → Application):** *Manifest* sem avisos vermelhos; *Service Workers* "activated and running"; *Network → Offline* + recarregar mostra a tela "sem internet"; Lighthouse → "Installable".

## 6. Como o push sai

Qualquer tela que já cria uma notificação (entrada, saída, rotina, ocorrência, medicamento, mural) passa a mandar o push sozinha: `Notificacao::criarParaResponsaveis`, `Notificacao::publicarDoDia` e `Feed::notificar` chamam `Push::agendar()`. O envio acontece **no fim da requisição**, depois do `COMMIT` e com a resposta já entregue (PHP-FPM/LiteSpeed), então não atrasa a portaria nem a rotina.

- **Sem duplicar:** cada notificação é "reservada" (`push_em`) antes do envio.
- **Só quem pediu:** as preferências continuam valendo (quem silenciou "Entradas" não tem a notificação criada, logo não recebe push). Ocorrência e medicamento sempre chegam.
- **Criptografado:** o texto vai cifrado de ponta a ponta até o aparelho (RFC 8291); Google/Apple só repassam bytes.
- **Limpeza:** aparelho que desinstalou o app (resposta 404/410) é apagado; 5 falhas seguidas também.
- **Janela de 30 min:** só notificações recentes viram push, para quem ativa os avisos hoje não receber o histórico.
- **Ao sair da conta**, o aparelho deixa de receber os avisos dela; ao entrar de novo (mesmo celular, outra conta) ele passa a receber os da conta nova.
- Log de problemas: `storage/logs/push.log`.
- Tocar na notificação abre o item (ocorrência, mural, perfil do filho). O aviso só vira "lido" ao abrir pela central, como já era.

Para criar uma notificação nova que também gera push, não precisa fazer nada: use `Notificacao::criarParaResponsaveis(...)` como sempre.

## 7. Se for gerar o APK (PWABuilder / Bubblewrap)

O README fala em APK para Android. O mesmo manifest serve. Valores:

| Campo | Valor |
|---|---|
| URL do app | `https://SEU-DOMINIO/` (o `start_url` é relativo) |
| App name / Short name | `Pylon - Estrela Cadente` / `Pylon` |
| Package ID | algo como `br.com.estrelacadente.pylon` (escolha uma vez; não muda mais) |
| Theme / Status bar | `#2B6FDE` |
| Navigation bar | `#FFFFFF` |
| Splash background | `#F3F8FF` |
| Ícone | `img/icons/maskable-512.png` (ícone adaptativo) e `icon-512.png` |
| Ícone monocromático / notificação | `img/icons/badge-96.png` |
| Notification delegation | **ligado** (o push do Chrome aparece como do app) |
| Assinatura | guarde o `.keystore` e a senha em lugar seguro: sem eles não dá para atualizar o app |

Depois de gerar, publique `https://SEU-DOMINIO/.well-known/assetlinks.json` (o PWABuilder entrega o conteúdo) para a barra do navegador sumir. Crie a pasta `public/.well-known/` e coloque o arquivo lá.

## 8. Arquivos novos e alterados nesta entrega

**Novos:** `public/manifest.webmanifest`, `public/sw.js`, `public/offline.html`, `public/js/pwa.js`, `public/favicon.ico`, `public/img/icons/*`, `app/core/Push.php`, `app/controllers/PushController.php`, `database/gerar_vapid.php`, `database/migracao_012_push.sql`, `storage/sessions/.htaccess`, `docs/PWA.md`.

**Alterados:** `app/views/layouts/main.php` e `blank.php` (meta tags + script), `app/helpers/functions.php` (`pwa_head`, `pwa_body_attrs`), `app/views/notificacoes/preferencias.php` (cartão do push), `app/models/Notificacao.php` e `Feed.php` (agendam o push), `app/core/Auth.php` (sessão de 30 dias), `config/routes.php`, `public/css/app.css`, `public/.htaccess`, `database/schema.sql` (agora completo), `database/migracao_007_mural.sql` (conflito resolvido), `database/migracao_009_receitas.sql` (só comentário), `.env.example`, `.gitignore` e `README.md` (conflitos resolvidos).

## 9. Se algo não funcionar

| Sintoma | Causa provável |
|---|---|
| Não aparece "Instalar" | Sem https, ou o site ainda não registrou o SW (abra 2 vezes). Em Chrome: DevTools → Application → Manifest mostra o motivo |
| Cartão diz "não foram ligados pela creche" | Faltam `VAPID_PUBLIC`/`VAPID_PRIVATE` no `.env` |
| iPhone não mostra "Ativar" | Precisa estar instalado na Tela de Início e iOS 16.4+ |
| "Os avisos estão bloqueados" | A pessoa negou a permissão: liberar em Configurações do celular/navegador |
| Teste "não saiu" | Veja `storage/logs/push.log`; confira se o servidor consegue acessar `https://fcm.googleapis.com` (curl habilitado) |
| Chegou o aviso na tela mas sem som | Som e prioridade são do celular (canal de notificação do app) |
| Depois do deploy o app mostra versão velha | Suba o número `VERSAO` em `public/sw.js`; css/js já pegam a versão nova pela rede |

## 8. Push não chega? (diagnóstico)

Rode no terminal, na pasta do projeto:

```
php database/diagnostico_push.php              # confere chaves, openssl, curl, certificados e banco
php database/diagnostico_push.php --enviar=12  # e manda um teste para os aparelhos do usuário 12
```

Causas mais comuns, em ordem:

| Sintoma | Causa | Correção |
|---|---|---|
| Nem aparece "Ativar avisos" | `.env` sem `VAPID_PUBLIC`/`VAPID_PRIVATE` | `php database/gerar_vapid.php --gravar` |
| Celular diz que precisa de https | Acesso por `http://192.168…` (IP da rede) | Push só funciona em **https** ou `localhost`. Teste no servidor com SSL, ou use um túnel https (ngrok, Cloudflare Tunnel) |
| Só testei logado como admin/professor | Push é só para **responsável** | Entre com um login de responsável |
| iPhone não oferece | App não instalado na Tela de Início, ou iOS < 16.4 | Instale pelo Safari e abra pelo ícone |
| "Enviar um teste" mostra erro de SSL/certificado | XAMPP sem lista de certificados | `PUSH_CA_BUNDLE` no `.env` apontando para um `cacert.pem` |
| Erro de chave EC / openssl | Windows sem `openssl.cnf` | `OPENSSL_CONF` no `.env` |
| iPhone: HTTP 403 BadJwtToken | `VAPID_SUBJECT` com e-mail de exemplo | Use um e-mail real |

O botão **Enviar um teste** (Avisos → Preferências) agora mostra o motivo exato quando falha, e tudo vai para `storage/logs/push.log`.
