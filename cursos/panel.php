<?php
// Panel privado de ventas: ver las compras y reenviar el email del curso.
// Se entra con la clave de config.php:  /cursos/panel.php?clave=TU_CLAVE
declare(strict_types=1);
require dirname(__DIR__) . '/api/lib.php';

header('X-Robots-Tag: noindex');
$clave = (string) ($_POST['clave'] ?? $_GET['clave'] ?? '');
$real = (string) (cfg()['clave_panel'] ?? '');
if (strlen($real) < 10 || !hash_equals($real, $clave)) {
    http_response_code(404);
    exit('No encontrado.');
}

$aviso = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['voucher'])) {
    $v = voucher_por_ref((string) $_POST['voucher']);
    $accion = (string) ($_POST['accion'] ?? '');
    if (!$v || $v['estado'] === 'pendiente') {
        $aviso = 'Voucher no encontrado.';
    } elseif ($accion === 'canjear' && $v['estado'] === 'pagado') {
        db()->prepare("UPDATE vouchers SET estado = 'canjeado', canjeado = ? WHERE ref = ?")->execute([date('c'), $v['ref']]);
        registrar("Voucher {$v['codigo']} marcado como usado");
        $aviso = "Voucher {$v['codigo']} marcado como usado.";
    } elseif ($accion === 'deshacer' && $v['estado'] === 'canjeado') {
        db()->prepare("UPDATE vouchers SET estado = 'pagado', canjeado = NULL WHERE ref = ?")->execute([$v['ref']]);
        $aviso = "Voucher {$v['codigo']} vuelve a estar disponible.";
    } elseif ($accion === 'reenviar') {
        $email = trim((string) ($_POST['email'] ?? ''));
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            if ($email !== $v['email']) db()->prepare('UPDATE vouchers SET email = ? WHERE ref = ?')->execute([$email, $v['ref']]);
            $ok = enviar_email_voucher(voucher_por_ref($v['ref']));
            $aviso = $ok ? "Voucher reenviado a $email." : 'No se pudo enviar. Mirá el registro abajo.';
        } else $aviso = 'Revisá el email.';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ref'])) {
    $orden = orden_por_ref((string) $_POST['ref']);
    $email = trim((string) ($_POST['email'] ?? ''));
    if ($orden && $orden['estado'] === 'pagado' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        if ($email !== $orden['email']) {
            db()->prepare('UPDATE ordenes SET email = ? WHERE ref = ?')->execute([$email, $orden['ref']]);
            $orden = orden_por_ref($orden['ref']);
        }
        $ok = enviar_email_entrega($orden);
        db()->prepare('UPDATE ordenes SET email_enviado = ? WHERE ref = ?')->execute([$ok ? 1 : 0, $orden['ref']]);
        $aviso = $ok ? "Email reenviado a $email." : 'No se pudo enviar. Mirá el registro abajo.';
    } else {
        $aviso = 'Revisá el email.';
    }
}

