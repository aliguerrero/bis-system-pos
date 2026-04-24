import{b as U}from"./index-C90wyv3C.js";const s=o=>String(o??"").replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;").replace(/'/g,"&#039;"),x=(o,a=0)=>Number(o||0).toLocaleString("es-VE",{minimumFractionDigits:a,maximumFractionDigits:a}),L=(o,a="-")=>{const u=String(o??"").trim();return u!==""?u:a},k=(o,a,u="")=>{const c=L(o,"0,00"),d=String(a??"").trim(),p=`reportes-finanzas-amount-toggle ${String(u||"").trim()}`.trim();return d===""||d==="N/D"?`<span class="${s(p)}">${s(c)}</span>`:`
        <button
            type="button"
            class="${s(p)} js-reportes-finanzas-ves-toggle"
            data-native-label="${s(c)}"
            data-ves-label="${s(`≈ ${d}`)}"
            title="Tocar para ver equivalente temporal en bolivares"
            aria-label="Ver equivalente temporal en bolivares"
        >${s(c)}</button>
    `},A=()=>window.BISAlerts||null,q=(o,a)=>{const u=String(a||"").trim();if(u!==""){if(A()?.toast){A().toast(o,u);return}window.alert(u)}},O=o=>{const a=document.querySelector(o);if(!(a instanceof HTMLScriptElement))return null;try{return JSON.parse(a.textContent||"{}")}catch{return null}},j=o=>`
    <div class="reportes-finanzas-chart-empty">
        <i class="bi bi-graph-up-arrow" aria-hidden="true"></i>
        <span>${s(o)}</span>
    </div>
