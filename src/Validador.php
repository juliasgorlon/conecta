<?php
class Validador
{
    public static function obrigatorio(array $dados, array $campos): void
    {
        $faltam = [];
        foreach ($campos as $c) {
            $v = $dados[$c] ?? null;
            if ($v === null || (is_string($v) && trim($v) === '')) $faltam[$c] = 'Campo obrigatório';
        }
        if ($faltam) Response::erro(422, 'Preencha os campos obrigatórios', $faltam);
    }

    public static function email(string $email, string $campo = 'email'): void
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            Response::erro(422, 'E-mail inválido', [$campo => 'E-mail inválido']);
        }
    }

    public static function data(mixed $v, string $campo): string
    {
        $d = is_string($v) ? DateTime::createFromFormat('!Y-m-d', $v) : false;
        if (!$d || $d->format('Y-m-d') !== $v) Response::erro(422, 'Data inválida (use AAAA-MM-DD)', [$campo => 'Data inválida']);
        return $v;
    }

    public static function senhaForte(string $senha, string $campo = 'nova_senha'): void
    {
        if (mb_strlen($senha) < 8 || !preg_match('/\pL/u', $senha) || !preg_match('/\d/', $senha)) {
            Response::erro(422, 'A senha deve ter ao menos 8 caracteres, com letra e número', [$campo => 'Senha fraca']);
        }
    }
}
