#!/bin/bash
# Install the fixture module Yireo_Webp2ForAmastyShopbyTestFixture, needed by the Playwright tests (never in production)
set -e
MODULE_DIR=$(cd "$(dirname "$(readlink -f "$0")")" && pwd)

composer config repositories.yireo-webp2-for-amasty-shopby-test-fixture path "$MODULE_DIR/Test/Fixture/Webp2ForAmastyShopbyTestFixture"
composer show yireo/magento2-webp2-for-amasty-shopby-test-fixture >/dev/null 2>&1 \
  || composer require -n -- yireo/magento2-webp2-for-amasty-shopby-test-fixture:@dev
bin/magento module:enable Yireo_Webp2ForAmastyShopbyTestFixture
