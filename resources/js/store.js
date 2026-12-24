import { computed, reactive, watch } from 'vue';
import { api } from './api.js';
import { createPasskey, passkeyAvailable, usePasskey } from './passkey.js';
import { daysTo, plain } from './text.js';

export const boot = JSON.parse(document.getElementById('boot').textContent);
export const TYPES = boot.types;
export const TAGS = boot.tags;
export const SOON_DAYS = 30;

const wideQuery = window.matchMedia('(min-width: 900px)');
const NAV_HOME = { tab: 'co', co: null, item: null };

const savedTheme = () => {
    try {
        return localStorage.getItem('theme');
    } catch {
        return null;
    }
};

export const s = reactive({
    ready: false,
    loadError: '',
    wide: wideQuery.matches,
    dark: savedTheme() ? savedTheme() === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches,
    me: null,
    companies: [],
    items: [],
    nav: { ...NAV_HOME },
    tag: 'all',
    type: 'all',
    q: '',
    sel: null, // danh sách id khi đang chọn nhiều
    reveal: {}, // mật khẩu đang hiện, theo tên trường
    unlockedUntil: 0,
    now: Date.now(),
    sheet: null, // { name, ...dữ liệu riêng }
    pin: null, // { mode, action } khi đang hỏi PIN
    canFaceId: false,
    toast: null, // { text, action }
});

/* ---------- Dữ liệu ---------- */

let loadedAt = 0;

export async function load() {
    try {
        const data = await api('GET', '/data');
        Object.assign(s, { me: data.me, companies: data.companies, items: data.items, ready: true, loadError: '' });
        s.companies.sort((a, b) => a.name.localeCompare(b.name, 'vi'));
        s.unlockedUntil = Date.now() + data.me.unlocked_for * 1000;
        loadedAt = Date.now();
        // Mục đang mở có thể vừa bị xóa hoặc thu hồi.
        if (s.nav.item && !s.items.some((i) => i.id === s.nav.item)) s.nav = { ...s.nav, item: null };
        if (s.nav.co && !s.companies.some((c) => c.id === s.nav.co)) s.nav = { ...NAV_HOME };
    } catch (e) {
        s.ready ? toast(e.message) : (s.loadError = e.message);
    }
}

export const companyOf = (id) => s.companies.find((c) => c.id === id) || { name: '' };
export const companyColor = (id) => `oklch(0.5 0.1 ${(id * 67 + 183) % 360})`;
export const owner = computed(() => !!s.me?.owner);
export const current = computed(() => s.items.find((i) => i.id === s.nav.item) || null);
export const daysLeft = (item) => (item.v.exp ? daysTo(item.v.exp, new Date(s.now)) : null);
export const isSoon = (item) => daysLeft(item) !== null && daysLeft(item) <= SOON_DAYS;
export const soonCount = computed(() => s.items.filter(isSoon).length);
export const itemsIn = (id) => s.items.filter((i) => i.co === id);

const haystack = (i) => plain([i.name, companyOf(i.co).name, TYPES[i.type].label, i.tag || '', ...Object.values(i.v)].join(' '));

export const list = computed(() => {
    const words = plain(s.q).split(/\s+/).filter(Boolean);
    return s.items.filter(
        (i) =>
            (!s.nav.co || i.co === s.nav.co) &&
            (s.tag === 'all' || i.tag === s.tag) &&
            (s.type === 'all' || i.type === s.type) &&
            words.every((w) => haystack(i).includes(w)),
    );
});

export const groups = computed(() => {
    if (s.nav.tab !== 'exp') {
        return Object.keys(TYPES)
            .map((t) => ({ title: TYPES[t].label, items: list.value.filter((i) => i.type === t) }))
            .filter((g) => g.items.length);
    }
    const dated = list.value.filter((i) => i.v.exp).sort((a, b) => daysLeft(a) - daysLeft(b));
    const cut = (from, to) => dated.filter((i) => daysLeft(i) > from && daysLeft(i) <= to);
    return [
        { title: 'Đã quá hạn', items: cut(-Infinity, -1) },
        { title: 'Trong 7 ngày', items: cut(-1, 7) },
        { title: 'Trong 30 ngày', items: cut(7, 30) },
        { title: 'Trong 90 ngày', items: cut(30, 90) },
        { title: 'Sau 90 ngày', items: cut(90, Infinity) },
    ].filter((g) => g.items.length);
});

