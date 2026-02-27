window.__OMU_CREATION_SCRIPT_LOADED__ = true;
// Category data
let categoryData = [];
let selectedCategoryItem = null; // Store the selected item object
const BRAND_TOP_ID = 533;
const BGM_TOP_ID = 534;
const ANIMATION_OST_TOP_ID = 577;
const CATEGORY_KIND = String(window.__CREATION_CATEGORY_KIND || 'theme').toLowerCase();
const SUPPORTED_CATEGORY_KINDS = ['theme', 'genre', 'situation', 'emotion', 'purpose'];
const ACTIVE_CATEGORY_KIND = SUPPORTED_CATEGORY_KINDS.includes(CATEGORY_KIND) ? CATEGORY_KIND : 'theme';
const FIXED_TOP_CATEGORY_MAP = {
    kid: 1,
    love: 2,
    family: 3,
    friend: 4,
    healing: 5,
    anniversary: 6,
    brand: BRAND_TOP_ID,
    bgm: BGM_TOP_ID,
    animation: ANIMATION_OST_TOP_ID
};
const EXCLUDED_TOP_CATEGORY_IDS = [];
const FIXED_TOP_CATEGORY_ORDER = ['kid', 'love', 'family', 'friend', 'healing', 'anniversary', 'brand', 'bgm', 'animation'];
let activeTopCategoryId = ACTIVE_CATEGORY_KIND === 'theme' ? FIXED_TOP_CATEGORY_MAP.kid : 0;
let categorySearchTerm = '';
const inlineMiddleCategorySelection = {};
const inlineCategoryThumbCache = {};
const LEGACY_ITEM_THUMB_ID_BY_SLUG = {
    'anniversary-couple-love': 24101,
    'anniversary-couple-wedding': 24102,
    'anniversary-family-parents': 24201,
    'anniversary-family-event': 24202,
    'kid-animation-baby-shark': 36101,
    'kid-animation-nursery-rhyme': 36102,
    'kid-animation-alphabet-chant': 36307,
    'kid-animation-clap-dance': 36309,
    'kid-animation-animal-adventure': 36310,
    'kid-animation-super-pet-rescue': 36312,
    'kid-animation-jungle-safari': 36313,
    'kid-animation-farm-parade': 36315,
    'kid-animation-disney-wish': 36201,
    'kid-animation-princess-ballad': 36202,
    'kid-animation-rainbow-unicorn': 36316,
    'kid-animation-forest-fairy': 36319,
    'kid-animation-mermaid-fantasy': 36320,
    'kid-animation-hero-team': 36301,
    'kid-animation-space-rocket': 36302,
    'kid-animation-dino-power': 36322,
    'kid-animation-pirate-treasure': 36323,
    'kid-animation-robot-transform': 36325,
    'kid-animation-circus-jump': 36326,
    'kid-animation-magic-school': 36303,
    'kid-animation-cooking-party': 36306,
    'kid-animation-school-friendship': 36329,
    'kid-animation-campfire-starlight': 36330,
    'kid-animation-goodnight-lullaby': 36332,
    'kid-animation-moonlight-dream': 36333,
    'kid-animation-cloud-sheep': 36335
};
const LEGACY_SUB_THUMB_ID_BY_SLUG = {
    'anniversary-couple': 24100,
    'anniversary-family': 24200,
    'theme-animation-singalong': 36100,
    'theme-animation-fantasy-musical': 36200,
    'theme-animation-hero-adventure': 36300,
    'theme-animation-animal-friends': 36311,
    'theme-animation-daily-learning': 36314,
    'theme-animation-bedtime': 36318
};
const defaultSelectedCategoryView = {
    name: '',
    icon: String.fromCodePoint(0x1F3B5),
    desc: ''
};
const initialCategoryQuery = new URLSearchParams(window.location.search).get('q');
if (initialCategoryQuery) {
    categorySearchTerm = initialCategoryQuery.trim();
}

