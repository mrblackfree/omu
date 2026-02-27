-- Add situation/emotion/purpose categories for new creation flows.
-- Safe to run multiple times.

START TRANSACTION;

-- situation categories
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 9000, NULL, '일상', 'situation-daily', '🏠', '', NULL, 'top', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 9000 OR slug = 'situation-daily');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 9100, 9000, '아침/출근', 'situation-daily-morning', '☀️', '', NULL, 'sub', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 9100 OR slug = 'situation-daily-morning');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 9101, 9100, '기상 에너지', 'situation-morning-energy', '⚡', '활기찬 하루 시작', 'Upbeat morning pop with bright chords and energetic rhythm for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 9101 OR slug = 'situation-morning-energy');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 9102, 9100, '출근길 그루브', 'situation-commute-groove', '🚇', '리듬감 있는 출근 길', 'Smooth city commute groove with steady beat and light synths for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 9102 OR slug = 'situation-commute-groove');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 9200, 9000, '밤/휴식', 'situation-daily-night', '🌙', '', NULL, 'sub', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 9200 OR slug = 'situation-daily-night');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 9201, 9200, '하루 마무리', 'situation-day-close', '✨', '잔잔한 저녁', 'Soft evening chill with warm pads and gentle melody for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 9201 OR slug = 'situation-day-close');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 9202, 9200, '야간 드라이브', 'situation-night-drive', '🚗', '밤거리 감성', 'Night drive synthwave with mellow bass and glowing atmosphere for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 9202 OR slug = 'situation-night-drive');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 9300, 9000, '공부/집중', 'situation-daily-focus', '📚', '', NULL, 'sub', 3, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 9300 OR slug = 'situation-daily-focus');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 9301, 9300, '집중 모드', 'situation-focus-mode', '🎧', '몰입을 돕는 집중 음악', 'Minimal focus music with steady pulse and low distraction for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 9301 OR slug = 'situation-focus-mode');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 9302, 9300, '독서/사색', 'situation-reading-thoughts', '📖', '사색적인 무드', 'Reflective ambient track with soft piano and airy textures for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 9302 OR slug = 'situation-reading-thoughts');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 10000, NULL, '여행/장소', 'situation-travel', '🧳', '', NULL, 'top', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 10000 OR slug = 'situation-travel');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 10100, 10000, '도시', 'situation-travel-city', '🌆', '', NULL, 'sub', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 10100 OR slug = 'situation-travel-city');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 10101, 10100, '도시 야경', 'situation-city-night', '🌃', '네온과 불빛', 'Urban night vibe with modern synths and deep groove for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 10101 OR slug = 'situation-city-night');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 10102, 10100, '카페 거리', 'situation-cafe-street', '☕', '감각적인 스트리트', 'Stylish cafe street jazz-pop with light percussion for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 10102 OR slug = 'situation-cafe-street');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 10200, 10000, '자연', 'situation-travel-nature', '🏞️', '', NULL, 'sub', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 10200 OR slug = 'situation-travel-nature');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 10201, 10200, '바다', 'situation-sea-breeze', '🌊', '시원한 바다 풍경', 'Breezy coastal acoustic track with airy guitars for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 10201 OR slug = 'situation-sea-breeze');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 10202, 10200, '산/숲', 'situation-forest', '🌲', '푸른 숲의 여유', 'Peaceful forest ambient with soft flutes and natural textures for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 10202 OR slug = 'situation-forest');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 10300, 10000, '드라이브', 'situation-travel-drive', '🛣️', '', NULL, 'sub', 3, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 10300 OR slug = 'situation-travel-drive');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 10301, 10300, '고속도로', 'situation-highway', '🏎️', '속도감 있는 드라이브', 'Energetic driving beat with pulsing bass and dynamic rhythm for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 10301 OR slug = 'situation-highway');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 10302, 10300, '해안도로', 'situation-coastal-drive', '🌅', '노을 감성', 'Sunset coastal drive with chill electronic and warm guitars for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 10302 OR slug = 'situation-coastal-drive');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 11000, NULL, '관계/모임', 'situation-relationship', '🤝', '', NULL, 'top', 3, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 11000 OR slug = 'situation-relationship');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 11100, 11000, '친구 모임', 'situation-friends', '🧑‍🤝‍🧑', '', NULL, 'sub', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 11100 OR slug = 'situation-friends');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 11101, 11100, '우정 파티', 'situation-friend-party', '🎈', '즐거운 모임', 'Happy friendship anthem with upbeat pop rhythm for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 11101 OR slug = 'situation-friend-party');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 11102, 11100, '추억 나눔', 'situation-memory-share', '📸', '회상하는 순간', 'Warm nostalgic pop ballad about shared memories for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 11102 OR slug = 'situation-memory-share');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 11200, 11000, '연인 데이트', 'situation-couple-date', '💑', '', NULL, 'sub', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 11200 OR slug = 'situation-couple-date');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 11201, 11200, '달콤 데이트', 'situation-sweet-date', '🍓', '설레는 데이트', 'Sweet romantic track with gentle melody for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 11201 OR slug = 'situation-sweet-date');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 11202, 11200, '고백의 순간', 'situation-confession', '💌', '진심을 전하는', 'Tender confession song with soft piano and heartfelt lyrics for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 11202 OR slug = 'situation-confession');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 11300, 11000, '가족 시간', 'situation-family-time', '👨‍👩‍👧‍👦', '', NULL, 'sub', 3, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 11300 OR slug = 'situation-family-time');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 11301, 11300, '가족 나들이', 'situation-family-picnic', '🧺', '함께하는 하루', 'Cheerful family day song with bright acoustic vibe for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 11301 OR slug = 'situation-family-picnic');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 11302, 11300, '집의 온기', 'situation-home-warmth', '🏡', '따뜻한 집', 'Warm homey ballad with gentle strings for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 11302 OR slug = 'situation-home-warmth');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 12000, NULL, '행사/이벤트', 'situation-event', '🎉', '', NULL, 'top', 4, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 12000 OR slug = 'situation-event');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 12100, 12000, '생일 파티', 'situation-birthday', '🎂', '', NULL, 'sub', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 12100 OR slug = 'situation-birthday');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 12101, 12100, '생일 축하', 'situation-birthday-cheer', '🥳', '축하 메시지', 'Festive birthday song with catchy hook for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 12101 OR slug = 'situation-birthday-cheer');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 12102, 12100, '깜짝 이벤트', 'situation-surprise-party', '🎁', '놀라움 가득', 'Playful surprise party music with sparkling vibe for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 12102 OR slug = 'situation-surprise-party');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 12200, 12000, '졸업/입학', 'situation-graduation', '🎓', '', NULL, 'sub', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 12200 OR slug = 'situation-graduation');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 12201, 12200, '졸업 축하', 'situation-graduation-cheer', '🌟', '새 출발', 'Inspiring graduation song with uplifting chorus for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 12201 OR slug = 'situation-graduation-cheer');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 12202, 12200, '입학 응원', 'situation-school-start', '📚', '새 학기', 'Encouraging school start song with bright rhythm for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 12202 OR slug = 'situation-school-start');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 12300, 12000, '결혼식', 'situation-wedding', '💍', '', NULL, 'sub', 3, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 12300 OR slug = 'situation-wedding');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 12301, 12300, '웨딩 행진', 'situation-wedding-march', '👰', '로맨틱 웨딩', 'Elegant wedding march with strings and piano for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 12301 OR slug = 'situation-wedding-march');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 12302, 12300, '축가', 'situation-wedding-song', '🎤', '사랑의 축복', 'Heartfelt wedding congratulation song for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 12302 OR slug = 'situation-wedding-song');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 13000, NULL, '계절/날씨', 'situation-season', '🌦️', '', NULL, 'top', 5, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 13000 OR slug = 'situation-season');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 13100, 13000, '봄', 'situation-spring', '🌸', '', NULL, 'sub', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 13100 OR slug = 'situation-spring');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 13101, 13100, '봄바람', 'situation-spring-breeze', '🌷', '따뜻한 봄', 'Light spring pop with fresh melody for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 13101 OR slug = 'situation-spring-breeze');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 13102, 13100, '벚꽃길', 'situation-cherry-road', '🌸', '설레는 산책', 'Cherry blossom stroll song with soft acoustic guitar for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 13102 OR slug = 'situation-cherry-road');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 13200, 13000, '여름', 'situation-summer', '🌞', '', NULL, 'sub', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 13200 OR slug = 'situation-summer');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 13201, 13200, '한여름', 'situation-midsummer', '🏖️', '시원한 여름', 'Bright summer dance track with tropical elements for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 13201 OR slug = 'situation-midsummer');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 13202, 13200, '밤바다', 'situation-summer-night-sea', '🌊', '시원한 밤', 'Cool summer night groove with smooth synths for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 13202 OR slug = 'situation-summer-night-sea');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 13300, 13000, '가을', 'situation-autumn', '🍁', '', NULL, 'sub', 3, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 13300 OR slug = 'situation-autumn');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 13301, 13300, '가을 감성', 'situation-autumn-mood', '🍂', '쓸쓸한 가을', 'Autumn ballad with mellow piano and warm strings for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 13301 OR slug = 'situation-autumn-mood');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 13302, 13300, '비 오는 날', 'situation-rainy-day', '🌧️', '잔잔한 비', 'Rainy day lo-fi with soft drums and gentle keys for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 13302 OR slug = 'situation-rainy-day');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 13400, 13000, '겨울', 'situation-winter', '❄️', '', NULL, 'sub', 4, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 13400 OR slug = 'situation-winter');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 13401, 13400, '첫눈', 'situation-first-snow', '☃️', '설레는 겨울', 'Winter romance song with sparkling bells for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 13401 OR slug = 'situation-first-snow');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 13402, 13400, '따뜻한 난로', 'situation-warm-fire', '🔥', '포근한 휴식', 'Cozy winter ambient with warm pads and soft melody for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 13402 OR slug = 'situation-warm-fire');

