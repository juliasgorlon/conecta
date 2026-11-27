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

    public static function textoObrigatorio(array $d, string $campo, int $max): string
    {
        Validador::obrigatorio($d, [$campo]);
        $v = trim((string) $d[$campo]);
        if (mb_strlen($v) > $max) Response::erro(422, "Máximo de $max caracteres", [$campo => "Máximo de $max caracteres"]);
        return $v;
    }
}
