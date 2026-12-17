<?php
/**
 * ส่วนหัวเว็บไซต์หลัก (ธีมแดงเลือดหมู–เหลือง พื้นขาว) — เมนูมาจากระบบจัดการ › เมนูเว็บไซต์
 * @var string  $pageTitle  ชื่อหน้า (ว่าง = หน้าแรก)
 * @var string  $nav        URL ของเมนูที่เลือก (เช่น news.php, page.php?p=about) หรือ 'home'
 * @var string  $popupWhere home|site|unit (ตำแหน่งสำหรับเลือกป๊อปอัพ)
 * @var ?string $metaDesc
 */
$siteName = Settings::get('site_name', 'วิทยาลัยการอาชีพบุรีรัมย์');
$nav      = $nav ?? '';
$menu     = menu_tree();
$applyUrl = Settings::get('apply_url') ?: page_url('admission');
$logo     = asset_url(Settings::get('site_logo') ?: 'assets/bric/logo-full.jpg');
$primary  = Settings::get('theme_primary', '#8a1c24');
$accent   = Settings::get('theme_accent', '#f5b800');
$phone    = Settings::get('phone');
$activeTop = null;
if ($nav === 'home') {
    $activeTop = $menu[0]['id'] ?? null;
} elseif ($nav !== '' && ($hit = menu_find($nav))) {
    $activeTop = $hit['top']['id'];
}
$socials = array_filter([
    'Facebook' => [Settings::get('facebook_url'), 'M15 3h-2.5A4.5 4.5 0 0 0 8 7.5V10H5v4h3v7h4v-7h3l1-4h-4V7.5a.5.5 0 0 1 .5-.5H15z'],
    'LINE'     => [Settings::get('line_url'), 'M12 3C6.5 3 2 6.6 2 11c0 4 3.6 7.3 8.4 7.9L10 21l3.2-2.1C18 18.2 22 15 22 11c0-4.4-4.5-8-10-8z'],
    'YouTube'  => [Settings::get('youtube_url'), 'M3 7.5A3 3 0 0 1 5.6 5C8 4.7 10 4.6 12 4.6s4 .1 6.4.4A3 3 0 0 1 21 7.5c.3 1.5.3 3 .3 4.5s0 3-.3 4.5a3 3 0 0 1-2.6 2.5c-2.4.3-4.4.4-6.4.4s-4-.1-6.4-.4A3 3 0 0 1 3 16.5C2.7 15 2.7 13.5 2.7 12s0-3 .3-4.5zM10 9v6l5-3z'],
    'TikTok'   => [Settings::get('tiktok_url'), 'M14 3v11.5a3.5 3.5 0 1 1-3-3.46M14 3c.5 2.5 2.4 4.4 5 4.8'],
], fn($s) => $s[0] !== '');
$GLOBALS['_socials'] = $socials;
$chev = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
?>
<!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<script>document.documentElement.classList.add('js')</script>
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e(($pageTitle ?? '') !== '' ? $pageTitle . ' · ' . $siteName : $siteName . ' · ' . Settings::get('site_name_en')) ?></title>
<meta name="description" content="<?= e($metaDesc ?? Settings::get('hero_lead')) ?>">
<meta name="theme-color" content="<?= e($primary) ?>">
<meta property="og:title" content="<?= e(($pageTitle ?? '') !== '' ? $pageTitle : $siteName) ?>">
<meta property="og:site_name" content="<?= e($siteName) ?>">
<?php if (!empty($ogImage)): ?><meta property="og:image" content="<?= e($ogImage) ?>"><?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;500;600;700&family=Sarabun:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="<?= e(url('assets/site.css')) ?>?v=b16">
<style>:root{--p:<?= e($primary) ?>;--a:<?= e($accent) ?>}</style>
<link rel="icon" type="image/png" sizes="128x128" href="<?= e(url('assets/bric/favicon.png')) ?>"><link rel="apple-touch-icon" href="<?= e(url('assets/bric/logo-full.jpg')) ?>">
</head>
<body>
<?php if ($nav === 'home' && Settings::get('intro_enabled', '1') === '1'):
    $introAlways = Settings::get('intro_always') === '1';
    $introTag = Settings::get('intro_tagline') ?: Settings::get('motto'); ?>
