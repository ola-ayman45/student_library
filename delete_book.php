<?php
require_once 'config.php';

// 1. حماية الأمان والتحقق من الصلاحيات: الحذف متاح للمسؤول (Admin) فقط
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    // توجيه للوحة التحكم مع إشارة خطأ الصلاحيات
    header('Location: dashboard.php?msg=unauthorized');
    exit;
}

// 2. التحقق من إرسال معرف الكتاب (ID) عبر رابط GET أو من خلال الجدول
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $book_id = intval($_GET['id']); // تحويل القيمة لرقم صحيح لزيادة الأمان

    try {
        // 3. تنفيذ استعلام الحذف الآمن (Delete) لمنع ثغرات الحقن
        $stmt = $pdo->prepare("DELETE FROM books WHERE id = ?");
        $stmt->execute([$book_id]);

        // التحقق مما إذا كان الكتاب موجوداً بالفعل وتم حذفه
        if ($stmt->rowCount() > 0) {
            // نجاح الحذف -> التوجيه للوحة التحكم مع إشعار النجاح المعتمد
            header('Location: dashboard.php?msg=deleted');
            exit;
        } else {
            // المعرف غير موجود في الجدول
            header('Location: dashboard.php?msg=not_found');
            exit;
        }

    } catch (PDOException $e) {
        // في حال حدوث خطأ متعلق بالقيود (مثل ارتباط الكتاب بسجلات استعارة نشطة في جداول أخرى)
        header('Location: dashboard.php?msg=db_constraint');
        exit;
    }
} else {
    // إذا تم الدخول للصفحة مباشرة بدون إرسال ID كتاب
    header('Location: dashboard.php');
    exit;
}
?>