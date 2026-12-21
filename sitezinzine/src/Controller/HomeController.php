<?php

namespace App\Controller;


use App\Repository\EmissionRepository;
use App\Repository\EvenementRepository;
use App\Service\InfosSoirRssService;
use App\Service\PublicDailyScheduleBuilder;
use App\Repository\PageRepository;
use App\Repository\SiteImageRepository;
use App\Entity\Evenement;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use App\Service\PublicScheduleBuilder;
use App\Service\PublicProgrammePeriod;
use App\Repository\DiffusionRepository;
use Symfony\Component\HttpFoundation\Request;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route("/", name: "home")]
    public function index(
        EmissionRepository $emissionRepository,
        EvenementRepository $evenementRepository,
        PublicDailyScheduleBuilder $publicDailyScheduleBuilder,
        SiteImageRepository $siteImageRepository
    ): Response {
        $timezone = new \DateTimeZone('Europe/Paris');

        $date = new \DateTimeImmutable('today', $timezone);
        $now = new \DateTimeImmutable('now', $timezone);

        $programData = $publicDailyScheduleBuilder->build(
            $date,
            $now
        );

        $playlistImages = [
            'playlist_day' => $siteImageRepository->findOneByKey('playlist_day'),
            'playlist_night' => $siteImageRepository->findOneByKey('playlist_night'),
        ];

        return $this->render('home/index.html.twig', [
            'lastEmissions' => $programData['items'],
            'activeIndex' => $programData['activeIndex'],
            'lastEmissionsByTheme' => $emissionRepository->lastEmissionsByGroupTheme(''),
            'evenements' => $evenementRepository->findLatestPublicEvenements(3),
            'playlistImages' => $playlistImages,
        ]);
    }

    #[Route('/{id}', name: 'showEvenement', methods: ['GET'], requirements: ['id' => Requirement::DIGITS])]
    public function showEvenement(Evenement $evenement): Response
    {


        return $this->render('/home/showEvenement.html.twig', [
            'evenement' => $evenement,

        ]);
    }

    #[Route('/radio', name: 'radio')]
    public function radio(PageRepository $pageRepository): Response
    {
        // adapte le slug si tu l'as appelé autrement dans l’admin
        $page = $pageRepository->findOneBy(['slug' => 'radio']);

        if (!$page) {
            throw $this->createNotFoundException('Page "radio" introuvable.');
        }

        return $this->render('home/radio.html.twig', [
            'page' => $page,
        ]);
    }

    #[Route('/programme', name: 'programme')]
    public function programme(
        PublicScheduleBuilder $publicScheduleBuilder,
        ClockInterface $clock,
        Request $request,
        DiffusionRepository $diffusions,
    ): Response {
        $current = PublicProgrammePeriod::containing($clock->now());
        $paris = $current->start->getTimezone();
        $earliest = $diffusions->earliestPublishedCivilTime();
        $first = null === $earliest ? null : PublicProgrammePeriod::containing(
            new \DateTimeImmutable($earliest, $paris)
        );

        $selected = $current;
        if ($request->query->has('date')) {
            $value = $request->query->all()['date'];
            if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
                return $this->redirectToRoute('programme');
            }

            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, $paris);
            if (false === $date || $date->format('Y-m-d') !== $value) {
                return $this->redirectToRoute('programme');
            }

            $selected = PublicProgrammePeriod::containing($date);
            if (!$selected->isAccessible($first, $current)) {
                return $this->redirectToRoute('programme');
            }
        }

        return $this->render('home/programme.html.twig', [
            'programme' => $publicScheduleBuilder->buildPeriod($selected->start, $current->start),
            'minDate' => min($first?->start ?? $current->start, $current->start)->format('Y-m-d'),
            'currentMonday' => $current->start->format('Y-m-d'),
        ]);
    }



    #[Route("/infos", name: "infos")]
    public function infos(
        InfosSoirRssService $infosSoirRssService
    ): Response {
        $infos = $infosSoirRssService->getLatest(7);

        return $this->render('home/infos.html.twig', [
            'infos' => $infos,
        ]);
    }

    #[Route("/zone", name: "zone")]
    function zone(PageRepository $pageRepository): Response
    {

        $page = $pageRepository->findOneBy(['slug' => 'zone']);

        if (!$page) {
            throw $this->createNotFoundException('Page "zone" introuvable.');
        }

        return $this->render('home/zoneecoute.html.twig', [
            'page' => $page,
        ]);
    }
    #[Route("/aide", name: "aide")]
    function aide(PageRepository $pageRepository): Response
    {

        $page = $pageRepository->findOneBy(['slug' => 'aide']);

        if (!$page) {
            throw $this->createNotFoundException('Page "aide" introuvable.');
        }

        return $this->render('home/aide.html.twig', [
            'page' => $page,
        ]);
    }
    #[Route("/amis", name: "amis")]
    function amis(PageRepository $pageRepository): Response
    {

        $page = $pageRepository->findOneBy(['slug' => 'amis']);

        if (!$page) {
            throw $this->createNotFoundException('Page "amis" introuvable.');
        }

        return $this->render('home/amis.html.twig', [
            'page' => $page,
        ]);
    }

    #[Route("/mentions", name: "mentions")]
    function mentions(PageRepository $pageRepository): Response
    {

        $page = $pageRepository->findOneBy(['slug' => 'mentions']);

        if (!$page) {
            throw $this->createNotFoundException('Page "mentions" introuvable.');
        }

        return $this->render('home/mentions.html.twig', [
            'page' => $page,
        ]);
    }

    #[Route("/contacts", name: "contacts")]
    function contacts(PageRepository $pageRepository): Response
    {

        $page = $pageRepository->findOneBy(['slug' => 'contacts']);

        if (!$page) {
            throw $this->createNotFoundException('Page "contacts" introuvable.');
        }

        return $this->render('home/contacts.html.twig', [
            'page' => $page,
        ]);
    }

    #[Route("/don", name: "don")]
    function don(PageRepository $pageRepository): Response
    {
        // adapte le slug si tu l'as appelé autrement dans l’admin
        $page = $pageRepository->findOneBy(['slug' => 'don']);

        if (!$page) {
            throw $this->createNotFoundException('Page "don" introuvable.');
        }

        return $this->render('home/don.html.twig', [
            'page' => $page,
        ]);
    }

    #[Route("/newsletter", name: "newsletter")]
    function newsletter(PageRepository $pageRepository): Response
    {

        $page = $pageRepository->findOneBy(['slug' => 'newsletter']);

        if (!$page) {
            throw $this->createNotFoundException('Page "newsletter" introuvable.');
        }

        return $this->render('home/newsletter.html.twig', [
            'page' => $page,
        ]);
    }
}
