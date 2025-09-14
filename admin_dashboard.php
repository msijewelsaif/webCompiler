<?php
session_start();
include("config.php");

// Check admin session
if (empty($_SESSION['admin'])) {
    header('Location: admin_login.php');
    exit;
}

// Fetch HTML/CSS/JS submissions
$sql_html = "SELECT s.id, s.user_id, s.title, s.html, s.css, s.js, s.zip_path, s.created_at,
                    u.name as user_name, u.email as user_email
             FROM submissions s
             JOIN users u ON s.user_id = u.id
             ORDER BY s.created_at DESC";
$html_subs = $conn->query($sql_html);

// Fetch PHP submissions
$sql_php = "SELECT p.id, p.user_id, p.title, p.php_code, p.created_at,
                   u.name as user_name, u.email as user_email
            FROM php_submissions p
            JOIN users u ON p.user_id = u.id
            ORDER BY p.created_at DESC";
$php_subs = $conn->query($sql_php);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard — Web Compiler</title>
<script src="https://cdn.tailwindcss.com"></script>
<style>
body { font-family: 'Inter', sans-serif; }
table th, table td { vertical-align: middle; }
</style>
</head>
<body class="bg-gray-100 min-h-screen text-gray-900">

<!-- Navbar -->
<nav class="bg-white shadow-sm sticky top-0 z-50">
  <div class="max-w-7xl mx-auto px-4 py-3 flex justify-between items-center">
    <h1 class="text-2xl font-bold text-gray-800">Admin Dashboard</h1>
    <a href="logout.php" class="px-4 py-2 bg-red-600 hover:bg-red-500 text-white rounded-lg shadow">Logout</a>
  </div>
</nav>

<div class="max-w-7xl mx-auto px-4 py-6 space-y-12">

  <!-- HTML/CSS/JS Submissions -->
  <section>
    <h2 class="text-2xl font-bold mb-4 text-gray-800">HTML/CSS/JS Submissions</h2>
    <div class="overflow-x-auto rounded-xl border border-gray-300 shadow-lg bg-white">
      <table class="min-w-full text-left table-auto divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="p-3 text-sm font-semibold text-gray-600">#</th>
            <th class="p-3 text-sm font-semibold text-gray-600">User</th>
            <th class="p-3 text-sm font-semibold text-gray-600">Email</th>
            <th class="p-3 text-sm font-semibold text-gray-600">Title</th>
            <th class="p-3 text-sm font-semibold text-gray-600">Submitted At</th>
            <th class="p-3 text-sm font-semibold text-gray-600">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <?php if ($html_subs && $html_subs->num_rows): $i=1; ?>
            <?php while($row = $html_subs->fetch_assoc()): ?>
            <tr class="hover:bg-gray-50 transition">
              <td class="p-3 text-sm"><?php echo $i++; ?></td>
              <td class="p-3 text-sm font-medium"><?php echo htmlspecialchars($row['user_name']); ?></td>
              <td class="p-3 text-sm text-gray-500"><?php echo htmlspecialchars($row['user_email']); ?></td>
              <td class="p-3 text-sm font-medium"><?php echo htmlspecialchars($row['title']); ?></td>
              <td class="p-3 text-sm text-gray-500"><?php echo date('d M Y H:i', strtotime($row['created_at'])); ?></td>
              <td class="p-3 space-x-2">
                <a href="admin_editor.php?id=<?php echo (int)$row['id']; ?>"
                   class="px-3 py-1 bg-blue-600 text-white rounded hover:bg-blue-500 text-sm shadow">View</a>
                <?php if (!empty($row['zip_path']) && file_exists('../'.$row['zip_path'])): ?>
                <a href="<?php echo '../'.$row['zip_path']; ?>" download
                   class="px-3 py-1 bg-indigo-600 text-white rounded hover:bg-indigo-500 text-sm shadow">Download ZIP</a>
                <?php endif; ?>
              </td>
            </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="6" class="p-3 text-center text-gray-500">No HTML/CSS/JS submissions yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <!-- PHP Submissions -->
  <section>
    <h2 class="text-2xl font-bold mb-4 text-gray-800">PHP Submissions</h2>
    <div class="overflow-x-auto rounded-xl border border-gray-300 shadow-lg bg-white">
      <table class="min-w-full text-left table-auto divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="p-3 text-sm font-semibold text-gray-600">#</th>
            <th class="p-3 text-sm font-semibold text-gray-600">User</th>
            <th class="p-3 text-sm font-semibold text-gray-600">Email</th>
            <th class="p-3 text-sm font-semibold text-gray-600">Title</th>
            <th class="p-3 text-sm font-semibold text-gray-600">Code Preview</th>
            <th class="p-3 text-sm font-semibold text-gray-600">Submitted At</th>
            <th class="p-3 text-sm font-semibold text-gray-600">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <?php if ($php_subs && $php_subs->num_rows): $j=1; ?>
            <?php while($row = $php_subs->fetch_assoc()): ?>
            <tr class="hover:bg-gray-50 transition">
              <td class="p-3 text-sm"><?php echo $j++; ?></td>
              <td class="p-3 text-sm font-medium"><?php echo htmlspecialchars($row['user_name']); ?></td>
              <td class="p-3 text-sm text-gray-500"><?php echo htmlspecialchars($row['user_email']); ?></td>
              <td class="p-3 text-sm font-medium"><?php echo htmlspecialchars($row['title']); ?></td>
              <td class="p-3 text-sm font-mono text-gray-700">
                <?php echo htmlspecialchars(substr($row['php_code'],0,50)); ?><?php echo strlen($row['php_code'])>50?'...':''; ?>
              </td>
              <td class="p-3 text-sm text-gray-500"><?php echo date('d M Y H:i', strtotime($row['created_at'])); ?></td>
              <td class="p-3">
                <a href="admin_editor_php.php?id=<?php echo (int)$row['id']; ?>"
                   class="px-3 py-1 bg-purple-600 text-white rounded hover:bg-purple-500 text-sm shadow">View</a>
              </td>
            </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="7" class="p-3 text-center text-gray-500">No PHP submissions yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

</div>

</body>
</html>
