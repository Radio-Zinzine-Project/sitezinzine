<?php

declare(strict_types=1);

namespace App\Tests\Twig;

use App\Entity\User;
use App\Tests\Support\TwigHtmlReference;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Mime\BodyRendererInterface;

final class EmailTemplatesTest extends KernelTestCase
{
    /** @dataProvider verificationTemplates */
    public function testVerificationEmailRendersTheSignedDestinationAndTranslatedExpiry(string $template, string $path, string $label, string $reference): void
    {
        $url = 'https://radio.example.test'.$path.'?id=42&expires=1795539600&signature=abc123';
        $page = $this->render($template, [
            'signedUrl' => $url,
            'expiresAtMessageKey' => '%count% hour|%count% hours',
            'expiresAtMessageData' => ['%count%' => 2],
        ], $reference);

        self::assertCount(1, $page->filter('a'));
        self::assertSame($url, $page->filter('a')->attr('href'));
        self::assertSame($label, $page->filter('a')->text());
        self::assertStringContainsString('Ce lien expirera dans 2 heures.', $page->text());
        self::assertStringNotContainsString('%count%', $page->text());
    }

    public static function verificationTemplates(): iterable
    {
        yield 'inscription' => ['registration/confirmation_email.html.twig', '/verify/email', 'Confirmer mon adresse e-mail', 'courriel-inscription'];
        yield 'changement d’adresse' => ['admin/profile/confirm_new_email.html.twig', '/profil/verify-email', 'Confirmer ma nouvelle adresse e-mail', 'courriel-changement-adresse'];
    }

    public function testPasswordResetEscapesTheDisplayNameAndRendersTheResetLink(): void
    {
        $name = 'Élodie <em>Équipe & studio</em>';
        $url = 'https://radio.example.test/reset-password/fixture-token?from=mail&step=1';
        $page = $this->render('security/reset_password_email.html.twig', [
            'user' => (new User())->setUsername('ut-twig')->setPseudo($name),
            'resetUrl' => $url,
            // ResetPasswordController creates this value in PHP's default timezone.
            'expiresAt' => new \DateTimeImmutable('2026-11-24 18:15:00'),
        ], 'courriel-reinitialisation');

        self::assertSame("Bonjour $name,", $page->filter('p')->first()->text());
        self::assertCount(0, $page->filter('p em'));
        self::assertCount(1, $page->filter('a'));
        self::assertSame($url, $page->filter('a')->attr('href'));
        self::assertSame($url, $page->filter('a')->text());
        self::assertStringContainsString('24/11/2026 18:15', $page->text());
        self::assertStringContainsString('réinitialiser votre mot de passe', $page->text());
    }

    private function render(string $template, array $context, string $reference): Crawler
    {
        self::bootKernel(['debug' => false]);
        $container = self::getContainer();
        $email = (new TemplatedEmail())->htmlTemplate($template)->context($context)->locale('fr');
        $container->get(BodyRendererInterface::class)->render($email);
        $html = $email->getHtmlBody();

        self::assertNotNull($html);
        self::assertDoesNotMatchRegularExpression('/\{\{|\{%/', $html);

        TwigHtmlReference::check($reference, $html);

        return new Crawler($html);
    }
}
