<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;


class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function home(): Response

    {
        $sitename = 'WebLearning';
        $message = 'Découvrez nos formations en ligne.';

        return $this->render('home/index.html.twig',['sitename'=>$sitename,'message'=>$message]);
    }
}
