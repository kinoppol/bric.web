<?php
declare(strict_types=1);

/* เอกสารเผยแพร่ — หมวดเอกสาร + รายการเอกสาร (อัปโหลดไฟล์ หรือใส่ลิงก์ Google Drive / e-Book) */

require __DIR__ . '/_init.php';
$me = Auth::require('admin');
Csrf::verify();

$tab = input('tab') === 'cats' ? 'cats' : 'docs';
$id  = input_int('id');
$act = input('act');

/* ---------------- หมวดเอกสาร ---------------- */
if ($tab === 'cats') {
    $old = $id ? Database::one('SELECT * FROM doc_categories WHERE id = ?', [$id]) : null;
    if ($id && !$old) {
        abort(404, 'ไม่พบหมวดนี้');
    }
    if (is_post()) {
        $back = url('admin/documents.php', ['tab' => 'cats']);
        if ($act === 'delete' && $old) {
            $n = (int) Database::value('SELECT COUNT(*) FROM documents WHERE category_id = ?', [$id]);
            if ($n) {
                flash('err', 'หมวดนี้ยังมีเอกสาร ' . $n . ' รายการ — ย้ายหรือลบเอกสารก่อน');
            } else {
                Database::delete('doc_categories', $id);
                flash('ok', 'ลบหมวด "' . $old['name'] . '" แล้ว');
            }
            redirect($back);
        }
        if (($act === 'up' || $act === 'down') && $old) {
            admin_reorder('doc_categories', $id, $act);
            redirect($back);
        }
        $slug = strtolower(preg_replace('~[^a-z0-9-]+~i', '-', input('slug')));
        $slug = trim($slug, '-') ?: 'cat-' . substr(bin2hex(random_bytes(3)), 0, 6);
        $data = ['name' => mb_substr(input('name'), 0, 160), 'slug' => substr($slug, 0, 60), 'description' => mb_substr(input('description'), 0, 500),
                 'is_active' => (int) !empty($_POST['is_active'])];
        if ($data['name'] === '') {
            flash('err', 'กรุณากรอกชื่อหมวด');
        } elseif (Database::value('SELECT 1 FROM doc_categories WHERE slug = ? AND id <> ?', [$data['slug'], $id])) {
            flash('err', 'รหัสหมวด "' . $data['slug'] . '" ซ้ำกับหมวดอื่น');
        } else {
            $old ? Database::update('doc_categories', $data, $id)
                 : Database::insert('doc_categories', $data + ['sort' => (int) Database::value('SELECT COALESCE(MAX(sort),0)+1 FROM doc_categories')]);
            flash('ok', 'บันทึกหมวด "' . $data['name'] . '" แล้ว');
            redirect($back);
        }
        redirect(url('admin/documents.php', ['tab' => 'cats', 'act' => $id ? 'edit' : 'new', 'id' => $id ?: null]));
    }
    $cats = doc_categories(true);
    $all  = Database::all('SELECT c.*, (SELECT COUNT(*) FROM documents d WHERE d.category_id = c.id) AS docs FROM doc_categories c ORDER BY sort, id');
    $editing = $act === 'new' || $old;
    $c = $old ?? ['id' => 0, 'name' => '', 'slug' => '', 'description' => '', 'is_active' => 1];
    admin_header('หมวดเอกสารเผยแพร่', 'documents', 'เอกสารเผยแพร่ › หมวดเอกสาร');
    ?>
<div class="head"><div><h1>เอกสารเผยแพร่</h1><p>หมวดเอกสารแสดงเป็นเมนูย่อยของ "เอกสารเผยแพร่" โดยอัตโนมัติ</p></div>
  <div class="acts"><a class="btn big" href="<?= e(url('admin/documents.php', ['tab' => 'cats', 'act' => 'new'])) ?>">+ เพิ่มหมวด</a></div></div>
<nav class="tabs-a"><a href="<?= e(url('admin/documents.php')) ?>">เอกสาร</a><a class="on" href="<?= e(url('admin/documents.php', ['tab' => 'cats'])) ?>">หมวดเอกสาร</a></nav>
<?php if ($editing): ?>
<form method="post" class="card" style="margin-bottom:18px"><?= Csrf::field() ?><input type="hidden" name="tab" value="cats"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
  <h2><?= $c['id'] ? 'แก้ไขหมวด' : 'เพิ่มหมวดใหม่' ?></h2>
  <div class="grid2">
    <div><label class="f" for="cn">ชื่อหมวด</label><input id="cn" name="name" value="<?= e($c['name']) ?>" maxlength="160" required placeholder="เช่น รายงานการประเมินตนเอง (SAR)"></div>
    <div><label class="f" for="cs">รหัสหมวด (ภาษาอังกฤษ) <span class="opt">ใช้ในลิงก์ documents.php?c=…</span></label><input id="cs" name="slug" value="<?= e($c['slug']) ?>" maxlength="60" pattern="[A-Za-z0-9\-]+" placeholder="เช่น sar"></div>
  </div>
  <label class="f" for="cd">คำอธิบาย <span class="opt">(ไม่บังคับ)</span></label><input id="cd" name="description" value="<?= e($c['description']) ?>" maxlength="500">
  <label class="chk" style="margin-top:12px"><input type="checkbox" name="is_active" value="1" <?= $c['is_active'] ? 'checked' : '' ?>> แสดงหมวดนี้บนเว็บไซต์</label>
  <p style="margin:16px 0 0;display:flex;gap:8px"><button class="btn" type="submit">บันทึก</button><a class="btn ghost" href="<?= e(url('admin/documents.php', ['tab' => 'cats'])) ?>">ยกเลิก</a></p>
</form>
<?php endif; ?>
<section class="tbl"><div class="tw"><table style="min-width:640px">
  <thead><tr><th style="width:56px">ลำดับ</th><th>หมวด</th><th>เอกสาร</th><th>สถานะ</th><th></th></tr></thead><tbody>
  <?php foreach ($all as $i => $r): ?>
    <tr class="row"><td><?= order_buttons((int) $r['id'], $i === 0, $i === count($all) - 1, ['tab' => 'cats']) ?></td>
      <td><b><?= e($r['name']) ?></b><div class="small mute"><?= e($r['slug']) ?><?= $r['description'] ? ' · ' . e(str_limit($r['description'], 60)) : '' ?></div></td>
      <td><a href="<?= e(url('admin/documents.php', ['c' => $r['id']])) ?>"><?= (int) $r['docs'] ?> รายการ</a></td>
      <td><?= status_pill($r['is_active'] ? ['แสดง', '#e2f3e8', '#1d7a3e'] : ['ซ่อน', '#eceef3', '#6f6264']) ?></td>
      <td class="r"><div class="acts-cell">
        <?php if (!$r['docs']): ?><form method="post" data-confirm="ลบหมวดนี้?"><?= Csrf::field() ?><input type="hidden" name="tab" value="cats"><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="linkbtn danger" type="submit">ลบ</button></form><?php endif; ?>
        <a class="btn sm ghost" href="<?= e(url('admin/documents.php', ['tab' => 'cats', 'act' => 'edit', 'id' => $r['id']])) ?>">แก้ไข</a></div></td></tr>
  <?php endforeach; ?>
  </tbody></table></div></section>
<?php
    admin_footer();
    exit;
}

