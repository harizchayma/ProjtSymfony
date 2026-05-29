<?php

namespace App\Controller;

use App\Repository\ProduitRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;

class CartController extends AbstractController
{
    #[Route('/cart', name: 'cart_index')]
    public function index(SessionInterface $session, ProduitRepository $produitRepository)
    {
        $panier = $session->get('panier', []);
        $items = [];
        $total = 0;

        foreach ($panier as $id => $quantite) {
            $produit = $produitRepository->find($id);
            if ($produit) {
                $items[] = [
                    'produit' => $produit,
                    'quantite' => $quantite
                ];
                $total += $produit->getPrix() * $quantite;
            }
        }

        return $this->render('cart/index.html.twig', [
            'items' => $items,
            'total' => $total
        ]);
    }

    #[Route('/cart/add/{id}', name: 'cart_add')]
    public function add(int $id, SessionInterface $session, ProduitRepository $produitRepository, Request $request)
    {
        $produit = $produitRepository->find($id);
        if (!$produit) {
            $this->addFlash('danger', 'Produit introuvable.');
            return $this->redirectToRoute('app_home');
        }

        $panier = $session->get('panier', []);
        $qte = $panier[$id] ?? 0;

        // Vérification du stock
        if ($qte + 1 > $produit->getStock()) {
            $this->addFlash('danger', 'Stock insuffisant pour ' . $produit->getNom() . ' (Max: ' . $produit->getStock() . ')');
        } else {
            $panier[$id] = $qte + 1;
            $session->set('panier', $panier);
            $this->addFlash('success', $produit->getNom() . ' ajouté au panier.');
        }

        // Redirige vers la page d'où l'on vient (Home ou Panier)
        $referer = $request->headers->get('referer');
        return $referer ? $this->redirect($referer) : $this->redirectToRoute('cart_index');
    }

    #[Route('/cart/decrease/{id}', name: 'cart_decrease')]
    public function decrease(int $id, SessionInterface $session)
    {
        $panier = $session->get('panier', []);

        if (!empty($panier[$id])) {
            if ($panier[$id] > 1) {
                $panier[$id]--;
            } else {
                unset($panier[$id]);
            }
        }

        $session->set('panier', $panier);
        return $this->redirectToRoute('cart_index');
    }

    #[Route('/cart/remove/{id}', name: 'cart_remove')]
    public function remove(int $id, SessionInterface $session)
    {
        $panier = $session->get('panier', []);

        if (!empty($panier[$id])) {
            unset($panier[$id]);
        }

        $session->set('panier', $panier);
        $this->addFlash('success', 'Produit retiré du panier.');

        return $this->redirectToRoute('cart_index');
    }
}