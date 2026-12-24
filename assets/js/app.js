/* Cooperative Election System - shared page behaviour (no inline scripts, CSP friendly). */
(function () {
  'use strict';

  function $(sel, root) { return (root || document).querySelector(sel); }
  function $all(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

  document.addEventListener('DOMContentLoaded', function () {
    // Mobile menu
    var toggle = $('.nav-toggle');
    var nav = $('#mainnav');
    if (toggle && nav) {
      toggle.addEventListener('click', function () {
        var open = nav.classList.toggle('open');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
    }

    // Selects that submit their form when changed
    $all('select[data-autosubmit]').forEach(function (s) {
      s.addEventListener('change', function () { if (s.value !== '') { s.form.submit(); } });
    });

    // Confirmation before submitting
    $all('form[data-confirm]').forEach(function (f) {
      f.addEventListener('submit', function (ev) {
        if (!window.confirm(f.getAttribute('data-confirm'))) { ev.preventDefault(); }
      });
    });
    $all('button[data-confirm]').forEach(function (b) {
      b.addEventListener('click', function (ev) {
        if (!window.confirm(b.getAttribute('data-confirm'))) { ev.preventDefault(); }
      });
    });

    // Bar widths and hour columns from data attributes
    $all('[data-width]').forEach(function (el) {
      el.style.width = Math.max(0, Math.min(100, parseFloat(el.getAttribute('data-width')) || 0)) + '%';
    });
    $all('[data-height]').forEach(function (el) {
      el.style.height = Math.max(0, Math.min(100, parseFloat(el.getAttribute('data-height')) || 0)) + '%';
    });

    // Print buttons
    $all('[data-print]').forEach(function (b) {
      b.addEventListener('click', function () { window.print(); });
    });

    // QR codes
    if (window.qrcode) {
      $all('[data-qr]').forEach(function (el) {
        var q = window.qrcode(0, 'M');
        q.addData(el.getAttribute('data-qr'));
        q.make();
        el.innerHTML = q.createSvgTag({ cellSize: 4, margin: 2, scalable: true });
      });
    }

    // Repeatable rows (trainings, positions held, ...)
    $all('[data-repeat]').forEach(function (box) {
      var tpl = $('template', box);
      var list = $('.repeat-list', box);
      var add = $('[data-add]', box);
      if (!tpl || !list || !add) { return; }
      add.addEventListener('click', function () {
        list.appendChild(document.importNode(tpl.content, true));
      });
      list.addEventListener('click', function (ev) {
        var btn = ev.target.closest('[data-remove]');
        if (btn) { btn.closest('.repeat-row').remove(); }
      });
    });

    // Dialogs: <button data-dialog="id">
    $all('[data-dialog]').forEach(function (b) {
      b.addEventListener('click', function (ev) {
        ev.preventDefault();
        ev.stopPropagation();
        var d = document.getElementById(b.getAttribute('data-dialog'));
        if (d && d.showModal) { d.showModal(); }
      });
    });
    $all('dialog [data-close]').forEach(function (b) {
      b.addEventListener('click', function () { b.closest('dialog').close(); });
    });

    // Copy to clipboard
    $all('[data-copy]').forEach(function (b) {
      b.addEventListener('click', function () {
        var src = document.getElementById(b.getAttribute('data-copy'));
        if (!src || !navigator.clipboard) { return; }
        navigator.clipboard.writeText(src.value || src.textContent).then(function () {
          var old = b.textContent; b.textContent = 'Copied'; setTimeout(function () { b.textContent = old; }, 1500);
        });
      });
    });

    // Show a block only while a checkbox is ticked: data-show-checked="checkboxId"
    $all('[data-show-checked]').forEach(function (el) {
      var cb = document.getElementById(el.getAttribute('data-show-checked'));
      if (!cb) { return; }
      var apply = function () { el.classList.toggle('hidden', !cb.checked); };
      cb.addEventListener('change', apply);
      apply();
    });

    // Show/hide fields that depend on a select value: data-show-when="selectId:value1,value2"
    $all('[data-show-when]').forEach(function (el) {
      var parts = el.getAttribute('data-show-when').split(':');
      var sel = document.getElementById(parts[0]);
      var values = (parts[1] || '').split(',');
      if (!sel) { return; }
      var apply = function () { el.classList.toggle('hidden', values.indexOf(sel.value) === -1); };
      sel.addEventListener('change', apply);
      apply();
    });
  });
})();
