<?php
// Local PHP built-in server router for smoke testing only.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$decodedPath = rawurldecode($path);

// Only let the built-in server serve known public asset locations and file types.
// Never build a filesystem path from the request URI.
$hasTraversal = str_contains($decodedPath, '..') || str_contains($decodedPath, "\0");
$isPublicAsset = !$hasTraversal && preg_match(
    '~^/(?:assets|Img|js)/[A-Za-z0-9._%/ -]+\\.(?:css|js|mjs|png|jpe?g|gif|webp|svg|ico|woff2?|ttf|glb|gltf|json|html)$~iD',
    $path
) === 1;
$isStoreImage = !$hasTraversal && preg_match(
    '~^/uploads/tienda/[A-Za-z0-9_-]+\\.(?:jpe?g|png|gif|webp)$~iD',
    $path
) === 1;

if ($isPublicAsset || $isStoreImage) {
    return false;
}

require __DIR__ . '/index.php';
