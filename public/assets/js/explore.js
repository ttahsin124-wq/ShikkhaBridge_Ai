/* ShikkhaBridge: subject exploration (filters, progress, visibility toggles, copy, algorithm visualizer). */
(function () {
  'use strict';
  const csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';

  async function post(url, data) {
    const res = await fetch(url, {
      method: 'POST',
      headers: { 'X-CSRF-Token': csrf, 'X-Requested-With': 'fetch', 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams(data || {}).toString()
    });
    let json;
    try { json = await res.json(); } catch (e) { json = { ok: false, message: 'Something went wrong, try again.' }; }
    if (!res.ok) json.ok = false;
    return json;
  }

  function toast(msg, type) {
    let box = document.getElementById('xp-toast');
    if (!box) {
      box = document.createElement('div');
      box.id = 'xp-toast';
      box.setAttribute('role', 'status');
      box.setAttribute('aria-live', 'polite');
      document.body.appendChild(box);
    }
    box.textContent = msg;
    box.className = 'is-on' + (type === 'error' ? ' is-error' : '');
    clearTimeout(box._t);
    box._t = setTimeout(() => { box.className = ''; }, 2600);
  }

  const sprite = name => '<svg class="ic" aria-hidden="true" focusable="false"><use href="#i-' + name + '"/></svg>';

  // ---------- Search + filters: [data-xp-filterable] holds [data-xp-item]s ----------
  document.querySelectorAll('[data-xp-filterable]').forEach(scope => {
    const items = Array.from(scope.querySelectorAll('[data-xp-item]'));
    // the search box may live outside the scope (medical masthead), so fall back to the page's only one
    const search = scope.querySelector('[data-xp-search]') || document.querySelector('[data-xp-search]');
    const empty = scope.querySelector('[data-xp-empty]');
    const active = {};

    function apply() {
      const q = search ? search.value.trim().toLowerCase() : '';
      let shown = 0;
      items.forEach(it => {
        let ok = !q || (it.dataset.text || '').includes(q);
        Object.keys(active).forEach(key => {
          const v = active[key];
          if (!v) return;
          if (key === 'tag') ok = ok && (it.dataset.tags || '').split('|').includes(v);
          else ok = ok && it.dataset[key] === v;
        });
        it.hidden = !ok;
        if (ok) shown++;
      });
      if (empty) empty.hidden = shown > 0;
    }

    if (search) search.addEventListener('input', apply);
    scope.querySelectorAll('[data-xp-filter]').forEach(btn => {
      btn.setAttribute('aria-pressed', btn.classList.contains('is-active') ? 'true' : 'false');
      btn.addEventListener('click', () => {
        const key = btn.dataset.xpFilter;
        active[key] = btn.dataset.value;
        scope.querySelectorAll('[data-xp-filter="' + key + '"]').forEach(b => {
          b.classList.toggle('is-active', b === btn);
          b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
        });
        apply();
      });
    });
  });

  // "/" focuses the search box (like most code sites)
  document.addEventListener('keydown', e => {
    if (e.key !== '/' || /input|textarea|select/i.test(document.activeElement.tagName)) return;
    const s = document.querySelector('[data-xp-search]');
    if (s) { e.preventDefault(); s.focus(); }
  });

  // ---------- Teacher: show / hide without reloading ----------
  document.addEventListener('click', async e => {
    const btn = e.target.closest('[data-toggle-url]');
    if (!btn) return;
    btn.disabled = true;
    try {
      const res = await post(btn.dataset.toggleUrl);
      if (!res.ok) { toast(res.message || 'Could not change visibility.', 'error'); return; }
      const row = btn.closest('[data-row]');
      if (row) row.classList.toggle('is-hidden', !res.published);
      btn.innerHTML = sprite(res.published ? 'eye' : 'eye-off');
      const label = res.published ? 'Hide from students' : 'Show to students';
      btn.title = label;
      btn.setAttribute('aria-label', label);
      toast(res.message);
    } catch (err) {
      toast('Network problem, please try again.', 'error');
    } finally {
      btn.disabled = false;
    }
  });

  // ---------- Student: mark topic complete ----------
  document.querySelectorAll('[data-progress-url]').forEach(btn => {
    btn.addEventListener('click', async () => {
      const next = btn.dataset.done === '1' ? '0' : '1';
      btn.disabled = true;
      try {
        const res = await post(btn.dataset.progressUrl, { done: next });
        if (!res.ok) { toast(res.message || 'Could not save progress.', 'error'); return; }
        btn.dataset.done = next;
        btn.classList.toggle('is-done', next === '1');
        btn.setAttribute('aria-pressed', next === '1' ? 'true' : 'false');
        btn.querySelector('.btn-label').textContent = next === '1' ? 'Completed' : 'Mark as complete';
        const current = document.querySelector('.xp-side-list .is-current');
        if (current) current.classList.toggle('is-done', next === '1');
        toast(res.message);
      } catch (err) {
        toast('Network problem, please try again.', 'error');
      } finally {
        btn.disabled = false;
      }
    });
  });

  // ---------- Copy buttons ----------
  document.addEventListener('click', async e => {
    const btn = e.target.closest('[data-copy]');
    if (!btn) return;
    const src = document.querySelector(btn.dataset.copy);
    if (!src) return;
    try {
      await navigator.clipboard.writeText(src.textContent);
      toast('Copied to clipboard.');
    } catch (err) {
      toast('Copy is blocked in this browser. Select the text instead.', 'error');
    }
  });

  // ---------- Material form: show fields that apply to the chosen type ----------
  document.querySelectorAll('[data-material-form]').forEach(form => {
    const sel = form.querySelector('[data-material-type]');
    const sync = () => form.querySelectorAll('[data-show-for]').forEach(el => {
      el.hidden = !el.dataset.showFor.split(' ').includes(sel.value);
    });
    sel.addEventListener('change', sync);
    sync();
  });

  // ---------- Join code input ----------
  document.querySelectorAll('.xp-code-input').forEach(i => i.addEventListener('input', () => { i.value = i.value.toUpperCase().replace(/[^A-Z0-9]/g, ''); }));

  // =====================================================================
  //  Algorithm visualizer: every algorithm is turned into a list of frames
  //  { arr, mark: {index: 'compare'|'swap'|'sorted'|'found'|'range'|'mid'|'dim'}, msg }
  //  and the player steps through them. Stack / queue are interactive instead.
  // =====================================================================
  const randomArray = (n, sorted) => {
    const a = Array.from({ length: n }, () => 5 + Math.floor(Math.random() * 95));
    return sorted ? a.sort((x, y) => x - y) : a;
  };

  const ALGOS = {
    'bubble-sort': { sorted: false, run(a) {
      const f = []; const done = new Set(); a = a.slice();
      for (let i = 0; i < a.length - 1; i++) {
        let swapped = false;
        for (let j = 0; j < a.length - 1 - i; j++) {
          f.push(frame(a, { [j]: 'compare', [j + 1]: 'compare' }, done, `Compare ${a[j]} and ${a[j + 1]}`));
          if (a[j] > a[j + 1]) {
            [a[j], a[j + 1]] = [a[j + 1], a[j]]; swapped = true;
            f.push(frame(a, { [j]: 'swap', [j + 1]: 'swap' }, done, `${a[j + 1]} > ${a[j]}, swap them`));
          }
        }
        done.add(a.length - 1 - i);
        f.push(frame(a, {}, done, `${a[a.length - 1 - i]} has bubbled to its final place`));
        if (!swapped) { for (let k = 0; k < a.length; k++) done.add(k); f.push(frame(a, {}, done, 'No swaps in this pass, so the array is sorted')); return f; }
      }
      for (let k = 0; k < a.length; k++) done.add(k);
      f.push(frame(a, {}, done, 'Sorted!'));
      return f;
    } },
    'selection-sort': { sorted: false, run(a) {
      const f = []; const done = new Set(); a = a.slice();
      for (let i = 0; i < a.length; i++) {
        let min = i;
        for (let j = i + 1; j < a.length; j++) {
          f.push(frame(a, { [min]: 'mid', [j]: 'compare' }, done, `Smallest so far: ${a[min]}, checking ${a[j]}`));
          if (a[j] < a[min]) min = j;
        }
        if (min !== i) { [a[i], a[min]] = [a[min], a[i]]; f.push(frame(a, { [i]: 'swap', [min]: 'swap' }, done, `Move ${a[i]} to position ${i}`)); }
        done.add(i);
        f.push(frame(a, {}, done, `Position ${i} is final`));
      }
      f.push(frame(a, {}, done, 'Sorted!'));
      return f;
    } },
    'insertion-sort': { sorted: false, run(a) {
      const f = []; a = a.slice(); const done = new Set([0]);
      for (let i = 1; i < a.length; i++) {
        let j = i;
        f.push(frame(a, { [i]: 'mid' }, done, `Insert ${a[i]} into the sorted part on the left`));
        while (j > 0 && a[j - 1] > a[j]) {
          f.push(frame(a, { [j - 1]: 'compare', [j]: 'compare' }, done, `${a[j - 1]} > ${a[j]}, shift left`));
          [a[j - 1], a[j]] = [a[j], a[j - 1]];
          f.push(frame(a, { [j - 1]: 'swap', [j]: 'swap' }, done, 'Swapped'));
          j--;
        }
        for (let k = 0; k <= i; k++) done.add(k);
        f.push(frame(a, {}, done, `First ${i + 1} items are sorted`));
      }
      f.push(frame(a, {}, done, 'Sorted!'));
      return f;
    } },
    'linear-search': { sorted: false, target: true, run(a, target) {
      const f = [];
      for (let i = 0; i < a.length; i++) {
        const dim = {}; for (let k = 0; k < i; k++) dim[k] = 'dim';
        f.push(frame(a, Object.assign(dim, { [i]: 'compare' }), null, `Is a[${i}] = ${a[i]} equal to ${target}?`));
        if (a[i] === target) { f.push(frame(a, { [i]: 'found' }, null, `Found ${target} at index ${i} after ${i + 1} checks`)); return f; }
      }
      f.push(frame(a, Object.fromEntries(a.map((_, k) => [k, 'dim'])), null, `${target} is not in the array (${a.length} checks)`));
      return f;
    } },
    'binary-search': { sorted: true, target: true, run(a, target) {
      const f = []; let lo = 0; let hi = a.length - 1; let steps = 0;
      while (lo <= hi) {
        const mid = Math.floor((lo + hi) / 2); steps++;
        const m = {};
        a.forEach((_, k) => { m[k] = (k < lo || k > hi) ? 'dim' : 'range'; });
        m[mid] = 'mid';
        f.push(frame(a, m, null, `Search [${lo}..${hi}], middle a[${mid}] = ${a[mid]}`));
        if (a[mid] === target) { f.push(frame(a, { [mid]: 'found' }, null, `Found ${target} at index ${mid} in ${steps} steps`)); return f; }
        if (a[mid] < target) { lo = mid + 1; f.push(frame(a, m, null, `${a[mid]} < ${target}, discard the left half`)); }
        else { hi = mid - 1; f.push(frame(a, m, null, `${a[mid]} > ${target}, discard the right half`)); }
      }
      f.push(frame(a, Object.fromEntries(a.map((_, k) => [k, 'dim'])), null, `${target} is not in the array (${steps} steps)`));
      return f;
    } }
  };

  function frame(arr, mark, doneSet, msg) {
    const m = Object.assign({}, mark);
    if (doneSet) doneSet.forEach(i => { if (!m[i]) m[i] = 'sorted'; });
    return { arr: arr.slice(), mark: m, msg };
  }

  function buildArrayViz(root, key) {
    const algo = ALGOS[key];
    const stage = root.querySelector('[data-viz-stage]');
    const controls = root.querySelector('[data-viz-controls]');
    const status = root.querySelector('[data-viz-status]');
    let arr; let target; let frames = []; let idx = 0; let timer = null;

    controls.innerHTML =
      '<button type="button" class="btn btn-sm btn-primary" data-act="play">' + sprite('play') + ' <span>Play</span></button>' +
      '<button type="button" class="btn btn-sm btn-outline-secondary" data-act="back" aria-label="Step back">&lsaquo; Step</button>' +
      '<button type="button" class="btn btn-sm btn-outline-secondary" data-act="fwd" aria-label="Step forward">Step &rsaquo;</button>' +
      '<button type="button" class="btn btn-sm btn-ghost" data-act="new">New array</button>' +
      (algo.target ? '<label class="xp-viz-field">Find <input type="number" class="form-control form-control-sm" data-target min="1" max="999"></label>' : '') +
      '<label class="xp-viz-field ms-auto">Speed <input type="range" min="1" max="10" value="5" data-speed aria-label="Speed"></label>' +
      '<span class="xp-viz-step" data-stepno></span>';

    const playBtn = controls.querySelector('[data-act="play"]');
    const speed = controls.querySelector('[data-speed]');
    const targetInput = controls.querySelector('[data-target]');
    const stepNo = controls.querySelector('[data-stepno]');
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function setup(fresh) {
      if (fresh) {
        arr = randomArray(window.innerWidth < 576 ? 10 : 14, algo.sorted);
        if (algo.target) {
          target = Math.random() < 0.8 ? arr[Math.floor(Math.random() * arr.length)] : 100;
          targetInput.value = target;
        }
      }
      frames = [{ arr: arr.slice(), mark: {}, msg: algo.target ? `Looking for ${target}. Press play.` : 'Press play to start.' }].concat(algo.run(arr, target));
      idx = 0;
      render();
    }

    function render() {
      const fr = frames[idx];
      const max = Math.max.apply(null, fr.arr);
      stage.innerHTML = fr.arr.map((v, i) =>
        '<div class="xp-bar-col ' + (fr.mark[i] ? 'is-' + fr.mark[i] : '') + '">' +
        '<div class="xp-bar-fill" style="height:' + Math.max(8, Math.round(v / max * 100)) + '%"></div>' +
        '<span class="xp-bar-val">' + v + '</span><span class="xp-bar-idx">' + i + '</span></div>').join('');
      status.textContent = fr.msg;
      stepNo.textContent = idx + ' / ' + (frames.length - 1);
    }

    function stop() { clearInterval(timer); timer = null; playBtn.querySelector('span').textContent = idx >= frames.length - 1 ? 'Replay' : 'Play'; }
    function play() {
      if (idx >= frames.length - 1) { idx = 0; render(); }
      playBtn.querySelector('span').textContent = 'Pause';
      timer = setInterval(() => {
        if (idx >= frames.length - 1) return stop();
        idx++; render();
      }, reduce ? 900 : 1100 - speed.value * 100);
    }

    controls.addEventListener('click', e => {
      const b = e.target.closest('[data-act]');
      if (!b) return;
      const act = b.dataset.act;
      if (act === 'play') { timer ? stop() : play(); return; }
      stop();
      if (act === 'fwd' && idx < frames.length - 1) idx++;
      if (act === 'back' && idx > 0) idx--;
      if (act === 'new') return setup(true);
      render();
      stop();
    });
    speed.addEventListener('change', () => { if (timer) { stop(); play(); } });
    if (targetInput) targetInput.addEventListener('change', () => { stop(); target = parseInt(targetInput.value, 10) || 0; setup(false); });
    setup(true);
  }

  function buildStructureViz(root, kind) {
    const stage = root.querySelector('[data-viz-stage]');
    const controls = root.querySelector('[data-viz-controls]');
    const status = root.querySelector('[data-viz-status]');
    const isStack = kind === 'stack';
    let items = [12, 27, 8];
    const CAP = 8;

    controls.innerHTML =
      '<label class="xp-viz-field">Value <input type="number" class="form-control form-control-sm" data-val value="42" min="0" max="999"></label>' +
      '<button type="button" class="btn btn-sm btn-primary" data-act="add">' + (isStack ? 'Push' : 'Enqueue') + '</button>' +
      '<button type="button" class="btn btn-sm btn-outline-secondary" data-act="remove">' + (isStack ? 'Pop' : 'Dequeue') + '</button>' +
      '<button type="button" class="btn btn-sm btn-ghost" data-act="peek">Peek</button>' +
      '<span class="xp-viz-step ms-auto">size ' + '<b data-size></b> / ' + CAP + '</span>';

    function render(flash) {
      stage.className = 'xp-viz-stage ' + (isStack ? 'is-stack' : 'is-queue');
      stage.innerHTML = items.length ? items.map((v, i) => {
        const end = isStack ? i === items.length - 1 : (i === 0 ? 'front' : (i === items.length - 1 ? 'rear' : ''));
        const label = isStack ? (end ? 'top' : '') : end;
        return '<div class="xp-cell' + (flash === i ? ' is-new' : '') + (label ? ' is-end' : '') + '"><span>' + v + '</span>' + (label ? '<small>' + label + '</small>' : '') + '</div>';
      }).join('') : '<div class="xp-viz-empty">empty</div>';
      controls.querySelector('[data-size]').textContent = items.length;
    }

    controls.addEventListener('click', e => {
      const b = e.target.closest('[data-act]');
      if (!b) return;
      const input = controls.querySelector('[data-val]');
      if (b.dataset.act === 'add') {
        if (items.length >= CAP) { status.textContent = 'Overflow: the structure is full (capacity ' + CAP + ').'; return; }
        const v = parseInt(input.value, 10);
        if (isNaN(v)) { status.textContent = 'Type a number first.'; return; }
        items.push(v);
        status.textContent = (isStack ? 'push(' : 'enqueue(') + v + '): added at the ' + (isStack ? 'top' : 'rear') + '. O(1)';
        input.value = Math.floor(Math.random() * 99) + 1;
        render(items.length - 1);
      } else if (b.dataset.act === 'remove') {
        if (!items.length) { status.textContent = 'Underflow: nothing to remove.'; return; }
        const v = isStack ? items.pop() : items.shift();
        status.textContent = (isStack ? 'pop() returned ' : 'dequeue() returned ') + v + ' from the ' + (isStack ? 'top (last in, first out)' : 'front (first in, first out)') + '. O(1)';
        render();
      } else {
        status.textContent = items.length ? 'peek() = ' + (isStack ? items[items.length - 1] : items[0]) + ' (nothing removed)' : 'The structure is empty.';
      }
    });
    status.textContent = isStack ? 'A stack adds and removes at the top (LIFO).' : 'A queue adds at the rear and removes from the front (FIFO).';
    render();
  }

  // =====================================================================
  //  Graphs: shared drawing, the teacher's graph editor, and BFS / DFS.
  //  Graph JSON: { nodes:[{id,x,y}], edges:[[a,b]], directed, start }  (canvas 600 x 360)
  // =====================================================================
  const GW = 600, GH = 360, R = 19;
  const SVGNS = 'http://www.w3.org/2000/svg';
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  const SAMPLE_GRAPH = {
    nodes: [
      { id: 'A', x: 80, y: 180 }, { id: 'B', x: 200, y: 80 }, { id: 'C', x: 200, y: 280 }, { id: 'D', x: 330, y: 50 },
      { id: 'E', x: 330, y: 180 }, { id: 'F', x: 330, y: 310 }, { id: 'G', x: 460, y: 120 }, { id: 'H', x: 520, y: 260 }
    ],
    edges: [['A', 'B'], ['A', 'C'], ['B', 'D'], ['B', 'E'], ['C', 'E'], ['C', 'F'], ['D', 'G'], ['E', 'G'], ['F', 'H'], ['G', 'H']],
    directed: false,
    start: 'A'
  };

  function parseGraph(text) {
    try {
      const g = JSON.parse(text);
      if (g && Array.isArray(g.nodes) && g.nodes.length) {
        return { nodes: g.nodes, edges: Array.isArray(g.edges) ? g.edges : [], directed: !!g.directed, start: g.start || g.nodes[0].id };
      }
    } catch (e) { /* fall through */ }
    return null;
  }

  /** Adjacency lists, neighbours sorted so every run is predictable. */
  function adjacency(g) {
    const adj = {};
    g.nodes.forEach(n => { adj[n.id] = []; });
    g.edges.forEach(([a, b]) => {
      if (!adj[a] || !adj[b]) return;
      adj[a].push(b);
      if (!g.directed) adj[b].push(a);
    });
    Object.keys(adj).forEach(k => adj[k].sort((x, y) => x.localeCompare(y, undefined, { numeric: true })));
    return adj;
  }

  /** Line between two node centres, shortened so arrows stop at the circle edge. */
  function edgeLine(a, b, directed) {
    const dx = b.x - a.x, dy = b.y - a.y, len = Math.hypot(dx, dy) || 1;
    const ux = dx / len, uy = dy / len, pad = directed ? R + 5 : R;
    return { x1: a.x + ux * R, y1: a.y + uy * R, x2: b.x - ux * pad, y2: b.y - uy * pad };
  }

  /** Draws the graph into an <svg>. opts: nodeClass(id), edgeClass(a,b), badge(id), selected */
  function drawGraph(svg, g, opts) {
    opts = opts || {};
    const pos = {};
    g.nodes.forEach(n => { pos[n.id] = n; });
    const markerId = 'xp-arrow-' + (svg.dataset.uid || (svg.dataset.uid = Math.random().toString(36).slice(2, 8)));
    let html = '<defs><marker id="' + markerId + '" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse">' +
      '<path d="M0 0L10 5L0 10z" class="xp-g-arrow"/></marker></defs>';
    g.edges.forEach(([a, b]) => {
      if (!pos[a] || !pos[b]) return;
      const l = edgeLine(pos[a], pos[b], g.directed);
      const cls = opts.edgeClass ? opts.edgeClass(a, b) : '';
      html += '<line class="xp-g-edge ' + cls + '" data-edge="' + esc(a) + '|' + esc(b) + '" x1="' + l.x1 + '" y1="' + l.y1 + '" x2="' + l.x2 + '" y2="' + l.y2 + '"' +
        (g.directed ? ' marker-end="url(#' + markerId + ')"' : '') + '/>';
    });
    g.nodes.forEach(n => {
      const cls = (opts.nodeClass ? opts.nodeClass(n.id) : '') + (opts.selected === n.id ? ' is-selected' : '') + (g.start === n.id ? ' is-start' : '');
      const badge = opts.badge ? opts.badge(n.id) : '';
      html += '<g class="xp-g-node ' + cls + '" data-node="' + esc(n.id) + '" transform="translate(' + n.x + ' ' + n.y + ')" tabindex="-1">' +
        '<circle r="' + R + '"/><text dy=".35em">' + esc(n.id) + '</text>' +
        (badge !== '' ? '<text class="xp-g-badge" dy="' + (R + 15) + '">' + esc(badge) + '</text>' : '') + '</g>';
    });
    svg.innerHTML = html;
  }

  /** Converts a pointer event to canvas coordinates. */
  function svgPoint(svg, e) {
    const r = svg.getBoundingClientRect();
    return { x: (e.clientX - r.left) / r.width * GW, y: (e.clientY - r.top) / r.height * GH };
  }

  // ---------- Teacher: graph editor ----------
  document.querySelectorAll('[data-graph-editor]').forEach(ed => {
    const svg = ed.querySelector('[data-ge-canvas]');
    const out = ed.querySelector('[data-ge-value]');
    const dirBox = ed.querySelector('[data-ge-directed]');
    const startSel = ed.querySelector('[data-ge-start]');
    const help = ed.querySelector('[data-ge-help]');
    const field = ed.closest('[data-graph-field]');
    const form = ed.closest('form');
    const vizSel = form ? form.querySelector('select[name="meta[visualizer]"]') : null;
    let g = parseGraph(out.value) || { nodes: [], edges: [], directed: false, start: '' };
    let mode = 'build';
    let selected = null;
    let drag = null;

    const has = id => g.nodes.some(n => n.id === id);
    function nextId() {
      const letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
      for (let i = 0; i < 99; i++) { const id = i < 26 ? letters[i] : 'N' + (i - 25); if (!has(id)) return id; }
      return null;
    }
    function edgeIndex(a, b) {
      return g.edges.findIndex(([x, y]) => (x === a && y === b) || (!g.directed && x === b && y === a));
    }
    function save() {
      if (g.start && !has(g.start)) g.start = '';
      if (!g.start && g.nodes.length) g.start = g.nodes[0].id;
      out.value = g.nodes.length ? JSON.stringify(g) : '';
      startSel.innerHTML = g.nodes.map(n => '<option' + (n.id === g.start ? ' selected' : '') + '>' + esc(n.id) + '</option>').join('');
      startSel.disabled = !g.nodes.length;
      dirBox.checked = g.directed;
      drawGraph(svg, g, { selected: selected });
    }
    function say(msg) { help.textContent = msg; }

    svg.addEventListener('pointerdown', e => {
      const node = e.target.closest('[data-node]');
      if (!node) return;
      const n = g.nodes.find(x => x.id === node.dataset.node);
      drag = { n: n, moved: false, x0: e.clientX, y0: e.clientY };
      svg.setPointerCapture(e.pointerId);
    });
    svg.addEventListener('pointermove', e => {
      if (!drag || mode !== 'build') return;
      if (!drag.moved && Math.hypot(e.clientX - drag.x0, e.clientY - drag.y0) < 5) return;
      drag.moved = true;
      const p = svgPoint(svg, e);
      drag.n.x = Math.round(Math.max(R + 1, Math.min(GW - R - 1, p.x)));
      drag.n.y = Math.round(Math.max(R + 1, Math.min(GH - R - 1, p.y)));
      drawGraph(svg, g, { selected: selected });
    });
    svg.addEventListener('pointerup', e => {
      const wasDrag = drag && drag.moved;
      const dragged = drag;
      drag = null;
      if (wasDrag) { save(); return; }
      const nodeEl = e.target.closest('[data-node]');
      const edgeEl = e.target.closest('[data-edge]');
      if (mode === 'delete') {
        if (nodeEl) {
          const id = nodeEl.dataset.node;
          g.nodes = g.nodes.filter(n => n.id !== id);
          g.edges = g.edges.filter(([a, b]) => a !== id && b !== id);
          say('Deleted node ' + id + ' and its edges.');
        } else if (edgeEl) {
          const [a, b] = edgeEl.dataset.edge.split('|');
          g.edges.splice(edgeIndex(a, b), 1);
          say('Deleted edge ' + a + (g.directed ? ' → ' : ' – ') + b + '.');
        }
        return save();
      }
      if (nodeEl && dragged) {
        const id = nodeEl.dataset.node;
        if (!selected) { selected = id; say('Now click another node to connect it to ' + id + ' (click ' + id + ' again to cancel).'); }
        else if (selected === id) { selected = null; say('Selection cleared.'); }
        else {
          const i = edgeIndex(selected, id);
          if (i >= 0) { g.edges.splice(i, 1); say('Removed edge ' + selected + ' – ' + id + '.'); }
          else if (g.edges.length >= 80) say('A graph can have at most 80 edges.');
          else { g.edges.push([selected, id]); say('Connected ' + selected + (g.directed ? ' → ' : ' – ') + id + '.'); }
          selected = null;
        }
        return save();
      }
      if (!nodeEl && !edgeEl) {
        if (selected) { selected = null; say('Selection cleared.'); return save(); }
        if (g.nodes.length >= 30) { say('A graph can have at most 30 nodes.'); return; }
        const id = nextId();
        const p = svgPoint(svg, e);
        g.nodes.push({ id: id, x: Math.round(Math.max(R + 1, Math.min(GW - R - 1, p.x))), y: Math.round(Math.max(R + 1, Math.min(GH - R - 1, p.y))) });
        say('Added node ' + id + '. Click a node, then another, to connect them.');
        save();
      }
    });

    ed.querySelectorAll('[data-ge-mode]').forEach(b => b.addEventListener('click', () => {
      mode = b.dataset.geMode;
      selected = null;
      ed.querySelectorAll('[data-ge-mode]').forEach(x => { x.classList.toggle('active', x === b); x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
      svg.classList.toggle('is-deleting', mode === 'delete');
      say(mode === 'delete' ? 'Click a node or an edge to delete it.' : 'Click empty space to add a node; click two nodes to connect them; drag to move.');
      save();
    }));
    dirBox.addEventListener('change', () => { g.directed = dirBox.checked; save(); });
    startSel.addEventListener('change', () => { g.start = startSel.value; save(); });
    ed.querySelector('[data-ge-sample]').addEventListener('click', () => {
      if (g.nodes.length && !confirm('Replace the current graph with the sample graph?')) return;
      g = JSON.parse(JSON.stringify(SAMPLE_GRAPH)); selected = null; save();
    });
    ed.querySelector('[data-ge-clear]').addEventListener('click', () => {
      if (g.nodes.length && !confirm('Remove every node and edge?')) return;
      g = { nodes: [], edges: [], directed: g.directed, start: '' }; selected = null; save();
    });

    // only show the editor when a graph visualizer is chosen
    function syncVisibility() { if (vizSel) field.hidden = !['bfs', 'dfs'].includes(vizSel.value); }
    if (vizSel) vizSel.addEventListener('change', syncVisibility);
    syncVisibility();
    save();
  });

  // ---------- BFS / DFS: frames ----------
  const GRAPH_CODE = {
    bfs: ['BFS(G, s):', '  queue ← [s];  visited ← {s}', '  while queue is not empty:', '    u ← queue.dequeue()', '    for each neighbour v of u:',
      '      if v not in visited:', '        visited.add(v);  queue.enqueue(v)'],
    dfs: ['DFS(G, s):', '  stack ← [s]', '  while stack is not empty:', '    u ← stack.pop()', '    if u in visited: continue',
      '    visited.add(u)', '    for each neighbour v of u (reversed):', '      if v not in visited: stack.push(v)']
  };

  function graphFrames(kind, g, start) {
    const adj = adjacency(g);
    const frames = [];
    const visited = new Set();
    const order = [];
    const level = {};
    const tree = new Set();
    const ek = (a, b) => a + '|' + b;
    const snap = (line, msg, extra) => frames.push(Object.assign({
      line: line, msg: msg, visited: new Set(visited), order: order.slice(), level: Object.assign({}, level), tree: new Set(tree),
      current: null, check: null, list: []
    }, extra));

    if (kind === 'bfs') {
      const queue = [start];
      visited.add(start); level[start] = 0;
      snap(1, 'Start at ' + start + ': put it in the queue and mark it visited.', { list: queue.slice(), current: null });
      while (queue.length) {
        snap(2, 'The queue is not empty, so keep going.', { list: queue.slice() });
        const u = queue.shift();
        order.push(u);
        snap(3, 'Dequeue ' + u + ' (distance ' + level[u] + ' from ' + start + ').', { list: queue.slice(), current: u });
        for (const v of adj[u]) {
          snap(4, 'Look at neighbour ' + v + ' of ' + u + '.', { list: queue.slice(), current: u, check: [u, v] });
          if (!visited.has(v)) {
            visited.add(v); level[v] = level[u] + 1; tree.add(ek(u, v));
            queue.push(v);
            snap(6, v + ' is new: mark it visited and enqueue it (distance ' + level[v] + ').', { list: queue.slice(), current: u, check: [u, v] });
          } else {
            snap(5, v + ' was already visited, skip it.', { list: queue.slice(), current: u, check: [u, v] });
          }
        }
      }
      snap(2, 'Queue is empty. BFS visited ' + order.length + ' of ' + g.nodes.length + ' nodes in level order: ' + order.join(' → '), { list: [], done: true });
    } else {
      const stack = [start];
      const parent = {};
      snap(1, 'Start at ' + start + ': push it on the stack.', { list: stack.slice() });
      while (stack.length) {
        snap(2, 'The stack is not empty, so keep going.', { list: stack.slice() });
        const u = stack.pop();
        snap(3, 'Pop ' + u + ' from the top of the stack.', { list: stack.slice(), current: u });
        if (visited.has(u)) { snap(4, u + ' was already visited, skip it.', { list: stack.slice(), current: u }); continue; }
        visited.add(u); order.push(u);
        if (parent[u] !== undefined) tree.add(ek(parent[u], u));
        snap(5, 'Visit ' + u + ' (visit #' + order.length + ').', { list: stack.slice(), current: u });
        for (const v of adj[u].slice().reverse()) {
          if (!visited.has(v)) {
            stack.push(v);
            parent[v] = u;   // the latest push is the copy popped first, so its pusher is the tree parent
            snap(7, 'Push unvisited neighbour ' + v + '.', { list: stack.slice(), current: u, check: [u, v] });
          } else {
            snap(6, 'Neighbour ' + v + ' is already visited.', { list: stack.slice(), current: u, check: [u, v] });
          }
        }
      }
      snap(2, 'Stack is empty. DFS visited ' + order.length + ' of ' + g.nodes.length + ' nodes: ' + order.join(' → '), { list: [], done: true });
    }
    return frames;
  }

  // ---------- BFS / DFS: player ----------
  function buildGraphViz(root, kind) {
    const g = parseGraph(root.dataset.graph || '') || JSON.parse(JSON.stringify(SAMPLE_GRAPH));
    const stage = root.querySelector('[data-viz-stage]');
    const controls = root.querySelector('[data-viz-controls]');
    const status = root.querySelector('[data-viz-status]');
    const listName = kind === 'bfs' ? 'Queue' : 'Stack';
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let start = g.start;
    let frames = []; let idx = 0; let timer = null;

    stage.className = 'xp-viz-stage xp-graph-stage';
    stage.innerHTML =
      '<svg class="xp-graph-svg" viewBox="0 0 ' + GW + ' ' + GH + '" role="img" aria-label="Graph"></svg>' +
      '<div class="xp-graph-side">' +
      '  <div><div class="xp-graph-label">' + listName + (kind === 'bfs' ? ' <small>front → rear</small>' : ' <small>bottom → top</small>') + '</div><div class="xp-graph-list" data-list></div></div>' +
      '  <div><div class="xp-graph-label">Visit order</div><div class="xp-graph-list is-order" data-order></div></div>' +
      '  <ol class="xp-pseudo" data-code>' + GRAPH_CODE[kind].map(l => '<li>' + esc(l) + '</li>').join('') + '</ol>' +
      '</div>';
    const svg = stage.querySelector('svg');
    const listEl = stage.querySelector('[data-list]');
    const orderEl = stage.querySelector('[data-order]');
    const codeLines = stage.querySelectorAll('[data-code] li');

    controls.innerHTML =
      '<button type="button" class="btn btn-sm btn-primary" data-act="play">' + sprite('play') + ' <span>Play</span></button>' +
      '<button type="button" class="btn btn-sm btn-outline-secondary" data-act="back" aria-label="Step back">&lsaquo; Step</button>' +
      '<button type="button" class="btn btn-sm btn-outline-secondary" data-act="fwd" aria-label="Step forward">Step &rsaquo;</button>' +
      '<button type="button" class="btn btn-sm btn-ghost" data-act="reset">Reset</button>' +
      '<label class="xp-viz-field">Start <select class="form-select form-select-sm" data-start>' +
      g.nodes.map(n => '<option' + (n.id === start ? ' selected' : '') + '>' + esc(n.id) + '</option>').join('') + '</select></label>' +
      '<label class="xp-viz-field ms-auto">Speed <input type="range" min="1" max="10" value="5" data-speed aria-label="Speed"></label>' +
      '<span class="xp-viz-step" data-stepno></span>';
    const playBtn = controls.querySelector('[data-act="play"]');
    const speed = controls.querySelector('[data-speed]');
    const startSel = controls.querySelector('[data-start]');
    const stepNo = controls.querySelector('[data-stepno]');

    function setup() {
      frames = [{ line: 0, msg: (kind === 'bfs' ? 'Breadth-first' : 'Depth-first') + ' search from ' + start + '. Press play, or click a node to start there.',
        visited: new Set(), order: [], level: {}, tree: new Set(), current: null, check: null, list: [] }].concat(graphFrames(kind, g, start));
      idx = 0;
      render();
    }

    function render() {
      const f = frames[idx];
      const listSet = new Set(f.list);
      drawGraph(svg, Object.assign({}, g, { start: start }), {
        nodeClass: id => id === f.current ? 'is-current' : (listSet.has(id) && !(kind === 'dfs' && f.visited.has(id)) ? 'is-frontier' : (f.visited.has(id) ? 'is-visited' : '')),
        edgeClass: (a, b) => {
          const isCheck = f.check && ((f.check[0] === a && f.check[1] === b) || (!g.directed && f.check[0] === b && f.check[1] === a));
          const isTree = f.tree.has(a + '|' + b) || (!g.directed && f.tree.has(b + '|' + a));
          return (isCheck ? 'is-check ' : '') + (isTree ? 'is-tree' : '');
        },
        badge: id => kind === 'bfs' && f.level[id] !== undefined ? 'd=' + f.level[id] : (kind === 'dfs' && f.order.indexOf(id) >= 0 ? '#' + (f.order.indexOf(id) + 1) : '')
      });
      listEl.innerHTML = f.list.length ? f.list.map(id => '<span>' + esc(id) + '</span>').join('') : '<em>empty</em>';
      orderEl.innerHTML = f.order.length ? f.order.map(id => '<span>' + esc(id) + '</span>').join('') : '<em>none yet</em>';
      codeLines.forEach((li, i) => li.classList.toggle('is-active', i === f.line && idx > 0));
      status.textContent = f.msg;
      stepNo.textContent = idx + ' / ' + (frames.length - 1);
    }

    function stop() { clearInterval(timer); timer = null; playBtn.querySelector('span').textContent = idx >= frames.length - 1 ? 'Replay' : 'Play'; }
    function play() {
      if (idx >= frames.length - 1) { idx = 0; render(); }
      playBtn.querySelector('span').textContent = 'Pause';
      timer = setInterval(() => { if (idx >= frames.length - 1) return stop(); idx++; render(); }, reduce ? 1100 : 1300 - speed.value * 110);
    }

    controls.addEventListener('click', e => {
      const b = e.target.closest('[data-act]');
      if (!b) return;
      if (b.dataset.act === 'play') { timer ? stop() : play(); return; }
      stop();
      if (b.dataset.act === 'fwd' && idx < frames.length - 1) idx++;
      if (b.dataset.act === 'back' && idx > 0) idx--;
      if (b.dataset.act === 'reset') idx = 0;
      render();
      stop();
    });
    speed.addEventListener('change', () => { if (timer) { stop(); play(); } });
    startSel.addEventListener('change', () => { stop(); start = startSel.value; setup(); stop(); });
    svg.addEventListener('click', e => {
      const n = e.target.closest('[data-node]');
      if (!n) return;
      stop(); start = n.dataset.node; startSel.value = start; setup(); stop();
    });
    setup();
    stop();
  }

  // ---------- "Check yourself": answer, see right/wrong + explanation, score, retry ----------
  document.querySelectorAll('[data-checkpoint]').forEach(cp => {
    const qs = [...cp.querySelectorAll('[data-cp-q]')];
    const scoreEl = cp.querySelector('[data-cp-score]');
    const end = cp.querySelector('[data-cp-end]');
    const summary = cp.querySelector('[data-cp-summary]');
    const completeBtn = cp.querySelector('[data-cp-complete]');
    let right = 0, answered = 0;

    // send the student's picks to the server, which re-grades them and stores the attempt
    async function record() {
      const url = cp.dataset.cpUrl;
      const saved = cp.querySelector('[data-cp-saved]');
      if (!url) { saved.textContent = '(Teacher preview: not saved.)'; return; }
      const answers = {};
      qs.forEach(q => { const picked = q.querySelector('.cp-opt[aria-pressed="true"]'); if (picked) answers[q.dataset.qid] = picked.dataset.cpOpt; });
      try {
        const res = await post(url, { answers: JSON.stringify(answers) });
        saved.textContent = res.ok ? 'Saved.' : (res.message || 'Could not save your score.');
      } catch (err) {
        saved.textContent = 'Could not save your score (network problem).';
      }
    }

    function finish() {
      record();
      const pct = Math.round(right / qs.length * 100);
      summary.textContent = 'You got ' + right + ' of ' + qs.length + ' (' + pct + '%). ' +
        (pct >= 80 ? 'Well done, you know this topic.' : pct >= 50 ? 'Good start. Re-read the parts you missed and try again.' : 'Worth another look: re-read the explanation above, then try again.');
      end.hidden = false;
      if (completeBtn) completeBtn.hidden = pct < 80;
    }

    cp.addEventListener('click', e => {
      const opt = e.target.closest('[data-cp-opt]');
      if (opt) {
        const q = opt.closest('[data-cp-q]');
        if (q.classList.contains('is-answered')) return;
        q.classList.add('is-answered');
        const ok = opt.dataset.cpOpt === q.dataset.answer;
        opt.classList.add(ok ? 'is-right' : 'is-wrong');
        q.querySelector('[data-cp-opt="' + q.dataset.answer + '"]').classList.add('is-right');
        q.querySelectorAll('[data-cp-opt]').forEach(b => { b.disabled = true; b.setAttribute('aria-pressed', b === opt ? 'true' : 'false'); });
        const fb = q.querySelector('[data-cp-feedback]');
        fb.querySelector('[data-cp-verdict]').textContent = ok ? 'Correct.' : 'Not quite. The answer is ' + q.dataset.answer + '.';
        fb.classList.toggle('is-right', ok);
        fb.hidden = false;
        if (ok) right++;
        answered++;
        scoreEl.textContent = right;
        if (answered === qs.length) finish();
        return;
      }
      if (e.target.closest('[data-cp-retry]')) {
        right = answered = 0; scoreEl.textContent = '0'; end.hidden = true;
        cp.querySelector('[data-cp-saved]').textContent = '';
        qs.forEach(q => {
          q.classList.remove('is-answered');
          q.querySelectorAll('[data-cp-opt]').forEach(b => { b.disabled = false; b.classList.remove('is-right', 'is-wrong'); b.removeAttribute('aria-pressed'); });
          q.querySelector('[data-cp-feedback]').hidden = true;
        });
        qs[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
      }
      if (e.target.closest('[data-cp-complete]')) {
        // reuse the page's own "Mark as complete" button so progress is saved the normal way
        const done = document.querySelector('[data-progress-url][data-done="0"]');
        if (done) done.click();
        completeBtn.hidden = true;
      }
    });
  });

  // =====================================================================
  //  Medical / pharmacy visuals (medical template "Interactive visual").
  //  Simplified teaching models with approximate values, never dosing advice.
  // =====================================================================
  const fmt = (v, d = 1) => (Math.round(v * 10 ** d) / 10 ** d).toString();
  function svgEl(tag, attrs, text) {
    const el = document.createElementNS(SVGNS, tag);
    for (const k in attrs) el.setAttribute(k, attrs[k]);
    if (text !== undefined) el.textContent = text;
    return el;
  }
  function field(label, input) {
    const wrap = document.createElement('label');
    wrap.className = 'xp-viz-field';
    wrap.append(label, input);
    return wrap;
  }
  function slider(min, max, step, value) {
    const r = document.createElement('input');
    Object.assign(r, { type: 'range', min, max, step, value });
    return r;
  }
  function button(text, cls = 'btn btn-sm btn-outline-secondary') {
    const b = document.createElement('button');
    b.type = 'button'; b.className = cls; b.textContent = text;
    return b;
  }

  // ---------- Pharmacokinetics: plasma level over time after repeated oral doses ----------
  const PK_DRUGS = {
    '': { name: 'A typical drug', dose: 500, half: 6, vd: 40, f: 1, low: 5, high: 15, tau: 8 },
    paracetamol: { name: 'Paracetamol', dose: 1000, half: 2.5, vd: 60, f: 0.9, low: 10, high: 20, tau: 6 },
    amoxicillin: { name: 'Amoxicillin', dose: 500, half: 1, vd: 20, f: 0.9, low: 2, high: 30, tau: 8 },
    theophylline: { name: 'Theophylline', dose: 300, half: 8, vd: 35, f: 1, low: 10, high: 20, tau: 12 },
  };
  const KA = 1.5;   // absorption rate per hour, same for every preset (teaching simplification)

  /** Plasma concentration (mg/L) at hour t: one-compartment oral model, doses added together. */
  function pkLevel(t, p, doseTimes) {
    const k = Math.LN2 / p.half;
    let c = 0;
    for (const td of doseTimes) {
      if (td > t) break;
      const dt = t - td;
      c += Math.abs(KA - k) < 1e-6
        ? p.f * p.dose / p.vd * KA * dt * Math.exp(-k * dt)
        : p.f * p.dose * KA / (p.vd * (KA - k)) * (Math.exp(-k * dt) - Math.exp(-KA * dt));
    }
    return c;
  }

  function buildPkViz(root) {
    const base = PK_DRUGS[root.dataset.drug] || PK_DRUGS[''];
    const stage = root.querySelector('[data-viz-stage]');
    const controls = root.querySelector('[data-viz-controls]');
    const status = root.querySelector('[data-viz-status]');
    let p = { ...base };
    let skip = false;

    const doseIn = slider(50, base.dose * 3, 50, p.dose);
    const halfIn = slider(0.5, 24, 0.5, p.half);
    const tauIn = document.createElement('select');
    tauIn.className = 'form-select form-select-sm';
    [4, 6, 8, 12, 24].forEach(h => tauIn.add(new Option('every ' + h + ' h', h, false, h === p.tau)));
    const skipIn = Object.assign(document.createElement('input'), { type: 'checkbox', className: 'form-check-input' });
    const doseOut = document.createElement('span');
    const halfOut = document.createElement('span');
    const reset = button('Reset');
    controls.append(
      field('Dose', doseIn), doseOut, field('Half-life', halfIn), halfOut, field('Give', tauIn),
      field('Miss the 3rd dose', skipIn), reset
    );
    [doseOut, halfOut].forEach(s => s.className = 'xp-viz-step');

    function draw() {
      p.dose = +doseIn.value; p.half = +halfIn.value; p.tau = +tauIn.value; skip = skipIn.checked;
      doseOut.textContent = p.dose + ' mg';
      halfOut.textContent = fmt(p.half) + ' h';
      const hours = Math.min(96, Math.max(48, Math.ceil(6 * p.half / p.tau) * p.tau));
      const doses = [];
      for (let t = 0; t < hours; t += p.tau) doses.push(t);
      const shown = doses.filter(t => !(skip && t === 2 * p.tau));
      const pts = [];
      let max = 0;
      for (let t = 0; t <= hours; t += 0.1) { const c = pkLevel(t, p, shown); pts.push([t, c]); max = Math.max(max, c); }

      const W = 640, H = 280, L = 46, R = 12, T = 24, B = 34;
      const yMax = Math.max(p.high * 1.4, max * 1.1);
      const x = t => L + (W - L - R) * t / hours;
      const y = c => T + (H - T - B) * (1 - c / yMax);
      const svg = svgEl('svg', { viewBox: `0 0 ${W} ${H}`, role: 'img', 'aria-label': `Blood level of ${p.name} over ${hours} hours` });
      svg.append(
        svgEl('rect', { x: L, y: y(yMax), width: W - L - R, height: y(p.high) - y(yMax), class: 'pk-zone-high' }),
        svgEl('rect', { x: L, y: y(p.high), width: W - L - R, height: y(p.low) - y(p.high), class: 'pk-zone-ok' }),
        svgEl('text', { x: W - R - 6, y: y(p.high) - 6, 'text-anchor': 'end', class: 'viz-label is-warn' }, 'Too high: side effects'),
        svgEl('text', { x: W - R - 6, y: y(p.high) + 16, 'text-anchor': 'end', class: 'viz-label is-ok' }, 'Works: therapeutic range'),
        svgEl('text', { x: L + 8, y: H - B - 8, class: 'viz-label' }, 'Too low: no effect'),
      );
      for (let i = 0; i <= 4; i++) {
        const c = yMax * i / 4;
        svg.append(svgEl('line', { x1: L, x2: W - R, y1: y(c), y2: y(c), class: 'viz-grid' }),
                   svgEl('text', { x: L - 6, y: y(c) + 4, 'text-anchor': 'end', class: 'viz-tick' }, fmt(c, 0)));
      }
      const step = hours > 48 ? 12 : 6;
      for (let t = 0; t <= hours; t += step) svg.append(svgEl('text', { x: x(t), y: H - B + 24, 'text-anchor': 'middle', class: 'viz-tick' }, t + 'h'));
      svg.append(svgEl('text', { x: 4, y: 12, class: 'viz-tick' }, 'Blood level (mg/L)'));
      doses.forEach(t => {
        const missed = skip && t === 2 * p.tau;
        svg.append(svgEl('path', { d: `M${x(t)} ${H - B} l-5 9 h10 z`, class: missed ? 'pk-dose is-missed' : 'pk-dose' }));
      });
      svg.append(svgEl('polyline', { points: pts.map(([t, c]) => `${fmt(x(t))},${fmt(y(c))}`).join(' '), class: 'viz-curve' }));
      stage.replaceChildren(svg);

      // peak and trough in the last full dosing interval (close to steady state)
      const last = shown[shown.length - 1] - p.tau;
      const inLast = pts.filter(([t]) => t >= last && t <= last + p.tau).map(([, c]) => c);
      const peak = Math.max(...inLast), trough = Math.min(...inLast);
      let msg;
      if (trough < p.low && peak > p.high) msg = 'The level swings too much: try a smaller dose more often.';
      else if (peak > p.high) msg = 'The level rises above the safe range: lower the dose or give it less often.';
      else if (trough < p.low) msg = 'The level falls below the working range before the next dose: give it more often.';
      else msg = 'The level stays inside the working range.';
      status.textContent = `${p.name}: peak ${fmt(peak)} mg/L, lowest ${fmt(trough)} mg/L. ${msg} Steady state comes after about 5 half-lives (≈ ${fmt(5 * p.half, 0)} h).`;
    }
    [doseIn, halfIn, tauIn, skipIn].forEach(el => el.addEventListener('input', draw));
    reset.addEventListener('click', () => {
      p = { ...base }; doseIn.value = p.dose; halfIn.value = p.half; tauIn.value = p.tau; skipIn.checked = false; draw();
    });
    draw();
  }

  // ---------- Dose-response: effect against drug concentration (log scale) ----------
  function buildDoseResponseViz(root) {
    const stage = root.querySelector('[data-viz-stage]');
    const controls = root.querySelector('[data-viz-controls]');
    const status = root.querySelector('[data-viz-status]');
    const ec50In = slider(-1, 2, 0.05, 1);   // log10 of EC50
    const ec50Out = Object.assign(document.createElement('span'), { className: 'xp-viz-step' });
    const partialIn = Object.assign(document.createElement('input'), { type: 'checkbox', className: 'form-check-input' });
    const antIn = document.createElement('select');
    antIn.className = 'form-select form-select-sm';
    [['none', 'No antagonist'], ['competitive', 'Competitive antagonist'], ['non', 'Non-competitive antagonist']]
      .forEach(([v, l]) => antIn.add(new Option(l, v)));
    const amtIn = slider(0, 2, 0.05, 1);   // log10(1 + [B]/KB) - like amount
    controls.append(field('EC50', ec50In), ec50Out, field('Show partial agonist', partialIn), field('Add', antIn), field('Antagonist amount', amtIn));

    function draw() {
      const ec50 = 10 ** +ec50In.value;
      const ratio = 10 ** +amtIn.value;   // 1 + [B]/KB
      const ant = antIn.value;
      amtIn.disabled = ant === 'none';
      ec50Out.textContent = fmt(ec50, ec50 < 1 ? 2 : 1) + ' nM';
      const W = 640, H = 280, L = 46, R = 26, T = 14, B = 40, lo = -2, hi = 3;
      const x = lc => L + (W - L - R) * (lc - lo) / (hi - lo);
      const y = e => T + (H - T - B) * (1 - e / 100);
      const curve = (emax, e50) => {
        const pts = [];
        for (let lc = lo; lc <= hi + 1e-9; lc += 0.05) { const c = 10 ** lc; pts.push(`${fmt(x(lc))},${fmt(y(emax * c / (c + e50)))}`); }
        return pts.join(' ');
      };
      const svg = svgEl('svg', { viewBox: `0 0 ${W} ${H}`, role: 'img', 'aria-label': 'Dose-response curves' });
      for (let e = 0; e <= 100; e += 25) {
        svg.append(svgEl('line', { x1: L, x2: W - R, y1: y(e), y2: y(e), class: e === 50 ? 'viz-grid is-mid' : 'viz-grid' }),
                   svgEl('text', { x: L - 6, y: y(e) + 4, 'text-anchor': 'end', class: 'viz-tick' }, e + '%'));
      }
      for (let lc = lo; lc <= hi; lc++) svg.append(svgEl('text', { x: x(lc), y: H - B + 20, 'text-anchor': 'middle', class: 'viz-tick' }, (10 ** lc).toString()));
      svg.append(svgEl('text', { x: W - R, y: H - 4, 'text-anchor': 'end', class: 'viz-tick' }, 'drug concentration (nM, log scale)'));
      svg.append(svgEl('polyline', { points: curve(100, ec50), class: 'viz-curve' }));
      svg.append(svgEl('line', { x1: x(Math.log10(ec50)), x2: x(Math.log10(ec50)), y1: y(50), y2: y(0), class: 'viz-marker' }));
      const legend = [['viz-curve', 'Full agonist']];
      let msg = `EC50 is the concentration that gives half the maximum effect. A lower EC50 means a more potent drug.`;
      if (partialIn.checked) {
        svg.append(svgEl('polyline', { points: curve(50, ec50), class: 'viz-curve is-partial' }));
        legend.push(['viz-curve is-partial', 'Partial agonist']);
        msg = 'A partial agonist binds just as well (same EC50) but can never reach 100% effect: lower efficacy, not lower potency.';
      }
      if (ant === 'competitive') {
        svg.append(svgEl('polyline', { points: curve(100, ec50 * ratio), class: 'viz-curve is-ant' }));
        legend.push(['viz-curve is-ant', 'Agonist + antagonist']);
        msg = `Competitive antagonist: the curve moves ${fmt(ratio, 1)}× to the right. Enough agonist still reaches 100%, so it can be overcome.`;
      } else if (ant === 'non') {
        const emax = 100 / ratio;
        svg.append(svgEl('polyline', { points: curve(emax, ec50), class: 'viz-curve is-ant' }));
        legend.push(['viz-curve is-ant', 'Agonist + antagonist']);
        msg = `Non-competitive antagonist: the maximum effect falls to ${fmt(emax, 0)}%. Adding more agonist cannot overcome it.`;
      }
      legend.forEach(([cls, text], i) => {
        svg.append(svgEl('line', { x1: L + 12, x2: L + 34, y1: T + 10 + i * 18, y2: T + 10 + i * 18, class: cls }),
                   svgEl('text', { x: L + 40, y: T + 14 + i * 18, class: 'viz-label' }, text));
      });
      stage.replaceChildren(svg);
      status.textContent = msg;
    }
    [ec50In, partialIn, antIn, amtIn].forEach(el => el.addEventListener('input', draw));
    draw();
  }

  // ---------- ADME: a tablet's journey, step by step ----------
  const ADME_PLACES = {
    mouth: [70, 46, 'Mouth'], stomach: [70, 136, 'Stomach'], gut: [70, 226, 'Small intestine'],
    liver: [270, 226, 'Liver'], heart: [270, 96, 'Heart & blood'], tissue: [470, 46, 'Target tissue'],
    kidney: [470, 226, 'Kidneys'], out: [600, 226, 'Urine'],
  };
  const ADME_STEPS = [
    ['mouth', 'A', 'Swallowed', 'The tablet is swallowed with water.'],
    ['stomach', 'A', 'Dissolves', 'The tablet breaks apart and the drug dissolves in the stomach fluid.'],
    ['gut', 'A', 'Absorption', 'Most of the drug passes through the wall of the small intestine into the blood.'],
    ['liver', 'M', 'First-pass effect', 'Blood from the gut reaches the liver first. Some drug is broken down here, so less than 100% of an oral dose reaches the body (bioavailability).'],
    ['heart', 'D', 'Distribution', 'The heart pumps the rest of the drug through the blood to the whole body. Some of it binds to plasma proteins.'],
    ['tissue', 'D', 'Reaches its target', 'Free drug leaves the blood, binds to its receptors and produces its effect.'],
    ['liver', 'M', 'Metabolism', 'On later trips through the liver, enzymes such as CYP450 change the drug into metabolites that dissolve in water more easily.'],
    ['kidney', 'E', 'Excretion', 'The kidneys filter the drug and its metabolites out of the blood.'],
    ['out', 'E', 'Leaves the body', 'They leave in the urine. The half-life is the time it takes for the blood level to fall by half.'],
  ];
  const ADME_NAMES = { A: 'Absorption', D: 'Distribution', M: 'Metabolism', E: 'Excretion' };

  function buildAdmeViz(root) {
    const stage = root.querySelector('[data-viz-stage]');
    const controls = root.querySelector('[data-viz-controls]');
    const status = root.querySelector('[data-viz-status]');
    const W = 660, H = 280;
    const svg = svgEl('svg', { viewBox: `0 0 ${W} ${H}`, role: 'img', 'aria-label': 'Journey of a drug through the body' });
    const pathLayer = svgEl('g', {});
    const nodes = {};
    svg.append(pathLayer);
    for (const [key, [cx, cy, label]] of Object.entries(ADME_PLACES)) {
      const g = svgEl('g', { class: 'adme-node' });
      g.append(svgEl('circle', { cx, cy, r: 26 }), svgEl('text', { x: cx, y: cy + 44, 'text-anchor': 'middle', class: 'viz-label' }, label));
      nodes[key] = g;
      svg.append(g);
    }
    const pill = svgEl('circle', { r: 9, class: 'adme-pill' });
    svg.append(pill);
    const phases = document.createElement('div');
    phases.className = 'adme-phases';
    for (const [letter, name] of Object.entries(ADME_NAMES)) {
      const s = document.createElement('span');
      s.dataset.phase = letter;
      s.innerHTML = `<b>${letter}</b> ${name}`;
      phases.append(s);
    }
    const card = document.createElement('div');
    card.className = 'adme-card';
    stage.replaceChildren(svg, phases, card);

    const back = button('Back'), play = button('Play', 'btn btn-sm btn-primary'), next = button('Next'), restart = button('Restart', 'btn btn-sm btn-ghost');
    controls.append(back, play, next, restart);
    let i = 0, timer = null;

    function show() {
      const [place, phase, title, text] = ADME_STEPS[i];
      const [cx, cy] = ADME_PLACES[place];
      pill.style.transform = `translate(${cx}px, ${cy}px)`;
      Object.values(nodes).forEach(n => n.classList.remove('is-now'));
      nodes[place].classList.add('is-now');
      ADME_STEPS.slice(0, i + 1).forEach(([p]) => nodes[p].classList.add('is-seen'));
      pathLayer.replaceChildren(...ADME_STEPS.slice(1, i + 1).map(([p], j) => {
        const [x1, y1] = ADME_PLACES[ADME_STEPS[j][0]], [x2, y2] = ADME_PLACES[p];
        return svgEl('line', { x1, y1, x2, y2, class: 'adme-edge' });
      }));
      phases.querySelectorAll('span').forEach(s => s.classList.toggle('is-on', s.dataset.phase === phase));
      card.innerHTML = '';
      card.append(Object.assign(document.createElement('strong'), { textContent: `${i + 1}. ${title}` }), ' ' + text);
      status.textContent = `Step ${i + 1} of ${ADME_STEPS.length} · ${ADME_NAMES[phase]}`;
      back.disabled = i === 0;
      next.disabled = i === ADME_STEPS.length - 1;
    }
    function stop() { clearInterval(timer); timer = null; play.textContent = i === ADME_STEPS.length - 1 ? 'Replay' : 'Play'; }
    play.addEventListener('click', () => {
      if (timer) return stop();
      if (i === ADME_STEPS.length - 1) { i = 0; Object.values(nodes).forEach(n => n.classList.remove('is-seen')); show(); }
      play.textContent = 'Pause';
      timer = setInterval(() => { if (i < ADME_STEPS.length - 1) { i++; show(); } if (i === ADME_STEPS.length - 1) stop(); }, 2400);
    });
    next.addEventListener('click', () => { stop(); if (i < ADME_STEPS.length - 1) { i++; show(); } });
    back.addEventListener('click', () => {
      stop(); if (i > 0) { i--; Object.values(nodes).forEach(n => n.classList.remove('is-seen')); show(); }
    });
    restart.addEventListener('click', () => { stop(); i = 0; Object.values(nodes).forEach(n => n.classList.remove('is-seen')); show(); });
    show();
  }

  // ---------- Body map: click an organ to see which common drugs act there, what they do and how ----------
  // Shapes are simple drawn outlines (viewBox 300 x 500), not anatomy art. Drug notes are short teaching summaries.
  const BODY_ORGANS = {
    brain: { name: 'Brain & nerves', shape: ['ellipse', { cx: 150, cy: 52, rx: 30, ry: 24 }], drugs: [
      ['Paracetamol', 'Pain and fever relief', 'Lowers prostaglandin making in the brain, which turns down pain signals and resets the fever "thermostat".', 'Too much damages the liver: never more than the daily maximum.'],
      ['Diazepam', 'Calms anxiety, stops seizures', 'Makes the brain\'s own calming messenger (GABA) work harder at its receptors, so nerve cells fire less.', 'Drowsiness; can be habit-forming.'],
      ['Sertraline', 'Treats depression', 'Blocks serotonin from being taken back into nerve endings, so more serotonin stays between nerve cells.', 'Takes 2 to 4 weeks to help; do not stop suddenly.'],
    ] },
    lungs: { name: 'Lungs & airways', shape: ['path', { d: 'M112 128 q-26 18 -24 70 q2 26 26 24 q16 -2 16 -24 v-62 q0 -14 -18 -8z M188 128 q26 18 24 70 q-2 26 -26 24 q-16 -2 -16 -24 v-62 q0 -14 18 -8z' }], drugs: [
      ['Salbutamol (inhaler)', 'Quick relief of asthma attacks', 'Stimulates β2 receptors on airway muscle, which relaxes it and opens the airways within minutes.', 'Shaky hands and a fast heartbeat.'],
      ['Budesonide (inhaler)', 'Prevents asthma attacks', 'A steroid that calms the swelling (inflammation) inside the airways when used every day.', 'Rinse the mouth after use to avoid thrush.'],
      ['Montelukast', 'Asthma and allergy control', 'Blocks leukotriene receptors, so the airways tighten and swell less.', 'Rarely mood or sleep changes.'],
    ] },
    heart: { name: 'Heart & blood vessels', shape: ['path', { d: 'M150 205 q-24 -14 -24 -30 q0 -14 13 -14 q8 0 11 8 q3 -8 11 -8 q13 0 13 14 q0 16 -24 30z' }], drugs: [
      ['Amlodipine', 'Lowers blood pressure', 'Blocks calcium channels in the muscle of artery walls, so the arteries relax and widen.', 'Ankle swelling, headache.'],
      ['Atenolol', 'Lowers blood pressure, slows the heart', 'Blocks β1 receptors in the heart, so it beats slower and less forcefully.', 'Tiredness, cold hands; do not stop suddenly.'],
      ['Losartan', 'Lowers blood pressure, protects kidneys', 'Blocks the receptor for angiotensin II, a hormone that squeezes blood vessels.', 'Dizziness; not in pregnancy.'],
    ] },
    liver: { name: 'Liver', shape: ['path', { d: 'M96 228 q40 -16 84 -4 q-6 30 -44 34 q-36 2 -40 -30z' }], drugs: [
      ['Atorvastatin', 'Lowers cholesterol', 'Blocks HMG-CoA reductase, the liver enzyme that makes cholesterol, so the liver pulls more LDL out of the blood.', 'Muscle pain: report it.'],
      ['Metformin', 'Type 2 diabetes', 'Mainly stops the liver from releasing too much glucose into the blood, and helps muscles use insulin.', 'Stomach upset at first; take with food.'],
    ] },
    stomach: { name: 'Stomach', shape: ['path', { d: 'M184 226 q24 -4 26 22 q2 26 -26 34 q-20 4 -24 -10 q14 -4 16 -18 q2 -14 8 -28z' }], drugs: [
      ['Omeprazole', 'Ulcers, acidity, reflux', 'Switches off the proton pumps in the stomach lining that release acid.', 'Best taken 30 minutes before breakfast.'],
      ['Famotidine', 'Acidity and ulcers', 'Blocks H2 (histamine) receptors on acid-making cells, so they make less acid.', 'Usually mild; headache.'],
      ['Antacid', 'Quick heartburn relief', 'A base that neutralises the acid already in the stomach.', 'Short-lasting; can affect how other drugs are absorbed.'],
    ] },
    pancreas: { name: 'Pancreas (blood sugar)', shape: ['ellipse', { cx: 160, cy: 290, rx: 30, ry: 8 }], drugs: [
      ['Insulin', 'Diabetes', 'Replaces the hormone the pancreas cannot make enough of; it lets cells take glucose out of the blood.', 'Low blood sugar: shaking, sweating. Keep sugar handy.'],
      ['Gliclazide', 'Type 2 diabetes', 'Makes the pancreas\'s beta cells release more of their own insulin.', 'Low blood sugar if meals are skipped.'],
    ] },
    kidneys: { name: 'Kidneys', shape: ['path', { d: 'M112 300 q-16 0 -16 20 q0 20 16 20 q8 0 8 -8 q-6 -12 0 -24 q0 -8 -8 -8z M188 300 q16 0 16 20 q0 20 -16 20 q-8 0 -8 -8 q6 -12 0 -24 q0 -8 8 -8z' }], drugs: [
      ['Furosemide', 'Removes extra fluid (swelling, heart failure)', 'Blocks a salt pump (NKCC2) in the loop of Henle, so more salt and water leave as urine.', 'Low potassium, dehydration.'],
      ['Hydrochlorothiazide', 'Lowers blood pressure', 'Blocks a salt channel in the distal tubule, so the body loses a little more salt and water.', 'Low potassium; more urine in the first days.'],
    ] },
    gut: { name: 'Intestines', shape: ['path', { d: 'M114 350 h72 q14 0 14 14 v30 q0 14 -14 14 h-72 q-14 0 -14 -14 v-30 q0 -14 14 -14z' }], drugs: [
      ['ORS (oral rehydration salts)', 'Diarrhoea, dehydration', 'Glucose carries sodium, and water follows, through a transporter in the gut wall that still works during diarrhoea.', 'Mix with the exact amount of clean water.'],
      ['Loperamide', 'Short-term diarrhoea in adults', 'Acts on opioid receptors in the gut wall to slow down how fast the bowel moves.', 'Not for bloody diarrhoea or young children.'],
      ['Metronidazole', 'Amoebic dysentery, some gut infections', 'Enters the microbe and damages its DNA, killing it.', 'Metallic taste; no alcohol.'],
    ] },
    joints: { name: 'Joints & muscles', shape: ['path', { d: 'M122 452 a10 10 0 1 0 0.1 0z M178 452 a10 10 0 1 0 0.1 0z' }], drugs: [
      ['Ibuprofen', 'Pain, swelling, fever', 'Blocks COX enzymes, so the body makes fewer prostaglandins, the messengers of pain and swelling.', 'Take with food; can irritate the stomach.'],
      ['Diclofenac gel', 'Local joint and muscle pain', 'The same COX-blocking effect, applied on the skin over the sore spot.', 'Do not use on broken skin.'],
    ] },
  };

  function buildBodyMapViz(root) {
    const stage = root.querySelector('[data-viz-stage]');
    const controls = root.querySelector('[data-viz-controls]');
    const status = root.querySelector('[data-viz-status]');
    const svg = svgEl('svg', { viewBox: '0 0 300 500', class: 'body-svg', role: 'group', 'aria-label': 'Body map' });
    // simple outline: head, neck, torso, arms, legs
    svg.append(svgEl('path', { class: 'body-outline', d:
      'M150 16 a38 40 0 1 1 -0.1 0z M136 92 h28 v14 h-28z ' +
      'M92 110 q58 -14 116 0 q10 4 10 18 l2 230 q0 18 -18 22 h-108 q-18 -4 -18 -22 l2 -230 q0 -14 10 -18z ' +
      'M90 116 q-22 6 -26 30 l-12 140 q-2 12 10 12 q10 0 12 -12 l12 -120z M210 116 q22 6 26 30 l12 140 q2 12 -10 12 q-10 0 -12 -12 l-12 -120z ' +
      'M108 382 h38 l-4 108 h-26z M154 382 h38 l-8 108 h-26z' }));
    const list = document.createElement('div');
    list.className = 'body-organs';
    const panel = document.createElement('div');
    panel.className = 'body-panel';
    panel.setAttribute('aria-live', 'polite');
    const parts = {};

    for (const [key, o] of Object.entries(BODY_ORGANS)) {
      const shape = svgEl(o.shape[0], { ...o.shape[1], class: 'body-organ', tabindex: 0, role: 'button', 'aria-label': o.name });
      shape.append(svgEl('title', {}, o.name));
      shape.addEventListener('click', () => select(key));
      shape.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); select(key); } });
      svg.append(shape);
      const b = button(o.name, 'btn btn-sm btn-outline-secondary');
      b.addEventListener('click', () => select(key));
      list.append(b);
      parts[key] = [shape, b];
    }

    function select(key) {
      const o = BODY_ORGANS[key];
      for (const [k, [shape, b]] of Object.entries(parts)) {
        shape.classList.toggle('is-on', k === key);
        b.classList.toggle('active', k === key);
        b.setAttribute('aria-pressed', k === key ? 'true' : 'false');
      }
      panel.replaceChildren(Object.assign(document.createElement('h3'), { textContent: o.name }));
      for (const [drug, use, how, care] of o.drugs) {
        const card = document.createElement('article');
        card.className = 'body-drug';
        const row = (label, text) => {
          const p = document.createElement('p');
          p.append(Object.assign(document.createElement('b'), { textContent: label + ' ' }), text);
          return p;
        };
        card.append(Object.assign(document.createElement('h4'), { textContent: drug }), row('What it does:', use), row('How it works:', how), row('Take care:', care));
        panel.append(card);
      }
      status.textContent = `${o.name}: ${o.drugs.length} common drugs act here. Click another organ to compare.`;
    }

    const wrap = document.createElement('div');
    wrap.className = 'body-map';
    wrap.append(svg, panel);
    stage.replaceChildren(wrap);
    controls.append(list);
    select('heart');
  }

  // =====================================================================
  //  Science and business visuals (general and business templates).
  // =====================================================================

  // ---------- Ohm's law circuit: one resistor, two in series, or two in parallel ----------
  const amps = i => i < 1 ? fmt(i * 1000, i < 0.01 ? 2 : 1) + ' mA' : fmt(i, 2) + ' A';
  function resistor(cx, y, cls) {   // zigzag 80 units wide, centred on cx
    let d = `M${cx - 40} ${y} h10`;
    for (let k = 0; k < 6; k++) d += ` l5 ${k % 2 ? 9 : -9} l5 ${k % 2 ? -9 : 9}`;
    return svgEl('path', { d: d + ' h10', class: cls });
  }
  function buildCircuitViz(root) {
    const stage = root.querySelector('[data-viz-stage]');
    const controls = root.querySelector('[data-viz-controls]');
    const status = root.querySelector('[data-viz-status]');
    const modeIn = document.createElement('select');
    modeIn.className = 'form-select form-select-sm';
    [['single', 'One resistor'], ['series', 'Two in series'], ['parallel', 'Two in parallel']].forEach(([v, l]) => modeIn.add(new Option(l, v)));
    const vIn = slider(1, 24, 1, 12), r1In = slider(10, 1000, 10, 220), r2In = slider(10, 1000, 10, 470);
    const r2Field = field('R2', r2In);
    controls.append(field('Circuit', modeIn), field('Voltage', vIn), field('R1', r1In), r2Field);

    function draw() {
      const mode = modeIn.value, V = +vIn.value, R1 = +r1In.value, R2 = +r2In.value;
      r2Field.hidden = mode === 'single';
      const R = mode === 'single' ? R1 : mode === 'series' ? R1 + R2 : R1 * R2 / (R1 + R2);
      const I = V / R, P = V * I;
      // dots move faster with more current (log scale so mA and A both show)
      const dur = Math.min(6, Math.max(0.4, 4 - Math.log10(I * 1000))).toFixed(2) + 's';
      const W = 640, H = 270, xl = 90, xr = 530, yt = 60, yb = 220;
      const svg = svgEl('svg', { viewBox: `0 0 ${W} ${H}`, role: 'img', 'aria-label': 'Circuit diagram' });
      const wire = d => [svgEl('path', { d, class: 'circ-wire' }), svgEl('path', { d, class: 'circ-flow', style: `animation-duration:${dur}` })];
      const label = (x, y, t, cls = 'viz-label') => svgEl('text', { x, y, 'text-anchor': 'middle', class: cls }, t);
      // battery on the left side: long plate is +
      svg.append(...wire(`M${xl} 125 V${yt} H${xr} V${yb} H${xl} V155`));
      svg.append(svgEl('line', { x1: xl - 18, x2: xl + 18, y1: 132, y2: 132, class: 'circ-bat' }),
                 svgEl('line', { x1: xl - 10, x2: xl + 10, y1: 148, y2: 148, class: 'circ-bat' }),
                 label(xl - 40, 144, V + ' V'), svgEl('text', { x: xl + 24, y: 128, class: 'viz-tick' }, '+'));
      const gap = (cx, y) => svgEl('line', { x1: cx - 40, x2: cx + 40, y1: y, y2: y, class: 'circ-gap' });
      if (mode === 'single') {
        svg.append(gap(310, yt), resistor(310, yt, 'circ-res'), label(310, yt - 18, `R1 = ${R1} Ω`));
      } else if (mode === 'series') {
        svg.append(gap(240, yt), resistor(240, yt, 'circ-res'), label(240, yt - 18, `R1 = ${R1} Ω`),
                   gap(390, yt), resistor(390, yt, 'circ-res'), label(390, yt - 18, `R2 = ${R2} Ω`),
                   label(240, yt + 30, fmt(I * R1, 2) + ' V', 'viz-tick'), label(390, yt + 30, fmt(I * R2, 2) + ' V', 'viz-tick'));
      } else {
        svg.append(...wire(`M220 ${yt} V140 H400 V${yt}`));
        svg.append(gap(310, yt), resistor(310, yt, 'circ-res'), label(310, yt - 18, `R1 = ${R1} Ω · ${amps(V / R1)}`),
                   gap(310, 140), resistor(310, 140, 'circ-res'), label(310, 170, `R2 = ${R2} Ω · ${amps(V / R2)}`),
                   svgEl('circle', { cx: 220, cy: yt, r: 4, class: 'circ-node' }), svgEl('circle', { cx: 400, cy: yt, r: 4, class: 'circ-node' }));
      }
      svg.append(label(310, yb + 30, `I = ${amps(I)}`, 'viz-label is-ok'));
      stage.replaceChildren(svg);
      const note = mode === 'series' ? ' In series the resistances add, so less current flows.'
        : mode === 'parallel' ? ' In parallel the total resistance is smaller than either resistor, so more current flows.' : '';
      status.textContent = `I = V ÷ R = ${V} V ÷ ${fmt(R, 1)} Ω = ${amps(I)}. Power P = V × I = ${fmt(P, 2)} W.${note}`;
    }
    [modeIn, vIn, r1In, r2In].forEach(el => el.addEventListener('input', draw));
    draw();
  }

  // ---------- Break-even: where total revenue meets total cost ----------
  const tk = v => 'Tk ' + Math.round(v).toLocaleString('en-US');
  const niceStep = raw => { const e = 10 ** Math.floor(Math.log10(raw)); return [1, 2, 2.5, 5, 10].find(m => m * e >= raw) * e; };
  const short = v => v >= 1000 ? fmt(v / 1000, v % 1000 ? 1 : 0) + 'k' : fmt(v, 0);
  function buildBreakEvenViz(root) {
    const stage = root.querySelector('[data-viz-stage]');
    const controls = root.querySelector('[data-viz-controls]');
    const status = root.querySelector('[data-viz-status]');
    const fcIn = slider(10000, 200000, 5000, 50000), pIn = slider(20, 500, 5, 150), vcIn = slider(5, 400, 5, 90);
    const out = [fcIn, pIn, vcIn].map(() => Object.assign(document.createElement('span'), { className: 'xp-viz-step' }));
    controls.append(field('Fixed costs', fcIn), out[0], field('Price per unit', pIn), out[1], field('Variable cost per unit', vcIn), out[2]);

    function draw() {
      const FC = +fcIn.value, P = +pIn.value, VC = +vcIn.value, m = P - VC;
      [FC, P, VC].forEach((v, i) => { out[i].textContent = tk(v); });
      const q0 = m > 0 ? FC / m : null;
      const qMax = 4 * niceStep(q0 ? Math.max(25, q0 / 2) : 500);
      const yMax = 4 * niceStep(Math.max(P, FC / qMax + VC) * qMax / 4);
      const W = 640, H = 280, L = 76, R = 20, T = 14, B = 40;
      const x = q => L + (W - L - R) * q / qMax, y = v => T + (H - T - B) * (1 - v / yMax);
      const svg = svgEl('svg', { viewBox: `0 0 ${W} ${H}`, role: 'img', 'aria-label': 'Break-even chart' });
      for (let k = 0; k <= 4; k++) {
        const v = yMax * k / 4;
        svg.append(svgEl('line', { x1: L, x2: W - R, y1: y(v), y2: y(v), class: 'viz-grid' }),
                   svgEl('text', { x: L - 6, y: y(v) + 4, 'text-anchor': 'end', class: 'viz-tick' }, 'Tk ' + short(v)));
        svg.append(svgEl('text', { x: x(qMax * k / 4), y: H - B + 18, 'text-anchor': 'middle', class: 'viz-tick' }, Math.round(qMax * k / 4).toLocaleString('en-US')));
      }
      svg.append(svgEl('text', { x: W - R, y: H - 4, 'text-anchor': 'end', class: 'viz-tick' }, 'units sold'));
      if (q0) {   // loss area before break-even, profit area after
        svg.append(svgEl('polygon', { class: 'be-loss', points: `${x(0)},${y(FC)} ${x(q0)},${y(FC + VC * q0)} ${x(0)},${y(0)}` }),
                   svgEl('polygon', { class: 'be-profit', points: `${x(q0)},${y(P * q0)} ${x(qMax)},${y(P * qMax)} ${x(qMax)},${y(FC + VC * qMax)}` }));
      }
      svg.append(svgEl('line', { x1: x(0), x2: x(qMax), y1: y(FC), y2: y(FC), class: 'viz-marker' }),
                 svgEl('line', { x1: x(0), x2: x(qMax), y1: y(FC), y2: y(FC + VC * qMax), class: 'viz-curve is-ant' }),
                 svgEl('line', { x1: x(0), x2: x(qMax), y1: y(0), y2: y(P * qMax), class: 'viz-curve' }));
      [['viz-curve', 'Total revenue'], ['viz-curve is-ant', 'Total cost'], ['viz-marker', 'Fixed costs']].forEach(([cls, text], i) => {
        svg.append(svgEl('line', { x1: L + 12, x2: L + 34, y1: T + 10 + i * 18, y2: T + 10 + i * 18, class: cls }),
                   svgEl('text', { x: L + 40, y: T + 14 + i * 18, class: 'viz-label' }, text));
      });
      if (q0) {
        svg.append(svgEl('circle', { cx: x(q0), cy: y(P * q0), r: 5, class: 'be-point' }),
                   svgEl('text', { x: x(q0) + 10, y: y(P * q0) + 18, class: 'viz-label is-ok' }, `Break-even: ${Math.ceil(q0).toLocaleString('en-US')} units`));
        status.textContent = `Each unit adds ${tk(m)} towards fixed costs (price ${tk(P)} − variable cost ${tk(VC)}). ` +
          `Selling ${Math.ceil(q0).toLocaleString('en-US')} units covers ${tk(FC)} of fixed costs; every unit after that is profit.`;
      } else {
        status.textContent = `The price (${tk(P)}) does not cover the variable cost (${tk(VC)}), so every sale loses money and the business never breaks even.`;
      }
      stage.replaceChildren(svg);
    }
    [fcIn, pIn, vcIn].forEach(el => el.addEventListener('input', draw));
    draw();
  }

  // ---------- Supply and demand: shifts, equilibrium, price ceiling and floor ----------
  function buildSupplyDemandViz(root) {
    const stage = root.querySelector('[data-viz-stage]');
    const controls = root.querySelector('[data-viz-controls]');
    const status = root.querySelector('[data-viz-status]');
    const dIn = slider(-30, 30, 5, 0), sIn = slider(-30, 30, 5, 0), capIn = slider(10, 110, 5, 40);
    const ctrlIn = document.createElement('select');
    ctrlIn.className = 'form-select form-select-sm';
    [['none', 'No price control'], ['ceiling', 'Price ceiling'], ['floor', 'Price floor']].forEach(([v, l]) => ctrlIn.add(new Option(l, v)));
    const capField = field('at price', capIn);
    controls.append(field('Demand shift', dIn), field('Supply shift', sIn), field('Government', ctrlIn), capField);
    // demand P = 100 + shift - Q, supply P = Q - shift (more supply = curve moves right)
    const eq = (ds, ss) => { const q = (100 + ds + ss) / 2; return [q, 100 + ds - q]; };

    function draw() {
      const ds = +dIn.value, ss = +sIn.value, ctrl = ctrlIn.value, cap = +capIn.value;
      capField.hidden = ctrl === 'none';
      const W = 640, H = 300, L = 46, R = 20, T = 30, B = 40, QM = 130, PM = 130;
      const x = q => L + (W - L - R) * q / QM, y = p => T + (H - T - B) * (1 - p / PM);
      const line = (p0, slope, cls) => {   // P = p0 + slope*Q, clipped to the chart
        const pts = [];
        for (let q = 0; q <= QM; q += 1) { const p = p0 + slope * q; if (p >= 0 && p <= PM) pts.push(`${fmt(x(q))},${fmt(y(p))}`); }
        return svgEl('polyline', { points: pts.join(' '), class: cls });
      };
      const svg = svgEl('svg', { viewBox: `0 0 ${W} ${H}`, role: 'img', 'aria-label': 'Supply and demand chart' });
      for (let k = 0; k <= PM; k += 25) svg.append(svgEl('line', { x1: L, x2: W - R, y1: y(k), y2: y(k), class: 'viz-grid' }),
        svgEl('text', { x: L - 6, y: y(k) + 4, 'text-anchor': 'end', class: 'viz-tick' }, k));
      for (let k = 0; k <= QM; k += 25) svg.append(svgEl('text', { x: x(k), y: H - B + 18, 'text-anchor': 'middle', class: 'viz-tick' }, k));
      svg.append(svgEl('text', { x: W - R, y: H - 4, 'text-anchor': 'end', class: 'viz-tick' }, 'quantity'),
                 svgEl('text', { x: L - 6, y: 14, 'text-anchor': 'end', class: 'viz-tick' }, 'price'));
      const [q0, p0] = eq(0, 0), [q1, p1] = eq(ds, ss);
      if (ds) svg.append(line(100, -1, 'viz-curve sd-old'));
      if (ss) svg.append(line(0, 1, 'viz-curve is-ant sd-old'));
      svg.append(line(100 + ds, -1, 'viz-curve'), line(-ss, 1, 'viz-curve is-ant'),
                 svgEl('text', { x: x(100 + ds - 14) + 10, y: y(14), class: 'viz-label' }, 'Demand'),
                 svgEl('text', { x: x(Math.min(QM - 4, 112 + ss)) - 10, y: y(Math.min(QM - 4, 112 + ss) - ss), 'text-anchor': 'end', class: 'viz-label' }, 'Supply'));
      let msg;
      if (ctrl !== 'none' && ((ctrl === 'ceiling' && cap < p1) || (ctrl === 'floor' && cap > p1))) {
        const qd = 100 + ds - cap, qs = cap + ss;
        svg.append(svgEl('line', { x1: L, x2: W - R, y1: y(cap), y2: y(cap), class: 'viz-marker sd-cap' }),
                   svgEl('line', { x1: x(Math.min(qd, qs)), x2: x(Math.max(qd, qs)), y1: y(cap), y2: y(cap), class: 'sd-gap' }));
        msg = ctrl === 'ceiling'
          ? `Price ceiling at ${cap}: buyers want ${fmt(qd, 0)} but sellers offer only ${fmt(qs, 0)}, a shortage of ${fmt(qd - qs, 0)} units.`
          : `Price floor at ${cap}: sellers offer ${fmt(qs, 0)} but buyers want only ${fmt(qd, 0)}, a surplus of ${fmt(qs - qd, 0)} units.`;
      } else {
        if (ctrl !== 'none') svg.append(svgEl('line', { x1: L, x2: W - R, y1: y(cap), y2: y(cap), class: 'viz-marker sd-cap' }));
        const moved = ds || ss ? ` (was price ${fmt(p0, 0)}, quantity ${fmt(q0, 0)})` : '';
        msg = `Equilibrium: price ${fmt(p1, 1)}, quantity ${fmt(q1, 1)}${moved}.` +
          (ctrl !== 'none' ? ` The ${ctrl} at ${cap} does not bind, so the market price stays the same.` : ' Shift a curve to see what happens.');
      }
      svg.append(svgEl('line', { x1: x(q1), x2: x(q1), y1: y(p1), y2: y(0), class: 'viz-grid is-mid' }),
                 svgEl('line', { x1: x(0), x2: x(q1), y1: y(p1), y2: y(p1), class: 'viz-grid is-mid' }),
                 svgEl('circle', { cx: x(q1), cy: y(p1), r: 5, class: 'be-point' }));
      stage.replaceChildren(svg);
      status.textContent = msg;
    }
    [dIn, sIn, ctrlIn, capIn].forEach(el => el.addEventListener('input', draw));
    draw();
  }

  document.querySelectorAll('[data-visualizer]').forEach(root => {
    const key = root.dataset.visualizer;
    if (ALGOS[key]) buildArrayViz(root, key);
    else if (key === 'stack' || key === 'queue') buildStructureViz(root, key);
    else if (key === 'bfs' || key === 'dfs') buildGraphViz(root, key);
    else if (key === 'pk') buildPkViz(root);
    else if (key === 'dose-response') buildDoseResponseViz(root);
    else if (key === 'adme') buildAdmeViz(root);
    else if (key === 'body-map') buildBodyMapViz(root);
    else if (key === 'circuit') buildCircuitViz(root);
    else if (key === 'break-even') buildBreakEvenViz(root);
    else if (key === 'supply-demand') buildSupplyDemandViz(root);
    else root.hidden = true;
  });
})();
