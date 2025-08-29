<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT r.*, m.name AS movie FROM reservations r JOIN movies m ON r.movie_id = m.id WHERE r.id = ?");
$stmt->execute([$id]);
$res = $stmt->fetch();
if (!$res) { http_response_code(404); echo "Not found"; exit; }

// Handle update
$message = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $mode = $_POST['mode'] ?? 'manual';
  if ($mode === 'manual') {
    $seats = array_filter(array_map('trim', explode(',', $_POST['seats'] ?? '')));
    if (count($seats) < 1 || count($seats) > 2) {
      $message = ['type'=>'error','text'=>'Manual mode: pick 1-2 seats.'];
    } else {
      [$ok, $msg] = update_booking($pdo, $id, $seats);
      $message = ['type'=>$ok?'success':'error','text'=>$msg];
    }
  } else {
    $n = (int)($_POST['group_size'] ?? 0);
    if ($n < 1 || $n > 4) {
      $message = ['type'=>'error','text'=>'Group size must be 1-4.'];
    } else {
      $seats = find_consecutive($pdo, (int)$res['movie_id'], $n);
      if (!$seats) {
        $message = ['type'=>'error','text'=>"No consecutive seats available for {$n}."];
      } else {
        [$ok, $msg] = update_booking($pdo, $id, $seats);
        $message = ['type'=>$ok?'success':'error','text'=>$msg];
      }
    }
  }
}

// Build reserved set excluding this reservation
$stmt = $pdo->prepare("SELECT seats_csv FROM reservations WHERE movie_id = ? AND id <> ?");
$stmt->execute([(int)$res['movie_id'], $id]);
$reserved = [];
foreach ($stmt as $r) foreach (array_filter(array_map('trim', explode(',', $r['seats_csv']))) as $s) $reserved[$s]=true;
$current = array_filter(array_map('trim', explode(',', $res['seats_csv'])));
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Booking #<?php echo $id; ?></title>
    <link rel="stylesheet" href="assets/style.css">
  </head>
  <body>
    <div class="container">
      <div class="header">
        <div class="brand">
          <div class="logo"></div>
          <h1>Edit Booking • <?php echo htmlspecialchars($res['movie']); ?></h1>
        </div>
        <a class="badge" href="bookings.php">← Back</a>
      </div>

      <?php if ($message): ?>
        <div class="card <?php echo $message['type']==='success'?'success':'error'; ?>">
          <strong><?php echo ucfirst($message['type']); ?>:</strong> <?php echo htmlspecialchars($message['text']); ?>
        </div>
      <?php endif; ?>

      <div class="card">
        <form id="editForm" method="post">
          <div class="row">
            <label><input type="radio" name="mode" value="manual" checked> Manual (pick up to 2 seats)</label>
            <label><input type="radio" name="mode" value="group"> Group (auto-pick consecutive seats 1–4)</label>
          </div>

          <div id="manualBox">
            <div class="seatmap">
              <div class="screen"></div>
              <div class="seat-grid">
                <?php foreach (rows() as $r): ?>
                  <?php foreach (cols() as $c):
                    $label = seat_label($r, $c);
                    $taken = isset($reserved[$label]);
                    $picked = in_array($label, $current);
                  ?>
                    <div class="seat <?php echo $taken?'taken':''; ?> <?php echo $picked?'picked':''; ?>" data-label="<?php echo $label; ?>" title="<?php echo $label; ?>">
                      <?php echo $c; ?>
                    </div>
                  <?php endforeach; ?>
                <?php endforeach; ?>
              </div>
              <div class="legend">
                <div class="pill"><span class="dot"></span> Free</div>
                <div class="pill"><span class="dot taken"></span> Taken</div>
                <div class="pill"><span class="dot picked"></span> Picked</div>
              </div>
            </div>
            <input type="hidden" id="seatsInput" name="seats" value="<?php echo htmlspecialchars($res['seats_csv']); ?>">
          </div>

          <div id="groupBox" class="hidden">
            <div class="row">
              <div style="flex:1">
                <label>Group size (1–4)</label>
                <input id="groupInput" name="group_size" type="number" min="1" max="4" value="<?php echo (int)$res['group_size']; ?>">
              </div>
            </div>
          </div>

          <div class="row" style="justify-content:flex-end;margin-top:12px">
            <button class="btn" type="submit">Save Changes</button>
          </div>
        </form>
      </div>
    </div>

    <script src="assets/app.js"></script>
  </body>
</html>
