// Writes lang/<l>/countries.php from the names the Unicode project gives (Node carries them). Many servers only have the English ones.
import { execSync } from 'node:child_process'; import { mkdirSync, writeFileSync } from 'node:fs';
const codes = JSON.parse(execSync(`docker exec -u nginx -w /app ${process.argv[2]} php artisan tinker --execute="echo json_encode(array_keys(config('app.countries')));"`, { encoding: 'utf8' }).match(/\[.*\]/)[0]).filter((one) => one.length === 2);
for (const l of ['en', 'ar', 'de', 'es', 'fr', 'ru', 'zh']) { const names = new Intl.DisplayNames([l === 'zh' ? 'zh-Hans' : l], { type: 'region' }), url = new URL(`BloxentRegions/lang/${l}/`, import.meta.url); mkdirSync(url, { recursive: true });
  writeFileSync(new URL('countries.php', url), `<?php\n\nreturn [\n${codes.map((c) => `    '${c}' => '${names.of(c).replaceAll("'", '’')}',`).join('\n')}\n];\n`); }
console.log(codes.length, 'countries');
