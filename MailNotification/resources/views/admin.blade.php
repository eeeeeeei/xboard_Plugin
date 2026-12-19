<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="same-origin">
    <title>邮件通知配置</title>
    <style>
        :root{color-scheme:light dark;--bg:#f8fafc;--panel:#fff;--text:#0f172a;--muted:#64748b;--border:#e2e8f0;--accent:#2563eb}*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--text);font:14px/1.6 system-ui,sans-serif}main{max-width:1000px;margin:40px auto;padding:0 20px 60px}h1{font-size:26px;margin:0}h2{font-size:18px;margin:0 0 12px}p{color:var(--muted)}section{background:var(--panel);border:1px solid var(--border);border-radius:12px;padding:24px;margin:20px 0}label{display:block;margin:14px 0 6px;font-weight:500}input,textarea,button{font:inherit}input[type=email],input[type=text],input[type=password],textarea{width:100%;padding:10px 12px;background:var(--panel);color:var(--text);border:1px solid var(--border);border-radius:7px}textarea{resize:vertical;min-height:180px}button{cursor:pointer;padding:9px 16px;border-radius:7px;border:1px solid var(--border);background:var(--panel);color:var(--text)}button.primary{background:var(--accent);border-color:var(--accent);color:white}button:disabled{opacity:.5;cursor:wait}.row{display:flex;gap:10px;margin:10px 0;align-items:center}.row input{flex:1;min-width:0}.switch{display:flex;align-items:center;gap:10px}input[type=checkbox]{width:18px;height:18px;accent-color:var(--accent)}code{display:inline-block;background:var(--bg);padding:3px 7px;border-radius:4px;margin:3px;word-break:break-all}#message{white-space:pre-wrap;overflow-wrap:anywhere;padding:12px 0}#message.error{color:#dc2626}#message.success{color:#15803d}[hidden]{display:none!important}@media(prefers-color-scheme:dark){:root{--bg:#0f172a;--panel:#172033;--text:#f1f5f9;--muted:#94a3b8;--border:#334155}}@media(max-width:600px){main{margin-top:20px}section{padding:16px}.row{flex-wrap:wrap}}
    </style>
</head>
<body>
<main>
    <h1>邮件通知配置</h1>
    <p>管理通知收件人和邮件模板。插件总开关请在后台「插件管理」中设置。</p>
    <div id="message" role="status" aria-live="polite"></div>
    <section id="login" hidden>
        <h2>管理员身份验证</h2>
        <p>请先在同一站点登录后台后刷新本页，或输入管理员访问令牌。令牌仅用于本页请求，不会写入地址或另行保存。</p>
        <label for="token">管理员访问令牌</label><input id="token" type="password" autocomplete="off">
        <button type="button" id="connect">加载配置</button>
    </section>
    <form id="settings" hidden>
        <section>
            <h2>通知收件人</h2>
            <p>最多 100 个邮箱，重复邮箱会自动合并；删除所有收件人后不发送通知。</p>
            <div id="recipients"></div>
            <button type="button" id="add">添加收件人</button>
        </section>
        <div id="events"></div>
        <section>
            <h2>模板变量</h2>
            <p>填写纯文本，使用下列占位符。对应事件没有的变量会替换为空；订单金额单位为元。</p>
            <div id="variables"></div>
        </section>
        <button class="primary" id="save" type="submit">保存配置</button>
    </form>
    <noscript>此配置页面需要启用 JavaScript。</noscript>
</main>
<script>
(() => {
    'use strict';
    const endpoint = '/admin/plugins/mail-notification/config';
    const events = {ticket_created:'工单创建',ticket_admin_reply:'管理员回复',order_completed:'订单完成（已开通）'};
    const form = document.getElementById('settings');
    const message = document.getElementById('message');
    let token = '';
    try {
        const saved = JSON.parse(localStorage.getItem('XBOARD_ACCESS_TOKEN') || 'null');
        if (saved && (!saved.expire || saved.expire > Date.now())) token = saved.value || '';
    } catch (_) {}
    function status(text, error = false) {
        message.textContent = text;
        message.className = error ? 'error' : 'success';
    }
    async function request(method, data) {
        const response = await fetch(endpoint, {
            method, credentials:'omit', headers:{Accept:'application/json', Authorization:token, 'Content-Type':'application/json'},
            ...(data ? {body:JSON.stringify(data)} : {})
        });
        const result = await response.json();
        if (!response.ok) {
            if (response.status === 401 || response.status === 403) {
                form.hidden = true;
                document.getElementById('login').hidden = false;
            }
            throw new Error(result.errors ? Object.values(result.errors).flat().join('\n') : result.message || '请求失败');
        }
        return result;
    }
    function addRecipient(value = '') {
        if (document.querySelectorAll('.recipient').length >= 100) return;
        const row = document.createElement('div'); row.className = 'row';
        const input = document.createElement('input'); input.type = 'email'; input.className = 'recipient'; input.value = value; input.required = true; input.maxLength = 254; input.setAttribute('aria-label', '收件人邮箱'); input.placeholder = 'admin@example.com';
        const remove = document.createElement('button'); remove.type = 'button'; remove.textContent = '删除'; remove.onclick = () => row.remove();
        row.append(input, remove); document.getElementById('recipients').append(row);
    }
    for (const [event, title] of Object.entries(events)) {
        const section = document.createElement('section');
        const heading = document.createElement('h2'); heading.textContent = title; section.append(heading);
        const label = document.createElement('label'); label.className = 'switch';
        const toggle = document.createElement('input'); toggle.type = 'checkbox'; toggle.id = event + '_enabled'; label.append(toggle, '开启此事件通知'); section.append(label);
        for (const [suffix, text] of [['subject', '邮件主题'], ['body', '邮件正文（支持多行）']]) {
            const id = event + '_' + suffix;
            const fieldLabel = document.createElement('label'); fieldLabel.htmlFor = id; fieldLabel.textContent = text;
            const field = document.createElement(suffix === 'body' ? 'textarea' : 'input');
            if (suffix === 'subject') field.type = 'text';
            field.id = id; field.required = true; field.maxLength = suffix === 'body' ? 20000 : 255;
            section.append(fieldLabel, field);
        }
        document.getElementById('events').append(section);
    }
    for (const name of ['ticket_id','ticket_subject','reply_content','user_id','user_email','order_id','order_no','order_amount','app_name','app_url','event_time']) {
        const code = document.createElement('code'); code.textContent = '{' + '{' + name + '}' + '}'; document.getElementById('variables').append(code);
    }
    async function load() {
        status('正在加载…');
        try {
            const {data} = await request('GET');
            document.getElementById('recipients').replaceChildren();
            data.recipients.forEach(addRecipient);
            for (const event of Object.keys(events)) {
                document.getElementById(event + '_enabled').checked = data[event + '_enabled'];
                for (const suffix of ['subject', 'body']) document.getElementById(event + '_' + suffix).value = data[event + '_' + suffix];
            }
            document.getElementById('login').hidden = true; form.hidden = false; status('');
        } catch (error) { status(error.message, true); }
    }
    document.getElementById('add').onclick = () => addRecipient();
    document.getElementById('connect').onclick = () => { token = document.getElementById('token').value.trim(); document.getElementById('token').value = ''; load(); };
    form.onsubmit = async event => {
        event.preventDefault();
        const data = {recipients:Array.from(document.querySelectorAll('.recipient'), input => input.value.trim())};
        for (const name of Object.keys(events)) {
            data[name + '_enabled'] = document.getElementById(name + '_enabled').checked;
            for (const suffix of ['subject', 'body']) data[name + '_' + suffix] = document.getElementById(name + '_' + suffix).value;
        }
        const save = document.getElementById('save'); save.disabled = true;
        try { const result = await request('PUT', data); status(result.message); }
        catch (error) { status(error.message, true); }
        finally { save.disabled = false; }
    };
    load();
})();
</script>
</body>
</html>
