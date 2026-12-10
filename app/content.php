<?php
declare(strict_types=1);

/* ข้อมูลกลางของเนื้อหา: กลุ่มสาขา หมวดข่าว สถานะ และการดึงข้อมูลที่ใช้หลายหน้า */

/** กลุ่มสาขา => [ชื่อ, สีหลัก, สีอ่อน(บนพื้นเข้ม), สีพื้น, ไอคอน SVG path] */
const UNIT_GROUPS = [
    "ind"  => ["ประเภทวิชาอุตสาหกรรม", "#8a1c24", "#f3a1a6", "#fbecec", "M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4z"],
    "biz"  => ["ประเภทวิชาบริหารธุรกิจ", "#9a6a00", "#f7c948", "#fdf5dc", "M3 21h18M5 21V8l7-5 7 5v13M9 21v-6h6v6"],
    "home" => ["ประเภทวิชาคหกรรม", "#b4441f", "#f59d7c", "#fcebe3", "M6 14h12l-1 7H7zM8 14a4 4 0 1 1 8 0M12 3v3"],
    "gen"  => ["หมวดวิชาสามัญสัมพันธ์", "#5c4a8a", "#b3a3e0", "#efebf8", "M4 5h7a3 3 0 0 1 3 3v12a2 2 0 0 0-2-2H4zM20 5h-5a3 3 0 0 0-3 3v12a2 2 0 0 1 2-2h6z"],
    "org"  => ["หน่วยงานสนับสนุน", "#6b2a2f", "#e0a8ac", "#f6ecec", "M12 3v5M5 13V9h14v4M3 13h4v5H3zM10 13h4v5h-4zM17 13h4v5h-4z"],
];

const UNIT_KINDS = ['department' => 'แผนกวิชา', 'division' => 'ฝ่าย', 'work' => 'งาน'];

const NEWS_CATEGORIES = [
    'hot'         => 'ฮอตอัพเดต',
    'pr'          => 'ประชาสัมพันธ์',
    'announce'    => 'ประกาศวิทยาลัย',
    'activity'    => 'กิจกรรม',
    'award'       => 'ผลงานนักเรียน นักศึกษา',
    'procurement' => 'จัดซื้อจัดจ้าง',
    'jobs'        => 'รับสมัครงาน',
];

const POPUP_PLACEMENTS = [
    'home' => 'หน้าแรกเท่านั้น',
    'site' => 'ทุกหน้าของเว็บไซต์หลัก',
    'all'  => 'หน้าแรก + เว็บไซต์ย่อยทุกหน่วยงาน',
];

/** เงื่อนไขข่าวที่เผยแพร่แล้ว (ใช้กับ alias n) */
const NEWS_PUBLIC = "n.status = 'published' AND n.published_at <= NOW()";

/** หมวดข่าวที่แสดงบนเว็บไซต์ — ผู้ดูแลปิดกลุ่มฮอตอัพเดตได้ (ตัวข่าวยังอยู่ในรายการข่าวทั้งหมด) */
function public_categories(): array
{
    $list = NEWS_CATEGORIES;
    if (Settings::get('hot_enabled', '1') === '0') {
        unset($list['hot']);
    }
    return $list;
}

function unit_group(?string $key): array
{
    $k = isset(UNIT_GROUPS[$key]) ? $key : 'org';
    [$label, $color, $light, $tint, $icon] = UNIT_GROUPS[$k];
    $icon3d = 'g-' . $k;
    return compact('label', 'color', 'light', 'tint', 'icon', 'icon3d');
}

/**
 * ภาพสัญลักษณ์การ์ตูน 3 มิติ (Microsoft Fluent Emoji 3D, MIT — assets/icons3d/)
 * ใช้ภาพตกแต่ง จึงให้ alt ว่างเป็นค่าเริ่มต้น (ข้อความข้างไอคอนบอกความหมายอยู่แล้ว)
 */
function icon3d(string $name, int $size = 40, string $alt = ''): string
{
    $name = preg_replace('~[^a-z0-9\-]~', '', $name) ?: 'link';
    if (!is_file(BASE_PATH . '/assets/icons3d/' . $name . '.png')) {
        $name = 'link';
    }
    return '<img class="i3d" src="' . e(url('assets/icons3d/' . $name . '.png')) . '" width="' . $size . '" height="' . $size . '" alt="' . e($alt) . '" loading="lazy" decoding="async">';
}

/** ชื่อเต็มของหน่วยงาน เช่น "แผนกวิชาการบัญชี" */
function unit_title(array $u): string
{
    return ($u['kind'] ?? '') === 'department' ? 'แผนกวิชา' . $u['name'] : $u['name'];
}

function unit_url(array $u): string
{
    return url('unit.php', ['u' => $u['slug']]);
}

function news_url(array $n): string
{
    return url('news_view.php', ['id' => $n['id']]);
}

