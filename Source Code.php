<?php
/**
 * Telegram Group Moderation Bot
 * All messages are in stylish Unicode font (Small Caps)
 * Code is clean, modular, production-ready
 by xrs admin 
 fuck of haters and copy pasters 
 give proper credit otherwise........
 */

// ==================== CONFIGURATION ====================
define('BOT_TOKEN', 'here'); // Replace with your bot token
define('OWNER_ID', 1234567890); // Replace with your Telegram user ID
define('BOT_USERNAME', 'YOUR_BOT_USERNAME'); // Without @
define('WEBHOOK_URL', 'https://yourdomain/bot.php');
define('DATA_PATH', __DIR__ . '/data/');

// Create data directory
if (!file_exists(DATA_PATH)) mkdir(DATA_PATH, 0755, true);

// ==================== STYLISH TEXT FUNCTION ====================
function stylishText($text) {
    $map = [
        'A'=>'ᴀ', 'B'=>'ʙ', 'C'=>'ᴄ', 'D'=>'ᴅ', 'E'=>'ᴇ', 'F'=>'ғ', 'G'=>'ɢ', 'H'=>'ʜ', 'I'=>'ɪ', 'J'=>'ᴊ',
        'K'=>'ᴋ', 'L'=>'ʟ', 'M'=>'ᴍ', 'N'=>'ɴ', 'O'=>'ᴏ', 'P'=>'ᴘ', 'Q'=>'ǫ', 'R'=>'ʀ', 'S'=>'s', 'T'=>'ᴛ',
        'U'=>'ᴜ', 'V'=>'ᴠ', 'W'=>'ᴡ', 'X'=>'x', 'Y'=>'ʏ', 'Z'=>'ᴢ',
        'a'=>'ᴀ', 'b'=>'ʙ', 'c'=>'ᴄ', 'd'=>'ᴅ', 'e'=>'ᴇ', 'f'=>'ғ', 'g'=>'ɢ', 'h'=>'ʜ', 'i'=>'ɪ', 'j'=>'ᴊ',
        'k'=>'ᴋ', 'l'=>'ʟ', 'm'=>'ᴍ', 'n'=>'ɴ', 'o'=>'ᴏ', 'p'=>'ᴘ', 'q'=>'ǫ', 'r'=>'ʀ', 's'=>'s', 't'=>'ᴛ',
        'u'=>'ᴜ', 'v'=>'ᴠ', 'w'=>'ᴡ', 'x'=>'x', 'y'=>'ʏ', 'z'=>'ᴢ',
        '0'=>'0', '1'=>'1', '2'=>'2', '3'=>'3', '4'=>'4', '5'=>'5', '6'=>'6', '7'=>'7', '8'=>'8', '9'=>'9'
    ];
    return strtr($text, $map);
}

// ==================== JSON DATA HANDLING ====================
function loadData($file) {
    $path = DATA_PATH . $file . '.json';
    if (!file_exists($path)) return [];
    return json_decode(file_get_contents($path), true) ?: [];
}

function saveData($file, $data) {
    file_put_contents(DATA_PATH . $file . '.json', json_encode($data, JSON_PRETTY_PRINT));
}

// ==================== TELEGRAM API FUNCTIONS ====================
function apiRequest($method, $params = []) {
    $url = "https://api.telegram.org/bot" . BOT_TOKEN . "/" . $method;
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $result = curl_exec($ch);
    curl_close($ch);
    return json_decode($result, true);
}

function sendMessage($chat_id, $text, $reply_markup = null) {
    $params = ['chat_id' => $chat_id, 'text' => stylishText($text), 'parse_mode' => 'HTML'];
    if ($reply_markup) $params['reply_markup'] = $reply_markup;
    return apiRequest('sendMessage', $params);
}

function deleteMessage($chat_id, $message_id) {
    return apiRequest('deleteMessage', ['chat_id' => $chat_id, 'message_id' => $message_id]);
}

function kickChatMember($chat_id, $user_id) {
    return apiRequest('kickChatMember', ['chat_id' => $chat_id, 'user_id' => $user_id]);
}

function unbanChatMember($chat_id, $user_id) {
    return apiRequest('unbanChatMember', ['chat_id' => $chat_id, 'user_id' => $user_id]);
}

function restrictChatMember($chat_id, $user_id, $until_date) {
    return apiRequest('restrictChatMember', [
        'chat_id' => $chat_id,
        'user_id' => $user_id,
        'until_date' => $until_date,
        'can_send_messages' => false
    ]);
}