/** Từng người đang được share, kèm các tài khoản họ xem được. */
export const people = computed(() => {
    const map = new Map();
    s.items.forEach((i) => i.shared.forEach((e) => map.set(e, [...(map.get(e) || []), i])));
    return [...map].map(([email, items]) => ({ email, items })).sort((a, b) => a.email.localeCompare(b.email));
});

export const title = computed(() => {
    if (s.nav.tab === 'exp') return 'Hết hạn';
    if (s.nav.tab === 'share') return 'Đang chia sẻ';
    if (s.nav.co) return companyOf(s.nav.co).name;
    if (s.nav.tab === 'find') return s.wide ? (s.q ? 'Kết quả tìm kiếm' : 'Tất cả tài khoản') : 'Tìm kiếm';
    return owner.value ? 'Công ty' : 'Được chia sẻ';
});

/* ---------- Điều hướng: nút Back của điện thoại đi đúng từng bước ---------- */

export function go(patch) {
    const keepList = 'item' in patch && Object.keys(patch).length === 1;
    const next = keepList ? { ...s.nav, ...patch } : { ...NAV_HOME, ...patch };
    if (JSON.stringify(next) === JSON.stringify({ ...s.nav })) return;
    if (!keepList) Object.assign(s, { sel: null, tag: 'all', type: 'all', q: '' });
    s.reveal = {};
    s.nav = next;
    s.wide ? history.replaceState({ nav: next, depth: 0 }, '') : history.pushState({ nav: next, depth: (history.state?.depth || 0) + 1 }, '');
}

export function back() {
    if (history.state?.depth > 0) history.back();
    else go(s.nav.item ? { item: null } : {});
}

window.addEventListener('popstate', (e) => {
    Object.assign(s, { nav: { ...(e.state?.nav || NAV_HOME) }, sheet: null, pin: null, sel: null, reveal: {} });
});

/* ---------- Thông báo và copy ---------- */

let toastTimer;
export function toast(text, action = null) {
    clearTimeout(toastTimer);
    s.toast = { text, action };
    toastTimer = setTimeout(() => (s.toast = null), action ? 8000 : 1900);
}

const fallbackCopy = (text) => {
    const area = document.createElement('textarea');
    area.value = text;
    area.style.cssText = 'position:fixed;opacity:0';
    document.body.append(area);
    area.select();
    const ok = document.execCommand('copy');
    area.remove();
    return ok;
};

export async function copy(text, label) {
    try {
        await navigator.clipboard.writeText(text);
    } catch {
        if (!fallbackCopy(text)) return toast(`Chạm để copy ${label}`, () => copy(text, label));
    }
    toast(`Đã copy ${label}`);
}

/**
 * Copy một giá trị còn phải chờ server. Safari chỉ cho copy ngay trong cú chạm,
 * nên phải đưa cho clipboard một Promise thay vì chờ xong rồi mới copy.
 */
export async function copyLater(promise, label) {
    const writing =
        window.ClipboardItem && navigator.clipboard?.write
            ? Promise.resolve()
                  .then(() => navigator.clipboard.write([new ClipboardItem({ 'text/plain': promise.then((t) => new Blob([t], { type: 'text/plain' })) })]))
                  .then(() => true, () => false)
            : Promise.resolve(false);
    let text;
    try {
        text = await promise;
    } catch (e) {
        return report(e);
    }
    (await writing) ? toast(`Đã copy ${label}`) : copy(text, label);
}

/** Hiện lỗi, trừ lỗi PIN vì màn hình PIN đã tự hiện. */
export function report(e) {
    if (e.shown) return;
    if (e.status === 423) s.unlockedUntil = 0;
    toast(e.message);
}

/* ---------- Khóa bằng PIN và Face ID ---------- */

export const unlocked = computed(() => s.unlockedUntil > s.now);

