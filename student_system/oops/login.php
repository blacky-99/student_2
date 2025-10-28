<?php
// login.php
require_once __DIR__ . "/oops/class/DBController.php";

require_once __DIR__ . "/auth.php";

$db = new DBController();

// إذا داخل بالفعل ارجعه
if (is_logged_in()) {
    header("Location: index.php");
    exit();
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $errors[] = "الرجاء تعبئة اسم المستخدم وكلمة المرور.";
    } else {
        $row = $db->runQuery(
            "SELECT id, username, password, role FROM users WHERE username = ? LIMIT 1",
            "s",
            [$username]
        );
        if ($row && count($row) === 1) {
            $u = $row[0];
            if (password_verify($password, $u['password'])) {
                $_SESSION['user'] = [
                    'id'       => (int)$u['id'],
                    'username' => $u['username'],
                    'role'     => $u['role']
                ];
                header("Location: index.php");
                exit();
            }
        }
        $errors[] = "بيانات الدخول غير صحيحة.";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>تسجيل الدخول</title>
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
.small{color:#555;font-size:12px}
</style>
</head>
<body>
<div class="container">
  <h2>تسجيل الدخول</h2>
  <div class="card">
    <?php foreach ($errors as $e): ?>
      <div class="alert"><?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endforeach; ?>
    <form method="post" autocomplete="off">
      <label>اسم المستخدم</label>
      <input type="text" name="username" required>

      <label>كلمة المرور</label>
      <input type="password" name="password" required>

      <div style="margin-top:12px">
        <button class="btn" type="submit">دخول</button>
        <a href="register.php">إنشاء حساب</a>
      </div>
    </form>
  </div>
</div>
</body>
</html>
