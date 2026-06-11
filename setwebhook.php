<?php
require_once 'config.php';

// Change this URL to your actual HTTPS domain where bot.php is located
$url = "https://ziyoilm.page.gd/english_bot/bot.php"; 

$res = apiRequest("setWebhook", ["url" => $url]);

if ($res) {
    echo "Webhook muvaffaqiyatli o'rnatildi: " . $url;
} else {
    echo "Xatolik yuz berdi.";
}
