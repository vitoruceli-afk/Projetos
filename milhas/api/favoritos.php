<?php
declare(strict_types=1);

require __DIR__ . '/../config.php';

// GET  → lista de favoritos + últimas pesquisas
// POST acao=adicionar|remover (JSON, com csrf)

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = json_decode((string) file_get_contents('php://input'), true) ?: [];
    if (!csrf_valido($in['csrf'] ?? null)) {
        erro_json('Sessão expirada. Recarregue a página.', 403);
    }
    session_write_close();
    if (($in['acao'] ?? '') === 'remover') {
        db()->prepare('DELETE FROM favoritos WHERE id = ?')->execute([(int) ($in['id'] ?? 0)]);
    } else {
        $o = normalizar_iatas((string) ($in['origem'] ?? ''));
        $d = normalizar_iatas((string) ($in['destino'] ?? ''));
        $c = in_array($in['cabine'] ?? '', Ofertas::CABINES, true) ? $in['cabine'] : ''; // '' (e não NULL) para o índice único impedir duplicatas
        if ($o === null || $d === null) {
            erro_json('Rota inválida.');
        }
        db()->prepare('INSERT IGNORE INTO favoritos (origem, destino, cabine, criado_em) VALUES (?,?,?,NOW())')
            ->execute([$o, $d, $c]);
    }
}
session_write_close();

responder_json([
    'ok'        => true,
    'favoritos' => db()->query('SELECT id, origem, destino, cabine FROM favoritos ORDER BY criado_em DESC')->fetchAll(),
    'historico' => db()->query('SELECT origem, destino, data_inicio, data_fim, data_volta_inicio, cabine, passageiros,
                                       resultados, menor_milhas, criado_em
                                  FROM historico ORDER BY id DESC LIMIT 12')->fetchAll(),
    'uso'       => ['hoje' => SeatsAeroClient::usoHoje(), 'limite' => LIMITE_DIARIO],
]);
