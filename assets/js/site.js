/*
 * site.js — the theme's interactions (plain deferred script, no dependencies).
 *
 * Conventions
 * - A band (one section of a page) can sit anywhere on any page, so every band part
 *   starts from the band's own root element (data-band="…") and looks only inside it.
 *   Only the site header (menu, cart) is looked up by ID, because there is one per page.
 * - State lives in ARIA / data attributes; the look of every state is declared in the
 *   markup (Tailwind variants) or in src/css. This file does not add or remove styling classes.
 * - Wording, prices and rules live in the markup (data-* attributes and <template>),
 *   never in this file.
 * - A form that sends posts to the address its markup names; this file knows no address.
 * - Only transform / opacity are animated. Scroll and pointer work is batched into
 *   requestAnimationFrame, and looping motion pauses while off screen.
 * - Everything honours `prefers-reduced-motion: reduce`.
 */
(function () {
  'use strict';

  const root = document.documentElement;
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');
  const desktop = window.matchMedia('(min-width: 64rem)');

  const clamp = (value, min, max) => Math.min(max, Math.max(min, value));
  const formatSar = (amount) => Math.round(amount).toLocaleString('en-US');

  /* Cross-slide a line of text: old line leaves upward, new line rises in. */
  function swapText(el, text) {
    if (el.dataset.mhText === text) return;
    el.dataset.mhText = text;
    el.getAnimations().forEach((animation) => animation.cancel());
    if (reduceMotion.matches || typeof el.animate !== 'function') {
      el.textContent = text;
      return;
    }
    const leave = el.animate(
      [
        { opacity: 1, transform: 'translate3d(0, 0, 0)' },
        { opacity: 0, transform: 'translate3d(0, -0.45em, 0)' },
      ],
      { duration: 130, easing: 'ease-in', fill: 'forwards' }
    );
    leave.finished
      .then(() => {
        el.textContent = el.dataset.mhText;
        leave.cancel();
        el.animate(
          [
            { opacity: 0, transform: 'translate3d(0, 0.45em, 0)' },
            { opacity: 1, transform: 'translate3d(0, 0, 0)' },
          ],
          { duration: 280, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' }
        );
      })
      .catch(() => {
        /* Cancelled by a newer swap — that swap owns the element now. */
      });
  }

  /*
   * Digit-reel odometer. Turns the text of `el` (e.g. "1,500") into one clipped
   * 0–9 reel per digit and returns a setter. Screen readers get the plain value.
   */
  function createOdometer(el) {
    let current = el.textContent.trim();
    const spoken = document.createElement('span');
    spoken.className = 'sr-only';
    const view = document.createElement('span');
    view.className = 'mh-odo';
    view.setAttribute('aria-hidden', 'true');

    const shape = (value) => value.replace(/\d/g, '0');

    /* `startDigits` (optional): digits to show first, aligned by place value. */
    function build(value, startDigits) {
      view.textContent = '';
      const digitCount = value.replace(/\D/g, '').length;
      let seen = 0;
      Array.from(value).forEach((char) => {
        if (/\d/.test(char)) {
          const place = digitCount - 1 - seen; // 0 = units
          const cell = document.createElement('span');
          cell.className = 'mh-odo__cell';
          const reel = document.createElement('span');
          reel.className = 'mh-odo__reel';
          const start = startDigits === undefined ? char : startDigits[startDigits.length - 1 - place] || '0';
          reel.style.setProperty('--d', start);
          // Units roll first, then tens, hundreds …
          reel.style.setProperty('--i', String(place));
          seen += 1;
          for (let n = 0; n < 10; n += 1) {
            const digit = document.createElement('span');
            digit.textContent = String(n);
            reel.append(digit);
          }
          cell.append(reel);
          view.append(cell);
        } else {
          const separator = document.createElement('span');
          separator.textContent = char;
          view.append(separator);
        }
      });
    }

    function roll(value) {
      const reels = view.querySelectorAll('.mh-odo__reel');
      let index = 0;
      Array.from(value).forEach((char) => {
        if (/\d/.test(char)) {
          reels[index].style.setProperty('--d', char);
          index += 1;
        }
      });
    }

    spoken.textContent = current;
    build(current);
    el.textContent = '';
    el.append(spoken, view);

    return function setValue(value) {
      if (value === current) return;
      if (shape(value) !== shape(current)) {
        // Digit count changed: lay out the new cells on the old digits, then roll.
        build(value, current.replace(/\D/g, ''));
        void view.offsetWidth;
      }
      roll(value);
      current = value;
      spoken.textContent = value;
    };
  }

  /*
   * Header sheets (mobile nav, mini cart): a toggle button + an `inert` panel.
   * Opening one closes the others; outside click and Escape close whatever is open.
   */
  const disclosures = [];
  function createDisclosure(toggle, panel, labels) {
    const api = {
      isOpen: () => toggle.getAttribute('aria-expanded') === 'true',
      owns: (target) => panel.contains(target) || toggle.contains(target),
      set(open, returnFocus) {
        if (open) {
          disclosures.forEach((other) => {
            if (other !== api && other.isOpen()) other.set(false);
          });
        }
        toggle.setAttribute('aria-expanded', String(open));
        if (labels) toggle.setAttribute('aria-label', open ? labels.close : labels.open);
        panel.dataset.open = String(open);
        panel.inert = !open;
        if (!open && returnFocus) toggle.focus();
      },
    };
    toggle.addEventListener('click', () => api.set(!api.isOpen()));

    if (!disclosures.length) {
      document.addEventListener('pointerdown', (event) => {
        disclosures.forEach((d) => {
          if (d.isOpen() && !d.owns(event.target)) d.set(false);
        });
      });
      document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        disclosures.forEach((d) => {
          if (d.isOpen()) d.set(false, true);
        });
      });
    }
    disclosures.push(api);
    return api;
  }

  /* ------------------------------------------------------------------ *
   * Viewport governor: [data-mh-inview] elements get data-inview="true|false".
   * CSS pauses their looping animations while they are off screen.
   * data-mh-inview="once" instead fires `mh:seen` a single time.
   * ------------------------------------------------------------------ */
  function initInView() {
    if (!('IntersectionObserver' in window)) return;

    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          entry.target.dataset.inview = String(entry.isIntersecting);
          entry.target.dispatchEvent(new CustomEvent('mh:inview', { detail: entry.isIntersecting }));
        });
      },
      { rootMargin: '60px 0px' }
    );

    const onceObserver = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) return;
          onceObserver.unobserve(entry.target);
          entry.target.dispatchEvent(new CustomEvent('mh:seen'));
        });
      },
      { threshold: 0.4 }
    );

    document.querySelectorAll('[data-mh-inview]').forEach((target) => {
      if (target.dataset.mhInview === 'once') onceObserver.observe(target);
      else observer.observe(target);
    });
  }

  /* Every band root of the page, in page order. */
  const bandsOf = (name) => Array.from(document.querySelectorAll('[data-band="' + name + '"]'));

  /*
   * The in-page target of a link: the element its #fragment names, when the link
   * points at this page (so "/#packages" works on the home page and "#packages" anywhere).
   */
  function samePageTarget(link) {
    let url;
    try {
      url = new URL(link.href, window.location.href);
    } catch (error) {
      return null;
    }
    if (!url.hash || url.origin !== window.location.origin) return null;
    if (url.pathname !== window.location.pathname || url.search !== window.location.search) return null;
    return document.getElementById(decodeURIComponent(url.hash.slice(1)));
  }

  /* ------------------------------------------------------------------ *
   * Header: scroll-compact state + scroll-linked progress of the first band.
   * One passive listener, one rAF, attribute / variable writes only on change.
   * ------------------------------------------------------------------ */
  function initScrollState() {
    const header = document.getElementById('site-header');
    const first = document.querySelector('[data-band]');
    if (!header && !first) return;

    const COMPACT_AFTER = 48; // px
    const FIRST_RANGE = 260; // px of scroll mapped to progress 0 → 1
    let queued = false;
    let lastScrolled = null;
    let lastProgress = null;

    function update() {
      queued = false;
      const y = window.scrollY;

      if (header) {
        const scrolled = y > COMPACT_AFTER;
        if (scrolled !== lastScrolled) {
          header.dataset.scrolled = String(scrolled);
          lastScrolled = scrolled;
        }
      }

      if (first) {
        const progress = reduceMotion.matches ? 0 : clamp(y / FIRST_RANGE, 0, 1);
        if (progress !== lastProgress) {
          first.style.setProperty('--mh-hero-p', progress.toFixed(3));
          lastProgress = progress;
        }
      }
    }

    function onScroll() {
      if (queued) return;
      queued = true;
      requestAnimationFrame(update);
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    update();
  }

  /* Header: scroll-spy → aria-current="location" on the menu links that point into this page. */
  function initScrollSpy() {
    if (!('IntersectionObserver' in window)) return;

    const targets = new Map(); // element → its links
    document.querySelectorAll('.mh-nav-link, .mh-drawer-link').forEach((link) => {
      const target = samePageTarget(link);
      if (!target) return;
      if (!targets.has(target)) targets.set(target, []);
      targets.get(target).push(link);
    });
    if (!targets.size) return;

    const sections = Array.from(targets.keys());
    const onScreen = new Set();
    function mark() {
      // The last section crossing the reading line wins.
      let active = null;
      sections.forEach((section) => {
        if (onScreen.has(section)) active = section;
      });
      targets.forEach((links, section) => {
        links.forEach((link) => {
          if (section === active) link.setAttribute('aria-current', 'location');
          else link.removeAttribute('aria-current');
        });
      });
    }

    const onCross = (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) onScreen.add(entry.target);
        else onScreen.delete(entry.target);
      });
      mark();
    };

    // A thin band a little above mid-viewport acts as the reading line.
    const observer = new IntersectionObserver(onCross, { rootMargin: '-40% 0px -59% 0px' });
    // Opt-in for a short section at the end of a page, which the reading line can
    // never reach once the page stops scrolling: data-spy="early" makes it current
    // as soon as its top has risen past the lower fifth of the screen.
    const earlyObserver = new IntersectionObserver(onCross, { rootMargin: '-40% 0px -20% 0px' });
    sections.forEach((section) => {
      (section.dataset.spy === 'early' ? earlyObserver : observer).observe(section);
    });
  }

  /* Header + footer brand: each hover / keyboard focus advances the ring one bird (45°). */
  function initBrandRing() {
    document.querySelectorAll('.mh-logo').forEach((logo) => {
      const ring = logo.querySelector('.mh-ring');
      if (!ring) return;

      let turn = 0;
      const step = () => {
        turn += 1;
        ring.style.setProperty('--mh-ring-turn', String(turn));
      };
      logo.addEventListener('pointerenter', (event) => {
        if (event.pointerType !== 'touch') step();
      });
      logo.addEventListener('focus', () => {
        if (logo.matches(':focus-visible')) step();
      });
    });
  }

  /* Header: mobile navigation sheet. */
  function initDrawer() {
    const toggle = document.getElementById('nav-toggle');
    const drawer = document.getElementById('mobile-nav');
    if (!toggle || !drawer) return;

    const sheet = createDisclosure(toggle, drawer, { open: toggle.dataset.labelOpen, close: toggle.dataset.labelClose });
    drawer.addEventListener('click', (event) => {
      if (event.target.closest('a')) sheet.set(false);
    });
    desktop.addEventListener('change', (event) => {
      if (event.matches && sheet.isOpen()) sheet.set(false);
    });
  }

  /* ------------------------------------------------------------------ *
   * Cart: header badge and the mini-cart sheet.
   * Kept in the browser between pages (localStorage), so what was added on one
   * service page is still there on the next; a first visit starts from every
   * package block that carries data-in-cart.
   * With a shop behind it (data-cart-api on the sheet: the address of the
   * shop's own cart) the lines live there: they are read on arrival, every
   * change is sent to it, one after the other, and what the shop answers is
   * what the cart shows. The browser's copy is then only what is painted while
   * waiting. A block is added by its product (data-product-id).
   * Returns { add(item, qty), describe(card), onChange(listener), lines(),
   * totals(), bundle } for the package blocks, the order bar and the checkout.
   * ------------------------------------------------------------------ */
  function initCart() {
    const countEl = document.getElementById('cart-count');
    if (!countEl) return null;

    const toggle = document.getElementById('cart-btn');
    const panel = document.getElementById('mini-cart');
    const list = document.getElementById('mini-cart-items');
    const template = document.getElementById('mini-cart-line');
    const emptyEl = document.getElementById('mini-cart-empty');
    const qtyEl = document.getElementById('mini-cart-qty');
    const subtotalEl = document.getElementById('mini-cart-subtotal');
    const discountRow = document.getElementById('mini-cart-discount-row');
    const discountEl = document.getElementById('mini-cart-discount');
    const discountLabel = document.getElementById('mini-cart-discount-label');
    const hintEl = document.getElementById('mini-cart-hint');
    const totalEl = document.getElementById('mini-cart-total');
    const checkout = document.getElementById('mini-cart-checkout');
    const closeBtn = document.getElementById('mini-cart-close');
    const hasSheet = Boolean(toggle && panel && list && template && totalEl);

    /* Bundle rule, read from the sheet: bundleRate off from bundleMin units up (0 = no rule). */
    const bundleMin = Number(panel && panel.dataset.bundleMin) || 0;
    const bundleRate = (Number(panel && panel.dataset.bundleRate) || 0) / 100;

    /* The shop's cart address ('' = the cart lives in the browser only). */
    const api = (panel && panel.dataset.cartApi) || '';

    const describe = (card) => ({
      id: api ? card.dataset.productId || '' : card.dataset.pkgId,
      name: (card.querySelector('.pkg-name') || card).textContent.trim(),
      unit: Number(card.dataset.unitPrice) || 0,
      /* The page's offer this block carries (a coupon of the shop's), taken along when it is added. */
      offer: card.dataset.offer || '',
    });

    /* [{ id, name, unit, qty }] */
    const lines = [];
    /* Called with the totals after every change (the order bar of a service page). */
    const listeners = [];

    /* The cart is kept between pages, as a shop's cart is. Saved in the browser
     * only; a browser that refuses storage keeps the cart for the page it is on. */
    const CART_KEY = 'mh-cart';
    function load() {
      try {
        const saved = JSON.parse(localStorage.getItem(CART_KEY) || 'null');
        if (!Array.isArray(saved)) return null;
        return saved.filter((line) => line && line.id && line.name && Number(line.qty) > 0);
      } catch (error) {
        return null;
      }
    }
    function save() {
      try {
        localStorage.setItem(CART_KEY, JSON.stringify(lines));
      } catch (error) {
        /* Storage refused: the cart still works on this page. */
      }
    }

    const take = (stored) => {
      lines.length = 0;
      stored.forEach((line) => lines.push({ id: String(line.id), name: String(line.name), unit: Number(line.unit) || 0, qty: Math.floor(Number(line.qty)) }));
    };

    const saved = load();
    if (saved) {
      take(saved);
    } else {
      document.querySelectorAll('.pkg-card[data-in-cart]').forEach((card) => {
        const qty = parseInt(card.dataset.inCart, 10) || 0;
        if (qty > 0) lines.push(Object.assign(describe(card), { qty }));
      });
    }

    /* settled: false while a shop's cart has not answered yet (the lines shown are the browser's copy). */
    let settled = !api;
    /* The shop's own word on the cart's one discount ({ amount, label, kind }) and the offers it holds. A shop gives
     * the larger of what the offers save and what the bundle rule saves, so only its answer is final; until it
     * comes (and without a shop) the bundle rule is worked out here. */
    let shopDiscount = null;
    let waiting = 0; // calls to the shop sent or queued and not yet answered
    const coupons = [];

    function totals() {
      const qty = lines.reduce((sum, line) => sum + line.qty, 0);
      const subtotal = lines.reduce((sum, line) => sum + line.unit * line.qty, 0);
      const known = api && settled && waiting === 0 ? shopDiscount : null;
      const estimate = bundleMin && qty >= bundleMin ? Math.round(subtotal * bundleRate) : 0;
      const discount = known ? known.amount : estimate;
      return { qty, subtotal, discount, total: subtotal - discount, settled, label: known ? known.label : '', kind: known ? known.kind : estimate ? 'bundle' : '' };
    }

    const setTotal = hasSheet ? createOdometer(totalEl) : null;

    // Opt-in (data-hide-empty="true" on the cart button): the button is only
    // there while the cart holds something. It appears with the first item and
    // leaves, closing the sheet, with the last.
    const hideEmpty = Boolean(toggle) && toggle.dataset.hideEmpty === 'true';
    let sheet = null;

    function syncToggle(qty) {
      const wasHidden = toggle.hidden;
      toggle.hidden = qty === 0;
      if (toggle.hidden && sheet && sheet.isOpen()) sheet.set(false);
      if (wasHidden && !toggle.hidden && !reduceMotion.matches && typeof toggle.animate === 'function') {
        toggle.animate(
          [
            { opacity: 0, transform: 'translate3d(0, 6px, 0) scale(0.9)' },
            { opacity: 1, transform: 'translate3d(0, 0, 0) scale(1)' },
          ],
          { duration: 380, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' }
        );
      }
    }

    function render() {
      const sum = totals();
      countEl.textContent = String(sum.qty);
      countEl.hidden = sum.qty === 0;
      if (hideEmpty) syncToggle(sum.qty);
      save();
      listeners.forEach((listener) => listener(sum));
      if (!hasSheet) return;

      list.textContent = '';
      lines.forEach((line) => {
        const item = template.content.firstElementChild.cloneNode(true);
        item.dataset.lineId = line.id;
        item.querySelector('[data-line-name]').textContent = line.name;
        item.querySelector('[data-line-unit]').textContent = formatSar(line.unit);
        item.querySelectorAll('[data-line-qty]').forEach((el) => {
          el.textContent = String(line.qty);
        });
        item.querySelector('[data-line-total]').textContent = formatSar(line.unit * line.qty);
        list.append(item);
      });

      if (emptyEl) emptyEl.hidden = lines.length > 0;
      if (qtyEl) qtyEl.textContent = String(sum.qty);
      if (subtotalEl) subtotalEl.textContent = formatSar(sum.subtotal);
      if (discountRow) discountRow.hidden = sum.discount === 0;
      if (discountEl) discountEl.textContent = formatSar(sum.discount);
      if (discountLabel) discountLabel.textContent = sum.label || discountLabel.dataset.label || '';
      if (hintEl) {
        // Nudge towards the bundle while the cart is 1 or 2 units short of it.
        const missing = bundleMin - sum.qty;
        const hint = sum.qty > 0 && missing > 0 ? hintEl.getAttribute('data-hint-' + missing) : '';
        hintEl.hidden = !hint;
        hintEl.textContent = hint || '';
      }
      setTotal(formatSar(sum.total));
    }

    function popBadge() {
      if (reduceMotion.matches || typeof countEl.animate !== 'function') return;
      countEl.animate(
        [{ transform: 'scale(1)' }, { transform: 'scale(1.45)' }, { transform: 'scale(0.9)' }, { transform: 'scale(1)' }],
        { duration: 480, easing: 'cubic-bezier(0.34, 1.56, 0.64, 1)' }
      );
    }

    /* ---- The shop's cart ---- */
    let nonce = '';
    let queue = Promise.resolve();
    const keys = {}; // product → the shop's key for its line

    function fromShop(cart) {
      const scale = Math.pow(10, Number(cart.totals && cart.totals.currency_minor_unit) || 0);
      (cart.items || []).forEach((item) => {
        keys[String(item.id)] = item.key;
      });
      coupons.length = 0;
      (cart.coupons || []).forEach((coupon) => coupons.push(String(coupon.code || '').toLowerCase()));
      // An answer that is already out of date (more changes are on their way) only teaches the keys.
      if (waiting > 0) return;
      const own = cart.extensions && cart.extensions['media-hub'];
      shopDiscount = own ? { amount: Number(own.discount) || 0, label: String(own.label || ''), kind: String(own.kind || '') } : null;
      lines.length = 0;
      (cart.items || []).forEach((item) => {
        const own = item.extensions && item.extensions['media-hub'];
        lines.push({
          id: String(item.id),
          name: (own && own.name) || item.name,
          unit: Number(item.prices && item.prices.price) / scale,
          qty: Number(item.quantity) || 0,
        });
      });
      settled = true;
      render();
    }

    /* One call to the shop's cart. `body` may be a function, read when its turn comes; a body that
     * comes out empty means there is nothing left to send. No body: read the cart. */
    function shop(path, body) {
      if (!api) return queue;
      waiting += 1;
      queue = queue
        .then(() => {
          const data = typeof body === 'function' ? body() : body;
          if (body && !data) return null;
          return fetch(api + path, {
            method: data ? 'POST' : 'GET',
            credentials: 'same-origin',
            headers: data ? { 'Content-Type': 'application/json', Nonce: nonce } : {},
            body: data ? JSON.stringify(data) : undefined,
          });
        })
        .then((response) => {
          if (!response) return null;
          nonce = response.headers.get('Nonce') || nonce;
          return response.json().then((cart) => ({ ok: response.ok, cart }));
        })
        .catch(() => null)
        .then((result) => {
          waiting -= 1;
          if (result && result.ok && result.cart && Array.isArray(result.cart.items)) fromShop(result.cart);
          // A change the shop refused: show what it really holds.
          else if (path && waiting === 0) shop('');
        });
      return queue;
    }

    if (hasSheet) {
      sheet = createDisclosure(toggle, panel);
      if (closeBtn) closeBtn.addEventListener('click', () => sheet.set(false, true));
      if (checkout) {
        checkout.addEventListener('click', (event) => {
          sheet.set(false);
          // Leave for the shop's checkout only once the shop has every change.
          if (api && waiting > 0) {
            event.preventDefault();
            queue.then(() => {
              window.location.href = checkout.href;
            });
          }
        });
      }

      // + / − / remove on any line (the list is re-rendered after each change).
      list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-action]');
        const item = button && button.closest('[data-line-id]');
        if (!item) return;
        const index = lines.findIndex((line) => line.id === item.dataset.lineId);
        if (index < 0) return;
        const action = button.dataset.action;
        const id = lines[index].id;
        if (action === 'inc') lines[index].qty += 1;
        else if (action === 'dec') lines[index].qty = Math.max(1, lines[index].qty - 1);
        else if (action === 'remove') lines.splice(index, 1);
        render();
        if (action === 'remove') {
          shop('/remove-item', () => (keys[id] ? { key: keys[id] } : null));
        } else {
          shop('/update-item', () => {
            const line = lines.find((entry) => entry.id === id);
            return line && keys[id] ? { key: keys[id], quantity: line.qty } : null;
          });
        }
        // The last item is gone and the cart button with it: nothing left to focus here.
        if (hideEmpty && toggle.hidden) return;
        // Re-rendering replaced the pressed button; hand focus to its successor.
        const again = list.querySelector('[data-line-id="' + item.dataset.lineId + '"] [data-action="' + action + '"]');
        (again || closeBtn || toggle).focus();
      });
    }

    render();
    if (api) shop('');

    // Another tab of the site changed the cart: follow it, so two open pages never
    // hold two different carts (the later one to save would drop the other's lines).
    window.addEventListener('storage', (event) => {
      if (event.key !== CART_KEY) return;
      take(load() || []);
      render();
    });

    return {
      describe,
      /* The bundle rule, for a row that shows its own price for a number of units. */
      bundle: { min: bundleMin, rate: bundleRate },
      /* Follow the cart: called once now and again after every change. */
      onChange(listener) {
        listeners.push(listener);
        listener(totals());
      },
      /* Returns false for a block that cannot be added (with a shop: one that has no product). */
      add(item, qty) {
        if (!item.id) return false;
        const existing = lines.find((line) => line.id === item.id);
        if (existing) existing.qty += qty;
        else lines.push(Object.assign({}, item, { qty }));
        render();
        popBadge();
        shop('/add-item', { id: Number(item.id), quantity: qty });
        // Added from a page that carries an offer: the cart takes the offer along (once).
        if (api && item.offer) {
          const code = String(item.offer);
          shop('/apply-coupon', () => (coupons.indexOf(code.toLowerCase()) < 0 ? { code } : null));
        }
        return true;
      },
      /* A copy of the lines, and the totals, for the checkout band. */
      lines() {
        return lines.map((line) => Object.assign({}, line));
      },
      totals,
      /* Empty the cart: the order was sent. */
      clear() {
        lines.length = 0;
        render();
      },
      /*
       * Plain-text cart summary for the quick-request form. The wording comes
       * from the caller (data-summary-* templates on the checkout link).
       */
      summary(templates) {
        if (!lines.length) return '';
        const sum = totals();
        const fill = (template, values) =>
          (template || '').replace(/\{(\w+)\}/g, (match, key) => (key in values ? values[key] : match));
        const rows = lines.map((line) => fill(templates.line, { name: line.name, qty: String(line.qty) }));
        let total = fill(templates.total, { total: formatSar(sum.total) });
        if (sum.discount && templates.discount) total += ' (' + templates.discount + ')';
        return rows.concat(total).join('\n');
      },
    };
  }

  /* ------------------------------------------------------------------ *
   * Package blocks (.pkg-card, wherever they are on the page): the button adds
   * to the cart and shows its "added" wording for a moment. A block with a
   * counter (.qty-minus / .qty-val / .qty-plus, the rows of a service's menu)
   * adds that many units, and its price (.pkg-price) follows the counter and
   * takes the cart's bundle discount from the unit count that earns it; a
   * block without one adds one unit. A row whose offer runs (data-price-now)
   * shows whichever is lower, as the cart will charge: its offer price for
   * that many units, or the bundle discount on its normal price.
   * ------------------------------------------------------------------ */
  function initPackageCards(cart) {
    const cards = Array.from(document.querySelectorAll('.pkg-card'));
    if (!cards.length) return;
    const bundle = (cart && cart.bundle) || { min: 0, rate: 0 };

    cards.forEach((card) => {
      const unit = Number(card.dataset.unitPrice) || 0;
      const now = Number(card.dataset.priceNow) || unit;
      const minus = card.querySelector('.qty-minus');
      const plus = card.querySelector('.qty-plus');
      const valEl = card.querySelector('.qty-val');
      const priceEl = card.querySelector('.pkg-price');
      const wasEl = card.querySelector('.pkg-price-was');
      const wasValue = card.querySelector('.pkg-price-was__value');
      const qty = () => (valEl ? parseInt(valEl.textContent, 10) || 1 : 1);

      if (minus && plus && valEl) {
        const setPrice = priceEl && unit ? createOdometer(priceEl) : null;
        const setQty = (next) => {
          const value = Math.max(1, next);
          valEl.textContent = String(value);
          if (!setPrice) return;

          const full = unit * value;
          const bundled = bundle.min > 0 && value >= bundle.min;
          const shown = Math.min(now * value, bundled ? full * (1 - bundle.rate) : full);
          const lower = shown < full;
          setPrice(formatSar(shown));
          if (wasEl && wasValue) {
            if (lower) wasValue.textContent = formatSar(full);
            wasEl.dataset.active = String(lower);
            wasEl.setAttribute('aria-hidden', String(!lower));
          }
        };
        plus.addEventListener('click', () => setQty(qty() + 1));
        minus.addEventListener('click', () => setQty(qty() - 1));
      }

      const addBtn = card.querySelector('.add-to-cart');
      if (!addBtn || !cart) return;

      // A button that also holds an icon keeps its wording in a [data-add-label] child.
      const labelEl = addBtn.querySelector('[data-add-label]') || addBtn;
      const idleLabel = labelEl.textContent.trim();
      const addedLabel = addBtn.dataset.addedLabel || idleLabel;
      let resetTimer;
      addBtn.addEventListener('click', () => {
        if (cart.add(cart.describe(card), qty()) === false) return;
        addBtn.dataset.state = 'added';
        labelEl.textContent = addedLabel;
        clearTimeout(resetTimer);
        resetTimer = setTimeout(() => {
          delete addBtn.dataset.state;
          labelEl.textContent = idleLabel;
        }, 1400);
      });
    });

    initTouchWake(cards);
  }

  /* ------------------------------------------------------------------ *
   * Package spotlight hand-off.
   * A link with data-pkg-spot="<package id>" scrolls that package block to the
   * middle of the screen and, once it is on screen, marks it data-highlight for
   * a moment (the CSS draws the pulse ring). Without JS the link's own anchor
   * still goes to the packages band.
   * ------------------------------------------------------------------ */
  function initPackageSpotlight() {
    const links = Array.from(document.querySelectorAll('a[data-pkg-spot]'));
    if (!links.length) return;

    const HOLD = 2400; // ms the ring stays armed: two 1.1s pulses
    const timers = new WeakMap();

    function pulse(card) {
      clearTimeout(timers.get(card));
      // Restart the ring if it is already pulsing.
      card.dataset.highlight = 'false';
      void card.offsetWidth;
      card.dataset.highlight = 'true';
      timers.set(
        card,
        setTimeout(() => {
          card.dataset.highlight = 'false';
        }, HOLD)
      );
    }

    links.forEach((link) => {
      const card = document.querySelector('.pkg-card[data-pkg-id="' + link.dataset.pkgSpot + '"]');
      if (!card) return;
      link.addEventListener('click', (event) => {
        event.preventDefault();
        // Centre the block when it fits under the header; otherwise start at its top.
        const fits = card.getBoundingClientRect().height < window.innerHeight - 140;
        card.scrollIntoView({ behavior: reduceMotion.matches ? 'auto' : 'smooth', block: fits ? 'center' : 'start' });
        if (!('IntersectionObserver' in window)) {
          pulse(card);
          return;
        }
        // Pulse when the block has actually arrived, however long the scroll takes.
        const observer = new IntersectionObserver(
          (entries) => {
            if (!entries.some((entry) => entry.isIntersecting)) return;
            observer.disconnect();
            pulse(card);
          },
          { threshold: 0.35 }
        );
        observer.observe(card);
      });
    });
  }

  /*
   * Touch parity for the hover-awake previews: with no hover available, the card
   * crossing the middle of the screen wakes up, and a tap wakes the tapped card.
   */
  function initTouchWake(cards) {
    if (!window.matchMedia('(hover: none)').matches) return;

    const setAwake = (card, awake) => {
      if (card.dataset.awake === String(awake)) return;
      card.dataset.awake = String(awake);
      card.dispatchEvent(new CustomEvent('mh:awake'));
    };

    if ('IntersectionObserver' in window) {
      const observer = new IntersectionObserver(
        (entries) => entries.forEach((entry) => setAwake(entry.target, entry.isIntersecting)),
        { rootMargin: '-40% 0px -40% 0px' }
      );
      cards.forEach((card) => observer.observe(card));
    }
    cards.forEach((card) => {
      card.addEventListener('pointerdown', (event) => {
        if (event.pointerType !== 'mouse') cards.forEach((other) => setAwake(other, other === card));
      });
    });
  }

  /* Band: shelves — the bar of groups pinned under the header ([data-groupbar]).
   * It marks the group being read with aria-current="location" and, where the
   * bar scrolls sideways (phones), brings that group's name into the middle.
   * The bar is plain links without this: it only loses the mark. */
  function initGroupBar(band) {
    const bar = band.querySelector('[data-groupbar]');
    if (!bar || !('IntersectionObserver' in window)) return;
    const links = Array.from(bar.querySelectorAll('a[href^="#"]'));
    const sections = links.map((link) => document.getElementById(link.getAttribute('href').slice(1))).filter(Boolean);
    if (!sections.length) return;
    const track = bar.querySelector('[data-groupbar-track]') || bar;

    const onScreen = new Set();
    let current = '';
    function mark() {
      // The last group crossing the reading line wins.
      let activeId = '';
      sections.forEach((section) => {
        if (onScreen.has(section)) activeId = section.id;
      });
      if (activeId === current) return;
      current = activeId;
      links.forEach((link) => {
        if (activeId && link.getAttribute('href') === '#' + activeId) {
          link.setAttribute('aria-current', 'location');
          if (track.scrollWidth > track.clientWidth) {
            const left = link.offsetLeft - (track.clientWidth - link.offsetWidth) / 2;
            track.scrollTo({ left, behavior: reduceMotion.matches ? 'auto' : 'smooth' });
          }
        } else {
          link.removeAttribute('aria-current');
        }
      });
    }

    // A thin band a little above mid-viewport acts as the reading line, as in the header's spy.
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) onScreen.add(entry.target);
          else onScreen.delete(entry.target);
        });
        mark();
      },
      { rootMargin: '-40% 0px -59% 0px' }
    );
    sections.forEach((section) => observer.observe(section));
  }

  /* ------------------------------------------------------------------ *
   * Rails moved by arrows. A [data-rail-controls="<rail id>"] block holds a
   * [data-rail-prev] and a [data-rail-next] button; each scrolls that rail
   * (an element that scrolls sideways) by most of its width, and is disabled
   * at the end it cannot go past. This is the way to move a rail with a
   * mouse; a finger swipes it and the keyboard's arrows move it once it has
   * focus. "Next" follows the page's direction: leftwards on this
   * right-to-left site.
   * ------------------------------------------------------------------ */
  function initRails() {
    document.querySelectorAll('[data-rail-controls]').forEach((controls) => {
      const rail = document.getElementById(controls.dataset.railControls);
      const prev = controls.querySelector('[data-rail-prev]');
      const next = controls.querySelector('[data-rail-next]');
      if (!rail || !prev || !next) return;

      const forward = getComputedStyle(rail).direction === 'rtl' ? -1 : 1;
      const track = rail.firstElementChild;
      const originals = track ? Array.from(track.children) : [];
      // data-rail-loop: the rail has no ends. Its items are copied once before
      // and once after, and the view is quietly put back into the middle copy
      // whenever it comes to rest in an outer one.
      const loop = rail.hasAttribute('data-rail-loop') && originals.length > 1;

      // An item's span along the reading direction, from the rail's starting edge.
      const place = (item) => {
        const box = rail.getBoundingClientRect();
        const r = item.getBoundingClientRect();
        const from = forward < 0 ? box.right - r.right : r.left - box.left;
        return { from, to: from + r.width };
      };

      // Where a stepped-to item comes to rest. An endless rail leaves room at
      // its starting edge for a strip of the item before, so it reads as one
      // continuous band of film.
      const rest = () => {
        const pad = parseFloat(getComputedStyle(rail).scrollPaddingInlineStart) || 0;
        if (!loop) return pad;
        const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
        return Math.max(pad, 48 + gap);
      };

      const sync = () => {
        if (loop) {
          prev.disabled = false;
          next.disabled = false;
          return;
        }
        const max = rail.scrollWidth - rail.clientWidth;
        const done = Math.abs(rail.scrollLeft);
        prev.disabled = done < 2;
        next.disabled = max - done < 2;
      };

      let settleLoop = null;
      let lastStep = 0;

      // One step brings the next item that is cut off to the rail's starting
      // edge, so every item is shown whole at some stop (a fixed distance
      // skipped over the wide ones). Positions are measured along the reading
      // direction, from the rail's starting edge.
      const step = (direction) => {
        // An endless rail is put back into its middle copy before the step
        // starts, never while one is running (see the loop block below).
        if (settleLoop) settleLoop();
        lastStep = performance.now();
        const items = track ? Array.from(track.children) : [];
        const pad = rest();
        let target = null;
        if (direction > 0) {
          target = items.map(place).find((p) => p.to > rail.clientWidth + 1 && p.from > pad + 1);
        } else {
          target = items.map(place).reverse().find((p) => p.from < pad - 1);
        }
        const distance = target
          ? target.from - pad
          : direction * Math.max(240, rail.clientWidth * 0.8);
        rail.scrollBy({
          left: forward * distance,
          behavior: reduceMotion.matches ? 'auto' : 'smooth',
        });
      };

      prev.addEventListener('click', () => step(-1));
      next.addEventListener('click', () => step(1));
      rail.addEventListener('scroll', sync, { passive: true });
      if ('ResizeObserver' in window) new ResizeObserver(sync).observe(rail);
      sync();

      if (loop) {
        // Copies are for the eye and the pointer only: hidden from assistive
        // technology, out of the tab order, and marked so the viewer treats a
        // copy as the item it was copied from.
        const copy = () =>
          originals.map((item, i) => {
            const c = item.cloneNode(true);
            c.setAttribute('aria-hidden', 'true');
            c.dataset.railClone = String(i);
            c.querySelectorAll('[data-video-src]').forEach((slot) => {
              slot.dataset.viewerClone = 'true';
            });
            c.querySelectorAll('button, a, [tabindex]').forEach((el) => el.setAttribute('tabindex', '-1'));
            return c;
          });
        track.prepend(...copy());
        track.append(...copy());

        const firstOfLastCopy = track.children[originals.length * 2];
        const span = () => Math.abs(place(firstOfLastCopy).from - place(originals[0]).from);
        const jump = (distance) => rail.scrollBy({ left: forward * distance, behavior: 'instant' });

        // The view always rests inside the middle copy, so there is a full set
        // of items to move through in either direction.
        const settle = () => {
          const width = span();
          if (!width) return;
          const gone = rest() - place(originals[0]).from;
          if (gone >= width) jump(-width);
          else if (gone < 0) jump(width);
        };

        jump(place(originals[0]).from - rest());

        // When the view is put back matters: an instant jump made while an
        // arrow's smooth step is running cancels that step, and the click
        // seems to do nothing (a late "scroll finished" signal from the step
        // before can do exactly that).
        // So: every arrow step settles first, synchronously (settleLoop), and
        // a swipe is settled only once the rail has been still for a moment
        // and no arrow step has just started.
        settleLoop = settle;
        let timer;
        rail.addEventListener(
          'scroll',
          () => {
            clearTimeout(timer);
            timer = setTimeout(() => {
              if (performance.now() - lastStep > 900) settle();
            }, 200);
          },
          { passive: true }
        );
        if ('ResizeObserver' in window) {
          new ResizeObserver(() => {
            if (performance.now() - lastStep > 900) settle();
          }).observe(rail);
        }
      }
    });
  }

  /* ------------------------------------------------------------------ *
   * Large viewer (dialog[data-viewer], a native <dialog>; service pages).
   * A [data-viewer-open] button inside a reel slot ([data-video-src]) opens
   * that reel big over the dimmed page, with the browser's own controls. It
   * starts muted, so it may play at once. Slots that share data-viewer-group
   * are walked with the next / previous buttons and the arrow keys; a slot
   * with no group opens alone. The caption is data-viewer-caption, or the
   * figure's own caption. Esc, the close button and a click on the dimmed
   * page all close it, and closing lets the file go.
   * ------------------------------------------------------------------ */
  function initMediaViewer() {
    const dialog = document.querySelector('dialog[data-viewer]');
    if (!dialog || typeof dialog.showModal !== 'function') return;

    const video = dialog.querySelector('video');
    const captionEl = dialog.querySelector('[data-viewer-caption]');
    const countEl = dialog.querySelector('[data-viewer-count]');
    const prev = dialog.querySelector('[data-viewer-prev]');
    const next = dialog.querySelector('[data-viewer-next]');
    const close = dialog.querySelector('[data-viewer-close]');
    if (!video) return;

    let group = [];
    let index = 0;

    function show(target) {
      index = (target + group.length) % group.length;
      const slot = group[index];
      const figure = slot.closest('figure');
      const ownCaption = figure && figure.querySelector('figcaption');
      const caption = slot.dataset.viewerCaption || (ownCaption ? ownCaption.textContent.trim() : '');
      const poster = slot.querySelector('img');
      const many = group.length > 1;

      // The reel's shape (width over height) sizes it in the stage: from the
      // poster at once, then from the file itself when its size is known.
      if (poster && poster.naturalWidth && poster.naturalHeight) {
        video.style.setProperty('--mh-ar', String(poster.naturalWidth / poster.naturalHeight));
      }
      video.poster = poster ? poster.currentSrc || poster.src : '';
      video.src = slot.dataset.videoSrc;
      video.muted = true;
      const playing = video.play();
      if (playing && typeof playing.catch === 'function') playing.catch(() => {});

      if (captionEl) {
        captionEl.textContent = caption;
        captionEl.hidden = !caption;
      }
      if (prev) prev.hidden = !many;
      if (next) next.hidden = !many;
      if (countEl) {
        countEl.hidden = !many;
        countEl.textContent = many ? index + 1 + ' / ' + group.length : '';
      }
    }

    document.addEventListener('click', (event) => {
      const opener = event.target.closest('[data-viewer-open]');
      const slot = opener && opener.closest('[data-video-src]');
      if (!slot) return;
      const name = slot.dataset.viewerGroup;
      group = name
        ? Array.from(
            document.querySelectorAll('[data-video-src][data-viewer-group="' + name + '"]:not([data-viewer-clone])')
          )
        : [slot];
      // A copy made for an endless rail stands for the item it was copied from.
      const copyOf = slot.dataset.viewerClone ? slot.closest('[data-rail-clone]') : null;
      const at = copyOf ? Number(copyOf.dataset.railClone) : group.indexOf(slot);
      dialog.showModal();
      show(Math.max(0, at));
    });

    if (prev) prev.addEventListener('click', () => show(index - 1));
    if (next) next.addEventListener('click', () => show(index + 1));
    if (close) close.addEventListener('click', () => dialog.close());

    // A click that lands on the dialog itself is a click on the dimmed page.
    dialog.addEventListener('click', (event) => {
      if (event.target === dialog) dialog.close();
    });

    // Right-to-left page: the left arrow goes on, the right arrow goes back.
    dialog.addEventListener('keydown', (event) => {
      if (group.length < 2) return;
      if (event.key === 'ArrowLeft') show(index + 1);
      else if (event.key === 'ArrowRight') show(index - 1);
    });

    video.addEventListener('loadedmetadata', () => {
      if (video.videoWidth && video.videoHeight) {
        video.style.setProperty('--mh-ar', String(video.videoWidth / video.videoHeight));
      }
    });

    dialog.addEventListener('close', () => {
      video.pause();
      video.removeAttribute('src');
      video.load();
    });
  }

  /* ------------------------------------------------------------------ *
   * Order bar ([data-order-bar], service pages), fixed to the bottom edge.
   * It only mirrors the cart: data-state="empty|filled", the number of
   * units and the running total. It comes in once the element whose ID is in
   * data-after (the hero band) has left the screen, and its review button
   * opens the header's cart sheet.
   * ------------------------------------------------------------------ */
  function initOrderBar(cart) {
    const bar = document.querySelector('[data-order-bar]');
    if (!bar) return;

    const hero = bar.dataset.after ? document.getElementById(bar.dataset.after) : null;
    if (hero && 'IntersectionObserver' in window) {
      // The sticky header covers the top strip of the screen: a hero that is
      // only still "on screen" behind it counts as gone.
      const header = document.getElementById('site-header');
      const covered = header ? header.offsetHeight + 8 : 0;
      new IntersectionObserver(
        (entries) => {
          bar.dataset.visible = String(!entries[0].isIntersecting);
        },
        { rootMargin: '-' + covered + 'px 0px 0px 0px' }
      ).observe(hero);
    } else {
      bar.dataset.visible = 'true';
    }

    if (!cart) return;

    const countEl = bar.querySelector('[data-order-count]');
    const totalEl = bar.querySelector('[data-order-total]');
    const noteEl = bar.querySelector('[data-order-note]');
    let noteBundle = null; // the note's own wording, for the bundle discount
    const review = bar.querySelector('[data-order-review]');
    const setTotal = totalEl ? createOdometer(totalEl) : null;

    cart.onChange((sum) => {
      bar.dataset.state = sum.qty > 0 ? 'filled' : 'empty';
      if (countEl) countEl.textContent = String(sum.qty);
      if (setTotal) setTotal(formatSar(sum.total));
      if (noteEl) {
        noteEl.hidden = sum.discount === 0;
        if (noteBundle === null) noteBundle = noteEl.textContent;
        noteEl.textContent = sum.kind === 'offer' && noteEl.dataset.noteOffer ? noteEl.dataset.noteOffer : noteBundle;
      }
    });

    if (review) {
      review.addEventListener('click', () => {
        const toggle = document.getElementById('cart-btn');
        if (toggle && !toggle.hidden) toggle.click();
      });
    }

    // "Complete the order" is the order sheet's own checkout link, pressed from
    // here: it writes the order into the request form and goes to it.
    const checkout = bar.querySelector('[data-order-checkout]');
    if (checkout) {
      checkout.addEventListener('click', () => {
        const link = document.getElementById('mini-cart-checkout');
        if (link) link.click();
      });
    }
  }

  /* ------------------------------------------------------------------ *
   * Forms that send. A theme form names where it posts (data-send) and
   * where its token comes from (data-token-url); the fields the receiving
   * form needs are already in it (inc/forms.php). createSender(form) returns
   * { send(extra) }: it posts the form's fields plus `extra`, and resolves
   * with { ok, status, message, invalid: [field names] }, or with null while
   * an earlier send is still running.
   * The token is fetched the first time the form is touched, and a form sent
   * sooner than a person could fill it in is held back until the token is
   * old enough. While sending, the submit button is aria-busy. A failure is
   * written into the form's [data-form-status] line (data-state="error"):
   * the receiving form's own message, or the form's data-error-send.
   * ------------------------------------------------------------------ */
  function createSender(form) {
    const endpoint = form.dataset.send || '';
    const tokenUrl = form.dataset.tokenUrl || '';
    const tokenEl = form.elements.namedItem('mh_form_token');
    const statusEl = form.querySelector('[data-form-status]');
    const button = form.querySelector('[type="submit"]');
    const idleStatus = statusEl ? statusEl.textContent : '';
    const MIN_AGE = 3400; // ms a token must be old before the form is posted
    let tokenAt = 0;
    let tokenRequest = null;
    let busy = false;

    function fetchToken() {
      if (!tokenUrl || !tokenEl) return Promise.resolve();
      if (!tokenRequest) {
        tokenRequest = fetch(tokenUrl, { credentials: 'omit', cache: 'no-store' })
          .then((response) => response.json())
          .then((data) => {
            tokenEl.value = (data && data.token) || '';
            tokenAt = Date.now();
          })
          .catch(() => {
            tokenRequest = null;
          });
      }
      return tokenRequest;
    }
    form.addEventListener('focusin', fetchToken, { once: true });
    form.addEventListener('pointerdown', fetchToken, { once: true });

    function setStatus(text, isError) {
      if (!statusEl) return;
      statusEl.textContent = text;
      if (isError) statusEl.dataset.state = 'error';
      else delete statusEl.dataset.state;
    }

    function setBusy(state) {
      busy = state;
      if (!button) return;
      if (state) button.setAttribute('aria-busy', 'true');
      else button.removeAttribute('aria-busy');
    }

    function send(extra) {
      if (busy) return Promise.resolve(null);
      setBusy(true);
      setStatus(idleStatus, false);
      return Promise.resolve(fetchToken())
        .then(() => new Promise((resolve) => setTimeout(resolve, Math.max(0, MIN_AGE - (Date.now() - tokenAt)))))
        .then(() => {
          if (!endpoint) throw new Error('This form has no receiving form.');
          const data = new FormData(form);
          Object.keys(extra || {}).forEach((key) => data.set(key, extra[key]));
          return fetch(endpoint, { method: 'POST', body: data, credentials: 'omit', headers: { Accept: 'application/json' } });
        })
        .then((response) => response.json())
        .then((result) => ({
          ok: Boolean(result) && result.status === 'mail_sent',
          status: (result && result.status) || 'error',
          message: (result && result.message) || '',
          invalid: ((result && result.invalid_fields) || []).map((field) => field.field),
        }))
        .catch(() => ({ ok: false, status: 'error', message: '', invalid: [] }))
        .then((outcome) => {
          setBusy(false);
          if (!outcome.ok) setStatus(outcome.message || form.dataset.errorSend || '', true);
          // The next send needs a fresh token: this one has been used.
          tokenRequest = null;
          return outcome;
        });
    }

    return { send, fetchToken };
  }

  /* Marks the fields a receiving form refused (aria-invalid) and returns the first. */
  function markInvalid(form, names) {
    let first = null;
    names.forEach((name) => {
      const found = form.elements.namedItem(name) || form.elements.namedItem(name + '[]');
      const fields = found && typeof found.length === 'number' && !found.tagName ? Array.from(found) : found ? [found] : [];
      fields.forEach((field) => {
        field.setAttribute('aria-invalid', 'true');
        if (!first) first = field;
      });
    });
    return first;
  }

  /* ------------------------------------------------------------------ *
   * Progressive reels. Every [data-video-src] slot keeps its poster until
   * videos are enabled (<html data-videos="ready"> or window.mhEnableVideos()).
   * Then a muted looping <video> is mounted the first time the slot nears the
   * screen, and played / paused as it enters / leaves. Until then: no requests.
   * Optional per slot:
   *   data-video-src-mobile  a second file used below 768px (swapped with the breakpoint)
   *   data-video-poster-at   seconds; the poster is the clip's frame at this time, and the
   *                          video stays hidden behind it until playback first reaches that
   *                          frame, so the hand-over has no jump (no seeking involved)
   * A slot inside a panel body (.mh-panel__body) waits until its panel is open.
   * A slot marked data-video-gate="closed" waits until its section opens the gate
   * (the pinned reels of the scroll story: one file per step, asked for in turn).
   * While the visitor asks for reduced motion no video is mounted: posters stay.
   * ------------------------------------------------------------------ */
  function initVideos() {
    const slots = Array.from(document.querySelectorAll('[data-video-src]'));
    const phone = window.matchMedia('(max-width: 47.99rem)');
    let enabled = false;

    const videoOf = (slot) => slot.querySelector(':scope > video.mh-video');
    const sourceOf = (slot) => (phone.matches && slot.dataset.videoSrcMobile) || slot.dataset.videoSrc;
    const panelOf = (slot) => {
      const body = slot.closest('.mh-panel__body');
      return body ? body.closest('.mh-panel') : null;
    };
    const allowed = (slot) => {
      if (reduceMotion.matches) return false;
      // data-video-gate="closed": the slot's own section has not asked for the file yet.
      if (slot.dataset.videoGate === 'closed') return false;
      const panel = panelOf(slot);
      return !panel || panel.dataset.open === 'true';
    };

    /* (Re)load a slot's file. The video stays transparent until it holds the frame to show. */
    function load(slot, video) {
      const posterAt = parseFloat(slot.dataset.videoPosterAt) || 0;
      // data-video-ready on the slot lets CSS react to the hand-over (the composite style hides its poster).
      const reveal = () => {
        video.dataset.ready = 'true';
        slot.dataset.videoReady = 'true';
      };
      video.dataset.ready = 'false';
      slot.dataset.videoReady = 'false';
      if (!posterAt) {
        video.addEventListener('loadeddata', reveal, { once: true });
      } else if ('requestVideoFrameCallback' in video) {
        const step = (now, frame) => {
          if (video.dataset.ready === 'true') return;
          if (frame.mediaTime >= posterAt - 0.02) reveal();
          else video.requestVideoFrameCallback(step);
        };
        video.requestVideoFrameCallback(step);
      } else {
        const onTime = () => {
          if (video.currentTime < posterAt) return;
          video.removeEventListener('timeupdate', onTime);
          reveal();
        };
        video.addEventListener('timeupdate', onTime);
      }
      video.src = sourceOf(slot);
    }

    function mount(slot) {
      if (slot.dataset.videoMounted) return videoOf(slot);
      slot.dataset.videoMounted = 'true';

      const video = document.createElement('video');
      video.className = 'mh-video';
      video.muted = true;
      video.loop = true;
      video.playsInline = true;
      video.preload = 'metadata';
      video.disablePictureInPicture = true;
      video.tabIndex = -1;
      video.setAttribute('muted', '');
      video.setAttribute('playsinline', '');
      video.setAttribute('aria-hidden', 'true');
      // File not there yet (or unplayable): drop the element, the poster stays.
      video.addEventListener(
        'error',
        () => {
          video.remove();
          slot.dataset.videoReady = 'false';
        },
        { once: true }
      );
      load(slot, video);

      const poster = slot.querySelector(':scope > img, :scope > picture');
      if (poster) poster.after(video);
      else slot.prepend(video);
      return video;
    }

    /* A slot plays only while on screen, allowed, not paused by its own control, and (for reels) active. */
    function sync(slot) {
      const live = slot.dataset.videoInview === 'true' && allowed(slot);
      if (live) mount(slot);
      const video = videoOf(slot);
      if (!video) return;
      const shouldPlay = live && slot.dataset.preview !== 'paused' && slot.dataset.active !== 'false';
      if (shouldPlay) video.play().catch(() => {});
      else video.pause();
    }

    function enable() {
      if (enabled) return true;
      if (!slots.length || !('IntersectionObserver' in window)) return false;
      enabled = true;
      root.dataset.videos = 'ready';

      const observer = new IntersectionObserver(
        (entries) => {
          entries.forEach((entry) => {
            const slot = entry.target;
            slot.dataset.videoInview = String(entry.isIntersecting);
            sync(slot);
          });
        },
        { rootMargin: '120px 0px' }
      );
      slots.forEach((slot) => observer.observe(slot));

      // Controls that pause / activate a slot ask for a re-check with this event.
      document.addEventListener('mh:videosync', (event) => {
        const slot = event.target.closest('[data-video-src]');
        if (slot) sync(slot);
      });

      // Slots inside a panel body follow their panel as it opens and closes.
      const panels = new Set(slots.map(panelOf).filter(Boolean));
      if (panels.size && 'MutationObserver' in window) {
        const watcher = new MutationObserver((records) => {
          records.forEach((record) => {
            slots.forEach((slot) => {
              if (panelOf(slot) === record.target) sync(slot);
            });
          });
        });
        panels.forEach((panel) => watcher.observe(panel, { attributes: true, attributeFilter: ['data-open'] }));
      }

      // Crossing 768px swaps the file of slots that have a phone cut.
      phone.addEventListener('change', () => {
        slots.forEach((slot) => {
          const video = videoOf(slot);
          if (!video || !slot.dataset.videoSrcMobile) return;
          load(slot, video);
          sync(slot);
        });
      });

      reduceMotion.addEventListener('change', () => slots.forEach(sync));
      return true;
    }

    /* Call once the loops are in assets/videos/ (see its README). */
    window.mhEnableVideos = enable;
    if (root.dataset.videos === 'ready') enable();
  }

  /* ------------------------------------------------------------------ *
   * Quick-request sheet ([data-request-panel], one per page, inside its band).
   * Opens from the band's own button and from every link to the band; such a
   * link can prefill it with data-request-type / data-request-note (the mini-cart
   * checkout sends the cart summary). Submitting validates on the client,
   * posts the request to its receiving form (createSender) and, once that has
   * kept it and sent the notification, swaps the form for the confirmation
   * card. The request's reference is made here and sent with it.
   * ------------------------------------------------------------------ */
  function initRequestForm(cart) {
    const panel = document.querySelector('[data-request-panel]');
    const band = panel && panel.closest('[data-band]');
    if (!band) return;

    const openBtn = band.querySelector('[data-request-open]');
    const form = panel.querySelector('[data-request-form]');
    const confirmCard = panel.querySelector('[data-request-confirm]');
    if (!openBtn || !form || !confirmCard) return;

    const nameEl = form.elements.namedItem('client_name');
    const mobileEl = form.elements.namedItem('mobile');
    const typeEl = form.elements.namedItem('request_type');
    const summaryEl = form.elements.namedItem('summary');
    const closeBtn = panel.querySelector('[data-request-close]');
    const resetBtn = panel.querySelector('[data-request-reset]');
    const confirmTitle = panel.querySelector('[data-request-confirm-title]');
    if (!nameEl || !mobileEl || !typeEl || !summaryEl) return;

    // The accepted mobile format is declared on the field (pattern attribute).
    const mobilePattern = mobileEl.pattern ? new RegExp('^(?:' + mobileEl.pattern + ')$') : null;
    const isOpen = () => panel.dataset.open === 'true';
    const sender = createSender(form);

    // Links to the band open the sheet, and the hand-off scrolls to where the panel
    // says (data-request-scroll): the band itself, or "panel", the sheet, for a band
    // whose top sits well above it.
    const landing = panel.dataset.requestScroll === 'panel' ? panel : panel.hasAttribute('data-request-scroll') ? band : null;

    function setOpen(open) {
      panel.dataset.open = String(open);
      openBtn.setAttribute('aria-expanded', String(open));
    }

    function showForm() {
      confirmCard.hidden = true;
      form.hidden = false;
    }

    function setInvalid(field, invalid) {
      if (invalid) field.setAttribute('aria-invalid', 'true');
      else field.removeAttribute('aria-invalid');
      return invalid;
    }

    // Opt-in (data-request-fresh="true" on the panel): a hand-off that brings no
    // note of its own clears the note an earlier hand-off left in the summary
    // box — never text the visitor typed or edited.
    const fresh = panel.dataset.requestFresh === 'true';
    let autoNote = '';

    /* prefill: { type?: option value, note?: text for the summary box } */
    function open(prefill) {
      showForm();
      if (prefill && prefill.type && Array.from(typeEl.options).some((option) => option.value === prefill.type)) {
        typeEl.value = prefill.type;
      }
      if (prefill && prefill.note) {
        summaryEl.value = prefill.note;
        autoNote = prefill.note;
      } else if (fresh && autoNote && summaryEl.value === autoNote) {
        summaryEl.value = '';
        autoNote = '';
      }
      setOpen(true);
      sender.fetchToken();
      // Let the page finish its own scroll to the band before moving focus.
      setTimeout(() => nameEl.focus({ preventScroll: true }), 350);
    }

    const defaultType = typeEl.options.length ? typeEl.options[0].value : '';

    openBtn.addEventListener('click', () => {
      if (isOpen()) {
        setOpen(false);
        return;
      }
      open({ type: defaultType });
      // Once the sheet has grown, bring it fully on screen.
      if (landing) {
        setTimeout(() => {
          if (isOpen()) landing.scrollIntoView({ behavior: reduceMotion.matches ? 'auto' : 'smooth', block: 'nearest' });
        }, 480);
      }
    });
    if (closeBtn) {
      closeBtn.addEventListener('click', () => {
        setOpen(false);
        openBtn.focus();
      });
    }

    // Hand-off: any link to the band opens the sheet. By default the anchor does
    // the scrolling; with a landing element the sheet opens without its
    // transition first, so the page is at its final height for the scroll.
    document.addEventListener('click', (event) => {
      const link = event.target.closest('a[href]');
      if (!link || samePageTarget(link) !== band) return;
      let note = link.dataset.requestNote || '';
      if (link.dataset.requestType === 'cart' && cart) {
        note = cart.summary({
          line: link.dataset.summaryLine,
          total: link.dataset.summaryTotal,
          discount: link.dataset.summaryDiscount,
        });
      }
      if (landing) {
        event.preventDefault();
        panel.dataset.settle = 'true';
      }
      open({ type: link.dataset.requestType || defaultType, note });
      if (landing) {
        void panel.offsetHeight;
        landing.scrollIntoView({ behavior: reduceMotion.matches ? 'auto' : 'smooth', block: 'start' });
        requestAnimationFrame(() =>
          requestAnimationFrame(() => {
            delete panel.dataset.settle;
          })
        );
      }
    });

    [nameEl, mobileEl].forEach((field) => {
      field.addEventListener('input', () => setInvalid(field, false));
    });

    form.addEventListener('submit', (event) => {
      event.preventDefault();
      const name = nameEl.value.trim();
      const mobile = mobileEl.value.replace(/[\s-]/g, '');
      const badName = setInvalid(nameEl, name.length < 2);
      const badMobile = setInvalid(mobileEl, mobilePattern ? !mobilePattern.test(mobile) : mobile.length < 6);
      if (badName || badMobile) {
        (badName ? nameEl : mobileEl).focus();
        return;
      }

      const out = (key) => confirmCard.querySelector('[data-confirm="' + key + '"]');
      const set = (key, text) => {
        const el = out(key);
        if (el) el.textContent = text;
      };
      const summary = summaryEl.value.trim();
      const summaryOut = out('summary');
      const reference = 'REQ-' + Date.now().toString(36).toUpperCase().slice(-6);
      const typeLabel = typeEl.options[typeEl.selectedIndex].textContent;
      const isOrder = typeEl.value === 'cart';

      sender.send({ mobile, request_type_label: typeLabel, reference }).then((outcome) => {
        if (!outcome) return;
        if (!outcome.ok) {
          const refused = markInvalid(form, outcome.invalid);
          if (refused) refused.focus();
          return;
        }
        set('ref', reference);
        set('name', name);
        set('mobile', mobile);
        set('type', typeLabel);
        set('summary', summary || (summaryOut ? summaryOut.dataset.empty || '' : ''));

        form.hidden = true;
        confirmCard.hidden = false;
        if (confirmTitle) confirmTitle.focus({ preventScroll: true });
        // The cart was sent as this order: it starts empty again.
        if (isOrder && cart) cart.clear();
      });
    });

    if (resetBtn) {
      resetBtn.addEventListener('click', () => {
        form.reset();
        [nameEl, mobileEl].forEach((field) => setInvalid(field, false));
        showForm();
        nameEl.focus({ preventScroll: true });
      });
    }
  }

  /* ------------------------------------------------------------------ *
   * Shared: reading-line tracker.
   * Calls onChange(index) with the item the reading line is on (the middle of
   * the screen under the 4.75rem header) or, between two items, the nearer one.
   * onFrame, if given, runs after every measurement. Measures only while
   * `host` is near the screen: one passive scroll listener, one rAF.
   * ------------------------------------------------------------------ */
  function trackReadingLine(host, items, onChange, onFrame) {
    const HEADER = 76; // px
    let queued = false;
    let live = true;
    let current = -1;

    function measure() {
      queued = false;
      if (!live) return;
      const line = (window.innerHeight + HEADER) / 2;
      let best = -1;
      let bestGap = Infinity;
      items.forEach((item, index) => {
        const rect = item.getBoundingClientRect();
        if (!rect.height) return; // not rendered at this width
        const gap = line < rect.top ? rect.top - line : line > rect.bottom ? line - rect.bottom : 0;
        if (gap < bestGap) {
          bestGap = gap;
          best = index;
        }
      });
      if (best !== -1 && best !== current) {
        current = best;
        onChange(best);
      }
      if (onFrame) onFrame();
    }

    function request() {
      if (queued) return;
      queued = true;
      requestAnimationFrame(measure);
    }

    window.addEventListener('scroll', request, { passive: true });
    window.addEventListener('resize', request);
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(
        (entries) => {
          live = entries[entries.length - 1].isIntersecting;
          if (live) request();
        },
        { rootMargin: '200px 0px' }
      ).observe(host);
    }
    measure();
  }

  /* ------------------------------------------------------------------ *
   * Shared: step sequences ([data-seq] with numbered [data-seq-step] parts).
   * While its host is on screen (and not data-active="false") a sequence turns
   * its parts on in order (data-on), holds the finished frame, clears and plays
   * again. Parts that share a number turn on together. Pace and hold come from
   * data-seq-pace / data-seq-hold (ms). The look of both states is in src/css.
   * Without JS, or under reduced motion, every part shows its finished state.
   * A host asks for a re-check with the `mh:seqsync` event.
   * ------------------------------------------------------------------ */
  function initSequences() {
    const hosts = Array.from(document.querySelectorAll('[data-seq]'));
    if (!hosts.length || !('IntersectionObserver' in window)) return;

    const players = new Map();
    hosts.forEach((host) => {
      const parts = Array.from(host.querySelectorAll('[data-seq-step]'));
      const last = parts.reduce((max, part) => Math.max(max, Number(part.dataset.seqStep) || 0), 0);
      const pace = Number(host.dataset.seqPace) || 900;
      const hold = Number(host.dataset.seqHold) || 2800;
      let timer = 0;
      let shown = 0;
      let running = false;
      let inView = false;

      function show(count) {
        shown = count;
        parts.forEach((part) => {
          part.dataset.on = String((Number(part.dataset.seqStep) || 0) <= count);
        });
      }

      function next() {
        if (shown < last) {
          show(shown + 1);
          timer = setTimeout(next, shown === last ? hold : pace);
        } else {
          show(0);
          timer = setTimeout(next, 600);
        }
      }

      function sync() {
        const run = inView && host.dataset.active !== 'false' && !document.hidden && !reduceMotion.matches;
        if (reduceMotion.matches) show(last);
        if (run === running) return;
        running = run;
        clearTimeout(timer);
        if (run) {
          show(0);
          timer = setTimeout(next, 450);
        }
      }

      players.set(host, {
        sync,
        setInView(value) {
          inView = value;
          sync();
        },
      });
    });

    const observer = new IntersectionObserver(
      (entries) => entries.forEach((entry) => players.get(entry.target).setInView(entry.isIntersecting)),
      { threshold: 0.25 }
    );
    hosts.forEach((host) => observer.observe(host));

    document.addEventListener('mh:seqsync', (event) => {
      const player = players.get(event.target);
      if (player) player.sync();
    });
    document.addEventListener('visibilitychange', () => players.forEach((player) => player.sync()));
    reduceMotion.addEventListener('change', () => players.forEach((player) => player.sync()));
  }

  /*
   * Marks drawn the first time their host is seen: data-seen="false" → "true".
   * A host qualifies when it holds a stroke or a line drawing, or asks for the mark
   * itself (data-mark-seen: a ledger row whose bar grows).
   */
  function initSeenMarks() {
    if (!('IntersectionObserver' in window)) return;
    document.querySelectorAll('[data-mh-inview="once"]').forEach((host) => {
      if (!host.hasAttribute('data-mark-seen') && !host.querySelector('.mh-swoosh, .mh-draw')) return;
      host.dataset.seen = 'false';
      host.addEventListener(
        'mh:seen',
        () => {
          host.dataset.seen = 'true';
        },
        { once: true }
      );
    });
  }

  /* ------------------------------------------------------------------ *
   * Band: story — solution steps beside one pinned reel.
   * The step on the reading line becomes current: the track takes its tone
   * (data-tone), its checks draw, its icon shows in the rail chip and its reel
   * slot shows and plays. A reel slot's file is first asked for when its step,
   * or the step before it, is current (data-video-gate). The rail's progress
   * fill follows the pinned chip (--mh-story-p). Each icon is also copied into
   * its step's inline chip for the stacked layout below 1024px.
   * ------------------------------------------------------------------ */
  function initStory(track) {
    const steps = Array.from(track.querySelectorAll('[data-story-step]'));
    const figs = Array.from(track.querySelectorAll('[data-story-fig]'));
    const icons = Array.from(track.querySelectorAll('[data-story-icon]'));
    const chip = track.querySelector('.mh-story__marker .mh-story__chip');
    if (!steps.length) return;

    steps.forEach((step, index) => {
      const slot = step.querySelector('[data-story-icon-slot]');
      if (!slot || !icons[index]) return;
      const copy = icons[index].cloneNode(true);
      copy.removeAttribute('data-story-icon');
      copy.dataset.active = 'true';
      slot.appendChild(copy);
    });

    function setStep(index) {
      track.dataset.step = String(index);
      track.dataset.tone = steps[index].dataset.stepTone || 'canvas';
      steps.forEach((step, i) => {
        step.dataset.active = String(i === index);
      });
      icons.forEach((icon, i) => {
        icon.dataset.active = String(i === index);
      });
      figs.forEach((fig, i) => {
        fig.dataset.active = String(i === index);
        if (i === index || i === index + 1) fig.dataset.videoGate = 'open';
        fig.dispatchEvent(new CustomEvent('mh:videosync', { bubbles: true }));
      });
    }

    let lastProgress = '';
    function setProgress() {
      if (!chip || !desktop.matches) return;
      const box = track.getBoundingClientRect();
      const mark = chip.getBoundingClientRect();
      const progress = box.height ? clamp((mark.top + mark.height / 2 - box.top) / box.height, 0, 1) : 0;
      const value = progress.toFixed(4);
      if (value === lastProgress) return;
      lastProgress = value;
      track.style.setProperty('--mh-story-p', value);
    }

    trackReadingLine(track, steps, setStep, setProgress);
  }

  /* Band: talent — showreel card: one toggle; Escape or leaving the screen returns it to rest. */
  function initCine(card) {
    const toggle = card.querySelector('[data-cine-toggle]');
    if (!toggle) return;

    const label = toggle.querySelector('[data-cine-label]');
    function set(playing) {
      if ((card.dataset.playing === 'true') === playing) return;
      card.dataset.playing = String(playing);
      toggle.setAttribute('aria-pressed', String(playing));
      if (label) label.textContent = playing ? toggle.dataset.labelPause : toggle.dataset.labelPlay;
    }

    toggle.addEventListener('click', () => set(card.dataset.playing !== 'true'));
    card.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') set(false);
    });
    card.addEventListener('mh:inview', (event) => {
      if (!event.detail) set(false);
    });
  }

  /* ------------------------------------------------------------------ *
   * Band: range — the group on the reading line sets the
   * band's tint and accent (data-group), the category line in the pinned column
   * and the current step mark.
   * ------------------------------------------------------------------ */
  function initRange(section) {
    const groups = Array.from(section.querySelectorAll('[data-range-group]'));
    const label = section.querySelector('[data-range-cat]');
    const marks = Array.from(section.querySelectorAll('.mh-range__step'));
    if (!groups.length) return;

    if (label) label.dataset.mhText = label.textContent.trim();
    trackReadingLine(section, groups, (index) => {
      section.dataset.group = String(index);
      if (label) swapText(label, groups[index].dataset.rangeCat);
      marks.forEach((mark, i) => {
        if (i === index) mark.setAttribute('aria-current', 'true');
        else mark.removeAttribute('aria-current');
      });
    });
  }

  /* ------------------------------------------------------------------ *
   * Band: workflow — the chapter on the reading line is lit.
   * From 1024px up every scene lives in the pinned panel and only the lit
   * chapter's scene shows and plays; below that each scene is moved into its own
   * chapter and plays while it is on screen (data-layout on the band).
   * ------------------------------------------------------------------ */
  function initFlow(section) {
    const chapters = Array.from(section.querySelectorAll('[data-flow-chapter]'));
    const scenes = Array.from(section.querySelectorAll('[data-flow-scene]'));
    const stage = section.querySelector('[data-flow-stage]');
    if (!stage || !chapters.length || scenes.length !== chapters.length) return;

    let current = 0;
    function apply() {
      const pinned = desktop.matches;
      chapters.forEach((chapter, i) => {
        chapter.dataset.active = String(i === current);
      });
      scenes.forEach((scene, i) => {
        scene.dataset.active = String(!pinned || i === current);
        scene.dispatchEvent(new CustomEvent('mh:seqsync', { bubbles: true }));
      });
    }

    function place() {
      const pinned = desktop.matches;
      scenes.forEach((scene, i) => {
        const home = pinned ? stage : chapters[i].querySelector('[data-flow-slot]');
        if (home && scene.parentNode !== home) home.appendChild(scene);
      });
      section.dataset.layout = pinned ? 'stage' : 'inline';
      apply();
    }

    place();
    desktop.addEventListener('change', place);
    trackReadingLine(section, chapters, (index) => {
      current = index;
      apply();
    });
  }

  /* Run `fn` once a fine pointer has rested on `el` for `delay` ms. */
  function hoverIntent(el, delay, fn) {
    let timer;
    el.addEventListener('pointerenter', (event) => {
      if (event.pointerType === 'touch' || !finePointer.matches) return;
      clearTimeout(timer);
      timer = setTimeout(fn, delay);
    });
    el.addEventListener('pointerleave', () => clearTimeout(timer));
  }

  /* ------------------------------------------------------------------ *
   * Band: panels — one open panel at a time, per `.mh-acc` row.
   * Opens on click / keyboard everywhere, and on hover-intent in the desktop row.
   * ------------------------------------------------------------------ */
  function initSolutionPanels() {
    document.querySelectorAll('.mh-acc').forEach((accordion) => {
      const panels = Array.from(accordion.querySelectorAll('.mh-panel'));

      function open(target) {
        if (target.dataset.open === 'true') return;
        panels.forEach((panel) => {
          const isOpen = panel === target;
          panel.dataset.open = String(isOpen);
          const trigger = panel.querySelector('.accordion-trigger');
          if (trigger) trigger.setAttribute('aria-expanded', String(isOpen));
        });
      }

      // Opt-in calm rest (data-calm-rest="true" on the row): no panel has to be
      // open. On desktop the row rests with all four closed and equal, and goes
      // back to that when the pointer leaves it or keyboard focus moves out.
      const calm = accordion.dataset.calmRest === 'true';

      function closeAll() {
        panels.forEach((panel) => {
          panel.dataset.open = 'false';
          const trigger = panel.querySelector('.accordion-trigger');
          if (trigger) trigger.setAttribute('aria-expanded', 'false');
        });
      }

      // One listener for the row. Links inside a panel keep their own behaviour.
      accordion.addEventListener('click', (event) => {
        const panel = event.target.closest('.mh-panel');
        if (!panel || !accordion.contains(panel) || event.target.closest('a')) return;
        // Stacked calm row: a second tap on the open panel folds it again.
        if (calm && !desktop.matches && panel.dataset.open === 'true') {
          closeAll();
          return;
        }
        open(panel);
      });

      const keyboardInside = () => Boolean(accordion.querySelector(':focus-visible'));

      panels.forEach((panel) => {
        hoverIntent(panel, 80, () => {
          // In a calm row the panel holding keyboard focus stays open: a pointer
          // resting over the row must not pull the row away from it.
          if (desktop.matches && !(calm && keyboardInside())) open(panel);
        });
      });

      if (calm) {
        panels.forEach((panel) => {
          panel.addEventListener('focusin', () => {
            if (desktop.matches && keyboardInside()) open(panel);
          });
        });
        accordion.addEventListener('pointerleave', (event) => {
          if (event.pointerType === 'touch' || !desktop.matches || keyboardInside()) return;
          closeAll();
        });
        accordion.addEventListener('focusout', (event) => {
          if (!desktop.matches || accordion.contains(event.relatedTarget)) return;
          if (finePointer.matches && accordion.matches(':hover')) return;
          closeAll();
        });
      }

      // Hand-off: a link to this band with data-open-panel="<n>" opens that panel on its way here.
      const band = accordion.closest('[data-band]');
      document.addEventListener('click', (event) => {
        const link = event.target.closest('a[data-open-panel]');
        if (!link || !band || samePageTarget(link) !== band) return;
        const target = panels.find((panel) => panel.dataset.panel === link.dataset.openPanel);
        if (!target) return;
        if (desktop.matches) {
          // Row layout: nothing moves vertically, so the link's own anchor scrolls.
          open(target);
          return;
        }
        // Stacked layout: opening a panel shifts the ones below it. Switch without
        // the transition (data-settle), so the layout is final, then scroll to the
        // opened panel itself instead of the top of the band.
        event.preventDefault();
        accordion.dataset.settle = 'true';
        open(target);
        void accordion.offsetHeight;
        target.scrollIntoView({ behavior: reduceMotion.matches ? 'auto' : 'smooth', block: 'start' });
        requestAnimationFrame(() =>
          requestAnimationFrame(() => {
            delete accordion.dataset.settle;
          })
        );
      });
    });
  }

  /* ------------------------------------------------------------------ *
   * Band: hero_menu — numbered need menu.
   * The row last hovered, focused or tapped becomes the current row
   * (data-current — the CSS keeps it lit while the menu is idle) and its
   * turnaround / deliverable (data-* on the row) fill the live hint strip.
   * ------------------------------------------------------------------ */
  function initNeedMenu(band) {
    const rows = Array.from(band.querySelectorAll('.mh-need-row'));
    if (!rows.length) return;
    const turnaroundEl = band.querySelector('[data-need-turnaround]');
    const outcomeEl = band.querySelector('[data-need-outcome]');

    function setCurrent(row) {
      if (row.dataset.current === 'true') return;
      rows.forEach((other) => {
        other.dataset.current = String(other === row);
      });
      if (turnaroundEl && row.dataset.turnaround) swapText(turnaroundEl, row.dataset.turnaround);
      if (outcomeEl && row.dataset.outcome) swapText(outcomeEl, row.dataset.outcome);
    }

    rows.forEach((row) => {
      hoverIntent(row, 70, () => setCurrent(row));
      row.addEventListener('focus', () => setCurrent(row));
      // Covers taps on touch screens; the row's own link then does the hand-off.
      row.addEventListener('click', () => setCurrent(row));
    });
  }

  /* ------------------------------------------------------------------ *
   * Band: dispatch — live dispatch engine.
   * Flow: client input → licensed hub → outputs (right → centre → left in RTL).
   * Desktop: wires are drawn in the <svg> between the real card positions and
   * packets fly along them. Below 1024px two vertical connectors carry the wave.
   * ------------------------------------------------------------------ */
  function initDistribution(section) {
    const board = section.querySelector('[data-dispatch-board]');
    const hub = section.querySelector('[data-dispatch-hub]');
    if (!board || !hub) return;

    const inputs = Array.from(board.querySelectorAll('.dispatch-input'));
    const outputs = Array.from(board.querySelectorAll('.dispatch-output'));
    if (!inputs.length || !outputs.length) return;

    const stage = section.querySelector('[data-dispatch-stage]');
    const svg = board.querySelector('.mh-dist__svg');
    const packets = Array.from(board.querySelectorAll('.mh-dist__packets .mh-packet'));
    const connectors = Array.from(board.querySelectorAll('.mh-vlink'));
    const hubRing = hub.querySelector('.mh-hub__ring');
    const hubBird = hub.querySelector('.mh-hub__bird');
    const wireIn = (input) => svg && svg.querySelector('[data-wire-in="' + input.dataset.payload + '"]');
    const wireOut = (output) => svg && svg.querySelector('[data-wire-out="' + output.dataset.output + '"]');
    const targetsOf = (input) => {
      const ids = (input.dataset.outputs || '').split(/\s+/);
      return outputs.filter((output) => ids.includes(output.dataset.output));
    };
    const activeInput = () => inputs.find((input) => input.getAttribute('aria-pressed') === 'true') || inputs[0];

    const CYCLE_MS = 3400;
    let wave = 0; // bumping it cancels packets still in flight
    let inView = false;
    let pointerInside = false;
    let focusInside = false;
    let cycleTimer = 0;

    /* Draw every wire between the facing edges of the real boxes (px, relative to the board). */
    function layout() {
      if (!svg || !desktop.matches) return;
      const box = board.getBoundingClientRect();
      if (!box.width || !box.height) return;
      svg.setAttribute('viewBox', '0 0 ' + box.width.toFixed(1) + ' ' + box.height.toFixed(1));

      const hubBox = hub.getBoundingClientRect();
      const hubY = hubBox.top + hubBox.height / 2 - box.top;
      const curve = (x1, y1, x2, y2) => {
        const mid = ((x1 + x2) / 2).toFixed(1);
        return (
          'M' + x1.toFixed(1) + ' ' + y1.toFixed(1) +
          'C' + mid + ' ' + y1.toFixed(1) + ' ' + mid + ' ' + y2.toFixed(1) + ' ' + x2.toFixed(1) + ' ' + y2.toFixed(1)
        );
      };
      // Wires fan in / out over a short stretch of the hub's edge.
      const fan = (index, count, gap) => (index - (count - 1) / 2) * gap;

      inputs.forEach((input, index) => {
        const wire = wireIn(input);
        if (!wire) return;
        const rect = input.getBoundingClientRect();
        const inputIsRight = rect.left >= hubBox.right;
        const x1 = (inputIsRight ? rect.left : rect.right) - box.left;
        const x2 = (inputIsRight ? hubBox.right : hubBox.left) - box.left;
        wire.setAttribute('d', curve(x1, rect.top + rect.height / 2 - box.top, x2, hubY + fan(index, inputs.length, 16)));
      });
      outputs.forEach((output, index) => {
        const wire = wireOut(output);
        if (!wire) return;
        const rect = output.getBoundingClientRect();
        const outputIsLeft = rect.right <= hubBox.left;
        const x1 = (outputIsLeft ? hubBox.left : hubBox.right) - box.left;
        const x2 = (outputIsLeft ? rect.right : rect.left) - box.left;
        wire.setAttribute('d', curve(x1, hubY + fan(index, outputs.length, 14), x2, rect.top + rect.height / 2 - box.top));
      });
    }

    /* Move one packet along one wire. Resolves on arrival (or when a newer wave starts). */
    function fly(packet, wire, duration, token, delay) {
      return new Promise((resolve) => {
        if (!packet || !wire || !wire.getAttribute('d')) {
          resolve();
          return;
        }
        const length = wire.getTotalLength();
        const startAt = performance.now() + (delay || 0);

        function frame(now) {
          if (token !== wave) {
            packet.style.opacity = '0';
            resolve();
            return;
          }
          const t = clamp((now - startAt) / duration, 0, 1);
          if (now >= startAt) {
            const eased = t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2;
            const point = wire.getPointAtLength(length * eased);
            packet.style.transform = 'translate3d(' + point.x.toFixed(1) + 'px, ' + point.y.toFixed(1) + 'px, 0)';
            packet.style.opacity = String(Math.min(1, t * 8, (1 - t) * 8));
          }
          if (t < 1) {
            requestAnimationFrame(frame);
          } else {
            packet.style.opacity = '0';
            resolve();
          }
        }
        requestAnimationFrame(frame);
      });
    }

    /* Mobile: one dot drops down a vertical connector. */
    function drop(connector) {
      const dot = connector && connector.querySelector('.mh-packet');
      if (!dot || typeof dot.animate !== 'function') return Promise.resolve();
      const DROP_MS = 480;
      const distance = connector.clientHeight;
      dot.animate(
        [
          { opacity: 0, transform: 'translate3d(0, 0, 0)' },
          { opacity: 1, offset: 0.15 },
          { opacity: 1, offset: 0.85 },
          { opacity: 0, transform: 'translate3d(0, ' + distance + 'px, 0)' },
        ],
        { duration: DROP_MS, easing: 'ease-in-out' }
      );
      // Timed by the clock, not by animation events, so a throttled tab cannot stall the wave.
      return new Promise((resolve) => setTimeout(resolve, DROP_MS));
    }

    function pulseHub() {
      if (hubRing && hubRing.animate) {
        hubRing.animate(
          [
            { opacity: 0.75, transform: 'scale(1)' },
            { opacity: 0, transform: 'scale(1.1, 1.16)' },
          ],
          { duration: 680, easing: 'ease-out' }
        );
      }
      if (hubBird && hubBird.animate) {
        hubBird.animate(
          [
            { transform: 'scale(1)', filter: 'brightness(1)' },
            { transform: 'scale(1.6) rotate(-8deg)', filter: 'brightness(1.35)' },
            { transform: 'scale(1)', filter: 'brightness(1)' },
          ],
          { duration: 560, easing: 'cubic-bezier(0.34, 1.56, 0.64, 1)' }
        );
      }
    }

    function arrive(output) {
      output.dataset.lit = 'true';
      const ring = output.querySelector('.mh-arrival');
      if (ring && ring.animate) {
        ring.animate(
          [
            { opacity: 0.85, transform: 'scale(1)' },
            { opacity: 0, transform: 'scale(1.04, 1.22)' },
          ],
          { duration: 620, easing: 'ease-out' }
        );
      }
    }

    /* One dispatch: input → hub pulse → fan out → destination cards light up in order. */
    function dispatch(input) {
      const token = (wave += 1);
      const targets = targetsOf(input);

      if (reduceMotion.matches) {
        outputs.forEach((output) => {
          output.dataset.lit = String(targets.includes(output));
        });
        return;
      }
      outputs.forEach((output) => {
        output.dataset.lit = 'false';
      });

      if (desktop.matches && svg) {
        fly(packets[0], wireIn(input), 620, token).then(() => {
          if (token !== wave) return;
          pulseHub();
          targets.forEach((output, index) => {
            fly(packets[1 + index], wireOut(output), 700, token, index * 110).then(() => {
              if (token === wave) arrive(output);
            });
          });
        });
      } else {
        drop(connectors[0])
          .then(() => {
            if (token !== wave) return null;
            pulseHub();
            return drop(connectors[1]);
          })
          .then(() => {
            targets.forEach((output, index) => {
              setTimeout(() => {
                if (token === wave) arrive(output);
              }, index * 130);
            });
          });
      }
    }

    /* Wire highlights follow the pressed input and its target outputs. */
    function markWires(input) {
      const targets = targetsOf(input);
      inputs.forEach((other) => {
        const wire = wireIn(other);
        if (wire) wire.dataset.on = String(other === input);
      });
      outputs.forEach((output) => {
        const wire = wireOut(output);
        if (wire) wire.dataset.on = String(targets.includes(output));
      });
    }

    function select(input) {
      inputs.forEach((other) => other.setAttribute('aria-pressed', String(other === input)));
      markWires(input);
      if (stage && input.dataset.stage) swapText(stage, input.dataset.stage);
      dispatch(input);
    }

    /* Gentle idle cycle: only while on screen, visible, and nobody is interacting. */
    function schedule() {
      clearTimeout(cycleTimer);
      if (!inView || pointerInside || focusInside || document.hidden || reduceMotion.matches) return;
      cycleTimer = setTimeout(() => {
        select(inputs[(inputs.indexOf(activeInput()) + 1) % inputs.length]);
        schedule();
      }, CYCLE_MS);
    }

    inputs.forEach((input) => {
      input.addEventListener('click', () => {
        select(input);
        schedule();
      });
      hoverIntent(input, 80, () => {
        if (input.getAttribute('aria-pressed') !== 'true') select(input);
      });
    });

    board.addEventListener('pointerenter', () => {
      pointerInside = true;
      schedule();
    });
    board.addEventListener('pointerleave', () => {
      pointerInside = false;
      schedule();
    });
    // Keyboard focus inside the diagram pauses the cycle; a mouse click that merely
    // leaves focus on a button does not. Focus state settles after the event.
    const syncFocus = () =>
      setTimeout(() => {
        focusInside = Boolean(board.querySelector(':focus-visible'));
        schedule();
      }, 0);
    board.addEventListener('focusin', syncFocus);
    board.addEventListener('focusout', syncFocus);
    document.addEventListener('visibilitychange', schedule);

    section.addEventListener('mh:inview', (event) => {
      const entered = event.detail && !inView;
      inView = event.detail;
      if (entered) {
        layout();
        select(activeInput());
      } else if (!inView) {
        wave += 1; // drop packets still in flight
      }
      schedule();
    });

    let layoutFrame = 0;
    const relayout = () => {
      cancelAnimationFrame(layoutFrame);
      layoutFrame = requestAnimationFrame(layout);
    };
    if ('ResizeObserver' in window) new ResizeObserver(relayout).observe(board);
    desktop.addEventListener('change', relayout);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(relayout);

    // Wires and highlights for the input that is pressed on load (no wave yet).
    if (stage) stage.dataset.mhText = stage.textContent;
    layout();
    markWires(activeInput());
  }

  /* ------------------------------------------------------------------ *
   * Band: blueprint — order blueprint (input → licensed medallion → destinations).
   * Desktop: every wire is drawn between the facing edges of the real boxes
   * (px, relative to the board) and redrawn when the board resizes. Destinations
   * in the column next to the medallion get a direct curve; the ones behind
   * them are reached through the gutter between the two rows, so no wire runs
   * under a card. Hover / focus on a node lights its route and steps the
   * medallion ring one bird. Below 1024px the CSS connectors take over.
   * ------------------------------------------------------------------ */
  function initBlueprint(band) {
    const board = band.querySelector('[data-bp-board]');
    const hub = band.querySelector('[data-bp-hub]');
    if (!board || !hub) return;

    const svg = board.querySelector('.mh-bp__svg');
    const ring = hub.querySelector('.mh-bp__ring');
    const nodes = Array.from(board.querySelectorAll('[data-bp-node]'));
    const input = nodes.find((node) => node.dataset.bpNode === 'in');
    const outputs = nodes.filter((node) => node !== input);
    const wireOf = (node) => svg && node && svg.querySelector('[data-bp-wire="' + node.dataset.bpNode + '"]');
    const n = (value) => value.toFixed(1);

    function layout() {
      if (!svg || !desktop.matches) return;
      const box = board.getBoundingClientRect();
      if (!box.width || !box.height) return;
      svg.setAttribute('viewBox', '0 0 ' + n(box.width) + ' ' + n(box.height));

      const rel = (el) => {
        const r = el.getBoundingClientRect();
        return {
          left: r.left - box.left,
          right: r.right - box.left,
          top: r.top - box.top,
          bottom: r.bottom - box.top,
          midX: r.left + r.width / 2 - box.left,
          midY: r.top + r.height / 2 - box.top,
        };
      };
      const h = rel(hub);
      const radius = (h.right - h.left) / 2;
      // A hub with square corners (the sharp pages) is a rectangle, not a medallion:
      // wires meet its vertical edges, and may leave it within its own half-height.
      const sharp = parseFloat(getComputedStyle(hub).borderTopLeftRadius) === 0;
      const reach = sharp ? (h.bottom - h.top) / 2 : radius;
      // Point on the hub's rim: side +1 = right, −1 = left; dy from its centre.
      const rim = sharp
        ? (side, dy) => [side > 0 ? h.right : h.left, h.midY + dy]
        : (side, dy) => [h.midX + side * Math.sqrt(Math.max(0, radius * radius - dy * dy)), h.midY + dy];
      const curve = (x1, y1, x2, y2) => {
        const mid = (x1 + x2) / 2;
        return 'M' + n(x1) + ' ' + n(y1) + 'C' + n(mid) + ' ' + n(y1) + ' ' + n(mid) + ' ' + n(y2) + ' ' + n(x2) + ' ' + n(y2);
      };
      const draw = (node, d) => {
        const wire = wireOf(node);
        if (wire) wire.setAttribute('d', d);
      };

      // Input → medallion (drawn towards the medallion, so the dashes march into it).
      if (input) {
        const a = rel(input);
        const side = a.midX > h.midX ? 1 : -1;
        const [hx, hy] = rim(side, 0);
        draw(input, curve(side > 0 ? a.left : a.right, a.midY, hx, hy));
      }
      if (!outputs.length) return;

      const outs = outputs.map((node) => ({ node, box: rel(node) }));
      const side = outs[0].box.midX < h.midX ? -1 : 1; // which side of the medallion they sit on
      const facing = (b) => (side < 0 ? b.right : b.left);
      const edges = outs.map((o) => facing(o.box));
      const nearest = side < 0 ? Math.max.apply(null, edges) : Math.min.apply(null, edges);
      const near = outs.filter((o) => Math.abs(facing(o.box) - nearest) < 2).sort((a, b) => a.box.midY - b.box.midY);
      const far = outs.filter((o) => !near.includes(o));
      // Gutter between the two rows (only when the near column really has two rows).
      const gutter = near.length === 2 && near[1].box.top > near[0].box.bottom ? (near[0].box.bottom + near[1].box.top) / 2 : null;

      near.forEach((o) => {
        const dy = clamp((o.box.midY - h.midY) * 0.4, -reach * 0.5, reach * 0.5);
        const [sx, sy] = rim(side, dy);
        draw(o.node, curve(sx, sy, facing(o.box), o.box.midY));
      });

      far.forEach((o) => {
        if (gutter === null) {
          const [sx, sy] = rim(side, 0);
          draw(o.node, curve(sx, sy, facing(o.box), o.box.midY));
          return;
        }
        // Two parallel lines share the gutter, 3px either side of its middle.
        const above = o.box.midY < gutter;
        const lane = gutter + (above ? -3 : 3);
        const [sx, sy] = rim(side, above ? -3 : 3);
        const endY = above ? o.box.bottom : o.box.top;
        const turn = Math.abs(endY - lane);
        draw(
          o.node,
          curve(sx, sy, nearest, lane) +
            'L' + n(o.box.midX - side * turn) + ' ' + n(lane) +
            'Q' + n(o.box.midX) + ' ' + n(lane) + ' ' + n(o.box.midX) + ' ' + n(endY)
        );
      });
    }

    /* Route of a node: its own wire, plus the inbound wire for a destination. */
    const routeOf = (node) => (node === input ? [wireOf(node)] : [wireOf(input), wireOf(node)]).filter(Boolean);
    let active = null;
    let turn = 0;

    function setActive(node) {
      if (node === active) return;
      active = node;
      if (svg) {
        const route = node ? routeOf(node) : [];
        svg.querySelectorAll('[data-bp-wire]').forEach((wire) => {
          wire.dataset.on = String(route.includes(wire));
        });
      }
      if (node && ring) {
        turn += 1;
        ring.style.setProperty('--mh-ring-turn', String(turn));
      }
    }

    nodes.forEach((node) => {
      node.addEventListener('pointerenter', (event) => {
        if (event.pointerType !== 'touch') setActive(node);
      });
      node.addEventListener('pointerleave', () => {
        if (active === node && !node.matches(':focus-visible')) setActive(null);
      });
      node.addEventListener('focus', () => setActive(node));
      node.addEventListener('blur', () => {
        if (active === node) setActive(null);
      });
    });

    layout();
    if ('ResizeObserver' in window) new ResizeObserver(layout).observe(board);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(layout);
    desktop.addEventListener('change', layout);
  }

  /* Band: proof — reach figures roll up from zero the first time their tile is seen. */
  function initCountUps() {
    if (reduceMotion.matches || !('IntersectionObserver' in window)) return;

    document.querySelectorAll('.mh-countup').forEach((el) => {
      const host = el.closest('[data-mh-inview="once"]');
      if (!host) return;
      const target = el.textContent.trim();
      const setValue = createOdometer(el);
      setValue(target.replace(/\d/g, '0'));
      host.addEventListener('mh:seen', () => setValue(target), { once: true });
    });
  }

  /* ------------------------------------------------------------------ *
   * Band: network — buying console.
   * Hover / focus / tap makes a platform row active: the ambient spotlight
   * glides behind it and takes its tint, and the pitch column names it.
   * ------------------------------------------------------------------ */
  function initNetworkRows(root) {
    // The full-width layer the moving spotlight is measured against.
    const band = root.querySelector('[data-network-console]');
    if (!band) return;
    const rows = Array.from(band.querySelectorAll('.mh-row'));
    const nameEl = band.querySelector('[data-network-spot-name]');
    const audienceEl = band.querySelector('[data-network-spot-audience]');
    if (!rows.length) return;

    const activeRow = () => rows.find((row) => row.dataset.active === 'true') || rows[0];
    const textOf = (row, selector) => {
      const el = row.querySelector(selector);
      return el ? el.textContent.trim() : '';
    };

    /* Park the spotlight behind a row (px from the band's top-left corner). */
    function aim(row) {
      const box = band.getBoundingClientRect();
      const rect = row.getBoundingClientRect();
      const shift = Number(row.dataset.spotShift) || 0.5;
      band.style.setProperty('--mh-spot-x', (rect.left - box.left + rect.width * shift).toFixed(0) + 'px');
      band.style.setProperty('--mh-spot-y', (rect.top - box.top + rect.height / 2).toFixed(0) + 'px');
      band.style.setProperty('--mh-spot-hue', (Number(row.dataset.spotHue) || 0) + 'deg');
    }

    function activate(row) {
      if (row.dataset.active === 'true') return;
      rows.forEach((other) => {
        other.dataset.active = String(other === row);
      });
      aim(row);
      if (nameEl) swapText(nameEl, textOf(row, '[data-row-name]'));
      if (audienceEl) swapText(audienceEl, textOf(row, '[data-row-audience]'));
    }

    rows.forEach((row) => {
      row.addEventListener('pointerenter', (event) => {
        if (event.pointerType !== 'touch') activate(row);
      });
      row.addEventListener('focusin', () => activate(row));
      row.addEventListener('click', () => activate(row));
    });

    if (nameEl) nameEl.dataset.mhText = nameEl.textContent;
    if (audienceEl) audienceEl.dataset.mhText = audienceEl.textContent;
    aim(activeRow());
    if ('ResizeObserver' in window) new ResizeObserver(() => aim(activeRow())).observe(band);
  }

  /* ------------------------------------------------------------------ *
   * Shared: reading lists ([data-reading-list]).
   * The item on the reading line is the current one: data-active on every
   * [data-reading-item], the same on the [data-reading-mate] in the same
   * position (a picture or a rail entry that belongs to the item), and its
   * index in --mh-read on the list (--mh-read-count holds how many there are).
   * data-reading-list="hover": the item under a mouse pointer, or holding
   * focus, becomes current as well.
   * Without JS no item is marked and the CSS shows every item in full.
   * ------------------------------------------------------------------ */
  function initReadingLists() {
    document.querySelectorAll('[data-reading-list]').forEach((host) => {
      const items = Array.from(host.querySelectorAll('[data-reading-item]'));
      const mates = Array.from(host.querySelectorAll('[data-reading-mate]'));
      if (!items.length) return;

      function apply(index) {
        items.forEach((item, i) => {
          item.dataset.active = String(i === index);
        });
        mates.forEach((mate, i) => {
          mate.dataset.active = String(i === index);
        });
        host.style.setProperty('--mh-read', String(index));
      }

      host.style.setProperty('--mh-read-count', String(items.length));
      if (host.dataset.readingList === 'hover') {
        items.forEach((item, index) => {
          item.addEventListener('pointerenter', (event) => {
            if (event.pointerType === 'mouse') apply(index);
          });
          item.addEventListener('focusin', () => apply(index));
        });
      }
      trackReadingLine(host, items, apply);
    });
  }

  /* ------------------------------------------------------------------ *
   * Band: form — the contact form. Submitting posts it to its receiving form
   * (createSender). Once that has kept it and sent the notification, the
   * button's wording is swapped for its data-sent-label and the button is
   * marked data-state="sent" until the form is touched again, and the form is
   * emptied. A field the receiving form refuses is marked aria-invalid. The
   * names of the chosen files are written into [data-file-names].
   * ------------------------------------------------------------------ */
  function initContactForm(band) {
    const form = band.querySelector('form[data-contact-form]');
    if (!form) return;

    const sender = createSender(form);
    const button = form.querySelector('[type="submit"]');
    const label = button && button.querySelector('[data-sent-label]');
    const idleLabel = label ? label.textContent : '';
    const fileInput = form.querySelector('input[type="file"]');
    const fileNames = form.querySelector('[data-file-names]');

    const showFiles = () => {
      if (!fileInput || !fileNames) return;
      const names = Array.from(fileInput.files || []).map((file) => file.name);
      fileNames.textContent = names.join(' · ');
      fileNames.hidden = !names.length;
    };
    if (fileInput) fileInput.addEventListener('change', showFiles);

    form.addEventListener('input', (event) => {
      if (event.target && event.target.removeAttribute) event.target.removeAttribute('aria-invalid');
      if (button && button.dataset.state === 'sent') {
        delete button.dataset.state;
        if (label) label.textContent = idleLabel;
      }
    });

    form.addEventListener('submit', (event) => {
      event.preventDefault();
      sender.send().then((outcome) => {
        if (!outcome) return;
        if (!outcome.ok) {
          const refused = markInvalid(form, outcome.invalid);
          if (refused) refused.focus();
          return;
        }
        form.reset();
        showFiles();
        if (label) label.textContent = label.dataset.sentLabel;
        if (button) button.dataset.state = 'sent';
      });
    });
  }

  /* ------------------------------------------------------------------ *
   * Band: checkout — the shop's checkout (form[data-checkout-form]).
   * The order beside the form mirrors the cart and follows it; "edit" opens
   * the header's cart sheet. Submitting checks the form here, then posts it
   * to the shop's checkout (data-send), which checks it again, creates the
   * order and answers with where to go: the order-received view, or the
   * page of a payment method that takes the payment somewhere else. What the
   * shop refuses is written into the [data-form-status] line and its fields
   * are marked. An empty cart shows [data-checkout-empty] in the form's place.
   *
   * Both of the band's forms (this one and the pay-for-order form,
   * form[data-pay-form], which is sent the plain way) share two things:
   * - Payment rows ([data-method]). A row marked data-wallet="apple-pay" is
   *   printed hidden and shown only on a device that has Apple Pay; the choice
   *   always rests on a row that is on show.
   * - A status line that already holds an error when the page opens (a payment
   *   that failed elsewhere) is brought into view at once.
   * ------------------------------------------------------------------ */
  function initPaymentRows(band) {
    const rows = Array.from(band.querySelectorAll('.mh-pay[data-method]'));
    if (rows.length) {
      let wallet = false;
      try {
        wallet = Boolean(window.ApplePaySession && window.ApplePaySession.canMakePayments());
      } catch (error) {
        wallet = false;
      }
      rows.forEach((row) => {
        if (row.dataset.wallet === 'apple-pay') row.hidden = !wallet;
      });
      const shown = rows.filter((row) => !row.hidden);
      const chosen = shown.find((row) => row.querySelector('input').checked);
      rows.forEach((row) => {
        if (row.hidden) row.querySelector('input').checked = false;
      });
      if (!chosen && shown.length) shown[0].querySelector('input').checked = true;
    }

    const statusEl = band.querySelector('[data-form-status][data-state="error"]');
    if (statusEl) {
      // Straight there, without a glide: the buyer has just come back and must not miss it.
      setTimeout(() => statusEl.scrollIntoView({ behavior: 'instant', block: 'center' }), 400);
    }

    // The pay-for-order form: the terms box is checked here first, then the shop takes the form as it is.
    const payForm = band.querySelector('form[data-pay-form]');
    if (payForm) {
      const terms = payForm.elements.namedItem('terms');
      if (terms) terms.addEventListener('change', () => terms.removeAttribute('aria-invalid'));
      payForm.addEventListener('submit', (event) => {
        if (terms && !terms.checked) {
          event.preventDefault();
          terms.setAttribute('aria-invalid', 'true');
          terms.focus();
          return;
        }
        const button = payForm.querySelector('[type="submit"]');
        if (button) button.setAttribute('aria-busy', 'true');
      });
    }
  }

  function initCheckout(band, cart) {
    const form = band.querySelector('form[data-checkout-form]');
    if (!form || !cart) return;

    const empty = band.querySelector('[data-checkout-empty]');
    const list = form.querySelector('[data-checkout-lines]');
    const template = form.querySelector('template[data-checkout-line]');
    const subtotalEl = form.querySelector('[data-checkout-subtotal]');
    const discountRow = form.querySelector('[data-checkout-discount-row]');
    const discountEl = form.querySelector('[data-checkout-discount]');
    const discountLabel = form.querySelector('[data-checkout-discount-label]');
    const totalEl = form.querySelector('[data-checkout-total]');
    const payEl = form.querySelector('[data-checkout-pay-total]');
    const statusEl = form.querySelector('[data-form-status]');
    const button = form.querySelector('[type="submit"]');
    if (!list || !template || !totalEl) return;

    const idleStatus = statusEl ? (statusEl.dataset.idle !== undefined ? statusEl.dataset.idle : statusEl.textContent) : '';
    const setTotal = createOdometer(totalEl);
    let placed = false;
    let busy = false;

    cart.onChange((sum) => {
      // Until the shop's cart has answered, the page keeps what it was printed with.
      if (placed || !sum.settled) return;
      const filled = sum.qty > 0;
      band.dataset.state = filled ? 'filled' : 'empty';
      form.hidden = !filled;
      if (empty) empty.hidden = filled;
      list.textContent = '';
      cart.lines().forEach((line) => {
        const item = template.content.firstElementChild.cloneNode(true);
        item.querySelector('[data-line-name]').textContent = line.name;
        item.querySelector('[data-line-unit]').textContent = formatSar(line.unit);
        item.querySelector('[data-line-qty]').textContent = String(line.qty);
        item.querySelector('[data-line-total]').textContent = formatSar(line.unit * line.qty);
        list.append(item);
      });
      if (subtotalEl) subtotalEl.textContent = formatSar(sum.subtotal);
      if (discountRow) discountRow.hidden = sum.discount === 0;
      if (discountEl) discountEl.textContent = formatSar(sum.discount);
      if (discountLabel && sum.discount) discountLabel.textContent = sum.label || discountLabel.dataset.label || '';
      if (payEl) payEl.textContent = formatSar(sum.total);
      setTotal(formatSar(sum.total));
    });

    // "Edit the order": the header's cart sheet is where lines are changed.
    const edit = form.querySelector('[data-checkout-edit]');
    const cartBtn = document.getElementById('cart-btn');
    if (edit && cartBtn) {
      edit.addEventListener('click', () => {
        if (cartBtn.getAttribute('aria-expanded') !== 'true') cartBtn.click();
      });
    }

    const field = (name) => form.elements.namedItem(name);
    const mobileEl = field('billing_phone');
    const mobilePattern = mobileEl && mobileEl.pattern ? new RegExp('^(?:' + mobileEl.pattern + ')$') : null;
    const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const setInvalid = (el, invalid) => {
      if (invalid) el.setAttribute('aria-invalid', 'true');
      else el.removeAttribute('aria-invalid');
      return invalid;
    };
    const checks = [
      ['billing_first_name', (el) => el.value.trim().length < 2],
      ['billing_phone', (el) => (mobilePattern ? !mobilePattern.test(el.value.replace(/[\s-]/g, '')) : el.value.trim().length < 6)],
      ['billing_email', (el) => !EMAIL.test(el.value.trim())],
      ['terms', (el) => !el.checked],
    ];
    checks.forEach(([name, bad]) => {
      const el = field(name);
      if (!el) return;
      // A field marked wrong clears as soon as it is put right.
      el.addEventListener(el.type === 'checkbox' ? 'change' : 'input', () => {
        if (el.getAttribute('aria-invalid') === 'true' && !bad(el)) el.removeAttribute('aria-invalid');
      });
    });

    function setStatus(text, isError) {
      if (!statusEl) return;
      statusEl.textContent = text;
      if (isError) statusEl.dataset.state = 'error';
      else delete statusEl.dataset.state;
    }

    function setBusy(state) {
      busy = state;
      if (!button) return;
      if (state) button.setAttribute('aria-busy', 'true');
      else button.removeAttribute('aria-busy');
    }

    /* What the shop refused: its messages as plain text, and the fields they name. */
    function refused(result) {
      const doc = new DOMParser().parseFromString((result && result.messages) || '', 'text/html');
      const items = Array.from(doc.querySelectorAll('li'));
      let first = null;
      items.forEach((item) => {
        const el = item.dataset.id ? field(item.dataset.id) : null;
        if (el && el.setAttribute) {
          setInvalid(el, true);
          if (!first) first = el;
        }
      });
      const text = (items.length ? items : [doc.body])
        .map((item) => item.textContent.replace(/\s+/g, ' ').trim())
        .filter(Boolean)
        .join(' ');
      setStatus(text || form.dataset.errorSend || '', true);
      if (first) first.focus();
    }

    form.addEventListener('submit', (event) => {
      event.preventDefault();
      if (busy) return;
      let first = null;
      checks.forEach(([name, bad]) => {
        const el = field(name);
        if (el && setInvalid(el, bad(el)) && !first) first = el;
      });
      if (first) {
        first.focus();
        return;
      }
      if (!cart.totals().qty) return;

      const data = new FormData(form);
      if (mobileEl) data.set('billing_phone', mobileEl.value.replace(/[\s-]/g, ''));
      setBusy(true);
      setStatus(idleStatus, false);
      fetch(form.dataset.send, { method: 'POST', body: data, credentials: 'same-origin', headers: { Accept: 'application/json' } })
        .then((response) => response.json())
        .then((result) => {
          if (result && result.result === 'success' && result.redirect) {
            placed = true;
            // Straight to the order-received view: the shop has emptied its cart, and the browser's
            // copy follows. Anywhere else is a payment still to be made: the cart stays as it is.
            if (form.dataset.received && result.redirect.indexOf(form.dataset.received) === 0) cart.clear();
            window.location.href = result.redirect;
            return;
          }
          if (result && result.reload) {
            window.location.reload();
            return;
          }
          refused(result);
          setBusy(false);
        })
        .catch(() => {
          setStatus(form.dataset.errorSend || '', true);
          setBusy(false);
        });
    });
  }

  function init() {
    initInView();
    initScrollState();
    initScrollSpy();
    initBrandRing();
    initDrawer();
    const cart = initCart();
    initPackageCards(cart);
    initOrderBar(cart);
    initRails();
    initMediaViewer();
    bandsOf('shelves').forEach(initGroupBar);
    bandsOf('checkout').forEach((band) => {
      initPaymentRows(band);
      initCheckout(band, cart);
    });
    initPackageSpotlight();
    initSolutionPanels();
    initCountUps();
    bandsOf('hero_menu').forEach(initNeedMenu);
    bandsOf('dispatch').forEach(initDistribution);
    bandsOf('blueprint').forEach(initBlueprint);
    bandsOf('network').forEach(initNetworkRows);
    initRequestForm(cart);
    initSeenMarks();
    initSequences();
    initReadingLists();
    bandsOf('form').forEach(initContactForm);
    bandsOf('story').forEach(initStory);
    document.querySelectorAll('.mh-cine').forEach(initCine);
    bandsOf('range').forEach(initRange);
    bandsOf('workflow').forEach(initFlow);
    initVideos();
  }

  // `defer` already waits for the parsed document; the guard covers the case
  // where the script is ever loaded another way.
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init, { once: true });
  } else {
    init();
  }
})();
