<?php
// Recibe el formulario de compra, crea la orden y manda a la alumna a pagar a Mercado Pago.
declare(strict_types=1);
require __DIR__ . '/lib.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('#cursos'));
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

if (!empty($_POST['web'])) volver_con_error('No pudimos procesar la compra.'); // trampa anti-spam

$curso_id = (string) ($_POST['curso'] ?? '');
$nombre   = trim(preg_replace('/\s+/', ' ', (string) ($_POST['nombre'] ?? '')));
$email    = trim((string) ($_POST['email'] ?? ''));
$curso    = curso($curso_id);

if (!$curso) volver_con_error('Ese curso todavía no está disponible.');
if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 80) volver_con_error('Escribí tu nombre y apellido: así sale en tu certificado.');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) volver_con_error('Revisá tu email: ahí te llega el curso.');

$ref = 'SS-' . date('Ymd') . '-' . bin2hex(random_bytes(6));
db()->prepare('INSERT INTO ordenes (ref, curso, nombre, email, precio, creado) VALUES (?, ?, ?, ?, ?, ?)')
    ->execute([$ref, $curso_id, $nombre, $email, $curso['precio'], date('c')]);

try {
    $pref = mp('POST', '/checkout/preferences', [
        'items' => [[
            'id'          => $curso_id,
            'title'       => 'Curso online: ' . $curso['titulo'],
            'quantity'    => 1,
            'currency_id' => 'ARS',
            'unit_price'  => (float) $curso['precio'],
        ]],
        'payer'                => ['name' => $nombre, 'email' => $email],
        'external_reference'   => $ref,
        'back_urls'            => [
            'success' => url('cursos/gracias.php'),
            'pending' => url('cursos/gracias.php'),
            'failure' => url('cursos/gracias.php'),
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
