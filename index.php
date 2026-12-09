<?php
declare(strict_types=1);

/* หน้าแรก — วิทยาลัยการอาชีพบุรีรัมย์ (ทุกส่วนแก้ไข/เปิดปิดได้จากระบบจัดการ) */

require __DIR__ . '/app/bootstrap.php';

$showSec = fn(string $k) => Settings::get($k, '1') === '1';
$cats = public_categories();
$cat = array_key_exists(input('cat'), $cats) ? input('cat') : (isset($cats['hot']) && latest_news(1, 'hot') ? 'hot' : 'pr');
$news = latest_news(5, $cat);
$ticker = latest_news(6, null);
$tickerPick = array_values(array_filter($ticker, fn($n) => in_array($n['category'], ['pr', 'announce', 'hot', 'jobs'], true))) ?: $ticker;
$groups = departments_by_group();
$deptCount = array_sum(array_map('count', $groups));
$gallery = $showSec('home_gallery') ? latest_news(8, 'activity', null, true) : [];
$slides = active_slides();
$services = $showSec('home_services') ? links_by_group('service', 8) : [];
$partners = $showSec('home_partners') ? links_by_group('partner') : [];
$docs = $showSec('home_docs') ? latest_documents(6) : [];
$procure = $showSec('home_docs') ? latest_news(5, 'procurement') : [];
$director = Settings::get('director_name', '[ชื่อ–สกุล]');
$dPhoto = Settings::get('director_photo');
$applyUrl = Settings::get('apply_url') ?: page_url('admission');
$aboutImg = Settings::get('about_image');
$stats = array_filter([
    [Settings::get('stat_programs') ?: (string) $deptCount, 'สาขาวิชาที่เปิดสอน'],
    [Settings::get('stat_students'), 'นักเรียน นักศึกษา'],
    [Settings::get('stat_staff'), 'ครูและบุคลากร'],
    [Settings::get('stat_partners'), 'สถานประกอบการเครือข่าย'],
], fn($s) => $s[0] !== '');

$pageTitle  = '';
$nav        = 'home';
$popupWhere = 'home';
require BASE_PATH . '/app/views/header.php';
?>
<section class="hero">
  <div class="wrap hero-grid">
    <div class="hero-show<?= $slides ? ' has-slides' : '' ?>"<?= $slides ? ' aria-roledescription="carousel" aria-label="ภาพประชาสัมพันธ์"' : '' ?>>
      <?php if ($slides): ?>
        <div class="hs-track">
          <?php foreach ($slides as $i => $sl): $src = asset_url($sl['image']); ?>
          <div class="hs-slide<?= $i === 0 ? ' is-on' : '' ?>" role="group" aria-roledescription="slide" aria-label="<?= $i + 1 ?> จาก <?= count($slides) ?>"<?= $i ? ' aria-hidden="true"' : '' ?>>
            <span class="hs-bg" style="background-image:url(<?= e($src) ?>)"></span>
            <?php if ($sl['link_url'] !== ''): ?><a class="hs-link" href="<?= e(link_href($sl['link_url'])) ?>"<?= ext_attr($sl['link_url']) ?><?= $i ? ' tabindex="-1"' : '' ?>><?php endif; ?>
            <img src="<?= e($src) ?>" alt="<?= e($sl['title']) ?>"<?= $i ? ' loading="lazy"' : '' ?> decoding="async">
            <?php if ($sl['link_url'] !== ''): ?></a><?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>
        <?php if (count($slides) > 1): ?>
        <div class="hs-ctl">
          <button type="button" class="hs-arrow" data-hs="prev" aria-label="ภาพก่อนหน้า"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
          <div class="hs-dots"><?php foreach ($slides as $i => $sl): ?><button type="button" class="hs-dot<?= $i === 0 ? ' on' : '' ?>" data-go="<?= $i ?>" aria-label="<?= e($sl['title']) ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>><span></span></button><?php endforeach; ?></div>
          <button type="button" class="hs-play" data-hs="pause" aria-label="หยุดเลื่อนอัตโนมัติ"><svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true"><path class="i-pause" d="M7 5h3v14H7zM14 5h3v14h-3z" fill="currentColor"/><path class="i-play" d="M8 5l11 7-11 7z" fill="currentColor"/></svg></button>
          <button type="button" class="hs-arrow" data-hs="next" aria-label="ภาพถัดไป"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
        </div>
        <?php endif; ?>
      <?php else: ?>
        <div class="hs-slide is-on"><span class="hs-bg" style="background-image:url(<?= e(asset_url($aboutImg ?: 'assets/bric/history.jpg')) ?>)"></span><img src="<?= e(asset_url($aboutImg ?: 'assets/bric/history.jpg')) ?>" alt="<?= e(Settings::get('site_name')) ?>"></div>
      <?php endif; ?>
    </div>
    <div class="hero-card">
      <img class="hero-seal" src="<?= e(asset_url(Settings::get('site_logo') ?: 'assets/bric/logo-full.jpg')) ?>" alt="" width="88" height="88">
      <p class="hero-kicker"><?= e(Settings::get('hero_kicker', 'ยินดีต้อนรับสู่')) ?></p>
      <h1 class="hero-h1"><?= e(Settings::get('site_name')) ?></h1>
      <p class="hero-en"><?= e(Settings::get('site_name_en')) ?></p>
      <p class="hero-motto"><?= e(Settings::get('motto', 'ฝีมือดี มีคุณธรรม ทำงานเป็น เน้นคุณภาพ')) ?></p>
      <p class="hero-lead"><?= e(Settings::get('hero_lead')) ?></p>
      <div class="hero-cta">
        <a class="btn-main" href="<?= e($applyUrl) ?>"<?= ext_attr($applyUrl) ?>><?= e(Settings::get('apply_label', 'สมัครเรียน')) ?></a>
        <a class="btn-ghost" href="<?= e(page_url('about')) ?>">รู้จักวิทยาลัย</a>
      </div>
    </div>
  </div>
