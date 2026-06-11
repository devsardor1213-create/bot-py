<?php
require_once 'config.php';
require_once 'functions.php';

$content = file_get_contents("php://input");
$update = json_decode($content, true);

if (!$update) {
    exit;
}

if (isset($update["message"])) {
    $message = $update["message"];
    $chat_id = $message["chat"]["id"];
    $text = $message["text"] ?? '';
    $user = $message["from"];
    
    // Register user if not exists
    $new_user_id = registerUser($user);
    updateLastActivity($user['id']);
    
    // Referral Check
    if ($new_user_id && strpos($text, '/start ref') === 0) {
        $referrer_id = str_replace('/start ref', '', $text);
        if (is_numeric($referrer_id)) {
            $pdo = getPDO();
            $stmt = $pdo->prepare("SELECT id FROM users WHERE telegram_id = ?");
            $stmt->execute([$referrer_id]);
            $ref_user = $stmt->fetch();
            if ($ref_user) {
                $stmt = $pdo->prepare("INSERT INTO referrals (referrer_user_id, referred_user_id) VALUES (?, ?)");
                $stmt->execute([$ref_user['id'], $new_user_id]);
                
                // Give referral XP
                $stmt = $pdo->prepare("UPDATE users SET xp = xp + 50 WHERE id = ?");
                $stmt->execute([$ref_user['id']]);
                apiRequest("sendMessage", [
                    "chat_id" => $referrer_id,
                    "text" => "🎉 Yangi foydalanuvchi taklif qildingiz! +50 XP berildi."
                ]);
            }
        }
    }

    $not_joined = checkSub($user['id']);
    if (!empty($not_joined)) {
        $keyboard = ["inline_keyboard" => []];
        foreach ($not_joined as $ch) {
            $keyboard["inline_keyboard"][] = [["text" => "Obuna bo'lish 📢", "url" => "https://t.me/" . ltrim($ch, '@')]];
        }
        $keyboard["inline_keyboard"][] = [["text" => "✅ Tekshirish", "callback_data" => "check_sub"]];
        
        apiRequest("sendMessage", [
            "chat_id" => $chat_id,
            "text" => "Botdan foydalanish uchun quyidagi kanallarga obuna bo'ling:",
            "reply_markup" => $keyboard
        ]);
        exit;
    }

    if ($text == '/start') {
        apiRequest("sendMessage", [
            "chat_id" => $chat_id,
            "text" => "👋 Assalomu alaykum! Ingliz tilini o'rganish botiga xush kelibsiz. Quyidagi menyudan tanlang:",
            "reply_markup" => getMainMenu()
        ]);
    } elseif ($text == '👤 Profil') {
        $u_data = getUserData($user['id']);
        $pdo = getPDO();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM saved_words WHERE user_id = ?");
        $stmt->execute([$u_data['id']]);
        $saved = $stmt->fetchColumn();
        
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM test_sessions WHERE user_id = ?");
        $stmt->execute([$u_data['id']]);
        $tests_done = $stmt->fetchColumn();
        
        $stmt = $pdo->prepare("SELECT current_streak FROM streaks WHERE user_id = ?");
        $stmt->execute([$u_data['id']]);
        $streak = $stmt->fetchColumn() ?: 0;
        
        $streak_icons = str_repeat('🔥', min($streak, 5));
        
        $msg = "👤 <b>Sizning profilingiz:</b>\n\n";
        $msg .= "🆔 ID: <code>{$user['id']}</code>\n";
        $msg .= "👤 Ism: {$user['first_name']}\n";
        $msg .= "🎓 Daraja: {$u_data['level']}\n";
        $msg .= "⭐️ Jami XP: {$u_data['xp']}\n";
        $msg .= "📚 O'rganilgan so'zlar: {$saved}\n";
        $msg .= "📝 Ishlangan testlar: {$tests_done}\n";
        $msg .= "🔥 Ketma-ket kunlar: {$streak} {$streak_icons}\n\n";
        $msg .= "🔗 Sizning referal havolangiz: https://t.me/".BOT_USERNAME."?start=ref{$user['id']}";
        
        apiRequest("sendMessage", [
            "chat_id" => $chat_id,
            "text" => $msg,
            "parse_mode" => "HTML"
        ]);
    } elseif ($text == '🎁 Bonus') {
        $u_data = getUserData($user['id']);
        $pdo = getPDO();
        $today = date('Y-m-d');
        $stmt = $pdo->prepare("SELECT id FROM daily_bonus WHERE user_id = ? AND date = ?");
        $stmt->execute([$u_data['id'], $today]);
        if ($stmt->fetch()) {
            apiRequest("sendMessage", [
                "chat_id" => $chat_id,
                "text" => "❌ Bugungi bonus allaqachon olingan. Ertaga yana urinib ko'ring!"
            ]);
        } else {
            $xp_awarded = 20; // This could come from settings
            $stmt = $pdo->prepare("INSERT INTO daily_bonus (user_id, date, xp_awarded) VALUES (?, ?, ?)");
            $stmt->execute([$u_data['id'], $today, $xp_awarded]);
            $stmt = $pdo->prepare("UPDATE users SET xp = xp + ? WHERE id = ?");
            $stmt->execute([$xp_awarded, $u_data['id']]);
            updateStreak($u_data['id']);
            
            apiRequest("sendMessage", [
                "chat_id" => $chat_id,
                "text" => "🎉 Tabriklaymiz! Sizga +$xp_awarded XP bonus berildi."
            ]);
        }
    } elseif ($text == '🏆 Reyting') {
        $pdo = getPDO();
        $stmt = $pdo->query("SELECT first_name, xp FROM users ORDER BY xp DESC LIMIT 10");
        $top = $stmt->fetchAll();
        $msg = "🏆 <b>TOP 10 Reyting:</b>\n\n";
        $medals = ['🥇', '🥈', '🥉'];
        foreach ($top as $i => $u) {
            $medal = $i < 3 ? $medals[$i] : ($i + 1) . ".";
            $msg .= "{$medal} {$u['first_name']} - {$u['xp']} XP\n";
        }
        apiRequest("sendMessage", [
            "chat_id" => $chat_id,
            "text" => $msg,
            "parse_mode" => "HTML"
        ]);
    } elseif ($text == 'ℹ️ Yordam') {
        apiRequest("sendMessage", [
            "chat_id" => $chat_id,
            "text" => "ℹ️ <b>Yordam bo'limi</b>\n\nBot orqali ingliz tilini interaktiv o'rganishingiz mumkin.\n- 📖 <b>So'zlar</b>: Har kuni yangi so'zlarni o'rganing.\n- 📝 <b>Test ishlash</b>: O'rganganlaringizni tekshiring va XP yig'ing.\n- 🎁 <b>Bonus</b>: Har kuni kirib bonus oling va reytingingizni oshiring.\n\nSavol yoki takliflar uchun admin bilan bog'laning.",
            "parse_mode" => "HTML"
        ]);
    } elseif ($text == '📖 So\'zlar') {
        // Will implement pagination of words
        sendWord($chat_id, $user['id'], 0);
    } elseif ($text == '📝 Test ishlash') {
        // Will implement test sessions
        startTestSession($chat_id, $user['id']);
    } elseif ($text == '📊 Statistikam') {
        $pdo = getPDO();
        $stmt = $pdo->query("SELECT COUNT(*) FROM users");
        $total_users = $stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM saved_words");
        $total_saved = $stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM test_sessions");
        $total_tests = $stmt->fetchColumn();
        
        $msg = "📊 <b>Umumiy statistika:</b>\n\n";
        $msg .= "👥 Jami foydalanuvchilar: {$total_users}\n";
        $msg .= "📚 O'rganilgan so'zlar: {$total_saved}\n";
        $msg .= "📝 Ishlangan testlar: {$total_tests}\n";
        
        apiRequest("sendMessage", [
            "chat_id" => $chat_id,
            "text" => $msg,
            "parse_mode" => "HTML"
        ]);
    }
} elseif (isset($update["callback_query"])) {
    $cb = $update["callback_query"];
    $user_id = $cb["from"]["id"];
    $chat_id = $cb["message"]["chat"]["id"];
    $message_id = $cb["message"]["message_id"];
    $data = $cb["data"];
    
    updateLastActivity($user_id);
    
    if ($data == "check_sub") {
        $not_joined = checkSub($user_id);
        if (empty($not_joined)) {
            apiRequest("deleteMessage", [
                "chat_id" => $chat_id,
                "message_id" => $message_id
            ]);
            apiRequest("sendMessage", [
                "chat_id" => $chat_id,
                "text" => "✅ Obuna tasdiqlandi! Rahmat. Asosiy menyudan foydalanishingiz mumkin.",
                "reply_markup" => getMainMenu()
            ]);
        } else {
            apiRequest("answerCallbackQuery", [
                "callback_query_id" => $cb["id"],
                "text" => "❌ Hali barcha kanallarga obuna bo'lmadingiz!",
                "show_alert" => true
            ]);
        }
    } elseif (strpos($data, "word_") === 0) {
        // word_offset
        $offset = (int)str_replace("word_", "", $data);
        sendWord($chat_id, $user_id, $offset, $message_id);
    } elseif (strpos($data, "saveword_") === 0) {
        $word_id = (int)str_replace("saveword_", "", $data);
        $u_data = getUserData($user_id);
        $pdo = getPDO();
        try {
            $stmt = $pdo->prepare("INSERT INTO saved_words (user_id, word_id) VALUES (?, ?)");
            $stmt->execute([$u_data['id'], $word_id]);
            apiRequest("answerCallbackQuery", [
                "callback_query_id" => $cb["id"],
                "text" => "✅ So'z saqlandi!",
                "show_alert" => false
            ]);
            updateStreak($u_data['id']);
        } catch(PDOException $e) {
            apiRequest("answerCallbackQuery", [
                "callback_query_id" => $cb["id"],
                "text" => "ℹ️ Bu so'z allaqachon saqlangan.",
                "show_alert" => false
            ]);
        }
    } elseif (strpos($data, "testans_") === 0) {
        // format: testans_SESSIONID_ANSWERID
        $parts = explode("_", $data);
        $session_id = (int)$parts[1];
        $answer_id = (int)$parts[2];
        processTestAnswer($chat_id, $user_id, $session_id, $answer_id, $message_id);
    }
}

