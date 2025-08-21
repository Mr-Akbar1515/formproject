<?php
// Sertakan file konfigurasi untuk koneksi DB dan memulai sesi
require_once 'config.php';

// Inisialisasi variabel untuk menyimpan data dari database
$app_settings = [];
$inspectors = [];
$supervisors = [];
$checklist_items = [];

try {
    // Ambil Pengaturan Aplikasi (Nama Perusahaan, Judul Laporan)
    $stmt_settings = $pdo->query("SELECT setting_key, setting_value FROM app_settings");
    while ($row = $stmt_settings->fetch(PDO::FETCH_ASSOC)) {
        $app_settings[$row['setting_key']] = $row['setting_value'];
    }

    // Ambil daftar pengguna dengan peran 'inspector'
    $stmt_inspectors = $pdo->prepare("SELECT id, full_name FROM users WHERE role = 'inspector' AND is_active = 1 ORDER BY full_name");
    $stmt_inspectors->execute();
    $inspectors = $stmt_inspectors->fetchAll(PDO::FETCH_ASSOC);

    // Ambil daftar pengguna dengan peran 'supervisor'
    $stmt_supervisors = $pdo->prepare("SELECT id, full_name FROM users WHERE role = 'supervisor' AND is_active = 1 ORDER BY full_name");
    $stmt_supervisors->execute();
    $supervisors = $stmt_supervisors->fetchAll(PDO::FETCH_ASSOC);

    // Ambil item checklist yang aktif dari database
    $stmt_checklist = $pdo->prepare("SELECT id, item_title FROM form_checklist_items WHERE is_active = 1 ORDER BY display_order");
    $stmt_checklist->execute();
    $checklist_items = $stmt_checklist->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // Tangani error database dengan menampilkan pesan
    die("Error mengambil data dari database: " . $e->getMessage());
}

