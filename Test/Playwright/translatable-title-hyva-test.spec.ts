import {test, HYVA_THEME} from './lib/translatable-title';
import {defineTranslatableTitleTests} from './lib/translatable-title-tests';

test.describe('Translatable Title (Hyva)', function () {
    defineTranslatableTitleTests(HYVA_THEME);
});
