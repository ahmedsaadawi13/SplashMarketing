// FILE: /app/core/Controller.php
<?php

class Controller {
    protected $tenantId;
    protected $userId;
    protected $userRole;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->tenantId = $_SESSION['tenant_id'] ?? null;
        $this->userId = $_SESSION['user_id'] ?? null;
        $this->userRole = $_SESSION['user_role'] ?? null;
    }

    protected function view($view, $data = []) {
        extract($data);
        $viewFile = __DIR__ . '/../views/' . $view . '.php';

        if (file_exists($viewFile)) {
            require_once $viewFile;
        } else {
            die("View not found: $view");
        }
    }

    protected function json($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    protected function redirect($url) {
        header("Location: $url");
        exit;
    }

    protected function requireAuth() {
        if (!$this->userId) {
            $this->redirect('/login');
        }
    }

    protected function requireRole($roles) {
        $this->requireAuth();

        if (!is_array($roles)) {
            $roles = [$roles];
        }

        if (!in_array($this->userRole, $roles)) {
            $this->redirect('/dashboard');
        }
    }

    protected function requireTenant() {
        $this->requireAuth();

        if (!$this->tenantId && $this->userRole !== 'platform_admin') {
            die('Tenant context required');
        }
    }

    protected function validateCSRF() {
        $token = $_POST['csrf_token'] ?? '';
        if (!CSRFToken::validate($token)) {
            die('CSRF token validation failed');
        }
    }

    protected function input($key, $default = null) {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    protected function sanitize($value) {
        if (is_array($value)) {
            return array_map([$this, 'sanitize'], $value);
        }
        return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
    }
}
