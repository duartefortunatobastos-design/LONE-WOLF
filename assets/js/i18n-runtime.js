(function () {
    const CACHE_VERSION = "v2";
    const MAX_CONCURRENT = 4;

    function pageId() {
        return document.body?.dataset?.pageId || "index";
    }

    function storageKey(lang) {
        return `lw_i18n_${CACHE_VERSION}_${pageId()}_${lang}`;
    }

    function memoryKey(lang, text) {
        return `${lang}::${text}`;
    }

    const memory = new Map();

    function getSourceDictionary() {
        const pages = window.pageTranslations || {};
        return pages.en || pages.pt || {};
    }

    function loadPersisted(lang) {
        try {
            const raw = localStorage.getItem(storageKey(lang));
            return raw ? JSON.parse(raw) : {};
        } catch {
            return {};
        }
    }

    function savePersisted(lang, dict) {
        try {
            localStorage.setItem(storageKey(lang), JSON.stringify(dict));
        } catch {
            /* quota */
        }
    }

    async function translateWithSource(text, lang, source) {
        if (!text || !lang) return text;
        if (lang === "pt" || lang === "pt-br" || lang === "en") return text;

        const mem = memory.get(memoryKey(lang, text));
        if (mem) return mem;

        const url =
            "i18n-translate.php?lang=" +
            encodeURIComponent(lang) +
            "&source=" +
            encodeURIComponent(source || "en") +
            "&q=" +
            encodeURIComponent(text);
        const res = await fetch(url, { credentials: "same-origin" });
        if (!res.ok) return text;
        const data = await res.json();
        const out = typeof data.text === "string" && data.text !== "" ? data.text : text;
        memory.set(memoryKey(lang, text), out);
        return out;
    }

    async function mapWithConcurrency(items, worker, limit) {
        const results = new Array(items.length);
        let index = 0;

        async function run() {
            while (index < items.length) {
                const i = index++;
                results[i] = await worker(items[i], i);
            }
        }

        const runners = [];
        for (let i = 0; i < Math.min(limit, items.length); i++) {
            runners.push(run());
        }
        await Promise.all(runners);
        return results;
    }

    async function ensurePageLocale(lang) {
        if (!lang || lang === "pt" || lang === "en") {
            return;
        }

        window.pageTranslations = window.pageTranslations || {};
        const source = getSourceDictionary();
        const persisted = loadPersisted(lang);
        const dict = { ...source, ...persisted, ...(window.pageTranslations[lang] || {}) };

        const keysOnPage = new Set();
        document.querySelectorAll("[data-i18n]").forEach((el) => {
            const key = el.getAttribute("data-i18n");
            if (key) keysOnPage.add(key);
        });

        const ptSource = window.pageTranslations?.pt || {};
        const jobs = [];
        keysOnPage.forEach((key) => {
            if (persisted[key]) {
                dict[key] = persisted[key];
                return;
            }
            const base = source[key] || ptSource[key];
            if (!base) return;
            if (dict[key] && dict[key] !== base) return;
            jobs.push({ key, text: base, fromPt: !source[key] && !!ptSource[key] });
        });

        if (jobs.length) {
            const translated = await mapWithConcurrency(
                jobs,
                async (job) => {
                    const text = await translateWithSource(job.text, lang, job.fromPt ? "pt" : "en");
                    return { key: job.key, text };
                },
                MAX_CONCURRENT
            );
            translated.forEach((item) => {
                if (item?.key) dict[item.key] = item.text;
            });
        }

        const dataNodes = [...document.querySelectorAll("[data-pt]")].filter(
            (el) => !el.classList.contains("lw-i18n")
        );
        const attrJobs = [];
        dataNodes.forEach((el, idx) => {
            if (el.getAttribute(`data-${lang}`)) return;
            const en = el.getAttribute("data-en");
            const pt = el.getAttribute("data-pt");
            const base = en || pt;
            if (!base) return;
            attrJobs.push({ idx, text: base.trim(), fromPt: !en && !!pt });
        });

        if (attrJobs.length) {
            const done = await mapWithConcurrency(
                attrJobs,
                async (job) => {
                    const t = await translateWithSource(job.text, lang, job.fromPt ? "pt" : "en");
                    return { idx: job.idx, text: t };
                },
                MAX_CONCURRENT
            );
            done.forEach((item) => {
                const el = dataNodes[item.idx];
                if (el && item.text) {
                    el.setAttribute(`data-${lang}`, item.text);
                }
            });
        }

        window.pageTranslations[lang] = dict;
        savePersisted(lang, dict);
    }

    window.lwEnsurePageLocale = ensurePageLocale;
})();