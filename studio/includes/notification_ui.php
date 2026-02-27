<!-- Notification System UI -->
<button
    id="notifMobileFab"
    type="button"
    onclick="toggleNotificationBox()"
    class="lg:hidden fixed top-3 right-4 z-[99] inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-zinc-900/95 border border-zinc-700/70 shadow-[0_10px_30px_rgba(0,0,0,0.45)] text-zinc-100 backdrop-blur hover:bg-zinc-800/95 transition"
>
    <svg id="notifMobileFabIcon" class="w-5 h-5 text-zinc-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
    </svg>
    <span id="notifMobileFabLabel" class="text-sm font-semibold">메세지함</span>
    <span id="notifBadge" class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-rose-500/20 text-rose-100 border border-rose-300/40 hidden">0</span>
</button>

<div
    id="notificationOverlay"
    onclick="toggleNotificationBox(false)"
    class="fixed inset-0 bg-black/60 backdrop-blur-sm z-[100] hidden opacity-0 transition-opacity duration-300"
></div>

<div
    id="notificationBox"
    class="fixed top-0 right-0 bottom-0 w-[92vw] max-w-[420px] bg-gradient-to-b from-zinc-950 via-zinc-950 to-zinc-900/95 border-l border-white/10 shadow-2xl z-[101] transform translate-x-full transition-transform duration-300 ease-in-out flex flex-col"
>
    <div class="h-16 flex items-center justify-between px-5 border-b border-white/10 bg-zinc-950/80 backdrop-blur">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-white/5 border border-white/10 flex items-center justify-center text-zinc-200 flex-shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
            </div>
            <div class="min-w-0">
                <h2 class="text-base font-semibold text-white truncate">메세지함</h2>
                <p class="text-[11px] text-zinc-500 truncate">알림 내역을 확인해보세요.</p>
            </div>
            <span id="notifCountBadge" class="ml-1 px-2.5 py-0.5 rounded-full bg-rose-500/20 text-[11px] font-semibold text-rose-100 border border-rose-300/40 hidden">0</span>
        </div>
        <div class="flex items-center gap-2 flex-shrink-0">
            <button type="button" onclick="markAllNotificationsRead()" class="text-xs text-zinc-500 hover:text-white transition">모두 읽음</button>
            <button type="button" onclick="toggleNotificationBox(false)" class="p-2 rounded-lg hover:bg-white/5 transition text-zinc-400">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </div>

    <div id="notificationList" class="flex-1 overflow-y-auto p-4 space-y-3">
        <div class="py-10 text-center text-zinc-500"><p>알림을 불러오는 중...</p></div>
    </div>

    <div class="p-4 border-t border-white/10 text-center">
        <a href="/studio/library.php" class="text-xs text-zinc-500 hover:text-white transition">라이브러리로 이동</a>
    </div>
</div>

<style>
    .notif-item {
        transition: all 0.2s;
        border: 1px solid rgba(255, 255, 255, 0.06);
        background: rgba(12, 12, 16, 0.6);
    }

    .notif-item.unread {
        border-color: rgba(244, 114, 182, 0.5);
        box-shadow: inset 0 0 0 1px rgba(244, 114, 182, 0.2);
    }

    .notif-item:hover {
        background: rgba(255, 255, 255, 0.05);
    }
</style>

<script>
let isNotifBoxOpen = false;

