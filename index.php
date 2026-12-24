<?php
declare(strict_types=1);

/**
 * Fallback entry point if the hosting document root points to the project root
 * instead of `/public`. For best security on Alwaysdata, set the Website Root
 * Directory directly to `/www/Backend_Project/public`.
 */
header('Location: public/index.php', true, 302);
exit;
