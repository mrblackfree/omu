<?php
session_start();
require_once __DIR__ . '/../load_env.php';
require_once __DIR__ . '/../public/includes/seo_meta.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/includes/studio_layout.php';

if (!isset($_SESSION['user_id']) && !isset($_SESSION['admin_logged_in'])) { header('Location: /'); exit; }
$isAdmin = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
$userId = intval($_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'] ?? 0);
$userName = (string) ($_SESSION['user_name'] ?? $_SESSION['user_email'] ?? $_SESSION['admin_user_name'] ?? $_SESSION['admin_email'] ?? '사용자');
$user = []; $userCredits = 0; $sidebarSongs = [];
try {
    $db = Database::getInstance()->getConnection();
    if ($userId > 0) {
        $s = $db->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
        $s->execute([$userId]);
        $user = $s->fetch(PDO::FETCH_ASSOC) ?: [];
        $userCredits = intval($user['credits'] ?? 0);
        $userName = (string) ($user['name'] ?? $userName);
    }
    $r = $db->query("SELECT s.*,u.name user_name FROM user_songs s LEFT JOIN users u ON u.id=s.user_id WHERE s.is_public=1 ORDER BY s.created_at DESC LIMIT 6");
    $sidebarSongs = $r ? $r->fetchAll(PDO::FETCH_ASSOC) : [];
} catch (Throwable $e) {}
?>
<!DOCTYPE html><html lang="ko"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php echo omu_render_seo_meta(['title' => '프리미엄 도구 - OMU Studio']); ?>
<script src="https://cdn.tailwindcss.com"></script><link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>body{font-family:'Outfit',sans-serif;background:#09090b;color:#fafafa}.box{border:1px solid rgba(63,63,70,.65);background:rgba(24,24,27,.82);border-radius:1rem}.soft::-webkit-scrollbar{width:8px}.soft::-webkit-scrollbar-thumb{background:#3f3f46;border-radius:999px}.tool-desc{margin-top:.35rem;padding:.58rem .72rem;border:1px solid rgba(113,113,122,.45);border-radius:.7rem;background:linear-gradient(90deg,rgba(39,39,42,.75),rgba(24,24,27,.65));font-size:12px;line-height:1.5;color:#e4e4e7}.tool-desc::before{content:'안내';display:inline-block;margin-right:.45rem;padding:.08rem .4rem;border:1px solid rgba(251,191,36,.5);border-radius:999px;background:rgba(251,191,36,.15);color:#fde68a;font-size:10px;font-weight:700;letter-spacing:.02em;vertical-align:middle}</style>
</head><body class="min-h-screen">
<?php
studio_render_desktop_sidebar([
    'active' => 'premium_tools',
    'userName' => $userName,
    'profileImage' => $user['profile_image'] ?? '',
    'userCredits' => $userCredits,
    'isAdmin' => $isAdmin,
    'showUser' => true,
    'logoutUrl' => '/api/auth/logout.php?redirect=/'
]);
studio_render_mobile_shell([
    'active' => 'premium_tools',
    'userName' => $userName,
    'profileImage' => $user['profile_image'] ?? '',
    'userCredits' => $userCredits,
    'isAdmin' => $isAdmin,
    'showUser' => true,
    'logoutUrl' => '/api/auth/logout.php?redirect=/'
]);
?>
<div id="toastRoot" class="fixed top-4 right-4 z-[180] space-y-2 pointer-events-none"></div>
<main class="lg:ml-64 min-h-screen pt-14 lg:pt-0">
    <div class="flex flex-col lg:flex-row min-h-screen">
        <section class="flex-1 min-w-0 px-3 sm:px-4 lg:px-6 py-5 lg:py-7 space-y-4">
            <div class="box p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="text-xs uppercase tracking-[.2em] text-amber-100/80">프리미엄 툴킷</p>
                        <h1 class="text-2xl font-bold">프리미엄 도구</h1>
                    </div>
                    <div class="text-right">
                        <p id="planName" class="text-lg font-semibold text-amber-100">불러오는 중...</p>
                        <p id="planState" class="text-xs text-zinc-300">확인 중</p>
                    </div>
                </div>
                <div class="mt-2 text-xs">
                    <span id="busy" class="px-2 py-1 rounded-full border border-zinc-700 bg-zinc-900 hidden">불러오는 중...</span>
                </div>
                <div id="premiumUpgradeGuide" class="mt-3 rounded-xl border border-amber-300/30 bg-amber-400/10 px-3 py-2.5 text-sm font-medium leading-relaxed text-amber-100">
                    현재 플랜에서는 생성 기능이 제한됩니다. 상단 우측 `유료 플랜`에서 업그레이드하면 모든 도구를 즉시 사용할 수 있습니다.
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
                <div class="box p-4 space-y-2">
                    <h2 class="font-semibold">프리셋</h2>
                    <input id="pName" class="w-full px-3 py-2 rounded-lg bg-zinc-900 border border-zinc-700 text-sm" placeholder="이름">
                    <textarea id="pPrompt" rows="2" class="w-full px-3 py-2 rounded-lg bg-zinc-900 border border-zinc-700 text-sm" placeholder="프롬프트"></textarea>
                    <input id="pTags" class="w-full px-3 py-2 rounded-lg bg-zinc-900 border border-zinc-700 text-sm" placeholder="태그(쉼표로 구분)">
                    <div class="flex gap-2">
                        <button id="pCreate" class="px-3 py-2 rounded-lg border border-amber-300/40 text-amber-100 text-sm">생성</button>
                        <button id="pSuggest" class="px-3 py-2 rounded-lg border border-sky-400/40 text-sky-100 text-sm">추천</button>
                        <button id="pReload" class="px-3 py-2 rounded-lg border border-zinc-600 text-zinc-200 text-sm">새로고침</button>
                    </div>
                    <div id="pList" class="space-y-2 max-h-52 overflow-y-auto soft"></div>
                    <p class="tool-desc">자주 쓰는 프롬프트를 저장해 다음 생성에서 빠르게 재사용합니다.</p>
                </div>

                <div class="box p-4 space-y-2">
                    <h2 class="font-semibold">콘텐츠 패키지</h2>
                    <select id="pkgSong" class="w-full px-3 py-2 rounded-lg bg-zinc-900 border border-zinc-700 text-sm"></select>
                    <input id="pkgName" class="w-full px-3 py-2 rounded-lg bg-zinc-900 border border-zinc-700 text-sm" placeholder="패키지 이름">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-2">
                        <select id="pkgGoal" class="px-3 py-2 rounded-lg bg-zinc-900 border border-zinc-700 text-sm">
                            <option value="engagement">목표: 참여</option>
                            <option value="conversion">목표: 전환</option>
                            <option value="brand">목표: 브랜딩</option>
                        </select>
                        <select id="pkgTone" class="px-3 py-2 rounded-lg bg-zinc-900 border border-zinc-700 text-sm">
                            <option value="premium">톤: 프리미엄</option>
                            <option value="warm">톤: 웜</option>
                            <option value="energetic">톤: 에너지</option>
                            <option value="calm">톤: 차분</option>
                        </select>
                        <input id="pkgAudience" class="px-3 py-2 rounded-lg bg-zinc-900 border border-zinc-700 text-sm" placeholder="타깃(예: 20대 여성)">
                    </div>
                    <div class="flex gap-2">
                        <button id="pkgCreate" class="px-3 py-2 rounded-lg border border-cyan-400/40 text-cyan-100 text-sm">생성</button>
                        <button id="pkgReload" class="px-3 py-2 rounded-lg border border-zinc-600 text-zinc-200 text-sm">새로고침</button>
                    </div>
                    <div id="pkgList" class="space-y-2 max-h-52 overflow-y-auto soft"></div>
                    <p class="tool-desc">노래 1곡을 기반으로 제목/카피/SNS 텍스트 등 배포용 묶음을 자동 생성합니다.</p>
                </div>

                <div class="box p-4 space-y-2">
                    <h2 class="font-semibold">메타데이터</h2>
                    <select id="mSong" class="w-full px-3 py-2 rounded-lg bg-zinc-900 border border-zinc-700 text-sm"></select>
                    <select id="mPlatform" class="w-full px-3 py-2 rounded-lg bg-zinc-900 border border-zinc-700 text-sm">
                        <option>youtube</option>
                        <option>tiktok</option>
                        <option>instagram</option>
                        <option>spotify</option>
                    </select>
                    <input id="mKeywords" class="w-full px-3 py-2 rounded-lg bg-zinc-900 border border-zinc-700 text-sm" placeholder="키워드(쉼표로 구분)">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                        <input id="mTone" class="px-3 py-2 rounded-lg bg-zinc-900 border border-zinc-700 text-sm" placeholder="톤(예: premium)">
                        <input id="mCta" class="px-3 py-2 rounded-lg bg-zinc-900 border border-zinc-700 text-sm" placeholder="CTA 문구">
                    </div>
                    <div class="flex gap-2">
                        <button id="mCreate" class="px-3 py-2 rounded-lg border border-fuchsia-400/40 text-fuchsia-100 text-sm">생성</button>
                        <button id="mReload" class="px-3 py-2 rounded-lg border border-zinc-600 text-zinc-200 text-sm">새로고침</button>
                    </div>
                    <div id="mList" class="space-y-2 max-h-52 overflow-y-auto soft"></div>
                    <p class="tool-desc">플랫폼별 제목/설명/태그/해시태그를 자동 생성해 업로드 시간을 줄입니다.</p>
                </div>

                <div class="box p-4 space-y-2">
                    <h2 class="font-semibold">YouTube 업로드</h2>
                    <div class="rounded-lg border border-zinc-800 bg-zinc-950/70 p-3 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p id="ytConnectionStatus" class="text-xs text-zinc-300">연결 상태 확인 중...</p>
                            <div class="flex gap-2">
                                <button id="ytConnect" class="px-2.5 py-1.5 rounded border border-sky-400/35 text-sky-100 text-xs">유튜브 연결하기</button>
                                <button id="ytDisconnect" class="px-2.5 py-1.5 rounded border border-red-400/35 text-red-100 text-xs">연결 해제</button>
                            </div>
                        </div>
                        <input id="ytApiKey" class="w-full px-3 py-2 rounded-lg bg-zinc-900 border border-zinc-700 text-sm" placeholder="YouTube API Key 입력 (선택)">
                    </div>
                    <select id="ytSong" class="w-full px-3 py-2 rounded-lg bg-zinc-900 border border-zinc-700 text-sm">
                        <option value="">뮤직비디오 선택</option>
                    </select>
                    <div class="flex gap-2">
                        <button id="ytRefreshVideos" class="px-3 py-2 rounded-lg border border-zinc-600 text-zinc-200 text-sm">영상 목록 새로고침</button>
                        <button id="ytGenerateMeta" class="px-3 py-2 rounded-lg border border-sky-400/40 text-sky-100 text-sm">제목/설명 자동 생성</button>
                    </div>
                    <input id="ytTitle" class="w-full px-3 py-2 rounded-lg bg-zinc-900 border border-zinc-700 text-sm" placeholder="업로드 제목">
                    <textarea id="ytDescription" rows="4" class="w-full px-3 py-2 rounded-lg bg-zinc-900 border border-zinc-700 text-sm" placeholder="업로드 설명"></textarea>
                    <input id="ytTags" class="w-full px-3 py-2 rounded-lg bg-zinc-900 border border-zinc-700 text-sm" placeholder="태그(쉼표 구분)">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                        <select id="ytPrivacy" class="px-3 py-2 rounded-lg bg-zinc-900 border border-zinc-700 text-sm">
                            <option value="public">공개</option>
                            <option value="unlisted">일부공개</option>
                            <option value="private">비공개</option>
                        </select>
                        <button id="ytUpload" class="px-3 py-2 rounded-lg border border-red-400/40 text-red-100 text-sm">유튜브 업로드</button>
                    </div>
                    <div id="ytResult" class="space-y-2 max-h-40 overflow-y-auto soft"></div>
                    <p class="tool-desc">생성한 뮤직비디오를 선택하고 제목/설명을 자동 제안받은 뒤 수정해서 바로 업로드할 수 있습니다.</p>
                </div>

                <div class="box p-4 space-y-2">
                    <h2 class="font-semibold">협업</h2>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-2">
                        <input id="wName" class="md:col-span-2 px-3 py-2 rounded-lg bg-zinc-900 border border-zinc-700 text-sm" placeholder="워크스페이스 이름">
                        <button id="wCreate" class="px-3 py-2 rounded-lg border border-emerald-400/40 text-emerald-100 text-sm">생성</button>
                    </div>
                    <input id="wDesc" class="w-full px-3 py-2 rounded-lg bg-zinc-900 border border-zinc-700 text-sm" placeholder="워크스페이스 설명(선택)">
                    <button id="wReload" class="px-3 py-2 rounded-lg border border-zinc-600 text-zinc-200 text-sm">목록 새로고침</button>
                    <div id="wList" class="space-y-2 max-h-32 overflow-y-auto soft"></div>

                    <div id="wDetail" class="hidden border border-zinc-800 rounded-lg p-2 bg-zinc-950/60 space-y-2">
                        <div class="flex justify-between items-start gap-2">
                            <div>
                                <p id="wTitle" class="text-xs font-semibold"></p>
                                <p id="wSummary" class="text-[11px] text-zinc-500 mt-0.5"></p>
                            </div>
                            <div class="flex items-center gap-1">
                                <p id="wRole" class="text-[11px] text-zinc-400"></p>
                                <button id="wRename" class="text-[11px] px-2 py-1 rounded border border-zinc-600 text-zinc-200">이름수정</button>
                                <button id="wDelete" class="text-[11px] px-2 py-1 rounded border border-red-400/35 text-red-100">삭제</button>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                            <div class="space-y-1">
                                <p class="text-[11px] text-zinc-400">멤버</p>
                                <div class="grid grid-cols-3 gap-1">
                                    <input id="wEmail" class="col-span-2 px-2 py-1 rounded bg-zinc-900 border border-zinc-700 text-xs" placeholder="이메일">
                                    <select id="wInviteRole" class="px-2 py-1 rounded bg-zinc-900 border border-zinc-700 text-xs">
                                        <option value="viewer">조회자</option>
                                        <option value="editor">편집자</option>
                                    </select>
                                </div>
                                <button id="wInvite" class="px-2 py-1 rounded border border-sky-400/35 text-sky-100 text-xs">초대</button>
                                <div id="wMembers" class="space-y-1 max-h-28 overflow-y-auto soft"></div>
                            </div>
                            <div class="space-y-1">
                                <p class="text-[11px] text-zinc-400">노래</p>
                                <div class="grid grid-cols-3 gap-1">
                                    <select id="wSong" class="col-span-2 px-2 py-1 rounded bg-zinc-900 border border-zinc-700 text-xs"></select>
                                    <select id="wPerm" class="px-2 py-1 rounded bg-zinc-900 border border-zinc-700 text-xs">
                                        <option value="view">보기</option>
                                        <option value="comment" selected>댓글</option>
                                        <option value="edit">편집</option>
                                    </select>
                                </div>
                                <button id="wSongAdd" class="px-2 py-1 rounded border border-emerald-400/35 text-emerald-100 text-xs">노래 추가</button>
                                <div id="wSongs" class="space-y-1 max-h-28 overflow-y-auto soft"></div>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                            <div class="space-y-1">
                                <p class="text-[11px] text-zinc-400">댓글</p>
                                <select id="wComSong" class="w-full px-2 py-1 rounded bg-zinc-900 border border-zinc-700 text-xs"></select>
                                <textarea id="wComText" rows="2" class="w-full px-2 py-1 rounded bg-zinc-900 border border-zinc-700 text-xs" placeholder="댓글 입력"></textarea>
                                <button id="wComAdd" class="px-2 py-1 rounded border border-fuchsia-400/35 text-fuchsia-100 text-xs">추가</button>
                                <div id="wComments" class="space-y-1 max-h-28 overflow-y-auto soft"></div>
                            </div>
                            <div class="space-y-1">
                                <p class="text-[11px] text-zinc-400">공유 링크</p>
                                <div class="grid grid-cols-3 gap-1">
                                    <select id="wShareSong" class="col-span-2 px-2 py-1 rounded bg-zinc-900 border border-zinc-700 text-xs"></select>
                                    <select id="wSharePerm" class="px-2 py-1 rounded bg-zinc-900 border border-zinc-700 text-xs">
                                        <option value="view">보기</option>
                                        <option value="comment">댓글</option>
                                    </select>
                                </div>
                                <div class="grid grid-cols-2 gap-1">
                                    <input id="wShareDays" type="number" min="1" max="365" value="30" class="px-2 py-1 rounded bg-zinc-900 border border-zinc-700 text-xs">
                                    <button id="wShareCreate" class="px-2 py-1 rounded border border-amber-300/35 text-amber-100 text-xs">생성</button>
                                </div>
                                <div id="wShares" class="space-y-1 max-h-28 overflow-y-auto soft"></div>
                            </div>
                        </div>
                        <div class="space-y-1">
                            <div class="flex items-center justify-between">
                                <p class="text-[11px] text-zinc-400">활동 로그</p>
                                <button id="wActivityReload" class="text-[11px] px-2 py-1 rounded border border-zinc-600 text-zinc-200">새로고침</button>
                            </div>
                            <div id="wActivity" class="space-y-1 max-h-28 overflow-y-auto soft"></div>
                        </div>
                    </div>
                    <p class="tool-desc">팀 멤버 초대, 노래 공유, 댓글 리뷰를 한 화면에서 관리할 수 있습니다.</p>
                </div>
            </div>

            <div class="box p-4 space-y-2">
                <h2 class="font-semibold">웹훅</h2>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-2">
                    <select id="hEvent" class="px-2 py-2 rounded bg-zinc-900 border border-zinc-700 text-sm">
                        <option value="*">*</option>
                        <option>song.completed</option>
                        <option>song.failed</option>
                        <option>video.completed</option>
                        <option>video.failed</option>
                        <option>metadata.generated</option>
                        <option>content.package.generated</option>
                    </select>
                    <input id="hUrl" class="md:col-span-2 px-2 py-2 rounded bg-zinc-900 border border-zinc-700 text-sm" placeholder="https://example.com/webhook">
                    <button id="hCreate" class="px-2 py-2 rounded border border-indigo-400/35 text-indigo-100 text-sm">생성</button>
                </div>
                <div class="flex gap-2">
                    <button id="hReload" class="px-2 py-2 rounded border border-zinc-600 text-zinc-200 text-sm">웹훅 새로고침</button>
                    <button id="hLogReload" class="px-2 py-2 rounded border border-zinc-600 text-zinc-200 text-sm">로그 새로고침</button>
                </div>
                <div id="hList" class="space-y-2 max-h-44 overflow-y-auto soft"></div>
                <div id="hLogs" class="space-y-2 max-h-44 overflow-y-auto soft"></div>
                <p class="tool-desc">생성 완료/실패 이벤트를 외부 서비스로 자동 전송해 후처리를 자동화합니다.</p>
            </div>
        </section>

        <?php studio_render_right_panel(['songs'=>$sidebarSongs,'userCredits'=>$userCredits,'panelClass'=>'hidden lg:block w-80 flex-shrink-0 border-l border-zinc-800/50 bg-zinc-950/50','recentContainerId'=>'recentSongs']); ?>
    </div>
</main>
<script>
window.__omuPremiumToolsContext = {
    isAdmin: <?php echo $isAdmin ? 'true' : 'false'; ?>
};
</script>
<script>
const API={songs:'/api/songs.php',presets:'/api/presets.php',packages:'/api/content_packages.php',metadata:'/api/metadata.php',collab:'/api/collab.php',webhooks:'/api/webhooks.php',youtube:'/api/youtube_tools.php'},S={songs:[],wid:0,wrole:'none',wd:null,isPaid:false,isAdmin:!!(window.__omuPremiumToolsContext&&window.__omuPremiumToolsContext.isAdmin)};
const $=id=>document.getElementById(id),E=v=>{const d=document.createElement('div');d.textContent=String(v??'');return d.innerHTML;},L=(id,m='불러오는 중...')=>{const el=$(id);if(el)el.innerHTML=`<p class="text-xs text-zinc-500">${E(m)}</p>`;};
const K=v=>({owner:'소유자',editor:'편집자',viewer:'조회자',member:'멤버',none:'없음',pending:'대기중',accepted:'수락됨',revoked:'해제됨',view:'보기',comment:'댓글',edit:'편집'}[String(v??'').toLowerCase()]||String(v??''));
const busy=v=>$('busy').classList.toggle('hidden',!v),toast=(m,t='info')=>{const map={info:'border-zinc-600 bg-zinc-900',success:'border-emerald-400/35 bg-emerald-500/10',warn:'border-amber-300/35 bg-amber-500/10',error:'border-red-400/35 bg-red-500/10'};const c=map[t]||map.info;const x=document.createElement('div');x.className=`pointer-events-auto px-3 py-2 rounded border text-xs ${c}`;x.textContent=m;$('toastRoot').appendChild(x);setTimeout(()=>x.remove(),2600)};
const isUpgradeRequiredError=e=>!!(e&&e.requireUpgrade)||/premium|upgrade|프리미엄|유료/i.test(String(e&&e.message||''));
const canUsePremium=()=>S.isPaid||S.isAdmin;
function renderUpgradeBlocked(id){const el=$(id);if(!el)return;el.innerHTML='<div class="rounded border border-amber-300/30 bg-amber-400/10 px-3 py-2 text-xs text-amber-100">프리미엄 전용 기능입니다. <a href="/studio/pricing.php" class="underline">업그레이드</a> 후 이용할 수 있습니다.</div>';}
function renderPremiumGuide(){const guide=$('premiumUpgradeGuide');if(!guide)return;guide.classList.remove('hidden');if(canUsePremium()){guide.classList.remove('border-amber-300/30','bg-amber-400/10','text-amber-100');guide.classList.add('border-emerald-300/30','bg-emerald-400/10','text-emerald-100');guide.textContent=S.isPaid?'현재 프리미엄 플랜 이용 중입니다. 아래 도구를 즉시 생성하고 관리할 수 있습니다.':'관리자 계정은 프리미엄 도구 접근이 허용됩니다. 아래 기능을 바로 사용할 수 있습니다.';return;}guide.classList.remove('border-emerald-300/30','bg-emerald-400/10','text-emerald-100');guide.classList.add('border-amber-300/30','bg-amber-400/10','text-amber-100');guide.innerHTML='현재 플랜에서는 생성 기능이 제한됩니다. 상단 우측 <a href="/studio/pricing.php" class="underline">유료 플랜</a>에서 업그레이드하면 모든 도구를 즉시 사용할 수 있습니다.';}
function applyPremiumGate(){const allowed=canUsePremium();renderPremiumGuide();['pCreate','pSuggest','pkgCreate','mCreate','wCreate','wRename','wDelete','hCreate','wInvite','wSongAdd','wComAdd','wShareCreate','wActivityReload','ytConnect','ytDisconnect','ytGenerateMeta','ytUpload','ytRefreshVideos'].forEach(id=>{const b=$(id);if(!b)return;b.disabled=!allowed;b.classList.toggle('opacity-40',!allowed);b.classList.toggle('cursor-not-allowed',!allowed);});if(!allowed){['pList','pkgList','mList','wList','hList','hLogs','ytResult'].forEach(renderUpgradeBlocked);}}
function ensurePremiumAction(){if(canUsePremium())return true;toast('프리미엄 기능입니다. 요금제 업그레이드 후 이용해 주세요.','warn');window.location.href='/studio/pricing.php';return false;}
async function req(u,o={}){const r=await fetch(u,{credentials:'same-origin',...o});let d={};try{d=await r.json()}catch(e){}if(!r.ok||d.success===false){const err=new Error(d.error||`HTTP ${r.status}`);err.requireUpgrade=!!d.requireUpgrade;err.requireLogin=!!d.requireLogin;err.payload=d;err.status=r.status;throw err;}return d;}
const post=(u,p)=>req(u,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(p||{})});
async function hold(btn,fn){const b=typeof btn==='string'?$(btn):btn;if(!b)return fn();b.disabled=true;b.classList.add('opacity-50','cursor-not-allowed');try{return await fn()}finally{b.disabled=false;b.classList.remove('opacity-50','cursor-not-allowed')}}
function songOpts(ids){const o=S.songs.map(s=>`<option value="${+s.id||0}">${E(s.title||`노래 #${s.id}`)}</option>`).join('')||'<option value="">노래 없음</option>';ids.forEach(id=>$(id).innerHTML=o)}
function linkedOpts(){const r=Array.isArray(S.wd?.songs)?S.wd.songs:[],o=r.map(s=>`<option value="${+s.song_id||0}">${E(s.title||`노래 #${s.song_id}`)}</option>`).join('')||'<option value="">연결된 노래 없음</option>';['wComSong','wShareSong'].forEach(id=>$(id).innerHTML=o)}
async function loadStatus(){try{const d=await req(`${API.presets}?action=status`);S.isPaid=!!d.is_paid;$('planName').textContent=d.benefits?.plan_name||(S.isAdmin?'관리자':'무료');$('planState').textContent=S.isPaid?'프리미엄 이용 가능':(S.isAdmin?'관리자 접근 모드':'프리미엄 미이용');applyPremiumGate();if(!canUsePremium())toast('무료 플랜은 프리미엄 API 사용이 제한됩니다.','warn')}catch(e){S.isPaid=false;$('planName').textContent=S.isAdmin?'관리자':'확인 실패';$('planState').textContent=S.isAdmin?'관리자 접근 모드':'확인 실패';applyPremiumGate();if(!S.isAdmin)toast(e.message,'error')}}
async function loadSongs(){try{const d=await req(`${API.songs}?action=list`);S.songs=Array.isArray(d.songs)?d.songs:[];songOpts(['pkgSong','mSong','wSong'])}catch(e){toast(`노래 목록: ${e.message}`,'error')}}
async function loadPresets(){L('pList');try{const d=await req(`${API.presets}?action=list`),r=Array.isArray(d.presets)?d.presets:[];$('pList').innerHTML=r.length?r.map(x=>`<div class="border border-zinc-800 rounded p-2 bg-zinc-950/70 space-y-1"><div class="flex items-start justify-between gap-2"><div class="min-w-0"><p class="text-sm font-semibold truncate">${E(x.name)} ${+x.is_default===1?'<span class="ml-1 text-[10px] px-1.5 py-0.5 rounded border border-amber-300/35 text-amber-100">기본</span>':''}</p><p class="text-[11px] text-zinc-500">사용 ${+x.usage_count||0}회 · ${E(x.category_mode||'music')}</p></div><div class="flex gap-1"><button data-use="${+x.id||0}" class="text-[11px] px-2 py-1 rounded border border-sky-400/35 text-sky-100">적용</button><button data-default="${+x.id||0}" class="text-[11px] px-2 py-1 rounded border border-amber-300/35 text-amber-100">기본</button><button data-del="${+x.id||0}" class="text-[11px] px-2 py-1 rounded border border-red-400/35 text-red-100">삭제</button></div></div><p class="text-xs text-zinc-400 line-clamp-2">${E(x.prompt_seed||'')}</p><p class="text-[11px] text-zinc-500">${E(x.style_tags||'')}</p></div>`).join(''):'<p class="text-xs text-zinc-500">프리셋이 없습니다</p>';$('pList').querySelectorAll('[data-use]').forEach(b=>b.onclick=async()=>{const id=+b.dataset.use||0;const row=r.find(v=>(+v.id||0)===id);if(!row)return;$('pName').value=row.name||'';$('pPrompt').value=row.prompt_seed||'';$('pTags').value=row.style_tags||'';try{await post(API.presets,{action:'mark_used',id});}catch(e){}toast('프리셋을 입력창에 적용했습니다','success')});$('pList').querySelectorAll('[data-default]').forEach(b=>b.onclick=async()=>{const id=+b.dataset.default||0;if(!id)return;try{await post(API.presets,{action:'set_default',id});toast('기본 프리셋으로 설정했습니다','success');loadPresets()}catch(e){toast(e.message,'error')}});$('pList').querySelectorAll('[data-del]').forEach(b=>b.onclick=async()=>{if(!confirm('프리셋을 삭제할까요?'))return;try{await post(API.presets,{action:'delete',id:+b.dataset.del||0});toast('프리셋이 삭제되었습니다','success');loadPresets()}catch(e){toast(e.message,'error')}})}catch(e){if(isUpgradeRequiredError(e)){renderUpgradeBlocked('pList');return;}$('pList').innerHTML='<p class="text-xs text-zinc-500">이용 불가</p>';toast(e.message,'error')}}
async function createPreset(){if(!ensurePremiumAction())return;const n=$('pName').value.trim(),p=$('pPrompt').value.trim(),t=$('pTags').value.trim();if(!n||!p){toast('이름과 프롬프트를 입력하세요','warn');return}await hold('pCreate',async()=>{try{await post(API.presets,{action:'create',name:n,prompt_seed:p,style_tags:t||undefined});$('pName').value='';$('pPrompt').value='';$('pTags').value='';toast('프리셋이 생성되었습니다','success');loadPresets()}catch(e){toast(e.message,'error')}})}
async function suggestPreset(){if(!ensurePremiumAction())return;const keyword=$('pName').value.trim();await hold('pSuggest',async()=>{try{const d=await post(API.presets,{action:'suggest',keyword,category_mode:'music'});const s=d.suggestion||{};$('pName').value=s.name||keyword||'';$('pPrompt').value=s.prompt_seed||'';$('pTags').value=s.style_tags||'';toast('추천 프리셋이 반영되었습니다','success')}catch(e){toast(e.message,'error')}})}
async function loadPackages(){L('pkgList');try{const d=await req(`${API.packages}?action=list`),r=Array.isArray(d.packages)?d.packages:[];$('pkgList').innerHTML=r.length?r.map(x=>{const st=x.strategy||x.package?.strategy||{};const v=x.package?.variants?Object.keys(x.package.variants).length:0;return `<div class="border border-zinc-800 rounded p-2 bg-zinc-950/70 space-y-1"><div class="flex justify-between gap-2"><p class="text-sm font-semibold truncate">${E(x.package_name||'패키지')}</p><button data-del="${+x.id||0}" class="text-xs px-2 py-1 rounded border border-red-400/35 text-red-100">삭제</button></div><p class="text-[11px] text-zinc-500">노래 #${+x.song_id||0} · 변형 ${v}개 · ${E(x.schema_version||'v1')}</p><p class="text-[11px] text-zinc-400">목표 ${E(st.goal||'-')} · 톤 ${E(st.tone||'-')} · 타깃 ${E(st.audience||'-')}</p></div>`}).join(''):'<p class="text-xs text-zinc-500">패키지가 없습니다</p>';$('pkgList').querySelectorAll('[data-del]').forEach(b=>b.onclick=async()=>{if(!confirm('패키지를 삭제할까요?'))return;try{await post(API.packages,{action:'delete',id:+b.dataset.del||0});toast('패키지가 삭제되었습니다','success');loadPackages()}catch(e){toast(e.message,'error')}})}catch(e){if(isUpgradeRequiredError(e)){renderUpgradeBlocked('pkgList');return;}$('pkgList').innerHTML='<p class="text-xs text-zinc-500">이용 불가</p>';toast(e.message,'error')}}
async function createPackage(){if(!ensurePremiumAction())return;const sid=+$('pkgSong').value||0;if(!sid){toast('노래를 선택하세요','warn');return}await hold('pkgCreate',async()=>{try{await post(API.packages,{action:'generate',song_id:sid,package_name:$('pkgName').value.trim()||undefined,goal:$('pkgGoal').value,tone:$('pkgTone').value,audience:$('pkgAudience').value.trim()||undefined});toast('패키지가 생성되었습니다','success');loadPackages()}catch(e){toast(e.message,'error')}})}
async function loadMeta(){L('mList');try{const d=await req(`${API.metadata}?action=list`),r=Array.isArray(d.items)?d.items:[];$('mList').innerHTML=r.length?r.map(x=>`<div class="border border-zinc-800 rounded p-2 bg-zinc-950/70 space-y-1"><div class="flex justify-between gap-2"><p class="text-sm font-semibold truncate">${E(x.title||'-')}</p><button data-del="${+x.id||0}" class="text-xs px-2 py-1 rounded border border-red-400/35 text-red-100">삭제</button></div><p class="text-xs text-zinc-400">${E(x.platform||'-')} · 노래 #${+x.song_id||0} · 점수 ${+x.quality_score||0}</p><p class="text-[11px] text-zinc-500">태그 ${Array.isArray(x.tags)?x.tags.length:0}개 · 해시태그 ${Array.isArray(x.hashtags)?x.hashtags.length:0}개</p></div>`).join(''):'<p class="text-xs text-zinc-500">메타데이터가 없습니다</p>';$('mList').querySelectorAll('[data-del]').forEach(b=>b.onclick=async()=>{if(!confirm('메타데이터를 삭제할까요?'))return;try{await post(API.metadata,{action:'delete',id:+b.dataset.del||0});toast('메타데이터가 삭제되었습니다','success');loadMeta()}catch(e){toast(e.message,'error')}})}catch(e){if(isUpgradeRequiredError(e)){renderUpgradeBlocked('mList');return;}$('mList').innerHTML='<p class="text-xs text-zinc-500">이용 불가</p>';toast(e.message,'error')}}
async function createMeta(){if(!ensurePremiumAction())return;const sid=+$('mSong').value||0;if(!sid){toast('노래를 선택하세요','warn');return}await hold('mCreate',async()=>{try{await post(API.metadata,{action:'generate',song_id:sid,platform:$('mPlatform').value,keywords:$('mKeywords').value.trim(),tone:$('mTone').value.trim()||undefined,call_to_action:$('mCta').value.trim()||undefined});toast('메타데이터가 생성되었습니다','success');loadMeta()}catch(e){toast(e.message,'error')}})}
async function loadWs(){L('wList');try{const d=await req(`${API.collab}?action=workspace_list`),o=Array.isArray(d.owned)?d.owned:[],j=Array.isArray(d.joined)?d.joined:[],r=[...o.map(x=>({...x,_r:'owner'})),...j];$('wList').innerHTML=r.length?r.map(x=>`<div class="border border-zinc-800 rounded p-2 bg-zinc-950/70 flex justify-between gap-2"><div class="min-w-0"><p class="text-sm truncate">${E(x.name||`워크스페이스 #${x.id}`)}</p><p class="text-[11px] text-zinc-500">${E(K(x._r||x.role||'member'))} · 멤버 ${+x.member_count||0} · 노래 ${+x.song_count||0} · 댓글 ${+x.comment_count||0}</p></div><button data-open="${+x.id||0}" class="text-xs px-2 py-1 rounded border border-sky-400/35 text-sky-100">열기</button></div>`).join(''):'<p class="text-xs text-zinc-500">워크스페이스가 없습니다</p>';$('wList').querySelectorAll('[data-open]').forEach(b=>b.onclick=()=>openWs(+b.dataset.open||0))}catch(e){if(isUpgradeRequiredError(e)){renderUpgradeBlocked('wList');return;}$('wList').innerHTML='<p class="text-xs text-zinc-500">이용 불가</p>';toast(e.message,'error')}}
async function createWs(){if(!ensurePremiumAction())return;const n=$('wName').value.trim(),desc=$('wDesc').value.trim();if(!n){toast('워크스페이스 이름을 입력하세요','warn');return}await hold('wCreate',async()=>{try{await post(API.collab,{action:'workspace_create',name:n,description:desc||undefined});$('wName').value='';$('wDesc').value='';toast('워크스페이스가 생성되었습니다','success');loadWs()}catch(e){toast(e.message,'error')}})}
function bindWsActions(){const owner=S.wrole==='owner',edit=owner||S.wrole==='editor';$('wMembers').querySelectorAll('[data-upd]').forEach(b=>b.onclick=async()=>{const id=+b.dataset.upd||0;if(!id)return;const r=document.querySelector(`[data-mr="${id}"]`)?.value||'viewer',s=document.querySelector(`[data-ms="${id}"]`)?.value||'accepted';try{await post(API.collab,{action:'member_update',workspace_id:S.wid,member_id:id,role:r,status:s});toast('멤버 정보가 업데이트되었습니다','success');openWs(S.wid,false)}catch(e){toast(e.message,'error')}});$('wMembers').querySelectorAll('[data-rm]').forEach(b=>b.onclick=async()=>{const id=+b.dataset.rm||0;if(!id||!confirm('멤버를 제거할까요?'))return;try{await post(API.collab,{action:'member_remove',workspace_id:S.wid,member_id:id});toast('멤버가 제거되었습니다','success');openWs(S.wid,false)}catch(e){toast(e.message,'error')}});$('wSongs').querySelectorAll('[data-unlink]').forEach(b=>b.onclick=async()=>{const id=+b.dataset.unlink||0;if(!id||!confirm('노래 연결을 해제할까요?'))return;try{await post(API.collab,{action:'song_remove',workspace_id:S.wid,song_id:id});toast('노래 연결이 해제되었습니다','success');openWs(S.wid,false)}catch(e){toast(e.message,'error')}});}
function renderWs(){const d=S.wd||{},w=d.workspace||{};S.wrole=String(d.role||'none');$('wDetail').classList.remove('hidden');$('wTitle').textContent=`워크스페이스: ${w.name||S.wid}`;const sm=d.summary||{};$('wSummary').textContent=`멤버 ${+sm.member_count||0} · 노래 ${+sm.song_count||0} · 댓글 ${+sm.comment_count||0}`;$('wRole').textContent=`권한: ${K(S.wrole)}`;const m=Array.isArray(d.members)?d.members:[],s=Array.isArray(d.songs)?d.songs:[],owner=S.wrole==='owner',edit=owner||S.wrole==='editor';$('wRename').classList.toggle('hidden',!edit);$('wDelete').classList.toggle('hidden',!owner);$('wMembers').innerHTML=m.length?m.map(x=>{const id=+x.id||0;return `<div class="border border-zinc-800 rounded p-1 bg-zinc-900/70"><p class="text-[11px]">${E(x.user_name||x.invite_email||`멤버#${id}`)}</p><div class="grid grid-cols-2 gap-1 my-1"><select data-mr="${id}" class="px-1 py-1 rounded bg-zinc-900 border border-zinc-700 text-[11px]" ${owner?'':'disabled'}><option value="viewer" ${x.role==='viewer'?'selected':''}>조회자</option><option value="editor" ${x.role==='editor'?'selected':''}>편집자</option></select><select data-ms="${id}" class="px-1 py-1 rounded bg-zinc-900 border border-zinc-700 text-[11px]" ${owner?'':'disabled'}><option value="pending" ${x.status==='pending'?'selected':''}>대기중</option><option value="accepted" ${x.status==='accepted'?'selected':''}>수락됨</option><option value="revoked" ${x.status==='revoked'?'selected':''}>해제됨</option></select></div><div class="flex gap-1"><button data-upd="${id}" class="text-[11px] px-2 py-1 rounded border border-emerald-400/35 text-emerald-100 ${owner?'':'opacity-40 cursor-not-allowed'}" ${owner?'':'disabled'}>수정</button><button data-rm="${id}" class="text-[11px] px-2 py-1 rounded border border-red-400/35 text-red-100 ${owner?'':'opacity-40 cursor-not-allowed'}" ${owner?'':'disabled'}>제거</button></div></div>`}).join(''):'<p class="text-xs text-zinc-500">멤버가 없습니다</p>';$('wSongs').innerHTML=s.length?s.map(x=>`<div class="border border-zinc-800 rounded p-1 bg-zinc-900/70 flex justify-between"><div><p class="text-[11px]">${E(x.title||`노래 #${x.song_id}`)}</p><p class="text-[10px] text-zinc-500">${E(K(x.permission||'comment'))}</p></div><button data-unlink="${+x.song_id||0}" class="text-[11px] px-2 py-1 rounded border border-red-400/35 text-red-100 ${edit?'':'opacity-40 cursor-not-allowed'}" ${edit?'':'disabled'}>연결 해제</button></div>`).join(''):'<p class="text-xs text-zinc-500">연결된 노래 없음</p>';linkedOpts();bindWsActions();if(Array.isArray(d.activity)){renderWsActivity(d.activity)}}
function renderWsActivity(logs){const arr=Array.isArray(logs)?logs:[];$('wActivity').innerHTML=arr.length?arr.map(x=>`<div class="border border-zinc-800 rounded p-1 bg-zinc-900/70"><p class="text-[11px] font-medium">${E((x.actor_name||x.actor_email||'시스템'))} · ${E(x.action_type||'-')}</p><p class="text-[10px] text-zinc-500">${E(x.created_at||'')}</p></div>`).join(''):'<p class="text-xs text-zinc-500">활동 로그가 없습니다</p>';}
async function loadWsActivity(){if(!S.wid)return;try{const d=await req(`${API.collab}?action=activity_list&workspace_id=${encodeURIComponent(String(S.wid))}&limit=40`);renderWsActivity(Array.isArray(d.logs)?d.logs:[])}catch(e){$('wActivity').innerHTML='<p class="text-xs text-zinc-500">활동 로그를 불러오지 못했습니다</p>';}}
async function renameWs(){if(!ensurePremiumAction())return;if(!S.wid)return;const cur=String(S.wd?.workspace?.name||'');const name=prompt('새 워크스페이스 이름',cur);if(!name||!name.trim())return;try{await post(API.collab,{action:'workspace_update',workspace_id:S.wid,name:name.trim()});toast('워크스페이스 이름이 수정되었습니다','success');await openWs(S.wid,false);await loadWs();}catch(e){toast(e.message,'error')}}
async function deleteWs(){if(!ensurePremiumAction())return;if(!S.wid)return;if(!confirm('워크스페이스를 삭제할까요? 연결된 데이터가 함께 삭제됩니다.'))return;try{await post(API.collab,{action:'workspace_delete',workspace_id:S.wid});toast('워크스페이스가 삭제되었습니다','success');S.wid=0;S.wd=null;$('wDetail').classList.add('hidden');$('wActivity').innerHTML='';await loadWs();}catch(e){toast(e.message,'error')}}
async function openWs(id,note=true){if(!id)return;try{const d=await req(`${API.collab}?action=workspace_detail&workspace_id=${encodeURIComponent(String(id))}`);S.wid=id;S.wd=d.data||null;renderWs();await Promise.all([loadComments(),loadShares(),loadWsActivity()]);if(note)toast('워크스페이스를 열었습니다','success')}catch(e){toast(e.message,'error')}}
async function inviteWs(){const e=$('wEmail').value.trim();if(!S.wid||!e){toast('워크스페이스와 이메일을 입력하세요','warn');return}await hold('wInvite',async()=>{try{await post(API.collab,{action:'member_invite',workspace_id:S.wid,invite_email:e,role:$('wInviteRole').value});$('wEmail').value='';toast('초대를 보냈습니다','success');openWs(S.wid,false)}catch(err){toast(err.message,'error')}})}
async function addWsSong(){const sid=+$('wSong').value||0;if(!S.wid||!sid){toast('워크스페이스와 노래를 선택하세요','warn');return}await hold('wSongAdd',async()=>{try{await post(API.collab,{action:'song_add',workspace_id:S.wid,song_id:sid,permission:$('wPerm').value});toast('노래가 연결되었습니다','success');openWs(S.wid,false)}catch(e){toast(e.message,'error')}})}
async function loadComments(){L('wComments');const sid=+$('wComSong').value||0;if(!S.wid||!sid){$('wComments').innerHTML='<p class="text-xs text-zinc-500">연결된 노래를 선택하세요</p>';return}try{const d=await req(`${API.collab}?action=comments_list&workspace_id=${encodeURIComponent(String(S.wid))}&song_id=${encodeURIComponent(String(sid))}`),r=Array.isArray(d.comments)?d.comments:[];$('wComments').innerHTML=r.length?r.map(x=>`<div class="border border-zinc-800 rounded p-1 bg-zinc-900/70"><div class="flex justify-between"><p class="text-[11px]">${E(x.user_name||x.user_email||'멤버')}</p><button data-cdel="${+x.id||0}" class="text-[11px] px-2 py-1 rounded border border-red-400/35 text-red-100">삭제</button></div><p class="text-[11px] text-zinc-300 mt-1">${E(x.comment_text||'')}</p></div>`).join(''):'<p class="text-xs text-zinc-500">댓글이 없습니다</p>';$('wComments').querySelectorAll('[data-cdel]').forEach(b=>b.onclick=async()=>{const id=+b.dataset.cdel||0;if(!id||!confirm('댓글을 삭제할까요?'))return;try{await post(API.collab,{action:'comment_delete',comment_id:id});toast('댓글이 삭제되었습니다','success');loadComments();loadWsActivity()}catch(e){toast(e.message,'error')}})}catch(e){$('wComments').innerHTML='<p class="text-xs text-red-300">실패</p>'}}
async function addComment(){const sid=+$('wComSong').value||0,t=$('wComText').value.trim();if(!S.wid||!sid||!t){toast('노래와 댓글을 입력하세요','warn');return}await hold('wComAdd',async()=>{try{await post(API.collab,{action:'comment_add',workspace_id:S.wid,song_id:sid,comment_text:t});$('wComText').value='';toast('댓글이 추가되었습니다','success');loadComments();loadWsActivity()}catch(e){toast(e.message,'error')}})}
async function loadShares(){L('wShares');try{const d=await req(`${API.collab}?action=share_list`),all=Array.isArray(d.shares)?d.shares:[],ids=new Set((Array.isArray(S.wd?.songs)?S.wd.songs:[]).map(x=>+x.song_id||0)),r=all.filter(x=>ids.has(+x.song_id||0));$('wShares').innerHTML=r.length?r.map(x=>{const id=+x.id||0,t=String(x.token||''),u=`${location.origin}/api/collab.php?action=share_resolve&token=${encodeURIComponent(t)}`,a=+x.is_active===1,title=x.song_title||`노래 #${+x.song_id||0}`;return `<div class="border border-zinc-800 rounded p-1 bg-zinc-900/70"><div class="flex justify-between"><p class="text-[11px] truncate">${E(title)} · ${E(K(x.permission||'view'))}</p><button data-srev="${id}" class="text-[11px] px-2 py-1 rounded border border-red-400/35 text-red-100 ${a?'':'opacity-40 cursor-not-allowed'}" ${a?'':'disabled'}>해제</button></div><a href="${u}" target="_blank" class="text-[11px] text-sky-300 underline break-all">${u}</a></div>`}).join(''):'<p class="text-xs text-zinc-500">공유 링크가 없습니다</p>';$('wShares').querySelectorAll('[data-srev]').forEach(b=>b.onclick=async()=>{const id=+b.dataset.srev||0;if(!id||!confirm('공유 링크를 해제할까요?'))return;try{await post(API.collab,{action:'share_revoke',share_id:id,workspace_id:S.wid||undefined});toast('공유 링크가 해제되었습니다','success');loadShares();loadWsActivity()}catch(e){toast(e.message,'error')}})}catch(e){$('wShares').innerHTML='<p class="text-xs text-red-300">실패</p>'}}
async function createShare(){if(!ensurePremiumAction())return;const sid=+$('wShareSong').value||0;if(!S.wid||!sid){toast('노래를 선택하세요','warn');return}await hold('wShareCreate',async()=>{try{await post(API.collab,{action:'share_create',workspace_id:S.wid,song_id:sid,permission:$('wSharePerm').value,expires_days:+$('wShareDays').value||30});toast('공유 링크가 생성되었습니다','success');loadShares();loadWsActivity()}catch(e){toast(e.message,'error')}})}
async function loadHooks(){L('hList');try{const d=await req(`${API.webhooks}?action=list`),r=Array.isArray(d.webhooks)?d.webhooks:[];$('hList').innerHTML=r.length?r.map(x=>`<div class="border border-zinc-800 rounded p-2 bg-zinc-950/70"><div class="flex justify-between gap-2"><div class="min-w-0"><p class="text-sm">${E(x.event_name||'*')}</p><p class="text-xs text-zinc-500 truncate">${E(x.endpoint_url||'')}</p></div><div class="flex items-center gap-1"><label class="text-[11px]"><input type="checkbox" data-hon="${+x.id||0}" ${+x.is_active===1?'checked':''}> 활성</label><button data-ht="${+x.id||0}" class="text-[11px] px-2 py-1 rounded border border-sky-400/35 text-sky-100">테스트</button><button data-hd="${+x.id||0}" class="text-[11px] px-2 py-1 rounded border border-red-400/35 text-red-100">삭제</button></div></div></div>`).join(''):'<p class="text-xs text-zinc-500">웹훅이 없습니다</p>';$('hList').querySelectorAll('[data-hon]').forEach(c=>c.onchange=()=>toggleHook(+c.dataset.hon||0,c.checked));$('hList').querySelectorAll('[data-ht]').forEach(b=>b.onclick=()=>testHook(+b.dataset.ht||0));$('hList').querySelectorAll('[data-hd]').forEach(b=>b.onclick=()=>delHook(+b.dataset.hd||0))}catch(e){if(isUpgradeRequiredError(e)){renderUpgradeBlocked('hList');return;}$('hList').innerHTML='<p class="text-xs text-zinc-500">이용 불가</p>';toast(e.message,'error')}}
async function createHook(){if(!ensurePremiumAction())return;const url=$('hUrl').value.trim();if(!url){toast('웹훅 URL을 입력하세요','warn');return}await hold('hCreate',async()=>{try{await post(API.webhooks,{action:'create',event_name:$('hEvent').value,endpoint_url:url,is_active:1});$('hUrl').value='';toast('웹훅이 생성되었습니다','success');await Promise.all([loadHooks(),loadHookLogs()])}catch(e){toast(e.message,'error')}})}
async function toggleHook(id,on){if(!id)return;try{await post(API.webhooks,{action:'update',id,is_active:on?1:0});toast('웹훅이 수정되었습니다','success')}catch(e){toast(e.message,'error');loadHooks()}}
async function testHook(id){if(!id)return;try{const d=await post(API.webhooks,{action:'test',id});toast(d.result?.is_success?'웹훅 테스트 성공':'웹훅 테스트 실패',d.result?.is_success?'success':'warn');loadHookLogs()}catch(e){toast(e.message,'error')}}
async function delHook(id){if(!id||!confirm('웹훅을 삭제할까요?'))return;try{await post(API.webhooks,{action:'delete',id});toast('웹훅이 삭제되었습니다','success');await Promise.all([loadHooks(),loadHookLogs()])}catch(e){toast(e.message,'error')}}
async function loadHookLogs(){L('hLogs');try{const d=await req(`${API.webhooks}?action=deliveries&limit=25`),r=Array.isArray(d.deliveries)?d.deliveries:[];$('hLogs').innerHTML=r.length?r.map(x=>`<div class="border rounded p-2 ${+x.is_success===1?'border-emerald-400/30 bg-emerald-500/5':'border-red-400/30 bg-red-500/5'}"><p class="text-xs font-semibold">${E(x.event_name||'')}</p><p class="text-[11px] text-zinc-400">${E(x.created_at||'')} · ${+x.status_code||0}</p></div>`).join(''):'<p class="text-xs text-zinc-500">전송 로그가 없습니다</p>'}catch(e){if(isUpgradeRequiredError(e)){renderUpgradeBlocked('hLogs');return;}$('hLogs').innerHTML='<p class="text-xs text-red-300">실패</p>'}}
function bind(){ $('pCreate').onclick=createPreset; $('pSuggest').onclick=suggestPreset; $('pReload').onclick=loadPresets; $('pkgCreate').onclick=createPackage; $('pkgReload').onclick=loadPackages; $('mCreate').onclick=createMeta; $('mReload').onclick=loadMeta; $('wCreate').onclick=createWs; $('wReload').onclick=loadWs; $('wRename').onclick=renameWs; $('wDelete').onclick=deleteWs; $('wActivityReload').onclick=loadWsActivity; $('wInvite').onclick=inviteWs; $('wSongAdd').onclick=addWsSong; $('wComAdd').onclick=addComment; $('wShareCreate').onclick=createShare; $('wComSong').onchange=loadComments; $('hCreate').onclick=createHook; $('hReload').onclick=loadHooks; $('hLogReload').onclick=loadHookLogs; }
window.omuPremiumTools={API,S,$,E,L,K,busy,toast,isUpgradeRequiredError,renderUpgradeBlocked,renderPremiumGuide,applyPremiumGate,ensurePremiumAction,canUsePremium,req,post,hold,loadSongs};
document.addEventListener('DOMContentLoaded',async()=>{busy(true);bind();applyPremiumGate();try{await loadStatus();await loadSongs();await Promise.all([loadPresets(),loadPackages(),loadMeta(),loadWs(),loadHooks(),loadHookLogs()]);}catch(e){toast(`초기화 실패: ${e.message}`,'error')}finally{busy(false)}});
</script>
<script src="/studio/js/premium_tools_youtube.js?v=20260220o1"></script>
<?php include_once __DIR__ . '/../public/includes/site_footer.php'; ?>
<?php include_once __DIR__ . '/../public/includes/player.php'; ?>
<?php include_once __DIR__ . '/includes/notification_ui.php'; ?>
</body></html>
