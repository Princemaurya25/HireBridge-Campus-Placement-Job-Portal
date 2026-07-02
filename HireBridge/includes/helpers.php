<?php
require_once __DIR__ . '/../config/db.php';

/**
 * Sanitize output to prevent XSS.
 * 
 * @param string $data
 * @return string
 */
function sanitize($data) {
    if ($data === null) return '';
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect helper.
 * 
 * @param string $url
 */
function redirect($url) {
    header("Location: " . $url);
    exit;
}

/**
 * Log a simulated email to file.
 * 
 * @param string $to
 * @param string $subject
 * @param string $message
 * @return bool
 */
function sendEmailSimulated($to, $subject, $message) {
    $logDir = __DIR__ . '/../logs';
    if (!file_exists($logDir)) {
        mkdir($logDir, 0777, true);
    }
    
    $logFile = $logDir . '/email_log.txt';
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "=========================================\n";
    $logMessage .= "Timestamp: $timestamp\n";
    $logMessage .= "To: $to\n";
    $logMessage .= "Subject: $subject\n";
    $logMessage .= "Message:\n$message\n";
    $logMessage .= "=========================================\n\n";
    
    return file_put_contents($logFile, $logMessage, FILE_APPEND) !== false;
}

/**
 * Insert a notification into database and trigger simulated email.
 * 
 * @param int $userId
 * @param string $message
 * @return bool
 */
function createNotification($userId, $message) {
    global $pdo;
    try {
        // Insert notification
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
        $stmt->execute([$userId, $message]);
        
        // Get user email for mock sending
        $stmtEmail = $pdo->prepare("SELECT email FROM users WHERE id = ?");
        $stmtEmail->execute([$userId]);
        $user = $stmtEmail->fetch();
        
        if ($user) {
            $emailBody = "Hello,\n\nYou have a new notification from HireBridge:\n\n$message\n\nBest regards,\nThe HireBridge Team";
            sendEmailSimulated($user['email'], "HireBridge Notification", $emailBody);
        }
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Session Flash Message Helper.
 * 
 * @param string $name Name of the flash session
 * @param string $message Message to flash (if setting)
 * @param string $class CSS class (e.g. bg-green-100 text-green-700)
 */
function flash($name = '', $message = '', $class = 'bg-blue-100 text-blue-800 border-blue-200') {
    if (!empty($name)) {
        if (!empty($message) && empty($_SESSION[$name])) {
            $_SESSION[$name] = $message;
            $_SESSION[$name . '_class'] = $class;
        } elseif (empty($message) && !empty($_SESSION[$name])) {
            $class = !empty($_SESSION[$name . '_class']) ? $_SESSION[$name . '_class'] : '';
            echo '<div class="p-4 mb-4 text-sm rounded-lg border ' . $class . '" role="alert">';
            echo sanitize($_SESSION[$name]);
            echo '</div>';
            unset($_SESSION[$name]);
            unset($_SESSION[$name . '_class']);
        }
    }
}

/**
 * Return formatted salary string.
 */
function formatSalary($salary) {
    if (empty($salary)) return 'Not Disclosed';
    return sanitize($salary);
}
?>
