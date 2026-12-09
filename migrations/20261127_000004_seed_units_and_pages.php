<?php
declare(strict_types=1);

/**
 * ข้อมูลตั้งต้นของวิทยาลัยการอาชีพบุรีรัมย์: แผนกวิชา ฝ่าย/งาน และหน้าเว็บพื้นฐาน (ใส่เฉพาะที่ยังไม่มี)
 * (migration 000009 ผูกหน้าเหล่านี้กับหน้าเดิมบน www.bric.ac.th เพื่อให้เมนู "นำเข้าจากเว็บเดิม › หน้าเนื้อหา" เติมเนื้อหาให้)
 */
return new class {
    public string $description = 'ข้อมูลตั้งต้น: แผนกวิชา ฝ่าย งาน และหน้าเว็บพื้นฐานของวิทยาลัยการอาชีพบุรีรัมย์';

    private const DEPARTMENTS = [
        // slug, ชื่อ, ชื่ออังกฤษ, กลุ่ม, Facebook ของแผนก (จากเว็บเดิม)
        ['auto-mechanics', 'ช่างยนต์', 'AUTO MECHANICS', 'ind', ''],
        ['machine-shop', 'ช่างกลโรงงาน', 'MACHINE SHOP TECHNOLOGY', 'ind', ''],
        ['welding', 'ช่างเชื่อมโลหะ', 'METAL WELDING', 'ind', ''],
        ['electrical-power', 'ช่างไฟฟ้ากำลัง', 'ELECTRICAL POWER', 'ind', ''],
        ['electronics', 'ช่างอิเล็กทรอนิกส์', 'ELECTRONICS', 'ind', 'https://www.facebook.com/elbrpoly/'],
        ['mechatronics', 'เมคคาทรอนิกส์และหุ่นยนต์', 'MECHATRONICS AND ROBOTICS', 'ind', 'https://www.facebook.com/McBrpoly'],
        ['basic-technics', 'เทคนิคพื้นฐาน', 'BASIC TECHNICS', 'ind', ''],
        ['accounting', 'การบัญชี', 'ACCOUNTING', 'biz', ''],
        ['business-computer', 'คอมพิวเตอร์ธุรกิจ', 'BUSINESS COMPUTER', 'biz', ''],
        ['food-nutrition', 'อาหารและโภชนาการ', 'FOOD AND NUTRITION', 'home', ''],
        ['fashion-textile', 'ผ้าและเครื่องแต่งกาย', 'FASHION AND TEXTILES', 'home', ''],
        ['beauty', 'เสริมสวยและอาภรณ์', 'BEAUTY AND COSMETOLOGY', 'home', ''],
        ['general-education', 'สามัญสัมพันธ์', 'GENERAL EDUCATION', 'gen', ''],
    ];

    private const DIVISIONS = [
        ['resource-division', 'ฝ่ายบริหารทรัพยากร', 'RESOURCE MANAGEMENT DIVISION', [
            ['general-admin', 'งานบริหารงานทั่วไป'], ['personnel', 'งานบุคลากร'], ['finance', 'งานการเงิน'],
            ['accounting-work', 'งานการบัญชี'], ['supplies', 'งานพัสดุ'], ['buildings', 'งานอาคารสถานที่'], ['registration', 'งานทะเบียน'],
        ]],
        ['strategy-division', 'ฝ่ายแผนงานและความร่วมมือ', 'PLANNING AND COOPERATION DIVISION', [
            ['planning-budget', 'งานวางแผนและงบประมาณ'], ['information-center', 'งานศูนย์ข้อมูลสารสนเทศ'],
            ['cooperation', 'งานความร่วมมือ'], ['research-innovation', 'งานวิจัย พัฒนา นวัตกรรมและสิ่งประดิษฐ์'],
            ['quality-assurance', 'งานประกันคุณภาพและมาตรฐานการศึกษา'], ['career-promotion', 'งานส่งเสริมผลิตผล การค้าและประกอบธุรกิจ'],
        ]],
        ['student-affairs-division', 'ฝ่ายพัฒนากิจการนักเรียนนักศึกษา', 'STUDENT AFFAIRS DIVISION', [
            ['student-activities', 'งานกิจกรรมนักเรียนนักศึกษา'], ['guidance', 'งานครูที่ปรึกษา'],
            ['discipline-safety', 'งานปกครองและความปลอดภัย'], ['guidance-placement', 'งานแนะแนวอาชีพและการจัดหางาน'],
            ['student-welfare', 'งานสวัสดิการนักเรียนนักศึกษา'],
        ]],
        ['academic-division', 'ฝ่ายวิชาการ', 'ACADEMIC AFFAIRS DIVISION', [
            ['curriculum', 'งานพัฒนาหลักสูตรการเรียนการสอน'], ['assessment', 'งานวัดผลและประเมินผล'],
            ['dual-vocational', 'งานทวิภาคี'], ['library', 'งานวิทยบริการและห้องสมุด'],
            ['short-course', 'งานอาชีวศึกษาระบบทวิภาคีและหลักสูตรระยะสั้น'], ['media', 'งานสื่อการเรียนการสอน'],
        ]],
    ];

    /** slug, ชื่อหน้า, path บนเว็บเดิม (ว่าง = ไม่มีบนเว็บเดิม) */
    private const PAGES = [
        ['about', 'แนะนำวิทยาลัย', ''],
        ['history', 'ประวัติวิทยาลัย', '/แนะนำวิทยาลัย/page/ประวัติวิทยาลัย'],
        ['vision', 'ปรัชญา วิสัยทัศน์ พันธกิจ', '/แนะนำวิทยาลัย/page/ปรัชญา-วิสัยทัศน์-พันธกิจ'],
        ['identity', 'อัตลักษณ์และเป้าประสงค์ของสถานศึกษา', '/แนะนำวิทยาลัย/page/อัตลักษณ์และเป้าประสงค์ของสถานศึกษา'],
        ['strategy', 'กลยุทธ์วิทยาลัยการอาชีพบุรีรัมย์', '/แนะนำวิทยาลัย/page/กลยุทธ์วิทยาลัยสารพัดช่างบุรีรัมย์'],
        ['structure', 'โครงสร้างการบริหาร', '/แนะนำวิทยาลัย/page/โครงสร้างการบริหาร'],
        ['services', 'บริการของวิทยาลัย', '/แนะนำวิทยาลัย/page/บริการของวิทยาลัย'],
        ['budget', 'ข้อมูลงบประมาณ', '/แนะนำวิทยาลัย/page/ข้อมูลงบประมาณ'],
        ['honors', 'เกียรติประวัติและผลงานดีเด่น', '/แนะนำวิทยาลัย/page/เกียรติประวัติและผลงานดีเด่น'],
        ['buildings', 'อาคารและสิ่งปลูกสร้าง', '/แนะนำวิทยาลัย/other-page/อาคารและสิ่งปลูกสร้าง'],
        ['facilities', 'รายละเอียดอาคารสถานที่', '/แนะนำวิทยาลัย/other-page/รายละเอียดอาคารสถานที่'],
        ['director-message', 'สารจากผู้อำนวยการ', ''],
        ['curriculum', 'หลักสูตรการเรียนการสอน', '/แนะนำวิทยาลัย/หลักสูตรการเรียนการสอน'],
        ['admission', 'รับสมัครนักเรียน นักศึกษา', ''],
        ['partners', 'ข้อมูลสถานประกอบการ', '/แนะนำวิทยาลัย/ข้อมูลสถานประกอบการ'],
        ['basic-info', 'ข้อมูลพื้นฐาน 9 ประการ', '/แนะนำวิทยาลัย/ข้อมูลพื้นฐาน-9-ประการ'],
        ['basic-general', 'ข้อมูลทั่วไปของสถานศึกษา', '/แนะนำวิทยาลัย/ข้อมูลพื้นฐาน-9-ประการ/ข้อมูลทั่วไปของสถานศึกษา'],
        ['basic-personnel', 'ข้อมูลบุคลากร', '/แนะนำวิทยาลัย/ข้อมูลพื้นฐาน-9-ประการ/ข้อมูลบุคลากร'],
        ['basic-students', 'ข้อมูลนักเรียน นักศึกษา', '/แนะนำวิทยาลัย/ข้อมูลพื้นฐาน-9-ประการ/ข้อมูลนักเรียน-นักศึกษา'],
        ['basic-curriculum', 'ข้อมูลหลักสูตร', '/แนะนำวิทยาลัย/ข้อมูลพื้นฐาน-9-ประการ/ข้อมูลหลักสูตร'],
        ['basic-budget', 'ข้อมูลงบประมาณ (ข้อมูลพื้นฐาน)', '/แนะนำวิทยาลัย/ข้อมูลพื้นฐาน-9-ประการ/ข้อมูลงบประมาณ'],
        ['basic-buildings', 'ข้อมูลอาคารสถานที่', '/แนะนำวิทยาลัย/ข้อมูลพื้นฐาน-9-ประการ/ข้อมูลอาคารสถานที่'],
        ['basic-equipment', 'ข้อมูลครุภัณฑ์', '/แนะนำวิทยาลัย/ข้อมูลพื้นฐาน-9-ประการ/ข้อมูลคุรุภัณฑ์'],
        ['basic-labor', 'ข้อมูลตลาดแรงงาน', '/แนะนำวิทยาลัย/ข้อมูลพื้นฐาน-9-ประการ/ข้อมูลตลาดแรงงาน'],
        ['basic-province', 'ข้อมูลพื้นฐานของจังหวัดบุรีรัมย์', '/แนะนำวิทยาลัย/ข้อมูลพื้นฐาน-9-ประการ/ข้อมูลพื้นฐานของจังหวัดบุรีรัมย์'],
        ['contact', 'ติดต่อวิทยาลัย', ''],
        ['ita', 'ITA การประเมินคุณธรรมและความโปร่งใส', '/ข้อมูล-ita'],
        ['ita-assessment', 'แบบประเมินความโปร่งใส', '/แบบประเมินความโปร่งใส'],
        ['privacy', 'นโยบายคุ้มครองข้อมูลส่วนบุคคล', ''],
    ];

    public function up(PDO $db): void
    {
        $unit = $db->prepare('INSERT IGNORE INTO units (parent_id, slug, name, name_en, kind, group_key, intro, contact, sort) VALUES (?,?,?,?,?,?,?,?,?)');
        $sort = 0;
        foreach (self::DEPARTMENTS as [$slug, $name, $en, $group, $fb]) {
            $unit->execute([null, $slug, $name, $en, 'department', $group, '', $fb !== '' ? 'Facebook: ' . $fb : '', ++$sort]);
        }
        $sort = 0;
        foreach (self::DIVISIONS as [$slug, $name, $en, $works]) {
            $unit->execute([null, $slug, $name, $en, 'division', 'org', '', '', ++$sort]);
            $pid = (int) $db->query('SELECT id FROM units WHERE slug = ' . $db->quote($slug))->fetchColumn();
            $ws  = 0;
            foreach ($works as [$wslug, $wname]) {
                $unit->execute([$pid, $wslug, $wname, '', 'work', 'org', '', '', ++$ws]);
            }
        }
        $page = $db->prepare('INSERT IGNORE INTO pages (slug, title, body) VALUES (?,?,?)');
        foreach (self::PAGES as [$slug, $title]) {
            $page->execute([$slug, $title, "[เนื้อหาหน้า {$title}]\n\nแก้ไขได้จากระบบจัดการ › หน้าเว็บ หรือดึงจากเว็บเดิมที่ระบบจัดการ › นำเข้าจากเว็บเดิม › หน้าเนื้อหา"]);
        }
    }

    public function down(PDO $db): void
    {
        $slugs = array_column(self::DEPARTMENTS, 0);
        foreach (self::DIVISIONS as [$slug, , , $works]) {
            $slugs = [...$slugs, ...array_column($works, 0), $slug];
        }
        $in = implode(',', array_fill(0, count($slugs), '?'));
        $db->prepare("DELETE FROM units WHERE slug IN ($in)")->execute($slugs);
        $ps = array_column(self::PAGES, 0);
        $db->prepare('DELETE FROM pages WHERE slug IN (' . implode(',', array_fill(0, count($ps), '?')) . ')')->execute($ps);
    }
};
