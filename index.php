<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib.php';

// Process booking POST
$message = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'book') {
  $movie_id = (int)($_POST['movie_id'] ?? 0);
  $student_id = trim($_POST['student_id'] ?? '');
  $mode = $_POST['mode'] ?? 'manual';

  if (!$movie_id || $student_id === '') {
    $message = ['type' => 'error', 'text' => 'Movie and Student ID are required.'];
  } else {
    if ($mode === 'manual') {
      $seats = array_filter(array_map('trim', explode(',', $_POST['seats'] ?? '')));
      $err = validate_manual($pdo, $movie_id, $seats);
      if ($err) {
        $message = ['type'=>'error', 'text'=>$err];
      } else {
        [$ok, $msg] = create_booking($pdo, $movie_id, $student_id, $seats);
        $message = ['type'=>$ok ? 'success':'error', 'text'=>$msg];
      }
    } else {
      $n = (int)($_POST['group_size'] ?? 0);
      if ($n < 1 || $n > 4) {
        $message = ['type'=>'error','text'=>'Group size must be 1-4.'];
      } else {
        $seats = find_consecutive($pdo, $movie_id, $n);
        if (!$seats) {
          $message = ['type'=>'error','text'=>"No consecutive seats available for {$n} people. Please reduce group size or pick manually."];
        } else {
          [$ok, $msg] = create_booking($pdo, $movie_id, $student_id, $seats);
          $message = ['type'=>$ok ? 'success':'error', 'text'=>$msg];
        }
      }
    }
  }
}

// movies list
$movies = $pdo->query("SELECT id, name FROM movies ORDER BY name")->fetchAll();
$current_movie_id = isset($_GET['movie_id']) ? (int)$_GET['movie_id'] : ($movies[0]['id'] ?? 0);
$selected_movie = null;
foreach ($movies as $m) if ($m['id'] === $current_movie_id) { $selected_movie = $m; break; }
$reserved = $current_movie_id ? all_reserved($pdo, $current_movie_id) : [];
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Film Club Seat Reservation</title>
    <link rel="stylesheet" href="assets/style.css">
  </head>
  <body>
    <div class="container">
      <div class="header">
        <div class="brand">
          <div class="logo"></div>
          <h1>Greenfield University • Film Club</h1>
        </div>
        <div class="badge">Seat Reservation</div>
      </div>

      <?php if ($message): ?>
        <div class="card <?php echo $message['type']==='success'?'success':'error'; ?>">
          <strong><?php echo ucfirst($message['type']); ?>:</strong> <?php echo htmlspecialchars($message['text']); ?>
        </div>
      <?php endif; ?>

      <div class="grid">
        <div class="card">
          <h2>🎟️ Book Seats</h2>
          <form id="bookingForm" method="post">
            <input type="hidden" name="action" value="book">
            <div class="row">
              <div style="flex:2">
                <label>Movie</label>
                <select id="movie_id" name="movie_id" onchange="location.href='?movie_id='+this.value">
                  <?php foreach ($movies as $m): ?>
                    <option value="<?php echo $m['id']; ?>" <?php echo $m['id']===$current_movie_id?'selected':''; ?>>
                      <?php echo htmlspecialchars($m['name']); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div style="flex:1">
                <label>Student ID</label>
                <input id="student_id" name="student_id" type="text" placeholder="e.g., 221-15-5357">
              </div>
            </div>

            <div class="row">
              <label><input type="radio" name="mode" value="manual" checked> Manual (pick up to 2 seats)</label>
              <label><input type="radio" name="mode" value="group"> Group (auto-pick consecutive seats 1–4)</label>
            </div>

            <div id="manualBox">
              <div class="notice">Click seats below. Selected seats will turn violet.</div>
              <div class="seatmap">
                <div class="screen" title="Screen"></div>
                <div class="seat-grid">
                  <?php foreach (rows() as $r): ?>
                    <?php foreach (cols() as $c): 
                      $label = seat_label($r,$c);
                      $taken = isset($reserved[$label]);
                    ?>
                      <div class="seat <?php echo $taken?'taken':''; ?>" data-label="<?php echo $label; ?>" title="<?php echo $label; ?>">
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
              <input type="hidden" id="seatsInput" name="seats">
            </div>

            <div id="groupBox" class="hidden">
              <div class="row">
                <div style="flex:1">
                  <label>Group size (1–4)</label>
                  <input id="groupInput" name="group_size" type="number" min="1" max="4" value="2">
                </div>
              </div>
              <div class="notice">The system will search each row for consecutive free seats and auto-assign them.</div>
            </div>

            <div class="row" style="justify-content:flex-end;margin-top:12px">
              <button class="btn" type="submit">Reserve</button>
              <a class="btn ghost" href="bookings.php">View / Manage Bookings</a>
            </div>
          </form>
        </div>

        <div class="card">
          <h2>ℹ️ Rules</h2>
          <ul>
            <li>Max <strong>2 seats</strong> in manual mode.</li>
            <li>Group booking up to <strong>4</strong>; seats must be consecutive in a row.</li>
            <li>Max <strong>3 active bookings</strong> per student across all movies.</li>
            <li>No duplicate bookings for the same movie.</li>
          </ul>
          <div class="footer">
            Manager? <a href="manager.php">Open portal</a>
          </div>
        </div>
      </div>
    </div>

    <script src="assets/app.js"></script>
  </body>
</html>
