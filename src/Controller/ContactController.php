<?php

namespace App\Controller;

use App\Form\ContactType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Attribute\Route;

final class ContactController extends AbstractController
{
    #[Route('/contact', name: 'app_contact')]
    public function index(
        Request $request,
        MailerInterface $mailer
    ): Response {
        $form = $this->createForm(ContactType::class);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            $email = (new Email())
                ->from('mouadaima02@gmail.com')
                ->to($data['recipient'])
                ->replyTo($data['email'])
                ->subject($data['subject'])
                ->text(
                    "Nom : " . $data['name'] . "\n" .
                    "E-mail : " . $data['email'] . "\n\n" .
                    "Message :\n" . $data['message']
                );

            $mailer->send($email);

            $this->addFlash(
                'success',
                'Votre message a été envoyé avec succès.'
            );

            return $this->redirectToRoute('app_contact');
        }

        return $this->render('contact/index.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}
