<?php
/**
 * ส่วนท้ายเว็บไซต์ + ป๊อปอัพ (แสดงวันละ 1 ครั้งต่อผู้เข้าชม)
 * ลิงก์ทุกกลุ่มแก้ไขได้ที่ระบบจัดการ › ลิงก์และแบนเนอร์
 * @var string $popupWhere
 */
$siteName = Settings::get('site_name');
$popup    = active_popup($popupWhere ?? 'site');
$visits   = visit_counter();
$address  = Settings::get('address', '[ที่อยู่วิทยาลัย]');
$map      = Settings::get('map_embed_url');
$footLinks = links_by_group('footer');
$network  = links_by_group('network');
$socials  = $GLOBALS['_socials'] ?? [];
$aboutMenu = null;
foreach (menu_tree() as $m) {
    if (count($m['children']) >= 4 && !$m['auto']) {
        $aboutMenu = $m;   // เมนูกลุ่มแรกที่มีเมนูย่อย (ปกติคือ "เกี่ยวกับวิทยาลัย")
        break;
    }
}
?>
</main>

<footer class="ft">
  <?php if ($footLinks): ?>
  <div class="ft-strip"><div class="wrap ft-strip-in">
    <span class="t">หน่วยงานที่เกี่ยวข้อง</span>
    <?php foreach ($footLinks as $l): ?><a href="<?= e(link_href($l['url'])) ?>"<?= ext_attr($l['url']) ?>><?= e($l['title']) ?></a><?php endforeach; ?>
  </div></div>
  <?php endif; ?>
  <div class="wrap ft-grid">
    <div class="ft-brand">
      <div class="ft-logo"><img src="<?= e(asset_url(Settings::get('site_logo') ?: 'assets/bric/logo-full.jpg')) ?>" alt="" width="64" height="64">
        <div><div class="n"><?= e($siteName) ?></div><div class="en"><?= e(Settings::get('site_name_en')) ?></div></div></div>
      <p class="ft-motto">“<?= e(Settings::get('motto', 'ฝีมือดี มีคุณธรรม ทำงานเป็น เน้นคุณภาพ')) ?>”</p>
      <address>
        <?= nl2br(e($address), false) ?>
        <?php if ($p = Settings::get('phone')): ?><br>โทรศัพท์ <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $p)) ?>"><?= e($p) ?></a><?php endif; ?>
        <?php if ($fx = Settings::get('fax')): ?><br>โทรสาร <?= e($fx) ?><?php endif; ?>
        <?php if ($m = Settings::get('email')): ?><br>อีเมล <a href="mailto:<?= e($m) ?>"><?= e($m) ?></a><?php endif; ?>
        <?php if ($h = Settings::get('office_hours')): ?><br>เวลาทำการ <?= e($h) ?><?php endif; ?>
      </address>
      <?php if ($socials): ?><div class="ft-soc"><?php foreach ($socials as $name => [$href, $ic]): ?><a href="<?= e($href) ?>" target="_blank" rel="noopener" aria-label="<?= e($name) ?>"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round" aria-hidden="true"><path d="<?= e($ic) ?>"/></svg></a><?php endforeach; ?></div><?php endif; ?>
    </div>
    <?php if ($aboutMenu): ?>
    <div><h2 class="ft-h"><?= e($aboutMenu['label']) ?></h2><ul class="ft-ul">
      <?php foreach (array_slice($aboutMenu['children'], 0, 8) as $k): ?><li><a href="<?= e($k['href']) ?>"<?= ext_attr($k['url'], $k['new_tab']) ?>><?= e($k['label']) ?></a></li><?php endforeach; ?>
    </ul></div>
    <?php endif; ?>
    <div><h2 class="ft-h">บริการข้อมูล</h2><ul class="ft-ul">
      <li><a href="<?= e(url('news.php', ['cat' => 'procurement'])) ?>">ข่าวจัดซื้อจัดจ้าง</a></li>
      <li><a href="<?= e(url('news.php', ['cat' => 'jobs'])) ?>">รับสมัครงาน</a></li>
      <li><a href="<?= e(url('documents.php')) ?>">เอกสารเผยแพร่</a></li>
      <li><a href="<?= e(url('staff.php')) ?>">ทำเนียบบุคลากร</a></li>
      <li><a href="<?= e(page_url('ita')) ?>">ITA คุณธรรมและความโปร่งใส</a></li>
      <li><a href="<?= e(url('contact.php', ['t' => 'complaint'])) ?>">แจ้งเรื่องร้องเรียน</a></li>
      <li><a href="<?= e(url('contact.php', ['t' => 'corruption'])) ?>">แจ้งเบาะแสการทุจริต</a></li>
      <li><a href="<?= e(page_url('privacy')) ?>">นโยบายคุ้มครองข้อมูลส่วนบุคคล</a></li>
    </ul></div>
    <div>
      <?php if ($network): ?>
      <h2 class="ft-h">อาชีวศึกษาจังหวัดบุรีรัมย์</h2><ul class="ft-ul">
        <?php foreach ($network as $l): ?><li><a href="<?= e(link_href($l['url'])) ?>"<?= ext_attr($l['url']) ?>><?= e($l['title']) ?></a></li><?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>
  </div>
  <?php if ($map): ?>
  <div class="wrap ft-map"><iframe src="<?= e($map) ?>" title="แผนที่ <?= e($siteName) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe></div>
  <?php endif; ?>
  <div class="ft-bot"><div class="wrap ft-bot-in">
    <span>© <?= date('Y') + 543 ?> <?= e($siteName) ?> · <?= e(Settings::get('affiliation')) ?></span>
    <span class="ft-visit"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>ผู้เข้าชม <?= number_format($visits) ?> ครั้ง</span>
  </div></div>
