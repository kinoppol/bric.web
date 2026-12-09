<?php
declare(strict_types=1);

/** ค่าตั้งค่าเว็บไซต์จากตาราง settings (โหลดครั้งเดียวต่อคำขอ) */
final class Settings
{
    private static ?array $cache = null;

    /** ค่าเริ่มต้น + คำอธิบายฟิลด์ในหน้าตั้งค่า */
    public const FIELDS = [
        'ข้อมูลวิทยาลัย' => [
            'site_name'       => ['ชื่อวิทยาลัย', 'วิทยาลัยการอาชีพบุรีรัมย์', 'text'],
            'site_name_en'    => ['ชื่อภาษาอังกฤษ', 'Buriram Industrial and Community Education College', 'text'],
            'site_short'      => ['ชื่อย่อ', 'วก.บุรีรัมย์', 'text'],
            'affiliation'     => ['สังกัด', 'สังกัดสำนักงานคณะกรรมการการอาชีวศึกษา กระทรวงศึกษาธิการ', 'text'],
            'motto'           => ['ปรัชญา / คำขวัญ', 'ฝีมือดี มีคุณธรรม ทำงานเป็น เน้นคุณภาพ', 'text'],
            'site_logo'       => ['ตราวิทยาลัย (ส่วนหัวเว็บไซต์)', '', 'image'],
        ],
        'สีของเว็บไซต์' => [
            'theme_primary'   => ['สีหลัก (แดงเลือดหมู)', '#8a1c24', 'color'],
            'theme_accent'    => ['สีรอง (เหลือง)', '#f5b800', 'color'],
        ],
        'ส่วนบนหน้าแรก' => [
            'hero_kicker'     => ['ข้อความเล็กเหนือชื่อ', 'ยินดีต้อนรับสู่', 'text'],
            'hero_lead'       => ['คำแนะนำวิทยาลัย', 'สถานศึกษาอาชีวศึกษาของจังหวัดบุรีรัมย์ จัดการศึกษาระดับ ปวช. ปวส. ระบบปกติและระบบทวิภาคี พร้อมหลักสูตรวิชาชีพระยะสั้นเพื่อชุมชน', 'textarea'],
            'apply_label'     => ['ข้อความปุ่มสมัครเรียน', 'สมัครเรียน ปีการศึกษา 2570', 'text'],
            'apply_url'       => ['ลิงก์สมัครเรียน', '', 'url'],
            'ticker_label'    => ['ป้ายแถบประกาศ', 'ประกาศ', 'text'],
        ],
        'ปุ่มเปลี่ยนภาษา (Google Translate)' => [
            'lang_switch'     => ['แสดงปุ่มธงชาติเปลี่ยนภาษา (แปลด้วย Google Translate)', '1', 'bool'],
            'lang_list'       => ['ภาษาที่ให้เลือก คั่นด้วย , (มี en, zh-CN, ja, ko, lo, km, vi, fr, de)', 'en,zh-CN,ja,ko,km', 'text'],
        ],
        'ฉากเปิดตัวหน้าแรก' => [
            'intro_enabled'   => ['แสดงฉากเปิดตัวเมื่อเข้าหน้าแรก', '1', 'bool'],
            'intro_always'    => ['แสดงทุกครั้งที่เปิดหน้าแรก (ปิด = แสดงเมื่อเข้าเว็บหรือกดรีเฟรช แต่ไม่แสดงซ้ำเมื่อกดกลับหน้าแรกจากหน้าอื่น)', '0', 'bool'],
            'intro_tagline'   => ['ข้อความใต้ชื่อในฉากเปิดตัว (ว่าง = ใช้ปรัชญา / คำขวัญ)', '', 'text'],
        ],
        'เปิด/ปิดส่วนต่าง ๆ บนหน้าแรก' => [
            'home_services'   => ['บริการออนไลน์ (ไทล์ไอคอน)', '1', 'bool'],
            'home_news'       => ['ข่าวสาร', '1', 'bool'],
            'home_about'      => ['แนะนำวิทยาลัย + สารจากผู้อำนวยการ', '1', 'bool'],
            'home_depts'      => ['แผนกวิชา', '1', 'bool'],
            'home_gallery'    => ['ภาพกิจกรรม', '1', 'bool'],
            'home_docs'       => ['เอกสารเผยแพร่ + จัดซื้อจัดจ้าง', '1', 'bool'],
            'home_partners'   => ['แบนเนอร์หน่วยงานที่เกี่ยวข้อง', '1', 'bool'],
        ],
        'แนะนำวิทยาลัยและสารจากผู้อำนวยการ' => [
            'about_title'     => ['หัวข้อแนะนำวิทยาลัย', 'ก้าวสู่ช่างฝีมือมืออาชีพ ที่วิทยาลัยการอาชีพบุรีรัมย์', 'text'],
            'about_text'      => ['ข้อความแนะนำวิทยาลัย', 'เดิมคือวิทยาลัยสารพัดช่างบุรีรัมย์ ก่อตั้งเมื่อ พ.ศ. 2527 มีพื้นที่ 2 แห่ง คือในเมืองและโคกวัด เปิดสอนทั้งช่างอุตสาหกรรม บริหารธุรกิจ และคหกรรม เน้นการลงมือปฏิบัติจริงร่วมกับสถานประกอบการ', 'textarea'],
            'about_image'     => ['ภาพแนะนำวิทยาลัย', '', 'image'],
            'director_name'   => ['ชื่อ–สกุลผู้อำนวยการ', '', 'text'],
            'director_title'  => ['ตำแหน่ง', 'ผู้อำนวยการวิทยาลัยการอาชีพบุรีรัมย์', 'text'],
            'director_quote'  => ['สารจากผู้อำนวยการ (2–3 บรรทัด)', '', 'textarea'],
            'director_photo'  => ['รูปผู้อำนวยการ (แนะนำ PNG พื้นโปร่งใส)', '', 'image'],
            'stat_programs'   => ['จำนวนสาขาวิชาที่เปิดสอน', '', 'text'],
            'stat_students'   => ['จำนวนนักเรียน นักศึกษา', '', 'text'],
            'stat_staff'      => ['จำนวนครูและบุคลากร', '', 'text'],
            'stat_partners'   => ['จำนวนสถานประกอบการคู่ความร่วมมือ', '', 'text'],
        ],
        'ติดต่อ' => [
            'address'         => ['ที่อยู่', '', 'textarea'],
            'phone'           => ['โทรศัพท์', '', 'text'],
            'fax'             => ['โทรสาร', '', 'text'],
            'email'           => ['อีเมล', '', 'text'],
            'office_hours'    => ['เวลาทำการ', 'จันทร์–ศุกร์ 08.30–16.30 น.', 'text'],
            'map_embed_url'   => ['ลิงก์ฝังแผนที่ Google Maps (src ของ iframe)', '', 'url'],
            'facebook_url'    => ['Facebook', '', 'url'],
            'line_url'        => ['LINE Official', '', 'url'],
            'youtube_url'     => ['YouTube', '', 'url'],
            'tiktok_url'      => ['TikTok', '', 'url'],
        ],
        'แบบฟอร์มติดต่อ / ร้องเรียน' => [
            'contact_notify'  => ['อีเมลแจ้งเตือนเมื่อมีข้อความใหม่ (คั่นด้วย ,)', '', 'text'],
            'contact_intro'   => ['ข้อความแนะนำในหน้าติดต่อ', 'ส่งข้อความถึงวิทยาลัย แจ้งเรื่องร้องเรียน หรือแจ้งเบาะแสการทุจริต — ทุกเรื่องจะได้รับเลขติดตามเพื่อตรวจสอบความคืบหน้า', 'textarea'],
        ],
    ];

    public static function all(): array
    {
        if (self::$cache === null) {
            $defaults = [];
            foreach (self::FIELDS as $fields) {
                foreach ($fields as $k => [, $def]) {
                    $defaults[$k] = $def;
                }
            }
            try {
                $rows = Database::all('SELECT `key`, `value` FROM settings');
                self::$cache = array_merge($defaults, array_column($rows, 'value', 'key'));
            } catch (Throwable) {
                self::$cache = $defaults;
            }
        }
        return self::$cache;
    }

    public static function get(string $key, string $default = ''): string
    {
        $v = self::all()[$key] ?? '';
        return ($v === '' || $v === null) ? $default : (string) $v;
    }

    public static function set(string $key, string $value): void
    {
        Database::run('INSERT INTO settings (`key`, `value`, updated_at) VALUES (?, ?, NOW())
                       ON DUPLICATE KEY UPDATE `value` = VALUES(`value`), updated_at = NOW()', [$key, $value]);
        self::$cache = null;
    }
}
