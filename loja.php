<?php
require_once "includes/init.php";

$brunLoja = require __DIR__ . "/includes/brun-loja-data.php";
$brunDestaque = $brunLoja["destaque"];
$brunProdutos = $brunLoja["produtos"];
/** Código B-Run no checkout (aceita LONEWOLF / Lonewolf / LoneWolf). Ver também includes/brun-loja-data.php */
$brunCodigo = "LONEWOLF";
$brunLojaUrl = $brunLoja["loja_url"];

function brun_url_produto(string $handle): string
{
    return "https://b-run.es/products/" . rawurlencode($handle);
}

function brun_formatar_preco(float $valor): string
{
    return number_format($valor, 2, ",", ".") . " €";
}

function brun_img_url(string $url, int $width = 0): string
{
    if ($width <= 0) {
        return $url;
    }

    $sep = str_contains($url, "?") ? "&" : "?";

    return $url . $sep . "width=" . $width;
}

$brunI18nPt = [];
$brunI18nEn = [];
foreach ($brunProdutos as $idx => $produto) {
    $brunI18nPt["prod{$idx}Cat"] = $produto["categoria_pt"];
    $brunI18nPt["prod{$idx}Desc"] = $produto["desc_pt"];
    $brunI18nEn["prod{$idx}Cat"] = $produto["categoria_en"];
    $brunI18nEn["prod{$idx}Desc"] = $produto["desc_en"];
}

$pageTitle = "Loja | Lone Wolf";
$bodyClass = "pagina-loja shop-page content-page";
require_once "includes/head.php";
?>

<?php include "header.php"; ?>

