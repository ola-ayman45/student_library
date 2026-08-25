<?php
require_once 'config.php';
$_SESSION = array(); // تصفية مصفوفة الجلسة تماماً [cite: 27, 148]
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    ); // تدمير الكوكيز الخاصة بـ Session [cite: 28, 148]
}
session_destroy();
header("Location: login.php");
exit;
?>