</section>

<?php if ($tickerPick): ?>
<div class="ticker" aria-label="ประกาศล่าสุด"><div class="wrap ticker-in">
  <span class="ticker-tag"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M3 11v2a1 1 0 0 0 1 1h2l5 4V6L6 10H4a1 1 0 0 0-1 1zM15 9a3 3 0 0 1 0 6M18 6a7 7 0 0 1 0 12"/></svg><?= e(Settings::get('ticker_label', 'ประกาศ')) ?></span>
  <div class="ticker-view"><ul class="ticker-list">
    <?php foreach ([...$tickerPick, ...$tickerPick] as $i => $n): ?><li<?= $i >= count($tickerPick) ? ' aria-hidden="true"' : '' ?>><a href="<?= e(news_url($n)) ?>"<?= $i >= count($tickerPick) ? ' tabindex="-1"' : '' ?>><span class="d"><?= e(thai_date($n['published_at'], 'short')) ?></span><?= e($n['title']) ?></a></li><?php endforeach; ?>
  </ul></div>
  <a class="ticker-all" href="<?= e(url('news.php')) ?>">ทั้งหมด</a>
</div></div>
<?php endif; ?>

<?php if ($services): ?>
<section class="svc" aria-label="บริการออนไลน์">
  <div class="wrap svc-grid">
    <?php foreach ($services as $s): ?>
      <a class="svc-i" href="<?= e(link_href($s['url'])) ?>"<?= ext_attr($s['url']) ?>>
        <span class="svc-ic"><?= link_icon($s['icon'] ?: 'link') ?></span>
        <span class="svc-t"><?= e($s['title']) ?></span>
        <?php if ($s['subtitle']): ?><span class="svc-s"><?= e($s['subtitle']) ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php if ($showSec('home_news')): ?>
