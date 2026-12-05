<?php
// Certificado de finalización con el nombre de la alumna. Se abre en el
// navegador y se guarda como PDF con el botón (o Imprimir → Guardar como PDF).
declare(strict_types=1);
require dirname(__DIR__) . '/api/lib.php';

$orden = orden_por_token((string) ($_GET['t'] ?? ''));
if (!$orden) {
    http_response_code(404);
    exit('Link no válido. Si compraste el curso, usá el link de tu email.');
}
$c = cursos()[$orden['curso']];
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title>Certificado · <?= h($orden['nombre']) ?></title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Michroma&family=Manrope:wght@400;600;700&display=swap">
<style>
@page{size:A4 landscape;margin:0}
*{box-sizing:border-box;-webkit-print-color-adjust:exact;print-color-adjust:exact}
body{margin:0;background:#1a1720;font-family:Manrope,Arial,sans-serif;color:#F1F0F4;display:flex;flex-direction:column;align-items:center;gap:20px;padding:24px}
.bar{display:flex;gap:12px;flex-wrap:wrap;justify-content:center}
.bar button{font:700 15px Manrope,Arial,sans-serif;padding:14px 24px;border-radius:100px;border:0;cursor:pointer;color:#fff;background:radial-gradient(circle at 25% 20%,#e7b8ff 0%,#b026ff 45%,#5b00a0 100%);box-shadow:0 0 24px rgba(176,38,255,.5)}
.hoja{width:297mm;height:210mm;max-width:100%;aspect-ratio:297/210;padding:9mm;background:radial-gradient(60% 70% at 100% 0%,rgba(176,38,255,.30),rgba(176,38,255,0) 65%),radial-gradient(50% 60% at 0% 100%,rgba(176,38,255,.18),rgba(176,38,255,0) 70%),#0A090D}
.marco{height:100%;border:1.5px solid rgba(214,139,255,.55);border-radius:5mm;padding:12mm 16mm;display:flex;flex-direction:column;justify-content:space-between}
.top{display:flex;justify-content:space-between;align-items:flex-start}
.marca{display:flex;align-items:center;gap:5mm}
.marca img{height:15mm;width:auto}
.mono{font-family:Michroma,Arial,sans-serif;letter-spacing:.4em;margin:0}
.centro{text-align:center;display:flex;flex-direction:column;align-items:center;gap:4mm}
.nombre{font-family:Michroma,Arial,sans-serif;font-weight:400;font-size:11mm;line-height:1.25;margin:0;letter-spacing:.03em}
.linea{width:90mm;height:.5mm;background:linear-gradient(90deg,rgba(176,38,255,0),#B026FF,rgba(176,38,255,0))}
.curso{font-family:Michroma,Arial,sans-serif;font-size:6mm;margin:0}
.pie{display:flex;justify-content:space-between;align-items:flex-end}
.firma{width:65mm;display:flex;flex-direction:column;gap:1.5mm}
.firma p{margin:0}
.firma .l{height:.3mm;background:rgba(241,240,244,.35)}
.firma .k{font-size:3mm;letter-spacing:.14em;color:#8E8A9C}
@media print{body{background:none;padding:0}.bar{display:none}.hoja{max-width:none}}
@media (max-width:700px){.hoja{transform-origin:top center}}
</style>
</head>
<body>
<div class="bar"><button type="button" onclick="window.print()">Guardar como PDF</button></div>
<div class="hoja">
  <div class="marco">
    <div class="top">
      <div class="marca">
        <img src="<?= h(url('media/logo_s.png')) ?>" alt="">
        <div>
          <p class="mono" style="font-size:6.5mm">SNAKESKIN</p>
          <p class="mono" style="font-size:2.6mm;color:#C4C1CF;margin-top:1.5mm">LASH STUDIO · MENDOZA</p>
        </div>
      </div>
      <p class="mono" style="font-size:3mm;letter-spacing:.24em;color:#D68BFF">SNAKESKIN ONLINE</p>
    </div>
    <div class="centro">
      <p class="mono" style="font-size:3.6mm;letter-spacing:.3em;color:#D68BFF">CERTIFICADO DE FINALIZACIÓN</p>
      <p style="margin:0;font-size:4.5mm;color:#C4C1CF">Se certifica que</p>
      <h1 class="nombre"><?= h($orden['nombre']) ?></h1>
      <div class="linea"></div>
      <p style="margin:0;font-size:4.5mm;color:#E4E2EA">completó el mini curso online</p>
      <p class="curso"><?= h($c['titulo']) ?></p>
      <p style="margin:0;max-width:170mm;font-size:3.8mm;line-height:1.55;color:#C4C1CF"><?= h($c['temario']) ?></p>
    </div>
    <div class="pie">
      <div class="firma"><p style="font-size:4mm"><?= h(fecha_es((string) $orden['pagado'])) ?></p><div class="l"></div><p class="k">FECHA</p></div>
      <svg viewBox="0 0 120 120" width="96" height="96" aria-hidden="true"><circle cx="60" cy="60" r="56" fill="none" stroke="#D68BFF" stroke-width="1.5"/><circle cx="60" cy="60" r="47" fill="rgba(176,38,255,.14)" stroke="#B026FF"/><text x="60" y="70" text-anchor="middle" font-family="Michroma, Arial, sans-serif" font-size="30" fill="#F1F0F4">S</text></svg>
      <div class="firma" style="align-items:flex-end;text-align:right"><p style="font-size:4mm">Flor · SnakeSkin Lash Studio</p><div class="l" style="width:100%"></div><p class="k">INSTRUCTORA</p></div>
    </div>
  </div>
</div>
</body>
</html>
