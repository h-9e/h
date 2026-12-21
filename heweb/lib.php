<?php
/**
 * 公共函数：数据库连接、看板数据汇总、格式化
 */
declare(strict_types=1);

function cfg(?string $key = null)
{
    static $c = null;
    if ($c === null) {
        $c = require __DIR__ . '/config.php';
        date_default_timezone_set($c['timezone'] ?? 'Asia/Shanghai');
    }
    return $key === null ? $c : ($c[$key] ?? null);
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $d = cfg('db');
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $d['host'], $d['port'], $d['name']);
    $pdo = new PDO($dsn, $d['user'], $d['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    return $pdo;
}

function e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function setting(string $key, string $default = ''): string
{
    $st = db()->prepare('SELECT sval FROM settings WHERE skey = ?');
    $st->execute([$key]);
    $v = $st->fetchColumn();
    return $v === false ? $default : (string)$v;
}

function set_setting(string $key, string $val): void
{
    $st = db()->prepare('INSERT INTO settings (skey, sval) VALUES (?, ?) ON DUPLICATE KEY UPDATE sval = VALUES(sval)');
    $st->execute([$key, $val]);
}

/** 看板全部数据，一次查完 */
function dashboard_data(): array
{
    $pdo = db();

    // 各类型箱体：总数 / 已安装
    $types = $pdo->query(
        'SELECT t.id, t.name, t.color_from, t.color_to, t.target_qty,
                COUNT(b.id) AS qty,
                COALESCE(SUM(b.status = 1), 0) AS installed
           FROM box_types t
           LEFT JOIN boxes b ON b.type_id = t.id
          GROUP BY t.id
          ORDER BY t.sort_order, t.id'
    )->fetchAll();

    $boxTotal = 0;
    $boxInstalled = 0;
    $boxTarget = 0;
    foreach ($types as &$t) {
        $t['qty']       = (int)$t['qty'];
        $t['installed'] = (int)$t['installed'];
        $t['target_qty'] = (int)$t['target_qty'];
        $t['pct']       = $t['target_qty'] > 0 ? min(100, round($t['qty'] / $t['target_qty'] * 100, 1)) : 0;
        $boxTotal     += $t['qty'];
        $boxInstalled += $t['installed'];
        $boxTarget    += $t['target_qty'];
    }
    unset($t);

    // 电线：总量 + 按规格汇总
    $cableMeters = (float)$pdo->query('SELECT COALESCE(SUM(length_m), 0) FROM cables')->fetchColumn();
    $cableTarget = (float)setting('cable_target', '0');

    $specs = $pdo->query(
        'SELECT spec, SUM(length_m) AS meters, COUNT(*) AS cnt
           FROM cables
          GROUP BY spec
          ORDER BY meters DESC'
    )->fetchAll();
    $specMax = 0.0;
    foreach ($specs as &$s) {
        $s['meters'] = (float)$s['meters'];
        $s['lines']  = (int)$s['cnt'];
        $specMax = max($specMax, $s['meters']);
    }
    unset($s);
    foreach ($specs as &$s) {
        $s['bar'] = $specMax > 0 ? round($s['meters'] / $specMax * 100, 1) : 0;
        $s['share'] = $cableMeters > 0 ? round($s['meters'] / $cableMeters * 100, 1) : 0;
    }
    unset($s);

    $notes = $pdo->query('SELECT id, content, created_at FROM notes ORDER BY created_at DESC, id DESC LIMIT 8')->fetchAll();

    $lastUpdated = $pdo->query(
        'SELECT GREATEST(
            COALESCE((SELECT MAX(updated_at) FROM boxes), "2000-01-01"),
            COALESCE((SELECT MAX(updated_at) FROM cables), "2000-01-01")
         ) AS t'
    )->fetchColumn();

    return [
        'title'    => setting('title', '配电箱 · 电线用量看板'),
        'subtitle' => setting('subtitle', ''),
        'boxes' => [
            'types'     => $types,
            'qty'       => $boxTotal,
            'installed' => $boxInstalled,
            'target'    => $boxTarget,
            'pct'       => $boxTarget > 0 ? min(100, round($boxTotal / $boxTarget * 100, 1)) : 0,
            'install_pct' => $boxTotal > 0 ? round($boxInstalled / $boxTotal * 100, 1) : 0,
            'pending'   => $boxTotal - $boxInstalled,
        ],
        'cable' => [
            'meters' => round($cableMeters, 1),
            'target' => $cableTarget,
            'pct'    => $cableTarget > 0 ? min(100, round($cableMeters / $cableTarget * 100, 1)) : 0,
            'remain' => max(0, round($cableTarget - $cableMeters, 1)),
            'specs'  => $specs,
        ],
        'notes'   => $notes,
        'updated' => $lastUpdated,
        'now'     => date('Y-m-d H:i:s'),
    ];
}
