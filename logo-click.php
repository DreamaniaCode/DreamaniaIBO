<?php
require_once __DIR__.'/platform-links.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {header('Allow: POST'); http_response_code(405); exit;}
if (($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin') !== 'same-origin'
    || !str_starts_with(strtolower($_SERVER['CONTENT_TYPE'] ?? ''),'application/json')) {
    http_response_code(403); exit;
}
$key=json_decode(file_get_contents('php://input',false,null,0,64),true);
if (!is_string($key) || !isset(PLATFORM_LINKS[$key])) {http_response_code(400); exit;}
require_once __DIR__.'/db.php';
$day=(new DateTimeImmutable('now',new DateTimeZone('Africa/Casablanca')))->format('Y-m-d');
DB::getConnection()->prepare('INSERT INTO platform_clicks(day_key,placement,clicks)
    VALUES (?,?,1) ON CONFLICT(day_key,placement) DO UPDATE SET clicks=platform_clicks.clicks+1')
    ->execute([$day,$key]);
http_response_code(204);
