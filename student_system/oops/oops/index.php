<?php
// index.php (مستبدل بالكامل)
require_once __DIR__ . "/auth.php";
require_login();

require_once __DIR__ . "/class/DBController.php";
require_once __DIR__ . "/class/Student.php";
require_once __DIR__ . "/class/Attendance.php";

$db         = new DBController();
$studentObj = new Student();
$attObj     = new Attendance();

$role = current_role();
$user = current_user();

// معالجة عمليات الـ Admin فقط
if ($role === 'admin') {
    // إضافة طالب
    if (isset($_POST['action']) && $_POST['action'] === 'add_student') {
        $name        = trim($_POST['name'] ?? '');
        $roll_number = (int)($_POST['roll_number'] ?? 0);
        $dob         = trim($_POST['dob'] ?? '');
        $class       = trim($_POST['class'] ?? '');

        if ($name !== '' && $roll_number > 0 && $dob !== '' && $class !== '') {
            $studentObj->addStudent($name, $roll_number, $dob, $class);
        }
        header("Location: index.php#students");
        exit();
    }

    // تحديث طالب
    if (isset($_POST['action']) && $_POST['action'] === 'edit_student') {
        $id          = (int)($_POST['id'] ?? 0);
        $name        = trim($_POST['name'] ?? '');
        $roll_number = (int)($_POST['roll_number'] ?? 0);
        $dob         = trim($_POST['dob'] ?? '');
        $class       = trim($_POST['class'] ?? '');
        if ($id > 0 && $name !== '' && $roll_number > 0 && $dob !== '' && $class !== '') {
            $studentObj->editStudent($name, $roll_number, $dob, $class, $id);
        }
        header("Location: index.php#students");
        exit();
    }

    // حذف طالب
    if (isset($_GET['delete_student'])) {
        $id = (int)$_GET['delete_student'];
        if ($id > 0) {
            $studentObj->deleteStudent($id);
        }
        header("Location: index.php#students");
        exit();
    }

    // حفظ حضور يوم معين
    if (isset($_POST['action']) && $_POST['action'] === 'save_attendance') {
        $date = trim($_POST['attendance_date'] ?? '');
        if ($date !== '') {
            // احذف سجل نفس التاريخ أولًا ثم أعد الإدخال
            $attObj->deleteAttendanceByDate($date);
            $allStudents = $studentObj->getAllStudent();
            foreach ($allStudents as $stu) {
                $sid = (int)$stu['id'];
                // present[x] يجي 1 إذا مؤشّر
                $present = isset($_POST['present'][$sid]) ? 1 : 0;
                $absent  = $present ? 0 : 1;
                $attObj->addAttendance($date, $sid, $present, $absent);
            }
        }
        header("Location: index.php#attendance");
        exit();
    }
}

// بيانات العرض
$students      = $studentObj->getAllStudent();
$attendanceAll = $attObj->getAttendance();

