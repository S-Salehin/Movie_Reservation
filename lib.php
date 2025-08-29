<?php
// Utility functions shared across pages
function rows() {
  // A..J (10 rows)
  return range('A', 'J');
}
function cols() {
  // 1..12 (12 seats per row)
  return range(1, 12);
}
function seat_label($r, $c) {
  return $r . $c;
}

function all_reserved($pdo, $movie_id) {
  //reserved seat labels for a movie
  $stmt = $pdo->prepare("SELECT seats_csv FROM reservations WHERE movie_id = ?");
  $stmt->execute([$movie_id]);
  $reserved = [];
  foreach ($stmt as $row) {
    $seats = array_filter(array_map('trim', explode(',', $row['seats_csv'])));
    foreach ($seats as $s) $reserved[$s] = true;
  }
  return $reserved;
}

function student_active_count($pdo, $student_id) {
  $stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM reservations WHERE student_id = ?");
  $stmt->execute([$student_id]);
  return (int)$stmt->fetchColumn();
}

// Finding consecutive free seats for given group_size in any single row
function find_consecutive($pdo, $movie_id, $group_size) {
  $reserved = all_reserved($pdo, $movie_id);
  foreach (rows() as $r) {
    $streak = [];
    foreach (cols() as $c) {
      $label = seat_label($r, $c);
      if (!isset($reserved[$label])) {
        $streak[] = $label;
        if (count($streak) === $group_size) {
          return $streak; // found
        }
      } else {
        $streak = []; // reset streak on reserved seat
      }
    }
  }
  return null; // not found
}

// Validate manual selection won't exceed 2 and seats are free
function validate_manual($pdo, $movie_id, $selected) {
  if (count($selected) === 0) return "Please pick at least one seat.";
  if (count($selected) > 2) return "You can pick a maximum of 2 seats in manual mode.";
  $reserved = all_reserved($pdo, $movie_id);
  foreach ($selected as $s) {
    if (isset($reserved[$s])) return "Seat {$s} is already booked.";
  }
  return null; // OK
}

// Book seats safely in a transaction
function create_booking($pdo, $movie_id, $student_id, $seats) {
  $pdo->beginTransaction();
  try {
    // policy check
    if (student_active_count($pdo, $student_id) >= 3) {
      throw new Exception("You already have 3 active bookings.");
    }
    // no duplicate bookings for same movie
    $stmt = $pdo->prepare("SELECT id FROM reservations WHERE student_id = ? AND movie_id = ?");
    $stmt->execute([$student_id, $movie_id]);
    if ($stmt->fetch()) throw new Exception("You already have a booking for this movie.");

    // check seats
    $reserved = all_reserved($pdo, $movie_id);
    foreach ($seats as $s) {
      if (isset($reserved[$s])) throw new Exception("Seat {$s} just got booked. Please choose again.");
    }

    $csv = implode(',', $seats);
    $stmt = $pdo->prepare("INSERT INTO reservations (movie_id, student_id, seats_csv, group_size) VALUES (?, ?, ?, ?)");
    $stmt->execute([$movie_id, $student_id, $csv, count($seats)]);
    $pdo->commit();
    return [true, "Booked seats: {$csv}"];
  } catch (Exception $e) {
    $pdo->rollBack();
    return [false, $e->getMessage()];
  }
}

function update_booking($pdo, $reservation_id, $new_seats) {
  $pdo->beginTransaction();
  try {
    // get reservation
    $stmt = $pdo->prepare("SELECT movie_id FROM reservations WHERE id = ?");
    $stmt->execute([$reservation_id]);
    $row = $stmt->fetch();
    if (!$row) throw new Exception("Reservation not found.");
    $movie_id = (int)$row['movie_id'];

    // check seats free
    $stmt = $pdo->prepare("SELECT seats_csv FROM reservations WHERE movie_id = ? AND id <> ?");
    $stmt->execute([$movie_id, $reservation_id]);
    $reserved = [];
    foreach ($stmt as $r) {
      foreach (array_filter(array_map('trim', explode(',', $r['seats_csv']))) as $s) $reserved[$s] = true;
    }
    foreach ($new_seats as $s) {
      if (isset($reserved[$s])) throw new Exception("Seat {$s} is already booked.");
    }

    $csv = implode(',', $new_seats);
    $stmt = $pdo->prepare("UPDATE reservations SET seats_csv = ?, group_size = ? WHERE id = ?");
    $stmt->execute([$csv, count($new_seats), $reservation_id]);
    $pdo->commit();
    return [true, "Updated seats: {$csv}"];
  } catch (Exception $e) {
    $pdo->rollBack();
    return [false, $e->getMessage()];
  }
}
?>
