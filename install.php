<?php
/*
 * ตัวติดตั้ง — ตัวจริงอยู่ที่ app/entry/install.php
 * ไฟล์นี้ต้องอ่านได้บน PHP รุ่นเก่า เพื่อให้ preflight แจ้งสาเหตุ (เช่น PHP ต่ำกว่า 8.2) แทนหน้าขาว HTTP 500
 */
foreach (array('app/preflight.php', 'app/bootstrap.php', 'app/helpers.php', 'app/entry/install.php') as $bricF) {
    if (!is_file(__DIR__ . '/' . $bricF)) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        exit("ไม่พบไฟล์ " . $bricF . " — อัปโหลดไฟล์ขึ้นเซิร์ฟเวอร์ไม่ครบ\nให้อัปโหลดทุกไฟล์และโฟลเดอร์ (app/, admin/, assets/, migrations/) ใหม่ทั้งหมด หรือติดตั้งด้วย git clone / git pull");
    }
}
require __DIR__ . '/app/preflight.php';
require __DIR__ . '/app/entry/install.php';
