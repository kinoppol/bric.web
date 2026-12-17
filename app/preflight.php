<?php
/*
 * ตรวจความพร้อมก่อนโหลดระบบ + แสดงสาเหตุแทนหน้าขาว "HTTP ERROR 500"
 *
 * ไฟล์นี้ (และ index.php / install.php ที่เรียกไฟล์นี้) ต้องเขียนด้วยไวยากรณ์ที่ PHP รุ่นเก่า (5.4+) อ่านได้
 * ห้ามใช้ type hint, return type, ??, fn, match ฯลฯ — ไม่งั้นบนเซิร์ฟเวอร์ PHP เก่าจะ parse ไม่ผ่านและได้หน้าขาวเหมือนเดิม
 *
 *  1) PHP ต่ำกว่า 8.2 หรือขาดส่วนขยายที่จำเป็น → แสดงรายการปัญหาและวิธีแก้ แล้วหยุด
 *  2) เกิด fatal error ภายหลัง (parse error, ฟังก์ชันไม่มี, exception ที่ไม่มีใครจับ) → แสดงหน้าแจ้งข้อผิดพลาด
 *     ยังไม่ได้ติดตั้ง หรือเปิด debug: แสดงรายละเอียด · ติดตั้งแล้ว: แสดงข้อความทั่วไปและบันทึกรายละเอียดลง storage/logs
 */

