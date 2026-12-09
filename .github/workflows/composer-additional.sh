# CI-only stub for the commercial amasty/shopby, whose archives the mirror cannot serve
composer config repositories.amasty-shopby-stub path package-source/.github/workflows/custom/stubs/amasty-shopby

# The Playwright tests need the fixture module Yireo_Webp2ForAmastyShopbyTestFixture, which creates a category with products
case "${GITHUB_JOB:-$CI_JOB_NAME}" in playwright*)
  composer config repositories.local-source path /tmp/magento/package-source
  composer config repositories.local-source-fixture path /tmp/magento/package-source/Test/Fixture/Webp2ForAmastyShopbyTestFixture
  composer require -n -- yireo/magento2-webp2-for-amasty-shopby:@dev yireo/magento2-webp2-for-amasty-shopby-test-fixture:@dev
  ;;
esac
