<?php
require_once 'config.php';

// بدء الجلسة إذا لم تكن مفعلة مسبقاً في ملف الإعدادات
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. التحقق من المدخلات (Validation)
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password']);

    if (empty($username) || empty($password)) {
        $error = "الرجاء تعبئة جميع الحقول المطلوبة.";
    } else {
        // 2. الاستعلام الآمن لمنع ثغرات الحقن SQL Injection
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        // 3. التحقق من التشفير الآمن لكلمة المرور (Password Hashing) 
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            
            // توجيه المستخدم حسب الصلاحية
            if ($user['role'] === 'admin') {
                header('Location: dashboard.php');
            } else {
                header('Location: student_dashboard.php');
            }
            exit;
        } else {
            $error = "اسم المستخدم أو كلمة المرور غير صحيحة.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تسجيل الدخول | مكتبة الطالب</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .login-container { max-width: 450px; margin-top: 100px; }
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .btn-primary { background-color: #0d6efd; border: none; }
    </style>
</head>
<body>

<div class="container login-container">
    <div class="card p-4">
        <h3 class="text-center mb-4">تسجيل الدخول للمكتبة الرقمية</h3>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger" id="errorAlert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form id="loginForm" method="POST" action="login.php" onsubmit="return validateForm()">
            <div class="mb-3">
                <label for="username" class="form-label">اسم المستخدم</label>
                <input type="text" name="username" id="username" class="form-control" placeholder="أدخل اسم المستخدم">
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">كلمة المرور</label>
                <input type="password" name="password" id="password" class="form-control" placeholder="أدخل كلمة المرور">
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2">دخول</button>
        </form>
    </div>
</div>

<script>
function validateForm() {
    let username = document.getElementById('username').value.trim();
    let idPass = document.getElementById('password').value.trim();
    
    if(username === "" || idPass === "") {
        alert("تنبيه: لا يمكن ترك الحقول فارغة.");
        return false;
    }
    return true;
}
</script>
</body>
</html>