import assert from 'node:assert/strict';
import { test } from 'node:test';
import { effectScope, nextTick } from 'vue';
import { useImagePreview } from '../../resources/js/lib/campaignImages.ts';

void test('une image privée est générée sur confirmation et reste un fichier local jusqu’à validation', async (t) => {
    const scope = effectScope();
    const descriptors = ['document', 'window'].map((name) => [
        name,
        Object.getOwnPropertyDescriptor(globalThis, name),
    ]);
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
        for (const [name, descriptor] of descriptors) {
            if (descriptor) Object.defineProperty(globalThis, name, descriptor);
            else delete globalThis[name];
        }
    });

    let respond;
    const fetch = t.mock.method(
        globalThis,
        'fetch',
        () =>
            new Promise((resolve) => {
                respond = resolve;
            }),
    );
    const state = scope.run(() => useImagePreview());
    const url = '/campaigns/34/images/place/generate';
    const context = {
        description: 'Un port sous la pluie',
        direction: 'Encre de Chine',
    };
    assert.equal(fetch.mock.callCount(), 0);
    await state.generate(url, context, 'Confirmer');
    assert.equal(fetch.mock.callCount(), 0);

    confirmed = true;
    const request = state.generate(url, context, 'Confirmer');
    assert.equal(state.busy.value, true);
    await state.generate(url, context, 'Confirmer');
    assert.equal(fetch.mock.callCount(), 1);
    assert.equal(
        fetch.mock.calls[0].arguments[1].headers['X-XSRF-TOKEN'],
        'jeton=',
    );
    respond(
        new Response('image simulée', {
            headers: { 'Content-Type': 'image/png' },
        }),
    );
    await request;
    await nextTick();
    assert.equal(state.busy.value, false);
    assert.equal(state.file.value.name, 'illustration.png');
    assert.match(state.preview.value, /^blob:/);

    confirmed = false;
    await state.generate(url, context, 'Confirmer');
    assert.equal(fetch.mock.callCount(), 1);
    confirmed = true;
    const failed = state.generate(url, context, 'Confirmer');
    const moderationMessage =
        'Le fournisseur d’images a bloqué cette demande pour modération de contenu.';
    respond(Response.json({ message: moderationMessage }, { status: 422 }));
    await failed;
    assert.equal(state.error.value, moderationMessage);
    assert.equal(state.busy.value, false);
    assert.equal(state.file.value.name, 'illustration.png');
    assert.equal(context.description, 'Un port sous la pluie');

    context.description = 'Un port paisible à l’aube';
    const cancelled = state.generate(url, context, 'Confirmer');
    assert.equal(
        JSON.parse(fetch.mock.calls[2].arguments[1].body).description,
        context.description,
    );
    state.cancel();
    assert.equal(fetch.mock.calls[2].arguments[1].signal.aborted, true);
    respond(
        new Response('image tardive', {
            headers: { 'Content-Type': 'image/png' },
        }),
    );
    await cancelled;
    await nextTick();
    assert.equal(state.file.value, undefined);
    assert.equal(state.preview.value, undefined);
});
