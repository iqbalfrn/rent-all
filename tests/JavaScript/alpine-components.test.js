import assert from 'node:assert/strict';
import test from 'node:test';
import disclosure from '../../resources/js/components/disclosure.js';
import dropdown from '../../resources/js/components/dropdown.js';
import { registerAlpineComponents } from '../../resources/js/components/index.js';
import modal from '../../resources/js/components/modal.js';

function withDocument(documentMock, callback) {
    const previousDocument = globalThis.document;
    globalThis.document = documentMock;

    try {
        callback();
    } finally {
        if (previousDocument === undefined) {
            delete globalThis.document;
        } else {
            globalThis.document = previousDocument;
        }
    }
}

test('Alpine component registry registers each reusable data component once', () => {
    const registrations = new Map();
    const Alpine = {
        data(name, factory) {
            assert.equal(registrations.has(name), false);
            registrations.set(name, factory);
        },
    };

    registerAlpineComponents(Alpine);

    assert.deepEqual([...registrations.keys()], ['disclosure', 'dropdown', 'modal']);
});

test('disclosure opens, closes, and toggles', () => {
    const state = disclosure();

    assert.equal(state.open, false);
    state.toggle();
    assert.equal(state.open, true);
    state.close();
    assert.equal(state.open, false);
    state.toggle();
    assert.equal(state.open, true);
});

test('modal opens with focus, traps focus, and restores focus on close', () => {
    let triggerFocused = false;
    let firstFocused = false;
    let lastFocused = false;
    const trigger = { focus: () => { triggerFocused = true; } };
    const first = {
        getClientRects: () => [{}],
        focus: () => { firstFocused = true; },
    };
    const last = {
        getClientRects: () => [{}],
        focus: () => { lastFocused = true; },
    };
    const state = modal();
    const documentMock = { activeElement: trigger };

    state.$refs = {
        dialog: {
            querySelector: () => first,
            querySelectorAll: () => [first, last],
        },
    };
    state.$nextTick = (callback) => callback();

    withDocument(documentMock, () => {
        state.show();
        assert.equal(state.open, true);
        assert.equal(firstFocused, true);

        let prevented = false;
        state.trapFocus({
            key: 'Tab',
            shiftKey: true,
            preventDefault: () => { prevented = true; },
        });
        assert.equal(prevented, false);

        documentMock.activeElement = first;
        state.trapFocus({
            key: 'Tab',
            shiftKey: true,
            preventDefault: () => { prevented = true; },
        });
        assert.equal(prevented, true);
        assert.equal(lastFocused, true);

        state.close();
        assert.equal(state.open, false);
        assert.equal(triggerFocused, true);
    });
});

test('dropdown supports arrow navigation and Escape focus restoration', () => {
    let triggerFocused = false;
    let firstFocused = false;
    let secondFocused = false;
    const trigger = { focus: () => { triggerFocused = true; } };
    const first = { focus: () => { firstFocused = true; } };
    const second = { focus: () => { secondFocused = true; } };
    const documentMock = { activeElement: trigger };
    const state = dropdown();

    state.$refs = {
        trigger,
        menu: { querySelectorAll: () => [first, second] },
    };
    state.$nextTick = (callback) => callback();

    withDocument(documentMock, () => {
        state.showAndFocusFirst();
        assert.equal(state.open, true);
        assert.equal(firstFocused, true);

        documentMock.activeElement = first;
        state.handleMenuKeydown({
            key: 'ArrowDown',
            preventDefault() {},
        });
        assert.equal(secondFocused, true);

        state.handleMenuKeydown({
            key: 'Escape',
            preventDefault() {},
        });
        assert.equal(state.open, false);
        assert.equal(triggerFocused, true);
    });
});