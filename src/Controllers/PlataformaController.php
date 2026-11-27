<?php
class PlataformaController
{
    private static function admin(): array
    {
        $u = Auth::usuario();
        Escopo::exigirPerfil($u, 'admin_plataforma');
        return $u;
    }

    public static function listar(array $p): array
    {
        self::admin();
        $linhas = Database::todos(
            'SELECT o.id, o.nome, o.tipo, o.ativo,
                    (SELECT COUNT(*) FROM usuarios u WHERE u.organizacao_id = o.id) AS usuarios,
                    (SELECT COUNT(*) FROM grupos g WHERE g.organizacao_id = o.id) AS grupos
             FROM organizacoes o ORDER BY o.nome'
        );
        return array_map(fn($l) => [
            'id' => (int) $l['id'], 'nome' => $l['nome'], 'tipo' => $l['tipo'], 'ativo' => (bool) $l['ativo'],
            'usuarios' => (int) $l['usuarios'], 'grupos' => (int) $l['grupos'],
        ], $linhas);
    }

    public static function criar(array $p): never
    {
        self::admin();
        $d = Request::json();
        Validador::obrigatorio($d, ['nome', 'tipo']);
        if (!in_array($d['tipo'], ['faculdade', 'empresa'], true)) Response::erro(422, 'Tipo inválido', ['tipo' => 'Use faculdade ou empresa']);
        $nome = trim((string) $d['nome']);
        if (mb_strlen($nome) > 150) Response::erro(422, 'Nome muito longo', ['nome' => 'Máximo de 150 caracteres']);
        $id = Database::inserir('INSERT INTO organizacoes (nome, tipo) VALUES (?, ?)', [$nome, $d['tipo']]);
        Response::json(['id' => $id], 201);
    }

    public static function atualizar(array $p): array
    {
        self::admin();
        $id = (int) $p['id'];
        Escopo::exigirOuNaoEncontrado(Database::um('SELECT 1 FROM organizacoes WHERE id = ?', [$id]) !== null);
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
            $sets[] = 'ativo = ?';
            $params[] = $ativo ? 1 : 0;
        }
        if ($sets) Database::exec('UPDATE organizacoes SET ' . implode(', ', $sets) . ' WHERE id = ?', array_merge($params, [$id]));
        return ['ok' => true];
    }

    public static function criarGestor(array $p): never
    {
        self::admin();
        $orgId = (int) $p['id'];
        Escopo::exigirOuNaoEncontrado(Database::um('SELECT 1 FROM organizacoes WHERE id = ?', [$orgId]) !== null);
        $d = Request::json();
        Validador::obrigatorio($d, ['nome', 'email']);
        $email = mb_strtolower(trim((string) $d['email']));
        Validador::email($email);
        if (UsuariosController::emailEmUso($email)) Response::erro(422, 'E-mail já cadastrado', ['email' => 'E-mail já cadastrado']);
        $id = UsuariosController::criarUsuario($orgId, trim((string) $d['nome']), $email, 'gestor', true, []);
        Response::json(['id' => $id], 201);
    }
}
