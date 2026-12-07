<?php
$khashiTitle = 'خشی بوت';
$khashiSubtitle = 'فروشگاه هوشمند اشتراک VPN — پرداخت کارت به کارت';
$khashiColor = '#0ea5e9';
try {
    if (is_file(__DIR__ . '/../config.php')) {
        require_once __DIR__ . '/../config.php';
        require_once __DIR__ . '/../function.php';
        $t = config_get('setting', 'miniapp_title');
        $s = config_get('setting', 'miniapp_subtitle');
        $c = config_get('setting', 'miniapp_color');
        if (is_string($t) && trim($t) !== '') $khashiTitle = trim($t);
        if (is_string($s) && trim($s) !== '') $khashiSubtitle = trim($s);
        if (is_string($c) && preg_match('/^#[0-9a-fA-F]{6}$/', $c)) $khashiColor = $c;
    }
} catch (\Throwable $e) {
    // Fallback to defaults
}
$escTitle = htmlspecialchars($khashiTitle, ENT_QUOTES, 'UTF-8');
$escSubtitle = htmlspecialchars($khashiSubtitle, ENT_QUOTES, 'UTF-8');
$jsTitle = json_encode($khashiTitle, JSON_UNESCAPED_UNICODE);
?><!DOCTYPE html>
<html lang="fa" dir="rtl">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= $escTitle ?></title>
    <script src="./js/telegram-web-app.js"></script>
    <script type="module" crossorigin src="./assets/index-C-2a0Dur.js"></script>
    <link rel="modulepreload" crossorigin href="./assets/vendor-CIGJ9g2q.js">
    <link rel="stylesheet" crossorigin href="./assets/index-BoHBsj0Z.css">
    <style>
      :root {
        --khashi-accent: <?= $khashiColor ?>;
        --primary: <?= $khashiColor ?> !important;
      }
      .khashi-top-banner {
        background: linear-gradient(135deg, <?= $khashiColor ?>22, <?= $khashiColor ?>08);
        border-bottom: 1px solid <?= $khashiColor ?>44;
        padding: 10px 14px;
        text-align: center;
        font-family: Vazir, Tahoma, sans-serif;
      }
      .khashi-top-banner strong {
        display: block;
        font-size: 15px;
        color: <?= $khashiColor ?>;
        margin-bottom: 2px;
      }
      .khashi-top-banner span {
        font-size: 12px;
        opacity: 0.85;
      }
    </style>
  </head>
  <body>
    <div class="khashi-top-banner">
      <strong>⚡️ <?= $escTitle ?></strong>
      <span><?= $escSubtitle ?></span>
    </div>
    <div id="root"></div>
    <script>
      (function () {
        const brand = <?= $jsTitle ?>;
        const replaceText = (root) => {
          const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
          let node;
          while ((node = walker.nextNode())) {
            if (/mirza|میرزا/i.test(node.nodeValue)) {
              node.nodeValue = node.nodeValue.replace(/mirza\s*bot|mirza\s*web\s*app|mirza/gi, brand).replace(/میرزا\s*بات|میرزا/g, brand);
            }
          }
        };
        const obs = new MutationObserver(() => replaceText(document.body));
        obs.observe(document.body, { childList: true, subtree: true });
        window.addEventListener('load', () => replaceText(document.body));
      })();
    </script>
  </body>
</html>
