<?php
class FeedController
{
    private const LIMITE = 100;

    public static function listar(array $p): array
    {
        $u = Auth::usuario();
        [$filtro, $params] = Conteudo::filtroVisivel($u, 'p');
        $sql = "SELECT p.id, p.titulo, p.texto, p.categoria, p.selo, p.chamada, p.fixada, p.grupo_id, p.disciplina_id, p.organizacao_id, p.criado_por, p.imagem_caminho,
                       g.nome AS grupo_nome, disc.nome AS disciplina_nome, a.nome AS autor_nome, p.criado_em,
                       (SELECT COUNT(*) FROM curtidas c WHERE c.publicacao_id = p.id) AS curtidas,
                       EXISTS(SELECT 1 FROM curtidas c WHERE c.publicacao_id = p.id AND c.usuario_id = ?) AS curtiu,
                       EXISTS(SELECT 1 FROM publicacoes_salvas s WHERE s.publicacao_id = p.id AND s.usuario_id = ?) AS salvo,
                       (SELECT COUNT(*) FROM publicacao_visualizacoes v WHERE v.publicacao_id = p.id) AS visualizacoes,
                       EXISTS(SELECT 1 FROM publicacao_visualizacoes v WHERE v.publicacao_id = p.id AND v.usuario_id = ?) AS visto,
                       (SELECT COUNT(*) FROM comentarios m WHERE m.publicacao_id = p.id) AS total_comentarios
                FROM publicacoes p
                LEFT JOIN grupos g ON g.id = p.grupo_id
                LEFT JOIN disciplinas disc ON disc.id = p.disciplina_id
                LEFT JOIN usuarios a ON a.id = p.criado_por
                WHERE $filtro";
        $args = array_merge([$u['id'], $u['id'], $u['id']], $params);
        $filtroPedido = Request::query('filtro', 'todos');
        if ($filtroPedido === 'salvos') {
            $sql .= ' AND EXISTS(SELECT 1 FROM publicacoes_salvas s2 WHERE s2.publicacao_id = p.id AND s2.usuario_id = ?)';
            $args[] = $u['id'];
        } elseif (is_string($filtroPedido) && $filtroPedido !== '' && $filtroPedido !== 'todos') {
            $sql .= ' AND p.categoria = ?';
            $args[] = $filtroPedido;
        }
        $sql .= ' ORDER BY p.criado_em DESC, p.id DESC LIMIT ' . self::LIMITE;
        $itens = array_map(function ($r) use ($u) {
            $grupo = $r['grupo_id'] === null ? null : (int) $r['grupo_id'];
            $escopo = ['organizacao_id' => (int) $r['organizacao_id'], 'grupo_id' => $grupo, 'criado_por' => $r['criado_por']];
            return [
                'id' => (int) $r['id'], 'titulo' => $r['titulo'], 'texto' => $r['texto'], 'categoria' => $r['categoria'],
                'selo' => $r['selo'], 'chamada' => $r['chamada'], 'fixada' => (bool) $r['fixada'],
                'grupo_id' => $grupo, 'grupo_nome' => $r['grupo_nome'],
                'disciplina_id' => $r['disciplina_id'] === null ? null : (int) $r['disciplina_id'], 'disciplina_nome' => $r['disciplina_nome'],
                'autor_nome' => $r['autor_nome'], 'criado_em' => $r['criado_em'],
                'imagem_url' => $r['imagem_caminho'] ? '/api/feed/' . $r['id'] . '/imagem' : null,
                'curtidas' => (int) $r['curtidas'], 'curtiu' => (bool) $r['curtiu'], 'salvo' => (bool) $r['salvo'],
                'visualizacoes' => (int) $r['visualizacoes'], 'visto' => (bool) $r['visto'],
                'total_comentarios' => (int) $r['total_comentarios'],
                'pode_editar' => Escopo::podeEditar($u, $escopo),
                'pode_fixar' => Escopo::podeModerar($u, $escopo),
            ];
        }, Database::todos($sql, $args));
        [$filtroSalvos, $paramsSalvos] = Conteudo::filtroVisivel($u, 'p');
        $totalSalvos = (int) Database::um(
            "SELECT COUNT(*) c FROM publicacoes_salvas s JOIN publicacoes p ON p.id = s.publicacao_id WHERE s.usuario_id = ? AND $filtroSalvos",
            array_merge([$u['id']], $paramsSalvos)
        )['c'];
        return ['itens' => $itens, 'total_salvos' => $totalSalvos];
    }

    private static function textoOpcional(array $d, string $campo, int $max): ?string
    {
        $v = isset($d[$campo]) ? trim((string) $d[$campo]) : '';
        if ($v === '') return null;
        if (mb_strlen($v) > $max) Response::erro(422, "Máximo de $max caracteres", [$campo => "Máximo de $max caracteres"]);
        return $v;
    }

