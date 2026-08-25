<?php
require_once 'config.php';

// 1. التحقق من صلاحية المستخدم الأمني (الأدوار)
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// 2. تنفيذ عملية حذف كتاب (Delete)
if (isset($_GET['delete_book'])) {
    $book_id = intval($_GET['delete_book']);
    $stmt = $pdo->prepare('DELETE FROM books WHERE id = ?');
    $stmt->execute([$book_id]);
    header('Location: dashboard.php?msg=deleted');
    exit;
}

// 3. آلية ميزة البحث الذكي (Search)
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

if (!empty($search)) {
    // استعلام آمن مدعوم بـ PreparedStatement للبحث عن اسم الكتاب أو المؤلف
    $booksStmt = $pdo->prepare('SELECT b.*, c.name as category_name FROM books b LEFT JOIN categories c ON b.category_id = c.id WHERE b.title LIKE ? OR b.author LIKE ?');
    $booksStmt->execute(["%$search%", "%$search%"]);
} else {
    // استعلام القراءة العادي في حال عدم وجود بحث
    $booksStmt = $pdo->query('SELECT b.*, c.name as category_name FROM books b LEFT JOIN categories c ON b.category_id = c.id');
}
$books = $booksStmt->fetchAll();

// 4. جلب إحصائيات سريعة للوحة التحكم
$totalBooks = $pdo->query('SELECT COUNT(*) FROM books')->fetchColumn();
$totalUsers = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalRequests = $pdo->query('SELECT COUNT(*) FROM borrow_requests')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>لوحة التحكم | إدارة المكتبة</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Readex+Pro:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body { background-color: #f1f3f5; font-family: 'Cairo', 'Readex Pro', sans-serif; }
        .sidebar { height: 100vh; background-color: #212529; color: white; position: fixed; right: 0; top: 0; width: 250px; padding-top: 20px; z-index: 1000; }
        .sidebar a { color: rgba(255,255,255,0.8); text-decoration: none; display: block; padding: 12px 20px; transition: all 0.3s ease; }
        .sidebar a:hover { background-color: #343a40; color: white; padding-right: 25px; }
        .main-content { margin-right: 250px; padding: 30px; }
        .card-stat { border: none; border-radius: 10px; color: white; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
    </style>
</head>
<body>

<div class="sidebar">
    <h4 class="text-center mb-4 pb-2 border-bottom border-secondary">مكتبة الطالب الأكاديمية</h4>
    <a href="dashboard.php" class="bg-dark text-white">📊 لوحة التحكم الرئيسة</a>
    <a href="add_book.php">➕ إضافة كتاب جديد</a>
    <a href="logout.php" class="text-danger mt-5">🚪 تسجيل الخروج</a>
</div>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>أهلاً بك يا مدير النظام: (<span class="text-primary"><?= htmlspecialchars($_SESSION['username']) ?></span>) 👋</h2>
    </div>

    <div class="row mb-5">
        <div class="col-md-4">
            <div class="card p-4 card-stat bg-primary">
                <h5>إجمالي الكتب المتاحة</h5>
                <h2><?= $totalBooks ?> كتب</h2>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-4 card-stat bg-success">
                <h5>الطلاب المسجلين</h5>
                <h2><?= $totalUsers ?> طلاب</h2>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-4 card-stat bg-warning text-dark">
                <h5>طلبات الاستعارة النشطة</h5>
                <h2><?= $totalRequests ?> طلبات</h2>
            </div>
        </div>
    </div>

    <div class="card p-4 shadow-sm border-0">
        <div class="row mb-4 align-items-center">
            <div class="col-md-6">
                <h4 class="mb-0">إدارة الجداول الحالية والكتب المرفوعة</h4>
            </div>
            <div class="col-md-6">
                <form method="GET" action="dashboard.php" class="d-flex gap-2">
                    <input type="text" name="search" class="form-control" placeholder="ابحث عن كتاب أو مؤلف..." value="<?= htmlspecialchars($search) ?>">
                    <button type="submit" class="btn btn-primary px-4">بحث</button>
                    <?php if (!empty($search)): ?>
                        <a href="dashboard.php" class="btn btn-secondary">إلغاء</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
        
        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                تم حذف الكتاب بنجاح من قاعدة البيانات.
            </div>
        <?php endif; ?>
        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'updated'): ?>
            <div class="alert alert-info alert-dismissible fade show" role="alert">
                تم تحديث بيانات الكتاب بنجاح.
            </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>المعرف</th>
                        <th>عنوان الكتاب</th>
                        <th>المؤلف</th>
                        <th>التصنيف الأكاديمي</th>
                        <th>الحالة</th>
                        <th>العمليات الإدارية</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($books)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">لا توجد نتائج تطابق بحثك أو لا توجد كتب حالياً.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($books as $book): ?>
                        <tr>
                            <td><?= $book['id'] ?></td>
                            <td><strong><?= htmlspecialchars($book['title']) ?></strong></td>
                            <td><?= htmlspecialchars($book['author']) ?></td>
                            <td><span class="badge bg-secondary"><?= htmlspecialchars($book['category_name'] ?? 'عام') ?></span></td>
                            <td>
                                <span class="badge <?= $book['status'] === 'available' ? 'bg-success' : 'bg-danger' ?>">
                                    <?= $book['status'] === 'available' ? 'متوفر للتحميل' : 'مستعار حالياً' ?>
                                </span>
                            </td>
                            <td>
                                <a href="edit_book.php?id=<?= $book['id'] ?>" class="btn btn-sm btn-info text-white me-1">تعديل</a>
                                <a href="dashboard.php?delete_book=<?= $book['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirmDelete('<?= htmlspecialchars($book['title'], ENT_QUOTES) ?>')">حذف</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function confirmDelete(title) {
    return confirm(`هل أنت متأكد تماماً من رغبتك في حذف كتاب: "${title}" نهائياً؟`);
}
</script>
</body>
</html>