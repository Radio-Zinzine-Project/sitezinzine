<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Page;
use App\Tests\Support\FunctionalTestCase;

final class EditorialPageWorkflowTest extends FunctionalTestCase
{
    public function testCreationFormRendersRichContentTextarea(): void
    {
        $this->client->loginUser($this->createUser('ROLE_EDITOR'));
        $this->client->request('GET', '/admin/page/create');

        self::assertSame(200, $this->client->getResponse()->getStatusCode(), 'Le formulaire de création doit pouvoir être rendu.');
        self::assertSelectorExists('form[name="page"] textarea[name="page[content]"]');
    }

    public function testRichContentSurvivesCreationEditingAndPublicRendering(): void
    {
        $this->client->loginUser($this->createUser('ROLE_EDITOR'));

        // Réserver le slug public dans la transaction du test, même avec des fixtures préchargées.
        $existing = $this->entityManager->getRepository(Page::class)->findOneBy(['slug' => 'don']);
        if ($existing !== null) {
            $existing->setSlug($this->marker.'-don');
            $this->entityManager->flush();
        }

        $initial = '<h2>Écoutes fictives</h2><p>Un <strong>programme</strong> &amp; des archives.</p>';
        // Tester le POST indépendamment du rendu GET, avec le jeton Symfony de même origine.
        $this->client->request('POST', '/admin/page/create', ['page' => [
            'slug' => 'don',
            'title' => $this->marker,
            'content' => $initial,
            '_token' => $this->csrfToken('submit'),
        ]], server: ['HTTP_SEC_FETCH_SITE' => 'same-origin']);
        self::assertResponseRedirects('/admin/page/');

        $this->entityManager->clear();
        $page = $this->entityManager->getRepository(Page::class)->findOneBy(['slug' => 'don']);
        self::assertInstanceOf(Page::class, $page);
        self::assertSame($this->marker, $page->getTitle());
        self::assertSame($initial, $page->getContent());
        $id = $page->getId();
        $editUrl = '/admin/page/'.$id.'/edit';

        $edition = $this->client->request('GET', $editUrl);
        self::assertResponseIsSuccessful();
        $form = $edition->filter('form[name="page"]')->form();
        self::assertSame($initial, $form->get('page[content]')->getValue());

        $updated = '<h2>Archives mises à jour</h2>'
            .'<table><thead><tr><th scope="col">Émission</th></tr></thead><tbody><tr><td>Reportage</td></tr></tbody></table>'
            .'<audio controls preload="none"><source src="/medias/son-synthetique.mp3" type="audio/mpeg"></audio>';
        $form['page[content]'] = $updated;
        $this->client->submit($form);
        self::assertResponseRedirects('/admin/page/');

        $this->entityManager->clear();
        $stored = $this->entityManager->find(Page::class, $id);
        self::assertInstanceOf(Page::class, $stored);
        self::assertSame('don', $stored->getSlug());
        self::assertSame($updated, $stored->getContent());

        $this->client->request('GET', '/don');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.page-content h2', 'Archives mises à jour');
        self::assertSelectorTextContains('.page-content table thead th[scope="col"]', 'Émission');
        self::assertSelectorTextContains('.page-content table tbody td', 'Reportage');
        self::assertSelectorExists('.page-content audio[controls][preload="none"]'
            .' > source[src="/medias/son-synthetique.mp3"][type="audio/mpeg"]');
    }

    public function testBlankTitleReturnsTheEditFormWithoutOverwritingRichContent(): void
    {
        $this->client->loginUser($this->createUser('ROLE_EDITOR'));
        $initial = '<p>Version <strong>enregistrée</strong>.</p>';
        $page = (new Page())->setSlug($this->marker)->setTitle($this->marker)->setContent($initial);
        $this->entityManager->persist($page);
        $this->entityManager->flush();
        $id = $page->getId();

        $edition = $this->client->request('GET', '/admin/page/'.$id.'/edit');
        self::assertResponseIsSuccessful();
        $invalid = '<p>Version provisoire <em>non enregistrée</em>.</p>';
        $rejected = $this->client->submit($edition->filter('form[name="page"]')->form([
            'page[title]' => '',
            'page[content]' => $invalid,
        ]));

        $this->entityManager->clear();
        $stored = $this->entityManager->find(Page::class, $id);
        self::assertInstanceOf(Page::class, $stored);
        self::assertSame($this->marker, $stored->getTitle());
        self::assertSame($initial, $stored->getContent());
        self::assertContains($this->client->getResponse()->getStatusCode(), [200, 422]);
        self::assertSelectorExists('.form-errors[role="alert"]');
        self::assertSame($invalid, $rejected->filter('form[name="page"]')->form()->get('page[content]')->getValue());
    }
}
