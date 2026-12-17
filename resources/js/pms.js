/*
 * PMS shell behaviour, ported from docs/PM-mock.html (js/core.js + js/ui.js):
 * instant tooltips (data-tip), collapsible sidebar ([ key), mobile menu, toasts,
 * indeterminate "select all" boxes, and the Sign out confirm box.
 */
const $ = s => document.querySelector(s);
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const svg = name => window.PMS_ICONS?.[name] || '';

/* ---------- sidebar: open = icon + title, rail = icon only (remembered in this browser) ---------- */
try { document.documentElement.dataset.sb = localStorage.getItem('pm_mock_sidebar') === 'rail' ? 'rail' : 'open'; } catch (e) { }
const smallScreen = () => matchMedia('(max-width: 1023px)').matches;
function paintToggle() {
    const b = $('#sb-toggle'); if (!b) return;
    const rail = document.documentElement.dataset.sb === 'rail', small = smallScreen();
    const tip = small ? 'Open Menu' : rail ? 'Expand Menu' : 'Collapse Menu';
    b.innerHTML = svg(small || rail ? 'panel-left-open' : 'panel-left-close');
    b.dataset.tip = tip; b.setAttribute('aria-label', tip.replace(/\s+\[$/, '')); b.setAttribute('aria-keyshortcuts', '[');
}
function toggleRail() {
    const rail = document.documentElement.dataset.sb !== 'rail';
    document.documentElement.dataset.sb = rail ? 'rail' : 'open';
    try { localStorage.setItem('pm_mock_sidebar', rail ? 'rail' : 'open'); } catch (e) { }
    paintToggle(); hideTip();
}
function openSb(open) { $('#sidebar')?.classList.toggle('open', open); $('#sbb')?.classList.toggle('open', open); }
window.sbButton = () => smallScreen() ? openSb(true) : toggleRail();
window.openSb = openSb;
addEventListener('resize', paintToggle);
document.addEventListener('keydown', e => {
    if (e.key !== '[' || e.ctrlKey || e.metaKey || e.altKey || !$('#sb-toggle') || $('#overlay')) return;
    if (e.target?.closest?.('input,textarea,select,[contenteditable]')) return;
    e.preventDefault(); window.sbButton();
});

/* ---------- instant tooltip ---------- */
function hideTip() { const t = $('#tip'); if (t) t.hidden = true; }
window.hideTip = hideTip;
document.addEventListener('mouseover', e => {
    const t = e.target.closest('[data-tip]');
    if (!t) return hideTip();
    const rail = document.documentElement.dataset.sb === 'rail' && innerWidth >= 1024;
    if (t.hasAttribute('data-rail-tip') && !rail) return hideTip();
    const tip = $('#tip'); if (!tip) return;
    tip.textContent = t.dataset.tip; tip.hidden = false;
    tip.classList.toggle('nocap', /https?:|@|\//.test(t.dataset.tip));   // links and emails keep their own spelling
    const r = t.getBoundingClientRect(), w = tip.offsetWidth, h = tip.offsetHeight;
    const side = rail && t.closest('.sidebar');
    let x = side ? r.right + 8 : r.left + r.width / 2 - w / 2, y = side ? r.top + r.height / 2 - h / 2 : r.bottom + 6;
    if (!side && (t.hasAttribute('data-tip-top') || y + h > innerHeight - 4)) y = r.top - h - 6;   // data-tip-top: always above, so it never covers the row below
    tip.style.left = Math.max(4, Math.min(x, innerWidth - w - 4)) + 'px'; tip.style.top = y + 'px';
});
addEventListener('scroll', hideTip, true);

/* ---------- toast (3 seconds) ---------- */
function toast(msg, icon = 'check') {
    const box = $('#toasts'); if (!box) return;
    const el = document.createElement('div');
    el.className = 'toast'; el.innerHTML = `${svg(icon)}<span>${esc(msg)}</span>`;
    box.appendChild(el);
    setTimeout(() => el.remove(), 3000);
}
window.toast = toast;document.addEventListener('livewire:init', () => {
    Livewire.on('toast', ({ message, icon }) => toast(message, icon || 'check'));
    // Thin bar at the top while a click waits for the server (more than 250 ms). Background checks (no clicked element) stay quiet.
    let bar = null, open = 0, timer = null;
    const show = () => { if (!document.querySelector('[data-loading]')) return; bar = bar || Object.assign(document.body.appendChild(document.createElement('div')), { id: 'lw-bar' }); bar.className = ''; void bar.offsetWidth; bar.className = 'on'; };
    Livewire.hook('request', ({ respond, fail }) => {
        open++; clearTimeout(timer); timer = setTimeout(show, 250);
        let done = false;
        const end = () => { if (done) return; done = true; open = Math.max(0, open - 1); if (!open) { clearTimeout(timer); if (bar?.className === 'on') bar.className = 'done'; } };
        respond(end); fail(end);
    });
});

/* ---------- people drop-down with a Search box (mock "Nicer drop-downs", csToggle) ----------
   <x-pick>: opts = [{id, label: "Name · rest", group}], model = $wire.entangle(...) for one person,
   or field = 'who' etc. to add a person through $wire.pickAdd(field, id) (chips above it). */
document.addEventListener('alpine:init', () => {
    /* Company box (New Project): the same look as the other drop-downs, but you may also type a name that is not in the list. */
    window.Alpine.data('combo', (opts, model) => ({
        opts, val: model, open: false, act: -1, pos: '', panelEl: null, _l: null,
        get vis() {
            const q = String(this.val ?? '').trim().toLowerCase();
            const hit = this.opts.filter(o => o.toLowerCase().includes(q));
            return !q || hit.length === 1 && hit[0].toLowerCase() === q ? this.opts : hit;   // an exact match still shows the whole list
        },
        toggle() { this.open ? this.close() : (this.$refs.inp.focus(), this.show()); },
        show() {
            if (this.open) { this.$nextTick(() => this.place()); return; }
            this.act = -1; this.open = true;
            this.$nextTick(() => this.place());
            const out = e => { if (!this.panelEl.contains(e.target) && !this.$refs.btn.contains(e.target)) this.close(); };
            const scr = e => { if (!this.panelEl.contains(e.target)) this.close(); };
            const rs = () => this.close();
            document.addEventListener('mousedown', out, true);
            window.addEventListener('scroll', scr, true);
            window.addEventListener('resize', rs);
            this._l = () => { document.removeEventListener('mousedown', out, true); window.removeEventListener('scroll', scr, true); window.removeEventListener('resize', rs); };
        },
        close() { if (!this.open) return; this.open = false; this._l?.(); this._l = null; },
        destroy() { this._l?.(); },
        place() {
            const r = this.$refs.btn.getBoundingClientRect(), w = r.width, h = this.panelEl.offsetHeight, below = innerHeight - r.bottom;
            const up = below < Math.min(h, 300) + 16 && r.top > below;
            this.pos = `width:${w}px;left:${Math.max(8, Math.min(r.left, innerWidth - w - 8))}px;` + (up ? `bottom:${innerHeight - r.top + 6}px` : `top:${r.bottom + 6}px`);
        },
        scroll() { this.$nextTick(() => this.panelEl?.querySelector('.cs-o.act')?.scrollIntoView({ block: 'nearest' })); },
        pick(o) { if (o == null) return; this.val = o; this.close(); this.$refs.inp.focus(); },
        key(e) {
            if (e.key === 'ArrowDown') { e.preventDefault(); if (!this.open) this.show(); this.act = Math.min(this.vis.length - 1, this.act + 1); this.scroll(); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); this.act = Math.max(0, this.act - 1); this.scroll(); }
            else if (e.key === 'Enter' && this.open && this.act >= 0) { e.preventDefault(); this.pick(this.vis[this.act]); }
            else if (e.key === 'Escape' && this.open) { e.preventDefault(); e.stopPropagation(); this.close(); }   // only the list closes, not the popup
            else if (e.key === 'Tab') { this.close(); }
        },
    }));

    window.Alpine.data('pick', (opts, model, field) => ({
        opts, sel: model, field, open: false, q: '', act: 0, pos: '', panelEl: null, _l: null,
        get chosen() { return this.opts.find(o => o.id === String(this.sel ?? '')); },
        get vis() {
            const q = this.q.trim().toLowerCase();
            return q ? this.opts.filter(o => (o.label + ' ' + o.group).toLowerCase().includes(q)) : this.opts;
        },
        get groups() {
            const g = [];
            this.vis.forEach((o, i) => {
                let last = g[g.length - 1];
                if (!last || last.name !== o.group) { last = { name: o.group, items: [] }; g.push(last); }
                last.items.push({ ...o, i });
            });
            return g;
        },
        name(o) { return o.label.split(' · ')[0]; },
        rest(o) { return o.label.split(' · ').slice(1).join(' · '); },
        toggle() { this.open ? this.close() : this.show(); },
        show() {
            this.q = '';
            this.act = Math.max(0, this.vis.findIndex(o => o.id === String(this.sel ?? '')));
            this.open = true;
            this.$nextTick(() => {
                this.place();
                (this.panelEl.querySelector('input') || this.panelEl).focus();
                this.scroll();
            });
            const out = e => { if (!this.panelEl.contains(e.target) && !this.$refs.btn.contains(e.target)) this.close(); };
            const scr = e => { if (!this.panelEl.contains(e.target)) this.close(); };
            const rs = () => this.close();
            document.addEventListener('mousedown', out, true);
            window.addEventListener('scroll', scr, true);
            window.addEventListener('resize', rs);
            this._l = () => { document.removeEventListener('mousedown', out, true); window.removeEventListener('scroll', scr, true); window.removeEventListener('resize', rs); };
        },
        close() { if (!this.open) return; this.open = false; this._l?.(); this._l = null; },
        destroy() { this._l?.(); },
        place() {   // below the button, or above it when there is no room (mock csPlace)
            const r = this.$refs.btn.getBoundingClientRect(), w = r.width, h = this.panelEl.offsetHeight, below = innerHeight - r.bottom;
            const up = below < Math.min(h, 300) + 16 && r.top > below;
            this.pos = `width:${w}px;left:${Math.max(8, Math.min(r.left, innerWidth - w - 8))}px;` + (up ? `bottom:${innerHeight - r.top + 6}px` : `top:${r.bottom + 6}px`);
        },
        scroll() { this.$nextTick(() => this.panelEl?.querySelector('.cs-o.act')?.scrollIntoView({ block: 'nearest' })); },
        pick(o) {
            if (!o) return;
            this.close();
            if (this.field) this.$wire.pickAdd(this.field, o.id); else this.sel = o.id;
            this.$refs.btn.focus();
        },
        key(e) {
            if (e.key === 'ArrowDown') { e.preventDefault(); this.act = Math.min(this.vis.length - 1, this.act + 1); this.scroll(); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); this.act = Math.max(0, this.act - 1); this.scroll(); }
            else if (e.key === 'Enter') { e.preventDefault(); this.pick(this.vis[this.act]); }
            else if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); this.close(); this.$refs.btn.focus(); }   // only the list closes, not the popup
            else if (e.key === 'Tab') { this.close(); }
        },
    }));
});