<main class="pagina-loja shop-page-main">
    <section class="hero-loja">
        <div class="hero-conteudo reveal-page">
            <p class="hero-kicker" data-i18n="heroMini">Parceria oficial</p>
            <h1 data-i18n="heroTitle">Loja</h1>
            <p class="hero-texto" data-i18n="heroPhrase">
                Ténis de corrida B-Run Iberia — compra em b-run.es com o código do Rui e 10% de desconto.
            </p>
        </div>
    </section>

    <section class="ds-section brun-promo reveal-page" id="brun-promo">
        <div class="ds-container">
            <div class="brun-promo-inner">
                <div class="brun-promo-copy">
                    <p class="brun-promo-kicker" data-i18n="promoKicker">B-Run Iberia × Lone Wolf</p>
                    <h2 class="ds-title brun-promo-title" data-i18n="promoTitle">10% de desconto com o código do Lone Wolf</h2>
                    <p class="ds-text brun-promo-text" data-i18n="promoText">
                        A compra é feita diretamente no site oficial B-Run Iberia. No checkout, usa o promocode abaixo para obteres 10% de desconto e apoiares o projeto Lone Wolf.
                    </p>
                    <ol class="brun-promo-steps">
                        <li data-i18n="step1">Escolhe o modelo e carrega em Comprar</li>
                        <li data-i18n="step2">És redirecionado para b-run.es</li>
                        <li data-i18n="step3">No checkout, introduz o código <strong>LONEWOLF</strong></li>
                    </ol>
                </div>
                <div class="brun-code-card" aria-label="Código promocional" data-promo-code="<?= htmlspecialchars($brunCodigo) ?>">
                    <span class="brun-code-label" data-i18n="codeLabel">O teu código</span>
                    <div class="brun-code-row">
                        <code class="brun-code-value" id="brun-promo-code"><?= htmlspecialchars($brunCodigo) ?></code>
                        <button type="button" class="brun-code-btn" id="brun-copy-code" data-i18n-aria="codeCopyAria" aria-label="Copiar código">
                            <i class="fa-regular fa-copy" aria-hidden="true"></i>
                            <span data-i18n="codeCopy">Copiar</span>
                        </button>
                    </div>
                    <p class="brun-code-hint" id="brun-copy-feedback" role="status" aria-live="polite" data-i18n="codeCopied">Código copiado!</p>
                    <a href="<?= htmlspecialchars($brunLojaUrl) ?>" class="ds-btn ds-btn-secondary brun-store-link" target="_blank" rel="noopener noreferrer" data-i18n="visitStore">
                        Visitar b-run.es <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="ds-section ds-section--alt brun-featured">
        <div class="ds-container">
            <?php
            $d = $brunDestaque;
            $dUrl = brun_url_produto($d["handle"]);
            ?>
            <article class="brun-featured-card ds-card">
                <div class="brun-featured-media brun-product-media" data-brun-gallery>
                    <div class="brun-product-main">
                        <img src="<?= htmlspecialchars(brun_img_url($d["imagens"][0], 900)) ?>" alt="<?= htmlspecialchars($d["nome"]) ?>" width="800" height="800" loading="eager" fetchpriority="high" decoding="sync" data-brun-main>
                        <span class="brun-product-badge" data-i18n="featBadge"><?= htmlspecialchars($d["badge_pt"]) ?></span>
                    </div>
                    <div class="brun-product-thumbs" role="tablist" aria-label="Imagens do produto">
                        <?php foreach ($d["imagens"] as $i => $img): ?>
                            <button type="button" class="brun-thumb<?= $i === 0 ? " is-active" : "" ?>" role="tab" aria-selected="<?= $i === 0 ? "true" : "false" ?>" data-brun-thumb="<?= htmlspecialchars(brun_img_url($img, 900)) ?>">
                                <img src="<?= htmlspecialchars(brun_img_url($img, 120)) ?>" alt="" width="80" height="80" loading="eager" decoding="async">
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="brun-featured-body">
                    <p class="brun-product-cat" data-i18n="featCat"><?= htmlspecialchars($d["categoria_pt"]) ?></p>
                    <h2 class="ds-title brun-featured-name"><?= htmlspecialchars($d["nome"]) ?></h2>
                    <p class="ds-text brun-featured-desc" data-i18n="featDesc"><?= htmlspecialchars($d["desc_pt"]) ?></p>
                    <h3 class="brun-section-label" data-i18n="highlightsLabel">Destaques</h3>
                    <ul class="brun-highlights">
                        <li data-i18n="featH1">Placa de carbono integral · propulsão em ritmo de prova</li>
                        <li data-i18n="featH2">Ultraleve · pensado para maratona e meias maratonas</li>
                        <li data-i18n="featH3">Certificação World Athletics</li>
                    </ul>
                    <div class="brun-product-pricing">
                        <span class="brun-price-sale"><?= brun_formatar_preco($d["preco"]) ?></span>
                        <span class="brun-price-regular"><?= brun_formatar_preco($d["preco_antigo"]) ?></span>
                        <span class="brun-price-note" data-i18n="priceNote">Preços em b-run.es · código LONEWOLF no checkout</span>
                    </div>
                    <a href="<?= htmlspecialchars($dUrl) ?>" class="ds-btn ds-btn-primary brun-buy-btn" target="_blank" rel="noopener noreferrer sponsored" data-i18n="buyCta">
                        Comprar em b-run.es
                    </a>
                </div>
            </article>
        </div>
    </section>

    <section class="ds-section brun-catalog" id="catalogo">
        <div class="ds-container">
            <header class="brun-section-head">
                <p class="brun-promo-kicker" data-i18n="catalogKicker">Catálogo</p>
                <h2 class="ds-title" data-i18n="catalogTitle">Mais modelos B-Run</h2>
                <p class="ds-text" data-i18n="catalogText">Vários estilos para treino, estrada e competição. Cores e tamanhos disponíveis no site oficial.</p>
            </header>
            <div class="shop-products-grid brun-products-grid">
                <?php foreach ($brunProdutos as $idx => $p):
                    $pUrl = brun_url_produto($p["handle"]);
                    $emBreve = !empty($p["em_breve"]);
                    ?>
                    <article class="shop-product-card brun-product-card ds-card">
                        <div class="brun-product-media brun-product-media--compact" data-brun-gallery>
                            <div class="brun-product-main">
                                <img src="<?= htmlspecialchars(brun_img_url($p["imagens"][0], 700)) ?>" alt="<?= htmlspecialchars($p["nome"]) ?>" width="600" height="600" loading="eager" decoding="async" data-brun-main>
                                <?php if ($emBreve): ?>
                                    <span class="brun-product-badge brun-product-badge--soon" data-i18n="soonBadge">Em breve</span>
                                <?php endif; ?>
                            </div>
                            <?php if (count($p["imagens"]) > 1): ?>
                                <div class="brun-product-thumbs brun-product-thumbs--compact">
                                    <?php foreach ($p["imagens"] as $i => $img): ?>
                                        <button type="button" class="brun-thumb<?= $i === 0 ? " is-active" : "" ?>" data-brun-thumb="<?= htmlspecialchars(brun_img_url($img, 700)) ?>">
                                            <img src="<?= htmlspecialchars(brun_img_url($img, 120)) ?>" alt="" width="48" height="48" loading="eager" decoding="async">
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="shop-product-body">
                            <p class="brun-product-cat" data-i18n="prod<?= $idx ?>Cat"><?= htmlspecialchars($p["categoria_pt"]) ?></p>
                            <h3><?= htmlspecialchars($p["nome"]) ?></h3>
                            <p class="brun-product-desc" data-i18n="prod<?= $idx ?>Desc"><?= htmlspecialchars($p["desc_pt"]) ?></p>
                            <div class="brun-product-pricing brun-product-pricing--inline">
                                <span class="shop-product-price brun-price-sale"><?= brun_formatar_preco($p["preco"]) ?></span>
                                <span class="brun-price-regular"><?= brun_formatar_preco($p["preco_antigo"]) ?></span>
                            </div>
                            <a href="<?= htmlspecialchars($pUrl) ?>" class="ds-btn ds-btn-primary brun-buy-btn brun-buy-btn--full" target="_blank" rel="noopener noreferrer sponsored" data-i18n="buyCta">
                                Comprar em b-run.es
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="ds-section ds-section--alt brun-partner-note reveal-page">
        <div class="ds-container">
            <article class="brun-note-card">
                <h2 class="ds-title brun-note-title" data-i18n="noteTitle">Compra oficial B-Run Iberia</h2>
                <p class="ds-text" data-i18n="noteText">
                    Lone Wolf é parceiro da B-Run Iberia (distribuidor oficial BMAI na Europa). As encomendas, pagamentos e envios são geridos exclusivamente em b-run.es. Usa sempre o código LONEWOLF para o desconto e para contabilizar o apoio ao atleta.
                </p>
                <div class="brun-note-actions">
                    <a href="<?= htmlspecialchars($brunLojaUrl) ?>" class="ds-btn ds-btn-primary" target="_blank" rel="noopener noreferrer" data-i18n="visitStoreFull">Ir para a loja B-Run</a>
                    <a href="contatos.php" class="ds-btn ds-btn-secondary" data-i18n="questionsCta">Dúvidas? Fala connosco</a>
                </div>
            </article>
        </div>
    </section>
