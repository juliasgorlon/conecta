<?php
class HttpErro extends Exception
{
    public function __construct(public int $status, string $mensagem, public array $campos = [])
    {
        parent::__construct($mensagem);
    }
}

class Response
{
    public static function json(mixed $dados, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');
        echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
        exit;
    }

    public static function erro(int $status, string $mensagem, array $campos = []): never
    {
        throw new HttpErro($status, $mensagem, $campos);
    }

    public static function enviarErro(HttpErro $e): never
    {
        $corpo = ['erro' => $e->getMessage()];
        if ($e->campos) $corpo['campos'] = $e->campos;
        self::json($corpo, $e->status);
    }
}
