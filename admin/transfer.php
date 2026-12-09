<?php
declare(strict_types=1);

/*
 * ส่งออก / นำเข้าเนื้อหาเว็บไซต์ — ย้ายเนื้อหาทั้งหมด (ข่าว หน้าเว็บ เมนู เอกสาร บุคลากร ฯลฯ + ไฟล์ใน uploads/)
 * จากเครื่องที่เตรียมข้อมูลไว้ขึ้นเซิร์ฟเวอร์จริง (เฉพาะผู้ดูแลระบบ)
 * ไฟล์ใหญ่ได้ไม่จำกัด: เบราว์เซอร์แบ่งส่งทีละก้อน จึงไม่ติด upload_max_filesize / post_max_size
 */

require __DIR__ . '/_init.php';
$me = Auth::require('admin');
Csrf::verify();

$back   = url('admin/transfer.php');
$tmpDir = BASE_PATH . '/storage/tmp';
$bakDir = BASE_PATH . '/storage/backups';

function ct_ini_bytes(string $v): int
{
    $v = trim($v);
    $n = (int) $v;
    return match (strtolower(substr($v, -1))) { 'g' => $n << 30, 'm' => $n << 20, 'k' => $n << 10, default => $n };
}
/** ไฟล์ที่อัปโหลดค้างไว้รอยืนยัน */
function ct_pending(): ?string
{
    $t = $_SESSION['ct_token'] ?? '';
    $p = BASE_PATH . '/storage/tmp/import-' . $t . '.tar';
    return preg_match('~^[a-f0-9]{16}$~', $t) && is_file($p) ? $p : null;
}
function ct_json(array $d): never
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($d, JSON_UNESCAPED_UNICODE);
    exit;
}
function ct_clear(): void
{
    if ($p = ct_pending()) {
        @unlink($p);
    }
    unset($_SESSION['ct_token'], $_SESSION['ct_info']);
}

$chunk = max(262144, min(4 << 20, min(ct_ini_bytes((string) ini_get('upload_max_filesize')), ct_ini_bytes((string) ini_get('post_max_size'))) - 65536));

/* ดาวน์โหลดไฟล์สำรอง */
if (!is_post() && input('dl') !== '') {
    $name = basename(input('dl'));
    $path = $bakDir . '/' . $name;
    if (!preg_match('~^before-import-\d{8}-\d{6}\.tar$~', $name) || !is_file($path)) {
        abort(404);
    }
    header('Content-Type: application/x-tar');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
}

