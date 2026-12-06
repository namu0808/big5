<?php
/**
 * 샘플 결과지(1.1.0, 대표 결정 2026-12-06) — 가상 인물의 응답을 실제 채점·결과지 코드에 넣어 로그인 없이 보여 준다(sample.php → report.php).
 * 가상 응답은 data/sample_report.json(← php doc/dev-make-sample.php). DB 를 읽지도 쓰지도 않는다.
 * 9장 '다른 사람이 본 나'까지 보이도록 가상 평가(간이 검사 4건)도 함께 채점한다. 10장(지난번과 비교)은 없다.
 */
declare(strict_types=1);

require_once __DIR__ . '/items.php';
require_once __DIR__ . '/scoring.php';

/**
 * 샘플 자료 — report.php 가 쓰는 모양:
 *  name(표지의 이름), session(검사 줄 — DB 의 것과 같은 열), scores(big5_scores_load 와 같은 모양),
 *  ratings(big5_ratings_received 와 같은 모양), growth(저장한 성장 행동 key 목록)
 */
function big5_sample_load(): array
{
    $raw = json_decode((string) file_get_contents(dirname(__DIR__) . '/data/sample_report.json'), true, 512, JSON_THROW_ON_ERROR);
    $type = (string) $raw['test_type'];
    $items = big5_items($type);
    if ($items === null) {
        throw new RuntimeException('샘플: 문항을 읽을 수 없습니다');
    }
    $ints = static fn(array $r): array => array_map('intval', $r);
    $ratings = [];
    foreach ((array) $raw['ratings'] as $r) {
        $ri = big5_items((string) $r['test_type']);
        $sc = big5_score($ri['items'], $ints((array) $r['responses']));
        $ratings[] = ['relation' => (string) $r['relation'], 'test_type' => (string) $r['test_type'], 'flags' => [],
            'domains' => array_map(static fn($x) => (float) $x['pomp'], $sc['domains'])];
    }
    return [
        'name' => (string) $raw['name'],
        'session' => ['id' => 0, 'user_id' => 0, 'status' => 'completed', 'test_type' => $type, 'completed_at' => (string) $raw['completed_at'],
            'item_version' => (string) $items['version'], 'scoring_version' => BIG5_SCORING_VERSION, 'quality_flags' => null],
        'scores' => big5_score($items['items'], $ints((array) $raw['responses'])),
        'ratings' => $ratings,
        'growth' => array_values(array_map('strval', (array) $raw['growth'])),
    ];
}

/** 샘플 화면 위 안내 칸(지도 위) */
function big5_sample_top_html(array $sample): string
{
    return '<div class="sample-top no-print"><p class="sample-kicker">Big5 Dial 샘플</p>'
        . '<p class="sample-who">가상 인물 <b>‘' . h((string) $sample['name']) . '’</b>의 결과지입니다. 실제 사람의 응답이 아니라, 지어낸 응답(정식 검사 120문항과 주변 네 사람의 평가)을 실제와 같은 방식으로 채점해 그렸습니다.</p></div>';
}

/** 샘플 화면 끝의 시작 칸 + 아래 붙박이 줄 */
function big5_sample_end_html(): string
{
    $go = h(big5_url(''));
    return '<div class="sample-end no-print"><p class="sample-end-t">나의 다섯 다이얼은 어디쯤 놓여 있을까요?</p>'
        . '<p class="sample-end-d">여기까지가 샘플입니다. 정식 검사는 120문항 약 15분, 간이 검사는 20문항 약 3분입니다.</p>'
        . '<a class="sample-go" href="' . $go . '">Big5 Test 시작하기</a><p class="sample-end-n">누구나 무료로 할 수 있습니다.</p></div>';
}

function big5_sample_dock_html(): string
{
    return '<div class="sample-dock no-print"><div class="sample-dock-in"><p><b>샘플 결과지</b><span> · 가상 인물의 Big5 Dial입니다</span></p>'
        . '<a class="sample-go" href="' . h(big5_url('')) . '">나도 해 보기</a></div></div>';
}
