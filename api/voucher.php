<?php
// Recibe el formulario de voucher de regalo, crea la orden y manda a pagar a Mercado Pago.
declare(strict_types=1);
require __DIR__ . '/lib.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('#vouchers'));
    exit;
}

function volver_con_error(string $msg): never
{
    http_response_code(400);
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<body style="background:#0A090D;color:#F1F0F4;font-family:Arial,sans-serif;padding:40px">'
        . '<p>' . h($msg) . '</p><p><a style="color:#D68BFF" href="javascript:history.back()">← Volver</a></p></body>';
    exit;
}

if (!empty($_POST['web'])) volver_con_error('No pudimos procesar la compra.');

$limpiar = fn(string $k, int $max) => mb_substr(trim(preg_replace('/\s+/', ' ', (string) ($_POST[$k] ?? ''))), 0, $max);
$servicio  = (string) ($_POST['servicio'] ?? '');
$comprador = $limpiar('comprador', 80);
$email     = trim((string) ($_POST['email'] ?? ''));
$para      = $limpiar('para', 60);
$email_para = trim((string) ($_POST['email_para'] ?? ''));
$mensaje   = $limpiar('mensaje', 200);
$s = servicios_voucher()[$servicio] ?? null;

if (!$s) volver_con_error('Elegí un servicio para regalar.');
if (mb_strlen($comprador) < 2) volver_con_error('Escribí tu nombre: así aparece en el voucher.');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) volver_con_error('Revisá tu email: ahí te llega el voucher.');
if (mb_strlen($para) < 2) volver_con_error('Escribí el nombre de la persona que recibe el regalo.');
if ($email_para !== '' && !filter_var($email_para, FILTER_VALIDATE_EMAIL)) volver_con_error('Revisá el email de quien recibe el regalo (o dejalo vacío).');

$ref = 'VC-' . date('Ymd') . '-' . bin2hex(random_bytes(6));
db()->prepare('INSERT INTO vouchers (ref, codigo, servicio, precio, comprador, email, para, email_para, mensaje, creado) VALUES (?,?,?,?,?,?,?,?,?,?)')
    ->execute([$ref, nuevo_codigo_voucher(), $servicio, $s['precio'], $comprador, $email, $para, $email_para ?: null, $mensaje ?: null, date('c')]);

try {
    $pref = mp('POST', '/checkout/preferences', [
        'items' => [[
            'id'          => 'voucher-' . $servicio,
            'title'       => 'Voucher de regalo: ' . $s['titulo'],
            'quantity'    => 1,
            'currency_id' => 'ARS',
            'unit_price'  => (float) $s['precio'],
        ]],
        'payer'                => ['name' => $comprador, 'email' => $email],
        'external_reference'   => $ref,
        'back_urls'            => [
            'success' => url('vouchers/gracias.php'),
            'pending' => url('vouchers/gracias.php'),
            'failure' => url('vouchers/gracias.php'),
        ],
        'auto_return'          => 'approved',
        'notification_url'     => url('api/webhook-mp.php'),
        'statement_descriptor' => 'SNAKESKIN',
    ]);
} catch (Throwable $e) {
    volver_con_error('No pudimos conectar con Mercado Pago. Probá de nuevo en un ratito.');
}

$destino = $pref['init_point'] ?? '';
if (!str_starts_with($destino, 'https://')) volver_con_error('No pudimos iniciar el pago. Probá de nuevo.');
header('Location: ' . $destino, true, 303);
