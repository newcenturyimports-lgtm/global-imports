// Send script errors to the admin's Activity log (POST /log/client), so a
// checkout that breaks on a shopper's phone can be seen without their
// browser console. A few per page at most, and each message only once.
const sent = new Set();

export function reportProblem(message, source = '') {
    message = String(message ?? '').slice(0, 500);

    if (!message || sent.has(message) || sent.size >= 5 || !navigator.sendBeacon) {
        return;
    }

    sent.add(message);

    const body = new FormData();
    body.append('message', message);
    body.append('source', String(source).slice(0, 300));
    body.append('page', location.pathname + location.search);
    navigator.sendBeacon('/log/client', body);
}

const ours = (file) => typeof file === 'string' && file.startsWith(location.origin);

window.addEventListener('error', (e) => {
    // Errors from browser extensions or other sites' scripts arrive as a bare
    // "Script error." with nothing to act on; only report our own.
    if (!ours(e.filename)) {
        return;
    }

    reportProblem(e.message, `${e.filename.slice(location.origin.length)}:${e.lineno}:${e.colno}`);
});

window.addEventListener('unhandledrejection', (e) => {
    const stack = String(e.reason?.stack ?? '');

    if (stack && !stack.includes(location.origin)) {
        return;
    }

    reportProblem(`Unhandled error: ${e.reason?.message ?? e.reason}`);
});
