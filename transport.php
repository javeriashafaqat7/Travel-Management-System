
<?php
require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/includes/functions.php";

$rows = query_all(
    $conn,
    "SELECT *
     FROM Transport
     WHERE IsActive = 1
     ORDER BY TransportType"
);

$pageTitle = "Transport";

require __DIR__ . "/includes/header.php";
?>

<section class="page-hero">
    <div class="container">
        <div class="eyebrow">Get there with ease</div>

        <h1>Transportation options.</h1>

        <p class="text-white-50 mb-0">
            Explore available travel transport records.
        </p>
    </div>
</section>

<section class="section-space">
    <div class="container">

        <div class="row g-4">

            <?php foreach ($rows as $t): ?>

                <div class="col-md-4">

                    <div class="info-card p-4">

                        <i class="bi bi-car-front feature-icon"></i>

                        <h3 class="h4 mt-3">
                            <?= e($t["TransportType"]) ?>
                        </h3>

                        <p class="muted">
                            <?= e($t["ProviderName"]) ?>
                        </p>

                        <p>
                            <?= e($t["Description"]) ?>
                        </p>

                        <strong class="price">
                            PKR <?= number_format((float)$t["Price"]) ?>
                        </strong>

                    </div>

                </div>

            <?php endforeach; ?>

            <?php if (empty($rows)): ?>

                <div class="col-12">
                    <div class="empty-state">
                        Transport options will appear here when added
                        by an administrator.
                    </div>
                </div>

            <?php endif; ?>

        </div>

    </div>
</section>

<?php require __DIR__ . "/includes/footer.php"; ?>
