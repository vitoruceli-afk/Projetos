<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/src/layout.php';

$msg = null;
$erro = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido($_POST['csrf'] ?? null)) {
        $erro = 'Sessão expirada. Tente novamente.';
    } else {
        try {
            switch ($_POST['acao'] ?? '') {
                case 'programas':
                    $st = db()->prepare('UPDATE programas SET valor_milheiro = ?, ativo = ? WHERE source = ?');
                    foreach ((array) ($_POST['milheiro'] ?? []) as $source => $valor) {
                        $v = (float) str_replace(',', '.', (string) $valor);
                        $st->execute([max(0, min(99999, $v)), isset($_POST['ativo'][$source]) ? 1 : 0, (string) $source]);
                    }
                    $msg = 'Programas atualizados.';
                    break;

                case 'cotacoes':
                    $st = db()->prepare('UPDATE cotacoes SET valor_brl = ?, atualizado_em = NOW() WHERE moeda = ?');
                    foreach ((array) ($_POST['cotacao'] ?? []) as $moeda => $valor) {
                        $v = (float) str_replace(',', '.', (string) $valor);
                        if ($v > 0 && $moeda !== 'BRL') {
                            $st->execute([$v, (string) $moeda]);
                        }
                    }
                    $msg = 'Cotações salvas.';
                    break;

                case 'atualizar_cotacoes':
                    $n = atualizar_cotacoes_online();
                    $msg = "$n cotações atualizadas automaticamente.";
                    break;

                case 'limpar_cache':
                    $n = db()->exec('DELETE FROM cache_api');
                    $msg = "Cache limpo ($n respostas removidas).";
                    break;
            }
        } catch (Throwable $e) {
            $erro = $e->getMessage();
        }
    }
}

/** Busca cotações atuais na AwesomeAPI (gratuita, sem chave). */
function atualizar_cotacoes_online(): int
{
    $moedas = db()->query("SELECT moeda FROM cotacoes WHERE moeda <> 'BRL'")->fetchAll(PDO::FETCH_COLUMN);
    $pares = implode(',', array_map(static fn($m) => $m . '-BRL', $moedas));
    $ch = curl_init('https://economia.awesomeapi.com.br/json/last/' . $pares);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
    $corpo = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    $json = $status === 200 ? json_decode((string) $corpo, true) : null;
    if (!is_array($json)) {
        throw new RuntimeException('Não foi possível obter as cotações online (HTTP ' . $status . '). Edite manualmente.');
    }
    $st = db()->prepare('UPDATE cotacoes SET valor_brl = ?, atualizado_em = NOW() WHERE moeda = ?');
    $n = 0;
    foreach ($json as $item) {
        if (isset($item['code'], $item['bid']) && (float) $item['bid'] > 0) {
            $st->execute([(float) $item['bid'], $item['code']]);
            $n++;
        }
    }
    return $n;
}

