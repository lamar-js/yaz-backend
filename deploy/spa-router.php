<?php

// Serves the built web app on the Mac:  php -S 127.0.0.1:4180 -t dist router.php
// Files under dist/ go out as they are; every other path gets index.html, since each is a screen of the app.
$root = realpath($_SERVER['DOCUMENT_ROOT']);
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$file = realpath($root.$path);

if ($path !== '/' && $file !== false && str_starts_with($file, $root.DIRECTORY_SEPARATOR) && is_file($file)) {
    return false;
}

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');
readfile($root.'/index.html');
