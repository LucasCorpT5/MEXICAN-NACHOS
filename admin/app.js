(function () {
  var board = document.getElementById('board');
  if (!board) return;

  var currentRange = 'today';

  function text(id, value) {
    var node = document.getElementById(id);
    if (node) node.textContent = value;
  }

  function esc(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }

  function sinceLabel(iso) {
    if (!iso) return 'Contando desde agora. Cada Comprar entra aqui.';
    try {
      var d = new Date(iso);
      return 'Contando desde ' + d.toLocaleString('pt-BR', { timeZone: 'America/Sao_Paulo' }) + '. Cada Comprar entra aqui.';
    } catch (e) {
      return 'Contando desde agora. Cada Comprar entra aqui.';
    }
  }

  function setActivePill(range) {
    document.querySelectorAll('.range-pill').forEach(function (btn) {
      btn.classList.toggle('is-active', btn.getAttribute('data-range') === range);
    });
  }

  function draw(data) {
    board.dataset.clean = data.clean ? '1' : '0';
    var hero = document.getElementById('hero');
    hero.className = 'hero ' + (data.clean ? 'ok' : 'bad');
    text('state', data.clean ? 'Limpo' : 'Atenção');
    text('headline', data.clean ? 'A Shopify vê petsphere.lol, não este site.' : 'O salto não está limpo.');
    var label = data.range_label || (data.funnel && data.funnel.label) || 'Hoje';
    var day = (data.funnel && data.funnel.day) || '';
    text('m-hops', data.today.hops);
    text('m-clean', data.today.clean);
    text('m-dirty', data.today.dirty);
    text('m-products', data.products);
    text('m-label-hops', 'Cliques · ' + label);
    text('m-label-clean', 'Limpos · ' + label);
    text('m-label-dirty', 'Com falha · ' + label);
    var lastHop = document.getElementById('m-last-hop');
    if (lastHop) {
      var last = data.clicks && data.clicks.last;
      if (last && last.created_at) {
        try {
          var d = new Date(last.created_at);
          lastHop.textContent = 'Último Comprar: ' + d.toLocaleString('pt-BR', { timeZone: 'America/Sao_Paulo' }) +
            ' · ' + (last.source || '') + ' · var ' + (last.variant || '');
        } catch (e) {
          lastHop.textContent = 'Aguardando primeiro clique no período.';
        }
      } else if (Number(data.today && data.today.hops) === 0) {
        lastHop.textContent = 'Nenhum Comprar neste período ainda (o contador zera à meia-noite de Brasília).';
      }
    }
    if (data.live) {
      text('m-live-store', data.live.store);
      var liveBox = document.getElementById('live-list');
      if (liveBox) {
        var list = data.live.list || [];
        if (!list.length) {
          liveBox.innerHTML = '<p class="empty">Ninguém online na loja agora.</p>';
        } else {
          liveBox.innerHTML = '<table><thead><tr><th>Lead</th><th>Onde</th><th>Página</th><th>Visto</th></tr></thead><tbody>' +
            list.map(function (row) {
              return '<tr><td><code>' + esc(row.id) + '</code></td><td>' + esc(row.where) + '</td><td>' + esc(row.page) + '</td><td>' + esc(row.ago_label) + '</td></tr>';
            }).join('') + '</tbody></table>';
        }
      }
    }
    if (data.funnel) {
      text('m-range-label', label + (day ? ' · ' + day : ''));
      text('m-range-label-2', label);
      text('m-funnel-day', day);
      text('m-entered', data.funnel.entered);
      text('m-entrada', data.funnel.entrada != null ? data.funnel.entrada : 0);
      text('m-funil', data.funnel.funil != null ? data.funnel.funil : 0);
      text('m-cloaker', data.funnel.cloaker != null ? data.funnel.cloaker : 0);
      text('m-roleta', data.funnel.roleta);
      text('m-recompensas', data.funnel.recompensas != null ? data.funnel.recompensas : data.funnel.loja);
      text('m-comprar-clicks', data.funnel.comprar_clicks);
      text('m-comprar-leads', data.funnel.comprar_leads);
      text('m-rate-clicks', data.funnel.rate_clicks == null ? '—' : (String(data.funnel.rate_clicks).replace(/\.0$/, '') + '%'));
      text('m-rate-leads', data.funnel.rate_leads == null ? '—' : (String(data.funnel.rate_leads).replace(/\.0$/, '') + '%'));
    }
    if (data.clicks) {
      text('m-clicks-total', data.clicks.total);
      text('m-clicks-today', data.clicks.today);
      text('m-clicks-period-label', 'Período · ' + label);
      text('clicks-since', sinceLabel(data.clicks.since));
    }
    var checks = document.getElementById('checks');
    checks.innerHTML = data.checks.map(function (check) {
      return '<li class="' + (check.ok ? 'ok' : 'bad') + '"><b>' + (check.ok ? 'Certo' : 'Falhou') + '</b><span>' + esc(check.label) + '</span><small>' + esc(check.detail) + '</small></li>';
    }).join('');

    var by = document.getElementById('by-variant');
    if (by) {
      if (!data.by_variant || !data.by_variant.length) {
        by.innerHTML = '<p class="empty">Sem cliques neste período.</p>';
      } else {
        by.innerHTML = '<table><thead><tr><th>Variante</th><th>Cliques</th></tr></thead><tbody>' +
          data.by_variant.map(function (row) {
            return '<tr><td>' + esc(row.variant) + '</td><td>' + esc(row.n) + '</td></tr>';
          }).join('') + '</tbody></table>';
      }
    }

    var hops = document.getElementById('hops');
    if (!data.recent.length) {
      hops.innerHTML = '<p class="empty">Sem cliques neste período.</p>';
      return;
    }
    hops.innerHTML = '<table><thead><tr><th>Quando</th><th>Página</th><th>Destino</th><th>Variante</th><th>Shopify</th></tr></thead><tbody>' +
      data.recent.map(function (row) {
        var mark = Number(row.clean) === 1;
        return '<tr><td>' + esc(String(row.created_at).slice(11, 19)) + ' UTC</td><td>' + esc(row.source || '—') + '</td><td>' + esc(row.target_host) + ' · ' + esc(row.kind) + '</td><td>' + esc(row.variant) + '</td><td class="' + (mark ? 'ok' : 'bad') + '">' + (mark ? 'petsphere.lol, sem este domínio' : 'falha') + '</td></tr>';
      }).join('') + '</tbody></table>';
  }

  function load() {
    fetch('api.php?range=' + encodeURIComponent(currentRange), { cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (data) { if (data && data.ok) draw(data); })
      .catch(function () {});
  }

  document.querySelectorAll('.range-pill').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var range = btn.getAttribute('data-range') || 'today';
      if (range === currentRange) return;
      currentRange = range;
      setActivePill(range);
      load();
    });
  });

  setActivePill(currentRange);
  load();
  setInterval(load, 5000);
})();
