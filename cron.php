<?php
// cron.php - Bu faylni serverda har kuni 08:00 va 20:00 da ishlaydigan qilib sozlang (Cron Job)
// Masalan: 0 8,20 * * * php /path/to/cron.php

require_once __DIR__ . '/config.php';

$pdo = getPDO();
$today = date('Y-m-d');
$hour = (int)date('H');

echo "Cron ishga tushdi: " . date('Y-m-d H:i:s') . "\n";

// 08:00 atrofida kunlik so'zlarni generatsiya qilish va xabar yuborish
if ($hour >= 7 && $hour <= 10) {
    // Bugungi so'zlar bormi?
    $stmt = $pdo->prepare("SELECT id FROM daily_words WHERE date = ?");
    $stmt->execute([$today]);
    
    if (!$stmt->fetch()) {
        // Yo'q bo'lsa, 15 ta tasodifiy so'zni tanlaymiz
        $stmt = $pdo->query("SELECT id FROM words ORDER BY RAND() LIMIT 15");
        $word_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (!empty($word_ids)) {
            $json_ids = json_encode($word_ids);
            $stmt = $pdo->prepare("INSERT INTO daily_words (date, word_ids) VALUES (?, ?)");
            $stmt->execute([$today, $json_ids]);
            
            echo "Bugungi 15 ta so'z bazaga yozildi.\n";
            
            // Foydalanuvchilarga xabar yuborish
            $users = $pdo->query("SELECT telegram_id FROM users WHERE is_blocked = 0")->fetchAll(PDO::FETCH_COLUMN);
            $count = 0;
            foreach ($users as $tg_id) {
                $res = apiRequest("sendMessage", [
                    "chat_id" => $tg_id,
                    "text" => "🌅 Xayrli tong! Bugungi 15 ta yangi so'z tayyor. O'rganishni boshlaysizmi?",
                    "reply_markup" => ["keyboard" => [[["text" => "📖 So'zlar"]]], "resize_keyboard" => true, "one_time_keyboard" => true]
                ]);
                if ($res) $count++;
            }
            echo "$count ta foydalanuvchiga ertalabki xabar yuborildi.\n";
        } else {
            echo "Bazadan so'zlar topilmadi!\n";
        }
    } else {
        echo "Bugungi so'zlar allaqachon yaratilgan.\n";
    }
}

// 20:00 atrofida test yechish uchun eslatma
if ($hour >= 19 && $hour <= 22) {
    // Eslatma faqat test yechmaganlarga yoki hammaga yuborilishi mumkin
    // Keling, hammaga xabar jo'natamiz
    
    // Lekin buni ham kunda bir marta jo'natish uchun bazada flag saqlash kerak
    // Buning uchun settings jadvalidan foydalanamiz
    $setting_key = 'last_evening_reminder_' . $today;
    $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->execute([$setting_key]);
    
    if (!$stmt->fetch()) {
        $users = $pdo->query("SELECT telegram_id FROM users WHERE is_blocked = 0")->fetchAll(PDO::FETCH_COLUMN);
        $count = 0;
        foreach ($users as $tg_id) {
            $res = apiRequest("sendMessage", [
                "chat_id" => $tg_id,
                "text" => "🌙 Xayrli kech! Bugun test ishlashni unutmang. XP laringizni ko'paytiring!",
                "reply_markup" => ["keyboard" => [[["text" => "📝 Test ishlash"]]], "resize_keyboard" => true, "one_time_keyboard" => true]
            ]);
            if ($res) $count++;
        }
        
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, 'sent')");
        $stmt->execute([$setting_key]);
        
        echo "$count ta foydalanuvchiga kechki xabar yuborildi.\n";
    } else {
        echo "Kechki eslatma allaqachon yuborilgan.\n";
    }
}

echo "Cron tugadi.\n";
