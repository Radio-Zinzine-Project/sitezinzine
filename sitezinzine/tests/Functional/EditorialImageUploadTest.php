<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Controller\Admin\TinyMCEController;
use App\Controller\TinyMCEPublicController;
use App\Tests\Support\FunctionalTestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\Mime\Part\Multipart\FormDataPart;

final class EditorialImageUploadTest extends FunctionalTestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=';
    private ?string $directory = null;

    protected function setUp(): void
    {
        parent::setUp();
        $directory = sys_get_temp_dir().'/zinzine-editorial-upload-'.bin2hex(random_bytes(12));
        if (!mkdir($directory, 0700)) {
            throw new \RuntimeException('Impossible de créer le répertoire privé de téléversement du test.');
        }
        $this->directory = $directory;
    }

    protected function tearDown(): void
    {
        try {
            if ($this->directory !== null) {
                (new Filesystem())->remove($this->directory);
            }
        } finally {
            parent::tearDown();
        }
    }

    public function testAnonymousVisitorCanUploadAnEditorialImage(): void
    {
        $this->assertUploadedImage('/tinymce/upload', TinyMCEPublicController::class);
    }

    public function testAnonymousVisitorMustLogInBeforeAnAdministrativeUpload(): void
    {
        $reachedController = $this->upload('/admin/tinymce/upload', TinyMCEController::class);

        self::assertResponseRedirects('/login', 302);
        self::assertFalse($reachedController);
        self::assertDirectoryDoesNotExist($this->directory.'/public');
        self::assertFileExists($this->directory.'/source.png');
    }

    public function testAuthenticatedUserCanUploadAnAdministrativeImage(): void
    {
        $this->client->loginUser($this->createUser('ROLE_USER'));

        $this->assertUploadedImage('/admin/tinymce/upload', TinyMCEController::class);
    }

    private function assertUploadedImage(string $url, string $controllerClass): void
    {
        self::assertTrue($this->upload($url, $controllerClass));
        self::assertResponseStatusCodeSame(200);
        self::assertResponseHeaderSame('Content-Type', 'application/json');
        $response = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($response);
        self::assertArrayHasKey('location', $response);
        self::assertIsString($response['location']);
        self::assertNotSame('', $response['location']);

        $name = basename($response['location']);
        self::assertSame('/uploads/tinymce/'.$name, $response['location']);
        $stored = $this->directory.'/public/uploads/tinymce/'.$name;
        self::assertFileExists($stored);
        self::assertSame(hash('sha256', base64_decode(self::PNG, true)), hash_file('sha256', $stored));
        self::assertFileDoesNotExist($this->directory.'/source.png');
    }

    private function upload(string $url, string $controllerClass): bool
    {
        $bytes = base64_decode(self::PNG, true);
        $source = $this->directory.'/source.png';
        self::assertSame(strlen($bytes), file_put_contents($source, $bytes));
        $file = new UploadedFile($source, 'illustration-synthetique.png', 'image/png', test: true);
        $multipart = new FormDataPart(['file' => new DataPart($bytes, $file->getClientOriginalName(), 'image/png')]);

        // BrowserKit passe les fichiers déjà décodés au noyau, sans serveur PHP ni réseau.
        // On joint aussi le corps multipart encodé et son Content-Type réel.
        $isolated = new Container();
        $isolated->set('parameter_bag', new ParameterBag(['kernel.project_dir' => $this->directory]));
        $controller = null;
        $previous = null;
        $listener = static function (ControllerEvent $event) use ($controllerClass, $isolated, &$controller, &$previous): void {
            if (!$event->isMainRequest()) {
                return;
            }
            $candidate = $event->getController();
            if (!is_array($candidate) || !$candidate[0] instanceof $controllerClass || $candidate[1] !== 'upload') {
                throw new \LogicException('Le contrôleur de téléversement attendu ne peut pas être isolé.');
            }
            $controller = $candidate[0];
            $previous = $controller->setContainer($isolated);
        };
        $dispatcher = static::getContainer()->get(EventDispatcherInterface::class);
        $dispatcher->addListener(KernelEvents::CONTROLLER, $listener);
        try {
            $this->client->request('POST', $url, files: ['file' => $file], server: [
                'CONTENT_TYPE' => $multipart->getPreparedHeaders()->get('Content-Type')->getBodyAsString(),
            ], content: $multipart->bodyToString());
        } finally {
            $dispatcher->removeListener(KernelEvents::CONTROLLER, $listener);
            if ($controller !== null && $previous !== null) {
                $controller->setContainer($previous);
            }
        }

        return $controller !== null;
    }
}
