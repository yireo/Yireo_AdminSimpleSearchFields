<?php
/**
 * AdminSimpleSearchFields plugin for Magento
 *
 * @author      Yireo (https://www.yireo.com/)
 * @copyright   Copyright 2017 Yireo (https://www.yireo.com/)
 * @license     Open Source License (OSL v3)
 */

declare(strict_types=1);

namespace Yireo\AdminSimpleSearchFields\Controller\Adminhtml\Preview;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\NoSuchEntityException;

class Customer extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_Customer::manage';

    public function __construct(
        Context $context,
        private readonly CustomerRepositoryInterface $customerRepository,
        private readonly JsonFactory $resultJsonFactory
    ) {
        parent::__construct($context);
    }

    public function execute(): Json
    {
        $id = (int)$this->getRequest()->getParam('id');
        if ($id <= 0) {
            return $this->json(['text' => (string)__('No data found')]);
        }

        try {
            $customer = $this->customerRepository->getById($id);
        } catch (NoSuchEntityException $e) {
            return $this->json(['text' => (string)__('No data found')]);
        }

        $fullName = implode(' ', [$customer->getFirstname(), $customer->getLastname()]);

        return $this->json([
            'text' => $fullName . ' <' . $customer->getEmail() . '>',
            'firstname' => $customer->getFirstname(),
            'lastname' => $customer->getLastname(),
            'name' => $fullName,
            'email' => $customer->getEmail(),
        ]);
    }

    private function json(array $data): Json
    {
        return $this->resultJsonFactory->create()->setData($data);
    }
}
