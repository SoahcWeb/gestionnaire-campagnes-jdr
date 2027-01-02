import assert from 'node:assert/strict';
import { test } from 'node:test';
import { effectScope } from 'vue';
import { useCampaignGeneration } from '../../resources/js/lib/campaignGeneration.ts';

void test('préremplit une proposition à la demande et conserve les corrections en cas d’échec', async (t) => {
    const scope = effectScope();
    const originalDocument = Object.getOwnPropertyDescriptor(
        globalThis,
        'document',
    );
    const originalWindow = Object.getOwnPropertyDescriptor(
        globalThis,
        'window',
    );
    let confirmed = false;
    Object.defineProperty(globalThis, 'document', {
        configurable: true,
        value: { cookie: 'XSRF-TOKEN=jeton%3D' },
    });
    Object.defineProperty(globalThis, 'window', {
        configurable: true,
        value: { confirm: () => confirmed },
    });
    t.after(() => {
        scope.stop();
        if (originalDocument)
            Object.defineProperty(globalThis, 'document', originalDocument);
        else delete globalThis.document;
        if (originalWindow)
            Object.defineProperty(globalThis, 'window', originalWindow);
        else delete globalThis.window;
    });

    let settle;
    const fetch = t.mock.method(globalThis, 'fetch', () => {
        return new Promise((resolve) => {
            settle = resolve;
        });
    });
    const state = scope.run(() => useCampaignGeneration());
    const url = '/campaigns/34/places/generate';
    const input = { idea: 'Un phare', constraints: '' };
    assert.equal(fetch.mock.callCount(), 0);

    await state.generate(url, input);
    assert.equal(fetch.mock.callCount(), 0);

    confirmed = true;
    const first = state.generate(url, input);
    await state.generate(url, input);
    assert.equal(fetch.mock.callCount(), 1);
    assert.equal(
        fetch.mock.calls[0].arguments[1].headers['X-XSRF-TOKEN'],
        'jeton=',
    );
    settle(Response.json({ proposal: { name: 'Le phare' } }));
    await first;
    assert.equal(state.proposal.value.name, 'Le phare');
    assert.equal(state.revision.value, 1);

    const editedName = { value: state.proposal.value.name };
    editedName.value = 'Le phare des brumes';
    confirmed = false;
    await state.generate(url, input);
    assert.equal(fetch.mock.callCount(), 1);

    confirmed = true;
    const failed = state.generate(url, input);
    settle(Response.json({ message: 'Délai dépassé' }, { status: 504 }));
    await failed;
    assert.equal(state.error.value, 'Délai dépassé');
    assert.equal(state.revision.value, 1);
    assert.equal(state.proposal.value.name, 'Le phare');
    assert.equal(editedName.value, 'Le phare des brumes');

    const cancelled = state.generate(url, input);
    state.clear();
    settle(Response.json({ proposal: { name: 'Réponse tardive' } }));
    await cancelled;
    assert.equal(state.proposal.value, undefined);
    assert.equal(state.busy.value, false);
});
