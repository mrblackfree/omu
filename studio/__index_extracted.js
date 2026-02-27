        // Category data
        let categoryData = [];
        let selectedCategoryItem = null; // Store the selected item object
        const BRAND_TOP_ID = 533;
        const BGM_TOP_ID = 534;
        const FIXED_TOP_CATEGORY_MAP = {
            kid: 1,
            love: 2,
            family: 3,
            friend: 4,
            healing: 5,
            anniversary: 6,
            brand: BRAND_TOP_ID,
            bgm: BGM_TOP_ID
        };
        const EXCLUDED_TOP_CATEGORY_IDS = [];
        const FIXED_TOP_CATEGORY_ORDER = ['kid', 'love', 'family', 'friend', 'healing', 'anniversary', 'brand', 'bgm'];
        let activeTopCategoryId = FIXED_TOP_CATEGORY_MAP.kid;
        let categorySearchTerm = '';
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
                    name: '?꾩씠',
                    icon: '??',
                    slug: 'kid',
                    subcategories: [{
                        id: 1001,
                        name: '?깆옣/?묒썝',
                        icon: '??',
                        slug: 'kid-growth',
                        parent_id: FIXED_TOP_CATEGORY_MAP.kid,
                        items: [{
                            id: 1101,
                            name: '?꾩씠 ?묒썝??,
                            icon: '?',
                            slug: 'kid-cheer',
                            description: '?꾩씠???섎（瑜??묒썝?섎뒗 諛앹? ?몃옒',
                            prompt_template: 'Create a cheerful Korean song for "{{name}}" to encourage a child with warm and hopeful lyrics.'
                        }]
                    }]
                },
                love: {
                    id: FIXED_TOP_CATEGORY_MAP.love,
                    name: '?щ옉',
                    icon: '??',
                    slug: 'love',
                    subcategories: [{
                        id: 2001,
                        name: '?곗씤/濡쒕㎤??,
                        icon: '??',
                        slug: 'love-romance',
                        parent_id: FIXED_TOP_CATEGORY_MAP.love,
                        items: [{
                            id: 2101,
                            name: '怨좊갚??,
                            icon: '??',
                            slug: 'love-confession',
                            description: '吏꾩떖???댁븘 怨좊갚?섎뒗 媛먯꽦 ?몃옒',
                            prompt_template: 'Create a romantic Korean confession song for "{{name}}" with heartfelt and warm expressions.'
                        }]
                    }]
                },
                family: {
                    id: FIXED_TOP_CATEGORY_MAP.family,
                    name: '媛議?,
                    icon: '???????????',
                    slug: 'family',
                    subcategories: [{
                        id: 3001,
                        name: '遺紐??뺤젣?먮ℓ',
                        icon: '??',
                        slug: 'family-home',
                        parent_id: FIXED_TOP_CATEGORY_MAP.family,
                        items: [{
                            id: 3101,
                            name: '媛議?媛먯궗??,
                            icon: '??',
                            slug: 'family-thanks',
                            description: '媛議깆뿉寃?怨좊쭏????꾪븯???몃옒',
                            prompt_template: 'Create a warm Korean family appreciation song for "{{name}}" with sincere gratitude.'
                        }]
                    }]
                },
                friend: {
                    id: FIXED_TOP_CATEGORY_MAP.friend,
                    name: '移쒓뎄',
                    icon: '????????',
                    slug: 'friend',
                    subcategories: [{
                        id: 4001,
                        name: '?곗젙/異붿뼲',
                        icon: '??',
                        slug: 'friend-memory',
                        parent_id: FIXED_TOP_CATEGORY_MAP.friend,
                        items: [{
                            id: 4101,
                            name: '?곗젙??,
                            icon: '??',
                            slug: 'friendship',
                            description: '?ㅻ옖 ?곗젙??湲곕뀗?섎뒗 ?몃옒',
                            prompt_template: 'Create a bright Korean friendship song for "{{name}}" celebrating memories and trust.'
                        }]
                    }]
                },
                healing: {
                    id: FIXED_TOP_CATEGORY_MAP.healing,
                    name: '?먮쭅',
                    icon: '??',
                    slug: 'healing',
                    subcategories: [
                        {
                            id: 5001,
                            name: '?꾨줈/?댁떇',
                            icon: '??',
                            slug: 'healing-rest',
                            parent_id: FIXED_TOP_CATEGORY_MAP.healing,
                            items: [{
                                id: 5101,
                                name: '?꾨줈??,
                                icon: '???',
                                slug: 'healing-comfort',
                                description: '留덉쓬???몄븞?섍쾶 ?댁＜???꾨줈???몃옒',
                                prompt_template: 'Create a gentle Korean healing song for "{{name}}" with comforting and calm lyrics.'
                            }]
                        }
                    ]
                },
                anniversary: {
                    id: FIXED_TOP_CATEGORY_MAP.anniversary,
                    name: '湲곕뀗??,
                    icon: '??',
                    slug: 'anniversary',
                    subcategories: [
                        {
                            id: 6001,
                            name: '?곗씤 湲곕뀗??,
                            icon: '??',
                            slug: 'anniversary-couple',
                            parent_id: FIXED_TOP_CATEGORY_MAP.anniversary,
                            items: [
                                {
                                    id: 6101,
                                    name: '?곗븷 湲곕뀗??,
                                    icon: '??',
                                    slug: 'anniversary-couple-love',
                                    description: '?곗씤怨?泥?湲곕뀗?쇱쓣 ?꾪븳 ?몃옒',
                                    prompt_template: 'Create a romantic Korean song for "{{name}}" celebrating your relationship anniversary on {{date}}. Keep it warm and heartfelt.'
                                },
                                {
                                    id: 6102,
                                    name: '寃고샎 湲곕뀗??,
                                    icon: '??',
                                    slug: 'anniversary-couple-wedding',
                                    description: '寃고샎湲곕뀗?쇱쓣 ?꾪븳 媛먮룞 ?몃옒',
                                    prompt_template: 'Create an emotional Korean song for "{{name}}" celebrating wedding anniversary on {{date}}. Include gratitude and enduring love.'
                                }
                            ]
                        },
                        {
                            id: 6002,
                            name: '媛議?湲곕뀗??,
                            icon: '???????????',
                            slug: 'anniversary-family',
                            parent_id: FIXED_TOP_CATEGORY_MAP.anniversary,
                            items: [
                                {
                                    id: 6201,
                                    name: '遺紐⑤떂 湲곕뀗??,
                                    icon: '??',
                                    slug: 'anniversary-family-parents',
                                    description: '遺紐⑤떂猿?媛먯궗? ?щ옉???꾪븯???몃옒',
                                    prompt_template: 'Create a warm Korean song for "{{name}}" to celebrate parents anniversary on {{date}}. Keep it respectful and sincere.'
                                },
                                {
                                    id: 6202,
                                    name: '媛議??대깽??湲곕뀗',
                                    icon: '??',
                                    slug: 'anniversary-family-event',
                                    description: '媛議깆쓽 ?됰났??異붿뼲???꾪븳 ?몃옒',
                                    prompt_template: 'Create a cheerful Korean family celebration song for "{{name}}" about a special family day on {{date}}. Make it bright and affectionate.'
                                }
                            ]
                        }
                    ]
                },
                brand: {
                    id: FIXED_TOP_CATEGORY_MAP.brand,
                    name: '釉뚮옖?쒖넚',
                    icon: '??',
                    slug: 'brand',
                    subcategories: [
                        {
                            id: 535,
                            name: 'CM??(愿묎퀬?뚯븙)',
                            icon: '??',
                            slug: 'cm-song',
                            parent_id: FIXED_TOP_CATEGORY_MAP.brand,
                            items: [
                                { id: 536, name: '諛앷퀬 寃쎌풄??, icon: '??', slug: 'cm-bright', description: '', category_mode: 'brand', prompt_template: 'A bright, catchy, and energetic commercial song for {{name}} brand. Upbeat pop style, memorable melody, major key. Lyrics should highlight {{name}} positively.' },
                                { id: 537, name: '媛먯꽦?곸씠怨?媛먮룞?곸씤', icon: '??', slug: 'cm-emotional', description: '', category_mode: 'brand', prompt_template: 'A warm, emotional, and touching commercial song for {{name}}. Acoustic guitar or piano based, soft vocals, sincere tone. Focus on trust and connection.' },
                                { id: 538, name: '?꾨??곸씠怨??몃젋?뷀븳', icon: '??', slug: 'cm-trendy', description: '', category_mode: 'brand', prompt_template: 'A modern, trendy, and stylish commercial track for {{name}}. K-pop or synth-pop style, cool beat, sophisticated vibe. Suitable for fashion or tech brands.' }
                            ]
                        },
                        {
                            id: 555,
                            name: '?좉굅/罹좏럹??,
                            icon: '???',
                            slug: '?좉굅罹좏럹??,
                            parent_id: FIXED_TOP_CATEGORY_MAP.brand,
                            items: [
                                { id: 556, name: '?щ쭩李?誘몃옒', icon: '??', slug: '?щ쭩李?誘몃옒', description: '', category_mode: 'brand', prompt_template: 'uplifting, hopeful, orchestral, grand, inspiring, male vocals, anthem style, powerful vivid lyrics about brighter future' },
                                { id: 557, name: '?밸━???먮꼫吏', icon: '??', slug: '?밸━???먮꼫吏', description: '', category_mode: 'brand', prompt_template: 'energetic, pop rock, bright, catchy, motivational, rhythmic, crowd cheering backing vocals, victory theme' }
                            ]
                        },
                        {
                            id: 558,
                            name: '?쒗뭹/?쒕퉬???띾낫',
                            icon: '???',
                            slug: '?쒗뭹?쒕퉬???띾낫',
                            parent_id: FIXED_TOP_CATEGORY_MAP.brand,
                            items: [
                                { id: 559, name: '?뚰겕/誘몃옒吏??, icon: '??', slug: '?뚰겕誘몃옒吏??, description: '', category_mode: 'brand', prompt_template: 'futuristic, synthesizer, electronic, clean, minimal, innovative feeling, tech commercial bgm' },
                                { id: 560, name: '??뀛由??꾨━誘몄뾼', icon: '??', slug: '??뀛由ы봽由щ???, description: '', category_mode: 'brand', prompt_template: 'elegant, classical strings, piano, slow tempo, high-end, sophisticated, luxury brand music' },
                                { id: 561, name: '?좊굹???몄씪', icon: '??', slug: '?좊굹???몄씪', description: '', category_mode: 'brand', prompt_template: 'fast tempo, exciting, discount event, shopping mall, upbeat pop, attention grabbing' }
                            ]
                        },
                        {
                            id: 539,
                            name: '濡쒓퀬??(吏뺢?)',
                            icon: '??',
                            slug: 'logo-song',
                            parent_id: FIXED_TOP_CATEGORY_MAP.brand,
                            items: [
                                { id: 540, name: '吏㏐퀬 媛뺣젹??, icon: '??', slug: 'logo-punchy', description: '', category_mode: 'brand', prompt_template: 'A very short, punchy, and memorable logo sound for {{name}}. High energy, distinct melody, lasting only a few seconds. instant brand recognition.' },
                                { id: 541, name: '遺?쒕윭???섎え??, icon: '??', slug: 'logo-soft', description: '', category_mode: 'brand', prompt_template: 'A soft, harmonious logo jingle for {{name}}. Gentle vocal harmonies, pleasant chord resolution. Welcoming and friendly vibe.' }
                            ]
                        },
                        {
                            id: 542,
                            name: '?ш? (湲곗뾽媛)',
                            icon: '??',
                            slug: 'company-anthem',
                            parent_id: FIXED_TOP_CATEGORY_MAP.brand,
                            items: [
                                { id: 543, name: '?낆옣?섍퀬 ?곴컧??二쇰뒗', icon: '??', slug: 'anthem-grand', description: '', category_mode: 'brand', prompt_template: 'A grand, inspiring orchestral or rock anthem for {{name}} company. Powerful drums, soaring strings/guitars. Lyrics about vision, future, and unity.' },
                                { id: 544, name: '移쒓렐?섍퀬 ?묐룞?곸씤', icon: '??', slug: 'anthem-friendly', description: '', category_mode: 'brand', prompt_template: 'A friendly, mid-tempo pop song about teamwork and collaboration for {{name}}. cheerful whistle or acoustic guitar. Lyrics about working together and happiness.' }
                            ]
                        }
                    ]
                },
                bgm: {
                    id: FIXED_TOP_CATEGORY_MAP.bgm,
                    name: '諛곌꼍?뚯븙',
                    icon: '??',
                    slug: 'bgm',
                    subcategories: [
                        {
                            id: 545,
                            name: '釉뚯씠濡쒓렇 / ?좏뒠釉?,
                            icon: '??',
                            slug: 'bgm-vlog',
                            parent_id: FIXED_TOP_CATEGORY_MAP.bgm,
                            items: [
                                { id: 546, name: '?쇱긽 (Lo-fi)', icon: '??', slug: 'vlog-lofi', description: '', category_mode: 'bgm', prompt_template: 'Relaxing Lo-fi Hip Hop beat for a daily vlog. Chill drums, jazzy piano samples, vinyl crackle. No lyrics, just smooth vibes for {{name}} video.' },
                                { id: 547, name: '?ы뻾 (?몃줈?쇱뺄)', icon: '??', slug: 'vlog-travel', description: '', category_mode: 'bgm', prompt_template: 'Upbeat Tropical House BGM for travel vlog. Steel drums, plucked synth, bright percussion. Energetic and sunny atmosphere for {{name}} video.' },
                                { id: 548, name: '移댄럹 (?ъ쫰)', icon: '??', slug: 'vlog-jazz', description: '', category_mode: 'bgm', prompt_template: 'Soft background Jazz Piano trio for cafe vlog. Light brushes on drums, walking bass, elegant piano improvisation. Sophisticated atmosphere.' }
                            ]
                        },
                        {
                            id: 562,
                            name: '寃뚯엫',
                            icon: '??',
                            slug: '寃뚯엫',
                            parent_id: FIXED_TOP_CATEGORY_MAP.bgm,
                            items: [
                                { id: 563, name: '8鍮꾪듃 ?덊듃濡?, icon: '??', slug: '8鍮꾪듃-?덊듃濡?, description: '', category_mode: 'bgm', prompt_template: '8-bit chiptune, retro game, nintendo style, upbeat, pixel art music, nostalgic' },
                                { id: 564, name: '?먰?吏 紐⑦뿕', icon: '??', slug: '?먰?吏-紐⑦뿕', description: '', category_mode: 'bgm', prompt_template: 'orchestral, fantasy world, adventure, epic, flute, strings, rpg music, wide soundstage' },
                                { id: 565, name: '諛뺤쭊媛??섏튂???꾪닾', icon: '??', slug: '諛뺤쭊媛??섏튂???꾪닾', description: '', category_mode: 'bgm', prompt_template: 'intense, fast tempo, heavy percussion, dramatic, boss fight, action game music, tension' },
                                { id: 566, name: '怨듯룷/誘몄뒪?곕━', icon: '??', slug: '怨듯룷誘몄뒪?곕━', description: '', category_mode: 'bgm', prompt_template: 'eerie, ambient, dark, suspenseful, dissonance, horror game atmosphere, creepy' },
                                { id: 567, name: '?ъ씠踰꾪럱???≪뀡', icon: '??', slug: '?ъ씠踰꾪럱???≪뀡', description: '', category_mode: 'bgm', prompt_template: 'cyberpunk, synthwave, industrial, dark techno, neon city vibe, futuristic action' }
                            ]
                        },
                        {
                            id: 568,
                            name: '諛⑹넚/?ㅽ듃由щ컢',
                            icon: '??',
                            slug: '諛⑹넚?ㅽ듃由щ컢',
                            parent_id: FIXED_TOP_CATEGORY_MAP.bgm,
                            items: [
                                { id: 569, name: '?좏겕???ㅽ봽??, icon: '??', slug: '?좏겕???ㅽ봽??, description: '', category_mode: 'bgm', prompt_template: 'funky, jazz, upbeat, saxophone, bass guitar, show opener, late night show style, groove' },
                                { id: 570, name: '?댁뒪/?뺣낫', icon: '??', slug: '?댁뒪?뺣낫', description: '', category_mode: 'bgm', prompt_template: 'urgent, electronic, breaking news, synth pulse, professional, short, information delivery' },
                                { id: 571, name: '肄붾?/?덈뒫 ?곹솴', icon: '??', slug: '肄붾??덈뒫-?곹솴', description: '', category_mode: 'bgm', prompt_template: 'pizzicato strings, goofy, tuba, lighthearted, funny moments, background music for comedy' },
                                { id: 572, name: '媛먮룞?곸씤 ?명꽣酉?, icon: '??', slug: '媛먮룞?곸씤-?명꽣酉?, description: '', category_mode: 'bgm', prompt_template: 'emotional piano, slow strings, touching, tears, human documentary style, sentimental' }
                            ]
                        },
                        {
                            id: 573,
                            name: '?됱궗/?뚰떚',
                            icon: '??',
                            slug: '?됱궗?뚰떚',
                            parent_id: FIXED_TOP_CATEGORY_MAP.bgm,
                            items: [
                                { id: 574, name: 'EDM ?섏뒪?곕쾶', icon: '??', slug: 'edm-?섏뒪?곕쾶', description: '', category_mode: 'bgm', prompt_template: 'edm, big room house, club, party, bass drop, energetic, crowd pleasing, dance' },
                                { id: 575, name: '?쇱슫吏 諛?, icon: '??', slug: '?쇱슫吏-諛?, description: '', category_mode: 'bgm', prompt_template: 'chillout, downtempo, lo-fi, deep house, atmospheric, background music, cocktail bar' },
                                { id: 576, name: '?⑥뀡???곗썾??, icon: '??', slug: '?⑥뀡???곗썾??, description: '', category_mode: 'bgm', prompt_template: 'minimal techno, rhythmic, stylish, model walk, fashion week, beat focused, cool' }
                            ]
                        },
                        {
                            id: 549,
                            name: '留ㅼ옣 / ?쇰８',
                            icon: '??',
                            slug: 'bgm-store',
                            parent_id: FIXED_TOP_CATEGORY_MAP.bgm,
                            items: [
                                { id: 550, name: '??뀛由?(?쇱슫吏)', icon: '??', slug: 'store-luxury', description: '', category_mode: 'bgm', prompt_template: 'Elegant Lounge music for a luxury store. Soft electronic beats, ambient pads, minimal melody. High-end and exclusive feel for {{name}} space.' },
                                { id: 551, name: '??(?낅퉬??', icon: '??', slug: 'store-pop', description: '', category_mode: 'bgm', prompt_template: 'Top 40 style instrumental Pop for a retail store. Catchy rhythm, bright synths, energetic but not distracting. Good for shopping atmosphere.' }
                            ]
                        },
                        {
                            id: 552,
                            name: '紐낆긽 / ?섎㈃',
                            icon: '??',
                            slug: 'bgm-healing',
                            parent_id: FIXED_TOP_CATEGORY_MAP.bgm,
                            items: [
                                { id: 553, name: '?먯뿰???뚮━', icon: '??', slug: 'healing-nature', description: '', category_mode: 'bgm', prompt_template: 'Ambient music with nature sounds (rain, birds, flowing water). Very slow tempo, soft pads, deep relaxation for {{name}} session.' },
                                { id: 554, name: '源딆? ?섎㈃ (?명???', icon: '??', slug: 'healing-sleep', description: '', category_mode: 'bgm', prompt_template: 'Deep ambient drone music for sleep. Low frequencies, slow evolution, no sudden sounds. Peaceful and dreamy for {{name}}.' }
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

            if (topId === FIXED_TOP_CATEGORY_MAP.kid || topSlug.includes('kid') || topName.includes('?꾩씠')) return 'kid';
            if (topId === FIXED_TOP_CATEGORY_MAP.love || topSlug.includes('love') || topName.includes('?щ옉')) return 'love';
            if (topId === FIXED_TOP_CATEGORY_MAP.family || topSlug.includes('family') || topName.includes('媛議?)) return 'family';
            if (topId === FIXED_TOP_CATEGORY_MAP.friend || topSlug.includes('friend') || topName.includes('移쒓뎄')) return 'friend';
            if (topId === FIXED_TOP_CATEGORY_MAP.healing || topSlug.includes('healing') || topName.includes('?먮쭅')) return 'healing';
            if (topId === FIXED_TOP_CATEGORY_MAP.anniversary || topSlug.includes('anniversary') || topName.includes('湲곕뀗??)) return 'anniversary';
            if (topId === FIXED_TOP_CATEGORY_MAP.brand || topSlug.includes('brand') || topName.includes('釉뚮옖??)) return 'brand';
            if (topId === FIXED_TOP_CATEGORY_MAP.bgm || topSlug.includes('bgm') || topName.includes('諛곌꼍')) return 'bgm';
            return null;
        }

        function ensureCreateTopCategories(data) {
            const categories = Array.isArray(data) ? [...data] : [];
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
                id: Number(node?.id || 0),
                name: node?.name || '移댄뀒怨좊━',
                icon: sanitizeCategoryIcon(node?.icon, node?.name, node?.slug, '??'),
                slug: node?.slug || '',
                description: node?.description || '',
                prompt_template: node?.prompt_template || ''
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
                        const normalizedItems = items.map(mapToItemNode).filter(item => item.id > 0);
                        const fallbackItems = normalizedItems.length > 0 ? normalizedItems : [mapToItemNode(sub)];
                        return {
                            id: Number(sub?.id || 0),
                            name: sub?.name || '遺꾨쪟',
                            icon: sanitizeCategoryIcon(sub?.icon, sub?.name, sub?.slug, '??'),
                            slug: sub?.slug || '',
                            parent_id: Number(sub?.parent_id || top?.id || 0),
                            items: fallbackItems
                        };
                    }).filter(sub => sub.items.length > 0);

                    return {
                        id: Number(top?.id || 0),
                        name: top?.name || '移댄뀒怨좊━',
                        icon: sanitizeCategoryIcon(top?.icon, top?.name, top?.slug, '??'),
                        slug: top?.slug || '',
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
                        const items = grandChildren.map(mapToItemNode).filter(item => item.id > 0);
                        if (items.length > 0) {
                            subcategories.push({
                                id: Number(child?.id || 0),
                                name: child?.name || '遺꾨쪟',
                                icon: sanitizeCategoryIcon(child?.icon, child?.name, child?.slug, '??'),
                                slug: child?.slug || '',
                                parent_id: Number(top?.id || 0),
                                items
                            });
                        }
                    } else {
                        directItems.push(mapToItemNode(child));
                    }
                });

                if (directItems.length > 0) {
                    subcategories.push({
                        id: -Math.abs(Number(top?.id || 0) * 1000 + 1),
                        name: '湲고?',
                        icon: '?',
                        slug: 'misc',
                        parent_id: Number(top?.id || 0),
                        items: directItems
                    });
                }

                // Top itself can be selected if no child exists but has prompt.
                if (subcategories.length === 0 && top?.prompt_template) {
                    subcategories.push({
                        id: -Math.abs(Number(top?.id || 0) * 1000 + 2),
                        name: '湲곕낯',
                        icon: '?',
                        slug: 'default',
                        parent_id: Number(top?.id || 0),
                        items: [mapToItemNode(top)]
                    });
                }

                return {
                    id: Number(top?.id || 0),
                    name: top?.name || '移댄뀒怨좊━',
                    icon: sanitizeCategoryIcon(top?.icon, top?.name, top?.slug, '??'),
                    slug: top?.slug || '',
                    subcategories
                };
            }).filter(top => top.id > 0 && top.subcategories.length > 0);
        }

        function filterThemeCategories(list) {
            const excludedPrefixes = ['situation-', 'emotion-', 'purpose-', 'genre-'];
            return (Array.isArray(list) ? list : []).filter(top => {
                const slug = String(top?.slug || '').toLowerCase();
                const name = String(top?.name || '').toLowerCase();
                if (excludedPrefixes.some(prefix => slug.startsWith(prefix))) return false;
                if (slug.includes('situation') || slug.includes('emotion') || slug.includes('purpose') || slug.includes('genre')) return false;
                if (name.includes('?곹솴') || name.includes('媛먯젙') || name.includes('紐⑹쟻') || name.includes('?λⅤ')) return false;
                return true;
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
                const response = await fetch('/api/categories.php?action=for-frontend');
                const result = await response.json();
                let normalizedTree = [];
                if (result?.success) {
                    normalizedTree = normalizeCategoryTree(result.data);
                }

                // Fallback: if for-frontend is empty/malformed, try flat list endpoint.
                if (normalizedTree.length === 0) {
                    const backupRes = await fetch('/api/categories.php?action=list');
                    const backupJson = await backupRes.json();
                    if (backupJson?.success) {
                        normalizedTree = normalizeCategoryTree(backupJson.data);
                    }
                }

                const filteredTree = dedupeTopCategories(filterThemeCategories(normalizedTree));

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
            const topMap = new Map(categoryData.map(top => [Number(top.id), top]));
            const ordered = FIXED_TOP_CATEGORY_ORDER
                .map(group => topMap.get(FIXED_TOP_CATEGORY_MAP[group]))
                .filter(Boolean);

            // Add any other categories that are not in the fixed order
            const fixedIds = Object.values(FIXED_TOP_CATEGORY_MAP);
            const others = categoryData.filter(c => !fixedIds.includes(Number(c.id)));

            const allOrdered = [...ordered, ...others];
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

            if (nameEl) nameEl.textContent = defaultSelectedCategoryView.name || '移댄뀒怨좊━瑜??좏깮?댁＜?몄슂';
            if (iconEl) iconEl.textContent = defaultSelectedCategoryView.icon || String.fromCodePoint(0x1F3B5);
            if (descEl) descEl.textContent = defaultSelectedCategoryView.desc || '?쇱そ 硫붾돱?먯꽌 ?몃옒 ?뚮쭏瑜??좏깮?댁＜?몄슂.';
            if (promptTemplateEl) promptTemplateEl.value = '';
            if (categoryIdEl) categoryIdEl.value = '';

            document.querySelectorAll('.item-btn').forEach(btn => {
                btn.classList.remove('text-purple-400', 'bg-purple-500/10', 'border', 'border-purple-500/20');
                btn.classList.add('text-zinc-300');
            });

            applyCategoryModeUI('default');
        }

        function setActiveTopCategory(topId, autoSelect = false, clearSelectionOnSwitch = true) {
            activeTopCategoryId = Number(topId);
            renderCategorySidebar();
            if (clearSelectionOnSwitch && !autoSelect) {
                clearSelectedCategorySelection();
            }
            if (!autoSelect) return;
            const top = getActiveTopCategory();
            const firstItem = getFirstSelectableItem(top);
            if (firstItem) {
                selectCategory(firstItem);
            }
        }

        function renderCategorySidebar() {
            const container = document.getElementById('categoryListContainer');
            const activeTop = getActiveTopCategory();
            if (!activeTop) {
                container.innerHTML = '<div class="text-zinc-500 text-base">?좏깮 媛?ν븳 ?뚮쭏媛 ?놁뒿?덈떎.</div>';
                return;
            }
            const orderedTopCategories = getOrderedTopCategories();

            const searchKeyword = categorySearchTerm.trim().toLowerCase();
            const sections = (activeTop.subcategories || []).map(sub => {
                const filteredItems = (sub.items || []).filter(item => {
                    if (!searchKeyword) return true;
                    const target = `${item.name || ''} ${item.description || ''}`.toLowerCase();
                    return target.includes(searchKeyword);
                });
                if (filteredItems.length === 0) return '';
                return `
        <div class="group">
            <div class="flex items-center gap-2 px-3 py-2.5 text-lg text-zinc-100 font-bold">
                <span class="opacity-70 text-xl">${sanitizeCategoryIcon(sub.icon, sub.name, sub.slug, '??')}</span> ${sub.name}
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
                    ?곸쐞 移댄뀒怨좊━: <span id="categoryTopCategoryLabel" class="text-zinc-300 font-semibold"></span>
                </div>
                <div class="relative">
                    <input id="categorySearchInput" type="text"
                        placeholder="?뚮쭏/?곹솴 寃??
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
                topCategoryLabel.textContent = `${sanitizeCategoryIcon(activeTop.icon, activeTop.name, activeTop.slug, '??')} ${activeTop.name || '?좏깮 ????}`;
            }
            if (topCategoryButtons) {
                topCategoryButtons.innerHTML = orderedTopCategories.map(top => {
                    const topId = Number(top.id || 0);
                    const isActive = Number(activeTop.id || 0) === topId;
                    const label = `${sanitizeCategoryIcon(top.icon, top.name, top.slug, '??')} ${top.name || '移댄뀒怨좊━'}`;
                    return `
                <button type="button"
                    onclick="setActiveTopCategory(${topId}, false)"
                    class="px-3 py-2 rounded-xl text-xs font-semibold border transition truncate leading-tight ${isActive ? 'text-white bg-purple-600/20 border-purple-500/40' : 'text-zinc-300 bg-zinc-800/60 border-zinc-700/60 hover:border-purple-500/40 hover:text-white'}">
                    ${escapeHtmlText(label)}
                </button>
                `;
                }).join('');
            }
            if (searchInput && searchInput.value !== categorySearchTerm) {
                searchInput.value = categorySearchTerm;
            }
            if (sectionWrap) {
                sectionWrap.innerHTML = sections || '<div class="text-sm text-zinc-500 px-2 py-6 text-center">寃??寃곌낵媛 ?놁뒿?덈떎.</div>';
            }

            if (selectedCategoryItem && selectedCategoryItem.id) {
                const activeBtn = document.getElementById(`cat-item-${selectedCategoryItem.id}`);
                if (activeBtn) {
                    activeBtn.classList.add('text-purple-400', 'bg-purple-500/10', 'border', 'border-purple-500/20');
                    activeBtn.classList.remove('text-zinc-300');
                }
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
                topName.includes('釉뚮옖??) ||
                itemName.includes('釉뚮옖??) ||
                itemSlug.includes('brand')
            ) {
                return 'brand';
            }
            if (
                topId === BGM_TOP_ID ||
                topName.includes('bgm') ||
                topName.includes('諛곌꼍') ||
                topName.includes('instrumental') ||
                itemName.includes('bgm') ||
                itemName.includes('諛곌꼍') ||
                itemSlug.includes('bgm')
            ) {
                return 'bgm';
            }
            return 'default';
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
                if (nameLabel) nameLabel.innerHTML = '釉뚮옖?쒕챸 <span class="text-purple-400">*</span>';
                if (nameInput) nameInput.placeholder = '釉뚮옖?쒕챸 ?낅젰';
                if (nameHint) nameHint.textContent = '釉뚮옖?쒖쓽 ?뺤껜?깆쓣 ?댁쓣 ?대쫫???낅젰??二쇱꽭??';
                if (modeDetailWrap) modeDetailWrap.classList.remove('hidden');
                if (modeDetailLabel) modeDetailLabel.textContent = '?꾨떖 硫붿떆吏/釉뚮옖???댁슜';
                if (modeDetailInput) modeDetailInput.placeholder = '釉뚮옖???뚭컻, ?源?怨좉컼, ?щ줈嫄? 媛뺤“??媛移섎? ?곸뼱二쇱꽭??';
                if (modeDetailHint) modeDetailHint.textContent = '釉뚮옖?쒖넚? 釉뚮옖?쒕챸怨??꾨떖 ?댁슜??媛?ъ? 援ъ꽦??媛뺥븯寃?諛섏쁺?⑸땲??';
                if (voiceCard) voiceCard.classList.remove('hidden');
                if (languageCard) languageCard.classList.remove('hidden');
                if (bgmNotice) bgmNotice.classList.add('hidden');
                return;
            }

            if (mode === 'bgm') {
                if (nameLabel) nameLabel.innerHTML = 'BGM ?쒕ぉ/?ъ슜 紐⑹쟻 <span class="text-purple-400">*</span>';
                if (nameInput) nameInput.placeholder = '?? 移댄럹 釉뚯씠濡쒓렇 ?ㅽ봽??;
                if (nameHint) nameHint.textContent = '?대뼡 ?λ㈃?먯꽌 ?ъ슜??諛곌꼍?뚯븙?몄? 吏㏐퀬 紐낇솗?섍쾶 ?낅젰??二쇱꽭??';
                if (modeDetailWrap) modeDetailWrap.classList.remove('hidden');
                if (modeDetailLabel) modeDetailLabel.textContent = '遺꾩쐞湲??쒗룷/?낃린';
                if (modeDetailInput) modeDetailInput.placeholder = '?? ?곕쑜?섍퀬 ?ш렐???쇱븘?? 90 BPM, 濡쒗뙆??媛먯꽦';
                if (modeDetailHint) modeDetailHint.textContent = 'BGM? 蹂댁뺄/?몄뼱 ?놁씠 湲곗븙怨≪쑝濡??앹꽦?⑸땲??';
                if (voiceCard) voiceCard.classList.add('hidden');
                if (languageCard) languageCard.classList.add('hidden');
                if (bgmNotice) bgmNotice.classList.remove('hidden');
                return;
            }

            // default mode
            if (nameLabel) nameLabel.innerHTML = '二쇱씤怨??대쫫 <span class="text-purple-400">*</span>';
            if (nameInput) nameInput.placeholder = '?? 吏??;
            if (nameHint) nameHint.textContent = '?몃옒??以묒떖 ?몃Ъ ?대쫫???낅젰?섏꽭??';
            if (modeDetailWrap) modeDetailWrap.classList.remove('hidden');
            if (modeDetailLabel) modeDetailLabel.textContent = '湲곕뀗???곹솴 ?ㅼ썙??(?좏깮)';
            if (modeDetailInput) modeDetailInput.placeholder = '?? ?꾨쭏 ?앹씪, 寃고샎 10二쇰뀈, 議몄뾽??異뺥븯';
            if (modeDetailHint) modeDetailHint.textContent = '湲곕뀗?셋룰?怨꽷룹썝?섎뒗 遺꾩쐞湲곕? 吏㏐쾶 ?곸쑝硫??뺥솗?꾧? ?믪븘吏묐땲??';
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
            document.getElementById('selectedCategoryDesc').textContent = item.description || '?좏깮?섏떊 ?뚮쭏濡??몃옒瑜?援ъ꽦?⑸땲??';
            document.getElementById('selectedPromptTemplate').value = item.prompt_template || '';
            document.getElementById('selectedCategoryId').value = item.id;

            // Highlight Active button in sidebar
            document.querySelectorAll('.item-btn').forEach(btn => {
                btn.classList.remove('text-purple-400', 'bg-purple-500/10', 'border', 'border-purple-500/20');
                btn.classList.add('text-zinc-300');
            });
            const activeBtn = document.getElementById(`cat-item-${item.id}`);
            if (activeBtn) {
                activeBtn.classList.add('text-purple-400', 'bg-purple-500/10', 'border', 'border-purple-500/20');
                activeBtn.classList.remove('text-zinc-300');
            }

            closeCategorySidebarAfterSelect();
        }

        function quickSelectCategory(group) {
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
                }
            }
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
                if (!sidebar.classList.contains('translate-x-0')) {
                    sidebar.classList.add('translate-x-[-100%]');
                }
                if (overlay) overlay.classList.add('opacity-0', 'pointer-events-none');
                if (expandBtn) expandBtn.classList.add('opacity-0', 'pointer-events-none');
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
                } else {
                    sidebar.classList.add('translate-x-0');
                    sidebar.classList.remove('translate-x-[-100%]');
                    overlay.classList.remove('opacity-0', 'pointer-events-none');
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

            const examples = ["?? 吏??, "?? ?꾨쭏 ?앹씪 異뺥븯", "?? ?섏뿰 寃고샎 1二쇰뀈"];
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
            if (diff < 60) return '諛⑷툑 ??;
            if (diff < 3600) return `${Math.floor(diff / 60)}遺???;
            if (diff < 86400) return `${Math.floor(diff / 3600)}?쒓컙 ??;
            if (diff < 604800) return `${Math.floor(diff / 86400)}????;
            return date.toLocaleDateString('ko-KR');
        }

        function normalizeResultSongs(statusData) {
            if (Array.isArray(statusData?.songs) && statusData.songs.length > 0) {
                return statusData.songs.map(song => ({
                    title: song.title || statusData.title || '?앹꽦???몃옒',
                    audio_url: song.audio_url || song.stream_url || '',
                    stream_url: song.stream_url || song.audio_url || '',
                    image_url: song.image_url || statusData.image_url || '',
                    lyrics: song.lyrics || statusData.lyrics || '',
                    duration: song.duration || statusData.duration || 0,
                    style: song.style || statusData.style || 'Korean Ballad'
                }));
            }

            return [{
                title: statusData.title || '?앹꽦???몃옒',
                audio_url: statusData.audio_url || statusData.stream_url || '',
                stream_url: statusData.stream_url || statusData.audio_url || '',
                image_url: statusData.image_url || '',
                lyrics: statusData.lyrics || '',
                duration: statusData.duration || 0,
                style: statusData.style || 'Korean Ballad'
            }];
        }

        let resultSongsCache = [];
        let resultActiveIndex = 0;

        function renderResultSongTabs(songs) {
            const tabs = document.getElementById('resultSongTabs');
            if (!tabs) return;

            if (!Array.isArray(songs) || songs.length <= 1) {
                tabs.classList.add('hidden');
                tabs.innerHTML = '';
                return;
            }

            tabs.classList.remove('hidden');
            tabs.innerHTML = songs.map((song, index) => {
                const isActive = index === resultActiveIndex;
                return `
                    <button type="button"
                        data-song-index="${index}"
                        class="result-song-tab px-3 py-2 rounded-xl text-sm font-semibold border transition ${isActive ? 'bg-purple-600/20 border-purple-500/60 text-white' : 'bg-zinc-800/70 border-zinc-700/70 text-zinc-300 hover:border-purple-500/40 hover:text-white'}">
                        ${escapeHtml(song.title || `?몃옒 ${index + 1}`)}
                    </button>
                `;
            }).join('');

            tabs.querySelectorAll('.result-song-tab').forEach(btn => {
                btn.addEventListener('click', () => {
                    const nextIndex = Number(btn.dataset.songIndex || 0);
                    applyResultSong(nextIndex);
                });
            });
        }

        function updateResultCategoryChips(song) {
            const categoryWrap = document.getElementById('resultCategory');
            if (!categoryWrap) return;

            const selectedCategory = document.getElementById('selectedCategoryName')?.textContent?.trim() || '';
            const style = String(song?.style || '').trim();
            const styleParts = style
                ? style.split(',').map(part => part.trim()).filter(Boolean).slice(0, 3)
                : [];

            const chips = [];
            if (selectedCategory && selectedCategory !== '移댄뀒怨좊━瑜??좏깮?댁＜?몄슂') {
                chips.push(`<span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-purple-500/15 border border-purple-500/30 text-purple-200">${escapeHtml(selectedCategory)}</span>`);
            }
            styleParts.forEach(part => {
                chips.push(`<span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-pink-500/12 border border-pink-400/30 text-pink-200">${escapeHtml(part)}</span>`);
            });

            categoryWrap.innerHTML = chips.join('');
        }

        function buildDownloadFilename(song) {
            const baseTitle = String(song?.title || 'omu-song')
                .replace(/[\\/:*?"<>|]+/g, ' ')
                .trim();
            return `${baseTitle || 'omu-song'}.mp3`;
        }

        function resolveDownloadUrlForModal(song) {
            if (typeof globalPlayer !== 'undefined' && typeof globalPlayer.resolveDownloadUrl === 'function') {
                const resolvedByPlayer = globalPlayer.resolveDownloadUrl(song);
                if (resolvedByPlayer && String(resolvedByPlayer).trim() !== '') {
                    return resolvedByPlayer;
                }
            }
            const id = song?.id ?? song?.song_id ?? null;
            if (id !== null && id !== undefined && String(id).trim() !== '') {
                return `/api/songs.php?action=download&id=${encodeURIComponent(String(id))}`;
            }
            return song?.download_url || song?.audio_url || song?.stream_url || '#';
        }

        function applyResultSong(index) {
            if (!Array.isArray(resultSongsCache) || resultSongsCache.length === 0) return;
            const safeIndex = Math.max(0, Math.min(index, resultSongsCache.length - 1));
            resultActiveIndex = safeIndex;
            const song = resultSongsCache[safeIndex];

            const resultTitle = document.getElementById('resultTitle');
            const resultDownload = document.getElementById('resultDownload');
            const resultLyrics = document.getElementById('resultLyrics');
            const lyricsContainer = document.getElementById('lyricsContainer');
            const resultImage = document.getElementById('resultImage');
            const resultPlaceholder = document.getElementById('resultPlaceholder');

            if (resultTitle) resultTitle.textContent = song.title || '?몃옒 ?앹꽦 ?꾨즺';
            if (resultDownload) {
                resultDownload.href = resolveDownloadUrlForModal(song);
                resultDownload.setAttribute('download', buildDownloadFilename(song));
            }

            if (lyricsContainer && resultLyrics) {
                if (song.lyrics && String(song.lyrics).trim()) {
                    resultLyrics.textContent = song.lyrics;
                    lyricsContainer.classList.remove('hidden');
                } else {
                    lyricsContainer.classList.add('hidden');
                }
            }

            if (resultImage && resultPlaceholder) {
                if (song.image_url) {
                    resultImage.src = song.image_url;
                    resultImage.classList.remove('hidden');
                    resultPlaceholder.classList.add('hidden');
                } else {
                    resultImage.classList.add('hidden');
                    resultPlaceholder.classList.remove('hidden');
                }
            }

            updateResultCategoryChips(song);
            renderResultSongTabs(resultSongsCache);
        }

        const generateFormEl = document.getElementById('generateForm');
        if (generateFormEl) {
            generateFormEl.addEventListener('submit', async function (e) {
                e.preventDefault();

                const name = document.getElementById('nameInput')?.value?.trim() || '';
                const categoryId = document.getElementById('selectedCategoryId')?.value || '';
                const categoryMode = document.getElementById('selectedCategoryMode')?.value || 'default';
                const additionalPrompt = document.getElementById('additionalPromptInput')?.value?.trim() || '';

                if (!name) {
                    alert(categoryMode === 'brand' ? '釉뚮옖?쒕챸???낅젰?댁＜?몄슂.' : '?대쫫/?ъ슜 紐⑹쟻???낅젰?댁＜?몄슂.');
                    return;
                }
                if (!categoryId) {
                    alert('?쇱そ 硫붾돱?먯꽌 ?뚮쭏瑜??좏깮?댁＜?몄슂.');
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
                    if (!data.success) throw new Error(data.error || '?앹꽦 ?붿껌???ㅽ뙣?덉뒿?덈떎.');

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
                    if (statusData.status === 'complete' && statusData.success) {
                        showResult(statusData);
                        return;
                    }
                    if (statusData.status === 'failed') {
                        throw new Error(statusData.error || '?앹꽦 ?ㅽ뙣');
                    }
                } catch (err) {
                    console.error('Polling error:', err);
                    if (String(err.message || '').includes('?ㅽ뙣') || String(err.message || '').toLowerCase().includes('failed')) {
                        closeLoadingModal();
                        document.getElementById('errorMessage').textContent = err.message;
                        document.getElementById('errorModal').classList.remove('hidden');
                        document.getElementById('generateBtn').disabled = false;
                        return;
                    }
                }
            }

            closeLoadingModal();
            alert('?앹꽦 ?쒓컙??湲몄뼱吏怨??덉뒿?덈떎. ?쇱씠釉뚮윭由ъ뿉???좎떆 ???뺤씤?댁＜?몄슂.');
            document.getElementById('generateBtn').disabled = false;
        }

        function showResult(statusData) {
            closeLoadingModal();
            const generateBtn = document.getElementById('generateBtn');
            if (generateBtn) generateBtn.disabled = false;

            if (statusData.status === 'failed') {
                document.getElementById('errorMessage').textContent = statusData.error || '?앹꽦???ㅽ뙣?덉뒿?덈떎.';
                document.getElementById('errorModal').classList.remove('hidden');
                return;
            }

            resultSongsCache = normalizeResultSongs(statusData);
            resultActiveIndex = 0;
            applyResultSong(0);
            document.getElementById('resultModal').classList.remove('hidden');

            const currentSong = resultSongsCache[0] || {};
            showToast('?뚯븙 ?앹꽦 ?꾨즺!', (currentSong.title || statusData.title || '?몃옒') + '媛 ?꾩꽦?섏뿀?듬땲??');

            if (typeof globalPlayer !== 'undefined') {
                globalPlayer.play({
                    title: currentSong.title || statusData.title || '?앹꽦???몃옒',
                    audio_url: currentSong.audio_url || currentSong.stream_url || statusData.audio_url || statusData.stream_url,
                    id: currentSong.id ?? currentSong.song_id ?? statusData.id ?? statusData.song_id ?? null,
                    song_id: currentSong.song_id ?? currentSong.id ?? statusData.song_id ?? statusData.id ?? null,
                    download_url: currentSong.download_url || statusData.download_url || '',
                    artist: 'OMU Studio'
                });
            }
            if (typeof loadRecentSongs === 'function') loadRecentSongs();
        }

        function showToast(title, message) {
            const t = document.createElement('div');
            t.className = 'fixed top-4 right-4 z-[200] bg-zinc-900 border border-purple-500/50 rounded-2xl p-4 shadow-2xl shadow-purple-500/20 animate-slide-up max-w-sm';
            t.innerHTML = `
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-purple-500 to-pink-500 flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-bold text-sm">${escapeHtml(title)}</p>
                        <p class="text-xs text-zinc-400 mt-1">${escapeHtml(message)}</p>
                    </div>
                    <button onclick="this.closest('div.fixed').remove()" class="text-zinc-500 hover:text-white">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            `;
            document.body.appendChild(t);
            setTimeout(() => {
                t.style.opacity = '0';
                t.style.transition = 'opacity 0.5s';
                setTimeout(() => t.remove(), 500);
            }, 8000);
        }

        if (typeof MusicTaskManager !== 'undefined') {
            MusicTaskManager.onComplete((statusData) => { showResult(statusData); });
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
        function closeResultModal() {
            document.getElementById('resultModal')?.classList.add('hidden');
        }
        function closeErrorModal() { document.getElementById('errorModal')?.classList.add('hidden'); }

        function resetForm() {
            const nameInput = document.getElementById('nameInput');
            const addPrompt = document.getElementById('additionalPromptInput');
            if (nameInput) nameInput.value = '';
            if (addPrompt) addPrompt.value = '';
            if (nameInput) nameInput.focus();
        }

        function openLyricsInfoModal(song) {
            if (!song) return;

            document.getElementById('lyricsInfoModal')?.classList.remove('hidden');
            document.getElementById('lyricsInfoTitle').textContent = song.title || '?쒕ぉ ?놁쓬';
            document.getElementById('lyricsInfoStyle').textContent = song.style || 'Korean Ballad';
            document.getElementById('lyricsInfoDate').textContent = formatTimeAgo(song.created_at);
            document.getElementById('lyricsInfoText').textContent = song.lyrics || '媛?ш? ?놁뒿?덈떎.';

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