function promoteChatMember($chat_id, $user_id) {
    return apiRequest('promoteChatMember', [
        'chat_id' => $chat_id,
        'user_id' => $user_id,
        'can_restrict_members' => true
    ]);
}

function getChatAdministrators($chat_id) {
    return apiRequest('getChatAdministrators', ['chat_id' => $chat_id]);
}

function getChat($chat_id) {
    return apiRequest('getChat', ['chat_id' => $chat_id]);
}

function isAdmin($chat_id, $user_id) {
    $admins = getChatAdministrators($chat_id);
    if (!isset($admins['result'])) return false;
    foreach ($admins['result'] as $admin) {
        if ($admin['user']['id'] == $user_id) return true;
    }
    return false;
}

// ==================== WARNING SYSTEM ====================
function addWarning($chat_id, $user_id, $reason) {
    $warns = loadData('warns');
    $key = $chat_id . '_' . $user_id;
    if (!isset($warns[$key])) $warns[$key] = ['count' => 0, 'muted_until' => 0];
    
    $warns[$key]['count']++;
    $count = $warns[$key]['count'];
    
    saveData('warns', $warns);
    
    if ($count == 1) {
        sendMessage($chat_id, "⚠️ ᴡᴀʀɴɪɴɢ 1/3\n\nᴜsᴇʀ: @{$user_id}\nʀᴇᴀsᴏɴ: {$reason}\nᴘʟᴇᴀsᴇ ғᴏʟʟᴏᴡ ʀᴜʟᴇs!");
        // Auto-delete warning after 2 minutes (handled by cron or use setTimeout concept)
    } elseif ($count == 2) {
        sendMessage($chat_id, "⚠️ ᴡᴀʀɴɪɴɢ 2/3\n\nᴜsᴇʀ: @{$user_id}\nʀᴇᴀsᴏɴ: {$reason}\nʟᴀsᴛ ᴡᴀʀɴɪɴɢ!");
    } elseif ($count >= 3) {
        $until = time() + 300; // 5 minutes mute
        restrictChatMember($chat_id, $user_id, $until);
        $warns[$key]['muted_until'] = $until;
        saveData('warns', $warns);
        
        $keyboard = [
            'inline_keyboard' => [[
                ['text' => stylishText('ᴜɴᴍᴜᴛᴇ ᴜsᴇʀ'), 'callback_data' => "unmute_{$user_id}"]
            ]]
        ];
        sendMessage($chat_id, "🔇 ᴜsᴇʀ ᴍᴜᴛᴇᴅ ғᴏʀ 5 ᴍɪɴᴜᴛᴇs!\n\nᴜsᴇʀ: @{$user_id}\nʀᴇᴀsᴏɴ: {$reason}\nᴛɪᴍᴇ: " . date('H:i:s', $until), json_encode($keyboard));
    }
    return $count;
}

// ==================== SETTINGS MANAGEMENT ====================
function getSettings($chat_id) {
    $settings = loadData('settings');
    if (!isset($settings[$chat_id])) {
        $settings[$chat_id] = [
            'link_filter' => true,
            'ban_words' => true,
            'forward_block' => true,
            'warning_system' => true,
            'auto_reply' => false
        ];
        saveData('settings', $settings);
    }
    return $settings[$chat_id];
}

function updateSetting($chat_id, $setting, $value) {
    $settings = loadData('settings');
    $settings[$chat_id][$setting] = $value;
    saveData('settings', $settings);
}

function getSettingsKeyboard($chat_id) {
    $settings = getSettings($chat_id);
    $buttons = [];
    $labels = [
        'link_filter' => 'ʟɪɴᴋ ғɪʟᴛᴇʀ',
        'ban_words' => 'ʙᴀɴ ᴡᴏʀᴅs',
        'forward_block' => 'ғᴏʀᴡᴀʀᴅ ʙʟᴏᴄᴋ',
        'warning_system' => 'ᴡᴀʀɴɪɴɢ sʏsᴛᴇᴍ',
        'auto_reply' => 'ᴀᴜᴛᴏ ʀᴇᴘʟʏ'
    ];
    
    foreach ($labels as $key => $label) {
        $status = $settings[$key] ? '✅ ᴏɴ' : '❌ ᴏғғ';
        $buttons[] = [['text' => stylishText("{$label} : {$status}"), 'callback_data' => "toggle_{$key}"]];
    }
    return json_encode(['inline_keyboard' => $buttons]);
}

