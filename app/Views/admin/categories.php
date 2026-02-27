<?php require_once __DIR__ . '/_guard.php'; ?>
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">카테고리 관리</h2>
            <p class="text-sm text-gray-500 mt-1">테마/장르/상황/감정/목적 카테고리를 직접 편집하고 드래그로 정렬/이동할 수 있습니다.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="loadCategories()" class="px-4 py-2 rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 transition">새로고침</button>
            <button type="button" onclick="seedAllDefaults()" class="px-4 py-2 rounded-lg border border-indigo-300 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition">전체 기본셋 일괄 적용</button>
            <button type="button" onclick="seedGenreDefaults()" class="px-4 py-2 rounded-lg border border-violet-300 bg-violet-50 text-violet-700 hover:bg-violet-100 transition">장르 기본셋 추가</button>
            <button type="button" onclick="seedSituationDefaults()" class="px-4 py-2 rounded-lg border border-emerald-300 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 transition">상황 기본셋 추가</button>
            <button type="button" onclick="seedEmotionDefaults()" class="px-4 py-2 rounded-lg border border-pink-300 bg-pink-50 text-pink-700 hover:bg-pink-100 transition">감정 기본셋 추가</button>
            <button type="button" onclick="seedPurposeDefaults()" class="px-4 py-2 rounded-lg border border-amber-300 bg-amber-50 text-amber-700 hover:bg-amber-100 transition">목적 기본셋 추가</button>
            <button type="button" onclick="seedThemeAnimationOstHierarchy()" class="px-4 py-2 rounded-lg border border-sky-300 bg-sky-50 text-sky-700 hover:bg-sky-100 transition">애니 OST 상위 분류 적용</button>
            <button type="button" onclick="openAddModal()" class="px-4 py-2 rounded-lg bg-purple-600 text-white hover:bg-purple-700 transition">카테고리 추가</button>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-4 border-b border-gray-100 bg-gray-50 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div id="kindTabs" class="flex flex-wrap gap-2"></div>
            <div class="text-xs text-gray-500">드래그 후 자동 저장됩니다.</div>
        </div>

        <div class="p-4">
            <div id="categoryBoard" class="space-y-4"></div>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-100 bg-gray-50 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-gray-800">변경 이력 / 롤백</h3>
            <button type="button" onclick="loadCategoryHistory()" class="px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-xs text-gray-700 hover:bg-gray-50 transition">이력 새로고침</button>
        </div>
        <div id="categoryHistoryList" class="p-4 space-y-2 text-sm text-gray-600">
            이력을 불러오는 중...
        </div>
    </div>
</div>

<div id="categoryModal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black/40" onclick="closeModal()"></div>
    <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="w-full max-w-3xl bg-white rounded-2xl shadow-xl overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <h3 id="modalTitle" class="text-lg font-bold text-gray-900">카테고리 추가</h3>
                <button type="button" onclick="closeModal()" class="w-9 h-9 rounded-lg hover:bg-gray-100 text-gray-500">✕</button>
            </div>

            <form id="categoryForm" class="p-6 space-y-5">
                <input type="hidden" id="categoryId" name="id">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">분류 그룹</label>
                        <select id="categoryKind" name="creation_kind" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500" onchange="updateParentOptions()"></select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">레벨</label>
                        <select id="categoryLevel" name="level" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500" onchange="updateParentOptions()">
                            <option value="top">상위 (Top)</option>
                            <option value="sub">중위 (Sub)</option>
                            <option value="item">하위 (Item)</option>
                        </select>
                    </div>
                </div>

                <div id="parentWrap" class="hidden">
                    <label class="block text-sm font-medium text-gray-700 mb-1">상위 카테고리</label>
                    <select id="categoryParent" name="parent_id" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500"></select>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">이름 *</label>
                        <input type="text" id="categoryName" name="name" required class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="예: 로파이">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">아이콘(선택)</label>
                        <input type="text" id="categoryIcon" name="icon" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="예: 🎵">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">슬러그(선택)</label>
                        <input type="text" id="categorySlug" name="slug" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="예: genre-lofi">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">정렬 순서</label>
                        <input type="number" id="categorySortOrder" name="sort_order" value="0" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">설명(선택)</label>
                    <input type="text" id="categoryDescription" name="description" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="카테고리 설명">
                </div>

                <div id="promptWrap" class="hidden">
                    <label class="block text-sm font-medium text-gray-700 mb-1">프롬프트 템플릿 (하위 카테고리)</label>
                    <textarea id="categoryPrompt" name="prompt_template" rows="6" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="예: Create a ... for {{name}}"></textarea>
                    <p class="text-xs text-gray-500 mt-1">사용 가능 변수: <code>{{name}}</code>, <code>{{date}}</code>, <code>{{keyword}}</code></p>
                </div>

                <div class="pt-2 flex items-center gap-2 justify-end">
                    <button type="button" onclick="closeModal()" class="px-4 py-2 rounded-lg border border-gray-300 bg-white hover:bg-gray-50">취소</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-purple-600 text-white hover:bg-purple-700">저장</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script>
