import{b as se}from"./index-C90wyv3C.js";import{p as oe}from"./scanner-sound-BmZHysXm.js";const i=l=>String(l??"").replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;").replace(/'/g,"&#039;"),N=(l,a=0)=>Number(l||0).toLocaleString("es-VE",{minimumFractionDigits:a,maximumFractionDigits:a}),M=(l,a="-")=>{const d=String(l??"").trim();return d!==""?d:a},z=()=>window.BISAlerts||null,B=(l,a)=>{const d=String(a||"").trim();if(d!==""){if(z()?.toast){z().toast(l,d);return}window.alert(d)}},ie=l=>{const a=document.querySelector(l);if(!(a instanceof HTMLScriptElement))return null;try{return JSON.parse(a.textContent||"{}")}catch{return null}},le=()=>{const l=Number(window.innerWidth||document.documentElement?.clientWidth||0),a=Number(window.innerHeight||document.documentElement?.clientHeight||0),d=Math.min(l||0,a||0),p=window.matchMedia("(pointer: coarse)").matches||window.matchMedia("(hover: none)").matches,u=Number(navigator.maxTouchPoints||navigator.msMaxTouchPoints||0);return(p||u>0)&&d>0&&d<=1024},x=l=>`
    <div class="reportes-ventas-chart-empty">
        <i class="bi bi-bar-chart-line" aria-hidden="true"></i>
        <span>${i(l)}</span>
    </div>