function createFallbackTopCategories() {
    return {
        kid: {
            id: FIXED_TOP_CATEGORY_MAP.kid,
            name: '아이',
            icon: '??',
            slug: 'kid',
            subcategories: [{
                id: 1001,
                name: '성장/응원',
                icon: '??',
                slug: 'kid-growth',
                parent_id: FIXED_TOP_CATEGORY_MAP.kid,
                items: [{
                    id: 1101,
                    name: '아이 응원송',
                    icon: '?',
                    slug: 'kid-cheer',
                    description: '아이의 하루를 응원하는 밝은 노래',
                    prompt_template: 'Create a cheerful Korean song for "{{name}}" to encourage a child with warm and hopeful lyrics.'
                }]
            }]
        },
        love: {
            id: FIXED_TOP_CATEGORY_MAP.love,
            name: '사랑',
            icon: '??',
            slug: 'love',
            subcategories: [{
                id: 2001,
                name: '연인/로맨스',
                icon: '??',
                slug: 'love-romance',
                parent_id: FIXED_TOP_CATEGORY_MAP.love,
                items: [{
                    id: 2101,
                    name: '고백송',
                    icon: '??',
                    slug: 'love-confession',
                    description: '진심을 담아 고백하는 감성 노래',
                    prompt_template: 'Create a romantic Korean confession song for "{{name}}" with heartfelt and warm expressions.'
                }]
            }]
        },
        family: {
            id: FIXED_TOP_CATEGORY_MAP.family,
            name: '가족',
            icon: '???????????',
            slug: 'family',
            subcategories: [{
                id: 3001,
                name: '부모/형제자매',
                icon: '??',
                slug: 'family-home',
                parent_id: FIXED_TOP_CATEGORY_MAP.family,
                items: [{
                    id: 3101,
                    name: '가족 감사송',
                    icon: '??',
                    slug: 'family-thanks',
                    description: '가족에게 고마움을 전하는 노래',
                    prompt_template: 'Create a warm Korean family appreciation song for "{{name}}" with sincere gratitude.'
                }]
            }]
        },
        friend: {
            id: FIXED_TOP_CATEGORY_MAP.friend,
            name: '친구',
            icon: '????????',
            slug: 'friend',
            subcategories: [{
                id: 4001,
                name: '우정/추억',
                icon: '??',
                slug: 'friend-memory',
                parent_id: FIXED_TOP_CATEGORY_MAP.friend,
                items: [{
                    id: 4101,
                    name: '우정송',
                    icon: '??',
                    slug: 'friendship',
                    description: '오랜 우정을 기념하는 노래',
                    prompt_template: 'Create a bright Korean friendship song for "{{name}}" celebrating memories and trust.'
                }]
            }]
        },
        healing: {
            id: FIXED_TOP_CATEGORY_MAP.healing,
            name: '힐링',
            icon: '??',
            slug: 'healing',
            subcategories: [
                {
                    id: 5001,
                    name: '위로/휴식',
                    icon: '??',
                    slug: 'healing-rest',
                    parent_id: FIXED_TOP_CATEGORY_MAP.healing,
                    items: [{
                        id: 5101,
                        name: '위로송',
                        icon: '???',
                        slug: 'healing-comfort',
                        description: '마음을 편안하게 해주는 위로의 노래',
                        prompt_template: 'Create a gentle Korean healing song for "{{name}}" with comforting and calm lyrics.'
                    }]
                }
            ]
        },
        anniversary: {
            id: FIXED_TOP_CATEGORY_MAP.anniversary,
            name: '기념일',
            icon: '??',
            slug: 'anniversary',
            subcategories: [
                {
                    id: 6001,
                    name: '연인 기념일',
                    icon: '??',
                    slug: 'anniversary-couple',
                    parent_id: FIXED_TOP_CATEGORY_MAP.anniversary,
                    items: [
                        {
                            id: 6101,
                            name: '연애 기념일',
                            icon: '??',
                            slug: 'anniversary-couple-love',
                            description: '연인과 첫 기념일을 위한 노래',
                            prompt_template: 'Create a romantic Korean song for "{{name}}" celebrating your relationship anniversary on {{date}}. Keep it warm and heartfelt.'
                        },
                        {
                            id: 6102,
                            name: '결혼 기념일',
                            icon: '??',
                            slug: 'anniversary-couple-wedding',
                            description: '결혼기념일을 위한 감동 노래',
                            prompt_template: 'Create an emotional Korean song for "{{name}}" celebrating wedding anniversary on {{date}}. Include gratitude and enduring love.'
                        }
                    ]
                },
                {
                    id: 6002,
                    name: '가족 기념일',
                    icon: '???????????',
                    slug: 'anniversary-family',
                    parent_id: FIXED_TOP_CATEGORY_MAP.anniversary,
                    items: [
                        {
                            id: 6201,
                            name: '부모님 기념일',
                            icon: '??',
                            slug: 'anniversary-family-parents',
                            description: '부모님께 감사와 사랑을 전하는 노래',
                            prompt_template: 'Create a warm Korean song for "{{name}}" to celebrate parents anniversary on {{date}}. Keep it respectful and sincere.'
                        },
                        {
                            id: 6202,
                            name: '가족 이벤트 기념',
                            icon: '??',
                            slug: 'anniversary-family-event',
                            description: '가족의 행복한 추억을 위한 노래',
                            prompt_template: 'Create a cheerful Korean family celebration song for "{{name}}" about a special family day on {{date}}. Make it bright and affectionate.'
                        }
                    ]
                }
            ]
        },
        brand: {
            id: FIXED_TOP_CATEGORY_MAP.brand,
            name: '브랜드송',
            icon: '??',
            slug: 'brand',
            subcategories: [
                {
                    id: 535,
                    name: 'CM송 (광고음악)',
                    icon: '??',
                    slug: 'cm-song',
                    parent_id: FIXED_TOP_CATEGORY_MAP.brand,
                    items: [
                        { id: 536, name: '밝고 경쾌한', icon: '??', slug: 'cm-bright', description: '', category_mode: 'brand', prompt_template: 'A bright, catchy, and energetic commercial song for {{name}} brand. Upbeat pop style, memorable melody, major key. Lyrics should highlight {{name}} positively.' },
                        { id: 537, name: '감성적이고 감동적인', icon: '??', slug: 'cm-emotional', description: '', category_mode: 'brand', prompt_template: 'A warm, emotional, and touching commercial song for {{name}}. Acoustic guitar or piano based, soft vocals, sincere tone. Focus on trust and connection.' },
                        { id: 538, name: '현대적이고 트렌디한', icon: '??', slug: 'cm-trendy', description: '', category_mode: 'brand', prompt_template: 'A modern, trendy, and stylish commercial track for {{name}}. K-pop or synth-pop style, cool beat, sophisticated vibe. Suitable for fashion or tech brands.' }
                    ]
                },
                {
                    id: 555,
                    name: '선거/캠페인',
                    icon: '???',
                    slug: '선거캠페인',
                    parent_id: FIXED_TOP_CATEGORY_MAP.brand,
                    items: [
                        { id: 556, name: '희망찬 미래', icon: '??', slug: '희망찬-미래', description: '', category_mode: 'brand', prompt_template: 'uplifting, hopeful, orchestral, grand, inspiring, male vocals, anthem style, powerful vivid lyrics about brighter future' },
                        { id: 557, name: '승리의 에너지', icon: '??', slug: '승리의-에너지', description: '', category_mode: 'brand', prompt_template: 'energetic, pop rock, bright, catchy, motivational, rhythmic, crowd cheering backing vocals, victory theme' }
                    ]
                },
                {
                    id: 558,
                    name: '제품/서비스 홍보',
                    icon: '???',
                    slug: '제품서비스-홍보',
                    parent_id: FIXED_TOP_CATEGORY_MAP.brand,
                    items: [
                        { id: 559, name: '테크/미래지향', icon: '??', slug: '테크미래지향', description: '', category_mode: 'brand', prompt_template: 'futuristic, synthesizer, electronic, clean, minimal, innovative feeling, tech commercial bgm' },
                        { id: 560, name: '럭셔리/프리미엄', icon: '??', slug: '럭셔리프리미엄', description: '', category_mode: 'brand', prompt_template: 'elegant, classical strings, piano, slow tempo, high-end, sophisticated, luxury brand music' },
                        { id: 561, name: '신나는 세일', icon: '??', slug: '신나는-세일', description: '', category_mode: 'brand', prompt_template: 'fast tempo, exciting, discount event, shopping mall, upbeat pop, attention grabbing' }
                    ]
                },
                {
                    id: 539,
                    name: '로고송 (징글)',
                    icon: '??',
                    slug: 'logo-song',
                    parent_id: FIXED_TOP_CATEGORY_MAP.brand,
                    items: [
                        { id: 540, name: '짧고 강렬한', icon: '??', slug: 'logo-punchy', description: '', category_mode: 'brand', prompt_template: 'A very short, punchy, and memorable logo sound for {{name}}. High energy, distinct melody, lasting only a few seconds. instant brand recognition.' },
                        { id: 541, name: '부드러운 하모니', icon: '??', slug: 'logo-soft', description: '', category_mode: 'brand', prompt_template: 'A soft, harmonious logo jingle for {{name}}. Gentle vocal harmonies, pleasant chord resolution. Welcoming and friendly vibe.' }
                    ]
                },
                {
                    id: 542,
                    name: '사가 (기업가)',
                    icon: '??',
                    slug: 'company-anthem',
                    parent_id: FIXED_TOP_CATEGORY_MAP.brand,
                    items: [
                        { id: 543, name: '웅장하고 영감을 주는', icon: '??', slug: 'anthem-grand', description: '', category_mode: 'brand', prompt_template: 'A grand, inspiring orchestral or rock anthem for {{name}} company. Powerful drums, soaring strings/guitars. Lyrics about vision, future, and unity.' },
                        { id: 544, name: '친근하고 협동적인', icon: '??', slug: 'anthem-friendly', description: '', category_mode: 'brand', prompt_template: 'A friendly, mid-tempo pop song about teamwork and collaboration for {{name}}. cheerful whistle or acoustic guitar. Lyrics about working together and happiness.' }
                    ]
                }
            ]
        },
        bgm: {
            id: FIXED_TOP_CATEGORY_MAP.bgm,
            name: '배경음악',
            icon: '??',
            slug: 'bgm',
            subcategories: [
                {
                    id: 545,
                    name: '브이로그 / 유튜브',
                    icon: '??',
                    slug: 'bgm-vlog',
                    parent_id: FIXED_TOP_CATEGORY_MAP.bgm,
                    items: [
                        { id: 546, name: '일상 (Lo-fi)', icon: '??', slug: 'vlog-lofi', description: '', category_mode: 'bgm', prompt_template: 'Relaxing Lo-fi Hip Hop beat for a daily vlog. Chill drums, jazzy piano samples, vinyl crackle. No lyrics, just smooth vibes for {{name}} video.' },
                        { id: 547, name: '여행 (트로피컬)', icon: '??', slug: 'vlog-travel', description: '', category_mode: 'bgm', prompt_template: 'Upbeat Tropical House BGM for travel vlog. Steel drums, plucked synth, bright percussion. Energetic and sunny atmosphere for {{name}} video.' },
                        { id: 548, name: '카페 (재즈)', icon: '??', slug: 'vlog-jazz', description: '', category_mode: 'bgm', prompt_template: 'Soft background Jazz Piano trio for cafe vlog. Light brushes on drums, walking bass, elegant piano improvisation. Sophisticated atmosphere.' }
                    ]
                },
                {
                    id: 562,
                    name: '게임',
                    icon: '??',
                    slug: '게임',
                    parent_id: FIXED_TOP_CATEGORY_MAP.bgm,
                    items: [
                        { id: 563, name: '8비트 레트로', icon: '??', slug: '8비트-레트로', description: '', category_mode: 'bgm', prompt_template: '8-bit chiptune, retro game, nintendo style, upbeat, pixel art music, nostalgic' },
                        { id: 564, name: '판타지 모험', icon: '??', slug: '판타지-모험', description: '', category_mode: 'bgm', prompt_template: 'orchestral, fantasy world, adventure, epic, flute, strings, rpg music, wide soundstage' },
                        { id: 565, name: '박진감 넘치는 전투', icon: '??', slug: '박진감-넘치는-전투', description: '', category_mode: 'bgm', prompt_template: 'intense, fast tempo, heavy percussion, dramatic, boss fight, action game music, tension' },
                        { id: 566, name: '공포/미스터리', icon: '??', slug: '공포미스터리', description: '', category_mode: 'bgm', prompt_template: 'eerie, ambient, dark, suspenseful, dissonance, horror game atmosphere, creepy' },
                        { id: 567, name: '사이버펑크 액션', icon: '??', slug: '사이버펑크-액션', description: '', category_mode: 'bgm', prompt_template: 'cyberpunk, synthwave, industrial, dark techno, neon city vibe, futuristic action' }
                    ]
                },
                {
                    id: 568,
                    name: '방송/스트리밍',
                    icon: '??',
                    slug: '방송스트리밍',
                    parent_id: FIXED_TOP_CATEGORY_MAP.bgm,
                    items: [
                        { id: 569, name: '토크쇼 오프닝', icon: '??', slug: '토크쇼-오프닝', description: '', category_mode: 'bgm', prompt_template: 'funky, jazz, upbeat, saxophone, bass guitar, show opener, late night show style, groove' },
                        { id: 570, name: '뉴스/정보', icon: '??', slug: '뉴스정보', description: '', category_mode: 'bgm', prompt_template: 'urgent, electronic, breaking news, synth pulse, professional, short, information delivery' },
                        { id: 571, name: '코믹/예능 상황', icon: '??', slug: '코믹예능-상황', description: '', category_mode: 'bgm', prompt_template: 'pizzicato strings, goofy, tuba, lighthearted, funny moments, background music for comedy' },
                        { id: 572, name: '감동적인 인터뷰', icon: '??', slug: '감동적인-인터뷰', description: '', category_mode: 'bgm', prompt_template: 'emotional piano, slow strings, touching, tears, human documentary style, sentimental' }
                    ]
                },
                {
                    id: 573,
                    name: '행사/파티',
                    icon: '??',
                    slug: '행사파티',
                    parent_id: FIXED_TOP_CATEGORY_MAP.bgm,
                    items: [
                        { id: 574, name: 'EDM 페스티벌', icon: '??', slug: 'edm-페스티벌', description: '', category_mode: 'bgm', prompt_template: 'edm, big room house, club, party, bass drop, energetic, crowd pleasing, dance' },
                        { id: 575, name: '라운지 바', icon: '??', slug: '라운지-바', description: '', category_mode: 'bgm', prompt_template: 'chillout, downtempo, lo-fi, deep house, atmospheric, background music, cocktail bar' },
                        { id: 576, name: '패션쇼 런웨이', icon: '??', slug: '패션쇼-런웨이', description: '', category_mode: 'bgm', prompt_template: 'minimal techno, rhythmic, stylish, model walk, fashion week, beat focused, cool' }
                    ]
                },
                {
                    id: 549,
                    name: '매장 / 쇼룸',
                    icon: '??',
                    slug: 'bgm-store',
                    parent_id: FIXED_TOP_CATEGORY_MAP.bgm,
                    items: [
                        { id: 550, name: '럭셔리 (라운지)', icon: '??', slug: 'store-luxury', description: '', category_mode: 'bgm', prompt_template: 'Elegant Lounge music for a luxury store. Soft electronic beats, ambient pads, minimal melody. High-end and exclusive feel for {{name}} space.' },
                        { id: 551, name: '팝 (업비트)', icon: '??', slug: 'store-pop', description: '', category_mode: 'bgm', prompt_template: 'Top 40 style instrumental Pop for a retail store. Catchy rhythm, bright synths, energetic but not distracting. Good for shopping atmosphere.' }
                    ]
                },
                {
                    id: 552,
                    name: '명상 / 수면',
                    icon: '??',
                    slug: 'bgm-healing',
                    parent_id: FIXED_TOP_CATEGORY_MAP.bgm,
                    items: [
                        { id: 553, name: '자연의 소리', icon: '??', slug: 'healing-nature', description: '', category_mode: 'bgm', prompt_template: 'Ambient music with nature sounds (rain, birds, flowing water). Very slow tempo, soft pads, deep relaxation for {{name}} session.' },
                        { id: 554, name: '깊은 수면 (델타파)', icon: '??', slug: 'healing-sleep', description: '', category_mode: 'bgm', prompt_template: 'Deep ambient drone music for sleep. Low frequencies, slow evolution, no sudden sounds. Peaceful and dreamy for {{name}}.' }
                    ]
                }
            ]
        },
        animation: {
            id: FIXED_TOP_CATEGORY_MAP.animation,
            name: '애니메이션 OST',
            icon: '🎬',
            slug: 'theme-animation-ost',
            subcategories: [
                {
                    id: 5771,
                    name: '싱어롱·동요',
                    icon: '🎤',
                    slug: 'theme-animation-singalong',
                    parent_id: FIXED_TOP_CATEGORY_MAP.animation,
                    items: [
                        { id: 57711, name: '아기상어 스타일 바다송', icon: '🦈', slug: 'kid-animation-baby-shark', description: '반복 훅과 율동 포인트 중심', prompt_template: 'Create a Korean kids animation OST for "{{name}}" inspired by energetic ocean sing-alongs. Use repetitive hooks, simple call-and-response lines, dance-friendly rhythm, and bright playful lyrics that children can quickly memorize.' },
                        { id: 57712, name: '전래/동요 스타일 친구송', icon: '🎵', slug: 'kid-animation-nursery-rhyme', description: '친구·놀이 중심의 동요형', prompt_template: 'Compose a cheerful Korean nursery-rhyme style animation song for "{{name}}" with clear melody, easy word choices, and playful story about friendship and everyday adventures. Keep arrangement light, warm, and child-safe.' }
                    ]
                },
                {
                    id: 5772,
                    name: '프린세스·판타지 뮤지컬',
                    icon: '👑',
                    slug: 'theme-animation-fantasy-musical',
                    parent_id: FIXED_TOP_CATEGORY_MAP.animation,
                    items: [
                        { id: 57721, name: '디즈니 감성 위시송', icon: '✨', slug: 'kid-animation-disney-wish', description: '꿈과 소망 서사형 뮤지컬', prompt_template: 'Create a cinematic family-friendly fantasy OST for "{{name}}" with magical intro, emotional verse, and soaring chorus about dreams and courage. Use orchestral colors and lyrical storytelling suitable for an animated musical scene.' },
                        { id: 57722, name: '프린세스 판타지 발라드', icon: '👑', slug: 'kid-animation-princess-ballad', description: '우아한 판타지 감성', prompt_template: 'Generate an elegant princess-style animation ballad for "{{name}}" with piano, strings, and gentle harp textures. Build from soft uncertainty to confident hope, maintaining a polished, family-friendly musical tone.' }
                    ]
                },
                {
                    id: 5773,
                    name: '모험·액션 히어로',
                    icon: '🦸',
                    slug: 'theme-animation-hero-adventure',
                    parent_id: FIXED_TOP_CATEGORY_MAP.animation,
                    items: [
                        { id: 57731, name: '히어로 팀워크 승리송', icon: '🦸', slug: 'kid-animation-hero-team', description: '협동과 용기 중심', prompt_template: 'Create an uplifting kids hero animation OST for "{{name}}" highlighting teamwork, bravery, and kindness. Use energetic percussion, bright brass accents, and a triumphant chorus suitable for ending credits.' },
                        { id: 57732, name: '우주 로켓 모험송', icon: '🚀', slug: 'kid-animation-space-rocket', description: '우주 탐험 서사형', prompt_template: 'Compose a premium Korean kids animation OST for "{{name}}" about a space-rocket adventure. Use sparkling synth arpeggios, bouncy rhythm, and a countdown-style pre-chorus that explodes into a singable chorus. Keep lyrics simple, imaginative, and optimistic for children.' }
                    ]
                },
                {
                    id: 5774,
                    name: '일상·학습·놀이',
                    icon: '🏫',
                    slug: 'theme-animation-daily-learning',
                    parent_id: FIXED_TOP_CATEGORY_MAP.animation,
                    items: [
                        { id: 57741, name: '마법학교 주문송', icon: '🪄', slug: 'kid-animation-magic-school', description: '판타지 스쿨 에피소드', prompt_template: 'Write a polished kids fantasy-school OST for "{{name}}" with celesta, pizzicato strings, and whimsical woodwinds. Build a magical call-and-response section where simple spell words repeat in rhythm, then resolve into a warm, inspiring chorus.' },
                        { id: 57742, name: '쿠킹 파티 리듬송', icon: '🧁', slug: 'kid-animation-cooking-party', description: '요리 놀이 리듬형', prompt_template: 'Create a playful cooking-party animation track for "{{name}}" with percussive kitchen-like rhythm ideas, funky bass-lite groove, and catchy step-by-step lyric structure. Keep it educational, rhythmic, and family-friendly.' }
                    ]
                }
            ]
        }
    };
}

function inferFixedGroup(top) {
    const topId = Number(top?.id || 0);
    const topSlug = String(top?.slug || '').toLowerCase();
    const topName = String(top?.name || '').toLowerCase();

    if (topId === FIXED_TOP_CATEGORY_MAP.kid || topSlug.includes('kid') || topName.includes('아이')) return 'kid';
    if (topId === FIXED_TOP_CATEGORY_MAP.love || topSlug.includes('love') || topName.includes('사랑')) return 'love';
    if (topId === FIXED_TOP_CATEGORY_MAP.family || topSlug.includes('family') || topName.includes('가족')) return 'family';
    if (topId === FIXED_TOP_CATEGORY_MAP.friend || topSlug.includes('friend') || topName.includes('친구')) return 'friend';
    if (topId === FIXED_TOP_CATEGORY_MAP.healing || topSlug.includes('healing') || topName.includes('힐링')) return 'healing';
    if (topId === FIXED_TOP_CATEGORY_MAP.anniversary || topSlug.includes('anniversary') || topName.includes('기념일')) return 'anniversary';
    if (topId === FIXED_TOP_CATEGORY_MAP.brand || topSlug.includes('brand') || topName.includes('브랜드')) return 'brand';
    if (topId === FIXED_TOP_CATEGORY_MAP.bgm || topSlug.includes('bgm') || topName.includes('배경')) return 'bgm';
    if (topId === FIXED_TOP_CATEGORY_MAP.animation || topSlug.includes('animation-ost') || topSlug.includes('애니메이션') || topName.includes('애니메이션')) return 'animation';
    return null;
}

function ensureCreateTopCategories(data) {
    const categories = Array.isArray(data) ? [...data] : [];
    if (ACTIVE_CATEGORY_KIND !== 'theme') {
        return categories;
    }
    const fallbackMap = createFallbackTopCategories();
    const existingGroups = new Set();

    categories.forEach(top => {
        const group = inferFixedGroup(top);
        if (group) existingGroups.add(group);
    });

    FIXED_TOP_CATEGORY_ORDER.forEach(group => {
        if (!existingGroups.has(group)) {
            categories.push(fallbackMap[group]);
        }
    });

    return categories;
}

function toNumberOrNull(value) {
    const num = Number(value);
    return Number.isFinite(num) && num > 0 ? num : null;
}

function sanitizeCategoryIcon(icon, name = '', slug = '', fallback = '') {
    const EMOJI = {
        music: String.fromCodePoint(0x1F3B5),
        sub: String.fromCodePoint(0x1F4C2),
        top: String.fromCodePoint(0x1F3BC),
        misc: String.fromCodePoint(0x1F5C2),
        base: String.fromCodePoint(0x2728),
        love: String.fromCodePoint(0x1F496),
        party: String.fromCodePoint(0x1F389),
        sad: String.fromCodePoint(0x1F940),
        drive: String.fromCodePoint(0x1F697),
        sport: String.fromCodePoint(0x1F3C3),
        study: String.fromCodePoint(0x1F4DA),
        calm: String.fromCodePoint(0x1F319),
        brand: String.fromCodePoint(0x1F4E3),
        nature: String.fromCodePoint(0x1F33F)
    };

    const raw = String(icon ?? '').trim();
    const fallbackRaw = String(fallback ?? '').trim();
    const fallbackIcon = (fallbackRaw !== '' && !/^\?+$/.test(fallbackRaw) && !fallbackRaw.includes('?'))
        ? fallbackRaw
        : EMOJI.music;

    if (raw !== '' && !/^\?+$/.test(raw) && !raw.includes('?')) {
        return raw;
    }

    const key = `${String(name || '')} ${String(slug || '')}`.toLowerCase();
    const rules = [
        { tokens: ['love', 'romance', 'date', 'wedding', 'anniversary', 'valentine'], emoji: EMOJI.love },
        { tokens: ['happy', 'joy', 'celebrate', 'party', 'birthday', 'festival'], emoji: EMOJI.party },
        { tokens: ['sad', 'tear', 'goodbye', 'nostalgia', 'memory'], emoji: EMOJI.sad },
        { tokens: ['drive', 'road', 'car', 'trip', 'travel', 'highway'], emoji: EMOJI.drive },
        { tokens: ['sport', 'run', 'workout', 'gym', 'fitness'], emoji: EMOJI.sport },
        { tokens: ['study', 'focus', 'work', 'coding', 'deep-work', 'exam'], emoji: EMOJI.study },
        { tokens: ['sleep', 'meditation', 'calm', 'heal', 'rest', 'relax'], emoji: EMOJI.calm },
        { tokens: ['brand', 'promo', 'launch', 'marketing', 'event'], emoji: EMOJI.brand },
        { tokens: ['sea', 'forest', 'nature', 'spring', 'summer', 'autumn', 'fall', 'winter'], emoji: EMOJI.nature },
        { tokens: ['misc', 'other'], emoji: EMOJI.misc },
        { tokens: ['default', 'basic'], emoji: EMOJI.base }
    ];

    for (const rule of rules) {
        if (rule.tokens.some(token => key.includes(token))) {
            return rule.emoji;
        }
    }

    return fallbackIcon;
}


