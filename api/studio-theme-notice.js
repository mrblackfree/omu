(function () {
  if (window.__omuStudioThemeNoticeLoaded) return;
  window.__omuStudioThemeNoticeLoaded = true;

  function init() {
    var payload = window.__omuStudioThemeNoticePayload;
    if (!payload || typeof payload !== 'object') return;

    var modal = document.getElementById('studioThemeNoticeModal');
    if (!modal) return;

    var version = String(payload.version || 'default');
    var dismissKey = 'omu_studio_theme_notice_' + version;
    if (payload.show_once) {
      try {
        if (localStorage.getItem(dismissKey) === '1') return;
      } catch (e) {}
    }

    var titleEl = document.getElementById('studioThemeNoticeTitle');
    var subtitleEl = document.getElementById('studioThemeNoticeSubtitle');
    var bodyEl = document.getElementById('studioThemeNoticeBody');
    var badgeEl = document.getElementById('studioThemeNoticeBadge');
    var imageEl = document.getElementById('studioThemeNoticeImage');
    var imageFallbackEl = document.getElementById('studioThemeNoticeImageFallback');
    var prevBtnEl = document.getElementById('studioThemeNoticePrev');
    var nextBtnEl = document.getElementById('studioThemeNoticeNext');
    var counterEl = document.getElementById('studioThemeNoticeCounter');
    var paginationEl = document.getElementById('studioThemeNoticePagination');
    var closeBtnEl = document.getElementById('studioThemeNoticeCloseButton');
    var mobileCloseBtnEl = document.getElementById('studioThemeNoticeMobileClose');
    var backdropEl = document.getElementById('studioThemeNoticeBackdrop');
    var primaryEl = document.getElementById('studioThemeNoticePrimary');
    var secondaryEl = document.getElementById('studioThemeNoticeSecondary');
    var visualEl = document.getElementById('studioThemeNoticeVisual');
    var textWrapEl = document.getElementById('studioThemeNoticeTextWrap');

    function resolveImageUrl(value) {
      var raw = String(value || '').trim();
      if (!raw) return '';
      if (/^(https?:)?\/\//i.test(raw) || raw.indexOf('data:') === 0 || raw.indexOf('blob:') === 0) return raw;
      var uploadsPos = raw.toLowerCase().indexOf('/uploads/');
      if (uploadsPos >= 0) return raw.substring(uploadsPos);
      return '/' + raw.replace(/^\/+/, '');
    }

    var maxSlides = Number(payload.max_slides || 20);
    if (!Number.isFinite(maxSlides) || maxSlides < 1) maxSlides = 20;
    maxSlides = Math.min(maxSlides, 50);

    var defaultBody = String(payload.body || '');
    var slides = [];

    if (Array.isArray(payload.slides)) {
      payload.slides.forEach(function (item) {
        if (!item || typeof item !== 'object') return;
        var imageUrl = resolveImageUrl(item.image_url || item.image || item.url);
        var detail = String(item.detail || item.body || '').trim();
        if (!imageUrl && !detail) return;
        slides.push({
          image_url: imageUrl,
          detail: detail
        });
      });
    }

    if (slides.length === 0 && Array.isArray(payload.images)) {
      payload.images.forEach(function (item) {
        var imageUrl = resolveImageUrl(item);
        if (!imageUrl) return;
        slides.push({
          image_url: imageUrl,
          detail: ''
        });
      });
    }

    if (slides.length === 0) {
      slides.push({
        image_url: resolveImageUrl(payload.image_url || ''),
        detail: String(payload.body || '').trim()
      });
    }

    slides = slides.slice(0, maxSlides);
    var activeSlideIndex = 0;

    function closeModal() {
      modal.classList.add('hidden');
      modal.setAttribute('aria-hidden', 'true');
      document.body.classList.remove('overflow-hidden');
      if (payload.show_once) {
        try {
          localStorage.setItem(dismissKey, '1');
        } catch (e) {}
      }
    }

    function wireLink(element, label, href, closeOnClick) {
      if (!element) return;
      var text = String(label || '').trim();
      if (!text) {
        element.classList.add('hidden');
        return;
      }
      element.classList.remove('hidden');
      element.textContent = text;

      var link = String(href || '').trim();
      if (!link) {
        element.removeAttribute('href');
        element.addEventListener('click', function (event) {
          event.preventDefault();
          closeModal();
        });
        return;
      }

      element.setAttribute('href', link);
      if (closeOnClick) {
        element.addEventListener('click', function () {
          closeModal();
        });
      }
    }

    function renderPagination() {
      if (!paginationEl) return;

      if (slides.length <= 1) {
        paginationEl.innerHTML = '';
        paginationEl.classList.add('hidden');
        return;
      }

      paginationEl.classList.remove('hidden');
      paginationEl.innerHTML = slides.map(function (_slide, idx) {
        var activeClass = idx === activeSlideIndex
          ? 'bg-white/90 border-white/80'
          : 'bg-white/25 border-white/30 hover:bg-white/45';
        return '<button type="button" data-notice-slide="' + idx + '" class="w-2.5 h-2.5 rounded-full border transition ' + activeClass + '" aria-label="공지 ' + (idx + 1) + '번"></button>';
      }).join('');

      paginationEl.querySelectorAll('[data-notice-slide]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var idx = Number(btn.getAttribute('data-notice-slide') || 0);
          showSlide(idx, true);
        });
      });
    }

    function playSlideTransition() {
      [visualEl, textWrapEl].forEach(function (el) {
        if (!el) return;
        el.classList.add('opacity-0', 'translate-y-1');
      });

      requestAnimationFrame(function () {
        requestAnimationFrame(function () {
          [visualEl, textWrapEl].forEach(function (el) {
            if (!el) return;
            el.classList.remove('opacity-0', 'translate-y-1');
          });
        });
      });
    }

    function showSlide(index, animate) {
      if (!imageEl || !imageFallbackEl) return;

      if (slides.length === 0) {
        imageEl.classList.add('hidden');
        imageFallbackEl.classList.remove('hidden');
        if (bodyEl) bodyEl.textContent = defaultBody;
        if (prevBtnEl) prevBtnEl.classList.add('hidden');
        if (nextBtnEl) nextBtnEl.classList.add('hidden');
        if (counterEl) counterEl.classList.add('hidden');
        renderPagination();
        return;
      }

      var total = slides.length;
      activeSlideIndex = ((index % total) + total) % total;
      var slide = slides[activeSlideIndex] || {};
      var imageUrl = resolveImageUrl(slide.image_url || '');
      var detailText = String(slide.detail || '').trim();

      if (imageUrl) {
        imageEl.src = imageUrl;
        imageEl.classList.remove('hidden');
        imageFallbackEl.classList.add('hidden');
      } else {
        imageEl.removeAttribute('src');
        imageEl.classList.add('hidden');
        imageFallbackEl.classList.remove('hidden');
      }

      if (bodyEl) {
        bodyEl.textContent = detailText !== '' ? detailText : defaultBody;
      }

      if (prevBtnEl) prevBtnEl.classList.toggle('hidden', total <= 1);
      if (nextBtnEl) nextBtnEl.classList.toggle('hidden', total <= 1);
      if (counterEl) {
        if (total <= 1) {
          counterEl.classList.add('hidden');
        } else {
          counterEl.classList.remove('hidden');
          counterEl.textContent = (activeSlideIndex + 1) + ' / ' + total;
        }
      }

      renderPagination();

      if (animate) {
        playSlideTransition();
      }
    }

    if (badgeEl) badgeEl.textContent = String(payload.badge || 'NEW');
    if (titleEl) titleEl.textContent = String(payload.title || '');
    if (subtitleEl) subtitleEl.textContent = String(payload.subtitle || '');
    if (bodyEl) bodyEl.textContent = defaultBody;

    wireLink(primaryEl, payload.primary_label, payload.primary_url, true);
    wireLink(secondaryEl, payload.secondary_label, payload.secondary_url, true);

    if (prevBtnEl) prevBtnEl.addEventListener('click', function () { showSlide(activeSlideIndex - 1, true); });
    if (nextBtnEl) nextBtnEl.addEventListener('click', function () { showSlide(activeSlideIndex + 1, true); });
    if (closeBtnEl) closeBtnEl.addEventListener('click', closeModal);
    if (mobileCloseBtnEl) mobileCloseBtnEl.addEventListener('click', closeModal);
    if (backdropEl) backdropEl.addEventListener('click', closeModal);

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
        closeModal();
        return;
      }
      if (modal.classList.contains('hidden') || slides.length <= 1) return;
      if (event.key === 'ArrowLeft') showSlide(activeSlideIndex - 1, true);
      if (event.key === 'ArrowRight') showSlide(activeSlideIndex + 1, true);
    });

    var touchStartX = 0;
    var touchStartY = 0;
    if (visualEl) {
      visualEl.addEventListener('touchstart', function (event) {
        var t = event.touches && event.touches[0];
        if (!t) return;
        touchStartX = t.clientX;
        touchStartY = t.clientY;
      }, { passive: true });

      visualEl.addEventListener('touchend', function (event) {
        if (slides.length <= 1) return;
        var t = event.changedTouches && event.changedTouches[0];
        if (!t) return;
        var dx = t.clientX - touchStartX;
        var dy = t.clientY - touchStartY;
        if (Math.abs(dx) < 30 || Math.abs(dx) < Math.abs(dy)) return;
        if (dx < 0) showSlide(activeSlideIndex + 1, true);
        if (dx > 0) showSlide(activeSlideIndex - 1, true);
      }, { passive: true });
    }

    setTimeout(function () {
      showSlide(0, false);
      modal.classList.remove('hidden');
      modal.setAttribute('aria-hidden', 'false');
      document.body.classList.add('overflow-hidden');
      playSlideTransition();
    }, 260);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init, { once: true });
  } else {
    init();
  }
})();
