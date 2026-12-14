<?php
/**
 * Plantilla de configuración del Panel de Noticias de Barcino Meats.
 * Copia este archivo como admin/config.php y define tu contraseña real.
 */

define('ADMIN_USERNAME', 'pedro');
define('ADMIN_PASSWORD', 'CAMBIAR_CONTRASENA_AQUI');

// Opcional: si prefieres usar hash bcrypt en lugar de texto plano, rellena esto:
define('ADMIN_PASSWORD_HASH', '');

// Límites del motor de imágenes
define('MAX_UPLOAD_BYTES', 12 * 1024 * 1024); // 12 MB máximo de entrada
define('TARGET_IMAGE_WIDTH', 1200);           // Ancho estándar 4:3 para cápsulas y modal
define('TARGET_IMAGE_HEIGHT', 900);           // Alto estándar 4:3 (1200x900)
define('TARGET_IMAGE_QUALITY', 84);           // Calidad WebP / JPEG equilibrada
