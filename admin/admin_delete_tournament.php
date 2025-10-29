<?php
// admin_delete_tournament.php
session_start();
header('Content-Type: application/json');
include "../config.php";

$response = ['success' => false, 'message' => 'Invalid Request.', 'name' => ''];

// Security and method check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin' || $_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['tournament_id'])) {
    echo json_encode($response);
    exit;
}

$tournament_id = (int)$_POST['tournament_id'];

if ($conn->connect_error) {
    $response['message'] = 'Database connection failed.';
    echo json_encode($response);
    exit;
}

// 1. Fetch Tournament Name
$name_stmt = $conn->prepare("SELECT tournament_name FROM tournaments WHERE tournament_id = ?");
$name_stmt->bind_param("i", $tournament_id);
$name_stmt->execute();
$name_result = $name_stmt->get_result();
$tournament_name = $name_result->fetch_assoc()['tournament_name'] ?? 'Unknown Tournament';
$name_stmt->close();
$response['name'] = $tournament_name;

// 2. Start Transaction
$conn->begin_transaction();
try {
    
    // 3. Delete from Child Tables (Addressing ALL Foreign Key Constraints)

    // A. Delete from registered_entries (The table causing your current error)
    $stmt = $conn->prepare("DELETE FROM registered_entries WHERE tournament_id = ?");
    $stmt->bind_param("i", $tournament_id);
    $stmt->execute();
    $stmt->close();
    
    // B. Delete from tournament_formats (The table causing the previous error)
    $stmt = $conn->prepare("DELETE FROM tournament_formats WHERE tournament_id = ?");
    $stmt->bind_param("i", $tournament_id);
    $stmt->execute();
    $stmt->close();
    
    // C. Delete related matches
    $stmt = $conn->prepare("DELETE FROM matches WHERE tournament_id = ?");
    $stmt->bind_param("i", $tournament_id);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("DELETE FROM tournament_games WHERE tournament_id = ?");
    $stmt->bind_param("i", $tournament_id);
    $stmt->execute();
    $stmt->close();
    
    // E. Add any other related tables here (e.g., brackets, results, etc.)
    
    // 4. Delete the Parent Tournament Record
    $stmt_tourn = $conn->prepare("DELETE FROM tournaments WHERE tournament_id = ?");
    $stmt_tourn->bind_param("i", $tournament_id);
    $stmt_tourn->execute();
    
    if ($stmt_tourn->affected_rows === 0) {
         throw new Exception("Tournament ID {$tournament_id} not found or already deleted.");
    }

    $stmt_tourn->close();

    // 5. Commit Transaction
    $conn->commit();
    $response['success'] = true;
    $response['message'] = "Tournament '{$tournament_name}' and all related data successfully deleted.";
    
} catch (mysqli_sql_exception $exception) {
    // Rollback on any failure
    $conn->rollback();
    // Return the specific MySQL error to help you identify if another table is blocking the delete
    $response['message'] = 'Failed to delete tournament: ' . $exception->getMessage();
} catch (Exception $e) {
    // Rollback for PHP exceptions
    $conn->rollback();
    $response['message'] = 'Failed to delete tournament: ' . $e->getMessage();
}

$conn->close();
echo json_encode($response);
?>