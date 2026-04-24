import{p as be}from"./scanner-sound-BmZHysXm.js";const _=(T=document)=>{Array.from(T.querySelectorAll("#seguridad-auditoria-app")).forEach(l=>{if(!(l instanceof HTMLElement)||l.dataset.securityAuditReady==="1")return;l.dataset.securityAuditReady="1";const j=String(l.dataset.isEmbed||"0")==="1"||window.self!==window.top,G="bis:frame-shell-fullscreen",J="bis:frame-shell-fullscreen-state",q="security-audit-local-fullscreen-open",Q=(e,t)=>String(e||"").replace("__id__",encodeURIComponent(String(t))),i=e=>{const t=document.createElement("div");return t.textContent=e==null?"":String(e),t.innerHTML},v=(e,t=0)=>Number(e||0).toLocaleString("es-VE",{minimumFractionDigits:t,maximumFractionDigits:t}),f={list:String(l.dataset.listUrl||""),options:String(l.dataset.optionsUrl||""),show:String(l.dataset.showUrlTemplate||""),export:String(l.dataset.exportUrl||"")},a={search:l.querySelector(".js-security-audit-search"),searchScanner:l.querySelector(".js-security-audit-search-scanner"),actionFilter:l.querySelector(".js-security-audit-action-filter"),tableFilter:l.querySelector(".js-security-audit-table-filter"),branchFilter:l.querySelector(".js-security-audit-branch-filter"),periodFilter:l.querySelector(".js-security-audit-period-filter"),refresh:l.querySelector(".js-security-audit-refresh"),fullscreen:l.querySelector(".js-security-audit-fullscreen"),clear:l.querySelector(".js-security-audit-clear"),export:l.querySelector(".js-security-audit-export"),tbody:l.querySelector(".js-security-audit-tbody"),mobileCards:l.querySelector(".js-security-audit-mobile-cards"),pagination:l.querySelector(".js-security-audit-pagination"),kpiTotal:l.querySelector(".js-security-audit-kpi-total"),kpiActors:l.querySelector(".js-security-audit-kpi-actors"),kpiTables:l.querySelector(".js-security-audit-kpi-tables"),kpiCritical:l.querySelector(".js-security-audit-kpi-critical"),kpiToday:l.querySelector(".js-security-audit-kpi-today")},d=document.getElementById("securityAuditDetailModal"),m=document.getElementById("securityAuditScannerModal");[d,m].forEach(e=>{e instanceof HTMLElement&&e.parentElement!==document.body&&document.body.appendChild(e)});const Y=d instanceof HTMLElement&&window.bootstrap?.Modal?window.bootstrap.Modal.getOrCreateInstance(d):null,x=m instanceof HTMLElement&&window.bootstrap?.Modal?window.bootstrap.Modal.getOrCreateInstance(m):null,c={title:d?.querySelector(".js-security-audit-detail-title"),subtitle:d?.querySelector(".js-security-audit-detail-subtitle"),hero:d?.querySelector(".js-security-audit-detail-hero"),summary:d?.querySelector(".js-security-audit-detail-summary"),context:d?.querySelector(".js-security-audit-detail-context"),environment:d?.querySelector(".js-security-audit-detail-environment"),before:d?.querySelector(".js-security-audit-detail-before"),after:d?.querySelector(".js-security-audit-detail-after"),payload:d?.querySelector(".js-security-audit-detail-payload"),raw:d?.querySelector(".js-security-audit-detail-raw"),actorTrail:d?.querySelector(".js-security-audit-detail-actor-trail"),recordTrail:d?.querySelector(".js-security-audit-detail-record-trail")},k=()=>{if(!(d instanceof HTMLElement)||!window.bootstrap?.Tab)return;const e=d.querySelector('.js-security-audit-detail-tab-trigger[data-detail-default="true"]')||d.querySelector(".js-security-audit-detail-tab-trigger");e instanceof HTMLElement&&window.bootstrap.Tab.getOrCreateInstance(e).show()},r={video:m?.querySelector(".js-security-audit-scanner-video"),camera:m?.querySelector(".js-security-audit-scanner-camera"),start:m?.querySelector(".js-security-audit-scanner-start"),stop:m?.querySelector(".js-security-audit-scanner-stop"),file:m?.querySelector(".js-security-audit-scanner-file"),status:m?.querySelector(".js-security-audit-scanner-status"),detector:null,devices:[],stream:null,raf:0,busy:!1},o={page:1,perPage:12,rows:new Map,requestToken:0,fullscreen:!1,searchTimer:0,detailId:0},Z=()=>window.BISAlerts||null,S=(e,t)=>{const s=String(t||"").trim();if(s==="")return;const n=Z();if(n?.toast){n.toast(e,s);return}window.alert(s)},L=(e,t,s,n="")=>{if(!(e instanceof HTMLSelectElement))return;const u=[`<option value="">${i(s)}</option>`],p=Array.isArray(t)?t.map(b=>`<option value="${i(b?.value??"")}">${i(b?.label??"")}</option>`):[];e.innerHTML=`${u.join("")}${p.join("")}`,e.value=n},ee=(e,t="30d")=>{if(!(a.periodFilter instanceof HTMLSelectElement))return;const s=Array.isArray(e)?e.map(n=>`<option value="${i(n?.value??"")}">${i(n?.label??"")}</option>`):[];a.periodFilter.innerHTML=s.join(""),a.periodFilter.value=t},A=()=>{if(!(a.fullscreen instanceof HTMLButtonElement))return;const e=a.fullscreen.querySelector("i");a.fullscreen.classList.toggle("is-active",o.fullscreen),a.fullscreen.setAttribute("aria-pressed",o.fullscreen?"true":"false"),a.fullscreen.setAttribute("title",o.fullscreen?"Salir de pantalla completa":"Pantalla completa"),a.fullscreen.setAttribute("aria-label",o.fullscreen?"Salir de pantalla completa":"Pantalla completa"),e instanceof HTMLElement&&(e.className=o.fullscreen?"bi bi-fullscreen-exit":"bi bi-arrows-fullscreen")},te=()=>{document.documentElement.classList.toggle(q,o.fullscreen),document.body.classList.toggle(q,o.fullscreen),l.classList.toggle("is-view-fullscreen",o.fullscreen)},F=(e,{applyLocal:t=!j}={})=>{o.fullscreen=!!e,A(),t&&te()},ae=e=>{if(!j)return!1;try{return window.parent.postMessage({type:G,active:!!e},window.location.origin),!0}catch{return!1}},M=e=>`<span class="products-mobile-chip security-status-chip security-audit-action-chip ${i(e?.action_badge||"is-info")}">${i(e?.action_label||"Evento")}</span>`,ie=e=>`
            <div class="security-users-table-main">
                <span class="security-users-avatar" aria-hidden="true">${i(e?.inicial||"A")}</span>
                <div class="min-w-0">
                    <div class="security-users-table-name">${i(e?.action_label||"Evento")}</div>
                    <div class="security-users-table-meta">${i(e?.table_label||"Registro")} · ${i(e?.category_label||"Traza")}</div>
                </div>
            </div>
        `,C=e=>`
            <div class="security-users-table-main">
                <span class="security-users-avatar" aria-hidden="true">${i(e?.inicial||"A")}</span>
                <div class="min-w-0">
                    <div class="security-users-table-name">${i(e?.actor_name||"Sistema")}</div>
                    <div class="security-users-table-meta">${i(e?.actor_username||e?.actor_role_label||"Sin identificacion")}</div>
                </div>
            </div>
        `,se=e=>`
            <div class="security-audit-table-detail">
                <strong>${i(e?.record_label||"Sin registro")}</strong>
                <span>${i(e?.details_excerpt||"Sin detalles")}</span>
                <div class="security-users-detail-chips mt-2">
                    ${e?.has_changes?'<span class="products-mobile-chip">Cambios</span>':""}
                    ${e?.has_payload?'<span class="products-mobile-chip">Payload</span>':""}
                </div>
            </div>
        `,re=e=>`
            <div class="security-audit-origin">
                <strong>${i(e?.ip||"Sin IP")}</strong>
                <span>${i(e?.user_agent_short||"Sin agente")}</span>
            </div>
        `,N=e=>`
            <div class="security-users-actions">
                <button type="button" class="btn btn-sm master-action-btn master-action-btn-view js-security-audit-view" data-id="${i(e?.id||"")}" title="Ver detalle" aria-label="Ver detalle">
                    <i class="bi bi-eye-fill" aria-hidden="true"></i>
                </button>
            </div>
        `,ne=e=>{const t=Number(e?.current_page||1),s=Math.max(1,Number(e?.last_page||1));if(s<=1)return"";const n=Math.max(1,t-2),u=Math.min(s,n+4),p=[];for(let b=n;b<=u;b+=1)p.push(`
                    <button type="button" class="master-page-btn ${b===t?"is-active":""}" data-page="${b}">
                        ${b}
                    </button>
                `);return`
                <button type="button" class="master-page-btn" data-page="${Math.max(1,t-1)}" ${t<=1?"disabled":""} aria-label="Pagina anterior">
                    <i class="bi bi-chevron-left" aria-hidden="true"></i>
                </button>
                ${p.join("")}
                <button type="button" class="master-page-btn" data-page="${Math.min(s,t+1)}" ${t>=s?"disabled":""} aria-label="Pagina siguiente">
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                </button>
                <span class="master-page-info">Pagina ${t} de ${s}</span>
            `},B=e=>{if(a.mobileCards instanceof HTMLElement){if(!e.length){a.mobileCards.innerHTML='<div class="products-mobile-empty">No hay eventos de auditoria para mostrar.</div>';return}a.mobileCards.innerHTML=e.map(t=>`
                <article class="products-mobile-card security-users-mobile-card security-audit-mobile-card js-security-audit-card" data-id="${i(t?.id||"")}">
                    <div class="products-mobile-card-head">
                        <div class="products-mobile-card-head-main">
                            ${C(t)}
                        </div>
                        ${M(t)}
                    </div>
                    <div class="products-mobile-card-body">
                        <div class="security-users-detail-chips security-audit-mobile-chip-row">
                            <span class="products-mobile-chip">${i(t?.table_label||"Registro")}</span>
                            <span class="products-mobile-chip">${i(t?.branch_label||"Sin sucursal")}</span>
                        </div>
                        <p class="security-audit-card-description">${i(t?.details_excerpt||"Sin detalles")}</p>
                        <div class="security-users-mobile-block">
                            <span><i class="bi bi-database" aria-hidden="true"></i> ${i(t?.record_label||"Sin registro")}</span>
                            <span><i class="bi bi-router" aria-hidden="true"></i> ${i(t?.ip||"Sin IP")}</span>
                            <span><i class="bi bi-pc-display" aria-hidden="true"></i> ${i(t?.user_agent_short||"Sin agente")}</span>
                            <span><i class="bi bi-clock-history" aria-hidden="true"></i> ${i(t?.created_at_label||"Sin fecha")}</span>
                        </div>
                    </div>
                    <div class="products-mobile-foot">
                        ${N(t)}
                    </div>
                </article>
            `).join("")}},I=e=>{if(a.tbody instanceof HTMLElement){if(!e.length){a.tbody.innerHTML='<tr><td colspan="6" class="py-4 text-muted">No hay eventos de auditoria para mostrar.</td></tr>';return}a.tbody.innerHTML=e.map(t=>`
                <tr class="js-security-audit-row" data-id="${i(t?.id||"")}">
                    <td>
                        ${ie(t)}
                        <div class="security-users-detail-chips mt-2">
                            ${M(t)}
                        </div>
                    </td>
                    <td>${C(t)}</td>
                    <td>${se(t)}</td>
                    <td>${re(t)}</td>
                    <td>
                        <div class="security-audit-table-detail">
                            <strong>${i(t?.created_at_label||"Sin fecha")}</strong>
                            <span>${i(t?.branch_label||"Sin sucursal")}</span>
                        </div>
                    </td>
                    <td class="text-end master-actions-col">${N(t)}</td>
                </tr>
            `).join("")}},D=e=>{a.pagination instanceof HTMLElement&&(a.pagination.innerHTML=ne(e))},R=e=>{a.kpiTotal instanceof HTMLElement&&(a.kpiTotal.textContent=v(e?.total||0)),a.kpiActors instanceof HTMLElement&&(a.kpiActors.textContent=v(e?.actors||0)),a.kpiTables instanceof HTMLElement&&(a.kpiTables.textContent=v(e?.tables||0)),a.kpiCritical instanceof HTMLElement&&(a.kpiCritical.textContent=v(e?.critical||0)),a.kpiToday instanceof HTMLElement&&(a.kpiToday.textContent=v(e?.today||0))},ce=()=>{const e=new URLSearchParams;e.set("page",String(o.page)),e.set("per_page",String(o.perPage));const t=String(a.search?.value||"").trim();t!==""&&e.set("q",t);const s=String(a.actionFilter?.value||"").trim();s!==""&&e.set("action",s);const n=String(a.tableFilter?.value||"").trim();n!==""&&e.set("table",n);const u=String(a.branchFilter?.value||"").trim();u!==""&&e.set("sucursal_id",u);const p=String(a.periodFilter?.value||"").trim();return p!==""&&e.set("period",p),`${f.list}?${e.toString()}`},le=()=>{const e=new URLSearchParams,t=String(a.search?.value||"").trim();t!==""&&e.set("q",t);const s=String(a.actionFilter?.value||"").trim();s!==""&&e.set("action",s);const n=String(a.tableFilter?.value||"").trim();n!==""&&e.set("table",n);const u=String(a.branchFilter?.value||"").trim();u!==""&&e.set("sucursal_id",u);const p=String(a.periodFilter?.value||"").trim();return p!==""&&e.set("period",p),`${f.export}?${e.toString()}`},oe=async()=>{if(f.options!=="")try{const e=await fetch(f.options,{headers:{Accept:"application/json","X-Requested-With":"XMLHttpRequest"}}),t=await e.json().catch(()=>({}));if(!e.ok)throw new Error(t?.message||"No se pudieron cargar los filtros de auditoria.");L(a.actionFilter,t?.actions,"Todas las acciones",""),L(a.tableFilter,t?.tables,"Todas las tablas",""),L(a.branchFilter,t?.branches,"Todas las sucursales",""),ee(t?.periods,String(a.periodFilter?.value||"30d")||"30d")}catch(e){S("error",e?.message||"No se pudieron cargar los filtros de auditoria.")}},g=async()=>{if(f.list==="")return;const e=o.requestToken+1;o.requestToken=e,a.tbody instanceof HTMLElement&&o.rows.size===0&&(a.tbody.innerHTML='<tr><td colspan="6" class="py-4 text-muted">Cargando auditoria...</td></tr>');try{const t=await fetch(ce(),{headers:{Accept:"application/json","X-Requested-With":"XMLHttpRequest"}}),s=await t.json().catch(()=>({}));if(!t.ok)throw new Error(s?.message||"No se pudo cargar la auditoria.");if(e!==o.requestToken)return;const n=Array.isArray(s?.rows)?s.rows:[];o.rows=new Map(n.map(u=>[Number(u?.id||0),u])),B(n),I(n),D(s?.pagination||{}),R(s?.summary||{})}catch(t){if(e!==o.requestToken)return;o.rows=new Map,B([]),I([]),D({}),R({}),S("error",t?.message||"No se pudo cargar la auditoria.")}},h=e=>`<div class="security-users-detail-empty">${i(e)}</div>`,de=(e="Cargando detalle...")=>{const t=h(e);[c.hero,c.summary,c.context,c.environment,c.before,c.after,c.payload,c.raw,c.actorTrail,c.recordTrail].forEach(s=>{s instanceof HTMLElement&&(s.innerHTML=t)})},ue=e=>{if(c.summary instanceof HTMLElement){if(!Array.isArray(e)||e.length===0){c.summary.innerHTML=h("Sin resumen operativo disponible.");return}c.summary.innerHTML=e.map(t=>`
                <article class="security-audit-summary-card">
                    <span class="security-audit-summary-card-label">${i(t?.label||"")}</span>
                    <strong class="security-audit-summary-card-value">${i(t?.value??"")}</strong>
                    <small class="security-audit-summary-card-note">${i(t?.note||"")}</small>
                </article>
            `).join("")}},P=(e,t,s)=>{if(e instanceof HTMLElement){if(!Array.isArray(t)||t.length===0){e.innerHTML=h(s);return}e.innerHTML=t.map(n=>`
                <article class="security-users-detail-item">
                    <strong>${i(n?.label||"")}</strong>
                    <span>${i(n?.value||"")}</span>
                </article>
            `).join("")}},E=(e,t,s)=>{if(!(e instanceof HTMLElement))return;if(!t||Array.isArray(t?.items)&&t.items.length===0&&!t?.raw){e.innerHTML=h(s);return}const n=Array.isArray(t?.items)?t.items:[],u=String(t?.raw||"").trim();e.innerHTML=`
                ${n.length?`
                    <div class="security-audit-structured-list">
                        ${n.map(p=>`
                            <article class="security-audit-structured-item">
                                <strong>${i(p?.label||"")}</strong>
                                <span>${i(p?.value||"")}</span>
                            </article>
                        `).join("")}
                    </div>
                `:""}
                ${u!==""?`
                    <article class="security-audit-code">
                        <small class="security-audit-code-caption">Texto registrado</small>
                        <pre>${i(u)}</pre>
                    </article>
                `:""}
            `},U=(e,t,s)=>{if(e instanceof HTMLElement){if(!Array.isArray(t)||t.length===0){e.innerHTML=h(s);return}e.innerHTML=t.map(n=>`
                <article class="security-users-detail-item">
                    <div class="security-users-detail-chips">
                        <span class="products-mobile-chip security-status-chip ${i(n?.action_badge||"is-info")}">${i(n?.action_label||"Evento")}</span>
                    </div>
                    <strong>${i(n?.record_label||"Registro")}</strong>
                    <span>${i(n?.actor_name||"Sistema")} · ${i(n?.created_at_label||"Sin fecha")}</span>
                    <small>${i(n?.details_excerpt||"Sin detalles")}</small>
                </article>
            `).join("")}},pe=e=>{if(!(c.raw instanceof HTMLElement))return;const t=String(e?.details_text||"").trim(),s=[];t!==""&&s.push(`
                    <article class="security-audit-code">
                        <small class="security-audit-code-caption">Detalles de auditoria</small>
                        <pre>${i(t)}</pre>
                    </article>
                `),c.raw.innerHTML=s.length?s.join(""):h("Sin texto adicional registrado.")},me=e=>{c.title instanceof HTMLElement&&(c.title.textContent=e?.action_label?`Detalle: ${e.action_label}`:"Detalle de auditoria"),c.subtitle instanceof HTMLElement&&(c.subtitle.textContent=`${e?.record_label||"Registro"} · ${e?.created_at_label||"Sin fecha"}`),c.hero instanceof HTMLElement&&(c.hero.innerHTML=`
                    <div class="security-users-detail-avatar" aria-hidden="true">${i(e?.inicial||"A")}</div>
                    <div class="security-users-detail-identity min-w-0">
                        <strong>${i(e?.actor_name||"Sistema")}</strong>
                        <span>${i(e?.record_label||"Registro")} · ${i(e?.details_excerpt||"Sin detalles")}</span>
                        <div class="security-users-detail-chips">
                            ${M(e)}
                            <span class="products-mobile-chip">${i(e?.table_label||"Registro")}</span>
                            <span class="products-mobile-chip">${i(e?.branch_label||"Sin sucursal")}</span>
                        </div>
                    </div>
                    <div class="security-users-detail-access">
                        <small>Origen</small>
                        <strong>${i(e?.ip||"Sin IP")}</strong>
                        <span>${i(e?.user_agent_short||"Sin agente")}</span>
                    </div>
                `),ue(e?.summary_cards||[]),P(c.context,e?.context_items,"Sin contexto registrado para este evento."),P(c.environment,e?.environment_items,"Sin datos de entorno registrados."),E(c.before,e?.before_block,"No se registraron datos anteriores."),E(c.after,e?.after_block,"No se registraron datos nuevos."),E(c.payload,e?.payload_block,"No se registraron datos estructurados."),pe(e||{}),U(c.actorTrail,e?.related_actor_events,"No hay mas eventos recientes del mismo actor."),U(c.recordTrail,e?.related_record_events,"No hay mas eventos recientes del mismo registro.")},V=async(e,{showModal:t=!0}={})=>{const s=Number(e||0);if(!(s<=0||f.show==="")){o.detailId=s,t&&(k(),Y?.show()),c.title instanceof HTMLElement&&(c.title.textContent="Detalle de auditoria"),c.subtitle instanceof HTMLElement&&(c.subtitle.textContent="Cargando contexto, cambios y trazabilidad..."),de();try{const n=await fetch(Q(f.show,s),{headers:{Accept:"application/json","X-Requested-With":"XMLHttpRequest"}}),u=await n.json().catch(()=>({}));if(!n.ok||u?.ok===!1)throw new Error(u?.message||"No se pudo cargar el detalle de auditoria.");me(u?.data||{})}catch(n){S("error",n?.message||"No se pudo cargar el detalle de auditoria."),c.hero instanceof HTMLElement&&(c.hero.innerHTML=h("No se pudo cargar el detalle de auditoria."))}}},y=(e,t="")=>{r.status instanceof HTMLElement&&(r.status.textContent=e,r.status.classList.toggle("is-error",t==="error"),r.status.classList.toggle("is-success",t==="success"))},O=()=>{const e=Number(navigator.maxTouchPoints||0)>0||window.matchMedia?.("(pointer: coarse)")?.matches,t=Math.min(window.innerWidth||0,window.innerHeight||0);return!!(e&&t<=1024)},X=()=>{const e=O();l.classList.toggle("is-search-scanner-enabled",e),a.searchScanner instanceof HTMLButtonElement&&(a.searchScanner.disabled=!e,a.searchScanner.setAttribute("aria-hidden",e?"false":"true"))},w=()=>{if(r.detector)return!0;if(!("BarcodeDetector"in window))return y("Tu navegador no soporta BarcodeDetector. Usa una imagen o escribe la busqueda.","error"),!1;try{return r.detector=new window.BarcodeDetector({formats:["qr_code","code_128","ean_13","ean_8","upc_a","upc_e","code_39"]}),!0}catch{return r.detector=new window.BarcodeDetector,!0}},z=async()=>{if(!(!(r.camera instanceof HTMLSelectElement)||!navigator.mediaDevices?.enumerateDevices))try{const e=await navigator.mediaDevices.enumerateDevices();r.devices=e.filter(t=>t.kind==="videoinput"),r.camera.innerHTML=r.devices.map((t,s)=>`
                    <option value="${i(t.deviceId)}">${i(t.label||`Camara ${s+1}`)}</option>
                `).join("")}catch{r.camera.innerHTML=""}},$=()=>{r.raf&&(window.cancelAnimationFrame(r.raf),r.raf=0),r.stream&&(r.stream.getTracks().forEach(e=>e.stop()),r.stream=null),r.video instanceof HTMLVideoElement&&(r.video.srcObject=null),r.busy=!1},W=e=>{const t=String(e||"").trim();t!==""&&(be(),a.search instanceof HTMLInputElement&&(a.search.value=t),o.page=1,x?.hide(),g(),S("success","Busqueda tomada desde el codigo."))},K=async()=>{if(!(!r.detector||!(r.video instanceof HTMLVideoElement)||r.busy)){if(r.video.readyState>=2){r.busy=!0;try{const e=await r.detector.detect(r.video),t=Array.isArray(e)?e[0]:null;if(t?.rawValue){W(t.rawValue);return}}catch{y("No se pudo leer el codigo en este cuadro.","error")}finally{r.busy=!1}}r.raf=window.requestAnimationFrame(K)}},H=async()=>{if(!w())return;if($(),!navigator.mediaDevices?.getUserMedia){y("Este navegador no permite usar la camara desde aqui.","error");return}const e=String(r.camera?.value||"").trim(),t={video:e!==""?{deviceId:{exact:e}}:{facingMode:{ideal:"environment"}},audio:!1};try{r.stream=await navigator.mediaDevices.getUserMedia(t),r.video instanceof HTMLVideoElement&&(r.video.srcObject=r.stream,await r.video.play()),await z(),y("Escaneando. Manten el codigo dentro del recuadro.",""),r.raf=window.requestAnimationFrame(K)}catch{y("No se pudo acceder a la camara. Revisa los permisos.","error")}},fe=async e=>{if(!(!e||!w()))try{const t=await createImageBitmap(e),s=await r.detector.detect(t);t.close?.();const n=Array.isArray(s)?s[0]:null;if(n?.rawValue){W(n.rawValue);return}y("No se detecto ningun codigo en la imagen.","error")}catch{y("No se pudo procesar la imagen seleccionada.","error")}},ye=()=>{a.search instanceof HTMLInputElement&&(a.search.value=""),a.actionFilter instanceof HTMLSelectElement&&(a.actionFilter.value=""),a.tableFilter instanceof HTMLSelectElement&&(a.tableFilter.value=""),a.branchFilter instanceof HTMLSelectElement&&(a.branchFilter.value=""),a.periodFilter instanceof HTMLSelectElement&&(a.periodFilter.value="30d"),o.page=1};a.search instanceof HTMLInputElement&&a.search.addEventListener("input",()=>{window.clearTimeout(o.searchTimer),o.searchTimer=window.setTimeout(()=>{o.page=1,g()},300)}),[a.actionFilter,a.tableFilter,a.branchFilter,a.periodFilter].forEach(e=>{e instanceof HTMLSelectElement&&e.addEventListener("change",()=>{o.page=1,g()})}),a.refresh instanceof HTMLButtonElement&&a.refresh.addEventListener("click",async()=>{await g(),S("success","Auditoria actualizada.")}),a.fullscreen instanceof HTMLButtonElement&&a.fullscreen.addEventListener("click",()=>{const e=!o.fullscreen;ae(e)||F(e)}),a.clear instanceof HTMLButtonElement&&a.clear.addEventListener("click",()=>{ye(),g()}),a.export instanceof HTMLButtonElement&&a.export.addEventListener("click",()=>{f.export!==""&&window.open(le(),"_blank","noopener")}),a.pagination instanceof HTMLElement&&a.pagination.addEventListener("click",e=>{const t=e.target instanceof Element?e.target.closest("[data-page]"):null;if(!(t instanceof HTMLElement))return;const s=Number(t.dataset.page||0);!Number.isInteger(s)||s<=0||s===o.page||(o.page=s,g())}),l.addEventListener("click",e=>{const t=e.target instanceof Element?e.target:null;if(!t)return;const s=t.closest(".js-security-audit-view");if(s instanceof HTMLElement){V(s.dataset.id);return}if(!t.closest("button, a, input, select, textarea, label, summary, [data-page]")){const n=t.closest(".js-security-audit-row, .js-security-audit-card");n instanceof HTMLElement&&l.contains(n)&&V(n.dataset.id)}}),d instanceof HTMLElement&&d.addEventListener("hidden.bs.modal",()=>{k()}),a.searchScanner instanceof HTMLButtonElement&&a.searchScanner.addEventListener("click",()=>{O()&&x?.show()}),m instanceof HTMLElement&&(m.addEventListener("shown.bs.modal",async()=>{w(),await z(),await H()}),m.addEventListener("hidden.bs.modal",()=>{$(),r.file instanceof HTMLInputElement&&(r.file.value="")})),r.start instanceof HTMLButtonElement&&r.start.addEventListener("click",()=>H()),r.stop instanceof HTMLButtonElement&&r.stop.addEventListener("click",()=>{$(),y("Escaneo detenido.")}),r.camera instanceof HTMLSelectElement&&r.camera.addEventListener("change",()=>H()),r.file instanceof HTMLInputElement&&r.file.addEventListener("change",()=>fe(r.file.files?.[0]||null)),window.addEventListener("resize",X),window.addEventListener("message",e=>{e.origin===window.location.origin&&e.data?.type===J&&F(!!e.data.active,{applyLocal:!1})}),A(),X(),oe().finally(()=>{g()})})};document.readyState==="loading"?document.addEventListener("DOMContentLoaded",()=>_(document),{once:!0}):_(document);window.addEventListener("bis:app-content-mounted",T=>{_(T?.detail?.root||document)});
