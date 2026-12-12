import data from '../data/demo.json';
import './styles.css';

const app = document.querySelector('#app');
const PAGE_SIZE = 5;
const state = {
  carousel: 0,
  articleSearch: '',
  newsSearch: '',
  caseSearch: '',
  graphMode: 'all',
};

const iconPaths = {
  home: '<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1Z"/>',
  bell: '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>',
  megaphone: '<path d="m3 11 17-5v12L3 14zM3 11v3m4 1 2 5h3l-2-5M20 9a2 2 0 0 1 0 6"/>',
  folder: '<path d="M3 7a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/>',
  book: '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5Zm0 0V21.5m4-14h8m-8 4h8"/>',
  graph: '<circle cx="6" cy="6" r="2.5"/><circle cx="18" cy="5" r="2.5"/><circle cx="14" cy="18" r="2.5"/><path d="m8 6 7.5-1m-8 3 5 7.5m3-8.5-1.5 8"/>',
  chart: '<path d="M4 19V5m0 14h17M8 16v-4m4 4V8m4 8v-6m4 6V5"/>',
  history: '<path d="M3 12a9 9 0 1 0 3-6.7M3 4v5h5m4-1v5l3 2"/>',
  user: '<circle cx="12" cy="8" r="3.5"/><path d="M4 21a8 8 0 0 1 16 0"/>',
  logout: '<path d="M10 5H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h5m5-4 4-4-4-4m4 4H9"/>',
  arrow: '<path d="M5 12h14m-6-6 6 6-6 6"/>',
  search: '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>',
  filter: '<path d="M4 6h16M7 12h10m-7 6h4"/>',
  check: '<path d="m5 12 4 4L19 6"/>',
  info: '<circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8v.1"/>',
  lock: '<rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
};

function icon(name, className = 'icon') {
  return `<svg class="${className}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${iconPaths[name] || iconPaths.info}</svg>`;
}

function escapeHtml(value = '') {
  return String(value).replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[char]);
}

function formatDate(value) {
  return new Intl.DateTimeFormat('th-TH', { dateStyle: 'medium' }).format(new Date(`${value}T00:00:00`));
}

function isAuthed() {
  return sessionStorage.getItem('pharmacy-dis-demo-session') === 'active';
}