<script>(function(h){var show=true;try{var always=<?= $introAlways ? 'true' : 'false' ?>,nav=(performance.getEntriesByType('navigation')[0]||{}).type,r=document.referrer,inside=false;try{var base=new URL(<?= json_encode(url(''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) ?>,location.href).href;inside=!!r&&r.indexOf(base)===0}catch(e){}
/* "ภายใน" = หน้าที่อยู่ใต้ URL ของเว็บนี้เท่านั้น (เช่น /web/) — การ redirect จากหน้าอื่นในโดเมนเดียวกันจึงยังเห็นฉากเปิด
   แสดงเมื่อเข้ามาจากภายนอก/พิมพ์ที่อยู่เอง/กดรีเฟรช/?intro=1 — ไม่แสดงซ้ำเมื่อกดกลับมาหน้าแรกจากหน้าอื่นในเว็บ (เว้นแต่ตั้งค่า "แสดงทุกครั้ง") */
show=always||/[?&]intro=1/.test(location.search)||nav==='reload'||!inside}catch(e){}h.classList.add(show?'intro-on':'intro-seen')})(document.documentElement)</script>
<div class="intro" id="intro" aria-hidden="true">
  <div class="intro-door up"></div><div class="intro-door down"></div>
  <div class="intro-c">
    <div class="intro-seal">
      <svg class="intro-ring" viewBox="0 0 200 200" aria-hidden="true"><circle class="r0" cx="100" cy="100" r="92"/><circle class="r1" cx="100" cy="100" r="92"/><circle class="r2" cx="100" cy="100" r="83"/></svg>
      <img src="<?= e($logo) ?>" alt="" width="132" height="132">
    </div>
    <p class="intro-k"><?= e(Settings::get('hero_kicker', 'ยินดีต้อนรับสู่')) ?></p>
    <h2 class="intro-name"><span><?= e($siteName) ?></span></h2>
    <p class="intro-en"><?= e(Settings::get('site_name_en')) ?></p>
    <?php if ($introTag): ?><p class="intro-tag"><?= e($introTag) ?></p><?php endif; ?>
  </div>
  <button type="button" class="intro-skip" tabindex="-1">ข้าม <span aria-hidden="true">›</span></button>
</div>
<script>(function(){var h=document.documentElement,el=document.getElementById('intro');if(!h.classList.contains('intro-on')){el.remove();return}
var done=false,rm=matchMedia('(prefers-reduced-motion: reduce)').matches;
function close(){if(done)return;done=true;el.classList.add('out');setTimeout(function(){h.classList.remove('intro-on');el.remove();window.dispatchEvent(new Event('scroll'))},rm?200:1050)}
el.addEventListener('click',close);addEventListener('keydown',function(e){if(e.key==='Escape'||e.key==='Enter'||e.key===' ')close()});
setTimeout(close,rm?2600:3600)})();</script>
<?php endif; ?>
<a class="skip" href="#main">ข้ามไปเนื้อหาหลัก</a>

<div class="util"><div class="wrap util-in">
  <span class="util-date"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16v15H4zM4 10h16M8 3v5M16 3v5"/></svg><?= e(thai_date(time(), 'full')) ?></span>
  <div class="util-r">
    <a class="desk" href="<?= e(page_url('ita')) ?>">ITA</a>
    <a class="desk" href="<?= e(url('documents.php')) ?>">เอกสารเผยแพร่</a>
    <a class="desk" href="<?= e(url('contact.php', ['t' => 'complaint'])) ?>">ร้องเรียน</a>
    <span class="fs notranslate" translate="no" role="group" aria-label="ขนาดตัวอักษร">
      <button type="button" data-fs="-1" aria-label="ตัวอักษรเล็กลง">ก-</button><button type="button" data-fs="0" aria-label="ตัวอักษรปกติ">ก</button><button type="button" data-fs="1" aria-label="ตัวอักษรใหญ่ขึ้น">ก+</button>
    </span>
    <?php if (Settings::get('lang_switch', '1') === '1'): $langs = lang_options(); $curLang = lang_current(); ?>
    <div class="lang notranslate" translate="no">
      <button type="button" class="lang-cur" aria-expanded="false" aria-label="เปลี่ยนภาษา / Language"><?= lang_flag($curLang, 22) ?><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></button>
      <div class="lang-list" role="group" aria-label="เปลี่ยนภาษา / Language">
        <?php foreach ($langs as $code => [$name]): ?><button type="button" data-lang="<?= e($code) ?>" lang="<?= e($code) ?>" title="<?= e($name) ?>" aria-label="<?= e($name) ?>"<?= $code === $curLang ? ' class="on" aria-pressed="true"' : '' ?>><?= lang_flag($code) ?><span><?= e($name) ?></span></button><?php endforeach; ?>
      </div>
    </div>
    <?php if ($curLang !== 'th'): ?>
    <div id="gt-el" hidden></div>
    <script>function gtInit(){new google.translate.TranslateElement({pageLanguage:'th',autoDisplay:false},'gt-el')}</script>
    <script src="https://translate.google.com/translate_a/element.js?cb=gtInit" async></script>
    <?php endif; endif; ?>
    <?php foreach ($socials as $name => [$href, $ic]): ?><a class="soc desk" href="<?= e($href) ?>" target="_blank" rel="noopener" aria-label="<?= e($name) ?>"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round" aria-hidden="true"><path d="<?= e($ic) ?>"/></svg></a><?php endforeach; ?>
    <?php if (Auth::user()): ?>
      <a class="util-login" href="<?= e(url('admin/')) ?>">ระบบจัดการ</a>
    <?php else: ?>
      <a class="util-login" href="<?= e(url('admin/login.php')) ?>">เข้าสู่ระบบ</a>
    <?php endif; ?>
  </div>
</div></div>

<header class="hdr" id="top">
  <div class="wrap hdr-in">
    <a class="brand" href="<?= e(url()) ?>">
      <img class="brand-seal" src="<?= e($logo) ?>" alt="ตรา<?= e($siteName) ?>" width="64" height="64">
      <span class="brand-t">
        <span class="brand-th"><?= e($siteName) ?></span>
        <span class="brand-en"><?= e(Settings::get('site_name_en')) ?></span>
      </span>
    </a>
    <form class="hdr-search desk" action="<?= e(url('news.php')) ?>" method="get" role="search">
      <label for="hq" class="sr">ค้นหาข่าวและประกาศ</label>
      <input id="hq" type="search" name="q" placeholder="ค้นหาข่าว ประกาศ…">
      <button type="submit" aria-label="ค้นหา"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg></button>
    </form>
    <?php if ($phone): ?><a class="hdr-call desk" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $phone)) ?>"><span class="ic"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="<?= e(LINK_ICONS['phone'][1]) ?>"/></svg></span><span><small>โทรสอบถาม</small><?= e($phone) ?></span></a><?php endif; ?>
    <a class="btn-apply desk" href="<?= e($applyUrl) ?>"<?= ext_attr($applyUrl) ?>>สมัครเรียน<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
    <button type="button" class="menu-btn mob" aria-expanded="false" aria-controls="drawer"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg><span>เมนู</span></button>
  </div>
  <nav class="nav desk" aria-label="เมนูหลัก">
    <ul class="wrap nav-ul">
    <?php foreach ($menu as $i => $m): $on = $m['id'] === $activeTop; $kids = $m['children']; $mega = count($kids) > 9; ?>
      <li class="nav-li<?= $kids ? ' has-dd' : '' ?><?= $on ? ' on' : '' ?>">
        <?php if ($kids): ?>
          <button type="button" class="nav-a" aria-expanded="false" aria-controls="dd-<?= $i ?>"><?= e($m['label']) ?><?= $chev ?></button>
          <div class="dd<?= $mega ? ' mega' : '' ?>" id="dd-<?= $i ?>">
            <?php if ($m['url'] !== '' && $m['url'] !== '#'): ?><a class="dd-head" href="<?= e($m['href']) ?>"<?= ext_attr($m['url'], $m['new_tab']) ?>><?= e($m['label']) ?> <span aria-hidden="true">→</span></a><?php endif; ?>
            <div class="dd-list">
            <?php foreach ($kids as $k): ?><a href="<?= e($k['href']) ?>"<?= ext_attr($k['url'], $k['new_tab']) ?><?= isset($k['group']) ? ' style="--g:' . e(unit_group($k['group'])['color']) . '"' : '' ?>><?= e($k['label']) ?></a><?php endforeach; ?>
            </div>
          </div>
        <?php else: ?>
          <a class="nav-a" href="<?= e($m['href']) ?>"<?= ext_attr($m['url'], $m['new_tab']) ?><?= $on ? ' aria-current="page"' : '' ?>><?= e($m['label']) ?></a>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
    </ul>
  </nav>
