<?php
declare(strict_types=1);

function e(?string $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return rtrim((string) env('APP_BASE', ''), '/') . '/' . ltrim($path, '/');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">';
}

function csrf_check(): void
{
    $sent = $_POST['_csrf'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(419);
        exit('Sessão expirada. Volte e tente novamente.');
    }
}

/** Mensagem de uma vez só (mostrada no layout após o redirect). */
function flash(string $msg, string $type = 'ok'): void
{
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

function flash_pull(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/** Campo de texto do POST, aparado e limitado. */
function input_str(string $key, int $max = 255): string
{
    return mb_substr(trim((string) ($_POST[$key] ?? '')), 0, $max);
}

/** Checkbox do POST como 0/1. */
function input_bool(string $key): int
{
    return empty($_POST[$key]) ? 0 : 1;
}

function checked(mixed $cond): string
{
    return $cond ? 'checked' : '';
}

function selected(mixed $cond): string
{
    return $cond ? 'selected' : '';
}

function fmt_data(?string $d): string
{
    return $d ? date('d/m/Y', strtotime($d)) : '';
}

/** Mensagem de erro de um campo do formulário. */
function field_err(array $erros, string $campo): string
{
    return isset($erros[$campo]) ? '<div class="field-err">' . e($erros[$campo]) . '</div>' : '';
}

/** Círculo com a foto (se houver) ou a inicial do nome. */
function avatar(string $nome, ?string $foto = null, string $sub = 'alunos', string $classe = ''): string
{
    $inicial = e(mb_strtoupper(mb_substr($nome, 0, 1)));
    if ($foto) {
        return '<span class="avatar ' . $classe . '"><img src="' . e(url("uploads/$sub/" . basename($foto))) . '" alt=""></span>';
    }
    return '<span class="avatar ' . $classe . '">' . $inicial . '</span>';
}

// ---------- Sprint 4: portaria, chamada e notificações ----------

function fmt_hora(?string $dt): string
{
    return $dt ? date('H:i', strtotime($dt)) : '';
}

/** "Hoje, 07:42" / "Ontem, 17:35" / "03/12, 17:35" */
function fmt_quando(string $dt): string
{
    $ts = strtotime($dt);
    $dia = date('Y-m-d', $ts);
    $rotulo = match (true) {
        $dia === date('Y-m-d')                       => 'Hoje',
        $dia === date('Y-m-d', strtotime('-1 day'))  => 'Ontem',
        default                                      => date('d/m', $ts),
    };
    return $rotulo . ', ' . date('H:i', $ts);
}

function primeiro_nome(string $nome): string
{
    return explode(' ', trim($nome))[0];
}

function estado_badge(string $estado): string
{
    return match ($estado) {
        'presente' => '<span class="badge sage">Na creche</span>',
        'saiu'     => '<span class="badge">Saiu</span>',
        default    => '<span class="badge red">Ausente</span>',
    };
}

/** Frase curta do estado do aluno. $hoje=false troca "ainda não chegou" por "sem registro". */
function estado_texto(array $e, bool $hoje = true, bool $interno = true): string
{
    // $interno=false (responsável): não expõe falhas de registro da creche.
    if (!empty($e['manual']) && $e['estado'] !== 'saiu') {
        return $e['estado'] === 'presente'
            ? 'Presença confirmada pela equipe'
            : ($interno ? 'Ausência marcada pela equipe' : ($hoje ? 'Ainda não chegou hoje' : 'Sem registro neste dia'));
    }
    return match ($e['estado']) {
        'presente' => 'Na creche desde ' . $e['entrada'],
        'saiu'     => $e['entrada']
            ? 'Entrou ' . $e['entrada'] . ' · saiu ' . $e['saida']
            : 'Saiu às ' . $e['saida'] . ($interno ? ' (entrada não registrada)' : ''),
        default    => $hoje ? 'Ainda não chegou hoje' : 'Sem registro neste dia',
    };
}

// ---------- Senhas ----------

/** Valida a senha nova + confirmação. Devolve a mensagem de erro ou null se estiver ok. */
function senha_invalida(string $senha, string $confirma): ?string
{
    if (mb_strlen($senha) < 8) {
        return 'A senha precisa ter pelo menos 8 caracteres.';
    }
    if (strlen($senha) > 72) { // limite do bcrypt (em bytes)
        return 'A senha pode ter no máximo 72 caracteres.';
    }
    if ($senha !== $confirma) {
        return 'As duas senhas não são iguais.';
    }
    return null;
}

/**
 * Link completo (https://dominio/...) para ir no e-mail.
 * Em produção usa SÓ o APP_URL do .env (nunca o Host da requisição, que pode ser forjado).
 */
function url_absoluta(string $path): ?string
{
    $base = rtrim((string) env('APP_URL', ''), '/');
    if ($base === '' && env('APP_ENV') === 'local' && !empty($_SERVER['HTTP_HOST'])) {
        $base = (!empty($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'];
    }
    return $base === '' ? null : $base . url($path);
}

// ---------- Ficha de saúde e aviso de falta ----------

/** Telefone com DDD: 10 a 13 dígitos (aceita +55, espaços, traços, parênteses). */
function tel_valido(string $tel): bool
{
    $n = strlen(preg_replace('/\D/', '', $tel));
    return $n >= 10 && $n <= 13;
}

/** href="tel:..." só com dígitos e +. */
function tel_link(string $tel): string
{
    return 'tel:' . preg_replace('/[^\d+]/', '', $tel);
}

/** Selos de saúde nas listas (chamada, rotina, painel). $alerta vem de FichaSaude::alertas(). */
function saude_badges(?array $alerta): string
{
    if (!$alerta) {
        return '';
    }
    $b = [];
    if ($alerta['alergia_grave']) {
        $b[] = '<span class="badge grave" title="' . e($alerta['alergias']) . '">⚠️ Alergia grave</span>';
    } elseif ($alerta['alergias']) {
        $b[] = '<span class="badge coral" title="' . e($alerta['alergias']) . '">⚠️ Alergia</span>';
    }
    if ($alerta['restricoes']) {
        $b[] = '<span class="badge amber" title="' . e($alerta['restricoes']) . '">🍽️ Restrição</span>';
    }
    if ($alerta['cuidados']) {
        $b[] = '<span class="badge lilac" title="' . e($alerta['cuidados']) . '">❗ Cuidados</span>';
    }
    return '<span class="badges">' . implode('', $b) . '</span>';
}

/** Selo "Falta avisada" (ou "Avisou falta" se a criança veio mesmo assim). */
function falta_badge(?array $aviso, string $estado): string
{
    if (!$aviso) {
        return '';
    }
    return $estado === 'ausente'
        ? '<span class="badge amber">📩 Falta avisada</span>'
        : '<span class="badge off">📩 Tinha aviso de falta</span>';
}

// ---------- PWA (app instalável + avisos no celular) ----------

/** <meta>/<link> do PWA para o <head> (manifest, ícones, iOS). Usado pelos layouts main e blank. */
function pwa_head(): string
{
    $i = fn (string $f): string => e(url('img/icons/' . $f));
    return implode("\n", [
        '<link rel="manifest" href="' . e(url('manifest.webmanifest')) . '">',
        '<link rel="icon" type="image/svg+xml" href="' . e(url('img/logo.svg')) . '">',
        '<link rel="icon" type="image/png" sizes="32x32" href="' . $i('favicon-32.png') . '">',
        '<link rel="icon" type="image/png" sizes="16x16" href="' . $i('favicon-16.png') . '">',
        '<link rel="apple-touch-icon" href="' . $i('apple-touch-icon.png') . '">',
        '<meta name="mobile-web-app-capable" content="yes">',
        '<meta name="apple-mobile-web-app-capable" content="yes">',
        '<meta name="apple-mobile-web-app-title" content="Pylon">',
        '<meta name="apple-mobile-web-app-status-bar-style" content="default">',
        '<meta name="application-name" content="Pylon">',
        '<meta name="format-detection" content="telephone=no">',
    ]) . "\n";
}

/**
 * Atributos do <body> que o public/js/pwa.js lê. A chave VAPID só vai para o responsável
 * (único que recebe avisos) e só quando o push está configurado no .env.
 */
function pwa_body_attrs(?array $user): string
{
    $a = ' data-sw="' . e(url('sw.js')) . '"';
    if ($user) {
        $a .= ' data-logado="1"';
        if (($user['tipo'] ?? '') === 'responsavel') {
            // a URL vai sempre (o celular consegue contar no push.log por que não ativou); a chave só se configurado
            $a .= ' data-push-url="' . e(url('push/')) . '"';
            if (Push::configurado()) {
                $a .= ' data-vapid="' . e(Push::chavePublica()) . '"';
            }
        }
    }
    return $a;
}

// ---------- Layout mobile: abas que não rolam de lado ----------

/**
 * Abas de navegação que nunca criam rolagem horizontal.
 * Até 4 opções: barra segmentada (largura dividida por igual, cabe no celular).
 * 5 ou mais: abas no computador e um select (combo) no celular.
 * $itens = [[rótulo, href, ativo(bool)], ...]
 */
function abas_nav(array $itens, string $aria, string $classe = ''): string
{
    $links = '';
    $opcoes = '';
    foreach ($itens as [$rotulo, $href, $on]) {
        $links .= '<a class="tab' . ($on ? ' on' : '') . '" href="' . e($href) . '"' . ($on ? ' aria-current="page"' : '') . '>' . e($rotulo) . '</a>';
        $opcoes .= '<option value="' . e($href) . '"' . ($on ? ' selected' : '') . '>' . e($rotulo) . '</option>';
    }
    if (count($itens) <= 4) {
        return '<nav class="segmento ' . e($classe) . '" aria-label="' . e($aria) . '">' . $links . '</nav>';
    }
    return '<nav class="abas ' . e($classe) . '" aria-label="' . e($aria) . '">'
        . '<div class="tabs abas-tabs">' . $links . '</div>'
        . '<label class="abas-select"><span>' . e($aria) . '</span><select data-nav aria-label="' . e($aria) . '">' . $opcoes . '</select></label>'
        . '</nav>';
}
