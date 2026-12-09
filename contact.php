<?php
declare(strict_types=1);

/* ติดต่อวิทยาลัย / ร้องเรียน / แจ้งเบาะแสการทุจริต + ติดตามสถานะด้วยรหัสติดตามเรื่อง
   ข้อความทั้งหมดเข้าระบบจัดการ › กล่องข้อความ */

require __DIR__ . '/app/bootstrap.php';

$kind  = array_key_exists(input('t'), MESSAGE_KINDS) ? input('t') : 'contact';
$track = input('track') !== '';
$to    = input('to');
$toUnit = $to !== '' ? Database::one('SELECT name, kind FROM units WHERE slug = ? AND is_active = 1', [$to]) : null;
$errors = [];
$old    = ['name' => '', 'email' => '', 'phone' => '', 'subject' => $toUnit ? 'ถึง' . unit_title($toUnit) . ': ' : '', 'body' => '', 'anon' => ''];

if (is_post() && input('_act') === 'send') {
    Csrf::verify();
    $kind = array_key_exists(input('kind'), MESSAGE_KINDS) ? input('kind') : 'contact';
    foreach (['name', 'email', 'phone', 'subject', 'body'] as $k) {
        $old[$k] = trim((string) input($k));
    }
    $anon = $kind !== 'contact' && input('anon') === '1';
    $old['anon'] = $anon ? '1' : '';
    $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);

    if (input('website') !== '') {                       // ช่องดักบอท (ผู้ใช้จริงมองไม่เห็น)
        $errors[] = 'ไม่สามารถส่งข้อความได้';
    }
    if (!$anon && mb_strlen($old['name']) < 2) {
        $errors[] = 'กรุณากรอกชื่อ–นามสกุล';
    }
    if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'รูปแบบอีเมลไม่ถูกต้อง';
    }
    if (!$anon && $old['email'] === '' && $old['phone'] === '') {
        $errors[] = 'กรุณากรอกอีเมลหรือเบอร์โทรศัพท์อย่างน้อยหนึ่งช่อง เพื่อให้วิทยาลัยติดต่อกลับได้';
    }
    if (mb_strlen($old['subject']) < 3) {
        $errors[] = 'กรุณากรอกหัวเรื่อง';
    }
    if (mb_strlen($old['body']) < 10) {
        $errors[] = 'กรุณากรอกรายละเอียดอย่างน้อย 10 ตัวอักษร';
    }
    $recent = (int) Database::value('SELECT COUNT(*) FROM messages WHERE ip = ? AND created_at > (NOW() - INTERVAL 1 HOUR)', [$ip]);
    if ($recent >= 5) {
        $errors[] = 'ส่งข้อความบ่อยเกินไป กรุณารอสักครู่แล้วลองใหม่';
    }

    if (!$errors) {
        $alpha = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $code = '';
            for ($i = 0; $i < 10; $i++) {
                $code .= $alpha[random_int(0, strlen($alpha) - 1)];
            }
        } while (Database::value('SELECT 1 FROM messages WHERE tracking = ?', [$code]));
        Database::insert('messages', [
            'kind'         => $kind,
            'name'         => $anon ? '' : mb_substr($old['name'], 0, 160),
            'email'        => $anon ? '' : mb_substr($old['email'], 0, 160),
            'phone'        => $anon ? '' : mb_substr($old['phone'], 0, 60),
            'subject'      => mb_substr($old['subject'], 0, 255),
            'body'         => mb_substr($old['body'], 0, 10000),
            'is_anonymous' => $anon ? 1 : 0,
            'status'       => 'new',
            'ip'           => $ip,
            'tracking'     => $code,
        ]);
        // แจ้งเตือนทางอีเมล (ถ้าตั้งค่าไว้และเซิร์ฟเวอร์ส่งอีเมลได้)
        $notify = Settings::get('contact_notify');
        if ($notify !== '' && filter_var($notify, FILTER_VALIDATE_EMAIL) && function_exists('mail')) {
            $subj = '=?UTF-8?B?' . base64_encode('[' . MESSAGE_KINDS[$kind][0] . '] ' . $old['subject']) . '?=';
            @mail($notify, $subj, "มีข้อความใหม่จากเว็บไซต์ (รหัส $code)\n\n" . abs_url('admin/messages.php'),
                "Content-Type: text/plain; charset=UTF-8\r\n");
        }
        $_SESSION['_sent'] = ['code' => $code, 'kind' => $kind];
        redirect(url('contact.php', ['t' => $kind, 'sent' => 1]));
    }
}

$sent = input('sent') && !empty($_SESSION['_sent']) ? $_SESSION['_sent'] : null;
if ($sent) {
    unset($_SESSION['_sent']);
}

