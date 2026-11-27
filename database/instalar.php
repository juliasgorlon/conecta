<?php
require dirname(__DIR__) . '/src/autoload.php';
$pdo = Database::pdo();
echo 'Banco: ' . Config::get('db.nome') . "\n";
echo Sql::executarArquivo($pdo, __DIR__ . '/schema.sql') . " instruções do schema executadas\n";
if (in_array('--seed', $argv ?? [], true)) {
    echo Sql::executarArquivo($pdo, __DIR__ . '/seed.sql') . " instruções do seed executadas\n";
    $destino = Config::storage() . '/1';
    if (!is_dir($destino)) mkdir($destino, 0750, true);
    $copiadas = 0;
    foreach (glob(__DIR__ . '/seed-images/*.jpg') as $imagem) {
        if (copy($imagem, $destino . '/seed-' . basename($imagem))) $copiadas++;
    }
    echo "$copiadas imagens de exemplo copiadas para o storage\n";
}
