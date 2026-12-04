
<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../includes/functions.php";

require_login();

$userId = (int)$_SESSION["user_id"];
$errorMessage = "";

// Execute SQL Server query
$executeSql = function ($sql, $params = []) use ($conn) {

    $stmt = sqlsrv_query($conn, $sql, $params);

    if ($stmt === false) {
        throw new Exception("Database query failed: " . print_r(sqlsrv_errors(), true));
    }

    return $stmt;
};

// Handle Cancel and Delete Actions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $bookingId = (int)($_POST["booking_id"] ?? 0);
    $action = $_POST["action"] ?? "";

    if ($bookingId > 0) {

        $transactionStarted = false;

        try {

            // Start SQL Server transaction
            if (!sqlsrv_begin_transaction($conn)) {
                throw new Exception("Could not start database transaction.");
            }

            $transactionStarted = true;

            // Verify booking belongs to logged-in customer
            // UPDLOCK prevents another transaction from changing this booking
            $check = $executeSql(
                "SELECT BookingID, Status
                 FROM Bookings WITH (UPDLOCK, ROWLOCK)
                 WHERE BookingID = ? AND UserID = ?",
                [$bookingId, $userId]
            );

            $booking = sqlsrv_fetch_array($check, SQLSRV_FETCH_ASSOC);

            sqlsrv_free_stmt($check);

            if (!$booking) {
                throw new Exception("Booking not found.");
            }

            // CANCEL BOOKING
            if ($action === "cancel") {

                if (strtolower($booking["Status"]) === "cancelled") {
                    throw new Exception("This booking is already cancelled.");
                }

                // Update main booking
                $stmt = $executeSql(
                    "UPDATE Bookings
                     SET Status = 'Cancelled'
                     WHERE BookingID = ? AND UserID = ?",
                    [$bookingId, $userId]
                );

                sqlsrv_free_stmt($stmt);

                // Cancel hotel reservation
                $stmt = $executeSql(
                    "UPDATE HotelReservations
                     SET Status = 'Cancelled'
                     WHERE BookingID = ?",
                    [$bookingId]
                );

                sqlsrv_free_stmt($stmt);

                // Commit transaction
                if (!sqlsrv_commit($conn)) {
                    throw new Exception("Could not commit transaction.");
                }

                $transactionStarted = false;

                header("Location: bookings.php?cancelled=1");
                exit;
            }

            // PERMANENTLY DELETE CANCELLED BOOKING
            elseif ($action === "delete") {

                if (strtolower($booking["Status"]) !== "cancelled") {
                    throw new Exception("Only cancelled bookings can be deleted.");
                }

                // 1. Delete traveler details
                $stmt = $executeSql(
                    "DELETE FROM BookingDetails
                     WHERE BookingID = ?",
                    [$bookingId]
                );

                sqlsrv_free_stmt($stmt);

                // 2. Delete booking history
                $stmt = $executeSql(
                    "DELETE FROM BookingHistory
                     WHERE BookingID = ?",
                    [$bookingId]
                );

                sqlsrv_free_stmt($stmt);

                // 3. Delete transport booking
                $stmt = $executeSql(
                    "DELETE FROM BookingTransport
                     WHERE BookingID = ?",
                    [$bookingId]
                );

                sqlsrv_free_stmt($stmt);

                // 4. Delete hotel reservation
                $stmt = $executeSql(
                    "DELETE FROM HotelReservations
                     WHERE BookingID = ?",
                    [$bookingId]
                );

                sqlsrv_free_stmt($stmt);

                // 5. Finally delete main booking
                $stmt = $executeSql(
                    "DELETE FROM Bookings
                     WHERE BookingID = ?
                     AND UserID = ?
                     AND Status = 'Cancelled'",
                    [$bookingId, $userId]
                );

                $affectedRows = sqlsrv_rows_affected($stmt);

                sqlsrv_free_stmt($stmt);

                if ($affectedRows !== 1) {
                    throw new Exception("Booking could not be deleted.");
                }

                // Commit transaction
                if (!sqlsrv_commit($conn)) {
                    throw new Exception("Could not commit transaction.");
                }

                $transactionStarted = false;

                header("Location: bookings.php?deleted=1");
                exit;
            }

            else {
                throw new Exception("Invalid action.");
            }

        } catch (Throwable $e) {

            // Roll back if transaction is still active
            if ($transactionStarted) {
                sqlsrv_rollback($conn);
            }

            error_log($e->getMessage());

            $errorMessage = "Operation failed. Please check the database configuration and try again.";
        }

    } else {

        $errorMessage = "Invalid booking ID.";
    }
}

// Fetch all bookings of logged-in customer
$rows = query_all(
    $conn,
    "SELECT
        b.*,
        p.Name AS PackageName,

        h.HotelName,
        r.RoomType,
        hr.CheckIn,
        hr.CheckOut,
        hr.Guests,

        t.TransportType,
        t.ProviderName,
        bt.PickupLocation,
        bt.DropoffLocation,
        bt.Passengers

    FROM Bookings b

    LEFT JOIN TravelPackages p
        ON p.PackageID = b.PackageID

    LEFT JOIN HotelReservations hr
        ON hr.BookingID = b.BookingID

    LEFT JOIN Rooms r
        ON r.RoomID = hr.RoomID

    LEFT JOIN Hotels h
        ON h.HotelID = r.HotelID

    LEFT JOIN BookingTransport bt
        ON bt.BookingID = b.BookingID

    LEFT JOIN Transport t
        ON t.TransportID = bt.TransportID

    WHERE b.UserID = ?

    ORDER BY b.BookingDate DESC",
    [$userId]
);

