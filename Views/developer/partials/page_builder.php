<?php
/**
 * Page Builder — full CRUD UI for main pages, sub-pages, and inner pages.
 *
 * File: app/Views/developer/partials/page_builder.php
 *
 * Include inside developer_mode.php as a new tab panel:
 *   <div id="tab-builder" style="<?= $activeTab !== 'builder' ? 'display:none;' : '' ?>">
 *       <?= $this->include('developer/partials/page_builder') ?>
 *   </div>
 */
?>
<style>
.pb-tree{display:flex;flex-direction:column;gap:4px}
.pb-main-row{background:var(--bs-white,#fff);border:0.5px solid #e0e0f0;border-radius:10px;overflow:hidden}
.pb-main-hdr{display:flex;align-items:center;gap:10px;padding:10px 14px;cursor:pointer;user-select:none;transition:background .12s}
.pb-main-hdr:hover{background:#f7f7ff}
.pb-main-icon{width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:15px;flex-shrink:0;background:#f0f0ff;color:#696cff}
.pb-main-name{font-size:13px;font-weight:600;color:#3d3d3a;flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.pb-main-meta{font-size:11px;color:#aaa;font-family:monospace}
.pb-badge{font-size:10px;padding:2px 7px;border-radius:20px;font-weight:600}
.pb-actions{display:flex;gap:2px;margin-left:4px;flex-shrink:0}
.pb-btn{border:none;background:none;padding:4px 6px;border-radius:6px;font-size:12px;cursor:pointer;transition:background .12s;color:inherit}
.pb-btn:hover{background:#f0f0ff}
.pb-btn.danger:hover{background:#fff0f0;color:#c23434}
.pb-sub-list{padding:0 10px 10px 52px;display:flex;flex-direction:column;gap:3px}
.pb-sub-row{display:flex;align-items:center;gap:8px;padding:7px 10px;background:#f9f9ff;border-radius:8px;border:0.5px solid #eeeeff}
.pb-sub-name{font-size:12px;font-weight:500;flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.pb-inner-list{padding:4px 0 4px 28px;display:flex;flex-direction:column;gap:2px}
.pb-inner-row{display:flex;align-items:center;gap:8px;padding:5px 10px;background:#f4f4ff;border-radius:6px;border:0.5px solid #e8e8ff;font-size:12px}
.pb-inner-name{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.pb-empty{font-size:11px;color:#bbb;padding:8px 0;text-align:center}
.pb-add-btn{display:inline-flex;align-items:center;gap:5px;font-size:11px;padding:4px 10px;border-radius:6px;border:0.5px dashed #696cff;color:#696cff;background:none;cursor:pointer;transition:background .12s;margin-top:4px}
.pb-add-btn:hover{background:#f0f0ff}
.pb-arrow{font-size:10px;color:#bbb;transition:transform .18s;display:inline-block;flex-shrink:0}
.pb-arrow.open{transform:rotate(90deg)}
.status-dot{width:7px;height:7px;border-radius:50%;display:inline-block;flex-shrink:0}
.status-on{background:#28c76f}
.status-off{background:#d0d0d0}
.core-badge{background:#fff3e0;color:#e65100;font-size:9px;padding:1px 5px;border-radius:20px;font-weight:700;flex-shrink:0}
.pb-modal-backdrop{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.5);z-index:1055;align-items:center;justify-content:center;padding:20px}
.pb-modal-box{background:#fff;border-radius:14px;width:100%;max-width:540px;padding:1.5rem;max-height:90vh;overflow-y:auto}
</style>

<div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
    <div>
        <h6 class="fw-bold mb-0" style="font-size:.95rem">Page &amp; Menu Builder</h6>
        <small class="text-muted">Add, edit, delete and reorder sidebar menu items without touching the database.</small>
    </div>
    <button class="btn btn-primary btn-sm" onclick="pbOpenMainModal(0)">
        <i class="ti tabler-plus me-1"></i>New main page
    </button>
</div>

<!-- Tree container -->
<div class="pb-tree" id="pbTree">
    <div class="text-center py-4 text-muted">
        <span class="spinner-border spinner-border-sm me-2"></span>Loading pages...
    </div>
</div>

<!-- ── MAIN PAGE MODAL ───────────────────────────────────────────────────────── -->
<div class="pb-modal-backdrop" id="pbMainModal">
    <div class="pb-modal-box">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h6 class="fw-bold mb-0" id="pbMainModalTitle">New main page</h6>
            <button class="pb-btn" onclick="pbCloseModal('pbMainModal')">
                <i class="ti tabler-x" style="font-size:16px"></i>
            </button>
        </div>
        <input type="hidden" id="pb_mm_page_id" value="0">
        <div class="row g-2">
            <div class="col-8">
                <label class="form-label" style="font-size:12px">
                    Page name <span class="text-danger">*</span>
                </label>
                <input type="text" id="pb_mm_name" class="form-control form-control-sm"
                       placeholder="e.g. Library Management" maxlength="50">
            </div>
            <div class="col-4">
                <label class="form-label" style="font-size:12px">Sort order</label>
                <input type="number" id="pb_mm_filterid" class="form-control form-control-sm"
                       placeholder="auto" min="1">
            </div>
            <div class="col-12">
                <label class="form-label" style="font-size:12px">
                    URL
                    <small class="text-muted">(leave empty for parent group with no direct link)</small>
                </label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text" style="font-size:11px;color:#888">mws-</span>
                    <input type="text" id="pb_mm_url" class="form-control form-control-sm"
                           placeholder="library" style="border-left:none"
                           oninput="document.getElementById('pb_mm_url_preview').textContent=this.value?'Full URL: mws-'+this.value:''">
                </div>
                <div id="pb_mm_url_preview" style="font-size:11px;color:#888;margin-top:2px"></div>
            </div>
            <div class="col-12">
                <label class="form-label" style="font-size:12px">
                    Icon
                    <small class="text-muted">type a Tabler class (ti tabler-book) or FA class or paste full &lt;i&gt; HTML</small>
                </label>
                <input type="text" id="pb_mm_icon" class="form-control form-control-sm"
                       placeholder='ti tabler-book-2  OR  fa-solid fa-book'
                       oninput="pbPreviewIcon('pb_mm_icon','pb_mm_icon_prev')">
                <div id="pb_mm_icon_prev" style="font-size:22px;margin-top:6px;min-height:28px;color:#696cff"></div>
            </div>
            <div class="col-6">
                <label class="form-label" style="font-size:12px">
                    Module key <small class="text-muted">(optional, unique)</small>
                </label>
                <input type="text" id="pb_mm_key" class="form-control form-control-sm"
                       placeholder="library">
            </div>
            <div class="col-6">
                <label class="form-label" style="font-size:12px">Module price (Rs)</label>
                <input type="number" id="pb_mm_price" class="form-control form-control-sm"
                       value="0" min="0">
            </div>
            <div class="col-12 d-flex gap-4 flex-wrap pt-1">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="pb_mm_status" checked>
                    <label class="form-check-label" style="font-size:12px" for="pb_mm_status">Active</label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="pb_mm_devmode">
                    <label class="form-check-label" style="font-size:12px" for="pb_mm_devmode">Developer only</label>
                </div>
            </div>
        </div>
        <div id="pb_mm_error" class="alert alert-danger py-2 mt-2" style="font-size:12px;display:none"></div>
        <div class="d-flex justify-content-end gap-2 mt-3">
            <button class="btn btn-sm btn-secondary" onclick="pbCloseModal('pbMainModal')">Cancel</button>
            <button class="btn btn-sm btn-primary" id="pb_mm_save_btn" onclick="pbSaveMainPage()">
                <i class="ti tabler-device-floppy me-1"></i>Save
            </button>
        </div>
    </div>
</div>

<!-- ── SUB-PAGE MODAL ────────────────────────────────────────────────────────── -->
<div class="pb-modal-backdrop" id="pbSubModal">
    <div class="pb-modal-box">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h6 class="fw-bold mb-0" id="pbSubModalTitle">New sub-page</h6>
            <button class="pb-btn" onclick="pbCloseModal('pbSubModal')">
                <i class="ti tabler-x" style="font-size:16px"></i>
            </button>
        </div>
        <input type="hidden" id="pb_sm_subpage_id" value="0">
        <input type="hidden" id="pb_sm_page_id"    value="0">
        <div class="row g-2">
            <div class="col-8">
                <label class="form-label" style="font-size:12px">
                    Sub-page name <span class="text-danger">*</span>
                </label>
                <input type="text" id="pb_sm_name" class="form-control form-control-sm"
                       placeholder="e.g. Book Catalogue" maxlength="50">
            </div>
            <div class="col-4">
                <label class="form-label" style="font-size:12px">Sort order</label>
                <input type="number" id="pb_sm_filterid" class="form-control form-control-sm"
                       placeholder="auto">
            </div>
            <div class="col-12">
                <label class="form-label" style="font-size:12px">
                    URL <span class="text-danger">*</span>
                </label>
                <input type="text" id="pb_sm_url" class="form-control form-control-sm"
                       placeholder="mws-library-catalogue">
            </div>
            <div class="col-12">
                <label class="form-label" style="font-size:12px">
                    Icon <small class="text-muted">(leave blank for default arrow)</small>
                </label>
                <input type="text" id="pb_sm_icon" class="form-control form-control-sm"
                       placeholder='fa-solid fa-angle-right  (default)'>
            </div>
            <div class="col-6">
                <label class="form-label" style="font-size:12px">Module price (Rs)</label>
                <input type="number" id="pb_sm_price" class="form-control form-control-sm"
                       value="0" min="0">
            </div>
            <div class="col-12 d-flex gap-4 flex-wrap pt-1">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="pb_sm_status" checked>
                    <label class="form-check-label" style="font-size:12px" for="pb_sm_status">Active</label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="pb_sm_devmode">
                    <label class="form-check-label" style="font-size:12px" for="pb_sm_devmode">Developer only</label>
                </div>
            </div>
        </div>
        <div id="pb_sm_error" class="alert alert-danger py-2 mt-2" style="font-size:12px;display:none"></div>
        <div class="d-flex justify-content-end gap-2 mt-3">
            <button class="btn btn-sm btn-secondary" onclick="pbCloseModal('pbSubModal')">Cancel</button>
            <button class="btn btn-sm btn-primary" onclick="pbSaveSubPage()">
                <i class="ti tabler-device-floppy me-1"></i>Save
            </button>
        </div>
    </div>
</div>

<!-- ── INNER PAGE MODAL ──────────────────────────────────────────────────────── -->
<div class="pb-modal-backdrop" id="pbInnerModal">
    <div class="pb-modal-box" style="max-width:480px">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h6 class="fw-bold mb-0" id="pbInnerModalTitle">New inner page</h6>
            <button class="pb-btn" onclick="pbCloseModal('pbInnerModal')">
                <i class="ti tabler-x" style="font-size:16px"></i>
            </button>
        </div>
        <input type="hidden" id="pb_im_spi_id"     value="0">
        <input type="hidden" id="pb_im_subpage_id" value="0">
        <div class="row g-2">
            <div class="col-8">
                <label class="form-label" style="font-size:12px">
                    Inner page name <span class="text-danger">*</span>
                </label>
                <input type="text" id="pb_im_name" class="form-control form-control-sm"
                       placeholder="e.g. Issue Book" maxlength="50">
            </div>
            <div class="col-4">
                <label class="form-label" style="font-size:12px">Sort order</label>
                <input type="number" id="pb_im_filterid" class="form-control form-control-sm"
                       placeholder="auto">
            </div>
            <div class="col-12">
                <label class="form-label" style="font-size:12px">
                    URL <span class="text-danger">*</span>
                </label>
                <input type="text" id="pb_im_url" class="form-control form-control-sm"
                       placeholder="mws-library/issue-book">
            </div>
            <div class="col-12 d-flex gap-4 flex-wrap pt-1">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="pb_im_status" checked>
                    <label class="form-check-label" style="font-size:12px" for="pb_im_status">Active</label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="pb_im_devmode">
                    <label class="form-check-label" style="font-size:12px" for="pb_im_devmode">Developer only</label>
                </div>
            </div>
        </div>
        <div id="pb_im_error" class="alert alert-danger py-2 mt-2" style="font-size:12px;display:none"></div>
        <div class="d-flex justify-content-end gap-2 mt-3">
            <button class="btn btn-sm btn-secondary" onclick="pbCloseModal('pbInnerModal')">Cancel</button>
            <button class="btn btn-sm btn-primary" onclick="pbSaveInnerPage()">
                <i class="ti tabler-device-floppy me-1"></i>Save
            </button>
        </div>
    </div>
</div>

<script>
// ── Config ────────────────────────────────────────────────────────────────────
const PB_BASE = (typeof BASE_URL !== 'undefined' ? BASE_URL : '') + 'mws-developer-mode/';

function pbCsrf() {
    const c = document.cookie.split(';').map(s => s.trim()).find(s => s.startsWith('csrf_cookie_name='));
    return c ? { csrf_test_name: decodeURIComponent(c.split('=')[1]) } : {};
}

async function pbPost(endpoint, body) {
    const fd = new FormData();
    Object.entries(body).forEach(([k, v]) => fd.append(k, v));
    Object.entries(pbCsrf()).forEach(([k, v]) => fd.append(k, v));
    const res = await fetch(PB_BASE + endpoint, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: fd,
    });
    return res.json();
}

async function pbGet(endpoint) {
    const res = await fetch(PB_BASE + endpoint, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
    });
    return res.json();
}

function pbEsc(s) {
    return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// ── Modal helpers ─────────────────────────────────────────────────────────────
function pbOpenModal(id) {
    const m = document.getElementById(id);
    m.style.display = 'flex';
}

function pbCloseModal(id) {
    document.getElementById(id).style.display = 'none';
    // Clear errors
    const prefixMap = { pbMainModal: 'pb_mm', pbSubModal: 'pb_sm', pbInnerModal: 'pb_im' };
    const prefix = prefixMap[id];
    if (prefix) {
        const el = document.getElementById(prefix + '_error');
        if (el) { el.style.display = 'none'; el.textContent = ''; }
    }
}

function pbShowError(prefix, msg) {
    const el = document.getElementById(prefix + '_error');
    if (el) { el.textContent = msg; el.style.display = ''; }
}

function pbPreviewIcon(inputId, previewId) {
    const val  = document.getElementById(inputId)?.value?.trim() || '';
    const prev = document.getElementById(previewId);
    if (!prev) return;
    if (!val) { prev.innerHTML = ''; return; }
    prev.innerHTML = val.includes('<') ? val : `<i class="${val}"></i>`;
}

// ── Load & render tree ────────────────────────────────────────────────────────
async function loadPbTree() {
    const tree = document.getElementById('pbTree');
    tree.innerHTML = '<div class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading...</div>';

    const res = await pbGet('pages');
    if (!res.status || !res.data.length) {
        tree.innerHTML = '<div class="pb-empty py-4">No pages found. Click "New main page" to add one.</div>';
        return;
    }

    tree.innerHTML = res.data.map(p => {
        const active = p.page_status == '1';
        const core   = parseInt(p.is_core || 0);
        return `
        <div class="pb-main-row" id="pbmain_${p.page_id}">
            <div class="pb-main-hdr" onclick="pbToggleMain(${p.page_id})">
                <span class="pb-arrow" id="pbarr_${p.page_id}">&#9658;</span>
                <div class="pb-main-icon">${p.img_path || '<i class="ti tabler-apps"></i>'}</div>
                <div style="flex:1;min-width:0">
                    <div class="pb-main-name">${pbEsc(p.page_name)}</div>
                    ${p.page_url ? `<div class="pb-main-meta">/${p.page_url}</div>` : ''}
                </div>
                <span class="status-dot ${active ? 'status-on' : 'status-off'}" title="${active ? 'Active' : 'Inactive'}"></span>
                ${core ? '<span class="core-badge">CORE</span>' : ''}
                <span class="pb-badge" style="background:${active?'#e8fff3':'#f5f5f5'};color:${active?'#28c76f':'#888'}">${active?'ON':'OFF'}</span>
                <div class="pb-actions" onclick="event.stopPropagation()">
                    <button class="pb-btn" title="Edit" onclick="pbOpenMainModal(${p.page_id})">
                        <i class="ti tabler-edit" style="font-size:14px"></i>
                    </button>
                    ${!core ? `<button class="pb-btn danger" title="Delete" onclick="pbDeleteMain(${p.page_id},'${pbEsc(p.page_name)}')">
                        <i class="ti tabler-trash" style="font-size:14px"></i>
                    </button>` : ''}
                </div>
            </div>
            <div id="pbsub_${p.page_id}" style="display:none">
                <div class="pb-sub-list" id="pbsublist_${p.page_id}">
                    <div class="pb-empty"><span class="spinner-border spinner-border-sm" style="width:10px;height:10px;margin-right:4px"></span>Loading...</div>
                </div>
            </div>
        </div>`;
    }).join('');
}

// Expand/collapse
const pbExpanded = {};
async function pbToggleMain(pageId) {
    const div = document.getElementById('pbsub_' + pageId);
    const arr = document.getElementById('pbarr_' + pageId);
    if (div.style.display === 'none') {
        div.style.display = '';
        arr.classList.add('open');
        if (!pbExpanded[pageId]) {
            pbExpanded[pageId] = true;
            await pbLoadSubList(pageId);
        }
    } else {
        div.style.display = 'none';
        arr.classList.remove('open');
    }
}

async function pbLoadSubList(pageId) {
    const list = document.getElementById('pbsublist_' + pageId);
    const res  = await pbGet('get-sub-pages?page_id=' + pageId);

    if (!res.status || !res.data.length) {
        list.innerHTML = `<div class="pb-empty">No sub-pages yet.</div>
            <button class="pb-add-btn" onclick="pbOpenSubModal(0,${pageId})">
                <i class="ti tabler-plus" style="font-size:12px"></i>Add sub-page
            </button>`;
        return;
    }

    list.innerHTML = res.data.map(sp => `
        <div class="pb-sub-row" id="pbsubrow_${sp.subpage_id}">
            <span class="status-dot ${sp.sp_status=='1'?'status-on':'status-off'}"></span>
            <div style="flex:1;min-width:0">
                <span class="pb-sub-name">${pbEsc(sp.sp_name)}</span>
                ${sp.sp_url ? `<span style="font-size:10px;color:#aaa;font-family:monospace;margin-left:6px">/${sp.sp_url}</span>` : ''}
            </div>
            ${parseInt(sp.is_core||0) ? '<span class="core-badge">CORE</span>' : ''}
            <span style="font-size:10px;color:#bbb;flex-shrink:0">${sp.inner_count||0} inner</span>
            <div class="pb-actions" onclick="event.stopPropagation()">
                <button class="pb-btn" title="Add inner page" onclick="pbOpenInnerModal(0,${sp.subpage_id})">
                    <i class="ti tabler-plus" style="font-size:12px"></i>
                </button>
                <button class="pb-btn" title="Edit" onclick="pbOpenSubModal(${sp.subpage_id},${pageId})">
                    <i class="ti tabler-edit" style="font-size:13px"></i>
                </button>
                ${!parseInt(sp.is_core||0) ? `<button class="pb-btn danger" title="Delete" onclick="pbDeleteSub(${sp.subpage_id},'${pbEsc(sp.sp_name)}',${pageId})">
                    <i class="ti tabler-trash" style="font-size:13px"></i>
                </button>` : ''}
            </div>
        </div>
        <div id="pbinnerlist_${sp.subpage_id}"></div>
    `).join('')
    + `<button class="pb-add-btn" onclick="pbOpenSubModal(0,${pageId})">
        <i class="ti tabler-plus" style="font-size:12px"></i>Add sub-page
       </button>`;
}

// ── MAIN PAGE modal ───────────────────────────────────────────────────────────
async function pbOpenMainModal(pageId) {
    document.getElementById('pb_mm_page_id').value = pageId;
    document.getElementById('pbMainModalTitle').textContent = pageId ? 'Edit main page' : 'New main page';

    if (pageId) {
        const res = await pbGet('get-page?page_id=' + pageId);
        if (res.status) {
            const d = res.data;
            document.getElementById('pb_mm_name').value     = d.page_name     || '';
            // Strip leading mws- for display
            document.getElementById('pb_mm_url').value      = (d.page_url||'').replace(/^mws-/,'');
            document.getElementById('pb_mm_icon').value     = d.img_path      || '';
            document.getElementById('pb_mm_filterid').value = d.page_filterid || '';
            document.getElementById('pb_mm_key').value      = d.module_key    || '';
            document.getElementById('pb_mm_price').value    = d.module_price  || 0;
            document.getElementById('pb_mm_status').checked  = d.page_status    == '1';
            document.getElementById('pb_mm_devmode').checked = d.developer_mode == '1';
            pbPreviewIcon('pb_mm_icon', 'pb_mm_icon_prev');
            document.getElementById('pb_mm_url_preview').textContent =
                d.page_url ? 'Full URL: ' + d.page_url : '';
        }
    } else {
        ['pb_mm_name','pb_mm_url','pb_mm_icon','pb_mm_key'].forEach(id => {
            const el = document.getElementById(id); if(el) el.value = '';
        });
        document.getElementById('pb_mm_filterid').value = '';
        document.getElementById('pb_mm_price').value    = 0;
        document.getElementById('pb_mm_status').checked  = true;
        document.getElementById('pb_mm_devmode').checked = false;
        document.getElementById('pb_mm_icon_prev').innerHTML = '';
        document.getElementById('pb_mm_url_preview').textContent = '';
    }

    pbOpenModal('pbMainModal');
}

async function pbSaveMainPage() {
    const btn = document.getElementById('pb_mm_save_btn');
    btn.disabled = true;
    document.getElementById('pb_mm_error').style.display = 'none';

    const rawUrl = document.getElementById('pb_mm_url').value.trim();
    const url    = rawUrl ? (rawUrl.startsWith('mws-') ? rawUrl : 'mws-' + rawUrl) : '';

    const res = await pbPost('save-page', {
        page_id:       document.getElementById('pb_mm_page_id').value,
        page_name:     document.getElementById('pb_mm_name').value.trim(),
        page_url:      url,
        page_title:    document.getElementById('pb_mm_name').value.trim(),
        img_path:      document.getElementById('pb_mm_icon').value.trim(),
        page_filterid: document.getElementById('pb_mm_filterid').value || 0,
        developer_mode:document.getElementById('pb_mm_devmode').checked ? '1' : '0',
        page_status:   document.getElementById('pb_mm_status').checked  ? '1' : '0',
        module_price:  document.getElementById('pb_mm_price').value || 0,
        module_key:    document.getElementById('pb_mm_key').value.trim(),
        is_core: 0,
    });

    btn.disabled = false;

    if (!res.status) { pbShowError('pb_mm', res.message); return; }

    pbCloseModal('pbMainModal');
    typeof Swal !== 'undefined' && Swal.fire({icon:'success',title:res.message,timer:1500,showConfirmButton:false});
    loadPbTree();
}

// ── SUB-PAGE modal ────────────────────────────────────────────────────────────
async function pbOpenSubModal(subId, pageId) {
    document.getElementById('pb_sm_subpage_id').value = subId;
    document.getElementById('pb_sm_page_id').value    = pageId;
    document.getElementById('pbSubModalTitle').textContent = subId ? 'Edit sub-page' : 'New sub-page';

    if (subId) {
        const res = await pbGet('get-sub-page?subpage_id=' + subId);
        if (res.status) {
            const d = res.data;
            document.getElementById('pb_sm_name').value      = d.sp_name          || '';
            document.getElementById('pb_sm_url').value       = d.sp_url           || '';
            document.getElementById('pb_sm_icon').value      = d.sp_imgpath       || '';
            document.getElementById('pb_sm_filterid').value  = d.sp_filterid      || '';
            document.getElementById('pb_sm_price').value     = d.module_price     || 0;
            document.getElementById('pb_sm_status').checked  = d.sp_status        == '1';
            document.getElementById('pb_sm_devmode').checked = d.sp_developermode == '1';
        }
    } else {
        ['pb_sm_name','pb_sm_url','pb_sm_icon','pb_sm_filterid'].forEach(id => {
            const el = document.getElementById(id); if(el) el.value = '';
        });
        document.getElementById('pb_sm_price').value  = 0;
        document.getElementById('pb_sm_status').checked  = true;
        document.getElementById('pb_sm_devmode').checked = false;
    }

    pbOpenModal('pbSubModal');
}

async function pbSaveSubPage() {
    document.getElementById('pb_sm_error').style.display = 'none';

    const res = await pbPost('save-sub-page', {
        subpage_id:       document.getElementById('pb_sm_subpage_id').value,
        page_id:          document.getElementById('pb_sm_page_id').value,
        sp_name:          document.getElementById('pb_sm_name').value.trim(),
        sp_url:           document.getElementById('pb_sm_url').value.trim(),
        sp_imgpath:       document.getElementById('pb_sm_icon').value.trim(),
        sp_filterid:      document.getElementById('pb_sm_filterid').value || 0,
        sp_developermode: document.getElementById('pb_sm_devmode').checked ? '1' : '0',
        sp_status:        document.getElementById('pb_sm_status').checked  ? '1' : '0',
        module_price:     document.getElementById('pb_sm_price').value || 0,
        is_core: 0,
    });

    if (!res.status) { pbShowError('pb_sm', res.message); return; }

    pbCloseModal('pbSubModal');
    typeof Swal !== 'undefined' && Swal.fire({icon:'success',title:res.message,timer:1200,showConfirmButton:false});

    const pageId = parseInt(document.getElementById('pb_sm_page_id').value);
    await pbLoadSubList(pageId);
}

// ── INNER PAGE modal ──────────────────────────────────────────────────────────
async function pbOpenInnerModal(spiId, subId) {
    document.getElementById('pb_im_spi_id').value     = spiId;
    document.getElementById('pb_im_subpage_id').value = subId;
    document.getElementById('pbInnerModalTitle').textContent = spiId ? 'Edit inner page' : 'New inner page';

    if (spiId) {
        const res = await pbGet('get-inner-page?spi_id=' + spiId);
        if (res.status) {
            const d = res.data;
            document.getElementById('pb_im_name').value      = d.spi_name         || '';
            document.getElementById('pb_im_url').value       = d.spi_url          || '';
            document.getElementById('pb_im_filterid').value  = d.spi_filterid     || '';
            document.getElementById('pb_im_status').checked  = d.spi_status       == '1';
            document.getElementById('pb_im_devmode').checked = d.spi_developermode== '1';
        }
    } else {
        ['pb_im_name','pb_im_url','pb_im_filterid'].forEach(id => {
            const el = document.getElementById(id); if(el) el.value = '';
        });
        document.getElementById('pb_im_status').checked  = true;
        document.getElementById('pb_im_devmode').checked = false;
    }

    pbOpenModal('pbInnerModal');
}

async function pbSaveInnerPage() {
    document.getElementById('pb_im_error').style.display = 'none';

    const res = await pbPost('save-inner-page', {
        spi_id:           document.getElementById('pb_im_spi_id').value,
        subpage_id:       document.getElementById('pb_im_subpage_id').value,
        spi_name:         document.getElementById('pb_im_name').value.trim(),
        spi_url:          document.getElementById('pb_im_url').value.trim(),
        spi_filterid:     document.getElementById('pb_im_filterid').value || 0,
        spi_developermode:document.getElementById('pb_im_devmode').checked ? '1' : '0',
        spi_status:       document.getElementById('pb_im_status').checked  ? '1' : '0',
        module_price: 0, is_core: 0,
    });

    if (!res.status) { pbShowError('pb_im', res.message); return; }

    pbCloseModal('pbInnerModal');
    typeof Swal !== 'undefined' && Swal.fire({icon:'success',title:res.message,timer:1200,showConfirmButton:false});

    const subId = parseInt(document.getElementById('pb_im_subpage_id').value);
    await pbLoadSubList(
        // find the parent page id by looking at which sub-list we're in
        parseInt(document.querySelector(`#pbsubrow_${subId}`)?.closest('[id^="pbsublist_"]')?.id?.replace('pbsublist_','') || 0)
    );
}

// ── Delete confirms ───────────────────────────────────────────────────────────
function pbDeleteMain(id, name) {
    if (!confirm(`Delete main page "${name}"?\n\nAll sub-pages must already be removed. This cannot be undone.`)) return;
    pbPost('delete-page', { page_id: id }).then(res => {
        if (!res.status) {
            alert('Error: ' + res.message);
            return;
        }
        typeof Swal !== 'undefined'
            ? Swal.fire({icon:'success',title:res.message,timer:1400,showConfirmButton:false})
            : alert(res.message);
        loadPbTree();
    });
}

function pbDeleteSub(id, name, pageId) {
    if (!confirm(`Delete sub-page "${name}"?\n\nAll inner pages must already be removed. This cannot be undone.`)) return;
    pbPost('delete-sub-page', { subpage_id: id }).then(async res => {
        if (!res.status) { alert('Error: ' + res.message); return; }
        typeof Swal !== 'undefined'
            ? Swal.fire({icon:'success',title:res.message,timer:1200,showConfirmButton:false})
            : alert(res.message);
        await pbLoadSubList(pageId);
    });
}

function pbDeleteInner(id, name, subId, pageId) {
    if (!confirm(`Delete inner page "${name}"? This cannot be undone.`)) return;
    pbPost('delete-inner-page', { spi_id: id }).then(async res => {
        if (!res.status) { alert('Error: ' + res.message); return; }
        typeof Swal !== 'undefined'
            ? Swal.fire({icon:'success',title:res.message,timer:1200,showConfirmButton:false})
            : alert(res.message);
        await pbLoadSubList(pageId);
    });
}

// ── Init ──────────────────────────────────────────────────────────────────────
// Called by the tab switch handler in developer_mode.php, and also on DOMContentLoaded
// if the builder tab is the active one on first load.
function loadPbTree() {
    const tree = document.getElementById('pbTree');
    if (!tree) return;
    tree.innerHTML = '<div class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading...</div>';

    pbGet('pages').then(res => {
        if (!res.status || !res.data.length) {
            tree.innerHTML = '<div class="pb-empty py-4">No pages found. Click "New main page" to add one.</div>';
            return;
        }
        // Reset expanded state so re-load collapses all
        Object.keys(pbExpanded).forEach(k => delete pbExpanded[k]);

        tree.innerHTML = res.data.map(p => {
            const active = p.page_status == '1';
            const core   = parseInt(p.is_core || 0);
            return `
            <div class="pb-main-row" id="pbmain_${p.page_id}">
                <div class="pb-main-hdr" onclick="pbToggleMain(${p.page_id})">
                    <span class="pb-arrow" id="pbarr_${p.page_id}">&#9658;</span>
                    <div class="pb-main-icon">${p.img_path || '<i class="ti tabler-apps"></i>'}</div>
                    <div style="flex:1;min-width:0">
                        <div class="pb-main-name">${pbEsc(p.page_name)}</div>
                        ${p.page_url ? `<div class="pb-main-meta">/${p.page_url}</div>` : ''}
                    </div>
                    <span class="status-dot ${active?'status-on':'status-off'}" title="${active?'Active':'Inactive'}"></span>
                    ${core ? '<span class="core-badge">CORE</span>' : ''}
                    <span class="pb-badge" style="background:${active?'#e8fff3':'#f5f5f5'};color:${active?'#28c76f':'#888'}">${active?'ON':'OFF'}</span>
                    <div class="pb-actions" onclick="event.stopPropagation()">
                        <button class="pb-btn" title="Edit" onclick="pbOpenMainModal(${p.page_id})">
                            <i class="ti tabler-edit" style="font-size:14px"></i>
                        </button>
                        ${!core ? `<button class="pb-btn danger" title="Delete" onclick="pbDeleteMain(${p.page_id},'${pbEsc(p.page_name)}')">
                            <i class="ti tabler-trash" style="font-size:14px"></i>
                        </button>` : ''}
                    </div>
                </div>
                <div id="pbsub_${p.page_id}" style="display:none">
                    <div class="pb-sub-list" id="pbsublist_${p.page_id}">
                        <div class="pb-empty"><span class="spinner-border spinner-border-sm" style="width:10px;height:10px;margin-right:4px"></span></div>
                    </div>
                </div>
            </div>`;
        }).join('');
    });
}

document.addEventListener('DOMContentLoaded', function() {
    if (document.getElementById('tab-builder') &&
        document.getElementById('tab-builder').style.display !== 'none') {
        loadPbTree();
    }
});
</script>