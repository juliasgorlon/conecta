<?php
class Conteudo
{
    private const TABELAS = ['comunicados', 'documentos', 'publicacoes', 'eventos', 'mensagens_contato', 'disciplinas'];

    public static function filtroVisivel(array $u, string $alias = 't'): array
    {
        $grupos = Escopo::gruposVisiveis($u);
        if (!$grupos) return ["($alias.organizacao_id = ? AND $alias.grupo_id IS NULL)", [$u['organizacao_id']]];
        $in = implode(',', array_fill(0, count($grupos), '?'));
        return ["($alias.organizacao_id = ? AND ($alias.grupo_id IS NULL OR $alias.grupo_id IN ($in)))", array_merge([$u['organizacao_id']], $grupos)];
    }

    public static function visivel(string $tabela, int $id, array $u): array
    {
        if (!in_array($tabela, self::TABELAS, true)) throw new LogicException("Tabela não permitida: $tabela");
        $linha = Database::um("SELECT * FROM $tabela WHERE id = ?", [$id]);
        if ($linha !== null) {
            $linha['organizacao_id'] = (int) $linha['organizacao_id'];
            $linha['grupo_id'] = $linha['grupo_id'] === null ? null : (int) $linha['grupo_id'];
        }
        Escopo::exigirOuNaoEncontrado($linha !== null && Escopo::podeVerConteudo($u, $linha));
        return $linha;
    }

    public static function grupoParaPublicar(array $u, mixed $bruto): ?int
    {
        $grupoId = ($bruto === null || $bruto === '') ? null : (int) $bruto;
        if (!Escopo::podePublicarNoGrupo($u, $grupoId)) Response::erro(403, 'Você não pode publicar neste grupo');
        return $grupoId;
    }

    public static function disciplinaParaPublicar(array $u, mixed $bruto, ?int $grupoId): ?int
    {
        if ($bruto === null || $bruto === '' || ($u['org_tipo'] ?? null) !== 'faculdade') return null;
        $id = (int) $bruto;
        $disc = $id > 0 ? Database::um('SELECT id, grupo_id FROM disciplinas WHERE id = ? AND organizacao_id = ?', [$id, $u['organizacao_id']]) : null;
        if ($disc === null) Response::erro(422, 'Disciplina inválida', ['disciplina_id' => 'Inválida']);
        if ($u['perfil'] === 'instrutor') {
            $leciona = Database::um('SELECT 1 FROM disciplina_instrutores WHERE disciplina_id = ? AND usuario_id = ?', [$id, $u['id']]);
            if ($leciona === null) Response::erro(403, 'Você não leciona esta disciplina');
        } elseif (!Escopo::podeVerGrupo($u, (int) $disc['grupo_id'])) {
            Response::erro(403, 'Você não tem acesso a esta disciplina');
        }
        if ($grupoId !== null && (int) $disc['grupo_id'] !== $grupoId) {
            Response::erro(422, 'A disciplina selecionada não pertence ao destino escolhido', ['disciplina_id' => 'Incompatível com o destino']);
        }
        return $id;
    }

    public static function textoObrigatorio(array $d, string $campo, int $max): string
    {
        Validador::obrigatorio($d, [$campo]);
        $v = trim((string) $d[$campo]);
        if (mb_strlen($v) > $max) Response::erro(422, "Máximo de $max caracteres", [$campo => "Máximo de $max caracteres"]);
        return $v;
    }
}
