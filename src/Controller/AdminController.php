<?php

namespace App\Controller;

use App\Repository\CommandeRepository;
use App\Repository\ProduitRepository; 
use App\Repository\ClientRepository;   
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class AdminController extends AbstractController
{
    #[Route('/', name: 'app_admin')]
    public function index(
        ProduitRepository $productRepo, 
        ClientRepository $userRepo, 
        CommandeRepository $commandeRepo
    ): Response {
        $totalProduits = $productRepo->count([]);
        $totalClients = $userRepo->count([]);
        $totalCommandes = $commandeRepo->count([]);

        $stats = [
            'labels' => ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin'],
            'data' => [5, 10, 15, 8, 20, 25]
        ];

        return $this->render('admin/index.html.twig', [
            'totalProduits' => $totalProduits,
            'totalClients' => $totalClients,
            'totalCommandes' => $totalCommandes,
            'stats' => $stats,
        ]);
    }

    #[Route('/commandes', name: 'app_admin_commandes_index')]
    public function commandes(CommandeRepository $repo): Response
    {
        return $this->render('admin/commandes_list.html.twig', [
            'commandes' => $repo->findAll(),
        ]);
    }
}