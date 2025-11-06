<?php
/**
 * General Helper Functions
 */

/**
 * Format date for display
 */
function formatDate($date, $format = DATE_FORMAT) {
    if (empty($date) || $date === '0000-00-00' || $date === '0000-00-00 00:00:00') {
        return '-';
    }
    
    $timestamp = is_numeric($date) ? $date : strtotime($date);
    return date($format, $timestamp);
}

/**
 * Format datetime for display
 */
function formatDateTime($datetime, $format = DATETIME_FORMAT) {
    return formatDate($datetime, $format);
}

/**
 * Get time ago string
 */
function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'à l\'instant';
    if ($time < 3600) return floor($time/60) . ' min';
    if ($time < 86400) return floor($time/3600) . ' h';
    if ($time < 2592000) return floor($time/86400) . ' j';
    if ($time < 31536000) return floor($time/2592000) . ' mois';
    
    return floor($time/31536000) . ' an' . (floor($time/31536000) > 1 ? 's' : '');
}

/**
 * Get status badge HTML
 */
function getStatusBadge($status, $statusColors = null) {
    $colors = $statusColors ?? STATUS_COLORS;
    $color = $colors[$status] ?? '#666666';
    
    return "<span class='badge' style='background-color: {$color}; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px;'>{$status}</span>";
}

/**
 * Get priority badge HTML
 */
function getPriorityBadge($priority, $priorityName = null, $priorityColors = null) {
    $colors = $priorityColors ?? PRIORITY_COLORS;
    $color = $colors[$priority] ?? '#666666';
    $name = $priorityName ?? "Priorité {$priority}";
    
    return "<span class='badge priority-{$priority}' style='background-color: {$color}; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px;'>{$name}</span>";
}

/**
 * Truncate text
 */
function truncateText($text, $length = 100, $suffix = '...') {
    if (strlen($text) <= $length) {
        return $text;
    }
    
    return substr($text, 0, $length) . $suffix;
}

/**
 * Generate pagination HTML
 */
function generatePagination($currentPage, $totalPages, $baseUrl, $params = []) {
    if ($totalPages <= 1) return '';
    
    $html = '<nav aria-label="Pagination"><ul class="pagination">';
    
    // Previous button
    if ($currentPage > 1) {
        $prevParams = array_merge($params, ['page' => $currentPage - 1]);
        $prevUrl = $baseUrl . '?' . http_build_query($prevParams);
        $html .= "<li class='page-item'><a class='page-link' href='{$prevUrl}'>Précédent</a></li>";
    }
    
    // Page numbers
    $start = max(1, $currentPage - 2);
    $end = min($totalPages, $currentPage + 2);
    
    if ($start > 1) {
        $firstParams = array_merge($params, ['page' => 1]);
        $firstUrl = $baseUrl . '?' . http_build_query($firstParams);
        $html .= "<li class='page-item'><a class='page-link' href='{$firstUrl}'>1</a></li>";
        if ($start > 2) {
            $html .= "<li class='page-item disabled'><span class='page-link'>...</span></li>";
        }
    }
    
    for ($i = $start; $i <= $end; $i++) {
        $pageParams = array_merge($params, ['page' => $i]);
        $pageUrl = $baseUrl . '?' . http_build_query($pageParams);
        $active = $i === $currentPage ? ' active' : '';
        $html .= "<li class='page-item{$active}'><a class='page-link' href='{$pageUrl}'>{$i}</a></li>";
    }
    
    if ($end < $totalPages) {
        if ($end < $totalPages - 1) {
            $html .= "<li class='page-item disabled'><span class='page-link'>...</span></li>";
        }
        $lastParams = array_merge($params, ['page' => $totalPages]);
        $lastUrl = $baseUrl . '?' . http_build_query($lastParams);
        $html .= "<li class='page-item'><a class='page-link' href='{$lastUrl}'>{$totalPages}</a></li>";
    }
    
    // Next button
    if ($currentPage < $totalPages) {
        $nextParams = array_merge($params, ['page' => $currentPage + 1]);
        $nextUrl = $baseUrl . '?' . http_build_query($nextParams);
        $html .= "<li class='page-item'><a class='page-link' href='{$nextUrl}'>Suivant</a></li>";
    }
    
    $html .= '</ul></nav>';
    return $html;
}

/**
 * Validate email
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Generate random string
 */
function generateRandomString($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Hash password
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Verify password
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Format file size
 */
function formatFileSize($bytes) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, 2) . ' ' . $units[$i];
}

/**
 * Check if file extension is allowed
 */
function isAllowedFileExtension($filename) {
    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($extension, ALLOWED_EXTENSIONS);
}

/**
 * Get user avatar URL
 */
function getUserAvatar($user, $size = 40) {
    // Use Gravatar or default avatar
    $email = $user['email'] ?? '';
    $hash = md5(strtolower(trim($email)));
    return "https://www.gravatar.com/avatar/{$hash}?s={$size}&d=identicon";
}

/**
 * Escape HTML
 */
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Get base URL
 */
function baseUrl($path = '') {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];

    // Always use /intervention as base path to avoid path duplication issues
    $baseUrl = $protocol . '://' . $host . '/intervention';

    return $baseUrl . ($path ? '/' . ltrim($path, '/') : '');
}

/**
 * Include template with variables
 */
function includeTemplate($template, $variables = []) {
    extract($variables);
    include $template;
}
