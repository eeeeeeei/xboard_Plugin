<!doctype html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<title>订单与佣金管理</title>
<style>
:root{font-family:system-ui,-apple-system,"Segoe UI",sans-serif;color:#1d2939;background:#f4f7fb;font-synthesis:none;text-rendering:optimizeLegibility;--panel:#fff;--line:#e1e7ef;--muted:#667085;--blue:#2563eb;--blue-dark:#1d4ed8;--soft:#eff6ff;--danger:#b42318;--input:#fff;--shadow:0 8px 24px #152c4d0a}
*{box-sizing:border-box}body{margin:0;min-width:320px;background:inherit;color:inherit;font-size:14px;line-height:1.55}main{width:min(1180px,100% - 40px);margin:42px auto}header{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;margin-bottom:22px}h1{font-size:25px;letter-spacing:.01em;margin:0 0 4px}header p{color:var(--muted);margin:0}.eyebrow{font-size:12px;color:var(--blue);font-weight:650;margin-bottom:5px}section{background:var(--panel);border:1px solid var(--line);border-radius:12px;box-shadow:var(--shadow);padding:20px}.toolbar{display:grid;grid-template-columns:2fr 1.2fr 1fr auto auto;gap:12px;align-items:end}.field{display:grid;gap:6px}.field label,.label{font-weight:600;color:#344054}input,select,button{font:inherit}input,select{width:100%;height:40px;background:var(--input);color:inherit;border:1px solid #cfd7e3;border-radius:7px;padding:0 11px;outline:none}input:focus,select:focus,button:focus-visible{border-color:var(--blue);outline:3px solid #2563eb30;outline-offset:1px}button{min-height:38px;padding:8px 13px;border:1px solid #cfd7e3;border-radius:7px;color:inherit;background:var(--panel);cursor:pointer;font-weight:600;white-space:nowrap}button:hover:not(:disabled){background:var(--soft);border-color:#a9c5fa}button:disabled{opacity:.55;cursor:not-allowed}.primary{background:var(--blue);border-color:var(--blue);color:white}.primary:hover:not(:disabled){background:var(--blue-dark);color:#fff}.danger{color:var(--danger);border-color:#f0c7c4}.message{min-height:24px;margin:14px 0 8px;color:var(--muted)}.message.error{color:var(--danger)}.table-wrap{overflow:auto;border:1px solid var(--line);border-radius:8px}table{border-collapse:collapse;width:100%;min-width:940px}th,td{padding:12px 13px;text-align:left;border-bottom:1px solid var(--line);vertical-align:middle}th{background:#f8fafc;color:#475467;font-size:12px;font-weight:650}tbody tr:last-child td{border-bottom:0}.trade{font-weight:650;color:#344054}.user{color:var(--muted)}.money{font-variant-numeric:tabular-nums}.badge{display:inline-flex;border-radius:999px;padding:3px 9px;background:#f2f4f7;color:#475467;font-size:12px;white-space:nowrap}.badge.blue{background:#eff6ff;color:#1d4ed8}.badge.green{background:#ecfdf3;color:#027a48}.badge.orange{background:#fff7e6;color:#b54708}.badge.red{background:#fef3f2;color:#b42318}.actions{display:flex;gap:7px}.empty{padding:42px 16px;text-align:center;color:var(--muted)}.pagination{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:16px;color:var(--muted)}.page-actions{display:flex;gap:8px}.retry{margin-left:8px}.dialog{width:min(520px,calc(100% - 28px));max-height:calc(100% - 32px);overflow:auto;border:1px solid var(--line);border-radius:12px;background:var(--panel);color:inherit;padding:0;box-shadow:0 22px 70px #10182840}.dialog::backdrop{background:#10182880;backdrop-filter:blur(2px)}.dialog form{padding:22px}.dialog h2{font-size:19px;margin:0}.dialog-head{display:flex;justify-content:space-between;align-items:start;gap:12px}.icon-button{min-height:32px;padding:2px 9px;font-size:20px;line-height:1}.order-summary{margin:16px 0;padding:12px 14px;background:#f8fafc;border:1px solid var(--line);border-radius:8px;display:grid;grid-template-columns:1fr 1fr;gap:8px}.summary-item{min-width:0}.summary-item small{display:block;color:var(--muted)}.summary-item strong{overflow-wrap:anywhere}.warning{margin:12px 0;padding:11px 12px;background:#fff8eb;border:1px solid #f3d59b;border-radius:7px;color:#854d0e}.hint{margin:6px 0 0;color:var(--muted);font-size:12px}.check{display:flex;align-items:center;gap:9px;margin:14px 0}.check input{width:17px;height:17px}.dialog-actions{display:flex;justify-content:flex-end;gap:9px;margin-top:20px}.hidden{display:none!important}
.batch-actions{display:flex;align-items:center;flex-wrap:wrap;gap:12px;margin:8px 0 14px}.row-check{width:17px;height:17px;padding:0;vertical-align:middle}.batch-list{max-height:220px;overflow:auto;overflow-wrap:anywhere;padding-left:24px}.message.error{white-space:pre-line;overflow-wrap:anywhere}
@media(prefers-color-scheme:dark){:root{color:#e4e7ec;background:#101828;--panel:#182230;--line:#344054;--muted:#98a2b3;--blue:#528bff;--blue-dark:#3b76ed;--soft:#24344d;--danger:#f97066;--input:#101828;--shadow:0 8px 24px #0002}input,select,button{border-color:#475467}th{background:#202b3a;color:#d0d5dd}.trade,.label{color:#d0d5dd}.badge{background:#344054;color:#eaecf0}.badge.blue{background:#1d355c;color:#b2ccff}.badge.green{background:#123c2c;color:#75e0a7}.badge.orange{background:#4a3215;color:#fedf89}.badge.red{background:#4b2527;color:#fda29b}.order-summary{background:#202b3a}.warning{background:#3b2c16;border-color:#6b4a15;color:#fedf89}}
@media(max-width:760px){main{width:calc(100% - 24px);margin:24px auto}header{align-items:flex-start;flex-direction:column}section{padding:14px}.toolbar{grid-template-columns:1fr 1fr}.toolbar .trade-field{grid-column:1/-1}.toolbar button{width:100%}.pagination{align-items:flex-start;flex-direction:column}.page-actions{width:100%;justify-content:space-between}.order-summary{grid-template-columns:1fr 1fr}}
@media(max-width:420px){.toolbar{grid-template-columns:1fr}.toolbar .trade-field{grid-column:auto}.dialog form{padding:17px}.order-summary{grid-template-columns:1fr 1fr}}
[hidden]{display:none!important}.management-tabs{display:flex;gap:8px;border-bottom:1px solid var(--line);padding-bottom:14px;margin-bottom:20px}.management-tabs button{flex:0 1 auto;min-width:120px}.management-tabs [aria-disabled="true"]{opacity:.55;cursor:not-allowed}.management-tabs [aria-selected="true"]{background:var(--soft);border-color:var(--blue);color:var(--blue)}.panel-header{display:block;margin-bottom:18px}.panel-header p{color:var(--muted)}.toolbar.commission-toolbar{grid-template-columns:2fr 1.2fr auto auto}
@media(prefers-color-scheme:dark){.field label{color:#d0d5dd}}
@media(max-width:760px){.management-tabs button{flex:1;min-width:0}.toolbar.commission-toolbar{grid-template-columns:1fr 1fr}}
@media(max-width:420px){.toolbar.commission-toolbar{grid-template-columns:1fr}}
</style>
</head>
<body>
<main>
<header><div><div class="eyebrow">管理后台 · 订单与佣金</div><h1>订单与佣金管理</h1><p>查询与维护订单，独立管理用户佣金发放记录。</p></div></header>
<section aria-label="订单与佣金管理">
<div class="management-tabs" role="tablist" aria-label="管理内容">
<button id="ordersTab" type="button" role="tab" aria-controls="ordersPanel" aria-selected="true" tabindex="0">订单管理</button>
<button id="commissionsTab" type="button" role="tab" aria-controls="commissionsPanel" aria-selected="false" tabindex="-1">佣金记录</button>
</div>
<div id="ordersPanel" role="tabpanel" aria-labelledby="ordersTab" tabindex="0">
<header class="panel-header"><p>查询订单详情，修改待支付订单金额，删除符合条件的订单。</p></header>
<form class="toolbar" id="search">
<div class="field trade-field"><label for="trade">订单号</label><input id="trade" type="search" placeholder="输入订单号" autocomplete="off"></div>
<div class="field"><label for="email">用户邮箱</label><input id="email" type="search" placeholder="支持部分邮箱（用户名或域名）" autocomplete="off"></div>
<div class="field"><label for="status">订单状态</label><select id="status"><option value="">全部状态</option><option value="0">待支付</option><option value="1">开通中</option><option value="2">已取消</option><option value="3">已完成</option><option value="4">已折抵</option></select></div>
<button class="primary" type="submit">查询</button><button type="button" id="reset">重置</button>
</form>
<div id="message" class="message" role="status" aria-live="polite"></div>
<div class="batch-actions"><span id="selectedCount" role="status">已选 0 条</span><button id="batchDelete" class="danger" type="button" disabled>批量删除</button><span class="hint">仅选择当前页订单；整批删除全部成功或全部失败。</span></div>
<div class="table-wrap"><table><thead><tr><th><input id="selectAll" class="row-check" type="checkbox" aria-label="全选当前页可删除订单" disabled></th><th>订单号</th><th>用户</th><th>状态</th><th>订单金额</th><th>预计佣金</th><th>佣金状态</th><th>创建时间</th><th>操作</th></tr></thead><tbody id="rows"></tbody></table><div id="empty" class="empty hidden">暂无符合条件的订单</div></div>
<nav class="pagination" aria-label="分页"><span id="pages">—</span><div class="page-actions"><button id="prev" type="button" disabled aria-label="上一页">上一页</button><button id="next" type="button" disabled aria-label="下一页">下一页</button></div></nav>
</div>
<div id="commissionsPanel" class="hidden" role="tabpanel" aria-labelledby="commissionsTab" tabindex="0" hidden>
<header class="panel-header"><p>独立管理已发放记录，不删除订单，不扣用户余额。订单结算状态保持原样；发放中订单的记录不可删除。</p></header>
<form id="commissionSearch" class="toolbar commission-toolbar"><div class="field"><label for="commissionEmail">收佣金用户邮箱</label><input id="commissionEmail" type="search" maxlength="254" placeholder="支持部分邮箱，特殊字符按字面搜索"></div><div class="field"><label for="commissionTrade">订单号（可选）</label><input id="commissionTrade" type="search" maxlength="36"></div><button class="primary">查询佣金记录</button><button type="button" id="commissionReset">重置</button></form>
<p id="commissionMessage" class="message" role="status" aria-live="polite"></p>
<div class="batch-actions"><span id="commissionSelected">已选 0 条</span><button id="commissionBatch" type="button" class="danger" disabled>批量删除佣金记录</button><span class="hint">仅选择当前页，最多100条；整批全部成功或全部失败。</span></div>
<div class="table-wrap"><table><thead><tr><th><input id="commissionAll" class="row-check" type="checkbox" aria-label="全选当前页可删除佣金记录" disabled></th><th>收佣金用户邮箱</th><th>下单用户</th><th>订单号</th><th>订单金额</th><th>发放金额</th><th>时间</th><th>操作</th></tr></thead><tbody id="commissionRows"></tbody></table></div>
<nav class="pagination" aria-label="佣金记录分页"><span id="commissionPages">尚未查询</span><div class="page-actions"><button id="commissionPrev" type="button" disabled>上一页</button><button id="commissionNext" type="button" disabled>下一页</button></div></nav>
</div>
</section>
</main>
<dialog class="dialog" id="commissionDialog" aria-labelledby="commissionTitle"><form id="commissionDeleteForm"><div class="dialog-head"><h2 id="commissionTitle">删除佣金记录</h2><button class="icon-button" id="commissionClose" type="button" aria-label="关闭">×</button></div><p class="warning">将永久删除所选佣金记录并同步统计，保留订单及用户余额。订单结算状态保持原样。此操作不可撤销。</p><ul id="commissionDeleteList" class="batch-list"></ul><div class="field"><label for="commissionConfirm">输入“确认删除”以确认不可逆删除</label><input id="commissionConfirm" required autocomplete="off" placeholder="确认删除"></div><p id="commissionError" class="message error" role="alert"></p><div class="dialog-actions"><button id="commissionCancel" type="button">取消</button><button class="danger" type="submit">确认删除</button></div></form></dialog>
<dialog class="dialog" id="editDialog" aria-labelledby="editTitle"><form id="editForm"><div class="dialog-head"><div><h2 id="editTitle">修改订单金额</h2><p class="hint">仅可修改待支付订单。</p></div><button type="button" class="icon-button close" aria-label="关闭对话框">×</button></div><div class="order-summary" id="editSummary"></div><div class="field"><label for="amount">新金额（元）</label><input id="amount" type="number" min="0" max="21474836.47" step="0.01" inputmode="decimal" required></div><p class="hint">金额最多两位小数，提交时精确换算为分。</p><p id="editError" class="message error" role="alert"></p><div class="dialog-actions"><button type="button" class="close">取消</button><button class="primary submit" type="submit">保存修改</button></div></form></dialog>
<dialog class="dialog" id="deleteDialog" aria-labelledby="deleteTitle"><form id="deleteForm"><div class="dialog-head"><div><h2 id="deleteTitle">删除订单</h2><p class="hint" id="deleteHint">请核对订单信息后确认。</p></div><button type="button" class="icon-button close" aria-label="关闭对话框">×</button></div><div class="order-summary" id="deleteSummary"></div><div id="batchSummary" class="hidden"><p id="batchTotal"></p><ul id="batchTrades" class="batch-list"></ul></div><div class="warning">删除操作不可撤销。保留待发佣金的订单需先结算。未勾选“保留佣金记录”将删除所有相关用户佣金发放记录并同步统计，不扣减用户已入账余额。</div><label class="check"><input id="preserve" type="checkbox" checked><span>保留佣金记录</span></label><div class="field"><label id="confirmLabel" for="confirmTrade">输入“确认删除”以确认不可逆删除</label><input id="confirmTrade" type="text" placeholder="确认删除" autocomplete="off" required></div><p id="deleteError" class="message error" role="alert"></p><div class="dialog-actions"><button type="button" class="close">取消</button><button class="danger submit" type="submit">确认删除</button></div></form></dialog>
<script>
'use strict';
const api='/api/v1/order-manager/orders';
const el=id=>document.getElementById(id);
const statusNames=['待支付','开通中','已取消','已完成','已折抵'];
let filters={trade_no:'',email:'',status:''},page=1,last=0,busy=false,activeOrder=null,editTrigger=null,deleteTrigger=null;
let currentOrders=[],deleteOrders=[],batchMode=false;
const selected=new Set();
function message(text,error=false){const node=el('message');node.textContent=text;node.classList.toggle('error',error)}
function apiMessage(data){return Object.values(data?.errors||{}).flat()[0]||data?.message}
function authorization(){let entry;try{entry=JSON.parse(localStorage.getItem('XBOARD_ACCESS_TOKEN'))}catch{}if(typeof entry?.value!=='string'||!entry.value||!(entry.expire==null||entry.expire>Date.now()))throw new Error('未登录或登录已过期，请先登录管理后台。');return entry.value}
async function request(path,method='GET',body,base=api){const headers={Accept:'application/json',Authorization:authorization()};if(body)headers['Content-Type']='application/json';const response=await fetch(base+path,{method,headers,body:body?JSON.stringify(body):undefined,mode:'same-origin',redirect:'error',cache:'no-store'});const data=await response.json().catch(()=>null);if(!response.ok){if(response.status===401)throw new Error('登录已失效，请重新登录管理后台。');if(response.status===403)throw new Error('没有管理员操作权限。');throw new Error(apiMessage(data)||`请求失败（HTTP ${response.status}）`)}return data}
function yuan(value){const n=Number(value);return Number.isFinite(n)?(n/100).toFixed(2):'—'}
function statusBadge(value){const status=String(value);const span=document.createElement('span');span.className='badge '+({0:'orange',1:'blue',2:'red',3:'green',4:''}[status]||'');span.textContent=statusNames[Number(status)]||'未知';return span}
function createdDate(value){if(value===null||value===undefined||value==='')return '—';const date=new Date(Number(value)*1000);return Number.isFinite(date.getTime())?date.toLocaleString('zh-CN',{hour12:false}):'—'}
function commissionStatus(order){const raw=order.commission_status;if(raw===null||raw===undefined||raw==='')return '—';const names={0:'待确认',1:'发放中',2:'有效',3:'无效'};const span=document.createElement('span');span.className='badge '+({0:'orange',1:'blue',2:'green',3:'red'}[String(raw)]||'');span.textContent=names[String(raw)]||String(raw);return span}
function userLabel(order){return order.user_email||`ID: ${order.user_id??'—'}`}
function addSummary(container,order){container.replaceChildren();for(const [label,value] of [['订单号',order.trade_no],['用户邮箱',userLabel(order)],['状态',statusNames[Number(order.status)]||'未知'],['订单金额',`¥${yuan(order.total_amount)}`]]){const item=document.createElement('div');item.className='summary-item';const small=document.createElement('small');small.textContent=label;const strong=document.createElement('strong');strong.textContent=value??'—';item.append(small,strong);container.append(item)}}
function updateSelection(){
 updateManagementTabs();
 const eligible=currentOrders.filter(order=>order.can_delete!==false);
 el('selectedCount').textContent=`已选 ${selected.size} 条`;
 el('batchDelete').disabled=busy||selected.size===0;
 el('selectAll').disabled=busy||eligible.length===0;
 el('selectAll').checked=eligible.length>0&&eligible.every(order=>selected.has(order));
 el('selectAll').indeterminate=selected.size>0&&!el('selectAll').checked;
 el('rows').querySelectorAll('input.row-check').forEach((checkbox,index)=>{const order=currentOrders[index];checkbox.checked=selected.has(order);checkbox.disabled=busy||order.can_delete===false});
}
function render(orders){
 currentOrders=orders;
 const rows=el('rows');rows.replaceChildren();el('empty').textContent='暂无符合条件的订单';el('empty').classList.toggle('hidden',orders.length>0);
 for(const order of orders){
  const row=document.createElement('tr');
  const checkbox=document.createElement('input');checkbox.type='checkbox';checkbox.className='row-check';checkbox.disabled=busy||order.can_delete===false;checkbox.title=order.can_delete===false?(order.reason||'该订单不可删除。'):'';checkbox.setAttribute('aria-label',`选择订单 ${order.trade_no??''}`);checkbox.addEventListener('change',()=>{if(busy){checkbox.checked=selected.has(order);return}if(order.can_delete===false)return;if(checkbox.checked)selected.add(order);else selected.delete(order);updateSelection()});row.insertCell().append(checkbox);
  const trade=row.insertCell();trade.className='trade';trade.textContent=order.trade_no??'—';const user=row.insertCell();user.className='user';user.textContent=userLabel(order);row.insertCell().append(statusBadge(order.status));const amount=row.insertCell();amount.className='money';amount.textContent=`¥${yuan(order.total_amount)}`;const commission=row.insertCell();commission.className='money';commission.textContent=order.commission_balance==null?'—':`¥${yuan(order.commission_balance)}`;row.insertCell().append(commissionStatus(order));row.insertCell().textContent=createdDate(order.created_at);const cell=row.insertCell();cell.className='actions';
  if(String(order.status)==='0'&&/^\d+$/.test(String(order.id??''))){const button=document.createElement('button');button.type='button';button.textContent='修改金额';button.disabled=order.can_edit===false;button.title=order.edit_reason||'';button.setAttribute('aria-label',`修改订单 ${order.trade_no??''} 金额`);button.addEventListener('click',()=>openEdit(order,button));cell.append(button)}
  if(['2','3'].includes(String(order.status))&&/^\d+$/.test(String(order.id??''))){const button=document.createElement('button');button.type='button';button.className='danger';button.textContent='删除';button.disabled=order.can_delete===false;button.title=order.reason||'';button.setAttribute('aria-label',`删除订单 ${order.trade_no??''}`);button.addEventListener('click',()=>openDelete(order,button));cell.append(button)}
  if(!cell.childElementCount)cell.textContent='—';rows.append(row);
 }
 updateSelection();
}
async function load(target=1,notice=''){if(busy||commissionBusy)return;busy=true;selected.clear();currentOrders=[];el('rows').replaceChildren();updateSelection();el('prev').disabled=el('next').disabled=true;el('empty').classList.add('hidden');el('pages').textContent='读取中…';message(notice||'正在读取订单…');try{const params=new URLSearchParams({page:String(target)});for(const [key,value] of Object.entries(filters))if(value)params.set(key,value);const result=await request('?'+params);const p=Array.isArray(result?.data)?result:result?.data;if(!Array.isArray(p?.data)||!Number.isInteger(Number(p.current_page))||!Number.isInteger(Number(p.last_page))||Number(p.last_page)<1)throw new Error('订单接口返回的分页格式不正确。');page=Number(p.current_page);last=Number(p.last_page);if(page>last){busy=false;await load(last,notice);return}render(p.data);el('pages').textContent=`第 ${page} / ${last} 页 · 共 ${p.total??p.data.length} 条`;message([notice,p.data.length?'':'暂无符合条件的订单'].filter(Boolean).join(' '));el('prev').disabled=page<=1;el('next').disabled=page>=last}catch(error){page=target;last=0;el('pages').textContent='列表加载失败';el('empty').replaceChildren(document.createTextNode('无法读取订单列表。'));const retry=document.createElement('button');retry.type='button';retry.className='retry';retry.textContent='重试';retry.addEventListener('click',()=>load(page));el('empty').append(retry);el('empty').classList.remove('hidden');message(error.message,true)}finally{busy=false;updateSelection();el('prev').disabled=page<=1||last===0;el('next').disabled=page>=last||last===0}}
function openEdit(order,trigger){if(busy||order.can_edit===false)return;activeOrder=order;editTrigger=trigger;addSummary(el('editSummary'),order);el('amount').value=yuan(order.total_amount);el('editError').textContent='';el('editDialog').showModal();el('amount').focus()}
function deleteModeReason(){
 const preserve=el('preserve').checked;
 return deleteOrders.map(order=>{let reason='';if(order.can_delete===false)reason=order.reason||'该订单不可删除。';else if(preserve&&order.can_delete_preserve_commission===false)reason=order.delete_preserve_reason||order.reason||'当前模式不可删除。';else if(!preserve&&order.can_delete_clear_commission===false)reason=order.delete_clear_reason||order.reason||'当前模式不可删除。';return reason?`订单 ${order.trade_no??order.id}：${reason}`:''}).filter(Boolean).join('\n');
}
function updateDeleteMode(){const reason=deleteModeReason();el('deleteError').textContent=reason?(reason+(batchMode?'\n整批无法提交，请切换佣金模式或取消后回列表调整选择。':'')):'';el('deleteForm').querySelector('.submit').disabled=busy||!!reason}
el('preserve').addEventListener('change',()=>{if(!busy)updateDeleteMode()});
function openDelete(order,trigger){
 if(busy||order?.can_delete===false)return;
 batchMode=order===null;
 deleteOrders=batchMode?currentOrders.filter(item=>selected.has(item)):[order];
 if(!deleteOrders.length)return;
 deleteTrigger=trigger;
 el('deleteTitle').textContent=batchMode?'批量删除订单':'删除订单';
 el('deleteHint').textContent=batchMode?'整批全部成功或全部失败，不会跳过任何所选订单。':'请核对订单信息后确认。';
 el('deleteSummary').classList.toggle('hidden',batchMode);el('batchSummary').classList.toggle('hidden',!batchMode);
 el('batchTrades').replaceChildren();
 if(batchMode){el('batchTotal').textContent=`共 ${deleteOrders.length} 条订单，删除不可撤销：`;for(const item of deleteOrders){const li=document.createElement('li');li.textContent=item.trade_no??'—';el('batchTrades').append(li)}}else addSummary(el('deleteSummary'),order);
 el('confirmLabel').textContent='输入“确认删除”以确认不可逆删除';
 el('preserve').checked=true;el('preserve').disabled=false;el('confirmTrade').value='';updateDeleteMode();el('deleteDialog').showModal();el('confirmTrade').focus();
}
el('selectAll').addEventListener('change',()=>{if(busy){updateSelection();return}for(const order of currentOrders){if(order.can_delete===false)continue;if(el('selectAll').checked)selected.add(order);else selected.delete(order)}updateSelection()});
el('batchDelete').addEventListener('click',()=>openDelete(null,el('batchDelete')));
for(const dialog of [el('editDialog'),el('deleteDialog')]){dialog.querySelectorAll('.close').forEach(button=>button.addEventListener('click',()=>{if(!busy)dialog.close()}));dialog.addEventListener('cancel',event=>{if(busy)event.preventDefault()});dialog.addEventListener('close',()=>{const trigger=dialog===el('editDialog')?editTrigger:deleteTrigger;if(trigger?.isConnected&&!trigger.disabled)trigger.focus();else el('trade').focus()})}
function setDialogBusy(dialog,value){dialog.querySelectorAll('button,input').forEach(control=>{if(value){control.dataset.wasDisabled=String(control.disabled);control.disabled=true}else if(control.dataset.wasDisabled!==undefined){control.disabled=control.dataset.wasDisabled==='true';delete control.dataset.wasDisabled}})}
el('editForm').addEventListener('submit',async event=>{event.preventDefault();if(busy||!activeOrder)return;const raw=el('amount').value.trim();if(!/^\d+(?:\.\d{1,2})?$/.test(raw)){el('editError').textContent='请输入有效金额，最多两位小数。';return}const [whole,fraction='']=raw.split('.');const cents=Number(whole)*100+Number(fraction.padEnd(2,'0')),original=Number(activeOrder.total_amount);if(!Number.isSafeInteger(cents)||cents<0||cents>2147483647){el('editError').textContent='金额须为 0 至 21474836.47 元。';return}if(cents===original){el('editError').textContent='金额未变更。';return}busy=true;updateSelection();setDialogBusy(el('editDialog'),true);el('editError').textContent='正在保存…';try{const result=await request('/'+encodeURIComponent(activeOrder.id),'PUT',{total_amount:cents,original_amount:original});busy=false;setDialogBusy(el('editDialog'),false);el('editDialog').close();await load(page,result?.data?.message||result?.message||'订单金额已修改。')}catch(error){el('editError').textContent=error.message}finally{busy=false;setDialogBusy(el('editDialog'),false);updateSelection()}});
el('deleteForm').addEventListener('submit',async event=>{
 event.preventDefault();if(busy||!deleteOrders.length)return;
 if(deleteModeReason()){updateDeleteMode();return}
 const confirmation='确认删除';
 if(el('confirmTrade').value!==confirmation){el('deleteError').textContent='请输入“确认删除”以确认不可逆删除。';return}
 const preserve=el('preserve').checked;
 busy=true;updateSelection();setDialogBusy(el('deleteDialog'),true);el('deleteError').textContent='正在处理…';
 try{
  const orders=deleteOrders.map(order=>({id:order.id,original_amount:Number(order.total_amount),original_status:Number(order.status)}));
  const result=batchMode?await request('/batch-delete','POST',{preserve_commission:preserve,orders}):await request('/'+encodeURIComponent(orders[0].id),'DELETE',{preserve_commission:preserve,original_amount:orders[0].original_amount,original_status:orders[0].original_status});
  const notice=[result?.data?.message||result?.message||'订单已删除。',result?.data?.deleted_count!=null?`已删除 ${result.data.deleted_count} 条订单。`:''].filter(Boolean).join(' ');
  busy=false;setDialogBusy(el('deleteDialog'),false);el('deleteDialog').close();await load(page,notice);
 }catch(error){el('deleteError').textContent=error.message}finally{busy=false;setDialogBusy(el('deleteDialog'),false);updateSelection()}
});
el('search').addEventListener('submit',event=>{event.preventDefault();if(busy)return;filters={trade_no:el('trade').value.trim(),email:el('email').value.trim(),status:el('status').value};load(1)});
el('reset').addEventListener('click',()=>{if(busy)return;el('search').reset();filters={trade_no:'',email:'',status:''};load(1)});
el('prev').addEventListener('click',()=>{if(!busy&&page>1)load(page-1)});el('next').addEventListener('click',()=>{if(!busy&&page<last)load(page+1)});
const commissionApi='/api/v1/order-manager/commissions';
let commissionLogs=[],commissionSelection=new Set(),commissionTargets=[],commissionPage=1,commissionLast=0,commissionBusy=false,commissionFilters={},commissionSingle=false,commissionTrigger=null;
function commissionSelectionUpdate(){updateManagementTabs();const eligible=commissionLogs.filter(log=>log.can_delete);el('commissionSelected').textContent=`已选 ${commissionSelection.size} 条`;el('commissionBatch').disabled=commissionBusy||!commissionSelection.size;el('commissionAll').disabled=commissionBusy||!eligible.length;el('commissionAll').checked=!!eligible.length&&eligible.every(log=>commissionSelection.has(log));el('commissionAll').indeterminate=!!commissionSelection.size&&!el('commissionAll').checked;el('commissionRows').querySelectorAll('input').forEach((box,index)=>{box.checked=commissionSelection.has(commissionLogs[index]);box.disabled=commissionBusy||!commissionLogs[index].can_delete});el('commissionRows').querySelectorAll('button').forEach((button,index)=>{button.disabled=commissionBusy||!commissionLogs[index].can_delete})}
function commissionRender(){el('commissionRows').replaceChildren();for(const log of commissionLogs){const row=document.createElement('tr');const box=document.createElement('input');box.type='checkbox';box.className='row-check';box.setAttribute('aria-label',`选择佣金记录 ${log.id}`);box.addEventListener('change',()=>{if(commissionBusy)return;if(box.checked)commissionSelection.add(log);else commissionSelection.delete(log);commissionSelectionUpdate()});row.insertCell().append(box);for(const value of [log.invite_user_email||`ID: ${log.invite_user_id}`,log.user_email||`ID: ${log.user_id}`,log.trade_no,`¥${yuan(log.order_amount)}`,`¥${yuan(log.get_amount)}`,createdDate(log.created_at)])row.insertCell().textContent=value;const button=document.createElement('button');button.type='button';button.className='danger';button.textContent='删除';button.title=log.can_delete?'':'关联订单佣金发放中';button.addEventListener('click',()=>commissionOpen([log],true,button));row.insertCell().append(button);el('commissionRows').append(row)}}
async function commissionLoad(target=1,notice=''){if(busy||commissionBusy)return;commissionBusy=true;commissionSelection.clear();commissionLogs=[];commissionRender();commissionSelectionUpdate();el('commissionPrev').disabled=el('commissionNext').disabled=true;el('commissionMessage').textContent='正在读取佣金记录…';el('commissionMessage').classList.remove('error');try{const params=new URLSearchParams({...commissionFilters,page:String(target)});const result=await request('?'+params,'GET',undefined,commissionApi);if(!Array.isArray(result?.data))throw new Error('佣金接口分页格式不正确');commissionPage=Number(result.current_page);commissionLast=Number(result.last_page);if(commissionPage>commissionLast){commissionBusy=false;await commissionLoad(commissionLast,notice);return}commissionLogs=result.data;commissionRender();el('commissionPages').textContent=`第 ${commissionPage} / ${commissionLast} 页 · 共 ${result.total} 条`;el('commissionMessage').textContent=notice||(commissionLogs.length?'':'暂无符合条件的佣金记录')}catch(error){commissionLast=0;el('commissionPages').textContent='加载失败，请重新查询';el('commissionMessage').textContent=error.message;el('commissionMessage').classList.add('error')}finally{commissionBusy=false;commissionSelectionUpdate();el('commissionPrev').disabled=commissionPage<=1||!commissionLast;el('commissionNext').disabled=commissionPage>=commissionLast||!commissionLast}}
function commissionOpen(logs,single,trigger){if(commissionBusy||!logs.length||logs.some(log=>!log.can_delete))return;commissionTargets=logs;commissionSingle=single;commissionTrigger=trigger;el('commissionDeleteList').replaceChildren();for(const log of logs){const li=document.createElement('li');li.textContent=`${log.invite_user_email||log.invite_user_id} · ${log.trade_no} · ¥${yuan(log.get_amount)}`;el('commissionDeleteList').append(li)}el('commissionConfirm').value='';el('commissionError').textContent='';el('commissionDialog').showModal();el('commissionConfirm').focus()}
el('commissionAll').addEventListener('change',()=>{if(commissionBusy)return;for(const log of commissionLogs.filter(log=>log.can_delete)){if(el('commissionAll').checked)commissionSelection.add(log);else commissionSelection.delete(log)}commissionSelectionUpdate()});
el('commissionBatch').addEventListener('click',()=>commissionOpen(commissionLogs.filter(log=>commissionSelection.has(log)),false,el('commissionBatch')));
for(const id of ['commissionClose','commissionCancel'])el(id).addEventListener('click',()=>{if(!commissionBusy)el('commissionDialog').close()});
el('commissionDialog').addEventListener('cancel',event=>{if(commissionBusy)event.preventDefault()});el('commissionDialog').addEventListener('close',()=>{if(commissionTrigger?.isConnected&&!commissionTrigger.disabled)commissionTrigger.focus();else el('commissionEmail').focus()});
el('commissionDeleteForm').addEventListener('submit',async event=>{event.preventDefault();if(commissionBusy||!commissionTargets.length)return;if(el('commissionConfirm').value!=='确认删除'){el('commissionError').textContent='请输入“确认删除”以确认不可逆删除。';return}commissionBusy=true;commissionSelectionUpdate();setDialogBusy(el('commissionDialog'),true);try{const logs=commissionTargets.map(log=>Object.fromEntries(['id','invite_user_id','user_id','trade_no','order_amount','get_amount','created_at','updated_at'].map(key=>[key,log[key]])));const result=await request(commissionSingle?'/'+logs[0].id:'/batch-delete',commissionSingle?'DELETE':'POST',commissionSingle?{...logs[0],confirmation:'确认删除'}:{logs,confirmation:'确认删除'},commissionApi);commissionBusy=false;setDialogBusy(el('commissionDialog'),false);el('commissionDialog').close();await commissionLoad(commissionPage,result.message)}catch(error){el('commissionError').textContent=error.message}finally{commissionBusy=false;setDialogBusy(el('commissionDialog'),false);commissionSelectionUpdate()}});
el('commissionSearch').addEventListener('submit',event=>{event.preventDefault();if(commissionBusy)return;commissionFilters={email:el('commissionEmail').value.trim(),trade_no:el('commissionTrade').value.trim()};commissionLoad()});el('commissionReset').addEventListener('click',()=>{if(commissionBusy)return;el('commissionSearch').reset();commissionFilters={};commissionLoad()});el('commissionPrev').addEventListener('click',()=>{if(commissionPage>1)commissionLoad(commissionPage-1)});el('commissionNext').addEventListener('click',()=>{if(commissionPage<commissionLast)commissionLoad(commissionPage+1)});
const managementTabs=[el('ordersTab'),el('commissionsTab')];
let activeManagementTab=el('ordersTab');

function updateManagementTabs(){
 const blocked=busy||commissionBusy;
 for(const tab of managementTabs){
  tab.setAttribute('aria-disabled',String(blocked));
 }
}

function activateManagementTab(tab){
 if(busy||commissionBusy||[el('editDialog'),el('deleteDialog'),el('commissionDialog')].some(dialog=>dialog.open))return;
 if(tab===activeManagementTab){
  tab.focus();
  return;
 }
 selected.clear();
 commissionSelection.clear();
 updateSelection();
 commissionSelectionUpdate();
 activeManagementTab=tab;
 for(const item of managementTabs){
  const active=item===tab;
  item.setAttribute('aria-selected',String(active));
  item.tabIndex=active?0:-1;
  const panel=el(item.getAttribute('aria-controls'));
  panel.hidden=!active;
  panel.classList.toggle('hidden',!active);
 }
 tab.focus();
 if(tab===el('commissionsTab')){
  commissionLoad(commissionPage);
 }else{
  load(page);
 }
}

for(const tab of managementTabs){
 tab.addEventListener('click',()=>activateManagementTab(tab));
 tab.addEventListener('keydown',event=>{
  const index=managementTabs.indexOf(tab);
  let target;
  switch(event.key){
   case 'ArrowLeft':target=(index+managementTabs.length-1)%managementTabs.length;break;
   case 'ArrowRight':target=(index+1)%managementTabs.length;break;
   case 'Home':target=0;break;
   case 'End':target=managementTabs.length-1;break;
   default:return;
  }
  event.preventDefault();
  activateManagementTab(managementTabs[target]);
 });
}
load();
</script>
</body>
</html>
