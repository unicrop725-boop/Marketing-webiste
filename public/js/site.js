(function () {
  'use strict';
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

  /* Mobile menu + touch dropdowns */
  var burger = $('#burger'), panel = $('#navPanel');
  if (burger && panel) {
    var setMenu = function (open) {
      panel.classList.toggle('open', open);
      burger.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (!open) $$('.has-sub.open', panel).forEach(function (li) { li.classList.remove('open'); });
    };
    burger.setAttribute('aria-controls', 'navPanel');
    burger.addEventListener('click', function () { setMenu(!panel.classList.contains('open')); });
    /* close: Escape, tap outside the header, or growing the window past the mobile breakpoint */
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && panel.classList.contains('open')) { setMenu(false); burger.focus(); } });
    document.addEventListener('click', function (e) {
      if (panel.classList.contains('open') && !e.target.closest('#nav')) setMenu(false);
    });
    window.addEventListener('resize', function () { if (window.innerWidth > 900 && panel.classList.contains('open')) setMenu(false); });
    $$('.has-sub > a', panel).forEach(function (a) {
      a.addEventListener('click', function (e) {
        if (window.innerWidth <= 900 && a.parentNode.querySelector('.sub')) {
          if (!a.parentNode.classList.contains('open')) { e.preventDefault(); a.parentNode.classList.add('open'); }
        }
      });
    });
  }

  /* Services accordion – one open at a time */
  var rows = $$('.acc-row');
  rows.forEach(function (row) {
    row.addEventListener('click', function (e) {
      if (e.target.closest('a')) return;
      var wasOpen = row.classList.contains('open');
      rows.forEach(function (r) { r.classList.remove('open'); });
      if (!wasOpen) row.classList.add('open');
    });
  });

  /* Drag-to-scroll trust cards */
  var strip = $('.tcards');
  if (strip) {
    var down = false, sx = 0, sl = 0, moved = false;
    strip.addEventListener('pointerdown', function (e) {
      if (e.pointerType !== 'mouse') return;
      down = true; moved = false; sx = e.clientX; sl = strip.scrollLeft; strip.classList.add('drag');
    });
    window.addEventListener('pointermove', function (e) {
      if (!down) return;
      var dx = e.clientX - sx; if (Math.abs(dx) > 3) moved = true;
      strip.scrollLeft = sl - dx;
    });
    window.addEventListener('pointerup', function () { down = false; strip.classList.remove('drag'); });

    /* Auto-scroll: endless loop (cards are cloned once), pauses on hover / drag / touch / focus / off-screen */
    var calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var originals = Array.prototype.slice.call(strip.children);
    if (!calm && originals.length > 1 && 'requestAnimationFrame' in window) {
      var SPEED = 38;                       // pixels per second
      var loopW = 0, pos = strip.scrollLeft, last = 0, hover = false, focused = false, visible = true, holdUntil = 0;

      var measure = function () {
        var first = originals[0], firstClone = strip.querySelector('[data-loop-clone]');
        loopW = firstClone ? firstClone.offsetLeft - first.offsetLeft : 0;
      };
      var clone = function () {
        originals.forEach(function (el) {
          var c = el.cloneNode(true);
          c.setAttribute('aria-hidden', 'true'); c.setAttribute('data-loop-clone', ''); c.setAttribute('inert', '');
          strip.appendChild(c);
        });
      };
      clone();
      // make sure there is always something to the right of the last original card
      measure();
      var guard = 0;
      while (loopW > 0 && strip.scrollWidth < loopW + strip.clientWidth + 40 && guard++ < 3) { clone(); }
      strip.classList.add('auto');

      var hold = function (ms) { holdUntil = performance.now() + ms; };
      strip.addEventListener('mouseenter', function () { hover = true; });
      strip.addEventListener('mouseleave', function () { hover = false; });
      strip.addEventListener('focusin', function () { focused = true; });
      strip.addEventListener('focusout', function () { focused = false; });
      strip.addEventListener('pointerdown', function () { hold(2500); });
      strip.addEventListener('touchstart', function () { hold(3000); }, { passive: true });
      strip.addEventListener('touchend', function () { hold(4500); }, { passive: true });   // let the swipe's momentum finish before auto-scroll resumes
      strip.addEventListener('wheel', function () { hold(2500); }, { passive: true });
      window.addEventListener('resize', measure);
      if ('IntersectionObserver' in window) {
        new IntersectionObserver(function (en) { visible = en[0].isIntersecting; }, { threshold: 0 }).observe(strip);
      }

      var frame = function (now) {
        var dt = last ? Math.min(64, now - last) : 16; last = now;
        if (loopW > 0 && visible && !document.hidden && !hover && !focused && !down && now >= holdUntil) {
          if (Math.abs(strip.scrollLeft - pos) > 2) pos = strip.scrollLeft;   // the visitor moved it: continue from there
          pos += SPEED * dt / 1000;
          if (pos >= loopW) pos -= loopW;                                      // seamless wrap
          strip.scrollLeft = pos;
        } else {
          pos = strip.scrollLeft;
          if (loopW > 0 && pos >= loopW) { pos -= loopW; strip.scrollLeft = pos; }
        }
        requestAnimationFrame(frame);
      };
      requestAnimationFrame(frame);
    }
  }

  /* Article page: reading-progress bar + highlight the current section in the contents list */
  var bar = $('.ar-progress i'), body = $('.ar-body');
  if (bar && body) {
    var upd = function () {
      var r = body.getBoundingClientRect(), total = r.height - window.innerHeight * .5;
      var p = total > 0 ? Math.min(1, Math.max(0, (-r.top + window.innerHeight * .25) / total)) : 1;
      bar.style.width = (p * 100).toFixed(1) + '%';
    };
    window.addEventListener('scroll', upd, { passive: true }); window.addEventListener('resize', upd); upd();
  }
  var heads = $$('.ar-body h2[id], .ar-body h3[id]');
  if (heads.length && 'IntersectionObserver' in window) {
    var links = $$('[data-toc] a');
    var spy = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        var id = en.target.id;
        links.forEach(function (a) { a.classList.toggle('on', a.getAttribute('href') === '#' + id); });
      });
    }, { rootMargin: '-15% 0px -70% 0px', threshold: 0 });
    heads.forEach(function (h) { spy.observe(h); });
  }

  /* Help page: live-filter the questions */
  var faqBox = $('[data-faq-search]');
  if (faqBox) {
    var faqItems = $$('[data-faq-item]'), faqCount = $('[data-faq-count]'), faqEmpty = $('[data-faq-empty]');
    var norm = function (t) { return (t || '').toLowerCase().replace(/\s+/g, ' ').trim(); };
    faqBox.addEventListener('input', function () {
      var q = norm(faqBox.value), shown = 0;
      faqItems.forEach(function (d) {
        var hit = !q || norm(d.textContent).indexOf(q) > -1;
        d.hidden = !hit; if (hit) shown++;
        if (q && hit) d.setAttribute('open', ''); else d.removeAttribute('open');
      });
      if (!q && faqItems[0]) faqItems[0].setAttribute('open', '');
      if (faqCount) faqCount.textContent = shown;
      if (faqEmpty) faqEmpty.hidden = shown > 0;
    });
  }

  /* Projects page: filter by discipline */
  var pjGrid = $('[data-pj-grid]');
  if (pjGrid) {
    var pjBtns = $$('[data-pj-filter]'), pjCards = $$('.pj-card', pjGrid), pjEmpty = $('[data-pj-empty]');
    pjBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var f = btn.getAttribute('data-pj-filter'), shown = 0;
        pjBtns.forEach(function (b) { var on = b === btn; b.classList.toggle('on', on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); });
        pjCards.forEach(function (c) {
          var hit = f === 'all' || (' ' + c.getAttribute('data-tags') + ' ').indexOf(' ' + f + ' ') > -1;
          c.hidden = !hit; if (hit) { shown++; c.classList.add('in'); }
        });
        pjGrid.classList.toggle('filtered', f !== 'all');
        if (pjEmpty) pjEmpty.hidden = shown > 0;
      });
    });
  }

  var html = document.documentElement;
  var calmMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* Headlines: each word rises out of its own mask (CSS does the motion; --i is the stagger) */
  function splitWords(el) {
    var count = 0;
    (function walk(node) {
      Array.prototype.slice.call(node.childNodes).forEach(function (c) {
        if (c.nodeType === 3) {
          var frag = document.createDocumentFragment();
          c.nodeValue.split(/(\s+)/).forEach(function (t) {
            if (!t) return;
            if (/^\s+$/.test(t)) { frag.appendChild(document.createTextNode(' ')); return; }
            var w = document.createElement('wd-mask'), i = document.createElement('wd-in');   /* neutral elements: page CSS that targets span/i cannot touch them */
            w.className = 'w'; i.className = 'wi'; i.textContent = t; w.appendChild(i); frag.appendChild(w); count++;
          });
          c.parentNode.replaceChild(frag, c);
        } else if (c.nodeType === 1 && c.tagName !== 'BR') { walk(c); }
      });
    })(el);
    var step = Math.min(70, 900 / Math.max(count, 1));
    $$('.w > .wi', el).forEach(function (sp, n) { sp.style.setProperty('--i', Math.round(n * step)); });
    el.classList.add('split');
  }
  if (!calmMotion) {
    try {
      $$('.hero h1, .pagehead h1, .pd-head h1, .cta h2, .trust-l h2, .dark-cta h2, .block-title, .statement .big, .statement .small, .st-about-h h2')
        .forEach(function (el) {
          if (el.querySelector('.w')) return;
          if (!el.closest('.reveal')) el.classList.add('reveal');   /* nothing else would ever trigger it */
          splitWords(el);
        });
    } catch (err) { /* headlines simply appear without the mask effect */ }
  }

  /* Numbers count up the first time they scroll into view ("56M+", "10+", "98%", "1,200") */
  function countUp(el) {
    var m = /^([^\d]*)(\d[\d,]*\.?\d*)(.*)$/.exec(el.textContent.trim());
    if (!m) return;
    var target = parseFloat(m[2].replace(/,/g, ''));
    if (!isFinite(target) || target === 0) return;
    var dec = (m[2].split('.')[1] || '').length, comma = m[2].indexOf(',') > -1, t0 = 0, dur = 1700;
    var fmt = function (v) {
      var out = v.toFixed(dec);
      return comma ? out.replace(/\B(?=(\d{3})+(?!\d))/g, ',') : out;
    };
    el.textContent = m[1] + fmt(0) + m[3];
    var seen = new IntersectionObserver(function (en) {
      if (!en[0].isIntersecting) return;
      seen.disconnect();
      var tick = function (now) {
        if (!t0) t0 = now;
        var p = Math.min(1, (now - t0) / dur), e = p === 1 ? 1 : 1 - Math.pow(2, -10 * p);
        el.textContent = m[1] + fmt(target * e) + m[3];
        if (p < 1) requestAnimationFrame(tick);
      };
      requestAnimationFrame(tick);
    }, { threshold: .6 });
    seen.observe(el);
  }
  if (!calmMotion && 'IntersectionObserver' in window) {
    $$('.stat-row strong, .tcard .big, [data-count]').forEach(function (el) { try { countUp(el); } catch (err) {} });
  }

  /* Reveal on scroll */
  var els = $$('.reveal');
  /* after a page transition, wait for the bars to lift before revealing */
  var revealWait = html.classList.contains('pt-cover') ? 700 : 0;
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        var t = en.target;
        t.classList.add('in'); io.unobserve(t);
        /* the stagger delay is only for the entrance: don't let it slow down later hover effects */
        setTimeout(function () { t.style.transitionDelay = ''; }, 2200);
      });
    }, { threshold: .12, rootMargin: '0px 0px -6% 0px' });
    setTimeout(function () {
      els.forEach(function (el, i) { el.style.transitionDelay = (i % 4) * 70 + 'ms'; io.observe(el); });
    }, revealWait);
  } else {
    els.forEach(function (el) { el.classList.add('in'); });
  }
  setTimeout(function () { html.classList.add('is-ready'); }, revealWait + 60);

  /* Hero parallax (GSAP ScrollTrigger) – layers move at different speeds */
  if (!(window.gsap && window.ScrollTrigger)) {
    /* Fallback if the GSAP CDN is blocked: same effect with plain JS */
    var scenes = $$('[data-parallax]');
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (scenes.length && !reduce) {
      var tick = function () {
        scenes.forEach(function (scene) {
          var r = scene.getBoundingClientRect(), y = window.pageYOffset;
          var top = r.top + y, p = Math.min(1, Math.max(0, (y - top) / r.height));
          $$('[data-parallax-speed]', scene).forEach(function (layer) {
            var shift = (1 - parseFloat(layer.dataset.parallaxSpeed)) * 50 * p;
            layer.style.transform = 'translateY(' + (shift * layer.offsetHeight / 100) + 'px)';
          });
        });
      };
      var raf = 0;
      window.addEventListener('scroll', function () { if (!raf) raf = requestAnimationFrame(function () { raf = 0; tick(); }); }, { passive: true });
      tick();
    }
  } else {
    gsap.registerPlugin(ScrollTrigger);
    gsap.matchMedia().add('(prefers-reduced-motion: no-preference)', function () {
      $$('[data-parallax]').forEach(function (scene) {
        var layers = $$('[data-parallax-speed]', scene);
        /* Heroes sit at the top of the page, so layers start in their normal
           position and drift while the hero scrolls out (speed 1 = no drift,
           <1 lags behind the scroll, >1 moves faster). */
        var tl = gsap.timeline({
          scrollTrigger: { trigger: scene, start: 'top top', end: 'bottom top', scrub: true }
        });
        layers.forEach(function (layer) {
          var shift = (1 - parseFloat(layer.dataset.parallaxSpeed)) * 50;
          tl.fromTo(layer, { yPercent: 0 }, { yPercent: shift, ease: 'none' }, 0);
        });
      });
    });
  }

  /* Page transitions – three bars wipe up over the page, the next page lifts them */
  (function () {
    var bars = $$('.gsap-transition li');
    var html = document.documentElement;
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var ready = !!(window.gsap && bars.length) && !reduce;

    var main = $('main');

    /* leaving: the page drifts up and dims while three bars rise over it */
    function startPageTransition(done) {
      var tl = gsap.timeline({ onComplete: done });
      tl.to(bars, { duration: 0.75, scaleY: 1, transformOrigin: 'bottom left', ease: 'expo.inOut', stagger: 0.1 }, 0);
      if (main) tl.to(main, { duration: 0.9, y: -60, opacity: 0.55, ease: 'power2.in' }, 0);
    }
    /* arriving: the bars keep travelling upward and leave through the top, so the motion reads as one continuous wipe */
    function completePageTransition() {
      gsap.timeline({ onComplete: function () { html.classList.remove('pt-cover'); } })
        .to(bars, { duration: 0.9, scaleY: 0, transformOrigin: 'top left', ease: 'expo.inOut', stagger: 0.08, delay: 0.1 });
    }
    function clear() { try { sessionStorage.removeItem('pt'); } catch (e) {} }

    if (!ready) { html.classList.remove('pt-cover'); clear(); return; }

    /* arriving from another page: bars are already covering (set in <head>), lift them */
    var arriving = html.classList.contains('pt-cover');
    gsap.set(bars, { scaleY: arriving ? 1 : 0, transformOrigin: 'bottom left' });
    if (arriving) { clear(); completePageTransition(); }

    /* coming back with the browser's back/forward cache: never stay covered */
    window.addEventListener('pageshow', function (e) {
      if (e.persisted) { gsap.set(bars, { scaleY: 0 }); if (main) gsap.set(main, { clearProps: 'all' }); html.classList.remove('pt-cover'); clear(); }
    });

    /* leaving: intercept normal internal links */
    document.addEventListener('click', function (e) {
      if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      var a = e.target.closest && e.target.closest('a[href]');
      if (!a || (a.target && a.target !== '_self') || a.hasAttribute('download') || a.hasAttribute('data-no-transition')) return;
      var url;
      try { url = new URL(a.href, location.href); } catch (err) { return; }
      if (url.origin !== location.origin || !/^https?:$/.test(url.protocol)) return;
      if (url.pathname.indexOf('/admin') === 0) return;
      if (url.pathname === location.pathname && url.search === location.search) return; /* same page / #anchor */
      e.preventDefault();
      if (panel) { panel.classList.remove('open'); }
      try { sessionStorage.setItem('pt', '1'); } catch (err) {}
      var go = function () { location.href = url.href; };
      startPageTransition(go);
      setTimeout(go, 2000);   /* safety net if the animation is ever throttled */
    });
  })();

  /* Blog: copy article link */
  $$('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var url = btn.getAttribute('data-copy'), done = function () { var t = btn.innerHTML; btn.textContent = 'Copied ✓'; setTimeout(function () { btn.innerHTML = t; }, 1600); };
      if (navigator.clipboard) { navigator.clipboard.writeText(url).then(done); }
      else { var i = document.createElement('input'); i.value = url; document.body.appendChild(i); i.select(); document.execCommand('copy'); i.remove(); done(); }
    });
  });
})();