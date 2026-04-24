import{b as Q}from"./index-C90wyv3C.js";const o=s=>String(s??"").replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;").replace(/'/g,"&#039;"),q=(s,a=0)=>Number(s||0).toLocaleString("es-VE",{minimumFractionDigits:a,maximumFractionDigits:a}),_=(s,a="-")=>{const u=String(s??"").trim();return u!==""?u:a},$=(s,a,u="")=>{const c=_(s,"0,00"),d=String(a??"").trim(),m=`reportes-finanzas-amount-toggle ${String(u||"").trim()}`.trim();return d===""||d==="N/D"?`<span class="${o(m)}">${o(c)}</span>`:`
        <button
            type="button"
            class="${o(m)} js-reportes-finanzas-equivalent-toggle"
            data-native-label="${o(c)}"
            data-alternate-label="${o(`~ ${d}`)}"
            title="Tocar para ver equivalente temporal"
            aria-label="Ver equivalente temporal"
        >
            <span class="reportes-finanzas-amount-native">${o(c)}</span>
        </button>
    `},B=()=>window.BISAlerts||null,A=(s,a)=>{const u=String(a||"").trim();if(u!==""){if(B()?.toast){B().toast(s,u);return}window.alert(u)}},Z=s=>{const a=document.querySelector(s);if(!(a instanceof HTMLScriptElement))return null;try{return JSON.parse(a.textContent||"{}")}catch{return null}},j=s=>`
    <div class="reportes-finanzas-chart-empty">
        <i class="bi bi-graph-up-arrow" aria-hidden="true"></i>
        <span>${o(s)}</span>
    </div>
