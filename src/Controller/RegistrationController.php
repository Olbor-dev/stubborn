<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register')]
    public function register(
        Request $request,
        UserPasswordHasherInterface $userPasswordHasher,
        EntityManagerInterface $entityManager,
        MailerInterface $mailer
    ): Response
    {
        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string $plainPassword */
            $plainPassword = $form->get('plainPassword')->getData();

            // encode the plain password
            $user->setPassword($userPasswordHasher->hashPassword($user, $plainPassword));

            // Génère token email
            $token = bin2hex(random_bytes(32));
            $user->setEmailToken($token);
            $user->setIsVerified(false);            

            $entityManager->persist($user);
            $entityManager->flush();

            // Envoi mail
            $email = (new TemplatedEmail())
                ->from('no-reply@tonsite.fr')
                ->to($user->getEmail())
                ->subject('Confirme ton compte')
                ->htmlTemplate('emails/confirm.html.twig')
                ->context([
                    'token' => $token,
                ]);
            
            $mailer->send($email);

            $this->addFlash(
                'success',
                'Un email de confirmation vous a été envoyé. Votre compte sera actif après validation du lien.'
            );

            return $this->redirectToRoute('app_home');
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form,
        ]);
    }
    #[Route('/verify/{token}', name: 'verify_email')]
    public function verify(string $token, EntityManagerInterface $em): Response
    {
        $user = $em->getRepository(User::class)->findOneBy(['emailToken' => $token]);

        if (!$user) {
            throw $this->createNotFoundException();
        }

        $user->setIsVerified(true);
        $user->setEmailToken(null);
        $em->flush();

        $this->addFlash('success', 'Compte activé.');

        return $this->redirectToRoute('app_login');
    }
}
