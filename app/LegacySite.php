<?php
declare(strict_types=1);

/**
 * ดึงข้อมูลจากเว็บไซต์เดิม (www.bric.ac.th — Joomla 4) เพื่อนำมาใช้ในเว็บใหม่
 *
 * - รายการข่าว/ประกาศ/จัดซื้อจัดจ้าง: อ่านจากฟีด RSS ของแต่ละหมวด (?format=feed&type=rss&limitstart=N ครั้งละ 10 รายการ)
 * - เนื้อหาเต็มของแต่ละข่าวและหน้าเนื้อหาคงที่: อ่านจากหน้าเว็บ (<h1 itemprop="headline"> + <div itemprop="articleBody">)
 * - ภาพสไลด์: อ่านจากสไลด์ Camera บนหน้าแรก (data-src)
 *
 * เว็บเดิมจะถูกปิด: ไฟล์ที่อยู่บนเว็บเดิม (รูป PDF เอกสาร) จะถูก "ทำสำเนา" ไว้ใน uploads/legacy/ และเปลี่ยนลิงก์ให้ชี้ไฟล์ในเว็บนี้
 * ส่วนลิงก์ภายนอก (Google Drive, Facebook ฯลฯ) คงไว้ตามเดิม
 */
final class LegacySite
{
    /** หมวดข่าวในเว็บเดิม (path ของหน้ารายการหมวด — ต่อท้าย ?format=feed&type=rss เพื่ออ่านฟีด) */
    public const SOURCES = [
        'news'        => ['label' => 'ข่าวสารประชาสัมพันธ์', 'feed' => '/component/content/category/announce/news?layout=blog&Itemid=198', 'category' => 'pr'],
        'announce'    => ['label' => 'ประกาศวิทยาลัย', 'feed' => '/ข้อมูลข่าวสาร/ประกาศวิทยาลัยการอาชีพบุรีรัมย์', 'category' => 'announce'],
        'procurement' => ['label' => 'ข่าวจัดซื้อจัดจ้าง', 'feed' => '/ข้อมูลข่าวสาร/ข่าวจัดซื้อจัดจ้าง', 'category' => 'procurement'],
    ];

    public const DEFAULT_SITE  = 'https://www.bric.ac.th';
    public const DEFAULT_API   = '';
    public const DEFAULT_HOSTS = 'www.bric.ac.th, bric.ac.th';

    /** ชนิดไฟล์ที่ทำสำเนาได้ */
    private const FILE_TYPES = [
        'application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp',
        'application/msword' => 'doc', 'application/vnd.ms-excel' => 'xls', 'application/vnd.ms-powerpoint' => 'ppt',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
    ];
    private const FILE_EXT_RE = '~\.(pdf|jpe?g|png|gif|webp|docx?|xlsx?|pptx?)(\?.*)?$~i';
    private const MAX_FILE    = 30 * 1048576;
    private const MAX_FEED_PAGES = 60;   // สูงสุด 600 รายการต่อหมวด
    /** รูปตกแต่งของเทมเพลตเว็บเดิมที่ไม่ใช่เนื้อหา */
    private const SKIP_IMG_RE = '~/(banners/white\.png|images/icons?/|media/templates/)~i';

    /* ------------------------------ ค่าตั้ง ------------------------------ */

    public static function siteBase(): string
    {
        return rtrim(Settings::get('legacy_site_url', self::DEFAULT_SITE) ?: self::DEFAULT_SITE, '/');
    }

    /** เว็บเดิมแบบ Joomla ไม่มี API แยก — คงไว้เพื่อความเข้ากันได้ */
    public static function apiBase(): string
    {
        return self::siteBase();
    }

    /** host ของเว็บเดิม — ไฟล์จาก host เหล่านี้จะถูกทำสำเนา */
    public static function hosts(): array
    {
        $list = preg_split('/[\s,]+/', strtolower(Settings::get('legacy_hosts', self::DEFAULT_HOSTS) ?: self::DEFAULT_HOSTS)) ?: [];
        $list[] = strtolower((string) parse_url(self::siteBase(), PHP_URL_HOST));
        return array_values(array_unique(array_filter($list)));
    }

    public static function isLegacyUrl(string $url): bool
    {
        $h = strtolower((string) parse_url($url, PHP_URL_HOST));
        return $h !== '' && in_array($h, self::hosts(), true);
    }

    /* ------------------------------ HTTP ------------------------------ */

    /** เข้ารหัส path/query ภาษาไทยให้เป็น URL ที่ถูกต้อง (ไม่เข้ารหัสซ้ำส่วนที่เข้ารหัสแล้ว) */
    public static function encodeUrl(string $url): string
    {
        $url = html_entity_decode(trim($url), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $p = parse_url($url);
        if (!$p || empty($p['host'])) {
            return $url;
        }
        $enc  = fn(string $s): string => rawurlencode(rawurldecode($s));
        $path = implode('/', array_map($enc, explode('/', $p['path'] ?? '/')));
        $q = '';
        if (($p['query'] ?? '') !== '') {
            $q = '?' . implode('&', array_map(function (string $kv) use ($enc): string {
                $kv = explode('=', $kv, 2);
                return $enc($kv[0]) . (isset($kv[1]) ? '=' . $enc($kv[1]) : '');
            }, explode('&', $p['query'])));
        }
        return ($p['scheme'] ?? 'https') . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '') . $path . $q;
    }

    /** path ที่อ่านได้ (ถอดรหัส %xx) — ใช้เป็นรหัสอ้างอิง */
    public static function plainPath(string $url): string
    {
        $path = rawurldecode((string) (parse_url(html_entity_decode($url), PHP_URL_PATH) ?: '/'));
        return '/' . trim(preg_replace('~/+~', '/', $path) ?? $path, '/');
    }

