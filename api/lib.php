<?php
// Núcleo del sistema de cursos online de SnakeSkin.
// Cobro con Mercado Pago (Checkout Pro) + entrega automática por email.

declare(strict_types=1);

date_default_timezone_set('America/Argentina/Mendoza');

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'lib.php') {
    http_response_code(404);
    exit;
}

// ---------- Configuración ----------
// config.php vive FUERA de public_html (carpeta snakeskin-privado), para que
// el token de Mercado Pago nunca quede accesible desde la web.
function cfg(): array
{
    static $cfg = null;
    if ($cfg !== null) return $cfg;
    $candidatos = array_filter([
        getenv('SNAKESKIN_CONFIG') ?: null,
        dirname(__DIR__, 2) . '/snakeskin-privado/config.php',
        dirname(__DIR__, 3) . '/snakeskin-privado/config.php',
    ]);
    foreach ($candidatos as $ruta) {
        if (is_file($ruta)) {
            $cfg = require $ruta;
            $cfg['privado'] = $cfg['privado'] ?? dirname($ruta);
            return $cfg;
        }
    }
    http_response_code(500);
    exit('Falta configurar la tienda (config.php).');
}

// ---------- Catálogo ----------
function cursos(): array
{
    return [
        'mapping' => [
            'titulo'   => 'Mapping y diseño de mirada',
            'precio'   => 9900,
            'activo'   => true,
            'archivos' => [
                'guia'  => ['nombre' => 'mapping-guia.pdf',  'etiqueta' => 'Guía completa (PDF)'],
                'ficha' => ['nombre' => 'mapping-ficha.png', 'etiqueta' => 'Ficha para el celular'],
            ],
            'temario'  => 'Lectura del ojo, zonas de mapping, diseño por tipo de ojo y estilos natural, muñeca, ardilla, cat eye, foxy, wispy y anime.',
        ],
    ];
}

function curso(string $id): ?array
{
    $c = cursos()[$id] ?? null;
    return ($c && $c['activo']) ? $c : null;
}

// ---------- Base de datos (SQLite, en la carpeta privada) ----------
function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $pdo = new PDO('sqlite:' . cfg()['privado'] . '/ventas.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec(<<<'SQL'
        CREATE TABLE IF NOT EXISTS ordenes (
        ref TEXT PRIMARY KEY,
        curso TEXT NOT NULL,
        nombre TEXT NOT NULL,
        email TEXT NOT NULL,
        precio INTEGER NOT NULL,
        estado TEXT NOT NULL DEFAULT 'pendiente',
        payment_id TEXT,
        token TEXT UNIQUE,
        creado TEXT NOT NULL,
        pagado TEXT,
        email_enviado INTEGER NOT NULL DEFAULT 0,
        descargas INTEGER NOT NULL DEFAULT 0
    )
    SQL);
    return $pdo;
}

function orden_por_ref(string $ref): ?array
{
    $st = db()->prepare('SELECT * FROM ordenes WHERE ref = ?');
    $st->execute([$ref]);
    return $st->fetch() ?: null;
}

function orden_por_token(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{48}$/', $token)) return null;
    $st = db()->prepare("SELECT * FROM ordenes WHERE token = ? AND estado = 'pagado'");
    $st->execute([$token]);
    return $st->fetch() ?: null;
}

// ---------- Mercado Pago ----------
function mp(string $metodo, string $ruta, ?array $cuerpo = null): array
{
    $base = cfg()['mp_api'] ?? 'https://api.mercadopago.com';
    $ch = curl_init($base . $ruta);
    $headers = [
        'Authorization: Bearer ' . cfg()['mp_access_token'],
        'Content-Type: application/json',
    ];
    if ($cuerpo !== null) {
        $headers[] = 'X-Idempotency-Key: ' . bin2hex(random_bytes(16));
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($cuerpo, JSON_UNESCAPED_UNICODE));
    }
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => $metodo,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
    ]);
    $resp = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $data = json_decode((string) $resp, true) ?: [];
    if ($code < 200 || $code >= 300) {
        registrar("Mercado Pago $metodo $ruta respondió $code: " . substr((string) $resp, 0, 400));
        throw new RuntimeException('Error con Mercado Pago');
    }
    return $data;
}

