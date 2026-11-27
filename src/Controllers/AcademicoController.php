<?php
class AcademicoController
{
    private static function faculdade(array $u): void
    {
        if (($u['org_tipo'] ?? null) !== 'faculdade') Response::erro(404, 'Não encontrado');
    }

    private static function disciplina(int $id, array $u): array
    {
        $d = Database::um('SELECT * FROM disciplinas WHERE id = ? AND organizacao_id = ?', [$id, $u['organizacao_id']]);
        Escopo::exigirOuNaoEncontrado($d !== null && Escopo::podeVerGrupo($u, (int) $d['grupo_id']));
        $d['id'] = (int) $d['id'];
        $d['grupo_id'] = (int) $d['grupo_id'];
        return $d;
    }

    private static function ehInstrutorDa(array $u, int $disciplinaId): bool
    {
        return Database::um('SELECT 1 FROM disciplina_instrutores WHERE disciplina_id = ? AND usuario_id = ?', [$disciplinaId, $u['id']]) !== null;
    }

    private static function podeLancar(array $u, array $d): bool
    {
        if ($u['perfil'] === 'instrutor') return self::ehInstrutorDa($u, $d['id']);
        return $u['perfil'] === 'gestor';
    }

    private static function exigirLancar(array $u, array $d): void
    {
        if (!self::podeLancar($u, $d)) Response::erro(403, 'Você não pode lançar notas ou faltas nesta disciplina');
    }

    private static function matriculado(int $disciplinaId, int $usuarioId): bool
    {
        return Database::um('SELECT 1 FROM disciplina_membros WHERE disciplina_id = ? AND usuario_id = ?', [$disciplinaId, $usuarioId]) !== null;
    }

    private static function resumo(array $d, ?int $membroId): array
    {
        $id = (int) $d['id'];
        $inst = array_column(Database::todos(
            'SELECT u.nome FROM disciplina_instrutores di JOIN usuarios u ON u.id = di.usuario_id WHERE di.disciplina_id = ? ORDER BY u.nome', [$id]
        ), 'nome');
        $aulas = (int) Database::um('SELECT COUNT(*) c FROM aulas WHERE disciplina_id = ?', [$id])['c'];
        $out = [
            'id' => $id, 'nome' => $d['nome'], 'codigo' => $d['codigo'], 'grupo_id' => (int) $d['grupo_id'],
            'grupo_nome' => $d['grupo_nome'] ?? null, 'limite_faltas' => (int) $d['limite_faltas'],
            'instrutores' => $inst, 'aulas_total' => $aulas,
        ];
        if ($membroId !== null) {
            $out['avaliacoes'] = array_map(fn($a) => [
                'id' => (int) $a['id'], 'nome' => $a['nome'], 'nota_maxima' => (float) $a['nota_maxima'],
                'nota' => $a['valor'] === null ? null : (float) $a['valor'],
            ], Database::todos(
                'SELECT a.id, a.nome, a.nota_maxima, n.valor FROM avaliacoes a
                 LEFT JOIN notas n ON n.avaliacao_id = a.id AND n.membro_id = ? WHERE a.disciplina_id = ? ORDER BY a.id',
                [$membroId, $id]
            ));
            $faltas = (int) Database::um(
                'SELECT COUNT(*) c FROM frequencias f JOIN aulas au ON au.id = f.aula_id
                 WHERE au.disciplina_id = ? AND f.membro_id = ? AND f.presente = 0',
                [$id, $membroId]
            )['c'];
            $out['faltas'] = $faltas;
            $out['em_risco'] = $faltas > $out['limite_faltas'];
        } else {
            $out['avaliacoes'] = array_map(fn($a) => ['id' => (int) $a['id'], 'nome' => $a['nome'], 'nota_maxima' => (float) $a['nota_maxima']],
                Database::todos('SELECT id, nome, nota_maxima FROM avaliacoes WHERE disciplina_id = ? ORDER BY id', [$id]));
            $out['total_membros'] = (int) Database::um('SELECT COUNT(*) c FROM disciplina_membros WHERE disciplina_id = ?', [$id])['c'];
        }
        return $out;
    }

