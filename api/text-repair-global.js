(function () {
  if (window.__omuGlobalTextRepairLoaded) return;
  window.__omuGlobalTextRepairLoaded = true;

  var ATTRS = ['placeholder', 'title', 'aria-label', 'alt'];
  var TOKEN_REPLACEMENTS = [
    ['테마蹂?', '테마별'],
    ['媛먯젙', '감정'],
    ['?곹솴', '상황'],
    ['?쒖옉', '시작'],
    ['?앹꽦', '생성'],
    ['?좏깮', '선택'],
    ['?낅젰', '입력'],
    ['?꾨즺', '완료'],
    ['?ㅽ뙣', '실패'],
    ['?몃옒', '노래'],
    ['?뚯븙', '음악'],
    ['?뚮쭏', '테마'],
    ['?ъ슜', '사용'],
    ['?쒓컙', '시간'],
    ['?쇱씠브러리', '라이브러리'],
    ['?덉뒿?덈떎', '되었습니다'],
    ['而⑦뀗筌????툢', '콘텐츠 음악'],
    ['??뽰삂', '제작'],
    ['??밴쉐', '생성'],
    ['移댄뀒怨좊━', '카테고리'],
    ['??몃빍??', '됩니다.'],
    ['??', '']
  ];

  function normalizeText(value) {
    var out = String(value == null ? '' : value);
    for (var i = 0; i < TOKEN_REPLACEMENTS.length; i += 1) {
      var bad = TOKEN_REPLACEMENTS[i][0];
      var good = TOKEN_REPLACEMENTS[i][1];
      if (out.indexOf(bad) !== -1) {
        out = out.split(bad).join(good);
      }
    }

    out = out
      .replace(/\s{2,}/g, ' ')
      .replace(/\s+([.,!?])/g, '$1')
      .trim();

    return out;
  }

  function looksBroken(value) {
    if (typeof value !== 'string' || value.length === 0) return false;
    return (
      value.indexOf('?') !== -1 ||
      /[媛蹂먯젙怨곹솴댁븘而諛釉濡猷⑦]/.test(value) ||
      /\uFFFD/.test(value)
    );
  }

  function shouldSkipElement(el) {
    if (!(el instanceof Element)) return true;
    return !!el.closest('script,style,pre,code,textarea,noscript');
  }

  function repairAttributes(el) {
    if (!(el instanceof Element)) return;
    for (var i = 0; i < ATTRS.length; i += 1) {
      var attr = ATTRS[i];
      if (!el.hasAttribute(attr)) continue;
      var before = el.getAttribute(attr) || '';
      if (!looksBroken(before)) continue;
      var after = normalizeText(before);
      if (after && after !== before) {
        el.setAttribute(attr, after);
      }
    }
  }

  function repairNodeText(node) {
    if (!node || node.nodeType !== Node.TEXT_NODE) return;
    var parent = node.parentElement;
    if (parent && shouldSkipElement(parent)) return;
    var before = node.nodeValue || '';
    if (!looksBroken(before)) return;
    var after = normalizeText(before);
    if (after && after !== before) {
      node.nodeValue = after;
    }
  }

  function repairTree(root) {
    if (!root) return;

    if (root.nodeType === Node.TEXT_NODE) {
      repairNodeText(root);
      return;
    }

    if (root.nodeType !== Node.ELEMENT_NODE) return;

    repairAttributes(root);

    var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    var node = walker.nextNode();
    while (node) {
      repairNodeText(node);
      node = walker.nextNode();
    }

    var all = root.querySelectorAll('*');
    for (var i = 0; i < all.length; i += 1) {
      repairAttributes(all[i]);
    }
  }

  function setText(selector, text) {
    var el = document.querySelector(selector);
    if (el) el.textContent = text;
  }

  function setPlaceholder(selector, text) {
    var el = document.querySelector(selector);
    if (el) el.setAttribute('placeholder', text);
  }

  function applyStudioOverrides() {
    var path = (window.location.pathname || '').toLowerCase();
    if (path.indexOf('/studio') !== 0) return;

    var navLabelByHref = {
      '/studio/': '테마별 제작',
      '/studio/music_creation.php': '장르별 제작',
      '/studio/situation_creation.php': '상황별 제작',
      '/studio/emotion_creation.php': '감정별 제작',
      '/studio/purpose_creation.php': '목적별 제작',
      '/studio/library.php': '내 음악함',
      '/studio/playlists.php': '플레이리스트',
      '/studio/explore.php': '탐색',
      '/studio/profile.php': '프로필',
      '/omu-admin/?page=dashboard': '관리자 대시보드'
    };

    document.querySelectorAll('aside nav a[href], #mobileMenu nav a[href]').forEach(function (a) {
      var href = String(a.getAttribute('href') || '').trim();
      if (navLabelByHref[href]) {
        a.textContent = navLabelByHref[href];
      }
    });

    document.querySelectorAll('aside nav button, #mobileMenu nav button').forEach(function (btn) {
      var txt = String(btn.textContent || '').trim().toLowerCase();
      if (txt === 'community') {
        btn.textContent = '커뮤니티';
      }
    });

    var creditsLabel = document.querySelector('#sidebarCredits')?.parentElement?.querySelector('p.text-xs');
    if (creditsLabel) creditsLabel.textContent = '보유 크레딧';
    var buyLink = document.querySelector('a[href=\"/studio/pricing.php\"]');
    if (buyLink) buyLink.textContent = '충전';
    var logoutTextBtn = document.querySelector('a[title=\"Logout\"]');
    if (logoutTextBtn) logoutTextBtn.textContent = '로그아웃';
    document.querySelectorAll('a[href^=\"/api/auth/logout.php\"]').forEach(function (a) {
      a.textContent = '로그아웃';
    });
    var mobileMenuToggle = document.querySelector('button[onclick*=\"toggleMobileMenu()\"]');
    if (mobileMenuToggle && mobileMenuToggle.textContent.trim().toLowerCase() === 'menu') {
      mobileMenuToggle.textContent = '메뉴';
    }
    var mobileMenuClose = document.querySelector('#mobileMenu button[onclick*=\"toggleMobileMenu()\"]');
    if (mobileMenuClose && mobileMenuClose.textContent.trim().toLowerCase() === 'close') {
      mobileMenuClose.textContent = '닫기';
    }
    var inboxBtn = document.querySelector('button[aria-label=\"Open messages\"]');
    if (inboxBtn) {
      var badge = inboxBtn.querySelector('#notifBadge');
      if (inboxBtn.firstChild && inboxBtn.firstChild.nodeType === Node.TEXT_NODE) {
        inboxBtn.firstChild.nodeValue = '메시지함';
      } else {
        inboxBtn.insertBefore(document.createTextNode('메시지함'), inboxBtn.firstChild || null);
      }
      if (badge) inboxBtn.appendChild(badge);
    }
    setText('#communityModal h3.text-lg.font-bold.text-white', '커뮤니티');
    setText('#communityModal p.text-xs.text-zinc-400', '공지사항');
    setText('#communityTabAnnouncements', '공지사항');
    setText('#communityTabInquiries', '문의하기');
    setText('#communityTabAdmin', '관리자');
    setText('#submitInquiryBtn', '문의 등록');
    setPlaceholder('#inquiryTitleInput', '제목을 입력하세요');
    setPlaceholder('#inquiryContentInput', '문의 내용을 입력해 주세요');
    setText('#adminSubTabAnnouncements', '공지 관리');
    setText('#adminSubTabInquiries', '문의 관리');
    setText('#adminPanelAnnouncements h4.text-sm.font-bold.text-white', '공지 작성');
    setText('#adminPanelInquiries option[value=\"\"]', '전체 상태');
    setText('#adminPanelInquiries option[value=\"pending\"]', '접수됨');
    setText('#adminPanelInquiries option[value=\"in_progress\"]', '처리중');
    setText('#adminPanelInquiries option[value=\"resolved\"]', '해결됨');
    setText('#adminPanelInquiries option[value=\"closed\"]', '종료됨');
    document.querySelectorAll('#communityModal button').forEach(function (btn) {
      if (String(btn.textContent || '').trim().toLowerCase() === 'close') {
        btn.textContent = '닫기';
      }
    });

    document.querySelectorAll('h3, p, a, button').forEach(function (el) {
      var txt = String(el.textContent || '').trim();
      if (txt === 'Recent Songs') el.textContent = '최근 생성 목록';
      if (txt === 'No recent songs.') el.textContent = '최근 생성한 곡이 없습니다.';
      if (txt === 'Loading...') el.textContent = '불러오는 중...';
      if (txt === 'Announcements') el.textContent = '공지사항';
      if (txt === 'Inquiries') el.textContent = '문의하기';
      if (txt === 'Admin') el.textContent = '관리자';
      if (txt === 'Admin Dashboard') el.textContent = '관리자 대시보드';
      if (txt === 'Theme Creation') el.textContent = '테마별 제작';
      if (txt === 'Genre Creation') el.textContent = '장르별 제작';
      if (txt === 'Situation Creation') el.textContent = '상황별 제작';
      if (txt === 'Emotion Creation') el.textContent = '감정별 제작';
      if (txt === 'Purpose Creation') el.textContent = '목적별 제작';
      if (txt === 'My Library') el.textContent = '내 음악함';
      if (txt === 'Playlists') el.textContent = '플레이리스트';
      if (txt === 'Explore') el.textContent = '탐색';
      if (txt === 'Profile') el.textContent = '프로필';
    });

    function applyCommon(options) {
      setText('h1.text-2xl.lg\\:text-3xl', options.title);
      setText('h1.text-2xl.lg\\:text-3xl + p.text-sm', options.desc);
      setText('#selectedCategoryName', '카테고리를 선택해 주세요');
      setText('#selectedCategoryDesc', '왼쪽 메뉴에서 카테고리를 선택하면 자동으로 프롬프트가 적용됩니다.');
      setPlaceholder('#nameInput', options.namePlaceholder);
      setPlaceholder('#additionalPromptInput', options.promptPlaceholder);

      if (document.getElementById('bgmPromptRandomBtn')) {
        setText('#bgmPromptRandomBtn', '무작위');
      }
      if (document.getElementById('bgmPromptClearBtn')) {
        setText('#bgmPromptClearBtn', '초기화');
      }
      if (document.getElementById('promptRandomBtn')) {
        setText('#promptRandomBtn', '무작위');
      }
      if (document.getElementById('promptClearBtn')) {
        setText('#promptClearBtn', '초기화');
      }

      var btnLabel = document.querySelector('#generateBtn span');
      if (btnLabel) btnLabel.textContent = options.generateLabel || '음악 생성 시작';

      var costText = document.querySelector('#generateBtn + p');
      if (costText) costText.textContent = '생성 시 1크레딧이 차감됩니다. (약 1~2분 소요)';

      var stepTitle = document.querySelector('form#generateForm h3.text-lg.font-semibold');
      if (stepTitle) stepTitle.textContent = '카테고리와 이름 설정';
    }

    if (path === '/studio/' || path === '/studio/index.php') {
      applyCommon({
        title: '테마별 제작',
        desc: '테마 카테고리를 선택하면 분위기에 맞는 음악 프롬프트가 자동 적용됩니다.',
        namePlaceholder: '예: 여름 바다 드라이브',
        promptPlaceholder: '원하는 분위기, 템포, 악기 구성 등을 자유롭게 입력해 주세요.',
        generateLabel: '테마 음악 생성'
      });
      return;
    }

    if (path === '/studio/music_creation.php') {
      applyCommon({
        title: '장르별 제작',
        desc: '장르 카테고리를 선택하고 원하는 느낌을 입력해 음악을 제작합니다.',
        namePlaceholder: '예: 감성 R&B 미드템포',
        promptPlaceholder: '장르 특징, 리듬, 악기 구성, 레퍼런스를 입력해 주세요.',
        generateLabel: '장르 음악 생성'
      });
      return;
    }

    if (path === '/studio/situation_creation.php') {
      applyCommon({
        title: '상황별 제작',
        desc: '상황에 맞는 음악을 빠르게 제작할 수 있습니다.',
        namePlaceholder: '예: 카페 브이로그 배경음악',
        promptPlaceholder: '사용 상황, 분위기, 템포를 구체적으로 입력해 주세요.',
        generateLabel: '상황 음악 생성'
      });
      return;
    }

    if (path === '/studio/emotion_creation.php') {
      applyCommon({
        title: '감정별 제작',
        desc: '감정 흐름과 무드를 반영한 음악을 제작합니다.',
        namePlaceholder: '예: 따뜻하고 몽환적인 감성',
        promptPlaceholder: '감정 키워드, 전개, 악기 톤을 입력해 주세요.',
        generateLabel: '감정 음악 생성'
      });
      return;
    }

    if (path === '/studio/purpose_creation.php') {
      applyCommon({
        title: '목적별 제작',
        desc: '광고, 영상, 숏폼 등 목적에 최적화된 음악을 제작합니다.',
        namePlaceholder: '예: 브랜드 소개 영상 오프닝',
        promptPlaceholder: '목적, 타깃, 사용 매체에 맞는 요청을 입력해 주세요.',
        generateLabel: '목적 음악 생성'
      });
      return;
    }

    if (path === '/studio/bgm.php') {
      applyCommon({
        title: 'BGM & 콘텐츠 음악 제작',
        desc: '영상, 숏폼, 방송, 전시에 맞는 배경음악을 빠르게 제작합니다.',
        namePlaceholder: '예: 여행 브이로그 로파이',
        promptPlaceholder: '원하는 BPM, 무드, 악기, 루프 성향을 입력해 주세요.',
        generateLabel: 'BGM 생성 시작'
      });

      setText('h3.text-base.font-bold.text-cyan-100.mb-1', 'BGM 전용 제작 모드');
      return;
    }
  }

  function patchAlert() {
    if (window.__omuAlertRepairPatched || typeof window.alert !== 'function') return;
    var originalAlert = window.alert.bind(window);
    window.alert = function (message) {
      var txt = String(message == null ? '' : message);
      if (looksBroken(txt)) {
        txt = normalizeText(txt);
      }
      return originalAlert(txt);
    };
    window.__omuAlertRepairPatched = true;
  }

  function start() {
    patchAlert();
    if (document.body) {
      repairTree(document.body);
      applyStudioOverrides();
    }

    var observer = new MutationObserver(function (mutations) {
      for (var i = 0; i < mutations.length; i += 1) {
        var m = mutations[i];
        if (m.type === 'characterData') {
          repairTree(m.target);
        } else if (m.type === 'attributes') {
          repairAttributes(m.target);
        } else {
          for (var j = 0; j < m.addedNodes.length; j += 1) {
            repairTree(m.addedNodes[j]);
          }
        }
      }
      applyStudioOverrides();
    });

    if (document.body) {
      observer.observe(document.body, {
        childList: true,
        subtree: true,
        characterData: true,
        attributes: true,
        attributeFilter: ATTRS
      });
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start, { once: true });
  } else {
    start();
  }
})();
