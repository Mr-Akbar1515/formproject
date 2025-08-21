<?php
/*
 * Skrip Pemrosesan Formulir Inspeksi
 * File ini bertanggung jawab untuk menangani data yang dikirim dari index.php.
 * Ini mencakup validasi data, pemrosesan unggahan file, penyimpanan tanda tangan,
 * dan penyimpanan semua informasi ke dalam database menggunakan transaksi PDO
 * untuk memastikan integritas data.
 */

// Sertakan file konfigurasi untuk koneksi database dan memulai session
require_once 'config.php';

// Fungsi untuk membersihkan dan memvalidasi input
function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Fungsi untuk membuat nama file yang unik untuk menghindari penimpaan
function create_unique_filename($directory, $filename) {
    $path_info = pathinfo($filename);
    $basename = $path_info['filename'];
    $extension = isset($path_info['extension']) ? '.' . $path_info['extension'] : '';
    $counter = 1;
    // Loop hingga nama file yang unik ditemukan
    while (file_exists($directory . '/' . $filename)) {
        $filename = $basename . '_' . $counter . $extension;
        $counter++;
    }
    return $filename;
}

// Fungsi untuk menangani unggahan file
function handle_upload($file_input, $upload_dir, &$uploaded_files, &$errors) {
    $original_filename = $file_input['name'];
    if ($file_input['error'] === UPLOAD_ERR_OK && !empty($original_filename)) {
        $unique_filename = create_unique_filename($upload_dir, $original_filename);
        $destination = $upload_dir . '/' . $unique_filename;
        if (move_uploaded_file($file_input['tmp_name'], $destination)) {
            return 'uploads/' . basename($upload_dir) . '/' . $unique_filename;
        } else {
            $errors[] = "Gagal memindahkan file unggahan: " . $original_filename;
        }
    }
    return null;
}

// Fungsi untuk menyimpan tanda tangan dari data base64
function save_signature($base64_string, $upload_dir, &$errors) {
    if (empty($base64_string)) {
        return null;
    }
    // Ekstrak data base64 dari string
    if (preg_match('/^data:image\/(\w+);base64,/', $base64_string, $type)) {
        $base64_string = substr($base64_string, strpos($base64_string, ',') + 1);
        $type = strtolower($type[1]); // jpg, png, gif

        if (!in_array($type, ['jpg', 'jpeg', 'gif', 'png'])) {
            $errors[] = 'Tipe gambar tanda tangan tidak valid.';
            return null;
        }
        $decoded_data = base64_decode($base64_string);
        if ($decoded_data === false) {
            $errors[] = 'Gagal mendekode data base64 untuk tanda tangan.';
            return null;
        }
    } else {
        $errors[] = 'Format data URI untuk tanda tangan tidak valid.';
        return null;
    }

    $filename = 'signature_' . uniqid() . '.png';
    $filepath = $upload_dir . '/' . $filename;
    if (file_put_contents($filepath, $decoded_data)) {
        return 'uploads/signatures/' . $filename;
    } else {
        $errors[] = 'Gagal menyimpan file gambar tanda tangan.';
    }
    return null;
}