const KIND_LABELS = {
    theme: '테마별 제작',
    genre: '장르별 제작',
    situation: '상황별 제작',
    emotion: '감정별 제작',
    purpose: '목적별 제작'
};

const KIND_KEYS = Object.keys(KIND_LABELS);

let allCategories = [];
let activeKind = 'theme';
let sortableInstances = [];
let reorderTimer = null;
let isSavingReorder = false;
let categoryHistory = [];

function normalizeLevel(value) {
    const v = String(value || '').trim().toLowerCase();
    if (['top', 'main', 'root', 'parent', '1', 'level1', 'lv1'].includes(v)) return 'top';
    if (['sub', 'middle', 'mid', 'child', '2', 'level2', 'lv2'].includes(v)) return 'sub';
    if (['item', 'leaf', 'bottom', 'detail', '3', 'level3', 'lv3'].includes(v)) return 'item';
    return v || 'item';
}

function normalizeKind(value) {
    const v = String(value || '').trim().toLowerCase();
    return KIND_KEYS.includes(v) ? v : '';
}

function inferKind(cat) {
    const id = Number(cat?.id || 0);
    const slug = String(cat?.slug || '').toLowerCase();
    const name = String(cat?.name || '').toLowerCase();
    const text = `${slug} ${name}`;

    if (slug.startsWith('genre-') || text.includes('장르') || text.includes('genre') || (id >= 1000 && id <= 8999)) return 'genre';
    if (slug.startsWith('situation-') || text.includes('상황') || text.includes('situation') || (id >= 9000 && id <= 19999)) return 'situation';
    if (slug.startsWith('emotion-') || text.includes('감정') || text.includes('emotion') || (id >= 20000 && id <= 29999)) return 'emotion';
    if (slug.startsWith('purpose-') || text.includes('목적') || text.includes('purpose') || (id >= 30000 && id <= 39999)) return 'purpose';
    return 'theme';
}

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function flash(message, type = 'success') {
    const el = document.createElement('div');
    el.className = `fixed top-4 right-4 z-[1000] px-4 py-3 rounded-lg text-sm shadow-lg ${type === 'error' ? 'bg-red-600 text-white' : 'bg-emerald-600 text-white'}`;
    el.textContent = message;
    document.body.appendChild(el);
    setTimeout(() => {
        el.style.opacity = '0';
        el.style.transition = 'opacity 0.25s ease';
        setTimeout(() => el.remove(), 300);
    }, 1700);
}

async function seedAllDefaults() {
    if (!confirm('장르/상황/감정/목적/애니메이션 테마 기본셋을 한 번에 적용하시겠습니까?')) {
        return;
    }

    try {
        const res = await fetch('/api/categories.php?action=seed-all-defaults', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({})
        });
        const json = await res.json();
        if (!json || typeof json !== 'object') {
            throw new Error('전체 기본셋 응답 형식이 올바르지 않습니다.');
        }

        const created = Number(json.created || 0);
        const updated = Number(json.updated || 0);
        const deactivated = Number(json.deactivated || 0);
        const promptRefreshed = Number(json.prompt_refreshed || 0);
        const failedMap = json.failed && typeof json.failed === 'object' ? json.failed : {};
        const failedKeys = Object.keys(failedMap);

        if (json.success) {
            flash(`전체 기본셋 적용 완료 (신규 ${created} / 보정 ${updated} / 비활성 ${deactivated} / 프롬프트 갱신 ${promptRefreshed})`);
        } else {
            const failedSummary = failedKeys.length > 0 ? failedKeys.join(', ') : '알 수 없는 항목';
            flash(`일부 실패: ${failedSummary}`, 'error');
            console.error('seed-all-defaults partial failure', failedMap, json.results || {});
        }

        await loadCategories(true);
    } catch (err) {
        console.error(err);
        flash(err.message || '전체 기본셋 적용 중 오류가 발생했습니다.', 'error');
    }
}

