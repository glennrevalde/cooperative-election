/* Kiosk mode. Selections live only in this page's memory until the server confirms the vote. */
(function () {
  'use strict';

  function el(tag, attrs, children) {
    var n = document.createElement(tag);
    Object.keys(attrs || {}).forEach(function (k) {
      if (k === 'text') { n.textContent = attrs[k]; }
      else if (k === 'cls') { n.className = attrs[k]; }
      else { n.setAttribute(k, attrs[k]); }
    });
    (children || []).forEach(function (c) { if (c) { n.appendChild(c); } });
    return n;
  }
  function fmt(s, vars) {
    return String(s).replace(/\{(\w+)\}/g, function (m, k) { return vars && vars[k] !== undefined ? vars[k] : m; });
  }
  function post(url, body, csrf) {
    return fetch(url, {
      method: 'POST', credentials: 'same-origin', cache: 'no-store',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': csrf },
      body: JSON.stringify(body || {})
    }).then(function (r) { return r.json(); });
  }

  /* ---------- welcome and pass screens ---------- */
  function initSimpleScreens() {
    var root = document.querySelector('[data-kiosk-idle]');
    if (!root) { return; }
    var pad = document.querySelector('.k-keypad');
    if (pad) {
      var input = document.getElementById(pad.getAttribute('data-target'));
      pad.addEventListener('click', function (ev) {
        var b = ev.target.closest('[data-key]');
        if (!b) { return; }
        var k = b.getAttribute('data-key');
        input.value = k === 'BACK' ? input.value.slice(0, -1) : (input.value + k).slice(0, 12);
        input.focus();
      });
    }
    var hb = root.getAttribute('data-heartbeat');
    var csrf = root.getAttribute('data-csrf');
    if (hb) {
      var beat = function () { post(hb, { active: false }, csrf).catch(function () {}); };
      beat();
      setInterval(beat, 30000);
    }
    var reset = parseInt(root.getAttribute('data-reset') || '0', 10);
    var idleBack = reset || (pad ? 120 : 0);
    if (idleBack) {
      var last = Date.now();
      ['pointerdown', 'keydown'].forEach(function (ev) { document.addEventListener(ev, function () { last = Date.now(); }); });
      setInterval(function () {
        if (Date.now() - last > idleBack * 1000) { window.location.href = document.querySelector('.brand') ? document.querySelector('.brand').href : '.'; }
      }, 1000);
    }
  }

  /* ---------- ballot app ---------- */
  function initBallot() {
    var dataEl = document.getElementById('kdata');
    if (!dataEl) { return; }
    var D = JSON.parse(dataEl.textContent);
    var T = D.t;
    var app = document.getElementById('kapp');
    var view = document.getElementById('kview');
    var overlay = document.getElementById('k-overlay');
    var overlayBox = document.getElementById('k-overlay-box');
    var blur = document.getElementById('k-blur');
    var csrf = app.getAttribute('data-csrf');
    var sel = {};
    var idx = 0;
    var screen = 'position';
    var lastActivity = Date.now();
    var lastBeat = Date.now();
    var ended = false;
    var casting = false;
    var size = 0;

    D.positions.forEach(function (p) { sel[p.id] = []; });

    function nameOf(pid, cid) {
      var p = D.positions.filter(function (x) { return x.id === pid; })[0];
      var c = p ? p.candidates.filter(function (x) { return x.id === cid; })[0] : null;
      return c ? c.name : '';
    }

    function closeOverlay() { overlay.classList.add('hidden'); overlayBox.innerHTML = ''; }
    function openOverlay(nodes) {
      overlayBox.innerHTML = '';
      nodes.forEach(function (n) { overlayBox.appendChild(n); });
      overlay.classList.remove('hidden');
    }

    function speak(text, key) {
      if (key && D.audio[key]) { new Audio(D.audio[key]).play().catch(function () {}); return; }
      if (!('speechSynthesis' in window)) { return; }
      window.speechSynthesis.cancel();
      var u = new SpeechSynthesisUtterance(text);
      u.lang = D.lang;
      u.rate = 0.9;
      window.speechSynthesis.speak(u);
    }

    function renderPosition() {
      screen = 'position';
      var p = D.positions[idx];
      var count = sel[p.id].length;
      view.innerHTML = '';
      var head = el('div', { cls: 'k-pos-head' }, [
        el('div', { cls: 'k-step', text: T.position + ' ' + (idx + 1) + ' / ' + D.positions.length }),
        el('h1', { cls: 'k-title', text: p.name }),
        el('p', { cls: 'k-lead' }, [
          el('strong', { text: fmt(T.choose_up_to, { n: p.max }) }),
          document.createTextNode('. '),
          el('span', { cls: 'k-counter', text: fmt(T.selected_of, { x: count, n: p.max }) })
        ])
      ]);
      var msg = el('p', { cls: 'k-error hidden', role: 'alert', text: fmt(T.max_reached, { n: p.max }) });
      var grid = el('div', { cls: 'k-grid' });
      p.candidates.forEach(function (c) {
        var chosen = sel[p.id].indexOf(c.id) !== -1;
        var lines = el('ul', { cls: 'k-lines' }, c.lines.map(function (l) { return el('li', { text: l }); }));
        var card = el('div', { cls: 'k-card' + (chosen ? ' chosen' : ''), role: 'checkbox', 'aria-checked': chosen ? 'true' : 'false', tabindex: '0' }, [
          el('div', { cls: 'k-check', 'aria-hidden': 'true', text: chosen ? '\u2713' : '' }),
          el('img', { src: c.photo, alt: '' }),
          el('div', { cls: 'k-card-body' }, [
            el('div', { cls: 'k-name', text: c.name }),
            c.nick ? el('div', { cls: 'k-meta', text: '"' + c.nick + '"' }) : null,
            c.area ? el('div', { cls: 'k-meta', text: c.area }) : null,
            lines
          ])
        ]);
        var prof = el('button', { type: 'button', cls: 'kbtn kbtn-light kbtn-sm k-prof', text: T.view_profile });
        prof.addEventListener('click', function (ev) { ev.stopPropagation(); showProfile(c); });
        card.querySelector('.k-card-body').appendChild(prof);
        var toggle = function () {
          var list = sel[p.id];
          var i = list.indexOf(c.id);
          if (i !== -1) { list.splice(i, 1); }
          else if (list.length >= p.max) { msg.classList.remove('hidden'); speak(msg.textContent); return; }
          else { list.push(c.id); }
          renderPosition();
        };
        card.addEventListener('click', toggle);
        card.addEventListener('keydown', function (ev) { if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); toggle(); } });
        grid.appendChild(card);
      });
      var nav = el('div', { cls: 'k-nav' });
      if (idx > 0) {
        var back = el('button', { type: 'button', cls: 'kbtn kbtn-light kbtn-xl', text: T.back });
        back.addEventListener('click', function () { idx--; renderPosition(); });
        nav.appendChild(back);
      } else {
        nav.appendChild(el('span'));
      }
      var last = idx === D.positions.length - 1;
      var next = el('button', { type: 'button', cls: 'kbtn kbtn-xl', text: last ? T.review : T.next });
      next.addEventListener('click', function () { if (last) { goReview(); } else { idx++; renderPosition(); } });
      nav.appendChild(next);
      view.appendChild(head);
      view.appendChild(msg);
      view.appendChild(grid);
      view.appendChild(nav);
      window.scrollTo(0, 0);
    }

    function showProfile(c) {
      var pr = c.profile;
      var list = function (title, items) {
        if (!items || !items.length) { return null; }
        return el('div', {}, [el('h3', { text: title }), el('ul', {}, items.map(function (i) { return el('li', { text: i }); }))]);
      };
      var closeBtn = el('button', { type: 'button', cls: 'kbtn kbtn-xl', text: T.close });
      closeBtn.addEventListener('click', closeOverlay);
      openOverlay([
        el('div', { cls: 'k-profile' }, [
          el('img', { src: c.photo, alt: '' }),
          el('div', {}, [
            el('h2', { cls: 'k-title', text: c.name }),
            el('p', { text: T.years_member + ': ' + pr.years }),
            pr.education ? el('p', { text: T.education + ': ' + pr.education }) : null,
            pr.occupation ? el('p', { text: T.occupation + ': ' + pr.occupation }) : null,
            list(T.positions_held, pr.held),
            list(T.trainings, pr.trainings),
            list(T.other_quals, pr.others),
            pr.statement ? el('div', {}, [el('h3', { text: T.statement }), el('p', { text: pr.statement })]) : null
          ])
        ]),
        el('div', { cls: 'k-actions' }, [closeBtn])
      ]);
    }

    function goReview() {
      post(D.urls.review, { sel: sel }, csrf).then(function (r) {
        if (r.code === 'no_session') { return endScreen(T.session_ended); }
        if (!r.ok) { alert(r.errors.join(' ')); return; }
        renderReview(r.under || []);
      }).catch(function () { renderReview([]); });
    }

    function renderReview(under) {
      screen = 'review';
      view.innerHTML = '';
      view.appendChild(el('h1', { cls: 'k-title', text: T.your_choices }));
      if (under.length) { view.appendChild(el('p', { cls: 'k-warn', text: fmt(T.undervote_warn, { list: under.join(', ') }) })); }
      D.positions.forEach(function (p, i) {
        var items = sel[p.id].map(function (cid) {
          var c = p.candidates.filter(function (x) { return x.id === cid; })[0];
          return el('li', { cls: 'k-rev-item' }, [el('img', { src: c.photo, alt: '' }), el('span', { text: c.name })]);
        });
        if (!items.length) { items = [el('li', { cls: 'k-meta', text: T.no_choice })]; }
        var change = el('button', { type: 'button', cls: 'kbtn kbtn-light', text: T.change });
        change.addEventListener('click', function () { idx = i; renderPosition(); });
        view.appendChild(el('section', { cls: 'k-rev' }, [
          el('div', { cls: 'k-rev-head' }, [el('h2', { text: p.name }), change]),
          el('ul', { cls: 'k-rev-list' }, items)
        ]));
      });
      var back = el('button', { type: 'button', cls: 'kbtn kbtn-light kbtn-xl', text: T.back });
      back.addEventListener('click', function () { idx = D.positions.length - 1; renderPosition(); });
      var cast = el('button', { type: 'button', cls: 'kbtn kbtn-xl kbtn-go', text: T.cast });
      cast.addEventListener('click', confirmCast);
      view.appendChild(el('div', { cls: 'k-nav' }, [back, cast]));
      window.scrollTo(0, 0);
    }

    function confirmCast() {
      var no = el('button', { type: 'button', cls: 'kbtn kbtn-light kbtn-xl', text: T.confirm_no });
      var yes = el('button', { type: 'button', cls: 'kbtn kbtn-xl kbtn-go', text: T.confirm_yes });
      no.addEventListener('click', closeOverlay);
      yes.addEventListener('click', function () { yes.disabled = true; closeOverlay(); doCast(0); });
      openOverlay([el('h2', { cls: 'k-title', text: T.confirm_title }), el('p', { cls: 'k-lead', text: T.confirm_text }), el('div', { cls: 'k-actions' }, [no, yes])]);
      speak(T.confirm_title + '. ' + T.confirm_text, 'confirm_text');
    }

    function doCast(attempt) {
      casting = true;
      post(D.urls.cast, { sel: sel, nonce: D.nonce }, csrf).then(function (r) {
        casting = false;
        closeOverlay();
        if (r.ok) { thanks(r.tracking); }
        else if (r.code === 'invalid_selection') { alert(r.error); renderReview([]); }
        else { endScreen(r.error || T.session_ended); }
      }).catch(function () {
        openOverlay([el('p', { cls: 'k-lead', text: T.reconnecting }), el('div', { cls: 'k-spinner', 'aria-hidden': 'true' })]);
        if (attempt < 200) { setTimeout(function () { doCast(attempt + 1); }, 3000); }
      });
    }

    function printSlip(html) {
      var area = document.getElementById('print-area');
      area.innerHTML = '';
      area.appendChild(html);
      document.body.classList.add('printing');
      window.print();
      setTimeout(function () { document.body.classList.remove('printing'); }, 500);
    }

    function thanks(code) {
      screen = 'thanks';
      ended = true;
      var grouped = code.replace(/(.{4})(?=.)/g, '$1-');
      var slipSel = [];
      D.positions.forEach(function (p) {
        slipSel.push(el('div', { cls: 'slip-pos' }, [el('strong', { text: p.name }), el('div', { text: sel[p.id].length ? sel[p.id].map(function (cid) { return nameOf(p.id, cid); }).join(', ') : T.no_choice })]));
      });
      if (D.auditSlip) {
        var slipNo = Math.random().toString(36).slice(2, 8).toUpperCase();
        printSlip(el('div', { cls: 'slip-print' }, [el('div', { text: D.coop }), el('div', { text: D.election }), el('div', { text: 'Audit slip ' + slipNo })].concat(slipSel)));
      }
      sel = {};
      view.innerHTML = '';
      var counter = el('p', { cls: 'k-meta' });
      var printBtn = el('button', { type: 'button', cls: 'kbtn kbtn-light kbtn-xl', text: T.print_slip });
      var done = el('button', { type: 'button', cls: 'kbtn kbtn-xl', text: T.done });
      var left = 10;
      printBtn.addEventListener('click', function () {
        left = 15;
        printSlip(el('div', { cls: 'slip-print' }, [el('div', { text: D.coop }), el('div', { text: D.election }), el('div', { text: T.tracking_code }), el('div', { cls: 'slip-code', text: grouped })]));
      });
      done.addEventListener('click', function () { window.location.href = D.urls.home; });
      view.appendChild(el('section', { cls: 'k-center' }, [
        el('h1', { cls: 'k-title', text: T.thank_you }),
        el('p', { cls: 'k-lead', text: T.vote_recorded }),
        el('p', { text: T.tracking_code }),
        el('div', { cls: 'code-big', text: grouped }),
        el('p', { cls: 'k-small', text: T.tracking_help }),
        el('div', { cls: 'k-actions' }, [printBtn, done]),
        counter
      ]));
      speak(T.thank_you + '. ' + T.vote_recorded, 'thank_you');
      var t = setInterval(function () {
        left--;
        counter.textContent = left + 's';
        if (left <= 0) { clearInterval(t); window.location.href = D.urls.home; }
      }, 1000);
    }

    function endScreen(text) {
      ended = true;
      screen = 'ended';
      sel = {};
      closeOverlay();
      view.innerHTML = '';
      view.appendChild(el('section', { cls: 'k-center' }, [el('h1', { cls: 'k-title', text: text })]));
      speak(text);
      setTimeout(function () { window.location.href = D.urls.home; }, 8000);
    }

    // Toolbar
    app.addEventListener('click', function (ev) {
      var b = ev.target.closest('[data-act]');
      if (!b) { return; }
      var act = b.getAttribute('data-act');
      if (act === 'size') {
        size = (size + 1) % 3;
        document.body.classList.remove('k-size-1', 'k-size-2');
        if (size) { document.body.classList.add('k-size-' + size); }
      } else if (act === 'speak') {
        if (screen === 'position') {
          var p = D.positions[idx];
          var names = p.candidates.map(function (c, i) { return (i + 1) + '. ' + c.name + (sel[p.id].indexOf(c.id) !== -1 ? ', ' + 'selected' : ''); });
          speak(p.name + '. ' + fmt(T.choose_up_to, { n: p.max }) + '. ' + names.join('. '));
        } else if (screen === 'review') {
          var parts = D.positions.map(function (p) { return p.name + ': ' + (sel[p.id].length ? sel[p.id].map(function (cid) { return nameOf(p.id, cid); }).join(', ') : T.no_choice); });
          speak(T.your_choices + '. ' + parts.join('. '));
        }
      } else if (act === 'help') {
        post(D.urls.help, {}, csrf).catch(function () {});
        blur.classList.remove('hidden');
        app.classList.add('blurred');
      }
    });
    blur.addEventListener('click', function (ev) {
      if (ev.target.closest('[data-act="unblur"]')) { blur.classList.add('hidden'); app.classList.remove('blurred'); }
    });

    // Inactivity: warn, then end the session without casting.
    ['pointerdown', 'keydown', 'touchstart'].forEach(function (evn) {
      document.addEventListener(evn, function () { lastActivity = Date.now(); }, { passive: true });
    });
    var warned = false;
    setInterval(function () {
      if (ended || casting) { return; }
      var idle = (Date.now() - lastActivity) / 1000;
      if (idle >= D.timeout) {
        ended = true;
        post(D.urls.end, { reason: 'timeout' }, csrf).catch(function () {});
        endScreen(T.session_ended);
      } else if (idle >= D.warn) {
        var left = Math.ceil(D.timeout - idle);
        if (!warned) {
          warned = true;
          var keep = el('button', { type: 'button', cls: 'kbtn kbtn-xl', text: T.keep_voting });
          keep.addEventListener('click', function () { warned = false; lastActivity = Date.now(); closeOverlay(); });
          openOverlay([el('h2', { cls: 'k-title', text: T.still_there }), el('p', { cls: 'k-lead k-countdown', text: fmt(T.still_there_text, { s: left }) }), el('div', { cls: 'k-actions' }, [keep])]);
          speak(T.still_there, 'still_there');
        } else {
          var cd = overlayBox.querySelector('.k-countdown');
          if (cd) { cd.textContent = fmt(T.still_there_text, { s: left }); }
        }
      }
    }, 1000);

    // Heartbeat keeps the server-side session alive while the voter is active.
    setInterval(function () {
      if (ended) { return; }
      var active = lastActivity > lastBeat;
      lastBeat = Date.now();
      post(D.urls.heartbeat, { active: active }, csrf).then(function (r) {
        if (!r.session && !casting && !ended) { endScreen(T.session_ended); }
      }).catch(function () {});
    }, 15000);

    renderPosition();
  }

  document.addEventListener('DOMContentLoaded', function () {
    initSimpleScreens();
    initBallot();
  });
})();
