
<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../includes/functions.php";

require_admin();

// Update booking status
if (isset($_POST["booking_id"], $_POST["status"])) {

    $bookingId = (int)$_POST["booking_id"];
    $status = $_POST["status"];

    $allowedStatuses = [
        "Pending",
        "Confirmed",
        "Cancelled",
        "Completed"
    ];

    if ($bookingId > 0 && in_array($status, $allowedStatuses, true)) {

        $updated = run_query(
            $conn,
            "UPDATE Bookings
             SET Status = ?
             WHERE BookingID = ?",
            [$status, $bookingId]
        );

        if ($updated) {
            flash("Booking status updated.");
        } else {
            flash("Could not update booking status.", "danger");
        }

    } else {

        flash("Invalid booking information.", "danger");
    }

    redirect("admin/bookings.php");
}

// Fetch all bookings
$rows = query_all(
    $conn,
    "SELECT
        b.*,
        u.Name AS Customer,
        p.Name AS PackageName
     FROM Bookings b
     JOIN Users u ON u.UserID = b.UserID
     LEFT JOIN TravelPackages p ON p.PackageID = b.PackageID
     ORDER BY b.BookingDate DESC"
);

$pageTitle = "Manage bookings";

require __DIR__ . "/../includes/header.php";

?>

<section class="section-space">

    <div class="container">

        <h1 class="section-title">
            Booking management
        </h1>

        <div class="table-responsive">

            <table class="table">

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Package</th>
                        <th>Date</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Update</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if ($rows): ?>

                        <?php foreach ($rows as $r): ?>

                            <tr>

                                <td>
                                    #<?= (int)$r["BookingID"] ?>
                                </td>

                                <td>
                                    <?= e($r["Customer"]) ?>
                                </td>

                                <td>
                                    <?= e($r["PackageName"]) ?>
                                </td>

                                <td>
                                    <?= e(display_date($r["TravelDate"])) ?>
                                </td>

                                <td>
                                    PKR <?= number_format((float)$r["TotalAmount"]) ?>
                                </td>

                                <td>
                                    <?= e($r["Status"]) ?>
                                </td>

                                <td>

                                    <form method="post" class="d-flex gap-1">

                                        <input
                                            type="hidden"
                                            name="booking_id"
                                            value="<?= (int)$r["BookingID"] ?>"
                                        >

                                        <select
                                            class="form-select form-select-sm"
                                            name="status"
                                        >

                                            <?php foreach (
                                                ["Pending", "Confirmed", "Cancelled", "Completed"]
                                                as $s
                                            ): ?>

                                                <option
                                                    value="<?= e($s) ?>"
                                                    <?= $r["Status"] === $s ? "selected" : "" ?>
                                                >
                                                    <?= e($s) ?>
                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                        <button
                                            type="submit"
                                            class="btn btn-sm btn-gold"
                                        >
                                            Save
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="text-center">
                                No bookings available.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</section>

<?php require __DIR__ . "/../includes/footer.php"; ?>
