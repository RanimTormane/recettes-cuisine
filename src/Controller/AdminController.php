<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// L'espace admin : gérer la liste des utilisateurs.
// Double protection :
//  1) access_control dans security.yaml (^/admin => ROLE_ADMIN)
//  2) #[IsGranted('ROLE_ADMIN')] ici, sur toute la classe
#[IsGranted('ROLE_ADMIN')]
#[Route('/admin')]   // préfixe : toutes les routes ci-dessous commencent par /admin
final class AdminController extends AbstractController
{
    // Liste de tous les utilisateurs
    #[Route('/users', name: 'admin_users', methods: ['GET'])]
    public function users(UserRepository $userRepository): Response
    {
        return $this->render('admin/users.html.twig', [
            'users' => $userRepository->findBy([], ['id' => 'ASC']),
        ]);
    }

    // Changer le rôle : user -> admin, ou admin -> user
    #[Route('/users/{id}/role', name: 'admin_user_role', methods: ['POST'])]
    public function toggleRole(User $user, Request $request, EntityManagerInterface $em): Response
    {
        // Le jeton CSRF prouve que le formulaire vient bien de notre site
        if (!$this->isCsrfTokenValid('role' . $user->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton invalide.');
        }

        // On empêche l'admin de se retirer ses propres droits (sinon plus personne ne peut gérer le site)
        if ($user === $this->getUser()) {
            $this->addFlash('warning', 'Vous ne pouvez pas changer votre propre rôle.');

            return $this->redirectToRoute('admin_users');
        }

        if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            $user->setRoles(['ROLE_USER']);
            $this->addFlash('success', $user->getEmail() . ' est maintenant un simple utilisateur.');
        } else {
            $user->setRoles(['ROLE_ADMIN']);
            $this->addFlash('success', $user->getEmail() . ' est maintenant administrateur.');
        }

        $em->flush();   // enregistre le changement dans la base

        return $this->redirectToRoute('admin_users');
    }

    // Supprimer un utilisateur
    #[Route('/users/{id}/delete', name: 'admin_user_delete', methods: ['POST'])]
    public function delete(User $user, Request $request, EntityManagerInterface $em): Response
    {
        // Même nom de jeton que le bouton commun templates/_crud/_delete.html.twig
        if (!$this->isCsrfTokenValid('delete' . $user->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton invalide.');
        }

        if ($user === $this->getUser()) {
            $this->addFlash('warning', 'Vous ne pouvez pas supprimer votre propre compte.');

            return $this->redirectToRoute('admin_users');
        }

        $em->remove($user);
        $em->flush();
        $this->addFlash('success', 'Utilisateur supprimé.');

        return $this->redirectToRoute('admin_users');
    }
}
