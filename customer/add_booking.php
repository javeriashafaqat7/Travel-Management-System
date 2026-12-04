
<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../includes/functions.php";

require_login();

$packageId = (int)($_GET["package"] ?? $_POST["package_id"] ?? 0);

$package = query_one(
    $conn,
    "SELECT
        p.PackageID,
        p.Name,
        p.Price,
        p.DurationDays,
        p.DestinationID,
        d.Name AS DestinationName,
        d.Country
     FROM TravelPackages p
     INNER JOIN Destinations d
        ON p.DestinationID = d.DestinationID
     WHERE p.PackageID = ?
       AND p.IsActive = 1
       AND d.IsActive = 1",
    [$packageId]
);

if (!$package) {
    flash("Package not found.", "danger");
    redirect("customer/packages.php");
}

/* Get hotels in the package destination */

$hotels = query_all(
    $conn,
    "SELECT DISTINCT
        h.HotelID,
        h.HotelName
     FROM Hotels h
     INNER JOIN Rooms r
        ON h.HotelID = r.HotelID
     WHERE h.IsActive = 1
       AND r.IsAvailable = 1
       AND r.TotalRooms > 0
       AND h.DestinationID = ?
     ORDER BY h.HotelName",
    [(int)$package["DestinationID"]]
);

/* Get active transport options */

$transports = query_all(
    $conn,
    "SELECT
        TransportID,
        TransportType,
        ProviderName,
        Description,
        Price
     FROM Transport
     WHERE IsActive = 1
     ORDER BY TransportType",
    []
);

