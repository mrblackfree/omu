(function () {
  if (window.__omuCommunityUiLoaded) return;
  window.__omuCommunityUiLoaded = true;

  function getCfg() {
    return window.__omuCommunityUiConfig || {};
  }

  var STATUS_LABELS = {
    pending: '접수됨',
    in_progress: '처리중',
    resolved: '해결됨',
    closed: '종료됨'
  };

  var CATEGORY_LABELS = {
    general: '일반 문의',
    bug: '버그/오류',
    feature: '기능 요청',
    payment: '결제 문의',
    account: '계정 문의',
    other: '기타'
  };

  var API_FALLBACKS = {
    '/api/community_announcements.php': '/api/community/announcements.php',
    '/api/community_inquiries.php': '/api/community/inquiries.php',
    '/api/community/announcements.php': '/api/community_announcements.php',
    '/api/community/inquiries.php': '/api/community_inquiries.php'
  };
  var adminAnnouncementEditId = null;
  var adminAnnouncementCache = {};
  var adminInquiryCache = {};

  function h(value) {
    var div = document.createElement('div');
    div.textContent = String(value == null ? '' : value);
    return div.innerHTML;
  }

  function timeAgo(dateStr) {
    if (!dateStr) return '방금 전';
    var diff = (Date.now() - new Date(dateStr).getTime()) / 1000;
    if (diff < 60) return '방금 전';
    if (diff < 3600) return Math.floor(diff / 60) + '분 전';
    if (diff < 86400) return Math.floor(diff / 3600) + '시간 전';
    if (diff < 604800) return Math.floor(diff / 86400) + '일 전';
    return String(dateStr).split(' ')[0];
  }

  function normalizeShareUrl(rawUrl) {
    try {
      var parsed = new URL(String(rawUrl || '').trim(), window.location.origin);
      var host = (parsed.hostname || '').toLowerCase();
      var isLocal = host === 'localhost' || host === '127.0.0.1' || host === '::1' || host.endsWith('.local');
      if (parsed.protocol === 'http:' && !isLocal) {
        parsed.protocol = 'https:';
      }
      return parsed.toString();
    } catch (e) {
      return '';
    }
  }

  function resolveCommunityFallbackUrl(url) {
    try {
      var parsed = new URL(url, window.location.origin);
      var fallbackPath = API_FALLBACKS[parsed.pathname];
      if (!fallbackPath) return '';
      return fallbackPath + (parsed.search || '');
    } catch (e) {
      return '';
    }
  }

  async function communityFetchRaw(url, options) {
    var response = await fetch(url, options);
    if (response.status !== 404) return response;

    var fallbackUrl = resolveCommunityFallbackUrl(url);
    if (!fallbackUrl || fallbackUrl === url) return response;
    return fetch(fallbackUrl, options);
  }

  async function communityFetchJson(url, options) {
    var opts = options || {};
    var reqHeaders = Object.assign({ Accept: 'application/json' }, opts.headers || {});
    var requestOptions = Object.assign({ credentials: 'same-origin' }, opts, { headers: reqHeaders });

    var res = await communityFetchRaw(url, requestOptions);
    var raw = await res.text();
    var trimmed = raw ? raw.trim() : '';
    var data = null;

    if (trimmed !== '') {
      try {
        data = JSON.parse(trimmed);
      } catch (e) {
        var firstBrace = trimmed.indexOf('{');
        var lastBrace = trimmed.lastIndexOf('}');
        if (firstBrace !== -1 && lastBrace > firstBrace) {
          try {
            data = JSON.parse(trimmed.slice(firstBrace, lastBrace + 1));
          } catch (_) {
            data = null;
          }
        }
        if (!data) {
          var preview = trimmed.replace(/\s+/g, ' ').slice(0, 180);
          throw new Error('JSON 파싱 실패 (HTTP ' + res.status + ') - ' + (preview || 'empty response'));
        }
      }
    }

    if (!data || typeof data !== 'object') {
      data = { success: false, error: '응답을 해석하지 못했습니다.' };
    }

    if (!res.ok && data.success !== false) {
      data.success = false;
      data.error = data.error || ('HTTP ' + res.status);
    }

    return data;
  }

  function setInviteStatus(message) {
    var status = document.getElementById('inviteCopyStatus');
    if (status) status.textContent = message;
  }

  window.openInviteRewardModal = function () {
    var modal = document.getElementById('inviteRewardModal');
    if (modal) modal.classList.remove('hidden');
  };

  window.closeInviteRewardModal = function () {
    var modal = document.getElementById('inviteRewardModal');
    if (modal) modal.classList.add('hidden');
  };

  window.shareInviteLink = async function () {
    var input = document.getElementById('inviteLinkInput');
    if (!input) return;
    var inviteLink = normalizeShareUrl(input.value);
    if (!inviteLink) return;

    try {
      await navigator.clipboard.writeText(inviteLink);
    } catch (e) {
      input.select();
      document.execCommand('copy');
    }
    setInviteStatus('초대 링크가 복사되었습니다.');
  };

  window.copyInviteLink = window.shareInviteLink;

  window.shareInviteToKakao = async function () {
    var cfg = getCfg();
    var key = String(cfg.kakaoJsKey || '').trim();

    var input = document.getElementById('inviteLinkInput');
    var inviteLink = normalizeShareUrl(input ? input.value : '');
    if (!inviteLink) return;

    if (!key) {
      await window.shareInviteLink();
      return;
    }

    function sendKakao() {
      try {
        if (!window.Kakao) return false;
        if (!window.Kakao.isInitialized()) {
          window.Kakao.init(key);
        }
        if (!window.Kakao.Share || typeof window.Kakao.Share.sendDefault !== 'function') return false;
        window.Kakao.Share.sendDefault({
          objectType: 'text',
          text: 'OMU 친구 초대\n음악 제작을 함께 시작해보세요.',
          link: {
            mobileWebUrl: inviteLink,
            webUrl: inviteLink
          },
          buttonTitle: '초대 링크 열기'
        });
        return true;
      } catch (err) {
        console.error('shareInviteToKakao failed:', err);
        return false;
      }
    }

    if (sendKakao()) return;

    await new Promise(function (resolve) {
      var script = document.createElement('script');
      script.src = 'https://developers.kakao.com/sdk/js/kakao.min.js';
      script.onload = function () { resolve(); };
      script.onerror = function () { resolve(); };
      document.head.appendChild(script);
    });

    if (!sendKakao()) {
      await window.shareInviteLink();
    }
  };

  window.openCommunityModal = function () {
    var modal = document.getElementById('communityModal');
    if (!modal) return;
    modal.classList.remove('hidden');
    loadAnnouncements();
  };

  window.closeCommunityModal = function () {
    var modal = document.getElementById('communityModal');
    if (modal) modal.classList.add('hidden');
  };

  window.switchCommunityTab = function (tab) {
    document.querySelectorAll('.community-tab').forEach(function (node) { node.classList.remove('active'); });
    document.querySelectorAll('.community-panel').forEach(function (node) { node.classList.add('hidden'); });

    var tabBtn = document.getElementById('communityTab' + tab.charAt(0).toUpperCase() + tab.slice(1));
    var panel = document.getElementById('communityPanel' + tab.charAt(0).toUpperCase() + tab.slice(1));
    if (tabBtn) tabBtn.classList.add('active');
    if (panel) panel.classList.remove('hidden');

    if (tab === 'announcements') loadAnnouncements();
    if (tab === 'inquiries') loadInquiries();
    if (tab === 'admin') {
      loadAdminAnnouncements();
      loadAdminInquiries();
    }
  };

  window.switchAdminSubTab = function (sub) {
    document.querySelectorAll('.admin-sub-tab').forEach(function (node) { node.classList.remove('active'); });
    document.querySelectorAll('.admin-sub-panel').forEach(function (node) { node.classList.add('hidden'); });

    if (sub === 'manage-announcements') {
      document.getElementById('adminSubTabAnnouncements')?.classList.add('active');
      document.getElementById('adminPanelAnnouncements')?.classList.remove('hidden');
      loadAdminAnnouncements();
    } else {
      document.getElementById('adminSubTabInquiries')?.classList.add('active');
      document.getElementById('adminPanelInquiries')?.classList.remove('hidden');
      loadAdminInquiries();
    }
  };

  function resetAdminAnnouncementEditState(clearFields) {
    adminAnnouncementEditId = null;
    var titleNode = document.getElementById('adminAnnouncementFormTitle');
    if (titleNode) titleNode.textContent = '새 공지 작성';
    var submitNode = document.getElementById('adminAnnouncementSubmitBtn');
    if (submitNode) submitNode.textContent = '공지 등록';
    var cancelNode = document.getElementById('adminAnnouncementCancelBtn');
    if (cancelNode) cancelNode.classList.add('hidden');

    if (clearFields) {
      var titleInput = document.getElementById('adminAnnouncementTitle');
      var contentInput = document.getElementById('adminAnnouncementContent');
      var pinnedInput = document.getElementById('adminAnnouncementPinned');
      if (titleInput) titleInput.value = '';
      if (contentInput) contentInput.value = '';
      if (pinnedInput) pinnedInput.checked = false;
    }
  }

  window.adminCancelAnnouncementEdit = function () {
    resetAdminAnnouncementEditState(true);
  };

  window.adminEditAnnouncement = function (id) {
    var key = String(Number(id || 0));
    var announcement = adminAnnouncementCache[key];
    if (!announcement) {
      alert('수정할 공지를 찾을 수 없습니다. 목록을 새로고침해 주세요.');
      return;
    }

    adminAnnouncementEditId = Number(announcement.id || 0);
    var titleInput = document.getElementById('adminAnnouncementTitle');
    var contentInput = document.getElementById('adminAnnouncementContent');
    var pinnedInput = document.getElementById('adminAnnouncementPinned');
    var titleNode = document.getElementById('adminAnnouncementFormTitle');
    var submitNode = document.getElementById('adminAnnouncementSubmitBtn');
    var cancelNode = document.getElementById('adminAnnouncementCancelBtn');

    if (titleInput) titleInput.value = String(announcement.title || '');
    if (contentInput) contentInput.value = String(announcement.content || '');
    if (pinnedInput) pinnedInput.checked = Number(announcement.is_pinned || 0) === 1;
    if (titleNode) titleNode.textContent = '공지 수정';
    if (submitNode) submitNode.textContent = '공지 수정 저장';
    if (cancelNode) cancelNode.classList.remove('hidden');

    var formCard = document.getElementById('adminAnnouncementFormCard');
    if (formCard && typeof formCard.scrollIntoView === 'function') {
      formCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    if (titleInput && typeof titleInput.focus === 'function') titleInput.focus();
  };

  async function loadAnnouncements() {
    var container = document.getElementById('announcementsList');
    if (!container) return;

    try {
      var data = await communityFetchJson('/api/community_announcements.php?limit=30');
      if (!data.success) {
        container.innerHTML = '<p class="text-sm text-red-400 text-center py-4">' + h(data.error || '공지를 불러오지 못했습니다.') + '</p>';
        return;
      }

      var list = data.announcements || [];
      if (!list.length) {
        container.innerHTML = '<p class="text-sm text-zinc-500 text-center py-8">등록된 공지가 없습니다.</p>';
        return;
      }

      container.innerHTML = list.map(function (a) {
        var tag = a.is_pinned == 1 ? '고정' : '공지';
        return (
          '<div class="community-announcement-card ' + (a.is_pinned == 1 ? 'pinned' : '') + '" onclick="this.querySelector(\'.ann-body\')?.classList.toggle(\'hidden\')" style="cursor:pointer">' +
            '<div class="flex items-start gap-3">' +
              '<span class="text-cyan-300 text-[11px] mt-0.5 font-semibold">' + tag + '</span>' +
              '<div class="flex-1 min-w-0">' +
                '<p class="text-sm font-semibold text-white truncate">' + h(a.title) + '</p>' +
                '<p class="text-[11px] text-zinc-500 mt-0.5">' + timeAgo(a.created_at) + '</p>' +
                '<div class="ann-body hidden mt-3 text-sm text-zinc-300 whitespace-pre-wrap border-t border-zinc-800/50 pt-3">' + h(a.content) + '</div>' +
              '</div>' +
            '</div>' +
          '</div>'
        );
      }).join('');
    } catch (e) {
      container.innerHTML = '<p class="text-sm text-red-400 text-center py-4">' + h(e.message || '공지를 불러오지 못했습니다.') + '</p>';
    }
  }

  async function loadInquiries() {
    var container = document.getElementById('inquiriesList');
    if (!container) return;

    try {
      var data = await communityFetchJson('/api/community_inquiries.php?limit=30');
      if (!data.success) {
        container.innerHTML = '<p class="text-sm text-red-400 text-center py-4">' + h(data.error || '문의를 불러오지 못했습니다.') + '</p>';
        return;
      }

      var list = data.inquiries || [];
      if (!list.length) {
        container.innerHTML = '<p class="text-sm text-zinc-500 text-center py-8">등록된 문의가 없습니다.</p>';
        return;
      }

      container.innerHTML = list.map(function (q) {
        var status = STATUS_LABELS[q.status] || q.status;
        var category = CATEGORY_LABELS[q.category] || q.category;
        return (
          '<div class="community-announcement-card" onclick="this.querySelector(\'.inq-body\')?.classList.toggle(\'hidden\')" style="cursor:pointer">' +
            '<div class="flex items-center gap-2 mb-1">' +
              '<span class="inquiry-status ' + h(q.status || '') + '">' + h(status) + '</span>' +
              '<span class="text-[10px] text-zinc-500">' + h(category) + '</span>' +
              '<span class="text-[10px] text-zinc-600 ml-auto">' + h(timeAgo(q.created_at)) + '</span>' +
            '</div>' +
            '<p class="text-sm font-semibold text-white truncate">' + h(q.title) + '</p>' +
            '<div class="inq-body hidden mt-3 border-t border-zinc-800/50 pt-3 space-y-3">' +
              '<div class="text-sm text-zinc-300 whitespace-pre-wrap">' + h(q.content) + '</div>' +
              (q.admin_reply
                ? '<div class="rounded-xl bg-cyan-500/10 border border-cyan-500/20 p-3"><p class="text-[10px] text-cyan-300 font-semibold mb-1">관리자 답변</p><p class="text-sm text-zinc-200 whitespace-pre-wrap">' + h(q.admin_reply) + '</p></div>'
                : '<p class="text-xs text-zinc-500">아직 답변이 없습니다.</p>') +
            '</div>' +
          '</div>'
        );
      }).join('');
    } catch (e) {
      container.innerHTML = '<p class="text-sm text-red-400 text-center py-4">' + h(e.message || '문의를 불러오지 못했습니다.') + '</p>';
    }
  }

  window.submitInquiry = async function () {
    var btn = document.getElementById('submitInquiryBtn');
    var category = document.getElementById('inquiryCategoryInput')?.value || 'general';
    var title = document.getElementById('inquiryTitleInput')?.value.trim();
    var content = document.getElementById('inquiryContentInput')?.value.trim();

    if (!title || !content) {
      alert('제목과 내용을 입력해 주세요.');
      return;
    }

    if (btn) {
      btn.disabled = true;
      btn.textContent = '등록 중...';
    }

    try {
      var data = await communityFetchJson('/api/community_inquiries.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ category: category, title: title, content: content })
      });

      if (data.success) {
        document.getElementById('inquiryTitleInput').value = '';
        document.getElementById('inquiryContentInput').value = '';
        loadInquiries();
        alert('문의가 등록되었습니다.');
      } else {
        alert(data.error || '문의 등록에 실패했습니다.');
      }
    } catch (e) {
      alert('문의 등록 중 오류가 발생했습니다.');
    }

    if (btn) {
      btn.disabled = false;
      btn.textContent = '문의 등록';
    }
  };

  window.adminCreateAnnouncement = async function () {
    var title = document.getElementById('adminAnnouncementTitle')?.value.trim();
    var content = document.getElementById('adminAnnouncementContent')?.value.trim();
    var isPinned = document.getElementById('adminAnnouncementPinned')?.checked || false;

    if (!title || !content) {
      alert('제목과 내용을 입력해 주세요.');
      return;
    }

    try {
      var isEditMode = Number(adminAnnouncementEditId || 0) > 0;
      var payload = { title: title, content: content, is_pinned: isPinned };
      if (isEditMode) payload.id = Number(adminAnnouncementEditId);

      var data = await communityFetchJson('/api/community_announcements.php', {
        method: isEditMode ? 'PUT' : 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });

      if (data.success) {
        resetAdminAnnouncementEditState(true);
        loadAdminAnnouncements();
        loadAnnouncements();
        alert(isEditMode ? '공지가 수정되었습니다.' : '공지가 등록되었습니다.');
      } else {
        alert(data.error || (isEditMode ? '공지 수정에 실패했습니다.' : '공지 저장에 실패했습니다.'));
      }
    } catch (e) {
      alert('공지 저장 중 오류가 발생했습니다.');
    }
  };

  async function loadAdminAnnouncements() {
    var container = document.getElementById('adminAnnouncementsList');
    if (!container) return;

    try {
      var data = await communityFetchJson('/api/community_announcements.php?limit=50');
      if (!data.success) {
        container.innerHTML = '<p class="text-xs text-red-400 text-center py-4">' + h(data.error || '불러오기 실패') + '</p>';
        return;
      }

      var list = data.announcements || [];
      if (!list.length) {
        container.innerHTML = '<p class="text-xs text-zinc-500 text-center py-4">공지 없음</p>';
        adminAnnouncementCache = {};
        return;
      }
      adminAnnouncementCache = {};
      list.forEach(function (a) {
        adminAnnouncementCache[String(Number(a.id || 0))] = a;
      });

      container.innerHTML = list.map(function (a) {
        return (
          '<div class="community-announcement-card ' + (a.is_pinned == 1 ? 'pinned' : '') + '">' +
            '<div class="flex items-center justify-between gap-2">' +
              '<div class="min-w-0 flex-1">' +
                '<p class="text-sm font-semibold text-white truncate">' + (a.is_pinned == 1 ? '[고정] ' : '') + h(a.title) + '</p>' +
                '<p class="text-[11px] text-zinc-500">' + timeAgo(a.created_at) + '</p>' +
              '</div>' +
              '<button type="button" onclick="adminEditAnnouncement(' + Number(a.id || 0) + ')" class="px-2 py-1 text-[11px] rounded-lg border border-cyan-500/30 bg-cyan-500/10 text-cyan-200 hover:bg-cyan-500/20 transition">수정</button>' +
              '<button type="button" onclick="adminDeleteAnnouncement(' + Number(a.id || 0) + ')" class="p-1.5 rounded-lg hover:bg-red-500/20 text-zinc-500 hover:text-red-400 transition">삭제</button>' +
            '</div>' +
          '</div>'
        );
      }).join('');
    } catch (e) {
      container.innerHTML = '<p class="text-xs text-red-400 text-center py-4">' + h(e.message || '불러오기 실패') + '</p>';
    }
  }

  window.adminDeleteAnnouncement = async function (id) {
    if (!confirm('이 공지를 삭제하시겠습니까?')) return;
    try {
      var data = await communityFetchJson('/api/community_announcements.php', {
        method: 'DELETE',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: id })
      });
      if (!data.success) {
        alert(data.error || '삭제 실패');
        return;
      }
      if (Number(adminAnnouncementEditId || 0) === Number(id || 0)) {
        resetAdminAnnouncementEditState(true);
      }
      loadAdminAnnouncements();
      loadAnnouncements();
    } catch (e) {
      alert('삭제 중 오류가 발생했습니다.');
    }
  };

  window.loadAdminInquiries = async function () {
    var container = document.getElementById('adminInquiriesList');
    if (!container) return;

    var status = document.getElementById('adminInquiryFilter')?.value || '';
    try {
      var data = await communityFetchJson('/api/community_inquiries.php?limit=50&status=' + encodeURIComponent(status));
      if (!data.success) {
        container.innerHTML = '<p class="text-xs text-red-400 text-center py-4">' + h(data.error || '불러오기 실패') + '</p>';
        return;
      }

      var list = data.inquiries || [];
      if (!list.length) {
        container.innerHTML = '<p class="text-xs text-zinc-500 text-center py-4">문의 없음</p>';
        adminInquiryCache = {};
        return;
      }
      adminInquiryCache = {};
      list.forEach(function (q) {
        adminInquiryCache[String(Number(q.id || 0))] = q;
      });

      container.innerHTML = list.map(function (q) {
        var statusText = STATUS_LABELS[q.status] || q.status;
        var categoryText = CATEGORY_LABELS[q.category] || q.category;
        return (
          '<div class="community-announcement-card">' +
            '<div class="flex items-center gap-2 mb-1">' +
              '<span class="inquiry-status ' + h(q.status || '') + '">' + h(statusText) + '</span>' +
              '<span class="text-[10px] text-zinc-500">' + h(categoryText) + '</span>' +
              '<span class="text-[10px] text-zinc-400">' + h(q.user_name || '') + ' (' + h(q.user_email || '') + ')</span>' +
              '<span class="text-[10px] text-zinc-600 ml-auto">' + h(timeAgo(q.created_at)) + '</span>' +
            '</div>' +
            '<p class="text-sm font-semibold text-white mb-1">' + h(q.title) + '</p>' +
            '<p class="text-xs text-zinc-400 mb-2 whitespace-pre-wrap">' + h(q.content) + '</p>' +
            '<div class="flex items-center gap-2 mt-2">' +
              '<select onchange="adminUpdateInquiryStatus(' + Number(q.id || 0) + ', this.value)" class="px-2 py-1 rounded-lg bg-zinc-800 border border-zinc-700 text-[11px] text-white">' +
                '<option value="pending" ' + (q.status === 'pending' ? 'selected' : '') + '>접수됨</option>' +
                '<option value="in_progress" ' + (q.status === 'in_progress' ? 'selected' : '') + '>처리중</option>' +
                '<option value="resolved" ' + (q.status === 'resolved' ? 'selected' : '') + '>해결됨</option>' +
                '<option value="closed" ' + (q.status === 'closed' ? 'selected' : '') + '>종료됨</option>' +
              '</select>' +
              '<button type="button" onclick="adminReplyInquiry(' + Number(q.id || 0) + ')" class="px-3 py-1 rounded-lg bg-cyan-500/20 border border-cyan-500/30 text-[11px] text-cyan-200 font-semibold">답변</button>' +
              '<button type="button" onclick="adminEditInquiry(' + Number(q.id || 0) + ')" class="ml-auto px-3 py-1 rounded-lg border border-zinc-600 text-[11px] text-zinc-200 hover:bg-zinc-800 transition">수정</button>' +
              '<button type="button" onclick="adminDeleteInquiry(' + Number(q.id || 0) + ')" class="p-1 rounded-lg hover:bg-red-500/20 text-zinc-500 hover:text-red-400 transition">삭제</button>' +
            '</div>' +
            (q.admin_reply ? '<div class="mt-2 rounded-lg bg-cyan-500/10 border border-cyan-500/20 p-2"><p class="text-[10px] text-cyan-300 font-semibold">관리자 답변</p><p class="text-xs text-zinc-200 whitespace-pre-wrap">' + h(q.admin_reply) + '</p></div>' : '') +
          '</div>'
        );
      }).join('');
    } catch (e) {
      container.innerHTML = '<p class="text-xs text-red-400 text-center py-4">' + h(e.message || '불러오기 실패') + '</p>';
    }
  };

  window.adminUpdateInquiryStatus = async function (id, status) {
    try {
      var data = await communityFetchJson('/api/community_inquiries.php', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: id, status: status })
      });
      if (!data.success) alert(data.error || '상태 변경 실패');
    } catch (e) {
      alert('상태 변경 중 오류가 발생했습니다.');
    }
  };

  window.adminReplyInquiry = async function (id) {
    var reply = prompt('답변 내용을 입력하세요');
    if (!reply || !reply.trim()) return;

    try {
      var data = await communityFetchJson('/api/community_inquiries.php', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: id, admin_reply: reply.trim(), status: 'resolved' })
      });
      if (!data.success) {
        alert(data.error || '답변 저장 실패');
        return;
      }
      loadAdminInquiries();
    } catch (e) {
      alert('답변 저장 중 오류가 발생했습니다.');
    }
  };

  window.adminEditInquiry = async function (id) {
    var inquiry = adminInquiryCache[String(Number(id || 0))];
    if (!inquiry) {
      alert('수정할 문의를 찾을 수 없습니다. 목록을 새로고침해 주세요.');
      return;
    }

    var currentReply = String(inquiry.admin_reply || '');
    var reply = prompt('답변 내용을 수정하세요', currentReply);
    if (reply === null || !reply.trim()) return;

    try {
      var data = await communityFetchJson('/api/community_inquiries.php', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: id, admin_reply: reply.trim() })
      });
      if (!data.success) {
        alert(data.error || '수정 저장 실패');
        return;
      }
      loadAdminInquiries();
      loadInquiries();
    } catch (e) {
      alert('수정 저장 중 오류가 발생했습니다.');
    }
  };

  window.adminDeleteInquiry = async function (id) {
    if (!confirm('이 문의를 삭제하시겠습니까?')) return;
    try {
      var data = await communityFetchJson('/api/community_inquiries.php', {
        method: 'DELETE',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: id })
      });
      if (!data.success) {
        alert(data.error || '삭제 실패');
        return;
      }
      loadAdminInquiries();
    } catch (e) {
      alert('삭제 중 오류가 발생했습니다.');
    }
  };

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      window.closeInviteRewardModal();
      window.closeCommunityModal();
    }
  });
})();