$ordenes = db()->query('SELECT * FROM ordenes ORDER BY creado DESC LIMIT 100')->fetchAll();
$vouchers = db()->query("SELECT * FROM vouchers WHERE estado != 'pendiente' ORDER BY creado DESC LIMIT 100")->fetchAll();
$log = @file(cfg()['privado'] . '/registro.log') ?: [];
$log = array_slice($log, -15);
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Ventas · SnakeSkin</title>
<style>
body{margin:0;background:#0A090D;color:#F1F0F4;font-family:Arial,sans-serif;padding:24px}
h1{font-size:22px;margin:0 0 16px}
.aviso{padding:12px 16px;border-radius:12px;background:#2a1640;margin:0 0 16px}
.orden{border:1px solid rgba(214,139,255,.35);border-radius:16px;padding:16px;margin:0 0 12px;background:#141219}
.orden p{margin:4px 0;font-size:14px;color:#E4E2EA}
.ok{color:#7CE3A1}.no{color:#FF9A9A}.pend{color:#C4C1CF}
form{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}
input[type=email]{flex:1;min-width:200px;font-size:15px;padding:10px 12px;border-radius:10px;border:1px solid #444;background:#0A090D;color:#fff}
button{font-weight:700;padding:10px 16px;border-radius:100px;border:0;background:#B026FF;color:#fff;cursor:pointer}
a{color:#D68BFF;font-size:13px;word-break:break-all}
pre{white-space:pre-wrap;font-size:12px;color:#C4C1CF;background:#141219;padding:12px;border-radius:12px}
</style>
</head>
<body>
<h1>Ventas de cursos (<?= count(array_filter($ordenes, fn($o) => $o['estado'] === 'pagado')) ?> pagadas)</h1>
<?php if ($aviso): ?><p class="aviso"><?= h($aviso) ?></p><?php endif; ?>
<?php foreach ($ordenes as $o): ?>
  <div class="orden">
    <p><b><?= h($o['nombre']) ?></b> · <?= h($o['email']) ?></p>
    <p><?= h(cursos()[$o['curso']]['titulo'] ?? $o['curso']) ?> · $<?= number_format((int) $o['precio'], 0, ',', '.') ?> · <?= h(substr($o['creado'], 0, 16)) ?></p>
    <?php if ($o['estado'] === 'pagado'): ?>
      <p class="ok">Pagado · <?= (int) $o['email_enviado'] ? '<span class="ok">email enviado</span>' : '<span class="no">email NO enviado</span>' ?> · <?= (int) $o['descargas'] ?> descargas</p>
      <?php foreach (links_entrega($o) as $l): ?><p><a href="<?= h($l['url']) ?>"><?= h($l['etiqueta']) ?></a></p><?php endforeach; ?>
      <form method="post">
        <input type="hidden" name="clave" value="<?= h($clave) ?>">
        <input type="hidden" name="ref" value="<?= h($o['ref']) ?>">
        <input type="email" name="email" value="<?= h($o['email']) ?>" required>
        <button type="submit">Reenviar email</button>
      </form>
    <?php else: ?>
      <p class="pend">Sin pagar (abandonó o el pago no se aprobó)</p>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<h1 style="margin-top:28px">Vouchers de regalo (<?= count(array_filter($vouchers, fn($v) => $v['estado'] === 'pagado')) ?> sin usar)</h1>
<?php if (!$vouchers): ?><p class="pend">Todavía no hay vouchers vendidos.</p><?php endif; ?>
<?php foreach ($vouchers as $v): $sv = servicios_voucher()[$v['servicio']]['titulo'] ?? $v['servicio']; $venc = $v['vence'] < date('Y-m-d'); ?>
  <div class="orden">
    <p><b style="letter-spacing:.1em"><?= h($v['codigo']) ?></b> · <?= h($sv) ?> · $<?= number_format((int) $v['precio'], 0, ',', '.') ?></p>
    <p>Para <b><?= h($v['para']) ?></b> · de <?= h($v['comprador']) ?> (<?= h($v['email']) ?>)</p>
    <?php if ($v['estado'] === 'canjeado'): ?>
      <p class="pend">Usado el <?= h(substr((string) $v['canjeado'], 0, 10)) ?></p>
    <?php else: ?>
      <p class="<?= $venc ? 'no' : 'ok' ?>"><?= $venc ? 'Vencido' : 'Sin usar' ?> · vence <?= h($v['vence']) ?> · <?= (int) $v['email_enviado'] ? 'email enviado' : '<span class="no">email NO enviado</span>' ?></p>
    <?php endif; ?>
    <p><a href="<?= h(url_voucher($v)) ?>">Ver voucher</a></p>
    <form method="post">
      <input type="hidden" name="clave" value="<?= h($clave) ?>">
      <input type="hidden" name="voucher" value="<?= h($v['ref']) ?>">
      <?php if ($v['estado'] === 'pagado'): ?><button name="accion" value="canjear">Marcar como usado</button><?php else: ?><button name="accion" value="deshacer" style="background:#444">Deshacer "usado"</button><?php endif; ?>
    </form>
    <form method="post">
      <input type="hidden" name="clave" value="<?= h($clave) ?>">
      <input type="hidden" name="voucher" value="<?= h($v['ref']) ?>">
      <input type="email" name="email" value="<?= h($v['email']) ?>" required>
      <button name="accion" value="reenviar">Reenviar voucher</button>
    </form>
  </div>
<?php endforeach; ?>
<h1 style="margin-top:28px">Últimos registros</h1>
<pre><?= h(implode('', $log)) ?: 'Sin registros.' ?></pre>
</body>
</html>
