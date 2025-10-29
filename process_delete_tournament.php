<?php
session_start();

include "config.php";

$tournament_id = $_POST['tournament_id'] ?? null;
$organizer_id = $_SESSION['user_id'] ?? 1; // Organizer ID must be correct for security

// Basic Validation
if (empty($tournament_id) || !is_numeric($tournament_id)) {
    header("Location: manage_tournaments.php?status=error&message=Invalid tournament ID.");
    exit();
}

// Transaction shuru karein taaki agar koi bhi delete operation fail ho toh sabhi operations cancel ho jaayein.
$conn->begin_transaction();

try {
    // 2. Delete related entries from Joining Tables first

    // A. Delete from tournament_games
    $delete_games_query = "DELETE FROM tournament_games WHERE tournament_id = ?";
    $delete_games_stmt = $conn->prepare($delete_games_query);
    $delete_games_stmt->bind_param("i", $tournament_id);
    $delete_games_stmt->execute();
    $delete_games_stmt->close();
    
    // B. Delete from tournament_formats
    $delete_formats_query = "DELETE FROM tournament_formats WHERE tournament_id = ?";
    $delete_formats_stmt = $conn->prepare($delete_formats_query);
    $delete_formats_stmt->bind_param("i", $tournament_id);
    $delete_formats_stmt->execute();
    $delete_formats_stmt->close();

    // C. NOTE: Agar aapke paas aur koi joining tables hain (jaise registrations, matches, results), toh unhe bhi yahaan delete karna hoga.

    
    // 3. Delete the main record from the Tournaments Table
    // Security check: Make sure only the *organizer* can delete their own tournament.
    $delete_tournament_query = "DELETE FROM tournaments WHERE tournament_id = ? AND organizer_user_id = ?";
    $delete_tournament_stmt = $conn->prepare($delete_tournament_query);
    $delete_tournament_stmt->bind_param("ii", $tournament_id, $organizer_id);
    $delete_tournament_stmt->execute();
    
    // Check if any row was deleted
    $rows_deleted = $delete_tournament_stmt->affected_rows;
    $delete_tournament_stmt->close();

    if ($rows_deleted > 0) {
        // Commit transaction if everything worked
        $conn->commit();
        $message = "Tournament and all related data deleted successfully! 🗑️";
        $status = "success";
    } else {
        // Rollback (even if only one row affected, this is good practice)
        $conn->rollback();
        // This case covers: Tournament not found OR Organizer ID didn't match.
        $message = "Error: Tournament not found or you are not authorized to delete it.";
        $status = "error";
    }
    
    $conn->close();

    // 4. Redirect to the management page
    header("Location: manage_tournaments.php?status=" . $status . "&message=" . urlencode($message));
    exit();

} catch (Exception $e) {
    // If any database operation fails, rollback
    $conn->rollback();
    $conn->close();
    
    // Redirect with error
    $message = "A critical error occurred during deletion: " . $e->getMessage();
    header("Location: manage_tournaments.php?status=error&message=" . urlencode($message));
    exit();
}
?>