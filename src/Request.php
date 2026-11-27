<?php
class Request
{
    private static ?array $corpo = null;

    public static function metodo(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public static function caminho(): string
    {
        $p = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $p = preg_replace('#^/api#', '', $p);
        $p = rtrim($p, '/');
        return $p === '' ? '/' : $p;
    }

    public static function query(string $k, mixed $padrao = null): mixed
    {
        return $_GET[$k] ?? $padrao;
    }

    public static function json(): array
    {
        if (self::$corpo !== null) return self::$corpo;
        $ct = $_SERVER['CONTENT_TYPE'] ?? '';
        if (stripos($ct, 'multipart/form-data') !== false) return self::$corpo = $_POST;
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') return self::$corpo = [];
        $d = json_decode($raw, true);
        if (!is_array($d)) Response::erro(422, 'JSON inválido');
        return self::$corpo = $d;
    }

    public static function cabecalho(string $nome): ?string
    {
        $k = 'HTTP_' . strtoupper(str_replace('-', '_', $nome));
        return $_SERVER[$k] ?? null;
    }
}