`,Y=(s,a)=>{if(!Array.isArray(s)||s.length===0)return j("Sin datos para el grafico.");const u=480,c=220,d=24,y=s.map(i=>Math.abs(Number(i?.value||0))),m=Math.max(...y,1),e=u-d*2,l=c-d*2,g=s.length>1?e/(s.length-1):e/2,L=s.map((i,T)=>{const S=Number(i?.value||0),h=d+g*T,M=d+l-Math.abs(S)/m*l;return{x:h,y:M,value:S,label:_(i?.short_label||i?.label,"Dato"),fullLabel:_(i?.value_label,"0,00"),alternateLabel:String(i?.alternate_equivalent_label||"").trim(),count:Number(i?.count||0)}}),w=L.map((i,T)=>`${T===0?"M":"L"} ${i.x.toFixed(2)} ${i.y.toFixed(2)}`).join(" "),z=`${w} L ${(d+e).toFixed(2)} ${(d+l).toFixed(2)} L ${d.toFixed(2)} ${(d+l).toFixed(2)} Z`;return`
        <div class="reportes-finanzas-chart-shell">
            <svg viewBox="0 0 ${u} ${c}" class="reportes-finanzas-chart-svg" role="img" aria-label="${o(a)}">
                <defs>
                    <linearGradient id="rf-line-gradient" x1="0%" x2="0%" y1="0%" y2="100%">
                        <stop offset="0%" stop-color="rgba(15, 118, 110, 0.34)"></stop>
                        <stop offset="100%" stop-color="rgba(15, 118, 110, 0.02)"></stop>
                    </linearGradient>
                </defs>
                <path d="${z}" fill="url(#rf-line-gradient)"></path>
                <path d="${w}" fill="none" stroke="#0f766e" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"></path>
                ${L.map(i=>`
                    <circle cx="${i.x}" cy="${i.y}" r="5.5" fill="#ffffff" stroke="${i.value<0?"#ef4444":"#0f766e"}" stroke-width="3"></circle>
                `).join("")}
            </svg>
            <div class="reportes-finanzas-chart-axis">
                ${L.map(i=>`<span>${o(i.label)}</span>`).join("")}
            </div>
            <div class="reportes-finanzas-chart-legend">
                ${L.slice(-3).map(i=>`
                    <span>
                        <strong>${o(i.label)}</strong>
                        <small>${$(i.fullLabel,i.alternateLabel,"reportes-finanzas-chart-amount")} | ${q(i.count,0)} ops.</small>
                    </span>
                `).join("")}
            </div>
        </div>
    `},ee=(s,a)=>{if(!Array.isArray(s)||s.length===0)return j("Sin datos para el grafico.");const u=Math.max(...s.map(c=>Math.abs(Number(c?.value||0))),1);return`
        <div class="reportes-finanzas-bar-chart" role="img" aria-label="${o(a)}">
            ${s.map(c=>{const d=Math.abs(Number(c?.value||0)),y=Math.max(10,Math.round(d/u*100));return`
                    <article class="reportes-finanzas-bar-row">
                        <div class="reportes-finanzas-bar-copy">
                            <strong>${o(c?.label||"Dato")}</strong>
                            <small>${$(c?.value_label||"0,00",c?.alternate_equivalent_label||c?.equivalent_ves_label||"","reportes-finanzas-bar-amount")} | ${q(c?.count||0,0)} ops.</small>
                        </div>
                        <div class="reportes-finanzas-bar-track">
                            <span class="reportes-finanzas-bar-fill" style="width:${y}%"></span>
                        </div>
                    </article>
                `}).join("")}
        </div>
    `},te=(s,a)=>{if(!Array.isArray(s)||s.length===0)return j("Sin datos para el grafico.");const u=s.reduce((m,e)=>m+Number(e?.value||0),0),c=["#0f766e","#059669","#0ea5e9","#f59e0b","#ef4444","#6366f1"];let d=0;const y=s.map((m,e)=>{const l=u>0?Number(m?.value||0)/u*100:0,g=`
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
        `;return d+=l,g});return`
        <div class="reportes-finanzas-donut-shell" role="img" aria-label="${o(a)}">
            <svg viewBox="0 0 120 120" class="reportes-finanzas-donut-chart">
                ${y.join("")}
                <circle cx="60" cy="60" r="27" fill="#ffffff"></circle>
                <text x="60" y="57" text-anchor="middle" class="reportes-finanzas-donut-value">${q(u,0)}</text>
                <text x="60" y="71" text-anchor="middle" class="reportes-finanzas-donut-label">%</text>
            </svg>
            <div class="reportes-finanzas-donut-legend">
                ${s.map((m,e)=>`
                    <span>
                        <i style="background:${c[e%c.length]}"></i>
                        <strong>${o(m?.label||"Dato")}</strong>
                        <small>${o(m?.value_label||"0%")}</small>
                    </span>
                `).join("")}
            </div>
        </div>
    `},C=(s,a)=>{!(s instanceof Element)&&!(s instanceof Document)||s.querySelectorAll(".js-reportes-finanzas-chart, .js-reportes-finanzas-preview-chart").forEach(u=>{if(!(u instanceof HTMLElement))return;const c=String(u.dataset.chart||"").trim(),d=a?.[c]||{},y=Array.isArray(d?.points)?d.points:[];if(c==="daily"){u.innerHTML=Y(y,String(d?.series_label||"Flujo diario"));return}if(c==="methods"){u.innerHTML=te(y,String(d?.series_label||"Mix por metodo"));return}if(c==="nature"||c==="balances"){u.innerHTML=ee(y,String(d?.series_label||"Finanzas"));return}u.innerHTML=j("Grafico no disponible.")})},ae=(s=document)=>{const a=s.querySelector("#reportes-finanzas-app");if(!(a instanceof HTMLElement)||a.dataset.moduleReady==="1")return;a.dataset.moduleReady="1";const u="bis:frame-shell-fullscreen",c="bis:frame-shell-fullscreen-state",d="reportes-finanzas-local-fullscreen-open",y=String(a.dataset.isEmbed||"0")==="1"&&window.parent!==window,m={options:String(a.dataset.optionsUrl||"").trim(),dashboard:String(a.dataset.dashboardUrl||"").trim(),list:String(a.dataset.listUrl||"").trim(),preview:String(a.dataset.previewUrl||"").trim()},e={refresh:a.querySelector(".js-reportes-finanzas-refresh"),fullscreen:a.querySelector(".js-reportes-finanzas-fullscreen"),preview:a.querySelector(".js-reportes-finanzas-preview"),download:a.querySelector(".js-reportes-finanzas-download"),apply:a.querySelector(".js-reportes-finanzas-apply"),search:a.querySelector(".js-reportes-finanzas-search"),branch:a.querySelector(".js-reportes-finanzas-branch"),account:a.querySelector(".js-reportes-finanzas-account"),method:a.querySelector(".js-reportes-finanzas-method"),currency:a.querySelector(".js-reportes-finanzas-currency"),nature:a.querySelector(".js-reportes-finanzas-nature"),from:a.querySelector(".js-reportes-finanzas-from"),to:a.querySelector(".js-reportes-finanzas-to"),tbody:a.querySelector(".js-reportes-finanzas-tbody"),mobileList:a.querySelector(".js-reportes-finanzas-mobile-list"),pagination:a.querySelector(".js-reportes-finanzas-pagination"),insights:a.querySelector(".js-reportes-finanzas-insights"),rankingAccounts:a.querySelector(".js-reportes-finanzas-ranking-accounts"),rankingMethods:a.querySelector(".js-reportes-finanzas-ranking-methods"),kpiBalance:a.querySelector(".js-reportes-finanzas-kpi-balance"),kpiBalanceCaption:a.querySelector(".js-reportes-finanzas-kpi-balance-caption"),kpiIncome:a.querySelector(".js-reportes-finanzas-kpi-income"),kpiExpense:a.querySelector(".js-reportes-finanzas-kpi-expense"),kpiNet:a.querySelector(".js-reportes-finanzas-kpi-net"),kpiPayments:a.querySelector(".js-reportes-finanzas-kpi-payments"),kpiAccounts:a.querySelector(".js-reportes-finanzas-kpi-accounts"),kpiIgtf:a.querySelector(".js-reportes-finanzas-kpi-igtf"),balanceStrip:a.querySelector(".js-reportes-finanzas-balance-strip"),chartNoteDaily:a.querySelector(".js-reportes-finanzas-chart-note-daily")},l={fullscreen:!1,allowAllBranches:!1,dashboard:null,searchTimer:null,pagination:{}};let g=null,L=0,w=null;const z=async(t,n={})=>{const r=new URL(t,window.location.href);Object.entries(n).forEach(([v,b])=>{const E=String(b??"").trim();if(E===""){r.searchParams.delete(v);return}r.searchParams.set(v,E)});const p=await fetch(r.toString(),{headers:{Accept:"application/json","X-Requested-With":"XMLHttpRequest"}}),f=await p.json().catch(()=>({}));if(!p.ok||f?.ok===!1)throw new Error(String(f?.message||"No se pudo completar la consulta financiera."));return f},i=(t,n,r,p=!1)=>{if(!(t instanceof HTMLSelectElement))return;const f=t.value,v=[];p?v.push('<option value="all">Todas</option>'):v.push(`<option value="">${o(r)}</option>`),(Array.isArray(n)?n:[]).forEach(b=>{const E=String(b?.value??b?.id??"").trim();E!==""&&v.push(`<option value="${o(E)}">${o(b?.label||E)}</option>`)}),t.innerHTML=v.join(""),[...t.options].some(b=>b.value===f)&&(t.value=f)},T=t=>{e.branch instanceof HTMLSelectElement&&(e.branch.value=String(t?.sucursal_id??"")),e.account instanceof HTMLSelectElement&&(e.account.value=String(t?.cuenta_id??"")),e.method instanceof HTMLSelectElement&&(e.method.value=String(t?.metodo_id??"")),e.currency instanceof HTMLSelectElement&&(e.currency.value=String(t?.moneda??"")),e.nature instanceof HTMLSelectElement&&(e.nature.value=String(t?.naturaleza??"")),e.from instanceof HTMLInputElement&&(e.from.value=String(t?.fecha_desde??"")),e.to instanceof HTMLInputElement&&(e.to.value=String(t?.fecha_hasta??"")),e.search instanceof HTMLInputElement&&(e.search.value=String(t?.q??""))},S=(t={})=>({sucursal_id:e.branch instanceof HTMLSelectElement?e.branch.value:"",cuenta_id:e.account instanceof HTMLSelectElement?e.account.value:"",metodo_id:e.method instanceof HTMLSelectElement?e.method.value:"",moneda:e.currency instanceof HTMLSelectElement?e.currency.value:"",naturaleza:e.nature instanceof HTMLSelectElement?e.nature.value:"",fecha_desde:e.from instanceof HTMLInputElement?e.from.value:"",fecha_hasta:e.to instanceof HTMLInputElement?e.to.value:"",q:e.search instanceof HTMLInputElement?e.search.value:"",per_page:25,...t}),h=(t=!1)=>{const n=new URL(m.preview,window.location.href);Object.entries(S({})).forEach(([r,p])=>{const f=String(p??"").trim();f!==""&&n.searchParams.set(r,f)}),t&&n.searchParams.set("download","1"),window.open(n.toString(),"_blank","noopener")},M=(t,{applyLocal:n=!y}={})=>{if(l.fullscreen=!!t,e.fullscreen instanceof HTMLButtonElement){const r=e.fullscreen.querySelector("i");e.fullscreen.classList.toggle("is-active",l.fullscreen),e.fullscreen.setAttribute("aria-pressed",l.fullscreen?"true":"false"),e.fullscreen.setAttribute("title",l.fullscreen?"Salir de pantalla completa":"Pantalla completa"),e.fullscreen.setAttribute("aria-label",l.fullscreen?"Salir de pantalla completa":"Pantalla completa"),r instanceof HTMLElement&&(r.className=l.fullscreen?"bi bi-fullscreen-exit":"bi bi-arrows-fullscreen")}n&&(document.documentElement.classList.toggle(d,l.fullscreen),document.body.classList.toggle(d,l.fullscreen),a.classList.toggle("is-view-fullscreen",l.fullscreen))},k=t=>{if(!y)return!1;try{return window.parent.postMessage({type:u,active:!!t},window.location.origin),!0}catch{return!1}},D=()=>(g instanceof HTMLElement||(g=document.createElement("div"),g.className="header-device-popover reportes-finanzas-floating-equivalent",g.setAttribute("role","tooltip"),g.innerHTML=`
            <p class="mb-0 chip-name reportes-finanzas-floating-equivalent-value"></p>
            <span class="chip-role reportes-finanzas-floating-equivalent-note">Equivalente con tasa vigente</span>
        `,document.body.appendChild(g)),g),x=()=>{L>0&&(window.clearTimeout(L),L=0),g instanceof HTMLElement&&(g.classList.remove("is-visible"),g.hidden=!0,g.removeAttribute("data-placement")),w instanceof HTMLButtonElement&&delete w.dataset.toggleTimer,w=null},N=t=>{if(!(t instanceof HTMLButtonElement))return;const n=String(t.dataset.nativeLabel||"").trim(),r=String(t.dataset.alternateLabel||t.dataset.vesLabel||"").trim();if(n===""||r==="")return;x();const p=D(),f=t.getBoundingClientRect(),v=p.querySelector(".reportes-finanzas-floating-equivalent-value");v instanceof HTMLElement&&(v.textContent=r),w=t;const b=f.bottom+104>window.innerHeight&&f.top>104;p.setAttribute("data-placement",b?"top":"bottom"),p.hidden=!1;const E=Math.min(Number(p.offsetWidth||190),Math.max(190,window.innerWidth-24)),J=12+E/2,G=window.innerWidth-12-E/2,K=f.left+f.width/2;p.style.left=`${Math.round(Math.max(J,Math.min(G,K)))}px`,p.style.top=`${Math.round(b?Math.max(12,f.top-12):Math.max(12,Math.min(window.innerHeight-42,f.bottom+12)))}px`,p.classList.add("is-visible"),L=window.setTimeout(()=>{x()},3200),t.dataset.toggleTimer=String(L)},R=(t={})=>{const n=(r,p,f,v)=>{r instanceof HTMLElement&&(r.innerHTML=$(p,f,v))};if(e.kpiBalance instanceof HTMLElement&&(e.kpiBalance.textContent=_(t.balance_total_label,"0,00")),e.kpiBalanceCaption instanceof HTMLElement&&(e.kpiBalanceCaption.textContent=_(t.balance_caption,"Saldo por moneda")),n(e.kpiIncome,t.income_total_label,t.income_total_alternate_label,"reportes-finanzas-kpi-amount"),n(e.kpiExpense,t.expense_total_label,t.expense_total_alternate_label,"reportes-finanzas-kpi-amount"),n(e.kpiNet,t.net_total_label,t.net_total_alternate_label,"reportes-finanzas-kpi-amount"),e.kpiPayments instanceof HTMLElement&&(e.kpiPayments.textContent=_(t.payments_count_label,"0")),e.kpiAccounts instanceof HTMLElement&&(e.kpiAccounts.textContent=_(t.active_accounts_label,"0")),n(e.kpiIgtf,t.igtf_total_label,t.igtf_total_alternate_label,"reportes-finanzas-kpi-amount"),e.balanceStrip instanceof HTMLElement){const r=Array.isArray(t.balance_by_currency)?t.balance_by_currency:[];e.balanceStrip.innerHTML=r.length?r.map(p=>`
                    <span>
                        <strong>${o(p?.currency||"VES")}</strong>
                        ${$(p?.total_label||"0,00",p?.total_alternate_equivalent_label||p?.total_ves_equivalent_label||"","reportes-finanzas-balance-amount")}
                        <small>${q(p?.accounts||0,0)} cuentas</small>
                    </span>
                `).join(""):"<span><strong>Saldo</strong> Sin cuentas financieras para el filtro.</span>"}},I=t=>{if(!(e.insights instanceof HTMLElement))return;const n=Array.isArray(t)?t.slice(0,4):[];e.insights.innerHTML=n.length?n.map(r=>`
                <article class="reportes-finanzas-insight-card">
                    <small>${o(r?.title||"Insight")}</small>
                    <strong>${o(r?.title||"Lectura ejecutiva")}</strong>
                    <p class="mb-0">${o(r?.body||"")}</p>
                </article>
            `).join(""):`
                <article class="reportes-finanzas-insight-card">
                    <small>Insight</small>
                    <strong>Sin datos suficientes</strong>
                    <p class="mb-0">No hay operaciones para generar lectura ejecutiva del periodo.</p>
                </article>
            `},P=(t,n,r)=>{if(!(t instanceof HTMLElement))return;const p=Array.isArray(n)?n:[];if(!p.length){t.innerHTML=`<div class="reportes-finanzas-ranking-empty">${o(r)}</div>`;return}t.innerHTML=p.map((f,v)=>{const b=$(f?.metric_label||"0,00",f?.alternate_equivalent_label||f?.equivalent_ves_label||"","reportes-finanzas-ranking-metric");return`
                <article class="reportes-finanzas-ranking-item">
                    <div class="reportes-finanzas-ranking-index">${v+1}</div>
                    <div class="reportes-finanzas-ranking-copy">
                        <strong>${o(f?.label||"Dato")}</strong>
                        <small>${o(f?.support_label||"")}</small>
                    </div>
                    ${b}
                </article>
            `}).join("")},U=t=>{if(!(e.pagination instanceof HTMLElement))return;const n=Number(t?.current_page||1),r=Number(t?.last_page||1);if(l.pagination={current_page:n,last_page:r,total:Number(t?.total||0)},r<=1){e.pagination.innerHTML="";return}const p=Math.max(1,n-2),f=Math.min(r,n+2),v=[];for(let b=p;b<=f;b+=1)v.push(`<button type="button" class="master-page-btn ${b===n?"is-active":""}" data-page="${b}">${b}</button>`);e.pagination.innerHTML=`
            <button type="button" class="master-page-btn" data-page="${Math.max(1,n-1)}" ${n<=1?"disabled":""} aria-label="Pagina anterior">
                <i class="bi bi-chevron-left" aria-hidden="true"></i>
            </button>
            ${v.join("")}
            <button type="button" class="master-page-btn" data-page="${Math.min(r,n+1)}" ${n>=r?"disabled":""} aria-label="Pagina siguiente">
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </button>
            <span class="master-page-info">Pagina ${n} de ${r}</span>
        `},O=t=>{const n=Array.isArray(t)?t:[];e.tbody instanceof HTMLElement&&(e.tbody.innerHTML=n.length?n.map(r=>`
                    <tr>
                        <td>${o(r?.date_label||"-")}</td>
                        <td>
                            <div class="reportes-finanzas-table-main">
                                <strong>${o(r?.source_label||"Movimiento")}</strong>
                                <small>${o(r?.description||"-")}</small>
                            </div>
                        </td>
                        <td>${o(r?.branch_label||"Sin sucursal")}</td>
                        <td>
                            <div class="reportes-finanzas-table-main">
                                <strong>${o(r?.account_label||"Sin cuenta")}</strong>
                                <small>${o(r?.method_label||"Sin metodo")}</small>
                            </div>
                        </td>
                        <td><span class="reportes-finanzas-status-badge ${r?.naturaleza==="debito"?"is-debit":"is-credit"}">${o(r?.naturaleza_label||"-")}</span></td>
                        <td><span class="reportes-finanzas-currency-chip">${o(r?.moneda||"VES")}</span></td>
                        <td>${$(r?.amount_native_label||"0,00",r?.amount_alternate_equivalent_label||"","reportes-finanzas-table-amount")}</td>
                        <td>${o(r?.reference||"-")}</td>
                    </tr>
                `).join(""):'<tr><td colspan="8" class="py-4 text-muted">No hay operaciones financieras para los filtros actuales.</td></tr>'),e.mobileList instanceof HTMLElement&&(e.mobileList.innerHTML=n.length?n.map(r=>`
                    <article class="products-mobile-card reportes-finanzas-mobile-card">
                        <div class="products-mobile-card-head">
                            <div class="products-mobile-card-head-main">
                                <span class="products-mobile-chip">${o(r?.source_label||"Movimiento")}</span>
                                <span class="reportes-finanzas-status-badge ${r?.naturaleza==="debito"?"is-debit":"is-credit"}">${o(r?.naturaleza_label||"-")}</span>
                            </div>
                            <span class="master-code-chip">${o(r?.moneda||"VES")}</span>
                        </div>
                        <div class="products-mobile-main reportes-finanzas-mobile-main">
                            <div class="products-mobile-main-copy">
                                <strong class="products-mobile-title">${o(r?.reference||"Sin referencia")}</strong>
                                <p class="products-mobile-subtitle mb-1">${o(r?.account_label||"Sin cuenta")} / ${o(r?.method_label||"Sin metodo")}</p>
                                <div class="reportes-finanzas-mobile-meta">
                                    <span>${o(r?.date_label||"-")}</span>
                                    <span>${o(r?.branch_label||"Sin sucursal")}</span>
                                </div>
                            </div>
                        </div>
                        <div class="reportes-finanzas-mobile-totals">
                            <div>
                                <small>Monto</small>
                                <strong>${$(r?.amount_native_label||"0,00",r?.amount_alternate_equivalent_label||"","reportes-finanzas-mobile-amount")}</strong>
                            </div>
                        </div>
                    </article>
                `).join(""):'<div class="products-mobile-empty">No hay operaciones financieras para los filtros actuales.</div>')},W=async()=>{const t=await z(m.dashboard,S({}));l.dashboard=t?.data||{},R(l.dashboard?.summary||{}),I(l.dashboard?.insights||[]),P(e.rankingAccounts,l.dashboard?.rankings?.accounts?.items||[],"Sin cuentas destacadas para el filtro."),P(e.rankingMethods,l.dashboard?.rankings?.methods?.items||[],"Sin metodos destacados para el filtro."),C(a,l.dashboard?.charts||{}),e.chartNoteDaily instanceof HTMLElement&&(e.chartNoteDaily.textContent=_(l.dashboard?.charts?.daily?.series_label,"Neto"))},V=async(t=1)=>{const n=await z(m.list,S({page:t}));O(n?.rows||[]),U(n?.meta||{})},H=async(t=1)=>{try{e.tbody instanceof HTMLElement&&(e.tbody.innerHTML='<tr><td colspan="8" class="py-4 text-muted">Actualizando reporte financiero...</td></tr>'),e.mobileList instanceof HTMLElement&&(e.mobileList.innerHTML='<div class="products-mobile-empty">Actualizando reporte financiero...</div>'),await Promise.all([W(),V(t)])}catch(n){A("error",n?.message||"No se pudo actualizar el reporte financiero."),e.tbody instanceof HTMLElement&&(e.tbody.innerHTML='<tr><td colspan="8" class="py-4 text-danger">Error cargando reporte financiero.</td></tr>'),e.mobileList instanceof HTMLElement&&(e.mobileList.innerHTML='<div class="products-mobile-empty text-danger">Error cargando reporte financiero.</div>')}},X=async()=>{const n=(await z(m.options))?.data||{};l.allowAllBranches=!!n?.allow_all_branches,i(e.branch,n?.sucursales||[],"Sucursal",l.allowAllBranches),i(e.account,n?.cuentas||[],"Todas",!1),i(e.method,n?.metodos||[],"Todos",!1),i(e.currency,n?.monedas||[],"Todas",!1),i(e.nature,n?.naturalezas||[],"Todos",!1),T(n?.defaults||{})};e.refresh instanceof HTMLButtonElement&&e.refresh.addEventListener("click",()=>H(1)),e.apply instanceof HTMLButtonElement&&e.apply.addEventListener("click",()=>H(1)),e.preview instanceof HTMLButtonElement&&e.preview.addEventListener("click",()=>h(!1)),e.download instanceof HTMLButtonElement&&e.download.addEventListener("click",()=>h(!0)),e.fullscreen instanceof HTMLButtonElement&&e.fullscreen.addEventListener("click",()=>{const t=!l.fullscreen;if(k(t)){M(t,{applyLocal:!1});return}M(t)}),a.addEventListener("click",t=>{const n=t.target instanceof Element?t.target.closest(".js-reportes-finanzas-equivalent-toggle"):null;n instanceof HTMLButtonElement&&(t.preventDefault(),t.stopPropagation(),N(n))}),a.addEventListener("pointerdown",t=>{const n=t.target instanceof Element?t.target.closest(".js-reportes-finanzas-equivalent-toggle"):null;n instanceof HTMLButtonElement&&(t.preventDefault(),t.stopPropagation(),N(n))}),e.pagination instanceof HTMLElement&&e.pagination.addEventListener("click",t=>{const n=t.target instanceof Element?t.target.closest("[data-page]"):null;if(!(n instanceof HTMLButtonElement))return;const r=Number(n.dataset.page||1);r>0&&H(r)}),e.search instanceof HTMLInputElement&&e.search.addEventListener("input",()=>{window.clearTimeout(l.searchTimer),l.searchTimer=window.setTimeout(()=>H(1),360)}),[e.branch,e.account,e.method,e.currency,e.nature,e.from,e.to].forEach(t=>{(t instanceof HTMLInputElement||t instanceof HTMLSelectElement)&&t.addEventListener("change",()=>H(1))}),window.addEventListener("message",t=>{t.origin===window.location.origin&&t?.data?.type===c&&M(!!t.data.active,{applyLocal:!1})}),window.addEventListener("scroll",x,{passive:!0}),window.addEventListener("resize",x,{passive:!0}),M(!1),X().then(()=>H(1)).catch(t=>{A("error",t?.message||"No se pudieron cargar las opciones del reporte financiero.")})},ne=(s=document)=>{const a=s.querySelector("#reportes-finanzas-preview");if(!(a instanceof HTMLElement)||a.dataset.previewReady==="1")return;a.dataset.previewReady="1";const u=document.querySelector('meta[name="csrf-token"]')?.getAttribute("content")||"",c=Z("#reportes-finanzas-preview-payload")||{},d=a.querySelector(".js-reportes-finanzas-preview-status"),y=a.querySelector(".js-reportes-finanzas-preview-print"),m=a.querySelector(".js-reportes-finanzas-preview-download"),e=String(a.dataset.pdfUrl||"").trim(),l=String(a.dataset.downloadFilename||"reporte-finanzas-360.pdf").trim(),g=String(a.dataset.autoDownload||"0")==="1",L=i=>{d instanceof HTMLElement&&(d.textContent=String(i||""))},w=(i,T)=>{const S=URL.createObjectURL(i),h=document.createElement("a");h.href=S,h.download=T,document.body.appendChild(h),h.click(),h.remove(),window.setTimeout(()=>URL.revokeObjectURL(S),1200)},z=async()=>{if(e==="")throw new Error("No se encontro la ruta de exportacion PDF.");const i=Array.from(a.querySelectorAll(".js-reportes-finanzas-paper"));if(i.length===0)throw new Error("No hay paginas disponibles para exportar.");const T=[];for(let h=0;h<i.length;h+=1){const M=i[h];if(!(M instanceof HTMLElement))continue;L(`Rasterizando pagina ${h+1} de ${i.length}...`);const k=await Q(M,{quality:.92,pixelRatio:Math.min(1.6,Math.max(1,Number(window.devicePixelRatio||1))),cacheBust:!1,backgroundColor:"#ffffff",width:Math.max(794,M.scrollWidth||M.clientWidth||794),height:Math.max(1123,M.scrollHeight||M.clientHeight||1123)});typeof k=="string"&&k.startsWith("data:image/jpeg")&&T.push(k)}if(T.length===0)throw new Error("No se pudieron generar las imagenes del reporte.");L("Construyendo archivo PDF...");const S=await fetch(e,{method:"POST",headers:{"Content-Type":"application/json",Accept:"application/pdf,application/json","X-Requested-With":"XMLHttpRequest","X-CSRF-TOKEN":u},body:JSON.stringify({filename:l,pages:T})});if(!S.ok){const h=await S.json().catch(()=>({}));throw new Error(String(h?.message||"No se pudo generar el PDF."))}w(await S.blob(),l),L("PDF generado correctamente.")};C(a,c?.charts||{}),y instanceof HTMLButtonElement&&y.addEventListener("click",()=>window.print()),m instanceof HTMLButtonElement&&m.addEventListener("click",async()=>{try{await z()}catch(i){A("error",i?.message||"No se pudo descargar el PDF."),L("Fallo la exportacion PDF. Puedes imprimir desde el navegador.")}}),g&&window.setTimeout(async()=>{try{await z()}catch{L("Fallo la exportacion PDF. Abriendo impresion del navegador..."),window.setTimeout(()=>window.print(),260)}},280)},F=(s=document)=>{ae(s),ne(s)};document.readyState==="loading"?document.addEventListener("DOMContentLoaded",()=>F(document),{once:!0}):F(document);export{F as default};