if (is_post()) {
    $act = input('act');
    if ($act === 'export') {
        session_write_close();
        ContentTransfer::streamExport(isset($_POST['with_files']), isset($_POST['with_messages']));
    }
    if (in_array($act, ['begin', 'chunk', 'done'], true)) {   // อัปโหลดแบบแบ่งก้อน (เรียกจาก JavaScript)
        if (!is_dir($tmpDir) && !@mkdir($tmpDir, 0775, true)) {
            ct_json(['ok' => false, 'error' => 'สร้างโฟลเดอร์ storage/tmp ไม่ได้ — ตรวจสิทธิ์เขียนของ storage/']);
        }
        if ($act === 'begin') {
            ct_clear();
            foreach (glob($tmpDir . '/import-*.tar') ?: [] as $old) {   // ไฟล์ค้างเกิน 1 วัน
                if (filemtime($old) < time() - 86400) {
                    @unlink($old);
                }
            }
            $_SESSION['ct_token'] = bin2hex(random_bytes(8));
            touch($tmpDir . '/import-' . $_SESSION['ct_token'] . '.tar');
            ct_json(['ok' => true]);
        }
        $path = ct_pending();
        if (!$path) {
            ct_json(['ok' => false, 'error' => 'ไม่พบไฟล์ที่กำลังอัปโหลด — เริ่มใหม่อีกครั้ง']);
        }
        if ($act === 'chunk') {
            clearstatcache();
            $have = filesize($path);
            $off  = (int) input('offset');
            $f    = $_FILES['blob'] ?? null;
            if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
                ct_json(['ok' => false, 'error' => 'ส่งข้อมูลไม่สำเร็จ (รหัส ' . ($f['error'] ?? '?') . ')']);
            }
            if ($off !== $have) {   // ก้อนซ้ำ/ข้าม → บอกตำแหน่งที่ถูกต้องให้ส่งต่อ
                ct_json(['ok' => true, 'size' => $have]);
            }
            file_put_contents($path, file_get_contents($f['tmp_name']), FILE_APPEND | LOCK_EX);
            clearstatcache();
            ct_json(['ok' => true, 'size' => filesize($path)]);
        }
        try {   // done
            $_SESSION['ct_info'] = ContentTransfer::inspect($path);
            ct_json(['ok' => true]);
        } catch (Throwable $ex) {
            ct_clear();
            ct_json(['ok' => false, 'error' => $ex->getMessage()]);
        }
    }
    if ($act === 'restore') {   // นำไฟล์สำรองกลับมาตรวจก่อนนำเข้า
        $name = basename(input('name'));
        $src = $bakDir . '/' . $name;
        if (preg_match('~^before-import-\d{8}-\d{6}\.tar$~', $name) && is_file($src)) {
            ct_clear();
            @mkdir($tmpDir, 0775, true);
            $_SESSION['ct_token'] = bin2hex(random_bytes(8));
            copy($src, $tmpDir . '/import-' . $_SESSION['ct_token'] . '.tar');
            try {
                $_SESSION['ct_info'] = ContentTransfer::inspect(ct_pending());
            } catch (Throwable $ex) {
                ct_clear();
                flash('err', $ex->getMessage());
            }
        }
        redirect($back);
    }
    if ($act === 'cancel') {
        ct_clear();
        flash('ok', 'ยกเลิกการนำเข้าแล้ว');
        redirect($back);
    }
    if ($act === 'apply') {
        $path = ct_pending();
        if (!$path) {
            flash('err', 'ไม่พบไฟล์ที่อัปโหลด — อัปโหลดใหม่อีกครั้ง');
            redirect($back);
        }
        if (input('confirm') !== 'IMPORT') {
            flash('err', 'พิมพ์ IMPORT เพื่อยืนยันการนำเข้า');
            redirect($back);
        }
        try {
            $r = ContentTransfer::import($path, (int) $me['id'], isset($_POST['with_files']));
            ct_clear();
            $lines = array_map(fn($t, $n) => '✔ ' . (ContentTransfer::TABLES[$t] ?? $t) . ' ' . number_format($n) . ' รายการ', array_keys($r['tables']), $r['tables']);
            flash('ok', 'นำเข้าเนื้อหาสำเร็จ' . "\n" . implode("\n", $lines)
                . "\n✔ การตั้งค่า " . $r['settings'] . ' รายการ · ไฟล์ใหม่ ' . number_format($r['files']) . ' ไฟล์'
                . ($r['skipped'] ? ' (ข้ามไฟล์ที่ไม่อนุญาต ' . $r['skipped'] . ')' : '')
                . "\nสำรองเนื้อหาเดิมไว้ที่ " . $r['backup']);
        } catch (Throwable $ex) {
            flash('err', $ex->getMessage());
        }
        redirect($back);
    }
    redirect($back);
}

/* ------------------------------ แสดงผล ------------------------------ */
$counts = [];
foreach (ContentTransfer::TABLES as $t => $label) {
    try {
        $counts[$t] = (int) Database::value('SELECT COUNT(*) FROM `' . $t . '`');
    } catch (Throwable) {
    }
}
$files = ContentTransfer::uploadFiles();
$fileBytes = array_sum(array_map('filesize', $files));
$pending = ct_pending() ? ($_SESSION['ct_info'] ?? null) : null;
$backups = array_reverse(glob($bakDir . '/before-import-*.tar') ?: []);
$mb = fn(int $b) => number_format($b / 1048576, 1) . ' MB';