function sendWord($chat_id, $telegram_user_id, $offset, $message_id = null) {
    $pdo = getPDO();
    $today = date('Y-m-d');
    
    // Check if daily words exist
    $stmt = $pdo->prepare("SELECT word_ids FROM daily_words WHERE date = ?");
    $stmt->execute([$today]);
    $daily = $stmt->fetch();
    
    if (!$daily) {
        // Generate daily words on the fly if not exists
        $stmt = $pdo->query("SELECT id FROM words ORDER BY RAND() LIMIT 15");
        $word_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (empty($word_ids)) {
            $text = "Boshqa so'z topilmadi! (Baza bo'sh)";
            if ($message_id) {
                apiRequest("answerCallbackQuery", ["callback_query_id" => $GLOBALS['update']["callback_query"]["id"], "text" => "Baza bo'sh."]);
            } else {
                apiRequest("sendMessage", ["chat_id" => $chat_id, "text" => $text]);
            }
            return;
        }
        
        $json_ids = json_encode($word_ids);
        $stmt = $pdo->prepare("INSERT INTO daily_words (date, word_ids) VALUES (?, ?)");
        $stmt->execute([$today, $json_ids]);
        $daily = ['word_ids' => $json_ids];
    }
    
    $word_ids = json_decode($daily['word_ids'], true);
    
    if (!isset($word_ids[$offset])) {
        if ($message_id) {
            apiRequest("answerCallbackQuery", [
                "callback_query_id" => $GLOBALS['update']["callback_query"]["id"],
                "text" => "Bugungi so'zlar ro'yxati tugadi!"
            ]);
        } else {
            apiRequest("sendMessage", [
                "chat_id" => $chat_id,
                "text" => "Bugungi 15 ta so'z ro'yxati tugadi."
            ]);
        }
        return;
    }
    
    $current_word_id = $word_ids[$offset];
    $stmt = $pdo->prepare("SELECT * FROM words WHERE id = ?");
    $stmt->execute([$current_word_id]);
    $word = $stmt->fetch();
    
    $text = "📅 <b>Bugungi so'zlar (" . ($offset + 1) . "/15)</b>\n\n";
    $text .= "🇬🇧 <b>" . htmlspecialchars($word['english']) . "</b>\n";
    $text .= "🇺🇿 " . htmlspecialchars($word['uzbek']) . "\n\n";
    $text .= "📝 <i>" . htmlspecialchars($word['example_en']) . "</i>\n";
    $text .= "🇺🇿 <i>" . htmlspecialchars($word['example_uz']) . "</i>\n";
    
    $keyboard = ["inline_keyboard" => [[
        ["text" => "❤️ Saqlash", "callback_data" => "saveword_" . $word['id']]
    ], []]];
    
    if ($offset > 0) {
        $keyboard["inline_keyboard"][1][] = ["text" => "⬅️ Oldingi", "callback_data" => "word_" . ($offset - 1)];
    }
    if ($offset < count($word_ids) - 1) {
        $keyboard["inline_keyboard"][1][] = ["text" => "Keyingi ➡️", "callback_data" => "word_" . ($offset + 1)];
    }
    
    if ($message_id) {
        apiRequest("editMessageText", [
            "chat_id" => $chat_id,
            "message_id" => $message_id,
            "text" => $text,
            "parse_mode" => "HTML",
            "reply_markup" => $keyboard
        ]);
    } else {
        apiRequest("sendMessage", [
            "chat_id" => $chat_id,
            "text" => $text,
            "parse_mode" => "HTML",
            "reply_markup" => $keyboard
        ]);
    }
}

