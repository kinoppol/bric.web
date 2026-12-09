<?php
declare(strict_types=1);

/* บุคลากร — ทำเนียบผู้บริหาร ครู เจ้าหน้าที่ แยกกลุ่ม พร้อมรูปถ่าย และผูกกับแผนก/หน่วยงานได้ */

require __DIR__ . '/_init.php';
$me = Auth::require('admin');
Csrf::verify();

$tab = input('tab') === 'groups' ? 'groups' : 'people';
$id  = input_int('id');
$act = input('act');

/* ---------------- กลุ่มบุคลากร ---------------- */
if ($tab === 'groups') {
    $old = $id ? Database::one('SELECT * FROM staff_groups WHERE id = ?', [$id]) : null;
    $back = url('admin/staff.php', ['tab' => 'groups']);
    if (is_post()) {
        if ($act === 'delete' && $old) {
            if (Database::value('SELECT COUNT(*) FROM staff WHERE group_id = ?', [$id])) {
                flash('err', 'กลุ่มนี้ยังมีบุคลากร — ย้ายหรือลบบุคลากรก่อน');
            } else {
                Database::delete('staff_groups', $id);
                flash('ok', 'ลบกลุ่ม "' . $old['name'] . '" แล้ว');
            }
            redirect($back);
        }
        if (($act === 'up' || $act === 'down') && $old) {
            admin_reorder('staff_groups', $id, $act);
            redirect($back);
        }
        $slug = trim(strtolower(preg_replace('~[^a-z0-9-]+~i', '-', input('slug'))), '-') ?: 'group-' . substr(bin2hex(random_bytes(3)), 0, 6);
        $data = ['name' => mb_substr(input('name'), 0, 160), 'slug' => substr($slug, 0, 60)];
        if ($data['name'] === '') {
            flash('err', 'กรุณากรอกชื่อกลุ่ม');
        } elseif (Database::value('SELECT 1 FROM staff_groups WHERE slug = ? AND id <> ?', [$data['slug'], $id])) {
            flash('err', 'รหัสกลุ่มซ้ำกับกลุ่มอื่น');
        } else {
            $old ? Database::update('staff_groups', $data, $id)
                 : Database::insert('staff_groups', $data + ['sort' => (int) Database::value('SELECT COALESCE(MAX(sort),0)+1 FROM staff_groups')]);
            flash('ok', 'บันทึกกลุ่ม "' . $data['name'] . '" แล้ว');
        }
        redirect($back);
    }
    $groups = staff_groups();
    $g = $old ?? ['id' => 0, 'name' => '', 'slug' => ''];
    admin_header('กลุ่มบุคลากร', 'staff', 'บุคลากร › กลุ่มบุคลากร');
    ?>
<div class="head"><div><h1>บุคลากร</h1><p>กลุ่มบุคลากรแสดงเป็นเมนูย่อยและแท็บในหน้าทำเนียบบุคลากร (เพิ่มเมนูได้ที่ เมนูเว็บไซต์)</p></div></div>
<nav class="tabs-a"><a href="<?= e(url('admin/staff.php')) ?>">รายชื่อบุคลากร</a><a class="on" href="<?= e($back) ?>">กลุ่มบุคลากร</a></nav>
<form method="post" class="card" style="margin-bottom:18px"><?= Csrf::field() ?><input type="hidden" name="tab" value="groups"><input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
  <h2><?= $g['id'] ? 'แก้ไขกลุ่ม' : 'เพิ่มกลุ่มใหม่' ?></h2>
  <div class="grid2">
    <div><label class="f" for="gn">ชื่อกลุ่ม</label><input id="gn" name="name" value="<?= e($g['name']) ?>" maxlength="160" required placeholder="เช่น ครูผู้สอน"></div>
    <div><label class="f" for="gs">รหัสกลุ่ม (ภาษาอังกฤษ) <span class="opt">ใช้ในลิงก์ staff.php?g=…</span></label><input id="gs" name="slug" value="<?= e($g['slug']) ?>" maxlength="60" pattern="[A-Za-z0-9\-]+" placeholder="เช่น teacher"></div>
  </div>
  <p style="margin:16px 0 0;display:flex;gap:8px"><button class="btn" type="submit">บันทึก</button><?php if ($g['id']): ?><a class="btn ghost" href="<?= e($back) ?>">ยกเลิก</a><?php endif; ?></p>
</form>
<section class="tbl"><div class="tw"><table style="min-width:560px">
  <thead><tr><th style="width:56px">ลำดับ</th><th>กลุ่ม</th><th>จำนวน</th><th></th></tr></thead><tbody>
  <?php foreach ($groups as $i => $r): ?>
    <tr class="row"><td><?= order_buttons((int) $r['id'], $i === 0, $i === count($groups) - 1, ['tab' => 'groups']) ?></td>
      <td><b><?= e($r['name']) ?></b><div class="small mute"><?= e($r['slug']) ?></div></td>
      <td><a href="<?= e(url('admin/staff.php', ['g' => $r['id']])) ?>"><?= (int) $r['people'] ?> คน</a></td>
      <td class="r"><div class="acts-cell">
        <?php if (!$r['people']): ?><form method="post" data-confirm="ลบกลุ่มนี้?"><?= Csrf::field() ?><input type="hidden" name="tab" value="groups"><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="linkbtn danger" type="submit">ลบ</button></form><?php endif; ?>
        <a class="btn sm ghost" href="<?= e(url('admin/staff.php', ['tab' => 'groups', 'id' => $r['id']])) ?>">แก้ไข</a></div></td></tr>
  <?php endforeach; ?>
  </tbody></table></div></section>
<?php
    admin_footer();
    exit;
}

