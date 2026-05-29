<?php

namespace App\Controller;

use App\Entity\Produit;
use App\Form\ProductType;
use App\Repository\ProduitRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ProductController extends AbstractController
{
    // 1. LISTE DES PRODUITS
    #[Route('/product', name: 'product_index')]
    public function index(ProduitRepository $produitRepository): Response
    {
        return $this->render('product/index.html.twig', [
            'products' => $produitRepository->findAll(),
        ]);
    }

    // 2. AJOUT D'UN PRODUIT (Résout l'erreur 404 de l'EntityValueResolver)
    #[Route('/product/new', name: 'app_product_new')]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $product = new Produit(); // Instance vierge, pas d'ID requis dans l'URL
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($product);
            $entityManager->flush();

            $this->addFlash('success', 'Produit créé avec succès !');
            return $this->redirectToRoute('product_index');
        }

        return $this->render('product/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    // 3. MODIFICATION D'UN PRODUIT (Recherche par ID automatique)
    #[Route('/product/edit/{id}', name: 'app_product_edit')]
    public function edit(Produit $product, Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Produit mis à jour avec succès !');
            return $this->redirectToRoute('product_index');
        }

        return $this->render('product/edit.html.twig', [
            'product' => $product,
            'form' => $form->createView(),
        ]);
    }

    // 4. AFFICHAGE UNIQUE
    #[Route('/product/{id}', name: 'app_product_show')]
    public function show(Produit $product): Response
    {
        return $this->render('product/show.html.twig', [
            'product' => $product,
        ]);
    }
}