<?php
declare(strict_types=1);

/* เอกสารเผยแพร่ — แยกหมวด (SAR รายงานประจำปี แผน ITA ฯลฯ) จัดการที่ระบบจัดการ › เอกสารเผยแพร่ */

require __DIR__ . '/app/bootstrap.php';

$cats = doc_categories(true);
$c    = input('c');
$q    = mb_substr(trim(input('q')), 0, 100);
$sel  = null;
foreach ($cats as $cat) {
    if ($cat['slug'] === $c) {
        $sel = $cat;
    }
}
$where  = ['d.is_active = 1', 'c.is_active = 1'];
$params = [];
if ($sel) {
    $where[]  = 'd.category_id = ?';
    $params[] = $sel['id'];
}
if ($q !== '') {
    $where[]  = '(d.title LIKE ? OR d.year LIKE ?)';
    $like     = '%' . addcslashes($q, '%_\\') . '%';
    array_push($params, $like, $like);
}
$docs = Database::all('SELECT d.* FROM documents d JOIN doc_categories c ON c.id = d.category_id WHERE ' . implode(' AND ', $where)
                      . ' ORDER BY c.sort, c.id, d.sort, d.year DESC, d.id DESC', $params);
$byCat = [];
foreach ($docs as $d) {
    $byCat[$d['category_id']][] = $d;
}

$heading    = $sel ? $sel['name'] : 'เอกสารเผยแพร่';
$pageTitle  = $heading;
$nav        = $sel ? 'documents.php?c=' . $sel['slug'] : 'documents.php';
$popupWhere = 'site';
require BASE_PATH . '/app/views/header.php';
page_hero($heading, $sel ? [['เอกสารเผยแพร่', url('documents.php')], [$sel['name'], null]] : [['เอกสารเผยแพร่', null]],
    $sel && $sel['description'] !== '' ? $sel['description'] : 'รายงาน แผนงาน และเอกสารเผยแพร่ต่อสาธารณะของ' . Settings::get('site_name'));
?>
<div class="wrap pg">
  <div class="pg-main">
    <form class="filters" method="get" role="search">
      <label for="dq" class="sr">ค้นหาเอกสาร</label>
      <input id="dq" type="search" name="q" value="<?= e($q) ?>" placeholder="ค้นหาชื่อเอกสาร หรือปี เช่น 2568">
      <label for="dc" class="sr">หมวดเอกสาร</label>
      <select id="dc" name="c"><option value="">ทุกหมวด</option><?php foreach ($cats as $cat): ?><option value="<?= e($cat['slug']) ?>"<?= $sel && $sel['id'] === $cat['id'] ? ' selected' : '' ?>><?= e($cat['name']) ?></option><?php endforeach; ?></select>
      <button type="submit">ค้นหา</button>
    </form>

    <?php if (!$docs): ?><p class="empty">ไม่พบเอกสาร<?= $q !== '' ? 'ที่ตรงกับ “' . e($q) . '”' : 'ในหมวดนี้' ?></p><?php endif; ?>

    <?php foreach ($cats as $cat): if (empty($byCat[$cat['id']])) continue; ?>
      <section class="doc-group" id="c-<?= e($cat['slug']) ?>">
        <?php if (!$sel): ?><h2><?= e($cat['name']) ?></h2><?php if ($cat['description'] !== ''): ?><p><?= e($cat['description']) ?></p><?php endif; ?><?php endif; ?>
        <table class="doc-table">
          <thead><tr><th scope="col">เอกสาร</th><th scope="col" class="y">ปี</th><th scope="col" class="a"><span class="sr">เปิด</span></th></tr></thead>
          <tbody>
          <?php foreach ($byCat[$cat['id']] as $d): [$kl, $kc] = document_kind($d); $href = document_href($d); ?>
            <tr>
              <td><span class="doc-k" style="--k:<?= e($kc) ?>;display:inline-block;margin-right:10px;vertical-align:middle"><?= e($kl) ?></span><?= e($d['title']) ?>
                <?php if ($d['file'] && $d['downloads']): ?><span class="small" style="color:var(--mute)"> · ดาวน์โหลด <?= number_format((int) $d['downloads']) ?> ครั้ง</span><?php endif; ?></td>
              <td class="y"><?= e($d['year'] ?: '–') ?></td>
              <td class="a"><a class="open" href="<?= e($href) ?>"<?= ext_attr($href, true) ?>>เปิดเอกสาร <span aria-hidden="true">↗</span></a></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </section>
    <?php endforeach; ?>
  </div>
  <aside class="pg-side">
    <nav class="side-nav" aria-label="หมวดเอกสาร"><h2>หมวดเอกสาร</h2>
      <a href="<?= e(url('documents.php')) ?>"<?= !$sel ? ' aria-current="page"' : '' ?>>ทั้งหมด</a>
      <?php foreach ($cats as $cat): ?><a href="<?= e(url('documents.php', ['c' => $cat['slug']])) ?>"<?= $sel && $sel['id'] === $cat['id'] ? ' aria-current="page"' : '' ?>><?= e($cat['name']) ?> <span class="small" style="color:var(--mute)">(<?= (int) $cat['docs'] ?>)</span></a><?php endforeach; ?>
    </nav>
  </aside>
</div>
<?php require BASE_PATH . '/app/views/footer.php';