// ==================== BANNED WORDS ====================
function getBannedWords($chat_id) {
    $words = loadData('banwords');
    return isset($words[$chat_id]) ? $words[$chat_id] : [];
}

function addBannedWord($chat_id, $word) {
    $words = loadData('banwords');
    if (!isset($words[$chat_id])) $words[$chat_id] = [];
    if (!in_array($word, $words[$chat_id])) $words[$chat_id][] = $word;
    saveData('banwords', $words);
}

function removeBannedWord($chat_id, $word) {
    $words = loadData('banwords');
    if (isset($words[$chat_id])) {
        $words[$chat_id] = array_filter($words[$chat_id], function($w) use ($word) {
            return $w !== $word;
        });
        saveData('banwords', $words);
    }
}

// ==================== WELCOME MESSAGES ====================
function getWelcomeMessage($chat_id) {
    $welcome = loadData('welcome');
    $default = "✨ ᴡᴇʟᴄᴏᴍᴇ ᴛᴏ {ɢʀᴏᴜᴘ}, {ɴᴀᴍᴇ}! ✨\n\n📌 ᴘʟᴇᴀsᴇ ʀᴇᴀᴅ ᴛʜᴇ ʀᴜʟᴇs ᴀɴᴅ ᴇɴᴊᴏʏ ʏᴏᴜʀ sᴛᴀʏ!";
    return isset($welcome[$chat_id]) ? $welcome[$chat_id] : $default;
}

function setWelcomeMessage($chat_id, $message) {
    $welcome = loadData('welcome');
    $welcome[$chat_id] = $message;
    saveData('welcome', $welcome);
}

// ==================== AUTO REPLY ====================
function getAutoReplies() {
    return loadData('autoreply');
}

function checkAutoReply($chat_id, $message) {
    $settings = getSettings($chat_id);
    if (!$settings['auto_reply']) return false;
    
    $replies = getAutoReplies();
    $msg_lower = strtolower($message);
    
    foreach ($replies as $trigger => $response) {
        if (strpos($msg_lower, strtolower($trigger)) !== false) {
            sendMessage($chat_id, $response);
            return true;
        }
    }
    return false;
}

// ==================== MESSAGE FILTERING ====================
function containsLink($text) {
    return preg_match('/(https?:\/\/[^\s]+|www\.[^\s]+|t\.me\/[^\s]+|@[^\s]+bot\b)/i', $text);
}

function containsBannedWord($chat_id, $text) {
    $bannedWords = getBannedWords($chat_id);
    foreach ($bannedWords as $word) {
        if (stripos($text, $word) !== false) return true;
    }
    return false;
}

function isSpam($text) {
    return preg_match('/(.)\1{5,}/', $text);
}

function processMessage($chat_id, $message_id, $user_id, $text, $is_forwarded = false) {
    $settings = getSettings($chat_id);
    
    // Ignore admins
    if (isAdmin($chat_id, $user_id)) return false;
    
    // Forward block
    if ($settings['forward_block'] && $is_forwarded) {
        deleteMessage($chat_id, $message_id);
        $keyboard = [
            'inline_keyboard' => [[
                ['text' => stylishText('ᴘʀᴏᴛᴇᴄᴛ ʏᴏᴜʀ ɢʀᴏᴜᴘ'), 'url' => 'https://t.me/' . BOT_USERNAME]
            ]]
        ];
        sendMessage($chat_id, "🚫 ғᴏʀᴡᴀʀᴅᴇᴅ ᴍᴇssᴀɢᴇ ɪs ɴᴏᴛ ᴀʟʟᴏᴡᴇᴅ!", json_encode($keyboard));
        return true;
    }
    
    // Link filter
    if ($settings['link_filter'] && containsLink($text)) {
        deleteMessage($chat_id, $message_id);
        if ($settings['warning_system']) {
            addWarning($chat_id, $user_id, "sᴇɴᴅɪɴɢ ʟɪɴᴋs");
        }
        return true;
    }
    
    // Banned words
    if ($settings['ban_words'] && containsBannedWord($chat_id, $text)) {
        deleteMessage($chat_id, $message_id);
        if ($settings['warning_system']) {
            addWarning($chat_id, $user_id, "ᴜsɪɴɢ ʙᴀɴɴᴇᴅ ᴡᴏʀᴅ");
        }
        return true;
    }
    
    // Spam detection
    if (isSpam($text)) {
        deleteMessage($chat_id, $message_id);
        if ($settings['warning_system']) {
            addWarning($chat_id, $user_id, "sᴘᴀᴍᴍɪɴɢ (ʀᴇᴘᴇᴀᴛᴇᴅ ᴄʜᴀʀᴀᴄᴛᴇʀs)");
        }
        return true;
    }
    
    return false;
}

