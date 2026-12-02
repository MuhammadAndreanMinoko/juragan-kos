/* Juragan Kos: interaksi ringan. Tanpa JS, semua halaman tetap berfungsi penuh. */
(function () {
  'use strict';
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* Menu seluler */
  var btn = document.querySelector('.nav-toggle'), menu = document.getElementById('menu');
  if (btn && menu) {
    var set = function (open) {
      menu.classList.toggle('open', open);
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      document.documentElement.style.overflow = open && window.innerWidth <= 820 ? 'hidden' : '';
    };
    btn.addEventListener('click', function () { set(btn.getAttribute('aria-expanded') !== 'true'); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { set(false); btn.focus(); } });
    window.addEventListener('resize', function () { if (window.innerWidth > 820) set(false); });
    menu.addEventListener('click', function (e) { if (e.target.closest('a')) set(false); });
  }

  /* Panel filter: tertutup di ponsel, terbuka di desktop */
  var fbox = document.querySelector('.fbox');
  if (fbox) {
    var mq = window.matchMedia('(max-width: 820px)');
    var sync = function () { fbox.open = !mq.matches; };
    sync(); (mq.addEventListener ? mq.addEventListener('change', sync) : mq.addListener(sync));
  }

  /* Satu momen: garis bawah pada kalimat pernyataan digambar sekali saat terlihat */
  var st = document.querySelector('.statement');
  if (st) {
    if (reduce || !('IntersectionObserver' in window)) { st.classList.add('in'); }
    else {
      var io = new IntersectionObserver(function (es) {
        es.forEach(function (e) { if (e.isIntersecting) { st.classList.add('in'); io.disconnect(); } });
      }, { threshold: .6 });
      io.observe(st);
    }
  }

  /* Pratinjau foto yang akan diunggah */
  var up = document.getElementById('images'), pv = document.getElementById('preview');
  if (up && pv && window.URL) {
    up.addEventListener('change', function () {
      pv.innerHTML = '';
      Array.prototype.slice.call(up.files, 0, 8).forEach(function (f) {
        if (!/^image\//.test(f.type)) return;
        var i = document.createElement('img'); i.alt = 'Pratinjau ' + f.name; i.src = URL.createObjectURL(f);
        i.onload = function () { URL.revokeObjectURL(i.src); }; pv.appendChild(i);
      });
    });
  }
})();
