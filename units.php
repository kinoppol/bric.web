<?php
declare(strict_types=1);

/* หน่วยงานทั้งหมด — แผนกวิชาตามประเภทวิชา และฝ่าย/งาน */

require __DIR__ . '/app/bootstrap.php';

$groups    = departments_by_group();
$divisions = divisions_with_works();

$pageTitle  = 'แผนกวิชาและหน่วยงาน';
$nav        = 'units.php';
$popupWhere = 'site';
require BASE_PATH . '/app/views/header.php';
page_hero('แผนกวิชาและหน่วยงาน', [['หน่วยงาน', null]], 'สาขาวิชาที่เปิดสอนระดับ ปวช. ปวส. และฝ่ายงานภายในวิทยาลัย');
?>
<section class="blk" id="depts">
  <div class="wrap">
    <div class="blk-h"><div><p class="kicker">Programs</p><h2 class="h2">แผนกวิชา</h2></div></div>
    <div class="dgrid">
      <?php foreach ($groups as $key => $depts): $g = unit_group($key); ?>
        <div class="dg" style="--g:<?= e($g['color']) ?>;--gt:<?= e($g['tint']) ?>">
          <div class="dg-h"><span class="dg-ic"><?= icon3d($g['icon3d'], 42) ?></span>
            <div><h3><?= e($g['label']) ?></h3><span><?= count($depts) ?> แผนกวิชา</span></div></div>
          <ul><?php foreach ($depts as $d): ?><li><a href="<?= e(unit_url($d)) ?>"><?= e($d['name']) ?></a></li><?php endforeach; ?></ul>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<section class="blk about-blk" id="divisions">
  <div class="wrap">
    <div class="blk-h"><div><p class="kicker">Administration</p><h2 class="h2">ฝ่ายและงาน</h2></div></div>
    <div class="dgrid">
      <?php foreach ($divisions as $d): ?>
        <div class="dg" style="--g:var(--p);--gt:var(--p-soft)">
          <div class="dg-h"><span class="dg-ic"><?= icon3d('g-org', 42) ?></span>
            <div><h3><a href="<?= e(unit_url($d)) ?>" style="color:inherit;text-decoration:none"><?= e($d['name']) ?></a></h3><span><?= count($d['works']) ?> งาน</span></div></div>
          <ul><?php foreach ($d['works'] as $w): ?><li><a href="<?= e(unit_url($w)) ?>"><?= e($w['name']) ?></a></li><?php endforeach; ?></ul>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php require BASE_PATH . '/app/views/footer.php';
