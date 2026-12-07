/*
 * The Grafite theme editor: the form on the left, the live preview on the
 * right. Plain JavaScript, an ES module Filament loads with x-load (see
 * resources/views/themes/edit.blade.php). No build step.
 *
 * Everything happens here as you type: the preview, the contrast checks and
 * the Publish button. The page (EditTheme.php) is called only to upload an
 * image and to save; it checks the colours again before publishing, with the
 * same maths as below (Themes/Colour.php, ThemeChecks.php, ThemeCss::preview()).
 */

/* ---------- Colour maths, as in Themes/Colour.php ---------- */

const INK = '#09090b';
const WHITE = '#ffffff';
const MIN = 4.5;

function hex2rgb(h) {
    h = String(h).replace('#', '');

    return [parseInt(h.slice(0, 2), 16), parseInt(h.slice(2, 4), 16), parseInt(h.slice(4, 6), 16)];
}

function rgb2hex(c) {
    return '#' + c.map((v) => {
        v = Math.round(Math.max(0, Math.min(255, v)));

        return (v < 16 ? '0' : '') + v.toString(16);
    }).join('');
}

function lumRgb(c) {
    c = c.map((v) => {
        v /= 255;

        return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
    });

    return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
}

function lum(h) {
    return lumRgb(hex2rgb(h));
}

function ratioOfLum(x, y) {
    return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05);
}

function ratio(a, b) {
    return ratioOfLum(lum(a), lum(b));
}

function mix(a, b, t) {
    const A = hex2rgb(a);
    const B = hex2rgb(b);

    return rgb2hex(A.map((v, i) => v * (1 - t) + B[i] * t));
}

function toHsl(h) {
    const c = hex2rgb(h).map((v) => v / 255);
    const [r, g, b] = c;
    const max = Math.max(r, g, b);
    const min = Math.min(r, g, b);
    let H = 0;
    let S = 0;
    const L = (max + min) / 2;

    if (max !== min) {
        const d = max - min;
        S = L > 0.5 ? d / (2 - max - min) : d / (max + min);
        H = max === r ? (g - b) / d + (g < b ? 6 : 0) : max === g ? (b - r) / d + 2 : (r - g) / d + 4;
        H /= 6;
    }

    return [H, S, L];
}

function fromHsl(H, S, L) {
    if (S === 0) {
        return rgb2hex([L * 255, L * 255, L * 255]);
    }

    const q = L < 0.5 ? L * (1 + S) : L + S - L * S;
    const p = 2 * L - q;
    const f = (t) => {
        if (t < 0) t += 1;
        if (t > 1) t -= 1;
        if (t < 1 / 6) return p + (q - p) * 6 * t;
        if (t < 1 / 2) return q;
        if (t < 2 / 3) return p + (q - p) * (2 / 3 - t) * 6;

        return p;
    };

    return rgb2hex([f(H + 1 / 3) * 255, f(H) * 255, f(H - 1 / 3) * 255]);
}

/* White or near-black, whichever reads better on the colour. */
function best(bg) {
    return ratio(WHITE, bg) >= ratio(INK, bg) ? WHITE : INK;
}

/* The letters of a coloured bar: a tint of the bar itself when it has colour. */
/* As Colour::ink(): the tint only while it still reads (4.5:1). */
function ink(bg) {
    const hsl = toHsl(bg);
    const plain = best(bg) === WHITE ? WHITE : INK;

    if (hsl[1] > 0.25) {
        const tinted = plain === WHITE ? fromHsl(hsl[0], Math.min(hsl[1], 0.6), 0.95) : fromHsl(hsl[0], Math.min(hsl[1], 0.8), 0.17);

        return ratio(tinted, bg) >= 4.5 ? tinted : plain;
    }

    return plain;
}

function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
}

