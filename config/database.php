
<?php

$serverName = ".\\SQLEXPRESS";

$connectionOptions = [
    "Database" => "Travel_Management_TSQL_Final",
    "CharacterSet" => "UTF-8",
    "Encrypt" => false,
    "TrustServerCertificate" => true
];

$conn = sqlsrv_connect($serverName, $connectionOptions);

if ($conn === false) {
    error_log(print_r(sqlsrv_errors(), true));

    http_response_code(500);

    exit("SQL Server database connection failed. Please check SQL Server and database configuration.");
}

?>
