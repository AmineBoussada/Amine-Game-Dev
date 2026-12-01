/* Dz Build — sliders (Swiper) + animations (GSAP / ScrollTrigger) */
(function () {
	'use strict';
	var d = document, root = d.documentElement;
	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var hasGsap = typeof window.gsap !== 'undefined';
	if (hasGsap && window.ScrollTrigger) gsap.registerPlugin(ScrollTrigger);

	function $(s, c) { return (c || d).querySelector(s); }
	function $$(s, c) { return Array.prototype.slice.call((c || d).querySelectorAll(s)); }

	/* ---- Thème clair / sombre ---- */
	var toggle = $('.theme-toggle');
	var mq = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
	function currentTheme() { return root.getAttribute('data-theme') || (mq && mq.matches ? 'dark' : 'light'); }
	function syncToggle() {
		if (!toggle) return;
		var dark = currentTheme() === 'dark';
		var label = toggle.getAttribute(dark ? 'data-label-light' : 'data-label-dark');
		toggle.setAttribute('aria-label', label); toggle.setAttribute('title', label);
		toggle.setAttribute('aria-pressed', dark ? 'true' : 'false');
	}
	if (toggle) {
		toggle.addEventListener('click', function () {
			var next = currentTheme() === 'dark' ? 'light' : 'dark';
			if (!reduce) { root.classList.add('theme-anim'); setTimeout(function () { root.classList.remove('theme-anim'); }, 400); }
			root.setAttribute('data-theme', next);
			try { localStorage.setItem('dzb-theme', next); } catch (e) {}
			syncToggle();
		});
		if (mq && mq.addEventListener) mq.addEventListener('change', syncToggle);
		syncToggle();
	}

	/* ---- Menu mobile ---- */
	var burger = $('.burger'), nav = $('#nav');
	if (burger && nav) {
		burger.addEventListener('click', function () {
			var open = burger.getAttribute('aria-expanded') !== 'true';
			burger.setAttribute('aria-expanded', open); nav.classList.toggle('is-open', open);
		});
		nav.addEventListener('click', function (e) { if (e.target.tagName === 'A') { burger.setAttribute('aria-expanded', 'false'); nav.classList.remove('is-open'); } });
	}

	/* ---- Header : fond au scroll, masqué en descendant ---- */
	var header = $('.site-header'), lastY = 0;
	function onScroll() {
		var y = window.scrollY || 0;
		header.classList.toggle('is-scrolled', y > 40);
		header.classList.toggle('is-hidden', y > 400 && y > lastY + 4 && !(nav && nav.classList.contains('is-open')));
		if (y < lastY - 4) header.classList.remove('is-hidden');
		lastY = y;
	}
	window.addEventListener('scroll', onScroll, { passive: true }); onScroll();

	/* ---- Texte du hero ---- */
	function animateHero(slide) {
		var els = $$('[data-hero]', slide);
		if (!els.length) return;
		if (!hasGsap || reduce) { els.forEach(function (e) { e.style.opacity = 1; }); return; }
		gsap.killTweensOf(els);
		gsap.fromTo(els, { y: 40, opacity: 0 }, { y: 0, opacity: 1, duration: .9, ease: 'power3.out', stagger: .12, delay: .15 });
	}

	/* ---- Swiper : hero ---- */
	var heroEl = $('.hero-swiper');
	if (heroEl && window.Swiper) {
		var n = $$('.swiper-slide', heroEl).length;
		var hero = new Swiper(heroEl, {
			effect: 'fade', fadeEffect: { crossFade: true }, speed: 1100, loop: n > 2, rewind: n === 2,
			allowTouchMove: n > 1,
			autoplay: n > 1 && !reduce ? { delay: 6500, disableOnInteraction: false, pauseOnMouseEnter: true } : false,
			pagination: { el: '.hero-pagination', clickable: true },
			navigation: { prevEl: '.hero-prev', nextEl: '.hero-next' },
			on: {
				init: function (s) { animateHero(s.slides[s.activeIndex]); },
				slideChangeTransitionStart: function (s) { animateHero(s.slides[s.activeIndex]); }
			}
		});
		if (n < 2) { $$('.hero-controls', heroEl).forEach(function (e) { e.style.display = 'none'; }); animateHero($('.hero-slide', heroEl)); }
	} else { $$('[data-hero]').forEach(function (e) { e.style.opacity = 1; }); }

	/* ---- Swiper : chantiers ---- */
	var projEl = $('.proj-swiper');
	if (projEl && window.Swiper) {
		new Swiper(projEl, {
			slidesPerView: 1.15, spaceBetween: 18, speed: 700, grabCursor: true,
			navigation: { prevEl: '.proj-prev', nextEl: '.proj-next' },
			breakpoints: { 640: { slidesPerView: 2.1 }, 1024: { slidesPerView: 3 } }
		});
	}

	/* ---- Swiper : témoignages ---- */
	var testiEl = $('.testi-swiper');
	if (testiEl && window.Swiper) {
		new Swiper(testiEl, {
			slidesPerView: 1, spaceBetween: 20, speed: 700, grabCursor: true,
			autoplay: reduce ? false : { delay: 5500, disableOnInteraction: false },
			pagination: { el: '.testi-pagination', clickable: true },
			breakpoints: { 760: { slidesPerView: 2 }, 1100: { slidesPerView: 3 } }
		});
	}

	/* ---- Swiper : galerie d'un chantier ---- */
	var galEl = $('.gallery-swiper');
	if (galEl && window.Swiper) {
		new Swiper(galEl, { speed: 700, pagination: { el: '.gallery-swiper .swiper-pagination', clickable: true }, navigation: { prevEl: '.gal-prev', nextEl: '.gal-next' } });
	}

	/* ---- GSAP : apparition au scroll, compteurs, ligne de méthode ---- */
	if (!hasGsap || !window.ScrollTrigger || reduce) {
		$$('[data-reveal],[data-hero]').forEach(function (e) { e.style.opacity = 1; e.style.transform = 'none'; });
		$$('.count').forEach(function (c) { c.textContent = c.getAttribute('data-to'); });
		var li = $('.steps-line i'); if (li) li.style.transform = 'none';
		return;
	}

	ScrollTrigger.batch('[data-reveal]', {
		start: 'top 90%', once: true,
		onEnter: function (batch) { gsap.to(batch, { opacity: 1, y: 0, duration: .9, ease: 'power3.out', stagger: .1, overwrite: true }); }
	});

	$$('.count').forEach(function (el) {
		var to = parseInt(el.getAttribute('data-to'), 10) || 0, o = { v: 0 };
		ScrollTrigger.create({ trigger: el, start: 'top 92%', once: true, onEnter: function () {
			gsap.to(o, { v: to, duration: 1.8, ease: 'power2.out', onUpdate: function () { el.textContent = Math.round(o.v); } });
		} });
	});

	var line = $('.steps-line i');
	if (line) gsap.to(line, { scaleX: 1, ease: 'none', scrollTrigger: { trigger: '.steps', start: 'top 75%', end: 'bottom 70%', scrub: .6 } });

	var word = $('.hero-word');
	if (word) gsap.to(word, { yPercent: 18, ease: 'none', scrollTrigger: { trigger: '.hero', start: 'top top', end: 'bottom top', scrub: true } });
	var fw = $('.footer-word');
	if (fw) gsap.from(fw, { yPercent: 30, opacity: 0, duration: 1.1, ease: 'power3.out', scrollTrigger: { trigger: fw, start: 'top 95%', once: true } });

	$$('.service-icon').forEach(function (i) {
		gsap.from(i, { scale: .6, rotate: -12, duration: .8, ease: 'back.out(1.8)', scrollTrigger: { trigger: i, start: 'top 90%', once: true } });
	});
})();
