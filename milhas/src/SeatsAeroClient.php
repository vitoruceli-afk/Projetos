<?php
declare(strict_types=1);

/**
 * Cliente da Seats.aero Partner API.
 *
 *  - Cached Search: GET /search      (disponibilidade por rota/data, todos os programas)
 *  - Get Trips:     GET /trips/{id}  (voos, segmentos e links de reserva de uma disponibilidade)
 *
 * Toda resposta é guardada em `cache_api` e cada chamada real é contada em `uso_api`,
 * porque o plano Pro tem cota de 1.000 chamadas/dia.
 */
final class SeatsAeroClient
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $baseUrl = SEATS_API_BASE,
        private readonly bool $demo = APP_DEMO,
    ) {
    }

    /**
     * Cached Search, com paginação (cursor + skip) e deduplicação por ID.
     *
     * @return array{data: array, hasMore: bool, cache: bool, chamadas: int}
     */
    public function buscar(array $params): array
    {
        $params = array_filter($params, static fn($v) => $v !== null && $v !== '');
        ksort($params);
        $chave = hash('sha256', 'search|' . json_encode($params) . '|' . ($this->demo ? 'demo' : 'api'));

        if (($cache = $this->lerCache($chave)) !== null) {
            return $cache + ['cache' => true, 'chamadas' => 0];
        }

        if ($this->demo) {
            $resultado = ['data' => Demo::buscar($params), 'hasMore' => false];
            $this->gravarCache($chave, 'search', $resultado, CACHE_TTL_BUSCA);
            return $resultado + ['cache' => false, 'chamadas' => 0];
        }

        $todos = [];
        $cursor = null;
        $skip = 0;
        $hasMore = false;
        $chamadas = 0;
        for ($pagina = 0; $pagina < max(1, (int) SEATS_MAX_PAGINAS); $pagina++) {
            $p = $params + ['take' => SEATS_TAKE];
            if ($cursor !== null) {
                $p['cursor'] = $cursor;
                $p['skip'] = $skip;
            }
            $resp = $this->requisitar('search', '/search', $p);
            $chamadas++;
            $lote = is_array($resp['data'] ?? null) ? $resp['data'] : [];
            foreach ($lote as $item) {
                if (isset($item['ID'])) {
                    $todos[$item['ID']] = $item;
                }
            }
            $skip += count($lote);
            $cursor ??= $resp['cursor'] ?? null;
            $hasMore = (bool) ($resp['hasMore'] ?? false);
            if (!$hasMore || $lote === [] || $cursor === null) {
                break;
            }
        }

        $resultado = ['data' => array_values($todos), 'hasMore' => $hasMore];
        $this->gravarCache($chave, 'search', $resultado, CACHE_TTL_BUSCA);
        return $resultado + ['cache' => false, 'chamadas' => $chamadas];
    }

    /** Get Trips: detalhes e links de reserva de uma disponibilidade. */
    public function viagens(string $availabilityId): array
    {
        if (!preg_match('/^[A-Za-z0-9_-]{5,64}$/', $availabilityId)) {
            throw new InvalidArgumentException('ID de disponibilidade inválido.');
        }
        $chave = hash('sha256', 'trips|' . $availabilityId . '|' . ($this->demo ? 'demo' : 'api'));
        if (($cache = $this->lerCache($chave)) !== null) {
            return $cache + ['cache' => true];
        }
        $resp = $this->demo
            ? Demo::viagens($availabilityId)
            : $this->requisitar('trips', '/trips/' . rawurlencode($availabilityId), []);
        $this->gravarCache($chave, 'trips', $resp, CACHE_TTL_VIAGEM);
        return $resp + ['cache' => false];
    }

    public static function usoHoje(): int
    {
        $st = db()->prepare('SELECT COALESCE(SUM(chamadas), 0) FROM uso_api WHERE dia = CURDATE()');
        $st->execute();
        return (int) $st->fetchColumn();
    }

    // ------------------------------------------------------------------------------------------

    private function requisitar(string $endpoint, string $caminho, array $query): array
    {
        if (self::usoHoje() >= LIMITE_DIARIO - RESERVA_COTA) {
            throw new RuntimeException('Cota diária da API praticamente esgotada (' . self::usoHoje() . '/' . LIMITE_DIARIO
                . '). Use resultados em cache ou tente amanhã.');
        }

        $url = rtrim($this->baseUrl, '/') . $caminho;
        if ($query !== []) {
            $url .= '?' . http_build_query(array_map(
                static fn($v) => is_bool($v) ? ($v ? 'true' : 'false') : $v,
                $query
            ));
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => SEATS_TIMEOUT,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_ENCODING       => '',
            CURLOPT_HTTPHEADER     => [
                'Partner-Authorization: ' . $this->apiKey,
                'Accept: application/json',
            ],
            CURLOPT_USERAGENT      => 'ConsultaMilhas/1.0',
        ]);
        $corpo = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $erroCurl = curl_error($ch);
        curl_close($ch);

        $this->contarUso($endpoint, $corpo === false || $status >= 400);

        if ($corpo === false) {
            throw new RuntimeException('Falha de conexão com a Seats.aero: ' . $erroCurl);
        }
        if ($status === 401 || $status === 403) {
            throw new RuntimeException('Chave da API Seats.aero inválida ou sem permissão (HTTP ' . $status . ').');
        }
        if ($status === 429) {
            throw new RuntimeException('Limite de requisições da Seats.aero atingido (HTTP 429). Tente mais tarde.');
        }
        if ($status === 404) {
            return ['data' => []];
        }
        if ($status >= 400) {
            throw new RuntimeException('A Seats.aero retornou HTTP ' . $status . '. Verifique os parâmetros da busca.');
        }
        $json = json_decode($corpo, true);
        if (!is_array($json)) {
            throw new RuntimeException('Resposta inválida da Seats.aero.');
        }
        return $json;
    }

    private function contarUso(string $endpoint, bool $erro): void
    {
        $st = db()->prepare('INSERT INTO uso_api (dia, endpoint, chamadas, erros) VALUES (CURDATE(), ?, 1, ?)
                             ON DUPLICATE KEY UPDATE chamadas = chamadas + 1, erros = erros + VALUES(erros)');
        $st->execute([$endpoint, $erro ? 1 : 0]);
    }

    private function lerCache(string $chave): ?array
    {
        $st = db()->prepare('SELECT resposta FROM cache_api WHERE chave = ? AND expira_em > NOW()');
        $st->execute([$chave]);
        $r = $st->fetchColumn();
        if ($r === false) {
            return null;
        }
        $dados = json_decode($r, true);
        return is_array($dados) ? $dados : null;
    }

    private function gravarCache(string $chave, string $endpoint, array $dados, int $ttl): void
    {
        $st = db()->prepare('REPLACE INTO cache_api (chave, endpoint, resposta, criado_em, expira_em)
                             VALUES (?, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL ? SECOND))');
        $st->execute([$chave, $endpoint, json_encode($dados, JSON_UNESCAPED_UNICODE), $ttl]);
        // Limpeza oportunista de entradas vencidas (~1% das gravações)
        if (random_int(1, 100) === 1) {
            db()->exec('DELETE FROM cache_api WHERE expira_em < NOW()');
        }
    }
}