$pageTitle = "My bookings";

require __DIR__ . "/../includes/header.php";

?>

<section class="page-hero">

    <div class="container">

        <div class="eyebrow">Your itinerary</div>

        <h1>My Bookings</h1>

        <p>Manage your packages, hotels and transport reservations.</p>

    </div>

</section>

<section class="section-space">

    <div class="container">

        <?php if (isset($_GET["cancelled"])): ?>

            <div class="alert alert-success">
                Booking cancelled successfully.
            </div>

        <?php endif; ?>

        <?php if (isset($_GET["deleted"])): ?>

            <div class="alert alert-success">
                Cancelled booking permanently deleted successfully.
            </div>

        <?php endif; ?>

        <?php if (!empty($errorMessage)): ?>

            <div class="alert alert-danger">
                <?= e($errorMessage) ?>
            </div>

        <?php endif; ?>

        <?php if ($rows): ?>

            <?php foreach ($rows as $b): ?>

                <div class="form-card mb-4">

                    <?php if (strtolower($b["Status"]) === "cancelled"): ?>

                        <!-- CANCELLED BOOKING: COMPACT VIEW -->

                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

                            <div>

                                <div class="section-kicker">
                                    Booking #<?= (int)$b["BookingID"] ?>
                                </div>

                                <h4>
                                    <?= e($b["PackageName"] ?? "Package") ?>
                                </h4>

                                <span class="badge-soft">
                                    Cancelled
                                </span>

                            </div>

                            <form
                                method="post"
                                onsubmit="return confirm('Are you sure? This will permanently delete this cancelled booking and its related records.');"
                            >

                                <input
                                    type="hidden"
                                    name="booking_id"
                                    value="<?= (int)$b["BookingID"] ?>"
                                >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="delete"
                                >

                                <button
                                    type="submit"
                                    class="btn btn-danger"
                                >
                                    Delete Booking
                                </button>

                            </form>

                        </div>

                    <?php else: ?>

                        <!-- ACTIVE BOOKING: FULL DETAILS -->

                        <div class="d-flex justify-content-between flex-wrap gap-3">

                            <div>

                                <div class="section-kicker">
                                    Booking #<?= (int)$b["BookingID"] ?>
                                </div>

                                <h3>
                                    <?= e($b["PackageName"] ?? "Package") ?>
                                </h3>

                                <p>
                                    Travel Date:
                                    <?= e(display_date($b["TravelDate"])) ?>
                                </p>

                                <p>
                                    Travelers:
                                    <?= (int)$b["NumberOfTravelers"] ?>
                                </p>

                            </div>

                            <div>

                                <span class="badge-soft">
                                    <?= e($b["Status"]) ?>
                                </span>

                                <h4 class="price mt-3">
                                    PKR <?= number_format((float)$b["TotalAmount"]) ?>
                                </h4>

                            </div>

                        </div>

                        <hr>

                        <h5>Hotel Details</h5>

                        <?php if (!empty($b["HotelName"])): ?>

                            <p>
                                <strong>Hotel:</strong>
                                <?= e($b["HotelName"]) ?>
                            </p>

                            <p>
                                <strong>Room:</strong>
                                <?= e($b["RoomType"]) ?>
                            </p>

                            <p>
                                <strong>Check-in:</strong>
                                <?= e(display_date($b["CheckIn"])) ?>
                            </p>

                            <p>
                                <strong>Check-out:</strong>
                                <?= e(display_date($b["CheckOut"])) ?>
                            </p>

                            <p>
                                <strong>Guests:</strong>
                                <?= (int)$b["Guests"] ?>
                            </p>

                        <?php else: ?>

                            <p class="text-muted">
                                No hotel selected.
                            </p>

                        <?php endif; ?>

                        <hr>

                        <h5>Transport Details</h5>

                        <?php if (!empty($b["TransportType"])): ?>

                            <p>
                                <strong>Transport:</strong>
                                <?= e($b["TransportType"]) ?>
                            </p>

                            <p>
                                <strong>Provider:</strong>
                                <?= e($b["ProviderName"]) ?>
                            </p>

                            <p>
                                <strong>Pickup:</strong>
                                <?= e($b["PickupLocation"]) ?>
                            </p>

                            <p>
                                <strong>Drop-off:</strong>
                                <?= e($b["DropoffLocation"]) ?>
                            </p>

                            <p>
                                <strong>Passengers:</strong>
                                <?= (int)$b["Passengers"] ?>
                            </p>

                        <?php else: ?>

                            <p class="text-muted">
                                No transport selected.
                            </p>

                        <?php endif; ?>

                        <hr>

                        <form
                            method="post"
                            onsubmit="return confirm('Are you sure you want to cancel this booking?');"
                        >

                            <input
                                type="hidden"
                                name="booking_id"
                                value="<?= (int)$b["BookingID"] ?>"
                            >

                            <input
                                type="hidden"
                                name="action"
                                value="cancel"
                            >

                            <button
                                type="submit"
                                class="btn btn-danger"
                            >
                                Cancel Booking
                            </button>

                        </form>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="form-card text-center">

                <h3>No bookings found</h3>

                <p>You have not made any bookings yet.</p>

            </div>

        <?php endif; ?>

    </div>

</section>

<?php require __DIR__ . "/../includes/footer.php"; ?>
