/**
 * ASCII Crimson Eye — Adapted for KashiBot Web Panel Login Background
 * Exposes window.KashiEye = { start, stop, poke, glitch }
 */
(() => {
  'use strict';

  const canvas = document.getElementById('eye-canvas');
  if (!canvas) return;
  const ctx = canvas.getContext('2d', { alpha: false });
  if (!ctx) return;

  const RAMP = ' .:-=+*%#@';
  const RAMP_LEN = RAMP.length;
  const GLITCH_CHARS = '01#$%&*@?/|\\<>+=';
  const GLITCH_LEN = GLITCH_CHARS.length;
  const TEAR_CHARS = '|:.o0';
  const MONO_FONT = "'JetBrains Mono','Cascadia Code','Fira Code',Consolas,monospace";

  const clamp = (v, lo, hi) => (v < lo ? lo : v > hi ? hi : v);
  const smoothstep = (x) => { const t = clamp(x, 0, 1); return t * t * (3 - 2 * t); };
  const bump = (t, center, width) => { const d = (t - center) / width; return Math.exp(-d * d); };
  const hash2 = (x, y) => { const s = Math.sin(x * 127.1 + y * 311.7) * 43758.5453123; return s - Math.floor(s); };

  const state = {
    width: 0, height: 0, dpr: 1, cols: 0, rows: 0,
    cellW: 10, cellH: 16, fontSize: 14, fontSpec: '700 14px ' + MONO_FONT,
    startTime: performance.now(), t: 0,
    autoDemo: false, pointerActive: false, lastPointerMove: -10,
    targetX: 0, targetY: 0, gazeX: 0, gazeY: 0,
    saccadeX: 0, saccadeY: 0, nextSaccade: 1.5,
    slitMode: false, slitAmount: 0,
    nextBlink: 3.4, blinkStart: -10, flinchStart: -10, pokeCount: 0,
    glitchStrength: 0, glitchBurstEnd: 0, nextAutoGlitch: 11.5,
    tears: [], nextAutoTear: 4.8,
    veins: [], bgField: null,
    charIdx: null, colR: null, colG: null, colB: null, rowShift: null,
  };

  let running = false;
  let rafId = 0;
  let prevNow = performance.now();

  function generateVeins() {
    const veins = [];
    for (let i = 0; i < 22; i++) {
      const baseAngle = (i / 22) * Math.PI * 2 + (hash2(i, 1.3) - 0.5) * 0.25;
      const segments = [];
      let r = 0.52, a = baseAngle;
      for (let s = 0; s < 16; s++) {
        const x1 = Math.cos(a) * r, y1 = Math.sin(a) * r * 0.85;
        r += 0.09 + hash2(i, s * 3.1) * 0.055;
        a += (hash2(i * 2.7, s) - 0.5) * 0.32;
        const x2 = Math.cos(a) * r, y2 = Math.sin(a) * r * 0.85;
        segments.push({ x1, y1, x2, y2, w: 0.018 * (1 - s / 20) });
        if (s === 4 || s === 9) {
          const fa = a + (hash2(s, i) > 0.5 ? 0.35 : -0.35);
          segments.push({ x1: x2, y1: y2, x2: x2 + Math.cos(fa) * 0.17, y2: y2 + Math.sin(fa) * 0.15, w: 0.011 });
        }
      }
      veins.push(segments);
    }
    state.veins = veins;
  }

  function distToSegmentSq(px, py, x1, y1, x2, y2) {
    const dx = x2 - x1, dy = y2 - y1;
    const lenSq = dx * dx + dy * dy || 1e-6;
    const t = clamp(((px - x1) * dx + (py - y1) * dy) / lenSq, 0, 1);
    const ex = px - (x1 + t * dx), ey = py - (y1 + t * dy);
    return ex * ex + ey * ey;
  }

  function rebuildGrid() {
    state.width = Math.max(320, window.innerWidth);
    state.height = Math.max(200, window.innerHeight);
    state.dpr = Math.min(window.devicePixelRatio || 1, 2);
    canvas.width = Math.floor(state.width * state.dpr);
    canvas.height = Math.floor(state.height * state.dpr);
    ctx.setTransform(state.dpr, 0, 0, state.dpr, 0, 0);

    const scale = clamp(Math.min(state.width, state.height) / 720, 0.85, 1.35);
    state.cellW = Math.round(9.5 * scale);
    state.cellH = Math.round(16 * scale);
    state.fontSize = Math.round(14 * scale);
    state.fontSpec = `700 ${state.fontSize}px ${MONO_FONT}`;
    state.cols = Math.ceil(state.width / state.cellW);
    state.rows = Math.ceil(state.height / state.cellH);

    const total = state.cols * state.rows;
    state.charIdx = new Int16Array(total);
    state.colR = new Uint8Array(total);
    state.colG = new Uint8Array(total);
    state.colB = new Uint8Array(total);
    state.rowShift = new Int16Array(state.rows);
    state.bgField = new Float32Array(total);

    const eyeRx = Math.min(state.width * 0.36, state.height * 0.62);
    const eyeRy = eyeRx * 0.55;
    const cx = state.width * 0.5, cy = state.height * 0.5;

    for (let r = 0; r < state.rows; r++) {
      const ny = ((r + 0.5) * state.cellH - cy) / eyeRy;
      for (let c = 0; c < state.cols; c++) {
        const nx = ((c + 0.5) * state.cellW - cx) / eyeRx;
        let veinVal = 0;
        const radial = Math.hypot(nx, ny * 0.8);
        if (radial > 0.45 && radial < 2.6) {
          for (let v = 0; v < state.veins.length; v++) {
            const segs = state.veins[v];
            for (let s = 0; s < segs.length; s++) {
              const seg = segs[s];
              const hit = Math.exp(-distToSegmentSq(nx, ny * 0.8, seg.x1, seg.y1, seg.x2, seg.y2) / (seg.w * seg.w * 2.2));
              if (hit > veinVal) veinVal = hit;
            }
          }
        }
        const grain = 0.08 + 0.14 * hash2(c * 1.13, r * 1.71);
        const aura = Math.exp(-radial * radial * 0.45) * 0.2;
        state.bgField[r * state.cols + c] = clamp(grain + aura + veinVal * 0.55, 0, 1);
      }
    }
  }

  function spawnTear(normX = null) {
    const x = normX !== null ? clamp(normX, -0.65, 0.65) : (Math.random() - 0.5) * 0.9;
    state.tears.push({ nx: x, bornAt: state.t, speed: 0.18 + Math.random() * 0.14, maxLen: 0.55 + Math.random() * 0.55, thickness: Math.random() > 0.6 ? 1 : 0 });
    if (state.tears.length > 8) state.tears.shift();
  }

  function triggerGlitch(duration = 0.9) {
    state.glitchBurstEnd = Math.max(state.glitchBurstEnd, state.t + duration);
  }

  function pokeEye(clientX) {
    state.flinchStart = state.t;
    state.pokeCount++;
    const nx = ((clientX ?? state.width * 0.5) / state.width - 0.5) * 2;
    spawnTear(clamp(nx * 0.7, -0.6, 0.6));
    if (state.pokeCount % 3 === 0) triggerGlitch(0.85);
  }

  function computeLidOpen(t) {
    let open = Math.pow(smoothstep((t - 0.15) / 1.15), 0.75);
    if (t > state.nextBlink) { state.blinkStart = t; state.nextBlink = t + 3.2 + Math.random() * 3.8; }
    open *= 1 - 0.96 * bump(t, state.blinkStart + 0.09, 0.065);
    open *= 1 - 0.78 * bump(t, state.flinchStart + 0.06, 0.055);
    open *= 1 - (1 - smoothstep(Math.hypot(state.gazeX, state.gazeY) / 0.35)) * 0.14;
    return clamp(open, 0, 1.05);
  }

  function updateKinematics(t, dt) {
    if (state.autoDemo || !state.pointerActive || t - state.lastPointerMove > 5.0) {
      if (t > state.nextSaccade) {
        const a = Math.random() * Math.PI * 2, rad = 0.25 + Math.random() * 0.65;
        state.saccadeX = Math.cos(a) * rad;
        state.saccadeY = Math.sin(a) * rad * 0.65;
        state.nextSaccade = t + 1.1 + Math.random() * 1.9;
      }
      state.targetX = state.saccadeX + Math.sin(t * 1.3) * 0.08;
      state.targetY = state.saccadeY + Math.cos(t * 0.9) * 0.06;
    }
    const follow = 1 - Math.exp(-dt * 9.5);
    state.gazeX += (state.targetX - state.gazeX) * follow;
    state.gazeY += (state.targetY - state.gazeY) * follow;
    state.slitAmount += ((state.slitMode ? 1 : 0) - state.slitAmount) * (1 - Math.exp(-dt * 8));
    if (t > state.nextAutoTear) { if (state.tears.length < 3) spawnTear(); state.nextAutoTear = t + 5.5 + Math.random() * 4.5; }
    if (t > state.nextAutoGlitch) { triggerGlitch(1.1); state.nextAutoGlitch = t + 12.5 + Math.random() * 4.5; }
    const targetGlitch = t < state.glitchBurstEnd ? 0.55 + 0.45 * Math.abs(Math.sin(t * 28.0)) : 0;
    state.glitchStrength += (targetGlitch - state.glitchStrength) * (1 - Math.exp(-dt * 18));
  }

  function renderFrame() {
    const { cols, rows, cellW, cellH, width, height, t } = state;
    const open = computeLidOpen(t);
    const cx = width * 0.5, cy = height * 0.5;
    const eyeRx = Math.min(width * 0.36, height * 0.62);
    const eyeRy = eyeRx * 0.55, sphereR = eyeRx * 0.72;
    const yaw = clamp(state.gazeX * 0.68 + Math.sin(t * 17.3) * 0.008 + Math.sin(t * 3.1) * 0.012, -0.78, 0.78);
    const pitch = clamp(state.gazeY * 0.48 + Math.cos(t * 13.7) * 0.006, -0.55, 0.55);
    const cosY = Math.cos(yaw), sinY = Math.sin(yaw), cosP = Math.cos(pitch), sinP = Math.sin(pitch);
    const pupilR = clamp(0.17 + (1 - clamp(Math.hypot(state.gazeX, state.gazeY), 0, 1)) * 0.05 - bump(t, state.flinchStart + 0.12, 0.25) * 0.06, 0.09, 0.24);
    const irisR = 0.58, flicker = 0.96 + 0.04 * Math.sin(t * 23.0), g = state.glitchStrength;

    for (let r = 0; r < rows; r++) {
      state.rowShift[r] = g > 0.04 && hash2(Math.floor(r / 3), Math.floor(t * 24)) > 1 - g * 0.55
        ? Math.round((hash2(r, Math.floor(t * 30)) - 0.5) * 18 * g) : 0;
    }

    ctx.fillStyle = '#040206';
    ctx.fillRect(0, 0, width, height);
    ctx.font = state.fontSpec;
    ctx.textBaseline = 'middle';
    ctx.textAlign = 'center';

    for (let r = 0; r < rows; r++) {
      const py = (r + 0.5) * cellH, dy = py - cy;
      for (let c = 0; c < cols; c++) {
        const idx = r * cols + c, px = (c + 0.5) * cellW, dx = px - cx;
        const xr = clamp(dx / eyeRx, -1, 1);
        const almond = Math.pow(Math.max(0, 1 - xr * xr), 0.85);
        const upY = cy - eyeRy * almond * (0.06 + 0.94 * open);
        const loY = cy + eyeRy * almond * (0.1 + 0.9 * open);
        let lum = 0, cr = 0, cg = 0, cb = 0;

        if (Math.abs(dx) < eyeRx && py > upY && py < loY && open > 0.02) {
          const sx = dx / sphereR, sy = dy / sphereR, r2 = sx * sx + sy * sy;
          const sz = r2 < 1 ? Math.sqrt(1 - r2) : 0.05;
          const rx1 = sx * cosY - sz * sinY, rz1 = sx * sinY + sz * cosY;
          const ry2 = sy * cosP - rz1 * sinP, rz2 = sy * sinP + rz1 * cosP;
          const theta = Math.acos(clamp(rz2, -1, 1)), phi = Math.atan2(ry2, rx1);
          const lidShadow = 1 - 0.72 * Math.pow(clamp(1 - (py - upY) / (eyeRy * 0.45), 0, 1), 1.8);
          const botShadow = 1 - 0.35 * Math.pow(clamp(1 - (loY - py) / (eyeRy * 0.35), 0, 1), 1.6);
          const shade = (0.35 + 0.65 * Math.pow(clamp(sz, 0, 1), 0.65)) * lidShadow * botShadow;
          const slitDist = Math.hypot(rx1 * (1 + state.slitAmount * 3.4), ry2 * (1 - state.slitAmount * 0.32));

          if (rz2 > 0 && slitDist < pupilR) {
            const edge = smoothstep(slitDist / pupilR);
            lum = 0.06 + 0.14 * edge * edge;
            cr = Math.round(90 * lum); cg = Math.round(12 * lum); cb = Math.round(18 * lum);
          } else if (rz2 > 0 && theta < irisR) {
            const irNorm = clamp((theta - pupilR * 0.72) / (irisR - pupilR * 0.72), 0, 1);
            const fibers = 0.72 + 0.22 * Math.sin(phi * 28 + Math.sin(irNorm * 9) * 1.5) + 0.14 * Math.sin(phi * 53 - irNorm * 14);
            const limbal = 1 - 0.62 * Math.pow(smoothstep((irNorm - 0.76) / 0.24), 1.5);
            const corona = 0.58 + 0.42 * Math.exp(-Math.pow((irNorm - 0.36) / 0.38, 2));
            lum = clamp(fibers * corona * limbal * (0.45 + 0.55 * shade) * 1.28, 0.22, 1);
            cr = Math.round(clamp(255 * (0.58 + 0.42 * lum), 0, 255));
            cg = Math.round(clamp(26 * lum * lum, 0, 255));
            cb = Math.round(clamp(34 * lum * lum, 0, 255));
          } else {
            const edgeProx = clamp((Math.abs(dx) / eyeRx - 0.38) / 0.62, 0, 1);
            const sVein = edgeProx * Math.pow(Math.max(0, Math.sin(phi * 11 + theta * 7 + Math.sin(dx * 0.05) * 2)), 4);
            lum = clamp(0.86 * shade * (0.88 + 0.12 * hash2(c, r)), 0.08, 1);
            const red = clamp(sVein * 0.85 + edgeProx * 0.22, 0, 0.85);
            cr = Math.round(clamp(235 * lum + 20 * red, 0, 255));
            cg = Math.round(clamp(228 * lum * (1 - red * 0.85), 0, 255));
            cb = Math.round(clamp(225 * lum * (1 - red * 0.88), 0, 255));
          }
          const specX = dx + eyeRx * 0.22, specY = dy + eyeRy * 0.26;
          const spec = Math.exp(-(specX * specX + specY * specY) / (eyeRx * eyeRx * 0.014));
          if (spec > 0.22) {
            const sAmt = clamp((spec - 0.22) * 1.4, 0, 1) * lidShadow;
            lum = Math.max(lum, 0.95 * sAmt);
            cr = Math.round(cr + (255 - cr) * sAmt); cg = Math.round(cg + (255 - cg) * sAmt); cb = Math.round(cb + (255 - cb) * sAmt);
          }
          const distLid = Math.min(Math.abs(py - upY), Math.abs(py - loY));
          if (distLid < cellH * 0.85) {
            const rim = 1 - distLid / (cellH * 0.85);
            cr = Math.round(cr * (1 - rim * 0.35) + 140 * rim * 0.35);
            cg = Math.round(cg * (1 - rim * 0.6)); cb = Math.round(cb * (1 - rim * 0.6));
          }
        } else {
          const bg = state.bgField[idx];
          lum = bg * (0.78 + 0.22 * Math.sin(t * 2.1 + r * 0.09)) * (open > 0.02 ? 1 : smoothstep(t / 0.8)) * 0.58;
          cr = Math.round(clamp(165 * lum + 24 * bg * bg, 0, 255));
          cg = Math.round(clamp(18 * lum, 0, 255)); cb = Math.round(clamp(24 * lum, 0, 255));
        }
        lum *= flicker;
        state.charIdx[idx] = clamp(Math.floor(lum * (RAMP_LEN - 1) + 0.5), 0, RAMP_LEN - 1);
        state.colR[idx] = cr; state.colG[idx] = cg; state.colB[idx] = cb;
      }
    }

    for (let i = 0; i < state.tears.length; i++) {
      const tear = state.tears[i], age = t - tear.bornAt;
      if (age < 0) continue;
      const tx = cx + tear.nx * eyeRx, xr = clamp(tear.nx, -1, 1);
      const startY = cy + eyeRy * Math.pow(Math.max(0, 1 - xr * xr), 0.85) * (0.1 + 0.9 * open);
      const tCol = Math.floor(tx / cellW), sRow = Math.floor(startY / cellH);
      const lenRows = Math.max(1, Math.floor(Math.min(age * tear.speed * height, tear.maxLen * height) / cellH));
      for (let j = 0; j < lenRows; j++) {
        const rr = sRow + j; if (rr < 0 || rr >= rows) continue;
        const isTip = j >= lenRows - 2, fadeTail = 0.45 + 0.55 * (j / lenRows);
        for (let dc = -tear.thickness; dc <= tear.thickness; dc++) {
          if (!isTip && dc !== 0) continue;
          const cc = tCol + dc; if (cc < 0 || cc >= cols) continue;
          const idx = rr * cols + cc;
          state.charIdx[idx] = isTip ? -4 : -1;
          state.colR[idx] = Math.round(clamp((isTip ? 255 : 210) * fadeTail, 0, 255));
          state.colG[idx] = isTip ? 28 : 10; state.colB[idx] = isTip ? 38 : 16;
        }
      }
    }

    const splitPx = g > 0.06 ? Math.round(3 + 11 * g) : 0, tTick = Math.floor(t * 28);
    const cyanStyle = splitPx > 0 ? `rgba(0,245,255,${(0.38 * g).toFixed(2)})` : '';
    const redStyle = splitPx > 0 ? `rgba(255,20,40,${(0.55 * g).toFixed(2)})` : '';
    let lastFill = '';
    for (let r = 0; r < rows; r++) {
      const shift = state.rowShift[r], py = (r + 0.5) * cellH;
      const rowGlitch = g > 0.08 && (shift !== 0 || hash2(r, tTick) > 1 - g * 0.25);
      for (let c = 0; c < cols; c++) {
        const idx = r * cols + (((c - shift) % cols + cols) % cols);
        const ci = state.charIdx[idx]; if (ci === 0) continue;
        const cr = state.colR[idx], cg = state.colG[idx], cb = state.colB[idx];
        if (cr + cg + cb < 18) continue;
        const ch = ci < 0 ? TEAR_CHARS[Math.min(TEAR_CHARS.length - 1, -ci - 1)]
          : (rowGlitch && hash2(c * 1.7 + tTick, r) > 0.72) ? GLITCH_CHARS[(c * 13 + r * 7 + tTick) % GLITCH_LEN] : RAMP[ci];
        const px = (c + 0.5) * cellW;
        if (splitPx > 0 && (rowGlitch || cr > 150)) {
          ctx.fillStyle = cyanStyle; ctx.fillText(ch, px + splitPx, py);
          ctx.fillStyle = redStyle; ctx.fillText(ch, px - splitPx, py);
          lastFill = redStyle;
        }
        const fill = `rgb(${cr & 248},${cg & 248},${cb & 248})`;
        if (fill !== lastFill) { ctx.fillStyle = fill; lastFill = fill; }
        ctx.fillText(ch, px, py);
      }
    }
  }

  function tick(now) {
    if (!running) return;
    const dt = Math.min(0.05, (now - prevNow) / 1000);
    prevNow = now;
    state.t = (now - state.startTime) / 1000;
    updateKinematics(state.t, dt);
    renderFrame();
    rafId = requestAnimationFrame(tick);
  }

  function start() {
    if (running) return;
    running = true;
    prevNow = performance.now();
    rebuildGrid();
    rafId = requestAnimationFrame(tick);
  }

  function stop() {
    running = false;
    if (rafId) { cancelAnimationFrame(rafId); rafId = 0; }
  }

  window.addEventListener('mousemove', (e) => {
    if (!running) return;
    state.targetX = clamp((e.clientX / state.width - 0.5) * 2, -1.15, 1.15);
    state.targetY = clamp((e.clientY / state.height - 0.5) * 2, -1.15, 1.15);
    state.pointerActive = true; state.lastPointerMove = state.t;
  });
  canvas.addEventListener('mousedown', (e) => { if (running) pokeEye(e.clientX); });
  window.addEventListener('resize', () => { if (running) rebuildGrid(); });
  window.addEventListener('keydown', (e) => {
    if (!running || e.repeat) return;
    const tag = (document.activeElement?.tagName || '').toUpperCase();
    if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;
    const k = e.key.toLowerCase();
    if (k === 'g') triggerGlitch(1.2);
    else if (k === 't') spawnTear();
    else if (k === 's') state.slitMode = !state.slitMode;
    else if (k === 'a') state.autoDemo = !state.autoDemo;
  });

  generateVeins();
  window.KashiEye = { start, stop, poke: () => pokeEye(state.width * 0.5), glitch: () => triggerGlitch(1.1) };

  const loginView = document.getElementById('loginView');
  if (loginView && !loginView.classList.contains('hidden')) start();
})();
