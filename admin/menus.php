<?php
declare(strict_types=1);

/* เมนูเว็บไซต์ — เมนูหลัก 2 ชั้น (เมนูหลัก › เมนูย่อย) แสดงทั้งแถบเมนูบน เมนูมือถือ และเมนูข้างหน้าเนื้อหา */

require __DIR__ . '/_init.php';
$me = Auth::require('admin');
Csrf::verify();

$id  = input_int('id');
$act = input('act');
$old = $id ? Database::one('SELECT * FROM menus WHERE id = ?', [$id]) : null;
if ($id && !$old) {
    abort(404, 'ไม่พบเมนูนี้');
}
const AUTO_SOURCES = ['' => 'ไม่มี — ใช้เฉพาะเมนูย่อยที่เพิ่มเอง', 'departments' => 'แผนกวิชาทั้งหมด (ดึงจากหน่วยงานอัตโนมัติ)', 'doccats' => 'หมวดเอกสารเผยแพร่ทั้งหมด (อัตโนมัติ)'];

if (is_post()) {
    if ($act === 'delete' && $old) {
        Database::run('DELETE FROM menus WHERE parent_id = ?', [$id]);
        Database::delete('menus', $id);
        flash('ok', 'ลบเมนู "' . $old['label'] . '" แล้ว');
        redirect(url('admin/menus.php'));
    }
    if ($act === 'toggle' && $old) {
        Database::update('menus', ['is_active' => $old['is_active'] ? 0 : 1], $id);
        flash('ok', $old['is_active'] ? 'ซ่อนเมนูแล้ว' : 'แสดงเมนูแล้ว');
        redirect(url('admin/menus.php'));
    }
    if (($act === 'up' || $act === 'down') && $old) {
        $old['parent_id'] ? admin_reorder('menus', $id, $act, 'parent_id = ?', [$old['parent_id']]) : admin_reorder('menus', $id, $act, 'parent_id IS NULL');
        redirect(url('admin/menus.php') . '#m' . $id);
    }

    $parent = input_int('parent_id') ?: null;
    $data = [
        'label'       => mb_substr(input('label'), 0, 160),
        'url'         => mb_substr(input('url'), 0, 500),
        'parent_id'   => $parent,
        'auto_source' => $parent ? '' : (array_key_exists(input('auto_source'), AUTO_SOURCES) ? input('auto_source') : ''),
        'new_tab'     => (int) !empty($_POST['new_tab']),
        'is_active'   => (int) !empty($_POST['is_active']),
    ];
    $errors = [];
    if ($data['label'] === '') {
        $errors[] = 'กรุณากรอกชื่อเมนู';
    }
    if ($parent) {
        $p = Database::one('SELECT id, parent_id FROM menus WHERE id = ?', [$parent]);
        if (!$p || $p['parent_id'] || $parent === $id) {
            $errors[] = 'เลือกเมนูหลักไม่ถูกต้อง (เมนูมีได้ 2 ชั้น)';
        } elseif ($old && Database::value('SELECT COUNT(*) FROM menus WHERE parent_id = ?', [$id])) {
            $errors[] = 'เมนูนี้มีเมนูย่อยอยู่ จึงย้ายไปเป็นเมนูย่อยไม่ได้';
        }
    }
    if ($data['url'] !== '' && $data['url'] !== '#' && preg_match('~^\s*(javascript|data|vbscript):~i', $data['url'])) {
        $errors[] = 'ลิงก์ไม่ถูกต้อง';
    }
    if ($errors) {
        $_SESSION['_menu_form'] = $_POST;
        flash('err', implode("\n", $errors));
        redirect(url('admin/menus.php', ['act' => $id ? 'edit' : 'new', 'id' => $id ?: null]));
    }
    if ($old) {
        if (($old['parent_id'] ?: null) !== $parent) {
            $data['sort'] = (int) Database::value('SELECT COALESCE(MAX(sort), 0) + 1 FROM menus WHERE ' . ($parent ? 'parent_id = ?' : 'parent_id IS NULL'), $parent ? [$parent] : []);
        }
        Database::update('menus', $data, $id);
    } else {
        $id = Database::insert('menus', $data + ['sort' => (int) Database::value('SELECT COALESCE(MAX(sort), 0) + 1 FROM menus WHERE ' . ($parent ? 'parent_id = ?' : 'parent_id IS NULL'), $parent ? [$parent] : [])]);
    }
    flash('ok', 'บันทึกเมนู "' . $data['label'] . '" แล้ว');
    redirect(url('admin/menus.php') . '#m' . $id);
}

