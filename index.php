
<?php
require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/includes/functions.php";

$destinations = query_all(
    $conn,
    "SELECT TOP 3
        DestinationID,
        Name,
        Country,
        Description,
        ImageURL
     FROM Destinations
     WHERE IsActive = 1
     ORDER BY DestinationID DESC"
);

$packages = query_all(
    $conn,
    "SELECT TOP 3
        p.PackageID,
        p.Name,
        p.DurationDays,
        p.Price,
        d.Name AS DestinationName,
        p.ImageURL
     FROM TravelPackages p
     JOIN Destinations d
        ON d.DestinationID = p.DestinationID
     WHERE p.IsActive = 1
     ORDER BY p.PackageID DESC"
);

$pageTitle = "Discover your next journey";
require __DIR__ . "/includes/header.php";
?>

<section class="hero">
    <div class="container">
        <div class="hero-content">

            <div class="eyebrow">
                Curated journeys · Unforgettable memories
            </div>

            <h1>The world is<br>closer than you think.</h1>

            <p>
                Discover remarkable places, thoughtfully designed escapes
                and travel experiences worth remembering.
            </p>

            <a href="packages.php" class="btn btn-gold mt-3">
                Explore journeys
                <i class="bi bi-arrow-up-right ms-2"></i>
            </a>

            <div class="search-panel">
                <form action="destinations.php" method="get"
                      class="row g-3 align-items-end">

                    <div class="col-md-5">
                        <label class="form-label small fw-bold">
                            Where would you like to go?
                        </label>
                        <input class="form-control" name="q"
                               placeholder="Search a destination">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-bold">
                            Travel style
                        </label>
                        <select class="form-select" name="type">
                            <option value="">Any experience</option>
                            <option>Adventure</option>
                            <option>Family</option>
                            <option>Luxury</option>
                            <option>Nature</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <button class="btn btn-gold w-100">
                            Find a trip
                        </button>
                    </div>

                </form>
            </div>

        </div>
    </div>
</section>

<section class="section-space">
    <div class="container">

        <div class="d-flex justify-content-between flex-wrap align-items-end mb-4">
            <div>
                <div class="section-kicker">The world awaits</div>
                <h2 class="section-title">Explore destinations</h2>
                <p class="section-sub">
                    From quiet mountain valleys to vibrant city escapes.
                </p>
            </div>

            <a href="destinations.php" class="btn btn-outline-gold">
                View all destinations
            </a>
        </div>

        <div class="row g-4">

            <?php foreach ($destinations as $d): ?>
                <div class="col-md-4 reveal">
                    <article class="destination-card">

                        <img
                            src="<?= e($d["ImageURL"] ?: "https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=900") ?>"
                            alt="<?= e($d["Name"]) ?>"
                        >

                        <div class="card-body">
                            <span class="section-kicker">
                                <?= e($d["Country"]) ?>
                            </span>

                            <h3 class="h4 mt-2">
                                <?= e($d["Name"]) ?>
                            </h3>

                            <p class="muted">
                                <?= e($d["Description"]) ?>
                            </p>

                            <a class="text-decoration-none fw-bold"
                               href="packages.php?destination=<?= (int)$d["DestinationID"] ?>">
                                Explore packages
                                <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>

                    </article>
                </div>
            <?php endforeach; ?>

            <?php if (!$destinations): ?>
                <div class="col-12">
                    <div class="empty-state">
                        Add destinations from the admin dashboard
                        to display them here.
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>
</section>

<section class="feature-band section-space">
    <div class="container">
        <div class="row g-4 text-center">

            <div class="col-md-3">
                <i class="bi bi-globe2 feature-icon"></i>
                <h5 class="mt-3">Curated destinations</h5>
                <p class="footer-muted">
                    Places selected for memorable experiences.
                </p>
            </div>

            <div class="col-md-3">
                <i class="bi bi-shield-check feature-icon"></i>
                <h5 class="mt-3">Reliable reservations</h5>
                <p class="footer-muted">
                    Organized bookings in one place.
                </p>
            </div>

            <div class="col-md-3">
                <i class="bi bi-wallet2 feature-icon"></i>
                <h5 class="mt-3">Clear payments</h5>
                <p class="footer-muted">
                    Track payment records with ease.
                </p>
            </div>

            <div class="col-md-3">
                <i class="bi bi-headset feature-icon"></i>
                <h5 class="mt-3">Travel support</h5>
                <p class="footer-muted">
                    Your trip details, all together.
                </p>
            </div>

        </div>
    </div>
</section>

<section class="section-space">
    <div class="container">

        <div class="section-kicker">Made for your next story</div>
        <h2 class="section-title">Popular travel packages</h2>

        <div class="row g-4 mt-2">

            <?php foreach ($packages as $p): ?>
                <div class="col-md-4 reveal">
                    <div class="package-card">

                        <img
                            src="<?= e($p["ImageURL"] ?: "https://images.unsplash.com/photo-1501785888041-af3ef285b470?w=900") ?>"
                            alt="<?= e($p["Name"]) ?>"
                        >

                        <div class="card-body">

                            <span class="muted small">
                                <?= e($p["DestinationName"]) ?>
                                ·
                                <?= (int)$p["DurationDays"] ?> days
                            </span>

                            <h3 class="h4 mt-2">
                                <?= e($p["Name"]) ?>
                            </h3>

                            <div class="d-flex justify-content-between align-items-center">
                                <span class="price">
                                    PKR <?= number_format((float)$p["Price"]) ?>
                                </span>

                                <a href="packages.php"
                                   class="btn btn-outline-gold btn-sm">
                                    Details
                                </a>
                            </div>

                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (!$packages): ?>
                <div class="col-12">
                    <div class="empty-state">
                        Travel packages will appear here once added
                        by an administrator.
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>
</section>

<?php require __DIR__ . "/includes/footer.php"; ?>
