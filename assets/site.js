// เว็บไซต์สาธารณะ — เมนู ขนาดตัวอักษร ป๊อปอัพ สไลด์ และข่าว (เว็บใช้งานได้แม้ปิด JavaScript)
(function () {
  'use strict';
  var store = {
    get: function (k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
    set: function (k, v) { try { localStorage.setItem(k, v); } catch (e) { /* ไม่มี storage */ } }
  };
  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- เมนูหลักแบบเลื่อนลง ---------- */
  var ddBtns = [].slice.call(document.querySelectorAll('.nav-a[aria-expanded]'));
  function closeDd(except) {
    ddBtns.forEach(function (b) {
      if (b === except) return;
      b.setAttribute('aria-expanded', 'false');
      b.parentNode.classList.remove('open');
    });
  }
  ddBtns.forEach(function (b) {
    var li = b.parentNode;
    b.addEventListener('click', function (e) {
      e.stopPropagation();
      var open = b.getAttribute('aria-expanded') !== 'true';
      closeDd(b);
      b.setAttribute('aria-expanded', open ? 'true' : 'false');
      li.classList.toggle('open', open);
      if (open && e.detail === 0) { var f = li.querySelector('.dd a'); if (f) f.focus(); }   // เปิดด้วยคีย์บอร์ด → โฟกัสลิงก์แรก
    });
    li.addEventListener('mouseleave', function () { if (li.classList.contains('open') && !li.contains(document.activeElement)) { b.setAttribute('aria-expanded', 'false'); li.classList.remove('open'); } });
    li.addEventListener('focusout', function (e) { if (!li.contains(e.relatedTarget)) { b.setAttribute('aria-expanded', 'false'); li.classList.remove('open'); } });
    li.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && li.classList.contains('open')) { b.setAttribute('aria-expanded', 'false'); li.classList.remove('open'); b.focus(); }
    });
  });
  document.addEventListener('click', function (e) { if (!e.target.closest || !e.target.closest('.has-dd')) closeDd(null); });

  /* ---------- หัวเว็บย่อลงเมื่อเลื่อน + ปุ่มกลับขึ้นด้านบน ---------- */
  var hdr = document.querySelector('.hdr'), toTop = document.querySelector('.to-top'), ticking = false;
  function onScroll() {
    ticking = false;
    var y = window.pageYOffset;
    if (hdr) hdr.classList.toggle('mini', y > 140);
    if (toTop) toTop.classList.toggle('show', y > 700);
  }
  window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(onScroll); } }, { passive: true });
  onScroll();
  if (toTop) toTop.addEventListener('click', function (e) {
    e.preventDefault();
    window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
    var sk = document.querySelector('.skip'); if (sk) sk.focus({ preventScroll: true });
  });

  /* ---------- เมนูมือถือ ---------- */
  var menuBtn = document.querySelector('.menu-btn'), drawer = document.getElementById('drawer');
  if (menuBtn && drawer) {
    var setDrawer = function (open) {
      drawer.hidden = !open;
      menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      document.body.style.overflow = open ? 'hidden' : '';
      if (open) { var x = drawer.querySelector('[data-close-drawer]'); if (x) x.focus(); } else menuBtn.focus();
    };
    menuBtn.addEventListener('click', function () { setDrawer(true); });
    document.querySelectorAll('[data-open-drawer]').forEach(function (b) { b.addEventListener('click', function () { setDrawer(true); }); });
    drawer.addEventListener('click', function (e) { if (e.target === drawer || (e.target.closest && e.target.closest('[data-close-drawer]'))) setDrawer(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !drawer.hidden) setDrawer(false); });
  }

  // ขนาดตัวอักษร ก- ก ก+
  var sizes = ['90%', '100%', '112.5%', '125%'], idx = parseInt(store.get('fs') || '1', 10);
  var applyFs = function () {
    idx = Math.max(0, Math.min(sizes.length - 1, isNaN(idx) ? 1 : idx));
    document.documentElement.style.setProperty('--fs', sizes[idx]);
    document.querySelectorAll('[data-fs]').forEach(function (b) { b.classList.toggle('on', b.getAttribute('data-fs') === '0' && idx === 1); });
  };
  document.querySelectorAll('[data-fs]').forEach(function (b) {
    b.addEventListener('click', function () {
      var d = parseInt(b.getAttribute('data-fs'), 10);
      idx = d === 0 ? 1 : idx + d; applyFs(); store.set('fs', String(idx));
    });
  });
  applyFs();

  // ป๊อปอัพ: แสดงวันละ 1 ครั้งต่อผู้เข้าชม
  var pop = document.getElementById('popup');
  if (pop) {
    var today = new Date().toISOString().slice(0, 10), key = pop.getAttribute('data-key');
    if (store.get(key) !== today) {
      var last = document.activeElement;
      var close = function () { pop.hidden = true; store.set(key, today); document.removeEventListener('keydown', onKey); if (last && last.focus) last.focus(); };
      var onKey = function (e) { if (e.key === 'Escape') close(); };
      pop.hidden = false;
      store.set(key, today);
      pop.querySelector('[data-close]').focus();
      pop.addEventListener('click', function (e) { if (e.target === pop || e.target.hasAttribute('data-close')) close(); });
      document.addEventListener('keydown', onKey);
    }
  }
  /* ---------- Skeleton: แสดงแถบโหลดจนกว่ารูป/เอกสารจะพร้อม ---------- */
  function skDone(el) {
    if (!el || !el.hasAttribute('data-sk') || el.classList.contains('sk-done')) return;
    el.classList.add('sk-done');
    setTimeout(function () { el.removeAttribute('data-sk'); el.classList.remove('sk-done'); }, 450);
  }
  function skInit(root) { root.querySelectorAll('[data-sk]').forEach(function (el) {
    if (el.hasAttribute('data-pdf') || el.hasAttribute('data-pdf-view') || el.hasAttribute('data-gdoc')) return;   // ส่วน PDF จัดการด้านล่าง
    var src = el.tagName === 'IMG' ? el.currentSrc || el.src : (/url\(["']?([^"')]+)["']?\)/.exec(el.style.backgroundImage) || [])[1];
    if (!src) { skDone(el); return; }
    if (el.tagName === 'IMG' && el.complete && el.naturalWidth) { skDone(el); return; }
    var im = el.tagName === 'IMG' ? el : new Image();
    im.addEventListener('load', function () { skDone(el); });
    im.addEventListener('error', function () { skDone(el); });
    if (im !== el) im.src = src;
    setTimeout(function () { skDone(el); }, 15000);   // ไม่ค้างตลอดไปถ้าเครือข่ายช้ามาก
  }); }
  skInit(document);

  /* ---------- เอกสาร PDF: ภาพหน้าปกจากหน้าแรก + กรอบแสดงเอกสาร ---------- */
  var PDFJS = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/';
  var pdfLib = null;
  function loadPdfJs() {
    if (pdfLib) return pdfLib;
    pdfLib = new Promise(function (ok, fail) {
      var sc = document.createElement('script');
      sc.src = PDFJS + 'pdf.min.js';
      sc.onload = function () { window.pdfjsLib.GlobalWorkerOptions.workerSrc = PDFJS + 'pdf.worker.min.js'; ok(window.pdfjsLib); };
      sc.onerror = fail;
      document.head.appendChild(sc);
    });
    return pdfLib;
  }
  // โหลดเฉพาะส่วนที่ต้องใช้ของไฟล์ (Range request) ไม่ต้องดาวน์โหลดทั้งไฟล์
  function openPdf(url) {
    return loadPdfJs().then(function (lib) {
      return lib.getDocument({ url: url, disableAutoFetch: true, disableStream: true, isEvalSupported: false }).promise;
    });
  }
  function drawPage(doc, no, width) {
    return doc.getPage(no).then(function (page) {
      var base = page.getViewport({ scale: 1 });
      var vp = page.getViewport({ scale: width / base.width });
      var cv = document.createElement('canvas');
      cv.width = Math.floor(vp.width); cv.height = Math.floor(vp.height);
      var ctx = cv.getContext('2d'); ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, cv.width, cv.height);
      return page.render({ canvasContext: ctx, viewport: vp }).promise.then(function () { return cv; });
    });
  }

  // รูปย่อข่าว: วาดหน้าแรกของ PDF เมื่อเลื่อนมาใกล้ (ทีละ 2 ไฟล์) · จำผลไว้ในแท็บนี้
  var ss, queue, running, show, next, want, io;
  function thumbsInit(root) {
    var thumbs = [].slice.call(root.querySelectorAll('[data-pdf],[data-gdoc]'));
    if (!thumbs.length) return;
    if (ss) { thumbs.forEach(function (el) { io ? io.observe(el) : want(el); }); return; }
    ss = { get: function (k) { try { return sessionStorage.getItem(k); } catch (e) { return null; } },
               set: function (k, v) { try { sessionStorage.setItem(k, v); } catch (e) { /* เต็ม */ } } };
    queue = []; running = 0;
    show = function (el, src) { el.style.backgroundImage = 'url(' + src + ')'; el.classList.add('pdf-cover'); el.removeAttribute('data-doc'); skDone(el); };
    next = function () {
      if (running >= 2 || !queue.length) return;
      var el = queue.shift(), url = el.getAttribute('data-pdf');
      running++;
      var w = Math.min(900, Math.max(240, el.clientWidth * (window.devicePixelRatio || 1)));
      openPdf(url)
        .then(function (doc) { return drawPage(doc, 1, w).then(function (cv) { doc.destroy(); return cv; }); })
        .then(function (cv) { var src = cv.toDataURL('image/jpeg', 0.8); show(el, src); ss.set('pdfthumb:' + url + ':' + Math.round(w), src); })
        .catch(function () { skDone(el); /* เปิดไฟล์ไม่ได้ — คงภาพสัญลักษณ์เอกสารไว้ */ })
        .then(function () { running--; next(); });
    };
    want = function (el) {
      var w = Math.round(Math.min(900, Math.max(240, el.clientWidth * (window.devicePixelRatio || 1))));
      if (el.hasAttribute('data-gdoc')) {   // เอกสารบน Google Drive: ภาพย่อหน้าแรกจาก Google (ไฟล์ที่ไม่ได้แชร์สาธารณะจะคงภาพสัญลักษณ์ไว้)
        var im = new Image(), dsrc = 'https://drive.google.com/thumbnail?id=' + encodeURIComponent(el.getAttribute('data-gdoc')) + '&sz=w' + w;
        im.referrerPolicy = 'no-referrer';
        im.onload = function () { im.naturalWidth > 16 ? show(el, dsrc) : skDone(el); };
        im.onerror = function () { skDone(el); };
        im.src = dsrc; return;
      }
      var hit = ss.get('pdfthumb:' + el.getAttribute('data-pdf') + ':' + w);
      if (hit) { show(el, hit); return; }
      queue.push(el); next();
    };
    if ('IntersectionObserver' in window) {
      io = new IntersectionObserver(function (es) {
        es.forEach(function (e) { if (e.isIntersecting) { io.unobserve(e.target); want(e.target); } });
      }, { rootMargin: '300px' });
      thumbs.forEach(function (el) { io.observe(el); });
    } else {
      thumbs.forEach(want);
    }
  }
  thumbsInit(document);

  // กรอบแสดง PDF ในหน้าอ่านข่าว
  document.querySelectorAll('.pdfv').forEach(function (box) {
    var frame = box.querySelector('[data-pdf-view]'), fs = box.querySelector('[data-pdf-fs]');
    var canFs = document.fullscreenEnabled || document.webkitFullscreenEnabled;
    var ifr = frame.querySelector('iframe');
    if (ifr) ifr.addEventListener('load', function () { setTimeout(function () { skDone(frame); }, 250); });
    setTimeout(function () { skDone(frame); }, 15000);
    if (fs && canFs) {
      fs.hidden = false;
      fs.addEventListener('click', function () {
        if (document.fullscreenElement || document.webkitFullscreenElement) {
          (document.exitFullscreen || document.webkitExitFullscreen).call(document);
        } else {
          (frame.requestFullscreen || frame.webkitRequestFullscreen).call(frame);
        }
      });
    }
    // เบราว์เซอร์ที่แสดง PDF ในหน้าเว็บไม่ได้ (มือถือส่วนใหญ่) → วาดทุกหน้าด้วย PDF.js แทน
    if (navigator.pdfViewerEnabled !== false) return;
    var url = frame.getAttribute('data-pdf-view');
    frame.innerHTML = '';
    frame.classList.add('pages');
    var note = document.createElement('p'); note.className = 'pdfv-note'; note.textContent = 'กำลังโหลดเอกสาร…';
    frame.appendChild(note);
    openPdf(url).then(function (doc) {
      note.remove();
      skDone(frame);
      var max = Math.min(doc.numPages, 60), w = Math.min(1400, frame.clientWidth * (window.devicePixelRatio || 1));
      var chain = Promise.resolve();
      for (var i = 1; i <= max; i++) {
        (function (no) {
          chain = chain.then(function () { return drawPage(doc, no, w).then(function (cv) { cv.setAttribute('aria-label', 'หน้า ' + no); frame.appendChild(cv); }); });
        })(i);
      }
      if (doc.numPages > max) {
        chain.then(function () { var m = document.createElement('p'); m.className = 'pdfv-note'; m.textContent = 'แสดง ' + max + ' จาก ' + doc.numPages + ' หน้า — กด "เปิดในแท็บใหม่" เพื่อดูทั้งหมด'; frame.appendChild(m); });
      }
    }).catch(function () { skDone(frame); note.textContent = 'แสดงเอกสารในหน้านี้ไม่ได้ — กด "เปิดในแท็บใหม่" เพื่อดูหรือดาวน์โหลด'; });
  });
  /* ---------- ภาพจากโฟลเดอร์ Google Drive: กริดรูปย่อในหน้าอ่านข่าว ---------- */
  var drv = document.querySelector('[data-drive]');
  if (drv && window.fetch) (function () {
    function make(tag, cls, text) {
      var n = document.createElement(tag);
      if (cls) n.className = cls;
      if (text) n.textContent = text;
      return n;
    }
    function outLink(href, cls, text) {
      var a = make('a', cls, text); a.href = href; a.target = '_blank'; a.rel = 'noopener';
      return a;
    }
    function tile(item) {
      var id = encodeURIComponent(item[0]), name = item[1] || 'ภาพจาก Google Drive';
      var a = outLink('https://drive.google.com/file/d/' + id + '/view');
      a.title = name;
      var im = make('img');
      im.alt = name; im.loading = 'lazy'; im.decoding = 'async'; im.referrerPolicy = 'no-referrer';
      im.setAttribute('data-sk', '');
      im.addEventListener('error', function () { a.className = 'err'; a.textContent = name; });   // โหลดรูปย่อไม่ได้ — ยังกดเปิดใน Drive ได้
      im.src = 'https://lh3.googleusercontent.com/d/' + id + '=w400-h400-c';
      a.appendChild(im);
      return a;
    }
    function group(g, first, titled) {
      var box = make('div', 'drv-group'), bar = make('div', 'drv-bar');
      bar.appendChild(make('h3', '', (titled && g.name ? g.name + ' · ' : '') + g.images.length.toLocaleString('th-TH') + ' ภาพ'));
      bar.appendChild(outLink('https://drive.google.com/drive/folders/' + encodeURIComponent(g.id), '', 'เปิดใน Google Drive ↗'));
      var grid = make('div', 'news-gal'), more = make('button', 'pbtn drv-more'), shown = 0;
      more.type = 'button';
      function add(n) {
        var part = document.createDocumentFragment(), start = shown;
        g.images.slice(shown, shown + n).forEach(function (item) { part.appendChild(tile(item)); shown++; });
        grid.appendChild(part);
        skInit(grid);
        var left = g.images.length - shown;
        more.hidden = left <= 0;
        more.textContent = 'แสดงเพิ่ม (เหลือ ' + left.toLocaleString('th-TH') + ' ภาพ)';
        return grid.children[start];
      }
      more.addEventListener('click', function () { var a = add(48); if (a) a.focus({ preventScroll: true }); });
      box.appendChild(bar); box.appendChild(grid); box.appendChild(more);
      add(first);
      return box;
    }
    drv.appendChild(make('h2', '', 'ประมวลภาพ'));
    var wait = make('div', 'news-gal');
    for (var i = 0; i < 8; i++) { var ph = make('a'); ph.setAttribute('data-sk', ''); ph.setAttribute('aria-hidden', 'true'); wait.appendChild(ph); }
    drv.appendChild(wait);
    drv.setAttribute('aria-busy', 'true');
    drv.hidden = false;
    fetch(drv.getAttribute('data-drive'), { credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
      .then(function (j) {
        if (!j.groups.length) { drv.remove(); return; }   // โฟลเดอร์ไม่มีรูปหรือไม่ได้แชร์ — คงลิงก์ในเนื้อข่าวไว้
        wait.remove();
        var many = j.groups.length > 1;
        j.groups.forEach(function (g) { drv.appendChild(group(g, many ? 12 : 24, many)); });
        if (j.partial) drv.appendChild(make('p', 'drv-note', 'แสดงภาพได้บางส่วน — เปิดใน Google Drive เพื่อดูทั้งหมด'));
        drv.removeAttribute('aria-busy');
      })
      .catch(function () { drv.remove(); });
  })();

  /* ---------- สไลด์ภาพประชาสัมพันธ์หน้าแรก ---------- */
  var heroShow = document.querySelector('.hero-heroShow.has-slides');
  if (heroShow) (function () {
    var slides = [].slice.call(heroShow.querySelectorAll('.hs-slide'));
    var dots = [].slice.call(heroShow.querySelectorAll('.hs-dot'));
    var playBtn = heroShow.querySelector('.hs-play');
    var track = heroShow.querySelector('.hs-track');
    if (slides.length < 2) { var c = heroShow.querySelector('.hs-ctl'); if (c) c.hidden = true; return; }
    var DUR = 6000, cur = 0, timer = null, left = DUR, started = 0;
    var userPaused = reduce, hoverPaused = false, focusPaused = false, offscreen = false;
    heroShow.style.setProperty('--hs-dur', DUR + 'ms');

    function preload(n) {
      var im = slides[(n + slides.length) % slides.length].querySelector('img');
      if (im && im.loading === 'lazy') im.loading = 'eager';
    }
    function setState(el, on) {
      el.classList.toggle('is-on', on);
      el.setAttribute('aria-hidden', on ? 'false' : 'true');
      if ('inert' in el) el.inert = !on;
      var a = el.querySelector('.hs-link'); if (a) a.tabIndex = on ? 0 : -1;
    }
    function restartDot(d) { var s = d.querySelector('span'); if (s) { s.style.animation = 'none'; void s.offsetWidth; s.style.animation = ''; } }
    function go(n) {
      n = (n + slides.length) % slides.length;
      if (n === cur) return;
      setState(slides[cur], false);
      setState(slides[n], true);
      dots.forEach(function (d, i) {
        d.classList.toggle('on', i === n);
        if (i === n) { d.setAttribute('aria-current', 'true'); restartDot(d); } else d.removeAttribute('aria-current');
      });
      cur = n; left = DUR;
      preload(n + 1);
      schedule();
    }
    function paused() { return userPaused || hoverPaused || focusPaused || offscreen || document.hidden; }
    function schedule() {
      clearTimeout(timer);
      heroShow.classList.toggle('paused', paused());
      if (paused()) return;
      started = Date.now();
      timer = setTimeout(function () { go(cur + 1); }, left);
    }
    function hold() {
      if (timer && !heroShow.classList.contains('paused')) left = Math.max(400, left - (Date.now() - started));
      schedule();
    }
    slides.forEach(function (el, i) { setState(el, i === 0); });
    heroShow.addEventListener('click', function (e) {
      var b = e.target.closest && e.target.closest('[data-hs],[data-go]');
      if (!b) return;
      if (b.hasAttribute('data-go')) go(parseInt(b.getAttribute('data-go'), 10));
      else if (b.getAttribute('data-hs') === 'prev') go(cur - 1);
      else if (b.getAttribute('data-hs') === 'next') go(cur + 1);
      else {
        userPaused = !userPaused;
        playBtn.setAttribute('aria-label', userPaused ? 'เล่นสไลด์อัตโนมัติ' : 'หยุดเลื่อนอัตโนมัติ');
        if (!userPaused) left = Math.min(left, DUR);
        hold();
      }
    });
    if (userPaused && playBtn) playBtn.setAttribute('aria-label', 'เล่นสไลด์อัตโนมัติ');
    heroShow.addEventListener('mouseenter', function () { hoverPaused = true; hold(); });
    heroShow.addEventListener('mouseleave', function () { hoverPaused = false; hold(); });
    heroShow.addEventListener('focusin', function (e) {
      var kb = true; try { kb = e.target.matches(':focus-visible'); } catch (x) { /* เบราว์เซอร์เก่า */ }
      if (kb) { focusPaused = true; hold(); }
    });
    heroShow.addEventListener('focusout', function (e) { if (!heroShow.contains(e.relatedTarget)) { focusPaused = false; hold(); } });
    document.addEventListener('visibilitychange', hold);
    heroShow.addEventListener('keydown', function (e) {
      if (e.target.closest && e.target.closest('.hs-ctl')) {
        if (e.key === 'ArrowLeft') { e.preventDefault(); go(cur - 1); }
        if (e.key === 'ArrowRight') { e.preventDefault(); go(cur + 1); }
      }
    });
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (es) { offscreen = !es[0].isIntersecting; hold(); }, { threshold: 0.3 }).observe(heroShow);
    }
    var sx = null, sy = 0;
    track.style.touchAction = 'pan-y';
    track.addEventListener('pointerdown', function (e) { if (e.pointerType !== 'mouse') { sx = e.clientX; sy = e.clientY; } });
    track.addEventListener('pointerup', function (e) {
      if (sx === null) return;
      var dx = e.clientX - sx, dy = e.clientY - sy; sx = null;
      if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy)) go(cur + (dx < 0 ? 1 : -1));
    });
    track.addEventListener('pointercancel', function () { sx = null; });
    preload(1);
    schedule();
  })();

  /* ---------- ตัวเลขสถิตินับขึ้น + เนื้อหาค่อย ๆ ปรากฏเมื่อเลื่อนมาถึง ---------- */
  if ('IntersectionObserver' in window && !reduce) {
    var nums = [].slice.call(document.querySelectorAll('[data-count]'));
    var nio = new IntersectionObserver(function (es) {
      es.forEach(function (e) {
        if (!e.isIntersecting) return;
        nio.unobserve(e.target);
        var el = e.target, raw = el.getAttribute('data-count'), to = parseFloat(raw.replace(/[^0-9.]/g, ''));
        if (!to) return;
        var suffix = raw.replace(/^[0-9.,\s]+/, ''), t0 = null, dur = 1400;
        (function step(ts) {
          if (t0 === null) t0 = ts;
          var p = Math.min(1, (ts - t0) / dur), k = 1 - Math.pow(1 - p, 3);
          el.textContent = Math.round(to * k).toLocaleString('th-TH') + suffix;
          if (p < 1) requestAnimationFrame(step); else el.textContent = raw;
        })(performance.now());
      });
    }, { threshold: 0.6 });
    nums.forEach(function (el) { nio.observe(el); });

    var rvs = [].slice.call(document.querySelectorAll('.blk-h, .svc-i, .dg, .panel, .about-l, .dir-card, .apply-band, .person, .card'));
    var rio = new IntersectionObserver(function (es) {
      es.forEach(function (e) { if (e.isIntersecting) { var t = e.target; rio.unobserve(t); t.classList.add('in'); setTimeout(function () { t.style.transitionDelay = ''; }, 1200); } });
    }, { rootMargin: '0px 0px -8% 0px' });
    rvs.forEach(function (el, i) {
      if (el.getBoundingClientRect().top < window.innerHeight) return;   // อยู่บนจอแล้ว ไม่ต้องซ่อน
      el.classList.add('rv');
      el.style.transitionDelay = ((i % 4) * 70) + 'ms';
      rio.observe(el);
    });
  }

  /* ---------- หมวดข่าวหน้าแรก: เปลี่ยนเนื้อหาในที่เดิม ไม่โหลดทั้งหน้า ---------- */
  (function () {
    var sec = document.getElementById('news');
    if (!sec || !window.fetch || !window.DOMParser || !history.pushState) return;
    var busy = null, anim = 0;
    function glide(to) {
      var from = window.pageYOffset, d = to - from;
      cancelAnimationFrame(anim);
      if (Math.abs(d) < 2) return;
      if (reduce) { window.scrollTo(0, to); return; }
      var dur = Math.min(900, 500 + Math.abs(d) * 0.15), t0 = null;
      var stop = function () { cancelAnimationFrame(anim); off(); };
      var off = function () { ['wheel', 'touchstart', 'keydown'].forEach(function (ev) { window.removeEventListener(ev, stop); }); };
      ['wheel', 'touchstart', 'keydown'].forEach(function (ev) { window.addEventListener(ev, stop, { passive: true }); });
      (function step(ts) {
        if (t0 === null) t0 = ts;
        var p = Math.min(1, (ts - t0) / dur);
        var k = p < .5 ? 4 * p * p * p : 1 - Math.pow(-2 * p + 2, 3) / 2;
        window.scrollTo(0, from + d * k);
        if (p < 1) anim = requestAnimationFrame(step); else off();
      })(performance.now());
    }
    function newsTop() {
      var h = hdr ? hdr.offsetHeight : 0;
      return sec.getBoundingClientRect().top + window.pageYOffset - h + 10;
    }
    function body() { return sec.querySelector('.news-body, .empty'); }
    function load(href, push, quiet) {
      var ctl = window.AbortController ? new AbortController() : null;
      if (busy && busy.abort) busy.abort();
      busy = ctl;
      var old = body();
      sec.setAttribute('aria-busy', 'true');
      if (old && !quiet) old.classList.add('nx-out');
      if (!quiet && sec.getBoundingClientRect().top < 0) glide(newsTop());
      return fetch(href, { credentials: 'same-origin', signal: ctl ? ctl.signal : undefined })
        .then(function (r) { if (!r.ok) throw new Error(r.status); return r.text(); })
        .then(function (html) {
          var doc = new DOMParser().parseFromString(html, 'text/html');
          var fresh = doc.getElementById('news');
          if (!fresh) throw new Error('no section');
          var nb = fresh.querySelector('.news-body, .empty');
          var pills = sec.querySelector('.pills'), np = fresh.querySelector('.pills');
          if (pills && np) pills.innerHTML = np.innerHTML;
          var more = sec.querySelector('.blk-more'), nm = fresh.querySelector('.blk-more');
          if (more && nm) more.innerHTML = nm.innerHTML;
          var cur = body(), wrap = sec.querySelector('.wrap');
          if (nb) {
            nb = document.importNode(nb, true);
            wrap.style.minHeight = wrap.offsetHeight + 'px';
            if (cur) cur.replaceWith(nb);
            else { var h = sec.querySelector('.blk-h'); h.parentNode.insertBefore(nb, h.nextSibling); }
            nb.classList.add('nx-in');
            skInit(nb); thumbsInit(nb);
            requestAnimationFrame(function () { requestAnimationFrame(function () { nb.classList.remove('nx-in'); }); });
            setTimeout(function () { wrap.style.minHeight = ''; }, 400);
          }
          if (push) history.pushState({ newsCat: catOf(href) }, '', href);
          sec.removeAttribute('aria-busy');
          busy = null;
        })
        .catch(function (e) {
          if (e && e.name === 'AbortError') return;
          if (quiet) { sec.removeAttribute('aria-busy'); return; }
          location.href = href;
        });
    }
    sec.addEventListener('click', function (e) {
      var a = e.target.closest && e.target.closest('.pills a');
      if (!a || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.button) return;
      e.preventDefault();
      if (a.classList.contains('on')) return;
      load(a.href, true);
    });
    function catOf(u) { return new URL(u, location.href).searchParams.get('cat') || ''; }
    function onCat() { var on = sec.querySelector('.pills a.on'); return on ? catOf(on.href) : ''; }
    window.addEventListener('popstate', function (e) {
      var want = e.state && e.state.newsCat;
      if (want === undefined || want === null || want !== onCat()) load(location.href, false);
    });
    history.replaceState({ newsCat: onCat() }, '', location.href);

    // ถึงรอบดึงโพสต์ใหม่จาก Facebook: เรียกเบื้องหลัง ถ้าได้ข่าวใหม่และเปิดหมวดฮอตอัพเดตอยู่ ก็แสดงทันที
    var fb = sec.querySelector('[data-fb-sync]');
    if (fb) setTimeout(function () {
      fetch(fb.getAttribute('data-fb-sync'), { method: 'POST', credentials: 'same-origin', keepalive: true })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          var on = sec.querySelector('.pills a.on');
          if (j && j.added > 0 && on && on.classList.contains('hot') && !busy) load(on.href, false, true);
        })
        .catch(function () { /* รอบหน้าค่อยลองใหม่ */ });
    }, 1500);
  })();

  /* ---------- ปุ่มเปลี่ยนภาษา: ตั้งคุกกี้ googtrans แล้วโหลดหน้าใหม่ให้ Google Translate แปล ---------- */
  var langBox = document.querySelector('.lang');
  if (langBox) {
    var langCur = langBox.querySelector('.lang-cur');
    var setLangOpen = function (o) { langBox.classList.toggle('open', o); if (langCur) langCur.setAttribute('aria-expanded', o ? 'true' : 'false'); };
    if (langCur) langCur.addEventListener('click', function (e) { e.stopPropagation(); setLangOpen(!langBox.classList.contains('open')); });
    document.addEventListener('click', function (e) { if (!langBox.contains(e.target)) setLangOpen(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setLangOpen(false); });
    langBox.querySelectorAll('[data-lang]').forEach(function (b) {
      b.addEventListener('click', function () {
        var code = b.getAttribute('data-lang'), host = location.hostname;
        var doms = [''];
        if (host.indexOf('.') > 0 && !/^[\d.]+$/.test(host)) { doms.push('; domain=' + host, '; domain=.' + host.split('.').slice(-2).join('.')); }
        doms.forEach(function (d) {
          document.cookie = 'googtrans=; path=/; expires=Thu, 01 Jan 1970 00:00:00 GMT' + d;
          if (code !== 'th') document.cookie = 'googtrans=/th/' + code + '; path=/' + d;
        });
        location.reload();
      });
    });
  }

  /* ---------- จุดบอกตำแหน่งรายการที่เลื่อนแนวนอน (มือถือ) ---------- */
  document.querySelectorAll(".swipe-hint").forEach(function (hint) {
    var box = hint.previousElementSibling; if (!box) return;
    var items = box.children, n = Math.min(items.length, 12); if (n < 2) return;
    for (var i = 0; i < n; i++) hint.appendChild(document.createElement("i"));
    var dots = hint.children, raf = 0;
    var upd = function () {
      raf = 0;
      var x = box.scrollLeft, best = 0, bd = Infinity;
      for (var i = 0; i < n; i++) { var d = Math.abs(items[i].offsetLeft - box.offsetLeft - x - 16); if (d < bd) { bd = d; best = i; } }
      if (x + box.clientWidth >= box.scrollWidth - 4) best = n - 1;
      for (var j = 0; j < n; j++) dots[j].className = j === best ? "on" : "";
    };
    box.addEventListener("scroll", function () { if (!raf) raf = requestAnimationFrame(upd); }, { passive: true });
    upd();
  });
})();
