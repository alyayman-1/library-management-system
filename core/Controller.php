<?php
require_once __DIR__ . '/../includes/init.php';

// Parent class of every controller. Holds what all controllers need.
abstract class Controller
{
    // Show a file from views/, giving it the variables in $data.
    protected function view(string $viewName, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        include __DIR__ . '/../includes/header.php';
        include __DIR__ . '/../views/' . $viewName . '.php';
        include __DIR__ . '/../includes/footer.php';
    }

    protected function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }

    // CSRF: a secret token that proves the form came from our site.
    protected function csrfToken(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    protected function validCsrf(): bool
    {
        $sent = $_POST['csrf'] ?? '';
        return is_string($sent) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $sent);
    }
}