/* ---------------- รายชื่อบุคลากร ---------------- */
$groups = staff_groups();
if (!$groups) {
    flash('err', 'ยังไม่มีกลุ่มบุคลากร — เพิ่มกลุ่มก่อน');
    redirect(url('admin/staff.php', ['tab' => 'groups']));
}
$old = $id ? Database::one('SELECT * FROM staff WHERE id = ?', [$id]) : null;
if ($id && !$old) {
    abort(404, 'ไม่พบข้อมูลบุคลากรนี้');
}
$filter = input_int('g');
$q = mb_substr(input('q'), 0, 60);
$units = Database::all("SELECT id, name, kind FROM units WHERE is_active = 1 ORDER BY FIELD(kind,'department','division','work'), sort, name");

if (is_post()) {
    $back = url('admin/staff.php', ['g' => $filter ?: null]);
    if ($act === 'delete' && $old) {
        Database::delete('staff', $id);
        delete_upload($old['photo']);
        flash('ok', 'ลบ "' . $old['name'] . '" แล้ว');
        redirect($back);
    }
    if ($act === 'toggle' && $old) {
        Database::update('staff', ['is_active' => $old['is_active'] ? 0 : 1], $id);
        redirect($back);
    }
    if (($act === 'up' || $act === 'down') && $old) {
        admin_reorder('staff', $id, $act, 'group_id = ?', [$old['group_id']]);
        redirect($back);
    }
    $data = [
        'group_id'  => input_int('group_id'),
        'unit_id'   => input_int('unit_id') ?: null,
        'name'      => mb_substr(input('name'), 0, 160),
        'position'  => mb_substr((string) ($_POST['position'] ?? ''), 0, 255),
        'phone'     => mb_substr(input('phone'), 0, 60),
        'email'     => mb_substr(input('email'), 0, 160),
        'is_active' => (int) !empty($_POST['is_active']),
    ];
    $data['position'] = trim(str_replace("\r", '', $data['position']));
    $errors = [];
    if (!in_array($data['group_id'], array_map('intval', array_column($groups, 'id')), true)) {
        $errors[] = 'กรุณาเลือกกลุ่ม';
    }
    if ($data['name'] === '') {
        $errors[] = 'กรุณากรอกชื่อ–นามสกุล';
    }
    if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'รูปแบบอีเมลไม่ถูกต้อง';
    }
    try {
        $photo = handle_image_upload('photo', 5 * 1048576);
    } catch (RuntimeException $ex) {
        $errors[] = $ex->getMessage();
        $photo = null;
    }
    if ($errors) {
        if ($photo) {
            delete_upload($photo);
        }
        $_SESSION['_staff_form'] = $_POST;
        flash('err', implode("\n", $errors));
        redirect(url('admin/staff.php', ['act' => $id ? 'edit' : 'new', 'id' => $id ?: null, 'g' => $filter ?: null]));
    }
    $removePhoto = !empty($_POST['remove_photo']);
    if ($photo) {
        $data['photo'] = $photo;
    } elseif ($removePhoto) {
        $data['photo'] = null;
    }
    if ($old) {
        if ((int) $old['group_id'] !== $data['group_id']) {
            $data['sort'] = (int) Database::value('SELECT COALESCE(MAX(sort),0)+1 FROM staff WHERE group_id = ?', [$data['group_id']]);
        }
        Database::update('staff', $data, $id);
        if ($photo || $removePhoto) {
            delete_upload($old['photo']);
        }
    } else {
        Database::insert('staff', $data + ['sort' => (int) Database::value('SELECT COALESCE(MAX(sort),0)+1 FROM staff WHERE group_id = ?', [$data['group_id']])]);
    }
    flash('ok', 'บันทึกข้อมูล "' . $data['name'] . '" แล้ว');
    redirect(url('admin/staff.php', ['g' => $filter ?: null]));
}

