<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    #[Route(path: '/login', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils, Request $request): Response
    {
        // Si l'utilisateur est déjà connecté, on le redirige selon son rôle
        if ($this->getUser()) {
            $roles = $this->getUser()->getRoles();
            
            // REDIRECTION ADMIN : Vers le dashboard général
            if (in_array('ROLE_ADMIN', $roles)) {
                return $this->redirectToRoute('app_admin');
            }

            // REDIRECTION CLIENT : Panier ou Accueil
            $panier = $request->getSession()->get('panier', []);
            if (!empty($panier)) {
                return $this->redirectToRoute('app_order_new');
            }

            return $this->redirectToRoute('app_home');
        }

        $error = $authenticationUtils->getLastAuthenticationError();
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('security/login.html.twig', [
            'last_username' => $lastUsername, 
            'error' => $error
        ]);
    }

    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void {}
}