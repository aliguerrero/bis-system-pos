const pe=(H=document)=>{const m=H.querySelector("#ventas-admin-app");if(m&&String(m.dataset.posAdminBooted||"0")!=="1"){m.dataset.posAdminBooted="1";const fe="bis:frame-shell-fullscreen",ve="bis:frame-shell-fullscreen-state",te="ventas-admin-local-fullscreen-open",_e=document.querySelector('meta[name="csrf-token"]')?.getAttribute("content")||"",ye=String(m.dataset.canUsePos||"0")==="1",W=String(m.dataset.isAdminPos||"0")==="1",k=m.dataset.isEmbed==="1"&&window.parent!==window,d={tabs:Array.from(m.querySelectorAll(".js-va-tab")),panels:Array.from(m.querySelectorAll(".js-va-panel")),search:m.querySelector(".js-va-search"),searchCaption:m.querySelector(".js-va-search-caption"),refresh:m.querySelector(".js-va-refresh"),fullscreen:m.querySelector(".js-va-fullscreen"),draftTableBody:m.querySelector(".js-va-drafts-table-body"),cartTableBody:m.querySelector(".js-va-carts-table-body"),creditTableBody:m.querySelector(".js-va-credits-table-body"),draftMobileList:m.querySelector(".js-va-drafts-mobile-list"),cartMobileList:m.querySelector(".js-va-carts-mobile-list"),creditMobileList:m.querySelector(".js-va-credits-mobile-list"),pagination:m.querySelector(".js-va-pagination"),detailModalEl:document.getElementById("ventasAdminDetailModal"),detailTitle:document.querySelector("#ventasAdminDetailModal .js-va-detail-title"),detailBody:document.querySelector("#ventasAdminDetailModal .js-va-detail-body")},he=(()=>{if(!d.detailModalEl)return null;const t=window.bootstrap?.Modal;return typeof t!="function"?null:new t(d.detailModalEl)})(),l={activeTab:String(m.dataset.defaultTab||"borradores").trim().toLowerCase(),searches:{borradores:"",carritos:"",creditos:""},rows:{borradores:[],carritos:[],creditos:[]},pages:{borradores:1,carritos:1,creditos:1},perPage:15,transferTargets:[],branchId:Number.parseInt(String(m.dataset.branchId||"0"),10)||0,equipoId:Number.parseInt(String(m.dataset.equipoId||"0"),10)||0,usdRateVes:Number.parseFloat(String(m.dataset.usdRate||"0")),fullscreen:!1},ae=()=>{if(!(d.fullscreen instanceof HTMLButtonElement))return;const t=d.fullscreen.querySelector("i");d.fullscreen.classList.toggle("is-active",l.fullscreen),d.fullscreen.setAttribute("aria-pressed",l.fullscreen?"true":"false"),d.fullscreen.setAttribute("title",l.fullscreen?"Salir de pantalla completa":"Pantalla completa"),d.fullscreen.setAttribute("aria-label",l.fullscreen?"Salir de pantalla completa":"Pantalla completa"),t instanceof HTMLElement&&(t.className=l.fullscreen?"bi bi-fullscreen-exit":"bi bi-arrows-fullscreen")},ge=()=>{document.documentElement.classList.toggle(te,l.fullscreen),document.body.classList.toggle(te,l.fullscreen),m.classList.toggle("is-view-fullscreen",l.fullscreen)},N=(t,{applyLocal:e=!k}={})=>{l.fullscreen=!!t,ae(),e&&ge()},ne=t=>{if(!k)return!1;try{return window.parent.postMessage({type:fe,active:!!t},window.location.origin),!0}catch{return!1}},E=t=>{const e=String(t||"").trim();if(e==="")return"";try{return new URL(e,window.location.href).toString()}catch{return e}},T={draftList:E(m.dataset.draftListUrl),draftShowTemplate:E(m.dataset.draftShowUrlTemplate),draftTransferTemplate:E(m.dataset.draftTransferUrlTemplate),draftDeleteTemplate:E(m.dataset.draftDeleteUrlTemplate),cartList:E(m.dataset.webCartListUrl),cartShowTemplate:E(m.dataset.webCartShowUrlTemplate),cartDeliveryOptionsTemplate:E(m.dataset.webCartDeliveryOptionsUrlTemplate),cartDeliveryAssignTemplate:E(m.dataset.webCartDeliveryAssignUrlTemplate),cartDeleteTemplate:E(m.dataset.webCartDeleteUrlTemplate),cashStatus:E(m.dataset.cashStatusUrl),creditList:E(m.dataset.creditListUrl),creditShowTemplate:E(m.dataset.creditShowUrlTemplate),creditCancelTemplate:E(m.dataset.creditCancelUrlTemplate),creditDeleteTemplate:E(m.dataset.creditDeleteUrlTemplate)},i=t=>String(t??"").replaceAll("&","&amp;").replaceAll("<","&lt;").replaceAll(">","&gt;").replaceAll('"',"&quot;").replaceAll("'","&#039;"),c=(t,e="")=>{const n=Number.parseFloat(String(t??"0")),a=(Number.isFinite(n)?n:0).toLocaleString("es-VE",{minimumFractionDigits:2,maximumFractionDigits:2}),s=String(e||"").trim();return s?`${s} ${a}`:a},C=t=>{const e=Number.parseFloat(String(t??""));return Number.isFinite(e)?e:null},f=(...t)=>{for(const e of t){const n=C(e);if(n!==null)return n}return null},q=(t,e)=>{const n=C(t),r=C(e);return n===null||r===null?!1:Math.abs(n-r)>=.01},M=t=>{const e=String(t||"").trim().toUpperCase();return e===""||e==="VEF"?"VES":e},Se=()=>{const t=Number.parseFloat(String(l.usdRateVes??"0"));return Number.isFinite(t)&&t>0?t:null},x=t=>{const e=C(t);e!==null&&e>0&&(l.usdRateVes=e)},Te=(t,e,n)=>{const r=C(t);if(r===null)return null;const a=M(e),s=M(n);if(a===s)return r;const u=Se();return u===null?null:a==="VES"&&s==="USD"?Math.round(r/u*100)/100:a==="USD"&&s==="VES"?Math.round(r*u*100)/100:null},v=({amount:t,currency:e,alternateAmount:n=null,alternateCurrency:r="",primaryLabel:a="",alternateLabel:s="",className:u=""})=>{const b=M(e),p=C(t),o=String(a||c(p??0,b));let _=M(r),S=C(n);if(S===null&&(_=b==="USD"?"VES":"USD",S=Te(p,b,_)),S===null||_===b)return`<span class="${i(u)}">${i(o)}</span>`;const V=String(s||c(S,_)),y=_==="USD"?"Mostrar equivalente en dolares":"Mostrar equivalente en bolivares",h=["btn","btn-link","ventas-admin-money-toggle",u].filter(xe=>String(xe||"").trim()!=="").join(" ");return`
            <button
                type="button"
                class="${i(h)}"
                data-money-toggle="1"
                data-primary-label="${i(o)}"
                data-alt-label="${i(V)}"
                title="${i(y)}"
                aria-label="${i(y)}"
            >${i(o)}</button>
        `.trim()},g=({action:t,id:e,title:n,icon:r,tone:a,disabled:s=!1})=>`
        <button
            type="button"
            class="btn btn-icon-only ventas-admin-action-btn ventas-admin-action-btn-${i(a)}"
            data-va-action="${i(t)}"
            data-id="${Number.parseInt(String(e||"0"),10)||0}"
            title="${i(n)}"
            aria-label="${i(n)}"
            ${s?"disabled":""}
        >
            <i class="bi ${i(r)}" aria-hidden="true"></i>
        </button>
    `.trim(),Ee=t=>{const e=String(t||"").trim();if(e==="")return"";let n=e.replace(/\D+/g,"");return n.startsWith("00")&&(n=n.slice(2)),n.length===11&&n.startsWith("0")&&(n=`58${n.slice(1)}`),n.length===10&&n.startsWith("4")&&(n=`58${n}`),n.length>=8?n:""},Le=(t,e="")=>{const n=Ee(t);if(n==="")return"";const r=String(e||"").trim();return r!==""?`https://wa.me/${n}?text=${encodeURIComponent(r)}`:`https://wa.me/${n}`},re=(t,e="")=>{const n=String(t||"").trim(),r=Le(n,e);return r===""?'<span class="text-muted">Sin telefono</span>':`
            <a
                class="ventas-admin-whatsapp-link"
                href="${i(r)}"
                target="_blank"
                rel="noopener noreferrer"
                title="Abrir WhatsApp del cliente"
            >
                <i class="bi bi-whatsapp" aria-hidden="true"></i>
                <span>${i(n)}</span>
            </a>
        `.trim()},$e=({target:t,title:e,hideTitle:n="",icon:r,tone:a,disabled:s=!1})=>`
        <button
            type="button"
            class="btn btn-icon-only ventas-admin-action-btn ventas-admin-action-btn-${i(a)} ventas-admin-detail-icon-btn"
            data-va-detail-reveal="${i(t)}"
            data-va-detail-title-show="${i(e)}"
            data-va-detail-title-hide="${i(n||e)}"
            title="${i(e)}"
            aria-label="${i(e)}"
            aria-expanded="false"
            ${s?"disabled":""}
        >
            <i class="bi ${i(r)}" aria-hidden="true"></i>
        </button>
    `.trim(),we=(t={})=>{const e=String(t.cliente_nombre||t.cliente_label||"").split("|").pop().trim()||"cliente",n=String(t.documento_numero||"").trim(),r=C(t.saldo_usd)??0,a=C(t.saldo_ves_hoy),s=String(t.tasa_hoy_usd_ves_label||"").trim();return r>.009?[`Hola ${e} 👋`,"","Te saludamos de *BIS SYSTEM*. Queríamos recordarte de forma amable que tienes un saldo pendiente en tu cuenta a crédito.",n!==""?`*Factura:* ${n}`:null,`*Saldo pendiente:* ${c(r,"USD")}`,a!==null?`*Equivalente hoy:* ${c(a,"VES")}${s!==""?` | tasa ${s}`:""}`:null,"","Cuando puedas, por favor indícanos por esta vía la referencia o el método de pago para actualizar tu cuenta.","","¡Gracias por tu confianza! 🙌"].filter(p=>p!==null).join(`
`):[`Hola ${e} 👋`,"","Te saludamos de *BIS SYSTEM*. Queríamos contactarte sobre tu cuenta a crédito.",n!==""?`*Factura:* ${n}`:null,"","Quedamos atentos por esta vía. ¡Gracias por tu confianza! 🙌"].filter(b=>b!==null).join(`
`)},A=(t,e)=>String(t||"").replace("__id__",String(e||"0")),w=(t,e)=>{const n=String(e||"").trim();if(n!==""){if(window.BISAlerts?.toast){window.BISAlerts.toast(t,n);return}window.alert(n)}},j=t=>window.BISAlerts?.confirm?window.BISAlerts.confirm(t):Promise.resolve({isConfirmed:window.confirm(String(t?.text||t?.title||"Confirmar"))}),se=()=>{try{if(window.top&&window.top!==window&&window.top.BISAlerts)return window.top.BISAlerts}catch{}return window.BISAlerts||null},z=t=>!!(t&&t.nodeType===1&&typeof t.querySelector=="function"),G=t=>{const e=t?.ownerDocument?.defaultView||window;return!!(e.HTMLInputElement&&t instanceof e.HTMLInputElement)},Ae=t=>{const e=t?.ownerDocument?.defaultView||window;return!!(e.HTMLButtonElement&&t instanceof e.HTMLButtonElement)},le=t=>{const e=t?.ownerDocument?.defaultView||window;return!!(e.HTMLSelectElement&&t instanceof e.HTMLSelectElement)},I=(t=null)=>{if(z(t))return t;const e=se()?.getPopup?.();return z(e)?e:null},Q=t=>{const e=String(t||"").trim();if(e==="")return;const n=se();if(typeof n?.showValidationMessage=="function"){n.showValidationMessage(e);return}window.Swal?.showValidationMessage(e)},P=(t,e={})=>{const n=new URL(t,window.location.href);return Object.entries(e).forEach(([r,a])=>{const s=String(a??"").trim();s!==""&&n.searchParams.set(r,s)}),n.toString()},$=()=>{const t=Number.parseInt(String(l.branchId||0),10);return Number.isFinite(t)&&t>0?t:0},F=(t=null)=>{const n=[t?.meta?.sucursal_id,t?.branch_id,t?.data?.sucursal_id,t?.data?.cierre?.sucursal_id].map(r=>Number.parseInt(String(r||0),10)).find(r=>Number.isFinite(r)&&r>0);Number.isFinite(n)&&n>0&&(l.branchId=n)},L=async(t,e="GET",n=null)=>{const r=new AbortController,s=window.setTimeout(()=>r.abort(),15e3),u={Accept:"application/json","X-Requested-With":"XMLHttpRequest"};e!=="GET"&&(u["X-CSRF-TOKEN"]=_e),n!==null&&(u["Content-Type"]="application/json");try{const b=await fetch(t,{method:e,headers:u,body:n!==null?JSON.stringify(n):void 0,signal:r.signal}),p=await b.json().catch(()=>({}));if(!b.ok||p?.ok===!1){const o=new Error(String(p?.message||"No se pudo completar la operacion."));throw o.payload=p,o}return p}catch(b){throw b instanceof DOMException&&b.name==="AbortError"?new Error("Tiempo de espera agotado al consultar el servidor. Verifica la conexion e intenta de nuevo."):b}finally{window.clearTimeout(s)}},D=(t,e)=>{const n=`<tr><td colspan="7" class="text-center text-muted py-4">${i(e)}</td></tr>`,r=`<div class="products-mobile-empty ventas-admin-empty">${i(e)}</div>`;t==="borradores"&&(d.draftTableBody&&(d.draftTableBody.innerHTML=n),d.draftMobileList&&(d.draftMobileList.innerHTML=r)),t==="carritos"&&(d.cartTableBody&&(d.cartTableBody.innerHTML=n),d.cartMobileList&&(d.cartMobileList.innerHTML=r)),t==="creditos"&&(d.creditTableBody&&(d.creditTableBody.innerHTML=n),d.creditMobileList&&(d.creditMobileList.innerHTML=r))},X=t=>{const e=Array.isArray(l.rows[t])?l.rows[t]:[],n=Math.max(1,Math.ceil(e.length/l.perPage)),r=Math.min(Math.max(1,Number.parseInt(String(l.pages[t]||1),10)||1),n);l.pages[t]=r;const a=(r-1)*l.perPage;return e.slice(a,a+l.perPage)},U=()=>{if(!(d.pagination instanceof HTMLElement))return;const t=l.activeTab,e=Array.isArray(l.rows[t])?l.rows[t]:[],n=Math.max(1,Math.ceil(e.length/l.perPage)),r=Math.min(Math.max(1,Number.parseInt(String(l.pages[t]||1),10)||1),n);if(l.pages[t]=r,n<=1){d.pagination.innerHTML="";return}const a=Math.max(1,r-2),s=Math.min(n,r+2),u=[];for(let b=a;b<=s;b+=1)u.push(`
                <button type="button" class="master-page-btn ${b===r?"is-active":""}" data-page="${b}" ${b===r?'aria-current="page"':""}>
                    ${b}
                </button>
            `);d.pagination.innerHTML=`
            <button type="button" class="master-page-btn" data-page="${Math.max(1,r-1)}" ${r<=1?"disabled":""} aria-label="Pagina anterior">
                <i class="bi bi-chevron-left" aria-hidden="true"></i>
            </button>
            ${u.join("")}
            <button type="button" class="master-page-btn" data-page="${Math.min(n,r+1)}" ${r>=n?"disabled":""} aria-label="Pagina siguiente">
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </button>
            <span class="master-page-info">Pagina ${r} de ${n}</span>
        `},ie=()=>{if((Array.isArray(l.rows.borradores)?l.rows.borradores:[]).length===0){D("borradores","Sin borradores en esta sucursal."),U();return}const e=X("borradores"),n=a=>f(a?.total_hoy,a?.total)??0,r=a=>f(a?.total_hoy_usd);d.draftTableBody&&(d.draftTableBody.innerHTML=e.map(a=>`
                <tr>
                    <td><span class="master-code-chip">${i(a.documento_numero||"#"+a.id)}</span></td>
                    <td>${i(a.cliente_label||"Consumidor final")}</td>
                    <td>${v({amount:n(a),currency:a.moneda||"VES",alternateAmount:r(a),alternateCurrency:"USD",primaryLabel:c(n(a),a.moneda||"VES"),alternateLabel:r(a)!==null?c(r(a),"USD"):""})}</td>
                    <td>${i(a.fecha_label||"-")}</td>
                    <td>${i(a.equipo_label||"Sin caja")}</td>
                    <td>${a.lock_vigente?`<span class="ventas-admin-lock-chip">${i(a.lock_equipo_label||"Bloqueado")}</span>`:'<span class="text-muted">Libre</span>'}</td>
                    <td class="text-end">
                        <div class="ventas-admin-actions">
                            ${g({action:"draft-view",id:a.id,title:"Ver borrador",icon:"bi-eye",tone:"view"})}
                            ${g({action:"draft-transfer",id:a.id,title:a.can_transfer?"Transferir borrador":"No se puede transferir porque esta bloqueado en otra caja",icon:"bi-arrow-left-right",tone:"transfer",disabled:!a.can_transfer})}
                            ${g({action:"draft-delete",id:a.id,title:a.can_delete?"Eliminar borrador":"No se puede eliminar porque esta bloqueado en otra caja",icon:"bi-trash3",tone:"delete",disabled:!a.can_delete})}
                        </div>
                    </td>
                </tr>
            `).join("")),d.draftMobileList&&(d.draftMobileList.innerHTML=e.map(a=>`
                <article class="products-mobile-card ventas-admin-mobile-card">
                    <header class="ventas-admin-mobile-head">
                        <strong>${i(a.documento_numero||"#"+a.id)}</strong>
                        <span>${v({amount:n(a),currency:a.moneda||"VES",alternateAmount:r(a),alternateCurrency:"USD",primaryLabel:c(n(a),a.moneda||"VES"),alternateLabel:r(a)!==null?c(r(a),"USD"):""})}</span>
                    </header>
                    <div class="ventas-admin-mobile-meta">${i(a.cliente_label||"Consumidor final")}</div>
                    <div class="ventas-admin-mobile-meta">${a.lock_vigente?`Abierto en: ${i(a.lock_equipo_label||"Caja")}`:"Estado: libre"}</div>
                    <footer class="ventas-admin-mobile-actions">
                        ${g({action:"draft-view",id:a.id,title:"Ver borrador",icon:"bi-eye",tone:"view"})}
                        ${g({action:"draft-transfer",id:a.id,title:a.can_transfer?"Transferir borrador":"No se puede transferir porque esta bloqueado en otra caja",icon:"bi-arrow-left-right",tone:"transfer",disabled:!a.can_transfer})}
                        ${g({action:"draft-delete",id:a.id,title:a.can_delete?"Eliminar borrador":"No se puede eliminar porque esta bloqueado en otra caja",icon:"bi-trash3",tone:"delete",disabled:!a.can_delete})}
                    </footer>
                </article>
            `).join(""))},oe=()=>{if((Array.isArray(l.rows.carritos)?l.rows.carritos:[]).length===0){D("carritos","Sin carritos web guardados.");return}const e=X("carritos"),n=a=>f(a?.total_hoy_ves,a?.pedido_online?.total_ves,a?.monto_total)??0,r=a=>f(a?.total_hoy_usd,a?.pedido_online?.total_usd);d.cartTableBody&&(d.cartTableBody.innerHTML=e.map(a=>`
                <tr>
                    <td>${i(a.cliente_documento||"")}${a.cliente_documento?" | ":""}${i(a.cliente_nombre||"Cliente web")}</td>
                    <td>${Number.parseInt(String(a.items_total||0),10)||0}</td>
                    <td>${v({amount:n(a),currency:"VES",alternateAmount:r(a),alternateCurrency:"USD",primaryLabel:c(n(a),"VES"),alternateLabel:r(a)!==null?c(r(a),"USD"):""})}</td>
                    <td>
                        <div>${i(a.estado_label||a.estado||"-")}</div>
                        ${a.pedido_online?`<small class="text-muted">${i(a.pedido_online.tipo_entrega_label||"-")}${a.pedido_online.payment_status_label?" | "+i(a.pedido_online.payment_status_label):""}</small>`:'<small class="text-muted">Sin pedido online</small>'}
                    </td>
                    <td>${a.lock_vigente?`<span class="ventas-admin-lock-chip">${i(a.lock_equipo_label||"En caja")}</span>`:'<span class="text-muted">Libre</span>'}</td>
                    <td>${i(a.updated_at_label||"-")}</td>
                    <td class="text-end"><div class="ventas-admin-actions">
                        ${g({action:"cart-view",id:a.id,title:"Ver carrito web",icon:"bi-eye",tone:"view"})}
                        ${g({action:"cart-delivery",id:a.id,title:a.pedido_online&&a.pedido_online.tipo_entrega==="delivery"?"Asignar delivery":"Disponible solo para pedidos delivery",icon:"bi-truck",tone:"delivery",disabled:!(a.pedido_online&&a.pedido_online.tipo_entrega==="delivery")})}
                        ${g({action:"cart-delete",id:a.id,title:"Eliminar carrito web",icon:"bi-trash3",tone:"delete"})}
                    </div></td>
                </tr>
            `).join("")),d.cartMobileList&&(d.cartMobileList.innerHTML=e.map(a=>`
                <article class="products-mobile-card ventas-admin-mobile-card">
                    <header class="ventas-admin-mobile-head">
                        <strong>${i(a.cliente_nombre||"Cliente web")}</strong>
                        <span>${v({amount:n(a),currency:"VES",alternateAmount:r(a),alternateCurrency:"USD",primaryLabel:c(n(a),"VES"),alternateLabel:r(a)!==null?c(r(a),"USD"):""})}</span>
                    </header>
                    <div class="ventas-admin-mobile-meta">${i(a.estado_label||a.estado||"-")} | Items: ${Number.parseInt(String(a.items_total||0),10)||0}</div>
                    <div class="ventas-admin-mobile-meta">${a.pedido_online?`${i(a.pedido_online.tipo_entrega_label||"-")} | ${i(a.pedido_online.payment_status_label||"-")}`:"Sin pedido online"}</div>
                    <div class="ventas-admin-mobile-meta">${a.lock_vigente?`Abierto en: ${i(a.lock_equipo_label||"Caja")}`:"Estado: libre"}</div>
                    <footer class="ventas-admin-mobile-actions">
                        ${g({action:"cart-view",id:a.id,title:"Ver carrito web",icon:"bi-eye",tone:"view"})}
                        ${g({action:"cart-delivery",id:a.id,title:a.pedido_online&&a.pedido_online.tipo_entrega==="delivery"?"Asignar delivery":"Disponible solo para pedidos delivery",icon:"bi-truck",tone:"delivery",disabled:!(a.pedido_online&&a.pedido_online.tipo_entrega==="delivery")})}
                        ${g({action:"cart-delete",id:a.id,title:"Eliminar carrito web",icon:"bi-trash3",tone:"delete"})}
                    </footer>
                </article>
            `).join(""))},de=()=>{if((Array.isArray(l.rows.creditos)?l.rows.creditos:[]).length===0){D("creditos","Sin cuentas a credito en esta sucursal.");return}const e=X("creditos"),n=s=>String(s?.estado||"").trim().toLowerCase(),r=s=>{const u=n(s);return u==="pagado"?"is-paid":u==="anulada"||u==="cancelada"?"is-canceled":"is-open"},a=s=>{const u=n(s);return u==="anulada"||u==="cancelada"?"Si":"No"};d.creditTableBody&&(d.creditTableBody.innerHTML=e.map(s=>`
                <tr class="ventas-admin-credit-row ${r(s)}">
                    <td><span class="master-code-chip">${i(s.documento_numero||"#"+s.id)}</span></td>
                    <td>${i(s.cliente_label||"Cliente")}</td>
                    <td>
                        <span class="ventas-admin-credit-state ${r(s)}">${i(s.estado_label||s.estado||"-")}</span>
                        <small class="ventas-admin-credit-flag">Cancelado: ${i(a(s))}</small>
                    </td>
                    <td>${v({amount:s.total_usd,currency:"USD",primaryLabel:c(s.total_usd??0,"USD")})}</td>
                    <td>${v({amount:s.saldo_usd,currency:"USD",alternateAmount:s.saldo_ves_hoy,alternateCurrency:"VES",primaryLabel:c(s.saldo_usd??0,"USD"),alternateLabel:s.saldo_ves_hoy!==null&&s.saldo_ves_hoy!==void 0?c(s.saldo_ves_hoy,"VES"):""})}</td>
                    <td>${s.lock_vigente?`<span class="ventas-admin-lock-chip">${i(s.lock_equipo_label||"En caja")}</span>`:'<span class="text-muted">Libre</span>'}</td>
                    <td class="text-end"><div class="ventas-admin-actions">
                        ${g({action:"credit-view",id:s.id,title:"Ver cuenta a credito",icon:"bi-eye",tone:"view"})}
                        ${g({action:"credit-cancel",id:s.id,title:s.can_cancel===!1?s.cancel_block_reason||"No anulable":"Anular cuenta a credito",icon:"bi-x-octagon",tone:"cancel",disabled:s.can_cancel===!1})}
                        ${g({action:"credit-delete",id:s.id,title:s.can_delete===!1?s.delete_block_reason||"No eliminable":"Eliminar cuenta a credito",icon:"bi-trash3",tone:"delete",disabled:s.can_delete===!1})}
                    </div></td>
                </tr>
            `).join("")),d.creditMobileList&&(d.creditMobileList.innerHTML=e.map(s=>`
                <article class="products-mobile-card ventas-admin-mobile-card ${r(s)}">
                    <header class="ventas-admin-mobile-head">
                        <strong>${i(s.documento_numero||"#"+s.id)}</strong>
                        <span>${v({amount:s.saldo_usd,currency:"USD",alternateAmount:s.saldo_ves_hoy,alternateCurrency:"VES",primaryLabel:c(s.saldo_usd??0,"USD"),alternateLabel:s.saldo_ves_hoy!==null&&s.saldo_ves_hoy!==void 0?c(s.saldo_ves_hoy,"VES"):""})}</span>
                    </header>
                    <div class="ventas-admin-mobile-meta">${i(s.cliente_label||"Cliente")}</div>
                    <div class="ventas-admin-mobile-meta">
                        <span class="ventas-admin-credit-state ${r(s)}">${i(s.estado_label||s.estado||"-")}</span>
                        <span class="ventas-admin-credit-flag">Cancelado: ${i(a(s))}</span>
                    </div>
                    <div class="ventas-admin-mobile-meta">${s.lock_vigente?`Abierto en: ${i(s.lock_equipo_label||"Caja")}`:"Estado: libre"}</div>
                    <footer class="ventas-admin-mobile-actions">
                        ${g({action:"credit-view",id:s.id,title:"Ver cuenta a credito",icon:"bi-eye",tone:"view"})}
                        ${g({action:"credit-cancel",id:s.id,title:s.can_cancel===!1?s.cancel_block_reason||"No anulable":"Anular cuenta a credito",icon:"bi-x-octagon",tone:"cancel",disabled:s.can_cancel===!1})}
                        ${g({action:"credit-delete",id:s.id,title:s.can_delete===!1?s.delete_block_reason||"No eliminable":"Eliminar cuenta a credito",icon:"bi-trash3",tone:"delete",disabled:s.can_delete===!1})}
                    </footer>
                </article>
            `).join(""))},ce=()=>{l.activeTab==="borradores"&&ie(),l.activeTab==="carritos"&&oe(),l.activeTab==="creditos"&&de(),U()},B=t=>t.map(({label:e,value:n,isHtml:r=!1})=>`
            <div class="ventas-admin-detail-row">
                <span>${i(e||"-")}</span>
                <strong>${r?String(n??"-"):i(n??"-")}</strong>
            </div>
        `).join(""),De=t=>{const e=t&&typeof t=="object"?t:{},n=Array.isArray(e.items)?e.items:[],r=f(e.subtotal_hoy,e.subtotal)??0,a=f(e.subtotal_hoy_usd),s=f(e.iva_hoy,e.iva)??0,u=f(e.iva_hoy_usd),b=f(e.igtf_hoy,e.igtf)??0,p=f(e.igtf_hoy_usd),o=f(e.total_hoy,e.total)??0,_=f(e.total_hoy_usd),S=q(e.subtotal_hoy,e.subtotal)||q(e.iva_hoy,e.iva)||q(e.total_hoy,e.total),V=n.length>0?`
                <div class="table-responsive ventas-admin-detail-table-wrap">
                    <table class="table table-sm align-middle mb-0 ventas-admin-detail-table">
                        <thead>
                            <tr>
                                <th>Descripcion</th>
                                <th class="text-end">Cant.</th>
                                <th class="text-end">P. Unit.</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${n.map(y=>`
                                <tr>
                                    <td>${i(y.descripcion||"Item")}</td>
                                    <td class="text-end">${i(y.cantidad_label||y.cantidad||"0")}</td>
                                    <td class="text-end">${v({amount:f(y.precio_unitario_hoy,y.precio_unitario)??0,currency:e.moneda||"VES",alternateAmount:f(y.precio_unitario_hoy_usd),alternateCurrency:"USD",primaryLabel:c(f(y.precio_unitario_hoy,y.precio_unitario)??0,e.moneda||"VES"),alternateLabel:f(y.precio_unitario_hoy_usd)!==null?c(y.precio_unitario_hoy_usd,"USD"):""})}</td>
                                    <td class="text-end fw-semibold">${v({amount:f(y.total_hoy,y.total)??0,currency:e.moneda||"VES",alternateAmount:f(y.total_hoy_usd),alternateCurrency:"USD",primaryLabel:c(f(y.total_hoy,y.total)??0,e.moneda||"VES"),alternateLabel:f(y.total_hoy_usd)!==null?c(y.total_hoy_usd,"USD"):""})}</td>
                                </tr>
                            `).join("")}
                        </tbody>
                    </table>
                </div>
            `:'<div class="text-muted small">Sin items.</div>';return`
            <div class="ventas-admin-detail-grid">
                <section class="ventas-admin-detail-block">
                    <h6>Cabecera</h6>
                    ${B([{label:"Documento",value:e.documento_numero||"-"},{label:"Fecha",value:e.fecha_label||"-"},{label:"Cliente",value:e.cliente_label||"Consumidor final"},{label:"Caja",value:e.equipo_label||"Sin caja"},{label:"Estado",value:e.estado||"borrador"}])}
                </section>
                <section class="ventas-admin-detail-block">
                    <h6>Totales</h6>
                    ${B([{label:"Subtotal hoy",value:v({amount:r,currency:e.moneda||"VES",alternateAmount:a,alternateCurrency:"USD",primaryLabel:c(r,e.moneda||"VES"),alternateLabel:a!==null?c(a,"USD"):""}),isHtml:!0},{label:"IVA hoy",value:v({amount:s,currency:e.moneda||"VES",alternateAmount:u,alternateCurrency:"USD",primaryLabel:c(s,e.moneda||"VES"),alternateLabel:u!==null?c(u,"USD"):""}),isHtml:!0},{label:"IGTF hoy",value:v({amount:b,currency:e.moneda||"VES",alternateAmount:p,alternateCurrency:"USD",primaryLabel:c(b,e.moneda||"VES"),alternateLabel:p!==null?c(p,"USD"):""}),isHtml:!0},{label:"Total hoy",value:v({amount:o,currency:e.moneda||"VES",alternateAmount:_,alternateCurrency:"USD",primaryLabel:c(o,e.moneda||"VES"),alternateLabel:_!==null?c(_,"USD"):""}),isHtml:!0},...S?[{label:"Subtotal guardado",value:c(e.subtotal??0,e.moneda||"VES")},{label:"IVA guardado",value:c(e.iva??0,e.moneda||"VES")},{label:"Total guardado",value:c(e.total??0,e.moneda||"VES")}]:[],...String(e.tasa_hoy_usd_ves_label||"").trim()!==""?[{label:"Tasa hoy",value:e.tasa_hoy_usd_ves_label}]:[]])}
                </section>
                <section class="ventas-admin-detail-block ventas-admin-detail-block-wide">
                    <h6>Items</h6>
                    ${V}
                </section>
            </div>
        `},Ce=t=>{const e=t&&typeof t=="object"?t:{},n=Array.isArray(e.items)?e.items:[],r=e.pedido_online&&typeof e.pedido_online=="object"?e.pedido_online:null,a=r&&String(r.tipo_entrega||"").trim().toLowerCase()==="delivery",s=f(e.productos_hoy_ves,r?.subtotal_ves,e.total)??0,u=f(e.productos_hoy_usd,r?.subtotal_usd),b=a?f(e.delivery_hoy_ves,r?.delivery_costo_ves)??0:0,p=a?f(e.delivery_hoy_usd,r?.delivery_costo_usd)??0:0,o=f(e.total_hoy_ves,r?.total_ves)??s+b,_=f(e.total_hoy_usd,r?.total_usd)??(u!==null?u+p:null),S=q(e.total_hoy_ves,e.total)||q(e.total_hoy_ves,r?.total_ves),V=String(r?.cliente_telefono||e.cliente_telefono||"").trim(),y=n.length>0?`
                <div class="table-responsive ventas-admin-detail-table-wrap">
                    <table class="table table-sm align-middle mb-0 ventas-admin-detail-table">
                        <thead>
                            <tr>
                                <th>Descripcion</th>
                                <th class="text-end">Cant.</th>
                                <th class="text-end">P. Unit.</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${n.map(h=>`
                                <tr>
                                    <td>${i(h.descripcion||"Producto")}</td>
                                    <td class="text-end">${i(h.cantidad||"0")}</td>
                                    <td class="text-end">${v({amount:f(h.precio_unitario_hoy_ves,h.precio_unitario)??0,currency:"VES",alternateAmount:f(h.precio_unitario_hoy_usd,h.precio_unitario_usd),alternateCurrency:"USD",primaryLabel:c(f(h.precio_unitario_hoy_ves,h.precio_unitario)??0,"VES"),alternateLabel:c(f(h.precio_unitario_hoy_usd,h.precio_unitario_usd)??0,"USD")})}</td>
                                    <td class="text-end fw-semibold">${v({amount:f(h.total_hoy_ves,h.total)??0,currency:"VES",alternateAmount:f(h.total_hoy_usd,h.total_usd),alternateCurrency:"USD",primaryLabel:c(f(h.total_hoy_ves,h.total)??0,"VES"),alternateLabel:c(f(h.total_hoy_usd,h.total_usd)??0,"USD")})}</td>
                                </tr>
                            `).join("")}
                        </tbody>
                    </table>
                </div>
            `:'<div class="text-muted small">Sin items.</div>';return`
            <div class="ventas-admin-detail-grid">
                <section class="ventas-admin-detail-block">
                    <h6>Cabecera</h6>
                    ${B([{label:"Cliente",value:e.cliente_nombre||"Cliente web"},{label:"Documento",value:e.cliente_documento||"-"},{label:"WhatsApp",value:re(V),isHtml:!0},{label:"Estado",value:e.estado_label||e.estado||"-"},{label:"Pedido online",value:e.pedido_online?.estado_label||"Sin pedido"},{label:"Entrega",value:e.pedido_online?.tipo_entrega_label||"-"},{label:"Pago",value:e.pedido_online?.payment_status_label||"-"},{label:"Expira",value:e.expires_at_label||"-"},{label:"Bloqueo caja",value:e.lock_vigente?e.lock_equipo_label||"En caja":"Libre"}])}
                </section>
                <section class="ventas-admin-detail-block">
                    <h6>Totales</h6>
                    ${B([{label:"Items",value:String(Number.parseInt(String(e.items_total||0),10)||0)},{label:a?"Subtotal productos hoy":"Total hoy",value:v({amount:s,currency:"VES",alternateAmount:u,alternateCurrency:"USD",primaryLabel:c(s,"VES"),alternateLabel:u!==null?c(u,"USD"):""}),isHtml:!0},...a?[{label:"Delivery hoy",value:v({amount:b,currency:"VES",alternateAmount:p,alternateCurrency:"USD",primaryLabel:c(b,"VES"),alternateLabel:c(p,"USD")}),isHtml:!0},{label:"Total con delivery hoy",value:v({amount:o,currency:"VES",alternateAmount:_,alternateCurrency:"USD",primaryLabel:c(o,"VES"),alternateLabel:_!==null?c(_,"USD"):""}),isHtml:!0}]:[],...S?[{label:a?"Total guardado":"Monto guardado",value:c(f(r?.total_ves,e.total,e.monto_total)??0,"VES")}]:[],...String(e.tasa_hoy_usd_ves_label||"").trim()!==""?[{label:"Tasa hoy",value:e.tasa_hoy_usd_ves_label}]:[],{label:"Actualizado",value:e.updated_at_label||"-"}])}
                </section>
                <section class="ventas-admin-detail-block ventas-admin-detail-block-wide">
                    <h6>Items</h6>
                    ${y}
                </section>
            </div>
        `},Me=t=>{const e=t&&typeof t=="object"?t:{},n=Array.isArray(e.items)?e.items:[],r=Array.isArray(e.abonos)?e.abonos:[],a=String(e.cliente_telefono||"").trim(),s=we(e),u=n.length>0?`
                <div class="table-responsive ventas-admin-detail-table-wrap">
                    <table class="table table-sm align-middle mb-0 ventas-admin-detail-table">
                        <thead>
                            <tr>
                                <th>Descripcion</th>
                                <th class="text-end">Cant.</th>
                                <th class="text-end">P. Unit.</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${n.map(o=>`
                                <tr>
                                    <td>${i(o.descripcion||"Item")}</td>
                                    <td class="text-end">${i(o.cantidad_label||o.cantidad||"0")}</td>
                                    <td class="text-end">${v({amount:o.precio_unitario,currency:"VES",alternateAmount:o.precio_unitario_usd,alternateCurrency:"USD",primaryLabel:c(o.precio_unitario??0,"VES"),alternateLabel:o.precio_unitario_usd!==null&&o.precio_unitario_usd!==void 0?c(o.precio_unitario_usd,"USD"):""})}</td>
                                    <td class="text-end fw-semibold">${v({amount:o.total,currency:"VES",alternateAmount:o.total_usd,alternateCurrency:"USD",primaryLabel:c(o.total??0,"VES"),alternateLabel:o.total_usd!==null&&o.total_usd!==void 0?c(o.total_usd,"USD"):""})}</td>
                                </tr>
                            `).join("")}
                        </tbody>
                    </table>
                </div>
            `:'<div class="text-muted small">Sin articulos registrados.</div>',b=$e({target:"credit-items",title:n.length>0?"Ver articulos de la cuenta":"Sin articulos registrados",hideTitle:"Ocultar articulos de la cuenta",icon:"bi-cart3",tone:"cart",disabled:n.length===0}),p=r.length>0?`
                <div class="table-responsive ventas-admin-detail-table-wrap">
                    <table class="table table-sm align-middle mb-0 ventas-admin-detail-table">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Metodo</th>
                                <th class="text-end">Monto</th>
                                <th class="text-end">Equiv. USD</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${r.map(o=>`
                                <tr>
                                    <td>${i(o.fecha_label||"-")}</td>
                                    <td>${i(o.metodo||"-")}</td>
                                    <td class="text-end">${v({amount:M(o.moneda)==="USD"?o.monto_usd_equivalente:o.monto_ves,currency:M(o.moneda)==="USD"?"USD":"VES",alternateAmount:M(o.moneda)==="USD"?o.monto_ves:o.monto_usd_equivalente,alternateCurrency:M(o.moneda)==="USD"?"VES":"USD",primaryLabel:c(o.monto??0,o.moneda||"VES"),alternateLabel:M(o.moneda)==="USD"?c(o.monto_ves??0,"VES"):c(o.monto_usd_equivalente??0,"USD")})}</td>
                                    <td class="text-end fw-semibold">${v({amount:o.monto_usd_equivalente,currency:"USD",alternateAmount:o.monto_ves,alternateCurrency:"VES",primaryLabel:c(o.monto_usd_equivalente??0,"USD"),alternateLabel:c(o.monto_ves??0,"VES")})}</td>
                                </tr>
                            `).join("")}
                        </tbody>
                    </table>
                </div>
            `:'<div class="text-muted small">Sin abonos registrados.</div>';return`
            <div class="ventas-admin-detail-grid">
                <section class="ventas-admin-detail-block">
                    <h6>Cuenta credito</h6>
                    ${B([{label:"Factura",value:e.documento_numero||"-"},{label:"Cliente",value:e.cliente_label||"-"},{label:"WhatsApp",value:re(a,s),isHtml:!0},{label:"Estado",value:e.estado_label||e.estado||"-"},{label:"Emitida",value:e.emitida_en_label||e.fecha_label||"-"},{label:"Bloqueo caja",value:e.lock_vigente?e.lock_equipo_label||"En caja":"Libre"},{label:"Articulos",value:b,isHtml:!0}])}
                </section>
                <section class="ventas-admin-detail-block">
                    <h6>Resumen</h6>
                    ${B([{label:"Total USD",value:v({amount:e.total_usd,currency:"USD",primaryLabel:c(e.total_usd??0,"USD")}),isHtml:!0},{label:"Abonado USD",value:v({amount:e.abonado_usd,currency:"USD",primaryLabel:c(e.abonado_usd??0,"USD")}),isHtml:!0},{label:"Saldo USD",value:v({amount:e.saldo_usd,currency:"USD",alternateAmount:e.saldo_ves_hoy,alternateCurrency:"VES",primaryLabel:c(e.saldo_usd??0,"USD"),alternateLabel:e.saldo_ves_hoy!==null&&e.saldo_ves_hoy!==void 0?c(e.saldo_ves_hoy,"VES"):""}),isHtml:!0},{label:"Saldo VES (hoy)",value:e.saldo_ves_hoy!==null&&e.saldo_ves_hoy!==void 0?v({amount:e.saldo_ves_hoy,currency:"VES",alternateAmount:e.saldo_usd,alternateCurrency:"USD",primaryLabel:c(e.saldo_ves_hoy,"VES"),alternateLabel:c(e.saldo_usd??0,"USD")}):"-",isHtml:e.saldo_ves_hoy!==null&&e.saldo_ves_hoy!==void 0},{label:"Tasa hoy",value:e.tasa_hoy_usd_ves_label||"-"}])}
                </section>
                <section class="ventas-admin-detail-block ventas-admin-detail-block-wide ventas-admin-detail-reveal" data-va-detail-section="credit-items" hidden>
                    <h6>Articulos de la cuenta</h6>
                    ${u}
                </section>
                <section class="ventas-admin-detail-block ventas-admin-detail-block-wide">
                    <h6>Abonos</h6>
                    ${p}
                </section>
            </div>
        `},J=(t,e)=>{d.detailTitle&&(d.detailTitle.textContent=t),d.detailBody&&(d.detailBody.innerHTML=e),he?.show()},R=async(t,e,n,r={})=>{const a=!!r.forcePassword;if(W&&!a)return{confirmed:!!(await j({icon:"warning",title:t,text:e,showCancelButton:!0,confirmButtonText:n,cancelButtonText:"Cancelar"}))?.isConfirmed,password:""};const s=await j({icon:"warning",title:t,html:`
                <p class="mb-2">${i(e)}</p>
                <label class="form-label" for="va_admin_password">Clave admin</label>
                <div class="input-group">
                    <input id="va_admin_password" type="password" class="form-control" maxlength="120" autocomplete="off">
                    <button type="button" class="btn page-btn-soft btn-icon-only" id="va_admin_password_toggle" title="Ver clave" aria-label="Ver clave">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            `,showCancelButton:!0,confirmButtonText:n,cancelButtonText:"Cancelar",didOpen:u=>{const b=I(u),p=b?.querySelector("#va_admin_password"),o=b?.querySelector("#va_admin_password_toggle"),_=z(o)?o.querySelector("i"):null;!G(p)||!Ae(o)||(o.addEventListener("click",()=>{const S=p.type==="password";p.type=S?"text":"password",o.setAttribute("title",S?"Ocultar clave":"Ver clave"),o.setAttribute("aria-label",S?"Ocultar clave":"Ver clave"),_ instanceof HTMLElement&&(_.className=S?"bi bi-eye-slash":"bi bi-eye"),p.focus()}),p.focus())},preConfirm:()=>{const u=I()?.querySelector("#va_admin_password"),b=G(u)?String(u.value||"").trim():"";return b.length<6?(Q("Debes ingresar una clave admin valida."),null):{password:b}}});return s?.isConfirmed?{confirmed:!0,password:String(s?.value?.password||"").trim()}:{confirmed:!1,password:""}},Y=async()=>{D("borradores","Cargando borradores...");const t=await L(P(T.draftList,{q:l.searches.borradores,sucursal_id:$()>0?$():""}));if(F(t),x(t?.meta?.tasa_hoy_usd_ves),l.rows.borradores=Array.isArray(t?.rows)?t.rows:[],l.transferTargets=Array.isArray(t?.meta?.transfer_targets)?t.meta.transfer_targets:[],l.rows.borradores.length===0&&String(t?.message||"").trim()!==""){D("borradores",String(t.message)),U();return}ie(),U()},K=async()=>{D("carritos","Cargando carritos...");const t=await L(P(T.cartList,{q:l.searches.carritos,sucursal_id:$()>0?$():""}));if(F(t),l.rows.carritos=Array.isArray(t?.rows)?t.rows:[],l.rows.carritos.length===0&&String(t?.message||"").trim()!==""){D("carritos",String(t.message)),U();return}oe(),U()},Z=async()=>{if(D("creditos","Cargando creditos..."),$()<=0){D("creditos","No se pudo resolver la sucursal de la caja actual."),U();return}const t=await L(P(T.creditList,{sucursal_id:$(),q:l.searches.creditos,estado:"todos"}));F(t),x(t?.meta?.tasa_hoy_usd_ves),l.rows.creditos=Array.isArray(t?.rows)?t.rows:[],de(),U()},O=async t=>{try{t==="borradores"&&await Y(),t==="carritos"&&await K(),t==="creditos"&&await Z()}catch(e){w("error",e?.message||"No se pudo cargar la informacion."),D(t,"Error cargando informacion.")}};["borradores","carritos","creditos"].includes(l.activeTab)||(l.activeTab="borradores");const ue=t=>{["borradores","carritos","creditos"].includes(t)&&(l.activeTab=t,d.tabs.forEach(e=>e.classList.toggle("is-active",String(e.dataset.tab||"")===t)),d.panels.forEach(e=>{e.hidden=String(e.dataset.panel||"")!==t}),d.search instanceof HTMLInputElement&&(d.search.value=l.searches[t]||""),d.searchCaption&&(d.searchCaption.textContent=t==="borradores"?"Busca por documento, cliente o caja.":t==="carritos"?"Busca por cliente, documento o token del carrito.":"Busca por factura o cliente."),ce(),O(t))};let ee=null;const Ue=()=>{d.search instanceof HTMLInputElement&&(l.searches[l.activeTab]=String(d.search.value||"").trim(),ee&&window.clearTimeout(ee),l.pages[l.activeTab]=1,ee=window.setTimeout(()=>{O(l.activeTab)},280))},me=t=>{if(!(t instanceof HTMLButtonElement))return;const e=String(t.dataset.primaryLabel||"").trim();e!==""&&(t.textContent=e),t.classList.remove("is-alt");const n=Number.parseInt(String(t.dataset.moneyToggleTimer||"0"),10);Number.isFinite(n)&&n>0&&window.clearTimeout(n),delete t.dataset.moneyToggleTimer},Ve=t=>{const e=t.target instanceof Element?t.target.closest("[data-va-detail-reveal]"):null;if(!(e instanceof HTMLButtonElement)||!(d.detailBody instanceof HTMLElement))return;const n=String(e.dataset.vaDetailReveal||"").trim();if(n==="")return;const r=Array.from(d.detailBody.querySelectorAll("[data-va-detail-section]")).find(b=>b instanceof HTMLElement&&String(b.dataset.vaDetailSection||"")===n);if(!(r instanceof HTMLElement))return;t.preventDefault();const a=r.hidden;r.hidden=!a,e.classList.toggle("is-active",a),e.setAttribute("aria-expanded",a?"true":"false");const s=String(a?e.dataset.vaDetailTitleHide||e.title||"":e.dataset.vaDetailTitleShow||e.title||"");s!==""&&(e.setAttribute("title",s),e.setAttribute("aria-label",s));const u=e.querySelector("i");u instanceof HTMLElement&&(u.className=a?"bi bi-cart-x":"bi bi-cart3"),a&&window.setTimeout(()=>r.scrollIntoView({behavior:"smooth",block:"nearest"}),40)},be=t=>{const e=t.target instanceof Element?t.target.closest('[data-money-toggle="1"]'):null;if(!(e instanceof HTMLButtonElement)||!m.contains(e)&&!(d.detailModalEl instanceof HTMLElement&&d.detailModalEl.contains(e)))return;t.preventDefault();const n=String(e.dataset.altLabel||"").trim();n!==""&&(me(e),e.textContent=n,e.classList.add("is-alt"),e.dataset.moneyToggleTimer=String(window.setTimeout(()=>{me(e)},2800)))},Be=async t=>{const e=t.target instanceof Element?t.target.closest("[data-va-action]"):null;if(!(e instanceof HTMLButtonElement)||!m.contains(e))return;const n=String(e.dataset.vaAction||"").trim(),r=Number.parseInt(String(e.dataset.id||"0"),10);if(!(!Number.isFinite(r)||r<=0))try{if(n==="draft-view"){const a=await L(A(T.draftShowTemplate,r));x(a?.data?.tasa_hoy_usd_ves),J("Detalle de borrador",De(a?.data||{}))}else if(n==="cart-view"){const a=await L(A(T.cartShowTemplate,r));x(a?.data?.cart?.tasa_hoy_usd_ves),J("Detalle de carrito web",Ce(a?.data?.cart||{}))}else if(n==="credit-view"){const a=await L(P(A(T.creditShowTemplate,r),{sucursal_id:$()>0?$():""}));x(a?.data?.tasa_hoy_usd_ves),J("Detalle de cuenta a credito",Me(a?.data||{}))}else if(n==="draft-delete"){const a=await R("Eliminar borrador","Esta accion eliminara el borrador y liberara sus reservas.","Eliminar");if(!a.confirmed)return;await L(A(T.draftDeleteTemplate,r),"POST",a.password?{admin_password:a.password}:{}),w("success","Borrador eliminado correctamente."),await Y()}else if(n==="cart-delete"){const a=await R("Eliminar carrito web","Solo se puede eliminar si no esta cargado en caja.","Eliminar");if(!a.confirmed)return;await L(A(T.cartDeleteTemplate,r),"POST",a.password?{admin_password:a.password}:{}),w("success","Carrito web eliminado correctamente."),await K()}else if(n==="cart-delivery"){const a=await L(A(T.cartDeliveryOptionsTemplate,r)),s=Array.isArray(a?.data?.profiles)?a.data.profiles:[],u=['<option value="">Asignacion manual</option>'].concat(s.map(p=>`<option value="${Number.parseInt(String(p.id||0),10)}">${i(p.label||"Delivery")}</option>`)).join(""),b=await j({icon:"question",title:"Asignar delivery",html:`<label class="form-label" for="va_delivery_profile">Repartidor</label><select id="va_delivery_profile" class="form-select">${u}</select>`,showCancelButton:!0,confirmButtonText:"Guardar",cancelButtonText:"Cancelar",preConfirm:()=>{const p=I()?.querySelector("#va_delivery_profile"),o=le(p)?Number.parseInt(String(p.value||"0"),10):0;return{delivery_perfil_id:Number.isFinite(o)&&o>0?o:null}}});if(!b?.isConfirmed)return;await L(A(T.cartDeliveryAssignTemplate,r),"POST",b.value||{}),w("success","Asignacion de delivery actualizada."),await K()}else if(n==="credit-cancel"){const a=(Array.isArray(l.rows.creditos)?l.rows.creditos:[]).find(u=>Number.parseInt(String(u?.id||0),10)===r);if(a&&a.can_cancel===!1){w("warning",String(a.cancel_block_reason||"Esta cuenta no se puede anular en su estado actual."));return}const s=await R("Anular cuenta a credito","Solo se permite anular cuentas sin abonos registrados.","Anular");if(!s.confirmed)return;await L(A(T.creditCancelTemplate,r),"POST",s.password?{admin_password:s.password}:{}),w("success","Cuenta a credito anulada correctamente."),await Z()}else if(n==="credit-delete"){const a=(Array.isArray(l.rows.creditos)?l.rows.creditos:[]).find(u=>Number.parseInt(String(u?.id||0),10)===r);if(a&&a.can_delete===!1){w("warning",String(a.delete_block_reason||"Esta cuenta no se puede eliminar en su estado actual."));return}const s=await R("Eliminar cuenta a credito","Advertencia: esta accion respaldara la cuenta, eliminara sus abonos registrados, anulara la venta asociada y devolvera el stock de los productos al inventario. Requiere clave admin.","Eliminar",{forcePassword:!0});if(!s.confirmed)return;await L(A(T.creditDeleteTemplate,r),"POST",{admin_password:s.password}),w("success","Cuenta a credito eliminada correctamente."),await Z()}else if(n==="draft-transfer"){const a=(Array.isArray(l.transferTargets)?l.transferTargets:[]).filter(p=>Number.parseInt(String(p?.id||0),10)>0);if(a.length===0){w("warning","No hay cajas destino disponibles.");return}const s=Number.parseInt(String(l.equipoId||0),10)||0,u=a.map(p=>{const o=Number.parseInt(String(p.id||0),10),_=p.label||"Equipo #"+p.id,S=o===s?`${_} (equipo actual)`:_;return`<option value="${o}">${i(S)}</option>`}).join(""),b=await j({icon:"question",title:"Transferir borrador",html:`
                        <label class="form-label" for="va_transfer_target">Caja destino</label>
                        <select id="va_transfer_target" class="form-select mb-2">${u}</select>
                        ${W?"":'<label class="form-label" for="va_transfer_password">Clave admin</label><input id="va_transfer_password" type="password" class="form-control" maxlength="120">'}
                    `,showCancelButton:!0,confirmButtonText:"Transferir",cancelButtonText:"Cancelar",preConfirm:()=>{const p=I(),o=p?.querySelector("#va_transfer_target"),_=le(o)?Number.parseInt(String(o.value||"0"),10):0;if(!Number.isFinite(_)||_<=0)return Q("Debes seleccionar una caja destino."),null;if(W)return{destino_equipo_id:_};const S=p?.querySelector("#va_transfer_password"),V=G(S)?String(S.value||"").trim():"";return V.length<6?(Q("Debes ingresar una clave admin valida."),null):{destino_equipo_id:_,admin_password:V}}});if(!b?.isConfirmed)return;await L(A(T.draftTransferTemplate,r),"POST",b.value||{}),w("success","Borrador transferido correctamente."),await Y()}}catch(a){w("error",a?.message||"No se pudo completar la accion.")}},qe=async()=>{if(!($()>0||!T.cashStatus))try{const t=await L(T.cashStatus);F(t)}catch{}};ye&&(m.dataset.posAdminReady="1",d.tabs.forEach(t=>{t instanceof HTMLButtonElement&&t.addEventListener("click",()=>ue(String(t.dataset.tab||"")))}),d.search instanceof HTMLInputElement&&d.search.addEventListener("input",Ue),d.refresh instanceof HTMLButtonElement&&d.refresh.addEventListener("click",()=>{O(l.activeTab)}),d.pagination instanceof HTMLElement&&d.pagination.addEventListener("click",t=>{const e=t.target instanceof Element?t.target.closest("[data-page]"):null;if(!(e instanceof HTMLElement))return;const n=Number.parseInt(String(e.dataset.page||"0"),10);!Number.isFinite(n)||n<=0||n===l.pages[l.activeTab]||(l.pages[l.activeTab]=n,ce())}),d.fullscreen instanceof HTMLButtonElement&&d.fullscreen.addEventListener("click",()=>{const t=!l.fullscreen;if(ne(t)){N(t,{applyLocal:!1});return}N(t,{applyLocal:!0})}),m.addEventListener("click",be),d.detailModalEl instanceof HTMLElement&&(d.detailModalEl.addEventListener("click",be),d.detailModalEl.addEventListener("click",Ve)),m.addEventListener("click",t=>{Be(t)}),window.addEventListener("message",t=>{if(!k||t.origin!==window.location.origin)return;const e=t.data&&typeof t.data=="object"?t.data:null;!e||e.type!==ve||N(!!e.active,{applyLocal:!1})}),window.addEventListener("pagehide",()=>{if(k){l.fullscreen&&ne(!1);return}l.fullscreen&&N(!1,{applyLocal:!0})}),ae(),(async()=>{const t=$();ue(l.activeTab),await qe(),$()>0&&$()!==t&&await O(l.activeTab)})())}};pe(document);window.addEventListener("bis:app-content-mounted",H=>{const m=H?.detail?.root instanceof HTMLElement?H.detail.root:document;pe(m)});