if (!function_exists('bric_preflight_page')) {

    function bric_preflight_root()
    {
        return dirname(__DIR__);
    }

    function bric_preflight_installed()
    {
        return is_file(bric_preflight_root() . '/storage/installed.lock');
    }

    /** หน้าแจ้งข้อผิดพลาดแบบไม่พึ่งไฟล์อื่น */
    function bric_preflight_page($title, $intro, $items, $hint)
    {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=utf-8');
            header('Cache-Control: no-store');
        }
        $h = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
        $li = '';
        foreach ($items as $it) {
            $li .= '<li>' . $h($it) . '</li>';
        }
        echo '<!doctype html><html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<meta name="robots" content="noindex"><title>' . $h($title) . '</title><style>'
            . 'body{font-family:system-ui,Tahoma,sans-serif;background:#fdf8f1;color:#2b1d1e;margin:0;padding:48px 16px;line-height:1.6}'
            . '.b{max-width:640px;margin:auto;background:#fff;border-top:6px solid #f5b800;border-radius:18px;box-shadow:0 10px 30px rgba(80,20,25,.12);padding:28px}'
            . 'h1{color:#8a1c24;margin:0 0 8px;font-size:1.4rem}ul{padding-left:20px}li{margin:6px 0;word-break:break-word}'
            . '.hint{background:#fff7e0;border-radius:10px;padding:12px 14px;font-size:.92rem}code{background:#f3ece2;padding:1px 5px;border-radius:5px}</style></head>'
            . '<body><div class="b"><h1>' . $h($title) . '</h1><p>' . $h($intro) . '</p>'
            . ($li !== '' ? '<ul>' . $li . '</ul>' : '')
            . ($hint !== '' ? '<p class="hint">' . $h($hint) . '</p>' : '')
            . '</div></body></html>';
        exit;
    }

    function bric_preflight_log($msg)
    {
        $dir = bric_preflight_root() . '/storage/logs';
        if (is_dir($dir) && is_writable($dir)) {
            @file_put_contents($dir . '/app-' . date('Y-m') . '.log', '[' . date('Y-m-d H:i:s') . '] ' . $msg . "\n", FILE_APPEND | LOCK_EX);
        }
        @error_log($msg);
    }

    /** แสดงข้อผิดพลาดที่ทำให้หน้าเว็บหยุดทำงาน */
    function bric_preflight_fail($msg, $file, $line)
    {
        $root = str_replace('\\', '/', bric_preflight_root()) . '/';
        $where = str_replace($root, '', str_replace('\\', '/', (string) $file)) . ':' . (int) $line;
        bric_preflight_log('FATAL ' . $msg . ' @ ' . $where);

        $cfg = isset($GLOBALS['config']) && is_array($GLOBALS['config']) ? $GLOBALS['config'] : array();
        $debug = !empty($cfg['app']['debug']);
        if (!bric_preflight_installed() || $debug) {
            bric_preflight_page(
                'ระบบทำงานไม่ได้',
                'เกิดข้อผิดพลาดระหว่างโหลดหน้าเว็บ:',
                array(str_replace($root, '', str_replace('\\', '/', $msg)), 'ตำแหน่ง: ' . $where, 'PHP ' . PHP_VERSION . ' (' . PHP_SAPI . ')'),
                bric_preflight_installed()
                    ? 'กำลังแสดงรายละเอียดเพราะเปิด debug ไว้ใน config/config.php — ปิดเมื่อแก้เสร็จ'
                    : 'ยังไม่ได้ติดตั้งระบบ จึงแสดงรายละเอียดเต็ม · เมื่อแก้แล้วให้เปิด install.php เพื่อติดตั้งต่อ'
            );
        }
        bric_preflight_page(
            'ระบบขัดข้องชั่วคราว',
            'กรุณาลองใหม่อีกครั้งในภายหลัง',
            array(),
            'ผู้ดูแลระบบ: ดูรายละเอียดได้ที่ storage/logs/app-' . date('Y-m') . '.log หรือ error log ของเว็บเซิร์ฟเวอร์ (เวลา ' . date('Y-m-d H:i:s') . ')'
        );
    }

    /* ---------- 1) ตรวจ PHP และส่วนขยาย ---------- */
    $bricProblems = array();
    if (version_compare(PHP_VERSION, '8.2.0', '<')) {
        $bricProblems[] = 'ต้องใช้ PHP 8.2 ขึ้นไป แต่เซิร์ฟเวอร์ใช้ PHP ' . PHP_VERSION . ' — เปลี่ยนรุ่น PHP ของเว็บนี้ในแผงควบคุมโฮสติ้ง (เช่น DirectAdmin/cPanel › PHP Version) หรือ php-fpm ของ virtual host';
    }
    $bricExt = array(
        'pdo' => 'เชื่อมต่อฐานข้อมูล', 'pdo_mysql' => 'ไดรเวอร์ MariaDB/MySQL', 'mbstring' => 'ข้อความภาษาไทย (UTF-8)',
        'json' => 'อ่าน/เขียน JSON', 'session' => 'การเข้าสู่ระบบ', 'fileinfo' => 'ตรวจชนิดไฟล์ที่อัปโหลด', 'openssl' => 'สุ่มค่าความปลอดภัย / HTTPS',
    );
    foreach ($bricExt as $bricName => $bricWhy) {
        if (!extension_loaded($bricName)) {
            $bricProblems[] = 'ไม่มีส่วนขยาย PHP "' . $bricName . '" (' . $bricWhy . ') — เปิดใช้ใน php.ini หรือแผงควบคุมโฮสติ้ง';
        }
    }
    if ($bricProblems) {
        bric_preflight_log('PREFLIGHT ' . implode(' | ', $bricProblems));
        bric_preflight_page(
            'เซิร์ฟเวอร์ยังไม่พร้อมสำหรับเว็บไซต์นี้',
            'พบปัญหาที่ต้องแก้ก่อนจึงจะติดตั้งหรือใช้งานได้:',
            $bricProblems,
            'แก้ตามรายการแล้วรีเฟรชหน้านี้ · ถ้ายังไม่ได้ติดตั้ง ระบบจะพาไปหน้าติดตั้งเอง'
        );
    }
    unset($bricProblems, $bricExt, $bricName, $bricWhy);

    /* ---------- 2) จับ fatal error ที่เกิดภายหลัง ---------- */
    ini_set('display_errors', '0');
    register_shutdown_function(function () {
        $e = error_get_last();
        if ($e && in_array($e['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR), true)) {
            $msg = preg_replace('/\s+Stack trace:.*$/s', '', (string) $e['message']);
            bric_preflight_fail($msg, $e['file'], $e['line']);
        }
    });
    // exception ที่หลุดก่อน bootstrap ตั้งตัวจัดการเอง (เช่น อ่าน config ไม่ได้)
    set_exception_handler(function ($ex) {
        bric_preflight_fail(get_class($ex) . ': ' . $ex->getMessage(), $ex->getFile(), $ex->getLine());
    });
}