    public static function criar(array $p): never
    {
        $u = Auth::usuario();
        $d = Request::json();
        $grupoId = Conteudo::grupoParaPublicar($u, $d['grupo_id'] ?? null);
        $disciplinaId = Conteudo::disciplinaParaPublicar($u, $d['disciplina_id'] ?? null, $grupoId);
        $titulo = Conteudo::textoObrigatorio($d, 'titulo', 200);
        $texto = Conteudo::textoObrigatorio($d, 'texto', 20000);
        $categoria = isset($d['categoria']) && trim((string) $d['categoria']) !== '' ? mb_strtolower(trim((string) $d['categoria'])) : 'institucional';
        if (mb_strlen($categoria) > 40) Response::erro(422, 'Categoria muito longa', ['categoria' => 'Máximo de 40 caracteres']);
        $selo = self::textoOpcional($d, 'selo', 40);
        $chamada = self::textoOpcional($d, 'chamada', 160);
        $fixada = filter_var($d['fixada'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if ($fixada && !Escopo::podeModerar($u, ['organizacao_id' => $u['organizacao_id'], 'grupo_id' => $grupoId])) {
            Response::erro(403, 'Somente a coordenação pode fixar publicações');
        }

        $up = Upload::validar('imagem', ['png', 'jpg', 'jpeg'], false);
        $caminho = $up ? Upload::guardar($up, $u['organizacao_id']) : null;
        try {
            $id = Database::inserir(
                'INSERT INTO publicacoes (organizacao_id, grupo_id, disciplina_id, titulo, texto, categoria, selo, chamada, fixada, imagem_caminho, imagem_mime, criado_por) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
                [$u['organizacao_id'], $grupoId, $disciplinaId, $titulo, $texto, $categoria, $selo, $chamada, $fixada ? 1 : 0, $caminho, $up['mime'] ?? null, $u['id']]
            );
        } catch (Throwable $e) {
            Upload::apagar($caminho);
            throw $e;
        }
        Response::json(['id' => $id], 201);
    }

    public static function apagar(array $p): array
    {
        $u = Auth::usuario();
        $pub = Conteudo::visivel('publicacoes', (int) $p['id'], $u);
        if (!Escopo::podeEditar($u, $pub)) Response::erro(403, 'Você não pode apagar esta publicação');
        Database::exec('DELETE FROM publicacoes WHERE id = ?', [$pub['id']]);
        Upload::apagar($pub['imagem_caminho']);
        return ['ok' => true];
    }

    public static function imagem(array $p): never
    {
        $pub = Conteudo::visivel('publicacoes', (int) $p['id'], Auth::usuario());
        if (!$pub['imagem_caminho']) Response::erro(404, 'Esta publicação não tem imagem');
        Upload::enviar($pub['imagem_caminho'], (string) $pub['imagem_mime'], 'imagem-' . $pub['id'], true);
    }

    private static function alternar(string $tabela, int $pubId, int $uid): bool
    {
        if (!in_array($tabela, ['curtidas', 'publicacoes_salvas'], true)) throw new LogicException('Tabela inválida');
        if (Database::exec("DELETE FROM $tabela WHERE publicacao_id = ? AND usuario_id = ?", [$pubId, $uid]) > 0) return false;
        Database::exec("INSERT IGNORE INTO $tabela (publicacao_id, usuario_id) VALUES (?, ?)", [$pubId, $uid]);
        return true;
    }

    public static function curtir(array $p): array
    {
        $u = Auth::usuario();
        $pub = Conteudo::visivel('publicacoes', (int) $p['id'], $u);
        $curtiu = self::alternar('curtidas', (int) $pub['id'], $u['id']);
        $total = (int) Database::um('SELECT COUNT(*) c FROM curtidas WHERE publicacao_id = ?', [$pub['id']])['c'];
        return ['curtiu' => $curtiu, 'curtidas' => $total];
    }

    public static function salvar(array $p): array
    {
        $u = Auth::usuario();
        $pub = Conteudo::visivel('publicacoes', (int) $p['id'], $u);
        return ['salvo' => self::alternar('publicacoes_salvas', (int) $pub['id'], $u['id'])];
    }

    public static function visto(array $p): array
    {
        $u = Auth::usuario();
        $pub = Conteudo::visivel('publicacoes', (int) $p['id'], $u);
        Database::exec('INSERT IGNORE INTO publicacao_visualizacoes (publicacao_id, usuario_id) VALUES (?, ?)', [$pub['id'], $u['id']]);
        $total = (int) Database::um('SELECT COUNT(*) c FROM publicacao_visualizacoes WHERE publicacao_id = ?', [$pub['id']])['c'];
        return ['visto' => true, 'visualizacoes' => $total];
    }

    public static function fixar(array $p): array
    {
        $u = Auth::usuario();
        $pub = Conteudo::visivel('publicacoes', (int) $p['id'], $u);
        if (!Escopo::podeModerar($u, $pub)) Response::erro(403, 'Somente a coordenação pode fixar publicações');
        $nova = $pub['fixada'] ? 0 : 1;
        Database::exec('UPDATE publicacoes SET fixada = ? WHERE id = ?', [$nova, $pub['id']]);
        return ['fixada' => (bool) $nova];
    }

    public static function comentarios(array $p): array
    {
        $u = Auth::usuario();
        $pub = Conteudo::visivel('publicacoes', (int) $p['id'], $u);
        $linhas = Database::todos(
            'SELECT m.id, m.texto, m.autor_id, a.nome AS autor_nome, m.criado_em
             FROM comentarios m JOIN usuarios a ON a.id = m.autor_id WHERE m.publicacao_id = ? ORDER BY m.criado_em, m.id',
            [$pub['id']]
        );
        return ['itens' => array_map(fn($r) => [
            'id' => (int) $r['id'], 'texto' => $r['texto'], 'autor_id' => (int) $r['autor_id'],
            'autor_nome' => $r['autor_nome'], 'criado_em' => $r['criado_em'],
        ], $linhas)];
    }

    public static function comentar(array $p): never
    {
        $u = Auth::usuario();
        $pub = Conteudo::visivel('publicacoes', (int) $p['id'], $u);
        $texto = Conteudo::textoObrigatorio(Request::json(), 'texto', 1000);
        $id = Database::inserir(
            'INSERT INTO comentarios (organizacao_id, publicacao_id, autor_id, texto) VALUES (?,?,?,?)',
            [$u['organizacao_id'], $pub['id'], $u['id'], $texto]
        );
        Response::json(['id' => $id, 'texto' => $texto, 'autor_nome' => $u['nome']], 201);
    }
}
