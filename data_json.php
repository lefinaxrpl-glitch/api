<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

function response($data, $status = 200)
{
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE
    );

    exit;
}


// Menangani OPTIONS
if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}


// ==========================
// KONEKSI DATABASE
// ==========================

$conn = new mysqli(
    "localhost",
    "root",
    "",
    "data_api"
);

if ($conn->connect_error) {

    response([
        "status" => "error",
        "message" => "Koneksi database gagal: " .
                     $conn->connect_error
    ], 500);

}

$conn->set_charset("utf8mb4");


// ==========================
// METHOD
// ==========================

$method = $_SERVER["REQUEST_METHOD"];


// ==========================
// ID
// ==========================

$id = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);


// ==========================
// INPUT JSON
// ==========================

$rawInput = file_get_contents("php://input");

$input = json_decode(
    $rawInput,
    true
);

if (!is_array($input)) {
    $input = [];
}


// ==========================
// GET
// ==========================

if ($method === "GET") {

    if ($id) {

        $stmt = $conn->prepare(
            "SELECT * FROM users WHERE id = ?"
        );

        $stmt->bind_param("i", $id);

    } else {

        $stmt = $conn->prepare(
            "SELECT * FROM users ORDER BY id DESC"
        );

    }


    if (!$stmt) {

        response([
            "status" => "error",
            "message" => "Query gagal: " .
                         $conn->error
        ], 500);

    }


    $stmt->execute();

    $result = $stmt->get_result();

    $data = [];


    while ($row = $result->fetch_assoc()) {

        $data[] = [

            "id" => (int)$row["id"],

            "name" => $row["name"],

            "username" => $row["username"],

            "email" => $row["email"],

            "street" => $row["street"] ?? "",

            "suite" => $row["suite"] ?? "",

            "city" => $row["city"] ?? "",

            "zipcode" => $row["zipcode"] ?? "",

            "lat" => $row["lat"] ?? "0.0000",

            "lng" => $row["lng"] ?? "0.0000",

            "phone" => $row["phone"] ?? "",

            "website" => $row["website"] ?? "",

            "company_name" =>
                $row["company_name"] ?? "",

            "catch_phrase" =>
                $row["catch_phrase"] ?? "",

            "bs" => $row["bs"] ?? ""

        ];

    }


    if ($id) {

        if (empty($data)) {

            response([
                "status" => "error",
                "message" => "Data tidak ditemukan"
            ], 404);

        }

        response($data[0]);

    }


    response($data);

}


// ==========================
// POST
// ==========================

if ($method === "POST") {

    // Cek nama
    if (
        !isset($input["name"]) ||
        trim($input["name"]) === ""
    ) {

        response([
            "status" => "error",
            "message" => "Nama wajib diisi"
        ], 422);

    }


    // Cek email
    if (
        !isset($input["email"]) ||
        trim($input["email"]) === ""
    ) {

        response([
            "status" => "error",
            "message" => "Email wajib diisi"
        ], 422);

    }


    $name =
        trim($input["name"]);

    $username =
        trim($input["username"] ?? "");

    $email =
        trim($input["email"]);

    $street =
        trim($input["street"] ?? "");

    $suite =
        trim($input["suite"] ?? "");

    $city =
        trim($input["city"] ?? "");

    $zipcode =
        trim($input["zipcode"] ?? "");

    $lat =
        trim($input["lat"] ?? "0.0000");

    $lng =
        trim($input["lng"] ?? "0.0000");

    $phone =
        trim($input["phone"] ?? "");

    $website =
        trim($input["website"] ?? "");

    $company_name =
        trim($input["company_name"] ?? "");

    $catch_phrase =
        trim($input["catch_phrase"] ?? "");

    $bs =
        trim($input["bs"] ?? "");


    // Username otomatis
    if ($username === "") {

        $username =
            strtolower(
                preg_replace(
                    '/[^a-zA-Z0-9]+/',
                    '.',
                    $name
                )
            );

    }


    // ==========================
    // INSERT
    // ==========================

    $sql = "
        INSERT INTO users
        (
            name,
            username,
            email,
            street,
            suite,
            city,
            zipcode,
            lat,
            lng,
            phone,
            website,
            company_name,
            catch_phrase,
            bs
        )
        VALUES
        (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ";


    $stmt = $conn->prepare($sql);


    if (!$stmt) {

        response([
            "status" => "error",
            "message" =>
                "Prepare gagal: " .
                $conn->error
        ], 500);

    }


    $stmt->bind_param(
        "ssssssssssssss",
        $name,
        $username,
        $email,
        $street,
        $suite,
        $city,
        $zipcode,
        $lat,
        $lng,
        $phone,
        $website,
        $company_name,
        $catch_phrase,
        $bs
    );


    // Jalankan INSERT
    if (!$stmt->execute()) {

        response([
            "status" => "error",
            "message" =>
                "Gagal menyimpan data: " .
                $stmt->error
        ], 500);

    }


    // BERHASIL
    response([
        "status" => "success",
        "message" => "Data berhasil ditambahkan",
        "id" => $stmt->insert_id
    ], 201);

}


// ==========================
// DELETE
// ==========================

if ($method === "DELETE") {

    if (!$id) {

        response([
            "status" => "error",
            "message" => "ID wajib diisi"
        ], 422);

    }


    $stmt = $conn->prepare(
        "DELETE FROM users WHERE id = ?"
    );

    $stmt->bind_param(
        "i",
        $id
    );


    if (!$stmt->execute()) {

        response([
            "status" => "error",
            "message" =>
                "Gagal menghapus: " .
                $stmt->error
        ], 500);

    }


    response([
        "status" => "success",
        "message" => "Data berhasil dihapus"
    ]);

}


// ==========================
// METHOD TIDAK DIDUKUNG
// ==========================

response([
    "status" => "error",
    "message" => "Method tidak didukung"
], 405);

?>