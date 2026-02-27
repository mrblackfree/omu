-- Add anniversary top category for create flow (아이/사랑/가족/친구/힐링/기념일)
-- Safe to run multiple times.

START TRANSACTION;

INSERT INTO categories (
    id, parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active
)
SELECT
    6, NULL, '기념일', 'anniversary', '🎉', '특별한 기념일을 위한 노래', NULL, 'top', 6, 1
WHERE NOT EXISTS (
    SELECT 1
    FROM categories
    WHERE id = 6 OR (level = 'top' AND (slug = 'anniversary' OR name = '기념일'))
);

INSERT INTO categories (
    parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active
)
SELECT
    (SELECT id FROM categories WHERE level = 'top' AND (slug = 'anniversary' OR name = '기념일') ORDER BY id LIMIT 1),
    '연인 기념일',
    'anniversary-couple',
    '💑',
    '연인과의 소중한 기념일',
    NULL,
    'sub',
    1,
    1
WHERE NOT EXISTS (
    SELECT 1 FROM categories WHERE slug = 'anniversary-couple'
);

INSERT INTO categories (
    parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active
)
SELECT
    (SELECT id FROM categories WHERE level = 'top' AND (slug = 'anniversary' OR name = '기념일') ORDER BY id LIMIT 1),
    '가족 기념일',
    'anniversary-family',
    '👨‍👩‍👧‍👦',
    '가족과 함께하는 의미 있는 날',
    NULL,
    'sub',
    2,
    1
WHERE NOT EXISTS (
    SELECT 1 FROM categories WHERE slug = 'anniversary-family'
);

INSERT INTO categories (
    parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active
)
SELECT
    (SELECT id FROM categories WHERE level = 'top' AND (slug = 'anniversary' OR name = '기념일') ORDER BY id LIMIT 1),
    '추억 기념일',
    'anniversary-memory',
    '📸',
    '잊지 못할 날을 기록하는 노래',
    NULL,
    'sub',
    3,
    1
WHERE NOT EXISTS (
    SELECT 1 FROM categories WHERE slug = 'anniversary-memory'
);

INSERT INTO categories (
    parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active
)
SELECT
    (SELECT id FROM categories WHERE slug = 'anniversary-couple' ORDER BY id LIMIT 1),
    '연애 기념일',
    'anniversary-couple-love',
    '💞',
    '연애 시작일/사귄 날을 축하하는 노래',
    'Create a romantic Korean song for "{{name}}" celebrating your relationship anniversary on {{date}}. Keep it warm, heartfelt, and memorable.',
    'item',
    1,
    1
WHERE NOT EXISTS (
    SELECT 1 FROM categories WHERE slug = 'anniversary-couple-love'
);

INSERT INTO categories (
    parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active
)
SELECT
    (SELECT id FROM categories WHERE slug = 'anniversary-couple' ORDER BY id LIMIT 1),
    '결혼 기념일',
    'anniversary-couple-wedding',
    '💍',
    '부부의 결혼기념일을 축하하는 노래',
    'Create an emotional Korean anniversary song for "{{name}}" celebrating wedding anniversary on {{date}}. Include gratitude, devotion, and warm nostalgia.',
    'item',
    2,
    1
WHERE NOT EXISTS (
    SELECT 1 FROM categories WHERE slug = 'anniversary-couple-wedding'
);

INSERT INTO categories (
    parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active
)
SELECT
    (SELECT id FROM categories WHERE slug = 'anniversary-family' ORDER BY id LIMIT 1),
    '부모님 기념일',
    'anniversary-family-parents',
    '🌷',
    '부모님께 감사와 사랑을 전하는 노래',
    'Create a warm Korean song for "{{name}}" to celebrate parents anniversary on {{date}}. Keep the tone respectful, loving, and sincere.',
    'item',
    1,
    1
WHERE NOT EXISTS (
    SELECT 1 FROM categories WHERE slug = 'anniversary-family-parents'
);

INSERT INTO categories (
    parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active
)
SELECT
    (SELECT id FROM categories WHERE slug = 'anniversary-family' ORDER BY id LIMIT 1),
    '가족 이벤트 기념',
    'anniversary-family-event',
    '🎂',
    '가족의 특별한 날을 기념하는 노래',
    'Create a cheerful Korean family celebration song for "{{name}}" about a special family day on {{date}}. Make it bright and affectionate.',
    'item',
    2,
    1
WHERE NOT EXISTS (
    SELECT 1 FROM categories WHERE slug = 'anniversary-family-event'
);

INSERT INTO categories (
    parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active
)
SELECT
    (SELECT id FROM categories WHERE slug = 'anniversary-memory' ORDER BY id LIMIT 1),
    '첫 만남 기념',
    'anniversary-memory-first-meet',
    '🌟',
    '처음 만난 날을 추억하는 노래',
    'Create a sentimental Korean song for "{{name}}" remembering your first meeting on {{date}}. Focus on vivid memories and tender emotions.',
    'item',
    1,
    1
WHERE NOT EXISTS (
    SELECT 1 FROM categories WHERE slug = 'anniversary-memory-first-meet'
);

INSERT INTO categories (
    parent_id, name, slug, icon, description, prompt_template, level, sort_order, is_active
)
SELECT
    (SELECT id FROM categories WHERE slug = 'anniversary-memory' ORDER BY id LIMIT 1),
    '소중한 추억 기념',
    'anniversary-memory-special-day',
    '🕰️',
    '특별했던 하루를 기록하는 노래',
    'Create a Korean memory song for "{{name}}" about a meaningful day on {{date}}. Keep the lyrics personal, warm, and cinematic.',
    'item',
    2,
    1
WHERE NOT EXISTS (
    SELECT 1 FROM categories WHERE slug = 'anniversary-memory-special-day'
);

COMMIT;