</footer>

<?php
$tbApply = Settings::get('apply_url') ?: page_url('admission');
$tbNav   = $nav ?? '';
$tbIco = fn(string $d) => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg>';
?>
<nav class="tabbar" aria-label="เมนูลัด">
  <a href="<?= e(url()) ?>"<?= $tbNav === 'home' ? ' class="on" aria-current="page"' : '' ?>><?= $tbIco('M3 11 12 4l9 7M5 10v10h5v-6h4v6h5V10') ?><span>หน้าแรก</span></a>
  <a href="<?= e(url('news.php')) ?>"<?= str_starts_with($tbNav, 'news') ? ' class="on" aria-current="page"' : '' ?>><?= $tbIco('M4 5h13v14H6a2 2 0 0 1-2-2zM17 9h3v8a2 2 0 0 1-2 2M8 9h5M8 13h5') ?><span>ข่าวสาร</span></a>
  <a class="tb-apply" href="<?= e($tbApply) ?>"<?= ext_attr($tbApply) ?>><span class="tb-fab"><?= $tbIco('M22 9 12 4 2 9l10 5 10-5zM6 11v5c2 2 10 2 12 0v-5') ?></span><span>สมัครเรียน</span></a>
  <a href="<?= e(url('contact.php')) ?>"<?= str_starts_with($tbNav, 'contact') ? ' class="on" aria-current="page"' : '' ?>><?= $tbIco('M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2') ?><span>ติดต่อ</span></a>
  <button type="button" data-open-drawer aria-controls="drawer"><?= $tbIco('M4 7h16M4 12h16M4 17h16') ?><span>เมนู</span></button>
</nav>
<a class="to-top" href="#top" aria-label="กลับขึ้นด้านบน"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m6 15 6-6 6 6"/></svg></a>

<?php if ($popup): ?>
<div class="popup" id="popup" role="dialog" aria-modal="true" aria-labelledby="pp-t" data-key="popup-<?= (int) $popup['id'] ?>-<?= e(substr(sha1($popup['updated_at']), 0, 6)) ?>" hidden>
  <div class="popup-box">
    <button type="button" class="popup-x" data-close aria-label="ปิด">✕</button>
    <?php if ($popup['image']): ?>
      <img class="popup-img" data-sk src="<?= e(upload_url($popup['image'])) ?>" alt="<?= e($popup['title']) ?>">
    <?php else: ?>
      <div class="popup-ph"><div><?= e($popup['title']) ?></div></div>
    <?php endif; ?>
    <div class="popup-c"><h2 id="pp-t"><?= e($popup['title']) ?></h2><?php if ($popup['body']): ?><p><?= e($popup['body']) ?></p><?php endif; ?></div>
    <div class="popup-a">
      <button type="button" class="btn-line" data-close>ปิดหน้าต่าง</button>
      <?php if ($popup['link_url']): ?><a class="btn-main" href="<?= e($popup['link_url']) ?>">อ่านรายละเอียด</a><?php endif; ?>
    </div>
  </div>
</div>
<?php endif; ?>
<script src="<?= e(url('assets/site.js')) ?>?v=b11"></script>
</body>
</html>
