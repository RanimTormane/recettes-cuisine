<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,  // l'outil qui hache les mots de passe
        EntityManagerInterface $em,                    // l'outil qui écrit dans la base
        Security $security,                            // l'outil qui connecte l'utilisateur
    ): Response {
        // Déjà connecté ? Pas besoin de créer un compte.
        if ($this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        $user = new User();

        $form = $this->createFormBuilder($user)
            ->add('email', EmailType::class, [
                'label' => 'Email',
                'empty_data' => '',
                'constraints' => [
                    new NotBlank(message: "L'email est obligatoire."),
                    new Email(message: "Cet email n'est pas valide."),
                ],
            ])
            // Le mot de passe tapé deux fois (pour éviter les fautes de frappe).
            // 'mapped' => false : il n'est PAS copié tel quel dans l'entité,
            // car on veut d'abord le hacher nous-mêmes (voir plus bas).
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'mapped' => false,
                'first_options' => ['label' => 'Mot de passe'],
                'second_options' => ['label' => 'Confirmer le mot de passe'],
                'invalid_message' => 'Les deux mots de passe ne sont pas identiques.',
                'constraints' => [
                    new NotBlank(message: 'Choisissez un mot de passe.'),
                    new Length(min: 6, minMessage: 'Le mot de passe doit faire au moins {{ limit }} caractères.', max: 4096),
                ],
            ])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // 1) On récupère le mot de passe tapé (en clair)
            $plainPassword = $form->get('plainPassword')->getData();

            // 2) On le hache : "secret123" devient "$2y$13$Kx9...". Impossible de revenir en arrière.
            $user->setPassword($passwordHasher->hashPassword($user, $plainPassword));

            // 3) Tout nouveau compte est un simple utilisateur.
            //    (Seul un admin peut ensuite le passer en ROLE_ADMIN, depuis /admin/users)
            $user->setRoles(['ROLE_USER']);

            // 4) On enregistre l'utilisateur dans la table "user"
            $em->persist($user);
            $em->flush();

            // 5) On le connecte directement, sans repasser par /login
            $security->login($user, 'form_login', 'main');

            $this->addFlash('success', 'Bienvenue ! Votre compte a été créé.');

            return $this->redirectToRoute('app_espace');
        }

        return $this->render('security/register.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}
