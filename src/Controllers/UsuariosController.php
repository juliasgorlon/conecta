<?php
class UsuariosController
{
    private const PERFIS = ['membro', 'instrutor', 'gestor', 'admin_plataforma'];

    public static function criarUsuario(int $orgId, string $nome, string $email, string $perfil, bool $global, array $grupoIds): int
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $id = Database::inserir(
                'INSERT INTO usuarios (organizacao_id, nome, email, senha_hash, perfil, gestor_global) VALUES (?,?,?,?,?,?)',
                [$orgId, $nome, $email, password_hash((string) Config::get('senha_padrao'), PASSWORD_BCRYPT), $perfil, $global ? 1 : 0]
            );
            foreach ($grupoIds as $g) Database::exec('INSERT INTO usuario_grupos (usuario_id, grupo_id) VALUES (?,?)', [$id, $g]);
            $pdo->commit();
            return $id;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function emailEmUso(string $email): bool
    {
        return Database::um('SELECT 1 FROM usuarios WHERE email = ?', [$email]) !== null;
    }

    private static function perfisGerenciaveis(array $u): array
    {
        return $u['gestor_global'] ? ['membro', 'instrutor', 'gestor'] : ['membro', 'instrutor'];
    }

    private static function grupoIdsValidos(array $u, mixed $bruto): array
    {
        if (!is_array($bruto) || !$bruto) Response::erro(422, 'Informe ao menos um grupo', ['grupo_ids' => 'Obrigatório']);
        $ids = array_values(array_unique(array_map('intval', $bruto)));
        if (array_diff($ids, Escopo::gruposVisiveis($u))) Response::erro(403, 'Grupo fora do seu escopo');
        return $ids;
    }

    private static function alvoNoEscopo(array $u, int $id): array
    {
        $alvo = Database::um(
            'SELECT id, nome, email, perfil, gestor_global, ativo FROM usuarios WHERE id = ? AND organizacao_id = ?',
            [$id, $u['organizacao_id']]
        );
        $ok = $alvo !== null;
        if ($ok && !$u['gestor_global'] && $alvo['id'] !== $u['id']) {
            $grupos = Escopo::gruposVisiveis($u);
            $ok = $grupos && Database::um(
                'SELECT 1 FROM usuario_grupos WHERE usuario_id = ? AND grupo_id IN (' . implode(',', array_fill(0, count($grupos), '?')) . ')',
                array_merge([$id], $grupos)
            ) !== null;
        }
        Escopo::exigirOuNaoEncontrado($ok);
        $alvo['id'] = (int) $alvo['id'];
        return $alvo;
    }

    private static function exigirPodeGerenciar(array $u, array $alvo): void
    {
        if ($alvo['perfil'] === 'gestor' && !$u['gestor_global']) {
            Response::erro(403, 'Apenas o gestor global gerencia outros gestores');
        }
    }