    public static function listar(array $p): array
    {
        $u = Auth::usuario();
        self::faculdade($u);
        $base = 'SELECT d.*, g.nome AS grupo_nome FROM disciplinas d JOIN grupos g ON g.id = d.grupo_id WHERE d.organizacao_id = ?';
        if ($u['perfil'] === 'membro') {
            $linhas = Database::todos($base . ' AND d.id IN (SELECT disciplina_id FROM disciplina_membros WHERE usuario_id = ?) ORDER BY d.nome', [$u['organizacao_id'], $u['id']]);
        } elseif ($u['perfil'] === 'instrutor') {
            $linhas = Database::todos($base . ' AND d.id IN (SELECT disciplina_id FROM disciplina_instrutores WHERE usuario_id = ?) ORDER BY d.nome', [$u['organizacao_id'], $u['id']]);
        } else {
            $grupos = Escopo::gruposVisiveis($u);
            $linhas = $grupos ? Database::todos($base . ' AND d.grupo_id IN (' . implode(',', array_fill(0, count($grupos), '?')) . ') ORDER BY d.nome', array_merge([$u['organizacao_id']], $grupos)) : [];
        }
        return ['itens' => array_map(fn($d) => self::resumo($d, $u['perfil'] === 'membro' ? $u['id'] : null), $linhas)];
    }

    public static function obter(array $p): array
    {
        $u = Auth::usuario();
        self::faculdade($u);
        $d = self::disciplina((int) $p['id'], $u);
        $d['grupo_nome'] = Database::um('SELECT nome FROM grupos WHERE id = ?', [$d['grupo_id']])['nome'];
        if ($u['perfil'] === 'membro') {
            Escopo::exigirOuNaoEncontrado(self::matriculado($d['id'], $u['id']));
            return self::resumo($d, $u['id']);
        }
        self::exigirLancar($u, $d);
        $out = self::resumo($d, null);
        $out['aulas'] = array_map(fn($a) => ['id' => (int) $a['id'], 'data' => $a['data']],
            Database::todos('SELECT id, data FROM aulas WHERE disciplina_id = ? ORDER BY data, id', [$d['id']]));
        $notas = Database::todos('SELECT n.membro_id, n.avaliacao_id, n.valor FROM notas n JOIN avaliacoes a ON a.id = n.avaliacao_id WHERE a.disciplina_id = ?', [$d['id']]);
        $freq = Database::todos('SELECT f.membro_id, f.aula_id, f.presente FROM frequencias f JOIN aulas au ON au.id = f.aula_id WHERE au.disciplina_id = ?', [$d['id']]);
        $membros = [];
        foreach (Database::todos('SELECT u.id, u.nome FROM disciplina_membros dm JOIN usuarios u ON u.id = dm.usuario_id WHERE dm.disciplina_id = ? ORDER BY u.nome', [$d['id']]) as $m) {
            $membros[(int) $m['id']] = ['id' => (int) $m['id'], 'nome' => $m['nome'], 'notas' => [], 'presencas' => [], 'faltas' => 0];
        }
        foreach ($notas as $n) if (isset($membros[(int) $n['membro_id']])) $membros[(int) $n['membro_id']]['notas'][(int) $n['avaliacao_id']] = (float) $n['valor'];
        foreach ($freq as $f) {
            $m = (int) $f['membro_id'];
            if (!isset($membros[$m])) continue;
            $membros[$m]['presencas'][(int) $f['aula_id']] = (bool) $f['presente'];
            if (!$f['presente']) $membros[$m]['faltas']++;
        }
        $ids = fn(string $tabela) => array_map(fn($l) => (int) $l['usuario_id'], Database::todos("SELECT usuario_id FROM $tabela WHERE disciplina_id = ? ORDER BY usuario_id", [$d['id']]));
        $out['instrutor_ids'] = $ids('disciplina_instrutores');
        $out['membro_ids'] = $ids('disciplina_membros');
        $out['membros'] = array_values(array_map(function ($m) {
            $m['notas'] = (object) $m['notas'];
            $m['presencas'] = (object) $m['presencas'];
            return $m;
        }, $membros));
        return $out;
    }

    private static function pessoas(mixed $bruto, string $perfil, int $orgId, int $grupoId, string $campo): array
    {
        if ($bruto === null) return [];
        if (!is_array($bruto)) Response::erro(422, "Lista inválida em $campo", [$campo => 'Inválido']);
        $ids = array_values(array_unique(array_map('intval', $bruto)));
        foreach ($ids as $id) {
            $ok = Database::um(
                'SELECT 1 FROM usuarios u JOIN usuario_grupos ug ON ug.usuario_id = u.id AND ug.grupo_id = ?
                 WHERE u.id = ? AND u.organizacao_id = ? AND u.perfil = ? AND u.ativo = 1',
                [$grupoId, $id, $orgId, $perfil]
            );
            if (!$ok) Response::erro(422, "Pessoa inválida em $campo (precisa ser $perfil ativo do grupo)", [$campo => 'Inválido']);
        }
        return $ids;
    }

