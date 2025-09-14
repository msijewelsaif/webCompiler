<?php
session_start();
include("config.php");

// Check admin session
if (empty($_SESSION['admin'])) {
    header('Location: admin_login.php');
    exit;
}

// Get submission ID
$id = intval($_GET['id'] ?? 0);
if (!$id) die('Invalid submission ID');

// Fetch submission
$stmt = $conn->prepare("SELECT s.html, s.css, s.js, s.title, u.name as user_name 
                        FROM submissions s
                        JOIN users u ON s.user_id = u.id
                        WHERE s.id = ?");
if (!$stmt) die("Prepare failed: " . $conn->error);

$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows !== 1) die('Submission not found');

$submission = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin View Submission — <?= htmlspecialchars($submission['title']) ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
<style>
textarea {
    font-family: 'Fira Code', monospace;
    font-size: 14px;
    line-height: 1.5;
    background-color: #1f2937;
    color: #f9fafb;
    border: 1px solid #374151;
    padding: 12px;
    resize: vertical;
}
.glass {
    background: rgba(31, 41, 55, 0.6);
    backdrop-filter: blur(10px);
}
</style>
</head>
<body class="bg-gray-900 text-gray-100 h-screen flex flex-col">

<!-- Navbar -->
<nav class="w-full bg-gray-800 shadow border-b border-gray-700">
  <div class="px-4 py-3 flex items-center justify-between">
    <span class="font-semibold text-lg"><i class="fa fa-tachometer-alt"></i> Admin Dashboard</span>
    <div class="flex gap-3">
      <a href="admin_dashboard.php" class="px-4 py-2 bg-gray-700 rounded hover:bg-gray-600 text-sm flex items-center gap-1">
        <i class="fa fa-arrow-left"></i> Back
      </a>
      <a href="logout.php" class="px-3 py-2 bg-red-600 rounded text-white hover:bg-red-500 flex items-center gap-1">
        <i class="fa fa-sign-out-alt"></i> Logout
      </a>
    </div>
  </div>
</nav>

<!-- Header with Remarks Button -->
<div class="px-4 py-4 flex items-center justify-between border-b border-gray-700">
    <h2 class="text-2xl font-bold flex items-center gap-2">
        <i class="fa fa-code"></i> <?= htmlspecialchars($submission['title']) ?> by <?= htmlspecialchars($submission['user_name']) ?>
    </h2>
    <button id="remarksBtn" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-lg text-sm flex items-center gap-1">
        <i class="fa fa-comment-alt"></i> Add Remarks
    </button>
</div>

<!-- Main Content -->
<div class="flex-1 flex overflow-hidden">

  <!-- Code Editors -->
  <div class="w-1/2 flex flex-col gap-4 p-4 overflow-auto">
    <div class="flex-1 flex flex-col">
      <label class="block mb-2 font-semibold text-orange-400">HTML Code</label>
      <textarea class="flex-1 w-full rounded" readonly><?= htmlspecialchars($submission['html']) ?></textarea>
    </div>
    <div class="flex-1 flex flex-col">
      <label class="block mb-2 font-semibold text-blue-400">CSS Code</label>
      <textarea class="flex-1 w-full rounded" readonly><?= htmlspecialchars($submission['css']) ?></textarea>
    </div>
    <div class="flex-1 flex flex-col">
      <label class="block mb-2 font-semibold text-yellow-400">JS Code</label>
      <textarea class="flex-1 w-full rounded" readonly><?= htmlspecialchars($submission['js']) ?></textarea>
    </div>
  </div>

  <!-- Output / Preview Section -->
  <div class="w-1/2 glass rounded-l-2xl border-l border-neutral-700 overflow-hidden flex flex-col">
    <h2 class="text-xl font-semibold mb-2 text-center p-2 bg-gray-800/70 backdrop-blur-sm flex items-center justify-center gap-2">
      <i class="fa fa-eye"></i> Live Preview
    </h2>
    <iframe id="output" class="flex-1 w-full bg-white" title="Preview"></iframe>
  </div>

</div>

<!-- Remarks Modal -->
<div id="remarksModal" class="fixed inset-0 bg-black/50 flex items-center justify-center hidden z-50">
  <div class="bg-white rounded-2xl p-6 w-full max-w-lg">
    <h3 class="text-xl font-bold mb-4 flex items-center gap-2"><i class="fa fa-comment-alt"></i> Add Remarks</h3>
    <form method="POST" action="save_remarks.php">
      <input type="hidden" name="submission_id" value="<?= $id ?>">
      <textarea name="remarks" rows="6" class="w-full p-3 border rounded" placeholder="Enter remarks..."></textarea>
      <div class="mt-4 flex justify-end gap-2">
        <button type="button" id="closeRemarks" class="px-4 py-2 bg-gray-200 rounded hover:bg-gray-300">Cancel</button>
        <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded flex items-center gap-1">
          <i class="fa fa-save"></i> Save
        </button>
      </div>
    </form>
  </div>
</div>

<script>
const iframe = document.getElementById('output');

// Use json_encode for safe JS injection
const html = <?= json_encode($submission['html']) ?>;
const css = `<style><?= json_encode($submission['css']) ?></style>`;
const js = `<script><?= json_encode($submission['js']) ?><\/script>`;

iframe.srcdoc = html + css + js;

// Modal functionality
const remarksBtn = document.getElementById('remarksBtn');
const remarksModal = document.getElementById('remarksModal');
const closeRemarks = document.getElementById('closeRemarks');

remarksBtn.addEventListener('click', () => remarksModal.classList.remove('hidden'));
closeRemarks.addEventListener('click', () => remarksModal.classList.add('hidden'));
</script>


</body>
</html>
