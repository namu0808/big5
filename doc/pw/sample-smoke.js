/**
 * 샘플 결과지(sample.php, 1.1.0) — 로그인 없이 가상 인물의 Big5 Dial 이 열리는가, 세 폭에서 가로 넘침이 없는가,
 * 9장(다른 사람이 본 나)까지 보이는가, 읽기 전용인가(인쇄·성장 행동 고르기 없음, POST 405), 검색 노출 정보, DB 에 쓰지 않는가.
 * 실행: node doc/pw/sample-smoke.js
 */
'use strict';
const L = require('./lib');

(async () => {
  L.resetDb();
  const srv = await L.startServer();
  const { browser, page } = await L.openBrowser();
  L.ok(await L.freshInstall(page), 'install.php 설치 완료');
  const errors = [];
  page.on('pageerror', (e) => errors.push(e.message));
  const count = () => Number(L.sql('SELECT (SELECT COUNT(*) FROM big5_sessions) + (SELECT COUNT(*) FROM big5_scores) + (SELECT COUNT(*) FROM big5_growth_choices) AS n')[0].n);
  try {
    const before = count();
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto(`${L.BASE}/`);
    const btn = page.locator('#btn-sample');
    L.ok((await btn.innerText()).trim() === 'Big5 Dial(결과지) 샘플 보기', "첫 화면 버튼 'Big5 Dial(결과지) 샘플 보기'");
    L.ok((await btn.boundingBox()).height >= 44, '첫 화면 샘플 버튼 44px 이상');
    await Promise.all([page.waitForLoadState('load'), btn.click()]);
    L.ok(new URL(page.url()).pathname === '/big5/sample.php', '버튼 → sample.php (로그인 화면으로 가지 않음)');

    for (const w of [360, 390, 768, 1280]) {
      await page.setViewportSize({ width: w, height: w < 500 ? 844 : 900 });
      const res = await page.goto(`${L.BASE}/sample.php`);
      const m = await page.evaluate(() => {
        const q = (s) => document.querySelector(s);
        return {
          over: document.documentElement.scrollWidth - window.innerWidth,
          robots: (q('meta[name=robots]') || {}).content, canon: (q('link[rel=canonical]') || {}).href, title: document.title,
          desc: (q('meta[name=description]') || {}).content, h1: document.querySelectorAll('h1').length,
          chapters: ['cover', 'guide', 'intro', 'cautions', 'glance', 'detail', 'combos', 'work', 'relations', 'growth', 'others', 'appendix'].filter((id) => !q('#' + id)),
          retest: !!q('#retest'), name: q('#cover .r-meta').textContent,
          facets: document.querySelectorAll('#detail .r-domain').length,
          saved: document.querySelectorAll('#growthSaved li').length,
          print: !!q('#btnPrint'), growthApp: !!q('#growthApp'),
          go: [...document.querySelectorAll('.sample-go')].map((a) => ({ h: a.getBoundingClientRect().height, href: a.getAttribute('href') })),
          dock: (() => { const r = q('.sample-dock').getBoundingClientRect(); return { bottom: Math.round(window.innerHeight - r.bottom), h: r.height }; })(),
          top: !!q('#report > .sample-top'),
          php: /(Warning|Notice|Fatal error|Deprecated):/.test(document.body.innerText),
        };
      });
      const tag = `${w}px`;
      L.ok(res.status() === 200 && m.h1 === 1 && !m.php && m.top, `${tag}: 200 · h1 하나 · PHP 오류 없음 · 샘플 안내 칸`);
      L.ok(m.chapters.length === 0 && !m.retest, `${tag}: 표지~부록 + 9장 있음, 10장 없음 ${m.chapters.join(',')}`);
      L.ok(m.name.includes('한결(가상 인물)') && m.name.includes('2026-12-01'), `${tag}: 표지에 가상 인물·고정한 검사일`);
      L.ok(m.facets === 5 && m.saved === 3, `${tag}: 다이얼별 다섯 · 저장한 성장 행동 셋`);
      L.ok(m.over <= 0, `${tag}: 가로 넘침 없음 (${m.over})`);
      L.ok(!m.print && !m.growthApp, `${tag}: 인쇄 단추·성장 행동 고르기 없음(읽기 전용)`);
      L.ok(m.go.length === 2 && m.go.every((g) => g.h >= 44 && g.href === '/big5/'), `${tag}: 시작 버튼 둘 44px 이상 → 첫 화면`);
      L.ok(m.dock.bottom === 0 && m.dock.h <= 80, `${tag}: 아래 붙박이 줄 (${m.dock.h}px)`);
      if (w === 1280) {
        L.ok(m.robots === 'index, follow' && m.canon.endsWith('/big5/sample.php'), '색인 허용 · 대표 주소가 자기 주소');
        L.ok(m.title.length <= 40 && m.desc.length <= 80, `제목 ${m.title.length}자 · 설명 ${m.desc.length}자`);
      }
    }
    const post = await page.request.post(`${L.BASE}/sample.php`, { form: { ajax: '1', action: 'growth_add' } });
    L.ok(post.status() === 405, '샘플에 POST → 405 (' + post.status() + ')');
    await page.emulateMedia({ media: 'print' });
    await page.waitForFunction(() => getComputedStyle(document.querySelector('.sample-dock')).display === 'none', null, { timeout: 5000 }).catch(() => {});
    L.ok(await page.evaluate(() => ['.sample-top', '.sample-end', '.sample-dock'].every((s) => getComputedStyle(document.querySelector(s)).display === 'none')), '인쇄 때 샘플 안내·시작 칸·붙박이 줄 숨김');
    await page.emulateMedia({ media: 'screen' });
    await Promise.all([page.waitForLoadState('load'), page.click('.sample-dock .sample-go')]);
    L.ok(new URL(page.url()).pathname === '/big5/', '[나도 해 보기] → 첫 화면');
    L.ok((await page.locator('link[rel=canonical]').getAttribute('href')).endsWith('/big5/'), '첫 화면 대표 주소는 그대로');
    // 로그인 없이 진짜 결과지 주소는 여전히 막힘
    await page.goto(`${L.BASE}/report.php?id=1`);
    L.ok(new URL(page.url()).pathname === '/account/login.php', '로그인 없이 report.php → 로그인 화면(샘플 모드는 sample.php 로만)');
    L.ok(count() === before, '샘플을 봐도 DB 에 쓰지 않음');
    L.ok(errors.length === 0, '자바스크립트 오류 없음 ' + errors.slice(0, 2).join(' / '));
  } catch (e) {
    L.ok(false, '예외: ' + e.message);
  } finally {
    await browser.close();
    srv.stop ? srv.stop() : srv.kill();
  }
  L.done('sample');
})();
