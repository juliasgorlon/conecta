<?php
class ContatoController
{
    private static function gestorDoEscopo(array $u, array $m): bool
    {
        return $u['perfil'] === 'gestor' && Escopo::podeVerGrupo($u, (int) $m['grupo_id']);
    }

    private static function sql(): string
    {
        return 'SELECT m.id, m.assunto, m.mensagem, m.grupo_id, m.autor_id, m.resposta, m.respondido_em, m.criado_em,
                       g.nome AS grupo_nome, a.nome AS autor_nome, r.nome AS respondido_por_nome
                FROM mensagens_contato m
                JOIN grupos g ON g.id = m.grupo_id
                JOIN usuarios a ON a.id = m.autor_id
                LEFT JOIN usuarios r ON r.id = m.respondido_por';
    }

    private static function item(array $r, array $u): array
    {
        return [
            'id' => (int) $r['id'], 'assunto' => $r['assunto'], 'mensagem' => $r['mensagem'],
            'grupo_id' => (int) $r['grupo_id'], 'grupo_nome' => $r['grupo_nome'],
            'autor_id' => (int) $r['autor_id'], 'autor_nome' => $r['autor_nome'], 'criado_em' => $r['criado_em'],
            'resposta' => $r['resposta'], 'respondido_por_nome' => $r['respondido_por_nome'], 'respondido_em' => $r['respondido_em'],
            'pode_responder' => self::gestorDoEscopo($u, $r),
        ];
    }

    private static function carregar(int $id, array $u): array
    {
        $r = Database::um(self::sql() . ' WHERE m.id = ? AND m.organizacao_id = ?', [$id, $u['organizacao_id']]);
        Escopo::exigirOuNaoEncontrado($r !== null && ((int) $r['autor_id'] === $u['id'] || self::gestorDoEscopo($u, $r)));
        return $r;
    }

    public static function listar(array $p): array
    {
        $u = Auth::usuario();
        $where = ' WHERE m.organizacao_id = ? AND (m.autor_id = ?';
        $args = [$u['organizacao_id'], $u['id']];
        if ($u['perfil'] === 'gestor' && ($grupos = Escopo::gruposVisiveis($u))) {
            $where .= ' OR m.grupo_id IN (' . implode(',', array_fill(0, count($grupos), '?')) . ')';
            $args = array_merge($args, $grupos);
        }
        $linhas = Database::todos(self::sql() . $where . ') ORDER BY m.criado_em DESC, m.id DESC', $args);
        return ['itens' => array_map(fn($r) => self::item($r, $u), $linhas)];
    }

    public static function obter(array $p): array
    {
        $u = Auth::usuario();
        return self::item(self::carregar((int) $p['id'], $u), $u);
    }

    public static function criar(array $p): never
    {
        $u = Auth::usuario();
        $d = Request::json();
        if (!isset($d['grupo_id']) || !is_numeric($d['grupo_id'])) Response::erro(422, 'Escolha o grupo que receberá a mensagem', ['grupo_id' => 'Obrigatório']);
        $assunto = Conteudo::textoObrigatorio($d, 'assunto', 200);
        $mensagem = Conteudo::textoObrigatorio($d, 'mensagem', 5000);
        $grupoId = (int) $d['grupo_id'];
        if (!Escopo::podeVerGrupo($u, $grupoId)) Response::erro(403, 'Grupo fora do seu escopo');
        $id = Database::inserir(
            'INSERT INTO mensagens_contato (organizacao_id, grupo_id, autor_id, assunto, mensagem) VALUES (?,?,?,?,?)',
            [$u['organizacao_id'], $grupoId, $u['id'], $assunto, $mensagem]
        );
        Response::json(['id' => $id], 201);
    }

    public static function responder(array $p): array
    {
        $u = Auth::usuario();
        $m = self::carregar((int) $p['id'], $u);
        if (!self::gestorDoEscopo($u, $m)) Response::erro(403, 'Somente a coordenação responsável pode responder');
        $resposta = Conteudo::textoObrigatorio(Request::json(), 'resposta', 5000);
        Database::exec('UPDATE mensagens_contato SET resposta = ?, respondido_por = ?, respondido_em = NOW() WHERE id = ?', [$resposta, $u['id'], $m['id']]);
        return ['ok' => true];
    }
}
