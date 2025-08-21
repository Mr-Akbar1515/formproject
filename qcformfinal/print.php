<?php
/*
 * Skrip Pembuatan Laporan PDF
 * File ini bertanggung jawab untuk menghasilkan laporan inspeksi dalam format PDF.
 * Ia mengambil ID laporan dari parameter URL, mengumpulkan semua data terkait
 * dari database, dan menggunakan pustaka TCPDF untuk merender PDF yang profesional.
 */

// Sertakan file konfigurasi database
require_once 'config.php';

// !!! PERHATIAN PENTING !!!
// Skrip ini memerlukan pustaka TCPDF.
// Pastikan pustaka TCPDF tersedia dan path di bawah ini benar.
// Sesuai instruksi, path diatur ke direktori eksternal.
// Jika path ini tidak berfungsi di lingkungan Anda, Anda mungkin perlu
// menginstal TCPDF melalui Composer atau menyesuaikan path secara manual.
if (file_exists('../logistic/vendor/autoload.php')) {
    require_once '../logistic/vendor/autoload.php';
} else {
    die("Error: TCPDF library not found. Please check the path in print.php.");
}


// Periksa apakah ID laporan disediakan di URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Error: ID Laporan tidak disediakan.");
}
$report_id = $_GET['id'];

try {
    // Kueri untuk mengambil pengaturan aplikasi
    $stmt_settings = $pdo->query("SELECT * FROM app_settings");
    $app_settings_raw = $stmt_settings->fetchAll(PDO::FETCH_KEY_PAIR);
    $app_settings = [
        'company_name' => $app_settings_raw['company_name'] ?? 'Nama Perusahaan Tidak Diatur',
        'company_logo' => $app_settings_raw['company_logo'] ?? '',
        'report_title' => $app_settings_raw['report_title'] ?? 'Laporan Inspeksi',
    ];

    // Kueri utama untuk mengambil data inspeksi
    $sql = "SELECT i.*,
                   insp.full_name as inspector_name,
                   sup.full_name as supervisor_name
            FROM inspections i
            LEFT JOIN users insp ON i.inspector_id = insp.id
            LEFT JOIN users sup ON i.supervisor_id = sup.id
            WHERE i.report_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$report_id]);
    $inspection = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$inspection) {
        die("Error: Laporan dengan ID tersebut tidak ditemukan.");
    }
    $inspection_id = $inspection['id'];

    // Kueri untuk mengambil detail area
    $stmt_areas = $pdo->prepare("SELECT * FROM inspection_areas WHERE inspection_id = ? ORDER BY id ASC");
    $stmt_areas->execute([$inspection_id]);
    $areas = $stmt_areas->fetchAll(PDO::FETCH_ASSOC);

    // Kueri untuk mengambil item checklist
    $sql_checklist = "SELECT ic.*, fci.item_title
                      FROM inspection_checklist_items ic
                      JOIN form_checklist_items fci ON ic.checklist_item_id = fci.id
                      WHERE ic.inspection_id = ?
                      ORDER BY fci.display_order ASC";
    $stmt_checklist = $pdo->prepare($sql_checklist);
    $stmt_checklist->execute([$inspection_id]);
    $checklist_items = $stmt_checklist->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// Buat instance PDF baru
$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Atur informasi dokumen
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor($app_settings['company_name']);
$pdf->SetTitle($app_settings['report_title'] . ' - ' . $inspection['report_id']);
$pdf->SetSubject('Laporan Inspeksi Kualitas');

// Atur header dan footer
// (Kita akan menonaktifkan header/footer default dan membuat header kustom di HTML)
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

// Atur margin
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(TRUE, 10);

// Tambahkan halaman
$pdf->AddPage();

// Fungsi untuk mengonversi path relatif ke path absolut jika perlu
function get_image_path($relative_path) {
    // Jika path sudah absolut atau merupakan URL, kembalikan apa adanya
    if (strpos($relative_path, '/') === 0 || filter_var($relative_path, FILTER_VALIDATE_URL)) {
        return $relative_path;
    }
    // Asumsikan path relatif terhadap root aplikasi
    return $_SERVER['DOCUMENT_ROOT'] . '/' . $relative_path;
}

