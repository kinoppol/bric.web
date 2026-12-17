<?php
declare(strict_types=1);

/*
 * อัปเดตระบบจาก git — ตรวจอัปเดต / อัปเดตตอนนี้ (เฉพาะผู้ดูแลระบบ)
 * ทำทีละขั้นผ่าน JavaScript (ดึงข้อมูล → ติดตั้งโค้ด → ปรับฐานข้อมูล) เพื่อแสดงความคืบหน้าจริงบนหน้าจอ
 * ถ้าปิด JavaScript ฟอร์มจะส่งแบบปกติและทำทุกขั้นในคำขอเดียว
 */

require __DIR__ . '/_init.php';
$me = Auth::require('admin');
Csrf::verify();

$upd = new SelfUpdate();
$back = url('admin/update.php');

/** ทำหนึ่งขั้นของการตรวจ/อัปเดต @return array{ok:bool, msg?:string, error?:string, output?:string} */
function update_step(SelfUpdate $upd, string $step, array $me): array
{
    switch ($step) {
        case 'check':
            $r = without_session(fn() => $upd->check());
            $_SESSION['upd_result'] = $r['ok']
                ? ['type' => 'check', 'ok' => true, 'commits' => $r['commits']]
                : ['type' => 'check', 'ok' => false, 'error' => $r['error'], 'output' => $r['output'] ?? ''];
            return $r['ok'] ? ['ok' => true, 'msg' => $r['commits'] ? 'พบรุ่นใหม่ ' . count($r['commits']) . ' รายการ' : 'ใช้รุ่นล่าสุดอยู่แล้ว'] : $r;
        case 'fetch':
            [$r, $c] = without_session(function () use ($upd) {
                $r = $upd->fetch();
                return [$r, $r['ok'] ? $upd->check() : null];   // fetch ซ้ำเร็วมาก (ไม่มีข้อมูลใหม่) แล้วนับ commit
            });
            $_SESSION['upd_run'] = ['output' => $r['output']];
            if ($r['ok']) {
                $n = $c['ok'] ? count($c['commits']) : 0;
                $_SESSION['upd_run']['count'] = $n;
                return ['ok' => true, 'msg' => $n ? 'รุ่นใหม่ ' . $n . ' รายการ' : 'ไม่มีรุ่นใหม่ (ติดตั้งซ้ำรุ่นเดิม)'];
            }
            return update_fail($upd, $me, $r['error'], $r['output']);
        case 'reset':
            $r = without_session(fn() => $upd->reset());
            $_SESSION['upd_run'] = ['from' => $r['from'], 'to' => $r['to'], 'output' => ($_SESSION['upd_run']['output'] ?? '') . $r['output']] + ($_SESSION['upd_run'] ?? []);
            return $r['ok'] ? ['ok' => true, 'msg' => $r['from'] . ' → ' . $r['to']] : update_fail($upd, $me, $r['error'], $r['output']);
        case 'migrate':
            $res = without_session(fn() => (new Migrator(Database::pdo(), BASE_PATH . '/migrations', $me['username']))->migrate());
            $_SESSION['upd_run']['migrated'] = $res['ran'];
            if (!$res['ok']) {
                return update_fail($upd, $me, 'โค้ดอัปเดตแล้ว แต่ปรับฐานข้อมูลไม่สำเร็จ: ' . $res['error'] . ' — ไปที่เมนู Migrations', '');
            }
            return ['ok' => true, 'msg' => $res['ran'] ? 'ปรับแล้ว ' . count($res['ran']) . ' รายการ' : 'ไม่มีรายการที่ต้องปรับ'];
        case 'finish':
            $run = $_SESSION['upd_run'] ?? [];
            $upd->log(['user' => $me['username'], 'ok' => true, 'from' => $run['from'] ?? '', 'to' => $run['to'] ?? '', 'migrated' => $run['migrated'] ?? []]);
            $_SESSION['upd_result'] = ['type' => 'run', 'ok' => true] + $run;
            unset($_SESSION['upd_run']);
            return ['ok' => true, 'msg' => 'เสร็จสิ้น'];
    }
    return ['ok' => false, 'error' => 'ไม่รู้จักขั้นตอนนี้'];
}

/** ปล่อย session ระหว่างรัน git/migration (แท็บอื่นของผู้ดูแลจะได้ไม่ค้าง) แล้วเปิดกลับมาเพื่อเก็บผล */
function without_session(callable $fn)
{
    session_write_close();
    try {
        return $fn();
    } finally {
        session_start();
    }
}

