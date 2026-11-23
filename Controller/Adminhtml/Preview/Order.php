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
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Sales\Api\OrderRepositoryInterface;

class Order extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_Sales::actions_view';

    public function __construct(
        Context $context,
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly JsonFactory $resultJsonFactory
    ) {
        parent::__construct($context);
    }

    public function execute(): Json
    {
        $id = (int)$this->getRequest()->getParam('id');
        if ($id <= 0) {
            return $this->json((string)__('No data found'));
        }

        try {
            $order = $this->orderRepository->get($id);
        } catch (NoSuchEntityException $e) {
            return $this->json((string)__('No data found'));
        }

        return $this->json($order->getIncrementId() . ' (' . $order->getEntityId() . ')');
    }

    private function json(string $text): Json
    {
        return $this->resultJsonFactory->create()->setData(['text' => $text]);
    }
}
