<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    // Affiche le formulaire de connexion.
    // Quand on l'envoie, ce n'est PAS ce code qui vérifie le mot de passe :
    // c'est Symfony lui-même (grâce à "form_login" dans config/packages/security.yaml).
    #[Route('/login', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        // Déjà connecté ? Pas besoin de revoir le formulaire.
        if ($this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        return $this->render('security/login.html.twig', [
            // L'erreur de la dernière tentative (mauvais email ou mot de passe), sinon null
            'error' => $authenticationUtils->getLastAuthenticationError(),
            // Le dernier email tapé, pour ne pas avoir à le retaper
            'last_username' => $authenticationUtils->getLastUsername(),
        ]);
    }

    // "Aiguillage" après la connexion (voir default_target_path dans security.yaml) :
    // - un admin  -> l'espace admin (/admin/users)
    // - un user   -> son espace     (/user)
    #[Route('/espace', name: 'app_espace')]
    public function espace(): Response
    {
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('admin_users');
        }

        if ($this->isGranted('ROLE_USER')) {
            return $this->redirectToRoute('app_user_space');
        }

        // Personne n'est connecté : on l'envoie vers le formulaire
        return $this->redirectToRoute('app_login');
    }

    // Cette méthode reste vide : Symfony intercepte /logout avant d'arriver ici
    // (grâce à "logout" dans security.yaml) et déconnecte l'utilisateur.
    #[Route('/logout', name: 'app_logout')]
    public function logout(): never
    {
        throw new \LogicException('Cette méthode est interceptée par le pare-feu (security.yaml).');
    }
}
