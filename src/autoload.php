<?php
spl_autoload_register(function (string $classe): void {
    foreach ([__DIR__ . '/', __DIR__ . '/Controllers/'] as $dir) {
        $arq = $dir . $classe . '.php';
        if (is_file($arq)) { require $arq; return; }
    }
});