async function seedGenreDefaults() {
    if (!confirm('장르별 제작 기본 카테고리를 추가하시겠습니까? 기존 항목은 보존되고 누락 항목만 보강됩니다.')) {
        return;
    }

    try {
        const res = await fetch('/api/categories.php?action=seed-genre-defaults', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({})
        });
        const json = await res.json();
        if (!json?.success) {
            throw new Error(json?.error || '장르 기본셋 추가 실패');
        }

        const created = Number(json.created || 0);
        const updated = Number(json.updated || 0);
        flash(`장르 기본셋 적용 완료 (신규 ${created} / 정렬·보정 ${updated})`);
        activeKind = 'genre';
        await loadCategories(true);
    } catch (err) {
        console.error(err);
        flash(err.message || '장르 기본셋 추가 중 오류가 발생했습니다.', 'error');
    }
}

async function seedSituationDefaults() {
    if (!confirm('상황별 제작 기본 카테고리를 추가하시겠습니까? 기존 항목은 보존되고 누락 항목만 보강됩니다.')) {
        return;
    }

    try {
        const res = await fetch('/api/categories.php?action=seed-situation-defaults', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({})
        });
        const json = await res.json();
        if (!json?.success) {
            throw new Error(json?.error || '상황 기본셋 추가 실패');
        }

        const created = Number(json.created || 0);
        const updated = Number(json.updated || 0);
        flash(`상황 기본셋 적용 완료 (신규 ${created} / 정렬·보정 ${updated})`);
        activeKind = 'situation';
        await loadCategories(true);
    } catch (err) {
        console.error(err);
        flash(err.message || '상황 기본셋 추가 중 오류가 발생했습니다.', 'error');
    }
}

async function seedEmotionDefaults() {
    if (!confirm('감정별 제작 기본 카테고리를 추가하시겠습니까? 기존 항목은 보존되고 누락 항목만 보강됩니다.')) {
        return;
    }

    try {
        const res = await fetch('/api/categories.php?action=seed-emotion-defaults', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({})
        });
        const json = await res.json();
        if (!json?.success) {
            throw new Error(json?.error || '감정 기본셋 추가 실패');
        }

        const created = Number(json.created || 0);
        const updated = Number(json.updated || 0);
        flash(`감정 기본셋 적용 완료 (신규 ${created} / 정렬·보정 ${updated})`);
        activeKind = 'emotion';
        await loadCategories(true);
    } catch (err) {
        console.error(err);
        flash(err.message || '감정 기본셋 추가 중 오류가 발생했습니다.', 'error');
    }
}

async function seedPurposeDefaults() {
    if (!confirm('목적별 제작 기본 카테고리를 추가하시겠습니까? 기존 항목은 보존되고 누락 항목만 보강됩니다.')) {
        return;
    }

    try {
        const res = await fetch('/api/categories.php?action=seed-purpose-defaults', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({})
        });
        const json = await res.json();
        if (!json?.success) {
            throw new Error(json?.error || '목적 기본셋 추가 실패');
        }

        const created = Number(json.created || 0);
        const updated = Number(json.updated || 0);
        flash(`목적 기본셋 적용 완료 (신규 ${created} / 정렬·보정 ${updated})`);
        activeKind = 'purpose';
        await loadCategories(true);
    } catch (err) {
        console.error(err);
        flash(err.message || '목적 기본셋 추가 중 오류가 발생했습니다.', 'error');
    }
}

async function seedThemeAnimationOstHierarchy() {
    if (!confirm('테마별 제작에 애니메이션 OST 상위 카테고리와 중/하위 분류를 적용하시겠습니까?')) {
        return;
    }

    try {
        const res = await fetch('/api/categories.php?action=seed-theme-animation-ost-top', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({})
        });
        const json = await res.json();
        if (!json?.success) {
            throw new Error(json?.error || '애니 OST 상위 분류 적용 실패');
        }

        const created = Number(json.created || 0);
        const updated = Number(json.updated || 0);
        flash(`애니 OST 상위 분류 적용 완료 (신규 ${created} / 보정 ${updated})`);
        activeKind = 'theme';
        await loadCategories(true);
    } catch (err) {
        console.error(err);
        flash(err.message || '애니 OST 상위 분류 적용 중 오류가 발생했습니다.', 'error');
    }
}

function normalizeCategory(raw) {
    const level = normalizeLevel(raw.level);
    const kind = normalizeKind(raw.creation_kind) || inferKind(raw);
    const parentId = raw.parent_id === null || raw.parent_id === '' || typeof raw.parent_id === 'undefined'
        ? null
        : Number(raw.parent_id);

    return {
        ...raw,
        id: Number(raw.id),
        level,
        parent_id: Number.isFinite(parentId) && parentId > 0 ? parentId : null,
        sort_order: Number(raw.sort_order || 0),
        creation_kind: kind,
        icon: raw.icon || ''
    };
}

