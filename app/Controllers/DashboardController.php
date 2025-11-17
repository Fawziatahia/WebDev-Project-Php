<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\User;
use PDO; 

class DashboardController extends Controller {

    // --- THIS IS THE UPDATED INDEX METHOD ---
    public function index() {
        $user = Session::get('user');
        if (!$user) {
            header('Location: /login');
            exit;
        }
        
        $currentUserId = $user['id'];
    
        // Fetch all posts WITH bookmark status for the current user
        $sql = "SELECT 
                    posts.id, 
                    posts.content, 
                    posts.created_at, 
                    posts.user_id, 
                    users.name AS author_name,
                    b.user_id AS bookmarked_by_user 
                FROM posts 
                JOIN users ON posts.user_id = users.id 
                LEFT JOIN bookmarks AS b ON posts.id = b.post_id AND b.user_id = ?
                ORDER BY posts.created_at DESC";
                
        $stmt = User::connect()->prepare($sql);
        $stmt->execute([$currentUserId]); 
        $posts = $stmt->fetchAll(PDO::FETCH_ASSOC); 
        
        // Pass both user and posts to the view
        $this->view('dashboard.php', [
            'user' => $user,
            'posts' => $posts
        ]);
    }

    // --- EXISTING PROFILE METHODS ---

    public function profile() {
        $user = Session::get('user');
        if (!$user) {
            header('Location: /login');
            exit;
        }
        
        $stmt = User::connect()->prepare('SELECT id, name, email, created_at FROM users WHERE id = ?');
        $stmt->execute([$user['id']]);
        $fullUser = $stmt->fetch();
        
        $this->view('profile.php', ['user' => $fullUser]);
    }

    public function updateProfile() {
        $user = Session::get('user');
        if (!$user) {
            header('Location: /login');
            exit;
        }
        
        $name = trim($_POST['name'] ?? '');
        
        if (strlen($name) < 2) {
            Session::set('error', 'Name must be at least 2 characters.');
            header('Location: /profile');
            exit;
        }
        
        $stmt = User::connect()->prepare('UPDATE users SET name = ? WHERE id = ?');
        $stmt->execute([$name, $user['id']]);
        
        $user['name'] = $name;
        Session::set('user', $user);
        Session::set('success', 'Profile updated successfully!');
        
        header('Location: /profile');
    }

}