`,V=(o,a)=>{if(!Array.isArray(o)||o.length===0)return j("Sin datos para el grafico.");const u=480,c=220,d=24,m=o.map(l=>Math.abs(Number(l?.value||0))),p=Math.max(...m,1),e=u-d*2,i=c-d*2,E=o.length>1?e/(o.length-1):e/2,g=o.map((l,v)=>{const T=Number(l?.value||0),b=d+E*v,M=d+i-Math.abs(T)/p*i;return{x:b,y:M,value:T,label:L(l?.short_label||l?.label,"Dato"),fullLabel:L(l?.value_label,"0,00"),count:Number(l?.count||0)}}),w=g.map((l,v)=>`${v===0?"M":"L"} ${l.x.toFixed(2)} ${l.y.toFixed(2)}`).join(" "),$=`${w} L ${(d+e).toFixed(2)} ${(d+i).toFixed(2)} L ${d.toFixed(2)} ${(d+i).toFixed(2)} Z`;return`
        <div class="reportes-finanzas-chart-shell">
            <svg viewBox="0 0 ${u} ${c}" class="reportes-finanzas-chart-svg" role="img" aria-label="${s(a)}">
                <defs>
                    <linearGradient id="rf-line-gradient" x1="0%" x2="0%" y1="0%" y2="100%">
                        <stop offset="0%" stop-color="rgba(15, 118, 110, 0.34)"></stop>
                        <stop offset="100%" stop-color="rgba(15, 118, 110, 0.02)"></stop>
                    </linearGradient>
                </defs>
                <path d="${$}" fill="url(#rf-line-gradient)"></path>
                <path d="${w}" fill="none" stroke="#0f766e" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"></path>
                ${g.map(l=>`
                    <circle cx="${l.x}" cy="${l.y}" r="5.5" fill="#ffffff" stroke="${l.value<0?"#ef4444":"#0f766e"}" stroke-width="3"></circle>
                `).join("")}
            </svg>
            <div class="reportes-finanzas-chart-axis">
                ${g.map(l=>`<span>${s(l.label)}</span>`).join("")}
            </div>
            <div class="reportes-finanzas-chart-legend">
                ${g.slice(-3).map(l=>`
                    <span>
                        <strong>${s(l.label)}</strong>
                        <small>${s(l.fullLabel)} | ${x(l.count,0)} ops.</small>
                    </span>
                `).join("")}
            </div>
        </div>
    `},W=(o,a)=>{if(!Array.isArray(o)||o.length===0)return j("Sin datos para el grafico.");const u=Math.max(...o.map(c=>Math.abs(Number(c?.value||0))),1);return`
        <div class="reportes-finanzas-bar-chart" role="img" aria-label="${s(a)}">
            ${o.map(c=>{const d=Math.abs(Number(c?.value||0)),m=Math.max(10,Math.round(d/u*100));return`
                    <article class="reportes-finanzas-bar-row">
                        <div class="reportes-finanzas-bar-copy">
                            <strong>${s(c?.label||"Dato")}</strong>
                            <small>${k(c?.value_label||"0,00",c?.alternate_equivalent_label||c?.equivalent_ves_label||"","reportes-finanzas-bar-amount")} | ${x(c?.count||0,0)} ops.</small>
                        </div>
                        <div class="reportes-finanzas-bar-track">
                            <span class="reportes-finanzas-bar-fill" style="width:${m}%"></span>
                        </div>
                    </article>
                `}).join("")}
        </div>
    `},X=(o,a)=>{if(!Array.isArray(o)||o.length===0)return j("Sin datos para el grafico.");const u=o.reduce((p,e)=>p+Number(e?.value||0),0),c=["#0f766e","#059669","#0ea5e9","#f59e0b","#ef4444","#6366f1"];let d=0;const m=o.map((p,e)=>{const i=u>0?Number(p?.value||0)/u*100:0,E=`
            <circle
                cx="60"
                cy="60"
                r="42"
                fill="none"
                stroke="${c[e%c.length]}"
                stroke-width="14"
                stroke-linecap="round"
                stroke-dasharray="${i} ${100-i}"
                stroke-dashoffset="${-d}"
            ></circle>
        `;return d+=i,E});return`
        <div class="reportes-finanzas-donut-shell" role="img" aria-label="${s(a)}">
            <svg viewBox="0 0 120 120" class="reportes-finanzas-donut-chart">
                ${m.join("")}
                <circle cx="60" cy="60" r="27" fill="#ffffff"></circle>
                <text x="60" y="57" text-anchor="middle" class="reportes-finanzas-donut-value">${x(u,0)}</text>
                <text x="60" y="71" text-anchor="middle" class="reportes-finanzas-donut-label">%</text>
            </svg>
            <div class="reportes-finanzas-donut-legend">
                ${o.map((p,e)=>`
                    <span>
                        <i style="background:${c[e%c.length]}"></i>
                        <strong>${s(p?.label||"Dato")}</strong>
                        <small>${s(p?.value_label||"0%")}</small>
                    </span>
                `).join("")}
            </div>
        </div>
    `},B=(o,a)=>{!(o instanceof Element)&&!(o instanceof Document)||o.querySelectorAll(".js-reportes-finanzas-chart, .js-reportes-finanzas-preview-chart").forEach(u=>{if(!(u instanceof HTMLElement))return;const c=String(u.dataset.chart||"").trim(),d=a?.[c]||{},m=Array.isArray(d?.points)?d.points:[];if(c==="daily"){u.innerHTML=V(m,String(d?.series_label||"Flujo diario"));return}if(c==="methods"){u.innerHTML=X(m,String(d?.series_label||"Mix por metodo"));return}if(c==="nature"||c==="balances"){u.innerHTML=W(m,String(d?.series_label||"Finanzas"));return}u.innerHTML=j("Grafico no disponible.")})},J=(o=document)=>{const a=o.querySelector("#reportes-finanzas-app");if(!(a instanceof HTMLElement)||a.dataset.moduleReady==="1")return;a.dataset.moduleReady="1";const u="bis:frame-shell-fullscreen",c="bis:frame-shell-fullscreen-state",d="reportes-finanzas-local-fullscreen-open",m=String(a.dataset.isEmbed||"0")==="1"&&window.parent!==window,p={options:String(a.dataset.optionsUrl||"").trim(),dashboard:String(a.dataset.dashboardUrl||"").trim(),list:String(a.dataset.listUrl||"").trim(),preview:String(a.dataset.previewUrl||"").trim()},e={refresh:a.querySelector(".js-reportes-finanzas-refresh"),fullscreen:a.querySelector(".js-reportes-finanzas-fullscreen"),preview:a.querySelector(".js-reportes-finanzas-preview"),download:a.querySelector(".js-reportes-finanzas-download"),apply:a.querySelector(".js-reportes-finanzas-apply"),search:a.querySelector(".js-reportes-finanzas-search"),branch:a.querySelector(".js-reportes-finanzas-branch"),account:a.querySelector(".js-reportes-finanzas-account"),method:a.querySelector(".js-reportes-finanzas-method"),currency:a.querySelector(".js-reportes-finanzas-currency"),nature:a.querySelector(".js-reportes-finanzas-nature"),from:a.querySelector(".js-reportes-finanzas-from"),to:a.querySelector(".js-reportes-finanzas-to"),tbody:a.querySelector(".js-reportes-finanzas-tbody"),mobileList:a.querySelector(".js-reportes-finanzas-mobile-list"),pagination:a.querySelector(".js-reportes-finanzas-pagination"),insights:a.querySelector(".js-reportes-finanzas-insights"),rankingAccounts:a.querySelector(".js-reportes-finanzas-ranking-accounts"),rankingMethods:a.querySelector(".js-reportes-finanzas-ranking-methods"),kpiBalance:a.querySelector(".js-reportes-finanzas-kpi-balance"),kpiBalanceCaption:a.querySelector(".js-reportes-finanzas-kpi-balance-caption"),kpiIncome:a.querySelector(".js-reportes-finanzas-kpi-income"),kpiExpense:a.querySelector(".js-reportes-finanzas-kpi-expense"),kpiNet:a.querySelector(".js-reportes-finanzas-kpi-net"),kpiPayments:a.querySelector(".js-reportes-finanzas-kpi-payments"),kpiAccounts:a.querySelector(".js-reportes-finanzas-kpi-accounts"),kpiIgtf:a.querySelector(".js-reportes-finanzas-kpi-igtf"),balanceStrip:a.querySelector(".js-reportes-finanzas-balance-strip"),chartNoteDaily:a.querySelector(".js-reportes-finanzas-chart-note-daily")},i={fullscreen:!1,allowAllBranches:!1,dashboard:null,searchTimer:null,pagination:{}},E=async(t,r={})=>{const n=new URL(t,window.location.href);Object.entries(r).forEach(([S,h])=>{const _=String(h??"").trim();if(_===""){n.searchParams.delete(S);return}n.searchParams.set(S,_)});const y=await fetch(n.toString(),{headers:{Accept:"application/json","X-Requested-With":"XMLHttpRequest"}}),f=await y.json().catch(()=>({}));if(!y.ok||f?.ok===!1)throw new Error(String(f?.message||"No se pudo completar la consulta financiera."));return f},g=(t,r,n,y=!1)=>{if(!(t instanceof HTMLSelectElement))return;const f=t.value,S=[];y?S.push('<option value="all">Todas</option>'):S.push(`<option value="">${s(n)}</option>`),(Array.isArray(r)?r:[]).forEach(h=>{const _=String(h?.value??h?.id??"").trim();_!==""&&S.push(`<option value="${s(_)}">${s(h?.label||_)}</option>`)}),t.innerHTML=S.join(""),[...t.options].some(h=>h.value===f)&&(t.value=f)},w=t=>{e.branch instanceof HTMLSelectElement&&(e.branch.value=String(t?.sucursal_id??"")),e.account instanceof HTMLSelectElement&&(e.account.value=String(t?.cuenta_id??"")),e.method instanceof HTMLSelectElement&&(e.method.value=String(t?.metodo_id??"")),e.currency instanceof HTMLSelectElement&&(e.currency.value=String(t?.moneda??"")),e.nature instanceof HTMLSelectElement&&(e.nature.value=String(t?.naturaleza??"")),e.from instanceof HTMLInputElement&&(e.from.value=String(t?.fecha_desde??"")),e.to instanceof HTMLInputElement&&(e.to.value=String(t?.fecha_hasta??"")),e.search instanceof HTMLInputElement&&(e.search.value=String(t?.q??""))},$=(t={})=>({sucursal_id:e.branch instanceof HTMLSelectElement?e.branch.value:"",cuenta_id:e.account instanceof HTMLSelectElement?e.account.value:"",metodo_id:e.method instanceof HTMLSelectElement?e.method.value:"",moneda:e.currency instanceof HTMLSelectElement?e.currency.value:"",naturaleza:e.nature instanceof HTMLSelectElement?e.nature.value:"",fecha_desde:e.from instanceof HTMLInputElement?e.from.value:"",fecha_hasta:e.to instanceof HTMLInputElement?e.to.value:"",q:e.search instanceof HTMLInputElement?e.search.value:"",per_page:25,...t}),l=(t=!1)=>{const r=new URL(p.preview,window.location.href);Object.entries($({})).forEach(([n,y])=>{const f=String(y??"").trim();f!==""&&r.searchParams.set(n,f)}),t&&r.searchParams.set("download","1"),window.open(r.toString(),"_blank","noopener")},v=(t,{applyLocal:r=!m}={})=>{if(i.fullscreen=!!t,e.fullscreen instanceof HTMLButtonElement){const n=e.fullscreen.querySelector("i");e.fullscreen.classList.toggle("is-active",i.fullscreen),e.fullscreen.setAttribute("aria-pressed",i.fullscreen?"true":"false"),e.fullscreen.setAttribute("title",i.fullscreen?"Salir de pantalla completa":"Pantalla completa"),e.fullscreen.setAttribute("aria-label",i.fullscreen?"Salir de pantalla completa":"Pantalla completa"),n instanceof HTMLElement&&(n.className=i.fullscreen?"bi bi-fullscreen-exit":"bi bi-arrows-fullscreen")}r&&(document.documentElement.classList.toggle(d,i.fullscreen),document.body.classList.toggle(d,i.fullscreen),a.classList.toggle("is-view-fullscreen",i.fullscreen))},T=t=>{if(!m)return!1;try{return window.parent.postMessage({type:u,active:!!t},window.location.origin),!0}catch{return!1}},b=t=>{if(!(t instanceof HTMLButtonElement))return;const r=String(t.dataset.nativeLabel||"").trim(),n=String(t.dataset.vesLabel||"").trim();if(r===""||n==="")return;const y=Number(t.dataset.toggleTimer||0);y>0&&window.clearTimeout(y),t.textContent=n,t.classList.add("is-showing-ves");const f=window.setTimeout(()=>{t.textContent=r,t.classList.remove("is-showing-ves"),delete t.dataset.toggleTimer},3200);t.dataset.toggleTimer=String(f)},M=(t={})=>{if(e.kpiBalance instanceof HTMLElement&&(e.kpiBalance.textContent=L(t.balance_total_label,"0,00")),e.kpiBalanceCaption instanceof HTMLElement&&(e.kpiBalanceCaption.textContent=L(t.balance_caption,"Saldo por moneda")),e.kpiIncome instanceof HTMLElement&&(e.kpiIncome.textContent=L(t.income_total_label,"0,00")),e.kpiExpense instanceof HTMLElement&&(e.kpiExpense.textContent=L(t.expense_total_label,"0,00")),e.kpiNet instanceof HTMLElement&&(e.kpiNet.textContent=L(t.net_total_label,"0,00")),e.kpiPayments instanceof HTMLElement&&(e.kpiPayments.textContent=L(t.payments_count_label,"0")),e.kpiAccounts instanceof HTMLElement&&(e.kpiAccounts.textContent=L(t.active_accounts_label,"0")),e.kpiIgtf instanceof HTMLElement&&(e.kpiIgtf.textContent=L(t.igtf_total_label,"0,00")),e.balanceStrip instanceof HTMLElement){const r=Array.isArray(t.balance_by_currency)?t.balance_by_currency:[];e.balanceStrip.innerHTML=r.length?r.map(n=>`
                    <span>
                        <strong>${s(n?.currency||"VES")}</strong>
                        ${k(n?.total_label||"0,00",n?.total_alternate_equivalent_label||n?.total_ves_equivalent_label||"","reportes-finanzas-balance-amount")}
                        <small>${x(n?.accounts||0,0)} cuentas</small>
                    </span>
                `).join(""):"<span><strong>Saldo</strong> Sin cuentas financieras para el filtro.</span>"}},H=t=>{if(!(e.insights instanceof HTMLElement))return;const r=Array.isArray(t)?t.slice(0,4):[];e.insights.innerHTML=r.length?r.map(n=>`
                <article class="reportes-finanzas-insight-card">
                    <small>${s(n?.title||"Insight")}</small>
                    <strong>${s(n?.title||"Lectura ejecutiva")}</strong>
                    <p class="mb-0">${s(n?.body||"")}</p>
                </article>
            `).join(""):`
                <article class="reportes-finanzas-insight-card">
                    <small>Insight</small>
                    <strong>Sin datos suficientes</strong>
                    <p class="mb-0">No hay operaciones para generar lectura ejecutiva del periodo.</p>
                </article>
            `},N=(t,r,n)=>{if(!(t instanceof HTMLElement))return;const y=Array.isArray(r)?r:[];if(!y.length){t.innerHTML=`<div class="reportes-finanzas-ranking-empty">${s(n)}</div>`;return}t.innerHTML=y.map((f,S)=>{const h=k(f?.metric_label||"0,00",f?.alternate_equivalent_label||f?.equivalent_ves_label||"","reportes-finanzas-ranking-metric");return`
                <article class="reportes-finanzas-ranking-item">
                    <div class="reportes-finanzas-ranking-index">${S+1}</div>
                    <div class="reportes-finanzas-ranking-copy">
                        <strong>${s(f?.label||"Dato")}</strong>
                        <small>${s(f?.support_label||"")}</small>
                    </div>
                    ${h}
                </article>
            `}).join("")},C=t=>{if(!(e.pagination instanceof HTMLElement))return;const r=Number(t?.current_page||1),n=Number(t?.last_page||1);if(i.pagination={current_page:r,last_page:n,total:Number(t?.total||0)},n<=1){e.pagination.innerHTML="";return}const y=Math.max(1,r-2),f=Math.min(n,r+2),S=[];for(let h=y;h<=f;h+=1)S.push(`<button type="button" class="master-page-btn ${h===r?"is-active":""}" data-page="${h}">${h}</button>`);e.pagination.innerHTML=`
            <button type="button" class="master-page-btn" data-page="${Math.max(1,r-1)}" ${r<=1?"disabled":""} aria-label="Pagina anterior">
                <i class="bi bi-chevron-left" aria-hidden="true"></i>
            </button>
            ${S.join("")}
            <button type="button" class="master-page-btn" data-page="${Math.min(n,r+1)}" ${r>=n?"disabled":""} aria-label="Pagina siguiente">
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </button>
            <span class="master-page-info">Pagina ${r} de ${n}</span>
        `},F=t=>{const r=Array.isArray(t)?t:[];e.tbody instanceof HTMLElement&&(e.tbody.innerHTML=r.length?r.map(n=>`
                    <tr>
                        <td>${s(n?.date_label||"-")}</td>
                        <td>
                            <div class="reportes-finanzas-table-main">
                                <strong>${s(n?.source_label||"Movimiento")}</strong>
                                <small>${s(n?.description||"-")}</small>
                            </div>
                        </td>
                        <td>${s(n?.branch_label||"Sin sucursal")}</td>
                        <td>
                            <div class="reportes-finanzas-table-main">
                                <strong>${s(n?.account_label||"Sin cuenta")}</strong>
                                <small>${s(n?.method_label||"Sin metodo")}</small>
                            </div>
                        </td>
                        <td><span class="reportes-finanzas-status-badge ${n?.naturaleza==="debito"?"is-debit":"is-credit"}">${s(n?.naturaleza_label||"-")}</span></td>
                        <td><span class="reportes-finanzas-currency-chip">${s(n?.moneda||"VES")}</span></td>
                        <td>${k(n?.amount_native_label||"0,00",n?.amount_alternate_equivalent_label||"","reportes-finanzas-table-amount")}</td>
                        <td>${s(n?.amount_ves_label||"N/D")}</td>
                        <td>${s(n?.amount_usd_label||"N/D")}</td>
                        <td>${s(n?.reference||"-")}</td>
                    </tr>
                `).join(""):'<tr><td colspan="10" class="py-4 text-muted">No hay operaciones financieras para los filtros actuales.</td></tr>'),e.mobileList instanceof HTMLElement&&(e.mobileList.innerHTML=r.length?r.map(n=>`
                    <article class="products-mobile-card reportes-finanzas-mobile-card">
                        <div class="products-mobile-card-head">
                            <div class="products-mobile-card-head-main">
                                <span class="products-mobile-chip">${s(n?.source_label||"Movimiento")}</span>
                                <span class="reportes-finanzas-status-badge ${n?.naturaleza==="debito"?"is-debit":"is-credit"}">${s(n?.naturaleza_label||"-")}</span>
                            </div>
                            <span class="master-code-chip">${s(n?.moneda||"VES")}</span>
                        </div>
                        <div class="products-mobile-main reportes-finanzas-mobile-main">
                            <div class="products-mobile-main-copy">
                                <strong class="products-mobile-title">${s(n?.reference||"Sin referencia")}</strong>
                                <p class="products-mobile-subtitle mb-1">${s(n?.account_label||"Sin cuenta")} / ${s(n?.method_label||"Sin metodo")}</p>
                                <div class="reportes-finanzas-mobile-meta">
                                    <span>${s(n?.date_label||"-")}</span>
                                    <span>${s(n?.branch_label||"Sin sucursal")}</span>
                                </div>
                            </div>
                        </div>
                        <div class="reportes-finanzas-mobile-totals">
                            <div>
                                <small>Nativo</small>
                                <strong>${k(n?.amount_native_label||"0,00",n?.amount_alternate_equivalent_label||"","reportes-finanzas-mobile-amount")}</strong>
                            </div>
                            <div>
                                <small>VES / USD</small>
                                <strong>${s(n?.amount_ves_label||"N/D")} | ${s(n?.amount_usd_label||"N/D")}</strong>
                            </div>
                        </div>
                    </article>
                `).join(""):'<div class="products-mobile-empty">No hay operaciones financieras para los filtros actuales.</div>')},D=async()=>{const t=await E(p.dashboard,$({}));i.dashboard=t?.data||{},M(i.dashboard?.summary||{}),H(i.dashboard?.insights||[]),N(e.rankingAccounts,i.dashboard?.rankings?.accounts?.items||[],"Sin cuentas destacadas para el filtro."),N(e.rankingMethods,i.dashboard?.rankings?.methods?.items||[],"Sin metodos destacados para el filtro."),B(a,i.dashboard?.charts||{}),e.chartNoteDaily instanceof HTMLElement&&(e.chartNoteDaily.textContent=L(i.dashboard?.charts?.daily?.series_label,"Neto"))},R=async(t=1)=>{const r=await E(p.list,$({page:t}));F(r?.rows||[]),C(r?.meta||{})},z=async(t=1)=>{try{e.tbody instanceof HTMLElement&&(e.tbody.innerHTML='<tr><td colspan="10" class="py-4 text-muted">Actualizando reporte financiero...</td></tr>'),e.mobileList instanceof HTMLElement&&(e.mobileList.innerHTML='<div class="products-mobile-empty">Actualizando reporte financiero...</div>'),await Promise.all([D(),R(t)])}catch(r){q("error",r?.message||"No se pudo actualizar el reporte financiero."),e.tbody instanceof HTMLElement&&(e.tbody.innerHTML='<tr><td colspan="10" class="py-4 text-danger">Error cargando reporte financiero.</td></tr>'),e.mobileList instanceof HTMLElement&&(e.mobileList.innerHTML='<div class="products-mobile-empty text-danger">Error cargando reporte financiero.</div>')}},I=async()=>{const r=(await E(p.options))?.data||{};i.allowAllBranches=!!r?.allow_all_branches,g(e.branch,r?.sucursales||[],"Sucursal",i.allowAllBranches),g(e.account,r?.cuentas||[],"Todas",!1),g(e.method,r?.metodos||[],"Todos",!1),g(e.currency,r?.monedas||[],"Todas",!1),g(e.nature,r?.naturalezas||[],"Todos",!1),w(r?.defaults||{})};e.refresh instanceof HTMLButtonElement&&e.refresh.addEventListener("click",()=>z(1)),e.apply instanceof HTMLButtonElement&&e.apply.addEventListener("click",()=>z(1)),e.preview instanceof HTMLButtonElement&&e.preview.addEventListener("click",()=>l(!1)),e.download instanceof HTMLButtonElement&&e.download.addEventListener("click",()=>l(!0)),e.fullscreen instanceof HTMLButtonElement&&e.fullscreen.addEventListener("click",()=>{const t=!i.fullscreen;if(T(t)){v(t,{applyLocal:!1});return}v(t)}),a.addEventListener("click",t=>{const r=t.target instanceof Element?t.target.closest(".js-reportes-finanzas-ves-toggle"):null;r instanceof HTMLButtonElement&&b(r)}),e.pagination instanceof HTMLElement&&e.pagination.addEventListener("click",t=>{const r=t.target instanceof Element?t.target.closest("[data-page]"):null;if(!(r instanceof HTMLButtonElement))return;const n=Number(r.dataset.page||1);n>0&&z(n)}),e.search instanceof HTMLInputElement&&e.search.addEventListener("input",()=>{window.clearTimeout(i.searchTimer),i.searchTimer=window.setTimeout(()=>z(1),360)}),[e.branch,e.account,e.method,e.currency,e.nature,e.from,e.to].forEach(t=>{(t instanceof HTMLInputElement||t instanceof HTMLSelectElement)&&t.addEventListener("change",()=>z(1))}),window.addEventListener("message",t=>{t.origin===window.location.origin&&t?.data?.type===c&&v(!!t.data.active,{applyLocal:!1})}),v(!1),I().then(()=>z(1)).catch(t=>{q("error",t?.message||"No se pudieron cargar las opciones del reporte financiero.")})},G=(o=document)=>{const a=o.querySelector("#reportes-finanzas-preview");if(!(a instanceof HTMLElement)||a.dataset.previewReady==="1")return;a.dataset.previewReady="1";const u=document.querySelector('meta[name="csrf-token"]')?.getAttribute("content")||"",c=O("#reportes-finanzas-preview-payload")||{},d=a.querySelector(".js-reportes-finanzas-preview-status"),m=a.querySelector(".js-reportes-finanzas-preview-print"),p=a.querySelector(".js-reportes-finanzas-preview-download"),e=String(a.dataset.pdfUrl||"").trim(),i=String(a.dataset.downloadFilename||"reporte-finanzas-360.pdf").trim(),E=String(a.dataset.autoDownload||"0")==="1",g=l=>{d instanceof HTMLElement&&(d.textContent=String(l||""))},w=(l,v)=>{const T=URL.createObjectURL(l),b=document.createElement("a");b.href=T,b.download=v,document.body.appendChild(b),b.click(),b.remove(),window.setTimeout(()=>URL.revokeObjectURL(T),1200)},$=async()=>{if(e==="")throw new Error("No se encontro la ruta de exportacion PDF.");const l=Array.from(a.querySelectorAll(".js-reportes-finanzas-paper"));if(l.length===0)throw new Error("No hay paginas disponibles para exportar.");const v=[];for(let b=0;b<l.length;b+=1){const M=l[b];if(!(M instanceof HTMLElement))continue;g(`Rasterizando pagina ${b+1} de ${l.length}...`);const H=await U(M,{quality:.92,pixelRatio:Math.min(1.6,Math.max(1,Number(window.devicePixelRatio||1))),cacheBust:!1,backgroundColor:"#ffffff",width:Math.max(794,M.scrollWidth||M.clientWidth||794),height:Math.max(1123,M.scrollHeight||M.clientHeight||1123)});typeof H=="string"&&H.startsWith("data:image/jpeg")&&v.push(H)}if(v.length===0)throw new Error("No se pudieron generar las imagenes del reporte.");g("Construyendo archivo PDF...");const T=await fetch(e,{method:"POST",headers:{"Content-Type":"application/json",Accept:"application/pdf,application/json","X-Requested-With":"XMLHttpRequest","X-CSRF-TOKEN":u},body:JSON.stringify({filename:i,pages:v})});if(!T.ok){const b=await T.json().catch(()=>({}));throw new Error(String(b?.message||"No se pudo generar el PDF."))}w(await T.blob(),i),g("PDF generado correctamente.")};B(a,c?.charts||{}),m instanceof HTMLButtonElement&&m.addEventListener("click",()=>window.print()),p instanceof HTMLButtonElement&&p.addEventListener("click",async()=>{try{await $()}catch(l){q("error",l?.message||"No se pudo descargar el PDF."),g("Fallo la exportacion PDF. Puedes imprimir desde el navegador.")}}),E&&window.setTimeout(async()=>{try{await $()}catch{g("Fallo la exportacion PDF. Abriendo impresion del navegador..."),window.setTimeout(()=>window.print(),260)}},280)},P=(o=document)=>{J(o),G(o)};document.readyState==="loading"?document.addEventListener("DOMContentLoaded",()=>P(document),{once:!0}):P(document);export{P as default};
