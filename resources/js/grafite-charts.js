/*
 * Grafite charts for Filament's ChartWidget. Plain JavaScript, no build step.
 *
 * GrafitePlugin::charts() writes window.GrafiteCharts (settings and strings) and
 * links this file in the <head>. When Filament loads its chart component, it
 * registers every plugin listed in window.filamentChartJsGlobalPlugins, so the
 * Chart.js plugin below runs for every ChartWidget of the panel, with nothing to
 * change in the widgets. A widget turns it off with 'plugins' => ['grafite' =>
 * false] in getOptions(), and asks there for what depends on the meaning of its
 * data: 'headline', 'compare', 'insight', 'mark', 'lines', 'emphasis', 'values',
 * 'as', 'scale', 'progress'.
 *
 * What the theme adds sits inside the chart container, which Filament renders
 * with wire:ignore, so Livewire leaves it alone. The period buttons and the
 * chart/table switch go in the section header; a morph hook keeps them there.
 */
(function () {
    'use strict';

    if (window.__grafiteCharts) {
        return;
    }

    window.__grafiteCharts = true;

    var CFG = window.GrafiteCharts || {};
    var STR = CFG.strings || {};
    var REDUCE = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    var FULL = ['line', 'bar', 'doughnut', 'pie', 'polarArea', 'scatter', 'bubble'];
    var PIE = ['doughnut', 'pie'];
    // A polar area is read like a pie (one value per label, its share of the
    // whole): the same list of parts, table, tooltip and keys, on a radial scale.
    var SLICES = PIE.concat('polarArea');
    var POINTS = ['scatter', 'bubble'];
    var FALLBACK = {
        pal: ['#2a78d6', '#eb6834', '#1baf7a', '#eda100', '#e87ba4', '#008300', '#6250d6', '#e34948'],
        seq: ['#d6e6f8', '#a6c7ef', '#6aa1e4', '#2a78d6', '#1a4f91']
    };
    var ICON = {
        up: '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 12.5v-9M4.5 7 8 3.5 11.5 7"/></svg>',
        down: '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3.5v9M4.5 9 8 12.5 11.5 9"/></svg>',
        chart: '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 2.5v11h11"/><path d="M5 10l2.5-3 2 1.8L13 4.5"/></svg>',
        table: '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="3" width="11" height="10" rx="1.5"/><path d="M2.5 6.5h11M2.5 9.75h11M6.5 6.5V13"/></svg>',
        info: '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><circle cx="8" cy="8" r="6"/><path d="M8 7.3v3.7M8 5.1v.1"/></svg>',
        empty: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.5 3.5v17h17"/><path d="M7 16.5h12" stroke-dasharray="2 3"/></svg>'
    };

    /* Text ------------------------------------------------------------------ */

    function str(key, map) {
        var s = STR[key] != null ? String(STR[key]) : key;

        if (!map) {
            return s;
        }

        return s.replace(/:([a-z_]+)/g, function (all, name) {
            return Object.prototype.hasOwnProperty.call(map, name) ? String(map[name]) : all;
        });
    }

    // The same text with the values in <strong>, for the sentence under the chart.
    function rich(key, map) {
        var frag = document.createDocumentFragment();
        var s = STR[key] != null ? String(STR[key]) : key;
        var re = /:([a-z_]+)/g;
        var last = 0;
        var m;

        while ((m = re.exec(s))) {
            if (!Object.prototype.hasOwnProperty.call(map, m[1])) {
                continue;
            }

            frag.appendChild(document.createTextNode(s.slice(last, m.index)));
            frag.appendChild(el('strong', '', String(map[m[1]])));
            last = re.lastIndex;
        }

        frag.appendChild(document.createTextNode(s.slice(last)));

        return frag;
    }

    function el(tag, cls, text) {
        var e = document.createElement(tag);

        if (cls) {
            e.className = cls;
        }

        if (text !== undefined && text !== null) {
            e.textContent = text;
        }

        return e;
    }

    /* Numbers --------------------------------------------------------------- */

    var LANG = (document.documentElement.lang || 'en').replace('_', '-');
    var NF = {};

    function nfmt(opts) {
        var k = JSON.stringify(opts);

        if (!NF[k]) {
            try {
                NF[k] = new Intl.NumberFormat(LANG, opts);
            } catch (e) {
                NF[k] = new Intl.NumberFormat('en', opts);
            }
        }

        return NF[k];
    }

    function num(v, d) {
        return nfmt({ maximumFractionDigits: d != null ? d : (Math.abs(v) >= 100 ? 0 : 1) }).format(v);
    }

    function compact(v) {
        return Math.abs(v) >= 10000 ? nfmt({ notation: 'compact', maximumFractionDigits: 1 }).format(v) : num(v);
    }

    function toNum(v) {
        if (v == null || v === '') {
            return null;
        }

        if (typeof v === 'object') {
            return v.y != null ? toNum(v.y) : null;
        }

        var n = typeof v === 'number' ? v : parseFloat(v);

        return isNaN(n) ? null : n;
    }

    function clean(a) {
        return a.filter(function (v) { return v != null; });
    }

    function sum(a) {
        return clean(a).reduce(function (s, x) { return s + x; }, 0);
    }

    function avg(a) {
        var c = clean(a);

        return c.length ? sum(c) / c.length : null;
    }

    function median(a) {
        var s = clean(a).sort(function (x, y) { return x - y; });
        var m = s.length >> 1;

        return s.length ? (s.length % 2 ? s[m] : (s[m - 1] + s[m]) / 2) : null;
    }

    function argmax(a) {
        var k = -1;

        a.forEach(function (v, i) {
            if (v != null && (k < 0 || v > a[k])) {
                k = i;
            }
        });

        return k;
    }

    function argmin(a) {
        var k = -1;

        a.forEach(function (v, i) {
            if (v != null && (k < 0 || v < a[k])) {
                k = i;
            }
        });

        return k;
    }

    function lastIndex(a) {
        for (var i = a.length - 1; i >= 0; i--) {
            if (a[i] != null) {
                return i;
            }
        }

        return -1;
    }

    function aggregate(a, how) {
        switch (how) {
            case 'avg':
                return avg(a);
            case 'last':
                return lastIndex(a) > -1 ? a[lastIndex(a)] : null;
            case 'max':
                return argmax(a) > -1 ? a[argmax(a)] : null;
            case 'min':
                return argmin(a) > -1 ? a[argmin(a)] : null;
            default:
                return sum(a);
        }
    }

    function pctDelta(a, b) {
        return a == null || !b ? null : (a - b) / Math.abs(b) * 100;
    }

    function isFlat(a) {
        var c = clean(a);

        return c.length > 1 && c.every(function (v) { return v === c[0]; });
    }

    function isZero(a) {
        return clean(a).every(function (v) { return v === 0; });
    }

    /* Colours --------------------------------------------------------------- */

    var probe = document.createElement('canvas').getContext('2d');

    function rgb(c) {
        probe.fillStyle = '#000000';
        probe.fillStyle = String(c);

        var s = probe.fillStyle;

        if (s.charAt(0) === '#') {
            var n = parseInt(s.slice(1), 16);

            return [(n >> 16) & 255, (n >> 8) & 255, n & 255, 1];
        }

        var m = s.match(/[\d.]+/g) || [0, 0, 0, 1];

        return [+m[0], +m[1], +m[2], m[3] == null ? 1 : +m[3]];
    }

    function alpha(c, a) {
        var x = rgb(c);

        return 'rgba(' + x[0] + ', ' + x[1] + ', ' + x[2] + ', ' + Math.round(a * x[3] * 1000) / 1000 + ')';
    }

    function mix(a, b, t) {
        var x = rgb(a);
        var y = rgb(b);

        return 'rgb(' + [0, 1, 2].map(function (i) { return Math.round(x[i] + (y[i] - x[i]) * t); }).join(', ') + ')';
    }

    // n steps along the ramp, light to dark, for categories in order.
    function ramp(steps, n) {
        if (n <= 1) {
            return [steps[steps.length - 2] || steps[0]];
        }

        var out = [];

        for (var i = 0; i < n; i++) {
            var p = i / (n - 1) * (steps.length - 1);
            var k = Math.min(steps.length - 2, Math.floor(p));

            out.push(mix(steps[k], steps[k + 1], p - k));
        }

        return out;
    }

    function solid(c) {
        if (Array.isArray(c)) {
            return typeof c[0] === 'string' ? c[0] : null;
        }

        return typeof c === 'string' ? c : null;
    }

    function tokens(st) {
        var cs = getComputedStyle(st.ctn);
        var g = function (n) { return cs.getPropertyValue(n).trim(); };
        var pal = [];
        var seq = [];
        var i;

        for (i = 1; i <= 8; i++) {
            pal.push(g('--g-chart-' + i) || FALLBACK.pal[i - 1]);
        }

        for (i = 1; i <= 5; i++) {
            seq.push(g('--g-chart-seq-' + i) || FALLBACK.seq[i - 1]);
        }

        return {
            pal: pal,
            seq: seq,
            ref: g('--g-chart-ref') || '#a1a1aa',
            card: g('--g-chart-surface') || g('--g-card') || '#ffffff',
            text: g('--g-text') || '#09090b',
            muted: g('--g-muted') || '#71717a',
            cross: g('--g-chart-cross') || '#d4d4d8',
            dark: document.documentElement.classList.contains('dark'),
            font: cs.fontFamily || 'system-ui, sans-serif'
        };
    }

    /* Settings -------------------------------------------------------------- */

    function widgetOptions(chart) {
        var p = (chart.config.options.plugins || {}).grafite;

        return p && typeof p === 'object' ? p : {};
    }

    function settings(chart) {
        var w = widgetOptions(chart);
        var extras = !!CFG.extras;
        var pick = function (key, fallback) { return w[key] !== undefined ? w[key] : fallback; };

        return {
            headline: pick('headline', null),
            unit: pick('unit', ''),
            compare: pick('compare', false),
            better: pick('better', null),
            total: pick('total', null),
            insight: !!pick('insight', extras),
            mark: pick('mark', extras ? 'max' : null),
            lines: [].concat(pick('lines', []) || []),
            emphasis: pick('emphasis', null),
            values: !!pick('values', false),
            as: pick('as', null),
            scale: pick('scale', null),
            progress: pick('progress', null),
            prefix: pick('prefix', ''),
            suffix: pick('suffix', null),
            animate: !!pick('animate', CFG.animate !== false),
            table: !!pick('table', CFG.table !== false),
            palette: !!pick('palette', CFG.palette !== false)
        };
    }

    /* The plugin ------------------------------------------------------------ */

    function stateOf(chart) {
        var st = chart.$grafite;

        return st && !st.off ? st : null;
    }

    var plugin = {
        id: 'grafite',

        beforeInit: function (chart) {
            var canvas = chart.canvas;
            var ctn = canvas && canvas.closest ? canvas.closest('.fi-wi-chart-canvas-ctn') : null;

            if (!ctn) {
                chart.$grafite = { off: true };

                return;
            }

            var st = chart.$grafite = {
                chart: chart,
                ctn: ctn,
                root: ctn.closest('.fi-wi-chart'),
                type: chart.config.type,
                hidden: {},
                view: 'chart',
                sig: null,
                focus: null,
                active: null
            };

            st.lite = FULL.indexOf(st.type) < 0;
            st.pie = SLICES.indexOf(st.type) > -1;
            st.points = POINTS.indexOf(st.type) > -1;
            st.o = settings(chart);
            st.t = tokens(st);
            st.fmt = formatter(st);

            if (st.lite) {
                return;
            }

            build(st);
            configure(st);
            buildTools(st);
            keyNav(st);
        },

        beforeUpdate: function (chart) {
            var st = chart.$grafite;

            if (!st || st.off) {
                return;
            }

            st.t = tokens(st);
            restyle(st);
        },

        afterUpdate: function (chart) {
            var st = stateOf(chart);

            if (!st || st.lite) {
                return;
            }

            var sig = signature(st);

            if (sig !== st.sig) {
                st.sig = sig;
                render(st);

                if (st.pie) {
                    fitAll();
                }
            }
        },

        beforeDatasetsDraw: function (chart) {
            var st = stateOf(chart);

            if (!st || st.lite || st.pie) {
                return;
            }

            crosshair(st);
            drawLines(st, false);
        },

        afterDatasetsDraw: function (chart) {
            var st = stateOf(chart);

            if (!st || st.lite || st.pie) {
                return;
            }

            hatch(st);
            refLabels(st);
            drawLines(st, true);
            barValues(st);
            drawMarks(st);
        },

        afterDraw: function (chart) {
            var st = stateOf(chart);

            if (st && st.type === 'doughnut' && st.centre && chart.chartArea) {
                var a = chart.chartArea;

                st.centre.style.left = (a.left + a.right) / 2 + 'px';
                st.centre.style.top = (a.top + a.bottom) / 2 + 'px';
            }
        },

        afterEvent: function (chart, args) {
            var st = stateOf(chart);

            if (!st || !st.pie || args.replay) {
                return;
            }

            var type = args.event.type;

            if (type !== 'mousemove' && type !== 'mouseout') {
                return;
            }

            var act = type === 'mouseout' ? [] : chart.getActiveElements();

            setActive(st, act.length ? act[0].index : null);
        },

        afterDestroy: function (chart) {
            var st = chart.$grafite;

            if (st && st.tools && st.tools.parentNode) {
                st.tools.parentNode.removeChild(st.tools);
            }

            if (st && st.pie) {
                unwatchFit(st);
            }
        }
    };

    window.filamentChartJsGlobalPlugins = (Array.isArray(window.filamentChartJsGlobalPlugins) ? window.filamentChartJsGlobalPlugins : []).concat([plugin]);

    // The period buttons and the chart/table switch live in the section header,
    // which Livewire morphs on every request: keep them there.
    function hookLivewire() {
        if (hookLivewire.done || !window.Livewire || !window.Livewire.hook) {
            return;
        }

        hookLivewire.done = true;
        window.Livewire.hook('morph.removing', function (o) {
            if (o.el && o.el.classList && o.el.classList.contains('g-chart-tools')) {
                o.skip();
            }
        });
        // A stats overview polls every 5s and the morph puts the description back:
        // with the pointer still on the chart, show the point's value again.
        window.Livewire.hook('morphed', function () {
            if (statOn && document.contains(statOn)) {
                window.requestAnimationFrame(function () { statShow(statOn, { clientX: statX }); });
            } else {
                statOn = null;
            }
        });
    }

    document.addEventListener('livewire:init', hookLivewire);
    hookLivewire();

    /* Layout ---------------------------------------------------------------- */

    function build(st) {
        var ctn = st.ctn;
        var canvas = st.chart.canvas;

        ctn.classList.add('g-chart', 'g-chart-' + st.type);

        st.head = el('div', 'g-chart-head');
        st.chips = el('div', 'g-chart-chips');
        st.chips.setAttribute('role', 'group');
        st.chips.setAttribute('aria-label', str('series'));
        st.body = el('div', 'g-chart-body');
        st.plot = el('div', 'g-chart-plot');
        st.empty = el('div', 'g-chart-empty');
        st.table = el('div', 'g-chart-table');
        st.foot = el('div', 'g-chart-foot');
        st.live = el('div', 'g-chart-live');
        st.live.setAttribute('aria-live', 'polite');

        ctn.insertBefore(st.head, canvas);
        ctn.insertBefore(st.chips, canvas);
        ctn.insertBefore(st.body, canvas);
        st.body.appendChild(st.plot);
        st.plot.appendChild(canvas);
        st.plot.appendChild(st.empty);

        if (st.o.as === 'list' && st.type === 'bar') {
            st.body.appendChild(st.empty);
        }
        st.body.appendChild(st.table);
        ctn.insertBefore(st.foot, st.body.nextSibling);
        ctn.insertBefore(st.live, st.foot.nextSibling);

        if (st.type === 'doughnut') {
            st.centre = el('div', 'g-chart-centre');
            st.plot.appendChild(st.centre);
        }

        if (st.pie) {
            st.list = el('ul', 'g-chart-slices');
            st.body.appendChild(st.list);
            watchFit(st);
        }

        if (st.o.as === 'list' && st.type === 'bar') {
            st.rank = el('ol', 'g-chart-rank');
            st.body.appendChild(st.rank);
            ctn.classList.add('g-chart-as-list');
        }

        canvas.setAttribute('role', 'img');
        canvas.tabIndex = 0;
    }

    /* A doughnut, pie or polar area in a row with a taller card: the card is
     * stretched and leaves empty space under the parts. When that space allows,
     * the figure goes on top, bigger, and the parts under it (g-chart-stack, the
     * size in --g-ring). Every chart is measured at once from the side-by-side
     * layout: two of them in the same row would otherwise grow each other. */
    var RING_MAX = 320;
    var STACK_GAP = 20;
    var fits = [];
    var fitter = null;

    function watchFit(st) {
        if (!st.root || typeof window.ResizeObserver !== 'function') {
            return;
        }

        fitter = fitter || new window.ResizeObserver(fitAll);
        fitter.observe(st.root);
        fits.push(st);
    }

    function unwatchFit(st) {
        fits = fits.filter(function (f) { return f !== st; });

        if (fitter && st.root) {
            fitter.unobserve(st.root);
        }
    }

    function fitAll() {
        fits = fits.filter(function (st) { return document.contains(st.ctn); });

        var open = fits.filter(function (st) { return st.view !== 'table'; });

        open.forEach(function (st) {
            st.ctn.classList.remove('g-chart-stack');
            st.ctn.style.removeProperty('--g-ring');
        });

        open.map(function (st) { return [st, ringFor(st)]; }).forEach(function (pair) {
            if (pair[1] > 0) {
                pair[0].ctn.style.setProperty('--g-ring', pair[1] + 'px');
                pair[0].ctn.classList.add('g-chart-stack');
            }
        });
    }

    function ringFor(st) {
        var ctn = st.ctn;
        var body = st.body;

        if (st.isEmpty || !st.list.children.length) {
            return 0;
        }

        // The narrow layout already has the figure on top.
        if (window.getComputedStyle(body).gridTemplateColumns.split(' ').length < 2) {
            return 0;
        }

        var pad = 0;

        for (var n = ctn.parentElement; n; n = n.parentElement) {
            var cs = window.getComputedStyle(n);

            pad += (parseFloat(cs.paddingBottom) || 0) + (parseFloat(cs.borderBottomWidth) || 0);

            if (n === st.root) {
                break;
            }
        }

        var free = st.root.getBoundingClientRect().bottom - ctn.getBoundingClientRect().bottom - pad;
        var room = body.getBoundingClientRect().height + free - st.list.getBoundingClientRect().height - STACK_GAP;
        var ring = Math.floor(Math.min(body.clientWidth, RING_MAX, room - 1));

        return ring >= st.plot.getBoundingClientRect().height ? ring : 0;
    }

    function configure(st) {
        var o = st.chart.config.options;

        o.plugins = o.plugins || {};
        o.plugins.legend = o.plugins.legend || {};
        o.plugins.legend.display = false;
        o.plugins.tooltip = o.plugins.tooltip || {};
        st.labelCallback = o.plugins.tooltip.callbacks && typeof o.plugins.tooltip.callbacks.label === 'function';
        o.plugins.tooltip.enabled = false;
        o.plugins.tooltip.external = function (context) { tooltip(st, context); };

        // The plot box has a size of its own, so Chart.js may size the canvas
        // before the first draw: the drawing-in is not cut by a later resize.
        o.responsive = true;

        if (st.o.animate && !REDUCE) {
            o.animation = Object.assign({}, typeof o.animation === 'object' ? o.animation : {}, { duration: 700, easing: 'easeOutQuart' });
        } else {
            o.animation = false;
        }

        o.layout = o.layout || {};

        if (st.pie) {
            if (st.type === 'doughnut' && o.cutout == null) {
                o.cutout = '72%';
            }

            if (o.layout.padding == null) {
                o.layout.padding = 6;
            }

            if (st.type === 'polarArea') {
                radial(st, o);
            }

            return;
        }

        if (!o.interaction && !st.points) {
            o.interaction = { mode: 'index', intersect: false };
        }

        if (st.type === 'bar' && !o.indexAxis && labelsDoNotFit(st)) {
            turn(o);
        }

        st.horiz = o.indexAxis === 'y';

        if (o.layout.padding == null) {
            o.layout.padding = { top: 20, right: st.horiz && (st.o.values || st.o.mark) ? 52 : 8 };
        }

        axes(st, o);
    }

    // Chart.js has typed the axes already (x category, y linear): the two swap
    // places, each keeping what it carries (offset, the widget's own options).
    function turn(o) {
        var s = o.scales || {};

        o.indexAxis = 'y';

        if (!s.x || !s.y) {
            return;
        }

        var category = s.x;
        var value = s.y;

        category.axis = 'y';
        value.axis = 'x';
        delete category.position;
        delete value.position;
        s.x = value;
        s.y = category;
    }

    // Vertical bars whose names would not fit under them turn on their side.
    function labelsDoNotFit(st) {
        var labels = st.chart.config.data.labels || [];
        var width = st.plot.clientWidth || st.ctn.clientWidth;

        if (!labels.length || !width) {
            return false;
        }

        probe.font = '12px ' + st.t.font;

        var widest = 0;

        labels.forEach(function (l) {
            widest = Math.max(widest, probe.measureText(Array.isArray(l) ? l.join(' ') : String(l)).width);
        });

        return widest > (width - 56) / labels.length - 10;
    }

    // Chart.js has already merged its scale defaults into the options by the
    // time a plugin sees them. A value equal to the default counts as not set,
    // so the widget's own choices still win.
    function dig(o, path) {
        return path.split('.').reduce(function (a, k) { return a == null ? undefined : a[k]; }, o);
    }

    function unset(chart, axis, path) {
        var v = dig(axis, path);

        if (v === undefined || v === null) {
            return true;
        }

        var C = chart.constructor;
        var sources = [];

        try {
            sources.push(C.registry.getScale(axis.type).defaults);
        } catch (e) {
            // An unknown scale type has no defaults of its own.
        }

        sources.push(C.defaults && C.defaults.scale);

        return sources.some(function (d) { return d && dig(d, path) === v; });
    }

    function set(chart, axis, path, value) {
        if (!unset(chart, axis, path)) {
            return;
        }

        var keys = path.split('.');
        var o = axis;

        keys.slice(0, -1).forEach(function (k) {
            o = o[k] = o[k] && typeof o[k] === 'object' ? o[k] : {};
        });
        o[keys[keys.length - 1]] = value;
    }

    function axes(st, o) {
        var chart = st.chart;
        var s = o.scales = o.scales || {};

        if (st.points) {
            ['x', 'y'].forEach(function (id) {
                var a = s[id] = s[id] || {};

                a.border = Object.assign({}, a.border, { display: false });
                a.grid = a.grid || {};
                a.grid.drawTicks = false;
                set(chart, a, 'ticks.maxTicksLimit', 6);
                set(chart, a, 'ticks.padding', 8);
            });

            st.tickCb = unset(chart, s.y, 'ticks.callback') ? null : s.y.ticks.callback;
            st.tickCbX = unset(chart, s.x, 'ticks.callback') ? null : s.x.ticks.callback;

            return;
        }

        var vId = st.horiz ? 'x' : 'y';
        var cId = st.horiz ? 'y' : 'x';
        var v = s[vId] = s[vId] || {};
        var c = s[cId] = s[cId] || {};

        st.vId = vId;
        st.tickCb = unset(chart, v, 'ticks.callback') ? null : v.ticks.callback;

        if (unset(chart, v, 'min') && unset(chart, v, 'beginAtZero')) {
            v.beginAtZero = true;
        }

        v.border = Object.assign({}, v.border, { display: false });
        v.grid = v.grid || {};
        v.grid.display = true;
        v.grid.drawTicks = false;
        set(chart, v, 'ticks.maxTicksLimit', 6);
        set(chart, v, 'ticks.padding', 8);

        if (!st.tickCb) {
            v.ticks.callback = function (x) { return st.fmt(x, true); };
        }

        c.border = Object.assign({}, c.border, { display: false });
        c.grid = c.grid || {};
        c.grid.display = false;
        c.grid.drawTicks = false;
        set(chart, c, 'ticks.padding', 8);
        set(chart, c, 'ticks.maxRotation', 0);
        set(chart, c, 'ticks.autoSkipPadding', 16);

        if (unset(chart, c, 'ticks.callback')) {
            // Month labels of one same year lose the year: it is said once, in
            // the tooltip and the table, not under every tick.
            c.ticks.callback = function (value) {
                var l = this.getLabelForValue(value);

                return st.sameYear && typeof l === 'string' ? l.replace(/\s\d{4}$/, '') : l;
            };
        }
    }

    // The rings of a polar area stay as faint guides: a few, with the values
    // small at their edge and no white box behind them (it showed in dark mode).
    function radial(st, o) {
        var chart = st.chart;
        var r = (o.scales = o.scales || {}).r = o.scales.r || {};

        r.ticks = r.ticks || {};
        set(chart, r, 'ticks.maxTicksLimit', 4);
        set(chart, r, 'ticks.showLabelBackdrop', false);
        set(chart, r, 'ticks.z', 1);

        if (unset(chart, r, 'ticks.callback')) {
            r.ticks.callback = function (x) { return st.fmt(x, true); };
        }
    }

    /* Formatting ------------------------------------------------------------ */

    function formatter(st) {
        return function (v, short) {
            if (v == null || isNaN(v)) {
                return str('none');
            }

            var cb = st.tickCb;

            if (cb && st.chart.scales && st.chart.scales[st.vId || 'y']) {
                try {
                    var out = cb.call(st.chart.scales[st.vId || 'y'], v, 0, []);

                    if (out != null && out !== '') {
                        return String(out);
                    }
                } catch (e) {
                    // The widget's callback wanted more than a value: use ours.
                }
            }

            var suffix = st.o.suffix != null ? st.o.suffix : (st.percent ? '%' : '');

            return st.o.prefix + (short ? compact(v) : num(v)) + suffix;
        };
    }

    function signed(st, v, percent) {
        if (v == null || isNaN(v)) {
            return '';
        }

        var sign = v >= 0 ? '+' : '−';

        return sign + (percent ? num(Math.abs(v), 1) + '%' : st.fmt(Math.abs(v), true));
    }

    /* Datasets -------------------------------------------------------------- */

    function isStacked(chart) {
        var s = chart.config.options.scales || {};

        return !!((s.x && s.x.stacked) || (s.y && s.y.stacked));
    }

    function dimmed(st, col, i) {
        return function () {
            return st.focus == null || st.focus === i ? col : alpha(col, 0.16);
        };
    }

    function wash(st, col, i) {
        return function (ctx) {
            var a = ctx.chart.chartArea;
            var m = st.focus == null || st.focus === i ? 1 : 0.15;
            var top = (st.t.dark ? 0.26 : 0.18) * m;

            if (!a) {
                return alpha(col, top / 2);
            }

            var g = ctx.chart.ctx.createLinearGradient(0, a.top, 0, a.bottom);

            g.addColorStop(0, alpha(col, top));
            g.addColorStop(1, alpha(col, 0));

            return g;
        };
    }

    function sliceColours(st, ds, n) {
        if (!st.o.palette && Array.isArray(ds.__g.bg)) {
            return ds.__g.bg.slice(0, n);
        }

        if (st.o.scale === 'sequential') {
            return ramp(st.t.seq, n);
        }

        var out = [];

        for (var i = 0; i < n; i++) {
            // Never a ninth generated hue: what is past the eighth is "the rest".
            out.push(i < st.t.pal.length ? st.t.pal[i] : st.t.ref);
        }

        return out;
    }

    function restyle(st) {
        var chart = st.chart;
        var t = st.t;
        var sets = chart.data.datasets || [];
        var stacked = isStacked(chart);
        var labels = chart.data.labels || [];
        var slot = 0;

        st.sameYear = labels.length > 1 && labels.every(function (l) {
            return typeof l === 'string' && /\s\d{4}$/.test(l) && l.slice(-4) === String(labels[0]).slice(-4);
        });

        st.roles = sets.map(function (ds, i) {
            if (!ds.__g) {
                ds.__g = {
                    bg: ds.backgroundColor,
                    bd: ds.borderColor,
                    dash: ds.borderDash,
                    fill: ds.fill,
                    order: ds.order,
                    maxBar: ds.maxBarThickness,
                    bar: ds.barThickness,
                    cp: ds.categoryPercentage,
                    bp: ds.barPercentage
                };
            }

            var kind = ds.type || st.type;
            var ref = kind !== 'bar' && !SLICES.concat(POINTS).includes(kind) && Array.isArray(ds.__g.dash) && ds.__g.dash.length > 0;
            var values = (ds.data || []).map(toNum);
            var r = { i: i, kind: kind, ref: ref, flat: ref && isFlat(values), values: values, label: ds.label || '' };

            if (ref) {
                r.color = st.o.palette ? t.ref : (solid(ds.__g.bd) || t.ref);
            } else if (st.o.palette || st.lite) {
                r.color = slot < t.pal.length ? t.pal[slot] : t.ref;
                slot++;
            } else {
                r.color = solid(kind === 'bar' ? ds.__g.bg : ds.__g.bd) || solid(ds.__g.bg) || t.pal[0];
            }

            if (kind === 'bar' && st.o.scale === 'sequential') {
                r.perIndex = ramp(t.seq, values.length);
            } else if (kind === 'bar' && !st.o.palette && Array.isArray(ds.__g.bg)) {
                r.perIndex = ds.__g.bg;
            }

            return r;
        });

        st.main = st.roles.filter(function (r) { return !r.ref; })[0] || null;
        st.ref = st.roles.filter(function (r) { return r.ref; })[0] || null;
        st.percent = !!(st.main && /%/.test(st.main.label));

        var flatRef = st.roles.filter(function (r) { return r.flat; })[0];

        st.target = flatRef ? clean(flatRef.values)[0] : null;

        sets.forEach(function (ds, i) {
            var r = st.roles[i];

            if (!st.lite) {
                ds.hidden = !!st.hidden[i];
            }

            if (SLICES.indexOf(r.kind) > -1) {
                stylePie(st, ds, r);
            } else if (r.kind === 'bar') {
                styleBar(st, ds, r, stacked);
            } else if (POINTS.indexOf(r.kind) > -1) {
                stylePoints(st, ds, r);
            } else {
                styleLine(st, ds, r, stacked);
            }
        });
    }

    function styleLine(st, ds, r, stacked) {
        var t = st.t;
        var col = r.color;
        var f = ds.__g.fill;
        var single = r.values.length <= 1;

        ds.borderColor = dimmed(st, col, r.i);
        ds.borderWidth = r.ref ? 1.5 : 2;
        ds.borderCapStyle = 'round';
        ds.borderJoinStyle = 'round';
        ds.borderDash = r.ref ? [4, 4] : [];
        ds.pointRadius = single ? 3 : 0;
        ds.pointHoverRadius = r.flat ? 0 : 4.5;
        ds.pointHitRadius = 14;
        ds.pointBackgroundColor = col;
        ds.pointBorderColor = col;
        ds.pointHoverBackgroundColor = col;
        ds.pointHoverBorderColor = t.card;
        ds.pointHoverBorderWidth = 2;

        if (!ds.stepped && st.type !== 'radar') {
            ds.cubicInterpolationMode = 'monotone';
        }

        if (ds.__g.order == null && !stacked) {
            ds.order = r.ref ? 2 : 1;
        }

        if (st.type === 'radar') {
            ds.backgroundColor = alpha(col, t.dark ? 0.22 : 0.14);
            ds.fill = f !== false && f != null ? f : true;
            ds.pointRadius = 2;

            return;
        }

        if (r.ref || !f) {
            ds.fill = false;
            ds.backgroundColor = col;
        } else if (typeof f === 'number' || (typeof f === 'string' && /^[-+]?\d+$/.test(f))) {
            ds.fill = f;
            ds.backgroundColor = alpha(col, t.dark ? 0.22 : 0.14);
        } else if (st.target != null && !stacked) {
            // With a target, the wash only shows above it: where it was met.
            ds.fill = { target: { value: st.target }, above: alpha(col, t.dark ? 0.24 : 0.16), below: 'rgba(0, 0, 0, 0)' };
            ds.backgroundColor = col;
        } else {
            ds.fill = 'start';
            ds.backgroundColor = wash(st, col, r.i);
        }
    }

    function pickIndex(values, how) {
        if (how === 'max') {
            return argmax(values);
        }

        if (how === 'min') {
            return argmin(values);
        }

        if (how === 'last') {
            return lastIndex(values);
        }

        return typeof how === 'number' ? how : -1;
    }

    function styleBar(st, ds, r, stacked) {
        var t = st.t;
        var col = r.color;
        var emph = st.o.emphasis && !stacked && r === st.main ? pickIndex(r.values, st.o.emphasis) : -1;
        var colourAt = function (i) { return r.perIndex ? (r.perIndex[i] || col) : col; };

        ds.backgroundColor = function (ctx) {
            var c = colourAt(ctx.dataIndex);

            if (st.focus != null && st.focus !== r.i) {
                return alpha(c, 0.16);
            }

            if (emph > -1 && ctx.dataIndex !== emph) {
                return alpha(c, t.dark ? 0.42 : 0.34);
            }

            return c;
        };
        ds.hoverBackgroundColor = function (ctx) { return colourAt(ctx.dataIndex); };
        ds.borderColor = t.card;
        ds.hoverBorderColor = t.card;
        ds.borderSkipped = 'start';
        ds.borderRadius = 4;
        ds.borderWidth = stacked
            ? (st.horiz ? { top: 0, right: 2, bottom: 0, left: 0 } : { top: 2, right: 0, bottom: 0, left: 0 })
            : 0;
        ds.hoverBorderWidth = ds.borderWidth;

        if (ds.__g.bar != null) {
            return;
        }

        // Grouped bars sit together, 2px apart: a slot of w + 2 per bar and the
        // bar itself capped at w. w follows the width of a category.
        var group = stacked ? 1 : st.roles.filter(function (x) { return x.kind === 'bar' && st.chart.isDatasetVisible(x.i); }).length;
        var cap = st.horiz ? 18 : 28;

        if (group > 1) {
            var n = Math.max(1, (st.chart.data.labels || []).length);
            var room = (st.horiz ? st.chart.height - 40 : st.chart.width - 64) / n * 0.8;
            var w = Math.max(3, Math.min(cap, Math.floor(room / group) - 2));

            ds.barThickness = w + 2;
            ds.maxBarThickness = w;

            return;
        }

        delete ds.barThickness;
        ds.maxBarThickness = ds.__g.maxBar != null ? ds.__g.maxBar : cap;
        ds.categoryPercentage = ds.__g.cp != null ? ds.__g.cp : 0.72;
        ds.barPercentage = ds.__g.bp != null ? ds.__g.bp : 0.84;
    }

    function stylePie(st, ds, r) {
        var t = st.t;
        var cols = sliceColours(st, ds, r.values.length);

        st.slices = cols;
        ds.backgroundColor = function (ctx) {
            var c = cols[ctx.dataIndex] || t.ref;

            return st.active != null && st.active !== ctx.dataIndex ? alpha(c, 0.28) : c;
        };
        ds.hoverBackgroundColor = function (ctx) { return cols[ctx.dataIndex] || t.ref; };
        ds.borderColor = t.card;
        ds.hoverBorderColor = t.card;
        ds.borderWidth = 2;
        ds.hoverOffset = 4;

        if (r.kind === 'polarArea') {
            // The sectors overlap the rings: a little see-through, so the rings
            // still read, and dimmed like a pie's when another one is pointed at.
            ds.backgroundColor = function (ctx) {
                var c = cols[ctx.dataIndex] || t.ref;

                return alpha(c, st.active != null && st.active !== ctx.dataIndex ? 0.2 : 0.75);
            };
            ds.hoverOffset = 0;
        }
    }

    function stylePoints(st, ds, r) {
        var t = st.t;
        var col = r.color;

        ds.backgroundColor = function () {
            return st.focus == null || st.focus === r.i ? alpha(col, 0.85) : alpha(col, 0.14);
        };
        ds.borderColor = t.card;
        ds.borderWidth = 1.5;
        ds.hoverBackgroundColor = col;
        ds.hoverBorderColor = t.card;
        ds.hoverBorderWidth = 2;

        if (r.kind === 'scatter') {
            ds.pointRadius = 4.5;
            ds.pointHoverRadius = 6.5;
            ds.pointHitRadius = 8;
        }
    }

    /* Drawing on the canvas ------------------------------------------------- */

    function drawLabel(st, text, x, y, align, base, color, weight) {
        var c = st.chart.ctx;

        c.save();
        c.font = (weight || 600) + ' 11px ' + st.t.font;
        c.textAlign = align;
        c.textBaseline = base;

        var w = c.measureText(text).width;
        var lx = align === 'center' ? x - w / 2 : align === 'right' ? x - w : x;
        var ly = base === 'bottom' ? y - 13 : base === 'top' ? y - 1 : y - 7;

        c.fillStyle = st.t.card;
        c.globalAlpha = 0.88;
        c.fillRect(lx - 3, ly, w + 6, 15);
        c.globalAlpha = 1;
        c.fillStyle = color || st.t.text;
        c.fillText(text, x, y);
        c.restore();
    }

    function hasLine(st) {
        return st.roles && st.roles.some(function (r) { return r.kind === 'line'; });
    }

    function crosshair(st) {
        var chart = st.chart;
        var act = chart.getActiveElements();

        if (!act.length || !hasLine(st) || st.horiz) {
            return;
        }

        var x = Math.round(act[0].element.x) + 0.5;
        var a = chart.chartArea;
        var c = chart.ctx;

        c.save();
        c.strokeStyle = st.t.cross;
        c.lineWidth = 1;
        c.beginPath();
        c.moveTo(x, a.top);
        c.lineTo(x, a.bottom);
        c.stroke();
        c.restore();
    }

    function refLabels(st) {
        var chart = st.chart;

        (st.roles || []).forEach(function (r) {
            if (!r.flat || !chart.isDatasetVisible(r.i) || st.horiz) {
                return;
            }

            var pts = chart.getDatasetMeta(r.i).data;
            var p = pts[pts.length - 1];

            if (p) {
                drawLabel(st, r.label, chart.chartArea.right, p.y - 5, 'right', 'bottom', st.t.muted, 500);
            }
        });
    }

    function drawLines(st, labels) {
        var chart = st.chart;
        var items = st.lineItems || [];
        var a = chart.chartArea;
        var scale = chart.scales[st.vId || 'y'];

        if (!scale || !a) {
            return;
        }

        items.forEach(function (it) {
            var p = Math.round(scale.getPixelForValue(it.value)) + 0.5;

            if (!labels) {
                var c = chart.ctx;

                c.save();
                c.setLineDash([4, 4]);
                c.strokeStyle = st.t.ref;
                c.lineWidth = 1.25;
                c.beginPath();

                if (st.horiz) {
                    c.moveTo(p, a.top);
                    c.lineTo(p, a.bottom);
                } else {
                    c.moveTo(a.left, p);
                    c.lineTo(a.right, p);
                }

                c.stroke();
                c.restore();

                return;
            }

            if (st.horiz) {
                drawLabel(st, it.label, p, a.top - 4, 'center', 'bottom', st.t.muted, 500);
            } else {
                drawLabel(st, it.label, a.right, p - 4, 'right', 'bottom', st.t.muted, 500);
            }
        });
    }

    function drawMarks(st) {
        var chart = st.chart;

        (st.markItems || []).forEach(function (it) {
            if (!chart.isDatasetVisible(it.ds)) {
                return;
            }

            var p = chart.getDatasetMeta(it.ds).data[it.i];
            var r = st.roles[it.ds];

            if (!p || !r) {
                return;
            }

            if (r.kind === 'bar') {
                if (st.o.values) {
                    return;
                }

                if (st.horiz) {
                    drawLabel(st, it.text, p.x + 6, p.y, 'left', 'middle', st.t.text, 600);
                } else {
                    drawLabel(st, it.text, p.x, p.y - 5, 'center', 'bottom', st.t.text, 600);
                }

                return;
            }

            var c = chart.ctx;

            c.save();
            c.beginPath();
            c.arc(p.x, p.y, 3.5, 0, Math.PI * 2);
            c.fillStyle = r.color;
            c.fill();
            c.lineWidth = 2;
            c.strokeStyle = st.t.card;
            c.stroke();
            c.restore();

            if (p.x > chart.chartArea.right - 24) {
                drawLabel(st, it.text, p.x - 8, p.y - 9, 'right', 'bottom', st.t.text, 600);
            } else {
                drawLabel(st, it.text, p.x, p.y - 9, 'center', 'bottom', st.t.text, 600);
            }
        });
    }

    function barValues(st) {
        if (!st.o.values) {
            return;
        }

        var chart = st.chart;

        (st.roles || []).forEach(function (r) {
            if (r.kind !== 'bar' || !chart.isDatasetVisible(r.i)) {
                return;
            }

            chart.getDatasetMeta(r.i).data.forEach(function (b, i) {
                var v = r.values[i];

                if (v == null) {
                    return;
                }

                if (st.horiz) {
                    drawLabel(st, st.fmt(v, true), b.x + 6, b.y, 'left', 'middle', st.t.text, 600);
                } else {
                    drawLabel(st, st.fmt(v, true), b.x, b.y - 5, 'center', 'bottom', st.t.text, 600);
                }
            });
        });
    }

    // Bars past a limit (a flat reference, or a fixed line) get a hatch above it.
    function hatch(st) {
        var limit = st.target;

        (st.lineItems || []).forEach(function (it) {
            if (it.limit && limit == null) {
                limit = it.value;
            }
        });

        if (limit == null || st.horiz) {
            return;
        }

        var chart = st.chart;
        var c = chart.ctx;
        var y0 = chart.scales[st.vId || 'y'].getPixelForValue(limit);

        if (!st.pattern || st.pattern.dark !== st.t.dark) {
            var cv = document.createElement('canvas');

            cv.width = cv.height = 6;

            var x = cv.getContext('2d');

            x.strokeStyle = st.t.card;
            x.globalAlpha = 0.75;
            x.lineWidth = 1.4;
            x.beginPath();
            x.moveTo(0, 6);
            x.lineTo(6, 0);
            x.moveTo(-1, 1);
            x.lineTo(1, -1);
            x.moveTo(5, 7);
            x.lineTo(7, 5);
            x.stroke();
            st.pattern = { fill: c.createPattern(cv, 'repeat'), dark: st.t.dark };
        }

        (st.roles || []).forEach(function (r) {
            if (r.kind !== 'bar' || !chart.isDatasetVisible(r.i)) {
                return;
            }

            chart.getDatasetMeta(r.i).data.forEach(function (b, i) {
                if (r.values[i] == null || r.values[i] <= limit) {
                    return;
                }

                var w = b.width;
                var left = b.x - w / 2;
                var top = b.y;

                if (y0 <= top) {
                    return;
                }

                c.save();
                c.beginPath();
                c.rect(left - 1, top - 1, w + 2, y0 - top + 1);
                c.clip();
                c.beginPath();

                if (c.roundRect) {
                    c.roundRect(left, top, w, b.base - top, [4, 4, 0, 0]);
                } else {
                    c.rect(left, top, w, b.base - top);
                }

                c.fillStyle = st.pattern.fill;
                c.fill();
                c.restore();
            });
        });
    }

    /* The tooltip ----------------------------------------------------------- */

    function keyEl(kind, color, ref) {
        var k = el('span', 'g-chart-key' + (kind === 'bar' || SLICES.indexOf(kind) > -1 ? ' g-chart-key-bar' : '') + (POINTS.indexOf(kind) > -1 ? ' g-chart-key-dot' : '') + (ref ? ' g-chart-key-ref' : ''));

        k.style.setProperty('--k', color);

        return k;
    }

    function pillEl(text, dir, tone) {
        var s = el('span', 'g-chart-pill' + (tone ? ' g-chart-pill-' + tone : ''));

        if (dir) {
            s.innerHTML = ICON[dir];
        }

        s.appendChild(document.createTextNode(text));

        return s;
    }

    function tone(st, d, flat) {
        var better = st.o.better || (flat ? null : 'up');

        if (!better || d == null || d === 0) {
            return null;
        }

        return (d > 0) === (better === 'up') ? 'good' : 'bad';
    }

    function tooltip(st, context) {
        var chart = context.chart;
        var model = context.tooltip;
        var x = st.tip;

        if (!x) {
            x = st.tip = el('div', 'g-chart-tip');
            x.setAttribute('aria-hidden', 'true');
            st.plot.appendChild(x);
        }

        if (model.opacity === 0 || !model.dataPoints || !model.dataPoints.length || st.type === 'doughnut') {
            x.style.opacity = 0;

            return;
        }

        var dps = model.dataPoints;
        var i = dps[0].dataIndex;

        x.replaceChildren();

        var title = st.points ? dps[0].dataset.label : (model.title || []).join(' ');

        if (title) {
            x.appendChild(el('div', 'g-chart-tip-title', title));
        }

        dps.forEach(function (dp, k) {
            var r = st.roles[dp.datasetIndex] || {};
            var row = el('div', 'g-chart-tip-row');
            var color = st.pie ? st.slices[dp.dataIndex] : (r.perIndex ? r.perIndex[dp.dataIndex] : r.color);

            row.appendChild(keyEl(r.kind, color, r.ref));

            if (st.labelCallback) {
                var lines = (model.body[k] || {}).lines || [];

                row.appendChild(el('span', 'g-chart-tip-text', lines.join(' ')));
            } else if (st.points) {
                var xs = (chart.options.scales.x.title || {}).text || 'x';
                var ys = (chart.options.scales.y.title || {}).text || 'y';

                row.appendChild(el('strong', '', st.fmt(dp.parsed.y)));
                row.appendChild(el('span', '', ys));
                x.appendChild(row);
                row = el('div', 'g-chart-tip-row');
                row.appendChild(el('span', ''));
                row.appendChild(el('strong', '', st.tickCbX ? String(st.tickCbX.call(chart.scales.x, dp.parsed.x, 0, [])) : num(dp.parsed.x)));
                row.appendChild(el('span', '', xs));
            } else if (st.pie) {
                row.appendChild(el('strong', '', st.fmt(toNum(dp.raw))));
                row.appendChild(el('span', '', dp.label));
            } else {
                row.appendChild(el('strong', '', st.fmt(dp.parsed[st.horiz ? 'x' : 'y'])));
                row.appendChild(el('span', '', dp.dataset.label || ''));
            }

            x.appendChild(row);
        });

        var foot = tipFoot(st, i);

        if (foot) {
            var f = el('div', 'g-chart-tip-foot');

            if (foot.pill) {
                f.appendChild(pillEl(foot.pill, foot.dir, foot.tone));
            }

            if (foot.text) {
                f.appendChild(el('span', '', foot.text));
            }

            x.appendChild(f);
        }

        x.style.opacity = 1;

        var w = x.offsetWidth;
        var h = x.offsetHeight;
        var bw = st.plot.clientWidth;
        var gap = st.horiz && (st.o.values || st.o.mark) ? 52 : 14;
        var left = model.caretX + gap;

        if (left + w > bw) {
            left = model.caretX - w - 14;
        }

        if (left < 0) {
            left = 0;
        }

        x.style.left = left + 'px';
        x.style.top = Math.max(0, Math.min(model.caretY - h / 2, st.plot.clientHeight - h)) + 'px';
    }

    function tipFoot(st, i) {
        var chart = st.chart;

        if (st.pie) {
            var total = sum(st.main ? st.main.values : []);
            var v = st.main ? st.main.values[i] : null;

            return total && v != null ? { text: str('share', { pct: num(v / total * 100, 1) + '%' }) } : null;
        }

        if (st.points || !st.main || !chart.isDatasetVisible(st.main.i)) {
            return null;
        }

        var a = st.main.values[i];

        if (st.ref && chart.isDatasetVisible(st.ref.i) && a != null) {
            var b = st.ref.values[i];

            if (b == null) {
                return null;
            }

            if (st.ref.flat) {
                var diff = a - b;

                return { pill: signed(st, diff), dir: diff >= 0 ? 'up' : 'down', tone: tone(st, diff, true), text: str('vs', { label: st.ref.label }) };
            }

            var d = pctDelta(a, b);

            return d == null ? null : { pill: signed(st, d, true), dir: d >= 0 ? 'up' : 'down', tone: tone(st, d, false), text: str('vs', { label: st.ref.label }) };
        }

        var visible = st.roles.filter(function (r) { return !r.ref && chart.isDatasetVisible(r.i); });

        if (visible.length === 1 && a != null && clean(st.main.values).length >= 3) {
            var m = avg(st.main.values);

            return { pill: signed(st, a - m), dir: a - m >= 0 ? 'up' : 'down', text: str('vs_avg', { value: st.fmt(m, true) }) };
        }

        return null;
    }

    /* The card around the chart --------------------------------------------- */

    function signature(st) {
        var d = st.chart.data;

        return JSON.stringify([d.labels, (d.datasets || []).map(function (ds) { return [ds.label, ds.data]; }), st.t.dark]);
    }

    function render(st) {
        var chart = st.chart;
        var labels = chart.data.labels || [];

        st.empty.replaceChildren();
        st.ctn.classList.toggle('g-chart-is-empty', false);

        var main = st.main;
        var empty = !st.points && (!main || !main.values.length || st.roles.filter(function (r) { return !r.ref; }).every(function (r) { return isZero(r.values); }));

        if (empty) {
            st.ctn.classList.add('g-chart-is-empty');
            st.empty.innerHTML = ICON.empty;
            st.empty.appendChild(el('strong', '', str('empty_title')));

            if (labels.length > 1) {
                st.empty.appendChild(el('span', '', str('empty_body', { first: labels[0], last: labels[labels.length - 1] })));
            }
        }

        st.isEmpty = empty;
        computeExtras(st, empty);
        renderHead(st, empty);
        renderChips(st);
        renderSlices(st);
        renderRank(st);
        renderInsight(st, empty);
        chart.canvas.setAttribute('aria-label', summary(st));

        if (st.view === 'table') {
            renderTable(st);
        }
    }

    function computeExtras(st, empty) {
        var o = st.o;
        var main = st.main;

        st.markItems = [];
        st.lineItems = [];

        if (empty || !main || st.pie || st.points) {
            return;
        }

        var v = main.values;
        var marks = [];

        if (o.mark === 'max' || o.mark === 'min' || o.mark === 'last') {
            marks.push(pickIndex(v, o.mark));
        } else if (o.mark && typeof o.mark === 'object' && o.mark.top) {
            v.map(function (x, i) { return [x, i]; })
                .filter(function (p) { return p[0] != null; })
                .sort(function (a, b) { return b[0] - a[0]; })
                .slice(0, o.mark.top)
                .forEach(function (p) { marks.push(p[1]); });
        }

        st.markItems = marks.filter(function (i) { return i > -1; }).map(function (i) {
            return { ds: main.i, i: i, text: st.fmt(v[i], true) };
        });

        o.lines.forEach(function (it) {
            if (it === 'avg' && avg(v) != null) {
                st.lineItems.push({ value: avg(v), label: str('avg', { value: st.fmt(avg(v), true) }) });
            } else if (it === 'median' && median(v) != null) {
                st.lineItems.push({ value: median(v), label: str('median', { value: st.fmt(median(v), true) }) });
            } else if (it && typeof it === 'object' && it.value != null) {
                st.lineItems.push({ value: +it.value, label: it.label || st.fmt(+it.value, true), limit: it.limit !== false });
            } else if (typeof it === 'number') {
                st.lineItems.push({ value: it, label: st.fmt(it, true), limit: true });
            }
        });
    }

    function renderHead(st, empty) {
        var o = st.o;
        var main = st.main;

        st.head.replaceChildren();

        if (empty || !main || (!o.headline && o.progress == null)) {
            return;
        }

        var how = o.headline || 'last';
        var value = aggregate(main.values, how);
        var row = el('div', 'g-chart-figure-row');

        row.appendChild(el('span', 'g-chart-figure', st.fmt(value, true)));

        if (o.unit) {
            row.appendChild(el('span', 'g-chart-unit', o.unit));
        }

        var total = o.progress != null ? st.roles[o.progress] : null;
        var whole = total ? aggregate(total.values, total.flat ? 'max' : 'last') : null;

        if (total && whole) {
            var share = value / whole * 100;

            row.appendChild(pillEl(str('of', { pct: num(share, 1) + '%', label: total.label })));
            st.head.appendChild(row);

            var meter = el('div', 'g-chart-meter');
            var fill = el('i');

            meter.setAttribute('role', 'img');
            meter.setAttribute('aria-label', str('of', { pct: num(share, 1) + '%', label: total.label }));
            fill.style.width = Math.max(0, Math.min(100, share)) + '%';
            fill.style.background = main.color;
            meter.appendChild(fill);
            st.head.appendChild(meter);

            var legend = el('div', 'g-chart-meter-legend');
            var a = el('span');
            var b = el('span');

            a.appendChild(document.createTextNode(main.label + ' '));
            a.appendChild(el('strong', '', st.fmt(value, true)));
            b.appendChild(document.createTextNode(str('remaining') + ' '));
            b.appendChild(el('strong', '', st.fmt(Math.max(0, whole - value), true)));
            legend.appendChild(a);
            legend.appendChild(b);
            st.head.appendChild(legend);

            return;
        }

        if (o.compare && st.ref) {
            var ref = st.ref;

            if (ref.flat) {
                var target = clean(ref.values)[0];
                var diff = value - target;

                row.appendChild(pillEl(signed(st, diff), diff >= 0 ? 'up' : 'down', tone(st, diff, true)));
                row.appendChild(el('span', 'g-chart-vs', str('vs', { label: ref.label })));
            } else {
                var other = aggregate(ref.values, how);
                var d = pctDelta(value, other);

                if (d != null) {
                    row.appendChild(pillEl(signed(st, d, true), d >= 0 ? 'up' : 'down', tone(st, d, false)));
                }

                row.appendChild(el('span', 'g-chart-vs', str('vs_value', { value: st.fmt(other, true), label: ref.label })));
            }
        } else if (how === 'sum' && main.values.length > 2) {
            row.appendChild(el('span', 'g-chart-vs', str('per', { value: st.fmt(avg(main.values), true) })));
        }

        st.head.appendChild(row);
    }

    // What a key shows next to the name when the widget does not say: the last
    // value of a running total, the average of a percentage, else the sum.
    function naturalTotal(st, r) {
        var c = clean(r.values);
        var running = c.length > 2 && c.every(function (v, i) { return !i || v >= c[i - 1]; }) && c[c.length - 1] > c[0];

        if (running) {
            return 'last';
        }

        return st.percent || /%/.test(r.label) ? 'avg' : 'sum';
    }

    function renderChips(st) {
        var chart = st.chart;

        st.chips.replaceChildren();

        if (st.pie || st.roles.length < 2) {
            return;
        }

        st.roles.forEach(function (r) {
            var b = el('button', 'g-chart-chip');
            var how = st.o.total || (st.o.headline && st.o.headline !== 'sum' ? st.o.headline : naturalTotal(st, r));
            var value;

            b.type = 'button';
            b.setAttribute('aria-pressed', String(!st.hidden[r.i]));
            b.appendChild(keyEl(r.kind, r.color, r.ref));
            b.appendChild(el('span', 'g-chart-chip-name', r.label));

            if (!st.points) {
                if (r.flat) {
                    value = st.fmt(clean(r.values)[0], true);
                } else {
                    var agg = aggregate(r.values, how);

                    value = agg == null ? '' : (how === 'avg' ? str('chip_avg', { value: st.fmt(agg, true) }) : st.fmt(agg, true));
                }

                if (value) {
                    b.appendChild(el('span', 'g-chart-chip-value', value));
                }
            }

            b.addEventListener('click', function () {
                st.hidden[r.i] = !st.hidden[r.i];
                b.setAttribute('aria-pressed', String(!st.hidden[r.i]));
                st.focus = null;
                chart.update();
                renderInsight(st, st.isEmpty);
            });
            b.addEventListener('mouseenter', function () {
                if (!st.hidden[r.i]) {
                    st.focus = r.i;
                    chart.update('none');
                }
            });
            b.addEventListener('mouseleave', function () {
                st.focus = null;
                chart.update('none');
            });
            st.chips.appendChild(b);
        });
    }

    function renderSlices(st) {
        if (!st.pie || !st.list) {
            return;
        }

        var chart = st.chart;
        var labels = chart.data.labels || [];
        var values = st.main ? st.main.values : [];
        var total = sum(values);

        st.list.replaceChildren();
        st.rows = [];

        values.forEach(function (v, i) {
            var li = el('li');
            var share = total ? (v || 0) / total * 100 : 0;
            var bar = el('span', 'g-chart-slice-bar');
            var fill = el('i');

            li.tabIndex = -1;
            li.appendChild(keyEl('bar', st.slices[i] || st.t.ref));
            li.appendChild(el('span', 'g-chart-slice-name', String(labels[i] != null ? labels[i] : '')));
            li.appendChild(el('span', 'g-chart-slice-value', st.fmt(v, true)));
            li.appendChild(el('span', 'g-chart-slice-share', num(share, share < 10 ? 1 : 0) + '%'));
            fill.style.width = share + '%';
            fill.style.background = st.slices[i] || st.t.ref;
            bar.appendChild(fill);
            li.appendChild(bar);
            li.addEventListener('mouseenter', function () { setActive(st, i); });
            li.addEventListener('mouseleave', function () { setActive(st, null); });
            st.list.appendChild(li);
            st.rows.push(li);
        });

        centre(st, null);
    }

    function centre(st, i) {
        if (!st.centre) {
            return;
        }

        var labels = st.chart.data.labels || [];
        var values = st.main ? st.main.values : [];
        var total = sum(values);

        st.centre.replaceChildren();

        if (i == null) {
            st.centre.appendChild(el('strong', '', st.fmt(total, true)));
            st.centre.appendChild(el('span', '', st.o.unit || str('total')));

            return;
        }

        st.centre.appendChild(el('strong', '', st.fmt(values[i], true)));
        st.centre.appendChild(el('span', '', String(labels[i] != null ? labels[i] : '')));
        st.centre.appendChild(el('small', '', total ? num((values[i] || 0) / total * 100, 1) + '%' : ''));
    }

    function setActive(st, i) {
        if (st.active === i) {
            return;
        }

        st.active = i;
        centre(st, i);
        (st.rows || []).forEach(function (li, k) { li.classList.toggle('g-chart-on', k === i); });

        var chart = st.chart;

        requestAnimationFrame(function () {
            if (chart.ctx) {
                chart.update('none');
            }
        });
    }

    function renderRank(st) {
        if (!st.rank) {
            return;
        }

        var labels = st.chart.data.labels || [];
        var main = st.main;

        st.rank.replaceChildren();

        if (!main) {
            return;
        }

        var max = Math.max.apply(null, clean(main.values).concat([0]));
        var total = sum(main.values);

        main.values.forEach(function (v, i) {
            var li = el('li');
            var track = el('span', 'g-chart-rank-track');
            var fill = el('i');
            var val = el('span', 'g-chart-rank-value', st.fmt(v, true));

            li.appendChild(el('span', 'g-chart-rank-n', String(i + 1)));
            fill.style.width = max ? Math.max(0, (v || 0) / max * 100) + '%' : '0';
            fill.style.setProperty('--fill', alpha(main.perIndex ? main.perIndex[i] : main.color, st.t.dark ? 0.32 : 0.16));
            fill.style.setProperty('--fill-on', alpha(main.perIndex ? main.perIndex[i] : main.color, st.t.dark ? 0.46 : 0.26));
            track.appendChild(fill);
            track.appendChild(el('span', 'g-chart-rank-name', String(labels[i] != null ? labels[i] : '')));
            li.appendChild(track);

            if (total) {
                val.appendChild(el('small', '', num((v || 0) / total * 100, 1) + '%'));
            }

            li.appendChild(val);
            st.rank.appendChild(li);
        });
    }

    function renderInsight(st, empty) {
        st.foot.replaceChildren();

        if (!st.o.insight || empty) {
            return;
        }

        var text = insight(st);

        if (!text) {
            return;
        }

        st.foot.innerHTML = ICON.info;

        var span = el('span');

        span.appendChild(text);
        st.foot.appendChild(span);
    }

    // One sentence on what the chart says, worked out from the data alone.
    function insight(st) {
        var chart = st.chart;
        var labels = chart.data.labels || [];
        var main = st.main;

        if (!main || st.points) {
            return null;
        }

        var v = main.values;

        if (st.pie) {
            var total = sum(v);
            var k = argmax(v);

            return total && k > -1 ? rich('insight_share', { label: labels[k], pct: num(v[k] / total * 100, 1) + '%', total: st.fmt(total, true) }) : null;
        }

        if (st.o.progress != null && st.roles[st.o.progress]) {
            var whole = aggregate(st.roles[st.o.progress].values, 'max');
            var lastUp = 0;

            v.forEach(function (x, i) {
                if (i && x != null && v[i - 1] != null && x > v[i - 1]) {
                    lastUp = i;
                }
            });

            return whole ? rich('insight_progress', { pct: num(v[lastUp] / whole * 100, 1) + '%', ref: st.roles[st.o.progress].label, label: labels[lastUp] }) : null;
        }

        if (st.ref && st.ref.flat) {
            var g = st.target;
            var up = [];
            var n = clean(v).length;

            v.forEach(function (x, i) {
                if (x != null && x >= g) {
                    up.push(i);
                }
            });

            if (!up.length) {
                return rich('insight_none_above', { ref: st.ref.label });
            }

            var lastAbove = up[up.length - 1];
            var after = v.slice(lastAbove + 1).filter(function (x) { return x != null; });

            if (after.length && labels[lastAbove + 1] != null) {
                return rich('insight_above_since', { ref: st.ref.label, n: up.length, m: n, label: labels[lastAbove + 1] });
            }

            return rich('insight_above', { ref: st.ref.label, n: up.length, m: n });
        }

        var best = argmax(v);

        if (best < 0) {
            return null;
        }

        if (st.ref && !st.ref.flat) {
            var d = pctDelta(v[best], st.ref.values[best]);

            if (d != null) {
                return rich('insight_best_vs', { value: st.fmt(v[best], true), label: labels[best], delta: signed(st, d, true), ref: st.ref.label });
            }
        }

        var series = st.roles.filter(function (r) { return !r.ref && chart.isDatasetVisible(r.i); });

        if (series.length > 1) {
            var top = null;

            series.forEach(function (r) {
                var i = argmax(r.values);

                if (i > -1 && (!top || r.values[i] > top.value)) {
                    top = { value: r.values[i], label: labels[i], series: r.label };
                }
            });

            return top ? rich('insight_peak', { value: st.fmt(top.value, true), series: top.series, label: top.label }) : null;
        }

        var a = avg(v);

        if (a && clean(v).length >= 3 && v[best] / a >= 1.1) {
            return rich('insight_best_avg', { value: st.fmt(v[best], true), label: labels[best], times: num(v[best] / a, 1) });
        }

        return rich('insight_best', { value: st.fmt(v[best], true), label: labels[best] });
    }

    function summary(st) {
        var chart = st.chart;
        var labels = chart.data.labels || [];
        var type = STR['type_' + st.type] ? str('type_' + st.type) : str('type_chart');
        var out = [];
        var heading = st.root && st.root.querySelector('.fi-section-header-heading');

        if (heading) {
            out.push(heading.textContent.trim() + '.');
        }

        out.push(labels.length > 1 ? str('summary_range', { type: type, first: labels[0], last: labels[labels.length - 1] }) : type + '.');

        st.roles.forEach(function (r) {
            if (st.pie || st.points) {
                return;
            }

            if (r.flat) {
                out.push(str('summary_flat', { label: r.label, value: st.fmt(clean(r.values)[0]) }));

                return;
            }

            var hi = argmax(r.values);
            var lo = argmin(r.values);

            if (hi > -1) {
                out.push(str('summary_series', { label: r.label, max: st.fmt(r.values[hi]), max_at: labels[hi], min: st.fmt(r.values[lo]), min_at: labels[lo] }));
            }
        });

        if (st.pie && st.main) {
            var total = sum(st.main.values);

            out.push(st.main.values.map(function (v, i) {
                return labels[i] + ' ' + st.fmt(v) + (total ? ' (' + num((v || 0) / total * 100, 1) + '%)' : '');
            }).join(', ') + '.');
        }

        out.push(str('keys'));

        return out.join(' ');
    }

    function renderTable(st) {
        var chart = st.chart;
        var labels = chart.data.labels || [];
        var table = el('table');
        var head = el('tr');
        var body = el('tbody');
        var cols;
        var rows;

        if (st.points) {
            cols = ['', (chart.options.scales.x.title || {}).text || 'x', (chart.options.scales.y.title || {}).text || 'y'];
            rows = [];
            st.roles.forEach(function (r) {
                (chart.data.datasets[r.i].data || []).forEach(function (p) {
                    rows.push([r.label, num(p.x), st.fmt(p.y)]);
                });
            });
        } else if (st.pie) {
            var total = sum(st.main ? st.main.values : []);

            cols = ['', st.main ? st.main.label : '', '%'];
            rows = (st.main ? st.main.values : []).map(function (v, i) {
                return [labels[i], st.fmt(v), total ? num((v || 0) / total * 100, 1) + '%' : ''];
            });
        } else {
            var title = ((chart.options.scales[st.horiz ? 'y' : 'x'] || {}).title || {}).text || '';

            cols = [title].concat(st.roles.map(function (r) { return r.label; }));
            rows = labels.map(function (l, i) {
                return [l].concat(st.roles.map(function (r) { return st.fmt(r.values[i]); }));
            });
        }

        cols.forEach(function (c, i) { head.appendChild(el('th', i ? 'g-n' : '', c)); });

        var thead = el('thead');

        thead.appendChild(head);
        table.appendChild(thead);
        rows.forEach(function (r) {
            var tr = el('tr');

            r.forEach(function (c, i) { tr.appendChild(el('td', i ? 'g-n' : '', c == null ? '' : String(c))); });
            body.appendChild(tr);
        });
        table.appendChild(body);
        st.table.replaceChildren(table);
    }

    /* Tools in the header: period and view ---------------------------------- */

    function filterSelect(st) {
        return st.root ? st.root.querySelector('.fi-wi-chart-filter select') : null;
    }

    function buildTools(st) {
        var tools = el('div', 'g-chart-tools');
        var select = filterSelect(st);

        tools.addEventListener('click', function (e) { e.stopPropagation(); });

        if (select && select.options.length > 1 && select.options.length <= 4) {
            var seg = el('div', 'g-chart-seg g-chart-period');

            seg.setAttribute('role', 'group');
            seg.setAttribute('aria-label', str('period'));

            Array.prototype.forEach.call(select.options, function (opt) {
                var b = el('button', '', opt.textContent.trim());

                b.type = 'button';
                b.value = opt.value;
                b.addEventListener('click', function () {
                    var s = filterSelect(st);

                    if (!s || s.value === opt.value) {
                        return;
                    }

                    s.value = opt.value;
                    s.dispatchEvent(new Event('input', { bubbles: true }));
                    s.dispatchEvent(new Event('change', { bubbles: true }));
                    syncPeriod(st, opt.value);
                });
                seg.appendChild(b);
            });

            tools.appendChild(seg);
            st.period = seg;
            syncPeriod(st, select.value);
        }

        if (st.o.table) {
            var view = el('div', 'g-chart-seg g-chart-seg-icons');

            view.setAttribute('role', 'group');
            view.setAttribute('aria-label', str('view'));

            [['chart', str('chart')], ['table', str('table')]].forEach(function (v) {
                var b = el('button');

                b.type = 'button';
                b.innerHTML = ICON[v[0]];
                b.title = v[1];
                b.setAttribute('aria-label', v[1]);
                b.setAttribute('aria-pressed', String(st.view === v[0]));
                b.addEventListener('click', function () { setView(st, v[0]); });
                view.appendChild(b);
            });

            tools.appendChild(view);
            st.viewSeg = view;
        }

        if (!tools.children.length) {
            return;
        }

        var header = st.root ? st.root.querySelector('.fi-section-header') : null;
        var after = header ? header.querySelector('.fi-section-header-after-ctn') : null;

        if (after) {
            after.appendChild(tools);
        } else if (header) {
            header.appendChild(tools);
        } else {
            tools.classList.add('g-chart-tools-inline');
            st.ctn.insertBefore(tools, st.ctn.firstChild);
        }

        st.tools = tools;
    }

    function syncPeriod(st, value) {
        if (!st.period) {
            return;
        }

        Array.prototype.forEach.call(st.period.children, function (b) {
            b.setAttribute('aria-pressed', String(b.value === value));
        });
    }

    function setView(st, view) {
        if (view === 'table') {
            st.table.style.maxHeight = Math.max(160, st.plot.offsetHeight || 0) + 'px';
            renderTable(st);
        }

        st.view = view;
        st.ctn.classList.toggle('g-chart-view-table', view === 'table');

        if (st.pie) {
            fitAll();
        }
        Array.prototype.forEach.call(st.viewSeg.children, function (b, k) {
            b.setAttribute('aria-pressed', String((k === 0 ? 'chart' : 'table') === view));
        });
    }

    /* Keyboard: Tab reaches the chart, arrows walk the values, Esc leaves --- */

    function keyNav(st) {
        var chart = st.chart;
        var canvas = chart.canvas;
        var idx = -1;

        function count() {
            return st.points ? ((chart.data.datasets[0] || {}).data || []).length : (chart.data.labels || []).length;
        }

        function show(i) {
            var act = [];

            if (st.pie) {
                setActive(st, i);
            } else {
                chart.data.datasets.forEach(function (ds, di) {
                    if (chart.isDatasetVisible(di) && chart.getDatasetMeta(di).data[i]) {
                        act.push({ datasetIndex: di, index: i });
                    }
                });

                if (st.points) {
                    act = act.slice(0, 1);
                }

                if (!act.length) {
                    return;
                }

                var p = chart.getDatasetMeta(act[0].datasetIndex).data[i];

                chart.setActiveElements(act);
                chart.tooltip.setActiveElements(act, { x: p.x, y: p.y });
                chart.update('none');
            }

            st.live.textContent = describe(st, i);
        }

        function clear() {
            idx = -1;

            if (st.pie) {
                setActive(st, null);

                return;
            }

            chart.setActiveElements([]);
            chart.tooltip.setActiveElements([], { x: 0, y: 0 });
            chart.update('none');
        }

        canvas.addEventListener('keydown', function (e) {
            var n = count();

            if (!n) {
                return;
            }

            if (e.key === 'ArrowRight' || e.key === 'ArrowDown') {
                idx = Math.min(n - 1, idx + 1);
            } else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
                idx = Math.max(0, idx < 0 ? 0 : idx - 1);
            } else if (e.key === 'Home') {
                idx = 0;
            } else if (e.key === 'End') {
                idx = n - 1;
            } else if (e.key === 'Escape') {
                clear();

                return;
            } else {
                return;
            }

            e.preventDefault();
            show(idx);
        });

        canvas.addEventListener('blur', function () {
            if (idx >= 0) {
                clear();
            }
        });
    }

    function describe(st, i) {
        var chart = st.chart;
        var labels = chart.data.labels || [];

        if (st.points) {
            var p = (chart.data.datasets[0].data || [])[i] || {};

            return num(p.x) + ', ' + st.fmt(p.y);
        }

        var parts = [labels[i]];

        st.roles.forEach(function (r) {
            if (chart.isDatasetVisible(r.i)) {
                parts.push((st.pie ? '' : r.label + ' ') + st.fmt(r.values[i]));
            }
        });

        return parts.join(', ');
    }
    /* Stats overview: the ring on the chart ------------------------------------
     * As on a Launchpad KPI tile: at rest a ring sits on the last point of the
     * chart of a stat. Over the chart, a guide and the ring move to the point
     * under the pointer and the description shows that point's value
     * ("label: value", or the value alone when the chart has no labels).
     * Leaving the chart puts the ring back on the last point and the
     * description back. Filament draws these charts with its own Chart.js, so
     * this listens on the document and asks the chart's Alpine component for
     * the chart; what it adds lives inside the chart container, which Filament
     * renders with wire:ignore.
     */

    var statOn = null;
    var statX = 0;

    function statCaption(labels, values, i) {
        var value = Number(values[i]);
        var big = Math.abs(value) >= 10000;
        var text = new Intl.NumberFormat(document.documentElement.lang || undefined, {
            notation: big ? 'compact' : 'standard',
            maximumFractionDigits: big || !Number.isInteger(value) ? 1 : 0
        }).format(value);
        // Filament takes the labels from the keys of ->chart([...]): 0, 1, 2... say nothing.
        var plain = labels.every(function (l, n) { return String(l) === String(n); });

        return plain ? text : labels[i] + ': ' + text;
    }

    function statClear(box) {
        if (!box) {
            return;
        }

        var span = statText(box);

        // The description's own HTML (a <strong> pill, say), as Filament rendered it.
        if (span && span.dataset.gHtml !== undefined) {
            span.innerHTML = span.dataset.gHtml;
            delete span.dataset.gHtml;
        }

        statRest(box);
    }

    function statChart(box) {
        var data = box && window.Alpine && window.Alpine.$data ? window.Alpine.$data(box) : null;

        return data && typeof data.getChart === 'function' ? data.getChart() : null;
    }

    // The ring on point i, with the guide when the pointer is there. The chart
    // runs to the card's edges and is clipped there: keep the whole ring in view
    // on a point at the very end, top or bottom.
    function statPlace(box, chart, i, withGuide) {
        var point = chart.getDatasetMeta(0).data[i];
        var canvas = chart.canvas.getBoundingClientRect();
        var own = box.getBoundingClientRect();
        var left = Math.min(Math.max(canvas.left - own.left + point.x, 5), box.clientWidth - 5);
        var top = Math.min(Math.max(canvas.top - own.top + point.y, 5), box.clientHeight - 5);
        var dot = box.querySelector('.g-stat-dot') || box.appendChild(el('span', 'g-stat-dot'));
        var guide = box.querySelector('.g-stat-guide');

        dot.setAttribute('aria-hidden', 'true');
        dot.style.left = left + 'px';
        dot.style.top = top + 'px';

        if (withGuide) {
            guide = guide || box.appendChild(el('span', 'g-stat-guide'));
            guide.setAttribute('aria-hidden', 'true');
            guide.style.left = left + 'px';
        } else if (guide) {
            guide.remove();
        }
    }

    // At rest, as on the tile: the ring on the last point drawn, no guide.
    function statRest(box) {
        var chart = statChart(box);
        var points = chart ? chart.getDatasetMeta(0).data : [];
        var i = points.length - 1;

        while (i >= 0 && (points[i].skip || !isFinite(points[i].x) || !isFinite(points[i].y))) {
            i--;
        }

        if (i < 0) {
            box.querySelectorAll('.g-stat-guide, .g-stat-dot').forEach(function (n) { n.remove(); });

            return;
        }

        statPlace(box, chart, i, false);
    }

    function statText(box) {
        var stat = box.closest('.fi-wi-stats-overview-stat');

        return stat ? stat.querySelector('.fi-wi-stats-overview-stat-description > span') : null;
    }

    function statShow(box, event) {
        var chart = statChart(box);
        var points = chart ? chart.getDatasetMeta(0).data : null;

        if (!points || !points.length) {
            return;
        }

        // The points are evenly spaced from the first to the last, which stops short of the right edge.
        var canvas = chart.canvas.getBoundingClientRect();
        var first = points[0].x;
        var last = points[points.length - 1].x;
        var share = last > first ? Math.min(Math.max((event.clientX - canvas.left - first) / (last - first), 0), 1) : 0;
        var i = Math.round(share * (points.length - 1));

        statPlace(box, chart, i, true);

        var span = statText(box);

        if (span) {
            if (span.dataset.gHtml === undefined) {
                span.dataset.gHtml = span.innerHTML;
                span.setAttribute('aria-live', 'polite');
            }

            span.textContent = statCaption(chart.data.labels || [], chart.data.datasets[0].data || [], i);
        }
    }

    document.addEventListener('pointermove', function (event) {
        var box = event.target && event.target.closest ? event.target.closest('.fi-wi-stats-overview-stat-chart') : null;

        if (box !== statOn) {
            statClear(statOn);
            statOn = box;
        }

        if (box) {
            statX = event.clientX;
            statShow(box, event);
        }
    });

    document.addEventListener('pointerout', function (event) {
        if (statOn && !event.relatedTarget) {
            statClear(statOn);
            statOn = null;
        }
    });

    /* Stats overview: a chart at zero lies on the bottom -----------------------
     * Chart.js centres a series whose values are all the same: with every value
     * at zero, the line sat halfway up with the fill under it, as if there had
     * been sales. A series at zero is drawn on the bottom edge, where the zeros
     * of any other chart sit. Filament creates these charts with its own
     * Chart.js, so each one is caught when its canvas gets a size, and the rule
     * stays on its scale: a poll that brings real values draws them as before.
     * The same scale puts the ring back on the last point after every update
     * and resize, unless the pointer is on the chart.
     *
     * The chart runs to the card's edges and its corners are round: a ring on
     * the last point, at the right end, sat in the corner and was cut. As on
     * the tile, the line ends a little before the right edge with the ring on
     * its end, and it keeps 6px from the top and the bottom, so a ring on the
     * highest point or on a zero shows whole and on the line.
     */

    var STAT_PAD = { top: 6, right: 20, bottom: 6 };

    function statFloor(scale) {
        var set = scale.chart.data.datasets[0];
        var values = set ? clean((set.data || []).map(toNum)) : [];

        if (values.length && isZero(values)) {
            scale.min = 0;
            scale.max = 1;
        }
    }

    // The points move only after the scales: place the ring on the next frame, once per update.
    function statAfter(scale) {
        var box = scale.chart.canvas ? scale.chart.canvas.closest('.fi-wi-stats-overview-stat-chart') : null;

        if (!box || box.gRestQueued) {
            return;
        }

        box.gRestQueued = true;
        window.requestAnimationFrame(function () {
            box.gRestQueued = false;

            if (box !== statOn && document.contains(box)) {
                statRest(box);
            }
        });
    }

    function statFix(box) {
        var chart = statChart(box);
        var options = chart ? chart.config.options : null;
        var scales = options ? options.scales : null;

        if (!scales || !scales.y || chart.$gFloor) {
            return;
        }

        chart.$gFloor = true;
        options.layout = Object.assign({}, options.layout, { padding: STAT_PAD });
        scales.y.afterDataLimits = statFloor;
        scales.y.afterUpdate = statAfter;
        chart.update('none');
    }

    function statScan() {
        document.querySelectorAll('.fi-wi-stats-overview-stat-chart').forEach(statFix);
    }

    new MutationObserver(function (records) {
        records.forEach(function (r) {
            if (r.target.tagName === 'CANVAS') {
                statFix(r.target.closest('.fi-wi-stats-overview-stat-chart'));
            }
        });
    }).observe(document.documentElement, { attributes: true, attributeFilter: ['height'], subtree: true });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', statScan);
    } else {
        statScan();
    }
})();
