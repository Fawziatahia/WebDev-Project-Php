<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\User;
use PDO;

class PostController extends Controller {

    /**
     * Show all posts on the main feed
     */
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
                    posts.image_path,
                    users.name AS user_name,
                    b.user_id AS bookmarked_by_user 
                FROM posts 
                JOIN users ON posts.user_id = users.id 
                LEFT JOIN bookmarks AS b ON posts.id = b.post_id AND b.user_id = ?
                ORDER BY posts.created_at DESC";
                
        $stmt = User::connect()->prepare($sql);
        $stmt->execute([$currentUserId]); 
        $posts = $stmt->fetchAll(PDO::FETCH_ASSOC); 
        
        // Pass both user and posts to the view
        $this->view('posts.php', [
            'user' => $user,
            'posts' => $posts
        ]);
    }

    /**
     * Handle the creation of a new post
     */
    public function create() {
        $user = Session::get('user');
        if (!$user) {
            header('Location: /login');
            exit;
        }

        $content = trim($_POST['content'] ?? '');
        $userId = $user['id'];
        $imagePath = null;

        // --- Simple Validation ---
        if (empty($content)) {
            Session::set('error', 'Post content cannot be empty.');
            header('Location: /posts');
            exit;
        }
        
        // --- Image Upload Logic (Simple) ---
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $targetDir = "uploads/";
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }
            
            $fileName = uniqid() . '-' . basename($_FILES["image"]["name"]);
            $targetFile = $targetDir . $fileName;
            
            $check = getimagesize($_FILES["image"]["tmp_name"]);
            if($check !== false) {
                if (move_uploaded_file($_FILES["image"]["tmp_name"], $targetFile)) {
                    $imagePath = "/" . $targetFile;
                } else {
                    Session::set('error', 'Sorry, there was an error uploading your file.');
                    header('Location: /posts');
                    exit;
                }
            } else {
                Session::set('error', 'File is not an image.');
                header('Location: /posts');
                exit;
            }
        }

        // --- Insert into Database ---
        $sql = 'INSERT INTO posts (user_id, content, image_path) VALUES (?, ?, ?)';
        $stmt = User::connect()->prepare($sql);
        $stmt->execute([$userId, $content, $imagePath]);
        
        Session::set('success', 'Post created successfully!');
        header('Location: /posts');
        exit;
    }

    // --- BOOKMARK METHODS ---

    public function toggleBookmark() {
        $user = Session::get('user');
        if (!$user) {
            header('Location: /login');
            exit;
        }

        $postId = $_POST['post_id'] ?? null;
        $userId = $user['id'];

        if (!$postId) {
            header('Location: /posts'); // Redirect back to posts page
            exit;
        }

        // 1. Check if the bookmark already exists
        $stmtCheck = User::connect()->prepare('SELECT * FROM bookmarks WHERE user_id = ? AND post_id = ?');
        $stmtCheck->execute([$userId, $postId]);
        $isBookmarked = $stmtCheck->fetch();

        if ($isBookmarked) {
            // 2. If it exists, DELETE it (unbookmark)
            $stmtDelete = User::connect()->prepare('DELETE FROM bookmarks WHERE user_id = ? AND post_id = ?');
            $stmtDelete->execute([$userId, $postId]);
        } else {
            // 3. If it does not exist, INSERT it (bookmark)
            $stmtInsert = User::connect()->prepare('INSERT INTO bookmarks (user_id, post_id) VALUES (?, ?)');
            $stmtInsert->execute([$userId, $postId]);
        }

        // 4. Redirect back to the page the user was on
        header('Location: ' . $_SERVER['HTTP_REFERER']);
        exit;
    }

    /**
     * This method displays the "My Bookmarks" page
     */
    public function showBookmarks() {
        $user = Session::get('user');
        if (!$user) {
            header('Location: /login');
            exit;
        }
        $userId = $user['id'];

        // Get all posts that this user has bookmarked
        $sql = "SELECT 
                    posts.id, 
                    posts.content, 
                    posts.created_at, 
                    posts.user_id, 
                    posts.image_path,
                    users.name AS user_name,
                    '1' AS bookmarked_by_user -- We know this is true
                FROM bookmarks
                JOIN posts ON bookmarks.post_id = posts.id
                JOIN users ON posts.user_id = users.id
                WHERE bookmarks.user_id = ?
                ORDER BY bookmarks.created_at DESC"; // Order by when it was bookmarked

        $stmt = User::connect()->prepare($sql);
        $stmt->execute([$userId]);
        $bookmarkedPosts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->view('bookmarks.php', [
            'user' => $user,
            'posts' => $bookmarkedPosts // Pass posts to the view
        ]);
    }


    // --- DELETE POST METHOD ---

    /**
     * Handle the deletion of a post
     */
    public function deletePost() {
        $user = Session::get('user');
        if (!$user) {
            header('Location: /login');
            exit;
        }

        $postId = $_POST['post_id'] ?? null;
        $userId = $user['id'];

        if (!$postId) {
            Session::set('error', 'Invalid post.');
            header('Location: /posts');
            exit;
        }

        // Security check: Delete from DB *only* if post ID and user ID match
        $stmt = User::connect()->prepare('DELETE FROM posts WHERE id = ? AND user_id = ?');
        $stmt->execute([$postId, $userId]);
        
        // Check if a row was actually deleted
        if ($stmt->rowCount() > 0) {
            Session::set('success', 'Post deleted successfully.');
        } else {
            // This happens if someone tries to delete a post that isn't theirs
            Session::set('error', 'You are not authorized to delete this post.');
        }
        
        // Redirect back to the main feed
        header('Location: /posts');
        exit;
    }
}