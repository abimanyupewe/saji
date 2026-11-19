function readCookie(name: string): string | null {
    const match = document.cookie.match(
        new RegExp('(?:^|; )' + name + '=([^;]*)'),
    );

    return match ? decodeURIComponent(match[1]) : null;
}

export function csrfHeaders(): Record<string, string> {
    const token = readCookie('XSRF-TOKEN');

    return token ? { 'X-XSRF-TOKEN': token } : {};
}
