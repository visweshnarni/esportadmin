<?php
session_start();

include "config.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: manage_tournaments.php");
    exit();
}

// 1. Get and Sanitize Input Data
$tournament_id = $_POST['tournament_id'] ?? null;
$organizer_id = $_POST['organizer_id'] ?? ($_SESSION['user_id'] ?? 1); // Fallback to session or default
$tournament_name = trim($_POST['tournament_name'] ?? '');
$max_teams = (int)($_POST['max_teams'] ?? 0);
$entry_fee = (float)($_POST['entry_fee'] ?? 0.0);
$prize_pool = (float)($_POST['prize_pool'] ?? 0.0);
$start_date = $_POST['start_date'] ?? '';
$reg_deadline = $_POST['reg_deadline'] ?? '';
$description = trim($_POST['description'] ?? '');

// Checkboxes arrays
$game_ids = $_POST['game_ids'] ?? [];
$formats = $_POST['formats'] ?? [];

// Basic Validation
if (empty($tournament_id) || empty($tournament_name) || $max_teams < 4 || $entry_fee < 0 || $prize_pool < 1000 || empty($start_date) || empty($reg_deadline) || empty($game_ids) || empty($formats)) {
    header("Location: edit_tournament.php?id=" . $tournament_id . "&status=error&message=All required fields must be filled and valid. Games and Formats must be selected.");
    exit();
}

$conn->begin_transaction();

try {
    // 2. UPDATE Tournaments Table (Basic Details)
    $update_query = "UPDATE tournaments SET 
                        tournament_name = ?, 
                        max_teams = ?, 
                        entry_fee = ?, 
                        prize_pool = ?, 
                        start_date = ?, 
                        registration_deadline = ?, 
                        description = ?
                     WHERE tournament_id = ? AND organizer_user_id = ?";
    
    $update_stmt = $conn->prepare($update_query);
    $update_stmt->bind_param("siddsssis", 
        $tournament_name, 
        $max_teams, 
        $entry_fee, 
        $prize_pool, 
        $start_date, 
        $reg_deadline, 
        $description, 
        $tournament_id,
        $organizer_id
    );
    $update_stmt->execute();
    $update_stmt->close();


    // 3. Update Tournament Games (Many-to-Many)

    // A. Delete existing game entries
    $delete_games_query = "DELETE FROM tournament_games WHERE tournament_id = ?";
    $delete_games_stmt = $conn->prepare($delete_games_query);
    $delete_games_stmt->bind_param("i", $tournament_id);
    $delete_games_stmt->execute();
    $delete_games_stmt->close();
    
    // B. Insert new selected game entries
    $insert_games_query = "INSERT INTO tournament_games (tournament_id, game_id) VALUES (?, ?)";
    $insert_games_stmt = $conn->prepare($insert_games_query);
    
    foreach ($game_ids as $game_id) {
        $game_id = (int)$game_id; // Ensure it's an integer
        $insert_games_stmt->bind_param("ii", $tournament_id, $game_id);
        $insert_games_stmt->execute();
    }
    $insert_games_stmt->close();


    // 4. Update Tournament Formats (Many-to-Many)

    // A. Delete existing format entries
    $delete_formats_query = "DELETE FROM tournament_formats WHERE tournament_id = ?";
    $delete_formats_stmt = $conn->prepare($delete_formats_query);
    $delete_formats_stmt->bind_param("i", $tournament_id);
    $delete_formats_stmt->execute();
    $delete_formats_stmt->close();

    // B. Insert new selected format entries
    $insert_formats_query = "INSERT INTO tournament_formats (tournament_id, format_name) VALUES (?, ?)";
    $insert_formats_stmt = $conn->prepare($insert_formats_query);
    
    foreach ($formats as $format_name) {
        $insert_formats_stmt->bind_param("is", $tournament_id, $format_name);
        $insert_formats_stmt->execute();
    }
    $insert_formats_stmt->close();

    // Commit transaction if all queries succeed
    $conn->commit();
    $conn->close();

    // Redirect with success message
    header("Location: edit_tournament.php?id=" . $tournament_id . "&status=success&message=Tournament details updated successfully! 🎉");
    exit();

} catch (Exception $e) {
    // Rollback transaction if any query fails
    $conn->rollback();
    $conn->close();

    // Redirect with error message
    header("Location: edit_tournament.php?id=" . $tournament_id . "&status=error&message=Error updating tournament: " . urlencode($e->getMessage()));
    exit();
}
?>