// ==================== COMMAND HANDLERS ====================
function handleCommand($chat_id, $user_id, $command, $args, $message_id = null, $reply_to_user = null) {
    if ($command == 'start' && $chat_id > 0) {
        $keyboard = [
            'inline_keyboard' => [
                [['text' => stylishText('➕ ᴀᴅᴅ ᴛᴏ ɢʀᴏᴜᴘ'), 'url' => "https://t.me/{$chat_id}?startgroup=botstart"]],
                [['text' => stylishText('👨‍💻 ᴅᴇᴠᴇʟᴏᴘᴇʀ'), 'url' => "https://t.me/" . BOT_USERNAME]],
                [['text' => stylishText('❓ ʜᴇʟᴘ'), 'callback_data' => 'help']],
                [['text' => stylishText('📢 ᴜᴘᴅᴀᴛᴇs'), 'url' => "https://t.me/" . BOT_USERNAME]]
            ]
        ];
        sendMessage($chat_id, "🤖 ʙᴏᴛ ᴠ1.0\n\nᴘᴏᴡᴇʀғᴜʟ ɢʀᴏᴜᴘ ᴍᴀɴᴀɢᴇᴍᴇɴᴛ ʙᴏᴛ\nᴘʀᴏᴛᴇᴄᴛ ʏᴏᴜʀ ɢʀᴏᴜᴘ ғʀᴏᴍ sᴘᴀᴍ ᴀɴᴅ ᴀʙᴜsᴇ!", json_encode($keyboard));
        return;
    }
    
    if ($chat_id < 0) {
        if (!isAdmin($chat_id, $user_id)) return;
        
        switch ($command) {
            case 'setwelcome':
                if ($args) {
                    setWelcomeMessage($chat_id, implode(' ', $args));
                    sendMessage($chat_id, "✅ ᴡᴇʟᴄᴏᴍᴇ ᴍᴇssᴀɢᴇ ᴜᴘᴅᴀᴛᴇᴅ!");
                }
                break;
                
            case 'addbanword':
                if ($args) {
                    addBannedWord($chat_id, $args[0]);
                    sendMessage($chat_id, "✅ ʙᴀɴɴᴇᴅ ᴡᴏʀᴅ ᴀᴅᴅᴇᴅ: {$args[0]}");
                }
                break;
                
            case 'removebanword':
                if ($args) {
                    removeBannedWord($chat_id, $args[0]);
                    sendMessage($chat_id, "✅ ʙᴀɴɴᴇᴅ ᴡᴏʀᴅ ʀᴇᴍᴏᴠᴇᴅ: {$args[0]}");
                }
                break;
                
            case 'ban':
                if ($reply_to_user) {
                    kickChatMember($chat_id, $reply_to_user);
                    sendMessage($chat_id, "✅ ᴜsᴇʀ ʙᴀɴɴᴇᴅ!");
                }
                break;
                
            case 'unban':
                if ($reply_to_user) {
                    unbanChatMember($chat_id, $reply_to_user);
                    sendMessage($chat_id, "✅ ᴜsᴇʀ ᴜɴʙᴀɴɴᴇᴅ!");
                }
                break;
                
            case 'mute':
                if ($reply_to_user && $args) {
                    $until = time() + intval($args[0]) * 60;
                    restrictChatMember($chat_id, $reply_to_user, $until);
                    sendMessage($chat_id, "✅ ᴜsᴇʀ ᴍᴜᴛᴇᴅ ғᴏʀ {$args[0]} ᴍɪɴᴜᴛᴇs!");
                }
                break;
                
            case 'unmute':
                if ($reply_to_user) {
                    $until = time() - 1;
                    restrictChatMember($chat_id, $reply_to_user, $until);
                    sendMessage($chat_id, "✅ ᴜsᴇʀ ᴜɴᴍᴜᴛᴇᴅ!");
                }
                break;
                
            case 'settings':
                sendMessage($chat_id, "⚙️ ɢʀᴏᴜᴘ sᴇᴛᴛɪɴɢs:", getSettingsKeyboard($chat_id));
                break;
        }
    }
    
    // Owner commands
    if ($user_id == OWNER_ID) {
        switch ($command) {
            case 'broadcast':
                $groups = loadData('groups');
                $msg = implode(' ', $args);
                foreach ($groups as $group_id => $info) {
                    sendMessage($group_id, "📢 ʙʀᴏᴀᴅᴄᴀsᴛ:\n\n{$msg}");
                }
                sendMessage($chat_id, "✅ ʙʀᴏᴀᴅᴄᴀsᴛ sᴇɴᴛ ᴛᴏ " . count($groups) . " ɢʀᴏᴜᴘs!");
                break;
                
            case 'stats':
                $groups = loadData('groups');
                $warns = loadData('warns');
                $stats = "📊 ʙᴏᴛ sᴛᴀᴛɪsᴛɪᴄs\n\n";
                $stats .= "ᴛᴏᴛᴀʟ ɢʀᴏᴜᴘs: " . count($groups) . "\n";
                $stats .= "ᴛᴏᴛᴀʟ ᴡᴀʀɴɪɴɢs: " . count($warns) . "\n";
                sendMessage($chat_id, $stats);
                break;
        }
    }
}

