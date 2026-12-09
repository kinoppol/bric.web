<?php
declare(strict_types=1);

/* ลิงก์และแบนเนอร์ — บริการออนไลน์ (ไทล์ไอคอนหน้าแรก) แบนเนอร์หน่วยงาน สถานศึกษาเครือข่าย และลิงก์ส่วนท้าย */

require __DIR__ . '/_init.php';
$me = Auth::require('admin');
Csrf::verify();

$group = array_key_exists(input('grp'), LINK_GROUPS) ? input('grp') : 'service';
$id    = input_int('id');
$act   = input('act');
$old   = $id ? Database::one('SELECT * FROM links WHERE id = ?', [$id]) : null;
if ($id && !$old) {
    abort(404, 'ไม่พบลิงก์นี้');
}
if ($old) {
    $group = $old['group_key'];
}
$back = url('admin/links.php', ['grp' => $group]);

if (is_post()) {
    if ($act === 'delete' && $old) {
        Database::delete('links', $id);
        delete_upload($old['image']);
        flash('ok', 'ลบ "' . $old['title'] . '" แล้ว');
        redirect($back);
    }
    if ($act === 'toggle' && $old) {
        Database::update('links', ['is_active' => $old['is_active'] ? 0 : 1], $id);
        redirect($back);
    }
    if (($act === 'up' || $act === 'down') && $old) {
        admin_reorder('links', $id, $act, 'group_key = ?', [$old['group_key']]);
        redirect($back);
    }
    $data = [
        'group_key' => $group,
        'title'     => mb_substr(input('title'), 0, 255),
        'subtitle'  => mb_substr(input('subtitle'), 0, 255),
        'url'       => mb_substr(input('url'), 0, 1000),
        'icon'      => array_key_exists(input('icon'), LINK_ICONS) ? input('icon') : '',
        'is_active' => (int) !empty($_POST['is_active']),
    ];
    $errors = [];
    if ($data['title'] === '') {
        $errors[] = 'กรุณากรอกชื่อ';
    }
    if ($data['url'] === '' || preg_match('~^\s*(javascript|data|vbscript):~i', $data['url'])) {
        $errors[] = 'กรุณากรอกลิงก์ที่ถูกต้อง';
    }
    try {
        $img = handle_image_upload('image', 3 * 1048576);
    } catch (RuntimeException $ex) {
        $errors[] = $ex->getMessage();
        $img = null;
    }
    if ($errors) {
        if ($img) {
            delete_upload($img);
        }
        $_SESSION['_link_form'] = $_POST;
        flash('err', implode("\n", $errors));
        redirect(url('admin/links.php', ['grp' => $group, 'act' => $id ? 'edit' : 'new', 'id' => $id ?: null]));
    }
    $removeImg = !empty($_POST['remove_image']);
    if ($img) {
        $data['image'] = $img;
    } elseif ($removeImg) {
        $data['image'] = null;
    }
    if ($old) {
        Database::update('links', $data, $id);
        if ($img || $removeImg) {
            delete_upload($old['image']);
        }
    } else {
        Database::insert('links', $data + ['sort' => (int) Database::value('SELECT COALESCE(MAX(sort),0)+1 FROM links WHERE group_key = ?', [$group])]);
    }
    flash('ok', 'บันทึก "' . $data['title'] . '" แล้ว');
    redirect($back);
}

$editing = $act === 'new' || $old;
$l = $old ?? ['id' => 0, 'title' => '', 'subtitle' => '', 'url' => '', 'image' => null, 'icon' => $group === 'service' ? 'link' : '', 'is_active' => 1];
if (!empty($_SESSION['_link_form'])) {
    $f = $_SESSION['_link_form'];
    $l = array_merge($l, array_intersect_key(array_map(fn($v) => is_string($v) ? $v : '', $f), array_flip(['title', 'subtitle', 'url', 'icon'])), ['is_active' => (int) !empty($f['is_active'])]);
    unset($_SESSION['_link_form']);
}
$rows   = Database::all('SELECT * FROM links WHERE group_key = ? ORDER BY sort, id', [$group]);
$counts = array_column(Database::all('SELECT group_key, COUNT(*) n FROM links GROUP BY group_key'), 'n', 'group_key');
[$gLabel, $gDesc] = LINK_GROUPS[$group];

admin_header('ลิงก์และแบนเนอร์', 'links', 'ลิงก์และแบนเนอร์ › ' . $gLabel);
?>
<div class="head"><div><h1>ลิงก์และแบนเนอร์</h1><p><?= e($gDesc) ?></p></div>
  <div class="acts"><a class="btn big" href="<?= e(url('admin/links.php', ['grp' => $group, 'act' => 'new'])) ?>">+ เพิ่มใน<?= e($gLabel) ?></a></div></div>
<nav class="tabs-a"><?php foreach (LINK_GROUPS as $k => [$lb]): ?><a href="<?= e(url('admin/links.php', ['grp' => $k])) ?>"<?= $k === $group ? ' class="on"' : '' ?>><?= e($lb) ?> <span class="mute">(<?= (int) ($counts[$k] ?? 0) ?>)</span></a><?php endforeach; ?></nav>

