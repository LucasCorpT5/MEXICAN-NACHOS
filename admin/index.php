<?php
require __DIR__ . '/auth.php';
require __DIR__ . '/hops.php';
ck_session();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['logout'])) {
    ck_logout();
    header('Location: /admin/');
    exit;
  }
  if (!ck_try_login($_POST['user'] ?? '', $_POST['password'] ?? '')) {
    $error = 'Usuário ou senha incorretos.';
  }
}
$authed = ck_logged_in();
$report = $authed ? hop_summary() : null;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $authed ? 'Admin' : 'Entrar'; ?></title>
  <link rel="stylesheet" href="app.css?v=25">
</head>
<body>
<?php if (!$authed): ?>
  <main class="gate">
    <form class="card" method="post">
      <?php if ($error): ?><p class="alert"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
      <label>Usuário
        <input name="user" autocomplete="username" required>
      </label>
      <label>Senha
        <input name="password" type="password" autocomplete="current-password" required>
      </label>
      <button type="submit">Entrar</button>
    </form>
  </main>
<?php else:
  $f = $report['funnel'];
  $fmtRate = function ($v) {
    return $v === null ? '—' : (rtrim(rtrim(number_format((float) $v, 1, '.', ''), '0'), '.') . '%');
  };
?>
  <header class="top">
    <div>
      <h1>Admin</h1>
    </div>
    <form method="post"><button class="ghost" name="logout" value="1">Sair</button></form>
  </header>
  <main class="wrap" id="board" data-clean="<?php echo $report['clean'] ? '1' : '0'; ?>">
    <aside class="notice ok" role="status">
      <p class="eyebrow">Aviso</p>
      <h2>Tracking Meta / WeTracked corrigido</h2>
      <p>O hop do Comprar cortava <code>fbclid</code>/UTMs e não disparava InitiateCheckout. IC e Purchase no Meta Ads ficavam zerados.</p>
      <p><strong>Entradas:</strong> todo hit (entrada ads / cloaker / funil) no admin. <strong>IC Meta + UTMify:</strong> atribuição salva no aparelho (fbclid/utm), restaurada na URL, IC com beacon+fetch 2s antes do salto. Se o TWR tirar o fbclid na entrada, o Meta não atribui ao anúncio — ajusta o cloaker pra repassar fbclid/utm.</p>
    </aside>
    <section class="range-bar" id="range-bar">
      <p class="eyebrow">Período</p>
      <div class="range-pills" role="tablist">
        <button type="button" class="range-pill is-active" data-range="today">Hoje</button>
        <button type="button" class="range-pill" data-range="yesterday">Ontem</button>
        <button type="button" class="range-pill" data-range="7d">7 dias</button>
      </div>
    </section>

    <section class="live" id="live">
      <div>
        <p class="eyebrow">Ao vivo</p>
        <h2>Online agora</h2>
        <p class="muted">Quem está no site agora (últimos 5 min). Atualiza sozinho.</p>
      </div>
      <div class="live-nums">
        <article>
          <span><i class="dot"></i> Online agora</span>
          <strong id="m-live-store"><?php echo (int) $report['live']['store']; ?></strong>
        </article>
      </div>
    </section>

    <section class="panel" id="live-list-panel">
      <h3>Lista ao vivo</h3>
      <div class="table" id="live-list">
        <?php
          $liveList = $report['live']['list'] ?? [];
          if (!$liveList):
        ?>
          <p class="empty">Ninguém online na loja agora.</p>
        <?php else: ?>
          <table>
            <thead><tr><th>Lead</th><th>Onde</th><th>Página</th><th>Visto</th></tr></thead>
            <tbody>
            <?php foreach ($liveList as $row): ?>
              <tr>
                <td><code><?php echo htmlspecialchars($row['id']); ?></code></td>
                <td><?php echo htmlspecialchars($row['where']); ?></td>
                <td><?php echo htmlspecialchars($row['page']); ?></td>
                <td><?php echo htmlspecialchars($row['ago_label']); ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </section>

    <section class="clicks" id="leads-today">
      <div>
        <p class="eyebrow">Leads · <span id="m-range-label"><?php echo htmlspecialchars($report['range_label'] ?? 'Hoje'); ?></span> · <span id="m-funnel-day"><?php echo htmlspecialchars($f['day']); ?></span></p>
        <h2>Quem entrou no site</h2>
        <p class="muted">Únicos por etapa. Entrada = hit no link do anúncio. /roleta e /recompensas = pageview real. Funil = quem abriu roleta ou recompensas. Cloaker = página branca. Dia 00:00→00:00 Brasília.</p>
      </div>
      <div class="clicks-nums leads-nums">
        <article class="accent">
          <span>Todo mundo</span>
          <strong id="m-entered"><?php echo (int) $f['entered']; ?></strong>
        </article>
        <article>
          <span>Entrada ads</span>
          <strong id="m-entrada"><?php echo (int) ($f['entrada'] ?? 0); ?></strong>
        </article>
        <article>
          <span>/roleta</span>
          <strong id="m-roleta"><?php echo (int) $f['roleta']; ?></strong>
        </article>
        <article>
          <span>/recompensas</span>
          <strong id="m-recompensas"><?php echo (int) ($f['recompensas'] ?? $f['loja']); ?></strong>
        </article>
        <article>
          <span>Cloaker</span>
          <strong id="m-cloaker"><?php echo (int) ($f['cloaker'] ?? 0); ?></strong>
        </article>
        <article>
          <span>Funil</span>
          <strong id="m-funil"><?php echo (int) ($f['funil'] ?? 0); ?></strong>
        </article>
      </div>
    </section>

    <section class="clicks" id="funnel">
      <div>
        <p class="eyebrow">Comprar · <span id="m-range-label-2"><?php echo htmlspecialchars($report['range_label'] ?? 'Hoje'); ?></span></p>
        <h2>Cliques e conversão</h2>
        <p class="muted">Em cima dos leads do período selecionado.</p>
      </div>
      <div class="clicks-nums funnel-nums">
        <article>
          <span>Clicaram Comprar</span>
          <strong id="m-comprar-clicks"><?php echo (int) $f['comprar_clicks']; ?></strong>
        </article>
        <article>
          <span>Leads que clicaram</span>
          <strong id="m-comprar-leads"><?php echo (int) $f['comprar_leads']; ?></strong>
        </article>
        <article>
          <span>Taxa cliques</span>
          <strong id="m-rate-clicks"><?php echo $fmtRate($f['rate_clicks']); ?></strong>
        </article>
        <article>
          <span>Taxa leads</span>
          <strong id="m-rate-leads"><?php echo $fmtRate($f['rate_leads']); ?></strong>
        </article>
      </div>
    </section>

    <section class="clicks" id="clicks">
      <div>
        <p class="eyebrow">Comprar</p>
        <h2>Cliques no botão</h2>
        <p class="muted" id="clicks-since">Contando desde agora. Cada Comprar entra aqui.</p>
      </div>
      <div class="clicks-nums">
        <article>
          <span>Total (desde o baseline)</span>
          <strong id="m-clicks-total"><?php echo (int) $report['clicks']['total']; ?></strong>
        </article>
        <article>
          <span id="m-clicks-period-label">Período · <?php echo htmlspecialchars($report['range_label'] ?? 'Hoje'); ?></span>
          <strong id="m-clicks-today"><?php echo (int) $report['clicks']['today']; ?></strong>
        </article>
      </div>
    </section>

    <section class="hero <?php echo $report['clean'] ? 'ok' : 'bad'; ?>" id="hero">
      <p class="state" id="state"><?php echo $report['clean'] ? 'Limpo' : 'Atenção'; ?></p>
      <h2 id="headline"><?php
        $ck = $report['checkout'] ?? [];
        if (!$report['clean']) {
          echo 'O salto não está limpo.';
        } elseif (($ck['active'] ?? '') === 'rotate') {
          $ckActive = htmlspecialchars((string) ($ck['active_store'] ?? $ck['active'] ?? 'petsphere'), ENT_QUOTES, 'UTF-8');
          $ckBatch = (int) ($ck['batch_sales'] ?? 0);
          $ckLimit = (int) ($ck['batch_limit'] ?? 5);
          echo 'Checkout ativo: ' . $ckActive . ' (' . $ckBatch . '/' . $ckLimit . ' vendas no lote). Troca a cada ' . $ckLimit . ' vendas (API poll, sem webhook).';
        } else {
          echo 'Checkout travado em petsphere.lol — hop limpo, Shopify não vê este domínio.';
        }
      ?></h2>
      <p id="explain">O Comprar abre petsphere/nordhaus com noreferrer. A Shopify não recebe mlruleta.com.</p>
    </section>

    <section class="metrics" id="period-metrics">
      <article><span id="m-label-hops">Cliques · <?php echo htmlspecialchars($report['range_label'] ?? 'Hoje'); ?></span><strong id="m-hops"><?php echo (int) $report['today']['hops']; ?></strong></article>
      <article><span id="m-label-clean">Limpos · <?php echo htmlspecialchars($report['range_label'] ?? 'Hoje'); ?></span><strong id="m-clean"><?php echo (int) $report['today']['clean']; ?></strong></article>
      <article><span id="m-label-dirty">Com falha · <?php echo htmlspecialchars($report['range_label'] ?? 'Hoje'); ?></span><strong id="m-dirty"><?php echo (int) $report['today']['dirty']; ?></strong></article>
      <article><span>Botões no site</span><strong id="m-products"><?php echo (int) $report['products']; ?></strong></article>
    </section>
    <p class="muted" id="m-last-hop" style="margin:-4px 0 18px;padding:0 4px;font-size:13px;color:#a3a3a3;">
      <?php
        $last = $report['clicks']['last'] ?? null;
        if ($last && !empty($last['created_at'])) {
          try {
            $dt = new DateTime($last['created_at']);
            $dt->setTimezone(new DateTimeZone('America/Sao_Paulo'));
            echo 'Último Comprar: ' . htmlspecialchars($dt->format('d/m/Y H:i')) . ' · ' . htmlspecialchars((string) ($last['source'] ?? '')) . ' · var ' . htmlspecialchars((string) ($last['variant'] ?? ''));
          } catch (Exception $e) {
            echo 'Aguardando primeiro clique no período.';
          }
        } else {
          echo 'Aguardando primeiro clique no período.';
        }
      ?>
    </p>

    <section class="panel">
      <h3>O que está conferido</h3>
      <ul class="checks" id="checks">
        <?php foreach ($report['checks'] as $check): ?>
          <li class="<?php echo $check['ok'] ? 'ok' : 'bad'; ?>">
            <b><?php echo $check['ok'] ? 'Certo' : 'Falhou'; ?></b>
            <span><?php echo htmlspecialchars($check['label']); ?></span>
            <small><?php echo htmlspecialchars($check['detail']); ?></small>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>

    <section class="panel">
      <h3>Cliques por variante</h3>
      <div id="by-variant">
        <?php if (!$report['by_variant']): ?>
          <p class="empty">Sem cliques ainda. O próximo Comprar aparece aqui.</p>
        <?php else: ?>
          <table>
            <thead><tr><th>Variante</th><th>Cliques</th></tr></thead>
            <tbody>
            <?php foreach ($report['by_variant'] as $row): ?>
              <tr>
                <td><?php echo htmlspecialchars($row['variant']); ?></td>
                <td><?php echo (int) $row['n']; ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </section>

    <section class="panel">
      <h3>Últimos cliques no Comprar</h3>
      <div class="table" id="hops">
        <?php if (!$report['recent']): ?>
          <p class="empty">Ainda não houve clique. O caminho está montado. O primeiro Comprar aparece aqui.</p>
        <?php else: ?>
          <table>
            <thead><tr><th>Quando</th><th>Página</th><th>Destino</th><th>Variante</th><th>Shopify</th></tr></thead>
            <tbody>
            <?php foreach ($report['recent'] as $row): ?>
              <tr>
                <td><?php echo htmlspecialchars(substr($row['created_at'], 11, 8)); ?> UTC</td>
                <td><?php echo htmlspecialchars($row['source'] ?: '—'); ?></td>
                <td><?php echo htmlspecialchars($row['target_host'] . ' · ' . $row['kind']); ?></td>
                <td><?php echo htmlspecialchars($row['variant']); ?></td>
                <td class="<?php echo (int) $row['clean'] === 1 ? 'ok' : 'bad'; ?>"><?php echo (int) $row['clean'] === 1 ? 'petsphere.lol, sem este domínio' : 'falha'; ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </section>
  </main>
  <script src="app.js?v=22"></script>
<?php endif; ?>
</body>
</html>