function routeInfo() {
  const raw = location.hash.replace(/^#\/?/, '') || 'login';
  const [path, query = ''] = raw.split('?');
  const parts = path.split('/').filter(Boolean);
  return { path: `/${parts.join('/')}`, id: parts[1], query: new URLSearchParams(query) };
}

function navigate(route) {
  location.hash = route.startsWith('#') ? route : `#${route}`;
}

function navLink(route, label, iconName, current) {
  const active = current === route || (route !== '/home' && current.startsWith(`${route}/`));
  return `<a class="site-nav__link${active ? ' is-active' : ''}" href="#${route}" aria-current="${active ? 'page' : 'false'}">${icon(iconName)}<span>${label}</span></a>`;
}

function demoBanner() {
  return `<div class="demo-banner" role="note">${icon('info')}<span>โหมดสาธิตแบบอ่านอย่างเดียว · ข้อมูลทั้งหมดเป็นข้อมูลจำลองและไม่ถูกบันทึกลงฐานข้อมูลจริง</span></div>`;
}

function shell(content, title = 'Pharmacy DIS') {
  const current = routeInfo().path;
  const unread = data.notifications.filter((item) => item.unread).length;
  return `
    <div class="app-shell">
      <header class="app-header">
        <div class="brand-row">
          <a class="brand" href="#/home" aria-label="Pharmacy DIS หน้าหลัก"><span class="brand-mark">DIS</span><span><strong>Pharmacy DIS</strong><small>Drug Information Service</small></span></a>
          <span class="demo-pill">DEMO</span>
        </div>
        <nav class="site-nav" aria-label="เมนูหลัก">
          ${navLink('/home', 'หน้าหลัก', 'home', current)}
          <a class="site-nav__link${current === '/notifications' ? ' is-active' : ''}" href="#/notifications" aria-current="${current === '/notifications' ? 'page' : 'false'}">${icon('bell')}<span>แจ้งเตือน</span>${unread ? `<b class="nav-badge">${unread}</b>` : ''}</a>
          ${navLink('/news', 'ข่าวประกาศ', 'megaphone', current)}
          ${navLink('/cases', 'เคส', 'folder', current)}
          ${navLink('/articles', 'บทความ', 'book', current)}
          ${navLink('/history', 'ประวัติ', 'history', current)}
          ${navLink('/graph', 'Knowledge Graph', 'graph', current)}
          ${navLink('/dashboard', 'Dashboard', 'chart', current)}
          ${navLink('/profile', 'โปรไฟล์', 'user', current)}
          <button class="site-nav__link site-nav__logout" data-action="logout" type="button">${icon('logout')}<span>ออกจากระบบ</span></button>
        </nav>
      </header>
      <main class="app-main" id="main-content">
        ${demoBanner()}
        ${content}
      </main>
      <footer class="app-footer"><span>Pharmacy DIS · Synthetic read-only demo</span><span>อัปเดตข้อมูลจำลอง ${formatDate('2026-12-10')}</span></footer>
    </div>`;
}

function pageHeader(kicker, heading, description = '') {
  return `<header class="page-header"><div><p class="eyebrow">${escapeHtml(kicker)}</p><h1>${escapeHtml(heading)}</h1>${description ? `<p class="lede">${escapeHtml(description)}</p>` : ''}</div></header>`;
}

function statusBadge(value) {
  const safe = escapeHtml(value);
  const key = value === 'เร่งด่วน' ? 'urgent' : value === 'ปิดเคส' ? 'closed' : value === 'ตอบแล้ว' ? 'answered' : value === 'กำลังดำเนินการ' ? 'progress' : 'normal';
  return `<span class="status-badge status-${key}">${safe}</span>`;
}

function tagChips(tags = []) {
  return `<div class="tag-list">${tags.map((tag) => `<span class="tag-chip">${escapeHtml(tag)}</span>`).join('')}</div>`;
}

function actionButton(label, route, variant = 'secondary', iconName = 'arrow') {
  return `<a class="button button-${variant}" href="${route}">${icon(iconName)}${escapeHtml(label)}</a>`;
}

function renderLogin() {
  return `<div class="auth-page"><div class="auth-sheet"><div class="auth-brand"><span class="brand-mark">DIS</span><span><strong>Pharmacy DIS</strong><small>Drug Information Service</small></span></div><div class="auth-copy"><p class="eyebrow">Synthetic preview</p><h1>ศูนย์เภสัชสารสนเทศ</h1><p>ลองสำรวจ workflow และหน้าจอของ Pharmacy DIS ด้วยข้อมูลจำลองที่จัดเตรียมไว้สำหรับเดโม</p></div><div class="auth-panel"><p class="eyebrow">เข้าสู่เดโม</p><h2>ยินดีต้อนรับ</h2><p class="panel-copy">ใช้ persona ตัวอย่างเพื่อดูหน้าจอในบริบทเภสัชกร DIS</p><div class="demo-account"><div class="avatar">DIS</div><div><strong>${escapeHtml(data.user.displayName)}</strong><span>${escapeHtml(data.user.organization)}</span></div><span class="account-check">${icon('check')}</span></div><button class="button button-primary button-wide" type="button" data-action="login">เข้าสู่เดโม ${icon('arrow')}</button><p class="field-note">ไม่มีการใช้รหัสผ่าน ไม่มีการส่งข้อมูล และสามารถออกจากเดโมได้ทุกเมื่อ</p></div></div></div>`;
}

function renderHome() {
  const articles = data.articles.slice(0, 6);
  const news = data.news.slice(0, 3);
  const index = state.carousel % articles.length;
  const visible = [0, 1, 2].map((offset) => articles[(index + offset) % articles.length]);
  return shell(`<div class="dashboard-page">${pageHeader('Workspace', `สวัสดี, ${data.user.displayName}`, 'บริการถาม-ตอบข้อมูลเภสัชสารสนเทศสำหรับการเรียนรู้ workflow ของทีม DIS')}<div class="shortcut-row"><div><p class="section-label">ทางลัดการทำงาน</p><div class="button-row">${actionButton('ส่งคำถามใหม่', '#/cases/301', 'primary', 'arrow')}${actionButton('ดูเคสทั้งหมด', '#/cases', 'secondary', 'folder')}${actionButton('อ่านบทความความรู้', '#/articles', 'secondary', 'book')}</div></div><div class="account-status"><span class="status-dot"></span><span>บัญชีเดโมพร้อมใช้งาน</span></div></div><section class="home-section" aria-labelledby="latest-title"><div class="section-heading"><div><p class="section-label">อ่านต่อจากคลังความรู้</p><h2 id="latest-title">บทความล่าสุด</h2></div>${actionButton('ดูบทความทั้งหมด', '#/articles', 'link', 'arrow')}</div><div class="carousel-grid">${visible.map((article) => `<article class="content-card article-card"><div class="card-meta"><span>${escapeHtml(article.category)}</span><time>${formatDate(article.publishedAt)}</time></div><h3><a href="#/articles/${article.id}">${escapeHtml(article.title)}</a></h3><p>${escapeHtml(article.summary)}</p>${tagChips(article.tags)}<a class="text-link" href="#/articles/${article.id}">อ่านบทความ ${icon('arrow')}</a></article>`).join('')}</div><div class="carousel-dots" role="tablist" aria-label="ตำแหน่งบทความ">${articles.map((_, item) => `<button type="button" class="carousel-dot${item === index ? ' is-active' : ''}" data-action="carousel" data-index="${item}" aria-label="บทความชุดที่ ${item + 1}" aria-selected="${item === index}"></button>`).join('')}</div></section><section class="home-section" aria-labelledby="news-title"><div class="section-heading"><div><p class="section-label">ประกาศล่าสุด</p><h2 id="news-title">ข่าวประกาศเดือนนี้</h2></div>${actionButton('ดูข่าวทั้งหมด', '#/news', 'link', 'arrow')}</div><div class="news-grid">${news.map((item) => `<article class="news-card news-card--${escapeHtml(item.cover)}"><div class="news-cover" aria-hidden="true">${icon('megaphone')}</div><div><div class="card-meta"><span>${escapeHtml(item.category)}</span><time>${formatDate(item.publishedAt)}</time></div><h3><a href="#/news/${item.id}">${escapeHtml(item.title)}</a></h3><p>${escapeHtml(item.summary)}</p></div></article>`).join('')}</div></section></div>`);
}

function dashboardMetric(label, value, suffix, detail, tone = 'teal') {
  return `<article class="metric-card metric-${tone}"><span class="metric-label">${escapeHtml(label)}</span><strong>${escapeHtml(value)}<small>${escapeHtml(suffix)}</small></strong><span class="metric-detail">${escapeHtml(detail)}</span></article>`;
}

function renderDashboard(route) {
  const year = route.query.get('year') || '2026';
  const month = route.query.get('month') || '12';
  const metric = data.dashboard[year]?.[month] || data.dashboard['2026']['12'];
  const categories = metric.categories;
  const max = Math.max(...categories.map((item) => item.count));
  return shell(`<div class="dashboard-page">${pageHeader('Operations overview', 'Dashboard', 'ภาพรวมคำถามสำหรับทีม DIS จากข้อมูลจำลอง')}<section class="filter-panel"><div><p class="section-label">ช่วงข้อมูล</p><strong>เลือกปีและเดือนเพื่อดูภาพรวม</strong></div><div class="filter-controls"><label>ปี<select data-filter="dashboard-year"><option ${year === '2026' ? 'selected' : ''}>2026</option><option ${year === '2025' ? 'selected' : ''}>2025</option></select></label><label>เดือน<select data-filter="dashboard-month"><option value="12" ${month === '12' ? 'selected' : ''}>ธันวาคม</option><option value="11" ${month === '11' ? 'selected' : ''}>พฤศจิกายน</option><option value="10" ${month === '10' ? 'selected' : ''}>ตุลาคม</option></select></label></div></section><div class="metrics-grid">${dashboardMetric('คำถามทั้งหมด', metric.questions, ' รายการ', 'ในช่วงเวลาที่เลือก', 'teal')}${dashboardMetric('คำถามเร่งด่วน', metric.urgent, ' รายการ', `${Math.round((metric.urgent / metric.questions) * 100)}% ของคำถามทั้งหมด`, 'rose')}${dashboardMetric('เวลาตอบเร่งด่วน', metric.avgUrgent, ' นาที', 'ค่าเฉลี่ยการตอบ', 'violet')}${dashboardMetric('เวลาตอบปกติ', metric.avgNormal, ' นาที', 'ค่าเฉลี่ยการตอบ', 'amber')}</div><div class="dashboard-panels"><section class="panel"><div class="panel-heading"><div><p class="section-label">Question mix</p><h2>ประเภทคำถาม</h2></div><span class="panel-note">${year}/${month}</span></div><div class="bar-list"><div class="bar-row"><span>ปกติ</span><div class="bar-track"><i style="width:${(metric.normal / metric.questions) * 100}%"></i></div><strong>${metric.normal}</strong></div><div class="bar-row bar-row--urgent"><span>เร่งด่วน</span><div class="bar-track"><i style="width:${(metric.urgent / metric.questions) * 100}%"></i></div><strong>${metric.urgent}</strong></div></div><p class="field-note">ประเภทใช้เพื่อช่วยจัดลำดับงาน ไม่ใช่การรับประกันเวลาตอบ</p></section><section class="panel"><div class="panel-heading"><div><p class="section-label">Top categories</p><h2>หมวดคำถามที่พบบ่อย</h2></div></div><div class="category-list">${categories.map((item, index) => `<div class="category-row"><span class="rank">${index + 1}</span><span>${escapeHtml(item.name)}</span><strong>${item.count}</strong><div class="category-meter"><i style="width:${(item.count / max) * 100}%"></i></div></div>`).join('')}</div></section></div></div>`);
}

function renderGraph(route) {
  const modes = [{value: 'all', label: 'ทั้งหมด'}, {value: 'article', label: 'บทความ'}, {value: 'case', label: 'เคส'}, {value: 'tag', label: 'Tag / Category'}];
  const mode = route.query.get('mode') || state.graphMode;
  const nodes = data.graph.nodes.filter((node) => mode === 'all' || node.type === mode || (mode === 'tag' && ['tag', 'category'].includes(node.type)));
  const nodeIds = new Set(nodes.map((node) => node.id));
  const edges = data.graph.edges.filter(([from, to]) => nodeIds.has(from) && nodeIds.has(to));
  const byId = Object.fromEntries(data.graph.nodes.map((node) => [node.id, node]));
  const typeLabel = { article: 'บทความ', case: 'เคส', tag: 'Tag', category: 'Category' };
  return shell(`<div class="graph-page">${pageHeader('Explore connections', 'Knowledge Graph', 'สำรวจความสัมพันธ์ระหว่างบทความ เคส และคำสำคัญในข้อมูลสาธิต')}<section class="graph-toolbar"><div><p class="section-label">มุมมองกราฟ</p><strong>คลิก node เพื่อเปิดข้อมูลที่เชื่อมโยง</strong></div><label>แสดง<select data-filter="graph-mode">${modes.map((item) => `<option value="${item.value}" ${mode === item.value ? 'selected' : ''}>${item.label}</option>`).join('')}</select></label><span class="graph-count">${nodes.length} nodes · ${edges.length} links</span></section><section class="graph-stage" aria-label="Interactive Knowledge Graph"><svg viewBox="0 0 820 460" role="img" aria-label="แผนภาพความสัมพันธ์ข้อมูลสาธิต"><g class="graph-edges">${edges.map(([from, to]) => `<line x1="${byId[from].x}" y1="${byId[from].y}" x2="${byId[to].x}" y2="${byId[to].y}" />`).join('')}</g>${nodes.map((node) => `<a href="${node.route}" class="graph-node graph-node--${node.type}" data-node-type="${node.type}"><circle cx="${node.x}" cy="${node.y}" r="${node.type === 'article' || node.type === 'case' ? 27 : 22}"/><text x="${node.x}" y="${node.y + 48}" text-anchor="middle">${escapeHtml(node.label)}</text><title>${typeLabel[node.type]}: ${escapeHtml(node.label)}</title></a>`).join('')}</svg><div class="graph-legend">${Object.entries(typeLabel).map(([key, label]) => `<span><i class="legend-dot legend-${key}"></i>${label}</span>`).join('')}</div></section><section class="graph-note">${icon('info')}<div><strong>ข้อมูลสาธิต</strong><p>กราฟนี้เป็นมุมมองเพื่อทำความเข้าใจคลังความรู้เท่านั้น ความสัมพันธ์และข้อความทั้งหมดมาจาก JSON ในโปรเจคเดโม</p></div></section></div>`);
}

function listToolbar(placeholder, value, filterName, filterOptions = []) {
  return `<section class="list-toolbar"><label class="search-field">${icon('search')}<span class="sr-only">ค้นหา</span><input value="${escapeHtml(value)}" data-filter="${filterName}" placeholder="${placeholder}" /></label>${filterOptions.length ? `<label class="select-field"><span class="sr-only">ตัวกรอง</span><select data-filter="${filterName}-status"><option value="">ทุกสถานะ</option>${filterOptions.map((option) => `<option>${escapeHtml(option)}</option>`).join('')}</select>${icon('filter')}</label>` : ''}</section>`;
}

function pagination(total, page, baseRoute) {
  const pages = Math.max(1, Math.ceil(total / PAGE_SIZE));
  return `<nav class="pagination" aria-label="เปลี่ยนหน้า"><a class="page-link${page === 1 ? ' is-disabled' : ''}" href="${baseRoute}?page=${Math.max(1, page - 1)}" aria-label="หน้าก่อนหน้า">‹</a>${Array.from({length: pages}, (_, index) => index + 1).map((item) => `<a class="page-link${item === page ? ' is-active' : ''}" href="${baseRoute}?page=${item}" aria-current="${item === page ? 'page' : 'false'}">${item}</a>`).join('')}<a class="page-link${page === pages ? ' is-disabled' : ''}" href="${baseRoute}?page=${Math.min(pages, page + 1)}" aria-label="หน้าถัดไป">›</a></nav>`;
}

function renderArticles(route) {
  const search = route.query.get('q') ?? state.articleSearch;
  const category = route.query.get('category') || '';
  const tag = route.query.get('tag') || '';
  const filtered = data.articles.filter((item) => (!search || `${item.title} ${item.summary} ${item.tags.join(' ')}`.toLowerCase().includes(search.toLowerCase())) && (!category || item.category === category) && (!tag || item.tags.includes(tag) || item.category === tag));
  const page = Number(route.query.get('page') || 1);
  const rows = filtered.slice((page - 1) * PAGE_SIZE, page * PAGE_SIZE);
  return shell(`<div class="list-page">${pageHeader('Knowledge library', 'บทความความรู้', 'บทความที่ผ่านการตรวจสอบและเผยแพร่ในข้อมูลสาธิต')}${listToolbar('ค้นหาบทความหรือ tag', search, 'article-search', [...new Set(data.articles.map((item) => item.category))])}<div class="list-summary"><span>แสดง ${filtered.length} จาก ${data.articles.length} บทความ</span>${category ? `<button class="clear-filter" data-action="clear-article-filter">ล้างหมวด ${escapeHtml(category)} ×</button>` : ''}${tag ? `<button class="clear-filter" data-action="clear-article-filter">ล้าง tag ${escapeHtml(tag)} ×</button>` : ''}</div><div class="resource-list">${rows.map((item) => `<article class="resource-row"><div class="resource-row__main"><div class="card-meta"><span>${escapeHtml(item.category)}</span><time>${formatDate(item.publishedAt)}</time></div><h2><a href="#/articles/${item.id}">${escapeHtml(item.title)}</a></h2><p>${escapeHtml(item.summary)}</p>${tagChips(item.tags)}</div><div class="resource-row__aside"><span class="published-badge">เผยแพร่แล้ว</span><small>${item.revisionCount} revisions</small>${actionButton('อ่าน', `#/articles/${item.id}`, 'link', 'arrow')}</div></article>`).join('') || `<div class="empty-state">${icon('book')}<h2>ไม่พบบทความ</h2><p>ลองเปลี่ยนคำค้นหาหรือล้างตัวกรอง</p></div>`}</div>${pagination(filtered.length, page, '#/articles')}</div>`);
}

function renderArticleDetail(id) {
  const item = data.articles.find((article) => String(article.id) === String(id));
  if (!item) return renderNotFound();
  return shell(`<div class="detail-page">${actionButton('กลับไปบทความ', '#/articles', 'link', 'arrow')}<article class="detail-article"><div class="card-meta"><span>${escapeHtml(item.category)}</span><time>เผยแพร่ ${formatDate(item.publishedAt)}</time></div><h1>${escapeHtml(item.title)}</h1><p class="detail-lede">${escapeHtml(item.summary)}</p><div class="detail-meta"><span>เขียนโดย ${escapeHtml(item.author)}</span><span>${item.revisionCount} revisions</span></div>${tagChips(item.tags)}<hr><div class="prose"><p>${escapeHtml(item.body)}</p><h2>สรุปสำหรับทีม</h2><p>บทความนี้ใช้เป็นข้อมูลประกอบการเรียนรู้ในเดโม และแสดงโครงสร้างเดียวกับบทความที่เผยแพร่ในระบบจริง</p></div></article><aside class="detail-aside"><p class="section-label">สถานะข้อมูล</p><strong>เผยแพร่แล้ว</strong><span>มองเห็นได้ในคลังความรู้สาธิต</span><a href="#/graph?mode=article">ดูใน Knowledge Graph ${icon('arrow')}</a></aside></div>`);
}

function renderNews(route) {
  const search = route.query.get('q') ?? state.newsSearch;
  const filtered = data.news.filter((item) => !search || `${item.title} ${item.summary} ${item.category}`.toLowerCase().includes(search.toLowerCase()));
  return shell(`<div class="list-page">${pageHeader('Announcements', 'ข่าวประกาศ', 'ข่าวสารตัวอย่างจากทีมเภสัชสารสนเทศ')}${listToolbar('ค้นหาข่าวประกาศ', search, 'news-search') }<div class="news-list">${filtered.map((item) => `<article class="news-list-row news-card--${escapeHtml(item.cover)}"><div class="news-cover" aria-hidden="true">${icon('megaphone')}</div><div><div class="card-meta"><span>${escapeHtml(item.category)}</span><time>${formatDate(item.publishedAt)}</time></div><h2><a href="#/news/${item.id}">${escapeHtml(item.title)}</a></h2><p>${escapeHtml(item.summary)}</p><a class="text-link" href="#/news/${item.id}">อ่านประกาศ ${icon('arrow')}</a></div></article>`).join('') || `<div class="empty-state">${icon('megaphone')}<h2>ไม่พบข่าวประกาศ</h2><p>ลองเปลี่ยนคำค้นหา</p></div>`}</div></div>`);
}

function renderNewsDetail(id) {
  const item = data.news.find((news) => String(news.id) === String(id));
  if (!item) return renderNotFound();
  return shell(`<div class="detail-page">${actionButton('กลับไปข่าวประกาศ', '#/news', 'link', 'arrow')}<article class="detail-article"><div class="news-cover news-cover--large news-card--${escapeHtml(item.cover)}">${icon('megaphone')}</div><div class="card-meta"><span>${escapeHtml(item.category)}</span><time>เผยแพร่ ${formatDate(item.publishedAt)}</time></div><h1>${escapeHtml(item.title)}</h1><p class="detail-lede">${escapeHtml(item.summary)}</p><hr><div class="prose"><p>${escapeHtml(item.body)}</p><p>เนื้อหานี้เป็นประกาศตัวอย่างและไม่มีผลต่อการให้บริการจริง</p></div></article><aside class="detail-aside"><p class="section-label">Demo notice</p><strong>ประกาศสาธิต</strong><span>ข้อมูลอ่านอย่างเดียวจาก JSON snapshot</span></aside></div>`);
}

function renderCases(route) {
  const search = route.query.get('q') ?? state.caseSearch;
  const status = route.query.get('status') || '';
  const filtered = data.cases.filter((item) => (!search || `${item.subject} ${item.question} ${item.tags.join(' ')}`.toLowerCase().includes(search.toLowerCase())) && (!status || item.status === status));
  const page = Number(route.query.get('page') || 1);
  const rows = filtered.slice((page - 1) * PAGE_SIZE, page * PAGE_SIZE);
  return shell(`<div class="list-page">${pageHeader('Consultation workspace', 'เคสปรึกษา', 'รายการคำถามตัวอย่างสำหรับติดตามสถานะและคำตอบ')} ${listToolbar('ค้นหาเคสหรือ tag', search, 'case-search', ['รอรับงาน', 'กำลังดำเนินการ', 'ตอบแล้ว', 'ปิดเคส'])}<div class="list-summary"><span>แสดง ${filtered.length} จาก ${data.cases.length} เคส</span>${status ? `<span class="active-filter">${escapeHtml(status)}</span>` : ''}</div><div class="case-list">${rows.map((item) => `<article class="case-row"><div class="case-row__main"><div class="case-row__top"><span class="case-id">CASE-${item.id}</span>${statusBadge(item.urgency)}${statusBadge(item.status)}</div><h2><a href="#/cases/${item.id}">${escapeHtml(item.subject)}</a></h2><p>${escapeHtml(item.question)}</p>${tagChips(item.tags)}</div><div class="case-row__aside"><span>อัปเดต ${formatDate(item.updatedAt)}</span><strong>${escapeHtml(item.assignee)}</strong>${actionButton('เปิดเคส', `#/cases/${item.id}`, 'link', 'arrow')}</div></article>`).join('') || `<div class="empty-state">${icon('folder')}<h2>ไม่พบเคส</h2><p>ลองเปลี่ยนคำค้นหาหรือตัวกรอง</p></div>`}</div>${pagination(filtered.length, page, '#/cases')}</div>`);
}

function renderCaseDetail(id) {
  const item = data.cases.find((entry) => String(entry.id) === String(id));
  if (!item) return renderNotFound();
  return shell(`<div class="detail-page case-detail-page">${actionButton('กลับไปเคส', '#/cases', 'link', 'arrow')}<article class="case-detail"><div class="case-row__top"><span class="case-id">CASE-${item.id}</span>${statusBadge(item.urgency)}${statusBadge(item.status)}</div><h1>${escapeHtml(item.subject)}</h1><p class="detail-lede">${escapeHtml(item.question)}</p>${tagChips(item.tags)}<section class="conversation"><div class="section-heading"><div><p class="section-label">Conversation</p><h2>บทสนทนา</h2></div><span class="field-note">ข้อมูลสาธิต</span></div>${item.messages.map((message) => `<div class="message"><div class="avatar avatar-small">${message.from.includes('เภสัชกร') ? 'DIS' : 'Q'}</div><div><strong>${escapeHtml(message.from)}</strong><time>${formatDate(message.at)}</time><p>${escapeHtml(message.body)}</p></div></div>`).join('')}</section><section class="answer-panel"><div class="section-heading"><div><p class="section-label">Approved answer</p><h2>คำตอบหลัก</h2></div><span class="published-badge">${item.status === 'ปิดเคส' ? 'ปิดเคสแล้ว' : 'ตัวอย่างคำตอบ'}</span></div><p>${escapeHtml(item.answer)}</p></section><button class="button button-secondary" type="button" disabled title="เดโมนี้ไม่บันทึกข้อมูล">${icon('lock')}การตอบกลับปิดไว้ในโหมดเดโม</button></article><aside class="detail-aside"><p class="section-label">ข้อมูลเคส</p><dl class="detail-dl"><dt>หมวด</dt><dd>${escapeHtml(item.category)}</dd><dt>ผู้ถาม</dt><dd>${escapeHtml(item.requester)}</dd><dt>ผู้รับผิดชอบ</dt><dd>${escapeHtml(item.assignee)}</dd><dt>สร้างเมื่อ</dt><dd>${formatDate(item.createdAt)}</dd></dl></aside></div>`);
}

function renderNotifications() {
  return shell(`<div class="list-page">${pageHeader('Inbox', 'แจ้งเตือน', 'ติดตามเหตุการณ์ตัวอย่างที่เกี่ยวข้องกับงาน DIS')}<div class="notification-list">${data.notifications.map((item) => `<a class="notification-row${item.unread ? ' is-unread' : ''}" href="${item.route}"><span class="notification-icon">${icon(item.title.includes('ข่าว') ? 'megaphone' : item.title.includes('บทความ') ? 'book' : 'bell')}</span><span><strong>${escapeHtml(item.title)}</strong><p>${escapeHtml(item.detail)}</p><time>${formatDate(item.at)}</time></span>${item.unread ? '<i class="unread-dot" aria-label="ยังไม่ได้อ่าน"></i>' : ''}</a>`).join('')}</div></div>`);
}

function renderHistory(route) {
  const page = Number(route.query.get('page') || 1);
  const groups = [{key: 'articles', title: 'ประวัติบทความ', iconName: 'book'}, {key: 'cases', title: 'ประวัติเคส', iconName: 'folder'}, {key: 'accounts', title: 'ประวัติบัญชี', iconName: 'user'}];
  return shell(`<div class="list-page history-page">${pageHeader('Audit trail', 'ประวัติการทำงาน', 'ตัวอย่างประวัติการเปลี่ยนแปลงที่อ่านได้จากข้อมูลจำลอง')}${groups.map((group) => { const rows = data.history[group.key]; const slice = rows.slice((page - 1) * PAGE_SIZE, page * PAGE_SIZE); return `<section class="history-section"><div class="section-heading"><div><p class="section-label">Audit log</p><h2>${icon(group.iconName)}${group.title}</h2></div><span class="field-note">${rows.length} รายการ</span></div><div class="table-wrap"><table><thead><tr><th>รายการ</th><th>วันที่</th><th>สถานะ</th></tr></thead><tbody>${slice.map((entry, index) => `<tr><td>${escapeHtml(entry)}</td><td>${formatDate(`2026-12-${String(Math.max(1, 10 - index)).padStart(2, '0')}`)}</td><td><span class="published-badge">บันทึกแล้ว</span></td></tr>`).join('')}</tbody></table></div>${pagination(rows.length, page, '#/history')}</section>`; }).join('')}</div>`);
}

function renderProfile() {
  return shell(`<div class="profile-page">${pageHeader('Account', 'โปรไฟล์', 'ข้อมูล persona ที่ใช้สำหรับการสาธิต')}<section class="profile-layout"><article class="profile-card"><div class="profile-hero"><div class="avatar avatar-large">DIS</div><div><h2>${escapeHtml(data.user.displayName)}</h2><p>${escapeHtml(data.user.organization)}</p><span class="published-badge">${escapeHtml(data.user.position)}</span></div></div><dl class="detail-dl"><dt>บทบาท</dt><dd>${data.user.roles.map((role) => `<span class="tag-chip">${escapeHtml(role)}</span>`).join('')}</dd><dt>สถานะ</dt><dd><span class="status-badge status-answered">บัญชีใช้งานได้</span></dd></dl></article><aside class="profile-notice">${icon('lock')}<div><h2>เดโมแบบอ่านอย่างเดียว</h2><p>โปรไฟล์นี้เป็น persona จำลอง การเปลี่ยนแปลงบัญชีและรหัสผ่านจะไม่ถูกบันทึก</p><button class="button button-secondary" disabled>แก้ไขโปรไฟล์</button></div></aside></section></div>`);
}

function renderNotFound() {
  return shell(`<div class="empty-state not-found">${icon('info')}<h1>ไม่พบหน้าที่ต้องการ</h1><p>ลิงก์นี้ไม่มีอยู่ในข้อมูลสาธิต</p>${actionButton('กลับหน้าหลัก', '#/home', 'primary', 'home')}</div>`);
}

function render() {
  const route = routeInfo();
  if (!isAuthed() && route.path !== '/login') {
    navigate('/login');
    return;
  }
  if (route.path === '/login') {
    app.innerHTML = renderLogin();
    document.title = 'Pharmacy DIS · Demo';
    return;
  }
  let html;
  if (route.path === '/home' || route.path === '/') html = renderHome();
  else if (route.path === '/dashboard') html = renderDashboard(route);
  else if (route.path === '/graph') html = renderGraph(route);
  else if (route.path === '/notifications') html = renderNotifications();
  else if (route.path === '/articles') html = route.id ? renderArticleDetail(route.id) : renderArticles(route);
  else if (route.path === '/news') html = route.id ? renderNewsDetail(route.id) : renderNews(route);
  else if (route.path === '/cases') html = route.id ? renderCaseDetail(route.id) : renderCases(route);
  else if (route.path === '/history') html = renderHistory(route);
  else if (route.path === '/profile') html = renderProfile();
  else html = renderNotFound();
  app.innerHTML = html;
  document.title = `${route.path.slice(1) || 'home'} · Pharmacy DIS Demo`;
}

document.addEventListener('click', (event) => {
  const action = event.target.closest('[data-action]')?.dataset.action;
  if (!action) return;
  if (action === 'login') {
    sessionStorage.setItem('pharmacy-dis-demo-session', 'active');
    navigate('/home');
  }
  if (action === 'logout') {
    sessionStorage.removeItem('pharmacy-dis-demo-session');
    navigate('/login');
  }
  if (action === 'carousel') {
    state.carousel = Number(event.target.closest('[data-index]').dataset.index);
    render();
  }
  if (action === 'clear-article-filter') {
    state.articleSearch = '';
    navigate('/articles');
  }
});

document.addEventListener('change', (event) => {
  const filter = event.target.dataset.filter;
  if (!filter) return;
  if (filter === 'dashboard-year' || filter === 'dashboard-month') {
    const route = routeInfo();
    const year = filter === 'dashboard-year' ? event.target.value : route.query.get('year') || '2026';
    const month = filter === 'dashboard-month' ? event.target.value : route.query.get('month') || '12';
    navigate(`/dashboard?year=${year}&month=${month}`);
  }
  if (filter === 'graph-mode') navigate(`/graph?mode=${event.target.value}`);
  if (filter === 'article-search-status') navigate(`/articles?category=${encodeURIComponent(event.target.value)}`);
  if (filter === 'case-search-status') navigate(`/cases?status=${encodeURIComponent(event.target.value)}`);
});

document.addEventListener('keydown', (event) => {
  if (event.key !== 'Enter' || !event.target.matches('[data-filter$="-search"]')) return;
  const route = routeInfo();
  const value = event.target.value.trim();
  if (event.target.dataset.filter === 'article-search') state.articleSearch = value;
  if (event.target.dataset.filter === 'news-search') state.newsSearch = value;
  if (event.target.dataset.filter === 'case-search') state.caseSearch = value;
  navigate(`${route.path}?q=${encodeURIComponent(value)}`);
});

window.addEventListener('hashchange', render);
if (!location.hash) navigate(isAuthed() ? '/home' : '/login');
else render();
