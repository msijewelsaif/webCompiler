<?php
session_start();
if (empty($_SESSION['user'])) {
    echo "Session expired. Please log in.";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = $_POST['code'] ?? '';

    // Basic security: disable dangerous functions
    $blacklist = ['exec','shell_exec','system','passthru','popen','proc_open','file_put_contents','fopen','unlink','curl_exec'];
    foreach ($blacklist as $fn) {
        if (stripos($code, $fn) !== false) {
            echo "Error: usage of '$fn' is not allowed.";
            exit;
        }
    }

    // Save code to a temporary file
    $tmpFile = tempnam(sys_get_temp_dir(), 'php_') . '.php';
    file_put_contents($tmpFile, "<?php\n" . $code);

    // Run the PHP file and capture output
    ob_start();
    include($tmpFile);
    $output = ob_get_clean();

    // Delete temporary file
    unlink($tmpFile);

    echo $output;
}
?>
