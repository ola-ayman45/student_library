<?php
require_once 'config.php';

// 1. التحقق من صلاحية المستخدم الأمني (الأدوار)
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$msg = '';
$msg_type = 'info'; 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $author = isset($_POST['author']) ? trim($_POST['author']) : '';
    $category_id = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;
    
    // عملية رفع ملف الكتاب البسيطة والآمنة
    $target_dir = "uploads/";
    if (!is_dir($target_dir)) { 
        mkdir($target_dir, 0777, true); 
    }
    
    if (empty($title) || empty($author) || empty($_FILES["book_file"]["name"])) {
        $msg = "خطأ: يرجى إدخال جميع الحقول الإلزامية.";
        $msg_type = 'danger';
    } else {
        $file_name = time() . '_' . basename($_FILES["book_file"]["name"]);
        $target_file = $target_dir . $file_name;
        $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // التحقق الأمني من نوع الملف ليكون PDF فقط لحماية السيرفر
        if ($file_type !== 'pdf') {
            $msg = "خطأ: مسموح فقط برفع ملفات بصيغة PDF الأكاديمية.";
            $msg_type = 'danger';
        } else {
            if (move_uploaded_file($_FILES["book_file"]["tmp_name"], $target_file)) {
                try {
                    // إدخال البيانات الآمن مع PDO (Insert)
                    $stmt = $pdo->prepare('INSERT INTO books (title, author, category_id, file_path, status) VALUES (?, ?, ?, ?, \'available\')');
                    $stmt->execute([$title, $author, $category_id, $target_file]);
                    
                    $msg = "تمت إضافة الكتاب بنجاح للنظام الفعلي وإتاحته للطلاب. 🎉";
                    $msg_type = 'success';
                } catch (\PDOException $e) {
                    $msg = "خطأ في قاعدة البيانات: " . $e->getMessage();
                    $msg_type = 'danger';
                }
            } else {
                $msg = "حدث خطأ أثناء رفع الملف للخادم.";
                $msg_type = 'danger';
            }
        }
    }
}

// جلب التصنيفات المتاحة للقائمة المنسدلة
$categories = $pdo->query('SELECT * FROM categories')->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إضافة كتاب | لوحة المسؤول</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Readex+Pro:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body { background-color: #f1f3f5; font-family: 'Cairo', 'Readex Pro', sans-serif; padding: 60px 0; }
        .form-card { max-width: 650px; margin: 0 auto; background: white; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); border: none; }
        .btn-success { background-color: #198754; border: none; }
        .btn-success:hover { background-color: #157347; }
    </style>
</head>
<body>

<div class="container">
    <div class="card form-card p-5">
        <h3 class="mb-2 text-center text-primary fw-bold">إضافة كتاب أكاديمي جديد</h3>
        <p class="text-muted text-center mb-4">يرجى تعبئة الحقول التالية لإتاحة الكتاب في منصة الطلاب</p>
        
        <?php if(!empty($msg)): ?>
            <div class="alert alert-<?= $msg_type ?> alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($msg) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="add_book.php" enctype="multipart/form-data">
            <div class="mb-3">
                <label class="form-label fw-bold">عنوان الكتاب <span class="text-danger">*</span></label>
                <input type="text" name="title" class="form-control py-2" placeholder="مثال: أساسيات نظم المعلومات الإدارية" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-bold">المؤلف / الكاتب <span class="text-danger">*</span></label>
                <input type="text" name="author" class="form-control py-2" placeholder="أدخل اسم المؤلف الثنائي أو الثلاثي" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-bold">التصنيف الأكاديمي</label>
                <select name="category_id" class="form-select py-2">
                    <option value="">عام / غير مصنف</option>
                    <?php foreach($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="mb-4">
                <label class="form-label fw-bold">ملف الكتاب الإلكتروني (PDF) <span class="text-danger">*</span></label>
                <input type="file" name="book_file" class="form-control py-2" accept=".pdf" required>
                <div class="form-text text-muted">يرجى رفع ملفات بصيغة PDF فقط لضمان سلامة وحماية النظام الأكاديمي.</div>
            </div>
            
            <div class="d-flex gap-3 pt-2">
                <button type="submit" class="btn btn-success w-100 py-2 fw-bold">حفظ وإدخل البيانات 💾</button>
                <a href="dashboard.php" class="btn btn-secondary w-100 py-2">العودة للوحة التحكم</a>
            </div>
        </form>
    </div>
</div>

</body>
</html>