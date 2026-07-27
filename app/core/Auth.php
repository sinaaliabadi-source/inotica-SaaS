<?php

declare(strict_types=1);

final class Auth
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function attempt(string $email, string $password): bool
    {
        $statement = $this->db->prepare('SELECT id, name, email, password_hash, role, status FROM users WHERE email = :email LIMIT 1');
        $statement->execute(['email' => mb_strtolower(trim($email))]);
        $user = $statement->fetch();
        if (!$user || $user['status'] !== 'active' || !password_verify($password, $user['password_hash'])) {
            return false;
        }

        session_regenerate_id(true);
        unset($user['password_hash']);
        $_SESSION['auth_user'] = $user;
        return true;
    }

    public function logout(): void
    {
        unset($_SESSION['auth_user']);
        session_regenerate_id(true);
    }

    public function check(): bool
    {
        return isset($_SESSION['auth_user']['id']);
    }

    public function user(): ?array
    {
        return $this->check() ? $_SESSION['auth_user'] : null;
    }

    public function hasRole(string ...$roles): bool
    {
        return $this->check() && in_array($_SESSION['auth_user']['role'], $roles, true);
    }

    public function requireRole(string ...$roles): void
    {
        if (!$this->hasRole(...$roles)) {
            http_response_code($this->check() ? 403 : 401);
            header('Location: ' . base_url('/admin/login'));
            exit;
        }
    }
}