function mapToItemNode(node) {
    return {
        id: Number(node?.id || node?.item_id || node?.category_id || 0),
        name: node?.name || '카테고리',
        icon: sanitizeCategoryIcon(node?.icon, node?.name, node?.slug, '??'),
        slug: node?.slug || '',
        description: node?.description || '',
        prompt_template: node?.prompt_template || '',
        creation_kind: String(node?.creation_kind || '').toLowerCase(),
        thumbnail_url: String(node?.thumbnail_url || node?.thumb_url || ''),
        image_url: String(node?.image_url || node?.img_url || ''),
        subcategory_id: Number(node?.subcategory_id || node?.middle_id || node?.parent_id || 0),
        middle_id: Number(node?.middle_id || node?.subcategory_id || node?.parent_id || 0)
    };
}

function normalizeCategoryTree(rawData) {
    const list = Array.isArray(rawData) ? rawData.filter(Boolean) : [];
    if (list.length === 0) return [];

    const looksLikeTree = list.some(node => Array.isArray(node?.subcategories));
    if (looksLikeTree) {
        return list.map(top => {
            const subs = Array.isArray(top?.subcategories) ? top.subcategories : [];
            const normalizedSubs = subs.map(sub => {
                const items = Array.isArray(sub?.items) ? sub.items : [];
                const normalizedItems = items.map(rawItem => {
                    const normalizedItem = mapToItemNode(rawItem);
                    const subId = Number(rawItem?.subcategory_id || rawItem?.middle_id || sub?.id || 0);
                    return {
                        ...normalizedItem,
                        subcategory_id: subId,
                        middle_id: subId
                    };
                }).filter(item => item.id > 0);
                const fallbackItems = normalizedItems.length > 0
                    ? normalizedItems
                    : [{
                        ...mapToItemNode(sub),
                        subcategory_id: Number(sub?.id || 0),
                        middle_id: Number(sub?.id || 0)
                    }];
                return {
                    id: Number(sub?.id || 0),
                    name: sub?.name || '분류',
                    icon: sanitizeCategoryIcon(sub?.icon, sub?.name, sub?.slug, '??'),
                    slug: sub?.slug || '',
                    parent_id: Number(sub?.parent_id || top?.id || 0),
                    creation_kind: String(sub?.creation_kind || top?.creation_kind || '').toLowerCase(),
                    items: fallbackItems
                };
            }).filter(sub => sub.items.length > 0);

            return {
                id: Number(top?.id || 0),
                name: top?.name || '카테고리',
                icon: sanitizeCategoryIcon(top?.icon, top?.name, top?.slug, '??'),
                slug: top?.slug || '',
                creation_kind: String(top?.creation_kind || '').toLowerCase(),
                subcategories: normalizedSubs
            };
        }).filter(top => top.id > 0 && top.subcategories.length > 0);
    }

    // Fallback for flat payloads (list endpoint or malformed tree)
    const byId = new Map();
    for (const node of list) {
        const id = Number(node?.id || 0);
        if (id > 0) byId.set(id, node);
    }

    const getChildren = (parentId) => {
        const pid = Number(parentId || 0);
        return list.filter(node => Number(node?.parent_id || 0) === pid);
    };

    const topNodes = list.filter(node => {
        const id = Number(node?.id || 0);
        if (id <= 0) return false;
        const parentId = toNumberOrNull(node?.parent_id);
        return !parentId || !byId.has(parentId);
    });

    return topNodes.map(top => {
        const children = getChildren(top.id);
        const subcategories = [];
        const directItems = [];

        children.forEach(child => {
            const grandChildren = getChildren(child.id);
            if (grandChildren.length > 0) {
                const items = grandChildren.map(rawItem => {
                    const normalizedItem = mapToItemNode(rawItem);
                    const subId = Number(rawItem?.subcategory_id || rawItem?.middle_id || child?.id || 0);
                    return {
                        ...normalizedItem,
                        subcategory_id: subId,
                        middle_id: subId
                    };
                }).filter(item => item.id > 0);
                if (items.length > 0) {
                    subcategories.push({
                        id: Number(child?.id || 0),
                        name: child?.name || '분류',
                        icon: sanitizeCategoryIcon(child?.icon, child?.name, child?.slug, '??'),
                        slug: child?.slug || '',
                        parent_id: Number(top?.id || 0),
                        creation_kind: String(child?.creation_kind || top?.creation_kind || '').toLowerCase(),
                        items
                    });
                }
            } else {
                directItems.push({
                    ...mapToItemNode(child),
                    subcategory_id: Number(child?.subcategory_id || child?.middle_id || child?.id || 0),
                    middle_id: Number(child?.middle_id || child?.subcategory_id || child?.id || 0)
                });
            }
        });

        if (directItems.length > 0) {
            const miscSubId = -Math.abs(Number(top?.id || 0) * 1000 + 1);
            subcategories.push({
                id: miscSubId,
                name: '기타',
                icon: '?',
                slug: 'misc',
                parent_id: Number(top?.id || 0),
                creation_kind: String(top?.creation_kind || '').toLowerCase(),
                items: directItems.map(item => ({
                    ...item,
                    subcategory_id: Number(item?.subcategory_id || miscSubId),
                    middle_id: Number(item?.middle_id || miscSubId)
                }))
            });
        }

        // Top itself can be selected if no child exists but has prompt.
        if (subcategories.length === 0 && top?.prompt_template) {
            const defaultSubId = -Math.abs(Number(top?.id || 0) * 1000 + 2);
            subcategories.push({
                id: defaultSubId,
                name: '기본',
                icon: '?',
                slug: 'default',
                parent_id: Number(top?.id || 0),
                creation_kind: String(top?.creation_kind || '').toLowerCase(),
                items: [{
                    ...mapToItemNode(top),
                    subcategory_id: defaultSubId,
                    middle_id: defaultSubId
                }]
            });
        }

        return {
            id: Number(top?.id || 0),
            name: top?.name || '카테고리',
            icon: sanitizeCategoryIcon(top?.icon, top?.name, top?.slug, '??'),
            slug: top?.slug || '',
            creation_kind: String(top?.creation_kind || '').toLowerCase(),
            subcategories
        };
    }).filter(top => top.id > 0 && top.subcategories.length > 0);
}

function inferCreationKindFromTop(top) {
    const id = Number(top?.id || 0);
    const slug = String(top?.slug || '').toLowerCase();
    const name = String(top?.name || '').toLowerCase();
    const text = `${slug} ${name}`;

    if (slug.startsWith('genre-') || text.includes('장르') || text.includes('genre') || (id >= 1000 && id <= 8999)) return 'genre';
    if (slug.startsWith('situation-') || text.includes('상황') || text.includes('situation') || (id >= 9000 && id <= 19999)) return 'situation';
    if (slug.startsWith('emotion-') || text.includes('감정') || text.includes('emotion') || (id >= 20000 && id <= 29999)) return 'emotion';
    if (slug.startsWith('purpose-') || text.includes('목적') || text.includes('purpose') || (id >= 30000 && id <= 39999)) return 'purpose';
    return 'theme';
}

function filterCategoriesByKind(list) {
    const targetKind = ACTIVE_CATEGORY_KIND;
    return (Array.isArray(list) ? list : []).filter(top => {
        const explicitKind = String(top?.creation_kind || '').toLowerCase();
        if (targetKind === 'theme') {
            if (explicitKind) return explicitKind === 'theme';
            // Theme page must stay on fixed top groups so middle categories do not mix with other creation pages.
            return inferFixedGroup(top) !== null;
        }
        const resolvedKind = explicitKind || inferCreationKindFromTop(top);
        return resolvedKind === targetKind;
    });
}

function dedupeTopCategories(list) {
    const seen = new Set();
    return (Array.isArray(list) ? list : []).filter(top => {
        const key = `${Number(top?.id || 0)}::${String(top?.slug || '')}`;
        if (seen.has(key)) return false;
        seen.add(key);
        return true;
    });
}

// Load categories from API
async function loadCategories() {
    try {
        let normalizedTree = [];

        const endpoints = [
            `/api/categories.php?action=for-frontend&kind=${encodeURIComponent(ACTIVE_CATEGORY_KIND)}`,
            '/api/categories.php?action=for-frontend',
            `/api/categories.php?action=list&kind=${encodeURIComponent(ACTIVE_CATEGORY_KIND)}`,
            '/api/categories.php?action=list'
        ];

        for (const endpoint of endpoints) {
            if (normalizedTree.length > 0) break;
            const response = await fetch(endpoint);
            const result = await response.json();
            if (result?.success) {
                normalizedTree = normalizeCategoryTree(result.data);
            }
        }

        let filteredTree = dedupeTopCategories(filterCategoriesByKind(normalizedTree));

        if (filteredTree.length === 0 && ACTIVE_CATEGORY_KIND !== 'theme') {
            filteredTree = dedupeTopCategories(
                (Array.isArray(normalizedTree) ? normalizedTree : []).filter(top => {
                    const explicitKind = String(top?.creation_kind || '').toLowerCase();
                    return explicitKind === ACTIVE_CATEGORY_KIND;
                })
            );
        }

        if (filteredTree.length === 0) {
            categoryData = ensureCreateTopCategories([]);
            renderCategorySidebar();
            ensureInitialCategorySelection();
            return;
        }

        // Load all categories
        categoryData = ensureCreateTopCategories(filteredTree);
        const firstTop = getActiveTopCategory() || categoryData[0];
        activeTopCategoryId = Number(firstTop?.id || activeTopCategoryId);
        renderCategorySidebar();
        ensureInitialCategorySelection();
    } catch (error) {
        console.error('Failed to load categories:', error);
        categoryData = ensureCreateTopCategories([]);
        renderCategorySidebar();
        ensureInitialCategorySelection();
    } finally {
        isInitialCategoryBootstrapping = false;
    }
}

function getOrderedTopCategories() {
    if (ACTIVE_CATEGORY_KIND !== 'theme') {
        return Array.isArray(categoryData) ? [...categoryData] : [];
    }

    const groupedTop = new Map();
    const duplicatedGrouped = [];
    const others = [];

    categoryData.forEach(top => {
        const group = inferFixedGroup(top);
        if (!group) {
            others.push(top);
            return;
        }

        if (!groupedTop.has(group)) {
            groupedTop.set(group, top);
            return;
        }

        duplicatedGrouped.push(top);
    });

    const ordered = FIXED_TOP_CATEGORY_ORDER
        .map(group => groupedTop.get(group))
        .filter(Boolean);

    const allOrdered = [...ordered, ...duplicatedGrouped, ...others];
    if (allOrdered.length > 0) return allOrdered;
    return categoryData;
}

function getActiveTopCategory() {
    const ordered = getOrderedTopCategories();
    // Allow looking up any category by ID, even if not in the main list
    const allMap = new Map(categoryData.map(top => [Number(top.id), top]));
    return allMap.get(Number(activeTopCategoryId)) || ordered[0] || null;
}

function getFirstSelectableItem(top = null) {
    const topList = top ? [top] : getOrderedTopCategories();
    for (const currentTop of topList) {
        const subcategories = Array.isArray(currentTop?.subcategories) ? currentTop.subcategories : [];
        for (const sub of subcategories) {
            const items = Array.isArray(sub?.items) ? sub.items : [];
            const firstItem = items.find(item => Number(item?.id || 0) > 0);
            if (firstItem) {
                return {
                    ...firstItem,
                    __top_id: Number(currentTop?.id || 0),
                    __top_name: currentTop?.name || ''
                };
            }
        }
    }
    return null;
}

function hasCategoryItemInData(itemId) {
    const targetId = Number(itemId || 0);
    if (targetId <= 0) return false;
    return categoryData.some(top =>
        (top?.subcategories || []).some(sub =>
            (sub?.items || []).some(item => Number(item?.id || 0) === targetId)
        )
    );
}

function getEnrichedCategoryItemById(itemId, topOverride = null) {
    const targetId = Number(itemId || 0);
    if (targetId <= 0) return null;
    const topList = topOverride ? [topOverride] : (Array.isArray(categoryData) ? categoryData : []);
    for (const top of topList) {
        const subcategories = Array.isArray(top?.subcategories) ? top.subcategories : [];
        for (const sub of subcategories) {
            const items = Array.isArray(sub?.items) ? sub.items : [];
            const found = items.find(item => Number(item?.id || 0) === targetId);
            if (found) {
                return {
                    ...found,
                    __top_id: Number(top?.id || 0),
                    __top_name: top?.name || ''
                };
            }
        }
    }
    return null;
}

function ensureInitialCategorySelection() {
    const selectedId = Number(selectedCategoryItem?.id || 0);
    if (selectedId > 0 && hasCategoryItemInData(selectedId)) return;
    const activeTop = getActiveTopCategory();
    const firstItem = getFirstSelectableItem(activeTop) || getFirstSelectableItem();
    if (firstItem) {
        selectCategory(firstItem);
    }
}