$errorMessage = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $travelDate = $_POST["travel_date"] ?? "";
    $travelers = (int)($_POST["travelers"] ?? 1);

    $hotelId = (int)($_POST["hotel_id"] ?? 0);
    $checkIn = $_POST["check_in"] ?? "";
    $checkOut = $_POST["check_out"] ?? "";

    $transportId = (int)($_POST["transport_id"] ?? 0);

    $pickup = trim($_POST["pickup_location"] ?? "");
    $dropoff = trim($_POST["dropoff_location"] ?? "");

    $minimumTravelDate = date("Y-m-d", strtotime("+1 day"));

    if (
        empty($travelDate) ||
        !strtotime($travelDate) ||
        $travelDate < $minimumTravelDate
    ) {

        $errorMessage = "Please select a valid future travel date.";

    } elseif ($travelers < 1 || $travelers > 20) {

        $errorMessage = "Travelers must be between 1 and 20.";

    } else {

        $selectedTransport = null;
        $roomAllocation = [];

        $total = (float)$package["Price"] * $travelers;
        $hotelAmount = 0;
        $nights = 0;

        /* Validate hotel selection */

        if ($hotelId > 0) {

            $selectedHotel = query_one(
                $conn,
                "SELECT HotelID, HotelName
                 FROM Hotels
                 WHERE HotelID = ?
                   AND DestinationID = ?
                   AND IsActive = 1",
                [
                    $hotelId,
                    (int)$package["DestinationID"]
                ]
            );

            if (!$selectedHotel) {

                $errorMessage = "Selected hotel is not available for this destination.";

            } elseif (
                empty($checkIn) ||
                empty($checkOut) ||
                !strtotime($checkIn) ||
                !strtotime($checkOut) ||
                $checkIn < $travelDate ||
                $checkOut <= $checkIn
            ) {

                $errorMessage = "Please select valid hotel check-in and check-out dates.";

            } else {

                $nights = (int)(
                    (strtotime($checkOut) - strtotime($checkIn)) / 86400
                );

                if ($nights < 1) {
                    $errorMessage = "Hotel stay must be at least one night.";
                }
            }
        }

        /* Validate transport */

        if (empty($errorMessage) && $transportId > 0) {

            $selectedTransport = query_one(
                $conn,
                "SELECT
                    TransportID,
                    TransportType,
                    ProviderName,
                    Price
                 FROM Transport
                 WHERE TransportID = ?
                   AND IsActive = 1",
                [$transportId]
            );

            if (!$selectedTransport) {

                $errorMessage = "Selected transport is not available.";

            } elseif (empty($pickup) || empty($dropoff)) {

                $errorMessage = "Please enter pickup and drop-off locations.";
            }
        }

        /* Start SQL Server transaction */

        if (empty($errorMessage)) {

            $transactionStarted = false;

            try {

                if (!sqlsrv_begin_transaction($conn)) {
                    throw new Exception("Transaction could not be started.");
                }

                $transactionStarted = true;

                /*
                 * Automatically allocate multiple rooms.
                 * TotalRooms tells us how many physical rooms
                 * exist for each room type.
                 *
                 * Existing overlapping reservations are excluded.
                 */

                if ($hotelId > 0) {

                    $availableRooms = query_all(
                        $conn,
                        "SELECT
                            r.RoomID,
                            r.RoomType,
                            r.Capacity,
                            r.PricePerNight,
                            r.TotalRooms,

                            ISNULL(
                                (
                                    SELECT COUNT(*)
                                    FROM HotelReservations hr
                                    WHERE hr.RoomID = r.RoomID
                                      AND hr.Status <> 'Cancelled'
                                      AND hr.CheckIn < ?
                                      AND hr.CheckOut > ?
                                ),
                                0
                            ) AS ReservedRooms

                         FROM Rooms r WITH (UPDLOCK, HOLDLOCK)

                         INNER JOIN Hotels h
                            ON r.HotelID = h.HotelID

                         WHERE h.HotelID = ?
                           AND h.IsActive = 1
                           AND h.DestinationID = ?
                           AND r.IsAvailable = 1
                           AND r.TotalRooms > 0

                         ORDER BY r.PricePerNight",
                        [
                            $checkOut,
                            $checkIn,
                            $hotelId,
                            (int)$package["DestinationID"]
                        ]
                    );

                    /*
                     * Calculate remaining inventory
                     */

                    $roomOptions = [];

                    foreach ($availableRooms as $room) {

                        $remainingRooms =
                            (int)$room["TotalRooms"] -
                            (int)$room["ReservedRooms"];

                        if ($remainingRooms > 0) {

                            $room["RemainingRooms"] = $remainingRooms;

                            $roomOptions[] = $room;
                        }
                    }

                    /*
                     * Prefer rooms with lower price per guest capacity.
                     * If equal, prefer higher capacity.
                     */

                    usort(
                        $roomOptions,
                        function ($a, $b) {

                            $ratioA =
                                (float)$a["PricePerNight"] /
                                max(1, (int)$a["Capacity"]);

                            $ratioB =
                                (float)$b["PricePerNight"] /
                                max(1, (int)$b["Capacity"]);

                            if ($ratioA == $ratioB) {
                                return (int)$b["Capacity"] -
                                       (int)$a["Capacity"];
                            }

                            return $ratioA <=> $ratioB;
                        }
                    );

                    /*
                     * Assign rooms until all travelers are accommodated.
                     */

                    $remainingTravelers = $travelers;

                    foreach ($roomOptions as $room) {

                        $capacity = (int)$room["Capacity"];
                        $availableCount = (int)$room["RemainingRooms"];

                        while (
                            $availableCount > 0 &&
                            $remainingTravelers > 0
                        ) {

                            $guestsInRoom = min(
                                $capacity,
                                $remainingTravelers
                            );

                            $roomAllocation[] = [
                                "RoomID" => (int)$room["RoomID"],
                                "RoomType" => $room["RoomType"],
                                "Capacity" => $capacity,
                                "Guests" => $guestsInRoom,
                                "PricePerNight" => (float)$room["PricePerNight"]
                            ];

                            $hotelAmount +=
                                (float)$room["PricePerNight"] * $nights;

                            $remainingTravelers -= $guestsInRoom;

                            $availableCount--;
                        }

                        if ($remainingTravelers <= 0) {
                            break;
                        }
                    }

                    /*
                     * If the selected hotel cannot accommodate
                     * everyone, cancel the transaction.
                     */

                    if ($remainingTravelers > 0) {

                        throw new Exception(
                            "This hotel does not have enough available rooms for all travelers on your selected dates. Please choose another hotel or dates."
                        );
                    }

                    $total += $hotelAmount;
                }

                /* Add transport price */

                if ($transportId > 0) {

                    $total += (float)$selectedTransport["Price"];
                }

                /*
                 * Insert main booking and retrieve BookingID.
                 */

                $bookingStatement = sqlsrv_query(
                    $conn,
                    "INSERT INTO Bookings
                    (
                        UserID,
                        PackageID,
                        BookingDate,
                        TravelDate,
                        NumberOfTravelers,
                        TotalAmount,
                        Status
                    )
                    OUTPUT INSERTED.BookingID
                    VALUES (?, ?, SYSDATETIME(), ?, ?, ?, 'Pending')",
                    [
                        (int)$_SESSION["user_id"],
                        $packageId,
                        $travelDate,
                        $travelers,
                        $total
                    ]
                );

                if ($bookingStatement === false) {
                    throw new Exception("Booking could not be created.");
                }

                $bookingRow = sqlsrv_fetch_array(
                    $bookingStatement,
                    SQLSRV_FETCH_ASSOC
                );

                sqlsrv_free_stmt($bookingStatement);

                if (!$bookingRow || empty($bookingRow["BookingID"])) {
                    throw new Exception("Booking ID could not be generated.");
                }

                $bookingId = (int)$bookingRow["BookingID"];

                /*
                 * Save lead traveler details.
                 */

                $detailsStatement = sqlsrv_query(
                    $conn,
                    "INSERT INTO BookingDetails
                    (
                        BookingID,
                        TravelerName,
                        TravelerAge
                    )
                    VALUES (?, ?, ?)",
                    [
                        $bookingId,
                        $_SESSION["user_name"],
                        18
                    ]
                );

                if ($detailsStatement === false) {
                    throw new Exception("Traveler details could not be saved.");
                }

                sqlsrv_free_stmt($detailsStatement);

                /*
                 * Save every allocated physical room.
                 * The same RoomID can appear multiple times,
                 * up to its TotalRooms quantity.
                 */

                foreach ($roomAllocation as $allocatedRoom) {

                    $hotelStatement = sqlsrv_query(
                        $conn,
                        "INSERT INTO HotelReservations
                        (
                            BookingID,
                            RoomID,
                            CheckIn,
                            CheckOut,
                            Guests,
                            Status
                        )
                        VALUES (?, ?, ?, ?, ?, 'Pending')",
                        [
                            $bookingId,
                            $allocatedRoom["RoomID"],
                            $checkIn,
                            $checkOut,
                            $allocatedRoom["Guests"]
                        ]
                    );

                    if ($hotelStatement === false) {
                        throw new Exception("Hotel reservation could not be saved.");
                    }

                    sqlsrv_free_stmt($hotelStatement);
                }

                /*
                 * Save transport booking.
                 */

                if ($transportId > 0) {

                    $transportStatement = sqlsrv_query(
                        $conn,
                        "INSERT INTO BookingTransport
                        (
                            BookingID,
                            TransportID,
                            TravelDate,
                            PickupLocation,
                            DropoffLocation,
                            Passengers,
                            PriceAtBooking
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?)",
                        [
                            $bookingId,
                            $transportId,
                            $travelDate,
                            $pickup,
                            $dropoff,
                            $travelers,
                            (float)$selectedTransport["Price"]
                        ]
                    );

                    if ($transportStatement === false) {
                        throw new Exception("Transport booking could not be saved.");
                    }

                    sqlsrv_free_stmt($transportStatement);
                }

                /*
                 * Commit all booking records together.
                 */

                if (!sqlsrv_commit($conn)) {
                    throw new Exception("Booking could not be committed.");
                }

                $transactionStarted = false;

                flash(
                    "Your package, hotel and transport booking has been submitted successfully."
                );

                redirect("customer/bookings.php");

            } catch (Throwable $e) {

                if ($transactionStarted) {
                    sqlsrv_rollback($conn);
                }

                error_log($e->getMessage());

                if (
                    strpos(
                        $e->getMessage(),
                        "This hotel does not have enough available rooms"
                    ) === 0
                ) {

                    $errorMessage = $e->getMessage();

                } else {

                    $errorMessage = "Booking could not be completed. Please check your database tables and try again.";
                }
            }
        }
    }
}

