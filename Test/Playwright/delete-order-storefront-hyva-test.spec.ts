import {test} from '@playwright/test';
import {HYVA_THEME} from './lib/delete-any-order';
import {defineStorefrontTests} from './lib/delete-order-storefront-tests';

test.describe('Deleted orders on the storefront (Hyva)', () => {
    defineStorefrontTests(HYVA_THEME);
});
