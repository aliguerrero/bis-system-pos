const y=document.body;if(y instanceof HTMLBodyElement){const p={quick:String(y.dataset.ratesQuickUrl||""),auto:String(y.dataset.ratesQuickAutoUrl||""),manual:String(y.dataset.ratesQuickManualUrl||"")},d=String(y.dataset.ratesQuickReadonly||"0")==="1",f=document.getElementById("quickRatesModal"),q=document.querySelector('meta[name="csrf-token"]')?.getAttribute("content")||"";if(f&&p.quick&&p.auto&&p.manual){const s={list:f.querySelector(".js-quick-rates-list"),refresh:f.querySelector(".js-quick-rates-refresh"),autoAll:f.querySelector(".js-quick-rates-auto-all"),loadingOverlay:null,loadingOverlayLabel:null},c={rows:new Map,today:"",loading:!1},H=()=>typeof window.BISQuickRatesAutoGuard=="function",v=()=>!d||H(),b=t=>t===!1||t===null||t===void 0?{allowed:!1,adminPassword:"",approvalRequestId:0}:t===!0?{allowed:!0,adminPassword:"",approvalRequestId:0}:typeof t=="object"?{allowed:t.allowed!==!1,adminPassword:String(t.admin_password||"").trim(),approvalRequestId:Number(t.approval_request_id||0)||0}:{allowed:!!t,adminPassword:"",approvalRequestId:0},L=async(t=null)=>{const a=window.BISQuickRatesAutoGuard;if(typeof a!="function")return b({allowed:!d});try{const e=await a({pairKey:t?String(t):""});return b(e)}catch{return b(!1)}},R=()=>window.BISAlerts||null,u=(t,a)=>{if(!a)return;const e=R();e?.toast&&e.toast(t,a)},o=t=>String(t??"").replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;").replace(/'/g,"&#039;"),S=t=>{const a=String(t??"").trim().replace(",","."),e=Number(a);return!Number.isFinite(e)||e<=0?null:e},E=t=>{const a=String(t??"").trim();let e="",n=!1,r="",i=0;for(const l of a){if(/\d/.test(l)){if(n){if(i>=2)continue;i+=1}e+=l;continue}(l===","||l===".")&&!n&&(n=!0,r=l,e+=l)}return e===r&&r!==""?`0${r}`:e},A=t=>{const a=S(t);return a!==null?a.toFixed(2):E(t)},T=t=>{const a=String(t??"").trim();if(a==="")return null;const e=a.includes("T")?a:a.replace(" ","T"),n=new Date(e);return Number.isNaN(n.getTime())?null:n},j=t=>{const a=T(t);return a instanceof Date?a.toLocaleString("es-VE",{day:"2-digit",month:"2-digit",year:"numeric",hour:"2-digit",minute:"2-digit",hour12:!0}):"N/D"},N=t=>{const a=String(t?.par||"").toUpperCase();return a.includes("USDT")?"bi-currency-bitcoin":a.includes("USD")?"bi-currency-dollar":a.includes("EUR")?"bi-currency-euro":a.includes("CNY")||a.includes("JPY")?"bi-currency-yen":"bi-currency-exchange"},I=(t=new Date)=>{const a=new Date(t.getTime()),e=new Date(a.getFullYear(),a.getMonth(),a.getDate(),0,0,0,0),n=new Date(e.getTime());n.setHours(8,0,0,0);const r=new Date(e.getTime());if(r.setHours(13,0,0,0),a>=n&&a<r)return{start:n,end:r};if(a>=r){const l=new Date(n.getTime());return l.setDate(l.getDate()+1),{start:r,end:l}}const i=new Date(r.getTime());return i.setDate(i.getDate()-1),{start:i,end:n}},_=t=>{const a=T(t?.actualizada_en||"");if(!(a instanceof Date))return{className:"is-warning",label:"Pendiente",updatedLabel:"N/D"};const e=I(new Date),n=a>=e.start;return{className:n?"is-success":"is-warning",label:n?"Actualizada":"Pendiente",updatedLabel:j(t?.actualizada_en||t?.fecha||"")}},$=t=>{const a=t.valor!==null&&t.valor!==void 0?String(t.valor):"",e=_(t),n=N(t);let r="";return v()?d?r=`
                    <div class="quick-rate-actions d-flex justify-content-end">
                        <button
                            type="button"
                            class="btn page-btn-soft btn-icon-only js-quick-rate-auto"
                            data-pair-key="${o(t.pair_key)}"
                            title="Actualizar automatico"
                            aria-label="Actualizar automatico"
                        >
                            <i class="bi bi-magic" aria-hidden="true"></i>
                        </button>
                    </div>
                `:r=`
                    <div class="input-group input-group-sm quick-rate-actions">
                        <span class="input-group-text">Manual</span>
                        <input
                            type="text"
                            inputmode="decimal"
                            class="form-control js-quick-rate-input"
                            data-pair-key="${o(t.pair_key)}"
                            data-app-vk-layout="numeric"
                            value="${o(A(a))}"
                            placeholder="0.00"
                            autocomplete="off"
                        >
                        <button
                            type="button"
                            class="btn page-btn-soft btn-icon-only js-quick-rate-save"
                            data-pair-key="${o(t.pair_key)}"
                            title="Guardar manual"
                            aria-label="Guardar manual"
                        >
                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                        </button>
                        <button
                            type="button"
                            class="btn page-btn-soft btn-icon-only js-quick-rate-auto"
                            data-pair-key="${o(t.pair_key)}"
                            title="Actualizar automatico"
                            aria-label="Actualizar automatico"
                        >
                            <i class="bi bi-magic" aria-hidden="true"></i>
                        </button>
                    </div>
                `:r="",`
                <article class="quick-rate-item ${o(e.className)}" data-pair-key="${o(t.pair_key)}">
                    <div class="quick-rate-core">
                        <div class="quick-rate-icon-badge">
                            <i class="bi ${o(n)}" aria-hidden="true"></i>
                        </div>
                        <div class="quick-rate-body">
                            <p class="quick-rate-title mb-0">${o(t.par)}</p>
                            <p class="quick-rate-value mb-0">${o(t.valor_label||"N/D")}</p>
                            <small class="quick-rate-meta">Ultima actualizacion: ${o(e.updatedLabel)}</small>
                        </div>
                        <span class="quick-rate-chip ${o(e.className)}">${o(e.label)}</span>
                    </div>
                    ${r}
                </article>
            `},M=()=>{if(!(s.list instanceof HTMLElement))return;const t=Array.from(c.rows.values());if(!t.length){s.list.innerHTML='<div class="quick-rate-empty">No hay tasas configuradas.</div>',k();return}s.list.innerHTML=t.map(a=>$(a)).join(""),k()},k=()=>{const t=c.rows.size>0;if(s.refresh instanceof HTMLButtonElement&&(s.refresh.disabled=c.loading),s.autoAll instanceof HTMLButtonElement){const a=v();s.autoAll.disabled=c.loading||!t||!a,s.autoAll.classList.toggle("d-none",!a)}},m=t=>{c.loading=!!t,k()},g=(t,a="")=>{if(!(s.loadingOverlay instanceof HTMLElement)){const e=document.createElement("div");e.className="quick-rates-loading-overlay d-none",e.setAttribute("role","status"),e.setAttribute("aria-live","assertive"),e.innerHTML=`
                    <div class="quick-rates-loading-content">
                        <span class="spinner-border" aria-hidden="true"></span>
                        <span class="quick-rates-loading-label js-quick-rates-loading-label">Actualizando tasas...</span>
                    </div>
                `,document.body.appendChild(e),s.loadingOverlay=e,s.loadingOverlayLabel=e.querySelector(".js-quick-rates-loading-label")}s.loadingOverlay instanceof HTMLElement&&s.loadingOverlay.classList.toggle("d-none",!t),t&&s.loadingOverlayLabel instanceof HTMLElement&&(s.loadingOverlayLabel.textContent=a||"Actualizando tasas..."),document.body.classList.toggle("quick-rates-is-busy",!!t)},w=async()=>{if(s.list instanceof HTMLElement){m(!0),s.list.innerHTML='<div class="quick-rate-empty">Cargando tasas...</div>';try{const t=await fetch(p.quick,{headers:{Accept:"application/json","X-Requested-With":"XMLHttpRequest"}}),a=await t.json().catch(()=>({}));if(!t.ok||a?.ok===!1)throw new Error(a?.message||"No se pudieron cargar las tasas.");const e=Array.isArray(a.rows)?a.rows:[];c.rows=new Map(e.map(n=>[String(n.pair_key||""),n])),c.today=String(a?.meta?.today||""),M()}catch(t){s.list.innerHTML='<div class="quick-rate-empty text-danger">Error cargando tasas.</div>',u("error",t instanceof Error?t.message:"No se pudieron cargar las tasas.")}finally{m(!1)}}},z=async(t=null,a=null)=>{if(!v()){u("warning","Esta sesion solo permite visualizar tasas.");return}const e=b(a);if(!e.allowed)return;const n=new FormData;t&&n.append("pair_key",String(t)),e.adminPassword!==""&&n.append("admin_password",e.adminPassword),e.approvalRequestId>0&&n.append("approval_request_id",String(e.approvalRequestId)),m(!0),g(!0,t?"Actualizando tasa seleccionada...":"Actualizando todas las tasas...");try{const r=await fetch(p.auto,{method:"POST",headers:{Accept:"application/json","X-CSRF-TOKEN":q,"X-Requested-With":"XMLHttpRequest"},body:n}),i=await r.json().catch(()=>({}));if(!r.ok||i?.ok===!1)throw new Error(i?.message||"No fue posible actualizar automaticamente.");if(u("success",i?.message||"Tasas actualizadas."),i?.partial===!0&&Array.isArray(i?.errors)&&i.errors.length){const l=i.errors.map(h=>String(h?.pair_key||"").replace("_","/")).filter((h,B,O)=>h&&O.indexOf(h)===B);l.length&&u("warning",`Sin respuesta: ${l.join(", ")}`)}await w()}catch(r){u("error",r instanceof Error?r.message:"Error actualizando tasas automaticamente.")}finally{g(!1),m(!1)}},D=async t=>{if(d){u("warning","Esta sesion solo permite visualizar tasas.");return}if(!(s.list instanceof HTMLElement))return;const a=s.list.querySelector(`.js-quick-rate-input[data-pair-key="${String(t)}"]`);if(!(a instanceof HTMLInputElement))return;const e=S(a.value);if(e===null){u("warning","Indica un valor valido mayor a cero."),a.focus();return}const n=new FormData;n.append("pair_key",String(t)),n.append("valor",e.toFixed(2)),c.today&&n.append("fecha",c.today),n.append("fuente","Manual rapido"),n.append("aprobado","1"),m(!0),g(!0,"Guardando tasa manual...");try{const r=await fetch(p.manual,{method:"POST",headers:{Accept:"application/json","X-CSRF-TOKEN":q,"X-Requested-With":"XMLHttpRequest"},body:n}),i=await r.json().catch(()=>({}));if(!r.ok||i?.ok===!1)throw new Error(i?.message||"No se pudo guardar la tasa manual.");u("success",i?.message||"Tasa manual guardada."),await w()}catch(r){u("error",r instanceof Error?r.message:"No se pudo guardar la tasa manual.")}finally{g(!1),m(!1)}};f.addEventListener("shown.bs.modal",()=>{w()}),f.addEventListener("hidden.bs.modal",()=>{g(!1)}),s.refresh instanceof HTMLButtonElement&&s.refresh.addEventListener("click",()=>{w()}),s.autoAll instanceof HTMLButtonElement&&s.autoAll.addEventListener("click",async()=>{const t=await L();t.allowed&&z(null,t)}),s.list instanceof HTMLElement&&(s.list.addEventListener("click",async t=>{const a=t.target instanceof Element?t.target:null;if(!a)return;const e=a.closest(".js-quick-rate-auto");if(e instanceof HTMLElement){const r=String(e.dataset.pairKey||""),i=await L(r);if(!i.allowed)return;z(r,i);return}const n=a.closest(".js-quick-rate-save");if(n instanceof HTMLElement){if(d)return;D(String(n.dataset.pairKey||""))}}),s.list.addEventListener("input",t=>{if(d)return;const a=t.target instanceof Element?t.target:null;if(!(a instanceof HTMLInputElement)||!a.classList.contains("js-quick-rate-input"))return;const e=String(a.value||""),n=E(e);e!==n&&(a.value=n)}),s.list.addEventListener("blur",t=>{if(d)return;const a=t.target instanceof Element?t.target:null;a instanceof HTMLInputElement&&a.classList.contains("js-quick-rate-input")&&(a.value=A(a.value))},!0),s.list.addEventListener("keydown",t=>{if(d)return;const a=t.target instanceof Element?t.target:null;a instanceof HTMLInputElement&&a.classList.contains("js-quick-rate-input")&&t.key==="Enter"&&(t.preventDefault(),D(String(a.dataset.pairKey||"")))})),window.addEventListener("bis:quick-rates-auto-guard-ready",()=>{k(),c.rows.size>0&&M()})}}
