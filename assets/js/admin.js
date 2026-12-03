/* CONECTA — painel administrativo (sem dependências) */
(() => {
  'use strict';
  const C = window.CONECTA || { base: '', csrf: '', chunk: 4194304, maxUpload: 2147483648 };
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
  const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  const fmtBytes = (b) => {
    const u = ['B', 'KB', 'MB', 'GB', 'TB']; let i = 0; b = Number(b) || 0;
    while (b >= 1024 && i < u.length - 1) { b /= 1024; i++; }
    return b.toLocaleString('pt-BR', { maximumFractionDigits: i > 1 ? 1 : 0 }) + ' ' + u[i];
  };
  const fmtTime = (s) => {
    s = Math.max(0, Math.round(s));
    if (s < 60) return s + ' s';
    const m = Math.floor(s / 60), r = s % 60;
    return m < 60 ? m + ' min ' + (r ? r + ' s' : '') : Math.floor(m / 60) + ' h ' + (m % 60) + ' min';
  };
  const ICON = {
    film: '<svg class="ico" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="4" width="18" height="16"/><path d="M7 4v16M17 4v16M3 9h4M3 15h4M17 9h4M17 15h4"/></svg>',
    image: '<svg class="ico" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="4" width="18" height="16"/><circle cx="9" cy="10" r="2"/><path d="m21 17-5.5-5.5L5 20"/></svg>',
    file: '<svg class="ico" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4"/></svg>',
    drag: '<svg class="ico" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="square"><path d="M9 6h.01M15 6h.01M9 12h.01M15 12h.01M9 18h.01M15 18h.01"/></svg>',
    up: '<svg class="ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m6 15 6-6 6 6"/></svg>',
    down: '<svg class="ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m6 9 6 6 6-6"/></svg>',
    x: '<svg class="ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 6l12 12M18 6 6 18"/></svg>',
  };

  /* ---------- Comunicação com a API ---------- */
  async function api(path, opts = {}) {
    const headers = { 'X-CSRF-Token': C.csrf, Accept: 'application/json' };
    let body = opts.body;
    if (opts.json !== undefined) { headers['Content-Type'] = 'application/json'; body = JSON.stringify(opts.json); }
    const res = await fetch(C.base + '/admin/api/' + path, { method: opts.method || (body !== undefined ? 'POST' : 'GET'), headers, body, credentials: 'same-origin' });
    let data = {};
    try { data = await res.json(); } catch (e) { /* resposta vazia */ }
    if (!res.ok) {
      const err = new Error(data.error || 'Falha na comunicação com o servidor (' + res.status + ').');
      err.status = res.status; err.data = data;
      throw err;
    }
    return data;
  }

  const toastEl = $('[data-toast]');
  let toastT;
  function toast(msg, isErr) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.classList.toggle('is-err', !!isErr);
    toastEl.hidden = false;
    clearTimeout(toastT);
    toastT = setTimeout(() => { toastEl.hidden = true; }, isErr ? 6000 : 3200);
  }

  /* ---------- Estrutura ---------- */
  const side = $('[data-side]');
  const sideToggle = $('[data-side-toggle]');
  sideToggle && sideToggle.addEventListener('click', () => side.classList.toggle('is-open'));
  const scrim = $('[data-scrim]');
  scrim && scrim.addEventListener('click', () => side.classList.remove('is-open'));

  document.addEventListener('submit', (e) => {
    const f = e.target;
    if (f.matches && f.matches('[data-confirm]') && !window.confirm(f.dataset.confirm)) e.preventDefault();
  }, true);
  $$('[data-autosubmit]').forEach((s) => s.addEventListener('change', () => s.form.submit()));

  document.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-copy]');
    if (!b) return;
    try { await navigator.clipboard.writeText(b.dataset.copy); toast('Link copiado.'); }
    catch (err) { window.prompt('Copie o link:', b.dataset.copy); }
  });

  /* ---------- Modais ---------- */
  function openModal(name) {
    const m = $('[data-modal="' + name + '"]');
    if (!m) return null;
    m.hidden = false;
    document.body.style.overflow = 'hidden';
    const f = m.querySelector('a[href], button, input');
    if (f) f.focus({ preventScroll: true });
    return m;
  }
  function closeModal(m) {
    if (!m) return;
    m.hidden = true;
    if (!$$('.modal').some((x) => !x.hidden)) document.body.style.overflow = '';
    if (m._onClose) { const fn = m._onClose; m._onClose = null; fn(); }
  }
  document.addEventListener('click', (e) => {
    const c = e.target.closest('[data-modal-close]');
    if (c) closeModal(c.closest('.modal'));
    else if (e.target.classList && e.target.classList.contains('modal')) closeModal(e.target);
    const np = e.target.closest('[data-new-project]');
    if (np) { e.preventDefault(); side && side.classList.remove('is-open'); openModal('formats'); }
  });
  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    const open = $$('.modal').filter((m) => !m.hidden).pop();
    if (open) closeModal(open);
  });

  /* ---------- Seleção de arquivos ---------- */
  const ACCEPT = { image: 'image/*', video: 'video/*,.mov,.mp4,.m4v,.webm', '': 'image/*,video/*,.mov,.mp4,.m4v,.webm,.pdf,.svg' };
  function pickFiles(accept, multiple) {
    return new Promise((resolve) => {
      const i = document.createElement('input');
      i.type = 'file';
      i.accept = ACCEPT[accept || ''] || ACCEPT[''];
      i.multiple = !!multiple;
      i.style.display = 'none';
      document.body.appendChild(i);
      i.addEventListener('change', () => { resolve(Array.from(i.files || [])); i.remove(); });
      i.click();
    });
  }
  const EXT = { image: ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif', 'svg'], video: ['mp4', 'mov', 'm4v', 'webm'], file: ['pdf'] };
  const kindOf = (name) => {
    const ext = (name.split('.').pop() || '').toLowerCase();
    return Object.keys(EXT).find((k) => EXT[k].includes(ext)) || null;
  };

  /* ---------- Preparação no navegador: capa e dados do vídeo, imagem otimizada ---------- */
  function videoMeta(file) {
    return new Promise((resolve) => {
      const out = { width: 0, height: 0, duration: 0, poster: null, playable: true };
      const url = URL.createObjectURL(file);
      const v = document.createElement('video');
      let done = false;
      const finish = () => { if (done) return; done = true; URL.revokeObjectURL(url); v.removeAttribute('src'); v.load(); resolve(out); };
      const timer = setTimeout(finish, 15000);
      v.muted = true; v.playsInline = true; v.setAttribute('playsinline', ''); v.preload = 'auto';
      v.addEventListener('error', () => { out.playable = false; clearTimeout(timer); finish(); });
      v.addEventListener('loadedmetadata', () => {
        out.width = v.videoWidth; out.height = v.videoHeight; out.duration = isFinite(v.duration) ? v.duration : 0;
        if (!v.videoWidth) out.playable = false;
        const t = out.duration ? Math.min(1.2, out.duration * 0.15) : 0.5;
        try { v.currentTime = t; } catch (e) { clearTimeout(timer); finish(); }
      });
      v.addEventListener('seeked', () => {
        requestAnimationFrame(() => {
          try {
            const w = v.videoWidth, h = v.videoHeight;
            if (!w || !h) { clearTimeout(timer); finish(); return; }
            const scale = Math.min(1, 1600 / Math.max(w, h));
            const c = document.createElement('canvas');
            c.width = Math.round(w * scale); c.height = Math.round(h * scale);
            c.getContext('2d').drawImage(v, 0, 0, c.width, c.height);
            c.toBlob((b) => { out.poster = b; clearTimeout(timer); finish(); }, 'image/jpeg', 0.86);
          } catch (e) { clearTimeout(timer); finish(); }
        });
      }, { once: true });
      v.src = url;
    });
  }

  async function optimizeImage(file) {
    if (!/^image\/(jpeg|png|webp)$/.test(file.type) || file.size < 600 * 1024) return file;
    try {
      const bmp = await createImageBitmap(file, { imageOrientation: 'from-image' });
      const max = 3200;
      if (Math.max(bmp.width, bmp.height) <= max) { bmp.close && bmp.close(); return file; }
      const s = max / Math.max(bmp.width, bmp.height);
      const c = document.createElement('canvas');
      c.width = Math.round(bmp.width * s); c.height = Math.round(bmp.height * s);
      c.getContext('2d').drawImage(bmp, 0, 0, c.width, c.height);
      bmp.close && bmp.close();
      const type = file.type === 'image/png' ? 'image/png' : (file.type === 'image/webp' ? 'image/webp' : 'image/jpeg');
      const blob = await new Promise((r) => c.toBlob(r, type, 0.9));
      if (!blob || blob.size >= file.size) return file;
      return new File([blob], file.name, { type, lastModified: file.lastModified });
    } catch (e) {
      return file;
    }
  }

  /* ---------- Envio em partes, com retomada ---------- */
  const tray = $('[data-tray]');
  const trayList = $('[data-tray-list]');
  const trayTitle = $('[data-tray-title]');
  let activeUploads = 0;
  const trayMin = $('[data-tray-min]');
  trayMin && trayMin.addEventListener('click', () => tray.classList.toggle('is-min'));
  function updateTray() {
    if (!tray) return;
    trayTitle.textContent = activeUploads ? (activeUploads === 1 ? 'Enviando 1 arquivo' : 'Enviando ' + activeUploads + ' arquivos') + ' — mantenha esta página aberta' : 'Envios concluídos';
    if (!activeUploads) setTimeout(() => { if (!activeUploads && !trayList.querySelector('.is-error')) { tray.hidden = true; trayList.innerHTML = ''; } }, 2600);
  }
  window.addEventListener('beforeunload', (e) => {
    if (activeUploads > 0) { e.preventDefault(); e.returnValue = 'Há envios em andamento.'; return e.returnValue; }
  });

  function sendChunk(uploadId, offset, blob, onProgress, ctrl) {
    return new Promise((resolve, reject) => {
      const xhr = new XMLHttpRequest();
      ctrl.xhr = xhr;
      xhr.open('POST', C.base + '/admin/api/upload/chunk?id=' + encodeURIComponent(uploadId) + '&offset=' + offset);
      xhr.setRequestHeader('X-CSRF-Token', C.csrf);
      xhr.setRequestHeader('Content-Type', 'application/octet-stream');
      xhr.upload.onprogress = (e) => { if (e.lengthComputable) onProgress(e.loaded); };
      xhr.onload = () => {
        let data = {};
        try { data = JSON.parse(xhr.responseText || '{}'); } catch (e) { /* */ }
        if (xhr.status === 200 || xhr.status === 409) resolve({ status: xhr.status, data });
        else { const err = new Error(data.error || ('Erro ' + xhr.status)); err.status = xhr.status; reject(err); }
      };
      xhr.onerror = () => { const err = new Error('Conexão interrompida'); err.status = 0; reject(err); };
      xhr.onabort = () => { const err = new Error('Cancelado'); err.status = -1; reject(err); };
      xhr.send(blob);
    });
  }

  /* ---------- Envio direto ao Supabase Storage (protocolo TUS, retomável) ---------- */
  const TUS_CHUNK = 6 * 1024 * 1024; // tamanho de parte exigido pelo Supabase
  const VARIANT_WIDTHS = [480, 960, 1600, 2400];
  const b64 = (s) => btoa(unescape(encodeURIComponent(s)));
  const cancelledErr = () => Object.assign(new Error('Cancelado'), { status: -1 });

  function tusReq(method, url, headers, body, onProgress, ctrl) {
    return new Promise((resolve, reject) => {
      const xhr = new XMLHttpRequest();
      ctrl.xhr = xhr;
      xhr.open(method, url);
      Object.keys(headers).forEach((k) => xhr.setRequestHeader(k, headers[k]));
      if (onProgress) xhr.upload.onprogress = (e) => { if (e.lengthComputable) onProgress(e.loaded); };
      xhr.onload = () => resolve(xhr);
      xhr.onerror = () => reject(Object.assign(new Error('Conexão interrompida'), { status: 0 }));
      xhr.onabort = () => reject(cancelledErr());
      xhr.send(body == null ? null : body);
    });
  }

  function tusError(xhr) {
    let msg = '';
    try { const d = JSON.parse(xhr.responseText || '{}'); msg = d.message || d.error || ''; } catch (e) { msg = (xhr.responseText || '').slice(0, 160); }
    if (xhr.status === 413 || /maximum allowed size|too large/i.test(msg)) msg = 'O arquivo é maior que o limite aceito pelo armazenamento (Supabase). Aumente o limite do bucket/plano ou envie uma versão mais leve.';
    return Object.assign(new Error(msg || ('O armazenamento recusou o envio (' + xhr.status + ').')), { status: xhr.status });
  }

  const tusOffset = (xhr) => parseInt(xhr.getResponseHeader('Upload-Offset') || '0', 10) || 0;

  async function tusUpload(file, target, onProgress, ctrl) {
    const S = target.storage;
    const base = { 'Tus-Resumable': '1.0.0', apikey: S.apikey, 'x-signature': target.token, 'x-upsert': 'true' };
    const key = 'conecta-tus:' + target.path + ':' + file.size;
    let url = null;
    try { url = localStorage.getItem(key); } catch (e) { /* navegação privada */ }
    let offset = 0;
    if (url) {
      try {
        const h = await tusReq('HEAD', url, base, null, null, ctrl);
        if (h.status === 200 || h.status === 204) offset = tusOffset(h); else url = null;
      } catch (e) { if (e.status === -1) throw e; url = null; }
    }
    if (!url) {
      const meta = [
        'bucketName ' + b64(S.bucket), 'objectName ' + b64(target.path),
        'contentType ' + b64(target.type || file.type || 'application/octet-stream'), 'cacheControl ' + b64('31536000'),
      ].join(',');
      const r = await tusReq('POST', S.endpoint, Object.assign({}, base, { 'Upload-Length': String(file.size), 'Upload-Metadata': meta }), null, null, ctrl);
      if (r.status !== 201 || !r.getResponseHeader('Location')) throw tusError(r);
      url = new URL(r.getResponseHeader('Location'), S.endpoint).href;
      try { localStorage.setItem(key, url); } catch (e) { /* */ }
      offset = 0;
    }
    onProgress(offset);
    let fails = 0;
    while (offset < file.size) {
      if (ctrl.cancelled) throw cancelledErr();
      const start = offset;
      const end = Math.min(file.size, start + TUS_CHUNK);
      try {
        const r = await tusReq('PATCH', url, Object.assign({}, base, { 'Upload-Offset': String(start), 'Content-Type': 'application/offset+octet-stream' }), file.slice(start, end), (n) => onProgress(start + n), ctrl);
        if (r.status === 204 || r.status === 200) { offset = r.getResponseHeader('Upload-Offset') ? tusOffset(r) : end; fails = 0; onProgress(offset); continue; }
        if (r.status === 409) { const h = await tusReq('HEAD', url, base, null, null, ctrl); offset = tusOffset(h); continue; }
        if ([401, 403, 404, 410].includes(r.status)) {
          // envio expirado (mais de 24 h) ou autorização vencida: recomeça com um novo token
          try { localStorage.removeItem(key); } catch (e) { /* */ }
          throw Object.assign(tusError(r), { restart: true });
        }
        if (r.status >= 400 && r.status < 500) throw Object.assign(tusError(r), { fatal: true });
        throw Object.assign(new Error('Erro ' + r.status), { status: r.status });
      } catch (err) {
        if (err.status === -1 || ctrl.cancelled || err.restart || err.fatal) throw err;
        fails++;
        if (fails > 7) throw new Error('Não foi possível concluir o envio. Verifique a conexão e selecione o arquivo novamente para continuar de onde parou.');
        ctrl.onRetry && ctrl.onRetry(fails);
        await sleep(Math.min(30000, 1000 * Math.pow(2, fails - 1)));
        try { const h = await tusReq('HEAD', url, base, null, null, ctrl); if (h.status === 200 || h.status === 204) offset = tusOffset(h); } catch (e) { if (e.status === -1) throw e; }
      }
    }
    try { localStorage.removeItem(key); } catch (e) { /* */ }
  }

  /** Versões reduzidas da imagem (480 a 2400 px), geradas no navegador. */
  async function makeVariants(file) {
    const out = { list: [], width: 0, height: 0 };
    if (!/^image\/(jpeg|png|webp)$/.test(file.type)) return out;
    try {
      const bmp = await createImageBitmap(file, { imageOrientation: 'from-image' });
      out.width = bmp.width; out.height = bmp.height;
      for (const w of VARIANT_WIDTHS) {
        if (w >= bmp.width) break;
        const c = document.createElement('canvas');
        c.width = w; c.height = Math.max(1, Math.round(bmp.height * w / bmp.width));
        c.getContext('2d').drawImage(bmp, 0, 0, c.width, c.height);
        let blob = await new Promise((r) => c.toBlob(r, 'image/webp', 0.8));
        let ext = 'webp';
        if (!blob || blob.type !== 'image/webp') {
          const t = file.type === 'image/jpeg' ? 'image/jpeg' : 'image/png';
          blob = await new Promise((r) => c.toBlob(r, t, 0.84));
          ext = t === 'image/jpeg' ? 'jpg' : 'png';
        }
        if (blob) out.list.push({ w, ext, blob });
      }
      bmp.close && bmp.close();
    } catch (e) { /* sem versões: a imagem original é usada */ }
    return out;
  }

  async function uploadDirect(file, role, extra, onProgress, ctrl) {
    const vars = await makeVariants(file);
    const req = () => api('upload/init', { json: { name: file.name, size: file.size, type: file.type, lastModified: file.lastModified, role, variants: vars.list.map((v) => ({ w: v.w, ext: v.ext })) } });
    let init = await req();
    const target = (t) => ({ path: t.path, token: t.token, type: t.type, storage: init.storage });
    try {
      await tusUpload(file, target(init), onProgress, ctrl);
    } catch (err) {
      if (!err.restart) throw err;
      init = await req();
      await tusUpload(file, target(init), onProgress, ctrl);
    }
    const sent = [];
    for (const v of init.variants || []) {
      const b = vars.list.find((x) => x.w === v.w);
      if (!b) continue;
      try { await tusUpload(b.blob, target(v), () => {}, ctrl); sent.push({ w: b.w, ext: b.ext }); }
      catch (e) { if (e.status === -1) throw e; /* versão opcional */ }
    }
    const dims = vars.width ? { width: vars.width, height: vars.height } : {};
    const done = await api('upload/complete', { json: Object.assign({ uploadId: init.uploadId, variants: sent }, dims, extra || {}) });
    return done.media;
  }

  async function uploadRaw(file, role, extra, onProgress, ctrl) {
    if (C.storage === 'supabase') return uploadDirect(file, role, extra, onProgress, ctrl);
    let init = await api('upload/init',{ json: { name: file.name, size: file.size, type: file.type, lastModified: file.lastModified, role } });
    let offset = init.offset;
    let chunk = Math.min(init.chunk || C.chunk, 8 * 1024 * 1024);
    let fails = 0;
    onProgress(offset);
    while (offset < file.size) {
      if (ctrl.cancelled) throw Object.assign(new Error('Cancelado'), { status: -1 });
      const end = Math.min(file.size, offset + chunk);
      try {
        const r = await sendChunk(init.uploadId, offset, file.slice(offset, end), (n) => onProgress(offset + n), ctrl);
        offset = r.data.offset;
        fails = 0;
        onProgress(offset);
      } catch (err) {
        if (err.status === -1 || ctrl.cancelled) throw err;
        if (err.status === 401 || err.status === 419) throw new Error('Sua sessão expirou. Entre novamente e reenvie o arquivo — o envio continuará de onde parou.');
        if (err.status === 413 && chunk > 262144) { chunk = Math.max(262144, Math.floor(chunk / 2)); continue; }
        if (err.status === 422) throw err;
        fails++;
        if (fails > 7) throw new Error('Não foi possível concluir o envio. Verifique a conexão e selecione o arquivo novamente para continuar de onde parou.');
        ctrl.onRetry && ctrl.onRetry(fails);
        await sleep(Math.min(30000, 1000 * Math.pow(2, fails - 1)));
        try { init = await api('upload/init', { json: { name: file.name, size: file.size, type: file.type, lastModified: file.lastModified, role } }); offset = init.offset; } catch (e) { /* tenta de novo */ }
      }
    }
    const done = await api('upload/complete', { json: Object.assign({ uploadId: init.uploadId }, extra || {}) });
    return done.media;
  }

  /**
   * Envia um arquivo para a biblioteca. Mostra o progresso na bandeja e, opcionalmente, em um elemento próprio.
   * Retorna o objeto de mídia (com capa para vídeos).
   */
  async function uploadFile(file, opts = {}) {
    const kind = kindOf(file.name);
    if (!kind) throw new Error('Formato não suportado: ' + file.name);
    if (file.size > C.maxUpload) throw new Error(file.name + ' tem ' + fmtBytes(file.size) + '. O limite é ' + fmtBytes(C.maxUpload) + '.');
    const ctrl = { cancelled: false, xhr: null };
    let li = null, bar, pct, info;
    if (tray) {
      tray.hidden = false;
      li = document.createElement('li');
      li.className = 'tray__item';
      li.innerHTML = '<span class="tray__name"></span><span class="tray__pct">0%</span><span class="tray__bar"><i></i></span><span class="tray__info">Preparando…</span><button class="tray__x" type="button">Cancelar</button>';
      li.querySelector('.tray__name').textContent = file.name;
      bar = li.querySelector('.tray__bar i'); pct = li.querySelector('.tray__pct'); info = li.querySelector('.tray__info');
      li.querySelector('.tray__x').addEventListener('click', () => { ctrl.cancelled = true; if (ctrl.xhr) ctrl.xhr.abort(); });
      trayList.prepend(li);
    }
    activeUploads++;
    updateTray();
    const setInfo = (t) => { if (info) info.textContent = t; };
    try {
      let f = file;
      let meta = {};
      let poster = null;
      if (kind === 'image') { setInfo('Otimizando imagem…'); f = await optimizeImage(file); }
      if (kind === 'video') {
        setInfo('Lendo o vídeo e gerando a capa…');
        const vm = await videoMeta(file);
        meta = { width: vm.width, height: vm.height, duration: vm.duration };
        poster = vm.poster;
        if (!vm.playable) opts.onWarn && opts.onWarn('Este navegador não conseguiu ler o vídeo. Se ele não tocar no site, exporte em MP4 (H.264).');
      }
      const total = f.size;
      let t0 = Date.now(), last = { t: t0, b: 0 }, speed = 0;
      const onProgress = (b) => {
        const p = total ? Math.min(100, (b / total) * 100) : 100;
        const now = Date.now();
        if (now - last.t > 600) {
          const inst = (b - last.b) / ((now - last.t) / 1000);
          speed = speed ? speed * 0.7 + inst * 0.3 : inst;
          last = { t: now, b };
        }
        if (bar) bar.style.width = p.toFixed(1) + '%';
        if (pct) pct.textContent = Math.floor(p) + '%';
        setInfo(fmtBytes(b) + ' de ' + fmtBytes(total) + (speed > 0 && b < total ? ' · ' + fmtBytes(speed) + '/s · ' + fmtTime((total - b) / speed) + ' restantes' : ''));
        opts.onProgress && opts.onProgress(p, b, total);
      };
      ctrl.onRetry = (n) => setInfo('Conexão instável — tentando novamente (' + n + ')…');
      const media = await uploadRaw(f, opts.role || 'library', Object.assign({}, meta), onProgress, ctrl);
      if (poster && media.kind === 'video') {
        setInfo('Salvando a capa…');
        try {
          const pf = new File([poster], file.name.replace(/\.[^.]+$/, '') + '-capa.jpg', { type: 'image/jpeg', lastModified: file.lastModified });
          const pm = await uploadRaw(pf, 'poster', {}, () => {}, ctrl);
          const r = await api('media/' + media.id + '/poster', { json: { posterId: pm.id } });
          media.thumb = r.posterThumb || pm.thumb;
          media.posterId = pm.id;
        } catch (e) { /* capa opcional */ }
      }
      if (li) { li.classList.add('is-done'); pct.textContent = '✓'; bar.style.width = '100%'; setInfo('Concluído · ' + fmtBytes(total)); li.querySelector('.tray__x').remove(); }
      return media;
    } catch (err) {
      if (li) {
        li.classList.add('is-error');
        pct.textContent = err.status === -1 ? '—' : '!';
        setInfo(err.status === -1 ? 'Envio cancelado' : err.message);
        const x = li.querySelector('.tray__x');
        if (x) { x.textContent = 'Fechar'; x.onclick = () => { li.remove(); if (!trayList.children.length) tray.hidden = true; }; }
      }
      throw err;
    } finally {
      activeUploads--;
      updateTray();
    }
  }
  window.ConectaUpload = uploadFile;

  async function uploadMany(files, opts = {}, onEach) {
    const results = [];
    let i = 0;
    const worker = async () => {
      while (i < files.length) {
        const file = files[i++];
        try {
          const m = await uploadFile(file, typeof opts === 'function' ? opts(file) : opts);
          results.push(m);
          onEach && onEach(m, file);
        } catch (err) {
          if (err.status !== -1) toast(err.message, true);
          onEach && onEach(null, file, err);
        }
      }
    };
    await Promise.all([worker(), worker()]);
    return results;
  }

  /* ---------- Arrastar e soltar arquivos ---------- */
  function dropzone(el, onFiles) {
    if (!el) return;
    ['dragenter', 'dragover'].forEach((t) => el.addEventListener(t, (e) => { if (e.dataTransfer && Array.from(e.dataTransfer.types).includes('Files')) { e.preventDefault(); el.classList.add('is-drag'); } }));
    ['dragleave', 'drop'].forEach((t) => el.addEventListener(t, () => el.classList.remove('is-drag')));
    el.addEventListener('drop', (e) => {
      if (!e.dataTransfer || !e.dataTransfer.files.length) return;
      e.preventDefault();
      onFiles(Array.from(e.dataTransfer.files));
    });
  }

  /* ---------- Reordenar por arraste (mouse e toque) ---------- */
  function sortable(container, onEnd) {
    container.addEventListener('pointerdown', (e) => {
      const h = e.target.closest('[data-handle]');
      if (!h || !container.contains(h) || (e.button && e.button !== 0)) return;
      let dragEl = h;
      while (dragEl && dragEl.parentElement !== container) dragEl = dragEl.parentElement;
      if (!dragEl) return;
      e.preventDefault();
      dragEl.classList.add('is-dragging');
      let moved = false;
      // Os eventos ficam no documento: mover o item no DOM não interrompe o arraste.
      const move = (ev) => {
        let over = document.elementFromPoint(ev.clientX, ev.clientY);
        while (over && over.parentElement !== container) over = over.parentElement;
        if (ev.clientY < 70) window.scrollBy(0, -14);
        if (ev.clientY > innerHeight - 70) window.scrollBy(0, 14);
        if (!over || over === dragEl || over.classList.contains('is-uploading')) return;
        const r = over.getBoundingClientRect();
        const after = ev.clientY > r.top + r.height / 2;
        if (after && over.nextElementSibling === dragEl) return;
        if (!after && over.previousElementSibling === dragEl) return;
        container.insertBefore(dragEl, after ? over.nextElementSibling : over);
        moved = true;
      };
      const up = () => {
        document.removeEventListener('pointermove', move);
        document.removeEventListener('pointerup', up);
        document.removeEventListener('pointercancel', up);
        dragEl.classList.remove('is-dragging');
        if (moved && onEnd) onEnd();
      };
      document.addEventListener('pointermove', move);
      document.addEventListener('pointerup', up);
      document.addEventListener('pointercancel', up);
    });
  }
  $$('[data-sortable]').forEach((list) => {
    const name = list.dataset.sortable;
    sortable(list, async () => {
      const ids = Array.from(list.children).map((x) => Number(x.dataset.id)).filter(Boolean);
      try { await api('sort/' + name, { json: { ids } }); toast('Ordem atualizada.'); }
      catch (e) { toast(e.message, true); }
    });
  });

  /* ---------- Seletor da biblioteca ---------- */
  const Picker = (() => {
    const modal = $('[data-modal="picker"]');
    if (!modal) return { open() {} };
    const grid = $('[data-picker-grid]', modal);
    const more = $('[data-picker-more]', modal);
    const confirmBtn = $('[data-picker-confirm]', modal);
    const selLabel = $('[data-picker-sel]', modal);
    const q = $('[data-picker-q]', modal);
    const kindSeg = $('[data-picker-kind]', modal);
    let st = { kind: '', fixed: '', q: '', page: 1, multiple: false, sel: new Map(), cb: null, exclude: new Set() };

    const tile = (m) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.className = 'tile' + (st.sel.has(m.id) ? ' is-sel' : '') + (st.exclude.has(m.id) ? ' is-disabled' : '');
      b.dataset.id = m.id;
      const badge = m.kind === 'video' ? 'Vídeo ' + (m.durationLabel || '') : (m.kind === 'file' ? 'PDF' : (m.width ? m.width + '×' + m.height : ''));
      b.innerHTML = '<span class="tile__img' + (/png|svg|gif/.test(m.mime || '') ? ' is-contain' : '') + '">' + (m.thumb ? '<img src="' + esc(m.thumb) + '" alt="" loading="lazy">' : ICON[m.kind] || ICON.file) + (badge ? '<span class="tile__badge">' + esc(badge) + '</span>' : '') + '</span><span class="tile__name">' + esc(m.name) + '</span>';
      b._m = m;
      return b;
    };
    const refreshSel = () => {
      const n = st.sel.size;
      confirmBtn.disabled = !n;
      selLabel.textContent = n ? (n === 1 ? '1 selecionada' : n + ' selecionadas') : '';
      $$('.tile', grid).forEach((t) => t.classList.toggle('is-sel', st.sel.has(Number(t.dataset.id))));
    };
    async function load(reset) {
      if (reset) { st.page = 1; grid.innerHTML = '<p class="grid-empty">Carregando…</p>'; }
      try {
        const kind = st.fixed || st.kind;
        const d = await api('media?kind=' + encodeURIComponent(kind) + '&q=' + encodeURIComponent(st.q) + '&page=' + st.page);
        if (reset) grid.innerHTML = '';
        d.items.forEach((m) => grid.appendChild(tile(m)));
        if (!grid.children.length) grid.innerHTML = '<p class="grid-empty">Nenhuma mídia encontrada. Use “Enviar do dispositivo”.</p>';
        more.hidden = !d.more;
      } catch (e) { grid.innerHTML = '<p class="grid-empty">' + esc(e.message) + '</p>'; }
    }
    grid.addEventListener('click', (e) => {
      const t = e.target.closest('.tile');
      if (!t) return;
      const id = Number(t.dataset.id);
      if (st.sel.has(id)) st.sel.delete(id);
      else { if (!st.multiple) st.sel.clear(); st.sel.set(id, t._m); }
      refreshSel();
      if (!st.multiple && st.sel.size) confirmBtn.focus();
    });
    grid.addEventListener('dblclick', (e) => { if (!st.multiple && e.target.closest('.tile')) confirmBtn.click(); });
    more.addEventListener('click', () => { st.page++; load(false); });
    let qt;
    q.addEventListener('input', () => { clearTimeout(qt); qt = setTimeout(() => { st.q = q.value.trim(); load(true); }, 300); });
    kindSeg.addEventListener('click', (e) => {
      const b = e.target.closest('button');
      if (!b || st.fixed) return;
      $$('button', kindSeg).forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
      st.kind = b.dataset.kind;
      load(true);
    });
    confirmBtn.addEventListener('click', () => {
      const list = Array.from(st.sel.values());
      const cb = st.cb;
      closeModal(modal);
      cb && cb(list);
    });
    $('[data-picker-upload]', modal).addEventListener('click', async () => {
      const files = await pickFiles(st.fixed, true);
      if (!files.length) return;
      if (grid.querySelector('.grid-empty')) grid.innerHTML = '';
      await uploadMany(files, {}, (m) => {
        if (!m) return;
        if (st.fixed && m.kind !== st.fixed) return;
        grid.prepend(tile(m));
        if (!st.multiple) st.sel.clear();
        st.sel.set(m.id, m);
        refreshSel();
      });
    });
    return {
      open({ kind = '', multiple = false, exclude = [], onSelect }) {
        st = { kind: '', fixed: kind, q: '', page: 1, multiple, sel: new Map(), cb: onSelect, exclude: new Set(exclude) };
        q.value = '';
        kindSeg.hidden = !!kind;
        $$('button', kindSeg).forEach((x) => x.setAttribute('aria-pressed', String(x.dataset.kind === '')));
        confirmBtn.querySelector('span').textContent = multiple ? 'Adicionar selecionadas' : 'Usar esta mídia';
        refreshSel();
        openModal('picker');
        load(true);
      },
    };
  })();

  /* ---------- Campo de mídia ---------- */
  function initMediaField(el) {
    const input = el.querySelector('input[type="hidden"]');
    const accept = el.dataset.accept || '';
    const prev = el.querySelector('.mfield__preview');
    const name = el.querySelector('.mfield__name');
    const meta = el.querySelector('.mfield__meta');
    const clear = el.querySelector('[data-mf-clear]');
    const prog = el.querySelector('.mfield__progress');
    const set = (m) => {
      input.value = m ? m.id : '';
      el.classList.toggle('has-media', !!m);
      prev.innerHTML = m && m.thumb ? '<img src="' + esc(m.thumb) + '" alt="">' : '<span class="mfield__ph">' + (accept === 'video' ? ICON.film : ICON.image) + '</span>';
      name.textContent = m ? m.name : (accept === 'video' ? 'Nenhum vídeo selecionado' : 'Nenhuma imagem selecionada');
      const parts = [];
      if (m) {
        if (m.kind === 'video') parts.push(m.durationLabel || 'Vídeo');
        if (m.width && m.height) parts.push(m.width + '×' + m.height);
        parts.push(m.sizeLabel || fmtBytes(m.size));
      }
      meta.textContent = parts.join(' · ');
      clear.hidden = !m;
      input.dispatchEvent(new Event('change', { bubbles: true }));
    };
    el._setMedia = set;
    const doUpload = async (files) => {
      const f = files[0];
      if (!f) return;
      const k = kindOf(f.name);
      if (accept && k !== accept) { toast(accept === 'video' ? 'Escolha um arquivo de vídeo.' : 'Escolha uma imagem.', true); return; }
      prog.hidden = false;
      const bar = prog.querySelector('i');
      try {
        const m = await uploadFile(f, { onProgress: (p) => { bar.style.width = p + '%'; } });
        set(m);
      } catch (e) {
        if (e.status !== -1) toast(e.message, true);
      } finally {
        prog.hidden = true; bar.style.width = '0';
      }
    };
    el.querySelector('[data-mf-upload]').addEventListener('click', async () => doUpload(await pickFiles(accept, false)));
    el.querySelector('[data-mf-pick]').addEventListener('click', () => Picker.open({ kind: accept, onSelect: (list) => list[0] && set(list[0]) }));
    clear.addEventListener('click', () => set(null));
    dropzone(el, doUpload);
  }
  $$('[data-media-field]').forEach(initMediaField);

  /* ---------- Editor de projeto ---------- */
  const pform = $('[data-project-form]');
  if (pform) {
    const hidden = $('[data-media-items]', pform);
    const list = $('[data-media-list]', pform);
    const coverField = $('input[name="cover_id"]', pform);
    const coverWrap = coverField && coverField.closest('[data-media-field]');
    let items = [];
    try { items = JSON.parse(hidden.value || '[]'); } catch (e) { items = []; }
    let pending = 0;
    const isVert = (m) => m.width && m.height && m.width / m.height < 0.9;

    let phSeq = 0;
    const itemHTML = (m, i) => {
      if (m._ph) {
        return '<li class="mitem is-uploading" data-i="' + i + '" data-key="' + m._ph + '"><span></span><div class="mitem__thumb">' + (ICON[m.kind] || ICON.file) + '</div>'
          + '<div class="mitem__body"><p class="mitem__name">' + esc(m.name) + '</p><p class="mitem__meta">' + esc(m.status || 'Na fila…') + '</p><div class="mitem__bar"><i style="width:' + (m.pct || 0) + '%"></i></div></div><span></span></li>';
      }
      const kindLabel = m.kind === 'video' ? 'Vídeo' + (m.durationLabel ? ' ' + m.durationLabel : '') : (m.kind === 'file' ? 'PDF' : 'Imagem');
      const dims = m.width && m.height ? m.width + '×' + m.height + (m.kind === 'video' ? (isVert(m) ? ' · vertical' : ' · horizontal') : '') : '';
      const isCover = coverField && Number(coverField.value) === m.id;
      let extra = '';
      if (m.kind === 'image') extra = isCover ? '<span class="mitem__iscover">✓ Capa do projeto</span>' : '<button class="mitem__cover" type="button" data-cover>Usar como capa do projeto</button>';
      if (m.kind === 'video') extra = '<button class="mitem__cover" type="button" data-poster>' + (m.thumb ? 'Trocar capa do vídeo' : 'Enviar capa do vídeo') + '</button>';
      return '<li class="mitem" data-i="' + i + '">'
        + '<button class="handle" type="button" data-handle aria-label="Arrastar para reordenar">' + ICON.drag + '</button>'
        + '<div class="mitem__thumb' + (isVert(m) ? ' is-v' : '') + '">' + (m.thumb ? '<img src="' + esc(m.thumb) + '" alt="" loading="lazy">' : (ICON[m.kind] || ICON.file)) + '<span class="mitem__kind">' + esc(kindLabel) + '</span></div>'
        + '<div class="mitem__body"><p class="mitem__name">' + esc(m.name) + '</p><p class="mitem__meta">' + esc([dims, m.sizeLabel || fmtBytes(m.size)].filter(Boolean).join(' · ')) + (m.kind === 'video' && !m.thumb ? ' · <span class="warn">sem capa</span>' : '') + '</p>'
        + '<input type="text" value="' + esc(m.caption || '') + '" placeholder="Legenda (opcional)" aria-label="Legenda" data-caption maxlength="300">' + extra + '</div>'
        + '<div class="mitem__act"><div class="mitem__act-row"><button class="iconbtn" type="button" data-up aria-label="Mover para cima">' + ICON.up + '</button><button class="iconbtn" type="button" data-down aria-label="Mover para baixo">' + ICON.down + '</button></div>'
        + '<button class="iconbtn iconbtn--danger" type="button" data-remove aria-label="Remover do projeto">' + ICON.x + '</button></div></li>';
    };
    const sync = () => { hidden.value = JSON.stringify(items.filter((m) => !m._ph).map((m) => ({ id: m.id, caption: m.caption || '' }))); };
    const render = () => {
      // preserva o foco de quem estiver digitando uma legenda
      const act = document.activeElement;
      const focusIdx = act && act.matches && act.matches('[data-caption]') ? Number(act.closest('.mitem').dataset.i) : -1;
      const focusItem = focusIdx >= 0 ? items[focusIdx] : null;
      const selStart = focusItem ? act.selectionStart : 0;
      list.innerHTML = items.map(itemHTML).join('');
      sync();
      if (focusItem) {
        const ni = items.indexOf(focusItem);
        const inp = ni >= 0 && list.querySelector('.mitem[data-i="' + ni + '"] [data-caption]');
        if (inp) { inp.focus({ preventScroll: true }); try { inp.setSelectionRange(selStart, selStart); } catch (e) { /* */ } }
      }
    };
    render();

    list.addEventListener('input', (e) => {
      const inp = e.target.closest('[data-caption]');
      if (!inp) return;
      const i = Number(inp.closest('.mitem').dataset.i);
      items[i].caption = inp.value;
      sync();
    });
    list.addEventListener('click', async (e) => {
      const li = e.target.closest('.mitem');
      if (!li || li.classList.contains('is-uploading')) return;
      const i = Number(li.dataset.i);
      if (e.target.closest('[data-up]') && i > 0) { [items[i - 1], items[i]] = [items[i], items[i - 1]]; render(); }
      if (e.target.closest('[data-down]') && i < items.length - 1) { [items[i + 1], items[i]] = [items[i], items[i + 1]]; render(); }
      if (e.target.closest('[data-remove]')) { items.splice(i, 1); render(); }
      if (e.target.closest('[data-cover]') && coverWrap && coverWrap._setMedia) { coverWrap._setMedia(items[i]); render(); toast('Capa do projeto definida.'); }
      if (e.target.closest('[data-poster]')) {
        const files = await pickFiles('image', false);
        if (!files.length) return;
        try {
          const pm = await uploadFile(files[0], { role: 'poster' });
          const r = await api('media/' + items[i].id + '/poster', { json: { posterId: pm.id } });
          items[i].thumb = r.posterThumb || pm.thumb;
          render();
          toast('Capa do vídeo atualizada.');
        } catch (err) { if (err.status !== -1) toast(err.message, true); }
      }
    });
    sortable(list, () => {
      const order = Array.from(list.children).map((x) => Number(x.dataset.i));
      items = order.map((i) => items[i]);
      render();
    });
    coverField && coverField.addEventListener('change', render);

    const saveBtns = $$('[data-save]', pform);
    const saveHint = $('[data-save-hint]', pform);
    const setPending = (d) => {
      pending += d;
      saveBtns.forEach((b) => { b.disabled = pending > 0; });
      if (saveHint) saveHint.hidden = pending === 0;
    };
    const addFiles = (files) => {
      files = files.filter((f) => { if (kindOf(f.name)) return true; toast('Formato não suportado: ' + f.name, true); return false; });
      if (!files.length) return;
      // cada arquivo reserva sua posição: a ordem final segue a seleção, não a velocidade de cada envio
      files.forEach((file) => {
        const ph = { _ph: 'u' + (++phSeq), name: file.name, kind: kindOf(file.name), pct: 0, status: 'Na fila…' };
        items.push(ph);
        file._phObj = ph;
        setPending(1);
      });
      render();
      uploadMany(files, (file) => ({
        onWarn: (msg) => toast(msg, true),
        onProgress: (p, b, total) => {
          const ph = file._phObj;
          ph.pct = p;
          ph.status = 'Enviando… ' + Math.floor(p) + '% · ' + fmtBytes(b) + ' de ' + fmtBytes(total);
          const row = list.querySelector('[data-key="' + ph._ph + '"]');
          if (row) { row.querySelector('.mitem__bar i').style.width = p.toFixed(1) + '%'; row.querySelector('.mitem__meta').textContent = ph.status; }
        },
      }), (m, file) => {
        setPending(-1);
        const idx = items.indexOf(file._phObj);
        if (idx >= 0) {
          if (m) items[idx] = Object.assign({ caption: '' }, m);
          else items.splice(idx, 1);
        }
        render();
      });
    };
    $('[data-items-upload]', pform).addEventListener('click', async () => { const f = await pickFiles('', true); if (f.length) addFiles(f); });
    $('[data-items-pick]', pform).addEventListener('click', () => Picker.open({
      multiple: true,
      exclude: items.map((m) => m.id),
      onSelect: (list2) => { list2.forEach((m) => items.push(Object.assign({ caption: '' }, m))); render(); },
    }));
    dropzone($('[data-dropzone]', pform), addFiles);

    $$('[data-save-list]', pform).forEach((b) => b.addEventListener('click', () => { $('[data-after]', pform).value = 'list'; }));
    pform.addEventListener('submit', (e) => {
      if (e.submitter && e.submitter.form && e.submitter.form !== pform) return;
      if (pending > 0) { e.preventDefault(); toast('Aguarde o fim dos envios para salvar.', true); return; }
      sync();
    });

    const hints = JSON.parse(($('#format-hints') || {}).textContent || '{}');
    const fmtSel = $('[data-format-select]', pform);
    fmtSel && fmtSel.addEventListener('change', () => { const h = $('[data-format-hint]', pform); if (h && hints[fmtSel.value]) h.textContent = hints[fmtSel.value]; });
    const cs = $('[data-client-select]', pform);
    const cn = $('[data-client-name]', pform);
    cs && cs.addEventListener('change', () => { cn.hidden = !!cs.value; });

    // repetidores
    const rep = $('[data-repeat="metric"]', pform);
    $('[data-repeat-add="metric"]', pform).addEventListener('click', () => {
      const row = document.createElement('div');
      row.className = 'repeat__row';
      row.innerHTML = '<input type="text" name="metric_value[]" placeholder="Valor" aria-label="Valor" maxlength="40"><input type="text" name="metric_label[]" placeholder="Descrição" aria-label="Descrição" maxlength="80"><button class="iconbtn" type="button" data-repeat-remove aria-label="Remover">' + ICON.x + '</button>';
      rep.appendChild(row);
      row.querySelector('input').focus();
    });
    rep.addEventListener('click', (e) => { if (e.target.closest('[data-repeat-remove]')) e.target.closest('.repeat__row').remove(); });

    const pal = $('[data-palette]', pform);
    const addColor = (hex) => {
      const s = document.createElement('span');
      s.className = 'palette__c';
      s.innerHTML = '<input type="color" value="' + hex + '" aria-label="Cor"><input type="text" name="palette[]" value="' + hex.toUpperCase() + '" maxlength="7" aria-label="Código"><button class="iconbtn" type="button" data-palette-remove aria-label="Remover cor">' + ICON.x + '</button>';
      pal.insertBefore(s, $('[data-palette-add]', pal));
    };
    $('[data-palette-add]', pal).addEventListener('click', () => addColor('#8A11FF'));
    pal.addEventListener('click', (e) => { if (e.target.closest('[data-palette-remove]')) e.target.closest('.palette__c').remove(); });
    pal.addEventListener('input', (e) => {
      const c = e.target.closest('.palette__c');
      if (!c) return;
      const [color, text] = $$('input', c);
      if (e.target === color) text.value = color.value.toUpperCase();
      else if (/^#?[0-9a-f]{6}$/i.test(text.value)) color.value = '#' + text.value.replace('#', '');
    });
  }

  /* ---------- Endereço (slug) automático ---------- */
  const slugify = (s) => s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 80);
  const slugSrc = $('[data-slug-source]');
  const slugTgt = $('[data-slug-target]');
  if (slugSrc && slugTgt) {
    let touched = slugTgt.hasAttribute('data-locked') && slugTgt.value !== '';
    slugTgt.addEventListener('input', () => { touched = true; });
    slugSrc.addEventListener('input', () => { if (!touched) slugTgt.value = slugify(slugSrc.value); });
  }

  /* ---------- Ações rápidas ---------- */
  document.addEventListener('click', async (e) => {
    const t = e.target.closest('[data-toggle]');
    if (t) {
      try {
        const r = await api('projects/' + t.dataset.id + '/toggle', { json: { field: t.dataset.toggle } });
        if (t.dataset.toggle === 'featured') { t.classList.toggle('on', !!r.featured); t.setAttribute('aria-pressed', String(!!r.featured)); toast(r.featured ? 'Projeto em destaque na página inicial.' : 'Destaque removido.'); }
        else { const pub = r.status === 'published'; t.textContent = pub ? 'Publicado' : 'Rascunho'; t.classList.toggle('tag--pub', pub); t.classList.toggle('tag--draft', !pub); toast(pub ? 'Projeto publicado.' : 'Projeto voltou para rascunho.'); }
      } catch (err) { toast(err.message, true); }
    }
    const sr = e.target.closest('[data-set-showreel]');
    if (sr) {
      try { await api('showreel', { json: { mediaId: Number(sr.dataset.setShowreel) } }); toast('Showreel atualizado.'); setTimeout(() => location.reload(), 700); }
      catch (err) { toast(err.message, true); }
    }
    const up = e.target.closest('[data-upload-trigger]');
    if (up && !$('[data-library]')) {
      const files = await pickFiles('', true);
      if (!files.length) return;
      const res = await uploadMany(files);
      if (res.length) toast(res.length === 1 ? 'Arquivo enviado para a biblioteca.' : res.length + ' arquivos enviados para a biblioteca.');
    }
  });
  $$('[data-request-status]').forEach((s) => s.addEventListener('change', async () => {
    try {
      const r = await api('requests/' + s.dataset.requestStatus + '/status', { json: { status: s.value } });
      toast('Status atualizado.');
      const pill = $('[data-new-count]');
      if (pill) { pill.textContent = r.newCount; pill.hidden = !r.newCount; }
      const tr = s.closest('tr');
      if (tr) tr.classList.toggle('is-new', s.value === 'nova');
    } catch (err) { toast(err.message, true); }
  }));

  /* ---------- Biblioteca de mídias ---------- */
  const lib = $('[data-library]');
  if (lib) {
    const grid = $('[data-lib-grid]', lib);
    const more = $('[data-lib-more]', lib);
    const detail = $('[data-lib-detail]', lib);
    const wrap = $('.lib__wrap', lib);
    const st = { kind: '', q: '', page: 1 };
    const tileFor = (m) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.className = 'tile';
      b.dataset.id = m.id;
      const badge = m.kind === 'video' ? 'Vídeo ' + (m.durationLabel || '') : (m.kind === 'file' ? 'PDF' : (m.width ? m.width + '×' + m.height : ''));
      b.innerHTML = '<span class="tile__img' + (/png|svg|gif/.test(m.mime || '') ? ' is-contain' : '') + '">' + (m.thumb ? '<img src="' + esc(m.thumb) + '" alt="" loading="lazy">' : ICON[m.kind] || ICON.file) + (badge ? '<span class="tile__badge">' + esc(badge) + '</span>' : '') + '</span><span class="tile__name">' + esc(m.name) + '</span>';
      return b;
    };
    async function load(reset) {
      if (reset) { st.page = 1; grid.innerHTML = '<p class="grid-empty">Carregando…</p>'; }
      try {
        const d = await api('media?kind=' + encodeURIComponent(st.kind) + '&q=' + encodeURIComponent(st.q) + '&page=' + st.page);
        if (reset) grid.innerHTML = '';
        d.items.forEach((m) => grid.appendChild(tileFor(m)));
        if (!grid.children.length) grid.innerHTML = '<p class="grid-empty">Nenhum arquivo por aqui. Envie vídeos, imagens e PDFs pelo botão “Enviar arquivos” ou arrastando para a área acima.</p>';
        more.hidden = !d.more;
      } catch (e) { grid.innerHTML = '<p class="grid-empty">' + esc(e.message) + '</p>'; }
    }
    const closeDetail = () => { detail.hidden = true; wrap.classList.remove('has-detail'); $$('.tile.is-sel', grid).forEach((x) => x.classList.remove('is-sel')); };
    async function showDetail(id) {
      $$('.tile', grid).forEach((x) => x.classList.toggle('is-sel', Number(x.dataset.id) === id));
      detail.hidden = false;
      wrap.classList.add('has-detail');
      detail.innerHTML = '<p class="muted">Carregando…</p>';
      try {
        const { media: m } = await api('media/' + id);
        const full = location.origin + m.url;
        let prev = '';
        if (m.kind === 'video') prev = '<video controls playsinline preload="metadata" src="' + esc(m.url) + '"' + (m.thumb ? ' poster="' + esc(m.thumb) + '"' : '') + '></video>';
        else if (m.kind === 'image') prev = '<img class="lib__prev" src="' + esc(m.thumb || m.url) + '" alt="">';
        else prev = '<a class="btn btn--sm btn--ghost" href="' + esc(m.url) + '" target="_blank" rel="noopener"><span>Abrir PDF</span></a><br><br>';
        const rows = [['Tipo', m.kind === 'video' ? 'Vídeo' : (m.kind === 'image' ? 'Imagem' : 'PDF')], ['Tamanho', m.sizeLabel]];
        if (m.width) rows.push(['Dimensões', m.width + ' × ' + m.height + (m.kind === 'video' ? (m.width / m.height < 0.9 ? ' (vertical)' : ' (horizontal)') : '')]);
        if (m.durationLabel) rows.push(['Duração', m.durationLabel]);
        rows.push(['Enviado em', m.created]);
        detail.innerHTML = '<div class="panel__head"><h2>Detalhes</h2><button class="iconbtn" type="button" data-close-detail aria-label="Fechar">' + ICON.x + '</button></div>' + prev
          + '<div class="fld"><label for="ld-name">Nome</label><input id="ld-name" type="text" value="' + esc(m.name) + '"></div>'
          + (m.kind === 'image' ? '<div class="fld"><label for="ld-alt">Texto alternativo <small>acessibilidade</small></label><input id="ld-alt" type="text" value="' + esc(m.alt) + '" placeholder="Descreva a imagem"></div>' : '')
          + '<button class="btn btn--sm" type="button" data-save-detail><span>Salvar</span></button>'
          + '<dl class="dl dl--compact" style="margin-top:18px">' + rows.map((r) => '<div><dt>' + esc(r[0]) + '</dt><dd>' + esc(r[1]) + '</dd></div>').join('') + '</dl>'
          + '<div class="copyrow"><input type="text" readonly value="' + esc(full) + '" aria-label="Endereço do arquivo"><button class="btn btn--xs btn--ghost" type="button" data-copy="' + esc(full) + '"><span>Copiar</span></button></div>'
          + (m.kind === 'video' ? '<button class="btn btn--xs btn--ghost" type="button" data-detail-poster><span>' + (m.thumb ? 'Trocar capa do vídeo' : 'Enviar capa do vídeo') + '</span></button> ' : '')
          + (m.usage && m.usage.length ? '<p class="subh">Em uso</p><ul class="usage">' + m.usage.map((u) => '<li>' + esc(u) + '</li>').join('') + '</ul>' : '<p class="help" style="margin:14px 0">Não está em uso no site.</p>')
          + '<button class="lnk lnk--danger" type="button" data-delete-detail>Excluir arquivo</button>';
        detail.querySelector('[data-close-detail]').onclick = closeDetail;
        detail.querySelector('[data-save-detail]').onclick = async () => {
          const payload = { name: $('#ld-name', detail).value };
          const alt = $('#ld-alt', detail);
          if (alt) payload.alt = alt.value;
          try { const r = await api('media/' + m.id, { json: payload }); const t = grid.querySelector('.tile[data-id="' + m.id + '"] .tile__name'); if (t) t.textContent = r.media.name; toast('Alterações salvas.'); }
          catch (err) { toast(err.message, true); }
        };
        const pb = detail.querySelector('[data-detail-poster]');
        if (pb) pb.onclick = async () => {
          const files = await pickFiles('image', false);
          if (!files.length) return;
          try {
            const pm = await uploadFile(files[0], { role: 'poster' });
            const r = await api('media/' + m.id + '/poster', { json: { posterId: pm.id } });
            const img = grid.querySelector('.tile[data-id="' + m.id + '"] .tile__img');
            if (img && r.posterThumb) { const old = img.querySelector('img, svg'); if (old) old.remove(); img.insertAdjacentHTML('afterbegin', '<img src="' + esc(r.posterThumb) + '" alt="">'); }
            toast('Capa atualizada.');
            showDetail(m.id);
          } catch (err) { if (err.status !== -1) toast(err.message, true); }
        };
        detail.querySelector('[data-delete-detail]').onclick = async () => {
          if (!window.confirm('Excluir “' + m.name + '” definitivamente?')) return;
          try { await api('media/' + m.id + '/delete', { json: {} }); }
          catch (err) {
            if (err.status === 409) {
              if (!window.confirm('Este arquivo está em uso:\n\n• ' + (err.data.usage || []).join('\n• ') + '\n\nExcluir mesmo assim? Ele será removido desses lugares.')) return;
              try { await api('media/' + m.id + '/delete', { json: { force: true } }); } catch (e2) { toast(e2.message, true); return; }
            } else { toast(err.message, true); return; }
          }
          const t = grid.querySelector('.tile[data-id="' + m.id + '"]');
          if (t) t.remove();
          closeDetail();
          toast('Arquivo excluído.');
        };
      } catch (e) { detail.innerHTML = '<p class="err">' + esc(e.message) + '</p>'; }
    }
    grid.addEventListener('click', (e) => { const t = e.target.closest('.tile'); if (t) showDetail(Number(t.dataset.id)); });
    more.addEventListener('click', () => { st.page++; load(false); });
    let qt;
    $('[data-lib-q]', lib).addEventListener('input', (e) => { clearTimeout(qt); qt = setTimeout(() => { st.q = e.target.value.trim(); load(true); }, 300); });
    $('[data-lib-kind]', lib).addEventListener('click', (e) => {
      const b = e.target.closest('button');
      if (!b) return;
      $$('button', e.currentTarget).forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
      st.kind = b.dataset.kind;
      load(true);
    });
    const addLib = async (files) => {
      if (grid.querySelector('.grid-empty')) grid.innerHTML = '';
      await uploadMany(files, {}, (m) => { if (m && (!st.kind || st.kind === m.kind)) grid.prepend(tileFor(m)); });
    };
    $$('[data-upload-trigger]').forEach((b) => b.addEventListener('click', async () => { const f = await pickFiles('', true); if (f.length) addLib(f); }));
    dropzone($('[data-dropzone]', lib), addLib);
    load(true);
  }

  /* ---------- Abas da personalização ---------- */
  const tf = $('[data-tabs-form]');
  if (tf) {
    const tabs = $$('[data-tab]', tf);
    const input = $('[data-tab-input]', tf);
    const show = (key) => {
      if (!$('[data-tabpanel="' + key + '"]', tf)) return;
      tabs.forEach((t) => t.setAttribute('aria-selected', String(t.dataset.tab === key)));
      $$('[data-tabpanel]', tf).forEach((p) => { p.hidden = p.dataset.tabpanel !== key; });
      input.value = key;
      try { history.replaceState(null, '', '#' + key); } catch (e) { /* */ }
    };
    tabs.forEach((t) => t.addEventListener('click', () => show(t.dataset.tab)));
    const h = location.hash.replace('#', '');
    if (h) show(h);
  }

  /* ---------- Portfólio personalizado ---------- */
  const pfForm = $('[data-portfolio-form]');
  if (pfForm) {
    const all = JSON.parse(($('#pf-projects') || {}).textContent || '[]');
    const byId = new Map(all.map((p) => [p.id, p]));
    const input = $('[data-pf-input]', pfForm);
    const selEl = $('[data-pf-selected]', pfForm);
    const allEl = $('[data-pf-all]', pfForm);
    const count = $('[data-pf-count]', pfForm);
    let sel = [];
    try { sel = JSON.parse(input.value || '[]').filter((id) => byId.has(id)); } catch (e) { sel = []; }
    let filter = '';
    const thumb = (p) => '<span class="thumb">' + (p.thumb ? '<img src="' + esc(p.thumb) + '" alt="" loading="lazy">' : '') + '</span>';
    const sub = (p) => esc([p.client, p.category].filter(Boolean).join(' · ')) + (p.published ? '' : ' · <span class="draft">rascunho — não aparece no link</span>');
    const render = () => {
      selEl.innerHTML = sel.map((id) => { const p = byId.get(id); return '<li class="pfrow" data-id="' + id + '"><button class="handle" type="button" data-handle aria-label="Arrastar">' + ICON.drag + '</button>' + thumb(p) + '<span class="row__main"><b>' + esc(p.title) + '</b><small>' + sub(p) + '</small></span><button class="iconbtn iconbtn--danger" type="button" data-pf-remove aria-label="Remover">' + ICON.x + '</button></li>'; }).join('');
      const f = filter.toLowerCase();
      allEl.innerHTML = all.filter((p) => !f || (p.title + ' ' + p.client + ' ' + p.category).toLowerCase().includes(f)).map((p) => '<li><button class="pfopt' + (sel.includes(p.id) ? ' is-on' : '') + '" type="button" data-pf-id="' + p.id + '">' + thumb(p) + '<span class="row__main"><b>' + esc(p.title) + '</b><small>' + sub(p) + '</small></span></button></li>').join('') || '<li class="muted small">Nenhum projeto encontrado.</li>';
      input.value = JSON.stringify(sel);
      count.textContent = sel.length ? (sel.length === 1 ? '1 projeto' : sel.length + ' projetos') : '';
    };
    allEl.addEventListener('click', (e) => {
      const b = e.target.closest('[data-pf-id]');
      if (!b) return;
      const id = Number(b.dataset.pfId);
      sel = sel.includes(id) ? sel.filter((x) => x !== id) : sel.concat(id);
      render();
    });
    selEl.addEventListener('click', (e) => {
      const r = e.target.closest('[data-pf-remove]');
      if (!r) return;
      const id = Number(r.closest('.pfrow').dataset.id);
      sel = sel.filter((x) => x !== id);
      render();
    });
    sortable(selEl, () => { sel = Array.from(selEl.children).map((x) => Number(x.dataset.id)); render(); });
    $('[data-pf-q]', pfForm).addEventListener('input', (e) => { filter = e.target.value.trim(); render(); });
    render();
  }
})();
