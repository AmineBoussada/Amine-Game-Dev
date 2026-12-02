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
	var heroStarted = false;
	function animateHero(slide) {
		var els = $$('[data-hero]', slide);
		if (!els.length) return;
		if (!hasGsap || reduce) { els.forEach(function (e) { e.style.opacity = 1; }); return; }
		gsap.killTweensOf(els);
		if (!heroStarted) { heroStarted = true; gsap.from(els, { y: 28, duration: .9, ease: 'power3.out', stagger: .1 }); return; } // 1er affichage : déjà visible
		gsap.fromTo(els, { y: 40, opacity: 0 }, { y: 0, opacity: 1, duration: .9, ease: 'power3.out', stagger: .12, delay: .15 });
	}

	/* ---- Messages d'accessibilité des sliders (FR / AR) ---- */
	var isAr = (root.getAttribute('lang') || '').indexOf('ar') === 0;
	var a11y = isAr
		? { prevSlideMessage: 'الشريحة السابقة', nextSlideMessage: 'الشريحة التالية', firstSlideMessage: 'هذه أول شريحة', lastSlideMessage: 'هذه آخر شريحة', paginationBulletMessage: 'الانتقال إلى الشريحة {{index}}' }
		: { prevSlideMessage: 'Diapositive précédente', nextSlideMessage: 'Diapositive suivante', firstSlideMessage: 'Première diapositive', lastSlideMessage: 'Dernière diapositive', paginationBulletMessage: 'Aller à la diapositive {{index}}' };
	if (window.Swiper && Swiper.extendDefaults) Swiper.extendDefaults({ a11y: a11y });
	function loadNear(s) {
		[s.activeIndex - 1, s.activeIndex, s.activeIndex + 1].forEach(function (k) {
			var sl = s.slides[k]; var bg = sl && sl.querySelector('.hero-bg.is-lazy');
			if (bg) bg.classList.remove('is-lazy');
		});
	}

	/* Slides en fondu : les slides invisibles ne doivent pas recevoir le focus clavier. */
	function onlyActiveFocusable(s) {
		s.slides.forEach(function (sl, k) {
			if (k === s.activeIndex) { sl.removeAttribute('inert'); sl.removeAttribute('aria-hidden'); }
			else { sl.setAttribute('inert', ''); sl.setAttribute('aria-hidden', 'true'); }
		});
	}

	/* Réglages des sliders (Dz Build → Sliders), avec valeurs par défaut. */
	var SL = window.DZB_SLIDER || {
		hero: { auto: true, delay: 6000, speed: 1100, effect: 'fade', pauseHover: true },
		projects: { auto: true, delay: 4000 }, testi: { auto: true, delay: 6000 }, gallery: { auto: true, delay: 4000 },
		labels: { pause: 'Pause', play: 'Lecture' }
	};

	/* ---- Swiper : hero ---- */
	var heroEl = $('.hero-swiper');
	if (heroEl && window.Swiper) {
		var n = $$('.swiper-slide', heroEl).length;
		var H = SL.hero, auto = H.auto && n > 1;
		var pag = $('.hero-pagination', heroEl), playBtn = $('.hero-play', heroEl);
		var hero = new Swiper(heroEl, {
			effect: H.effect, fadeEffect: { crossFade: true }, speed: H.speed, loop: n > 2, rewind: n === 2,
			allowTouchMove: n > 1,
			// Mouvement réduit demandé par l'appareil : le diaporama démarre en pause (le bouton permet de le lancer).
			autoplay: auto ? { delay: H.delay, disableOnInteraction: false, pauseOnMouseEnter: H.pauseHover } : false,
			pagination: { el: '.hero-pagination', clickable: true },
			navigation: { prevEl: '.hero-prev', nextEl: '.hero-next' },
			on: {
				init: function (s) { onlyActiveFocusable(s); animateHero(s.slides[s.activeIndex]); setTimeout(function () { loadNear(s); }, 1200); },
				slideChangeTransitionStart: function (s) { onlyActiveFocusable(s); loadNear(s); animateHero(s.slides[s.activeIndex]); },
				autoplayTimeLeft: function (s, ms, progress) {
					var b = pag && pag.querySelector('.swiper-pagination-bullet-active');
					if (b) b.style.setProperty('--p', (1 - progress).toFixed(3));
				}
			}
		});
		if (auto && hero.autoplay) {
			if (pag) pag.classList.add('has-progress');
			var setPlay = function (paused) {
				playBtn.setAttribute('aria-pressed', paused ? 'true' : 'false');
				var l = paused ? SL.labels.play : SL.labels.pause;
				playBtn.setAttribute('aria-label', l); playBtn.setAttribute('title', l);
			};
			var userPaused = false; // état choisi par le visiteur (indépendant de la pause au survol)
			if (playBtn) {
				playBtn.hidden = false; setPlay(false);
				playBtn.addEventListener('click', function () {
					userPaused = !userPaused;
					if (userPaused) hero.autoplay.stop(); else hero.autoplay.start();
					setPlay(userPaused);
				});
			}
			if (reduce) { userPaused = true; hero.autoplay.stop(); setPlay(true); }
		}
		if (n < 2) { $$('.hero-controls', heroEl).forEach(function (e) { e.style.display = 'none'; }); animateHero($('.hero-slide', heroEl)); }
	} else { $$('[data-hero]').forEach(function (e) { e.style.opacity = 1; }); }

	/* ---- Swiper : chantiers ---- */
	var projEl = $('.proj-swiper');
	if (projEl && window.Swiper) {
		new Swiper(projEl, {
			slidesPerView: 1.15, spaceBetween: 18, speed: 700, grabCursor: true, rewind: true,
			autoplay: SL.projects.auto && !reduce ? { delay: SL.projects.delay, disableOnInteraction: false, pauseOnMouseEnter: true } : false,
			navigation: { prevEl: '.proj-prev', nextEl: '.proj-next' },
			breakpoints: { 640: { slidesPerView: 2.1 }, 1024: { slidesPerView: 3 } }
		});
	}

	/* ---- Swiper : témoignages ---- */
	var testiEl = $('.testi-swiper');
	if (testiEl && window.Swiper) {
		new Swiper(testiEl, {
			slidesPerView: 1, spaceBetween: 20, speed: 700, grabCursor: true,
			autoplay: SL.testi.auto && !reduce ? { delay: SL.testi.delay, disableOnInteraction: false, pauseOnMouseEnter: true } : false,
			pagination: { el: '.testi-pagination', clickable: true },
			breakpoints: { 760: { slidesPerView: 2 }, 1100: { slidesPerView: 3 } }
		});
	}

	/* ---- Swiper : galerie d'un chantier ---- */
	var galEl = $('.gallery-swiper');
	if (galEl && window.Swiper) {
		new Swiper(galEl, { speed: 700, pagination: { el: '.gallery-swiper .swiper-pagination', clickable: true }, navigation: { prevEl: '.gal-prev', nextEl: '.gal-next' } });
	}

	/* ---- Swiper : repères (timeline) ---- */
	var tlEl = $('.timeline-swiper');
	if (tlEl && window.Swiper) {
		new Swiper(tlEl, {
			slidesPerView: 1.12, spaceBetween: 18, speed: 700, grabCursor: true,
			pagination: { el: '.timeline-progress', type: 'progressbar' },
			navigation: { prevEl: '.tl-prev', nextEl: '.tl-next' },
			breakpoints: { 640: { slidesPerView: 2.1 }, 1024: { slidesPerView: 3.2 } }
		});
	}

	/* ---- Swiper : galerie coverflow (À propos) ---- */
	var covEl = $('.cover-swiper');
	if (covEl && window.Swiper) {
		var nCov = $$('.swiper-slide', covEl).length;
		new Swiper(covEl, {
			effect: 'coverflow', centeredSlides: true, slidesPerView: 'auto', loop: nCov > 3, speed: 800, grabCursor: true,
			coverflowEffect: { rotate: 0, stretch: 0, depth: 160, modifier: 1, scale: .86, slideShadows: false },
			autoplay: SL.gallery.auto && !reduce ? { delay: SL.gallery.delay, disableOnInteraction: false, pauseOnMouseEnter: true } : false,
			pagination: { el: '.cover-pagination', clickable: true }
		});
	}

	/* ---- Filtres des chantiers ---- */
	var filters = $$('.filter[data-filter]'), items = $$('#projects-grid .grid-item');
	if (filters.length && items.length) {
		filters.forEach(function (f) {
			f.addEventListener('click', function (e) {
				e.preventDefault();
				var cat = f.getAttribute('data-filter');
				filters.forEach(function (o) { var on = o === f; o.classList.toggle('is-active', on); if (on) o.setAttribute('aria-current', 'true'); else o.removeAttribute('aria-current'); });
				try { history.replaceState(null, '', f.href); } catch (err) {}
				var show = items.filter(function (it) { return cat === '*' || (' ' + it.getAttribute('data-cats') + ' ').indexOf(' ' + cat + ' ') > -1; });
				var hide = items.filter(function (it) { return show.indexOf(it) < 0; });
				if (!hasGsap || reduce) {
					hide.forEach(function (it) { it.classList.add('is-hidden'); });
					show.forEach(function (it) { it.classList.remove('is-hidden'); it.style.opacity = 1; it.style.transform = 'none'; });
					return;
				}
				var visibleHide = hide.filter(function (it) { return !it.classList.contains('is-hidden'); });
				var reveal = function () {
					hide.forEach(function (it) { it.classList.add('is-hidden'); });
					show.forEach(function (it) { it.classList.remove('is-hidden'); });
					gsap.fromTo(show, { opacity: 0, y: 24, scale: .96 }, { opacity: 1, y: 0, scale: 1, duration: .55, ease: 'power3.out', stagger: .06, overwrite: true });
					if (window.ScrollTrigger) ScrollTrigger.refresh();
				};
				if (visibleHide.length) gsap.to(visibleHide, { opacity: 0, scale: .92, duration: .28, ease: 'power2.in', onComplete: reveal });
				else reveal();
			});
		});
	}

	/* ---- GSAP : apparition au scroll, compteurs, ligne de méthode ---- */
	if (!hasGsap || !window.ScrollTrigger || reduce) {
		$$('[data-reveal],[data-hero],[data-anim],[data-slide-in]').forEach(function (e) { e.style.opacity = 1; e.style.transform = 'none'; });
		$$('[data-img-reveal]').forEach(function (e) { e.style.clipPath = 'none'; });
		$$('[data-parallax-img]').forEach(function (e) { e.style.transform = 'none'; });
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

	/* ---- Pages intérieures : titre, images, parallaxe ---- */
	var heroIn = $$('[data-anim="hero-in"]');
	if (heroIn.length) gsap.from(heroIn, { y: 30, duration: .9, ease: 'power3.out', stagger: .08 });

	$$('[data-parallax]').forEach(function (el) {
		var f = parseFloat(el.getAttribute('data-parallax')) || .2;
		gsap.to(el, { yPercent: f * 40, ease: 'none', scrollTrigger: { trigger: el.parentNode, start: 'top top', end: 'bottom top', scrub: true } });
	});

	$$('[data-img-reveal]').forEach(function (fig) {
		var img = fig.querySelector('img');
		var tl = gsap.timeline({ scrollTrigger: { trigger: fig, start: 'top 85%', once: true } });
		tl.to(fig, { clipPath: 'inset(0% 0 0 0)', duration: 1.1, ease: 'power4.inOut' });
		if (img) tl.to(img, { scale: 1.02, duration: 1.4, ease: 'power3.out' }, '<.15');
	});
	$$('[data-parallax-img]').forEach(function (img) {
		var fig = img.closest('figure') || img.parentNode;
		gsap.fromTo(img, { yPercent: -5 }, { yPercent: 5, ease: 'none', scrollTrigger: { trigger: fig, start: 'top bottom', end: 'bottom top', scrub: true } });
	});

	var rtl = root.getAttribute('dir') === 'rtl';
	$$('[data-slide-in]').forEach(function (el) {
		gsap.fromTo(el, { x: rtl ? -60 : 60, opacity: 0 }, { x: 0, opacity: 1, duration: 1, ease: 'power3.out', scrollTrigger: { trigger: el, start: 'top 85%', once: true } });
	});

	$$('.milestone-year').forEach(function (y) {
		gsap.from(y, { y: 30, opacity: 0, duration: .8, ease: 'power3.out', scrollTrigger: { trigger: y, start: 'top 92%', once: true } });
	});
})();
