<?php
declare(strict_types=1);

/**
 * หน้าที่นำเข้าจากเว็บเดิมซึ่งมีตาราง (ข้อมูลงบประมาณ สถานประกอบการ ประวัติ ฯลฯ) เคยถูกแปลงเป็นข้อความทีละช่อง
 * นำเข้าซ้ำด้วยตัวแปลงที่เก็บตารางไว้ — แทนที่เฉพาะหน้าที่ข้อความยังตรงกับต้นฉบับ (ผู้ดูแลไม่ได้แก้ไข)
 * ถ้าเว็บเดิมเปิดไม่ได้ จะข้ามหน้านั้นไป (นำเข้าเองได้ภายหลังจากเมนู นำเข้าจากเว็บเดิม)
 */
return new class {
    public string $description = 'แสดงตารางในหน้าที่นำเข้าจากเว็บเดิม (นำเข้าซ้ำเฉพาะหน้าที่ยังไม่ได้แก้ไข)';

    public function up(PDO $db): void
    {
        foreach (['Settings', 'LegacySite'] as $cls) {
            if (!class_exists($cls)) {
                require_once BASE_PATH . '/app/' . $cls . '.php';
            }
        }
        $pages = $db->query("SELECT id, source_ref FROM pages WHERE source_ref LIKE 'page:%'")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($pages as $p) {
            try {
                LegacySite::refreshPage((int) $p['id'], substr((string) $p['source_ref'], 5));
            } catch (Throwable) {
                // เว็บเดิมล่ม/หน้าถูกลบ — คงเนื้อหาเดิมไว้
            }
        }
    }

    public function down(PDO $db): void
    {
        // ไม่ย้อนกลับ: เนื้อหาเดิมเป็นข้อความเดียวกันที่ไม่มีโครงตาราง
    }
};