`,ce=(l,a)=>{if(!Array.isArray(l)||l.length===0)return x("Sin datos para el grafico.");const d=480,p=220,u=24,g=d-u*2,v=p-u*2,y=l.map(c=>Number(c?.value||0)),e=Math.max(...y,1),f=l.length>1?g/(l.length-1):g/2,h=l.map((c,E)=>{const H=Number(c?.value||0),w=u+f*E,T=u+v-H/e*v;return{x:w,y:T,label:M(c?.short_label||c?.label,"Dato"),fullLabel:M(c?.value_label,"0,00"),count:Number(c?.count||0)}}),r=h.map((c,E)=>`${E===0?"M":"L"} ${c.x.toFixed(2)} ${c.y.toFixed(2)}`).join(" "),o=`${r} L ${(u+g).toFixed(2)} ${(u+v).toFixed(2)} L ${u.toFixed(2)} ${(u+v).toFixed(2)} Z`;return`
        <div class="reportes-ventas-chart-shell">
            <svg viewBox="0 0 ${d} ${p}" class="reportes-ventas-chart-svg" role="img" aria-label="${i(a)}">
                <defs>
                    <linearGradient id="rv-line-gradient" x1="0%" x2="0%" y1="0%" y2="100%">
                        <stop offset="0%" stop-color="rgba(29, 78, 216, 0.32)"></stop>
                        <stop offset="100%" stop-color="rgba(29, 78, 216, 0.02)"></stop>
                    </linearGradient>
                </defs>
                <path d="${o}" fill="url(#rv-line-gradient)"></path>
                <path d="${r}" fill="none" stroke="#1d4ed8" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"></path>
                ${h.map(c=>`
                    <circle cx="${c.x}" cy="${c.y}" r="5.5" fill="#ffffff" stroke="#1d4ed8" stroke-width="3"></circle>
                `).join("")}
            </svg>
            <div class="reportes-ventas-chart-axis">
                ${h.map(c=>`<span>${i(c.label)}</span>`).join("")}
            </div>
            <div class="reportes-ventas-chart-legend">
                ${h.slice(-3).map(c=>`
                    <span>
                        <strong>${i(c.label)}</strong>
                        <small>${i(c.fullLabel)} | ${N(c.count,0)} ventas</small>
                    </span>
                `).join("")}
            </div>
        </div>
    `},de=(l,a)=>{if(!Array.isArray(l)||l.length===0)return x("Sin datos para el grafico.");const d=Math.max(...l.map(p=>Number(p?.value||0)),1);return`
        <div class="reportes-ventas-bar-chart" role="img" aria-label="${i(a)}">
            ${l.map(p=>{const u=Number(p?.value||0),g=Math.max(10,Math.round(u/d*100));return`
                    <article class="reportes-ventas-bar-row">
                        <div class="reportes-ventas-bar-copy">
                            <strong>${i(p?.label||"Dato")}</strong>
                            <small>${i(p?.value_label||"0,00")} | ${N(p?.count||0,0)} ventas</small>
                        </div>
                        <div class="reportes-ventas-bar-track">
                            <span class="reportes-ventas-bar-fill" style="width:${g}%"></span>
                        </div>
                    </article>
                `}).join("")}
        </div>
    `},ue=(l,a)=>{if(!Array.isArray(l)||l.length===0)return x("Sin datos para el grafico.");const d=l.reduce((v,y)=>v+Number(y?.value||0),0),p=["#1d4ed8","#0f9f6e","#0ea5e9","#f59e0b","#ef4444","#7c3aed"];let u=0;const g=l.map((v,y)=>{const e=d>0?Number(v?.value||0)/d*100:0,f=`${e} ${100-e}`,h=`
            <circle
                cx="60"
                cy="60"
                r="42"
                fill="none"
                stroke="${p[y%p.length]}"
                stroke-width="14"
                stroke-linecap="round"
                stroke-dasharray="${f}"
                stroke-dashoffset="${-u}"
            ></circle>
        `;return u+=e,h});return`
        <div class="reportes-ventas-donut-shell" role="img" aria-label="${i(a)}">
            <svg viewBox="0 0 120 120" class="reportes-ventas-donut-chart">
                ${g.join("")}
                <circle cx="60" cy="60" r="27" fill="#ffffff"></circle>
                <text x="60" y="57" text-anchor="middle" class="reportes-ventas-donut-value">${N(d,0)}</text>
                <text x="60" y="71" text-anchor="middle" class="reportes-ventas-donut-label">%</text>
            </svg>
            <div class="reportes-ventas-donut-legend">
                ${l.map((v,y)=>`
                    <span>
                        <i style="background:${p[y%p.length]}"></i>
                        <strong>${i(v?.label||"Dato")}</strong>
                        <small>${i(v?.value_label||"0%")}</small>
                    </span>
                `).join("")}
            </div>
        </div>
    `},X=(l,a)=>{!(l instanceof Element)&&!(l instanceof Document)||l.querySelectorAll(".js-reportes-chart, .js-reportes-preview-chart").forEach(d=>{if(!(d instanceof HTMLElement))return;const p=String(d.dataset.chart||"").trim(),u=a?.[p],g=Array.isArray(u?.points)?u.points:[];if(p==="daily"){d.innerHTML=ce(g,String(u?.series_label||"Evolucion diaria"));return}if(p==="branches"){d.innerHTML=de(g,String(u?.series_label||"Comparacion por sucursal"));return}if(p==="documents"){d.innerHTML=ue(g,String(u?.series_label||"Mezcla por documento"));return}d.innerHTML=x("Grafico no disponible.")})},pe=(l=document)=>{const a=l.querySelector("#reportes-ventas-app");if(!(a instanceof HTMLElement)||a.dataset.moduleReady==="1")return;a.dataset.moduleReady="1";const d="bis:frame-shell-fullscreen",p="bis:frame-shell-fullscreen-state",u="reportes-ventas-local-fullscreen-open",g="reportes-list-fullscreen-open",v=String(a.dataset.isEmbed||"0")==="1"&&window.parent!==window,y={options:String(a.dataset.optionsUrl||"").trim(),dashboard:String(a.dataset.dashboardUrl||"").trim(),list:String(a.dataset.listUrl||"").trim(),preview:String(a.dataset.previewUrl||"").trim()},e={refresh:a.querySelector(".js-reportes-ventas-refresh"),fullscreen:a.querySelector(".js-reportes-ventas-fullscreen"),preview:a.querySelector(".js-reportes-ventas-preview"),download:a.querySelector(".js-reportes-ventas-download"),apply:a.querySelector(".js-reportes-ventas-apply"),search:a.querySelector(".js-reportes-ventas-search"),searchScanner:a.querySelector(".js-reportes-ventas-search-scanner"),branch:a.querySelector(".js-reportes-ventas-branch"),from:a.querySelector(".js-reportes-ventas-from"),to:a.querySelector(".js-reportes-ventas-to"),document:a.querySelector(".js-reportes-ventas-document"),currency:a.querySelector(".js-reportes-ventas-currency"),listShell:a.querySelector(".js-reportes-ventas-list-shell"),listFullscreen:a.querySelector(".js-reportes-ventas-list-fullscreen"),tbody:a.querySelector(".js-reportes-ventas-tbody"),mobileList:a.querySelector(".js-reportes-ventas-mobile-list"),pagination:a.querySelector(".js-reportes-ventas-pagination"),insights:a.querySelector(".js-reportes-ventas-insights"),rankingProducts:a.querySelector(".js-reportes-ranking-products"),rankingClients:a.querySelector(".js-reportes-ranking-clients"),kpiSales:a.querySelector(".js-reportes-kpi-sales"),kpiTotal:a.querySelector(".js-reportes-kpi-total"),kpiTotalCaption:a.querySelector(".js-reportes-kpi-total-caption"),kpiAverage:a.querySelector(".js-reportes-kpi-average"),kpiAverageCaption:a.querySelector(".js-reportes-kpi-average-caption"),kpiCustomers:a.querySelector(".js-reportes-kpi-customers"),kpiUnits:a.querySelector(".js-reportes-kpi-units"),chartNoteDaily:a.querySelector(".js-reportes-chart-note-daily"),chartNoteBranches:a.querySelector(".js-reportes-chart-note-branches")},f=document.getElementById("reportesVentasScannerModal"),h=f?new bootstrap.Modal(f):null,r={video:f?.querySelector(".js-reportes-scanner-video"),wrap:f?.querySelector(".product-scanner-video-wrap"),status:f?.querySelector(".js-reportes-scanner-status"),camera:f?.querySelector(".js-reportes-scanner-camera"),start:f?.querySelector(".js-reportes-scanner-start"),stop:f?.querySelector(".js-reportes-scanner-stop"),file:f?.querySelector(".js-reportes-scanner-file"),active:!1,stream:null,detector:null,timer:null,targetInput:null},o={fullscreen:!1,listFullscreen:!1,dashboard:null,allowAllBranches:!1,filters:{sucursal_id:"",fecha_desde:"",fecha_hasta:"",tipo_documento:"",moneda:"",q:""},pagination:{current_page:1,last_page:1,total:0},searchTimer:null},c=async(t,n={})=>{const s=new URL(t,window.location.href);Object.entries(n).forEach(([S,$])=>{const O=String($??"").trim();if(O===""){s.searchParams.delete(S);return}s.searchParams.set(S,O)});const m=await fetch(s.toString(),{headers:{Accept:"application/json","X-Requested-With":"XMLHttpRequest"}}),L=await m.json().catch(()=>({}));if(!m.ok||L?.ok===!1)throw new Error(String(L?.message||"No se pudo completar la consulta."));return L},E=()=>{if(!(e.fullscreen instanceof HTMLButtonElement))return;const t=e.fullscreen.querySelector("i");e.fullscreen.classList.toggle("is-active",o.fullscreen),e.fullscreen.setAttribute("aria-pressed",o.fullscreen?"true":"false"),e.fullscreen.setAttribute("title",o.fullscreen?"Salir de pantalla completa":"Pantalla completa"),e.fullscreen.setAttribute("aria-label",o.fullscreen?"Salir de pantalla completa":"Pantalla completa"),t instanceof HTMLElement&&(t.className=o.fullscreen?"bi bi-fullscreen-exit":"bi bi-arrows-fullscreen")},H=()=>{document.documentElement.classList.toggle(u,o.fullscreen),document.body.classList.toggle(u,o.fullscreen),a.classList.toggle("is-view-fullscreen",o.fullscreen)},w=(t,{applyLocal:n=!v}={})=>{o.fullscreen=!!t,E(),n&&H()},T=t=>{if(o.listFullscreen=!!t,e.listShell instanceof HTMLElement&&e.listShell.classList.toggle("is-list-fullscreen",o.listFullscreen),document.documentElement.classList.toggle(g,o.listFullscreen),document.body.classList.toggle(g,o.listFullscreen),e.listFullscreen instanceof HTMLButtonElement){const n=e.listFullscreen.querySelector("i");e.listFullscreen.classList.toggle("is-active",o.listFullscreen),e.listFullscreen.setAttribute("aria-pressed",o.listFullscreen?"true":"false"),e.listFullscreen.setAttribute("title",o.listFullscreen?"Contraer listado":"Expandir listado"),e.listFullscreen.setAttribute("aria-label",o.listFullscreen?"Contraer listado":"Expandir listado"),n instanceof HTMLElement&&(n.className=o.listFullscreen?"bi bi-fullscreen-exit":"bi bi-arrows-fullscreen")}},_=t=>{if(!v)return!1;try{return window.parent.postMessage({type:d,active:!!t},window.location.origin),!0}catch{return!1}},b=(t,n="info")=>{r.status instanceof HTMLElement&&(r.status.textContent=String(t||""),r.status.classList.remove("is-error","is-success"),n==="error"&&r.status.classList.add("is-error"),n==="success"&&r.status.classList.add("is-success"))},j=()=>{r.active=!1,r.wrap instanceof HTMLElement&&r.wrap.classList.remove("is-scanning"),r.timer&&(window.clearTimeout(r.timer),r.timer=null),r.stream&&(r.stream.getTracks().forEach(t=>t.stop()),r.stream=null),r.video instanceof HTMLVideoElement&&(r.video.pause(),r.video.srcObject=null)},q=()=>{if(!("BarcodeDetector"in window)){r.detector=null;return}try{r.detector=new window.BarcodeDetector({formats:["qr_code","code_128","code_39","ean_13","ean_8","upc_a","upc_e","itf","data_matrix","pdf417"]})}catch{r.detector=new window.BarcodeDetector}},J=async()=>{if(!(r.camera instanceof HTMLSelectElement)||!navigator.mediaDevices?.enumerateDevices)return;const n=(await navigator.mediaDevices.enumerateDevices()).filter(s=>s.kind==="videoinput");if(!n.length){r.camera.innerHTML='<option value="">Sin camaras disponibles</option>';return}r.camera.innerHTML=n.map((s,m)=>`
            <option value="${i(s.deviceId)}">${i(s.label||`Camara ${m+1}`)}</option>
        `).join("")},D=t=>{const n=String(t||"").trim();n&&(oe(),r.targetInput instanceof HTMLInputElement&&(r.targetInput.value=n,r.targetInput.dispatchEvent(new Event("input",{bubbles:!0})),r.targetInput.dispatchEvent(new Event("change",{bubbles:!0}))),b(`Codigo detectado: ${n}`,"success"),j(),h?.hide())},I=async()=>{if(!(!r.active||!r.detector||!(r.video instanceof HTMLVideoElement))){try{const t=await r.detector.detect(r.video);if(Array.isArray(t)&&t.length>0){const n=String(t[0]?.rawValue||"").trim();if(n!==""){D(n);return}}}catch{}r.timer=window.setTimeout(I,260)}},F=async()=>{if(!(r.video instanceof HTMLVideoElement)||!navigator.mediaDevices?.getUserMedia){b("Tu navegador no permite usar la camara desde esta vista.","error");return}j(),q();try{const t=String(r.camera?.value||"").trim(),n=t?{video:{deviceId:{exact:t}},audio:!1}:{video:{facingMode:"environment"},audio:!1},s=await navigator.mediaDevices.getUserMedia(n);r.stream=s,r.video.srcObject=s,await r.video.play(),r.active=!0,r.wrap instanceof HTMLElement&&r.wrap.classList.add("is-scanning"),b("Escaneando... apunta la camara al codigo del documento."),I()}catch{b("No se pudo iniciar la camara para escanear.","error")}},G=async t=>{if(!("BarcodeDetector"in window)){b("Tu navegador no admite escaneo desde imagen.","error");return}if(q(),!r.detector){b("No se pudo preparar el detector de codigos.","error");return}try{const n=await createImageBitmap(t),s=await r.detector.detect(n);if(n.close?.(),!Array.isArray(s)||s.length===0){b("No se detecto ningun codigo en la imagen seleccionada.","error");return}const m=String(s[0]?.rawValue||"").trim();if(m===""){b("No se detecto ningun codigo valido en la imagen.","error");return}D(m)}catch{b("No se pudo procesar la imagen seleccionada.","error")}},A=()=>{const t=le();a.classList.toggle("is-search-scanner-enabled",t),e.searchScanner instanceof HTMLButtonElement&&(e.searchScanner.disabled=!t,e.searchScanner.setAttribute("aria-hidden",t?"false":"true"))},P=(t,n,s,m=!1)=>{if(!(t instanceof HTMLSelectElement))return;const L=[];m?L.push('<option value="all">Todas</option>'):L.push(`<option value="">${i(s)}</option>`),L.push(n.map(S=>`
            <option value="${i(S.value??S.id)}">${i(S.label??S.nombre??S.value??"")}</option>
        `).join("")),t.innerHTML=L.join("")},R=()=>{o.filters={sucursal_id:String(e.branch?.value||"").trim(),fecha_desde:String(e.from?.value||"").trim(),fecha_hasta:String(e.to?.value||"").trim(),tipo_documento:String(e.document?.value||"").trim(),moneda:String(e.currency?.value||"").trim(),q:String(e.search?.value||"").trim()}},K=t=>{e.branch instanceof HTMLSelectElement&&(e.branch.value=String(t?.sucursal_id??"")),e.from instanceof HTMLInputElement&&(e.from.value=String(t?.fecha_desde??"")),e.to instanceof HTMLInputElement&&(e.to.value=String(t?.fecha_hasta??"")),e.document instanceof HTMLSelectElement&&(e.document.value=String(t?.tipo_documento??"")),e.currency instanceof HTMLSelectElement&&(e.currency.value=String(t?.moneda??"")),e.search instanceof HTMLInputElement&&(e.search.value=String(t?.q??"")),R()},C=(t={})=>(R(),{sucursal_id:o.filters.sucursal_id,fecha_desde:o.filters.fecha_desde,fecha_hasta:o.filters.fecha_hasta,tipo_documento:o.filters.tipo_documento,moneda:o.filters.moneda,q:o.filters.q,page:t.page??o.pagination.current_page??1,per_page:t.per_page??25,...t}),Q=(t=!1)=>{const n=new URL(y.preview,window.location.href),s=C({});return Object.entries(s).forEach(([m,L])=>{const S=String(L??"").trim();S!==""&&m!=="page"&&m!=="per_page"&&n.searchParams.set(m,S)}),t&&n.searchParams.set("download","1"),n.toString()},U=(t=!1)=>{const n=Q(t);window.open(n,"_blank","noopener")||(window.location.href=n)},Z=t=>{e.kpiSales instanceof HTMLElement&&(e.kpiSales.textContent=M(t?.sales_count_label,"0")),e.kpiTotal instanceof HTMLElement&&(e.kpiTotal.textContent=M(t?.comparable_total_label,"0,00")),e.kpiTotalCaption instanceof HTMLElement&&(e.kpiTotalCaption.textContent=M(t?.comparable_caption,"Monto comparable")),e.kpiAverage instanceof HTMLElement&&(e.kpiAverage.textContent=M(t?.average_ticket_label,"0,00")),e.kpiAverageCaption instanceof HTMLElement&&(e.kpiAverageCaption.textContent=M(t?.average_ticket_caption,"Promedio del periodo")),e.kpiCustomers instanceof HTMLElement&&(e.kpiCustomers.textContent=M(t?.customers_count_label,"0")),e.kpiUnits instanceof HTMLElement&&(e.kpiUnits.textContent=M(t?.units_sold_label,"0,00"))},Y=t=>{if(e.insights instanceof HTMLElement){if(!Array.isArray(t)||t.length===0){e.insights.innerHTML=`
                <article class="reportes-ventas-insight-card">
                    <small>Insight</small>
                    <strong>Sin hallazgos aun</strong>
                    <p class="mb-0">Ajusta el rango para generar una lectura ejecutiva del periodo.</p>
                </article>
            `;return}e.insights.innerHTML=t.map(n=>`
            <article class="reportes-ventas-insight-card">
                <small>${i(n?.title||"Insight")}</small>
                <strong>${i(n?.title||"Lectura")}</strong>
                <p class="mb-0">${i(n?.body||"")}</p>
            </article>
        `).join("")}},V=(t,n,s)=>{if(t instanceof HTMLElement){if(!Array.isArray(n)||n.length===0){t.innerHTML=`<div class="reportes-ventas-ranking-empty">${i(s)}</div>`;return}t.innerHTML=n.map((m,L)=>`
            <article class="reportes-ventas-ranking-item">
                <div class="reportes-ventas-ranking-index">${L+1}</div>
                <div class="reportes-ventas-ranking-copy">
                    <strong>${i(m?.label||"Dato")}</strong>
                    <small>${i(m?.support_label||"")}</small>
                </div>
                <span class="reportes-ventas-ranking-metric">${i(m?.metric_label||"0,00")}</span>
            </article>
        `).join("")}},ee=t=>{if(!(e.pagination instanceof HTMLElement))return;const n=Number(t?.current_page||1),s=Number(t?.last_page||1);if(o.pagination.current_page=n,o.pagination.last_page=s,o.pagination.total=Number(t?.total||0),s<=1){e.pagination.innerHTML="";return}const m=Math.max(1,n-2),L=Math.min(s,n+2),S=[];for(let $=m;$<=L;$+=1)S.push(`
                <button type="button" class="master-page-btn ${$===n?"is-active":""}" data-page="${$}">
                    ${$}
                </button>
            `);e.pagination.innerHTML=`
            <button type="button" class="master-page-btn" data-page="${Math.max(1,n-1)}" ${n<=1?"disabled":""} aria-label="Pagina anterior">
                <i class="bi bi-chevron-left" aria-hidden="true"></i>
            </button>
            ${S.join("")}
            <button type="button" class="master-page-btn" data-page="${Math.min(s,n+1)}" ${n>=s?"disabled":""} aria-label="Pagina siguiente">
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </button>
            <span class="master-page-info">Pagina ${n} de ${s}</span>
        `},te=(t,n)=>{e.tbody instanceof HTMLElement&&(!Array.isArray(t)||t.length===0?e.tbody.innerHTML='<tr><td colspan="9" class="py-4 text-muted">No hay ventas emitidas para los filtros actuales.</td></tr>':e.tbody.innerHTML=t.map(s=>`
                    <tr>
                        <td>
                            <div class="reportes-ventas-table-main">
                                <strong>${i(s?.documento_numero||"Sin numero")}</strong>
                                <small>${i(s?.tipo_documento_label||"Documento")}</small>
                            </div>
                        </td>
                        <td>${i(s?.fecha_label||"-")}</td>
                        <td class="reportes-ventas-table-identity">${i(s?.cliente_label||"Consumidor final")}</td>
                        <td>${i(s?.sucursal_label||"-")}</td>
                        <td>${i(s?.tipo_documento_label||"Documento")}</td>
                        <td><span class="reportes-ventas-currency-chip">${i(s?.moneda||"VES")}</span></td>
                        <td>${i(s?.total_nativo_label||"0,00")}</td>
                        <td>
                            <div class="reportes-ventas-table-main">
                                <strong>${i(s?.total_comparable_label||"0,00")}</strong>
                                <small>${i(s?.total_comparable_caption||"Monto comparable")}</small>
                            </div>
                        </td>
                        <td class="text-end">
                            <button
                                type="button"
                                class="btn btn-sm master-action-btn master-action-btn-view js-reportes-row-preview"
                                data-url="${i(s?.print_a4_url||"#")}"
                                title="Ver comprobante A4"
                                aria-label="Ver comprobante A4"
                            >
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </td>
                    </tr>
                `).join("")),e.mobileList instanceof HTMLElement&&(!Array.isArray(t)||t.length===0?e.mobileList.innerHTML='<div class="products-mobile-empty">No hay ventas emitidas para los filtros actuales.</div>':e.mobileList.innerHTML=t.map(s=>`
                    <article class="products-mobile-card reportes-ventas-mobile-card">
                        <div class="products-mobile-card-head">
                            <div class="products-mobile-card-head-main">
                                <span class="products-mobile-chip">${i(s?.tipo_documento_label||"Documento")}</span>
                                <span class="master-code-chip">${i(s?.moneda||"VES")}</span>
                            </div>
                            <button
                                type="button"
                                class="btn btn-sm master-action-btn master-action-btn-view js-reportes-row-preview"
                                data-url="${i(s?.print_a4_url||"#")}"
                                title="Ver comprobante A4"
                                aria-label="Ver comprobante A4"
                            >
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="products-mobile-main reportes-ventas-mobile-main">
                            <div class="products-mobile-main-copy">
                                <strong class="products-mobile-title">${i(s?.documento_numero||"Sin numero")}</strong>
                                <p class="products-mobile-subtitle mb-1">${i(s?.cliente_label||"Consumidor final")}</p>
                                <div class="reportes-ventas-mobile-meta">
                                    <span>${i(s?.fecha_label||"-")}</span>
                                    <span>${i(s?.sucursal_label||"-")}</span>
                                </div>
                            </div>
                        </div>
                        <div class="reportes-ventas-mobile-totals">
                            <div>
                                <small>Total nativo</small>
                                <strong>${i(s?.total_nativo_label||"0,00")}</strong>
                            </div>
                            <div>
                                <small>${i(n?.summary?.comparable_caption||"Total comparable")}</small>
                                <strong>${i(s?.total_comparable_label||"0,00")}</strong>
                            </div>
                        </div>
                    </article>
                `).join(""))},ae=async()=>{const t=await c(y.dashboard,C({}));o.dashboard=t?.data||{},Z(o.dashboard?.summary||{}),Y(o.dashboard?.insights||[]),V(e.rankingProducts,o.dashboard?.rankings?.products?.items||[],"Sin productos destacados en el periodo."),V(e.rankingClients,o.dashboard?.rankings?.clients?.items||[],"Sin clientes destacados en el periodo."),X(a,o.dashboard?.charts||{}),e.chartNoteDaily instanceof HTMLElement&&(e.chartNoteDaily.textContent=M(o.dashboard?.charts?.daily?.series_label,"Monto")),e.chartNoteBranches instanceof HTMLElement&&(e.chartNoteBranches.textContent=M(o.dashboard?.charts?.branches?.series_label,"Top sucursales"))},ne=async(t=1)=>{const n=await c(y.list,C({page:t}));te(n?.rows||[],o.dashboard||{}),ee(n?.meta||{})},k=async(t=1)=>{try{e.tbody instanceof HTMLElement&&(e.tbody.innerHTML='<tr><td colspan="9" class="py-4 text-muted">Actualizando reporte de ventas...</td></tr>'),e.mobileList instanceof HTMLElement&&(e.mobileList.innerHTML='<div class="products-mobile-empty">Actualizando reporte de ventas...</div>'),await Promise.all([ae(),ne(t)])}catch(n){B("error",n?.message||"No se pudo actualizar el reporte de ventas."),e.tbody instanceof HTMLElement&&(e.tbody.innerHTML='<tr><td colspan="9" class="py-4 text-danger">Error cargando reporte de ventas.</td></tr>'),e.mobileList instanceof HTMLElement&&(e.mobileList.innerHTML='<div class="products-mobile-empty text-danger">Error cargando reporte de ventas.</div>')}},re=async()=>{const n=(await c(y.options))?.data||{};o.allowAllBranches=!!n?.allow_all_branches,P(e.branch,n?.sucursales||[],"Sucursal",o.allowAllBranches),P(e.document,n?.tipos_documento||[],"Todos",!1),P(e.currency,n?.monedas||[],"Todas",!1),K(n?.defaults||{})};a.addEventListener("click",t=>{const n=t.target instanceof Element?t.target.closest(".js-reportes-row-preview"):null;if(!(n instanceof HTMLButtonElement))return;const s=String(n.dataset.url||"").trim();s!==""&&window.open(s,"_blank","noopener")}),e.refresh instanceof HTMLButtonElement&&e.refresh.addEventListener("click",()=>k(1)),e.apply instanceof HTMLButtonElement&&e.apply.addEventListener("click",()=>k(1)),e.preview instanceof HTMLButtonElement&&e.preview.addEventListener("click",()=>U(!1)),e.download instanceof HTMLButtonElement&&e.download.addEventListener("click",()=>U(!0)),e.fullscreen instanceof HTMLButtonElement&&e.fullscreen.addEventListener("click",()=>{const t=!o.fullscreen;if(_(t)){w(t,{applyLocal:!1});return}w(t)}),e.listFullscreen instanceof HTMLButtonElement&&e.listFullscreen.addEventListener("click",()=>T(!o.listFullscreen)),e.pagination instanceof HTMLElement&&e.pagination.addEventListener("click",t=>{const n=t.target instanceof Element?t.target.closest("[data-page]"):null;if(!(n instanceof HTMLButtonElement))return;const s=Number(n.dataset.page||1);s>0&&k(s)}),e.search instanceof HTMLInputElement&&e.search.addEventListener("input",()=>{window.clearTimeout(o.searchTimer),o.searchTimer=window.setTimeout(()=>k(1),360)}),[e.branch,e.from,e.to,e.document,e.currency].forEach(t=>{(t instanceof HTMLInputElement||t instanceof HTMLSelectElement)&&t.addEventListener("change",()=>k(1))}),e.searchScanner instanceof HTMLButtonElement&&e.searchScanner.addEventListener("click",()=>{h&&(r.targetInput=e.search instanceof HTMLInputElement?e.search:null,h.show())}),window.addEventListener("message",t=>{t.origin===window.location.origin&&t?.data?.type===p&&w(!!t.data.active,{applyLocal:!1})}),window.addEventListener("keydown",t=>{t.key==="Escape"&&o.listFullscreen&&T(!1)}),f instanceof HTMLElement&&(f.addEventListener("shown.bs.modal",async()=>{b("Preparando lector..."),await J(),q(),await F()}),f.addEventListener("hidden.bs.modal",()=>{j(),b("Preparando lector..."),r.file instanceof HTMLInputElement&&(r.file.value="")})),r.start instanceof HTMLButtonElement&&r.start.addEventListener("click",()=>{F()}),r.stop instanceof HTMLButtonElement&&r.stop.addEventListener("click",()=>{j(),b("Escaneo detenido.")}),r.camera instanceof HTMLSelectElement&&r.camera.addEventListener("change",()=>{r.active&&F()}),r.file instanceof HTMLInputElement&&r.file.addEventListener("change",async()=>{const t=r.file?.files?.[0];t&&(await G(t),r.file.value="")}),window.addEventListener("resize",A),window.addEventListener("orientationchange",A),A(),E(),T(!1),re().then(()=>k(1)).catch(t=>{B("error",t?.message||"No se pudieron cargar las opciones del reporte.")})},me=(l=document)=>{const a=l.querySelector("#reportes-ventas-preview");if(!(a instanceof HTMLElement)||a.dataset.previewReady==="1")return;a.dataset.previewReady="1";const d=document.querySelector('meta[name="csrf-token"]')?.getAttribute("content")||"",p=ie("#reportes-ventas-preview-payload")||{},u=a.querySelector(".js-reportes-preview-status"),g=a.querySelector(".js-reportes-preview-print"),v=a.querySelector(".js-reportes-preview-download"),y=String(a.dataset.pdfUrl||"").trim(),e=String(a.dataset.downloadFilename||"reporte-ventas-360.pdf").trim(),f=String(a.dataset.autoDownload||"0")==="1",h=c=>{u instanceof HTMLElement&&(u.textContent=String(c||""))},r=(c,E)=>{const H=URL.createObjectURL(c),w=document.createElement("a");w.href=H,w.download=E,document.body.appendChild(w),w.click(),w.remove(),window.setTimeout(()=>URL.revokeObjectURL(H),1200)},o=async()=>{if(y==="")throw new Error("No se encontro la ruta de exportacion PDF.");const c=Array.from(a.querySelectorAll(".js-reportes-ventas-paper"));if(c.length===0)throw new Error("No hay paginas disponibles para exportar.");h("Preparando paginas del PDF...");const E=[];for(let T=0;T<c.length;T+=1){const _=c[T];if(!(_ instanceof HTMLElement))continue;h(`Rasterizando pagina ${T+1} de ${c.length}...`);const b=await se(_,{quality:.92,pixelRatio:Math.min(1.6,Math.max(1,Number(window.devicePixelRatio||1))),cacheBust:!1,backgroundColor:"#ffffff",width:Math.max(794,_.scrollWidth||_.clientWidth||794),height:Math.max(1123,_.scrollHeight||_.clientHeight||1123)});typeof b=="string"&&b.startsWith("data:image/jpeg")&&E.push(b)}if(E.length===0)throw new Error("No se pudieron generar las imagenes del reporte.");h("Construyendo archivo PDF...");const H=await fetch(y,{method:"POST",headers:{"Content-Type":"application/json",Accept:"application/pdf,application/json","X-Requested-With":"XMLHttpRequest","X-CSRF-TOKEN":d},body:JSON.stringify({filename:e,pages:E})});if(!H.ok){const T=await H.json().catch(()=>({}));throw new Error(String(T?.message||"No se pudo generar el PDF."))}const w=await H.blob();r(w,e),h("PDF generado correctamente.")};X(a,p?.charts||{}),g instanceof HTMLButtonElement&&g.addEventListener("click",()=>{window.print()}),v instanceof HTMLButtonElement&&v.addEventListener("click",async()=>{try{await o()}catch(c){B("error",c?.message||"No se pudo descargar el PDF."),h("Fallo la exportacion PDF. Puedes imprimir desde el navegador.")}}),f&&window.setTimeout(async()=>{try{await o()}catch{h("Fallo la exportacion PDF. Abriendo impresion del navegador..."),window.setTimeout(()=>window.print(),260)}},280)},W=(l=document)=>{pe(l),me(l)};document.readyState==="loading"?document.addEventListener("DOMContentLoaded",()=>W(document),{once:!0}):W(document);export{W as default};
