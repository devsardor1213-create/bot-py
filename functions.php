<?php
require_once 'config.php';

function checkSub($user_id) {
    $pdo = getPDO();
    $stmt = $pdo->query("SELECT channel_username FROM channels WHERE required = 1");
    $channels = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $not_joined = [];
    foreach ($channels as $channel) {
        $res = apiRequest("getChatMember", ["chat_id" => "@" . ltrim($channel, '@'), "user_id" => $user_id]);
        if (!$res || ($res['status'] != 'member' && $res['status'] != 'administrator' && $res['status'] != 'creator')) {
            $not_joined[] = $channel;
        }
    }
    return $not_joined;
}

function registerUser($user) {
    $pdo = getPDO();
    $stmt = $pdo->prepare("SELECT id FROM users WHERE telegram_id = ?");
    $stmt->execute([$user['id']]);
    if (!$stmt->fetch()) {
        $stmt = $pdo->prepare("INSERT INTO users (telegram_id, first_name, username) VALUES (?, ?, ?)");
        $stmt->execute([$user['id'], $user['first_name'] ?? '', $user['username'] ?? '']);
        return $pdo->lastInsertId();
    }
    return null;
}

function updateLastActivity($telegram_id) {
    $pdo = getPDO();
    $stmt = $pdo->prepare("UPDATE users SET last_activity = NOW() WHERE telegram_id = ?");
    $stmt->execute([$telegram_id]);
}

function getUserData($telegram_id) {
    $pdo = getPDO();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE telegram_id = ?");
    $stmt->execute([$telegram_id]);
    return $stmt->fetch();
}

function getMainMenu() {
    return [
        "keyboard" => [
            [["text" => "📖 So'zlar"], ["text" => "📝 Test ishlash"]],
            [["text" => "📊 Statistikam"], ["text" => "🏆 Reyting"]],
            [["text" => "🎁 Bonus"], ["text" => "👤 Profil"]],
            [["text" => "ℹ️ Yordam"]]
        ],
        "resize_keyboard" => true
    ];
}

function updateStreak($user_id) {
    $pdo = getPDO();
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    
    $stmt = $pdo->prepare("SELECT * FROM streaks WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $streak = $stmt->fetch();
    
    if ($streak) {
        if ($streak['last_active_date'] == $yesterday) {
            $stmt = $pdo->prepare("UPDATE streaks SET last_active_date = ?, current_streak = current_streak + 1 WHERE user_id = ?");
            $stmt->execute([$today, $user_id]);
        } elseif ($streak['last_active_date'] < $yesterday) {
            $stmt = $pdo->prepare("UPDATE streaks SET last_active_date = ?, current_streak = 1 WHERE user_id = ?");
            $stmt->execute([$today, $user_id]);
        }
    } else {
        $stmt = $pdo->prepare("INSERT INTO streaks (user_id, last_active_date, current_streak) VALUES (?, ?, 1)");
        $stmt->execute([$user_id, $today]);
    }
}
