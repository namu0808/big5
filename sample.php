<?php
/**
 * 샘플 결과지(1.1.0, 대표 결정 2026-12-06) — 가상 인물의 Big5 Dial 을 로그인 없이 그대로 보여 준다.
 * 가상 응답을 채점해(includes/big5_sample.php) BIG5_SAMPLE_REPORT 를 정하고 사용자용 report.php 를 그대로 싣는다(관리자 보기와 같은 방식).
 * 읽기 전용: POST 는 받지 않고, 성장 행동 고르기·인쇄 단추는 그리지 않는다. DB 를 읽지도 쓰지도 않는다. 검색 노출 허용(대표 결정).
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/big5_sample.php';

try {
    $big5Sample = big5_sample_load();
} catch (Throwable $e) {
    error_log('다이얼 샘플 결과지: ' . $e->getMessage());
    http_response_code(503);
    $page_title = 'Big5 Dial 샘플';
    require __DIR__ . '/includes/header.php';
    echo '<p class="notice-box">지금은 샘플을 보여 드릴 수 없습니다. 잠시 뒤 다시 열어 주세요.</p>';
    require __DIR__ . '/includes/footer.php';
    exit;
}
define('BIG5_SAMPLE_REPORT', true);
require __DIR__ . '/report.php';
