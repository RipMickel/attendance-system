<?php
// includes/export_helper.php — Excel/CSV export using PhpSpreadsheet

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color as XColor;

/**
 * Export attendance for a session (or all sessions) to XLSX and stream download.
 */
function export_attendance_xlsx(?int $session_id = null): void {
    // Build query
    if ($session_id !== null) {
        $sql = '
            SELECT
                s.title      AS session_title,
                s.valid_from AS session_date,
                COALESCE(u.name,  a.guest_name)  AS attendee_name,
                COALESCE(u.email, a.guest_email) AS attendee_email,
                COALESCE(u.student_id, \'-\')     AS student_id,
                a.scanned_at,
                a.ip_address
            FROM attendance a
            LEFT JOIN sessions s ON s.id = a.session_id
            LEFT JOIN users    u ON u.id = a.user_id
            WHERE a.session_id = ?
            ORDER BY a.scanned_at ASC
        ';
        $stmt = db()->prepare($sql);
        $stmt->execute([$session_id]);
    } else {
        $sql = '
            SELECT
                s.title      AS session_title,
                s.valid_from AS session_date,
                COALESCE(u.name,  a.guest_name)  AS attendee_name,
                COALESCE(u.email, a.guest_email) AS attendee_email,
                COALESCE(u.student_id, \'-\')     AS student_id,
                a.scanned_at,
                a.ip_address
            FROM attendance a
            LEFT JOIN sessions s ON s.id = a.session_id
            LEFT JOIN users    u ON u.id = a.user_id
            ORDER BY s.id ASC, a.scanned_at ASC
        ';
        $stmt = db()->query($sql);
    }
    $rows = $stmt->fetchAll();

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Attendance');

    // ── Header row styles ──
    $headerStyle = [
        'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF'], 'size' => 11],
        'fill' => [
            'fillType'   => Fill::FILL_SOLID,
            'startColor' => ['argb' => 'FF0F172A'],
        ],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical'   => Alignment::VERTICAL_CENTER,
        ],
        'borders' => [
            'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF334155']],
        ],
    ];

    $headers = ['Session', 'Session Date', 'Name', 'Email', 'Student ID', 'Scanned At', 'IP Address'];
    $cols    = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];

    foreach ($headers as $i => $h) {
        $sheet->setCellValue($cols[$i] . '1', $h);
    }
    $sheet->getStyle('A1:G1')->applyFromArray($headerStyle);
    $sheet->getRowDimension(1)->setRowHeight(24);

    // ── Data rows ──
    $rowNum = 2;
    foreach ($rows as $row) {
        $sheet->setCellValue("A{$rowNum}", $row['session_title']);
        $sheet->setCellValue("B{$rowNum}", $row['session_date']);
        $sheet->setCellValue("C{$rowNum}", $row['attendee_name']);
        $sheet->setCellValue("D{$rowNum}", $row['attendee_email']);
        $sheet->setCellValue("E{$rowNum}", $row['student_id']);
        $sheet->setCellValue("F{$rowNum}", $row['scanned_at']);
        $sheet->setCellValue("G{$rowNum}", $row['ip_address']);

        // Alternating row colour
        if ($rowNum % 2 === 0) {
            $sheet->getStyle("A{$rowNum}:G{$rowNum}")->getFill()
                  ->setFillType(Fill::FILL_SOLID)
                  ->getStartColor()->setARGB('FFF1F5F9');
        }
        $rowNum++;
    }

    // Auto-width columns
    foreach ($cols as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    // ── Stream download ──
    $filename = 'attendance_' . date('Ymd_His') . '.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}
