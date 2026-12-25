<?php
/**
 * Khashi Bot (خشی بوت) — Full In-Bot Customization Studio
 * Manages main menu layout, button styles, visibility, custom buttons,
 * inline/reply mode switching, and categorized bot text editing.
 */

if (!function_exists('khashiDefaultKeyboardLayout')) {
    function khashiDefaultKeyboardLayout(): array
    {
        return [
            [['text' => 'text_sell', 'style' => 'success'], ['text' => 'text_extend', 'style' => 'primary']],
            [['text' => 'text_Purchased_services', 'style' => 'primary'], ['text' => 'accountwallet', 'style' => 'success']],
            [['text' => 'text_usertest', 'style' => 'success'], ['text' => 'text_Tariff_list', 'style' => 'primary']],
            [['text' => 'text_wheel_luck', 'style' => 'primary'], ['text' => 'text_affiliates', 'style' => 'primary']],
            [['text' => 'text_help', 'style' => 'primary'], ['text' => 'text_support', 'style' => 'success']],
            [['text' => 'text_agentpanel', 'style' => 'primary'], ['text' => 'text_requestagent', 'style' => 'primary']],
        ];
    }
}

if (!function_exists('khashiDefaultKeyboardJson')) {
    function khashiDefaultKeyboardJson(): string
    {
        return json_encode(['keyboard' => khashiDefaultKeyboardLayout()], JSON_UNESCAPED_UNICODE);
    }
}

if (!function_exists('khashiBuiltinButtonsMeta')) {
    function khashiBuiltinButtonsMeta(array $textbotlang): array
    {
        return [
            'text_sell' => ['label' => $textbotlang['textbot']['sell'] ?? 'خرید اشتراک', 'text_key' => 'textbot.sell'],
            'text_extend' => ['label' => $textbotlang['textbot']['extend'] ?? 'تمدید سرویس', 'text_key' => 'textbot.extend'],
            'text_Purchased_services' => ['label' => $textbotlang['textbot']['purchasedServices'] ?? 'سرویس‌های من', 'text_key' => 'textbot.purchasedServices'],
            'accountwallet' => ['label' => $textbotlang['textbot']['accountWallet'] ?? 'کیف پول و شارژ', 'text_key' => 'textbot.accountWallet'],
            'text_usertest' => ['label' => $textbotlang['textbot']['userTest'] ?? 'اکانت تست', 'text_key' => 'textbot.userTest'],
            'text_Tariff_list' => ['label' => $textbotlang['textbot']['tariffList'] ?? 'تعرفه‌ها', 'text_key' => 'textbot.tariffList'],
            'text_affiliates' => ['label' => $textbotlang['textbot']['affiliates'] ?? 'زیرمجموعه‌گیری', 'text_key' => 'textbot.affiliates'],
            'text_wheel_luck' => ['label' => $textbotlang['textbot']['wheelLuck'] ?? 'گردونه شانس', 'text_key' => 'textbot.wheelLuck'],
            'text_help' => ['label' => $textbotlang['textbot']['help'] ?? 'آموزش اتصال', 'text_key' => 'textbot.help'],
            'text_support' => ['label' => $textbotlang['textbot']['support'] ?? 'پشتیبانی', 'text_key' => 'textbot.support'],
            'text_agentpanel' => ['label' => $textbotlang['textbot']['agentPanel'] ?? 'پنل نمایندگی', 'text_key' => 'textbot.agentPanel'],
            'text_requestagent' => ['label' => $textbotlang['textbot']['requestAgent'] ?? 'درخواست نمایندگی', 'text_key' => 'textbot.requestAgent'],
        ];
    }
}

if (!function_exists('khashiGetCustomButtons')) {
    function khashiGetCustomButtons(): array
    {
        $raw = config_get('setting', 'custom_buttons');
        if (!$raw) {
            return [];
        }
        $decoded = json_decode((string) $raw, true);
        return is_array($decoded) ? $decoded : [];
    }
}

if (!function_exists('khashiSaveCustomButtons')) {
    function khashiSaveCustomButtons(array $buttons): void
    {
        config_set('setting', 'custom_buttons', empty($buttons) ? null : json_encode($buttons, JSON_UNESCAPED_UNICODE));
    }
}

if (!function_exists('khashiGetKeyboardRows')) {
    function khashiGetKeyboardRows(): array
    {
        $raw = config_get('setting', 'keyboardmain');
        $decoded = $raw ? json_decode((string) $raw, true) : null;
        if (!is_array($decoded) || !isset($decoded['keyboard']) || !is_array($decoded['keyboard']) || empty($decoded['keyboard'])) {
            return khashiDefaultKeyboardLayout();
        }
        return array_values(array_filter(array_map(function ($row) {
            if (!is_array($row)) {
                return [];
            }
            return array_values(array_filter($row, fn($btn) => is_array($btn) && !empty($btn['text'])));
        }, $decoded['keyboard']), fn($row) => !empty($row)));
    }
}

if (!function_exists('khashiSaveKeyboardRows')) {
    function khashiSaveKeyboardRows(array $rows): void
    {
        $clean = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $cleanRow = [];
            foreach ($row as $btn) {
                if (!is_array($btn) || empty($btn['text'])) {
                    continue;
                }
                $item = ['text' => (string) $btn['text']];
                if (!empty($btn['style']) && in_array($btn['style'], ['primary', 'success', 'danger'], true)) {
                    $item['style'] = $btn['style'];
                }
                if (!empty($btn['icon_custom_emoji_id']) && ctype_digit((string) $btn['icon_custom_emoji_id'])) {
                    $item['icon_custom_emoji_id'] = (string) $btn['icon_custom_emoji_id'];
                }
                $cleanRow[] = $item;
            }
            if (!empty($cleanRow)) {
                $clean[] = $cleanRow;
            }
        }
        if (empty($clean)) {
            $clean = khashiDefaultKeyboardLayout();
        }
        config_set('setting', 'keyboardmain', json_encode(['keyboard' => $clean], JSON_UNESCAPED_UNICODE));
    }
}

if (!function_exists('khashiResolveButtonLabel')) {
    function khashiResolveButtonLabel(string $btnKey, array $textbotlang, array $customButtons = null): string
    {
        $builtins = khashiBuiltinButtonsMeta($textbotlang);
        if (isset($builtins[$btnKey])) {
            return $builtins[$btnKey]['label'];
        }
        if ($customButtons === null) {
            $customButtons = khashiGetCustomButtons();
        }
        if (isset($customButtons[$btnKey]['label'])) {
            return (string) $customButtons[$btnKey]['label'];
        }
        return $btnKey;
    }
}

if (!function_exists('khashiStyleBadge')) {
    function khashiStyleBadge(?string $style): string
    {
        return match ($style) {
            'primary' => '🔵',
            'success' => '🟢',
            'danger' => '🔴',
            default => '⚪️',
        };
    }
}

if (!function_exists('khashiBuiltinPremiumEmojiPack')) {
    /**
     * Built-in Telegram Premium custom emoji library so even non-Premium admins
     * can pick animated/premium icons for any button with 1 tap.
     */
    function khashiBuiltinPremiumEmojiPack(): array
    {
        return [
            ['id' => '5368324170671202286', 'emoji' => '👍', 'name' => 'تایید / ویژه', 'for' => ''],
            ['id' => '5445284980978621387', 'emoji' => '🚀', 'name' => 'خرید اشتراک / موشک', 'for' => 'text_sell'],
            ['id' => '5375296873982604963', 'emoji' => '♻️', 'name' => 'تمدید سرویس', 'for' => 'text_extend'],
            ['id' => '5433653135799228968', 'emoji' => '📦', 'name' => 'سرویس‌های من', 'for' => 'text_Purchased_services'],
            ['id' => '5409048419211682843', 'emoji' => '💳', 'name' => 'کیف پول و شارژ', 'for' => 'accountwallet'],
            ['id' => '5386367538735104399', 'emoji' => '⚡️', 'name' => 'اکانت تست / سرعت', 'for' => 'text_usertest'],
            ['id' => '5427009714745517609', 'emoji' => '💎', 'name' => 'تعرفه‌ها / الماس', 'for' => 'text_Tariff_list'],
            ['id' => '5372981976804366741', 'emoji' => '🤝', 'name' => 'زیرمجموعه‌گیری', 'for' => 'text_affiliates'],
            ['id' => '5424972470023104089', 'emoji' => '🎁', 'name' => 'گردونه / هدیه', 'for' => 'text_wheel_luck'],
            ['id' => '5334882760735598374', 'emoji' => '📖', 'name' => 'آموزش اتصال', 'for' => 'text_help'],
            ['id' => '5465665476971471368', 'emoji' => '💬', 'name' => 'پشتیبانی آنلاین', 'for' => 'text_support'],
            ['id' => '5373012449597335010', 'emoji' => '👑', 'name' => 'پنل نمایندگی', 'for' => 'text_agentpanel'],
            ['id' => '5334544901428229844', 'emoji' => '📝', 'name' => 'درخواست نمایندگی', 'for' => 'text_requestagent'],
            ['id' => '5424818078833715060', 'emoji' => '🔥', 'name' => 'آتش / پیشنهاد ویژه', 'for' => ''],
            ['id' => '5438496463044752972', 'emoji' => '⭐️', 'name' => 'ستاره / VIP', 'for' => ''],
            ['id' => '5416117059207572332', 'emoji' => '🛡', 'name' => 'سپر / امنیت', 'for' => ''],
            ['id' => '5427168083074628963', 'emoji' => '🔗', 'name' => 'لینک / کانال', 'for' => ''],
            ['id' => '5206607081334906820', 'emoji' => '✅', 'name' => 'تیک سبز', 'for' => ''],
        ];
    }
}

if (!function_exists('khashiGetImportedEmojis')) {
    function khashiGetImportedEmojis(): array
    {
        $raw = config_get('setting', 'custom_emoji_pack');
        if (!$raw) {
            return [];
        }
        $decoded = json_decode((string) $raw, true);
        return is_array($decoded) ? $decoded : [];
    }
}

if (!function_exists('khashiSaveImportedEmojis')) {
    function khashiSaveImportedEmojis(array $items): void
    {
        config_set('setting', 'custom_emoji_pack', empty($items) ? null : json_encode(array_values($items), JSON_UNESCAPED_UNICODE));
    }
}

