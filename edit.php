<?php
// edit.php
require 'db.php';

function h($s){ return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    echo "Missing or invalid id.";
    exit;
}

// fetch user
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id');
$stmt->execute(['id' => $id]);
$user = $stmt->fetch();

if (!$user) {
    echo "User not found.";
    exit;
}

$errors = [];
$name = $user['name'];
$email = $user['email'];
$birthday = $user['birthday'];

// handle POST for update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $birthday = trim($_POST['birthday'] ?? '');

    if ($name === '') $errors[] = 'Name is required.';
    if ($email === '') $errors[] = 'Email is required.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email is not valid.';
    if ($birthday === '') $errors[] = 'Birthday is required.';
    elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthday) || !strtotime($birthday)) $errors[] = 'Birthday must be a valid date (YYYY-MM-DD).';

    // Unique email check for UPDATE (exclude current id)
    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = :email AND id != :id');
        $stmt->execute(['email' => $email, 'id' => $id]);
        if ((int)$stmt->fetchColumn() > 0) {
            $errors[] = 'That email already exists in the database for another user.';
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('UPDATE users SET name = :name, birthday = :birthday, email = :email WHERE id = :id');
        $stmt->execute([
            'name' => $name,
            'birthday' => $birthday,
            'email' => $email,
            'id' => $id
        ]);
        header('Location: index.php');
        exit;
    }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Edit User</title>
  <style> body{font-family:Arial;margin:20px;} label{display:block;margin-top:8px;} input{padding:6px;width:300px;} .error{color:#a00;} </style>
</head>
<body>
  <h1>Edit User</h1>
  <?php if (!empty($errors)): ?>
    <div class="error">
      <ul>
        <?php foreach ($errors as $e): ?>
          <li><?= h($e) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="post" action="edit.php?id=<?= (int)$id ?>">
    <label for="name">Name</label>
    <input id="name" name="name" type="text" value="<?= h($name) ?>" required>

    <label for="email">Email</label>
    <input id="email" name="email" type="email" value="<?= h($email) ?>" required>

    <label for="birthday">Birthday</label>
    <input id="birthday" name="birthday" type="date" value="<?= h($birthday) ?>" required>

    <div style="margin-top:10px;">
      <button type="submit">Save</button>
      <a href="index.php">Cancel</a>
    </div>
  </form>
</body>
</html>