async function loadCategories(silent = false) {
    try {
        if (!silent) {
            document.getElementById('categoryBoard').innerHTML = '<div class="text-sm text-gray-500 py-8 text-center">카테고리를 불러오는 중...</div>';
        }

        const res = await fetch('/api/categories.php?action=list&include_inactive=1');
        const json = await res.json();
        if (!json?.success) {
            throw new Error(json?.error || '카테고리 로드 실패');
        }

        const rows = Array.isArray(json.data) ? json.data : [];
        allCategories = rows.map(normalizeCategory);

        const availableKinds = KIND_KEYS.filter(kind => getTopCategories(kind).length > 0);
        if (!availableKinds.includes(activeKind)) {
            activeKind = availableKinds[0] || 'theme';
        }

        renderKindTabs();
        renderActiveBoard();
        await loadCategoryHistory(true);
    } catch (err) {
        console.error(err);
        document.getElementById('categoryBoard').innerHTML = '<div class="text-sm text-red-600 py-8 text-center">카테고리 로드 중 오류가 발생했습니다.</div>';
    }
}

async function loadCategoryHistory(silent = false) {
    const list = document.getElementById('categoryHistoryList');
    if (!list) return;

    if (!silent) {
        list.innerHTML = '<div class="text-xs text-gray-500">이력을 불러오는 중...</div>';
    }

    try {
        const res = await fetch('/api/categories.php?action=history&entity=category&limit=40');
        const json = await res.json();
        if (!json?.success) throw new Error(json?.error || '이력 조회 실패');
        categoryHistory = Array.isArray(json.data) ? json.data : [];
        renderCategoryHistory();
    } catch (err) {
        console.error(err);
        list.innerHTML = '<div class="text-xs text-red-600">이력을 불러오지 못했습니다.</div>';
    }
}

function formatHistoryAction(action) {
    const map = {
        create: '생성',
        update: '수정',
        prompt: '프롬프트 수정',
        delete: '삭제',
        reorder: '정렬',
        rollback: '롤백'
    };
    return map[action] || action;
}

function renderCategoryHistory() {
    const list = document.getElementById('categoryHistoryList');
    if (!list) return;

    if (!Array.isArray(categoryHistory) || categoryHistory.length === 0) {
        list.innerHTML = '<div class="text-xs text-gray-500">최근 변경 이력이 없습니다.</div>';
        return;
    }

    list.innerHTML = categoryHistory.map(row => {
        const action = String(row.action || '');
        const canRollback = action !== 'rollback';
        const title = escapeHtml(row.name || row.note || `ID ${row.entity_id || '-'}`);
        const adminEmail = escapeHtml(row.admin_email || '-');
        const createdAt = escapeHtml(row.created_at || '');
        const actionLabel = escapeHtml(formatHistoryAction(action));
        return `
            <div class="border border-gray-200 rounded-lg p-3 bg-white flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="inline-flex items-center px-2 py-0.5 rounded bg-gray-100 text-gray-700 text-[11px] font-semibold">${actionLabel}</span>
                        <span class="text-sm font-medium text-gray-900 truncate">${title}</span>
                    </div>
                    <p class="text-[11px] text-gray-500 mt-1">#${Number(row.id || 0)} · ${adminEmail} · ${createdAt}</p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    ${canRollback ? `<button type="button" data-rollback-log-id="${Number(row.id || 0)}" class="px-2.5 py-1.5 rounded border border-amber-300 text-amber-700 text-xs font-semibold hover:bg-amber-50 transition">이 지점으로 롤백</button>` : ''}
                </div>
            </div>
        `;
    }).join('');
}

async function rollbackCategoryChange(logId) {
    const num = Number(logId || 0);
    if (!num) return;
    if (!confirm(`변경 이력 #${num} 기준으로 롤백하시겠습니까?`)) return;

    try {
        const res = await fetch('/api/categories.php?action=rollback', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ log_id: num })
        });
        const json = await res.json();
        if (!json?.success) throw new Error(json?.error || '롤백 실패');

        flash(`롤백 완료 (복원 ${Number(json.restored || 0)}건)`);
        await loadCategories(true);
        await loadCategoryHistory(true);
    } catch (err) {
        console.error(err);
        flash(err.message || '롤백 중 오류가 발생했습니다.', 'error');
    }
}

function sortByOrder(a, b) {
    const oa = Number(a.sort_order || 0);
    const ob = Number(b.sort_order || 0);
    if (oa === ob) return Number(a.id || 0) - Number(b.id || 0);
    return oa - ob;
}