/* ---------------- เอกสาร ---------------- */
$old = $id ? Database::one('SELECT * FROM documents WHERE id = ?', [$id]) : null;
if ($id && !$old) {
    abort(404, 'ไม่พบเอกสารนี้');
}
$filter = input_int('c');
$cats   = Database::all('SELECT * FROM doc_categories ORDER BY sort, id');
if (!$cats) {
    flash('err', 'ยังไม่มีหมวดเอกสาร — เพิ่มหมวดก่อน');
    redirect(url('admin/documents.php', ['tab' => 'cats', 'act' => 'new']));
}

if (is_post()) {
    $back = url('admin/documents.php', ['c' => $filter ?: null]);
    if ($act === 'delete' && $old) {
        Database::delete('documents', $id);
        delete_upload($old['file']);
        flash('ok', 'ลบเอกสาร "' . $old['title'] . '" แล้ว');
        redirect($back);
    }
    if ($act === 'toggle' && $old) {
        Database::update('documents', ['is_active' => $old['is_active'] ? 0 : 1], $id);
        redirect($back);
    }
    if (($act === 'up' || $act === 'down') && $old) {
        admin_reorder('documents', $id, $act, 'category_id = ?', [$old['category_id']]);
        redirect($back);
    }
    $data = [
        'category_id' => input_int('category_id'),
        'title'       => mb_substr(input('title'), 0, 255),
        'year'        => mb_substr(input('year'), 0, 10),
        'url'         => mb_substr(input('url'), 0, 1000),
        'is_active'   => (int) !empty($_POST['is_active']),
    ];
    $errors = [];
    if (!in_array($data['category_id'], array_map('intval', array_column($cats, 'id')), true)) {
        $errors[] = 'กรุณาเลือกหมวดเอกสาร';
    }
    if ($data['title'] === '') {
        $errors[] = 'กรุณากรอกชื่อเอกสาร';
    }
    if ($data['url'] !== '' && !preg_match('~^(https?://|uploads/|assets/)~i', $data['url'])) {
        $errors[] = 'ลิงก์ต้องขึ้นต้นด้วย http:// หรือ https://';
    }
    try {
        $file = handle_doc_upload('file');
    } catch (RuntimeException $ex) {
        $errors[] = $ex->getMessage();
        $file = null;
    }
    $removeFile = !empty($_POST['remove_file']);
    if (!$file && $data['url'] === '' && (!$old || !$old['file'] || $removeFile)) {
        $errors[] = 'กรุณาอัปโหลดไฟล์ หรือใส่ลิงก์เอกสาร';
    }
    if ($errors) {
        if ($file) {
            delete_upload($file);
        }
        $_SESSION['_doc_form'] = $_POST;
        flash('err', implode("\n", $errors));
        redirect(url('admin/documents.php', ['act' => $id ? 'edit' : 'new', 'id' => $id ?: null, 'c' => $filter ?: null]));
    }
    if ($file) {
        $data['file'] = $file;
    } elseif ($removeFile) {
        $data['file'] = null;
    }
    if ($old) {
        if (($old['category_id'] ?? 0) != $data['category_id']) {
            $data['sort'] = (int) Database::value('SELECT COALESCE(MAX(sort),0)+1 FROM documents WHERE category_id = ?', [$data['category_id']]);
        }
        Database::update('documents', $data, $id);
        if ($file || $removeFile) {
            delete_upload($old['file']);
        }
    } else {
        Database::insert('documents', $data + ['sort' => (int) Database::value('SELECT COALESCE(MAX(sort),0)+1 FROM documents WHERE category_id = ?', [$data['category_id']]), 'created_by' => $me['id']]);
    }
    flash('ok', 'บันทึกเอกสาร "' . $data['title'] . '" แล้ว');
    redirect(url('admin/documents.php', ['c' => $filter ?: null]));
}

