<?php
require_once __DIR__ . '/navRole.php'; 
require __DIR__ . '/ride_status.php';
require_once __DIR__ . '/dbconn.php'; // Already loaded by ride_status.php, so it runs only once.
/** @var mysqli $conn  Created in dbconn.php */

// If this user already has a ride in progress, show that instead.
$stmt = $conn->prepare(
    "SELECT ride_id, ride_status FROM ride_requests
      WHERE commuter_account_id = ? AND ride_status IN ('REQUESTING','AWAITING','DRIVING')
      ORDER BY ride_id DESC LIMIT 1"
);
$stmt->bind_param('i', $accountId);
$stmt->execute();
if ($active = $stmt->get_result()->fetch_assoc()) {
    go('ride_status.php?id=' . $active['ride_id']);
}

$error = '';
$pickup = trim($_POST['pickup'] ?? '');
$destination = trim($_POST['destination'] ?? '');
$people = (int) ($_POST['people'] ?? 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['token'], $_POST['token'] ?? '')) {
        $error = 'Your session expired. Please try again.';
    } elseif ($pickup === '' || $destination === '' || $people < 1 || $people > 6) {
        $error = 'Enter a pick-up location, a destination and 1 to 6 people.';
    } else {
        try {
            // The table only accepts listed statuses, so add the new ones once if missing.
            $column = $conn->query("SHOW COLUMNS FROM ride_requests LIKE 'ride_status'")->fetch_assoc();
            if (!str_contains($column['Type'], "'REQUESTING'")) {
                $conn->query(
                    "ALTER TABLE ride_requests MODIFY ride_status
                     ENUM('PENDING','ACCEPTED','REJECTED','CANCELLED','IN_PROGRESS','COMPLETED',
                          'REQUESTING','AWAITING','DRIVING','CANCELED') DEFAULT 'PENDING'"
                );
            }

            $stmt = $conn->prepare(
                "INSERT INTO ride_requests
                    (commuter_account_id, pickup_location, destination, passenger_count, requested_at, ride_status)
                 VALUES (?, ?, ?, ?, NOW(), 'REQUESTING')"
            );
            $stmt->bind_param('issi', $accountId, $pickup, $destination, $people);
            $stmt->execute();
            go('ride_status.php?id=' . $conn->insert_id);
        } catch (mysqli_sql_exception $ex) {
            error_log($ex->getMessage());
            $error = $ex->getCode() === 1452
                ? 'Only student accounts can book a ride.'
                : 'Booking failed. Please try again.';
        }
    }
}

pageTop('Book a ride');
?>
<iframe id="map" title="Map" src="<?= e('https://maps.google.com/maps?q=Kuala+Lumpur&output=embed') ?>"></iframe>
<form class="card" method="post">
    <?php if ($error): ?><p class="notice" role="alert"><?= e($error) ?></p><?php endif; ?>
    <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
    <label for="pickup">Pick-up location</label>
    <input id="pickup" name="pickup" maxlength="255" required value="<?= e($pickup) ?>">
    <label for="destination">Destination</label>
    <input id="destination" name="destination" maxlength="255" required value="<?= e($destination) ?>">
    <label for="people">Number of people</label>
    <select id="people" name="people">
        <?php for ($i = 1; $i <= 6; $i++): ?>
            <option <?= $i === $people ? 'selected' : '' ?>><?= $i ?></option>
        <?php endfor; ?>
    </select>
    <button class="confirm" type="submit">Confirm booking</button>
</form>
</main>
<script>
    // Update the map after a location is typed.
    const pickup = document.getElementById('pickup');
    const destination = document.getElementById('destination');
    function updateMap() {
        const from = pickup.value.trim(), to = destination.value.trim();
        if (!from && !to) return;
        const query = from && to ? { saddr: from, daddr: to } : { q: from || to };
        query.output = 'embed';
        document.getElementById('map').src = 'https://maps.google.com/maps?' + new URLSearchParams(query);
    }
    pickup.addEventListener('change', updateMap);
    destination.addEventListener('change', updateMap);
    updateMap();
</script>
</body>
</html>