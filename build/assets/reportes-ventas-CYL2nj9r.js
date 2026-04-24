import{b as ne}from"./index-C90wyv3C.js";import{p as re}from"./scanner-sound-BmZHysXm.js";const o=i=>String(i??"").replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;").replace(/'/g,"&#039;"),C=(i,a=0)=>Number(i||0).toLocaleString("es-VE",{minimumFractionDigits:a,maximumFractionDigits:a}),T=(i,a="-")=>{const d=String(i??"").trim();return d!==""?d:a},V=()=>window.BISAlerts||null,N=(i,a)=>{const d=String(a||"").trim();if(d!==""){if(V()?.toast){V().toast(i,d);return}window.alert(d)}},se=i=>{const a=document.querySelector(i);if(!(a instanceof HTMLScriptElement))return null;try{return JSON.parse(a.textContent||"{}")}catch{return null}},oe=()=>{const i=Number(window.innerWidth||document.documentElement?.clientWidth||0),a=Number(window.innerHeight||document.documentElement?.clientHeight||0),d=Math.min(i||0,a||0),p=window.matchMedia("(pointer: coarse)").matches||window.matchMedia("(hover: none)").matches,u=Number(navigator.maxTouchPoints||navigator.msMaxTouchPoints||0);return(p||u>0)&&d>0&&d<=1024},j=i=>`
    <div class="reportes-ventas-chart-empty">
        <i class="bi bi-bar-chart-line" aria-hidden="true"></i>
        <span>${o(i)}</span>
    </div>
