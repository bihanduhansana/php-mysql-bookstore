(function () {
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

  /* Mobile menu */
  var toggle = $('#menuToggle'), menu = $('#mobileMenu');
  function setMenu(open) {
    toggle.setAttribute('aria-expanded', open);
    toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    menu.classList.toggle('open', open);
    menu.setAttribute('aria-hidden', !open);
    document.body.style.overflow = open ? 'hidden' : '';
  }
  toggle.addEventListener('click', function () { setMenu(toggle.getAttribute('aria-expanded') !== 'true'); });
  $$('a', menu).forEach(function (a) { a.addEventListener('click', function () { setMenu(false); }); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setMenu(false); });

  if (!('IntersectionObserver' in window)) {
    $$('.reveal').forEach(function (el) { el.classList.add('in'); });
    $$('.word').forEach(function (el) { el.classList.add('on'); });
    return;
  }

  /* Section reveals, once */
  var revealIO = new IntersectionObserver(function (entries) {
    entries.forEach(function (en) {
      if (en.isIntersecting) { en.target.classList.add('in'); revealIO.unobserve(en.target); }
    });
  }, { threshold: 0.08, rootMargin: '0px 0px -8% 0px' });
  $$('.reveal').forEach(function (el) { revealIO.observe(el); });

  /* Tagline: each word lights up as it crosses a trigger line 35% up from the bottom */
  if (!reduce) {
    var batch = 0, timer = 0;
    var wordIO = new IntersectionObserver(function (entries) {
      entries.filter(function (e) { return e.isIntersecting; })
        .sort(function (a, b) { return a.target.dataset.i - b.target.dataset.i; })
        .forEach(function (e) {
          var w = e.target; wordIO.unobserve(w);
          setTimeout(function () { w.classList.add('on'); }, batch++ * 45);
        });
      clearTimeout(timer); timer = setTimeout(function () { batch = 0; }, 120);
    }, { rootMargin: '0px 0px -35% 0px', threshold: 0 });
    $$('.word').forEach(function (w, i) { w.dataset.i = i; wordIO.observe(w); });
  } else {
    $$('.word').forEach(function (w) { w.classList.add('on'); });
  }

  /* Current section in the nav */
  var links = {};
  $$('.nav-link[href^="#"]').forEach(function (a) { links[a.getAttribute('href').slice(1)] = a; });
  var navIO = new IntersectionObserver(function (entries) {
    entries.forEach(function (en) {
      var a = links[en.target.id]; if (!a) return;
      if (en.isIntersecting) {
        Object.keys(links).forEach(function (k) { links[k].removeAttribute('aria-current'); });
        a.setAttribute('aria-current', 'true');
      }
    });
  }, { rootMargin: '-40% 0px -55% 0px' });
  Object.keys(links).forEach(function (id) { var s = document.getElementById(id); if (s) navIO.observe(s); });
})();