function initDefaultSelectedCategoryView() {
    const nameEl = document.getElementById('selectedCategoryName');
    const iconEl = document.getElementById('selectedCategoryIcon');
    const descEl = document.getElementById('selectedCategoryDesc');
    if (nameEl && String(defaultSelectedCategoryView.name || '').trim() === '') {
        defaultSelectedCategoryView.name = nameEl.textContent.trim();
    }
    if (iconEl && String(defaultSelectedCategoryView.icon || '').trim() === '') {
        defaultSelectedCategoryView.icon = iconEl.textContent.trim() || String.fromCodePoint(0x1F3B5);
    }
    if (descEl && String(defaultSelectedCategoryView.desc || '').trim() === '') {
        defaultSelectedCategoryView.desc = descEl.textContent.trim();
    }
}

function clearSelectedCategorySelection() {
    selectedCategoryItem = null;

    const nameEl = document.getElementById('selectedCategoryName');
    const iconEl = document.getElementById('selectedCategoryIcon');
    const descEl = document.getElementById('selectedCategoryDesc');
    const promptTemplateEl = document.getElementById('selectedPromptTemplate');
    const categoryIdEl = document.getElementById('selectedCategoryId');

    if (nameEl) nameEl.textContent = defaultSelectedCategoryView.name || '카테고리를 선택해주세요';
    if (iconEl) iconEl.textContent = defaultSelectedCategoryView.icon || String.fromCodePoint(0x1F3B5);
    if (descEl) descEl.textContent = defaultSelectedCategoryView.desc || '아래 하위 카테고리에서 노래 테마를 선택해주세요.';
    if (promptTemplateEl) promptTemplateEl.value = '';
    if (categoryIdEl) categoryIdEl.value = '';

    resetCategoryItemButtons();

    applyCategoryModeUI('default');
}

function setCategoryItemButtonState(btn, isActive) {
    if (!btn) return;
    const isInline = btn.classList.contains('inline-item-btn');
    if (isInline) {
        btn.classList.toggle('ring-2', !!isActive);
        btn.classList.toggle('ring-purple-400/70', !!isActive);
        btn.classList.toggle('border-purple-400/60', !!isActive);
        btn.classList.toggle('bg-purple-500/15', !!isActive);
        btn.classList.toggle('text-white', !!isActive);
        btn.classList.toggle('border-white/15', !isActive);
        btn.classList.toggle('bg-zinc-900/60', !isActive);
        btn.classList.toggle('text-zinc-200', !isActive);
        return;
    }

    btn.classList.toggle('text-purple-400', !!isActive);
    btn.classList.toggle('bg-purple-500/10', !!isActive);
    btn.classList.toggle('border', !!isActive);
    btn.classList.toggle('border-purple-500/20', !!isActive);
    if (isActive) {
        btn.classList.remove('text-zinc-300');
    } else {
        btn.classList.add('text-zinc-300');
    }
}

function resetCategoryItemButtons() {
    document.querySelectorAll('.item-btn').forEach(btn => setCategoryItemButtonState(btn, false));
}

function setActiveTopCategory(topId, autoSelect = false, clearSelectionOnSwitch = true) {
    activeTopCategoryId = Number(topId);
    if (clearSelectionOnSwitch && !autoSelect) {
        clearSelectedCategorySelection();
    }
    if (ACTIVE_CATEGORY_KIND === 'theme') {
        // Reset middle-category selection cache when switching top group in theme mode.
        const topKey = String(activeTopCategoryId);
        if (topKey) {
            inlineMiddleCategorySelection[topKey] = 0;
        }
    }
    renderCategorySidebar();
    if (!autoSelect) return;
    const top = getActiveTopCategory();
    const firstItem = getFirstSelectableItem(top);
    if (firstItem) {
        selectCategory(firstItem);
    }
}

function getTopCategoryCardPalette(top) {
    const palettes = [
        'border-rose-300/20 bg-gradient-to-br from-rose-400/15 to-amber-300/10',
        'border-pink-300/20 bg-gradient-to-br from-pink-400/15 to-rose-300/10',
        'border-sky-300/20 bg-gradient-to-br from-sky-400/15 to-indigo-300/10',
        'border-emerald-300/20 bg-gradient-to-br from-emerald-400/15 to-teal-300/10',
        'border-violet-300/20 bg-gradient-to-br from-violet-400/15 to-purple-300/10',
        'border-amber-300/20 bg-gradient-to-br from-amber-400/15 to-orange-300/10',
        'border-cyan-300/20 bg-gradient-to-br from-cyan-400/15 to-blue-300/10',
        'border-indigo-300/20 bg-gradient-to-br from-indigo-400/15 to-slate-300/10',
        'border-fuchsia-300/20 bg-gradient-to-br from-fuchsia-400/15 to-pink-300/10'
    ];
    const key = `${String(top?.id || 0)}:${String(top?.slug || '')}:${String(top?.name || '')}`;
    const idx = hashStringToInt(key) % palettes.length;
    return palettes[idx];
}

function getTopCategoryCardSubtitle(top) {
    const subNames = (Array.isArray(top?.subcategories) ? top.subcategories : [])
        .map(sub => String(sub?.name || '').trim())
        .filter(Boolean);
    if (subNames.length === 0) return '분류 선택';
    return subNames.slice(0, 2).join(' · ');
}

function renderTopCategoryCards(activeTop, orderedTopCategories) {
    const topCardContainer = document.getElementById('topCategoryCardContainer');
    if (!topCardContainer) return;

    const cards = (Array.isArray(orderedTopCategories) ? orderedTopCategories : []).map(top => {
        const topId = Number(top?.id || 0);
        if (topId <= 0) return '';
        const isActive = Number(activeTop?.id || 0) === topId;
        const icon = sanitizeCategoryIcon(top?.icon, top?.name, top?.slug, '🎵');
        const title = escapeHtmlText(top?.name || '카테고리');
        const subtitle = escapeHtmlText(getTopCategoryCardSubtitle(top));
        const paletteClass = getTopCategoryCardPalette(top);
        const activeClass = isActive
            ? 'border-purple-300/60 bg-purple-500/20 ring-1 ring-purple-300/40'
            : `${paletteClass} hover:border-white/40`;

        return `
                <button type="button" onclick="setActiveTopCategory(${topId}, false)"
                    class="group flex flex-col items-center justify-center text-center rounded-2xl border p-3 lg:p-2.5 transition ${activeClass}">
                    <p class="text-xl lg:text-lg">${escapeHtmlText(icon)}</p>
                    <p class="mt-1.5 lg:mt-1 text-sm lg:text-[11px] font-semibold text-white leading-tight truncate w-full">${title}</p>
                    <p class="text-[11px] text-zinc-300 lg:hidden truncate w-full">${subtitle}</p>
                </button>
            `;
    }).join('');

    topCardContainer.innerHTML = cards || `
                <div class="col-span-full text-sm text-zinc-500 px-2 py-3">표시할 상위 카테고리가 없습니다.</div>
            `;
}

function renderCategorySidebar() {
    const inlineContainer = document.getElementById('categoryInlineContainer');
    const sidebarContainer = document.getElementById('categoryListContainer');
    const container = inlineContainer || sidebarContainer;
    if (!container) return;
    const activeTop = getActiveTopCategory();
    if (!activeTop) {
        container.innerHTML = '<div class="text-zinc-500 text-base">선택 가능한 테마가 없습니다.</div>';
        return;
    }
    const renderInline = !!inlineContainer;
    const orderedTopCategories = getOrderedTopCategories();
    renderTopCategoryCards(activeTop, orderedTopCategories);

    const searchKeyword = categorySearchTerm.trim().toLowerCase();
    const sections = (activeTop.subcategories || []).map(sub => {
        const isNewSubcategory = String(sub?.slug || '').toLowerCase() === 'kid-animation-ost';
        const newBadge = isNewSubcategory
            ? '<span class="ml-1 inline-flex items-center rounded-full border border-emerald-400/40 bg-emerald-500/15 px-1.5 py-0.5 text-[10px] font-bold leading-none uppercase tracking-[0.08em] text-emerald-300">New</span>'
            : '';
        const filteredItems = (sub.items || []).filter(item => {
            if (!searchKeyword) return true;
            const target = `${item.name || ''} ${item.description || ''}`.toLowerCase();
            return target.includes(searchKeyword);
        });
        if (filteredItems.length === 0) return '';
        return `
        <div class="group">
            <div class="flex items-center gap-2 px-3 py-2.5 text-lg text-zinc-100 font-bold">
                <span class="opacity-70 text-xl">${sanitizeCategoryIcon(sub.icon, sub.name, sub.slug, '??')}</span>
                <span>${sub.name}</span>
                ${newBadge}
            </div>
            <div class="ml-4 space-y-1 border-l-2 border-zinc-800 pl-3 mt-1 mb-4">
                ${filteredItems.map(item => {
            const enrichedItem = {
                ...item,
                __top_id: Number(activeTop.id),
                __top_name: activeTop.name || ''
            };
            const itemPayload = escapeHtmlAttribute(JSON.stringify(enrichedItem));
            return `
                    <button type="button" 
                        onclick="selectCategory(${itemPayload})"
                        class="item-btn w-full text-left px-3 py-3 rounded-xl text-base text-zinc-200 hover:text-white hover:bg-white/5 transition flex items-center gap-2"
                        id="cat-item-${item.id}">
                        <span class="text-lg grayscale-[0.2] group-hover:grayscale-0">${sanitizeCategoryIcon(item.icon, item.name, item.slug, '??')}</span> 
                        <span class="truncate font-semibold">${item.name}</span>
                    </button>
                `;
        }).join('')}
            </div>
        </div>
    `;
    }).join('');

    if (renderInline) {
        const allSubcategories = Array.isArray(activeTop.subcategories) ? activeTop.subcategories : [];
        const validSubcategories = allSubcategories.filter(sub => Array.isArray(sub?.items) && sub.items.length > 0);
        const topLabel = `${sanitizeCategoryIcon(activeTop.icon, activeTop.name, activeTop.slug, '??')} ${activeTop.name || '카테고리'}`;

        if (validSubcategories.length === 0) {
            container.innerHTML = `
        <div class="flex items-center gap-2 text-sm text-zinc-300">
            <span class="text-zinc-500">현재 분류</span>
            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-purple-400/30 bg-purple-500/10 text-purple-100 font-semibold">
                ${escapeHtmlText(topLabel)}
            </span>
        </div>
        <div class="text-sm text-zinc-500 px-2 py-6">표시할 중위/하위 카테고리가 없습니다.</div>
    `;
            return;
        }

        const topKey = String(Number(activeTop?.id || 0));
        const storedSubId = Number(inlineMiddleCategorySelection[topKey] || 0);
        const hasStoredSub = validSubcategories.some(sub => Number(sub?.id || 0) === storedSubId);
        const selectedSubId = hasStoredSub ? storedSubId : 0;
        inlineMiddleCategorySelection[topKey] = selectedSubId;

        const middleOptions = [
            `<option value="0"${selectedSubId === 0 ? ' selected' : ''}>선택하세요!</option>`,
            ...validSubcategories.map(sub => {
                const subId = Number(sub?.id || 0);
                const isSelected = subId === selectedSubId ? ' selected' : '';
                const optionLabel = `${sanitizeCategoryIcon(sub.icon, sub.name, sub.slug, '??')} ${sub.name || '중위 카테고리'}`;
                return `<option value="${subId}"${isSelected}>${escapeHtmlText(optionLabel)}</option>`;
            })
        ].join('');

        const activeSubcategories = selectedSubId > 0
            ? validSubcategories.filter(sub => Number(sub?.id || 0) === selectedSubId)
            : validSubcategories;

        const topIndex = Math.max(
            orderedTopCategories.findIndex(top => Number(top?.id || 0) === Number(activeTop?.id || 0)),
            0
        ) + 1;
        const subIndexMap = new Map(
            validSubcategories.map((sub, index) => [Number(sub?.id || 0), index + 1])
        );
        const activeItems = [];
        activeSubcategories.forEach(sub => {
            const subId = Number(sub?.id || 0);
            const subIndex = Number(subIndexMap.get(subId) || 0);
            (sub?.items || []).forEach((item, index) => {
                if (Number(item?.id || 0) <= 0) return;
                activeItems.push({
                    item,
                    sub,
                    subIndex,
                    itemIndex: index + 1
                });
            });
        });

        const cards = activeItems.map(({ item, sub, subIndex, itemIndex }) => {
            const enrichedItem = {
                ...item,
                __top_id: Number(activeTop.id),
                __top_name: activeTop.name || ''
            };
            const itemPayload = escapeHtmlAttribute(JSON.stringify(enrichedItem));
            const thumbInfo = resolveInlineCategoryThumbnail(
                item,
                sub?.name || '',
                Number(sub?.id || 0),
                sub?.slug || '',
                {
                    topIndex,
                    subIndex,
                    itemIndex,
                    topSlug: String(activeTop?.slug || '')
                }
            );
            const safeTitle = escapeHtmlText(item.name || '하위 카테고리');
            const safeDesc = escapeHtmlText(item.description || '선택한 분류 기반으로 곡을 제작합니다.');
            const safeSubLabel = escapeHtmlText(sub?.name || '중위 카테고리');
            const safeIcon = sanitizeCategoryIcon(item.icon, item.name, item.slug, '🎵');
            const safeThumbSrc = escapeHtmlAttribute(thumbInfo?.src || '');
            const safeThumbFallback1 = escapeHtmlAttribute(thumbInfo?.fallback1 || '');
            const safeThumbFallback2 = escapeHtmlAttribute(thumbInfo?.fallback2 || '');
            const safeThumbFallback3 = escapeHtmlAttribute(thumbInfo?.fallback3 || '');
            const safeThumbFallback4 = escapeHtmlAttribute(thumbInfo?.fallback4 || '');
            const safeThumbFinalFallback = escapeHtmlAttribute(thumbInfo?.finalFallback || thumbInfo?.fallback || '');
            return `
        <button type="button"
            onclick="selectCategory(${itemPayload})"
            class="item-btn inline-item-btn text-left rounded-xl border border-white/15 bg-zinc-900/60 p-2.5 hover:border-purple-400/40 hover:bg-zinc-800/80 transition"
            id="cat-item-${item.id}">
            <div class="relative overflow-hidden rounded-lg border border-white/10 mb-2.5">
                <img src="${safeThumbSrc}" alt="${safeTitle}" class="w-full aspect-square object-cover" loading="lazy" data-thumb-fallback1="${safeThumbFallback1}" data-thumb-fallback2="${safeThumbFallback2}" data-thumb-fallback3="${safeThumbFallback3}" data-thumb-fallback4="${safeThumbFallback4}" data-thumb-final="${safeThumbFinalFallback}" data-thumb-fallback-index="0" onerror="handleInlineCategoryThumbError(this);">
                <div class="absolute inset-0 bg-gradient-to-t from-black/55 via-black/10 to-transparent"></div>
                <span class="absolute top-2 left-2 text-[11px] px-2 py-1 rounded-full bg-black/45 border border-white/20 text-zinc-100">${safeSubLabel}</span>
                <span class="absolute bottom-2 right-2 text-xl">${safeIcon}</span>
            </div>
            <p class="text-[13px] font-semibold text-white truncate">${safeTitle}</p>
            <p class="mt-1 text-[11px] text-zinc-400 line-clamp-2">${safeDesc}</p>
        </button>
    `;
        }).join('');

        container.innerHTML = `
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div class="flex items-center gap-2 text-sm text-zinc-300">
                <span class="text-zinc-500">현재 분류</span>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-purple-400/30 bg-purple-500/10 text-purple-100 font-semibold">
                    ${escapeHtmlText(topLabel)}
                </span>
            </div>
            <div class="flex items-center gap-2">
                <label for="inlineMiddleCategorySelect" class="text-xs text-zinc-500 whitespace-nowrap">중위 분류</label>
                <select id="inlineMiddleCategorySelect"
                    class="w-[230px] max-w-full rounded-lg border border-white/15 bg-zinc-950/80 px-2.5 py-2 text-sm text-zinc-100 focus:outline-none focus:border-purple-400/70">
                    ${middleOptions}
                </select>
            </div>
        </div>
        <div class="mt-3 grid grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 gap-2.5">
            ${cards || '<div class="text-sm text-zinc-500 px-2 py-6">표시할 하위 카테고리가 없습니다.</div>'}
        </div>
    `;

        const middleSelect = container.querySelector('#inlineMiddleCategorySelect');
        if (middleSelect) {
            middleSelect.addEventListener('change', (event) => {
                const nextSubIdRaw = Number(event?.target?.value || 0);
                const nextSubId = validSubcategories.some(sub => Number(sub?.id || 0) === nextSubIdRaw)
                    ? nextSubIdRaw
                    : 0;
                inlineMiddleCategorySelection[topKey] = nextSubId;
                renderCategorySidebar();
            });
        }
        return;
    }

    let searchInput = container.querySelector('#categorySearchInput');
    let topCategoryLabel = container.querySelector('#categoryTopCategoryLabel');
    let topCategoryButtons = container.querySelector('#topCategoryButtons');
    let sectionWrap = container.querySelector('#categorySectionsWrap');

    // Keep the search input mounted to avoid IME composition/cursor breaks on each keystroke.
    if (!searchInput || !topCategoryLabel || !topCategoryButtons || !sectionWrap) {
        container.innerHTML = `
        <div class="space-y-4">
            <div class="sticky top-0 z-10 bg-zinc-900/95 backdrop-blur pb-2 space-y-2">
                <div id="topCategoryButtons" class="grid grid-cols-2 gap-2"></div>
                <div class="px-1 py-1 text-xs text-zinc-500">
                    상위 카테고리: <span id="categoryTopCategoryLabel" class="text-zinc-300 font-semibold"></span>
                </div>
                <div class="relative">
                    <input id="categorySearchInput" type="text"
                        placeholder="테마/상황 검색"
                        class="w-full rounded-xl bg-zinc-800/70 border border-zinc-700/60 px-4 py-2.5 text-sm text-white placeholder-zinc-500 focus:outline-none focus:border-purple-500/60">
                </div>
            </div>
            <div id="categorySectionsWrap" class="space-y-2"></div>
        </div>
    `;

        searchInput = container.querySelector('#categorySearchInput');
        topCategoryLabel = container.querySelector('#categoryTopCategoryLabel');
        topCategoryButtons = container.querySelector('#topCategoryButtons');
        sectionWrap = container.querySelector('#categorySectionsWrap');

        if (searchInput) {
            searchInput.addEventListener('input', (event) => {
                setCategorySearch(event.target.value);
            });
        }
    }

    if (topCategoryLabel) {
        topCategoryLabel.textContent = `${sanitizeCategoryIcon(activeTop.icon, activeTop.name, activeTop.slug, '??')} ${activeTop.name || '선택 안 됨'}`;
    }
    if (topCategoryButtons) {
        topCategoryButtons.innerHTML = orderedTopCategories.map(top => {
            const topId = Number(top.id || 0);
            const isActive = Number(activeTop.id || 0) === topId;
            const label = `${sanitizeCategoryIcon(top.icon, top.name, top.slug, '??')} ${top.name || '카테고리'}`;
            const topSlug = String(top?.slug || '').toLowerCase();
            const isNewTop = topSlug.includes('animation-ost') || topSlug.includes('애니메이션');
            const newBadge = isNewTop
                ? '<span class="ml-1 inline-flex items-center rounded-full border border-emerald-400/40 bg-emerald-500/15 px-1.5 py-0.5 text-[9px] font-bold leading-none uppercase tracking-[0.08em] text-emerald-300">New</span>'
                : '';
            return `
                <button type="button"
                    onclick="setActiveTopCategory(${topId}, false)"
                    class="px-3 py-2 rounded-xl text-xs font-semibold border transition leading-tight ${isActive ? 'text-white bg-purple-600/20 border-purple-500/40' : 'text-zinc-300 bg-zinc-800/60 border-zinc-700/60 hover:border-purple-500/40 hover:text-white'}">
                    <span class="inline-flex max-w-full items-center gap-1 align-middle">
                        <span class="truncate">${escapeHtmlText(label)}</span>
                        ${newBadge}
                    </span>
                </button>
                `;
        }).join('');
    }
    if (searchInput && searchInput.value !== categorySearchTerm) {
        searchInput.value = categorySearchTerm;
    }
    if (sectionWrap) {
        sectionWrap.innerHTML = sections || '<div class="text-sm text-zinc-500 px-2 py-6 text-center">검색 결과가 없습니다.</div>';
    }

    if (selectedCategoryItem && selectedCategoryItem.id) {
        const activeBtn = document.getElementById(`cat-item-${selectedCategoryItem.id}`);
        setCategoryItemButtonState(activeBtn, true);
    }
}

