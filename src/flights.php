<?php
require 'db.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$msg = '';
$err = '';

// CREATE Flight
if (isset($_POST['action']) && $_POST['action'] === 'create') {
    try {
        $stmt = $pdo->prepare("INSERT INTO Flight (flight_number, departure_airport_id, arrival_airport_id, aircraft_id, departure_time, arrival_time, flight_status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            strtoupper(trim($_POST['flight_number'])),
            $_POST['departure_airport_id'],
            $_POST['arrival_airport_id'],
            $_POST['aircraft_id'],
            $_POST['departure_time'],
            $_POST['arrival_time'],
            $_POST['flight_status']
        ]);
        $msg = "New flight schedule created successfully.";
    } catch (PDOException $e) {
        $err = "Constraint Violation: Ensure departure & arrival airports differ and arrival time is after departure time.";
    }
}

// UPDATE Flight
if (isset($_POST['action']) && $_POST['action'] === 'update') {
    try {
        $stmt = $pdo->prepare("UPDATE Flight SET flight_number = ?, departure_airport_id = ?, arrival_airport_id = ?, aircraft_id = ?, departure_time = ?, arrival_time = ?, flight_status = ? WHERE flight_id = ?");
        $stmt->execute([
            strtoupper(trim($_POST['flight_number'])),
            $_POST['departure_airport_id'],
            $_POST['arrival_airport_id'],
            $_POST['aircraft_id'],
            $_POST['departure_time'],
            $_POST['arrival_time'],
            $_POST['flight_status'],
            $_POST['flight_id']
        ]);
        $msg = "Flight record updated successfully.";
    } catch (PDOException $e) {
        $err = "Update failed: Check airport and schedule constraints.";
    }
}

// DELETE Flight
if (isset($_POST['action']) && $_POST['action'] === 'delete') {
    $stmt = $pdo->prepare("DELETE FROM Flight WHERE flight_id = ?");
    $stmt->execute([$_POST['flight_id']]);
    $msg = "Flight record removed from database.";
}

