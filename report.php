<?php
/**
 * 결과 리포트 (PLAN 5장) — 한 페이지 안에서 위에서 아래로 읽는다. 상단 목차, 인쇄 시 장마다 새 페이지.
 *  표지 · 0 읽는 법 · 1 빅파이브란 · 2 일곱 가지 · 3 한눈에 · 4 다이얼별 · 5 조합 · 6 일터 · 7 관계 · 8 성장 · 부록
 *  9 다른 사람이 본 나(받은 타인 평가가 있을 때) · 10 지난번과 비교(앞선 완료 검사가 있을 때)
 * 본인 검사만 열람 — id 만 바꿔 남의 결과를 볼 수 없다.
 * 관리자 보기(0.14.0): admin/report.php 가 admin_check 뒤 BIG5_ADMIN_REPORT 를 정하고 이 파일을 싣는다 — 어느 계정의 완료 검사든
 *  (삭제한 계정의 보존 기록 포함) 같은 결과지를 읽기 전용으로 본다. POST 는 받지 않고 성장 행동 고르기·비교 링크는 그리지 않는다.
 * 샘플 보기(1.1.0): sample.php 가 가상 인물의 채점 결과($big5Sample)를 만들고 BIG5_SAMPLE_REPORT 를 정한 뒤 이 파일을 싣는다 — 로그인 없이 읽기 전용,
 *  DB 를 읽지도 쓰지도 않는다. 성장 행동 고르기·인쇄 단추는 그리지 않고, 위·끝에 샘플 안내 칸을 붙인다(includes/big5_sample.php).
 * 새로고침 없는 동작(ajax=1 POST): action=growth_add | growth_remove (domain, direction, action_key)
 */
declare(strict_types=1);

$big5AdminView = defined('BIG5_ADMIN_REPORT'); // 관리자 화면에서 실은 경우 — admin_check 가 이미 관리자 로그인을 확인했다
$big5SampleView = !$big5AdminView && defined('BIG5_SAMPLE_REPORT') && isset($big5Sample) && is_array($big5Sample); // sample.php 가 실은 경우 — 가상 인물, 로그인 없음
$big5ReadOnly = $big5AdminView || $big5SampleView;
if (!$big5ReadOnly) {
    require_once __DIR__ . '/includes/auth_check.php';
}
require_once __DIR__ . '/includes/test_session.php';
require_once __DIR__ . '/includes/not_found.php';
require_once __DIR__ . '/includes/content_loader.php';
require_once __DIR__ . '/includes/report_builder.php';
require_once __DIR__ . '/includes/report_charts.php';
require_once __DIR__ . '/includes/others.php';

const BIG5_GROWTH_MAX = 9; // 검사 한 번에 저장할 수 있는 성장 행동 수

$id = (int) big5_param('id', '0');
if ($big5AdminView) {
    if (big5_is_post()) { // 읽기 전용
        http_response_code(405);
        exit;
    }
    $session = $id > 0 ? big5_admin_session_get($pdo, $id) : null;
    if ($session === null || $session['status'] !== 'completed') {
        $layout_area = 'admin';
        big5_not_found();
    }
    // 결과지 안의 '나'는 이 검사의 주인 — 9장(받은 평가)·10장(앞선 검사)도 그 계정 기준
    $userId = (int) $session['user_id'];
    $big5User = ['id' => $userId, 'display_name' => $session['owner_label']];
} elseif ($big5SampleView) {
    if (big5_is_post()) { // 읽기 전용
        http_response_code(405);
        exit;
    }
    $id = 0;
    $userId = 0;
    $session = $big5Sample['session'];
    $big5User = ['id' => 0, 'display_name' => $big5Sample['name'] . '(가상 인물)'];
} else {
    $userId = (int) $big5User['id'];
    $session = $id > 0 ? big5_session_get($pdo, $id, $userId) : null;
}
$isAjax = big5_is_post() && ($_POST['ajax'] ?? '') === '1';

if ($session === null) {
    if ($isAjax) {
        big5_json(['ok' => 0, 'code' => 'not_found', 'error' => '검사를 찾을 수 없습니다.']);
    }
    big5_not_found();
}
if ($session['status'] !== 'completed') {
    if ($isAjax) {
        big5_json(['ok' => 0, 'code' => 'not_completed', 'error' => '아직 끝나지 않은 검사입니다.']);
    }
    big5_redirect('test.php?id=' . $id);
}

$content = big5_content();
$growthContent = $content['growth']['domains'] ?? [];

/** 이 검사에 저장한 성장 행동 key 목록 */
function big5_growth_saved(PDO $pdo, int $userId, int $sessionId): array
{
    $st = $pdo->prepare('SELECT domain, direction, action_key FROM big5_growth_choices WHERE user_id = ? AND session_id = ? ORDER BY id');
    $st->execute([$userId, $sessionId]);
    return $st->fetchAll();
}

