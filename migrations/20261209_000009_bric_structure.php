<?php
declare(strict_types=1);

/**
 * โครงสร้างที่มีในเว็บเดิม (www.bric.ac.th) แต่ยังไม่มีในระบบ — จัดการได้ทั้งหมดจากระบบจัดการ
 *   menus          เมนูหลักหลายชั้น (เมนูย่อยสร้างอัตโนมัติจากแผนกวิชา/หมวดเอกสารได้)
 *   doc_categories, documents   เอกสารเผยแพร่ (SAR งบทดลอง แผนปฏิบัติการ ITA ฯลฯ) — ไฟล์ในเว็บหรือลิงก์ภายนอก
 *   staff_groups, staff         ทำเนียบบุคลากร
 *   links          ลิงก์/แบนเนอร์ (บริการออนไลน์ หน่วยงานที่เกี่ยวข้อง อาชีวศึกษาจังหวัดบุรีรัมย์ ส่วนท้าย)
 *   messages       ข้อความติดต่อ / เรื่องร้องเรียน / แจ้งเบาะแสการทุจริต
 * พร้อมข้อมูลตั้งต้นจากเว็บเดิม
 */
return new class {
    public string $description = 'โครงสร้างเว็บวิทยาลัยการอาชีพบุรีรัมย์: เมนู เอกสารเผยแพร่ บุคลากร ลิงก์ ข้อความร้องเรียน + ข้อมูลจากเว็บเดิม';

    private const TABLES = ['messages', 'links', 'staff', 'staff_groups', 'documents', 'doc_categories', 'menus'];

    public function up(PDO $db): void
    {
        $opt = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $db->exec("CREATE TABLE IF NOT EXISTS menus (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            parent_id INT UNSIGNED NULL,
            label VARCHAR(160) NOT NULL,
            url VARCHAR(500) NOT NULL DEFAULT '',
            auto_source VARCHAR(20) NOT NULL DEFAULT '',
            new_tab TINYINT(1) NOT NULL DEFAULT 0,
            sort INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_menu_tree (parent_id, sort)
        ) $opt");
        $db->exec("CREATE TABLE IF NOT EXISTS doc_categories (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(60) NOT NULL,
            name VARCHAR(160) NOT NULL,
            description VARCHAR(500) NOT NULL DEFAULT '',
            sort INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            UNIQUE KEY uq_doccat_slug (slug)
        ) $opt");
        $db->exec("CREATE TABLE IF NOT EXISTS documents (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            category_id INT UNSIGNED NOT NULL,
            title VARCHAR(255) NOT NULL,
            year VARCHAR(10) NOT NULL DEFAULT '',
            url VARCHAR(1000) NOT NULL DEFAULT '',
            file VARCHAR(255) NULL,
            downloads INT UNSIGNED NOT NULL DEFAULT 0,
            sort INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_doc_cat (category_id, sort),
            CONSTRAINT fk_doc_cat FOREIGN KEY (category_id) REFERENCES doc_categories(id) ON DELETE CASCADE
        ) $opt");
        $db->exec("CREATE TABLE IF NOT EXISTS staff_groups (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(60) NOT NULL,
            name VARCHAR(160) NOT NULL,
            sort INT NOT NULL DEFAULT 0,
            UNIQUE KEY uq_staffgroup_slug (slug)
        ) $opt");
        $db->exec("CREATE TABLE IF NOT EXISTS staff (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            group_id INT UNSIGNED NOT NULL,
            unit_id INT UNSIGNED NULL,
            name VARCHAR(160) NOT NULL,
            position VARCHAR(255) NOT NULL DEFAULT '',
            photo VARCHAR(255) NULL,
            phone VARCHAR(60) NOT NULL DEFAULT '',
            email VARCHAR(160) NOT NULL DEFAULT '',
            sort INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_staff_group (group_id, sort),
            KEY idx_staff_unit (unit_id),
            CONSTRAINT fk_staff_group FOREIGN KEY (group_id) REFERENCES staff_groups(id) ON DELETE CASCADE,
            CONSTRAINT fk_staff_unit FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE SET NULL
        ) $opt");
        $db->exec("CREATE TABLE IF NOT EXISTS links (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            group_key VARCHAR(20) NOT NULL,
            title VARCHAR(255) NOT NULL,
            subtitle VARCHAR(255) NOT NULL DEFAULT '',
            url VARCHAR(1000) NOT NULL,
            image VARCHAR(255) NULL,
            icon VARCHAR(20) NOT NULL DEFAULT '',
            sort INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_links_group (group_key, sort)
        ) $opt");
        $db->exec("CREATE TABLE IF NOT EXISTS messages (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            kind VARCHAR(20) NOT NULL DEFAULT 'contact',
            name VARCHAR(160) NOT NULL DEFAULT '',
            email VARCHAR(160) NOT NULL DEFAULT '',
            phone VARCHAR(60) NOT NULL DEFAULT '',
            subject VARCHAR(255) NOT NULL DEFAULT '',
            body TEXT NOT NULL,
            is_anonymous TINYINT(1) NOT NULL DEFAULT 0,
            status VARCHAR(20) NOT NULL DEFAULT 'new',
            note TEXT NULL,
            ip VARCHAR(45) NOT NULL DEFAULT '',
            tracking VARCHAR(16) NOT NULL DEFAULT '',
            handled_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_msg_status (status, created_at),
            KEY idx_msg_ip (ip, created_at),
            UNIQUE KEY uq_msg_tracking (tracking)
        ) $opt");

        if ((int) $db->query('SELECT COUNT(*) FROM menus')->fetchColumn() === 0) {
            $this->seedMenus($db);
        }
        if ((int) $db->query('SELECT COUNT(*) FROM doc_categories')->fetchColumn() === 0) {
            $this->seedDocuments($db);
        }
        if ((int) $db->query('SELECT COUNT(*) FROM staff_groups')->fetchColumn() === 0) {
            $this->seedStaff($db);
        }
        if ((int) $db->query('SELECT COUNT(*) FROM links')->fetchColumn() === 0) {
            $this->seedLinks($db);
        }
        $this->seedPagesAndSettings($db);
    }

    public function down(PDO $db): void
    {
        foreach (self::TABLES as $t) {
            $db->exec('DROP TABLE IF EXISTS ' . $t);
        }
        $db->exec("DELETE FROM slides WHERE source_ref LIKE 'seed:%'");
    }

    /* ------------------------------ เมนู ------------------------------ */

    private function seedMenus(PDO $db): void
    {
        $tree = [
            ['หน้าแรก', '', '', []],
            ['เกี่ยวกับวิทยาลัย', 'page.php?p=about', '', [
                ['แนะนำวิทยาลัย', 'page.php?p=about'], ['ประวัติวิทยาลัย', 'page.php?p=history'],
                ['ปรัชญา วิสัยทัศน์ พันธกิจ', 'page.php?p=vision'], ['อัตลักษณ์และเป้าประสงค์', 'page.php?p=identity'],
                ['กลยุทธ์วิทยาลัย', 'page.php?p=strategy'], ['โครงสร้างการบริหาร', 'page.php?p=structure'],
                ['สารจากผู้อำนวยการ', 'page.php?p=director-message'], ['ฝ่ายและงาน', 'units.php#divisions'],
                ['บริการของวิทยาลัย', 'page.php?p=services'], ['ข้อมูลงบประมาณ', 'page.php?p=budget'],
                ['เกียรติประวัติและผลงานดีเด่น', 'page.php?p=honors'], ['อาคารและสิ่งปลูกสร้าง', 'page.php?p=buildings'],
                ['รายละเอียดอาคารสถานที่', 'page.php?p=facilities'], ['ข้อมูลสถานประกอบการ', 'page.php?p=partners'],
            ]],
            ['ข้อมูลพื้นฐาน', 'page.php?p=basic-info', '', [
                ['1. ข้อมูลทั่วไปของสถานศึกษา', 'page.php?p=basic-general'], ['2. ข้อมูลบุคลากร', 'page.php?p=basic-personnel'],
                ['3. ข้อมูลนักเรียน นักศึกษา', 'page.php?p=basic-students'], ['4. ข้อมูลหลักสูตร', 'page.php?p=basic-curriculum'],
                ['5. ข้อมูลงบประมาณ', 'page.php?p=basic-budget'], ['6. ข้อมูลอาคารสถานที่', 'page.php?p=basic-buildings'],
                ['7. ข้อมูลครุภัณฑ์', 'page.php?p=basic-equipment'], ['8. ข้อมูลตลาดแรงงาน', 'page.php?p=basic-labor'],
                ['9. ข้อมูลพื้นฐานของจังหวัดบุรีรัมย์', 'page.php?p=basic-province'],
            ]],
            ['บุคลากร', 'staff.php', '', [
                ['คณะผู้บริหาร', 'staff.php?g=executive'], ['คณะครูอาจารย์', 'staff.php?g=teacher'],
                ['เจ้าหน้าที่งานทั่วไป', 'staff.php?g=officer'], ['นักการภารโรง', 'staff.php?g=janitor'],
                ['แม่บ้าน', 'staff.php?g=housekeeper'], ['พนักงานขับรถ', 'staff.php?g=driver'],
            ]],
            ['หลักสูตร', 'page.php?p=curriculum', 'departments', [
                ['หลักสูตรการเรียนการสอน', 'page.php?p=curriculum'], ['รับสมัครนักเรียน นักศึกษา', 'page.php?p=admission'],
            ]],
            ['ข่าวสาร', 'news.php', '', [
                ['ข่าวประชาสัมพันธ์', 'news.php?cat=pr'], ['ประกาศวิทยาลัย', 'news.php?cat=announce'],
                ['ภาพกิจกรรม', 'news.php?cat=activity'], ['ผลงานนักเรียน นักศึกษา', 'news.php?cat=award'],
                ['ข่าวจัดซื้อจัดจ้าง', 'news.php?cat=procurement'], ['รับสมัครงาน', 'news.php?cat=jobs'],
            ]],
            ['เอกสารเผยแพร่', 'documents.php', 'doccats', []],
            ['ITA', 'page.php?p=ita', '', [
                ['ข้อมูล ITA', 'page.php?p=ita'], ['เอกสาร ITA', 'documents.php?c=ita'], ['แบบประเมินความโปร่งใส', 'page.php?p=ita-assessment'],
                ['แจ้งเบาะแสการทุจริต', 'contact.php?t=corruption'],
            ]],
            ['ติดต่อเรา', 'contact.php', '', [
                ['ติดต่อวิทยาลัย', 'contact.php'], ['แจ้งเรื่องร้องเรียน', 'contact.php?t=complaint'],
                ['แจ้งเบาะแสการทุจริต', 'contact.php?t=corruption'], ['ติดตามเรื่องร้องเรียน', 'contact.php?track=1'],
            ]],
        ];
        $ins = $db->prepare('INSERT INTO menus (parent_id, label, url, auto_source, sort) VALUES (?,?,?,?,?)');
        foreach ($tree as $i => [$label, $url, $auto, $kids]) {
            $ins->execute([null, $label, $url, $auto, $i + 1]);
            $pid = (int) $db->lastInsertId();
            foreach ($kids as $j => [$kl, $ku]) {
                $ins->execute([$pid, $kl, $ku, '', $j + 1]);
            }
        }
    }

    /* ------------------------------ เอกสารเผยแพร่ (ลิงก์ Google Drive / e-book จากเว็บเดิม) ------------------------------ */

    private function seedDocuments(PDO $db): void
    {
        $d  = 'https://drive.google.com/drive/folders/';
        $f  = 'https://drive.google.com/file/d/';
        $cats = [
            ['sar', 'รายงานผลการประเมินตนเอง (SAR)', 'งานประกันคุณภาพและมาตรฐานการศึกษา', [
                ['รายงานผลการประเมินตนเอง (SAR) ปีการศึกษา 2568', '2568', 'https://heyzine.com/flip-book/9851dc24e9.html'],
                ['รายงานผลการประเมินตนเอง (SAR) ปีการศึกษา 2567', '2567', 'https://heyzine.com/flip-book/6c850b09ea.html'],
                ['รายงานผลการประเมินตนเอง (SAR) ปีการศึกษา 2566', '2566', 'https://online.pubhtml5.com/tywev/invi/'],
                ['รายงานผลการประเมินตนเอง (SAR) ปีการศึกษา 2565', '2565', $f . '112bN7boQyIapckXptlUMvvJ6vZAj3s9Z/view?usp=sharing'],
            ]],
            ['annual-report', 'รายงานผลประจำปี', '', [
                ['รายงานผลประจำปี (โฟลเดอร์รวม)', '', $d . '1XTy0tjeZbw-lp8nVoVu8_fFqKO7qHgF6?usp=sharing'],
            ]],
            ['trial-balance', 'รายงานงบทดลอง', 'งานการบัญชี', [
                ['รายงานงบทดลอง 2569', '2569', $d . '1zoA7fYskNAqRhg3n2M3EMp7qxcDutoCi?usp=sharing'],
                ['รายงานงบทดลอง 2568', '2568', $d . '1RZhFcJCa6P0k2zsZoDtacYf5y4hsRePy?usp=sharing'],
                ['รายงานงบทดลอง 2567', '2567', $d . '11LL7LuHH5GTifEKXY5LpR9imWGk4XCNp?usp=sharing'],
                ['งบทดลอง ธ.ค. 2566', '2566', $f . '1Rg53ug7RbbPQ9Em4FtbzVBDM1tPVKSSj/view?usp=sharing'],
                ['งบทดลอง พ.ย. 2566', '2566', $f . '1r1Jyx_aMLvFk1bJRGIMLGcmDQs1yO6ZK/view?usp=sharing'],
                ['งบทดลอง ต.ค. 2566', '2566', $f . '1Yx-oqBa-26pW9pEj5BFxJJB8bh8b-_kK/view?usp=sharing'],
                ['รายงานงบทดลอง 2566', '2566', $d . '1yQ4afEQYA1tkM7g0gjMfZtPSxljkQHl2?usp=sharing'],
                ['รายงานงบทดลอง 2565', '2565', $d . '1YWvdvQpq8PDnVuf0ZLBrksD5YGDc_0RX?usp=sharing'],
                ['รายงานงบทดลอง 2564', '2564', $d . '15ddA3cJJq5LOW9JI5-dKRfNaEgkQt0X_?usp=sharing'],
                ['รายงานงบทดลอง 2563', '2563', $d . '1eo_kskS4LUkVyjAr5m83izd2Iz-Axfv3?usp=sharing'],
                ['รายงานงบทดลอง 2562', '2562', $d . '1ue8AMleNN9iHT0dYHKaikMhh7dE4ATev?usp=sharing'],
                ['รายงานงบทดลอง 2561', '2561', $d . '1pm9DpvHgu4oOBYAkRWbTyW8aOJVOTR89?usp=sharing'],
            ]],
            ['information', 'ข้อมูลสารสนเทศ', 'งานศูนย์ข้อมูลสารสนเทศ', [
                ['ข้อมูลสารสนเทศเพื่อการบริหารจัดการสถานศึกษา ปีการศึกษา 2567', '2567', $f . '1mhFqvr27MZa3RNofOBIcTDsJxA2_PUMR/view?usp=sharing'],
                ['ข้อมูลสารสนเทศเพื่อการบริหารจัดการสถานศึกษา ปีการศึกษา 2566', '2566', $f . '1txTHmXu0WzI2nHSY1i4PKSVvE1lXXC_a/view?usp=sharing'],
                ['ข้อมูลสารสนเทศเพื่อการบริหารจัดการสถานศึกษา ปีการศึกษา 2565', '2565', $f . '1fp_uw7Hu-re9CmITW2kqe8Sx0PVgI4PW/view?usp=sharing'],
                ['งานศูนย์ข้อมูลสารสนเทศ (โฟลเดอร์รวม)', '', $d . '1EMiqQtpRpirlm2efdJynM-Napq1J9MSR?usp=sharing'],
            ]],
            ['plan', 'แผนงานและงบประมาณ', 'งานวางแผนและงบประมาณ', [
                ['แผนปฏิบัติราชการ ประจำปีงบประมาณ 2567', '2567', $f . '1urBj-DDV6weRSkDa-UpgZY5_gtdoflqG/view?usp=sharing'],
                ['แผนปฏิบัติราชการประจำปีงบประมาณ 2566', '2566', $f . '1eKReSCatGhHkyeW4lTgjPLDUezETAO5M/view?usp=sharing'],
                ['รายงานผลการดำเนินงานโครงการตามแผนปฏิบัติการประจำปีงบประมาณ 2565', '2565', $f . '1qwhXQTLBV-KfFAzDytpfzWW2IhWfavUg/view?usp=sharing'],
                ['แผนปฏิบัติการ ประจำปีงบประมาณ (โฟลเดอร์รวม)', '', $d . '1P02MDTI0HNUM3S6csaHQEupiH8jZ4P94?usp=sharing'],
                ['แผนยุทธศาสตร์การพัฒนาการจัดการศึกษา', '', $f . '1K-z34tmsA4YdfEDsTjw49HqmwuoLYH-a/view?usp=sharing'],
                ['งานวางแผนและงบประมาณ (โฟลเดอร์รวม)', '', $d . '14XDNBniPC3B44F2iVvjQNvpd5FimWzkm'],
                ['ปีงบประมาณ 2564', '2564', $f . '1ydnaZFGlGvOZHqXEIx9oGLFJVt4P-lj5/view?usp=sharing'],
                ['ปีงบประมาณ 2563', '2563', $f . '1-5UID5mx7saD74SRmQkFOhi97xOVoCHT/view?usp=sharing'],
            ]],
            ['student-stats', 'จำนวนนักเรียน นักศึกษา', '', [
                ['จำนวนนักเรียน ปีการศึกษา 2564', '2564', $f . '1WvqWQY2odFz9jwslQf0Do15EFbNFybnZ/view?usp=sharing'],
                ['จำนวนนักเรียน ปีการศึกษา 2563', '2563', $f . '1xq4RgipED1nQXOyQgnxXnsOcCGU6Vz9x/view?usp=sharing'],
                ['จำนวนนักเรียน ปีการศึกษา 2562', '2562', $f . '1bXusFq86TbsKoJ4XF8F2aByEQfW24pNy/view?usp=sharing'],
            ]],
            ['academic', 'เอกสารงานวิชาการ', 'ระเบียบ แบบฟอร์ม และหลักเกณฑ์ด้านการเรียนการสอน', [
                ['แบบฟอร์มแผนการจัดการเรียนรู้แบบสมรรถนะ', '', $f . '1aCqu0PfD_XCnA0WC_6ARA_5acqk-FA1K/view?usp=sharing'],
                ['ระเบียบกระทรวงศึกษาธิการว่าด้วยการจัดการศึกษาและประเมินผลการเรียนตามหลักสูตรประกาศนียบัตรวิชาชีพ', '', $f . '1BSXfkLf3jPMDj7tV87Kn395RlVE7K1Zd/view?usp=sharing'],
                ['หลักเกณฑ์และวิธีการประเมินมาตรฐานวิชาชีพ หลักสูตร ปวช. และ ปวส.', '', $f . '1gha7qVjnexDlOSYbQD7VGCXviSHbenWB/view?usp=sharing'],
            ]],
            ['invention', 'รายงานผลการประกวดสิ่งประดิษฐ์', '', [
                ['รายงานผลการประกวดสิ่งประดิษฐ์ (โฟลเดอร์รวม)', '', $d . '1MRWF06D5yDcEv0jFJSOYNwgPCtdgcPhl?usp=sharing'],
            ]],
            ['ita', 'เอกสาร ITA', 'การประเมินคุณธรรมและความโปร่งใสในการดำเนินงาน', []],
        ];
        $c = $db->prepare('INSERT INTO doc_categories (slug, name, description, sort) VALUES (?,?,?,?)');
        $doc = $db->prepare('INSERT INTO documents (category_id, title, year, url, sort) VALUES (?,?,?,?,?)');
        foreach ($cats as $i => [$slug, $name, $desc, $docs]) {
            $c->execute([$slug, $name, $desc, $i + 1]);
            $cid = (int) $db->lastInsertId();
            foreach ($docs as $j => [$title, $year, $url]) {
                $doc->execute([$cid, $title, $year, $url, $j + 1]);
            }
        }
    }

    /* ------------------------------ บุคลากร ------------------------------ */

    private function seedStaff(PDO $db): void
    {
        $g = $db->prepare('INSERT INTO staff_groups (slug, name, sort) VALUES (?,?,?)');
        foreach ([['executive', 'คณะผู้บริหาร'], ['teacher', 'คณะครูอาจารย์'], ['officer', 'เจ้าหน้าที่งานทั่วไป'],
                  ['janitor', 'นักการภารโรง'], ['housekeeper', 'แม่บ้าน'], ['driver', 'พนักงานขับรถ']] as $i => [$slug, $name]) {
            $g->execute([$slug, $name, $i + 1]);
        }
        $exec = (int) $db->query("SELECT id FROM staff_groups WHERE slug = 'executive'")->fetchColumn();
        // ผู้อำนวยการตามข้อมูลบนเว็บเดิม — ตรวจสอบ/แก้ไขได้ที่ระบบจัดการ › บุคลากร
        $db->prepare('INSERT INTO staff (group_id, name, position, photo, sort) VALUES (?,?,?,?,1)')
            ->execute([$exec, 'นางสาวรัชญา คนธขจร', 'ผู้อำนวยการวิทยาลัยการอาชีพบุรีรัมย์', 'assets/bric/director.png']);
        foreach (['รองผู้อำนวยการฝ่ายบริหารทรัพยากร', 'รองผู้อำนวยการฝ่ายแผนงานและความร่วมมือ', 'รองผู้อำนวยการฝ่ายพัฒนากิจการนักเรียนนักศึกษา', 'รองผู้อำนวยการฝ่ายวิชาการ'] as $i => $pos) {
            $db->prepare('INSERT INTO staff (group_id, name, position, sort) VALUES (?,?,?,?)')->execute([$exec, '[ชื่อ–สกุล]', $pos, $i + 2]);
        }
    }

    /* ------------------------------ ลิงก์และแบนเนอร์ ------------------------------ */

    private function seedLinks(PDO $db): void
    {
        $a = 'assets/bric/links/';
        $rows = [
            // บริการออนไลน์ (ไทล์บนหน้าแรก) — icon: ตามชุดไอคอนใน content.php
            ['service', 'สมัครเรียนออนไลน์', 'admission.vec.go.th', 'https://admission.vec.go.th', null, 'apply'],
            ['service', 'ระบบบริหารสถานศึกษา', 'ตรวจผลการเรียน / ตารางเรียน', 'https://std2018.vec.go.th/web/', null, 'grade'],
            ['service', 'ระบบนักเรียน นักศึกษา', 'student.vec.go.th', 'https://student.vec.go.th/web/Login.htm?mode=indexStudent', null, 'student'],
            ['service', 'กองทุนเงินให้กู้ยืม (กยศ.)', 'studentloan.or.th', 'https://www.studentloan.or.th/', null, 'loan'],
            ['service', 'ห้องสมุดดิจิทัล', 'e-Book ออนไลน์', 'https://www.2ebook.com/new/library/index/nlt', null, 'book'],
            ['service', 'เอกสารเผยแพร่', 'SAR แผนงาน งบทดลอง', 'documents.php', null, 'doc'],
            ['service', 'ITA', 'คุณธรรมและความโปร่งใส', 'page.php?p=ita', null, 'shield'],
            ['service', 'แจ้งเรื่องร้องเรียน', 'ร้องเรียน / แจ้งเบาะแส', 'contact.php?t=complaint', null, 'chat'],
            // แบนเนอร์หน่วยงานที่เกี่ยวข้อง (จากเว็บเดิม)
            ['partner', 'กระทรวงศึกษาธิการ', '', 'https://www.moe.go.th/', $a . 'moe.png', ''],
            ['partner', 'สำนักงานคณะกรรมการการอาชีวศึกษา', '', 'https://www.vec.go.th/', $a . 'vec.jpg', ''],
            ['partner', 'คุรุสภา', '', 'https://www.ksp.or.th/ksp2018/', $a . 'ksp.jpg', ''],
            ['partner', 'สำนักงาน ก.ค.ศ.', '', 'https://otepc.go.th/th/', $a . 'otepc.png', ''],
            ['partner', 'กระทรวงการอุดมศึกษา วิทยาศาสตร์ วิจัยและนวัตกรรม', '', 'https://www.mhesi.go.th/', $a . 'mhesi.jpg', ''],
            ['partner', 'สำนักงานการวิจัยแห่งชาติ (วช.)', '', 'https://www.nrct.go.th/', $a . 'nrct.jpg', ''],
            ['partner', 'ครูพร้อม', '', 'https://www.xn--42c6cjgb4d4d9f.com/', $a . 'krupromm.jpg', ''],
            ['partner', 'STEM Education Thailand', '', 'http://www.stemedthailand.org/', $a . 'stem.jpg', ''],
            ['partner', 'สิ่งประดิษฐ์ของคนรุ่นใหม่', '', 'http://thaiinvention.net/', $a . 'invention.jpg', ''],
            ['partner', 'V-COP', '', 'https://v-cop.go.th/v-cop/', $a . 'vcop.jpg', ''],
            ['partner', 'กองทุนเงินให้กู้ยืมเพื่อการศึกษา', '', 'https://www.studentloan.or.th/', $a . 'studentloan.jpg', ''],
            ['partner', 'ระบบบริหารจัดการสถานศึกษา', '', 'https://std2018.vec.go.th/web/', $a . 'std.png', ''],
            ['partner', 'ระบบนักเรียน นักศึกษา', '', 'https://student.vec.go.th/web/Login.htm?mode=indexStudent', $a . 'student-vec.jpg', ''],
            ['partner', 'ห้องสมุดดิจิทัล', '', 'https://www.2ebook.com/new/library/index/nlt', $a . 'digital-library.png', ''],
            // อาชีวศึกษาจังหวัดบุรีรัมย์
            ['network', 'วิทยาลัยเทคนิคบุรีรัมย์', 'Buriram Technical College', 'http://www.btec.ac.th/', null, ''],
            ['network', 'วิทยาลัยเทคนิคคูเมือง', 'Khumuang Technical College', 'https://www.kutc.ac.th/newkutc/', null, ''],
            ['network', 'วิทยาลัยเทคนิคนางรอง', 'Nangrong Technical College', 'http://nrtech.ac.th/', null, ''],
            ['network', 'วิทยาลัยการอาชีพสตึก', 'Satuk Industrial and Community Education College', 'http://202.29.239.49/index.php', null, ''],
            ['network', 'วิทยาลัยการอาชีพประโคนชัย', 'Prakhonchai Industrial and Community Education College', 'http://www.pkicec.ac.th/', null, ''],
            ['network', 'วิทยาลัยการอาชีพโนนดินแดง', 'Nondindaeng Industrial and Community Education College', 'http://1331066601.wittayalai.com/', null, ''],
            ['network', 'วิทยาลัยเกษตรและเทคโนโลยีบุรีรัมย์', 'Buriram College of Agriculture and Technology', 'http://www.bcat.ac.th/bcat/', null, ''],
            // ส่วนท้าย
            ['footer', 'กระทรวงศึกษาธิการ', '', 'https://www.moe.go.th', null, ''],
            ['footer', 'สำนักงานคณะกรรมการการอาชีวศึกษา', '', 'https://www.vec.go.th', null, ''],
            ['footer', 'ระบบ e-GP', '', 'https://www.gprocurement.go.th', null, ''],
            ['footer', 'Facebook วิทยาลัย', '', 'https://www.facebook.com/bricfanpage', null, ''],
        ];
        $ins = $db->prepare('INSERT INTO links (group_key, title, subtitle, url, image, icon, sort) VALUES (?,?,?,?,?,?,?)');
        $sort = [];
        foreach ($rows as [$g, $t, $s, $u, $img, $ic]) {
            $sort[$g] = ($sort[$g] ?? 0) + 1;
            $ins->execute([$g, $t, $s, $u, $img, $ic, $sort[$g]]);
        }
    }

    /* ------------------------------ หน้าเว็บ ค่าตั้งค่า ภาพสไลด์ ------------------------------ */

    private function seedPagesAndSettings(PDO $db): void
    {
        // ผูกหน้าที่สร้างไว้ (migration 000004) กับหน้าเดิมบนเว็บเดิม เพื่อให้นำเข้าเนื้อหาได้
        $refs = [
            'history' => '/แนะนำวิทยาลัย/page/ประวัติวิทยาลัย', 'vision' => '/แนะนำวิทยาลัย/page/ปรัชญา-วิสัยทัศน์-พันธกิจ',
            'identity' => '/แนะนำวิทยาลัย/page/อัตลักษณ์และเป้าประสงค์ของสถานศึกษา', 'strategy' => '/แนะนำวิทยาลัย/page/กลยุทธ์วิทยาลัยสารพัดช่างบุรีรัมย์',
            'structure' => '/แนะนำวิทยาลัย/page/โครงสร้างการบริหาร', 'services' => '/แนะนำวิทยาลัย/page/บริการของวิทยาลัย',
            'budget' => '/แนะนำวิทยาลัย/page/ข้อมูลงบประมาณ', 'honors' => '/แนะนำวิทยาลัย/page/เกียรติประวัติและผลงานดีเด่น',
            'buildings' => '/แนะนำวิทยาลัย/other-page/อาคารและสิ่งปลูกสร้าง', 'facilities' => '/แนะนำวิทยาลัย/other-page/รายละเอียดอาคารสถานที่',
            'curriculum' => '/แนะนำวิทยาลัย/หลักสูตรการเรียนการสอน', 'partners' => '/แนะนำวิทยาลัย/ข้อมูลสถานประกอบการ',
            'basic-info' => '/แนะนำวิทยาลัย/ข้อมูลพื้นฐาน-9-ประการ',
            'basic-general' => '/แนะนำวิทยาลัย/ข้อมูลพื้นฐาน-9-ประการ/ข้อมูลทั่วไปของสถานศึกษา',
            'basic-personnel' => '/แนะนำวิทยาลัย/ข้อมูลพื้นฐาน-9-ประการ/ข้อมูลบุคลากร',
            'basic-students' => '/แนะนำวิทยาลัย/ข้อมูลพื้นฐาน-9-ประการ/ข้อมูลนักเรียน-นักศึกษา',
            'basic-curriculum' => '/แนะนำวิทยาลัย/ข้อมูลพื้นฐาน-9-ประการ/ข้อมูลหลักสูตร',
            'basic-budget' => '/แนะนำวิทยาลัย/ข้อมูลพื้นฐาน-9-ประการ/ข้อมูลงบประมาณ',
            'basic-buildings' => '/แนะนำวิทยาลัย/ข้อมูลพื้นฐาน-9-ประการ/ข้อมูลอาคารสถานที่',
            'basic-equipment' => '/แนะนำวิทยาลัย/ข้อมูลพื้นฐาน-9-ประการ/ข้อมูลคุรุภัณฑ์',
            'basic-labor' => '/แนะนำวิทยาลัย/ข้อมูลพื้นฐาน-9-ประการ/ข้อมูลตลาดแรงงาน',
            'basic-province' => '/แนะนำวิทยาลัย/ข้อมูลพื้นฐาน-9-ประการ/ข้อมูลพื้นฐานของจังหวัดบุรีรัมย์',
            'ita' => '/ข้อมูล-ita', 'ita-assessment' => '/แบบประเมินความโปร่งใส',
        ];
        $st = $db->prepare('UPDATE pages SET source_ref = ? WHERE slug = ? AND source_ref IS NULL');
        foreach ($refs as $slug => $path) {
            $st->execute(['page:' . $path, $slug]);
        }

        // หน้าที่เขียนเนื้อหาให้ได้ทันที (ยังเป็นข้อความตั้งต้นเท่านั้น จึงไม่ทับสิ่งที่ผู้ดูแลแก้ไว้)
        $body = [
            'about' => "วิทยาลัยการอาชีพบุรีรัมย์ (เดิมชื่อวิทยาลัยสารพัดช่างบุรีรัมย์) สังกัดสำนักงานคณะกรรมการการอาชีวศึกษา กระทรวงศึกษาธิการ "
                . "จัดการศึกษาระดับประกาศนียบัตรวิชาชีพ (ปวช.) ประกาศนียบัตรวิชาชีพชั้นสูง (ปวส.) ทั้งระบบปกติและระบบทวิภาคี รวมถึงหลักสูตรวิชาชีพระยะสั้นเพื่อชุมชน\n\n"
                . "## ปรัชญาวิทยาลัย\nฝีมือดี มีคุณธรรม ทำงานเป็น เน้นคุณภาพ\n\n"
                . "## ที่ตั้ง\n- แห่งที่ 1 (ในเมือง) เลขที่ 138 ถนนจิระ ตำบลในเมือง อำเภอเมือง จังหวัดบุรีรัมย์ 31000\n- แห่งที่ 2 (โคกวัด) ตำบลอิสาณ อำเภอเมือง จังหวัดบุรีรัมย์\n\n"
                . "## อ่านเพิ่มเติม\n- [ประวัติวิทยาลัย](page.php?p=history)\n- [ปรัชญา วิสัยทัศน์ พันธกิจ](page.php?p=vision)\n- [ข้อมูลพื้นฐาน 9 ประการ](page.php?p=basic-info)",
            'admission' => "วิทยาลัยการอาชีพบุรีรัมย์เปิดรับสมัครนักเรียน นักศึกษา ระดับ ปวช. และ ปวส. ทั้งระบบปกติและระบบทวิภาคี\n\n"
                . "## ช่องทางการสมัคร\n- สมัครด้วยตนเอง ณ งานทะเบียน วิทยาลัยการอาชีพบุรีรัมย์\n- สมัครออนไลน์ที่ https://admission.vec.go.th\n\n"
                . "## สอบถามเพิ่มเติม\nงานทะเบียน โทร 044-613354 หรือ Facebook วิทยาลัยการอาชีพบุรีรัมย์ official",
            'director-message' => "[สารจากผู้อำนวยการฉบับเต็ม — แก้ไขได้จากระบบจัดการ › หน้าเว็บ]",
            'contact' => "วิทยาลัยการอาชีพบุรีรัมย์ ยินดีให้บริการและรับฟังความคิดเห็นจากทุกท่าน ส่งข้อความหรือแจ้งเรื่องร้องเรียนได้ที่ [แบบฟอร์มติดต่อ](contact.php)",
        ];
        $up = $db->prepare("UPDATE pages SET body = ? WHERE slug = ? AND body LIKE '[เนื้อหาหน้า %'");
        foreach ($body as $slug => $b) {
            $up->execute([$b, $slug]);
        }

        // ค่าตั้งค่าจากเว็บเดิม (ใส่เฉพาะที่ยังไม่ได้ตั้ง)
        $settings = [
            'director_name'  => 'นางสาวรัชญา คนธขจร',
            'director_photo' => 'assets/bric/director.png',
            'address'        => "เลขที่ 138 ถนนจิระ ตำบลในเมือง\nอำเภอเมือง จังหวัดบุรีรัมย์ 31000",
            'phone'          => '044-613354',
            'email'          => 'saraban@bric.ac.th',
            'facebook_url'   => 'https://www.facebook.com/bricfanpage',
            'apply_url'      => 'https://admission.vec.go.th',
            'about_image'    => 'assets/bric/history.jpg',
        ];
        $set = $db->prepare('INSERT IGNORE INTO settings (`key`, `value`) VALUES (?, ?)');
        foreach ($settings as $k => $v) {
            $set->execute([$k, $v]);
        }

        // ภาพสไลด์หน้าแรกจากเว็บเดิม
        $sl = $db->prepare('INSERT IGNORE INTO slides (title, image, link_url, sort, is_enabled, source_ref) VALUES (?,?,?,?,1,?)');
        $sl->execute(['เปิดรับสมัครนักเรียน นักศึกษา ประจำปีการศึกษา 2570', 'assets/bric/slide-admission-2570.jpg', 'https://admission.vec.go.th', 1, 'seed:admission-2570']);
        $sl->execute(['คิวอาร์โค้ดสมัครเรียนออนไลน์ วิทยาลัยการอาชีพบุรีรัมย์', 'assets/bric/slide-qr.png', 'https://admission.vec.go.th', 2, 'seed:admission-qr']);
    }
};
