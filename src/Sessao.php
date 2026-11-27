<?php
class Sessao
{
    public static function iniciar(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) return;
        session_name('conecta_sid');
        session_set_cookie_params([
            'lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
            'secure' => !empty($_SERVER['HTTPS']),
        ]);
        session_start();
    }

    public static function login(array $usuario): void
    {
        self::iniciar();
        session_regenerate_id(true);
        $_SESSION = ['uid' => (int) $usuario['id'], 'csrf' => bin2hex(random_bytes(32))];
    }

    public static function logout(): void
    {
        self::iniciar();
        $_SESSION = [];
        $p = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'httponly' => true, 'samesite' => 'Lax']);
        session_destroy();
    }

    public static function uid(): ?int
    {
        self::iniciar();
        return isset($_SESSION['uid']) ? (int) $_SESSION['uid'] : null;
    }

    public static function csrf(): ?string
    {
        self::iniciar();
        return $_SESSION['csrf'] ?? null;
    }
}