function cssUrl(u) {
    return "'" + String(u).replace(/['"()\\\n\r<>]/g, (c) => encodeURIComponent(c)) + "'";
}

function clone(o) {
    return JSON.parse(JSON.stringify(o));
}

const ICON = {
    search: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>',
    sun: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>',
    moon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/></svg>',
    wand: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 4V2M15 10V8M11 6h2M17 6h2M4 20L14 10"/></svg>',
};

const COLOURS = ['primary', 'secondary', 'bar', 'page'];
/* The colour fields with a check of their own; the active item may be empty (automatic). */
const FIELDS = ['primary', 'secondary', 'bar', 'active', 'page'];
const BACKGROUND_TYPES = /^image\/(jpeg|png|webp)$/;
const LOGO_TYPES = /^image\/(png|svg\+xml|jpeg|webp)$/;

export default function grafiteThemeEditor(config) {
    return {
        cleanup: null,

        init() {
            this.cleanup = editor(this.$el, this.$wire, config);
        },

        destroy() {
            if (this.cleanup) {
                this.cleanup();
            }
        },
    };
}

function editor(root, wire, C) {
    const T = C.strings;
    const X = C.sample;
    const comma = String(C.locale || 'pt').startsWith('pt');

    const S = {
        edit: clone(C.state),
        status: C.status,
        hasDraft: C.hasDraft,
        dirty: false,
        mode: document.documentElement.classList.contains('dark') ? 'dark' : 'light',
        invalid: {},
        busy: false,
        uploading: { background: false, bgdark: false, light: false, dark: false },
        leaving: false,
    };

    /* ---------- Words ---------- */

    function tr(s, repl) {
        s = String(s ?? '');
        Object.keys(repl || {}).forEach((k) => {
            s = s.split(':' + k).join(String(repl[k]));
        });

        return s;
    }

    function choice(s, n, repl) {
        const parts = String(s ?? '').split('|');

        return tr(n === 1 || parts.length === 1 ? parts[0] : parts[1], Object.assign({ count: n }, repl || {}));
    }

    /* Cut, never rounded up, as Colour::format(): 4.48 is 4.4:1, not a passing 4.5:1. */
    function fmt(r) {
        const t = (Math.floor(r * 10 + 1e-9) / 10).toFixed(1);

        return (comma ? t.replace('.', ',') : t) + ':1';
    }

    function notify(text, kind) {
        try {
            const n = new window.FilamentNotification().title(text);
            (kind === 'danger' ? n.danger() : n.success()).send();
        } catch (e) {
            // Filament's notifications are not on this page: nothing to show.
        }
    }

    /* ---------- The --s-* values of the preview, as ThemeCss::preview() ---------- */

    function vars(mode) {
        const e = S.edit;
        const v = e[mode];
        const light = mode === 'light';
        const o = light
            ? { text: INK, muted: '#71717a', border: '#e4e4e7', line: '#efeff1', ring: 'rgba(9,9,11,.07)', good: '#15803d', 'good-bg': 'rgba(22,163,74,.1)', warn: '#d97706' }
            : { text: '#fafafa', muted: '#a1a1aa', border: 'rgba(255,255,255,.09)', line: 'rgba(255,255,255,.06)', ring: 'rgba(255,255,255,.07)', good: '#4ade80', 'good-bg': 'rgba(34,197,94,.14)', warn: '#fbbf24' };
        const barInk = ink(v.bar);
        const barLight = lum(v.bar) > 0.35;
        const img = e.background && e.background.url ? e.background : null;

        o.frame = v.bar;
        o.bar = v.bar;
        o['bar-text'] = barInk;
        o['bar-muted'] = mix(barInk, v.bar, 0.36);
        o['bar-item'] = barLight ? WHITE : 'rgba(255,255,255,.1)';
        o['bar-ring'] = barLight ? 'rgba(9,9,11,.09)' : 'rgba(255,255,255,.12)';
        o['bar-active'] = v.active || o['bar-item'];
        o['bar-active-text'] = v.active ? ink(v.active) : barInk;
        o['bar-active-ring'] = v.active ? 'none' : '0 0 0 1px ' + o['bar-ring'];
        o.panel = v.page;

        if (img) {
            const veil = 'rgba(' + hex2rgb(v.page).join(',') + ',' + img.veil[mode] + ')';
            o['panel-bg'] = 'linear-gradient(' + veil + ',' + veil + '),url(' + cssUrl(bgImage(mode).url) + ') center / cover no-repeat';
        } else {
            o['panel-bg'] = v.page;
        }

        o.sub = img ? o.text : o.muted;
        o.card = card(v, mode);
        o.primary = v.primary;
        o['on-primary'] = best(v.primary);
        o.secondary = v.secondary;
        o['secondary-soft'] = mix(v.page, v.secondary, light ? 0.1 : 0.18);
        o.link = v.secondary;
        // The preview's corners: its radii are multiplied by --s-k (ThemeCss::preview()).
        o.k = S.edit.corners === 'square' ? '0' : '1';
        o.__barLight = barLight;

        return o;
    }

    function card(v, mode) {
        if (v.cards === 'raised' || S.edit.background) {
            return mode === 'light' ? WHITE : mix(v.page, WHITE, 0.045);
        }

        return v.page;
    }

    function styleOf(o) {
        return Object.keys(o).filter((k) => k.indexOf('__') !== 0).map((k) => '--s-' + k + ':' + o[k]).join(';');
    }

    function initials(name) {
        return String(name || '').trim().split(/\s+/).filter(Boolean).slice(0, 2).map((w) => w.charAt(0)).join('').toUpperCase() || 'A';
    }

    /* The logo for a bar: the theme's own, else the panel's, else its name. */
    function logoFor(kind) {
        const own = S.edit.logos[kind];

        return own ? own.url : (C.brand[kind] || null);
    }

    function brandHTML(kind, cls) {
        const src = logoFor(kind);

        return src
            ? '<img src="' + esc(src) + '" alt="' + esc(T.logos.alt) + '">'
            : '<i>' + esc(initials(C.brand.name)) + '</i><span' + (cls ? ' class="' + cls + '"' : '') + '>' + esc(C.brand.name) + '</span>';
    }

    function shell(mode) {
        const o = vars(mode);
        const nav = (X.nav || []).map((n, i) => '<span' + (i === 0 ? ' class="on"' : '') + '>' + esc(n) + '</span>').join('');
        const stats = (X.stats || []).map((s, i) => '<div class="sh-stat"><span>' + esc(s.label) + '</span><b>' + esc(s.value) + (s.unit ? ' <small>' + esc(s.unit) + '</small>' : '') + '</b>'
            + '<em>' + (s.pill ? '<strong>' + esc(s.pill) + '</strong> ' : '') + esc(s.note) + '</em>'
            + (i === 1 ? '<span class="sh-meter"><i></i></span>' : '') + '</div>').join('');
        const tabs = (X.tabs || []).map((t, i) => '<span' + (i === 0 ? ' class="on"' : '') + '>' + esc(t) + '</span>').join('');
        const rows = (X.rows || []).map((r) => '<tr><td class="doc c-doc">' + esc(r.doc) + '</td><td class="cli">' + esc(r.name) + '</td>'
            + '<td class="c-pay"><span class="st' + (r.warn ? ' w' : '') + '"><i></i>' + esc(r.state) + '</span></td><td class="amt">' + esc(r.amount) + '</td></tr>').join('');

        return '<div class="shell" style="' + esc(styleOf(o)) + '">'
            + '<div class="sh-bar"><span class="sh-logo">' + brandHTML(o.__barLight ? 'light' : 'dark') + '</span>'
            + '<span class="sh-nav">' + nav + '</span><span class="sh-grow"></span>'
            + '<span class="sh-search">' + ICON.search + '<span class="t">' + esc(X.search) + '</span><kbd>⌘K</kbd></span>'
            + '<span class="sh-av">' + esc(C.initials) + '</span></div>'
            + '<div class="sh-panel">'
            + '<div class="sh-head"><div><div class="sh-h">' + esc(X.title) + '</div><div class="sh-sub">' + esc(comma ? C.date : C.dateEn) + '</div></div><span class="sh-btn">' + esc(X.action) + '</span></div>'
            + '<div class="sh-stats">' + stats + '</div>'
            + '<div class="sh-card"><div class="sh-tabs">' + tabs + '<a>' + esc(X.see_all) + '</a></div>'
            + '<table class="sh-tbl"><tbody>' + rows + '</tbody></table></div>'
            + '</div></div>';
    }

    function loginHTML(mode) {
        const L = X.login || {};

        return '<div class="lg" style="' + esc(styleOf(vars(mode))) + '"><div class="lg-card"><div class="lg-logo">' + brandHTML(mode) + '</div>'
            + '<div class="lg-h">' + esc(L.heading) + '</div><div class="lg-in">' + esc(L.email) + '</div><div class="lg-in">' + esc(L.password) + '</div>'
            + '<div class="lg-btn">' + esc(L.submit) + '</div></div></div>';
    }

    /* ---------- The page ---------- */

    function $(id) {
        return root.querySelector('#ge-' + id);
    }

    function segMode() {
        return '<button type="button" data-act="mode" data-mode="light" aria-pressed="' + (S.mode === 'light') + '">' + ICON.sun + esc(T.modes.light) + '</button>'
            + '<button type="button" data-act="mode" data-mode="dark" aria-pressed="' + (S.mode === 'dark') + '">' + ICON.moon + esc(T.modes.dark) + '</button>';
    }

    function title() {
        return S.edit.name.trim() || T.theme.untitled;
    }

    function render() {
        const e = S.edit;
        // The separator is Filament's own icon (EditTheme::crumbSeparator()), as on every other page.
        const sep = '<i aria-hidden="true">' + (C.crumbSeparator || '/') + '</i>';
        const crumbs = (C.crumbs || []).map((c) => '<a href="' + esc(c.url) + '" data-act="back">' + esc(c.label) + '</a>' + sep).join('');

        root.innerHTML =
            '<nav class="crumbs" aria-label="Breadcrumb">' + crumbs + '<span id="ge-crumb">' + esc(title()) + '</span></nav>'
            + '<div class="ph"><div><div class="ttl"><h1 id="ge-title">' + esc(title()) + '</h1><span id="ge-state"></span></div><p class="ed-msg" id="ge-msg" hidden></p></div>'
            + '<div class="acts">'
            + (C.canDelete ? '<button type="button" class="btn btn-d" id="ge-delete" data-act="delete">' + esc(T.actions.delete) + '</button>' : '')
            + '<button type="button" class="btn btn-s" id="ge-draft" data-act="draft">' + esc(T.actions.draft) + '</button>'
            + '<button type="button" class="btn btn-p" id="ge-publish" data-act="publish">' + esc(T.actions.publish) + '</button>'
            + '</div></div>'
            + '<div class="ed">'
            + '<div class="ed-form">'
            + '<section class="card"><div class="card-h"><div><h2>' + esc(T.theme.title) + '</h2><p>' + esc(T.theme.description) + '</p></div></div><div class="card-b">'
            + '<div class="field"><label for="ge-name">' + esc(T.theme.name) + '</label><input class="ctl" id="ge-name" value="' + esc(e.name) + '" maxlength="40" autocomplete="off"></div>'
            + '<div class="swrow"><div><b id="ge-lbl-ap">' + esc(T.theme.appearance) + '</b><small>' + esc(T.theme.appearance_hint) + '</small></div>'
            + '<button type="button" class="switch" role="switch" id="ge-sw-ap" data-act="appearance" aria-labelledby="ge-lbl-ap" aria-checked="' + !!e.in_appearance + '"></button></div>'
            + '<div id="ge-panels">' + panelsField() + '</div>'
            + '</div></section>'
            + '<section class="card"><div class="card-h"><div><h2>' + esc(T.colours.title) + '</h2><p>' + esc(T.colours.description) + '</p></div>'
            + '<div class="seg sm" role="group" aria-label="' + esc(T.colours.mode_label) + '">' + segMode() + '</div></div><div class="card-b" id="ge-colours"></div></section>'
            + '<section class="card"><div class="card-h"><div><h2>' + esc(T.shape.title) + '</h2><p>' + esc(T.shape.description) + '</p></div></div><div class="card-b" id="ge-shape"></div></section>'
            + '<section class="card"><div class="card-h"><div><h2>' + esc(T.background.title) + '</h2><p>' + esc(T.background.description) + '</p></div>'
            + '<div class="seg sm" id="ge-bg-seg" role="group" aria-label="' + esc(T.background.mode_label) + '">' + segMode() + '</div></div><div class="card-b" id="ge-bg"></div></section>'
            + '<section class="card"><div class="card-h"><div><h2>' + esc(T.logos.title) + '</h2><p>' + esc(T.logos.description) + '</p></div></div><div class="card-b" id="ge-logos"></div></section>'
            + '</div>'
            + '<div class="ed-prev"><div class="card">'
            + '<div class="prev-body" id="ge-preview"></div>'
            + '<div class="prev-login" id="ge-preview-login" hidden></div>'
            + '<p class="prev-cap">' + esc(T.preview.caption) + '</p>'
            + '</div></div>'
            + '</div>';

        renderColours();
        renderShape();
        renderBg();
        renderLogos();
        updatePreview();
        updateChecks();
        updateState();
        analyseBg();
    }

    function panelsField() {
        const chosen = S.edit.panels || [];

        return '<div class="field"><span class="flabel" id="ge-lbl-panels">' + esc(T.theme.panels) + '</span><div class="chk-list" role="group" aria-labelledby="ge-lbl-panels">'
            + C.panels.map((p) => {
                const on = chosen.indexOf(p.key) !== -1;
                const mine = p.theme === C.key;
                const now = on
                    ? (mine ? T.theme.now_this : tr(T.theme.now_other, { theme: p.themeName }))
                    : (mine ? T.theme.back : tr(T.theme.opens, { theme: p.themeName }));

                return '<label class="chk"><input type="checkbox" id="ge-pn-' + esc(p.key) + '" data-panel="' + esc(p.key) + '"' + (on ? ' checked' : '') + '>'
                    + '<span><b>' + esc(p.name) + '</b><small>' + esc(p.path) + '</small></span><span class="now">' + esc(now) + '</span></label>';
            }).join('')
            + '</div><small class="hint">' + esc(T.theme.panels_hint) + '</small></div>';
    }

    function colourField(k, hint, extra) {
        const v = S.edit[S.mode][k];
        const label = T.colours.labels[k];

        return '<div class="field" id="ge-f-' + k + '"><div class="fl-row"><label for="ge-hex-' + k + '">' + esc(label) + '</label><span class="cchip" id="ge-chip-' + k + '"></span></div>'
            + '<div class="cf"><span class="swatch" id="ge-sw-' + k + '" style="--c:' + esc(v) + '"><input type="color" id="ge-pick-' + k + '" data-color="' + k + '" value="' + esc(v) + '" aria-label="' + esc(tr(T.colours.pick, { label: label.toLowerCase() })) + '"></span>'
            + '<input class="ctl mono" id="ge-hex-' + k + '" data-hex="' + k + '" value="' + esc(v) + '" maxlength="7" spellcheck="false" autocomplete="off">' + (extra || '') + '</div>'
            + '<small class="hint" id="ge-hint-' + k + '" data-hint="' + esc(hint) + '">' + esc(hint) + '</small></div>';
    }

    /* What the active item looks like when it follows the bar (the bar-item of vars()). */
    function autoActive(bar) {
        return lum(bar) > 0.35 ? WHITE : mix(bar, WHITE, 0.1);
    }

    /* The active item: a colour, or empty for automatic. */
    function activeField(hint) {
        const v = S.edit[S.mode].active || null;
        const shown = v || autoActive(S.edit[S.mode].bar);
        const label = T.colours.labels.active;

        return '<div class="field" id="ge-f-active"><div class="fl-row"><label for="ge-hex-active">' + esc(label) + '</label><span class="cchip" id="ge-chip-active"></span></div>'
            + '<div class="cf"><span class="swatch" id="ge-sw-active" style="--c:' + esc(shown) + '"><input type="color" id="ge-pick-active" data-color="active" value="' + esc(shown) + '" aria-label="' + esc(tr(T.colours.pick, { label: label.toLowerCase() })) + '"></span>'
            + '<input class="ctl mono" id="ge-hex-active" data-hex="active" value="' + esc(v || '') + '" placeholder="' + esc(T.colours.auto) + '" maxlength="7" spellcheck="false" autocomplete="off">'
            + '<button type="button" class="btn btn-s same" id="ge-active-auto" data-act="active-auto"' + (v ? '' : ' hidden') + '>' + esc(T.colours.auto) + '</button></div>'
            + '<small class="hint" id="ge-hint-active" data-hint="' + esc(hint) + '">' + esc(hint) + '</small></div>';
    }

    function renderColours() {
        const c = S.edit[S.mode];
        const H = T.colours.hints;
        let html = '';

        if (S.mode === 'dark') {
            html += '<div class="derive"><div><b>' + esc(T.colours.derive_title) + '</b><small>' + esc(T.colours.derive_hint) + '</small></div>'
                + '<button type="button" class="btn btn-s sm" data-act="derive">' + ICON.wand + esc(T.colours.derive) + '</button></div>';
        }

        html += colourField('primary', H.primary);
        html += colourField('secondary', H.secondary);
        html += colourField('bar', H.bar);
        html += activeField(H.active);
        html += colourField('page', S.edit.background ? H.page_image : H.page);

        const img = !!S.edit.background;
        const raised = c.cards === 'raised' || img;

        html += '<div class="field"><span class="flabel" id="ge-lbl-cards">' + esc(T.colours.cards) + '</span><div class="tg" role="group" aria-labelledby="ge-lbl-cards">'
            + '<button type="button" data-act="cards" data-cards="raised" aria-pressed="' + raised + '"><i></i>' + esc(T.colours.raised) + '</button>'
            + '<button type="button" data-act="cards" data-cards="flat" aria-pressed="' + !raised + '"' + (img ? ' disabled' : '') + '><i></i>' + esc(T.colours.flat) + '</button></div>'
            + '<small class="hint">' + esc(img ? T.colours.cards_image : T.colours.cards_hint) + '</small></div>';

        $('colours').innerHTML = html;
    }

    /* The corners: the same in both modes, so outside the colours. */
    function renderShape() {
        const square = S.edit.corners === 'square';

        $('shape').innerHTML = '<div class="field"><span class="flabel" id="ge-lbl-corners">' + esc(T.shape.corners) + '</span><div class="tg" role="group" aria-labelledby="ge-lbl-corners">'
            + '<button type="button" data-act="corners" data-corners="rounded" aria-pressed="' + !square + '"><i></i>' + esc(T.shape.rounded) + '</button>'
            + '<button type="button" data-act="corners" data-corners="square" aria-pressed="' + square + '"><i></i>' + esc(T.shape.square) + '</button></div>'
            + '<small class="hint">' + esc(T.shape.hint) + '</small></div>';
    }

    function renderBg() {
        const el = $('bg');
        const b = S.edit.background;
        const B = T.background;

        $('bg-seg').hidden = !b;

        const fileIn = '<input class="vh" type="file" accept="image/jpeg,image/png,image/webp" data-bg="1">';

        if (!b) {
            el.innerHTML = '<div class="bgempty"><div><b>' + esc(B.empty_title) + '</b><small>' + esc(B.empty_hint) + '</small></div><div class="acts2">'
                + '<button type="button" class="btn btn-s sm" id="ge-sample" data-act="bg-sample">' + esc(B.sample) + '</button>'
                + '<label class="btn btn-p sm upl">' + esc(B.choose) + fileIn + '</label></div></div>'
                + '<small class="hint">' + esc(C.canProcess ? B.hint : B.hint_plain) + '</small>';

            return;
        }

        const pct = Math.round(b.veil[S.mode] * 100);
        const where = b.where === 'all' ? 'all' : 'home';

        el.innerHTML =
            '<div class="ltile"><div class="bgprev" style="background-image:url(' + esc(cssUrl(b.url)) + ')"></div>'
            + '<div class="lmeta"><div><b>' + esc(S.uploading.background ? B.uploading : b.name) + '</b><small>' + esc(B.types) + '</small></div><div class="lact">'
            + '<button type="button" class="lbtn m" data-act="bg-remove">' + esc(B.remove) + '</button>'
            + '<label class="lbtn upl">' + esc(B.replace) + fileIn + '</label></div></div></div>'
            + '<div class="field" id="ge-f-veil"><div class="fl-row"><label for="ge-veil">' + esc(tr(B.veil, { mode: T.mode_names[S.mode] })) + '</label><span class="cchip" id="ge-chip-veil"></span></div>'
            + '<div class="rng"><input type="range" id="ge-veil" data-veil="1" min="0" max="90" step="5" value="' + pct + '"><output id="ge-veil-out" for="ge-veil">' + pct + '%</output></div>'
            + '<small class="hint" id="ge-hint-veil" data-hint="' + esc(B.veil_hint) + '">' + esc(B.veil_hint) + '</small></div>'
            + (S.mode === 'dark' ? darkBgHTML(b) : '')
            + '<div class="field"><span class="flabel" id="ge-lbl-where">' + esc(B.where) + '</span><div class="tg" role="group" aria-labelledby="ge-lbl-where">'
            + '<button type="button" id="ge-where-home" data-act="bg-where" data-where="home" aria-pressed="' + (where === 'home') + '"><i></i>' + esc(tr(B.home, { home: C.homeName })) + '</button>'
            + '<button type="button" id="ge-where-all" data-act="bg-where" data-where="all" aria-pressed="' + (where === 'all') + '"><i></i>' + esc(B.all) + '</button></div>'
            + '<small class="hint">' + esc(where === 'home' ? B.where_home : B.where_all) + '</small></div>'
            + '<div class="swrow"><div><b id="ge-lbl-login">' + esc(B.login) + '</b><small>' + esc(B.login_hint) + '</small></div>'
            + '<button type="button" class="switch" role="switch" data-act="bg-login" aria-labelledby="ge-lbl-login" aria-checked="' + !!b.login + '"></button></div>';
    }

    /* The image a mode shows: dark mode's own, when it has one, otherwise the shared one. */
    function bgImage(mode) {
        const b = S.edit.background;

        if (!b) {
            return null;
        }

        return mode === 'dark' && b.dark && b.dark.url ? b.dark : b;
    }

    /*
     * Dark mode can have an image of its own: a light pattern under the dark
     * veil shows through as grey, with its lines too strong.
     */
    function darkBgHTML(b) {
        const B = T.background;
        const d = b.dark && b.dark.url ? b.dark : null;
        const fileIn = '<input class="vh" type="file" accept="image/jpeg,image/png,image/webp" data-bg="dark">';
        const name = d ? (S.uploading.bgdark ? B.uploading : d.name) : B.dark_same;

        return '<div class="field" id="ge-f-bgdark"><span class="flabel">' + esc(B.dark_title) + '</span>'
            + '<div class="ltile"><div class="bgprev" style="background-image:url(' + esc(cssUrl((d || b).url)) + ')"></div>'
            + '<div class="lmeta"><div><b>' + esc(name) + '</b><small>' + esc(B.types) + '</small></div><div class="lact">'
            + (d ? '<button type="button" class="lbtn m" data-act="bg-dark-remove">' + esc(B.dark_remove) + '</button>' : '')
            + '<label class="lbtn upl">' + esc(d ? B.replace : B.dark_choose) + fileIn + '</label></div></div></div>'
            + '<small class="hint">' + esc(d ? B.dark_own_hint : B.dark_same_hint) + '</small></div>';
    }

    /*
     * Each image shrunk to 48px wide, so the checks can measure the text over
     * image + veil, by URL. A stored image brings its sample from the server;
     * a new one is drawn on a canvas here.
     */
    let BG = {};

    function pixelsOfSample(hex) {
        const px = [];

        for (let i = 0; i + 6 <= hex.length; i += 6) {
            px.push(hex2rgb(hex.slice(i, i + 6)));
        }

        return px;
    }

    function analyseBg() {
        const b = S.edit.background;

        if (b) {
            [b, b.dark].forEach((img) => img && img.url && analyseImage(img));
        }
    }

    function analyseImage(b) {
        if (BG[b.url] !== undefined) {
            return;
        }

        if (typeof b.sample === 'string' && b.sample.length >= 6) {
            BG[b.url] = pixelsOfSample(b.sample);
            updateChecks();

            return;
        }

        const url = b.url;
        BG[url] = null;
        const im = new Image();

        im.onload = () => {
            try {
                const w = 48;
                const h = Math.max(1, Math.round(48 * im.naturalHeight / im.naturalWidth));
                const cv = document.createElement('canvas');
                cv.width = w;
                cv.height = h;
                const cx = cv.getContext('2d');
                cx.drawImage(im, 0, 0, w, h);
                const d = cx.getImageData(0, 0, w, h).data;
                const px = [];

                for (let i = 0; i < d.length; i += 4) {
                    px.push([d[i], d[i + 1], d[i + 2]]);
                }

                BG[url] = px;
            } catch (e) {
                // An image from another site cannot be read: the server checks it when publishing.
                BG[url] = null;
            }

            updateChecks();
        };

        im.src = url;
    }

    /* The contrast the darkest-reading 10% of the image gives the text, once the veil is on top. */
    function overImage(text, page, a, mode) {
        const img = bgImage(mode);
        const px = img ? BG[img.url] : null;

        if (!px || !px.length) {
            return null;
        }

        const P = hex2rgb(page);
        const lt = lum(text);
        const rs = px.map((p) => ratioOfLum(lumRgb([p[0] * (1 - a) + P[0] * a, p[1] * (1 - a) + P[1] * a, p[2] * (1 - a) + P[2] * a]), lt)).sort((x, y) => x - y);

        return rs[Math.floor(rs.length * 0.1)];
    }

    function bgChanged() {
        renderBg();
        renderColours();
        analyseBg();
        updatePreview();
        updateChecks();
        dirty();
    }

    function renderLogos() {
        const e = S.edit;
        const L = T.logos;
        const tiles = [
            ['light', L.light, e.light.bar === WHITE || lum(e.light.bar) <= 0.35 ? '#f4f4f5' : e.light.bar],
            ['dark', L.dark, lum(e.light.bar) <= 0.35 ? e.light.bar : e.dark.bar],
        ];

        $('logos').innerHTML = '<div class="logos">' + tiles.map(([kind, label, bg]) => {
            const own = e.logos[kind];
            const src = logoFor(kind);
            const name = own ? (S.uploading[kind] ? T.background.uploading : own.name) : L.original;

            return '<div class="ltile"><div class="lprev" style="--b:' + esc(bg) + ';--t:' + esc(ink(bg)) + '">'
                + (src ? '<img src="' + esc(src) + '" alt="' + esc(L.alt) + '">' : '<span class="lfake"><i>' + esc(initials(C.brand.name)) + '</i>' + esc(C.brand.name) + '</span>') + '</div>'
                + '<div class="lmeta"><div><b>' + esc(label) + '</b><small>' + esc(name) + '</small></div><div class="lact">'
                + (own ? '<button type="button" class="lbtn m" data-act="logo-reset" data-kind="' + kind + '">' + esc(L.remove) + '</button>' : '')
                + '<label class="lbtn upl">' + esc(L.replace) + '<input class="vh" type="file" accept="image/png,image/svg+xml,image/jpeg,image/webp,.svg" data-logo="' + kind + '"></label>'
                + '</div></div></div>';
        }).join('') + '</div>';
    }

    function updatePreview() {
        const box = $('preview');

        if (!box) {
            return;
        }

        box.innerHTML = shell(S.mode);

        const lg = $('preview-login');
        const b = S.edit.background;
        const on = !!(b && b.login);

        lg.hidden = !on;
        lg.innerHTML = on ? '<span>' + esc(T.preview.login) + '</span>' + loginHTML(S.mode) : '';
    }

    /* ---------- Checks, as ThemeChecks::mode() ---------- */

    function checks(mode) {
        const v = S.edit[mode];
        const K = T.checks;
        const light = mode === 'light';
        const text = light ? INK : '#fafafa';
        const muted = light ? '#71717a' : '#a1a1aa';
        const out = {};

        const pi = best(v.primary);
        const pr = ratio(pi, v.primary);
        const letters = pi === WHITE ? K.letters_white : K.letters_dark;
        out.primary = pr < MIN
            ? { s: 'bad', chip: letters + ' · ' + fmt(pr), msg: tr(K.primary_bad, { ratio: fmt(pr), tone: pi === WHITE ? K.tone_dark : K.tone_light }) }
            : { s: 'ok', chip: letters + ' · ' + fmt(pr) };

        const sr = Math.min(ratio(v.secondary, v.page), ratio(v.secondary, card(v, mode)));
        out.secondary = sr < MIN
            ? { s: 'bad', chip: K.secondary_chip + ' · ' + fmt(sr), msg: tr(K.secondary_bad, { ratio: fmt(sr), tone: light ? K.tone_dark : K.tone_light }) }
            : { s: 'ok', chip: K.secondary_chip + ' · ' + fmt(sr) };

        const bi = ink(v.bar);
        const br = ratio(bi, v.bar);
        // The bar is also the frame around the page, as ThemeChecks::mode().
        out.bar = br < MIN
            ? { s: 'bad', chip: K.bar_chip + ' · ' + fmt(br), msg: tr(K.bar_bad, { ratio: fmt(br) }) }
            : ratio(v.bar, v.page) < 1.04
                ? { s: 'warn', chip: K.frame_chip, msg: K.frame_warn }
                : { s: 'ok', chip: (lum(bi) > 0.5 ? K.letters_light : K.letters_dark) + ' · ' + fmt(br) };

        // The active item, when it has a colour of its own, as ThemeChecks::mode().
        if (v.active) {
            const ai = ink(v.active);
            const ar = ratio(ai, v.active);
            const letters = (lum(ai) > 0.5 ? K.letters_light : K.letters_dark) + ' · ' + fmt(ar);

            out.active = ar < MIN
                ? { s: 'bad', chip: K.bar_chip + ' · ' + fmt(ar), msg: tr(K.active_bad, { ratio: fmt(ar) }) }
                : ratio(v.active, v.bar) < 1.15
                    ? { s: 'warn', chip: letters, msg: K.active_warn }
                    : { s: 'ok', chip: letters };
        } else {
            out.active = { s: 'none' };
        }

        const tr1 = ratio(text, v.page);
        const mr = ratio(muted, v.page);

        if (tr1 < MIN) {
            out.page = { s: 'bad', chip: K.page_chip + ' · ' + fmt(tr1), msg: tr(light ? K.page_bad_light : K.page_bad_dark, { ratio: fmt(tr1) }) };
        } else if (mr < MIN) {
            out.page = { s: 'warn', chip: K.page_chip + ' · ' + fmt(tr1), msg: tr(K.page_warn, { ratio: fmt(mr) }) };
        } else {
            out.page = { s: 'ok', chip: K.page_chip + ' · ' + fmt(tr1) };
        }

        const ir = S.edit.background ? overImage(text, v.page, S.edit.background.veil[mode], mode) : null;
        out.veil = ir === null
            ? { s: 'none' }
            : ir < MIN
                ? { s: 'bad', chip: K.veil_chip + ' · ' + fmt(ir), msg: tr(K.veil_bad, { ratio: fmt(ir) }) }
                : { s: 'ok', chip: K.veil_chip + ' · ' + fmt(ir) };

        FIELDS.forEach((k) => {
            if (S.invalid[mode + '.' + k]) {
                out[k] = { s: 'bad', chip: K.invalid_chip, msg: K.invalid };
            }
        });

        return out;
    }

    function badCount(c) {
        return Object.keys(c).filter((k) => c[k].s === 'bad').length;
    }

    function updateChecks() {
        if (!$('colours')) {
            return;
        }

        const c = checks(S.mode);

        FIELDS.concat(['veil']).forEach((k) => {
            const chip = $('chip-' + k);
            const hint = $('hint-' + k);
            const f = $('f-' + k);

            if (!chip) {
                return;
            }

            const r = c[k];
            chip.className = 'cchip' + (r.s === 'bad' ? ' bad' : r.s === 'warn' ? ' warn' : '');
            chip.innerHTML = r.s === 'none' ? '' : '<i></i>' + esc(r.chip);
            f.classList.toggle('bad', r.s === 'bad');
            hint.className = r.s === 'bad' ? 'ferr' : r.s === 'warn' ? 'fwarn' : 'hint';
            hint.textContent = r.msg || hint.getAttribute('data-hint');
        });

        const otherMode = S.mode === 'light' ? 'dark' : 'light';
        const here = badCount(c);
        const other = badCount(checks(otherMode));
        const msg = $('msg');

        S.bad = here + other;

        if (other > 0) {
            msg.hidden = false;
            msg.innerHTML = esc(choice(T.other_mode, other, { mode: T.mode_names[otherMode] })) + ' <button type="button" data-act="mode" data-mode="' + otherMode + '">' + esc(T.view) + '</button>';
        } else if (here > 0) {
            msg.hidden = false;
            msg.textContent = T.fix;
        } else {
            msg.hidden = true;
        }

        updateButtons();
    }

    function updateButtons() {
        const waiting = S.busy || S.uploading.background || S.uploading.bgdark || S.uploading.light || S.uploading.dark;
        const pub = $('publish');
        const draft = $('draft');

        if (pub) {
            pub.disabled = waiting || S.bad > 0;
        }

        if (draft) {
            draft.disabled = waiting;
        }
    }

    function updateState() {
        const el = $('state');

        if (!el) {
            return;
        }

        const st = T.state;
        el.innerHTML = S.dirty ? '<span class="pill warn"><i></i>' + esc(st.changed) + '</span>'
            : S.status === 'draft' ? '<span class="pill warn"><i></i>' + esc(st.draft) + '</span>'
                : S.hasDraft ? '<span class="pill warn"><i></i>' + esc(st.pending) + '</span>'
                    : '<span class="pill ok"><i></i>' + esc(st.published) + '</span>';
    }

    function dirty() {
        S.dirty = true;
        updateState();
    }

    function syncSegs() {
        root.querySelectorAll('.seg [data-act="mode"]').forEach((b) => b.setAttribute('aria-pressed', String(b.getAttribute('data-mode') === S.mode)));
    }

    function setColour(k, val, from) {
        S.edit[S.mode][k] = val;
        delete S.invalid[S.mode + '.' + k];

        // The active item may be empty (automatic): it then shows what the bar gives it.
        const shown = k === 'active' && !val ? autoActive(S.edit[S.mode].bar) : val;
        const sw = $('sw-' + k);
        const pick = $('pick-' + k);
        const hex = $('hex-' + k);

        if (sw) sw.style.setProperty('--c', shown);
        if (pick && from !== 'pick') pick.value = shown;
        if (hex && from !== 'hex') hex.value = val || '';

        if (k === 'active' && $('active-auto')) {
            $('active-auto').hidden = !val;
        }

        if (k === 'bar' && !S.edit[S.mode].active && $('sw-active')) {
            $('sw-active').style.setProperty('--c', autoActive(val));
            $('pick-active').value = autoActive(val);
        }

        dirty();
        updatePreview();
        updateChecks();

        if (k === 'bar') {
            renderLogos();
        }
    }

    /* As ThemeValues::deriveActive(): the dark step of a chosen active item. */
    function deriveActive(l) {
        if (!l.active) {
            return null;
        }

        const a = toHsl(l.active);

        return fromHsl(a[0], Math.min(a[1], 0.45), lum(l.active) > lum(l.bar) ? 0.26 : 0.08);
    }

    /* As ThemeValues::deriveDark(). */
    function deriveDark(l) {
        const p = toHsl(l.primary);
        const s = toHsl(l.secondary);
        const pg = toHsl(l.page);
        const b = toHsl(l.bar);
        const bar = lum(l.bar) > 0.35 ? fromHsl(b[0], Math.min(b[1], 0.35), 0.045) : fromHsl(b[0], Math.min(b[1], 0.45), 0.14);
        const page = l.page.toLowerCase() === WHITE ? fromHsl(b[0], Math.min(b[1], 0.2), 0.07) : fromHsl(pg[0], Math.min(pg[1], 0.3), 0.075);

        return {
            primary: fromHsl(p[0], Math.min(p[1], 0.7), 0.72),
            secondary: fromHsl(s[0], Math.min(s[1], 0.7), 0.7),
            bar,
            page,
            active: deriveActive(l),
            cards: l.cards,
        };
    }

    /* ---------- Saving ---------- */

    function payload() {
        const e = S.edit;
        const b = e.background;
        const logo = (l) => (l ? { source: l.source || 'stored', path: l.path || null, name: l.name } : null);

        return {
            name: e.name,
            corners: e.corners === 'square' ? 'square' : 'rounded',
            in_appearance: !!e.in_appearance,
            light: e.light,
            dark: e.dark,
            panels: e.panels || [],
            background: b ? {
                source: b.source || 'stored', path: b.path || null, where: b.where, login: !!b.login, veil: b.veil,
                dark: b.dark ? { source: b.dark.source || 'stored', path: b.dark.path || null } : null,
            } : null,
            logos: { light: logo(e.logos.light), dark: logo(e.logos.dark) },
        };
    }

    function save(publish) {
        if (S.busy || S.uploading.background || S.uploading.bgdark || S.uploading.light || S.uploading.dark) {
            return;
        }

        if (!S.edit.name.trim()) {
            notify(T.saved.name, 'danger');
            $('name').focus();

            return;
        }

        S.busy = true;
        updateButtons();

        wire.call(publish ? 'publish' : 'saveDraft', payload()).then((res) => {
            S.busy = false;

            if (res && res.ok) {
                const mode = S.mode;
                S.status = res.status;
                S.hasDraft = res.hasDraft;
                S.edit = clone(res.state);
                S.invalid = {};
                S.dirty = false;
                S.mode = mode;
                BG = {};
                render();
            }

            updateButtons();
        }).catch(() => {
            S.busy = false;
            updateButtons();
        });
    }

    function upload(field, file, kind, onFail) {
        S.uploading[kind] = true;
        updateButtons();

        wire.upload(field, file, () => {
            S.uploading[kind] = false;
            kind === 'background' || kind === 'bgdark' ? renderBg() : renderLogos();
            updateButtons();
        }, () => {
            S.uploading[kind] = false;
            notify(T.background.upload_failed, 'danger');
            onFail();
            updateButtons();
        });
    }

    function go(url) {
        S.leaving = true;
        window.location.href = url;
    }

    /* ---------- Events ---------- */

    function onClick(ev) {
        const a = ev.target.closest('[data-act]');

        if (!a || !root.contains(a)) {
            return;
        }

        const act = a.getAttribute('data-act');
        const e = S.edit;

        switch (act) {
            case 'back':
                if (S.dirty) {
                    ev.preventDefault();
                    wire.mountAction('leave', { url: a.getAttribute('href') });
                }

                break;
            case 'mode':
                S.mode = a.getAttribute('data-mode');
                renderColours();
                renderBg();
                syncSegs();
                updatePreview();
                updateChecks();
                break;
            case 'appearance':
                e.in_appearance = !e.in_appearance;
                a.setAttribute('aria-checked', String(e.in_appearance));
                dirty();
                break;
            case 'cards':
                e[S.mode].cards = a.getAttribute('data-cards');
                renderColours();
                updateChecks();
                updatePreview();
                dirty();
                break;
            case 'corners':
                e.corners = a.getAttribute('data-corners') === 'square' ? 'square' : 'rounded';
                renderShape();
                updatePreview();
                dirty();
                break;
            case 'active-auto':
                setColour('active', null);
                $('hex-active').focus();
                break;
            case 'derive':
                e.dark = deriveDark(e.light);
                Object.keys(S.invalid).forEach((k) => {
                    if (k.indexOf('dark.') === 0) delete S.invalid[k];
                });
                renderColours();
                updatePreview();
                updateChecks();
                renderLogos();
                dirty();
                notify(T.colours.derived);
                break;
            case 'bg-sample':
                e.background = { source: 'sample', url: C.sampleUrl, name: T.background.sample_name, where: 'home', login: true, veil: { light: 0.6, dark: 0.7 }, sample: null, dark: null };
                bgChanged();
                $('veil').focus();
                break;
            case 'bg-remove':
                e.background = null;
                bgChanged();
                $('sample').focus();
                notify(T.background.removed);
                break;
            case 'bg-dark-remove':
                e.background.dark = null;
                bgChanged();
                notify(T.background.dark_removed);
                break;
            case 'bg-where':
                e.background.where = a.getAttribute('data-where');
                renderBg();
                updateChecks();
                dirty();
                $('where-' + e.background.where).focus();
                break;
            case 'bg-login':
                e.background.login = !e.background.login;
                a.setAttribute('aria-checked', String(e.background.login));
                updatePreview();
                dirty();
                break;
            case 'logo-reset':
                e.logos[a.getAttribute('data-kind')] = null;
                renderLogos();
                updatePreview();
                dirty();
                break;
            case 'draft':
                save(false);
                break;
            case 'publish':
                save(true);
                break;
            case 'delete':
                wire.mountAction('delete');
                break;
        }
    }

    function normHex(v) {
        v = v.trim().toLowerCase();

        if (v && v[0] !== '#') {
            v = '#' + v;
        }

        return v;
    }

    function onInput(ev) {
        const el = ev.target;

        if (el.id === 'ge-name') {
            S.edit.name = el.value;
            $('title').textContent = title();
            $('crumb').textContent = title();
            dirty();

            return;
        }

        if (el.hasAttribute('data-color')) {
            setColour(el.getAttribute('data-color'), el.value.toLowerCase(), 'pick');

            return;
        }

        if (el.hasAttribute('data-veil')) {
            S.edit.background.veil[S.mode] = +el.value / 100;
            $('veil-out').textContent = el.value + '%';
            updatePreview();
            updateChecks();
            dirty();

            return;
        }

        if (el.hasAttribute('data-hex')) {
            const k = el.getAttribute('data-hex');
            const v = normHex(el.value);

            if (k === 'active' && v === '') {
                setColour('active', null, 'hex');

                return;
            }

            if (/^#[0-9a-f]{6}$/.test(v)) {
                setColour(k, v, 'hex');
            } else {
                S.invalid[S.mode + '.' + k] = true;
                updateChecks();
            }
        }
    }

    function onChange(ev) {
        const el = ev.target;

        if (el.hasAttribute('data-panel')) {
            const pk = el.getAttribute('data-panel');
            const list = S.edit.panels || (S.edit.panels = []);
            const i = list.indexOf(pk);

            if (el.checked && i === -1) list.push(pk);
            if (!el.checked && i !== -1) list.splice(i, 1);

            $('panels').innerHTML = panelsField();
            $('pn-' + pk).focus();
            dirty();

            return;
        }

        if (el.hasAttribute('data-bg')) {
            const file = el.files && el.files[0];

            if (!file) {
                return;
            }

            if (!BACKGROUND_TYPES.test(file.type)) {
                notify(T.background.bad_type, 'danger');

                return;
            }

            if (file.size > C.limits.background) {
                notify(T.background.too_big, 'danger');

                return;
            }

            // The image of dark mode only: the light one and its settings stay.
            if (el.getAttribute('data-bg') === 'dark' && S.edit.background) {
                const prevDark = S.edit.background.dark || null;
                S.edit.background.dark = { source: 'upload', url: URL.createObjectURL(file), name: file.name, sample: null };
                bgChanged();
                upload('backgroundDarkUpload', file, 'bgdark', () => {
                    S.edit.background.dark = prevDark;
                    bgChanged();
                });

                return;
            }

            const prev = S.edit.background;
            S.edit.background = {
                source: 'upload',
                url: URL.createObjectURL(file),
                name: file.name,
                where: prev ? prev.where : 'home',
                login: prev ? prev.login : true,
                veil: prev ? clone(prev.veil) : { light: 0.6, dark: 0.7 },
                sample: null,
                // Replacing the light image keeps dark mode's own.
                dark: prev ? prev.dark || null : null,
            };
            bgChanged();
            upload('backgroundUpload', file, 'background', () => {
                S.edit.background = prev;
                bgChanged();
            });

            return;
        }

        if (!el.hasAttribute('data-logo') || !el.files || !el.files[0]) {
            return;
        }

        const kind = el.getAttribute('data-logo');
        const file = el.files[0];
        const svg = /\.svg$/i.test(file.name);

        if (!LOGO_TYPES.test(file.type) && !svg) {
            notify(T.logos.bad_type, 'danger');

            return;
        }

        if (file.size > C.limits.logo) {
            notify(T.logos.too_big, 'danger');

            return;
        }

        const prev = S.edit.logos[kind];
        const reader = new FileReader();

        reader.onload = () => {
            S.edit.logos[kind] = { source: 'upload', url: reader.result, name: file.name };
            renderLogos();
            updatePreview();
            dirty();
            upload(kind === 'light' ? 'logoLightUpload' : 'logoDarkUpload', file, kind, () => {
                S.edit.logos[kind] = prev;
                renderLogos();
                updatePreview();
            });
        };

        reader.readAsDataURL(file);
    }

    /* Leaving with changes: the page's "Leave without saving?" first. */
    function onNavigate(ev) {
        if (!S.dirty || S.leaving) {
            return;
        }

        const url = ev.detail && ev.detail.url ? String(ev.detail.url) : null;

        if (url) {
            ev.preventDefault();
            wire.mountAction('leave', { url });
        }
    }

    function onBeforeUnload(ev) {
        if (S.dirty && !S.leaving) {
            ev.preventDefault();
            ev.returnValue = '';
        }
    }

    /* The page asks to leave: after "Leave without saving" or deleting the theme. */
    function onLeave(ev) {
        const url = ev.detail && ev.detail.url;

        if (url) {
            go(url);
        }
    }

    root.addEventListener('click', onClick);
    root.addEventListener('input', onInput);
    root.addEventListener('change', onChange);
    document.addEventListener('livewire:navigate', onNavigate);
    window.addEventListener('beforeunload', onBeforeUnload);
    window.addEventListener('grafite-theme-leave', onLeave);

    render();

    return () => {
        root.removeEventListener('click', onClick);
        root.removeEventListener('input', onInput);
        root.removeEventListener('change', onChange);
        document.removeEventListener('livewire:navigate', onNavigate);
        window.removeEventListener('beforeunload', onBeforeUnload);
        window.removeEventListener('grafite-theme-leave', onLeave);
    };
}
