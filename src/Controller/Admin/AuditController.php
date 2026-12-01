<?php

namespace App\Controller\Admin;

use App\Repository\AuditlogRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AuditController extends AbstractController
{
    #[Route('/admin/audit', name: 'app_admin_audit')]
    public function index(AuditlogRepository $repo): Response
    {
        return $this->render('admin/audit/index.html.twig', [
            'logs' => $repo->findBy([], ['createdAt' => 'DESC'], 200),
        ]);
    }
}