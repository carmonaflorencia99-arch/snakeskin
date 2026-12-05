<?php
// Entrega los archivos del curso solo a quien pagó (link personal con token).
declare(strict_types=1);
require dirname(__DIR__) . '/api/lib.php';

$orden = orden_por_token((string) ($_GET['t'] ?? ''));
$clave = (string) ($_GET['f'] ?? '');
$archivo = $orden ? (cursos()[$orden['curso']]['archivos'][$clave] ?? null) : null;
$limite = (int) (cfg()['max_descargas'] ?? 50);

if (!$orden || !$archivo) {
    http_response_code(404);
    exit('Link no válido. Si compraste el curso, usá el link de tu email.');
}
if ((int) $orden['descargas'] >= $limite) {
    http_response_code(429);
    exit('Este link llegó al límite de descargas. Escribime por WhatsApp y te lo renuevo.');
}
$ruta = cfg()['privado'] . '/cursos/' . basename($archivo['nombre']);
if (!is_file($ruta)) {
    registrar("Falta el archivo $ruta");
    http_response_code(503);
    exit('El archivo no está disponible en este momento. Escribime por WhatsApp.');
}
db()->prepare('UPDATE ordenes SET descargas = descargas + 1 WHERE ref = ?')->execute([$orden['ref']]);

$tipos = ['pdf' => 'application/pdf', 'png' => 'image/png', 'jpg' => 'image/jpeg'];
$ext = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
header('Content-Type: ' . ($tipos[$ext] ?? 'application/octet-stream'));
header('Content-Length: ' . filesize($ruta));
header('Content-Disposition: attachment; filename="SnakeSkin-' . basename($archivo['nombre']) . '"');
header('X-Robots-Tag: noindex');
readfile($ruta);
