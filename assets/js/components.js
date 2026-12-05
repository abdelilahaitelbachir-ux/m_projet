(function () {
  'use strict';
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

  /* ---------- Ticket tilt ---------- */
  var hoverTilt = window.matchMedia('(hover: hover) and (pointer: fine) and (prefers-reduced-motion: no-preference)');
  document.querySelectorAll('[data-tilt]').forEach(function (el) {
    var inner = el.querySelector('.ticket-tilt');
    if (!inner) return;
    el.addEventListener('pointermove', function (e) {
      if (!hoverTilt.matches) return;
      var r = el.getBoundingClientRect();
      var x = (e.clientX - r.left) / r.width - 0.5;
      var y = (e.clientY - r.top) / r.height - 0.5;
      inner.style.transform = 'perspective(1100px) rotateX(' + (-y * 12).toFixed(2) + 'deg) rotateY(' + (x * 12).toFixed(2) + 'deg) scale(1.018)';
    });
    el.addEventListener('pointerleave', function () { inner.style.transform = ''; });
  });

  /* ---------- Scroll fade list ---------- */
  document.querySelectorAll('[data-scroll-fade]').forEach(function (frame) {
    var scroller = frame.querySelector('.sfl-scroll');
    var max = parseInt(frame.dataset.maxFade || '76', 10);
    var raf = 0;
    function update() {
      var maxTop = Math.max(0, scroller.scrollHeight - scroller.clientHeight);
      frame.style.setProperty('--top-fade-height', Math.min(max, scroller.scrollTop) + 'px');
      frame.style.setProperty('--bottom-fade-height', Math.min(max, Math.max(0, maxTop - scroller.scrollTop)) + 'px');
    }
    function schedule() { cancelAnimationFrame(raf); raf = requestAnimationFrame(update); }
    scroller.addEventListener('scroll', schedule, { passive: true });
    if ('ResizeObserver' in window) {
      var ro = new ResizeObserver(schedule);
      ro.observe(scroller);
      if (scroller.firstElementChild) ro.observe(scroller.firstElementChild);
    }
    update();
  });

  /* ---------- Hold to confirm ---------- */
  function HoldToConfirm(btn) {
    var duration = parseInt(btn.dataset.duration || '1600', 10);
    var timer = null, holding = false, pointerId = null;
    var label = btn.textContent.trim();
    btn.innerHTML = '<span class="hold-label">' + label + '</span><span class="hold-fill" aria-hidden="true">' + label + '</span>';
    btn.querySelector('.hold-fill').style.transitionDuration = '180ms';

    function setHolding(on) {
      btn.classList.toggle('is-holding', on);
      btn.setAttribute('aria-busy', on ? 'true' : 'false');
      var fill = btn.querySelector('.hold-fill');
      if (fill) fill.style.transitionDuration = (reduceMotion.matches || btn.dataset.input === 'keyboard') ? '0ms' : (on ? duration + 'ms' : '180ms');
    }
    function start(input) {
      if (btn.disabled || holding) return;
      btn.dataset.input = input;
      holding = true;
      setHolding(true);
      timer = setTimeout(complete, duration);
    }
    function cancel() {
      if (!holding) return;
      holding = false; pointerId = null;
      clearTimeout(timer);
      setHolding(false);
    }
    function complete() {
      holding = false; pointerId = null;
      btn.classList.remove('is-holding');
      btn.classList.add('is-confirmed');
      btn.disabled = true;
      btn.innerHTML = '✓ Confirmé';
      btn.dispatchEvent(new CustomEvent('hold-confirm', { bubbles: true, detail: { input: btn.dataset.input } }));
    }
    btn.addEventListener('pointerdown', function (e) {
      if (!e.isPrimary || e.button !== 0) return;
      pointerId = e.pointerId;
      try { btn.setPointerCapture(e.pointerId); } catch (_) {}
      start('pointer');
    });
    btn.addEventListener('pointermove', function (e) {
      if (!holding || pointerId !== e.pointerId) return;
      var r = btn.getBoundingClientRect(), pad = 8;
      if (e.clientX < r.left - pad || e.clientX > r.right + pad || e.clientY < r.top - pad || e.clientY > r.bottom + pad) {
        cancel();
        try { btn.releasePointerCapture(e.pointerId); } catch (_) {}
      }
    });
    function end(e) {
      if (pointerId !== e.pointerId) return;
      cancel();
      try { btn.releasePointerCapture(e.pointerId); } catch (_) {}
    }
    btn.addEventListener('pointerup', end);
    btn.addEventListener('pointercancel', end);
    btn.addEventListener('lostpointercapture', cancel);
    btn.addEventListener('blur', cancel);
    btn.addEventListener('keydown', function (e) {
      if (e.repeat || (e.key !== 'Enter' && e.key !== ' ')) return;
      e.preventDefault(); start('keyboard');
    });
    btn.addEventListener('keyup', function (e) {
      if (e.key !== 'Enter' && e.key !== ' ') return;
      e.preventDefault(); cancel();
    });
  }

  /* ---------- Cancel booking via API ---------- */
  var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  document.querySelectorAll('[data-hold-cancel]').forEach(function (btn) {
    HoldToConfirm(btn);
    btn.addEventListener('hold-confirm', function () {
      var ticket = btn.closest('.ticket');
      fetch('api/cancel-booking.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
        body: JSON.stringify({ booking_reference: btn.dataset.ref })
      }).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
        .then(function (res) {
          if (!res.ok) throw new Error(res.j.error || 'Erreur');
          ticket.classList.add('is-cancelled');
          var st = ticket.querySelector('.t-status'); if (st) st.textContent = 'cancelled';
          var wrap = btn.closest('.ticket-actions'); if (wrap) wrap.remove();
        })
        .catch(function (err) {
          btn.classList.remove('is-confirmed');
          btn.disabled = false;
          btn.innerHTML = 'Maintenir pour annuler';
          var p = document.createElement('p');
          p.className = 'hold-error'; p.textContent = err.message;
          btn.parentNode.appendChild(p);
        });
    });
  });

  /* ---------- Receipt printer (processing → printing → complete) ---------- */
  var labels = { processing: 'Traitement de votre réservation', printing: 'Impression du reçu', complete: 'Réservation confirmée' };
  document.querySelectorAll('[data-receipt-printer]').forEach(function (rp) {
    var text = rp.querySelector('.rp-status-text');
    function set(stage) { rp.dataset.stage = stage; text.textContent = labels[stage]; }
    if (reduceMotion.matches || rp.dataset.animate === 'false') { set('complete'); return; }
    set('processing');
    setTimeout(function () { set('printing'); }, 900);
    setTimeout(function () { set('complete'); }, 900 + 1750);
  });
})();
