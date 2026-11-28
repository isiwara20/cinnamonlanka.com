<?php
$currentPage = 'chats';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../dal/ChatDAL.php';

if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$chatDAL = new ChatDAL();
$db = new Database();
$conn = $db->getConnection();

$adminName = $_SESSION['user_name'] ?? 'Admin';
$selectedChat = isset($_GET['id']) ? (int)$_GET['id'] : null;
$filter = $_GET['filter'] ?? 'all';
$search = trim($_GET['search'] ?? '');

// Fetch chat counts for KPI strip
$chatStats = [
    'total_count' => 0,
    'pending_count' => 0,
    'active_count' => 0,
    'closed_count' => 0,
];

try {
    $statStmt = $conn->query("SELECT 
        COUNT(*) as total_count,
        COUNT(CASE WHEN status = 'human_requested' THEN 1 END) as pending_count,
        COUNT(CASE WHEN status = 'human_active' THEN 1 END) as active_count,
        COUNT(CASE WHEN status = 'closed' THEN 1 END) as closed_count
    FROM chat_conversations");
    if ($row = $statStmt->fetch(PDO::FETCH_ASSOC)) {
        $chatStats = array_merge($chatStats, $row);
    }
} catch (Exception $e) {}

// Build conversation query based on filter & search
$whereConditions = [];
$params = [];

if ($filter === 'human_requested') {
    $whereConditions[] = "c.status = 'human_requested'";
} elseif ($filter === 'human_active') {
    $whereConditions[] = "c.status = 'human_active'";
} elseif ($filter === 'closed') {
    $whereConditions[] = "c.status = 'closed'";
} elseif ($filter === 'active') {
    $whereConditions[] = "c.status IN ('human_requested', 'human_active')";
}

if ($search !== '') {
    $whereConditions[] = "(u.name LIKE :search OR u.email LIKE :search OR c.guest_name LIKE :search OR c.guest_email LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

$whereSql = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

$chatsQuery = "SELECT c.*, 
    COALESCE(u.name, c.guest_name, 'Guest Buyer') as display_name,
    COALESCE(u.email, c.guest_email, '') as display_email,
    u.phone as user_phone,
    (SELECT message FROM chat_messages WHERE conversation_id = c.id ORDER BY id DESC LIMIT 1) as last_message,
    (SELECT created_at FROM chat_messages WHERE conversation_id = c.id ORDER BY id DESC LIMIT 1) as last_message_time,
    (SELECT COUNT(*) FROM chat_messages WHERE conversation_id = c.id AND sender = 'user' AND is_read = 0) as unread_count
    FROM chat_conversations c 
    LEFT JOIN users u ON c.user_id = u.id 
    $whereSql
    ORDER BY c.updated_at DESC LIMIT 100";

$stmt = $conn->prepare($chatsQuery);
$stmt->execute($params);
$chats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Auto-select first chat if none explicitly selected and not empty
if (!$selectedChat && !empty($chats)) {
    $selectedChat = (int)$chats[0]['id'];
}

$selectedConversation = null;
$selectedMessages = [];
$chatUserName = 'Guest Buyer';
$chatUserEmail = '';
$chatUserPhone = '';
$chatUserIsRegistered = false;

if ($selectedChat) {
    $selectedConversation = $chatDAL->getConversation($selectedChat);
    if ($selectedConversation) {
        $selectedMessages = $chatDAL->getMessages($selectedChat);
        $chatDAL->markAsRead($selectedChat, 'user');

        if (!empty($selectedConversation['user_id'])) {
            $uStmt = $conn->prepare("SELECT name, email, phone FROM users WHERE id = :id");
            $uStmt->execute([':id' => $selectedConversation['user_id']]);
            $chatUser = $uStmt->fetch();
            if ($chatUser) {
                $chatUserName = $chatUser['name'] ?: 'Registered Buyer';
                $chatUserEmail = $chatUser['email'] ?: '';
                $chatUserPhone = $chatUser['phone'] ?? '';
                $chatUserIsRegistered = true;
            }
        } else {
            $chatUserName = $selectedConversation['guest_name'] ?: 'Guest Buyer';
            $chatUserEmail = $selectedConversation['guest_email'] ?: '';
            $chatUserPhone = '';
            $chatUserIsRegistered = false;
        }
    }
}

// Time formatting helper
function formatChatTime($timestamp) {
    if (!$timestamp) return '';
    $time = strtotime($timestamp);
    $diff = time() - $time;
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return date('g:i A', $time);
    if ($diff < 172800) return 'Yesterday';
    return date('M j', $time);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Favicon -->
    <link rel="icon" type="image/png" sizes="64x64" href="<?php echo BASE_URL; ?>assets/images/favicon.png">
    <link rel="shortcut icon" href="<?php echo BASE_URL; ?>assets/images/favicon.png" type="image/png">
    <link rel="apple-touch-icon" href="<?php echo BASE_URL; ?>assets/images/favicon.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat Support - Admin Dashboard | <?php echo ADMIN_BRAND; ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* ===== CHAT SUPPORT DASHBOARD SPECIFIC STYLES ===== */
        .chat-kpi-strip {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 22px;
        }
        .chat-kpi-card {
            background: #ffffff;
            border: 1px solid #e8ecf1;
            border-radius: 14px;
            padding: 16px 18px;
            display: flex;
            align-items: center;
            gap: 14px;
            text-decoration: none;
            color: inherit;
            transition: all 0.25s ease;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
        }
        .chat-kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.07);
            border-color: #cbd5e1;
        }
        .chat-kpi-card.active {
            border-color: var(--admin-btn-color, #B37812);
            background: #fdfaf6;
            box-shadow: 0 4px 14px rgba(179, 120, 18, 0.12);
        }
        .kpi-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }
        .kpi-icon.total { background: #f1f5f9; color: #475569; }
        .kpi-icon.pending { background: #fef2f2; color: #dc2626; }
        .kpi-icon.active { background: #ecfdf5; color: #059669; }
        .kpi-icon.closed { background: #f8fafc; color: #64748b; }
        .kpi-info { display: flex; flex-direction: column; min-width: 0; }
        .kpi-value { font-size: 20px; font-weight: 700; color: #0f172a; line-height: 1.2; }
        .kpi-label { font-size: 11px; font-weight: 600; color: #64748b; margin-top: 2px; text-transform: uppercase; letter-spacing: 0.5px; }

        /* Unified Chat Card */
        .chat-dashboard-card {
            background: #ffffff;
            border: 1px solid #e8ecf1;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
            display: grid;
            grid-template-columns: 320px 1fr;
            height: calc(100vh - 245px);
            min-height: 560px;
            max-height: 820px;
            overflow: hidden;
            position: relative;
            margin-bottom: 24px;
        }

        /* Left Panel - Conversation List */
        .chat-panel-sidebar {
            background: #ffffff;
            border-right: 1px solid #e8ecf1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            height: 100%;
        }
        .chat-sidebar-header {
            padding: 16px 18px 12px;
            border-bottom: 1px solid #f1f5f9;
            flex-shrink: 0;
            background: #fafbfc;
        }
        .chat-search-wrap {
            position: relative;
            margin-bottom: 12px;
        }
        .chat-search-wrap i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 13px;
        }
        .chat-search-input {
            width: 100%;
            padding: 9px 12px 9px 34px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            font-size: 12.5px;
            font-family: 'Poppins', sans-serif;
            background: #ffffff;
            color: #0f172a;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .chat-search-input:focus {
            border-color: var(--admin-btn-color, #B37812);
            box-shadow: 0 0 0 3px rgba(179, 120, 18, 0.1);
        }
        .chat-filter-pills {
            display: flex;
            gap: 6px;
            overflow-x: auto;
            padding-bottom: 2px;
        }
        .chat-filter-pills::-webkit-scrollbar { display: none; }
        .chat-filter-pill {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-decoration: none;
            color: #64748b;
            background: #eef2f6;
            white-space: nowrap;
            transition: all 0.2s;
        }
        .chat-filter-pill:hover { background: #e2e8f0; color: #0f172a; }
        .chat-filter-pill.active {
            background: var(--admin-btn-color, #B37812);
            color: #ffffff;
        }

        .chat-panel-list {
            flex: 1;
            overflow-y: auto;
            padding: 8px;
            min-height: 0;
        }
        .chat-panel-list::-webkit-scrollbar { width: 5px; }
        .chat-panel-list::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }

        .chat-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            border-radius: 12px;
            text-decoration: none;
            color: #334155;
            transition: all 0.15s ease;
            margin-bottom: 4px;
            position: relative;
        }
        .chat-item:hover {
            background: #f8fafc;
        }
        .chat-item.active {
            background: #fdfaf6;
            border-left: 3px solid var(--admin-btn-color, #B37812);
        }
        .chat-item-avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: linear-gradient(135deg, #e2e8f0, #f1f5f9);
            color: var(--admin-btn-color, #B37812);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            font-weight: 700;
            flex-shrink: 0;
            position: relative;
        }
        .chat-item.active .chat-item-avatar {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
        }
        .chat-item-info {
            flex: 1;
            min-width: 0;
        }
        .chat-item-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 3px;
        }
        .chat-item-name {
            font-size: 13px;
            font-weight: 600;
            color: #0f172a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .chat-item-time {
            font-size: 11px;
            color: #94a3b8;
            flex-shrink: 0;
        }
        .chat-item-msg {
            font-size: 12px;
            color: #64748b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.4;
        }
        .chat-item-bottom {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 4px;
        }
        .chat-status-tag {
            font-size: 9.5px;
            padding: 2px 7px;
            border-radius: 6px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .chat-status-tag.human_requested {
            background: #fee2e2;
            color: #b91c1c;
        }
        .chat-status-tag.human_active {
            background: #dcfce7;
            color: #15803d;
        }
        .chat-status-tag.closed {
            background: #f1f5f9;
            color: #64748b;
        }
        .chat-status-tag.bot {
            background: #e0f2fe;
            color: #0369a1;
        }
        .chat-item-badge {
            min-width: 18px;
            height: 18px;
            padding: 0 5px;
            background: #ef4444;
            color: #ffffff;
            border-radius: 10px;
            font-size: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            box-shadow: 0 2px 5px rgba(239, 68, 68, 0.4);
        }

        /* Right Panel - Active Chat Area */
        .chat-panel-main {
            display: flex;
            flex-direction: column;
            overflow: hidden;
            background: #fafbfc;
            height: 100%;
        }
        .chat-main-top {
            padding: 14px 24px;
            background: #ffffff;
            border-bottom: 1px solid #e8ecf1;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
            z-index: 5;
        }
        .chat-main-user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .btn-chat-back {
            display: none;
            background: none;
            border: none;
            font-size: 16px;
            color: #475569;
            cursor: pointer;
            padding: 6px 10px 6px 0;
        }
        .chat-main-avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--admin-btn-color, #B37812), #8c5c0a);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            font-weight: 700;
            position: relative;
        }
        .chat-online-indicator {
            position: absolute;
            bottom: 0;
            right: 0;
            width: 11px;
            height: 11px;
            background: #10b981;
            border: 2px solid #ffffff;
            border-radius: 50%;
        }
        .chat-main-details h4 {
            font-size: 14.5px;
            font-weight: 700;
            color: #0f172a;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .chat-buyer-badge {
            font-size: 10px;
            font-weight: 600;
            padding: 2px 7px;
            border-radius: 4px;
            text-transform: uppercase;
        }
        .chat-buyer-badge.registered {
            background: #e0f2fe;
            color: #0369a1;
        }
        .chat-buyer-badge.guest {
            background: #f1f5f9;
            color: #475569;
        }
        .chat-main-meta {
            font-size: 11.5px;
            color: #64748b;
            margin: 2px 0 0;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .chat-main-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .btn-sound-toggle {
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            color: #475569;
            width: 36px;
            height: 36px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-sound-toggle:hover {
            background: #e2e8f0;
            color: #0f172a;
        }
        .btn-end-chat-admin {
            padding: 8px 14px;
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .btn-end-chat-admin:hover {
            background: #dc2626;
            color: #ffffff;
            border-color: #dc2626;
        }

        /* Message Stream */
        .chat-main-body {
            flex: 1;
            overflow-y: auto;
            padding: 24px;
            display: flex;
            flex-direction: column;
            gap: 16px;
            background: #f8fafc;
        }
        .chat-main-body::-webkit-scrollbar { width: 6px; }
        .chat-main-body::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 6px; }

        .msg-row {
            display: flex;
            gap: 10px;
            max-width: 80%;
            animation: fadeInMsg 0.2s ease-out;
        }
        @keyframes fadeInMsg {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .msg-row.from-user {
            align-self: flex-start;
        }
        .msg-row.from-admin {
            align-self: flex-end;
            flex-direction: row-reverse;
            max-width: 72%;
        }
        .msg-row.from-bot {
            align-self: flex-start;
            max-width: 85%;
            opacity: 0.85;
        }
        .msg-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
        }
        .msg-row.from-user .msg-avatar {
            background: #e2e8f0;
            color: #334155;
        }
        .msg-row.from-admin .msg-avatar {
            background: linear-gradient(135deg, var(--admin-btn-color, #B37812), #8c5c0a);
            color: #ffffff;
        }
        .msg-row.from-bot .msg-avatar {
            background: #e0f2fe;
            color: #0284c7;
        }
        .msg-content-wrap {
            display: flex;
            flex-direction: column;
        }
        .msg-sender-name {
            font-size: 10.5px;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 4px;
            letter-spacing: 0.3px;
        }
        .msg-row.from-admin .msg-sender-name {
            text-align: right;
            color: var(--admin-btn-color, #B37812);
        }
        .msg-bubble {
            padding: 12px 16px;
            border-radius: 14px;
            font-size: 13px;
            line-height: 1.55;
            word-wrap: break-word;
            box-shadow: 0 1px 3px rgba(0,0,0,0.03);
        }
        .msg-row.from-user .msg-bubble {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            color: #1e293b;
            border-top-left-radius: 4px;
        }
        .msg-row.from-admin .msg-bubble {
            background: linear-gradient(135deg, var(--admin-btn-color, #B37812), #96600A);
            color: #ffffff;
            border-top-right-radius: 4px;
        }
        .msg-row.from-bot .msg-bubble {
            background: #ffffff;
            border: 1px dashed #cbd5e1;
            color: #475569;
            border-top-left-radius: 4px;
            font-style: italic;
        }
        .msg-time {
            font-size: 10px;
            color: #94a3b8;
            margin-top: 4px;
        }
        .msg-row.from-admin .msg-time {
            text-align: right;
        }

        /* Footer & Quick Responses */
        .chat-main-footer {
            padding: 14px 20px 16px;
            background: #ffffff;
            border-top: 1px solid #e8ecf1;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .chat-canned-replies {
            display: flex;
            gap: 6px;
            overflow-x: auto;
            padding-bottom: 2px;
        }
        .chat-canned-replies::-webkit-scrollbar { display: none; }
        .canned-pill {
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            color: #475569;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 500;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.15s;
        }
        .canned-pill:hover {
            background: #e2e8f0;
            color: #0f172a;
            border-color: #cbd5e1;
        }
        .chat-input-bar {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .chat-input-bar input {
            flex: 1;
            padding: 12px 16px;
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            font-family: 'Poppins', sans-serif;
            font-size: 13px;
            color: #0f172a;
            outline: none;
            background: #fafbfc;
            transition: all 0.2s;
        }
        .chat-input-bar input:focus {
            background: #ffffff;
            border-color: var(--admin-btn-color, #B37812);
            box-shadow: 0 0 0 3px rgba(179, 120, 18, 0.12);
        }
        .btn-chat-send {
            padding: 12px 22px;
            background: linear-gradient(135deg, var(--admin-btn-color, #B37812), #96600A);
            color: #ffffff;
            border: none;
            border-radius: 12px;
            font-family: 'Poppins', sans-serif;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
            box-shadow: 0 3px 10px rgba(179, 120, 18, 0.25);
            flex-shrink: 0;
        }
        .btn-chat-send:hover {
            transform: translateY(-1px);
            box-shadow: 0 5px 15px rgba(179, 120, 18, 0.35);
        }
        .btn-chat-send:active {
            transform: translateY(1px);
        }

        /* Empty States */
        .chat-empty-state {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px;
            text-align: center;
            color: #64748b;
        }
        .chat-empty-icon-wrap {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            background: #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            color: #94a3b8;
            margin-bottom: 16px;
        }
        .chat-empty-state h4 {
            font-size: 16px;
            font-weight: 700;
            color: #0f172a;
            margin: 0 0 6px;
        }
        .chat-empty-state p {
            font-size: 13px;
            color: #64748b;
            max-width: 320px;
            margin: 0;
            line-height: 1.5;
        }

        /* Live status badge in page header */
        .live-pulse-badge {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .pulse-dot {
            width: 8px;
            height: 8px;
            background: #10b981;
            border-radius: 50%;
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            animation: pulseGreen 2s infinite;
        }
        @keyframes pulseGreen {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }
        .btn-refresh {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            color: #475569;
            padding: 8px 14px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
        }
        .btn-refresh:hover {
            background: #f8fafc;
            color: #0f172a;
            border-color: #cbd5e1;
        }

        /* ===== DARK THEME COMPATIBILITY ===== */
        body.dark-theme .chat-kpi-card {
            background: #1e2438;
            border-color: #2b324b;
            color: #e2e8f0;
        }
        body.dark-theme .chat-kpi-card:hover {
            border-color: #3b4566;
            background: #242b42;
        }
        body.dark-theme .chat-kpi-card.active {
            background: #282420;
            border-color: var(--admin-btn-color, #B37812);
        }
        body.dark-theme .kpi-value { color: #f8fafc; }
        body.dark-theme .kpi-label { color: #94a3b8; }
        body.dark-theme .kpi-icon.total { background: #2a314b; color: #cbd5e1; }
        body.dark-theme .kpi-icon.pending { background: #3f2226; color: #f87171; }
        body.dark-theme .kpi-icon.active { background: #1c362b; color: #34d399; }
        body.dark-theme .kpi-icon.closed { background: #242a3e; color: #94a3b8; }

        body.dark-theme .chat-dashboard-card {
            background: #181c2d;
            border-color: #282e46;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.35);
        }
        body.dark-theme .chat-panel-sidebar {
            background: #181c2d;
            border-color: #282e46;
        }
        body.dark-theme .chat-sidebar-header {
            background: #151827;
            border-color: #282e46;
        }
        body.dark-theme .chat-search-input {
            background: #1f253a;
            border-color: #313854;
            color: #f8fafc;
        }
        body.dark-theme .chat-search-input:focus {
            border-color: var(--admin-btn-color, #B37812);
        }
        body.dark-theme .chat-filter-pill {
            background: #23293f;
            color: #94a3b8;
        }
        body.dark-theme .chat-filter-pill:hover {
            background: #2b334d;
            color: #f8fafc;
        }
        body.dark-theme .chat-filter-pill.active {
            background: var(--admin-btn-color, #B37812);
            color: #ffffff;
        }
        body.dark-theme .chat-item {
            color: #cbd5e1;
        }
        body.dark-theme .chat-item:hover {
            background: #21273d;
        }
        body.dark-theme .chat-item.active {
            background: #252b42;
            border-left-color: var(--admin-btn-color, #B37812);
        }
        body.dark-theme .chat-item-avatar {
            background: #242b42;
            color: #fbbf24;
        }
        body.dark-theme .chat-item.active .chat-item-avatar {
            background: #3a2e1d;
        }
        body.dark-theme .chat-item-name { color: #f8fafc; }
        body.dark-theme .chat-item-msg { color: #94a3b8; }
        body.dark-theme .chat-item-time { color: #64748b; }
        body.dark-theme .chat-status-tag.closed { background: #23293f; color: #94a3b8; }
        body.dark-theme .chat-status-tag.human_requested { background: #451a1a; color: #fca5a5; }
        body.dark-theme .chat-status-tag.human_active { background: #143525; color: #86efac; }

        body.dark-theme .chat-panel-main {
            background: #121522;
        }
        body.dark-theme .chat-main-top {
            background: #181c2d;
            border-color: #282e46;
        }
        body.dark-theme .chat-main-details h4 { color: #f8fafc; }
        body.dark-theme .chat-main-meta { color: #94a3b8; }
        body.dark-theme .chat-buyer-badge.registered { background: #1e3a5f; color: #93c5fd; }
        body.dark-theme .chat-buyer-badge.guest { background: #272d45; color: #cbd5e1; }
        body.dark-theme .btn-sound-toggle { background: #22283e; border-color: #313854; color: #cbd5e1; }
        body.dark-theme .btn-sound-toggle:hover { background: #2d3552; color: #ffffff; }

        body.dark-theme .chat-main-body {
            background: #121522;
        }
        body.dark-theme .msg-row.from-user .msg-bubble {
            background: #1f253a;
            border-color: #2c3450;
            color: #f1f5f9;
        }
        body.dark-theme .msg-row.from-bot .msg-bubble {
            background: #1a1e30;
            border-color: #2b334d;
            color: #94a3b8;
        }
        body.dark-theme .msg-row.from-user .msg-avatar {
            background: #2b334d;
            color: #e2e8f0;
        }
        body.dark-theme .msg-sender-name { color: #94a3b8; }
        body.dark-theme .chat-main-footer {
            background: #181c2d;
            border-color: #282e46;
        }
        body.dark-theme .canned-pill {
            background: #20263c;
            border-color: #2f3755;
            color: #cbd5e1;
        }
        body.dark-theme .canned-pill:hover {
            background: #2a324e;
            color: #f8fafc;
        }
        body.dark-theme .chat-input-bar input {
            background: #1f253a;
            border-color: #313854;
            color: #f8fafc;
        }
        body.dark-theme .chat-input-bar input:focus {
            background: #252b42;
            border-color: var(--admin-btn-color, #B37812);
        }
        body.dark-theme .chat-empty-icon-wrap { background: #22283e; color: #64748b; }
        body.dark-theme .chat-empty-state h4 { color: #f8fafc; }
        body.dark-theme .chat-empty-state p { color: #94a3b8; }
        body.dark-theme .btn-refresh { background: #1e2438; border-color: #2d3550; color: #cbd5e1; }
        body.dark-theme .btn-refresh:hover { background: #262e47; color: #ffffff; }

        /* Responsive */
        @media (max-width: 992px) {
            .chat-kpi-strip {
                grid-template-columns: repeat(2, 1fr);
            }
            .chat-dashboard-card {
                grid-template-columns: 1fr;
                height: calc(100vh - 200px);
            }
            .chat-panel-sidebar {
                display: <?php echo $selectedChat ? 'none' : 'flex'; ?>;
            }
            .chat-panel-main {
                display: <?php echo $selectedChat ? 'flex' : 'none'; ?>;
            }
            .btn-chat-back {
                display: inline-block;
            }
        }
        @media (max-width: 600px) {
            .chat-kpi-strip {
                grid-template-columns: 1fr;
            }
            .chat-main-top {
                padding: 12px 14px;
            }
            .chat-main-body {
                padding: 16px 12px;
            }
            .chat-main-footer {
                padding: 12px 14px;
            }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php include __DIR__ . '/partials/sidebar.php'; ?>

        <main class="main-content">
            <?php include __DIR__ . '/partials/topbar.php'; ?>

            <div class="dashboard-content">
                <!-- Page Header -->
                <div class="page-header">
                    <div>
                        <h1 class="page-title"><i class="fas fa-headset" style="color:var(--admin-btn-color, #B37812); margin-right:8px;"></i> Live Chat Support</h1>
                        <p class="page-subtitle">Real-time buyer inquiries, live agent escalations, and automated support logs</p>
                    </div>
                    <div style="display:flex; align-items:center; gap:10px;">
                        <span class="live-pulse-badge"><span class="pulse-dot"></span> Live Support Active</span>
                        <button type="button" class="btn-refresh" onclick="location.reload();" title="Refresh chats">
                            <i class="fas fa-sync-alt"></i> Refresh
                        </button>
                    </div>
                </div>

                <!-- KPI Filter Strip -->
                <div class="chat-kpi-strip">
                    <a href="?filter=all<?php echo $search ? '&search=' . urlencode($search) : ''; ?>" class="chat-kpi-card <?php echo $filter === 'all' ? 'active' : ''; ?>">
                        <div class="kpi-icon total"><i class="fas fa-comments"></i></div>
                        <div class="kpi-info">
                            <span class="kpi-value"><?php echo (int)$chatStats['total_count']; ?></span>
                            <span class="kpi-label">All Inquiries</span>
                        </div>
                    </a>
                    <a href="?filter=human_requested<?php echo $search ? '&search=' . urlencode($search) : ''; ?>" class="chat-kpi-card <?php echo $filter === 'human_requested' ? 'active' : ''; ?>">
                        <div class="kpi-icon pending"><i class="fas fa-bell"></i></div>
                        <div class="kpi-info">
                            <span class="kpi-value"><?php echo (int)$chatStats['pending_count']; ?></span>
                            <span class="kpi-label">Needs Response</span>
                        </div>
                    </a>
                    <a href="?filter=human_active<?php echo $search ? '&search=' . urlencode($search) : ''; ?>" class="chat-kpi-card <?php echo $filter === 'human_active' ? 'active' : ''; ?>">
                        <div class="kpi-icon active"><i class="fas fa-user-check"></i></div>
                        <div class="kpi-info">
                            <span class="kpi-value"><?php echo (int)$chatStats['active_count']; ?></span>
                            <span class="kpi-label">Live Active</span>
                        </div>
                    </a>
                    <a href="?filter=closed<?php echo $search ? '&search=' . urlencode($search) : ''; ?>" class="chat-kpi-card <?php echo $filter === 'closed' ? 'active' : ''; ?>">
                        <div class="kpi-icon closed"><i class="fas fa-archive"></i></div>
                        <div class="kpi-info">
                            <span class="kpi-value"><?php echo (int)$chatStats['closed_count']; ?></span>
                            <span class="kpi-label">Resolved / Closed</span>
                        </div>
                    </a>
                </div>

                <!-- Unified Chat App Card -->
                <div class="chat-dashboard-card">
                    <!-- Left Sidebar - Conversation List -->
                    <div class="chat-panel-sidebar" id="chatListSidebar">
                        <div class="chat-sidebar-header">
                            <form method="GET" action="<?php echo BASE_URL; ?>admin/chats.php" class="chat-search-wrap">
                                <i class="fas fa-search"></i>
                                <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
                                <input type="text" name="search" class="chat-search-input" placeholder="Search customer or email..." value="<?php echo htmlspecialchars($search); ?>">
                            </form>
                            <div class="chat-filter-pills">
                                <a href="?filter=all<?php echo $search ? '&search=' . urlencode($search) : ''; ?>" class="chat-filter-pill <?php echo $filter === 'all' ? 'active' : ''; ?>">All</a>
                                <a href="?filter=human_requested<?php echo $search ? '&search=' . urlencode($search) : ''; ?>" class="chat-filter-pill <?php echo $filter === 'human_requested' ? 'active' : ''; ?>">Needs Response</a>
                                <a href="?filter=human_active<?php echo $search ? '&search=' . urlencode($search) : ''; ?>" class="chat-filter-pill <?php echo $filter === 'human_active' ? 'active' : ''; ?>">Active</a>
                                <a href="?filter=closed<?php echo $search ? '&search=' . urlencode($search) : ''; ?>" class="chat-filter-pill <?php echo $filter === 'closed' ? 'active' : ''; ?>">Closed</a>
                            </div>
                        </div>

                        <div class="chat-panel-list" id="chatListContainer">
                            <?php if (empty($chats)): ?>
                            <div class="chat-empty-state" style="padding:40px 16px;">
                                <div class="chat-empty-icon-wrap" style="width:54px; height:54px; font-size:22px;">
                                    <i class="fas fa-inbox"></i>
                                </div>
                                <h4 style="font-size:14px;">No chats found</h4>
                                <p style="font-size:12px;">No support requests match your current filter.</p>
                            </div>
                            <?php else: ?>
                            <?php foreach ($chats as $chat): 
                                $isActive = ($selectedChat === (int)$chat['id']);
                                $initial = strtoupper(substr($chat['display_name'], 0, 1));
                            ?>
                            <a href="<?php echo BASE_URL; ?>admin/chats.php?id=<?php echo $chat['id']; ?><?php echo $filter !== 'all' ? '&filter=' . urlencode($filter) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
                               class="chat-item <?php echo $isActive ? 'active' : ''; ?>" 
                               data-chat-id="<?php echo $chat['id']; ?>">
                                <div class="chat-item-avatar">
                                    <?php echo htmlspecialchars($initial); ?>
                                </div>
                                <div class="chat-item-info">
                                    <div class="chat-item-top">
                                        <span class="chat-item-name"><?php echo htmlspecialchars($chat['display_name']); ?></span>
                                        <span class="chat-item-time"><?php echo formatChatTime($chat['last_message_time'] ?? $chat['updated_at']); ?></span>
                                    </div>
                                    <div class="chat-item-msg">
                                        <?php echo htmlspecialchars($chat['last_message'] ?: 'Started conversation'); ?>
                                    </div>
                                    <div class="chat-item-bottom">
                                        <span class="chat-status-tag <?php echo htmlspecialchars($chat['status']); ?>">
                                            <?php 
                                            if ($chat['status'] === 'human_requested') echo '<i class="fas fa-exclamation-circle"></i> Needs Reply';
                                            elseif ($chat['status'] === 'human_active') echo '<i class="fas fa-check"></i> Active';
                                            elseif ($chat['status'] === 'closed') echo '<i class="fas fa-archive"></i> Closed';
                                            else echo '<i class="fas fa-robot"></i> Bot';
                                            ?>
                                        </span>
                                        <?php if (!empty($chat['unread_count']) && (int)$chat['unread_count'] > 0): ?>
                                        <span class="chat-item-badge"><?php echo (int)$chat['unread_count']; ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </a>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Right Main Panel - Active Chat Area -->
                    <div class="chat-panel-main" id="chatMainArea">
                        <?php if ($selectedConversation): ?>
                        <!-- Chat Top Bar -->
                        <div class="chat-main-top">
                            <div class="chat-main-user-info">
                                <button type="button" class="btn-chat-back" onclick="showChatListMobile()" title="Back to list">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <div class="chat-main-avatar">
                                    <?php echo strtoupper(substr($chatUserName, 0, 1)); ?>
                                    <span class="chat-online-indicator"></span>
                                </div>
                                <div class="chat-main-details">
                                    <h4>
                                        <?php echo htmlspecialchars($chatUserName); ?>
                                        <span class="chat-buyer-badge <?php echo $chatUserIsRegistered ? 'registered' : 'guest'; ?>">
                                            <?php echo $chatUserIsRegistered ? '<i class="fas fa-user-check"></i> Registered' : '<i class="fas fa-user"></i> Guest'; ?>
                                        </span>
                                    </h4>
                                    <div class="chat-main-meta">
                                        <?php if (!empty($chatUserEmail)): ?>
                                        <span><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($chatUserEmail); ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($chatUserPhone)): ?>
                                        <span><i class="fas fa-phone"></i> <?php echo htmlspecialchars($chatUserPhone); ?></span>
                                        <?php endif; ?>
                                        <span class="chat-status-tag <?php echo htmlspecialchars($selectedConversation['status']); ?>">
                                            <?php 
                                            if ($selectedConversation['status'] === 'human_requested') echo 'Needs Response';
                                            elseif ($selectedConversation['status'] === 'human_active') echo 'Live Active';
                                            elseif ($selectedConversation['status'] === 'closed') echo 'Closed';
                                            else echo 'Bot Session';
                                            ?>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="chat-main-actions">
                                <button type="button" class="btn-sound-toggle" id="soundToggleBtn" onclick="toggleSoundNotification()" title="Toggle notification sound">
                                    <i class="fas fa-volume-up" id="soundToggleIcon"></i>
                                </button>
                                <?php if ($selectedConversation['status'] !== 'closed'): ?>
                                <form method="POST" action="<?php echo BASE_URL; ?>controllers/ChatController.php" style="margin:0;">
                                    <input type="hidden" name="action" value="close_chat">
                                    <input type="hidden" name="conversation_id" value="<?php echo $selectedChat; ?>">
                                    <button type="submit" class="btn-end-chat-admin" onclick="return confirm('Close and resolve this chat session?')">
                                        <i class="fas fa-check-circle"></i> End Chat
                                    </button>
                                </form>
                                <?php else: ?>
                                <span class="chat-status-tag closed"><i class="fas fa-archive"></i> Conversation Closed</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Chat Message Body -->
                        <div class="chat-main-body" id="adminChatMessages">
                            <?php if (empty($selectedMessages)): ?>
                            <div class="chat-empty-state">
                                <div class="chat-empty-icon-wrap"><i class="fas fa-comment-dots"></i></div>
                                <h4>No messages yet</h4>
                                <p>Customer started this session. Send a greeting to begin!</p>
                            </div>
                            <?php else: ?>
                            <?php foreach ($selectedMessages as $msg): ?>
                            <div class="msg-row from-<?php echo htmlspecialchars($msg['sender']); ?>">
                                <div class="msg-avatar">
                                    <?php if ($msg['sender'] === 'user'): ?>
                                    <i class="fas fa-user"></i>
                                    <?php elseif ($msg['sender'] === 'admin'): ?>
                                    <i class="fas fa-headset"></i>
                                    <?php else: ?>
                                    <i class="fas fa-robot"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="msg-content-wrap">
                                    <div class="msg-sender-name">
                                        <?php 
                                        if ($msg['sender'] === 'admin') echo 'You (Admin)';
                                        elseif ($msg['sender'] === 'user') echo htmlspecialchars($chatUserName);
                                        else echo 'Cinnamon Bot';
                                        ?>
                                    </div>
                                    <div class="msg-bubble">
                                        <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                                    </div>
                                    <div class="msg-time">
                                        <?php echo date('M j, g:i A', strtotime($msg['created_at'])); ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <!-- Chat Input Footer -->
                        <div class="chat-main-footer">
                            <div class="chat-canned-replies">
                                <span class="canned-pill" onclick="insertCanned('Hello! Welcome to Cinnamon Lanka support. How may I assist you today?')">👋 Greeting</span>
                                <span class="canned-pill" onclick="insertCanned('Let me look up your order details right now.')">📦 Check Order</span>
                                <span class="canned-pill" onclick="insertCanned('We provide lab-tested True Ceylon Cinnamon with worldwide delivery to over 150 countries.')">🌿 Ceylon Info</span>
                                <span class="canned-pill" onclick="insertCanned('Thank you for contacting Cinnamon Lanka! Please feel free to reach out anytime.')">🙏 Thank You</span>
                            </div>
                            <div class="chat-input-bar">
                                <input type="text" id="adminReplyInput" placeholder="Type your reply here... (Press Enter to send)" onkeypress="if(event.key==='Enter')sendAdminReply()">
                                <button type="button" class="btn-chat-send" id="sendReplyBtn" onclick="sendAdminReply()">
                                    <i class="fas fa-paper-plane"></i> Send
                                </button>
                            </div>
                        </div>

                        <?php else: ?>
                        <!-- Empty Selection State -->
                        <div class="chat-empty-state">
                            <div class="chat-empty-icon-wrap">
                                <i class="fas fa-headset"></i>
                            </div>
                            <h4>Select a Support Conversation</h4>
                            <p>Choose an inquiry from the left panel to review message history and reply directly to the customer in real time.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php include __DIR__ . '/partials/admin-footer.php'; ?>
            </div>
        </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script>
    var selectedChatId = <?php echo $selectedChat ? (int)$selectedChat : 'null'; ?>;
    var soundEnabled = true;

    // Web Audio synthesizer tone for incoming message notification
    function playNotificationChime() {
        if (!soundEnabled) return;
        try {
            var AudioContext = window.AudioContext || window.webkitAudioContext;
            if (!AudioContext) return;
            var ctx = new AudioContext();
            var osc = ctx.createOscillator();
            var gain = ctx.createGain();

            osc.type = 'sine';
            osc.frequency.setValueAtTime(587.33, ctx.currentTime); // D5
            osc.frequency.setValueAtTime(880.00, ctx.currentTime + 0.1); // A5

            gain.gain.setValueAtTime(0.15, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.35);

            osc.connect(gain);
            gain.connect(ctx.destination);

            osc.start();
            osc.stop(ctx.currentTime + 0.35);
        } catch (e) {}
    }

    function toggleSoundNotification() {
        soundEnabled = !soundEnabled;
        var icon = document.getElementById('soundToggleIcon');
        if (icon) {
            icon.className = soundEnabled ? 'fas fa-volume-up' : 'fas fa-volume-mute';
        }
    }

    function insertCanned(text) {
        var input = document.getElementById('adminReplyInput');
        if (input) {
            input.value = text;
            input.focus();
        }
    }

    function showChatListMobile() {
        var sidebar = document.getElementById('chatListSidebar');
        var main = document.getElementById('chatMainArea');
        if (sidebar && main) {
            sidebar.style.display = 'flex';
            main.style.display = 'none';
        }
    }

    function sendAdminReply() {
        if (!selectedChatId) return;
        var input = document.getElementById('adminReplyInput');
        var sendBtn = document.getElementById('sendReplyBtn');
        var msg = input.value.trim();
        if (!msg) return;

        input.disabled = true;
        if (sendBtn) sendBtn.disabled = true;

        fetch('<?php echo BASE_URL; ?>controllers/ChatController.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'action=admin_reply&conversation_id=' + selectedChatId + '&message=' + encodeURIComponent(msg)
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            input.disabled = false;
            if (sendBtn) sendBtn.disabled = false;
            input.value = '';
            input.focus();

            if (data && data.success) {
                var container = document.getElementById('adminChatMessages');
                if (container) {
                    var div = document.createElement('div');
                    div.className = 'msg-row from-admin';
                    div.innerHTML = '<div class="msg-avatar"><i class="fas fa-headset"></i></div><div class="msg-content-wrap"><div class="msg-sender-name">You (Admin)</div><div class="msg-bubble">' + msg.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/\n/g, '<br>') + '</div><div class="msg-time">Just now</div></div>';
                    container.appendChild(div);
                    container.scrollTop = container.scrollHeight;
                }
            }
        })
        .catch(function(err) {
            input.disabled = false;
            if (sendBtn) sendBtn.disabled = false;
        });
    }

    // Scroll to bottom on load
    $(document).ready(function() {
        var container = document.getElementById('adminChatMessages');
        if (container) {
            container.scrollTop = container.scrollHeight;
        }

        var input = document.getElementById('adminReplyInput');
        if (input) {
            input.focus();
        }
    });

    // Real-time polling for new messages in active chat
    <?php if ($selectedChat): ?>
    var lastMsgId = <?php echo !empty($selectedMessages) ? (int)end($selectedMessages)['id'] : 0; ?>;
    setInterval(function() {
        if (!selectedChatId) return;
        fetch('<?php echo BASE_URL; ?>controllers/ChatController.php?action=admin_get_messages&conversation_id=' + selectedChatId + '&after_id=' + lastMsgId)
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data && data.success && data.messages && data.messages.length > 0) {
                var container = document.getElementById('adminChatMessages');
                var hasNewUserMsg = false;

                data.messages.forEach(function(msg) {
                    var mId = parseInt(msg.id, 10);
                    if (mId > lastMsgId && msg.sender === 'user') {
                        hasNewUserMsg = true;
                        if (container) {
                            var div = document.createElement('div');
                            div.className = 'msg-row from-user';
                            var safeText = msg.message.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/\n/g, '<br>');
                            div.innerHTML = '<div class="msg-avatar"><i class="fas fa-user"></i></div><div class="msg-content-wrap"><div class="msg-sender-name"><?php echo htmlspecialchars(addslashes($chatUserName)); ?></div><div class="msg-bubble">' + safeText + '</div><div class="msg-time">Just now</div></div>';
                            container.appendChild(div);
                            container.scrollTop = container.scrollHeight;
                        }
                    }
                    if (mId > lastMsgId) {
                        lastMsgId = mId;
                    }
                });

                if (hasNewUserMsg) {
                    playNotificationChime();
                }
            }
        })
        .catch(function() {});
    }, 3500);
    <?php endif; ?>
    </script>
</body>
</html>
