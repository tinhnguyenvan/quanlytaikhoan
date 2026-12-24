import { api } from './api.js';

const toBytes = (s) => Uint8Array.from(atob(s.replace(/-/g, '+').replace(/_/g, '/')), (c) => c.charCodeAt(0));
const toText = (buf) => btoa(String.fromCharCode(...new Uint8Array(buf))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');

export const passkeyAvailable = async () =>
    !!window.PublicKeyCredential && (await PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable().catch(() => false));

/** Đăng ký Face ID / Touch ID của máy này. */
export async function createPasskey() {
    const { publicKey } = await api('POST', '/data/passkey/create-options');
    publicKey.challenge = toBytes(publicKey.challenge);
    publicKey.user.id = toBytes(publicKey.user.id);
    publicKey.excludeCredentials = (publicKey.excludeCredentials || []).map((c) => ({ ...c, id: toBytes(c.id) }));
    const made = await navigator.credentials.create({ publicKey });
    await api('POST', '/data/passkey', { client_data: toText(made.response.clientDataJSON), attestation: toText(made.response.attestationObject) });
}

/** Hỏi Face ID / Touch ID rồi mở khóa. Trả về { unlocked_for }. */
export async function usePasskey() {
    const { publicKey } = await api('POST', '/data/passkey/unlock-options');
    publicKey.challenge = toBytes(publicKey.challenge);
    publicKey.allowCredentials = publicKey.allowCredentials.map((c) => ({ ...c, id: toBytes(c.id) }));
    const got = await navigator.credentials.get({ publicKey });
    return api('POST', '/data/passkey/unlock', {
        id: toText(got.rawId),
        client_data: toText(got.response.clientDataJSON),
        authenticator_data: toText(got.response.authenticatorData),
        signature: toText(got.response.signature),
    });
}
