<?php
declare(strict_types=1);

/**
 * Transforma a resposta da Seats.aero em "ofertas" planas, calcula o valor em dinheiro e
 * agrupa por companhia aérea.
 *
 * Valor em dinheiro (por pesquisa, já multiplicado pelos passageiros):
 *   valor_milhas_brl = milhas / 1000 × valor do milheiro do programa (tabela `programas`)
 *   taxas_brl        = TotalTaxes / 100 × cotação da moeda (tabela `cotacoes`)
 *   total_brl        = valor_milhas_brl + taxas_brl
 *
 * Quando a disponibilidade vem sem viagens detalhadas (alguns programas), a oferta é montada
 * a partir do resumo por cabine (Y/W/J/F) e marcada como `resumo` ("a partir de").
 */
final class Ofertas
{
    public const CABINES = [
        'Y' => 'economy',
        'W' => 'premium',
        'J' => 'business',
        'F' => 'first',
    ];

    public const NOMES_CABINE = [
        'economy'  => 'Econômica',
        'premium'  => 'Premium Economy',
        'business' => 'Executiva',
        'first'    => 'Primeira',
    ];

    private array $companhias;
    private array $programas;
    private array $cotacoes;

    public function __construct(
        private readonly int $passageiros = 1,
        private readonly ?string $cabine = null,
        private readonly bool $soDiretos = false,
    ) {
        $this->companhias = mapa_companhias();
        $this->programas = mapa_programas();
        $this->cotacoes = mapa_cotacoes();
    }

    /** @return array{grupos: array, resumo: array, total: int} */
    public function processar(array $disponibilidades): array
    {
        $ofertas = [];
        foreach ($disponibilidades as $a) {
            if (!is_array($a)) {
                continue;
            }
            $source = (string) ($a['Source'] ?? $a['Route']['Source'] ?? '');
            if (isset($this->programas[$source]) && !$this->programas[$source]['ativo']) {
                continue;
            }
            $viagens = is_array($a['AvailabilityTrips'] ?? null) ? $a['AvailabilityTrips'] : [];
            if ($viagens !== []) {
                foreach ($viagens as $t) {
                    if (is_array($t) && ($o = $this->deViagem($a, $t)) !== null) {
                        $ofertas[$o['id']] = $o;
                    }
                }
            } else {
                foreach ($this->deResumo($a) as $o) {
                    $ofertas[$o['id']] = $o;
                }
            }
        }

        $ofertas = array_values(array_filter($ofertas, fn(array $o) => $this->aceita($o)));
        return [
            'grupos' => $this->agrupar($ofertas),
            'resumo' => $this->resumir($ofertas),
            'total'  => count($ofertas),
        ];
    }

    // ------------------------------------------------------------------------------------------

    private function deViagem(array $a, array $t): ?array
    {
        $milhas = (int) ($t['MileageCost'] ?? 0);
        if ($milhas <= 0) {
            return null;
        }
        $segmentos = [];
        foreach (($t['AvailabilitySegments'] ?? []) as $s) {
            $segmentos[] = [
                'ordem'    => (int) ($s['Order'] ?? count($segmentos)),
                'voo'      => (string) ($s['FlightNumber'] ?? ''),
                'origem'   => (string) ($s['OriginAirport'] ?? ''),
                'destino'  => (string) ($s['DestinationAirport'] ?? ''),
                'partida'  => self::hora($s['DepartsAt'] ?? null),
                'chegada'  => self::hora($s['ArrivesAt'] ?? null),
                'aeronave' => (string) ($s['AircraftName'] ?? $s['AircraftCode'] ?? ''),
                'classe'   => (string) ($s['FareClass'] ?? ''),
                'distancia'=> (int) ($s['Distance'] ?? 0),
            ];
        }
        usort($segmentos, static fn($x, $y) => $x['ordem'] <=> $y['ordem']);

        $codigos = self::listaCodigos((string) ($t['Carriers'] ?? ''));
        if ($codigos === [] && $segmentos !== []) {
            $codigos = array_values(array_unique(array_map(
                static fn($s) => substr($s['voo'], 0, 2),
                $segmentos
            )));
        }
        $stops = isset($t['Stops']) ? (int) $t['Stops'] : max(0, count($segmentos) - 1);
        $taxas = isset($t['TotalTaxes']) ? (int) $t['TotalTaxes'] : null;

        return $this->montar([
            'id'              => (string) ($t['ID'] ?? md5(json_encode($t))),
            'availability_id' => (string) ($a['ID'] ?? ''),
            'resumo'          => false,
            'source'          => (string) ($t['Source'] ?? $a['Source'] ?? ''),
            'cabine'          => strtolower((string) ($t['Cabin'] ?? '')),
            'data'            => (string) ($a['Date'] ?? substr((string) ($t['DepartsAt'] ?? ''), 0, 10)),
            'origem'          => $segmentos[0]['origem'] ?? (string) ($a['Route']['OriginAirport'] ?? ''),
            'destino'         => $segmentos ? end($segmentos)['destino'] : (string) ($a['Route']['DestinationAirport'] ?? ''),
            'partida'         => self::hora($t['DepartsAt'] ?? null),
            'chegada'         => self::hora($t['ArrivesAt'] ?? null),
            'duracao_min'     => isset($t['TotalDuration']) ? (int) $t['TotalDuration'] : null,
            'paradas'         => $stops,
            'direto'          => $stops === 0,
            'codigos'         => $codigos,
            'voos'            => (string) ($t['FlightNumbers'] ?? implode(', ', array_column($segmentos, 'voo'))),
            'assentos'        => (int) ($t['RemainingSeats'] ?? 0),
            'milhas'          => $milhas,
            'taxas_centavos'  => $taxas,
            'moeda'           => strtoupper(trim((string) ($t['TaxesCurrency'] ?? ''))),
            'cabine_mista_pct'=> isset($t['MixedCabinPct']) ? (int) $t['MixedCabinPct'] : null,
            'segmentos'       => $segmentos,
            'atualizado_em'   => (string) ($t['UpdatedAt'] ?? $a['UpdatedAt'] ?? ''),
        ]);
    }

