import{p as oe}from"./scanner-sound-BmZHysXm.js";const $=(L=document)=>{Array.from(L.querySelectorAll("#seguridad-roles-app")).forEach(l=>{if(!(l instanceof HTMLElement)||l.dataset.securityRolesReady==="1")return;l.dataset.securityRolesReady="1";const H=String(l.dataset.isEmbed||"0")==="1"||window.self!==window.top,X="bis:frame-shell-fullscreen",G="bis:frame-shell-fullscreen-state",_="security-roles-local-fullscreen-open",J=(e,t)=>String(e||"").replace("__id__",encodeURIComponent(String(t))),a=e=>{const t=document.createElement("div");return t.textContent=e==null?"":String(e),t.innerHTML},d=(e,t=0)=>Number(e||0).toLocaleString("es-VE",{minimumFractionDigits:t,maximumFractionDigits:t}),y={list:String(l.dataset.listUrl||""),show:String(l.dataset.showUrlTemplate||""),export:String(l.dataset.exportUrl||"")},n={search:l.querySelector(".js-security-roles-search"),searchScanner:l.querySelector(".js-security-role-search-scanner"),refresh:l.querySelector(".js-security-roles-refresh"),fullscreen:l.querySelector(".js-security-roles-fullscreen"),export:l.querySelector(".js-security-roles-export"),tbody:l.querySelector(".js-security-roles-tbody"),mobileCards:l.querySelector(".js-security-roles-mobile-cards"),pagination:l.querySelector(".js-security-roles-pagination"),kpiTotal:l.querySelector(".js-security-roles-kpi-total"),kpiInUse:l.querySelector(".js-security-roles-kpi-in-use"),kpiIdle:l.querySelector(".js-security-roles-kpi-idle"),kpiUsers:l.querySelector(".js-security-roles-kpi-users")},u=document.getElementById("securityRoleDetailModal"),p=document.getElementById("securityRoleScannerModal");[u,p].forEach(e=>{e instanceof HTMLElement&&e.parentElement!==document.body&&document.body.appendChild(e)});const K=u instanceof HTMLElement&&window.bootstrap?.Modal?window.bootstrap.Modal.getOrCreateInstance(u):null,q=p instanceof HTMLElement&&window.bootstrap?.Modal?window.bootstrap.Modal.getOrCreateInstance(p):null,c={title:u?.querySelector(".js-security-role-detail-title"),subtitle:u?.querySelector(".js-security-role-detail-subtitle"),hero:u?.querySelector(".js-security-role-detail-hero"),summary:u?.querySelector(".js-security-role-detail-summary"),scope:u?.querySelector(".js-security-role-detail-scope"),users:u?.querySelector(".js-security-role-detail-users"),audit:u?.querySelector(".js-security-role-detail-audit")},j=()=>{if(!(u instanceof HTMLElement)||!window.bootstrap?.Tab)return;const e=u.querySelector('.js-security-role-detail-tab-trigger[data-detail-default="true"]')||u.querySelector(".js-security-role-detail-tab-trigger");e instanceof HTMLElement&&window.bootstrap.Tab.getOrCreateInstance(e).show()},s={video:p?.querySelector(".js-security-role-scanner-video"),camera:p?.querySelector(".js-security-role-scanner-camera"),start:p?.querySelector(".js-security-role-scanner-start"),stop:p?.querySelector(".js-security-role-scanner-stop"),file:p?.querySelector(".js-security-role-scanner-file"),status:p?.querySelector(".js-security-role-scanner-status"),detector:null,devices:[],stream:null,raf:0,busy:!1},i={page:1,perPage:12,rows:new Map,requestToken:0,fullscreen:!1,searchTimer:0,detailId:0},Q=()=>window.BISAlerts||null,v=(e,t)=>{const r=String(t||"").trim();if(r==="")return;const o=Q();if(o?.toast){o.toast(e,r);return}window.alert(r)},k=()=>{if(!(n.fullscreen instanceof HTMLButtonElement))return;const e=n.fullscreen.querySelector("i");n.fullscreen.classList.toggle("is-active",i.fullscreen),n.fullscreen.setAttribute("aria-pressed",i.fullscreen?"true":"false"),n.fullscreen.setAttribute("title",i.fullscreen?"Salir de pantalla completa":"Pantalla completa"),n.fullscreen.setAttribute("aria-label",i.fullscreen?"Salir de pantalla completa":"Pantalla completa"),e instanceof HTMLElement&&(e.className=i.fullscreen?"bi bi-fullscreen-exit":"bi bi-arrows-fullscreen")},Y=()=>{document.documentElement.classList.toggle(_,i.fullscreen),document.body.classList.toggle(_,i.fullscreen),l.classList.toggle("is-view-fullscreen",i.fullscreen)},x=(e,{applyLocal:t=!H}={})=>{i.fullscreen=!!e,k(),t&&Y()},Z=e=>{if(!H)return!1;try{return window.parent.postMessage({type:X,active:!!e},window.location.origin),!0}catch{return!1}},S=e=>`<span class="products-mobile-chip security-status-chip security-role-status-chip ${a(e?.status_badge||"is-warning")}">${a(e?.status_label||"Sin asignar")}</span>`,M=e=>`<span class="products-mobile-chip security-status-chip security-role-type-chip ${a(e?.type_badge||"is-info")}">${a(e?.type_label||"Rol")}</span>`,A=e=>`
            <div class="security-users-table-main">
                <span class="security-users-avatar" aria-hidden="true">${a(e?.inicial||"R")}</span>
                <div class="min-w-0">
                    <div class="security-users-table-name">${a(e?.nombre||"Rol")}</div>
                    <div class="security-users-table-meta">@${a(e?.role_code||"rol")} · ${a(e?.scope_summary||"Sin alcance")}</div>
                </div>
            </div>
        `,ee=e=>`
            <div class="security-roles-coverage">
                <strong>${d(e?.branches_count||0)} sucursal(es)</strong>
                <span>${d(e?.active_users_count||0)} activo(s) · ${d(e?.locked_users_count||0)} bloqueado(s)</span>
            </div>
        `,C=e=>`
            <div class="security-users-actions">
                <button type="button" class="btn btn-sm master-action-btn master-action-btn-view js-security-role-view" data-id="${a(e?.id||"")}" title="Ver detalle" aria-label="Ver detalle">
                    <i class="bi bi-eye-fill" aria-hidden="true"></i>
                </button>
            </div>
        `,te=e=>{const t=Number(e?.current_page||1),r=Math.max(1,Number(e?.last_page||1));if(r<=1)return"";const o=Math.max(1,t-2),f=Math.min(r,o+4),W=[];for(let h=o;h<=f;h+=1)W.push(`
                    <button type="button" class="master-page-btn ${h===t?"is-active":""}" data-page="${h}">
                        ${h}
                    </button>
                `);return`
                <button type="button" class="master-page-btn" data-page="${Math.max(1,t-1)}" ${t<=1?"disabled":""} aria-label="Pagina anterior">
                    <i class="bi bi-chevron-left" aria-hidden="true"></i>
                </button>
                ${W.join("")}
                <button type="button" class="master-page-btn" data-page="${Math.min(r,t+1)}" ${t>=r?"disabled":""} aria-label="Pagina siguiente">
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                </button>
                <span class="master-page-info">Pagina ${t} de ${r}</span>
            `},I=e=>{if(n.mobileCards instanceof HTMLElement){if(!e.length){n.mobileCards.innerHTML='<div class="products-mobile-empty">No hay roles para mostrar.</div>';return}n.mobileCards.innerHTML=e.map(t=>`
                <article class="products-mobile-card security-users-mobile-card security-roles-mobile-card js-security-role-card" data-id="${a(t?.id||"")}">
                    <div class="products-mobile-card-head">
                        <div class="products-mobile-card-head-main">
                            ${A(t)}
                        </div>
                        ${S(t)}
                    </div>
                    <div class="products-mobile-card-body">
                        <div class="security-users-detail-chips security-roles-mobile-chip-row">
                            ${M(t)}
                            <span class="products-mobile-chip">${d(t?.users_count||0)} usuario(s)</span>
                        </div>
                        <p class="security-roles-card-description">${a(t?.descripcion||"Sin descripcion")}</p>
                        <div class="security-users-mobile-block">
                            <span><i class="bi bi-diagram-3" aria-hidden="true"></i> ${a(t?.scope_summary||"Sin alcance")}</span>
                            <span><i class="bi bi-people" aria-hidden="true"></i> ${d(t?.active_users_count||0)} activo(s) · ${d(t?.inactive_users_count||0)} inactivo(s)</span>
                            <span><i class="bi bi-shop-window" aria-hidden="true"></i> ${d(t?.branches_count||0)} sucursal(es)</span>
                            <span><i class="bi bi-clock-history" aria-hidden="true"></i> ${a(t?.last_assigned_at_label||"Sin asignaciones")}</span>
                        </div>
                    </div>
                    <div class="products-mobile-foot">
                        ${C(t)}
                    </div>
                </article>
            `).join("")}},B=e=>{if(n.tbody instanceof HTMLElement){if(!e.length){n.tbody.innerHTML='<tr><td colspan="6" class="py-4 text-muted">No hay roles para mostrar.</td></tr>';return}n.tbody.innerHTML=e.map(t=>`
                <tr class="js-security-role-row" data-id="${a(t?.id||"")}">
                    <td>${A(t)}</td>
                    <td>
                        <div class="security-roles-table-description">${a(t?.descripcion||"Sin descripcion")}</div>
                        <div class="security-users-detail-chips mt-2">
                            ${M(t)}
                        </div>
                    </td>
                    <td>
                        <div class="security-users-table-name">${d(t?.users_count||0)} usuario(s)</div>
                        <div class="security-users-table-meta">${d(t?.inactive_users_count||0)} inactivo(s) · ${a(t?.last_assigned_at_label||"Sin asignaciones")}</div>
                    </td>
                    <td>${ee(t)}</td>
                    <td>${S(t)}</td>
                    <td class="text-end master-actions-col">${C(t)}</td>
                </tr>
            `).join("")}},N=e=>{n.pagination instanceof HTMLElement&&(n.pagination.innerHTML=te(e))},R=e=>{n.kpiTotal instanceof HTMLElement&&(n.kpiTotal.textContent=d(e?.total||0)),n.kpiInUse instanceof HTMLElement&&(n.kpiInUse.textContent=d(e?.in_use||0)),n.kpiIdle instanceof HTMLElement&&(n.kpiIdle.textContent=d(e?.idle||0)),n.kpiUsers instanceof HTMLElement&&(n.kpiUsers.textContent=d(e?.users||0))},se=()=>{const e=new URLSearchParams;e.set("page",String(i.page)),e.set("per_page",String(i.perPage));const t=String(n.search?.value||"").trim();return t!==""&&e.set("q",t),`${y.list}?${e.toString()}`},ae=()=>{const e=new URLSearchParams,t=String(n.search?.value||"").trim();return t!==""&&e.set("q",t),`${y.export}?${e.toString()}`},b=async()=>{if(y.list==="")return;const e=i.requestToken+1;i.requestToken=e,n.tbody instanceof HTMLElement&&i.rows.size===0&&(n.tbody.innerHTML='<tr><td colspan="6" class="py-4 text-muted">Cargando roles...</td></tr>');try{const t=await fetch(se(),{headers:{Accept:"application/json","X-Requested-With":"XMLHttpRequest"}}),r=await t.json().catch(()=>({}));if(!t.ok)throw new Error(r?.message||"No se pudo cargar la lista de roles.");if(e!==i.requestToken)return;const o=Array.isArray(r?.rows)?r.rows:[];i.rows=new Map(o.map(f=>[Number(f?.id||0),f])),I(o),B(o),N(r?.pagination||{}),R(r?.summary||{})}catch(t){if(e!==i.requestToken)return;i.rows=new Map,I([]),B([]),N({}),R({}),v("error",t?.message||"No se pudieron cargar los roles.")}},g=e=>`<div class="security-users-detail-empty">${a(e)}</div>`,ne=(e="Cargando detalle...")=>{const t=g(e);[c.hero,c.summary,c.scope,c.users,c.audit].forEach(r=>{r instanceof HTMLElement&&(r.innerHTML=t)})},re=e=>{if(c.summary instanceof HTMLElement){if(!Array.isArray(e)||e.length===0){c.summary.innerHTML=g("Sin resumen operativo disponible.");return}c.summary.innerHTML=e.map(t=>`
                <article class="security-role-detail-metric">
                    <span class="security-role-detail-metric-label">${a(t?.label||"")}</span>
                    <strong class="security-role-detail-metric-value">${a(t?.value??"")}</strong>
                    <small class="security-role-detail-metric-note">${a(t?.note||"")}</small>
                </article>
            `).join("")}},ie=e=>{if(!(c.scope instanceof HTMLElement))return;if(!e||typeof e!="object"){c.scope.innerHTML=g("Sin alcance operativo disponible.");return}const t=Array.isArray(e?.items)?e.items:[];c.scope.innerHTML=`
                <article class="security-role-detail-scope-note">
                    <strong>${a(e?.summary||"Sin alcance")}</strong>
                    <span>${a(e?.note||"Sin contexto adicional.")}</span>
                </article>
                <div class="security-role-detail-scope-grid">
                    ${t.length?t.map(r=>`
                        <article class="security-users-detail-item">
                            <strong>${a(r?.title||"")}</strong>
                            <span>${a(r?.value||"")}</span>
                        </article>
                    `).join(""):g("Sin bloques de alcance operativo.")}
                </div>
            `},U=(e,t,r,o)=>{if(e instanceof HTMLElement){if(!Array.isArray(t)||t.length===0){e.innerHTML=g(o);return}e.innerHTML=t.map(r).join("")}},ce=e=>{c.title instanceof HTMLElement&&(c.title.textContent=e?.nombre||"Detalle del rol"),c.subtitle instanceof HTMLElement&&(c.subtitle.textContent=`@${e?.role_code||"rol"} · ${d(e?.users_count||0)} usuario(s) asignado(s)`),c.hero instanceof HTMLElement&&(c.hero.innerHTML=`
                    <div class="security-users-detail-avatar" aria-hidden="true">${a(e?.inicial||"R")}</div>
                    <div class="security-users-detail-identity min-w-0">
                        <strong>${a(e?.nombre||"Rol")}</strong>
                        <span>@${a(e?.role_code||"rol")} · ${a(e?.descripcion||"Sin descripcion")}</span>
                        <div class="security-users-detail-chips">
                            ${S(e)}
                            ${M(e)}
                            <span class="products-mobile-chip">${a(e?.scope_summary||"Sin alcance")}</span>
                        </div>
                    </div>
                    <div class="security-users-detail-access">
                        <small>Ultima asignacion</small>
                        <strong>${a(e?.last_assigned_at_label||"Sin asignaciones")}</strong>
                        <span>Actualizado: ${a(e?.updated_at_label||"Sin fecha")}</span>
                    </div>
                `),re(e?.summary_cards||[]),ie(e?.scope||null),U(c.users,e?.users,t=>`
                    <article class="security-users-detail-item">
                        <strong>${a(t?.nombre||"Usuario")}</strong>
                        <span>@${a(t?.username||"sin-usuario")} · ${a(t?.branch_label||"Sin sucursal")}</span>
                        <small>${a(t?.status_label||"Activo")} · Ultimo acceso: ${a(t?.last_login_label||"Sin acceso")}</small>
                        <small>Asignado: ${a(t?.assigned_at_label||"Sin fecha")}</small>
                    </article>
                `,"No hay usuarios asignados a este rol."),U(c.audit,e?.audit,t=>`
                    <article class="security-users-detail-item">
                        <strong>${a(t?.accion||"Auditoria")}</strong>
                        <span>${a(t?.actor||"Sistema")} · ${a(t?.created_at_label||"Sin fecha")}</span>
                        ${t?.detalles?`<small>${a(t.detalles)}</small>`:""}
                        ${t?.ip?`<small>IP: ${a(t.ip)}</small>`:""}
                    </article>
                `,"Sin auditoria reciente para este rol.")},D=async(e,{showModal:t=!0}={})=>{const r=Number(e||0);if(!(r<=0||y.show==="")){i.detailId=r,t&&(j(),K?.show()),c.title instanceof HTMLElement&&(c.title.textContent="Detalle del rol"),c.subtitle instanceof HTMLElement&&(c.subtitle.textContent="Cargando cobertura, usuarios y trazabilidad..."),ne();try{const o=await fetch(J(y.show,r),{headers:{Accept:"application/json","X-Requested-With":"XMLHttpRequest"}}),f=await o.json().catch(()=>({}));if(!o.ok||f?.ok===!1)throw new Error(f?.message||"No se pudo cargar el detalle del rol.");ce(f?.data||{})}catch(o){v("error",o?.message||"No se pudo cargar el detalle del rol."),c.hero instanceof HTMLElement&&(c.hero.innerHTML=g("No se pudo cargar el detalle del rol."))}}},m=(e,t="")=>{s.status instanceof HTMLElement&&(s.status.textContent=e,s.status.classList.toggle("is-error",t==="error"),s.status.classList.toggle("is-success",t==="success"))},F=()=>{const e=Number(navigator.maxTouchPoints||0)>0||window.matchMedia?.("(pointer: coarse)")?.matches,t=Math.min(window.innerWidth||0,window.innerHeight||0);return!!(e&&t<=1024)},P=()=>{const e=F();l.classList.toggle("is-search-scanner-enabled",e),n.searchScanner instanceof HTMLButtonElement&&(n.searchScanner.disabled=!e,n.searchScanner.setAttribute("aria-hidden",e?"false":"true"))},T=()=>{if(s.detector)return!0;if(!("BarcodeDetector"in window))return m("Tu navegador no soporta BarcodeDetector. Usa una imagen o escribe la busqueda.","error"),!1;try{return s.detector=new window.BarcodeDetector({formats:["qr_code","code_128","ean_13","ean_8","upc_a","upc_e","code_39"]}),!0}catch{return s.detector=new window.BarcodeDetector,!0}},V=async()=>{if(!(!(s.camera instanceof HTMLSelectElement)||!navigator.mediaDevices?.enumerateDevices))try{const e=await navigator.mediaDevices.enumerateDevices();s.devices=e.filter(t=>t.kind==="videoinput"),s.camera.innerHTML=s.devices.map((t,r)=>`
                    <option value="${a(t.deviceId)}">${a(t.label||`Camara ${r+1}`)}</option>
                `).join("")}catch{s.camera.innerHTML=""}},E=()=>{s.raf&&(window.cancelAnimationFrame(s.raf),s.raf=0),s.stream&&(s.stream.getTracks().forEach(e=>e.stop()),s.stream=null),s.video instanceof HTMLVideoElement&&(s.video.srcObject=null),s.busy=!1},O=e=>{const t=String(e||"").trim();t!==""&&(oe(),n.search instanceof HTMLInputElement&&(n.search.value=t),i.page=1,q?.hide(),b(),v("success","Busqueda tomada desde el codigo."))},z=async()=>{if(!(!s.detector||!(s.video instanceof HTMLVideoElement)||s.busy)){if(s.video.readyState>=2){s.busy=!0;try{const e=await s.detector.detect(s.video),t=Array.isArray(e)?e[0]:null;if(t?.rawValue){O(t.rawValue);return}}catch{m("No se pudo leer el codigo en este cuadro.","error")}finally{s.busy=!1}}s.raf=window.requestAnimationFrame(z)}},w=async()=>{if(!T())return;if(E(),!navigator.mediaDevices?.getUserMedia){m("Este navegador no permite usar la camara desde aqui.","error");return}const e=String(s.camera?.value||"").trim(),t={video:e!==""?{deviceId:{exact:e}}:{facingMode:{ideal:"environment"}},audio:!1};try{s.stream=await navigator.mediaDevices.getUserMedia(t),s.video instanceof HTMLVideoElement&&(s.video.srcObject=s.stream,await s.video.play()),await V(),m("Escaneando. Manten el codigo dentro del recuadro.",""),s.raf=window.requestAnimationFrame(z)}catch{m("No se pudo acceder a la camara. Revisa los permisos.","error")}},le=async e=>{if(!(!e||!T()))try{const t=await createImageBitmap(e),r=await s.detector.detect(t);t.close?.();const o=Array.isArray(r)?r[0]:null;if(o?.rawValue){O(o.rawValue);return}m("No se detecto ningun codigo en la imagen.","error")}catch{m("No se pudo procesar la imagen seleccionada.","error")}};n.search instanceof HTMLInputElement&&n.search.addEventListener("input",()=>{window.clearTimeout(i.searchTimer),i.searchTimer=window.setTimeout(()=>{i.page=1,b()},300)}),n.refresh instanceof HTMLButtonElement&&n.refresh.addEventListener("click",async()=>{await b(),v("success","Roles actualizados.")}),n.fullscreen instanceof HTMLButtonElement&&n.fullscreen.addEventListener("click",()=>{const e=!i.fullscreen;Z(e)||x(e)}),n.export instanceof HTMLButtonElement&&n.export.addEventListener("click",()=>{y.export!==""&&window.open(ae(),"_blank","noopener")}),n.pagination instanceof HTMLElement&&n.pagination.addEventListener("click",e=>{const t=e.target instanceof Element?e.target.closest("[data-page]"):null;if(!(t instanceof HTMLElement))return;const r=Number(t.dataset.page||0);!Number.isInteger(r)||r<=0||r===i.page||(i.page=r,b())}),l.addEventListener("click",e=>{const t=e.target instanceof Element?e.target:null;if(!t)return;const r=t.closest(".js-security-role-view");if(r instanceof HTMLElement){D(r.dataset.id);return}if(!t.closest("button, a, input, select, textarea, label, summary, [data-page]")){const o=t.closest(".js-security-role-row, .js-security-role-card");o instanceof HTMLElement&&l.contains(o)&&D(o.dataset.id)}}),u instanceof HTMLElement&&u.addEventListener("hidden.bs.modal",()=>{j()}),n.searchScanner instanceof HTMLButtonElement&&n.searchScanner.addEventListener("click",()=>{F()&&q?.show()}),p instanceof HTMLElement&&(p.addEventListener("shown.bs.modal",async()=>{T(),await V(),await w()}),p.addEventListener("hidden.bs.modal",()=>{E(),s.file instanceof HTMLInputElement&&(s.file.value="")})),s.start instanceof HTMLButtonElement&&s.start.addEventListener("click",()=>w()),s.stop instanceof HTMLButtonElement&&s.stop.addEventListener("click",()=>{E(),m("Escaneo detenido.")}),s.camera instanceof HTMLSelectElement&&s.camera.addEventListener("change",()=>w()),s.file instanceof HTMLInputElement&&s.file.addEventListener("change",()=>le(s.file.files?.[0]||null)),window.addEventListener("resize",P),window.addEventListener("message",e=>{e.origin===window.location.origin&&e.data?.type===G&&x(!!e.data.active,{applyLocal:!1})}),k(),P(),b()})};document.readyState==="loading"?document.addEventListener("DOMContentLoaded",()=>$(document),{once:!0}):$(document);window.addEventListener("bis:app-content-mounted",L=>{$(L?.detail?.root||document)});