    public static function listar(array $p): array
    {
        $u = Auth::usuario();
        Escopo::exigirPerfil($u, 'gestor');
        $cols = 'id, nome, email, perfil, ativo, gestor_global';
        if ($u['gestor_global']) {
            $linhas = Database::todos("SELECT $cols FROM usuarios WHERE organizacao_id = ? ORDER BY nome", [$u['organizacao_id']]);
        } else {
            $grupos = Escopo::gruposVisiveis($u);
            $in = $grupos ? implode(',', array_fill(0, count($grupos), '?')) : 'NULL';
            $linhas = Database::todos(
                "SELECT $cols FROM usuarios WHERE organizacao_id = ?
                 AND (id = ? OR id IN (SELECT usuario_id FROM usuario_grupos WHERE grupo_id IN ($in))) ORDER BY nome",
                array_merge([$u['organizacao_id'], $u['id']], $grupos)
            );
        }
        $porUsuario = [];
        if ($linhas) {
            $ids = array_column($linhas, 'id');
            $vinculos = Database::todos(
                'SELECT usuario_id, grupo_id FROM usuario_grupos WHERE usuario_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')',
                $ids
            );
            foreach ($vinculos as $v) $porUsuario[(int) $v['usuario_id']][] = (int) $v['grupo_id'];
        }
        return array_map(fn($l) => [
            'id' => (int) $l['id'], 'nome' => $l['nome'], 'email' => $l['email'], 'perfil' => $l['perfil'],
            'ativo' => (bool) $l['ativo'], 'gestor_global' => (bool) $l['gestor_global'],
            'grupo_ids' => $porUsuario[(int) $l['id']] ?? [],
        ], $linhas);
    }

    public static function criar(array $p): never
    {
        $u = Auth::usuario();
        Escopo::exigirPerfil($u, 'gestor');
        $d = Request::json();
        Validador::obrigatorio($d, ['nome', 'email', 'perfil']);
        $email = mb_strtolower(trim((string) $d['email']));
        Validador::email($email);
        $perfil = (string) $d['perfil'];
        if (!in_array($perfil, self::PERFIS, true)) Response::erro(422, 'Perfil inválido', ['perfil' => 'Perfil inválido']);
        if (!in_array($perfil, self::perfisGerenciaveis($u), true)) Response::erro(403, 'Você não pode criar este perfil');
        $grupos = self::grupoIdsValidos($u, $d['grupo_ids'] ?? null);
        if (self::emailEmUso($email)) Response::erro(422, 'E-mail já cadastrado', ['email' => 'E-mail já cadastrado']);
        $id = self::criarUsuario($u['organizacao_id'], trim((string) $d['nome']), $email, $perfil, false, $grupos);
        Response::json(['id' => $id], 201);
    }

    public static function atualizar(array $p): array
    {
        $u = Auth::usuario();
        Escopo::exigirPerfil($u, 'gestor');
        $alvo = self::alvoNoEscopo($u, (int) $p['id']);
        self::exigirPodeGerenciar($u, $alvo);
        $d = Request::json();

        $sets = [];
        $params = [];
        if (array_key_exists('nome', $d)) {
            Validador::obrigatorio($d, ['nome']);
            $sets[] = 'nome = ?';
            $params[] = trim((string) $d['nome']);
        }
        if (array_key_exists('ativo', $d)) {
            $ativo = filter_var($d['ativo'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($ativo === null) Response::erro(422, 'Valor inválido para ativo', ['ativo' => 'Inválido']);
            if (!$ativo && $alvo['id'] === $u['id']) Response::erro(422, 'Você não pode desativar a própria conta');
            $sets[] = 'ativo = ?';
            $params[] = $ativo ? 1 : 0;
        }
        if (array_key_exists('perfil', $d)) {
            if (!in_array($d['perfil'], self::perfisGerenciaveis($u), true)) Response::erro(403, 'Você não pode atribuir este perfil');
            $sets[] = 'perfil = ?';
            $params[] = $d['perfil'];
        }
        $novos = array_key_exists('grupo_ids', $d) ? self::grupoIdsValidos($u, $d['grupo_ids']) : null;

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            if ($sets) Database::exec('UPDATE usuarios SET ' . implode(', ', $sets) . ' WHERE id = ?', array_merge($params, [$alvo['id']]));
            if ($novos !== null) {
                $atuais = array_map(fn($l) => (int) $l['grupo_id'], Database::todos('SELECT grupo_id FROM usuario_grupos WHERE usuario_id = ?', [$alvo['id']]));
                foreach (array_intersect(array_diff($atuais, $novos), Escopo::gruposVisiveis($u)) as $g) {
                    Database::exec('DELETE FROM usuario_grupos WHERE usuario_id = ? AND grupo_id = ?', [$alvo['id'], $g]);
                }
                foreach (array_diff($novos, $atuais) as $g) {
                    Database::exec('INSERT INTO usuario_grupos (usuario_id, grupo_id) VALUES (?,?)', [$alvo['id'], $g]);
                }
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        return ['ok' => true];
    }

    public static function resetarSenha(array $p): array
    {
        $u = Auth::usuario();
        Escopo::exigirPerfil($u, 'gestor');
        $alvo = self::alvoNoEscopo($u, (int) $p['id']);
        self::exigirPodeGerenciar($u, $alvo);
        Database::exec(
            'UPDATE usuarios SET senha_hash = ? WHERE id = ?',
            [password_hash((string) Config::get('senha_padrao'), PASSWORD_BCRYPT), $alvo['id']]
        );
        return ['ok' => true];
    }

    public static function apagar(array $p): array
    {
        $u = Auth::usuario();
        Escopo::exigirPerfil($u, 'gestor');
        $alvo = self::alvoNoEscopo($u, (int) $p['id']);
        self::exigirPodeGerenciar($u, $alvo);
        if ($alvo['id'] === $u['id']) Response::erro(422, 'Você não pode excluir a própria conta');
        Database::exec('DELETE FROM usuarios WHERE id = ?', [$alvo['id']]);
        return ['ok' => true];
    }
}
