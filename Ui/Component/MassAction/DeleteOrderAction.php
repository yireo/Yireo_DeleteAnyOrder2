<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Ui\Component\MassAction;

use Magento\Framework\AuthorizationInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Ui\Component\Action;
use Yireo\DeleteAnyOrder2\Controller\Adminhtml\Order\MassDelete;

class DeleteOrderAction extends Action
{
    /**
     * @param ContextInterface $context
     * @param AuthorizationInterface $authorization
     * @param array $components
     * @param array $data
     * @param array|\JsonSerializable|null $actions
     */
    public function __construct(
        ContextInterface $context,
        private readonly AuthorizationInterface $authorization,
        array $components = [],
        array $data = [],
        $actions = null
    ) {
        parent::__construct($context, $components, $data, $actions);
    }

    /**
     * @return void
     */
    public function prepare()
    {
        parent::prepare();

        if (!$this->authorization->isAllowed(MassDelete::ADMIN_RESOURCE)) {
            $config = $this->getConfiguration();
            $config['actionDisable'] = true;
            $this->setData('config', $config);
        }
    }
}
