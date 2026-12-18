<?php
require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/User.php';

// CONTROLLER: receives the request, asks the model for data, picks the view.
class AuthController extends Controller
{
    private User $users;

    public function __construct()
    {
        $this->users = new User();
    }

    public function login(): void
    {
        if (current_user()) {
            $this->redirect('dashboard.php');
        }

        $error = '';
        $email = normalize_email_address($this->input('email'));

        if (posted()) {
            $password = $this->input('password');
            $user = valid_library_email($email) ? $this->users->findByEmail($email) : null;

            if (!$this->validCsrf()) {
                $error = 'The form expired. Please try again.';
            } elseif (!$user || !password_verify($password, $user['password_hash'])) {
                $error = 'Wrong email or password.';
            } elseif ($user['status'] === 'blocked') {
                $error = 'This account is blocked. Please contact the library.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => (int) $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                ];
                $this->redirect('dashboard.php');
            }
        }

        $this->view('auth/login', [
            'page_title' => 'Log in',
            'error' => $error,
            'email' => $email,
            'csrf' => $this->csrfToken(),
        ]);
    }

    public function register(): void
    {
        if (current_user()) {
            $this->redirect('dashboard.php');
        }

        $errors = [];
        $success = false;
        $name = trim($this->input('name'));
        $email = normalize_email_address($this->input('email'));

        if (posted()) {
            $errors = $this->validateRegistration($name, $email);
            if (!$errors) {
                try {
                    $this->users->create($name, $email, $this->input('password'));
                    $success = true;
                } catch (PDOException $ex) {
                    if ($ex->getCode() !== '23000') throw $ex; // 23000 = duplicate email
                    $errors[] = 'This email is already registered.';
                }
            }
        }

        $this->view('auth/register', [
            'page_title' => 'Register',
            'errors' => $errors,
            'success' => $success,
            'name' => $name,
            'email' => $email,
            'csrf' => $this->csrfToken(),
        ]);
    }

    public function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
        $this->redirect('login.php');
    }

    private function validateRegistration(string $name, string $email): array
    {
        $errors = [];
        $password = $this->input('password');
        $length = input_character_count($password);

        if (!$this->validCsrf()) $errors[] = 'The form expired. Please try again.';
        if ($name === '') $errors[] = 'Full name is required.';
        if (input_character_count($name) > 100) $errors[] = 'Full name cannot be longer than 100 characters.';
        if (!valid_library_email($email)) {
            $errors[] = 'Use a lowercase email with letters, numbers, periods, @, and a dotted domain only.';
        } elseif ($this->users->findByEmail($email)) {
            $errors[] = 'This email is already registered.';
        }
        if ($length < 4) $errors[] = 'Password must be at least 4 characters.';
        if ($length > 20) $errors[] = 'Password cannot be longer than 20 characters.';
        if ($password !== $this->input('confirm')) $errors[] = 'The two passwords do not match.';

        return $errors;
    }

    private function input(string $key): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? $value : '';
    }
}
