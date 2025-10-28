<?php
// register.php
require_once __DIR__ . "/class/DBController.php";

require_once __DIR__ . "/auth.php";

$db = new DBController();

// إذا فيه مستخدم مسجّل دخول، رجّعه للصفحة الرئيسية
if (is_logged_in()) {
    header("Location: index.php");
    exit();
}

// كم مستخدم موجود؟
$countRow = $db->runBaseQuery("SELECT COUNT(*) AS c FROM users");
$totalUsers = (int)($countRow[0]['c'] ?? 0);
$firstUserWillBeAdmin = ($totalUsers === 0);

$errors = [];
$done = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm  = trim($_POST['confirm'] ?? '');

    if ($username === '' || $password === '' || $confirm === '') {
        $errors[] = "الرجاء تعبئة جميع الحقول.";
    } elseif ($password !== $confirm) {
        $errors[] = "كلمتا المرور غير متطابقتين.";
    } else {
        // هل اسم المستخدم موجود؟
        $exists = $db->runQuery("SELECT id FROM users WHERE username = ?", "s", [$username]);
        if ($exists && count($exists) > 0) {
            $errors[] = "اسم المستخدم مستخدم مسبقًا.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = $firstUserWillBeAdmin ? 'admin' : 'user';

            $insertId = $db->insert(
                "INSERT INTO users (username, password, role) VALUES (?, ?, ?)",
                "sss",
                [$username, $hash, $role]
            );

            if ($insertId) {
                $done = true;
            } else {
                $errors[] = "حدث خطأ أثناء إنشاء الحساب.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>تسجيل حساب</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body{font-family:Tahoma,Arial;margin:24px}
.container{max-width:420px;margin:auto}
.card{border:1px solid #ddd;border-radius:12px;padding:20px}
label{display:block;margin:10px 0 4px}
input[type=text],input[type=password]{width:100%;padding:10px;border:1px solid #ccc;border-radius:8px}
button{padding:10px 16px;border:0;border-radius:8px;cursor:pointer}
.btn{background:#0d6efd;color:#fff}
.alert{background:#fee;border:1px solid #f99;padding:10px;border-radius:8px;margin-bottom:10px}
.success{background:#e6ffed;border:1px solid #95d5b2}
.small{color:#555;font-size:12px}
</style>
</head>
<body>
<div class="container">
  <h2>تسجيل حساب جديد</h2>
  <div class="card">
    <?php if ($done): ?>
      <div class="success alert">تم إنشاء الحساب بنجاح. <a href="login.php">تسجيل الدخول</a></div>
    <?php else: ?>
      <?php foreach ($errors as $e): ?>
        <div class="alert"><?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></div>
      <?php endforeach; ?>
      <?php if ($firstUserWillBeAdmin): ?>
        <p class="small">ملاحظة: أول حساب يتم إنشاؤه سيصبح <b>مدير (Admin)</b>.</p>
      <?php endif; ?>
      <form method="post" autocomplete="off">
        <label>اسم المستخدم</label>
        <input type="text" name="username" required>

        <label>كلمة المرور</label>
        <input type="password" name="password" required>

        <label>تأكيد كلمة المرور</label>
        <input type="password" name="confirm" required>

        <div style="margin-top:12px">
          <button class="btn" type="submit">تسجيل</button>
          <a href="login.php">عندي حساب</a>
        </div>
      </form>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
