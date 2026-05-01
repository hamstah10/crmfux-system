<?php

namespace App\Service\CRM;

use App\Entity\Core\ActivityLog;
use App\Entity\Core\User;
use App\Entity\CRM\Order;
use App\Entity\CRM\Quote;
use App\Enum\OrderStatus;
use App\Enum\PaymentStatus;
use App\Enum\QuoteStatus;
use Doctrine\ORM\EntityManagerInterface;

class OrderCreationService
{
    public function __construct(
        private readonly EntityManagerInterface $em
    ) {}

    public function createOrderFromQuote(Quote $quote, User $user): Order
    {
        if ($quote->getStatus() !== QuoteStatus::Accepted) {
            $quote->setStatus(QuoteStatus::Accepted);
        }

        $order = new Order();
        $order->setTenant($quote->getTenant());
        $order->setCustomer($quote->getCustomer());
        $order->setVehicle($quote->getVehicle());
        $order->setQuote($quote);
        $order->setStatus(OrderStatus::Pending);
        $order->setPaymentStatus(PaymentStatus::Open);
        $order->setTotalNet($quote->getTotalNet());
        $order->setTotalGross($quote->getTotalGross());

        $prefix = 'AU-' . date('Y') . '-';
        $order->setOrderNumber($prefix . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT));

        $this->em->persist($order);

        $log = new ActivityLog();
        $log->setTenant($quote->getTenant());
        $log->setUser($user);
        $log->setAction('order.created_from_quote');
        $log->setEntityType('Order');
        $log->setEntityId((string) $order->getId());
        $log->setContext(['quote_id' => (string) $quote->getId()]);
        $this->em->persist($log);

        $this->em->flush();

        return $order;
    }
}
