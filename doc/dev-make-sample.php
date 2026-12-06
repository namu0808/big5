<?php
/**
 * 샘플 결과지(sample.php, 1.1.0)의 가상 응답 만들기 → data/sample_report.json
 * 가상 인물 '한결': 성실성·개방성은 높은 쪽, 외향성은 낮은 쪽, 친화성은 조금 높은 쪽, 신경성은 가운데(하위 요인은 갈리게).
 * 남이 본 평가 4건(간이 20문항 — 동료 2·가족 1·친구 1): 남들은 외향성을 더 높게, 신경성을 더 낮게 본다(9장이 읽을거리가 되게).
 * 고정 시드라 다시 돌려도 같은 파일이 나온다. 실제 사람의 응답이 아니다.
 * 실행: php doc/dev-make-sample.php   (data/sample_report.json 을 손으로 고치지 않는다)
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require $root . '/includes/items.php';

mt_srand(20261206);
/** 목표값(1~5) 둘레로 흔들린 응답 하나 — 역문항은 뒤집는다 */
$answer = static function (float $target, string $keyed): int {
    $roll = mt_rand(1, 100);
    $noise = $roll <= 12 ? -1 : ($roll >= 89 ? 1 : 0);
    $v = (int) max(1, min(5, round($target) + $noise));
    // 목표가 x.5 근처면 위아래를 섞는다
    if (abs($target - floor($target) - 0.5) < 0.2 && mt_rand(0, 1) === 1) {
        $v = (int) max(1, min(5, floor($target) + $noise));
    }
    return $keyed === '-' ? 6 - $v : $v;
};

$facet = [
    'C1' => 4.3, 'C2' => 4.4, 'C3' => 3.9, 'C4' => 4.2, 'C5' => 3.6, 'C6' => 3.3,
    'E1' => 2.8, 'E2' => 2.0, 'E3' => 2.6, 'E4' => 2.9, 'E5' => 1.9, 'E6' => 2.6,
    'A1' => 3.8, 'A2' => 4.2, 'A3' => 3.9, 'A4' => 3.3, 'A5' => 3.6, 'A6' => 3.7,
    'O1' => 4.3, 'O2' => 4.5, 'O3' => 3.9, 'O4' => 3.4, 'O5' => 4.4, 'O6' => 3.8,
    'N1' => 3.6, 'N2' => 2.5, 'N3' => 2.8, 'N4' => 3.5, 'N5' => 2.6, 'N6' => 3.1,
];
$self = [];
foreach (big5_items('full120')['items'] as $it) {
    $self[(string) $it['no']] = $answer($facet[$it['facet']], (string) $it['keyed']);
}
$raters = [
    ['colleague', ['C' => 4.5, 'E' => 3.2, 'A' => 3.6, 'O' => 3.8, 'N' => 2.2]],
    ['colleague', ['C' => 4.2, 'E' => 3.4, 'A' => 3.2, 'O' => 4.0, 'N' => 2.4]],
    ['family', ['C' => 3.4, 'E' => 2.6, 'A' => 4.2, 'O' => 4.0, 'N' => 3.6]],
    ['friend', ['C' => 3.8, 'E' => 3.6, 'A' => 4.0, 'O' => 4.4, 'N' => 2.6]],
];
$ratings = [];
foreach ($raters as [$relation, $target]) {
    $r = [];
    foreach (big5_items('mini20')['items'] as $it) {
        $r[(string) $it['no']] = $answer($target[$it['domain']], (string) $it['keyed']);
    }
    $ratings[] = ['relation' => $relation, 'test_type' => 'mini20', 'responses' => $r];
}
$out = [
    '_note' => '샘플 결과지(sample.php)의 가상 응답 — php doc/dev-make-sample.php 가 만든다. 손으로 고치지 않는다. 실제 사람의 응답이 아니다.',
    'name' => '한결',
    'completed_at' => '2026-12-01 10:00:00',
    'test_type' => 'full120',
    'responses' => $self,
    'ratings' => $ratings,
    'growth' => ['e_g_first_word', 'n_g_premortem', 'o_s_finish_one'],
];
file_put_contents($root . '/data/sample_report.json', json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n");
echo "data/sample_report.json 을 만들었습니다.\n";
