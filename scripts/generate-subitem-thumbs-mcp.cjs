const fs = require('fs');
const path = require('path');
const crypto = require('crypto');
const { pathToFileURL } = require('url');

const API_URL = process.env.CATEGORY_API_URL || 'https://omu.co.kr/api/categories.php?action=for-frontend';
const GENERATION_OUT_DIR = path.resolve(
  process.env.SUBITEM_IMAGE_OUTPUT_DIR || 'C:/Users/sssma/Pictures/mcp-image-output/subitem-thumbs'
);
const PROJECT_TARGET_DIR = path.resolve(process.cwd(), 'images', 'category-thumbs', 'items');
const FAILURE_LOG = path.join(PROJECT_TARGET_DIR, 'generation_failures.json');

function parseArgs(argv) {
  const options = {
    limit: 0,
    start: 0,
    overwrite: false,
    skipExisting: true,
    ids: [],
    keyword: '',
  };

  for (let i = 0; i < argv.length; i += 1) {
    const token = argv[i];
    if (token === '--limit') {
      options.limit = Number(argv[i + 1] || 0) || 0;
      i += 1;
      continue;
    }
    if (token === '--start') {
      options.start = Number(argv[i + 1] || 0) || 0;
      i += 1;
      continue;
    }
    if (token === '--overwrite') {
      options.overwrite = true;
      options.skipExisting = false;
      continue;
    }
    if (token === '--no-skip-existing') {
      options.skipExisting = false;
      continue;
    }
    if (token === '--ids') {
      options.ids = String(argv[i + 1] || '')
        .split(',')
        .map((value) => Number(String(value).trim()))
        .filter((value) => Number.isFinite(value) && value > 0);
      i += 1;
      continue;
    }
    if (token === '--keyword') {
      options.keyword = String(argv[i + 1] || '').trim().toLowerCase();
      i += 1;
      continue;
    }
  }

  return options;
}

function sha256File(filePath) {
  const buffer = fs.readFileSync(filePath);
  return crypto.createHash('sha256').update(buffer).digest('hex');
}

function normalizeText(value, maxLength = 120) {
  return String(value || '').replace(/\s+/g, ' ').trim().slice(0, maxLength);
}

function hashStringToInt(input) {
  const text = String(input || '');
  let hash = 0;
  for (let i = 0; i < text.length; i += 1) {
    hash = ((hash << 5) - hash) + text.charCodeAt(i);
    hash |= 0;
  }
  return Math.abs(hash);
}

function pickBySeed(list, seed) {
  if (!Array.isArray(list) || list.length === 0) return '';
  return list[Math.abs(seed) % list.length];
}

function resolveThemeHint(target) {
  const topId = Number(target.topId || 0);
  if (topId === 1) return 'children singalong mood, playful storybook vibe, friendly mascots';
  if (topId === 2) return 'romantic warm mood, tender cinematic scene';
  if (topId === 3) return 'family warmth, cozy and heartfelt home scene';
  if (topId === 4) return 'friendship energy, bright youthful bonding scene';
  if (topId === 5) return 'healing and calm atmosphere, relaxing visual rhythm';
  if (topId === 6) return 'celebration mood with elegant festive details';
  if (topId === 533) return 'brand campaign art direction, premium commercial visual identity';
  if (topId === 534) return 'instrumental background mood board style, no singer focus';
  if (topId === 577 || topId === 36388) return 'animation OST feeling, dynamic character-centric fantasy framing';
  if (topId >= 36300 && topId < 37000) return 'music genre-specific scene, stylish and expressive visual tone';
  return 'music category scene, polished and distinctive';
}