admin_header('ส่งออก / นำเข้าเนื้อหา', 'transfer', 'ผู้ดูแลระบบ › ส่งออก / นำเข้าเนื้อหา');
?>
<div class="head">
  <div><h1>ส่งออก / นำเข้าเนื้อหา</h1>
    <p>ย้ายเนื้อหาทั้งหมดจากเครื่องที่เตรียมไว้ขึ้นเซิร์ฟเวอร์จริง: ส่งออกเป็นไฟล์ .tar ที่นี่ แล้วนำเข้าที่เมนูเดียวกันบนเซิร์ฟเวอร์จริง</p></div>
</div>

<?php if ($pending): $m = $pending['meta']; ?>
<section class="card ct-review">
  <h2>ตรวจไฟล์ก่อนนำเข้า</h2>
  <p class="small mute" style="margin-top:0">ส่งออกจาก <b><?= e($m['site'] ?? '') ?></b> (<?= e($m['source'] ?? '') ?>) เมื่อ <?= e(thai_date($m['created_at'] ?? '', 'time')) ?></p>
  <?php if ($pending['missing']): ?>
    <div class="msg err" style="display:block">ฐานข้อมูลของเซิร์ฟเวอร์นี้ยังเก่ากว่าต้นทาง (ขาด <?= e(implode(', ', $pending['missing'])) ?>) — ไปที่ <a href="<?= e(url('admin/update.php')) ?>">อัปเดตระบบ</a> หรือ <a href="<?= e(url('admin/migrations.php')) ?>">Migrations</a> ก่อน แล้วอัปโหลดใหม่</div>
  <?php endif; ?>
  <div class="tw"><table><thead><tr><th>ข้อมูล</th><th class="r">ในไฟล์</th><th class="r">ในเว็บนี้ตอนนี้</th></tr></thead><tbody>
    <?php foreach ($pending['counts'] as $t => $n): ?>
      <tr><td><?= e(ContentTransfer::TABLES[$t]) ?></td><td class="r"><b><?= number_format($n) ?></b></td><td class="r mute"><?= number_format($counts[$t] ?? 0) ?></td></tr>
    <?php endforeach; ?>
    <tr><td>การตั้งค่าเว็บไซต์</td><td class="r"><b><?= (int) $m['settings_count'] ?></b></td><td class="r mute">เขียนทับเฉพาะรายการที่มีในไฟล์</td></tr>
    <tr><td>ไฟล์ใน uploads/</td><td class="r"><b><?= number_format($pending['files']) ?></b> <span class="small mute">(<?= e($mb($pending['bytes'])) ?>)</span></td><td class="r mute"><?= number_format(count($files)) ?></td></tr>
  </tbody></table></div>
  <?php if (!$pending['missing']): ?>
  <form method="post" class="ct-apply" data-ct-apply><?= Csrf::field() ?><input type="hidden" name="act" value="apply">
    <div class="msg warn" style="display:block">ข้อมูลทุกประเภทในตารางด้านบนจะ<b>ถูกแทนที่ทั้งหมด</b>ด้วยข้อมูลในไฟล์ · ผู้ใช้และรหัสผ่านของเว็บนี้ไม่เปลี่ยน · ระบบจะสำรองเนื้อหาเดิมไว้ก่อนอัตโนมัติ</div>
    <label class="chk"><input type="checkbox" name="with_files" checked> นำเข้าไฟล์ใน uploads/ ด้วย (ไฟล์ที่มีอยู่แล้วและขนาดเท่ากันจะข้าม)</label>
    <label class="f" for="ct-confirm">พิมพ์ <code>IMPORT</code> เพื่อยืนยัน</label>
    <input id="ct-confirm" name="confirm" autocomplete="off" required pattern="IMPORT" style="max-width:220px">
    <div class="quick"><button class="btn" type="submit">นำเข้าเนื้อหา</button><button class="btn ghost" type="submit" form="ct-cancel">ยกเลิก</button></div>
  </form>
  <?php else: ?>
  <div class="quick"><button class="btn ghost" type="submit" form="ct-cancel">ยกเลิก</button></div>
  <?php endif; ?>
  <form method="post" id="ct-cancel"><?= Csrf::field() ?><input type="hidden" name="act" value="cancel"></form>
</section>
<?php endif; ?>

