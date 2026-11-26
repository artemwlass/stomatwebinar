const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

test('preserves an international phone and initializes its widget only once', () => {
    const source = fs.readFileSync(path.join(__dirname, '../../public/assets/js/index.js'), 'utf8');
    const start = source.indexOf('window.initPhoneMasks =');
    const end = source.indexOf("document.addEventListener('DOMContentLoaded'", start);
    const input = { value: '+48500123456', addEventListener() {} };
    let initialized = false;
    let creations = 0;
    const widget = { getSelectedCountryData: () => ({iso2: 'pl', dialCode: '48'}) };
    const context = {
        window: {
            intlTelInput: () => { initialized = true; creations++; return widget; },
            intlTelInputGlobals: { getInstance: () => initialized ? widget : null },
        },
        document: {
            querySelectorAll: () => [input],
            querySelector: () => ({ addEventListener() {} }),
        },
        $: () => ({ inputmask() {} }),
    };
    vm.runInNewContext(source.slice(start, end), context);
    context.window.initPhoneMasks();
    context.window.initPhoneMasks();
    assert.equal(input.value, '+48500123456');
    assert.equal(creations, 1);
});