// Periksa apakah permintaan adalah metode POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $errors = [];
    $uploaded_files_paths = [];

    // Mulai transaksi database
    $pdo->beginTransaction();

    try {
        // Ambil dan bersihkan data utama dari form
        $report_id = 'QC-' . date('Ymd') . '-' . strtoupper(uniqid());
        $inspection_date = clean_input($_POST['inspection_date']);
        $project_name = clean_input($_POST['project_name']);
        $location = clean_input($_POST['location']);
        $inspector_id = clean_input($_POST['inspector_id']);
        $supervisor_id = clean_input($_POST['supervisor_id']);
        $contractor_name = clean_input($_POST['contractor_name']);
        $subcontractor_name = clean_input($_POST['subcontractor_name']);
        $project_no = clean_input($_POST['project_no']);
        $drawing_no = clean_input($_POST['drawing_no']);
        $weather = clean_input($_POST['weather']);
        $work_description = clean_input($_POST['work_description']);
        $area_change_status = clean_input($_POST['area_change_status']);
        $area_change_description = isset($_POST['area_change_description']) ? clean_input($_POST['area_change_description']) : null;
        $geotex_status = clean_input($_POST['geotex_status']);
        $geotex_description = isset($_POST['geotex_description']) ? clean_input($_POST['geotex_description']) : null;
        $extra_details_description = isset($_POST['extra_details_description']) ? clean_input($_POST['extra_details_description']) : null;

        // Simpan tanda tangan
        $inspector_signature_path = save_signature($_POST['inspector_signature_base64'], 'uploads/signatures', $errors);
        $supervisor_signature_path = save_signature($_POST['supervisor_signature_base64'], 'uploads/signatures', $errors);
        $contractor_signature_path = save_signature($_POST['contractor_signature_base64'], 'uploads/signatures', $errors);

        // Masukkan data utama ke tabel 'inspections'
        $sql = "INSERT INTO inspections (report_id, inspection_date, project_name, location, inspector_id, supervisor_id, contractor_name, subcontractor_name, project_no, drawing_no, weather, work_description, area_change_status, area_change_description, geotex_status, geotex_description, extra_details_description, inspector_signature, supervisor_signature, contractor_signature) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$report_id, $inspection_date, $project_name, $location, $inspector_id, $supervisor_id, $contractor_name, $subcontractor_name, $project_no, $drawing_no, $weather, $work_description, $area_change_status, $area_change_description, $geotex_status, $geotex_description, $extra_details_description, $inspector_signature_path, $supervisor_signature_path, $contractor_signature_path]);

        // Dapatkan ID inspeksi yang baru saja dimasukkan
        $inspection_id = $pdo->lastInsertId();

        // Proses detail area
        if (isset($_POST['areas']) && is_array($_POST['areas'])) {
            foreach ($_POST['areas'] as $index => $area) {
                $area_name = clean_input($area['name']);
                $area_status = clean_input($area['status']);
                $area_photo_path = null;
                if (isset($_FILES['areas']['name'][$index]['photo']) && $_FILES['areas']['error'][$index]['photo'] == 0) {
                    $area_photo_file = [
                        'name' => $_FILES['areas']['name'][$index]['photo'],
                        'type' => $_FILES['areas']['type'][$index]['photo'],
                        'tmp_name' => $_FILES['areas']['tmp_name'][$index]['photo'],
                        'error' => $_FILES['areas']['error'][$index]['photo'],
                        'size' => $_FILES['areas']['size'][$index]['photo'],
                    ];
                    $area_photo_path = handle_upload($area_photo_file, 'uploads/areas', $uploaded_files_paths, $errors);
                }

                $sql = "INSERT INTO inspection_areas (inspection_id, area_name, area_status, area_photo) VALUES (?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$inspection_id, $area_name, $area_status, $area_photo_path]);
            }
        }

        // Proses item checklist
        if (isset($_POST['checklist']) && is_array($_POST['checklist'])) {
            foreach ($_POST['checklist'] as $checklist_item_id => $item) {
                $item_status = clean_input($item['status']);
                $remarks = isset($item['remarks']) ? clean_input($item['remarks']) : null;
                $item_photo_path = null;
                if (isset($_FILES['checklist']['name'][$checklist_item_id]['photo']) && $_FILES['checklist']['error'][$checklist_item_id]['photo'] == 0) {
                     $checklist_photo_file = [
                        'name' => $_FILES['checklist']['name'][$checklist_item_id]['photo'],
                        'type' => $_FILES['checklist']['type'][$checklist_item_id]['photo'],
                        'tmp_name' => $_FILES['checklist']['tmp_name'][$checklist_item_id]['photo'],
                        'error' => $_FILES['checklist']['error'][$checklist_item_id]['photo'],
                        'size' => $_FILES['checklist']['size'][$checklist_item_id]['photo'],
                    ];
                    $item_photo_path = handle_upload($checklist_photo_file, 'uploads/checklists', $uploaded_files_paths, $errors);
                }

                $sql = "INSERT INTO inspection_checklist_items (inspection_id, checklist_item_id, item_status, remarks, item_photo) VALUES (?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$inspection_id, $checklist_item_id, $item_status, $remarks, $item_photo_path]);
            }
        }

        // Jika tidak ada error, commit transaksi
        if (empty($errors)) {
            $pdo->commit();
            $_SESSION['notification'] = [
                'type' => 'success',
                'message' => 'Formulir inspeksi berhasil diserahkan. ID Laporan: ' . $report_id,
                'report_id' => $report_id
            ];
        } else {
            // Jika ada error, rollback transaksi
            $pdo->rollBack();
            $_SESSION['notification'] = [
                'type' => 'error',
                'message' => 'Terjadi kesalahan: ' . implode(', ', $errors)
            ];
        }

    } catch (Exception $e) {
        // Tangkap exception dan rollback transaksi
        $pdo->rollBack();
        $_SESSION['notification'] = [
            'type' => 'error',
            'message' => 'Terjadi kesalahan pada database: ' . $e->getMessage()
        ];
    }

    // Redirect kembali ke halaman utama
    header("Location: index.php");
    exit();

} else {
    // Jika bukan metode POST, redirect ke halaman utama
    $_SESSION['notification'] = [
        'type' => 'error',
        'message' => 'Akses tidak sah.'
    ];
    header("Location: index.php");
    exit();
}
?>