/* ---------- "some selected" state on Select all boxes ---------- */
function paintMixed() { document.querySelectorAll('input.cb[data-mixed]').forEach(c => { c.indeterminate = c.dataset.mixed === '1'; }); }
document.addEventListener('livewire:init', () => {
    Livewire.hook('morphed', () => { paintMixed(); hideTip(); });
});
document.addEventListener('DOMContentLoaded', () => { paintToggle(); paintMixed(); });
// Profile / Security switch pages with wire:navigate (no full reload): paint the menu button again
document.addEventListener('livewire:navigated', () => { paintToggle(); paintMixed(); });

/* ---------- Sign out? (mock confirmBox) ---------- */
window.askLogout = () => {
    const root = $('#modal-root');
    root.innerHTML = `<div class="overlay" id="overlay" onmousedown="if(event.target===this)closeJsModal()">
    <div class="modal" role="alertdialog" aria-modal="true" aria-labelledby="m-title" aria-describedby="m-body">
      <div class="modal-h"><span class="modal-ico bad">${svg('log-out')}</span><h3 id="m-title">Sign out?</h3><button type="button" class="icon-btn" data-tip="Close" aria-label="Close" onclick="closeJsModal()">${svg('x')}</button></div>
      <div class="modal-b" id="m-body">You will go back to the sign-in page. Anything you have not saved will be lost.</div>
      <div class="modal-f">
        <button type="button" class="btn sec" onclick="closeJsModal()">Close</button>
        <button type="button" class="btn danger" id="m-ok" onclick="document.getElementById('logout-form').submit()">${svg('log-out')}Sign out</button>
      </div>
    </div></div>`;
    $('#m-ok').focus();
};
window.closeJsModal = () => { $('#modal-root').innerHTML = ''; hideTip(); };
document.addEventListener('keydown', e => { if (e.key === 'Escape' && $('#modal-root #overlay')) window.closeJsModal(); });

