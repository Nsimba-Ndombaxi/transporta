<?php

function ligacaoHttpsAtiva(): bool
{
    if (
        isset($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== ''
        && strtolower((string) $_SERVER['HTTPS']) !== 'off'
    ) {
        return true;
    }

    $portaServidor = (int) ($_SERVER['SERVER_PORT'] ?? 0);
    if ($portaServidor === 443) {
        return true;
    }

    $protocoloEncaminhado = trim(
        explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]
    );

    return strcasecmp($protocoloEncaminhado, 'https') === 0;
}

function iniciarSessaoSegura(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');

    $httpsAtivo = ligacaoHttpsAtiva();
    session_name('TRANSPORTA_SESSION');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $httpsAtivo,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function encerrarSessaoSegura(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION = [];
        session_destroy();
    }

    $opcoesExpiracao = [
        'expires' => time() - 42000,
        'path' => '/',
        'secure' => ligacaoHttpsAtiva(),
        'httponly' => true,
        'samesite' => 'Lax',
    ];

    setcookie('TRANSPORTA_SESSION', '', $opcoesExpiracao);
    setcookie('PHPSESSID', '', $opcoesExpiracao);
    unset($_COOKIE['TRANSPORTA_SESSION'], $_COOKIE['PHPSESSID']);
}
