<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        [$key, $val] = array_map('trim', explode('=', $line, 2) + [1=>null]);
        if ($key && $val !== null) {
            putenv("$key=$val");
            $_ENV[$key] = $val;
        }
    }
}

use App\Core\Router;
use App\Core\Session;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\PostController;

Session::start();

$router = new Router();
$auth = new AuthController();
$dash = new DashboardController();
$post = new PostController();

// === ALL ROUTES MUST BE DEFINED HERE ===
$router->get('/', fn() => $auth->showLogin());
$router->get('/login', fn() => $auth->showLogin());
$router->get('/register', fn() => $auth->showRegister());
$router->get('/dashboard', fn() => $dash->index());
$router->post('/register', fn() => $auth->register());
$router->post('/login', fn() => $auth->login());
$router->get('/logout', fn() => $auth->logout());

$router->get('/posts', fn() => $post->index());
$router->post('/posts/create', fn() => $post->create());

$router->get('/profile', fn() => $dash->profile());
$router->post('/profile', fn() => $dash->updateProfile());

// Handle the save/unsave button click
$router->post('/post/bookmark', fn() => $post->toggleBookmark());
// Show the "My Bookmarks" page
$router->get('/bookmarks', fn() => $post->showBookmarks());

// --- ADDED DELETE POST ROUTE ---
$router->post('/post/delete', fn() => $post->deletePost());


// === RUN THE ROUTER AT THE VERY END ===
$router->dispatch($_SERVER['REQUEST_URI'] ?? '/', $_SERVER['REQUEST_METHOD'] ?? 'GET');