</main>

<script>
window.pageTranslations = {
    pt: <?= json_encode(array_merge([
        "pageTitle" => "Loja | Lone Wolf",
        "heroMini" => "Parceria oficial",
        "heroTitle" => "Loja",
        "heroPhrase" => "Ténis de corrida B-Run Iberia — compra em b-run.es com o código do Rui e 10% de desconto.",
        "promoKicker" => "B-Run Iberia × Lone Wolf",
        "promoTitle" => "10% de desconto com o código do Lone Wolf",
        "promoText" => "A compra é feita diretamente no site oficial B-Run Iberia. No checkout, usa o promocode abaixo para obteres 10% de desconto e apoiares o projeto Lone Wolf.",
        "step1" => "Escolhe o modelo e carrega em Comprar",
        "step2" => "És redirecionado para b-run.es",
        "step3" => "No checkout, introduz o código LONEWOLF",
        "codeLabel" => "O teu código",
        "codeCopy" => "Copiar",
        "codeCopyAria" => "Copiar código promocional",
        "codeCopied" => "Código copiado!",
        "visitStore" => "Visitar b-run.es",
        "visitStoreFull" => "Ir para a loja B-Run",
        "featBadge" => $brunDestaque["badge_pt"],
        "featCat" => $brunDestaque["categoria_pt"],
        "featDesc" => $brunDestaque["desc_pt"],
        "highlightsLabel" => "Destaques",
        "featH1" => "Placa de carbono integral · propulsão em ritmo de prova",
        "featH2" => "Ultraleve · pensado para maratona e meias maratonas",
        "featH3" => "Certificação World Athletics",
        "priceNote" => "Preços em b-run.es · código LONEWOLF no checkout",
        "buyCta" => "Comprar em b-run.es",
        "catalogKicker" => "Catálogo",
        "catalogTitle" => "Mais modelos B-Run",
        "catalogText" => "Vários estilos para treino, estrada e competição. Cores e tamanhos disponíveis no site oficial.",
        "soonBadge" => "Em breve",
        "noteTitle" => "Compra oficial B-Run Iberia",
        "noteText" => "Lone Wolf é parceiro da B-Run Iberia (distribuidor oficial BMAI na Europa). As encomendas, pagamentos e envios são geridos exclusivamente em b-run.es. Usa sempre o código LONEWOLF para o desconto e para contabilizar o apoio ao atleta.",
        "questionsCta" => "Dúvidas? Fala connosco",
    ], $brunI18nPt), JSON_UNESCAPED_UNICODE) ?>,
    en: <?= json_encode(array_merge([
        "pageTitle" => "Shop | Lone Wolf",
        "heroMini" => "Official partnership",
        "heroTitle" => "Shop",
        "heroPhrase" => "B-Run Iberia running shoes — buy on b-run.es with Rui's code and get 10% off.",
        "promoKicker" => "B-Run Iberia × Lone Wolf",
        "promoTitle" => "10% off with Lone Wolf's code",
        "promoText" => "Purchase directly on the official B-Run Iberia website. At checkout, enter the promo code below for 10% off and to support the Lone Wolf project.",
        "step1" => "Pick a model and click Buy",
        "step2" => "You are redirected to b-run.es",
        "step3" => "At checkout, enter code LONEWOLF",
        "codeLabel" => "Your code",
        "codeCopy" => "Copy",
        "codeCopyAria" => "Copy promo code",
        "codeCopied" => "Code copied!",
        "visitStore" => "Visit b-run.es",
        "visitStoreFull" => "Go to B-Run shop",
        "featBadge" => $brunDestaque["badge_en"],
        "featCat" => $brunDestaque["categoria_en"],
        "featDesc" => $brunDestaque["desc_en"],
        "highlightsLabel" => "Highlights",
        "featH1" => "Full carbon plate · race-pace propulsion",
        "featH2" => "Ultra-light · built for marathon and half marathon",
        "featH3" => "World Athletics certified",
        "priceNote" => "Prices on b-run.es · code LONEWOLF at checkout",
        "buyCta" => "Buy on b-run.es",
        "catalogKicker" => "Catalog",
        "catalogTitle" => "More B-Run models",
        "catalogText" => "Styles for training, road and racing. Colors and sizes on the official store.",
        "soonBadge" => "Coming soon",
        "noteTitle" => "Official B-Run Iberia purchase",
        "noteText" => "Lone Wolf partners with B-Run Iberia (official BMAI distributor in Europe). Orders, payment and shipping are handled exclusively on b-run.es. Always use code LONEWOLF for the discount and to support the athlete.",
        "questionsCta" => "Questions? Contact us",
    ], $brunI18nEn), JSON_UNESCAPED_UNICODE) ?>
};