<div class="cols">
  <div class="wide">
    <section class="card">
      <h2>1. ส่งออกเนื้อหา</h2>
      <p class="hint" style="margin-top:0">ดาวน์โหลดไฟล์ .tar ที่มีข้อมูลทั้งหมดในตารางด้านล่าง และรูป/เอกสาร <?= number_format(count($files)) ?> ไฟล์ (<?= e($mb($fileBytes)) ?>)
        · ไม่รวมผู้ใช้/รหัสผ่าน คีย์ AI และ token Facebook</p>
      <form method="post"><?= Csrf::field() ?><input type="hidden" name="act" value="export">
        <label class="chk"><input type="checkbox" name="with_files" checked> รวมไฟล์ใน uploads/ (รูปข่าว เอกสาร ไฟล์จากเว็บเดิม)</label>
        <label class="chk"><input type="checkbox" name="with_messages"> รวมข้อความ/เรื่องร้องเรียน (มีข้อมูลส่วนบุคคลของผู้แจ้ง)</label>
        <div class="quick"><button class="btn" type="submit"><?= icon('imp', 18) ?> ดาวน์โหลดไฟล์ส่งออก</button></div>
      </form>
      <div class="tw" style="margin-top:14px"><table><tbody>
        <?php foreach (ContentTransfer::TABLES as $t => $label): ?>
          <tr><td><?= e($label) ?><?= in_array($t, ContentTransfer::OPTIONAL, true) ? ' <span class="small mute">(เลือกได้)</span>' : '' ?></td><td class="r"><?= number_format($counts[$t] ?? 0) ?></td></tr>
        <?php endforeach; ?>
      </tbody></table></div>
    </section>

    <section class="card">
      <h2>2. นำเข้าเนื้อหา (ทำที่เซิร์ฟเวอร์จริง)</h2>
      <p class="hint" style="margin-top:0">เลือกไฟล์ .tar ที่ส่งออกมา · ไฟล์ใหญ่ได้ไม่จำกัด ระบบแบ่งส่งทีละ <?= e($mb($chunk)) ?> · หลังอัปโหลดจะให้ตรวจรายการก่อนยืนยัน</p>
      <form id="ct-up" onsubmit="return false">
        <label class="f" for="ct-file">ไฟล์ส่งออก (.tar)</label>
        <input id="ct-file" type="file" accept=".tar,application/x-tar" required>
        <div class="quick"><button class="btn" type="submit" id="ct-go">อัปโหลดและตรวจไฟล์</button></div>
        <div id="ct-prog" hidden style="margin-top:12px">
          <div class="upd-bar"><span id="ct-bar"></span></div>
          <div class="small" id="ct-txt" role="status" aria-live="polite"></div>
        </div>
      </form>
    </section>
  </div>
  <aside class="narrow">
    <section class="card">
      <h2>ขั้นตอนย้ายขึ้นเซิร์ฟเวอร์จริง</h2>
      <ol class="small" style="margin:0;padding-left:18px;line-height:1.9">
        <li>ติดตั้งเว็บบนเซิร์ฟเวอร์จริง (git clone + install.php)</li>
        <li>เครื่องนี้: กด <b>ดาวน์โหลดไฟล์ส่งออก</b></li>
        <li>เซิร์ฟเวอร์จริง: เข้าเมนูนี้ เลือกไฟล์ แล้วกด <b>อัปโหลดและตรวจไฟล์</b></li>
        <li>ตรวจจำนวนรายการ พิมพ์ IMPORT แล้วกด <b>นำเข้าเนื้อหา</b></li>
      </ol>
    </section>
    <section class="tbl"><div class="ttl">สำรองก่อนนำเข้า</div>
      <div class="tw"><table><tbody>
        <?php if (!$backups): ?><tr><td class="empty">ยังไม่มี — ระบบสร้างให้อัตโนมัติทุกครั้งที่นำเข้า</td></tr><?php endif; ?>
        <?php foreach (array_slice($backups, 0, 8) as $b): $bn = basename($b); ?>
          <tr><td><div class="small"><?= e(preg_replace('~^before-import-(\d{4})(\d\d)(\d\d)-(\d\d)(\d\d).*$~', '$3/$2/$1 $4:$5', $bn)) ?> · <?= e($mb((int) filesize($b))) ?></div>
            <a class="small" href="<?= e(url('admin/transfer.php', ['dl' => $bn])) ?>">ดาวน์โหลด</a>
            <form method="post" style="display:inline"><?= Csrf::field() ?><input type="hidden" name="act" value="restore"><input type="hidden" name="name" value="<?= e($bn) ?>">
              · <button class="linkbtn small" type="submit">นำกลับมาใช้</button></form></td></tr>
        <?php endforeach; ?>
      </tbody></table></div></section>
  </aside>
