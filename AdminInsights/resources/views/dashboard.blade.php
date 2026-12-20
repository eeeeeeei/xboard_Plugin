<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>运营洞察 · XBoard</title>
    <style>
        :root{color-scheme:light dark;--bg:#f4f7fb;--panel:#fff;--soft:#f8fafc;--text:#1d2939;--muted:#59677a;--line:#dce4ef;--accent:#2563eb;--accent-hover:#1d4ed8;--danger:#b42318;--green:#087968;--shadow:0 6px 20px #152c4d0a}
        *{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--text);font:14px/1.55 Geist,system-ui,-apple-system,"Segoe UI",sans-serif}main{width:min(1360px,100% - 40px);margin:36px auto 60px}h1,h2,h3,p{margin:0}h1{font-size:30px;line-height:1.2}h2{font-size:18px}h3{font-size:15px}p,small,.muted{color:var(--muted)}small,.hint{font-size:12px}.eyebrow{color:var(--accent);font-weight:650;font-size:12px}.intro{margin-top:7px}.panel,.metric{min-width:0;background:var(--panel);border:1px solid var(--line);border-radius:12px;box-shadow:var(--shadow);padding:18px}.stack{display:grid;gap:16px;margin-top:16px}.row{display:flex;flex-wrap:wrap;gap:8px 12px;align-items:center}.spread{justify-content:space-between}.panel-title{margin-bottom:10px}.field{display:grid;gap:5px;min-width:0}.field label{font-weight:600}.filters{display:grid;grid-template-columns:repeat(2,minmax(210px,1.35fr)) repeat(4,minmax(104px,1fr));gap:12px}.actions{margin-top:12px}.token-input{flex:1 1 260px}.badge{display:inline-block;background:var(--soft);border:1px solid var(--line);border-radius:999px;color:var(--muted);padding:4px 10px;overflow-wrap:anywhere}.status{border-left:3px solid var(--accent);padding:8px 12px;white-space:pre-line;overflow-wrap:anywhere}.error{color:var(--danger);border-color:var(--danger)}
        input,select,button{font:inherit;color:inherit;background:var(--panel);border:1px solid var(--line);border-radius:7px;min-height:38px;padding:7px 10px}input,select{width:100%;min-width:0}button{cursor:pointer;font-weight:600}button:hover:not(:disabled){background:var(--soft)}button:disabled,fieldset:disabled{opacity:.6;cursor:not-allowed}fieldset{border:0;margin:0;padding:0;min-width:0}button.primary{color:#fff;background:var(--accent);border-color:var(--accent)}button.primary:hover:not(:disabled){background:var(--accent-hover)}button:focus-visible,input:focus-visible,select:focus-visible,summary:focus-visible{outline:2px solid var(--accent);outline-offset:2px}
        .metrics{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}.metric{padding:14px 16px}.metric dt{color:var(--muted);font-weight:600}.metric dd{margin:0}.metric output{display:block;font-size:clamp(20px,2.4vw,27px);font-weight:650;font-variant-numeric:tabular-nums;overflow-wrap:anywhere}.metric small{display:block;margin-top:3px;overflow-wrap:anywhere}
        .pair{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.legend{display:flex;flex-wrap:wrap;gap:4px 14px;min-height:22px;margin-top:6px;color:var(--muted);font-size:12px}.legend span{display:inline-flex;align-items:center;gap:6px}.legend i{width:12px;height:3px;background:var(--legend-color);border-radius:2px}.plot{min-width:0;margin-top:8px;height:240px;position:relative}.plot canvas{display:block;width:100%;height:100%}.plot .empty{position:absolute;inset:0;display:grid;place-items:center;background:var(--soft);border-radius:8px}
        .table-wrap{overflow:auto;border:1px solid var(--line);border-radius:8px}.table-wrap:focus-visible{outline:2px solid var(--accent)}table{width:100%;border-collapse:collapse;font-variant-numeric:tabular-nums}th,td{padding:10px 12px;border-bottom:1px solid var(--line);text-align:left;white-space:nowrap}th{background:var(--soft);font-size:12px;color:var(--muted)}td:first-child{min-width:120px;max-width:320px;white-space:normal;overflow-wrap:anywhere}tbody tr:last-child td{border-bottom:0}td small{display:block}.num{text-align:right}.empty{text-align:center;color:var(--muted);padding:18px}.share{display:flex;justify-content:flex-end;align-items:center;gap:7px}.share progress{width:64px;height:8px;accent-color:var(--accent)}.share span{min-width:49px}.pagination{margin-top:12px}.pagination select,.export-fields select{width:auto}.export-fields label{font-weight:600}.freshness{margin-top:8px}.notes ul{margin:9px 0 0;padding-left:22px;color:var(--muted)}.notes li+li{margin-top:4px}summary{cursor:pointer;font-weight:650}[hidden]{display:none!important}
        @media(prefers-color-scheme:dark){:root{--bg:#101828;--panel:#182230;--soft:#202c3e;--text:#e4e7ec;--muted:#aab8ca;--line:#36445a;--accent:#548aff;--accent-hover:#376edb;--danger:#ff9890;--green:#58d4bd;--shadow:0 6px 20px #0002}}
        @media(max-width:980px){.filters{grid-template-columns:repeat(4,minmax(0,1fr))}.filters .time-field{grid-column:span 2}}
        @media(max-width:900px){.rank-pair{grid-template-columns:minmax(0,1fr)}}
        @media(max-width:700px){main{width:calc(100% - 24px);margin-top:24px}.metrics{grid-template-columns:repeat(2,minmax(0,1fr))}.pair{grid-template-columns:minmax(0,1fr)}.panel{padding:14px}.plot{height:215px}}
        @media(max-width:440px){.filters{grid-template-columns:repeat(2,minmax(0,1fr))}.filters .field{grid-column:span 1}.filters .time-field{grid-column:1/-1}.metric{padding:11px 12px}}
    </style>
</head>
<body>
<main>
    <header class="row spread">
        <div><p class="eyebrow">XBoard 管理后台</p><h1>运营洞察</h1><p class="intro">查看在线采样、流量、订单收入、建单转化、注册与佣金统计。</p></div>
        <span class="badge" id="zone">服务器时区：待读取</span>
    </header>

    <section class="panel stack" aria-labelledby="auth-title">
        <div><h2 id="auth-title">管理员身份验证</h2><p class="hint" id="auth-hint">可使用同站后台登录状态，或输入 Sanctum 管理员访问令牌。手动输入的令牌仅保存在当前页面内存中。</p></div>
        <form id="auth" class="row" method="post" autocomplete="off">
            <div class="field token-input"><label for="token">管理员访问令牌</label><input id="token" type="password" autocomplete="off" autocapitalize="off" spellcheck="false" required aria-describedby="auth-hint"></div>
            <button type="submit" class="primary">使用令牌</button>
            <button type="button" id="read-login">重新读取后台登录</button>
            <button type="button" id="clear-token">清除本页令牌</button>
        </form>
        <p id="status" class="status" role="status" aria-live="polite">等待读取管理员登录状态…</p>
    </section>

    <section class="panel stack" aria-labelledby="filter-title">
        <div><h2 id="filter-title">统计筛选</h2><p class="hint">起止时间使用报表时区，包含开始时间、不包含结束时间。查询全部统计时，已归档流量的历史边界和趋势分桶须对齐 UTC 整小时；仅查注册或佣金不受此限制。</p></div>
        <form id="filters">
            <fieldset id="filter-fields" disabled>
                <div class="filters">
                    <div class="field time-field"><label for="start">开始时间</label><input id="start" type="datetime-local" step="1" required></div>
                    <div class="field time-field"><label for="end">结束时间</label><input id="end" type="datetime-local" step="1" required></div>
                    <div class="field"><label for="scope">报表范围</label><select id="scope"><option value="all">全部统计</option><option value="registrations">仅注册统计</option><option value="commissions">仅佣金统计</option></select></div>
                    <div class="field"><label for="interval">时间粒度</label><select id="interval"><option value="hour">按小时</option><option value="day" selected>按天</option><option value="week">按周</option><option value="month">按月</option></select></div>
                    <div class="field"><label for="user_id">用户 ID</label><input id="user_id" type="text" inputmode="numeric" pattern="[0-9]+" placeholder="可选" autocomplete="off"></div>
                    <div class="field"><label for="node_id">节点 ID</label><input id="node_id" type="text" inputmode="numeric" pattern="[0-9]+" placeholder="可选" autocomplete="off"></div>
                    <div class="field"><label for="commission_type">佣金关联订单类型</label><select id="commission_type"><option value="">全部类型</option><option value="1">新购</option><option value="2">续费</option><option value="3">升级</option><option value="4">流量重置</option></select></div>
                    <div class="field"><label for="invite_user_id">邀请人／收款人 ID</label><input id="invite_user_id" type="text" inputmode="numeric" pattern="[0-9]+" placeholder="可选" autocomplete="off"></div>
                    <div class="field"><label for="payment_id">订单支付渠道 ID</label><input id="payment_id" type="text" inputmode="numeric" pattern="[0-9]+" placeholder="可选" autocomplete="off"></div>
                </div>
                <div class="row spread actions">
                    <div class="row" role="group" aria-label="快捷日期">
                        <button type="button" data-range="today">今天</button><button type="button" data-range="seven" title="含今天及之前六个服务器自然日">近 7 天</button><button type="button" data-range="month">本月</button>
                    </div>
                    <button class="primary" type="submit">刷新报表</button>
                </div>
            </fieldset>
        </form>
    </section>

    <div id="results" class="stack" hidden>
        <section aria-labelledby="overview-title">
            <div class="row spread panel-title"><h2 id="overview-title">关键指标</h2><p id="report-range" class="muted"></p></div>
            <dl class="metrics" data-scope="all">
                <div class="metric"><dt>当前在线</dt><dd><output id="online_current"></output><small>近 10 分钟流量活跃用户</small></dd></div>
                <div class="metric"><dt>采样峰值</dt><dd><output id="online_peak"></output><small>所选区间内的最高采样值</small></dd></div>
                <div class="metric"><dt>历史去重在线</dt><dd><output id="online_unique"></output><small>所选区间在线用户去重</small></dd></div>
                <div class="metric"><dt>节点原始流量</dt><dd><output id="node_total"></output><small id="node_detail"></small></dd></div>
                <div class="metric"><dt>用户计费流量</dt><dd><output id="user_total"></output><small id="user_detail"></small></dd></div>
                <div class="metric"><dt>订单金额</dt><dd><output id="paid_amount"></output><small id="paid_orders"></small></dd></div>
                <div class="metric"><dt>付费用户</dt><dd><output id="paid_users"></output><small>所选区间已支付用户去重</small></dd></div>
                <div class="metric"><dt>建单用户转化率</dt><dd><output id="conversion_rate"></output><small id="conversion_detail"></small></dd></div>
            </dl>
            <p id="freshness" class="hint freshness" data-scope="all"></p>
        </section>

        <section class="panel" data-scope="registrations" aria-labelledby="registrations-title">
            <h2 id="registrations-title" class="panel-title">注册统计</h2>
            <dl class="metrics"><div class="metric"><dt>邀请注册</dt><dd><output id="registrations-invited"></output></dd></div><div class="metric"><dt>直接注册</dt><dd><output id="registrations-direct"></output></dd></div><div class="metric"><dt>注册总数</dt><dd><output id="registrations-total"></output></dd></div></dl>
        </section>

        <section aria-labelledby="trends-title">
            <h2 id="trends-title" class="panel-title">趋势图</h2>
            <div class="pair">
                <section class="panel" data-scope="all" aria-labelledby="chart-online-title"><h3 id="chart-online-title">在线用户趋势</h3><div id="chart-online-legend" class="legend"></div><div class="plot"><canvas id="chart-online" role="img" aria-labelledby="chart-online-title" aria-describedby="chart-online-legend"></canvas><p class="empty" id="chart-online-empty" hidden>所选区间暂无在线采样</p></div></section>
                <section class="panel" data-scope="all" aria-labelledby="chart-nodes-title"><h3 id="chart-nodes-title">节点原始流量趋势</h3><div id="chart-nodes-legend" class="legend"></div><div class="plot"><canvas id="chart-nodes" role="img" aria-labelledby="chart-nodes-title" aria-describedby="chart-nodes-legend"></canvas><p class="empty" id="chart-nodes-empty" hidden>所选区间暂无节点流量数据</p></div></section>
                <section class="panel" data-scope="all" aria-labelledby="chart-users-title"><h3 id="chart-users-title">用户计费流量趋势</h3><div id="chart-users-legend" class="legend"></div><div class="plot"><canvas id="chart-users" role="img" aria-labelledby="chart-users-title" aria-describedby="chart-users-legend"></canvas><p class="empty" id="chart-users-empty" hidden>所选区间暂无计费流量数据</p></div></section>
                <section class="panel" data-scope="all" aria-labelledby="chart-orders-title"><h3 id="chart-orders-title">订单金额趋势</h3><div id="chart-orders-legend" class="legend"></div><div class="plot"><canvas id="chart-orders" role="img" aria-labelledby="chart-orders-title" aria-describedby="chart-orders-legend"></canvas><p class="empty" id="chart-orders-empty" hidden>所选区间暂无订单金额数据</p></div></section>
                <section class="panel" data-scope="registrations" aria-labelledby="chart-registrations-title"><h3 id="chart-registrations-title">注册人数趋势</h3><div id="chart-registrations-legend" class="legend"></div><div class="plot"><canvas id="chart-registrations" role="img" aria-labelledby="chart-registrations-title" aria-describedby="chart-registrations-legend"></canvas><p class="empty" id="chart-registrations-empty" hidden>所选区间暂无注册数据</p></div></section>
                <section class="panel" data-scope="commissions" aria-labelledby="chart-commissions-title"><h3 id="chart-commissions-title">佣金金额趋势</h3><div id="chart-commissions-legend" class="legend"></div><div class="plot"><canvas id="chart-commissions" role="img" aria-labelledby="chart-commissions-title" aria-describedby="chart-commissions-legend"></canvas><p class="empty" id="chart-commissions-empty" hidden>所选区间暂无佣金数据</p></div></section>
            </div>
        </section>

        <section class="panel" aria-labelledby="rank-title" data-scope="all">
            <h2 id="rank-title" class="panel-title">流量排行</h2>
            <div class="pair rank-pair">
                <section aria-labelledby="nodes-title"><h3 id="nodes-title" class="panel-title">节点排行</h3><div class="table-wrap" role="region" tabindex="0" aria-labelledby="nodes-title"><table><thead><tr><th scope="col">节点</th><th scope="col" class="num">上传</th><th scope="col" class="num">下载</th><th scope="col" class="num">合计</th><th scope="col" class="num">占比</th></tr></thead><tbody id="nodes"></tbody></table></div></section>
                <section aria-labelledby="users-title"><h3 id="users-title" class="panel-title">用户排行</h3><div class="table-wrap" role="region" tabindex="0" aria-labelledby="users-title"><table><thead><tr><th scope="col">用户</th><th scope="col" class="num">计费上传</th><th scope="col" class="num">计费下载</th><th scope="col" class="num">计费合计</th></tr></thead><tbody id="users"></tbody></table></div></section>
            </div>
            <div id="ranking-pagination">
                <nav id="report-pagination" class="row spread pagination" aria-label="节点排行、用户排行和佣金明细共用分页">
                    <p id="page-status" aria-live="polite"></p>
                    <div class="row"><label for="per-page">每页</label><select id="per-page"><option value="10">10 条</option><option value="20" selected>20 条</option><option value="50">50 条</option></select><button id="prev" type="button" disabled>上一页</button><button id="next" type="button" disabled>下一页</button></div>
                </nav>
            </div>
        </section>

        <section class="panel" aria-labelledby="plans-title" data-scope="all">
            <h2 id="plans-title" class="panel-title">套餐收入</h2>
            <div class="table-wrap" role="region" tabindex="0" aria-labelledby="plans-title"><table><thead><tr><th scope="col">套餐</th><th scope="col" class="num">已支付订单</th><th scope="col" class="num">收入金额</th><th scope="col" class="num">收入占比</th></tr></thead><tbody id="plans"></tbody></table></div>
        </section>

        <section class="panel" data-scope="commissions" aria-labelledby="commissions-title">
            <h2 id="commissions-title" class="panel-title">佣金统计</h2>
            <dl class="metrics">
                <div class="metric"><dt>区间已发佣金</dt><dd><output id="commissions-settled"></output><small>按实际发放日志统计</small></dd></div>
                <div class="metric"><dt>区间订单预估佣金</dt><dd><output id="commissions-pending"></output><small>符合资格的待确认及发放中订单</small></dd></div>
                <div class="metric"><dt>全站累计已发佣金</dt><dd><output id="commissions-cumulative"></output><small>已发日志总额，不受时间或其他筛选影响</small></dd></div>
                <div class="metric"><dt>全站当前佣金余额</dt><dd><output id="commissions-balance"></output><small>现存用户佣金余额合计，不受筛选影响</small></dd></div>
            </dl>
            <div class="pair rank-pair actions">
                <section aria-labelledby="channels-title"><h3 id="channels-title" class="panel-title">按订单支付渠道汇总</h3><div class="table-wrap" role="region" tabindex="0" aria-labelledby="channels-title"><table><thead><tr><th scope="col">订单支付渠道 ID</th><th scope="col" class="num">已发佣金</th><th scope="col" class="num">订单预估佣金</th></tr></thead><tbody id="commission-channels"></tbody></table></div></section>
                <section aria-labelledby="recipients-title"><h3 id="recipients-title" class="panel-title">按收款对象汇总（最多 10 位）</h3><div class="table-wrap" role="region" tabindex="0" aria-labelledby="recipients-title"><table><thead><tr><th scope="col">收款人／直接邀请人 ID</th><th scope="col" class="num">已发佣金</th><th scope="col" class="num">订单预估佣金</th></tr></thead><tbody id="commission-recipients"></tbody></table></div></section>
            </div>
            <h3 id="commission-rows-title" class="actions panel-title">佣金明细</h3>
            <div class="table-wrap" role="region" tabindex="0" aria-labelledby="commission-rows-title"><table><thead><tr><th scope="col">来源 ID</th><th scope="col">订单号</th><th scope="col">下单用户 ID</th><th scope="col">收款人／直接邀请人 ID</th><th scope="col">订单类型</th><th scope="col">订单支付渠道 ID</th><th scope="col">时间</th><th scope="col" class="num">已发佣金</th><th scope="col" class="num">订单预估佣金</th><th scope="col">状态</th></tr></thead><tbody id="commissions"></tbody></table></div>
            <div id="commission-pagination"></div>
            <p class="hint actions">渠道和收款对象汇总按所选区间及适用筛选统计，不受明细分页影响。来源 ID 在已发放时为日志 ID，其余两种状态为订单 ID。<span data-scope="all">佣金明细与<a href="#report-pagination">流量排行共用分页</a>。</span></p>
        </section>

        <section class="panel" aria-labelledby="export-title">
            <h2 id="export-title" class="panel-title">导出数据</h2>
            <form id="export-form" class="row export-fields">
                <label for="dataset">数据集</label><select id="dataset"><option value="series" data-scope="all">统计趋势</option><option value="nodes" data-scope="all">节点排行</option><option value="users" data-scope="all">用户排行</option><option value="plans" data-scope="all">套餐收入</option><option value="registrations" data-scope="registrations">注册明细</option><option value="registrations_summary" data-scope="registrations">注册汇总（按时间）</option><option value="commissions" data-scope="commissions">佣金明细</option></select>
                <label for="format">格式</label><select id="format"><option value="csv">CSV</option><option value="xlsx">Excel（XLSX）</option></select>
                <button id="download" type="submit" class="primary" disabled>下载文件</button>
            </form>
            <p id="export-status" class="hint actions" role="status" aria-live="polite">按当前报表筛选条件导出。</p>
        </section>
    </div>

    <details class="panel stack notes" open>
        <summary>统计口径</summary>
        <ul>
            <li>在线指近 10 分钟（默认）有流量活动的用户。在线为全站采样，不受用户或节点筛选影响；历史数据从启用后开始采集，无样本显示为「—」，不代表 0。</li>
            <li>流量按面板收到上报的时间归入统计区间；节点原始流量未应用计费倍率，用户计费流量应用了倍率，两者不必相等。</li>
            <li>区间左闭右开。订单按支付确认时间统计，包含 0 元已付订单和余额支付订单；订单及转化只应用用户筛选，不应用节点筛选。</li>
            <li>建单用户转化率＝本期建单用户中，同批订单在期末已付的用户数 ÷ 本期建单用户数。</li>
            <li>注册按现存账号的注册时间统计，历史注册也按查询时的邀请关系分类：有邀请人算邀请注册，无邀请人算直接注册；不是注册时的来源快照，已删除账号不计入。</li>
            <li>已发佣金按实际发放日志时间统计。订单预估佣金按下单时间统计，包含当前符合资格的待确认和发放中订单；不代表实际会发放或可提现的金额，也不与已发金额相加作为财务累计。全站累计已发仅汇总实际发放日志；当前佣金余额不含普通余额。</li>
            <li>用户 ID 在注册中指注册人，在佣金中指下单人。邀请人／收款人 ID 在注册中匹配当前邀请人，在已发日志中匹配实际收款人，在订单预估中匹配订单记录的直接邀请人，不按多层分配拆分。</li>
            <li>佣金的订单类型和支付渠道筛选只作用于佣金区间数据，不作用于注册。订单类型不是返佣政策；支付渠道 ID 指订单支付方式，不是佣金发放渠道。订单未记录渠道或无法关联订单时显示为「未知渠道」。注册和佣金都不受节点筛选影响。</li>
            <li>注册与佣金在请求时实时查询数据库；页面不会自动轮询，点击「刷新报表」可重新查询。</li>
        </ul>
    </details>
    <noscript>运营洞察需启用 JavaScript。</noscript>
</main>
<script>
(() => {
    'use strict';
    const $ = id => document.getElementById(id);
    const api = '/api/v1/admin-insights/';
    const storageKey = 'XBOARD_ACCESS_TOKEN';
    const intervalLabels = {hour:'按小时', day:'按天', week:'按周', month:'按月'};
    const datasetLabels = {series:'统计趋势', nodes:'节点排行', users:'用户排行', plans:'套餐收入', registrations:'注册明细', registrations_summary:'注册汇总（按时间）', commissions:'佣金明细'};
    const orderTypes = {1:'新购', 2:'续费', 3:'升级', 4:'流量重置'};
    const commissionStatuses = new Map([['settled','已发放'], ['pending_confirmation','待确认'], ['processing','发放中']]);
    const countFormat = new Intl.NumberFormat('zh-CN', {maximumFractionDigits:2});
    const yuanFormat = new Intl.NumberFormat('zh-CN', {style:'currency', currency:'CNY'});
    const urls = new Map();
    let token = '', fromStorage = false, timezone = '', dateFormatter = null;
    let metadata = null, report = null, applied = null, page = 1, lastPage = 1, dirty = false;
    let loading = null, exporting = null, drawFrame = 0, requestSequence = 0;

    function setStatus(id, text, error = false) {
        $(id).textContent = text;
        $(id).classList.toggle('error', error);
    }
    function normalizeToken(value) {
        if (typeof value !== 'string') return '';
        const raw = value.trim().replace(/^Bearer\s+/i, '');
        return /^[\x21-\x7e]+$/.test(raw) && !/^Bearer$/i.test(raw) ? raw : '';
    }
    function storedToken() {
        try {
            const entry = JSON.parse(localStorage.getItem(storageKey));
            if (entry?.expire != null && !(Number(entry.expire) > Date.now())) return '';
            return normalizeToken(entry?.value);
        } catch (_) { return ''; }
    }
    function updateControls() {
        $('filter-fields').disabled = !token || !timezone;
        $('results').setAttribute('aria-busy', String(!!loading));
        const usable = !!token && !!applied && !dirty && !loading;
        const pageable = usable && applied.scope !== 'registrations';
        $('prev').disabled = !pageable || page <= 1;
        $('next').disabled = !pageable || page >= lastPage;
        $('per-page').disabled = !pageable;
        $('download').disabled = !usable || !!exporting;
    }
    function stopRequests() {
        requestSequence++;
        loading?.abort();
        exporting?.abort();
        loading = exporting = null;
    }
    function releaseUrl(url) {
        clearTimeout(urls.get(url));
        urls.delete(url);
        URL.revokeObjectURL(url);
    }
    function releaseDownloads() {
        for (const url of urls.keys()) releaseUrl(url);
    }
    function resetAuth(next = '', saved = false) {
        stopRequests();
        releaseDownloads();
        token = next;
        fromStorage = saved;
        timezone = '';
        dateFormatter = null;
        metadata = report = applied = null;
        dirty = false;
        page = lastPage = 1;
        $('token').value = '';
        $('results').hidden = true;
        $('zone').textContent = '服务器时区：待读取';
        $('filters').reset();
        $('per-page').value = '20';
        $('end').setCustomValidity('');
        for (const id of ['nodes', 'users', 'plans', 'commissions', 'commission-channels', 'commission-recipients']) $(id).replaceChildren();
        for (const id of ['online_current','online_peak','online_unique','node_total','user_total','paid_amount','paid_users','conversion_rate','node_detail','user_detail','paid_orders','conversion_detail','freshness','report-range','page-status','registrations-invited','registrations-direct','registrations-total','commissions-settled','commissions-pending','commissions-cumulative','commissions-balance']) $(id).textContent = '';
        for (const chart of charts) $(chart.id).width = 0;
        setStatus('export-status', '按当前报表筛选条件导出。');
        updateControls();
    }
    function safeMessage(payload, fallback) {
        const messages = Object.values(payload?.errors ?? {}).flat().filter(value => typeof value === 'string');
        const text = messages[0] || [payload?.error, payload?.message].find(value => typeof value === 'string' && value.trim()) || fallback;
        return (token ? text.split(token).join('[已隐藏令牌]') : text).slice(0, 500);
    }
    async function request(path, params, controller, accept = 'application/json') {
        const sequence = requestSequence;
        const query = params ? `?${new URLSearchParams(params)}` : '';
        const response = await fetch(api + path + query, {
            method:'GET', mode:'same-origin', credentials:'omit', cache:'no-store', redirect:'error',
            headers:{Accept:accept, Authorization:`Bearer ${token}`}, signal:controller.signal,
        });
        if (sequence !== requestSequence || controller.signal.aborted) throw new DOMException('已取消', 'AbortError');
        if (response.status === 401 || response.status === 403) {
            resetAuth();
            setStatus('status', response.status === 403 ? '没有管理员权限，已清除本页令牌及报表。' : '管理员登录已失效，请重新验证身份。', true);
            throw new DOMException('身份验证失败', 'AbortError');
        }
        if (!response.ok) {
            const body = await response.json().catch(() => null);
            throw new Error(safeMessage(body, `请求失败（HTTP ${response.status}）。`));
        }
        return response;
    }
    async function json(path, params, controller) {
        const response = await request(path, params, controller);
        const body = await response.json().catch(() => null);
        if (!body || typeof body !== 'object' || Array.isArray(body) || ['fail','error'].includes(body.status) || body.success === false) {
            throw new Error(safeMessage(body, '服务器未返回有效的统计数据。'));
        }
        return Object.hasOwn(body, 'data') ? body.data : body;
    }
    function setTimezone(value) {
        if (value === timezone && dateFormatter) return;
        if (typeof value !== 'string' || !value) throw new Error('统计接口没有提供服务器时区。');
        try {
            dateFormatter = new Intl.DateTimeFormat('en-CA', {
                timeZone:value, calendar:'gregory', numberingSystem:'latn', year:'numeric', month:'2-digit', day:'2-digit',
                hour:'2-digit', minute:'2-digit', second:'2-digit', hourCycle:'h23',
            });
        } catch (_) { throw new Error('浏览器无法识别服务器配置的时区。'); }
        timezone = value;
        $('zone').textContent = `服务器时区：${value}`;
    }
    function wallTime(date) {
        const parts = Object.fromEntries(dateFormatter.formatToParts(date).map(({type,value}) => [type,value]));
        return `${parts.year}-${parts.month}-${parts.day}T${parts.hour}:${parts.minute}:${parts.second}`;
    }
    function setRange(kind) {
        const now = new Date();
        const end = wallTime(now);
        const [year, month, day] = end.slice(0, 10).split('-').map(Number);
        // 对服务器自然日做日历减法，避免浏览器本地时区和夏令时偏移。
        const date = new Date(Date.UTC(year, month - 1, kind === 'month' ? 1 : day - (kind === 'seven' ? 6 : 0)));
        const start = `${date.toISOString().slice(0, 10)}T00:00:00`;
        $('start').value = start;
        $('end').value = start === end ? wallTime(new Date(now.getTime() + 1000)) : end;
        $('interval').value = kind === 'today' ? 'hour' : 'day';
        $('end').setCustomValidity('');
    }
    function localSeconds(value) {
        return /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/.test(value) ? `${value}:00` : value;
    }
    function filterValues() {
        $('end').setCustomValidity('');
        if (!$('filters').reportValidity()) return null;
        const start = localSeconds($('start').value);
        const end = localSeconds($('end').value);
        if (end <= start) {
            $('end').setCustomValidity('结束时间必须晚于开始时间。');
            $('end').reportValidity();
            return null;
        }
        const interval = $('interval').value, scope = $('scope').value;
        const params = {start, end, interval, scope};
        for (const [key, label] of [['user_id','用户'], ['node_id','节点'], ['invite_user_id','邀请人／收款人'], ['payment_id','订单支付渠道']]) {
            const value = $(key).value;
            if (value && !/[1-9]/.test(value)) {
                setStatus('status', `${label} ID 必须为正整数。`, true);
                return null;
            }
            if (value) params[key] = value;
        }
        const commissionType = $('commission_type').value;
        if (commissionType !== '') params.commission_type = commissionType;
        return params;
    }
    function fmtTime(value) {
        if (value == null || value === '') return '—';
        let date;
        if (/^-?\d+(?:\.\d+)?$/.test(String(value))) date = new Date(Number(value) * 1000);
        else if (typeof value === 'string' && /(?:Z|[+-]\d{2}:?\d{2})$/i.test(value)) date = new Date(value.replace(' ', 'T'));
        else if (typeof value === 'string' && /^\d{4}-\d{2}-\d{2}(?:[ T]\d{2}:\d{2}(?::\d{2})?)?$/.test(value)) return localSeconds(value.replace(' ', 'T')).replace('T', ' ');
        return date && Number.isFinite(date.getTime()) ? wallTime(date).replace('T',' ') : '—';
    }
    const number = value => (typeof value === 'number' || (typeof value === 'string' && value.trim() !== '')) && Number.isFinite(Number(value)) ? Number(value) : null;
    const count = value => number(value) === null ? '—' : countFormat.format(Number(value));
    const people = value => number(value) === null ? '—' : `${count(value)} 人`;
    const money = value => number(value) === null ? '—' : yuanFormat.format(Number(value) / 100);
    const percent = value => number(value) === null ? '—' : `${count(value)}%`;
    function bytes(value) {
        let n = number(value);
        if (n === null) return '—';
        const units = ['B','KiB','MiB','GiB','TiB','PiB','EiB'];
        let unit = 0;
        while (Math.abs(n) >= 1024 && unit < units.length - 1) { n /= 1024; unit++; }
        return `${count(n)} ${units[unit]}`;
    }
    function renderSummary(summary) {
        const values = {
            online_current:people(summary.online_current), online_peak:people(summary.online_peak), online_unique:people(summary.online_unique),
            paid_amount:money(summary.paid_amount), paid_users:people(summary.paid_users), conversion_rate:percent(summary.conversion_rate),
            paid_orders:`已支付订单：${count(summary.paid_orders)}`,
            conversion_detail:`已转化 ${count(summary.converted_users)} / 建单 ${count(summary.ordering_users)} 人`,
        };
        for (const key of ['node', 'user']) {
            const u = number(summary[`${key}_u`]), d = number(summary[`${key}_d`]);
            values[`${key}_total`] = bytes(u === null || d === null ? null : u + d);
            values[`${key}_detail`] = `上传 ${bytes(u)} · 下载 ${bytes(d)}`;
        }
        for (const [id, value] of Object.entries(values)) $(id).textContent = value;
    }
    function renderFreshness(lastSync, firstObserved) {
        const fields = [['在线采样', 'online_sampled_at', 'online'], ['流量上报', 'traffic_received_at', 'traffic'], ['订单更新', 'orders_synced_at']];
        const lines = fields.map(([label, key, source]) => {
            const latest = number(lastSync?.[key]);
            const first = source ? number(firstObserved?.[source]) : null;
            const timestamp = latest !== null && latest > 0 ? fmtTime(latest) : '暂无记录';
            return `${label}：${timestamp}${first !== null ? `（首条记录 ${fmtTime(first)}）` : ''}`;
        });
        $('freshness').textContent = `最近更新（服务器时间） · ${lines.join(' · ')}`;
    }
    function addCell(row, value, className = '') {
        const cell = row.insertCell();
        cell.className = className;
        cell.textContent = value;
        return cell;
    }
    function addName(row, name, detail) {
        const cell = addCell(row, name);
        const small = document.createElement('small');
        small.textContent = detail;
        cell.append(small);
    }
    function addShare(row, value) {
        const cell = addCell(row, '', 'num');
        const share = document.createElement('div');
        share.className = 'share';
        const n = number(value);
        if (n !== null) {
            const bar = document.createElement('progress');
            bar.max = 100;
            bar.value = Math.max(0, Math.min(100, n));
            bar.setAttribute('aria-hidden', 'true');
            share.append(bar);
        }
        const text = document.createElement('span');
        text.textContent = percent(value);
        share.append(text);
        cell.append(share);
    }
    function renderTable(id, list, columns, empty, renderRow) {
        const body = $(id);
        body.replaceChildren();
        if (!list.length) {
            const cell = addCell(body.insertRow(), empty, 'empty');
            cell.colSpan = columns;
            return;
        }
        for (const item of list) renderRow(body.insertRow(), item);
    }
    function renderRegistrations(registrations) {
        const summary = registrations?.summary;
        $('registrations-invited').textContent = people(summary?.invited_registrations);
        $('registrations-direct').textContent = people(summary?.direct_registrations);
        $('registrations-total').textContent = people(summary?.registrations);
    }
    const recordId = value => value == null ? '—' : `#${value}`;
    const paymentChannel = value => Number(value) > 0 ? recordId(value) : '未知渠道';
    function addCommissionAmounts(row, item) {
        addCell(row, money(item.settled_amount), 'num');
        addCell(row, money(item.pending_confirmation_order_accrual), 'num');
    }
    function renderCommissions(commissions, rows) {
        const summary = commissions?.summary;
        $('commissions-settled').textContent = money(summary?.settled_amount);
        $('commissions-pending').textContent = money(summary?.pending_confirmation_order_accrual);
        $('commissions-cumulative').textContent = money(summary?.cumulative_settled_amount);
        $('commissions-balance').textContent = money(summary?.current_commission_balance);
        for (const [id, items, label, empty] of [
            ['commission-channels', commissions?.channels, item => paymentChannel(item.payment_id), '所选区间暂无支付渠道汇总'],
            ['commission-recipients', commissions?.recipients, item => recordId(item.invite_user_id), '所选区间暂无收款对象汇总'],
        ]) {
            const available = Array.isArray(items);
            renderTable(id, available ? items : [], 3, available ? empty : '报表接口未提供此汇总', (row, item) => {
                addCell(row, label(item));
                addCommissionAmounts(row, item);
            });
        }
        renderTable('commissions', rows ?? [], 10, rows ? '本页暂无佣金记录' : '报表接口未提供佣金明细', (row, item) => {
            addCell(row, recordId(item.source_id));
            addCell(row, item.trade_no ?? '—');
            addCell(row, recordId(item.user_id));
            addCell(row, recordId(item.invite_user_id));
            addCell(row, item.order_type_name ?? orderTypes[number(item.order_type)] ?? '未知类型');
            addCell(row, paymentChannel(item.payment_id));
            addCell(row, fmtTime(item.created_at));
            addCommissionAmounts(row, item);
            addCell(row, commissionStatuses.get(item.status) ?? '未知状态');
        });
    }
    function renderReport(data, filters, target, size) {
        const {meta, summary, nodes, users, plans, registrations, commissions} = data;
        const {scope} = filters;
        const full = scope === 'all';
        const commissionRows = scope !== 'registrations' ? commissions.rows : null;
        const paged = full ? [['节点', nodes], ['用户', users], ['佣金', commissionRows]]
            : scope === 'commissions' ? [['佣金', commissionRows]] : [];
        const pagination = $('report-pagination');
        pagination.hidden = !paged.length;
        if (paged.length) {
            const totals = paged.map(([, rows]) => number(rows.total) ?? rows.data.length);
            const container = $(full ? 'ranking-pagination' : 'commission-pagination');
            if (pagination.parentElement !== container) container.append(pagination);
            pagination.setAttribute('aria-label', full ? '节点排行、用户排行和佣金明细共用分页' : '佣金明细分页');
            const [, rows] = paged[0];
            page = number(rows.page) ?? target;
            const perPage = Math.max(1, number(rows.per_page) ?? size);
            lastPage = Math.max(1, Math.ceil(Math.max(...totals) / perPage));
            $('page-status').textContent = [`第 ${page} / ${lastPage} 页`, ...paged.map(([label], i) => `${label} ${count(totals[i])} 条`)].join(' · ');
        } else {
            page = lastPage = 1;
            $('page-status').textContent = '';
        }
        if (scope !== 'commissions') renderRegistrations(registrations);
        if (commissionRows) renderCommissions(commissions, commissionRows.data);
        document.querySelectorAll('#results [data-scope]').forEach(element => {
            element.hidden = !full && element.dataset.scope !== scope;
        });
        const dataset = $('dataset');
        for (const option of dataset.options) option.disabled = option.hidden;
        if (!dataset.selectedOptions[0] || dataset.selectedOptions[0].disabled) {
            dataset.value = Array.from(dataset.options).find(option => !option.disabled).value;
        }
        const criteria = [
            $('scope').selectedOptions[0].textContent,
            intervalLabels[meta.interval] || intervalLabels[filters.interval],
            filters.user_id && `用户 #${filters.user_id}`, full && filters.node_id && `节点 #${filters.node_id}`,
            filters.invite_user_id && `邀请人／收款人 #${filters.invite_user_id}`,
            scope !== 'registrations' && filters.payment_id && `订单支付渠道 #${filters.payment_id}`,
            scope !== 'registrations' && filters.commission_type && `佣金关联订单类型：${orderTypes[filters.commission_type]}`,
        ].filter(Boolean).join(' · ');
        $('report-range').textContent = `${fmtTime(meta.start ?? filters.start)} 至 ${fmtTime(meta.end ?? filters.end)} · ${criteria}`;
        if (full) {
            renderSummary(summary);
            renderFreshness(meta.last_sync ?? metadata?.last_sync, meta.first_observed ?? metadata?.first_observed);
            renderTable('nodes', nodes.data, 5, '本页暂无节点流量', (row, item) => {
                addName(row, item.name || '未命名节点', `#${item.node_id ?? '—'}${item.protocol ? ` · ${item.protocol}` : ''}`);
                for (const key of ['u','d','total']) addCell(row, bytes(item[key]), 'num');
                addShare(row, item.share);
            });
            renderTable('users', users.data, 4, '本页暂无用户计费流量', (row, item) => {
                addName(row, item.email || '未提供邮箱', `#${item.user_id ?? '—'}`);
                for (const key of ['u','d','total']) addCell(row, bytes(item[key]), 'num');
            });
            renderTable('plans', plans, 4, '所选区间暂无套餐收入记录', (row, item) => {
                addName(row, item.name || '未命名套餐', `#${item.plan_id ?? '—'}`);
                addCell(row, count(item.paid_orders), 'num');
                addCell(row, money(item.paid_amount), 'num');
                addShare(row, item.share);
            });
        }
        $('results').hidden = false;
        scheduleDraw();
    }

    const charts = [
        {id:'chart-online', format:count, series:[['online_avg','平均在线（人）','--accent'], ['online_peak','采样峰值（人）','--green']]},
        {id:'chart-nodes', format:bytes, present:row => Number(row.node_u) !== 0 || Number(row.node_d) !== 0, series:[['node_u','上传','--accent'], ['node_d','下载','--green']]},
        {id:'chart-users', format:bytes, present:row => Number(row.user_u) !== 0 || Number(row.user_d) !== 0, series:[['user_u','计费上传','--accent'], ['user_d','计费下载','--green']]},
        {id:'chart-orders', format:money, present:row => Number(row.paid_orders) > 0 || Number(row.paid_amount) !== 0, series:[['paid_amount','已支付金额（元）','--accent']]},
        {id:'chart-registrations', dataset:'registrations', format:count, series:[['invited_registrations','邀请注册','--accent'], ['direct_registrations','直接注册','--green']]},
        {id:'chart-commissions', dataset:'commissions', format:money, series:[['settled_amount','已发佣金（元）','--accent'], ['pending_confirmation_order_accrual','订单预估佣金（元）','--green']]},
    ];
    const theme = matchMedia('(prefers-color-scheme: dark)');
    for (const chart of charts) {
        for (const [, label, color] of chart.series) {
            const item = document.createElement('span');
            const swatch = document.createElement('i');
            swatch.style.setProperty('--legend-color', `var(${color})`);
            swatch.setAttribute('aria-hidden', 'true');
            item.append(swatch, document.createTextNode(label));
            $(`${chart.id}-legend`).append(item);
        }
    }
    function scheduleDraw() {
        if (drawFrame) return;
        drawFrame = requestAnimationFrame(() => {
            drawFrame = 0;
            if (!report || $('results').hidden) return;
            const style = getComputedStyle(document.documentElement);
            for (const chart of charts) {
                if (applied.scope !== 'all' && chart.dataset !== applied.scope) continue;
                const rows = chart.dataset ? report[chart.dataset]?.series : report.series;
                drawChart(chart, Array.isArray(rows) ? rows : [], report.meta.interval ?? applied.interval, style);
            }
        });
    }
    function drawChart(chart, rows, interval, style) {
        const canvas = $(chart.id);
        const empty = $(`${chart.id}-empty`);
        const traces = chart.series.map(([key]) => rows.map(row => number(row[key])));
        let min = 0, max = 0, hasValues = false;
        for (const trace of traces) for (const value of trace) {
            if (value === null) continue;
            min = Math.min(min, value);
            max = Math.max(max, value);
            hasValues = true;
        }
        if (chart.present && !rows.some(chart.present)) hasValues = false;
        const ctx = canvas.getContext('2d');
        canvas.hidden = !hasValues || !ctx;
        empty.hidden = hasValues && !!ctx;
        if (!hasValues || !ctx) {
            if (!ctx && hasValues) empty.textContent = '当前浏览器无法绘制趋势图';
            return;
        }
        const width = canvas.clientWidth, height = canvas.clientHeight;
        if (!width || !height) return;
        const px = Math.min(window.devicePixelRatio || 1, 3);
        canvas.width = Math.round(width * px);
        canvas.height = Math.round(height * px);
        ctx.scale(px, px);
        ctx.font = '12px system-ui, sans-serif';
        ctx.textBaseline = 'middle';
        const grid = style.getPropertyValue('--line').trim();
        const muted = style.getPropertyValue('--muted').trim();
        const range = (max - min) || (chart.id === 'chart-orders' ? 100 : 4);
        const order = Math.pow(10, Math.floor(Math.log10(range / 4)));
        const step = Math.max(chart.id === 'chart-online' ? .01 : 1, ([1, 2, 2.5, 5, 10].find(factor => factor * order >= range / 4) || 10) * order);
        const low = Math.floor(min / step), high = Math.max(low + 1, Math.ceil((max || (min === 0 ? range : 0)) / step));
        const ticks = Array.from({length:high - low + 1}, (_, i) => (low + i) * step);
        const left = Math.min(width * .36, 12 + Math.max(...ticks.map(value => ctx.measureText(chart.format(value)).width)));
        const top = 10, bottom = height - 33, right = width - 10;
        const x = index => rows.length === 1 ? (left + right) / 2 : left + (right - left) * index / (rows.length - 1);
        const y = value => bottom - (bottom - top) * (value / step - low) / (high - low);
        ctx.fillStyle = muted;
        ctx.strokeStyle = grid;
        ctx.textAlign = 'right';
        for (const value of ticks) {
            ctx.beginPath(); ctx.moveTo(left, y(value)); ctx.lineTo(right, y(value)); ctx.stroke();
            ctx.fillText(chart.format(value), left - 6, y(value), left - 7);
        }
        for (const [traceIndex, trace] of traces.entries()) {
            const color = style.getPropertyValue(chart.series[traceIndex][2]).trim();
            ctx.strokeStyle = ctx.fillStyle = color;
            ctx.lineWidth = 2;
            ctx.setLineDash(traceIndex ? [5, 3] : []);
            ctx.beginPath();
            let connected = false;
            trace.forEach((value, i) => {
                if (value === null) { connected = false; return; }
                if (connected) ctx.lineTo(x(i), y(value));
                else ctx.moveTo(x(i), y(value));
                connected = true;
            });
            ctx.stroke();
            trace.forEach((value, i) => {
                if (value === null || (rows.length > 10 && trace[i - 1] != null && trace[i + 1] != null)) return;
                if (rows.length > 10 && (trace[i - 1] != null || trace[i + 1] != null)) return;
                ctx.beginPath(); ctx.arc(x(i), y(value), 2.4, 0, 2 * Math.PI); ctx.fill();
            });
        }
        ctx.setLineDash([]);
        ctx.lineWidth = 1;
        ctx.strokeStyle = grid;
        ctx.fillStyle = muted;
        ctx.textAlign = 'center';
        const positions = Math.min(rows.length, Math.max(2, Math.floor((right - left) / (interval === 'hour' ? 95 : 81)) + 1));
        for (let i = 0; i < positions; i++) {
            const index = positions === 1 ? 0 : Math.round(i * (rows.length - 1) / (positions - 1));
            const date = fmtTime(rows[index].start);
            const label = date === '—' ? String(rows[index].label ?? '—') : date.slice(0, interval === 'hour' ? 16 : interval === 'month' ? 7 : 10);
            const half = Math.min(ctx.measureText(label).width, 106) / 2 + 3;
            ctx.beginPath(); ctx.moveTo(x(index), bottom); ctx.lineTo(x(index), bottom + 5); ctx.stroke();
            ctx.fillText(label, Math.max(half, Math.min(width - half, x(index))), bottom + 17, 106);
        }
    }
    if ('ResizeObserver' in window) {
        const observer = new ResizeObserver(scheduleDraw);
        charts.forEach(chart => observer.observe($(chart.id).parentElement));
    } else window.addEventListener('resize', scheduleDraw);
    theme.addEventListener?.('change', scheduleDraw);

    async function load(filters, target = 1, size = Number($('per-page').value)) {
        if (!token) return;
        stopRequests();
        const controller = new AbortController();
        loading = controller;
        updateControls();
        setStatus('status', '正在读取运营洞察报表…');
        setStatus('export-status', '按当前报表筛选条件导出。');
        try {
            // 首次进入及刷新时读取元数据；排行翻页沿用已应用的筛选和时区。
            if (!metadata || !filters || target === 1) {
                const next = await json('meta', null, controller);
                if (loading !== controller) return;
                const meta = next?.meta ?? next;
                setTimezone(meta?.timezone);
                metadata = meta;
            }
            if (!filters) {
                setRange('seven');
                filters = filterValues();
                if (!filters) return;
            }
            const data = await json('report', {...filters, page:target, per_page:size}, controller);
            if (loading !== controller) return;
            const scope = filters.scope;
            if (!data?.meta || (scope === 'all' && (!data.summary || !Array.isArray(data.series) || !Array.isArray(data.nodes?.data) || !Array.isArray(data.users?.data) || !Array.isArray(data.plans)))
                || (scope !== 'commissions' && (!data.registrations?.summary || !Array.isArray(data.registrations.series)))
                || (scope !== 'registrations' && (!data.commissions?.summary || !Array.isArray(data.commissions.series) || !Array.isArray(data.commissions.rows?.data)))) {
                throw new Error('报表返回的数据格式不正确。');
            }
            setTimezone(data.meta.timezone ?? metadata.timezone);
            renderReport(data, filters, target, size);
            report = data;
            applied = filters;
            dirty = false;
            setStatus('status', '报表已更新。');
        } catch (error) {
            if (loading === controller && error.name !== 'AbortError') {
                setStatus('status', `读取失败：${error.message}${report ? ' 当前仍显示上次成功加载的报表。' : ' 可刷新报表或重新读取后台登录后重试。'}`, true);
            }
        } finally {
            if (loading === controller) {
                loading = null;
                updateControls();
            }
        }
    }
    function useStoredLogin() {
        const saved = storedToken();
        resetAuth(saved, !!saved);
        if (saved) load();
        else setStatus('status', '未找到有效的后台登录状态，请先登录同一站点后台，或输入管理员访问令牌。');
    }
    $('read-login').addEventListener('click', useStoredLogin);
    $('clear-token').addEventListener('click', () => {
        resetAuth();
        setStatus('status', '本页令牌和报表已清除，后台登录状态未修改。');
    });
    $('auth').addEventListener('submit', event => {
        event.preventDefault();
        const next = normalizeToken($('token').value);
        $('token').value = '';
        if (!next) {
            setStatus('status', '请输入有效的管理员访问令牌。', true);
            return;
        }
        resetAuth(next);
        load();
    });
    window.addEventListener('storage', event => {
        if (fromStorage && (event.key === storageKey || event.key === null) && storedToken() !== token) {
            resetAuth();
            setStatus('status', '后台登录状态已变更，请重新读取后台登录。');
        }
    });
    function markDirty() {
        stopRequests();
        dirty = true;
        updateControls();
        setStatus('status', '筛选条件已修改，请刷新报表。');
        setStatus('export-status', '请先刷新报表，再导出新筛选结果。');
    }
    $('filters').addEventListener('input', () => {
        $('end').setCustomValidity('');
        markDirty();
    });
    $('filters').addEventListener('submit', event => {
        event.preventDefault();
        const filters = filterValues();
        if (filters) load(filters);
    });
    document.querySelectorAll('[data-range]').forEach(button => button.addEventListener('click', () => {
        if (!timezone) return;
        setRange(button.dataset.range);
        markDirty();
        const filters = filterValues();
        if (filters) load(filters);
    }));
    $('prev').addEventListener('click', () => { if (applied && page > 1) load(applied, page - 1); });
    $('next').addEventListener('click', () => { if (applied && page < lastPage) load(applied, page + 1); });
    $('per-page').addEventListener('change', () => { if (applied) load(applied); });

    function filename(disposition, fallback, format) {
        let name = '';
        const encoded = /(?:^|;)\s*filename\*\s*=\s*(?:"([^"]*)"|([^;]*))/i.exec(disposition);
        const utf8 = /^utf-8'[^']*'(.*)$/i.exec((encoded?.[1] ?? encoded?.[2] ?? '').trim());
        if (utf8) { try { name = decodeURIComponent(utf8[1]); } catch (_) {} }
        if (!name) {
            const plain = /(?:^|;)\s*filename\s*=\s*(?:"((?:\\.|[^"\\])*)"|([^;]*))/i.exec(disposition);
            name = (plain?.[1] ?? plain?.[2] ?? '').replace(/\\(["\\])/g, '$1');
        }
        name = name.replace(/[\x00-\x1f\x7f\u202a-\u202e\u2066-\u2069/\\:*?"<>|]/g, '_').trim();
        return name.length <= 180 && name.toLowerCase().endsWith(`.${format}`) ? name : fallback;
    }
    $('export-form').addEventListener('submit', async event => {
        event.preventDefault();
        if (!token || !applied || dirty || loading || exporting) return;
        const option = $('dataset').selectedOptions[0];
        if (!option || option.disabled) return;
        const dataset = option.value, format = $('format').value;
        const accept = format === 'csv' ? 'text/csv' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        const controller = new AbortController();
        exporting = controller;
        updateControls();
        setStatus('export-status', '正在准备下载…');
        try {
            const response = await request('export', {...applied, dataset, format}, controller, `application/json, ${accept}`);
            const type = (response.headers.get('Content-Type') || '').split(';')[0].trim().toLowerCase();
            const disposition = response.headers.get('Content-Disposition') || '';
            if (/(?:\/|\+)json$/.test(type)) {
                throw new Error(safeMessage(await response.json().catch(() => null), '导出接口未返回文件。'));
            }
            const accepted = type === accept || (format === 'csv' && ['application/csv','text/plain','application/vnd.ms-excel'].includes(type));
            if (!accepted && !((type === 'application/octet-stream' || !type) && /^attachment\b/i.test(disposition))) {
                throw new Error('导出接口返回了非预期的文件类型。');
            }
            const blob = await response.blob();
            if (exporting !== controller || controller.signal.aborted) return;
            if (!blob.size) throw new Error('服务器返回了空文件。');
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            urls.set(url, setTimeout(() => releaseUrl(url), 30000));
            try {
                link.href = url;
                link.download = filename(disposition, `运营洞察-${datasetLabels[dataset]}.${format}`, format);
                document.body.append(link);
                link.click();
            } catch (error) {
                releaseUrl(url);
                throw error;
            } finally { link.remove(); }
            setStatus('export-status', '已发起下载。');
        } catch (error) {
            if (exporting === controller && error.name !== 'AbortError') setStatus('export-status', `导出失败：${error.message}`, true);
        } finally {
            if (exporting === controller) {
                exporting = null;
                updateControls();
            }
        }
    });
    window.addEventListener('pagehide', () => { stopRequests(); releaseDownloads(); });
    window.addEventListener('pageshow', event => {
        if (!event.persisted) return;
        if (fromStorage && storedToken() !== token) {
            resetAuth();
            setStatus('status', '后台登录状态已变更，请重新读取后台登录。');
        } else {
            updateControls();
            if (token && !dirty) load(applied, page);
        }
    });
    useStoredLogin();
})();
</script>
</body>
</html>
