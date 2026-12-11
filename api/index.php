<?php
/**
 * Vercel PHP Front-Controller Router
 * Routes incoming Vercel requests to the corresponding PHP file.
 */

$root = realpath(__DIR__ . '/..');
$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$uriPath = '/' . ltrim($uriPath, '/');

if ($uriPath === '/') {
    $target = $root . '/index.php';
} else {
    $candidate = realpath($root . $uriPath);
    if ($candidate !== false && str_starts_with($candidate, $root) && is_file($candidate) && pathinfo($candidate, PATHINFO_EXTENSION) === 'php') {
        $target = $candidate;
    } else {
        http_response_code(404);
        echo '404 Not Found';
        exit;
    }
}

chdir(dirname($target));
require $target;