</div>
<script>
(function () {
  var form = document.getElementById('ct-up'), input = document.getElementById('ct-file'), go = document.getElementById('ct-go');
  var prog = document.getElementById('ct-prog'), bar = document.getElementById('ct-bar'), txt = document.getElementById('ct-txt');
  var endpoint = <?= json_encode($back) ?>, csrf = <?= json_encode(Csrf::token()) ?>, CHUNK = <?= (int) $chunk ?>;
  var busy = false;
  window.addEventListener('beforeunload', function (e) { if (busy) { e.preventDefault(); e.returnValue = ''; } });
  document.querySelectorAll('[data-ct-apply]').forEach(function (f) {
    f.addEventListener('submit', function () {
      var b = f.querySelector('button[type=submit]'); b.disabled = true; b.textContent = 'กำลังนำเข้า… อย่าปิดหน้านี้';
    });
  });
  function post(data, blob) {
    var fd = new FormData(); fd.append('_csrf', csrf);
    Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
    if (blob) fd.append('blob', blob, 'chunk');
    return fetch(endpoint, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) {
      if (!r.ok) throw new Error('เซิร์ฟเวอร์ตอบกลับ HTTP ' + r.status);
      return r.json();
    }).then(function (d) { if (!d.ok) throw new Error(d.error || 'เกิดข้อผิดพลาด'); return d; });
  }
  function mb(b) { return (b / 1048576).toFixed(1) + ' MB'; }
  form.addEventListener('submit', function () {
    var file = input.files[0];
    if (!file || busy) return;
    if (!/\.tar$/i.test(file.name)) { alert('เลือกไฟล์ .tar ที่ส่งออกจากระบบนี้'); return; }
    busy = true; go.disabled = true; prog.hidden = false; bar.style.width = '2%';
    var t0 = Date.now(), retries = 0;
    txt.textContent = 'กำลังเริ่ม…';
    post({ act: 'begin' }).then(function () { send(0); }).catch(fail);
    function send(off) {
      if (off >= file.size) {
        txt.textContent = 'อัปโหลดครบแล้ว — กำลังตรวจไฟล์…';
        return post({ act: 'done' }).then(function () { busy = false; location.replace(endpoint); }).catch(fail);
      }
      post({ act: 'chunk', offset: off }, file.slice(off, off + CHUNK)).then(function (d) {
        retries = 0;
        var pct = d.size / file.size, sec = (Date.now() - t0) / 1000;
        bar.style.width = Math.max(2, Math.round(pct * 100)) + '%';
        txt.textContent = 'อัปโหลดแล้ว ' + mb(d.size) + ' จาก ' + mb(file.size) + ' (' + Math.round(pct * 100) + '%)'
          + (pct > 0.03 ? ' · เหลือประมาณ ' + Math.max(1, Math.round(sec / pct - sec)) + ' วินาที' : '');
        send(d.size);
      }).catch(function (e) {
        if (++retries <= 3) { txt.textContent = e.message + ' — ลองใหม่ (' + retries + '/3)…'; setTimeout(function () { send(off); }, 2000); }
        else fail(e);
      });
    }
  });
  function fail(e) { busy = false; go.disabled = false; bar.style.width = '100%'; bar.style.background = 'var(--bad)'; txt.textContent = 'ไม่สำเร็จ: ' + e.message; }
})();
</script>
<?php admin_footer();
