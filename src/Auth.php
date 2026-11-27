<?php
class Auth
{
    private static ?array $cache = null;

    public static function usuarioOuNulo(): ?array
    {
        if (self::$cache !== null) return self::$cache;
        $uid = Sessao::uid();
        if (!$uid) return null;
        return self::$cache = self::carregar($uid);
    }

    public static function carregar(int $uid): ?array
    {
        $u = Database::um(
            'SELECT u.id, u.organizacao_id, u.nome, u.email, u.perfil, u.gestor_global, u.ativo,
                    o.tipo AS org_tipo, o.nome AS org_nome, o.ativo AS org_ativa
             FROM usuarios u LEFT JOIN organizacoes o ON o.id = u.organizacao_id WHERE u.id = ?',
            [$uid]
        );
        if (!$u || !$u['ativo'] || ($u['organizacao_id'] !== null && !$u['org_ativa'])) return null;
        $u['id'] = (int) $u['id'];
        $u['organizacao_id'] = $u['organizacao_id'] === null ? null : (int) $u['organizacao_id'];
        $u['gestor_global'] = (bool) $u['gestor_global'];
        return $u;
    }

    public static function usuario(): array
    {
        return self::usuarioOuNulo() ?? Response::erro(401, 'Não autenticado');
    }

    public static function exigirLogin(): array
    {
        $u = self::usuario();
        if (in_array(Request::metodo(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $tok = Request::cabecalho('X-CSRF-Token');
            if (!$tok || !hash_equals((string) Sessao::csrf(), $tok)) Response::erro(403, 'Token CSRF inválido');
        }
        return $u;
    }

    public static function rotulos(?string $orgTipo): array
    {
        return match ($orgTipo) {
            'empresa' => ['membro' => 'Funcionário', 'instrutor' => 'Líder / Instrutor', 'gestor' => 'Coordenação / RH'],
            default => ['membro' => 'Aluno', 'instrutor' => 'Professor', 'gestor' => 'Coordenação'],
        };
    }

    public static function publico(array $u): array
    {
        return [
            'id' => $u['id'], 'nome' => $u['nome'], 'email' => $u['email'], 'perfil' => $u['perfil'],
            'organizacao_id' => $u['organizacao_id'], 'org_nome' => $u['org_nome'], 'org_tipo' => $u['org_tipo'],
            'gestor_global' => $u['gestor_global'],
            'rotulos' => self::rotulos($u['org_tipo']),
        ];
    }
}
