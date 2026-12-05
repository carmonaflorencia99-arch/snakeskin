# Cursos online: cobro y entrega automática

Cómo funciona la venta de los mini cursos de SnakeSkin Online, sin plataformas intermedias: solo Mercado Pago cobra su comisión de procesamiento.

## El circuito

1. La alumna toca **Comprar** en la sección Cursos de la web y completa nombre y email.
2. `api/comprar.php` crea la orden y la manda a pagar a **Mercado Pago (Checkout Pro)**.
3. Cuando el pago se aprueba, Mercado Pago avisa a `api/webhook-mp.php`. El sistema vuelve a consultar el pago con tu token, controla monto y moneda, y entrega el curso **una sola vez**.
4. La alumna recibe un **email** con tres links personales: la guía en PDF, la ficha para el celular y su **certificado con su nombre**. Los mismos links aparecen en la pantalla de gracias (`cursos/gracias.php`) apenas vuelve de Mercado Pago.
5. A vos te llega un aviso por email de cada venta (si completás `mail_copia`).

Los archivos del curso nunca quedan públicos: se descargan por `cursos/descargar.php` solo con el link personal (50 usos por link, configurable).

## Archivos

```
index.html                 Sección #cursos + ventana de compra
api/lib.php                Catálogo, base de datos, Mercado Pago, email
api/comprar.php            Crea la orden y el pago
api/webhook-mp.php         Recibe los avisos de Mercado Pago
cursos/gracias.php         Pantalla al volver de pagar
cursos/descargar.php       Descarga protegida
cursos/certificado.php     Certificado con el nombre (se guarda como PDF)
cursos/panel.php           Panel privado: ventas, links y reenvío del email
config.example.php         Modelo de configuración
```

Para sumar un curso nuevo: agregarlo en `cursos()` dentro de `api/lib.php`, subir sus archivos a `snakeskin-privado/cursos/` y activar su tarjeta en `index.html`.

## Instalación en Hostinger (una sola vez)

### 1. Mercado Pago

1. Entrá a [mercadopago.com.ar/developers](https://www.mercadopago.com.ar/developers) con tu cuenta → **Tus integraciones → Crear aplicación** → tipo **Pagos online / Checkout Pro**.
2. En la aplicación: **Credenciales de producción** → copiá el **Access Token** (empieza con `APP_USR-`). Es secreto: no lo pegues en chats ni en GitHub.
3. En tu cuenta de Mercado Pago podés elegir en cuántos días se te acredita la plata: a más días, menos comisión.

### 2. Email del dominio

hPanel → **Emails** → creá la casilla `cursos@snakeskinlash.com`. Desde ahí salen los cursos.

### 3. Carpeta privada

En hPanel → **Administrador de archivos**, en la carpeta del dominio (la que contiene `public_html`, **no adentro**), creá:

```
snakeskin-privado/
├── config.php            ← copia de config.example.php con tu Access Token
└── cursos/
    ├── mapping-guia.pdf  ← la presentación exportada en PDF
    └── mapping-ficha.png ← la ficha para el celular exportada como imagen
```

### 4. Subir la web

Copiá a `public_html` los archivos `index.html`, y las carpetas `api/` y `cursos/` (junto con lo que ya está: `media/`, `doll-model.js`).

Si en Hostinger tenés conectado este repo por **Git** (hPanel → Avanzado → Git), basta con publicar la rama.

### 5. Revisar PHP

hPanel → **Avanzado → Configuración de PHP**: versión **8.1 o más nueva**, con `curl` y `pdo_sqlite` activados (vienen activados por defecto).

### 6. Probar

Hacé una compra real con tu propia tarjeta y tu email. Revisá que te llegue el email con los tres links y que funcionen. Después devolvete el dinero desde la actividad de Mercado Pago.

Si algo falla, el sistema anota el detalle en `snakeskin-privado/registro.log`.