if ($isAjax) {
    big5_csrf_check(true);
    $action = big5_param('action');
    $domain = big5_param('domain');
    $direction = big5_param('direction');
    $key = big5_param('action_key');
    $valid = false;
    foreach ((array) ($growthContent[$domain][$direction]['actions'] ?? []) as $a) {
        $valid = $valid || ($a['key'] ?? '') === $key;
    }
    if (!in_array($direction, ['grow', 'shadow'], true) || !$valid) {
        big5_json(['ok' => 0, 'code' => 'invalid', 'error' => '알 수 없는 행동입니다.']);
    }
    try {
        if ($action === 'growth_add') {
            $saved = big5_growth_saved($pdo, $userId, $id);
            if (!in_array($key, array_column($saved, 'action_key'), true)) {
                if (count($saved) >= BIG5_GROWTH_MAX) {
                    big5_json(['ok' => 0, 'code' => 'limit', 'error' => '성장 행동은 ' . BIG5_GROWTH_MAX . '개까지 저장할 수 있어요.']);
                }
                $pdo->prepare('INSERT INTO big5_growth_choices (user_id, session_id, domain, direction, action_key, created_at) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$userId, $id, $domain, $direction, $key, big5_now()]);
            }
        } elseif ($action === 'growth_remove') {
            $pdo->prepare('DELETE FROM big5_growth_choices WHERE user_id = ? AND session_id = ? AND action_key = ?')->execute([$userId, $id, $key]);
        } else {
            big5_json(['ok' => 0, 'code' => 'action', 'error' => '알 수 없는 요청입니다.']);
        }
        big5_json(['ok' => 1, 'saved' => array_column(big5_growth_saved($pdo, $userId, $id), 'action_key')]);
    } catch (Throwable $e) {
        error_log('다이얼 성장 행동 저장 오류: ' . $e->getMessage());
        big5_json(['ok' => 0, 'code' => 'server', 'error' => '저장하지 못했습니다. 잠시 뒤 다시 눌러 주세요.']);
    }
}

$items = big5_items((string) $session['test_type']);
$scores = $big5SampleView ? $big5Sample['scores'] : big5_scores_load($pdo, 'session', $id);
$R = big5_report_build($session, $scores, $items, $content);
$fx = $content['fixed'];
$D = $R['domains'];

// 성장 섹션 데이터 (JS 가 textContent 로 그린다)
$growthPayload = ['domains' => [], 'saved' => $big5SampleView ? $big5Sample['growth'] : array_column(big5_growth_saved($pdo, $userId, $id), 'action_key'), 'max' => BIG5_GROWTH_MAX];
foreach ($D as $d => $x) {
    foreach (['grow', 'shadow'] as $dir) {
        $g = $growthContent[$d][$dir] ?? ['label' => '', 'actions' => []];
        $growthPayload['domains'][$d][$dir] = ['label' => (string) $g['label'], 'actions' => array_values($g['actions'])];
    }
    $growthPayload['domains'][$d]['name'] = $x['name'];
    $growthPayload['domains'][$d]['band'] = $x['band'];
}

// 9장: 받은 타인 평가 (요인 단위, 평가자는 관계 범주로만)
$others = big5_others_section(array_map(static fn($x) => $x['pomp'], $D), $big5SampleView ? $big5Sample['ratings'] : big5_ratings_received($pdo, $userId));
// 10장: 바로 앞 완료 검사와 비교
$prev = $big5SampleView ? null : big5_session_previous($pdo, $session);
$retest = null;
if ($prev !== null) {
    $retest = [
        'prev' => $prev,
        'cmp' => big5_compare_scores(big5_scores_load($pdo, 'session', (int) $prev['id']), $scores),
        'growth' => array_values(array_filter(array_map(static fn($k) => big5_growth_text($growthContent, $k), big5_growth_keys($pdo, $userId, (int) $prev['id'])))),
    ];
}

// 장 번호 (9·10장은 데이터가 있을 때만 끼어든다)
$chapters = [
    'guide' => [0, $fx['reading_guide']['title']],
    'intro' => [1, $fx['intro']['title']],
    'cautions' => [2, $fx['seven_cautions']['title']],
    'glance' => [3, $fx['glance']['title']],
    'detail' => [4, $fx['detail']['title']],
    'combos' => [5, $fx['combos']['title']],
    'work' => [6, $fx['work']['title']],
    'relations' => [7, $fx['relations']['title']],
    'growth' => [8, $fx['growth']['title']],
];
if ($others !== null) {
    $chapters['others'] = [9, $fx['others']['title']];
}
if ($retest !== null) {
    $chapters['retest'] = [10, $fx['retest']['title']];
}
$chapters['appendix'] = [11, $fx['appendix']['title']];
$hd = static fn(string $k): string => $chapters[$k][0] . '. ' . $chapters[$k][1];

$radar = big5_radar_svg(array_values(array_map(static fn($x) => ['label' => $x['name'], 'value' => $x['pomp'], 'color' => $x['color']], $D)));

$page_title = 'Big5 Dial — 나의 다섯 다이얼';
$body_class = 'page-report';
$extra_css = ['print.css'];
$extra_js = ['report.js'];
if ($big5AdminView) {
    $layout_area = 'admin';
    $nav_active = 'results';
}
if ($big5SampleView) { // 샘플 — 검색 노출 허용(대표 결정 2026-12-06), 자기 대표 주소
    $page_title = 'Big5 Dial 샘플 — 빅파이브 성격검사 결과지';
    $meta_description = 'Big5 Test 결과지 샘플. 가상 인물의 다섯 다이얼과 하위 요인, 다른 사람이 본 나까지 실제 결과지 그대로 미리 볼 수 있습니다.';
    $page_indexable = true;
    $page_canonical = 'sample.php';
    $body_class = 'page-report is-sample';
}
require __DIR__ . '/includes/header.php';
?>
<?php if ($big5AdminView): /* 관리자 화면 규격(0.15.0, sbm.ai.kr doc/ADMIN-UI.md) — 머리는 .adm.adm-slim, 결과지는 .adm-report 안에 사용자 화면 그대로 */ ?>
<div class="adm adm-slim">
  <header class="adm-head">
    <div class="adm-head-text">
      <p class="adm-crumb"><a href="<?= h(big5_url('admin/results.php')) ?>">검사 기록</a> › 결과지 그대로 보기</p>
      <h1 class="adm-title">결과지 그대로 보기 <small class="adm-code">#<?= $id ?></small></h1>
      <p class="adm-lead">회원이 본 결과지 그대로입니다.</p>
    </div>
    <p class="adm-actions"><a class="adm-btn adm-btn-sm" href="<?= h(big5_url('admin/results.php')) ?>">검사 기록으로</a></p>
  </header>
  <p class="adm-note no-print" id="adminViewBar"><strong>관리자 보기(읽기 전용)</strong> · 검사 #<?= $id ?> · <?= $session['owner_retired'] ? '<span class="adm-badge adm-badge-off">삭제한 계정</span> · 사용자가 지운 기록(보존)' : h((string) $session['owner_label']) ?></p>
</div>
<div class="adm-report">
<?php endif; ?>
<div class="report" id="report">
<?= $big5SampleView ? big5_sample_top_html($big5Sample) : '' ?>

<!-- 표지 -->
<section class="r-cover" id="cover">
  <p class="r-kicker">Big5 Dial</p>
  <h1><?= h((string) $fx['report_title']) ?></h1>
  <p class="r-meta"><strong><?= h((string) $big5User['display_name']) ?></strong> · 검사일 <?= h($R['date']) ?> · <?= h($R['test_label']) ?> · 문항 <?= h($R['item_version']) ?></p>
  <div class="r-mini">
<?php foreach ($D as $d => $x): ?>
    <div class="r-mini-row">
      <span class="r-mini-name" style="--c: <?= h($x['color']) ?>"><?= h($x['name']) ?></span>
      <?= big5_bar_html($x['pomp'], $x['color'], $x['name'], 'sm') ?>
      <span class="r-mini-val"><?= h(number_format($x['pomp'], 1)) ?></span>
    </div>
<?php endforeach; ?>
  </div>
<?php if ($R['quality'] !== []): ?>
  <div class="notice-box quality-box">
    <p><strong>응답에 대해 알려 드릴 점</strong></p>
    <ul>
<?php foreach ($R['quality'] as $f): ?>
      <li><?= h(big5_quality_message($f)) ?></li>
<?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>
  <p class="r-actions no-print">
    <a class="btn btn-outline" href="#cautions">먼저 읽기: 꼭 알아야 할 일곱 가지</a>
<?php if (!$big5SampleView): ?>
    <button type="button" class="btn btn-primary" id="btnPrint">인쇄 / PDF 저장</button>
<?php endif; ?>
  </p>
  <nav class="r-toc no-print" aria-label="리포트 목차">
    <p class="r-toc-title">목차</p>
    <ol>
<?php foreach ($chapters as $k => [$no, $title]): ?>
      <li><a href="#<?= h($k) ?>"><?= h($no . '. ' . $title) ?></a></li>
<?php endforeach; ?>
    </ol>
  </nav>
</section>

<!-- 0. 읽는 법 -->
<section class="r-chapter" id="guide">
  <h2><?= h($hd('guide')) ?></h2>
<?php foreach ($fx['reading_guide']['paragraphs'] as $p): ?>
  <p><?= h_lines((string) $p) ?></p>
<?php endforeach; ?>
</section>

<!-- 1. 빅파이브란 -->
<section class="r-chapter" id="intro">
  <h2><?= h($hd('intro')) ?></h2>
<?php foreach ($fx['intro']['sections'] as $sec): ?>
  <h3><?= h((string) $sec['heading']) ?></h3>
<?php foreach ($sec['paragraphs'] as $p): ?>
  <p><?= h_lines((string) $p) ?></p>
<?php endforeach; ?>
<?php endforeach; ?>
  <h3><?= h((string) $fx['intro']['domain_table_title']) ?></h3>
  <div class="table-wrap"><table class="r-table">
    <tbody>
<?php foreach ($fx['intro']['domain_table'] as $row): ?>
      <tr><th scope="row"><span class="dot" style="--c: var(--c-<?= h((string) $row['code']) ?>)"></span><?= h((string) $row['name']) ?></th><td><?= h((string) $row['line']) ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
  <h3><?= h((string) $fx['intro']['mbti']['heading']) ?></h3>
  <p><?= h_lines((string) $fx['intro']['mbti']['paragraph']) ?></p>
  <div class="table-wrap"><table class="r-table r-table-compare">
    <thead><tr><?php foreach ($fx['intro']['mbti']['table']['head'] as $c): ?><th><?= h((string) $c) ?></th><?php endforeach; ?></tr></thead>
    <tbody>
<?php foreach ($fx['intro']['mbti']['table']['rows'] as $row): ?>
      <tr><?php foreach ($row as $i => $c): ?><?= $i === 0 ? '<th scope="row">' . h((string) $c) . '</th>' : '<td>' . h((string) $c) . '</td>' ?><?php endforeach; ?></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
</section>

<!-- 2. 일곱 가지 -->
<section class="r-chapter" id="cautions">
  <h2><?= h($hd('cautions')) ?></h2>
  <ol class="r-cautions">
<?php foreach ($fx['seven_cautions']['items'] as $it): ?>
    <li><strong><?= h((string) $it['title']) ?></strong> <?= h((string) $it['text']) ?></li>
<?php endforeach; ?>
  </ol>
</section>

<!-- 3. 한눈에 -->
<section class="r-chapter" id="glance">
  <h2><?= h($hd('glance')) ?></h2>
  <div class="r-glance">
    <div class="r-bars">
<?php foreach ($D as $d => $x): ?>
      <div class="r-bar-row">
        <div class="dial-head">
          <span class="dial-name" style="--c: <?= h($x['color']) ?>"><?= h($x['name']) ?></span>
          <span class="dial-score"><?= h(number_format($x['pomp'], 1)) ?> · <?= h($x['band_label']) ?></span>
        </div>
        <?= big5_bar_html($x['pomp'], $x['color'], $x['name']) ?>
        <p class="r-summary"><?= h((string) $x['entry']['summary_line']) ?></p>
      </div>
<?php endforeach; ?>
      <div class="r-scale-legend" aria-hidden="true"><span>0</span><span>35</span><span>65</span><span>100</span></div>
    </div>
    <div class="r-radar"><?= $radar /* 서버에서 만든 SVG, 글자는 h() 로 이스케이프됨 */ ?></div>
  </div>
  <p class="form-help"><?= h((string) $fx['glance']['band_note']) ?></p>
  <h3><?= h((string) $fx['glance']['standout_title']) ?></h3>
<?php if ($R['all_mid']): ?>
  <p><?= h((string) $fx['glance']['all_mid_note']) ?></p>
<?php else: ?>
  <p class="muted"><?= h((string) $fx['glance']['standout_intro']) ?></p>
  <div class="r-standout">
<?php foreach ($R['standout'] as $d): $x = $D[$d]; ?>
    <div class="r-card" style="--c: <?= h($x['color']) ?>">
      <p class="r-card-title"><?= h($x['name']) ?> <span><?= h(number_format($x['pomp'], 1)) ?> · <?= h($x['band_label']) ?></span></p>
      <p><?= h((string) $x['entry']['summary_line']) ?></p>
    </div>
<?php endforeach; ?>
  </div>
<?php endif; ?>
</section>

<!-- 4. 다이얼별 상세 -->
<section class="r-chapter" id="detail">
  <h2><?= h($hd('detail')) ?></h2>
<?php $h = $fx['detail']['headings']; $i = 0; foreach ($D as $d => $x): $i++; $e = $x['entry']; ?>
  <article class="r-domain" id="detail-<?= h($d) ?>" style="--c: <?= h($x['color']) ?>">
    <h3 class="r-domain-title"><span class="r-domain-no">4-<?= $i ?></span> <?= h($x['name']) ?> <small><?= h($x['tagline']) ?></small></h3>
    <h4><?= h((string) $h['about']) ?></h4>
    <p><?= h_lines($x['about']) ?></p>
    <h4><?= h((string) $h['position']) ?></h4>
    <div class="dial-head">
      <span class="dial-name" style="--c: <?= h($x['color']) ?>"><?= h($x['name']) ?></span>
      <span class="dial-score"><?= h(number_format($x['pomp'], 1)) ?> · <?= h($x['band_label']) ?><?php if ($x['near'] !== null): ?> · <span class="tag-near"><?= h((string) $fx['detail']['near_boundary_label']) ?></span><?php endif; ?></span>
    </div>
    <?= big5_bar_html($x['pomp'], $x['color'], $x['name']) ?>
    <p class="r-summary"><strong><?= h((string) $e['summary_line']) ?></strong></p>
<?php if ($x['near'] !== null): ?>
    <div class="r-near">
      <p><?= h((string) $fx['detail']['near_boundary_note']) ?></p>
      <p><strong><?= h($x['near']['band_label']) ?> 쪽이라면</strong> <?= h($x['near']['summary_line']) ?></p>
    </div>
<?php endif; ?>
    <h4><?= h((string) $h['body']) ?></h4>
<?php foreach ($e['body'] as $p): ?>
    <p><?= h_lines((string) $p) ?></p>
<?php endforeach; ?>
    <div class="r-two">
      <div><h4><?= h((string) $h['strengths']) ?></h4><ul><?php foreach ($e['strengths'] as $s): ?><li><?= h((string) $s) ?></li><?php endforeach; ?></ul></div>
      <div><h4><?= h((string) $h['cautions']) ?></h4><ul><?php foreach ($e['cautions'] as $s): ?><li><?= h((string) $s) ?></li><?php endforeach; ?></ul></div>
    </div>
<?php if (!empty($e['help_line'])): ?>
    <p class="notice-box r-help"><?= h((string) $e['help_line']) ?></p>
<?php endif; ?>
    <h4><?= h((string) $h['facets']) ?></h4>
<?php if ($R['is_full']): ?>
<?php if ($x['facet_spread']): ?>
    <p class="r-near"><?= h((string) $fx['detail']['facet_spread_note']) ?></p>
<?php endif; ?>
    <div class="r-facets">
<?php foreach ($x['facets'] as $f): ?>
      <div class="r-facet">
        <div class="dial-head"><span class="r-facet-name"><?= h($f['code'] . ' ' . $f['name']) ?></span><span class="dial-score"><?= h(number_format($f['pomp'], 1)) ?> · <?= h($f['band_label']) ?></span></div>
        <?= big5_bar_html($f['pomp'], $x['color'], $f['name'], 'sm') ?>
        <p class="r-facet-text"><span class="muted"><?= h($f['definition']) ?></span> <?= h($f['text']) ?></p>
      </div>
<?php endforeach; ?>
    </div>
<?php else: ?>
    <p class="muted"><?= h((string) $fx['detail']['mini_no_facets']) ?></p>
<?php endif; ?>
    <h4><?= h((string) $h['misconceptions']) ?></h4>
    <ul class="r-myths">
<?php foreach ($x['misconceptions'] as $m): ?>
      <li><strong><?= h((string) $m['title']) ?></strong> <?= h((string) $m['text']) ?></li>
<?php endforeach; ?>
    </ul>
    <h4><?= h((string) $h['closing']) ?></h4>
    <p class="r-closing"><?= h((string) $e['closing']) ?></p>
  </article>
<?php endforeach; ?>
</section>

<!-- 5. 조합 -->
<section class="r-chapter" id="combos">
  <h2><?= h($hd('combos')) ?></h2>
  <p><?= h((string) $fx['combos']['intro']) ?></p>
<?php foreach ($R['combos'] as $c): $rule = $c['rule']; ?>
  <div class="r-combo">
    <p class="r-combo-cond">
<?php foreach ($rule['when'] as $d => $b): if (!isset($D[$d])) { continue; } ?>
      <span class="chip" style="--c: <?= h($D[$d]['color']) ?>"><?= h($D[$d]['name'] . ' ' . $fx['band_labels'][$b]) ?></span>
<?php endforeach; ?>
<?php if (!$c['matched']): ?>
      <span class="chip chip-near">가까운 조합</span>
<?php endif; ?>
    </p>
    <h3><?= h((string) $rule['title']) ?></h3>
<?php foreach ($rule['body'] as $p): ?>
    <p><?= h_lines((string) $p) ?></p>
<?php endforeach; ?>
  </div>
<?php endforeach; ?>
</section>

<!-- 6. 일터 -->
<section class="r-chapter" id="work">
  <h2><?= h($hd('work')) ?></h2>
  <p><?= h((string) $fx['work']['intro']) ?></p>
<?php foreach (['style', 'team', 'pressure'] as $k): $sec = $R['work'][$k]; ?>
  <h3><?= h($sec['title']) ?></h3>
<?php foreach ($sec['rows'] as $row): ?>
  <p><span class="chip" style="--c: <?= h($D[$row['code']]['color']) ?>"><?= h($row['name'] . ' ' . $row['band_label']) ?></span> <?= h($row['text']) ?></p>
<?php endforeach; ?>
<?php if ($k === 'style'): $en = $R['work']['energy']; ?>
  <h3><?= h((string) $en['title']) ?></h3>
  <p class="form-help"><?= h((string) $en['note']) ?></p>
  <div class="table-wrap"><table class="r-table r-energy">
    <thead><tr><th>다이얼</th><th><?= h((string) $en['gain_label']) ?></th><th><?= h((string) $en['drain_label']) ?></th></tr></thead>
    <tbody>
<?php foreach ($en['rows'] as $row): ?>
      <tr>
        <th scope="row"><span class="dot" style="--c: <?= h($D[$row['code']]['color']) ?>"></span><?= h($row['name']) ?><br><small class="muted"><?= h($row['band_label']) ?></small></th>
        <td><ul><?php foreach ($row['gain'] as $g): ?><li><?= h((string) $g) ?></li><?php endforeach; ?></ul></td>
        <td><ul><?php foreach ($row['drain'] as $g): ?><li><?= h((string) $g) ?></li><?php endforeach; ?></ul></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
<?php endforeach; ?>
  <h3><?= h($R['work']['leader']['title']) ?></h3>
  <p class="muted"><?= h($R['work']['leader']['intro']) ?></p>
<?php foreach ($R['work']['leader']['rows'] as $row): ?>
  <p><span class="chip" style="--c: <?= h($D[$row['code']]['color']) ?>"><?= h($row['name'] . ' ' . $row['band_label']) ?></span> <?= h($row['text']) ?></p>
<?php endforeach; ?>
</section>

<!-- 7. 관계 -->
<section class="r-chapter" id="relations">
  <h2><?= h($hd('relations')) ?></h2>
  <p><?= h((string) $fx['relations']['intro']) ?></p>
<?php foreach ($R['relations'] as $sec): ?>
  <h3><?= h($sec['title']) ?></h3>
<?php foreach ($sec['rows'] as $row): ?>
  <p><span class="chip" style="--c: <?= h($D[$row['code']]['color']) ?>"><?= h($row['name'] . ' ' . $row['band_label']) ?></span> <?= h($row['text']) ?></p>
<?php endforeach; ?>
<?php endforeach; ?>
</section>

<!-- 8. 성장 -->
<section class="r-chapter" id="growth">
  <h2><?= h($hd('growth')) ?></h2>
<?php foreach ($fx['growth']['paragraphs'] as $p): ?>
  <p><?= h_lines((string) $p) ?></p>
<?php endforeach; ?>
<?php if (!$big5ReadOnly): ?>
  <p class="muted no-print"><?= h((string) $fx['growth']['how_to']) ?></p>
  <div class="r-growth no-print" id="growthApp"
       data-growth-b64="<?= h(base64_encode((string) json_encode($growthPayload, JSON_UNESCAPED_UNICODE))) ?>"
       data-csrf="<?= h(big5_csrf_token()) ?>"
       data-post="<?= h(big5_url('report.php?id=' . $id)) ?>"
       data-grow-label="<?= h((string) $fx['growth']['grow_label']) ?>"
       data-shadow-label="<?= h((string) $fx['growth']['shadow_label']) ?>">
    <div class="r-growth-pick" id="growthPick"></div>
    <div class="r-growth-list" id="growthList" aria-live="polite"></div>
    <p class="form-error" id="growthError" hidden></p>
  </div>
<?php endif; ?>
  <div class="r-growth-saved">
    <h3>저장한 성장 행동</h3>
    <ul id="growthSaved">
<?php
$savedKeys = $growthPayload['saved'];
$savedText = [];
foreach ($growthContent as $d => $dirs) {
    foreach (['grow', 'shadow'] as $dir) {
        foreach ($dirs[$dir]['actions'] ?? [] as $a) {
            if (in_array($a['key'], $savedKeys, true)) {
                $savedText[$a['key']] = (string) $a['text'];
            }
        }
    }
}
foreach ($savedKeys as $k): if (!isset($savedText[$k])) { continue; } ?>
      <li data-key="<?= h($k) ?>"><?= h($savedText[$k]) ?></li>
<?php endforeach; ?>
    </ul>
    <p class="muted" id="growthEmpty"<?= $savedText === [] ? '' : ' hidden' ?>>아직 저장한 행동이 없습니다.</p>
  </div>
</section>

<?php if ($others !== null):
    // 9장 — 계산은 includes/others.php (big5_others_section), 문구는 fixed.json 의 others
    $ox = $fx['others'];
    $os = $others['summary'];
    $oName = static fn(string $d): string => (string) $D[$d]['name'];
    $oNames = static fn(array $ds): string => implode(' · ', array_map($oName, $ds));
    $oFill = static fn(string $tpl, array $vars): string => strtr($tpl, $vars);
    $oPt = static fn(float $v): string => number_format($v, 1);
    $oOthersLabel = (string) ($others['single'] ? $ox['single_rater_label'] : $ox['average_label']);
    $oShowRel = $os['relation_kinds'] >= 2;
    // 한 줄 요약
    if (count($os['near']) === count($others['rows'])) {
        $oSummary = (string) $ox['summary']['all_near'];
    } else {
        $parts = [];
        foreach (['near', 'some', 'far'] as $lv) {
            if ($os[$lv] !== []) {
                $parts[] = $oFill((string) $ox['summary'][$lv], ['{n}' => (string) count($os[$lv])]);
            }
        }
        $oSummary = $ox['summary']['prefix'] . implode(', ', $parts) . $ox['summary']['suffix'];
    }
    // 전체 모양 문장
    $oShape = [];
    if ($os['order'] !== null) {
        $od = $os['order'];
        if ($od['top_same'] && $od['bottom_same']) {
            $oShape[] = $oFill((string) $ox['shape']['order_same'], ['{top}' => $oName($od['self_top']), '{bottom}' => $oName($od['self_bottom'])]);
        } else {
            $oShape[] = $od['top_same']
                ? $oFill((string) $ox['shape']['top_same'], ['{a}' => $oName($od['self_top'])])
                : $oFill((string) $ox['shape']['top_diff'], ['{a}' => $oName($od['self_top']), '{b}' => $oName($od['others_top'])]);
            $oShape[] = $od['bottom_same']
                ? $oFill((string) $ox['shape']['bottom_same'], ['{a}' => $oName($od['self_bottom'])])
                : $oFill((string) $ox['shape']['bottom_diff'], ['{a}' => $oName($od['self_bottom']), '{b}' => $oName($od['others_bottom'])]);
        }
    }
    if ($os['tilt'] !== null) {
        $oShape[] = $oFill((string) $ox['shape']['tilt_' . $os['tilt']], ['{n}' => (string) $os['tilt_count']]);
        if ($os['standout'] !== null) {
            $oShape[] = $oFill((string) $ox['shape']['standout'], ['{a}' => $oName($os['standout'])]);
        }
    }
    $oRadar = big5_radar_svg(
        array_values(array_map(static fn($d) => ['label' => $D[$d]['name'], 'value' => $others['rows'][$d]['self'], 'color' => $D[$d]['color']], array_keys($others['rows']))),
        320,
        array_values(array_map(static fn($r) => $r['others'], $others['rows']))
    );
    // 믿을 만한 정도 안내
    $oTrust = [$others['single'] ? (string) $ox['trust']['single'] : $oFill((string) $ox['trust']['count'], ['{n}' => (string) $others['count']])];
    if (isset($others['types']['mini20'])) {
        $oTrust[] = (string) $ox['trust']['mini'];
    }
    if (array_diff(array_keys($others['types']), [(string) $session['test_type']]) !== []) {
        $oTrust[] = (string) $ox['trust']['mixed'];
    }
    if ($others['excluded'] > 0) {
        $oTrust[] = $oFill((string) $ox['trust']['excluded'], ['{n}' => (string) $others['excluded']]);
    }
    $oTrust[] = (string) $ox['trust']['close'];
    // 대화 질문: 다르게 보는 곳 → 없으면 조금 다른 곳 → 그것도 없으면 일반 질문
    $oTalk = $os['far'] !== [] ? $os['far'] : $os['some'];
?>
<!-- 9. 다른 사람이 본 나 -->
<section class="r-chapter" id="others">
  <h2><?= h($hd('others')) ?></h2>
<?php foreach ($ox['guide'] as $g): ?>
  <p><?= h((string) $g) ?></p>
<?php endforeach; ?>
  <p class="r-others-rel">받은 평가 <?= (int) $others['count'] ?>건 ·
<?php $relTxt = []; foreach ($others['relations'] as $label => $cnt) { $relTxt[] = $label . ' ' . $cnt; } echo h(implode(', ', $relTxt)); ?>
  </p>

  <div class="o-top">
    <div class="o-sum">
      <p class="o-sum-line" id="othersSummary"><?= h($oSummary) ?></p>
      <ul class="o-groups">
<?php foreach (['far', 'some', 'near'] as $lv): if ($os[$lv] === []) { continue; } ?>
        <li class="o-group o-group-<?= h($lv) ?>"><span class="o-group-label"><?= h((string) $ox['level_labels'][$lv]) ?></span>
<?php foreach ($os[$lv] as $d): ?>
          <span class="chip" style="--c: <?= h($D[$d]['color']) ?>"><?= h($oName($d)) ?></span>
<?php endforeach; ?>
        </li>
<?php endforeach; ?>
      </ul>
      <p class="form-help"><?= h((string) $ox['gap_note']) ?></p>
    </div>
    <div class="o-radar">
      <div class="r-radar"><?= $oRadar ?></div>
      <p class="r-legend o-legend-radar"><span><em class="lg-shape"></em><?= h((string) $ox['legend']['radar_self']) ?></span><span><em class="lg-shape2"></em><?= h((string) $ox['legend']['radar_others']) ?></span></p>
    </div>
  </div>

  <p class="r-legend o-legend">
    <span><em class="lg-self"></em><?= h((string) $ox['legend']['self']) ?></span>
    <span><em class="lg-others"></em><?= h($oOthersLabel) ?></span>
<?php if (!$others['single']): ?>
    <span><em class="lg-range"></em><?= h((string) $ox['legend']['range']) ?></span>
<?php endif; ?>
<?php if ($oShowRel): ?>
    <span><em class="lg-rel">가</em><?= h((string) $ox['legend']['relation']) ?></span>
<?php endif; ?>
  </p>
  <div class="c-list o-list">
<?php foreach ($others['rows'] as $d => $row): $x = $D[$d]; ?>
    <div class="c-row o-row<?= $row['flag'] ? ' is-flag' : '' ?>" data-level="<?= h($row['level']) ?>">
      <div class="dial-head">
        <span class="dial-name" style="--c: <?= h($x['color']) ?>"><?= h($x['name']) ?></span>
        <span class="dial-score">나 <?= h($oPt($row['self'])) ?> · <?= h((string) ($others['single'] ? '한 사람' : '평균')) ?> <strong><?= h($oPt($row['others'])) ?></strong></span>
      </div>
      <?= big5_dumbbell_html($row, $x['color'], $x['name'], $oShowRel) ?>
      <p class="o-row-note">
        <span class="o-gap o-gap-<?= h($row['level']) ?>"><?= h($oFill((string) $ox['direction_labels'][$row['direction']], ['{gap}' => $oPt(abs($row['gap']))])) ?></span>
<?php if ($row['flag']): ?>
        <span class="tag-near"><?= h((string) $ox['gap_label']) ?></span>
<?php endif; ?>
<?php if ($row['band_cross']): ?>
        <span class="o-cross"><?= h($oFill((string) $ox['band_cross'], ['{self}' => (string) $fx['band_labels'][$row['band_self']], '{others}' => (string) $fx['band_labels'][$row['band_others']]])) ?></span>
<?php endif; ?>
<?php if ($row['pattern'] === 'consistent' || $row['pattern'] === 'split'): ?>
        <span class="o-pat"><?= h((string) $ox['pattern'][$row['pattern'] . '_tag']) ?></span>
<?php endif; ?>
      </p>
    </div>
<?php endforeach; ?>
  </div>

<?php if ($oShape !== []): ?>
  <h3><?= h((string) $ox['shape']['title']) ?></h3>
  <div id="othersShape">
<?php foreach ($oShape as $t): ?>
    <p><?= h($t) ?></p>
<?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($os['far'] !== []): ?>
  <h3><?= h((string) $ox['far']['title']) ?></h3>
  <p><?= h((string) $ox['far']['intro']) ?></p>
<?php foreach ($os['far'] as $d): $row = $others['rows'][$d]; $x = $D[$d]; ?>
  <div class="r-card o-card" style="--c: <?= h($x['color']) ?>">
    <p class="r-card-title"><?= h($x['name'] . ' — ' . $ox['direction_titles'][$row['direction']]) ?> <span>나 <?= h($oPt($row['self'])) ?> · 남 <?= h($oPt($row['others'])) ?></span></p>
    <ul>
<?php foreach ($ox['direction'][$d][$row['direction']] as $t): ?>
      <li><?= h((string) $t) ?></li>
<?php endforeach; ?>
    </ul>
<?php if ($row['pattern'] !== null): ?>
    <p class="o-card-pat"><?= h((string) $ox['pattern'][$row['pattern']]) ?> <span class="muted">(<?= h($oFill((string) $ox['pattern']['range'], ['{min}' => $oPt($row['min']), '{max}' => $oPt($row['max'])])) ?>)</span></p>
<?php endif; ?>
    <p class="o-card-vis"><strong><?= h((string) $ox['far']['visibility_label']) ?></strong> <?= h((string) $ox['visibility'][$d]) ?></p>
  </div>
<?php endforeach; ?>
<?php else: ?>
  <div class="r-near" id="othersAgree"><p><?= h((string) $ox['agree']) ?></p></div>
<?php endif; ?>

<?php if ($os['hidden_split'] !== []): ?>
  <h3><?= h((string) $ox['pattern']['hidden_title']) ?></h3>
  <p><?= h((string) $ox['pattern']['hidden_split']) ?></p>
  <ul id="othersHidden">
<?php foreach ($os['hidden_split'] as $d): $row = $others['rows'][$d]; ?>
    <li><strong><?= h($oName($d)) ?></strong> — <?= h($oFill((string) $ox['pattern']['range'], ['{min}' => $oPt($row['min']), '{max}' => $oPt($row['max'])])) ?></li>
<?php endforeach; ?>
  </ul>
<?php endif; ?>

<?php if ($os['relation_gaps'] !== []): ?>
  <h3><?= h((string) $ox['relation']['title']) ?></h3>
  <p><?= h((string) $ox['relation']['intro']) ?></p>
  <ul id="othersRelation">
<?php $oOne = false; foreach ($os['relation_gaps'] as $d): $row = $others['rows'][$d]; ?>
    <li><strong><?= h($oName($d)) ?></strong> —
<?php $relParts = []; foreach ($row['by_relation'] as $g) { $oOne = $oOne || $g['n'] === 1; $relParts[] = $g['label'] . ' ' . $oPt($g['avg']) . ($g['n'] === 1 ? ' (' . $ox['relation']['one'] . ')' : ''); } echo h(implode(' · ', $relParts)); ?>
    </li>
<?php endforeach; ?>
  </ul>
<?php if ($oOne): ?>
  <p class="form-help"><?= h((string) $ox['relation']['note']) ?></p>
<?php endif; ?>
<?php endif; ?>

  <div class="r-near o-trust" id="othersTrust">
    <p><strong><?= h((string) $ox['trust']['title']) ?></strong></p>
<?php foreach ($oTrust as $t): ?>
    <p><?= h($t) ?></p>
<?php endforeach; ?>
  </div>

  <h3><?= h((string) $ox['talk']['title']) ?></h3>
<?php foreach ($ox['talk']['intro'] as $t): ?>
  <p><?= h((string) $t) ?></p>
<?php endforeach; ?>
  <ul class="o-talk" id="othersTalk">
<?php if ($oTalk === []): foreach ($ox['talk']['general'] as $q): ?>
    <li><?= h((string) $q) ?></li>
<?php endforeach; else: foreach ($oTalk as $d): foreach ($ox['talk']['questions'][$d] as $q): ?>
    <li><span class="o-talk-dial" style="--c: <?= h($D[$d]['color']) ?>"><?= h($oName($d)) ?></span> <?= h((string) $q) ?></li>
<?php endforeach; endforeach; endif; ?>
  </ul>
</section>
<?php endif; ?>

<?php if ($retest !== null): $pv = $retest['prev']; ?>
<!-- 10. 지난번의 나와 비교 -->
<section class="r-chapter" id="retest">
  <h2><?= h($hd('retest')) ?></h2>
  <p class="muted">지난번: <?= h(substr((string) $pv['completed_at'], 0, 10)) ?> <?= h(big5_test_label((string) $pv['test_type'])) ?> → 이번: <?= h($R['date']) ?> <?= h($R['test_label']) ?></p>
<?php foreach ($fx['retest']['guide'] as $g): ?>
  <p><?= h((string) $g) ?></p>
<?php endforeach; ?>
  <p class="r-legend"><span><i></i>지난번</span><span><b></b>이번</span></p>
  <div class="c-list">
<?php foreach ($retest['cmp']['domains'] as $d => $row): if (!isset($D[$d])) { continue; } $x = $D[$d]; ?>
    <div class="c-row<?= $row['flag'] ? ' is-flag' : '' ?>">
      <div class="dial-head">
        <span class="dial-name" style="--c: <?= h($x['color']) ?>"><?= h($x['name']) ?></span>
        <span class="dial-score"><?= h(number_format($row['before'], 1)) ?> → <strong><?= h(number_format($row['after'], 1)) ?></strong> (<?= h(($row['diff'] > 0 ? '+' : '') . number_format($row['diff'], 1)) ?>)<?php if ($row['flag']): ?> <span class="tag-near">10점 이상</span><?php endif; ?></span>
      </div>
      <?= big5_bar_html($row['after'], $x['color'], $x['name'], 'lg', $row['before']) ?>
    </div>
<?php endforeach; ?>
  </div>
<?php $flagged = array_filter($retest['cmp']['facets'], static fn($r) => $r['flag']); if ($flagged !== []): ?>
  <h3>10점 이상 움직인 하위 요인</h3>
  <ul>
<?php foreach ($flagged as $code => $row): ?>
    <li><?= h($code . ' ' . (string) ($items['facets'][$code]['name'] ?? $code)) ?>: <?= h(number_format($row['before'], 1)) ?> → <?= h(number_format($row['after'], 1)) ?></li>
<?php endforeach; ?>
  </ul>
<?php endif; ?>
  <h3><?= h((string) $fx['retest']['growth_recall']) ?></h3>
<?php if ($retest['growth'] === []): ?>
  <p class="muted">지난번 검사에서 골라 둔 성장 행동이 없습니다.</p>
<?php else: ?>
  <ul id="growthRecall">
<?php foreach ($retest['growth'] as $t): ?>
    <li><?= h($t) ?></li>
<?php endforeach; ?>
  </ul>
<?php endif; ?>
<?php if (!$big5AdminView): ?>
  <p class="no-print"><a href="<?= h(big5_url('compare.php?pick[]=' . (int) $pv['id'] . '&pick[]=' . $id)) ?>">하위 요인까지 자세히 비교하기</a></p>
<?php else: ?>
  <p class="no-print"><a href="<?= h(big5_url('admin/report.php?id=' . (int) $pv['id'])) ?>">지난번 결과지 보기</a></p>
<?php endif; ?>
</section>
<?php endif; ?>

<!-- 부록 -->
<section class="r-chapter" id="appendix">
  <h2><?= h($hd('appendix')) ?></h2>
  <h3><?= h((string) $fx['appendix']['scoring']['title']) ?></h3>
<?php foreach ($fx['appendix']['scoring']['paragraphs'] as $p): ?>
  <p><?= h_lines((string) $p) ?></p>
<?php endforeach; ?>
  <div class="table-wrap"><table class="r-table r-scores">
    <thead><tr><th>다이얼</th><th>원점수</th><th>범위</th><th>0~100</th><th>구간</th></tr></thead>
    <tbody>
<?php foreach ($D as $d => $x): $min = $R['is_full'] ? 24 : 4; $max = $R['is_full'] ? 120 : 20; ?>
      <tr><th scope="row"><?= h($x['name']) ?></th><td><?= (int) $x['raw'] ?></td><td><?= $min ?>~<?= $max ?></td><td><?= h(number_format($x['pomp'], 1)) ?></td><td><?= h($x['band_label']) ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
  <h3><?= h((string) $fx['appendix']['glossary_title']) ?></h3>
  <dl class="r-glossary">
<?php foreach ($fx['appendix']['glossary'] as $g): ?>
    <dt><?= h((string) $g['term']) ?></dt><dd><?= h((string) $g['text']) ?></dd>
<?php endforeach; ?>
  </dl>
  <h3><?= h((string) $fx['appendix']['reading_title']) ?></h3>
  <ul>
<?php foreach ($fx['appendix']['reading'] as $r): ?>
    <li><?= h((string) $r['title']) ?> — <span class="muted"><?= h((string) $r['note']) ?></span></li>
<?php endforeach; ?>
  </ul>
  <p class="muted"><?= h((string) $fx['appendix']['reading_web']) ?></p>
  <h3><?= h((string) $fx['appendix']['sources_title']) ?></h3>
  <ul>
<?php foreach ($fx['appendix']['sources'] as $s): ?>
    <li><?= h((string) $s) ?></li>
<?php endforeach; ?>
    <li>채점 버전 <?= h((string) ($session['scoring_version'] ?? '')) ?> · 문항 <?= h($R['item_version']) ?> · <?= h(big5_version_label()) ?></li>
  </ul>
</section>

<?= $big5SampleView ? big5_sample_end_html() : '' ?>
<!-- 인쇄본 꼬리말: 쪽 아래 여백(@page)에 쪽마다 찍힌다. 화면에는 리포트 끝에 한 번 보인다 -->
<p class="print-footer muted"><?= h((string) $big5User['display_name']) ?> · 검사일 <?= h($R['date']) ?> · <?= h((string) $fx['print_footer']) ?></p>
<?php
/** CSS 문자열 안에 넣을 값 이스케이프 (따옴표·역슬래시·꺾쇠·줄바꿈) */
$cssStr = static fn(string $s): string => str_replace(['\\', '"', '<', '>', "\n", "\r"], ['\\\\', '\\"', '\\3C ', '\\3E ', ' ', ' '], $s);
$footerText = (string) $big5User['display_name'] . ' · 검사일 ' . $R['date'] . ' · ' . (string) $fx['print_footer'];
?>
<style>@media print { @page { @bottom-center { content: "<?= $cssStr($footerText) ?>"; font-size: 8pt; color: #666; font-family: "Pretendard Variable", Pretendard, "Apple SD Gothic Neo", "Malgun Gothic", "Noto Sans KR", sans-serif; } @bottom-right { content: counter(page) " / " counter(pages); font-size: 8pt; color: #999; } } }</style>
</div>
<?php if ($big5AdminView): ?>
</div>
<?php endif; ?>
<?= $big5SampleView ? big5_sample_dock_html() : '' ?>
<?php require __DIR__ . '/includes/footer.php';
