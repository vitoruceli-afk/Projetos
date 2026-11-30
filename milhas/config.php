<?php
declare(strict_types=1);

/*
 * Consulta de Milhas — configuração geral.
 *
 * Segredos (chave da API, senha do banco) NÃO ficam aqui: copie config.local.example.php para
 * config.local.php (ignorado pelo git) e preencha lá. Qualquer constante definida no
 * config.local.php tem prioridade sobre os padrões abaixo.
 */

if (PHP_VERSION_ID < 80200) {
    http_response_code(500);
    exit('Esta aplicação requer PHP 8.2 ou superior (alvo: 8.5+). Versão atual: ' . PHP_VERSION);
}

date_default_timezone_set('America/Sao_Paulo');

if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

$padroes = [
    // Banco de dados
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => 3306,
    'DB_NAME' => 'milhas',
    'DB_USER' => 'root',
    'DB_PASS' => '',

    // Seats.aero Partner API (https://developers.seats.aero)
    'SEATS_API_KEY'   => '',                              // chave "Partner-Authorization" (seats.aero/settings → API)
    'SEATS_API_BASE'  => 'https://seats.aero/partnerapi',
    'SEATS_TIMEOUT'   => 40,                              // segundos (include_trips deixa a resposta mais lenta)
    'SEATS_TAKE'      => 500,                             // resultados por página (10–1000)
    'SEATS_MAX_PAGINAS' => 2,                             // páginas por pesquisa — cada página = 1 chamada da cota
    'LIMITE_DIARIO'   => 1000,                            // cota diária do plano Pro
    'RESERVA_COTA'    => 20,                              // chamadas guardadas como margem de segurança

    // Cache (segundos)
    'CACHE_TTL_BUSCA'  => 3600,                           // pesquisas
    'CACHE_TTL_VIAGEM' => 21600,                          // detalhes de viagem (Get Trips)

    // Modo demonstração: dados fictícios, sem chamar a API. Ativado automaticamente sem chave.
    'MODO_DEMO' => null,

    // Moeda assumida quando a API devolve TaxesCurrency vazio
    'MOEDA_TAXAS_PADRAO' => 'USD',
];
foreach ($padroes as $nome => $valor) {
    if (!defined($nome)) {
        define($nome, $valor);
    }
}
if (MODO_DEMO === null) {
    define('APP_DEMO', SEATS_API_KEY === '');
} else {
    define('APP_DEMO', (bool) MODO_DEMO);
}

ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

spl_autoload_register(static function (string $classe): void {
    $arquivo = __DIR__ . '/src/' . $classe . '.php';
    if (is_file($arquivo)) {
        require $arquivo;
    }
});

require_once __DIR__ . '/src/funcoes.php';
