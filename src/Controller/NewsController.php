<?php

namespace App\Controller;

use App\Entity\News;
use App\Form\NewsType;
use App\Repository\NewsRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

class NewsController extends AbstractController
{
    #[Route('/news', name: 'app_news_index', methods: ['GET'])]
    public function index(
        Request $request,
        NewsRepository $newsRepository
    ): Response {
        $page = max(1, $request->query->getInt('page', 1));
        $limit = 6;

        $totalNews = $newsRepository->count([]);

        $totalPages = max(1, (int) ceil($totalNews / $limit));

        if ($page > $totalPages) {
            $page = $totalPages;
        }

        $news = $newsRepository->findBy(
            [],
            ['createdAt' => 'DESC'],
            $limit,
            ($page - 1) * $limit
        );

        return $this->render('news/index.html.twig', [
            'news' => $news,
            'currentPage' => $page,
            'totalPages' => $totalPages,
        ]);
    }

    #[Route('/news/new', name: 'app_news_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger
    ): Response {
        $item = new News();
        $form = $this->createForm(NewsType::class, $item);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $item->setCreatedAt(new \DateTimeImmutable());
            $item->setSlug(
                $slugger->slug($item->getName())->lower()
            );

            $entityManager->persist($item);
            $entityManager->flush();

            $this->addFlash(
                'success',
                'L’actualité a été créée avec succès.'
            );

            return $this->redirectToRoute('app_news_index');
        }

        return $this->render('news/new.html.twig', [
            'form' => $form,
        ]);
    }
}