$editing = $act === 'new' || $old;
$s = $old ?? ['id' => 0, 'group_id' => $filter ?: (int) $groups[0]['id'], 'unit_id' => null, 'name' => '', 'position' => '', 'photo' => null, 'phone' => '', 'email' => '', 'is_active' => 1];
if (!empty($_SESSION['_staff_form'])) {
    $f = $_SESSION['_staff_form'];
    $s = array_merge($s, array_intersect_key(array_map(fn($v) => is_string($v) ? $v : '', $f), array_flip(['name', 'position', 'phone', 'email'])),
        ['group_id' => (int) ($f['group_id'] ?? 0), 'unit_id' => (int) ($f['unit_id'] ?? 0) ?: null, 'is_active' => (int) !empty($f['is_active'])]);
    unset($_SESSION['_staff_form']);
}
$where = [];
$params = [];
if ($filter) {
    $where[] = 's.group_id = ?';
    $params[] = $filter;
}
if ($q !== '') {
    $where[] = '(s.name LIKE ? OR s.position LIKE ?)';
    array_push($params, "%$q%", "%$q%");
}
$rows = Database::all('SELECT s.*, g.name AS group_name, u.name AS unit_name, u.kind AS unit_kind FROM staff s JOIN staff_groups g ON g.id = s.group_id LEFT JOIN units u ON u.id = s.unit_id'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY g.sort, g.id, s.sort, s.id', $params);
$grp = [];
foreach ($rows as $r) {
    $grp[$r['group_id']][] = $r['id'];
}

admin_header('บุคลากร', 'staff', 'บุคลากร › ' . ($editing ? ($s['id'] ? 'แก้ไข' : 'เพิ่มใหม่') : 'ทั้งหมด'));
?>
<div class="head"><div><h1>บุคลากร</h1><p>ทำเนียบผู้บริหาร ครู และเจ้าหน้าที่ · ผูกกับแผนกวิชาเพื่อแสดงในหน้าแผนกด้วย</p></div>
  <div class="acts"><a class="btn ghost" href="<?= e(url('staff.php')) ?>" target="_blank" rel="noopener"><?= icon('ext', 18) ?> ดูหน้าเว็บ</a><a class="btn big" href="<?= e(url('admin/staff.php', ['act' => 'new', 'g' => $filter ?: null])) ?>">+ เพิ่มบุคลากร</a></div></div>
<nav class="tabs-a"><a class="on" href="<?= e(url('admin/staff.php')) ?>">รายชื่อบุคลากร</a><a href="<?= e(url('admin/staff.php', ['tab' => 'groups'])) ?>">กลุ่มบุคลากร</a></nav>

<?php if ($editing): ?>
<form method="post" enctype="multipart/form-data">
<?= Csrf::field() ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><input type="hidden" name="g" value="<?= (int) $filter ?>">
<div class="cols">
  <div class="wide"><section class="card">
    <h2><?= $s['id'] ? 'แก้ไขข้อมูลบุคลากร' : 'เพิ่มบุคลากร' ?></h2>
    <label class="f" for="sn">ชื่อ–นามสกุล (พร้อมคำนำหน้า)</label><input id="sn" name="name" value="<?= e($s['name']) ?>" maxlength="160" required placeholder="เช่น นายสมชาย ใจดี">
    <label class="f" for="sp">ตำแหน่ง <span class="opt">(ขึ้นบรรทัดใหม่ได้ เช่น ตำแหน่งบริหาร + วิทยฐานะ)</span></label>
    <textarea id="sp" name="position" rows="3" maxlength="255" placeholder="เช่น ครู ชำนาญการพิเศษ&#10;หัวหน้าแผนกวิชาช่างยนต์"><?= e($s['position']) ?></textarea>
    <div class="grid2">
      <div><label class="f" for="sg">กลุ่ม</label><select id="sg" name="group_id"><?php foreach ($groups as $g): ?><option value="<?= (int) $g['id'] ?>" <?= (int) $s['group_id'] === (int) $g['id'] ? 'selected' : '' ?>><?= e($g['name']) ?></option><?php endforeach; ?></select></div>
      <div><label class="f" for="su">สังกัดแผนก/หน่วยงาน <span class="opt">(ไม่บังคับ)</span></label><select id="su" name="unit_id"><option value="0">— ไม่ระบุ —</option><?php foreach ($units as $u): ?><option value="<?= (int) $u['id'] ?>" <?= (int) $s['unit_id'] === (int) $u['id'] ? 'selected' : '' ?>><?= e(unit_title($u)) ?></option><?php endforeach; ?></select></div>
      <div><label class="f" for="sph">โทรศัพท์ <span class="opt">(ไม่บังคับ)</span></label><input id="sph" name="phone" value="<?= e($s['phone']) ?>" maxlength="60"></div>
      <div><label class="f" for="se">อีเมล <span class="opt">(ไม่บังคับ)</span></label><input id="se" type="email" name="email" value="<?= e($s['email']) ?>" maxlength="160"></div>
    </div>
  </section></div>
  <aside class="narrow"><section class="card">
    <h2>รูปถ่าย</h2>
    <div class="slide-pv" id="ph-pv" style="aspect-ratio:3/4;max-width:200px;margin:auto;background-size:cover;background-position:center top;<?= $s['photo'] ? 'background-image:url(' . e(asset_url($s['photo'])) . ')' : '' ?>"><?php if (!$s['photo']): ?><span>ไม่มีรูป</span><?php endif; ?></div>
    <div class="drop" style="margin-top:12px"><input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-preview="#ph-pv" aria-label="เลือกรูปถ่าย">
      <div class="hint">แนวตั้ง 3 : 4 (เช่น 600 × 800 px) · พื้นหลังโปร่งใส (PNG) จะดูดีที่สุด</div></div>
    <?php if ($s['photo']): ?><label class="chk"><input type="checkbox" name="remove_photo" value="1"> ลบรูปถ่าย</label><?php endif; ?>
    <label class="chk" style="margin-top:14px;font-weight:600"><input type="checkbox" name="is_active" value="1" <?= $s['is_active'] ? 'checked' : '' ?>> แสดงบนเว็บไซต์</label>
    <p style="margin:16px 0 0;display:flex;gap:8px;flex-wrap:wrap"><button class="btn" type="submit">บันทึก</button><a class="btn ghost" href="<?= e(url('admin/staff.php', ['g' => $filter ?: null])) ?>">ยกเลิก</a></p>
    <?php if ($s['id']): ?><p style="margin:12px 0 0"><button class="linkbtn danger" type="submit" form="del-staff">ลบข้อมูลนี้</button></p><?php endif; ?>
  </section></aside>
</div>
</form>
<?php if ($s['id']): ?><form id="del-staff" method="post" data-confirm="ลบข้อมูลบุคลากรนี้ถาวร?"><?= Csrf::field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><input type="hidden" name="g" value="<?= (int) $filter ?>"></form><?php endif; ?>
<div style="height:20px"></div>
<?php endif; ?>

<div class="toolbar" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:12px">
  <nav class="tabs-a" style="margin:0"><a href="<?= e(url('admin/staff.php')) ?>"<?= !$filter ? ' class="on"' : '' ?>>ทุกกลุ่ม</a>
    <?php foreach ($groups as $g): ?><a href="<?= e(url('admin/staff.php', ['g' => $g['id']])) ?>"<?= $filter === (int) $g['id'] ? ' class="on"' : '' ?>><?= e($g['name']) ?> <span class="mute">(<?= (int) $g['people'] ?>)</span></a><?php endforeach; ?></nav>
  <form method="get" style="margin-left:auto;display:flex;gap:6px"><?php if ($filter): ?><input type="hidden" name="g" value="<?= $filter ?>"><?php endif; ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="ค้นหาชื่อ" aria-label="ค้นหาชื่อ"><button class="btn sm ghost" type="submit">ค้นหา</button></form>
</div>
<section class="tbl"><div class="tw"><table style="min-width:760px">
  <thead><tr><th style="width:56px">ลำดับ</th><th>ชื่อ–ตำแหน่ง</th><th>สังกัด</th><th>สถานะ</th><th></th></tr></thead><tbody>
  <?php if (!$rows): ?><tr><td colspan="5" class="empty">ยังไม่มีข้อมูลบุคลากร</td></tr><?php endif; ?>
  <?php $prev = null; foreach ($rows as $r): $ids = $grp[$r['group_id']]; ?>
    <?php if (!$filter && $prev !== $r['group_id']): $prev = $r['group_id']; ?><tr><td colspan="5" style="background:var(--bg);font-weight:600"><?= e($r['group_name']) ?></td></tr><?php endif; ?>
    <tr class="row"><td><?= $q === '' ? order_buttons((int) $r['id'], $ids[0] === $r['id'], end($ids) === $r['id'], ['g' => $filter]) : '' ?></td>
      <td><div class="slide-row"><div class="person-th" style="<?= $r['photo'] ? 'background-image:url(' . e(asset_url($r['photo'])) . ')' : '' ?>"></div>
        <div><b><?= e($r['name']) ?></b><div class="small mute"><?= e(str_replace("\n", ' · ', $r['position'])) ?></div></div></div></td>
      <td class="small mute"><?= $r['unit_name'] ? e(unit_title(['name' => $r['unit_name'], 'kind' => $r['unit_kind']])) : '—' ?></td>
      <td><?= status_pill($r['is_active'] ? ['แสดง', '#e2f3e8', '#1d7a3e'] : ['ซ่อน', '#eceef3', '#6f6264']) ?></td>
      <td class="r"><div class="acts-cell">
        <form method="post"><?= Csrf::field() ?><input type="hidden" name="act" value="toggle"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="g" value="<?= (int) $filter ?>"><button class="linkbtn" type="submit"><?= $r['is_active'] ? 'ซ่อน' : 'แสดง' ?></button></form>
        <a class="btn sm ghost" href="<?= e(url('admin/staff.php', ['act' => 'edit', 'id' => $r['id'], 'g' => $filter ?: null])) ?>">แก้ไข</a></div></td></tr>
  <?php endforeach; ?>
  </tbody></table></div></section>
<?php admin_footer();
