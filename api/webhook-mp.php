<?php
// Mercado Pago avisa acá cada vez que cambia un pago. El pago se vuelve a
// consultar con nuestro token antes de entregar nada, así un aviso falso no sirve.
declare(strict_types=1);
require __DIR__ . '/lib.php';

$cuerpo = json_decode((string) file_get_contents('php://input'), true) ?: [];
$tipo = $cuerpo['type'] ?? $_GET['type'] ?? $_GET['topic'] ?? '';
$id   = (string) ($cuerpo['data']['id'] ?? $_GET['data_id'] ?? $_GET['id'] ?? '');

if ($tipo === 'payment' && $id !== '') {
    try {
        procesar_pago($id);
    } catch (Throwable $e) {
        registrar('Webhook: ' . $e->getMessage());
        http_response_code(500); // Mercado Pago reintenta más tarde
        exit;
    }
}
http_response_code(200);
echo 'ok';
