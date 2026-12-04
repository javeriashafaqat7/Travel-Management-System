
<?php
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../includes/functions.php";
require_admin();

$popular = query_all(
    $conn,
    "SELECT
        d.Name,
        COUNT(b.BookingID) AS BookingCount
     FROM Destinations d
     LEFT JOIN TravelPackages p
        ON p.DestinationID = d.DestinationID
     LEFT JOIN Bookings b
        ON b.PackageID = p.PackageID
     GROUP BY d.Name
     ORDER BY BookingCount DESC"
);

$revenue = query_all(
    $conn,
    "SELECT
        YEAR(PaymentDate) AS [Year],
        MONTH(PaymentDate) AS [Month],
        SUM(Amount) AS Revenue
     FROM Payments
     WHERE PaymentStatus = 'Paid'
     GROUP BY YEAR(PaymentDate), MONTH(PaymentDate)
     ORDER BY [Year] DESC, [Month] DESC"
);

$pageTitle = "Reports";
require __DIR__ . "/../includes/header.php";
?>

<section class="section-space">
    <div class="container">

        <div class="section-kicker">Insights</div>
        <h1 class="section-title">Management reports</h1>

        <div class="row g-4">

            <div class="col-lg-6">
                <div class="form-card">
                    <h3 class="h4">Destination popularity</h3>

                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Destination</th>
                                    <th>Bookings</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($popular as $r): ?>
                                    <tr>
                                        <td><?= e($r["Name"]) ?></td>
                                        <td><?= (int)$r["BookingCount"] ?></td>
                                    </tr>
                                <?php endforeach; ?>

                                <?php if (empty($popular)): ?>
                                    <tr>
                                        <td colspan="2">No destination data found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="form-card">
                    <h3 class="h4">Monthly revenue</h3>

                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Period</th>
                                    <th>Revenue</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($revenue as $r): ?>
                                    <tr>
                                        <td>
                                            <?= (int)$r["Month"] ?> /
                                            <?= (int)$r["Year"] ?>
                                        </td>
                                        <td>
                                            PKR <?= number_format((float)$r["Revenue"], 2) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>

                                <?php if (empty($revenue)): ?>
                                    <tr>
                                        <td colspan="2">No revenue records found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<?php require __DIR__ . "/../includes/footer.php"; ?>
