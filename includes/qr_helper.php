<?php
// includes/qr_helper.php — QR code generation using endroid/qr-code

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel\ErrorCorrectionLevelHigh;
use Endroid\QrCode\RoundBlockSizeMode\RoundBlockSizeModeMargin;

/**
 * Generate a QR code PNG for a session token and save to disk.
 * Returns the public URL of the generated image.
 */
function generate_session_qr(int $session_id, string $token): string {
    // Build the scan URL embedded in the QR
    $scan_url = BASE_URL . '/scan.php?token=' . urlencode($token);

    $qr = QrCode::create($scan_url)
        ->setEncoding(new Encoding('UTF-8'))
        ->setErrorCorrectionLevel(new ErrorCorrectionLevelHigh())
        ->setSize(400)
        ->setMargin(20)
        ->setRoundBlockSizeMode(new RoundBlockSizeModeMargin())
        ->setForegroundColor(new Color(15, 23, 42))   // dark navy
        ->setBackgroundColor(new Color(255, 255, 255));

    $writer = new PngWriter();
    $result = $writer->write($qr);

    // Save file
    if (!is_dir(QR_DIR)) {
        mkdir(QR_DIR, 0755, true);
    }
    $filename = 'session_' . $session_id . '_' . substr($token, 0, 8) . '.png';
    $filepath = QR_DIR . $filename;
    file_put_contents($filepath, $result->getString());

    return QR_URL . $filename;
}

/**
 * Create a new session in DB and generate its QR code.
 * Returns the session row array.
 */
function create_session(string $title, string $desc, string $valid_from, string $valid_until, string $created_by = 'Admin'): array {
    $token = bin2hex(random_bytes(32)); // 64-char hex

    $stmt = db()->prepare('
        INSERT INTO sessions (title, description, token, valid_from, valid_until, created_by)
        VALUES (?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([$title, $desc, $token, $valid_from, $valid_until, $created_by]);
    $id = (int) db()->lastInsertId();

    $qr_url = generate_session_qr($id, $token);

    return [
        'id'          => $id,
        'title'       => $title,
        'token'       => $token,
        'qr_url'      => $qr_url,
        'valid_from'  => $valid_from,
        'valid_until' => $valid_until,
    ];
}
