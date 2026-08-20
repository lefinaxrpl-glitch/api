<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") { http_response_code(204); exit; }
$conn = mysqli_connect("localhost", "root", "", "data_api");
if (!$conn) { http_response_code(500); echo json_encode(["message" => "Koneksi database gagal"]); exit; }
mysqli_set_charset($conn, "utf8mb4");
$setup = mysqli_query($conn, "CREATE TABLE IF NOT EXISTS tasks (id INT AUTO_INCREMENT PRIMARY KEY, person_name VARCHAR(100) NOT NULL DEFAULT 'Mahasiswa', title VARCHAR(255) NOT NULL, completed TINYINT(1) NOT NULL DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
if (!$setup) { http_response_code(500); echo json_encode(["message" => "Tabel tasks gagal dibuat: " . mysqli_error($conn)]); exit; }
$columns = mysqli_query($conn, "SHOW COLUMNS FROM tasks LIKE 'person_name'");
if ($columns && mysqli_num_rows($columns) === 0) { mysqli_query($conn, "ALTER TABLE tasks ADD person_name VARCHAR(100) NOT NULL DEFAULT 'Mahasiswa' AFTER id"); }
$count = mysqli_query($conn, "SELECT COUNT(*) AS jumlah FROM tasks");
if ($count && (int)mysqli_fetch_assoc($count)["jumlah"] === 0) { mysqli_query($conn, "INSERT INTO tasks (person_name, title, completed) VALUES ('Andi', 'Menyelesaikan praktikum 3', 1), ('Budi', 'Menyelesaikan praktikum 4', 0), ('Citra', 'Menyelesaikan praktikum 5', 0), ('Dewi', 'Menyelesaikan tugas mandiri', 0)"); }
$method = $_SERVER["REQUEST_METHOD"];
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
$input = json_decode(file_get_contents("php://input"), true) ?: [];
function hasil($data, $status = 200) { http_response_code($status); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }
if ($method === "GET") {
    $sql = $id ? "SELECT id, person_name, title, completed FROM tasks WHERE id=$id" : "SELECT id, person_name, title, completed FROM tasks ORDER BY id DESC";
    $query = mysqli_query($conn, $sql); if (!$query) hasil(["message" => mysqli_error($conn)], 500); $data = [];
    while ($row = mysqli_fetch_assoc($query)) { $row["id"] = (int)$row["id"]; $row["completed"] = (bool)$row["completed"]; $data[] = $row; }
    hasil($id ? ($data[0] ?? ["message" => "Tugas tidak ditemukan"]) : $data, $id && !$data ? 404 : 200);
}
if (($method === "PUT" || $method === "DELETE") && !$id) hasil(["message" => "ID wajib diisi"], 422);
if ($method === "POST" || $method === "PUT") {
    if (empty($input["title"])) hasil(["message" => "Judul tugas wajib diisi"], 422);
    $personName = $input["person_name"] ?? "Mahasiswa";
    $completed = !empty($input["completed"]) ? 1 : 0;
    if ($method === "POST") { $stmt = mysqli_prepare($conn, "INSERT INTO tasks (person_name, title, completed) VALUES (?, ?, ?)"); mysqli_stmt_bind_param($stmt, "ssi", $personName, $input["title"], $completed); }
    else { $stmt = mysqli_prepare($conn, "UPDATE tasks SET person_name=?, title=?, completed=? WHERE id=?"); mysqli_stmt_bind_param($stmt, "ssii", $personName, $input["title"], $completed, $id); }
    if (!mysqli_stmt_execute($stmt)) hasil(["message" => mysqli_stmt_error($stmt)], 500);
    hasil(["status" => "success", "message" => $method === "POST" ? "Tugas ditambahkan" : "Tugas diubah"]);
}
if ($method === "DELETE") { $stmt = mysqli_prepare($conn, "DELETE FROM tasks WHERE id=?"); mysqli_stmt_bind_param($stmt, "i", $id); if (!mysqli_stmt_execute($stmt)) hasil(["message" => mysqli_stmt_error($stmt)], 500); hasil(["status" => "success", "message" => "Tugas dihapus"]); }
hasil(["message" => "Method tidak didukung"], 405);
?>
