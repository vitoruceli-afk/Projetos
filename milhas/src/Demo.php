<?php
declare(strict_types=1);

/**
 * Modo demonstração: gera respostas FICTÍCIAS no mesmo formato da Seats.aero
 * (Cached Search com include_trips e Get Trips), de forma determinística por rota/data.
 * Usado quando não há SEATS_API_KEY configurada. Nada aqui é preço real.
 */
final class Demo
{
    private const PROGRAMAS = [
        'smiles'     => [['G3'], ['AF'], ['KL'], ['AR'], ['AM']],
        'azul'       => [['AD'], ['TP'], ['UA']],
        'united'     => [['UA'], ['CM'], ['AC'], ['TP'], ['LH']],
        'aeroplan'   => [['AC'], ['UA'], ['TP'], ['LH'], ['CM']],
        'american'   => [['AA'], ['IB'], ['QR'], ['BA']],
        'flyingblue' => [['AF'], ['KL'], ['DL']],
    ];

    private const HUBS = [
        'G3' => 'GRU', 'AD' => 'VCP', 'AF' => 'CDG', 'KL' => 'AMS', 'UA' => 'IAH', 'CM' => 'PTY',
        'AC' => 'YYZ', 'TP' => 'LIS', 'LH' => 'FRA', 'AA' => 'MIA', 'IB' => 'MAD', 'QR' => 'DOH',
        'DL' => 'ATL', 'AR' => 'EZE', 'AM' => 'MEX', 'BA' => 'LHR',
    ];

    private const BASE_MILHAS = ['economy' => 1.0, 'premium' => 1.7, 'business' => 2.9, 'first' => 4.5];

    private const LINKS = [
        'smiles'     => ['Reservar via GOL Smiles', 'https://www.smiles.com.br'],
        'azul'       => ['Reservar via Azul Fidelidade', 'https://www.voeazul.com.br'],
        'united'     => ['Book via United MileagePlus', 'https://www.united.com'],
        'aeroplan'   => ['Book via Air Canada Aeroplan', 'https://www.aircanada.com/aeroplan'],
        'american'   => ['Book via American AAdvantage', 'https://www.aa.com'],
        'flyingblue' => ['Book via Flying Blue', 'https://wwws.airfrance.com.br'],
    ];

    public static function buscar(array $p): array
    {
        $origens = explode(',', (string) ($p['origin_airport'] ?? 'GRU'));
        $destinos = explode(',', (string) ($p['destination_airport'] ?? 'LIS'));
        $inicio = new DateTimeImmutable((string) ($p['start_date'] ?? 'today'));
        $fim = new DateTimeImmutable((string) ($p['end_date'] ?? $inicio->format('Y-m-d')));
        $cabinesFiltro = isset($p['cabins']) ? explode(',', (string) $p['cabins']) : null;
        $soDiretos = ($p['only_direct_flights'] ?? false) === true || ($p['only_direct_flights'] ?? '') === 'true';

        $saida = [];
        for ($d = $inicio, $n = 0; $d <= $fim && $n < 62; $d = $d->modify('+1 day'), $n++) {
            $data = $d->format('Y-m-d');
            foreach ($origens as $o) {
                foreach ($destinos as $dst) {
                    foreach (self::PROGRAMAS as $source => $opcoes) {
                        mt_srand(crc32("$o|$dst|$data|$source"));
                        if (mt_rand(1, 100) > 65) {
                            continue; // sem disponibilidade neste dia/programa
                        }
                        $saida[] = self::disponibilidade($o, $dst, $data, $source, $opcoes, $cabinesFiltro, $soDiretos);
                    }
                }
            }
        }
        mt_srand();
        return array_values(array_filter($saida));
    }

    public static function viagens(string $id): array
    {
        $source = explode('_', $id)[1] ?? '';
        $links = [];
        if (isset(self::LINKS[$source])) {
            $links[] = ['label' => self::LINKS[$source][0], 'link' => self::LINKS[$source][1], 'primary' => true];
        }
        return ['data' => [], 'booking_links' => $links];
    }

