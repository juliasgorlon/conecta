<?php
class DocumentosController
{
    public static function listar(array $p): array
    {
        $u = Auth::usuario();
        [$filtro, $params] = Conteudo::filtroVisivel($u, 'd');
        $sql = "SELECT d.id, d.titulo, d.categoria, d.grupo_id, d.disciplina_id, d.organizacao_id, d.criado_por, g.nome AS grupo_nome, disc.nome AS disciplina_nome,
                       d.nome_original, d.mime, d.tamanho, a.nome AS autor_nome, d.criado_em
                FROM documentos d
                LEFT JOIN grupos g ON g.id = d.grupo_id
                LEFT JOIN disciplinas disc ON disc.id = d.disciplina_id
                LEFT JOIN usuarios a ON a.id = d.criado_por
                WHERE $filtro";
        $categoria = Request::query('categoria');
        if (is_string($categoria) && $categoria !== '' && $categoria !== 'todos') {
            $sql .= ' AND d.categoria = ?';
            $params[] = $categoria;
        }
        $q = Request::query('q');
        if (is_string($q) && trim($q) !== '') {
            $like = '%' . addcslashes(trim($q), '\\%_') . '%';
            $sql .= ' AND (d.titulo LIKE ? OR d.nome_original LIKE ?)';
            array_push($params, $like, $like);
        }
        $sql .= ' ORDER BY d.criado_em DESC, d.id DESC';
        $itens = array_map(function ($r) use ($u) {
            $grupo = $r['grupo_id'] === null ? null : (int) $r['grupo_id'];
            return [
                'id' => (int) $r['id'], 'titulo' => $r['titulo'], 'categoria' => $r['categoria'],
                'grupo_id' => $grupo, 'grupo_nome' => $r['grupo_nome'],
                'disciplina_id' => $r['disciplina_id'] === null ? null : (int) $r['disciplina_id'], 'disciplina_nome' => $r['disciplina_nome'],
                'nome_original' => $r['nome_original'],
                'mime' => $r['mime'], 'tamanho' => (int) $r['tamanho'], 'autor_nome' => $r['autor_nome'], 'criado_em' => $r['criado_em'],
                'pode_editar' => Escopo::podeEditar($u, ['organizacao_id' => (int) $r['organizacao_id'], 'grupo_id' => $grupo, 'criado_por' => $r['criado_por']]),
            ];
        }, Database::todos($sql, $params));
        return ['itens' => $itens];
    }

    public static function criar(array $p): never
    {
        $u = Auth::usuario();
        $d = Request::json();
        $grupoId = Conteudo::grupoParaPublicar($u, $d['grupo_id'] ?? null);
        $disciplinaId = Conteudo::disciplinaParaPublicar($u, $d['disciplina_id'] ?? null, $grupoId);
        $titulo = Conteudo::textoObrigatorio($d, 'titulo', 200);
        $categoria = isset($d['categoria']) && trim((string) $d['categoria']) !== '' ? mb_strtolower(trim((string) $d['categoria'])) : 'geral';
        if (mb_strlen($categoria) > 40) Response::erro(422, 'Categoria muito longa', ['categoria' => 'Máximo de 40 caracteres']);

        $up = Upload::validar('arquivo');
        $caminho = Upload::guardar($up, $u['organizacao_id']);
        try {
            $id = Database::inserir(
                'INSERT INTO documentos (organizacao_id, grupo_id, disciplina_id, titulo, categoria, caminho, nome_original, mime, tamanho, criado_por) VALUES (?,?,?,?,?,?,?,?,?,?)',
                [$u['organizacao_id'], $grupoId, $disciplinaId, $titulo, $categoria, $caminho, $up['nome'], $up['mime'], $up['tamanho'], $u['id']]
            );
        } catch (Throwable $e) {
            Upload::apagar($caminho);
            throw $e;
        }
        Response::json(['id' => $id], 201);
    }

    public static function baixar(array $p): never
    {
        $d = Conteudo::visivel('documentos', (int) $p['id'], Auth::usuario());
        Upload::enviar((string) $d['caminho'], (string) $d['mime'], (string) $d['nome_original'], false);
    }

    public static function apagar(array $p): array
    {
        $u = Auth::usuario();
        $d = Conteudo::visivel('documentos', (int) $p['id'], $u);
        if (!Escopo::podeEditar($u, $d)) Response::erro(403, 'Você não pode apagar este documento');
        Database::exec('DELETE FROM documentos WHERE id = ?', [$d['id']]);
        Upload::apagar((string) $d['caminho']);
        return ['ok' => true];
    }
}