// Ambil notifikasi dari sesi dan kemudian hapus
$notification = $_SESSION['notification'] ?? null;
unset($_SESSION['notification']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($app_settings['report_title'] ?? 'QC Form'); ?></title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f9; color: #333; margin: 0; padding: 20px; }
        .container { max-width: 1000px; margin: auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1, h2 { color: #444; border-bottom: 2px solid #e0e0e0; padding-bottom: 10px; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .form-group { display: flex; flex-direction: column; }
        .form-group.full-width { grid-column: 1 / -1; }
        label { font-weight: bold; margin-bottom: 5px; }
        input[type="text"], input[type="date"], select, textarea {
            width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box;
        }
        textarea { resize: vertical; min-height: 80px; }
        .btn { padding: 10px 20px; border: none; border-radius: 4px; color: #fff; cursor: pointer; }
        .btn-primary { background-color: #007bff; }
        .btn-danger { background-color: #dc3545; }
        .btn-success { background-color: #28a745; }
        .hidden { display: none; }
        .image-preview { max-width: 150px; max-height: 150px; margin-top: 10px; border: 1px solid #ddd; padding: 5px; }
        .area-block, .checklist-item { border: 1px solid #e0e0e0; padding: 15px; border-radius: 5px; margin-bottom: 15px; }
        .checklist-grid { display: grid; grid-template-columns: 3fr 1fr 2fr 2fr; gap: 15px; align-items: center; }
        .signature-pad-container { border: 1px solid #ccc; border-radius: 4px; position: relative; }
        .signature-pad { display: block; margin: 0 auto; }
        .signature-clear { position: absolute; top: 5px; right: 5px; font-size: 12px; }
        .notification { padding: 15px; margin-bottom: 20px; border-radius: 4px; color: #fff; }
        .notification.success { background-color: #28a745; }
        .notification.error { background-color: #dc3545; }
    </style>
</head>
<body>

<div class="container">
    <header style="text-align: center; margin-bottom: 20px;">
        <h1><?php echo htmlspecialchars($app_settings['company_name'] ?? 'Quality Control'); ?></h1>
        <h2><?php echo htmlspecialchars($app_settings['report_title'] ?? 'Inspection Form'); ?></h2>
    </header>

    <?php if ($notification): ?>
        <div class="notification <?php echo htmlspecialchars($notification['type']); ?>">
            <?php echo htmlspecialchars($notification['message']); ?>
        </div>
    <?php endif; ?>

    <div id="print-section" style="margin-bottom: 20px; padding: 15px; border: 1px solid #ddd; background: #f9f9f9;">
        <h3>Print Existing Report</h3>
        <input type="text" id="report-id-input" placeholder="Enter Report ID to Print" value="<?php echo htmlspecialchars($notification['report_id'] ?? ''); ?>">
        <button type="button" class="btn btn-success" onclick="printReport()">Print Report</button>
    </div>

    <form action="process_form.php" method="post" enctype="multipart/form-data" id="qc-form">
        <h2>General Information</h2>
        <div class="form-grid">
            <div class="form-group">
                <label for="project_name">Project Name</label>
                <input type="text" id="project_name" name="project_name" required>
            </div>
            <div class="form-group">
                <label for="inspection_date">Inspection Date</label>
                <input type="date" id="inspection_date" name="inspection_date" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <div class="form-group">
                <label for="location">Location</label>
                <input type="text" id="location" name="location" required>
            </div>
            <div class="form-group">
                <label for="weather">Weather</label>
                <input type="text" id="weather" name="weather">
            </div>
            <div class="form-group">
                <label for="inspector_id">Inspector</label>
                <select id="inspector_id" name="inspector_id" required>
                    <option value="">Select Inspector</option>
                    <?php foreach ($inspectors as $user): ?>
                        <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['full_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="supervisor_id">Supervisor</label>
                <select id="supervisor_id" name="supervisor_id" required>
                    <option value="">Select Supervisor</option>
                    <?php foreach ($supervisors as $user): ?>
                        <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['full_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="contractor_name">Main Contractor</label>
                <input type="text" id="contractor_name" name="contractor_name" required>
            </div>
            <div class="form-group">
                <label for="subcontractor_name">Sub-Contractor</label>
                <input type="text" id="subcontractor_name" name="subcontractor_name">
            </div>
             <div class="form-group">
                <label for="project_no">Project No.</label>
                <input type="text" id="project_no" name="project_no">
            </div>
            <div class="form-group">
                <label for="drawing_no">Drawing No.</label>
                <input type="text" id="drawing_no" name="drawing_no">
            </div>
            <div class="form-group full-width">
                <label for="work_description">Description of Work</label>
                <textarea id="work_description" name="work_description" required></textarea>
            </div>
        </div>

        <h2>Area / Location Details</h2>
        <div id="area-details-container">
            <!-- Area blocks will be added here dynamically -->
        </div>
        <button type="button" class="btn btn-primary" onclick="addAreaBlock()">Add Area</button>

        <h2>Inspection Checklist</h2>
        <?php foreach ($checklist_items as $item): ?>
        <div class="checklist-item">
            <div class="checklist-grid">
                <label><?php echo htmlspecialchars($item['item_title']); ?></label>
                <select name="checklist[<?php echo $item['id']; ?>][status]" required>
                    <option value="Pass">Pass</option>
                    <option value="Fail">Fail</option>
                    <option value="N/A">N/A</option>
                </select>
                <div>
                    <label>Remarks</label>
                    <input type="text" name="checklist[<?php echo $item['id']; ?>][remarks]">
                </div>
                <div>
                    <label>Photo</label>
                    <input type="file" name="checklist[<?php echo $item['id']; ?>][photo]" accept="image/*" onchange="previewImage(event)">
                    <img class="image-preview hidden" src="#" alt="Image Preview">
                </div>
            </div>
        </div>
        <?php endforeach; ?>

        <h2>Signatures</h2>
        <div class="form-grid">
            <div class="form-group">
                <label>Inspector's Signature</label>
                <div class="signature-pad-container">
                    <canvas class="signature-pad" id="inspector-signature-pad"></canvas>
                    <button type="button" class="signature-clear" data-pad="inspector-signature-pad">Clear</button>
                </div>
                <input type="hidden" name="inspector_signature_base64" id="inspector-signature-base64">
            </div>
            <div class="form-group">
                <label>Supervisor's Signature</label>
                <div class="signature-pad-container">
                    <canvas class="signature-pad" id="supervisor-signature-pad"></canvas>
                     <button type="button" class="signature-clear" data-pad="supervisor-signature-pad">Clear</button>
                </div>
                <input type="hidden" name="supervisor_signature_base64" id="supervisor-signature-base64">
            </div>
            <div class="form-group full-width">
                <label>Contractor's Signature</label>
                <div class="signature-pad-container">
                    <canvas class="signature-pad" id="contractor-signature-pad"></canvas>
                     <button type="button" class="signature-clear" data-pad="contractor-signature-pad">Clear</button>
                </div>
                <input type="hidden" name="contractor_signature_base64" id="contractor-signature-base64">
            </div>
        </div>

        <div class="form-group full-width" style="margin-top: 30px; text-align: center;">
            <button type="submit" class="btn btn-success" style="padding: 15px 40px; font-size: 18px;">Submit Inspection Form</button>
        </div>
    </form>
</div>

<!-- Area block template -->
<template id="area-block-template">
    <div class="area-block">
        <div class="form-grid">
            <div class="form-group">
                <label>Area Name</label>
                <input type="text" name="areas[__INDEX__][name]" required>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="areas[__INDEX__][status]" required>
                    <option value="Cleared">Cleared</option>
                    <option value="In Progress">In Progress</option>
                    <option value="Not Started">Not Started</option>
                </select>
            </div>
            <div class="form-group">
                <label>Photo</label>
                <input type="file" name="areas[__INDEX__][photo]" accept="image/*" onchange="previewImage(event)">
                <img class="image-preview hidden" src="#" alt="Image Preview">
            </div>
            <div class="form-group" style="justify-content: flex-end;">
                 <button type="button" class="btn btn-danger" onclick="this.closest('.area-block').remove()">Remove</button>
            </div>
        </div>
    </div>
</template>

<script src="https://cdnjs.cloudflare.com/ajax/libs/signature_pad/1.5.3/signature_pad.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {

    // --- Signature Pad Initialization ---
    const signaturePads = {};
    function resizeCanvas(canvas) {
        const ratio = Math.max(window.devicePixelRatio || 1, 1);
        canvas.width = canvas.offsetWidth * ratio;
        canvas.height = canvas.offsetHeight * ratio;
        canvas.getContext("2d").scale(ratio, ratio);
    }

    ['inspector-signature-pad', 'supervisor-signature-pad', 'contractor-signature-pad'].forEach(id => {
        const canvas = document.getElementById(id);
        if (canvas) {
            const signaturePad = new SignaturePad(canvas, {
                backgroundColor: 'rgb(255, 255, 255)'
            });
            signaturePads[id] = signaturePad;
            resizeCanvas(canvas);
        }
    });

    window.addEventListener("resize", () => {
        Object.values(signaturePads).forEach(pad => resizeCanvas(pad.canvas));
    });

    document.querySelectorAll('.signature-clear').forEach(button => {
        button.addEventListener('click', () => {
            const padId = button.getAttribute('data-pad');
            if(signaturePads[padId]) {
                signaturePads[padId].clear();
            }
        });
    });

    // --- Form Submission ---
    const form = document.getElementById('qc-form');
    form.addEventListener('submit', function(event) {
        // Transfer signature data to hidden inputs before submitting
        Object.keys(signaturePads).forEach(id => {
            const hiddenInputId = id.replace('-pad', '-base64');
            const hiddenInput = document.getElementById(hiddenInputId);
            if (hiddenInput && !signaturePads[id].isEmpty()) {
                hiddenInput.value = signaturePads[id].toDataURL();
            }
        });
    });

    // --- Add first area block automatically ---
    addAreaBlock();
});


// --- Dynamic Area Blocks ---
let areaIndex = 0;
function addAreaBlock() {
    const template = document.getElementById('area-block-template').innerHTML;
    const container = document.getElementById('area-details-container');
    const newBlockHTML = template.replace(/__INDEX__/g, areaIndex);
    container.insertAdjacentHTML('beforeend', newBlockHTML);
    areaIndex++;
}

// --- Image Preview ---
function previewImage(event) {
    const input = event.target;
    const preview = input.nextElementSibling;
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.classList.remove('hidden');
        }
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.src = '#';
        preview.classList.add('hidden');
    }
}

// --- Print Report ---
function printReport() {
    const reportId = document.getElementById('report-id-input').value;
    if (reportId) {
        window.open(`print.php?id=${encodeURIComponent(reportId)}`, '_blank');
    } else {
        alert('Please enter a Report ID.');
    }
}

</script>

</body>
</html>
