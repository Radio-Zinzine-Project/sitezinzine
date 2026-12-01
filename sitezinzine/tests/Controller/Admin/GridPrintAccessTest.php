<?php

declare(strict_types=1);

namespace App\Tests\Controller\Admin;

use App\Entity\User;
use Symfony\Bridge\Doctrine\Security\User\EntityUserProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class GridPrintAccessTest extends WebTestCase
{
    /** @dataProvider restrictedRequests */
    public function testPrintRouteRejectsRequestsWithoutTheAdminRole(string $suffix, ?string $role): void
    {
        $client = self::createClient(['debug' => false]);
        $container = self::getContainer();
        if ($role !== null) {
            $provider = $this->createMock(EntityUserProvider::class);
            $provider->method('supportsClass')->willReturn(true);
            $provider->method('refreshUser')->willReturnCallback(static fn (User $user): User => $user);
            $container->set('security.user.provider.concrete.app_user_provider', $provider);
            $client->loginUser((new User())->setUsername('print-test')->setPassword('synthetic')
                ->setVerified(true)->setApproved(true)->setRoles([$role]));
        }

        $connection = $container->get('doctrine')->getConnection();
        $client->request('GET', '/admin/grille/2026-11-24'.$suffix);

        self::assertResponseRedirects($role === null ? '/login' : '/access-denied');
        self::assertFalse($connection->isConnected());
    }

    public static function restrictedRequests(): iterable
    {
        foreach (['/print', '/annonces/print'] as $suffix) {
            yield "$suffix visiteur" => [$suffix, null];
            yield "$suffix éditeur" => [$suffix, 'ROLE_EDITOR'];
        }
    }
}
