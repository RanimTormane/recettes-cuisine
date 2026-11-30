<?php

namespace App\Controller;

use App\Entity\Menu;
use App\Repository\MenuRepository;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\PositiveOrZero;

// Projet 5 : actions demandées pour Menu → addM, editAll, delete
class MenuController extends AbstractController
{
    // Valeurs proposées pour le champ "type"
    public const TYPES = ['Entrée', 'Plat', 'Dessert', 'Boisson'];

    // Symfony fournit l'EntityManager : c'est lui qui écrit dans la base
    public function __construct(private EntityManagerInterface $em)
    {
    }

    // Liste des menus, avec recherche par titre et filtre par type
    #[Route('/menu/', name: 'app_menu_index')]
    public function index(Request $request, MenuRepository $menuRepository): Response
    {
        $q = trim((string) $request->query->get('q', ''));
        $type = (string) $request->query->get('type', '');

        return $this->render('menu/index.html.twig', [
            'menus' => $menuRepository->search($q, $type),
            'types' => self::TYPES,
            'q' => $q,
            'type' => $type,
        ]);
    }

    // Ajouter un menu
    #[Route('/menu/add', name: 'app_menu_add', methods: ['GET', 'POST'])]
    public function addM(Request $request): Response
    {
        $menu = new Menu();

        return $this->submit($request, $this->menuForm($menu), $menu, 'menu/new.html.twig');
    }

    // Afficher un menu et ses ingrédients
    #[Route('/menu/{id}', name: 'app_menu_show', requirements: ['id' => '\d+'])]
    public function show(int $id): Response
    {
        return $this->render('menu/show.html.twig', ['menu' => $this->find($id)]);
    }

    // Modifier tous les champs d'un menu
    #[Route('/menu/{id}/edit', name: 'app_menu_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function editAll(Request $request, int $id): Response
    {
        $menu = $this->find($id);

        return $this->submit($request, $this->menuForm($menu), $menu, 'menu/edit.html.twig', ['menu' => $menu]);
    }

    // Supprimer un menu (POST + jeton CSRF)
    #[Route('/menu/{id}/delete', name: 'app_menu_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, int $id): Response
    {
        $menu = $this->find($id);

        if ($this->isCsrfTokenValid('delete'.$id, (string) $request->request->get('_token'))) {
            try {
                $this->em->remove($menu);
                $this->em->flush();
                $this->addFlash('success', 'Menu supprimé.');
            } catch (ForeignKeyConstraintViolationException) {
                // Le menu contient encore des ingrédients
                $this->addFlash('danger', 'Suppression impossible : ce menu contient encore des ingrédients.');
            }
        }

        return $this->redirectToRoute('app_menu_index');
    }

    // ===== Outils =====

    // Cherche un menu par son id, sinon erreur 404
    private function find(int $id): Menu
    {
        return $this->em->find(Menu::class, $id) ?? throw $this->createNotFoundException('Menu introuvable.');
    }

    // Formulaire de menu : les champs correspondent aux propriétés de l'entité Menu
    private function menuForm(Menu $menu): FormInterface
    {
        return $this->createFormBuilder($menu)
            ->add('titre', TextType::class, [
                'label' => 'Titre',
                'empty_data' => '',
                'constraints' => [new NotBlank(message: 'Le titre est obligatoire.')],
            ])
            ->add('type', ChoiceType::class, [
                'label' => 'Type',
                'choices' => array_combine(self::TYPES, self::TYPES),
                'placeholder' => 'Choisir un type',
                'constraints' => [new NotBlank(message: 'Choisissez un type.')],
            ])
            ->add('nbrCalories', IntegerType::class, [
                'label' => 'Nombre de calories',
                'constraints' => [new NotNull(message: 'Indiquez le nombre de calories.'), new PositiveOrZero()],
            ])
            ->add('price', NumberType::class, [
                'label' => 'Prix',
                'input' => 'string',   // decimal → chaîne
                'scale' => 2,
                'html5' => true,
                'attr' => ['step' => '0.01', 'min' => 0],
                'constraints' => [new NotBlank(message: 'Indiquez le prix.'), new PositiveOrZero()],
            ])
            ->add('image', UrlType::class, [
                'label' => "Image (lien vers l'image)",
                'required' => false,
                'default_protocol' => 'https',
                'attr' => ['placeholder' => 'https://...'],
            ])
            ->getForm();
    }

    // Traite le formulaire : si valide, INSERT (ou UPDATE) dans la base, puis redirection
    private function submit(Request $request, FormInterface $form, Menu $menu, string $template, array $params = []): Response
    {
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($menu);   // "suis cet objet" (sans effet s'il vient déjà de la base)
            $this->em->flush();          // exécute vraiment le INSERT / UPDATE SQL
            $this->addFlash('success', 'Menu enregistré.');

            return $this->redirectToRoute('app_menu_index');
        }

        return $this->render($template, ['form' => $form] + $params);
    }
}
