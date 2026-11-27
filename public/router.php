<?php
$caminho = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if ($caminho === '/api' || str_starts_with($caminho, '/api/')) {
    require __DIR__ . '/api/index.php';
    return true;
}

$arquivo = realpath(__DIR__ . rawurldecode($caminho));
if ($arquivo !== false && is_file($arquivo) && str_starts_with($arquivo, __DIR__ . DIRECTORY_SEPARATOR)
    && !str_ends_with($arquivo, '.php') && !str_starts_with(basename($arquivo), '.')) {
    return false;
}
if ($caminho === '/') {
    header('Location: /index.html');
    return true;
}
http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo 'Não encontrado';
return true;