function getTopCategories(kind) {
    return allCategories
        .filter(c => c.creation_kind === kind && c.level === 'top')
        .sort(sortByOrder);
}

function getSubCategories(topId) {
    return allCategories
        .filter(c => c.parent_id === topId && c.level === 'sub')
        .sort(sortByOrder);
}

function getItemsByParent(parentId) {
    return allCategories
        .filter(c => c.parent_id === parentId && c.level === 'item')
        .sort(sortByOrder);
}

function renderKindTabs() {
    const tabs = document.getElementById('kindTabs');
    tabs.innerHTML = KIND_KEYS.map(kind => {
        const count = getTopCategories(kind).length;
        const active = kind === activeKind;
        const cls = active
            ? 'bg-purple-600 text-white border-purple-600'
            : 'bg-white text-gray-700 border-gray-300 hover:border-purple-300';

        return `
            <button type="button" data-kind="${kind}" onclick="switchKind('${kind}')"
                class="px-3 py-1.5 rounded-lg border text-sm font-medium transition ${cls}">
                ${escapeHtml(KIND_LABELS[kind])}
                <span class="ml-1 text-xs ${active ? 'text-purple-100' : 'text-gray-400'}">${count}</span>
            </button>
        `;
    }).join('');
}

function switchKind(kind) {
    if (!KIND_KEYS.includes(kind)) return;
    activeKind = kind;
    renderKindTabs();
    renderActiveBoard();
}

function renderActiveBoard() {
    destroySortables();

    const board = document.getElementById('categoryBoard');
    const topList = getTopCategories(activeKind);

    if (topList.length === 0) {
        board.innerHTML = `
            <div class="rounded-xl border border-dashed border-gray-300 p-8 text-center text-gray-500">
                ${escapeHtml(KIND_LABELS[activeKind])}에 표시할 상위 카테고리가 없습니다.
            </div>
        `;
        return;
    }

    board.innerHTML = `
        <div id="topList" class="space-y-4">
            ${topList.map(top => renderTopCard(top)).join('')}
        </div>
    `;

    initSortables();
}

function renderTopCard(top) {
    const subs = getSubCategories(top.id);
    const directItems = getItemsByParent(top.id);

    return `
        <div class="top-card border border-gray-200 rounded-xl p-4 bg-white" data-id="${top.id}" data-level="top">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-start gap-3 min-w-0">
                    <button type="button" class="drag-handle mt-1 text-gray-400 hover:text-gray-700 cursor-move" title="드래그 정렬">↕</button>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="inline-flex items-center px-2 py-0.5 rounded bg-purple-100 text-purple-700 text-xs font-semibold">TOP</span>
                            <span class="text-lg">${escapeHtml(top.icon || '🎵')}</span>
                            <h4 class="font-semibold text-gray-900 truncate">${escapeHtml(top.name)}</h4>
                        </div>
                        <p class="text-xs text-gray-500 mt-1 truncate">${escapeHtml(top.description || '')}</p>
                        <p class="text-[11px] text-gray-400 mt-1">slug: ${escapeHtml(top.slug || '-')}</p>
                    </div>
                </div>
                <div class="flex items-center gap-1 shrink-0">
                    <button type="button" onclick="openAddModal({ level: 'sub', parent_id: ${top.id}, kind: '${activeKind}' })" class="px-2 py-1 text-xs rounded border border-gray-300 hover:bg-gray-50">중위 추가</button>
                    <button type="button" onclick="openAddModal({ level: 'item', parent_id: ${top.id}, kind: '${activeKind}' })" class="px-2 py-1 text-xs rounded border border-gray-300 hover:bg-gray-50">하위 추가</button>
                    <button type="button" onclick="editCategory(${top.id})" class="px-2 py-1 text-xs rounded border border-blue-200 text-blue-700 hover:bg-blue-50">수정</button>
                    <button type="button" onclick="deleteCategory(${top.id}, '${escapeHtml(top.name)}')" class="px-2 py-1 text-xs rounded border border-red-200 text-red-700 hover:bg-red-50">삭제</button>
                </div>
            </div>

            <div class="sub-list mt-3 space-y-3" data-top-id="${top.id}">
                ${subs.map(sub => renderSubCard(sub)).join('')}
            </div>

            ${directItems.length > 0 ? `
                <div class="mt-3 rounded-lg border border-dashed border-gray-200 p-3">
                    <div class="text-[11px] text-gray-500 mb-2">직접 하위 항목 (부모: 상위 카테고리)</div>
                    <div class="item-list space-y-2" data-parent-id="${top.id}" data-parent-level="top">
                        ${directItems.map(item => renderItemRow(item)).join('')}
                    </div>
                </div>
            ` : ''}
        </div>
    `;
}

