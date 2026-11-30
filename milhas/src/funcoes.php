<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $pdo->exec("SET time_zone = '" . date('P') . "'");
    }
    return $pdo;
}

function h(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Resposta JSON padronizada para os endpoints em /api. */
function responder_json(array $dados, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
    exit;
}

function erro_json(string $mensagem, int $status = 400): never
{
    responder_json(['ok' => false, 'erro' => $mensagem], $status);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_valido(?string $token): bool
{
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

/**
 * Normaliza uma lista de códigos IATA digitados ("gru, cgh" → "GRU,CGH").
 * Retorna null se algum código for inválido. Máximo de 5 aeroportos por campo.
 */
function normalizar_iatas(string $entrada): ?string
{
    $partes = array_filter(array_map('trim', explode(',', strtoupper($entrada))), 'strlen');
    $partes = array_values(array_unique($partes));
    if ($partes === [] || count($partes) > 5) {
        return null;
    }
    foreach ($partes as $p) {
        if (!preg_match('/^[A-Z]{3}$/', $p)) {
            return null;
        }
    }
    return implode(',', $partes);
}

function data_valida(?string $d): bool
{
    if (!is_string($d) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
        return false;
    }
    [$a, $m, $dia] = array_map('intval', explode('-', $d));
    return checkdate($m, $dia, $a);
}

/** Mapas auxiliares carregados do banco (com cache estático por requisição). */
function mapa_companhias(): array
{
    static $m = null;
    return $m ??= db()->query('SELECT iata, nome FROM companhias')->fetchAll(PDO::FETCH_KEY_PAIR);
}

function mapa_programas(): array
{
    static $m = null;
    if ($m === null) {
        $m = [];
        foreach (db()->query('SELECT source, nome, valor_milheiro, tem_taxas, ativo FROM programas') as $r) {
            $m[$r['source']] = [
                'nome'           => $r['nome'],
                'valor_milheiro' => (float) $r['valor_milheiro'],
                'tem_taxas'      => (bool) $r['tem_taxas'],
                'ativo'          => (bool) $r['ativo'],
            ];
        }
    }
    return $m;
}

/**
 * Programa que a Seats.aero passou a retornar e ainda não está na tabela: cadastra com um valor
 * de milheiro padrão (editável em Configurações) para não exibir "R$ 0,00" como o mais barato.
 */
function registrar_programa(string $source): array
{
    $prog = ['nome' => ucfirst($source), 'valor_milheiro' => 40.0, 'tem_taxas' => true, 'ativo' => true];
    if (preg_match('/^[a-z0-9_]{2,30}$/', $source)) {
        db()->prepare('INSERT IGNORE INTO programas (source, nome, valor_milheiro) VALUES (?, ?, ?)')
            ->execute([$source, $prog['nome'], $prog['valor_milheiro']]);
    }
    return $prog;
}

function mapa_cotacoes(): array
{
    static $m = null;
    if ($m === null) {
        $m = array_map('floatval', db()->query('SELECT moeda, valor_brl FROM cotacoes')->fetchAll(PDO::FETCH_KEY_PAIR));
        $m['BRL'] = 1.0;
    }
    return $m;
}

function mapa_aeroportos(array $iatas): array
{
    $iatas = array_values(array_unique(array_filter($iatas)));
    if ($iatas === []) {
        return [];
    }
    $marcas = implode(',', array_fill(0, count($iatas), '?'));
    $st = db()->prepare("SELECT iata, nome, cidade, pais FROM aeroportos WHERE iata IN ($marcas)");
    $st->execute($iatas);
    $r = [];
    foreach ($st as $l) {
        $r[$l['iata']] = $l;
    }
    return $r;
}
