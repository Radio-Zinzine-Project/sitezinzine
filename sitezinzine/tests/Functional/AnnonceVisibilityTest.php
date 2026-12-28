<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Annonce;
use App\Tests\Support\FunctionalTestCase;

final class AnnonceVisibilityTest extends FunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Keep list assertions independent of unrelated rows and pagination.
        $this->entityManager->createQuery('DELETE FROM App\Entity\Annonce')->execute();
    }

    /** @dataProvider publicStates */
    public function testPublicListAndDetailAgree(
        ?bool $valid,
        ?bool $deleted,
        string $start,
        string $end,
        bool $visible,
    ): void {
        $paris = new \DateTimeZone('Europe/Paris');
        $day = new \DateTimeImmutable('today', $paris);
        $observed = $this->publicVisibility($this->createAnnonce($valid, $deleted, $start, $end));
        if ($day != new \DateTimeImmutable('today', $paris)) {
            self::markTestSkipped('La date du jour a changé pendant les requêtes.');
        }
        $this->assertVisibility($visible, $observed);
    }

    public static function publicStates(): iterable
    {
        yield 'future event' => [true, false, '+2 days', '+3 days', true];
        yield 'ongoing event' => [true, false, '-2 days', '+2 days', true];
        yield 'last day, end earlier today' => [true, false, '-2 days', 'earlier today', true];
        yield 'last day, end at midnight' => [true, false, '-2 days', '+0 days', true];
        yield 'ended yesterday' => [true, false, '-2 days', '-1 day', false];
        yield 'awaiting validation' => [false, false, '+2 days', '+3 days', false];
        yield 'unvalidated and deleted' => [false, true, '+2 days', '+3 days', false];
        yield 'null validity' => [null, false, '+2 days', '+3 days', false];
        yield 'null deletion flag' => [true, null, '+2 days', '+3 days', false];
    }

    public function testMissingAnnouncementReturnsNotFound(): void
    {
        $this->client->request('GET', '/annonce/2147483647');
        self::assertResponseStatusCodeSame(404);
    }

    public function testAnonymousSubmissionAwaitsModeration(): void
    {
        $page = $this->client->request('GET', '/annonce/create');
        self::assertResponseIsSuccessful();
        $today = new \DateTimeImmutable('today');
        $presentation = '<p>Présentation <strong>'.$this->marker.'</strong> &amp; programme.</p>';
        $form = $page->selectButton('Soumettre l’annonce')->form([
            'annonce[titre]' => $this->marker,
            'annonce[organisateur]' => 'Organisation test',
            'annonce[type]' => 'Concert',
            'annonce[ville]' => 'Forcalquier',
            'annonce[departement]' => '04',
            'annonce[adresse]' => '1 rue du Test',
            'annonce[dateDebut]' => $today->modify('+2 days')->format('Y-m-d'),
            'annonce[dateFin]' => $today->modify('+3 days')->format('Y-m-d'),
            'annonce[horaire]' => '10h',
            'annonce[prix]' => 'Gratuit',
            'annonce[presentation]' => $presentation,
            'annonce[contact]' => $this->marker.'@example.test',
        ]);
        $this->client->submit($form);
        self::assertResponseRedirects('/annonce/');

        $this->entityManager->clear();
        $annonce = $this->entityManager->getRepository(Annonce::class)->findOneBy(['titre' => $this->marker]);
        self::assertInstanceOf(Annonce::class, $annonce);
        self::assertFalse($annonce->isValid());
        self::assertFalse($annonce->isSoftDelete());
        self::assertSame($presentation, $annonce->getPresentation());

        $public = $this->publicVisibility($annonce);
        $this->client->loginUser($this->createUser('ROLE_EDITOR'));
        $this->assertAdminDetail($annonce);
        $this->assertVisibility(false, $public);
    }

    /** @dataProvider withdrawalActions */
    public function testVisibilityAfterValidationAndWithdrawal(string $method, string $suffix): void
    {
        $annonce = $this->createAnnonce(false, false);
        $annonce->setPresentation('<p>Présentation <strong>'.$annonce->getTitre().'</strong>'
            .' <a href="/archives?theme=recits&amp;annee=2026" title="Programme fictif">Programme</a>.</p>');
        $this->entityManager->flush();
        $this->client->loginUser($this->createUser('ROLE_EDITOR'));
        $adminUrl = '/admin/annonce/'.$annonce->getId();
        $this->client->request('POST', $adminUrl.'/valid', [
            '_token' => $this->csrfToken('valid_annonce_'.$annonce->getId()),
        ]);
        self::assertResponseRedirects('/admin/annonce/');
        $this->assertPublicVisibility($annonce, true);
        self::assertSelectorTextContains('.richtext p > strong', $annonce->getTitre());
        self::assertSelectorExists('.richtext p > a[href="/archives?theme=recits&annee=2026"][title="Programme fictif"]');

        $action = $method === 'DELETE' ? 'delete' : 'unvalid';
        $this->client->request($method, $adminUrl.$suffix, [
            '_token' => $this->csrfToken($action.'_annonce_'.$annonce->getId()),
        ]);
        self::assertResponseRedirects('/admin/annonce/');
        $this->assertPublicVisibility($annonce, false);
    }

    public static function withdrawalActions(): iterable
    {
        yield 'devalidation' => ['POST', '/unvalid'];
        yield 'logical deletion' => ['DELETE', ''];
    }

    /** @dataProvider publicProfiles */
    public function testPublicDetailHasNoRoleBypass(?string $role): void
    {
        $annonce = $this->createAnnonce(false, false);
        if ($role !== null) {
            $this->client->loginUser($this->createUser($role));
        }

        self::assertSame([404, []], $this->publicDetail($annonce));
    }

    public static function publicProfiles(): iterable
    {
        yield 'anonymous' => [null];
        foreach (['ROLE_USER', 'ROLE_EDITOR', 'ROLE_ADMIN', 'ROLE_SUPER_ADMIN'] as $role) {
            yield $role => [$role];
        }
    }

    public function testEditorRetainsAdministrativeAccess(): void
    {
        $pending = $this->createAnnonce(false, false);
        $deleted = $this->createAnnonce(true, true);
        $expired = $this->createAnnonce(true, false, '-3 days', '-1 day');
        $this->client->loginUser($this->createUser('ROLE_EDITOR'));

        $this->assertAdminDetail($pending);
        $this->client->request('GET', '/admin/annonce/'.$pending->getId().'/edit');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form [name="annonce[titre]"][value="'.$pending->getTitre().'"]');
        $this->assertAdminDetail($deleted);
        $this->assertAdminDetail($expired);

        $this->client->request('GET', '/admin/annonce/');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('a[href="/admin/annonce/'.$pending->getId().'"]');
        self::assertSelectorNotExists('a[href="/admin/annonce/'.$deleted->getId().'"]');
        self::assertStringNotContainsString($deleted->getTitre(), (string) $this->client->getResponse()->getContent());
    }

    private function assertAdminDetail(Annonce $annonce): void
    {
        $this->client->request('GET', '/admin/annonce/'.$annonce->getId());
        self::assertResponseIsSuccessful();
        self::assertStringContainsString($annonce->getTitre(), (string) $this->client->getResponse()->getContent());
    }

    private function createAnnonce(
        ?bool $valid,
        ?bool $deleted,
        string $start = '+2 days',
        string $end = '+3 days',
    ): Annonce {
        $title = $this->marker.bin2hex(random_bytes(4));
        $now = new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris'));
        $today = $now->setTime(0, 0);
        $dateFin = $end === 'earlier today'
            ? ($now > $today->modify('+1 second') ? $today->modify('+1 second') : $today)
            : $today->modify($end);
        $annonce = (new Annonce())
            ->setTitre($title)->setPresentation('Présentation '.$title)->setContact($title.'@example.test')
            ->setOrganisateur('Organisation test')->setType('Concert')->setVille('Forcalquier')
            ->setDepartement('04')->setAdresse('1 rue du Test')->setHoraire('10h')->setPrix('Gratuit')
            ->setDateDebut(\DateTime::createFromImmutable($today->modify($start)))
            ->setDateFin(\DateTime::createFromImmutable($dateFin))
            ->setUpdateAt(\DateTime::createFromImmutable($now))->setValid($valid)->setSoftDelete($deleted);
        $this->entityManager->persist($annonce);
        $this->entityManager->flush();

        return $annonce;
    }

    private function assertPublicVisibility(Annonce $annonce, bool $visible): void
    {
        $this->assertVisibility($visible, $this->publicVisibility($annonce));
    }

    private function assertVisibility(bool $visible, array $observed): void
    {
        self::assertSame([
            'list has link' => $visible,
            'list has title' => $visible,
            'detail status and markers' => $visible ? [200, ['title', 'presentation', 'contact']] : [404, []],
        ], $observed);
    }

    private function publicVisibility(Annonce $annonce): array
    {
        $list = $this->client->request('GET', '/annonce/');
        self::assertResponseIsSuccessful();
        return [
            'list has link' => $list->filter('a[href="/annonce/'.$annonce->getId().'"]')->count() > 0,
            'list has title' => str_contains((string) $this->client->getResponse()->getContent(), $annonce->getTitre()),
            'detail status and markers' => $this->publicDetail($annonce),
        ];
    }

    private function publicDetail(Annonce $annonce): array
    {
        $this->client->request('GET', '/annonce/'.$annonce->getId());
        $response = $this->client->getResponse();
        $content = (string) $response->getContent();
        $markers = ['title' => $annonce->getTitre(), 'presentation' => $annonce->getPresentation(),
                    'contact' => $annonce->getContact()];

        return [$response->getStatusCode(), array_keys(array_filter(
            $markers,
            static fn (string $marker): bool => str_contains($content, $marker),
        ))];
    }
}
