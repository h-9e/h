<?php
/**
 * 看板数据接口：GET /api.php
 */
declare(strict_types=1);
require __DIR__ . '/lib.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    $data = dashboard_data();
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $ex) {
    http_response_code(500);
    echo json_encode([
        'error' => '数据库连接失败，请先启动 MySQL（E:\\MySQL\\启动MySQL.vbs）',
        'detail' => $ex->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
