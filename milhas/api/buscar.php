<?php
declare(strict_types=1);

require __DIR__ . '/../config.php';

/*
 * GET /api/buscar.php
 *   origem, destino        códigos IATA (até 5 cada, separados por vírgula)
 *   data_ida, flex_ida     data (AAAA-MM-DD) e ± dias de flexibilidade (0–15)
 *   data_volta, flex_volta opcional — ativa a busca de volta (destino → origem)
 *   cabine                 economy | premium | business | first | (vazio = todas)
 *   passageiros            1–9
 *   diretos                1 = só voos diretos
 *   programas              sources da Seats.aero separados por vírgula (opcional)
 */

session_write_close(); // não segura o lock da sessão durante a chamada (pode levar vários segundos)

$origem = normalizar_iatas((string) ($_GET['origem'] ?? ''));
$destino = normalizar_iatas((string) ($_GET['destino'] ?? ''));
if ($origem === null || $destino === null) {
    erro_json('Informe origem e destino com códigos IATA de 3 letras (ex.: GRU ou GRU,CGH).');
}
if (array_intersect(explode(',', $origem), explode(',', $destino))) {
    erro_json('Origem e destino não podem ser o mesmo aeroporto.');
}

$cabine = (string) ($_GET['cabine'] ?? '');
if ($cabine !== '' && !in_array($cabine, Ofertas::CABINES, true)) {
    erro_json('Cabine inválida.');
}
$pax = max(1, min(9, (int) ($_GET['passageiros'] ?? 1)));
$diretos = ($_GET['diretos'] ?? '') === '1';

$programas = null;
if (!empty($_GET['programas'])) {
    $lista = array_filter(array_map('trim', explode(',', strtolower((string) $_GET['programas']))));
    $validos = array_keys(mapa_programas());
    $lista = array_values(array_intersect($lista, $validos));
    $programas = $lista ? implode(',', $lista) : null;
}

/** Converte data + flexibilidade em [inicio, fim], sem datas no passado. */
function periodo(string $campoData, string $campoFlex): ?array
{
    $d = (string) ($_GET[$campoData] ?? '');
    if ($d === '') {
        return null;
    }
    if (!data_valida($d)) {
        erro_json('Data inválida: ' . $d);
    }
    $flex = max(0, min(15, (int) ($_GET[$campoFlex] ?? 0)));
    $base = new DateTimeImmutable($d);
    $hoje = new DateTimeImmutable('today');
    $ini = $base->modify("-$flex days");
    $fim = $base->modify("+$flex days");
    if ($fim < $hoje) {
        erro_json('A data ' . $base->format('d/m/Y') . ' já passou.');
    }
    if ($ini < $hoje) {
        $ini = $hoje;
    }
    return [$ini->format('Y-m-d'), $fim->format('Y-m-d')];
}

$ida = periodo('data_ida', 'flex_ida');
if ($ida === null) {
    erro_json('Informe a data de ida.');
}
$volta = periodo('data_volta', 'flex_volta');
if ($volta !== null && $volta[1] < $ida[0]) {
    erro_json('A volta não pode ser antes da ida.');
}

$cliente = new SeatsAeroClient(SEATS_API_KEY);
$ofertas = new Ofertas($pax, $cabine ?: null, $diretos);

$pesquisar = static function (string $de, string $para, array $per) use ($cliente, $ofertas, $cabine, $diretos, $programas): array {
    $r = $cliente->buscar([
        'origin_airport'      => $de,
        'destination_airport' => $para,
        'start_date'          => $per[0],
        'end_date'            => $per[1],
        'include_trips'       => true,
        'only_direct_flights' => $diretos ?: null,
        'cabins'              => $cabine ?: null,
        'sources'             => $programas,
        'order_by'            => 'lowest_mileage',
    ]);
    return [
        'origem'    => $de,
        'destino'   => $para,
        'inicio'    => $per[0],
        'fim'       => $per[1],
        'cache'     => $r['cache'],
        'chamadas'  => $r['chamadas'],
        'incompleto'=> $r['hasMore'],
    ] + $ofertas->processar($r['data']);
};

try {
    $resIda = $pesquisar($origem, $destino, $ida);
    $resVolta = $volta !== null ? $pesquisar($destino, $origem, $volta) : null;
} catch (InvalidArgumentException $e) {
    erro_json($e->getMessage());
} catch (RuntimeException $e) {
    erro_json($e->getMessage(), 502);
} catch (PDOException $e) {
    error_log('[milhas] ' . $e->getMessage());
    erro_json('Erro no banco de dados. Verifique se o esquema foi instalado (sql/schema.sql).', 500);
}

// Histórico
$menor = null;
foreach ($resIda['grupos'] as $g) {
    $menor = $menor === null ? $g['menor_milhas'] : min($menor, $g['menor_milhas']);
}
db()->prepare('INSERT INTO historico (origem, destino, data_inicio, data_fim, data_volta_inicio, data_volta_fim,
                 cabine, passageiros, resultados, menor_milhas, do_cache, criado_em)
               VALUES (?,?,?,?,?,?,?,?,?,?,?,NOW())')
    ->execute([$origem, $destino, $ida[0], $ida[1], $volta[0] ?? null, $volta[1] ?? null, $cabine ?: null, $pax,
               $resIda['total'] + ($resVolta['total'] ?? 0), $menor, $resIda['cache'] ? 1 : 0]);

$iatas = array_merge(explode(',', $origem), explode(',', $destino));
foreach ([$resIda, $resVolta] as $res) {
    foreach (($res['grupos'] ?? []) as $g) {
        foreach ($g['ofertas'] as $o) {
            foreach ($o['segmentos'] as $s) {
                $iatas[] = $s['origem'];
                $iatas[] = $s['destino'];
            }
        }
    }
}

responder_json([
    'ok'          => true,
    'demo'        => APP_DEMO,
    'passageiros' => $pax,
    'ida'         => $resIda,
    'volta'       => $resVolta,
    'aeroportos'  => mapa_aeroportos($iatas),
    'uso'         => ['hoje' => SeatsAeroClient::usoHoje(), 'limite' => LIMITE_DIARIO],
]);
