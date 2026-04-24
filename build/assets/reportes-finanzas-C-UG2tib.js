import{b as Y}from"./index-C90wyv3C.js";const l=r=>String(r??"").replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;").replace(/'/g,"&#039;"),q=(r,a=0)=>Number(r||0).toLocaleString("es-VE",{minimumFractionDigits:a,maximumFractionDigits:a}),$=(r,a="-")=>{const d=String(r??"").trim();return d!==""?d:a},H=(r,a,d="")=>{const c=$(r,"0,00"),u=String(a??"").trim(),h=`reportes-finanzas-amount-toggle ${String(d||"").trim()}`.trim();return u===""||u==="N/D"?`<span class="${l(h)}">${l(c)}</span>`:`
        <button
            type="button"
            class="${l(h)} js-reportes-finanzas-equivalent-toggle"
            data-native-label="${l(c)}"
            data-alternate-label="${l(`~ ${u}`)}"
            title="Tocar para ver equivalente temporal"
            aria-label="Ver equivalente temporal"
        >
            <span class="reportes-finanzas-amount-native">${l(c)}</span>
        </button>
    `},P=()=>window.BISAlerts||null,A=(r,a)=>{const d=String(a||"").trim();if(d!==""){if(P()?.toast){P().toast(r,d);return}window.alert(d)}},ee=r=>{const a=document.querySelector(r);if(!(a instanceof HTMLScriptElement))return null;try{return JSON.parse(a.textContent||"{}")}catch{return null}},j=r=>`
    <div class="reportes-finanzas-chart-empty">
        <i class="bi bi-graph-up-arrow" aria-hidden="true"></i>
        <span>${l(r)}</span>
    </div>
