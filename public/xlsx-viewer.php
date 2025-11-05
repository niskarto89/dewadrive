<?php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/db.php';
require_login(); $u=user();
$id = (int)($_GET['id'] ?? 0);
$file = db_file_by_id($id,$u['id']); if (!$file){
  // allow if shared
  $st = pdo()->prepare("SELECT f.* FROM files fi JOIN folders f ON f.id=fi.folder_id WHERE fi.id=?");
  $st->execute([$id]); $fo=$st->fetch();
  if ($fo && db_folder_is_shared_with($fo['id'],$u['id'])){
    $st = pdo()->prepare("SELECT * FROM files WHERE id=?"); $st->execute([$id]); $file=$st->fetch();
  }
}
if (!$file){ http_response_code(404); exit('Not found'); }
if (!in_array($file['mime_type'], ['application/vnd.ms-excel','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])){
  http_response_code(415); exit('Bukan file Excel');
}
$url = '/download.php?id='.$file['id'].'&inline=1';
?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Spreadsheet Viewer</title>
<link rel="stylesheet" href="/../assets/styles.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/handsontable@14.4.0/dist/handsontable.min.css">
<style>#sheet { height: 75vh; overflow: hidden; }</style>
</head>
<body>
<div class="container">
  <div class="card header">
    <div><strong>Spreadsheet Viewer:</strong> <?= htmlspecialchars($file['original_name']) ?></div>
    <div class="row">
      <a class="btn secondary" href="<?= htmlspecialchars($url) ?>" target="_blank">Open Raw</a>
      <a class="btn" href="/view.php?id=<?= $file['id'] ?>">Kembali</a>
    </div>
  </div>
  <div class="card">
    <div class="row" style="gap:8px">
      <select id="sheetnames"></select>
      <button class="btn" id="downloadCsv">Download CSV</button>
    </div>
    <div id="sheet" style="margin-top:10px"></div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/handsontable@14.4.0/dist/handsontable.full.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
<script>
const fileUrl = <?= json_encode($url) ?>;
let workbook, hot;
const container = document.getElementById('sheet');
const select = document.getElementById('sheetnames');

fetch(fileUrl).then(r=>r.arrayBuffer()).then(ab=>{
  const data = new Uint8Array(ab);
  workbook = XLSX.read(data, {type:'array'});
  select.innerHTML = '';
  workbook.SheetNames.forEach((n,i)=>{
    const opt = document.createElement('option'); opt.value = n; opt.textContent = n;
    select.appendChild(opt);
  });
  loadSheet(workbook.SheetNames[0]);
});

function loadSheet(name){
  const ws = workbook.Sheets[name];
  const json = XLSX.utils.sheet_to_json(ws, {header:1, raw:true, blankrows:true});
  if (hot) { hot.destroy(); }
  hot = new Handsontable(container, {
    data: json,
    rowHeaders: true,
    colHeaders: true,
    licenseKey: 'non-commercial-and-evaluation',
    contextMenu: true,
    manualColumnResize: true,
    manualRowResize: true,
    dropdownMenu: true
  });
}

select.onchange = ()=> loadSheet(select.value);

document.getElementById('downloadCsv').onclick = ()=>{
  const ws = XLSX.utils.aoa_to_sheet(hot.getData());
  const csv = XLSX.utils.sheet_to_csv(ws);
  const blob = new Blob([csv], {type:'text/csv'});
  const a = document.createElement('a'); a.href = URL.createObjectURL(blob);
  a.download = 'export.csv'; a.click(); URL.revokeObjectURL(a.href);
};
</script>
</body>
</html>