/* ---------- password show / hide (login) ---------- */
/* ---------- show / hide password (<x-pw-eye>, every password field) ----------
   The shown fields are remembered by id, so a Livewire redraw (which puts type="password" back) does not hide them again. */
const pwShown = new Set();
function paintPw(id) {
    const i = document.getElementById(id); if (!i) return;
    const on = pwShown.has(id);
    if (i.type !== (on ? 'text' : 'password')) i.type = on ? 'text' : 'password';
    document.querySelectorAll(`[aria-controls="${id}"].pw-eye`).forEach(b => {
        b.setAttribute('aria-pressed', on ? 'true' : 'false');
        b.setAttribute('aria-label', on ? 'Hide password' : 'Show password');
        b.dataset.tip = on ? 'Hide password' : 'Show password';
    });
}
window.togglePw = (id, show) => {
    const on = show === undefined ? !pwShown.has(id) : !!show;
    on ? pwShown.add(id) : pwShown.delete(id);
    paintPw(id);
};
document.addEventListener('livewire:init', () => Livewire.hook('morphed', () => {
    pwShown.forEach(id => document.getElementById(id) ? paintPw(id) : pwShown.delete(id));   // a closed popup forgets it
}));

/* ---------- loading state for sign-in forms: button disabled + spinner + "Signing in…" ---------- */
window.busy = form => {
    const b = form.querySelector('button[type=submit]'); if (!b || b.disabled) return;
    if (!document.getElementById('pms-spin')) {
        const st = document.createElement('style'); st.id = 'pms-spin';
        st.textContent = '@keyframes pms-spin{to{transform:rotate(360deg)}}.btn .spin{animation:pms-spin .8s linear infinite}.btn[disabled]{opacity:.75;cursor:progress}';
        document.head.appendChild(st);
    }
    b.disabled = true; b.setAttribute('aria-busy', 'true');
    b.dataset.idleHtml = b.innerHTML;   // kept so unbusy() can put the button back
    b.innerHTML = svg('loader-circle').replace('class="lucide', 'class="spin lucide') + `<span>${esc(form.dataset.busyText || 'Please wait…')}</span>`;
};
/* ---------- Access Roles level menu (mock arMenuPos): fixed under the chip (above it near the bottom); scroll or a click outside closes it ---------- */
window.arMenuPos = det => {
    if (!det.open) return;
    document.querySelectorAll('details.ar-dd[open]').forEach(x => { if (x !== det) x.open = false; });
    const r = det.querySelector('summary').getBoundingClientRect(), m = det.querySelector('.ar-menu');
    const h = m.offsetHeight, w = m.offsetWidth;
    m.style.top = (r.bottom + 6 + h < innerHeight ? r.bottom + 6 : Math.max(8, r.top - 6 - h)) + 'px';
    m.style.left = Math.max(8, Math.min(innerWidth - w - 8, r.left + r.width / 2 - w / 2)) + 'px';
};
document.addEventListener('scroll', () => document.querySelectorAll('details.ar-dd[open]').forEach(d => d.open = false), true);
document.addEventListener('click', e => { if (!e.target.closest('details.ar-dd')) document.querySelectorAll('details.ar-dd[open]').forEach(d => d.open = false); });

/* ---------- "Generate strong password" (My profile › Change password): browser crypto random, never sent anywhere until saved ---------- */
// 16 characters, always at least one uppercase, lowercase, number and symbol; no look-alike characters (0/O, 1/l/I)
window.pmsStrongPassword = (len = 16) => {
    const sets = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnopqrstuvwxyz', '23456789', '_-!@#$%*+=?'];
    const rnd = n => crypto.getRandomValues(new Uint32Array(1))[0] % n;
    const chars = sets.map(s => s[rnd(s.length)]);
    const all = sets.join('');
    while (chars.length < len) chars.push(all[rnd(all.length)]);
    for (let i = chars.length - 1; i > 0; i--) { const j = rnd(i + 1); [chars[i], chars[j]] = [chars[j], chars[i]]; }
    return chars.join('');
};
// the request finished without leaving the page (e.g. wrong password): make the button usable again
window.unbusy = form => {
    const b = form.querySelector('button[type=submit]'); if (!b || !b.disabled) return;
    if (b.dataset.idleHtml) b.innerHTML = b.dataset.idleHtml;
    b.disabled = false; b.removeAttribute('aria-busy');
};
// coming back with the browser Back button: make the button usable again
addEventListener('pageshow', e => { if (e.persisted) location.reload(); });

/* ---------- People › Organization Chart › Reporting lines (mock js/org.js fitOrg / zoomOrg / orgPanZoom / exportOrg), 2026-11-22 ----------
   Zoom, fit to width, drag to move, mouse wheel to zoom. Export PNG / JPG / PDF: the libraries load only when Export is pressed. */