<section id="news" class="blk">
  <div class="wrap">
    <div class="blk-h">
      <div><p class="kicker">News &amp; Activities</p><h2 class="h2">ข่าวสารและกิจกรรม</h2></div>
      <nav class="pills" aria-label="หมวดข่าว">
        <?php foreach ($cats as $k => $label): ?>
          <a href="<?= e(url('', ['cat' => $k])) ?>#news" class="<?= trim(($k === $cat ? 'on' : '') . ($k === 'hot' ? ' hot' : '')) ?>"<?= $k === $cat ? ' aria-current="true"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
      </nav>
    </div>
    <?php if (!$news): ?>
      <p class="empty">ยังไม่มีข่าวในหมวด<?= e(NEWS_CATEGORIES[$cat]) ?></p>
    <?php else: $lead = $news[0]; [$tag, $color, $tint] = news_tag($lead); ?>
    <div class="news-body">
      <a class="nf" href="<?= e(news_url($lead)) ?>">
        <div class="nf-img"<?= news_cover_attr($lead, $tint) ?>></div>
        <div class="nf-c">
          <span class="tag" style="--t:<?= e($color) ?>"><?= e($tag) ?></span>
          <h3><?= e($lead['title']) ?></h3>
          <?php if ($lead['excerpt']): ?><p><?= e(str_limit($lead['excerpt'], 140)) ?></p><?php endif; ?>
          <span class="nf-d"><?= e(thai_date($lead['published_at'], 'long')) ?></span>
        </div>
      </a>
      <?php foreach (array_slice($news, 1) as $n): [$tag, $color, $tint] = news_tag($n); ?>
        <a class="nc" href="<?= e(news_url($n)) ?>">
          <div class="nc-img"<?= news_cover_attr($n, $tint) ?>><span class="nc-date"><b><?= (int) date('j', strtotime($n['published_at'])) ?></b><?= e(TH_MONTHS_SHORT[(int) date('n', strtotime($n['published_at'])) - 1]) ?></span></div>
          <div class="nc-c"><span class="tag" style="--t:<?= e($color) ?>"><?= e($tag) ?></span><h3><?= e($n['title']) ?></h3></div>
        </a>
      <?php endforeach; ?>
    </div>
    <p class="swipe-hint" aria-hidden="true"></p>
    <?php endif; ?>
    <div class="blk-more"><a class="btn-ghost" href="<?= e(url('news.php', ['cat' => $cat])) ?>">ดูข่าว<?= e($cats[$cat] ?? '') ?>ทั้งหมด</a></div>
  </div>
  <?php if (Facebook::due()): ?><span hidden data-fb-sync="<?= e(url('fb_sync.php')) ?>"></span><?php endif; ?>
</section>
<?php endif; ?>

<?php if ($showSec('home_about')): ?>
<section class="blk about-blk">
  <div class="wrap about-grid">
    <div class="about-l">
      <?php if ($aboutImg): ?><figure class="about-fig"><img src="<?= e(asset_url($aboutImg)) ?>" alt="ภาพวิทยาลัย" loading="lazy" decoding="async"></figure><?php endif; ?>
      <p class="kicker">About the College</p>
      <h2 class="h2"><?= e(Settings::get('about_title', 'ก้าวสู่ช่างฝีมือมืออาชีพ')) ?></h2>
      <p class="about-t"><?= nl2br(e(Settings::get('about_text')), false) ?></p>
      <div class="about-links">
        <a href="<?= e(page_url('history')) ?>">ประวัติวิทยาลัย</a><a href="<?= e(page_url('vision')) ?>">ปรัชญา วิสัยทัศน์ พันธกิจ</a><a href="<?= e(page_url('basic-info')) ?>">ข้อมูลพื้นฐาน 9 ประการ</a><a href="<?= e(url('staff.php')) ?>">บุคลากร</a>
      </div>
      <?php if ($stats): ?>
      <dl class="stats">
        <?php foreach ($stats as [$v, $l]): ?><div><dt><?= e($l) ?></dt><dd data-count="<?= e($v) ?>"><?= e($v) ?></dd></div><?php endforeach; ?>
      </dl>
      <?php endif; ?>
    </div>
    <aside class="dir-card">
      <div class="dir-photo"><?php if ($dPhoto): ?><img src="<?= e(asset_url($dPhoto)) ?>" alt="<?= e($director) ?>" loading="lazy" decoding="async"><?php endif; ?></div>
      <div class="dir-c">
        <p class="kicker">สารจากผู้อำนวยการ</p>
        <?php if ($q = Settings::get('director_quote')): ?><blockquote>“<?= e($q) ?>”</blockquote><?php endif; ?>
        <p class="dir-n"><?= e($director) ?></p>
        <p class="dir-p"><?= e(Settings::get('director_title', 'ผู้อำนวยการ' . Settings::get('site_name'))) ?></p>
        <a class="dir-more" href="<?= e(page_url('director-message')) ?>">อ่านสารฉบับเต็ม →</a>
      </div>
    </aside>
  </div>
</section>
<?php endif; ?>

