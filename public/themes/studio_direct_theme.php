<?php
$pageTitle = 'OMU Studio Direct';
$pageDescription = 'Direct access homepage theme for Studio creation.';

if (!function_exists('omu_studio_direct_h')) {
    function omu_studio_direct_h(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="relative pt-28 pb-16 px-4">
    <div class="max-w-7xl mx-auto">
        <div class="rounded-3xl border border-white/10 bg-white/5 backdrop-blur-xl overflow-hidden">
            <div class="grid lg:grid-cols-2 gap-0">
                <div class="p-8 md:p-10 lg:p-12">
                    <span class="inline-flex items-center px-3 py-1 rounded-full bg-cyan-400/15 border border-cyan-300/30 text-cyan-100 text-xs font-semibold tracking-wide">STUDIO DIRECT</span>
                    <h1 class="mt-5 text-3xl md:text-5xl font-extrabold leading-tight text-white">
                        Enter Studio From Main Page
                    </h1>
                    <p class="mt-4 text-sm md:text-base text-zinc-300 max-w-xl">
                        This theme focuses on immediate music creation flow. Start from Studio instantly and move to theme, genre, situation, emotion, or purpose workflows.
                    </p>

                    <div class="mt-7 flex flex-wrap gap-3">
                        <a href="/studio/" class="inline-flex items-center justify-center px-5 py-3 rounded-xl bg-gradient-to-r from-purple-600 to-pink-600 text-white text-sm font-semibold hover:opacity-90 transition">
                            Open Studio
                        </a>
                        <a href="/studio/music_creation.php" class="inline-flex items-center justify-center px-5 py-3 rounded-xl border border-white/20 bg-white/5 text-zinc-100 text-sm font-semibold hover:bg-white/10 transition">
                            Genre Creation
                        </a>
                    </div>

                    <div class="mt-7 text-xs text-zinc-400">
                        Guests can browse Studio pages, but song generation requires sign-up/login.
                    </div>
                </div>

                <div class="p-6 md:p-8 lg:p-10 border-t lg:border-t-0 lg:border-l border-white/10 bg-gradient-to-br from-cyan-500/10 via-transparent to-purple-500/10">
                    <div class="grid sm:grid-cols-2 gap-3">
                        <a href="/studio/" class="rounded-2xl border border-white/15 bg-black/20 p-4 hover:bg-black/30 transition">
                            <p class="text-sm font-semibold text-white">Theme</p>
                            <p class="mt-1 text-xs text-zinc-300">Start with curated theme cards.</p>
                        </a>
                        <a href="/studio/music_creation.php" class="rounded-2xl border border-white/15 bg-black/20 p-4 hover:bg-black/30 transition">
                            <p class="text-sm font-semibold text-white">Genre</p>
                            <p class="mt-1 text-xs text-zinc-300">Create by genre and style.</p>
                        </a>
                        <a href="/studio/situation_creation.php" class="rounded-2xl border border-white/15 bg-black/20 p-4 hover:bg-black/30 transition">
                            <p class="text-sm font-semibold text-white">Situation</p>
                            <p class="mt-1 text-xs text-zinc-300">Generate for moments and scenes.</p>
                        </a>
                        <a href="/studio/emotion_creation.php" class="rounded-2xl border border-white/15 bg-black/20 p-4 hover:bg-black/30 transition">
                            <p class="text-sm font-semibold text-white">Emotion</p>
                            <p class="mt-1 text-xs text-zinc-300">Match emotional direction.</p>
                        </a>
                        <a href="/studio/purpose_creation.php" class="rounded-2xl border border-white/15 bg-black/20 p-4 hover:bg-black/30 transition sm:col-span-2">
                            <p class="text-sm font-semibold text-white">Purpose</p>
                            <p class="mt-1 text-xs text-zinc-300">Build songs for use-cases like events, content, and campaigns.</p>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
