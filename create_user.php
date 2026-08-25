<?php
require_once 'config.php';

// البيانات المراد اعتمادها في النظام
$username = 'admin';
$email    = 'admin@example.com';
$password = 'admin123'; // كلمة المرور الصافية التي ستكتبينها في صفحة الدخول
$role     = 'admin';

// تشفير كلمة المرور بشكل آمن (Password Hashing)
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

try {
    // 1. الفحص أولاً إذا كان اسم المستخدم موجوداً مسبقاً
    $checkStmt = $pdo->prepare('SELECT id FROM users WHERE username = ?');
    $checkStmt->execute([$username]);
    $existingUser = $checkStmt->fetch();

    if ($existingUser) {
        // 2. إذا كان موجوداً، نقوم بتحديث كلمة مروره إلى النسخة المشفرة الآمنة
        $updateStmt = $pdo->prepare('UPDATE users SET password = ?, email = ?, role = ? WHERE username = ?');
        $updateStmt->execute([$hashed_password, $email, $role, $username]);
        echo "<h2 style='color: #0d6efd; text-align: center; margin-top: 50px;'>تم تحديث وتأمين حساب المسؤول الحالي بنجاح! 🔄 🎉</h2>";
    } else {
        // 3. إذا لم يكن موجوداً، نقوم بإدخاله كحساب جديد
        $insertStmt = $pdo->prepare('INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)');
        $insertStmt->execute([$username, $email, $hashed_password, $role]);
        echo "<h2 style='color: green; text-align: center; margin-top: 50px;'>تم إنشاء حساب المسؤول بنجاح! 🎉</h2>";
    }

    echo "<p style='text-align: center; font-size: 18px; font-family: sans-serif; margin-top: 20px;'>";
    echo "توجهي الآن إلى صفحة تسجيل الدخول واستخدمي الحساب التالي:<br><br>";
    echo "<b>اسم المستخدم:</b> <span style='color: red;'>admin</span><br>";
    echo "<b>كلمة المرور:</b> <span style='color: red;'>admin123</span></p>";

} catch (\PDOException $e) {
    echo "<h2 style='color: red; text-align: center; margin-top: 50px;'>خطأ غير متوقع في قاعدة البيانات</h2>";
    echo "<p style='text-align: center;'>" . $e->getMessage() . "</p>";
}
?>