<?php if ($showSec('home_depts') && $groups): ?>
<section class="blk depts-blk" id="depts">
  <div class="wrap">
    <div class="blk-h"><div><p class="kicker">Programs</p><h2 class="h2">สาขาวิชาที่เปิดสอน</h2></div>
      <p class="blk-sub">ระดับ ปวช. และ ปวส. ทั้งระบบปกติและระบบทวิภาคีร่วมกับสถานประกอบการ</p></div>
    <div class="dgrid">
      <?php foreach ($groups as $key => $depts): $g = unit_group($key); ?>
        <div class="dg" style="--g:<?= e($g['color']) ?>;--gt:<?= e($g['tint']) ?>">
          <div class="dg-h"><span class="dg-ic"><?= icon3d($g['icon3d'], 40) ?></span>
            <div><h3><?= e($g['label']) ?></h3><span><?= count($depts) ?> แผนกวิชา</span></div></div>
          <ul><?php foreach ($depts as $d): ?><li><a href="<?= e(unit_url($d)) ?>"><?= e($d['name']) ?></a></li><?php endforeach; ?></ul>
        </div>
      <?php endforeach; ?>
    </div>
    <p class="swipe-hint" aria-hidden="true"></p>
    <div class="apply-band">
      <div><b><?= e(Settings::get('apply_label', 'สมัครเรียน')) ?></b><span>สมัครด้วยตนเองที่งานทะเบียน หรือสมัครออนไลน์ได้ตลอด 24 ชั่วโมง</span></div>
      <a class="btn-main" href="<?= e($applyUrl) ?>"<?= ext_attr($applyUrl) ?>>สมัครเรียนออนไลน์</a>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($gallery): ?>
<section class="blk gal-blk">
  <div class="wrap">
    <div class="blk-h"><div><p class="kicker">Gallery</p><h2 class="h2">ภาพกิจกรรม</h2></div><a class="more" href="<?= e(url('news.php', ['cat' => 'activity'])) ?>">กิจกรรมทั้งหมด →</a></div>
    <div class="gal" tabindex="0" aria-label="ภาพกิจกรรม (เลื่อนซ้าย–ขวา)">
      <?php foreach ($gallery as $n): ?>
        <a class="gal-i" href="<?= e(news_url($n)) ?>">
          <span class="gal-img" data-sk style="background-image:url(<?= e(upload_url($n['cover'])) ?>)"></span>
          <span class="gal-c"><small><?= e(thai_date($n['published_at'], 'medium')) ?></small><?= e(str_limit($n['title'], 90)) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($docs || $procure): ?>
<section class="blk docs-blk">
  <div class="wrap docs-grid">
    <?php if ($docs): ?>
    <div class="panel">
      <div class="panel-h"><h2>เอกสารเผยแพร่</h2><a href="<?= e(url('documents.php')) ?>">ทั้งหมด →</a></div>
      <ul class="doc-list">
        <?php foreach ($docs as $d): [$kl, $kc] = document_kind($d); ?>
          <li><a href="<?= e(document_href($d)) ?>" target="_blank" rel="noopener"><span class="doc-k" style="--k:<?= e($kc) ?>"><?= e($kl) ?></span><span><b><?= e($d['title']) ?></b><small><?= e($d['cat_name']) ?><?= $d['year'] ? ' · ' . e($d['year']) : '' ?></small></span></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>
    <?php if ($procure): ?>
    <div class="panel">
      <div class="panel-h"><h2>ข่าวจัดซื้อจัดจ้าง</h2><a href="<?= e(url('news.php', ['cat' => 'procurement'])) ?>">ทั้งหมด →</a></div>
      <ul class="date-list">
        <?php foreach ($procure as $n): $t = strtotime($n['published_at']); ?>
          <li><a href="<?= e(news_url($n)) ?>"><span class="dl-d"><b><?= (int) date('j', $t) ?></b><?= e(TH_MONTHS_SHORT[(int) date('n', $t) - 1]) ?> <?= substr((string) (date('Y', $t) + 543), -2) ?></span><span><?= e($n['title']) ?></span></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<?php if ($partners): ?>
<section class="partners" aria-label="หน่วยงานที่เกี่ยวข้อง">
  <div class="wrap"><h2 class="sr">หน่วยงานที่เกี่ยวข้อง</h2>
    <div class="pt-view"><div class="pt-track">
      <?php foreach ([...$partners, ...$partners] as $i => $l): $dup = $i >= count($partners); ?>
        <a class="pt" href="<?= e(link_href($l['url'])) ?>"<?= ext_attr($l['url']) ?> title="<?= e($l['title']) ?>"<?= $dup ? ' aria-hidden="true" tabindex="-1"' : '' ?>>
          <?php if ($l['image']): ?><img src="<?= e(asset_url($l['image'])) ?>" alt="<?= $dup ? '' : e($l['title']) ?>" loading="lazy" decoding="async"><?php else: ?><span><?= e($l['title']) ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div></div>
  </div>
</section>
<?php endif; ?>
<?php require BASE_PATH . '/app/views/footer.php';
