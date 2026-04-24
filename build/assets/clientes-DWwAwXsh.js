import{p as vt}from"./scanner-sound-BmZHysXm.js";import{l as ht}from"./browser-print-dispatch-C39BmZAr.js";const le=(xe=document)=>{const g=xe.querySelector("#clientes-app");if(!(g instanceof HTMLElement)||g.dataset.moduleReady==="1")return;g.dataset.moduleReady="1";const Fe="bis:frame-shell-fullscreen",Ve="bis:frame-shell-fullscreen-state",de="clientes-local-fullscreen-open",Q=document.querySelector('meta[name="csrf-token"]')?.getAttribute("content")||"",pe=String(g.dataset.isEmbed||"0")==="1"&&window.parent!==window,_={options:String(g.dataset.optionsUrl||""),list:String(g.dataset.listUrl||""),show:String(g.dataset.showUrlTemplate||""),sales:String(g.dataset.salesUrlTemplate||""),credits:String(g.dataset.creditsUrlTemplate||""),payments:String(g.dataset.paymentsUrlTemplate||""),saleDetail:String(g.dataset.saleDetailUrlTemplate||""),creditDetail:String(g.dataset.creditDetailUrlTemplate||""),salePrint:String(g.dataset.salePrintUrlTemplate||""),store:String(g.dataset.storeUrl||""),update:String(g.dataset.updateUrlTemplate||""),state:String(g.dataset.stateUrlTemplate||"")},o={search:g.querySelector(".js-client-search"),searchScanner:g.querySelector(".js-client-search-scanner"),statusFilter:g.querySelector(".js-client-status-filter"),debtFilter:g.querySelector(".js-client-debt-filter"),refresh:g.querySelector(".js-client-refresh"),fullscreen:g.querySelector(".js-client-fullscreen"),create:g.querySelector(".js-client-create"),tbody:g.querySelector(".js-client-tbody"),mobileCards:g.querySelector(".js-client-mobile-cards"),pagination:g.querySelector(".js-client-pagination"),detailEmpty:g.querySelector(".js-client-detail-empty"),detailShell:g.querySelector(".js-client-detail-shell"),detailHeader:g.querySelector(".js-client-detail-header"),detailBody:g.querySelector(".js-client-detail-body"),kpiTotal:g.querySelector(".js-client-kpi-total"),kpiActive:g.querySelector(".js-client-kpi-active"),kpiCredit:g.querySelector(".js-client-kpi-credit"),kpiBalance:g.querySelector(".js-client-kpi-balance")},C=document.getElementById("clienteDetailModal"),Y=C?new bootstrap.Modal(C):null,x=document.getElementById("clienteVentaDetailModal"),Ue=x?new bootstrap.Modal(x):null,H=document.getElementById("clienteSalePrintModal"),ue=H?new bootstrap.Modal(H):null,O=document.getElementById("clienteCreditoDetailModal"),Re=O?new bootstrap.Modal(O):null,y=document.getElementById("clienteFormModal"),Z=y?new bootstrap.Modal(y):null,T=document.getElementById("clienteScannerModal"),me=T?new bootstrap.Modal(T):null,L={title:C?.querySelector(".js-client-mobile-detail-title"),header:C?.querySelector(".js-client-mobile-detail-header"),body:C?.querySelector(".js-client-mobile-detail-body")},E={title:x?.querySelector(".js-client-sale-detail-title"),body:x?.querySelector(".js-client-sale-detail-body")},D={title:H?.querySelector(".js-client-print-title"),caption:H?.querySelector(".js-client-print-caption"),status:H?.querySelector(".js-client-print-status"),options:H?Array.from(H.querySelectorAll(".js-client-print-option[data-format]")):[]},k={title:O?.querySelector(".js-client-credit-detail-title"),body:O?.querySelector(".js-client-credit-detail-body")},l={form:y?.querySelector(".js-client-form"),title:y?.querySelector(".js-client-form-title"),submit:y?.querySelector(".js-client-form-submit"),id:y?.querySelector(".js-client-form-id"),rif:y?.querySelector(".js-client-form-rif"),name:y?.querySelector(".js-client-form-name"),phone:y?.querySelector(".js-client-form-phone"),email:y?.querySelector(".js-client-form-email"),type:y?.querySelector(".js-client-form-type"),limit:y?.querySelector(".js-client-form-limit"),branch:y?.querySelector(".js-client-form-branch"),address:y?.querySelector(".js-client-form-address"),active:y?.querySelector(".js-client-form-active"),errors:{rif:y?.querySelector(".js-client-error-rif"),razon_social:y?.querySelector(".js-client-error-razon_social"),telefono:y?.querySelector(".js-client-error-telefono"),email:y?.querySelector(".js-client-error-email"),tipo:y?.querySelector(".js-client-error-tipo"),limite_credito:y?.querySelector(".js-client-error-limite_credito"),sucursal_id:y?.querySelector(".js-client-error-sucursal_id"),direccion_fiscal:y?.querySelector(".js-client-error-direccion_fiscal"),activo:y?.querySelector(".js-client-error-activo")}},d={video:T?.querySelector(".js-client-scanner-video"),wrap:T?.querySelector(".product-scanner-video-wrap"),status:T?.querySelector(".js-client-scanner-status"),camera:T?.querySelector(".js-client-scanner-camera"),start:T?.querySelector(".js-client-scanner-start"),stop:T?.querySelector(".js-client-scanner-stop"),file:T?.querySelector(".js-client-scanner-file"),active:!1,stream:null,detector:null,timer:null,targetInput:null},s={loadingList:!1,requestToken:0,detailRequestToken:0,saleDetailToken:0,creditDetailToken:0,page:1,perPage:10,search:"",status:"todos",debt:"todos",rows:new Map,selectedCustomerId:0,detail:null,fullscreen:!1,searchTimeout:null,options:null,initialFocus:String(g.dataset.initialFocus||"resumen").trim().toLowerCase()||"resumen",creditsState:"todos",printSaleId:0,printSaleLabel:"",printBusy:!1},ee=()=>window.BISAlerts||null,M=(t,e)=>{const a=String(e||"").trim();if(a==="")return;const n=ee();if(n?.toast){n.toast(t,a);return}t==="error"&&window.alert(a)},We=async({title:t,text:e,confirmButtonText:a="Confirmar",confirmButtonColor:n="#2563eb",icon:r="warning"})=>{const c=ee();return c?.confirm?!!(await c.confirm({icon:r,title:t,text:e,showCancelButton:!0,confirmButtonText:a,cancelButtonText:"Cancelar",confirmButtonColor:n,cancelButtonColor:"#64748b"}))?.isConfirmed:window.confirm(`${t}

${e}`)},Oe=async({title:t,text:e,keyword:a="CONFIRMAR",confirmButtonText:n="Confirmar"})=>{const r=ee();if(!r?.confirm){const m=window.prompt(`${t}

${e}

Escribe ${a} para continuar:`,"");return String(m||"").trim()===a}return!!(await r.confirm({icon:"warning",title:t,text:e,input:"text",inputLabel:`Escribe ${a} para continuar`,inputPlaceholder:a,showCancelButton:!0,confirmButtonText:n,cancelButtonText:"Cancelar",confirmButtonColor:"#b91c1c",cancelButtonColor:"#64748b",preConfirm:m=>String(m||"").trim()!==a?(r.showValidationMessage?.(`Debes escribir ${a} exactamente para continuar.`),!1):!0}))?.isConfirmed},i=t=>String(t??"").replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;").replace(/'/g,"&#039;"),I=(t,e=0)=>Number(t||0).toLocaleString("es-VE",{minimumFractionDigits:e,maximumFractionDigits:e}),v=(t,e="VES",a=2)=>`${e} ${I(t,a)}`,z=t=>{const e=Number(t);return Number.isFinite(e)?String(Math.max(0,Math.trunc(e))):"0"},p=t=>String(t??"").trim(),ze=t=>String(t??"").replace(/\D+/g,""),be=t=>{const e=p(t);if(e==="")return null;const a=new Date(e.replace(" ","T"));return Number.isNaN(a.getTime())?null:a},j=t=>{const e=be(t);return e?e.toLocaleString("es-VE",{day:"2-digit",month:"2-digit",year:"numeric",hour:"2-digit",minute:"2-digit"}):"Sin fecha"},B=t=>{const e=be(t);return e?e.toLocaleDateString("es-VE",{day:"2-digit",month:"2-digit",year:"numeric"}):"Sin fecha"},A=(t,e)=>String(t||"").replace("__id__",String(e)),fe=(t,e)=>Object.entries(e||{}).reduce((a,[n,r])=>a.split(n).join(String(r)),String(t||"")),F=()=>C instanceof HTMLElement&&C.classList.contains("show"),Xe=["resumen","compras","creditos","pagos","ficha"],ge=t=>({sales:"compras",credits:"creditos",payments:"pagos"})[String(t||"").trim().toLowerCase()]||"resumen",ve=t=>{const e=String(t||"").trim().toLowerCase();return Xe.includes(e)?e:"resumen"},te=t=>{const e=p(t).toLowerCase();return["","58","58mm","thermal_58","ticket_58mm"].includes(e)?"ticket_58mm":["80","80mm","thermal_80","ticket_80mm"].includes(e)?"ticket_80mm":["a4","pdf"].includes(e)?"a4":"ticket_58mm"},Ke=()=>{const t=Number(window.innerWidth||document.documentElement?.clientWidth||0),e=Number(window.innerHeight||document.documentElement?.clientHeight||0),a=Math.min(t||0,e||0),n=window.matchMedia("(pointer: coarse)").matches||window.matchMedia("(hover: none)").matches,r=Number(navigator.maxTouchPoints||navigator.msMaxTouchPoints||0);return(n||r>0)&&a>0&&a<=1024},he=t=>t instanceof Element&&!!t.closest('button, a, input, select, textarea, label, [role="button"], .master-pagination'),ye=()=>{if(!(o.fullscreen instanceof HTMLButtonElement))return;const t=o.fullscreen.querySelector("i");o.fullscreen.classList.toggle("is-active",s.fullscreen),o.fullscreen.setAttribute("aria-pressed",s.fullscreen?"true":"false"),o.fullscreen.setAttribute("title",s.fullscreen?"Salir de pantalla completa":"Pantalla completa"),o.fullscreen.setAttribute("aria-label",s.fullscreen?"Salir de pantalla completa":"Pantalla completa"),t instanceof HTMLElement&&(t.className=s.fullscreen?"bi bi-fullscreen-exit":"bi bi-arrows-fullscreen")},Je=()=>{document.documentElement.classList.toggle(de,s.fullscreen),document.body.classList.toggle(de,s.fullscreen),g.classList.toggle("is-view-fullscreen",s.fullscreen)},Se=(t,{applyLocal:e=!pe}={})=>{s.fullscreen=!!t,ye(),e&&Je()},Ge=t=>{if(!pe)return!1;try{return window.parent.postMessage({type:Fe,active:!!t},window.location.origin),!0}catch{return!1}},V=(t,e="info")=>{if(!(D.status instanceof HTMLElement))return;const a=p(t);D.status.textContent=a||"Los tickets 58 mm y 80 mm solo se envian a la impresora termica activa del equipo. La vista previa del navegador se usa unicamente en A4.",D.status.dataset.state=p(e)||"info"},X=()=>{const e=(s.options?.print_options||{})?.formats||{};D.options.forEach(a=>{if(!(a instanceof HTMLButtonElement))return;const n=te(a.dataset.format||""),r=e?.[n]||{},c=n==="a4"||!!r.enabled,m=p(r.reason||"");a.disabled=s.printBusy||Number(s.printSaleId||0)<=0||!c,a.classList.toggle("is-disabled",!c),m!==""?(a.setAttribute("title",m),a.setAttribute("aria-label",m)):n==="ticket_58mm"?(a.setAttribute("title","Imprimir ticket 58 mm"),a.setAttribute("aria-label","Imprimir ticket 58 mm")):n==="ticket_80mm"?(a.setAttribute("title","Imprimir ticket 80 mm"),a.setAttribute("aria-label","Imprimir ticket 80 mm")):(a.setAttribute("title","Imprimir A4"),a.setAttribute("aria-label","Imprimir A4"))})},Qe=(t,e="No se pudo procesar la impresion del ticket.")=>{if(!t||typeof t!="object")return!1;const a=p(t.message||e),n=te(t.requested_format||"");return t.requires_client&&t.url?(ht(String(t.url),`clientes-sale-print-${Number(t.sale_id||Date.now())}-${n}`),a&&M(n==="a4"?"success":"info",a),!0):t.ok&&t.attempted?(a&&M("success",a),!0):t.attempted||t.available?(M("warning",a||e),!0):!1},Ye=(t,e="")=>{const a=Number(t||0);a<=0||(s.printSaleId=a,s.printSaleLabel=p(e||""),s.printBusy=!1,D.title instanceof HTMLElement&&(D.title.textContent=s.printSaleLabel!==""?`Imprimir ${s.printSaleLabel}`:"Imprimir compra"),D.caption instanceof HTMLElement&&(D.caption.textContent=s.printSaleLabel!==""?`Elige como quieres reimprimir ${s.printSaleLabel}.`:"Elige como quieres reimprimir esta compra."),V(p(s.options?.print_options?.message||"")),X(),ue?.show())},Ze=async t=>{const e=Number(s.printSaleId||0),a=te(t);if(!(e<=0||p(_.salePrint)==="")){s.printBusy=!0,X(),V("Preparando impresion...","info");try{const n=await fetch(A(_.salePrint,e),{method:"POST",headers:{Accept:"application/json","Content-Type":"application/json","X-Requested-With":"XMLHttpRequest","X-CSRF-TOKEN":Q},body:JSON.stringify({format:a})}),r=await n.json().catch(()=>({}));if(!n.ok)throw new Error(p(r?.message||"No se pudo procesar la impresion."));const c=r?.data?.printing||null,m=Qe(c,"No se pudo procesar la impresion del ticket.");V(p(c?.message||r?.message||(m?"Impresion preparada.":"No se pudo procesar la impresion.")),m?a==="a4"?"success":"info":"error"),m&&window.setTimeout(()=>ue?.hide(),180)}catch(n){const r=n instanceof Error&&p(n.message)!==""?n.message:"No se pudo procesar la impresion del ticket.";V(r,"error"),M("error",r)}finally{s.printBusy=!1,X()}}},K=(t,e)=>{const a=Number(t?.current_page||1),n=Number(t?.last_page||1);if(n<=1)return"";const r=Math.max(1,a-2),c=Math.min(n,a+2),m=[];for(let h=r;h<=c;h+=1)m.push(`
                <button type="button" class="master-page-btn ${h===a?"is-active":""}" data-pagination-scope="${i(e)}" data-page="${h}">
                    ${h}
                </button>
            `);return`
            <button type="button" class="master-page-btn" data-pagination-scope="${i(e)}" data-page="${Math.max(1,a-1)}" ${a<=1?"disabled":""} aria-label="Pagina anterior">
                <i class="bi bi-chevron-left" aria-hidden="true"></i>
            </button>
            ${m.join("")}
            <button type="button" class="master-page-btn" data-pagination-scope="${i(e)}" data-page="${Math.min(n,a+1)}" ${a>=n?"disabled":""} aria-label="Pagina siguiente">
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </button>
            <span class="master-page-info">Pagina ${a} de ${n}</span>
        `},ae=t=>`
        <span class="table-status ${i(t?.estado_badge||"is-neutral")}">${i(t?.estado_label||"Sin estado")}</span>
    `,ie=t=>{const e=ze(t);return e!==""?`tel:${e}`:""},$e=t=>{const e=p(t);return e!==""?`mailto:${e}`:""},se=(t="Selecciona un cliente para ver su historial.")=>{o.detailEmpty instanceof HTMLElement&&(o.detailEmpty.classList.remove("d-none"),o.detailEmpty.querySelector("p")?.replaceChildren(document.createTextNode(t))),o.detailShell?.classList.add("d-none"),o.detailHeader instanceof HTMLElement&&(o.detailHeader.innerHTML=""),o.detailBody instanceof HTMLElement&&(o.detailBody.innerHTML=""),L.header instanceof HTMLElement&&(L.header.innerHTML=""),L.body instanceof HTMLElement&&(L.body.innerHTML="")},_e=t=>{o.kpiTotal instanceof HTMLElement&&(o.kpiTotal.textContent=I(t?.total_clientes||0,0)),o.kpiActive instanceof HTMLElement&&(o.kpiActive.textContent=I(t?.clientes_activos||0,0)),o.kpiCredit instanceof HTMLElement&&(o.kpiCredit.textContent=I(t?.clientes_con_credito||0,0)),o.kpiBalance instanceof HTMLElement&&(o.kpiBalance.textContent=v(t?.saldo_pendiente_usd||0,"USD"))},et=()=>{o.tbody instanceof HTMLElement&&(o.tbody.innerHTML='<tr><td colspan="6" class="py-4 text-muted">Cargando clientes...</td></tr>'),o.mobileCards instanceof HTMLElement&&(o.mobileCards.innerHTML='<div class="products-mobile-empty">Cargando clientes...</div>')},tt=t=>{if(o.tbody instanceof HTMLElement){if(!t.length){o.tbody.innerHTML='<tr><td colspan="6" class="py-4 text-muted">No hay clientes para mostrar.</td></tr>';return}o.tbody.innerHTML=t.map(e=>{const a=Number(e.id||0)===Number(s.selectedCustomerId||0),n=ie(e.telefono),r=$e(e.email);return`
                <tr class="clientes-table-row ${a?"is-selected":""}" data-id="${e.id}" data-selected="${a?"1":"0"}">
                    <td>
                        <div class="clientes-row-title">${i(e.razon_social)}</div>
                        <div class="clientes-row-meta">
                            <span class="master-code-chip"><i class="bi bi-upc-scan" aria-hidden="true"></i>${i(e.rif||"Sin documento")}</span>
                            ${ae(e)}
                        </div>
                    </td>
                    <td>
                        <div class="clientes-row-contact">
                            ${e.telefono?`<a class="clientes-contact-link" href="${i(e.whatsapp_url||n||"#")}" ${e.whatsapp_url?'target="_blank" rel="noopener noreferrer"':'target="_top"'}>${i(e.telefono)}</a>`:'<span class="text-muted">Sin telefono</span>'}
                            ${e.email?`<a class="clientes-contact-mail" href="${i(r)}" target="_top">${i(e.email)}</a>`:""}
                        </div>
                    </td>
                    <td>
                        <div class="clientes-row-title">${I(e.ventas_count||0,0)} compras</div>
                        <div class="clientes-row-meta">${v(e.total_facturado||0,"VES")}</div>
                    </td>
                    <td>
                        <div class="clientes-row-title">${I(e.creditos_abiertos_count||0,0)} vigentes</div>
                        <div class="clientes-row-meta">${v(e.saldo_pendiente||0,"USD")}</div>
                    </td>
                    <td>
                        <div class="clientes-row-title">${e.ultimo_pago_at?j(e.ultimo_pago_at):"Sin pagos"}</div>
                        <div class="clientes-row-meta">
                            ${(e.dias_desde_ultimo_pago??null)!==null?`${i(z(e.dias_desde_ultimo_pago))} dias`:e.ultima_compra_at?`Ult. compra ${i(B(e.ultima_compra_at))}`:"Sin actividad"}
                        </div>
                    </td>
                    <td class="text-end master-actions-col">
                        <button type="button" class="btn btn-sm master-action-btn master-action-btn-view js-client-view" data-id="${e.id}" title="Ver cliente" aria-label="Ver cliente">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-client-edit" data-id="${e.id}" title="Editar cliente" aria-label="Editar cliente">
                            <i class="bi bi-pencil-square" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="btn btn-sm master-action-btn ${e.activo?"master-action-btn-delete":"clientes-action-btn-restore"} js-client-state" data-id="${e.id}" data-active="${e.activo?"1":"0"}" title="${e.activo?"Desactivar cliente":"Reactivar cliente"}" aria-label="${e.activo?"Desactivar cliente":"Reactivar cliente"}">
                            <i class="bi ${e.activo?"bi-person-dash":"bi-person-check"}" aria-hidden="true"></i>
                        </button>
                        ${e.whatsapp_available?`<a class="btn btn-sm master-action-btn clientes-action-btn-whatsapp" href="${i(e.whatsapp_url)}" target="_blank" rel="noopener noreferrer" title="Escribir por WhatsApp" aria-label="Escribir por WhatsApp"><i class="bi bi-whatsapp" aria-hidden="true"></i></a>`:""}
                    </td>
                </tr>
            `}).join("")}},at=t=>{if(o.mobileCards instanceof HTMLElement){if(!t.length){o.mobileCards.innerHTML='<div class="products-mobile-empty">No hay clientes para mostrar.</div>';return}o.mobileCards.innerHTML=t.map(e=>`
            <article class="products-mobile-card clientes-mobile-card ${Number(e.id||0)===Number(s.selectedCustomerId||0)?"is-selected":""}" data-id="${e.id}">
                <div class="products-mobile-card-head">
                    ${ae(e)}
                    <span class="products-mobile-meta"><i class="bi bi-clock-history" aria-hidden="true"></i>${i(e.ultimo_pago_at?B(e.ultimo_pago_at):e.ultima_compra_at?B(e.ultima_compra_at):"Sin actividad")}</span>
                </div>
                <p class="products-mobile-title mb-1">${i(e.razon_social)}</p>
                <p class="products-mobile-meta mb-2"><i class="bi bi-upc-scan" aria-hidden="true"></i>${i(e.rif||"Sin documento")}</p>
                <div class="clientes-mobile-summary">
                    <span class="products-mobile-chip"><i class="bi bi-bag-check" aria-hidden="true"></i>${i(String(e.ventas_count||0))} compras</span>
                    <span class="products-mobile-chip"><i class="bi bi-cash-stack" aria-hidden="true"></i>${i(v(e.total_facturado||0,"VES"))}</span>
                    <span class="products-mobile-chip"><i class="bi bi-credit-card-2-front" aria-hidden="true"></i>${i(String(e.creditos_abiertos_count||0))} creditos</span>
                    <span class="products-mobile-chip"><i class="bi bi-exclamation-circle" aria-hidden="true"></i>${i(v(e.saldo_pendiente||0,"USD"))}</span>
                </div>
                <div class="clientes-mobile-contact">
                    ${e.telefono?`<a href="${i(e.whatsapp_url||ie(e.telefono)||"#")}" ${e.whatsapp_url?'target="_blank" rel="noopener noreferrer"':'target="_top"'} class="clientes-contact-link"><i class="bi bi-telephone-fill" aria-hidden="true"></i>${i(e.telefono)}</a>`:'<span class="text-muted">Sin telefono registrado</span>'}
                </div>
                <div class="master-mobile-card-actions">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-view js-client-view" data-id="${e.id}" title="Ver cliente" aria-label="Ver cliente">
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-client-edit" data-id="${e.id}" title="Editar cliente" aria-label="Editar cliente">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn ${e.activo?"master-action-btn-delete":"clientes-action-btn-restore"} js-client-state" data-id="${e.id}" data-active="${e.activo?"1":"0"}" title="${e.activo?"Desactivar cliente":"Reactivar cliente"}" aria-label="${e.activo?"Desactivar cliente":"Reactivar cliente"}">
                        <i class="bi ${e.activo?"bi-person-dash":"bi-person-check"}" aria-hidden="true"></i>
                    </button>
                    ${e.whatsapp_available?`<a class="btn btn-sm master-action-btn clientes-action-btn-whatsapp" href="${i(e.whatsapp_url)}" target="_blank" rel="noopener noreferrer" title="Escribir por WhatsApp" aria-label="Escribir por WhatsApp"><i class="bi bi-whatsapp" aria-hidden="true"></i></a>`:""}
                </div>
            </article>
        `).join("")}},ne=(t,e)=>!Array.isArray(t)||!t.length?'<div class="clientes-section-empty">No hay registros en esta seccion.</div>':e==="sales"?t.map(a=>`
                <article class="clientes-history-card">
                    <div class="clientes-history-card-head">
                        <div>
                            <strong>${i(a.documento_numero||"#"+a.id)}</strong>
                            <span class="clientes-history-meta">${i(j(a.fecha))}</span>
                        </div>
                        <span class="table-status ${i(a.estado_badge||"is-neutral")}">${i(a.estado_label||a.estado||"Sin estado")}</span>
                    </div>
                    <div class="clientes-history-grid">
                        <span><strong>Total:</strong> ${i(v(a.total||0,a.moneda||"VES"))}</span>
                        <span><strong>Items:</strong> ${i(String(a.items_count||0))}</span>
                        <span><strong>Pagos:</strong> ${i(String(a.payments_count||0))}</span>
                        <span><strong>Sucursal:</strong> ${i(a.sucursal_label||"Sin sucursal")}</span>
                    </div>
                    ${a.has_credit?`<div class="clientes-history-inline-note"><i class="bi bi-credit-card-2-front" aria-hidden="true"></i>Credito ${i(String(a.credito_estado||"").toLowerCase())} | saldo ${i(v(a.credito_saldo_usd||0,"USD"))}</div>`:""}
                    <div class="clientes-history-actions">
                        <button type="button" class="btn btn-sm master-action-btn master-action-btn-view js-client-sale-detail" data-sale-id="${a.id}" title="Ver detalle de compra" aria-label="Ver detalle de compra">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-client-sale-payments" data-sale-id="${a.id}" title="Ver pagos de la compra" aria-label="Ver pagos de la compra">
                            <i class="bi bi-cash-stack" aria-hidden="true"></i>
                        </button>
                        ${a.can_print?`<button type="button" class="btn btn-sm master-action-btn master-action-btn-print js-client-sale-print" data-sale-id="${a.id}" data-sale-doc="${i(a.documento_numero||"#"+a.id)}" title="Reimprimir ticket" aria-label="Reimprimir ticket"><i class="bi bi-printer" aria-hidden="true"></i></button>`:""}
                    </div>
                </article>
            `).join(""):e==="credits"?t.map(a=>`
                <article class="clientes-history-card clientes-credit-card">
                    <div class="clientes-history-card-head">
                        <div>
                            <strong>${i(a.documento_numero||"Credito #"+a.id)}</strong>
                            <span class="clientes-history-meta">${i(j(a.emitida_en||a.venta_fecha))}</span>
                        </div>
                        <span class="table-status ${i(a.estado_badge||"is-warning")}">${i(a.estado_label||a.estado||"Vigente")}</span>
                    </div>
                    <div class="clientes-history-grid">
                        <span><strong>Total:</strong> ${i(v(a.total_usd||0,"USD"))}</span>
                        <span><strong>Abonado:</strong> ${i(v(a.abonado_usd||0,"USD"))}</span>
                        <span><strong>Saldo:</strong> ${i(v(a.saldo_usd||0,"USD"))}</span>
                        <span><strong>Abonos:</strong> ${i(String(a.abonos_count||0))}</span>
                    </div>
                    <div class="clientes-history-inline-note">
                        <i class="bi bi-stopwatch" aria-hidden="true"></i>
                        ${a.dias_desde_ultimo_pago!==null?`${i(z(a.dias_desde_ultimo_pago))} dias desde el ultimo abono`:a.pagada_en?`Pagado ${i(B(a.pagada_en))}`:"Sin abonos registrados"}
                    </div>
                    <div class="clientes-history-actions">
                        <button type="button" class="btn btn-sm master-action-btn master-action-btn-view js-client-credit-detail" data-credit-id="${a.id}" title="Ver detalle del credito" aria-label="Ver detalle del credito">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                        ${a.whatsapp_available?`<a class="btn btn-sm master-action-btn clientes-action-btn-whatsapp" href="${i(a.whatsapp_url)}" target="_blank" rel="noopener noreferrer" title="Escribir por WhatsApp" aria-label="Escribir por WhatsApp"><i class="bi bi-whatsapp" aria-hidden="true"></i></a>`:""}
                    </div>
                </article>
            `).join(""):t.map(a=>`
            <article class="clientes-history-card clientes-payment-card">
                <div class="clientes-history-card-head">
                    <div>
                        <strong>${i(a.documento_numero||"Movimiento")}</strong>
                        <span class="clientes-history-meta">${i(j(a.fecha))}</span>
                    </div>
                    <span class="table-status ${i(a.badge||"is-neutral")}">${i(a.tipo_label||"Pago")}</span>
                </div>
                <div class="clientes-history-grid">
                    <span><strong>Metodo:</strong> ${i(a.metodo_pago||"Pago")}</span>
                    <span><strong>Monto:</strong> ${i(v(a.monto||0,a.moneda||"VES"))}</span>
                    ${a.monto_usd_equivalente!==null?`<span><strong>Equiv. USD:</strong> ${i(v(a.monto_usd_equivalente||0,"USD"))}</span>`:"<span></span>"}
                    <span><strong>Referencia:</strong> ${i(a.referencia||"N/D")}</span>
                </div>
                <div class="clientes-history-actions">
                    ${a.source_type==="credito_abono"?`<button type="button" class="btn btn-sm master-action-btn master-action-btn-view js-client-credit-detail" data-credit-id="${a.credito_id}" title="Ver credito relacionado" aria-label="Ver credito relacionado"><i class="bi bi-eye" aria-hidden="true"></i></button>`:`<button type="button" class="btn btn-sm master-action-btn master-action-btn-view js-client-sale-detail" data-sale-id="${a.venta_id}" title="Ver compra relacionada" aria-label="Ver compra relacionada"><i class="bi bi-eye" aria-hidden="true"></i></button>`}
                </div>
            </article>
        `).join(""),it=t=>`
        <section class="clientes-detail-section" data-detail-section="ficha">
            <div class="clientes-detail-section-head">
                <div>
                    <p class="page-kicker mb-1">Ficha</p>
                    <h3 class="mb-0">Datos del cliente</h3>
                </div>
                <button type="button" class="btn page-btn-primary btn-icon-only js-client-edit-current" title="Editar cliente" aria-label="Editar cliente">
                    <i class="bi bi-pencil-square" aria-hidden="true"></i>
                </button>
            </div>
            <div class="clientes-ficha-grid">
                <article class="clientes-ficha-item">
                    <span>Documento</span>
                    <strong>${i(t.rif||"Sin documento")}</strong>
                </article>
                <article class="clientes-ficha-item">
                    <span>Tipo</span>
                    <strong>${i(t.tipo_label||"Cliente final")}</strong>
                </article>
                <article class="clientes-ficha-item">
                    <span>Telefono</span>
                    <strong>${i(t.telefono||"Sin telefono")}</strong>
                </article>
                <article class="clientes-ficha-item">
                    <span>Correo</span>
                    <strong>${i(t.email||"Sin correo")}</strong>
                </article>
                <article class="clientes-ficha-item">
                    <span>Limite de credito</span>
                    <strong>${i(v(t.limite_credito||0,"USD"))}</strong>
                </article>
                <article class="clientes-ficha-item">
                    <span>Sucursal</span>
                    <strong>${i(t.sucursal_label||"Todas")}</strong>
                </article>
                <article class="clientes-ficha-item clientes-ficha-item-wide">
                    <span>Direccion fiscal</span>
                    <strong>${i(t.direccion_fiscal||"Sin direccion registrada")}</strong>
                </article>
            </div>
        </section>
    `,st=t=>`
        <section class="clientes-detail-section clientes-detail-summary-pane">
            <div class="clientes-detail-section-head">
                <div>
                    <p class="page-kicker mb-1">Resumen</p>
                    <h3 class="mb-0">Vista comercial del cliente</h3>
                </div>
            </div>
            <div class="clientes-summary-grid">
                <article class="clientes-summary-card">
                    <span>Compras emitidas</span>
                    <strong>${i(String(t.sales_count||0))}</strong>
                    <small>${i(v(t.total_facturado||0,"VES"))}</small>
                </article>
                <article class="clientes-summary-card">
                    <span>Creditos vigentes</span>
                    <strong>${i(String(t.creditos_abiertos_count||0))}</strong>
                    <small>${i(v(t.saldo_pendiente||0,"USD"))}</small>
                </article>
                <article class="clientes-summary-card">
                    <span>Abonado a credito</span>
                    <strong>${i(v(t.abonado_credito_usd||0,"USD"))}</strong>
                    <small>Total credito ${i(v(t.total_credito_usd||0,"USD"))}</small>
                </article>
                <article class="clientes-summary-card">
                    <span>Ultimo pago</span>
                    <strong>${i(t.ultimo_pago_at?B(t.ultimo_pago_at):"Sin pagos")}</strong>
                    <small>${t.dias_desde_ultimo_pago!==null?`${i(z(t.dias_desde_ultimo_pago))} dias`:t.ultima_compra_at?`Ult. compra ${i(B(t.ultima_compra_at))}`:"Sin actividad"}</small>
                </article>
            </div>
        </section>
    `,nt=t=>{const e=t.whatsapp_available?`<a class="btn btn-sm master-action-btn clientes-action-btn-whatsapp" href="${i(t.whatsapp_url)}" target="_blank" rel="noopener noreferrer" title="Escribir por WhatsApp" aria-label="Escribir por WhatsApp"><i class="bi bi-whatsapp" aria-hidden="true"></i></a>`:"",a=ie(t.telefono),n=$e(t.email);return`
            <div class="clientes-detail-hero">
                <div class="clientes-detail-hero-main">
                    <div class="clientes-detail-hero-copy">
                        <div class="clientes-detail-hero-top">
                            <span class="page-kicker mb-1">Cliente</span>
                            ${ae(t)}
                        </div>
                        <h2 class="clientes-detail-name">${i(t.razon_social||"Cliente")}</h2>
                        <div class="clientes-detail-meta">
                            <span class="master-code-chip"><i class="bi bi-upc-scan" aria-hidden="true"></i>${i(t.rif||"Sin documento")}</span>
                            ${t.telefono?`<a class="clientes-detail-chip" href="${i(t.whatsapp_url||a||"#")}" ${t.whatsapp_url?'target="_blank" rel="noopener noreferrer"':'target="_top'}"><i class="bi bi-telephone-fill" aria-hidden="true"></i>${i(t.telefono)}</a>`:""}
                            ${t.email?`<a class="clientes-detail-chip" href="${i(n)}" target="_top"><i class="bi bi-envelope-fill" aria-hidden="true"></i>${i(t.email)}</a>`:""}
                            ${t.sucursal_label?`<span class="clientes-detail-chip"><i class="bi bi-building" aria-hidden="true"></i>${i(t.sucursal_label)}</span>`:""}
                        </div>
                    </div>

                    <div class="clientes-detail-actions">
                        <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-client-edit-current" title="Editar cliente" aria-label="Editar cliente">
                            <i class="bi bi-pencil-square" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="btn btn-sm master-action-btn ${t.activo?"master-action-btn-delete":"clientes-action-btn-restore"} js-client-toggle-current" data-id="${t.id}" data-active="${t.activo?"1":"0"}" title="${t.activo?"Desactivar cliente":"Reactivar cliente"}" aria-label="${t.activo?"Desactivar cliente":"Reactivar cliente"}">
                            <i class="bi ${t.activo?"bi-person-dash":"bi-person-check"}" aria-hidden="true"></i>
                        </button>
                        ${e}
                    </div>
                </div>
            </div>
        `},rt=t=>{const e=t?.customer||{},a=t?.summary||{},n=t?.sections?.sales||{rows:[],pagination:{}},r=t?.sections?.credits||{rows:[],pagination:{},estado:"todos"},c=t?.sections?.payments||{rows:[],pagination:{}},m=ve(s.initialFocus),h=(u,$,S)=>`
            <li class="nav-item" role="presentation">
                <button
                    type="button"
                    class="nav-link js-client-detail-tab ${m===u?"active":""}"
                    data-tab="${u}"
                    aria-selected="${m===u?"true":"false"}"
                >
                    <i class="bi ${S}" aria-hidden="true"></i>
                    <span>${$}</span>
                </button>
            </li>
        `,f=u=>`tab-pane fade clientes-detail-tab-pane ${m===u?"show active":""}`;return`
            <div class="clientes-detail-tabs-shell">
                <div class="product-form-tabs-wrap clientes-detail-tabs-wrap">
                    <ul class="nav nav-tabs product-form-tabs clientes-detail-tabs" role="tablist" aria-label="Secciones del cliente">
                        ${h("resumen","Resumen","bi-grid")}
                        ${h("compras","Compras","bi-bag")}
                        ${h("creditos","Creditos","bi-credit-card-2-front")}
                        ${h("pagos","Pagos","bi-cash-stack")}
                        ${h("ficha","Ficha","bi-person-vcard")}
                    </ul>
                </div>
                <div class="tab-content product-form-tab-content clientes-detail-tab-content">
                    <section class="${f("resumen")}" data-client-detail-tab-panel="resumen">
                        <div class="clientes-detail-tab-pane-scroll">
                            ${st(a)}
                        </div>
                    </section>
                    <section class="${f("compras")}" data-client-detail-tab-panel="compras">
                        <div class="clientes-detail-tab-pane-scroll">
                            <div class="clientes-detail-section-head">
                                <div>
                                    <p class="page-kicker mb-1">Compras</p>
                                    <h3 class="mb-0">Historial de compras del cliente</h3>
                                </div>
                            </div>
                            <div class="clientes-section-stack">
                                ${ne(n.rows||[],"sales")}
                            </div>
                            <div class="master-pagination clientes-section-pagination js-client-section-pagination" data-scope="sales">
                                ${K(n.pagination||{},"sales")}
                            </div>
                        </div>
                    </section>
                    <section class="${f("creditos")}" data-client-detail-tab-panel="creditos">
                        <div class="clientes-detail-tab-pane-scroll">
                            <div class="clientes-detail-section-head">
                                <div>
                                    <p class="page-kicker mb-1">Creditos</p>
                                    <h3 class="mb-0">Vigentes, pagados y anulados</h3>
                                </div>
                                <div class="clientes-filter-pills" role="group" aria-label="Filtrar creditos">
                                    ${["todos","vigente","pagado","anulada"].map(u=>`
                                        <button type="button" class="clientes-filter-pill ${u===(r.estado||"todos")?"is-active":""} js-client-credit-filter" data-status="${u}">
                                            ${u==="todos"?"Todos":u==="vigente"?"Vigentes":u==="pagado"?"Pagados":"Anulados"}
                                        </button>
                                    `).join("")}
                                </div>
                            </div>
                            <div class="clientes-section-stack">
                                ${ne(r.rows||[],"credits")}
                            </div>
                            <div class="master-pagination clientes-section-pagination js-client-section-pagination" data-scope="credits">
                                ${K(r.pagination||{},"credits")}
                            </div>
                        </div>
                    </section>
                    <section class="${f("pagos")}" data-client-detail-tab-panel="pagos">
                        <div class="clientes-detail-tab-pane-scroll">
                            <div class="clientes-detail-section-head">
                                <div>
                                    <p class="page-kicker mb-1">Pagos y Abonos</p>
                                    <h3 class="mb-0">Linea de tiempo de cobranzas</h3>
                                </div>
                            </div>
                            <div class="clientes-section-stack">
                                ${ne(c.rows||[],"payments")}
                            </div>
                            <div class="master-pagination clientes-section-pagination js-client-section-pagination" data-scope="payments">
                                ${K(c.pagination||{},"payments")}
                            </div>
                        </div>
                    </section>
                    <section class="${f("ficha")}" data-client-detail-tab-panel="ficha">
                        <div class="clientes-detail-tab-pane-scroll">
                            ${it(e)}
                        </div>
                    </section>
                </div>
            </div>
        `},re=({openModal:t=!1}={})=>{const e=s.detail;if(!e||typeof e!="object"){se();return}const a=nt(e.customer||{}),n=rt(e);o.detailEmpty instanceof HTMLElement&&o.detailEmpty.classList.add("d-none"),o.detailShell instanceof HTMLElement&&o.detailShell.classList.remove("d-none"),o.detailHeader instanceof HTMLElement&&(o.detailHeader.innerHTML=a),o.detailBody instanceof HTMLElement&&(o.detailBody.innerHTML=n),L.title instanceof HTMLElement&&(L.title.textContent=p(e?.customer?.razon_social||"Cliente 360")),L.header instanceof HTMLElement&&(L.header.innerHTML=a),L.body instanceof HTMLElement&&(L.body.innerHTML=n),t&&Y&&Y.show(),window.requestAnimationFrame(()=>{U(),F()&&oe(s.initialFocus)})},oe=t=>{const e=ve(t);s.initialFocus=e,[o.detailBody,L.body].forEach(a=>{if(!(a instanceof HTMLElement))return;a.querySelectorAll(".js-client-detail-tab[data-tab]").forEach(r=>{if(!(r instanceof HTMLButtonElement))return;const c=p(r.dataset.tab||"")===e;r.classList.toggle("active",c),r.setAttribute("aria-selected",c?"true":"false")}),a.querySelectorAll("[data-client-detail-tab-panel]").forEach(r=>{if(!(r instanceof HTMLElement))return;const c=p(r.dataset.clientDetailTabPanel||"")===e;r.classList.toggle("show",c),r.classList.toggle("active",c)}),a.scrollTo?.({top:0,behavior:"auto"});const n=a.querySelector(".clientes-detail-tab-pane.show.active .clientes-detail-tab-pane-scroll");n instanceof HTMLElement&&n.scrollTo({top:0,behavior:"auto"})})},U=()=>{g.querySelectorAll("[data-id]").forEach(e=>{if(!(e instanceof HTMLElement)||!e.matches(".clientes-table-row, .clientes-mobile-card"))return;const a=Number(e.dataset.id||0)===Number(s.selectedCustomerId||0);e.classList.toggle("is-selected",a),e.dataset.selected=a?"1":"0"})},ce=t=>{const e=Number(t||0);s.selectedCustomerId=e>0?e:0,U()},Ee=()=>{if(!(l.branch instanceof HTMLSelectElement))return;const t=Array.isArray(s.options?.sucursales)?s.options.sucursales:[];l.branch.innerHTML=['<option value="">Todas</option>'].concat(t.map(e=>`<option value="${Number(e.id||0)}">${i(e.label||e.nombre||"Sucursal")}</option>`)).join("")},Te=t=>({rif:l.rif,razon_social:l.name,telefono:l.phone,email:l.email,tipo:l.type,limite_credito:l.limit,sucursal_id:l.branch,direccion_fiscal:l.address,activo:l.active})[t]||null,Le=async()=>{if(_.options)try{const t=await fetch(_.options,{headers:{Accept:"application/json","X-Requested-With":"XMLHttpRequest"}});if(!t.ok)throw new Error("options_error");const e=await t.json();s.options=e?.data||{},Ee()}catch{s.options={sucursales:[]},Ee()}},q=async({preservePage:t=!0,forceDetail:e=!1}={})=>{s.requestToken+=1;const a=s.requestToken;s.loadingList=!0,et();try{const n=new URLSearchParams;n.set("page",String(s.page)),n.set("per_page",String(s.perPage)),s.search&&n.set("q",s.search),s.status&&n.set("estado",s.status),s.debt&&n.set("deuda",s.debt);const r=await fetch(`${_.list}?${n.toString()}`,{headers:{Accept:"application/json","X-Requested-With":"XMLHttpRequest"}});if(!r.ok)throw new Error("list_error");const c=await r.json();if(a!==s.requestToken)return;const m=Array.isArray(c.rows)?c.rows:[];s.rows=new Map(m.map(u=>[Number(u.id||0),u])),tt(m),at(m),_e(c.summary||{}),o.pagination instanceof HTMLElement&&(o.pagination.innerHTML=K(c.pagination||{},"list"));const h=Number(s.selectedCustomerId||0),f=h>0&&s.rows.has(h);m.length?f?F()&&(e||!s.detail||Number(s.detail?.customer?.id||0)!==h)?await Me(h,{forceReload:!0,openModal:!0}):U():(s.selectedCustomerId=0,F()&&Y?.hide(),U()):(s.selectedCustomerId=0,s.detail=null,se("No hay clientes que coincidan con los filtros actuales."))}catch{o.tbody instanceof HTMLElement&&(o.tbody.innerHTML='<tr><td colspan="6" class="py-4 text-danger">Error cargando clientes.</td></tr>'),o.mobileCards instanceof HTMLElement&&(o.mobileCards.innerHTML='<div class="products-mobile-empty text-danger">Error cargando clientes.</div>'),o.pagination instanceof HTMLElement&&(o.pagination.innerHTML=""),_e({})}finally{s.loadingList=!1}},Me=async(t,{forceReload:e=!1,openModal:a=!1}={})=>{const n=Number(t||0);if(n<=0||!_.show)return;if(!e&&Number(s.detail?.customer?.id||0)===n){re({openModal:a});return}s.detailRequestToken+=1;const r=s.detailRequestToken;if(s.selectedCustomerId=n,U(),o.detailEmpty instanceof HTMLElement){o.detailEmpty.classList.remove("d-none");const c=o.detailEmpty.querySelector("p");c instanceof HTMLElement&&(c.textContent="Cargando detalle del cliente seleccionado...")}try{const c=await fetch(A(_.show,n),{headers:{Accept:"application/json","X-Requested-With":"XMLHttpRequest"}});if(!c.ok)throw new Error("detail_error");const m=await c.json();if(r!==s.detailRequestToken)return;s.detail=m?.data||null,s.creditsState=p(s.detail?.sections?.credits?.estado||"todos")||"todos",re({openModal:a})}catch{s.detail=null,se("No se pudo cargar el detalle del cliente."),M("error","No se pudo cargar el detalle del cliente.")}},He=async(t,e=1)=>{const a=Number(s.selectedCustomerId||0);if(a<=0||!s.detail)return;const r={sales:{url:A(_.sales,a),perPage:s.detail?.sections?.sales?.pagination?.per_page||5,assign:c=>{s.detail.sections.sales=c}},credits:{url:A(_.credits,a),perPage:s.detail?.sections?.credits?.pagination?.per_page||5,assign:c=>{s.detail.sections.credits=c,s.creditsState=p(c?.estado||s.creditsState||"todos")||"todos"},extraParams:()=>({estado:s.creditsState||"todos"})},payments:{url:A(_.payments,a),perPage:s.detail?.sections?.payments?.pagination?.per_page||6,assign:c=>{s.detail.sections.payments=c}}}[t];if(r)try{const c=new URLSearchParams;c.set("page",String(e)),c.set("per_page",String(r.perPage));const m=typeof r.extraParams=="function"?r.extraParams():{};Object.entries(m||{}).forEach(([u,$])=>{$!=null&&String($)!==""&&c.set(u,String($))});const h=await fetch(`${r.url}?${c.toString()}`,{headers:{Accept:"application/json","X-Requested-With":"XMLHttpRequest"}});if(!h.ok)throw new Error("section_error");const f=await h.json();r.assign(f?.data||{}),re({openModal:F()}),F()&&oe(ge(t))}catch{M("error","No se pudo actualizar esa seccion del cliente.")}},ke=async(t,{focus:e="overview"}={})=>{const a=Number(s.selectedCustomerId||0),n=Number(t||0);if(a<=0||n<=0)return;s.saleDetailToken+=1;const r=s.saleDetailToken;E.title instanceof HTMLElement&&(E.title.textContent="Detalle de compra"),E.body instanceof HTMLElement&&(E.body.innerHTML='<div class="py-4 text-muted">Cargando detalle de compra...</div>'),Ue?.show();try{const c=fe(_.saleDetail,{__customer__:a,__sale__:n}),m=await fetch(c,{headers:{Accept:"application/json","X-Requested-With":"XMLHttpRequest"}});if(!m.ok)throw new Error("sale_detail_error");const h=await m.json();if(r!==s.saleDetailToken)return;const f=h?.data||{},u=f.sale||{},$=Array.isArray(f.items)?f.items:[],S=Array.isArray(f.payments)?f.payments:[],P=Array.isArray(f.documents)?f.documents:[],R=Array.isArray(f.notes)?f.notes:[],N=f.credit||null;E.title instanceof HTMLElement&&(E.title.textContent=p(u.documento_numero||"Detalle de compra")),E.body instanceof HTMLElement&&(E.body.innerHTML=`
                    <div class="clientes-modal-summary">
                        <article class="clientes-summary-card">
                            <span>Estado</span>
                            <strong>${i(u.estado_label||u.estado||"Sin estado")}</strong>
                            <small>${i(j(u.fecha))}</small>
                        </article>
                        <article class="clientes-summary-card">
                            <span>Total</span>
                            <strong>${i(v(u.total||0,u.moneda||"VES"))}</strong>
                            <small>${i(u.tipo_documento||"ticket")}</small>
                        </article>
                        <article class="clientes-summary-card">
                            <span>Sucursal</span>
                            <strong>${i(u.sucursal_label||"Sin sucursal")}</strong>
                            <small>${i(u.usuario_label||"Sistema")}</small>
                        </article>
                        ${N?`
                            <article class="clientes-summary-card">
                                <span>Credito</span>
                                <strong>${i(v(N.saldo_usd||0,"USD"))}</strong>
                                <small>${i(N.estado_label||N.estado||"Vigente")}</small>
                            </article>
                        `:""}
                    </div>

                    <div class="clientes-modal-actions">
                        ${u.can_print?`<button type="button" class="btn page-btn-primary btn-icon-only js-client-sale-print" data-sale-id="${u.id}" data-sale-doc="${i(u.documento_numero||"#"+u.id)}" title="Reimprimir ticket" aria-label="Reimprimir ticket"><i class="bi bi-printer" aria-hidden="true"></i></button>`:""}
                    </div>

                    <section class="clientes-modal-section" data-sale-focus="overview">
                        <div class="clientes-detail-section-head">
                            <div>
                                <p class="page-kicker mb-1">Compra</p>
                                <h3 class="mb-0">Resumen</h3>
                            </div>
                        </div>
                        <div class="clientes-ficha-grid">
                            <article class="clientes-ficha-item">
                                <span>Cliente</span>
                                <strong>${i(u.cliente_nombre||"Cliente")}</strong>
                            </article>
                            <article class="clientes-ficha-item">
                                <span>Documento</span>
                                <strong>${i(u.cliente_rif||"Sin documento")}</strong>
                            </article>
                            <article class="clientes-ficha-item">
                                <span>Subtotal</span>
                                <strong>${i(v(u.subtotal||0,u.moneda||"VES"))}</strong>
                            </article>
                            <article class="clientes-ficha-item">
                                <span>IVA</span>
                                <strong>${i(v(u.iva||0,u.moneda||"VES"))}</strong>
                            </article>
                            <article class="clientes-ficha-item">
                                <span>IGTF</span>
                                <strong>${i(v(u.igtf||0,u.moneda||"VES"))}</strong>
                            </article>
                        </div>
                    </section>

                    <section class="clientes-modal-section">
                        <div class="clientes-detail-section-head">
                            <div>
                                <p class="page-kicker mb-1">Items</p>
                                <h3 class="mb-0">Detalle de articulos</h3>
                            </div>
                        </div>
                        <div class="clientes-section-stack">
                            ${$.length?$.map(b=>`
                                <article class="clientes-history-card">
                                    <div class="clientes-history-card-head">
                                        <div>
                                            <strong>${i(b.descripcion||"Item")}</strong>
                                            <span class="clientes-history-meta">${i(b.sku||"Sin SKU")}</span>
                                        </div>
                                        <span class="products-mobile-chip"><i class="bi bi-box-seam" aria-hidden="true"></i>${i(String(b.cantidad||0))}</span>
                                    </div>
                                    <div class="clientes-history-grid">
                                        <span><strong>Unitario:</strong> ${i(v(b.precio_unitario||0,u.moneda||"VES",4))}</span>
                                        <span><strong>Total:</strong> ${i(v(b.total||0,u.moneda||"VES"))}</span>
                                        <span><strong>Total USD:</strong> ${i(v(b.total_usd||0,"USD"))}</span>
                                    </div>
                                </article>
                            `).join(""):'<div class="clientes-section-empty">Esta compra no tiene items cargados.</div>'}
                        </div>
                    </section>

                    <section class="clientes-modal-section" data-sale-focus="payments">
                        <div class="clientes-detail-section-head">
                            <div>
                                <p class="page-kicker mb-1">Pagos</p>
                                <h3 class="mb-0">Cobros de la compra</h3>
                            </div>
                        </div>
                        <div class="clientes-section-stack">
                            ${S.length?S.map(b=>`
                                <article class="clientes-history-card clientes-payment-card">
                                    <div class="clientes-history-card-head">
                                        <div>
                                            <strong>${i(b.metodo_pago||"Pago")}</strong>
                                            <span class="clientes-history-meta">${i(j(b.fecha))}</span>
                                        </div>
                                        <span class="table-status ${b.tipo_movimiento==="cambio"?"is-neutral":"is-success"}">${i(b.tipo_label||b.tipo_movimiento||"Pago")}</span>
                                    </div>
                                    <div class="clientes-history-grid">
                                        <span><strong>Monto:</strong> ${i(v(b.monto||0,b.moneda||"VES"))}</span>
                                        <span><strong>Referencia:</strong> ${i(b.referencia||"N/D")}</span>
                                    </div>
                                </article>
                            `).join(""):'<div class="clientes-section-empty">Esta compra no tiene pagos registrados.</div>'}
                        </div>
                    </section>

                    <section class="clientes-modal-section">
                        <div class="clientes-detail-section-head">
                            <div>
                                <p class="page-kicker mb-1">Documentos</p>
                                <h3 class="mb-0">Fiscales y notas</h3>
                            </div>
                        </div>
                        <div class="clientes-section-stack">
                            ${P.length?P.map(b=>`
                                <article class="clientes-history-card">
                                    <div class="clientes-history-card-head">
                                        <div>
                                            <strong>${i(b.correlativo||"Documento #"+b.id)}</strong>
                                            <span class="clientes-history-meta">${i(b.emitido_at?j(b.emitido_at):"Sin emision")}</span>
                                        </div>
                                        <span class="table-status ${b.estado==="emitido"?"is-success":b.estado==="anulado"?"is-danger":"is-warning"}">${i(b.estado||"pendiente")}</span>
                                    </div>
                                    <div class="clientes-history-grid">
                                        <span><strong>Tipo:</strong> ${i(b.tipo||"ticket")}</span>
                                        <span><strong>PDF:</strong> ${b.archivo_pdf?"Disponible":"No generado"}</span>
                                    </div>
                                </article>
                            `).join(""):'<div class="clientes-section-empty">No hay documentos fiscales registrados para esta compra.</div>'}

                            ${R.length?R.map(b=>`
                                <article class="clientes-history-card">
                                    <div class="clientes-history-card-head">
                                        <div>
                                            <strong>${i(b.motivo||"Nota #"+b.id)}</strong>
                                            <span class="clientes-history-meta">${i(b.fecha_operacion?j(b.fecha_operacion):"Sin fecha")}</span>
                                        </div>
                                        <span class="table-status ${b.estado==="anulada"?"is-danger":"is-warning"}">${i(b.tipo||"nota")}</span>
                                    </div>
                                    <div class="clientes-history-grid">
                                        <span><strong>Monto:</strong> ${i(v(b.monto||0,b.moneda||"VES"))}</span>
                                        <span><strong>Categoria:</strong> ${i(b.categoria||"General")}</span>
                                    </div>
                                </article>
                            `).join(""):""}
                        </div>
                    </section>
                `,e==="payments"&&window.requestAnimationFrame(()=>{const b=E.body?.querySelector('[data-sale-focus="payments"]');b instanceof HTMLElement&&E.body instanceof HTMLElement&&E.body.scrollTo({top:b.offsetTop-16,behavior:"smooth"})}))}catch{E.body instanceof HTMLElement&&(E.body.innerHTML='<div class="py-4 text-danger">No se pudo cargar el detalle de la compra.</div>')}},ot=async t=>{const e=Number(s.selectedCustomerId||0),a=Number(t||0);if(e<=0||a<=0)return;s.creditDetailToken+=1;const n=s.creditDetailToken;k.title instanceof HTMLElement&&(k.title.textContent="Detalle de credito"),k.body instanceof HTMLElement&&(k.body.innerHTML='<div class="py-4 text-muted">Cargando detalle de credito...</div>'),Re?.show();try{const r=fe(_.creditDetail,{__customer__:e,__credit__:a}),c=await fetch(r,{headers:{Accept:"application/json","X-Requested-With":"XMLHttpRequest"}});if(!c.ok)throw new Error("credit_detail_error");const m=await c.json();if(n!==s.creditDetailToken)return;const h=m?.data||{},f=h.credit||{},u=Array.isArray(h.abonos)?h.abonos:[],$=Array.isArray(h.items)?h.items:[];k.title instanceof HTMLElement&&(k.title.textContent=p(f.documento_numero||"Detalle de credito")),k.body instanceof HTMLElement&&(k.body.innerHTML=`
                    <div class="clientes-modal-summary">
                        <article class="clientes-summary-card">
                            <span>Estado</span>
                            <strong>${i(f.estado_label||f.estado||"Vigente")}</strong>
                            <small>${i(j(f.emitida_en||f.venta_fecha))}</small>
                        </article>
                        <article class="clientes-summary-card">
                            <span>Total</span>
                            <strong>${i(v(f.total_usd||0,"USD"))}</strong>
                            <small>Venta ${i(f.documento_numero||"N/D")}</small>
                        </article>
                        <article class="clientes-summary-card">
                            <span>Abonado</span>
                            <strong>${i(v(f.abonado_usd||0,"USD"))}</strong>
                            <small>Inicial ${i(v(f.abono_inicial_usd||0,"USD"))}</small>
                        </article>
                        <article class="clientes-summary-card">
                            <span>Saldo</span>
                            <strong>${i(v(f.saldo_usd||0,"USD"))}</strong>
                            <small>${f.dias_desde_ultimo_pago!==null?`${i(z(f.dias_desde_ultimo_pago))} dias sin abono`:"Sin mora activa"}</small>
                        </article>
                    </div>

                    <div class="clientes-modal-actions">
                        ${f.whatsapp_available?`<a class="btn page-btn-primary btn-icon-only clientes-action-btn-whatsapp" href="${i(f.whatsapp_url||"#")}" target="_blank" rel="noopener noreferrer" title="Escribir por WhatsApp" aria-label="Escribir por WhatsApp"><i class="bi bi-whatsapp" aria-hidden="true"></i></a>`:""}
                    </div>

                    <section class="clientes-modal-section">
                        <div class="clientes-detail-section-head">
                            <div>
                                <p class="page-kicker mb-1">Credito</p>
                                <h3 class="mb-0">Ficha de la cuenta</h3>
                            </div>
                        </div>
                        <div class="clientes-ficha-grid">
                            <article class="clientes-ficha-item">
                                <span>Cliente</span>
                                <strong>${i(f.cliente_nombre||"Cliente")}</strong>
                            </article>
                            <article class="clientes-ficha-item">
                                <span>Documento</span>
                                <strong>${i(f.cliente_rif||"Sin documento")}</strong>
                            </article>
                            <article class="clientes-ficha-item">
                                <span>Telefono</span>
                                <strong>${i(f.cliente_telefono||"Sin telefono")}</strong>
                            </article>
                            <article class="clientes-ficha-item">
                                <span>Sucursal</span>
                                <strong>${i(f.sucursal_label||"Sin sucursal")}</strong>
                            </article>
                        </div>
                    </section>

                    <section class="clientes-modal-section">
                        <div class="clientes-detail-section-head">
                            <div>
                                <p class="page-kicker mb-1">Abonos</p>
                                <h3 class="mb-0">Historial de pagos</h3>
                            </div>
                        </div>
                        <div class="clientes-section-stack">
                            ${u.length?u.map(S=>`
                                <article class="clientes-history-card clientes-payment-card">
                                    <div class="clientes-history-card-head">
                                        <div>
                                            <strong>${i(S.metodo_pago||"Abono")}</strong>
                                            <span class="clientes-history-meta">${i(j(S.fecha))}</span>
                                        </div>
                                        <span class="table-status is-warning">Abono</span>
                                    </div>
                                    <div class="clientes-history-grid">
                                        <span><strong>Monto VES:</strong> ${i(v(S.monto_ves||S.monto||0,"VES"))}</span>
                                        <span><strong>Equiv. USD:</strong> ${i(v(S.monto_usd_equivalente||0,"USD"))}</span>
                                        <span><strong>Referencia:</strong> ${i(S.referencia||"N/D")}</span>
                                    </div>
                                </article>
                            `).join(""):'<div class="clientes-section-empty">Este credito aun no tiene abonos registrados.</div>'}
                        </div>
                    </section>

                    <section class="clientes-modal-section">
                        <div class="clientes-detail-section-head">
                            <div>
                                <p class="page-kicker mb-1">Items</p>
                                <h3 class="mb-0">Articulos financiados</h3>
                            </div>
                        </div>
                        <div class="clientes-section-stack">
                            ${$.length?$.map(S=>`
                                <article class="clientes-history-card">
                                    <div class="clientes-history-card-head">
                                        <div>
                                            <strong>${i(S.descripcion||"Item")}</strong>
                                            <span class="clientes-history-meta">${i(S.sku||"Sin SKU")}</span>
                                        </div>
                                        <span class="products-mobile-chip"><i class="bi bi-box-seam" aria-hidden="true"></i>${i(String(S.cantidad||0))}</span>
                                    </div>
                                    <div class="clientes-history-grid">
                                        <span><strong>Total VES:</strong> ${i(v(S.total||0,"VES"))}</span>
                                        <span><strong>Total USD:</strong> ${i(v(S.total_usd||0,"USD"))}</span>
                                    </div>
                                </article>
                            `).join(""):'<div class="clientes-section-empty">No hay items asociados a este credito.</div>'}
                        </div>
                    </section>
                `)}catch{k.body instanceof HTMLElement&&(k.body.innerHTML='<div class="py-4 text-danger">No se pudo cargar el detalle del credito.</div>')}},J=()=>{Object.entries(l.errors).forEach(([t,e])=>{e instanceof HTMLElement&&(e.textContent="");const a=Te(t);a instanceof HTMLElement&&a.classList.remove("is-invalid")})},je=(t=null)=>{if(J(),!(l.form instanceof HTMLFormElement))return;const e=t&&typeof t=="object"?t:null;l.id instanceof HTMLInputElement&&(l.id.value=e?String(e.id||""):""),l.rif instanceof HTMLInputElement&&(l.rif.value=e?p(e.rif):""),l.name instanceof HTMLInputElement&&(l.name.value=e?p(e.razon_social):""),l.phone instanceof HTMLInputElement&&(l.phone.value=e?p(e.telefono):""),l.email instanceof HTMLInputElement&&(l.email.value=e?p(e.email):""),l.type instanceof HTMLSelectElement&&(l.type.value=e&&p(e.tipo||"final")||"final"),l.limit instanceof HTMLInputElement&&(l.limit.value=e?String(e.limite_credito??""):""),l.branch instanceof HTMLSelectElement&&(l.branch.value=e&&e.sucursal_id?String(e.sucursal_id):""),l.address instanceof HTMLTextAreaElement&&(l.address.value=e?p(e.direccion_fiscal):""),l.active instanceof HTMLInputElement&&(l.active.checked=e?!!e.activo:!0),l.title instanceof HTMLElement&&(l.title.textContent=e?"Actualizar cliente":"Nuevo cliente")},ct=()=>{je(null),Z?.show(),window.setTimeout(()=>{l.rif instanceof HTMLInputElement&&l.rif.focus()},180)},we=t=>{const e=Number(t||0)===Number(s.detail?.customer?.id||0)?s.detail?.customer:s.rows.get(Number(t||0));if(!e){M("warning","No se encontro el cliente seleccionado.");return}je(e),Z?.show(),window.setTimeout(()=>{l.name instanceof HTMLInputElement&&l.name.focus()},180)},lt=(t={})=>{J(),Object.entries(t||{}).forEach(([e,a])=>{const n=Te(e),r=l.errors[e],c=Array.isArray(a)?String(a[0]||""):String(a||"");n instanceof HTMLElement&&n.classList.add("is-invalid"),r instanceof HTMLElement&&(r.textContent=c)})},dt=async()=>{if(!(l.form instanceof HTMLFormElement))return;J();const t=Number(l.id instanceof HTMLInputElement?l.id.value:0)||0,e=t>0?A(_.update,t):_.store,a=t>0?"PUT":"POST",n={rif:p(l.rif?.value||""),razon_social:p(l.name?.value||""),telefono:p(l.phone?.value||""),email:p(l.email?.value||""),tipo:p(l.type?.value||"final")||"final",limite_credito:p(l.limit?.value||""),sucursal_id:p(l.branch?.value||""),direccion_fiscal:p(l.address?.value||""),activo:l.active instanceof HTMLInputElement?l.active.checked:!0};l.submit instanceof HTMLButtonElement&&(l.submit.disabled=!0);try{const r=await fetch(e,{method:a,headers:{Accept:"application/json","Content-Type":"application/json","X-CSRF-TOKEN":Q,"X-Requested-With":"XMLHttpRequest"},body:JSON.stringify(n)}),c=await r.json().catch(()=>({}));if(r.status===422){lt(c?.errors||{});return}if(!r.ok||!c?.ok)throw new Error(c?.message||"save_error");M("success",c?.message||"Cliente guardado correctamente."),s.selectedCustomerId=Number(c?.data?.id||t||0),s.detail=c?.data?{customer:c.data,summary:s.detail?.summary||{},sections:s.detail?.sections||{sales:{rows:[],pagination:{}},credits:{rows:[],pagination:{},estado:"todos"},payments:{rows:[],pagination:{}}}}:s.detail,Z?.hide(),await q({forceDetail:!0})}catch(r){M("error",r instanceof Error?r.message:"No se pudo guardar el cliente.")}finally{l.submit instanceof HTMLButtonElement&&(l.submit.disabled=!1)}},Ce=async(t,e)=>{const a=Number(t||0);if(a<=0)return;const n=Number(s.detail?.customer?.id||0)===a?s.detail.customer:s.rows.get(a),r=!!Number(e||0);if(r?await Oe({title:"Desactivar cliente",text:`Se desactivara ${p(n?.razon_social||"el cliente")} y seguira conservando todo su historial comercial.`,confirmButtonText:"Desactivar"}):await We({title:"Reactivar cliente",text:`Se reactivara ${p(n?.razon_social||"el cliente")} para que vuelva a estar disponible en operaciones.`,confirmButtonText:"Reactivar",confirmButtonColor:"#16a34a"}))try{const m=await fetch(A(_.state,a),{method:"POST",headers:{Accept:"application/json","Content-Type":"application/json","X-CSRF-TOKEN":Q,"X-Requested-With":"XMLHttpRequest"},body:JSON.stringify({activo:!r})}),h=await m.json().catch(()=>({}));if(!m.ok||!h?.ok)throw new Error(h?.message||"state_error");M("success",h?.message||"Estado del cliente actualizado."),s.selectedCustomerId=a,s.detail=null,await q({forceDetail:!0})}catch(m){M("error",m instanceof Error?m.message:"No se pudo actualizar el estado del cliente.")}},w=(t,e="info")=>{d.status instanceof HTMLElement&&(d.status.textContent=String(t||""),d.status.classList.remove("is-error","is-success"),e==="error"&&d.status.classList.add("is-error"),e==="success"&&d.status.classList.add("is-success"))},G=()=>{d.active=!1,d.wrap instanceof HTMLElement&&d.wrap.classList.remove("is-scanning"),d.timer&&(window.clearTimeout(d.timer),d.timer=null),d.stream&&(d.stream.getTracks().forEach(t=>t.stop()),d.stream=null),d.video instanceof HTMLVideoElement&&(d.video.pause(),d.video.srcObject=null)},De=()=>{if(!("BarcodeDetector"in window)){d.detector=null;return}try{d.detector=new window.BarcodeDetector({formats:["qr_code","code_128","code_39","code_93","codabar","ean_13","ean_8","upc_a","upc_e","itf","data_matrix","pdf417"]})}catch{d.detector=new window.BarcodeDetector}},pt=async()=>{if(!(d.camera instanceof HTMLSelectElement)||!navigator.mediaDevices?.enumerateDevices)return;const e=(await navigator.mediaDevices.enumerateDevices()).filter(a=>a.kind==="videoinput");d.camera.innerHTML=e.length?e.map((a,n)=>`<option value="${i(a.deviceId)}">${i(a.label||`Camara ${n+1}`)}</option>`).join(""):'<option value="">Sin camaras disponibles</option>'},qe=t=>{const e=p(t);e!==""&&(vt(),d.targetInput instanceof HTMLInputElement&&(d.targetInput.value=e,d.targetInput.dispatchEvent(new Event("input",{bubbles:!0})),d.targetInput.dispatchEvent(new Event("change",{bubbles:!0}))),w(`Codigo detectado: ${e}`,"success"),G(),me?.hide())},Ae=async()=>{if(!(!d.active||!d.detector||!(d.video instanceof HTMLVideoElement))){try{const t=await d.detector.detect(d.video);if(Array.isArray(t)&&t.length>0){const e=p(t[0]?.rawValue||"");if(e!==""){qe(e);return}}}catch{}d.timer=window.setTimeout(Ae,260)}},Ne=async()=>{if(!(d.video instanceof HTMLVideoElement)||!navigator.mediaDevices?.getUserMedia){w("Tu navegador no permite usar la camara desde esta vista.","error");return}G();try{const t=p(d.camera?.value||""),e=t?{video:{deviceId:{exact:t}},audio:!1}:{video:{facingMode:"environment"},audio:!1},a=await navigator.mediaDevices.getUserMedia(e);d.stream=a,d.video.srcObject=a,await d.video.play(),d.active=!0,d.wrap instanceof HTMLElement&&d.wrap.classList.add("is-scanning"),w("Escaneando... apunta la camara al codigo del cliente."),Ae()}catch{w("No se pudo iniciar la camara para escanear.","error")}},ut=async t=>{if(!("BarcodeDetector"in window)){w("Tu navegador no admite escaneo desde imagen.","error");return}if(De(),!d.detector){w("No se pudo preparar el detector de codigos.","error");return}try{const e=await createImageBitmap(t),a=await d.detector.detect(e);if(e.close?.(),!Array.isArray(a)||a.length===0){w("No se detecto ningun codigo en la imagen seleccionada.","error");return}const n=p(a[0]?.rawValue||"");if(n===""){w("No se detecto ningun codigo valido en la imagen.","error");return}qe(n)}catch{w("No se pudo procesar la imagen seleccionada.","error")}},Ie=()=>{const t=Ke();g.classList.toggle("is-search-scanner-enabled",t),o.searchScanner instanceof HTMLButtonElement&&(o.searchScanner.disabled=!t,o.searchScanner.setAttribute("aria-hidden",t?"false":"true"))},mt=()=>{s.searchTimeout&&window.clearTimeout(s.searchTimeout),s.searchTimeout=window.setTimeout(()=>{s.page=1,s.search=p(o.search?.value||""),q({forceDetail:!0})},260)},bt=(t,e)=>{const a=Math.max(1,Number(e||1));if(t==="list"){s.page=a,q({preservePage:!0});return}He(t,a),s.initialFocus=ge(t)},ft=()=>{o.refresh?.addEventListener("click",()=>{(async()=>(await Le(),await q({forceDetail:!0})))()}),o.create?.addEventListener("click",ct),o.search?.addEventListener("input",mt),o.statusFilter?.addEventListener("change",()=>{s.status=p(o.statusFilter?.value||"todos")||"todos",s.page=1,q({forceDetail:!0})}),o.debtFilter?.addEventListener("change",()=>{s.debt=p(o.debtFilter?.value||"todos")||"todos",s.page=1,q({forceDetail:!0})}),o.fullscreen?.addEventListener("click",()=>{const e=!s.fullscreen,a=Ge(e);Se(e,{applyLocal:!a})}),window.addEventListener("message",e=>{e.origin===window.location.origin&&e.data?.type===Ve&&Se(!!e.data?.active,{applyLocal:!1})}),o.searchScanner?.addEventListener("click",()=>{d.targetInput=o.search,me?.show()});const t=e=>{const a=e.target instanceof Element?e.target:null;if(!a)return;const n=a.closest("[data-pagination-scope][data-page]");if(n instanceof HTMLButtonElement){e.preventDefault(),bt(p(n.dataset.paginationScope||""),Number(n.dataset.page||1));return}const r=a.closest(".js-client-detail-tab[data-tab]");if(r instanceof HTMLButtonElement){const W=p(r.dataset.tab||"resumen");oe(W);return}const c=a.closest(".js-client-credit-filter[data-status]");if(c instanceof HTMLButtonElement){s.creditsState=p(c.dataset.status||"todos")||"todos",s.initialFocus="creditos",He("credits",1);return}const m=a.closest(".js-client-view[data-id]");if(m instanceof HTMLElement){const W=Number(m.dataset.id||0);s.initialFocus="resumen",ce(W),Me(W,{forceReload:Number(s.detail?.customer?.id||0)!==W,openModal:!0});return}const h=a.closest(".js-client-edit[data-id]");if(h instanceof HTMLElement){we(Number(h.dataset.id||0));return}if(a.closest(".js-client-edit-current")instanceof HTMLElement){we(Number(s.selectedCustomerId||0));return}const u=a.closest(".js-client-state[data-id]");if(u instanceof HTMLElement){Ce(u.dataset.id,u.dataset.active);return}const $=a.closest(".js-client-toggle-current[data-id]");if($ instanceof HTMLElement){Ce($.dataset.id,$.dataset.active);return}const S=a.closest(".js-client-sale-detail[data-sale-id]");if(S instanceof HTMLElement){ke(Number(S.dataset.saleId||0));return}const P=a.closest(".js-client-sale-print[data-sale-id]");if(P instanceof HTMLElement){Ye(Number(P.dataset.saleId||0),p(P.dataset.saleDoc||""));return}const R=a.closest(".js-client-print-option[data-format]");if(R instanceof HTMLButtonElement){Ze(p(R.dataset.format||"ticket_58mm"));return}const N=a.closest(".js-client-sale-payments[data-sale-id]");if(N instanceof HTMLElement){ke(Number(N.dataset.saleId||0),{focus:"payments"});return}const b=a.closest(".js-client-credit-detail[data-credit-id]");if(b instanceof HTMLElement){ot(Number(b.dataset.creditId||0));return}const Be=a.closest(".clientes-table-row[data-id]");if(Be instanceof HTMLElement&&!he(a)){ce(Number(Be.dataset.id||0));return}const Pe=a.closest(".clientes-mobile-card[data-id]");Pe instanceof HTMLElement&&!he(a)&&ce(Number(Pe.dataset.id||0))};g.addEventListener("click",t),C?.addEventListener("click",t),x?.addEventListener("click",t),H?.addEventListener("click",t),l.form?.addEventListener("submit",e=>{e.preventDefault(),dt()}),y instanceof HTMLElement&&y.addEventListener("hidden.bs.modal",J),H instanceof HTMLElement&&H.addEventListener("hidden.bs.modal",()=>{s.printBusy=!1,s.printSaleId=0,s.printSaleLabel="",X(),V("")}),T instanceof HTMLElement&&(T.addEventListener("shown.bs.modal",async()=>{De(),await pt(),w("Escaneando... apunta la camara al codigo del cliente."),await Ne()}),T.addEventListener("hidden.bs.modal",()=>{G(),d.file instanceof HTMLInputElement&&(d.file.value="")})),d.start?.addEventListener("click",()=>{Ne()}),d.stop?.addEventListener("click",G),d.file?.addEventListener("change",e=>{const n=(e.target instanceof HTMLInputElement?e.target:null)?.files?.[0];n&&ut(n)}),window.addEventListener("resize",Ie)},gt=async()=>{Ie(),ye(),await Le(),await q({forceDetail:!0})};ft(),gt()};document.readyState==="loading"?document.addEventListener("DOMContentLoaded",()=>le(document),{once:!0}):le(document);window.addEventListener("bis:app-content-mounted",()=>le(document));