function page_url(string $slug): string
{
    return url('page.php', ['p' => $slug]);
}

/** ป้ายสถานะข่าว [ข้อความ, พื้น, ตัวอักษร] */
function news_state(array $n): array
{
    return match (true) {
        $n['status'] === 'draft'   => ['ฉบับร่าง', '#e9eef6', '#4a5a74'],
        $n['status'] === 'pending' => ['รออนุมัติ', '#e8f0fb', '#1f5aa6'],
        $n['published_at'] !== null && strtotime($n['published_at']) > time() => ['ตั้งเวลาไว้', '#fcefd9', '#9a5800'],
        default => ['เผยแพร่แล้ว', '#e2f3e8', '#1d7a3e'],
    };
}

/** ป้ายสถานะป๊อปอัพ */
function popup_state(array $p): array
{
    $now = time();
    return match (true) {
        (bool) $p['is_draft']               => ['ฉบับร่าง', '#e9eef6', '#4a5a74'],
        !$p['is_enabled']                   => ['ปิดใช้งาน', '#e9eef6', '#4a5a74'],
        strtotime($p['end_at']) < $now      => ['หมดเวลาแสดง', '#fbe5e3', '#b42318'],
        strtotime($p['start_at']) > $now    => ['ตั้งเวลาไว้', '#fcefd9', '#9a5800'],
        default                             => ['กำลังแสดง', '#e2f3e8', '#1d7a3e'],
    };
}

/** ช่วงเวลาแบบย่อ เช่น 1 – 7 ธ.ค. 2569 */
function date_range(string $a, string $b): string
{
    $ta = strtotime($a);
    $tb = strtotime($b);
    if (date('Y-m', $ta) === date('Y-m', $tb)) {
        return date('j', $ta) . ' – ' . thai_date($b);
    }
    return date('Y', $ta) === date('Y', $tb)
        ? date('j', $ta) . ' ' . TH_MONTHS_SHORT[(int) date('n', $ta) - 1] . ' – ' . thai_date($b)
        : thai_date($a) . ' – ' . thai_date($b);
}

/**
 * ป๊อปอัพที่ต้องแสดงในหน้าปัจจุบัน
 * @param string $where home = หน้าแรก · site = หน้าอื่นของเว็บหลัก · unit = เว็บไซต์ย่อยหน่วยงาน
 */
