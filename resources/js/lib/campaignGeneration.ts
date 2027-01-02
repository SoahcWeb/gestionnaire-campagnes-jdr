import { onScopeDispose, ref, shallowRef } from 'vue';
import { aiDisclosure } from './aiDisclosure.js';
import { aiError } from './aiErrors.js';

export type GenerationRequest = {
    idea: string;
    constraints: string;
    game_type?: string;
    participant_ids?: number[];
    party_details?: string;
};

export function useCampaignGeneration<Proposal, Input = GenerationRequest>() {
    const proposal = shallowRef<Proposal>();
    const aiProof = ref<string>();
    const revision = ref(0);
    const busy = ref(false);
    const error = ref('');
    let active: AbortController | undefined;

    function clear() {
        active?.abort();
        active = undefined;
        busy.value = false;
        error.value = '';
        proposal.value = undefined;
        aiProof.value = undefined;
    }

    onScopeDispose(clear);

    async function generate(url: string | null, input: Input) {
        if (!url || busy.value) return;
        if (
            !window.confirm(
                proposal.value
                    ? `${aiDisclosure}\n\nRemplacer la proposition et les modifications après une nouvelle génération réussie ?`
                    : aiDisclosure,
            )
        )
            return;

        const request = new AbortController();
        active = request;
        busy.value = true;
        error.value = '';

        try {
            const xsrf = document.cookie
                .split('; ')
                .find((cookie) => cookie.startsWith('XSRF-TOKEN='))
                ?.slice('XSRF-TOKEN='.length);
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    ...(xsrf
                        ? { 'X-XSRF-TOKEN': decodeURIComponent(xsrf) }
                        : {}),
                },
                body: JSON.stringify(input),
                signal: request.signal,
            });
            const data = await response.json().catch(() => null);
            if (request.signal.aborted) return;
            if (!response.ok || !data?.proposal) {
                error.value = aiError(
                    data,
                    'La génération a échoué. Réessayez ou continuez en mode manuel.',
                );
                return;
            }
            proposal.value = data.proposal;
            aiProof.value = data.ai_proof;
            revision.value++;
        } catch {
            if (!request.signal.aborted)
                error.value =
                    'La génération a échoué. Vérifiez votre connexion et réessayez.';
        } finally {
            if (active === request) {
                busy.value = false;
                active = undefined;
            }
        }
    }

    return { proposal, aiProof, revision, busy, error, generate, clear };
}
