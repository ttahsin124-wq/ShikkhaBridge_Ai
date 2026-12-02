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

  document.querySelectorAll('[data-visualizer]').forEach(root => {
    const key = root.dataset.visualizer;
    if (ALGOS[key]) buildArrayViz(root, key);
    else if (key === 'stack' || key === 'queue') buildStructureViz(root, key);
    else if (key === 'bfs' || key === 'dfs') buildGraphViz(root, key);
    else root.hidden = true;
  });
})();
