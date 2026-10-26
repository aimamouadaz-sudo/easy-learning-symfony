<?php

namespace App\Controller\Admin;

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

#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/news')]
final class AdminNewsController extends AbstractController
{
    #[Route('', name: 'app_admin_news_index', methods: ['GET'])]
    public function index(
        Request $request,
        NewsRepository $newsRepository
    ): Response {
        $page = max(1, $request->query->getInt('page', 1));
        $limit = 10;

        $totalNews = $newsRepository->count([]);
        $totalPages = max(1, (int) ceil($totalNews / $limit));

        if ($page > $totalPages) {
            return $this->redirectToRoute(
                'app_admin_news_index',
                ['page' => $totalPages]
            );
        }

        $news = $newsRepository->findBy(
            [],
            ['createdAt' => 'DESC'],
            $limit,
            ($page - 1) * $limit
        );

        return $this->render('admin/news/index.html.twig', [
            'news' => $news,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalNews' => $totalNews,
        ]);
    }

    #[Route('/new', name: 'app_admin_news_new', methods: ['GET', 'POST'])]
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

            $this->addFlash('success', 'L’actualité a été créée avec succès.');

            return $this->redirectToRoute('app_admin_news_index');
        }

        return $this->render('admin/news/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route(
        '/{id}/edit',
        name: 'app_admin_news_edit',
        methods: ['GET', 'POST']
    )]
    public function edit(
        News $item,
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger
    ): Response {
        $form = $this->createForm(NewsType::class, $item);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $item->setSlug(
                $slugger->slug($item->getName())->lower()
            );
            $item->setUpdatedAt(new \DateTimeImmutable());

            $entityManager->flush();

            $this->addFlash('success', 'L’actualité a été modifiée avec succès.');

            return $this->redirectToRoute('app_admin_news_index');
        }

        return $this->render('admin/news/edit.html.twig', [
            'form' => $form,
            'item' => $item,
        ]);
    }

    #[Route(
        '/{id}/delete',
        name: 'app_admin_news_delete',
        methods: ['POST']
    )]
    public function delete(
        News $item,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid(
            'delete-news-' . $item->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Token CSRF invalide.'
            );
        }

        $entityManager->remove($item);
        $entityManager->flush();

        $this->addFlash('success', 'L’actualité a été supprimée.');

        return $this->redirectToRoute('app_admin_news_index');
    }
}
