import assert from 'node:assert/strict';
import test from 'node:test';
import { parseNote } from './notes.js';
import { daysTo } from './text.js';

const f = (...keys) => ({ fields: Object.fromEntries(keys.map((k) => [k, {}])) });
const TYPES = {
    vps: f('ip', 'port', 'user', 'pass', 'provider', 'exp'),
    domain: f('domain', 'registrar', 'user', 'pass', 'dns', 'exp'),
    hosting: f('url', 'user', 'pass', 'plan', 'exp'),
    db: f('engine', 'host', 'port', 'dbname', 'user', 'pass'),
    smtp: f('host', 'port', 'enc', 'user', 'pass'),
    key: f('kind', 'value'),
};
const COS = [{ id: 1, name: 'An Phát' }, { id: 2, name: 'Cửu Long Foods' }, { id: 3, name: 'An Phát Media' }];
const parse = (t) => parseNote(t, COS, TYPES);

test('VPS như trong mockup', () => {
    const r = parse('VPS web Cửu Long staging\nIP: 198.51.100.77\nPort: 2222\nUser: deploy\nMK: a:b/c#1\nHết hạn: 5/3/2027');
    assert.deepEqual([r.type, r.tag, r.co, r.name], ['vps', 'staging', 2, 'VPS web Cửu Long staging']);
    assert.deepEqual(r.fields, { ip: '198.51.100.77', port: '2222', user: 'deploy', pass: 'a:b/c#1', exp: '2027-03-05' });
    assert.deepEqual(r.skipped, []);
});

test('Database MySQL dùng IP làm host', () => {
    const r = parse('MySQL An Phát Media prod\nIP: 10.0.0.5\nDB: shop\nUser: shop\nPass: x');
    assert.deepEqual([r.type, r.co, r.tag], ['db', 3, 'prod']);
    assert.deepEqual(r.fields, { host: '10.0.0.5', dbname: 'shop', user: 'shop', pass: 'x', engine: 'MySQL' });
});

test('Private key giữ nguyên các dòng', () => {
    const pem = '-----BEGIN OPENSSH PRIVATE KEY-----\nAAA\nBBB\n-----END OPENSSH PRIVATE KEY-----';
    const r = parse(`Key deploy\n${pem}`);
    assert.equal(r.type, 'key');
    assert.equal(r.fields.value, pem + '\n');
});

test('Dòng lạ không bị mất', () => {
    const r = parse('Server cũ\nIP: 1.1.1.1\nLiên hệ: chị Hoa\nnhớ đổi pass\nUser: a\nUser: b');
    assert.deepEqual(r.skipped, ['Liên hệ: chị Hoa', 'nhớ đổi pass', 'User: b']);
    assert.equal(r.co, null);
});

test('Đếm ngày theo ngày trên lịch', () => {
    assert.equal(daysTo('2026-12-23', new Date(2026, 11, 22, 23, 59)), 1);
    assert.equal(daysTo('2026-12-22', new Date(2026, 11, 22, 0, 1)), 0);
});