function active_popup(string $where): ?array
{
    $allowed = match ($where) {
        'home'  => ['home', 'site', 'all'],
        'site'  => ['site'],
        'unit'  => ['all'],
        default => [],
    };
    if (!$allowed) {
        return null;
    }
    $in = implode(',', array_fill(0, count($allowed), '?'));
    try {
        return Database::one("SELECT * FROM popups WHERE is_enabled = 1 AND is_draft = 0
            AND start_at <= NOW() AND end_at >= NOW() AND placement IN ($in)
            ORDER BY start_at DESC, id DESC LIMIT 1", $allowed);
    } catch (Throwable) {
        return null;
    }
}

/** ข่าวที่เผยแพร่ (กรองหมวด/หน่วยงานได้) */
function latest_news(int $limit, ?string $category = null, ?int $unitId = null, bool $withCover = false): array
{
    $where  = [NEWS_PUBLIC];
    $params = [];
    if ($category !== null) {
        $where[]  = 'n.category = ?';
        $params[] = $category;
    }
    if ($unitId !== null) {
        $where[]  = 'n.unit_id = ?';
        $params[] = $unitId;
    }
    if ($withCover) {
        $where[] = "n.cover IS NOT NULL AND n.cover <> ''";
    }
    return Database::all('SELECT n.*, u.name AS unit_name, u.kind AS unit_kind, u.group_key
        FROM news n LEFT JOIN units u ON u.id = n.unit_id
        WHERE ' . implode(' AND ', $where) . ' ORDER BY n.pinned DESC, n.published_at DESC, n.id DESC LIMIT ' . max(1, $limit), $params);
}

/** ป้ายหมวดของข่าว: ใช้ชื่อแผนก (ถ้ามี) และสีกลุ่ม */
function news_tag(array $n): array
{
    if (!empty($n['unit_name']) && ($n['unit_kind'] ?? '') === 'department') {
        $g = unit_group($n['group_key'] ?? 'org');
        return [$n['unit_name'], $g['color'], $g['tint']];
    }
    return match ($n['category']) {
        'hot'         => [NEWS_CATEGORIES['hot'], '#c8102e', '#fdecee'],
        'award'       => [NEWS_CATEGORIES['award'], '#8a6100', '#fdf3d6'],
        'activity'    => [NEWS_CATEGORIES['activity'], '#2f6b3a', '#e7f3e9'],
        'procurement' => [NEWS_CATEGORIES['procurement'], '#4b4f7a', '#eceef8'],
        'jobs'        => [NEWS_CATEGORIES['jobs'], '#0f6a78', '#e2f3f5'],
        'announce'    => [NEWS_CATEGORIES['announce'], '#a0461d', '#fcece3'],
        default       => [NEWS_CATEGORIES[$n['category']] ?? 'ข่าว', '#8a1c24', '#f8eaea'],
    };
}

/** แผนกวิชาแยกตามกลุ่ม */
function departments_by_group(): array
{
    $out = [];
    foreach (Database::all("SELECT * FROM units WHERE kind = 'department' AND is_active = 1 ORDER BY sort, name") as $u) {
        $out[$u['group_key']][] = $u;
    }
    return array_intersect_key(array_replace(array_fill_keys(array_keys(UNIT_GROUPS), []), $out), $out);
}

/** ฝ่าย พร้อมงานในสังกัด (สำหรับเมนูหน่วยงาน) */
function divisions_with_works(): array
{
    $rows = Database::all("SELECT * FROM units WHERE kind IN ('division','work') AND is_active = 1 ORDER BY sort, name");
    $divs = [];
    foreach ($rows as $r) {
        if ($r['kind'] === 'division') {
            $divs[$r['id']] = $r + ['works' => []];
        }
    }
    foreach ($rows as $r) {
        if ($r['kind'] === 'work' && isset($divs[$r['parent_id']])) {
            $divs[$r['parent_id']]['works'][] = $r;
        }
    }
    return array_values($divs);
}

/** นับผู้เข้าชม (ครั้งละหนึ่งต่อ session) */
function visit_counter(): int
{
    try {
        if (empty($_SESSION['_counted'])) {
            Database::run("INSERT INTO settings (`key`, `value`) VALUES ('visit_count', '1')
                           ON DUPLICATE KEY UPDATE `value` = CAST(`value` AS UNSIGNED) + 1");
            $_SESSION['_counted'] = 1;
        }
        return (int) Database::value("SELECT `value` FROM settings WHERE `key` = 'visit_count'");
    } catch (Throwable) {
        return 0;
    }
}

/** ใส่ข่าวตัวอย่าง (เลือกได้ตอนติดตั้ง) — ใส่เฉพาะเมื่อยังไม่มีข่าว */
function seed_sample_news(PDO $db, int $authorId): int
{
    if ((int) $db->query('SELECT COUNT(*) FROM news')->fetchColumn() > 0) {
        return 0;
    }
    $unit = fn(string $slug) => ($id = $db->query('SELECT id FROM units WHERE slug = ' . $db->quote($slug))->fetchColumn()) ? (int) $id : null;
    $items = [
        ['ประกาศรับสมัครนักเรียน นักศึกษา ปีการศึกษา 2570', 'pr', null, 1, 1],
        ['นักศึกษาฝึกประสบการณ์วิชาชีพในสถานประกอบการ', 'activity', 'mechatronics', 0, 3],
        ['ศูนย์ซ่อมสร้างเพื่อชุมชน (Fix it Center) ออกให้บริการ', 'activity', 'auto-mechanics', 0, 7],
        ['ผลงานการแข่งขันทักษะวิชาชีพระดับภาค', 'award', 'electronics', 0, 9],
        ['หลักสูตรวิชาชีพระยะสั้นสำหรับชุมชน', 'activity', 'beauty', 0, 15],
        ['การส่งรายงานประจำเดือนในระบบ GFMIS', 'announce', null, 0, 4],
        ['ประกาศผู้ชนะการเสนอราคา', 'procurement', null, 0, 2],
        ['แผนการจัดซื้อจัดจ้าง ปีงบประมาณ 2570', 'procurement', null, 0, 8],
        ['รับสมัครครูอัตราจ้าง', 'jobs', null, 0, 6],
        ['ประกาศรายชื่อผู้มีสิทธิ์สอบคัดเลือก', 'jobs', null, 0, 12],
    ];
    $st = $db->prepare("INSERT INTO news (title, excerpt, body, category, unit_id, status, published_at, pinned, author_id)
                        VALUES (?,?,?,?,?,'published', NOW() - INTERVAL ? DAY, ?, ?)");
    foreach ($items as [$title, $cat, $slug, $pin, $ago]) {
        $body = "[ตัวอย่าง] {$title}\n\nเนื้อหาข่าวตัวอย่าง แก้ไขหรือลบได้จากระบบจัดการ › ข่าวและประกาศ";
        $st->execute(['[ตัวอย่าง] ' . $title, 'เนื้อหาข่าวตัวอย่าง แก้ไขหรือลบได้จากระบบจัดการ', $body, $cat, $slug ? $unit($slug) : null, $ago, $pin, $authorId]);
    }
    return count($items);
}

/**
 * ไฟล์ PDF ที่แนบในเนื้อข่าว (ลิงก์ไปยังไฟล์ใน uploads/ ของเว็บนี้ และมีไฟล์อยู่จริง)
 * @return list<array{path:string, label:string}>
 */
function news_pdfs(array $n): array
{
    static $cache = [];
    $key = (int) ($n['id'] ?? 0) . ':' . md5((string) ($n['body'] ?? ''));
    if (isset($cache[$key])) {
        return $cache[$key];
    }
    $out = [];
    if (preg_match_all('~\[([^\]\n]{1,300})\]\((uploads/[A-Za-z0-9/_.\-]+\.pdf)\)~iu', (string) ($n['body'] ?? ''), $m, PREG_SET_ORDER)) {
        foreach ($m as [, $label, $path]) {
            if (!str_contains($path, '..') && !isset($out[$path]) && is_file(BASE_PATH . '/' . $path)) {
                $out[$path] = ['path' => $path, 'label' => $label];
            }
        }
    }
    return $cache[$key] = array_values($out);
}

/**
 * แอตทริบิวต์ภาพหน้าปกข่าวสำหรับกล่องรูปย่อ
 *   มีภาพหน้าปก → ใช้ภาพนั้น · ไม่มีแต่แนบ PDF → แสดงหน้าแรกของ PDF (site.js วาดด้วย PDF.js)
 *   ไม่มีทั้งสองอย่าง → ภาพสัญลักษณ์เอกสาร
 */
function news_cover_attr(array $n, string $tint = ''): string
{
    $bg = $tint !== '' ? 'background-color:' . e($tint) . ';' : '';
    if (!empty($n['cover'])) {
        return ' data-sk style="' . $bg . 'background-image:url(' . e(upload_url($n['cover'])) . ')"';
    }
    $pdf = news_pdfs($n)[0]['path'] ?? null;
    if ($pdf) {
        return ' data-doc data-sk data-pdf="' . e(url($pdf)) . '"' . ($bg !== '' ? ' style="' . $bg . '"' : '');
    }
    $drive = news_drive_file($n);   // ไฟล์บน Google Drive / Docs → ใช้ภาพย่อหน้าแรกของเอกสารจริง (site.js โหลดเมื่อเลื่อนมาใกล้)
    return ' data-doc' . ($drive ? ' data-sk data-gdoc="' . e($drive) . '"' : '') . ($bg !== '' ? ' style="' . $bg . '"' : '');
}

/** รหัสไฟล์ Google Drive/Docs ไฟล์แรกที่ลิงก์ไว้ในเนื้อหาข่าว (ไม่นับโฟลเดอร์) */
function news_drive_file(array $n): ?string
{
    return preg_match('~https://(?:drive|docs)\.google\.com/(?:file|document|spreadsheets|presentation)/d/([A-Za-z0-9_-]{20,})~', (string) ($n['body'] ?? ''), $m)
        || preg_match('~https://drive\.google\.com/(?:open|uc)\?(?:[^)\s]*&)?id=([A-Za-z0-9_-]{20,})~', (string) ($n['body'] ?? ''), $m)
        ? $m[1] : null;
}

/** ภาพสไลด์ที่แสดงอยู่ตอนนี้ (เปิดใช้ และอยู่ในช่วงเวลาที่กำหนด ถ้ามี) */
function active_slides(): array
{
    try {
        return Database::all('SELECT * FROM slides WHERE is_enabled = 1
                                AND (start_at IS NULL OR start_at <= NOW()) AND (end_at IS NULL OR end_at >= NOW())
                              ORDER BY sort, id LIMIT 12');
    } catch (Throwable) {
        return [];   // ยังไม่ได้รัน migration
    }
}

function slide_state(array $s): array
{
    $now = time();
    return match (true) {
        !$s['is_enabled'] => ['ปิดใช้งาน', '#e9eef6', '#4a5a74'],
        $s['end_at'] !== null && strtotime($s['end_at']) < $now => ['หมดเวลาแสดง', '#fbe5e3', '#b42318'],
        $s['start_at'] !== null && strtotime($s['start_at']) > $now => ['ตั้งเวลาไว้', '#fcefd9', '#9a5800'],
        default => ['กำลังแสดง', '#e2f3e8', '#1d7a3e'],
    };
}

/* ============================== โครงสร้างของวิทยาลัยการอาชีพบุรีรัมย์ ============================== */

/** กลุ่มลิงก์ => [ชื่อ, คำอธิบายในระบบจัดการ] */
const LINK_GROUPS = [
    'service' => ['บริการออนไลน์', 'ไทล์ไอคอนบนหน้าแรก (เลือกไอคอนได้)'],
    'partner' => ['แบนเนอร์หน่วยงานที่เกี่ยวข้อง', 'แถบโลโก้/แบนเนอร์เลื่อนบนหน้าแรก (ควรมีรูป)'],
    'network' => ['อาชีวศึกษาจังหวัดบุรีรัมย์', 'สถานศึกษาในเครือข่าย แสดงในส่วนท้ายเว็บไซต์'],
    'footer'  => ['ลิงก์ส่วนท้าย', 'แถบ "หน่วยงานที่เกี่ยวข้อง" บนสุดของส่วนท้าย'],
];

/** ไอคอนของไทล์บริการ (SVG path, viewBox 24) */
const LINK_ICONS = [
    'apply'   => ['สมัครเรียน', 'M12 3 2 8l10 5 10-5zM6 10.5V16c0 1.7 2.7 3 6 3s6-1.3 6-3v-5.5M22 8v6'],
    'grade'   => ['ผลการเรียน', 'M4 4h16v16H4zM8 9h8M8 13h8M8 17h5'],
    'student' => ['นักเรียน', 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21c1-4 4-6 8-6s7 2 8 6'],
    'loan'    => ['กองทุน', 'M3 7h18v10H3zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM6 7v10M18 7v10'],
    'book'    => ['หนังสือ', 'M4 5h7a3 3 0 0 1 3 3v12a2 2 0 0 0-2-2H4zM20 5h-5a3 3 0 0 0-3 3v12a2 2 0 0 1 2-2h6z'],
    'doc'     => ['เอกสาร', 'M6 3h9l4 4v14H6zM14 3v5h5M9 13h6M9 17h6'],
    'shield'  => ['โปร่งใส', 'M9 12l2 2 4-4M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7z'],
    'chat'    => ['ร้องเรียน', 'M4 4h16v12H8l-4 4zM8 9h8M8 12h5'],
    'calendar'=> ['ปฏิทิน', 'M4 6h16v15H4zM4 10h16M8 3v5M16 3v5'],
    'tool'    => ['ช่าง', 'M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4z'],
    'link'    => ['ลิงก์', 'M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1'],
    'phone'   => ['โทรศัพท์', 'M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2'],
];

/** ประเภทข้อความจากแบบฟอร์ม => [ชื่อ, คำอธิบาย] */
const MESSAGE_KINDS = [
    'contact'    => ['ติดต่อ / สอบถาม', 'สอบถามข้อมูลทั่วไป เสนอแนะ หรือติดต่อหน่วยงานในวิทยาลัย'],
    'complaint'  => ['เรื่องร้องเรียน', 'ร้องเรียนการให้บริการ หรือการปฏิบัติงานของบุคลากร'],
    'corruption' => ['แจ้งเบาะแสการทุจริต', 'แจ้งเบาะแสการทุจริตและประพฤติมิชอบ — ปกปิดชื่อผู้แจ้งได้'],
];

const MESSAGE_STATES = [
    'new'      => ['ใหม่', '#fdecee', '#c8102e'],
    'progress' => ['กำลังดำเนินการ', '#fdf3d6', '#8a6100'],
    'done'     => ['ดำเนินการแล้ว', '#e2f3e8', '#1d7a3e'],
    'closed'   => ['ปิดเรื่อง', '#eceef3', '#4a5a74'],
];

/** ลิงก์ที่เก็บในฐานข้อมูล: http(s)/mailto/tel ใช้ตามเดิม · # = ไม่ลิงก์ · ว่าง = หน้าแรก · อื่น ๆ = หน้าในเว็บนี้ */
function link_href(string $u): string
{
    $u = trim($u);
    if ($u === '' || $u === '/') {
        return url();
    }
    if ($u === '#' || preg_match('~^(https?:|mailto:|tel:|#)~i', $u)) {
        return $u;
    }
    return url(ltrim($u, '/'));
}

function is_external(string $u): bool
{
    return (bool) preg_match('~^https?://~i', $u) && !str_starts_with($u, base_url() ?: "\0");
}

/** แอตทริบิวต์ลิงก์ภายนอก (เปิดแท็บใหม่) */
function ext_attr(string $u, bool $force = false): string
{
    return $force || is_external($u) ? ' target="_blank" rel="noopener"' : '';
}

/** path ของรูป: uploads/... หรือ assets/... (ไฟล์ที่ติดมากับเว็บ) */
function asset_url(?string $path): ?string
{
    return $path ? url($path) : null;
}

/**
 * เมนูหลักแบบต้นไม้ — เมนูย่อยอัตโนมัติ: departments = แผนกวิชาทั้งหมด · doccats = หมวดเอกสารเผยแพร่
 * @return list<array{id:int,label:string,href:string,new_tab:bool,children:list<array>,key:string}>
 */
function menu_tree(): array
{
    static $tree = null;
    if ($tree !== null) {
        return $tree;
    }
    try {
        $rows = Database::all('SELECT * FROM menus WHERE is_active = 1 ORDER BY sort, id');
    } catch (Throwable) {
        return $tree = [];
    }
    $node = fn(array $r) => ['id' => (int) $r['id'], 'label' => $r['label'], 'url' => $r['url'], 'href' => link_href($r['url']),
        'new_tab' => (bool) $r['new_tab'] || is_external($r['url']), 'children' => [], 'auto' => $r['auto_source']];
    $by = [];
    foreach ($rows as $r) {
        $by[(int) ($r['parent_id'] ?? 0)][] = $r;
    }
    $tree = [];
    foreach ($by[0] ?? [] as $r) {
        $n = $node($r);
        foreach ($by[$n['id']] ?? [] as $c) {
            $n['children'][] = $node($c);
        }
        if ($n['auto'] === 'departments') {
            foreach (departments_by_group() as $depts) {
                foreach ($depts as $d) {
                    $n['children'][] = ['id' => 0, 'label' => 'แผนกวิชา' . $d['name'], 'url' => 'unit.php?u=' . $d['slug'], 'href' => unit_url($d), 'new_tab' => false, 'children' => [], 'auto' => '', 'group' => $d['group_key']];
                }
            }
        } elseif ($n['auto'] === 'doccats') {
            foreach (doc_categories() as $c) {
                $n['children'][] = ['id' => 0, 'label' => $c['name'], 'url' => 'documents.php?c=' . $c['slug'], 'href' => url('documents.php', ['c' => $c['slug']]), 'new_tab' => false, 'children' => [], 'auto' => ''];
            }
        }
        $tree[] = $n;
    }
    return $tree;
}

/** หาเมนูหลักที่ตรงกับหน้าปัจจุบัน (ใช้ไฮไลต์เมนู และทำแถบเมนูข้างในหน้าเนื้อหา) */
function menu_find(string $url): ?array
{
    $url = ltrim($url, '/');
    foreach (menu_tree() as $top) {
        if ($top['url'] !== '' && $top['url'] === $url) {
            return ['top' => $top, 'item' => $top];
        }
        foreach ($top['children'] as $c) {
            if ($c['url'] === $url) {
                return ['top' => $top, 'item' => $c];
            }
        }
    }
    return null;
}

function links_by_group(string $group, int $limit = 100): array
{
    try {
        return Database::all('SELECT * FROM links WHERE group_key = ? AND is_active = 1 ORDER BY sort, id LIMIT ' . max(1, $limit), [$group]);
    } catch (Throwable) {
        return [];
    }
}

function link_icon(string $key, int $size = 26): string
{
    if (isset(LINK_ICONS[$key]) && is_file(BASE_PATH . '/assets/icons3d/' . $key . '.png')) {
        return icon3d($key, (int) round($size * 1.6));
    }
    $p = LINK_ICONS[$key][1] ?? LINK_ICONS['link'][1];
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . e($p) . '"/></svg>';
}

function doc_categories(bool $withCount = false): array
{
    static $cache = [];
    if (isset($cache[(int) $withCount])) {
        return $cache[(int) $withCount];
    }
    try {
        return $cache[(int) $withCount] = Database::all($withCount
            ? 'SELECT c.*, (SELECT COUNT(*) FROM documents d WHERE d.category_id = c.id AND d.is_active = 1) AS docs FROM doc_categories c WHERE c.is_active = 1 ORDER BY c.sort, c.id'
            : 'SELECT * FROM doc_categories WHERE is_active = 1 ORDER BY sort, id');
    } catch (Throwable) {
        return [];
    }
}

/** ลิงก์เปิดเอกสาร: ไฟล์ในเว็บนับยอดดาวน์โหลดผ่าน document.php · ลิงก์ภายนอกเปิดตรง */
function document_href(array $d): string
{
    return !empty($d['file']) ? url('document.php', ['id' => $d['id']]) : link_href((string) $d['url']);
}

/** ชนิดของเอกสารจากชื่อไฟล์/ลิงก์: [ป้าย, สี] */
function document_kind(array $d): array
{
    $u = strtolower((string) ($d['file'] ?: $d['url']));
    return match (true) {
        str_ends_with($u, '.pdf')                                => ['PDF', '#c8102e'],
        (bool) preg_match('~\.(docx?|odt)$~', $u)                => ['DOC', '#2b5797'],
        (bool) preg_match('~\.(xlsx?|ods|csv)$~', $u)            => ['XLS', '#1d7a3e'],
        (bool) preg_match('~\.(pptx?|odp)$~', $u)                => ['PPT', '#c0501f'],
        str_contains($u, 'drive.google.com/drive/folders')       => ['โฟลเดอร์', '#8a6100'],
        str_contains($u, 'drive.google.com')                     => ['Drive', '#1a73e8'],
        str_contains($u, 'heyzine') || str_contains($u, 'pubhtml5') => ['e-Book', '#6a3fa0'],
        default                                                  => ['ลิงก์', '#4a5a74'],
    };
}

/**
 * สัญลักษณ์ประเภทเอกสาร: กล่องสีตามชนิด + ไอคอนเส้น (SVG) · ชื่อชนิดอยู่ใน title และข้อความสำหรับโปรแกรมอ่านหน้าจอ
 */
function document_icon(array $d): string
{
    [$label, $color] = document_kind($d);
    $file = '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/>';
    $glyph = match ($label) {
        'PDF'      => $file . '<path d="M9 13h6M9 17h4"/>',
        'DOC'      => $file . '<path d="M8.5 12.5l1.2 4.5 1.3-3.5 1.3 3.5 1.2-4.5"/>',
        'XLS'      => $file . '<path d="M8 12h8v6H8zM8 15h8M12 12v6"/>',
        'PPT'      => '<rect x="3" y="4" width="18" height="12" rx="1.5"/><path d="M12 16v4M8 20h8M8 12l3-3 2 2 3-3"/>',
        'โฟลเดอร์' => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
        'Drive'    => '<path d="M7 18a4.5 4.5 0 0 1-.6-8.96A6 6 0 0 1 18 9.5a4.25 4.25 0 0 1-.5 8.5z"/>',
        'e-Book'   => '<path d="M12 6.5C10.5 5 8 4.5 3.5 4.5v13c4.5 0 7 .5 8.5 2 1.5-1.5 4-2 8.5-2v-13c-4.5 0-7 .5-8.5 2zM12 6.5v13"/>',
        default    => '<path d="M10 14a4 4 0 0 0 5.66 0l3-3a4 4 0 0 0-5.66-5.66l-1 1"/><path d="M14 10a4 4 0 0 0-5.66 0l-3 3a4 4 0 0 0 5.66 5.66l1-1"/>',
    };
    return '<span class="doc-k" style="--k:' . e($color) . '" title="' . e($label) . '">'
        . '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $glyph . '</svg>'
        . '<span class="sr">' . e($label) . '</span></span>';
}

function latest_documents(int $limit = 6): array
{
    try {
        return Database::all('SELECT d.*, c.name AS cat_name, c.slug AS cat_slug FROM documents d JOIN doc_categories c ON c.id = d.category_id
            WHERE d.is_active = 1 AND c.is_active = 1 ORDER BY d.created_at DESC, d.year DESC, d.sort, d.id DESC LIMIT ' . max(1, $limit));
    } catch (Throwable) {
        return [];
    }
}

function staff_groups(): array
{
    try {
        return Database::all('SELECT g.*, (SELECT COUNT(*) FROM staff s WHERE s.group_id = g.id AND s.is_active = 1) AS people FROM staff_groups g ORDER BY g.sort, g.id');
    } catch (Throwable) {
        return [];
    }
}

function staff_photo_attr(array $s): string
{
    return !empty($s['photo']) ? ' data-sk style="background-image:url(' . e(asset_url($s['photo'])) . ')"' : ' data-nophoto';
}

/** ผู้บริหารสำหรับหน้าแรก (คนแรกในกลุ่ม executive) */
function executives(int $limit = 5): array
{
    try {
        return Database::all("SELECT s.* FROM staff s JOIN staff_groups g ON g.id = s.group_id WHERE g.slug = 'executive' AND s.is_active = 1 ORDER BY s.sort, s.id LIMIT " . max(1, $limit));
    } catch (Throwable) {
        return [];
    }
}

function message_state(string $status): array
{
    return MESSAGE_STATES[$status] ?? MESSAGE_STATES['new'];
}

/**
 * แถบหัวหน้าภายใน (พื้นแดงเลือดหมู) + เส้นทางนำทาง
 * @param array<int,array{0:string,1:?string}> $crumbs [ชื่อ, ลิงก์|null] ไม่ต้องใส่ "หน้าแรก"
 */
function page_hero(string $title, array $crumbs = [], string $sub = '', string $metaHtml = ''): void
{
    echo '<section class="pg-hero"><div class="wrap"><nav class="crumb" aria-label="เส้นทาง"><a href="' . e(url()) . '">หน้าแรก</a>';
    foreach ($crumbs as [$label, $href]) {
        echo '<span aria-hidden="true">›</span>';
        echo $href ? '<a href="' . e($href) . '">' . e($label) . '</a>' : '<span>' . e($label) . '</span>';
    }
    echo '</nav><h1>' . e($title) . '</h1>';
    if ($sub !== '') {
        echo '<p class="sub">' . e($sub) . '</p>';
    }
    if ($metaHtml !== '') {
        echo '<div class="meta">' . $metaHtml . '</div>';
    }
    echo '</div></section>';
}

/** กล่องเมนูข้างของหน้าภายใน: รายการพี่น้องในเมนูเว็บไซต์ */
function side_nav(string $currentUrl): void
{
    $hit = menu_find($currentUrl);
    if (!$hit || count($hit['top']['children']) < 2) {
        return;
    }
    echo '<nav class="side-nav" aria-label="' . e($hit['top']['label']) . '"><h2>' . e($hit['top']['label']) . '</h2>';
    foreach ($hit['top']['children'] as $k) {
        $on = $k['url'] === $currentUrl;
        echo '<a href="' . e($k['href']) . '"' . ext_attr($k['url'], $k['new_tab']) . ($on ? ' aria-current="page"' : '') . '>' . e($k['label']) . '</a>';
    }
    echo '</nav>';
}

/* ---------- ปุ่มเปลี่ยนภาษา (Google Translate) ---------- */
const LANG_FLAGS = [
    'th'    => ['ไทย', '<rect width="30" height="20" fill="#a51931"/><rect y="3.33" width="30" height="13.34" fill="#f4f5f8"/><rect y="6.67" width="30" height="6.66" fill="#2d2a4a"/>'],
    'en'    => ['English', '<rect width="30" height="20" fill="#012169"/><path d="M0 0l30 20M30 0L0 20" stroke="#fff" stroke-width="4"/><path d="M0 0l30 20M30 0L0 20" stroke="#c8102e" stroke-width="1.6"/><path d="M15 0v20M0 10h30" stroke="#fff" stroke-width="6"/><path d="M15 0v20M0 10h30" stroke="#c8102e" stroke-width="3.4"/>'],
    'zh-CN' => ['中文', '<rect width="30" height="20" fill="#de2910"/><path transform="translate(6 6) scale(3.4)" fill="#ffde00" d="M0-1L.588.809-.951-.309H.951L-.588.809z"/><g fill="#ffde00"><circle cx="11.5" cy="2.6" r=".9"/><circle cx="13.4" cy="4.8" r=".9"/><circle cx="13.4" cy="7.8" r=".9"/><circle cx="11.5" cy="10" r=".9"/></g>'],
    'ja'    => ['日本語', '<rect width="30" height="20" fill="#fff"/><circle cx="15" cy="10" r="6" fill="#bc002d"/>'],
    'ko'    => ['한국어', '<rect width="30" height="20" fill="#fff"/><path d="M10 10a5 5 0 0 1 10 0z" fill="#cd2e3a"/><path d="M10 10a5 5 0 0 0 10 0z" fill="#0047a0"/><g stroke="#000" stroke-width="1"><path d="M4 4.5l3-2.5M5 5.7l3-2.5M6 6.9l3-2.5M22 13.1l3 2.5M21 14.3l3 2.5M23 12l3 2.5M22 4.4l3 2.5M23 3.2l3 2.5M21 5.6l3 2.5M4 15.5l3 2.5M5 14.3l3 2.5M6 13.1l3 2.5"/></g>'],
    'lo'    => ['ລາວ', '<rect width="30" height="20" fill="#ce1126"/><rect y="5" width="30" height="10" fill="#002868"/><circle cx="15" cy="10" r="4" fill="#fff"/>'],
    'km'    => ['ខ្មែរ', '<rect width="30" height="20" fill="#032ea1"/><rect y="5" width="30" height="10" fill="#e00025"/><path d="M10 13.5h10v-1.2h-1v-2h-.8V9h-.8V7.6h-.6V6.2L15 5l-1.8 1.2v1.4h-.6V9h-.8v1.3H11v2h-1z" fill="#fff"/>'],
    'vi'    => ['Tiếng Việt', '<rect width="30" height="20" fill="#da251d"/><path transform="translate(15 10.4) scale(5.2)" fill="#ff0" d="M0-1L.588.809-.951-.309H.951L-.588.809z"/>'],
    'fr'    => ['Français', '<rect width="30" height="20" fill="#ef4135"/><rect width="20" height="20" fill="#fff"/><rect width="10" height="20" fill="#0055a4"/>'],
    'de'    => ['Deutsch', '<rect width="30" height="20" fill="#ffce00"/><rect width="30" height="13.33" fill="#dd0000"/><rect width="30" height="6.67" fill="#000"/>'],
];

/** ภาษาที่เปิดให้เลือก (ไทยเสมอ + รายการจากตั้งค่า) */
function lang_options(): array
{
    $codes = array_map('trim', explode(',', Settings::get('lang_list', 'en,zh-CN,ja,ko,km')));
    $out = ['th' => LANG_FLAGS['th']];
    foreach ($codes as $c) {
        if (isset(LANG_FLAGS[$c])) $out[$c] = LANG_FLAGS[$c];
    }
    return $out;
}

/** ภาษาที่ผู้ชมเลือกอยู่ (จากคุกกี้ googtrans ของ Google Translate) */
function lang_current(): string
{
    $c = (string) ($_COOKIE['googtrans'] ?? '');
    return preg_match('~^/th/([A-Za-z-]{2,5})$~', $c, $m) && isset(LANG_FLAGS[$m[1]]) ? $m[1] : 'th';
}

function lang_flag(string $code, int $w = 24): string
{
    $h = (int) round($w * 2 / 3);
    return '<svg class="flag" width="' . $w . '" height="' . $h . '" viewBox="0 0 30 20" aria-hidden="true">' . (LANG_FLAGS[$code][1] ?? '') . '</svg>';
}
