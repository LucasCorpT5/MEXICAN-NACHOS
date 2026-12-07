<?php
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '0');
require __DIR__ . '/auth.php';

ck_session();

if (isset($_GET['logout'])) {
  ck_logout();
  header('Location: /admin/');
  exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $user = (string) ($_POST['user'] ?? '');
  $pass = (string) ($_POST['password'] ?? '');
  if (ck_try_login($user, $pass)) {
    header('Location: /admin/');
    exit;
  }
  $error = 'Usuario o contraseña incorrectos';
}

$logged = ck_logged_in();
?><!DOCTYPE html>
<html lang="es-MX">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<meta name="referrer" content="no-referrer">
<title>Gateway · ML Ruleta</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#070b14;--bg2:#0c1220;--panel:#101a2b;--panel2:#152238;--line:rgba(120,160,220,.14);
  --text:#eaf0ff;--muted:#8ea0c0;--cyan:#3dd6ff;--violet:#7b6cff;--green:#22d3a6;--yellow:#ffd84d;
  --red:#ff5d7a;--radius:16px;--font:"IBM Plex Sans",system-ui,sans-serif;--mono:"IBM Plex Mono",ui-monospace,monospace;
}
*{box-sizing:border-box}
html,body{margin:0;min-height:100%;font-family:var(--font);color:var(--text);background:var(--bg)}
body{
  background:
    radial-gradient(900px 500px at 0% -10%,rgba(61,214,255,.16),transparent 55%),
    radial-gradient(800px 420px at 100% 0%,rgba(123,108,255,.14),transparent 50%),
    linear-gradient(180deg,#0a1020 0%,var(--bg) 45%,#060910 100%);
}
a{color:#9ec9ff;text-decoration:none}
.login-wrap{min-height:100vh;display:grid;place-items:center;padding:24px}
.login-card{
  width:min(420px,100%);padding:28px;border-radius:20px;background:rgba(16,26,43,.9);
  border:1px solid var(--line);box-shadow:0 30px 80px rgba(0,0,0,.45);backdrop-filter:blur(14px);
  animation:rise .5s ease both;
}
.login-card .ey{color:var(--cyan);font-size:.72rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase}
.login-card h1{margin:8px 0 6px;font-size:1.7rem}
.login-card p{margin:0 0 18px;color:var(--muted)}
label{display:block;font-size:.78rem;color:var(--muted);margin:0 0 6px}
input{
  width:100%;padding:12px 14px;border-radius:12px;border:1px solid var(--line);background:#0a1322;
  color:var(--text);margin-bottom:12px;font:inherit
}
input:focus{outline:2px solid rgba(61,214,255,.35);border-color:transparent}
.btn,button{
  appearance:none;border:0;border-radius:12px;background:linear-gradient(135deg,var(--cyan),#5b8cff);
  color:#041018;font-weight:700;padding:12px 16px;cursor:pointer;font:inherit
}
.btn-ghost{background:transparent;color:var(--muted);border:1px solid var(--line)}
.err{background:rgba(255,93,122,.12);border:1px solid rgba(255,93,122,.35);color:#ffc1cc;padding:10px 12px;border-radius:12px;margin-bottom:12px}
.shell{max-width:1280px;margin:0 auto;padding:20px 16px 56px}
.top{display:flex;justify-content:space-between;gap:14px;flex-wrap:wrap;align-items:flex-start;margin-bottom:18px}
.brand h1{margin:0;font-size:1.55rem;letter-spacing:-.02em}
.brand .sub{color:var(--muted);font-size:.86rem;margin-top:4px}
.top-actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.pill{display:inline-flex;align-items:center;gap:6px;padding:7px 11px;border-radius:999px;font-size:.75rem;font-weight:600;background:rgba(34,211,166,.1);border:1px solid rgba(34,211,166,.28);color:#8dffe0}
.filters{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px}
.custom-range{display:none;gap:10px;flex-wrap:wrap;align-items:end;margin-bottom:16px;padding:12px 14px;border:1px solid var(--line);border-radius:14px;background:rgba(255,255,255,.025)}
.custom-range.open{display:flex}
.custom-range label{display:flex;flex-direction:column;gap:6px;font-size:.75rem;color:var(--muted);margin:0}
.custom-range input[type=date]{padding:10px 12px;border-radius:10px;border:1px solid var(--line);background:#0a1322;color:var(--text);font:inherit;min-width:160px}
.custom-range .btn{padding:10px 14px}
.chip{
  border:1px solid var(--line);background:rgba(255,255,255,.03);color:var(--muted);padding:9px 14px;
  border-radius:999px;font-size:.82rem;font-weight:600;cursor:pointer;transition:transform .15s ease, background .2s ease, color .2s ease, border-color .2s ease
}
.chip:hover{transform:translateY(-1px);color:var(--text)}
.chip.active{background:linear-gradient(135deg,rgba(61,214,255,.22),rgba(123,108,255,.2));border-color:rgba(61,214,255,.45);color:#fff;box-shadow:0 0 0 1px rgba(61,214,255,.15)}
.grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px;margin-bottom:14px}
@media(max-width:1100px){.grid{grid-template-columns:repeat(3,1fr)}}
@media(max-width:700px){.grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:480px){.grid{grid-template-columns:1fr}}
.card{
  background:linear-gradient(180deg,rgba(21,34,56,.92),rgba(16,26,43,.92));
  border:1px solid var(--line);border-radius:var(--radius);padding:15px;position:relative;overflow:hidden;
  box-shadow:0 12px 40px rgba(0,0,0,.22);animation:rise .55s ease both
}
.card::before{
  content:"";position:absolute;inset:0 auto auto 0;width:120px;height:120px;transform:translate(-40%,-40%);
  background:radial-gradient(circle,rgba(61,214,255,.18),transparent 70%);pointer-events:none
}
.card h3{margin:0 0 8px;font-size:.7rem;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);font-weight:700}
.metric{font-size:1.65rem;font-weight:700;letter-spacing:-.03em;line-height:1.05}
.metric small{font-size:.85rem;color:var(--muted);font-weight:500}
.hint{margin-top:7px;color:var(--muted);font-size:.8rem}
.cols{display:grid;grid-template-columns:1.4fr .85fr;gap:12px;margin-bottom:14px}
@media(max-width:980px){.cols{grid-template-columns:1fr}}
.section-title{margin:0 0 2px;font-size:1.05rem;font-weight:700}
.section-sub{margin:0 0 14px;color:var(--muted);font-size:.84rem}
.chart{height:120px;display:flex;align-items:flex-end;gap:4px;padding:8px 2px 0}
.chart .bar-col{flex:1;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;gap:4px;min-width:0}
.chart .bar-col i{display:block;width:100%;border-radius:6px 6px 2px 2px;background:linear-gradient(180deg,var(--cyan),var(--violet));opacity:.9;transform-origin:bottom;animation:grow .7s ease both}
.chart .bar-col span{font-size:.62rem;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%}
.rank-list{display:grid;gap:9px}
.rank-item{
  display:grid;grid-template-columns:40px 56px 1fr auto;gap:10px;align-items:center;padding:10px;
  border-radius:14px;background:rgba(255,255,255,.025);border:1px solid var(--line);transition:transform .15s ease, background .2s ease
}
.rank-item:hover{transform:translateY(-1px);background:rgba(255,255,255,.045)}
.rank-pos{width:40px;height:40px;border-radius:12px;display:grid;place-items:center;font-weight:800;background:linear-gradient(135deg,var(--cyan),var(--violet));color:#071018}
.rank-pos.s{background:linear-gradient(135deg,#d7e3f5,#8ea0bc);color:#172033}
.rank-pos.b{background:linear-gradient(135deg,#efc08a,#b87a3d);color:#1a1208}
.rank-img{width:56px;height:56px;border-radius:12px;object-fit:cover;background:#0a1322;border:1px solid var(--line)}
.rank-name{font-weight:650;font-size:.9rem;line-height:1.25}
.rank-meta{color:var(--muted);font-size:.76rem;margin-top:2px}
.bar{height:6px;border-radius:99px;background:#0a1322;overflow:hidden;margin-top:7px}
.bar>i{display:block;height:100%;background:linear-gradient(90deg,var(--cyan),var(--yellow));animation:growX .7s ease both}
.route-box{display:grid;gap:8px}
.route-row{display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;align-items:center;padding:11px 12px;border-radius:12px;background:rgba(255,255,255,.025);border:1px solid var(--line)}
.tag{display:inline-flex;padding:3px 8px;border-radius:999px;font-size:.7rem;font-weight:700}
.tag.ok{background:rgba(34,211,166,.14);color:#8dffe0}
.tag.bad{background:rgba(255,93,122,.14);color:#ffb3c0}
.tag.store{background:rgba(61,214,255,.14);color:#b8f0ff}
.tag.map{background:rgba(255,216,77,.14);color:#ffe7a0}
.store-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px;margin-bottom:14px}
table{width:100%;border-collapse:collapse;font-size:.84rem}
th,td{text-align:left;padding:11px 8px;border-bottom:1px solid var(--line);vertical-align:middle}
th{color:var(--muted);font-size:.7rem;text-transform:uppercase;letter-spacing:.05em}
.prod-cell{display:flex;align-items:center;gap:10px;min-width:210px}
.prod-cell img{width:40px;height:40px;border-radius:10px;object-fit:cover;background:#0a1322;border:1px solid var(--line)}
.mono{font-family:var(--mono);font-size:.74rem;color:var(--muted)}
.loading{color:var(--muted);padding:48px 16px;text-align:center}
.skel{height:88px;border-radius:16px;background:linear-gradient(90deg,#101a2b,#18243a,#101a2b);background-size:200% 100%;animation:shimmer 1.2s linear infinite;margin-bottom:12px}
@keyframes rise{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}
@keyframes grow{from{transform:scaleY(0)}to{transform:scaleY(1)}}
@keyframes growX{from{width:0!important}}
@keyframes shimmer{0%{background-position:200% 0}100%{background-position:-200% 0}}
.card:nth-child(1){animation-delay:.02s}.card:nth-child(2){animation-delay:.05s}.card:nth-child(3){animation-delay:.08s}.card:nth-child(4){animation-delay:.11s}.card:nth-child(5){animation-delay:.14s}
</style>
</head>
<body>
<?php if (!$logged): ?>
<div class="login-wrap">
  <form class="login-card" method="post" autocomplete="current-password">
    <div class="ey">Secure Gateway</div>
    <h1>ML Ruleta Admin</h1>
    <p>Ventas, ranking de tu tienda y salud del checkout</p>
    <?php if ($error): ?><div class="err"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <label for="user">Usuario</label>
    <input id="user" name="user" required autofocus>
    <label for="password">Contraseña</label>
    <input id="password" name="password" type="password" required>
    <button type="submit" style="width:100%">Acceder</button>
  </form>
</div>
<?php else: ?>
<div class="shell">
  <div class="top">
    <div class="brand">
      <h1>Operations Dashboard</h1>
      <div class="sub" id="genAt">Preparando datos…</div>
    </div>
    <div class="top-actions">
      <span class="pill">● live</span>
      <button class="btn-ghost btn" type="button" id="btnRefresh">Refresh</button>
      <a class="btn-ghost btn" href="/admin/?logout=1">Salir</a>
    </div>
  </div>
  <div class="filters" id="filters">
    <button type="button" class="chip" data-range="today">Hoy</button>
    <button type="button" class="chip" data-range="yesterday">Ayer</button>
    <button type="button" class="chip active" data-range="7d">7 días</button>
    <button type="button" class="chip" data-range="30d">30 días</button>
    <button type="button" class="chip" data-range="90d">90 días</button>
    <button type="button" class="chip" data-range="custom" id="chipCustom">Personalizado</button>
  </div>
  <div class="custom-range" id="customRange">
    <label>Desde <input type="date" id="dateFrom"></label>
    <label>Hasta <input type="date" id="dateTo"></label>
    <button type="button" class="btn" id="btnApplyRange">Aplicar</button>
    <span class="hint" id="rangeHint">Máximo 90 días</span>
  </div>
  <div id="app"><div class="skel"></div><div class="skel"></div><div class="skel"></div></div>
</div>
<script>
(function(){
  var root=document.getElementById('app');
  var genAt=document.getElementById('genAt');
  var range='7d';
  var dateFrom='';
  var dateTo='';
  var fromEl=document.getElementById('dateFrom');
  var toEl=document.getElementById('dateTo');
  var customBox=document.getElementById('customRange');
  var rangeHint=document.getElementById('rangeHint');
  function pad(n){return String(n).padStart(2,'0')}
  function isoLocal(d){return d.getFullYear()+'-'+pad(d.getMonth()+1)+'-'+pad(d.getDate())}
  function initDates(){
    var now=new Date();
    var max=isoLocal(now);
    var minD=new Date(now.getTime()-89*86400000);
    var min=isoLocal(minD);
    fromEl.max=max; toEl.max=max; fromEl.min=min; toEl.min=min;
    if(!toEl.value) toEl.value=max;
    if(!fromEl.value){
      var f=new Date(now.getTime()-6*86400000);
      fromEl.value=isoLocal(f);
    }
  }
  initDates();
  function money(n,cur){cur=cur||'MXN';try{return new Intl.NumberFormat('es-MX',{style:'currency',currency:cur}).format(Number(n||0))}catch(e){return '$'+Number(n||0).toFixed(2)}}
  function esc(s){return String(s==null?'':s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;')}
  function posClass(i){return i===1?' s':(i===2?' b':'')}
  function shortDay(d){var p=String(d).slice(5);return p}
  function render(d){
    var s=d.summary||{}, top=d.top_products||[], maxTop=top.length?top[0].qty:1;
    var stores=d.stores||[], orders=d.orders||[], routing=d.routing||{}, series=d.series||[];
    genAt.textContent=esc(d.range_label||'')+' · '+esc(d.range_start)+' → '+esc(d.range_end)+' ('+(d.range_days||0)+'d) · match '+(s.mapped_orders||0)+'/'+(s.paid_orders||0)+' · '+esc(d.generated_at||''); if(d.range_note){rangeHint.textContent=d.range_note} else {rangeHint.textContent='Máximo 90 días'};

    var maxSeries=1; series.forEach(function(x){ if(x.orders>maxSeries) maxSeries=x.orders; });
    var chart=series.map(function(x,idx){
      var h=Math.max(4, Math.round((x.orders/maxSeries)*100));
      var showLabel=series.length<=14 || idx%Math.ceil(series.length/10)===0 || idx===series.length-1;
      return '<div class="bar-col" title="'+esc(x.day)+': '+x.orders+' ventas"><i style="height:'+h+'%;animation-delay:'+(idx*0.015)+'s"></i>'+(showLabel?'<span>'+esc(shortDay(x.day))+'</span>':'<span>&nbsp;</span>')+'</div>';
    }).join('');

    var storeCards=stores.map(function(st){
      return '<div class="card"><h3>'+esc(st.store)+'</h3><div class="metric" style="font-size:1.3rem">'+(st.ok?st.orders:'—')+'</div><div class="hint">'+(st.ok?money(st.revenue):esc(st.error||'error'))+'<br><span class="mono">'+esc(st.shop||'')+'</span></div></div>';
    }).join('');

    var rankHtml=top.map(function(p,i){
      var pct=Math.max(8,Math.round((p.qty/maxTop)*100));
      var img=p.image?'<img class="rank-img" src="'+esc(p.image)+'" alt="">':'<div class="rank-img"></div>';
      return '<div class="rank-item"><div class="rank-pos'+posClass(i)+'">'+(i+1)+'</div>'+img+
        '<div><div class="rank-name">'+esc(p.name)+'</div><div class="rank-meta">/'+esc(p.slug)+' · '+money(p.price)+(p.agotado?' · AGOTADO':'')+'</div><div class="bar"><i style="width:'+pct+'%"></i></div></div>'+
        '<div style="text-align:right"><strong style="font-size:1.05rem">'+p.qty+'</strong><div class="hint">ventas<br>'+money(p.revenue)+'</div></div></div>';
    }).join('')||'<p class="hint">Sin ventas en este período.</p>';

    var orderRows=orders.slice(0,60).map(function(o){
      var img=o.product_image?'<img src="'+esc(o.product_image)+'" alt="">':'<div style="width:40px;height:40px;border-radius:10px;background:#0a1322;border:1px solid var(--line)"></div>';
      var prod='<div class="prod-cell">'+img+'<div><div>'+esc(o.product||'—')+'</div>'+(o.product_slug?'<div class="mono">/'+esc(o.product_slug)+'</div>':'')+'</div></div>';
      return '<tr><td><span class="tag store">'+esc(o.store)+'</span><div class="mono">'+esc(o.name)+'</div></td><td>'+esc(o.created_at)+'</td><td>'+prod+'</td><td>'+money(o.total,o.currency)+'</td><td><span class="tag '+(o.mapped?'ok':'bad')+'">'+(o.mapped?'tienda':'sin match')+'</span></td></tr>';
    }).join('')||'<tr><td colspan="5" class="hint">Sin pedidos en el filtro.</td></tr>';

    root.innerHTML=
      '<div class="grid">'+
        '<div class="card"><h3>Ventas pagadas</h3><div class="metric">'+(s.paid_orders||0)+'</div><div class="hint">en el período</div></div>'+
        '<div class="card"><h3>Ingresos</h3><div class="metric">'+money(s.revenue)+'</div><div class="hint">gross Shopify paid</div></div>'+
        '<div class="card"><h3>Ticket medio</h3><div class="metric">'+money(s.aov)+'</div><div class="hint">AOV del filtro</div></div>'+
        '<div class="card"><h3>Visitas funil</h3><div class="metric">'+(s.visits_period||0)+'</div><div class="hint">hoy: '+(s.visits_today||0)+' · online: '+(s.online_now||0)+'</div></div>'+
        '<div class="card"><h3>Match tienda</h3><div class="metric">'+(s.map_rate||0)+'<small>%</small></div><div class="hint">'+(s.mapped_orders||0)+' mapeadas · '+(s.unmapped_orders||0)+' sin match</div></div>'+
      '</div>'+
      '<div class="card" style="margin-bottom:14px"><h2 class="section-title">Curva de ventas</h2><p class="section-sub">Pedidos pagos por día (producto de tu tienda)</p><div class="chart">'+chart+'</div></div>'+
      '<div class="store-grid">'+storeCards+'</div>'+
      '<div class="cols">'+
        '<div class="card"><h2 class="section-title">Top productos de tu tienda</h2><p class="section-sub">Más vendidos → menos vendidos · catálogo de tu tienda</p><div class="rank-list">'+rankHtml+'</div></div>'+
        '<div class="card"><h2 class="section-title">Checkout health</h2><p class="section-sub">Redirección y privacidad</p><div class="route-box">'+
          '<div class="route-row"><span>Modo</span><strong>'+esc(routing.mode||'')+'</strong></div>'+
          '<div class="route-row"><span>go-shop</span><span class="tag '+(routing.go_shop_file?'ok':'bad')+'">'+(routing.go_shop_file?'OK':'FALTA')+'</span></div>'+
          '<div class="route-row"><span>rotate</span><span class="tag '+(routing.rotate_file?'ok':'bad')+'">'+(routing.rotate_file?'OK':'FALTA')+'</span></div>'+
          '<div class="route-row"><span>Shopify ve dominio</span><span class="tag ok">NO</span></div>'+
          '<div class="route-row"><span>Animafy hoy</span><strong>'+(routing.animafy_used_today||0)+'/1</strong></div>'+
          '<p class="hint">'+esc(routing.note||'')+'</p></div></div>'+
      '</div>'+
      '<div class="card"><h2 class="section-title">Ledger de pedidos</h2><p class="section-sub">Producto mostrado = item de tu vitrine</p><div style="overflow:auto"><table><thead><tr><th>Pedido</th><th>Fecha</th><th>Producto tienda</th><th>Total</th><th>Match</th></tr></thead><tbody>'+orderRows+'</tbody></table></div></div>';
  }
  function load(){
    root.innerHTML='<div class="skel"></div><div class="skel"></div><div class="skel"></div>';
    var url='/admin/dashboard-data.php?range='+encodeURIComponent(range);
    if(range==='custom'){
      url+='&from='+encodeURIComponent(dateFrom||fromEl.value)+'&to='+encodeURIComponent(dateTo||toEl.value);
    }
    fetch(url,{cache:'no-store',credentials:'same-origin'})
      .then(function(r){if(!r.ok)throw new Error('HTTP '+r.status);return r.json()})
      .then(function(d){
        if(!d.ok)throw new Error(d.error||d.message||'error');
        if(d.range_start) fromEl.value=d.range_start;
        if(d.range_end) toEl.value=d.range_end;
        render(d);
      })
      .catch(function(e){root.innerHTML='<div class="card err">Fallo al cargar: '+esc(e.message)+'</div>'});
  }
  function setActiveChip(r){
    document.querySelectorAll('#filters .chip').forEach(function(b){
      b.classList.toggle('active', b.getAttribute('data-range')===r);
    });
    customBox.classList.toggle('open', r==='custom');
  }
  document.querySelectorAll('#filters .chip').forEach(function(btn){
    btn.addEventListener('click',function(){
      range=btn.getAttribute('data-range')||'7d';
      setActiveChip(range);
      if(range==='custom'){
        initDates();
        return;
      }
      load();
    });
  });
  document.getElementById('btnApplyRange').addEventListener('click',function(){
    var f=fromEl.value, to=toEl.value;
    if(!f||!to){ rangeHint.textContent='Selecciona ambas fechas'; return; }
    var fd=new Date(f+'T00:00:00'), td=new Date(to+'T00:00:00');
    if(fd>td){ var x=f; f=to; to=x; fromEl.value=f; toEl.value=to; }
    var days=Math.floor((new Date(to+'T00:00:00')-new Date(f+'T00:00:00'))/86400000)+1;
    if(days>90){ rangeHint.textContent='Máximo 90 días. Ajusta el rango.'; return; }
    dateFrom=f; dateTo=to; range='custom'; setActiveChip('custom'); load();
  });
  document.getElementById('btnRefresh').addEventListener('click',load);
  load();
  setInterval(load,90000);
})();
</script>
<?php endif; ?>
</body>
</html>