$editing = $act === 'new' || $old;
$m = $old ?? ['id' => 0, 'label' => '', 'url' => '', 'parent_id' => input_int('parent') ?: null, 'auto_source' => '', 'new_tab' => 0, 'is_active' => 1];
if (!empty($_SESSION['_menu_form'])) {
    $f = $_SESSION['_menu_form'];
    $m = array_merge($m, ['label' => (string) ($f['label'] ?? ''), 'url' => (string) ($f['url'] ?? ''), 'parent_id' => (int) ($f['parent_id'] ?? 0) ?: null,
        'auto_source' => (string) ($f['auto_source'] ?? ''), 'new_tab' => (int) !empty($f['new_tab']), 'is_active' => (int) !empty($f['is_active'])]);
    unset($_SESSION['_menu_form']);
}
$all  = Database::all('SELECT * FROM menus ORDER BY sort, id');
$tops = array_values(array_filter($all, fn($r) => !$r['parent_id']));
$kids = [];
foreach ($all as $r) {
    if ($r['parent_id']) {
        $kids[$r['parent_id']][] = $r;
    }
}

admin_header('เมนูเว็บไซต์', 'menus', 'เมนูเว็บไซต์ › ' . ($editing ? ($m['id'] ? 'แก้ไข' : 'เพิ่มใหม่') : 'ทั้งหมด'));
?>
<?php if ($editing): ?>
<form method="post">
<?= Csrf::field() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
<div class="head">
  <div><h1><?= $m['id'] ? 'แก้ไขเมนู' : 'เพิ่มเมนู' ?></h1><p>เมนูหลักแสดงบนแถบสีแดงด้านบน · เมนูย่อยแสดงเมื่อกดหรือชี้ที่เมนูหลัก</p></div>
  <div class="acts"><a class="btn ghost" href="<?= e(url('admin/menus.php')) ?>">ยกเลิก</a><button class="btn" type="submit">บันทึก</button></div>
</div>
<div class="cols">
  <div class="wide"><section class="card">
    <label class="f" for="ml">ชื่อเมนู</label>
    <input id="ml" name="label" value="<?= e($m['label']) ?>" maxlength="160" required placeholder="เช่น ประวัติวิทยาลัย">
    <label class="f" for="mu">ลิงก์ <span class="opt">(เลือกหน้าในเว็บ หรือวางลิงก์ภายนอก · เมนูหลักที่มีเมนูย่อยเว้นว่างได้)</span></label>
    <input id="mu" name="url" value="<?= e($m['url']) ?>" list="int-links" maxlength="500" placeholder="เช่น page.php?p=history หรือ https://…">
    <?= link_datalist('int-links') ?>
    <div class="hint">ลิงก์ภายในเว็บให้ขึ้นต้นด้วยชื่อไฟล์ เช่น <code>page.php?p=about</code> <code>news.php?cat=announce</code> <code>staff.php?g=teacher</code></div>
    <label class="chk" style="margin-top:12px"><input type="checkbox" name="new_tab" value="1" <?= $m['new_tab'] ? 'checked' : '' ?>> เปิดในแท็บใหม่ (ลิงก์ภายนอกเปิดแท็บใหม่อัตโนมัติ)</label>
  </section></div>
  <aside class="narrow"><section class="card">
    <label class="f" for="mp">อยู่ภายใต้เมนูหลัก</label>
    <select id="mp" name="parent_id">
      <option value="0">— เป็นเมนูหลัก —</option>
      <?php foreach ($tops as $t): if ($t['id'] == $m['id']) continue; ?><option value="<?= (int) $t['id'] ?>" <?= (int) $m['parent_id'] === (int) $t['id'] ? 'selected' : '' ?>><?= e($t['label']) ?></option><?php endforeach; ?>
    </select>
    <label class="f" for="ma">เมนูย่อยอัตโนมัติ <span class="opt">(เฉพาะเมนูหลัก)</span></label>
    <select id="ma" name="auto_source"><?php foreach (AUTO_SOURCES as $k => $v): ?><option value="<?= e($k) ?>" <?= $m['auto_source'] === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
    <label class="chk" style="margin-top:14px;font-weight:600"><input type="checkbox" name="is_active" value="1" <?= $m['is_active'] ? 'checked' : '' ?>> แสดงเมนูนี้</label>
    <?php if ($m['id']): ?><p style="margin:14px 0 0"><button class="linkbtn danger" type="submit" form="del-form">ลบเมนูนี้<?= !empty($kids[$m['id']]) ? ' (และเมนูย่อย ' . count($kids[$m['id']]) . ' รายการ)' : '' ?></button></p><?php endif; ?>
  </section></aside>
