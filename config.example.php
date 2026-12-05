<?php
// COPIÁ este archivo como config.php dentro de la carpeta "snakeskin-privado",
// que va AL LADO de public_html (no adentro). Nunca subas config.php a GitHub.
return [
    // Mercado Pago → Tus integraciones → tu aplicación → Credenciales de producción → Access Token
    'mp_access_token' => 'APP_USR-xxxxxxxxxxxxxxxxxxxxxxxx',

    // Dirección pública de la web, sin barra al final
    'base_url' => 'https://www.snakeskinlash.com',

    // Casilla de tu dominio creada en Hostinger (Emails), desde la que salen los cursos
    'mail_from' => 'cursos@snakeskinlash.com',

    // Contraseña de esa casilla: con esto los emails salen autenticados y llegan mucho mejor
    'smtp_password' => '',

    // Opcional: a dónde te llega el aviso de cada venta
    'mail_copia' => '',

    // Clave para entrar al panel de ventas: /cursos/panel.php?clave=ESTA_CLAVE (inventá una larga)
    'clave_panel' => '',

    'whatsapp_url' => 'https://wa.me/5492616716742',

    // Veces que se puede usar cada link de descarga
    'max_descargas' => 50,
];
