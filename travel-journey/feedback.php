<?php
header("Content-Type: application/json");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  http_response_code(405);
  echo json_encode(["status" => "error", "message" => "Method not allowed"]);
  exit;
}

function clean($v) { return trim(strip_tags($v ?? "")); }

date_default_timezone_set("Asia/Kuala_Lumpur");
$name    = clean($_POST["name"] ?? "");
$gender  = clean($_POST["gender"] ?? "");
$email   = clean($_POST["email"] ?? "");
$type    = clean($_POST["type"] ?? "");
$message = clean($_POST["message"] ?? "");
$time    = date("Y-m-d H:i:s"); // MySQL DATETIME format

$valid = $name && $message
  && in_array($gender, ["Male", "Female"])
  && in_array($type, ["Suggestion", "Complaint", "Enquiry"])
  && filter_var($email, FILTER_VALIDATE_EMAIL);

if (!$valid) {
  http_response_code(400);
  echo json_encode(["status" => "error", "message" => "Invalid form input"]);
  exit;
}

// XAMPP / Laragon default MySQL credentials
$conn = new mysqli("localhost", "root", "", "travel_journey");

if ($conn->connect_error) {
  http_response_code(500);
  echo json_encode(["status" => "error", "message" => "Database connection failed"]);
  exit;
}

$stmt = $conn->prepare("INSERT INTO feedback (name, gender, email, type, message, submitted_at) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("ssssss", $name, $gender, $email, $type, $message, $time);

if ($stmt->execute()) {
  echo json_encode(["status" => "ok", "source" => "mysql"]);
} else {
  http_response_code(500);
  echo json_encode(["status" => "error", "message" => "Failed to save to database"]);
}

$stmt->close();
$conn->close();