</div>
</form>
<?php if ($m['id']): ?><form id="del-form" method="post" data-confirm="ลบเมนูนี้ (รวมเมนูย่อย) ถาวร?"><?= Csrf::field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"></form><?php endif; ?>
<div style="height:28px"></div>
<?php else: ?>
<div class="head">
  <div><h1>เมนูเว็บไซต์</h1><p>จัดลำดับด้วยปุ่ม ▲▼ · เมนูที่ซ่อนจะไม่แสดงบนเว็บไซต์ · เมนูอัตโนมัติจะเพิ่มรายการแผนกวิชา/หมวดเอกสารให้เอง</p></div>
  <div class="acts"><a class="btn ghost" href="<?= e(url()) ?>" target="_blank" rel="noopener"><?= icon('ext', 18) ?> ดูเว็บไซต์</a><a class="btn big" href="<?= e(url('admin/menus.php', ['act' => 'new'])) ?>">+ เพิ่มเมนูหลัก</a></div>
</div>
<?php endif; ?>

<section class="tbl">
  <div class="ttl">โครงสร้างเมนู</div>
  <div class="tw"><table style="min-width:760px">
    <thead><tr><th style="width:56px">ลำดับ</th><th>ชื่อเมนู</th><th>ลิงก์</th><th>สถานะ</th><th></th></tr></thead>
    <tbody>
    <?php if (!$tops): ?><tr><td colspan="5" class="empty">ยังไม่มีเมนู</td></tr><?php endif; ?>
    <?php foreach ($tops as $i => $t): ?>
      <tr class="row" id="m<?= (int) $t['id'] ?>" style="background:var(--bg)">
        <td><?= order_buttons((int) $t['id'], $i === 0, $i === count($tops) - 1) ?></td>
        <td><b><?= e($t['label']) ?></b><?php if ($t['auto_source']): ?><div class="small mute">+ <?= e(AUTO_SOURCES[$t['auto_source']] ?? '') ?></div><?php endif; ?></td>
        <td class="small mute"><?= e($t['url'] ?: '—') ?></td>
        <td><?= status_pill($t['is_active'] ? ['แสดง', '#e2f3e8', '#1d7a3e'] : ['ซ่อน', '#eceef3', '#6f6264']) ?></td>
        <td class="r"><div class="acts-cell">
          <a class="linkbtn" href="<?= e(url('admin/menus.php', ['act' => 'new', 'parent' => $t['id']])) ?>">+ เมนูย่อย</a>
          <form method="post"><?= Csrf::field() ?><input type="hidden" name="act" value="toggle"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>"><button class="linkbtn" type="submit"><?= $t['is_active'] ? 'ซ่อน' : 'แสดง' ?></button></form>
          <a class="btn sm ghost" href="<?= e(url('admin/menus.php', ['act' => 'edit', 'id' => $t['id']])) ?>">แก้ไข</a></div></td>
      </tr>
      <?php $ks = $kids[$t['id']] ?? []; foreach ($ks as $j => $k): ?>
      <tr class="row menu-child" id="m<?= (int) $k['id'] ?>">
        <td><?= order_buttons((int) $k['id'], $j === 0, $j === count($ks) - 1) ?></td>
        <td><b style="font-weight:500"><?= e($k['label']) ?></b><?= $k['new_tab'] ? ' <span class="small mute">↗</span>' : '' ?></td>
        <td class="small mute"><?= e(str_limit($k['url'], 70) ?: '—') ?></td>
        <td><?= status_pill($k['is_active'] ? ['แสดง', '#e2f3e8', '#1d7a3e'] : ['ซ่อน', '#eceef3', '#6f6264']) ?></td>
        <td class="r"><div class="acts-cell">
          <form method="post"><?= Csrf::field() ?><input type="hidden" name="act" value="toggle"><input type="hidden" name="id" value="<?= (int) $k['id'] ?>"><button class="linkbtn" type="submit"><?= $k['is_active'] ? 'ซ่อน' : 'แสดง' ?></button></form>
          <a class="btn sm ghost" href="<?= e(url('admin/menus.php', ['act' => 'edit', 'id' => $k['id']])) ?>">แก้ไข</a></div></td>
      </tr>
      <?php endforeach; ?>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php admin_footer();
