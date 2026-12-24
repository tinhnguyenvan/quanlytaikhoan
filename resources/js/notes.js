import { plain } from './text.js';

// Nhãn thường gặp trong ghi chú (đã bỏ dấu) và trường tương ứng.
const LABELS = [
    ['ip', /^(dia chi )?ip\b/],
    ['port', /^(port|cong)\b/],
    ['dbname', /^(db ?name|database|ten db|ten database|db)$/],
    ['pass', /^(pass|password|mk|mat khau|pw|pwd)\b/],
    ['user', /^(user|username|tai khoan|tk|login|ten dang nhap)\b/],
    ['host', /^(host|server|may chu)\b/],
    ['provider', /^(nha cung cap|ncc|provider)\b/],
    ['registrar', /^(nha dang ky|registrar)\b/],
    ['url', /^(url|link|trang quan tri|panel)\b/],
    ['domain', /^(domain|ten mien)\b/],
    ['dns', /^(dns|nameserver|ns)\b/],
    ['enc', /^(ma hoa|encryption|ssl|tls)\b/],
    ['engine', /^(loai db|engine)\b/],
    ['plan', /^(goi|plan)\b/],
    ['exp', /^(het han|ngay het han|exp|expire|expiry)\b/],
    ['value', /^(key|token|api|secret|license)\b/],
];

const toIso = (text) => {
    const iso = text.match(/(\d{4})-(\d{1,2})-(\d{1,2})/);
    const vi = text.match(/(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})/);
    const [y, m, d] = iso ? iso.slice(1) : vi ? [vi[3], vi[2], vi[1]] : [];
    if (!y || +m < 1 || +m > 12 || +d < 1 || +d > 31) return '';
    return `${y}-${m.padStart(2, '0')}-${d.padStart(2, '0')}`;
};

const guessType = (v, text) => {
    if (v.value) return 'key';
    if (/smtp/.test(text)) return 'smtp';
    if (v.dbname || /mysql|mariadb|postgres|mongodb|database/.test(text)) return 'db';
    if (/hosting|cpanel|directadmin/.test(text)) return 'hosting';
    if (v.ip || /\bvps\b/.test(text)) return 'vps';
    if (v.domain || /ten mien|domain/.test(text)) return 'domain';
    return 'vps';
};

/**
 * Tách một ghi chú dán từ Apple Notes thành các trường của form.
 * `skipped` là những dòng app không hiểu, để người dùng thấy mà không bị mất âm thầm.
 */
export function parseNote(raw, companies, types) {
    const v = {};
    const skipped = [];
    let name = '';
    let text = raw.replace(/\r/g, '');

    // Private key nhiều dòng phải giữ nguyên xuống dòng.
    const pem = text.match(/-----BEGIN [^-]+-----[\s\S]+?-----END [^-]+-----/);
    if (pem) {
        v.value = pem[0] + '\n';
        v.kind = /PRIVATE KEY/.test(pem[0]) ? 'SSH key' : 'Certificate';
        text = text.replace(pem[0], '');
    }

    for (const line of text.split('\n').map((l) => l.trim()).filter(Boolean)) {
        const at = line.indexOf(':');
        const label = at > 0 ? plain(line.slice(0, at)).replace(/^[-*•\s]+/, '').trim() : '';
        const value = line.slice(at + 1).trim();
        const hit = label && LABELS.find((x) => x[1].test(label));

        if (hit && !value) continue;
        if (hit && v[hit[0]] === undefined) {
            const clean = hit[0] === 'exp' ? toIso(value) : value;
            clean ? (v[hit[0]] = clean) : skipped.push(line);
        } else if (!hit && !name && (at < 1 || !value)) {
            name = line.replace(/:$/, '');
        } else {
            skipped.push(line);
        }
    }

    const all = plain(raw);
    const type = guessType(v, all);
    if (type === 'db' && !v.engine) {
        v.engine = /postgres/.test(all) ? 'PostgreSQL' : /mariadb/.test(all) ? 'MariaDB' : /mysql/.test(all) ? 'MySQL' : /mongodb/.test(all) ? 'MongoDB' : undefined;
    }
    if (['db', 'smtp'].includes(type) && !v.host && v.ip) {
        v.host = v.ip;
        delete v.ip;
    }

    // Trường không thuộc loại này thì trả về danh sách bỏ qua.
    const fields = {};
    for (const [key, value] of Object.entries(v)) {
        if (!value) continue;
        types[type].fields[key] ? (fields[key] = value) : skipped.push(`${key}: ${value}`);
    }

    // Ưu tiên tên công ty khớp dài nhất, rồi tới hai chữ đầu.
    const has = (part) => part.length > 2 && ` ${all.replace(/[^a-z0-9]+/g, ' ')} `.includes(` ${part} `);
    const byLength = [...companies].sort((a, b) => b.name.length - a.name.length);
    const co = byLength.find((c) => has(plain(c.name))) || byLength.find((c) => has(plain(c.name).split(' ').slice(0, 2).join(' ')));

    return {
        type,
        name,
        fields,
        skipped,
        tag: /\b(staging|stg)\b/.test(all) ? 'staging' : /\b(prod|production)\b/.test(all) ? 'prod' : '',
        co: co ? co.id : null,
    };
}
