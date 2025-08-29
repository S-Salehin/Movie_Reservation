<?php
require_once __DIR__ . '/config.php';

$auth = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['key'])) {
  if (trim($_POST['key']) === $MANAGER_KEY) {
    session_start();
    $_SESSION['mgr'] = true;
    header('Location: manager.php');
    exit;
  }
}
session_start();
$auth = isset($_SESSION['mgr']) && $_SESSION['mgr'] === true;

if ($auth) {
  // CRUD for movies
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create'])) {
      $name = trim($_POST['name'] ?? '');
      if ($name !== '') {
        $stmt = $pdo->prepare("INSERT INTO movies (name) VALUES (?)");
        try { $stmt->execute([$name]); } catch (Exception $e) {}
      }
      header('Location: manager.php'); exit;
    }
    if (isset($_POST['update'])) {
      $id = (int)$_POST['id'];
      $name = trim($_POST['name'] ?? '');
      if ($id && $name !== '') {
        $stmt = $pdo->prepare("UPDATE movies SET name = ? WHERE id = ?");
        $stmt->execute([$name, $id]);
      }
      header('Location: manager.php'); exit;
    }
    if (isset($_POST['delete'])) {
      $id = (int)$_POST['id'];
      if ($id) {
        $stmt = $pdo->prepare("DELETE FROM movies WHERE id = ?");
        $stmt->execute([$id]);
      }
      header('Location: manager.php'); exit;
    }
  }
  $movies = $pdo->query("SELECT * FROM movies ORDER BY id DESC")->fetchAll();
}
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manager • Film Club</title>
    <link rel="stylesheet" href="assets/style.css">
  </head>
  <body>
    <div class="container">
      <div class="header">
        <div class="brand">
          <div class="logo"></div>
          <h1>Manager Portal</h1>
        </div>
        <a class="badge" href="index.php">← Back</a>
      </div>

      <?php if (!$auth): ?>
        <div class="card">
          <h2>Enter Manager Key</h2>
          <form method="post" class="row" style="align-items:flex-end">
            <div style="flex:1">
              <label>Key</label>
              <input type="password" name="key" placeholder="Manager key">
            </div>
            <button class="btn" type="submit">Enter</button>
          </form>
          <div class="notice">This portal only manages movie names. Students handle all bookings.</div>
        </div>
      <?php else: ?>
        <div class="card">
          <h2>Add Movie</h2>
          <form method="post" class="row" style="align-items:flex-end">
            <input type="hidden" name="create" value="1">
            <div style="flex:1">
              <label>Movie Name</label>
              <input type="text" name="name" required>
            </div>
            <button class="btn" type="submit">Add</button>
          </form>
        </div>

        <div class="card">
          <h2>Movies</h2>
          <table>
            <thead>
              <tr><th>ID</th><th>Name</th><th>Actions</th></tr>
            </thead>
            <tbody>
              <?php foreach ($movies as $m): ?>
                <tr>
                  <td>#<?php echo $m['id']; ?></td>
                  <td>
                    <form method="post" class="inline">
                      <input type="hidden" name="id" value="<?php echo $m['id']; ?>">
                      <input type="text" name="name" value="<?php echo htmlspecialchars($m['name']); ?>">
                      <button class="btn secondary" name="update">Save</button>
                    </form>
                  </td>
                  <td>
                    <form method="post" class="inline" onsubmit="return confirm('Delete this movie? Seats will also be removed.');">
                      <input type="hidden" name="id" value="<?php echo $m['id']; ?>">
                      <button class="btn danger" name="delete">Delete</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </body>
</html>
