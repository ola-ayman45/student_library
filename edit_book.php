<?php
require_once 'config.php';

// حماية الصفحة: التأكد من صلاحية المسؤول (Admin)
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$msg = '';
$msg_type = 'success';
$book_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// 1. جلب بيانات الكتاب الحالي (Select)
$stmt = $pdo->prepare('SELECT * FROM books WHERE id = ?');
$stmt->execute([$book_id]);
$book = $stmt->fetch();

if (!$book) {
    die("عذراً، الكتاب غير موجود في النظام.");
}

// جلب قائمة التصنيفات الأكاديمية لربطها ديناميكياً
$categories = $pdo->query('SELECT * FROM categories')->fetchAll();

// 2. معالجة عملية التحديث عند إرسال النموذج (Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $author = isset($_POST['author']) ? trim($_POST['author']) : '';
    $category_id = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;
    $status = isset($_POST['status']) ? trim($_POST['status']) : 'available';

    if (empty($title) || empty($author)) {
        $msg = "خطأ: لا يمكن ترك حقول العنوان أو المؤلف فارغة.";
        $msg_type = 'danger';
    } else {
        try {
            // تنفيذ التعديل الآمن المطور ليشمل التصنيفات والحالة المتوافقة
            $updateStmt = $pdo->prepare('UPDATE books SET title = ?, author = ?, category_id = ?, status = ? WHERE id = ?');
            $updateStmt->execute([$title, $author, $category_id, $status, $book_id]);
            
            // التوجيه مباشرة للوحة التحكم مع إشعار النجاح لراحة المستخدم
            header('Location: dashboard.php?msg=updated');
            exit;
        } catch (\PDOException $e) {
            $msg = "خطأ في تحديث البيانات: " . $e->getMessage();
            $msg_type = 'danger';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تعديل كتاب | لوحة المسؤول</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Readex+Pro:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body { background-color: #f1f3f5; padding: 60px 0; font-family: 'Cairo', 'Readex Pro', sans-serif; }
        .edit-card { max-width: 650px; margin: 0 auto; background: #fff; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); border: none; }
        .btn-primary { background-color: #0d6efd; border: none; }
        .btn-primary:hover { background-color: #0b5ed7; }
    </style>
</head>
<body>

<div class="container">
    <div class="card edit-card p-5">
        <h3 class="mb-2 text-center text-primary fw-bold">تعديل بيانات الكتاب الأكاديمي</h3>
        <p class="text-muted text-center mb-4">يمكنك تحديث معلومات هذا الكتاب وإجراء التغييرات المطلوبة</p>
        
        <?php if(!empty($msg)): ?>
            <div class="alert alert-<?= $msg_type ?> alert-dismissible fade show" role="alert" id="statusMsg">
                <?= htmlspecialchars($msg) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="edit_book.php?id=<?= $book_id ?>" onsubmit="return validateEditForm()">
            <div class="mb-3">
                <label class="form-label fw-bold">عنوان الكتاب المحدث <span class="text-danger">*</span></label>
                <input type="text" id="bookTitle" name="title" class="form-control py-2" value="<?= htmlspecialchars($book['title']) ?>" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-bold">اسم المؤلف <span class="text-danger">*</span></label>
                <input type="text" id="bookAuthor" name="author" class="form-control py-2" value="<?= htmlspecialchars($book['author']) ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">التصنيف الأكاديمي</label>
                <select name="category_id" class="form-select py-2">
                    <option value="">عام / غير مصنف</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $cat['id'] == $book['category_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="mb-4">
                <label class="form-label fw-bold">حالة توفر الكتاب بالنظام</label>
                <select name="status" class="form-select py-2">
                    <option value="available" <?= $book['status'] === 'available' ? 'selected' : '' ?>>متوفر للتحميل المباشر</option>
                    <option value="borrowed" <?= $book['status'] === 'borrowed' ? 'selected' : '' ?>>مستعار حالياً</option>
                </select>
            </div>
            
            <div class="d-flex gap-3 pt-2">
                <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">تحديث البيانات الآن 💾</button>
                <a href="dashboard.php" class="btn btn-secondary w-100 py-2">إلغاء والعودة</a>
            </div>
        </form>
    </div>
</div>

<script>
function validateEditForm() {
    let title = document.getElementById('bookTitle').value.trim();
    let author = document.getElementById('bookAuthor').value.trim();
    if(title === "" || author === "") {
        alert("تنبيه: حقول النص لا يمكن أن تكون فارغة أو تحتوي على مسافات فقط.");
        return false;
    }
    return true;
}
</script>
</body>
</html>