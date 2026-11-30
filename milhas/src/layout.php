<?php
declare(strict_types=1);

function topo(string $titulo, string $ativo): void
{
    $uso = 0;
    try {
        $uso = SeatsAeroClient::usoHoje();
    } catch (Throwable) {
    }
    ?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($titulo) ?> · Consulta de Milhas</title>
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'><path fill='%232563eb' d='M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5z'/></svg>">
<link rel="stylesheet" href="assets/app.css?v=<?= filemtime(__DIR__ . '/../assets/app.css') ?>">
</head>
<body>
<header class="topo">
  <a class="marca" href="index.php">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5z"/></svg>
    Consulta de Milhas
  </a>
  <nav>
    <a href="index.php" class="<?= $ativo === 'busca' ? 'ativo' : '' ?>">Pesquisar</a>
    <a href="configuracoes.php" class="<?= $ativo === 'config' ? 'ativo' : '' ?>">Configurações</a>
  </nav>
  <div class="cota" title="Chamadas à API Seats.aero hoje (cota diária)">
    <?php if (APP_DEMO): ?>
      <span class="selo demo">Modo demonstração</span>
    <?php else: ?>
      API hoje: <strong id="usoHoje"><?= $uso ?></strong>/<?= LIMITE_DIARIO ?>
    <?php endif; ?>
  </div>
</header>
<main class="conteudo">
<?php
}

function rodape(): void
{
    ?>
</main>
<footer class="rodape">
  Dados de disponibilidade: <a href="https://seats.aero" target="_blank" rel="noopener">Seats.aero</a> (cache, pode não refletir a disponibilidade em tempo real).
  Valores em R$ são <strong>estimativas</strong> com base no valor do milheiro configurado e na cotação das taxas.
</footer>
</body>
</html>
<?php
}
