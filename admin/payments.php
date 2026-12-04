
<?php
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../includes/functions.php";
require_admin();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $bookingID = (int)($_POST["booking"] ?? 0);
    $amount = (float)($_POST["amount"] ?? 0);
    $method = trim($_POST["method"] ?? "");
    $reference = trim($_POST["reference"] ?? "");

    $allowedMethods = ["Cash", "Bank Transfer", "Card", "Online"];

    $booking = query_one(
        $conn,
        "SELECT BookingID
         FROM Bookings
         WHERE BookingID = ? AND Status <> 'Cancelled'",
        [$bookingID]
    );

    if (
        $booking &&
        $amount > 0 &&
        in_array($method, $allowedMethods, true)
    ) {
        $s = run_query(
            $conn,
            "INSERT INTO Payments
             (BookingID, Amount, PaymentMethod, PaymentStatus, TransactionReference)
             VALUES (?, ?, ?, 'Paid', ?)",
            [$bookingID, $amount, $method, $reference]
        );

        flash(
            $s ? "Payment record added." : "Could not add payment.",
            $s ? "success" : "danger"
        );
    } else {
        flash("Please enter valid payment details and select a valid booking.", "danger");
    }

    redirect("admin/payments.php");
}

$bookings = query_all(
    $conn,
    "SELECT BookingID, TotalAmount
     FROM Bookings
     WHERE Status <> 'Cancelled'
     ORDER BY BookingID DESC"
);

$rows = query_all(
    $conn,
    "SELECT p.*, b.UserID
     FROM Payments p
     JOIN Bookings b ON b.BookingID = p.BookingID
     ORDER BY p.PaymentDate DESC"
);

$pageTitle = "Manage payments";
require __DIR__ . "/../includes/header.php";
?>

<section class="section-space">
    <div class="container">

        <h1 class="section-title">Payment management</h1>

        <div class="form-card mb-4">
            <form method="post" class="row g-2">

                <div class="col-md-3">
                    <select class="form-select" name="booking" required>
                        <option value="">Booking</option>

                        <?php foreach ($bookings as $b): ?>
                            <option value="<?= (int)$b["BookingID"] ?>">
                                #<?= (int)$b["BookingID"] ?> ·
                                PKR <?= number_format((float)$b["TotalAmount"], 2) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="col-md-2">
                    <input class="form-control" name="amount"
                           type="number" min="0.01" step="0.01"
                           placeholder="Amount" required>
                </div>

                <div class="col-md-3">
                    <select class="form-select" name="method" required>
                        <option value="Cash">Cash</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                        <option value="Card">Card</option>
                        <option value="Online">Online</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <input class="form-control" name="reference"
                           placeholder="Reference">
                </div>

                <div class="col-md-2">
                    <button class="btn btn-gold">Record payment</button>
                </div>

            </form>
        </div>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Payment</th>
                        <th>Booking</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td>#<?= (int)$r["PaymentID"] ?></td>
                            <td>#<?= (int)$r["BookingID"] ?></td>
                            <td>
                                PKR <?= number_format((float)$r["Amount"], 2) ?>
                            </td>
                            <td><?= e($r["PaymentMethod"]) ?></td>
                            <td><?= e($r["PaymentStatus"]) ?></td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="5">No payment records found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</section>

<?php require __DIR__ . "/../includes/footer.php"; ?>