// ==================== CALLBACK QUERY HANDLER ====================
function handleCallback($callback_id, $chat_id, $user_id, $data) {
    if (strpos($data, 'toggle_') === 0) {
        if (!isAdmin($chat_id, $user_id)) {
            apiRequest('answerCallbackQuery', ['callback_query_id' => $callback_id, 'text' => 'Only admins!']);
            return;
        }
        $setting = substr($data, 7);
        $settings = getSettings($chat_id);
        $newValue = !$settings[$setting];
        updateSetting($chat_id, $setting, $newValue);
        apiRequest('editMessageText', [
            'chat_id' => $chat_id,
            'message_id' => $callback_id,
            'text' => stylishText("⚙️ ɢʀᴏᴜᴘ sᴇᴛᴛɪɴɢs:"),
            'reply_markup' => getSettingsKeyboard($chat_id)
        ]);
        apiRequest('answerCallbackQuery', ['callback_query_id' => $callback_id, 'text' => "Setting updated!"]);
    }
    elseif (strpos($data, 'unmute_') === 0) {
        if (!isAdmin($chat_id, $user_id)) {
            apiRequest('answerCallbackQuery', ['callback_query_id' => $callback_id, 'text' => 'Only admins!']);
            return;
        }
        $target_user = substr($data, 7);
        $warns = loadData('warns');
        $key = $chat_id . '_' . $target_user;
        
        if (isset($warns[$key]) && $warns[$key]['muted_until'] > time()) {
            restrictChatMember($chat_id, $target_user, time() - 1);
            $warns[$key]['muted_until'] = 0;
            saveData('warns', $warns);
            apiRequest('answerCallbackQuery', ['callback_query_id' => $callback_id, 'text' => 'User unmuted!']);
            sendMessage($chat_id, "✅ ᴜsᴇʀ ᴜɴᴍᴜᴛᴇᴅ ʙʏ ᴀᴅᴍɪɴ!");
        } else {
            apiRequest('answerCallbackQuery', ['callback_query_id' => $callback_id, 'text' => 'Already unmuted!']);
        }
    }
    elseif ($data == 'help') {
        $help = "📖 ʜᴇʟᴘ ᴄᴏᴍᴍᴀɴᴅs\n\n";
        $help .= "/setwelcome <ᴛᴇxᴛ> - sᴇᴛ ᴄᴜsᴛᴏᴍ ᴡᴇʟᴄᴏᴍᴇ\n";
        $help .= "/addbanword <ᴡᴏʀᴅ> - ᴀᴅᴅ ʙᴀɴɴᴇᴅ ᴡᴏʀᴅ\n";
        $help .= "/removebanword <ᴡᴏʀᴅ> - ʀᴇᴍᴏᴠᴇ ʙᴀɴɴᴇᴅ ᴡᴏʀᴅ\n";
        $help .= "/ban (ʀᴇᴘʟʏ) - ʙᴀɴ ᴜsᴇʀ\n";
        $help .= "/unban (ʀᴇᴘʟʏ) - ᴜɴʙᴀɴ ᴜsᴇʀ\n";
        $help .= "/mute (ʀᴇᴘʟʏ) <ᴍɪɴs> - ᴍᴜᴛᴇ ᴜsᴇʀ\n";
        $help .= "/unmute (ʀᴇᴘʟʏ) - ᴜɴᴍᴜᴛᴇ ᴜsᴇʀ\n";
        $help .= "/settings - ᴛᴏɢɢʟᴇ ғᴇᴀᴛᴜʀᴇs";
        sendMessage($chat_id, $help);
        apiRequest('answerCallbackQuery', ['callback_query_id' => $callback_id]);
    }
}

