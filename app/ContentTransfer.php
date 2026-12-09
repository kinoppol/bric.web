<?php
declare(strict_types=1);

/**
 * ส่งออก/นำเข้าเนื้อหาเว็บไซต์ทั้งหมด — ใช้ย้ายเนื้อหาจากเครื่องที่เตรียมไว้ขึ้นเซิร์ฟเวอร์จริง
 *
 * ไฟล์ส่งออกเป็น .tar ธรรมดา (เขียน/อ่านเอง ไม่ต้องมีส่วนขยาย zip หรือ phar):
 *   content.json            ข้อมูลในตารางเนื้อหา + รายชื่อ migration ของต้นทาง
 *   uploads/...             รูป เอกสาร และไฟล์ที่ทำสำเนาจากเว็บเดิม
 *
 * ไม่ส่งออก: ผู้ใช้/รหัสผ่าน, คีย์ AI (เข้ารหัสด้วยกุญแจของเครื่องต้นทาง), token Facebook, ประวัติการเข้าระบบ
 * นำเข้า: ตารางที่อยู่ในไฟล์จะถูกแทนที่ทั้งตาราง · การตั้งค่าเขียนทับเฉพาะคีย์ที่อยู่ในไฟล์ · ไฟล์ใน uploads/ เพิ่ม/ทับ (ไม่ลบของเดิม)
 */
final class ContentTransfer
{
    public const FORMAT = 'bric-content';
    public const VERSION = 1;

    /** ตารางเนื้อหา (เรียงตามลำดับที่ต้องนำเข้า — ตารางแม่ก่อนตารางลูก) */
    public const TABLES = [
        'units'          => 'แผนกวิชาและหน่วยงาน',
        'menus'          => 'เมนูเว็บไซต์',
        'pages'          => 'หน้าเว็บ',
        'news'           => 'ข่าวและประกาศ',
        'slides'         => 'ภาพสไลด์',
        'popups'         => 'ป๊อปอัพ',
        'doc_categories' => 'หมวดเอกสาร',
        'documents'      => 'เอกสารเผยแพร่',
        'staff_groups'   => 'กลุ่มบุคลากร',
        'staff'          => 'บุคลากร',
        'links'          => 'ลิงก์และแบนเนอร์',
        'legacy_files'   => 'ทะเบียนไฟล์จากเว็บเดิม',
        'messages'       => 'ข้อความ/เรื่องร้องเรียน',
    ];
    /** ตารางที่ส่งออกเฉพาะเมื่อเลือก (มีข้อมูลส่วนบุคคล) */
    public const OPTIONAL = ['messages'];
    /** การตั้งค่าที่ไม่ส่งออก (ความลับ / ค่าที่ระบบบันทึกเองของแต่ละเครื่อง) */
    private const SECRET_SETTINGS = ['fb_token', 'fb_last_result', 'fb_last_sync', 'visit_count'];
    /** คอลัมน์ที่อ้างถึงผู้ใช้ — รหัสผู้ใช้ของสองเครื่องไม่ตรงกัน จึงเปลี่ยนเป็นผู้นำเข้า */
    private const USER_COLUMNS = ['author_id', 'created_by', 'updated_by', 'handled_by'];
    /** ไฟล์ที่ยอมให้นำเข้าใน uploads/ */
    private const FILE_RE = '~^uploads/(?:[A-Za-z0-9_\-]+/)*[A-Za-z0-9_\-]+\.(?:jpe?g|png|gif|webp|pdf|docx?|xlsx?|pptx?|zip)$~i';

    /* ------------------------------ ส่งออก ------------------------------ */

    /** ข้อมูลเนื้อหาทั้งหมด (ส่วน content.json) */
    public static function snapshot(bool $withMessages): array
    {
        $tables = [];
        foreach (array_keys(self::TABLES) as $t) {
            if (in_array($t, self::OPTIONAL, true) && !$withMessages) {
                continue;
            }
            if (Database::tableExists(Database::pdo(), $t)) {
                $tables[$t] = Database::all('SELECT * FROM `' . $t . '` ORDER BY 1');
            }
        }
        $settings = [];
        foreach (Database::all('SELECT `key`, `value` FROM settings') as $r) {
            if (!in_array($r['key'], self::SECRET_SETTINGS, true)) {
                $settings[$r['key']] = $r['value'];
            }
        }
        return [
            'format'     => self::FORMAT,
            'version'    => self::VERSION,
            'created_at' => date('c'),
            'site'       => Settings::get('site_name'),
            'source'     => abs_url(),
            'migrations' => array_keys((new Migrator(Database::pdo(), BASE_PATH . '/migrations'))->applied()),
            'settings'   => $settings,
            'tables'     => $tables,
        ];
    }

