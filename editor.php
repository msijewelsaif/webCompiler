<?php
session_start();
include("config.php");
if (empty($_SESSION['user'])) { header('Location: login.php'); exit; }
$user = $_SESSION['user'];

// Fetch user's submissions and remarks
$user_id = $user['id'];
$submissions_sql = "SELECT * FROM submissions WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($submissions_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$submissions_result = $stmt->get_result();

$remarks_sql = "
    SELECT r.remark_text, r.created_at, s.title, s.id as submission_id, a.name as admin_name
    FROM remarks r
    JOIN submissions s ON r.submission_id = s.id
    JOIN admins a ON r.admin_id = a.id
    WHERE s.user_id = ?
    ORDER BY r.created_at DESC
";
$remarks_stmt = $conn->prepare($remarks_sql);
$remarks_stmt->bind_param("i", $user_id);
$remarks_stmt->execute();
$remarks_result = $remarks_stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Editor — Web Compiler</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;500&display=swap" rel="stylesheet">
<script src="snippets.js"></script>
<style>
body { background: radial-gradient(circle at top, #1e293b, #0f172a); font-family: 'Fira Code', monospace; color: #f8fafc; }
.glass { background: rgba(30, 41, 59, 0.75); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.07); border-radius: 12px; }
textarea { font-family: 'Fira Code', monospace; font-size: 1rem; line-height: 1.5; resize: vertical; min-height: 280px; width: 100%; padding: 1rem; color: #f8fafc; background: #111827; border: 1px solid #374151; border-radius: 12px; box-shadow: inset 0 0 10px #000000aa; transition: border 0.3s ease; }
textarea:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 15px #3b82f6; background: #1e293b; }
iframe { background: white; border-radius: 12px; border: 1px solid #374151; box-shadow: 0 0 15px #00000033; }
#modalBackdrop { background: rgba(0,0,0,0.75); }
.scrollbar::-webkit-scrollbar { width: 6px; }
.scrollbar::-webkit-scrollbar-track { background: transparent; }
.scrollbar::-webkit-scrollbar-thumb { background-color: #3b82f6; border-radius: 3px; }

.autocomplete-dropdown { position: absolute; z-index: 50; background: #1f2937; border: 1px solid #374151; border-radius: 8px; max-height: 200px; overflow-y: auto; font-family: 'Fira Code'; }
.autocomplete-dropdown div { padding: 6px 10px; cursor: pointer; }
.autocomplete-dropdown div:hover, .autocomplete-dropdown .selected { background: #3b82f6; color: white; }
</style>
</head>
<body class="flex flex-col min-h-screen">

<!-- Navbar -->
<nav class="w-full glass border-b border-neutral-700 shadow-sm">
  <div class="max-w-7xl mx-auto px-6 py-3 flex items-center justify-between">
    <a href="editor.php" class="font-bold text-2xl flex items-center gap-2">
      <span class="text-blue-400">💻</span> Web Compiler
    </a>
    <div class="flex items-center gap-3">
      <?php if ($user['role'] === 'admin'): ?>
        <a href="admin/dashboard.php" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg shadow-md transition">Admin</a>
      <?php endif; ?>
      <a href="phpeditor.php" class="px-4 py-2 bg-cyan-600 hover:bg-cyan-500 text-white rounded-lg shadow-md flex items-center gap-2 transition">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 18l6-6-6-6M8 6l-6 6 6 6"/>
        </svg>
        PHP Editor
      </a>
      <span class="text-sm hidden sm:inline">Hello, <?= htmlspecialchars($user['name']) ?></span>
      <a href="logout.php" class="p-2 bg-red-600 hover:bg-red-500 rounded-full flex items-center justify-center transition">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h6a2 2 0 012 2v1"/>
        </svg>
      </a>
    </div>
  </div>
</nav>

<!-- Main Content -->
<div class="flex-1 flex justify-center py-6 px-2 sm:px-4">
  <div class="w-full max-w-8xl grid grid-cols-1 lg:grid-cols-[1.2fr_2fr] gap-6">

    <!-- Editor Section -->
    <div class="space-y-6">
      <?php
      $sections = [
        ['id' => 'html', 'label' => 'HTML', 'color' => 'text-orange-400'],
        ['id' => 'css', 'label' => 'CSS', 'color' => 'text-blue-400'],
        ['id' => 'js', 'label' => 'JavaScript', 'color' => 'text-yellow-400']
      ];
      foreach ($sections as $sec): ?>
      <div class="bg-gray-800 border border-gray-700 p-6 w-full min-h-[400px] relative">
        <div class="flex items-center justify-between mb-3">
          <h2 class="font-semibold <?= $sec['color'] ?> text-lg"><?= $sec['label'] ?></h2>
          <button id="clear<?= ucfirst($sec['id']) ?>" class="text-xs px-3 py-1 bg-gray-700 hover:bg-gray-600 transition">Clear</button>
        </div>
        <textarea id="<?= $sec['id'] ?>Code" spellcheck="false" placeholder="Write <?= $sec['label'] ?> code here..."
        class="w-full min-h-[300px] p-4 bg-gray-900 text-gray-100 border border-gray-700 focus:outline-none focus:border-blue-600 focus:ring-1 focus:ring-blue-600 resize-y font-mono"></textarea>
      </div>
      <?php endforeach; ?>

      <!-- Action Buttons -->
      <div class="flex flex-wrap gap-3">
        <button onclick="runCode()" class="flex-1 px-5 py-3 bg-blue-600 hover:bg-blue-500 rounded-lg shadow-lg transition font-semibold text-lg">Run ▶</button>
        <button onclick="downloadZip()" class="flex-1 px-5 py-3 bg-indigo-600 hover:bg-indigo-500 rounded-lg shadow-lg transition font-semibold text-lg">Download ZIP</button>

        <button onclick="openSubmitModal()" class="flex-1 px-5 py-3 bg-emerald-600 hover:bg-emerald-500 rounded-lg shadow-lg transition font-semibold text-lg">Submit Assignment</button>
      </div>

      <!-- Remarks Section -->
      <div class="glass rounded-2xl border border-neutral-700 p-4 shadow-lg mt-6 max-h-[500px] overflow-y-auto scrollbar">
        <h2 class="text-xl font-semibold mb-4 text-blue-400">Your Remarks</h2>
        <?php if ($remarks_result->num_rows): ?>
        <ul class="space-y-3">
          <?php while($r = $remarks_result->fetch_assoc()): ?>
          <li class="p-3 rounded-lg bg-neutral-800 border border-neutral-700 shadow-sm">
            <div class="flex justify-between text-sm text-gray-300 mb-1">
              <span><?= htmlspecialchars($r['title']) ?></span>
              <span><?= date('d M Y H:i', strtotime($r['created_at'])) ?></span>
            </div>
            <p class="text-white"><?= nl2br(htmlspecialchars($r['remark_text'])) ?></p>
            <div class="text-xs mt-1 text-gray-400">By: <?= htmlspecialchars($r['admin_name']) ?></div>
          </li>
          <?php endwhile; ?>
        </ul>
        <?php else: ?>
        <p class="text-gray-400">No remarks yet.</p>
        <?php endif; ?>
      </div>

    </div>

    <!-- Output / Preview Section -->
    <div class="glass rounded-2xl border border-neutral-700 overflow-hidden shadow-lg flex flex-col">
      <iframe id="output" class="flex-1 min-h-[720px]" title="Preview"></iframe>
    </div>

  </div>
</div>

<!-- Modal -->
<div id="modalBackdrop" class="fixed inset-0 hidden items-center justify-center z-50">
  <div class="bg-neutral-800 rounded-xl p-6 max-w-md w-full shadow-xl glass">
    <h3 class="text-xl font-semibold mb-4">Submit Assignment</h3>
    <label for="assignmentTitle" class="block mb-2 font-medium">Assignment Title</label>
    <input id="assignmentTitle" type="text" placeholder="Enter assignment title"
    class="w-full px-4 py-3 rounded-lg bg-neutral-900 border border-neutral-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 mb-6 text-white" />
    <div class="flex justify-end gap-3">
      <button onclick="submitAssignment()" class="bg-emerald-600 hover:bg-emerald-500 px-5 py-2 rounded-lg font-semibold shadow-lg transition">Submit</button>
      <button onclick="closeSubmitModal()" class="bg-red-600 hover:bg-red-500 px-5 py-2 rounded-lg font-semibold shadow-lg transition">Cancel</button>
    </div>
  </div>
</div>

<!-- Hidden Form for Submission -->
<form id="submitForm" action="submit.php" method="POST" style="display:none;">
  <input type="hidden" name="title" id="sub_title">
  <input type="hidden" name="html" id="sub_html">
  <input type="hidden" name="css" id="sub_css">
  <input type="hidden" name="js" id="sub_js">
</form>

<script src="snippets.js"></script>
<script src="app.js"></script>
<script>
// Clear buttons
document.getElementById('clearHtml').onclick = () => document.getElementById('htmlCode').value = '';
document.getElementById('clearCss').onclick  = () => document.getElementById('cssCode').value  = '';
document.getElementById('clearJs').onclick   = () => document.getElementById('jsCode').value   = '';

// Modal controls
const modalBackdrop = document.getElementById('modalBackdrop');
function openSubmitModal() { 
    modalBackdrop.classList.remove('hidden'); 
    modalBackdrop.classList.add('flex'); 
    document.getElementById('assignmentTitle').focus(); 
}
function closeSubmitModal() { 
    modalBackdrop.classList.add('hidden'); 
    modalBackdrop.classList.remove('flex'); 
    document.getElementById('assignmentTitle').value = ''; 
}

// Submit assignment
function submitAssignment() {
    const title = document.getElementById('assignmentTitle').value.trim();
    if (!title) { alert('Please enter an assignment title'); return; }
    document.getElementById('sub_title').value = title;
    document.getElementById('sub_html').value = document.getElementById('htmlCode').value;
    document.getElementById('sub_css').value = document.getElementById('cssCode').value;
    document.getElementById('sub_js').value = document.getElementById('jsCode').value;
    document.getElementById('submitForm').submit();
}

// Autocomplete function
function enableAutocomplete(textarea, type) {
  const dropdown = document.createElement('div');
  dropdown.className = 'autocomplete-dropdown hidden';
  document.body.appendChild(dropdown);

  textarea.addEventListener('input', () => {
    const cursor = textarea.selectionStart;
    const val = textarea.value.slice(0, cursor);
    const wordMatch = val.match(/[\w-]+$/);
    if (!wordMatch) { dropdown.classList.add('hidden'); return; }
    const word = wordMatch[0];
    const matches = snippets[type].filter(s => s.label.startsWith(word));
    if (!matches.length) { dropdown.classList.add('hidden'); return; }

    dropdown.innerHTML = matches.map(m => `<div>${m.label}</div>`).join('');
    dropdown.classList.remove('hidden');

    const rect = textarea.getBoundingClientRect();
    dropdown.style.top = rect.top + window.scrollY + textarea.offsetHeight + 'px';
    dropdown.style.left = rect.left + window.scrollX + 'px';

    dropdown.querySelectorAll('div').forEach((el, idx) => {
      el.onclick = () => {
        const before = val.slice(0, val.length - word.length);
        const after = textarea.value.slice(cursor);
        textarea.value = before + matches[idx].code + after;
        textarea.focus();
        textarea.setSelectionRange(before.length + matches[idx].code.length, before.length + matches[idx].code.length);
        dropdown.classList.add('hidden');
      };
    });
  });

  document.addEventListener('click', (e) => {
    if (!dropdown.contains(e.target) && e.target !== textarea) dropdown.classList.add('hidden');
  });
}

// Apply autocomplete
enableAutocomplete(document.getElementById('htmlCode'), 'html');
enableAutocomplete(document.getElementById('cssCode'), 'css');
enableAutocomplete(document.getElementById('jsCode'), 'js');

function downloadZip() {
    const html = document.getElementById('htmlCode').value;
    const css  = document.getElementById('cssCode').value;
    const js   = document.getElementById('jsCode').value;

    const title = prompt("Enter a filename for your ZIP:", "project");
    if (!title) return;

    // Send data to PHP for ZIP creation
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'download_zip.php';

    const inputs = [
        { name: 'title', value: title },
        { name: 'html', value: html },
        { name: 'css', value: css },
        { name: 'js', value: js }
    ];

    inputs.forEach(i => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = i.name;
        input.value = i.value;
        form.appendChild(input);
    });

    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
}

</script>
</body>
</html>