-- emotion categories
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 20000, NULL, '기쁨/행복', 'emotion-joy', '😊', '', NULL, 'top', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 20000 OR slug = 'emotion-joy');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 20100, 20000, '활기/축제', 'emotion-joy-fest', '🎉', '', NULL, 'sub', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 20100 OR slug = 'emotion-joy-fest');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 20101, 20100, '환희의 순간', 'emotion-joy-burst', '✨', '터지는 기쁨', 'Explosive joyful anthem with bright chorus for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 20101 OR slug = 'emotion-joy-burst');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 20102, 20100, '댄스 플로어', 'emotion-joy-dance', '💃', '신나는 에너지', 'High-energy dance pop with infectious groove for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 20102 OR slug = 'emotion-joy-dance');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 20200, 20000, '따뜻한 행복', 'emotion-joy-warm', '☀️', '', NULL, 'sub', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 20200 OR slug = 'emotion-joy-warm');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 20201, 20200, '포근한 미소', 'emotion-warm-smile', '😊', '잔잔한 행복', 'Warm mid-tempo song with cozy chords for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 20201 OR slug = 'emotion-warm-smile');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 20202, 20200, '소소한 행복', 'emotion-small-happy', '🌼', '일상의 행복', 'Gentle acoustic pop celebrating small happiness for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 20202 OR slug = 'emotion-small-happy');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 21000, NULL, '설렘/사랑', 'emotion-love', '💖', '', NULL, 'top', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 21000 OR slug = 'emotion-love');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 21100, 21000, '설렘', 'emotion-flutter', '💗', '', NULL, 'sub', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 21100 OR slug = 'emotion-flutter');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 21101, 21100, '두근거림', 'emotion-flutter-heart', '💓', '심장 두근', 'Romantic upbeat pop with sparkling synths for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 21101 OR slug = 'emotion-flutter-heart');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 21102, 21100, '첫 만남', 'emotion-first-meet', '🤝', '처음의 설렘', 'Soft dreamy track capturing first meeting excitement for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 21102 OR slug = 'emotion-first-meet');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 21200, 21000, '로맨틱', 'emotion-romantic', '🌹', '', NULL, 'sub', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 21200 OR slug = 'emotion-romantic');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 21201, 21200, '달콤한 사랑', 'emotion-sweet-love', '🍓', '달콤한 무드', 'Sweet love song with gentle melody for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 21201 OR slug = 'emotion-sweet-love');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 21202, 21200, '로맨틱 저녁', 'emotion-romantic-night', '🕯️', '로맨틱한 밤', 'Smooth R&B ballad for a romantic evening for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 21202 OR slug = 'emotion-romantic-night');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 22000, NULL, '슬픔/이별', 'emotion-sadness', '😢', '', NULL, 'top', 3, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 22000 OR slug = 'emotion-sadness');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 22100, 22000, '그리움', 'emotion-longing', '🥀', '', NULL, 'sub', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 22100 OR slug = 'emotion-longing');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 22101, 22100, '그리운 사람', 'emotion-missing-you', '🌧️', '그리움의 감정', 'Melancholic ballad with soft piano for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 22101 OR slug = 'emotion-missing-you');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 22102, 22100, '추억의 방', 'emotion-memory-room', '📼', '추억 회상', 'Nostalgic slow song with warm strings for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 22102 OR slug = 'emotion-memory-room');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 22200, 22000, '이별', 'emotion-breakup', '💔', '', NULL, 'sub', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 22200 OR slug = 'emotion-breakup');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 22201, 22200, '헤어짐', 'emotion-goodbye', '🥲', '이별의 순간', 'Heartbreak ballad with emotional vocals for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 22201 OR slug = 'emotion-goodbye');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 22202, 22200, '눈물', 'emotion-tears', '😭', '눈물 가득', 'Sad piano-led song with deep emotion for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 22202 OR slug = 'emotion-tears');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 23000, NULL, '위로/치유', 'emotion-comfort', '🕊️', '', NULL, 'top', 4, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 23000 OR slug = 'emotion-comfort');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 23100, 23000, '위로', 'emotion-comfort', '🤗', '', NULL, 'sub', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 23100 OR slug = 'emotion-comfort');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 23101, 23100, '따뜻한 위로', 'emotion-warm-comfort', '☕', '마음을 감싸는', 'Comforting song with gentle guitar and soft vocals for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 23101 OR slug = 'emotion-warm-comfort');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 23102, 23100, '어깨 기대기', 'emotion-shoulder', '🫶', '곁을 지키는', 'Soothing mid-tempo track offering support for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 23102 OR slug = 'emotion-shoulder');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 23200, 23000, '치유', 'emotion-healing', '🌿', '', NULL, 'sub', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 23200 OR slug = 'emotion-healing');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 23201, 23200, '마음 회복', 'emotion-recover', '🍀', '회복의 시간', 'Healing ambient with calm pads and airy melody for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 23201 OR slug = 'emotion-recover');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 23202, 23200, '잔잔한 숨', 'emotion-breath', '🌬️', '깊은 호흡', 'Minimal meditative piece with slow pulse for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 23202 OR slug = 'emotion-breath');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 24000, NULL, '긴장/분노', 'emotion-tension', '🔥', '', NULL, 'top', 5, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 24000 OR slug = 'emotion-tension');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 24100, 24000, '분노', 'emotion-anger', '⚡', '', NULL, 'sub', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 24100 OR slug = 'emotion-anger');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 24101, 24100, '폭발하는 감정', 'emotion-rage', '💥', '강렬한 분노', 'Aggressive rock/hip-hop hybrid with heavy drums for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 24101 OR slug = 'emotion-rage');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 24102, 24100, '강렬한 분노', 'emotion-intense-anger', '🔥', '끓어오르는 에너지', 'Intense cinematic tension with sharp stabs for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 24102 OR slug = 'emotion-intense-anger');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 24200, 24000, '불안/긴장', 'emotion-anxiety', '😬', '', NULL, 'sub', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 24200 OR slug = 'emotion-anxiety');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 24201, 24200, '불안한 심장', 'emotion-anxious-heart', '🫀', '긴장되는 순간', 'Anxious suspense track with pulsing bass for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 24201 OR slug = 'emotion-anxious-heart');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 24202, 24200, '서스펜스', 'emotion-suspense', '🕵️', '숨막히는 긴장', 'Suspenseful atmosphere with rising tension for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 24202 OR slug = 'emotion-suspense');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 25000, NULL, '희망/용기', 'emotion-hope', '🌈', '', NULL, 'top', 6, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 25000 OR slug = 'emotion-hope');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 25100, 25000, '희망', 'emotion-hope', '🌟', '', NULL, 'sub', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 25100 OR slug = 'emotion-hope');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 25101, 25100, '빛을 향해', 'emotion-toward-light', '✨', '밝아지는 마음', 'Uplifting anthem with rising chords for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 25101 OR slug = 'emotion-toward-light');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 25102, 25100, '새벽의 희망', 'emotion-dawn-hope', '🌅', '새로운 시작', 'Hopeful cinematic pop with gentle build for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 25102 OR slug = 'emotion-dawn-hope');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 25200, 25000, '용기', 'emotion-courage', '🛡️', '', NULL, 'sub', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 25200 OR slug = 'emotion-courage');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 25201, 25200, '다시 일어나', 'emotion-stand-up', '💪', '다시 일어서는', 'Motivational pop-rock with strong beat for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 25201 OR slug = 'emotion-stand-up');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 25202, 25200, '도전의 노래', 'emotion-challenge', '🚀', '도전 정신', 'Energetic inspirational track for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 25202 OR slug = 'emotion-challenge');

