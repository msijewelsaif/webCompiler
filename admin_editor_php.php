<?php
session_start();
include("config.php");

// Check admin session
if (empty($_SESSION['admin'])) {
    header('Location: admin_login.php');
    exit;
}
$admin_id = $_SESSION['admin'];

// Get submission ID
$id = intval($_GET['id'] ?? 0);
if (!$id) die('Invalid submission ID');

// Handle new remark submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remark_text'])) {
    $remark_text = trim($_POST['remark_text']);
    if ($remark_text) {
        $stmt = $conn->prepare("INSERT INTO php_remarks (submission_id, admin_id, remark_text, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("iis", $id, $admin_id, $remark_text);
        $stmt->execute();
    }
    header("Location: admin_editor_php.php?id=" . $id);
    exit;
}

// Fetch PHP submission
$stmt = $conn->prepare("SELECT s.php_code, s.title, u.name as user_name 
                        FROM php_submissions s
                        JOIN users u ON s.user_id = u.id
                        WHERE s.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows !== 1) die('Submission not found');
$submission = $result->fetch_assoc();

// Decode HTML entities so quotes and symbols show properly
$decoded_php_code = html_entity_decode($submission['php_code']);

// Fetch previous remarks
$remarks_stmt = $conn->prepare("SELECT r.remark_text, a.name as admin_name, r.created_at 
                                FROM php_remarks r
                                JOIN admins a ON r.admin_id = a.id
                                WHERE r.submission_id = ?
                                ORDER BY r.created_at DESC");
$remarks_stmt->bind_param("i", $id);
$remarks_stmt->execute();
$remarks_result = $remarks_stmt->get_result();
$remarks = $remarks_result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin PHP Preview — <?= htmlspecialchars($submission['title']) ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
<style>
textarea { font-family: 'Fira Code', monospace; font-size: 14px; line-height: 1.5; background-color: #f9fafb; color: #1f2937; border: 1px solid #d1d5db; padding: 12px; resize: vertical; }
.glass { background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(10px); }
</style>
</head>
<body class="bg-white text-gray-900 h-screen flex flex-col">

<nav class="w-full bg-white shadow border-b border-gray-300">
  <div class="px-4 py-3 flex items-center justify-between">
    <span class="font-semibold text-lg text-gray-900"><i class="fa fa-tachometer-alt"></i> Admin Dashboard</span>
    <div class="flex gap-3">
      <a href="admin_dashboard.php" class="px-4 py-2 bg-gray-100 rounded hover:bg-gray-200 text-sm flex items-center gap-1">
        <i class="fa fa-arrow-left"></i> Back
      </a>
      <a href="logout.php" class="px-3 py-2 bg-red-600 rounded text-white hover:bg-red-500 flex items-center gap-1">
        <i class="fa fa-sign-out-alt"></i> Logout
      </a>
    </div>
  </div>
</nav>

<div class="px-4 py-4 flex items-center justify-between border-b border-gray-300">
  <h2 class="text-2xl font-bold flex items-center gap-2 text-gray-900">
    <i class="fa fa-code"></i> <?= htmlspecialchars($submission['title']) ?> by <?= htmlspecialchars($submission['user_name']) ?>
  </h2>
  <button id="remarksBtn" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-lg text-sm flex items-center gap-1">
    <i class="fa fa-comment-alt"></i> Add Remark
  </button>
</div>

<div class="flex-1 flex overflow-hidden">

  <!-- PHP Code + Run button -->
  <div class="w-1/2 flex flex-col gap-4 p-4 overflow-auto">
    <label class="block mb-2 font-semibold text-purple-600">PHP Code</label>
    <textarea id="phpCodeArea" class="flex-1 w-full rounded" readonly><?= $decoded_php_code ?></textarea>
    <button id="runBtn" class="mt-2 px-4 py-2 bg-green-600 hover:bg-green-500 text-white rounded flex items-center gap-1">
      <i class="fa fa-play"></i> Run
    </button>
  </div>

  <!-- PHP Preview + Remarks -->
  <div class="w-1/2 glass rounded-l-2xl border-l border-gray-300 overflow-auto flex flex-col p-4 gap-4">
    <h2 class="text-xl font-semibold text-center mb-2 text-gray-900">PHP Preview</h2>
    <iframe id="phpPreview" class="flex-1 w-full bg-white" title="PHP Preview"></iframe>

    <h2 class="text-lg font-semibold mt-4">Previous Remarks</h2>
    <?php if($remarks): ?>
      <?php foreach($remarks as $r): ?>
        <div class="border p-2 rounded bg-gray-50">
          <p><?= html_entity_decode($r['remark_text']) ?></p>
          <p class="text-sm text-gray-500">By <?= htmlspecialchars($r['admin_name']) ?> on <?= $r['created_at'] ?></p>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <p class="text-gray-500">No remarks yet.</p>
    <?php endif; ?>
  </div>

</div>

<!-- Remarks Modal -->
<div id="remarksModal" class="fixed inset-0 bg-black/30 flex items-center justify-center hidden z-50">
  <div class="bg-white rounded-2xl p-6 w-full max-w-lg shadow-lg">
    <h3 class="text-xl font-bold mb-4 flex items-center gap-2 text-gray-900"><i class="fa fa-comment-alt"></i> Add Remark</h3>
    <form method="POST" action="">
      <textarea name="remark_text" rows="6" class="w-full p-3 border rounded" placeholder="Enter remark..." required></textarea>
      <div class="mt-4 flex justify-end gap-2">
        <button type="button" id="closeRemarks" class="px-4 py-2 bg-gray-100 rounded hover:bg-gray-200">Cancel</button>
        <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded flex items-center gap-1">
          <i class="fa fa-save"></i> Save
        </button>
      </div>
    </form>
  </div>
</div>

<script>
// Elements
const iframe = document.getElementById('phpPreview');
const phpCodeArea = document.getElementById('phpCodeArea');
const runBtn = document.getElementById('runBtn');
const remarksBtn = document.getElementById('remarksBtn');
const remarksModal = document.getElementById('remarksModal');
const closeRemarks = document.getElementById('closeRemarks');

// Run button click
runBtn.addEventListener('click', () => {
    const phpCode = phpCodeArea.value;
    fetch('php_sandbox.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'code=' + encodeURIComponent(phpCode)
    })
    .then(res=>res.text())
    .then(output => {console.log(output);iframe.srcdoc=output});
});

// Remarks modal functionality
remarksBtn.addEventListener('click', () => remarksModal.classList.remove('hidden'));
closeRemarks.addEventListener('click', () => remarksModal.classList.add('hidden'));
</script>

</body>
</html>