`,te=(r,a)=>{if(!Array.isArray(r)||r.length===0)return j("Sin datos para el grafico.");const d=480,c=220,u=24,L=r.map(o=>Math.abs(Number(o?.value||0))),h=Math.max(...L,1),v=d-u*2,e=c-u*2,i=r.length>1?v/(r.length-1):v/2,m=r.map((o,S)=>{const M=Number(o?.value||0),g=u+i*S,T=u+e-Math.abs(M)/h*e;return{x:g,y:T,value:M,label:$(o?.short_label||o?.label,"Dato"),fullLabel:$(o?.value_label,"0,00"),alternateLabel:String(o?.alternate_equivalent_label||"").trim(),count:Number(o?.count||0)}}),E=m.map((o,S)=>`${S===0?"M":"L"} ${o.x.toFixed(2)} ${o.y.toFixed(2)}`).join(" "),w=`${E} L ${(u+v).toFixed(2)} ${(u+e).toFixed(2)} L ${u.toFixed(2)} ${(u+e).toFixed(2)} Z`;return`
        <div class="reportes-finanzas-chart-shell">
            <svg viewBox="0 0 ${d} ${c}" class="reportes-finanzas-chart-svg" role="img" aria-label="${l(a)}">
                <defs>
                    <linearGradient id="rf-line-gradient" x1="0%" x2="0%" y1="0%" y2="100%">
                        <stop offset="0%" stop-color="rgba(15, 118, 110, 0.34)"></stop>
                        <stop offset="100%" stop-color="rgba(15, 118, 110, 0.02)"></stop>
                    </linearGradient>
                </defs>
                <path d="${w}" fill="url(#rf-line-gradient)"></path>
                <path d="${E}" fill="none" stroke="#0f766e" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"></path>
                ${m.map(o=>`
                    <circle cx="${o.x}" cy="${o.y}" r="5.5" fill="#ffffff" stroke="${o.value<0?"#ef4444":"#0f766e"}" stroke-width="3"></circle>
                `).join("")}
            </svg>
            <div class="reportes-finanzas-chart-axis">
                ${m.map(o=>`<span>${l(o.label)}</span>`).join("")}
            </div>
            <div class="reportes-finanzas-chart-legend">
                ${m.slice(-3).map(o=>`
                    <span>
                        <strong>${l(o.label)}</strong>
                        <small>${H(o.fullLabel,o.alternateLabel,"reportes-finanzas-chart-amount")} | ${q(o.count,0)} ops.</small>
                    </span>
                `).join("")}
            </div>
        </div>
    `},ae=(r,a)=>{if(!Array.isArray(r)||r.length===0)return j("Sin datos para el grafico.");const d=Math.max(...r.map(c=>Math.abs(Number(c?.value||0))),1);return`
        <div class="reportes-finanzas-bar-chart" role="img" aria-label="${l(a)}">
            ${r.map(c=>{const u=Math.abs(Number(c?.value||0)),L=Math.max(10,Math.round(u/d*100));return`
                    <article class="reportes-finanzas-bar-row">
                        <div class="reportes-finanzas-bar-copy">
                            <strong>${l(c?.label||"Dato")}</strong>
                            <small>${H(c?.value_label||"0,00",c?.alternate_equivalent_label||c?.equivalent_ves_label||"","reportes-finanzas-bar-amount")} | ${q(c?.count||0,0)} ops.</small>
                        </div>
                        <div class="reportes-finanzas-bar-track">
                            <span class="reportes-finanzas-bar-fill" style="width:${L}%"></span>
                        </div>
                    </article>
                `}).join("")}
        </div>
    `},ne=(r,a)=>{if(!Array.isArray(r)||r.length===0)return j("Sin datos para el grafico.");const d=r.reduce((h,v)=>h+Number(v?.value||0),0),c=["#0f766e","#059669","#0ea5e9","#f59e0b","#ef4444","#6366f1"];let u=0;const L=r.map((h,v)=>{const e=d>0?Number(h?.value||0)/d*100:0,i=`
            <circle
                cx="60"
                cy="60"
                r="42"
                fill="none"
                stroke="${c[v%c.length]}"
                stroke-width="14"
                stroke-linecap="round"
                stroke-dasharray="${e} ${100-e}"
                stroke-dashoffset="${-u}"
            ></circle>
        `;return u+=e,i});return`
        <div class="reportes-finanzas-donut-shell" role="img" aria-label="${l(a)}">
            <svg viewBox="0 0 120 120" class="reportes-finanzas-donut-chart">
                ${L.join("")}
                <circle cx="60" cy="60" r="27" fill="#ffffff"></circle>
                <text x="60" y="57" text-anchor="middle" class="reportes-finanzas-donut-value">${q(d,0)}</text>
                <text x="60" y="71" text-anchor="middle" class="reportes-finanzas-donut-label">%</text>
            </svg>
            <div class="reportes-finanzas-donut-legend">
                ${r.map((h,v)=>`
                    <span>
                        <i style="background:${c[v%c.length]}"></i>
                        <strong>${l(h?.label||"Dato")}</strong>
                        <small>${l(h?.value_label||"0%")}</small>
                    </span>
                `).join("")}
            </div>
        </div>
    `},D=(r,a)=>{!(r instanceof Element)&&!(r instanceof Document)||r.querySelectorAll(".js-reportes-finanzas-chart, .js-reportes-finanzas-preview-chart").forEach(d=>{if(!(d instanceof HTMLElement))return;const c=String(d.dataset.chart||"").trim(),u=a?.[c]||{},L=Array.isArray(u?.points)?u.points:[];if(c==="daily"){d.innerHTML=te(L,String(u?.series_label||"Flujo diario"));return}if(c==="methods"){d.innerHTML=ne(L,String(u?.series_label||"Mix por metodo"));return}if(c==="nature"||c==="balances"){d.innerHTML=ae(L,String(u?.series_label||"Finanzas"));return}d.innerHTML=j("Grafico no disponible.")})},se=(r=document)=>{const a=r.querySelector("#reportes-finanzas-app");if(!(a instanceof HTMLElement)||a.dataset.moduleReady==="1")return;a.dataset.moduleReady="1";const d="bis:frame-shell-fullscreen",c="bis:frame-shell-fullscreen-state",u="reportes-finanzas-local-fullscreen-open",L="reportes-list-fullscreen-open",h=String(a.dataset.isEmbed||"0")==="1"&&window.parent!==window,v={options:String(a.dataset.optionsUrl||"").trim(),dashboard:String(a.dataset.dashboardUrl||"").trim(),list:String(a.dataset.listUrl||"").trim(),preview:String(a.dataset.previewUrl||"").trim()},e={refresh:a.querySelector(".js-reportes-finanzas-refresh"),fullscreen:a.querySelector(".js-reportes-finanzas-fullscreen"),preview:a.querySelector(".js-reportes-finanzas-preview"),download:a.querySelector(".js-reportes-finanzas-download"),apply:a.querySelector(".js-reportes-finanzas-apply"),search:a.querySelector(".js-reportes-finanzas-search"),branch:a.querySelector(".js-reportes-finanzas-branch"),account:a.querySelector(".js-reportes-finanzas-account"),method:a.querySelector(".js-reportes-finanzas-method"),currency:a.querySelector(".js-reportes-finanzas-currency"),nature:a.querySelector(".js-reportes-finanzas-nature"),from:a.querySelector(".js-reportes-finanzas-from"),to:a.querySelector(".js-reportes-finanzas-to"),listShell:a.querySelector(".js-reportes-finanzas-list-shell"),listFullscreen:a.querySelector(".js-reportes-finanzas-list-fullscreen"),tbody:a.querySelector(".js-reportes-finanzas-tbody"),mobileList:a.querySelector(".js-reportes-finanzas-mobile-list"),pagination:a.querySelector(".js-reportes-finanzas-pagination"),insights:a.querySelector(".js-reportes-finanzas-insights"),rankingAccounts:a.querySelector(".js-reportes-finanzas-ranking-accounts"),rankingMethods:a.querySelector(".js-reportes-finanzas-ranking-methods"),kpiBalance:a.querySelector(".js-reportes-finanzas-kpi-balance"),kpiBalanceCaption:a.querySelector(".js-reportes-finanzas-kpi-balance-caption"),kpiIncome:a.querySelector(".js-reportes-finanzas-kpi-income"),kpiExpense:a.querySelector(".js-reportes-finanzas-kpi-expense"),kpiNet:a.querySelector(".js-reportes-finanzas-kpi-net"),kpiPayments:a.querySelector(".js-reportes-finanzas-kpi-payments"),kpiAccounts:a.querySelector(".js-reportes-finanzas-kpi-accounts"),kpiIgtf:a.querySelector(".js-reportes-finanzas-kpi-igtf"),balanceStrip:a.querySelector(".js-reportes-finanzas-balance-strip"),chartNoteDaily:a.querySelector(".js-reportes-finanzas-chart-note-daily")},i={fullscreen:!1,listFullscreen:!1,allowAllBranches:!1,dashboard:null,searchTimer:null,pagination:{}};let m=null,E=0,w=null;const o=async(t,n={})=>{const s=new URL(t,window.location.href);Object.entries(n).forEach(([y,b])=>{const z=String(b??"").trim();if(z===""){s.searchParams.delete(y);return}s.searchParams.set(y,z)});const p=await fetch(s.toString(),{headers:{Accept:"application/json","X-Requested-With":"XMLHttpRequest"}}),f=await p.json().catch(()=>({}));if(!p.ok||f?.ok===!1)throw new Error(String(f?.message||"No se pudo completar la consulta financiera."));return f},S=(t,n,s,p=!1)=>{if(!(t instanceof HTMLSelectElement))return;const f=t.value,y=[];p?y.push('<option value="all">Todas</option>'):y.push(`<option value="">${l(s)}</option>`),(Array.isArray(n)?n:[]).forEach(b=>{const z=String(b?.value??b?.id??"").trim();z!==""&&y.push(`<option value="${l(z)}">${l(b?.label||z)}</option>`)}),t.innerHTML=y.join(""),[...t.options].some(b=>b.value===f)&&(t.value=f)},M=t=>{e.branch instanceof HTMLSelectElement&&(e.branch.value=String(t?.sucursal_id??"")),e.account instanceof HTMLSelectElement&&(e.account.value=String(t?.cuenta_id??"")),e.method instanceof HTMLSelectElement&&(e.method.value=String(t?.metodo_id??"")),e.currency instanceof HTMLSelectElement&&(e.currency.value=String(t?.moneda??"")),e.nature instanceof HTMLSelectElement&&(e.nature.value=String(t?.naturaleza??"")),e.from instanceof HTMLInputElement&&(e.from.value=String(t?.fecha_desde??"")),e.to instanceof HTMLInputElement&&(e.to.value=String(t?.fecha_hasta??"")),e.search instanceof HTMLInputElement&&(e.search.value=String(t?.q??""))},g=(t={})=>({sucursal_id:e.branch instanceof HTMLSelectElement?e.branch.value:"",cuenta_id:e.account instanceof HTMLSelectElement?e.account.value:"",metodo_id:e.method instanceof HTMLSelectElement?e.method.value:"",moneda:e.currency instanceof HTMLSelectElement?e.currency.value:"",naturaleza:e.nature instanceof HTMLSelectElement?e.nature.value:"",fecha_desde:e.from instanceof HTMLInputElement?e.from.value:"",fecha_hasta:e.to instanceof HTMLInputElement?e.to.value:"",q:e.search instanceof HTMLInputElement?e.search.value:"",per_page:25,...t}),T=(t=!1)=>{const n=new URL(v.preview,window.location.href);Object.entries(g({})).forEach(([s,p])=>{const f=String(p??"").trim();f!==""&&n.searchParams.set(s,f)}),t&&n.searchParams.set("download","1"),window.open(n.toString(),"_blank","noopener")},_=(t,{applyLocal:n=!h}={})=>{if(i.fullscreen=!!t,e.fullscreen instanceof HTMLButtonElement){const s=e.fullscreen.querySelector("i");e.fullscreen.classList.toggle("is-active",i.fullscreen),e.fullscreen.setAttribute("aria-pressed",i.fullscreen?"true":"false"),e.fullscreen.setAttribute("title",i.fullscreen?"Salir de pantalla completa":"Pantalla completa"),e.fullscreen.setAttribute("aria-label",i.fullscreen?"Salir de pantalla completa":"Pantalla completa"),s instanceof HTMLElement&&(s.className=i.fullscreen?"bi bi-fullscreen-exit":"bi bi-arrows-fullscreen")}n&&(document.documentElement.classList.toggle(u,i.fullscreen),document.body.classList.toggle(u,i.fullscreen),a.classList.toggle("is-view-fullscreen",i.fullscreen))},F=t=>{if(i.listFullscreen=!!t,e.listShell instanceof HTMLElement&&e.listShell.classList.toggle("is-list-fullscreen",i.listFullscreen),document.documentElement.classList.toggle(L,i.listFullscreen),document.body.classList.toggle(L,i.listFullscreen),e.listFullscreen instanceof HTMLButtonElement){const n=e.listFullscreen.querySelector("i");e.listFullscreen.classList.toggle("is-active",i.listFullscreen),e.listFullscreen.setAttribute("aria-pressed",i.listFullscreen?"true":"false"),e.listFullscreen.setAttribute("title",i.listFullscreen?"Contraer listado":"Expandir listado"),e.listFullscreen.setAttribute("aria-label",i.listFullscreen?"Contraer listado":"Expandir listado"),n instanceof HTMLElement&&(n.className=i.listFullscreen?"bi bi-fullscreen-exit":"bi bi-arrows-fullscreen")}},R=t=>{if(!h)return!1;try{return window.parent.postMessage({type:d,active:!!t},window.location.origin),!0}catch{return!1}},I=()=>(m instanceof HTMLElement||(m=document.createElement("div"),m.className="header-device-popover reportes-finanzas-floating-equivalent",m.setAttribute("role","tooltip"),m.innerHTML=`
            <p class="mb-0 chip-name reportes-finanzas-floating-equivalent-value"></p>
            <span class="chip-role reportes-finanzas-floating-equivalent-note">Equivalente con tasa vigente</span>
        `,document.body.appendChild(m)),m),x=()=>{E>0&&(window.clearTimeout(E),E=0),m instanceof HTMLElement&&(m.classList.remove("is-visible"),m.hidden=!0,m.removeAttribute("data-placement")),w instanceof HTMLButtonElement&&delete w.dataset.toggleTimer,w=null},B=t=>{if(!(t instanceof HTMLButtonElement))return;const n=String(t.dataset.nativeLabel||"").trim(),s=String(t.dataset.alternateLabel||t.dataset.vesLabel||"").trim();if(n===""||s==="")return;x();const p=I(),f=t.getBoundingClientRect(),y=p.querySelector(".reportes-finanzas-floating-equivalent-value");y instanceof HTMLElement&&(y.textContent=s),w=t;const b=f.bottom+104>window.innerHeight&&f.top>104;p.setAttribute("data-placement",b?"top":"bottom"),p.hidden=!1;const z=Math.min(Number(p.offsetWidth||190),Math.max(190,window.innerWidth-24)),K=12+z/2,Q=window.innerWidth-12-z/2,Z=f.left+f.width/2;p.style.left=`${Math.round(Math.max(K,Math.min(Q,Z)))}px`,p.style.top=`${Math.round(b?Math.max(12,f.top-12):Math.max(12,Math.min(window.innerHeight-42,f.bottom+12)))}px`,p.classList.add("is-visible"),E=window.setTimeout(()=>{x()},3200),t.dataset.toggleTimer=String(E)},U=(t={})=>{const n=(s,p,f,y)=>{s instanceof HTMLElement&&(s.innerHTML=H(p,f,y))};if(e.kpiBalance instanceof HTMLElement&&(e.kpiBalance.textContent=$(t.balance_total_label,"0,00")),e.kpiBalanceCaption instanceof HTMLElement&&(e.kpiBalanceCaption.textContent=$(t.balance_caption,"Saldo por moneda")),n(e.kpiIncome,t.income_total_label,t.income_total_alternate_label,"reportes-finanzas-kpi-amount"),n(e.kpiExpense,t.expense_total_label,t.expense_total_alternate_label,"reportes-finanzas-kpi-amount"),n(e.kpiNet,t.net_total_label,t.net_total_alternate_label,"reportes-finanzas-kpi-amount"),e.kpiPayments instanceof HTMLElement&&(e.kpiPayments.textContent=$(t.payments_count_label,"0")),e.kpiAccounts instanceof HTMLElement&&(e.kpiAccounts.textContent=$(t.active_accounts_label,"0")),n(e.kpiIgtf,t.igtf_total_label,t.igtf_total_alternate_label,"reportes-finanzas-kpi-amount"),e.balanceStrip instanceof HTMLElement){const s=Array.isArray(t.balance_by_currency)?t.balance_by_currency:[];e.balanceStrip.innerHTML=s.length?s.map(p=>`
                    <span>
                        <strong>${l(p?.currency||"VES")}</strong>
                        ${H(p?.total_label||"0,00",p?.total_alternate_equivalent_label||p?.total_ves_equivalent_label||"","reportes-finanzas-balance-amount")}
                        <small>${q(p?.accounts||0,0)} cuentas</small>
                    </span>
                `).join(""):"<span><strong>Saldo</strong> Sin cuentas financieras para el filtro.</span>"}},O=t=>{if(!(e.insights instanceof HTMLElement))return;const n=Array.isArray(t)?t.slice(0,4):[];e.insights.innerHTML=n.length?n.map(s=>`
                <article class="reportes-finanzas-insight-card">
                    <small>${l(s?.title||"Insight")}</small>
                    <strong>${l(s?.title||"Lectura ejecutiva")}</strong>
                    <p class="mb-0">${l(s?.body||"")}</p>
                </article>
            `).join(""):`
                <article class="reportes-finanzas-insight-card">
                    <small>Insight</small>
                    <strong>Sin datos suficientes</strong>
                    <p class="mb-0">No hay operaciones para generar lectura ejecutiva del periodo.</p>
                </article>
            `},N=(t,n,s)=>{if(!(t instanceof HTMLElement))return;const p=Array.isArray(n)?n:[];if(!p.length){t.innerHTML=`<div class="reportes-finanzas-ranking-empty">${l(s)}</div>`;return}t.innerHTML=p.map((f,y)=>{const b=H(f?.metric_label||"0,00",f?.alternate_equivalent_label||f?.equivalent_ves_label||"","reportes-finanzas-ranking-metric");return`
                <article class="reportes-finanzas-ranking-item">
                    <div class="reportes-finanzas-ranking-index">${y+1}</div>
                    <div class="reportes-finanzas-ranking-copy">
                        <strong>${l(f?.label||"Dato")}</strong>
                        <small>${l(f?.support_label||"")}</small>
                    </div>
                    ${b}
                </article>
            `}).join("")},W=t=>{if(!(e.pagination instanceof HTMLElement))return;const n=Number(t?.current_page||1),s=Number(t?.last_page||1);if(i.pagination={current_page:n,last_page:s,total:Number(t?.total||0)},s<=1){e.pagination.innerHTML="";return}const p=Math.max(1,n-2),f=Math.min(s,n+2),y=[];for(let b=p;b<=f;b+=1)y.push(`<button type="button" class="master-page-btn ${b===n?"is-active":""}" data-page="${b}">${b}</button>`);e.pagination.innerHTML=`
            <button type="button" class="master-page-btn" data-page="${Math.max(1,n-1)}" ${n<=1?"disabled":""} aria-label="Pagina anterior">
                <i class="bi bi-chevron-left" aria-hidden="true"></i>
            </button>
            ${y.join("")}
            <button type="button" class="master-page-btn" data-page="${Math.min(s,n+1)}" ${n>=s?"disabled":""} aria-label="Pagina siguiente">
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </button>
            <span class="master-page-info">Pagina ${n} de ${s}</span>
        `},V=t=>{const n=Array.isArray(t)?t:[];e.tbody instanceof HTMLElement&&(e.tbody.innerHTML=n.length?n.map(s=>`
                    <tr>
                        <td>${l(s?.date_label||"-")}</td>
                        <td>
                            <div class="reportes-finanzas-table-main">
                                <strong>${l(s?.source_label||"Movimiento")}</strong>
                                <small>${l(s?.description||"-")}</small>
                            </div>
                        </td>
                        <td>${l(s?.branch_label||"Sin sucursal")}</td>
                        <td>
                            <div class="reportes-finanzas-table-main">
                                <strong>${l(s?.account_label||"Sin cuenta")}</strong>
                                <small>${l(s?.method_label||"Sin metodo")}</small>
                            </div>
                        </td>
                        <td><span class="reportes-finanzas-status-badge ${s?.naturaleza==="debito"?"is-debit":"is-credit"}">${l(s?.naturaleza_label||"-")}</span></td>
                        <td><span class="reportes-finanzas-currency-chip">${l(s?.moneda||"VES")}</span></td>
                        <td>${H(s?.amount_native_label||"0,00",s?.amount_alternate_equivalent_label||"","reportes-finanzas-table-amount")}</td>
                        <td>${l(s?.reference||"-")}</td>
                    </tr>
                `).join(""):'<tr><td colspan="8" class="py-4 text-muted">No hay operaciones financieras para los filtros actuales.</td></tr>'),e.mobileList instanceof HTMLElement&&(e.mobileList.innerHTML=n.length?n.map(s=>`
                    <article class="products-mobile-card reportes-finanzas-mobile-card">
                        <div class="products-mobile-card-head">
                            <div class="products-mobile-card-head-main">
                                <span class="products-mobile-chip">${l(s?.source_label||"Movimiento")}</span>
                                <span class="reportes-finanzas-status-badge ${s?.naturaleza==="debito"?"is-debit":"is-credit"}">${l(s?.naturaleza_label||"-")}</span>
                            </div>
                            <span class="master-code-chip">${l(s?.moneda||"VES")}</span>
                        </div>
                        <div class="products-mobile-main reportes-finanzas-mobile-main">
                            <div class="products-mobile-main-copy">
                                <strong class="products-mobile-title">${l(s?.reference||"Sin referencia")}</strong>
                                <p class="products-mobile-subtitle mb-1">${l(s?.account_label||"Sin cuenta")} / ${l(s?.method_label||"Sin metodo")}</p>
                                <div class="reportes-finanzas-mobile-meta">
                                    <span>${l(s?.date_label||"-")}</span>
                                    <span>${l(s?.branch_label||"Sin sucursal")}</span>
                                </div>
                            </div>
                        </div>
                        <div class="reportes-finanzas-mobile-totals">
                            <div>
                                <small>Monto</small>
                                <strong>${H(s?.amount_native_label||"0,00",s?.amount_alternate_equivalent_label||"","reportes-finanzas-mobile-amount")}</strong>
                            </div>
                        </div>
                    </article>
                `).join(""):'<div class="products-mobile-empty">No hay operaciones financieras para los filtros actuales.</div>')},X=async()=>{const t=await o(v.dashboard,g({}));i.dashboard=t?.data||{},U(i.dashboard?.summary||{}),O(i.dashboard?.insights||[]),N(e.rankingAccounts,i.dashboard?.rankings?.accounts?.items||[],"Sin cuentas destacadas para el filtro."),N(e.rankingMethods,i.dashboard?.rankings?.methods?.items||[],"Sin metodos destacados para el filtro."),D(a,i.dashboard?.charts||{}),e.chartNoteDaily instanceof HTMLElement&&(e.chartNoteDaily.textContent=$(i.dashboard?.charts?.daily?.series_label,"Neto"))},J=async(t=1)=>{const n=await o(v.list,g({page:t}));V(n?.rows||[]),W(n?.meta||{})},k=async(t=1)=>{try{e.tbody instanceof HTMLElement&&(e.tbody.innerHTML='<tr><td colspan="8" class="py-4 text-muted">Actualizando reporte financiero...</td></tr>'),e.mobileList instanceof HTMLElement&&(e.mobileList.innerHTML='<div class="products-mobile-empty">Actualizando reporte financiero...</div>'),await Promise.all([X(),J(t)])}catch(n){A("error",n?.message||"No se pudo actualizar el reporte financiero."),e.tbody instanceof HTMLElement&&(e.tbody.innerHTML='<tr><td colspan="8" class="py-4 text-danger">Error cargando reporte financiero.</td></tr>'),e.mobileList instanceof HTMLElement&&(e.mobileList.innerHTML='<div class="products-mobile-empty text-danger">Error cargando reporte financiero.</div>')}},G=async()=>{const n=(await o(v.options))?.data||{};i.allowAllBranches=!!n?.allow_all_branches,S(e.branch,n?.sucursales||[],"Sucursal",i.allowAllBranches),S(e.account,n?.cuentas||[],"Todas",!1),S(e.method,n?.metodos||[],"Todos",!1),S(e.currency,n?.monedas||[],"Todas",!1),S(e.nature,n?.naturalezas||[],"Todos",!1),M(n?.defaults||{})};e.refresh instanceof HTMLButtonElement&&e.refresh.addEventListener("click",()=>k(1)),e.apply instanceof HTMLButtonElement&&e.apply.addEventListener("click",()=>k(1)),e.preview instanceof HTMLButtonElement&&e.preview.addEventListener("click",()=>T(!1)),e.download instanceof HTMLButtonElement&&e.download.addEventListener("click",()=>T(!0)),e.fullscreen instanceof HTMLButtonElement&&e.fullscreen.addEventListener("click",()=>{const t=!i.fullscreen;if(R(t)){_(t,{applyLocal:!1});return}_(t)}),e.listFullscreen instanceof HTMLButtonElement&&e.listFullscreen.addEventListener("click",()=>F(!i.listFullscreen)),a.addEventListener("click",t=>{const n=t.target instanceof Element?t.target.closest(".js-reportes-finanzas-equivalent-toggle"):null;n instanceof HTMLButtonElement&&(t.preventDefault(),t.stopPropagation(),B(n))}),a.addEventListener("pointerdown",t=>{const n=t.target instanceof Element?t.target.closest(".js-reportes-finanzas-equivalent-toggle"):null;n instanceof HTMLButtonElement&&(t.preventDefault(),t.stopPropagation(),B(n))}),e.pagination instanceof HTMLElement&&e.pagination.addEventListener("click",t=>{const n=t.target instanceof Element?t.target.closest("[data-page]"):null;if(!(n instanceof HTMLButtonElement))return;const s=Number(n.dataset.page||1);s>0&&k(s)}),e.search instanceof HTMLInputElement&&e.search.addEventListener("input",()=>{window.clearTimeout(i.searchTimer),i.searchTimer=window.setTimeout(()=>k(1),360)}),[e.branch,e.account,e.method,e.currency,e.nature,e.from,e.to].forEach(t=>{(t instanceof HTMLInputElement||t instanceof HTMLSelectElement)&&t.addEventListener("change",()=>k(1))}),window.addEventListener("message",t=>{t.origin===window.location.origin&&t?.data?.type===c&&_(!!t.data.active,{applyLocal:!1})}),window.addEventListener("keydown",t=>{t.key==="Escape"&&i.listFullscreen&&F(!1)}),window.addEventListener("scroll",x,{passive:!0}),window.addEventListener("resize",x,{passive:!0}),_(!1),F(!1),G().then(()=>k(1)).catch(t=>{A("error",t?.message||"No se pudieron cargar las opciones del reporte financiero.")})},re=(r=document)=>{const a=r.querySelector("#reportes-finanzas-preview");if(!(a instanceof HTMLElement)||a.dataset.previewReady==="1")return;a.dataset.previewReady="1";const d=document.querySelector('meta[name="csrf-token"]')?.getAttribute("content")||"",c=ee("#reportes-finanzas-preview-payload")||{},u=a.querySelector(".js-reportes-finanzas-preview-status"),L=a.querySelector(".js-reportes-finanzas-preview-print"),h=a.querySelector(".js-reportes-finanzas-preview-download"),v=String(a.dataset.pdfUrl||"").trim(),e=String(a.dataset.downloadFilename||"reporte-finanzas-360.pdf").trim(),i=String(a.dataset.autoDownload||"0")==="1",m=o=>{u instanceof HTMLElement&&(u.textContent=String(o||""))},E=(o,S)=>{const M=URL.createObjectURL(o),g=document.createElement("a");g.href=M,g.download=S,document.body.appendChild(g),g.click(),g.remove(),window.setTimeout(()=>URL.revokeObjectURL(M),1200)},w=async()=>{if(v==="")throw new Error("No se encontro la ruta de exportacion PDF.");const o=Array.from(a.querySelectorAll(".js-reportes-finanzas-paper"));if(o.length===0)throw new Error("No hay paginas disponibles para exportar.");const S=[];for(let g=0;g<o.length;g+=1){const T=o[g];if(!(T instanceof HTMLElement))continue;m(`Rasterizando pagina ${g+1} de ${o.length}...`);const _=await Y(T,{quality:.92,pixelRatio:Math.min(1.6,Math.max(1,Number(window.devicePixelRatio||1))),cacheBust:!1,backgroundColor:"#ffffff",width:Math.max(794,T.scrollWidth||T.clientWidth||794),height:Math.max(1123,T.scrollHeight||T.clientHeight||1123)});typeof _=="string"&&_.startsWith("data:image/jpeg")&&S.push(_)}if(S.length===0)throw new Error("No se pudieron generar las imagenes del reporte.");m("Construyendo archivo PDF...");const M=await fetch(v,{method:"POST",headers:{"Content-Type":"application/json",Accept:"application/pdf,application/json","X-Requested-With":"XMLHttpRequest","X-CSRF-TOKEN":d},body:JSON.stringify({filename:e,pages:S})});if(!M.ok){const g=await M.json().catch(()=>({}));throw new Error(String(g?.message||"No se pudo generar el PDF."))}E(await M.blob(),e),m("PDF generado correctamente.")};D(a,c?.charts||{}),L instanceof HTMLButtonElement&&L.addEventListener("click",()=>window.print()),h instanceof HTMLButtonElement&&h.addEventListener("click",async()=>{try{await w()}catch(o){A("error",o?.message||"No se pudo descargar el PDF."),m("Fallo la exportacion PDF. Puedes imprimir desde el navegador.")}}),i&&window.setTimeout(async()=>{try{await w()}catch{m("Fallo la exportacion PDF. Abriendo impresion del navegador..."),window.setTimeout(()=>window.print(),260)}},280)},C=(r=document)=>{se(r),re(r)};document.readyState==="loading"?document.addEventListener("DOMContentLoaded",()=>C(document),{once:!0}):C(document);export{C as default};