/**
 * Chạy `action` khi đã mở khóa, nếu chưa thì hỏi PIN trước.
 * `action` nhận một Promise "đã mở khóa xong" để copyLater kịp chạy ngay trong cú chạm.
 */
export function guard(action) {
    if (s.unlockedUntil > Date.now()) return action(Promise.resolve());
    s.pin = { mode: s.me.has_pin ? 'enter' : 'create', action };
}

const opened = (r) => {
    s.unlockedUntil = Date.now() + r.unlocked_for * 1000;
    s.now = Date.now();
    s.pin = null;
};

/** Mở khóa bằng `attempt`, đồng thời chạy việc đang chờ. Trả lỗi về cho màn hình PIN. */
export async function unlockWith(attempt) {
    const action = s.pin?.action;
    const done = attempt().then(opened);
    const marked = done.catch((e) => {
        e.shown = true;
        throw e;
    });
    marked.catch(() => {});
    action?.(marked);
    await done;
}

export const unlockPin = (pin) => unlockWith(() => api('POST', '/data/unlock', { pin }));
export const unlockFace = () => unlockWith(usePasskey);
export const savePin = (pin, currentPin) =>
    unlockWith(async () => {
        const r = await api('POST', '/data/pin', { pin, current: currentPin });
        s.me.has_pin = true;
        return r;
    });

export async function lockNow() {
    try {
        await api('POST', '/data/lock');
        Object.assign(s, { unlockedUntil: 0, reveal: {}, sheet: null });
        toast('Đã khóa, lần xem sau sẽ hỏi mã PIN');
    } catch (e) {
        report(e);
    }
}

export const toggleFaceId = () =>
    guard(async (ready) => {
        try {
            await ready;
            if (s.me.has_passkey) await api('DELETE', '/data/passkey');
            else await createPasskey();
            s.me.has_passkey = !s.me.has_passkey;
            toast(s.me.has_passkey ? 'Đã bật Face ID' : 'Đã tắt Face ID');
        } catch (e) {
            if (e.name === 'NotAllowedError') toast('Đã hủy');
            else if (e.name === 'InvalidStateError') toast('Máy này đã bật rồi');
            else report(e);
        }
    });

/* ---------- Mật khẩu và key ---------- */

export const secretsOf = (id) => api('GET', `/data/items/${id}/secrets`);

export function copyField(item, key, label) {
    if (!TYPES[item.type].fields[key].secret) return copy(item.v[key], label);
    guard((ready) => copyLater(ready.then(() => secretsOf(item.id)).then((v) => v[key]), label));
}

export const toggleReveal = (item, key) => {
    if (key in s.reveal) return delete s.reveal[key];
    guard(async (ready) => {
        try {
            await ready;
            const values = await secretsOf(item.id);
            if (s.nav.item === item.id) s.reveal[key] = values[key];
        } catch (e) {
            report(e);
        }
    });
};

/** Lệnh SSH của VPS, chuỗi kết nối của database. */
export function quickCopy(item) {
    const v = item.v;
    if (item.type === 'vps' && v.ip && v.user) {
        return { label: 'lệnh SSH', run: () => copy(`ssh ${v.port && v.port !== '22' ? `-p ${v.port} ` : ''}${v.user}@${v.ip}`, 'lệnh SSH') };
    }
    if (item.type === 'db' && v.host) {
        const engine = plain(v.engine || 'mysql');
        const scheme = /postgres/.test(engine) ? 'postgresql' : /maria|mysql/.test(engine) ? 'mysql' : engine.replace(/[^a-z]/g, '') || 'mysql';
        const enc = encodeURIComponent;
        const build = (pass) => {
            const auth = v.user ? enc(v.user) + (pass ? `:${enc(pass)}` : '') + '@' : '';
            return `${scheme}://${auth}${v.host}${v.port ? `:${v.port}` : ''}/${enc(v.dbname || '')}`;
        };
        return {
            label: 'chuỗi kết nối',
            run: () =>
                item.has_secret
                    ? guard((ready) => copyLater(ready.then(() => secretsOf(item.id)).then((x) => build(x.pass)), 'chuỗi kết nối'))
                    : copy(build(''), 'chuỗi kết nối'),
        };
    }
    return null;
}

