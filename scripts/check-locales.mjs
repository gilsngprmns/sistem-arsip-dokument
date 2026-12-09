import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { catalogs } from '../resources/js/i18n/catalogs.js';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const vueRoot = path.join(root, 'resources', 'js');
const failures = [];

const leafPaths = (value, prefix = '') => Object.entries(value).flatMap(([key, child]) => {
    const current = prefix ? `${prefix}.${key}` : key;
    return child && typeof child === 'object'
        ? leafPaths(child, current)
        : [current];
});

const resolve = (catalog, key) => key.split('.').reduce((value, part) => value?.[part], catalog);

const idKeys = new Set(leafPaths(catalogs.id));
const enKeys = new Set(leafPaths(catalogs.en));
for (const key of new Set([...idKeys, ...enKeys])) {
    if (!idKeys.has(key) || !enKeys.has(key)) failures.push(`Catalog key is missing from one locale: ${key}`);
}

function walk(directory) {
    for (const entry of fs.readdirSync(directory, { withFileTypes: true })) {
        const file = path.join(directory, entry.name);
        if (entry.isDirectory()) walk(file);
        else if (file.endsWith('.vue')) checkVue(file);
    }
}

function checkVue(file) {
    const source = fs.readFileSync(file, 'utf8');
    const keys = [...source.matchAll(/\$t\(\s*['"]([^'"]+)['"]/g)].map((match) => match[1]);
    if (source.includes("from '@/i18n/catalogs'") || source.includes('from "@/i18n/catalogs"')) {
        keys.push(...[...source.matchAll(/\bt\(\s*['"]([^'"]+)['"]/g)].map((match) => match[1]));
    }

    for (const key of keys) {
        for (const locale of ['id', 'en']) {
            if (typeof resolve(catalogs[locale], key) !== 'string') {
                failures.push(`${path.relative(root, file)}: missing ${locale} key ${key}`);
            }
        }
    }
}

walk(vueRoot);

if (failures.length) {
    console.error(failures.join('\n'));
    process.exitCode = 1;
} else {
    console.log(`Localization catalog check passed (${idKeys.size} paired keys; all static Vue catalog references resolve).`);
}
