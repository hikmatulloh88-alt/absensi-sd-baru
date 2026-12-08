<?php
declare(strict_types=1);

/** Parse Indonesian Rupiah values from RKAS CSV exports. */
function rkas_money($raw): ?float
{
    $v = trim((string) $raw);
    if ($v === '') return null;
    $v = str_replace(['Rp', 'rp', ' ', "\t"], '', $v);
    if (str_contains($v, ',') && str_contains($v, '.')) {
        if (strrpos($v, ',') > strrpos($v, '.')) $v = str_replace(',', '.', str_replace('.', '', $v));
        else $v = str_replace(',', '', $v);
    } elseif (str_contains($v, ',')) {
        if (preg_match('/^\d{1,3}(,\d{3})+$/', $v)) $v = str_replace(',', '', $v);
        else $v = str_replace(',', '.', $v);
    } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $v)) {
        $v = str_replace('.', '', $v);
    }
    return is_numeric($v) && is_finite((float) $v) && (float) $v >= 0 ? (float) $v : null;
}

/** Normalize CSV header names, including a UTF-8 BOM. */
function rkas_norm(string $s): string
{
    $s = strtolower(trim(preg_replace('/\x{FEFF}/u', '', $s) ?? $s));
    return preg_replace('/[^a-z0-9]+/', '', $s) ?? $s;
}

/**
 * Cari path executable pdftotext di berbagai lokasi umum Windows/XAMPP.
 */
function rkas_find_pdftotext(): string
{
    $configured = getenv('RKAS_PDFTOTEXT');
    if (is_string($configured) && trim($configured) !== '' && is_file(trim($configured))) {
        return trim($configured);
    }
    $candidates = [
        'C:\\poppler\\bin\\pdftotext.exe',
        'C:\\poppler\\Library\\bin\\pdftotext.exe',
        'C:\\poppler-windows\\bin\\pdftotext.exe',
        'C:\\Program Files\\poppler\\Library\\bin\\pdftotext.exe',
        'C:\\Program Files\\poppler\\bin\\pdftotext.exe',
        'C:\\Program Files (x86)\\poppler\\bin\\pdftotext.exe',
        'C:\\tools\\poppler\\bin\\pdftotext.exe',
        'C:\\tools\\poppler\\Library\\bin\\pdftotext.exe',
        'C:\\xampp\\poppler\\bin\\pdftotext.exe',
        'C:\\xampp\\tools\\poppler\\Library\\bin\\pdftotext.exe',
        'C:\\xampp\\tools\\pdftotext.exe',
    ];
    foreach ($candidates as $c) {
        if (is_file($c)) return $c;
    }
    return 'pdftotext';
}

/**
 * Decode PDF string token: handles octal escapes, hex strings, etc.
 */
function rkas_decode_pdf_string(string $raw): string
{
    // Octal escapes \nnn
    $s = preg_replace_callback('/\\\\([0-7]{1,3})/', function ($m) {
        return chr(octdec($m[1]));
    }, $raw) ?? $raw;
    // Standard escape sequences
    $s = str_replace(
        ['\\n', '\\r', '\\t', '\\b', '\\f', '\\(', '\\)', '\\\\'],
        ["\n",  "\r",  "\t",  "\x08", "\x0C", '(',   ')',   '\\'],
        $s
    );
    return $s;
}

/**
 * Baca teks dari PDF menggunakan PHP murni.
 * Mendukung:
 *   - Stream tidak terkompresi (teks langsung)
 *   - Stream terkompresi FlateDecode (zlib/deflate) — format PDF modern
 *   - Operator Tj, TJ, ' , " dalam content stream
 */
