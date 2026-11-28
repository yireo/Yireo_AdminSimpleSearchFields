<?php
declare(strict_types=1);

namespace Yireo\AdminSimpleSearchFields\Test\Integration\DataProvider;

use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\App\Request\Http;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\AdminSimpleSearchFields\DataProvider\CustomerProvider;

/**
 * @magentoAppArea adminhtml
 * @magentoDataFixture Magento/Customer/_files/customer.php
 */
class CustomerProviderTest extends TestCase
{
    /**
     * @dataProvider getSearches
     */
    public function testSearchMatchesNameOrEmail(string $search, array $expectedEmails): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $request = $objectManager->create(Http::class);
        $request->setParams(['search' => $search]);

        $provider = $objectManager->create(CustomerProvider::class, ['request' => $request]);
        $emails = array_map(fn (CustomerInterface $customer) => $customer->getEmail(), $provider->getItems());

        $this->assertSame($expectedEmails, array_values($emails));
    }

    public static function getSearches(): array
    {
        return [
            'first name' => ['John', ['customer@example.com']],
            'last name' => ['Smit', ['customer@example.com']],
            'email' => ['customer@example', ['customer@example.com']],
            'unknown' => ['does-not-exist', []],
        ];
    }
}
