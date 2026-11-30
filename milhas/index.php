<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/src/layout.php';

try {
    $programas = db()->query('SELECT source, nome FROM programas WHERE ativo = 1 ORDER BY nome')->fetchAll();
} catch (PDOException $e) {
    http_response_code(500);
    exit('Banco de dados não instalado. Rode sql/schema.sql e sql/seed.sql (veja LEIA-ME.md). Detalhe: ' . h($e->getMessage()));
}
$hoje = date('Y-m-d');

topo('Pesquisar', 'busca');
?>
<div class="layout">
  <div class="principal">
    <form id="formBusca" class="painel busca" autocomplete="off">
      <div class="linha rota">
        <div class="campo campo-iata">
          <label for="origem">Origem (IATA)</label>
          <input id="origem" name="origem" required placeholder="GRU" maxlength="23" data-autocompletar
                 pattern="\s*[A-Za-z]{3}(\s*,\s*[A-Za-z]{3}){0,4}\s*" title="Código IATA de 3 letras. Vários: GRU,CGH">
          <div class="sugestoes" hidden></div>
        </div>
        <button type="button" id="inverter" class="btn-icone" title="Inverter origem e destino" aria-label="Inverter origem e destino">⇄</button>
        <div class="campo campo-iata">
          <label for="destino">Destino (IATA)</label>
          <input id="destino" name="destino" required placeholder="LIS" maxlength="23" data-autocompletar
                 pattern="\s*[A-Za-z]{3}(\s*,\s*[A-Za-z]{3}){0,4}\s*" title="Código IATA de 3 letras. Vários: LIS,OPO">
          <div class="sugestoes" hidden></div>
        </div>
      </div>

      <div class="linha">
        <div class="campo">
          <label for="data_ida">Ida</label>
          <input type="date" id="data_ida" name="data_ida" required min="<?= $hoje ?>" value="<?= date('Y-m-d', strtotime('+30 days')) ?>">
        </div>
        <div class="campo pequeno">
          <label for="flex_ida">Flexibilidade</label>
          <select id="flex_ida" name="flex_ida">
            <option value="0">Data exata</option><option value="1">± 1 dia</option>
            <option value="3" selected>± 3 dias</option><option value="7">± 7 dias</option><option value="15">± 15 dias</option>
          </select>
        </div>
        <label class="check"><input type="checkbox" id="idaVolta"> Ida e volta</label>
        <div class="campo" data-volta hidden>
          <label for="data_volta">Volta</label>
          <input type="date" id="data_volta" name="data_volta" min="<?= $hoje ?>">
        </div>
        <div class="campo pequeno" data-volta hidden>
          <label for="flex_volta">Flexibilidade</label>
          <select id="flex_volta" name="flex_volta">
            <option value="0">Data exata</option><option value="1">± 1 dia</option>
            <option value="3" selected>± 3 dias</option><option value="7">± 7 dias</option><option value="15">± 15 dias</option>
          </select>
        </div>
      </div>

      <div class="linha">
        <div class="campo">
          <label for="cabine">Cabine</label>
          <select id="cabine" name="cabine">
            <option value="">Todas</option>
            <?php foreach (Ofertas::NOMES_CABINE as $k => $v): ?><option value="<?= $k ?>"><?= h($v) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="campo pequeno">
          <label for="passageiros">Passageiros</label>
          <select id="passageiros" name="passageiros">
            <?php for ($i = 1; $i <= 9; $i++): ?><option><?= $i ?></option><?php endfor; ?>
          </select>
        </div>
        <details class="campo programas">
          <summary>Programas: <span id="resumoProgramas">todos</span></summary>
          <div class="lista-programas">
            <?php foreach ($programas as $p): ?>
              <label><input type="checkbox" name="programas[]" value="<?= h($p['source']) ?>"> <?= h($p['nome']) ?></label>
            <?php endforeach; ?>
          </div>
        </details>
        <label class="check"><input type="checkbox" id="diretos" name="diretos" value="1"> Só voos diretos</label>
      </div>

      <div class="acoes">
        <button class="btn grande" id="btnBuscar">Pesquisar voos</button>
        <button type="button" class="btn secundario" id="btnFavoritar" title="Salvar esta rota nos favoritos">☆ Favoritar rota</button>
      </div>
    </form>

    <div id="mensagem"></div>
    <div id="resultados"></div>
  </div>

  <aside class="lateral">
    <section class="painel">
      <h2>Rotas favoritas</h2>
      <ul id="listaFavoritos" class="lista-simples"><li class="vazio">Nenhuma ainda.</li></ul>
    </section>
    <section class="painel">
      <h2>Pesquisas recentes</h2>
      <ul id="listaHistorico" class="lista-simples"><li class="vazio">Nenhuma ainda.</li></ul>
    </section>
    <section class="painel dicas">
      <h2>Como ler os valores</h2>
      <p><strong>Milhas</strong>: custo no programa indicado, já multiplicado pelos passageiros.</p>
      <p><strong>Taxas</strong>: valor cobrado em dinheiro além das milhas.</p>
      <p><strong>Total estimado</strong>: milhas convertidas pelo valor do milheiro + taxas em R$. Ajuste em
        <a href="configuracoes.php">Configurações</a>.</p>
    </section>
  </aside>
</div>

<dialog id="modal" class="modal">
  <div class="modal-topo">
    <h2 id="modalTitulo">Detalhes</h2>
    <button type="button" class="btn-icone" data-fechar aria-label="Fechar">✕</button>
  </div>
  <div id="modalCorpo"></div>
</dialog>

<script>
  window.APP = {
    csrf: <?= json_encode(csrf_token()) ?>,
    demo: <?= APP_DEMO ? 'true' : 'false' ?>,
    cabines: <?= json_encode(Ofertas::NOMES_CABINE, JSON_UNESCAPED_UNICODE) ?>
  };
</script>
<script src="assets/app.js?v=<?= filemtime(__DIR__ . '/assets/app.js') ?>"></script>
<?php
rodape();
