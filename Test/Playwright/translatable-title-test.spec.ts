import {test, LUMA_THEME} from './lib/translatable-title';
import {defineTranslatableTitleTests} from './lib/translatable-title-tests';

test.describe('Translatable Title (Luma)', function () {
    defineTranslatableTitleTests(LUMA_THEME);
});