if (!function_exists('khashiAllPremiumEmojis')) {
    function khashiAllPremiumEmojis(): array
    {
        $merged = [];
        $seen = [];
        foreach (array_merge(khashiGetImportedEmojis(), khashiBuiltinPremiumEmojiPack()) as $it) {
            $id = (string) ($it['id'] ?? '');
            if ($id === '' || isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            $merged[] = $it;
        }
        return $merged;
    }
}

if (!function_exists('khashiImportEmojiPackFromTelegram')) {
    /**
     * Fetches a Telegram custom emoji pack by link or short name using getStickerSet
     * so even non-Premium admins can import any Telegram emoji pack automatically.
     */
    function khashiImportEmojiPackFromTelegram(string $input): array
    {
        $packName = trim($input);
        if (preg_match('#(?:t\.me|telegram\.me)/(?:addemoji|addstickers)/([a-zA-Z0-9_]+)#i', $packName, $m)) {
            $packName = $m[1];
        }
        $packName = preg_replace('/[^a-zA-Z0-9_]/', '', $packName);
        if ($packName === '') {
            return ['ok' => false, 'error' => 'نام یا لینک پک ایموجی نامعتبر است.'];
        }
        $res = telegram('getStickerSet', ['name' => $packName]);
        if (!is_array($res) || empty($res['ok']) || empty($res['result']['stickers'])) {
            return ['ok' => false, 'error' => 'پک ایموجی پیدا نشد! مطمئن شوید لینک یا نام پک درست است (مثال: <code>https://t.me/addemoji/PackName</code>).'];
        }
        $title = (string) ($res['result']['title'] ?? $packName);
        $imported = [];
        foreach ($res['result']['stickers'] as $st) {
            $cid = (string) ($st['custom_emoji_id'] ?? '');
            if ($cid === '') {
                continue;
            }
            $em = (string) ($st['emoji'] ?? '✨');
            $imported[] = [
                'id' => $cid,
                'emoji' => $em,
                'name' => "{$em} ({$packName})",
                'for' => '',
            ];
            if (count($imported) >= 60) {
                break;
            }
        }
        if (empty($imported)) {
            return ['ok' => false, 'error' => 'این پک فقط استیکر معمولی دارد و ایموجی پریمیوم (Custom Emoji) نیست.'];
        }
        // Merge with existing imported emojis (newest first, max 120)
        $existing = khashiGetImportedEmojis();
        $byId = [];
        foreach (array_merge($imported, $existing) as $item) {
            if (!empty($item['id']) && !isset($byId[$item['id']])) {
                $byId[$item['id']] = $item;
            }
        }
        khashiSaveImportedEmojis(array_slice(array_values($byId), 0, 120));
        return ['ok' => true, 'title' => $title, 'count' => count($imported)];
    }
}

if (!function_exists('khashiStudioEmojiHubView')) {
    function khashiStudioEmojiHubView(): array
    {
        $builtinCount = count(khashiBuiltinPremiumEmojiPack());
        $importedCount = count(khashiGetImportedEmojis());
        $kb = json_encode([
            'inline_keyboard' => [
                [['text' => '⚡️ اعمال خودکار پک پریمیوم روی همه دکمه‌ها', 'callback_data' => 'ks_emoji_apply_all', 'style' => 'primary']],
                [['text' => '📥 ایمپورت خودکار پک از تلگرام (t.me/addemoji)', 'callback_data' => 'ks_emoji_import', 'style' => 'success']],
                [['text' => '🔍 تست زنده و ریست کش ایموجی پریمیوم', 'callback_data' => 'ks_emoji_test']],
                [['text' => '🗑 حذف آیکون پریمیوم همه دکمه‌ها', 'callback_data' => 'ks_emoji_clear_all', 'style' => 'danger']],
                [['text' => '🧩 انتخاب آیکون برای تک‌تک دکمه‌ها', 'callback_data' => 'ks_layout']],
                [['text' => '🔙 بازگشت به استودیو', 'callback_data' => 'ks_home']],
            ]
        ], JSON_UNESCAPED_UNICODE);

        $text = "✨ <b>مدیریت پک ایموجی پریمیوم خشی بوت</b>\n\n"
            . "حتی اگر اکانت شما <b>تلگرام پریمیوم نباشد</b>، می‌توانید از پک آماده داخلی استفاده کنید یا لینک هر پک ایموجی تلگرام (<code>t.me/addemoji/...</code>) را بدهید تا ربات خودکار همه ایموجی‌های آن را استخراج کند!\n\n"
            . "▫️ <b>ایموجی‌های آماده داخلی:</b> {$builtinCount} آیکون\n"
            . "▫️ <b>ایموجی‌های ایمپورت‌شده توسط شما:</b> {$importedCount} آیکون\n\n"
            . "ℹ️ <i>اگر ربات شما دسترسی نمایش ایموجی پریمیوم (مالک پریمیوم یا یوزرنیم Fragment) داشته باشد، آیکون‌ها متحرک نمایش داده می‌شوند و در غیر این صورت بدون خطا به ایموجی معمولی برمی‌گردند.</i>";
        return [$text, $kb];
    }
}

if (!function_exists('khashiStudioEmojiPickerView')) {
    function khashiStudioEmojiPickerView(int $rIdx, int $cIdx, int $page, array $textbotlang): array
    {
        $rows = khashiGetKeyboardRows();
        if (!isset($rows[$rIdx][$cIdx])) {
            return khashiStudioLayoutView($textbotlang);
        }
        $btn = $rows[$rIdx][$cIdx];
        $label = khashiResolveButtonLabel((string) $btn['text'], $textbotlang);
        $currentIcon = (string) ($btn['icon_custom_emoji_id'] ?? '');

        $all = khashiAllPremiumEmojis();
        $perPage = 15;
        $totalPages = max(1, (int) ceil(count($all) / $perPage));
        $page = max(0, min($page, $totalPages - 1));
        $slice = array_slice($all, $page * $perPage, $perPage);

        $kb = ['inline_keyboard' => []];
        $buf = [];
        foreach ($slice as $em) {
            $isSel = ($currentIcon !== '' && $currentIcon === (string) $em['id']);
            $item = [
                'text' => ($isSel ? '✅ ' : '') . ($em['emoji'] ?? '✨'),
                'callback_data' => "ks_eset:{$rIdx}:{$cIdx}:{$em['id']}",
                'icon_custom_emoji_id' => (string) $em['id'],
            ];
            $buf[] = $item;
            if (count($buf) === 3) {
                $kb['inline_keyboard'][] = $buf;
                $buf = [];
            }
        }
        if (!empty($buf)) {
            $kb['inline_keyboard'][] = $buf;
        }

        $nav = [];
        if ($page > 0) {
            $nav[] = ['text' => '◀️ صفحه قبل', 'callback_data' => "ks_epick:{$rIdx}:{$cIdx}:" . ($page - 1)];
        }
        if ($page < $totalPages - 1) {
            $nav[] = ['text' => 'صفحه بعد ▶️', 'callback_data' => "ks_epick:{$rIdx}:{$cIdx}:" . ($page + 1)];
        }
        if (!empty($nav)) {
            $kb['inline_keyboard'][] = $nav;
        }
        $kb['inline_keyboard'][] = [
            ['text' => '🗑 حذف آیکون پریمیوم', 'callback_data' => "ks_eclear:{$rIdx}:{$cIdx}"],
            ['text' => '📥 ایمپورت پک جدید', 'callback_data' => 'ks_emoji_import'],
        ];
        $kb['inline_keyboard'][] = [
            ['text' => '🔙 بازگشت به تنظیمات دکمه', 'callback_data' => "ks_btn:{$rIdx}:{$cIdx}"],
        ];

        $pageNum = $page + 1;
        $text = "✨ <b>انتخاب آیکون پریمیوم برای دکمه: {$label}</b>\n\n"
            . "صفحه {$pageNum} از {$totalPages} — روی هر ایموجی بزنید تا روی این دکمه تنظیم شود:";
        return [$text, json_encode($kb, JSON_UNESCAPED_UNICODE)];
    }
}

if (!function_exists('khashiStudioHomeText')) {
    function khashiStudioHomeText(): string
    {
        $inlineOn = config_get('setting', 'inlinebtnmain') === 'oninline';
        $modeLabel = $inlineOn ? '🪟 شیشه‌ای (Inline)' : '⌨️ کیبوردی (Reply)';
        $customCount = count(khashiGetCustomButtons());
        $rows = khashiGetKeyboardRows();
        $btnCount = 0;
        foreach ($rows as $r) {
            $btnCount += count($r);
        }
        $botBrand = function_exists('khashiAutoBotDisplayName')
            ? htmlspecialchars(khashiAutoBotDisplayName(), ENT_QUOTES, 'UTF-8')
            : 'ربات شما';
        return "🎨 <b>استودیو شخصی‌سازی کامل {$botBrand}</b>\n\n"
            . "از این بخش می‌توانید تمام دکمه‌ها، چیدمان منوی اصلی، رنگ دکمه‌ها، دکمه‌های سفارشی و تمامی متن‌های ربات را به‌صورت حرفه‌ای و بدون نیاز به پنل وب مدیریت کنید.\n\n"
            . "▫️ <b>حالت فعلی منو:</b> {$modeLabel}\n"
            . "▫️ <b>تعداد دکمه‌های فعال منو:</b> {$btnCount} دکمه در " . count($rows) . " سطر\n"
            . "▫️ <b>دکمه‌های سفارشی ساخته‌شده:</b> {$customCount} دکمه\n\n"
            . "👇 بخش مورد نظر خود را انتخاب کنید:";
    }
}

if (!function_exists('khashiStudioHomeKeyboard')) {
    function khashiStudioHomeKeyboard(): string
    {
        $inlineOn = config_get('setting', 'inlinebtnmain') === 'oninline';
        $modeToggleLabel = $inlineOn
            ? '⌨️ تغییر به منوی کیبوردی (Reply)'
            : '🪟 تغییر به منوی شیشه‌ای (Inline)';
        return json_encode([
            'inline_keyboard' => [
                [['text' => '🧩 چیدمان، ترتیب و استایل دکمه‌های منو', 'callback_data' => 'ks_layout', 'style' => 'primary']],
                [['text' => '✨ پک ایموجی پریمیوم (خودکار + ایمپورت)', 'callback_data' => 'ks_emoji_hub', 'style' => 'primary']],
                [['text' => '➕ مدیریت دکمه‌های سفارشی (لینک / متن)', 'callback_data' => 'ks_custom_list', 'style' => 'success']],
                [['text' => '📝 ویرایش متن‌ها و عنوان دکمه‌ها', 'callback_data' => 'ks_texts:fa:buttons', 'style' => 'primary']],
                [['text' => '🗄 بکاپ خودکار ساعتی به گپ گزارشات', 'callback_data' => 'ks_backup_hub', 'style' => 'success']],
                [['text' => '📲 تایید خودکار پیامک بانک (مبلغ یکتا)', 'callback_data' => 'ks_sms_hub', 'style' => 'success']],
                [['text' => '📱 شخصی‌سازی کامل مینی‌اپ (Mini App)', 'callback_data' => 'ks_miniapp_hub', 'style' => 'primary']],
                [['text' => $modeToggleLabel, 'callback_data' => 'ks_toggle_inline', 'style' => 'primary']],
                [['text' => '👁 پیش‌نمایش زنده منوی اصلی', 'callback_data' => 'ks_preview', 'style' => 'success']],
                [['text' => '♻️ بازگردانی کل شخصی‌سازی‌ها', 'callback_data' => 'ks_reset_all_ask', 'style' => 'danger']],
                [['text' => '✖️ بستن و بازگشت به منو', 'callback_data' => 'bt_close', 'style' => 'danger']],
            ]
        ], JSON_UNESCAPED_UNICODE);
    }
}

if (!function_exists('khashiStudioLayoutView')) {
    function khashiStudioLayoutView(array $textbotlang): array
    {
        $rows = khashiGetKeyboardRows();
        $customButtons = khashiGetCustomButtons();
        $kb = ['inline_keyboard' => []];
        foreach ($rows as $rIdx => $row) {
            $inlineRow = [];
            foreach ($row as $cIdx => $btn) {
                $key = (string) ($btn['text'] ?? '');
                $badge = khashiStyleBadge($btn['style'] ?? null);
                $label = khashiResolveButtonLabel($key, $textbotlang, $customButtons);
                $inlineRow[] = [
                    'text' => "{$badge} {$label}",
                    'callback_data' => "ks_btn:{$rIdx}:{$cIdx}",
                ];
            }
            if (!empty($inlineRow)) {
                $kb['inline_keyboard'][] = $inlineRow;
            }
        }
        $kb['inline_keyboard'][] = [
            ['text' => '➕ افزودن دکمه‌های مخفی', 'callback_data' => 'ks_hidden'],
            ['text' => '♻️ چیدمان پیش‌فرض', 'callback_data' => 'ks_reset_layout'],
        ];
        $kb['inline_keyboard'][] = [
            ['text' => '👁 پیش‌نمایش زنده', 'callback_data' => 'ks_preview'],
            ['text' => '🔙 بازگشت به استودیو', 'callback_data' => 'ks_home'],
        ];
        $text = "🧩 <b>مدیریت چیدمان و استایل دکمه‌های منوی اصلی</b>\n\n"
            . "روی هر دکمه کلیک کنید تا آن را جابه‌جا، ادغام/جدا، رنگی یا مخفی کنید:\n"
            . "⚪️ پیش‌فرض  |  🔵 آبی  |  🟢 سبز  |  🔴 قرمز";
        return [$text, json_encode($kb, JSON_UNESCAPED_UNICODE)];
    }
}

if (!function_exists('khashiStudioButtonInspector')) {
    function khashiStudioButtonInspector(int $rIdx, int $cIdx, array $textbotlang): array
    {
        $rows = khashiGetKeyboardRows();
        if (!isset($rows[$rIdx][$cIdx])) {
            return khashiStudioLayoutView($textbotlang);
        }
        $btn = $rows[$rIdx][$cIdx];
        $key = (string) $btn['text'];
        $style = $btn['style'] ?? 'default';
        $customButtons = khashiGetCustomButtons();
        $label = khashiResolveButtonLabel($key, $textbotlang, $customButtons);
        $builtins = khashiBuiltinButtonsMeta($textbotlang);
        $isCustom = isset($customButtons[$key]);

        $styleNames = [
            'default' => '⚪️ پیش‌فرض',
            'primary' => '🔵 آبی (Primary)',
            'success' => '🟢 سبز (Success)',
            'danger' => '🔴 قرمز (Danger)',
        ];
        $styleLabel = $styleNames[$style] ?? '⚪️ پیش‌فرض';
        $typeLabel = $isCustom
            ? ($customButtons[$key]['type'] === 'url' ? '🔗 دکمه لینکی سفارشی' : '💬 دکمه متنی سفارشی')
            : '⚙️ دکمه سیستمی';

        $kb = ['inline_keyboard' => [
            [
                ['text' => '⬆️ انتقال به بالا', 'callback_data' => "ks_mv:{$rIdx}:{$cIdx}:up"],
                ['text' => '⬇️ انتقال به پایین', 'callback_data' => "ks_mv:{$rIdx}:{$cIdx}:down"],
            ],
            [
                ['text' => '⬅️ ادغام با سطر بالا', 'callback_data' => "ks_mv:{$rIdx}:{$cIdx}:merge"],
                ['text' => '↩️ سطر مستقل', 'callback_data' => "ks_mv:{$rIdx}:{$cIdx}:split"],
            ],
            [
                ['text' => ($style === 'default' ? '✅ ' : '') . '⚪️ پیش‌فرض', 'callback_data' => "ks_st:{$rIdx}:{$cIdx}:default"],
                ['text' => ($style === 'primary' ? '✅ ' : '') . '🔵 آبی', 'callback_data' => "ks_st:{$rIdx}:{$cIdx}:primary"],
            ],
            [
                ['text' => ($style === 'success' ? '✅ ' : '') . '🟢 سبز', 'callback_data' => "ks_st:{$rIdx}:{$cIdx}:success"],
                ['text' => ($style === 'danger' ? '✅ ' : '') . '🔴 قرمز', 'callback_data' => "ks_st:{$rIdx}:{$cIdx}:danger"],
            ],
        ]];

        if (!$isCustom && isset($builtins[$key]['text_key'])) {
            $tk = $builtins[$key]['text_key'];
            $kb['inline_keyboard'][] = [
                ['text' => '✏️ ویرایش عنوان این دکمه', 'callback_data' => "bt_edit|fa|{$tk}"],
            ];
        } elseif ($isCustom) {
            $kb['inline_keyboard'][] = [
                ['text' => '✏️ مدیریت این دکمه سفارشی', 'callback_data' => "ks_cview:{$key}"],
            ];
        }

        $kb['inline_keyboard'][] = [
            ['text' => '✨ انتخاب آیکون پریمیوم', 'callback_data' => "ks_epick:{$rIdx}:{$cIdx}:0"],
            ['text' => '🗑 حذف آیکون', 'callback_data' => "ks_eclear:{$rIdx}:{$cIdx}"],
        ];
        $kb['inline_keyboard'][] = [
            ['text' => '🙈 مخفی کردن از منو', 'callback_data' => "ks_hide:{$rIdx}:{$cIdx}"],
            ['text' => '🔙 بازگشت به چیدمان', 'callback_data' => 'ks_layout'],
        ];

        $rowNum = $rIdx + 1;
        $colNum = $cIdx + 1;
        $iconStatus = !empty($btn['icon_custom_emoji_id'])
            ? "✅ فعال (<code>{$btn['icon_custom_emoji_id']}</code>)"
            : '⚪️ تنظیم نشده';
        $text = "⚙️ <b>تنظیمات دکمه: {$label}</b>\n\n"
            . "▫️ <b>نوع:</b> {$typeLabel}\n"
            . "▫️ <b>موقعیت:</b> سطر {$rowNum}، ستون {$colNum}\n"
            . "▫️ <b>رنگ/استایل فعلی:</b> {$styleLabel}\n"
            . "▫️ <b>آیکون پریمیوم:</b> {$iconStatus}\n\n"
            . "تغییرات دلخواه خود را انتخاب کنید:";

        return [$text, json_encode($kb, JSON_UNESCAPED_UNICODE)];
    }
}

if (!function_exists('khashiStudioHiddenButtonsView')) {
    function khashiStudioHiddenButtonsView(array $textbotlang): array
    {
        $rows = khashiGetKeyboardRows();
        $activeKeys = [];
        foreach ($rows as $row) {
            foreach ($row as $btn) {
                $activeKeys[$btn['text']] = true;
            }
        }
        $builtins = khashiBuiltinButtonsMeta($textbotlang);
        $customButtons = khashiGetCustomButtons();
        $kb = ['inline_keyboard' => []];
        $hiddenCount = 0;

        foreach ($builtins as $k => $meta) {
            if (!isset($activeKeys[$k])) {
                $hiddenCount++;
                $kb['inline_keyboard'][] = [['text' => "➕ {$meta['label']}", 'callback_data' => "ks_show:{$k}"]];
            }
        }
        foreach ($customButtons as $k => $cbtn) {
            if (!isset($activeKeys[$k])) {
                $hiddenCount++;
                $kb['inline_keyboard'][] = [['text' => "➕ {$cbtn['label']} (سفارشی)", 'callback_data' => "ks_show:{$k}"]];
            }
        }
        $kb['inline_keyboard'][] = [['text' => '🔙 بازگشت به چیدمان', 'callback_data' => 'ks_layout']];

        $text = $hiddenCount > 0
            ? "➕ <b>دکمه‌های مخفی‌شده ({$hiddenCount})</b>\n\nروی هر دکمه بزنید تا دوباره به منوی اصلی اضافه شود:"
            : "✅ همه دکمه‌های سیستمی و سفارشی هم‌اکنون در منوی اصلی فعال هستند.";

        return [$text, json_encode($kb, JSON_UNESCAPED_UNICODE)];
    }
}

if (!function_exists('khashiStudioCustomListView')) {
    function khashiStudioCustomListView(): array
    {
        $customs = khashiGetCustomButtons();
        $kb = ['inline_keyboard' => []];
        foreach ($customs as $id => $btn) {
            $icon = ($btn['type'] ?? 'text') === 'url' ? '🔗' : '💬';
            $kb['inline_keyboard'][] = [
                ['text' => "{$icon} {$btn['label']}", 'callback_data' => "ks_cview:{$id}"],
            ];
        }
        $kb['inline_keyboard'][] = [
            ['text' => '💬 افزودن دکمه متنی جدید', 'callback_data' => 'ks_cadd:text'],
            ['text' => '🔗 افزودن دکمه لینکی جدید', 'callback_data' => 'ks_cadd:url'],
        ];
        $kb['inline_keyboard'][] = [
            ['text' => '🔙 بازگشت به استودیو', 'callback_data' => 'ks_home'],
        ];

        $count = count($customs);
        $text = "✨ <b>مدیریت دکمه‌های سفارشی خشی بوت</b>\n\n"
            . "می‌توانید دکمه‌های اختصاصی (مثلاً لینک کانال، سایت، قوانین ویژه، راهنمای اختصاصی و...) بسازید تا در منوی اصلی کاربران نمایش داده شود.\n\n"
            . "▫️ تعداد دکمه‌های سفارشی فعلی: <b>{$count}</b>";

        return [$text, json_encode($kb, JSON_UNESCAPED_UNICODE)];
    }
}

if (!function_exists('khashiStudioCustomDetailView')) {
    function khashiStudioCustomDetailView(string $id): array
    {
        $customs = khashiGetCustomButtons();
        if (!isset($customs[$id])) {
            return khashiStudioCustomListView();
        }
        $btn = $customs[$id];
        $typeLabel = ($btn['type'] ?? 'text') === 'url' ? '🔗 دکمه لینکی (URL)' : '💬 دکمه پاسخ متنی (HTML)';
        $valPreview = htmlspecialchars(mb_substr((string) ($btn['value'] ?? ''), 0, 300), ENT_QUOTES, 'UTF-8');

        $kb = ['inline_keyboard' => [
            [
                ['text' => '✏️ تغییر عنوان دکمه', 'callback_data' => "ks_cedit_lbl:{$id}"],
                ['text' => '📝 تغییر محتوا/لینک', 'callback_data' => "ks_cedit_val:{$id}"],
            ],
            [
                ['text' => '🗑 حذف کامل دکمه', 'callback_data' => "ks_cdel:{$id}"],
            ],
            [
                ['text' => '🔙 بازگشت به لیست', 'callback_data' => 'ks_custom_list'],
            ],
        ]];

        $text = "✨ <b>جزئیات دکمه سفارشی</b>\n\n"
            . "▫️ <b>عنوان:</b> {$btn['label']}\n"
            . "▫️ <b>نوع:</b> {$typeLabel}\n"
            . "▫️ <b>محتوا / لینک:</b>\n<code>{$valPreview}</code>";

        return [$text, json_encode($kb, JSON_UNESCAPED_UNICODE)];
    }
}

if (!function_exists('khashiStudioTextCategories')) {
    function khashiStudioTextCategories(): array
    {
        return [
            'buttons' => [
                'title' => '🔘 دکمه‌های منو',
                'keys' => [
                    'textbot.sell', 'textbot.extend', 'textbot.purchasedServices',
                    'textbot.accountWallet', 'textbot.addBalance', 'textbot.userTest',
                    'textbot.tariffList', 'textbot.support', 'textbot.help',
                    'textbot.affiliates', 'textbot.discount', 'textbot.wheelLuck',
                    'textbot.faq', 'textbot.cartToCart', 'textbot.agentPanel', 'textbot.requestAgent',
                ],
            ],
            'card' => [
                'title' => '💳 کارت به کارت',
                'keys' => ['textbot.cart', 'textbot.cartToCart'],
            ],
            'shop' => [
                'title' => '🛍 خرید و فاکتور',
                'keys' => ['textbot.preInvoice', 'textbot.afterPay', 'textbot.afterText', 'textbot.testExpired', 'textbot.selectLocation'],
            ],
            'general' => [
                'title' => '📋 عمومی و راهنما',
                'keys' => ['users.text_start', 'textbot.channel', 'textbot.rules', 'textbot.faqDesc', 'textbot.tariffListDesc', 'textbot.botOff'],
            ],
        ];
    }
}

if (!function_exists('khashiStudioTextsView')) {
    function khashiStudioTextsView(string $lang, string $cat, array $textbotlang): array
    {
        if (!in_array($lang, ['fa', 'en', 'ru', 'zh'], true)) {
            $lang = 'fa';
        }
        $cats = khashiStudioTextCategories();
        if (!isset($cats[$cat])) {
            $cat = 'buttons';
        }

        $overridesRaw = config_get('setting', 'text_edit');
        $overrides = $overridesRaw ? json_decode((string) $overridesRaw, true) : [];
        if (!is_array($overrides)) {
            $overrides = [];
        }

        $kb = ['inline_keyboard' => []];
        // Language row
        $kb['inline_keyboard'][] = [
            ['text' => ($lang === 'fa' ? '✅ ' : '') . '🇮🇷 فارسی', 'callback_data' => "ks_texts:fa:{$cat}"],
            ['text' => ($lang === 'en' ? '✅ ' : '') . '🇬🇧 EN', 'callback_data' => "ks_texts:en:{$cat}"],
            ['text' => ($lang === 'ru' ? '✅ ' : '') . '🇷🇺 RU', 'callback_data' => "ks_texts:ru:{$cat}"],
            ['text' => ($lang === 'zh' ? '✅ ' : '') . '🇨🇳 ZH', 'callback_data' => "ks_texts:zh:{$cat}"],
        ];
        // Category rows (2 per row)
        $catRow1 = [
            ['text' => ($cat === 'buttons' ? '▪️ ' : '') . $cats['buttons']['title'], 'callback_data' => "ks_texts:{$lang}:buttons"],
            ['text' => ($cat === 'card' ? '▪️ ' : '') . $cats['card']['title'], 'callback_data' => "ks_texts:{$lang}:card"],
        ];
        $catRow2 = [
            ['text' => ($cat === 'shop' ? '▪️ ' : '') . $cats['shop']['title'], 'callback_data' => "ks_texts:{$lang}:shop"],
            ['text' => ($cat === 'general' ? '▪️ ' : '') . $cats['general']['title'], 'callback_data' => "ks_texts:{$lang}:general"],
        ];
        $kb['inline_keyboard'][] = $catRow1;
        $kb['inline_keyboard'][] = $catRow2;

        // Build item label map from lang items
        $itemLabels = [];
        foreach (($textbotlang['bottext']['items'] ?? []) as $it) {
            if (!empty($it['key'])) {
                $itemLabels[$it['key']] = $it['label'];
            }
        }
        $extraLabels = [
            'textbot.cart' => 'متن شماره کارت و راهنمای کارت به کارت',
            'textbot.cartToCart' => 'دکمه: کارت به کارت',
            'textbot.agentPanel' => 'دکمه: پنل نمایندگی',
            'textbot.requestAgent' => 'دکمه: درخواست نمایندگی',
            'textbot.selectLocation' => 'متن انتخاب لوکیشن',
            'textbot.channel' => 'متن عضویت اجباری کانال',
            'textbot.botOff' => 'متن خاموش بودن ربات',
        ];

        $allowedKeys = $cats[$cat]['keys'];
        $rowBuf = [];
        foreach ($allowedKeys as $key) {
            $parts = explode('.', $key);
            $isCustom = isset($overrides[$lang][$parts[0]][$parts[1]]);
            $dot = $isCustom ? '🟢 ' : '';
            $lbl = $itemLabels[$key] ?? ($extraLabels[$key] ?? $key);
            $rowBuf[] = ['text' => "{$dot}{$lbl}", 'callback_data' => "bt_edit|{$lang}|{$key}"];
            if (count($rowBuf) === 2) {
                $kb['inline_keyboard'][] = $rowBuf;
                $rowBuf = [];
            }
        }
        if (!empty($rowBuf)) {
            $kb['inline_keyboard'][] = $rowBuf;
        }

        $kb['inline_keyboard'][] = [['text' => '🔙 بازگشت به استودیو', 'callback_data' => 'ks_home']];

        $langTitle = $textbotlang['bottext']['langs'][$lang] ?? $lang;
        $text = "📝 <b>ویرایش متن‌ها و دکمه‌های خشی بوت</b>\n\n"
            . "▫️ <b>زبان انتخاب‌شده:</b> {$langTitle}\n"
            . "▫️ <b>دسته‌بندی:</b> {$cats[$cat]['title']}\n"
            . "🟢 به معنای ویرایش‌شده (سفارشی) است.\n\n"
            . "👇 مورد دلخواه را برای ویرایش انتخاب کنید:";

        return [$text, json_encode($kb, JSON_UNESCAPED_UNICODE)];
    }
}

if (!function_exists('khashiIsAllowedTextKey')) {
    function khashiIsAllowedTextKey(string $key, array $textbotlang): bool
    {
        foreach (($textbotlang['bottext']['items'] ?? []) as $it) {
            if (($it['key'] ?? '') === $key) {
                return true;
            }
        }
        foreach (khashiStudioTextCategories() as $cat) {
            if (in_array($key, $cat['keys'], true)) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('khashiHandleCustomButtonUser')) {
    /**
     * Handles a user clicking a custom button (either via reply keyboard text or inline callback).
     * Returns true if handled, false otherwise.
     */
    function khashiHandleCustomButtonUser($text, $datain, $from_id): bool
    {
        $customs = khashiGetCustomButtons();
        if (empty($customs)) {
            return false;
        }
        // Inline callback: khashi_cbtn_<id>
        if (is_string($datain) && str_starts_with($datain, 'khashi_cbtn_')) {
            $id = substr($datain, strlen('khashi_cbtn_'));
            if (isset($customs[$id])) {
                $btn = $customs[$id];
                sendmessage($from_id, (string) ($btn['value'] ?? ''), null, 'HTML');
                return true;
            }
        }
        // Reply keyboard text match
        if (is_string($text) && $text !== '') {
            foreach ($customs as $btn) {
                if (($btn['label'] ?? '') === $text) {
                    if (($btn['type'] ?? 'text') === 'url') {
                        $url = (string) ($btn['value'] ?? '');
                        $kb = json_encode([
                            'inline_keyboard' => [
                                [['text' => "🔗 {$btn['label']}", 'url' => $url]],
                            ]
                        ], JSON_UNESCAPED_UNICODE);
                        sendmessage($from_id, "🔗 <b>{$btn['label']}</b>\n\nبرای باز کردن لینک روی دکمه زیر کلیک کنید:", $kb, 'HTML');
                    } else {
                        sendmessage($from_id, (string) ($btn['value'] ?? ''), null, 'HTML');
                    }
                    return true;
                }
            }
        }
        return false;
    }
}

if (!function_exists('khashiHandleStudioAdmin')) {
    /**
     * Handles all admin callbacks and steps for the Khashi Bot Customization Studio.
     * Returns true if handled, false otherwise.
     */
    function khashiHandleStudioAdmin($text, $datain, $from_id, $message_id, array $user, array &$textbotlang, $keyboardadmin, $backadmin): bool
    {
        // Open Studio
        if ($text === ($textbotlang['bottext']['open_button'] ?? '')) {
            sendmessage($from_id, khashiStudioHomeText(), khashiStudioHomeKeyboard(), 'HTML');
            return true;
        }

        // Studio Home callback
        if ($datain === 'ks_home') {
            Editmessagetext($from_id, $message_id, khashiStudioHomeText(), khashiStudioHomeKeyboard());
            return true;
        }

        // Toggle Inline / Reply mode
        if ($datain === 'ks_toggle_inline') {
            $cur = config_get('setting', 'inlinebtnmain');
            $next = ($cur === 'oninline') ? 'offinline' : 'oninline';
            config_set('setting', 'inlinebtnmain', $next);
            Editmessagetext($from_id, $message_id, khashiStudioHomeText(), khashiStudioHomeKeyboard());
            return true;
        }

        // Live Preview of main menu
        if ($datain === 'ks_preview') {
            global $keyboard;
            // Rebuild fresh main menu preview
            $setting = config_all('setting');
            $rows = khashiGetKeyboardRows();
            $customs = khashiGetCustomButtons();
            $builtins = khashiBuiltinButtonsMeta($textbotlang);
            $inlineOn = ($setting['inlinebtnmain'] ?? 'offinline') === 'oninline';
            $previewRows = [];
            foreach ($rows as $row) {
                $pRow = [];
                foreach ($row as $btn) {
                    $k = $btn['text'];
                    $lbl = khashiResolveButtonLabel($k, $textbotlang, $customs);
                    if ($inlineOn) {
                        $item = ['text' => $lbl];
                        if (isset($customs[$k]) && ($customs[$k]['type'] ?? 'text') === 'url') {
                            $item['url'] = $customs[$k]['value'];
                        } else {
                            $item['callback_data'] = 'none';
                        }
                        if (!empty($btn['style'])) {
                            $item['style'] = $btn['style'];
                        }
                        if (!empty($btn['icon_custom_emoji_id'])) {
                            $item['icon_custom_emoji_id'] = (string) $btn['icon_custom_emoji_id'];
                        }
                        $pRow[] = $item;
                    } else {
                        $item = ['text' => $lbl];
                        if (!empty($btn['style'])) {
                            $item['style'] = $btn['style'];
                        }
                        if (!empty($btn['icon_custom_emoji_id'])) {
                            $item['icon_custom_emoji_id'] = (string) $btn['icon_custom_emoji_id'];
                        }
                        $pRow[] = $item;
                    }
                }
                if (!empty($pRow)) {
                    $previewRows[] = $pRow;
                }
            }
            $previewMarkup = $inlineOn
                ? json_encode(['inline_keyboard' => $previewRows], JSON_UNESCAPED_UNICODE)
                : json_encode(['keyboard' => $previewRows, 'resize_keyboard' => true], JSON_UNESCAPED_UNICODE);
            sendmessage($from_id, "👁 <b>پیش‌نمایش زنده منوی اصلی خشی بوت</b>\n\nاین دقیقاً همان منویی است که کاربران شما می‌بینند.", $previewMarkup, 'HTML');
            return true;
        }

        // Premium Emoji Hub
        if ($datain === 'ks_emoji_hub') {
            [$t, $k] = khashiStudioEmojiHubView();
            Editmessagetext($from_id, $message_id, $t, $k);
            return true;
        }

        // Live test & cache reset for Premium Emojis
        if ($datain === 'ks_emoji_test') {
            if (function_exists('customEmojiBlocked')) {
                customEmojiBlocked(null, 'reset');
            }
            $all = khashiAllPremiumEmojis();
            $testId = (string) ($all[0]['id'] ?? '5368324170671202286');
            $testMarkup = json_encode([
                'inline_keyboard' => [
                    [['text' => 'تست ایموجی پریمیوم خشی بوت', 'callback_data' => 'ks_emoji_hub', 'icon_custom_emoji_id' => $testId, 'style' => 'primary']],
                ]
            ], JSON_UNESCAPED_UNICODE);
            $res = telegram('sendmessage', [
                'chat_id' => $from_id,
                'text' => "🔍 <b>تست زنده نمایش ایموجی پریمیوم</b>\n\nاگر روی دکمه زیر آیکون متحرک/پریمیوم می‌بینید، یعنی ربات شما دسترسی کامل دارد!",
                'reply_markup' => $testMarkup,
                'parse_mode' => 'HTML',
            ], null, false);
            if (!is_array($res) || empty($res['ok'])) {
                $err = htmlspecialchars((string) ($res['description'] ?? 'Unknown error'), ENT_QUOTES, 'UTF-8');
                sendmessage(
                    $from_id,
                    "⚠️ <b>تلگرام اجازه نمایش ایموجی پریمیوم را به این ربات نداد!</b>\n\n"
                    . "📌 خطای رسمی تلگرام:\n<code>{$err}</code>\n\n"
                    . "💡 <b>راه‌حل:</b> طبق قوانین تلگرام، برای نمایش ایموجی پریمیوم روی دکمه‌های ربات، اکانت سازنده ربات در BotFather باید اشتراک Telegram Premium داشته باشد (یا یوزرنیم ربات از Fragment خریداری شده باشد).",
                    null,
                    'HTML'
                );
            }
            return true;
        }

        // Auto-apply built-in premium emoji pack to all matching buttons
        if ($datain === 'ks_emoji_apply_all') {
            if (function_exists('customEmojiBlocked')) {
                customEmojiBlocked(null, 'reset');
            }
            $map = [];
            foreach (khashiBuiltinPremiumEmojiPack() as $em) {
                if (!empty($em['for'])) {
                    $map[$em['for']] = (string) $em['id'];
                }
            }
            $rows = khashiGetKeyboardRows();
            $applied = 0;
            foreach ($rows as $rIdx => $row) {
                foreach ($row as $cIdx => $btn) {
                    $k = (string) ($btn['text'] ?? '');
                    if (isset($map[$k])) {
                        $rows[$rIdx][$cIdx]['icon_custom_emoji_id'] = $map[$k];
                        $applied++;
                    }
                }
            }
            khashiSaveKeyboardRows($rows);
            [$t, $k] = khashiStudioEmojiHubView();
            Editmessagetext($from_id, $message_id, "✅ پک ایموجی پریمیوم به‌طور خودکار روی <b>{$applied}</b> دکمه اعمال شد!\n\n" . $t, $k);
            return true;
        }

        // Clear all premium icons from main menu buttons
        if ($datain === 'ks_emoji_clear_all') {
            $rows = khashiGetKeyboardRows();
            foreach ($rows as $rIdx => $row) {
                foreach ($row as $cIdx => $btn) {
                    unset($rows[$rIdx][$cIdx]['icon_custom_emoji_id']);
                }
            }
            khashiSaveKeyboardRows($rows);
            [$t, $k] = khashiStudioEmojiHubView();
            Editmessagetext($from_id, $message_id, "🗑 آیکون پریمیوم از همه دکمه‌ها حذف شد.\n\n" . $t, $k);
            return true;
        }

        // Import emoji pack from Telegram link/name (no Premium needed for admin!)
        if ($datain === 'ks_emoji_import') {
            step('ks_emoji_import_step', $from_id);
            sendmessage(
                $from_id,
                "📥 <b>ایمپورت خودکار پک ایموجی پریمیوم تلگرام</b>\n\n"
                . "لینک یا نام کوتاه هر پک ایموجی تلگرام را ارسال کنید تا ربات تمام ایموجی‌های آن را خودکار استخراج کند (نیازی به پریمیوم بودن اکانت شما نیست!):\n\n"
                . "مثال:\n<code>https://t.me/addemoji/EmojiPackName</code>\nیا فقط نام پک:\n<code>EmojiPackName</code>",
                $backadmin,
                'HTML'
            );
            return true;
        }

        if (($user['step'] ?? '') === 'ks_emoji_import_step') {
            $res = khashiImportEmojiPackFromTelegram((string) $text);
            if (empty($res['ok'])) {
                sendmessage($from_id, "⛔️ " . ($res['error'] ?? 'خطا در ایمپورت پک.'), $backadmin, 'HTML');
                return true;
            }
            step('home', $from_id);
            sendmessage(
                $from_id,
                "✅ پک <b>" . htmlspecialchars($res['title'], ENT_QUOTES, 'UTF-8') . "</b> با موفقیت ایمپورت شد!\n"
                . "✨ تعداد <b>{$res['count']}</b> ایموجی پریمیوم به کتابخانه خشی بوت اضافه گردید.",
                $keyboardadmin,
                'HTML'
            );
            [$t, $k] = khashiStudioEmojiHubView();
            sendmessage($from_id, $t, $k, 'HTML');
            return true;
        }

        // Emoji picker for a specific button
        if (is_string($datain) && preg_match('/^ks_epick:(\d+):(\d+):(\d+)$/', $datain, $m)) {
            [$t, $k] = khashiStudioEmojiPickerView((int) $m[1], (int) $m[2], (int) $m[3], $textbotlang);
            Editmessagetext($from_id, $message_id, $t, $k);
            return true;
        }

        // Set specific premium emoji on button
        if (is_string($datain) && preg_match('/^ks_eset:(\d+):(\d+):(\d+)$/', $datain, $m)) {
            if (function_exists('customEmojiBlocked')) {
                customEmojiBlocked(null, 'reset');
            }
            $r = (int) $m[1];
            $c = (int) $m[2];
            $eid = $m[3];
            $rows = khashiGetKeyboardRows();
            if (isset($rows[$r][$c])) {
                $rows[$r][$c]['icon_custom_emoji_id'] = $eid;
                khashiSaveKeyboardRows($rows);
            }
            [$t, $k] = khashiStudioButtonInspector($r, $c, $textbotlang);
            Editmessagetext($from_id, $message_id, "✅ آیکون پریمیوم با موفقیت روی دکمه تنظیم شد!\n\n" . $t, $k);
            return true;
        }

        // Clear premium emoji on button
        if (is_string($datain) && preg_match('/^ks_eclear:(\d+):(\d+)$/', $datain, $m)) {
            $r = (int) $m[1];
            $c = (int) $m[2];
            $rows = khashiGetKeyboardRows();
            if (isset($rows[$r][$c])) {
                unset($rows[$r][$c]['icon_custom_emoji_id']);
                khashiSaveKeyboardRows($rows);
            }
            [$t, $k] = khashiStudioButtonInspector($r, $c, $textbotlang);
            Editmessagetext($from_id, $message_id, $t, $k);
            return true;
        }

        // Layout Manager
        if ($datain === 'ks_layout') {
            [$t, $k] = khashiStudioLayoutView($textbotlang);
            Editmessagetext($from_id, $message_id, $t, $k);
            return true;
        }

        // Button Inspector
        if (is_string($datain) && preg_match('/^ks_btn:(\d+):(\d+)$/', $datain, $m)) {
            [$t, $k] = khashiStudioButtonInspector((int) $m[1], (int) $m[2], $textbotlang);
            Editmessagetext($from_id, $message_id, $t, $k);
            return true;
        }

        // Move / Merge / Split button
        if (is_string($datain) && preg_match('/^ks_mv:(\d+):(\d+):(up|down|merge|split)$/', $datain, $m)) {
            $r = (int) $m[1];
            $c = (int) $m[2];
            $dir = $m[3];
            $rows = khashiGetKeyboardRows();
            if (isset($rows[$r][$c])) {
                $btn = $rows[$r][$c];
                $newR = $r;
                $newC = $c;
                if ($dir === 'up' && $r > 0) {
                    $tmp = $rows[$r - 1];
                    $rows[$r - 1] = $rows[$r];
                    $rows[$r] = $tmp;
                    $newR = $r - 1;
                } elseif ($dir === 'down' && $r < count($rows) - 1) {
                    $tmp = $rows[$r + 1];
                    $rows[$r + 1] = $rows[$r];
                    $rows[$r] = $tmp;
                    $newR = $r + 1;
                } elseif ($dir === 'merge' && $r > 0 && count($rows[$r - 1]) < 3) {
                    array_splice($rows[$r], $c, 1);
                    $rows[$r - 1][] = $btn;
                    $newR = $r - 1;
                    $newC = count($rows[$r - 1]) - 1;
                    if (empty($rows[$r])) {
                        array_splice($rows, $r, 1);
                    }
                } elseif ($dir === 'split' && count($rows[$r]) > 1) {
                    array_splice($rows[$r], $c, 1);
                    array_splice($rows, $r + 1, 0, [[$btn]]);
                    $newR = $r + 1;
                    $newC = 0;
                }
                khashiSaveKeyboardRows($rows);
                [$t, $k] = khashiStudioButtonInspector($newR, $newC, $textbotlang);
                Editmessagetext($from_id, $message_id, $t, $k);
            }
            return true;
        }

        // Change button style/color
        if (is_string($datain) && preg_match('/^ks_st:(\d+):(\d+):(default|primary|success|danger)$/', $datain, $m)) {
            $r = (int) $m[1];
            $c = (int) $m[2];
            $st = $m[3];
            $rows = khashiGetKeyboardRows();
            if (isset($rows[$r][$c])) {
                if ($st === 'default') {
                    unset($rows[$r][$c]['style']);
                } else {
                    $rows[$r][$c]['style'] = $st;
                }
                khashiSaveKeyboardRows($rows);
            }
            [$t, $k] = khashiStudioButtonInspector($r, $c, $textbotlang);
            Editmessagetext($from_id, $message_id, $t, $k);
            return true;
        }

        // Hide button from layout
        if (is_string($datain) && preg_match('/^ks_hide:(\d+):(\d+)$/', $datain, $m)) {
            $r = (int) $m[1];
            $c = (int) $m[2];
            $rows = khashiGetKeyboardRows();
            if (isset($rows[$r][$c])) {
                array_splice($rows[$r], $c, 1);
                if (empty($rows[$r])) {
                    array_splice($rows, $r, 1);
                }
                khashiSaveKeyboardRows($rows);
            }
            [$t, $k] = khashiStudioLayoutView($textbotlang);
            Editmessagetext($from_id, $message_id, $t, $k);
            return true;
        }

        // Hidden buttons list
        if ($datain === 'ks_hidden') {
            [$t, $k] = khashiStudioHiddenButtonsView($textbotlang);
            Editmessagetext($from_id, $message_id, $t, $k);
            return true;
        }

        // Re-add hidden button
        if (is_string($datain) && preg_match('/^ks_show:([a-zA-Z0-9_]+)$/', $datain, $m)) {
            $btnKey = $m[1];
            $rows = khashiGetKeyboardRows();
            $rows[] = [['text' => $btnKey]];
            khashiSaveKeyboardRows($rows);
            [$t, $k] = khashiStudioHiddenButtonsView($textbotlang);
            Editmessagetext($from_id, $message_id, $t, $k);
            return true;
        }

        // Reset layout to Khashi Bot default
        if ($datain === 'ks_reset_layout') {
            khashiSaveKeyboardRows(khashiDefaultKeyboardLayout());
            [$t, $k] = khashiStudioLayoutView($textbotlang);
            Editmessagetext($from_id, $message_id, "✅ چیدمان پیش‌فرض خشی بوت بازیابی شد.\n\n" . $t, $k);
            return true;
        }

        // Custom buttons list
        if ($datain === 'ks_custom_list') {
            [$t, $k] = khashiStudioCustomListView();
            Editmessagetext($from_id, $message_id, $t, $k);
            return true;
        }

        // Custom button detail
        if (is_string($datain) && preg_match('/^ks_cview:(custom_\w+)$/', $datain, $m)) {
            [$t, $k] = khashiStudioCustomDetailView($m[1]);
            Editmessagetext($from_id, $message_id, $t, $k);
            return true;
        }

        // Delete custom button
        if (is_string($datain) && preg_match('/^ks_cdel:(custom_\w+)$/', $datain, $m)) {
            $id = $m[1];
            $customs = khashiGetCustomButtons();
            unset($customs[$id]);
            khashiSaveCustomButtons($customs);
            // Remove from layout too
            $rows = khashiGetKeyboardRows();
            foreach ($rows as $rIdx => $row) {
                $rows[$rIdx] = array_values(array_filter($row, fn($b) => ($b['text'] ?? '') !== $id));
            }
            khashiSaveKeyboardRows($rows);
            [$t, $k] = khashiStudioCustomListView();
            Editmessagetext($from_id, $message_id, "🗑 دکمه سفارشی با موفقیت حذف شد.\n\n" . $t, $k);
            return true;
        }

        // Add custom button — Step 1 (ask label)
        if (is_string($datain) && preg_match('/^ks_cadd:(text|url)$/', $datain, $m)) {
            savedata("clear", "ks_cbtn_type", $m[1]);
            step("ks_cbtn_get_label", $from_id);
            sendmessage($from_id, "✏️ <b>عنوان دکمه سفارشی جدید</b> را ارسال کنید (می‌توانید از ایموجی استفاده کنید):\nمثال: <code>📢 کانال رسمی خشی بوت</code>", $backadmin, 'HTML');
            return true;
        }

        if (($user['step'] ?? '') === 'ks_cbtn_get_label') {
            $lbl = trim((string) $text);
            if ($lbl === '') {
                sendmessage($from_id, "⛔️ عنوان دکمه نمی‌تواند خالی باشد. دوباره ارسال کنید:", $backadmin, 'HTML');
                return true;
            }
            $data = json_decode((string) ($user['Processing_value'] ?? ''), true) ?: [];
            $type = $data['ks_cbtn_type'] ?? 'text';
            savedata("save", "ks_cbtn_label", $lbl);
            step("ks_cbtn_get_value", $from_id);
            $prompt = $type === 'url'
                ? "🔗 حالا <b>لینک (URL)</b> این دکمه را ارسال کنید:\nمثال: <code>https://t.me/yourchannel</code>"
                : "💬 حالا <b>متن پاسخ</b> این دکمه را ارسال کنید (پشتیبانی از تگ‌های HTML مانند <code>&lt;b&gt;</code> و <code>&lt;a&gt;</code>):";
            sendmessage($from_id, $prompt, $backadmin, 'HTML');
            return true;
        }

        if (($user['step'] ?? '') === 'ks_cbtn_get_value') {
            $val = trim((string) $text);
            $data = json_decode((string) ($user['Processing_value'] ?? ''), true) ?: [];
            $type = $data['ks_cbtn_type'] ?? 'text';
            $lbl = $data['ks_cbtn_label'] ?? 'دکمه سفارشی';
            if ($type === 'url' && !preg_match('#^https?://#i', $val)) {
                sendmessage($from_id, "⛔️ لینک باید با <code>https://</code> یا <code>http://</code> شروع شود. دوباره ارسال کنید:", $backadmin, 'HTML');
                return true;
            }
            if ($val === '') {
                sendmessage($from_id, "⛔️ محتوا نمی‌تواند خالی باشد. دوباره ارسال کنید:", $backadmin, 'HTML');
                return true;
            }
            $customs = khashiGetCustomButtons();
            $id = 'custom_' . substr(bin2hex(random_bytes(4)), 0, 6);
            $customs[$id] = [
                'id' => $id,
                'label' => $lbl,
                'type' => $type,
                'value' => $val,
            ];
            khashiSaveCustomButtons($customs);
            // Automatically add to main keyboard
            $rows = khashiGetKeyboardRows();
            $rows[] = [['text' => $id]];
            khashiSaveKeyboardRows($rows);
            step('home', $from_id);
            sendmessage($from_id, "✅ دکمه سفارشی <b>{$lbl}</b> ساخته شد و به منوی اصلی اضافه گردید!", $keyboardadmin, 'HTML');
            [$t, $k] = khashiStudioCustomListView();
            sendmessage($from_id, $t, $k, 'HTML');
            return true;
        }

        // Edit custom button label / value
        if (is_string($datain) && preg_match('/^ks_cedit_(lbl|val):(custom_\w+)$/', $datain, $m)) {
            savedata("clear", "ks_cedit_field", $m[1]);
            savedata("save", "ks_cedit_id", $m[2]);
            step("ks_cedit_save", $from_id);
            $prompt = $m[1] === 'lbl'
                ? "✏️ عنوان جدید دکمه را ارسال کنید:"
                : "📝 محتوا یا لینک جدید دکمه را ارسال کنید:";
            sendmessage($from_id, $prompt, $backadmin, 'HTML');
            return true;
        }

        if (($user['step'] ?? '') === 'ks_cedit_save') {
            $data = json_decode((string) ($user['Processing_value'] ?? ''), true) ?: [];
            $field = $data['ks_cedit_field'] ?? '';
            $id = $data['ks_cedit_id'] ?? '';
            $customs = khashiGetCustomButtons();
            $val = trim((string) $text);
            if (!isset($customs[$id]) || $val === '') {
                step('home', $from_id);
                sendmessage($from_id, "⛔️ خطا در ذخیره تغییرات.", $keyboardadmin, 'HTML');
                return true;
            }
            if ($field === 'lbl') {
                $customs[$id]['label'] = $val;
            } else {
                if (($customs[$id]['type'] ?? 'text') === 'url' && !preg_match('#^https?://#i', $val)) {
                    sendmessage($from_id, "⛔️ لینک باید با <code>https://</code> یا <code>http://</code> شروع شود:", $backadmin, 'HTML');
                    return true;
                }
                $customs[$id]['value'] = $val;
            }
            khashiSaveCustomButtons($customs);
            step('home', $from_id);
            sendmessage($from_id, "✅ تغییرات دکمه سفارشی ذخیره شد.", $keyboardadmin, 'HTML');
            [$t, $k] = khashiStudioCustomDetailView($id);
            sendmessage($from_id, $t, $k, 'HTML');
            return true;
        }

        // Categorized Text Editor
        if (is_string($datain) && preg_match('/^ks_texts:(fa|en|ru|zh):(buttons|card|shop|general)$/', $datain, $m)) {
            [$t, $k] = khashiStudioTextsView($m[1], $m[2], $textbotlang);
            Editmessagetext($from_id, $message_id, $t, $k);
            return true;
        }

        // Reset all customizations (ask confirmation)
        if ($datain === 'ks_reset_all_ask') {
            $kb = json_encode([
                'inline_keyboard' => [
                    [
                        ['text' => '✅ بله، همه بازگردانی شوند', 'callback_data' => 'ks_reset_all_do'],
                        ['text' => '❌ انصراف', 'callback_data' => 'ks_home'],
                    ]
                ]
            ], JSON_UNESCAPED_UNICODE);
            Editmessagetext($from_id, $message_id, "⚠️ <b>هشدار بازگردانی کامل</b>\n\nآیا مطمئن هستید که می‌خواهید تمام چیدمان دکمه‌ها، دکمه‌های سفارشی و متن‌های ویرایش‌شده را به حالت پیش‌فرض <b>ربات</b> بازگردانید؟", $kb);
            return true;
        }

        if ($datain === 'ks_reset_all_do') {
            khashiSaveKeyboardRows(khashiDefaultKeyboardLayout());
            khashiSaveCustomButtons([]);
            config_set('setting', 'text_edit', null);
            config_set('setting', 'inlinebtnmain', 'oninline');
            $textbotlang = languagechange();
            Editmessagetext($from_id, $message_id, "✅ تمامی شخصی‌سازی‌ها به حالت پیش‌فرض بازگردانده شد.\n\n" . khashiStudioHomeText(), khashiStudioHomeKeyboard());
            return true;
        }

        // Auto-Backup Hub
        if ($datain === 'ks_backup_hub') {
            [$t, $k] = khashiStudioBackupView();
            Editmessagetext($from_id, $message_id, $t, $k);
            return true;
        }
        if ($datain === 'ks_backup_toggle') {
            $cur = config_get('setting', 'autobackup_enabled') === '1' ? '0' : '1';
            config_set('setting', 'autobackup_enabled', $cur);
            [$t, $k] = khashiStudioBackupView();
            Editmessagetext($from_id, $message_id, $t, $k);
            return true;
        }
        if (is_string($datain) && preg_match('/^ks_backup_h:(\d+)$/', $datain, $m)) {
            $hrs = max(1, min(168, (int) $m[1]));
            config_set('setting', 'autobackup_hours', (string) $hrs);
            [$t, $k] = khashiStudioBackupView();
            Editmessagetext($from_id, $message_id, "✅ بازه بکاپ خودکار روی <b>هر {$hrs} ساعت</b> تنظیم شد.\n\n" . $t, $k);
            return true;
        }
        if ($datain === 'ks_backup_custom_h') {
            step('ks_backup_get_hours', $from_id);
            sendmessage($from_id, "⏱ تعداد <b>ساعت</b> دلخواه برای ارسال بکاپ خودکار به گپ گزارشات را وارد کنید (عددی بین ۱ تا ۱۶۸، مثلاً <code>6</code>):", $backadmin, 'HTML');
            return true;
        }
        if (($user['step'] ?? '') === 'ks_backup_get_hours') {
            if (!ctype_digit(trim((string) $text)) || (int) $text < 1 || (int) $text > 168) {
                sendmessage($from_id, "⛔️ لطفاً یک عدد صحیح بین ۱ تا ۱۶۸ ارسال کنید:", $backadmin, 'HTML');
                return true;
            }
            $hrs = (int) trim((string) $text);
            config_set('setting', 'autobackup_hours', (string) $hrs);
            step('home', $from_id);
            sendmessage($from_id, "✅ بازه بکاپ خودکار روی <b>هر {$hrs} ساعت</b> ذخیره شد.", $keyboardadmin, 'HTML');
            [$t, $k] = khashiStudioBackupView();
            sendmessage($from_id, $t, $k, 'HTML');
            return true;
        }
        if ($datain === 'ks_backup_now') {
            $res = khashiRunDatabaseBackup(true);
            [$t, $k] = khashiStudioBackupView();
            $msg = !empty($res['ok'])
                ? "✅ بکاپ دیتابیس با موفقیت به گپ گزارشات ارسال شد! (" . ($res['size'] ?? '') . ")"
                : "⛔️ خطا در ارسال بکاپ: " . ($res['error'] ?? 'نامشخص');
            Editmessagetext($from_id, $message_id, $msg . "\n\n" . $t, $k);
            return true;
        }

        // Dedicated Web Admin Panel Hub
        if ($datain === 'ks_webpanel_hub') {
            [$t, $k] = khashiStudioWebPanelView($from_id);
            Editmessagetext($from_id, $message_id, $t, $k);
            return true;
        }
        if ($datain === 'ks_wp_regenlink') {
            khashiGetWebPanelSecret(true);
            [$t, $k] = khashiStudioWebPanelView($from_id);
            Editmessagetext($from_id, $message_id, $t, $k);
            return true;
        }
        if ($datain === 'ks_wp_resetpass') {
            global $pdo;
            $newPass = substr(str_replace(['+', '/', '='], '', base64_encode(random_bytes(10))), 0, 10);
            $hash = password_hash($newPass, PASSWORD_BCRYPT);
            $st = $pdo->prepare('UPDATE admin SET password = ? WHERE id_admin = ?');
            $st->execute([$hash, (string) $from_id]);
            clearSelectCache('admin');
            [$t, $k] = khashiStudioWebPanelView($from_id, $newPass);
            Editmessagetext($from_id, $message_id, $t, $k);
            return true;
        }
        if ($datain === 'ks_wp_setcred') {
            step('ks_wp_savecred', $from_id);
            sendmessage(
                $from_id,
                "✏️ <b>تغییر نام کاربری و رمز عبور پنل وب</b>\n\nبه فرمت <code>username:password</code> ارسال کنید (مثال: <code>admin:MyPass123</code>)\nیا فقط رمز جدید (حداقل ۶ کاراکتر) را بفرستید:",
                $backadmin,
                'HTML'
            );
            return true;
        }
        if (($user['step'] ?? '') === 'ks_wp_savecred') {
            global $pdo;
            $raw = trim((string) $text);
            step('home', $from_id);
            if (str_contains($raw, ':')) {
                [$newU, $newP] = array_map('trim', explode(':', $raw, 2));
                if (!preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $newU) || strlen($newP) < 6) {
                    sendmessage($from_id, "⛔️ نام کاربری باید ۳-۴۰ کاراکتر انگلیسی و رمز حداقل ۶ کاراکتر باشد.", $keyboardadmin, 'HTML');
                    return true;
                }
                $pdo->prepare('UPDATE admin SET username = ?, password = ? WHERE id_admin = ?')
                    ->execute([$newU, password_hash($newP, PASSWORD_BCRYPT), (string) $from_id]);
            } else {
                if (strlen($raw) < 6) {
                    sendmessage($from_id, "⛔️ رمز عبور باید حداقل ۶ کاراکتر باشد.", $keyboardadmin, 'HTML');
                    return true;
                }
                $newP = $raw;
                $pdo->prepare('UPDATE admin SET password = ? WHERE id_admin = ?')
                    ->execute([password_hash($newP, PASSWORD_BCRYPT), (string) $from_id]);
            }
            clearSelectCache('admin');
            [$t, $k] = khashiStudioWebPanelView($from_id, $newP);
            sendmessage($from_id, "✅ اطلاعات ورود پنل وب شما با موفقیت بروزرسانی شد!\n\n" . $t, $k, 'HTML');
            return true;
        }

        // Mini App Customization Hub
        if ($datain === 'ks_miniapp_hub') {
            [$t, $k] = khashiStudioMiniAppView();
            Editmessagetext($from_id, $message_id, $t, $k);
            return true;
        }
        if (is_string($datain) && preg_match('/^ks_ma_color:([0-9a-fA-F]{6})$/', $datain, $m)) {
            config_set('setting', 'miniapp_color', '#' . strtolower($m[1]));
            [$t, $k] = khashiStudioMiniAppView();
            Editmessagetext($from_id, $message_id, "✅ رنگ تم مینی‌اپ با موفقیت ذخیره شد!\n\n" . $t, $k);
            return true;
        }
        if (is_string($datain) && preg_match('/^ks_ma_edit:(title|subtitle)$/', $datain, $m)) {
            savedata('clear', 'ks_ma_field', $m[1]);
            step('ks_ma_save', $from_id);
            $prompt = $m[1] === 'title'
                ? "✏️ <b>نام برند / عنوان مینی‌اپ</b> را ارسال کنید (مثال: <code>خشی بوت</code>):"
                : "💬 <b>متن شعار / بنر بالای مینی‌اپ</b> را ارسال کنید:";
            sendmessage($from_id, $prompt, $backadmin, 'HTML');
            return true;
        }
        if (($user['step'] ?? '') === 'ks_ma_save') {
            $data = json_decode((string) ($user['Processing_value'] ?? ''), true) ?: [];
            $field = $data['ks_ma_field'] ?? '';
            $val = trim((string) $text);
            if ($val === '' || !in_array($field, ['title', 'subtitle'], true)) {
                step('home', $from_id);
                sendmessage($from_id, "⛔️ مقدار نامعتبر است.", $keyboardadmin, 'HTML');
                return true;
            }
            config_set('setting', 'miniapp_' . $field, $val);
            step('home', $from_id);
            sendmessage($from_id, "✅ تنظیمات مینی‌اپ ذخیره شد.", $keyboardadmin, 'HTML');
            [$t, $k] = khashiStudioMiniAppView();
            sendmessage($from_id, $t, $k, 'HTML');
            return true;
        }

        // Bank SMS Auto-Verify Hub
        if ($datain === 'ks_sms_hub') {
            [$t, $k] = khashiStudioSmsView();
            Editmessagetext($from_id, $message_id, $t, $k);
            return true;
        }
        if ($datain === 'ks_sms_toggle') {
            $cur = config_get('setting', 'sms_autoverify_enabled') === '1' ? '0' : '1';
            config_set('setting', 'sms_autoverify_enabled', $cur);
            [$t, $k] = khashiStudioSmsView();
            Editmessagetext($from_id, $message_id, $t, $k);
            return true;
        }
        if ($datain === 'ks_sms_regen') {
            config_set('setting', 'sms_webhook_secret', bin2hex(random_bytes(16)));
            [$t, $k] = khashiStudioSmsView();
            Editmessagetext($from_id, $message_id, "🔄 کلید امنیتی جدید ساخته شد! لینک جدید را در اپ SMS Forwarder جایگزین کنید.\n\n" . $t, $k);
            return true;
        }
        if (is_string($datain) && preg_match('/^ks_sms_exp:(\d+)$/', $datain, $m)) {
            $mins = max(1, min(1440, (int) $m[1]));
            config_set('setting', 'sms_invoice_expire_min', (string) $mins);
            [$t, $k] = khashiStudioSmsView();
            Editmessagetext($from_id, $message_id, "⏱ مهلت انقضای فاکتور روی <b>{$mins} دقیقه</b> تنظیم شد.\n\n" . $t, $k);
            return true;
        }
        if ($datain === 'ks_sms_test') {
            step('ks_sms_test_parse', $from_id);
            sendmessage(
                $from_id,
                "🧪 <b>تست تحلیلگر پیامک بانک</b>\n\nیک نمونه پیامک واریز بانک خود را اینجا ارسال کنید تا ربات مبلغ استخراج‌شده را به شما نشان دهد:\n\nمثال:\n<code>واریز: 1,504,370 ریال به حساب 123456 مانده: 25,000,000 ریال</code>",
                $backadmin,
                'HTML'
            );
            return true;
        }
        if (($user['step'] ?? '') === 'ks_sms_test_parse') {
            $sample = trim((string) $text);
            $norm = str_replace(
                ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'],
                ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
                $sample
            );
            $cleaned = preg_replace('/(مانده|موجودی|موجودي)[^\r\n]{0,40}/iu', ' ', $norm);
            preg_match_all('/(?<![0-9])[0-9]{1,3}(?:[,٬][0-9]{3})+(?![0-9])|(?<![0-9])[0-9]{4,12}(?![0-9])/u', $cleaned, $mm);
            $nums = [];
            foreach (($mm[0] ?? []) as $n) {
                $d = preg_replace('/[^0-9]/', '', $n);
                if ($d !== '' && strlen($d) <= 12 && (int) $d >= 1000) {
                    $nums[] = number_format((int) $d);
                }
            }
            $nums = array_values(array_unique($nums));
            $isDep = (bool) preg_match('/(واریز|انتقال به|دریافت|بستانکار|شبا|پایا|ساتنا|افزایش موجودی|\+\s*[0-9])/iu', $norm);
            step('home', $from_id);
            $resMsg = "🧪 <b>نتیجه تست پیامک بانک:</b>\n\n"
                . "▫️ تشخیص واریزی: " . ($isDep ? "✅ بله (واریز معتبر)" : "❌ خیر (واریز تشخیص داده نشد)") . "\n"
                . "▫️ مبالغ استخراج‌شده (بدون مانده حساب): <code>" . (!empty($nums) ? implode(' , ', $nums) : 'یافت نشد') . "</code>";
            sendmessage($from_id, $resMsg, $keyboardadmin, 'HTML');
            [$t, $k] = khashiStudioSmsView();
            sendmessage($from_id, $t, $k, 'HTML');
            return true;
        }

        return false;
    }
}

if (!function_exists('khashiStudioSmsView')) {
    function khashiStudioSmsView(): array
    {
        global $domainhosts;
        $enabled = config_get('setting', 'sms_autoverify_enabled') === '1';
        $secret = trim((string) (config_get('setting', 'sms_webhook_secret') ?? ''));
        if ($secret === '') {
            $secret = bin2hex(random_bytes(16));
            config_set('setting', 'sms_webhook_secret', $secret);
        }
        $domainClean = preg_replace('#^https?://#i', '', rtrim((string) $domainhosts, '/'));
        $domainClean = explode('/', $domainClean)[0];
        $webhookUrl = "https://{$domainClean}/api/sms_webhook?secret={$secret}";

        $lastRaw = config_get('setting', 'sms_webhook_last_log');
        $lastLog = $lastRaw ? json_decode((string) $lastRaw, true) : null;
        $lastStr = is_array($lastLog)
            ? "<code>{$lastLog['time']}</code> — {$lastLog['detail']}"
            : 'هنوز پیامکی دریافت نشده است';

        $expMin = max(1, (int) (config_get('setting', 'sms_invoice_expire_min') ?: 15));
        $kb = json_encode([
            'inline_keyboard' => [
                [['text' => $enabled ? '🔴 خاموش کردن تایید خودکار پیامک' : '🟢 روشن کردن تایید خودکار پیامک', 'callback_data' => 'ks_sms_toggle', 'style' => $enabled ? 'danger' : 'success']],
                [['text' => '📋 کپی لینک وب‌هوک برای SMS Forwarder', 'copy_text' => ['text' => $webhookUrl], 'style' => 'primary']],
                [
                    ['text' => ($expMin === 5 ? '✅ ' : '') . '⏱ ۵ دقیقه', 'callback_data' => 'ks_sms_exp:5'],
                    ['text' => ($expMin === 10 ? '✅ ' : '') . '⏱ ۱۰ دقیقه', 'callback_data' => 'ks_sms_exp:10'],
                    ['text' => ($expMin === 15 ? '✅ ' : '') . '⏱ ۱۵ دقیقه', 'callback_data' => 'ks_sms_exp:15'],
                ],
                [
                    ['text' => ($expMin === 30 ? '✅ ' : '') . '⏱ ۳۰ دقیقه', 'callback_data' => 'ks_sms_exp:30'],
                    ['text' => ($expMin === 60 ? '✅ ' : '') . '⏱ ۶۰ دقیقه', 'callback_data' => 'ks_sms_exp:60'],
                ],
                [
                    ['text' => '🧪 تست نمونه پیامک بانک', 'callback_data' => 'ks_sms_test'],
                    ['text' => '🔄 تغییر کلید امنیتی', 'callback_data' => 'ks_sms_regen'],
                ],
                [['text' => '🔙 بازگشت به استودیو', 'callback_data' => 'ks_home']],
            ]
        ], JSON_UNESCAPED_UNICODE);

        $statusText = $enabled ? '✅ روشن (مبلغ یکتا + تایید خودکار پیامک)' : '❌ خاموش (کارت‌به‌کارت معمولی)';
        $text = "📲 <b>تایید خودکار کارت‌به‌کارت با پیامک بانک</b>\n\n"
            . "▫️ <b>وضعیت:</b> {$statusText}\n"
            . "▫️ <b>مهلت انقضای فاکتور:</b> <b>{$expMin} دقیقه</b> (پس از آن باطل و به کاربر اطلاع داده می‌شود)\n"
            . "▫️ <b>آخرین پیامک دریافتی:</b> {$lastStr}\n\n"
            . "🔗 <b>لینک وب‌هوک شما (برای اپ SMS Forwarder):</b>\n<code>{$webhookUrl}</code>\n\n"
            . "ℹ️ وقتی این بخش روشن باشد، به مبلغ هر فاکتور عدد یکتایی اضافه می‌شود و <b>فقط در صورت دریافت پیامک واریز بانک با همان مبلغ دقیق</b>، فاکتور خودکار و فوری تایید می‌گردد.";
        return [$text, $kb];
    }
}

if (!function_exists('khashiStudioBackupView')) {
    function khashiStudioBackupView(): array
    {
        $enabled = config_get('setting', 'autobackup_enabled') === '1';
        $hours = (int) (config_get('setting', 'autobackup_hours') ?: 12);
        $lastRun = (int) (config_get('setting', 'autobackup_last_run') ?: 0);
        $channel = trim((string) (config_get('setting', 'Channel_Report') ?? ''));
        $statusText = $enabled ? '✅ روشن' : '❌ خاموش';
        $lastRunText = $lastRun > 0 ? date('Y-m-d H:i', $lastRun) : 'هنوز ارسال نشده';
        $channelText = $channel !== '' ? "<code>{$channel}</code>" : '⚠️ تنظیم نشده (از بخش گزارشات ربات تنظیم کنید)';

        $kb = json_encode([
            'inline_keyboard' => [
                [['text' => $enabled ? '🔴 خاموش کردن بکاپ خودکار' : '🟢 روشن کردن بکاپ خودکار', 'callback_data' => 'ks_backup_toggle', 'style' => $enabled ? 'danger' : 'success']],
                [
                    ['text' => ($hours === 1 ? '✅ ' : '') . '۱ ساعت', 'callback_data' => 'ks_backup_h:1'],
                    ['text' => ($hours === 3 ? '✅ ' : '') . '۳ ساعت', 'callback_data' => 'ks_backup_h:3'],
                    ['text' => ($hours === 6 ? '✅ ' : '') . '۶ ساعت', 'callback_data' => 'ks_backup_h:6'],
                ],
                [
                    ['text' => ($hours === 12 ? '✅ ' : '') . '۱۲ ساعت', 'callback_data' => 'ks_backup_h:12'],
                    ['text' => ($hours === 24 ? '✅ ' : '') . '۲۴ ساعت', 'callback_data' => 'ks_backup_h:24'],
                    ['text' => '⏱ ساعت دلخواه', 'callback_data' => 'ks_backup_custom_h'],
                ],
                [['text' => '📤 ارسال بکاپ فوری الان به گپ گزارشات', 'callback_data' => 'ks_backup_now', 'style' => 'primary']],
                [['text' => '🔙 بازگشت به استودیو', 'callback_data' => 'ks_home']],
            ]
        ], JSON_UNESCAPED_UNICODE);

        $text = "🗄 <b>بکاپ خودکار دیتابیس به گپ گزارشات</b>\n\n"
            . "▫️ <b>وضعیت:</b> {$statusText}\n"
            . "▫️ <b>بازه ارسال:</b> هر <b>{$hours}</b> ساعت یک‌بار\n"
            . "▫️ <b>گپ/کانال گزارشات:</b> {$channelText}\n"
            . "▫️ <b>آخرین ارسال:</b> <code>{$lastRunText}</code>";
        return [$text, $kb];
    }
}

if (!function_exists('khashiGetWebPanelSecret')) {
    function khashiGetWebPanelSecret(bool $regen = false): string
    {
        $key = trim((string) (config_get('setting', 'webpanel_secret_key') ?? ''));
        if ($regen || strlen($key) < 16) {
            $key = bin2hex(random_bytes(12));
            config_set('setting', 'webpanel_secret_key', $key);
        }
        return $key;
    }
}

if (!function_exists('khashiStudioWebPanelView')) {
    function khashiStudioWebPanelView($adminId, ?string $plainPass = null): array
    {
        global $pdo, $domainhosts;
        $st = $pdo->prepare('SELECT username, rule FROM admin WHERE id_admin = ? LIMIT 1');
        $st->execute([(string) $adminId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        $usr = ($row && !empty($row['username'])) ? (string) $row['username'] : 'admin';
        $role = ($row && !empty($row['rule'])) ? (string) $row['rule'] : 'administrator';
        $cleanDomain = preg_replace('#^https?://#i', '', rtrim((string) $domainhosts, '/'));
        $url = 'https://' . $cleanDomain . '/webpanel/p/' . khashiGetWebPanelSecret(false) . '/';

        $passLine = $plainPass !== null
            ? "🔑 رمز عبور جدید: <code>{$plainPass}</code>\n"
            : "🔑 رمز عبور: <i>(برای مشاهده یا تغییر روی دکمه زیر بزنید)</i>\n";

        $text = "🌐 <b>پنل وب مدیریت اختصاصی شما</b>\n"
            . "━━━━━━━━━━━━━━━━━━━━\n\n"
            . "🔗 <b>لینک مخفی ورود (فقط با این لینک باز می‌شود):</b>\n<code>{$url}</code>\n\n"
            . "👤 نام کاربری: <code>{$usr}</code>\n"
            . $passLine
            . "🛡 سطح دسترسی: <b>{$role}</b>\n\n"
            . "<blockquote>🔒 آدرس مستقیم <code>/webpanel/</code> برای افراد متفرقه خطای 404 نمایش می‌دهد. با هر بار ورود پیام هشدار دریافت می‌کنید.</blockquote>";

        $rows = [
            [['text' => '🌐 باز کردن پنل وب مدیریت', 'url' => $url, 'style' => 'success']],
            [['text' => '📋 کپی لینک مخفی', 'copy_text' => ['text' => $url], 'style' => 'primary']],
        ];
        if ($plainPass !== null) {
            $rows[] = [['text' => '📋 کپی رمز عبور جدید', 'copy_text' => ['text' => $plainPass], 'style' => 'success']];
        }
        $rows[] = [
            ['text' => '🔄 ساخت رمز جدید', 'callback_data' => 'ks_wp_resetpass', 'style' => 'success'],
            ['text' => '✏️ تغییر یوزرنیم/رمز', 'callback_data' => 'ks_wp_setcred', 'style' => 'primary'],
        ];
        $rows[] = [['text' => '🔐 تغییر لینک مخفی (سوزاندن قبلی)', 'callback_data' => 'ks_wp_regenlink', 'style' => 'danger']];
        $rows[] = [['text' => '🔙 بازگشت به پنل مدیریت', 'callback_data' => 'admin', 'style' => 'danger']];

        return [$text, json_encode(['inline_keyboard' => $rows], JSON_UNESCAPED_UNICODE)];
    }
}

if (!function_exists('khashiStudioMiniAppView')) {
    function khashiStudioMiniAppView(): array
    {
        $title = config_get('setting', 'miniapp_title') ?: 'خشی بوت';
        $subtitle = config_get('setting', 'miniapp_subtitle') ?: 'فروشگاه هوشمند اشتراک VPN — پرداخت کارت به کارت';
        $color = config_get('setting', 'miniapp_color') ?: '#0ea5e9';

        $kb = json_encode([
            'inline_keyboard' => [
                [['text' => '✏️ تغییر نام برند مینی‌اپ', 'callback_data' => 'ks_ma_edit:title', 'style' => 'primary']],
                [['text' => '💬 تغییر شعار / بنر مینی‌اپ', 'callback_data' => 'ks_ma_edit:subtitle']],
                [
                    ['text' => ($color === '#0ea5e9' ? '✅ ' : '') . '🔵 آبی', 'callback_data' => 'ks_ma_color:0ea5e9'],
                    ['text' => ($color === '#8b5cf6' ? '✅ ' : '') . '🟣 بنفش', 'callback_data' => 'ks_ma_color:8b5cf6'],
                    ['text' => ($color === '#10b981' ? '✅ ' : '') . '🟢 سبز', 'callback_data' => 'ks_ma_color:10b981'],
                ],
                [
                    ['text' => ($color === '#f97316' ? '✅ ' : '') . '🟠 نارنجی', 'callback_data' => 'ks_ma_color:f97316'],
                    ['text' => ($color === '#ef4444' ? '✅ ' : '') . '🔴 یاقوتی', 'callback_data' => 'ks_ma_color:ef4444'],
                ],
                [['text' => '🔙 بازگشت به استودیو', 'callback_data' => 'ks_home']],
            ]
        ], JSON_UNESCAPED_UNICODE);

        $text = "📱 <b>شخصی‌سازی کامل مینی‌اپ (Mini App) خشی بوت</b>\n\n"
            . "▫️ <b>نام برند:</b> " . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . "\n"
            . "▫️ <b>شعار / بنر:</b> " . htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8') . "\n"
            . "▫️ <b>رنگ تم اصلی:</b> <code>{$color}</code>";
        return [$text, $kb];
    }
}

if (!function_exists('khashiRunDatabaseBackup')) {
    function khashiRunDatabaseBackup(bool $force = false): array
    {
        global $dbhost, $dbname, $usernamedb, $passworddb, $pdo;
        $enabled = config_get('setting', 'autobackup_enabled') === '1';
        $hours = max(1, (int) (config_get('setting', 'autobackup_hours') ?: 12));
        $lastRun = (int) (config_get('setting', 'autobackup_last_run') ?: 0);

        if (!$force) {
            if (!$enabled || (time() - $lastRun) < ($hours * 3600)) {
                return ['ok' => false, 'skipped' => true];
            }
        }

        $channel = trim((string) (config_get('setting', 'Channel_Report') ?? ''));
        if ($channel === '') {
            return ['ok' => false, 'error' => 'گپ/کانال گزارشات (Channel_Report) تنظیم نشده است.'];
        }

        $topicId = null;
        try {
            $tRow = select("topics", "id_topic", "report", "backupfile", "select");
            if (is_array($tRow) && !empty($tRow['id_topic']) && intval($tRow['id_topic']) > 0) {
                $topicId = intval($tRow['id_topic']);
            }
        } catch (\Throwable $e) {
            $topicId = null;
        }

        $stamp = date('Y-m-d_H-i');
        $tmpSql = sys_get_temp_dir() . "/khashi_backup_{$stamp}.sql";
        $tmpGz = $tmpSql . ".gz";
        $dumped = false;

        if (function_exists('exec')) {
            $cmd = sprintf(
                'mysqldump --single-transaction --quick -h %s -u %s %s %s > %s 2>/dev/null',
                escapeshellarg((string) $dbhost),
                escapeshellarg((string) $usernamedb),
                $passworddb !== '' ? ('-p' . escapeshellarg((string) $passworddb)) : '',
                escapeshellarg((string) $dbname),
                escapeshellarg($tmpSql)
            );
            @exec($cmd, $out, $code);
            if ($code === 0 && is_file($tmpSql) && filesize($tmpSql) > 100) {
                $dumped = true;
            }
        }

        if (!$dumped) {
            // Pure-PHP PDO fallback dump
            $fh = @fopen($tmpSql, 'w');
            if (!$fh) {
                return ['ok' => false, 'error' => 'امکان ساخت فایل موقت بکاپ وجود ندارد.'];
            }
            fwrite($fh, "-- Khashi Bot SQL Backup ({$stamp})\nSET FOREIGN_KEY_CHECKS=0;\n\n");
            $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($tables as $tbl) {
                $createRow = $pdo->query("SHOW CREATE TABLE `{$tbl}`")->fetch(PDO::FETCH_NUM);
                if ($createRow && !empty($createRow[1])) {
                    fwrite($fh, "DROP TABLE IF EXISTS `{$tbl}`;\n" . $createRow[1] . ";\n\n");
                }
                $stmt = $pdo->query("SELECT * FROM `{$tbl}`");
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $cols = array_map(fn($c) => "`{$c}`", array_keys($row));
                    $vals = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($row));
                    fwrite($fh, "INSERT INTO `{$tbl}` (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ");\n");
                }
                fwrite($fh, "\n");
            }
            fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
            fclose($fh);
            $dumped = is_file($tmpSql) && filesize($tmpSql) > 50;
        }

        if (!$dumped) {
            @unlink($tmpSql);
            return ['ok' => false, 'error' => 'استخراج دیتابیس ناموفق بود.'];
        }

        $sendPath = $tmpSql;
        if (function_exists('gzopen')) {
            $gz = @gzopen($tmpGz, 'wb9');
            $in = @fopen($tmpSql, 'rb');
            if ($gz && $in) {
                while (!feof($in)) {
                    gzwrite($gz, fread($in, 65536));
                }
                fclose($in);
                gzclose($gz);
                @unlink($tmpSql);
                $sendPath = $tmpGz;
            }
        }

        $sizeKb = round((filesize($sendPath) ?: 0) / 1024, 1) . ' KB';
        $payload = [
            'chat_id' => $channel,
            'document' => new CURLFile($sendPath),
            'caption' => "🗄 <b>بکاپ خودکار خشی بوت</b>\n\n▫️ <b>دیتابیس:</b> <code>{$dbname}</code>\n▫️ <b>حجم:</b> <code>{$sizeKb}</code>\n▫️ <b>زمان:</b> <code>{$stamp}</code>",
            'parse_mode' => 'HTML',
        ];
        if ($topicId !== null) {
            $payload['message_thread_id'] = $topicId;
        }
        $res = telegram('sendDocument', $payload);
        @unlink($sendPath);

        if (is_array($res) && !empty($res['ok'])) {
            config_set('setting', 'autobackup_last_run', (string) time());
            return ['ok' => true, 'size' => $sizeKb];
        }
        return ['ok' => false, 'error' => (string) ($res['description'] ?? 'ارسال فایل به گپ گزارشات ناموفق بود.')];
    }
}

if (!function_exists('khashiExtractConfigsFromSubUrl')) {
    function khashiExtractConfigsFromSubUrl(string $subUrl): array
    {
        if ($subUrl === '' || !preg_match('#^https?://#i', $subUrl)) {
            return [];
        }
        $ch = curl_init($subUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERAGENT => 'v2rayNG/1.8.5',
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if (!is_string($body) || trim($body) === '' || $code >= 400) {
            return [];
        }
        $raw = trim($body);
        // Decode Base64 if the subscription returns base64-encoded configs
        if (!preg_match('#^(vless|vmess|trojan|ss|ssr|hysteria2|hysteria|tuic|wireguard)://#im', $raw)) {
            $cleanB64 = preg_replace('/\s+/', '', $raw);
            $decoded = base64_decode($cleanB64, true);
            if (is_string($decoded) && $decoded !== '') {
                $raw = $decoded;
            }
        }
        $lines = preg_split('/\r\n|\r|\n/', $raw);
        $configs = [];
        foreach ($lines as $line) {
            $line = trim((string) $line);
            if ($line !== '' && preg_match('#^(vless|vmess|trojan|ss|ssr|hysteria2|hysteria|tuic|wireguard)://#i', $line)) {
                $configs[] = $line;
            }
        }
        return array_values(array_unique($configs));
    }
}

if (!function_exists('khashiHandleSubConfigExtract')) {
    /**
     * Handles the colorful glass button "🔑 دریافت کانفیگ‌ها (استخراج از ساب)"
     * Extracts individual configs from the user's subscription link and sends them cleanly.
     */
    function khashiHandleSubConfigExtract($datain, $from_id): bool
    {
        global $ManagePanel, $admin_ids, $domainhosts, $message_id;
        if (!is_string($datain)) {
            return false;
        }

        // 1) One-Click Deep-Link Step 1: Ask OS (Android vs iPhone)
        if (preg_match('/^khashi_onelink_([a-zA-Z0-9_-]+)$/', $datain, $om)) {
            $invoiceId = $om[1];
            $invoice = select("invoice", "*", "id_invoice", $invoiceId, "select");
            if (!is_array($invoice) || ((string) $invoice['id_user'] !== (string) $from_id && !in_array($from_id, $admin_ids))) {
                sendmessage($from_id, "⛔️ سرویس مورد نظر یافت نشد.", null, 'HTML');
                return true;
            }
            $osKb = json_encode([
                'inline_keyboard' => [
                    [
                        ['text' => '🤖 اندروید (Android)', 'callback_data' => "khashi_os_android_{$invoiceId}", 'style' => 'success'],
                        ['text' => '🍎 آیفون (iOS)', 'callback_data' => "khashi_os_ios_{$invoiceId}", 'style' => 'primary'],
                    ],
                    [
                        ['text' => '🔙 جزئیات سرویس', 'callback_data' => "product_{$invoiceId}"],
                        ['text' => '🏠 منوی اصلی', 'callback_data' => 'backuser', 'style' => 'success'],
                    ],
                ],
            ], JSON_UNESCAPED_UNICODE);
            sendmessage(
                $from_id,
                "📲 <b>اتصال خودکار تک‌کلیکی به اپ VPN</b>\n\n"
                . "👤 سرویس: <code>" . htmlspecialchars((string) $invoice['username'], ENT_QUOTES, 'UTF-8') . "</code>\n\n"
                . "لطفاً سیستم‌عامل گوشی خود را انتخاب کنید تا دکمه‌های افزودن مستقیم به اپلیکیشن برایتان نمایش داده شود 👇",
                $osKb,
                'HTML'
            );
            return true;
        }

        // 2) One-Click Deep-Link Step 2: OS-specific VPN app deep-link buttons
        if (preg_match('/^khashi_os_(android|ios)_([a-zA-Z0-9_-]+)$/', $datain, $dm)) {
            $os        = $dm[1];
            $invoiceId = $dm[2];
            $invoice   = select("invoice", "*", "id_invoice", $invoiceId, "select");
            if (!is_array($invoice) || ((string) $invoice['id_user'] !== (string) $from_id && !in_array($from_id, $admin_ids))) {
                sendmessage($from_id, "⛔️ سرویس مورد نظر یافت نشد.", null, 'HTML');
                return true;
            }
            $dataUser = $ManagePanel->DataUser($invoice['Service_location'], $invoice['username']);
            $subUrl   = is_array($dataUser) ? trim((string) ($dataUser['subscription_url'] ?? '')) : '';
            if ($subUrl === '') {
                sendmessage($from_id, "⚠️ لینک سابسکریپشن این سرویس یافت نشد.", null, 'HTML');
                return true;
            }

            $domainClean = preg_replace('#^https?://#i', '', rtrim((string) $domainhosts, '/'));
            $svcName     = (string) ($invoice['username'] ?: 'KashiNet');
            $makeOpen    = static fn(string $appKey): string =>
                "https://{$domainClean}/sub/open.php?app={$appKey}&url=" . rawurlencode($subUrl) . "&name=" . rawurlencode($svcName);

            if ($os === 'android') {
                $osTitle = '🤖 اندروید (Android)';
                $appRows = [
                    [
                        ['text' => '⚡ افزودن در Happ (پیشنهادی)', 'url' => $makeOpen('happ'), 'style' => 'success'],
                    ],
                    [
                        ['text' => '🚀 افزودن در Hiddify', 'url' => $makeOpen('hiddify'), 'style' => 'primary'],
                        ['text' => '🔷 افزودن در v2rayNG', 'url' => $makeOpen('v2rayng'), 'style' => 'primary'],
                    ],
                    [
                        ['text' => '📦 افزودن در V2Box', 'url' => $makeOpen('v2box'), 'style' => 'primary'],
                    ],
                ];
            } else {
                $osTitle = '🍎 آیفون (iOS)';
                $appRows = [
                    [
                        ['text' => '⚡ افزودن در Happ (پیشنهادی)', 'url' => $makeOpen('happ'), 'style' => 'success'],
                    ],
                    [
                        ['text' => '🍎 افزودن در Streisand', 'url' => $makeOpen('streisand'), 'style' => 'primary'],
                        ['text' => '📦 افزودن در V2Box', 'url' => $makeOpen('v2box'), 'style' => 'primary'],
                    ],
                    [
                        ['text' => '🚀 افزودن در Hiddify', 'url' => $makeOpen('hiddify'), 'style' => 'primary'],
                        ['text' => '✈️ Shadowrocket', 'url' => $makeOpen('shadowrocket'), 'style' => 'primary'],
                    ],
                ];
            }

            $appRows[] = [
                ['text' => '📋 کپی لینک اشتراک', 'copy_text' => ['text' => $subUrl], 'style' => 'success'],
            ];
            $appRows[] = [
                ['text' => '🔄 تغییر سیستم‌عامل', 'callback_data' => "khashi_onelink_{$invoiceId}"],
                ['text' => '🏠 منوی اصلی', 'callback_data' => 'backuser', 'style' => 'success'],
            ];

            $msgTxt = "📲 <b>اتصال خودکار تک‌کلیکی — {$osTitle}</b>\n\n"
                . "👤 سرویس: <code>" . htmlspecialchars($svcName, ENT_QUOTES, 'UTF-8') . "</code>\n"
                . "🔗 لینک اشتراک:\n<code>" . htmlspecialchars($subUrl, ENT_QUOTES, 'UTF-8') . "</code>\n\n"
                . "کافی است روی نام اپلیکیشن نصب‌شده روی گوشی خود بزنید تا سابسکریپشن <b>به‌صورت خودکار</b> وارد برنامه شود 👇";

            Editmessagetext($from_id, $message_id, $msgTxt, json_encode(['inline_keyboard' => $appRows], JSON_UNESCAPED_UNICODE));
            return true;
        }

        if (!preg_match('/^khashi_subcfg_([a-zA-Z0-9_-]+)$/', $datain, $m)) {
            return false;
        }
        $invoiceId = $m[1];
        $invoice = select("invoice", "*", "id_invoice", $invoiceId, "select");
        if (!is_array($invoice) || ((string) $invoice['id_user'] !== (string) $from_id && !in_array($from_id, $admin_ids))) {
            sendmessage($from_id, "⛔️ سرویس مورد نظر یافت نشد.", null, 'HTML');
            return true;
        }

        $dataUser = $ManagePanel->DataUser($invoice['Service_location'], $invoice['username']);
        $subUrl = is_array($dataUser) ? (string) ($dataUser['subscription_url'] ?? '') : '';
        $configs = khashiExtractConfigsFromSubUrl($subUrl);
        $wgLinks = (is_array($dataUser) && !empty($dataUser['wireguard']) && is_array($dataUser['wireguard'])) ? $dataUser['wireguard'] : [];

        if (empty($configs) && is_array($dataUser) && !empty($dataUser['links']) && is_array($dataUser['links'])) {
            foreach ($dataUser['links'] as $lnk) {
                $lnk = trim((string) $lnk);
                if ($lnk !== '' && preg_match('#^(vless|vmess|trojan|ss|ssr|hysteria2|hysteria|tuic|wireguard)://#i', $lnk)) {
                    $configs[] = $lnk;
                }
            }
        }

        $navKb = json_encode([
            'inline_keyboard' => [
                [
                    ['text' => '🔙 مرحله قبل (جزئیات سرویس)', 'callback_data' => "product_{$invoiceId}"],
                    ['text' => '🏠 منوی اصلی', 'callback_data' => 'backuser', 'style' => 'success'],
                ]
            ]
        ], JSON_UNESCAPED_UNICODE);

        if (empty($configs) && empty($wgLinks)) {
            sendmessage(
                $from_id,
                "⚠️ امکان استخراج کانفیگ از لینک سابسکریپشن وجود نداشت.\nمی‌توانید مستقیم از لینک ساب استفاده کنید:\n\n<code>" . htmlspecialchars($subUrl, ENT_QUOTES, 'UTF-8') . "</code>",
                $navKb,
                'HTML'
            );
            return true;
        }

        if (!empty($configs)) {
            $header = "🔑 <b>کانفیگ‌های استخراج‌شده از لینک سابسکریپشن</b>\n"
                . "👤 سرویس: <code>" . htmlspecialchars((string) $invoice['username'], ENT_QUOTES, 'UTF-8') . "</code>\n"
                . "📦 تعداد کانفیگ: <b>" . count($configs) . "</b>\n\n"
                . "برای کپی کردن، روی هر کانفیگ لمس کنید 👇\n\n";

            $chunk = $header;
            $chunks = [];
            foreach ($configs as $idx => $cfg) {
                $num = $idx + 1;
                $entry = "🔹 <b>کانفیگ #{$num}:</b>\n<code>" . htmlspecialchars($cfg, ENT_QUOTES, 'UTF-8') . "</code>\n\n";
                if (mb_strlen($chunk . $entry) > 3600) {
                    $chunks[] = $chunk;
                    $chunk = $entry;
                } else {
                    $chunk .= $entry;
                }
            }
            if (trim($chunk) !== '') {
                $chunks[] = $chunk;
            }

            $totalChunks = count($chunks);
            foreach ($chunks as $i => $msgText) {
                $kb = ($i === $totalChunks - 1) ? $navKb : null;
                sendmessage($from_id, $msgText, $kb, 'HTML');
            }
        }

        if (!empty($wgLinks) && function_exists('sendWireguardFiles')) {
            sendWireguardFiles($from_id, $wgLinks, (string) $invoice['username']);
        }
        return true;
    }
}