$selectedDate = $_GET['date'] ?? date('Y-m-d');
$attendanceByDate = $attObj->getAttendanceByDate($selectedDate);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>نظام الحضور</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body{font-family:Tahoma,Arial;margin:24px}
.header{display:flex;gap:12px;align-items:center;justify-content:space-between;margin-bottom:16px}
.badge{padding:6px 10px;border-radius:999px;background:#eef}
.card{border:1px solid #ddd;border-radius:12px;padding:16px;margin-bottom:18px}
h2{margin:0 0 10px}
table{width:100%;border-collapse:collapse}
th,td{padding:10px;border-bottom:1px solid #eee;text-align:right}
input[type=text],input[type=number],input[type=date]{width:100%;padding:8px;border:1px solid #ccc;border-radius:8px}
button{padding:8px 14px;border:0;border-radius:8px;cursor:pointer}
.btn{background:#0d6efd;color:#fff}
.btn-danger{background:#dc3545;color:#fff}
.btn-secondary{background:#6c757d;color:#fff}
.grid{display:grid;gap:16px}
.grid-2{grid-template-columns:1fr 1fr}
.small{font-size:12px;color:#555}
a{color:#0d6efd;text-decoration:none}
a:hover{text-decoration:underline}
.actions a{margin-left:8px}
input[type=checkbox]{transform:scale(1.2)}
</style>
</head>
<body>

<div class="header">
  <div><h2>نظام الحضور</h2></div>
  <div>
    <span class="badge">مرحبا <?= htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>)</span>
    <a class="btn-secondary" style="padding:8px 10px;border-radius:8px;margin-right:10px" href="logout.php">تسجيل الخروج</a>
  </div>
</div>

<!-- عرض ملخّص الحضور لكل الأيام -->
<div id="attendance" class="card">
  <h3>ملخص الحضور حسب التاريخ</h3>
  <?php if ($attendanceAll): ?>
    <table>
      <thead>
        <tr><th>التاريخ</th><th>حاضر</th><th>غائب</th><th>عرض</th></tr>
      </thead>
      <tbody>
        <?php foreach ($attendanceAll as $row): ?>
          <tr>
            <td><?= htmlspecialchars($row['attendance_date'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= (int)$row['present'] ?></td>
            <td><?= (int)$row['absent'] ?></td>
            <td><a href="index.php?date=<?= urlencode($row['attendance_date']) ?>#bydate">عرض التفاصيل</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php else: ?>
    <p class="small">لا توجد سجلات حضور بعد.</p>
  <?php endif; ?>
</div>

<!-- عرض تفصيلي للحضور ليوم محدد (مرئي للجميع) -->
<div id="bydate" class="card">
  <h3>تفاصيل حضور يوم: <?= htmlspecialchars($selectedDate, ENT_QUOTES, 'UTF-8') ?></h3>
  <form method="get" style="margin-bottom:10px">
    <input type="date" name="date" value="<?= htmlspecialchars($selectedDate, ENT_QUOTES, 'UTF-8') ?>">
    <button class="btn" type="submit">عرض</button>
  </form>
  <?php if ($attendanceByDate): ?>
    <table>
      <thead>
        <tr><th>الطالب</th><th>الرقم</th><th>الصف</th><th>حالة</th></tr>
      </thead>
      <tbody>
        <?php foreach ($attendanceByDate as $r): ?>
          <tr>
            <td><?= htmlspecialchars($r['name'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= (int)$r['roll_number'] ?></td>
            <td><?= htmlspecialchars($r['class'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= ((int)$r['present'] === 1 ? 'حاضر' : 'غائب') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php else: ?>
    <p class="small">لا يوجد حضور مسجل لهذا اليوم.</p>
  <?php endif; ?>
</div>

<?php if ($role === 'admin'): ?>
<!-- لوحة تحكم المدير: تسجيل حضور يومي -->
<div class="card">
  <h3>تسجيل/تعديل حضور ليوم معيّن</h3>
  <form method="post">
    <input type="hidden" name="action" value="save_attendance">
    <label>التاريخ</label>
    <input type="date" name="attendance_date" value="<?= htmlspecialchars($selectedDate, ENT_QUOTES, 'UTF-8') ?>" required style="max-width:240px;margin-bottom:10px">
    <?php if ($students): ?>
      <table>
        <thead>
          <tr><th>الطالب</th><th>الرقم</th><th>الصف</th><th>حاضر؟</th></tr>
        </thead>
        <tbody>
          <?php
          // جلب الحضور الحالي لليوم المحدد لتهيئة الاختيارات
          $current = [];
          if ($attendanceByDate) {
              foreach ($attendanceByDate as $r) {
                  $current[(int)$r['student_id']] = (int)$r['present'];
              }
          }
          foreach ($students as $stu):
              $sid = (int)$stu['id'];
              $checked = isset($current[$sid]) ? (int)$current[$sid] === 1 : false;
          ?>
            <tr>
              <td><?= htmlspecialchars($stu['name'], ENT_QUOTES, 'UTF-8') ?></td>
              <td><?= (int)$stu['roll_number'] ?></td>
              <td><?= htmlspecialchars($stu['class'], ENT_QUOTES, 'UTF-8') ?></td>
              <td><input type="checkbox" name="present[<?= $sid ?>]" <?= $checked ? 'checked' : '' ?>></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <div style="margin-top:10px">
        <button class="btn" type="submit">حفظ الحضور</button>
      </div>
    <?php else: ?>
      <p class="small">لا يوجد طلاب بعد.</p>
    <?php endif; ?>
  </form>
</div>

<!-- إدارة الطلاب (إضافة/تعديل/حذف) -->
<div id="students" class="card">
  <h3>الطلاب</h3>

  <!-- إضافة طالب -->
  <details style="margin-bottom:14px">
    <summary><b>إضافة طالب جديد</b></summary>
    <form method="post" style="margin-top:10px;max-width:600px">
      <input type="hidden" name="action" value="add_student">
      <div class="grid grid-2">
        <div>
          <label>الاسم</label>
          <input type="text" name="name" required>
        </div>
        <div>
          <label>الرقم (Roll)</label>
          <input type="number" name="roll_number" required>
        </div>
        <div>
          <label>تاريخ الميلاد</label>
          <input type="date" name="dob" required>
        </div>
        <div>
          <label>الصف</label>
          <input type="text" name="class" required>
        </div>
      </div>
      <div style="margin-top:10px">
        <button class="btn" type="submit">إضافة</button>
      </div>
    </form>
  </details>

  <!-- قائمة الطلاب -->
  <?php if ($students): ?>
    <table>
      <thead>
        <tr><th>#</th><th>الاسم</th><th>الرقم</th><th>الميلاد</th><th>الصف</th><th>إجراءات</th></tr>
      </thead>
      <tbody>
        <?php foreach ($students as $stu): ?>
          <tr>
            <td><?= (int)$stu['id'] ?></td>
            <td><?= htmlspecialchars($stu['name'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= (int)$stu['roll_number'] ?></td>
            <td><?= htmlspecialchars($stu['dob'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars($stu['class'], ENT_QUOTES, 'UTF-8') ?></td>
            <td class="actions">
              <a href="?edit_student=<?= (int)$stu['id'] ?>#students">تعديل</a>
              <a class="btn-danger" style="padding:6px 10px;border-radius:8px" href="?delete_student=<?= (int)$stu['id'] ?>" onclick="return confirm('حذف الطالب نهائيًا؟');">حذف</a>
            </td>
          </tr>
          <?php if (isset($_GET['edit_student']) && (int)$_GET['edit_student'] === (int)$stu['id']): ?>
            <tr>
              <td colspan="6">
                <form method="post" class="card" style="background:#fafafa">
                  <input type="hidden" name="action" value="edit_student">
                  <input type="hidden" name="id" value="<?= (int)$stu['id'] ?>">
                  <div class="grid grid-2">
                    <div>
                      <label>الاسم</label>
                      <input type="text" name="name" value="<?= htmlspecialchars($stu['name'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div>
                      <label>الرقم (Roll)</label>
                      <input type="number" name="roll_number" value="<?= (int)$stu['roll_number'] ?>" required>
                    </div>
                    <div>
                      <label>تاريخ الميلاد</label>
                      <input type="date" name="dob" value="<?= htmlspecialchars($stu['dob'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div>
                      <label>الصف</label>
                      <input type="text" name="class" value="<?= htmlspecialchars($stu['class'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                  </div>
                  <div style="margin-top:10px">
                    <button class="btn" type="submit">حفظ التعديل</button>
                    <a class="btn-secondary" style="padding:8px 10px;border-radius:8px" href="index.php#students">إلغاء</a>
                  </div>
                </form>
              </td>
            </tr>
          <?php endif; ?>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php else: ?>
    <p class="small">لا يوجد طلاب.</p>
  <?php endif; ?>
</div>
<?php endif; // end admin panel ?>

</body>
</html>