function renderSubCard(sub) {
    const items = getItemsByParent(sub.id);

    return `
        <div class="sub-card ml-4 border border-gray-200 rounded-lg p-3 bg-gray-50" data-id="${sub.id}" data-level="sub">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-start gap-2 min-w-0">
                    <button type="button" class="drag-handle mt-0.5 text-gray-400 hover:text-gray-700 cursor-move" title="드래그 정렬">↕</button>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="inline-flex items-center px-2 py-0.5 rounded bg-blue-100 text-blue-700 text-[11px] font-semibold">SUB</span>
                            <span>${escapeHtml(sub.icon || '📁')}</span>
                            <span class="text-sm font-medium text-gray-800 truncate">${escapeHtml(sub.name)}</span>
                        </div>
                        <p class="text-xs text-gray-500 mt-1 truncate">${escapeHtml(sub.description || '')}</p>
                    </div>
                </div>
                <div class="flex items-center gap-1 shrink-0">
                    <button type="button" onclick="openAddModal({ level: 'item', parent_id: ${sub.id}, kind: '${activeKind}' })" class="px-2 py-1 text-[11px] rounded border border-gray-300 hover:bg-white">하위 추가</button>
                    <button type="button" onclick="editCategory(${sub.id})" class="px-2 py-1 text-[11px] rounded border border-blue-200 text-blue-700 hover:bg-white">수정</button>
                    <button type="button" onclick="deleteCategory(${sub.id}, '${escapeHtml(sub.name)}')" class="px-2 py-1 text-[11px] rounded border border-red-200 text-red-700 hover:bg-white">삭제</button>
                </div>
            </div>

            <div class="item-list mt-2 ml-4 space-y-2" data-parent-id="${sub.id}" data-parent-level="sub">
                ${items.map(item => renderItemRow(item)).join('')}
            </div>
        </div>
    `;
}

function renderItemRow(item) {
    const hasPrompt = String(item.prompt_template || '').trim() !== '';

    return `
        <div class="item-row flex items-start justify-between gap-3 border border-gray-200 rounded-lg p-2 bg-white" data-id="${item.id}" data-level="item">
            <div class="flex items-start gap-2 min-w-0">
                <button type="button" class="drag-handle mt-0.5 text-gray-400 hover:text-gray-700 cursor-move" title="드래그 정렬">↕</button>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="inline-flex items-center px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[11px] font-semibold">ITEM</span>
                        <span>${escapeHtml(item.icon || '🎤')}</span>
                        <span class="text-sm text-gray-800 truncate">${escapeHtml(item.name)}</span>
                        <span class="text-[11px] px-1.5 py-0.5 rounded ${hasPrompt ? 'bg-purple-100 text-purple-700' : 'bg-gray-100 text-gray-500'}">${hasPrompt ? '프롬프트 있음' : '프롬프트 없음'}</span>
                    </div>
                    <p class="text-xs text-gray-500 truncate">${escapeHtml(item.description || '')}</p>
                </div>
            </div>
            <div class="flex items-center gap-1 shrink-0">
                <button type="button" onclick="editCategory(${item.id})" class="px-2 py-1 text-[11px] rounded border border-blue-200 text-blue-700 hover:bg-blue-50">수정</button>
                <button type="button" onclick="deleteCategory(${item.id}, '${escapeHtml(item.name)}')" class="px-2 py-1 text-[11px] rounded border border-red-200 text-red-700 hover:bg-red-50">삭제</button>
            </div>
        </div>
    `;
}

function destroySortables() {
    sortableInstances.forEach(instance => {
        try { instance.destroy(); } catch (e) {}
    });
    sortableInstances = [];
}

function initSortables() {
    const topList = document.getElementById('topList');
    if (!topList || typeof Sortable === 'undefined') return;

    sortableInstances.push(new Sortable(topList, {
        animation: 150,
        handle: '.drag-handle',
        draggable: '.top-card',
        onEnd: queueReorderSave
    }));

    document.querySelectorAll('.sub-list').forEach(el => {
        sortableInstances.push(new Sortable(el, {
            group: `sub-${activeKind}`,
            animation: 150,
            handle: '.drag-handle',
            draggable: '.sub-card',
            onEnd: queueReorderSave
        }));
    });

    document.querySelectorAll('.item-list').forEach(el => {
        sortableInstances.push(new Sortable(el, {
            group: `item-${activeKind}`,
            animation: 150,
            handle: '.drag-handle',
            draggable: '.item-row',
            onEnd: queueReorderSave
        }));
    });
}