$editing = $act === 'new' || $old;
$d = $old ?? ['id' => 0, 'category_id' => $filter ?: (int) $cats[0]['id'], 'title' => '', 'year' => (string) (date('Y') + 543), 'url' => '', 'file' => null, 'is_active' => 1];
if (!empty($_SESSION['_doc_form'])) {
    $f = $_SESSION['_doc_form'];
    $d = array_merge($d, ['category_id' => (int) ($f['category_id'] ?? 0), 'title' => (string) ($f['title'] ?? ''), 'year' => (string) ($f['year'] ?? ''),
        'url' => (string) ($f['url'] ?? ''), 'is_active' => (int) !empty($f['is_active'])]);
    unset($_SESSION['_doc_form']);
}
$rows = Database::all('SELECT d.*, c.name AS cat_name FROM documents d JOIN doc_categories c ON c.id = d.category_id'
    . ($filter ? ' WHERE d.category_id = ' . $filter : '') . ' ORDER BY c.sort, c.id, d.sort, d.id');
$counts = array_column(Database::all('SELECT category_id, COUNT(*) n FROM documents GROUP BY category_id'), 'n', 'category_id');

admin_header('เอกสารเผยแพร่', 'documents', 'เอกสารเผยแพร่ › ' . ($editing ? ($d['id'] ? 'แก้ไข' : 'เพิ่มใหม่') : 'ทั้งหมด'));
?>
<div class="head"><div><h1>เอกสารเผยแพร่</h1><p>รายงาน SAR แผนปฏิบัติการ งบการเงิน ITA ฯลฯ — อัปโหลดไฟล์ (สูงสุด 30 MB) หรือใส่ลิงก์ Google Drive / e-Book</p></div>
  <div class="acts"><a class="btn ghost" href="<?= e(url('documents.php')) ?>" target="_blank" rel="noopener"><?= icon('ext', 18) ?> ดูหน้าเว็บ</a><a class="btn big" href="<?= e(url('admin/documents.php', ['act' => 'new', 'c' => $filter ?: null])) ?>">+ เพิ่มเอกสาร</a></div></div>
