import {
    test,
    expect,
    configure,
    openPage,
    getHeading,
    paths,
    phrases,
    TRANSLATE_TITLE_PATH,
} from './translatable-title';

/**
 * Shared test cases for Luma and Hyva, so both themes are covered with the very same assertions
 */
export function defineTranslatableTitleTests(theme: string) {
    test.describe('with the page heading translated', function () {
        test.beforeEach(async function ({page}) {
            await configure(page, theme, {[TRANSLATE_TITLE_PATH]: 1});
        });

        test('translates the title of a CMS page', async function ({page}) {
            await openPage(page, paths.cmsPage);
            await expect(page).toHaveTitle(phrases.translated);
        });

        test('translates the meta title of a CMS page', async function ({page}) {
            await openPage(page, paths.metaPage);
            await expect(page).toHaveTitle(phrases.metaTranslated);
        });

        test('keeps the title of a CMS page without translation', async function ({page}) {
            await openPage(page, paths.untranslatedPage);
            await expect(page).toHaveTitle(phrases.untranslated);
        });

        test('translates the title and heading of a product page only once', async function ({page}) {
            await openPage(page, paths.product);
            await expect(page).toHaveTitle(phrases.chainMiddle);
            await expect(getHeading(page)).toHaveText(phrases.chainMiddle);
        });

        test('translates the title and heading of a page with a plain string title only once', async function ({page}) {
            await openPage(page, paths.plainTitlePage);
            await expect(page).toHaveTitle(phrases.chainMiddle);
            await expect(getHeading(page)).toHaveText(phrases.chainMiddle);
        });

        test('does not translate the search query in the title of the search results', async function ({page}) {
            await openPage(page, paths.search, {q: phrases.chainSource});
            const title = await page.title();
            expect(title).toContain(phrases.chainSource);
            expect(title).not.toContain(phrases.chainMiddle);
        });
    });

    test.describe('with the page heading translation disabled', function () {
        test.beforeEach(async function ({page}) {
            await configure(page, theme, {[TRANSLATE_TITLE_PATH]: 0});
        });

        test.afterEach(async function ({page}) {
            await configure(page, theme, {[TRANSLATE_TITLE_PATH]: 1});
        });

        test('does not translate the heading of a product page, but still translates its title', async function ({page}) {
            await openPage(page, paths.product);
            await expect(page).toHaveTitle(phrases.chainMiddle);
            await expect(getHeading(page)).toHaveText(phrases.chainSource);
        });

        test('does not translate the heading of a page with a plain string title, but still translates its title', async function ({page}) {
            await openPage(page, paths.plainTitlePage);
            await expect(page).toHaveTitle(phrases.chainMiddle);
            await expect(getHeading(page)).toHaveText(phrases.chainSource);
        });
    });
}
