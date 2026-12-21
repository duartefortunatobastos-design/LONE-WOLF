<?php
if (defined("LW_HEADER_LOADED")) {
    return;
}
define("LW_HEADER_LOADED", true);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/i18n-attr.php";
require_once __DIR__ . "/lang-flag.php";
$uiLabels = require __DIR__ . "/ui-labels.php";
$siteLanguages = require __DIR__ . "/site-languages.php";
$lwDefaultLang = $siteLanguages[0] ?? ["iso" => "pt", "code" => "pt"];

$paginaAtual = basename($_SERVER['PHP_SELF']);
$nomeUser = $_SESSION["nome"] ?? "";
if ($nomeUser !== "") {
    $inicial = trim($nomeUser);
    $inicialUser = function_exists("mb_substr")
        ? mb_strtoupper(mb_substr($inicial, 0, 1))
        : strtoupper(substr($inicial, 0, 1));
} else {
    $inicialUser = "";
}

$navLinks = [
    ["href" => "index.php", "labelKey" => "home", "match" => ["index.php"]],
    ["href" => "sobre.php", "labelKey" => "athlete", "match" => ["sobre.php"]],
    ["href" => "provas.php", "labelKey" => "competitions", "match" => ["provas.php"]],
    ["href" => "galeria.php", "labelKey" => "gallery", "match" => ["galeria.php"]],
    ["href" => "loja.php", "labelKey" => "shop", "match" => ["loja.php", "produto.php", "carrinho.php", "checkout.php", "encomendas.php"]],
    ["href" => "contatos.php", "labelKey" => "contact", "match" => ["contatos.php"], "cta" => true],
];

$navMoreLinks = [
    ["href" => "historia.php", "labelKey" => "history", "match" => ["historia.php"]],
    ["href" => "rotina.php", "labelKey" => "training", "match" => ["rotina.php"]],
    ["href" => "patrocinadores.php", "labelKey" => "partners", "match" => ["patrocinadores.php", "patrocinador1.php", "patrocinador2.php", "patrocinador3.php", "patrocinador4.php"]],
    ["href" => "faq.php", "labelKey" => "faq", "match" => ["faq.php"]],
];

$navMoreActive = false;
foreach ($navMoreLinks as $moreLink) {
    if (in_array($paginaAtual, $moreLink["match"], true)) {
        $navMoreActive = true;
        break;
    }
}
?>

