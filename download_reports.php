<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

require_once 'database.php';

$database = new Database();
$db = $database->getConnection();

$report_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Ambil data laporan
$query = "SELECT * FROM reports WHERE id = ?";
$stmt = $db->prepare($query);
$stmt->bind_param("i", $report_id);
$stmt->execute();
$report = $stmt->get_result()->fetch_assoc();

if (!$report) {
    die("Laporan tidak ditemukan");
}

// Generate file berdasarkan format
$filename = preg_replace('/[^a-zA-Z0-9]/', '_', $report['report_name']) . '_' . date('Ymd', strtotime($report['created_at']));

if ($report['file_type'] == 'pdf') {
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '.pdf"');
    // Di sini Anda bisa generate PDF menggunakan library seperti