// Mulai membangun konten HTML untuk PDF
$html = <<<EOD
<style>
    body { font-family: freesans; font-size: 10pt; }
    .header-table { width: 100%; border-bottom: 1px solid #000; }
    .header-table td { vertical-align: middle; }
    .logo { width: 100px; }
    .company-title { font-size: 14pt; font-weight: bold; text-align: center; }
    .report-title { font-size: 12pt; text-align: center; }
    .main-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
    .main-table th, .main-table td { border: 1px solid #333; padding: 5px; line-height: 1.5; }
    .main-table th { background-color: #f2f2f2; font-weight: bold; text-align: left; }
    .section-title { font-size: 11pt; font-weight: bold; background-color: #e9e9e9; padding: 6px; margin-top: 15px; border: 1px solid #ccc; }
    .checklist-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    .checklist-table th, .checklist-table td { border: 1px solid #333; padding: 5px; text-align: center; }
    .checklist-table th { background-color: #f2f2f2; font-weight: bold; }
    .checklist-table td.item-title { text-align: left; }
    .signature-section { margin-top: 30px; width: 100%; }
    .signature-box { width: 32%; display: inline-block; text-align: center; }
    .signature-img { max-height: 70px; }
    .signature-line { border-top: 1px solid #000; margin-top: 60px; }
    .photo { max-width: 150px; max-height: 150px; }
</style>

<!-- Header -->
<table class="header-table">
    <tr>
        <td><img src="{$app_settings['company_logo']}" class="logo"></td>
        <td>
            <div class="company-title">{$app_settings['company_name']}</div>
            <div class="report-title">{$app_settings['report_title']}</div>
        </td>
    </tr>
</table>

<!-- Informasi Umum -->
<table class="main-table">
    <tr>
        <th>Project Name</th>
        <td>{$inspection['project_name']}</td>
        <th>Inspection Date</th>
        <td>{$inspection['inspection_date']}</td>
    </tr>
    <tr>
        <th>Location</th>
        <td>{$inspection['location']}</td>
        <th>Report ID</th>
        <td>{$inspection['report_id']}</td>
    </tr>
    <tr>
        <th>Main Contractor</th>
        <td>{$inspection['contractor_name']}</td>
        <th>Sub-Contractor</th>
        <td>{$inspection['subcontractor_name']}</td>
    </tr>
     <tr>
        <th>Project No.</th>
        <td>{$inspection['project_no']}</td>
        <th>Drawing No.</th>
        <td>{$inspection['drawing_no']}</td>
    </tr>
    <tr>
        <th>Weather</th>
        <td colspan="3">{$inspection['weather']}</td>
    </tr>
    <tr>
        <th>Description of Work</th>
        <td colspan="3">{$inspection['work_description']}</td>
    </tr>
</table>

<!-- Detail Area -->
<div class="section-title">Area / Location Details</div>
<table class="checklist-table">
    <tr>
        <th style="width: 40%;">Area Name</th>
        <th style="width: 20%;">Status</th>
        <th style="width: 40%;">Photo</th>
    </tr>
EOD;

foreach ($areas as $area) {
    $photo_html = $area['area_photo'] ? '<img src="' . $area['area_photo'] . '" class="photo">' : 'No Photo';
    $html .= <<<EOD
    <tr>
        <td class="item-title">{$area['area_name']}</td>
        <td>{$area['area_status']}</td>
        <td>{$photo_html}</td>
    </tr>
EOD;
}

$html .= '</table>';


// Item Checklist
$html .= '<div class="section-title">Inspection Checklist</div>';
$html .= <<<EOD
<table class="checklist-table">
    <tr>
        <th style="width: 5%;">No.</th>
        <th style="width: 25%;" class="item-title">Item Description</th>
        <th style="width: 12%;">Status</th>
        <th style="width: 30%;">Remarks</th>
        <th style="width: 28%;">Photo</th>
    </tr>
EOD;

$item_number = 1;
foreach ($checklist_items as $item) {
    $photo_html = $item['item_photo'] ? '<img src="' . $item['item_photo'] . '" class="photo">' : 'No Photo';
    $html .= <<<EOD
    <tr>
        <td>{$item_number}</td>
        <td class="item-title">{$item['item_title']}</td>
        <td>{$item['item_status']}</td>
        <td>{$item['remarks']}</td>
        <td>{$photo_html}</td>
    </tr>
EOD;
    $item_number++;
}

$html .= '</table>';


// Tanda Tangan
$html .= '<div class="section-title">Signatures</div>';
$html .= <<<EOD
<div class="signature-section">
    <div class="signature-box">
        <img src="{$inspection['inspector_signature']}" class="signature-img"><br>
        <div class="signature-line"></div>
        ( {$inspection['inspector_name']} )<br>
        Inspector
    </div>
    <div class="signature-box">
        <img src="{$inspection['supervisor_signature']}" class="signature-img"><br>
        <div class="signature-line"></div>
        ( {$inspection['supervisor_name']} )<br>
        Supervisor
    </div>
    <div class="signature-box">
        <img src="{$inspection['contractor_signature']}" class="signature-img"><br>
        <div class="signature-line"></div>
        ( {$inspection['contractor_name']} )<br>
        Contractor
    </div>
</div>
EOD;


// Tulis HTML ke PDF
$pdf->writeHTML($html, true, false, true, false, '');

// Tutup dan output dokumen PDF
// 'I' berarti output inline ke browser
$pdf->Output('QC_Report_' . $report_id . '.pdf', 'I');

?>
