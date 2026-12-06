# 다이얼(Dial) — Claude Code 작업 규칙

프로젝트: 빅파이브 성격 검사·결과 리포트 웹 프로그램 | 테이블 접두어: `big5_` | 저장소: `namu0808/big5`
**계획서·작업 지시서: `doc/PLAN.md`** · 원고 『다섯 개의 다이얼』: `doc/빅파이브 Big 5.md`(해석 문구·Mini-IPIP 번역·용어 사전의 근거) — 작업 전에 해당 장을 읽는다. PLAN 0.1의 '고정' 항목은 바꾸지 않는다(바꿀 필요가 보이면 이유를 들어 먼저 묻는다).
승인된 작업 계획(변경 제안 포함)은 아래 '승인된 변경' 절에 정리한다.

## 핵심 원칙 (PLAN 1.2)
1. UI는 심플하게 — 검사 화면은 문항에만 집중
2. 결과지는 풍부하게
3. 유형이 아니라 다이얼 — 'OO형' 금지, 높고 낮음을 좋고 나쁨으로 말하지 않음. 규준 비활성 동안 백분위 표현 금지

## 환경
- 기준 시각 한국 시간(KST). 날짜를 쓰기 전 `TZ=Asia/Seoul date` 확인. 코드는 `big5_now()`(Asia/Seoul)
- PHP 8.x 바닐라(Composer 불가), MariaDB 10.x `utf8mb4_unicode_ci`, 카페24 FTP 배포, 빌드 없음
- 서버 www.sbm.ai.kr(카페24), 설치 위치 **`{홈}/www/big5/`** (https://www.sbm.ai.kr/big5/). 2026-11-04 sonbm.com/big5/ 에서 옮김(새로 설치, 기존 주소 정리는 대표님이 직접). 앱 코드에는 도메인을 쓰지 않는다 — 경로는 `/big5` 기준, 초대 링크는 요청 호스트로 만든다
- UI: 바닐라 CSS(`assets/style.css`) + 바닐라 JS, Pretendard CDN(막혀도 시스템 폰트로 대체). 차트는 CSS 막대 + PHP 생성 SVG(외부 차트 라이브러리 없음)
- **색(0.16.1, 리뉴얼 6단계 2026-11-21 — sbm.ai.kr 기획서 6-2)**: `assets/style.css` 맨 위 `--color-main`(맑은 바이올렛 #6B4EDB, 홈과 같은 값)·`--color-big5`(회색) 한 곳에서만 바꾼다. `--accent`·상단 줄 `--gnb-accent` 는 이 변수를 쓴다. 다섯 요인 색은 `--c-*` 와 `data/content/domains.json` 의 `color` 를 같게(C 초록 #4F7F3A · E 주황 · A 분홍 · O 바이올렛 · N 회색 — 청록·파랑 없음). 글꼴·짜임은 그대로
- **상단은 공부력 진단과 같은 `.gnb`(0.10.1~, 0.15.1부터 홈의 '맑은 하늘' 모양(홈 0.13.0) — `assets/style.css` 끝 '상단 줄' 블록 `--gnb-*`)** — SBM 표식 = 사이트 홈(`/`), 'Dial' = 다이얼 시작, 메뉴 'SBM 진단 검사 홈'·내 기록·타인 평가·다이얼 기록, [내 계정]/[로그인]. 상단 글꼴은 Pretendard(0.15.1부터 Noto Serif KR 을 싣지 않는다). `.topbar` 이름은 인쇄 숨김용으로 함께 둔다. 가입 문구는 '익명으로 가입'(이름·연락처 없음)

## 파일 구조 원칙
- **루트에는 문서를 두지 않는다 — `CLAUDE.md` 하나만.** 계획서·원고·안내서·점검표 등 모든 문서는 `doc/` (사용자 지시 2026-11-05)
- DB 접속 정보: 웹루트 밖 `{홈}/config/big5_db.php` (견본 `doc/big5_db.sample.php`). `includes/db_config.php`는 로더(심) — 접속 정보 넣지 않음. 계약: 전역 `$pdo`(PDO|null) + `BIG5_DB_*`, `BIG5_EXPORT_SALT`, (선택) `BIG5_BASE_URL`
- **경로는 모두 `big5_url('경로')`** (`includes/util.php`). `/admin/...` 같은 루트 기준 절대 경로 하드코딩 금지. 루트 `.htaccess`가 `RewriteEngine On`으로 WordPress 재작성 규칙 상속을 끊는다
- 화면 첫 require: 공개 화면 `includes/bootstrap.php`, 사용자 화면 `includes/auth_check.php`(`$big5User`), 관리자 화면 `includes/admin_check.php`(`$big5Admin`)
- `/admin` 모든 파일은 `declare(strict_types=1);` 바로 다음 첫 문장이 `require_once '../includes/admin_check.php';` (예외: `admin/login.php`)
- **계정은 사이트 공통(0.10.0~)**: 계정 테이블은 `sbm_users` 하나(저장소 `namu0808/sbm.ai.kr` 의 `core/`, 서버 `{홈}/www/core/`). 다이얼은 `includes/core_link.php` 로 코어를 싣고(`SBM_CORE_DIR` → `../core` → `../sbm.ai.kr/core`) `big5_*` 인증·세션·CSRF 함수는 `sbm_*` 를 감싼다
  - 로그인·가입·비밀번호·계정 전체 삭제 화면은 사이트 공통 `/account/` — `big5_account_url('login.php', next)`. 다이얼 `login.php`·`register.php` 는 넘기기만 한다. 다이얼 `account.php` 는 다이얼 기록만 지운다
  - 공통 계정의 전체 삭제는 서비스 훅 `includes/sbm_hook.php`(`big5_sbm_summary`·`big5_sbm_delete`, PDO 만). **0.11.0(2026-11-10 대표 지시)부터 다이얼 기록은 DB 에서 실제로 지우지 않는다**: 계정 전체 삭제 때는 계정이 은퇴(`~del{id}`, 로그인 불가)하고 기록은 그대로·초대 링크만 만료, '다이얼 기록만 지우기'(`account.php`)는 빈 은퇴 계정(`sbm_user_tombstone_create()`)으로 검사·초대·성장 행동의 user_id 를 옮긴다(`includes/user_delete.php`). 다이얼 테이블이 바뀌면 `includes/user_delete.php` 를 함께 고친다. 관리자 사용자 화면은 은퇴 계정을 '삭제한 계정'으로 보이고 다시 켜지 못하게 한다
  - **관리자 입구는 사이트 통합 관리자(0.12.0, 홈 0.8.0 — 계획 sbm.ai.kr `doc/PLAN-admin.md`)**: 로그인 없이 다이얼 관리자 화면 → `/admin/login.php?next=지금 화면`(`includes/admin_check.php`, `sbm_admin_url()`). 다이얼 `admin/login.php`·`admin/logout.php` 는 통합 화면으로 넘기기만(코어가 옛 판이면 예전 화면), `admin/users.php` 는 통합 '회원 관리' `/admin/users.php` 로 넘긴다(다이얼 메뉴에서 '사용자' 뺌). 관리자 머리 아래에 통합 관리자 메뉴 줄(`sbm_admin_links()`, `.adm-bar`). 통합 첫 화면의 다이얼 숫자는 훅 `big5_sbm_admin_summary()`(`includes/sbm_hook.php`, 쿼리는 `big5_admin_counts()` 와 같게 — 집계를 바꾸면 함께). 스모크에서 관리자 로그인 화면 판별은 `lib.js` 의 `isAdminLogin(url)`
- 세션: 사이트 공통 `SBMSESSID`, 쿠키 경로 `/`(`big5_session_begin()` → `sbm_session_begin()`). 사용자 `$_SESSION['user_id']`, 관리자 `$_SESSION['admin_id']` 분리. 다이얼 세션 키는 `big5_` 접두어
- `api.php` 같은 전용 API 파일 만들지 않음 — 각 화면이 자기에게 POST. 새로고침 없는 동작만 `ajax=1` fetch POST → JSON `{ok, code, error, ...}` (`big5_json()`)
- 모든 POST는 CSRF 검사 (`big5_csrf_field()` / `big5_csrf_check()`)
- 스키마 단일 원본 `includes/big5_schema.php` (MariaDB·SQLite DDL 나란히, 멱등 — 먼저 `sbm_ensure_schema()`, 외래 키는 `sbm_users(id)`). 설치 `1time/install.php`(서버 `/big5/install.php`로 올려 1회 실행 후 삭제). 0.9.x → 0.10 계정 이전 `1time/migrate_sbm_users.php`(MariaDB 전용 구문은 이 파일에만, `/big5/` 에 올려 1회 실행 후 삭제)
- 앱 쿼리는 표준 SQL만 (SQLite 검증이 돌아야 함). `NOW()` 대신 `big5_now()`
- 해석 문구는 `data/content/*.json`, 문항은 `data/items_*.json` — 코드와 분리. 문항 JSON 은 `data/source/master_*.csv`(원문 대조 확정본, `php tests/source_compare.php`)로만 만든다. `data/`·`includes/`·`tests/`는 `Deny from all`
- 버전 단일 원본 `includes/version.php` — 기능 추가 MINOR, 고침·문구 PATCH
- **버전 규칙(대표 지시 2026-12-06)**: 사이트의 검사 버전은 정식 판 번호로 조정했다(SBM MAP 1.5.0 · YET MAP 1.0.0 · PEAR MAP 1.0.0 · Big5 Test 1.0.0). **홈(sbm.ai.kr)의 버전은 네 검사 중 가장 높은 버전과 같게 둔다** — 이 앱의 버전을 올려 네 검사 중 가장 높아지면(또는 이미 가장 높은 앱이면) 홈 저장소 `includes/version.php` 의 `SBM_VERSION` 도 같은 번호로 올려 함께 배포한다(홈 `tests/version_test.php` 가 본다)

## 코딩 원칙
1. PDO + Prepared Statements만 (mysqli·SQL 문자열 연결 금지)
2. `password_hash()` / `password_verify()`
3. 출력은 `h()`(htmlspecialchars ENT_QUOTES UTF-8). JSON 문구도 이스케이프, 줄바꿈만 `h_lines()`. JS에서 사용자 텍스트 innerHTML 금지
4. 에러는 `error_log()`만, 화면 출력 금지. `eval()` 금지
5. 한국어 주석, `declare(strict_types=1)`, LF
6. 모바일 우선 (검사 화면 선택지 버튼은 엄지 크기)
7. 문항은 `data/source/`의 IPIP 원문 키를 근거로만 — 기억으로 짓지 않음

## 검증
- **두 저장소를 나란히 클론해야 검증이 돈다**: `/home/user/big5` 와 `/home/user/sbm.ai.kr`(코어·홈·`/account/`). 개발 라우터가 `/big5/` 바깥을 옆 저장소 라우터로 넘긴다(`SBM_HOME_DIR`), 같은 DB(`SBM_DB_CONFIG` ← `BIG5_DB_CONFIG`)
- 일괄: `node doc/pw/run.js` (CLI + 브라우저) · `--cli` · `--pw`
  - CLI: `php tests/run.php` (모든 PHP `php -l` + `tests/*_test.php`: 스키마·인증, 채점·문항 구조·원문 키 일치, `migrate_test.php`(공통 계정 이전 — MariaDB 에서만, 0.9.1 스키마 `tests/fixtures/`))
  - 원문 대조: `php tests/source_compare.php [--write-master]` → `data/source/master_*.csv` (A·D 추출본이 있으면 그 값 우선)
  - 문항 JSON 빌드: `php tests/build_items.php` (master + `data/translate/*.csv` → `data/items_*.json`, `data/review_items.md`. 정식·간이 공통 문항은 `data/translate/shared_items.csv` — 문장은 원고 부록 A 기준으로 통일, 빌드가 방향·문장 일치를 확인). 문항 JSON 을 손으로 고치지 않는다
  - 해석 문구: `data/content/*.json` 7개(키 구조는 `includes/content_loader.php` 머리 주석). 점검 `includes/content_check.php`(CLI `tests/content_test.php`·관리자 `admin/content.php` 공유), 검수본 `php tests/build_review_content.php` → `data/review_content.md`. 문구를 고치면 둘 다 다시 돌린다
  - 리포트: 데이터 구성 `includes/report_builder.php`(순수 함수, `tests/report_test.php`), 차트 `includes/report_charts.php`(CSS 막대·SVG 레이더), 인쇄 `assets/print.css` + `report.php` 의 `@page @bottom-center` 꼬리말. 샘플 검사 `php doc/dev-seed-reports.php`(all3·random·extreme·mini·nhigh)
  - 재검사·타인 평가: `includes/others.php`(초대 토큰 해시·14일, 평가 채점, 리포트 9장·10장 데이터), `includes/user_delete.php`(내 데이터 전체 삭제), 검사 화면 마크업 `includes/test_ui.php`(test.php·rate.php 공용). CLI `tests/others_test.php`
  - **관리자 화면 규격(0.15.0, 2026-11-13 대표 결정 — sbm.ai.kr `doc/ADMIN-UI.md`)**: 머리 세 줄(`header.adm-top.topbar` → 서비스 줄 `.adm-bar` → 메뉴 `.adm-sub`)·꼬리 한 줄(`includes/header.php`·`footer.php` 의 관리자 가지), 공용 CSS 는 사이트 루트 `/assets/admin.css`(홈 저장소 — 부품 `.adm-*`), 이 앱 `assets/admin.css` 에는 이 앱에만 있는 것(분포 그림·미리보기)만. 메뉴 이름 = 화면 제목: 한눈에 보기 `index` · 검사 기록 `results`(50건씩·끝낸 날 필터 `big5_admin_date()`, └ 결과지 그대로 보기 `report`) · **분석 `analysis`(0.15.0 새 화면 — 첫 화면에 있던 응답 품질·요인별 분포를 옮김)** · 문항 `items` · 결과 문장 `content`(옛 '해석 문구') · 규준 `norms` · CSV 내려받기 `export`. 관리자 화면에 옛 부품(`.btn`·`.table`·`.stat`·`.badge` …)을 쓰지 않는다(`doc/pw/admin-smoke.js` 가 본다). 통합 첫 화면 '최근 끝낸 검사' 훅 `big5_sbm_admin_recent()`(`includes/sbm_hook.php`)
  - 관리자 결과지(0.14.0, 2026-11-11 대표 지시): `admin/results.php`(완료 검사 목록 — `big5_admin_results()`, 삭제한 계정의 보존 기록 포함) → `admin/report.php?id=`(`BIG5_ADMIN_REPORT` 를 정하고 사용자용 `report.php` 를 그대로 실음 — 읽기 전용: POST 405, 성장 행동 고르기·비교 링크 없음, 주인은 `big5_admin_session_get()`). 결과지 화면을 고치면 관리자 보기(`$big5AdminView`)도 함께 확인
  - **샘플 결과지(1.1.0, 2026-12-06 대표 결정)**: `sample.php` 가 `BIG5_SAMPLE_REPORT` 를 정하고 `report.php` 를 그대로 싣는다(관리자 보기와 같은 방식의 세 번째 모드) — 가상 인물 '한결'의 정식 120문항 + 가상 평가 4건(9장)을 **로그인 없이**, 읽기 전용(POST 405, 인쇄 단추·성장 행동 고르기·10장 없음), DB 조회·쓰기 없이 보여 준다(검색 노출, canonical 은 머리의 `$page_canonical`). 응답은 `data/sample_report.json` ← `php doc/dev-make-sample.php`(고정 시드, 손으로 고치지 않는다). 안내 칸은 `includes/big5_sample.php`, 모양 `.sample-*`(`assets/style.css` 끝, 인쇄 때 숨김). 첫 화면에 'Big5 Dial(결과지) 샘플 보기' 버튼, 홈 카드에서도 온다. 결과지 화면을 고치면 샘플 보기(`$big5SampleView`)도 함께 확인. 검사 `tests/sample_test.php`·`doc/pw/sample-smoke.js`
  - 관리자: 집계·분포·규준·익명 CSV 는 `includes/admin_stats.php`(CLI `tests/admin_test.php` — /admin 첫 문장 규칙도 검사). 규준은 품질 통과 정식 검사 300건 이상일 때만 계산, 저장 시 비활성
  - 브라우저: `doc/pw/*-smoke.js` — 개발 서버를 스스로 띄움(`BIG5_DB_CONFIG=doc/dev-db-sqlite.php php -S 127.0.0.1:8093 doc/dev-router.php`, 주소 `http://127.0.0.1:8093/big5/`). 라우터가 운영 .htaccess 의 403 차단을 흉내 낸다
  - 손으로 띄울 때: `php doc/dev-sqlite-setup.php` 후 위 서버 명령
  - **운영과 같은 MariaDB 로 검증**: `BIG5_TEST_DB=mysql node doc/pw/run.js` (설정 `doc/dev-db-mysql.php`, 로컬 DB `big5_test`/계정 `big5dev`, sql_mode 에 ONLY_FULL_GROUP_BY). 클라우드 세션에서는 `apt-get install mariadb-server` 후 `mysqld_safe --user=mysql &` 로 띄우고 DB·계정을 만든다. 배포 전 SQLite·MariaDB 둘 다 전건 PASS
  - 반응형: `doc/pw/responsive-smoke.js` (390·768·1280px)
- 배포 묶음: `php doc/make-dist.php` → `dist/big5-deploy-YYYYMMDD.zip`(git 제외, install.php·migrate_sbm_users.php 포함) + `doc/배포-파일목록.txt`. 사이트 전체 배포 순서(홈·코어 → 다이얼 → 계정 이전)는 **sbm.ai.kr 저장소 `doc/배포-안내.md`**. 다이얼 단독 설치는 `doc/배포-안내.md`, 점검표 `doc/점검표-2026-11-02.md`
- 전건 PASS 후 커밋. 커밋 메시지·코드에 모델 식별자 넣지 않음

## 작업 프로세스 (대표 지시 2026-11-09 — 모든 클라우드 세션에서 항상)
1. **브랜치에서 작업** — 세션에 지정된 작업 브랜치(없으면 새로)에서만 고친다. `main` 에서 바로 고치지 않는다. 시작할 때 `git fetch origin main` 후 최신 `main` 위에서 시작
2. **자체 테스트** — 아래 '검증'의 절차를 스스로 돌려 모두 통과시킨다(CLI·브라우저 스모크·로컬 DB 등, 바꾼 범위에 맞게). 실패를 남긴 채 다음 단계로 가지 않는다
3. **`main` 에 합쳐 푸시** — 작업 브랜치 커밋·푸시 → `git fetch origin main` → 대표님이 올린 커밋이 있으면 그 위로 rebase 하고 다시 테스트 → `main` fast-forward 푸시, 작업 브랜치도 같은 커밋으로. 그리고 대표님께 **FTP 로 올릴 파일 목록, 한 번 실행할 설치 파일(있으면 실행 뒤 지울 것), 실서버에서 확인할 항목 체크리스트** 를 드린다(비개발자 기준, 명령은 한 줄씩)
4. **대표님 배포·확인** — 대표님이 `git pull` → FTP 업로드 → 실서버 확인 → "확인했다" 고 알려 주신다
5. **배포 기록·태그** — 확인 말씀을 들으면 'Git' 의 배포 기록에 `날짜 → 커밋 (내용)` 한 줄을 더해 같은 순서(브랜치 → `main`)로 올리고, 태그 푸시가 되면 그 커밋에 `deploy-YYYY-MM-DD(-N)`(KST, 붙이기 전 `git ls-remote --tags origin` 으로 그날 마지막 번호 확인) 태그도 붙인다. 막혀 있으면(403) 기록만 남기고 그렇게 알린다. 다음 배포 때 FTP 파일 목록은 마지막 기록 커밋과 비교해(`git diff --name-only 기록커밋 HEAD`) 만든다
- 문서·테스트만 바뀌어 서버에 올릴 것이 없으면 3의 안내·4·5 는 건너뛰고 그렇게 알린다
- 함께 바뀐 형제 저장소(sonbm.com · sbm.ai.kr · sbmtest · big5)가 있으면 같은 절차를 각각 밟고, 배포 기록에 서로 '함께' 를 적는다

## Git
- 작업 브랜치에 커밋·푸시 → 검증 통과 시 `main`에 fast-forward 병합까지 (사용자 지시 2026-11-02, 단계마다)
- 단계가 끝나면 PLAN 10장 완료 기준을 보고하고 다음 단계로
- 배포 기록 — 2026-11-10부터는 대표님이 실서버 확인을 알려 주시면 Claude 가 아래에 `기록: YYYY-MM-DD(KST) → 커밋 (내용)` 한 줄을 더하고, 태그 푸시가 되면 `deploy-…` 태그도 붙인다(막혀 있으면 기록만). 그 전 줄들은 대표님이 직접 붙인 배포 태그 기록이다
  - 기록: `deploy-2026-11-05` → `1c0e504` (www.sbm.ai.kr/big5/ 새 서버, 0.9.1)
  - 기록: `deploy-2026-11-05-2` → `253c108` (사이트 공통 계정 연동·계정 이전, 0.10.0)
  - 기록: `deploy-2026-11-09` → `31c15aa` (0.10.1 — 상단을 공부력 진단과 같은 .gnb 로·SBM 표식 → 사이트 홈·'익명으로 가입' 문구)
  - 기록: 2026-11-10 → `90e10ca` (0.11.0 — 다이얼 기록 삭제는 DB 보존: 전체 삭제는 초대 만료만, '기록만 지우기'는 은퇴 계정으로 옮김, 관리자 '삭제한 계정' / 홈 0.7.0·공부력 진단 0.7.0 과 함께)
  - 기록: 2026-11-10 → `1a99773` (0.12.0 — 관리자 입구를 사이트 통합 관리자로: 로그인·로그아웃 넘기기, 통합 메뉴 줄, 사용자 화면 → 통합 회원 관리, 첫 화면 숫자 훅 / 홈 0.8.0·공부력 진단 0.8.0 과 함께 / 태그 막힘)
  - 기록: 2026-11-11 → `99e9526` (0.12.1 — 상단 줄을 사이트 디자인 '측정 기록지'로 / 홈 0.10.0 `9904db7`·공부력 진단 0.8.1·PEAR Test 0.1.3 과 함께 / 태그 막힘)
  - 기록: 2026-11-11 → `a1d99c6` (0.12.2 — 시작 화면 검색어 보강 '성격검사'·구조화 데이터 / 홈 0.10.2 `aecea20`·공부력 진단 0.8.2·PEAR Test 0.1.4 와 함께 / 태그 막힘)
  - 기록: 2026-11-11 → `10e2def` (0.13.0 — 리포트 9장 '다른 사람이 본 나' 확장: 겹친 레이더·아령 그림·차이 해설·관계별 비교·대화 질문 / 0.14.0 — 관리자 '결과지': 회원의 실제 결과지 보기, 삭제한 계정의 보존 기록 포함 / 대표 실서버 확인·문구 검수 완료 / 태그 막힘)
  - 기록: 2026-11-14 → `48691be` (0.15.0 — 관리자 화면 통일: 사이트 공통 규격(머리 세 줄·공용 관리자 CSS·메뉴 이름), 새 화면 '분석'(응답 품질·요인별 분포), 검사 기록 끝낸 날 필터, 최근 끝낸 검사 훅 / 홈 0.12.0 `3affafb`·공부력 진단 0.9.0 `e64b120`·PEAR Test 0.2.0 `434a0da`·YET Test 0.2.0 `0cfcb4d` 와 함께 / 대표 실서버 확인 / 태그 막힘)
  - 기록: 2026-11-15 → `d5f5162` (0.15.1 — 상단 줄을 사이트 디자인 '맑은 하늘'로, 상단용 Noto Serif 불러오기 뺌 / 홈 0.13.2 `a285ffc`·공부력 진단 0.9.1 `2f9846a`·PEAR Test 0.2.1 `97010c4`·YET Test 0.2.1 `7cc4411` 과 함께 / 대표 실서버 확인 / 태그 막힘)
  - 기록: 2026-11-21 → `3569f96` (0.16.0 — 리포지셔닝: 앱 이름 Dial → Big5 Test, 결과지 이름 Big5 Dial, 사이트 이름 SBM 공부력 지도, 막 끝낸 결과지 위 'Big5 Dial이 그려졌습니다' / 홈 0.14.1 `0b419e5`·공부력 진단 0.11.0 `24c38e6`·PEAR 0.4.0 `53d880d`·YET 0.4.0 `8a47377` 과 함께 / 대표 실서버 확인 / 태그 막힘)
  - 기록: 2026-11-21 → `b26fbba` (0.16.1 — 리포지셔닝 6단계 색: 강조·상단 줄 맑은 바이올렛, 다섯 요인 색에서 청록·파랑 뺌 / 홈 0.15.0 `510c3ff`·공부력 진단 0.11.1 `97e80e8`·PEAR 0.4.1 `2a4f0d8`·YET 0.4.1 `f133b6c` 과 함께 / 대표 실서버 확인 / 태그 막힘)
  - 기록: 2026-11-21 → `b0f1626` (0.16.2 — 리포지셔닝 7·8단계: 관리자 CSV 맨 끝 칸 research_consent(남이 해 준 평가는 해당 없음), 동의하지 않은 계정은 공통 동의 화면으로(관리자 제외), 휴대폰 점검 — 상단 줄 링크 44px·작은 단추 44px·결과지 목차 줄 간격 / 홈 0.16.0 `0a6c20a`·공부력 진단 0.11.2 `8af2bd7`·PEAR 0.4.2 `d097984`·YET 0.4.2 `22e38b1` 과 함께 / 대표 실서버 확인 / 태그 막힘)
  - 기록: 2026-12-06 → `33358a5` (1.0.0 — 버전 번호 조정(대표 지시): 0.16.2 → 1.0.0, 기능 변경 없음, `includes/version.php` 하나 / SBM MAP 1.5.0 `d982762`·YET 1.0.0 `af98973`·PEAR 1.0.0 `7d59b09` 와 함께 / 대표 실서버 확인 / 태그 막힘)
  - 기록: 2026-12-06 → `53de76c` (1.1.0 — 샘플 결과지: 가상 인물의 Big5 Dial 을 로그인 없이 보는 `sample.php`(`report.php` 샘플 모드 — 읽기 전용, 9장 '다른 사람이 본 나' 포함, DB 조회·쓰기 없음, 검색 노출), 응답 `data/sample_report.json`, 첫 화면에 'Big5 Dial(결과지) 샘플 보기' 버튼 / 설치 파일 없음 / 홈 1.6.0 `53e1ccc`·SBM MAP 1.6.0 `cf03713`·PEAR 1.1.0 `ee424d6`·YET 1.1.0 `c38c6c6` 과 함께 / 대표 실서버 확인 / 태그 막힘)
  - 기록: 2026-12-06 → `993e374` (1.1.1 — 아주 좁은 휴대폰(360px)에서 로그인 상태 상단 줄의 [내 계정]이 화면 밖으로 나가 가로로 밀리던 것 고침(`assets/style.css` 380px 이하 규칙) / 설치 파일 없음 / SBM MAP 1.6.1 `2192a61`·홈 1.6.1 `2a2df0a` 과 함께 / 대표 실서버 확인 / 태그 막힘)

## 배포
- 제외: `doc/`, `tests/`, `1time/`(설치 때만 install.php 를 앱 루트로), `data/source/`, `data/review_*.md`, `CLAUDE.md`, 점(.)으로 시작하는 파일(단 `.htaccess`는 올린다)
- 작업 끝에 FTP 배포 파일 목록을 적는다

## 승인된 변경 (PLAN 참고 항목, 2026-11-02 승인)
1. `api.php` 없음 — 자기 페이지 POST/ajax
2. 설치 스크립트 `1time/install.php`, 스키마 `includes/big5_schema.php`
3. 차트: CSS 막대 + 서버 SVG 레이더 (Chart.js 없음, 인쇄 변환 불필요)
4. 개발·검증 DB: SQLite (`BIG5_DB_CONFIG`)
5. 스키마 보강: `scoring_version`, `big5_ratings.test_type·item_version`, `big5_login_attempts`(15분 내 아이디 5회·IP 20회 실패 차단), 초대 토큰은 SHA-256 `token_hash`만 저장
6. 관리자 CSV 식별값: `hash_hmac('sha256', user_id, BIG5_EXPORT_SALT)`
7. 루트 `.htaccess`로 WordPress 충돌 방지
8. 이 CLAUDE.md
9. 문구 검사 로직 공유(`includes/content_check.php` → CLI·관리자 화면)
10. 역문항 일관성: 정·역 문항이 섞인 하위 요인마다 (+문항 평균)과 (−문항 역채점 평균) 차이 ≥ 2.0 이 해당 하위 요인의 30% 이상이면 `inconsistent` (Mini-IPIP는 요인 단위)
11. `compare.php`는 이전 vs 지금만, 나 vs 타인은 리포트 9장
12. (2026-11-11 승인, 0.13.0) 리포트 9장 확장 — PLAN 5.2의 9장 '확장' 항목. 계산은 `big5_others_section()`(순수 함수: 세 묶음 8·15점, 평가자 범위 20점 '갈림', 관계별 평균, 쏠림, 순서, 품질 표시가 붙은 평가 제외), 그림은 `big5_dumbbell_html()`·`big5_radar_svg(…, $compare)`, 문구는 `fixed.json` 의 `others`(문장 안 `{n}`·`{a}`·`{gap}` 은 `report.php` 가 채움). '남에게 보이는 정도'에 한해 원고 밖 성격 연구를 쓴다. 관계별 평균은 1명뿐이어도 보여 준다(초대 화면 안내). 9장 샘플: `php doc/dev-seed-reports.php --others`
