<?php

declare(strict_types=1);

namespace App\Domain\Dashboard;

use App\Application\PageMetadata\OpenGraphCard;
use App\Application\PageMetadata\OpenGraphImageRenderer;
use App\Domain\Activity\FindActivityTotals\FindActivityTotals;
use App\Domain\Settings\SettingsRepository;
use App\Infrastructure\CQRS\Query\Bus\QueryBus;
use App\Infrastructure\Measurement\ProvideMeasurementFormats;
use App\Infrastructure\Measurement\Time\Hour;
use App\Infrastructure\Theme\ImageTheme;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class DashboardOpenGraphImage
{
    use ProvideMeasurementFormats;

    public function __construct(
        private SettingsRepository $settingsRepository,
        private TranslatorInterface $translator,
        private QueryBus $queryBus,
        private HttpClientInterface $httpClient,
        private OpenGraphImageRenderer $openGraphImageRenderer,
    ) {
    }

    public function render(ImageTheme $theme = ImageTheme::LIGHT): string
    {
        $general = $this->settingsRepository->general();
        $appearance = $this->settingsRepository->appearance();
        $unitSystem = $appearance->getUnitSystem();
        $activityTotals = $this->queryBus->ask(new FindActivityTotals());

        $profilePicture = null;
        if ('' !== ($profilePictureUrl = (string) $general->getProfilePictureUrl())) {
            try {
                $profilePicture = $this->httpClient->request('GET', $profilePictureUrl, ['max_duration' => 3])->getContent();
            } catch (ExceptionInterface) {
            }
        }

        return $this->openGraphImageRenderer->render(
            card: new OpenGraphCard(
                theme: $theme,
                athleteName: (string) $general->getAthlete()->getName(),
                profilePicture: $profilePicture,
                subtitle: $this->translator->trans('Training overview'),
                title: (string) ($appearance->getAppSubTitle() ?? $general->getAthlete()->getName()),
                stats: [
                    $this->translator->trans('Activities') => $this->formatNumber($activityTotals->getTotalActivities(), 0),
                    $this->translator->trans('Distance') => $this->formatUnitWithSymbol($activityTotals->getTotalDistance()->toUnitSystem($unitSystem), 0),
                    $this->translator->trans('Moving time') => $this->formatUnitWithSymbol(Hour::from($activityTotals->getMovingTimeInHours()), 0),
                ],
                statsValueY: 550,
                statsValueSize: 40,
            ),
        );
    }
}
