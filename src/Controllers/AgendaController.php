<?php
class AgendaController
{
    private static function hora(mixed $v, string $campo): ?string
    {
        if ($v === null || $v === '') return null;
        if (!is_string($v) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v)) Response::erro(422, 'Hora inválida (use HH:MM)', [$campo => 'Hora inválida']);
        return $v . ':00';
    }

    private static function campos(array $d, bool $parcial): array
    {
        $o = [];
        if (!$parcial || array_key_exists('titulo', $d)) $o['titulo'] = Conteudo::textoObrigatorio($d, 'titulo', 200);
        if (!$parcial || array_key_exists('data', $d)) $o['data'] = Validador::data($d['data'] ?? null, 'data');
        if (!$parcial || array_key_exists('hora_inicio', $d)) $o['hora_inicio'] = self::hora($d['hora_inicio'] ?? null, 'hora_inicio');
        if (!$parcial || array_key_exists('hora_fim', $d)) $o['hora_fim'] = self::hora($d['hora_fim'] ?? null, 'hora_fim');
        if (!$parcial || array_key_exists('tipo', $d)) {
            $tipo = isset($d['tipo']) && trim((string) $d['tipo']) !== '' ? mb_strtolower(trim((string) $d['tipo'])) : 'atividade';
            if (mb_strlen($tipo) > 30) Response::erro(422, 'Tipo muito longo', ['tipo' => 'Máximo de 30 caracteres']);
            $o['tipo'] = $tipo;
        }
        if (!$parcial || array_key_exists('descricao', $d)) {
            $desc = isset($d['descricao']) ? trim((string) $d['descricao']) : '';
            if (mb_strlen($desc) > 5000) Response::erro(422, 'Descrição muito longa', ['descricao' => 'Máximo de 5000 caracteres']);
            $o['descricao'] = $desc === '' ? null : $desc;
        }
        return $o;
    }

    private static function conferirHoras(?string $ini, ?string $fim): void
    {
        if ($ini !== null && $fim !== null && $fim < $ini) Response::erro(422, 'A hora de término deve ser depois da de início', ['hora_fim' => 'Antes do início']);
    }

    private static function carregar(int $id, array $u): array
    {
        $e = Database::um('SELECT * FROM eventos WHERE id = ?', [$id]);
        if ($e !== null && $e['usuario_id'] !== null) {
            Escopo::exigirOuNaoEncontrado((int) $e['usuario_id'] === $u['id']);
            $e['organizacao_id'] = (int) $e['organizacao_id'];
            $e['grupo_id'] = null;
            return $e;
        }
        return Conteudo::visivel('eventos', $id, $u);
    }

    public static function listar(array $p): array
    {
        $u = Auth::usuario();
        [$filtro, $params] = Conteudo::filtroVisivel($u, 'e');
        $sql = "SELECT e.id, e.titulo, e.descricao, e.tipo, e.data, e.hora_inicio, e.hora_fim, e.oficial, e.grupo_id,
                       e.organizacao_id, e.criado_por, e.usuario_id, g.nome AS grupo_nome,
                       EXISTS(SELECT 1 FROM eventos_salvos s WHERE s.evento_id = e.id AND s.usuario_id = ?) AS salvo
                FROM eventos e LEFT JOIN grupos g ON g.id = e.grupo_id
                WHERE ((e.oficial = 1 AND e.usuario_id IS NULL AND $filtro) OR e.usuario_id = ?)";
        $args = array_merge([$u['id']], $params, [$u['id']]);
        $de = Request::query('de');
        $ate = Request::query('ate');
        if ($de !== null && $de !== '') { $sql .= ' AND e.data >= ?'; $args[] = Validador::data($de, 'de'); }
        if ($ate !== null && $ate !== '') { $sql .= ' AND e.data <= ?'; $args[] = Validador::data($ate, 'ate'); }
        if ($de && $ate && $ate < $de) Response::erro(422, 'O período é inválido: "ate" vem antes de "de"');
        $sql .= ' ORDER BY e.data, e.hora_inicio, e.id';
        $itens = array_map(function ($r) use ($u) {
            $pessoal = $r['usuario_id'] !== null;
            $grupo = $r['grupo_id'] === null ? null : (int) $r['grupo_id'];
            return [
                'id' => (int) $r['id'], 'titulo' => $r['titulo'], 'descricao' => $r['descricao'], 'tipo' => $r['tipo'],
                'data' => $r['data'], 'hora_inicio' => $r['hora_inicio'] ? substr($r['hora_inicio'], 0, 5) : null,
                'hora_fim' => $r['hora_fim'] ? substr($r['hora_fim'], 0, 5) : null,
                'oficial' => (bool) $r['oficial'], 'grupo_id' => $grupo, 'grupo_nome' => $r['grupo_nome'], 'salvo' => (bool) $r['salvo'],
                'pode_editar' => $pessoal || Escopo::podeEditar($u, ['organizacao_id' => (int) $r['organizacao_id'], 'grupo_id' => $grupo, 'criado_por' => $r['criado_por']]),
            ];
        }, Database::todos($sql, $args));
        return ['itens' => $itens];
    }

    public static function criar(array $p): never
    {
        $u = Auth::usuario();
        $d = Request::json();
        $oficial = filter_var($d['oficial'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $grupoId = null;
        $dono = $u['id'];
        if ($oficial) {
            $grupoId = Conteudo::grupoParaPublicar($u, $d['grupo_id'] ?? null);
            $dono = null;
        }
        $c = self::campos($d, false);
        self::conferirHoras($c['hora_inicio'], $c['hora_fim']);
        $id = Database::inserir(
            'INSERT INTO eventos (organizacao_id, grupo_id, usuario_id, titulo, descricao, tipo, data, hora_inicio, hora_fim, oficial, criado_por)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)',
            [$u['organizacao_id'], $grupoId, $dono, $c['titulo'], $c['descricao'], $c['tipo'], $c['data'], $c['hora_inicio'], $c['hora_fim'], $oficial ? 1 : 0, $u['id']]
        );
        Response::json(['id' => $id], 201);
    }

    public static function atualizar(array $p): array
    {
        $u = Auth::usuario();
        $e = self::carregar((int) $p['id'], $u);
        if ($e['usuario_id'] === null && !Escopo::podeEditar($u, $e)) Response::erro(403, 'Você não pode editar este evento');
        $c = self::campos(Request::json(), true);
        self::conferirHoras($c['hora_inicio'] ?? $e['hora_inicio'], $c['hora_fim'] ?? $e['hora_fim']);
        if ($c) {
            $sets = implode(', ', array_map(fn($k) => "$k = ?", array_keys($c)));
            Database::exec("UPDATE eventos SET $sets WHERE id = ?", array_merge(array_values($c), [$e['id']]));
        }
        return ['ok' => true];
    }

    public static function apagar(array $p): array
    {
        $u = Auth::usuario();
        $e = self::carregar((int) $p['id'], $u);
        if ($e['usuario_id'] === null && !Escopo::podeEditar($u, $e)) Response::erro(403, 'Você não pode apagar este evento');
        Database::exec('DELETE FROM eventos WHERE id = ?', [$e['id']]);
        return ['ok' => true];
    }

    public static function salvar(array $p): array
    {
        $u = Auth::usuario();
        $e = self::carregar((int) $p['id'], $u);
        if (Database::exec('DELETE FROM eventos_salvos WHERE evento_id = ? AND usuario_id = ?', [$e['id'], $u['id']]) > 0) return ['salvo' => false];
        Database::exec('INSERT IGNORE INTO eventos_salvos (evento_id, usuario_id) VALUES (?, ?)', [$e['id'], $u['id']]);
        return ['salvo' => true];
    }
}