function startTestSession($chat_id, $telegram_user_id) {
    $u_data = getUserData($telegram_user_id);
    $pdo = getPDO();
    
    // Check if there are at least 10 tests
    $stmt = $pdo->query("SELECT id FROM tests ORDER BY RAND() LIMIT 10");
    $tests = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (count($tests) == 0) {
        apiRequest("sendMessage", [
            "chat_id" => $chat_id,
            "text" => "❌ Hozircha testlar bazasi bo'sh."
        ]);
        return;
    }
    
    $stmt = $pdo->prepare("INSERT INTO test_sessions (user_id) VALUES (?)");
    $stmt->execute([$u_data['id']]);
    $session_id = $pdo->lastInsertId();
    
    sendNextTest($chat_id, $telegram_user_id, $session_id);
}

function sendNextTest($chat_id, $telegram_user_id, $session_id, $message_id = null) {
    $u_data = getUserData($telegram_user_id);
    $pdo = getPDO();
    
    // Find tests answered in this session
    $stmt = $pdo->prepare("SELECT test_id FROM test_results WHERE session_id = ?");
    $stmt->execute([$session_id]);
    $answered = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // We assume 10 tests per session max. Let's find a test not answered yet.
    // In a real scenario, we'd store the selected 10 tests in another table, or just pick random 10 at start.
    // For simplicity, we just pick a random test not in answered.
    $placeholders = str_repeat('?,', count($answered) - 1) . '?';
    if (count($answered) > 0 && count($answered) >= 10) {
        finishTestSession($chat_id, $session_id, $message_id);
        return;
    }
    
    $q = "SELECT * FROM tests";
    if (count($answered) > 0) {
        $q .= " WHERE id NOT IN ($placeholders)";
    }
    $q .= " ORDER BY RAND() LIMIT 1";
    
    $stmt = $pdo->prepare($q);
    if (count($answered) > 0) {
        $stmt->execute($answered);
    } else {
        $stmt->execute();
    }
    $test = $stmt->fetch();
    
    if (!$test) {
        // No more tests available
        finishTestSession($chat_id, $session_id, $message_id);
        return;
    }
    
    $stmt = $pdo->prepare("SELECT * FROM test_answers WHERE test_id = ? ORDER BY RAND()");
    $stmt->execute([$test['id']]);
    $answers = $stmt->fetchAll();
    
    $text = "📝 <b>Test:</b>\n" . htmlspecialchars($test['question']);
    
    $keyboard = ["inline_keyboard" => []];
    $row = [];
    $labels = ['A', 'B', 'C', 'D'];
    foreach ($answers as $idx => $ans) {
        $label = $labels[$idx % 4];
        $row[] = ["text" => $label . ") " . $ans['answer_text'], "callback_data" => "testans_{$session_id}_{$ans['id']}"];
        if (count($row) == 2) {
            $keyboard["inline_keyboard"][] = $row;
            $row = [];
        }
    }
    if (count($row) > 0) {
        $keyboard["inline_keyboard"][] = $row;
    }
    
    if ($message_id) {
        // Using editMessageText for continuous testing
        apiRequest("editMessageText", [
            "chat_id" => $chat_id,
            "message_id" => $message_id,
            "text" => $text,
            "parse_mode" => "HTML",
            "reply_markup" => $keyboard
        ]);
    } else {
        apiRequest("sendMessage", [
            "chat_id" => $chat_id,
            "text" => $text,
            "parse_mode" => "HTML",
            "reply_markup" => $keyboard
        ]);
    }
}

