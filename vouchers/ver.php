<?php
// El voucher de regalo: se ve en el celu, se imprime o se guarda en PDF.
declare(strict_types=1);
require dirname(__DIR__) . '/api/lib.php';
header('X-Robots-Tag: noindex');
$v = voucher_por_token((string) ($_GET['t'] ?? ''));
if (!$v) { http_response_code(404); exit('Voucher no encontrado.'); }
$s = servicios_voucher()[$v['servicio']] ?? ['titulo' => $v['servicio']];
$vencido = $v['estado'] === 'pagado' && $v['vence'] < date('Y-m-d');
$logo = url('media/logo_s.png');
?><!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>Voucher para <?= h($v['para']) ?> · SnakeSkin</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Michroma&family=Manrope:wght@400;600;700&display=swap">
<style>
@page{size:A4 landscape;margin:0}
*{box-sizing:border-box}
body{margin:0;background:#050407;color:#F1F0F4;font-family:Manrope,Arial,sans-serif;padding:24px;min-height:100vh;display:flex;flex-direction:column;align-items:center;gap:22px}
.v{width:100%;max-width:1000px;aspect-ratio:1.6;position:relative;overflow:hidden;border-radius:28px;padding:5% 6%;display:grid;grid-template-columns:1.25fr 1fr;gap:5%;
 background:radial-gradient(60% 70% at 100% 0%,rgba(176,38,255,.45),transparent 70%),radial-gradient(50% 60% at 0% 100%,rgba(176,38,255,.25),transparent 70%),#0A090D;
 border:2px solid rgba(214,139,255,.45);box-shadow:0 0 80px rgba(176,38,255,.3),inset 0 0 0 1px rgba(255,255,255,.06)}
.v::before{content:"";position:absolute;inset:0;background-image:radial-gradient(ellipse 18px 28px at 50% 0%,rgba(255,255,255,.07),transparent 70%);background-size:36px 30px;opacity:.6;pointer-events:none}
.v>*{position:relative}
.tag{font-family:Michroma,Arial;font-size:clamp(9px,1.3vw,13px);letter-spacing:.35em;color:#D68BFF;margin:0}
h1{font-family:Michroma,Arial;font-weight:400;font-size:clamp(22px,4.2vw,46px);line-height:1.1;margin:.4em 0 .35em;
 background:linear-gradient(100deg,#fff,#d9d3e6 40%,#8b829e 50%,#fff 60%);-webkit-background-clip:text;background-clip:text;color:transparent}
.serv{font-family:Michroma,Arial;font-size:clamp(14px,2.2vw,24px);color:#fff;margin:0 0 .8em}
.ppl{font-size:clamp(13px,1.8vw,19px);line-height:1.6;color:#E4E2EA;margin:0}
.ppl b{color:#fff}
.msg{font-style:italic;color:#C4C1CF;font-size:clamp(12px,1.6vw,17px);line-height:1.5;margin:.8em 0 0;border-left:2px solid #b026ff;padding-left:12px}
.right{display:flex;flex-direction:column;justify-content:space-between;align-items:flex-end;text-align:right}
.logo{width:clamp(60px,10vw,110px)}
.code{font-family:Michroma,Arial;font-size:clamp(16px,2.6vw,28px);letter-spacing:.15em;color:#fff;padding:.5em .9em;border-radius:14px;border:1.5px dashed rgba(214,139,255,.7);background:rgba(176,38,255,.12)}
.vence{font-size:clamp(11px,1.4vw,15px);color:#C4C1CF;margin:.6em 0 0}
.how{width:100%;max-width:1000px;background:#141219;border:1px solid rgba(214,139,255,.3);border-radius:22px;padding:22px 26px}
.how h2{font-family:Michroma,Arial;font-weight:400;font-size:18px;margin:0 0 12px}
.btns{display:flex;gap:12px;flex-wrap:wrap;width:100%;max-width:1000px}
.btns a,.btns button{flex:1;min-width:220px;text-align:center;padding:16px 22px;border-radius:100px;font:700 15px Manrope,Arial;cursor:pointer;text-decoration:none;color:#fff;border:0;background:radial-gradient(circle at 25% 20%,#e7b8ff 0%,#b026ff 45%,#5b00a0 100%)}
.btns .alt{background:none;border:1px solid rgba(214,139,255,.6)}
.estado{max-width:1000px;width:100%;padding:12px 18px;border-radius:14px;background:#3a1420;color:#ffb3c0}
@media (max-width:640px){.v{grid-template-columns:1fr;aspect-ratio:auto;gap:22px}.right{align-items:flex-start;text-align:left;gap:16px}}
@media print{body{background:#0A090D;padding:0;display:block;-webkit-print-color-adjust:exact;print-color-adjust:exact}.btns,.estado{display:none}.v{max-width:none;width:297mm;height:auto;border-radius:0;aspect-ratio:auto;min-height:150mm}.how{max-width:none;border-radius:0;width:297mm}}
</style></head><body>
<?php if ($v['estado'] === 'canjeado'): ?><p class="estado">Este voucher ya se usó el <?= h(fecha_es($v['canjeado'])) ?>.</p>
<?php elseif ($vencido): ?><p class="estado">Este voucher venció el <?= h(fecha_es($v['vence'])) ?>.</p><?php endif; ?>
<div class="v">
 <div>
  <p class="tag">GIFT VOUCHER</p>
  <h1>Un regalo para tu mirada</h1>
  <p class="serv"><?= h($s['titulo']) ?></p>
  <p class="ppl">Para <b><?= h($v['para']) ?></b><br>De <b><?= h($v['comprador']) ?></b></p>
  <?php if ($v['mensaje']): ?><p class="msg">"<?= h($v['mensaje']) ?>"</p><?php endif; ?>
 </div>
 <div class="right">
  <img class="logo" src="<?= h($logo) ?>" alt="SnakeSkin">
  <div>
   <div class="code"><?= h($v['codigo']) ?></div>
   <p class="vence">Válido hasta el <?= h(fecha_es($v['vence'])) ?></p>
   <p class="vence">SnakeSkin Lash Studio · Mendoza · @snakeskin.lash</p>
  </div>
 </div>
</div>
<div class="how"><h2>Cómo agendar tu turno</h2><?= pasos_voucher_html($v) ?></div>
<div class="btns">
 <a href="<?= h(whatsapp_voucher($v)) ?>">Agendar por WhatsApp</a>
 <button class="alt" onclick="print()">Imprimir o guardar en PDF</button>
</div>
</body></html>
