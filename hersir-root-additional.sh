#!/bin/bash
set -e

# The mirror cannot serve the archives of the commercial amasty/shopby, so use the CI-only stub instead (never in production)
su -s /bin/sh www-data -c 'composer config --no-plugins repositories.amasty-shopby-stub path package-source/magento2-extensions/Yireo_Webp2ForAmastyShopby/.github/workflows/custom/stubs/amasty-shopby'
