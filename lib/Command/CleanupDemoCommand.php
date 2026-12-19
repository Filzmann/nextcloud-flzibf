<?php

declare(strict_types=1);

namespace OCA\Flzibf\Command;

use OCA\Flzibf\Service\IbfDemoPackService;
use OCP\IL10N;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/** Räumt den sicheren IBF-Demo-Pack vollständig wieder auf (app-eigene Demodaten und registrierte Demokonten). */
final class CleanupDemoCommand extends Command {
    public function __construct(private IbfDemoPackService $demoPack, private ?IL10N $l10n = null) { parent::__construct(); }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }

    protected function configure(): void {
        $this->setName('flzibf:demo:cleanup')
            ->setDescription($this->t('Entfernt die synthetischen Demo-Fortbildungen, -Termine, -Anmeldungen und das Demokonto vollständig wieder.'));
    }

    protected function execute(InputInterface $input, OutputInterface $output): int {
        $result = $this->demoPack->cleanup();
        $output->writeln(sprintf(
            '<info>%d Fortbildungen, %d Termine und %d Anmeldungen wurden als Demo entfernt.</info>',
            $result['deletedFortbildungen'],
            $result['deletedTermine'],
            $result['deletedAnmeldungen'],
        ));
        $output->writeln((string)$result['deletedUsers'] . ' ' . $this->t('Demokonten und') . ' ' . (string)$result['deletedGroups'] . ' ' . $this->t('Demogruppen entfernt.'));
        return self::SUCCESS;
    }
}
