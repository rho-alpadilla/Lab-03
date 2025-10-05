<?php
// index.php
require 'db.php';

$errors = [];
$name = '';
$email = '';
$birthday = '';

function h($s) {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}
function calc_age($dob) {
    $d = new DateTime($dob);
    $now = new DateTime();
    return $now->diff($d)->y;
}

// Handle POST = adding a new user
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $birthday = trim($_POST['birthday'] ?? '');

    // Validation
    if ($name === '') {
        $errors[] = 'Name is required.';
    }
    if ($email === '') {
        $errors[] = 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email is not valid.';
    }
    // birthday should be YYYY-MM-DD; input type=date will give that
    if ($birthday === '') {
        $errors[] = 'Birthday is required.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthday) || !strtotime($birthday)) {
        $errors[] = 'Birthday must be a valid date (YYYY-MM-DD).';
    }

    // Step-by-step unique email check (INSERT)
    if (empty($errors)) {
        // 1) Prepare a SELECT to see if email exists
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
        $stmt->execute(['email' => $email]);
        $count = (int)$stmt->fetchColumn();

        // 2) If exists -> error, else -> insert
        if ($count > 0) {
            $errors[] = 'That email already exists in the database.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO users (name, birthday, email) VALUES (:name, :birthday, :email)');
            $stmt->execute([
                'name' => $name,
                'birthday' => $birthday,
                'email' => $email
            ]);
            // redirect to avoid form re-submit
            header('Location: index.php');
            exit;
        }
    }
}

// Fetch all users
$users = $pdo->query('SELECT * FROM users ORDER BY name ASC')->fetchAll();
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Student Directory</title>
  <style>
    body{font-family: Arial, sans-serif; max-width:900px;margin:20px auto;padding:0 10px;}
    table{border-collapse:collapse;width:100%;}
    th,td{border:1px solid #ddd;padding:8px;text-align:left;}
    th{background:#f0f0f0;}
    .error{color:#a00;}
    form.inline{display:inline}
    .actions button{margin-right:4px}
    .form-row{margin-bottom:8px;}
    label{display:block;font-weight:600;margin-bottom:4px;}
    input[type="text"],input[type="email"],input[type="date"]{width:100%;padding:6px;}
    .grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px}
  </style>
</head>
<body>
  <h1>Student Directory</h1>

  <h2>Add User</h2>
  <?php if (!empty($errors)): ?>
    <div class="error">
      <ul>
        <?php foreach ($errors as $err): ?>
          <li><?= h($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="post" action="index.php" novalidate>
    <div class="grid">
      <div>
        <label for="name">Name</label>
        <input id="name" name="name" type="text" value="<?= h($name) ?>" required>
      </div>
      <div>
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="<?= h($email) ?>" required>
      </div>
      <div>
        <label for="birthday">Birthday</label>
        <input id="birthday" name="birthday" type="date" value="<?= h($birthday) ?>" required>
      </div>
    </div>
    <div style="margin-top:10px;">
      <button type="submit">Add User</button>
    </div>
  </form>

  <h2 style="ma
