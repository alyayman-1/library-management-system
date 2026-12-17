<?php
$_SESSION['book_token'] ??= bin2hex(random_bytes(32));

function bookAction(callable $action, string $message): string
{
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['book_token'], $_POST['csrf'])) {
        http_response_code(403);
        return 'Expired form. Reload and try again.';
    }
    try {
        $action();
        $_SESSION['book_notice'] = $message;
        header('Location: books.php', true, 303);
        exit;
    } catch (DomainException $error) {
        return $error->getMessage();
    } catch (PDOException $error) {
        error_log($error->getMessage());
        return 'Could not save the change. Please retry.';
    }
}
