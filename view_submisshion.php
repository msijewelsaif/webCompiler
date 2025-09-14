<?php
session_start();
require_once '../db.php';
if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
  header('Location: ../login.php'); exit;
}
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $conn->prepare('SELECT s.*, u.name as user_name, u.email as user_email FROM submissions s JOIN users u ON s.user_id = u.id WHERE s.id = ? LIMIT 1');
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
$sub = $res->fetch_assoc();
if (!$sub) { die('Submission not found'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>View Submission — Admin</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="../style.css">
</head>
<body class="bg-neutral-900 text-neutral-100 min-h-screen">
  <nav class="w-full bg-neutral-800/50 border-b border-neutral-700">
    <div class="max-w-6xl mx-auto px-4 py-3 flex items-center justify-between">
      <a href="dashboard.php" class="font-semibold tracking-wide">Admin Dashboard</a>
      <div class="flex items-center gap-3">
        <a href="dashboard.php" class="px-3 py-1.5 bg-blue-600 rounded-lg hover:bg-blue-500 text-sm">Back</a>
        <a href="../logout.php" class="px-3 py-1.5 bg-red-600 rounded-lg hover:bg-red-500 text-sm">Logout</a>
      </div>
    </div>
  </nav>

  <div class="max-w-6xl mx-auto px-4 py-6 grid grid-cols-1 lg:grid-cols-2 gap-4">
    <div class="space-y-4">
      <div class="bg-neutral-800 rounded-2xl border border-neutral-700 p-3">
        <h2 class="font-semibold mb-2">Submission Info</h2>
        <p class="text-sm opacity-80"><strong>Title:</strong> <?php echo htmlspecialchars($sub['title']); ?></p>
        <p class="text-sm opacity-80"><strong>By:</strong> <?php echo htmlspecialchars($sub['user_name']); ?> (<?php echo htmlspecialchars($sub['user_email']); ?>)</p>
        <p class="text-sm opacity-80"><strong>Date:</strong> <?php echo htmlspecialchars($sub['created_at']); ?></p>
        <?php if (!empty($sub['zip_path']) && file_exists('../' . $sub['zip_path'])): ?>
          <a href="<?php echo '../' . $sub['zip_path']; ?>" download class="inline-block mt-3 px-3 py-1.5 bg-indigo-600 rounded-lg hover:bg-indigo-500 text-sm">Download ZIP</a>
        <?php endif; ?>
      </div>

      <div class="bg-neutral-800 rounded-2xl border border-neutral-700 p-3">
        <h2 class="font-semibold mb-2">HTML</h2>
        <pre class="whitespace-pre-wrap text-sm bg-neutral-900 p-3 rounded-xl border border-neutral-700"><?php echo htmlspecialchars($sub['html']); ?></pre>
      </div>
      <div class="bg-neutral-800 rounded-2xl border border-neutral-700 p-3">
        <h2 class="font-semibold mb-2">CSS</h2>
        <pre class="whitespace-pre-wrap text-sm bg-neutral-900 p-3 rounded-xl border border-neutral-700"><?php echo htmlspecialchars($sub['css']); ?></pre>
      </div>
      <div class="bg-neutral-800 rounded-2xl border border-neutral-700 p-3">
        <h2 class="font-semibold mb-2">JavaScript</h2>
        <pre class="whitespace-pre-wrap text-sm bg-neutral-900 p-3 rounded-xl border border-neutral-700"><?php echo htmlspecialchars($sub['js']); ?></pre>
      </div>
    </div>

    <div class="bg-neutral-200 rounded-2xl border border-neutral-700 overflow-hidden">
      <iframe id="preview" class="w-full h-full min-h-[700px]" title="Preview"></iframe>
    </div>
  </div>

  <script>
    // Render preview
    const html = <?php echo json_encode($sub['html']); ?>;
    const css  = "<style>" + <?php echo json_encode($sub['css']); ?> + "</style>";
    const js   = "<scr" + "ipt>" + <?php echo json_encode($sub['js']); ?> + "<\\/scr" + "ipt>";
    const frame = document.getElementById('preview');
    const doc = frame.contentDocument || frame.contentWindow.document;
    doc.open(); doc.write(html + css + js); doc.close();
  </script>
</body>
</html>