    /** Ofertas a partir do resumo por cabine (sem viagens detalhadas). */
    private function deResumo(array $a): array
    {
        $r = [];
        foreach (self::CABINES as $letra => $cabine) {
            if (empty($a[$letra . 'Available'])) {
                continue;
            }
            $milhas = (int) preg_replace('/\D/', '', (string) ($a[$letra . 'MileageCost'] ?? '0'));
            if ($milhas <= 0) {
                continue;
            }
            $codigos = self::listaCodigos((string) ($a[$letra . 'Airlines'] ?? ''));
            $taxas = isset($a[$letra . 'TotalTaxes']) ? (int) $a[$letra . 'TotalTaxes'] : null;
            // O resumo junta vários voos do dia: cada companhia listada vira uma linha "a partir de".
            foreach ($codigos ?: ['??'] as $cod) {
                $r[] = $this->montar([
                    'id'              => ($a['ID'] ?? '') . '-' . $letra . '-' . $cod,
                    'availability_id' => (string) ($a['ID'] ?? ''),
                    'resumo'          => true,
                    'source'          => (string) ($a['Source'] ?? ''),
                    'cabine'          => $cabine,
                    'data'            => (string) ($a['Date'] ?? ''),
                    'origem'          => (string) ($a['Route']['OriginAirport'] ?? ''),
                    'destino'         => (string) ($a['Route']['DestinationAirport'] ?? ''),
                    'partida'         => null,
                    'chegada'         => null,
                    'duracao_min'     => null,
                    'paradas'         => !empty($a[$letra . 'Direct']) ? 0 : null,
                    'direto'          => !empty($a[$letra . 'Direct']),
                    'codigos'         => [$cod],
                    'voos'            => '',
                    'assentos'        => (int) ($a[$letra . 'RemainingSeats'] ?? 0),
                    'milhas'          => $milhas,
                    'taxas_centavos'  => $taxas,
                    'moeda'           => strtoupper(trim((string) ($a['TaxesCurrency'] ?? ''))),
                    'cabine_mista_pct'=> null,
                    'segmentos'       => [],
                    'atualizado_em'   => (string) ($a['UpdatedAt'] ?? ''),
                ]);
            }
        }
        return $r;
    }

    /** Completa a oferta com nomes e valores em R$. */
    private function montar(array $o): array
    {
        $pax = $this->passageiros;
        $prog = $this->programas[$o['source']] ??= registrar_programa($o['source']);
        $moeda = $o['moeda'] !== '' ? $o['moeda'] : MOEDA_TAXAS_PADRAO;

        $taxasUnit = $o['taxas_centavos'] !== null ? $o['taxas_centavos'] / 100 : null;
        $cotacao = $this->cotacoes[$moeda] ?? null;
        $taxasBrl = ($taxasUnit !== null && $cotacao !== null) ? round($taxasUnit * $cotacao * $pax, 2) : null;
        $valorMilhas = round($o['milhas'] / 1000 * $prog['valor_milheiro'] * $pax, 2);

        unset($o['taxas_centavos']);
        return $o + [
            'programa'          => $prog['nome'],
            'cabine_nome'       => self::NOMES_CABINE[$o['cabine']] ?? ucfirst($o['cabine']),
            'companhias'        => array_map(fn($c) => ['codigo' => $c, 'nome' => $this->companhias[$c] ?? $c], $o['codigos']),
            'passageiros'       => $pax,
            'milhas_total'      => $o['milhas'] * $pax,
            'taxas'             => $taxasUnit,
            'moeda_taxas'       => $moeda,
            'taxas_brl'         => $taxasBrl,
            'taxas_desconhecidas' => $taxasBrl === null,
            'valor_milheiro'    => $prog['valor_milheiro'],
            'valor_milhas_brl'  => $valorMilhas,
            'total_brl'         => round($valorMilhas + ($taxasBrl ?? 0), 2),
        ];
    }

