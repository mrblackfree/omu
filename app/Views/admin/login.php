<?php
define('OMU_ADMIN_ALLOW_GUEST', true);
require_once __DIR__ . '/_guard.php';
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OMU Admin Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="/api/text-repair-global.php"></script>
    <link href="https://fonts.googleapis.com/css2?family=Pretendard:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="/images/omu-logo.png">
    <link rel="apple-touch-icon" href="/images/omu-logo.png">
    <style>body { font-family: 'Pretendard', sans-serif; }</style>
</head>
<body class="bg-gray-100 min-h-screen flex flex-col">
    <div class="flex-1 flex items-center justify-center px-4 py-10">
        <div class="bg-white p-10 rounded-2xl shadow-xl w-full max-w-md border border-gray-100">
            <div class="text-center mb-8">
                <h1 class="text-3xl font-bold text-gray-900 mb-2">OMU Admin</h1>
                <p class="text-gray-500 text-sm">Sign in with your administrator account.</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="bg-red-50 text-red-600 px-4 py-3 rounded-lg text-sm mb-6 text-center">
                    <?php echo htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <form action="/omu-admin/?page=authenticate" method="POST" class="space-y-5">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                    <input
                        type="email"
                        name="email"
                        required
                        class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none transition"
                        placeholder="info@omu.co.kr"
                    >
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                    <input
                        type="password"
                        name="password"
                        required
                        class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none transition"
                        placeholder="Enter your password"
                    >
                </div>

                <button type="submit" class="w-full bg-gray-900 text-white py-3.5 rounded-lg font-bold hover:bg-gray-800 transition transform active:scale-95">
                    Log in
                </button>
            </form>
        </div>
    </div>

    <?php
    $siteFooterOptions = ['theme' => 'light'];
    include_once __DIR__ . '/../../../public/includes/site_footer.php';
    ?>
</body>
</html>