function escapeNotifHtml(value) {
    const s = String(value ?? '');
    return s
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function syncMobileNotificationPlacement() {
    const mobileFab = document.getElementById('notifMobileFab');
    if (!mobileFab) return;

    const headerSlot = document.getElementById('mobileHeaderNotificationSlot');
    const isSmallDevice = window.matchMedia('(max-width: 1023px)').matches;
    const isCompact = window.matchMedia('(max-width: 420px)').matches;
    const label = document.getElementById('notifMobileFabLabel');
    const icon = document.getElementById('notifMobileFabIcon');
    const badge = document.getElementById('notifBadge');

    if (isSmallDevice && headerSlot) {
        if (mobileFab.parentElement !== headerSlot) {
            headerSlot.appendChild(mobileFab);
        }
        mobileFab.dataset.mobilePlacement = 'header';
        mobileFab.style.position = 'static';
        mobileFab.style.top = 'auto';
        mobileFab.style.right = 'auto';
        mobileFab.style.bottom = 'auto';
        mobileFab.style.zIndex = '1';
        mobileFab.style.padding = isCompact ? '0.35rem 0.5rem' : '0.45rem 0.7rem';
        mobileFab.style.gap = isCompact ? '0.3rem' : '0.45rem';
        mobileFab.style.borderRadius = '0.75rem';
        mobileFab.style.minHeight = '2.25rem';
        mobileFab.style.boxShadow = 'none';
        mobileFab.style.background = 'rgba(24,24,27,0.9)';
        mobileFab.style.borderColor = 'rgba(82,82,91,0.85)';

        if (label) label.style.display = 'none';
        if (icon) {
            icon.style.width = isCompact ? '1rem' : '1.1rem';
            icon.style.height = isCompact ? '1rem' : '1.1rem';
        }
        if (badge) {
            badge.style.fontSize = isCompact ? '10px' : '';
            badge.style.padding = isCompact ? '0 0.32rem' : '';
        }
        return;
    }

    if (mobileFab.parentElement !== document.body) {
        document.body.appendChild(mobileFab);
    }

    delete mobileFab.dataset.mobilePlacement;
    mobileFab.style.position = 'fixed';
    mobileFab.style.top = '0.75rem';
    mobileFab.style.right = '1rem';
    mobileFab.style.bottom = 'auto';
    mobileFab.style.zIndex = '99';
    mobileFab.style.padding = '';
    mobileFab.style.gap = '';
    mobileFab.style.borderRadius = '';
    mobileFab.style.minHeight = '';
    mobileFab.style.boxShadow = '';
    mobileFab.style.background = '';
    mobileFab.style.borderColor = '';

    if (label) label.style.display = '';
    if (icon) {
        icon.style.width = '';
        icon.style.height = '';
    }
    if (badge) {
        badge.style.fontSize = '';
        badge.style.padding = '';
    }
}

function setNotificationBoxOpen(nextOpen) {
    const box = document.getElementById('notificationBox');
    const overlay = document.getElementById('notificationOverlay');
    const mobileFab = document.getElementById('notifMobileFab');
    if (!box || !overlay) return;

    isNotifBoxOpen = !!nextOpen;

    if (isNotifBoxOpen) {
        box.classList.remove('translate-x-full');
        overlay.classList.remove('hidden');
        requestAnimationFrame(() => overlay.classList.add('opacity-100'));
        if (mobileFab) mobileFab.classList.add('opacity-0', 'pointer-events-none');
        return;
    }

    box.classList.add('translate-x-full');
    overlay.classList.remove('opacity-100');
    if (mobileFab) mobileFab.classList.remove('opacity-0', 'pointer-events-none');
    setTimeout(() => {
        if (!isNotifBoxOpen) overlay.classList.add('hidden');
    }, 300);
}

async function toggleNotificationBox(forceOpen) {
    const nextOpen = typeof forceOpen === 'boolean' ? forceOpen : !isNotifBoxOpen;
    setNotificationBoxOpen(nextOpen);

    if (nextOpen) {
        updateBadge(0);
        await markAllNotificationsRead(true);
        await refreshNotifications();
    }
}

async function refreshNotifications() {
    const list = document.getElementById('notificationList');
    if (!list) return;

    try {
        const res = await fetch('/api/notifications.php?action=list&limit=20', { headers: { Accept: 'application/json' } });
        const data = await res.json();

        if (data && data.success) {
            const notifications = Array.isArray(data.notifications) ? data.notifications : [];
            renderNotifications(notifications);
            updateBadge(notifications.filter((n) => !parseInt(n?.is_read, 10)).length);
            return;
        }

        list.innerHTML = `<div class="py-10 text-center text-zinc-500"><p>${escapeNotifHtml((data && data.error) || '알림을 불러오지 못했습니다.')}</p></div>`;
    } catch (err) {
        console.error('Failed to load notifications', err);
        list.innerHTML = '<div class="py-10 text-center text-zinc-500"><p>알림을 불러오는 중 오류가 발생했습니다.</p></div>';
    }
}

function renderNotifications(notifications) {
    const container = document.getElementById('notificationList');
    if (!container) return;

    if (!Array.isArray(notifications) || notifications.length === 0) {
        container.innerHTML = `
            <div class="py-20 text-center text-zinc-600">
                <svg class="w-12 h-12 mx-auto mb-4 opacity-20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
                <p>새 알림이 없습니다.</p>
            </div>
        `;
        return;
    }

    container.innerHTML = notifications.map((n) => {
        const id = Number(n?.id || 0);
        const isRead = !!parseInt(n?.is_read, 10);
        const type = String(n?.type || '').toLowerCase();
        const iconColor = type === 'success' ? 'text-emerald-400' : (type === 'failed' ? 'text-rose-400' : 'text-sky-400');
        const icon = type === 'success'
            ? `<svg class="w-5 h-5 ${iconColor}" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>`
            : `<svg class="w-5 h-5 ${iconColor}" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>`;

        const thumbnail = String(n?.thumbnail_url || '').trim() !== ''
            ? `<img src="${escapeNotifHtml(n.thumbnail_url)}" alt="" class="w-12 h-12 rounded-lg object-cover border border-zinc-700/60">`
            : `<div class="w-12 h-12 rounded-lg bg-zinc-800 border border-zinc-700/60 flex items-center justify-center">${icon}</div>`;

        const title = escapeNotifHtml(n?.title || '알림');
        const message = escapeNotifHtml(n?.message || '');
        const link = String(n?.link || '').trim();
        const linkHtml = link !== ''
            ? `<a href="${escapeNotifHtml(link)}" class="inline-block mt-2 text-[10px] text-purple-400 hover:text-purple-300 font-medium tracking-wide">이동하기 &rarr;</a>`
            : '';

        const clickableClass = isRead ? '' : 'cursor-pointer';
        const clickHandler = (!isRead && id > 0) ? `onclick="markAsRead(${id}, this)"` : '';

        return `
            <div class="notif-item p-4 rounded-2xl ${isRead ? '' : 'unread'} ${clickableClass}" ${clickHandler}>
                <div class="flex gap-3">
                    <div class="flex-shrink-0">${thumbnail}</div>
                    <div class="flex-1 min-w-0">
                        <div class="flex justify-between items-start mb-1 gap-2">
                            <h4 class="text-sm font-bold text-zinc-100 truncate">${title}</h4>
                            <span class="text-[10px] text-zinc-600 whitespace-nowrap">${formatTimeAgo(n?.created_at)}</span>
                        </div>
                        <p class="text-xs text-zinc-400 leading-relaxed">${message}</p>
                        ${linkHtml}
                    </div>
                </div>
            </div>
        `;
    }).join('');
}

function updateBadge(count) {
    const safeCount = Math.max(0, Number(count) || 0);
    const badge = document.getElementById('notifBadge');
    const badgeDesktop = document.getElementById('notifBadgeDesktop');
    const boxBadge = document.getElementById('notifCountBadge');
    const text = safeCount > 99 ? '99+' : String(safeCount);

    if (safeCount > 0) {
        if (badge) {
            badge.textContent = text;
            badge.classList.remove('hidden');
        }
        if (badgeDesktop) {
            badgeDesktop.textContent = text;
            badgeDesktop.classList.remove('hidden');
        }
        if (boxBadge) {
            boxBadge.textContent = text;
            boxBadge.classList.remove('hidden');
        }
        return;
    }

    if (badge) badge.classList.add('hidden');
    if (badgeDesktop) badgeDesktop.classList.add('hidden');
    if (boxBadge) boxBadge.classList.add('hidden');
}

async function markAsRead(id, el) {
    const notifId = Number(id || 0);
    if (notifId <= 0) return;

    try {
        await fetch(`/api/notifications.php?action=read&id=${encodeURIComponent(String(notifId))}`);
        if (el && el.classList) {
            el.classList.remove('unread', 'cursor-pointer');
            el.removeAttribute('onclick');
        }
        refreshUnreadCount();
    } catch (err) {
        console.error('markAsRead failed', err);
    }
}

async function markAllNotificationsRead(silent = false) {
    try {
        await fetch('/api/notifications.php?action=read_all');
        if (silent) {
            refreshUnreadCount();
        } else {
            refreshNotifications();
        }
    } catch (err) {
        console.error('markAllNotificationsRead failed', err);
    }
}

async function refreshUnreadCount() {
    try {
        const res = await fetch('/api/notifications.php?action=unread_count', { headers: { Accept: 'application/json' } });
        const data = await res.json();
        if (data && data.success) {
            updateBadge(data.count);
        }
    } catch (err) {
        console.error('refreshUnreadCount failed', err);
    }
}

function formatTimeAgo(dateStr) {
    const value = String(dateStr || '').trim();
    if (!value) return '방금 전';

    const date = new Date(value.replace(' ', 'T'));
    if (Number.isNaN(date.getTime())) return '방금 전';

    const seconds = Math.floor((Date.now() - date.getTime()) / 1000);
    if (seconds < 60) return '방금 전';

    const minutes = Math.floor(seconds / 60);
    if (minutes < 60) return `${minutes}분 전`;

    const hours = Math.floor(minutes / 60);
    if (hours < 24) return `${hours}시간 전`;

    const days = Math.floor(hours / 24);
    if (days < 30) return `${days}일 전`;

    const months = Math.floor(days / 30);
    if (months < 12) return `${months}개월 전`;

    const years = Math.floor(months / 12);
    return `${years}년 전`;
}

setInterval(refreshUnreadCount, 30000);
window.addEventListener('resize', syncMobileNotificationPlacement);
window.addEventListener('orientationchange', syncMobileNotificationPlacement);
window.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && isNotifBoxOpen) {
        toggleNotificationBox(false);
    }
});

document.addEventListener('DOMContentLoaded', () => {
    syncMobileNotificationPlacement();
    refreshUnreadCount();
});
</script>