<?php if ($editing): ?>
<form method="post" enctype="multipart/form-data">
<?= Csrf::field() ?><input type="hidden" name="id" value="<?= (int) $l['id'] ?>"><input type="hidden" name="grp" value="<?= e($group) ?>">
<div class="cols">
  <div class="wide"><section class="card">
    <h2><?= $l['id'] ? 'แก้ไข' : 'เพิ่มใหม่' ?> · <?= e($gLabel) ?></h2>
    <label class="f" for="lt">ชื่อ</label><input id="lt" name="title" value="<?= e($l['title']) ?>" maxlength="255" required>
    <label class="f" for="ls">คำอธิบายสั้น <span class="opt">(ไม่บังคับ — แสดงใต้ชื่อในไทล์บริการ)</span></label><input id="ls" name="subtitle" value="<?= e($l['subtitle']) ?>" maxlength="255">
    <label class="f" for="lu">ลิงก์</label><input id="lu" name="url" value="<?= e($l['url']) ?>" list="int-links" maxlength="1000" required placeholder="https://… หรือหน้าในเว็บ เช่น documents.php?c=ita">
    <?= link_datalist('int-links') ?>
    <?php if ($group === 'service'): ?>
      <label class="f">ไอคอน</label>
      <div class="icon-pick" role="radiogroup" aria-label="ไอคอน">
        <?php foreach (LINK_ICONS as $k => [$lb, $path]): ?>
          <label><input type="radio" name="icon" value="<?= e($k) ?>" <?= $l['icon'] === $k ? 'checked' : '' ?>><span><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= e($path) ?>"/></svg></span><?= e($lb) ?></label>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section></div>
  <aside class="narrow"><section class="card">
    <h2>รูปภาพ / โลโก้ <span class="opt">(<?= $group === 'partner' ? 'ควรมี' : 'ไม่บังคับ' ?>)</span></h2>
    <div class="slide-pv" id="lk-pv" style="background-size:contain;background-repeat:no-repeat;background-color:#fff;<?= $l['image'] ? 'background-image:url(' . e(asset_url($l['image'])) . ')' : '' ?>"><?php if (!$l['image']): ?><span>ไม่มีรูป</span><?php endif; ?></div>
    <div class="drop" style="margin-top:12px"><input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" data-preview="#lk-pv" aria-label="เลือกรูปภาพ">
      <div class="hint">แบนเนอร์แนวนอน เช่น 440 × 150 px · ไม่เกิน 3 MB</div></div>
    <?php if ($l['image']): ?><label class="chk"><input type="checkbox" name="remove_image" value="1"> ลบรูปภาพ</label><?php endif; ?>
    <label class="chk" style="margin-top:14px;font-weight:600"><input type="checkbox" name="is_active" value="1" <?= $l['is_active'] ? 'checked' : '' ?>> แสดงบนเว็บไซต์</label>
    <p style="margin:16px 0 0;display:flex;gap:8px;flex-wrap:wrap"><button class="btn" type="submit">บันทึก</button><a class="btn ghost" href="<?= e($back) ?>">ยกเลิก</a></p>
    <?php if ($l['id']): ?><p style="margin:12px 0 0"><button class="linkbtn danger" type="submit" form="del-link">ลบรายการนี้</button></p><?php endif; ?>
  </section></aside>
</div>
</form>
<?php if ($l['id']): ?><form id="del-link" method="post" data-confirm="ลบรายการนี้ถาวร?"><?= Csrf::field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int) $l['id'] ?>"></form><?php endif; ?>
<div style="height:20px"></div>
<?php endif; ?>

<section class="tbl"><div class="tw"><table style="min-width:720px">
  <thead><tr><th style="width:56px">ลำดับ</th><th>รายการ</th><th>ลิงก์</th><th>สถานะ</th><th></th></tr></thead><tbody>
  <?php if (!$rows): ?><tr><td colspan="5" class="empty">ยังไม่มีรายการ</td></tr><?php endif; ?>
  <?php foreach ($rows as $i => $r): ?>
    <tr class="row"><td><?= order_buttons((int) $r['id'], $i === 0, $i === count($rows) - 1, ['grp' => $group]) ?></td>
      <td><div class="slide-row">
        <?php if ($r['image']): ?><div class="logo-th" style="background-image:url(<?= e(asset_url($r['image'])) ?>)"></div>
        <?php elseif ($r['icon'] && isset(LINK_ICONS[$r['icon']])): ?><span style="color:var(--blue)"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= e(LINK_ICONS[$r['icon']][1]) ?>"/></svg></span><?php endif; ?>
        <div><b><?= e($r['title']) ?></b><?php if ($r['subtitle']): ?><div class="small mute"><?= e($r['subtitle']) ?></div><?php endif; ?></div></div></td>
      <td class="small mute"><a href="<?= e(link_href($r['url'])) ?>" target="_blank" rel="noopener"><?= e(str_limit($r['url'], 50)) ?></a></td>
      <td><?= status_pill($r['is_active'] ? ['แสดง', '#e2f3e8', '#1d7a3e'] : ['ซ่อน', '#eceef3', '#6f6264']) ?></td>
      <td class="r"><div class="acts-cell">
        <form method="post"><?= Csrf::field() ?><input type="hidden" name="act" value="toggle"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="linkbtn" type="submit"><?= $r['is_active'] ? 'ซ่อน' : 'แสดง' ?></button></form>
        <a class="btn sm ghost" href="<?= e(url('admin/links.php', ['act' => 'edit', 'id' => $r['id']])) ?>">แก้ไข</a></div></td></tr>
  <?php endforeach; ?>
  </tbody></table></div></section>
<?php admin_footer();
