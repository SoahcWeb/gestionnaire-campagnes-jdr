export function aiError(data, fallback) {
    if (
        typeof data?.message !== 'string' ||
        !data.message ||
        data.exception ||
        data.trace ||
        data.file ||
        /OPENROUTER_|SQLSTATE|stack trace/i.test(data.message)
    ) {
        return fallback;
    }

    return data.message;
}
