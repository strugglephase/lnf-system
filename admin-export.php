<?php
require_once 'config/db.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$type = $_GET['type'] ?? 'items';

if ($type === 'items') {
    $result = mysqli_query($conn,
        "SELECT items.id, categories.name AS category, items.location_found,
                items.date_found, items.description, items.status,
                items.pinned, users.full_name AS reported_by, items.created_at
         FROM items
         JOIN categories ON items.category_id = categories.id
         JOIN users ON items.reported_by = users.id
         ORDER BY items.created_at DESC");

    $filename = 'lnf_items_' . date('Y-m-d') . '.csv';
    $headers  = ['ID', 'Category', 'Location', 'Date Found', 'Description', 'Status', 'Pinned', 'Reported By', 'Created At'];

} elseif ($type === 'claims') {
    $result = mysqli_query($conn,
        "SELECT claims.id, items.id AS item_id, categories.name AS category,
                items.location_found, u1.full_name AS claimant,
                u1.student_number, claims.status, claims.created_at
         FROM claims
         JOIN items ON claims.item_id = items.id
         JOIN categories ON items.category_id = categories.id
         JOIN users u1 ON claims.claimed_by = u1.id
         ORDER BY claims.created_at DESC");

    $filename = 'lnf_claims_' . date('Y-m-d') . '.csv';
    $headers  = ['ID', 'Item ID', 'Category', 'Location', 'Claimant', 'Student Number', 'Status', 'Created At'];

} elseif ($type === 'users') {
    $result = mysqli_query($conn,
        "SELECT id, student_number, full_name, email, role, verified, created_at
         FROM users ORDER BY created_at DESC");

    $filename = 'lnf_users_' . date('Y-m-d') . '.csv';
    $headers  = ['ID', 'Student Number', 'Full Name', 'Email', 'Role', 'Verified', 'Created At'];
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM for Excel
fputcsv($output, $headers);

while ($row = mysqli_fetch_assoc($result)) {
    fputcsv($output, array_values($row));
}

fclose($output);
exit;