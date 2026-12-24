/* Online ballot: limits choices per position, shows counters, step mode, one-time submit. */
(function () {
  'use strict';
  document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('ballot');
    // Prevent double submission of the cast form.
    Array.prototype.forEach.call(document.querySelectorAll('[data-once]'), function (b) {
      var f = b.form || document.getElementById(b.getAttribute('form'));
      if (f) {
        f.addEventListener('submit', function () { setTimeout(function () { b.disabled = true; }, 0); });
      }
    });
    if (!form) { return; }

    var sections = Array.prototype.slice.call(form.querySelectorAll('.ballot-pos'));
    sections.forEach(function (sec) {
      var max = parseInt(sec.getAttribute('data-max'), 10) || 1;
      var picks = Array.prototype.slice.call(sec.querySelectorAll('.pick'));
      var counter = sec.querySelector('.counter');
      var msg = sec.querySelector('.max-msg');
      var update = function () {
        var n = picks.filter(function (p) { return p.checked; }).length;
        if (counter) { counter.textContent = counter.getAttribute('data-template').replace('{x}', n); }
        return n;
      };
      picks.forEach(function (p) {
        p.addEventListener('change', function () {
          var n = picks.filter(function (x) { return x.checked; }).length;
          if (n > max) {
            p.checked = false;
            if (msg) { msg.classList.remove('hidden'); setTimeout(function () { msg.classList.add('hidden'); }, 3500); }
          }
          update();
        });
      });
      update();
    });

    if (form.getAttribute('data-mode') === 'steps' && sections.length > 1) {
      var idx = 0;
      var prev = form.querySelector('[data-prev]');
      var next = form.querySelector('[data-next]');
      var review = form.querySelector('[data-review]');
      var show = function () {
        sections.forEach(function (s, i) { s.classList.toggle('hidden', i !== idx); });
        prev.classList.toggle('hidden', idx === 0);
        next.classList.toggle('hidden', idx === sections.length - 1);
        review.classList.toggle('hidden', idx !== sections.length - 1);
        window.scrollTo(0, 0);
      };
      prev.addEventListener('click', function () { if (idx > 0) { idx--; show(); } });
      next.addEventListener('click', function () { if (idx < sections.length - 1) { idx++; show(); } });
      show();
    }
  });
})();