function processTestAnswer($chat_id, $telegram_user_id, $session_id, $answer_id, $message_id) {
    $pdo = getPDO();
    $stmt = $pdo->prepare("SELECT test_id, is_correct FROM test_answers WHERE id = ?");
    $stmt->execute([$answer_id]);
    $ans = $stmt->fetch();
    
    if (!$ans) return; // invalid answer
    
    // Record result
    $stmt = $pdo->prepare("INSERT INTO test_results (session_id, test_id, selected_answer_id, is_correct) VALUES (?, ?, ?, ?)");
    $stmt->execute([$session_id, $ans['test_id'], $answer_id, $ans['is_correct']]);
    
    // Get correct answer text
    $stmt = $pdo->prepare("SELECT answer_text FROM test_answers WHERE test_id = ? AND is_correct = 1 LIMIT 1");
    $stmt->execute([$ans['test_id']]);
    $correct_ans = $stmt->fetchColumn();
    
    $alert_text = $ans['is_correct'] ? "✅ To'g'ri!" : "❌ Noto'g'ri!\nTo'g'ri javob: " . $correct_ans;
    
    apiRequest("answerCallbackQuery", [
        "callback_query_id" => $GLOBALS['update']["callback_query"]["id"],
        "text" => $alert_text,
        "show_alert" => true
    ]);
    
    // Give XP if correct
    if ($ans['is_correct']) {
        $u_data = getUserData($telegram_user_id);
        $stmt = $pdo->prepare("UPDATE test_sessions SET score = score + 10 WHERE id = ?");
        $stmt->execute([$session_id]);
        
        $stmt = $pdo->prepare("UPDATE users SET xp = xp + 10 WHERE id = ?");
        $stmt->execute([$u_data['id']]);
    }
    
    sendNextTest($chat_id, $telegram_user_id, $session_id, $message_id);
}

