<?php

namespace App\Controller\Frontend;

use App\Entity\Billing\Payment;
use App\Repository\Billing\PaymentRepository;
use App\Service\Billing\PaymentService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PaymentController extends AbstractController
{
    public function __construct(
        private readonly PaymentRepository $paymentRepository,
        private readonly PaymentService    $paymentService,
    ) {}

    #[Route('/pay/{token}', name: 'public_payment_page', methods: ['GET'])]
    public function show(string $token): Response
    {
        $payment = $this->paymentRepository->findByToken($token);

        if (!$payment) {
            throw $this->createNotFoundException('Zahlungslink nicht gefunden.');
        }

        if ($payment->isExpired() && !$payment->isPaid()) {
            $payment->setStatus(Payment::STATUS_EXPIRED);
        }

        $tenant = $payment->getTenant();
        $connection = $this->paymentService->getProviderConnection($tenant, $payment->getPaymentMethod())
            ?? $this->paymentService->getProviderConnection($tenant, Payment::METHOD_MANUAL);

        return $this->render('frontend/payment.html.twig', [
            'payment'    => $payment,
            'tenant'     => $tenant,
            'connection' => $connection,
        ]);
    }

    #[Route('/pay/{token}/confirm', name: 'public_payment_confirm', methods: ['POST'])]
    public function confirm(string $token, Request $request): Response
    {
        $payment = $this->paymentRepository->findByToken($token);

        if (!$payment || !$payment->isPending()) {
            throw $this->createNotFoundException('Zahlungslink nicht gefunden oder nicht mehr gültig.');
        }

        $notes = $request->request->get('notes');

        // Only manual confirmation is supported on this public page
        if ($payment->getPaymentMethod() === Payment::METHOD_MANUAL) {
            $this->paymentService->markPaid($payment, $notes ?: 'Kundenseitig bestätigt über Zahlungslink');
        }

        return $this->redirectToRoute('public_payment_page', ['token' => $token]);
    }
}
