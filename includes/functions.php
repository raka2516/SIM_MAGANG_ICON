<?php
// ============================================
// General Helper Functions
// SIM-MAGANG ICON+
// ============================================

/**
 * Flash message — set dan get
 */
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = compact('type', 'message');
}

function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Sanitasi output HTML
 */
function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

/**
 * Response JSON
 */
function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Format tanggal Indonesia
 */
function formatDate(?string $date, string $format = 'd M Y'): string {
    if (empty($date)) return '-';
    $months = [
        1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',
        7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'
    ];
    $ts    = strtotime($date);
    if ($ts === false) return '-';
    $d     = date('d', $ts);
    $m     = $months[(int)date('n', $ts)];
    $y     = date('Y', $ts);
    $time  = ($format === 'd M Y H:i') ? ' ' . date('H:i', $ts) : '';
    return "$d $m $y$time";
}

/**
 * Waktu relatif (x menit lalu, x hari lalu)
 */
function timeAgo(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60)      return 'Baru saja';
    if ($diff < 3600)    return intval($diff / 60) . ' menit lalu';
    if ($diff < 86400)   return intval($diff / 3600) . ' jam lalu';
    if ($diff < 604800)  return intval($diff / 86400) . ' hari lalu';
    return formatDate($datetime);
}

/**
 * Badge status HTML
 */
function statusBadge(string $status): string {
    $map = [
        'pending'  => ['label' => 'Pending',  'class' => 'badge-warning'],
        'approved' => ['label' => 'Approved', 'class' => 'badge-success'],
        'rejected' => ['label' => 'Rejected', 'class' => 'badge-danger'],
        'done'     => ['label' => 'Done',     'class' => 'badge-success'],
        'not_yet'  => ['label' => 'Not Yet',  'class' => 'badge-warning'],
    ];
    $s = $map[strtolower($status)] ?? ['label' => $status, 'class' => 'badge-secondary'];
    return "<span class=\"badge {$s['class']}\">{$s['label']}</span>";
}

/**
 * Ambil notifikasi user (belum dibaca)
 */
