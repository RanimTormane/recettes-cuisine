<?php

namespace App\Controller;

use App\Repository\MenuRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(MenuRepository $menuRepository): Response
    {
        return $this->render('home/index.html.twig', [
            // Les 6 derniers menus ajoutés
            'menus' => $menuRepository->findBy([], ['id' => 'DESC'], 6),
            'types' => MenuController::TYPES,
        ]);
    }
}
