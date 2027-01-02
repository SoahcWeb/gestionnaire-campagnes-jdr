import { onScopeDispose, ref, watch } from 'vue';
import { aiDisclosure } from './aiDisclosure.js';
import { aiError } from './aiErrors.js';

const sessionErrors: Partial<Record<number, string>> = {
    401: 'Connectez-vous pour générer une image.',
    403: 'Vous n’avez pas l’autorisation de générer cette image.',
    419: 'Votre session a expiré. Rechargez la page avant de réessayer.',
};

export function assignImageFile(
    input: HTMLInputElement | null | undefined,
    file: File,
) {
    if (!input) return;
    const transfer = new DataTransfer();
    transfer.items.add(file);
    input.files = transfer.files;
}

export function useImagePreview() {
    const file = ref<File>();
    const preview = ref<string>();
    const busy = ref(false);
    const error = ref('');
    let active: AbortController | undefined;

    watch(file, (selected, _, onCleanup) => {
        const url = selected ? URL.createObjectURL(selected) : undefined;
        preview.value = url;
        if (url) onCleanup(() => URL.revokeObjectURL(url));
    });

    function cancel() {
        active?.abort();
        active = undefined;
        busy.value = false;
        error.value = '';
        file.value = undefined;
    }

    onScopeDispose(cancel);

    async function generate(
        url: string,
        context: Record<string, unknown>,
        confirmation: string,
    ) {
        if (busy.value || !window.confirm(`${aiDisclosure}\n\n${confirmation}`))
            return;
        const request = new AbortController();
        active = request;
        busy.value = true;
        error.value = '';
        try {
            const xsrf = document.cookie
                .split('; ')
                .find((cookie) => cookie.startsWith('XSRF-TOKEN='));
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    ...(xsrf
                        ? {
                              'X-XSRF-TOKEN': decodeURIComponent(
                                  xsrf.slice('XSRF-TOKEN='.length),
                              ),
                          }
                        : {}),
                },
                body: JSON.stringify(context),
                signal: request.signal,
            });
            if (!response.ok) {
                const result = await response.json().catch(() => null);
                if (!request.signal.aborted) {
                    error.value =
                        sessionErrors[response.status] ??
                        aiError(
                            result,
                            'Impossible de générer l’image. Réessayez ou téléversez une image.',
                        );
                }
                return;
            }
            const blob = await response.blob();
            if (request.signal.aborted) return;
            const extension = {
                'image/png': 'png',
                'image/jpeg': 'jpg',
                'image/webp': 'webp',
            }[blob.type];
            if (!extension || !blob.size || blob.size > 10 * 1024 * 1024) {
                error.value = 'L’image reçue est invalide.';
                return;
            }
            file.value = new File([blob], `illustration.${extension}`, {
                type: blob.type,
            });
        } catch {
            if (!request.signal.aborted)
                error.value =
                    'Connexion interrompue pendant la génération de l’image.';
        } finally {
            if (active === request) {
                active = undefined;
                busy.value = false;
            }
        }
    }

    return { file, preview, error, busy, generate, cancel };
}