`,ie=(i,a)=>{if(!Array.isArray(i)||i.length===0)return j("Sin datos para el grafico.");const d=480,p=220,u=24,h=d-u*2,g=p-u*2,e=i.map(c=>Number(c?.value||0)),m=Math.max(...e,1),M=i.length>1?h/(i.length-1):h/2,n=i.map((c,L)=>{const w=Number(c?.value||0),S=u+M*L,f=u+g-w/m*g;return{x:S,y:f,label:T(c?.short_label||c?.label,"Dato"),fullLabel:T(c?.value_label,"0,00"),count:Number(c?.count||0)}}),l=n.map((c,L)=>`${L===0?"M":"L"} ${c.x.toFixed(2)} ${c.y.toFixed(2)}`).join(" "),_=`${l} L ${(u+h).toFixed(2)} ${(u+g).toFixed(2)} L ${u.toFixed(2)} ${(u+g).toFixed(2)} Z`;return`
        <div class="reportes-ventas-chart-shell">
            <svg viewBox="0 0 ${d} ${p}" class="reportes-ventas-chart-svg" role="img" aria-label="${o(a)}">
                <defs>
                    <linearGradient id="rv-line-gradient" x1="0%" x2="0%" y1="0%" y2="100%">
                        <stop offset="0%" stop-color="rgba(29, 78, 216, 0.32)"></stop>
                        <stop offset="100%" stop-color="rgba(29, 78, 216, 0.02)"></stop>
                    </linearGradient>
                </defs>
                <path d="${_}" fill="url(#rv-line-gradient)"></path>
                <path d="${l}" fill="none" stroke="#1d4ed8" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"></path>
                ${n.map(c=>`
                    <circle cx="${c.x}" cy="${c.y}" r="5.5" fill="#ffffff" stroke="#1d4ed8" stroke-width="3"></circle>
                `).join("")}
            </svg>
            <div class="reportes-ventas-chart-axis">
                ${n.map(c=>`<span>${o(c.label)}</span>`).join("")}
            </div>
            <div class="reportes-ventas-chart-legend">
                ${n.slice(-3).map(c=>`
                    <span>
                        <strong>${o(c.label)}</strong>
                        <small>${o(c.fullLabel)} | ${C(c.count,0)} ventas</small>
                    </span>
                `).join("")}
            </div>
        </div>
    `},le=(i,a)=>{if(!Array.isArray(i)||i.length===0)return j("Sin datos para el grafico.");const d=Math.max(...i.map(p=>Number(p?.value||0)),1);return`
        <div class="reportes-ventas-bar-chart" role="img" aria-label="${o(a)}">
            ${i.map(p=>{const u=Number(p?.value||0),h=Math.max(10,Math.round(u/d*100));return`
                    <article class="reportes-ventas-bar-row">
                        <div class="reportes-ventas-bar-copy">
                            <strong>${o(p?.label||"Dato")}</strong>
                            <small>${o(p?.value_label||"0,00")} | ${C(p?.count||0,0)} ventas</small>
                        </div>
                        <div class="reportes-ventas-bar-track">
                            <span class="reportes-ventas-bar-fill" style="width:${h}%"></span>
                        </div>
                    </article>
                `}).join("")}
        </div>
    `},ce=(i,a)=>{if(!Array.isArray(i)||i.length===0)return j("Sin datos para el grafico.");const d=i.reduce((g,e)=>g+Number(e?.value||0),0),p=["#1d4ed8","#0f9f6e","#0ea5e9","#f59e0b","#ef4444","#7c3aed"];let u=0;const h=i.map((g,e)=>{const m=d>0?Number(g?.value||0)/d*100:0,M=`${m} ${100-m}`,n=`
            <circle
                cx="60"
                cy="60"
                r="42"
                fill="none"
                stroke="${p[e%p.length]}"
                stroke-width="14"
                stroke-linecap="round"
                stroke-dasharray="${M}"
                stroke-dashoffset="${-u}"
            ></circle>
        `;return u+=m,n});return`
        <div class="reportes-ventas-donut-shell" role="img" aria-label="${o(a)}">
            <svg viewBox="0 0 120 120" class="reportes-ventas-donut-chart">
                ${h.join("")}
                <circle cx="60" cy="60" r="27" fill="#ffffff"></circle>
                <text x="60" y="57" text-anchor="middle" class="reportes-ventas-donut-value">${C(d,0)}</text>
                <text x="60" y="71" text-anchor="middle" class="reportes-ventas-donut-label">%</text>
            </svg>
            <div class="reportes-ventas-donut-legend">
                ${i.map((g,e)=>`
                    <span>
                        <i style="background:${p[e%p.length]}"></i>
                        <strong>${o(g?.label||"Dato")}</strong>
                        <small>${o(g?.value_label||"0%")}</small>
                    </span>
                `).join("")}
            </div>
        </div>
    `},z=(i,a)=>{!(i instanceof Element)&&!(i instanceof Document)||i.querySelectorAll(".js-reportes-chart, .js-reportes-preview-chart").forEach(d=>{if(!(d instanceof HTMLElement))return;const p=String(d.dataset.chart||"").trim(),u=a?.[p],h=Array.isArray(u?.points)?u.points:[];if(p==="daily"){d.innerHTML=ie(h,String(u?.series_label||"Evolucion diaria"));return}if(p==="branches"){d.innerHTML=le(h,String(u?.series_label||"Comparacion por sucursal"));return}if(p==="documents"){d.innerHTML=ce(h,String(u?.series_label||"Mezcla por documento"));return}d.innerHTML=j("Grafico no disponible.")})},de=(i=document)=>{const a=i.querySelector("#reportes-ventas-app");if(!(a instanceof HTMLElement)||a.dataset.moduleReady==="1")return;a.dataset.moduleReady="1";const d="bis:frame-shell-fullscreen",p="bis:frame-shell-fullscreen-state",u="reportes-ventas-local-fullscreen-open",h=String(a.dataset.isEmbed||"0")==="1"&&window.parent!==window,g={options:String(a.dataset.optionsUrl||"").trim(),dashboard:String(a.dataset.dashboardUrl||"").trim(),list:String(a.dataset.listUrl||"").trim(),preview:String(a.dataset.previewUrl||"").trim()},e={refresh:a.querySelector(".js-reportes-ventas-refresh"),fullscreen:a.querySelector(".js-reportes-ventas-fullscreen"),preview:a.querySelector(".js-reportes-ventas-preview"),download:a.querySelector(".js-reportes-ventas-download"),apply:a.querySelector(".js-reportes-ventas-apply"),search:a.querySelector(".js-reportes-ventas-search"),searchScanner:a.querySelector(".js-reportes-ventas-search-scanner"),branch:a.querySelector(".js-reportes-ventas-branch"),from:a.querySelector(".js-reportes-ventas-from"),to:a.querySelector(".js-reportes-ventas-to"),document:a.querySelector(".js-reportes-ventas-document"),currency:a.querySelector(".js-reportes-ventas-currency"),tbody:a.querySelector(".js-reportes-ventas-tbody"),mobileList:a.querySelector(".js-reportes-ventas-mobile-list"),pagination:a.querySelector(".js-reportes-ventas-pagination"),insights:a.querySelector(".js-reportes-ventas-insights"),rankingProducts:a.querySelector(".js-reportes-ranking-products"),rankingClients:a.querySelector(".js-reportes-ranking-clients"),kpiSales:a.querySelector(".js-reportes-kpi-sales"),kpiTotal:a.querySelector(".js-reportes-kpi-total"),kpiTotalCaption:a.querySelector(".js-reportes-kpi-total-caption"),kpiAverage:a.querySelector(".js-reportes-kpi-average"),kpiAverageCaption:a.querySelector(".js-reportes-kpi-average-caption"),kpiCustomers:a.querySelector(".js-reportes-kpi-customers"),kpiUnits:a.querySelector(".js-reportes-kpi-units"),chartNoteDaily:a.querySelector(".js-reportes-chart-note-daily"),chartNoteBranches:a.querySelector(".js-reportes-chart-note-branches")},m=document.getElementById("reportesVentasScannerModal"),M=m?new bootstrap.Modal(m):null,n={video:m?.querySelector(".js-reportes-scanner-video"),wrap:m?.querySelector(".product-scanner-video-wrap"),status:m?.querySelector(".js-reportes-scanner-status"),camera:m?.querySelector(".js-reportes-scanner-camera"),start:m?.querySelector(".js-reportes-scanner-start"),stop:m?.querySelector(".js-reportes-scanner-stop"),file:m?.querySelector(".js-reportes-scanner-file"),active:!1,stream:null,detector:null,timer:null,targetInput:null},l={fullscreen:!1,dashboard:null,allowAllBranches:!1,filters:{sucursal_id:"",fecha_desde:"",fecha_hasta:"",tipo_documento:"",moneda:"",q:""},pagination:{current_page:1,last_page:1,total:0},searchTimer:null},_=async(t,r={})=>{const s=new URL(t,window.location.href);Object.entries(r).forEach(([y,$])=>{const U=String($??"").trim();if(U===""){s.searchParams.delete(y);return}s.searchParams.set(y,U)});const v=await fetch(s.toString(),{headers:{Accept:"application/json","X-Requested-With":"XMLHttpRequest"}}),b=await v.json().catch(()=>({}));if(!v.ok||b?.ok===!1)throw new Error(String(b?.message||"No se pudo completar la consulta."));return b},c=()=>{if(!(e.fullscreen instanceof HTMLButtonElement))return;const t=e.fullscreen.querySelector("i");e.fullscreen.classList.toggle("is-active",l.fullscreen),e.fullscreen.setAttribute("aria-pressed",l.fullscreen?"true":"false"),e.fullscreen.setAttribute("title",l.fullscreen?"Salir de pantalla completa":"Pantalla completa"),e.fullscreen.setAttribute("aria-label",l.fullscreen?"Salir de pantalla completa":"Pantalla completa"),t instanceof HTMLElement&&(t.className=l.fullscreen?"bi bi-fullscreen-exit":"bi bi-arrows-fullscreen")},L=()=>{document.documentElement.classList.toggle(u,l.fullscreen),document.body.classList.toggle(u,l.fullscreen),a.classList.toggle("is-view-fullscreen",l.fullscreen)},w=(t,{applyLocal:r=!h}={})=>{l.fullscreen=!!t,c(),r&&L()},S=t=>{if(!h)return!1;try{return window.parent.postMessage({type:d,active:!!t},window.location.origin),!0}catch{return!1}},f=(t,r="info")=>{n.status instanceof HTMLElement&&(n.status.textContent=String(t||""),n.status.classList.remove("is-error","is-success"),r==="error"&&n.status.classList.add("is-error"),r==="success"&&n.status.classList.add("is-success"))},E=()=>{n.active=!1,n.wrap instanceof HTMLElement&&n.wrap.classList.remove("is-scanning"),n.timer&&(window.clearTimeout(n.timer),n.timer=null),n.stream&&(n.stream.getTracks().forEach(t=>t.stop()),n.stream=null),n.video instanceof HTMLVideoElement&&(n.video.pause(),n.video.srcObject=null)},H=()=>{if(!("BarcodeDetector"in window)){n.detector=null;return}try{n.detector=new window.BarcodeDetector({formats:["qr_code","code_128","code_39","ean_13","ean_8","upc_a","upc_e","itf","data_matrix","pdf417"]})}catch{n.detector=new window.BarcodeDetector}},W=async()=>{if(!(n.camera instanceof HTMLSelectElement)||!navigator.mediaDevices?.enumerateDevices)return;const r=(await navigator.mediaDevices.enumerateDevices()).filter(s=>s.kind==="videoinput");if(!r.length){n.camera.innerHTML='<option value="">Sin camaras disponibles</option>';return}n.camera.innerHTML=r.map((s,v)=>`
            <option value="${o(s.deviceId)}">${o(s.label||`Camara ${v+1}`)}</option>
        `).join("")},B=t=>{const r=String(t||"").trim();r&&(re(),n.targetInput instanceof HTMLInputElement&&(n.targetInput.value=r,n.targetInput.dispatchEvent(new Event("input",{bubbles:!0})),n.targetInput.dispatchEvent(new Event("change",{bubbles:!0}))),f(`Codigo detectado: ${r}`,"success"),E(),M?.hide())},D=async()=>{if(!(!n.active||!n.detector||!(n.video instanceof HTMLVideoElement))){try{const t=await n.detector.detect(n.video);if(Array.isArray(t)&&t.length>0){const r=String(t[0]?.rawValue||"").trim();if(r!==""){B(r);return}}}catch{}n.timer=window.setTimeout(D,260)}},x=async()=>{if(!(n.video instanceof HTMLVideoElement)||!navigator.mediaDevices?.getUserMedia){f("Tu navegador no permite usar la camara desde esta vista.","error");return}E(),H();try{const t=String(n.camera?.value||"").trim(),r=t?{video:{deviceId:{exact:t}},audio:!1}:{video:{facingMode:"environment"},audio:!1},s=await navigator.mediaDevices.getUserMedia(r);n.stream=s,n.video.srcObject=s,await n.video.play(),n.active=!0,n.wrap instanceof HTMLElement&&n.wrap.classList.add("is-scanning"),f("Escaneando... apunta la camara al codigo del documento."),D()}catch{f("No se pudo iniciar la camara para escanear.","error")}},X=async t=>{if(!("BarcodeDetector"in window)){f("Tu navegador no admite escaneo desde imagen.","error");return}if(H(),!n.detector){f("No se pudo preparar el detector de codigos.","error");return}try{const r=await createImageBitmap(t),s=await n.detector.detect(r);if(r.close?.(),!Array.isArray(s)||s.length===0){f("No se detecto ningun codigo en la imagen seleccionada.","error");return}const v=String(s[0]?.rawValue||"").trim();if(v===""){f("No se detecto ningun codigo valido en la imagen.","error");return}B(v)}catch{f("No se pudo procesar la imagen seleccionada.","error")}},q=()=>{const t=oe();a.classList.toggle("is-search-scanner-enabled",t),e.searchScanner instanceof HTMLButtonElement&&(e.searchScanner.disabled=!t,e.searchScanner.setAttribute("aria-hidden",t?"false":"true"))},A=(t,r,s,v=!1)=>{if(!(t instanceof HTMLSelectElement))return;const b=[];v?b.push('<option value="all">Todas</option>'):b.push(`<option value="">${o(s)}</option>`),b.push(r.map(y=>`
            <option value="${o(y.value??y.id)}">${o(y.label??y.nombre??y.value??"")}</option>
        `).join("")),t.innerHTML=b.join("")},F=()=>{l.filters={sucursal_id:String(e.branch?.value||"").trim(),fecha_desde:String(e.from?.value||"").trim(),fecha_hasta:String(e.to?.value||"").trim(),tipo_documento:String(e.document?.value||"").trim(),moneda:String(e.currency?.value||"").trim(),q:String(e.search?.value||"").trim()}},J=t=>{e.branch instanceof HTMLSelectElement&&(e.branch.value=String(t?.sucursal_id??"")),e.from instanceof HTMLInputElement&&(e.from.value=String(t?.fecha_desde??"")),e.to instanceof HTMLInputElement&&(e.to.value=String(t?.fecha_hasta??"")),e.document instanceof HTMLSelectElement&&(e.document.value=String(t?.tipo_documento??"")),e.currency instanceof HTMLSelectElement&&(e.currency.value=String(t?.moneda??"")),e.search instanceof HTMLInputElement&&(e.search.value=String(t?.q??"")),F()},P=(t={})=>(F(),{sucursal_id:l.filters.sucursal_id,fecha_desde:l.filters.fecha_desde,fecha_hasta:l.filters.fecha_hasta,tipo_documento:l.filters.tipo_documento,moneda:l.filters.moneda,q:l.filters.q,page:t.page??l.pagination.current_page??1,per_page:t.per_page??25,...t}),G=(t=!1)=>{const r=new URL(g.preview,window.location.href),s=P({});return Object.entries(s).forEach(([v,b])=>{const y=String(b??"").trim();y!==""&&v!=="page"&&v!=="per_page"&&r.searchParams.set(v,y)}),t&&r.searchParams.set("download","1"),r.toString()},I=(t=!1)=>{const r=G(t);window.open(r,"_blank","noopener")||(window.location.href=r)},K=t=>{e.kpiSales instanceof HTMLElement&&(e.kpiSales.textContent=T(t?.sales_count_label,"0")),e.kpiTotal instanceof HTMLElement&&(e.kpiTotal.textContent=T(t?.comparable_total_label,"0,00")),e.kpiTotalCaption instanceof HTMLElement&&(e.kpiTotalCaption.textContent=T(t?.comparable_caption,"Monto comparable")),e.kpiAverage instanceof HTMLElement&&(e.kpiAverage.textContent=T(t?.average_ticket_label,"0,00")),e.kpiAverageCaption instanceof HTMLElement&&(e.kpiAverageCaption.textContent=T(t?.average_ticket_caption,"Promedio del periodo")),e.kpiCustomers instanceof HTMLElement&&(e.kpiCustomers.textContent=T(t?.customers_count_label,"0")),e.kpiUnits instanceof HTMLElement&&(e.kpiUnits.textContent=T(t?.units_sold_label,"0,00"))},Q=t=>{if(e.insights instanceof HTMLElement){if(!Array.isArray(t)||t.length===0){e.insights.innerHTML=`
                <article class="reportes-ventas-insight-card">
                    <small>Insight</small>
                    <strong>Sin hallazgos aun</strong>
                    <p class="mb-0">Ajusta el rango para generar una lectura ejecutiva del periodo.</p>
                </article>
            `;return}e.insights.innerHTML=t.map(r=>`
            <article class="reportes-ventas-insight-card">
                <small>${o(r?.title||"Insight")}</small>
                <strong>${o(r?.title||"Lectura")}</strong>
                <p class="mb-0">${o(r?.body||"")}</p>
            </article>
        `).join("")}},R=(t,r,s)=>{if(t instanceof HTMLElement){if(!Array.isArray(r)||r.length===0){t.innerHTML=`<div class="reportes-ventas-ranking-empty">${o(s)}</div>`;return}t.innerHTML=r.map((v,b)=>`
            <article class="reportes-ventas-ranking-item">
                <div class="reportes-ventas-ranking-index">${b+1}</div>
                <div class="reportes-ventas-ranking-copy">
                    <strong>${o(v?.label||"Dato")}</strong>
                    <small>${o(v?.support_label||"")}</small>
                </div>
                <span class="reportes-ventas-ranking-metric">${o(v?.metric_label||"0,00")}</span>
            </article>
        `).join("")}},Z=t=>{if(!(e.pagination instanceof HTMLElement))return;const r=Number(t?.current_page||1),s=Number(t?.last_page||1);if(l.pagination.current_page=r,l.pagination.last_page=s,l.pagination.total=Number(t?.total||0),s<=1){e.pagination.innerHTML="";return}const v=Math.max(1,r-2),b=Math.min(s,r+2),y=[];for(let $=v;$<=b;$+=1)y.push(`
                <button type="button" class="master-page-btn ${$===r?"is-active":""}" data-page="${$}">
                    ${$}
                </button>
            `);e.pagination.innerHTML=`
            <button type="button" class="master-page-btn" data-page="${Math.max(1,r-1)}" ${r<=1?"disabled":""} aria-label="Pagina anterior">
                <i class="bi bi-chevron-left" aria-hidden="true"></i>
            </button>
            ${y.join("")}
            <button type="button" class="master-page-btn" data-page="${Math.min(s,r+1)}" ${r>=s?"disabled":""} aria-label="Pagina siguiente">
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </button>
            <span class="master-page-info">Pagina ${r} de ${s}</span>
        `},Y=(t,r)=>{e.tbody instanceof HTMLElement&&(!Array.isArray(t)||t.length===0?e.tbody.innerHTML='<tr><td colspan="9" class="py-4 text-muted">No hay ventas emitidas para los filtros actuales.</td></tr>':e.tbody.innerHTML=t.map(s=>`
                    <tr>
                        <td>
                            <div class="reportes-ventas-table-main">
                                <strong>${o(s?.documento_numero||"Sin numero")}</strong>
                                <small>${o(s?.tipo_documento_label||"Documento")}</small>
                            </div>
                        </td>
                        <td>${o(s?.fecha_label||"-")}</td>
                        <td class="reportes-ventas-table-identity">${o(s?.cliente_label||"Consumidor final")}</td>
                        <td>${o(s?.sucursal_label||"-")}</td>
                        <td>${o(s?.tipo_documento_label||"Documento")}</td>
                        <td><span class="reportes-ventas-currency-chip">${o(s?.moneda||"VES")}</span></td>
                        <td>${o(s?.total_nativo_label||"0,00")}</td>
                        <td>
                            <div class="reportes-ventas-table-main">
                                <strong>${o(s?.total_comparable_label||"0,00")}</strong>
                                <small>${o(s?.total_comparable_caption||"Monto comparable")}</small>
                            </div>
                        </td>
                        <td class="text-end">
                            <button
                                type="button"
                                class="btn btn-sm master-action-btn master-action-btn-view js-reportes-row-preview"
                                data-url="${o(s?.print_a4_url||"#")}"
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
                                <span class="products-mobile-chip">${o(s?.tipo_documento_label||"Documento")}</span>
                                <span class="master-code-chip">${o(s?.moneda||"VES")}</span>
                            </div>
                            <button
                                type="button"
                                class="btn btn-sm master-action-btn master-action-btn-view js-reportes-row-preview"
                                data-url="${o(s?.print_a4_url||"#")}"
                                title="Ver comprobante A4"
                                aria-label="Ver comprobante A4"
                            >
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="products-mobile-main reportes-ventas-mobile-main">
                            <div class="products-mobile-main-copy">
                                <strong class="products-mobile-title">${o(s?.documento_numero||"Sin numero")}</strong>
                                <p class="products-mobile-subtitle mb-1">${o(s?.cliente_label||"Consumidor final")}</p>
                                <div class="reportes-ventas-mobile-meta">
                                    <span>${o(s?.fecha_label||"-")}</span>
                                    <span>${o(s?.sucursal_label||"-")}</span>
                                </div>
                            </div>
                        </div>
                        <div class="reportes-ventas-mobile-totals">
                            <div>
                                <small>Total nativo</small>
                                <strong>${o(s?.total_nativo_label||"0,00")}</strong>
                            </div>
                            <div>
                                <small>${o(r?.summary?.comparable_caption||"Total comparable")}</small>
                                <strong>${o(s?.total_comparable_label||"0,00")}</strong>
                            </div>
                        </div>
                    </article>
                `).join(""))},ee=async()=>{const t=await _(g.dashboard,P({}));l.dashboard=t?.data||{},K(l.dashboard?.summary||{}),Q(l.dashboard?.insights||[]),R(e.rankingProducts,l.dashboard?.rankings?.products?.items||[],"Sin productos destacados en el periodo."),R(e.rankingClients,l.dashboard?.rankings?.clients?.items||[],"Sin clientes destacados en el periodo."),z(a,l.dashboard?.charts||{}),e.chartNoteDaily instanceof HTMLElement&&(e.chartNoteDaily.textContent=T(l.dashboard?.charts?.daily?.series_label,"Monto")),e.chartNoteBranches instanceof HTMLElement&&(e.chartNoteBranches.textContent=T(l.dashboard?.charts?.branches?.series_label,"Top sucursales"))},te=async(t=1)=>{const r=await _(g.list,P({page:t}));Y(r?.rows||[],l.dashboard||{}),Z(r?.meta||{})},k=async(t=1)=>{try{e.tbody instanceof HTMLElement&&(e.tbody.innerHTML='<tr><td colspan="9" class="py-4 text-muted">Actualizando reporte de ventas...</td></tr>'),e.mobileList instanceof HTMLElement&&(e.mobileList.innerHTML='<div class="products-mobile-empty">Actualizando reporte de ventas...</div>'),await Promise.all([ee(),te(t)])}catch(r){N("error",r?.message||"No se pudo actualizar el reporte de ventas."),e.tbody instanceof HTMLElement&&(e.tbody.innerHTML='<tr><td colspan="9" class="py-4 text-danger">Error cargando reporte de ventas.</td></tr>'),e.mobileList instanceof HTMLElement&&(e.mobileList.innerHTML='<div class="products-mobile-empty text-danger">Error cargando reporte de ventas.</div>')}},ae=async()=>{const r=(await _(g.options))?.data||{};l.allowAllBranches=!!r?.allow_all_branches,A(e.branch,r?.sucursales||[],"Sucursal",l.allowAllBranches),A(e.document,r?.tipos_documento||[],"Todos",!1),A(e.currency,r?.monedas||[],"Todas",!1),J(r?.defaults||{})};a.addEventListener("click",t=>{const r=t.target instanceof Element?t.target.closest(".js-reportes-row-preview"):null;if(!(r instanceof HTMLButtonElement))return;const s=String(r.dataset.url||"").trim();s!==""&&window.open(s,"_blank","noopener")}),e.refresh instanceof HTMLButtonElement&&e.refresh.addEventListener("click",()=>k(1)),e.apply instanceof HTMLButtonElement&&e.apply.addEventListener("click",()=>k(1)),e.preview instanceof HTMLButtonElement&&e.preview.addEventListener("click",()=>I(!1)),e.download instanceof HTMLButtonElement&&e.download.addEventListener("click",()=>I(!0)),e.fullscreen instanceof HTMLButtonElement&&e.fullscreen.addEventListener("click",()=>{const t=!l.fullscreen;if(S(t)){w(t,{applyLocal:!1});return}w(t)}),e.pagination instanceof HTMLElement&&e.pagination.addEventListener("click",t=>{const r=t.target instanceof Element?t.target.closest("[data-page]"):null;if(!(r instanceof HTMLButtonElement))return;const s=Number(r.dataset.page||1);s>0&&k(s)}),e.search instanceof HTMLInputElement&&e.search.addEventListener("input",()=>{window.clearTimeout(l.searchTimer),l.searchTimer=window.setTimeout(()=>k(1),360)}),[e.branch,e.from,e.to,e.document,e.currency].forEach(t=>{(t instanceof HTMLInputElement||t instanceof HTMLSelectElement)&&t.addEventListener("change",()=>k(1))}),e.searchScanner instanceof HTMLButtonElement&&e.searchScanner.addEventListener("click",()=>{M&&(n.targetInput=e.search instanceof HTMLInputElement?e.search:null,M.show())}),window.addEventListener("message",t=>{t.origin===window.location.origin&&t?.data?.type===p&&w(!!t.data.active,{applyLocal:!1})}),m instanceof HTMLElement&&(m.addEventListener("shown.bs.modal",async()=>{f("Preparando lector..."),await W(),H(),await x()}),m.addEventListener("hidden.bs.modal",()=>{E(),f("Preparando lector..."),n.file instanceof HTMLInputElement&&(n.file.value="")})),n.start instanceof HTMLButtonElement&&n.start.addEventListener("click",()=>{x()}),n.stop instanceof HTMLButtonElement&&n.stop.addEventListener("click",()=>{E(),f("Escaneo detenido.")}),n.camera instanceof HTMLSelectElement&&n.camera.addEventListener("change",()=>{n.active&&x()}),n.file instanceof HTMLInputElement&&n.file.addEventListener("change",async()=>{const t=n.file?.files?.[0];t&&(await X(t),n.file.value="")}),window.addEventListener("resize",q),window.addEventListener("orientationchange",q),q(),c(),ae().then(()=>k(1)).catch(t=>{N("error",t?.message||"No se pudieron cargar las opciones del reporte.")})},ue=(i=document)=>{const a=i.querySelector("#reportes-ventas-preview");if(!(a instanceof HTMLElement)||a.dataset.previewReady==="1")return;a.dataset.previewReady="1";const d=document.querySelector('meta[name="csrf-token"]')?.getAttribute("content")||"",p=se("#reportes-ventas-preview-payload")||{},u=a.querySelector(".js-reportes-preview-status"),h=a.querySelector(".js-reportes-preview-print"),g=a.querySelector(".js-reportes-preview-download"),e=String(a.dataset.pdfUrl||"").trim(),m=String(a.dataset.downloadFilename||"reporte-ventas-360.pdf").trim(),M=String(a.dataset.autoDownload||"0")==="1",n=c=>{u instanceof HTMLElement&&(u.textContent=String(c||""))},l=(c,L)=>{const w=URL.createObjectURL(c),S=document.createElement("a");S.href=w,S.download=L,document.body.appendChild(S),S.click(),S.remove(),window.setTimeout(()=>URL.revokeObjectURL(w),1200)},_=async()=>{if(e==="")throw new Error("No se encontro la ruta de exportacion PDF.");const c=Array.from(a.querySelectorAll(".js-reportes-ventas-paper"));if(c.length===0)throw new Error("No hay paginas disponibles para exportar.");n("Preparando paginas del PDF...");const L=[];for(let f=0;f<c.length;f+=1){const E=c[f];if(!(E instanceof HTMLElement))continue;n(`Rasterizando pagina ${f+1} de ${c.length}...`);const H=await ne(E,{quality:.92,pixelRatio:Math.min(1.6,Math.max(1,Number(window.devicePixelRatio||1))),cacheBust:!1,backgroundColor:"#ffffff",width:Math.max(794,E.scrollWidth||E.clientWidth||794),height:Math.max(1123,E.scrollHeight||E.clientHeight||1123)});typeof H=="string"&&H.startsWith("data:image/jpeg")&&L.push(H)}if(L.length===0)throw new Error("No se pudieron generar las imagenes del reporte.");n("Construyendo archivo PDF...");const w=await fetch(e,{method:"POST",headers:{"Content-Type":"application/json",Accept:"application/pdf,application/json","X-Requested-With":"XMLHttpRequest","X-CSRF-TOKEN":d},body:JSON.stringify({filename:m,pages:L})});if(!w.ok){const f=await w.json().catch(()=>({}));throw new Error(String(f?.message||"No se pudo generar el PDF."))}const S=await w.blob();l(S,m),n("PDF generado correctamente.")};z(a,p?.charts||{}),h instanceof HTMLButtonElement&&h.addEventListener("click",()=>{window.print()}),g instanceof HTMLButtonElement&&g.addEventListener("click",async()=>{try{await _()}catch(c){N("error",c?.message||"No se pudo descargar el PDF."),n("Fallo la exportacion PDF. Puedes imprimir desde el navegador.")}}),M&&window.setTimeout(async()=>{try{await _()}catch{n("Fallo la exportacion PDF. Abriendo impresion del navegador..."),window.setTimeout(()=>window.print(),260)}},280)},O=(i=document)=>{de(i),ue(i)};document.readyState==="loading"?document.addEventListener("DOMContentLoaded",()=>O(document),{once:!0}):O(document);export{O as default};
