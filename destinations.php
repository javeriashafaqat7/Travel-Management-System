
<?php
require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/includes/functions.php";

$q = trim($_GET["q"] ?? "");

$sql = "SELECT *
        FROM Destinations
        WHERE IsActive = 1";

$params = [];

if ($q !== "") {
    $sql .= " AND (Name LIKE ? OR Country LIKE ?)";
    $params = ["%$q%", "%$q%"];
}

$sql .= " ORDER BY Name";

$rows = query_all($conn, $sql, $params);

$pageTitle = "Destinations";
require __DIR__ . "/includes/header.php";
?>

<section class="page-hero">
    <div class="container">
        <div class="eyebrow">Find your somewhere</div>
        <h1>Places that stay with you.</h1>
        <p class="mb-0 text-white-50">
            Explore destinations and find the journey that feels right.
        </p>
    </div>
</section>

<section class="section-space">
    <div class="container">

        <form class="row g-2 mb-4" method="get">
            <div class="col-md-6">
                <input
                    class="form-control"
                    name="q"
                    value="<?= e($q) ?>"
                    placeholder="Search destination or country"
                >
            </div>

            <div class="col-auto">
                <button class="btn btn-gold">Search</button>
            </div>
        </form>

        <div class="row g-4">

            <?php foreach ($rows as $d): ?>
                <div class="col-md-4 reveal">
                    <div class="destination-card">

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

                            <a
                                class="btn btn-outline-gold btn-sm"
                                href="packages.php?destination=<?= (int)$d["DestinationID"] ?>"
                            >
                                View packages
                            </a>
                        </div>

                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (empty($rows)): ?>
                <div class="col-12">
                    <div class="empty-state">
                        No destinations found. Please try another search.
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>
</section>

<?php require __DIR__ . "/includes/footer.php"; ?>
