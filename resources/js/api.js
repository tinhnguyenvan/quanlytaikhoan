let csrf = document.querySelector('meta[name=csrf-token]').content;

/** Gọi server, trả JSON. Lỗi có `message` tiếng Việt để hiện thẳng cho người dùng. */
export async function api(method, path, body) {
    let res;
    try {
        res = await fetch(path, {
            method,
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, ...(body ? { 'Content-Type': 'application/json' } : {}) },
            body: body && JSON.stringify(body),
        });
    } catch {
        throw Object.assign(new Error('Không kết nối được tới server.'), { status: 0 });
    }

    if (res.status === 401 || res.status === 419) {
        location.assign('/'); // hết phiên hoặc bị thu hồi quyền
        throw Object.assign(new Error('Phiên đăng nhập đã hết.'), { status: res.status });
    }

    const data = res.status === 204 ? null : await res.json().catch(() => ({}));
    if (res.ok) return data;

    const first = data?.errors && Object.values(data.errors)[0]?.[0];
    const message = first || (res.status === 429 ? 'Thao tác nhanh quá, chờ một chút nhé.' : res.status >= 500 ? 'Server đang lỗi, thử lại sau.' : data?.message);
    throw Object.assign(new Error(message || 'Có lỗi xảy ra.'), { status: res.status });
}