// ==================== NEW GROUP HANDLER ====================
function handleNewGroup($chat_id, $chat_title, $added_by) {
    $groups = loadData('groups');
    if (!isset($groups[$chat_id])) {
        $chat_info = getChat($chat_id);
        $groups[$chat_id] = [
            'title' => $chat_title,
            'members' => isset($chat_info['result']['pinned_message']) ? 0 : 'unknown',
            'added_by' => $added_by,
            'added_at' => time()
        ];
        saveData('groups', $groups);
        
        // Notify owner
        $notification = "🚀 ʙᴏᴛ ᴀᴅᴅᴇᴅ ᴛᴏ ɴᴇᴡ ɢʀᴏᴜᴘ!\n\n";
        $notification .= "ɢʀᴏᴜᴘ ɪᴅ: {$chat_id}\n";
        $notification .= "ɢʀᴏᴜᴘ ɴᴀᴍᴇ: {$chat_title}\n";
        $notification .= "ᴀᴅᴅᴇᴅ ʙʏ: @{$added_by}\n";
        $notification .= "ᴛɪᴍᴇ: " . date('Y-m-d H:i:s');
        sendMessage(OWNER_ID, $notification);
    }
}

// ==================== NEW MEMBER HANDLER ====================
function handleNewMember($chat_id, $new_user_id, $new_user_name) {
    $welcome = getWelcomeMessage($chat_id);
    $welcome = str_replace('{group}', $chat_id, $welcome);
    $welcome = str_replace('{name}', $new_user_name, $welcome);
    sendMessage($chat_id, $welcome);
}

// ==================== MAIN WEBHOOK HANDLER ====================
$update = json_decode(file_get_contents('php://input'), true);

if (!$update) exit;

if (isset($update['message'])) {
    $message = $update['message'];
    $chat_id = $message['chat']['id'];
    $user_id = $message['from']['id'];
    $message_id = $message['message_id'];
    $text = $message['text'] ?? '';
    $is_forwarded = isset($message['forward_date']);
    
    // Auto reply
    if ($text && $chat_id < 0) {
        checkAutoReply($chat_id, $text);
    }
    
    // Commands
    if (isset($message['entities']) && $text && $text[0] == '/') {
        $command_parts = explode(' ', $text);
        $command = ltrim($command_parts[0], '/');
        $args = array_slice($command_parts, 1);
        $reply_to_user = isset($message['reply_to_message']['from']['id']) ? $message['reply_to_message']['from']['id'] : null;
        handleCommand($chat_id, $user_id, $command, $args, $message_id, $reply_to_user);
    }
    
    // Filter messages in groups
    if ($chat_id < 0 && $text) {
        processMessage($chat_id, $message_id, $user_id, $text, $is_forwarded);
    }
    
    // New member joined
    if (isset($message['new_chat_members'])) {
        foreach ($message['new_chat_members'] as $member) {
            if ($member['id'] == BOT_TOKEN) continue; // Skip bot itself
            handleNewMember($chat_id, $member['id'], $member['username'] ?? $member['first_name']);
        }
    }
    
    // Bot added to group
    if (isset($message['new_chat_members'])) {
        foreach ($message['new_chat_members'] as $member) {
            if ($member['id'] == BOT_TOKEN) {
                handleNewGroup($chat_id, $message['chat']['title'], $message['from']['username']);
            }
        }
    }
}

if (isset($update['callback_query'])) {
    $callback = $update['callback_query'];
    $callback_id = $callback['id'];
    $chat_id = $callback['message']['chat']['id'];
    $user_id = $callback['from']['id'];
    $data = $callback['data'];
    handleCallback($callback_id, $chat_id, $user_id, $data);
}

// Set webhook (run once)
if (isset($_GET['setwebhook'])) {
    $url = "https://api.telegram.org/bot" . BOT_TOKEN . "/setWebhook?url=" . WEBHOOK_URL;
    echo file_get_contents($url);
}
?>