# Yireo_AdminSimpleSearchFields

<!-- badges.specs.start -->
<div class="github-specs-badges">

![Magento version](https://img.shields.io/badge/Magento-2.4.6%20%7C%202.4.9-orange)
![PHP version](https://img.shields.io/badge/PHP-8.2%E2%80%938.5-777BB4)
![License](https://img.shields.io/badge/License-OSL--3.0-blue)
![Latest Version](https://img.shields.io/packagist/v/yireo/magento2-admin-simple-search-fields)

</div>
<!-- badges.specs.end -->


> This Magento 2 module is deprecated in favor of [Loki_AdminComponents](https://loki-extensions.com/admin-components)

### Installation
Install this package via composer:
```bash
composer require yireo/magento2-admin-simple-search-fields
```

Next, enable this module:
```bash
bin/magento module:enable Yireo_AdminSimpleSearchFields
```

## Access control
The search grids and previews require an admin user with access to the matching ACL resource:

- Customers: `Magento_Customer::manage`
- Orders: `Magento_Sales::actions_view`
- Products: `Magento_Catalog::products`

The fields are not aware of website scopes: on Adobe Commerce, admin roles that are limited to specific websites can still find customers, orders and products of all websites.

## Current status

<!-- badges.test.start -->
<div class="github-pipeline-badges">

![Static Tests](https://img.shields.io/github/actions/workflow/status/yireo/Yireo_AdminSimpleSearchFields/static-tests.yml?label=static-tests)
![Unit Tests](https://img.shields.io/github/actions/workflow/status/yireo/Yireo_AdminSimpleSearchFields/unit-tests.yml?label=unit-tests)
![Integration Tests](https://img.shields.io/github/actions/workflow/status/yireo/Yireo_AdminSimpleSearchFields/integration-tests.yml?label=integration-tests)
![Playwright](https://img.shields.io/github/actions/workflow/status/yireo/Yireo_AdminSimpleSearchFields/playwright.yml?label=playwright)
![DI Compilation](https://img.shields.io/github/actions/workflow/status/yireo/Yireo_AdminSimpleSearchFields/compile.yml?label=compile)

</div>
<!-- badges.test.end -->