function buildPrompt(target, attempt) {
  const topName = normalizeText(target.topName || 'Theme');
  const middleName = normalizeText(target.middleName || 'Subcategory');
  const itemName = normalizeText(target.itemName || 'Music concept');
  const itemDesc = normalizeText(target.itemDesc || '', 180);
  const itemSlug = normalizeText(target.itemSlug || '', 80);
  const seed = hashStringToInt(`${target.itemId}:${topName}:${middleName}:${itemName}:${itemSlug}:${attempt}`);

  const sceneAngles = [
    'eye-level medium shot',
    'slight top-down composition',
    'wide-angle cinematic framing',
    'close-up focal storytelling frame',
    'dynamic diagonal composition'
  ];
  const colorDirections = [
    'pastel warm palette with gentle contrast',
    'vivid high-contrast palette with clear focal colors',
    'soft dreamy palette with luminous highlights',
    'rich saturated palette with balanced shadows',
    'natural earthy palette with accent neon details'
  ];
  const renderingStyles = [
    'premium digital illustration',
    'storybook illustration with polished textures',
    'modern 3D-like cartoon illustration',
    'cinematic concept art style',
    'editorial children-book cover style'
  ];
  const sceneMotifs = [
    'musical notes integrated into the environment',
    'subtle rhythm-inspired motion lines',
    'symbolic props that literally represent the category concept',
    'character action that matches the subcategory theme',
    'visual storytelling centered on one clear narrative moment'
  ];

  const themeHint = resolveThemeHint(target);
  const angle = pickBySeed(sceneAngles, seed);
  const color = pickBySeed(colorDirections, seed + 17);
  const style = pickBySeed(renderingStyles, seed + 29);
  const motif = pickBySeed(sceneMotifs, seed + 41);

  return [
    'Create a unique square thumbnail illustration for a music creation subcategory card.',
    'Do not include any text, letters, logos, watermark, frame, or collage.',
    'Depict the category concept literally with a clear central scene, not abstract gradients only.',
    `Top category: ${topName}.`,
    `Middle category: ${middleName}.`,
    `Subcategory: ${itemName}.`,
    itemDesc ? `Meaning and mood: ${itemDesc}.` : '',
    itemSlug ? `Keyword cues: ${itemSlug}.` : '',
    `Art direction: ${themeHint}.`,
    `Composition: ${angle}.`,
    `Color direction: ${color}.`,
    `Rendering style: ${style}.`,
    `Scene motif: ${motif}.`,
    'Image quality target: premium, clean silhouette, readable in small card view.',
    `Uniqueness token: subitem-${target.itemId}-variation-${attempt}.`
  ].filter(Boolean).join(' ');
}

async function loadSdkModules() {
  try {
    const clientModule = await import('@modelcontextprotocol/sdk/dist/esm/client/index.js');
    const stdioModule = await import('@modelcontextprotocol/sdk/dist/esm/client/stdio.js');
    return { clientModule, stdioModule };
  } catch (_) {
    const base = 'C:/Users/sssma/.codex/tmp/mcp-sdk/node_modules/@modelcontextprotocol/sdk/dist/esm/client';
    const clientModule = await import(pathToFileURL(`${base}/index.js`).href);
    const stdioModule = await import(pathToFileURL(`${base}/stdio.js`).href);
    return { clientModule, stdioModule };
  }
}

function flattenTargets(categories) {
  const byId = new Map();

  for (const top of categories) {
    const topName = normalizeText(top?.name || 'Theme', 80);
    for (const middle of (top?.subcategories || [])) {
      const middleName = normalizeText(middle?.name || 'Middle', 80);
      for (const item of (middle?.items || [])) {
        const itemId = Number(item?.id || 0);
        if (itemId <= 0) continue;

        byId.set(itemId, {
          itemId,
          itemName: normalizeText(item?.name || 'Subcategory', 100),
          itemDesc: normalizeText(item?.description || '', 220),
          itemSlug: normalizeText(item?.slug || '', 100),
          topId: Number(top?.id || 0),
          middleId: Number(middle?.id || 0),
          topName,
          middleName,
        });
      }
    }
  }

  return Array.from(byId.values()).sort((a, b) => a.itemId - b.itemId);
}

function loadExistingHashes(outDir) {
  const hashes = new Set();
  if (!fs.existsSync(outDir)) return hashes;

  const files = fs.readdirSync(outDir).filter((name) => /^subitem_\d+\.png$/i.test(name));
  for (const fileName of files) {
    const fullPath = path.join(outDir, fileName);
    try {
      hashes.add(sha256File(fullPath));
    } catch (_) {
      // Ignore unreadable files.
    }
  }
  return hashes;
}

function ensureDirExistsSafe(dirPath) {
  if (fs.existsSync(dirPath)) return;
  try {
    fs.mkdirSync(dirPath, { recursive: true });
  } catch (error) {
    if (!(error && error.code === 'EPERM' && fs.existsSync(dirPath))) {
      throw error;
    }
  }
}

function withTimeout(promise, timeoutMs, label) {
  let timer = null;
  const timeoutPromise = new Promise((_, reject) => {
    timer = setTimeout(() => {
      reject(new Error(`${label} timed out after ${timeoutMs}ms`));
    }, timeoutMs);
  });

  return Promise.race([promise, timeoutPromise]).finally(() => {
    if (timer) clearTimeout(timer);
  });
}