/* ---------- Thêm, sửa, xóa, chia sẻ ---------- */

export const closeSheet = () => (s.sheet = null);

export function openForm(preset = {}) {
    if (!s.companies.length) {
        s.sheet = { name: 'company' };
        return toast('Thêm công ty đầu tiên trước nhé');
    }
    s.sheet = { name: 'form', form: { co: s.nav.co || null, type: 'vps', tag: 'prod', name: '', v: {}, skipped: [], ...preset } };
}

export const editItem = (item) =>
    guard(async (ready) => {
        try {
            await ready;
            const secrets = await secretsOf(item.id);
            openForm({ id: item.id, co: item.co, type: item.type, tag: item.tag || '', name: item.name, v: { ...item.v, ...secrets } });
        } catch (e) {
            report(e);
        }
    });

export async function saveItem(form) {
    const body = { company_id: form.co, type: form.type, tag: form.tag || null, name: form.name.trim() || `${TYPES[form.type].label} mới`, fields: form.v };
    if (form.id) {
        await api('PUT', `/data/items/${form.id}`, body);
        s.reveal = {};
        await load();
        closeSheet();
        return toast('Đã lưu');
    }
    const { id } = await api('POST', '/data/items', body);
    await load();
    closeSheet();
    go({ tab: 'co', co: form.co });
    go({ item: id });
    toast(`Đã thêm vào ${companyOf(form.co).name}`);
}

export async function deleteItem(id) {
    await api('DELETE', `/data/items/${id}`);
    closeSheet();
    if (s.nav.item === id) back();
    await load();
    toast('Đã xóa tài khoản');
}

export async function saveCompany(name, id) {
    const r = id ? await api('PUT', `/data/companies/${id}`, { name }) : await api('POST', '/data/companies', { name });
    await load();
    closeSheet();
    if (!id) go({ tab: 'co', co: r.id });
    toast(id ? 'Đã lưu' : 'Đã thêm công ty');
}

export async function deleteCompany(id) {
    await api('DELETE', `/data/companies/${id}`);
    closeSheet();
    go({});
    await load();
    toast('Đã xóa công ty');
}

export const openShare = (ids) => (s.sheet = { name: 'share', ids, note: '' });

export async function grant(ids, email) {
    await api('POST', '/data/shares', { items: ids, email });
    await load();
    toast('Đã cấp quyền');
}

/** Trả về lời nhắc đổi mật khẩu, vì người đó có thể đã copy ra ngoài. */
export async function revoke(ids, email) {
    try {
        await api('DELETE', '/data/shares', { items: ids, email });
        await load();
        toast('Đã thu hồi quyền');
        return `Nên đổi các mật khẩu ${email} đã xem, vì có thể đã được copy ra ngoài.`;
    } catch (e) {
        report(e);
        return '';
    }
}

export async function logout() {
    await api('POST', '/logout').catch(() => {});
    location.assign('/');
}

/* ---------- Khởi động ---------- */

wideQuery.addEventListener('change', (e) => (s.wide = e.matches));

watch(
    () => s.dark,
    (dark) => {
        document.documentElement.dataset.theme = dark ? 'dark' : 'light';
        document.querySelector('meta[name=theme-color]').content = dark ? '#000000' : '#f2f2f7';
    },
    { immediate: true },
);

export function setDark(dark) {
    s.dark = dark;
    try {
        localStorage.setItem('theme', dark ? 'dark' : 'light');
    } catch {
        /* chế độ riêng tư không cho lưu */
    }
}

// Hết giờ mở khóa thì mật khẩu đang hiện tự ẩn đi.
watch(unlocked, (open) => {
    if (!open) s.reveal = {};
});

export function start() {
    history.replaceState({ nav: { ...NAV_HOME }, depth: 0 }, '');
    if (s.wide) s.nav = { tab: 'find', co: null, item: null };
    setInterval(() => (s.now = Date.now()), 1000);
    passkeyAvailable().then((yes) => (s.canFaceId = yes));
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden && Date.now() - loadedAt > 60000 && !s.sheet && !s.pin) load();
    });
    return load();
}
