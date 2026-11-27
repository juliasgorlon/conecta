<?php
class GruposController
{
    private static function nomeEmUso(int $orgId, string $nome, ?int $ignorarId = null): bool
    {
        return Database::um('SELECT 1 FROM grupos WHERE organizacao_id = ? AND nome = ? AND id <> ?', [$orgId, $nome, $ignorarId ?? 0]) !== null;
    }

    public static function listar(array $p): array
    {
        $u = Auth::usuario();
        if ($u['organizacao_id'] === null) return [];
        if ($u['perfil'] === 'gestor' && $u['gestor_global']) {
            $linhas = Database::todos('SELECT id, nome, codigo, ativo FROM grupos WHERE organizacao_id = ? ORDER BY nome', [$u['organizacao_id']]);
        } else {
            $ids = Escopo::gruposVisiveis($u);
            if (!$ids) return [];
            $linhas = Database::todos(
                'SELECT id, nome, codigo, ativo FROM grupos WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY nome',
                $ids
            );
        }
        return array_map(fn($l) => ['id' => (int) $l['id'], 'nome' => $l['nome'], 'codigo' => $l['codigo'], 'ativo' => (bool) $l['ativo']], $linhas);
    }

    public static function criar(array $p): never
    {
        $u = Auth::usuario();
        Escopo::exigirPerfil($u, 'gestor');
        if (!$u['gestor_global']) Response::erro(403, 'Apenas o gestor global cria grupos');
        $d = Request::json();
        Validador::obrigatorio($d, ['nome']);
        $nome = trim((string) $d['nome']);
        if (self::nomeEmUso($u['organizacao_id'], $nome)) Response::erro(422, 'Já existe um grupo com este nome', ['nome' => 'Nome já usado']);
        $codigo = isset($d['codigo']) && trim((string) $d['codigo']) !== '' ? trim((string) $d['codigo']) : null;
        $id = Database::inserir('INSERT INTO grupos (organizacao_id, nome, codigo) VALUES (?,?,?)', [$u['organizacao_id'], $nome, $codigo]);
        Response::json(['id' => $id, 'nome' => $nome, 'codigo' => $codigo, 'ativo' => true], 201);
    }

    public static function atualizar(array $p): array
    {
        $u = Auth::usuario();
        Escopo::exigirPerfil($u, 'gestor');
        $id = (int) $p['id'];
        $grupo = Database::um('SELECT id, organizacao_id FROM grupos WHERE id = ? AND organizacao_id = ?', [$id, $u['organizacao_id']]);
        Escopo::exigirOuNaoEncontrado($grupo !== null && ($u['gestor_global'] || Escopo::podeVerGrupo($u, $id)));
        $d = Request::json();
        $sets = [];
        $params = [];
        if (array_key_exists('nome', $d)) {
            Validador::obrigatorio($d, ['nome']);
            $nome = trim((string) $d['nome']);
            if (self::nomeEmUso($u['organizacao_id'], $nome, $id)) Response::erro(422, 'Já existe um grupo com este nome', ['nome' => 'Nome já usado']);
            $sets[] = 'nome = ?';
            $params[] = $nome;
        }
        if (array_key_exists('codigo', $d)) {
            $sets[] = 'codigo = ?';
            $params[] = trim((string) $d['codigo']) === '' ? null : trim((string) $d['codigo']);
        }
        if (array_key_exists('ativo', $d)) {
            if (!$u['gestor_global']) Response::erro(403, 'Apenas o gestor global ativa ou desativa grupos');
            $ativo = filter_var($d['ativo'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($ativo === null) Response::erro(422, 'Valor inválido para ativo', ['ativo' => 'Inválido']);
            $sets[] = 'ativo = ?';
            $params[] = $ativo ? 1 : 0;
        }
        if ($sets) Database::exec('UPDATE grupos SET ' . implode(', ', $sets) . ' WHERE id = ?', array_merge($params, [$id]));
        return ['ok' => true];
    }
}
