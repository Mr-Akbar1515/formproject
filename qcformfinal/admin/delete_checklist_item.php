<?php
// Sertakan otentikasi dan konfigurasi
require_once 'auth.php';

// Periksa apakah ID item disediakan
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'Invalid request: Item ID not provided.'];
    header('Location: manage_checklist.php');
    exit;
}

$item_id_to_delete = $_GET['id'];

try {
    // Coba hapus item dari database
    $sql = "DELETE FROM form_checklist_items WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$item_id_to_delete]);

    if ($stmt->rowCount() > 0) {
        $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'Checklist item has been deleted successfully.'];
    } else {
        $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'Item not found or could not be deleted.'];
    }

} catch (PDOException $e) {
    // Tangani error foreign key constraint (kode error 23000 untuk integrity constraint violation)
    if ($e->getCode() == 23000) {
        $_SESSION['flash_message'] = [
            'type' => 'error',
            'message' => 'Cannot delete this item because it is already being used in one or more inspection reports. Consider deactivating it instead.'
        ];
    } else {
        // Tangani error database lainnya
        $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'A database error occurred: ' . $e->getMessage()];
    }
}

// Redirect kembali ke halaman manajemen checklist
header('Location: manage_checklist.php');
exit;
?>