function queueReorderSave() {
    if (reorderTimer) clearTimeout(reorderTimer);
    reorderTimer = setTimeout(saveReorder, 250);
}

function collectReorderUpdates() {
    const updates = [];
    const topList = document.getElementById('topList');
    if (!topList) return updates;

    const topCards = Array.from(topList.querySelectorAll(':scope > .top-card'));

    topCards.forEach((topCard, topIndex) => {
        const topId = Number(topCard.dataset.id || 0);
        if (!topId) return;

        updates.push({
            id: topId,
            level: 'top',
            parent_id: null,
            sort_order: topIndex + 1,
            creation_kind: activeKind
        });

        const subList = topCard.querySelector(`.sub-list[data-top-id="${topId}"]`);
        if (subList) {
            const subCards = Array.from(subList.querySelectorAll(':scope > .sub-card'));
            subCards.forEach((subCard, subIndex) => {
                const subId = Number(subCard.dataset.id || 0);
                if (!subId) return;

                updates.push({
                    id: subId,
                    level: 'sub',
                    parent_id: topId,
                    sort_order: subIndex + 1,
                    creation_kind: activeKind
                });

                const itemList = subCard.querySelector(`.item-list[data-parent-id="${subId}"]`);
                if (itemList) {
                    const itemRows = Array.from(itemList.querySelectorAll(':scope > .item-row'));
                    itemRows.forEach((itemRow, itemIndex) => {
                        const itemId = Number(itemRow.dataset.id || 0);
                        if (!itemId) return;
                        updates.push({
                            id: itemId,
                            level: 'item',
                            parent_id: subId,
                            sort_order: itemIndex + 1,
                            creation_kind: activeKind
                        });
                    });
                }
            });
        }

        const directItemList = topCard.querySelector(`.item-list[data-parent-id="${topId}"]`);
        if (directItemList) {
            const directItems = Array.from(directItemList.querySelectorAll(':scope > .item-row'));
            directItems.forEach((itemRow, itemIndex) => {
                const itemId = Number(itemRow.dataset.id || 0);
                if (!itemId) return;
                updates.push({
                    id: itemId,
                    level: 'item',
                    parent_id: topId,
                    sort_order: itemIndex + 1,
                    creation_kind: activeKind
                });
            });
        }
    });

    return updates;
}

async function saveReorder() {
    if (isSavingReorder) return;

    const updates = collectReorderUpdates();
    if (!updates.length) return;

    try {
        isSavingReorder = true;
        const res = await fetch('/api/categories.php?action=reorder', {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ updates })
        });
        const json = await res.json();
        if (!json?.success) throw new Error(json?.error || '정렬 저장 실패');

        updates.forEach(update => {
            const idx = allCategories.findIndex(c => Number(c.id) === Number(update.id));
            if (idx >= 0) {
                allCategories[idx].parent_id = update.parent_id === null ? null : Number(update.parent_id);
                allCategories[idx].level = normalizeLevel(update.level);
                allCategories[idx].sort_order = Number(update.sort_order || 0);
                allCategories[idx].creation_kind = normalizeKind(update.creation_kind) || allCategories[idx].creation_kind;
            }
        });

        flash('정렬이 저장되었습니다.');
    } catch (err) {
        console.error(err);
        flash('정렬 저장 중 오류가 발생했습니다.', 'error');
        loadCategories(true);
    } finally {
        isSavingReorder = false;
    }
}

function fillKindOptions(selected = activeKind) {
    const select = document.getElementById('categoryKind');
    if (!select) return;
    select.innerHTML = KIND_KEYS.map(kind => `
        <option value="${kind}" ${kind === selected ? 'selected' : ''}>${KIND_LABELS[kind]}</option>
    `).join('');
}

function openAddModal(defaults = {}) {
    document.getElementById('modalTitle').textContent = '카테고리 추가';
    document.getElementById('categoryForm').reset();
    document.getElementById('categoryId').value = '';

    const kind = normalizeKind(defaults.kind) || activeKind;
    fillKindOptions(kind);

    const level = normalizeLevel(defaults.level || 'top');
    document.getElementById('categoryLevel').value = level;
    document.getElementById('categorySortOrder').value = Number(defaults.sort_order || 0);

    updateParentOptions(defaults.parent_id ? Number(defaults.parent_id) : null);

    document.getElementById('categoryModal').classList.remove('hidden');
}

function closeModal() {
    document.getElementById('categoryModal').classList.add('hidden');
}