<nav class="tabs-a"><a class="on" href="<?= e(url('admin/documents.php')) ?>">เอกสาร</a><a href="<?= e(url('admin/documents.php', ['tab' => 'cats'])) ?>">หมวดเอกสาร</a></nav>

<?php if ($editing): ?>
<form method="post" enctype="multipart/form-data" class="card" style="margin-bottom:18px">
  <?= Csrf::field() ?><input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><input type="hidden" name="c" value="<?= (int) $filter ?>">
  <h2><?= $d['id'] ? 'แก้ไขเอกสาร' : 'เพิ่มเอกสาร' ?></h2>
  <label class="f" for="dt">ชื่อเอกสาร</label><input id="dt" name="title" value="<?= e($d['title']) ?>" maxlength="255" required placeholder="เช่น รายงานการประเมินตนเอง ปีการศึกษา 2567">
  <div class="grid2">
    <div><label class="f" for="dc">หมวด</label><select id="dc" name="category_id"><?php foreach ($cats as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) $d['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div><label class="f" for="dy">ปี (พ.ศ.) <span class="opt">(ไม่บังคับ)</span></label><input id="dy" name="year" value="<?= e($d['year']) ?>" maxlength="10" inputmode="numeric"></div>
  </div>
  <label class="f" for="df">ไฟล์เอกสาร <span class="opt">PDF, Word, Excel, PowerPoint หรือ ZIP</span></label>
  <div class="drop"><input id="df" type="file" name="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip">
    <?php if ($d['file']): ?><div class="hint">ไฟล์ปัจจุบัน: <a href="<?= e(upload_url($d['file'])) ?>" target="_blank" rel="noopener"><?= e(basename($d['file'])) ?></a> — เลือกไฟล์ใหม่เพื่อแทนที่
      <label class="chk" style="display:inline-flex;margin-left:8px"><input type="checkbox" name="remove_file" value="1"> ลบไฟล์นี้</label></div><?php endif; ?></div>
  <label class="f" for="du">หรือ ลิงก์เอกสาร <span class="opt">(Google Drive, heyzine, เว็บไซต์อื่น)</span></label>
  <input id="du" name="url" value="<?= e($d['url']) ?>" maxlength="1000" placeholder="https://drive.google.com/…">
  <div class="hint">ถ้ามีทั้งไฟล์และลิงก์ เว็บไซต์จะเปิดไฟล์ที่อัปโหลดก่อน</div>
  <label class="chk" style="margin-top:12px"><input type="checkbox" name="is_active" value="1" <?= $d['is_active'] ? 'checked' : '' ?>> แสดงเอกสารนี้บนเว็บไซต์</label>
  <p style="margin:16px 0 0;display:flex;gap:8px;flex-wrap:wrap"><button class="btn" type="submit">บันทึก</button><a class="btn ghost" href="<?= e(url('admin/documents.php', ['c' => $filter ?: null])) ?>">ยกเลิก</a>
    <?php if ($d['id']): ?><button class="linkbtn danger" type="submit" form="del-doc" style="margin-left:auto">ลบเอกสารนี้</button><?php endif; ?></p>
</form>
<?php if ($d['id']): ?><form id="del-doc" method="post" data-confirm="ลบเอกสารนี้ถาวร?"><?= Csrf::field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><input type="hidden" name="c" value="<?= (int) $filter ?>"></form><?php endif; ?>
<?php endif; ?>

<nav class="tabs-a"><a href="<?= e(url('admin/documents.php')) ?>"<?= !$filter ? ' class="on"' : '' ?>>ทุกหมวด</a>
  <?php foreach ($cats as $c): ?><a href="<?= e(url('admin/documents.php', ['c' => $c['id']])) ?>"<?= $filter === (int) $c['id'] ? ' class="on"' : '' ?>><?= e($c['name']) ?> <span class="mute">(<?= (int) ($counts[$c['id']] ?? 0) ?>)</span></a><?php endforeach; ?></nav>
<section class="tbl"><div class="tw"><table style="min-width:760px">
  <thead><tr><th style="width:56px">ลำดับ</th><th>เอกสาร</th><th>ปี</th><th>เปิดดู</th><th>สถานะ</th><th></th></tr></thead><tbody>
  <?php if (!$rows): ?><tr><td colspan="6" class="empty">ยังไม่มีเอกสาร</td></tr><?php endif; ?>
  <?php $prevCat = null; $grp = []; foreach ($rows as $r) { $grp[$r['category_id']][] = $r['id']; }
  foreach ($rows as $r): [$kl, $kc] = document_kind($r); $ids = $grp[$r['category_id']]; ?>
    <?php if (!$filter && $prevCat !== $r['category_id']): $prevCat = $r['category_id']; ?><tr><td colspan="6" style="background:var(--bg);font-weight:600"><?= e($r['cat_name']) ?></td></tr><?php endif; ?>
    <tr class="row"><td><?= order_buttons((int) $r['id'], $ids[0] === $r['id'], end($ids) === $r['id'], ['c' => $filter]) ?></td>
      <td><span class="pill" style="background:<?= e($kc) ?>;color:#fff"><?= e($kl) ?></span> <b><?= e($r['title']) ?></b>
        <div class="small mute"><?= $r['file'] ? 'ไฟล์: ' . e(basename($r['file'])) : e(str_limit($r['url'], 70)) ?></div></td>
      <td class="mute"><?= e($r['year'] ?: '—') ?></td>
      <td class="mute small"><?= $r['file'] ? number_format((int) $r['downloads']) . ' ครั้ง' : '—' ?></td>
      <td><?= status_pill($r['is_active'] ? ['แสดง', '#e2f3e8', '#1d7a3e'] : ['ซ่อน', '#eceef3', '#6f6264']) ?></td>
      <td class="r"><div class="acts-cell">
        <a class="linkbtn" href="<?= e(document_href($r)) ?>" target="_blank" rel="noopener">เปิด</a>
        <form method="post"><?= Csrf::field() ?><input type="hidden" name="act" value="toggle"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="c" value="<?= (int) $filter ?>"><button class="linkbtn" type="submit"><?= $r['is_active'] ? 'ซ่อน' : 'แสดง' ?></button></form>
        <a class="btn sm ghost" href="<?= e(url('admin/documents.php', ['act' => 'edit', 'id' => $r['id'], 'c' => $filter ?: null])) ?>">แก้ไข</a></div></td></tr>
  <?php endforeach; ?>
  </tbody></table></div></section>
<?php admin_footer();
