import { readFile } from 'node:fs/promises';

const path = new URL('../data/demo.json', import.meta.url);
const raw = await readFile(path, 'utf8');
const data = JSON.parse(raw);
const required = ['user', 'articles', 'news', 'cases', 'notifications', 'history', 'dashboard', 'graph'];
const missing = required.filter((key) => !(key in data));
const forbidden = [
  /ณภัทร\s+สัมพัทธ์พงศ์/i,
  /ณรัฐ\s+สัมพัทธ์พงศ์/i,
  /napat_sa/i,
  /narat_sa/i,
  /\$2[aby]\$\d{2}\$/i,
  /argon2/i,
  /password\s*[:=]/i,
  /patient|hn\b|เลขบัตร|บัตรประชาชน/i,
];
const hits = forbidden.filter((pattern) => pattern.test(raw)).map((pattern) => pattern.source);
if (missing.length || hits.length || !Array.isArray(data.articles) || !Array.isArray(data.cases)) {
  console.error(JSON.stringify({ missing, forbidden: hits, articleCount: data.articles?.length, caseCount: data.cases?.length }, null, 2));
  process.exit(1);
}
console.log(JSON.stringify({ valid: true, articleCount: data.articles.length, newsCount: data.news.length, caseCount: data.cases.length, forbiddenMatches: 0 }));
