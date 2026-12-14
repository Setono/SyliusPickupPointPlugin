import { describe, it, expect, afterEach } from 'vitest';
import { PickupPointChooser } from '../../../../public/js/setono-pickup-point.js';
import { buildDom, makePoints, section, rows, resetGlobals } from './fixtures.js';

afterEach(() => resetGlobals());

// The server re-rendered the step because it rejected the submitted token (e.g. signed before kernel.secret
// changed); the field still holds that token.
function rejectedChooser(points) {
    const { field, input } = buildDom({ rejected: true });
    input.value = points[1].value;
    const chooser = new PickupPointChooser(field);
    chooser.start();
    chooser.setData({ faker: points });

    return { input };
}

describe('rejected token', () => {
    it('opens the list with no point chosen and none auto-selected', () => {
        const { input } = rejectedChooser(makePoints(3));

        expect(input.value).toBe('');
        expect(rows()).toHaveLength(3);
        expect(rows().filter((row) => row.querySelector('[data-role="radio"]').checked)).toHaveLength(0);
        expect(section().querySelector('[data-role="header"]').hidden).toBe(true);
        expect(section().querySelector('[data-action="change"]')).toBeNull();
    });

    it('lets the shopper choose the previously chosen point again', () => {
        const points = makePoints(3);
        const { input } = rejectedChooser(points);

        const radio = rows()[1].querySelector('[data-role="radio"]');
        radio.checked = true;
        radio.dispatchEvent(new Event('change', { bubbles: true }));

        expect(input.value).toBe(points[1].value);
        expect(section().querySelector('[data-action="change"]')).not.toBeNull();
    });
});
