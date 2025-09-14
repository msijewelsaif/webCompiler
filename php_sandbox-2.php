<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['code'])) {
    $code = $_POST['code'];

    // Disable dangerous functions
    $disable_funcs = 'exec,passthru,shell_exec,system,proc_open,popen,curl_exec,curl_multi_exec,parse_ini_file,show_source';
    ini_set('disable_functions', $disable_funcs);

    // Start output buffering
    ob_start();
    // echo html_entity_decode($code);
    try {
        eval("<?php" . $code); // Execute submitted PHP code
    } catch (Throwable $e) {
        echo "Error: " . htmlspecialchars($e->getMessage());
    }
    $output = ob_get_clean();

    // Convert special characters except <br> for HTML output
    $output = htmlspecialchars($output, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    // Convert newlines to <br> for HTML
    echo nl2br($output);
} else {
    echo "No PHP code received.";
}
