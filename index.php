<?php
session_start();
if (!empty($_SESSION['user'])) {
  header('Location: editor.php');
  exit;
}
header('Location: login.php');
exit;
