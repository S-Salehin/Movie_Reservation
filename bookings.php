<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib.php';

// Cancel via POST to prevent CSRF-style GET deletes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_id'])) {
  $id = (int)$_POST['cancel_id'];
  $stmt = $pdo->prepare("DELETE FROM reservations WHERE id = ?");
  $stmt->execute([$id]);
  header('Location: bookings.php?msg=cancelled');
  exit;
}

$student = trim($_GET['student'] ?? '');
$params = [];
$sql = "SELECT r.id, r.student_id, r.seats_csv, r.group_size, r.created_at, m.name AS movie 
        FROM reservations r JOIN movies m ON r.movie_id = m.id";
if ($student !== '') {
  $sql .= " WHERE r.student_id = ?";
  $params[] = $student;
}
$sql .= " ORDER BY r.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bookings • Film Club</title>
    <link rel="stylesheet" href="assets/style.css">
  </head>
  <body>
    <div class="container">
      <div class="header">
        <div class="brand">
          <div class="logo"></div>
          <h1>Bookings</h1>
        </div>
        <a class="badge" href="index.php">← Back to Booking</a>
      </div>

      <div class="card">
        <form method="get" class="row" style="align-items:flex-end">
          <div style="flex:1">
            <label>Filter by Student ID</label>
            <input type="text" name="student" value="<?php echo htmlspecialchars($student); ?>" placeholder="e.g., 221-15-5357">
          </div>
          <button class="btn secondary" type="submit">Search</button>
        </form>

        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Student</th>
              <th>Movie</th>
              <th>Seats</th>
              <th>Booked</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td>#<?php echo $r['id']; ?></td>
              <td><?php echo htmlspecialchars($r['student_id']); ?></td>
              <td><?php echo htmlspecialchars($r['movie']); ?></td>
              <td><span class="badge sm"><?php echo htmlspecialchars($r['seats_csv']); ?></span></td>
              <td><?php echo htmlspecialchars($r['created_at']); ?></td>
              <td>
                <a class="btn secondary" href="edit.php?id=<?php echo $r['id']; ?>">Edit</a>
                <form class="inline" method="post" onsubmit="return confirm('Cancel this booking?')">
                  <input type="hidden" name="cancel_id" value="<?php echo $r['id']; ?>">
                  <button class="btn danger" type="submit">Cancel</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </body>
</html>
