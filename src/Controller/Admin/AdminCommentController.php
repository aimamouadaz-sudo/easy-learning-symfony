<?php

namespace App\Controller\Admin;

use App\Entity\Comment;
use App\Repository\CommentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/comments')]
final class AdminCommentController extends AbstractController
{
    #[Route('', name: 'app_admin_comment_index', methods: ['GET'])]
    public function index(
        Request $request,
        CommentRepository $commentRepository
    ): Response {
        $page = max(1, $request->query->getInt('page', 1));
        $limit = 10;

        $totalComments = $commentRepository->count([]);
        $totalPages = max(1, (int) ceil($totalComments / $limit));

        if ($page > $totalPages) {
            return $this->redirectToRoute(
                'app_admin_comment_index',
                ['page' => $totalPages]
            );
        }

        $comments = $commentRepository->createQueryBuilder('c')
            ->leftJoin('c.user', 'u')
            ->addSelect('u')
            ->leftJoin('c.course', 'course')
            ->addSelect('course')
            ->orderBy('c.createdAt', 'DESC')
            ->addOrderBy('c.id', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return $this->render('admin/comment/index.html.twig', [
            'comments' => $comments,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalComments' => $totalComments,
        ]);
    }

    #[Route(
        '/{id}/toggle-status',
        name: 'app_admin_comment_toggle_status',
        methods: ['POST']
    )]
    public function toggleStatus(
        Comment $comment,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid(
            'comment-status-' . $comment->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Token CSRF invalide.'
            );
        }

        if ($comment->isActive()) {
            $comment->setIsActive(false);
            $comment->setModerationMessage(
                'Votre commentaire a été désactivé par l’administrateur. '
                . 'Veuillez reformuler votre contenu, puis contacter '
                . 'l’administrateur pour demander sa réactivation.'
            );

            $message = 'Le commentaire a été désactivé. '
                . 'Un message de modération a été enregistré.';
        } else {
            $comment->setIsActive(true);
            $comment->setModerationMessage(null);

            $message = 'Le commentaire a été réactivé.';
        }

        $entityManager->flush();

        $this->addFlash('success', $message);

        return $this->redirectToRoute('app_admin_comment_index', [
            'page' => max(1, $request->query->getInt('page', 1)),
        ]);
    }
}
