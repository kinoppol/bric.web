<?php
declare(strict_types=1);

/* หน้าเว็บเนื้อหาคงที่ (ประวัติ วิสัยทัศน์ ข้อมูลพื้นฐาน ITA ฯลฯ) — แก้ไขที่ระบบจัดการ › หน้าเว็บ */

require __DIR__ . '/app/bootstrap.php';

$p = Database::one('SELECT * FROM pages WHERE slug = ?', [input('p')]);
if (!$p || (!$p['is_published'] && !Auth::user())) {
    abort(404, 'ไม่พบหน้านี้');
}
$self = 'page.php?p=' . $p['slug'];
$hit  = menu_find($self);
$crumbs = [];
if ($hit && $hit['top']['url'] !== $self) {
    $top = $hit['top'];
    $crumbs[] = [$top['label'], ($top['url'] !== '' && $top['url'] !== '#') ? $top['href'] : null];
}
$crumbs[] = [$p['title'], null];

$pageTitle  = $p['title'];
$nav        = $self;
$popupWhere = 'site';
require BASE_PATH . '/app/views/header.php';
page_hero($p['title'], $crumbs, '', $p['updated_at'] ? 'ปรับปรุงล่าสุด ' . e(thai_date($p['updated_at'], 'long')) : '');
?>
<div class="wrap pg">
  <article class="pg-main article">
    <?php if (!$p['is_published']): ?><div class="draft-banner">ตัวอย่าง — หน้านี้ยังไม่เผยแพร่</div><?php endif; ?>
    <div class="prose"><?= text_to_html((string) $p['body']) ?></div>
    <?php if ($p['slug'] === 'contact'): ?>
      <p style="margin-top:24px"><a class="btn-main" href="<?= e(url('contact.php')) ?>">ส่งข้อความถึงวิทยาลัย</a></p>
    <?php endif; ?>
    <div class="share">
      <span>แบ่งปัน</span>
      <a href="https://www.facebook.com/sharer/sharer.php?u=<?= rawurlencode(abs_url($self)) ?>" target="_blank" rel="noopener">Facebook</a>
      <a href="https://social-plugins.line.me/lineit/share?url=<?= rawurlencode(abs_url($self)) ?>" target="_blank" rel="noopener">LINE</a>
      <button type="button" onclick="print()">พิมพ์หน้านี้</button>
    </div>
  </article>
  <aside class="pg-side">
    <?php side_nav($self); ?>
    <div class="box"><h3>ติดต่อวิทยาลัย</h3>
      <p style="margin:0;line-height:1.85;color:var(--mute);font-size:.9375rem"><?= nl2br(e(Settings::get('address', '[ที่อยู่วิทยาลัย]')), false) ?>
        <?php if ($ph = Settings::get('phone')): ?><br>โทร <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $ph)) ?>"><?= e($ph) ?></a><?php endif; ?>
        <?php if ($em = Settings::get('email')): ?><br><a href="mailto:<?= e($em) ?>"><?= e($em) ?></a><?php endif; ?></p>
    </div>
  </aside>
</div>
<?php require BASE_PATH . '/app/views/footer.php';
