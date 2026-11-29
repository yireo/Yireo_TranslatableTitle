#!/bin/bash
# Install the fixture module Yireo_TranslatableTitleTestFixture, needed by the Playwright tests (never in production)
set -e
MODULE_DIR=$(cd "$(dirname "$(readlink -f "$0")")" && pwd)

composer config repositories.yireo-translatabletitle-test-fixture path "$MODULE_DIR/Test/Fixture/TranslatableTitleTestFixture"
composer show yireo/magento2-translatabletitle-test-fixture >/dev/null 2>&1 \
  || composer require -n -- yireo/magento2-translatabletitle-test-fixture:@dev
bin/magento module:enable Yireo_TranslatableTitleTestFixture
