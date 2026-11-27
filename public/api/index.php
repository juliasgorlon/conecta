<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/src/autoload.php';

ini_set('display_errors', '0');
error_reporting(E_ALL);

try {
    if (in_array(Request::metodo(), ['POST', 'PUT', 'PATCH'], true)) Request::json();
    require dirname(__DIR__, 2) . '/src/rotas.php';
    Router::despachar();
} catch (HttpErro $e) {
    Response::enviarErro($e);
} catch (Throwable $e) {
    error_log('[Conecta] ' . get_class($e) . ': ' . $e->getMessage() . ' em ' . $e->getFile() . ':' . $e->getLine());
    Response::json(['erro' => 'Erro interno do servidor'], 500);
}
