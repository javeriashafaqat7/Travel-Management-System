
<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../includes/functions.php";

require_admin();

function get_dashboard_count($conn, $sql) {
    $result = query_one($conn, $sql);
    return (int)($result["N"] ?? 0);
}

// Dashboard Statistics
$stats = [

    "Customers" => get_dashboard_count(
        $conn,
        "SELECT COUNT(*) AS N FROM Users WHERE Role = 'Customer'"
    ),

    "Total Bookings" => get_dashboard_count(
        $conn,
        "SELECT COUNT(*) AS N FROM Bookings"
    ),

    "Pending Bookings" => get_dashboard_count(
        $conn,
        "SELECT COUNT(*) AS N FROM Bookings WHERE Status = 'Pending'"
    ),

    "Destinations" => get_dashboard_count(
        $conn,
        "SELECT COUNT(*) AS N FROM Destinations"
    ),

    "Travel Packages" => get_dashboard_count(
        $conn,
        "SELECT COUNT(*) AS N FROM TravelPackages"
    ),

    "Hotels" => get_dashboard_count(
        $conn,
        "SELECT COUNT(*) AS N FROM Hotels"
    ),

    "Transport Options" => get_dashboard_count(
        $conn,
        "SELECT COUNT(*) AS N FROM Transport"
    )
];

// Total Revenue
$revenueResult = query_one(
    $conn,
    "SELECT ISNULL(SUM(Amount), 0) AS N
     FROM Payments
     WHERE PaymentStatus = 'Paid'"
);

$stats["Revenue"] = (float)($revenueResult["N"] ?? 0);

// Latest 8 Bookings
$recent = query_all(
    $conn,
    "SELECT TOP 8
        b.BookingID,
        u.Name,
        p.Name AS PackageName,
        b.TotalAmount,
        b.Status,
        b.BookingDate
    FROM Bookings b
    JOIN Users u ON u.UserID = b.UserID
    LEFT JOIN TravelPackages p ON p.PackageID = b.PackageID
    ORDER BY b.BookingDate DESC"
);

$pageTitle = "Admin dashboard";

require __DIR__ . "/../includes/header.php";

?>

<section class="page-hero">

    <div class="container">

        <div class="eyebrow">Wayfarer administration</div>

        <h1>Admin dashboard</h1>

        <p class="text-white-50">
            Manage your travel platform and monitor all operations.
        </p>

    </div>

</section>

<div class="container section-space">

    <!-- Statistics -->

    <div class="row g-3 mb-5">

        <?php foreach ($stats as $label => $value): ?>

            <div class="col-md-3 col-sm-6">

                <div class="stat-card h-100">

                    <div class="muted">
                        <?= e($label) ?>
                    </div>

                    <?php if ($label === "Revenue"): ?>

                        <h2 class="mt-2">
                            PKR <?= number_format((float)$value) ?>
                        </h2>

                    <?php else: ?>

                        <h2 class="mt-2">
                            <?= number_format((int)$value) ?>
                        </h2>

                    <?php endif; ?>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

    <!-- Dashboard Content -->

    <div class="row g-4">

        <!-- Sidebar -->

        <div class="col-lg-3">

            <div class="dashboard-sidebar">

                <h5 class="text-white mb-3">
                    Management
                </h5>

                <a href="destinations.php">Destinations</a>

                <a href="packages.php">Travel Packages</a>

                <a href="bookings.php">Bookings</a>

                <a href="hotels.php">Hotels</a>

                <a href="transport.php">Transport</a>

                <a href="payments.php">Payments</a>

                <a href="reports.php">Reports</a>

            </div>

        </div>

        <!-- Recent Bookings -->

        <div class="col-lg-9">

            <div class="d-flex justify-content-between align-items-center mb-3">

                <div>

                    <div class="section-kicker">
                        Booking activity
                    </div>

                    <h2 class="h3 mb-0">
                        Latest Bookings
                    </h2>

                </div>

                <a href="bookings.php" class="btn btn-outline-gold btn-sm">
                    View All
                </a>

            </div>

            <div class="table-responsive">

                <table class="table">

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Package</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if ($recent): ?>

                            <?php foreach ($recent as $r): ?>

                                <tr>

                                    <td>
                                        #<?= (int)$r["BookingID"] ?>
                                    </td>

                                    <td>
                                        <?= e($r["Name"]) ?>
                                    </td>

                                    <td>
                                        <?= e($r["PackageName"] ?? "N/A") ?>
                                    </td>

                                    <td>
                                        PKR <?= number_format((float)$r["TotalAmount"]) ?>
                                    </td>

                                    <td>

                                        <span class="badge-soft">
                                            <?= e($r["Status"]) ?>
                                        </span>

                                    </td>

                                    <td>
                                        <?= e(display_date($r["BookingDate"])) ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>

                                <td colspan="6" class="text-center">
                                    No bookings available yet.
                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

<?php require __DIR__ . "/../includes/footer.php"; ?>