    private function aceita(array $o): bool
    {
        if ($this->cabine !== null && $o['cabine'] !== $this->cabine) {
            return false;
        }
        if ($this->soDiretos && !$o['direto']) {
            return false;
        }
        // Assentos = 0 significa "não informado" pelo programa; só descarta quando há número e ele não basta.
        if ($o['assentos'] > 0 && $o['assentos'] < $this->passageiros) {
            return false;
        }
        return true;
    }

    private function agrupar(array $ofertas): array
    {
        $grupos = [];
        foreach ($ofertas as $o) {
            $codigos = $o['codigos'];
            sort($codigos);
            $chave = implode('+', $codigos) ?: '??';
            if (!isset($grupos[$chave])) {
                $grupos[$chave] = [
                    'chave'     => $chave,
                    'codigos'   => $codigos,
                    'nome'      => implode(' + ', array_map(fn($c) => $this->companhias[$c] ?? $c, $codigos)),
                    'combinada' => count($codigos) > 1,
                    'ofertas'   => [],
                ];
            }
            $grupos[$chave]['ofertas'][] = $o;
        }

        foreach ($grupos as &$g) {
            usort($g['ofertas'], static fn($x, $y) => [$x['data'], $x['total_brl']] <=> [$y['data'], $y['total_brl']]);
            $g['qtd'] = count($g['ofertas']);
            $g['menor_milhas'] = min(array_column($g['ofertas'], 'milhas'));
            $g['menor_total_brl'] = min(array_column($g['ofertas'], 'total_brl'));
            $g['programas'] = array_values(array_unique(array_column($g['ofertas'], 'programa')));
            $g['cabines'] = array_values(array_unique(array_column($g['ofertas'], 'cabine')));
        }
        unset($g);

        // Companhias únicas primeiro, depois combinações; cada bloco pelo menor valor total.
        $grupos = array_values($grupos);
        usort($grupos, static fn($x, $y) => [$x['combinada'], $x['menor_total_brl']] <=> [$y['combinada'], $y['menor_total_brl']]);
        return $grupos;
    }

    private function resumir(array $ofertas): array
    {
        $porCabine = [];
        $porData = [];
        foreach ($ofertas as $o) {
            $c = $o['cabine'];
            if (!isset($porCabine[$c]) || $o['total_brl'] < $porCabine[$c]['total_brl']) {
                $porCabine[$c] = [
                    'cabine'      => $c,
                    'cabine_nome' => $o['cabine_nome'],
                    'milhas'      => $o['milhas'],
                    'total_brl'   => $o['total_brl'],
                    'programa'    => $o['programa'],
                    'companhia'   => implode(' + ', array_column($o['companhias'], 'nome')),
                    'data'        => $o['data'],
                    'id'          => $o['id'],
                ];
            }
            if (!isset($porData[$o['data']]) || $o['total_brl'] < $porData[$o['data']]['total_brl']) {
                $porData[$o['data']] = ['data' => $o['data'], 'total_brl' => $o['total_brl'], 'milhas' => $o['milhas']];
            }
        }
        $ordem = array_flip(array_values(self::CABINES));
        uksort($porCabine, static fn($a, $b) => ($ordem[$a] ?? 9) <=> ($ordem[$b] ?? 9));
        ksort($porData);
        return [
            'por_cabine' => array_values($porCabine),
            'por_data'   => array_values($porData),
            'programas'  => array_values(array_unique(array_column($ofertas, 'programa'))),
        ];
    }

    private static function listaCodigos(string $s): array
    {
        $r = [];
        foreach (explode(',', $s) as $c) {
            $c = strtoupper(trim($c));
            if (preg_match('/^[A-Z0-9]{2}$/', $c)) {
                $r[$c] = true;
            }
        }
        return array_keys($r);
    }

    /** As datas da API já estão no horário local de cada aeroporto: só formata, sem converter fuso. */
    private static function hora(mixed $iso): ?string
    {
        if (!is_string($iso) || strlen($iso) < 16) {
            return null;
        }
        return substr($iso, 0, 10) . ' ' . substr($iso, 11, 5);
    }
}