(async () => {
  const options = parseArgs(process.argv.slice(2));
  ensureDirExistsSafe(GENERATION_OUT_DIR);
  ensureDirExistsSafe(PROJECT_TARGET_DIR);

  const response = await fetch(API_URL);
  const payload = await response.json();
  if (!payload?.success || !Array.isArray(payload?.data)) {
    throw new Error('Failed to load categories from API.');
  }

  const allTargets = flattenTargets(payload.data);
  let scopedTargets = allTargets;
  if (options.ids.length > 0) {
    const includeSet = new Set(options.ids);
    scopedTargets = scopedTargets.filter((target) => includeSet.has(target.itemId));
  }
  if (options.keyword) {
    const keyword = options.keyword;
    scopedTargets = scopedTargets.filter((target) => {
      const haystack = `${target.topName} ${target.middleName} ${target.itemName} ${target.itemDesc} ${target.itemSlug}`.toLowerCase();
      return haystack.includes(keyword);
    });
  }

  const sliced = scopedTargets.slice(options.start, options.limit > 0 ? options.start + options.limit : undefined);
  if (sliced.length === 0) {
    console.log('No targets to generate.');
    return;
  }

  const { clientModule, stdioModule } = await loadSdkModules();
  const { Client } = clientModule;
  const { StdioClientTransport } = stdioModule;

  const env = {
    ...process.env,
    IMAGE_OUTPUT_DIR: GENERATION_OUT_DIR,
    SKIP_PROMPT_ENHANCEMENT: process.env.SKIP_PROMPT_ENHANCEMENT || 'true',
  };

  const client = new Client({ name: 'omu-subitem-thumbs', version: '1.0.0' });
  const transport = new StdioClientTransport({
    command: 'npx',
    args: ['-y', 'mcp-image'],
    env,
    stderr: 'pipe',
  });

  const existingHashes = loadExistingHashes(PROJECT_TARGET_DIR);
  const failures = [];
  let generated = 0;
  let skipped = 0;

  try {
    await client.connect(transport);

    for (let index = 0; index < sliced.length; index += 1) {
      const target = sliced[index];
      const fileName = `subitem_${target.itemId}.png`;
      const projectFilePath = path.join(PROJECT_TARGET_DIR, fileName);
      const generatedFilePath = path.join(GENERATION_OUT_DIR, fileName);

      if (options.skipExisting && fs.existsSync(projectFilePath)) {
        skipped += 1;
        process.stdout.write(`[${index + 1}/${sliced.length}] skip ${fileName}\n`);
        continue;
      }

      let done = false;
      let lastError = 'unknown';

      for (let attempt = 1; attempt <= 4; attempt += 1) {
        const prompt = buildPrompt(target, attempt);

        console.log(`[${index + 1}/${sliced.length}] generate ${fileName} (attempt ${attempt})`);

        try {
          const result = await withTimeout(
            client.callTool({
              name: 'generate_image',
              arguments: {
                prompt,
                fileName,
                aspectRatio: '1:1',
              },
            }),
            120000,
            `generate_image:${fileName}`
          );

          const text = result?.content?.find((item) => item.type === 'text')?.text || '';
          let parsed = null;
          try {
            parsed = JSON.parse(text);
          } catch {
            parsed = null;
          }

          if (!parsed || parsed.error) {
            lastError = parsed?.error || text || 'invalid tool response';
            if (!parsed && text) {
              console.log(`RAW: ${String(text).slice(0, 300)}`);
            }
            console.log('FAILED (invalid response)');
            continue;
          }

          if (!fs.existsSync(generatedFilePath)) {
            lastError = 'image file not found after generation';
            console.log('FAILED (file missing)');
            continue;
          }

          const hash = sha256File(generatedFilePath);
          if (existingHashes.has(hash)) {
            fs.unlinkSync(generatedFilePath);
            lastError = 'duplicate image detected by hash; retrying with new signature';
            console.log('DUPLICATE (retry)');
            continue;
          }

          fs.copyFileSync(generatedFilePath, projectFilePath);
          existingHashes.add(hash);
          generated += 1;
          done = true;
          console.log('OK');
          break;
        } catch (error) {
          lastError = error?.message || String(error);
          console.log(`FAILED (${lastError})`);
        }
      }

      if (!done) {
        failures.push({
          itemId: target.itemId,
          itemName: target.itemName,
          topName: target.topName,
          middleName: target.middleName,
          error: lastError,
        });
      }
    }
  } finally {
    await client.close().catch(() => {});
  }

  console.log(`\nSummary: total=${sliced.length}, generated=${generated}, skipped=${skipped}, failed=${failures.length}`);
  if (failures.length > 0) {
    fs.writeFileSync(FAILURE_LOG, JSON.stringify(failures, null, 2), 'utf8');
    console.log(`Failure log: ${FAILURE_LOG}`);
    process.exitCode = 2;
  }
})();
