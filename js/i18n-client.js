(() => {
  "use strict";

  const API_URL = "/api/i18n.php";
  const ATTRS = ["placeholder", "title", "aria-label", "value"];
  const IGNORE_TAGS = new Set([
    "SCRIPT",
    "STYLE",
    "NOSCRIPT",
    "TEXTAREA",
    "CODE",
    "PRE",
    "SVG",
    "PATH",
    "IFRAME",
  ]);

  const trackedTextNodes = [];
  const trackedAttrNodes = [];
  const originalText = new WeakMap();
  const originalAttr = new WeakMap();
  const translatedCache = new Map();
  const localeBundleCache = new Map();

  let config = null;
  let defaultLang = "ko";
  let currentLang = "ko";
  let localeKeyIndex = {};
  let localeStringsByLang = {};
  let busy = false;
  let pending = false;
  let observer = null;
  let debounceTimer = null;
  let delegatedListenerBound = false;

  function markI18nBooting() {
    try {
      document.documentElement.setAttribute("data-omu-i18n-booting", "1");
    } catch (e) {
      // no-op
    }
  }

  function clearI18nBooting() {
    try {
      document.documentElement.removeAttribute("data-omu-i18n-booting");
    } catch (e) {
      // no-op
    }
  }

  function ensureBootStyle() {
    if (document.getElementById("omu-lang-prehide-style")) return;
    const style = document.createElement("style");
    style.id = "omu-lang-prehide-style";
    style.textContent = `
      html[data-omu-i18n-booting="1"] [data-omu-lang-switcher]:not([data-omu-lang-mounted="1"]) {
        visibility: hidden;
      }
    `;
    document.head.appendChild(style);
  }

  markI18nBooting();
  ensureBootStyle();

  function getCookie(name) {
    const escaped = String(name || "").replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
    const match = document.cookie.match(new RegExp(`(?:^|; )${escaped}=([^;]*)`));
    return match ? decodeURIComponent(match[1]) : "";
  }

  function normalizeLang(value) {
    return String(value || "")
      .trim()
      .toLowerCase()
      .replace(/_/g, "-")
      .replace(/[^a-z0-9-]/g, "");
  }

  function sanitizeLanguageLabel(value) {
    let label = String(value || "");
    label = label.replace(/\uFEFF/g, "").replace(/\uFFFD/g, "");
    label = label.replace(/[\x00-\x1F\x7F]/g, "").trim();
    label = label.replace(/[^A-Za-z0-9\u00C0-\u024F\u1100-\u11FF\u3130-\u318F\uAC00-\uD7AF\s\-_.()]/g, "");
    label = label.replace(/^[^A-Za-z0-9\u00C0-\u024F\u1100-\u11FF\u3130-\u318F\uAC00-\uD7AF]+/, "").trim();
    label = label.replace(/\s+/g, " ").trim();
    return label;
  }

  function escapeHtmlAttr(value) {
    return String(value || "")
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/\"/g, "&quot;")
      .replace(/'/g, "&#39;");
  }

  function getLanguageAbbr(code) {
    const normalized = normalizeLang(code);
    if (!normalized) return "??";
    if (normalized === "ko") return "KR";
    if (normalized === "en") return "US";
    if (normalized === "ja") return "JP";
    if (normalized === "zh") return "CN";
    return normalized.slice(0, 2).toUpperCase();
  }

  function getLanguageFlagAsset(code) {
    const normalized = normalizeLang(code);
    if (!normalized) return "";
    if (normalized === "ko") return "/images/flags/kr.svg";
    if (normalized === "en") return "/images/flags/us.svg";
    if (normalized === "ja") return "/images/flags/jp.svg";
    if (normalized === "zh") return "/images/flags/cn.svg";
    return "";
  }

  function normalizeLanguageList(languages) {
    const list = Array.isArray(languages) ? languages : [];
    const out = [];
    const seen = new Set();

    list.forEach((lang) => {
      const code = normalizeLang(lang && lang.code);
      if (!code || seen.has(code)) return;

      let label = sanitizeLanguageLabel(lang && lang.label);
      let nativeLabel = sanitizeLanguageLabel(lang && lang.native_label);

      if (code === "ko") {
        label = "Korean";
        nativeLabel = "한국어";
      } else if (code === "en") {
        label = "English";
        nativeLabel = "English";
      } else {
        if (!label) label = code.toUpperCase();
        if (!nativeLabel) nativeLabel = label;
      }

      out.push({ code, label, native_label: nativeLabel });
      seen.add(code);
    });

    return out;
  }

  async function requestJson(url, options) {
    const res = await fetch(url, options || {});
    const contentType = String(res.headers.get("content-type") || "");
    const data = contentType.includes("application/json")
      ? await res.json()
      : { success: false, error: "Invalid API response." };

    if (!res.ok || !data || data.success === false) {
      throw new Error((data && data.error) || `HTTP ${res.status}`);
    }

    return data;
  }

  function sanitizeLocaleObject(value) {
    if (!value || typeof value !== "object" || Array.isArray(value)) {
      return {};
    }
    return value;
  }

  function normalizeTextKey(value) {
    const text = String(value || "").replace(/\s+/g, " ").trim();
    return text;
  }

  async function loadLocaleBundle(lang) {
    const code = normalizeLang(lang);
    if (!code) return { strings: {}, sourceIndex: {}, translations: {} };
    if (localeBundleCache.has(code)) return localeBundleCache.get(code);

    const promise = fetch(`/locales/${encodeURIComponent(code)}.json`, {
      credentials: "same-origin",
      headers: { Accept: "application/json" },
    })
      .then(async (res) => {
        if (!res.ok) {
          return { strings: {}, sourceIndex: {}, translations: {} };
        }
        const decoded = await res.json();
        const strings = sanitizeLocaleObject(decoded && decoded.strings);
        const sourceIndex = sanitizeLocaleObject(decoded && decoded.source_index);
        const translations = sanitizeLocaleObject(decoded && decoded.translations);
        return { strings, sourceIndex, translations };
      })
      .catch(() => ({ strings: {}, sourceIndex: {}, translations: {} }));

    localeBundleCache.set(code, promise);
    return promise;
  }

  function buildLocaleKeyIndex(bundles) {
    const index = {};
    const add = (source, key) => {
      const src = normalizeTextKey(source);
      const k = String(key || "").trim();
      if (!src || !k) return;
      if (!index[src]) index[src] = k;
    };

    (bundles || []).forEach((bundle) => {
      if (!bundle) return;
      const sourceIndex = sanitizeLocaleObject(bundle.sourceIndex);
      Object.keys(sourceIndex).forEach((source) => {
        add(source, sourceIndex[source]);
      });

      const translations = sanitizeLocaleObject(bundle.translations);
      Object.keys(translations).forEach((source) => {
        add(source, source);
      });
    });

    return index;
  }

  function buildLocaleStringMap(lang, bundle) {
    const out = {};
    const strings = sanitizeLocaleObject(bundle && bundle.strings);
    Object.keys(strings).forEach((key) => {
      const value = normalizeTextKey(strings[key]);
      if (value) out[key] = value;
    });

    const translations = sanitizeLocaleObject(bundle && bundle.translations);
    Object.keys(translations).forEach((source) => {
      const value = normalizeTextKey(translations[source]);
      if (value) {
        out[source] = value;
      }
    });

    localeStringsByLang[normalizeLang(lang)] = out;
    return out;
  }

  function hasIgnoreAncestor(node) {
    const el = node && node.nodeType === Node.ELEMENT_NODE ? node : node && node.parentElement;
    return !!(el && el.closest && el.closest("[data-i18n-ignore]"));
  }

  function shouldTrackTextNode(node) {
    if (!node || node.nodeType !== Node.TEXT_NODE) return false;
    const parent = node.parentElement;
    if (!parent) return false;
    if (IGNORE_TAGS.has(parent.tagName)) return false;
    if (hasIgnoreAncestor(node)) return false;

    const text = String(node.nodeValue || "");
    const trimmed = text.replace(/\s+/g, " ").trim();
    if (!trimmed) return false;
    if (!/[A-Za-z\u00C0-\u024F\u1100-\u11FF\u3130-\u318F\uAC00-\uD7AF]/.test(trimmed)) return false;
    return true;
  }

  function ensureTrackedText(node) {
    if (!originalText.has(node)) {
      originalText.set(node, String(node.nodeValue || ""));
      trackedTextNodes.push(node);
    }
  }

  function ensureTrackedAttr(el, attr) {
    if (!originalAttr.has(el)) originalAttr.set(el, {});
    const map = originalAttr.get(el);
    if (!Object.prototype.hasOwnProperty.call(map, attr)) {
      map[attr] = String(el.getAttribute(attr) || "");
      trackedAttrNodes.push({ el, attr });
    }
  }

  function collectEntries() {
    const entries = [];
    if (!document.body) return entries;

    const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
    let node = walker.nextNode();
    while (node) {
      if (shouldTrackTextNode(node)) {
        ensureTrackedText(node);
        const src = String(originalText.get(node) || "");
        const trimmed = src.replace(/\s+/g, " ").trim();
        if (trimmed) {
          entries.push({ type: "text", node, host: parent, source: src, key: trimmed });
        }
      }
      node = walker.nextNode();
    }

    const selector = ATTRS.map((attr) => `[${attr}]`).join(",");
    document.querySelectorAll(selector).forEach((el) => {
      if (!(el instanceof HTMLElement)) return;
      if (IGNORE_TAGS.has(el.tagName)) return;
      if (hasIgnoreAncestor(el)) return;

      ATTRS.forEach((attr) => {
        if (!el.hasAttribute(attr)) return;

        if (attr === "value") {
          const tag = el.tagName;
          const type = String(el.getAttribute("type") || "").toLowerCase();
          const isButtonLike =
            tag === "BUTTON" ||
            (tag === "INPUT" && (type === "button" || type === "submit" || type === "reset"));
          if (!isButtonLike) return;
        }

        ensureTrackedAttr(el, attr);
        const map = originalAttr.get(el) || {};
        const src = String(map[attr] || "");
        const trimmed = src.replace(/\s+/g, " ").trim();
        if (!trimmed) return;
        if (!/[A-Za-z\u00C0-\u024F\u1100-\u11FF\u3130-\u318F\uAC00-\uD7AF]/.test(trimmed)) return;

        entries.push({ type: "attr", el, attr, source: src, key: trimmed });
      });
    });

    return entries;
  }

  function restoreOriginalContent() {
    trackedTextNodes.forEach((node) => {
      if (!node || !node.parentNode) return;
      if (!originalText.has(node)) return;
      node.nodeValue = originalText.get(node);
    });

    trackedAttrNodes.forEach((item) => {
      if (!item || !item.el || !item.el.isConnected) return;
      const map = originalAttr.get(item.el);
      if (!map || !Object.prototype.hasOwnProperty.call(map, item.attr)) return;
      item.el.setAttribute(item.attr, map[item.attr]);
    });
  }

  function updateSwitcherState() {
    document.querySelectorAll("[data-omu-lang-select]").forEach((select) => {
      if (!(select instanceof HTMLSelectElement)) return;
      select.value = currentLang;
    });

    document.querySelectorAll("[data-omu-lang-btn]").forEach((button) => {
      if (!(button instanceof HTMLButtonElement)) return;
      const code = normalizeLang(button.getAttribute("data-omu-lang-btn") || "");
      const isActive = code === currentLang;
      button.classList.toggle("is-active", isActive);
      button.setAttribute("aria-pressed", isActive ? "true" : "false");
    });
  }

  function chunkArray(list, size) {
    const out = [];
    for (let i = 0; i < list.length; i += size) {
      out.push(list.slice(i, i + size));
    }
    return out;
  }

  async function fetchTranslations(texts, targetLang) {
    if (!texts.length) return;

    const batchSize = Math.max(5, Math.min(100, Number(config.batch_size || 30)));
    const batches = chunkArray(texts, batchSize);

    for (const batch of batches) {
      try {
        const payload = await requestJson(`${API_URL}?action=translate_batch`, {
          method: "POST",
          credentials: "same-origin",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ action: "translate_batch", target_lang: targetLang, texts: batch }),
        });

        const map = payload.translations || {};
        batch.forEach((src) => {
          const translated = String(map[src] || src);
          translatedCache.set(`${targetLang}::${src}`, translated || src);
        });
      } catch (e) {
        batch.forEach((src) => {
          translatedCache.set(`${targetLang}::${src}`, src);
        });
      }
    }
  }

  function resolveEntryLanguageKey(entry) {
    if (!entry) return "";
    const source = normalizeTextKey(entry.key || "");
    const attrName = entry.type === "attr" ? String(entry.attr || "").trim() : "";

    if (entry.type === "text" && entry.host && entry.host instanceof HTMLElement) {
      const directKey = normalizeTextKey(entry.host.getAttribute("data-i18n-key") || "");
      if (directKey) return directKey;
      const closest = entry.host.closest("[data-i18n-key]");
      if (closest instanceof HTMLElement) {
        const nearestKey = normalizeTextKey(closest.getAttribute("data-i18n-key") || "");
        if (nearestKey) return nearestKey;
      }
    }

    if (entry.type === "attr" && entry.el && entry.el instanceof HTMLElement) {
      const byAttrKey = normalizeTextKey(entry.el.getAttribute(`data-i18n-key-${attrName}`) || "");
      if (byAttrKey) return byAttrKey;
      const byShortAttrKey = normalizeTextKey(entry.el.getAttribute(`data-i18n-${attrName}-key`) || "");
      if (byShortAttrKey) return byShortAttrKey;
      const directKey = normalizeTextKey(entry.el.getAttribute("data-i18n-key") || "");
      if (directKey) return directKey;
      const closest = entry.el.closest("[data-i18n-key]");
      if (closest instanceof HTMLElement) {
        const nearestKey = normalizeTextKey(closest.getAttribute("data-i18n-key") || "");
        if (nearestKey) return nearestKey;
      }
    }

    if (source && localeKeyIndex[source]) {
      const matchedKey = localeKeyIndex[source];
      if (entry.type === "text" && entry.host && entry.host instanceof HTMLElement && !entry.host.hasAttribute("data-i18n-key")) {
        entry.host.setAttribute("data-i18n-key", matchedKey);
      } else if (entry.type === "attr" && entry.el && entry.el instanceof HTMLElement) {
        const attrToken = String(entry.attr || "").trim();
        if (attrToken && !entry.el.hasAttribute(`data-i18n-key-${attrToken}`)) {
          entry.el.setAttribute(`data-i18n-key-${attrToken}`, matchedKey);
        }
      }
      return matchedKey;
    }

    return source;
  }

  function resolveDictionaryTranslation(entry, targetLang) {
    const lang = normalizeLang(targetLang);
    if (!lang) return "";
    const source = normalizeTextKey(entry && entry.key);
    if (!source) return "";
    const langMap = localeStringsByLang[lang] || {};

    const langKey = resolveEntryLanguageKey(entry);
    if (langKey && langMap[langKey]) {
      return normalizeTextKey(langMap[langKey]);
    }
    if (langMap[source]) {
      return normalizeTextKey(langMap[source]);
    }
    return "";
  }

  function applyEntryTranslation(entry, translated) {
    const value = String(translated || "").trim();
    if (!entry || !value) return;

    if (entry.type === "text") {
      const source = String(entry.source || "");
      const trimmed = String(entry.key || "");
      const next = source.includes(trimmed) ? source.replace(trimmed, value) : value;
      entry.node.nodeValue = next;
      return;
    }

    if (entry.type === "attr" && entry.el) {
      const source = String(entry.source || "");
      const trimmed = String(entry.key || "");
      const next = source.includes(trimmed) ? source.replace(trimmed, value) : value;
      entry.el.setAttribute(entry.attr, next);
    }
  }

  async function applyTranslation(targetLang) {
    if (!config) return;

    if (!config.enabled) {
      restoreOriginalContent();
      document.documentElement.setAttribute("lang", targetLang || defaultLang);
      return;
    }

    if (targetLang === defaultLang) {
      restoreOriginalContent();
      document.documentElement.setAttribute("lang", defaultLang);
      return;
    }

    if (busy) {
      pending = true;
      return;
    }

    busy = true;

    try {
      const normalizedTarget = normalizeLang(targetLang);
      const targetBundle = await loadLocaleBundle(normalizedTarget);
      buildLocaleStringMap(normalizedTarget, targetBundle);

      const entries = collectEntries();
      const unique = [];
      const seen = new Set();

      entries.forEach((entry) => {
        const dictionaryTranslated = resolveDictionaryTranslation(entry, normalizedTarget);
        if (dictionaryTranslated) {
          applyEntryTranslation(entry, dictionaryTranslated);
          translatedCache.set(`${normalizedTarget}::${entry.key}`, dictionaryTranslated);
          return;
        }

        const sourceKey = normalizeTextKey(entry.key || "");
        const cacheKey = `${normalizedTarget}::${sourceKey}`;
        if (translatedCache.has(cacheKey)) {
          applyEntryTranslation(entry, translatedCache.get(cacheKey));
          return;
        }

        if (!sourceKey || seen.has(sourceKey)) return;
        seen.add(sourceKey);
        unique.push(sourceKey);
      });

      if (unique.length) {
        await fetchTranslations(unique, normalizedTarget);
      }

      entries.forEach((entry) => {
        const cacheKey = `${normalizedTarget}::${entry.key}`;
        const translated = translatedCache.get(cacheKey);
        if (!translated) return;
        applyEntryTranslation(entry, translated);
      });

      document.documentElement.setAttribute("lang", normalizedTarget);
    } finally {
      busy = false;
      if (pending) {
        pending = false;
        await applyTranslation(currentLang);
      }
    }
  }

  function debounceTranslate() {
    if (currentLang === defaultLang) return;
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
      applyTranslation(currentLang).catch(() => {});
    }, 250);
  }

  function startObserver() {
    if (observer || !document.body) return;
    observer = new MutationObserver(() => {
      debounceTranslate();
    });
    observer.observe(document.body, {
      childList: true,
      subtree: true,
      characterData: true,
      attributes: true,
      attributeFilter: ATTRS,
    });
  }

  async function persistLanguage(lang) {
    try {
      await requestJson(`${API_URL}?action=set_lang`, {
        method: "POST",
        credentials: "same-origin",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ action: "set_lang", lang }),
      });
    } catch (e) {
      // Keep UI usable even if persistence API fails.
    }
  }

  async function setLanguage(lang, persist = true) {
    const normalized = normalizeLang(lang);
    if (!normalized || !config.allowed_map || !config.allowed_map[normalized]) return;

    currentLang = normalized;
    updateSwitcherState();

    if (persist) {
      await persistLanguage(normalized);
    }

    try {
      const defaultBundle = await loadLocaleBundle(defaultLang);
      const targetBundle = normalized === defaultLang ? defaultBundle : await loadLocaleBundle(normalized);
      buildLocaleStringMap(defaultLang, defaultBundle);
      buildLocaleStringMap(normalized, targetBundle);
      localeKeyIndex = buildLocaleKeyIndex([defaultBundle, targetBundle]);
    } catch (e) {
      // Keep UI responsive even when locale file loading fails.
    }

    await applyTranslation(normalized);
  }

  function exposeGlobalLanguageHandler() {
    window.__omuHandleLanguageChange = (lang) => {
      const normalized = normalizeLang(lang);
      if (!normalized) return;

      if (!config || !config.allowed_map || !config.allowed_map[normalized]) {
        document.cookie = `omu_lang=${encodeURIComponent(normalized)}; path=/; max-age=31536000; samesite=Lax`;
        window.location.reload();
        return;
      }

      setLanguage(normalized).catch(() => {
        document.cookie = `omu_lang=${encodeURIComponent(normalized)}; path=/; max-age=31536000; samesite=Lax`;
        window.location.reload();
      });
    };
  }

  function buildSwitcherOptions(languages) {
    return languages
      .map((lang) => {
        const code = normalizeLang(lang.code);
        if (!code) return "";
        let label = sanitizeLanguageLabel(lang.native_label || lang.label || "");
        if (code === "ko") label = "한국어";
        if (code === "en") label = "English";
        if (!label) label = code.toUpperCase();
        return `<option value="${code}">${label}</option>`;
      })
      .join("");
  }

  function buildSwitcherButtons(languages) {
    return languages
      .map((lang) => {
        const code = normalizeLang(lang.code);
        if (!code) return "";

        let label = sanitizeLanguageLabel(lang.native_label || lang.label || "");
        if (code === "ko") label = "한국어";
        if (code === "en") label = "English";
        if (!label) label = code.toUpperCase();

        const title = escapeHtmlAttr(`${label} (${code.toUpperCase()})`);
        const flagAsset = getLanguageFlagAsset(code);
        const abbr = getLanguageAbbr(code);
        const iconHtml = flagAsset
          ? `<img class="omu-lang-flag-icon" src="${escapeHtmlAttr(flagAsset)}" alt="" aria-hidden="true" onerror="this.style.display='none';var n=this.nextElementSibling;if(n){n.style.display='inline-flex';}" /><span class="omu-lang-flag-fallback" style="display:none" aria-hidden="true">${escapeHtmlAttr(abbr)}</span>`
          : `<span class="omu-lang-flag-fallback omu-lang-flag-fallback-inline" style="display:inline-flex" aria-hidden="true">${escapeHtmlAttr(abbr)}</span>`;
        return `<button type="button" class="omu-lang-flag-btn" data-omu-lang-btn="${code}" aria-label="${title}" title="${title}" aria-pressed="false">${iconHtml}</button>`;
      })
      .join("");
  }

  function ensureSwitcherStyles() {
    if (document.getElementById("omu-lang-switcher-style")) return;

    const style = document.createElement("style");
    style.id = "omu-lang-switcher-style";
    style.textContent = `
      [data-omu-lang-switcher] {
        display: inline-flex;
        align-items: center;
        max-width: 100%;
      }
      .omu-lang-switcher-wrap {
        display: inline-flex;
        align-items: center;
        gap: .3rem;
        min-height: 2.2rem;
        padding: .18rem .38rem;
        border-radius: 9999px;
        border: 1px solid rgba(255, 255, 255, .28);
        background: rgba(10, 10, 15, .75);
        backdrop-filter: blur(8px);
      }
      .omu-lang-switcher-flags {
        display: inline-flex;
        align-items: center;
        gap: .24rem;
      }
      .omu-lang-flag-btn {
        width: 1.72rem;
        height: 1.72rem;
        border-radius: 9999px;
        border: 1px solid rgba(255, 255, 255, .18);
        background: rgba(255, 255, 255, .06);
        color: #fff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0;
        line-height: 1;
        cursor: pointer;
        transition: all .15s ease;
      }
      .omu-lang-flag-icon {
        width: 1.02rem;
        height: 1.02rem;
        border-radius: 9999px;
        object-fit: cover;
        display: block;
        pointer-events: none;
      }
      .omu-lang-flag-fallback {
        display: none;
        width: 1.02rem;
        height: 1.02rem;
        border-radius: 9999px;
        font-size: .54rem;
        font-weight: 700;
        letter-spacing: .02em;
        align-items: center;
        justify-content: center;
        color: #fff;
        background: rgba(255, 255, 255, .14);
        pointer-events: none;
      }
      .omu-lang-flag-fallback-inline {
        display: inline-flex;
      }
      .omu-lang-flag-btn:hover {
        border-color: rgba(255, 255, 255, .45);
        background: rgba(255, 255, 255, .14);
      }
      .omu-lang-flag-btn.is-active {
        border-color: rgba(129, 140, 248, .95);
        background: rgba(99, 102, 241, .24);
        box-shadow: 0 0 0 1px rgba(129, 140, 248, .35) inset;
      }
      .omu-lang-flag-btn:focus-visible {
        outline: 2px solid rgba(129, 140, 248, .95);
        outline-offset: 1px;
      }
      .omu-lang-switcher-select {
        position: absolute !important;
        width: 1px !important;
        height: 1px !important;
        margin: -1px !important;
        padding: 0 !important;
        border: 0 !important;
        clip: rect(0, 0, 0, 0) !important;
        clip-path: inset(50%) !important;
        overflow: hidden !important;
        white-space: nowrap !important;
        appearance: none;
      }
      @media (max-width: 1024px) {
        .omu-lang-switcher-wrap {
          padding: .16rem .34rem;
        }
        .omu-lang-flag-btn {
          width: 1.62rem;
          height: 1.62rem;
        }
        .omu-lang-flag-icon,
        .omu-lang-flag-fallback {
          width: .98rem;
          height: .98rem;
        }
      }
      @media (max-width: 480px) {
        .omu-lang-switcher-wrap {
          padding: .14rem .28rem;
          gap: .22rem;
        }
        .omu-lang-switcher-flags {
          gap: .2rem;
        }
        .omu-lang-flag-btn {
          width: 1.5rem;
          height: 1.5rem;
        }
        .omu-lang-flag-icon,
        .omu-lang-flag-fallback {
          width: .9rem;
          height: .9rem;
        }
      }
    `;

    document.head.appendChild(style);
  }

  function mountSwitchers() {
    const mounts = document.querySelectorAll("[data-omu-lang-switcher]");
    if (!mounts.length || !config) return;

    ensureSwitcherStyles();

    const optionsHtml = buildSwitcherOptions(config.languages || []);
    const buttonsHtml = buildSwitcherButtons(config.languages || []);

    mounts.forEach((mount) => {
      if (!(mount instanceof HTMLElement)) return;
      mount.setAttribute("data-i18n-ignore", "1");
      mount.innerHTML = `
        <div class="omu-lang-switcher-wrap" role="group" aria-label="Language switcher">
          <div class="omu-lang-switcher-flags">
            ${buttonsHtml}
          </div>
          <select
            data-omu-lang-select
            onchange="window.__omuHandleLanguageChange && window.__omuHandleLanguageChange(this.value)"
            class="omu-lang-switcher-select"
            aria-label="Language"
          >
            ${optionsHtml}
          </select>
        </div>
      `;
      mount.setAttribute("data-omu-lang-mounted", "1");
    });

    document.querySelectorAll("[data-omu-lang-select]").forEach((select) => {
      if (!(select instanceof HTMLSelectElement)) return;
      select.value = currentLang;
      select.addEventListener("change", () => {
        setLanguage(select.value).catch(() => {});
      });
      select.addEventListener("input", () => {
        setLanguage(select.value).catch(() => {});
      });
    });

    document.querySelectorAll("[data-omu-lang-btn]").forEach((button) => {
      if (!(button instanceof HTMLButtonElement)) return;
      button.addEventListener("click", () => {
        const code = normalizeLang(button.getAttribute("data-omu-lang-btn") || "");
        if (!code) return;
        setLanguage(code).catch(() => {});
      });
    });

    updateSwitcherState();
  }

  function bindDelegatedSwitcherListener() {
    if (delegatedListenerBound) return;
    delegatedListenerBound = true;

    const handle = (event) => {
      const target = event && event.target;
      if (!target) return;

      if (target instanceof HTMLSelectElement && target.matches("[data-omu-lang-select]")) {
        setLanguage(target.value).catch(() => {});
        return;
      }

      if (target instanceof HTMLElement) {
        const button = target.closest("[data-omu-lang-btn]");
        if (button instanceof HTMLButtonElement) {
          const code = normalizeLang(button.getAttribute("data-omu-lang-btn") || "");
          if (code) setLanguage(code).catch(() => {});
        }
      }
    };

    document.addEventListener("change", handle, true);
    document.addEventListener("input", handle, true);
    document.addEventListener("click", handle, true);
  }

  async function init() {
    try {
      try {
        config = await requestJson(`${API_URL}?action=config`, {
          credentials: "same-origin",
          headers: { Accept: "application/json" },
        });
      } catch (e) {
        const fallbackDefault = normalizeLang(document.documentElement.getAttribute("lang") || "ko") || "ko";
        const fallbackCurrent = normalizeLang(getCookie("omu_lang")) || fallbackDefault;
        config = {
          enabled: true,
          default_lang: fallbackDefault,
          current_lang: fallbackCurrent,
          languages: [
            { code: "ko", label: "Korean", native_label: "한국어" },
            { code: "en", label: "English", native_label: "English" },
          ],
          auto_translate: false,
        };
      }

      if (!config) return;

      config.enabled = !!config.enabled;
      config.languages = normalizeLanguageList(config.languages);

      if (!config.languages.length) {
        config.languages = normalizeLanguageList([
          { code: "ko", label: "Korean", native_label: "한국어" },
          { code: "en", label: "English", native_label: "English" },
        ]);
      }

      defaultLang = normalizeLang(config.default_lang || "ko") || "ko";

      const allowedMap = {};
      (config.languages || []).forEach((lang) => {
        const code = normalizeLang(lang.code);
        if (code) allowedMap[code] = true;
      });

      if (!allowedMap[defaultLang]) {
        allowedMap[defaultLang] = true;
        config.languages = [
          { code: defaultLang, label: defaultLang.toUpperCase(), native_label: defaultLang.toUpperCase() },
        ].concat(config.languages || []);
      }

      config.allowed_map = allowedMap;

      currentLang = normalizeLang(config.current_lang || defaultLang);
      if (!config.allowed_map[currentLang]) {
        currentLang = defaultLang;
      }

      try {
        const defaultBundle = await loadLocaleBundle(defaultLang);
        const currentBundle = currentLang === defaultLang ? defaultBundle : await loadLocaleBundle(currentLang);
        buildLocaleStringMap(defaultLang, defaultBundle);
        buildLocaleStringMap(currentLang, currentBundle);
        localeKeyIndex = buildLocaleKeyIndex([defaultBundle, currentBundle]);
      } catch (e) {
        localeKeyIndex = {};
        localeStringsByLang = {};
      }

      exposeGlobalLanguageHandler();
      bindDelegatedSwitcherListener();
      mountSwitchers();

      if (config.enabled) {
        startObserver();
      }

      if (config.enabled && currentLang !== defaultLang) {
        await applyTranslation(currentLang);
      } else {
        document.documentElement.setAttribute("lang", currentLang || defaultLang);
      }
    } finally {
      clearI18nBooting();
    }
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", () => {
      init().catch(() => {});
    });
  } else {
    init().catch(() => {});
  }
})();
