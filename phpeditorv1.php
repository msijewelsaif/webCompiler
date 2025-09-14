<?php
session_start();
include("config.php");
if (empty($_SESSION['user'])) { header('Location: login.php'); exit; }
$user = $_SESSION['user'];

// Fetch user's PHP submissions and remarks
$user_id = $user['id'];

// Fetch submissions
$submissions_sql = "SELECT * FROM php_submissions WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($submissions_sql);
if (!$stmt) { die("Prepare failed: " . $conn->error); }
$stmt->bind_param("i", $user_id);
$stmt->execute();
$submissions_result = $stmt->get_result();

// Fetch remarks
$remarks_sql = "
    SELECT r.remark_text, r.created_at, s.title, s.id as submission_id, a.name as admin_name
    FROM php_remarks r
    JOIN php_submissions s ON r.submission_id = s.id
    JOIN admins a ON r.admin_id = a.id
    WHERE s.user_id = ?
    ORDER BY r.created_at DESC
";
$remarks_stmt = $conn->prepare($remarks_sql);
if (!$remarks_stmt) { die("Prepare failed: " . $conn->error); }
$remarks_stmt->bind_param("i", $user_id);
$remarks_stmt->execute();
$remarks_result = $remarks_stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PHP Editor — Web Compiler</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
<link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;500&display=swap" rel="stylesheet">
<style>
body { font-family: 'Fira Code', monospace; background: radial-gradient(circle at top, #1e293b, #0f172a); color: #f8fafc; }
.glass { background: rgba(30, 41, 59, 0.75); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.07); border-radius: 12px; }
textarea { font-family: 'Fira Code', monospace; font-size: 1rem; line-height: 1.5; resize: vertical; min-height: 500px; width: 100%; padding: 1rem; background: #111827; border: 1px solid #374151; border-radius: 12px; color: #f8fafc; box-shadow: inset 0 0 10px #00000055; transition: border 0.3s, box-shadow 0.3s; }
textarea:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 15px #3b82f6; background: #1e293b; }
iframe { border-radius: 12px; border: 1px solid #374151; box-shadow: 0 0 15px #00000033; }
#modalBackdrop { background: rgba(0,0,0,0.75); }
.scrollbar::-webkit-scrollbar { width: 6px; }
.scrollbar::-webkit-scrollbar-track { background: transparent; }
.scrollbar::-webkit-scrollbar-thumb { background-color: #3b82f6; border-radius: 3px; }
</style>
</head>
<body class="flex flex-col min-h-screen">

<!-- Navbar -->
<nav class="w-full glass border-b border-neutral-700 shadow-sm">
  <div class="max-w-7xl mx-auto px-6 py-3 flex items-center justify-between">
    <div class="flex items-center gap-3">
      
      <a href="phpeditor.php" class="font-bold text-2xl flex items-center gap-2">
        <span class="text-blue-400"><i class="fas fa-code"></i></span> PHP Editor
      </a>
    </div>
    <div class="flex items-center gap-3">
      <?php if ($user['role'] === 'admin'): ?>
        <a href="admin/dashboard.php" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg shadow-md transition">Admin</a>
      <?php endif; ?>

      <!-- Back Button -->
      <button onclick="history.back()" class="px-3 py-2 bg-gray-700 hover:bg-gray-600 rounded text-white flex items-center gap-1">
        <i class="fas fa-arrow-left"></i> Back
      </button>
      <span class="text-sm hidden sm:inline">Hello, <?= htmlspecialchars($user['name']) ?></span>
      <a href="logout.php" class="p-2 bg-red-600 hover:bg-red-500 rounded-full transition">
        <i class="fas fa-sign-out-alt text-white"></i>
      </a>
    </div>
  </div>
</nav>


<!-- Main -->
<div class="flex-1 flex justify-center py-6 bg-gray-900">
  <div class="w-full max-w-8xl px-2 sm:px-4 grid grid-cols-1 lg:grid-cols-[2fr_3fr] gap-6">

    <!-- Editor (40% width) -->
    <div class="flex flex-col gap-4 w-full">
      <div class="flex items-center justify-between">
        <h2 class="text-xl font-semibold text-purple-400"><i class="fas fa-file-code"></i> PHP Code</h2>
        <button id="clearPhp" class="px-3 py-1 bg-gray-700 rounded hover:bg-gray-600 text-sm"><i class="fas fa-trash"></i> Clear</button>
      </div>
      <textarea id="phpCode" placeholder="Write your PHP code here..." class="w-full min-h-[600px] lg:min-h-[750px]"></textarea>
      <div class="flex flex-wrap gap-3 mt-3">
        <button onclick="runPhpCode()" class="flex-1 px-5 py-3 bg-blue-600 hover:bg-blue-500 rounded-lg shadow-lg font-semibold flex items-center justify-center"><i class="fas fa-play"></i> Run</button>
        <button onclick="fillDownloadFormAndSubmit()" class="flex-1 px-5 py-3 bg-indigo-600 hover:bg-indigo-500 rounded-lg shadow-lg font-semibold flex items-center justify-center"><i class="fas fa-download"></i> Download ZIP</button>
        <button onclick="openSubmitModal()" class="flex-1 px-5 py-3 bg-emerald-600 hover:bg-emerald-500 rounded-lg shadow-lg font-semibold flex items-center justify-center"><i class="fas fa-upload"></i> Submit</button>
      </div>

      <!-- Remarks -->
      <div class="glass p-4 mt-4 flex-1 overflow-y-auto scrollbar">
        <h2 class="text-lg font-semibold text-purple-400 mb-3"><i class="fas fa-comment-dots"></i> Your Remarks</h2>
        <?php if ($remarks_result->num_rows): ?>
          <ul class="space-y-3">
          <?php while($r = $remarks_result->fetch_assoc()): ?>
            <li class="p-3 rounded-lg bg-neutral-800 border border-neutral-700 shadow-sm">
              <div class="flex justify-between text-sm text-gray-300 mb-1">
                <span><?= htmlspecialchars($r['title']) ?></span>
                <span><?= date('d M Y H:i', strtotime($r['created_at'])) ?></span>
              </div>
              <p class="text-white"><?= nl2br(htmlspecialchars($r['remark_text'])) ?></p>
              <div class="text-xs text-gray-400 mt-1">By: <?= htmlspecialchars($r['admin_name']) ?></div>
            </li>
          <?php endwhile; ?>
          </ul>
        <?php else: ?>
          <p class="text-gray-400">No remarks yet.</p>
        <?php endif; ?>
      </div>
    </div>

    <!-- Output (60% width) -->
   <div class="flex flex-col overflow-hidden shadow-lg min-h-[600px] lg:min-h-[750px] w-full bg-white rounded-2xl border border-neutral-300">
  <iframe id="output" title="PHP Output" class="w-full h-full"></iframe>
</div>



<!-- Modal -->
<div id="modalBackdrop" class="fixed inset-0 hidden items-center justify-center z-50">
  <div class="glass p-6 max-w-md w-full shadow-xl rounded-xl">
    <h3 class="text-xl font-semibold mb-4">Submit Assignment</h3>
    <input id="assignmentTitle" type="text" placeholder="Assignment Title" class="w-full p-3 rounded-lg bg-neutral-900 border border-neutral-700 text-white mb-4 focus:ring-2 focus:ring-purple-500 focus:border-purple-500"/>
    <div class="flex justify-end gap-3">
      <button onclick="submitAssignment()" class="bg-emerald-600 hover:bg-emerald-500 px-5 py-2 rounded-lg font-semibold"><i class="fas fa-upload"></i> Submit</button>
      <button onclick="closeSubmitModal()" class="bg-red-600 hover:bg-red-500 px-5 py-2 rounded-lg font-semibold"><i class="fas fa-times"></i> Cancel</button>
    </div>
  </div>
</div>

<!-- Forms -->
<form id="downloadForm" action="download_php_zip.php" method="post" class="hidden">
  <input type="hidden" name="php" id="dl_php">
</form>
<form id="submitForm" action="submit_php.php" method="post" class="hidden">
  <input type="hidden" name="title" id="sub_title">
  <input type="hidden" name="php" id="sub_php">
</form>

<script>
// Clear button
document.getElementById('clearPhp').onclick = () => document.getElementById('phpCode').value = '';

// Modal
const modalBackdrop = document.getElementById('modalBackdrop');
function openSubmitModal() { modalBackdrop.classList.remove('hidden'); modalBackdrop.classList.add('flex'); document.getElementById('assignmentTitle').focus(); }
function closeSubmitModal() { modalBackdrop.classList.add('hidden'); modalBackdrop.classList.remove('flex'); document.getElementById('assignmentTitle').value = ''; }

// Submit assignment
function submitAssignment() {
    const title = document.getElementById('assignmentTitle').value.trim();
    if (!title) { alert('Please enter an assignment title'); return; }
    document.getElementById('sub_title').value = title;
    document.getElementById('sub_php').value = document.getElementById('phpCode').value;
    document.getElementById('submitForm').submit();
}

// Run PHP code
function runPhpCode() {
    const phpCode = document.getElementById('phpCode').value;
    fetch('run_php.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'code=' + encodeURIComponent(phpCode)
    })
    .then(res => res.text())
    .then(html => document.getElementById('output').srcdoc = html)
    .catch(err => alert('Error running PHP code'));
}

// Download
function fillDownloadFormAndSubmit() {
    document.getElementById('dl_php').value = document.getElementById('phpCode').value;
    document.getElementById('downloadForm').submit();
}
</script>

</body>
</html>
