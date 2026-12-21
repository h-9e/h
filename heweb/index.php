<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
$cfg = cfg();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(setting('title', '配电箱 · 电线用量看板')) ?></title>
<link rel="stylesheet" href="assets/board.css?v=1">
</head>
<body>
<div class="stage" id="stage">

  <header class="topbar">
    <div class="brand">
      <span class="logo"></span>
      <div>
        <h1 id="boardTitle">配电箱 · 电线用量看板</h1>
        <p id="boardSubtitle">正在连接数据库…</p>
      </div>
    </div>
    <div class="topbar-right">
      <div class="clock">
        <span id="clockTime">--:--</span>
        <small id="clockDate">----</small>
      </div>
      <div class="actions">
        <button class="ghost-btn" id="refreshBtn" title="立即刷新">刷新</button>
        <button class="ghost-btn" id="fsBtn" title="全屏显示（F11 亦可）">全屏</button>
        <a class="ghost-btn" href="admin.php" title="进入后台编辑">后台</a>
      </div>
    </div>
  </header>

  <main class="grid" id="board">
    <div class="loading">正在加载看板数据…</div>
  </main>

  <footer class="footbar">
    <span id="updatedAt">—</span>
    <span class="dot-sep"></span>
    <span>数据每 20 秒自动刷新</span>
    <span class="grow"></span>
    <span id="netState">● 已连接</span>
  </footer>
</div>

<script src="assets/board.js?v=1"></script>
</body>
</html>
