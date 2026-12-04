<?php
class ContatoController
{
    private static function gestorDoEscopo(array $u, array $m): bool
    {
        return $u['perfil'] === 'gestor' && ($m['destinatario_id'] ?? null) === null && Escopo::podeVerGrupo($u, (int) $m['grupo_id']);
    }

    private static function podeResponder(array $u, array $m): bool
    {
        if (($m['destinatario_id'] ?? null) !== null) return (int) $m['destinatario_id'] === $u['id'];
        return self::gestorDoEscopo($u, $m);
    }

    private static function sql(): string
    {
        return 'SELECT m.id, m.assunto, m.mensagem, m.grupo_id, m.disciplina_id, m.destinatario_id, m.autor_id, m.resposta, m.respondido_em, m.criado_em,
                       g.nome AS grupo_nome, disc.nome AS disciplina_nome, dest.nome AS destinatario_nome,
                       a.nome AS autor_nome, r.nome AS respondido_por_nome
                FROM mensagens_contato m
                JOIN grupos g ON g.id = m.grupo_id
                LEFT JOIN disciplinas disc ON disc.id = m.disciplina_id
                LEFT JOIN usuarios dest ON dest.id = m.destinatario_id
                JOIN usuarios a ON a.id = m.autor_id
                LEFT JOIN usuarios r ON r.id = m.respondido_por';
    }

    private static function item(array $r, array $u): array
    {
        return [
            'id' => (int) $r['id'], 'assunto' => $r['assunto'], 'mensagem' => $r['mensagem'],
            'grupo_id' => (int) $r['grupo_id'], 'grupo_nome' => $r['grupo_nome'],
            'disciplina_id' => $r['disciplina_id'] === null ? null : (int) $r['disciplina_id'], 'disciplina_nome' => $r['disciplina_nome'],
            'destinatario_id' => $r['destinatario_id'] === null ? null : (int) $r['destinatario_id'], 'destinatario_nome' => $r['destinatario_nome'],
            'autor_id' => (int) $r['autor_id'], 'autor_nome' => $r['autor_nome'], 'criado_em' => $r['criado_em'],
            'resposta' => $r['resposta'], 'respondido_por_nome' => $r['respondido_por_nome'], 'respondido_em' => $r['respondido_em'],
            'pode_responder' => self::podeResponder($u, $r),
        ];
    }

    private static function carregar(int $id, array $u): array
    {
        $r = Database::um(self::sql() . ' WHERE m.id = ? AND m.organizacao_id = ?', [$id, $u['organizacao_id']]);
        Escopo::exigirOuNaoEncontrado($r !== null && ((int) $r['autor_id'] === $u['id'] || self::podeResponder($u, $r)));
        return $r;
    }

    private static function professoresDisponiveis(array $u): array
    {
        if (($u['org_tipo'] ?? null) !== 'faculdade') return [];
        $grupos = Escopo::gruposVisiveis($u);
        if (!$grupos) return [];
        $in = implode(',', array_fill(0, count($grupos), '?'));
        return array_map(fn($r) => [
            'disciplina_id' => (int) $r['disciplina_id'],
            'disciplina_nome' => $r['disciplina_nome'],
            'grupo_id' => (int) $r['grupo_id'],
            'professor_id' => (int) $r['professor_id'],
            'professor_nome' => $r['professor_nome'],
        ], Database::todos(
            "SELECT d.id AS disciplina_id, d.nome AS disciplina_nome, d.grupo_id, u.id AS professor_id, u.nome AS professor_nome
             FROM disciplinas d
             JOIN disciplina_instrutores di ON di.disciplina_id = d.id
             JOIN usuarios u ON u.id = di.usuario_id AND u.ativo = 1
             WHERE d.organizacao_id = ? AND d.grupo_id IN ($in)
             ORDER BY d.nome, u.nome",
            array_merge([$u['organizacao_id']], $grupos)
        ));
    }

    public static function listar(array $p): array
    {
        $u = Auth::usuario();
        $where = ' WHERE m.organizacao_id = ? AND (m.autor_id = ? OR m.destinatario_id = ?';
        $args = [$u['organizacao_id'], $u['id'], $u['id']];
        if ($u['perfil'] === 'gestor' && ($grupos = Escopo::gruposVisiveis($u))) {
            $where .= ' OR (m.destinatario_id IS NULL AND m.grupo_id IN (' . implode(',', array_fill(0, count($grupos), '?')) . '))';
            $args = array_merge($args, $grupos);
        }
        $linhas = Database::todos(self::sql() . $where . ') ORDER BY m.criado_em DESC, m.id DESC', $args);
        return ['itens' => array_map(fn($r) => self::item($r, $u), $linhas), 'professores' => self::professoresDisponiveis($u)];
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
        $assunto = Conteudo::textoObrigatorio($d, 'assunto', 200);
        $mensagem = Conteudo::textoObrigatorio($d, 'mensagem', 5000);
        $disciplinaId = isset($d['disciplina_id']) && is_numeric($d['disciplina_id']) ? (int) $d['disciplina_id'] : null;
        $destinatarioId = isset($d['destinatario_id']) && is_numeric($d['destinatario_id']) ? (int) $d['destinatario_id'] : null;
        if ($disciplinaId !== null || $destinatarioId !== null) {
            if (($u['org_tipo'] ?? null) !== 'faculdade' || !$disciplinaId || !$destinatarioId) {
                Response::erro(422, 'Destinatário inválido', ['destino' => 'Inválido']);
            }
            $disc = Database::um('SELECT id, grupo_id FROM disciplinas WHERE id = ? AND organizacao_id = ?', [$disciplinaId, $u['organizacao_id']]);
            if ($disc === null || !Escopo::podeVerGrupo($u, (int) $disc['grupo_id'])) {
                Response::erro(403, 'Disciplina fora do seu escopo');
            }
            $prof = Database::um(
                'SELECT 1 FROM disciplina_instrutores di JOIN usuarios u ON u.id = di.usuario_id WHERE di.disciplina_id = ? AND di.usuario_id = ? AND u.ativo = 1',
                [$disciplinaId, $destinatarioId]
            );
            if ($prof === null) Response::erro(422, 'Professor inválido para esta disciplina', ['destino' => 'Inválido']);
            $grupoId = (int) $disc['grupo_id'];
        } else {
            if (!isset($d['grupo_id']) || !is_numeric($d['grupo_id'])) Response::erro(422, 'Escolha o destinatário da mensagem', ['grupo_id' => 'Obrigatório']);
            $grupoId = (int) $d['grupo_id'];
            if (!Escopo::podeVerGrupo($u, $grupoId)) Response::erro(403, 'Grupo fora do seu escopo');
        }
        $id = Database::inserir(
            'INSERT INTO mensagens_contato (organizacao_id, grupo_id, disciplina_id, destinatario_id, autor_id, assunto, mensagem) VALUES (?,?,?,?,?,?,?)',
            [$u['organizacao_id'], $grupoId, $disciplinaId, $destinatarioId, $u['id'], $assunto, $mensagem]
        );
        Response::json(['id' => $id], 201);
    }

    public static function responder(array $p): array
    {
        $u = Auth::usuario();
        $m = self::carregar((int) $p['id'], $u);
        if (!self::podeResponder($u, $m)) Response::erro(403, 'Você não tem permissão para responder esta mensagem');
        $resposta = Conteudo::textoObrigatorio(Request::json(), 'resposta', 5000);
        Database::exec('UPDATE mensagens_contato SET resposta = ?, respondido_por = ?, respondido_em = NOW() WHERE id = ?', [$resposta, $u['id'], $m['id']]);
        return ['ok' => true];
    }
}
