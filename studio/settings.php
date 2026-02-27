<?php
/**
 * OMU Studio - Settings Page
 * 사용자 설정 페이지
 */
session_start();

// Check login
if (!isset($_SESSION['user_id']) && !isset($_SESSION['admin_logged_in'])) {
    header('Location: /omu-admin/?page=login&redirect=' . urlencode('/studio/settings.php'));
    exit;
}

$userId = $_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'] ?? null;
$userName = $_SESSION['user_name'] ?? $_SESSION['admin_user_name'] ?? '사용자';
$userEmail = $_SESSION['user_email'] ?? $_SESSION['admin_user_email'] ?? $_SESSION['admin_email'] ?? '';

// Load environment
require_once __DIR__ . '/../load_env.php';
require_once __DIR__ . '/../public/includes/seo_meta.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/includes/studio_layout.php';

$message = '';
$messageType = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        $db = Database::getInstance()->getConnection();

        switch ($action) {
            case 'update_profile':
                $newName = trim($_POST['name'] ?? '');
                if ($newName !== '') {
                    $stmt = $db->prepare("UPDATE users SET name = ? WHERE id = ?");
                    $stmt->execute([$newName, $userId]);
                    $_SESSION['user_name'] = $newName;
                    $_SESSION['admin_user_name'] = $newName;
                    $userName = $newName;
                    $message = '프로필이 업데이트되었습니다.';
                    $messageType = 'success';
                }
                break;

            case 'change_password':
                $currentPassword = $_POST['current_password'] ?? '';
                $newPassword = $_POST['new_password'] ?? '';
                $confirmPassword = $_POST['confirm_password'] ?? '';

                if ($currentPassword === '' || $newPassword === '') {
                    $message = '모든 필드를 입력해주세요.';
                    $messageType = 'error';
                } elseif ($newPassword !== $confirmPassword) {
                    $message = '새 비밀번호가 일치하지 않습니다.';
                    $messageType = 'error';
                } elseif (strlen($newPassword) < 8) {
                    $message = '비밀번호는 8자 이상이어야 합니다.';
                    $messageType = 'error';
                } else {
                    // Verify current password
                    $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
                    $stmt->execute([$userId]);
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($user && password_verify($currentPassword, $user['password'])) {
                        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                        $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                        $stmt->execute([$hashedPassword, $userId]);
                        $message = '비밀번호가 변경되었습니다.';
                        $messageType = 'success';
                    } else {
                        $message = '현재 비밀번호가 올바르지 않습니다.';
                        $messageType = 'error';
                    }
                }
                break;

            case 'update_notifications':
                $emailNotifications = isset($_POST['email_notifications']) ? 1 : 0;
                $marketingEmails = isset($_POST['marketing_emails']) ? 1 : 0;

                $stmt = $db->prepare("UPDATE users SET email_notifications = ?, marketing_emails = ? WHERE id = ?");
                $stmt->execute([$emailNotifications, $marketingEmails, $userId]);

                $message = '알림 설정이 저장되었습니다.';
                $messageType = 'success';
                break;
        }
    } catch (Exception $e) {
        $message = '오류가 발생했습니다: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Get user settings and sidebar data
$userSettings = [
    'email_notifications' => 1,
    'marketing_emails' => 0
];
$user = [];
$sidebarSongs = [];
$userCredits = 0;

try {
    $db = Database::getInstance()->getConnection();
    if ($userId) {
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([(int) $userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    // Admin session fallback: if user id mapping is missing, resolve by email.
    if (empty($user) && !empty($userEmail)) {
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([(string) $userEmail]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        if (!empty($user['id'])) {
            $userId = (int) $user['id'];
            $_SESSION['admin_user_id'] = $userId;
        }
    }

    if ($user) {
        $userName = $user['name'] ?? $userName;
        $userEmail = $user['email'] ?? $userEmail;
        $userSettings['email_notifications'] = $user['email_notifications'] ?? 1;
        $userSettings['marketing_emails'] = $user['marketing_emails'] ?? 0;
        $userCredits = (int) ($user['credits'] ?? 0);
    }

    // Keep right panel behavior consistent with other studio pages
    $stmt = $db->query("
        SELECT s.*, u.name as user_name
        FROM user_songs s
        LEFT JOIN users u ON s.user_id = u.id
        WHERE s.is_public = 1
        ORDER BY s.created_at DESC
        LIMIT 8
    ");
    $sidebarSongs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Ignore
}
?>
<!DOCTYPE html>
<html lang="ko">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php echo omu_render_seo_meta(['title' => '설정 - OMU Studio']); ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="/images/omu-logo.png">
    <link rel="apple-touch-icon" href="/images/omu-logo.png">
    <style>
        * {
            font-family: 'Outfit', sans-serif;
        }

        body {
            background: #09090b;
            color: #fff;
        }

        .glass {
            background: rgba(24, 24, 27, 0.8);
            backdrop-filter: blur(20px);
        }

        .toggle-checkbox:checked+.toggle-label {
            background: #a855f7;
        }

        .toggle-checkbox:checked+.toggle-label .toggle-dot {
            transform: translateX(100%);
        }

        .sidebar-link.active {
            background-color: rgba(168, 85, 247, 0.1);
            color: #fff;
            border: 1px solid rgba(168, 85, 247, 0.2);
        }

        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #09090b;
        }

        ::-webkit-scrollbar-thumb {
            background: #27272a;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #3f3f46;
        }
    </style>
</head>

<body class="min-h-screen">

    <?php
    studio_render_desktop_sidebar([
        'active' => 'settings',
        'userName' => $userName,
        'profileImage' => $user['profile_image'] ?? '',
        'userCredits' => $userCredits,
        'isAdmin' => (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true),
        'showUser' => true,
        'logoutUrl' => '/api/auth/logout.php?redirect=/'
    ]);
    studio_render_mobile_shell([
        'active' => 'settings',
        'userName' => $userName,
        'profileImage' => $user['profile_image'] ?? '',
        'userCredits' => $userCredits,
        'isAdmin' => (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true),
        'showUser' => true,
        'logoutUrl' => '/api/auth/logout.php?redirect=/'
    ]);
    ?>

    <main class="lg:ml-64 min-h-screen pt-14 lg:pt-0">
        <div class="flex flex-col lg:flex-row min-h-screen">
            <div class="flex-1 p-4 lg:p-8 overflow-y-auto">

                <h1 class="text-2xl font-bold mb-8">설정</h1>

                <?php if ($message): ?>
                    <div
                        class="mb-6 p-4 rounded-xl <?php echo $messageType === 'success' ? 'bg-green-500/10 border border-green-500/30 text-green-400' : 'bg-red-500/10 border border-red-500/30 text-red-400'; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="glass rounded-2xl border border-zinc-800/50 p-6 mb-6">
                    <h2 class="text-lg font-semibold mb-5 flex items-center gap-2">
                        <svg class="w-5 h-5 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        프로필 정보
                    </h2>

                    <form method="POST" class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                        <input type="hidden" name="action" value="update_profile">

                        <div>
                            <label class="block text-sm text-zinc-400 mb-2">이름</label>
                            <input type="text" name="name" value="<?php echo htmlspecialchars($userName); ?>"
                                class="w-full px-4 py-3 rounded-xl bg-zinc-900 border border-zinc-700 text-white focus:border-purple-500 focus:outline-none transition">
                        </div>

                        <div>
                            <label class="block text-sm text-zinc-400 mb-2">이메일</label>
                            <input type="email" value="<?php echo htmlspecialchars($userEmail); ?>" disabled
                                class="w-full px-4 py-3 rounded-xl bg-zinc-800 border border-zinc-700 text-zinc-400 cursor-not-allowed">
                            <p class="text-xs text-zinc-500 mt-1">이메일은 변경할 수 없습니다.</p>
                        </div>

                        <div class="flex items-center gap-4 p-3 rounded-xl bg-zinc-800/30 border border-zinc-800">
                            <div
                                class="w-14 h-14 rounded-full bg-gradient-to-br from-purple-500 to-pink-500 flex items-center justify-center text-xl font-bold shadow-lg shadow-purple-500/20 overflow-hidden flex-shrink-0">
                                <?php if (!empty($user['profile_image'])): ?>
                                    <img src="<?php echo htmlspecialchars($user['profile_image']); ?>" alt="Profile"
                                        class="w-full h-full object-cover">
                                <?php else: ?>
                                    <?php echo mb_substr($userName, 0, 1); ?>
                                <?php endif; ?>
                            </div>
                            <div>
                                <p class="font-medium text-white mb-1">프로필 사진</p>
                                <p class="text-xs text-zinc-500">소셜 로그인(Google/Kakao) 계정은 프로필 사진이 자동으로 연동됩니다.</p>
                            </div>
                        </div>

                        <div class="md:col-span-2 xl:col-span-3 flex justify-end">
                            <button type="submit"
                                class="px-6 py-2.5 rounded-xl bg-purple-600 hover:bg-purple-500 font-medium transition">
                                저장
                            </button>
                        </div>
                    </form>
                </div>

                <div class="glass rounded-2xl border border-zinc-800/50 p-6 mb-6">
                    <h2 class="text-lg font-semibold mb-5 flex items-center gap-2">
                        <svg class="w-5 h-5 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        비밀번호 변경
                    </h2>

                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="change_password">

                        <div>
                            <label class="block text-sm text-zinc-400 mb-2">현재 비밀번호</label>
                            <input type="password" name="current_password"
                                class="w-full px-4 py-3 rounded-xl bg-zinc-900 border border-zinc-700 text-white focus:border-purple-500 focus:outline-none transition"
                                placeholder="현재 비밀번호 입력">
                        </div>

                        <div>
                            <label class="block text-sm text-zinc-400 mb-2">새 비밀번호</label>
                            <input type="password" name="new_password"
                                class="w-full px-4 py-3 rounded-xl bg-zinc-900 border border-zinc-700 text-white focus:border-purple-500 focus:outline-none transition"
                                placeholder="새 비밀번호 입력 (8자 이상)">
                        </div>

                        <div>
                            <label class="block text-sm text-zinc-400 mb-2">새 비밀번호 확인</label>
                            <input type="password" name="confirm_password"
                                class="w-full px-4 py-3 rounded-xl bg-zinc-900 border border-zinc-700 text-white focus:border-purple-500 focus:outline-none transition"
                                placeholder="새 비밀번호 확인">
                        </div>

                        <button type="submit"
                            class="px-6 py-2.5 rounded-xl bg-zinc-800 hover:bg-zinc-700 font-medium transition">
                            비밀번호 변경
                        </button>
                    </form>
                </div>

                <div class="glass rounded-2xl border border-zinc-800/50 p-6 mb-6">
                    <h2 class="text-lg font-semibold mb-5 flex items-center gap-2">
                        <svg class="w-5 h-5 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        알림 설정
                    </h2>

                    <form method="POST" class="space-y-5">
                        <input type="hidden" name="action" value="update_notifications">

                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-medium">노래 생성 완료 알림</p>
                                <p class="text-sm text-zinc-500">노래 생성이 완료되면 이메일로 알려드립니다</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="email_notifications" class="toggle-checkbox sr-only" <?php echo $userSettings['email_notifications'] ? 'checked' : ''; ?>>
                                <div class="toggle-label w-11 h-6 bg-zinc-700 rounded-full transition-colors">
                                    <div
                                        class="toggle-dot absolute left-0.5 top-0.5 w-5 h-5 bg-white rounded-full transition-transform">
                                    </div>
                                </div>
                            </label>
                        </div>

                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-medium">마케팅 정보 수신</p>
                                <p class="text-sm text-zinc-500">새로운 기능 및 이벤트 소식을 이메일로 받아보세요</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="marketing_emails" class="toggle-checkbox sr-only" <?php echo $userSettings['marketing_emails'] ? 'checked' : ''; ?>>
                                <div class="toggle-label w-11 h-6 bg-zinc-700 rounded-full transition-colors">
                                    <div
                                        class="toggle-dot absolute left-0.5 top-0.5 w-5 h-5 bg-white rounded-full transition-transform">
                                    </div>
                                </div>
                            </label>
                        </div>

                        <button type="submit"
                            class="px-6 py-2.5 rounded-xl bg-zinc-800 hover:bg-zinc-700 font-medium transition">
                            알림 설정 저장
                        </button>
                    </form>
                </div>

                <div class="glass rounded-2xl border border-zinc-800/50 p-6 mb-6">
                    <h2 class="text-lg font-semibold mb-5 flex items-center gap-2">
                        <svg class="w-5 h-5 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                        </svg>
                        요금제 관리
                    </h2>

                    <a href="/studio/pricing.php"
                        class="flex items-center justify-between p-4 rounded-xl bg-zinc-800/50 hover:bg-zinc-800 transition">
                        <div>
                            <p class="font-medium">요금제 업그레이드</p>
                            <p class="text-sm text-zinc-500">요금제 관리 및 업그레이드</p>
                        </div>
                        <svg class="w-5 h-5 text-zinc-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </a>
                </div>

                <div class="glass rounded-2xl border border-red-500/20 p-6">
                    <h2 class="text-lg font-semibold mb-5 flex items-center gap-2 text-red-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        계정 탈퇴
                    </h2>

                    <div class="flex items-center justify-between p-4 rounded-xl bg-red-500/5 border border-red-500/10">
                        <div>
                            <p class="font-medium text-red-400">계정 삭제</p>
                            <p class="text-sm text-zinc-500">모든 데이터가 영구적으로 삭제됩니다.</p>
                        </div>
                        <button onclick="alert('계정 삭제를 원하시면 고객센터로 문의해주세요.')"
                            class="px-4 py-2 rounded-xl border border-red-500/30 text-red-400 text-sm hover:bg-red-500/10 transition">
                            계정 삭제
                        </button>
                    </div>
                </div>
            </div>

            <?php
            studio_render_right_panel([
                'songs' => $sidebarSongs,
                'userCredits' => $userCredits,
                'panelClass' => 'w-full lg:w-80 border-l border-zinc-800/50 bg-zinc-950/50 hidden xl:block',
                'recentContainerId' => 'recentSongs'
            ]);
            ?>
        </div>

        <script>
            function playSong(song) {
                if (typeof globalPlayer !== 'undefined') {
                    globalPlayer.play(song);
                } else {
                    console.error('Global player not loaded');
                }
            }
        </script>

        <?php include_once __DIR__ . '/../public/includes/site_footer.php'; ?>

        <?php include_once __DIR__ . '/../public/includes/player.php'; ?>

</body>

</html>