// READ Live Dropdowns & Flights
$airports = $pdo->query("SELECT airport_id, airport_code, city FROM Airport ORDER BY airport_code")->fetchAll();
$aircrafts = $pdo->query("SELECT aircraft_id, model, seating_capacity FROM Aircraft ORDER BY model")->fetchAll();
$flights = $pdo->query("
    SELECT f.*, 
           d.airport_code AS dep_code, d.city AS dep_city,
           a.airport_code AS arr_code, a.city AS arr_city,
           ac.model AS aircraft_model, ac.seating_capacity
    FROM Flight f
    JOIN Airport d ON f.departure_airport_id = d.airport_id
    JOIN Airport a ON f.arrival_airport_id = a.airport_id
    JOIN Aircraft ac ON f.aircraft_id = ac.aircraft_id
    ORDER BY f.flight_id DESC
")->fetchAll();

function statusBadge($status) {
    return match($status) {
        'Scheduled' => 'bg-primary-subtle text-primary',
        'Boarding'  => 'bg-info-subtle text-info-emphasis',
        'Departed'  => 'bg-success-subtle text-success',
        'Delayed'   => 'bg-warning-subtle text-warning-emphasis',
        'Cancelled' => 'bg-danger-subtle text-danger',
        default     => 'bg-secondary-subtle text-secondary'
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Flight Management | SkyLine ARS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="#"><i class="bi bi-airplane-engines me-2 text-info"></i>SkyLine Operations</a>
        <div class="d-flex align-items-center text-white">
            <span class="me-3 small"><i class="bi bi-person-circle me-1"></i> <?= htmlspecialchars($_SESSION['username']) ?></span>
            <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container py-4">
    <?php if ($msg): ?><div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($msg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($err) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

    <!-- CREATE Card -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-0 pt-3 pb-0">
            <h5 class="fw-bold mb-0"><i class="bi bi-plus-circle text-primary me-2"></i>Schedule New Flight</h5>
        </div>
        <div class="card-body">
            <form method="POST" class="row g-3">
                <input type="hidden" name="action" value="create">
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Flight No.</label>
                    <input type="text" name="flight_number" class="form-control" placeholder="BG505" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Departure Airport</label>
                    <select name="departure_airport_id" class="form-select" required>
                        <?php foreach ($airports as $ap): ?>
                            <option value="<?= $ap['airport_id'] ?>"><?= $ap['airport_code'] ?> — <?= htmlspecialchars($ap['city']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Arrival Airport</label>
                    <select name="arrival_airport_id" class="form-select" required>
                        <?php foreach ($airports as $ap): ?>
                            <option value="<?= $ap['airport_id'] ?>" <?= $ap['airport_id'] == 4 ? 'selected' : '' ?>><?= $ap['airport_code'] ?> — <?= htmlspecialchars($ap['city']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Assigned Aircraft</label>
                    <select name="aircraft_id" class="form-select" required>
                        <?php foreach ($aircrafts as $ac): ?>
                            <option value="<?= $ac['aircraft_id'] ?>"><?= htmlspecialchars($ac['model']) ?> (<?= $ac['seating_capacity'] ?> seats)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Departure Time</label>
                    <input type="datetime-local" name="departure_time" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Arrival Time</label>
                    <input type="datetime-local" name="arrival_time" class="form-control" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="flight_status" class="form-select">
                        <option value="Scheduled">Scheduled</option>
                        <option value="Boarding">Boarding</option>
                        <option value="Departed">Departed</option>
                        <option value="Delayed">Delayed</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100 fw-semibold">Add Flight</button>
                </div>
            </form>
        </div>
    </div>

    <!-- READ Table -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white border-0 pt-3 pb-2 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0"><i class="bi bi-table text-primary me-2"></i>Active Flight Schedules</h5>
            <span class="badge bg-secondary rounded-pill"><?= count($flights) ?> Flights</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Flight</th>
                        <th>Route</th>
                        <th>Aircraft</th>
                        <th>Departure</th>
                        <th>Arrival</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($flights as $f): ?>
                    <tr>
                        <td class="text-muted">#<?= $f['flight_id'] ?></td>
                        <td class="fw-bold text-primary"><?= htmlspecialchars($f['flight_number']) ?></td>
                        <td>
                            <span class="fw-semibold"><?= $f['dep_code'] ?></span>
                            <i class="bi bi-arrow-right mx-1 text-muted"></i>
                            <span class="fw-semibold"><?= $f['arr_code'] ?></span>
                            <div class="small text-muted"><?= htmlspecialchars($f['dep_city']) ?> to <?= htmlspecialchars($f['arr_city']) ?></div>
                        </td>
                        <td>
                            <div><?= htmlspecialchars($f['aircraft_model']) ?></div>
                            <small class="text-muted"><?= $f['seating_capacity'] ?> seats</small>
                        </td>
                        <td class="small"><?= date('d M Y, H:i', strtotime($f['departure_time'])) ?></td>
                        <td class="small"><?= date('d M Y, H:i', strtotime($f['arrival_time'])) ?></td>
                        <td><span class="badge <?= statusBadge($f['flight_status']) ?> px-2 py-1"><?= htmlspecialchars($f['flight_status']) ?></span></td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#editModal<?= $f['flight_id'] ?>">
                                <i class="bi bi-pencil"></i> Edit
                            </button>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Delete flight <?= htmlspecialchars($f['flight_number']) ?>?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="flight_id" value="<?= $f['flight_id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- UPDATE Modals (Placed outside table-responsive so backdrop works properly) -->
<?php foreach ($flights as $f): ?>
<div class="modal fade" id="editModal<?= $f['flight_id'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content bg-white shadow-lg border-0 rounded-4">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Flight <?= htmlspecialchars($f['flight_number']) ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body row g-3">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="flight_id" value="<?= $f['flight_id'] ?>">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Flight Number</label>
                    <input type="text" name="flight_number" class="form-control" value="<?= htmlspecialchars($f['flight_number']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="flight_status" class="form-select">
                        <?php foreach (['Scheduled','Boarding','Departed','Delayed','Cancelled'] as $st): ?>
                            <option value="<?= $st ?>" <?= $f['flight_status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Departure Airport</label>
                    <select name="departure_airport_id" class="form-select">
                        <?php foreach ($airports as $ap): ?>
                            <option value="<?= $ap['airport_id'] ?>" <?= $ap['airport_id'] == $f['departure_airport_id'] ? 'selected' : '' ?>><?= $ap['airport_code'] ?> — <?= htmlspecialchars($ap['city']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Arrival Airport</label>
                    <select name="arrival_airport_id" class="form-select">
                        <?php foreach ($airports as $ap): ?>
                            <option value="<?= $ap['airport_id'] ?>" <?= $ap['airport_id'] == $f['arrival_airport_id'] ? 'selected' : '' ?>><?= $ap['airport_code'] ?> — <?= htmlspecialchars($ap['city']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Aircraft</label>
                    <select name="aircraft_id" class="form-select">
                        <?php foreach ($aircrafts as $ac): ?>
                            <option value="<?= $ac['aircraft_id'] ?>" <?= $ac['aircraft_id'] == $f['aircraft_id'] ? 'selected' : '' ?>><?= htmlspecialchars($ac['model']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Departure Time</label>
                    <input type="datetime-local" name="departure_time" class="form-control" value="<?= date('Y-m-d\TH:i', strtotime($f['departure_time'])) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Arrival Time</label>
                    <input type="datetime-local" name="arrival_time" class="form-control" value="<?= date('Y-m-d\TH:i', strtotime($f['arrival_time'])) ?>" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>
<?php endforeach; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>