$programas = db()->query('SELECT * FROM programas ORDER BY nome')->fetchAll();
$cotacoes = db()->query("SELECT * FROM cotacoes WHERE moeda <> 'BRL' ORDER BY moeda")->fetchAll();
$uso = db()->query('SELECT dia, SUM(chamadas) chamadas, SUM(erros) erros FROM uso_api
                     WHERE dia >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY dia ORDER BY dia DESC')->fetchAll();
$cache = db()->query('SELECT COUNT(*) total, SUM(expira_em > NOW()) validos FROM cache_api')->fetch();

topo('Configurações', 'config');
?>
<h1>Configurações</h1>

<?php if ($msg): ?><div class="aviso ok"><?= h($msg) ?></div><?php endif; ?>
<?php if ($erro): ?><div class="aviso erro"><?= h($erro) ?></div><?php endif; ?>

<section class="painel">
  <h2>API Seats.aero</h2>
  <?php if (APP_DEMO): ?>
    <p><span class="selo demo">Modo demonstração</span> Os resultados são fictícios. Para usar dados reais, gere sua chave em
      <a href="https://seats.aero/settings" target="_blank" rel="noopener">seats.aero/settings</a> (aba API, plano Pro),
      copie <code>config.local.example.php</code> para <code>config.local.php</code> e preencha <code>SEATS_API_KEY</code>.</p>
  <?php else: ?>
    <p><span class="selo ok">Chave configurada</span> Cota diária: <?= LIMITE_DIARIO ?> chamadas
      (reserva de segurança: <?= RESERVA_COTA ?>). Cada pesquisa usa até <?= SEATS_MAX_PAGINAS ?> chamada(s) por trecho;
      repetições dentro de <?= intdiv(CACHE_TTL_BUSCA, 60) ?> min vêm do cache.</p>
  <?php endif; ?>
  <div class="grade-2">
    <div>
      <h3>Uso nos últimos 7 dias</h3>
      <table class="tabela compacta">
        <thead><tr><th>Dia</th><th class="num">Chamadas</th><th class="num">Erros</th></tr></thead>
        <tbody>
        <?php foreach ($uso as $u): ?>
          <tr><td><?= h(date('d/m/Y', strtotime($u['dia']))) ?></td><td class="num"><?= (int) $u['chamadas'] ?></td><td class="num"><?= (int) $u['erros'] ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$uso): ?><tr><td colspan="3" class="vazio">Nenhuma chamada registrada.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <div>
      <h3>Cache</h3>
      <p><?= (int) $cache['validos'] ?> respostas válidas de <?= (int) $cache['total'] ?> armazenadas.</p>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <button class="btn secundario" name="acao" value="limpar_cache" onclick="return confirm('Limpar todo o cache? As próximas pesquisas vão consumir a cota da API.')">Limpar cache</button>
      </form>
    </div>
  </div>
</section>

<section class="painel">
  <h2>Programas de milhagem</h2>
  <p class="dica">O <strong>valor do milheiro</strong> (R$ por 1.000 milhas) converte milhas em reais. Use quanto você paga
    comprando ou transferindo pontos (ex.: Livelo/Esfera → programa). Programas desmarcados não aparecem nos resultados.</p>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="acao" value="programas">
    <div class="tabela-rolagem">
    <table class="tabela compacta">
      <thead><tr><th>Ativo</th><th>Programa</th><th>Identificador</th><th>Taxas informadas</th><th class="num">R$ / milheiro</th></tr></thead>
      <tbody>
      <?php foreach ($programas as $p): ?>
        <tr>
          <td><input type="checkbox" name="ativo[<?= h($p['source']) ?>]" <?= $p['ativo'] ? 'checked' : '' ?>></td>
          <td><?= h($p['nome']) ?></td>
          <td><code><?= h($p['source']) ?></code></td>
          <td><?= $p['tem_taxas'] ? 'Sim' : '<span class="atencao">Não</span>' ?></td>
          <td class="num"><input class="campo-num" type="number" step="0.01" min="0" name="milheiro[<?= h($p['source']) ?>]" value="<?= h($p['valor_milheiro']) ?>"></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <button class="btn">Salvar programas</button>
  </form>
</section>

<section class="painel">
  <h2>Cotações (taxas → R$)</h2>
  <p class="dica">A API devolve as taxas na moeda do programa. Quando a moeda não vem informada, assume-se <?= h(MOEDA_TAXAS_PADRAO) ?>.</p>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <div class="cotacoes">
      <?php foreach ($cotacoes as $c): ?>
        <label>1 <?= h($c['moeda']) ?> = R$
          <input class="campo-num" type="number" step="0.000001" min="0" name="cotacao[<?= h($c['moeda']) ?>]" value="<?= h(rtrim(rtrim($c['valor_brl'], '0'), '.')) ?>">
          <small><?= h(date('d/m H:i', strtotime($c['atualizado_em']))) ?></small>
        </label>
      <?php endforeach; ?>
    </div>
    <button class="btn" name="acao" value="cotacoes">Salvar cotações</button>
    <button class="btn secundario" name="acao" value="atualizar_cotacoes">Atualizar online (AwesomeAPI)</button>
  </form>
</section>
<?php
rodape();