window.OC = window.OC || { zoom: 1 };
window.fitOrg = () => {
    const el = document.getElementById('oc-fit'), box = document.getElementById('oc-view');
    if (!el || !box) return;
    box.style.height = Math.max(320, innerHeight - (box.getBoundingClientRect().top + scrollY) - 24) + 'px';
    el.style.zoom = 1;
    const cw = box.clientWidth, ch = box.clientHeight;
    let best = { s: 0, n: 4 };
    for (let n = 1; n <= 10; n++) {   // the number of columns that makes the whole chart fit best
        el.style.setProperty('--cols', n);
        const s = Math.min(cw / el.scrollWidth, ch / el.scrollHeight);
        if (s > best.s + .001) best = { s, n };
    }
    el.style.setProperty('--cols', best.n);
    el.style.zoom = (Math.min(1, best.s) * OC.zoom).toFixed(3);
    box.classList.toggle('zoomed', OC.zoom > 1);
    const zl = document.getElementById('oc-zl'); if (zl) zl.textContent = OC.zoom === 1 ? 'Fit' : Math.round(OC.zoom * 100) + '%';
};
window.zoomOrg = d => { OC.zoom = Math.min(3, Math.max(.5, +(OC.zoom + d).toFixed(2))); fitOrg(); };
window.resetOrg = () => { OC.zoom = 1; fitOrg(); const box = document.getElementById('oc-view'); if (box) box.scrollTo(0, 0); };
addEventListener('resize', () => { if (document.getElementById('oc-fit')) fitOrg(); });
window.orgPanZoom = () => {
    const box = document.getElementById('oc-view');
    if (!box || box.dataset.pz) return;
    box.dataset.pz = 1; let drag = null;
    box.addEventListener('pointerdown', e => { if (e.pointerType !== 'mouse' || e.button !== 0 || e.target.closest('button,a,input,select')) return; drag = { x: e.clientX, y: e.clientY, l: box.scrollLeft, t: box.scrollTop }; box.setPointerCapture(e.pointerId); box.classList.add('drag'); });
    box.addEventListener('pointermove', e => { if (!drag) return; box.scrollLeft = drag.l - (e.clientX - drag.x); box.scrollTop = drag.t - (e.clientY - drag.y); });
    const end = () => { drag = null; box.classList.remove('drag'); };
    box.addEventListener('pointerup', end); box.addEventListener('pointercancel', end);
    box.addEventListener('wheel', e => {
        const el = document.getElementById('oc-fit'); if (!el) return; e.preventDefault();
        const z0 = +el.style.zoom || 1, r = box.getBoundingClientRect(), mx = e.clientX - r.left, my = e.clientY - r.top, cx = (box.scrollLeft + mx) / z0, cy = (box.scrollTop + my) / z0;
        OC.zoom = Math.min(3, Math.max(.5, +(OC.zoom * Math.exp(-e.deltaY * .0015)).toFixed(3))); fitOrg();
        const z1 = +el.style.zoom || 1; box.scrollLeft = cx * z1 - mx; box.scrollTop = cy * z1 - my;
    }, { passive: false });
};
const escHtml = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
function exportResult(title, inner, href, file, label) {
    $('#modal-root').innerHTML = `<div class="overlay" id="overlay" onmousedown="if(event.target===this)closeJsModal()"><div class="modal xl" role="dialog" aria-modal="true" aria-labelledby="m-title">
    <div class="modal-h"><span class="modal-ico">${svg('image-down')}</span><h3 id="m-title">${escHtml(title)}</h3><button type="button" class="icon-btn" data-tip="Close" aria-label="Close" onclick="closeJsModal()">${svg('x')}</button></div>
    <div class="np-body">${inner}</div>
    <div class="modal-f"><button type="button" class="btn sec" onclick="closeJsModal()">${svg('x')}Close</button><a class="btn" href="${href}" download="${escHtml(file)}">${svg('download')}${escHtml(label)}</a></div></div></div>`;
}
window.exportOrg = async (kind = 'png') => {
    const el = document.getElementById('oc-fit');
    if (!el) return;
    document.querySelectorAll('details.mm[open]').forEach(d => d.removeAttribute('open'));
    toast(`Making the ${kind.toUpperCase()}…`, 'loader');
    let htmlToImage, jsPDF;
    try {
        htmlToImage = await import('html-to-image');
        if (kind === 'pdf') ({ jsPDF } = await import('jspdf'));
    } catch { return toast('Export library not loaded. Reload the page and try again.', 'circle-alert'); }
    const prev = el.style.zoom; el.style.zoom = 1;
    const d = new Date(), p = n => String(n).padStart(2, '0'), iso = `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
    const w = el.scrollWidth, h = el.scrollHeight, company = el.dataset.company || '', name = `${el.dataset.logo || 'org'}-org-chart-${iso}`;
    try {
        const opt = { pixelRatio: 3, backgroundColor: '#ffffff', skipFonts: true, width: w, height: h };
        const url = kind === 'png' ? await htmlToImage.toPng(el, opt) : await htmlToImage.toJpeg(el, { ...opt, quality: .92 });
        el.style.zoom = prev;
        Livewire.dispatch('org-exported', { kind });   // Audit log: "Export org chart"
        if (kind === 'pdf') {
            const pdf = new jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' }), pw = 297, ph = 210, m = 10, top = 18;
            pdf.setFontSize(12); pdf.text(`${company} · Organization Chart`, m, m + 3);
            pdf.setFontSize(8); pdf.setTextColor(120); pdf.text(`As of ${p(d.getDate())}/${p(d.getMonth() + 1)}/${String(d.getFullYear()).slice(-2)}`, pw - m, m + 3, { align: 'right' });
            const sc = Math.min((pw - 2 * m) / w, (ph - top - m) / h);
            pdf.addImage(url, 'JPEG', (pw - w * sc) / 2, top, w * sc, h * sc);
            const blob = pdf.output('bloburl');
            return exportResult('Org chart exported', `<iframe src="${blob}" title="Organization chart PDF" class="oc-pdf"></iframe><p class="xs muted">A4 landscape, one page.</p>`, blob, name + '.pdf', 'Download PDF');
        }
        exportResult('Org chart exported', `<img src="${url}" alt="Organization chart" class="oc-img"><p class="xs muted">${kind.toUpperCase()} · ${w * 3} × ${h * 3} px</p>`, url, `${name}.${kind}`, `Download ${kind.toUpperCase()}`);
    } catch (err) { el.style.zoom = prev; toast('Export failed: ' + err.message, 'circle-alert'); }
};

/* ---------- Projects & Campaigns row menu (mock wlMenuPos): fixed under the ⋯ button, above it near the bottom ---------- */
window.wlMenuPos = det => {
    if (!det.open) return;
    document.querySelectorAll('details.wl-dd[open]').forEach(x => { if (x !== det) x.open = false; });
    const r = det.querySelector('summary').getBoundingClientRect(), m = det.querySelector('.wl-menu');
    const h = m.offsetHeight, w = m.offsetWidth;
    m.style.top = (r.bottom + 6 + h < innerHeight ? r.bottom + 6 : Math.max(8, r.top - 6 - h)) + 'px';
    m.style.left = Math.max(8, Math.min(innerWidth - w - 8, r.right - w)) + 'px';
};
document.addEventListener('scroll', () => document.querySelectorAll('details.wl-dd[open]').forEach(d => d.open = false), true);
document.addEventListener('click', e => { if (!e.target.closest('details.wl-dd')) document.querySelectorAll('details.wl-dd[open]').forEach(d => d.open = false); });

/* ---------- Timeline scroll bar: starts where the timeline starts, not under the Milestone column (user 2026-12-17) ---------- */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('gtbar', () => ({
        sc: null, th: null, lw: 0, max: 0, tw: 0, track: 0,
        init() {
            this.sc = this.$el.previousElementSibling; this.th = this.$el.firstElementChild;
            if (!this.sc) return;
            const upd = () => this.upd();
            this.sc.addEventListener('scroll', upd, { passive: true });
            addEventListener('resize', upd);
            if (window.ResizeObserver) { const ro = new ResizeObserver(upd); ro.observe(this.sc); const g = this.sc.firstElementChild; if (g) ro.observe(g); }
            this.$nextTick(upd); setTimeout(upd, 300);
        },
        upd() {
            const sc = this.sc, el = this.$el, l = sc.querySelector('.gt-l');
            this.lw = l ? l.offsetWidth : 0;
            el.style.marginLeft = this.lw + 'px';
            const vis = sc.clientWidth - this.lw, tot = sc.scrollWidth - this.lw;
            this.max = sc.scrollWidth - sc.clientWidth;
            if (this.max <= 1 || tot <= vis) { el.hidden = true; return; }
            el.hidden = false;
            this.track = el.clientWidth; this.tw = Math.max(40, this.track * vis / tot);
            this.th.style.width = this.tw + 'px';
            this.th.style.left = (this.track - this.tw) * (sc.scrollLeft / this.max) + 'px';
        },
        down(e) {
            e.preventDefault();
            const x0 = e.clientX, s0 = this.sc.scrollLeft, k = this.max / Math.max(1, this.track - this.tw);
            const mv = ev => { this.sc.scrollLeft = s0 + (ev.clientX - x0) * k; };
            const up = () => { removeEventListener('pointermove', mv); removeEventListener('pointerup', up); };
            addEventListener('pointermove', mv); addEventListener('pointerup', up);
        },
        jump(e) {
            if (e.target === this.th) return;
            const r = this.$el.getBoundingClientRect();
            this.sc.scrollLeft = (e.clientX - r.left - this.tw / 2) / Math.max(1, this.track - this.tw) * this.max;
        },
    }));
});

/* ---------- Project › Milestones › Timeline: scroll so "Today" is in view (mock tlJump) ---------- */
window.tlJump = () => {
    const sc = document.getElementById('gt-scroll'), td = sc && sc.querySelector('.gt-today');
    if (td && !sc.querySelector('.gt.fit')) sc.scrollLeft = Math.max(0, td.offsetLeft - 0.25 * (sc.clientWidth - 240));
};

/* ---------- Bell (mock js/notify.js renderBell): the panel is the Bell Livewire component; these keep the two 🔔 buttons in step ---------- */
window.pmsBellExpanded = open => {
    document.querySelectorAll('.bell').forEach(b => b.setAttribute('aria-expanded', String(open)));
    // the panel sits 6px under the bell that is on screen (not a fixed top), so there is no gap
    const bell = [...document.querySelectorAll('.bell')].find(b => b.offsetParent), np = document.getElementById('np');
    if (open && bell && np) np.style.top = Math.max(8, Math.round(bell.getBoundingClientRect().bottom + 6)) + 'px';
};
window.pmsBellCount = c => document.querySelectorAll('.bell').forEach(b => {
    const bn = b.querySelector('.bn');
    if (bn) { bn.textContent = c > 9 ? '9+' : c; bn.hidden = !c; }
    b.setAttribute('aria-label', c ? `Notifications, ${c} need attention` : 'Notifications');
});

/* ---------- Live sync + bell ding + pop-out cards (user 2026-11-25) ----------
   window.PMS_SYNC (shell): {url, v, n, every, open}. Every `every` seconds, while the page is in front, ask /sync
   "anything new?". Same stamp → nothing. Changed → redraw the lists (Livewire 'live-sync') and the bell number.
   Something new for you → the bell rings (a short "ding") and shakes, and a card pops out next to it. A card never goes
   away by itself: open it (it is then read, in the bell too) or ✕ (it stays unread in the bell). At most 5 cards,
   then "+N more · Open the bell". The first page of the day opens the bell panel by itself.
   How long nobody touched the page is sent too, so an unattended page still signs out (Session timeout). */
const POP_IC = { act: 'clipboard-check', good: 'circle-check', warn: 'flag', bad: 'undo-2', info: 'bell' };
const POP_MAX = 3;   // then "View more" (user 2026-11-25)
let popBusy = false; // one card at a time: after a click the others wait until that page opens
// act = the popup to open straight away (Accept, Approve extension), not View task
const bellGo = (t, id, nid, act) => window.Livewire && Livewire.dispatch('bell-go', { t: t || '', id: id || 0, nid: nid || null, act: act || '' });
const popHidden = (() => { try { return new Set(JSON.parse(sessionStorage.getItem('pms_pop_x') || '[]')); } catch (e) { return new Set(); } })();
const popHide = id => { popHidden.add(id); try { sessionStorage.setItem('pms_pop_x', JSON.stringify([...popHidden].slice(-200))); } catch (e) { } };
let popList = [];
function placePops() {
    const box = $('#pops'); if (!box) return;
    const bell = [...document.querySelectorAll('.bell')].find(b => b.offsetParent !== null);
    const w = Math.min(300, innerWidth - 24);
    box.style.width = w + 'px';
    if (!bell) { box.style.top = '12px'; box.style.right = '12px'; box.style.left = 'auto'; return; }
    const r = bell.getBoundingClientRect();
    if (r.left < innerWidth / 2 && innerWidth >= 768) {   // sidebar bell (left): the cards come out on its right
        box.style.left = Math.min(r.right + 6, innerWidth - w - 12) + 'px'; box.style.right = 'auto'; box.style.top = Math.max(8, r.top - 2) + 'px';
    } else {                                               // header bell (phones, right): the cards drop below it
        box.style.left = 'auto'; box.style.right = Math.max(12, innerWidth - r.right) + 'px'; box.style.top = (r.bottom + 4) + 'px';
    }
}
// Cards open when something new comes in; after 10 s (the time stops while the mouse is on them or you are on another tab)
// or when you click somewhere else they fold away (the bell stays), so they never cover the page's buttons
// (user 2026-11-25). ✕ closes one card; what is not opened stays in the bell until you open it.
let popOpen = false, popLeft = 0, popHover = false;
const popShow = new Set();   // only the new messages pop out, never the older unread ones (user 2026-12-16)
function foldPops() { if (popOpen) { popOpen = false; popShow.clear(); renderPops(new Set()); } }
function renderPops(fresh) {
    const box = $('#pops'); if (!box) return;
    const list = popList.filter(p => popShow.has(p.id) && !popHidden.has(p.id));
    if (popOpen && !list.length) { popOpen = false; popShow.clear(); }   // every new message was closed: nothing left to show
    placePops();
    box.classList.toggle('folded', !popOpen);
    if (!popOpen) {   // folded: nothing but the bell (it rang when the cards came; its number stays)
        box.innerHTML = '';
        return;
    }
    box.innerHTML = list.slice(0, POP_MAX).map((p, i) => `<div class="pop k-${esc(p.kind)}${fresh.has(p.id) ? ' new' : ''}" data-i="${i}">
            <span class="pop-ic">${svg(POP_IC[p.kind] || 'bell')}</span>
            <button type="button" class="pop-b"><b>${esc(p.title)}</b>${p.sub ? `<small>${esc(p.sub)}</small>` : ''}<span class="pop-t">${esc(p.when)}</span></button>
            <button type="button" class="pop-x" aria-label="Close" data-tip="Close (stays in the bell)">${svg('x')}</button></div>`).join('')
        + `<div class="pop-foot">${list.length > POP_MAX ? `<button type="button" class="pop-more">View more (${list.length - POP_MAX})</button>` : ''}<button type="button" class="pop-fold">Hide</button></div>`;
    box.querySelector('.pop-fold')?.addEventListener('click', foldPops);
    box.classList.toggle('busy', popBusy);
    box.querySelectorAll('.pop').forEach(el => {
        const p = list[+el.dataset.i];
        el.querySelector('.pop-b').onclick = () => {
            if (popBusy) return;   // already opening another one
            popBusy = true; popHide(p.id);
            el.classList.add('going'); box.classList.add('busy');
            setTimeout(() => { popBusy = false; renderPops(new Set()); }, 6000);   // in case the page did not change (e.g. it is gone)
            bellGo(p.lt, p.lid, p.id, p.act);
        };
        el.querySelector('.pop-x').onclick = () => { if (popBusy) return; popHide(p.id); renderPops(new Set()); };
    });
    box.querySelector('.pop-more')?.addEventListener('click', () => { if (!popBusy) window.dispatchEvent(new CustomEvent('bell-toggle')); });
}
// "ding": two soft notes made by the browser (no sound file). Browsers only allow sound after the first click on the page.
let audioCtx = null;
function ding() {
    try {
        audioCtx = audioCtx || new (window.AudioContext || window.webkitAudioContext)();
        const t0 = audioCtx.currentTime;
        [[880, 0], [1320, 0.12]].forEach(([f, d]) => {
            const o = audioCtx.createOscillator(), g = audioCtx.createGain();
            o.type = 'sine'; o.frequency.value = f;
            g.gain.setValueAtTime(0.0001, t0 + d); g.gain.exponentialRampToValueAtTime(0.18, t0 + d + 0.02); g.gain.exponentialRampToValueAtTime(0.0001, t0 + d + 0.45);
            o.connect(g).connect(audioCtx.destination); o.start(t0 + d); o.stop(t0 + d + 0.5);
        });
    } catch (e) { }
}
function ringBell() {
    document.querySelectorAll('.bell').forEach(b => { b.classList.remove('ring'); void b.offsetWidth; b.classList.add('ring'); });
    ding();
}
(() => {
    const c = window.PMS_SYNC; if (!c) return;
    let v = c.v, n = c.n, busy = false, last = Date.now(), first = true, lastDown = 0, lwBusy = 0;   // v = '' → the first ask brings the cards
    addEventListener('pointerdown', () => { lastDown = Date.now(); }, { passive: true });
    document.addEventListener('livewire:init', () => Livewire.hook('request', ({ respond, fail }) => {
        lwBusy++; let done = false;
        const end = () => { if (!done) { done = true; lwBusy = Math.max(0, lwBusy - 1); } };
        respond(end); fail(end); setTimeout(end, 15000);
    }));
    ['pointerdown', 'keydown', 'wheel', 'touchstart', 'mousemove'].forEach(e => addEventListener(e, () => { last = Date.now(); }, { passive: true }));
    addEventListener('pointerdown', () => { try { audioCtx = audioCtx || new (window.AudioContext || window.webkitAudioContext)(); audioCtx.resume(); } catch (e) { } }, { once: true });
    addEventListener('resize', placePops);
    const pb = $('#pops');
    pb?.addEventListener('mouseenter', () => { popHover = true; });
    pb?.addEventListener('mouseleave', () => { popHover = false; });
    addEventListener('pointerdown', e => { if (popOpen && !popBusy && !e.target.closest('#pops') && !e.target.closest('.bell')) foldPops(); }, true);
    setInterval(() => {
        if (!popOpen || popHover || popBusy || document.hidden || popLeft <= 0) return;
        popLeft -= 0.5;
        if (popLeft <= 0) foldPops();
    }, 500);
    const tick = async () => {
        if (busy || document.hidden || popBusy) return;
        if (!first && (lwBusy > 0 || Date.now() - lastDown < 2500)) return;   // your click goes first (the dev server does one thing at a time)
        busy = true;
        try {
            const idle = Math.floor((Date.now() - last) / 1000);
            const r = await fetch(c.url, { method: 'POST', body: JSON.stringify({ v, n, idle }), credentials: 'same-origin', cache: 'no-store',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '' } });
            if (r.status === 401 || r.status === 419 || r.redirected) { location.reload(); return; }   // signed out elsewhere
            if (!r.ok) return;
            const j = await r.json();
            if (j.out) { location.href = j.out; return; }
            if (j.s) return;
            v = j.v;
            n = Math.max(n, j.n || 0);
            if (typeof j.bell === 'number') window.pmsBellCount(j.bell);
            popList = j.pops || [];
            const fresh = new Set(first ? [] : (j.fresh || []));
            if (fresh.size) { fresh.forEach(id => popShow.add(id)); popOpen = true; popLeft = 10; }
            renderPops(fresh);
            if (first) {   // right after the page loaded: the page is already fresh
                first = false;
                if (c.open) window.dispatchEvent(new CustomEvent('bell-toggle'));   // first page of the day
                return;
            }
            if (fresh.size) ringBell();
            if (window.Livewire) Livewire.dispatch('live-sync');
        } catch (e) { /* offline for a moment: try again next time */ } finally { busy = false; }
    };
    setInterval(tick, Math.max(1, c.every) * 1000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) tick(); });
    tick();
})();
// the bell panel opens where the cards are: hide them while it is open
{ const be = window.pmsBellExpanded; window.pmsBellExpanded = o => { be(o); const b = $('#pops'); if (b) b.style.display = o ? 'none' : ''; }; }

/* Grab and drag sideways (user 2026-11-25): only the campaign grid and the Timeline (.scroll.drag) move sideways.
   Press and drag with the mouse; a small move still counts as a click on buttons and links inside. */
(() => {
    let el = null, x0 = 0, s0 = 0, moved = false;
    document.addEventListener('pointerdown', e => {
        if (e.pointerType !== 'mouse' || e.button !== 0) return;
        const d = e.target.closest('.scroll.drag');
        if (!d || e.target.closest('input,select,textarea,[contenteditable]')) return;
        el = d; x0 = e.clientX; s0 = d.scrollLeft; moved = false;
    });
    document.addEventListener('pointermove', e => {
        if (!el) return;
        const dx = e.clientX - x0;
        if (!moved && Math.abs(dx) < 5) return;
        moved = true; el.classList.add('dragging');
        el.scrollLeft = s0 - dx;
    });
    const end = () => { if (el) { el.classList.remove('dragging'); el = null; } };
    document.addEventListener('pointerup', end);
    document.addEventListener('pointercancel', end);
    document.addEventListener('click', e => { if (moved && e.target.closest('.scroll.drag')) { e.preventDefault(); e.stopPropagation(); moved = false; } }, true);
})();

/* Page-head buttons after a change (user 2026-11-25): the page sends the new set, e.g. Start project → Put on hold … */
window.addEventListener('head-actions', e => { const el = document.getElementById('head-actions'); if (el && typeof e.detail?.html === 'string') el.innerHTML = e.detail.html; });

// Ctrl+K / Cmd+K jumps to the top bar search (same shortcut as the HR system)
document.addEventListener('keydown', e => {
    if (!((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k')) return;
    const q = document.getElementById('tb-q');
    if (!q) return;
    e.preventDefault();
    q.focus(); q.select();
});

// Close and Remove buttons: the popup or the row goes away at once; the server catches up behind it
// (if the server refuses, the next render brings it back).
document.addEventListener('click', e => {
    const b = e.target.closest('button.icon-btn[wire\\:click]');
    if (!b) return;
    const act = b.getAttribute('wire:click') || '';
    const label = b.getAttribute('aria-label');
    if (label === 'Close' && /^(close|cancel)/i.test(act)) {
        const o = b.closest('.overlay');
        if (o) o.style.visibility = 'hidden';
    } else if (label === 'Remove' && /^(remove|detach|delete)/i.test(act)) {
        const r = b.closest('.req-row, .pre-row, .lk-row');
        if (r) r.style.display = 'none';
    }
}, true);

/* ---------- One drop-down for the whole system (user 2026-12-09) ----------
   Every plain <select> is shown as the same button + list as <x-pick> (.cs-b / .cs-p). The real <select> stays in the page, hidden,
   so wire:model / x-model keep working: picking an item sets its value and fires input + change. Livewire's morph removes our
   extras, so the scan runs again after every change to the page. */
(() => {
    let panel = null, owner = null, stop = null;
    const closePanel = () => { panel?.remove(); panel = null; owner?.btn.setAttribute('aria-expanded', 'false'); owner = null; stop?.(); stop = null; };
    const labelOf = sel => { const o = sel.options[sel.selectedIndex]; return o ? o.textContent.trim() : ''; };
    const paint = sel => {
        const b = sel.nextElementSibling;
        if (!b || !b.hasAttribute('data-sxb')) return;
        const t = b.querySelector('.cs-t'), v = labelOf(sel);
        if (t.textContent !== v) t.textContent = v;
        if (b.disabled !== sel.disabled) b.disabled = sel.disabled;
    };
    const open = (sel, btn) => {
        closePanel();
        const items = [...sel.querySelectorAll('option')].map(o => ({ o, g: o.parentElement.tagName === 'OPTGROUP' ? o.parentElement.label : '' }));
        const searchable = items.length > 7;
        const p = document.createElement('div');
        p.className = 'cs-p'; p.setAttribute('role', 'listbox'); p.tabIndex = -1;
        p.innerHTML = (searchable ? '<div class="cs-q"><input type="text" placeholder="Search..." aria-label="Search"></div>' : '') + '<div class="cs-list"></div>';
        const list = p.querySelector('.cs-list');
        let act = Math.max(0, sel.selectedIndex), q = '';
        const vis = () => items.filter(i => !q || (i.o.textContent + ' ' + i.g).toLowerCase().includes(q));
        const draw = () => {
            list.textContent = '';
            let lastG = null;
            vis().forEach((i, n) => {
                if (i.g && i.g !== lastG) { const g = document.createElement('div'); g.className = 'cs-g'; g.textContent = i.g; list.appendChild(g); }
                lastG = i.g;
                const el = document.createElement('div');
                const on = i.o.index === sel.selectedIndex;
                el.className = 'cs-o' + (n === act ? ' act' : '') + (on ? ' on' : '');
                el.setAttribute('role', 'option'); el.dataset.n = n;
                el.innerHTML = '<span class="cs-tx"><b></b></span>' + (on ? '<svg class="cs-k" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>' : '');
                el.querySelector('b').textContent = i.o.textContent.trim();
                if (i.o.disabled) el.style.opacity = '.45';
                list.appendChild(el);
            });
            if (!list.children.length) list.innerHTML = '<div class="cs-e">Nothing found</div>';
        };
        const choose = n => {
            const i = vis()[n];
            if (!i || i.o.disabled) return;
            closePanel();
            if (sel.selectedIndex !== i.o.index) { sel.selectedIndex = i.o.index; sel.dispatchEvent(new Event('input', { bubbles: true })); sel.dispatchEvent(new Event('change', { bubbles: true })); }
            paint(sel); btn.focus({ preventScroll: true });
        };
        const keep = () => { const a = list.querySelector('.act'); if (!a) return; if (a.offsetTop < list.scrollTop) list.scrollTop = a.offsetTop; else if (a.offsetTop + a.offsetHeight > list.scrollTop + list.clientHeight) list.scrollTop = a.offsetTop + a.offsetHeight - list.clientHeight; };
        draw();
        document.body.appendChild(p);
        const r = btn.getBoundingClientRect(), w = Math.max(r.width, 180), h = p.offsetHeight, below = innerHeight - r.bottom;
        const up = below < Math.min(h, 300) + 16 && r.top > below;
        p.style.width = w + 'px'; p.style.left = Math.max(8, Math.min(r.left, innerWidth - w - 8)) + 'px';
        if (up) p.style.bottom = (innerHeight - r.top + 6) + 'px'; else p.style.top = (r.bottom + 6) + 'px';
        btn.setAttribute('aria-expanded', 'true'); owner = { btn };
        (p.querySelector('input') || p).focus({ preventScroll: true });
        keep();
        p.addEventListener('mousedown', e => { if (e.target.tagName !== 'INPUT') e.preventDefault(); });
        list.addEventListener('click', e => { const el = e.target.closest('.cs-o'); if (el) choose(+el.dataset.n); });
        list.addEventListener('mousemove', e => { const el = e.target.closest('.cs-o'); if (el && +el.dataset.n !== act) { list.querySelector('.act')?.classList.remove('act'); act = +el.dataset.n; el.classList.add('act'); } });
        p.querySelector('input')?.addEventListener('input', e => { q = e.target.value.trim().toLowerCase(); act = 0; draw(); });
        p.addEventListener('keydown', e => {
            const n = vis().length;
            if (e.key === 'ArrowDown') { e.preventDefault(); act = Math.min(n - 1, act + 1); draw(); keep(); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); act = Math.max(0, act - 1); draw(); keep(); }
            else if (e.key === 'Enter') { e.preventDefault(); choose(act); }
            else if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); closePanel(); btn.focus(); }
            else if (e.key === 'Tab') closePanel();
        });
        const out = e => { if (!p.contains(e.target) && !btn.contains(e.target)) closePanel(); };
        const t0 = Date.now();   // scrolls caused by opening (focus, click scroll-into-view) must not close it again
        const scr = e => { if (Date.now() - t0 > 300 && !p.contains(e.target)) closePanel(); };
        document.addEventListener('mousedown', out, true); window.addEventListener('scroll', scr, true); window.addEventListener('resize', closePanel);
        panel = p;
        stop = () => { document.removeEventListener('mousedown', out, true); window.removeEventListener('scroll', scr, true); window.removeEventListener('resize', closePanel); };
    };
    const enhance = sel => {
        const old = sel.nextElementSibling;
        if (old?.hasAttribute('data-sxb')) old.remove();
        sel.setAttribute('data-sx', '');
        const b = document.createElement('button');
        b.type = 'button'; b.setAttribute('data-sxb', ''); b.setAttribute('aria-haspopup', 'listbox'); b.setAttribute('aria-expanded', 'false');
        b.className = 'cs-b ' + sel.className.replace(/\binput\b/, '').trim();
        if (sel.id) { b.id = sel.id + '-sx'; }
        const lab = sel.getAttribute('aria-label'); if (lab) b.setAttribute('aria-label', lab);
        b.innerHTML = '<span class="cs-t"></span><svg class="cs-c" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
        b.addEventListener('click', () => (owner?.btn === b ? closePanel() : open(sel, b)));
        b.addEventListener('keydown', e => { if (e.key === 'ArrowDown') { e.preventDefault(); open(sel, b); } });
        sel.after(b);
        paint(sel);
    };
    let queued = false;
    const scan = () => {
        queued = false;
        document.querySelectorAll('select:not([multiple]):not([data-sx])').forEach(enhance);
        document.querySelectorAll('select[data-sx]').forEach(s => { if (!s.nextElementSibling?.hasAttribute('data-sxb')) enhance(s); else paint(s); });
    };
    const queue = () => { if (!queued) { queued = true; queueMicrotask(scan); } };
    new MutationObserver(queue).observe(document.documentElement, { childList: true, subtree: true, attributes: true, attributeFilter: ['data-sx', 'disabled', 'selected'] });
    document.addEventListener('DOMContentLoaded', scan);
    document.addEventListener('livewire:init', () => Livewire.hook('morphed', queue));
    document.addEventListener('livewire:navigated', scan);
    scan();
})();