function setCategorySearch(value) {
    categorySearchTerm = value || '';
    renderCategorySidebar();
}

function escapeHtmlAttribute(str) {
    return str.replace(/"/g, '&quot;');
}

function escapeHtmlText(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function escapeSvgText(str) {
    return String(str || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function hashStringToInt(str) {
    const text = String(str || '');
    let hash = 0;
    for (let i = 0; i < text.length; i += 1) {
        hash = ((hash << 5) - hash) + text.charCodeAt(i);
        hash |= 0;
    }
    return Math.abs(hash);
}

function resolveThumbPalette(seed) {
    const palettes = [
        ['#1d4ed8', '#06b6d4', '#0f172a'],
        ['#7c3aed', '#ec4899', '#1f2937'],
        ['#059669', '#22c55e', '#1f2937'],
        ['#ea580c', '#f59e0b', '#3f3f46'],
        ['#be123c', '#fb7185', '#312e81'],
        ['#0f766e', '#14b8a6', '#111827'],
        ['#4f46e5', '#60a5fa', '#1e293b'],
    ];
    return palettes[seed % palettes.length];
}

function buildInlineCategoryThumb(item, middleName = '') {
    const itemId = Number(item?.id || 0);
    const icon = sanitizeCategoryIcon(item?.icon, item?.name, item?.slug, '🎵');
    const title = String(item?.name || '하위 카테고리').slice(0, 30);
    const subtitle = String(middleName || item?.description || 'OMU Theme').slice(0, 34);
    const seed = hashStringToInt(`${itemId}:${title}:${subtitle}`);
    const [c1, c2, c3] = resolveThumbPalette(seed);
    const particleX = 40 + (seed % 500);
    const particleY = 60 + (seed % 180);

    const svg = `
<svg xmlns="http://www.w3.org/2000/svg" width="600" height="338" viewBox="0 0 600 338" role="img" aria-label="${escapeSvgText(title)}">
  <defs>
    <linearGradient id="g1" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="${c1}"/>
      <stop offset="55%" stop-color="${c2}"/>
      <stop offset="100%" stop-color="${c3}"/>
    </linearGradient>
    <radialGradient id="glow" cx="0.2" cy="0.25" r="0.9">
      <stop offset="0%" stop-color="rgba(255,255,255,0.45)"/>
      <stop offset="100%" stop-color="rgba(255,255,255,0)"/>
    </radialGradient>
  </defs>
  <rect width="600" height="338" fill="url(#g1)"/>
  <circle cx="${particleX}" cy="${particleY}" r="120" fill="url(#glow)"/>
  <circle cx="${560 - (seed % 180)}" cy="${280 - (seed % 120)}" r="90" fill="rgba(255,255,255,0.10)"/>
  <rect x="28" y="220" width="544" height="90" rx="20" fill="rgba(15,23,42,0.45)"/>
  <text x="42" y="258" fill="white" font-size="30" font-family="Inter, Noto Sans KR, sans-serif" font-weight="700">${escapeSvgText(title)}</text>
  <text x="42" y="288" fill="rgba(255,255,255,0.86)" font-size="18" font-family="Inter, Noto Sans KR, sans-serif">${escapeSvgText(subtitle)}</text>
  <text x="520" y="95" fill="rgba(255,255,255,0.92)" font-size="58">${escapeSvgText(icon)}</text>
</svg>`;

    return `data:image/svg+xml;charset=UTF-8,${encodeURIComponent(svg)}`;
}

function buildItemThumbSrcById(itemId) {
    const id = Number(itemId || 0);
    if (id <= 0) return '';
    return `/images/category-thumbs/items/subitem_${id}.png`;
}

function buildSubThumbSrcById(subId) {
    const id = Number(subId || 0);
    if (id <= 0) return '';
    return `/images/category-thumbs/sub/sub_${id}.png`;
}

function pickThumbCandidates(candidates) {
    const normalized = [];
    (Array.isArray(candidates) ? candidates : []).forEach(src => {
        const value = String(src || '').trim();
        if (!value || normalized.includes(value)) return;
        normalized.push(value);
    });
    return normalized;
}

function handleInlineCategoryThumbError(imgEl) {
    if (!imgEl) return;
    let nextIndex = Number(imgEl.dataset.thumbFallbackIndex || 0);
    const fallbackQueue = [
        imgEl.dataset.thumbFallback1,
        imgEl.dataset.thumbFallback2,
        imgEl.dataset.thumbFallback3,
        imgEl.dataset.thumbFallback4,
        imgEl.dataset.thumbFinal
    ].map(value => String(value || '').trim()).filter(Boolean);

    while (nextIndex < fallbackQueue.length) {
        const nextSrc = fallbackQueue[nextIndex];
        nextIndex += 1;
        imgEl.dataset.thumbFallbackIndex = String(nextIndex);
        if (!nextSrc || nextSrc === imgEl.getAttribute('src')) continue;
        imgEl.src = nextSrc;
        return;
    }

    imgEl.onerror = null;
}

window.handleInlineCategoryThumbError = handleInlineCategoryThumbError;

function resolveInlineCategoryThumbnail(item, middleName = '', middleId = 0, middleSlug = '', context = {}) {
    const subId = Number(middleId || item?.subcategory_id || item?.middle_id || item?.parent_id || 0);
    const itemId = Number(item?.id || item?.item_id || item?.category_id || 0);
    const itemSlug = String(item?.slug || '').toLowerCase();
    const resolvedMiddleSlug = String(middleSlug || item?.subcategory_slug || '').toLowerCase();
    const topSlug = String(context?.topSlug || item?.__top_slug || '').toLowerCase();
    const topIndex = Number(context?.topIndex || 0);
    const subIndex = Number(context?.subIndex || 0);
    const itemIndex = Number(context?.itemIndex || 0);
    const explicit = String(item?.thumbnail_url || item?.image_url || '').trim();
    const isGenreLike = ACTIVE_CATEGORY_KIND === 'genre'
        || itemSlug.startsWith('genre-')
        || resolvedMiddleSlug.startsWith('genre-')
        || topSlug.startsWith('genre-');
    const legacyGenreItemId = (isGenreLike && topIndex > 0 && subIndex > 0 && itemIndex > 0)
        ? Number(topIndex * 10000 + subIndex * 100 + itemIndex)
        : 0;
    const legacyGenreSubId = (isGenreLike && topIndex > 0 && subIndex > 0)
        ? Number(topIndex * 10000 + subIndex * 100)
        : 0;
    const key = `${itemId}::${itemSlug}::${String(middleName || '')}::${subId}::${resolvedMiddleSlug}::${topIndex}:${subIndex}:${itemIndex}::${explicit}`;
    if (!inlineCategoryThumbCache[key]) {
        inlineCategoryThumbCache[key] = buildInlineCategoryThumb(item, middleName);
    }
    const generatedFallback = inlineCategoryThumbCache[key];

    const mappedItemId = Number(LEGACY_ITEM_THUMB_ID_BY_SLUG[itemSlug] || 0);
    const mappedSubId = Number(LEGACY_SUB_THUMB_ID_BY_SLUG[resolvedMiddleSlug] || 0);

    const sourceCandidates = pickThumbCandidates([
        explicit,
        buildItemThumbSrcById(itemId),
        buildItemThumbSrcById(mappedItemId),
        buildItemThumbSrcById(legacyGenreItemId),
        buildSubThumbSrcById(subId),
        buildSubThumbSrcById(mappedSubId),
        buildSubThumbSrcById(legacyGenreSubId),
        generatedFallback
    ]);
    const src = sourceCandidates[0] || generatedFallback;
    const fallbackCandidates = sourceCandidates.slice(1);
    const finalFallback = fallbackCandidates[fallbackCandidates.length - 1] || generatedFallback;

    return {
        src,
        fallback: fallbackCandidates[0] || generatedFallback,
        fallback1: fallbackCandidates[0] || '',
        fallback2: fallbackCandidates[1] || '',
        fallback3: fallbackCandidates[2] || '',
        fallback4: fallbackCandidates[3] || '',
        finalFallback
    };
}

function getCategoryModeFromItem(item) {
    const mode = String(item?.category_mode || item?.mode || '').toLowerCase();
    if (mode === 'brand' || mode === 'bgm') return mode;

    const itemName = String(item?.name || '').toLowerCase();
    const itemSlug = String(item?.slug || '').toLowerCase();
    const topId = Number(item?.__top_id || 0);
    const topName = String(item?.__top_name || '').toLowerCase();
    if (
        topId === BRAND_TOP_ID ||
        topName.includes('brand') ||
        topName.includes('브랜드') ||
        itemName.includes('브랜드') ||
        itemSlug.includes('brand')
    ) {
        return 'brand';
    }
    if (
        topId === BGM_TOP_ID ||
        topName.includes('bgm') ||
        topName.includes('배경') ||
        topName.includes('instrumental') ||
        itemName.includes('bgm') ||
        itemName.includes('배경') ||
        itemSlug.includes('bgm')
    ) {
        return 'bgm';
    }
    return 'default';
}

function getDefaultFieldUiByKind() {
    const byKind = {
        theme: {
            nameLabel: '주인공 이름 <span class="text-purple-400">*</span>',
            namePlaceholder: '예: 지우',
            nameHint: '노래의 중심 인물 이름을 입력하세요.',
            detailLabel: '기념일/상황 키워드 (선택)',
            detailPlaceholder: '예: 엄마 생일, 결혼 10주년, 졸업식 축하',
            detailHint: '기념일·관계·원하는 분위기를 짧게 적으면 정확도가 높아집니다.',
            typingExamples: ['예: 지우', '예: 엄마 생일 축하', '예: 수연 결혼 1주년']
        },
        genre: {
            nameLabel: '장르/곡 제목 <span class="text-purple-400">*</span>',
            namePlaceholder: '예: 네온 시티 나이트 드라이브',
            nameHint: '원하는 장르 감성과 트랙 제목을 입력하세요.',
            detailLabel: '사운드 키워드 (선택)',
            detailPlaceholder: '예: 시티팝, 신스 리드, 112 BPM, 빈티지 드럼머신',
            detailHint: '악기·템포·시대감 키워드를 추가하면 장르 완성도가 높아집니다.',
            typingExamples: ['예: 네온 시티 나이트 드라이브', '예: 몽환적 로파이 재즈', '예: 강렬한 하이브리드 록']
        },
        situation: {
            nameLabel: '상황/장면 제목 <span class="text-purple-400">*</span>',
            namePlaceholder: '예: 새벽 바닷가 산책',
            nameHint: '음악이 사용될 상황이나 장면 제목을 입력하세요.',
            detailLabel: '장소·시간·연출 키워드 (선택)',
            detailPlaceholder: '예: 겨울 밤, 바닷가, 잔잔한 파도, 따뜻한 분위기',
            detailHint: '장면 정보를 구체적으로 적을수록 상황 몰입도가 높아집니다.',
            typingExamples: ['예: 새벽 바닷가 산책', '예: 비 오는 창가 카페', '예: 졸업식 엔딩 장면']
        },
        emotion: {
            nameLabel: '감정/무드 제목 <span class="text-purple-400">*</span>',
            namePlaceholder: '예: 벅찬 설렘의 순간',
            nameHint: '표현하고 싶은 감정의 핵심 무드를 입력하세요.',
            detailLabel: '감정 흐름/강도 키워드 (선택)',
            detailPlaceholder: '예: 잔잔하게 시작해 후렴에서 폭발, 희망으로 마무리',
            detailHint: '감정의 시작-전개-마무리를 적으면 더 섬세하게 생성됩니다.',
            typingExamples: ['예: 벅찬 설렘의 순간', '예: 위로받는 밤', '예: 담담한 그리움']
        },
        purpose: {
            nameLabel: '사용 목적/콘텐츠 제목 <span class="text-purple-400">*</span>',
            namePlaceholder: '예: 유튜브 오프닝 테마',
            nameHint: '음악의 사용 목적이나 콘텐츠명을 입력하세요.',
            detailLabel: '사용처·타깃·톤 (선택)',
            detailPlaceholder: '예: 브이로그 인트로, 20대 타깃, 밝고 세련된 톤',
            detailHint: '용도와 타깃을 함께 적으면 목적 적합도가 높아집니다.',
            typingExamples: ['예: 유튜브 오프닝 테마', '예: 행사 하이라이트 배경음악', '예: 브랜드 소개 영상용']
        }
    };
    return byKind[ACTIVE_CATEGORY_KIND] || byKind.theme;
}

function applyCategoryModeUI(mode) {
    const nameLabel = document.getElementById('nameFieldLabel');
    const nameInput = document.getElementById('nameInput');
    const nameHint = document.getElementById('nameFieldHint');
    const modeDetailWrap = document.getElementById('modeDetailWrap');
    const modeDetailLabel = document.getElementById('modeDetailLabel');
    const modeDetailInput = document.getElementById('additionalPromptInput');
    const modeDetailHint = document.getElementById('modeDetailHint');
    const voiceCard = document.getElementById('voiceStepCard');
    const languageCard = document.getElementById('languageStepCard');
    const bgmNotice = document.getElementById('bgmModeNotice');
    const modeHidden = document.getElementById('selectedCategoryMode');

    if (modeHidden) modeHidden.value = mode;

    if (mode === 'brand') {
        if (nameLabel) nameLabel.innerHTML = '브랜드명 <span class="text-purple-400">*</span>';
        if (nameInput) nameInput.placeholder = '브랜드명 입력';
        if (nameHint) nameHint.textContent = '브랜드의 정체성을 담을 이름을 입력해 주세요.';
        if (modeDetailWrap) modeDetailWrap.classList.remove('hidden');
        if (modeDetailLabel) modeDetailLabel.textContent = '전달 메시지/브랜드 내용';
        if (modeDetailInput) modeDetailInput.placeholder = '브랜드 소개, 타깃 고객, 슬로건, 강조할 가치를 적어주세요.';
        if (modeDetailHint) modeDetailHint.textContent = '브랜드송은 브랜드명과 전달 내용이 가사와 구성에 강하게 반영됩니다.';
        if (voiceCard) voiceCard.classList.remove('hidden');
        if (languageCard) languageCard.classList.remove('hidden');
        if (bgmNotice) bgmNotice.classList.add('hidden');
        return;
    }

    if (mode === 'bgm') {
        if (nameLabel) nameLabel.innerHTML = 'BGM 제목/사용 목적 <span class="text-purple-400">*</span>';
        if (nameInput) nameInput.placeholder = '예: 카페 브이로그 오프닝';
        if (nameHint) nameHint.textContent = '어떤 장면에서 사용할 배경음악인지 짧고 명확하게 입력해 주세요.';
        if (modeDetailWrap) modeDetailWrap.classList.remove('hidden');
        if (modeDetailLabel) modeDetailLabel.textContent = '분위기/템포/악기';
        if (modeDetailInput) modeDetailInput.placeholder = '예: 따뜻하고 포근한 피아노, 90 BPM, 로파이 감성';
        if (modeDetailHint) modeDetailHint.textContent = 'BGM은 보컬/언어 없이 기악곡으로 생성됩니다.';
        if (voiceCard) voiceCard.classList.add('hidden');
        if (languageCard) languageCard.classList.add('hidden');
        if (bgmNotice) bgmNotice.classList.remove('hidden');
        return;
    }

    // default mode (creation kind aware)
    const ui = getDefaultFieldUiByKind();
    if (nameLabel) nameLabel.innerHTML = ui.nameLabel;
    if (nameInput) nameInput.placeholder = ui.namePlaceholder;
    if (nameHint) nameHint.textContent = ui.nameHint;
    if (modeDetailWrap) modeDetailWrap.classList.remove('hidden');
    if (modeDetailLabel) modeDetailLabel.textContent = ui.detailLabel;
    if (modeDetailInput) modeDetailInput.placeholder = ui.detailPlaceholder;
    if (modeDetailHint) modeDetailHint.textContent = ui.detailHint;
    if (voiceCard) voiceCard.classList.remove('hidden');
    if (languageCard) languageCard.classList.remove('hidden');
    if (bgmNotice) bgmNotice.classList.add('hidden');
}

function selectCategory(item) {
    selectedCategoryItem = item; // Store the full item object
    const mode = getCategoryModeFromItem(item);
    applyCategoryModeUI(mode);

    // UI Update for selected category display
    document.getElementById('selectedCategoryName').textContent = item.name;
    document.getElementById('selectedCategoryIcon').textContent = sanitizeCategoryIcon(item.icon, item.name, item.slug, '??');
    document.getElementById('selectedCategoryDesc').textContent = item.description || '선택하신 테마로 노래를 구성합니다.';
    document.getElementById('selectedPromptTemplate').value = item.prompt_template || '';
    document.getElementById('selectedCategoryId').value = item.id;

    // Highlight Active button in sidebar
    resetCategoryItemButtons();
    const activeBtn = document.getElementById(`cat-item-${item.id}`);
    setCategoryItemButtonState(activeBtn, true);
    if (document.getElementById('categoryInlineContainer')) {
        renderCategorySidebar();
    }

    closeCategorySidebarAfterSelect();

    // Scroll to the creation form section after category selection (skip during initial bootstrapping)
    if (!isInitialCategoryBootstrapping) {
        const creationSection = document.getElementById('creationFormSection');
        if (creationSection) {
            setTimeout(() => {
                creationSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }, 150);
        }
    }
}

function quickSelectCategory(group) {
    if (ACTIVE_CATEGORY_KIND !== 'theme') return;
    if (!Array.isArray(categoryData) || categoryData.length === 0) return;
    const topId = FIXED_TOP_CATEGORY_MAP[group];
    if (!topId) return;

    setActiveTopCategory(topId, false, false);
    const activeTop = getActiveTopCategory();
    const selected = activeTop?.subcategories?.[0]?.items?.[0] || null;
    if (!selected) return;

    selectCategory({
        ...selected,
        __top_id: Number(activeTop?.id || 0),
        __top_name: activeTop?.name || ''
    });
    const activeBtn = document.getElementById(`cat-item-${selected.id}`);
    if (activeBtn) {
        activeBtn.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    // Do not open sidebar for quick select items
    // ensureCategorySidebarVisible();
}

function quickSelectAndShowTheme(group) {
    quickSelectCategory(group);
    toggleMobileMenu();
    // ensureCategorySidebarVisible();
}

function closeCategorySidebarAfterSelect() {
    const sidebar = document.getElementById('categorySidebar');
    const overlay = document.getElementById('categoryOverlay');
    if (!sidebar) return;

    const isMobile = window.innerWidth < 1024;
    if (isMobile) {
        if (sidebar.classList.contains('translate-x-0')) {
            sidebar.classList.remove('translate-x-0');
            sidebar.classList.add('translate-x-[-100%]');
            if (overlay) {
                overlay.classList.add('opacity-0', 'pointer-events-none');
            }
            setMobileBodyScrollLock(false);
        }
    }
}

function setMobileBodyScrollLock(locked) {
    if (window.innerWidth >= 1024) {
        document.body.classList.remove('overflow-hidden');
        return;
    }
    document.body.classList.toggle('overflow-hidden', !!locked);
}

function syncCategorySidebarLayout() {
    const sidebar = document.getElementById('categorySidebar');
    const main = document.getElementById('mainContent');
    const icon = document.getElementById('collapseIcon');
    const expandBtn = document.getElementById('sidebarExpandBtn');
    const overlay = document.getElementById('categoryOverlay');

    if (!sidebar || !main) return;

    const isMobile = window.innerWidth < 1024;
    if (isMobile) {
        sidebar.style.transform = '';
        sidebar.classList.remove('translate-x-full');
        const drawerOpen = sidebar.classList.contains('translate-x-0');
        if (!drawerOpen) {
            sidebar.classList.add('translate-x-[-100%]');
        }
        if (overlay) {
            if (drawerOpen) {
                overlay.classList.remove('opacity-0', 'pointer-events-none');
            } else {
                overlay.classList.add('opacity-0', 'pointer-events-none');
            }
        }
        if (expandBtn) expandBtn.classList.add('opacity-0', 'pointer-events-none');
        setMobileBodyScrollLock(drawerOpen);
        return;
    }

    sidebar.classList.remove('translate-x-full', 'translate-x-[-100%]');
    sidebar.classList.add('translate-x-0');
    if (overlay) overlay.classList.add('opacity-0', 'pointer-events-none');

    if (isSidebarCollapsed) {
        sidebar.style.transform = 'translateX(-288px)';
        main.classList.remove('lg:ml-[544px]');
        main.classList.add('lg:ml-64');
        if (icon) icon.classList.add('rotate-180');
        if (expandBtn) {
            expandBtn.classList.remove('opacity-0', 'pointer-events-none');
            expandBtn.classList.add('opacity-100');
        }
        return;
    }

    sidebar.style.transform = 'translateX(0)';
    main.classList.add('lg:ml-[544px]');
    main.classList.remove('lg:ml-64');
    if (icon) icon.classList.remove('rotate-180');
    if (expandBtn) {
        expandBtn.classList.add('opacity-0', 'pointer-events-none');
        expandBtn.classList.remove('opacity-100');
    }
}

function ensureCategorySidebarVisible() {
    const sidebar = document.getElementById('categorySidebar');
    if (!sidebar) return;

    const isMobile = window.innerWidth < 1024;
    if (isMobile) {
        if (!sidebar.classList.contains('translate-x-0')) {
            toggleCategorySidebar();
        }
        return;
    }

    if (isSidebarCollapsed) {
        toggleCategorySidebar();
    }
}

let isSidebarCollapsed = false;
let isInitialCategoryBootstrapping = true;
function toggleCategorySidebar() {
    const sidebar = document.getElementById('categorySidebar');
    const overlay = document.getElementById('categoryOverlay');
    if (!sidebar) return;

    // Check if we are on mobile
    const isMobile = window.innerWidth < 1024;

    if (isMobile) {
        // Mobile behavior: Toggle slide-in drawer
        const isOpen = sidebar.classList.contains('translate-x-0');
        sidebar.style.transform = '';
        sidebar.classList.remove('translate-x-full');
        if (isOpen) {
            sidebar.classList.remove('translate-x-0');
            sidebar.classList.add('translate-x-[-100%]');
            overlay.classList.add('opacity-0', 'pointer-events-none');
            setMobileBodyScrollLock(false);
        } else {
            sidebar.classList.add('translate-x-0');
            sidebar.classList.remove('translate-x-[-100%]');
            overlay.classList.remove('opacity-0', 'pointer-events-none');
            setMobileBodyScrollLock(true);
        }
    } else {
        // Desktop behavior: Collapse/Expand side by side
        isSidebarCollapsed = !isSidebarCollapsed;
        syncCategorySidebarLayout();
    }
}

function toggleCustomPrompt() {
    const section = document.getElementById('customPromptSection');
    const icon = document.getElementById('promptToggleIcon');
    section.classList.toggle('hidden');
    icon.classList.toggle('rotate-180');
}

function getSelectedVoice() {
    const voiceSelect = document.getElementById('voiceSelect');
    return voiceSelect?.value || 'female';
}

function getSelectedLanguage() {
    const languageSelect = document.getElementById('languageSelect');
    return languageSelect?.value || 'ko';
}

function checkAndGenerate() {
    const mode = document.getElementById('selectedCategoryMode')?.value || 'default';
    if (mode === 'bgm') {
        document.getElementById('generateForm').requestSubmit();
        return;
    }

    const vocalSelected = document.getElementById('voiceSelect')?.value;
    const langSelected = document.getElementById('languageSelect')?.value;

    if (vocalSelected && langSelected) {
        document.getElementById('generateForm').requestSubmit();
    }
}

// Init
document.addEventListener('DOMContentLoaded', () => {
    syncCategorySidebarLayout();
    initDefaultSelectedCategoryView();
    applyCategoryModeUI('default');
    // Immediate fallback render so category UI is never empty.
    categoryData = ensureCreateTopCategories([]);
    const initialTop = getActiveTopCategory() || categoryData[0];
    activeTopCategoryId = Number(initialTop?.id || activeTopCategoryId);
    renderCategorySidebar();
    ensureInitialCategorySelection();

    loadCategories();
    loadRecentSongs();
    initNamePlaceholderTyping();
});

window.addEventListener('resize', () => {
    syncCategorySidebarLayout();
});

// Typing effect for name input placeholder
function initNamePlaceholderTyping() {
    const input = document.getElementById('nameInput');
    if (!input) return;

    const ui = getDefaultFieldUiByKind();
    const examples = Array.isArray(ui.typingExamples) && ui.typingExamples.length > 0
        ? ui.typingExamples
        : [ui.namePlaceholder || '예: 지우'];
    let exampleIndex = 0;
    let charIndex = 0;
    let isDeleting = false;
    let typeSpeed = 200;

    function type() {
        const mode = document.getElementById('selectedCategoryMode')?.value || 'default';
        if (mode !== 'default') {
            setTimeout(type, 700);
            return;
        }

        const currentExample = examples[exampleIndex];

        if (isDeleting) {
            input.placeholder = currentExample.substring(0, charIndex - 1);
            charIndex--;
            typeSpeed = 100;
        } else {
            input.placeholder = currentExample.substring(0, charIndex + 1);
            charIndex++;
            typeSpeed = 200;
        }

        if (!isDeleting && charIndex === currentExample.length) {
            isDeleting = true;
            typeSpeed = 2000;
        } else if (isDeleting && charIndex === 0) {
            isDeleting = false;
            exampleIndex = (exampleIndex + 1) % examples.length;
            typeSpeed = 500;
        }

        setTimeout(type, typeSpeed);
    }

    type();
}

async function loadRecentSongs() {
    try {
        const res = await fetch('/api/songs.php?action=list');
        const data = await res.json();
        if (!data.success) return;

        const rightPanelCredits = document.getElementById('rightPanelCredits');
        const sidebarCredits = document.getElementById('sidebarCredits');
        if (rightPanelCredits) rightPanelCredits.textContent = data.credits || 0;
        if (sidebarCredits) sidebarCredits.textContent = data.credits || 0;

        const container = document.getElementById('recentSongs');
        if (container && data.songs && data.songs.length > 0) {
            const recentThree = data.songs.slice(0, 3);
            container.innerHTML = recentThree.map(song => {
                const safeSong = {
                    title: song.title,
                    style: song.style || 'Korean Ballad',
                    created_at: song.created_at,
                    lyrics: song.lyrics,
                    image_url: song.image_url,
                    audio_url: song.audio_url || song.stream_url
                };
                return `
                    <div class="flex items-center gap-3 p-2 rounded-lg hover:bg-zinc-700/30 transition cursor-pointer" onclick='studioPlayPanelSong(${JSON.stringify(safeSong).replace(/'/g, "&#39;")})'>
                        <div class="w-10 h-10 rounded-lg bg-zinc-800 flex-shrink-0 flex items-center justify-center overflow-hidden">
                            ${song.image_url ? `<img src="${song.image_url}" alt="" class="w-full h-full object-cover">` : `<span class="text-sm">&#127925;</span>`}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium truncate">${escapeHtml(song.title)}</p>
                            <p class="text-xs text-zinc-500">${formatTimeAgo(song.created_at)}</p>
                        </div>
                    </div>
                `;
            }).join('');
        }
    } catch (err) {
        console.error('Failed to load recent songs:', err);
    }
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text || '';
    return div.innerHTML;
}

function formatTimeAgo(dateStr) {
    const date = new Date(dateStr);
    const now = new Date();
    const diff = Math.floor((now - date) / 1000);
    if (diff < 60) return '방금 전';
    if (diff < 3600) return `${Math.floor(diff / 60)}분 전`;
    if (diff < 86400) return `${Math.floor(diff / 3600)}시간 전`;
    if (diff < 604800) return `${Math.floor(diff / 86400)}일 전`;
    return date.toLocaleDateString('ko-KR');
}

function normalizeResultSongs(statusData) {
    if (Array.isArray(statusData?.songs) && statusData.songs.length > 0) {
        return statusData.songs.map(song => ({
            title: song.title || statusData.title || '생성된 노래',
            audio_url: song.audio_url || song.stream_url || '',
            stream_url: song.stream_url || song.audio_url || '',
            image_url: song.image_url || statusData.image_url || '',
            lyrics: song.lyrics || statusData.lyrics || '',
            duration: song.duration || statusData.duration || 0,
            style: song.style || statusData.style || 'Korean Ballad',
            id: song.id ?? song.song_id ?? null,
            song_id: song.song_id ?? song.id ?? null,
            download_url: song.download_url || statusData.download_url || ''
        }));
    }

    return [{
        title: statusData.title || '생성된 노래',
        audio_url: statusData.audio_url || statusData.stream_url || '',
        stream_url: statusData.stream_url || statusData.audio_url || '',
        image_url: statusData.image_url || '',
        lyrics: statusData.lyrics || '',
        duration: statusData.duration || 0,
        style: statusData.style || 'Korean Ballad',
        id: statusData.id ?? statusData.song_id ?? null,
        song_id: statusData.song_id ?? statusData.id ?? null,
        download_url: statusData.download_url || ''
    }];
}

function buildDownloadFilename(song) {
    const baseTitle = String(song?.title || 'omu-song')
        .replace(/[\\/:*?"<>|]+/g, ' ')
        .trim();
    return `${baseTitle || 'omu-song'}.mp3`;
}

function resolveDownloadUrlForModal(song) {
    const id = song?.id ?? song?.song_id ?? null;
    if (id !== null && id !== undefined && String(id).trim() !== '') {
        return `/api/songs.php?action=download&id=${encodeURIComponent(String(id).trim())}`;
    }
    return '#';
}

const generateFormEl = document.getElementById('generateForm');
if (generateFormEl) {
    generateFormEl.addEventListener('submit', async function (e) {
        e.preventDefault();

        if (window.__STUDIO_IS_LOGGED_IN === false) {
            if (typeof window.openStudioAuthModal === 'function') {
                window.openStudioAuthModal('노래 생성은 로그인 후 이용할 수 있습니다.');
            } else {
                alert('노래 생성은 로그인 후 이용할 수 있습니다.');
            }
            return;
        }

        const name = document.getElementById('nameInput')?.value?.trim() || '';
        const categoryId = document.getElementById('selectedCategoryId')?.value || '';
        const categoryMode = document.getElementById('selectedCategoryMode')?.value || 'default';
        const additionalPrompt = document.getElementById('additionalPromptInput')?.value?.trim() || '';

        if (!name) {
            alert(categoryMode === 'brand' ? '브랜드명을 입력해주세요.' : '이름/사용 목적을 입력해주세요.');
            return;
        }
        if (!categoryId) {
            alert('분류 카드 아래 하위 카테고리를 선택해주세요.');
            return;
        }

        const isInstrumental = categoryMode === 'bgm';
        const voice = isInstrumental ? 'female' : getSelectedVoice();
        const lang = isInstrumental ? 'ko' : getSelectedLanguage();

        showLoadingModal();
        const generateBtn = document.getElementById('generateBtn');
        if (generateBtn) generateBtn.disabled = true;

        try {
            const response = await fetch('/api/generate.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    name,
                    category_id: parseInt(categoryId, 10),
                    voice,
                    lang,
                    category_mode: categoryMode,
                    additional_prompt: additionalPrompt,
                    instrumental: isInstrumental
                })
            });

            const data = await response.json();
            if (!data.success) throw new Error(data.error || '생성 요청에 실패했습니다.');

            if (typeof MusicTaskManager !== 'undefined') {
                MusicTaskManager.register(data.taskId, data.title);
            } else {
                pollTaskStatus(data.taskId);
            }
        } catch (err) {
            closeLoadingModal();
            document.getElementById('errorMessage').textContent = err.message;
            document.getElementById('errorModal').classList.remove('hidden');
            if (generateBtn) generateBtn.disabled = false;
        }
    });
}

async function pollTaskStatus(taskId) {
    for (let i = 0; i < 360; i++) {
        await new Promise(resolve => setTimeout(resolve, 5000));
        try {
            const res = await fetch('/api/check_status.php?taskId=' + encodeURIComponent(taskId));
            const statusData = await res.json();
            if (statusData.retryTaskId && statusData.retryTaskId !== taskId) {
                taskId = statusData.retryTaskId;
                continue;
            }
            if (statusData.status === 'complete' && statusData.success) {
                showResult(statusData);
                return;
            }
            if (statusData.status === 'failed') {
                throw new Error(statusData.error || '생성 실패');
            }
        } catch (err) {
            console.error('Polling error:', err);
            if (String(err.message || '').includes('실패') || String(err.message || '').toLowerCase().includes('failed')) {
                closeLoadingModal();
                document.getElementById('errorMessage').textContent = err.message;
                document.getElementById('errorModal').classList.remove('hidden');
                document.getElementById('generateBtn').disabled = false;
                return;
            }
        }
    }

    closeLoadingModal();
    alert('생성 시간이 길어지고 있습니다. 라이브러리에서 잠시 후 확인해주세요.');
    document.getElementById('generateBtn').disabled = false;
}

let resultModalSongs = [];
let activeResultSongIndex = 0;
const OMU_CREATION_PENDING_TASK_NOTICE_KEY = 'omu_pending_task_notice_v1';

function sanitizePendingResultModalData(statusData = {}) {
    const rawStatus = String(statusData?.status || '').toLowerCase();
    const status = rawStatus === 'failed' ? 'failed' : 'complete';
    const songs = normalizeResultSongs(statusData).map((song) => {
        const idValue = song?.id ?? song?.song_id ?? null;
        return {
            id: idValue !== null && idValue !== undefined && String(idValue).trim() !== '' ? String(idValue) : null,
            song_id: idValue !== null && idValue !== undefined && String(idValue).trim() !== '' ? String(idValue) : null,
            title: String(song?.title || '').trim().slice(0, 180),
            audio_url: String(song?.audio_url || song?.stream_url || '').trim(),
            stream_url: String(song?.stream_url || song?.audio_url || '').trim(),
            image_url: String(song?.image_url || '').trim(),
            lyrics: String(song?.lyrics || '').trim().slice(0, 8000),
            duration: Number(song?.duration || 0) || 0,
            style: String(song?.style || '').trim().slice(0, 180),
            download_url: String(song?.download_url || '').trim()
        };
    }).filter((song) => song.title !== '' || song.audio_url !== '' || song.download_url !== '');

    const firstSong = songs[0] || {};
    const storedAt = Number(statusData?.stored_at || statusData?.storedAt || 0);
    const idValue = statusData?.id ?? statusData?.song_id ?? firstSong.id ?? null;

    return {
        status,
        title: String(statusData?.title || firstSong.title || '노래 생성 완료').trim().slice(0, 180),
        error: String(statusData?.error || '').trim().slice(0, 400),
        songs,
        audio_url: String(statusData?.audio_url || statusData?.stream_url || firstSong.audio_url || '').trim(),
        stream_url: String(statusData?.stream_url || statusData?.audio_url || firstSong.stream_url || '').trim(),
        image_url: String(statusData?.image_url || firstSong.image_url || '').trim(),
        lyrics: String(statusData?.lyrics || firstSong.lyrics || '').trim().slice(0, 8000),
        duration: Number(statusData?.duration || firstSong.duration || 0) || 0,
        download_url: String(statusData?.download_url || firstSong.download_url || '').trim(),
        id: idValue !== null && idValue !== undefined && String(idValue).trim() !== '' ? String(idValue) : null,
        song_id: idValue !== null && idValue !== undefined && String(idValue).trim() !== '' ? String(idValue) : null,
        stored_at: Number.isFinite(storedAt) && storedAt > 0 ? storedAt : Date.now()
    };
}

function persistPendingResultModal(statusData = {}) {
    try {
        const payload = sanitizePendingResultModalData(statusData);
        if (payload.status !== 'complete') return;
        window.localStorage.setItem(OMU_CREATION_PENDING_TASK_NOTICE_KEY, JSON.stringify(payload));
    } catch (e) {
        // Ignore storage failures
    }
}

function readPendingResultModal() {
    try {
        const raw = window.localStorage.getItem(OMU_CREATION_PENDING_TASK_NOTICE_KEY);
        if (!raw) return null;
        const parsed = JSON.parse(raw);
        if (!parsed || typeof parsed !== 'object') return null;
        return sanitizePendingResultModalData(parsed);
    } catch (e) {
        return null;
    }
}

function ensureCreationFeedbackStyles() {
    if (document.getElementById('omuCreationFeedbackStyles')) return;
    const style = document.createElement('style');
    style.id = 'omuCreationFeedbackStyles';
    style.textContent = `
.omu-result-modal-panel{transform:translateY(16px) scale(.97);opacity:0;animation:omuResultModalIn .34s cubic-bezier(.18,.8,.26,1) forwards;}
.omu-creation-toast{opacity:0;transform:translateY(14px) scale(.98);transition:opacity .24s ease,transform .24s ease;}
.omu-creation-toast.is-visible{opacity:1;transform:translateY(0) scale(1);}
.omu-toast-progress{display:block;height:100%;width:100%;transform-origin:left center;animation:omuToastProgress 6.2s linear forwards;}
@keyframes omuResultModalIn{from{opacity:0;transform:translateY(20px) scale(.96);}to{opacity:1;transform:translateY(0) scale(1);}}
@keyframes omuToastProgress{from{transform:scaleX(1);}to{transform:scaleX(0);}}
`;
    document.head.appendChild(style);
}

function showResult(statusData) {
    closeLoadingModal();
    const generateBtn = document.getElementById('generateBtn');
    if (generateBtn) generateBtn.disabled = false;

    if (statusData.status === 'failed') {
        document.getElementById('errorMessage').textContent = statusData.error || '생성에 실패했습니다.';
        document.getElementById('errorModal').classList.remove('hidden');
        return;
    }

    ensureCreationFeedbackStyles();
    const generatedSongs = normalizeResultSongs(statusData);
    const currentSong = generatedSongs[0] || {};
    const completedCount = generatedSongs.length;
    persistPendingResultModal(statusData);

    openResultModal(generatedSongs, statusData);
    showToast(
        completedCount > 1 ? `${completedCount}곡 생성 완료` : '음악 생성 완료',
        completedCount > 1
            ? `${completedCount}곡이 완성되었습니다. 결과 모달에서 바로 재생해보세요.`
            : (currentSong.title || statusData.title || '노래') + '가 완성되었습니다.'
    );

    if (typeof globalPlayer !== 'undefined') {
        const playlistSongs = generatedSongs.map((song, index) => ({
            title: song.title || `${statusData.title || '생성된 노래'} ${index + 1}`,
            audio_url: song.audio_url || song.stream_url || '',
            stream_url: song.stream_url || song.audio_url || '',
            image_url: song.image_url || statusData.image_url || '/images/omu-logo.png',
            id: song.id ?? song.song_id ?? null,
            song_id: song.song_id ?? song.id ?? null,
            download_url: song.download_url || statusData.download_url || '',
            artist: 'OMU Studio'
        })).filter(song => String(song.audio_url || '').trim() !== '');

        if (playlistSongs.length > 0) {
            if (typeof globalPlayer.setPlaylist === 'function') {
                globalPlayer.setPlaylist(playlistSongs, 0);
            } else {
                globalPlayer.play(playlistSongs[0]);
            }

            const playerEl = document.getElementById('globalPlayer');
            if (playerEl) {
                playerEl.classList.remove('translate-y-[120%]');
                if (window.innerWidth < 1024) {
                    setTimeout(() => {
                        playerEl.scrollIntoView({ behavior: 'smooth', block: 'end' });
                    }, 220);
                }
            }
        } else {
            console.warn('No playable audio URL found in generated songs:', generatedSongs);
        }
    }
    if (typeof loadRecentSongs === 'function') {
        loadRecentSongs();
        setTimeout(() => { loadRecentSongs(); }, 2000);
        setTimeout(() => { loadRecentSongs(); }, 5000);
    }
}

function openResultModal(generatedSongs, statusData) {
    const modal = document.getElementById('resultModal');
    if (!modal) return;

    resultModalSongs = Array.isArray(generatedSongs) ? generatedSongs.slice() : [];
    activeResultSongIndex = 0;

    const titleEl = document.getElementById('resultTitle');
    const subtitleEl = document.getElementById('resultSubtitle');
    if (titleEl) {
        titleEl.textContent = resultModalSongs.length > 1
            ? `${resultModalSongs.length}곡 생성 완료`
            : (resultModalSongs[0]?.title || statusData?.title || '노래 생성 완료');
    }
    if (subtitleEl) {
        subtitleEl.textContent = '완성된 곡을 바로 재생하거나 다운로드할 수 있습니다.';
    }

    renderResultSongTabs();
    updateResultModalSong(0);

    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
}

function renderResultSongTabs() {
    const tabsEl = document.getElementById('resultSongTabs');
    if (!tabsEl) return;

    if (!Array.isArray(resultModalSongs) || resultModalSongs.length <= 1) {
        tabsEl.classList.add('hidden');
        tabsEl.classList.remove('flex');
        tabsEl.innerHTML = '';
        return;
    }

    tabsEl.classList.remove('hidden');
    tabsEl.classList.add('flex');
    tabsEl.innerHTML = resultModalSongs.map((song, index) => {
        const isActive = index === activeResultSongIndex;
        return `<button type="button" data-result-index="${index}" class="shrink-0 rounded-lg border px-3 py-1.5 text-xs transition ${isActive ? 'border-fuchsia-300/55 bg-fuchsia-400/20 text-white' : 'border-white/15 bg-white/5 text-zinc-300 hover:bg-white/10'}">${escapeHtml(song.title || `Track ${index + 1}`)}</button>`;
    }).join('');

    tabsEl.querySelectorAll('button[data-result-index]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const idx = Number(btn.getAttribute('data-result-index') || '0');
            updateResultModalSong(idx);
        });
    });
}

function updateResultModalSong(index) {
    if (!Array.isArray(resultModalSongs) || resultModalSongs.length === 0) return;
    const safeIndex = Math.min(Math.max(0, Number(index) || 0), resultModalSongs.length - 1);
    activeResultSongIndex = safeIndex;
    const song = resultModalSongs[safeIndex] || {};

    const imgEl = document.getElementById('resultImage');
    const phEl = document.getElementById('resultPlaceholder');
    if (imgEl && phEl) {
        if (song.image_url) {
            imgEl.src = song.image_url;
            imgEl.classList.remove('hidden');
            phEl.classList.add('hidden');
        } else {
            imgEl.classList.add('hidden');
            phEl.classList.remove('hidden');
        }
    }

    const metaEl = document.getElementById('resultSongMeta');
    if (metaEl) {
        const styleText = String(song.style || '').trim();
        const duration = Number(song.duration || 0);
        const durationText = duration > 0 ? `${Math.floor(duration / 60)}:${String(Math.floor(duration % 60)).padStart(2, '0')}` : '';
        metaEl.textContent = [styleText, durationText].filter(Boolean).join(' · ');
    }

    const lyricsWrap = document.getElementById('resultLyricsWrap');
    const lyricsEl = document.getElementById('resultLyrics');
    if (lyricsWrap && lyricsEl) {
        const hasLyrics = String(song.lyrics || '').trim() !== '';
        lyricsWrap.classList.toggle('hidden', !hasLyrics);
        lyricsEl.textContent = hasLyrics ? String(song.lyrics) : '';
    }

    const downloadEl = document.getElementById('resultDownload');
    if (downloadEl) {
        downloadEl.href = resolveDownloadUrlForModal(song);
        downloadEl.setAttribute('download', buildDownloadFilename(song));
    }

    const playBtn = document.getElementById('resultPlayBtn');
    if (playBtn && playBtn.parentNode) {
        const newBtn = playBtn.cloneNode(true);
        playBtn.parentNode.replaceChild(newBtn, playBtn);
        newBtn.addEventListener('click', () => {
            const playPayload = {
                ...song,
                audio_url: song.audio_url || song.stream_url || '',
                stream_url: song.stream_url || song.audio_url || '',
                download_url: resolveDownloadUrlForModal(song),
                artist: song.artist || 'OMU Studio'
            };
            if (typeof studioPlayPanelSong === 'function') {
                studioPlayPanelSong(playPayload);
            } else if (typeof globalPlayer !== 'undefined' && globalPlayer && typeof globalPlayer.play === 'function') {
                globalPlayer.play(playPayload);
            }
        });
    }

    renderResultSongTabs();
}

function closeResultModal() {
    const modal = document.getElementById('resultModal');
    if (modal) {
        modal.classList.add('hidden');
    }
    document.body.classList.remove('overflow-hidden');
    try {
        window.localStorage.removeItem(OMU_CREATION_PENDING_TASK_NOTICE_KEY);
    } catch (e) {
        // Ignore storage failures
    }
    const globalNoticeModal = document.getElementById('globalTaskNoticeModal');
    if (globalNoticeModal) {
        globalNoticeModal.remove();
    }
}

window.closeResultModal = closeResultModal;

function showToast(title, message) {
    ensureCreationFeedbackStyles();
    const existing = document.getElementById('globalCreationToast');
    if (existing) existing.remove();

    const t = document.createElement('div');
    t.id = 'globalCreationToast';
    const isMobile = window.innerWidth < 640;
    t.className = `omu-creation-toast fixed z-[210] overflow-hidden rounded-2xl border border-fuchsia-300/35 bg-zinc-950/95 shadow-[0_22px_65px_rgba(0,0,0,.55)] ${isMobile ? 'left-4 right-4 bottom-4' : 'top-4 right-4 max-w-sm'}`;
    t.innerHTML = `
        <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-fuchsia-200/90 to-transparent"></div>
        <div class="relative p-4">
            <div class="absolute -top-10 -right-10 h-24 w-24 rounded-full bg-fuchsia-500/15 blur-2xl"></div>
            <div class="absolute -bottom-10 -left-10 h-24 w-24 rounded-full bg-indigo-500/20 blur-2xl"></div>
            <div class="relative flex items-start gap-3">
                <div class="mt-0.5 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-purple-500 to-pink-500 text-white shadow-lg shadow-purple-500/35">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-bold text-white">${escapeHtml(title)}</p>
                    <p class="mt-1 text-xs leading-relaxed text-zinc-300">${escapeHtml(message)}</p>
                </div>
                <button type="button" data-toast-close="1" class="text-zinc-500 transition hover:text-white">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="mt-3 h-1 overflow-hidden rounded-full bg-white/10">
                <span class="omu-toast-progress bg-gradient-to-r from-fuchsia-300 via-purple-300 to-indigo-300"></span>
            </div>
        </div>
    `;
    document.body.appendChild(t);

    const removeToast = () => {
        t.classList.remove('is-visible');
        setTimeout(() => t.remove(), 220);
    };
    t.querySelector('[data-toast-close="1"]')?.addEventListener('click', removeToast);
    requestAnimationFrame(() => t.classList.add('is-visible'));
    setTimeout(removeToast, 6200);
}

if (typeof MusicTaskManager !== 'undefined') {
    MusicTaskManager.onComplete((statusData) => { showResult(statusData); });
}

function restorePendingResultModal() {
    const modal = document.getElementById('resultModal');
    if (!modal) return false;
    const pending = readPendingResultModal();
    if (!pending || pending.status !== 'complete') return false;
    ensureCreationFeedbackStyles();
    const songs = normalizeResultSongs(pending);
    openResultModal(songs, pending);
    return true;
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', restorePendingResultModal, { once: true });
} else {
    restorePendingResultModal();
}

let loadingAutoCloseTimer = null;
let loadingCountdownTimer = null;

function showLoadingModal() {
    const modal = document.getElementById('loadingModal');
    const countdownEl = document.getElementById('loadingCountdown');
    if (!modal) return;

    modal.classList.remove('hidden');
    if (loadingAutoCloseTimer) clearTimeout(loadingAutoCloseTimer);
    if (loadingCountdownTimer) clearInterval(loadingCountdownTimer);

    let remaining = 3;
    if (countdownEl) countdownEl.textContent = String(remaining);

    loadingCountdownTimer = setInterval(() => {
        remaining -= 1;
        if (countdownEl) countdownEl.textContent = String(Math.max(remaining, 0));
        if (remaining <= 0 && loadingCountdownTimer) {
            clearInterval(loadingCountdownTimer);
            loadingCountdownTimer = null;
        }
    }, 1000);

    loadingAutoCloseTimer = setTimeout(() => {
        closeLoadingModal();
    }, 3000);
}

function closeLoadingModal() {
    const modal = document.getElementById('loadingModal');
    if (modal) modal.classList.add('hidden');
    if (loadingAutoCloseTimer) {
        clearTimeout(loadingAutoCloseTimer);
        loadingAutoCloseTimer = null;
    }
    if (loadingCountdownTimer) {
        clearInterval(loadingCountdownTimer);
        loadingCountdownTimer = null;
    }
}
function closeErrorModal() { document.getElementById('errorModal')?.classList.add('hidden'); }

function openLyricsInfoModal(song) {
    if (!song) return;

    document.getElementById('lyricsInfoModal')?.classList.remove('hidden');
    document.getElementById('lyricsInfoTitle').textContent = song.title || '제목 없음';
    document.getElementById('lyricsInfoStyle').textContent = song.style || 'Korean Ballad';
    document.getElementById('lyricsInfoDate').textContent = formatTimeAgo(song.created_at);
    document.getElementById('lyricsInfoText').textContent = song.lyrics || '가사가 없습니다.';

    const imgEl = document.getElementById('lyricsInfoImage');
    const phEl = document.getElementById('lyricsInfoPlaceholder');
    if (song.image_url) {
        imgEl.src = song.image_url;
        imgEl.classList.remove('hidden');
        phEl.classList.add('hidden');
    } else {
        imgEl.classList.add('hidden');
        phEl.classList.remove('hidden');
    }

    const downloadBtn = document.getElementById('lyricsInfoDownloadBtn');
    if (downloadBtn) {
        downloadBtn.href = resolveDownloadUrlForModal(song);
        downloadBtn.setAttribute('download', buildDownloadFilename(song));
    }

    const pBtn = document.getElementById('lyricsInfoPlayBtn');
    const newBtn = pBtn.cloneNode(true);
    pBtn.parentNode.replaceChild(newBtn, pBtn);
    newBtn.onclick = () => {
        closeLyricsInfoModal();
        if (typeof studioPlayPanelSong === 'function') {
            studioPlayPanelSong({
                ...song,
                download_url: resolveDownloadUrlForModal(song)
            });
        } else if (typeof globalPlayer !== 'undefined' && globalPlayer && typeof globalPlayer.play === 'function') {
            globalPlayer.play({
                ...song,
                audio_url: song.audio_url || song.stream_url || '',
                download_url: resolveDownloadUrlForModal(song),
                artist: song.artist || 'OMU Studio'
            });
        }
    };
}

function closeLyricsInfoModal() {
    document.getElementById('lyricsInfoModal')?.classList.add('hidden');
}
