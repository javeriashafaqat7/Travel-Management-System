
<?php
require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/includes/functions.php";

$destination = (int)($_GET["destination"] ?? 0);

$sql = "
    SELECT
        p.*,
        d.Name AS DestinationName,
        d.Country
    FROM TravelPackages p
    JOIN Destinations d
        ON d.DestinationID = p.DestinationID
    WHERE p.IsActive = 1
    AND d.IsActive = 1
";

$params = [];

if ($destination > 0) {
    $sql .= " AND p.DestinationID = ?";
    $params[] = $destination;
}

$sql .= " ORDER BY p.PackageID DESC";

$rows = query_all($conn, $sql, $params);

$pageTitle = "Travel Packages";

require __DIR__ . "/includes/header.php";
?>

<section class="page-hero">
    <div class="container">
        <div class="eyebrow">Experiences, not just itineraries</div>

        <h1>Find your kind of escape.</h1>

        <p class="text-white-50 mb-0">
            Explore thoughtfully planned travel packages.
        </p>
    </div>
</section>

<section class="section-space">
    <div class="container">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

            <div>
                <span class="section-kicker">Explore journeys</span>
                <h2 class="section-title mb-0">Our Travel Packages</h2>
            </div>

            <span class="badge-soft">
                <?= count($rows) ?> Packages Available
            </span>

        </div>

        <div class="row g-4">

            <?php foreach ($rows as $p): ?>

                <div class="col-md-4 reveal">

                    <div class="package-card">

                        <img
                            src="<?= e($p["ImageURL"] ?: "https://images.unsplash.com/photo-1501785888041-af3ef285b470?w=900") ?>"
                            alt="<?= e($p["Name"]) ?>"
                            loading="lazy"
                        >

                        <div class="card-body">

                            <span class="badge-soft">
                                <?= e($p["DestinationName"]) ?>,
                                <?= e($p["Country"]) ?>
                            </span>

                            <h3 class="h4 mt-3">
                                <?= e($p["Name"]) ?>
                            </h3>

                            <p class="muted">
                                <?= e($p["Description"]) ?>
                            </p>

                            <div class="d-flex justify-content-between align-items-center">

                                <span class="muted">
                                    <i class="bi bi-calendar3"></i>
                                    <?= (int)$p["DurationDays"] ?> days
                                </span>

                                <strong class="price">
                                    PKR <?= number_format((float)$p["Price"]) ?>
                                </strong>

                            </div>

                            <a
                                href="<?= is_logged_in()
                                    ? url("customer/add_booking.php?package=" . (int)$p["PackageID"])
                                    : url("auth/login.php") ?>"
                                class="btn btn-gold w-100 mt-3"
                            >
                                Book this package
                            </a>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

            <?php if (empty($rows)): ?>

                <div class="col-12">
                    <div class="empty-state">
                        No packages available yet.
                    </div>
                </div>

            <?php endif; ?>

        </div>

    </div>
</section>

<?php require __DIR__ . "/includes/footer.php"; ?>
