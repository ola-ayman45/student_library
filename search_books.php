<?php
require_once 'config.php';

// حماية الصفحة: التأكد من أن المستخدم مسجل دخوله
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$search_query = '';
$books = [];

// التحقق مما إذا كان هناك طلب بحث مرسل
if (isset($_GET['search'])) {
    $search_query = trim($_GET['search']);
}

if (!empty($search_query)) {
    // استعلام آمن باستخدام Prepared Statements للبحث بـ جزء من النص لمنع SQL Injection
    $stmt = $pdo->prepare("SELECT b.*, c.name as category_name 
                           FROM books b 
                           LEFT JOIN categories c ON b.category_id = c.id 
                           WHERE b.title LIKE :search OR b.author LIKE :search");
    $stmt->execute(['search' => '%' . $search_query . '%']);
    $books = $stmt->fetchAll();
} else {
    // إذا لم يكن هناك بحث، يتم عرض جميع الكتب (Select الكل)
    $stmt = $pdo->query("SELECT b.*, c.name as category_name FROM books b LEFT JOIN categories c ON b.category_id = c.id");
    $books = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>الاستعلام عن الكتب | نظام المكتبة</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', Tahoma, sans-serif; padding-top: 30px; }
        .search-card { background: white; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .table-container { background: white; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); padding: 20px; }
        .table th { background-color: #0d6efd; color: white; }
    </style>
</head>
<body>

<div class="container">
    <div class="search-card p-4 mb-4">
        <h4 class="text-primary mb-3">🔍 شاشة الاستعلام عن الكتب الأكاديمية</h4>
        <form method="GET" action="search_books.php" class="row g-3">
            <div class="col-md-9">
                <input type="text" name="search" class="form-control form-control-lg" 
                       placeholder="ادخلي عنوان الكتاب أو اسم المؤلف للبحث..." 
                       value="<?= htmlspecialchars($search_query) ?>">
            </div>
            <div class="col-md-3 d-grid">
                <button type="submit" class="btn btn-primary btn-lg fw-bold">ابدأ الاستعلام</button>
            </div>
        </form>
        <?php if (!empty($search_query)): ?>
            <div class="mt-2 text-muted small">
                نتائج البحث عن: "<strong><?= htmlspecialchars($search_query) ?></strong>" 
                | <a href="search_books.php" class="text-decoration-none text-danger">إعادة تعيين</a>
            </div>
        <?php endif; ?>
    </div>

    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-success">🗑️ تم حذف الكتاب من قاعدة البيانات بنجاح.</div>
    <?php endif; ?>
    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger">❌ عذراً، حدث خطأ أثناء محاولة الحذف أو ليس لديك صلاحية.</div>
    <?php endif; ?>

    <div class="table-container">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="m-0 fw-bold text-dark">📋 قائمة الكتب المتاحة بالنظام</h5>
            <a href="dashboard.php" class="btn btn-sm btn-outline-secondary">العودة للوحة التحكم</a>
        </div>
        
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>رقم الكتاب</th>
                        <th>عنوان الكتاب</th>
                        <th>المؤلف</th>
                        <th>التصنيف</th>
                        <th>الحالة</th>
                        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                            <th class="text-center">إجراءات الإدارة (CRUD)</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($books) > 0): ?>
                        <?php foreach ($books as $book): ?>
                            <tr>
                                <td class="fw-bold">#<?= $book['id'] ?></td>
                                <td><?= htmlspecialchars($book['title']) ?></td>
                                <td><?= htmlspecialchars($book['author']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($book['category_name'] ?? 'عام') ?></span></td>
                                <td>
                                    <?php if ($book['status'] === 'available'): ?>
                                        <span class="badge bg-success">متوفر للتحميل</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">مستعار</span>
                                    <?php endif; ?>
                                </td>
                                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                                    <td class="text-center">
                                        <a href="edit_book.php?id=<?= $book['id'] ?>" class="btn btn-sm btn-info text-white me-1">تعديل</a>
                                        <a href="delete_book.php?id=<?= $book['id'] ?>" 
                                           class="btn btn-sm btn-danger" 
                                           onclick="return confirm('هل أنتِ متأكدة تماماً من رغبتكِ في حذف هذا الكتاب نهائياً من السيرفر؟');">
                                            حذف
                                        </a>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">لا توجد كتب مطابقة لخيارات الاستعلام الحالية.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>