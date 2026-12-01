/* ShikkhaBridge "Deep Water": living ocean background, bubble cursor, and water reactions.
 *
 * Two canvases, one animation loop:
 *   .ocean-canvas (behind the page): drifting bioluminescent motes and slow rising bubbles
 *   .ocean-fx     (above the page, click-through): cursor bubble trail, glitter, bursts, halo
 * Everything is drawn from small sprites rendered once, particle counts are capped, the loop
 * pauses when the tab is hidden and the cursor layer sleeps when nothing is moving.
 * Honours prefers-reduced-motion, the "Calm water" toggle, touch devices and study pages.
 */
(function () {
  'use strict';
  const root = document.documentElement;
  const body = document.body;
  const scene = document.querySelector('.ocean');
  if (!scene) return;

  const reduceMQ = window.matchMedia('(prefers-reduced-motion: reduce)');
  const fineMQ = window.matchMedia('(hover: hover) and (pointer: fine)');
  const study = body.classList.contains('ocean-study');
  const small = () => window.innerWidth < 768;
  let calm = root.classList.contains('ocean-calm');
  const still = () => reduceMQ.matches || calm;
  const rand = (a, b) => a + Math.random() * (b - a);
  const TAU = Math.PI * 2;

  // ---------------------------------------------------------------------------
  // Sprites (rendered once per theme, then only drawImage'd)
  // ---------------------------------------------------------------------------
  let SPR = null;
  const isLight = () => root.getAttribute('data-bs-theme') === 'light';

  function sprite(size, draw) {
    const c = document.createElement('canvas');
    c.width = c.height = size;
    draw(c.getContext('2d'), size);
    return c;
  }

  function buildSprites() {
    const light = isLight();
    const rim = light ? '20, 110, 120' : '205, 250, 250';
    // glass bubble: clear middle, bright rim, specular highlight, faint secondary reflection
    const bubble = sprite(96, (g, s) => {
      const c = s / 2, r = s / 2 - 2;
      let gr = g.createRadialGradient(c, c, r * .2, c, c, r);
      gr.addColorStop(0, 'rgba(' + rim + ', 0)');
      gr.addColorStop(.72, 'rgba(' + rim + ', ' + (light ? .05 : .04) + ')');
      gr.addColorStop(.9, 'rgba(' + rim + ', ' + (light ? .35 : .32) + ')');
      gr.addColorStop(.97, 'rgba(' + rim + ', ' + (light ? .55 : .62) + ')');
      gr.addColorStop(1, 'rgba(' + rim + ', 0)');
      g.fillStyle = gr; g.beginPath(); g.arc(c, c, r, 0, TAU); g.fill();
      // aqua tint at the bottom edge (light passing through)
      gr = g.createRadialGradient(c, c + r * .45, 0, c, c + r * .45, r * .7);
      gr.addColorStop(0, light ? 'rgba(23, 167, 164, .14)' : 'rgba(95, 224, 214, .16)');
      gr.addColorStop(1, 'rgba(95, 224, 214, 0)');
      g.fillStyle = gr; g.beginPath(); g.arc(c, c, r, 0, TAU); g.fill();
      // specular highlight (top left)
      gr = g.createRadialGradient(c - r * .38, c - r * .42, 0, c - r * .38, c - r * .42, r * .32);
      gr.addColorStop(0, 'rgba(255, 255, 255, .95)');
      gr.addColorStop(.35, 'rgba(255, 255, 255, .5)');
      gr.addColorStop(1, 'rgba(255, 255, 255, 0)');
      g.fillStyle = gr; g.beginPath(); g.ellipse(c - r * .36, c - r * .4, r * .3, r * .2, -.7, 0, TAU); g.fill();
      // secondary reflection (bottom right arc)
      g.strokeStyle = 'rgba(255, 255, 255, ' + (light ? .35 : .28) + ')';
      g.lineWidth = s * .025; g.lineCap = 'round';
      g.beginPath(); g.arc(c, c, r * .74, .15 * Math.PI, .42 * Math.PI); g.stroke();
    });
    const glow = (rgb, s = 48) => sprite(s, (g, z) => {
      const c = z / 2;
      const gr = g.createRadialGradient(c, c, 0, c, c, c);
      gr.addColorStop(0, 'rgba(' + rgb + ', 1)');
      gr.addColorStop(.18, 'rgba(' + rgb + ', .55)');
      gr.addColorStop(.5, 'rgba(' + rgb + ', .12)');
      gr.addColorStop(1, 'rgba(' + rgb + ', 0)');
      g.fillStyle = gr; g.fillRect(0, 0, z, z);
    });
    // four-point glint with a soft core
    const star = rgb => sprite(48, (g, s) => {
      const c = s / 2;
      g.drawImage(glow(rgb, s), 0, 0);
      g.globalCompositeOperation = 'lighter';
      [[0, 1], [Math.PI / 2, 1], [Math.PI / 4, .45], [-Math.PI / 4, .45]].forEach(([a, k]) => {
        const gr = g.createLinearGradient(c - Math.cos(a) * c, c - Math.sin(a) * c, c + Math.cos(a) * c, c + Math.sin(a) * c);
        gr.addColorStop(0, 'rgba(' + rgb + ', 0)');
        gr.addColorStop(.5, 'rgba(255, 255, 255, ' + (.95 * k) + ')');
        gr.addColorStop(1, 'rgba(' + rgb + ', 0)');
        g.strokeStyle = gr; g.lineWidth = 1.6;
        g.beginPath(); g.moveTo(c - Math.cos(a) * c * k, c - Math.sin(a) * c * k); g.lineTo(c + Math.cos(a) * c * k, c + Math.sin(a) * c * k); g.stroke();
      });
    });
    const palette = light
      ? ['14, 120, 128', '23, 150, 150', '40, 110, 140']
      : ['95, 224, 214', '120, 235, 245', '190, 240, 255', '64, 200, 210'];
    SPR = {
      light: light,
      bubble: bubble,
      motes: palette.map(c => glow(c)),
      warm: glow(light ? '170, 120, 50' : '231, 179, 108'),
      stars: palette.slice(0, 3).map(c => star(c)),
      white: star(light ? '20, 120, 130' : '235, 250, 255')
    };
  }

  // ---------------------------------------------------------------------------
  // Canvases
  // ---------------------------------------------------------------------------
  const back = scene.querySelector('.ocean-canvas');
  const fx = document.createElement('canvas');
  fx.className = 'ocean-fx';
  fx.setAttribute('aria-hidden', 'true');
  body.appendChild(fx);
  const bctx = back.getContext('2d');
  const fctx = fx.getContext('2d');
  let W = 0, H = 0, DPR = 1;

  function resize() {
    W = window.innerWidth; H = window.innerHeight;
    DPR = Math.min(window.devicePixelRatio || 1, 1.75);
    [back, fx].forEach(c => { c.width = Math.round(W * DPR); c.height = Math.round(H * DPR); });
    bctx.setTransform(DPR, 0, 0, DPR, 0, 0);
    fctx.setTransform(DPR, 0, 0, DPR, 0, 0);
    seedAmbient();
  }

  // ---------------------------------------------------------------------------
  // Ambient life (behind the page)
  // ---------------------------------------------------------------------------
  let motes = [], drifters = [];

  function seedAmbient() {
    const m = study ? 12 : (small() ? 18 : 38);
    const b = study ? 0 : (small() ? 5 : 11);
    motes = Array.from({ length: m }, () => newMote(true));
    drifters = Array.from({ length: b }, () => newDrifter(true));
  }

  function newMote(anywhere) {
    const z = Math.random();                 // depth: 0 far, 1 near
    return {
      x: rand(0, W), y: anywhere ? rand(0, H) : H + 10,
      z: z, r: 1.2 + z * 3.4,
      vx: rand(-.05, .05), vy: -rand(.02, .09) * (.5 + z),
      tw: rand(0, TAU), tws: rand(.006, .02),
      a: rand(.25, .7) * (.45 + z * .55),
      spr: Math.random() < .07 ? 'warm' : (Math.random() * 4) | 0
    };
  }

  function newDrifter(anywhere) {
    const r = rand(1.6, 5.5);
    return { x: rand(0, W), y: anywhere ? rand(H * .2, H) : H + 20, r: r, vy: -(.18 + r * .07), ph: rand(0, TAU), amp: rand(.15, .45), a: rand(.25, .55) };
  }

  // a slow, smooth "current": horizontal flow that varies with height and time
  const current = (y, t) => Math.sin(y * .004 + t * .00012) * .12 + Math.sin(y * .011 - t * .00007) * .05;

  function drawAmbient(t, dt) {
    bctx.clearRect(0, 0, W, H);
    bctx.globalCompositeOperation = SPR.light ? 'source-over' : 'lighter';
    for (const p of motes) {
      p.x += (p.vx + current(p.y, t) * (.4 + p.z)) * dt;
      p.y += p.vy * dt;
      p.tw += p.tws * dt;
      if (p.y < -12 || p.x < -20 || p.x > W + 20) Object.assign(p, newMote(false), { x: rand(0, W) });
      const a = p.a * (.55 + .45 * Math.sin(p.tw));   // slow bioluminescent breathing
      const img = p.spr === 'warm' ? SPR.warm : SPR.motes[p.spr % SPR.motes.length];
      const s = p.r * 6;
      bctx.globalAlpha = Math.max(0, a) * (SPR.light ? .5 : 1);
      bctx.drawImage(img, p.x - s / 2, p.y - s / 2, s, s);
    }
    bctx.globalCompositeOperation = 'source-over';
    for (const d of drifters) {
      d.y += d.vy * dt;
      d.ph += .025 * dt;
      d.x += (Math.sin(d.ph) * d.amp + current(d.y, t)) * dt;
      if (d.y < -20) Object.assign(d, newDrifter(false));
      const s = d.r * 2;
      bctx.globalAlpha = d.a * Math.min(1, (H - d.y) / 120);
      bctx.drawImage(SPR.bubble, d.x - d.r, d.y - d.r, s, s);
    }
    bctx.globalAlpha = 1;
  }

  // ---------------------------------------------------------------------------
  // Cursor + reactions (above the page)
  // ---------------------------------------------------------------------------
  const MAX_FX = study ? 45 : 90;
  const fxp = [];
  const ptr = { x: -100, y: -100, px: -100, py: -100, vx: 0, vy: 0, last: 0, inside: false };
  const halo = { x: -100, y: -100, r: 10, tr: 10, a: 0, ta: 0 };
  let carry = 0;

  function addBubble(x, y, o) {
    if (fxp.length >= MAX_FX) return;
    const r = o.r || rand(1.6, 4.2) + (Math.random() < .12 ? rand(2, 4.5) : 0);
    fxp.push({
      k: 'b', x: x, y: y, r: r, r0: r,
      vx: o.vx !== undefined ? o.vx : rand(-.3, .3), vy: o.vy !== undefined ? o.vy : rand(-.4, -.05),
      ph: rand(0, TAU), wob: rand(.04, .09), amp: rand(.2, .55),
      life: 0, max: o.max || rand(55, 120),
      grow: Math.random() < .18 ? rand(1.006, 1.016) : rand(1.0, 1.004),   // some bubbles swell, then pop
      pops: Math.random() < .3
    });
  }

  function addGlint(x, y, o) {
    if (fxp.length >= MAX_FX + 20) return;
    fxp.push({
      k: 'g', x: x, y: y, vx: (o && o.vx) || rand(-.25, .25), vy: (o && o.vy) || rand(-.45, -.1),
      s: (o && o.s) || rand(6, 13), life: 0, max: rand(26, 48), tw: rand(0, TAU),
      img: Math.random() < .3 ? SPR.white : SPR.stars[(Math.random() * SPR.stars.length) | 0]
    });
  }

  function burst(x, y, n, strength) {
    for (let i = 0; i < n; i++) {
      const a = rand(0, TAU), sp = rand(.4, 1.6) * strength;
      addBubble(x + Math.cos(a) * 4, y + Math.sin(a) * 4, { vx: Math.cos(a) * sp, vy: Math.sin(a) * sp - .5, r: rand(1.4, 3.8), max: rand(40, 80) });
    }
    for (let i = 0; i < Math.ceil(n * .6); i++) addGlint(x + rand(-10, 10), y + rand(-10, 10), { vx: rand(-.8, .8), vy: rand(-1, -.2), s: rand(7, 14) });
    wake();
  }

  function stepFx(dt) {
    fctx.clearRect(0, 0, W, H);
    // halo: a soft lens of light that trails the pointer
    halo.x += (ptr.x - halo.x) * Math.min(1, .22 * dt);
    halo.y += (ptr.y - halo.y) * Math.min(1, .22 * dt);
    halo.r += (halo.tr - halo.r) * Math.min(1, .15 * dt);
    halo.a += (halo.ta - halo.a) * Math.min(1, .08 * dt);
    if (performance.now() - ptr.last > 1400) halo.ta = 0;
    if (halo.a > .01) {
      fctx.globalCompositeOperation = SPR.light ? 'source-over' : 'lighter';
      fctx.globalAlpha = halo.a * (SPR.light ? .35 : .55);
      const s = halo.r * 5;
      fctx.drawImage(SPR.motes[0], halo.x - s / 2, halo.y - s / 2, s, s);
      fctx.globalAlpha = halo.a * .5;
      fctx.strokeStyle = SPR.light ? 'rgba(15, 110, 120, .7)' : 'rgba(170, 245, 240, .8)';
      fctx.lineWidth = 1;
      fctx.beginPath(); fctx.arc(halo.x, halo.y, halo.r, 0, TAU); fctx.stroke();
    }

    for (let i = fxp.length - 1; i >= 0; i--) {
      const p = fxp[i];
      p.life += dt;
      const t = p.life / p.max;
      if (t >= 1) {
        if (p.k === 'b' && p.pops && p.r > 3) { for (let j = 0; j < 3; j++) addGlint(p.x + rand(-p.r, p.r), p.y + rand(-p.r, p.r), { s: rand(4, 8) }); }
        fxp.splice(i, 1);
        continue;
      }
      if (p.k === 'b') {
        // water drag on the throw, buoyancy upward, and a gentle wobble
        p.vx *= Math.pow(.95, dt);
        p.vy = Math.max(p.vy - .022 * dt * (.6 + p.r * .12), -1.7);
        p.ph += p.wob * dt;
        p.x += (p.vx + Math.sin(p.ph) * p.amp) * dt;
        p.y += p.vy * dt;
        p.r *= Math.pow(p.grow, dt);
        const a = Math.min(1, p.life / 6) * (t > .7 ? (1 - t) / .3 : 1);
        const s = p.r * 2;
        fctx.globalCompositeOperation = 'source-over';
        fctx.globalAlpha = a * .95;
        fctx.drawImage(SPR.bubble, p.x - p.r, p.y - p.r, s, s);
      } else {
        p.x += p.vx * dt; p.y += p.vy * dt;
        p.vy *= Math.pow(.98, dt);
        p.tw += .3 * dt;
        const a = Math.sin(Math.PI * t) * (.6 + .4 * Math.sin(p.tw));
        const s = p.s * (.7 + .3 * Math.sin(p.tw * .7));
        fctx.globalCompositeOperation = SPR.light ? 'source-over' : 'lighter';
        fctx.globalAlpha = Math.max(0, a);
        fctx.drawImage(p.img, p.x - s / 2, p.y - s / 2, s, s);
      }
    }
    fctx.globalAlpha = 1;
    fctx.globalCompositeOperation = 'source-over';
    return fxp.length > 0 || halo.a > .01;
  }

  // ---------------------------------------------------------------------------
  // Loop
  // ---------------------------------------------------------------------------
  let raf = 0, lastT = 0, fxAwake = false, ambientOn = false;

  function frame(t) {
    raf = 0;
    const dt = Math.min(3, lastT ? (t - lastT) / 16.667 : 1);   // in 60fps frames, clamped after tab switches
    lastT = t;
    if (ambientOn) drawAmbient(t, dt);
    if (fxAwake) fxAwake = stepFx(dt);
    if (ambientOn || fxAwake) raf = requestAnimationFrame(frame);
  }
  function kick() { if (!raf && !document.hidden) { lastT = 0; raf = requestAnimationFrame(frame); } }
  function wake() { if (still()) return; fxAwake = true; kick(); }

  function startAmbient() {
    ambientOn = !still();
    if (ambientOn) kick();
    else { drawAmbient(0, 0); }   // a single still frame keeps the scene alive without motion
  }

  document.addEventListener('visibilitychange', () => {
    if (document.hidden) { cancelAnimationFrame(raf); raf = 0; }
    else kick();
  });

  // ---------------------------------------------------------------------------
  // Pointer: trail, hover reactions, bursts
  // ---------------------------------------------------------------------------
  const INTERACTIVE = 'a, button, .btn, [role="button"], summary, label[for], .form-check-input, select, .xp-filter, .xp-tag';
  const TEXT_INPUT = 'input:not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="color"]), textarea, [contenteditable="true"]';
  const CARDS = '.xp-subject-card, .xp-lab-card, .xp-module, .xp-board-card, .xp-linkcard, .xp-pager a, .feature-card, .quote-card, .xp-lead, a.xp-rail-box, .list-group-item-action, .role-card, .xp-disc-option, .xp-course-card, [data-tilt]';
  let hoverEl = null, lastBurst = 0;

  function onMove(e) {
    if (e.pointerType !== 'mouse' || still()) return;
    const now = performance.now();
    ptr.px = ptr.x; ptr.py = ptr.y;
    ptr.x = e.clientX; ptr.y = e.clientY;
    if (!ptr.inside) { ptr.inside = true; halo.x = ptr.x; halo.y = ptr.y; ptr.px = ptr.x; ptr.py = ptr.y; }
    ptr.vx = ptr.x - ptr.px; ptr.vy = ptr.y - ptr.py;
    ptr.last = now;
    halo.ta = 1;

    // emit by distance travelled, not by event count, so slow and fast moves look alike
    const dist = Math.hypot(ptr.vx, ptr.vy);
    carry += dist;
    const every = study ? 26 : 13;
    let n = 0;
    while (carry > every && n < 3) {
      carry -= every; n++;
      const k = n / 3;
      addBubble(ptr.px + ptr.vx * k + rand(-3, 3), ptr.py + ptr.vy * k + rand(-3, 3), { vx: -ptr.vx * .04 + rand(-.25, .25), vy: rand(-.5, -.1) });
      if (Math.random() < (study ? .2 : .38)) addGlint(ptr.x + rand(-9, 9), ptr.y + rand(-9, 9));
    }
    if (carry > every * 3) carry = 0;
    if (Math.random() < .015 && !study) addGlint(ptr.x + rand(-16, 16), ptr.y + rand(-16, 16), { s: rand(12, 18) });   // occasional sparkle
    wake();
  }

  function onOver(e) {
    if (e.pointerType && e.pointerType !== 'mouse') return;
    const t = e.target instanceof Element ? e.target : null;
    if (!t) return;
    const typing = t.closest(TEXT_INPUT);
    const inter = !typing && t.closest(INTERACTIVE);
    halo.tr = typing ? 5 : (inter ? 20 : 10);
    const card = t.closest(CARDS);
    const target = inter || card;
    if (target && target !== hoverEl) {
      hoverEl = target;
      if (!still()) {
        const now = performance.now();
        if (now - lastBurst > 280) { lastBurst = now; burst(e.clientX, e.clientY, inter ? 4 : 3, .55); }
        if (card && !card.contains(e.relatedTarget)) ripple(card, e.clientX, e.clientY);
      }
    } else if (!target) hoverEl = null;
  }

  // water ring spreading from where the pointer entered a card
  function ripple(card, x, y) {
    if (card._ocRipple && performance.now() - card._ocRipple < 700) return;
    card._ocRipple = performance.now();
    const r = card.getBoundingClientRect();
    const wrap = document.createElement('span');
    wrap.className = 'oc-ripple-wrap';
    const size = Math.hypot(r.width, r.height) * 2;
    ['', ' second'].forEach(cls => {
      const s = document.createElement('span');
      s.className = 'oc-ripple' + cls;
      s.style.cssText = 'left:' + (x - r.left) + 'px;top:' + (y - r.top) + 'px;--s:' + size + 'px';
      wrap.appendChild(s);
    });
    card.appendChild(wrap);
    setTimeout(() => wrap.remove(), 1400);
  }

  // press: ripple inside buttons + bubble burst at the pointer (mouse and touch)
  function onDown(e) {
    const t = e.target instanceof Element ? e.target : null;
    if (!t) return;
    const btn = t.closest('.btn');
    if (btn && !still()) {
      const r = btn.getBoundingClientRect();
      const s = document.createElement('span');
      s.className = 'oc-press';
      s.style.cssText = 'left:' + (e.clientX - r.left) + 'px;top:' + (e.clientY - r.top) + 'px;--s:' + (Math.max(r.width, r.height) * 2.4) + 'px';
      btn.appendChild(s);
      setTimeout(() => s.remove(), 750);
    }
    if (still()) return;
    if (e.pointerType === 'mouse') { if (btn || t.closest(INTERACTIVE)) burst(e.clientX, e.clientY, 9, 1); }
    else burst(e.clientX, e.clientY, 7, .9);   // touch: every tap releases a few bubbles
  }

  document.addEventListener('pointerdown', onDown, { passive: true });
  if (fineMQ.matches) {
    document.addEventListener('pointermove', onMove, { passive: true });
    document.addEventListener('pointerover', onOver, { passive: true });
    document.addEventListener('mouseout', e => { if (!e.relatedTarget) { ptr.inside = false; halo.ta = 0; } });
    window.addEventListener('blur', () => { halo.ta = 0; });
  }

  // ---------------------------------------------------------------------------
  // Depth while scrolling (darkens the water, dims sunlight and caustics through CSS)
  // ---------------------------------------------------------------------------
  let depthRaf = 0;
  function updateDepth() {
    depthRaf = 0;
    const max = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
    const d = Math.min(1, window.scrollY / Math.min(max, 2400));
    scene.style.setProperty('--depth', d.toFixed(3));
  }
  window.addEventListener('scroll', () => { if (!depthRaf) depthRaf = requestAnimationFrame(updateDepth); }, { passive: true });

  // ---------------------------------------------------------------------------
  // Calm water toggle, theme changes, resize
  // ---------------------------------------------------------------------------
  function setCalm(on) {
    calm = on;
    root.classList.toggle('ocean-calm', on);
    try { localStorage.setItem('sb-ocean-calm', on ? '1' : '0'); } catch (e) { /* storage blocked */ }
    document.querySelectorAll('[data-ocean-toggle]').forEach(b => {
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
      b.title = on ? 'Calm water is on: effects are paused' : 'Calm water: pause the ocean effects';
    });
    if (on) { fxp.length = 0; halo.a = halo.ta = 0; fctx.clearRect(0, 0, W, H); }
    startAmbient();
  }
  document.querySelectorAll('[data-ocean-toggle]').forEach(b => b.addEventListener('click', () => setCalm(!calm)));

  new MutationObserver(() => { buildSprites(); if (!ambientOn) drawAmbient(0, 0); })
    .observe(root, { attributes: true, attributeFilter: ['data-bs-theme'] });
  if (reduceMQ.addEventListener) reduceMQ.addEventListener('change', startAmbient);

  let rz = 0;
  window.addEventListener('resize', () => { clearTimeout(rz); rz = setTimeout(() => { resize(); if (!ambientOn) drawAmbient(0, 0); }, 150); });

  buildSprites();
  resize();
  updateDepth();
  setCalm(calm);
})();