function rkas_pdf_read_native(string $path): string
{
    $content = @file_get_contents($path);
    if (!$content || strlen($content) < 10) return '';

    $textChunks = [];

    // --- 1. Ekstrak semua stream (compressed & uncompressed) ---
    preg_match_all('/<<([^>]*)>>\s*stream\r?\n(.*?)\r?\nendstream/s', $content, $streamMatches, PREG_SET_ORDER);
    foreach ($streamMatches as $sm) {
        $dictRaw = $sm[1];
        $streamData = $sm[2];
        // Cek apakah FlateDecode
        $isFlate = stripos($dictRaw, 'FlateDecode') !== false || stripos($dictRaw, '/Fl ') !== false;
        if ($isFlate) {
            // Coba decompress dengan zlib
            $decoded = @gzuncompress($streamData);
            if ($decoded === false) {
                // Coba dengan inflate (tanpa header)
                $decoded = @gzinflate($streamData);
            }
            if ($decoded !== false) {
                $streamData = $decoded;
            } else {
                continue; // lewati stream yang gagal decompress
            }
        }
        // Cek apakah ini content stream (mengandung BT/ET)
        if (!str_contains($streamData, 'BT') || !str_contains($streamData, 'ET')) continue;

        $textChunks[] = rkas_extract_text_from_stream($streamData);
    }

    // --- 2. Fallback: ekstrak langsung dari body PDF (PDF lama/uncompressed) ---
    if (empty($textChunks) || trim(implode('', $textChunks)) === '') {
        $textChunks[] = rkas_extract_text_from_stream($content);
    }

    $text = implode("\n", $textChunks);
    $text = preg_replace('/\r\n|\r/', "\n", $text) ?? $text;
    $text = preg_replace('/[ \t]+/', ' ', $text) ?? $text;
    return trim($text);
}

/**
 * Ekstrak teks dari content stream PDF.
 * Memproses operator BT/ET, Tj, TJ, Td, TD, T*, ' ", Tf, Tm.
 */
function rkas_extract_text_from_stream(string $stream): string
{
    $text = '';
    $inBT = false;
    // Tokenizer sederhana untuk content stream
    $pos = 0;
    $len = strlen($stream);
    $currentLine = '';
    $lastTy = 0.0; // posisi Y terakhir untuk deteksi baris baru

    // Kumpulkan semua pasangan (string, operator)
    $tokens = [];
    preg_match_all(
        '/(\((?:[^)(\\\\]|\\\\.)*\))' .        // literal string (...)
        '|(\[(?:[^\[\]]|\[[^\]]*\])*\])' .      // array string [...]
        '|(<[0-9a-fA-F\s]*>)' .                 // hex string <...>
        '|(-?\d+\.?\d*|-?\.\d+)' .              // number
        '|\/\S+' .                               // name /...
        '|([A-Za-z\'"*]+)/',                     // operator
        $stream,
        $tokens,
        PREG_SET_ORDER
    );

    $stack = [];
    foreach ($tokens as $tok) {
        $full = $tok[0];
        // Literal string
        if (isset($tok[1]) && $tok[1] !== '') {
            $inner = substr($full, 1, -1);
            $stack[] = ['type' => 'str', 'val' => rkas_decode_pdf_string($inner)];
            continue;
        }
        // Array string
        if (isset($tok[2]) && $tok[2] !== '') {
            $stack[] = ['type' => 'arr', 'raw' => $full];
            continue;
        }
        // Hex string
        if (isset($tok[3]) && $tok[3] !== '') {
            $hex = preg_replace('/\s+/', '', substr($full, 1, -1));
            $bytes = '';
            for ($i = 0; $i < strlen($hex); $i += 2) {
                $bytes .= chr(hexdec(substr($hex, $i, 2)));
            }
            $stack[] = ['type' => 'str', 'val' => $bytes];
            continue;
        }
        // Number
        if (is_numeric($full)) {
            $stack[] = ['type' => 'num', 'val' => (float) $full];
            continue;
        }
        // Name
        if ($full[0] === '/') {
            $stack[] = ['type' => 'name', 'val' => $full];
            continue;
        }

        // Operator
        $op = $full;
        switch ($op) {
            case 'BT':
                $inBT = true;
                $stack = [];
                break;
            case 'ET':
                $inBT = false;
                $text .= "\n";
                $stack = [];
                break;
            case 'Tj':
                if ($inBT && !empty($stack)) {
                    $last = end($stack);
                    if ($last['type'] === 'str') {
                        $text .= $last['val'];
                    }
                }
                $stack = [];
                break;
            case 'TJ':
                if ($inBT && !empty($stack)) {
                    $last = end($stack);
                    if ($last['type'] === 'arr') {
                        // Parse array: [(str) num (str) ...]
                        preg_match_all('/\((?:[^)(\\\\]|\\\\.)*\)|<[0-9a-fA-F\s]*>|-?\d+\.?\d*/', $last['raw'], $arrToks);
                        foreach ($arrToks[0] as $at) {
                            if ($at[0] === '(') {
                                $decoded = rkas_decode_pdf_string(substr($at, 1, -1));
                                $text .= $decoded;
                            } elseif ($at[0] === '<') {
                                $hex = preg_replace('/\s+/', '', substr($at, 1, -1));
                                for ($i = 0; $i < strlen($hex); $i += 2) {
                                    $text .= chr(hexdec(substr($hex, $i, 2)));
                                }
                            } elseif (is_numeric($at)) {
                                // kerning: besar negatif = spasi antar kata
                                if ((float)$at < -200) $text .= ' ';
                            }
                        }
                    }
                }
                $stack = [];
                break;
            case "'":
            case '"':
                // Move to next line then show text
                $text .= "\n";
                if ($inBT && !empty($stack)) {
                    $last = end($stack);
                    if ($last['type'] === 'str') $text .= $last['val'];
                }
                $stack = [];
                break;
            case 'Td':
            case 'TD':
                // Text position change — jika Ty != 0 berarti pindah baris
                if (count($stack) >= 2) {
                    $ty = $stack[count($stack)-1]['val'] ?? 0;
                    if (is_numeric($ty) && (float)$ty != 0.0) {
                        $text .= "\n";
                    }
                }
                $stack = [];
                break;
            case 'T*':
                $text .= "\n";
                $stack = [];
                break;
            case 'Tm':
                // Matriks teks baru, biasanya baris baru
                if (count($stack) >= 6) {
                    $ty = $stack[5]['val'] ?? 0;
                    if (abs((float)$ty - $lastTy) > 2) {
                        $text .= "\n";
                        $lastTy = (float)$ty;
                    }
                }
                $stack = [];
                break;
            default:
                // Bersihkan stack untuk operator lain
                if (ctype_upper($op[0] ?? '') || in_array($op, ['cm','q','Q','re','f','S','s','g','G','rg','RG','w','J','j','M','d','ri','i','gs'])) {
                    $stack = [];
                }
                break;
        }
    }

    return $text;
}

