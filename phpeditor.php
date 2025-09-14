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
#modalBackdrop, #successModal { background: rgba(0,0,0,0.75); }
.scrollbar::-webkit-scrollbar { width: 6px; }
.scrollbar::-webkit-scrollbar-track { background: transparent; }
.scrollbar::-webkit-scrollbar-thumb { background-color: #3b82f6; border-radius: 3px; }
.autocomplete-list { position: absolute; background: #111827; border: 1px solid #374151; border-radius: 6px; max-height: 150px; overflow-y: auto; z-index: 1000; color: #f8fafc; font-family: 'Fira Code', monospace; }
.autocomplete-item { padding: 4px 10px; cursor: pointer; }
.autocomplete-item:hover, .autocomplete-selected { background: #3b82f6; color: #fff; }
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

    <!-- Editor -->
    <div class="flex flex-col gap-4 w-full relative">
      <div class="flex items-center justify-between">
        <h2 class="text-xl font-semibold text-purple-400"><i class="fas fa-file-code"></i> PHP Code</h2>
        <button id="clearPhp" class="px-3 py-1 bg-gray-700 rounded hover:bg-gray-600 text-sm"><i class="fas fa-trash"></i> Clear</button>
      </div>
      <textarea id="phpCode" placeholder="Write your PHP code here..." class="w-full min-h-[600px] lg:min-h-[750px]"></textarea>
      <div id="autocomplete" class="autocomplete-list hidden"></div>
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

    <!-- Output -->
    <div class="flex flex-col overflow-hidden shadow-lg min-h-[600px] lg:min-h-[750px] w-full bg-white rounded-2xl border border-neutral-300">
      <iframe id="output" title="PHP Output" class="w-full h-full"></iframe>
    </div>

  </div>
</div>

<!-- Submit Modal -->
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

<!-- Success Modal -->
<div id="successModal" class="fixed inset-0 hidden items-center justify-center z-50">
  <div class="glass p-6 max-w-sm w-full shadow-xl rounded-xl text-center">
    <h3 class="text-xl font-semibold mb-4 text-green-400"><i class="fas fa-check-circle"></i> Submission Successful!</h3>
    <p class="text-white mb-4">Your PHP assignment has been submitted successfully.</p>
    <button onclick="closeSuccessModal()" class="bg-green-600 hover:bg-green-500 px-5 py-2 rounded-lg font-semibold">OK</button>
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
const successModal = document.getElementById('successModal');
function openSubmitModal() { modalBackdrop.classList.remove('hidden'); modalBackdrop.classList.add('flex'); document.getElementById('assignmentTitle').focus(); }
function closeSubmitModal() { modalBackdrop.classList.add('hidden'); modalBackdrop.classList.remove('flex'); document.getElementById('assignmentTitle').value = ''; }
function closeSuccessModal() { successModal.classList.add('hidden'); successModal.classList.remove('flex'); }

// Submit assignment with success modal
function submitAssignment() {
    const title = document.getElementById('assignmentTitle').value.trim();
    if (!title) { alert('Please enter an assignment title'); return; }
    const phpCode = document.getElementById('phpCode').value;

    // Send data via fetch to submit_php.php
    fetch('submit_php.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `title=${encodeURIComponent(title)}&php=${encodeURIComponent(phpCode)}`
    })
    .then(res => res.text())
    .then(resText => {
        // Assuming success response from submit_php.php
        closeSubmitModal();
        successModal.classList.remove('hidden');
        successModal.classList.add('flex');
    })
    .catch(err => alert('Error submitting assignment'));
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

/* ---------- PHP Snippets Autocomplete ---------- */
/* ---------- PHP Snippets Autocomplete ---------- */
const phpSnippets = [
  {label: 'if', code: 'if () {\n\t\n}'},
  {label: 'else', code: 'else {\n\t\n}'},
  {label: 'elseif', code: 'elseif () {\n\t\n}'},
  {label: 'for', code: 'for () {\n\t\n}'},
  {label: 'foreach', code: 'foreach () {\n\t\n}'},
  {label: 'while', code: 'while () {\n\t\n}'},
  {label: 'function', code: 'function name() {\n\t\n}'},
  {label: 'switch', code: 'switch () {\n\tcase :\n\t\tbreak;\n}'},
  {label: 'try', code: 'try {\n\t\n} catch (Exception $e) {\n\t\n}'},
  {label: 'class', code: 'class ClassName {\n\tpublic function __construct() {\n\t\t\n\t}\n}'},
  {label: 'interface', code: 'interface InterfaceName {\n\tpublic function method();\n}'},
  {label: 'abstract', code: 'abstract class AbstractClass {\n\tabstract protected function method();\n}'},
  {label: 'const', code: 'const NAME = value;'},
  {label: 'define', code: 'define("NAME", value);'},
  {label: 'return', code: 'return ;'},
  {label: 'echo', code: 'echo ;'},
  {label: 'print', code: 'print ;'},
  {label: 'include', code: 'include "file.php";'},
  {label: 'require', code: 'require "file.php";'},
  {label: 'include_once', code: 'include_once "file.php";'},
  {label: 'require_once', code: 'require_once "file.php";'},
  {label: 'isset', code: 'isset($variable)'},
  {label: 'empty', code: 'empty($variable)'},
  {label: 'array', code: 'array()'},
  {label: 'count', code: 'count($array)'},
  {label: 'in_array', code: 'in_array($value, $array)'},
  {label: 'array_push', code: 'array_push($array, $value)'},
  {label: 'array_merge', code: 'array_merge($array1, $array2)'},
  {label: 'explode', code: 'explode(",", $string)'},
  {label: 'implode', code: 'implode(",", $array)'},
  {label: 'trim', code: 'trim($string)'},
  {label: 'strlen', code: 'strlen($string)'},
  {label: 'strpos', code: 'strpos($string, "search")'},
  {label: 'substr', code: 'substr($string, start, length)'},
  {label: 'str_replace', code: 'str_replace("search", "replace", $string)'},
  {label: 'preg_match', code: 'preg_match("/pattern/", $string)'},
  {label: 'preg_replace', code: 'preg_replace("/pattern/", "replace", $string)'},
  {label: 'date', code: 'date("Y-m-d H:i:s")'},
  {label: 'time', code: 'time()'},
  {label: 'strtotime', code: 'strtotime($timeString)'},
  {label: 'header', code: 'header("Location: url");'},
  {label: 'session_start', code: 'session_start();'},
  {label: 'session_destroy', code: 'session_destroy();'},
  {label: 'json_encode', code: 'json_encode($array)'},
  {label: 'json_decode', code: 'json_decode($json)'},
  {label: 'file_get_contents', code: 'file_get_contents("file.txt")'},
  {label: 'file_put_contents', code: 'file_put_contents("file.txt", $data)'},
  {label: 'fopen', code: 'fopen("file.txt", "r")'},
  {label: 'fwrite', code: 'fwrite($file, $data)'},
  {label: 'fclose', code: 'fclose($file)'},
  {label: 'die', code: 'die("Message");'},
  {label: 'exit', code: 'exit("Message");'},
  {label: 'global', code: 'global $variable;'},
  {label: 'var_dump', code: 'var_dump($variable)'},
  {label: 'print_r', code: 'print_r($variable)'},
  {label: 'clone', code: 'clone $object;'},
  {label: 'yield', code: 'yield $value;'},
  {label: 'namespace', code: 'namespace MyNamespace;'},
  {label: 'use', code: 'use SomeNamespace;'},
  {label: 'const', code: 'const NAME = value;'}
];

const textarea = document.getElementById('phpCode');
const autocomplete = document.getElementById('autocomplete');

textarea.addEventListener('input', showAutocomplete);
textarea.addEventListener('keydown', handleKeyDown);

let selectedIndex = -1;

function showAutocomplete() {
    const cursorPos = textarea.selectionStart;
    const text = textarea.value;
    const words = text.slice(0, cursorPos).split(/\s|[\(\){};]+/);
    const lastWord = words[words.length - 1];

    if (!lastWord) { autocomplete.classList.add('hidden'); return; }

    const matches = phpSnippets.filter(s => s.label.startsWith(lastWord));
    if (!matches.length) { autocomplete.classList.add('hidden'); return; }

    autocomplete.innerHTML = matches.map((s, i) => `<div class="autocomplete-item ${i===0?'autocomplete-selected':''}" data-code="${s.code}">${s.label}</div>`).join('');
    autocomplete.classList.remove('hidden');
    selectedIndex = 0;

    const rect = textarea.getBoundingClientRect();
    autocomplete.style.top = rect.top + window.scrollY + 30 + 'px';
    autocomplete.style.left = rect.left + window.scrollX + 10 + 'px';
}

function handleKeyDown(e) {
    const items = autocomplete.querySelectorAll('.autocomplete-item');
    if (autocomplete.classList.contains('hidden') || !items.length) return;

    if (e.key === 'ArrowDown') {
        e.preventDefault();
        items[selectedIndex].classList.remove('autocomplete-selected');
        selectedIndex = (selectedIndex + 1) % items.length;
        items[selectedIndex].classList.add('autocomplete-selected');
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        items[selectedIndex].classList.remove('autocomplete-selected');
        selectedIndex = (selectedIndex - 1 + items.length) % items.length;
        items[selectedIndex].classList.add('autocomplete-selected');
    } else if (e.key === 'Enter' || e.key === 'Tab') {
        e.preventDefault();
        insertSnippet(items[selectedIndex].dataset.code);
    }
}

function insertSnippet(code) {
    const cursorPos = textarea.selectionStart;
    const text = textarea.value;
    const words = text.slice(0, cursorPos).split(/\s|[\(\){};]+/);
    const lastWord = words[words.length - 1];
    const startPos = cursorPos - lastWord.length;

    textarea.value = text.slice(0, startPos) + code + text.slice(cursorPos);
    textarea.selectionStart = textarea.selectionEnd = startPos + code.length;
    autocomplete.classList.add('hidden');
}

function downloadPHPZip() {
    const phpCode = document.getElementById('phpCode').value;
    document.getElementById('dl_php').value = phpCode; // set hidden input
    document.getElementById('downloadForm').submit();   // submit form
}

</script>

</body>
</html>
