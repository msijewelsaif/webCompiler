<?php
session_start();
include("config.php");

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        $stmt = $conn->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($user = $res->fetch_assoc()) {
            if (password_verify($password, $user['password_hash'])) {
                $_SESSION['user'] = [
                    'id' => (int)$user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                ];
                header('Location: editor.php');
                exit;
            } else { $error = 'Invalid credentials'; }
        } else { $error = 'User not found'; }
    } else { $error = 'Please fill all fields'; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Login — Web Compiler</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    body {
      background: radial-gradient(circle at top, #1e293b, #0f172a);
    }
    .glass {
      background: rgba(255, 255, 255, 0.05);
      backdrop-filter: blur(12px);
      border: 1px solid rgba(255, 255, 255, 0.1);
    }
  </style>
</head>
<body class="text-white flex items-center justify-center min-h-screen">
  <div class="w-full max-w-md p-8 rounded-2xl glass shadow-2xl animate-fadeIn">
    <h1 class="text-3xl font-bold text-center mb-6">🔐 Welcome Back</h1>
    <p class="text-center text-gray-400 mb-6">Sign in to continue to <span class="text-blue-400 font-semibold">Web Compiler</span></p>

    <?php if ($error): ?>
      <div class="mb-4 p-3 rounded bg-red-900/40 border border-red-700 text-sm text-center">
        <?php echo htmlspecialchars($error); ?>
      </div>
    <?php endif; ?>

    <form method="post" class="space-y-5">
      <div>
        <label class="block text-sm mb-1 font-medium">Email</label>
        <input name="email" type="email" placeholder="you@example.com"
               class="w-full px-4 py-3 rounded-lg bg-neutral-900 border border-neutral-700 focus:border-blue-500 focus:ring focus:ring-blue-500/50 outline-none transition" required />
      </div>
      <div>
        <label class="block text-sm mb-1 font-medium">Password</label>
        <input name="password" type="password" placeholder="••••••••"
               class="w-full px-4 py-3 rounded-lg bg-neutral-900 border border-neutral-700 focus:border-blue-500 focus:ring focus:ring-blue-500/50 outline-none transition" required />
      </div>
      <button class="w-full py-3 bg-blue-600 hover:bg-blue-500 rounded-lg font-medium shadow-lg hover:shadow-blue-500/50 transition">
        Sign In
      </button>
      <p class="text-sm text-center text-gray-400">Don't have an account?
        <a href="register.php" class="text-blue-400 hover:underline">Register</a>
      </p>
    </form>
  </div>

  <script>
    // Fade-in animation
    document.querySelector('.animate-fadeIn')?.classList.add('opacity-0');
    setTimeout(() => {
      document.querySelector('.animate-fadeIn')?.classList.remove('opacity-0');
    }, 50);
  </script>
</body>
</html>
