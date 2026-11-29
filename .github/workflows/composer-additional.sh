# The Playwright tests need the fixture module Yireo_TranslatableTitleTestFixture, which adds translations, CMS pages and a product
case "${GITHUB_JOB:-$CI_JOB_NAME}" in playwright*)
  composer config repositories.local-source path /tmp/magento/package-source
  composer config repositories.local-source-fixture path /tmp/magento/package-source/Test/Fixture/TranslatableTitleTestFixture
  composer require -n -- yireo/magento2-translatabletitle:@dev yireo/magento2-translatabletitle-test-fixture:@dev
  ;;
esac
