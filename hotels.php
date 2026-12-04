
<?php
require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/includes/functions.php";

$rows = query_all(
    $conn,
    "SELECT
        h.*,
        d.Name AS DestinationName
     FROM Hotels h
     JOIN Destinations d
        ON d.DestinationID = h.DestinationID
     WHERE h.IsActive = 1
     ORDER BY h.HotelName"
);

$pageTitle = "Hotels";
require __DIR__ . "/includes/header.php";
?>

<section class="page-hero">
    <div class="container">
        <div class="eyebrow">Stay somewhere special</div>
        <h1>Hotels & stays.</h1>
        <p class="text-white-50 mb-0">
            Browse accommodation connected to your destinations.
        </p>
    </div>
</section>

<section class="section-space">
    <div class="container">

        <div class="row g-4">

            <?php foreach ($rows as $h): ?>
                <div class="col-md-4">
                    <div class="info-card p-4">

                        <i class="bi bi-building feature-icon"></i>

                        <h3 class="h4 mt-3">
                            <?= e($h["HotelName"]) ?>
                        </h3>

                        <p class="muted">
                            <?= e($h["DestinationName"]) ?>
                            ·
                            <?= e($h["Address"]) ?>
                        </p>

                        <p><?= e($h["Description"]) ?></p>

                        <span class="price">
                            From PKR
                            <?= number_format((float)$h["PricePerNight"], 2) ?>
                            / night
                        </span>

                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (empty($rows)): ?>
                <div class="col-12">
                    <div class="empty-state">
                        Hotel listings will appear here when added
                        by an administrator.
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>
</section>

<?php require __DIR__ . "/includes/footer.php"; ?>
