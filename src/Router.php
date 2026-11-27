<?php
class Router
{
    private static array $rotas = [];

    public static function add(string $metodo, string $padrao, callable $handler, bool $publica = false): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $padrao) . '$#';
        self::$rotas[] = [strtoupper($metodo), $regex, $handler, $publica];
    }

    public static function despachar(): never
    {
        $metodo = Request::metodo();
        $caminho = Request::caminho();
        $existe = false;
        foreach (self::$rotas as [$m, $regex, $handler, $publica]) {
            if (!preg_match($regex, $caminho, $achou)) continue;
            $existe = true;
            if ($m !== $metodo) continue;
            if (!$publica) Auth::exigirLogin();
            $params = array_filter($achou, 'is_string', ARRAY_FILTER_USE_KEY);
            $retorno = $handler($params);
            if ($retorno !== null) Response::json($retorno);
            exit;
        }
        if ($existe) Response::erro(405, 'Método não permitido');
        Response::erro(404, 'Rota não encontrada');
    }
}
