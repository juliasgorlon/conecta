<?php
class Sql
{
    public static function executarArquivo(PDO $pdo, string $arquivo): int
    {
        $linhas = array_filter(
            preg_split('/\r?\n/', (string) file_get_contents($arquivo)),
            fn($l) => !str_starts_with(ltrim($l), '--')
        );
        $n = 0;
        foreach (preg_split('/;[ \t]*\r?\n/', implode("\n", $linhas) . "\n") as $instrucao) {
            $instrucao = trim($instrucao);
            if ($instrucao === '') continue;
            $pdo->exec($instrucao);
            $n++;
        }
        return $n;
    }
}
