<?php

declare(strict_types=1);

namespace App\Tests\Controller\Admin;

use App\Entity\Annonce;
use App\Tests\Support\FunctionalTestCase;
use Symfony\Component\Asset\Packages;
use Symfony\Component\DomCrawler\UriResolver;

class AnnonceAdminControllerTest extends FunctionalTestCase
{
    public function testIndexPageIsAccessible(): void
    {
        $user = $this->createUser('ROLE_ADMIN');

        $this->client->loginUser($user);

        $this->client->request('GET', '/admin/annonce/');

        $this->assertResponseIsSuccessful();
    }

    public function testCanEditAnnonce(): void
    {
        $user = $this->createUser('ROLE_EDITOR');
        $annonce = $this->createTestAnnonce(false);

        $annonceId = $annonce->getId();

        $this->client->loginUser($user);

        $crawler = $this->client->request(
            'GET',
            '/admin/annonce/' . $annonceId . '/edit'
        );

        $this->assertResponseIsSuccessful();

        $editor = $crawler->filter('form textarea[name="annonce[presentation]"]')
            ->closest('[data-controller~="tinymce"]');
        self::assertNotNull($editor);
        $css = static::getContainer()->get(Packages::class)->getUrl('build/annonce_show.css');
        self::assertSame(UriResolver::resolve($css, $crawler->getUri()), $editor->attr('data-tinymce-richtext-css-value'));
        self::assertSame('richtext', $editor->attr('data-tinymce-body-class-value'));
        self::assertSame('/admin/tinymce/upload', $editor->attr('data-tinymce-upload-url-value'));
        $hasBaseCss = $editor->getNode(0)->hasAttribute('data-tinymce-css-value');

        $presentation = '<p>Annonce révisée : <strong>écoutes</strong> &amp; <em>découvertes</em>.</p>';
        $form = $crawler->selectButton('Enregistrer')->form([
            'annonce[titre]' => 'Annonce modifiée',
            'annonce[presentation]' => $presentation,
            'annonce[valid]' => true,
            'annonce[dateDebut]' => (new \DateTime('+1 day'))->format('Y-m-d H:i'),
            'annonce[dateFin]' => (new \DateTime('+7 days'))->format('Y-m-d H:i'),
            'annonce[horaire]' => '10h-20h',
            'annonce[prix]' => '10€',
            'annonce[contact]' => 'nouvellemail@example.com',
            'annonce[type]' => 'Concert',
            'annonce[departement]' => '04',
            'annonce[ville]' => 'New York',
            'annonce[adresse]' => '123 Main St',
        ]);

        $this->client->submit($form);

        $this->assertResponseRedirects('/admin/annonce/');

        $this->entityManager->clear();

        $updatedAnnonce = $this->entityManager
            ->getRepository(Annonce::class)
            ->find($annonceId);

        $this->assertNotNull($updatedAnnonce);
        $this->assertSame('Annonce modifiée', $updatedAnnonce->getTitre());
        $this->assertSame(
            $presentation,
            $updatedAnnonce->getPresentation()
        );
        $this->assertSame('Concert', $updatedAnnonce->getType());
        $this->assertSame('New York', $updatedAnnonce->getVille());
        $this->assertSame('123 Main St', $updatedAnnonce->getAdresse());
        $this->assertSame('10h-20h', $updatedAnnonce->getHoraire());
        $this->assertSame('10€', $updatedAnnonce->getPrix());
        $this->assertSame(
            'nouvellemail@example.com',
            $updatedAnnonce->getContact()
        );
        $this->assertTrue($updatedAnnonce->isValid());

        $this->client->followRedirect();

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('.alert.alert-success');
        self::assertFalse($hasBaseCss, 'Le montage de la présentation ne doit pas transmettre data-tinymce-css-value.');
    }

    public function testCanValidateAnnonce(): void
    {
        $user = $this->createUser('ROLE_EDITOR');
        $annonce = $this->createTestAnnonce(false);

        $annonceId = $annonce->getId();

        $this->client->loginUser($user);

        $this->client->request(
            'POST',
            '/admin/annonce/' . $annonceId . '/valid',
            ['_token' => $this->csrfToken('valid_annonce_'.$annonceId)]
        );

        $this->assertResponseRedirects('/admin/annonce/');

        $this->entityManager->clear();

        $updatedAnnonce = $this->entityManager
            ->getRepository(Annonce::class)
            ->find($annonceId);

        $this->assertNotNull($updatedAnnonce);
        $this->assertTrue($updatedAnnonce->isValid());
    }

    public function testCanUnvalidateAnnonce(): void
    {
        $user = $this->createUser('ROLE_ADMIN');
        $annonce = $this->createTestAnnonce(true);

        $annonceId = $annonce->getId();

        $this->client->loginUser($user);

        $this->client->request(
            'POST',
            '/admin/annonce/' . $annonceId . '/unvalid',
            ['_token' => $this->csrfToken('unvalid_annonce_'.$annonceId)]
        );

        $this->assertResponseRedirects('/admin/annonce/');

        $this->entityManager->clear();

        $updatedAnnonce = $this->entityManager
            ->getRepository(Annonce::class)
            ->find($annonceId);

        $this->assertNotNull($updatedAnnonce);
        $this->assertFalse($updatedAnnonce->isValid());
    }