function updateParentOptions(selectedParentId = null) {
    const level = normalizeLevel(document.getElementById('categoryLevel').value);
    const kind = normalizeKind(document.getElementById('categoryKind').value) || activeKind;

    const parentWrap = document.getElementById('parentWrap');
    const parentSelect = document.getElementById('categoryParent');
    const promptWrap = document.getElementById('promptWrap');

    promptWrap.classList.toggle('hidden', level !== 'item');

    if (level === 'top') {
        parentWrap.classList.add('hidden');
        parentSelect.innerHTML = '<option value="">선택 안 함</option>';
        return;
    }

    parentWrap.classList.remove('hidden');

    let parents = [];
    if (level === 'sub') {
        parents = allCategories.filter(c => c.creation_kind === kind && c.level === 'top').sort(sortByOrder);
    } else {
        const subs = allCategories.filter(c => c.creation_kind === kind && c.level === 'sub').sort(sortByOrder);
        const tops = allCategories.filter(c => c.creation_kind === kind && c.level === 'top').sort(sortByOrder);
        parents = [...subs, ...tops];
    }

    parentSelect.innerHTML = '<option value="">선택...</option>' + parents.map(parent => {
        const prefix = parent.level === 'sub' ? '[SUB]' : '[TOP]';
        return `<option value="${parent.id}">${prefix} ${escapeHtml(parent.icon || '')} ${escapeHtml(parent.name)}</option>`;
    }).join('');

    if (selectedParentId) {
        parentSelect.value = String(selectedParentId);
    }
}

async function editCategory(id) {
    try {
        const res = await fetch(`/api/categories.php?action=detail&id=${encodeURIComponent(id)}`);
        const json = await res.json();
        if (!json?.success || !json.data) throw new Error(json?.error || '상세 조회 실패');

        const cat = normalizeCategory(json.data);

        document.getElementById('modalTitle').textContent = '카테고리 수정';
        document.getElementById('categoryId').value = cat.id;
        fillKindOptions(cat.creation_kind || activeKind);

        document.getElementById('categoryLevel').value = cat.level;
        document.getElementById('categoryName').value = cat.name || '';
        document.getElementById('categoryIcon').value = cat.icon || '';
        document.getElementById('categorySlug').value = cat.slug || '';
        document.getElementById('categoryDescription').value = cat.description || '';
        document.getElementById('categorySortOrder').value = Number(cat.sort_order || 0);
        document.getElementById('categoryPrompt').value = cat.prompt_template || '';

        updateParentOptions(cat.parent_id || null);

        document.getElementById('categoryModal').classList.remove('hidden');
    } catch (err) {
        console.error(err);
        flash('카테고리 정보를 불러오지 못했습니다.', 'error');
    }
}

async function deleteCategory(id, name) {
    if (!confirm(`"${name}" 카테고리를 삭제하시겠습니까?`)) return;

    try {
        const res = await fetch(`/api/categories.php?id=${encodeURIComponent(id)}`, { method: 'DELETE' });
        const json = await res.json();
        if (!json?.success) throw new Error(json?.error || '삭제 실패');

        flash('카테고리가 삭제되었습니다.');
        await loadCategories(true);
    } catch (err) {
        console.error(err);
        flash('카테고리 삭제 중 오류가 발생했습니다.', 'error');
    }
}

document.getElementById('categoryForm').addEventListener('submit', async (e) => {
    e.preventDefault();

    const form = e.currentTarget;
    const formData = new FormData(form);
    const payload = Object.fromEntries(formData.entries());

    payload.level = normalizeLevel(payload.level || 'top');
    payload.creation_kind = normalizeKind(payload.creation_kind || activeKind) || activeKind;
    payload.sort_order = Number(payload.sort_order || 0);

    if (payload.level === 'top') {
        payload.parent_id = null;
    } else if (!payload.parent_id) {
        payload.parent_id = null;
    } else {
        payload.parent_id = Number(payload.parent_id);
    }

    const isEdit = Boolean(payload.id);

    try {
        const res = await fetch('/api/categories.php', {
            method: isEdit ? 'PUT' : 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });

        const json = await res.json();
        if (!json?.success) throw new Error(json?.error || '저장 실패');

        flash(isEdit ? '카테고리가 수정되었습니다.' : '카테고리가 추가되었습니다.');
        closeModal();
        await loadCategories(true);
    } catch (err) {
        console.error(err);
        flash(err.message || '저장 중 오류가 발생했습니다.', 'error');
    }
});

document.addEventListener('DOMContentLoaded', () => {
    fillKindOptions(activeKind);
    loadCategories();
    loadCategoryHistory(true);
});

document.addEventListener('click', (event) => {
    const btn = event.target.closest('[data-rollback-log-id]');
    if (!btn) return;
    rollbackCategoryChange(btn.getAttribute('data-rollback-log-id'));
});
</script>
