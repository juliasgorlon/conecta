<?php
class Upload
{
    public static function sanitizarNome(string $nome): string
    {
        $nome = basename(str_replace('\\', '/', $nome));
        $nome = preg_replace('/[^\p{L}\p{N} ._()\-]/u', '_', $nome);
        $nome = trim(preg_replace('/\.{2,}/', '.', $nome), '. ');
        return mb_substr($nome === '' ? 'arquivo' : $nome, 0, 200);
    }

    public static function caminhoSeguro(string $relativo): ?string
    {
        $base = realpath(Config::storage());
        $arq = realpath(Config::storage() . '/' . $relativo);
        if ($base === false || $arq === false || !is_file($arq)) return null;
        return str_starts_with($arq, $base . DIRECTORY_SEPARATOR) ? $arq : null;
    }

    public static function validar(string $campo, ?array $extensoes = null, bool $obrigatorio = true): ?array
    {
        $f = $_FILES[$campo] ?? null;
        if (!$f || !is_array($f) || !isset($f['error']) || is_array($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) {
            if (!$obrigatorio) return null;
            Response::erro(422, 'Envie um arquivo', [$campo => 'Obrigatório']);
        }
        $max = (int) Config::get('upload.max_bytes');
        $limite = 'O arquivo excede o limite de ' . intdiv($max, 1048576) . ' MB';
        if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) Response::erro(422, $limite, [$campo => 'Muito grande']);
        if ($f['error'] !== UPLOAD_ERR_OK) Response::erro(422, 'Falha no envio do arquivo', [$campo => 'Falha no envio']);
        if (!is_uploaded_file($f['tmp_name'])) Response::erro(422, 'Arquivo inválido');
        $tamanho = filesize($f['tmp_name']);
        if ($tamanho === 0) Response::erro(422, 'O arquivo está vazio', [$campo => 'Vazio']);
        if ($tamanho > $max) Response::erro(422, $limite, [$campo => 'Muito grande']);

        $nome = self::sanitizarNome((string) $f['name']);
        $ext = strtolower(pathinfo($nome, PATHINFO_EXTENSION));
        $permitidos = Config::get('upload.permitidos');
        if ($extensoes !== null) $permitidos = array_intersect_key($permitidos, array_flip($extensoes));
        if ($ext === '' || !isset($permitidos[$ext])) Response::erro(422, 'Tipo de arquivo não permitido', [$campo => 'Tipo não permitido']);
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!in_array($mime, $permitidos[$ext], true)) Response::erro(422, 'O conteúdo do arquivo não corresponde à extensão', [$campo => 'Conteúdo inválido']);
        return ['nome' => $nome, 'ext' => $ext, 'mime' => $mime, 'tmp' => $f['tmp_name'], 'tamanho' => $tamanho];
    }

    public static function guardar(array $up, int $orgId): string
    {
        $dir = Config::storage() . '/' . $orgId;
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) throw new RuntimeException('Não foi possível criar a pasta de armazenamento');
        $arquivo = bin2hex(random_bytes(16)) . '.' . $up['ext'];
        if (!move_uploaded_file($up['tmp'], $dir . '/' . $arquivo)) throw new RuntimeException('Falha ao gravar o arquivo enviado');
        return $orgId . '/' . $arquivo;
    }

    public static function apagar(?string $relativo): void
    {
        if ($relativo === null || $relativo === '') return;
        $arq = self::caminhoSeguro($relativo);
        if ($arq !== null && !unlink($arq)) error_log('[Conecta] não foi possível apagar o arquivo ' . $arq);
    }

    public static function enviar(string $relativo, string $mime, string $nomeDownload, bool $inline): never
    {
        $arq = self::caminhoSeguro($relativo);
        if ($arq === null) Response::erro(404, 'Arquivo não encontrado');
        $tipos = array_unique(array_merge(...array_values(Config::get('upload.permitidos'))));
        $mime = in_array($mime, $tipos, true) ? $mime : 'application/octet-stream';
        $ascii = preg_replace('/[^A-Za-z0-9._-]/', '_', $nomeDownload);
        header('Content-Type: ' . $mime);
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . "; filename=\"$ascii\"; filename*=UTF-8''" . rawurlencode($nomeDownload));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header('Content-Length: ' . filesize($arq));
        readfile($arq);
        exit;
    }
}
