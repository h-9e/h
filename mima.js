/* ============================================================
   Yi 知识系统 · 登录校验  v20261221
   账号 Yi / 密码 0823 → 首页 guohe.html
   ============================================================ */
(function () {
    var ACCOUNT = 'Yi';
    var PASSWORD = '0823';
    var TARGET = 'guohe.html';
    var bound = false;

    function tip(msg) {
        var el = document.getElementById('loginTip');
        if (el) {
            el.textContent = msg || '';
            return;
        }
        if (msg) alert(msg);
    }

    function shake() {
        var form = document.getElementById('loginForm');
        if (!form) return;
        form.animate(
            [
                { transform: 'translateX(0)' },
                { transform: 'translateX(-7px)' },
                { transform: 'translateX(6px)' },
                { transform: 'translateX(-3px)' },
                { transform: 'translateX(0)' }
            ],
            { duration: 260, easing: 'ease-out' }
        );
    }

    function verify(event) {
        if (event && event.preventDefault) event.preventDefault();

        // 兼容旧的 window.event 取值方式
        if (!event) event = window.event;

        var uEl = document.getElementById('username');
        var pEl = document.getElementById('password');
        var btn = document.getElementById('loginBtn');

        var username = uEl ? uEl.value.trim() : '';
        var password = pEl ? pEl.value.trim() : '';

        if (!username) {
            tip('请填写账号');
            if (uEl) uEl.focus();
            shake();
            return false;
        }
        if (!password) {
            tip('请填写密码');
            if (pEl) pEl.focus();
            shake();
            return false;
        }

        if (username === ACCOUNT && password === PASSWORD) {
            tip('');
            if (btn) {
                btn.disabled = true;
                btn.textContent = '正在进入…';
            }
            try {
                sessionStorage.setItem('yi-login', '1');
            } catch (e) { /* 隐私模式忽略 */ }
            window.location.href = TARGET;
            return true;
        }

        tip('账号或密码不正确');
        shake();
        if (pEl) {
            pEl.value = '';
            pEl.focus();
        }
        if (event && event.preventDefault) event.preventDefault();
        return false;
    }

    function bind() {
        if (bound) return;
        bound = true;

        var form = document.getElementById('loginForm');
        if (form) form.addEventListener('submit', verify);

        // 输入时清掉错误提示
        ['username', 'password'].forEach(function (id) {
            var el = document.getElementById(id);
            if (!el) return;
            el.addEventListener('input', function () {
                if (el.value) tip('');
            });
        });
    }

    // 兼容旧的 inline onclick="mima()"
    window.mima = verify;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bind);
    } else {
        bind();
    }
})();
