<?php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/db.php';
require_login(); $u=user();
$id = (int)($_GET['id'] ?? 0);
$file = db_file_by_id($id,$u['id']); if (!$file){ http_response_code(404); exit('Not found'); }
if ($file['mime_type']!=='application/pdf'){ http_response_code(415); exit('Bukan PDF'); }
$url = '/download.php?id='.$file['id'].'&inline=1';
?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>PDF Viewer</title>
<link rel="stylesheet" href="/../assets/styles.css">
<style>
  #toolbar { display:flex; gap:8px; align-items:center; padding:8px; background:#f1f5f9; border-radius:12px; }
  canvas{ width:100%; border:1px solid #e2e8f0; border-radius:12px; }
</style>
</head>
<body>
<div class="container">
  <div class="card">
    <div id="toolbar">
      <button class="btn" id="prev">Prev</button>
      <button class="btn" id="next">Next</button>
      <span class="badge">Page: <span id="page_num">1</span>/<span id="page_count">?</span></span>
      <button class="btn secondary" id="zoom_out">-</button>
      <button class="btn" id="zoom_in">+</button>
      <a class="btn secondary" href="<?= htmlspecialchars($url) ?>" target="_blank">Open Raw</a>
    </div>
    <div style="margin-top:10px"><canvas id="the-canvas"></canvas></div>
  </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>
const url = <?= json_encode($url) ?>;
let pdfDoc=null, pageNum=1, scale=1.2, canvas=document.getElementById('the-canvas'), ctx=canvas.getContext('2d');

pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

function renderPage(num){
  pdfDoc.getPage(num).then(function(page){
    const viewport = page.getViewport({scale: scale});
    canvas.height = viewport.height;
    canvas.width = viewport.width;
    const renderContext = { canvasContext: ctx, viewport: viewport };
    page.render(renderContext);
    document.getElementById('page_num').textContent = num;
    document.getElementById('page_count').textContent = pdfDoc.numPages;
  });
}

pdfjsLib.getDocument(url).promise.then(function(pdf){
  pdfDoc = pdf; renderPage(pageNum);
});

document.getElementById('prev').onclick = ()=>{ if (pageNum<=1) return; pageNum--; renderPage(pageNum); };
document.getElementById('next').onclick = ()=>{ if (pageNum>=pdfDoc.numPages) return; pageNum++; renderPage(pageNum); };
document.getElementById('zoom_in').onclick = ()=>{ scale = Math.min(scale+0.2, 3.0); renderPage(pageNum); };
document.getElementById('zoom_out').onclick = ()=>{ scale = Math.max(scale-0.2, 0.4); renderPage(pageNum); };
</script>
</body>
</html>
