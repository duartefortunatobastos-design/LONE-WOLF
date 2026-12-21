(function () {
    const supportedLanguageCodes = () =>
        (window.SITE_LANGUAGES || []).map((item) => item.code);

    function normalizeLanguage(lang) {
        if (!lang) return "pt";
        const codes = supportedLanguageCodes();
        if (codes.includes(lang)) return lang;
        if (lang.startsWith("pt") && codes.includes("pt")) return "pt";
        if (codes.includes("en")) return "en";
        return "pt";
    }

    function getSavedLanguage() {
        return normalizeLanguage(
            localStorage.getItem("siteLanguage") || localStorage.getItem("lang") || "pt"
        );
    }

    function getLocalePack(group, lang) {
        const packs = window.I18N_LOCALES?.[group] || {};
        if (packs[lang]) return packs[lang];
        if (lang === "pt-br" && packs.pt) return packs.pt;
        if (lang.startsWith("pt") && packs.pt) return packs.pt;
        return packs.en || packs.pt || null;
    }

    function getHtmlLang(code) {
        const found = (window.SITE_LANGUAGES || []).find((item) => item.code === code);
        return found?.html || (code === "pt" ? "pt-PT" : code);
    }

    function readLocalizedAttribute(element, lang) {
        const chain = [lang];
        if (lang === "pt-br") chain.push("pt");
        if (lang.startsWith("pt") && lang !== "pt" && lang !== "pt-br") chain.push("pt");
        chain.push("en", "pt");

        const seen = new Set();
        for (const code of chain) {
            if (seen.has(code)) continue;
            seen.add(code);
            const value = element.getAttribute(`data-${code}`);
            if (value) return value;
        }
        return null;
    }

    function applyHeaderTranslations(lang) {
        document.querySelectorAll(".lw-i18n, [data-pt]").forEach((element) => {
            const value = readLocalizedAttribute(element, lang);
            if (value !== null) {
                element.textContent = value;
            }
        });
    }

    function applyFooterTranslations(lang) {
        const dictionary = getLocalePack("footer", lang);
        if (!dictionary) return;

        document.querySelectorAll("[data-footer-i18n]").forEach((element) => {
            const key = element.getAttribute("data-footer-i18n");
            if (dictionary[key]) {
                element.textContent = dictionary[key];
            }
        });
    }

    function applyCookieTranslations(lang) {
        const dictionary = getLocalePack("cookie", lang);
        if (!dictionary) return;

        document.querySelectorAll("[data-cookie-i18n]").forEach((element) => {
            const key = element.getAttribute("data-cookie-i18n");
            if (!dictionary[key]) return;

            if (key === "text") {
                element.innerHTML = dictionary.textHtml;
            } else {
                element.textContent = dictionary[key];
            }
        });
    }

    function resolvePageDictionary(lang) {
        if (!window.pageTranslations) return null;
        if (window.pageTranslations[lang]) return window.pageTranslations[lang];
        if (lang === "pt-br" && window.pageTranslations.pt) return window.pageTranslations.pt;
        if (lang.startsWith("pt") && window.pageTranslations.pt) return window.pageTranslations.pt;
        if (window.pageTranslations.en) return window.pageTranslations.en;
        return window.pageTranslations.pt || null;
    }

    function applyPageTranslations(lang) {
        const dictionary = resolvePageDictionary(lang);
        if (!dictionary) return;

        document.querySelectorAll("[data-i18n]").forEach((element) => {
            const key = element.getAttribute("data-i18n");
            if (!dictionary[key]) return;

            const value = dictionary[key];
            if (value.includes("\n") || value.includes("<br")) {
                element.innerHTML = value.replace(/\n/g, "<br>");
            } else {
                element.textContent = value;
            }
        });

        document.querySelectorAll("[data-i18n-alt]").forEach((element) => {
            const key = element.getAttribute("data-i18n-alt");
            if (dictionary[key]) {
                element.setAttribute("alt", dictionary[key]);
            }
        });

        document.querySelectorAll("[data-label-key]").forEach((element) => {
            const key = element.getAttribute("data-label-key");
            if (dictionary[key]) {
                element.setAttribute("data-label", dictionary[key]);
            }
        });

        document.querySelectorAll("[data-i18n-placeholder]").forEach((element) => {
            const key = element.getAttribute("data-i18n-placeholder");
            if (dictionary[key]) {
                element.setAttribute("placeholder", dictionary[key]);
            }
        });

        if (dictionary.pageTitle) {
            document.title = dictionary.pageTitle;
        }
    }

    function langFlagSrc(iso) {
        const code = String(iso || "pt")
            .toLowerCase()
            .replace(/[^a-z]/g, "");
        return `assets/flags/${code || "pt"}.svg`;
    }

    function updateLanguageSwitcher(lang) {
        const flagEl = document.getElementById("lw-lang-current-flag");
        const codeEl = document.getElementById("lw-lang-current-code");
        const meta = (window.SITE_LANGUAGES || []).find((item) => item.code === lang);

        document.querySelectorAll(".lw-lang-option").forEach((button) => {
            const active = button.getAttribute("data-lang") === lang;
            button.classList.toggle("is-active", active);
            button.setAttribute("aria-selected", active ? "true" : "false");
        });

        if (meta && flagEl) {
            const iso =
                meta.iso ||
                (lang === "pt-br" ? "br" : lang === "uk" ? "ua" : lang === "zh" ? "cn" : lang.split("-")[0]);
            flagEl.src = langFlagSrc(iso);
        }
        if (codeEl) {
            codeEl.textContent =
                lang === "pt-br" ? "BR" : lang.split("-")[0].toUpperCase();
        }
    }

    function applyFullPageLanguage(lang) {
        applyHeaderTranslations(lang);
        applyFooterTranslations(lang);
        applyCookieTranslations(lang);
        applyPageTranslations(lang);
        updateLanguageSwitcher(lang);
    }

    window.setLanguage = function setLanguage(lang) {
        if (!lang) return;

        lang = normalizeLanguage(lang);
        document.documentElement.lang = getHtmlLang(lang);
        document.documentElement.dir = lang === "ar" ? "rtl" : "ltr";
        localStorage.setItem("siteLanguage", lang);
        localStorage.setItem("lang", lang);

        if (lang === "pt-br" && window.pageTranslations && !window.pageTranslations["pt-br"]) {
            window.pageTranslations["pt-br"] = {
                ...(window.pageTranslations.pt || {}),
            };
        }

        applyFullPageLanguage(lang);

        document.dispatchEvent(
            new CustomEvent("lw:language-changed", { detail: { lang } })
        );
    };

    function initLanguage() {
        const picker = document.getElementById("lw-lang-picker");
        const toggle = document.getElementById("lw-lang-toggle");
        const panel = document.getElementById("lw-lang-menu");

        const savedLanguage = getSavedLanguage();
        window.setLanguage(savedLanguage);

        if (!picker || !toggle || !panel) return;

        const closePanel = () => {
            picker.classList.remove("is-open");
            toggle.setAttribute("aria-expanded", "false");
            panel.hidden = true;
        };

        const openPanel = () => {
            document.querySelectorAll(".lw-nav-dropdown.is-open").forEach((dropdown) => {
                dropdown.classList.remove("is-open");
                dropdown.querySelector(".lw-nav-dropdown-toggle")?.setAttribute("aria-expanded", "false");
            });
            picker.classList.add("is-open");
            toggle.setAttribute("aria-expanded", "true");
            panel.hidden = false;
        };

        toggle.addEventListener("click", (event) => {
            event.preventDefault();
            event.stopPropagation();
            if (picker.classList.contains("is-open")) {
                closePanel();
            } else {
                openPanel();
            }
        });

        panel.addEventListener("click", (event) => {
            event.stopPropagation();
            const option = event.target.closest(".lw-lang-option");
            if (!option) return;
            event.preventDefault();
            window.setLanguage(option.getAttribute("data-lang"));
            closePanel();
        });

        document.addEventListener("click", () => {
            if (picker.classList.contains("is-open")) closePanel();
        });

        document.addEventListener("keydown", (event) => {
            if (event.key === "Escape") closePanel();
        });
    }

    function initNavDropdown() {
        document.querySelectorAll(".lw-nav-dropdown-toggle").forEach((button) => {
            button.addEventListener("click", (event) => {
                event.preventDefault();
                event.stopPropagation();

                const dropdown = button.closest(".lw-nav-dropdown");
                if (!dropdown) return;

                const willOpen = !dropdown.classList.contains("is-open");

                document.querySelectorAll(".lw-nav-dropdown.is-open").forEach((item) => {
                    if (item !== dropdown) {
                        item.classList.remove("is-open");
                        item.querySelector(".lw-nav-dropdown-toggle")?.setAttribute("aria-expanded", "false");
                    }
                });

                dropdown.classList.toggle("is-open", willOpen);
                button.setAttribute("aria-expanded", willOpen ? "true" : "false");
            });
        });

        document.addEventListener("click", () => {
            document.querySelectorAll(".lw-nav-dropdown.is-open").forEach((dropdown) => {
                dropdown.classList.remove("is-open");
                dropdown.querySelector(".lw-nav-dropdown-toggle")?.setAttribute("aria-expanded", "false");
            });
        });
    }

    function initMobileMenu() {
        const header = document.querySelector(".lw-header");
        const toggle = document.querySelector(".lw-nav-toggle");
        const menuLinks = document.querySelectorAll(".lw-nav-link:not(.lw-nav-dropdown-toggle), .lw-nav-dropdown-menu a");

        if (!header || !toggle) return;

        toggle.addEventListener("click", () => {
            const isOpen = header.classList.toggle("menu-open");
            toggle.setAttribute("aria-expanded", isOpen ? "true" : "false");
        });

        menuLinks.forEach((link) => {
            link.addEventListener("click", () => {
                header.classList.remove("menu-open");
                toggle.setAttribute("aria-expanded", "false");
            });
        });
    }

    function initHeaderScroll() {
        const header = document.querySelector(".lw-header");
        if (!header) return;

        const sync = () => header.classList.toggle("is-scrolled", window.scrollY > 10);
        sync();
        window.addEventListener("scroll", sync, { passive: true });
    }

    function initReveal() {
        const revealElements = document.querySelectorAll(".reveal-page");
        if (!revealElements.length) {
            document.documentElement.classList.add("lw-js-ready");
            return;
        }

        const show = (element) => {
            element.classList.add("reveal-visible");
        };

        const showAll = () => {
            revealElements.forEach(show);
            document.documentElement.classList.add("lw-js-ready");
        };

        if (!("IntersectionObserver" in window) || window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
            showAll();
            return;
        }

        const revealObserver = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    show(entry.target);
                    revealObserver.unobserve(entry.target);
                });
            },
            { threshold: 0.08, rootMargin: "0px 0px -8% 0px" }
        );

        revealElements.forEach((element, index) => {
            element.style.transitionDelay = `${Math.min(index * 0.03, 0.24)}s`;
            revealObserver.observe(element);
        });

        requestAnimationFrame(() => {
            revealElements.forEach((element) => {
                const box = element.getBoundingClientRect();
                if (box.top < window.innerHeight && box.bottom > 0) {
                    show(element);
                    revealObserver.unobserve(element);
                }
            });
        });

        window.setTimeout(showAll, 1600);
    }

    function initCookieBanner() {
        const banner = document.getElementById("cookie-banner");
        const btnFechar = document.getElementById("cookie-fechar");
        const btnAceitar = document.getElementById("cookie-aceitar");
        const storageKey = "lonewolfCookieConsent";

        if (!banner) return;

        function hideBanner() {
            banner.classList.remove("is-visible");
            banner.hidden = true;
        }

        function showBanner() {
            banner.hidden = false;
            requestAnimationFrame(() => banner.classList.add("is-visible"));
        }

        let jaAceitou = false;

        try {
            jaAceitou = localStorage.getItem(storageKey) === "accepted";
        } catch (error) {
            jaAceitou = false;
        }

        if (jaAceitou) {
            hideBanner();
        } else {
            showBanner();
        }

        btnFechar?.addEventListener("click", hideBanner);

        btnAceitar?.addEventListener("click", () => {
            try {
                localStorage.setItem(storageKey, "accepted");
            } catch (error) {
                /* navegador sem suporte ou modo privado */
            }
            hideBanner();
        });
    }

    window.abrirWhatsappFooter = function abrirWhatsappFooter() {
        const numero = "351969758699";
        const mensagem = "Olá, vim através do site Lone Wolf e gostava de obter mais informações.";
        window.open(`https://wa.me/${numero}?text=${encodeURIComponent(mensagem)}`, "_blank");
    };

    function initCountUp() {
        const nodes = document.querySelectorAll(".js-countup");
        if (!nodes.length) return;

        const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

        function pad(value) {
            return String(value).padStart(2, "0");
        }

        function parseTime(value) {
            const parts = String(value).split(":").map((part) => parseInt(part, 10) || 0);
            if (parts.length === 3) {
                return { seconds: parts[0] * 3600 + parts[1] * 60 + parts[2], parts: 3 };
            }
            return { seconds: parts[0] * 60 + (parts[1] || 0), parts: 2 };
        }

        function formatTime(totalSeconds, parts) {
            const hours = Math.floor(totalSeconds / 3600);
            const minutes = Math.floor((totalSeconds % 3600) / 60);
            const seconds = totalSeconds % 60;
            if (parts === 3) {
                return `${hours}:${pad(minutes)}:${pad(seconds)}`;
            }
            return `${minutes}:${pad(seconds)}`;
        }

        function setFinal(element) {
            const type = element.dataset.countType || "number";
            const suffix = element.dataset.countSuffix || "";
            if (type === "time") {
                element.textContent = element.dataset.countValue || element.textContent;
                return;
            }
            element.textContent = `${element.dataset.countValue || "0"}${suffix}`;
        }

        function animate(element) {
            if (element.dataset.counted === "1") return;
            element.dataset.counted = "1";

            if (reduceMotion) {
                setFinal(element);
                return;
            }

            const type = element.dataset.countType || "number";
            const suffix = element.dataset.countSuffix || "";
            const duration = 1400;
            const start = performance.now();

            if (type === "time") {
                const parsed = parseTime(element.dataset.countValue || "0:00");
                const tick = (now) => {
                    const progress = Math.min((now - start) / duration, 1);
                    const eased = 1 - Math.pow(1 - progress, 3);
                    const current = Math.round(parsed.seconds * eased);
                    element.textContent = formatTime(current, parsed.parts);
                    if (progress < 1) {
                        requestAnimationFrame(tick);
                    } else {
                        setFinal(element);
                    }
                };
                requestAnimationFrame(tick);
                return;
            }

            const target = parseFloat(element.dataset.countValue || "0");
            const tick = (now) => {
                const progress = Math.min((now - start) / duration, 1);
                const eased = 1 - Math.pow(1 - progress, 3);
                element.textContent = `${Math.round(target * eased)}${suffix}`;
                if (progress < 1) {
                    requestAnimationFrame(tick);
                } else {
                    setFinal(element);
                }
            };
            requestAnimationFrame(tick);
        }

        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    animate(entry.target);
                    observer.unobserve(entry.target);
                });
            },
            { threshold: 0.45 }
        );

        nodes.forEach((node) => observer.observe(node));
    }

    function initRaceFilters() {
        const filters = document.getElementById("races-filters");
        const cards = document.querySelectorAll(".race-card");
        if (!filters || !cards.length) return;

        filters.addEventListener("click", (event) => {
            const button = event.target.closest(".races-filter");
            if (!button) return;

            filters.querySelectorAll(".races-filter").forEach((item) => item.classList.remove("is-active"));
            button.classList.add("is-active");

            const key = button.dataset.filter;
            cards.forEach((card) => {
                const show = key === "all" || card.dataset.distancia === key || card.dataset.ano === key;
                card.classList.toggle("is-hidden", !show);
            });
        });
    }

    document.addEventListener("DOMContentLoaded", () => {
        initLanguage();
        initNavDropdown();
        initMobileMenu();
        initHeaderScroll();
        initReveal();
        initCountUp();
        initRaceFilters();
        initCookieBanner();
    });
})();
