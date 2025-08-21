<?php
// Sertakan otentikasi dan konfigurasi
require_once 'auth.php';

// Periksa apakah ID pengguna disediakan
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'Invalid request: User ID not provided.'];
    header('Location: manage_users.php');
    exit;
}

$user_id_to_delete = $_GET['id'];
$current_user_id = $_SESSION['admin_user_id'];

// Mencegah admin menghapus akunnya sendiri
if ($user_id_to_delete == $current_user_id) {
    $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'Error: You cannot delete your own account.'];
    header('Location: manage_users.php');
    exit;
}

try {
    // Hapus pengguna dari database
    $sql = "DELETE FROM users WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id_to_delete]);

    if ($stmt->rowCount() > 0) {
        $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'User has been deleted successfully.'];
    } else {
        $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'User not found or could not be deleted.'];
    }

} catch (PDOException $e) {
    // Tangani kemungkinan error foreign key constraint
    $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'Could not delete user. They might be associated with existing inspection reports. Error: ' . $e->getMessage()];
}

// Redirect kembali ke halaman manajemen pengguna
header('Location: manage_users.php');
exit;
?>
