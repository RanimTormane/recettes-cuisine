<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// L'espace personnel de chaque utilisateur connecté (ROLE_USER).
// L'admin peut aussi y aller, car ROLE_ADMIN contient ROLE_USER (role_hierarchy).
#[IsGranted('ROLE_USER')]   // protège TOUTES les actions de ce contrôleur
final class UserSpaceController extends AbstractController
{
    #[Route('/user', name: 'app_user_space')]
    public function index(): Response
    {
        // $this->getUser() = l'utilisateur connecté (un objet App\Entity\User)
        return $this->render('user/index.html.twig', [
            'user' => $this->getUser(),
        ]);
    }
}
