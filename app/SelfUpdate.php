<?php
declare(strict_types=1);

/**
 * อัปเดตระบบจาก git (ระบบจัดการ › ผู้ดูแลระบบ › อัปเดตระบบ)
 *
 * ทำงานด้วย git fetch + git reset --hard <upstream> (ไม่ใช้ pull จึงไม่ติด merge conflict)
 * ไฟล์ที่ห้ามถูกทับต้องอยู่ใน .gitignore (config/, storage/, uploads/) — reset --hard ไม่แตะไฟล์ที่ git ไม่ได้ track
 * argv ของ git เขียนตายตัวในโค้ดและรันแบบ array ผ่าน proc_open (ไม่ผ่าน shell) — ไม่รับคำสั่งหรือชื่อ branch จากผู้ใช้
 * ปิดฟีเจอร์ได้ด้วย config: 'app' => ['self_update' => false]
 */
final class SelfUpdate
{
    private string $root;

    public function __construct(?string $root = null)
    {
        $this->root = rtrim($root ?? BASE_PATH, '/\\');
    }

    /* ------------------------------ ตรวจความพร้อม ------------------------------ */

    /** เหตุผลที่ใช้ปุ่มอัปเดตไม่ได้ (null = ใช้ได้) */
    public function unavailable(): ?string
    {
        if (($GLOBALS['config']['app']['self_update'] ?? true) === false) {
            return 'ปิดการอัปเดตจากหน้าเว็บไว้ในไฟล์ config/config.php (self_update => false)';
        }
        if (!is_dir($this->root . '/.git')) {
            return 'ไม่ได้ติดตั้งด้วย git clone (ไม่พบโฟลเดอร์ .git)';
        }
        if (!function_exists('proc_open') || in_array('proc_open', array_map('trim', explode(',', (string) ini_get('disable_functions'))), true)) {
            return 'proc_open ถูกปิดใน php.ini (disable_functions) ของเว็บเซิร์ฟเวอร์';
        }
        $v = $this->git(['--version'], 15);
        if ($v['code'] !== 0) {
            return 'ไม่พบคำสั่ง git ในเซิร์ฟเวอร์ (หรือไม่อยู่ใน PATH ของเว็บเซิร์ฟเวอร์)';
        }
        if ($this->git(['rev-parse', '--verify', '-q', 'HEAD'], 15)['code'] !== 0) {
            return 'repository ยังไม่มี commit — ต้อง commit และ push โค้ดขึ้น remote ก่อน';
        }
        return null;
    }

