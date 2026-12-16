<?php

require_once __DIR__ . '/db/bootstrap.php';

foreach (['Marzban.php', 'marzneshin.php', 'hiddify.php', 'ibsng.php', 'mikrotik.php', 'mirza_agent.php', 'nexora.php', 'Rebecca.php', 'WGDashboard.php', 'wg_mate.php', 'x-ui_single.php', 'alireza_single.php', 's_ui.php'] as $oldPanelFile) {
    if (is_file(__DIR__ . '/' . $oldPanelFile)) {
        @unlink(__DIR__ . '/' . $oldPanelFile);
    }
}

global $domainhosts;

$setting = config_all('setting');
if (($setting['khashi_ui_v2_applied'] ?? '') !== '1') {
    require_once __DIR__ . '/customization.php';
    $newLayout = khashiDefaultKeyboardLayout();
    $customButtons = khashiGetCustomButtons();
    if (!empty($customButtons)) {
        $customRow = [];
        foreach (array_keys($customButtons) as $cKey) {
            $customRow[] = ['text' => (string) $cKey, 'style' => 'primary'];
            if (count($customRow) === 2) {
                $newLayout[] = $customRow;
                $customRow = [];
            }
        }
        if (!empty($customRow)) {
            $newLayout[] = $customRow;
        }
    }
    khashiSaveKeyboardRows($newLayout);
    config_set('setting', 'khashi_ui_v2_applied', '1');
}
if (function_exists('customEmojiBlocked')) {
    customEmojiBlocked(null, 'reset');
}
if (intval($setting['Channel_Report'] ?? 0) != 0) {
    syncReportTopics($setting['Channel_Report'], languagechange());
}

$webhookSecret = ensureWebhookSecret();

telegram('setWebhook', [
    'url' => "https://$domainhosts/index.php?secret={$webhookSecret['secret']}",
]);