    private static function gravarPessoas(int $disciplinaId, ?array $instrutores, ?array $membros): void
    {
        foreach ([['disciplina_instrutores', $instrutores], ['disciplina_membros', $membros]] as [$tabela, $ids]) {
            if ($ids === null) continue;
            Database::exec("DELETE FROM $tabela WHERE disciplina_id = ?", [$disciplinaId]);
            foreach ($ids as $uid) Database::exec("INSERT INTO $tabela (disciplina_id, usuario_id) VALUES (?, ?)", [$disciplinaId, $uid]);
        }
    }

    private static function limite(array $d, ?int $padrao): ?int
    {
        if (!array_key_exists('limite_faltas', $d)) return $padrao;
        if (!is_numeric($d['limite_faltas']) || (int) $d['limite_faltas'] < 0 || (int) $d['limite_faltas'] > 200) {
            Response::erro(422, 'Limite de faltas inválido (0 a 200)', ['limite_faltas' => 'Inválido']);
        }
        return (int) $d['limite_faltas'];
    }

    public static function criar(array $p): never
    {
        $u = Auth::usuario();
        self::faculdade($u);
        Escopo::exigirPerfil($u, 'gestor');
        $d = Request::json();
        if (!isset($d['grupo_id']) || !is_numeric($d['grupo_id'])) Response::erro(422, 'Informe o grupo', ['grupo_id' => 'Obrigatório']);
        $grupoId = (int) $d['grupo_id'];
        if (!Escopo::podeVerGrupo($u, $grupoId)) Response::erro(403, 'Grupo fora do seu escopo');
        $nome = Conteudo::textoObrigatorio($d, 'nome', 150);
        $codigo = isset($d['codigo']) && trim((string) $d['codigo']) !== '' ? mb_substr(trim((string) $d['codigo']), 0, 30) : null;
        $limite = self::limite($d, 10);
        $instrutores = self::pessoas($d['instrutor_ids'] ?? null, 'instrutor', $u['organizacao_id'], $grupoId, 'instrutor_ids');
        $membros = self::pessoas($d['membro_ids'] ?? null, 'membro', $u['organizacao_id'], $grupoId, 'membro_ids');
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $id = Database::inserir('INSERT INTO disciplinas (organizacao_id, grupo_id, nome, codigo, limite_faltas) VALUES (?,?,?,?,?)', [$u['organizacao_id'], $grupoId, $nome, $codigo, $limite]);
            self::gravarPessoas($id, $instrutores, $membros);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        Response::json(['id' => $id], 201);
    }

    public static function atualizar(array $p): array
    {
        $u = Auth::usuario();
        self::faculdade($u);
        $disc = self::disciplina((int) $p['id'], $u);
        Escopo::exigirPerfil($u, 'gestor');
        $d = Request::json();
        $sets = [];
        $params = [];
        if (array_key_exists('nome', $d)) { $sets[] = 'nome = ?'; $params[] = Conteudo::textoObrigatorio($d, 'nome', 150); }
        if (array_key_exists('codigo', $d)) { $sets[] = 'codigo = ?'; $params[] = trim((string) $d['codigo']) === '' ? null : mb_substr(trim((string) $d['codigo']), 0, 30); }
        if (array_key_exists('limite_faltas', $d)) { $sets[] = 'limite_faltas = ?'; $params[] = self::limite($d, null); }
        $instrutores = array_key_exists('instrutor_ids', $d) ? self::pessoas($d['instrutor_ids'], 'instrutor', $u['organizacao_id'], $disc['grupo_id'], 'instrutor_ids') : null;
        $membros = array_key_exists('membro_ids', $d) ? self::pessoas($d['membro_ids'], 'membro', $u['organizacao_id'], $disc['grupo_id'], 'membro_ids') : null;
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            if ($sets) Database::exec('UPDATE disciplinas SET ' . implode(', ', $sets) . ' WHERE id = ?', array_merge($params, [$disc['id']]));
            self::gravarPessoas($disc['id'], $instrutores, $membros);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        return ['ok' => true];
    }

    public static function criarAvaliacao(array $p): never
    {
        $u = Auth::usuario();
        self::faculdade($u);
        $disc = self::disciplina((int) $p['id'], $u);
        self::exigirLancar($u, $disc);
        $d = Request::json();
        $nome = Conteudo::textoObrigatorio($d, 'nome', 150);
        $max = $d['nota_maxima'] ?? null;
        if (!is_numeric($max) || (float) $max <= 0 || (float) $max > 100) Response::erro(422, 'Nota máxima inválida (maior que 0 e até 100)', ['nota_maxima' => 'Inválida']);
        $id = Database::inserir('INSERT INTO avaliacoes (organizacao_id, disciplina_id, nome, nota_maxima) VALUES (?,?,?,?)', [$u['organizacao_id'], $disc['id'], $nome, round((float) $max, 2)]);
        Response::json(['id' => $id], 201);
    }