// ติดตามสถานะ
$found = null;
$code  = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', input('code')));
if ($track && $code !== '') {
    $found = Database::one('SELECT kind, subject, status, note, created_at, updated_at FROM messages WHERE tracking = ?', [$code]) ?: false;
}

$heading    = $track ? 'ติดตามสถานะเรื่อง' : MESSAGE_KINDS[$kind][0];
$pageTitle  = $heading;
$nav        = $track ? 'contact.php?track=1' : ($kind === 'contact' ? 'contact.php' : 'contact.php?t=' . $kind);
$popupWhere = 'site';
require BASE_PATH . '/app/views/header.php';
page_hero($heading, [['ติดต่อเรา', url('contact.php')], [$heading, null]], $track ? 'กรอกรหัสติดตามเรื่องที่ได้รับหลังส่งข้อความ' : MESSAGE_KINDS[$kind][1]);
$phone = Settings::get('phone');
$map   = Settings::get('map_embed_url');
?>
<div class="wrap pg">
  <div class="pg-main">
    <div class="form-tabs">
      <?php foreach (MESSAGE_KINDS as $k => [$label, $desc]): ?>
        <a class="form-tab" href="<?= e(url('contact.php', ['t' => $k === 'contact' ? null : $k])) ?>"<?= !$track && $kind === $k ? ' aria-current="page"' : '' ?>><b><?= e($label) ?></b><span><?= e($desc) ?></span></a>
      <?php endforeach; ?>
      <a class="form-tab" href="<?= e(url('contact.php', ['track' => 1])) ?>"<?= $track ? ' aria-current="page"' : '' ?>><b>ติดตามสถานะเรื่อง</b><span>ตรวจสอบความคืบหน้าด้วยรหัสติดตามเรื่อง</span></a>
    </div>

    <?php if ($track): ?>
      <div class="fbox">
        <form method="get" class="track-box">
          <input type="hidden" name="track" value="1">
          <label for="code" class="sr">รหัสติดตามเรื่อง</label>
          <input class="fin" id="code" name="code" value="<?= e($code) ?>" placeholder="รหัสติดตามเรื่อง 10 หลัก" maxlength="16" autocomplete="off" style="text-transform:uppercase;letter-spacing:.1em">
          <button class="btn-main" type="submit">ตรวจสอบ</button>
        </form>
        <?php if ($found === false): ?>
          <div class="fmsg err track-res">ไม่พบเรื่องที่ตรงกับรหัส <?= e($code) ?> — กรุณาตรวจสอบอีกครั้ง</div>
        <?php elseif ($found): [$sl, $sbg, $sfg] = message_state($found['status']); ?>
          <div class="track-res box">
            <p style="margin:0 0 6px"><span class="tag" style="--t:<?= e($sfg) ?>"><?= e($sl) ?></span> <span class="small" style="color:var(--mute)"><?= e(MESSAGE_KINDS[$found['kind']][0] ?? '') ?></span></p>
            <h3 style="margin:6px 0"><?= e($found['subject']) ?></h3>
            <p class="small" style="color:var(--mute);margin:0">ส่งเมื่อ <?= e(thai_date($found['created_at'], 'long')) ?> · ปรับปรุงล่าสุด <?= e(thai_date($found['updated_at'], 'long')) ?></p>
            <?php if (trim((string) $found['note']) !== ''): ?><div class="prose" style="font-size:1rem;margin-top:14px;padding:14px 16px;border-radius:12px;background:var(--cream)"><b>ผลการดำเนินการ:</b><br><?= nl2br(e($found['note']), false) ?></div><?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <?php if ($sent): ?>
        <div class="fmsg ok" role="status">ได้รับ<?= e(MESSAGE_KINDS[$sent['kind']][0] ?? 'ข้อความ') ?>เรียบร้อยแล้ว — รหัสติดตามเรื่องของท่านคือ
          <b style="font-size:1.25rem;letter-spacing:.1em"><?= e($sent['code']) ?></b><br>
          <span class="small">กรุณาจดรหัสนี้ไว้ เพื่อใช้<a href="<?= e(url('contact.php', ['track' => 1, 'code' => $sent['code']])) ?>">ติดตามสถานะเรื่อง</a></span></div>
      <?php endif; ?>
      <?php if ($errors): ?><div class="fmsg err" role="alert"><?= implode('<br>', array_map('e', $errors)) ?></div><?php endif; ?>
      <?php if ($kind !== 'contact' && ($intro = Settings::get('contact_intro')) !== ''): ?><div class="box" style="margin-bottom:18px;color:var(--mute)"><?= nl2br(e($intro), false) ?></div><?php endif; ?>
      <form class="fbox" method="post" action="<?= e(url('contact.php', ['t' => $kind === 'contact' ? null : $kind])) ?>" novalidate>
        <?= Csrf::field() ?>
        <input type="hidden" name="_act" value="send"><input type="hidden" name="kind" value="<?= e($kind) ?>">
        <div class="hp" aria-hidden="true"><label>เว็บไซต์ <input name="website" tabindex="-1" autocomplete="off"></label></div>
        <?php if ($kind !== 'contact'): ?>
          <label class="fchk"><input type="checkbox" name="anon" value="1" id="anon"<?= $old['anon'] ? ' checked' : '' ?>> <span><b>ไม่ประสงค์ออกนาม</b> — ไม่ต้องกรอกชื่อและช่องทางติดต่อ (ติดตามผลได้ด้วยรหัสติดตามเรื่อง)</span></label>
        <?php endif; ?>
        <div class="fgrid" id="who">
          <div><label class="fl" for="f-name">ชื่อ–นามสกุล</label><input class="fin" id="f-name" name="name" value="<?= e($old['name']) ?>" maxlength="160" autocomplete="name"></div>
          <div><label class="fl" for="f-phone">โทรศัพท์</label><input class="fin" id="f-phone" name="phone" value="<?= e($old['phone']) ?>" maxlength="60" autocomplete="tel" inputmode="tel"></div>
          <div class="full"><label class="fl" for="f-email">อีเมล <span class="opt">(ไม่บังคับ หากกรอกเบอร์โทรแล้ว)</span></label><input class="fin" id="f-email" type="email" name="email" value="<?= e($old['email']) ?>" maxlength="160" autocomplete="email"></div>
        </div>
        <label class="fl" for="f-subject">หัวเรื่อง</label><input class="fin" id="f-subject" name="subject" value="<?= e($old['subject']) ?>" maxlength="255" required>
        <label class="fl" for="f-body">รายละเอียด<?= $kind === 'corruption' ? ' <span class="opt">(ระบุบุคคล หน่วยงาน วัน เวลา สถานที่ และพฤติการณ์ เท่าที่ทราบ)</span>' : '' ?></label>
        <textarea class="fin" id="f-body" name="body" maxlength="10000" required><?= e($old['body']) ?></textarea>
        <p class="small" style="color:var(--mute);margin:12px 0 0">ข้อมูลส่วนบุคคลของท่านจะใช้เพื่อการติดต่อกลับและดำเนินการตามเรื่องนี้เท่านั้น ตาม<a href="<?= e(page_url('privacy')) ?>">นโยบายคุ้มครองข้อมูลส่วนบุคคล</a></p>
        <p style="margin:18px 0 0"><button class="btn-main" type="submit">ส่ง<?= e(MESSAGE_KINDS[$kind][0]) ?></button></p>
      </form>
      <script>
      (function () { var c = document.getElementById('anon'), w = document.getElementById('who');
        if (!c || !w) return; var f = function () { w.hidden = c.checked; }; c.addEventListener('change', f); f(); })();
      </script>
    <?php endif; ?>
    <?php if ($map): ?><iframe class="map-big" src="<?= e($map) ?>" title="แผนที่ <?= e(Settings::get('site_name')) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe><?php endif; ?>
  </div>
  <aside class="pg-side">
    <div class="contact-cards">
      <div class="ccard"><span class="ic"><?= icon3d('c-pin', 34) ?></span>
        <div><b>ที่ตั้ง</b><span><?= nl2br(e(Settings::get('address', '[ที่อยู่วิทยาลัย]')), false) ?></span></div></div>
      <?php if ($phone): ?><div class="ccard"><span class="ic"><?= icon3d('phone', 34) ?></span>
        <div><b>โทรศัพท์</b><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $phone)) ?>"><?= e($phone) ?></a><?php if ($fx = Settings::get('fax')): ?><br><span>โทรสาร <?= e($fx) ?></span><?php endif; ?></div></div><?php endif; ?>
      <?php if ($em = Settings::get('email')): ?><div class="ccard"><span class="ic"><?= icon3d('c-mail', 34) ?></span>
        <div><b>อีเมล</b><a href="mailto:<?= e($em) ?>"><?= e($em) ?></a></div></div><?php endif; ?>
      <?php if ($h = Settings::get('office_hours')): ?><div class="ccard"><span class="ic"><?= icon3d('c-clock', 34) ?></span>
        <div><b>เวลาทำการ</b><span><?= e($h) ?></span></div></div><?php endif; ?>
      <?php if ($fb = Settings::get('facebook_url')): ?><div class="ccard"><span class="ic"><?= icon3d('c-globe', 34) ?></span>
        <div><b>Facebook</b><a href="<?= e($fb) ?>" target="_blank" rel="noopener">เพจวิทยาลัย ↗</a></div></div><?php endif; ?>
    </div>
  </aside>
</div>
<?php require BASE_PATH . '/app/views/footer.php';