</header>

<div class="drawer" id="drawer" hidden>
  <div class="drawer-box" role="dialog" aria-modal="true" aria-label="เมนู">
    <div class="drawer-top"><b><?= e($siteName) ?></b><button type="button" class="drawer-x" data-close-drawer aria-label="ปิดเมนู">✕</button></div>
    <form class="drawer-search" action="<?= e(url('news.php')) ?>" method="get" role="search"><label for="dq" class="sr">ค้นหา</label><input id="dq" type="search" name="q" placeholder="ค้นหาข่าว ประกาศ…"></form>
    <nav aria-label="เมนูมือถือ">
    <?php foreach ($menu as $m): ?>
      <?php if ($m['children']): ?>
        <details<?= $m['id'] === $activeTop ? ' open' : '' ?>><summary><?= e($m['label']) ?><?= $chev ?></summary>
          <?php if ($m['url'] !== '' && $m['url'] !== '#'): ?><a href="<?= e($m['href']) ?>"<?= ext_attr($m['url'], $m['new_tab']) ?>><?= e($m['label']) ?> (หน้าหลัก)</a><?php endif; ?>
          <?php foreach ($m['children'] as $k): ?><a href="<?= e($k['href']) ?>"<?= ext_attr($k['url'], $k['new_tab']) ?>><?= e($k['label']) ?></a><?php endforeach; ?>
        </details>
      <?php else: ?>
        <a class="top" href="<?= e($m['href']) ?>"<?= ext_attr($m['url'], $m['new_tab']) ?>><?= e($m['label']) ?></a>
      <?php endif; ?>
    <?php endforeach; ?>
    </nav>
    <a class="btn-apply" href="<?= e($applyUrl) ?>"<?= ext_attr($applyUrl) ?>>สมัครเรียน</a>
    <?php if ($phone): ?><a class="drawer-call" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $phone)) ?>">โทร <?= e($phone) ?></a><?php endif; ?>
  </div>
</div>
<main id="main">