function finishTestSession($chat_id, $session_id, $message_id) {
    $pdo = getPDO();
    $stmt = $pdo->prepare("UPDATE test_sessions SET finished_at = NOW() WHERE id = ?");
    $stmt->execute([$session_id]);
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as total, SUM(is_correct) as correct FROM test_results WHERE session_id = ?");
    $stmt->execute([$session_id]);
    $res = $stmt->fetch();
    
    $total = (int)$res['total'];
    $correct = (int)$res['correct'];
    $wrong = $total - $correct;
    $xp = $correct * 10;
    
    $text = "🏁 <b>Test yakunlandi!</b>\n\n";
    $text .= "✅ To'g'ri javoblar: $correct\n";
    $text .= "❌ Noto'g'ri javoblar: $wrong\n";
    $text .= "⭐️ Olingan XP: +$xp";
    
    // Get user id to update streak
    $stmt = $pdo->prepare("SELECT user_id FROM test_sessions WHERE id = ?");
    $stmt->execute([$session_id]);
    $user_id = $stmt->fetchColumn();
    if ($user_id) {
        updateStreak($user_id);
    }
    
    if ($message_id) {
        apiRequest("editMessageText", [
            "chat_id" => $chat_id,
            "message_id" => $message_id,
            "text" => $text,
            "parse_mode" => "HTML"
        ]);
    } else {
        apiRequest("sendMessage", [
            "chat_id" => $chat_id,
            "text" => $text,
            "parse_mode" => "HTML"
        ]);
    }
}
