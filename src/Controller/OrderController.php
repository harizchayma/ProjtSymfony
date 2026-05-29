<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Repository\ProduitRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class OrderController extends AbstractController
{
    #[Route('/order/new', name: 'app_order_new')]
    #[IsGranted('ROLE_USER')] 
    public function new(SessionInterface $session, ProduitRepository $produitRepository): Response
    {
        $panier = $session->get('panier', []);
        if (empty($panier)) {
            $this->addFlash('warning', 'Votre panier est vide.');
            return $this->redirectToRoute('app_home');
        }

        $items = [];
        $total = 0;

        foreach ($panier as $id => $quantite) {
            $produit = $produitRepository->find($id);
            if ($produit) {
                $items[] = [
                    'produit' => $produit,
                    'quantite' => $quantite,
                    'sous_total' => $produit->getPrix() * $quantite
                ];
                $total += $produit->getPrix() * $quantite;
            }
        }

        return $this->render('order/new.html.twig', [
            'items' => $items,
            'total' => $total,
            'client' => $this->getUser() 
        ]);
    }

    #[Route('/order/validate', name: 'app_order_validate', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function validate(SessionInterface $session, ProduitRepository $produitRepository, EntityManagerInterface $em): Response
    {
        $panier = $session->get('panier', []);
        
        if (empty($panier)) {
            $this->addFlash('danger', 'Impossible de valider un panier vide.');
            return $this->redirectToRoute('app_home');
        }

        $commande = new Commande();
        $commande->setClient($this->getUser());
        $commande->setDatetime(new \DateTime());
        
        $total = 0;

        foreach ($panier as $id => $quantiteSelectionnee) {
            $produit = $produitRepository->find($id);
            
            if ($produit) {
                // 1. VERIFICATION : Si stock (3) < demandé (2)
                if ($produit->getStock() < $quantiteSelectionnee) {
                    $this->addFlash('danger', 'Stock insuffisant pour ' . $produit->getNom());
                    return $this->redirectToRoute('cart_index');
                }

                // 2. MISE À JOUR DU STOCK (Ex: 3 - 2 = 1)
                $produit->setStock($produit->getStock() - $quantiteSelectionnee);

                // 3. CRÉATION DE LA LIGNE DE COMMANDE (Détails)
                $ligne = new LigneCommande();
                $ligne->setCommande($commande);
                $ligne->setProduit($produit);
                $ligne->setQuantite($quantiteSelectionnee);
                $ligne->setPrix($produit->getPrix());

                $total += $produit->getPrix() * $quantiteSelectionnee;

                // On persiste les objets modifiés
                $em->persist($ligne);
                $em->persist($produit);
            }
        }

        $commande->setTotal($total);
        $em->persist($commande);

        try {
            $em->flush(); // Exécute tous les UPDATE et INSERT en base de données
            $session->remove('panier');
            $this->addFlash('success', 'Votre commande a été enregistrée. Le stock a été mis à jour !');
            
            return $this->redirectToRoute('app_order_success'); 

        } catch (\Exception $e) {
            $this->addFlash('danger', 'Erreur lors de l\'enregistrement : ' . $e->getMessage());
            return $this->redirectToRoute('app_order_new');
        }
    }
}