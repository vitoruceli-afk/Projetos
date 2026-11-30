<?php
declare(strict_types=1);

require __DIR__ . '/../config.php';

// GET /api/viagem.php?id=<AvailabilityID>  → voos detalhados + links de reserva (Get Trips)
session_write_close();

$id = (string) ($_GET['id'] ?? '');
try {
    $r = (new SeatsAeroClient(SEATS_API_KEY))->viagens($id);
} catch (InvalidArgumentException $e) {
    erro_json($e->getMessage());
} catch (RuntimeException $e) {
    erro_json($e->getMessage(), 502);
}

$links = [];
foreach (($r['booking_links'] ?? []) as $l) {
    $url = (string) ($l['link'] ?? '');
    if (preg_match('#^https?://#i', $url)) {
        $links[] = ['rotulo' => (string) ($l['label'] ?? 'Reservar'), 'url' => $url, 'principal' => (bool) ($l['primary'] ?? false)];
    }
}
usort($links, static fn($a, $b) => $b['principal'] <=> $a['principal']);

$viagens = [];
foreach (($r['data'] ?? []) as $t) {
    $viagens[] = [
        'id'        => (string) ($t['ID'] ?? ''),
        'cabine'    => (string) ($t['Cabin'] ?? ''),
        'milhas'    => (int) ($t['MileageCost'] ?? 0),
        'taxas'     => isset($t['TotalTaxes']) ? $t['TotalTaxes'] / 100 : null,
        'moeda'     => (string) (($t['TaxesCurrency'] ?? '') ?: MOEDA_TAXAS_PADRAO),
        'voos'      => (string) ($t['FlightNumbers'] ?? ''),
        'partida'   => substr((string) ($t['DepartsAt'] ?? ''), 0, 16),
        'chegada'   => substr((string) ($t['ArrivesAt'] ?? ''), 0, 16),
        'paradas'   => (int) ($t['Stops'] ?? 0),
        'assentos'  => (int) ($t['RemainingSeats'] ?? 0),
    ];
}

responder_json(['ok' => true, 'links' => $links, 'viagens' => $viagens, 'cache' => $r['cache']]);