    private static function disponibilidade(string $o, string $dst, string $data, string $source, array $opcoes, ?array $cabinesFiltro, bool $soDiretos): ?array
    {
        $id = 'demo_' . $source . '_' . substr(md5("$o$dst$data$source"), 0, 16);
        $distancia = mt_rand(800, 9000);
        $viagens = [];
        $qtd = mt_rand(1, 4);
        for ($i = 0; $i < $qtd; $i++) {
            $carriers = $opcoes[mt_rand(0, count($opcoes) - 1)];
            $c = $carriers[0];
            $direto = mt_rand(1, 100) <= 40;
            if ($soDiretos && !$direto) {
                continue;
            }
            $cabine = array_keys(self::BASE_MILHAS)[mt_rand(0, 100) < 60 ? 0 : (mt_rand(0, 100) < 25 ? 1 : (mt_rand(0, 100) < 85 ? 2 : 3))];
            if ($cabinesFiltro !== null && !in_array($cabine, $cabinesFiltro, true)) {
                continue;
            }
            $hub = self::HUBS[$c] ?? 'PTY';
            $conexao = !$direto && $hub !== $o && $hub !== $dst;
            // Às vezes a conexão é feita com uma parceira (viagem com duas companhias)
            $c2 = ($conexao && mt_rand(1, 100) <= 30) ? $opcoes[mt_rand(0, count($opcoes) - 1)][0] : $c;

            $saida = new DateTimeImmutable($data . ' ' . sprintf('%02d:%02d', mt_rand(5, 23), mt_rand(0, 11) * 5));
            $segs = [];
            $trechos = $conexao ? [[$o, $hub, $c], [$hub, $dst, $c2]] : [[$o, $dst, $c]];
            $t = $saida;
            foreach ($trechos as $k => [$de, $para, $cia]) {
                $dur = (int) round($distancia / ($conexao ? 2 : 1) / 13) + mt_rand(30, 90);
                $chegada = $t->modify("+$dur minutes");
                $segs[] = [
                    'FlightNumber' => $cia . mt_rand(100, 9999), 'OriginAirport' => $de, 'DestinationAirport' => $para,
                    'DepartsAt' => $t->format('Y-m-d\TH:i:00\Z'), 'ArrivesAt' => $chegada->format('Y-m-d\TH:i:00\Z'),
                    'AircraftName' => ['Boeing 787-9', 'Airbus A330-900', 'Boeing 737 MAX 8', 'Airbus A320neo', 'Boeing 777-300ER'][mt_rand(0, 4)],
                    'FareClass' => ['X', 'I', 'O', 'Z'][mt_rand(0, 3)], 'Distance' => (int) ($distancia / count($trechos)), 'Order' => $k,
                ];
                $t = $chegada->modify('+' . mt_rand(60, 240) . ' minutes');
            }
            $partida = $segs[0]['DepartsAt'];
            $chegadaFinal = end($segs)['ArrivesAt'];
            $duracao = (int) ((strtotime($chegadaFinal) - strtotime($partida)) / 60);
            $nacional = in_array($source, ['smiles', 'azul'], true);
            $milhas = (int) (round(($distancia * ($nacional ? 9 : 5.5) * self::BASE_MILHAS[$cabine] + mt_rand(0, 15000)) / 500) * 500);

            $viagens[] = [
                'ID' => $id . '_t' . $i,
                'AvailabilityID' => $id,
                'AvailabilitySegments' => $segs,
                'TotalDuration' => $duracao,
                'Stops' => count($segs) - 1,
                'Carriers' => implode(', ', array_unique(array_map(static fn($s) => substr($s['FlightNumber'], 0, 2), $segs))),
                'RemainingSeats' => mt_rand(0, 9),
                'MileageCost' => $milhas,
                'TotalTaxes' => $nacional ? mt_rand(4500, 60000) : mt_rand(5600, 95000),
                'TaxesCurrency' => $nacional ? 'BRL' : 'USD',
                'FlightNumbers' => implode(', ', array_column($segs, 'FlightNumber')),
                'DepartsAt' => $partida,
                'ArrivesAt' => $chegadaFinal,
                'Cabin' => $cabine,
                'Source' => $source,
                'UpdatedAt' => gmdate('Y-m-d\TH:i:s\Z', time() - mt_rand(600, 86400)),
            ];
        }
        if ($viagens === []) {
            return null;
        }
        return [
            'ID' => $id,
            'Date' => $data,
            'Source' => $source,
            'Route' => ['OriginAirport' => $o, 'DestinationAirport' => $dst, 'Distance' => $distancia, 'Source' => $source],
            'AvailabilityTrips' => $viagens,
            'UpdatedAt' => gmdate('Y-m-d\TH:i:s\Z'),
        ];
    }
}
