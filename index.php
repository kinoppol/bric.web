<?php
/*
 * หน้าแรก — ตัวจริงอยู่ที่ app/entry/home.php
 * ไฟล์นี้ต้องอ่านได้บน PHP รุ่นเก่า เพื่อให้ preflight แจ้งสาเหตุ (เช่น PHP ต่ำกว่า 8.2) แทนหน้าขาว HTTP 500
 */
require __DIR__ . '/app/preflight.php';
require __DIR__ . '/app/entry/home.php';