$pageTitle = "Book package";

require __DIR__ . "/../includes/header.php";

?>

<section class="section-space">

    <div class="container" style="max-width: 760px;">

        <div class="form-card">

            <div class="section-kicker">
                Reserve your experience
            </div>

            <h1 class="section-title">
                <?= e($package["Name"]) ?>
            </h1>

            <div class="badge-soft mb-3">
                <?= e($package["DestinationName"]) ?>,
                <?= e($package["Country"]) ?>
            </div>

            <p class="price">
                PKR <?= number_format((float)$package["Price"]) ?>
                per traveler
            </p>

            <?php if (!empty($errorMessage)): ?>

                <div class="alert alert-danger">
                    <?= e($errorMessage) ?>
                </div>

            <?php endif; ?>

            <form method="post">

                <input
                    type="hidden"
                    name="package_id"
                    value="<?= $packageId ?>"
                >

                <!-- Travel Date -->

                <div class="mb-3">

                    <label class="form-label">
                        Travel Date
                    </label>

                    <input
                        class="form-control"
                        type="date"
                        name="travel_date"
                        min="<?= date("Y-m-d", strtotime("+1 day")) ?>"
                        value="<?= e($_POST["travel_date"] ?? "") ?>"
                        required
                    >

                </div>

                <!-- Travelers -->

                <div class="mb-4">

                    <label class="form-label">
                        Number of Travelers
                    </label>

                    <input
                        class="form-control"
                        type="number"
                        name="travelers"
                        min="1"
                        max="20"
                        value="<?= e($_POST["travelers"] ?? "1") ?>"
                        required
                    >

                    <small class="text-muted">
                        Hotel rooms will be allocated automatically according to traveler count.
                    </small>

                </div>

                <hr>

                <h4>Hotel Booking (Optional)</h4>

                <p class="text-muted">
                    Select a hotel. The system will automatically select enough rooms for all travelers.
                </p>

                <!-- Hotel Selection -->

                <div class="mb-3">

                    <label class="form-label">
                        Select Hotel
                    </label>

                    <select
                        class="form-select"
                        name="hotel_id"
                    >

                        <option value="">
                            No Hotel Required
                        </option>

                        <?php foreach ($hotels as $hotel): ?>

                            <option
                                value="<?= (int)$hotel["HotelID"] ?>"
                                <?= (($_POST["hotel_id"] ?? "") == $hotel["HotelID"]) ? "selected" : "" ?>
                            >
                                <?= e($hotel["HotelName"]) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <?php if (!$hotels): ?>

                        <small class="text-muted">
                            No hotels are currently available for this destination.
                        </small>

                    <?php endif; ?>

                </div>

                <!-- Hotel Dates -->

                <div class="row">

                    <div class="col-md-6 mb-3">

                        <label class="form-label">
                            Hotel Check-in
                        </label>

                        <input
                            class="form-control"
                            type="date"
                            name="check_in"
                            min="<?= date("Y-m-d", strtotime("+1 day")) ?>"
                            value="<?= e($_POST["check_in"] ?? "") ?>"
                        >

                    </div>

                    <div class="col-md-6 mb-3">

                        <label class="form-label">
                            Hotel Check-out
                        </label>

                        <input
                            class="form-control"
                            type="date"
                            name="check_out"
                            min="<?= date("Y-m-d", strtotime("+2 days")) ?>"
                            value="<?= e($_POST["check_out"] ?? "") ?>"
                        >

                    </div>

                </div>

                <hr>

                <h4>Transport Booking (Optional)</h4>

                <p class="text-muted">
                    Select transport to include it in your package booking.
                </p>

                <!-- Transport Selection -->

                <div class="mb-3">

                    <label class="form-label">
                        Select Transport
                    </label>

                    <select
                        class="form-select"
                        name="transport_id"
                    >

                        <option value="">
                            No Transport Required
                        </option>

                        <?php foreach ($transports as $transport): ?>

                            <option
                                value="<?= (int)$transport["TransportID"] ?>"
                                <?= (($_POST["transport_id"] ?? "") == $transport["TransportID"]) ? "selected" : "" ?>
                            >

                                <?= e($transport["TransportType"]) ?>

                                -

                                <?= e($transport["ProviderName"]) ?>

                                -

                                PKR <?= number_format((float)$transport["Price"]) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Pickup Location -->

                <div class="mb-3">

                    <label class="form-label">
                        Pickup Location
                    </label>

                    <input
                        class="form-control"
                        type="text"
                        name="pickup_location"
                        placeholder="Enter pickup location"
                        value="<?= e($_POST["pickup_location"] ?? "") ?>"
                    >

                </div>

                <!-- Drop-off Location -->

                <div class="mb-4">

                    <label class="form-label">
                        Drop-off Location
                    </label>

                    <input
                        class="form-control"
                        type="text"
                        name="dropoff_location"
                        placeholder="Enter drop-off location"
                        value="<?= e($_POST["dropoff_location"] ?? "") ?>"
                    >

                </div>

                <button type="submit" class="btn btn-gold w-100">
                    Confirm Booking
                </button>

            </form>

        </div>

    </div>

</section>

<?php require __DIR__ . "/../includes/footer.php"; ?>
