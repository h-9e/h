<?php
/**
 * 配电箱 · 电线用量看板 —— 配置
 * 这里对应 E:\MySQL 的便携版 MySQL
 */
return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'pd_board',
        'user' => 'root',
        'pass' => 'Gift@2026',
    ],

    // 后台登录密码（进入 admin.php 时输入）
    'admin_pass' => 'pd2026',

    // 看板是否允许被局域网其它设备打开时写数据 —— 只读看板不受影响
    'allow_lan_admin' => true,

    // 时区
    'timezone' => 'Asia/Shanghai',
];
