<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>订阅节点解析</title>
    <style nonce="{{ $nonce }}">
        :root{color-scheme:light dark;
            --bg:#f5f6fa;--surface:#ffffff;--surface-2:#f2f4f9;--border:#e4e8f1;--border-strong:#d3daea;
            --text:#18213a;--muted:#5d6a84;--primary:#3d63f2;--primary-weak:#e8edfe;--on-primary:#fff;
            --danger:#c23934;--ring:rgba(61,99,242,.28);--shadow:0 1px 2px rgba(16,24,40,.05),0 8px 24px -12px rgba(16,24,40,.12)}
        @media (prefers-color-scheme:dark){:root{
            --bg:#0d1220;--surface:#151c2e;--surface-2:#1c2438;--border:#273350;--border-strong:#34405f;
            --text:#e7ebf7;--muted:#94a0bb;--primary:#7292ff;--primary-weak:#1d2a4d;--on-primary:#0d1220;
            --danger:#ff7b74;--ring:rgba(114,146,255,.32);--shadow:0 1px 2px rgba(0,0,0,.4),0 10px 28px -14px rgba(0,0,0,.5)}}
        *{box-sizing:border-box}
        body{margin:0;background:var(--bg);color:var(--text);font:15px/1.65 system-ui,-apple-system,"Segoe UI",Roboto,"PingFang SC","Microsoft YaHei",sans-serif;-webkit-font-smoothing:antialiased}
        code,pre,.host,.badge{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace}
        a{color:var(--primary);text-decoration:none}a:hover{text-decoration:underline}
        button{font:inherit;cursor:pointer;border:0;border-radius:10px;padding:8px 14px;transition:background .15s,border-color .15s,transform .06s}
        button:active{transform:translateY(1px)}button:focus-visible,input:focus-visible,dialog:focus-visible{outline:2px solid var(--ring);outline-offset:2px}
        button:disabled{opacity:.5;cursor:default;transform:none}
        .btn-solid{background:var(--primary);color:var(--on-primary);font-weight:600}
        .btn-solid:hover{filter:brightness(1.08)}
        .btn-ghost{background:var(--surface);border:1px solid var(--border-strong);color:var(--text)}
        .btn-ghost:hover{border-color:var(--primary);color:var(--primary)}
        .btn-text{background:none;color:var(--primary);padding:4px 8px;font-size:.9em}
        [hidden]{display:none!important}

        .topbar{position:sticky;top:0;z-index:5;background:color-mix(in srgb,var(--bg) 82%,transparent);backdrop-filter:blur(10px);border-bottom:1px solid var(--border)}
        .topbar-inner{max-width:1060px;margin:0 auto;padding:14px 20px;display:flex;align-items:center;gap:12px}
        .brand{display:flex;align-items:center;gap:12px;min-width:0}
        .logo{flex:none;width:38px;height:38px;border-radius:11px;background:var(--primary-weak);color:var(--primary);display:grid;place-items:center}
        .brand h1{font-size:1.06rem;margin:0;line-height:1.3}
        .brand p{margin:0;font-size:.8rem;color:var(--muted)}
        .topbar .spacer{flex:1}

        main{max-width:1060px;margin:0 auto;padding:24px 20px 64px}
        .panel{background:var(--surface);border:1px solid var(--border);border-radius:16px;box-shadow:var(--shadow);padding:26px}
        .panel .lead{color:var(--muted);margin:8px 0 0}
        .gate{max-width:520px;margin:6vh auto 0;text-align:center}
        .gate svg{color:var(--primary)}
        .gate h2{margin:14px 0 4px;font-size:1.1rem}
        .gate .lead{margin:0 0 16px}
        .gate details{text-align:left;margin-top:16px;border-top:1px dashed var(--border);padding-top:12px}
        .gate summary{cursor:pointer;color:var(--muted);font-size:.9em}
        .field{margin-top:12px}
        .field label{display:block;font-size:.86em;color:var(--muted);margin-bottom:6px;text-align:left}
        input,textarea{width:100%;font:inherit;color:var(--text);background:var(--surface-2);border:1px solid var(--border-strong);border-radius:10px;padding:9px 12px;transition:border-color .15s}
        input:focus,textarea:focus{border-color:var(--primary);outline:none;box-shadow:0 0 0 3px var(--ring)}
        .gate .btn-solid{margin-top:14px;width:100%}

        .toolbar{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:14px}
        .toolbar input{flex:1;min-width:200px;width:auto}
        .chips{display:flex;gap:8px;flex-wrap:wrap}
        .chip{background:var(--surface);border:1px solid var(--border-strong);color:var(--muted);border-radius:999px;padding:5px 12px;font-size:.85em}
        .chip:hover{border-color:var(--primary);color:var(--primary)}
        .chip[aria-pressed="true"]{background:var(--primary-weak);border-color:var(--primary);color:var(--primary);font-weight:600}
        .statusbar{color:var(--muted);font-size:.9em;margin:0 0 14px}
        .statusbar b{color:var(--text)}

        .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:14px}
        .card{background:var(--surface);border:1px solid var(--border);border-radius:14px;box-shadow:var(--shadow);padding:16px;display:flex;flex-direction:column;gap:10px;transition:border-color .15s}
        .card:hover{border-color:var(--border-strong)}
        .card-head{display:flex;align-items:center;gap:8px;min-width:0}
        .badge{flex:none;font-size:.68rem;font-weight:700;letter-spacing:.04em;border-radius:6px;padding:3px 7px;background:var(--surface-2);color:var(--muted)}
        .badge.c0{background:#e8edfe;color:#3d63f2}.badge.c1{background:#e5f7ee;color:#12805c}.badge.c2{background:#fdf1e2;color:#b25e09}
        .badge.c3{background:#fde9ef;color:#c2357f}.badge.c4{background:#e9f3fd;color:#1170b3}.badge.c5{background:#f0eafc;color:#6d3fc0}
        @media (prefers-color-scheme:dark){
            .badge.c0{background:#1d2a4d;color:#8fa8ff}.badge.c1{background:#12312a;color:#4ecf9f}.badge.c2{background:#38260f;color:#f0a35a}
            .badge.c3{background:#391628;color:#f37bb4}.badge.c4{background:#12283b;color:#5cb1ef}.badge.c5{background:#251a3f;color:#b18cf5}}
        .card h3{margin:0;font-size:.95rem;overflow-wrap:anywhere;min-width:0}
        .host{margin:0;color:var(--muted);font-size:.85em;overflow-wrap:anywhere}
        .card-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:auto}
        .card-actions button{padding:6px 12px;font-size:.88em}
        pre{background:var(--surface-2);border:1px solid var(--border);border-radius:10px;padding:12px;font-size:.8rem;white-space:pre-wrap;overflow-wrap:anywhere;max-height:280px;overflow:auto;margin:0}

        .skeleton{height:132px;position:relative;overflow:hidden}
        .skeleton::before{content:"";position:absolute;inset:0;background:linear-gradient(100deg,transparent 30%,var(--surface-2) 50%,transparent 70%);animation:shine 1.4s infinite}
        @keyframes shine{from{transform:translateX(-100%)}to{transform:translateX(100%)}}
        .empty{grid-column:1/-1;text-align:center;color:var(--muted);background:var(--surface);border:1px dashed var(--border-strong);border-radius:14px;padding:40px 16px}
        .empty b{color:var(--text)}

        dialog{border:0;border-radius:16px;background:var(--surface);color:var(--text);box-shadow:var(--shadow);padding:22px;width:min(400px,calc(100vw - 32px))}
        dialog::backdrop{background:rgba(9,13,25,.55);backdrop-filter:blur(2px)}
        .modal-head{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:14px}
        .modal-head h3{margin:0;font-size:1rem;overflow-wrap:anywhere}
        .modal-head .close{background:var(--surface-2);color:var(--muted);border-radius:8px;padding:4px 10px}
        .modal-head .close:hover{color:var(--text)}
        #qrCanvas{display:block;width:min(280px,100%);height:auto;margin:0 auto;image-rendering:pixelated;border-radius:10px}
        .modal-hint{color:var(--muted);font-size:.86em;text-align:center;margin:12px 0}
        .linkbox{background:var(--surface-2);border:1px solid var(--border);border-radius:10px;padding:9px 11px;font-size:.78rem;overflow-wrap:anywhere;word-break:break-all;max-height:96px;overflow:auto}
        .modal-actions{display:flex;justify-content:center;gap:10px;margin-top:14px}
        .kv{display:flex;flex-direction:column;margin:0 0 6px}
        .krow{display:flex;gap:12px;padding:7px 0;border-bottom:1px dashed var(--border);align-items:baseline}
        .krow:last-child{border-bottom:0}
        .klabel{flex:none;width:86px;color:var(--muted);font-size:.84em}
        .kvalue{min-width:0;overflow-wrap:anywhere;word-break:break-all;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:.85rem}
        details.raw{margin:10px 0 2px}
        details.raw summary{cursor:pointer;color:var(--primary);font-size:.88em}
        details.raw pre{margin:8px 0 0}
        #detailModal{width:min(480px,calc(100vw - 32px))}
    </style>
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <div class="brand">
            <span class="logo" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 15.11a6 6 0 0 1 6.95 0"/><circle cx="12" cy="19" r="1" fill="currentColor" stroke="none"/></svg>
            </span>
            <div>
                <h1>订阅节点解析</h1>
                <p>查看节点配置 · 单节点导入</p>
            </div>
        </div>
        <div class="spacer"></div>
        <button id="refresh" class="btn-ghost" hidden>刷新</button>
    </div>
</header>
<main>
    <section id="gate" class="panel gate">
        <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        <h2 id="status" role="status">正在检查登录状态…</h2>
        <p class="lead" id="login" hidden><a href="/#/login">前往用户面板登录</a>，登录后重新打开本页。</p>
        <details id="connectBox" hidden>
            <summary>使用其他主题？手动连接现有登录</summary>
            <form id="connect" autocomplete="off">
                <div class="field">
                    <label for="token">用户登录凭据（auth_data，不是订阅地址）</label>
                    <input id="token" type="password" autocomplete="off" required>
                </div>
                <button type="submit" class="btn-solid">读取节点</button>
            </form>
        </details>
    </section>

    <section id="content" hidden>
        <div class="toolbar">
            <input id="search" type="search" placeholder="搜索节点名称、地址或协议…" aria-label="搜索节点">
            <div id="chips" class="chips" role="group" aria-label="按协议筛选"></div>
        </div>
        <p id="hint" class="statusbar" role="status"></p>
        <section id="nodes" class="grid" aria-label="订阅节点"></section>
    </section>
</main>

<dialog id="qrModal" aria-labelledby="qrTitle">
    <div class="modal-head">
        <h3 id="qrTitle"></h3>
        <button class="close" id="qrClose" aria-label="关闭">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </div>
    <canvas id="qrCanvas" role="img" aria-label="单节点导入二维码">请使用支持 Canvas 的浏览器查看二维码。</canvas>
    <p class="modal-hint">请使用支持此协议的客户端扫码导入。二维码包含节点凭据，请勿分享。</p>
    <code id="qrLink" class="linkbox"></code>
    <div class="modal-actions"><button id="qrCopy" class="btn-solid">复制导入链接</button></div>
</dialog>

<dialog id="detailModal" aria-labelledby="detailTitle">
    <div class="modal-head">
        <h3 id="detailTitle"></h3>
        <button class="close" id="detailClose" aria-label="关闭">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </div>
    <div class="kv" id="detailRows"></div>
    <details class="raw">
        <summary>原始配置（JSON）</summary>
        <pre id="detailJson"></pre>
    </details>
    <p class="modal-hint">导入链接包含节点凭据，请勿分享给他人。</p>
    <code id="detailLink" class="linkbox"></code>
    <div class="modal-actions">
        <button id="detailCopy" class="btn-ghost">复制导入链接</button>
        <button id="detailQr" class="btn-solid">显示二维码</button>
    </div>
</dialog>

<script nonce="{{ $nonce }}">
(() => {
    'use strict';
    const storageKey = 'VUE_NAIVE_ACCESS_TOKEN';
    const api = @json(request()->getBaseUrl() . '/api/v1/node-inspector');
    const urls = {nodes: `${api}/nodes`, qr: `${api}/qr`};
    const $ = id => document.getElementById(id);
    const gate = $('gate'), status = $('status'), login = $('login'), connectBox = $('connectBox'),
        form = $('connect'), input = $('token'), content = $('content'), hint = $('hint'),
        list = $('nodes'), chips = $('chips'), search = $('search'), refresh = $('refresh'),
        modal = $('qrModal'), qrTitle = $('qrTitle'), qrCanvas = $('qrCanvas'), qrLink = $('qrLink'), qrCopy = $('qrCopy'),
        detailModal = $('detailModal'), detailTitle = $('detailTitle'), detailRowsEl = $('detailRows'),
        detailJson = $('detailJson'), detailLink = $('detailLink'), detailCopy = $('detailCopy'), detailQr = $('detailQr');
    const PROTOCOL_LABELS = {ss: 'Shadowsocks', vmess: 'VMess', vless: 'VLESS', trojan: 'Trojan',
        hysteria: 'Hysteria', hysteria2: 'Hysteria2', hy2: 'Hysteria2', tuic: 'TUIC',
        anytls: 'AnyTLS', socks: 'SOCKS', socks5: 'SOCKS5', http: 'HTTP', https: 'HTTPS', mierus: 'Mieru'};
    const PARAM_LABELS = {type: '传输类型', security: 'TLS 模式', sni: 'SNI', servername: 'SNI', server_name: 'SNI',
        peer: 'SNI', host: '伪装域名', path: '路径', serviceName: 'gRPC 服务名', net: '传输协议',
        network: '传输协议', flow: '流控', fp: 'TLS 指纹', pbk: 'Reality 公钥', sid: 'Reality ShortID',
        spx: 'SpiderX', alpn: 'ALPN', insecure: '允许不安全', allowInsecure: '允许不安全', allow_insecure: '允许不安全',
        obfs: '混淆', 'obfs-password': '混淆密码', obfsParam: '混淆参数', mport: '端口跳跃', mode: '模式',
        aid: 'AlterID', tls: 'TLS', encryption: '加密', congestion_control: '拥塞控制',
        'udp-relay-mode': 'UDP 中继', upmbps: '上行 Mbps', downmbps: '下行 Mbps', profile: '配置名',
        protocol: '传输协议', extra: '扩展参数', header: '伪装类型'};
    const SKIP_KEYS = new Set(['server', 'add', 'ps', 'id', 'uuid', 'password', 'method', 'username',
        'auth', 'remarks', 'scopes', 'v', 'port']);
    const CRED_LABELS = [['uuid', 'UUID'], ['id', 'UUID'], ['method', '加密方法'], ['password', '密码'],
        ['username', '用户名'], ['auth', '认证']];
    let controller, currentAuth = '', authFromStorage = false;
    const filter = {query: '', protocol: 'all'};

    function storedAuth() {
        try {
            const item = JSON.parse(localStorage.getItem(storageKey));
            return item && (item.expire == null || item.expire > Date.now()) ? item.value : '';
        } catch (_) {
            return '';
        }
    }

    async function request(url, auth, signal, data) {
        const headers = {Accept: 'application/json', Authorization: auth};
        if (data) headers['Content-Type'] = 'application/json';
        const response = await fetch(url, {method: data ? 'POST' : 'GET', headers, signal,
            cache: 'no-store', credentials: 'same-origin', redirect: 'error', body: data ? JSON.stringify(data) : undefined});
        const body = await response.json().catch(() => ({}));
        if (!response.ok) {
            const unavailable = body.message === '当前账号的订阅不可用。';
            const expired = !unavailable && [401, 403].includes(response.status);
            throw Object.assign(new Error(expired ? '未登录或登录已过期。' : (response.status === 429 ? '请求过于频繁，请稍后再试。' : (body.message || '暂时无法读取节点数据。'))), {expired});
        }
        return body;
    }

    function element(tag, className, parent, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        parent.append(node);
        return node;
    }

    function clearQr() {
        qrTitle.textContent = qrLink.textContent = '';
        qrCopy.onclick = null;
        qrCopy.textContent = '复制导入链接';
        qrCanvas.width = 0;
        if (modal.open) modal.close();
    }

    function clearDetail() {
        detailTitle.textContent = detailJson.textContent = detailLink.textContent = '';
        detailRowsEl.replaceChildren();
        detailJson.parentElement.open = false;
        detailCopy.onclick = detailQr.onclick = null;
        detailCopy.textContent = '复制导入链接';
        if (detailModal.open) detailModal.close();
    }

    function clearSession() {
        controller?.abort();
        currentAuth = '';
        authFromStorage = false;
        list.replaceChildren();
        input.value = '';
        clearQr();
        clearDetail();
    }

    function showLogin(message) {
        clearSession();
        content.hidden = refresh.hidden = true;
        chips.replaceChildren();
        gate.hidden = false;
        login.hidden = connectBox.hidden = false;
        status.textContent = message;
    }

    function showSkeletons() {
        list.replaceChildren();
        for (let i = 0; i < 6; i++) element('div', 'card skeleton', list);
    }

    function protocolLabel(protocol) {
        return PROTOCOL_LABELS[protocol] || protocol.toUpperCase();
    }

    function badgeClass(protocol) {
        let sum = 0;
        for (const ch of protocol) sum += ch.charCodeAt(0);
        return `c${sum % 6}`;
    }

    function copyText(text, button, fallback) {
        const original = button.textContent;
        const done = message => {
            button.textContent = message;
            setTimeout(() => { button.textContent = original; }, 1400);
        };
        const selectManually = () => {
            if (!fallback) return done('复制失败');
            const range = document.createRange();
            range.selectNodeContents(fallback);
            const selection = getSelection();
            selection.removeAllRanges();
            selection.addRange(range);
            done('已选中，请手动复制');
        };
        if (navigator.clipboard?.writeText) {
            navigator.clipboard.writeText(text).then(() => done('已复制')).catch(selectManually);
        } else {
            selectManually();
        }
    }

    function drawQr(rows) {
        const unit = Math.max(3, Math.floor(560 / (rows.length + 8)));
        qrCanvas.width = qrCanvas.height = (rows.length + 8) * unit;
        const ctx = qrCanvas.getContext('2d');
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, qrCanvas.width, qrCanvas.height);
        ctx.fillStyle = '#000';
        rows.forEach((row, y) => [...row].forEach((cell, x) => {
            if (cell === '1') ctx.fillRect((x + 4) * unit, (y + 4) * unit, unit, unit);
        }));
    }

    function detailRows(node) {
        const rows = [];
        const push = (label, value) => {
            if (value === undefined || value === null || String(value).trim() === '') return;
            if (typeof value === 'object') value = JSON.stringify(value);
            if (value === 'tls' || value === 'reality') value = '启用';
            else if (value === '1' && /TLS|不安全|混淆/.test(label)) value = '启用';
            else if (value === '0' && /TLS|不安全|混淆/.test(label)) value = '关闭';
            rows.push([label, value]);
        };
        push('名称', node.name);
        push('协议', protocolLabel(node.protocol));
        push('地址', node.host);
        push('端口', node.port);
        const config = node.config || {};
        for (const [key, label] of CRED_LABELS) push(label, config[key]);
        const params = node.protocol === 'vmess' ? config : (config.parameters || {});
        for (const [key, value] of Object.entries(params)) {
            if (SKIP_KEYS.has(key)) continue;
            push(PARAM_LABELS[key] || key, value);
        }
        return rows;
    }

    function openDetail(node, auth, signal) {
        detailTitle.textContent = node.name;
        detailRowsEl.replaceChildren();
        for (const [label, value] of detailRows(node)) {
            const row = element('div', 'krow', detailRowsEl);
            element('span', 'klabel', row, label);
            element('span', 'kvalue', row, value);
        }
        detailJson.textContent = JSON.stringify(node.config, null, 2);
        detailLink.textContent = node.link;
        detailCopy.onclick = () => copyText(node.link, detailCopy, detailLink);
        detailQr.onclick = () => openQr(node, auth, signal);
        detailModal.showModal();
    }

    function openQr(node, auth, signal) {
        qrTitle.textContent = node.name;
        qrLink.textContent = node.link;
        qrCopy.onclick = () => copyText(node.link, qrCopy, qrLink);
        qrCanvas.getContext('2d').clearRect(0, 0, qrCanvas.width, qrCanvas.height);
        modal.showModal();
        request(urls.qr, auth, signal, {link: node.link}).then(({rows}) => {
            if (signal.aborted) return;
            drawQr(rows);
        }).catch(error => {
            if (signal.aborted) return;
            if (error.expired) {
                showLogin(error.message);
            } else {
                clearQr();
                hint.textContent = error.message || '无法生成二维码，请复制链接手动导入。';
            }
        });
    }

    function renderNode(node, auth, signal) {
        const card = element('article', 'card', list);
        card.dataset.protocol = node.protocol;
        card.dataset.search = `${node.name} ${node.host} ${node.protocol} ${protocolLabel(node.protocol)}`.toLowerCase();

        const head = element('div', 'card-head', card);
        element('span', `badge ${badgeClass(node.protocol)}`, head, protocolLabel(node.protocol));
        element('h3', null, head, node.name);
        element('p', 'host', card, `${node.host} · 端口 ${node.port}`);

        const actions = element('div', 'card-actions', card);
        const copy = element('button', 'btn-ghost', actions, '复制链接');
        copy.onclick = () => copyText(node.link, copy);
        const qr = element('button', 'btn-solid', actions, '二维码');
        qr.onclick = () => openQr(node, auth, signal);
        const detail = element('button', 'btn-text', actions, '查看详情');
        detail.onclick = () => openDetail(node, auth, signal);
    }

    function buildChips(nodes) {
        chips.replaceChildren();
        const counts = new Map();
        for (const node of nodes) counts.set(node.protocol, (counts.get(node.protocol) || 0) + 1);
        const make = (key, label, count) => {
            const chip = element('button', 'chip', chips, `${label} ${count}`);
            chip.dataset.key = key;
            chip.setAttribute('aria-pressed', String(filter.protocol === key));
            chip.onclick = () => {
                filter.protocol = key;
                for (const other of chips.children) other.setAttribute('aria-pressed', String(other.dataset.key === key));
                applyFilter();
            };
        };
        make('all', '全部', nodes.length);
        for (const [protocol, count] of [...counts.entries()].sort((a, b) => b[1] - a[1])) make(protocol, protocolLabel(protocol), count);
    }

    function applyFilter() {
        let visible = 0;
        for (const card of list.children) {
            if (card.classList.contains('skeleton') || card.classList.contains('empty')) continue;
            const ok = (filter.protocol === 'all' || card.dataset.protocol === filter.protocol)
                && (!filter.query || card.dataset.search.includes(filter.query));
            card.hidden = !ok;
            if (ok) visible++;
        }
        const empty = list.querySelector('.empty');
        if (visible === 0 && !empty) {
            const box = element('div', 'empty', list);
            box.append('没有匹配的节点。');
            const retry = element('button', 'btn-text', box, '清除筛选');
            retry.onclick = () => {
                filter.query = '';
                filter.protocol = 'all';
                search.value = '';
                for (const other of chips.children) other.setAttribute('aria-pressed', String(other.dataset.key === 'all'));
                applyFilter();
            };
        } else if (visible > 0 && empty) {
            empty.remove();
        }
    }

    async function load(auth, fromStorage = false) {
        if (typeof auth !== 'string' || !/^Bearer [\x21-\x7e]+$/i.test(auth)) {
            showLogin('未检测到有效的用户面板登录。');
            return;
        }
        clearSession();
        controller = new AbortController();
        const {signal} = controller;
        currentAuth = auth;
        authFromStorage = fromStorage === true;
        gate.hidden = true;
        content.hidden = false;
        refresh.hidden = false;
        refresh.disabled = true;
        filter.query = '';
        filter.protocol = 'all';
        search.value = '';
        hint.textContent = '正在读取并解析订阅…';
        showSkeletons();
        try {
            const {nodes, skipped} = await request(urls.nodes, auth, signal);
            if (signal.aborted) return;
            list.replaceChildren();
            nodes.forEach(node => renderNode(node, auth, signal));
            buildChips(nodes);
            applyFilter();
            hint.textContent = nodes.length
                ? `共 ${nodes.length} 个可导入节点` + (skipped ? `，已跳过 ${skipped} 条无效或不支持的链接` : '') + '。'
                : '该订阅中没有可导入的节点。';
        } catch (error) {
            if (signal.aborted) return;
            list.replaceChildren();
            if (error.expired) showLogin(error.message);
            else {
                hint.textContent = error.message || '读取失败。';
                const box = element('div', 'empty', list);
                box.append(error.message || '读取失败，请刷新重试。');
            }
        } finally {
            if (!signal.aborted) refresh.disabled = false;
        }
    }

    refresh.onclick = () => load(currentAuth, authFromStorage, authFromStorage);
    search.oninput = () => {
        filter.query = search.value.trim().toLowerCase();
        applyFilter();
    };
    $('qrClose').onclick = () => modal.close();
    modal.addEventListener('click', event => {
        if (event.target === modal) modal.close();
    });
    $('detailClose').onclick = () => detailModal.close();
    detailModal.addEventListener('click', event => {
        if (event.target === detailModal) detailModal.close();
    });

    form.onsubmit = event => {
        event.preventDefault();
        let auth = input.value.trim();
        input.value = '';
        if (auth && !/^Bearer /i.test(auth)) auth = `Bearer ${auth}`;
        load(auth);
    };
    window.addEventListener('storage', event => {
        if (event.storageArea === localStorage && (event.key === storageKey || event.key === null)) {
            load(storedAuth(), true);
        }
    });
    window.addEventListener('focus', () => {
        if (!authFromStorage) return;
        const auth = storedAuth();
        if (auth !== currentAuth) load(auth, true);
    });
    window.addEventListener('pagehide', clearSession);
    window.addEventListener('pageshow', event => {
        if (event.persisted) load(storedAuth(), true);
    });
    load(storedAuth(), true);
})();
</script>
</body>
</html>
