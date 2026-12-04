
<?php
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../includes/functions.php";
require_admin();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $destinationID = (int)($_POST["destination"] ?? 0);
    $name = trim($_POST["name"] ?? "");
    $address = trim($_POST["address"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $price = (float)($_POST["price"] ?? 0);

    if ($destinationID > 0 && $name !== "" && $price > 0) {
        $s = run_query(
            $conn,
            "INSERT INTO Hotels
             (DestinationID, HotelName, Address, Description, PricePerNight)
             VALUES (?, ?, ?, ?, ?)",
            [$destinationID, $name, $address, $description, $price]
        );

        flash(
            $s ? "Hotel added." : "Could not add hotel.",
            $s ? "success" : "danger"
        );
    } else {
        flash("Please enter valid hotel details.", "danger");
    }

    redirect("admin/hotels.php");
}

$d = query_all(
    $conn,
    "SELECT DestinationID, Name
     FROM Destinations
     WHERE IsActive = 1
     ORDER BY Name"
);

$rows = query_all(
    $conn,
    "SELECT h.*, d.Name AS DestinationName
     FROM Hotels h
     JOIN Destinations d ON d.DestinationID = h.DestinationID
     ORDER BY h.HotelID DESC"
);

$pageTitle = "Manage hotels";
require __DIR__ . "/../includes/header.php";
?>

<section class="section-space">
    <div class="container">

        <h1 class="section-title">Hotel management</h1>

        <div class="form-card mb-4">
            <form method="post" class="row g-2">

                <div class="col-md-3">
                    <input class="form-control" name="name"
                           placeholder="Hotel name" required>
                </div>

                <div class="col-md-2">
                    <select class="form-select" name="destination" required>
                        <option value="">Destination</option>

                        <?php foreach ($d as $x): ?>
                            <option value="<?= (int)$x["DestinationID"] ?>">
                                <?= e($x["Name"]) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <input class="form-control" name="address"
                           placeholder="Address">
                </div>

                <div class="col-md-2">
                    <input class="form-control" name="price"
                           type="number" step="0.01" min="0.01"
                           placeholder="Price/night" required>
                </div>

                <div class="col-md-2">
                    <input class="form-control" name="description"
                           placeholder="Description">
                </div>

                <div class="col-12">
                    <button class="btn btn-gold">Add hotel</button>
                </div>

            </form>
        </div>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Hotel</th>
                        <th>Destination</th>
                        <th>Address</th>
                        <th>Price/night</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?= e($r["HotelName"]) ?></td>
                            <td><?= e($r["DestinationName"]) ?></td>
                            <td><?= e($r["Address"]) ?></td>
                            <td>
                                PKR <?= number_format((float)$r["PricePerNight"], 2) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="4">No hotels found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</section>

<?php require __DIR__ . "/../includes/footer.php"; ?>
