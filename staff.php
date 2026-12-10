<?php
declare(strict_types=1);

/* ทำเนียบบุคลากร — แยกตามกลุ่ม (ผู้บริหาร ครู เจ้าหน้าที่ ฯลฯ) จัดการที่ระบบจัดการ › บุคลากร */

require __DIR__ . '/app/bootstrap.php';

$groups = staff_groups();
$slug   = input('g');
$q      = mb_substr(trim(input('q')), 0, 60);
$sel    = null;
foreach ($groups as $gr) {
    if ($gr['slug'] === $slug) {
        $sel = $gr;
    }
}
$where  = ['s.is_active = 1'];
$params = [];
if ($sel) {
    $where[]  = 's.group_id = ?';
    $params[] = $sel['id'];
}
if ($q !== '') {
    $where[]  = '(s.name LIKE ? OR s.position LIKE ?)';
    $like     = '%' . addcslashes($q, '%_\\') . '%';
    array_push($params, $like, $like);
}
$rows = Database::all('SELECT s.*, u.name AS unit_name, u.kind AS unit_kind, u.slug AS unit_slug FROM staff s LEFT JOIN units u ON u.id = s.unit_id
                       WHERE ' . implode(' AND ', $where) . ' ORDER BY s.sort, s.id', $params);
$byGroup = [];
foreach ($rows as $r) {
    $byGroup[$r['group_id']][] = $r;
}

$heading    = $sel ? $sel['name'] : 'ทำเนียบบุคลากร';
$pageTitle  = $heading;
$nav        = $sel ? 'staff.php?g=' . $sel['slug'] : 'staff.php';
$popupWhere = 'site';
require BASE_PATH . '/app/views/header.php';
page_hero($heading, $sel ? [['บุคลากร', url('staff.php')], [$sel['name'], null]] : [['บุคลากร', null]], 'ผู้บริหาร ครู และบุคลากรของ' . Settings::get('site_name'));
?>
<div class="wrap" style="padding-top:36px;padding-bottom:80px">
  <div class="filters" style="align-items:center">
    <nav class="pills" aria-label="กลุ่มบุคลากร" style="flex:1 1 auto">
      <a href="<?= e(url('staff.php')) ?>"<?= !$sel ? ' class="on" aria-current="page"' : '' ?>>ทั้งหมด</a>
      <?php foreach ($groups as $gr): ?><a href="<?= e(url('staff.php', ['g' => $gr['slug']])) ?>"<?= $sel && $sel['id'] === $gr['id'] ? ' class="on" aria-current="page"' : '' ?>><?= e($gr['name']) ?></a><?php endforeach; ?>
    </nav>
    <form method="get" role="search" style="display:flex;gap:8px;flex:1 1 280px">
      <?php if ($sel): ?><input type="hidden" name="g" value="<?= e($sel['slug']) ?>"><?php endif; ?>
      <label for="sq" class="sr">ค้นหาชื่อหรือตำแหน่ง</label>
      <input id="sq" type="search" name="q" value="<?= e($q) ?>" placeholder="ค้นหาชื่อ ตำแหน่ง" style="flex:1">
      <button type="submit">ค้นหา</button>
    </form>
  </div>

  <?php if (!$rows): ?>
    <p class="empty">ยังไม่มีข้อมูลบุคลากร<?= $q !== '' ? 'ที่ตรงกับ “' . e($q) . '”' : 'ในกลุ่มนี้' ?></p>
  <?php endif; ?>

  <?php foreach ($groups as $gr): if (empty($byGroup[$gr['id']])) continue; $list = $byGroup[$gr['id']]; $lead = $gr['slug'] === 'executive'; ?>
    <section class="staff-sec">
      <?php if (!$sel): ?><h2><?= e($gr['name']) ?></h2><?php endif; ?>
      <?php if ($lead && count($list) > 1 && $q === ''): $top = array_shift($list); ?>
        <div class="people lead top" style="margin-bottom:20px"><?= staff_card($top) ?></div>
      <?php endif; ?>
      <div class="people<?= $lead ? ' lead' : '' ?>">
        <?php foreach ($list as $s) echo staff_card($s); ?>
      </div>
    </section>
  <?php endforeach; ?>
</div>
<?php
function staff_card(array $s): string
{
    $h = '<div class="person"><div class="ph"' . staff_photo_attr($s) . ' role="img" aria-label="ภาพ ' . e($s['name']) . '"></div>'
       . '<div class="n">' . e($s['name']) . '</div>';
    if ($s['position'] !== '') {
        $h .= '<div class="p">' . nl2br(e($s['position']), false) . '</div>';
    }
    if (!empty($s['unit_slug'])) {
        $h .= '<a class="u" href="' . e(unit_url(['slug' => $s['unit_slug']])) . '">' . e(unit_title(['name' => $s['unit_name'], 'kind' => $s['unit_kind']])) . '</a>';
    }
    $ct = [];
    if ($s['phone'] !== '') {
        $ct[] = '<a href="tel:' . e(preg_replace('/[^0-9+]/', '', $s['phone'])) . '">' . e($s['phone']) . '</a>';
    }
    if ($s['email'] !== '') {
        $ct[] = '<a href="mailto:' . e($s['email']) . '">' . e($s['email']) . '</a>';
    }
    if ($ct) {
        $h .= '<div class="ct">' . implode('<br>', $ct) . '</div>';
    }
    return $h . '</div>';
}
require BASE_PATH . '/app/views/footer.php';