    /**
     * ไฟล์ที่บัญชีเว็บเขียนไม่ได้ (Linux) — คืนคำแนะนำพร้อมคำสั่งแก้ หรือ null ถ้าไม่มีปัญหา
     */
    public function permissionProblem(): ?string
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            return is_writable($this->root . '/.git') ? null : 'บัญชีของเว็บเซิร์ฟเวอร์เขียนโฟลเดอร์ .git ไม่ได้';
        }
        $uid = function_exists('posix_geteuid') ? posix_geteuid() : null;
        $bad = [];
        $skip = ['storage', 'uploads', 'node_modules'];
        $it = new RecursiveIteratorIterator(
            new RecursiveCallbackFilterIterator(
                new RecursiveDirectoryIterator($this->root, FilesystemIterator::SKIP_DOTS),
                function (SplFileInfo $f) use ($skip): bool {
                    $rel = substr($f->getPathname(), strlen($this->root) + 1);
                    return !in_array(explode('/', $rel)[0], $skip, true);
                }
            ),
            RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($it as $f) {
            $owned = $uid === null ? is_writable($f->getPathname()) : @fileowner($f->getPathname()) === $uid;
            if (!$owned) {
                $bad[] = substr($f->getPathname(), strlen($this->root) + 1);
                if (count($bad) >= 5) {
                    break;
                }
            }
        }
        if (!$bad) {
            return null;
        }
        $user = $uid !== null && function_exists('posix_getpwuid') ? (posix_getpwuid($uid)['name'] ?? (string) $uid) : 'www-data';
        return 'บัญชีเว็บ (' . $user . ') เป็นเจ้าของไฟล์ไม่ครบ เช่น ' . implode(', ', $bad)
            . "\nแก้ครั้งเดียวด้วย: sudo chown -R {$user}:{$user} " . $this->root
            . "\nครั้งต่อไปถ้าจะใช้ git เอง ให้ใช้: sudo -u {$user} git -C " . $this->root . ' pull';
    }

    /* ------------------------------ สถานะ (ไม่ใช้เครือข่าย) ------------------------------ */

    /** @return array{commit:string, date:string, subject:string, branch:string, upstream:string, dirty:list<string>} */
    public function status(): array
    {
        $log = $this->git(['log', '-1', '--format=%h%x1f%ci%x1f%s'], 15);
        [$commit, $date, $subject] = array_pad(explode("\x1f", trim($log['out'])), 3, '');
        $dirty = [];
        foreach (preg_split('/\R/', trim($this->git(['status', '--porcelain', '--untracked-files=no'], 30)['out'])) ?: [] as $l) {
            if (trim($l) !== '') {
                $dirty[] = trim(substr($l, 3));
            }
        }
        return [
            'commit'   => $log['code'] === 0 ? $commit : '',
            'date'     => $date,
            'subject'  => $subject,
            'branch'   => trim($this->git(['rev-parse', '--abbrev-ref', 'HEAD'], 15)['out']),
            'upstream' => $this->upstream(),
            'dirty'    => $dirty,
        ];
    }

    private function upstream(): string
    {
        $u = $this->git(['rev-parse', '--abbrev-ref', '--symbolic-full-name', '@{u}'], 15);
        $name = trim($u['out']);
        return $u['code'] === 0 && preg_match('~^[\w.\-/]+$~', $name) ? $name : 'origin/main';
    }

    /* ------------------------------ ตรวจ / อัปเดต ------------------------------ */

    /**
     * ดึงข้อมูลจาก remote แล้วดูว่ามี commit ใหม่อะไรบ้าง
     * @return array{ok:bool, error?:string, commits?:list<array{hash:string,date:string,author:string,subject:string}>, output?:string}
     */
    public function check(): array
    {
        $f = $this->fetch();
        if (!$f['ok']) {
            return $f;
        }
        $up = $this->upstream();
        $r = $this->git(['log', '--format=%h%x1f%ci%x1f%an%x1f%s', 'HEAD..' . $up], 30);
        if ($r['code'] !== 0) {
            return ['ok' => false, 'error' => 'อ่านรายการ commit จาก ' . $up . ' ไม่ได้', 'output' => $r['out']];
        }
        $commits = [];
        foreach (preg_split('/\R/', trim($r['out'])) ?: [] as $l) {
            if ($l !== '') {
                [$h, $d, $a, $s] = array_pad(explode("\x1f", $l), 4, '');
                $commits[] = ['hash' => $h, 'date' => $d, 'author' => $a, 'subject' => $s];
            }
        }
        return ['ok' => true, 'commits' => $commits, 'output' => $f['output']];
    }

    /**
     * ดึงข้อมูลจาก remote (ลองซ้ำ 3 ครั้งเฉพาะกรณี DNS ล้ม)
     * @return array{ok:bool, error?:string, output:string}
     */
    public function fetch(): array
    {
        if ($p = $this->permissionProblem()) {
            return ['ok' => false, 'error' => $p, 'output' => ''];
        }
        for ($i = 0; $i < 3; $i++) {
            $r = $this->git(['fetch', '--prune', 'origin'], 120);
            if ($r['code'] === 0) {
                return ['ok' => true, 'output' => $r['out']];
            }
            if (!str_contains($r['out'], 'Could not resolve host')) {
                break;
            }
            sleep(2);
        }
        return ['ok' => false, 'error' => $this->explain($r), 'output' => $r['out']];
    }

    /**
     * ทับโค้ดด้วยรุ่นล่าสุดจาก upstream (ต้อง fetch ก่อน)
     * @return array{ok:bool, error?:string, from:string, to:string, output:string}
     */
    public function reset(): array
    {
        $from = trim($this->git(['rev-parse', '--short', 'HEAD'], 15)['out']);
        $r = $this->git(['reset', '--hard', $this->upstream()], 180);
        $to = trim($this->git(['rev-parse', '--short', 'HEAD'], 15)['out']);
        if (function_exists('opcache_reset')) {
            @opcache_reset();   // ไม่งั้นโค้ดเก่ายังค้างในหน่วยความจำ
        }
        return $r['code'] === 0
            ? ['ok' => true, 'from' => $from, 'to' => $to, 'output' => $r['out']]
            : ['ok' => false, 'error' => $this->explain($r), 'from' => $from, 'to' => $to, 'output' => $r['out']];
    }

    /** แปลข้อความ error ของ git เป็นคำแนะนำ */
    private function explain(array $r): string
    {
        $o = $r['out'];
        return match (true) {
            $r['timeout']                                        => 'git ทำงานนานเกินกำหนด — ตรวจการเชื่อมต่ออินเทอร์เน็ตของเซิร์ฟเวอร์',
            str_contains($o, 'Could not resolve host')           => 'เซิร์ฟเวอร์แปลงชื่อโดเมนของ remote ไม่ได้ (DNS) — ตรวจ /etc/resolv.conf หรือไฟร์วอลล์ขาออก',
            str_contains($o, 'could not read Username'),
            str_contains($o, 'Permission denied (publickey)'),
            str_contains($o, 'Authentication failed'),
            str_contains($o, 'Repository not found'),
            str_contains($o, 'does not appear to be a git repository') =>'ไม่มีสิทธิ์อ่าน repository — ถ้าเป็น repo ส่วนตัว ให้ตั้ง deploy key แบบอ่านอย่างเดียวให้บัญชีเว็บ',
            str_contains($o, 'dubious ownership')                => 'เจ้าของไฟล์ไม่ตรงกับบัญชีเว็บ — แก้ด้วย chown -R ให้บัญชีเว็บเป็นเจ้าของโฟลเดอร์โปรเจ็กต์',
            str_contains($o, 'Permission denied'),
            str_contains($o, 'unable to unlink'),
            str_contains($o, 'cannot open')                      => 'บัญชีเว็บเขียนไฟล์ในโปรเจ็กต์ไม่ได้ — แก้ด้วย chown -R ให้บัญชีเว็บเป็นเจ้าของโฟลเดอร์โปรเจ็กต์',
            str_contains($o, 'unknown revision'),
            str_contains($o, 'ambiguous argument')               => 'ไม่พบ branch ต้นทางบน remote — ตรวจว่า push branch main ขึ้น remote แล้ว',
            default                                              => 'git ทำงานไม่สำเร็จ (รหัส ' . $r['code'] . ')',
        };
    }

    /* ------------------------------ กันรันซ้อน ------------------------------ */

    /**
     * จองสิทธิ์รัน git แต่เพียงผู้เดียว (กันสองแท็บ/สองคนกดพร้อมกันจน git ชน .git/index.lock)
     * @return resource|null  null = มีการตรวจ/อัปเดตอื่นกำลังทำงานอยู่
     */
    public function lock()
    {
        $dir = $this->root . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $h = @fopen($dir . '/self-update.lock', 'c');
        if ($h === false) {
            return null;
        }
        if (!flock($h, LOCK_EX | LOCK_NB)) {
            fclose($h);
            return null;
        }
        return $h;   // ปล่อยเองเมื่อจบคำขอ หรือเรียก unlock()
    }

    /** @param resource|null $h */
    public function unlock($h): void
    {
        if (is_resource($h)) {
            flock($h, LOCK_UN);
            fclose($h);
        }
    }

    /* ------------------------------ ประวัติ ------------------------------ */

    public function log(array $entry): void
    {
        $dir = $this->root . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($dir . '/self-update.log', json_encode($entry + ['at' => date('Y-m-d H:i:s')], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
    }

    /** @return list<array> ล่าสุดก่อน */
    public function history(int $limit = 15): array
    {
        $f = $this->root . '/storage/logs/self-update.log';
        if (!is_file($f)) {
            return [];
        }
        $lines = array_slice(file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [], -$limit);
        return array_reverse(array_values(array_filter(array_map(fn($l) => json_decode($l, true), $lines))));
    }

    /* ------------------------------ รันคำสั่ง ------------------------------ */

    /** @return array{code:int, out:string, timeout:bool} */
    private function git(array $args, int $timeout): array
    {
        $home = getenv('HOME') ?: (getenv('USERPROFILE') ?: $this->root . '/storage/logs');
        return self::run(
            ['git', '-c', 'safe.directory=' . str_replace('\\', '/', $this->root), '-c', 'core.quotepath=off', ...$args],
            $timeout,
            $this->root,
            ['GIT_TERMINAL_PROMPT' => '0', 'HOME' => $home, 'LC_ALL' => 'C']
        );
    }

    /** รันคำสั่งแบบ array (ไม่ผ่าน shell) พร้อมจำกัดเวลา */
    private static function run(array $argv, int $timeout, string $cwd, array $env = []): array
    {
        // open_basedir อาจไม่ครอบคลุมโฟลเดอร์ temp ของระบบ → ใช้ storage/logs แทน
        $tmp = @tempnam(sys_get_temp_dir(), 'upd') ?: @tempnam($cwd . '/storage/logs', 'upd');
        if ($tmp === false) {
            return ['code' => -1, 'out' => 'สร้างไฟล์ชั่วคราวไม่ได้ (ตรวจ open_basedir / สิทธิ์เขียน storage/logs)', 'timeout' => false];
        }
        $proc = @proc_open($argv, [0 => ['pipe', 'r'], 1 => ['file', $tmp, 'w'], 2 => ['redirect', 1]], $pipes, $cwd, array_merge(getenv(), $env));
        if (!is_resource($proc)) {
            @unlink($tmp);
            return ['code' => -1, 'out' => 'start failed', 'timeout' => false];
        }
        fclose($pipes[0]);
        $deadline = microtime(true) + $timeout;
        $exit = -1;
        $timedOut = false;
        while (true) {
            $st = proc_get_status($proc);
            if (!$st['running']) {
                $exit = (int) $st['exitcode'];
                break;
            }
            if (microtime(true) > $deadline) {
                $timedOut = true;
                proc_terminate($proc);
                break;
            }
            usleep(50000);
        }
        proc_close($proc);
        $out = (string) @file_get_contents($tmp);
        @unlink($tmp);
        return ['code' => $timedOut ? -1 : $exit, 'out' => $out, 'timeout' => $timedOut];
    }
}
