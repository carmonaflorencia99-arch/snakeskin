<?php
// Página a la que vuelve la alumna después de pagar. Si el pago está aprobado,
// le muestra los links al instante (además del email).
declare(strict_types=1);
require dirname(__DIR__) . '/api/lib.php';

$payment_id = (string) ($_GET['payment_id'] ?? $_GET['collection_id'] ?? '');
$estado_url = (string) ($_GET['status'] ?? $_GET['collection_status'] ?? '');
$orden = null;
if ($payment_id !== '' && $payment_id !== 'null') {
    try { $orden = procesar_pago($payment_id); } catch (Throwable $e) { $orden = null; }
}
$orden = ($orden && isset($orden['curso'])) ? $orden : null;
$pagado = $orden && $orden['estado'] === 'pagado';
$pendiente = !$pagado && in_array($estado_url, ['pending', 'in_process'], true);
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title>SnakeSkin Online</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Michroma&family=Manrope:wght@400;600;700&display=swap">
<style>
body{margin:0;min-height:100vh;background:radial-gradient(60% 50% at 80% 0%,rgba(176,38,255,.3),transparent 70%),#0A090D;color:#F1F0F4;font-family:Manrope,Arial,sans-serif;display:grid;place-items:center;padding:32px;box-sizing:border-box}
.box{max-width:560px;width:100%}
.tag{font-family:Michroma,Arial,sans-serif;font-size:12px;letter-spacing:.3em;color:#D68BFF;margin:0 0 18px}
h1{font-family:Michroma,Arial,sans-serif;font-weight:400;font-size:clamp(24px,5vw,34px);line-height:1.3;margin:0 0 16px}
p{font-size:16px;line-height:1.6;color:#E4E2EA;margin:0 0 20px}
a.btn{display:flex;justify-content:space-between;align-items:center;padding:18px 24px;margin:0 0 12px;border-radius:100px;background:radial-gradient(circle at 25% 20%,#e7b8ff 0%,#b026ff 45%,#5b00a0 100%);color:#fff;text-decoration:none;font-weight:700;box-shadow:0 0 30px rgba(176,38,255,.45)}
a.alt{background:none;border:1px solid rgba(214,139,255,.6);box-shadow:none}
small{color:#8E8A9C;font-size:14px;line-height:1.6;display:block;margin-top:20px}
</style>
</head>
<body>
<div class="box">
<p class="tag">SNAKESKIN ONLINE</p>
<?php if ($pagado): ?>
  <h1>¡Listo, <?= h(primer_nombre($orden['nombre'])) ?>! Tu curso ya es tuyo 🐍</h1>
  <p>También te mandé todo a <b><?= h($orden['email']) ?></b> para que lo tengas guardado.</p>
  <?php foreach (links_entrega($orden) as $l): ?>
    <a class="btn" href="<?= h($l['url']) ?>"><span><?= h($l['etiqueta']) ?></span><span>→</span></a>
  <?php endforeach; ?>
  <small>Si el email no aparece, revisá spam o promociones. Los links son personales: no los compartas.</small>
<?php elseif ($pendiente): ?>
  <h1>Tu pago está en proceso</h1>
  <p>Mercado Pago todavía lo está confirmando. Apenas se apruebe, te llega el curso por email automáticamente.</p>
  <a class="btn alt" href="<?= h(url('')) ?>"><span>Volver a la web</span><span>→</span></a>
<?php else: ?>
  <h1>El pago no se completó</h1>
  <p>No se hizo ningún cobro. Podés intentar de nuevo con otro medio de pago.</p>
  <a class="btn" href="<?= h(url('#cursos')) ?>"><span>Volver a los cursos</span><span>→</span></a>
  <a class="btn alt" href="<?= h(cfg()['whatsapp_url'] ?? 'https://wa.me/5492616716742') ?>"><span>Escribime por WhatsApp</span><span>→</span></a>
<?php endif; ?>
</div>
</body>
</html>