// Confirma un pago consultándolo directo a Mercado Pago (no se confía en lo que
// llega por la URL o la notificación) y, si está aprobado, entrega el curso.
// Se puede llamar varias veces: solo entrega una vez.
function procesar_pago(string $payment_id): ?array
{
    if (!preg_match('/^\d{1,20}$/', $payment_id)) return null;
    $pago = mp('GET', '/v1/payments/' . $payment_id);
    $orden = orden_por_ref((string) ($pago['external_reference'] ?? ''));
    if (!$orden) return null;

    if (($pago['status'] ?? '') !== 'approved') return $orden;
    if ((float) ($pago['transaction_amount'] ?? 0) + 0.01 < (float) $orden['precio']
        || ($pago['currency_id'] ?? '') !== 'ARS') {
        registrar("Pago $payment_id con monto o moneda distintos a la orden {$orden['ref']}");
        return $orden;
    }

    if ($orden['estado'] !== 'pagado') {
        $st = db()->prepare("UPDATE ordenes SET estado = 'pagado', payment_id = ?, token = ?, pagado = ?
                             WHERE ref = ? AND estado != 'pagado'");
        $st->execute([$payment_id, bin2hex(random_bytes(24)), date('c'), $orden['ref']]);
        $orden = orden_por_ref($orden['ref']);
    }
    if (!(int) $orden['email_enviado']) {
        $marca = db()->prepare('UPDATE ordenes SET email_enviado = 1 WHERE ref = ? AND email_enviado = 0');
        $marca->execute([$orden['ref']]);
        if ($marca->rowCount() === 1 && !enviar_email_entrega($orden)) {
            db()->prepare('UPDATE ordenes SET email_enviado = 0 WHERE ref = ?')->execute([$orden['ref']]);
        }
        $orden = orden_por_ref($orden['ref']);
    }
    return $orden;
}

// ---------- Links de entrega ----------
function url(string $ruta): string
{
    return rtrim(cfg()['base_url'], '/') . '/' . ltrim($ruta, '/');
}

function links_entrega(array $orden): array
{
    $c = cursos()[$orden['curso']];
    $links = [];
    foreach ($c['archivos'] as $clave => $a) {
        $links[] = ['etiqueta' => $a['etiqueta'], 'url' => url('cursos/descargar.php?t=' . $orden['token'] . '&f=' . $clave)];
    }
    $links[] = ['etiqueta' => 'Tu certificado', 'url' => url('cursos/certificado.php?t=' . $orden['token'])];
    return $links;
}

// ---------- Email ----------
function enviar_email_entrega(array $orden): bool
{
    $c = cursos()[$orden['curso']];
    $nombre = h(primer_nombre($orden['nombre']));
    $botones = '';
    foreach (links_entrega($orden) as $l) {
        $botones .= '<p style="margin:0 0 12px"><a href="' . h($l['url']) . '" style="display:inline-block;padding:14px 22px;border-radius:100px;background:#B026FF;color:#ffffff;text-decoration:none;font-weight:700">' . h($l['etiqueta']) . ' →</a></p>';
    }
    $wa = h(cfg()['whatsapp_url'] ?? 'https://wa.me/5492616716742');
    $html = '<!doctype html><html><body style="margin:0;background:#0A090D;font-family:Arial,sans-serif;color:#F1F0F4">'
        . '<div style="max-width:560px;margin:0 auto;padding:40px 28px">'
        . '<p style="letter-spacing:.3em;font-size:12px;color:#D68BFF;margin:0 0 18px">SNAKESKIN ONLINE</p>'
        . '<h1 style="font-size:26px;margin:0 0 16px">¡Hola ' . $nombre . '! Tu curso ya es tuyo 🐍</h1>'
        . '<p style="font-size:16px;line-height:1.6;color:#E4E2EA;margin:0 0 24px">Gracias por comprar <b>' . h($c['titulo']) . '</b>. Acá tenés todo para empezar:</p>'
        . $botones
        . '<p style="font-size:14px;line-height:1.6;color:#C4C1CF;margin:24px 0 0">Guardá este email: los links son personales y quedan disponibles para que vuelvas a descargar cuando quieras. El certificado se abre en el navegador y desde ahí lo guardás en PDF.</p>'
        . '<p style="font-size:14px;line-height:1.6;color:#C4C1CF;margin:16px 0 0">¿Alguna duda? Escribime por <a href="' . $wa . '" style="color:#D68BFF">WhatsApp</a>.</p>'
        . '<p style="font-size:14px;color:#8E8A9C;margin:28px 0 0">Flor · SnakeSkin Lash Studio · Mendoza</p>'
        . '</div></body></html>';

    $ok = enviar_mail($orden['email'], 'Tu curso: ' . $c['titulo'], $html);
    if (!$ok) {
        registrar("No se pudo enviar el email de la orden {$orden['ref']} a {$orden['email']}");
        return false;
    }
    registrar("Email del curso enviado a {$orden['email']} (orden {$orden['ref']})");
    if (!empty(cfg()['mail_copia'])) {
        enviar_mail(cfg()['mail_copia'], 'Nueva venta: ' . $c['titulo'],
            '<p>Vendiste <b>' . h($c['titulo']) . '</b> a ' . h($orden['nombre']) . ' (' . h($orden['email']) . ').</p>');
    }
    return true;
}

// Envía un email HTML. Si config.php tiene la contraseña de la casilla, sale
// autenticado por el servidor de correo de Hostinger (llega mucho mejor);
// si no, usa la función mail() de PHP.
function enviar_mail(string $para, string $asunto, string $html): bool
{
    $desde = cfg()['mail_from'];
    $asuntoEnc = '=?UTF-8?B?' . base64_encode($asunto) . '?=';
    $deEnc = '=?UTF-8?B?' . base64_encode('SnakeSkin Lash Studio') . "?= <$desde>";
    if (empty(cfg()['smtp_password'])) {
        $headers = implode("\r\n", ['MIME-Version: 1.0', 'Content-Type: text/html; charset=UTF-8', "From: $deEnc", "Reply-To: $desde"]);
        return mail($para, $asuntoEnc, $html, $headers, '-f' . $desde);
    }
    try {
        smtp_enviar($para, $asuntoEnc, $deEnc, $desde, $html);
        return true;
    } catch (Throwable $e) {
        registrar('SMTP: ' . $e->getMessage());
        return false;
    }
}

function smtp_enviar(string $para, string $asuntoEnc, string $deEnc, string $desde, string $html): void
{
    $host = cfg()['smtp_host'] ?? 'smtp.hostinger.com';
    $port = (int) (cfg()['smtp_port'] ?? 465);
    $seg  = cfg()['smtp_seguridad'] ?? 'ssl';
    $dir  = ($seg === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $fp = @stream_socket_client($dir, $errno, $errstr, 20);
    if (!$fp) throw new RuntimeException("no conecta a $host:$port ($errstr)");
    stream_set_timeout($fp, 20);
    $leer = function (int $esperado) use ($fp): void {
        $resp = '';
        while (($linea = fgets($fp, 1024)) !== false) {
            $resp .= $linea;
            if (strlen($linea) < 4 || $linea[3] !== '-') break;
        }
        if ((int) substr($resp, 0, 3) !== $esperado) throw new RuntimeException('respuesta inesperada: ' . trim($resp));
    };
    $cmd = function (string $c, int $esperado) use ($fp, $leer): void {
        fwrite($fp, $c . "\r\n");
        $leer($esperado);
    };
    $leer(220);
    $cmd('EHLO snakeskinlash.com', 250);
    if ($seg === 'tls') {
        $cmd('STARTTLS', 220);
        stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        $cmd('EHLO snakeskinlash.com', 250);
    }
    $cmd('AUTH LOGIN', 334);
    $cmd(base64_encode(cfg()['smtp_usuario'] ?? $desde), 334);
    $cmd(base64_encode(cfg()['smtp_password']), 235);
    $cmd("MAIL FROM:<$desde>", 250);
    $cmd("RCPT TO:<$para>", 250);
    $cmd('DATA', 354);
    $msg = implode("\r\n", [
        'Date: ' . date('r'),
        "From: $deEnc",
        "To: <$para>",
        "Reply-To: $desde",
        "Subject: $asuntoEnc",
        'Message-ID: <' . bin2hex(random_bytes(12)) . '@snakeskinlash.com>',
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        '',
        rtrim(chunk_split(base64_encode($html), 76, "\r\n")),
    ]);
    fwrite($fp, $msg . "\r\n.\r\n");
    $leer(250);
    fwrite($fp, "QUIT\r\n");
    fclose($fp);
}

// ---------- Utilidades ----------
function h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function primer_nombre(string $nombre): string
{
    return explode(' ', trim($nombre))[0] ?: $nombre;
}

function registrar(string $msg): void
{
    @file_put_contents(cfg()['privado'] . '/registro.log', date('c') . ' ' . $msg . "\n", FILE_APPEND);
}

function fecha_es(string $iso): string
{
    $m = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $t = strtotime($iso) ?: time();
    return date('j', $t) . ' de ' . $m[(int) date('n', $t) - 1] . ' de ' . date('Y', $t);
}
