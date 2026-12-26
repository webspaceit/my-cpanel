<?php
if (!function_exists('panel_baseurl')) {
    function panel_baseurl() {
        return rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    }

    function csrf_token() {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(16));
        }
        return $_SESSION['csrf'];
    }

    function csrf_check() {
        $t = $_SERVER['HTTP_X_CSRF'] ?? '';
        if ($t === '' && isset($_POST['csrf'])) $t = $_POST['csrf'];
        return $t !== '' && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
    }

    function e($s) {
        return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    }

    // Current time in UTC+6.00 for panel displays.
    function panel_time() {
        return gmdate('Y-m-d H:i:s', time() + 6 * 3600) . ' UTC+6.00';
    }

    // Record a panel task (Webuzo-style task log).
    function task_add($action, $opts = []) {
        try {
            if (!class_exists('Task')) return null;
            $t = new Task();
            return $t->add($action, $opts);
        } catch (Throwable $e) {
            return null;
        }
    }
}