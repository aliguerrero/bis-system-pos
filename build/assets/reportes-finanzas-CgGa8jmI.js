import{b as R}from"./index-C90wyv3C.js";const s=o=>String(o??"").replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;").replace(/'/g,"&#039;"),x=(o,a=0)=>Number(o||0).toLocaleString("es-VE",{minimumFractionDigits:a,maximumFractionDigits:a}),M=(o,a="-")=>{const c=String(o??"").trim();return c!==""?c:a},q=()=>window.BISAlerts||null,j=(o,a)=>{const c=String(a||"").trim();if(c!==""){if(q()?.toast){q().toast(o,c);return}window.alert(c)}},I=o=>{const a=document.querySelector(o);if(!(a instanceof HTMLScriptElement))return null;try{return JSON.parse(a.textContent||"{}")}catch{return null}},_=o=>`
    <div class="reportes-finanzas-chart-empty">
        <i class="bi bi-graph-up-arrow" aria-hidden="true"></i>
        <span>${s(o)}</span>
    </div>
`,U=(o,a)=>{if(!Array.isArray(o)||o.length===0)return _("Sin datos para el grafico.");const c=480,p=220,d=24,h=o.map(l=>Math.abs(Number(l?.value||0))),u=Math.max(...h,1),e=c-d*2,i=p-d*2,T=o.length>1?e/(o.length-1):e/2,f=o.map((l,b)=>{const S=Number(l?.value||0),m=d+T*b,E=d+i-Math.abs(S)/u*i;return{x:m,y:E,value:S,label:M(l?.short_label||l?.label,"Dato"),fullLabel:M(l?.value_label,"0,00"),count:Number(l?.count||0)}}),w=f.map((l,b)=>`${b===0?"M":"L"} ${l.x.toFixed(2)} ${l.y.toFixed(2)}`).join(" "),$=`${w} L ${(d+e).toFixed(2)} ${(d+i).toFixed(2)} L ${d.toFixed(2)} ${(d+i).toFixed(2)} Z`;return`
        <div class="reportes-finanzas-chart-shell">
            <svg viewBox="0 0 ${c} ${p}" class="reportes-finanzas-chart-svg" role="img" aria-label="${s(a)}">
                <defs>
                    <linearGradient id="rf-line-gradient" x1="0%" x2="0%" y1="0%" y2="100%">
                        <stop offset="0%" stop-color="rgba(15, 118, 110, 0.34)"></stop>
                        <stop offset="100%" stop-color="rgba(15, 118, 110, 0.02)"></stop>
                    </linearGradient>
                </defs>
                <path d="${$}" fill="url(#rf-line-gradient)"></path>
                <path d="${w}" fill="none" stroke="#0f766e" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"></path>
                ${f.map(l=>`
                    <circle cx="${l.x}" cy="${l.y}" r="5.5" fill="#ffffff" stroke="${l.value<0?"#ef4444":"#0f766e"}" stroke-width="3"></circle>
                `).join("")}
            </svg>
            <div class="reportes-finanzas-chart-axis">
                ${f.map(l=>`<span>${s(l.label)}</span>`).join("")}
            </div>
            <div class="reportes-finanzas-chart-legend">
                ${f.slice(-3).map(l=>`
                    <span>
                        <strong>${s(l.label)}</strong>
                        <small>${s(l.fullLabel)} | ${x(l.count,0)} ops.</small>
                    </span>
                `).join("")}
            </div>
        </div>
    `},O=(o,a)=>{if(!Array.isArray(o)||o.length===0)return _("Sin datos para el grafico.");const c=Math.max(...o.map(p=>Math.abs(Number(p?.value||0))),1);return`
        <div class="reportes-finanzas-bar-chart" role="img" aria-label="${s(a)}">
            ${o.map(p=>{const d=Math.abs(Number(p?.value||0)),h=Math.max(10,Math.round(d/c*100));return`
                    <article class="reportes-finanzas-bar-row">
                        <div class="reportes-finanzas-bar-copy">
                            <strong>${s(p?.label||"Dato")}</strong>
                            <small>${s(p?.value_label||"0,00")} | ${x(p?.count||0,0)} ops.</small>
                        </div>
                        <div class="reportes-finanzas-bar-track">
                            <span class="reportes-finanzas-bar-fill" style="width:${h}%"></span>
                        </div>
                    </article>
                `}).join("")}
        </div>
    `},V=(o,a)=>{if(!Array.isArray(o)||o.length===0)return _("Sin datos para el grafico.");const c=o.reduce((u,e)=>u+Number(e?.value||0),0),p=["#0f766e","#059669","#0ea5e9","#f59e0b","#ef4444","#6366f1"];let d=0;const h=o.map((u,e)=>{const i=c>0?Number(u?.value||0)/c*100:0,T=`
            <circle
                cx="60"
                cy="60"
                r="42"
                fill="none"
                stroke="${p[e%p.length]}"
                stroke-width="14"
                stroke-linecap="round"
                stroke-dasharray="${i} ${100-i}"
                stroke-dashoffset="${-d}"
            ></circle>
        `;return d+=i,T});return`
        <div class="reportes-finanzas-donut-shell" role="img" aria-label="${s(a)}">
            <svg viewBox="0 0 120 120" class="reportes-finanzas-donut-chart">
                ${h.join("")}
                <circle cx="60" cy="60" r="27" fill="#ffffff"></circle>
                <text x="60" y="57" text-anchor="middle" class="reportes-finanzas-donut-value">${x(c,0)}</text>
                <text x="60" y="71" text-anchor="middle" class="reportes-finanzas-donut-label">%</text>
            </svg>
            <div class="reportes-finanzas-donut-legend">
                ${o.map((u,e)=>`
                    <span>
                        <i style="background:${p[e%p.length]}"></i>
                        <strong>${s(u?.label||"Dato")}</strong>
                        <small>${s(u?.value_label||"0%")}</small>
                    </span>
                `).join("")}
            </div>
        </div>
    `},A=(o,a)=>{!(o instanceof Element)&&!(o instanceof Document)||o.querySelectorAll(".js-reportes-finanzas-chart, .js-reportes-finanzas-preview-chart").forEach(c=>{if(!(c instanceof HTMLElement))return;const p=String(c.dataset.chart||"").trim(),d=a?.[p]||{},h=Array.isArray(d?.points)?d.points:[];if(p==="daily"){c.innerHTML=U(h,String(d?.series_label||"Flujo diario"));return}if(p==="methods"){c.innerHTML=V(h,String(d?.series_label||"Mix por metodo"));return}if(p==="nature"||p==="balances"){c.innerHTML=O(h,String(d?.series_label||"Finanzas"));return}c.innerHTML=_("Grafico no disponible.")})},W=(o=document)=>{const a=o.querySelector("#reportes-finanzas-app");if(!(a instanceof HTMLElement)||a.dataset.moduleReady==="1")return;a.dataset.moduleReady="1";const c="bis:frame-shell-fullscreen",p="bis:frame-shell-fullscreen-state",d="reportes-finanzas-local-fullscreen-open",h=String(a.dataset.isEmbed||"0")==="1"&&window.parent!==window,u={options:String(a.dataset.optionsUrl||"").trim(),dashboard:String(a.dataset.dashboardUrl||"").trim(),list:String(a.dataset.listUrl||"").trim(),preview:String(a.dataset.previewUrl||"").trim()},e={refresh:a.querySelector(".js-reportes-finanzas-refresh"),fullscreen:a.querySelector(".js-reportes-finanzas-fullscreen"),preview:a.querySelector(".js-reportes-finanzas-preview"),download:a.querySelector(".js-reportes-finanzas-download"),apply:a.querySelector(".js-reportes-finanzas-apply"),search:a.querySelector(".js-reportes-finanzas-search"),branch:a.querySelector(".js-reportes-finanzas-branch"),account:a.querySelector(".js-reportes-finanzas-account"),method:a.querySelector(".js-reportes-finanzas-method"),currency:a.querySelector(".js-reportes-finanzas-currency"),nature:a.querySelector(".js-reportes-finanzas-nature"),from:a.querySelector(".js-reportes-finanzas-from"),to:a.querySelector(".js-reportes-finanzas-to"),tbody:a.querySelector(".js-reportes-finanzas-tbody"),mobileList:a.querySelector(".js-reportes-finanzas-mobile-list"),pagination:a.querySelector(".js-reportes-finanzas-pagination"),insights:a.querySelector(".js-reportes-finanzas-insights"),rankingAccounts:a.querySelector(".js-reportes-finanzas-ranking-accounts"),rankingMethods:a.querySelector(".js-reportes-finanzas-ranking-methods"),kpiBalance:a.querySelector(".js-reportes-finanzas-kpi-balance"),kpiBalanceCaption:a.querySelector(".js-reportes-finanzas-kpi-balance-caption"),kpiIncome:a.querySelector(".js-reportes-finanzas-kpi-income"),kpiExpense:a.querySelector(".js-reportes-finanzas-kpi-expense"),kpiNet:a.querySelector(".js-reportes-finanzas-kpi-net"),kpiPayments:a.querySelector(".js-reportes-finanzas-kpi-payments"),kpiAccounts:a.querySelector(".js-reportes-finanzas-kpi-accounts"),kpiIgtf:a.querySelector(".js-reportes-finanzas-kpi-igtf"),balanceStrip:a.querySelector(".js-reportes-finanzas-balance-strip"),chartNoteDaily:a.querySelector(".js-reportes-finanzas-chart-note-daily")},i={fullscreen:!1,allowAllBranches:!1,dashboard:null,searchTimer:null,pagination:{}},T=async(t,r={})=>{const n=new URL(t,window.location.href);Object.entries(r).forEach(([v,y])=>{const k=String(y??"").trim();if(k===""){n.searchParams.delete(v);return}n.searchParams.set(v,k)});const L=await fetch(n.toString(),{headers:{Accept:"application/json","X-Requested-With":"XMLHttpRequest"}}),g=await L.json().catch(()=>({}));if(!L.ok||g?.ok===!1)throw new Error(String(g?.message||"No se pudo completar la consulta financiera."));return g},f=(t,r,n,L=!1)=>{if(!(t instanceof HTMLSelectElement))return;const g=t.value,v=[];L?v.push('<option value="all">Todas</option>'):v.push(`<option value="">${s(n)}</option>`),(Array.isArray(r)?r:[]).forEach(y=>{const k=String(y?.value??y?.id??"").trim();k!==""&&v.push(`<option value="${s(k)}">${s(y?.label||k)}</option>`)}),t.innerHTML=v.join(""),[...t.options].some(y=>y.value===g)&&(t.value=g)},w=t=>{e.branch instanceof HTMLSelectElement&&(e.branch.value=String(t?.sucursal_id??"")),e.account instanceof HTMLSelectElement&&(e.account.value=String(t?.cuenta_id??"")),e.method instanceof HTMLSelectElement&&(e.method.value=String(t?.metodo_id??"")),e.currency instanceof HTMLSelectElement&&(e.currency.value=String(t?.moneda??"")),e.nature instanceof HTMLSelectElement&&(e.nature.value=String(t?.naturaleza??"")),e.from instanceof HTMLInputElement&&(e.from.value=String(t?.fecha_desde??"")),e.to instanceof HTMLInputElement&&(e.to.value=String(t?.fecha_hasta??"")),e.search instanceof HTMLInputElement&&(e.search.value=String(t?.q??""))},$=(t={})=>({sucursal_id:e.branch instanceof HTMLSelectElement?e.branch.value:"",cuenta_id:e.account instanceof HTMLSelectElement?e.account.value:"",metodo_id:e.method instanceof HTMLSelectElement?e.method.value:"",moneda:e.currency instanceof HTMLSelectElement?e.currency.value:"",naturaleza:e.nature instanceof HTMLSelectElement?e.nature.value:"",fecha_desde:e.from instanceof HTMLInputElement?e.from.value:"",fecha_hasta:e.to instanceof HTMLInputElement?e.to.value:"",q:e.search instanceof HTMLInputElement?e.search.value:"",per_page:25,...t}),l=(t=!1)=>{const r=new URL(u.preview,window.location.href);Object.entries($({})).forEach(([n,L])=>{const g=String(L??"").trim();g!==""&&r.searchParams.set(n,g)}),t&&r.searchParams.set("download","1"),window.open(r.toString(),"_blank","noopener")},b=(t,{applyLocal:r=!h}={})=>{if(i.fullscreen=!!t,e.fullscreen instanceof HTMLButtonElement){const n=e.fullscreen.querySelector("i");e.fullscreen.classList.toggle("is-active",i.fullscreen),e.fullscreen.setAttribute("aria-pressed",i.fullscreen?"true":"false"),e.fullscreen.setAttribute("title",i.fullscreen?"Salir de pantalla completa":"Pantalla completa"),e.fullscreen.setAttribute("aria-label",i.fullscreen?"Salir de pantalla completa":"Pantalla completa"),n instanceof HTMLElement&&(n.className=i.fullscreen?"bi bi-fullscreen-exit":"bi bi-arrows-fullscreen")}r&&(document.documentElement.classList.toggle(d,i.fullscreen),document.body.classList.toggle(d,i.fullscreen),a.classList.toggle("is-view-fullscreen",i.fullscreen))},S=t=>{if(!h)return!1;try{return window.parent.postMessage({type:c,active:!!t},window.location.origin),!0}catch{return!1}},m=(t={})=>{if(e.kpiBalance instanceof HTMLElement&&(e.kpiBalance.textContent=M(t.balance_total_label,"0,00")),e.kpiBalanceCaption instanceof HTMLElement&&(e.kpiBalanceCaption.textContent=M(t.balance_caption,"Saldo por moneda")),e.kpiIncome instanceof HTMLElement&&(e.kpiIncome.textContent=M(t.income_total_label,"0,00")),e.kpiExpense instanceof HTMLElement&&(e.kpiExpense.textContent=M(t.expense_total_label,"0,00")),e.kpiNet instanceof HTMLElement&&(e.kpiNet.textContent=M(t.net_total_label,"0,00")),e.kpiPayments instanceof HTMLElement&&(e.kpiPayments.textContent=M(t.payments_count_label,"0")),e.kpiAccounts instanceof HTMLElement&&(e.kpiAccounts.textContent=M(t.active_accounts_label,"0")),e.kpiIgtf instanceof HTMLElement&&(e.kpiIgtf.textContent=M(t.igtf_total_label,"0,00")),e.balanceStrip instanceof HTMLElement){const r=Array.isArray(t.balance_by_currency)?t.balance_by_currency:[];e.balanceStrip.innerHTML=r.length?r.map(n=>`
                    <span>
                        <strong>${s(n?.currency||"VES")}</strong>
                        ${s(n?.total_label||"0,00")}
                        <small>${x(n?.accounts||0,0)} cuentas</small>
                    </span>
                `).join(""):"<span><strong>Saldo</strong> Sin cuentas financieras para el filtro.</span>"}},E=t=>{if(!(e.insights instanceof HTMLElement))return;const r=Array.isArray(t)?t.slice(0,4):[];e.insights.innerHTML=r.length?r.map(n=>`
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
            `},z=(t,r,n)=>{if(!(t instanceof HTMLElement))return;const L=Array.isArray(r)?r:[];if(!L.length){t.innerHTML=`<div class="reportes-finanzas-ranking-empty">${s(n)}</div>`;return}t.innerHTML=L.map((g,v)=>`
            <article class="reportes-finanzas-ranking-item">
                <div class="reportes-finanzas-ranking-index">${v+1}</div>
                <div class="reportes-finanzas-ranking-copy">
                    <strong>${s(g?.label||"Dato")}</strong>
                    <small>${s(g?.support_label||"")}</small>
                </div>
                <span class="reportes-finanzas-ranking-metric">${s(g?.metric_label||"0,00")}</span>
            </article>
        `).join("")},P=t=>{if(!(e.pagination instanceof HTMLElement))return;const r=Number(t?.current_page||1),n=Number(t?.last_page||1);if(i.pagination={current_page:r,last_page:n,total:Number(t?.total||0)},n<=1){e.pagination.innerHTML="";return}const L=Math.max(1,r-2),g=Math.min(n,r+2),v=[];for(let y=L;y<=g;y+=1)v.push(`<button type="button" class="master-page-btn ${y===r?"is-active":""}" data-page="${y}">${y}</button>`);e.pagination.innerHTML=`
            <button type="button" class="master-page-btn" data-page="${Math.max(1,r-1)}" ${r<=1?"disabled":""} aria-label="Pagina anterior">
                <i class="bi bi-chevron-left" aria-hidden="true"></i>
            </button>
            ${v.join("")}
            <button type="button" class="master-page-btn" data-page="${Math.min(n,r+1)}" ${r>=n?"disabled":""} aria-label="Pagina siguiente">
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </button>
            <span class="master-page-info">Pagina ${r} de ${n}</span>
        `},B=t=>{const r=Array.isArray(t)?t:[];e.tbody instanceof HTMLElement&&(e.tbody.innerHTML=r.length?r.map(n=>`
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
                        <td>${s(n?.amount_native_label||"0,00")}</td>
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
                                <strong>${s(n?.amount_native_label||"0,00")}</strong>
                            </div>
                            <div>
                                <small>VES / USD</small>
                                <strong>${s(n?.amount_ves_label||"N/D")} | ${s(n?.amount_usd_label||"N/D")}</strong>
                            </div>
                        </div>
                    </article>
                `).join(""):'<div class="products-mobile-empty">No hay operaciones financieras para los filtros actuales.</div>')},F=async()=>{const t=await T(u.dashboard,$({}));i.dashboard=t?.data||{},m(i.dashboard?.summary||{}),E(i.dashboard?.insights||[]),z(e.rankingAccounts,i.dashboard?.rankings?.accounts?.items||[],"Sin cuentas destacadas para el filtro."),z(e.rankingMethods,i.dashboard?.rankings?.methods?.items||[],"Sin metodos destacados para el filtro."),A(a,i.dashboard?.charts||{}),e.chartNoteDaily instanceof HTMLElement&&(e.chartNoteDaily.textContent=M(i.dashboard?.charts?.daily?.series_label,"Neto"))},D=async(t=1)=>{const r=await T(u.list,$({page:t}));B(r?.rows||[]),P(r?.meta||{})},H=async(t=1)=>{try{e.tbody instanceof HTMLElement&&(e.tbody.innerHTML='<tr><td colspan="10" class="py-4 text-muted">Actualizando reporte financiero...</td></tr>'),e.mobileList instanceof HTMLElement&&(e.mobileList.innerHTML='<div class="products-mobile-empty">Actualizando reporte financiero...</div>'),await Promise.all([F(),D(t)])}catch(r){j("error",r?.message||"No se pudo actualizar el reporte financiero."),e.tbody instanceof HTMLElement&&(e.tbody.innerHTML='<tr><td colspan="10" class="py-4 text-danger">Error cargando reporte financiero.</td></tr>'),e.mobileList instanceof HTMLElement&&(e.mobileList.innerHTML='<div class="products-mobile-empty text-danger">Error cargando reporte financiero.</div>')}},C=async()=>{const r=(await T(u.options))?.data||{};i.allowAllBranches=!!r?.allow_all_branches,f(e.branch,r?.sucursales||[],"Sucursal",i.allowAllBranches),f(e.account,r?.cuentas||[],"Todas",!1),f(e.method,r?.metodos||[],"Todos",!1),f(e.currency,r?.monedas||[],"Todas",!1),f(e.nature,r?.naturalezas||[],"Todos",!1),w(r?.defaults||{})};e.refresh instanceof HTMLButtonElement&&e.refresh.addEventListener("click",()=>H(1)),e.apply instanceof HTMLButtonElement&&e.apply.addEventListener("click",()=>H(1)),e.preview instanceof HTMLButtonElement&&e.preview.addEventListener("click",()=>l(!1)),e.download instanceof HTMLButtonElement&&e.download.addEventListener("click",()=>l(!0)),e.fullscreen instanceof HTMLButtonElement&&e.fullscreen.addEventListener("click",()=>{const t=!i.fullscreen;if(S(t)){b(t,{applyLocal:!1});return}b(t)}),e.pagination instanceof HTMLElement&&e.pagination.addEventListener("click",t=>{const r=t.target instanceof Element?t.target.closest("[data-page]"):null;if(!(r instanceof HTMLButtonElement))return;const n=Number(r.dataset.page||1);n>0&&H(n)}),e.search instanceof HTMLInputElement&&e.search.addEventListener("input",()=>{window.clearTimeout(i.searchTimer),i.searchTimer=window.setTimeout(()=>H(1),360)}),[e.branch,e.account,e.method,e.currency,e.nature,e.from,e.to].forEach(t=>{(t instanceof HTMLInputElement||t instanceof HTMLSelectElement)&&t.addEventListener("change",()=>H(1))}),window.addEventListener("message",t=>{t.origin===window.location.origin&&t?.data?.type===p&&b(!!t.data.active,{applyLocal:!1})}),b(!1),C().then(()=>H(1)).catch(t=>{j("error",t?.message||"No se pudieron cargar las opciones del reporte financiero.")})},X=(o=document)=>{const a=o.querySelector("#reportes-finanzas-preview");if(!(a instanceof HTMLElement)||a.dataset.previewReady==="1")return;a.dataset.previewReady="1";const c=document.querySelector('meta[name="csrf-token"]')?.getAttribute("content")||"",p=I("#reportes-finanzas-preview-payload")||{},d=a.querySelector(".js-reportes-finanzas-preview-status"),h=a.querySelector(".js-reportes-finanzas-preview-print"),u=a.querySelector(".js-reportes-finanzas-preview-download"),e=String(a.dataset.pdfUrl||"").trim(),i=String(a.dataset.downloadFilename||"reporte-finanzas-360.pdf").trim(),T=String(a.dataset.autoDownload||"0")==="1",f=l=>{d instanceof HTMLElement&&(d.textContent=String(l||""))},w=(l,b)=>{const S=URL.createObjectURL(l),m=document.createElement("a");m.href=S,m.download=b,document.body.appendChild(m),m.click(),m.remove(),window.setTimeout(()=>URL.revokeObjectURL(S),1200)},$=async()=>{if(e==="")throw new Error("No se encontro la ruta de exportacion PDF.");const l=Array.from(a.querySelectorAll(".js-reportes-finanzas-paper"));if(l.length===0)throw new Error("No hay paginas disponibles para exportar.");const b=[];for(let m=0;m<l.length;m+=1){const E=l[m];if(!(E instanceof HTMLElement))continue;f(`Rasterizando pagina ${m+1} de ${l.length}...`);const z=await R(E,{quality:.92,pixelRatio:Math.min(1.6,Math.max(1,Number(window.devicePixelRatio||1))),cacheBust:!1,backgroundColor:"#ffffff",width:Math.max(794,E.scrollWidth||E.clientWidth||794),height:Math.max(1123,E.scrollHeight||E.clientHeight||1123)});typeof z=="string"&&z.startsWith("data:image/jpeg")&&b.push(z)}if(b.length===0)throw new Error("No se pudieron generar las imagenes del reporte.");f("Construyendo archivo PDF...");const S=await fetch(e,{method:"POST",headers:{"Content-Type":"application/json",Accept:"application/pdf,application/json","X-Requested-With":"XMLHttpRequest","X-CSRF-TOKEN":c},body:JSON.stringify({filename:i,pages:b})});if(!S.ok){const m=await S.json().catch(()=>({}));throw new Error(String(m?.message||"No se pudo generar el PDF."))}w(await S.blob(),i),f("PDF generado correctamente.")};A(a,p?.charts||{}),h instanceof HTMLButtonElement&&h.addEventListener("click",()=>window.print()),u instanceof HTMLButtonElement&&u.addEventListener("click",async()=>{try{await $()}catch(l){j("error",l?.message||"No se pudo descargar el PDF."),f("Fallo la exportacion PDF. Puedes imprimir desde el navegador.")}}),T&&window.setTimeout(async()=>{try{await $()}catch{f("Fallo la exportacion PDF. Abriendo impresion del navegador..."),window.setTimeout(()=>window.print(),260)}},280)},N=(o=document)=>{W(o),X(o)};document.readyState==="loading"?document.addEventListener("DOMContentLoaded",()=>N(document),{once:!0}):N(document);export{N as default};
