<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Repositories\UserRepository;

class AuthController extends Controller
{
    private UserRepository $users;

    public function __construct()
    {
        $this->users = new UserRepository();
    }

    public function showLogin(): void
    {
        if (Auth::check()) {
            $this->redirect('/');
        }
        $this->render('auth/login', ['title' => 'Вход', 'error' => null]);
    }

    public function login(): void
    {
        $login = trim($_POST['login'] ?? '');
        $password = $_POST['password'] ?? '';

        $user = $this->users->findByLogin($login);

        if ($user === null || !password_verify($password, $user['password_hash'])) {
            $this->render('auth/login', [
                'title' => 'Вход',
                'error' => 'Неверный логин или пароль',
                'oldLogin' => $login,
            ]);
            return;
        }

        Auth::login($user);
        $this->redirect('/');
    }

    public function showRegister(): void
    {
        if (Auth::check()) {
            $this->redirect('/');
        }
        $this->render('auth/register', ['title' => 'Регистрация', 'error' => null]);
    }

    public function register(): void
    {
        $login    = trim($_POST['login'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['password_confirm'] ?? '';

        $errors = [];

        if (mb_strlen($login) < 3) {
            $errors[] = 'Логин должен быть не короче 3 символов';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Некорректный email';
        }
        if (mb_strlen($password) < 6) {
            $errors[] = 'Пароль должен быть не короче 6 символов';
        }
        if ($password !== $confirm) {
            $errors[] = 'Пароли не совпадают';
        }
        if ($this->users->findByLogin($login)) {
            $errors[] = 'Такой логин уже занят';
        }
        if ($this->users->findByEmail($email)) {
            $errors[] = 'Такой email уже занят';
        }

        if ($errors) {
            $this->render('auth/register', [
                'title' => 'Регистрация',
                'error' => implode('<br>', array_map('htmlspecialchars', $errors)),
                'oldLogin' => $login,
                'oldEmail' => $email,
            ]);
            return;
        }

        $userId = $this->users->create($login, $email, $password);
        $user = $this->users->findByLogin($login);
        Auth::login($user);

        $this->redirect('/');
    }

    public function logout(): void
    {
        Auth::logout();
        $this->redirect('/');
    }
}