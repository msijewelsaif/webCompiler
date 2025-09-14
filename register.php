<?php
session_start();
include("config.php");

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php'; // Ensure path is correct

$error = '';
$step = 'register'; // register | verify

// OTP verification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['otp'])) {
    $otp = trim($_POST['otp'] ?? '');
    $email = $_SESSION['verify_email'] ?? '';

    if ($otp && $email) {
        $stmt = $conn->prepare("SELECT otp FROM users WHERE email = ? AND is_verified = 0");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();

        if ($row && $row['otp'] == $otp) {
            $upd = $conn->prepare("UPDATE users SET is_verified = 1, otp = NULL WHERE email = ?");
            $upd->bind_param("s", $email);
            $upd->execute();
            unset($_SESSION['verify_email']);
            header("Location: login.php?verified=1");
            exit;
        } else {
            $error = "Invalid OTP";
            $step = 'verify';
        }
    } else {
        $error = "Please enter OTP";
        $step = 'verify';
    }
}

// Registration
elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    if ($name && $email && $password && $password2) {
        if ($password !== $password2) {
            $error = 'Passwords do not match';
        } else {
            $stmt = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res->fetch_assoc()) {
                $error = 'Email already in use';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $otp = rand(100000, 999999);

                $ins = $conn->prepare('INSERT INTO users (name, email, password_hash, otp, is_verified) VALUES (?,?,?,?,0)');
                $ins->bind_param('ssss', $name, $email, $hash, $otp);

                if ($ins->execute()) {
                    // Send OTP
                    $mail = new PHPMailer(true);
                    try {
                        $mail->isSMTP();
                        $mail->Host       = 'smtp.gmail.com';
                        $mail->SMTPAuth   = true;
                        $mail->Username   = 'pre2002047@gmail.com'; // Gmail
                        $mail->Password   = 'qrjs xosi ealf jjpx';  // App password
                        $mail->SMTPSecure = 'tls';
                        $mail->Port       = 587;

                        $mail->setFrom('pre2002047@gmail.com', 'Web Compiler');
                        $mail->addAddress($email, $name);

                        $mail->isHTML(true);
                        $mail->Subject = "Verify your account";
                        $mail->Body    = "<h2>Hello $name,</h2>
                                          <p>Your OTP is <b>$otp</b>. Enter it to verify your account.</p>";

                        $mail->send();
                        $_SESSION['verify_email'] = $email;
                        $step = 'verify';
                    } catch (Exception $e) {
                        $error = 'Failed to send OTP: ' . $mail->ErrorInfo;
                    }
                } else {
                    $error = 'Failed to register';
                }
            }
        }
    } else {
        $error = 'Please fill all fields';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title><?php echo $step === 'verify' ? 'Verify OTP' : 'Register — Web Compiler'; ?></title>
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
    
    <?php if ($step === 'register'): ?>
      <h1 class="text-3xl font-bold text-center mb-6">📝 Create Your Account</h1>
      <p class="text-center text-gray-400 mb-6">Join <span class="text-blue-400 font-semibold">Web Compiler</span> and start coding instantly.</p>
    <?php else: ?>
      <h1 class="text-3xl font-bold text-center mb-6">🔑 Verify Your Email</h1>
      <p class="text-center text-gray-400 mb-6">We sent a 6-digit OTP to <span class="text-blue-400"><?php echo htmlspecialchars($_SESSION['verify_email']); ?></span></p>
    <?php endif; ?>

    <?php if ($error): ?>
      <div class="mb-4 p-3 rounded bg-red-900/40 border border-red-700 text-sm text-center">
        <?php echo htmlspecialchars($error); ?>
      </div>
    <?php endif; ?>

    <?php if ($step === 'register'): ?>
      <form method="post" class="space-y-5">
        <div>
          <label class="block text-sm mb-1 font-medium">Full Name</label>
          <input name="name" required 
                 class="w-full px-4 py-3 rounded-lg bg-neutral-900 border border-neutral-700 focus:border-blue-500 focus:ring focus:ring-blue-500/50 outline-none transition" />
        </div>
        <div>
          <label class="block text-sm mb-1 font-medium">Email</label>
          <input name="email" type="email" placeholder="you@example.com" required
                 class="w-full px-4 py-3 rounded-lg bg-neutral-900 border border-neutral-700 focus:border-blue-500 focus:ring focus:ring-blue-500/50 outline-none transition" />
        </div>
        <div class="relative">
          <label class="block text-sm mb-1 font-medium">Password</label>
          <input id="password" name="password" type="password" placeholder="••••••••" required
                 class="w-full px-4 py-3 rounded-lg bg-neutral-900 border border-neutral-700 focus:border-blue-500 focus:ring focus:ring-blue-500/50 outline-none transition pr-10" 
                 oninput="checkStrength(this.value)" />
          <button type="button" onclick="togglePassword('password')" class="absolute right-3 top-10 text-gray-400 hover:text-white">👁️</button>
          <!-- Strength bar -->
          <div class="w-full bg-neutral-700 rounded-full h-2 mt-2">
            <div id="strength-bar" class="h-2 rounded-full transition-all duration-300"></div>
          </div>
          <p id="strength-text" class="text-xs mt-1"></p>
        </div>
        <div class="relative">
          <label class="block text-sm mb-1 font-medium">Confirm Password</label>
          <input id="password2" name="password2" type="password" placeholder="••••••••" required
                 class="w-full px-4 py-3 rounded-lg bg-neutral-900 border border-neutral-700 focus:border-blue-500 focus:ring focus:ring-blue-500/50 outline-none transition pr-10" />
          <button type="button" onclick="togglePassword('password2')" class="absolute right-3 top-10 text-gray-400 hover:text-white">👁️</button>
        </div>
        <button class="w-full py-3 bg-blue-600 hover:bg-blue-500 rounded-lg font-medium shadow-lg hover:shadow-blue-500/50 transition">
          Create Account
        </button>
        <p class="text-sm text-center text-gray-400">Already have an account?
          <a href="login.php" class="text-blue-400 hover:underline">Login</a>
        </p>
      </form>
    <?php else: ?>
      <form method="post" class="space-y-5">
        <div>
          <label class="block text-sm mb-1 font-medium">Enter OTP</label>
          <input name="otp" placeholder="6-digit OTP" required
                 class="w-full px-4 py-3 rounded-lg bg-neutral-900 border border-neutral-700 focus:border-blue-500 focus:ring focus:ring-blue-500/50 outline-none transition" />
        </div>
        <button class="w-full py-3 bg-green-600 hover:bg-green-500 rounded-lg font-medium shadow-lg hover:shadow-green-500/50 transition">
          Verify Account
        </button>
      </form>
    <?php endif; ?>
  </div>

  <!-- External JS -->
  <script src="register.js"></script>
</body>
</html>
