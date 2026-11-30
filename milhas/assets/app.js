/* Consulta de Milhas — frontend (JS puro, sem dependências) */
(() => {
  'use strict';

  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  const nfMilhas = new Intl.NumberFormat('pt-BR');
  const nfBRL = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
  const fmtMilhas = (n) => nfMilhas.format(n);
  const fmtBRL = (n) => nfBRL.format(n);
  const fmtMoeda = (v, moeda) => {
    try { return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: moeda }).format(v); }
    catch { return `${moeda} ${v.toFixed(2)}`; }
  };
  const fmtDuracao = (m) => (m == null ? '—' : `${Math.floor(m / 60)}h${String(m % 60).padStart(2, '0')}`);
  const DIAS = ['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'];
  const fmtData = (iso, comDia = true) => {
    if (!iso) return '';
    const [a, m, d] = iso.slice(0, 10).split('-').map(Number);
    const dt = new Date(a, m - 1, d);
    return (comDia ? DIAS[dt.getDay()] + ', ' : '') + `${String(d).padStart(2, '0')}/${String(m).padStart(2, '0')}`;
  };
  const hora = (s) => (s ? s.slice(11, 16) : '');
  const diasDepois = (de, ate) => {
    if (!de || !ate) return 0;
    return Math.round((new Date(ate.slice(0, 10)) - new Date(de.slice(0, 10))) / 86400000);
  };
  const logo = (cod) =>
    `<span class="logo-cia" data-cod="${esc(cod)}"><img src="https://pics.avs.io/64/64/${encodeURIComponent(cod)}.png" alt="" loading="lazy" onerror="this.remove()"><b>${esc(cod)}</b></span>`;

  const guardar = (k, v) => { try { localStorage.setItem(k, JSON.stringify(v)); } catch { /* sem storage */ } };
  const ler = (k) => { try { return JSON.parse(localStorage.getItem(k) || 'null'); } catch { return null; } };

  // ------------------------------------------------------------------ estado
  const estado = {
    res: null,
    trecho: 'ida',
    filtro: { cabine: '', programa: '', data: '', ordenar: 'total' },
  };

  const form = $('#formBusca');
  const elRes = $('#resultados');
  const elMsg = $('#mensagem');

  // ------------------------------------------------------------------ formulário
  const idaVolta = $('#idaVolta');
  const alternarVolta = () => {
    $$('[data-volta]').forEach((el) => (el.hidden = !idaVolta.checked));
    $('#data_volta').required = idaVolta.checked;
    if (idaVolta.checked && !$('#data_volta').value && $('#data_ida').value) {
      const d = new Date($('#data_ida').value + 'T12:00:00');
      d.setDate(d.getDate() + 7);
      $('#data_volta').value = d.toISOString().slice(0, 10);
    }
  };
  idaVolta.addEventListener('change', alternarVolta);
  $('#data_ida').addEventListener('change', () => { $('#data_volta').min = $('#data_ida').value; });

  $('#inverter').addEventListener('click', () => {
    const o = $('#origem'), d = $('#destino');
    [o.value, d.value] = [d.value, o.value];
  });

  const atualizarResumoProgramas = () => {
    const sel = $$('input[name="programas[]"]:checked');
    $('#resumoProgramas').textContent = sel.length ? `${sel.length} selecionado(s)` : 'todos';
  };
  $$('input[name="programas[]"]').forEach((c) => c.addEventListener('change', atualizarResumoProgramas));

  const lerForm = () => ({
    origem: $('#origem').value.replace(/\s/g, '').toUpperCase(),
    destino: $('#destino').value.replace(/\s/g, '').toUpperCase(),
    data_ida: $('#data_ida').value,
    flex_ida: $('#flex_ida').value,
    data_volta: idaVolta.checked ? $('#data_volta').value : '',
    flex_volta: idaVolta.checked ? $('#flex_volta').value : '',
    cabine: $('#cabine').value,
    passageiros: $('#passageiros').value,
    diretos: $('#diretos').checked ? '1' : '',
    programas: $$('input[name="programas[]"]:checked').map((c) => c.value).join(','),
  });

  const preencherForm = (f) => {
    if (!f) return;
    if (f.origem) $('#origem').value = f.origem;
    if (f.destino) $('#destino').value = f.destino;
    const hoje = new Date().toISOString().slice(0, 10);
    if (f.data_ida && f.data_ida >= hoje) $('#data_ida').value = f.data_ida;
    if (f.flex_ida) $('#flex_ida').value = f.flex_ida;
    idaVolta.checked = !!f.data_volta;
    if (f.data_volta && f.data_volta >= hoje) $('#data_volta').value = f.data_volta;
    if (f.flex_volta) $('#flex_volta').value = f.flex_volta;
    if (f.cabine !== undefined) $('#cabine').value = f.cabine || '';
    if (f.passageiros) $('#passageiros').value = f.passageiros;
    $('#diretos').checked = f.diretos === '1';
    const progs = (f.programas || '').split(',');
    $$('input[name="programas[]"]').forEach((c) => (c.checked = progs.includes(c.value)));
    atualizarResumoProgramas();
    alternarVolta();
  };

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    buscar(lerForm());
  });

  async function buscar(f) {
    guardar('milhas.ultimaBusca', f);
    // URL compartilhável: abrir o link refaz a mesma pesquisa
    try { history.replaceState(null, '', '?' + new URLSearchParams(Object.entries(f).filter(([, v]) => v !== ''))); } catch { /* ignore */ }
    const btn = $('#btnBuscar');
    btn.disabled = true;
    btn.textContent = 'Pesquisando…';
    elMsg.innerHTML = '';
    elRes.innerHTML = `<div class="painel carregando"><div class="spinner"></div>
      <p>Consultando disponibilidade de ${esc(f.origem)} → ${esc(f.destino)}${f.data_volta ? ' (ida e volta)' : ''}…</p>
      <small>A primeira consulta de uma rota pode levar alguns segundos. Repetições usam o cache.</small></div>`;
    try {
      const qs = new URLSearchParams(Object.entries(f).filter(([, v]) => v !== ''));
      const r = await fetch('api/buscar.php?' + qs);
      const j = await r.json().catch(() => ({ ok: false, erro: `Resposta inválida do servidor (HTTP ${r.status}).` }));
      if (!j.ok) throw new Error(j.erro || 'Falha na pesquisa.');
      estado.res = j;
      estado.trecho = 'ida';
      estado.filtro = { cabine: '', programa: '', data: '', ordenar: estado.filtro.ordenar };
      if (j.uso && $('#usoHoje')) $('#usoHoje').textContent = j.uso.hoje;
      renderizar();
      carregarLateral();
    } catch (err) {
      elRes.innerHTML = '';
      elMsg.innerHTML = `<div class="aviso erro">${esc(err.message)}</div>`;
    } finally {
      btn.disabled = false;
      btn.textContent = 'Pesquisar voos';
    }
  }

  // ------------------------------------------------------------------ renderização
  function ofertasFiltradas(grupo) {
    const f = estado.filtro;
    return grupo.ofertas.filter((o) =>
      (!f.cabine || o.cabine === f.cabine) &&
      (!f.programa || o.programa === f.programa) &&
      (!f.data || o.data === f.data));
  }

  const ORDENACOES = {
    total: (a, b) => a.total_brl - b.total_brl,
    milhas: (a, b) => a.milhas - b.milhas,
    partida: (a, b) => (a.partida || a.data).localeCompare(b.partida || b.data),
    duracao: (a, b) => (a.duracao_min ?? 1e9) - (b.duracao_min ?? 1e9),
  };

  function renderizar() {
    const j = estado.res;
    if (!j) return;
    const t = j[estado.trecho];
    const f = estado.filtro;
    const pax = j.passageiros;

    const cabines = [...new Set(t.grupos.flatMap((g) => g.cabines))];
    const programas = [...new Set(t.grupos.flatMap((g) => g.programas))].sort();
    const ord = ORDENACOES[f.ordenar];

    const grupos = t.grupos
      .map((g) => {
        const of = ofertasFiltradas(g).sort(ord);
        return of.length ? { ...g, of, minTotal: Math.min(...of.map((o) => o.total_brl)), minMilhas: Math.min(...of.map((o) => o.milhas)) } : null;
      })
      .filter(Boolean)
      .sort((a, b) => (a.combinada - b.combinada) || (f.ordenar === 'milhas' ? a.minMilhas - b.minMilhas : a.minTotal - b.minTotal));
    const totalVisivel = grupos.reduce((s, g) => s + g.of.length, 0);

    const abas = j.volta
      ? `<div class="abas">
          ${['ida', 'volta'].map((k) => `<button type="button" data-trecho="${k}" class="${estado.trecho === k ? 'ativa' : ''}">
            ${k === 'ida' ? 'Ida' : 'Volta'} · ${esc(j[k].origem)} → ${esc(j[k].destino)} <small>(${j[k].total})</small></button>`).join('')}
        </div>` : '';

    const avisos = [];
    if (j.demo) avisos.push('<div class="aviso demo"><strong>Modo demonstração:</strong> dados fictícios. Configure sua chave da Seats.aero em <code>config.local.php</code> para ver disponibilidade real.</div>');
    if (t.incompleto) avisos.push('<div class="aviso">Há mais resultados do que os carregados. Reduza a flexibilidade de datas ou filtre a cabine/programa para ver tudo.</div>');

    const resumoCabines = t.resumo.por_cabine.map((c) => `
      <button type="button" class="card-cabine ${f.cabine === c.cabine ? 'ativo' : ''}" data-filtro-cabine="${esc(c.cabine)}">
        <span class="rotulo">${esc(c.cabine_nome)}</span>
        <span class="milhas">${fmtMilhas(c.milhas * pax)} <small>milhas</small></span>
        <span class="brl">≈ ${fmtBRL(c.total_brl)}</span>
        <span class="det">${esc(c.companhia)} · ${esc(c.programa)} · ${fmtData(c.data)}</span>
      </button>`).join('');

    const maxData = Math.max(...t.resumo.por_data.map((d) => d.total_brl), 1);
    const minData = Math.min(...t.resumo.por_data.map((d) => d.total_brl));
    const faixaDatas = t.resumo.por_data.length > 1 ? `
      <div class="faixa-datas" role="list">
        ${t.resumo.por_data.map((d) => `
          <button type="button" role="listitem" class="dia ${f.data === d.data ? 'ativo' : ''} ${d.total_brl === minData ? 'melhor' : ''}" data-filtro-data="${esc(d.data)}"
            title="Menor total estimado em ${fmtData(d.data)}">
            <span class="barra" style="--h:${Math.max(12, Math.round((d.total_brl / maxData) * 100))}%"></span>
            <span class="d">${fmtData(d.data)}</span>
            <span class="v">${fmtBRL(d.total_brl).replace(/,\d{2}$/, '')}</span>
          </button>`).join('')}
      </div>` : '';

    elRes.innerHTML = `
      ${abas}
      ${avisos.join('')}
      <div class="cabecalho-res">
        <div>
          <h2>${esc(t.origem)} → ${esc(t.destino)}</h2>
          <p class="sub">${fmtData(t.inicio)}${t.fim !== t.inicio ? ' a ' + fmtData(t.fim) : ''} · ${pax} passageiro(s) ·
            ${t.total} opção(ões) em ${t.grupos.length} companhia(s)/combinação(ões) ·
            <span class="selo ${t.cache ? '' : 'ok'}">${t.cache ? 'do cache' : (j.demo ? 'demo' : 'consulta ao vivo do cache Seats.aero')}</span></p>
        </div>
      </div>
      ${t.total ? `
      <div class="cards-cabine">${resumoCabines}</div>
      ${faixaDatas}
      <div class="barra-filtros">
        <label>Cabine
          <select data-f="cabine"><option value="">Todas</option>
            ${cabines.map((c) => `<option value="${esc(c)}" ${f.cabine === c ? 'selected' : ''}>${esc(APP.cabines[c] || c)}</option>`).join('')}
          </select></label>
        <label>Programa
          <select data-f="programa"><option value="">Todos</option>
            ${programas.map((p) => `<option ${f.programa === p ? 'selected' : ''}>${esc(p)}</option>`).join('')}
          </select></label>
        <label>Ordenar por
          <select data-f="ordenar">
            <option value="total" ${f.ordenar === 'total' ? 'selected' : ''}>Menor valor total (R$)</option>
            <option value="milhas" ${f.ordenar === 'milhas' ? 'selected' : ''}>Menos milhas</option>
            <option value="partida" ${f.ordenar === 'partida' ? 'selected' : ''}>Data/horário de partida</option>
            <option value="duracao" ${f.ordenar === 'duracao' ? 'selected' : ''}>Menor duração</option>
          </select></label>
        ${f.data ? `<button type="button" class="chip" data-limpar-data>Dia ${fmtData(f.data)} ✕</button>` : ''}
        <span class="contador">${totalVisivel} de ${t.total} opções</span>
      </div>
      <div class="grupos">
        ${grupos.length ? grupos.map((g, i) => renderGrupo(g, i, pax)).join('') : '<div class="painel vazio">Nenhuma opção com esses filtros.</div>'}
      </div>` : `<div class="painel vazio">
          <p><strong>Nenhuma disponibilidade encontrada</strong> para este período.</p>
          <p>Tente ampliar a flexibilidade de datas, incluir aeroportos próximos (ex.: <code>GRU,VCP,CGH</code>), remover o filtro de cabine ou de voos diretos.</p>
        </div>`}`;
  }

  function renderGrupo(g, i, pax) {
    const logos = g.codigos.map(logo).join('');
    const linhas = g.of.map((o) => renderOferta(o, pax)).join('');
    return `
      <details class="grupo painel" ${i < 4 ? 'open' : ''}>
        <summary>
          <span class="logos">${logos}</span>
          <span class="nome">${esc(g.nome)}${g.combinada ? ' <small class="selo">conexão entre companhias</small>' : ''}
            <small>${g.of.length} opção(ões) · ${esc(g.programas.join(', '))}</small></span>
          <span class="apartir">a partir de <strong>${fmtMilhas(g.minMilhas * pax)}</strong> milhas<br><span>≈ ${fmtBRL(g.minTotal)}</span></span>
        </summary>
        <div class="tabela-rolagem">
        <table class="tabela ofertas">
          <thead><tr>
            <th>Data</th><th>Voo</th><th>Duração</th><th>Cabine</th><th>Programa</th>
            <th class="num">Milhas</th><th class="num">Taxas</th><th class="num">Total estimado</th><th class="num">Assentos</th><th></th>
          </tr></thead>
          <tbody>${linhas}</tbody>
        </table>
        </div>
      </details>`;
  }

  function renderOferta(o, pax) {
    const dd = diasDepois(o.partida, o.chegada);
    const horario = o.partida
      ? `<strong>${hora(o.partida)} → ${hora(o.chegada)}${dd > 0 ? `<sup>+${dd}</sup>` : ''}</strong><br><small>${esc(o.voos)}</small>`
      : `<small class="atencao">Horários na reserva</small>`;
    const paradas = o.paradas == null ? '' : o.paradas === 0 ? '<span class="selo ok">direto</span>'
      : `<small>${o.paradas} parada(s)${o.segmentos.length > 1 ? ' · ' + esc(o.segmentos.slice(0, -1).map((s) => s.destino).join(', ')) : ''}</small>`;
    const taxas = o.taxas_desconhecidas
      ? '<small class="atencao" title="O programa não informa as taxas">não informadas</small>'
      : `${fmtMoeda(o.taxas * pax, o.moeda_taxas)}${o.moeda_taxas !== 'BRL' ? `<br><small>≈ ${fmtBRL(o.taxas_brl)}</small>` : ''}`;
    const assentos = o.assentos > 0 ? `${o.assentos}${o.assentos <= 2 ? ' <span class="atencao">!</span>' : ''}` : '<small title="O programa não informa a quantidade">—</small>';
    const misto = o.cabine_mista_pct ? ` <small class="atencao" title="Parte do trajeto em cabine inferior">(${o.cabine_mista_pct}% inferior)</small>` : '';
    return `
      <tr>
        <td data-l="Data">${fmtData(o.data)}</td>
        <td data-l="Voo">${horario}</td>
        <td data-l="Duração">${fmtDuracao(o.duracao_min)}<br>${paradas}</td>
        <td data-l="Cabine"><span class="cab cab-${esc(o.cabine)}">${esc(o.cabine_nome)}</span>${misto}</td>
        <td data-l="Programa">${esc(o.programa)}</td>
        <td data-l="Milhas" class="num">${o.resumo ? '<small>a partir de</small><br>' : ''}<strong class="milhas">${fmtMilhas(o.milhas_total)}</strong>
          ${pax > 1 ? `<br><small>${fmtMilhas(o.milhas)}/pax</small>` : ''}</td>
        <td data-l="Taxas" class="num">${taxas}</td>
        <td data-l="Total estimado" class="num" title="${fmtMilhas(o.milhas_total)} milhas × R$ ${o.valor_milheiro.toFixed(2).replace('.', ',')}/milheiro = ${fmtBRL(o.valor_milhas_brl)}${o.taxas_brl != null ? ' + taxas ' + fmtBRL(o.taxas_brl) : ''}">
          <strong class="brl">${fmtBRL(o.total_brl)}</strong>${o.taxas_desconhecidas ? '<small>+ taxas</small>' : ''}</td>
        <td data-l="Assentos" class="num">${assentos}</td>
        <td><button type="button" class="btn pequeno" data-detalhe="${esc(o.id)}">Detalhes</button></td>
      </tr>`;
  }

  // ------------------------------------------------------------------ interações nos resultados
  elRes.addEventListener('click', (e) => {
    const t = e.target.closest('[data-trecho],[data-filtro-cabine],[data-filtro-data],[data-limpar-data],[data-detalhe]');
    if (!t) return;
    if (t.dataset.trecho) { estado.trecho = t.dataset.trecho; estado.filtro = { ...estado.filtro, cabine: '', programa: '', data: '' }; }
    else if (t.dataset.filtroCabine !== undefined) estado.filtro.cabine = estado.filtro.cabine === t.dataset.filtroCabine ? '' : t.dataset.filtroCabine;
    else if (t.dataset.filtroData !== undefined) estado.filtro.data = estado.filtro.data === t.dataset.filtroData ? '' : t.dataset.filtroData;
    else if (t.hasAttribute('data-limpar-data')) estado.filtro.data = '';
    else if (t.dataset.detalhe) return abrirDetalhe(t.dataset.detalhe);
    renderizar();
  });
  elRes.addEventListener('change', (e) => {
    const s = e.target.closest('[data-f]');
    if (!s) return;
    estado.filtro[s.dataset.f] = s.value;
    renderizar();
  });

  // ------------------------------------------------------------------ modal de detalhes
  const modal = $('#modal');
  modal.addEventListener('click', (e) => { if (e.target === modal || e.target.closest('[data-fechar]')) modal.close(); });

  function acharOferta(id) {
    const t = estado.res[estado.trecho];
    for (const g of t.grupos) for (const o of g.ofertas) if (o.id === id) return o;
    return null;
  }

  const nomeAeroporto = (iata) => {
    const a = estado.res.aeroportos?.[iata];
    return a ? `${esc(a.cidade)} <small>(${esc(iata)} · ${esc(a.nome)})</small>` : esc(iata);
  };

  async function abrirDetalhe(id) {
    const o = acharOferta(id);
    if (!o) return;
    const pax = estado.res.passageiros;
    $('#modalTitulo').innerHTML = `${o.companhias.map((c) => logo(c.codigo)).join('')} ${esc(o.origem)} → ${esc(o.destino)} · ${fmtData(o.data)}`;

    const segs = o.segmentos.map((s, i) => {
      const prox = o.segmentos[i + 1];
      const conexao = prox ? Math.round((new Date(prox.partida.replace(' ', 'T')) - new Date(s.chegada.replace(' ', 'T'))) / 60000) : null;
      return `
        <li class="segmento">
          <div class="seg-horas"><strong>${hora(s.partida)}</strong><span>${s.distancia ? fmtMilhas(s.distancia) + ' mi' : ''}</span><strong>${hora(s.chegada)}</strong></div>
          <div class="seg-info">
            <div>${nomeAeroporto(s.origem)}</div>
            <div class="seg-voo">${logo(s.voo.slice(0, 2))} ${esc(s.voo)} · ${esc(s.aeronave || 'aeronave n/d')}${s.classe ? ' · classe ' + esc(s.classe) : ''}</div>
            <div>${nomeAeroporto(s.destino)}</div>
          </div>
        </li>
        ${conexao != null ? `<li class="conexao">Conexão em ${esc(s.destino)} · ${fmtDuracao(conexao)}${conexao > 0 && conexao < 60 ? ' <span class="atencao">(curta)</span>' : ''}</li>` : ''}`;
    }).join('');

    $('#modalCorpo').innerHTML = `
      <div class="precos">
        <div><span>Milhas (${pax} pax)</span><strong>${fmtMilhas(o.milhas_total)}</strong><small>${esc(o.programa)}</small></div>
        <div><span>Taxas</span><strong>${o.taxas_desconhecidas ? '—' : fmtMoeda(o.taxas * pax, o.moeda_taxas)}</strong>
          <small>${o.taxas_desconhecidas ? 'não informadas pelo programa' : (o.moeda_taxas !== 'BRL' ? '≈ ' + fmtBRL(o.taxas_brl) : '')}</small></div>
        <div><span>Milhas em R$</span><strong>${fmtBRL(o.valor_milhas_brl)}</strong><small>R$ ${o.valor_milheiro.toFixed(2).replace('.', ',')} / milheiro</small></div>
        <div class="destaque"><span>Total estimado</span><strong>${fmtBRL(o.total_brl)}</strong><small>${o.cabine_nome}</small></div>
      </div>
      ${segs ? `<h3>Itinerário</h3><ol class="itinerario">${segs}</ol>` :
        '<p class="dica">Este programa só informa o resumo do dia (sem horários). Consulte os voos exatos no site de reserva.</p>'}
      <p class="dica">Atualizado pela Seats.aero em ${o.atualizado_em ? new Date(o.atualizado_em).toLocaleString('pt-BR') : 'data não informada'}.
        Disponibilidade de prêmio muda rápido: confirme no programa antes de transferir pontos.</p>
      <h3>Onde reservar</h3>
      <div id="links" class="links-reserva"><div class="spinner pequeno"></div></div>`;
    modal.showModal();

    try {
      const r = await fetch('api/viagem.php?id=' + encodeURIComponent(o.availability_id));
      const j = await r.json();
      if (!j.ok) throw new Error(j.erro);
      $('#links').innerHTML = j.links.length
        ? j.links.map((l) => `<a class="btn ${l.principal ? '' : 'secundario'}" href="${esc(l.url)}" target="_blank" rel="noopener noreferrer">${esc(l.rotulo)} ↗</a>`).join('')
        : '<p class="dica">Nenhum link de reserva informado.</p>';
      if (o.resumo && j.viagens.length) {
        $('#links').insertAdjacentHTML('beforebegin', `<h3>Voos disponíveis neste dia</h3>
          <table class="tabela compacta"><thead><tr><th>Partida</th><th>Chegada</th><th>Voos</th><th>Cabine</th><th class="num">Milhas</th><th class="num">Taxas</th></tr></thead><tbody>
          ${j.viagens.map((v) => `<tr><td>${hora(v.partida.replace('T', ' '))}</td><td>${hora(v.chegada.replace('T', ' '))}</td><td>${esc(v.voos)}</td>
            <td>${esc(APP.cabines[v.cabine] || v.cabine)}</td><td class="num">${fmtMilhas(v.milhas)}</td>
            <td class="num">${v.taxas == null ? '—' : fmtMoeda(v.taxas, v.moeda)}</td></tr>`).join('')}
          </tbody></table>`);
      }
      if (j.uso && $('#usoHoje')) $('#usoHoje').textContent = j.uso.hoje;
    } catch (err) {
      $('#links').innerHTML = `<p class="atencao">Não foi possível carregar os links: ${esc(err.message || 'erro')}</p>`;
    }
  }

  // ------------------------------------------------------------------ autocompletar IATA
  $$('[data-autocompletar]').forEach((input) => {
    const caixa = input.nextElementSibling;
    let timer, ativo = -1;
    const fechar = () => { caixa.hidden = true; ativo = -1; };
    const escolher = (iata) => {
      const partes = input.value.split(',');
      partes[partes.length - 1] = iata;
      input.value = partes.map((p) => p.trim()).filter(Boolean).join(',');
      fechar();
    };
    input.addEventListener('input', () => {
      clearTimeout(timer);
      const termo = input.value.split(',').pop().trim();
      if (termo.length < 2) return fechar();
      timer = setTimeout(async () => {
        try {
          const j = await (await fetch('api/aeroportos.php?q=' + encodeURIComponent(termo))).json();
          if (!j.itens?.length) return fechar();
          caixa.innerHTML = j.itens.map((a) => `<button type="button" data-iata="${esc(a.iata)}">
            <b>${esc(a.iata)}</b> ${esc(a.cidade)} <small>${esc(a.nome)} · ${esc(a.pais)}</small></button>`).join('');
          caixa.hidden = false;
          ativo = -1;
        } catch { fechar(); }
      }, 180);
    });
    input.addEventListener('keydown', (e) => {
      if (caixa.hidden) return;
      const itens = $$('button', caixa);
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        ativo = (ativo + (e.key === 'ArrowDown' ? 1 : -1) + itens.length) % itens.length;
        itens.forEach((b, i) => b.classList.toggle('ativo', i === ativo));
      } else if (e.key === 'Enter' && ativo >= 0) {
        e.preventDefault();
        escolher(itens[ativo].dataset.iata);
      } else if (e.key === 'Escape') fechar();
    });
    caixa.addEventListener('mousedown', (e) => {
      const b = e.target.closest('[data-iata]');
      if (b) { e.preventDefault(); escolher(b.dataset.iata); }
    });
    input.addEventListener('blur', () => setTimeout(fechar, 150));
  });

  // ------------------------------------------------------------------ favoritos e histórico
  async function carregarLateral(corpo) {
    try {
      const r = await fetch('api/favoritos.php', corpo ? {
        method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ csrf: APP.csrf, ...corpo }),
      } : undefined);
      const j = await r.json();
      if (!j.ok) throw new Error(j.erro);
      $('#listaFavoritos').innerHTML = j.favoritos.length ? j.favoritos.map((f) => `
        <li><button type="button" class="link" data-fav='${esc(JSON.stringify(f))}'>${esc(f.origem)} → ${esc(f.destino)}
          ${f.cabine ? `<small>${esc(APP.cabines[f.cabine] || f.cabine)}</small>` : ''}</button>
          <button type="button" class="btn-icone mini" data-remover="${f.id}" aria-label="Remover favorito">✕</button></li>`).join('')
        : '<li class="vazio">Nenhuma ainda.</li>';
      $('#listaHistorico').innerHTML = j.historico.length ? j.historico.map((h) => `
        <li><button type="button" class="link" data-hist='${esc(JSON.stringify(h))}'>${esc(h.origem)} → ${esc(h.destino)}
          <small>${fmtData(h.data_inicio, false)}${h.data_volta_inicio ? ' ⇄ ' + fmtData(h.data_volta_inicio, false) : ''} ·
          ${h.menor_milhas ? fmtMilhas(h.menor_milhas) + ' mi' : 'sem resultados'}</small></button></li>`).join('')
        : '<li class="vazio">Nenhuma ainda.</li>';
    } catch (err) {
      if (corpo) elMsg.innerHTML = `<div class="aviso erro">${esc(err.message)}</div>`;
    }
  }

  $('.lateral').addEventListener('click', (e) => {
    const fav = e.target.closest('[data-fav]');
    const hist = e.target.closest('[data-hist]');
    const rem = e.target.closest('[data-remover]');
    if (rem) return carregarLateral({ acao: 'remover', id: Number(rem.dataset.remover) });
    if (fav) {
      const f = JSON.parse(fav.dataset.fav);
      preencherForm({ origem: f.origem, destino: f.destino, cabine: f.cabine || '' });
      form.requestSubmit();
    } else if (hist) {
      const h = JSON.parse(hist.dataset.hist);
      preencherForm({ origem: h.origem, destino: h.destino, cabine: h.cabine || '', passageiros: String(h.passageiros) });
      window.scrollTo({ top: 0, behavior: 'smooth' });
      $('#data_ida').focus();
    }
  });

  $('#btnFavoritar').addEventListener('click', () => {
    const f = lerForm();
    if (!f.origem || !f.destino) {
      elMsg.innerHTML = '<div class="aviso erro">Preencha origem e destino para favoritar.</div>';
      return;
    }
    carregarLateral({ acao: 'adicionar', origem: f.origem, destino: f.destino, cabine: f.cabine });
  });

  // ------------------------------------------------------------------ início
  const daUrl = Object.fromEntries(new URLSearchParams(location.search));
  if (daUrl.origem && daUrl.destino && daUrl.data_ida) {
    preencherForm(daUrl);
    buscar(lerForm());
  } else {
    preencherForm(ler('milhas.ultimaBusca'));
  }
  carregarLateral();
})();
