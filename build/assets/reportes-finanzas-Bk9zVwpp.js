import{b as Z}from"./index-C90wyv3C.js";const i=s=>String(s??"").replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;").replace(/'/g,"&#039;"),x=(s,a=0)=>Number(s||0).toLocaleString("es-VE",{minimumFractionDigits:a,maximumFractionDigits:a}),_=(s,a="-")=>{const u=String(s??"").trim();return u!==""?u:a},$=(s,a,u="")=>{const c=_(s,"0,00"),d=String(a??"").trim(),m=`reportes-finanzas-amount-toggle ${String(u||"").trim()}`.trim();return d===""||d==="N/D"?`<span class="${i(m)}">${i(c)}</span>`:`
        <button
            type="button"
            class="${i(m)} js-reportes-finanzas-equivalent-toggle"
            data-native-label="${i(c)}"
            data-alternate-label="${i(`~ ${d}`)}"
            title="Tocar para ver equivalente temporal"
            aria-label="Ver equivalente temporal"
        >
            <span class="reportes-finanzas-amount-native">${i(c)}</span>
        </button>
    `},B=()=>window.BISAlerts||null,A=(s,a)=>{const u=String(a||"").trim();if(u!==""){if(B()?.toast){B().toast(s,u);return}window.alert(u)}},Y=s=>{const a=document.querySelector(s);if(!(a instanceof HTMLScriptElement))return null;try{return JSON.parse(a.textContent||"{}")}catch{return null}},j=s=>`
    <div class="reportes-finanzas-chart-empty">
        <i class="bi bi-graph-up-arrow" aria-hidden="true"></i>
        <span>${i(s)}</span>
    </div>