    /** ไฟล์ใน uploads/ ที่จะส่งออก [path relative => absolute] */
    public static function uploadFiles(): array
    {
        $root = BASE_PATH . '/uploads';
        $out = [];
        if (!is_dir($root)) {
            return $out;
        }
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            $rel = 'uploads/' . str_replace('\\', '/', substr($f->getPathname(), strlen($root) + 1));
            if ($f->isFile() && preg_match(self::FILE_RE, $rel)) {
                $out[$rel] = $f->getPathname();
            }
        }
        ksort($out);
        return $out;
    }

    /** ส่งไฟล์ .tar ออกไปยังเบราว์เซอร์โดยตรง (ไม่สร้างไฟล์ชั่วคราว) */
    public static function streamExport(bool $withUploads, bool $withMessages): never
    {
        @set_time_limit(0);
        $json = json_encode(self::snapshot($withMessages), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        $files = $withUploads ? self::uploadFiles() : [];
        $size = self::tarSize(strlen($json)) + 1024;
        foreach ($files as $abs) {
            $size += self::tarSize((int) filesize($abs));
        }
        while (ob_get_level()) {
            ob_end_clean();
        }
        $name = 'bric-content-' . date('Ymd-Hi') . ($withUploads ? '' : '-no-files') . '.tar';
        header('Content-Type: application/x-tar');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . $size);
        header('Cache-Control: no-store');
        $out = fopen('php://output', 'wb');
        self::tarEntry($out, 'content.json', $json);
        foreach ($files as $rel => $abs) {
            self::tarFile($out, $rel, $abs);
        }
        fwrite($out, str_repeat("\0", 1024));
        fclose($out);
        exit;
    }

    /** บันทึกสำรองเนื้อหาปัจจุบัน (ไม่รวมไฟล์) ไว้ใน storage/backups ก่อนนำเข้า */
    public static function backupBeforeImport(): string
    {
        $dir = BASE_PATH . '/storage/backups';
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
            throw new RuntimeException('สร้างโฟลเดอร์ storage/backups ไม่ได้');
        }
        $path = $dir . '/before-import-' . date('Ymd-His') . '.tar';
        $fh = fopen($path, 'wb');
        self::tarEntry($fh, 'content.json', json_encode(self::snapshot(true), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
        fwrite($fh, str_repeat("\0", 1024));
        fclose($fh);
        return 'storage/backups/' . basename($path);
    }

    /* ------------------------------ นำเข้า ------------------------------ */

    /**
     * ตรวจไฟล์ก่อนนำเข้า
     * @return array{meta:array, counts:array<string,int>, files:int, bytes:int, missing:list<string>}
     */
    public static function inspect(string $tar): array
    {
        $meta = null;
        $files = $bytes = 0;
        self::tarRead($tar, function (string $name, int $size, $fh) use (&$meta, &$files, &$bytes) {
            if ($name === 'content.json') {
                $meta = self::decode(self::readBytes($fh, $size));
            } elseif (preg_match(self::FILE_RE, $name) && !str_contains($name, '..')) {
                $files++;
                $bytes += $size;
            }
        });
        if (!$meta) {
            throw new RuntimeException('ไม่พบ content.json ในไฟล์ — ไม่ใช่ไฟล์ส่งออกจากระบบนี้');
        }
        $counts = [];
        foreach ($meta['tables'] as $t => $rows) {
            if (isset(self::TABLES[$t])) {
                $counts[$t] = count($rows);
            }
        }
        $applied = array_keys((new Migrator(Database::pdo(), BASE_PATH . '/migrations'))->applied());
        $missing = array_values(array_diff((array) ($meta['migrations'] ?? []), $applied));
        return ['meta' => array_diff_key($meta, ['tables' => 1, 'settings' => 1]) + ['settings_count' => count($meta['settings'] ?? [])],
                'counts' => $counts, 'files' => $files, 'bytes' => $bytes, 'missing' => $missing];
    }

    /**
     * นำเข้าเนื้อหาและไฟล์
     * @return array{tables:array<string,int>, settings:int, files:int, skipped:int, backup:string}
     */
    public static function import(string $tar, int $userId, bool $withFiles): array
    {
        @set_time_limit(0);
        $info = self::inspect($tar);
        if ($info['missing']) {
            throw new RuntimeException('เซิร์ฟเวอร์นี้ยังไม่ได้ปรับฐานข้อมูลให้ทันต้นทาง (ขาด ' . implode(', ', $info['missing']) . ') — อัปเดตระบบและรัน Migrations ก่อน');
        }
        $meta = null;
        self::tarRead($tar, function (string $name, int $size, $fh) use (&$meta) {
            if ($name === 'content.json') {
                $meta = self::decode(self::readBytes($fh, $size));
                return false;   // หยุดอ่าน
            }
        });
        $backup = self::backupBeforeImport();

        $pdo = Database::pdo();
        $done = [];
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        try {
            $pdo->beginTransaction();
            foreach (array_keys(self::TABLES) as $t) {
                if (!array_key_exists($t, $meta['tables']) || !Database::tableExists($pdo, $t)) {
                    continue;   // ไม่มีในไฟล์ → คงข้อมูลเดิมไว้
                }
                $cols = array_column(Database::all('SHOW COLUMNS FROM `' . $t . '`'), 'Field');
                $pdo->exec('DELETE FROM `' . $t . '`');
                $n = 0;
                foreach ($meta['tables'][$t] as $row) {
                    $row = array_intersect_key((array) $row, array_flip($cols));
                    foreach (self::USER_COLUMNS as $uc) {
                        if (array_key_exists($uc, $row) && $row[$uc] !== null) {
                            $row[$uc] = $uc === 'handled_by' ? null : $userId;
                        }
                    }
                    if (!$row) {
                        continue;
                    }
                    $keys = array_keys($row);
                    $pdo->prepare('INSERT INTO `' . $t . '` (`' . implode('`,`', $keys) . '`) VALUES (' . implode(',', array_fill(0, count($keys), '?')) . ')')
                        ->execute(array_values($row));
                    $n++;
                }
                $done[$t] = $n;
            }
            $st = $pdo->prepare('INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)');
            $ns = 0;
            foreach ((array) ($meta['settings'] ?? []) as $k => $v) {
                if (is_string($k) && preg_match('~^[a-z0-9_]{1,64}$~', $k) && !in_array($k, self::SECRET_SETTINGS, true)) {
                    $st->execute([$k, $v === null ? null : (string) $v]);
                    $ns++;
                }
            }
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw new RuntimeException('นำเข้าข้อมูลไม่สำเร็จ (ข้อมูลเดิมไม่ถูกเปลี่ยน): ' . $ex->getMessage());
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }

        $files = $skipped = 0;
        if ($withFiles) {
            self::tarRead($tar, function (string $name, int $size, $fh) use (&$files, &$skipped) {
                if ($name === 'content.json') {
                    return;
                }
                if (!preg_match(self::FILE_RE, $name) || str_contains($name, '..')) {
                    $skipped++;
                    return;
                }
                $dest = BASE_PATH . '/' . $name;
                if (is_file($dest) && filesize($dest) === $size) {
                    return;   // มีอยู่แล้ว
                }
                if (!is_dir(dirname($dest)) && !@mkdir(dirname($dest), 0775, true)) {
                    throw new RuntimeException('สร้างโฟลเดอร์ ' . dirname($name) . ' ไม่ได้ — ตรวจสิทธิ์เขียนของ uploads/');
                }
                $w = fopen($dest . '.part', 'wb');
                if (!$w) {
                    throw new RuntimeException('เขียนไฟล์ ' . $name . ' ไม่ได้ — ตรวจสิทธิ์เขียนของ uploads/');
                }
                for ($left = $size; $left > 0;) {
                    $buf = fread($fh, min(1048576, $left));
                    if ($buf === false || $buf === '') {
                        break;
                    }
                    fwrite($w, $buf);
                    $left -= strlen($buf);
                }
                fclose($w);
                rename($dest . '.part', $dest);
                $files++;
            });
        }
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
        return ['tables' => $done, 'settings' => $ns, 'files' => $files, 'skipped' => $skipped, 'backup' => $backup];
    }

    private static function decode(string $json): array
    {
        $d = json_decode($json, true);
        if (!is_array($d) || ($d['format'] ?? '') !== self::FORMAT || !is_array($d['tables'] ?? null)) {
            throw new RuntimeException('content.json ไม่ถูกต้อง หรือไม่ใช่ไฟล์ส่งออกจากระบบนี้');
        }
        if ((int) ($d['version'] ?? 0) > self::VERSION) {
            throw new RuntimeException('ไฟล์นี้มาจากระบบรุ่นใหม่กว่า — อัปเดตระบบบนเซิร์ฟเวอร์นี้ก่อน');
        }
        return $d;
    }

    /* ------------------------------ tar (ustar) ------------------------------ */

    private static function tarSize(int $bytes): int
    {
        return 512 + (int) ceil($bytes / 512) * 512;
    }

    private static function tarHeader(string $name, int $size, int $mtime): string
    {
        $prefix = '';
        if (strlen($name) > 100) {
            $cut = strrpos(substr($name, 0, 155), '/');
            if ($cut === false || strlen($name) - $cut - 1 > 100) {
                throw new RuntimeException('ชื่อไฟล์ยาวเกินไป: ' . $name);
            }
            [$prefix, $name] = [substr($name, 0, $cut), substr($name, $cut + 1)];
        }
        $h = str_pad($name, 100, "\0") . "0000644\0" . "0000000\0" . "0000000\0"
            . sprintf('%011o', $size) . "\0" . sprintf('%011o', $mtime) . "\0"
            . '        ' . '0' . str_repeat("\0", 100) . "ustar\0" . '00'
            . str_pad('', 32, "\0") . str_pad('', 32, "\0") . str_repeat("\0", 16)
            . str_pad($prefix, 155, "\0") . str_repeat("\0", 12);
        $sum = array_sum(array_map('ord', str_split($h)));
        return substr_replace($h, sprintf('%06o', $sum) . "\0 ", 148, 8);
    }

    /** @param resource $out */
    private static function tarEntry($out, string $name, string $data): void
    {
        fwrite($out, self::tarHeader($name, strlen($data), time()) . $data . str_repeat("\0", (512 - strlen($data) % 512) % 512));
    }

    /** @param resource $out */
    private static function tarFile($out, string $name, string $abs): void
    {
        $size = (int) filesize($abs);
        fwrite($out, self::tarHeader($name, $size, (int) filemtime($abs)));
        $in = fopen($abs, 'rb');
        stream_copy_to_stream($in, $out);
        fclose($in);
        fwrite($out, str_repeat("\0", (512 - $size % 512) % 512));
    }

    /**
     * อ่านไฟล์ tar ทีละรายการ — callback(name, size, handle) อ่านเนื้อไฟล์จาก handle ได้ไม่เกิน size ไบต์ · คืน false เพื่อหยุด
     */
    private static function tarRead(string $path, callable $cb): void
    {
        $fh = fopen($path, 'rb');
        if (!$fh) {
            throw new RuntimeException('เปิดไฟล์ที่อัปโหลดไม่ได้');
        }
        try {
            while (!feof($fh)) {
                $h = fread($fh, 512);
                if ($h === false || strlen($h) < 512 || trim($h, "\0") === '') {
                    break;
                }
                $sum = 0;
                for ($i = 0; $i < 512; $i++) {
                    $sum += ($i >= 148 && $i < 156) ? 32 : ord($h[$i]);
                }
                if ($sum !== octdec(trim(substr($h, 148, 8), "\0 "))) {
                    throw new RuntimeException('ไฟล์ .tar เสียหาย (checksum ไม่ตรง) — อัปโหลดใหม่');
                }
                $name = rtrim(substr($h, 0, 100), "\0");
                $prefix = rtrim(substr($h, 345, 155), "\0");
                if ($prefix !== '') {
                    $name = $prefix . '/' . $name;
                }
                $size = (int) octdec(trim(substr($h, 124, 12), "\0 "));
                $type = $h[156];
                $start = ftell($fh);
                if ($type === '0' || $type === "\0") {
                    if ($cb($name, $size, $fh) === false) {
                        return;
                    }
                }
                fseek($fh, $start + (int) ceil($size / 512) * 512);
            }
        } finally {
            fclose($fh);
        }
    }

    /** @param resource $fh */
    private static function readBytes($fh, int $size): string
    {
        if ($size > 200 * 1048576) {
            throw new RuntimeException('content.json ใหญ่ผิดปกติ');
        }
        $buf = '';
        while (strlen($buf) < $size && !feof($fh)) {
            $buf .= fread($fh, $size - strlen($buf));
        }
        return $buf;
    }
}