function update_fail(SelfUpdate $upd, array $me, string $error, string $output): array
{
    $run = $_SESSION['upd_run'] ?? [];
    $upd->log(['user' => $me['username'], 'ok' => false, 'error' => $error, 'from' => $run['from'] ?? '', 'to' => $run['to'] ?? '']);
    $_SESSION['upd_result'] = ['type' => 'run', 'ok' => false, 'error' => $error, 'output' => trim(($run['output'] ?? '') . "\n" . $output)];
    unset($_SESSION['upd_run']);
    return ['ok' => false, 'error' => $error, 'output' => $output];
}

if (is_post()) {
    @set_time_limit(300);
    $act = input('act');
    if ($why = $upd->unavailable()) {
        if ($act === 'step') {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => $why], JSON_UNESCAPED_UNICODE);
            exit;
        }
        flash('err', $why);
        redirect($back);
    }
    // ทีละคำขอเท่านั้น — กันสองแท็บ/สองคนรัน git พร้อมกัน (ล็อกปล่อยเองเมื่อจบคำขอ)
    if (in_array($act, ['step', 'check', 'run'], true) && !($lock = $upd->lock())) {
        $busyMsg = 'มีการตรวจหรืออัปเดตอื่นกำลังทำงานอยู่ กรุณารอสักครู่แล้วลองใหม่';
        if ($act === 'step') {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => $busyMsg], JSON_UNESCAPED_UNICODE);
            exit;
        }
        flash('err', $busyMsg);
        redirect($back);
    }
    if ($act === 'step') {   // เรียกจาก JavaScript ทีละขั้น
        header('Content-Type: application/json; charset=utf-8');
        $step = input('step');
        $r = in_array($step, ['check', 'fetch', 'reset', 'migrate', 'finish'], true) ? update_step($upd, $step, $me) : ['ok' => false, 'error' => 'ไม่รู้จักขั้นตอนนี้'];
        echo json_encode($r, JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($act === 'check') {   // ไม่มี JavaScript
        update_step($upd, 'check', $me);
    } elseif ($act === 'run') {
        foreach (['fetch', 'reset', 'migrate', 'finish'] as $s) {
            if (!update_step($upd, $s, $me)['ok']) {
                break;
            }
        }
    }
    redirect($back);
}

/* ------------------------------ แสดงผล ------------------------------ */
$why    = $upd->unavailable();
$status = $why ? null : $upd->status();
$perm   = $why ? null : $upd->permissionProblem();
$result = $_SESSION['upd_result'] ?? null;
unset($_SESSION['upd_result']);
$hist = $upd->history();

admin_header('อัปเดตระบบ', 'update', 'ผู้ดูแลระบบ › อัปเดตระบบ');
?>
<div class="head">
  <div><h1>อัปเดตระบบ</h1>
    <p>ดึงโค้ดรุ่นล่าสุดจาก git แล้วปรับฐานข้อมูลให้อัตโนมัติ · ข้อมูล รูป และการตั้งค่า (config/, storage/, uploads/) ไม่ถูกแตะต้อง</p></div>
</div>

<?php if ($why): ?>
  <div class="msg warn">ใช้ปุ่มอัปเดตจากหน้าเว็บไม่ได้: <?= e($why) ?></div>
  <section class="card"><h2>อัปเดตด้วยคำสั่งบนเซิร์ฟเวอร์</h2>
    <pre class="upd-pre">cd <?= e(BASE_PATH) ?>

git fetch --prune origin
git reset --hard origin/main</pre>
    <p class="hint">จากนั้นเปิดเมนู <a href="<?= e(url('admin/migrations.php')) ?>">Migrations</a> เพื่อปรับฐานข้อมูล</p></section>
<?php else: ?>

<?php if ($result): ?>
  <?php if (!$result['ok']): ?>
    <div class="msg err" style="display:block"><b><?= $result['type'] === 'check' ? 'ตรวจอัปเดตไม่สำเร็จ' : 'อัปเดตไม่สำเร็จ' ?></b> — <?= nl2br(e($result['error'])) ?>
      <?php if (!empty($result['output'])): ?><details><summary>ผลลัพธ์จาก git</summary><pre class="upd-pre"><?= e($result['output']) ?></pre></details><?php endif; ?></div>
  <?php elseif ($result['type'] === 'run'): ?>
    <div class="msg ok"><b>อัปเดตสำเร็จ</b> — <?= e(($result['from'] ?? '') . ' → ' . ($result['to'] ?? '')) ?>
      <?= !empty($result['migrated']) ? ' · ปรับฐานข้อมูล ' . count($result['migrated']) . ' รายการ' : '' ?></div>
  <?php elseif (!$result['commits']): ?>
    <div class="msg ok">ระบบเป็นรุ่นล่าสุดแล้ว ✓</div>
  <?php endif; ?>
<?php endif; ?>
<?php if ($perm): ?><div class="msg warn" style="white-space:pre-line"><?= e($perm) ?></div><?php endif; ?>

<div class="cols">
  <div class="wide">
    <section class="card upd-now">
      <div class="upd-ver">
        <div class="upd-badge" aria-hidden="true"><?= icon('sys', 26) ?></div>
        <div><div class="small mute">รุ่นที่ใช้อยู่</div>
          <b class="upd-hash"><?= e($status['commit']) ?></b> <span><?= e($status['subject']) ?></span>
          <div class="small mute"><?= e($status['date'] ? thai_date($status['date'], 'time') : '') ?> · branch <code><?= e($status['branch']) ?></code> → <code><?= e($status['upstream']) ?></code></div></div>
      </div>
      <div class="upd-acts">
        <form method="post" data-upd="check"><?= Csrf::field() ?><input type="hidden" name="act" value="check">
          <button class="btn ghost" type="submit">ตรวจอัปเดต</button></form>
        <form method="post" data-upd="run" data-upd-confirm="อัปเดตระบบเป็นรุ่นล่าสุดตอนนี้?<?= $status['dirty'] ? "\n\nไฟล์ที่ถูกแก้บนเซิร์ฟเวอร์ " . count($status['dirty']) . ' ไฟล์จะถูกทับ' : '' ?>"><?= Csrf::field() ?><input type="hidden" name="act" value="run">
          <button class="btn" type="submit" <?= $perm ? 'disabled' : '' ?>>อัปเดตตอนนี้</button></form>
      </div>
    </section>

    <?php if ($result && $result['ok'] && $result['type'] === 'check' && $result['commits']): ?>
      <section class="tbl"><div class="ttl">มีรุ่นใหม่ <?= count($result['commits']) ?> รายการ — กด “อัปเดตตอนนี้” เพื่อติดตั้ง</div>
        <div class="tw"><table><tbody>
          <?php foreach ($result['commits'] as $c): ?>
            <tr><td class="nowrap"><code><?= e($c['hash']) ?></code></td><td><?= e($c['subject']) ?><div class="small mute"><?= e($c['author']) ?> · <?= e(thai_date($c['date'], 'time')) ?></div></td></tr>
          <?php endforeach; ?>
        </tbody></table></div></section>
    <?php endif; ?>

    <?php if ($status['dirty']): ?>
      <section class="card"><h2>ไฟล์ที่ถูกแก้บนเซิร์ฟเวอร์ (จะถูกทับเมื่ออัปเดต)</h2>
        <ul class="small" style="margin:0;padding-left:18px"><?php foreach (array_slice($status['dirty'], 0, 30) as $f): ?><li><code><?= e($f) ?></code></li><?php endforeach; ?></ul></section>
    <?php endif; ?>
  </div>
  <aside class="narrow">
    <section class="tbl"><div class="ttl">ประวัติการอัปเดต</div>
      <div class="tw"><table><tbody>
        <?php if (!$hist): ?><tr><td class="empty">ยังไม่เคยอัปเดตจากหน้านี้</td></tr><?php endif; ?>
        <?php foreach ($hist as $h): ?>
          <tr><td><?= $h['ok'] ? '<span class="pill ok">สำเร็จ</span>' : '<span class="pill bad">ไม่สำเร็จ</span>' ?>
            <div class="small mute"><?= e(thai_date($h['at'], 'time')) ?> · <?= e($h['user']) ?></div>
            <div class="small"><?= e($h['ok'] ? ($h['from'] . ' → ' . $h['to']) : str_limit((string) ($h['error'] ?? ''), 90)) ?></div></td></tr>
        <?php endforeach; ?>
      </tbody></table></div></section>
  </aside>
</div>

<!-- หน้าต่างแสดงความคืบหน้า -->
<div class="upd-ov" id="upd-ov" hidden role="dialog" aria-modal="true" aria-labelledby="upd-title">
  <div class="upd-box">
    <div class="upd-gears" aria-hidden="true">
      <svg class="g1" viewBox="0 0 100 100"><path d="M50 30a20 20 0 1 0 0 40 20 20 0 0 0 0-40zm-6-24h12l2 11 7 3 9-6 8 8-6 9 3 7 11 2v12l-11 2-3 7 6 9-8 8-9-6-7 3-2 11H44l-2-11-7-3-9 6-8-8 6-9-3-7-11-2V44l11-2 3-7-6-9 8-8 9 6 7-3z"/></svg>
      <svg class="g2" viewBox="0 0 100 100"><path d="M50 30a20 20 0 1 0 0 40 20 20 0 0 0 0-40zm-6-24h12l2 11 7 3 9-6 8 8-6 9 3 7 11 2v12l-11 2-3 7 6 9-8 8-9-6-7 3-2 11H44l-2-11-7-3-9 6-8-8 6-9-3-7-11-2V44l11-2 3-7-6-9 8-8 9 6 7-3z"/></svg>
    </div>
    <h2 id="upd-title">กำลังอัปเดตระบบ</h2>
    <p class="upd-sub" id="upd-sub">กรุณาอย่าปิดหรือรีเฟรชหน้านี้จนกว่าจะเสร็จ</p>
    <div class="upd-bar"><span id="upd-bar"></span></div>
    <ol class="upd-steps" id="upd-steps"></ol>
    <div class="upd-foot"><span id="upd-time" role="timer">0:00</span><button class="btn" type="button" id="upd-close" hidden>ปิด</button></div>
  </div>
</div>
<script>
(function () {
  var ov = document.getElementById('upd-ov'), list = document.getElementById('upd-steps'), bar = document.getElementById('upd-bar');
  var title = document.getElementById('upd-title'), sub = document.getElementById('upd-sub'), timeEl = document.getElementById('upd-time'), closeBtn = document.getElementById('upd-close');
  var endpoint = <?= json_encode($back) ?>, csrf = <?= json_encode(Csrf::token()) ?>;
  var PLANS = {
    check: { title: 'กำลังตรวจหารุ่นใหม่', steps: [['check', 'เชื่อมต่อ remote และตรวจรายการ commit']] },
    run: { title: 'กำลังอัปเดตระบบ', steps: [['fetch', 'ดาวน์โหลดโค้ดรุ่นล่าสุด'], ['reset', 'ติดตั้งโค้ดใหม่'], ['migrate', 'ปรับโครงสร้างฐานข้อมูล'], ['finish', 'บันทึกประวัติ']] }
  };
  var busy = false, t0 = 0, tick = null;
  window.addEventListener('beforeunload', function (e) { if (busy) { e.preventDefault(); e.returnValue = ''; } });
  closeBtn.addEventListener('click', function () { location.replace(endpoint); });

  document.querySelectorAll('form[data-upd]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (busy) { e.preventDefault(); return; }
      var ask = f.getAttribute('data-upd-confirm');
      if (ask && !window.confirm(ask)) { e.preventDefault(); return; }
      if (!window.fetch) return;   // เบราว์เซอร์เก่า → ส่งฟอร์มปกติ
      e.preventDefault();
      start(PLANS[f.getAttribute('data-upd')]);
    });
  });

  function start(plan) {
    busy = true;
    title.textContent = plan.title;
    sub.textContent = 'กรุณาอย่าปิดหรือรีเฟรชหน้านี้จนกว่าจะเสร็จ';
    ov.className = 'upd-ov'; ov.hidden = false; closeBtn.hidden = true;
    list.innerHTML = '';
    var items = plan.steps.map(function (s) {
      var li = document.createElement('li');
      li.innerHTML = '<i aria-hidden="true"></i><span></span><small></small>';
      li.querySelector('span').textContent = s[1];
      list.appendChild(li); return li;
    });
    t0 = Date.now(); clearInterval(tick);
    tick = setInterval(function () { var s = Math.floor((Date.now() - t0) / 1000); timeEl.textContent = 'ผ่านไป ' + Math.floor(s / 60) + ':' + ('0' + s % 60).slice(-2) + ' นาที'; }, 250);
    setBar(0, plan.steps.length);
    run(plan, items, 0);
  }
  function setBar(done, total) { bar.style.width = Math.max(4, Math.round(done / total * 100)) + '%'; }
  function run(plan, items, i) {
    if (i >= plan.steps.length) return finish(true);
    var li = items[i]; li.className = 'on';
    var fd = new FormData(); fd.append('_csrf', csrf); fd.append('act', 'step'); fd.append('step', plan.steps[i][0]);
    fetch(endpoint, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.ok) throw new Error(d.error || 'เกิดข้อผิดพลาด');
        li.className = 'ok'; li.querySelector('small').textContent = d.msg || '';
        setBar(i + 1, plan.steps.length);
        setTimeout(function () { run(plan, items, i + 1); }, 350);
      })
      .catch(function (err) {
        li.className = 'err'; li.querySelector('small').textContent = err.message;
        finish(false, err.message);
      });
  }
  function finish(ok, msg) {
    busy = false; clearInterval(tick);
    ov.classList.add(ok ? 'done' : 'fail');
    title.textContent = ok ? 'เสร็จเรียบร้อย' : 'ทำงานไม่สำเร็จ';
    sub.textContent = ok ? 'กำลังโหลดหน้าใหม่…' : msg;
    if (ok) setTimeout(function () { location.replace(endpoint); }, 1100);
    else { closeBtn.hidden = false; closeBtn.focus(); }
  }
})();
</script>
<?php endif; ?>
<?php admin_footer();