/**
 * Extract line-item budgets from a text-based RKAS PDF.
 * Tries pdftotext (Poppler) first; falls back to native PHP PDF extraction.
 * Returns CSV text for the existing validation/preview pipeline.
 */
function rkas_pdf_to_csv(string $path, string $source): string
{
    if (!in_array($source, ['BOSP', 'BOS_KINERJA'], true)) {
        throw new RuntimeException('Sumber dana PDF tidak valid.');
    }
    $fh = @fopen($path, 'rb');
    $signature = $fh ? fread($fh, 5) : false;
    if ($fh) fclose($fh);
    if ($signature !== '%PDF-') {
        throw new RuntimeException('File bukan PDF yang valid.');
    }

    $text = '';
    $usedPdftotext = false;

    // --- Coba ekstraksi via pdftotext (Poppler) ---
    if (function_exists('exec')) {
        $pdftotext = rkas_find_pdftotext();
        $output = [];
        $status = 1;
        try {
            exec(escapeshellarg($pdftotext) . ' -layout -enc UTF-8 ' . escapeshellarg($path) . ' - 2>&1', $output, $status);
        } catch (Throwable $e) {
            $status = 1;
        }
        $raw = implode("\n", $output);
        $notFound = stripos($raw, 'not recognized') !== false
            || stripos($raw, 'command not found') !== false
            || stripos($raw, 'No such file') !== false
            || stripos($raw, 'is not recognized as an internal') !== false;
        if ($status === 0 && !$notFound && trim($raw) !== '') {
            $text = $raw;
            $usedPdftotext = true;
        }
    }
    // --- Fallback: ekstraksi PHP murni (FlateDecode + content stream) ---
    if ($text === '') {
        $text = rkas_pdf_read_native($path);
    }

    if (trim($text) === '') {
        throw new RuntimeException(
            'PDF tidak dapat dibaca. Kemungkinan PDF ini merupakan hasil scan/gambar (bukan teks digital). ' .
            'Solusi: (1) Buka RKAS di aplikasi ARKAS → ekspor/cetak ke PDF berbasis teks, ' .
            'atau (2) ekspor langsung sebagai CSV lalu impor CSV tersebut.'
        );
    }

    $lines = preg_split('/\R/u', $text) ?: [];
    $rows = [];
    $last = null;
    $accountPattern = '5\\.\\d{1,2}\\.\\d{2}\\.\\d{2}\\.\\d{2}\\.\\d{4}';
    $codePattern = '(?:\\d{2}\\.){1,4}';
    foreach ($lines as $line) {
        $line = trim((string) $line);
        if ($line === '') continue;
        $matched = preg_match('/^\\d+\\s+(' . $accountPattern . ')\\s+(' . $codePattern . ')\\s+(\\d{3})\\.\\s+(.+?)\\s+((?:\\d[\\d.]*\\s+){12}\\d[\\d.]*)$/u', $line, $m);
        if ($matched === 1) {
            preg_match_all('/\\d[\\d.]*/', $m[5], $amountMatches);
            $amounts = $amountMatches[0] ?? [];
            if (count($amounts) !== 13) { $last = null; continue; }
            $opIndex    = $source === 'BOS_KINERJA' ? 7 : 1;
            $modalIndex = $source === 'BOS_KINERJA' ? 8 : 2;
            $operation  = rkas_money($amounts[$opIndex] ?? '');
            $capital    = rkas_money($amounts[$modalIndex] ?? '');
            if ($operation === null || $capital === null) { $last = null; continue; }
            $description = trim((string) $m[4]);
            $code        = trim((string) $m[2] . ' ' . (string) $m[3]);
            $account     = trim((string) $m[1]);
            $last = null;
            if ($operation > 0 && $capital > 0) {
                $rows[] = ['kode_kegiatan' => $code . '-O', 'kode_rekening' => $account, 'uraian' => $description . ' (Operasi)', 'jenis_belanja' => 'OPERASI', 'pagu' => $operation];
                $rows[] = ['kode_kegiatan' => $code . '-M', 'kode_rekening' => $account, 'uraian' => $description . ' (Modal)',   'jenis_belanja' => 'MODAL',   'pagu' => $capital];
                $last = count($rows) - 2;
            } elseif ($operation > 0) {
                $rows[] = ['kode_kegiatan' => $code, 'kode_rekening' => $account, 'uraian' => $description, 'jenis_belanja' => 'OPERASI', 'pagu' => $operation];
                $last = count($rows) - 1;
            } elseif ($capital > 0) {
                $rows[] = ['kode_kegiatan' => $code, 'kode_rekening' => $account, 'uraian' => $description, 'jenis_belanja' => 'MODAL', 'pagu' => $capital];
                $last = count($rows) - 1;
            }
            continue;
        }
        // Subtotal rows and page furniture end any wrapped item description.
        if (preg_match('/^\\d+\\s+/', $line)
            || preg_match('/^(Kertas Kerja|Halaman|Sumber Dana|No\\.|Urut|Kode Rekening|KERTAS KERJA|A\\.|B\\.|Kec\\.|Komite Sekolah|Kepala Sekolah|Bendahara Sekolah|NIP:)/iu', $line)
            || preg_match('/^(Belanja|Operasi|Modal)\\s+/iu', $line)) {
            $last = null;
            continue;
        }
        // Wrapped descriptions continue on the next indented line.
        if ($last !== null && !preg_match('/\\d{1,3}(?:\\.\\d{3})+/', $line)) {
            $rows[$last]['uraian'] = trim($rows[$last]['uraian'] . ' ' . $line);
        }
    }

    if (!$rows) {
        throw new RuntimeException(
            'Tidak ditemukan baris rincian anggaran dalam PDF. ' .
            'Pastikan PDF RKAS berbasis teks dan memiliki kolom alokasi ' .
            ($source === 'BOS_KINERJA' ? 'BOS Kinerja' : 'BOSP Reguler') . '. ' .
            'Jika PDF merupakan hasil scan, ekspor sebagai CSV dari aplikasi ARKAS.'
        );
    }

    $csv = fopen('php://temp', 'r+');
    if (!$csv) throw new RuntimeException('Gagal menyiapkan data hasil ekstraksi PDF.');
    fputcsv($csv, ['kode_kegiatan', 'kode_rekening', 'uraian', 'jenis_belanja', 'pagu']);
    foreach ($rows as $row) {
        fputcsv($csv, [
            $row['kode_kegiatan'],
            $row['kode_rekening'],
            $row['uraian'],
            $row['jenis_belanja'],
            number_format((float) $row['pagu'], 2, '.', ''),
        ]);
    }
    rewind($csv);
    $result = stream_get_contents($csv);
    fclose($csv);
    if (!is_string($result) || $result === '') throw new RuntimeException('Data PDF gagal dikonversi untuk pratinjau.');
    return $result;
}
