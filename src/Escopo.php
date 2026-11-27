<?php
class Escopo
{
    public static function exigirPerfil(array $u, string ...$perfis): void
    {
        if (!in_array($u['perfil'], $perfis, true)) Response::erro(403, 'Você não tem permissão para esta ação');
    }

    public static function exigirOuNaoEncontrado(bool $ok): void
    {
        if (!$ok) Response::erro(404, 'Não encontrado');
    }

    public static function doMesmoOrg(array $u, int $organizacaoId): bool
    {
        return $u['organizacao_id'] !== null && $u['organizacao_id'] === $organizacaoId;
    }

    public static function gruposVisiveis(array $u): array
    {
        if ($u['organizacao_id'] === null) return [];
        if ($u['perfil'] === 'gestor' && $u['gestor_global']) {
            $linhas = Database::todos('SELECT id FROM grupos WHERE organizacao_id = ? AND ativo = 1', [$u['organizacao_id']]);
        } else {
            $linhas = Database::todos(
                'SELECT g.id FROM usuario_grupos ug JOIN grupos g ON g.id = ug.grupo_id
                 WHERE ug.usuario_id = ? AND g.organizacao_id = ? AND g.ativo = 1',
                [$u['id'], $u['organizacao_id']]
            );
        }
        return array_map(fn($l) => (int) $l['id'], $linhas);
    }

    public static function podeVerGrupo(array $u, int $grupoId): bool
    {
        return in_array($grupoId, self::gruposVisiveis($u), true);
    }

    public static function podeVerConteudo(array $u, array $c): bool
    {
        if (!self::doMesmoOrg($u, (int) $c['organizacao_id'])) return false;
        return $c['grupo_id'] === null || self::podeVerGrupo($u, (int) $c['grupo_id']);
    }

    public static function podePublicarNoGrupo(array $u, ?int $grupoId): bool
    {
        if (!in_array($u['perfil'], ['instrutor', 'gestor'], true)) return false;
        if ($grupoId === null) return $u['perfil'] === 'gestor' && $u['gestor_global'];
        return self::podeVerGrupo($u, $grupoId);
    }

    public static function podeModerar(array $u, array $c): bool
    {
        if ($u['perfil'] !== 'gestor' || !self::doMesmoOrg($u, (int) $c['organizacao_id'])) return false;
        if ($c['grupo_id'] === null) return $u['gestor_global'];
        return self::podeVerGrupo($u, (int) $c['grupo_id']);
    }

    public static function podeEditar(array $u, array $c): bool
    {
        return (isset($c['criado_por']) && (int) $c['criado_por'] === $u['id']) || self::podeModerar($u, $c);
    }
}
