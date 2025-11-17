<?php
use App\Core\Session; 
$title = 'Edit Profile | AuthBoard';
ob_start();
?>

<div class="max-w-2xl mx-auto py-8 sm:py-12">
    
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900">My Profile</h1>
        <p class="text-lg text-gray-600">Update your name and account details.</p>
    </div>

    <?php if (Session::get('success')): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg relative mb-4" role="alert">
            <span class="block sm:inline"><?= htmlspecialchars(Session::get('success')) ?></span>
            <?php Session::remove('success'); ?>
        </div>
    <?php endif; ?>

    <?php if (Session::get('error')): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg relative mb-4" role="alert">
            <span class="block sm:inline"><?= htmlspecialchars(Session::get('error')) ?></span>
            <?php Session::remove('error'); ?>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-xl shadow-md p-6 sm:p-8 border border-gray-100">
        <form method="POST" action="/profile" class="space-y-6">
            
            <div>
                <label for="name" class="block text-sm font-medium text-gray-700">Name</label>
                <div class="mt-1">
                    <input type="text" 
                           id="name" 
                           name="name" 
                           value="<?= htmlspecialchars($user['name']) ?>" 
                           required 
                           minlength="2" 
                           class="block w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm" />
                </div>
            </div>
            
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700">Email (cannot be changed)</label>
                <div class="mt-1">
                    <input type="email" 
                           id="email"
                           name="email"
                           value="<?= htmlspecialchars($user['email']) ?>" 
                           disabled 
                           class="block w-full px-4 py-3 border border-gray-200 rounded-lg shadow-sm bg-gray-100 text-gray-500 cursor-not-allowed sm:text-sm" />
                </div>
            </div>
            
            <div>
                <button type="submit" class="w-full flex justify-center py-3 px-4 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors">
                    Update Profile
                </button>
            </div>

        </form>
    </div>

    <div class="bg-white rounded-xl shadow-md p-6 mt-6 border border-gray-100">
        <h3 class="text-lg font-semibold text-gray-900 mb-3">Account Information</h3>
        <p class="text-sm text-gray-600">
            <strong>Member since:</strong> 
            <?= date('F j, Y', strtotime($user['created_at'])) ?>
            <span class="text-gray-400">(<?= date('g:i A', strtotime($user['created_at'])) ?>)</span>
        </p>
    </div>

    <div class="mt-6">
        <a href="/dashboard" class="text-blue-600 hover:text-blue-800 hover:underline">
            &larr; Back to Dashboard
        </a>
    </div>

</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/layout.php'; 
?>