    public function testCanSoftDeleteAnnonce(): void
    {
        $user = $this->createUser('ROLE_SUPER_ADMIN');
        $annonce = $this->createTestAnnonce();

        $annonceId = $annonce->getId();

        $this->client->loginUser($user);

        $this->client->request(
            'DELETE',
            '/admin/annonce/' . $annonceId,
            ['_token' => $this->csrfToken('delete_annonce_'.$annonceId)]
        );

        $this->assertResponseRedirects('/admin/annonce/');

        $this->entityManager->clear();

        $deletedAnnonce = $this->entityManager
            ->getRepository(Annonce::class)
            ->find($annonceId);

        $this->assertNotNull($deletedAnnonce);
        $this->assertTrue($deletedAnnonce->isSoftDelete());
    }

    /** @dataProvider invalidModerationTokens */
    public function testModerationRequiresATokenForTheActionAndAnnouncement(
        string $action, string $method, string $suffix, bool $valid, string $scenario,
    ): void
    {
        $annonce = $this->createTestAnnonce($valid);
        $id = $annonce->getId();
        $this->client->loginUser($this->createUser('ROLE_EDITOR'));

        $parameters = match ($scenario) {
            'absent' => [],
            'invalid' => ['_token' => 'invalid-token'],
            'other announcement' => ['_token' => $this->csrfToken(
                $action.'_annonce_'.$this->createTestAnnonce($valid)->getId(),
            )],
            'other action' => ['_token' => $this->csrfToken(
                ($action === 'valid' ? 'unvalid' : 'valid').'_annonce_'.$id,
            )],
        };
        $this->client->request($method, '/admin/annonce/'.$id.$suffix, $parameters);
        self::assertResponseRedirects('/access-denied', 302);
        $this->assertPersistedState($id, $valid);
        self::assertSame([], $this->client->getSession()?->getFlashBag()->peek('success'));
    }

    public static function invalidModerationTokens(): iterable
    {
        foreach (self::moderationActions() as $action => $route) {
            foreach (['absent', 'invalid', 'other announcement', 'other action'] as $scenario) {
                yield "$action. $scenario" => [$action, ...$route, $scenario];
            }
        }
    }

    /** @dataProvider unauthorizedModerationRequests */
    public function testCsrfTokenDoesNotGrantModerationPermission(
        string $action, string $method, string $suffix, bool $valid, ?string $role,
    ): void {
        $id = $this->createTestAnnonce($valid)->getId();
        if ($role !== null) {
            $this->client->loginUser($this->createUser($role));
        }

        $this->client->request($method, '/admin/annonce/'.$id.$suffix, [
            '_token' => $this->csrfToken($action.'_annonce_'.$id),
        ]);
        self::assertResponseRedirects($role === null ? '/login' : '/access-denied');
        $this->assertPersistedState($id, $valid);
    }

    public static function unauthorizedModerationRequests(): iterable
    {
        foreach (self::moderationActions() as $action => $route) {
            yield "$action. anonymous" => [$action, ...$route, null];
            yield "$action. ROLE_USER" => [$action, ...$route, 'ROLE_USER'];
        }
    }

    /** @dataProvider renderedModerationForms */
    public function testCanSubmitRenderedModerationForm(
        bool $detail, string $suffix, bool $initialValid, bool $expectedValid, bool $expectedDeleted,
    ): void {
        $id = $this->createTestAnnonce($initialValid)->getId();
        $this->client->loginUser($this->createUser('ROLE_EDITOR'));

        $page = $this->client->request('GET', $detail ? '/admin/annonce/'.$id : '/admin/annonce/');
        self::assertResponseIsSuccessful();
        $form = $page->filter('form[action="/admin/annonce/'.$id.$suffix.'"]')->form();
        self::assertTrue($form->has('_token'));
        self::assertNotSame('', $form->get('_token')->getValue());

        $this->client->submit($form);
        self::assertResponseRedirects('/admin/annonce/');
        $this->assertPersistedState($id, $expectedValid, $expectedDeleted);
    }

    public static function renderedModerationForms(): iterable
    {
        yield 'validation from list' => [false, '/valid', false, true, false];
        yield 'devalidation from list' => [false, '/unvalid', true, false, false];
        yield 'deletion from list' => [false, '', true, true, true];
        yield 'deletion from detail' => [true, '', true, true, true];
    }

    private static function moderationActions(): array
    {
        return [
            'valid' => ['POST', '/valid', false],
            'unvalid' => ['POST', '/unvalid', true],
            'delete' => ['DELETE', '', true],
        ];
    }

    private function assertPersistedState(int $id, bool $valid, bool $deleted = false): void
    {
        $this->entityManager->clear();
        $stored = $this->entityManager->find(Annonce::class, $id);
        self::assertInstanceOf(Annonce::class, $stored);
        self::assertSame(
            ['valid' => $valid, 'softDelete' => $deleted],
            ['valid' => $stored->isValid(), 'softDelete' => $stored->isSoftDelete()],
        );
    }

    private function createTestAnnonce(bool $valid = true): Annonce
    {
        $annonce = new Annonce();
        $annonce->setTitre($this->marker.bin2hex(random_bytes(4)));
        $annonce->setPresentation('Description test');
        $annonce->setType('Concert');
        $annonce->setValid($valid);
        $annonce->setSoftDelete(false);
        $annonce->setUpdateAt(new \DateTime());
        $annonce->setDateDebut(new \DateTime('+1 day'));
        $annonce->setDateFin(new \DateTime('+7 days'));
        $annonce->setHoraire('9h-18h');
        $annonce->setPrix('Gratuit');
        $annonce->setContact('test@example.com');
        $annonce->setOrganisateur('Organisateur test');
        $annonce->setDepartement('75');
        $annonce->setVille('Paris');
        $annonce->setAdresse('1 rue du Test');

        $this->entityManager->persist($annonce);
        $this->entityManager->flush();

        return $annonce;
    }

}