    public static function lancarNota(array $p): array
    {
        $u = Auth::usuario();
        self::faculdade($u);
        $d = Request::json();
        $av = Database::um(
            'SELECT a.id, a.disciplina_id, a.nota_maxima FROM avaliacoes a WHERE a.id = ? AND a.organizacao_id = ?',
            [(int) ($d['avaliacao_id'] ?? 0), $u['organizacao_id']]
        );
        Escopo::exigirOuNaoEncontrado($av !== null);
        $disc = self::disciplina((int) $av['disciplina_id'], $u);
        self::exigirLancar($u, $disc);
        $membro = (int) ($d['membro_id'] ?? 0);
        if (!self::matriculado($disc['id'], $membro)) Response::erro(422, 'O aluno não está matriculado nesta disciplina', ['membro_id' => 'Não matriculado']);
        $valor = $d['valor'] ?? null;
        if ($valor === null) {
            Database::exec('DELETE FROM notas WHERE avaliacao_id = ? AND membro_id = ?', [$av['id'], $membro]);
        } else {
            if (!is_numeric($valor) || (float) $valor < 0 || (float) $valor > (float) $av['nota_maxima']) {
                Response::erro(422, 'Nota inválida (entre 0 e ' . (float) $av['nota_maxima'] . ')', ['valor' => 'Fora do intervalo']);
            }
            $valor = round((float) $valor, 2);
            if (Database::um('SELECT 1 FROM notas WHERE avaliacao_id = ? AND membro_id = ?', [$av['id'], $membro])) {
                Database::exec('UPDATE notas SET valor = ? WHERE avaliacao_id = ? AND membro_id = ?', [$valor, $av['id'], $membro]);
            } else {
                Database::exec('INSERT INTO notas (organizacao_id, avaliacao_id, nota_maxima, membro_id, valor) VALUES (?,?,?,?,?)', [$u['organizacao_id'], $av['id'], $av['nota_maxima'], $membro, $valor]);
            }
        }
        return ['ok' => true];
    }

    public static function criarAula(array $p): never
    {
        $u = Auth::usuario();
        self::faculdade($u);
        $disc = self::disciplina((int) $p['id'], $u);
        self::exigirLancar($u, $disc);
        $data = Validador::data(Request::json()['data'] ?? null, 'data');
        if (Database::um('SELECT 1 FROM aulas WHERE disciplina_id = ? AND data = ?', [$disc['id'], $data])) {
            Response::erro(422, 'Já existe uma aula nesta data', ['data' => 'Data repetida']);
        }
        $id = Database::inserir('INSERT INTO aulas (organizacao_id, disciplina_id, data) VALUES (?,?,?)', [$u['organizacao_id'], $disc['id'], $data]);
        Response::json(['id' => $id], 201);
    }

    public static function lancarFalta(array $p): array
    {
        $u = Auth::usuario();
        self::faculdade($u);
        $d = Request::json();
        $aula = Database::um('SELECT id, disciplina_id FROM aulas WHERE id = ? AND organizacao_id = ?', [(int) ($d['aula_id'] ?? 0), $u['organizacao_id']]);
        Escopo::exigirOuNaoEncontrado($aula !== null);
        $disc = self::disciplina((int) $aula['disciplina_id'], $u);
        self::exigirLancar($u, $disc);
        $membro = (int) ($d['membro_id'] ?? 0);
        if (!self::matriculado($disc['id'], $membro)) Response::erro(422, 'O aluno não está matriculado nesta disciplina', ['membro_id' => 'Não matriculado']);
        $presente = filter_var($d['presente'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($presente === null) Response::erro(422, 'Informe se o aluno estava presente', ['presente' => 'Obrigatório']);
        if (Database::um('SELECT 1 FROM frequencias WHERE aula_id = ? AND membro_id = ?', [$aula['id'], $membro])) {
            Database::exec('UPDATE frequencias SET presente = ? WHERE aula_id = ? AND membro_id = ?', [$presente ? 1 : 0, $aula['id'], $membro]);
        } else {
            Database::exec('INSERT INTO frequencias (organizacao_id, aula_id, membro_id, presente) VALUES (?,?,?,?)', [$u['organizacao_id'], $aula['id'], $membro, $presente ? 1 : 0]);
        }
        return ['ok' => true];
    }
}