function getUnreadNotifications(int $userId): array {
    $db   = getDB();
    $stmt = $db->prepare('SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC LIMIT 10');
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

/**
 * Tandai semua notifikasi sudah dibaca
 */
function markNotificationsRead(int $userId): void {
    $db = getDB();
    $db->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0')->execute([$userId]);
}

/**
 * Tandai satu notifikasi sudah dibaca dan kembalikan sisa jumlah belum dibaca
 */
function markNotificationRead(int $userId, int $notifId): int {
    $db = getDB();
    $db->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?')->execute([$notifId, $userId]);
    $stmt = $db->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

/**
 * Render widget tombol & panel notifikasi di topbar
 */
function renderNotificationWidget(array $notifs, string $iconBg = '#FEF3C7'): string {
    $unreadCount = count($notifs);
    ob_start();
    ?>
        <div style="position:relative;">
          <button type="button" class="topbar-btn notif-badge" id="notif-btn" aria-label="Notifikasi">🔔
            <?php if ($unreadCount > 0): ?><span class="notif-count" id="notif-count"><?= $unreadCount ?></span><?php endif; ?>
          </button>
          <div class="notif-panel" id="notif-panel" data-api-url="../api/notifications.php">
            <div class="notif-panel-header">
              <span class="notif-panel-title">Notifikasi</span>
              <?php if ($unreadCount > 0): ?>
              <button type="button" class="notif-mark-read-btn" id="notif-mark-read">✓ Tandai sudah dibaca</button>
              <?php endif; ?>
            </div>
            <div class="notif-panel-body" id="notif-panel-body">
              <?php if (empty($notifs)): ?>
                <div class="notif-empty">🔕 Tidak ada notifikasi baru</div>
              <?php else: ?>
                <?php foreach ($notifs as $n): ?>
                <div class="notif-item unread" data-notif-id="<?= (int)$n['id'] ?>" title="Klik untuk tandai sudah dibaca">
                  <div class="notif-item-icon" style="background:<?= e($iconBg) ?>;">ℹ</div>
                  <div style="flex:1;min-width:0;">
                    <div class="notif-item-text"><?= e($n['message']) ?></div>
                    <div class="notif-item-time"><?= timeAgo($n['created_at']) ?></div>
                  </div>
                </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>
        </div>
    <?php
    return ob_get_clean();
}

/**
 * Ambil statistik user (berdasarkan user_activity_progress)
 */
function getUserStats(int $userId): array {
    $db = getDB();

    $total = $db->prepare('SELECT COUNT(*) FROM user_activity_progress WHERE user_id = ?');
    $total->execute([$userId]);

    $done = $db->prepare("SELECT COUNT(*) FROM user_activity_progress WHERE user_id = ? AND status = 'done'");
    $done->execute([$userId]);

    $notYet = $db->prepare("SELECT COUNT(*) FROM user_activity_progress WHERE user_id = ? AND status = 'not_yet'");
    $notYet->execute([$userId]);

    $thisWeek = $db->prepare(
        "SELECT COUNT(*) FROM user_activity_progress
         WHERE user_id = ?
           AND status = 'done'
           AND WEEK(tanggal_selesai, 1) = WEEK(NOW(), 1)
           AND YEAR(tanggal_selesai) = YEAR(NOW())"
    );
    $thisWeek->execute([$userId]);

    $totalVal  = (int)$total->fetchColumn();
    $doneVal   = (int)$done->fetchColumn();
    $notYetVal = (int)$notYet->fetchColumn();

    return [
        'total'     => $totalVal,
        'done'      => $doneVal,
        'not_yet'   => $notYetVal,
        'this_week' => (int)$thisWeek->fetchColumn(),
    ];
}

/**
 * Ambil aktivitas per minggu (untuk chart)
 */
function getActivitiesPerWeek(int $userId, int $weeks = 8): array {
    $db   = getDB();
    $stmt = $db->prepare("
        SELECT
            YEARWEEK(p.tanggal_selesai, 1) AS yw,
            MIN(p.tanggal_selesai)         AS week_start,
            COUNT(*)                       AS total
        FROM user_activity_progress p
        WHERE p.user_id = ?
          AND p.status = 'done'
          AND p.tanggal_selesai IS NOT NULL
          AND p.tanggal_selesai >= DATE_SUB(NOW(), INTERVAL ? WEEK)
        GROUP BY YEARWEEK(p.tanggal_selesai, 1)
        ORDER BY yw ASC
    ");
    $stmt->execute([$userId, $weeks]);
    return $stmt->fetchAll();
}

/**
 * Ambil avatar inisial
 */
function getInitials(string $name): string {
    $words = explode(' ', trim($name));
    $init  = strtoupper(substr($words[0], 0, 1));
    if (count($words) > 1) $init .= strtoupper(substr($words[count($words)-1], 0, 1));
    return $init;
}

/**
 * Redirect dengan pesan
 */
function redirectWithFlash(string $url, string $type, string $message): void {
    setFlash($type, $message);
    header('Location: ' . $url);
    exit;
}

/**
 * Render flash message HTML
 */
function renderFlash(): string {
    $flash = getFlash();
    if (!$flash) return '';
    $icons = ['success'=>'✓','danger'=>'✕','warning'=>'⚠','info'=>'ℹ'];
    $icon  = $icons[$flash['type']] ?? 'ℹ';
    return "<div class=\"alert alert-{$flash['type']} alert-dismissible\" id=\"flash-msg\">
        <span class=\"alert-icon\">{$icon}</span>
        <span>" . e($flash['message']) . "</span>
        <button class=\"alert-close\" onclick=\"this.parentElement.remove()\">×</button>
    </div>";
}
