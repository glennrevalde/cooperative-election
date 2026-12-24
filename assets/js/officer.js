/* Officer desk: polls for kiosk help requests and shows an alert with a short tone. */
(function () {
  'use strict';
  document.addEventListener('DOMContentLoaded', function () {
    var box = document.querySelector('[data-help-poll]');
    if (!box) { return; }
    var url = box.getAttribute('data-help-poll');
    var reload = box.hasAttribute('data-reload');
    var alertBox = document.getElementById('help-alert');
    var count = document.getElementById('helpcount');
    var seen = -1;
    function tone() {
      try {
        var ctx = new (window.AudioContext || window.webkitAudioContext)();
        var o = ctx.createOscillator();
        var g = ctx.createGain();
        o.frequency.value = 880; g.gain.value = 0.15;
        o.connect(g); g.connect(ctx.destination);
        o.start(); setTimeout(function () { o.stop(); ctx.close(); }, 350);
      } catch (e) { /* no audio */ }
    }
    function poll() {
      fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' }, cache: 'no-store' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (!d.ok) { return; }
          if (count) { count.textContent = d.open ? String(d.open) : ''; }
          if (alertBox) { alertBox.classList.toggle('hidden', !d.open); }
          if (seen !== -1 && d.latest > seen && d.open) {
            tone();
            if (reload) { window.location.reload(); }
          }
          if (reload && seen !== -1 && d.latest !== seen && !d.open) { window.location.reload(); }
          seen = d.latest;
        }).catch(function () {});
    }
    poll();
    setInterval(poll, 5000);
  });
})();