`,ee=(s,a)=>{if(!Array.isArray(s)||s.length===0)return j("Sin datos para el grafico.");const u=480,c=220,d=24,y=s.map(o=>Math.abs(Number(o?.value||0))),m=Math.max(...y,1),e=u-d*2,l=c-d*2,b=s.length>1?e/(s.length-1):e/2,L=s.map((o,w)=>{const S=Number(o?.value||0),h=d+b*w,M=d+l-Math.abs(S)/m*l;return{x:h,y:M,value:S,label:_(o?.short_label||o?.label,"Dato"),fullLabel:_(o?.value_label,"0,00"),alternateLabel:String(o?.alternate_equivalent_label||"").trim(),count:Number(o?.count||0)}}),T=L.map((o,w)=>`${w===0?"M":"L"} ${o.x.toFixed(2)} ${o.y.toFixed(2)}`).join(" "),E=`${T} L ${(d+e).toFixed(2)} ${(d+l).toFixed(2)} L ${d.toFixed(2)} ${(d+l).toFixed(2)} Z`;return`
        <div class="reportes-finanzas-chart-shell">
            <svg viewBox="0 0 ${u} ${c}" class="reportes-finanzas-chart-svg" role="img" aria-label="${i(a)}">
                <defs>
                    <linearGradient id="rf-line-gradient" x1="0%" x2="0%" y1="0%" y2="100%">
                        <stop offset="0%" stop-color="rgba(15, 118, 110, 0.34)"></stop>
                        <stop offset="100%" stop-color="rgba(15, 118, 110, 0.02)"></stop>
                    </linearGradient>
                </defs>
                <path d="${E}" fill="url(#rf-line-gradient)"></path>
                <path d="${T}" fill="none" stroke="#0f766e" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"></path>
                ${L.map(o=>`
                    <circle cx="${o.x}" cy="${o.y}" r="5.5" fill="#ffffff" stroke="${o.value<0?"#ef4444":"#0f766e"}" stroke-width="3"></circle>
                `).join("")}
            </svg>
            <div class="reportes-finanzas-chart-axis">
                ${L.map(o=>`<span>${i(o.label)}</span>`).join("")}
            </div>
            <div class="reportes-finanzas-chart-legend">
                ${L.slice(-3).map(o=>`
                    <span>
                        <strong>${i(o.label)}</strong>
                        <small>${$(o.fullLabel,o.alternateLabel,"reportes-finanzas-chart-amount")} | ${x(o.count,0)} ops.</small>
                    </span>
                `).join("")}
            </div>
        </div>
    `},te=(s,a)=>{if(!Array.isArray(s)||s.length===0)return j("Sin datos para el grafico.");const u=Math.max(...s.map(c=>Math.abs(Number(c?.value||0))),1);return`
        <div class="reportes-finanzas-bar-chart" role="img" aria-label="${i(a)}">
            ${s.map(c=>{const d=Math.abs(Number(c?.value||0)),y=Math.max(10,Math.round(d/u*100));return`
                    <article class="reportes-finanzas-bar-row">
                        <div class="reportes-finanzas-bar-copy">
                            <strong>${i(c?.label||"Dato")}</strong>
                            <small>${$(c?.value_label||"0,00",c?.alternate_equivalent_label||c?.equivalent_ves_label||"","reportes-finanzas-bar-amount")} | ${x(c?.count||0,0)} ops.</small>
                        </div>
                        <div class="reportes-finanzas-bar-track">
                            <span class="reportes-finanzas-bar-fill" style="width:${y}%"></span>
                        </div>
                    </article>
                `}).join("")}
        </div>
    `},ae=(s,a)=>{if(!Array.isArray(s)||s.length===0)return j("Sin datos para el grafico.");const u=s.reduce((m,e)=>m+Number(e?.value||0),0),c=["#0f766e","#059669","#0ea5e9","#f59e0b","#ef4444","#6366f1"];let d=0;const y=s.map((m,e)=>{const l=u>0?Number(m?.value||0)/u*100:0,b=`
            <circle
                cx="60"
                cy="60"
                r="42"
                fill="none"
                stroke="${c[e%c.length]}"
                stroke-width="14"
                stroke-linecap="round"
                stroke-dasharray="${l} ${100-l}"
                stroke-dashoffset="${-d}"
            ></circle>
        `;return d+=l,b});return`
        <div class="reportes-finanzas-donut-shell" role="img" aria-label="${i(a)}">
            <svg viewBox="0 0 120 120" class="reportes-finanzas-donut-chart">
                ${y.join("")}
                <circle cx="60" cy="60" r="27" fill="#ffffff"></circle>
                <text x="60" y="57" text-anchor="middle" class="reportes-finanzas-donut-value">${x(u,0)}</text>
                <text x="60" y="71" text-anchor="middle" class="reportes-finanzas-donut-label">%</text>
            </svg>
            <div class="reportes-finanzas-donut-legend">
                ${s.map((m,e)=>`
                    <span>
                        <i style="background:${c[e%c.length]}"></i>
                        <strong>${i(m?.label||"Dato")}</strong>
                        <small>${i(m?.value_label||"0%")}</small>
                    </span>
                `).join("")}
            </div>
        </div>
    `},C=(s,a)=>{!(s instanceof Element)&&!(s instanceof Document)||s.querySelectorAll(".js-reportes-finanzas-chart, .js-reportes-finanzas-preview-chart").forEach(u=>{if(!(u instanceof HTMLElement))return;const c=String(u.dataset.chart||"").trim(),d=a?.[c]||{},y=Array.isArray(d?.points)?d.points:[];if(c==="daily"){u.innerHTML=ee(y,String(d?.series_label||"Flujo diario"));return}if(c==="methods"){u.innerHTML=ae(y,String(d?.series_label||"Mix por metodo"));return}if(c==="nature"||c==="balances"){u.innerHTML=te(y,String(d?.series_label||"Finanzas"));return}u.innerHTML=j("Grafico no disponible.")})},ne=(s=document)=>{const a=s.querySelector("#reportes-finanzas-app");if(!(a instanceof HTMLElement)||a.dataset.moduleReady==="1")return;a.dataset.moduleReady="1";const u="bis:frame-shell-fullscreen",c="bis:frame-shell-fullscreen-state",d="reportes-finanzas-local-fullscreen-open",y=String(a.dataset.isEmbed||"0")==="1"&&window.parent!==window,m={options:String(a.dataset.optionsUrl||"").trim(),dashboard:String(a.dataset.dashboardUrl||"").trim(),list:String(a.dataset.listUrl||"").trim(),preview:String(a.dataset.previewUrl||"").trim()},e={refresh:a.querySelector(".js-reportes-finanzas-refresh"),fullscreen:a.querySelector(".js-reportes-finanzas-fullscreen"),preview:a.querySelector(".js-reportes-finanzas-preview"),download:a.querySelector(".js-reportes-finanzas-download"),apply:a.querySelector(".js-reportes-finanzas-apply"),search:a.querySelector(".js-reportes-finanzas-search"),branch:a.querySelector(".js-reportes-finanzas-branch"),account:a.querySelector(".js-reportes-finanzas-account"),method:a.querySelector(".js-reportes-finanzas-method"),currency:a.querySelector(".js-reportes-finanzas-currency"),nature:a.querySelector(".js-reportes-finanzas-nature"),from:a.querySelector(".js-reportes-finanzas-from"),to:a.querySelector(".js-reportes-finanzas-to"),tbody:a.querySelector(".js-reportes-finanzas-tbody"),mobileList:a.querySelector(".js-reportes-finanzas-mobile-list"),pagination:a.querySelector(".js-reportes-finanzas-pagination"),insights:a.querySelector(".js-reportes-finanzas-insights"),rankingAccounts:a.querySelector(".js-reportes-finanzas-ranking-accounts"),rankingMethods:a.querySelector(".js-reportes-finanzas-ranking-methods"),kpiBalance:a.querySelector(".js-reportes-finanzas-kpi-balance"),kpiBalanceCaption:a.querySelector(".js-reportes-finanzas-kpi-balance-caption"),kpiIncome:a.querySelector(".js-reportes-finanzas-kpi-income"),kpiExpense:a.querySelector(".js-reportes-finanzas-kpi-expense"),kpiNet:a.querySelector(".js-reportes-finanzas-kpi-net"),kpiPayments:a.querySelector(".js-reportes-finanzas-kpi-payments"),kpiAccounts:a.querySelector(".js-reportes-finanzas-kpi-accounts"),kpiIgtf:a.querySelector(".js-reportes-finanzas-kpi-igtf"),balanceStrip:a.querySelector(".js-reportes-finanzas-balance-strip"),chartNoteDaily:a.querySelector(".js-reportes-finanzas-chart-note-daily")},l={fullscreen:!1,allowAllBranches:!1,dashboard:null,searchTimer:null,pagination:{}};let b=null,L=0,T=null;const E=async(t,r={})=>{const n=new URL(t,window.location.href);Object.entries(r).forEach(([v,g])=>{const z=String(g??"").trim();if(z===""){n.searchParams.delete(v);return}n.searchParams.set(v,z)});const p=await fetch(n.toString(),{headers:{Accept:"application/json","X-Requested-With":"XMLHttpRequest"}}),f=await p.json().catch(()=>({}));if(!p.ok||f?.ok===!1)throw new Error(String(f?.message||"No se pudo completar la consulta financiera."));return f},o=(t,r,n,p=!1)=>{if(!(t instanceof HTMLSelectElement))return;const f=t.value,v=[];p?v.push('<option value="all">Todas</option>'):v.push(`<option value="">${i(n)}</option>`),(Array.isArray(r)?r:[]).forEach(g=>{const z=String(g?.value??g?.id??"").trim();z!==""&&v.push(`<option value="${i(z)}">${i(g?.label||z)}</option>`)}),t.innerHTML=v.join(""),[...t.options].some(g=>g.value===f)&&(t.value=f)},w=t=>{e.branch instanceof HTMLSelectElement&&(e.branch.value=String(t?.sucursal_id??"")),e.account instanceof HTMLSelectElement&&(e.account.value=String(t?.cuenta_id??"")),e.method instanceof HTMLSelectElement&&(e.method.value=String(t?.metodo_id??"")),e.currency instanceof HTMLSelectElement&&(e.currency.value=String(t?.moneda??"")),e.nature instanceof HTMLSelectElement&&(e.nature.value=String(t?.naturaleza??"")),e.from instanceof HTMLInputElement&&(e.from.value=String(t?.fecha_desde??"")),e.to instanceof HTMLInputElement&&(e.to.value=String(t?.fecha_hasta??"")),e.search instanceof HTMLInputElement&&(e.search.value=String(t?.q??""))},S=(t={})=>({sucursal_id:e.branch instanceof HTMLSelectElement?e.branch.value:"",cuenta_id:e.account instanceof HTMLSelectElement?e.account.value:"",metodo_id:e.method instanceof HTMLSelectElement?e.method.value:"",moneda:e.currency instanceof HTMLSelectElement?e.currency.value:"",naturaleza:e.nature instanceof HTMLSelectElement?e.nature.value:"",fecha_desde:e.from instanceof HTMLInputElement?e.from.value:"",fecha_hasta:e.to instanceof HTMLInputElement?e.to.value:"",q:e.search instanceof HTMLInputElement?e.search.value:"",per_page:25,...t}),h=(t=!1)=>{const r=new URL(m.preview,window.location.href);Object.entries(S({})).forEach(([n,p])=>{const f=String(p??"").trim();f!==""&&r.searchParams.set(n,f)}),t&&r.searchParams.set("download","1"),window.open(r.toString(),"_blank","noopener")},M=(t,{applyLocal:r=!y}={})=>{if(l.fullscreen=!!t,e.fullscreen instanceof HTMLButtonElement){const n=e.fullscreen.querySelector("i");e.fullscreen.classList.toggle("is-active",l.fullscreen),e.fullscreen.setAttribute("aria-pressed",l.fullscreen?"true":"false"),e.fullscreen.setAttribute("title",l.fullscreen?"Salir de pantalla completa":"Pantalla completa"),e.fullscreen.setAttribute("aria-label",l.fullscreen?"Salir de pantalla completa":"Pantalla completa"),n instanceof HTMLElement&&(n.className=l.fullscreen?"bi bi-fullscreen-exit":"bi bi-arrows-fullscreen")}r&&(document.documentElement.classList.toggle(d,l.fullscreen),document.body.classList.toggle(d,l.fullscreen),a.classList.toggle("is-view-fullscreen",l.fullscreen))},k=t=>{if(!y)return!1;try{return window.parent.postMessage({type:u,active:!!t},window.location.origin),!0}catch{return!1}},R=()=>(b instanceof HTMLElement||(b=document.createElement("div"),b.className="reportes-finanzas-floating-equivalent",b.setAttribute("role","tooltip"),b.setAttribute("aria-live","polite"),b.innerHTML=`
            <span class="reportes-finanzas-floating-equivalent-kicker">Equivalente</span>
            <strong class="reportes-finanzas-floating-equivalent-value"></strong>
            <small class="reportes-finanzas-floating-equivalent-note">Calculado con la tasa vigente</small>
        `,document.body.appendChild(b)),b),q=()=>{L>0&&(window.clearTimeout(L),L=0),b instanceof HTMLElement&&(b.classList.remove("is-visible"),b.removeAttribute("data-placement")),T instanceof HTMLButtonElement&&(T.classList.remove("is-showing-equivalent"),T.removeAttribute("aria-describedby"),delete T.dataset.toggleTimer),T=null},D=t=>{if(!(t instanceof HTMLButtonElement))return;const r=String(t.dataset.nativeLabel||"").trim(),n=String(t.dataset.alternateLabel||t.dataset.vesLabel||"").trim();if(r===""||n==="")return;q();const p=R(),f=t.getBoundingClientRect(),v=p.querySelector(".reportes-finanzas-floating-equivalent-value");v instanceof HTMLElement&&(v.textContent=n);const g="reportes-finanzas-equivalent-tooltip";p.id=g,t.setAttribute("aria-describedby",g),T=t;const z=f.bottom+104>window.innerHeight&&f.top>104;p.setAttribute("data-placement",z?"top":"bottom");const P=Math.min(Number(p.offsetWidth||190),Math.max(190,window.innerWidth-24)),G=12+P/2,K=window.innerWidth-12-P/2,Q=f.left+f.width/2;p.style.left=`${Math.round(Math.max(G,Math.min(K,Q)))}px`,p.style.top=`${Math.round(z?Math.max(12,f.top-12):Math.max(12,Math.min(window.innerHeight-42,f.bottom+12)))}px`,t.classList.add("is-showing-equivalent"),p.classList.add("is-visible"),L=window.setTimeout(()=>{q()},3200),t.dataset.toggleTimer=String(L)},I=(t={})=>{const r=(n,p,f,v)=>{n instanceof HTMLElement&&(n.innerHTML=$(p,f,v))};if(e.kpiBalance instanceof HTMLElement&&(e.kpiBalance.textContent=_(t.balance_total_label,"0,00")),e.kpiBalanceCaption instanceof HTMLElement&&(e.kpiBalanceCaption.textContent=_(t.balance_caption,"Saldo por moneda")),r(e.kpiIncome,t.income_total_label,t.income_total_alternate_label,"reportes-finanzas-kpi-amount"),r(e.kpiExpense,t.expense_total_label,t.expense_total_alternate_label,"reportes-finanzas-kpi-amount"),r(e.kpiNet,t.net_total_label,t.net_total_alternate_label,"reportes-finanzas-kpi-amount"),e.kpiPayments instanceof HTMLElement&&(e.kpiPayments.textContent=_(t.payments_count_label,"0")),e.kpiAccounts instanceof HTMLElement&&(e.kpiAccounts.textContent=_(t.active_accounts_label,"0")),r(e.kpiIgtf,t.igtf_total_label,t.igtf_total_alternate_label,"reportes-finanzas-kpi-amount"),e.balanceStrip instanceof HTMLElement){const n=Array.isArray(t.balance_by_currency)?t.balance_by_currency:[];e.balanceStrip.innerHTML=n.length?n.map(p=>`
                    <span>
                        <strong>${i(p?.currency||"VES")}</strong>
                        ${$(p?.total_label||"0,00",p?.total_alternate_equivalent_label||p?.total_ves_equivalent_label||"","reportes-finanzas-balance-amount")}
                        <small>${x(p?.accounts||0,0)} cuentas</small>
                    </span>
                `).join(""):"<span><strong>Saldo</strong> Sin cuentas financieras para el filtro.</span>"}},U=t=>{if(!(e.insights instanceof HTMLElement))return;const r=Array.isArray(t)?t.slice(0,4):[];e.insights.innerHTML=r.length?r.map(n=>`
                <article class="reportes-finanzas-insight-card">
                    <small>${i(n?.title||"Insight")}</small>
                    <strong>${i(n?.title||"Lectura ejecutiva")}</strong>
                    <p class="mb-0">${i(n?.body||"")}</p>
                </article>
            `).join(""):`
                <article class="reportes-finanzas-insight-card">
                    <small>Insight</small>
                    <strong>Sin datos suficientes</strong>
                    <p class="mb-0">No hay operaciones para generar lectura ejecutiva del periodo.</p>
                </article>
            `},N=(t,r,n)=>{if(!(t instanceof HTMLElement))return;const p=Array.isArray(r)?r:[];if(!p.length){t.innerHTML=`<div class="reportes-finanzas-ranking-empty">${i(n)}</div>`;return}t.innerHTML=p.map((f,v)=>{const g=$(f?.metric_label||"0,00",f?.alternate_equivalent_label||f?.equivalent_ves_label||"","reportes-finanzas-ranking-metric");return`
                <article class="reportes-finanzas-ranking-item">
                    <div class="reportes-finanzas-ranking-index">${v+1}</div>
                    <div class="reportes-finanzas-ranking-copy">
                        <strong>${i(f?.label||"Dato")}</strong>
                        <small>${i(f?.support_label||"")}</small>
                    </div>
                    ${g}
                </article>
            `}).join("")},O=t=>{if(!(e.pagination instanceof HTMLElement))return;const r=Number(t?.current_page||1),n=Number(t?.last_page||1);if(l.pagination={current_page:r,last_page:n,total:Number(t?.total||0)},n<=1){e.pagination.innerHTML="";return}const p=Math.max(1,r-2),f=Math.min(n,r+2),v=[];for(let g=p;g<=f;g+=1)v.push(`<button type="button" class="master-page-btn ${g===r?"is-active":""}" data-page="${g}">${g}</button>`);e.pagination.innerHTML=`
            <button type="button" class="master-page-btn" data-page="${Math.max(1,r-1)}" ${r<=1?"disabled":""} aria-label="Pagina anterior">
                <i class="bi bi-chevron-left" aria-hidden="true"></i>
            </button>
            ${v.join("")}
            <button type="button" class="master-page-btn" data-page="${Math.min(n,r+1)}" ${r>=n?"disabled":""} aria-label="Pagina siguiente">
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </button>
            <span class="master-page-info">Pagina ${r} de ${n}</span>
        `},W=t=>{const r=Array.isArray(t)?t:[];e.tbody instanceof HTMLElement&&(e.tbody.innerHTML=r.length?r.map(n=>`
                    <tr>
                        <td>${i(n?.date_label||"-")}</td>
                        <td>
                            <div class="reportes-finanzas-table-main">
                                <strong>${i(n?.source_label||"Movimiento")}</strong>
                                <small>${i(n?.description||"-")}</small>
                            </div>
                        </td>
                        <td>${i(n?.branch_label||"Sin sucursal")}</td>
                        <td>
                            <div class="reportes-finanzas-table-main">
                                <strong>${i(n?.account_label||"Sin cuenta")}</strong>
                                <small>${i(n?.method_label||"Sin metodo")}</small>
                            </div>
                        </td>
                        <td><span class="reportes-finanzas-status-badge ${n?.naturaleza==="debito"?"is-debit":"is-credit"}">${i(n?.naturaleza_label||"-")}</span></td>
                        <td><span class="reportes-finanzas-currency-chip">${i(n?.moneda||"VES")}</span></td>
                        <td>${$(n?.amount_native_label||"0,00",n?.amount_alternate_equivalent_label||"","reportes-finanzas-table-amount")}</td>
                        <td>${i(n?.reference||"-")}</td>
                    </tr>
                `).join(""):'<tr><td colspan="8" class="py-4 text-muted">No hay operaciones financieras para los filtros actuales.</td></tr>'),e.mobileList instanceof HTMLElement&&(e.mobileList.innerHTML=r.length?r.map(n=>`
                    <article class="products-mobile-card reportes-finanzas-mobile-card">
                        <div class="products-mobile-card-head">
                            <div class="products-mobile-card-head-main">
                                <span class="products-mobile-chip">${i(n?.source_label||"Movimiento")}</span>
                                <span class="reportes-finanzas-status-badge ${n?.naturaleza==="debito"?"is-debit":"is-credit"}">${i(n?.naturaleza_label||"-")}</span>
                            </div>
                            <span class="master-code-chip">${i(n?.moneda||"VES")}</span>
                        </div>
                        <div class="products-mobile-main reportes-finanzas-mobile-main">
                            <div class="products-mobile-main-copy">
                                <strong class="products-mobile-title">${i(n?.reference||"Sin referencia")}</strong>
                                <p class="products-mobile-subtitle mb-1">${i(n?.account_label||"Sin cuenta")} / ${i(n?.method_label||"Sin metodo")}</p>
                                <div class="reportes-finanzas-mobile-meta">
                                    <span>${i(n?.date_label||"-")}</span>
                                    <span>${i(n?.branch_label||"Sin sucursal")}</span>
                                </div>
                            </div>
                        </div>
                        <div class="reportes-finanzas-mobile-totals">
                            <div>
                                <small>Monto</small>
                                <strong>${$(n?.amount_native_label||"0,00",n?.amount_alternate_equivalent_label||"","reportes-finanzas-mobile-amount")}</strong>
                            </div>
                        </div>
                    </article>
                `).join(""):'<div class="products-mobile-empty">No hay operaciones financieras para los filtros actuales.</div>')},V=async()=>{const t=await E(m.dashboard,S({}));l.dashboard=t?.data||{},I(l.dashboard?.summary||{}),U(l.dashboard?.insights||[]),N(e.rankingAccounts,l.dashboard?.rankings?.accounts?.items||[],"Sin cuentas destacadas para el filtro."),N(e.rankingMethods,l.dashboard?.rankings?.methods?.items||[],"Sin metodos destacados para el filtro."),C(a,l.dashboard?.charts||{}),e.chartNoteDaily instanceof HTMLElement&&(e.chartNoteDaily.textContent=_(l.dashboard?.charts?.daily?.series_label,"Neto"))},X=async(t=1)=>{const r=await E(m.list,S({page:t}));W(r?.rows||[]),O(r?.meta||{})},H=async(t=1)=>{try{e.tbody instanceof HTMLElement&&(e.tbody.innerHTML='<tr><td colspan="8" class="py-4 text-muted">Actualizando reporte financiero...</td></tr>'),e.mobileList instanceof HTMLElement&&(e.mobileList.innerHTML='<div class="products-mobile-empty">Actualizando reporte financiero...</div>'),await Promise.all([V(),X(t)])}catch(r){A("error",r?.message||"No se pudo actualizar el reporte financiero."),e.tbody instanceof HTMLElement&&(e.tbody.innerHTML='<tr><td colspan="8" class="py-4 text-danger">Error cargando reporte financiero.</td></tr>'),e.mobileList instanceof HTMLElement&&(e.mobileList.innerHTML='<div class="products-mobile-empty text-danger">Error cargando reporte financiero.</div>')}},J=async()=>{const r=(await E(m.options))?.data||{};l.allowAllBranches=!!r?.allow_all_branches,o(e.branch,r?.sucursales||[],"Sucursal",l.allowAllBranches),o(e.account,r?.cuentas||[],"Todas",!1),o(e.method,r?.metodos||[],"Todos",!1),o(e.currency,r?.monedas||[],"Todas",!1),o(e.nature,r?.naturalezas||[],"Todos",!1),w(r?.defaults||{})};e.refresh instanceof HTMLButtonElement&&e.refresh.addEventListener("click",()=>H(1)),e.apply instanceof HTMLButtonElement&&e.apply.addEventListener("click",()=>H(1)),e.preview instanceof HTMLButtonElement&&e.preview.addEventListener("click",()=>h(!1)),e.download instanceof HTMLButtonElement&&e.download.addEventListener("click",()=>h(!0)),e.fullscreen instanceof HTMLButtonElement&&e.fullscreen.addEventListener("click",()=>{const t=!l.fullscreen;if(k(t)){M(t,{applyLocal:!1});return}M(t)}),a.addEventListener("click",t=>{const r=t.target instanceof Element?t.target.closest(".js-reportes-finanzas-equivalent-toggle"):null;r instanceof HTMLButtonElement&&D(r)}),e.pagination instanceof HTMLElement&&e.pagination.addEventListener("click",t=>{const r=t.target instanceof Element?t.target.closest("[data-page]"):null;if(!(r instanceof HTMLButtonElement))return;const n=Number(r.dataset.page||1);n>0&&H(n)}),e.search instanceof HTMLInputElement&&e.search.addEventListener("input",()=>{window.clearTimeout(l.searchTimer),l.searchTimer=window.setTimeout(()=>H(1),360)}),[e.branch,e.account,e.method,e.currency,e.nature,e.from,e.to].forEach(t=>{(t instanceof HTMLInputElement||t instanceof HTMLSelectElement)&&t.addEventListener("change",()=>H(1))}),window.addEventListener("message",t=>{t.origin===window.location.origin&&t?.data?.type===c&&M(!!t.data.active,{applyLocal:!1})}),window.addEventListener("scroll",q,{passive:!0}),window.addEventListener("resize",q,{passive:!0}),M(!1),J().then(()=>H(1)).catch(t=>{A("error",t?.message||"No se pudieron cargar las opciones del reporte financiero.")})},re=(s=document)=>{const a=s.querySelector("#reportes-finanzas-preview");if(!(a instanceof HTMLElement)||a.dataset.previewReady==="1")return;a.dataset.previewReady="1";const u=document.querySelector('meta[name="csrf-token"]')?.getAttribute("content")||"",c=Y("#reportes-finanzas-preview-payload")||{},d=a.querySelector(".js-reportes-finanzas-preview-status"),y=a.querySelector(".js-reportes-finanzas-preview-print"),m=a.querySelector(".js-reportes-finanzas-preview-download"),e=String(a.dataset.pdfUrl||"").trim(),l=String(a.dataset.downloadFilename||"reporte-finanzas-360.pdf").trim(),b=String(a.dataset.autoDownload||"0")==="1",L=o=>{d instanceof HTMLElement&&(d.textContent=String(o||""))},T=(o,w)=>{const S=URL.createObjectURL(o),h=document.createElement("a");h.href=S,h.download=w,document.body.appendChild(h),h.click(),h.remove(),window.setTimeout(()=>URL.revokeObjectURL(S),1200)},E=async()=>{if(e==="")throw new Error("No se encontro la ruta de exportacion PDF.");const o=Array.from(a.querySelectorAll(".js-reportes-finanzas-paper"));if(o.length===0)throw new Error("No hay paginas disponibles para exportar.");const w=[];for(let h=0;h<o.length;h+=1){const M=o[h];if(!(M instanceof HTMLElement))continue;L(`Rasterizando pagina ${h+1} de ${o.length}...`);const k=await Z(M,{quality:.92,pixelRatio:Math.min(1.6,Math.max(1,Number(window.devicePixelRatio||1))),cacheBust:!1,backgroundColor:"#ffffff",width:Math.max(794,M.scrollWidth||M.clientWidth||794),height:Math.max(1123,M.scrollHeight||M.clientHeight||1123)});typeof k=="string"&&k.startsWith("data:image/jpeg")&&w.push(k)}if(w.length===0)throw new Error("No se pudieron generar las imagenes del reporte.");L("Construyendo archivo PDF...");const S=await fetch(e,{method:"POST",headers:{"Content-Type":"application/json",Accept:"application/pdf,application/json","X-Requested-With":"XMLHttpRequest","X-CSRF-TOKEN":u},body:JSON.stringify({filename:l,pages:w})});if(!S.ok){const h=await S.json().catch(()=>({}));throw new Error(String(h?.message||"No se pudo generar el PDF."))}T(await S.blob(),l),L("PDF generado correctamente.")};C(a,c?.charts||{}),y instanceof HTMLButtonElement&&y.addEventListener("click",()=>window.print()),m instanceof HTMLButtonElement&&m.addEventListener("click",async()=>{try{await E()}catch(o){A("error",o?.message||"No se pudo descargar el PDF."),L("Fallo la exportacion PDF. Puedes imprimir desde el navegador.")}}),b&&window.setTimeout(async()=>{try{await E()}catch{L("Fallo la exportacion PDF. Abriendo impresion del navegador..."),window.setTimeout(()=>window.print(),260)}},280)},F=(s=document)=>{ne(s),re(s)};document.readyState==="loading"?document.addEventListener("DOMContentLoaded",()=>F(document),{once:!0}):F(document);export{F as default};
