<?php
/**
 * 后台管理：编辑配电箱、电线用量、目标与备注
 */
declare(strict_types=1);
require __DIR__ . '/lib.php';

session_name('PDBOARD');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
session_start();

$CFG = cfg();
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
$CSRF = $_SESSION['csrf'];

function is_admin(): bool
{
    return !empty($_SESSION['pd_admin']);
}

function flash(string $msg, string $type = 'ok'): void
{
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

function go(string $anchor = ''): void
{
    header('Location: admin.php' . ($anchor ? '#' . $anchor : ''));
    exit;
}

/** 后台是否允许从局域网访问 */
function admin_allowed(): bool
{
    if (cfg('allow_lan_admin')) {
        return true;
    }
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return $ip === '127.0.0.1' || $ip === '::1';
}

// ---------------- 登录 / 退出 ----------------
if (isset($_GET['logout'])) {
    $_SESSION['pd_admin'] = false;
    flash('已退出后台');
    go();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    $pass = (string)($_POST['password'] ?? '');
    if (hash_equals((string)cfg('admin_pass'), $pass)) {
        $_SESSION['pd_admin'] = true;
        session_regenerate_id(true);
        flash('登录成功');
        go('boxes');
    }
    flash('密码不正确', 'err');
    go('login');
}

// ---------------- 写操作 ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') !== 'login') {
    if (!is_admin()) {
        http_response_code(403);
        exit('未登录或会话已过期，请刷新页面重新登录。');
    }
    if (!hash_equals($CSRF, (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('页面已过期，请刷新后重试。');
    }

    $action = (string)$_POST['action'];
    $pdo = db();

    try {
        switch ($action) {
            case 'box_save': {
                $id       = (int)($_POST['id'] ?? 0);
                $code     = trim((string)($_POST['code'] ?? ''));
                $typeId   = (int)($_POST['type_id'] ?? 0);
                $location = trim((string)($_POST['location'] ?? ''));
                $status   = (int)($_POST['status'] ?? 0) === 1 ? 1 : 0;
                $remark   = trim((string)($_POST['remark'] ?? ''));

                if ($code === '') {
                    throw new RuntimeException('箱体编号不能为空');
                }
                if ($id > 0) {
                    $st = $pdo->prepare('UPDATE boxes SET code=?, type_id=?, location=?, status=?, remark=?, updated_at=NOW() WHERE id=?');
                    $st->execute([$code, $typeId, $location, $status, $remark, $id]);
                    flash('已保存箱体 ' . $code);
                } else {
                    $st = $pdo->prepare('INSERT INTO boxes (code, type_id, location, status, remark, updated_at) VALUES (?,?,?,?,?,NOW())');
                    $st->execute([$code, $typeId, $location, $status, $remark]);
                    flash('已新增箱体 ' . $code);
                }
                go('boxes');
            }

            case 'box_del': {
                $id = (int)($_POST['id'] ?? 0);
                $pdo->prepare('DELETE FROM boxes WHERE id=?')->execute([$id]);
                flash('已删除该箱体记录');
                go('boxes');
            }

            case 'cable_save': {
                $id       = (int)($_POST['id'] ?? 0);
                $spec     = trim((string)($_POST['spec'] ?? ''));
                $circuit  = trim((string)($_POST['circuit'] ?? ''));
                $length   = (float)($_POST['length_m'] ?? 0);
                $location = trim((string)($_POST['location'] ?? ''));
                $remark   = trim((string)($_POST['remark'] ?? ''));

                if ($spec === '') {
                    throw new RuntimeException('电线规格不能为空');
                }
                if ($length < 0) {
                    throw new RuntimeException('用量不能是负数');
                }
                if ($id > 0) {
                    $st = $pdo->prepare('UPDATE cables SET spec=?, circuit=?, length_m=?, location=?, remark=?, updated_at=NOW() WHERE id=?');
                    $st->execute([$spec, $circuit, $length, $location, $remark, $id]);
                    flash('已保存电线记录 ' . $spec);
                } else {
                    $st = $pdo->prepare('INSERT INTO cables (spec, circuit, length_m, location, remark, updated_at) VALUES (?,?,?,?,?,NOW())');
                    $st->execute([$spec, $circuit, $length, $location, $remark]);
                    flash('已新增电线记录 ' . $spec);
                }
                go('cables');
            }

            case 'cable_del': {
                $id = (int)($_POST['id'] ?? 0);
                $pdo->prepare('DELETE FROM cables WHERE id=?')->execute([$id]);
                flash('已删除该电线记录');
                go('cables');
            }

            case 'type_save': {
                $rows = $_POST['types'] ?? [];
                $st = $pdo->prepare('UPDATE box_types SET name=?, target_qty=?, color_from=?, color_to=? WHERE id=?');
                foreach ($rows as $id => $r) {
                    $name = trim((string)($r['name'] ?? ''));
                    if ($name === '') {
                        continue;
                    }
                    $st->execute([
                        $name,
                        max(0, (int)($r['target_qty'] ?? 0)),
                        preg_match('/^#[0-9a-fA-F]{6}$/', (string)($r['color_from'] ?? '')) ? $r['color_from'] : '#38bdf8',
                        preg_match('/^#[0-9a-fA-F]{6}$/', (string)($r['color_to'] ?? '')) ? $r['color_to'] : '#818cf8',
                        (int)$id,
                    ]);
                }
                flash('箱体类型与计划数量已保存');
                go('types');
            }

            case 'settings_save': {
                set_setting('title', trim((string)($_POST['title'] ?? '')));
                set_setting('subtitle', trim((string)($_POST['subtitle'] ?? '')));
                set_setting('cable_target', (string)max(0, (float)($_POST['cable_target'] ?? 0)));
                flash('看板设置已保存');
                go('types');
            }

            case 'note_add': {
                $content = trim((string)($_POST['content'] ?? ''));
                if ($content === '') {
                    throw new RuntimeException('备注内容不能为空');
                }
                $pdo->prepare('INSERT INTO notes (content, created_at) VALUES (?, NOW())')->execute([$content]);
                flash('备注已添加');
                go('notes');
            }

            case 'note_del': {
                $id = (int)($_POST['id'] ?? 0);
                $pdo->prepare('DELETE FROM notes WHERE id=?')->execute([$id]);
                flash('备注已删除');
                go('notes');
            }

            default:
                flash('未知操作', 'err');
                go();
        }
    } catch (Throwable $ex) {
        flash('操作失败：' . $ex->getMessage(), 'err');
        go('boxes');
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// ---------------- 读取数据 ----------------
$types = $boxes = $cables = $notes = [];
$stats = ['qty' => 0, 'installed' => 0, 'meters' => 0.0, 'target_m' => 0.0];
$dbError = null;

if (!admin_allowed()) {
    http_response_code(403);
    exit('后台仅允许本机访问。如需局域网访问，请把 config.php 里的 allow_lan_admin 改为 true。');
}

try {
    $types = db()->query(
        'SELECT t.*, COUNT(b.id) qty, COALESCE(SUM(b.status = 1),0) installed
           FROM box_types t LEFT JOIN boxes b ON b.type_id = t.id
          GROUP BY t.id ORDER BY t.sort_order, t.id'
    )->fetchAll();
    $boxes = db()->query(
        'SELECT b.*, t.name AS type_name FROM boxes b
           JOIN box_types t ON t.id = b.type_id
          ORDER BY t.sort_order, b.code'
    )->fetchAll();
    $cables = db()->query('SELECT * FROM cables ORDER BY length_m DESC, id DESC')->fetchAll();
    $notes  = db()->query('SELECT * FROM notes ORDER BY created_at DESC, id DESC')->fetchAll();
    $stats['qty'] = count($boxes);
    foreach ($boxes as $b) {
        $stats['installed'] += (int)$b['status'];
    }
    foreach ($cables as $c) {
        $stats['meters'] += (float)$c['length_m'];
    }
    $stats['target_m'] = (float)setting('cable_target', '0');
} catch (Throwable $ex) {
    $dbError = $ex->getMessage();
}

$logged = is_admin();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>后台 · <?= e(setting('title', '配电箱看板')) ?></title>
<link rel="stylesheet" href="assets/admin.css?v=1">
</head>
<body>
<header class="a-top">
  <div class="a-brand">
    <span class="logo"></span>
    <div>
      <h1>配电箱看板 · 后台</h1>
      <p>编辑箱体台账、电线用量、目标与备注</p>
    </div>
  </div>
  <div class="a-top-right">
    <a class="btn" href="index.php" target="_blank">打开看板 ↗</a>
    <?php if ($logged): ?><a class="btn ghost" href="admin.php?logout=1">退出</a><?php endif; ?>
  </div>
</header>

<?php if ($flash): ?>
  <div class="flash <?= $flash['type'] === 'err' ? 'err' : 'ok' ?>"><?= e($flash['msg']) ?></div>
<?php endif; ?>

<?php if ($dbError): ?>
  <div class="flash err">
    数据库连接失败：<?= e($dbError) ?><br>
    请先双击 <b>E:\MySQL\启动MySQL.vbs</b> 启动数据库，并确认 <code>db\schema.sql</code> 已导入。
  </div>
<?php endif; ?>

<?php if (!$logged): ?>
  <section class="panel login">
    <h2>请输入后台密码</h2>
    <form method="post">
      <input type="hidden" name="action" value="login">
      <input type="password" name="password" placeholder="后台密码" autofocus>
      <button class="btn primary" type="submit">进入后台</button>
    </form>
    <p class="hint">密码在 <code>config.php</code> 的 <code>admin_pass</code>，默认 <b>pd2026</b>，建议改成自己的。</p>
  </section>
<?php else: ?>

<div class="stats">
  <div class="stat"><span>箱体总数</span><b><?= (int)$stats['qty'] ?></b><em>台</em></div>
  <div class="stat"><span>已安装</span><b style="color:#86efac"><?= (int)$stats['installed'] ?></b><em>台</em></div>
  <div class="stat"><span>待安装</span><b style="color:#fbbf24"><?= (int)$stats['qty'] - (int)$stats['installed'] ?></b><em>台</em></div>
  <div class="stat"><span>电线已用</span><b style="color:#38bdf8"><?= number_format($stats['meters'], 1) ?></b><em>米</em></div>
  <div class="stat"><span>电线计划</span><b><?= number_format($stats['target_m'], 0) ?></b><em>米</em></div>
</div>

<nav class="tabs">
  <a href="#boxes">配电箱</a>
  <a href="#cables">电线用量</a>
  <a href="#types">类型 / 目标</a>
  <a href="#notes">备注</a>
</nav>

<!-- ---------------- 配电箱 ---------------- -->
<section class="panel" id="boxes">
  <h2>配电箱台账 <small>共 <?= count($boxes) ?> 条，直接改单元格后点“保存”</small></h2>
  <div class="table-wrap">
    <div class="t-row t-head boxes">
      <span>编号</span><span>类型</span><span>安装位置</span><span>状态</span><span>备注</span><span>操作</span>
    </div>
    <?php foreach ($boxes as $b): ?>
      <form method="post" class="t-row boxes">
        <input type="hidden" name="action" value="box_save">
        <input type="hidden" name="csrf" value="<?= e($CSRF) ?>">
        <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
        <input name="code" value="<?= e($b['code']) ?>" required>
        <select name="type_id">
          <?php foreach ($types as $t): ?>
            <option value="<?= (int)$t['id'] ?>" <?= (int)$t['id'] === (int)$b['type_id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <input name="location" value="<?= e($b['location']) ?>" placeholder="安装位置">
        <select name="status">
          <option value="1" <?= (int)$b['status'] === 1 ? 'selected' : '' ?>>已安装</option>
          <option value="0" <?= (int)$b['status'] === 0 ? 'selected' : '' ?>>待安装</option>
        </select>
        <input name="remark" value="<?= e($b['remark']) ?>" placeholder="备注">
        <span class="ops">
          <button class="btn tiny primary" type="submit">保存</button>
          <button class="btn tiny danger" type="submit" name="action" value="box_del"
                  onclick="return confirm('确认删除 <?= e($b['code']) ?> ？')">删除</button>
        </span>
      </form>
    <?php endforeach; ?>
  </div>

  <h3>新增配电箱</h3>
  <form method="post" class="t-row boxes add">
    <input type="hidden" name="action" value="box_save">
    <input type="hidden" name="csrf" value="<?= e($CSRF) ?>">
    <input name="code" placeholder="编号，如 2AP-05" required>
    <select name="type_id">
      <?php foreach ($types as $t): ?>
        <option value="<?= (int)$t['id'] ?>"><?= e($t['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <input name="location" placeholder="安装位置">
    <select name="status"><option value="1">已安装</option><option value="0">待安装</option></select>
    <input name="remark" placeholder="备注">
    <span class="ops"><button class="btn tiny primary" type="submit">新增</button></span>
  </form>
</section>

<!-- ---------------- 电线 ---------------- -->
<section class="panel" id="cables">
  <h2>电线用量 <small>共 <?= count($cables) ?> 条</small></h2>
  <div class="table-wrap">
    <div class="t-row t-head cables">
      <span>规格型号</span><span>用途 / 回路</span><span>用量(米)</span><span>使用部位</span><span>备注</span><span>操作</span>
    </div>
    <?php foreach ($cables as $c): ?>
      <form method="post" class="t-row cables">
        <input type="hidden" name="action" value="cable_save">
        <input type="hidden" name="csrf" value="<?= e($CSRF) ?>">
        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
        <input name="spec" value="<?= e($c['spec']) ?>" required>
        <input name="circuit" value="<?= e($c['circuit']) ?>" placeholder="用途">
        <input name="length_m" type="number" step="0.1" min="0" value="<?= e($c['length_m']) ?>">
        <input name="location" value="<?= e($c['location']) ?>" placeholder="使用部位">
        <input name="remark" value="<?= e($c['remark']) ?>" placeholder="备注">
        <span class="ops">
          <button class="btn tiny primary" type="submit">保存</button>
          <button class="btn tiny danger" type="submit" name="action" value="cable_del"
                  onclick="return confirm('确认删除这条电线记录？')">删除</button>
        </span>
      </form>
    <?php endforeach; ?>
  </div>

  <h3>新增电线记录</h3>
  <form method="post" class="t-row cables add">
    <input type="hidden" name="action" value="cable_save">
    <input type="hidden" name="csrf" value="<?= e($CSRF) ?>">
    <input name="spec" placeholder="如 YJV-4×25+1×16" required>
    <input name="circuit" placeholder="用途 / 回路">
    <input name="length_m" type="number" step="0.1" min="0" placeholder="米" required>
    <input name="location" placeholder="使用部位">
    <input name="remark" placeholder="备注">
    <span class="ops"><button class="btn tiny primary" type="submit">新增</button></span>
  </form>
</section>

<!-- ---------------- 类型 / 目标 ---------------- -->
<section class="panel" id="types">
  <h2>箱体类型与计划数量 <small>看板进度环按“实际数量 ÷ 计划数量”计算</small></h2>
  <form method="post">
    <input type="hidden" name="action" value="type_save">
    <input type="hidden" name="csrf" value="<?= e($CSRF) ?>">
    <div class="table-wrap">
      <div class="t-row t-head types">
        <span>类型名称</span><span>计划数量(台)</span><span>实际(台)</span><span>进度色起</span><span>进度色止</span>
      </div>
      <?php foreach ($types as $t): ?>
        <div class="t-row types">
          <input name="types[<?= (int)$t['id'] ?>][name]" value="<?= e($t['name']) ?>" required>
          <input name="types[<?= (int)$t['id'] ?>][target_qty]" type="number" min="0" value="<?= (int)$t['target_qty'] ?>">
          <span class="muted"><?= (int)$t['qty'] ?> 台（已装 <?= (int)$t['installed'] ?>）</span>
          <input name="types[<?= (int)$t['id'] ?>][color_from]" type="color" value="<?= e($t['color_from']) ?>">
          <input name="types[<?= (int)$t['id'] ?>][color_to]" type="color" value="<?= e($t['color_to']) ?>">
        </div>
      <?php endforeach; ?>
    </div>
    <div class="panel-foot"><button class="btn primary" type="submit">保存类型与计划</button></div>
  </form>
</section>

<section class="panel" id="settings">
  <h2>看板标题与电线计划</h2>
  <form method="post" class="form-grid">
    <input type="hidden" name="action" value="settings_save">
    <input type="hidden" name="csrf" value="<?= e($CSRF) ?>">
    <label>看板标题<input name="title" value="<?= e(setting('title', '')) ?>" required></label>
    <label>副标题 / 工程名<input name="subtitle" value="<?= e(setting('subtitle', '')) ?>"></label>
    <label>电线计划总量（米）<input name="cable_target" type="number" step="1" min="0" value="<?= e(setting('cable_target', '0')) ?>"></label>
    <div class="panel-foot"><button class="btn primary" type="submit">保存设置</button></div>
  </form>
</section>

<!-- ---------------- 备注 ---------------- -->
<section class="panel" id="notes">
  <h2>现场备注 / 提醒 <small>看板右下角展示最新 8 条</small></h2>
  <form method="post" class="note-add">
    <input type="hidden" name="action" value="note_add">
    <input type="hidden" name="csrf" value="<?= e($CSRF) ?>">
    <input name="content" maxlength="255" placeholder="例如：3AP-02 电缆到货，明日敷设" required>
    <button class="btn primary" type="submit">添加备注</button>
  </form>
  <div class="note-list">
    <?php foreach ($notes as $n): ?>
      <form method="post" class="note-item">
        <input type="hidden" name="action" value="note_del">
        <input type="hidden" name="csrf" value="<?= e($CSRF) ?>">
        <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
        <span class="time"><?= e(substr($n['created_at'], 0, 16)) ?></span>
        <span class="txt"><?= e($n['content']) ?></span>
        <button class="btn tiny danger" type="submit" onclick="return confirm('删除这条备注？')">删除</button>
      </form>
    <?php endforeach; ?>
    <?php if (!$notes): ?><p class="muted">暂无备注</p><?php endif; ?>
  </div>
</section>

<?php endif; ?>

<footer class="a-foot">
  数据库：<code>pd_board</code>（E:\MySQL） · 密码修改见 <code>config.php</code> · 看板 <a href="index.php" target="_blank">index.php</a>
</footer>
</body>
</html>
