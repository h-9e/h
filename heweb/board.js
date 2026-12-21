/* 配电箱 · 电线用量看板 —— 前端渲染与自动刷新 */
(function () {
  const ROOT = document.getElementById('board');
  const REFRESH_MS = 20000;
  let timer = null;
  let lastOk = 0;

  const nf = new Intl.NumberFormat('zh-CN');

  // 生成环形仪表 SVG
  function ring(percent, from, to, id, center) {
    const r = 52, C = 2 * Math.PI * r;
    const p = Math.max(0, Math.min(100, Number(percent) || 0));
    const offset = C * (1 - p / 100);
    return `<div class="ring" style="--glow2:${to}66">
      <svg viewBox="0 0 120 120">
        <defs>
          <linearGradient id="${id}" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0%" stop-color="${from}"/>
            <stop offset="100%" stop-color="${to}"/>
          </linearGradient>
        </defs>
        <circle class="track" cx="60" cy="60" r="${r}" fill="none" stroke-width="9"/>
        <circle class="prog" cx="60" cy="60" r="${r}" fill="none" stroke-width="9"
                stroke="url(#${id})" stroke-dasharray="${C.toFixed(2)}"
                stroke-dashoffset="${C.toFixed(2)}" data-off="${offset.toFixed(2)}"
                transform="rotate(-90 60 60)"/>
      </svg>
      <div class="ring-center" data-center>${center || ''}</div>
    </div>`;
  }

  function typeCard(t, i) {
    const center = `<div class="num">${nf.format(t.qty)}<span class="unit">台</span></div>
      <div class="sub">已完成 ${t.pct}%</div>`;
    return `<section class="card type" style="--glow:${t.color_to}33">
      <div class="card-head"><span class="t">${esc(t.name)}</span></div>
      ${ring(t.pct, t.color_from, t.color_to, 'g' + i, center)}
      <div class="type-foot">
        <span>计划 <b>${nf.format(t.target_qty)}</b> 台</span>
        <span>未装 <b>${nf.format(Math.max(0, t.target_qty - t.qty))}</b> 台</span>
      </div>
    </section>`;
  }

  function sumCard(b) {
    return `<section class="card sum" style="--glow:rgba(167,139,250,.28)">
      <div class="card-head">
        <span class="t">配电箱合计</span>
        <span class="badge">安装进度 ${b.install_pct}%</span>
      </div>
      <div class="sum-body">
        ${ring(b.install_pct, '#a78bfa', '#f472b6', 'gSum')}
        <div class="sum-numbers">
          <div class="big">${nf.format(b.qty)}<span class="unit">台</span></div>
          <div class="kv">
            <div><span class="k">已安装</span><span class="v" style="color:#86efac">${nf.format(b.installed)}</span></div>
            <div><span class="k">待安装</span><span class="v" style="color:#fbbf24">${nf.format(b.pending)}</span></div>
            <div><span class="k">计划</span><span class="v">${nf.format(b.target)}</span></div>
          </div>
        </div>
      </div>
    </section>`;
  }

  function cableCard(c) {
    return `<section class="card cable" style="--glow:rgba(56,189,248,.26)">
      <div class="card-head">
        <span class="t">电线已用量</span>
        <span class="badge">计划 ${nf.format(c.target)} m</span>
      </div>
      <div class="cable-body">
        <div class="cable-main">
          <span class="big">${nf.format(c.meters)}</span><span class="unit">米</span>
          <span class="pct">${c.pct}%</span>
        </div>
        <div class="bar"><i data-w="${c.pct}"></i></div>
        <div class="cable-meta">
          <span>已用 <b>${nf.format(c.meters)}</b> m</span>
          <span>剩余额度 <b>${nf.format(c.remain)}</b> m</span>
        </div>
      </div>
    </section>`;
  }

  function specsCard(c) {
    const rows = (c.specs || []).map((s, i) => {
      const palette = [
        ['#22d3ee', '#818cf8'], ['#34d399', '#a3e635'], ['#fbbf24', '#fb7185'],
        ['#f472b6', '#a855f7'], ['#60a5fa', '#22d3ee'], ['#f59e0b', '#fbbf24']
      ][i % 6];
      return `<div class="spec-row">
        <span class="nm">${esc(s.spec)}</span>
        <span class="bar spec-colors" style="--s1:${palette[0]};--s2:${palette[1]}"><i data-w="${s.bar}"></i></span>
        <span class="meters">${nf.format(s.meters)}<small>m · ${s.share}%</small></span>
      </div>`;
    }).join('');
    return `<section class="card specs" style="--glow:rgba(52,211,153,.2)">
      <div class="card-head">
        <span class="t">各规格电线用量</span>
        <span class="badge">按用量排序</span>
      </div>
      <div class="specs-body">${rows || '<div class="empty">暂无电线记录</div>'}</div>
    </section>`;
  }

  function notesCard(notes) {
    const list = (notes || []).map(n => {
      const d = (n.created_at || '').slice(5, 16);
      return `<div class="note">
        <span class="tag">备注</span>
        <span class="txt">${esc(n.content)}</span>
        <span class="time">${d}</span>
      </div>`;
    }).join('');
    return `<section class="card notes" style="--glow:rgba(251,191,36,.18)">
      <div class="card-head">
        <span class="t">现场备注 / 提醒</span>
        <span class="badge">最新 ${(notes || []).length} 条</span>
      </div>
      <div class="notes-body">${list || '<div class="empty">暂无备注，可在后台添加</div>'}</div>
    </section>`;
  }

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, m => (
      { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]
    ));
  }

  function render(d) {
    document.getElementById('boardTitle').textContent = d.title || '配电箱 · 电线用量看板';
    document.getElementById('boardSubtitle').textContent = d.subtitle || '';
    document.title = d.title || '配电箱 · 电线用量看板';

    const types = d.boxes.types.map(typeCard).join('');
    ROOT.innerHTML = types + sumCard(d.boxes) + cableCard(d.cable) + specsCard(d.cable) + notesCard(d.notes);

    // 环形进度动画
    requestAnimationFrame(() => {
      ROOT.querySelectorAll('.prog').forEach(el => {
        el.style.strokeDashoffset = el.dataset.off;
      });
      ROOT.querySelectorAll('.bar > i').forEach(el => {
        el.style.width = (el.dataset.w || 0) + '%';
      });
    });

    document.getElementById('updatedAt').textContent = '数据更新：' + (d.now || '');
    lastOk = Date.now();
  }

  function showError(msg, detail) {
    ROOT.innerHTML = `<div class="error">⚠ ${esc(msg)}<small>${esc(detail || '')}</small></div>`;
    const st = document.getElementById('netState');
    st.textContent = '● 连接中断';
    st.classList.add('off');
  }

  async function load() {
    try {
      const res = await fetch('api.php?_=' + Date.now(), { cache: 'no-store' });
      const d = await res.json();
      if (!res.ok || d.error) {
        showError(d.error || '接口返回异常', d.detail || ('HTTP ' + res.status));
        return;
      }
      render(d);
      const st = document.getElementById('netState');
      st.textContent = '● 已连接';
      st.classList.remove('off');
    } catch (err) {
      showError('无法连接后台服务', String(err));
    }
  }

  // 时钟
  function clock() {
    const now = new Date();
    const w = ['日', '一', '二', '三', '四', '五', '六'][now.getDay()];
    document.getElementById('clockTime').textContent =
      String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0');
    document.getElementById('clockDate').textContent =
      `${now.getMonth() + 1}月${now.getDate()}日 周${w}`;
  }

  // 全屏
  function toggleFs() {
    if (!document.fullscreenElement) {
      (document.documentElement.requestFullscreen || function () {})
        .call(document.documentElement).catch(() => {});
    } else {
      document.exitFullscreen && document.exitFullscreen();
    }
  }

  document.getElementById('fsBtn').addEventListener('click', toggleFs);
  document.getElementById('refreshBtn').addEventListener('click', load);
  document.addEventListener('fullscreenchange', () => {
    document.getElementById('fsBtn').textContent = document.fullscreenElement ? '退出全屏' : '全屏';
  });

  // 只有在页面可见时才轮询，省资源
  function schedule() {
    clearInterval(timer);
    timer = setInterval(() => {
      if (document.visibilityState === 'visible') load();
    }, REFRESH_MS);
  }
  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') load();
  });

  clock();
  setInterval(clock, 1000);
  load();
  schedule();
})();