(function () {
    var copyBtn = document.getElementById("brun-copy-code");
    var codeEl = document.getElementById("brun-promo-code");
    var feedback = document.getElementById("brun-copy-feedback");
    if (copyBtn && codeEl) {
        copyBtn.addEventListener("click", function () {
            var code = codeEl.textContent.trim();
            var done = function () {
                if (feedback) {
                    feedback.classList.add("is-visible");
                    window.setTimeout(function () {
                        feedback.classList.remove("is-visible");
                    }, 2200);
                }
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(code).then(done).catch(function () {
                    window.prompt("Código:", code);
                });
            } else {
                window.prompt("Código:", code);
                done();
            }
        });
    }

    document.querySelectorAll("[data-brun-gallery]").forEach(function (gallery) {
        var main = gallery.querySelector("[data-brun-main]");
        gallery.querySelectorAll("[data-brun-thumb]").forEach(function (btn) {
            btn.addEventListener("click", function () {
                var src = btn.getAttribute("data-brun-thumb");
                if (!main || !src) return;
                main.src = src;
                gallery.querySelectorAll(".brun-thumb").forEach(function (t) {
                    t.classList.remove("is-active");
                    t.setAttribute("aria-selected", "false");
                });
                btn.classList.add("is-active");
                btn.setAttribute("aria-selected", "true");
            });
        });
    });

})();
</script>
<?php include "footer.php"; ?>
</body>
</html>