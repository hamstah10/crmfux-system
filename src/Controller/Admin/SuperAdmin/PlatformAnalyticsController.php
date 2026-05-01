<?php

namespace App\Controller\Admin\SuperAdmin;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_SUPER_ADMIN')]
class PlatformAnalyticsController extends AbstractController
{
    public function __invoke(): Response
    {
        return $this->render('admin/superadmin/analytics/index.html.twig');
    }
}
