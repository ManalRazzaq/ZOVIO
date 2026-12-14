<?php
// ai-route-planner.php - ZOVIO Live Delivery Dispatch
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/includes/route_estimator.php';

// Zone coordinates are approximate. Adjust them to your real delivery points.
$zones = [
    'SMCHS'             => [24.8600, 67.0555],
    'PECHS'             => [24.8712, 67.0600],
    'Bahadurabad'       => [24.8826, 67.0694],
    'Shahrah-e-Faisal'  => [24.8622, 67.0725],
    'Saddar'            => [24.8565, 67.0280],
    'Clifton'           => [24.8170, 67.0300],
    'DHA Phase 5'       => [24.8015, 67.0500],
    'DHA Phase 6'       => [24.7945, 67.0660],
    'Gulshan-e-Iqbal'   => [24.9180, 67.0971],
    'North Nazimabad'   => [24.9372, 67.0423],
];
$destinations = array_keys($zones);
$requested_goal = trim($_GET['goal'] ?? '');
if ($requested_goal === '') {
    $selected_goal = 'DHA Phase 6';
} elseif (in_array($requested_goal, $destinations, true)) {
    $selected_goal = $requested_goal;
} else {
    $selected_goal = zovioMapDeliveryZone($requested_goal);
}

$selected_items   = max(1, min(20, (int)($_GET['items'] ?? 2)));
$linked_order     = preg_replace('/[^A-Za-z0-9\-_]/', '', trim((string)($_GET['order'] ?? '')));
$linked_order_id  = max(0, (int)($_GET['order_id'] ?? 0));
$auto_dispatch    = !empty($_GET['auto']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ZOVIO · Live Dispatch</title>
  <link rel="icon" type="image/png" href="uploads/dishes/LOGO.png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/dark-mode.css">
  <script src="assets/js/theme-toggle.js"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root { --red:#941a1a; --red-dark:#5f0f0f; --gold:#d4a84f; --bg:#f7f4ef; --card:#fff; --ink:#1a1e21; --muted:#6f757c; --line:#ebe4da; }
    [data-theme="dark"] { --bg:#0f1115; --card:#191c22; --ink:#f1f3f5; --muted:#9aa3ad; --line:#2a2f38; }
    body { font-family:"Inter",sans-serif; background:var(--bg); color:var(--ink); }
    .top { background:linear-gradient(120deg,var(--red-dark),var(--red)); color:#fff; border-bottom:2px solid var(--gold); padding:12px 0; }
    .top a, .top button { color:#fff; border-color:rgba(255,255,255,.35); }
    .brand { letter-spacing:.14em; font-weight:800; }
    .box { background:var(--card); border:1px solid var(--line); border-radius:18px; box-shadow:0 10px 30px rgba(0,0,0,.06); }
    .muted { color:var(--muted); }
    .form-select, .form-control { background-color:var(--card); color:var(--ink); border-color:var(--line); }
    .btn-red { background:var(--red); color:#fff; font-weight:700; border:0; }
    .btn-red:hover { background:var(--red-dark); color:#fff; }
    .btn-soft { border:1px solid var(--line); color:var(--ink); background:transparent; font-weight:600; }
    #map { height:640px; border-radius:18px; z-index:1; }
    [data-theme="dark"] .leaflet-tile { filter:invert(1) hue-rotate(180deg) brightness(.9) contrast(.9); }
    .route-opt { width:100%; text-align:left; background:transparent; color:var(--ink); border:1px solid var(--line); border-radius:12px; padding:10px 12px; margin-bottom:8px; }
    .route-opt.active { border-color:var(--gold); box-shadow:0 0 0 2px var(--gold) inset; }
    .eta { font-size:1.15rem; font-weight:800; white-space:nowrap; }
    .order { border:1px solid var(--line); border-left:5px solid; border-radius:12px; padding:10px 12px; margin-bottom:10px; }
    .progress { height:6px; background:var(--line); }
    .pin { display:flex; align-items:center; justify-content:center; border-radius:50%; background:#fff; border:3px solid var(--red); font-size:18px; box-shadow:0 3px 10px rgba(0,0,0,.35); }
    .leaflet-tooltip.zone { font-weight:700; font-size:11px; }
    @media (max-width:991px) { #map { height:440px; } }
  </style>
</head>
<body>

<nav class="top">
  <div class="container-fluid px-3 px-lg-4 d-flex justify-content-between align-items-center">
    <div>
      <div class="brand h5 mb-0"><i class="bi bi-fire me-1"></i>ZOVIO</div>
      <small class="opacity-75">Live Delivery Dispatch</small>
    </div>
    <div class="d-flex gap-2">
      <button id="themeToggleBtn" class="theme-toggle-btn btn btn-sm rounded-circle border" title="Toggle theme"><i class="bi bi-moon-stars-fill"></i></button>
      <a href="index.php" class="btn btn-sm rounded-pill border px-3"><i class="bi bi-house-door me-1"></i>Menu</a>
    </div>
  </div>
</nav>

<main class="container-fluid px-3 px-lg-4 py-3">
  <div class="row g-3">
    <div class="col-lg-4 col-xl-3">
      <?php if ($linked_order !== ''): ?>
      <div class="box p-3 mb-3" style="border-left:4px solid var(--red);">
        <div class="d-flex justify-content-between align-items-center gap-2">
          <div>
            <div class="small muted">Tracking Order</div>
            <strong style="color:var(--red);">#<?= htmlspecialchars($linked_order) ?></strong>
          </div>
          <?php if ($linked_order_id > 0): ?>
            <a href="order-success.php?id=<?= $linked_order_id ?>" class="btn btn-sm btn-soft rounded-pill px-3">
              <i class="bi bi-arrow-left me-1"></i>Receipt
            </a>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
      <div class="box p-3 mb-3">
        <h6 class="fw-bold mb-3">New Order</h6>
        <label class="small muted" for="goalSelect">Delivery area</label>
        <select id="goalSelect" class="form-select mb-2">
          <?php foreach ($destinations as $dest): ?>
            <option value="<?= htmlspecialchars($dest) ?>" <?= $dest === $selected_goal ? 'selected' : '' ?>>
              <?= $dest === 'SMCHS' ? 'SMCHS (Local Kitchen Zone)' : htmlspecialchars($dest) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <div class="row g-2 mb-3">
          <div class="col-5">
            <label class="small muted" for="itemsInput">Items</label>
            <input id="itemsInput" type="number" min="1" max="20" value="<?= $selected_items ?>" class="form-control">
          </div>
          <div class="col-7">
            <label class="small muted" for="trafficSelect">Traffic</label>
            <select id="trafficSelect" class="form-select">
              <option value="1">Light</option>
              <option value="1.35">Normal</option>
              <option value="1.8">Rush hour</option>
            </select>
          </div>
        </div>
        <div id="routeOptions"></div>
        <button id="dispatchBtn" class="btn btn-red w-100 rounded-pill py-2"><i class="bi bi-send-fill me-1"></i>Dispatch Rider</button>
      </div>

      <div class="box p-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h6 class="fw-bold mb-0">Orders</h6>
          <button id="clearBtn" class="btn btn-sm btn-soft rounded-pill">Clear delivered</button>
        </div>
        <div id="ordersList"><div class="small muted" id="noOrders">No orders yet.</div></div>
      </div>
    </div>

    <div class="col-lg-8 col-xl-9">
      <div class="box p-2 mb-2">
        <div class="d-flex flex-wrap gap-2 align-items-center p-2">
          <span id="status" class="small me-auto">Click a road on the map to block or open it.</span>
          <select id="speedSelect" class="form-select form-select-sm w-auto" aria-label="Simulation speed">
            <option value="0.5">Slow</option>
            <option value="1.5" selected>Normal speed</option>
            <option value="4">Fast</option>
          </select>
          <button id="pauseBtn" class="btn btn-sm btn-soft rounded-pill"><i class="bi bi-pause-fill"></i> Pause</button>
          <button id="randomBlockBtn" class="btn btn-sm btn-red rounded-pill"><i class="bi bi-cone-striped me-1"></i>Sudden road block</button>
          <button id="openAllBtn" class="btn btn-sm btn-soft rounded-pill">Open all roads</button>
        </div>
        <div id="map"></div>
      </div>
      <details class="box p-3 small">
        <summary class="fw-bold">AI search comparison (BFS / DFS / UCS / A*)</summary>
        <div class="table-responsive mt-2">
          <table class="table table-sm mb-0" style="--bs-table-bg:transparent;--bs-table-color:var(--ink)">
            <thead><tr><th>Algorithm</th><th>Route</th><th>Expanded</th><th>km</th><th>Travel min</th></tr></thead>
            <tbody id="algoBody"></tbody>
          </table>
        </div>
      </details>
    </div>
  </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const ZONES = <?= json_encode($zones) ?>;
const KITCHEN = 'SMCHS';
const SPEED_KMH = 30;
const COLORS = ['#2563eb', '#059669', '#d97706', '#7c3aed', '#db2777', '#0891b2'];

// [from, to, congestion factor]
const ROADS = [
  ['SMCHS','PECHS',1.1], ['SMCHS','Shahrah-e-Faisal',1.0], ['SMCHS','Saddar',1.3],
  ['PECHS','Bahadurabad',1.15], ['PECHS','Shahrah-e-Faisal',1.1], ['PECHS','Saddar',1.3],
  ['Bahadurabad','Shahrah-e-Faisal',1.1], ['Bahadurabad','Gulshan-e-Iqbal',1.2],
  ['Bahadurabad','North Nazimabad',1.15], ['Shahrah-e-Faisal','Gulshan-e-Iqbal',1.1],
  ['Gulshan-e-Iqbal','North Nazimabad',1.15], ['Saddar','North Nazimabad',1.3],
  ['Saddar','Clifton',1.15], ['Shahrah-e-Faisal','DHA Phase 5',1.05],
  ['Shahrah-e-Faisal','DHA Phase 6',1.1], ['Clifton','DHA Phase 5',1.0],
  ['Clifton','DHA Phase 6',1.05], ['DHA Phase 5','DHA Phase 6',1.0]
];

const $ = id => document.getElementById(id);
const keyOf = (a, b) => [a, b].sort().join('|');
const traffic = () => Number($('trafficSelect').value);

function haversine(a, b) {
  const r = Math.PI / 180;
  const h = Math.sin((b[0]-a[0])*r/2)**2 + Math.cos(a[0]*r)*Math.cos(b[0]*r)*Math.sin((b[1]-a[1])*r/2)**2;
  return 12742 * Math.asin(Math.sqrt(h));
}

const roads = {};
const neighbours = {};
ROADS.forEach(([a, b, c]) => {
  const k = keyOf(a, b);
  roads[k] = { a, b, congestion: c, blocked: false, km: haversine(ZONES[a], ZONES[b]) * 1.3, pts: [ZONES[a], ZONES[b]] };
  (neighbours[a] = neighbours[a] || []).push(b);
  (neighbours[b] = neighbours[b] || []).push(a);
});

const road = (a, b) => roads[keyOf(a, b)];
const edgeMin = (a, b) => road(a, b).km / SPEED_KMH * 60 * road(a, b).congestion * traffic();
const pathKm = p => p.slice(1).reduce((s, n, i) => s + road(p[i], n).km, 0);
const pathMin = p => p.slice(1).reduce((s, n, i) => s + edgeMin(p[i], n), 0);
const prepMin = items => 8 + Math.max(0, items - 1) * 1.5;
const isBlockedPath = p => p.slice(1).some((n, i) => road(p[i], n).blocked);

/* All open routes between two zones, fastest first */
function allRoutes(from, to) {
  const out = [];
  (function walk(node, seen) {
    if (node === to) { out.push(seen.slice()); return; }
    neighbours[node].forEach(n => {
      if (seen.includes(n) || road(node, n).blocked) return;
      seen.push(n); walk(n, seen); seen.pop();
    });
  })(from, [from]);
  return out.sort((x, y) => pathMin(x) - pathMin(y));
}
const bestRoute = (from, to) => from === to ? [from] : (allRoutes(from, to)[0] || null);

/* ---------- Map ---------- */
const map = L.map('map').setView([24.862, 67.055], 12);
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
  maxZoom: 19, attribution: '&copy; OpenStreetMap contributors | Routing: OSRM'
}).addTo(map);

Object.entries(roads).forEach(([k, r]) => {
  r.line = L.polyline(r.pts, {}).addTo(map);
  r.hit = L.polyline(r.pts, { weight: 16, opacity: 0 }).addTo(map);
  r.hit.on('click', () => setBlocked(k, !r.blocked));
  r.hit.bindTooltip(`${r.a} – ${r.b}`, { sticky: true });
});
const previewLayer = L.polyline([], { color: '#d4a84f', weight: 7, opacity: .95, dashArray: '10 8', interactive: false }).addTo(map);
const cones = L.layerGroup().addTo(map);

const icon = (html, size, color) => L.divIcon({
  className: '', iconSize: [size, size], iconAnchor: [size/2, size/2],
  html: `<div class="pin" style="width:${size}px;height:${size}px;${color ? 'border-color:' + color : ''}">${html}</div>`
});

Object.entries(ZONES).forEach(([name, pos]) => {
  const marker = name === KITCHEN
    ? L.marker(pos, { icon: icon('🍔', 40) })
    : L.circleMarker(pos, { radius: 8, color: '#941a1a', weight: 3, fillColor: '#fff', fillOpacity: 1 });
  marker.addTo(map).bindTooltip(name === KITCHEN ? 'ZOVIO Kitchen' : name,
    { permanent: true, direction: 'bottom', className: 'zone', offset: [0, 8] });
  if (name !== KITCHEN) marker.on('click', () => { $('goalSelect').value = name; newSelection(); });
});

function paintRoads() {
  cones.clearLayers();
  Object.values(roads).forEach(r => {
    r.line.setStyle(r.blocked
      ? { color: '#dc2626', weight: 6, opacity: 1, dashArray: '6 8' }
      : { color: '#64748b', weight: 4, opacity: .45, dashArray: null });
    r.line.setLatLngs(r.pts);
    r.hit.setLatLngs(r.pts);
    if (r.blocked) L.marker(pointAt(r.pts, .5), { icon: icon('🚧', 30, '#dc2626'), interactive: false }).addTo(cones);
  });
}

/* Point at fraction t (0..1) along a polyline */
function pointAt(pts, t) {
  const lens = pts.slice(1).map((p, i) => haversine(pts[i], p));
  let d = Math.max(0, Math.min(1, t)) * lens.reduce((a, b) => a + b, 0);
  for (let i = 0; i < lens.length; i++) {
    if (d <= lens[i] && lens[i] > 0) {
      const f = d / lens[i];
      return [pts[i][0] + (pts[i+1][0]-pts[i][0])*f, pts[i][1] + (pts[i+1][1]-pts[i][1])*f];
    }
    d -= lens[i];
  }
  return pts[pts.length - 1];
}

const roadPoints = (a, b) => road(a, b).a === a ? road(a, b).pts : road(a, b).pts.slice().reverse();
const pathPoints = p => p.slice(1).flatMap((n, i) => roadPoints(p[i], n));

/* Real road shapes and distances from the public OSRM demo server, cached in the browser */
async function loadRealRoads() {
  let cache = {};
  try { cache = JSON.parse(localStorage.getItem('zovio_roads_v1')) || {}; } catch (e) {}
  let failed = 0;
  for (const [k, r] of Object.entries(roads)) {
    const sig = k + JSON.stringify([ZONES[r.a], ZONES[r.b]]);
    if (!cache[sig]) {
      if (failed >= 3) continue;
      try {
        const coords = [r.a, r.b].map(n => ZONES[n][1] + ',' + ZONES[n][0]).join(';');
        const res = await fetch(`https://router.project-osrm.org/route/v1/driving/${coords}?overview=full&geometries=geojson`,
          { signal: AbortSignal.timeout(8000) });
        const route = (await res.json()).routes[0];
        cache[sig] = { km: route.distance / 1000, pts: route.geometry.coordinates.map(c => [c[1], c[0]]) };
        try { localStorage.setItem('zovio_roads_v1', JSON.stringify(cache)); } catch (e) {}
        await new Promise(ok => setTimeout(ok, 1100)); // be gentle with the free server
      } catch (e) { failed++; continue; }
    }
    Object.assign(r, cache[sig]);
    paintRoads(); showOptions();
  }
  if (failed) say('Some real road shapes could not load, so straight lines are used for them.');
}

/* ---------- Route options ---------- */
let options = [], chosen = 0;
const say = msg => { $('status').textContent = msg; };
const items = () => Math.min(20, Math.max(1, parseInt($('itemsInput').value, 10) || 1));

function newSelection() { chosen = 0; showOptions(); }

function showOptions() {
  const goal = $('goalSelect').value;
  const chosenKey = options[chosen] && options[chosen].join();
  options = allRoutes(KITCHEN, goal).slice(0, 3);
  chosen = Math.max(0, options.findIndex(p => p.join() === chosenKey));
  const box = $('routeOptions');
  box.innerHTML = options.length ? '' : '<div class="alert alert-danger small py-2">All roads to this area are blocked.</div>';
  options.forEach((p, i) => {
    const b = document.createElement('button');
    b.type = 'button';
    b.className = 'route-opt' + (i === chosen ? ' active' : '');
    b.innerHTML = `<div class="d-flex justify-content-between align-items-center gap-2">
        <strong class="small">${i === 0 ? '★ Fastest' : 'Alternative ' + i}</strong>
        <span class="eta">${Math.ceil(prepMin(items()) + pathMin(p))} min</span></div>
      <div class="small muted">${pathKm(p).toFixed(1)} km · ${p.slice(1, -1).join(' → ') || 'direct'}</div>`;
    b.onclick = () => { chosen = i; showOptions(); };
    box.appendChild(b);
  });
  previewLayer.setLatLngs(options[chosen] ? pathPoints(options[chosen]) : []);
  $('dispatchBtn').disabled = !options.length;
  showAlgorithms(goal);
}

/* ---------- Orders and simulation ---------- */
const orders = [];
let nextId = 101, paused = false;

function dispatch(orderLabel) {
  if (!options[chosen]) return;
  const color = COLORS[nextId % COLORS.length];
  const label = orderLabel ? '#' + orderLabel : '#' + (nextId++);
  const o = {
    id: label, goal: $('goalSelect').value, color, items: items(),
    prep: prepMin(items()), elapsed: 0, state: 'preparing',
    plan: options[chosen].slice(), leg: null, t: 0, returning: false, note: ''
  };
  o.line = L.polyline([], { color, weight: 6, opacity: .9, interactive: false }).addTo(map);
  o.marker = L.marker(ZONES[KITCHEN], { icon: icon('🛵', 36, color), zIndexOffset: 1000 }).addTo(map);
  o.card = document.createElement('div');
  o.card.className = 'order';
  o.card.style.borderLeftColor = color;
  o.card.innerHTML = `<div class="d-flex justify-content-between gap-2"><strong>${o.id} · ${o.goal}</strong><span class="eta" data-f="eta"></span></div>
    <div class="small fw-semibold" data-f="state"></div><div class="small muted" data-f="route"></div>
    <div class="progress mt-2"><div class="progress-bar" data-f="bar" style="background:${color}"></div></div>`;
  $('noOrders').hidden = true;
  $('ordersList').insertBefore(o.card, $('noOrders').nextSibling);
  orders.push(o);
  drawOrder(o);
  const pts = pathPoints(o.plan);
  if (pts.length >= 2) {
    map.fitBounds(L.latLngBounds(pts), { padding: [50, 50] });
  } else {
    map.setView(ZONES[o.goal] || ZONES[KITCHEN], 14);
  }
}

/* Minutes of riding still needed */
function remainingMin(o) {
  if (o.state === 'delivered') return 0;
  let m = 0;
  if (o.leg) m += edgeMin(...o.leg) * (o.returning ? o.t : 1 - o.t);
  if (!o.plan) return null;
  return m + pathMin(o.plan);
}

/* Called after any road is blocked or opened */
function replan(o) {
  if (o.state === 'delivered') return;
  if (o.leg && !o.returning && road(...o.leg).blocked) {
    o.returning = true; // road ahead closed: go back to the last zone
    o.plan = bestRoute(o.leg[0], o.goal);
    o.note = 'Road blocked, turning back';
    return;
  }
  const from = o.leg ? (o.returning ? o.leg[0] : o.leg[1]) : (o.plan ? o.plan[0] : o.at || KITCHEN);
  if (!o.plan || isBlockedPath(o.plan)) {
    const had = !!o.plan;
    o.plan = bestRoute(from, o.goal);
    if (o.plan && had) o.note = 'Rerouted around road block';
    if (!o.plan) o.at = from;
  }
}

function step(o, dt) {
  if (o.state === 'delivered') return;
  o.elapsed += dt;
  if (o.state === 'preparing') {
    if (o.elapsed < o.prep) return;
    o.state = 'riding';
    dt = o.elapsed - o.prep;
  }
  while (dt > 0) {
    if (!o.leg) {
      if (!o.plan) return; // waiting for a road to open
      if (o.plan.length < 2) { o.state = 'delivered'; o.total = o.elapsed - dt; return; }
      o.leg = [o.plan[0], o.plan[1]];
      o.plan = o.plan.slice(1);
      o.t = 0;
    }
    const full = edgeMin(...o.leg);
    const need = full * (o.returning ? o.t : 1 - o.t);
    const used = Math.min(dt, need);
    o.t += (o.returning ? -used : used) / full;
    dt -= used;
    if (used >= need) {
      o.at = o.returning ? o.leg[0] : o.leg[1];
      o.leg = null; o.returning = false;
      if (o.plan && o.plan.length < 2 && o.at === o.goal) { o.state = 'delivered'; o.total = o.elapsed - dt; return; }
    }
  }
}

function drawOrder(o) {
  const f = name => o.card.querySelector(`[data-f="${name}"]`);
  let pos = ZONES[o.at || KITCHEN], ahead = [];
  if (o.leg) {
    const pts = roadPoints(...o.leg);
    pos = pointAt(pts, o.t);
    if (!o.returning) ahead = [pos, pointAt(pts, (1 + o.t) / 2), ZONES[o.leg[1]]];
    if (o.plan) ahead = ahead.concat(pathPoints(o.plan));
  } else if (o.plan) ahead = pathPoints(o.plan);
  if (o.state === 'delivered') { pos = ZONES[o.goal]; ahead = []; }
  o.marker.setLatLng(pos);
  o.line.setLatLngs(ahead);

  const left = remainingMin(o);
  const total = left === null ? null : Math.max(0, o.prep - o.elapsed) + left;
  f('eta').textContent = o.state === 'delivered' ? '✓' : (total === null ? '—' : Math.ceil(total) + ' min');
  f('state').textContent = o.state === 'delivered' ? `Delivered in ${Math.ceil(o.total)} min`
    : total === null ? 'No open road, rider waiting'
    : o.state === 'preparing' ? 'Preparing in kitchen' : (o.note || 'On the way');
  const stops = o.leg ? [o.returning ? o.leg[0] : o.leg[1], ...(o.plan || []).slice(1)] : (o.plan || []);
  f('route').textContent = o.state === 'delivered' ? `${o.items} item(s)` : stops.join(' → ');
  f('bar').style.width = o.state === 'delivered' ? '100%'
    : total === null ? f('bar').style.width : (o.elapsed / (o.elapsed + total) * 100) + '%';
}

function setBlocked(k, value) {
  const r = roads[k];
  r.blocked = value;
  paintRoads();
  orders.forEach(o => { replan(o); drawOrder(o); });
  showOptions();
  say(`${r.a} – ${r.b} is now ${value ? 'BLOCKED. Routes updated.' : 'open.'}`);
}

/* Block a road that lies ahead of an active rider, or on the previewed route */
function randomBlock() {
  let ahead = [];
  orders.filter(o => o.state !== 'delivered' && o.plan).forEach(o => {
    if (o.leg && !o.returning) ahead.push(keyOf(...o.leg));
    o.plan.slice(1).forEach((n, i) => ahead.push(keyOf(o.plan[i], n)));
  });
  if (!ahead.length && options[chosen]) ahead = options[chosen].slice(1).map((n, i) => keyOf(options[chosen][i], n));
  ahead = ahead.filter(k => !roads[k].blocked);
  if (ahead.length) setBlocked(ahead[Math.floor(Math.random() * ahead.length)], true);
}

let last = null, sinceDraw = 0;
function frame(now) {
  const sec = last === null ? 0 : Math.min((now - last) / 1000, 0.1);
  last = now;
  if (!paused) {
    orders.forEach(o => step(o, sec * Number($('speedSelect').value)));
    sinceDraw += sec;
    if (sinceDraw > 0.05) { orders.forEach(drawOrder); sinceDraw = 0; }
  }
  requestAnimationFrame(frame);
}

/* ---------- Search algorithm comparison ---------- */
function search(type, goal) {
  const h = n => haversine(ZONES[n], ZONES[goal]) / SPEED_KMH * 60 * traffic();
  const frontier = [{ path: [KITCHEN], g: 0 }];
  const done = new Set();
  while (frontier.length) {
    if (type === 'UCS') frontier.sort((a, b) => a.g - b.g);
    if (type === 'A*') frontier.sort((a, b) => a.g + h(a.path.at(-1)) - b.g - h(b.path.at(-1)));
    const cur = type === 'DFS' ? frontier.pop() : frontier.shift();
    const node = cur.path.at(-1);
    if (done.has(node)) continue;
    done.add(node);
    if (node === goal) return { path: cur.path, expanded: done.size };
    neighbours[node].forEach(n => {
      if (!done.has(n) && !road(node, n).blocked) frontier.push({ path: [...cur.path, n], g: cur.g + edgeMin(node, n) });
    });
  }
  return null;
}

function showAlgorithms(goal) {
  $('algoBody').innerHTML = ['BFS', 'DFS', 'UCS', 'A*'].map(type => {
    const r = search(type, goal);
    return r
      ? `<tr><td><b>${type}</b></td><td>${r.path.join(' → ')}</td><td>${r.expanded}</td><td>${pathKm(r.path).toFixed(1)}</td><td>${Math.ceil(pathMin(r.path))}</td></tr>`
      : `<tr><td><b>${type}</b></td><td colspan="4">No open route</td></tr>`;
  }).join('');
}

/* ---------- Events ---------- */
$('goalSelect').onchange = newSelection;
$('itemsInput').oninput = showOptions;
$('trafficSelect').onchange = () => { showOptions(); orders.forEach(drawOrder); };
$('dispatchBtn').onclick = () => dispatch();
$('randomBlockBtn').onclick = randomBlock;
$('openAllBtn').onclick = () => Object.keys(roads).filter(k => roads[k].blocked).forEach(k => setBlocked(k, false));
$('pauseBtn').onclick = () => {
  paused = !paused;
  $('pauseBtn').innerHTML = paused ? '<i class="bi bi-play-fill"></i> Resume' : '<i class="bi bi-pause-fill"></i> Pause';
};
$('clearBtn').onclick = () => {
  for (let i = orders.length - 1; i >= 0; i--) {
    if (orders[i].state !== 'delivered') continue;
    orders[i].card.remove(); orders[i].marker.remove(); orders[i].line.remove();
    orders.splice(i, 1);
  }
  $('noOrders').hidden = orders.length > 0;
};

// Default traffic from Karachi time
const hour = Number(new Intl.DateTimeFormat('en-GB', { hour: '2-digit', hourCycle: 'h23', timeZone: 'Asia/Karachi' }).format(new Date()));
$('trafficSelect').value = (hour >= 8 && hour < 10) || (hour >= 17 && hour < 21) ? '1.8' : (hour >= 23 || hour < 7 ? '1' : '1.35');

paintRoads();
showOptions();
loadRealRoads();
if (<?= $auto_dispatch ? 'true' : 'false' ?>) {
  dispatch(<?= json_encode($linked_order) ?>);
}
requestAnimationFrame(frame);
</script>
</body>
</html>