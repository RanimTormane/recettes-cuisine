<?php

namespace App\Controller;

use App\Entity\Menu;
use App\Entity\Category;
//L'EntityManager est l'outil de Doctrine qui parle à la base de données (lire, ajouter, modifier, supprimer).
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    //app_home : c'est le nom de la route (pour générer l'URL dans les liens)
    public function index(EntityManagerInterface $em): Response
    {
        // les 6 derniers menus ajoutés (du plus récent au plus ancien)
        //entity manager :manupulation des donneer insert update delete select
        $derniersMenus = $em->getRepository(Menu::class)->findBy([], ['id' => 'DESC'], 6);

        return $this->render('home/index.html.twig', [
           
            'menus' => $derniersMenus,
    'categories' => $em->getRepository(Category::class)->findAll(),
    'category' => null
        ]);
    }
}
