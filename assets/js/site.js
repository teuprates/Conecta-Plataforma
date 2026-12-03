/* CONECTA — interações do site público (sem dependências) */
(() => {
  'use strict';
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const saveData = !!(navigator.connection && navigator.connection.saveData);
  const canHover = matchMedia('(hover: hover)').matches;
  const ARW = '<svg class="arw" width="14" height="14" viewBox="0 0 14 14" aria-hidden="true"><path d="M3.2 1.6 10.8 7l-7.6 5.4" fill="none" stroke="currentColor" stroke-width="2"/></svg>';
  const PLAY = '<svg class="playg" viewBox="0 0 78.8 100" aria-hidden="true"><path d="M78.8 40.1v19.8L0 100V80l59.9-30L0 20V0z" fill="currentColor"/></svg>';
  const X = '<svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" stroke="currentColor" stroke-width="1.8" fill="none"/></svg>';
  const ZOOM = '<svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6" stroke="currentColor" stroke-width="1.8" fill="none"/><path d="m20 20-4.5-4.5M11 8v6M8 11h6" stroke="currentColor" stroke-width="1.8"/></svg>';
  const SOUND_ON = '<svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9h4l5-4v14l-5-4H4z" fill="currentColor"/><path d="M16 8.5a5 5 0 0 1 0 7M18.5 6a8.5 8.5 0 0 1 0 12" stroke="currentColor" stroke-width="1.8" fill="none"/></svg>';
  const SOUND_OFF = '<svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9h4l5-4v14l-5-4H4z" fill="currentColor"/><path d="m16 9 6 6M22 9l-6 6" stroke="currentColor" stroke-width="1.8"/></svg>';

  /* ---------- Títulos: palavras sobem a partir de uma máscara ---------- */
  function splitWords(el) {
    let i = 0;
    const walk = (node) => {
      Array.from(node.childNodes).forEach((n) => {
        if (n.nodeType === 3) {
          const frag = document.createDocumentFragment();
          n.textContent.split(/(\s+)/).forEach((part) => {
            if (!part) return;
            if (/^\s+$/.test(part)) { frag.appendChild(document.createTextNode(' ')); return; }
            const w = document.createElement('span');
            w.className = 'w';
            const s = document.createElement('span');
            s.textContent = part;
            s.style.setProperty('--i', i++);
            w.appendChild(s);
            frag.appendChild(w);
          });
          n.replaceWith(frag);
        } else if (n.nodeType === 1 && n.tagName !== 'BR') {
          walk(n);
        }
      });
    };
    walk(el);
  }

  /* ---------- Revelação progressiva ---------- */
  const io = 'IntersectionObserver' in window
    ? new IntersectionObserver((entries) => {
        entries.forEach((e) => {
          if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
        });
      }, { rootMargin: '0px 0px -6% 0px', threshold: 0.06 })
    : null;
  const reveal = (el) => (io ? io.observe(el) : el.classList.add('is-in'));
  if (!reduce) $$('[data-split]').forEach(splitWords);
  $$('[data-split], [data-reveal], .wipe, .sec[data-spine], .inst').forEach(reveal);
  // Segurança: nada fica escondido se o observador falhar
  setTimeout(() => $$('[data-reveal]:not(.is-in), .wipe:not(.is-in), [data-split]:not(.is-in)').forEach((el) => {
    const r = el.getBoundingClientRect();
    if (r.top < innerHeight && r.bottom > 0) el.classList.add('is-in');
  }), 1800);

  /* ---------- Navegação ---------- */
  const nav = $('[data-nav]');
  let lastY = scrollY;
  const onScroll = () => {
    const y = scrollY;
    if (!nav) return;
    nav.classList.toggle('is-solid', y > 12);
    if (!document.body.classList.contains('menu-open')) {
      if (y > 560 && y > lastY + 6) nav.classList.add('is-hidden');
      else if (y < lastY - 6 || y < 560) nav.classList.remove('is-hidden');
    }
    lastY = y;
  };
  addEventListener('scroll', () => requestAnimationFrame(onScroll), { passive: true });
  onScroll();

  const menu = $('[data-menu]');
  const toggle = $('[data-menu-toggle]');
  const setMenu = (open) => {
    if (!menu || !toggle) return;
    menu.classList.toggle('is-open', open);
    document.body.classList.toggle('menu-open', open);
    toggle.setAttribute('aria-expanded', String(open));
    menu.setAttribute('aria-hidden', String(!open));
    const sr = toggle.querySelector('.sr');
    if (sr) sr.textContent = open ? 'Fechar menu' : 'Abrir menu';
    document.documentElement.style.overflow = open ? 'hidden' : '';
    if (open) nav.classList.remove('is-hidden');
  };
  toggle && toggle.addEventListener('click', () => setMenu(!menu.classList.contains('is-open')));
  menu && menu.addEventListener('click', (e) => { if (e.target.closest('a')) setMenu(false); });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && menu && menu.classList.contains('is-open')) { setMenu(false); toggle.focus(); }
  });

  /* ---------- Vídeos ---------- */
  const pauseOthers = (keep) => $$('video').forEach((v) => { if (v !== keep && !v.muted && !v.paused) v.pause(); });

  const autoIO = 'IntersectionObserver' in window ? new IntersectionObserver((entries) => {
    entries.forEach((e) => {
      const v = e.target;
      if (e.isIntersecting) {
        if (!v.getAttribute('src')) v.src = v.dataset.autoplay;
        v.play().catch(() => {});
      } else if (!v.paused) {
        v.pause();
      }
    });
  }, { threshold: 0.2 }) : null;
  $$('video[data-autoplay]').forEach((v) => {
    if (reduce || saveData || !autoIO) return;
    if (v.hasAttribute('data-desktop-only') && !matchMedia('(min-width: 900px)').matches) return;
    v.muted = true;
    v.addEventListener('playing', () => v.classList.add('is-playing'));
    autoIO.observe(v);
  });

  if (canHover && !reduce && !saveData) {
    $$('.card').forEach((card) => {
      const v = card.querySelector('video[data-preview]');
      if (!v) return;
      let t;
      v.addEventListener('playing', () => v.classList.add('is-playing'));
      const start = () => { t = setTimeout(() => { if (!v.getAttribute('src')) v.src = v.dataset.preview; v.muted = true; v.play().catch(() => {}); }, 160); };
      const stop = () => { clearTimeout(t); v.pause(); v.classList.remove('is-playing'); };
      card.addEventListener('mouseenter', start);
      card.addEventListener('mouseleave', stop);
      card.addEventListener('focus', start);
      card.addEventListener('blur', stop);
    });
  }

  $$('[data-player]').forEach((p) => {
    const v = p.querySelector('video');
    const b = p.querySelector('.player__play');
    if (!v || !b) return;
    b.addEventListener('click', () => {
      if (!v.getAttribute('src')) v.src = v.dataset.src;
      v.controls = true;
      v.muted = false;
      pauseOthers(v);
      p.classList.add('is-playing');
      v.play().catch(() => { v.muted = true; v.play().catch(() => {}); });
    });
    v.addEventListener('ended', () => { p.classList.remove('is-playing'); v.controls = false; v.load(); });
  });

  $$('a[href="#showreel"]').forEach((a) => a.addEventListener('click', (e) => {
    const sec = $('#showreel');
    const btn = sec && sec.querySelector('.player__play');
    if (!btn) return;
    e.preventDefault();
    sec.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'center' });
    btn.click();
  }));

  /* ---------- Carrosséis (gestos nativos + setas + teclado) ---------- */
  $$('[data-carousel]').forEach((car) => {
    const track = car.querySelector('.car__track');
    const slides = Array.from(track.children);
    const count = car.querySelector('.car__count b');
    const dots = $$('.car__dots i', car);
    const prev = car.querySelector('[data-dir="-1"]');
    const next = car.querySelector('[data-dir="1"]');
    let idx = 0;
    const center = (s) => s.offsetLeft + s.offsetWidth / 2;
    const go = (i) => {
      i = Math.max(0, Math.min(slides.length - 1, i));
      track.scrollTo({ left: center(slides[i]) - track.clientWidth / 2, behavior: reduce ? 'auto' : 'smooth' });
    };
    const update = () => {
      const c = track.scrollLeft + track.clientWidth / 2;
      let best = 0, bd = Infinity;
      slides.forEach((s, i) => { const d = Math.abs(center(s) - c); if (d < bd) { bd = d; best = i; } });
      idx = best;
      if (count) count.textContent = String(idx + 1);
      dots.forEach((d, i) => d.classList.toggle('on', i === idx));
      if (prev) prev.disabled = idx === 0;
      if (next) next.disabled = idx === slides.length - 1;
    };
    let raf = 0;
    track.addEventListener('scroll', () => { cancelAnimationFrame(raf); raf = requestAnimationFrame(update); }, { passive: true });
    prev && prev.addEventListener('click', () => go(idx - 1));
    next && next.addEventListener('click', () => go(idx + 1));
    track.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowRight') { e.preventDefault(); go(idx + 1); }
      if (e.key === 'ArrowLeft') { e.preventDefault(); go(idx - 1); }
    });
    addEventListener('resize', update);
    update();
  });

  /* ---------- Filtros (Conecta Motion) ---------- */
  $$('[data-filter]').forEach((bar) => {
    const target = bar.parentElement.querySelector('[data-filter-target]');
    if (!target) return;
    bar.addEventListener('click', (e) => {
      const b = e.target.closest('button');
      if (!b) return;
      $$('button', bar).forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
      const val = b.dataset.value;
      $$('[data-type]', target).forEach((it) => it.classList.toggle('is-hidden', !!val && it.dataset.type !== val));
    });
  });

  /* ---------- Histórico: o botão "voltar" do celular fecha o visualizador ---------- */
  let viewerClose = null;
  const pushViewer = (close) => {
    viewerClose = close;
    try { history.pushState({ conectaViewer: 1 }, ''); } catch (e) { /* ignore */ }
  };
  const popViewer = () => {
    if (history.state && history.state.conectaViewer) { history.back(); return true; }
    return false;
  };
  addEventListener('popstate', () => { if (viewerClose) { const c = viewerClose; viewerClose = null; c(true); } });

  const visible = (el) => !el.closest('.is-hidden');
  const lockScroll = (on) => document.documentElement.classList.toggle('lb-lock', on);

  /* ---------- Visualizador de imagens e vídeos horizontais ---------- */
  const LB = { el: null, items: [], i: 0, opener: null, z: { s: 1, x: 0, y: 0 } };

  function lbBuild() {
    const el = document.createElement('div');
    el.className = 'lb';
    el.setAttribute('role', 'dialog');
    el.setAttribute('aria-modal', 'true');
    el.setAttribute('aria-label', 'Visualizador de mídia');
    el.innerHTML = '<div class="lb__top"><span class="lb__count" aria-live="polite"></span><div class="lb__tools">'
      + '<button class="lb__btn" type="button" data-zoom aria-label="Ampliar imagem">' + ZOOM + '</button>'
      + '<button class="lb__btn" type="button" data-close aria-label="Fechar">' + X + '</button></div></div>'
      + '<div class="lb__stage"><button class="lb__nav lb__nav--prev" type="button" aria-label="Anterior">' + ARW + '</button>'
      + '<div class="lb__slide"></div><button class="lb__nav lb__nav--next" type="button" aria-label="Próxima">' + ARW + '</button></div>'
      + '<div class="lb__cap"></div>';
    document.body.appendChild(el);
    LB.el = el;
    el.querySelector('[data-close]').addEventListener('click', () => lbClose());
    el.querySelector('.lb__nav--prev').addEventListener('click', () => lbShow(LB.i - 1));
    el.querySelector('.lb__nav--next').addEventListener('click', () => lbShow(LB.i + 1));
    el.querySelector('[data-zoom]').addEventListener('click', () => {
      const img = el.querySelector('.lb__slide img');
      if (!img) return;
      const r = img.getBoundingClientRect();
      zoomTo(img, LB.z.s > 1 ? 1 : 2.5, r.left + r.width / 2, r.top + r.height / 2);
    });
    const slide = el.querySelector('.lb__slide');
    slide.addEventListener('click', (e) => { if (e.target === slide && LB.z.s === 1) lbClose(); });
    gestures(el.querySelector('.lb__stage'));
    el.addEventListener('keydown', (e) => {
      if (e.key === 'Tab') {
        const f = $$('button:not([hidden]), video, a[href]', el).filter((x) => x.offsetParent !== null);
        if (!f.length) return;
        const first = f[0], last = f[f.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
      }
    });
  }

  function lbOpen(group, opener) {
    if (!LB.el) lbBuild();
    LB.items = $$('[data-lb]').filter((x) => x.dataset.lb === group && visible(x));
    LB.opener = opener;
    LB.i = Math.max(0, LB.items.indexOf(opener));
    LB.el.classList.add('is-open');
    lockScroll(true);
    lbShow(LB.i);
    LB.el.querySelector('[data-close]').focus({ preventScroll: true });
    pushViewer(lbClose);
  }

  function lbClose(fromHistory) {
    if (!LB.el || !LB.el.classList.contains('is-open')) return;
    LB.el.classList.remove('is-open');
    const v = LB.el.querySelector('video');
    if (v) { v.pause(); v.removeAttribute('src'); v.load(); }
    setTimeout(() => { if (!LB.el.classList.contains('is-open')) LB.el.querySelector('.lb__slide').innerHTML = ''; }, 350);
    lockScroll(false);
    if (LB.opener) LB.opener.focus({ preventScroll: true });
    if (!fromHistory) { viewerClose = null; popViewer(); }
  }

  function lbShow(i) {
    const n = LB.items.length;
    if (!n) return;
    LB.i = (i + n) % n;
    const it = LB.items[LB.i];
    const slide = LB.el.querySelector('.lb__slide');
    const old = slide.querySelector('video');
    if (old) { old.pause(); old.removeAttribute('src'); old.load(); }
    slide.innerHTML = '';
    slide.style.transform = '';
    LB.z = { s: 1, x: 0, y: 0 };
    const isVideo = it.dataset.type === 'video';
    LB.el.querySelector('[data-zoom]').hidden = isVideo;
    if (isVideo) {
      const v = document.createElement('video');
      v.controls = true;
      v.playsInline = true;
      v.setAttribute('playsinline', '');
      if (it.dataset.poster) v.poster = it.dataset.poster;
      v.src = it.dataset.src;
      slide.appendChild(v);
      pauseOthers(v);
      v.play().catch(() => {});
    } else {
      const img = new Image();
      img.decoding = 'async';
      img.alt = it.dataset.caption || '';
      img.src = it.dataset.src;
      img.draggable = false;
      slide.appendChild(img);
    }
    LB.el.querySelector('.lb__count').textContent = n > 1 ? (LB.i + 1) + ' / ' + n : '';
    const cap = LB.el.querySelector('.lb__cap');
    cap.textContent = it.dataset.caption || '';
    if (it.dataset.href) {
      const a = document.createElement('a');
      a.href = it.dataset.href;
      a.textContent = 'Ver projeto';
      cap.appendChild(a);
    }
    $$('.lb__nav', LB.el).forEach((b) => { b.hidden = n < 2; });
    [LB.i + 1, LB.i - 1].forEach((k) => {
      const nb = LB.items[(k + n) % n];
      if (nb && nb.dataset.type !== 'video') { const im = new Image(); im.src = nb.dataset.src; }
    });
  }

  function applyZoom(img) {
    img.style.transform = 'translate(' + LB.z.x + 'px,' + LB.z.y + 'px) scale(' + LB.z.s + ')';
    img.classList.toggle('is-zoomed', LB.z.s > 1);
  }
  function clampZoom(img) {
    const w = img.offsetWidth, h = img.offsetHeight, s = LB.z.s;
    LB.z.x = Math.min(0, Math.max(w - w * s, LB.z.x));
    LB.z.y = Math.min(0, Math.max(h - h * s, LB.z.y));
  }
  function zoomTo(img, s, cx, cy) {
    s = Math.max(1, Math.min(5, s));
    const r = img.getBoundingClientRect();
    const ox = r.left - LB.z.x, oy = r.top - LB.z.y;
    const px = cx - ox, py = cy - oy;
    LB.z.x = px - (px - LB.z.x) * (s / LB.z.s);
    LB.z.y = py - (py - LB.z.y) * (s / LB.z.s);
    LB.z.s = s;
    if (s === 1) { LB.z.x = 0; LB.z.y = 0; }
    clampZoom(img);
    img.style.transition = 'transform .25s';
    applyZoom(img);
    setTimeout(() => { img.style.transition = ''; }, 260);
  }

  function gestures(stage) {
    const pts = new Map();
    let start = null, pinch = null, lastTap = 0, moved = false;
    const img = () => stage.querySelector('.lb__slide img');
    const slide = () => stage.querySelector('.lb__slide');
    stage.addEventListener('pointerdown', (e) => {
      if (e.target.closest('button, video')) return;
      pts.set(e.pointerId, { x: e.clientX, y: e.clientY });
      stage.setPointerCapture(e.pointerId);
      moved = false;
      if (pts.size === 1) start = { x: e.clientX, y: e.clientY, zx: LB.z.x, zy: LB.z.y, t: Date.now() };
      if (pts.size === 2 && img()) {
        const [a, b] = Array.from(pts.values());
        pinch = { d: Math.hypot(a.x - b.x, a.y - b.y), s: LB.z.s, mx: (a.x + b.x) / 2, my: (a.y + b.y) / 2 };
      }
    });
    stage.addEventListener('pointermove', (e) => {
      if (!pts.has(e.pointerId)) return;
      pts.set(e.pointerId, { x: e.clientX, y: e.clientY });
      const im = img();
      if (pinch && pts.size === 2 && im) {
        const [a, b] = Array.from(pts.values());
        const d = Math.hypot(a.x - b.x, a.y - b.y);
        const mx = (a.x + b.x) / 2, my = (a.y + b.y) / 2;
        const target = Math.max(1, Math.min(5, pinch.s * d / pinch.d));
        const r = im.getBoundingClientRect();
        const ox = r.left - LB.z.x, oy = r.top - LB.z.y;
        const px = mx - ox, py = my - oy;
        LB.z.x = px - (px - LB.z.x) * (target / LB.z.s) + (mx - pinch.mx);
        LB.z.y = py - (py - LB.z.y) * (target / LB.z.s) + (my - pinch.my);
        LB.z.s = target;
        pinch.mx = mx; pinch.my = my;
        clampZoom(im);
        applyZoom(im);
        moved = true;
        return;
      }
      if (!start || pts.size !== 1) return;
      const dx = e.clientX - start.x, dy = e.clientY - start.y;
      if (Math.abs(dx) > 6 || Math.abs(dy) > 6) moved = true;
      if (LB.z.s > 1 && im) {
        LB.z.x = start.zx + dx; LB.z.y = start.zy + dy;
        clampZoom(im);
        applyZoom(im);
      } else if (LB.items.length > 1 || dy > 0) {
        const sl = slide();
        sl.style.transition = 'none';
        sl.style.transform = Math.abs(dx) > Math.abs(dy) ? 'translateX(' + dx + 'px)' : 'translateY(' + Math.max(0, dy) + 'px)';
        sl.style.opacity = Math.abs(dy) > Math.abs(dx) ? String(Math.max(.3, 1 - dy / 400)) : '1';
      }
    });
    const end = (e) => {
      if (!pts.has(e.pointerId)) return;
      pts.delete(e.pointerId);
      if (pinch && pts.size < 2) { pinch = null; start = null; return; }
      if (!start) return;
      const dx = e.clientX - start.x, dy = e.clientY - start.y;
      const sl = slide();
      sl.style.transition = '';
      sl.style.opacity = '';
      if (LB.z.s === 1 && moved) {
        if (Math.abs(dx) > 60 && Math.abs(dx) > Math.abs(dy) && LB.items.length > 1) { lbShow(LB.i + (dx < 0 ? 1 : -1)); start = null; return; }
        if (dy > 110 && Math.abs(dy) > Math.abs(dx)) { lbClose(); start = null; return; }
      }
      sl.style.transform = '';
      if (!moved && img() && e.target === img()) {
        const now = Date.now();
        if (now - lastTap < 320) { zoomTo(img(), LB.z.s > 1 ? 1 : 2.5, e.clientX, e.clientY); lastTap = 0; }
        else lastTap = now;
      }
      start = null;
    };
    stage.addEventListener('pointerup', end);
    stage.addEventListener('pointercancel', end);
    stage.addEventListener('wheel', (e) => {
      const im = img();
      if (!im) return;
      e.preventDefault();
      zoomTo(im, LB.z.s * (e.deltaY < 0 ? 1.18 : 1 / 1.18), e.clientX, e.clientY);
    }, { passive: false });
    stage.addEventListener('dblclick', (e) => { if (img() && e.target === img() && e.pointerType !== 'touch') e.preventDefault(); });
  }

  /* ---------- Feed imersivo para vídeos verticais ---------- */
  const FD = { el: null, opener: null, io: null, muted: false };

  function feedOpen(group, opener) {
    const items = $$('[data-feed]').filter((x) => x.dataset.feed === group && visible(x));
    if (!items.length) return;
    FD.opener = opener;
    const startIdx = Math.max(0, items.indexOf(opener));
    const el = document.createElement('div');
    el.className = 'feed';
    el.setAttribute('role', 'dialog');
    el.setAttribute('aria-modal', 'true');
    el.setAttribute('aria-label', 'Vídeos verticais');
    el.innerHTML = '<div class="feed__bar"><button class="lb__btn" type="button" data-mute aria-label="Desativar som">' + SOUND_ON + '</button>'
      + '<button class="lb__btn" type="button" data-close aria-label="Fechar">' + X + '</button></div>'
      + '<div class="feed__track"></div>'
      + (items.length > 1 ? '<div class="feed__nav"><button type="button" data-step="-1" aria-label="Vídeo anterior">' + ARW + '</button><button type="button" data-step="1" aria-label="Próximo vídeo">' + ARW + '</button></div><p class="feed__hint">Deslize para ver mais</p>' : '');
    const track = el.querySelector('.feed__track');
    items.forEach((it) => {
      const sec = document.createElement('section');
      sec.className = 'feed__item';
      const v = document.createElement('video');
      v.loop = true;
      v.playsInline = true;
      v.setAttribute('playsinline', '');
      v.preload = 'none';
      v.dataset.src = it.dataset.src;
      if (it.dataset.poster) v.poster = it.dataset.poster;
      sec.appendChild(v);
      const pause = document.createElement('div');
      pause.className = 'feed__pause';
      pause.innerHTML = '<span>' + PLAY + '</span>';
      sec.appendChild(pause);
      const info = document.createElement('div');
      info.className = 'feed__info';
      const t = document.createElement('b');
      t.textContent = it.dataset.title || it.dataset.caption || '';
      info.appendChild(t);
      if (it.dataset.sub) { const s = document.createElement('span'); s.textContent = it.dataset.sub; info.appendChild(s); }
      if (it.dataset.href) { const a = document.createElement('a'); a.href = it.dataset.href; a.innerHTML = '<span>Ver projeto</span>' + ARW; info.appendChild(a); }
      sec.appendChild(info);
      sec.addEventListener('click', (e) => {
        if (e.target.closest('a, button')) return;
        if (v.paused) { v.play().catch(() => {}); sec.classList.remove('is-paused'); }
        else { v.pause(); sec.classList.add('is-paused'); }
      });
      track.appendChild(sec);
    });
    document.body.appendChild(el);
    FD.el = el;
    lockScroll(true);
    requestAnimationFrame(() => el.classList.add('is-open'));
    track.scrollTop = startIdx * track.clientHeight;

    const vids = $$('video', track);
    const playVid = (v) => {
      if (!v.getAttribute('src')) v.src = v.dataset.src;
      v.muted = FD.muted;
      const p = v.play();
      if (p && p.catch) p.catch(() => { FD.muted = true; v.muted = true; syncMute(); v.play().catch(() => {}); });
    };
    const syncMute = () => {
      const b = el.querySelector('[data-mute]');
      b.innerHTML = FD.muted ? SOUND_OFF : SOUND_ON;
      b.setAttribute('aria-label', FD.muted ? 'Ativar som' : 'Desativar som');
      vids.forEach((v) => { v.muted = FD.muted; });
    };
    // primeira reprodução ainda dentro do gesto do usuário (necessário no iOS para áudio)
    FD.muted = false;
    playVid(vids[startIdx]);
    FD.io = new IntersectionObserver((entries) => {
      entries.forEach((e) => {
        const v = e.target.querySelector('video');
        if (e.isIntersecting && e.intersectionRatio > 0.6) {
          vids.forEach((o) => { if (o !== v && !o.paused) o.pause(); });
          e.target.classList.remove('is-paused');
          playVid(v);
          const nx = vids[vids.indexOf(v) + 1];
          if (nx && !nx.getAttribute('src')) { nx.src = nx.dataset.src; nx.preload = 'metadata'; }
        } else if (!v.paused) {
          v.pause();
        }
      });
    }, { root: track, threshold: [0, 0.6, 1] });
    $$('.feed__item', track).forEach((s) => FD.io.observe(s));
    el.querySelector('[data-close]').addEventListener('click', () => feedClose());
    el.querySelector('[data-mute]').addEventListener('click', () => {
      FD.muted = !FD.muted;
      syncMute();
      const cur = vids.find((v) => !v.paused);
      if (cur) cur.play().catch(() => {});
    });
    $$('[data-step]', el).forEach((b) => b.addEventListener('click', () => {
      track.scrollBy({ top: Number(b.dataset.step) * track.clientHeight, behavior: reduce ? 'auto' : 'smooth' });
    }));
    el.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        track.scrollBy({ top: (e.key === 'ArrowDown' ? 1 : -1) * track.clientHeight, behavior: reduce ? 'auto' : 'smooth' });
      }
    });
    el.querySelector('[data-close]').focus({ preventScroll: true });
    pushViewer(feedClose);
  }

  function feedClose(fromHistory) {
    if (!FD.el) return;
    const el = FD.el;
    FD.el = null;
    if (FD.io) FD.io.disconnect();
    $$('video', el).forEach((v) => { v.pause(); v.removeAttribute('src'); v.load(); });
    el.classList.remove('is-open');
    setTimeout(() => el.remove(), 320);
    lockScroll(false);
    if (FD.opener) FD.opener.focus({ preventScroll: true });
    if (!fromHistory) { viewerClose = null; popViewer(); }
  }

  document.addEventListener('keydown', (e) => {
    if (FD.el && e.key === 'Escape') { feedClose(); return; }
    if (!LB.el || !LB.el.classList.contains('is-open')) return;
    if (e.key === 'Escape') lbClose();
    if (e.key === 'ArrowRight') lbShow(LB.i + 1);
    if (e.key === 'ArrowLeft') lbShow(LB.i - 1);
  });

  document.addEventListener('click', (e) => {
    const t = e.target.closest('[data-lb], [data-feed]');
    if (!t || e.defaultPrevented) return;
    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || (e.button && e.button !== 0)) return;
    e.preventDefault();
    if (t.dataset.feed) feedOpen(t.dataset.feed, t);
    else lbOpen(t.dataset.lb, t);
  });

  /* ---------- Formulário ---------- */
  $$('[data-form]').forEach((f) => f.addEventListener('submit', () => {
    const b = f.querySelector('[type="submit"]');
    if (!b) return;
    setTimeout(() => { b.disabled = true; }, 0);
    const s = b.querySelector('span');
    if (s) s.textContent = 'Enviando…';
  }));
})();
