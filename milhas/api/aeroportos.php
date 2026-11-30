<?php
declare(strict_types=1);

require __DIR__ . '/../config.php';

// GET /api/aeroportos.php?q=sao  → sugestões para o autocompletar (código IATA, cidade ou nome)
session_write_close();

$q = trim((string) ($_GET['q'] ?? ''));
if (mb_strlen($q) < 2) {
    responder_json(['ok' => true, 'itens' => []]);
}
$like = '%' . addcslashes($q, '%_\\') . '%';
$st = db()->prepare(
    'SELECT iata, nome, cidade, pais FROM aeroportos
      WHERE iata = ? OR cidade LIKE ? OR nome LIKE ?
      ORDER BY (iata = ?) DESC, (cidade LIKE ?) DESC, (pais = \'BR\') DESC, cidade, iata
      LIMIT 10'
);
$up = strtoupper($q);
$st->execute([$up, $like, $like, $up, addcslashes($q, '%_\\') . '%']);
responder_json(['ok' => true, 'itens' => $st->fetchAll()]);
