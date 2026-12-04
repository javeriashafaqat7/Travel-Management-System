
<?php
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../includes/functions.php";

require_login();

$uid = $_SESSION["user_id"];

// Total bookings
$countResult = query_one(
    $conn,
    "SELECT COUNT(*) AS Total FROM Bookings WHERE UserID = ?",
    [$uid]
);

$count = $countResult["Total"] ?? 0;

// Total paid amount
$paidResult = query_one(
    $conn,
    "SELECT ISNULL(SUM(p.Amount), 0) AS Total
     FROM Payments p
     JOIN Bookings b ON b.BookingID = p.BookingID
     WHERE b.UserID = ? AND p.PaymentStatus = 'Paid'",
    [$uid]
);

$paid = $paidResult["Total"] ?? 0;

// Recent 5 bookings
$recent = query_all(
    $conn,
    "SELECT TOP 5
        b.BookingID,
        b.BookingDate,
        b.Status,
        b.TotalAmount,
        p.Name AS PackageName
     FROM Bookings b
     LEFT JOIN TravelPackages p ON p.PackageID = b.PackageID
     WHERE b.UserID = ?
     ORDER BY b.BookingDate DESC",
    [$uid]
);

$pageTitle = "My dashboard";
require __DIR__ . "/../includes/header.php";
?>

<section class="page-hero">
    <div class="container">
        <div class="eyebrow">Your travel space</div>
        <h1>Welcome, <?= e($_SESSION["user_name"]) ?>.</h1>
        <p class="text-white-50">
            Your journeys and reservations, together in one place.
        </p>
    </div>
</section>

<div class="container section-space">

    <div class="row g-4 mb-4">

        <div class="col-md-4">
            <div class="stat-card">
                <i class="bi bi-calendar2-check"></i>
                <h2 class="mt-3"><?= (int)$count ?></h2>
                <span class="muted">Total bookings</span>
            </div>
        </div>

        <div class="col-md-4">
            <div class="stat-card">
                <i class="bi bi-wallet2"></i>
                <h2 class="mt-3">
                    PKR <?= number_format((float)$paid) ?>
                </h2>
                <span class="muted">Payments recorded</span>
            </div>
        </div>

        <div class="col-md-4">
            <div class="stat-card">
                <i class="bi bi-compass"></i>
                <h2 class="mt-3">Explore</h2>
                <a href="../packages.php">Find your next trip</a>
            </div>
        </div>

    </div>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h3">Recent bookings</h2>
        <a href="bookings.php">View all</a>
    </div>

    <div class="table-responsive">
        <table class="table">

            <thead>
                <tr>
                    <th>Booking #</th>
                    <th>Package</th>
                    <th>Date</th>
                    <th>Amount</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($recent as $b): ?>
                    <tr>
                        <td>#<?= (int)$b["BookingID"] ?></td>

                        <td><?= e($b["PackageName"]) ?></td>

                        <td>
                            <?= e(display_date($b["BookingDate"])) ?>
                        </td>

                        <td>
                            PKR <?= number_format((float)$b["TotalAmount"]) ?>
                        </td>

                        <td>
                            <span class="badge-soft">
                                <?= e($b["Status"]) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$recent): ?>
                    <tr>
                        <td colspan="5">
                            No bookings yet.
                            <a href="../packages.php">Explore packages</a>.
                        </td>
                    </tr>
                <?php endif; ?>

            </tbody>

        </table>
    </div>

</div>

<?php require __DIR__ . "/../includes/footer.php"; ?>
