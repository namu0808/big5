<?php
/**
 * 샘플 결과지 검사(1.1.0, includes/big5_sample.php · sample.php · report.php 의 샘플 보기 — 대표 결정 2026-12-06).
 * 가상 응답 파일이 온전함(120문항·평가 4건·1~5) · DB 없이 채점되고 결과지 자료가 만들어짐 · 9장(다른 사람이 본 나) 자료가 있음 ·
 * 뚜렷한 다이얼(높은 쪽·낮은 쪽이 함께) · 저장한 성장 행동 key 가 실제로 있음 · 화면 규칙(공개·읽기 전용·첫 화면 버튼).
 * 실행: php tests/sample_test.php
 */
declare(strict_types=1);

require __DIR__ . '/lib.php';
require dirname(__DIR__) . '/includes/util.php';
require dirname(__DIR__) . '/includes/content_loader.php';
require dirname(__DIR__) . '/includes/report_builder.php';
require dirname(__DIR__) . '/includes/others.php';
require dirname(__DIR__) . '/includes/big5_sample.php';

$root = dirname(__DIR__);
$raw = json_decode((string) file_get_contents($root . '/data/sample_report.json'), true);
t_ok(is_array($raw) && count($raw['responses']) === 120 && count($raw['ratings']) === 4, '가상 응답: 정식 120문항 + 평가 4건');
$vals = array_merge(array_values($raw['responses']), ...array_map(static fn($r) => array_values($r['responses']), $raw['ratings']));
t_ok(min($vals) >= 1 && max($vals) <= 5, '모든 답이 1~5');
t_ok(array_map(static fn($r) => count($r['responses']), $raw['ratings']) === [20, 20, 20, 20], '평가는 간이 20문항씩');

$S = big5_sample_load();
t_ok(array_diff(['C', 'E', 'A', 'O', 'N'], array_keys($S['scores']['domains'])) === [] && count($S['scores']['domains']) === 5, '다섯 요인 채점');
t_ok(30 === count($S['scores']['facets']), '하위 요인 30개 채점');
t_ok('completed' === $S['session']['status'], '검사 줄은 끝낸 검사 모양');
$content = big5_content();
$items = big5_items('full120');
$R = big5_report_build($S['session'], $S['scores'], $items, $content);
t_ok($R['is_full'] === true && $R['date'] === '2026-12-01', '결과지 자료: 정식 검사 · 검사일 고정(' . $R['date'] . ')');
$bands = array_column($R['domains'], 'band', 'code');
t_ok(count(array_unique($bands)) >= 2 && $R['all_mid'] === false, '다이얼이 한쪽에 몰리지 않음(' . implode(' ', array_map(static fn($k, $v) => $k . ':' . $v, array_keys($bands), $bands)) . ')');
$pomp = array_map(static fn($x) => $x['pomp'], $R['domains']);
t_ok($pomp['C'] > 60 && $pomp['O'] > 60 && $pomp['E'] < 45, '성실성·개방성은 높은 쪽, 외향성은 낮은 쪽');
$others = big5_others_section($pomp, $S['ratings']);
t_ok($others !== null && $others['count'] === 4 && $others['excluded'] === 0, '9장 자료: 평가 4건 모두 씀');
t_ok(3 === count($others['relations']), '관계 세 가지(동료·가족·친구)');
t_ok($others['rows']['E']['direction'] === 'higher' && $others['rows']['N']['direction'] === 'lower', '남들은 외향성을 더 높게, 신경성을 더 낮게 봄');
$keys = [];
foreach ($content['growth']['domains'] as $dirs) {
    foreach (['grow', 'shadow'] as $dir) {
        foreach ($dirs[$dir]['actions'] ?? [] as $a) {
            $keys[] = $a['key'];
        }
    }
}
t_ok($S['growth'] !== [] && array_diff($S['growth'], $keys) === [], '저장한 성장 행동 key 가 문구 자료에 있음');
t_ok($S === big5_sample_load(), '다시 읽어도 같은 자료(고정)');

echo "-- 화면 규칙\n";
$src = (string) file_get_contents($root . '/sample.php');
t_ok(str_contains($src, "require_once __DIR__ . '/includes/bootstrap.php';") && !str_contains($src, 'auth_check') && !str_contains($src, '$pdo'), 'sample.php 는 공개 화면(bootstrap, 로그인·DB 없음)');
$rp = (string) file_get_contents($root . '/report.php');
t_ok(str_contains($rp, "defined('BIG5_SAMPLE_REPORT')") && str_contains($rp, 'if (!$big5ReadOnly) {' . "\n" . "    require_once __DIR__ . '/includes/auth_check.php';"), 'report.php: 샘플·관리자 보기가 아니면 로그인 검사');
t_ok(preg_match('/elseif \(\$big5SampleView\) \{\s+if \(big5_is_post\(\)\) \{ \/\/ 읽기 전용\s+http_response_code\(405\);/', $rp) === 1, 'report.php: 샘플 보기는 POST 를 받지 않음(405)');
t_ok(substr_count($rp, '$big5SampleView ?') >= 6 && str_contains($rp, '<?php if (!$big5ReadOnly): ?>'), 'report.php: 샘플 보기는 DB 대신 샘플 자료 · 성장 행동 고르기 없음');
$idx = (string) file_get_contents($root . '/index.php');
t_ok(str_contains($idx, "big5_url('sample.php')") && str_contains($idx, 'Big5 Dial(결과지) 샘플 보기'), "첫 화면에 'Big5 Dial(결과지) 샘플 보기' 버튼");
t_ok(substr_count((string) file_get_contents($root . '/includes/header.php'), '$page_canonical') >= 3, '머리의 대표 주소·og:url 이 $page_canonical 을 따름');
t_done();
