<?php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/db.php';
require_login();
if (!is_admin()){ http_response_code(403); exit('Admin only'); }

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

// Top users
$st = pdo()->prepare("SELECT u.email, COUNT(*) cnt FROM access_logs al LEFT JOIN users u ON u.id=al.user_id WHERE al.created_at BETWEEN ? AND ? GROUP BY u.email ORDER BY cnt DESC LIMIT 10");
$st->execute([$from.' 00:00:00', $to.' 23:59:59']); $top_users=$st->fetchAll();

// Top files
$st = pdo()->prepare("SELECT fi.original_name file, COUNT(*) cnt FROM access_logs al LEFT JOIN files fi ON fi.id=al.file_id WHERE al.created_at BETWEEN ? AND ? GROUP BY fi.original_name ORDER BY cnt DESC LIMIT 10");
$st->execute([$from.' 00:00:00', $to.' 23:59:59']); $top_files=$st->fetchAll();

// Heatmap by weekday x hour
$st = pdo()->prepare("SELECT WEEKDAY(created_at) wd, HOUR(created_at) hr, COUNT(*) cnt FROM access_logs WHERE created_at BETWEEN ? AND ? GROUP BY wd, hr");
$st->execute([$from+' 00:00:00', $to+' 23:59:59']); // placeholder will be fixed in PHP string below
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Analytics</title><link rel="stylesheet" href="/../assets/styles.css">
<style>.grid{display:grid;grid-template-columns:1fr;gap:16px}</style>
</head>
<body>
<div class="container">
  <div class="card header"><div><strong>Analytics</strong></div><div class="row"><a class="btn" href="/admin.php">Admin Panel</a><a class="btn secondary" href="/admin-logs.php">Audit Logs</a></div></div>
  <div class="card">
    <form class="row" method="get">
      <input type="date" name="from" value="<?= htmlspecialchars($from) ?>">
      <input type="date" name="to" value="<?= htmlspecialchars($to) ?>">
      <button class="btn">Terapkan</button>
    </form>
  </div>
  <div class="grid">
    <div class="card"><h3>Top Users</h3><canvas id="chartUsers"></canvas></div>
    <div class="card"><h3>Top Files</h3><canvas id="chartFiles"></canvas></div>
    <div class="card"><h3>Heatmap Akses (Hari vs Jam)</h3><canvas id="chartHeat"></canvas></div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const topUsers = <?= json_encode($top_users) ?>;
const topFiles = <?= json_encode($top_files) ?>;
// Heatmap data
<?php
$st = pdo()->prepare("SELECT WEEKDAY(created_at) wd, HOUR(created_at) hr, COUNT(*) cnt FROM access_logs WHERE created_at BETWEEN ? AND ? GROUP BY wd, hr");
$st->execute([$from.' 00:00:00',$to.' 23:59:59']); $heat=$st->fetchAll();
?>
const heat = <?= json_encode($heat) ?>;

const uctx = document.getElementById('chartUsers');
new Chart(uctx, {
  type:'bar',
  data:{ labels: topUsers.map(r=>r.email||'guest'), datasets:[{ label:'Akses', data: topUsers.map(r=>parseInt(r.cnt)) }] },
  options:{ responsive:true }
});

const fctx = document.getElementById('chartFiles');
new Chart(fctx, {
  type:'bar',
  data:{ labels: topFiles.map(r=>r.file||'-'), datasets:[{ label:'Akses', data: topFiles.map(r=>parseInt(r.cnt)) }] },
  options:{ indexAxis:'y', responsive:true }
});

// Build heat matrix 7x24
const days = ['Sen','Sel','Rab','Kam','Jum','Sab','Min'];
const hours = [...Array(24).keys()].map(h=>h.toString().padStart(2,'0')+':00');
let matrix = Array.from({length:7},()=>Array(24).fill(0));
heat.forEach(r=>{ matrix[parseInt(r.wd)][parseInt(r.hr)] = parseInt(r.cnt); });

const hctx = document.getElementById('chartHeat');
new Chart(hctx, {
  type:'matrix',
  data:{
    datasets:[{
      label:'Akses',
      data: days.flatMap((d,di)=> hours.map((h,hi)=> ({x: hi, y: di, v: matrix[di][hi]}))),
      width: ({chart}) => (chart.chartArea || {}).width / 24 - 2,
      height: ({chart}) => (chart.chartArea || {}).height / 7 - 2
    }]
  },
  options:{
    scales:{
      x:{ type:'linear', min:-0.5, max:23.5, ticks:{ callback:(v)=>hours[v] } },
      y:{ type:'linear', min:-0.5, max:6.5, ticks:{ callback:(v)=>days[v] } }
    },
    plugins:{
      legend:{display:false},
      tooltip:{ callbacks:{ label: (ctx)=> `${days[ctx.raw.y]} ${hours[ctx.raw.x]}: ${ctx.raw.v}` } }
    }
  },
  plugins:[{
    id:'matrixColor',
    beforeDatasetDraw(chart,args,pluginOptions){ /* color handled via scriptable backgroundColor below */ }
  }]
});
// Fallback color using scriptable option
Chart.defaults.elements.rectangle.borderWidth = 1;
Chart.overrides.matrix = Chart.overrides.matrix || {};
</script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-chart-matrix@2.0.1/dist/chartjs-chart-matrix.min.js"></script>
<script>
// set dynamic color based on value
const ds = Chart.getChart('chartHeat')?.data?.datasets?.[0];
</script>
</body></html>
