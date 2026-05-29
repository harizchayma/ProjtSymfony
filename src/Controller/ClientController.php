<?php

namespace App\Controller;

use App\Entity\Client;
use App\Form\ClientType;
use App\Repository\ClientRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class ClientController extends AbstractController
{
    /**
     * INSCRIPTION PUBLIQUE
     * Accessible via /inscription
     */
    #[Route('/inscription', name: 'app_client_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
    {
        $client = new Client();
        $form = $this->createForm(ClientType::class, $client);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Hachage du mot de passe
            $plainPassword = $form->get('password')->getData();
            if ($plainPassword) {
                $client->setPassword($passwordHasher->hashPassword($client, $plainPassword));
            }

            $client->setRoles(['ROLE_USER']);
            $entityManager->persist($client);
            $entityManager->flush();

            $this->addFlash('success', 'Inscription réussie !');
            
            // Redirection (ajustez selon votre logique, ex: vers login ou panier)
            return $this->redirectToRoute('app_login');
        }

        return $this->render('client/new.html.twig', [
            'client' => $client,
            'form' => $form,
        ]);
    }

    /**
     * LISTE DES CLIENTS (ADMIN)
     */
    #[Route('/admin/client', name: 'app_client_index', methods: ['GET'])]
    public function index(ClientRepository $clientRepository): Response
    {
        return $this->render('client/index.html.twig', [
            'clients' => $clientRepository->findAll(),
        ]);
    }

    /**
     * VOIR UN CLIENT (ADMIN)
     */
    #[Route('/admin/client/{id}', name: 'app_client_show', methods: ['GET'])]
    public function show(Client $client): Response
    {
        return $this->render('client/show.html.twig', [
            'client' => $client,
        ]);
    }

    /**
     * MODIFIER UN CLIENT (ADMIN)
     * Cette méthode résout l'erreur RouteNotFoundException
     */
    #[Route('/admin/client/{id}/edit', name: 'app_client_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Client $client, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
    {
        $form = $this->createForm(ClientType::class, $client);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $form->get('password')->getData();
            if ($plainPassword) {
                $client->setPassword($passwordHasher->hashPassword($client, $plainPassword));
            }

            $entityManager->flush();

            $this->addFlash('success', 'Informations du client mises à jour.');
            return $this->redirectToRoute('app_client_index');
        }

        return $this->render('client/edit.html.twig', [
            'client' => $client,
            'form' => $form,
        ]);
    }

    /**
     * SUPPRIMER UN CLIENT (ADMIN)
     */
    #[Route('/admin/client/{id}', name: 'app_client_delete', methods: ['POST'])]
    public function delete(Request $request, Client $client, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$client->getId(), $request->request->get('_token'))) {
            $entityManager->remove($client);
            $entityManager->flush();
            $this->addFlash('danger', 'Le client a été supprimé.');
        }

        return $this->redirectToRoute('app_client_index');
    }
}