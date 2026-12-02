<?php
class ComunicadosController
{
    private const PRIORIDADES = ['normal', 'importante', 'urgente'];

    private static function itens(array $u, ?int $id = null): array
    {
        [$filtro, $params] = Conteudo::filtroVisivel($u, 'c');
        $sql = "SELECT c.id, c.titulo, c.corpo, c.prioridade, c.grupo_id, c.disciplina_id, c.organizacao_id, g.nome AS grupo_nome, disc.nome AS disciplina_nome, c.criado_por,
                       a.nome AS autor_nome, c.criado_em, (l.usuario_id IS NOT NULL) AS lido
                FROM comunicados c
                LEFT JOIN grupos g ON g.id = c.grupo_id
                LEFT JOIN disciplinas disc ON disc.id = c.disciplina_id
                LEFT JOIN usuarios a ON a.id = c.criado_por
                LEFT JOIN comunicado_leituras l ON l.comunicado_id = c.id AND l.usuario_id = ?
                WHERE $filtro" . ($id !== null ? ' AND c.id = ?' : '') . ' ORDER BY c.criado_em DESC, c.id DESC';
        $args = array_merge([$u['id']], $params, $id !== null ? [$id] : []);
        return array_map(fn($r) => [
            'id' => (int) $r['id'], 'titulo' => $r['titulo'], 'corpo' => $r['corpo'], 'prioridade' => $r['prioridade'],
            'grupo_id' => $r['grupo_id'] === null ? null : (int) $r['grupo_id'], 'grupo_nome' => $r['grupo_nome'],
            'disciplina_id' => $r['disciplina_id'] === null ? null : (int) $r['disciplina_id'], 'disciplina_nome' => $r['disciplina_nome'],
            'criado_por' => $r['criado_por'] === null ? null : (int) $r['criado_por'], 'autor_nome' => $r['autor_nome'],
            'criado_em' => $r['criado_em'], 'lido' => (bool) $r['lido'],
            'pode_editar' => Escopo::podeEditar($u, [
                'organizacao_id' => (int) $r['organizacao_id'],
                'grupo_id' => $r['grupo_id'] === null ? null : (int) $r['grupo_id'],
                'criado_por' => $r['criado_por'],
            ]),
        ], Database::todos($sql, $args));
    }

    private static function totalNaoLidos(array $u): int
    {
        return count(array_filter(self::itens($u), fn($i) => !$i['lido']));
    }

    public static function listar(array $p): array
    {
        $u = Auth::usuario();
        $itens = self::itens($u);
        return ['itens' => $itens, 'total_nao_lidos' => count(array_filter($itens, fn($i) => !$i['lido']))];
    }

    public static function obter(array $p): array
    {
        $u = Auth::usuario();
        Conteudo::visivel('comunicados', (int) $p['id'], $u);
        return self::itens($u, (int) $p['id'])[0];
    }

    public static function criar(array $p): never
    {
        $u = Auth::usuario();
        $d = Request::json();
        $grupoId = Conteudo::grupoParaPublicar($u, $d['grupo_id'] ?? null);
        $disciplinaId = Conteudo::disciplinaParaPublicar($u, $d['disciplina_id'] ?? null, $grupoId);
        $titulo = Conteudo::textoObrigatorio($d, 'titulo', 200);
        $corpo = Conteudo::textoObrigatorio($d, 'corpo', 20000);
        $prioridade = $d['prioridade'] ?? 'normal';
        if (!in_array($prioridade, self::PRIORIDADES, true)) Response::erro(422, 'Prioridade inválida', ['prioridade' => 'Inválida']);
        $id = Database::inserir(
            'INSERT INTO comunicados (organizacao_id, grupo_id, disciplina_id, titulo, corpo, prioridade, criado_por) VALUES (?,?,?,?,?,?,?)',
            [$u['organizacao_id'], $grupoId, $disciplinaId, $titulo, $corpo, $prioridade, $u['id']]
        );
        Response::json(['id' => $id], 201);
    }

    public static function atualizar(array $p): array
    {
        $u = Auth::usuario();
        $c = Conteudo::visivel('comunicados', (int) $p['id'], $u);
        if (!Escopo::podeEditar($u, $c)) Response::erro(403, 'Você não pode editar este comunicado');
        $d = Request::json();
        $sets = [];
        $params = [];
        if (array_key_exists('titulo', $d)) { $sets[] = 'titulo = ?'; $params[] = Conteudo::textoObrigatorio($d, 'titulo', 200); }
        if (array_key_exists('corpo', $d)) { $sets[] = 'corpo = ?'; $params[] = Conteudo::textoObrigatorio($d, 'corpo', 20000); }
        if (array_key_exists('prioridade', $d)) {
            if (!in_array($d['prioridade'], self::PRIORIDADES, true)) Response::erro(422, 'Prioridade inválida', ['prioridade' => 'Inválida']);
            $sets[] = 'prioridade = ?';
            $params[] = $d['prioridade'];
        }
        if ($sets) Database::exec('UPDATE comunicados SET ' . implode(', ', $sets) . ' WHERE id = ?', array_merge($params, [$c['id']]));
        return ['ok' => true];
    }

    public static function apagar(array $p): array
    {
        $u = Auth::usuario();
        $c = Conteudo::visivel('comunicados', (int) $p['id'], $u);
        if (!Escopo::podeEditar($u, $c)) Response::erro(403, 'Você não pode apagar este comunicado');
        Database::exec('DELETE FROM comunicados WHERE id = ?', [$c['id']]);
        return ['ok' => true];
    }

    public static function marcarLido(array $p): array
    {
        $u = Auth::usuario();
        $c = Conteudo::visivel('comunicados', (int) $p['id'], $u);
        Database::exec('INSERT IGNORE INTO comunicado_leituras (comunicado_id, usuario_id) VALUES (?, ?)', [$c['id'], $u['id']]);
        return ['ok' => true, 'total_nao_lidos' => self::totalNaoLidos($u)];
    }
}