<header class="lw-header" id="site-header">
    <div class="lw-header-shell">
        <a href="index.php" class="lw-brand" aria-label="Lone Wolf — Início">
            <span class="lw-brand-mark" aria-hidden="true">LW</span>
            <span class="lw-brand-copy">
                <span class="lw-brand-title">LONE <strong>WOLF</strong></span>
                <span class="lw-brand-sub">Rui Bastos</span>
            </span>
        </a>

        <nav class="lw-nav" id="site-nav" aria-label="Navegação principal">
            <ul class="lw-nav-list">
                <?php foreach ($navLinks as $link): ?>
                    <?php
                    $ativo = in_array($paginaAtual, $link["match"], true);
                    $classes = "lw-nav-link";
                    if ($ativo) {
                        $classes .= " is-active";
                    }
                    if (!empty($link["cta"])) {
                        $classes .= " is-cta";
                    }
                    $labelPack = $uiLabels[$link["labelKey"]] ?? [];
                    ?>
                    <li>
                        <a href="<?= htmlspecialchars($link["href"]) ?>" class="<?= $classes ?>">
                            <span class="lw-i18n"<?= lw_i18n_attrs($labelPack) ?>><?= htmlspecialchars($labelPack["pt"] ?? "") ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
                <li class="lw-nav-dropdown<?= $navMoreActive ? " is-active-group" : "" ?>">
                    <button
                        type="button"
                        class="lw-nav-link lw-nav-dropdown-toggle<?= $navMoreActive ? " is-active" : "" ?>"
                        aria-expanded="false"
                        aria-haspopup="true"
                    >
                        <span class="lw-i18n"<?= lw_i18n_attrs($uiLabels["more"]) ?>><?= htmlspecialchars($uiLabels["more"]["pt"]) ?></span>
                        <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                    </button>
                    <ul class="lw-nav-dropdown-menu">
                        <?php foreach ($navMoreLinks as $moreLink): ?>
                            <?php
                            $moreActive = in_array($paginaAtual, $moreLink["match"], true);
                            $moreLabels = $uiLabels[$moreLink["labelKey"]] ?? [];
                            ?>
                            <li>
                                <a href="<?= htmlspecialchars($moreLink["href"]) ?>" class="<?= $moreActive ? "is-active" : "" ?>">
                                    <span class="lw-i18n"<?= lw_i18n_attrs($moreLabels) ?>><?= htmlspecialchars($moreLabels["pt"] ?? "") ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </li>
            </ul>
        </nav>

        <div class="lw-header-tools">
            <?php if (isset($_SESSION["user_id"])): ?>
                <div class="lw-account" title="<?= htmlspecialchars($nomeUser) ?>">
                    <span class="lw-account-avatar"><?= htmlspecialchars($inicialUser) ?></span>
                    <span class="lw-account-name"><?= htmlspecialchars($nomeUser) ?></span>
                </div>

                <?php if (isset($_SESSION["tipo"]) && $_SESSION["tipo"] === "admin"): ?>
                    <a href="admin_mensagens.php" class="lw-tool-btn" aria-label="Administração">
                        <i class="fa-solid fa-shield-halved"></i>
                        <span class="chat-notify-badge" id="chat-notify-badge" hidden>0</span>
                    </a>
                <?php else: ?>
                    <a href="minhas_mensagens.php" class="lw-tool-btn" aria-label="Mensagens">
                        <i class="fa-solid fa-envelope"></i>
                        <span class="chat-notify-badge" id="chat-notify-badge" hidden>0</span>
                    </a>
                <?php endif; ?>

                <a href="logout.php" class="lw-tool-text">
                    <span class="lw-i18n"<?= lw_i18n_attrs($uiLabels["logout"]) ?>><?= htmlspecialchars($uiLabels["logout"]["pt"]) ?></span>
                </a>
            <?php else: ?>
                <a href="login.php" class="lw-tool-cta">
                    <span class="lw-i18n"<?= lw_i18n_attrs($uiLabels["login"]) ?>><?= htmlspecialchars($uiLabels["login"]["pt"]) ?></span>
                </a>
            <?php endif; ?>

            <div class="lw-lang lw-lang-picker" id="lw-lang-picker">
                <button
                    type="button"
                    class="lw-lang-current"
                    id="lw-lang-toggle"
                    aria-haspopup="listbox"
                    aria-expanded="false"
                    aria-controls="lw-lang-menu"
                >
                    <?= lw_lang_flag_img($lwDefaultLang, "lw-lang-flag lw-lang-flag-img", 20, [
                        "id" => "lw-lang-current-flag",
                        "aria-hidden" => "true",
                    ]) ?>
                    <span class="lw-lang-code" id="lw-lang-current-code">PT</span>
                    <i class="fa-solid fa-chevron-down lw-lang-chevron" aria-hidden="true"></i>
                </button>
                <div class="lw-lang-panel" id="lw-lang-menu" role="listbox" aria-label="<?= htmlspecialchars($uiLabels["lang_choose"]["pt"]) ?>" hidden>
                    <p class="lw-lang-panel-title">
                        <span class="lw-i18n"<?= lw_i18n_attrs($uiLabels["lang_choose"]) ?>><?= htmlspecialchars($uiLabels["lang_choose"]["pt"]) ?></span>
                    </p>
                    <ul class="lw-lang-list">
                        <?php foreach ($siteLanguages as $lang): ?>
                            <li>
                                <button
                                    type="button"
                                    class="lw-lang-option"
                                    role="option"
                                    data-lang="<?= htmlspecialchars($lang["code"]) ?>"
                                    data-html-lang="<?= htmlspecialchars($lang["html"]) ?>"
                                    data-iso="<?= htmlspecialchars(lw_lang_flag_iso($lang)) ?>"
                                    data-code-label="<?= htmlspecialchars(strtoupper(str_replace("-", " ", $lang["code"]))) ?>"
                                >
                                    <?= lw_lang_flag_img($lang, "lw-lang-option-flag lw-lang-flag-img", 24, [
                                        "aria-hidden" => "true",
                                    ]) ?>
                                    <span class="lw-lang-option-text">
                                        <span class="lw-lang-option-name"><?= htmlspecialchars($lang["label"]) ?></span>
                                        <span class="lw-lang-option-region"><?= htmlspecialchars($lang["region"]) ?></span>
                                    </span>
                                </button>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>

        <button
            type="button"
            class="lw-nav-toggle"
            aria-label="Abrir menu"
            aria-expanded="false"
            aria-controls="site-nav"
        >
            <span></span>
            <span></span>
            <span></span>
        </button>
    </div>
</header>
<script>
window.SITE_LANGUAGES = <?= json_encode($siteLanguages, JSON_UNESCAPED_UNICODE) ?>;
</script>