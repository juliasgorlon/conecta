<?php
class AuthController
{
    private const HASH_FALSO = '$2y$12$eK44orrptQs9LXpzBjoDKe1gMYTQIHvcpXrWlfJjfezczNy66CYCy';

    public static function login(array $p): array
    {
        $d = Request::json();
        Validador::obrigatorio($d, ['email', 'senha']);
        $u = Database::um(
            'SELECT u.id, u.organizacao_id, u.senha_hash, u.ativo, o.ativo AS org_ativa
             FROM usuarios u LEFT JOIN organizacoes o ON o.id = u.organizacao_id WHERE u.email = ?',
            [mb_strtolower(trim((string) $d['email']))]
        );
        $confere = password_verify((string) $d['senha'], $u['senha_hash'] ?? self::HASH_FALSO);
        $permitido = $u && $confere && $u['ativo'] && ($u['organizacao_id'] === null || $u['org_ativa']);
        if (!$permitido) Response::erro(401, 'E-mail ou senha inválidos');

        Sessao::login($u);
        return Auth::publico(Auth::usuario()) + ['csrf' => Sessao::csrf()];
    }

    public static function eu(array $p): array
    {
        return Auth::publico(Auth::usuario()) + ['csrf' => Sessao::csrf()];
    }

    public static function logout(array $p): array
    {
        Sessao::logout();
        return ['ok' => true];
    }

    public static function trocarSenha(array $p): array
    {
        $u = Auth::usuario();
        $d = Request::json();
        Validador::obrigatorio($d, ['senha_atual', 'nova_senha']);
        $linha = Database::um('SELECT senha_hash FROM usuarios WHERE id = ?', [$u['id']]);
        if (!password_verify((string) $d['senha_atual'], $linha['senha_hash'])) {
            Response::erro(422, 'Senha atual incorreta', ['senha_atual' => 'Senha atual incorreta']);
        }
        $nova = (string) $d['nova_senha'];
        Validador::senhaForte($nova);
        if ($nova === (string) $d['senha_atual'] || $nova === Config::get('senha_padrao')) {
            Response::erro(422, 'Escolha uma senha diferente da atual e da senha padrão', ['nova_senha' => 'Senha não permitida']);
        }
        Database::exec('UPDATE usuarios SET senha_hash = ? WHERE id = ?', [password_hash($nova, PASSWORD_BCRYPT), $u['id']]);
        return ['ok' => true];
    }
}
