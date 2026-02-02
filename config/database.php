<?php
// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'shop_management');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Configuration de l'application
define('SITE_URL', 'http://localhost/shop-management');
define('SITE_NAME', 'Ma Boutique Pro');

// Démarrage de session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Timezone
date_default_timezone_set('Africa/Lome');
?>