    /** @return array{status:int, body:string, type:string} */
    private static function get(string $url, int $timeout = 25, int $max = 8_388_608): array
    {
        if (!preg_match('~^https?://~i', $url)) {
            throw new RuntimeException('ลิงก์ต้องขึ้นต้นด้วย http:// หรือ https://');
        }
        $url = self::encodeUrl($url);
        if (!self::isLegacyUrl($url)) {
            self::assertPublicHost($url);
        }
        $ch = curl_init($url);
        $body = '';
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; bric-web-importer/1.0)',
            CURLOPT_ENCODING       => '',
            CURLOPT_WRITEFUNCTION  => function ($ch, $chunk) use (&$body, $max) {
                $body .= $chunk;
                return strlen($body) > $max ? 0 : strlen($chunk);   // ใหญ่เกิน → หยุด
            },
        ]);
        $ok     = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $type   = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        $loc    = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
        $err    = curl_error($ch);
        curl_close($ch);
        if ($ok === false && strlen($body) > $max) {
            throw new RuntimeException('ไฟล์ใหญ่เกิน ' . round($max / 1048576) . ' MB');
        }
        if ($ok === false) {
            throw new RuntimeException('เชื่อมต่อ ' . parse_url($url, PHP_URL_HOST) . ' ไม่ได้: ' . $err);
        }
        if ($status >= 300 && $status < 400 && $loc !== '') {
            static $hops = 0;
            if (++$hops > 3) {
                throw new RuntimeException('เปลี่ยนเส้นทางหลายครั้งเกินไป');
            }
            try {
                return self::get($loc, $timeout, $max);
            } finally {
                $hops--;
            }
        }
        return ['status' => $status, 'body' => $body, 'type' => $type];
    }

    /** กันการดึง URL ที่ชี้เข้าเครือข่ายภายใน (SSRF) */
    private static function assertPublicHost(string $url): void
    {
        $host = (string) parse_url($url, PHP_URL_HOST);
        $ips  = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
        if (!$ips) {
            throw new RuntimeException('ไม่พบโดเมน ' . $host);
        }
        foreach ($ips as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new RuntimeException('ไม่อนุญาตให้ดึงข้อมูลจากเครือข่ายภายใน');
            }
        }
    }

    /** ดึงข้อความพร้อมแคชใน storage/cache */
    private static function cached(string $url, int $ttl): string
    {
        $dir  = BASE_PATH . '/storage/cache';
        $file = $dir . '/legacy_' . sha1($url) . '.cache';
        if ($ttl > 0 && is_file($file) && filemtime($file) > time() - $ttl) {
            return (string) file_get_contents($file);
        }
        $r = self::get($url);
        if ($r['status'] !== 200) {
            if (is_file($file)) {
                return (string) file_get_contents($file);   // เว็บเดิมล่ม → ใช้ของเก่าในแคช
            }
            throw new RuntimeException('เว็บเดิมตอบกลับ HTTP ' . $r['status'] . ' (' . rawurldecode($url) . ')');
        }
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($file, $r['body'], LOCK_EX);
        return $r['body'];
    }

    private static function abs(string $href): string
    {
        return self::resolve($href, self::siteBase() . '/') ?? '';
    }

    /* ------------------------------ ข่าว / ประกาศ / จัดซื้อจัดจ้าง (ฟีด RSS) ------------------------------ */

    /** ทุกรายการในหมวด (อ่านฟีดทีละหน้า จนหมด) */
    private static function feedAll(string $source): array
    {
        $src = self::SOURCES[$source] ?? throw new InvalidArgumentException('ไม่รู้จักชนิดข้อมูล');
        static $memo = [];
        if (isset($memo[$source])) {
            return $memo[$source];
        }
        $base = self::siteBase() . $src['feed'];
        $sep  = str_contains($base, '?') ? '&' : '?';
        $items = [];
        for ($page = 0; $page < self::MAX_FEED_PAGES; $page++) {
            $xml = self::cached($base . $sep . 'format=feed&type=rss' . ($page ? '&limitstart=' . ($page * 10) : ''), 900);
            $new = 0;
            foreach (self::parseFeed($xml) as $it) {
                $it = self::normalize($source, $it);
                if (!isset($items[$it['id']])) {
                    $items[$it['id']] = $it;
                    $new++;
                }
            }
            if ($new < 10) {
                break;
            }
        }
        $items = array_values($items);
        usort($items, fn($a, $b) => strcmp((string) $b['date'], (string) $a['date']));
        return $memo[$source] = $items;
    }

    /** @return list<array{title:string, link:string, description:string, date:?string}> */
    private static function parseFeed(string $xml): array
    {
        libxml_use_internal_errors(true);
        $x = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NOCDATA | LIBXML_NONET);
        libxml_clear_errors();
        if (!$x || !isset($x->channel)) {
            throw new RuntimeException('อ่านฟีด RSS ของเว็บเดิมไม่ได้');
        }
        $out = [];
        foreach ($x->channel->item as $i) {
            $ts = strtotime((string) $i->pubDate);
            $out[] = [
                'title'       => trim(html_entity_decode((string) $i->title, ENT_QUOTES | ENT_HTML5, 'UTF-8')),
                'link'        => trim((string) $i->link),
                'description' => (string) $i->description,
                'date'        => $ts ? date('Y-m-d H:i:s', $ts) : null,
            ];
        }
        return $out;
    }

    /** รหัสตัวเลขคงที่ของรายการ (จาก path ของลิงก์) */
    private static function idOf(string $link): int
    {
        return (int) sprintf('%u', crc32(self::plainPath($link)));
    }

    private static function normalize(string $source, array $r): array
    {
        $id = self::idOf($r['link']);
        $img = '';
        if (preg_match_all('~<img[^>]+src="([^"]+)"~i', $r['description'], $m)) {
            foreach ($m[1] as $s) {
                $s = self::abs(html_entity_decode($s));
                if ($s !== '' && !preg_match(self::SKIP_IMG_RE, $s)) {
                    $img = $s;
                    break;
                }
            }
        }
        return [
            'source'   => $source,
            'id'       => $id,
            'ref'      => $source . ':' . $id,
            'title'    => preg_replace('/\s+/u', ' ', $r['title']) ?? $r['title'],
            'date'     => $r['date'],
            'text'     => self::htmlToText($r['description']),
            'html'     => $r['description'],
            'place'    => '',
            'image'    => $img,
            'attach'   => '',
            'link'     => '',
            'view'     => self::abs($r['link']),
            'category' => self::SOURCES[$source]['category'],
        ];
    }

    /** @return array{items: list<array>, total: int, page: int, pages: int} */
    public static function list(string $source, string $q = '', int $page = 1, int $per = 20): array
    {
        $items = self::feedAll($source);
        if ($q !== '') {
            $items = array_values(array_filter($items, fn($i) => mb_stripos($i['title'] . ' ' . $i['text'], $q) !== false));
        }
        $pg = paginate(count($items), $per, $page);
        return ['items' => array_slice($items, $pg['offset'], $per), 'total' => $pg['total'], 'page' => $pg['page'], 'pages' => $pg['pages']];
    }

    /** รายการเดียว พร้อมเนื้อหาเต็มจากหน้าข่าวในเว็บเดิม */
    public static function item(string $source, int $id): array
    {
        foreach (self::feedAll($source) as $it) {
            if ($it['id'] === $id) {
                try {
                    $a = self::article($it['view']);
                    if ($a['text'] !== '') {
                        $it['text'] = $a['text'];
                    }
                    $it['image'] = $it['image'] ?: $a['image'];
                } catch (Throwable) {
                    // อ่านหน้าเต็มไม่ได้ — ใช้เนื้อหาย่อจากฟีด
                }
                return $it;
            }
        }
        throw new RuntimeException('ไม่พบรายการนี้ในเว็บเดิม');
    }

    /**
     * อ่านหน้าบทความ Joomla: หัวข้อ + เนื้อหา (ภาพในเนื้อหาเป็น ![alt](url))
     * @return array{title:string, text:string, image:string, date:?string}
     */
    private static function article(string $url, int $depth = 0): array
    {
        $html = self::cached($url, 3600);
        $xp = self::dom($html);
        $title = trim(preg_replace('/\s+/u', ' ', (string) ($xp->query('//*[@itemprop="headline"]')->item(0)?->textContent ?? '')) ?? '');
        $body  = $xp->query('//*[@itemprop="articleBody"]')->item(0);
        $time  = $xp->query('//time[@datetime]/@datetime')->item(0)?->nodeValue;
        if (!$body && $depth === 0 && ($list = $xp->query('//*[contains(@class,"com-content-category")]//*[contains(@class,"list-title")]//a[@href]'))->length) {
            // หน้ารวมบทความในหมวด (เช่น ข้อมูล ITA) — รวมเนื้อหาของทุกบทความไว้ในหน้าเดียว เพราะลิงก์ไปเว็บเดิมจะใช้ไม่ได้หลังปิดเว็บ
            $title = $title ?: trim(preg_replace('/\s+/u', ' ', (string) ($xp->query('//*[contains(@class,"com-content-category")]//h1|//*[@id="breadcrumbs"]//li[last()]')->item(0)?->textContent ?? '')) ?? '');
            $parts = [];
            $first = '';
            foreach (array_slice(iterator_to_array($list), 0, 40) as $a) {
                $sub   = self::resolve($a->getAttribute('href'), $url);
                $label = trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $a->textContent) ?? '');
                if (!$sub || !self::isLegacyUrl($sub)) {
                    continue;
                }
                try {
                    $s = self::article($sub, 1);
                    $first = $first ?: $s['image'];
                    $parts[] = '## ' . ($s['title'] ?: $label) . "\n\n" . $s['text'];
                } catch (Throwable) {
                    $parts[] = '## ' . $label;
                }
            }
            if ($parts) {
                return ['title' => $title, 'text' => implode("\n\n", $parts), 'image' => $first, 'date' => null];
            }
        }
        if (!$body) {
            // หน้าที่ไม่ใช่บทความ (เช่น หน้ารวมลิงก์) — ใช้พื้นที่เนื้อหาหลัก
            foreach (['//*[contains(@class,"com-content-category")]', '//*[@id="component-left"]', '//main', '//*[@id="content"]'] as $q) {
                if ($body = $xp->query($q)->item(0)) {
                    break;
                }
            }
            if ($title === '') {
                $title = trim((string) ($xp->query('//main//h1|//main//h2')->item(0)?->textContent ?? $xp->query('//title')->item(0)?->textContent ?? ''));
            }
        }
        if (!$body) {
            throw new RuntimeException('ไม่พบเนื้อหาในหน้านี้');
        }
        foreach (['.//script', './/style', './/nav', './/form', './/*[contains(@class,"pagenavigation")]', './/*[contains(@class,"article-info")]'] as $q) {
            foreach (iterator_to_array($xp->query($q, $body)) as $n) {
                $n->parentNode?->removeChild($n);
            }
        }
        [$text, $image] = self::nodeToText($body, $url);
        $ts = $time ? strtotime($time) : false;
        return ['title' => $title, 'text' => $text, 'image' => $image, 'date' => $ts ? date('Y-m-d H:i:s', $ts) : null];
    }

    private static function dom(string $html): DOMXPath
    {
        if (!preg_match('~<meta[^>]+charset~i', $html)) {
            $html = '<meta charset="utf-8">' . $html;
        }
        $doc = new DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?>' . $html, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        return new DOMXPath($doc);
    }

    /**
     * แปลงเนื้อหา HTML เป็นข้อความรูปแบบของเว็บนี้ (## หัวข้อ, - รายการ, [ลิงก์](url), ![ภาพ](url))
     * @return array{0:string, 1:string} [ข้อความ, ภาพแรก]
     */
    private static function nodeToText(DOMNode $root, string $base): array
    {
        $out = [];
        $first = '';
        $walk = function (DOMNode $n) use (&$walk, &$out, &$first, $base): void {
            foreach ($n->childNodes as $c) {
                if ($c instanceof DOMText) {
                    $t = preg_replace('/[\s\x{00A0}]+/u', ' ', $c->textContent) ?? '';
                    if (trim($t) !== '') {
                        $out[] = $t;
                    }
                    continue;
                }
                if (!$c instanceof DOMElement) {
                    continue;
                }
                $tag = strtolower($c->tagName);
                if (in_array($tag, ['h1', 'h2', 'h3', 'h4', 'h5'], true)) {
                    $h = trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $c->textContent) ?? '');
                    if ($h !== '') {
                        $out[] = "\n\n## " . $h . "\n";
                    }
                } elseif ($tag === 'img') {
                    $src = self::resolve($c->getAttribute('src') ?: $c->getAttribute('data-src'), $base);
                    if ($src && !preg_match(self::SKIP_IMG_RE, $src)) {
                        $first = $first ?: $src;
                        $alt = trim(str_replace(['[', ']'], '', $c->getAttribute('alt')));
                        $alt = $alt === '' || preg_match('/^[\w .-]+$/', $alt) ? 'ภาพประกอบ' : $alt;   // ชื่อไฟล์ภาษาอังกฤษ → ใช้คำกลาง
                        $out[] = self::isLegacyUrl($src) ? "\n\n![" . $alt . '](' . $src . ")\n\n" : ' [ภาพ: ' . $alt . '](' . $src . ') ';
                    }
                } elseif ($tag === 'iframe') {
                    $src = self::resolve($c->getAttribute('src'), $base);
                    if ($src && preg_match('~^https?://~', $src)) {
                        $out[] = "\n\n" . (str_contains($src, 'youtube') ? '[ชมวิดีโอ](' : '[เปิดเนื้อหาที่ฝังไว้](') . $src . ")\n\n";
                    }
                } elseif ($tag === 'a' && $c->getAttribute('href') !== '') {
                    $href  = self::resolve($c->getAttribute('href'), $base);
                    $label = trim(str_replace(['[', ']'], '', preg_replace('/[\s\x{00A0}]+/u', ' ', $c->textContent) ?? ''));
                    if ($c->getElementsByTagName('img')->length) {
                        $walk($c);   // ลิงก์ที่เป็นรูป — เก็บรูป แล้วตามด้วยลิงก์
                        if ($href && preg_match('~^https?://~', $href)) {
                            $out[] = ' [' . ($label ?: 'เปิดลิงก์') . '](' . $href . ') ';
                        }
                    } elseif ($href && preg_match('~^(https?://|mailto:|tel:)~', $href)) {
                        $out[] = $label !== '' && $label !== $href ? ' [' . $label . '](' . $href . ') ' : ' ' . $href . ' ';
                    } else {
                        $out[] = $label;
                    }
                } elseif ($tag === 'li') {
                    $out[] = "\n- ";
                    $walk($c);
                } elseif ($tag === 'br') {
                    $out[] = "\n";
                } elseif ($tag === 'table' && ($t = self::tableToText($c, $base)) !== null) {
                    $out[] = "\n\n" . $t . "\n\n";
                } elseif (in_array($tag, ['td', 'th'], true)) {
                    $walk($c);
                    $out[] = ' · ';
                } elseif (in_array($tag, ['p', 'div', 'section', 'tr', 'ul', 'ol', 'table', 'blockquote', 'figure'], true)) {
                    $out[] = "\n\n";
                    $walk($c);
                    $out[] = "\n\n";
                } else {
                    $walk($c);
                }
            }
        };
        $walk($root);
        $text = implode('', $out);
        $text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/ *· *\n/u', "\n", $text) ?? $text;
        $text = preg_replace('/ *\n */', "\n", $text) ?? $text;
        $text = preg_replace('/^- *\n/m', '', $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;
        return [mb_substr(trim($text), 0, 60000), $first];
    }

    /**
     * ตารางข้อมูล → ข้อความตาราง "| ช่อง | ช่อง |" (รองรับ colspan/rowspan โดยเติมช่องว่าง)
     * คืน null สำหรับตารางจัดหน้า (คอลัมน์เดียว หรือมีตารางซ้อน) ให้แปลงแบบเนื้อหาปกติ
     */
    private static function tableToText(DOMElement $table, string $base): ?string
    {
        if ($table->getElementsByTagName('table')->length) {
            return null;
        }
        $rows = [];
        $isHead = [];
        $spans = [];   // คอลัมน์ => [จำนวนแถวที่เหลือ]
        foreach ((new DOMXPath($table->ownerDocument))->query('./tr|./*/tr', $table) as $tr) {
            $row = [];
            $col = 0;
            $allTh = true;
            $inHead = strtolower($tr->parentNode?->nodeName ?? '') === 'thead';
            foreach ($tr->childNodes as $cell) {
                if (!$cell instanceof DOMElement || !in_array(strtolower($cell->tagName), ['td', 'th'], true)) {
                    continue;
                }
                while (($spans[$col] ?? 0) > 0) {
                    $spans[$col]--;
                    $row[] = '';
                    $col++;
                }
                $allTh = $allTh && strtolower($cell->tagName) === 'th';
                [$text] = self::nodeToText($cell, $base);
                if (str_contains($text, '## ')) {
                    return null;   // มีหัวข้อในช่อง = ตารางจัดหน้า
                }
                $text = trim(preg_replace('/\s*\n\s*/u', ' <br> ', str_replace('|', '/', $text)) ?? '');
                $text = preg_replace('/^!\[([^\]]*)\]/u', '[ภาพ: $1]', $text) ?? $text;
                if ($text === '' && preg_match('/^[\s\x{00A0}]*[-–—][\s\x{00A0}]*$/u', $cell->textContent)) {
                    $text = '-';   // ช่องที่ใส่ขีดไว้ (ตัวแปลงข้อความตัดทิ้งเพราะคล้ายรายการว่าง)
                }
                $cs = max(1, min(20, (int) $cell->getAttribute('colspan')));
                $rs = max(1, min(200, (int) $cell->getAttribute('rowspan')));
                for ($k = 0; $k < $cs; $k++) {
                    $row[] = $k === 0 ? $text : '';
                    if ($rs > 1) {
                        $spans[$col] = $rs - 1;
                    }
                    $col++;
                }
            }
            while (($spans[$col] ?? 0) > 0) {   // rowspan ที่ค้างอยู่ท้ายแถว
                $spans[$col]--;
                $row[] = '';
                $col++;
            }
            if (implode('', $row) === '') {
                continue;
            }
            $rows[] = $row;
            $isHead[] = $inHead || ($allTh && $row !== []);
        }
        $cols = $rows ? max(array_map('count', $rows)) : 0;
        // ตัดคอลัมน์ที่ว่างทุกแถว (เกิดจาก colspan/rowspan)
        $keep = array_values(array_filter(range(0, max(0, $cols - 1)), function (int $k) use ($rows): bool {
            foreach ($rows as $r) {
                if (($r[$k] ?? '') !== '') {
                    return true;
                }
            }
            return false;
        }));
        $rows = array_map(fn(array $r) => array_map(fn(int $k) => $r[$k] ?? '', $keep), $rows);
        $cols = count($keep);
        if ($cols < 2 || count($rows) < 2) {
            return null;   // ตารางจัดหน้า
        }
        $head = 0;
        while ($head < count($rows) && $isHead[$head]) {
            $head++;
        }
        $lines = [];
        foreach ($rows as $i => $row) {
            $lines[] = '| ' . implode(' | ', array_pad($row, $cols, '')) . ' |';
            if ($head && $i === $head - 1 && $head < count($rows)) {
                $lines[] = '|' . str_repeat(' --- |', $cols);
            }
        }
        return implode("\n", $lines);
    }

    /** HTML สั้นๆ → ข้อความล้วน (ใช้กับคำอธิบายในฟีด) */
    public static function htmlToText(string $html): string
    {
        $t = str_replace(["\r\n", "\r"], "\n", $html);
        $t = preg_replace_callback('~<a\b[^>]*href\s*=\s*["\']([^"\']+)["\'][^>]*>(.*?)</a>~is', function ($m) {
            $label = trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $href  = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            return $label === '' || $label === $href ? $href : '[' . str_replace(['[', ']'], ['(', ')'], $label) . '](' . $href . ')';
        }, $t) ?? $t;
        $t = preg_replace('~<br\s*/?>|</p>|</div>|</li>~i', "\n", $t) ?? $t;
        $t = preg_replace('~<li[^>]*>~i', '- ', $t) ?? $t;
        $t = html_entity_decode(strip_tags($t), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $t = preg_replace('/[ \t\x{00A0}]+/u', ' ', $t) ?? $t;
        $t = preg_replace('/ *\n */', "\n", $t) ?? $t;
        return trim(preg_replace("/\n{3,}/", "\n\n", $t) ?? $t);
    }

    /**
     * ประกอบเนื้อหาพร้อมใช้ — ไฟล์/รูปที่อยู่บนเว็บเดิมจะถูกทำสำเนาและเปลี่ยนลิงก์เป็นไฟล์ในเว็บนี้
     * @return array{text:string, warnings:list<string>}
     */
    public static function compose(array $it): array
    {
        $warn = [];
        $text = $it['text'];
        if ($it['attach'] !== '') {
            $text .= "\n\n- [เอกสารแนบ](" . $it['attach'] . ')';
        }
        return self::mirrorLinks($text, $warn) + ['warnings' => $warn];
    }

    /**
     * เปลี่ยนลิงก์ไฟล์บนเว็บเดิมเป็นสำเนาในเว็บนี้ · ลิงก์หน้าเว็บเดิม (ไม่ใช่ไฟล์) จะเหลือเฉพาะข้อความ เพราะเว็บเดิมจะถูกปิด
     * @return array{text:string, warnings:list<string>}
     */
    public static function mirrorLinks(string $text, array &$warn = []): array
    {
        $fix = function (string $url, ?string $label) use (&$warn): string {
            if (!self::isLegacyUrl($url)) {
                return $label !== null ? '[' . $label . '](' . $url . ')' : $url;
            }
            if (preg_match(self::FILE_EXT_RE, rawurldecode((string) parse_url($url, PHP_URL_PATH)))) {
                try {
                    $path = self::mirrorFile($url);
                    return '[' . ($label ?? basename(rawurldecode((string) parse_url($url, PHP_URL_PATH)))) . '](' . $path . ')';
                } catch (Throwable $ex) {
                    $warn[] = 'ทำสำเนาไฟล์ไม่สำเร็จ: ' . rawurldecode($url) . ' — ' . $ex->getMessage();
                    return $label !== null ? '[' . $label . '](' . $url . ')' : $url;
                }
            }
            return $label ?? '';   // หน้าเว็บเดิม — จะใช้ไม่ได้หลังปิดเว็บ
        };
        $text = preg_replace_callback('~\[([^\]\n]+)\]\((https?://[^\s)]+)\)~u', fn($m) => $fix($m[2], $m[1]), $text) ?? $text;
        $text = preg_replace_callback('~(?<![(\w/])(https?://[^\s<>()\[\]"\']+[^\s<>()\[\]"\'.,;:!?])~u', fn($m) => $fix($m[1], null), $text) ?? $text;
        $text = preg_replace('/^!\s*$/m', '', $text) ?? $text;   // รูปจากหน้าเว็บเดิมที่ไม่ใช่ไฟล์
        return ['text' => trim(preg_replace("/\n{3,}/", "\n\n", $text) ?? $text), 'warnings' => $warn];
    }

    /**
     * ทำสำเนาไฟล์จากเว็บเดิมลง uploads/legacy/ (ดาวน์โหลดครั้งเดียว ใช้ซ้ำได้)
     * @return string path แบบ relative เช่น uploads/legacy/2026/12/abc….pdf
     */
    public static function mirrorFile(string $url, bool $imagesOnly = false): string
    {
        if (!self::isLegacyUrl($url)) {
            throw new RuntimeException('ทำสำเนาได้เฉพาะไฟล์จากเว็บเดิม');
        }
        $url  = self::encodeUrl($url);
        $hash = sha1($url);
        $row  = Database::one('SELECT path, mime FROM legacy_files WHERE src_hash = ?', [$hash]);
        if ($row && is_file(BASE_PATH . '/' . $row['path'])) {
            if ($imagesOnly && !str_starts_with($row['mime'], 'image/')) {
                throw new RuntimeException('ไฟล์นี้ไม่ใช่รูปภาพ');
            }
            return $row['path'];
        }
        $r = self::get($url, 120, self::MAX_FILE);
        if ($r['status'] !== 200 || $r['body'] === '') {
            throw new RuntimeException('HTTP ' . $r['status']);
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($r['body']) ?: '';
        if ($mime === 'application/zip' || $mime === 'application/octet-stream') {   // ไฟล์ Office แบบใหม่บางไฟล์
            $ext = strtolower(pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
            $mime = array_search($ext, self::FILE_TYPES, true) ?: $mime;
        }
        $ext = self::FILE_TYPES[$mime] ?? null;
        if ($ext === null || ($imagesOnly && !str_starts_with($mime, 'image/'))) {
            throw new RuntimeException('ชนิดไฟล์ไม่รองรับ (' . ($mime ?: 'ไม่ทราบ') . ')');
        }
        if (str_starts_with($mime, 'image/') && @getimagesizefromstring($r['body']) === false) {
            throw new RuntimeException('ไฟล์รูปภาพเสีย');
        }
        $sub = 'uploads/legacy/' . date('Y/m');
        $dir = BASE_PATH . '/' . $sub;
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
            throw new RuntimeException('สร้างโฟลเดอร์ ' . $sub . ' ไม่ได้ — ตรวจสิทธิ์เขียนของ uploads/');
        }
        $path = $sub . '/' . bin2hex(random_bytes(12)) . '.' . $ext;
        if (@file_put_contents(BASE_PATH . '/' . $path, $r['body'], LOCK_EX) === false) {
            throw new RuntimeException('บันทึกไฟล์ไม่สำเร็จ');
        }
        Database::run('INSERT INTO legacy_files (src_hash, src_url, path, mime, bytes) VALUES (?,?,?,?,?)
                       ON DUPLICATE KEY UPDATE path = VALUES(path), mime = VALUES(mime), bytes = VALUES(bytes)',
            [$hash, mb_substr(rawurldecode($url), 0, 1000), $path, $mime, strlen($r['body'])]);
        return $path;
    }

    /* ------------------------------ หน้าเนื้อหาคงที่ ------------------------------ */

    /** ชื่อหน้าจากลิงก์เมนูบนหน้าแรกของเว็บเดิม [path => ชื่อ] */
    private static function menuLinks(): array
    {
        static $links = null;
        if ($links !== null) {
            return $links;
        }
        $links = [];
        try {
            $xp = self::dom(self::cached(self::siteBase() . '/', 86400));
            foreach ($xp->query('//a[@href]') as $a) {
                $href = html_entity_decode($a->getAttribute('href'));
                if (!str_starts_with($href, '/') || str_starts_with($href, '//') || str_contains($href, 'format=feed')) {
                    continue;
                }
                $path = self::plainPath($href);
                if ($path === '/' || preg_match(self::FILE_EXT_RE, $path) || preg_match('~^/(component|images|media|index\.php|ข้อมูลข่าวสาร)(/|$)|/sitemap$~u', $path)) {
                    continue;
                }
                $label = trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $a->textContent) ?? '');
                if ($label !== '' && mb_strlen($label) < 80 && !in_array($label, ['ดูเพิ่มเติม', 'อ่านต่อ', 'อ่านเพิ่มเติม'], true)) {
                    $links[$path] ??= $label;
                } else {
                    $links[$path] ??= '';
                }
            }
        } catch (Throwable) {
        }
        return $links;
    }

    /** รายชื่อหน้าเนื้อหาของเว็บเดิม (เมนูบนหน้าแรก + หน้าที่ผูกไว้กับหน้าเว็บใหม่แล้ว) */
    public static function pages(): array
    {
        $paths = array_keys(self::menuLinks());
        try {
            foreach (Database::all("SELECT source_ref FROM pages WHERE source_ref LIKE 'page:/%'") as $r) {
                $paths[] = substr($r['source_ref'], 5);
            }
        } catch (Throwable) {
        }
        $paths = array_values(array_unique($paths));
        sort($paths);
        return $paths;
    }

    public static function pageLabel(string $path): string
    {
        $l = self::menuLinks()[$path] ?? '';
        if ($l !== '') {
            return $l;
        }
        $last = basename($path);
        return trim(str_replace('-', ' ', $last)) ?: $path;
    }

    /**
     * เนื้อหาหน้าหนึ่งของเว็บเดิม
     * @return array{title:string, text:string, url:string, warnings:list<string>}
     */
    public static function page(string $path): array
    {
        $path = self::plainPath($path);
        $a = self::article(self::siteBase() . $path);
        if ($a['text'] === '') {
            throw new RuntimeException('หน้านี้ไม่มีข้อความ');
        }
        $warn = [];
        $res  = self::mirrorLinks($a['text'], $warn);
        return ['title' => $a['title'] ?: self::pageLabel($path), 'text' => $res['text'], 'url' => self::siteBase() . $path, 'warnings' => $warn];
    }

    /**
     * นำเข้าหน้าเนื้อหา: ถ้ามีหน้าเว็บใหม่ที่ผูกกับหน้าเดิมและยังเป็นเนื้อหาตัวอย่าง → ใส่เนื้อหาจริง (คงสถานะเผยแพร่)
     * ถ้ายังไม่มี → สร้างหน้าใหม่แบบยังไม่เผยแพร่
     * @return array{status:string, id:int, warnings:list<string>}  status: updated|added|skipped
     */
    public static function importPage(string $path): array
    {
        $path = self::plainPath($path);
        $ref  = 'page:' . $path;
        $row  = Database::one('SELECT id, body FROM pages WHERE source_ref = ?', [$ref]);
        if ($row && !self::isPlaceholder((string) $row['body'])) {
            return ['status' => 'skipped', 'id' => (int) $row['id'], 'warnings' => []];
        }
        $p = self::page($path);
        if ($row) {
            Database::update('pages', ['body' => $p['text']], (int) $row['id']);
            return ['status' => 'updated', 'id' => (int) $row['id'], 'warnings' => $p['warnings']];
        }
        $slug = slugify(basename($path)) ?: 'page-' . substr(sha1($path), 0, 6);
        for ($base = $slug, $n = 2; Database::value('SELECT id FROM pages WHERE slug = ?', [$slug]); $n++) {
            $slug = $base . '-' . $n;
        }
        $id = Database::insert('pages', ['title' => mb_substr($p['title'], 0, 255), 'slug' => $slug, 'body' => $p['text'], 'is_published' => 0, 'source_ref' => $ref]);
        return ['status' => 'added', 'id' => $id, 'warnings' => $p['warnings']];
    }

    /**
     * นำเข้าหน้าที่เคยนำเข้าแล้วซ้ำด้วยตัวแปลงปัจจุบัน (เช่น ให้ตารางแสดงเป็นตาราง)
     * แทนที่เฉพาะเมื่อเนื้อหาเดิม "ตัวอักษรเท่ากัน" กับที่นำเข้าใหม่ — ถ้าผู้ดูแลแก้ข้อความไว้จะไม่ทับ
     * @return string updated | same | edited
     */
    public static function refreshPage(int $id, string $path): string
    {
        $old = (string) Database::value('SELECT body FROM pages WHERE id = ?', [$id]);
        $new = self::page($path)['text'];
        if ($new === $old) {
            return 'same';
        }
        // เทียบเฉพาะตัวอักษร (ไม่นับช่องว่าง เส้นตาราง ตัวคั่น) และไม่นับลิงก์ไฟล์ที่ทำสำเนาไว้
        $key = function (string $s): string {
            $s = preg_replace('~\]\([^)]*\)~u', ']', $s) ?? $s;
            $s = preg_replace('/!\[|\[ภาพ: ?/u', '[', $s) ?? $s;
            $s = str_replace('<br>', '', $s);
            return preg_replace('/[\s|·\-:]+/u', '', $s) ?? $s;
        };
        if ($key($new) !== $key($old)) {
            return 'edited';
        }
        Database::update('pages', ['body' => $new], $id);
        return 'updated';
    }

    /** เนื้อหาตัวอย่างที่ตัวติดตั้งใส่ไว้ (ยังไม่ได้แก้ไข) */
    public static function isPlaceholder(string $body): bool
    {
        return str_starts_with(ltrim($body), '[เนื้อหาหน้า') || trim($body) === '';
    }

    /** path ของหน้าที่นำเข้าเนื้อหาแล้ว [ref => page id] */
    public static function importedPages(): array
    {
        $out = [];
        foreach (Database::all('SELECT id, source_ref, body FROM pages WHERE source_ref IS NOT NULL') as $r) {
            if (!self::isPlaceholder((string) $r['body'])) {
                $out[$r['source_ref']] = (int) $r['id'];
            }
        }
        return $out;
    }

    /* ------------------------------ ลิงก์ใดๆ ------------------------------ */

    /**
     * ดึงเนื้อหาจากลิงก์ — ลิงก์ของเว็บเดิมจะอ่านเนื้อหาบทความ · เว็บอื่นอ่านจาก HTML
     * @return array{title:string, text:string, image:string, date:?string, ref:?string, category:?string, url:string, warnings:list<string>}
     */
    public static function fromUrl(string $url): array
    {
        $url = trim($url);
        if (!preg_match('~^https?://~i', $url)) {
            $url = 'https://' . ltrim($url, '/');
        }
        $path = self::plainPath($url);
        if (preg_match(self::FILE_EXT_RE, $path)) {
            throw new RuntimeException('ลิงก์นี้เป็นไฟล์ ไม่ใช่หน้าเว็บ — ใส่ไว้เป็นไฟล์แนบได้เลย');
        }
        if (self::isLegacyUrl($url)) {
            $a = self::article(self::siteBase() . $path . ((string) parse_url($url, PHP_URL_QUERY) !== '' ? '?' . parse_url($url, PHP_URL_QUERY) : ''));
            $warn = [];
            $m = self::mirrorLinks($a['text'], $warn);
            $category = null;
            $ref = null;
            foreach (self::SOURCES as $k => $s) {
                $feedPath = self::plainPath($s['feed']);
                if (!str_starts_with($feedPath, '/component') && str_starts_with($path, $feedPath . '/')) {
                    $category = $s['category'];
                    $ref = $k . ':' . self::idOf($url);
                }
            }
            return ['title' => $a['title'], 'text' => $m['text'], 'image' => $a['image'], 'date' => $a['date'], 'ref' => $ref, 'category' => $category, 'url' => $url, 'warnings' => $warn];
        }
        $r = self::get($url, 25, 4_194_304);
        if ($r['status'] !== 200) {
            throw new RuntimeException('ดึงหน้าเว็บไม่ได้ (HTTP ' . $r['status'] . ')');
        }
        if (!preg_match('~html|xml|text/plain~i', $r['type'])) {
            throw new RuntimeException('ลิงก์นี้ไม่ใช่หน้าเว็บ (' . $r['type'] . ')');
        }
        $xp = self::dom($r['body']);
        $title = trim((string) ($xp->query('//meta[@property="og:title"]/@content')->item(0)?->nodeValue
            ?? $xp->query('//title')->item(0)?->textContent ?? ''));
        $image = (string) ($xp->query('//meta[@property="og:image"]/@content')->item(0)?->nodeValue ?? '');
        foreach (['//script', '//style', '//noscript', '//nav', '//header', '//footer', '//form', '//svg', '//aside'] as $q) {
            foreach (iterator_to_array($xp->query($q)) as $n) {
                $n->parentNode?->removeChild($n);
            }
        }
        $root = $xp->query('//article')->item(0) ?? $xp->query('//main')->item(0) ?? $xp->query('//*[@id="content"]')->item(0) ?? $xp->query('//body')->item(0);
        [$text, $first] = $root ? self::nodeToText($root, $url) : ['', ''];
        $warn = [];
        $m = self::mirrorLinks(mb_substr($text, 0, 30000), $warn);
        return ['title' => $title, 'text' => $m['text'], 'image' => $image ? (string) self::resolve($image, $url) : $first, 'date' => null, 'ref' => null, 'category' => null, 'url' => $url, 'warnings' => $warn];
    }

    private static function resolve(string $href, string $base): ?string
    {
        $href = trim(html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($href === '' || str_starts_with($href, '#') || preg_match('~^(javascript|data):~i', $href)) {
            return null;
        }
        if (preg_match('~^(mailto|tel):~i', $href)) {
            return $href;
        }
        if (preg_match('~^https?://~i', $href)) {
            return preg_replace('~^(https?://[^/]+)//+~', '$1/', $href);
        }
        $b = parse_url($base);
        $origin = ($b['scheme'] ?? 'https') . '://' . ($b['host'] ?? '') . (isset($b['port']) ? ':' . $b['port'] : '');
        if (str_starts_with($href, '//')) {
            return ($b['scheme'] ?? 'https') . ':' . $href;
        }
        if (str_starts_with($href, '/')) {
            return $origin . $href;
        }
        $dir = preg_replace('~/[^/]*$~', '/', $b['path'] ?? '/');
        return $origin . $dir . $href;
    }

    /* ------------------------------ ภาพสไลด์ ------------------------------ */

    /**
     * ภาพสไลด์บนหน้าแรกของเว็บเดิม (สไลด์ Camera: data-src)
     * @return list<array{id:int, title:string, image:string, date:?string}>
     */
    public static function slides(): array
    {
        $xp = self::dom(self::cached(self::siteBase() . '/', 600));
        $out = [];
        foreach ($xp->query('//*[@data-src and @data-thumb]') as $el) {
            $img = self::abs($el->getAttribute('data-src'));
            if ($img === '' || !preg_match('~\.(jpe?g|png|gif|webp)$~i', rawurldecode((string) parse_url($img, PHP_URL_PATH)))) {
                continue;
            }
            $title = trim($el->getAttribute('data-alt'))
                ?: trim(preg_replace('/\s+/u', ' ', (string) ($xp->query('.//*[contains(@class,"camera_caption_title")]', $el)->item(0)?->textContent ?? '')) ?? '')
                ?: 'ภาพประชาสัมพันธ์';
            $out[] = ['id' => (int) sprintf('%u', crc32(self::plainPath($img))), 'title' => $title, 'image' => $img, 'date' => null];
        }
        return $out;
    }

    /**
     * นำเข้าภาพสไลด์จากเว็บเดิม (ทำสำเนารูปลง uploads/legacy/) — ข้ามรายการที่เคยนำเข้าแล้ว
     * @return array{added:int, skipped:int, failed:list<string>}
     */
    public static function importSlides(?int $userId): array
    {
        $done = array_flip(array_column(Database::all('SELECT source_ref FROM slides WHERE source_ref IS NOT NULL'), 'source_ref'));
        $sort = (int) Database::value('SELECT COALESCE(MAX(sort), 0) FROM slides');
        $added = $skipped = 0;
        $failed = [];
        foreach (self::slides() as $s) {
            $ref = 'slide:' . $s['id'];
            if (isset($done[$ref])) {
                $skipped++;
                continue;
            }
            try {
                $path = self::mirrorFile($s['image'], true);
            } catch (Throwable $ex) {
                $failed[] = $s['title'] . ' — ' . $ex->getMessage();
                continue;
            }
            if (in_array(sha1_file(BASE_PATH . '/' . $path), $existing ??= self::slideHashes(), true)) {
                $skipped++;   // ภาพเดียวกันมีอยู่แล้ว (เช่น ภาพตั้งต้นที่ตัวติดตั้งใส่ไว้)
                continue;
            }
            Database::insert('slides', [
                'title' => mb_substr($s['title'], 0, 255), 'image' => $path, 'sort' => ++$sort, 'is_enabled' => 1,
                'source_ref' => $ref, 'created_by' => $userId,
            ]);
            $added++;
        }
        return compact('added', 'skipped', 'failed');
    }

    /** ลายนิ้วมือ (sha1) ของไฟล์ภาพสไลด์ที่มีอยู่ — กันนำเข้าภาพซ้ำ */
    private static function slideHashes(): array
    {
        $out = [];
        foreach (Database::all('SELECT image FROM slides') as $r) {
            $f = BASE_PATH . '/' . $r['image'];
            if ($r['image'] !== '' && is_file($f)) {
                $out[] = sha1_file($f);
            }
        }
        return $out;
    }

    /* ------------------------------ นำเข้าเป็นข่าว ------------------------------ */

    /** รายการที่นำเข้าแล้ว [ref => news id] */
    public static function importedRefs(): array
    {
        try {
            return array_column(Database::all('SELECT id, source_ref FROM news WHERE source_ref IS NOT NULL'), 'id', 'source_ref');
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * นำเข้ารายการจากเว็บเดิมเป็นข่าวในเว็บนี้ (ไม่ผ่าน AI) — ทำสำเนารูปหน้าปก รูปในเนื้อหา และไฟล์แนบ
     * @return array{id:int, warnings:list<string>, skipped:bool}
     */
    public static function importAsNews(string $source, int $id, int $authorId, bool $publish): array
    {
        $ref = $source . ':' . $id;
        if ($exist = Database::value('SELECT id FROM news WHERE source_ref = ?', [$ref])) {
            return ['id' => (int) $exist, 'warnings' => [], 'skipped' => true];
        }
        $it = self::item($source, $id);
        $c = self::compose($it);
        $warn = $c['warnings'];
        $cover = null;
        if ($it['image'] !== '' && self::isLegacyUrl($it['image'])) {
            try {
                $cover = self::mirrorFile($it['image'], true);
            } catch (Throwable $ex) {
                $warn[] = 'รูปหน้าปก: ' . $ex->getMessage();
            }
        }
        // รูปหน้าปกซ้ำกับรูปแรกในเนื้อหา → เอารูปแรกออกจากเนื้อหา
        $body = $c['text'];
        if ($cover) {
            $body = trim(preg_replace('~!\[[^\]]*\]\(' . preg_quote($cover, '~') . '\)\s*~u', '', $body, 1) ?? $body);
        }
        if (!preg_match('/[\p{L}\p{N}]/u', $body)) {
            $body = '';   // เหลือแต่เครื่องหมาย (เช่น ข่าวที่มีแค่รูป)
        }
        $plain = preg_replace('~!?\[([^\]]+)\]\([^)]+\)~u', '$1', $body) ?? $body;
        $newId = Database::insert('news', [
            'title'        => mb_substr($it['title'] ?: 'ไม่มีหัวข้อ', 0, 255),
            'excerpt'      => mb_substr(str_limit(trim(preg_replace('/^(##|-)\s+.*$/mu', '', $plain) ?? $plain), 220), 0, 500),
            'body'         => $body !== '' ? $body : $it['title'],
            'cover'        => $cover,
            'category'     => $it['category'],
            'status'       => $publish ? 'published' : 'draft',
            'published_at' => $it['date'] ?? date('Y-m-d H:i:s'),
            'author_id'    => $authorId,
            'source_ref'   => $ref,
        ]);
        return ['id' => $newId, 'warnings' => $warn, 'skipped' => false];
    }
}
