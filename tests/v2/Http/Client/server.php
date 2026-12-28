<?php

declare(strict_types=1);

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

// Test server for SafeClientTest, started with "php -S".
$path = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('~^/status/(\d+)$~', $path, $m)) {
    http_response_code((int) $m[1]);
    echo 'status';
} elseif (preg_match('~^/bytes/(\d+)$~', $path, $m)) {
    echo str_repeat('x', (int) $m[1]);
} elseif ($path === '/redirect') {
    header('Location: /echo');
} elseif ($path === '/slow') {
    sleep(4);
} else {
    header('Content-Type: application/json');
    echo json_encode([
        'method' => $_SERVER['REQUEST_METHOD'],
        'uri' => $_SERVER['REQUEST_URI'],
        'host' => $_SERVER['HTTP_HOST'],
        'test' => $_SERVER['HTTP_X_TEST'] ?? null,
        'type' => $_SERVER['HTTP_CONTENT_TYPE'] ?? null,
        'body' => file_get_contents('php://input'),
    ]);
}
