<?php

declare(strict_types=1);

namespace App\Tests\Controller\Admin;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class AdminControllerTest extends WebTestCase
{
    public static function dashboardReaders(): iterable
    {
        yield 'user' => ['ROLE_USER'];
        yield 'editor' => ['ROLE_EDITOR'];
    }

    /** @dataProvider dashboardReaders */
    public function testAdminPageAccessibleToLoggedInUser(string $role): void
    {
        $client = static::createClient();
        $client->disableReboot();
        $container = static::getContainer();

        $user = new User();
        $user->setUsername('admin_' . uniqid());
        $user->setEmail('admin_' . uniqid() . '@example.com');
        $user->setPassword('fakehashedpassword');
        $user->setRoles([$role]);

        $entityManager = $container->get('doctrine')->getManager();
        $db = $entityManager->getConnection();
        $db->beginTransaction();
        try {
            $entityManager->persist($user);
            $entityManager->flush();
            $client->loginUser($user);
            $client->enableProfiler();
            $page = $client->request('GET', '/admin/');
            $this->assertResponseIsSuccessful();
            $this->assertSelectorExists('body');
            self::assertStringContainsString('Émissions à finaliser', $page->filter('.dashboard-left-column')->text());
            self::assertCount(1, $page->filter('.dashboard-right-column #changelog'));
            self::assertStringNotContainsString('Semaines en attente de validation', $page->filter('body')->text());
            $queries = $client->getProfile()->getCollector('db')->getQueries();
            self::assertNotEmpty($queries);
            foreach ($queries as $connection) {
                self::assertDoesNotMatchRegularExpression('/\b(grid_week_validation|diffusion_draft|programmation_rule_slot)\b/i',
                    implode("\n", array_column($connection, 'sql')));
            }
            $client->request('POST', '/admin/grille/2099-08-04/publish', ['returnTo' => 'dashboard']);
            self::assertResponseRedirects('/access-denied');
        } finally {
            $db->rollBack();
        }
    }
}
