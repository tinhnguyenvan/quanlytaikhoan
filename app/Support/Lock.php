<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** Trạng thái "đã mở khóa" của phiên hiện tại, và việc kiểm tra mã PIN. */
class Lock
{
    private const SESSION_KEY = 'unlocked_until';

    public static function secondsLeft(Request $request): int
    {
        return max(0, (int) $request->session()->get(self::SESSION_KEY, 0) - now()->getTimestamp());
    }

    public static function open(Request $request): int
    {
        $seconds = config('vault.unlock_minutes') * 60;
        $request->session()->put(self::SESSION_KEY, now()->getTimestamp() + $seconds);

        return $seconds;
    }

    public static function close(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEY);
    }

    /**
     * Sai quá số lần cho phép thì khóa, mỗi lần khóa sau dài gấp đôi lần trước.
     * Số lần thử được cộng trong database trước khi so PIN, nên gửi nhiều request
     * cùng lúc cũng không thử được nhiều hơn.
     */
    public static function checkPin(User $user, string $pin): void
    {
        $max = config('vault.pin_max_attempts');

        User::whereKey($user->id)->where('pin_locked_until', '<=', now())
            ->update(['pin_attempts' => 0, 'pin_locked_until' => null]);

        $allowed = User::whereKey($user->id)->whereNull('pin_locked_until')
            ->where('pin_attempts', '<', $max)->increment('pin_attempts');

        $user->refresh();

        if ($allowed && Hash::check($pin, (string) $user->pin_hash)) {
            $user->update(['pin_attempts' => 0, 'pin_lockouts' => 0, 'pin_locked_until' => null]);

            return;
        }

        if ($user->pin_attempts >= $max && $user->pin_locked_until === null) {
            $minutes = config('vault.pin_lock_minutes') * 2 ** min($user->pin_lockouts, 10);
            $user->update([
                'pin_locked_until' => now()->addMinutes($minutes),
                'pin_lockouts' => $user->pin_lockouts + 1,
            ]);
        }

        if ($user->pin_locked_until) {
            $minutes = (int) ceil(now()->diffInSeconds($user->pin_locked_until) / 60);

            throw ValidationException::withMessages(['pin' => "Nhập sai quá nhiều lần. Thử lại sau {$minutes} phút."]);
        }

        $left = $max - $user->pin_attempts;

        throw ValidationException::withMessages(['pin' => "Mã PIN chưa đúng. Còn {$left} lần thử."]);
    }
}