-- purpose categories
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 30000, NULL, '축하/기념', 'purpose-celebration', '🎊', '', NULL, 'top', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 30000 OR slug = 'purpose-celebration');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 30100, 30000, '생일', 'purpose-purpose-birthday', '🎂', '', NULL, 'sub', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 30100 OR slug = 'purpose-purpose-birthday');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 30101, 30100, '생일 축하', 'purpose-birthday-cheer', '🥳', '생일 축하 메시지', 'Festive birthday anthem with cheerful chorus for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 30101 OR slug = 'purpose-birthday-cheer');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 30102, 30100, '케이크 타임', 'purpose-cake-time', '🍰', '달콤한 축하', 'Sweet celebratory pop with bright hooks for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 30102 OR slug = 'purpose-cake-time');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 30200, 30000, '기념일', 'purpose-purpose-anniversary', '💝', '', NULL, 'sub', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 30200 OR slug = 'purpose-purpose-anniversary');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 30201, 30200, '기념일 축하', 'purpose-anniversary-cheer', '💌', '특별한 날', 'Romantic anniversary song with warm melody for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 30201 OR slug = 'purpose-anniversary-cheer');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 30202, 30200, '특별한 날', 'purpose-special-day', '✨', '기억에 남는 순간', 'Memorable celebration track with gentle build for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 30202 OR slug = 'purpose-special-day');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 30300, 30000, '승진/합격', 'purpose-purpose-achievement', '🏆', '', NULL, 'sub', 3, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 30300 OR slug = 'purpose-purpose-achievement');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 30301, 30300, '합격 축하', 'purpose-pass-celebrate', '🎓', '합격의 기쁨', 'Uplifting success song with triumphant chorus for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 30301 OR slug = 'purpose-pass-celebrate');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 30302, 30300, '승진 축하', 'purpose-promotion', '📈', '성공의 순간', 'Confident celebratory pop/rock for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 30302 OR slug = 'purpose-promotion');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 31000, NULL, '응원/격려', 'purpose-cheer', '💪', '', NULL, 'top', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 31000 OR slug = 'purpose-cheer');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 31100, 31000, '시험 응원', 'purpose-cheer-exam', '📚', '', NULL, 'sub', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 31100 OR slug = 'purpose-cheer-exam');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 31101, 31100, '시험 파이팅', 'purpose-exam-fighting', '📝', '시험 응원', 'Motivational beat to boost exam energy for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 31101 OR slug = 'purpose-exam-fighting');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 31102, 31100, '집중 응원', 'purpose-focus-cheer', '🎯', '집중력 상승', 'Focused encouragement track with steady rhythm for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 31102 OR slug = 'purpose-focus-cheer');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 31200, 31000, '운동 응원', 'purpose-cheer-sport', '🏃', '', NULL, 'sub', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 31200 OR slug = 'purpose-cheer-sport');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 31201, 31200, '스포츠 응원', 'purpose-sports-cheer', '📣', '경기 응원', 'Stadium-style chant and energetic rhythm for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 31201 OR slug = 'purpose-sports-cheer');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 31202, 31200, '러닝 응원', 'purpose-running-cheer', '🏅', '러닝 동기부여', 'Driving running beat with fast tempo for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 31202 OR slug = 'purpose-running-cheer');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 31300, 31000, '새출발', 'purpose-cheer-newstart', '🌱', '', NULL, 'sub', 3, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 31300 OR slug = 'purpose-cheer-newstart');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 31301, 31300, '새 출발', 'purpose-new-start', '🚀', '새로운 시작', 'Hopeful fresh-start song with uplifting chords for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 31301 OR slug = 'purpose-new-start');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 31302, 31300, '다시 시작', 'purpose-restart', '🔄', '다짐', 'Encouraging anthem about starting again for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 31302 OR slug = 'purpose-restart');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 32000, NULL, '홍보/프로모션', 'purpose-promo', '📣', '', NULL, 'top', 3, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 32000 OR slug = 'purpose-promo');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 32100, 32000, '브랜드 소개', 'purpose-promo-brand', '🏷️', '', NULL, 'sub', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 32100 OR slug = 'purpose-promo-brand');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 32101, 32100, '브랜드 아이덴티티', 'purpose-brand-identity', '🧩', '정체성 강조', 'Brand identity jingle with memorable hook for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 32101 OR slug = 'purpose-brand-identity');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 32102, 32100, '신뢰 강조', 'purpose-brand-trust', '🛡️', '믿음의 메시지', 'Warm trustworthy brand tone with gentle rhythm for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 32102 OR slug = 'purpose-brand-trust');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 32200, 32000, '이벤트 알림', 'purpose-promo-event', '🎈', '', NULL, 'sub', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 32200 OR slug = 'purpose-promo-event');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 32201, 32200, '이벤트 초대', 'purpose-event-invite', '📢', '참여 유도', 'Exciting event invitation song with catchy rhythm for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 32201 OR slug = 'purpose-event-invite');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 32202, 32200, '세일 홍보', 'purpose-sale-promo', '💸', '할인 안내', 'Fast-paced sale promo track with bright energy for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 32202 OR slug = 'purpose-sale-promo');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 32300, 32000, '제품 런칭', 'purpose-promo-launch', '🚀', '', NULL, 'sub', 3, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 32300 OR slug = 'purpose-promo-launch');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 32301, 32300, '신제품 런칭', 'purpose-product-launch', '📦', '런칭 분위기', 'Modern launch theme with sleek synths for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 32301 OR slug = 'purpose-product-launch');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 32302, 32300, '기능 강조', 'purpose-feature-highlight', '🧠', '핵심 기능', 'Clear, confident promo beat highlighting key features for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 32302 OR slug = 'purpose-feature-highlight');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 33000, NULL, '집중/작업', 'purpose-focus', '🧠', '', NULL, 'top', 4, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 33000 OR slug = 'purpose-focus');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 33100, 33000, '공부', 'purpose-focus-study', '📖', '', NULL, 'sub', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 33100 OR slug = 'purpose-focus-study');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 33101, 33100, '집중 학습', 'purpose-study-focus', '🧩', '몰입 학습', 'Minimal study music with steady pulse for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 33101 OR slug = 'purpose-study-focus');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 33102, 33100, '암기 보조', 'purpose-memory-aid', '🧠', '암기 도움', 'Soft background for memorization with calm texture for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 33102 OR slug = 'purpose-memory-aid');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 33200, 33000, '업무 집중', 'purpose-focus-work', '💼', '', NULL, 'sub', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 33200 OR slug = 'purpose-focus-work');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 33201, 33200, '딥워크', 'purpose-deep-work', '⚙️', '몰입 업무', 'Deep work ambient with low distraction for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 33201 OR slug = 'purpose-deep-work');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 33202, 33200, '회의 전 집중', 'purpose-pre-meeting', '🗂️', '정돈된 집중', 'Clear focus groove to prepare for work for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 33202 OR slug = 'purpose-pre-meeting');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 33300, 33000, '코딩', 'purpose-focus-coding', '💻', '', NULL, 'sub', 3, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 33300 OR slug = 'purpose-focus-coding');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 33301, 33300, '코딩 플로우', 'purpose-coding-flow', '⌨️', '개발 몰입', 'Chill electronic groove for coding flow for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 33301 OR slug = 'purpose-coding-flow');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 33302, 33300, '버그 수정', 'purpose-debugging', '🐛', '집중 유지', 'Steady lo-fi rhythm to stay focused while debugging for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 33302 OR slug = 'purpose-debugging');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 34000, NULL, '운동/에너지', 'purpose-workout', '🏃', '', NULL, 'top', 5, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 34000 OR slug = 'purpose-workout');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 34100, 34000, '유산소', 'purpose-workout-cardio', '🫀', '', NULL, 'sub', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 34100 OR slug = 'purpose-workout-cardio');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 34101, 34100, '유산소 템포', 'purpose-cardio-tempo', '🔥', '심박 상승', 'Fast tempo cardio beat with strong kick for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 34101 OR slug = 'purpose-cardio-tempo');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 34102, 34100, '스피드 러닝', 'purpose-speed-run', '🏃‍♂️', '속도감', 'High-BPM running track with driving bass for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 34102 OR slug = 'purpose-speed-run');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 34200, 34000, '웨이트', 'purpose-workout-weights', '🏋️', '', NULL, 'sub', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 34200 OR slug = 'purpose-workout-weights');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 34201, 34200, '힘 상승', 'purpose-power', '💥', '파워 무드', 'Heavy hitting workout beat with powerful drops for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 34201 OR slug = 'purpose-power');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 34202, 34200, '파워 세션', 'purpose-power-session', '🧨', '강한 리듬', 'Aggressive gym track with intense groove for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 34202 OR slug = 'purpose-power-session');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 34300, 34000, '스트레칭', 'purpose-workout-stretch', '🧘‍♂️', '', NULL, 'sub', 3, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 34300 OR slug = 'purpose-workout-stretch');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 34301, 34300, '몸 풀기', 'purpose-warm-up', '🤸', '가볍게 시작', 'Light warm-up groove with relaxed tempo for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 34301 OR slug = 'purpose-warm-up');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 34302, 34300, '쿨다운', 'purpose-cooldown', '🧊', '운동 마무리', 'Slow cooldown ambient with soothing pads for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 34302 OR slug = 'purpose-cooldown');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 35000, NULL, '휴식/명상', 'purpose-relax', '🧘', '', NULL, 'top', 6, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 35000 OR slug = 'purpose-relax');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 35100, 35000, '명상', 'purpose-relax-meditation', '🕯️', '', NULL, 'sub', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 35100 OR slug = 'purpose-relax-meditation');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 35101, 35100, '호흡 명상', 'purpose-breath-meditation', '🌬️', '호흡 집중', 'Calm meditation drone with soft breaths for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 35101 OR slug = 'purpose-breath-meditation');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 35102, 35100, '마음 안정', 'purpose-mind-calm', '🌙', '안정감', 'Peaceful ambient with slow evolution for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 35102 OR slug = 'purpose-mind-calm');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 35200, 35000, '수면', 'purpose-relax-sleep', '💤', '', NULL, 'sub', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 35200 OR slug = 'purpose-relax-sleep');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 35201, 35200, '깊은 수면', 'purpose-deep-sleep', '😴', '깊은 휴식', 'Deep sleep ambient with low frequencies for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 35201 OR slug = 'purpose-deep-sleep');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 35202, 35200, '꿈결', 'purpose-dreamy', '🌌', '몽환적인 밤', 'Dreamy soft synthscape for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 35202 OR slug = 'purpose-dreamy');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 35300, 35000, '휴식', 'purpose-relax-rest', '☕', '', NULL, 'sub', 3, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 35300 OR slug = 'purpose-relax-rest');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 35301, 35300, '조용한 쉼', 'purpose-quiet-rest', '🫧', '고요한 휴식', 'Quiet lounge ambient with mellow chords for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 35301 OR slug = 'purpose-quiet-rest');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 35302, 35300, '평온', 'purpose-peace', '🕊️', '평온한 무드', 'Gentle acoustic lull for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 35302 OR slug = 'purpose-peace');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 36000, NULL, '영상/콘텐츠', 'purpose-content', '🎬', '', NULL, 'top', 7, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 36000 OR slug = 'purpose-content');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 36100, 36000, '브이로그', 'purpose-content-vlog', '📹', '', NULL, 'sub', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 36100 OR slug = 'purpose-content-vlog');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 36101, 36100, '일상 브이로그', 'purpose-daily-vlog', '☀️', '자연스러운 분위기', 'Light lo-fi vibe for daily vlog for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 36101 OR slug = 'purpose-daily-vlog');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 36102, 36100, '여행 브이로그', 'purpose-travel-vlog', '🧳', '여행 기록', 'Upbeat tropical vlog music for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 36102 OR slug = 'purpose-travel-vlog');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 36200, 36000, '리뷰/해설', 'purpose-content-review', '🎙️', '', NULL, 'sub', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 36200 OR slug = 'purpose-content-review');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 36201, 36200, '제품 리뷰', 'purpose-product-review', '🧪', '깔끔한 정보 전달', 'Clean, neutral background for product review for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 36201 OR slug = 'purpose-product-review');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 36202, 36200, '정보 해설', 'purpose-info-explain', '📊', '차분한 해설', 'Soft minimal bed for narration and explanation for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 36202 OR slug = 'purpose-info-explain');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 36300, 36000, '튜토리얼', 'purpose-content-tutorial', '🧭', '', NULL, 'sub', 3, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 36300 OR slug = 'purpose-content-tutorial');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 36301, 36300, '단계별 가이드', 'purpose-step-guide', '🧩', '단계별 설명', 'Friendly instructional music with steady tempo for {{name}}.', 'item', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 36301 OR slug = 'purpose-step-guide');
INSERT INTO categories (id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active)
SELECT 36302, 36300, '설명 영상', 'purpose-explain-video', '🗣️', '명확한 설명', 'Bright and clear background track for tutorial for {{name}}.', 'item', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE id = 36302 OR slug = 'purpose-explain-video');

COMMIT;
