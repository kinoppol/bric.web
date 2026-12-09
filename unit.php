<?php
declare(strict_types=1);

/* เว็บไซต์ย่อยหน่วยงาน — เทมเพลตเดียวใช้ได้ทุกแผนกวิชา/ฝ่าย/งาน */

require __DIR__ . '/app/bootstrap.php';

$u = Database::one('SELECT u.*, p.name AS parent_name, p.slug AS parent_slug FROM units u LEFT JOIN units p ON p.id = u.parent_id
                    WHERE u.slug = ? AND u.is_active = 1', [input('u')]);
if (!$u) {
    abort(404, 'ไม่พบหน่วยงานนี้');
}
$g      = unit_group($u['group_key']);
$isDept = $u['kind'] === 'department';
$title  = unit_title($u);
$news   = latest_news(6, null, (int) $u['id']);
$works  = $u['kind'] === 'division' ? Database::all("SELECT * FROM units WHERE parent_id = ? AND is_active = 1 ORDER BY sort, name", [$u['id']]) : [];
try {
    $staff = Database::all('SELECT * FROM staff WHERE unit_id = ? AND is_active = 1 ORDER BY sort, id', [$u['id']]);
} catch (Throwable) {
    $staff = [];
}
$parentLabel = $isDept ? 'แผนกวิชา' : ($u['parent_name'] ?? UNIT_KINDS[$u['kind']] ?? 'หน่วยงาน');
$parentHref  = $u['parent_slug'] ? unit_url(['slug' => $u['parent_slug']]) : url('units.php') . ($isDept ? '#depts' : '#divisions');

// แยกบรรทัด "Facebook: url" ออกจากข้อมูลติดต่อ เพื่อแสดงเป็นปุ่ม
$contact = (string) $u['contact'];
$fb = '';
if (preg_match('~^\s*facebook\s*:\s*(https?://\S+)\s*$~mi', $contact, $m)) {
    $fb = $m[1];
    $contact = trim(str_replace($m[0], '', $contact));
}

$sections = ['about' => $isDept ? 'เกี่ยวกับแผนก' : 'เกี่ยวกับหน่วยงาน']
    + ($works ? ['works' => 'งานในสังกัด'] : [])
    + ($staff ? ['people' => 'บุคลากร'] : [])
    + ['news' => 'ข่าวและกิจกรรม', 'contact' => 'ติดต่อ'];

$pageTitle  = $title;
$metaDesc   = str_limit((string) $u['intro'], 160) ?: null;
$nav        = $isDept ? 'unit.php?u=' . $u['slug'] : 'units.php';
$popupWhere = 'unit';
require BASE_PATH . '/app/views/header.php';
?>
<section class="unit-hero" style="--g:<?= e($g['color']) ?>;--gt:<?= e($g['tint']) ?>">
  <div class="wrap">
    <div class="unit-ic"><?= icon3d($g['icon3d'], 60) ?></div>
    <div>
      <nav class="crumb" aria-label="เส้นทาง"><a href="<?= e(url()) ?>">หน้าแรก</a><span aria-hidden="true">›</span><a href="<?= e($parentHref) ?>"><?= e($parentLabel) ?></a><span aria-hidden="true">›</span><span><?= e($u['name']) ?></span></nav>
      <h1><?= e($title) ?></h1>
      <?php if ($u['name_en']): ?><div class="en"><?= e($u['name_en']) ?></div><?php endif; ?>
      <?php if ($isDept): ?><div class="chips"><span><?= e($g['label']) ?></span><?php foreach (['ปวช.', 'ปวส.'] as $c): ?><span><?= $c ?></span><?php endforeach; ?></div><?php endif; ?>
    </div>
  </div>
</section>

<nav class="unit-nav" aria-label="เมนูหน่วยงาน" style="--g:<?= e($g['color']) ?>;--gt:<?= e($g['tint']) ?>"><div class="wrap">
  <?php foreach ($sections as $id => $label): ?><a href="#<?= $id ?>"><?= e($label) ?></a><?php endforeach; ?>
  <a href="<?= e(url('news.php', ['u' => $u['slug']])) ?>">ข่าวทั้งหมด</a>
  <?php if ($fb): ?><a href="<?= e($fb) ?>" target="_blank" rel="noopener">Facebook ↗</a><?php endif; ?>
</div></nav>

<div class="wrap pg" style="--g:<?= e($g['color']) ?>;--gt:<?= e($g['tint']) ?>">
  <div class="pg-main">
    <div class="about-u unit-sec" id="about">
      <div class="img"<?= $u['cover'] ? ' data-sk' : '' ?> style="background-color:<?= e($g['tint']) ?>;<?= $u['cover'] ? 'background-image:url(' . e(upload_url($u['cover'])) . ')' : '' ?>">
        <?php if (!$u['cover']): ?><?= icon3d($g['icon3d'], 96) ?><?php endif; ?>
      </div>
      <div>
        <h2>เกี่ยวกับ<?= $isDept ? 'แผนก' : 'หน่วยงาน' ?></h2>
        <div class="prose" style="font-size:1rem;color:var(--mute)"><?= $u['intro'] ? text_to_html($u['intro']) : '<p>' . e($title) . ' ' . e(Settings::get('site_name')) . '</p>' ?></div>
      </div>
    </div>

    <?php if ($works): ?>
    <section class="unit-sec" id="works">
      <h2>งานในสังกัด</h2>
      <div class="cards">
        <?php foreach ($works as $w): ?>
          <a class="card" href="<?= e(unit_url($w)) ?>"><div class="c"><div class="t"><?= e($w['name']) ?></div><div class="m"><?= e(str_limit((string) $w['intro'], 80) ?: 'ดูหน้าหน่วยงาน →') ?></div></div></a>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <?php if ($staff): ?>
    <section class="unit-sec" id="people">
      <h2>บุคลากร</h2>
      <div class="people">
        <?php foreach ($staff as $s): ?>
          <div class="person"><div class="ph"<?= staff_photo_attr($s) ?> role="img" aria-label="<?= e($s['name']) ?>"></div>
            <div class="n"><?= e($s['name']) ?></div><div class="p"><?= e($s['position']) ?></div></div>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <section class="unit-sec" id="news">
      <div class="h"><h2 style="margin:0">ข่าวและกิจกรรม</h2><a href="<?= e(url('news.php', ['u' => $u['slug']])) ?>" style="font-weight:600;text-decoration:none;font-size:.9375rem">ทั้งหมด →</a></div>
      <?php if (!$news): ?><p class="empty">ยังไม่มีข่าวของหน่วยงานนี้</p><?php endif; ?>
      <div class="cards">
        <?php foreach ($news as $n): ?>
          <a class="card" href="<?= e(news_url($n)) ?>">
            <div class="img"<?= news_cover_attr($n) ?>></div>
            <div class="c"><div class="m"><?= e(thai_date($n['published_at'], 'long')) ?></div><div class="t"><?= e($n['title']) ?></div></div>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
  </div>

  <aside class="pg-side">
    <div class="box unit-sec" id="contact">
      <h3>ติดต่อ<?= $isDept ? 'แผนก' : 'หน่วยงาน' ?></h3>
      <div style="font-size:.9375rem;line-height:1.9;color:var(--mute)"><?= $contact !== '' ? nl2br(e($contact), false) : e(Settings::get('site_name')) . '<br>โทร ' . e(Settings::get('phone')) ?></div>
      <?php if ($fb): ?><a class="btn-unit" href="<?= e($fb) ?>" target="_blank" rel="noopener">เพจ Facebook <?= $isDept ? 'แผนก' : 'หน่วยงาน' ?></a><?php endif; ?>
      <a class="btn-unit" style="background:#fff;color:var(--g)!important;box-shadow:inset 0 0 0 2px var(--g)" href="<?= e(url('contact.php', ['to' => $u['slug']])) ?>">ส่งข้อความถึงวิทยาลัย</a>
    </div>
    <?php if ($isDept && ($siblings = Database::all("SELECT slug, name FROM units WHERE kind = 'department' AND is_active = 1 AND group_key = ? AND id <> ? ORDER BY sort, name", [$u['group_key'], $u['id']]))): ?>
      <div class="box"><h3><?= e($g['label']) ?></h3><?php foreach ($siblings as $s): ?><a class="row" href="<?= e(unit_url($s)) ?>"><?= e($s['name']) ?></a><?php endforeach; ?></div>
    <?php elseif ($u['parent_name']): ?>
      <div class="box"><h3>สังกัด</h3><a class="row" href="<?= e($parentHref) ?>"><?= e($u['parent_name']) ?> →</a></div>
    <?php endif; ?>
  </aside>
</div>
<?php require BASE_PATH . '/app/views/footer.php';
