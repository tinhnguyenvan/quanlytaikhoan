// Các hàm xử lý chữ và ngày, không phụ thuộc giao diện.

/** Bỏ dấu tiếng Việt, để gõ "cuu long" vẫn tìm ra "Cửu Long". */
export const plain = (s) => String(s).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');

export const initials = (name) => name.trim().split(/\s+/).slice(0, 2).map((w) => w[0]).join('').toUpperCase();

export const viDate = (iso) => iso.split('-').reverse().join('/');

/** Số ngày từ hôm nay (theo giờ của máy) tới ngày yyyy-mm-dd. */
export const daysTo = (iso, now = new Date()) => {
    const [y, m, d] = iso.split('-').map(Number);
    return Math.round((new Date(y, m - 1, d) - new Date(now.getFullYear(), now.getMonth(), now.getDate())) / 864e5);
};

export const dueText = (n) => (n < 0 ? `quá hạn ${-n} ngày` : n === 0 ? 'hết hạn hôm nay' : `còn ${n} ngày`);
